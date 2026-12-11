<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\Position;
use RuntimeException;

/**
 * The 3 wiki strongholds (Infernal / Frozen / Abyssal), separate from the 4
 * outpost points in FactionOutpostService — outposts are NOT touched here.
 * Wiki source: wiki.cosmicpe.me/wiki/Stronghold (definitions live in the
 * pure StrongholdDefinitions class).
 *
 * Capture mirrors the outpost capture states: a faction stands on the control
 * point, gaining 0.11% per second per capturer; taking an enemy-held
 * stronghold takes double time; a faction holds at most 1 stronghold.
 * On capture the faction gets 1,399 faction points (via the existing
 * FactionProgressionService — the single faction authority) and a loot room
 * whose chest refills every 2 hours with KOTH loot.
 *
 * Plugin defaults / limits (flagged):
 * - In-world positions are scaled-down equivalents of the wiki coordinates
 *   (see StrongholdDefinitions): the wiki's (5000, 5000) lies outside this
 *   server's built factions map, and Abyssal's End location does not exist
 *   (no End world). Capture radius 12 blocks is a plugin default.
 * - Perks ARE wired into the live systems (2026-12-11, area 2): Infernal
 *   fly via CosmicEnchantmentPassiveTask, -10% enchanter discount via
 *   CosmicEnchantService, no /ah tax via AuctionHouseService, +15% damage
 *   vs heroic armour + Abyssal set-bonus negation + Monopoly negation via
 *   the combat listeners, Frozen +20% faction points via
 *   FactionProgressionService::addXp, Frozen sell boost via /sell and
 *   /shop, Frozen Coin Flip tax (-2.5%) via CoinFlipTaxRules (chunk 2),
 *   +10% /jackpot tickets via JackpotService::grantBonusTickets (chunk 2).
 *   Still unwired (no system exists to hook): Abyssal custom block
 *   generator output (no generator system) and spawner spawn rates
 *   (spawners are vanilla spawner blocks, server-side ticks).
 * - The wiki's fly/sethome/ender-pearl limits around the control point
 *   ARE enforced (chunk 2): onMove disables flight, onTeleport blocks
 *   pearls except Jelly Roll (1 per 5 minutes), HomeService::setHome
 *   refuses. /tpa has no command in this plugin, so there is nothing to
 *   hook for it.
 * - Barricade durability (15 hits) IS enforced: blocks placed within a
 *   stronghold's radius are tracked and breaking one costs 1 DP per hit.
 */
final class FactionStrongholdService extends Task implements Listener{
    /** @var array<string, array{owner: string, captured_at: int, paid_at: int, loot_ready_at: int}> */
    private array $state = ["version" => 1, "strongholds" => [], "progress" => []];
    private string $path;
    private int $ticks = 0;
    /** @var array<string, Position> */
    private array $points = [];
    /** @var array<string, int> player uuid => last fly warning (unix) */
    private array $flyWarned = [];
    /** @var array<string, int> player uuid => last Jelly Roll pearl at a stronghold (unix) */
    private array $lastJellyPearl = [];
    private ObsidianDurabilityTracker $walls;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_strongholds.json";
        $this->walls = new ObsidianDurabilityTracker();
        $this->load();
        $this->refreshPoints();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["strongholds"] ?? null) || !is_array($data["progress"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction stronghold save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist FactionStrongholdService.php state."); }
    }

    private function refreshPoints() : void{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        $this->points = [];
        foreach(StrongholdDefinitions::all() as $id => $def){
            $this->points[$id] = new Position($spawn->x + (int)$def["offset_x"], $spawn->y, $spawn->z + (int)$def["offset_z"], $world);
        }
    }

    /** @return array<string, Position> */
    public function getPoints() : array{ return $this->points; }

    /** True when $pos is within a stronghold control point's capture radius. */
    public function isNearControlPoint(Position $pos) : bool{
        foreach($this->points as $point){
            if($pos->getWorld() !== $point->getWorld()){ continue; }
            if($pos->distanceSquared($point) <= StrongholdDefinitions::CAPTURE_RADIUS ** 2){ return true; }
        }
        return false;
    }

    /** Item-mod ids on a player's armour, held item and inventory (for Jelly Roll etc.). */
    private static function playerMods(Player $player) : array{
        $mods = [];
        foreach($player->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItemMods($piece) as $id){ $mods[] = $id; }
        }
        foreach($player->getInventory()->getContents() as $item){
            foreach(CosmicEnchantItemCodec::readItemMods($item) as $id){ $mods[] = $id; }
        }
        return $mods;
    }

    /**
     * Wiki (Stronghold page): fly, /sethome, /tpa and ender pearls are
     * disabled around a control point — except Jelly Roll, which allows
     * 1 ender pearl use at strongholds every 5 minutes.
     * /tpa has no command in this plugin, so there is nothing to hook for
     * it; /sethome is gated in HomeService::setHome via isNearControlPoint.
     */
    public function onMove(PlayerMoveEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->isNearControlPoint($player->getPosition())){ return; }
        if(!$player->isFlying() && !$player->getAllowFlight()){ return; }
        $player->setFlying(false);
        $player->setAllowFlight(false);
        $uuid = $player->getUniqueId()->toString();
        if((time() - (int)($this->flyWarned[$uuid] ?? 0)) >= 10){
            $this->flyWarned[$uuid] = time();
            $player->sendMessage("§cFlying is disabled around stronghold control points.");
        }
    }

    /** @var array<string, array{at: float, x: float, y: float, z: float}> playerUuid => last pearl hit */
    private array $pearlHits = [];

    public function onPearlHit(ProjectileHitEvent $event) : void{
        $projectile = $event->getEntity();
        if(!$projectile instanceof EnderPearl){ return; }
        $owner = $projectile->getOwningEntity();
        if(!$owner instanceof Player){ return; }
        $ray = $event->getRayTraceResult();
        $hit = $ray !== null ? $ray->getHitVector() : $projectile->getPosition();
        $this->pearlHits[$owner->getUniqueId()->toString()] = [
            "at" => microtime(true), "x" => $hit->x, "y" => $hit->y, "z" => $hit->z,
        ];
    }

    public function onTeleport(EntityTeleportEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof Player){ return; }
        $uuid = $entity->getUniqueId()->toString();
        $hit = $this->pearlHits[$uuid] ?? null;
        if($hit === null){ return; }
        unset($this->pearlHits[$uuid]);
        // Axolotl 5.51.3 removed PlayerTeleportEvent (and CAUSE_ENDER_PEARL):
        // a teleport is a pearl teleport only when the same player's pearl
        // hit within the last 1.0s AND the destination is within 2 blocks
        // of the recorded hit vector (same pattern as DerpListener).
        if(microtime(true) - (float)$hit["at"] > 1.0){ return; }
        $to = $event->getTo();
        $dx = $to->x - (float)$hit["x"];
        $dy = $to->y - (float)$hit["y"];
        $dz = $to->z - (float)$hit["z"];
        if($dx * $dx + $dy * $dy + $dz * $dz > 4.0){ return; }
        $player = $entity;
        if(!$this->isNearControlPoint($to)){ return; }
        $now = time();
        if(!in_array("jelly_roll", self::playerMods($player), true)){
            $event->cancel();
            $player->sendMessage("§cEnder pearls do not function around stronghold control points (Jelly Roll allows 1 pearl every 5 minutes).");
            return;
        }
        if($now - (int)($this->lastJellyPearl[$uuid] ?? 0) < 300){
            $event->cancel();
            $player->sendMessage("§cYour Jelly Roll pearl is on cooldown — 1 pearl at strongholds every 5 minutes (" . (300 - ($now - (int)$this->lastJellyPearl[$uuid])) . "s left).");
            return;
        }
        $this->lastJellyPearl[$uuid] = $now;
    }

    public function owner(string $id) : string{ return (string)($this->state["strongholds"][$id]["owner"] ?? ""); }

    /** Perks the controlling faction currently holds at this stronghold. */
    public function perksForFaction(string $factionId) : array{
        foreach($this->state["strongholds"] as $id => $entry){
            if(($entry["owner"] ?? "") === $factionId){ return StrongholdDefinitions::perks($id); }
        }
        return [];
    }

    public function hasPerk(string $factionId, string $perkId) : bool{
        return isset($this->perksForFaction($factionId)[$perkId]);
    }

    // ---- Live perk hooks (wired 2026-12-11) ----

    /** Faction id of a player, or null when they are factionless. */
    public function factionIdOf(Player $player) : ?string{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        return $faction === null ? null : (string)$faction["faction_id"];
    }

    /** Perks the player's faction currently holds (empty when factionless or holding nothing). */
    public function perksForPlayer(Player $player) : array{
        $factionId = $this->factionIdOf($player);
        return $factionId === null ? [] : $this->perksForFaction($factionId);
    }

    /** True when the player's faction holds $perkId. */
    public function hasPerkForPlayer(Player $player, string $perkId) : bool{
        return $this->hasPerk($this->factionIdOf($player) ?? "", $perkId);
    }

    /** Wiki: Frozen +20% faction point multiplier (1.2x), otherwise 1.0x. Used by FactionProgressionService::addXp. */
    public function factionPointMultiplierForFaction(string $factionId) : float{
        return $this->hasPerk($factionId, "frozen_point_multiplier") ? \Network\Core\Gear\CosmicBuffResolver::FROZEN_FACTION_POINT_MULTIPLIER : 1.0;
    }

    /** Wiki: Infernal -10% /enchanter discount. Used by CosmicEnchantService. */
    public function enchanterDiscountPercent(Player $player) : int{
        return $this->hasPerkForPlayer($player, "infernal_enchanter_discount") ? \Network\Core\Gear\CosmicBuffResolver::INFERNAL_ENCHANTER_DISCOUNT_PERCENT : 0;
    }

    /** Wiki: Infernal "No /ah Tax". Used by AuctionHouseService. */
    public function ahTaxFree(Player $player) : bool{
        return $this->hasPerkForPlayer($player, "infernal_no_ah_tax");
    }

    /**
     * Wiki: Frozen "Higher /sell price (Emerald Block, Gold Block, Iron
     * Block)". PLUGIN DEFAULT +10% (the wiki gives no number). Returns the
     * boost percent for $itemId (a ShopCatalog id), 0 otherwise. Note: the
     * three block items are not in the shop catalog yet, so the boost is
     * dormant until they become sellable.
     */
    public function sellBoostPercent(Player $player, string $itemId) : int{
        if(!in_array($itemId, \Network\Core\Gear\CosmicBuffResolver::FROZEN_SELL_BOOST_ITEMS, true)){ return 0; }
        return $this->hasPerkForPlayer($player, "frozen_sell_boost") ? \Network\Core\Gear\CosmicBuffResolver::FROZEN_SELL_BOOST_PERCENT : 0;
    }

    public function controlledStronghold(string $factionId) : ?string{
        foreach($this->state["strongholds"] as $id => $entry){
            if(($entry["owner"] ?? "") === $factionId){ return $id; }
        }
        return null;
    }

    /** @return array{0: array<string, array>, 1: array<string, int>} */
    private function presentFactions(Position $point) : array{
        $factions = [];
        $counts = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $point->getWorld() || $player->getPosition()->distanceSquared($point) > StrongholdDefinitions::CAPTURE_RADIUS ** 2){ continue; }
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($faction !== null){
                $id = (string)$faction["faction_id"];
                $factions[$id] = $faction;
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        }
        return [$factions, $counts];
    }

    public function onRun() : void{
        ++$this->ticks;
        if($this->ticks % 20 !== 0){ return; }
        foreach($this->points as $id => $point){
            [$present, $counts] = $this->presentFactions($point);
            $owner = $this->owner($id);
            if(count($present) === 0){
                unset($this->state["progress"][$id]);
                continue;
            }
            if(count($present) > 1){
                $ids = array_keys($present);
                $hostile = false;
                foreach(array_slice($ids, 1) as $otherId){
                    if(!in_array($this->plugin->getFactionDiplomacy()->relation((string)$ids[0], (string)$otherId), ["ally", "truce"], true)){ $hostile = true; break; }
                }
                if($hostile){ unset($this->state["progress"][$id]); continue; }
                $current = (string)($this->state["progress"][$id]["faction"] ?? "");
                $primary = $current !== "" && isset($present[$current]) ? $current : (string)$ids[0];
                $present = [$primary => $present[$primary]];
                $counts = [$primary => $counts[$primary]];
            }
            $factionId = (string)array_key_first($present);
            $faction = $present[$factionId];
            if($owner === $factionId){ unset($this->state["progress"][$id]); continue; }

            $progress = $this->state["progress"][$id] ?? ["faction" => $factionId, "percent" => 0.0];
            if(($progress["faction"] ?? "") !== $factionId){ $progress = ["faction" => $factionId, "percent" => 0.0]; }
            // Wiki: 0.11% per second per capturer; Stronghold Mask / Royal Crown
            // speed capture up — no wiki numbers, so the existing Outpost Control
            // capture-speed upgrade is applied as the plugin default.
            $speed = 1 + $this->plugin->getFactionProgression()->captureSpeedPercent($factionId) / 100;
            $progress["percent"] = (float)$progress["percent"] + StrongholdDefinitions::captureProgress(1.0, (int)$counts[$factionId]) * $speed;
            $required = 100.0;
            if($owner !== ""){ $required *= 2; } // enemy-held: double time, as for outposts.
            $this->state["progress"][$id] = $progress;
            if($progress["percent"] >= $required){
                $previous = $owner !== "" ? ($this->plugin->getDatabase()->getFactionById($owner)["name"] ?? "Unknown") : "Unclaimed";
                // Wiki: a faction cannot control more than 1 stronghold at a time.
                foreach($this->state["strongholds"] as $otherId => $other){
                    if($otherId !== $id && ($other["owner"] ?? "") === $factionId){
                        unset($this->state["strongholds"][$otherId]);
                        $this->plugin->getServer()->broadcastMessage("§6STRONGHOLD RELEASED §8» §f" . $faction["name"] . " §7gave up " . StrongholdDefinitions::displayName($otherId) . " to hold " . StrongholdDefinitions::displayName($id) . " (one stronghold per faction).");
                    }
                }
                $this->state["strongholds"][$id] = ["owner" => $factionId, "captured_at" => time(), "paid_at" => time(), "loot_ready_at" => time()];
                $this->plugin->getFactionProgression()->addXp($factionId, StrongholdDefinitions::FACTION_POINTS, strtolower(StrongholdDefinitions::displayName($id)) . " stronghold capture");
                unset($this->state["progress"][$id]);
                $this->save();
                $this->plugin->getServer()->broadcastMessage("§6STRONGHOLD CAPTURED §8» §f" . $faction["name"] . " §7captured " . StrongholdDefinitions::displayName($id) . " Stronghold from " . $previous . " §8(+" . StrongholdDefinitions::FACTION_POINTS . " faction points, loot room unlocked).");
            }elseif($this->ticks % 100 === 0){ $this->save(); }
        }
    }

    /**
     * Loot room (wiki): the controlling faction collects KOTH loot from the
     * replenishing chest; it refills once every 2 hours.
     *
     * @return string[] granted loot descriptions, or an empty list with $reason set.
     */
    public function collectLoot(Player $player, ?string &$reason = null) : array{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $reason = "You are not in a faction."; return []; }
        $factionId = (string)$faction["faction_id"];
        $id = $this->controlledStronghold($factionId);
        if($id === null){ $reason = "Your faction does not control a stronghold."; return []; }
        $entry = $this->state["strongholds"][$id];
        if(time() < (int)($entry["loot_ready_at"] ?? 0)){
            $reason = "Loot refills in " . max(1, (int)ceil(((int)$entry["loot_ready_at"] - time()) / 60)) . " minute(s).";
            return [];
        }
        $this->state["strongholds"][$id]["loot_ready_at"] = time() + StrongholdDefinitions::LOOT_REFILL_SECONDS;
        $this->save();
        $player->getInventory()->addItem(
            VanillaItems::DIAMOND()->setCount(8),
            VanillaItems::GOLDEN_APPLE()->setCount(4),
            CosmicEnchantItemCodec::makeVoucher("legendary")
        );
        $player->getXpManager()->addXp(500);
        return ["8 diamonds", "4 golden apples", "Legendary book voucher", "500 XP"];
    }

    /** Wiki: barricade blocks have 15 durability — 15 breaks to destroy one. */
    public function onBlockPlace(BlockPlaceEvent $event) : void{
        // Axolotl 5.51.3: BlockPlaceEvent has no getBlock(); the placed
        // blocks live in the transaction (usually one, more for doors/beds).
        foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $block]){
            $pos = $block->getPosition();
            foreach($this->points as $point){
                if($pos->getWorld() !== $point->getWorld()){ continue; }
                if($pos->distanceSquared($point) > 24 * 24){ continue; }
                $key = $pos->getWorld()->getFolderName() . ":" . $pos->getFloorX() . ":" . $pos->getFloorY() . ":" . $pos->getFloorZ();
                $this->walls->placeMature($key, ObsidianDurabilityTracker::STRONGHOLD_WALL_DP, time());
                return;
            }
        }
    }

    public function onBlockBreak(BlockBreakEvent $event) : void{
        $block = $event->getBlock();
        $pos = $block->getPosition();
        foreach($this->points as $point){
            if($pos->getWorld() !== $point->getWorld()){ continue; }
            if($pos->distanceSquared($point) > 24 * 24){ continue; }
            $key = $pos->getWorld()->getFolderName() . ":" . $pos->getFloorX() . ":" . $pos->getFloorY() . ":" . $pos->getFloorZ();
            if(!$this->walls->isTracked($key)){ return; }
            $result = $this->walls->hit($key, ObsidianDurabilityTracker::STRONGHOLD_WALL_DP, 1, time());
            if(!$result["broken"]){
                $event->cancel();
                $event->getPlayer()->sendMessage("§7Stronghold barricade: §f" . $result["remaining"] . "§7/15 durability left.");
            }
            return;
        }
    }

    public function show(Player $player) : void{
        $player->sendMessage("§6§lSTRONGHOLDS §7— §f3 forts, 24/7");
        foreach($this->points as $id => $point){
            $def = StrongholdDefinitions::get($id);
            $ownerId = $this->owner($id);
            $owner = $ownerId !== "" ? ($this->plugin->getDatabase()->getFactionById($ownerId)["name"] ?? "Unknown") : "Unclaimed";
            $progress = $this->state["progress"][$id] ?? null;
            $extra = is_array($progress) ? " §e(" . (int)floor((float)$progress["percent"]) . "% capturing)" : "";
            $player->sendMessage("§e" . $def["name"] . " §7(" . $def["wiki_x"] . ", " . $def["wiki_z"] . " " . $def["world"] . ")§f: " . $owner . $extra);
            $player->sendMessage("  §7Perks: §f" . implode(" §8| §f", array_values(StrongholdDefinitions::perks($id))));
            $lootIn = max(0, (int)($this->state["strongholds"][$id]["loot_ready_at"] ?? 0) - time());
            $player->sendMessage("  §7Loot room refills every 2h" . ($ownerId !== "" ? " §8(next in " . (int)ceil($lootIn / 60) . "m)" : "") . " §8| §7" . StrongholdDefinitions::FACTION_POINTS . " faction points on capture.");
        }
        $player->sendMessage("§7Capture: §f0.11%/s per capturer on the control point. §7One stronghold per faction. Fly, /sethome, /tpa and ender pearls are disabled around the control point.");
    }

    public function purgeFaction(string $factionId) : void{
        foreach($this->state["strongholds"] as $id => $entry){
            if(($entry["owner"] ?? "") === $factionId){ unset($this->state["strongholds"][$id]); }
        }
        foreach($this->state["progress"] as $id => $entry){
            if(($entry["faction"] ?? "") === $factionId){ unset($this->state["progress"][$id]); }
        }
        $this->save();
    }
}
