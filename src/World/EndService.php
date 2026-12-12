<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Bots\BotMatchService;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\FactionCampaignService;
use Network\Core\Main;
use Network\Core\Player\InventoryPetItems;
use pocketmine\block\tile\Chest;
use pocketmine\block\tile\Sign;
use pocketmine\block\utils\SignText;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\World;

/**
 * The End dimension (`/warp end`), the Timeless Dragon and the End Envoy.
 *
 * Wiki facts (wiki.cosmicpe.me, fetched 2026-12-11):
 * - The End (wiki "The End"): `/warp end`, 24/7, built for PvP and grinding.
 *   Only Simple–Legendary enchantments work in the End. It is home to the
 *   Titan Altar and the Timeless Dragon. End Envoy runs on a 4-hour timer
 *   (not the 30-minute overworld timer), 15–30 chests, and killing End
 *   monsters shortens that timer.
 * - The Timeless Dragon (wiki "Bosses"): 2000 HP, hibernates at `/warp end`.
 *   Clicking its egg says whether the boss is alive, when it spawns next, and
 *   the top damage dealers of the last boss. Abilities: fireballs (immense
 *   damage + knockback), raining TNT, and a landing slam that damages and
 *   launches players standing where it lands. Loot up to 6 Godly DPS (max 2
 *   per player); first boss to drop loot where it is killed. Loot also lists
 *   Reset Tool Kits, Boss Eggs (excluding Timeless Dragon), Fallen Heroes,
 *   Heroic Enchantment Books, Equipment Lootboxes, Mystery–Heroic–Superior
 *   CCs, plus the Dragon Slayer armor set and Dragon Mask.
 * - Milestones (wiki "Milestones"): `/warp End` unlocks at 3 days of map age.
 *
 * Rebuild notes / PLUGIN DEFAULTS (the wiki gives no numbers for these):
 * - The island is built in code on a Flat world (no End generator exists in
 *   PocketMine): an end-stone disc, obsidian pillars, a dragon-egg pedestal
 *   and a Titan Altar. There is no vanilla Ender Dragon entity in PocketMine,
 *   so the dragon is a boss Human NPC like the warzone bosses.
 * - HP scaling follows the warzone bosses (wiki HP x0.2 for this server's
 *   20-HP player scale): 2000 -> 400.
 * - Dragon respawn: first spawn 30 min after the End is ready, then 1 hour
 *   after each kill. The wiki gives no respawn interval.
 * - Fireballs have no PocketMine entity, so the fireball ability is realised
 *   as the wiki's TNT rain plus a close-range fire breath; the landing slam
 *   is a periodic AoE launch. Damage numbers are plugin defaults.
 * - Dragon loot: no Godly DPS / Fallen Hero / lootbox item exists in this
 *   plugin, so the kill drops godly + heroic vouchers, diamonds, golden
 *   apples and a random warzone Boss Egg (never a dragon egg, per wiki).
 *   Amounts and the 1500 faction points are PLUGIN DEFAULTS.
 * - End Envoy loot mirrors the warzone envoy (diamonds, golden apples,
 *   voucher, white scroll, 25% enchantment orb) plus a 1-in-10 warzone Boss
 *   Egg — PLUGIN DEFAULT. Heroic envoy chests stay locked until the
 *   21-day Heroic Envoys milestone (wiki).
 * - End monsters come from EndMobSpawnerService: a monster-spawner block
 *   on the island spawns End Stalker / Crawler / Brute NPCs every 10 s
 *   (max 8, PLUGIN DEFAULT); each kill calls recordEndMonsterKill() and
 *   shortens the End Envoy timer by 60 ticks (3 s, PLUGIN DEFAULT). The
 *   "every 100 kills" bundle has no wiki details and is not implemented.
 * - Travel is by command (`/end` in, `/spawn` out) and by walking through
 *   the portals: an obsidian entry portal in the factions world (built by
 *   ensureSpawnPortal(), east of the warzone spawn) leads to the End, and
 *   the obsidian exit gate on the island leads back to spawn. Both are
 *   watched by EndPortalListener (PlayerMoveEvent), with a 3-second
 *   per-player cooldown so a teleport cannot bounce.
 *
 * Wiring (coordinator): create once in Main with the MilestoneService,
 * schedule repeating every 1 tick, retry ensureWorld() until it returns true,
 * register EndCommand. Do NOT edit Main.php from this file.
 */
final class EndService extends Task{
    public const ISLAND_RADIUS = 40;
    /** Wiki Timeless Dragon HP (2000) scaled x0.2 to this server's player scale. */
    public const DRAGON_HP = 400.0;
    public const DRAGON_MELEE_DAMAGE = 6.0;
    public const DRAGON_FIRE_BREATH_DAMAGE = 3.0;
    public const DRAGON_SLAM_DAMAGE = 4.0;
    /** PLUGIN DEFAULT: first dragon 30 min after the End is ready. */
    public const FIRST_DRAGON_DELAY_TICKS = 36000;
    /** PLUGIN DEFAULT: dragon respawns 1 hour after each kill. */
    public const DRAGON_RESPAWN_TICKS = 72000;
    /** Wiki: End Envoy every 4 hours. */
    public const END_ENVOY_INTERVAL_TICKS = 288000;
    /** Wiki: End Envoy drops 15–30 chests. */
    public const END_ENVOY_MIN_CHESTS = 15;
    public const END_ENVOY_MAX_CHESTS = 30;
    /** PLUGIN DEFAULT: each End monster kill shortens the envoy timer by 3 s. */
    public const ENVOY_TIMER_REDUCTION_PER_KILL_TICKS = 60;
    /** Entry portal offset from the factions-world spawn (blocks east). */
    public const ENTRY_PORTAL_OFFSET_X = 12;
    /** Tiers guarded by an Undead Guardian NPC (mirrors the warzone envoy). */
    private const ENVOY_GUARDED_TIERS = ["elite", "ultimate", "legendary", "heroic", "godly"];

    private int $tick = 0;
    private ?World $world = null;
    private int $floorY = 4;
    private ?Vector3 $islandCentre = null;
    private bool $islandBuilt = false;
    /** Entry/exit portal bounds (EndPortalRules format) once built, else null. */
    private ?array $entryPortalBounds = null;
    private ?array $exitPortalBounds = null;
    private bool $spawnPortalBuilt = false;
    private ?Human $dragon = null;
    private int $nextDragonTick = 0;
    private int $nextEndEnvoyTick = 0;
    private int $nextDragonAbilityTick = 0;
    private int $nextDragonSlamTick = 0;
    private int $nextDragonAttackTick = 0;
    /** @var array<int, array{x: int, y: int, z: int, expires: int}> */
    private array $endEnvoyChests = [];
    /** @var array{killer: string|null, time: int}|null */
    private ?array $lastDragonKill = null;
    private int $endMonsterKills = 0;

    public function __construct(private Main $plugin, private MilestoneService $milestones){}

    /** True once the End island has been built. */
    public function isReady() : bool{ return $this->islandBuilt; }

    /** The End world once loaded; null before ensureWorld(). */
    public function getEndWorld() : ?World{ return $this->world; }

    /** End island floor Y (set when the island is built; 4 until then). */
    public function getFloorY() : int{ return $this->floorY; }

    /** Wiki milestone gate: /warp End unlocks at 3 days of map age. */
    public function isEndUnlocked() : bool{ return $this->milestones->isUnlocked("warp_end"); }

    /** Seconds until the End unlocks (0 when unlocked). */
    public function secondsUntilEndUnlocks() : int{ return $this->milestones->secondsUntil("warp_end"); }

    /**
     * Load the End world and build the island (idempotent). The coordinator
     * retries this until it returns true, like the LMS arena build.
     */
    public function ensureWorld() : bool{
        if($this->islandBuilt && $this->world !== null){ return true; }
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("end");
        $spawn = $world->getSpawnLocation();
        $this->floorY = max(3, (int) $spawn->y - 1);
        $centre = new Vector3($spawn->x, (float) $this->floorY, $spawn->z);
        $this->buildIsland($world, $centre);
        $this->world = $world;
        $this->islandCentre = $centre;
        $this->islandBuilt = true;
        $this->nextDragonTick = $this->tick + self::FIRST_DRAGON_DELAY_TICKS;
        $this->nextEndEnvoyTick = $this->tick + self::END_ENVOY_INTERVAL_TICKS;
        $this->plugin->getLogger()->info("End dimension ready: island built at " . (int) $centre->x . ", " . $this->floorY . ", " . (int) $centre->z . " (radius " . self::ISLAND_RADIUS . ").");
        return true;
    }

    /**
     * Build the End island in code (Flat world, so the terrain is ours):
     * end-stone disc, 5 obsidian pillars with glowstone caps, a dragon-egg
     * pedestal at the centre, the Titan Altar, and an obsidian exit gate.
     * A gold marker block makes the build run exactly once per world.
     */
    public function buildIsland(World $world, Vector3 $centre) : void{
        $cx = (int) floor($centre->x);
        $cz = (int) floor($centre->z);
        $y = (int) floor($centre->y);
        $marker = $world->getBlockAt($cx + self::ISLAND_RADIUS - 1, $y, $cz);
        if($marker->getTypeId() === VanillaBlocks::GOLD()->getTypeId()){
            return;
        }
        $minChunkX = (int) floor(($cx - self::ISLAND_RADIUS) / 16);
        $maxChunkX = (int) floor(($cx + self::ISLAND_RADIUS) / 16);
        $minChunkZ = (int) floor(($cz - self::ISLAND_RADIUS) / 16);
        $maxChunkZ = (int) floor(($cz + self::ISLAND_RADIUS) / 16);
        for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
            for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
                $world->loadChunk($chunkX, $chunkZ);
            }
        }
        for($dx = -self::ISLAND_RADIUS; $dx <= self::ISLAND_RADIUS; ++$dx){
            for($dz = -self::ISLAND_RADIUS; $dz <= self::ISLAND_RADIUS; ++$dz){
                if($dx * $dx + $dz * $dz > self::ISLAND_RADIUS * self::ISLAND_RADIUS){ continue; }
                $world->setBlockAt($cx + $dx, $y, $cz + $dz, VanillaBlocks::END_STONE());
            }
        }
        // Obsidian pillars around the island, glowstone caps (End skyline).
        for($i = 0; $i < 5; ++$i){
            $angle = deg2rad($i * 72.0 + 18.0);
            $px = $cx + (int) round(cos($angle) * 30);
            $pz = $cz + (int) round(sin($angle) * 30);
            $height = 4 + ($i % 3);
            for($h = 1; $h <= $height; ++$h){
                $world->setBlockAt($px, $y + $h, $pz, VanillaBlocks::OBSIDIAN());
            }
            $world->setBlockAt($px, $y + $height + 1, $pz, VanillaBlocks::GLOWSTONE());
        }
        // Dragon-egg pedestal at the centre: obsidian base, dragon egg on top.
        foreach([[-1, -1], [-1, 1], [1, -1], [1, 1], [0, -1], [0, 1], [-1, 0], [1, 0]] as [$ox, $oz]){
            $world->setBlockAt($cx + $ox, $y + 1, $cz + $oz, VanillaBlocks::OBSIDIAN());
        }
        $world->setBlockAt($cx, $y + 1, $cz, VanillaBlocks::OBSIDIAN());
        $world->setBlockAt($cx, $y + 2, $cz, VanillaBlocks::DRAGON_EGG());
        // End mob spawner (wiki: the End is built for grinding; killing End
        // monsters shortens the End Envoy timer). A real monster-spawner
        // block anchors EndMobSpawnerService, which spawns the mobs around it.
        if(method_exists(VanillaBlocks::class, "MONSTER_SPAWNER")){
            $world->setBlockAt($cx + 10, $y + 1, $cz, VanillaBlocks::MONSTER_SPAWNER());
            $this->placeNamedSign($world, $cx + 10, $y + 2, $cz + 1, "END SPAWNER", "Slay mobs, speed the Envoy");
        }
        // Titan Altar (wiki: the End is home to the Titan Altar): obsidian
        // platform with gold corners, east of the pedestal.
        $ax = $cx + 15;
        $az = $cz + 15;
        for($x = -2; $x <= 2; ++$x){
            for($z = -2; $z <= 2; ++$z){
                $world->setBlockAt($ax + $x, $y + 1, $az + $z, (abs($x) === 2 && abs($z) === 2) ? VanillaBlocks::GOLD() : VanillaBlocks::OBSIDIAN());
            }
        }
        $world->setBlockAt($ax, $y + 2, $az, VanillaBlocks::GLOWSTONE());
        $this->placeNamedSign($world, $ax + 3, $y + 2, $az, "TITAN ALTAR", "");
        // Exit gate near spawn: obsidian frame, gold lintel, portal blocks
        // inside — walking through it (EndPortalListener) returns the player
        // to the factions-world spawn.
        $gx = $cx - 8;
        $gz = $cz;
        foreach([[-1, 0], [1, 0]] as [$ox, $oz]){
            for($h = 1; $h <= 4; ++$h){
                $world->setBlockAt($gx + $ox, $y + $h, $gz + $oz, VanillaBlocks::OBSIDIAN());
            }
        }
        $world->setBlockAt($gx, $y + 4, $gz, VanillaBlocks::GOLD());
        for($h = 1; $h <= 3; ++$h){
            $world->setBlockAt($gx, $y + $h, $gz, self::portalBlock());
        }
        $this->exitPortalBounds = EndPortalRules::columnBounds($gx, $y, $gz);
        $this->placeNamedSign($world, $gx, $y + 2, $gz + 1, "EXIT GATE", "Walk through to leave");
        $world->setBlockAt($cx + self::ISLAND_RADIUS - 1, $y, $cz, VanillaBlocks::GOLD());
        $world->setSpawnLocation(new Vector3($cx + 0.5, $y + 1.0, $cz + 0.5));
    }

    private function placeNamedSign(World $world, int $x, int $y, int $z, string $line1, string $line2) : void{
        if(!method_exists(VanillaBlocks::class, "OAK_SIGN")){ return; }
        $world->setBlockAt($x, $y, $z, VanillaBlocks::OAK_SIGN());
        try{
            $tile = $world->getTileAt($x, $y, $z);
            if($tile instanceof Sign){
                $tile->setText(new SignText($line1, $line2, "", ""));
            }
        }catch(\Throwable){
            // Blank sign: the structure still shows where things are.
        }
    }

    /**
     * The portal interior block: a real End Portal block when the runtime
     * has one, else a Nether Portal block (same walk-through behaviour via
     * the bounds listener), else obsidian as a last resort.
     */
    private static function portalBlock() : \pocketmine\block\Block{
        if(method_exists(VanillaBlocks::class, "END_PORTAL")){
            return VanillaBlocks::END_PORTAL();
        }
        if(method_exists(VanillaBlocks::class, "NETHER_PORTAL")){
            return VanillaBlocks::NETHER_PORTAL();
        }
        return VanillaBlocks::OBSIDIAN();
    }

    /**
     * Build the End entry portal in the factions world (idempotent): an
     * obsidian frame with portal blocks inside, east of the warzone spawn.
     * Returns false while the faction map is not ready yet (the coordinator
     * retries it from onRun); true once built. Stepping into it teleports
     * to the End via EndPortalListener.
     */
    public function ensureSpawnPortal() : bool{
        if($this->spawnPortalBuilt && $this->entryPortalBounds !== null){ return true; }
        if(!$this->plugin->getFactionCampaign()->isReady()){ return false; }
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        $ex = (int) floor($spawn->x) + self::ENTRY_PORTAL_OFFSET_X;
        $ez = (int) floor($spawn->z);
        $y = (int) floor($spawn->y) - 1;
        if($world->getBlockAt($ex, $y + 1, $ez)->getTypeId() === self::portalBlock()->getTypeId()){
            $this->entryPortalBounds = EndPortalRules::columnBounds($ex, $y, $ez);
            $this->spawnPortalBuilt = true;
            return true;
        }
        $minChunkX = (int) floor(($ex - 2) / 16);
        $maxChunkX = (int) floor(($ex + 2) / 16);
        $minChunkZ = (int) floor(($ez - 2) / 16);
        $maxChunkZ = (int) floor(($ez + 2) / 16);
        for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
            for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
                $world->loadChunk($chunkX, $chunkZ);
            }
        }
        // Stone pad under the portal so it stands on solid ground.
        for($dx = -2; $dx <= 2; ++$dx){
            for($dz = -2; $dz <= 2; ++$dz){
                if($world->getBlockAt($ex + $dx, $y, $ez + $dz)->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
                    $world->setBlockAt($ex + $dx, $y, $ez + $dz, VanillaBlocks::STONE());
                }
            }
        }
        foreach([[-1, 0], [1, 0]] as [$ox, $oz]){
            for($h = 1; $h <= 4; ++$h){
                $world->setBlockAt($ex + $ox, $y + $h, $ez + $oz, VanillaBlocks::OBSIDIAN());
            }
        }
        $world->setBlockAt($ex, $y + 4, $ez, VanillaBlocks::GOLD());
        for($h = 1; $h <= 3; ++$h){
            $world->setBlockAt($ex, $y + $h, $ez, self::portalBlock());
        }
        $this->placeNamedSign($world, $ex, $y + 2, $ez + 1, "THE END", "Walk through to enter");
        $this->entryPortalBounds = EndPortalRules::columnBounds($ex, $y, $ez);
        $this->spawnPortalBuilt = true;
        $this->plugin->getLogger()->info("End entry portal built in the factions world at " . $ex . ", " . $y . ", " . $ez . ".");
        return true;
    }

    /** Entry portal bounds (factions world), or null until built. */
    public function getEntryPortalBounds() : ?array{ return $this->entryPortalBounds; }

    /** Exit gate bounds (End world), or null until the island is built. */
    public function getExitPortalBounds() : ?array{ return $this->exitPortalBounds; }

    /** The factions world once loaded; null before ensureSpawnPortal(). */
    public function getFactionsWorld() : ?World{
        return $this->plugin->getWorldRegistry()->getLoadedWorld("factions");
    }

    /**
     * Teleport a player to the End. Returns false (with a message) when the
     * 3-day milestone has not unlocked yet or the island is not built.
     */
    public function sendToEnd(Player $player) : bool{
        if(!$this->isEndUnlocked()){
            $player->sendMessage("§5The End §8>> §eThe End unlocks §f" . MilestoneService::formatRemaining($this->secondsUntilEndUnlocks()) . " §eafter the map starts (3 days).");
            return false;
        }
        if(!$this->ensureWorld() || $this->world === null){
            $player->sendMessage("§eThe End is still forming. Try again in a moment.");
            return false;
        }
        // Wiki (End page): at most 5 inventory pets may be carried into the End.
        $petItems = 0;
        foreach($player->getInventory()->getContents() as $item){
            if(InventoryPetItems::petIdOf($item) !== null){ $petItems += $item->getCount(); }
        }
        if($petItems > EndRules::MAX_PETS_ON_ENTRY){
            $player->sendMessage("§5The End §8>> §cYou carry §f" . $petItems . " §cinventory pets — at most §f" . EndRules::MAX_PETS_ON_ENTRY . " §cmay enter the End. Store the rest first.");
            return false;
        }
        $player->teleport($this->world->getSafeSpawn());
        $player->sendMessage("§5The End §7— PvP and grinding. Only Simple–Legendary enchantments work here. Beware the Timeless Dragon.");
        return true;
    }

    /**
     * Return a player from the End to the factions-world spawn (the exit
     * gate path; /spawn stays a separate command). False when the factions
     * world cannot be loaded.
     */
    public function sendToSpawn(Player $player) : bool{
        try{
            $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        }catch(\Throwable){
            $player->sendMessage("§eThe way home is blocked — the factions world could not be loaded. Try /spawn.");
            return false;
        }
        $player->teleport($world->getSafeSpawn());
        $player->sendMessage("§5The End §7— you step back through the gate to spawn.");
        return true;
    }

    public function onRun() : void{
        ++$this->tick;
        if($this->world === null || $this->islandCentre === null){
            // Island not built yet; the entry portal still needs the faction
            // map, which may be ready before the End is.
            if(!$this->spawnPortalBuilt){
                try{ $this->ensureSpawnPortal(); }catch(\Throwable){ /* retry next tick */ }
            }
            return;
        }
        if(!$this->spawnPortalBuilt){
            try{ $this->ensureSpawnPortal(); }catch(\Throwable){ /* retry next tick */ }
        }
        if($this->plugin->getAdminControls()->isEventSchedulingEnabled() === false){ return; }
        $this->updateDragon();
        if($this->tick % 1200 === 0){ $this->cleanupEndEnvoyChests(); }
        if($this->tick >= $this->nextEndEnvoyTick){
            $this->spawnEndEnvoyDrops();
            $this->nextEndEnvoyTick = $this->tick + self::END_ENVOY_INTERVAL_TICKS;
        }
    }

    /** True while the dragon NPC is alive in the End. */
    public function isDragonAlive() : bool{
        return $this->dragon !== null && !$this->dragon->isClosed() && $this->dragon->isAlive();
    }

    /**
     * Dragon status for /end (the wiki's egg readout): alive or not, HP when
     * alive, ticks until the next spawn, and the last kill.
     *
     * @return array{alive: bool, hp: float, max_hp: float, next_spawn_ticks: int, last_kill: array{killer: string|null, time: int}|null}
     */
    public function getDragonStatus() : array{
        return [
            "alive" => $this->isDragonAlive(),
            "hp" => $this->isDragonAlive() ? $this->dragon->getHealth() : 0.0,
            "max_hp" => self::DRAGON_HP,
            "next_spawn_ticks" => $this->isDragonAlive() ? 0 : max(0, $this->nextDragonTick - $this->tick),
            "last_kill" => $this->lastDragonKill,
        ];
    }

    /** Ticks until the next End Envoy drop (0 if one is due). */
    public function getEndEnvoyTimeLeftTicks() : int{
        return max(0, $this->nextEndEnvoyTick - $this->tick);
    }

    /** End Envoy chests currently on the island. */
    public function getEndEnvoyChestCount() : int{ return count($this->endEnvoyChests); }

    /**
     * Wiki hook: killing End monsters shortens the End Envoy timer. Called
     * by EndMobSpawnerService per End mob kill. Returns the ticks shaved off.
     */
    public function recordEndMonsterKill(?Player $killer = null) : int{
        ++$this->endMonsterKills;
        $this->nextEndEnvoyTick = max($this->tick, $this->nextEndEnvoyTick - self::ENVOY_TIMER_REDUCTION_PER_KILL_TICKS);
        return self::ENVOY_TIMER_REDUCTION_PER_KILL_TICKS;
    }

    public function getEndMonsterKills() : int{ return $this->endMonsterKills; }

    /** Spawn the Timeless Dragon at the island centre. False when gated or busy. */
    public function spawnDragon() : bool{
        if(!$this->islandBuilt || $this->world === null || $this->islandCentre === null){ return false; }
        if(!$this->isEndUnlocked() || $this->isDragonAlive()){ return false; }
        $centre = $this->islandCentre;
        $npc = new \Network\Core\Bots\BotHuman(new Location($centre->x + 0.5, (float) $this->floorY + 1, $centre->z + 0.5, $this->world, 0.0, 0.0), BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag("§5§lThe Timeless Dragon §7[§cBOSS§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth((int)self::DRAGON_HP);
        $npc->setHealth(self::DRAGON_HP);
        $npc->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
        $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $npc->spawnToAll();
        $this->dragon = $npc;
        $this->nextDragonAbilityTick = $this->tick + 200;
        $this->nextDragonSlamTick = $this->tick + 600;
        $this->plugin->getServer()->broadcastMessage("§5§lTIMELESS DRAGON §r§ehas awoken in the End! Slay it for Godly loot!");
        $this->plugin->getLogger()->info("Timeless Dragon spawned in the End.");
        return true;
    }

    private function updateDragon() : void{
        if($this->dragon !== null && ($this->dragon->isClosed() || !$this->dragon->isAlive())){
            $this->handleDragonDeath($this->dragon);
            $this->dragon = null;
            $this->nextDragonTick = $this->tick + self::DRAGON_RESPAWN_TICKS;
            return;
        }
        if($this->dragon === null){
            if($this->tick >= $this->nextDragonTick){
                $this->spawnDragon();
                // If the milestone is still locked, spawnDragon() refuses and
                // this tick stays due; push the check an hour out instead of
                // spinning on it every tick.
                if(!$this->isDragonAlive()){
                    $this->nextDragonTick = $this->tick + self::DRAGON_RESPAWN_TICKS;
                }
            }
            return;
        }
        if($this->world === null){ return; }
        $npc = $this->dragon;
        if($npc->getHealth() < $npc->getMaxHealth()){
            $npc->setHealth(min($npc->getMaxHealth(), $npc->getHealth() + 0.5));
        }
        $target = null;
        $best = INF;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $this->world || !$player->isAlive()){ continue; }
            $dist = $npc->getPosition()->distanceSquared($player->getPosition());
            if($dist < $best){ $best = $dist; $target = $player; }
        }
        if($target === null){
            $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
            return;
        }
        $dx = $target->getPosition()->x - $npc->getPosition()->x;
        $dz = $target->getPosition()->z - $npc->getPosition()->z;
        $distance = sqrt($dx * $dx + $dz * $dz);
        if($distance > 0.01){
            $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
            $speed = $distance > 3.2 ? 0.35 : 0.0;
            $npc->setMotion(new Vector3(($dx / $distance) * $speed, $npc->getMotion()->y, ($dz / $distance) * $speed));
        }
        if($distance <= 3.2 && $this->tick >= $this->nextDragonAttackTick){
            $target->attack(new EntityDamageByEntityEvent($npc, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, self::DRAGON_MELEE_DAMAGE));
            $this->nextDragonAttackTick = $this->tick + 25;
        }
        // Wiki abilities (PLUGIN DEFAULT cadence): TNT rain every 200 ticks,
        // fire breath every 200 ticks on close players, landing slam every
        // 600 ticks on players within 8 blocks. No fireball entity exists in
        // PocketMine, so fireballs are realised as TNT rain + fire breath.
        if($this->tick >= $this->nextDragonAbilityTick){
            $this->nextDragonAbilityTick = $this->tick + 200;
            $this->dragonTntRain();
            $this->dragonFireBreath();
        }
        if($this->tick >= $this->nextDragonSlamTick){
            $this->nextDragonSlamTick = $this->tick + 600;
            $this->dragonSlam();
        }
    }

    /** Wiki: the dragon rains down TNT. 3 primed TNT over random End players. */
    private function dragonTntRain() : void{
        if($this->world === null || $this->dragon === null){ return; }
        $players = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() === $this->world && $player->isAlive()){ $players[] = $player; }
        }
        if($players === []){ return; }
        for($i = 0; $i < 3; ++$i){
            $victim = $players[array_rand($players)];
            $pos = $victim->getPosition();
            $tnt = new PrimedTNT(new Location($pos->x + random_int(-2, 2), $pos->y + 8, $pos->z + random_int(-2, 2), $this->world, 0.0, 0.0), $this->dragon);
            $tnt->setFuse(30);
            $tnt->spawnToAll();
        }
        $this->plugin->getServer()->broadcastMessage("§5§lTIMELESS DRAGON §r§erains TNT from the sky!");
    }

    /** Close-range fire breath: 3 damage to End players within 5 blocks. */
    private function dragonFireBreath() : void{
        if($this->world === null || $this->dragon === null){ return; }
        $pos = $this->dragon->getPosition();
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $this->world || !$player->isAlive()){ continue; }
            if($player->getPosition()->distance($pos) <= 5.0){
                $player->attack(new EntityDamageByEntityEvent($this->dragon, $player, EntityDamageEvent::CAUSE_FIRE, self::DRAGON_FIRE_BREATH_DAMAGE));
            }
        }
    }

    /** Wiki: when the dragon lands, get out of the way — damage + launch. */
    private function dragonSlam() : void{
        if($this->world === null || $this->dragon === null){ return; }
        $pos = $this->dragon->getPosition();
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $this->world || !$player->isAlive()){ continue; }
            if($player->getPosition()->distance($pos) <= 8.0){
                $player->attack(new EntityDamageByEntityEvent($this->dragon, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, self::DRAGON_SLAM_DAMAGE));
                $player->setMotion(new Vector3(0.0, 1.0, 0.0));
                $player->sendMessage("§5The Timeless Dragon §eslams the ground — get clear!");
            }
        }
    }

    /**
     * Dragon kill rewards. Wiki loot (Godly DPS, Fallen Heroes, lootboxes,
     * Dragon Slayer set) has no item in this plugin, so the drop is
     * approximated with vouchers + diamonds + a warzone Boss Egg (never a
     * dragon egg, per wiki). Amounts and faction points are PLUGIN DEFAULTS.
     */
    private function handleDragonDeath(Human $dragon) : void{
        $killer = null;
        $cause = $dragon->getLastDamageCause();
        if($cause instanceof EntityDamageByEntityEvent){
            $damager = $cause->getDamager();
            if($damager instanceof Player){ $killer = $damager; }
        }
        $world = $dragon->getWorld();
        $pos = $dragon->getPosition();
        $world->dropItem($pos, CosmicEnchantItemCodec::makeVoucher("godly"));
        $world->dropItem($pos, CosmicEnchantItemCodec::makeVoucher("heroic"));
        $world->dropItem($pos, VanillaItems::DIAMOND()->setCount(32));
        $world->dropItem($pos, VanillaItems::GOLDEN_APPLE()->setCount(16));
        $bossNames = FactionCampaignService::bossNames();
        if($bossNames !== []){
            $world->dropItem($pos, FactionCampaignService::makeBossEgg($bossNames[array_rand($bossNames)]));
        }
        $this->lastDragonKill = ["killer" => $killer?->getName(), "time" => time()];
        if($killer !== null){
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($killer->getUniqueId()->toString());
            if($faction !== null){
                // PLUGIN DEFAULT: 1500 points (warzone bosses pay 465–645).
                $this->plugin->getFactionTerritory()->addPoints((string) $faction["faction_id"], 1500, "Timeless Dragon kill");
            }
            $killer->getXpManager()->addXp(2000);
            $this->plugin->getServer()->broadcastMessage("§5§lDRAGON SLAIN! §r§f" . $killer->getName() . " §edefeated §5The Timeless Dragon§e!");
        }else{
            $this->plugin->getServer()->broadcastMessage("§5§lDRAGON SLAIN! §r§eThe Timeless Dragon §ewas defeated.");
        }
        $this->plugin->getLogger()->info("Timeless Dragon slain" . ($killer !== null ? " by " . $killer->getName() : "") . ".");
    }

    /**
     * End Envoy: wiki 4-hour timer, 15–30 chests scaled by End population
     * (same 15 + min(15, players*3) scaling as the warzone envoy), skipped
     * when the End is empty. Heroic chests stay out until the 21-day
     * Heroic Envoys milestone.
     */
    public function spawnEndEnvoyDrops() : bool{
        if($this->world === null || $this->islandCentre === null || !$this->islandBuilt){ return false; }
        $endPlayers = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() === $this->world){ $endPlayers[] = $player; }
        }
        if($endPlayers === []){
            $this->plugin->getLogger()->info("End Envoy skipped: no players in the End.");
            return false;
        }
        $chestCount = self::END_ENVOY_MIN_CHESTS + min(self::END_ENVOY_MAX_CHESTS - self::END_ENVOY_MIN_CHESTS, count($endPlayers) * 3);
        $centre = $this->islandCentre;
        $centreX = (int) floor($centre->x);
        $centreZ = (int) floor($centre->z);
        $placed = 0;
        for($i = 0; $i < $chestCount; ++$i){
            $x = 0;
            $z = 0;
            for($attempt = 0; $attempt < 20; ++$attempt){
                $angle = deg2rad(random_int(0, 359));
                $radius = random_int(28, 38);
                $x = $centreX + (int) round(cos($angle) * $radius);
                $z = $centreZ + (int) round(sin($angle) * $radius);
                if(($x - $centreX) ** 2 + ($z - $centreZ) ** 2 <= 38 * 38){ break; }
            }
            $y = $this->floorY + 1;
            $tier = $this->pickEndEnvoyTier();
            $this->world->setBlockAt($x, $y, $z, VanillaBlocks::CHEST());
            $tile = $this->world->getTileAt($x, $y, $z);
            if(!$tile instanceof Chest){
                $tile = new Chest($this->world, new Vector3($x, $y, $z));
                $this->world->addTile($tile);
            }
            $tile->setName("§5End Envoy Drop");
            $guardian = null;
            if(in_array($tier, self::ENVOY_GUARDED_TIERS, true)){
                $guardian = new \Network\Core\Bots\BotHuman(new Location($x + 0.5, $y + 1, $z + 0.5, $this->world, 0.0, 0.0), BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
                $guardian->setNameTag("§7Undead Guardian");
                $guardian->setNameTagVisible(true);
                $guardian->setNameTagAlwaysVisible(true);
                $guardian->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
                $guardian->spawnToAll();
            }
            $this->endEnvoyChests[] = ["x" => $x, "y" => $y, "z" => $z, "expires" => $this->tick + 36000, "tier" => $tier, "guardian" => $guardian];
            $inventory = $tile->getInventory();
            $inventory->clearAll();
            $inventory->addItem(
                VanillaItems::DIAMOND()->setCount(random_int(2, 8)),
                VanillaItems::GOLDEN_APPLE()->setCount(random_int(1, 3)),
                CosmicEnchantItemCodec::makeVoucher($tier),
                CosmicEnchantItemCodec::makeWhiteScroll()
            );
            if(random_int(1, 4) === 1){
                $inventory->addItem(CosmicEnchantItemCodec::makeEnchantmentOrb());
            }
            // PLUGIN DEFAULT: 1-in-10 End Envoy chests also holds a warzone Boss Egg.
            if(random_int(1, 10) === 1){
                $bossNames = FactionCampaignService::bossNames();
                if($bossNames !== []){
                    $inventory->addItem(FactionCampaignService::makeBossEgg($bossNames[array_rand($bossNames)]));
                }
            }
            foreach([[-1, -1], [-1, 1], [1, -1], [1, 1]] as [$ox, $oz]){
                $this->world->setBlockAt($x + $ox, $y + 1, $z + $oz, VanillaBlocks::OAK_LOG());
                $this->world->setBlockAt($x + $ox, $y + 2, $z + $oz, VanillaBlocks::OAK_LOG());
            }
            $this->world->setBlockAt($x, $y + 3, $z, VanillaBlocks::GLOWSTONE());
            ++$placed;
        }
        $message = "§5§lEND ENVOY DROP! §r§e" . $placed . " supply chests have landed across the End. Fight for the loot!";
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $player->sendMessage($message);
            if($player->getWorld() === $this->world){ $player->sendTitle("§5END ENVOY DROP", "§e" . $placed . " supply chests across the End", 5, 50, 10); }
        }
        $this->plugin->getLogger()->info("End Envoy event spawned " . $placed . " physical supply chests.");
        return true;
    }

    /**
     * Weighted envoy tier roll on the warzone weights (wiki: Simple 50,
     * Unique 31, Elite 25, Ultimate 18, Legendary 7, Heroic 6.55, Godly 2
     * PLUGIN DEFAULT). Heroic is excluded until the 21-day milestone.
     */
    private function pickEndEnvoyTier() : string{
        $weights = FactionCampaignService::envoyTierWeights();
        if(!$this->milestones->isUnlocked("heroic_envoys")){
            unset($weights["heroic"]);
        }
        $total = 0;
        $scaled = [];
        foreach($weights as $tier => $weight){
            $scaled[$tier] = (int) round($weight * 100);
            $total += $scaled[$tier];
        }
        $roll = random_int(1, $total);
        foreach($scaled as $tier => $weight){
            $roll -= $weight;
            if($roll <= 0){ return $tier; }
        }
        return "simple";
    }

    private function cleanupEndEnvoyChests() : void{
        if($this->world === null || $this->endEnvoyChests === []){ return; }
        $remaining = [];
        foreach($this->endEnvoyChests as $entry){
            if((int) ($entry["expires"] ?? 0) > $this->tick){ $remaining[] = $entry; continue; }
            $x = (int) $entry["x"];
            $y = (int) $entry["y"];
            $z = (int) $entry["z"];
            $tile = $this->world->getTileAt($x, $y, $z);
            if($tile instanceof Chest && str_contains($tile->getName(), "End Envoy Drop")){
                $this->world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
            }
        }
        $this->endEnvoyChests = $remaining;
    }
    public function despawnAll() : void{
        if($this->dragon !== null && !$this->dragon->isClosed()){ $this->dragon->close(); }
        $this->dragon = null;
    }
}
