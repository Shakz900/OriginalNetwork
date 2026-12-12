<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Ramsey\Uuid\Uuid;
use Network\Core\Main;
use pocketmine\entity\Location;
use pocketmine\entity\Zombie;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\Position;
use RuntimeException;

/**
 * Two outpost modes live here.
 *
 * LEGACY (kept, pinned by tests/faction-progression.php): four named points
 * (North/South/East/Stronghold) with captureTime() 30s / 120s and baseIncome()
 * 250 / 1000. Do not change those values — tests pin them.
 *
 * PRIMARY / WIKI (new): one tiered outpost (/warp outpost) with Trainee /
 * Hero / Vanilla map tiers (wiki "Outpost" page). Capture rises 0.2% per
 * 2 seconds per capturer (~1000s solo), doubled to release another faction's
 * control; dying in/around it deathbans the player for 8 minutes; monsters
 * (spider/skeleton/zombie, up to 4) spawn around the control point except
 * while Capturing or Under Attack. The active tier is config
 * factions.outpost_tier ("trainee" default) and switchable via setTier().
 */
final class FactionOutpostService extends Task{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "outposts" => [], "progress" => [], "tiered" => ["tier" => "trainee", "owner" => "", "progress" => 0.0, "paid_at" => 0, "last_tick" => 0, "deathbans" => []]];
    private string $path;
    private int $ticks = 0;
    /** @var array<array-key, mixed> */
    private array $points = [];
    /** Live tiered-outpost monsters (entity objects, pruned when dead/closed). */
    private array $tieredMonsters = [];

    // ---- Wiki tiered outpost (Outpost page) ----
    /** Wiki: +0.2% capture per 2 seconds per capturer. Solo capture = 100 / 0.2 * 2s = 1000s. */
    public const TIERED_CAPTURE_PERCENT_PER_2S = 0.2;
    /** Wiki: dying in/around the outpost deathbans the player for 8 minutes. */
    public const TIERED_DEATHBAN_SECONDS = 480;
    public const TIERED_DEFAULT_TIER = "trainee";
    /** Capture radius (blocks) around the tiered control point; also the deathban radius. */
    public const TIERED_RADIUS_BLOCKS = 12;

    /**
     * Wiki "Map configurations": outpost maps ranked by difficulty/rewards
     * (easiest Trainee, hardest Vanilla). Only wiki-stated numbers are
     * filled in; anything the wiki does not publish is null and flagged
     * PLUGIN DEFAULT where a value had to be chosen. Rewards are wired into
     * the live systems (2026-12-11, area 2): XP/mcMMO multipliers via
     * CosmicMiningListener, CosmicEnchantDispatcher and /reclaim, damage
     * buffs via the combat listeners, monster damage via
     * monsterDamageForEntity(); the periodic payouts below (Trainee $/5m,
     * Vanilla F Top points/hour) are wired here. Still unwired: Vanilla
     * "+7.5% chance to block incoming Soul Enchant Damage" (soul-enchant
     * damage has no isolated channel in the combat listeners to block).
     */
    public const TIERS = [
        "trainee" => [
            "name" => "Trainee Outpost",
            "xp_multiplier" => 1.25, "mcmmo_multiplier" => 1.25, "spawner_mob_multiplier" => 2.0,
            "faction_money_per_5m" => 25000, "points_per_hour" => null,
            "alchemist_cost_percent" => -35, "heroic_armor_damage_percent" => 10,
            "bypass_heroic_armor_percent" => 7.5,
            "rewards" => ["1.25x XP", "1.25x mcMMO", "2x mobs from spawners", "$25,000 /f money per 5m", "-35% /alchemist cost", "+10% DMG to players in heroic armor", "+7.5% chance to bypass Heroic Armor defensive buffs"],
            "limitations" => ["≤ Unique enchantments", "No Armor Set Bonuses/Crystals", "No Masks (except Monopoly, Outpost)", "No Pets", "No Item Mods", "Deathban"],
        ],
        "hero" => [
            "name" => "Hero Outpost",
            "xp_multiplier" => 1.5, "mcmmo_multiplier" => 1.5, "spawner_mob_multiplier" => 1.0,
            "faction_money_per_5m" => null, "points_per_hour" => null,
            "book_success_percent" => 10, "book_destroy_percent" => -25,
            "end_loot_multiplier" => 2.0, "soul_enchant_damage_percent" => 10,
            "rewards" => ["1.5x XP", "1.5x mcMMO", "+10% Book Success", "-25% Book Destroy", "2x Loot Multiplier in /warp end", "+10% Soul Enchant Damage"],
            "limitations" => ["≤ Elite enchantments", "No Armor Set Bonuses", "Deathban"],
        ],
        "vanilla" => [
            "name" => "Vanilla Outpost",
            "xp_multiplier" => 1.75, "mcmmo_multiplier" => 1.75, "spawner_mob_multiplier" => 1.5,
            "faction_money_per_5m" => null, "points_per_hour" => 5,
            "tinkerer_xp_percent" => 200, "black_scroll_return_percent" => 10,
            "block_soul_enchant_damage_percent" => 7.5,
            "rewards" => ["1.75x XP", "1.75x mcMMO", "1.5x mobs from spawners", "200% Tinkerer XP payout", "+10% Black Scroll Return", "7x Faction Points per 1h", "+7.5% chance to block incoming Soul Enchant Damage"],
            "limitations" => ["No Custom Enchantments", "No mcMMO", "No Golden Apples", "No Armor Set Bonuses/Crystals", "No Masks (except Monopoly, Outpost)", "No Pets", "No Item Mods", "Deathban", "Regeneration Potions heal 75% less"],
        ],
    ];

    /**
     * Wiki outpost monsters: droves of up to 4 — spider, skeleton, zombie.
     * HP/damage are the wiki's figures (spider 50HP, zombie/skeleton 20HP,
     * all deal 16HP damage). Zombie/skeleton armor is "either 15 or 20"
     * on the wiki, so a spawn picks one of the two (see monsterWave()).
     */
    public const MONSTERS = [
        "spider" => ["health" => 50, "armor" => 0, "damage" => 16],
        "zombie" => ["health" => 20, "armor" => [15, 20], "damage" => 16],
        "skeleton" => ["health" => 20, "armor" => [15, 20], "damage" => 16],
    ];
    public const MONSTER_WAVE_SIZE = 4;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_outposts.json";
        $this->load();
        $this->refreshPoints();
    }

    /** Player lookup by stored uuid string; null when the uuid is not a valid UUID or the player is offline. */
    private function playerByUuid(string $uuid) : ?Player{
        try{
            $player = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($uuid));
        }catch(\Throwable){
            return null;
        }
        return $player instanceof Player ? $player : null;
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["outposts"] ?? null) || !is_array($data["progress"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction outpost save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionOutpostService.php state.");}
    }

    private function refreshPoints() : void{
        // Local adaptation: the wiki describes ONE outpost (/warp outpost) with Trainee / Hero / Vanilla
        // map tiers, not four named points. Our four-point layout (North/South/East/Stronghold) is kept
        // because tests pin captureTime/baseIncome for North and Stronghold; the capture rules below
        // follow the wiki. The wiki's "Stronghold" is a separate loot event, not an outpost tier.
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        $this->points = [
            "North" => new Position($spawn->x, $spawn->y, $spawn->z - 52, $world),
            "South" => new Position($spawn->x, $spawn->y, $spawn->z + 52, $world),
            "East" => new Position($spawn->x + 52, $spawn->y, $spawn->z, $world),
            "Stronghold" => new Position($spawn->x - 72, $spawn->y, $spawn->z - 72, $world)
        ];
    }

    /** Wiki (Outpost): capture rises 0.2% per 2 seconds per capturer, so the rate scales with capturer count. */
    private function presentFactions(Position $point) : array{
        $factions = [];
        $counts = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $point->getWorld() || $player->getPosition()->distanceSquared($point) > 144){ continue; }
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($faction !== null){
                $id = (string)$faction["faction_id"];
                $factions[$id] = $faction;
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        }
        return [$factions, $counts];
    }

    /** Wiki (Outpost): if an outpost is held by another faction, their control must first be released, which takes double the capture time. */
    private function requiredCaptureTime(string $name, string $factionId) : float{
        $owner = (string)($this->state["outposts"][$name]["owner"] ?? "");
        $required = (float)$this->captureTime($name);
        if($owner !== "" && $owner !== $factionId){ $required *= 2; }
        return $required;
    }

    private function baseIncome(string $name) : int{
        return $name === "Stronghold" ? 1000 : 250;
    }

    private function captureTime(string $name) : int{
        return $name === "Stronghold" ? 120 : 30;
    }

    // ---- Tiered (wiki) outpost: pure logic ----

    /** All tier definitions, keyed "trainee" | "hero" | "vanilla". */
    public static function tiers() : array{ return self::TIERS; }

    public static function tierRewards(string $tier) : ?array{
        return self::TIERS[strtolower(trim($tier))] ?? null;
    }

    public static function isTier(string $tier) : bool{
        return isset(self::TIERS[strtolower(trim($tier))]);
    }

    /**
     * Wiki capture: +0.2% per 2s per capturer, multiplied by the Outpost
     * Control faction upgrade (captureSpeedPercent). Elapsed seconds are
     * real time, so the rate is correct whatever the task cadence is.
     */
    public static function capturePercentGain(int $capturers, float $speedMultiplier, float $elapsedSeconds) : float{
        if($capturers <= 0 || $elapsedSeconds <= 0){ return 0.0; }
        return self::TIERED_CAPTURE_PERCENT_PER_2S * $capturers * $speedMultiplier * ($elapsedSeconds / 2.0);
    }

    /** Wiki: 0.2%/2s solo = 1000 seconds to capture. Doubled (2000s) to release another faction's control. */
    public static function soloCaptureSeconds() : float{
        return 100.0 / self::TIERED_CAPTURE_PERCENT_PER_2S * 2.0;
    }

    public static function deathbanUntil(int $now, int $seconds = self::TIERED_DEATHBAN_SECONDS) : int{
        return $now + $seconds;
    }

    /** Wiki monster stats for a type, or null for an unknown type. */
    public static function monsterStats(string $type) : ?array{
        return self::MONSTERS[strtolower(trim($type))] ?? null;
    }

    /**
     * A monster wave: up to 4 types (spider/skeleton/zombie). With a seed the
     * wave is deterministic (tests); without one it is random. Zombie and
     * skeleton armor picks one of the wiki's two values (15 or 20).
     * @return array<int,array{type:string,health:int,armor:int,damage:int}>
     */
    public static function monsterWave(int $count = self::MONSTER_WAVE_SIZE, ?int $seed = null) : array{
        $count = max(0, min(self::MONSTER_WAVE_SIZE, $count));
        $types = array_keys(self::MONSTERS);
        $wave = [];
        for($i = 0; $i < $count; ++$i){
            $type = $seed !== null ? $types[($seed + $i) % count($types)] : $types[random_int(0, count($types) - 1)];
            $stats = self::MONSTERS[$type];
            $armor = is_array($stats["armor"]) ? ($seed !== null ? $stats["armor"][($seed + $i) % count($stats["armor"])] : $stats["armor"][random_int(0, count($stats["armor"]) - 1)]) : $stats["armor"];
            $wave[] = ["type" => $type, "health" => (int)$stats["health"], "armor" => (int)$armor, "damage" => (int)$stats["damage"]];
        }
        return $wave;
    }

    /** Wiki: monsters do NOT spawn during 'Under Attack' and 'Capturing' states. */
    public static function shouldSpawnMonsters(string $stateLabel) : bool{
        return !in_array($stateLabel, ["Under Attack", "Capturing"], true);
    }

    // ---- Tiered (wiki) outpost: instance state ----

    public function getTier() : string{
        $tier = strtolower((string)($this->state["tiered"]["tier"] ?? self::TIERED_DEFAULT_TIER));
        return self::isTier($tier) ? $tier : self::TIERED_DEFAULT_TIER;
    }

    /** Switch the active map tier (e.g. per-map config). Resets owner/progress. Returns false for an unknown tier. */
    public function setTier(string $tier) : bool{
        $tier = strtolower(trim($tier));
        if(!self::isTier($tier)){ return false; }
        $this->state["tiered"] = ["tier" => $tier, "owner" => "", "progress" => 0.0, "paid_at" => time(), "last_tick" => time(), "deathbans" => $this->state["tiered"]["deathbans"] ?? []];
        $this->save();
        return true;
    }

    public function tieredPoint() : Position{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        return new Position($spawn->x, $spawn->y, $spawn->z, $world);
    }

    public function getTieredOwner() : string{
        return (string)($this->state["tiered"]["owner"] ?? "");
    }

    public function getTieredProgress() : float{
        return (float)($this->state["tiered"]["progress"] ?? 0.0);
    }

    /** Wiki XP multiplier for the controlling faction on the active tier (1.25 / 1.5 / 1.75). */
    public function xpMultiplier() : float{
        return (float)(self::TIERS[$this->getTier()]["xp_multiplier"] ?? 1.0);
    }

    public function mcmmoMultiplier() : float{
        return (float)(self::TIERS[$this->getTier()]["mcmmo_multiplier"] ?? 1.0);
    }

    public function spawnerMobMultiplier() : float{
        return (float)(self::TIERS[$this->getTier()]["spawner_mob_multiplier"] ?? 1.0);
    }

    // ---- Tiered-outpost ownership hooks (wired 2026-12-11) ----

    /** True when $factionId controls the tiered outpost. */
    public function ownsTieredOutpost(string $factionId) : bool{
        return $factionId !== "" && $this->getTieredOwner() === $factionId;
    }

    /** Tier definition for the faction controlling the tiered outpost, or null when it controls none. */
    public function tierDefForFaction(string $factionId) : ?array{
        if(!$this->ownsTieredOutpost($factionId)){ return null; }
        return self::TIERS[$this->getTier()] ?? null;
    }

    /** Wiki XP multiplier for a faction (1.25/1.5/1.75 when it owns the tiered outpost, else 1.0). Wired into mining XP drops. */
    public function xpMultiplierForFaction(string $factionId) : float{
        return (float)($this->tierDefForFaction($factionId)["xp_multiplier"] ?? 1.0);
    }

    /** Wiki mcMMO multiplier for a faction (1.25/1.5/1.75 when it owns the tiered outpost, else 1.0). Wired into xp_bonus procs and /reclaim credit. */
    public function mcmmoMultiplierForFaction(string $factionId) : float{
        return (float)($this->tierDefForFaction($factionId)["mcmmo_multiplier"] ?? 1.0);
    }

    /** Wiki Trainee perk: +10% damage to players in heroic armour (0 when the faction does not own the Trainee outpost). */
    public function heroicDamagePercentForFaction(string $factionId) : int{
        return (int)($this->tierDefForFaction($factionId)["heroic_armor_damage_percent"] ?? 0);
    }

    /** Wiki Hero perk: +10% Soul Enchant damage (0 when the faction does not own the Hero outpost). */
    public function soulEnchantDamagePercentForFaction(string $factionId) : int{
        return (int)($this->tierDefForFaction($factionId)["soul_enchant_damage_percent"] ?? 0);
    }

    /** Wiki Trainee perk: +7.5% chance to bypass Heroic Armor defensive buffs (0 when the faction does not own the Trainee outpost). */
    public function bypassHeroicPercentForFaction(string $factionId) : float{
        return (float)($this->tierDefForFaction($factionId)["bypass_heroic_armor_percent"] ?? 0.0);
    }

    /** True when a live tiered-outpost monster has this entity id. */
    public function isTieredMonster(int $entityId) : bool{
        foreach($this->tieredMonsters as $monster){
            if($monster instanceof \pocketmine\entity\Entity && $monster->getId() === $entityId){ return true; }
        }
        return false;
    }

    /**
     * Wiki outpost-monster damage (16 HP) for a tiered-outpost monster, or
     * null for anything else. Wired into CosmicGearCombatListener: a
     * monster hit sets the event damage to 16 instead of the vanilla mob
     * attack value. Prunes dead/closed monsters first so stale ids never
     * match.
     */
    public function monsterDamageForEntity(int $entityId) : ?float{
        $this->tieredMonsters = array_values(array_filter($this->tieredMonsters, static fn($m) => $m instanceof \pocketmine\entity\Entity && !$m->isClosed() && $m->isAlive()));
        return $this->isTieredMonster($entityId) ? \Network\Core\Gear\CosmicBuffResolver::OUTPOST_MONSTER_DAMAGE : null;
    }

    /** Wiki: dying in/around the outpost deathbans the player for 8 minutes (5 minutes for Heroic+ ranks — wiki Player Ranks). */
    public function applyDeathban(string $uuid, ?int $now = null, ?int $seconds = null) : int{
        $until = self::deathbanUntil($now ?? time(), $seconds ?? self::TIERED_DEATHBAN_SECONDS);
        $this->state["tiered"]["deathbans"][$uuid] = $until;
        $this->save();
        return $until;
    }

    /** Deathban length for a player: 8 minutes, or 5 minutes for Heroic+ ranks (wiki Player Ranks). */
    public function deathbanSecondsFor(string $uuid) : int{
        return \Network\Core\Player\RankService::deathbanSeconds($this->plugin->getRanks()->getRank($uuid));
    }

    public function isDeathbanned(string $uuid, ?int $now = null) : bool{
        return $this->deathbanRemainingSeconds($uuid, $now) > 0;
    }

    public function deathbanRemainingSeconds(string $uuid, ?int $now = null) : int{
        $until = (int)($this->state["tiered"]["deathbans"][$uuid] ?? 0);
        return max(0, $until - ($now ?? time()));
    }

    /** Death handler: a death at the tiered outpost starts the 8-minute deathban. Called by FactionOutpostListener (this service is a Task, not a Listener, so the pinned tests' Task-only stubs keep loading it). */
    public function onDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        $point = $this->tieredPoint();
        if($player->getWorld() !== $point->getWorld()){ return; }
        if($player->getPosition()->distanceSquared($point) > self::TIERED_RADIUS_BLOCKS * self::TIERED_RADIUS_BLOCKS){ return; }
        $seconds = $this->deathbanSecondsFor($player->getUniqueId()->toString());
        $until = $this->applyDeathban($player->getUniqueId()->toString(), null, $seconds);
        $player->sendMessage("§cOutpost deathban: you cannot re-enter the outpost for " . (int)($seconds / 60) . " minutes §7(until " . date("H:i:s", $until) . ").");
    }

    private function tieredStateLabel() : string{
        $owner = $this->getTieredOwner();
        $progress = $this->getTieredProgress();
        if($owner === ""){ return $progress > 0 ? "Capturing" : "Idle"; }
        return $progress > 0 && $progress < 100.0 ? "Under Attack" : "Controlled";
    }

    /** Spawn one wiki monster wave around the tiered control point (up to 4 alive). */
    private function spawnTieredMonsterWave(Position $point) : void{
        $this->tieredMonsters = array_values(array_filter($this->tieredMonsters, static fn($m) => $m instanceof \pocketmine\entity\Entity && !$m->isClosed() && $m->isAlive()));
        if(count($this->tieredMonsters) >= self::MONSTER_WAVE_SIZE){ return; }
        $world = $point->getWorld();
        foreach(self::monsterWave(self::MONSTER_WAVE_SIZE - count($this->tieredMonsters)) as $i => $spec){
            $angle = deg2rad($i * 90.0 + 45.0);
            $loc = new Location($point->x + cos($angle) * 4.0, $point->y, $point->z + sin($angle) * 4.0, $world, 0.0, 0.0);
            // Axolotl 5.51.3 ships no Skeleton/Spider (or any other hostile
            // mob) entity class — only Zombie. The wave still spawns with the
            // wiki type in its name tag and its spec health; only the body
            // is a zombie.
            $monster = new Zombie($loc);
            $monster->setMaxHealth($spec["health"]);
            $monster->setHealth((float)$spec["health"]);
            $monster->setNameTag("§cOutpost " . ucfirst($spec["type"]) . " §7(" . $spec["health"] . " HP)");
            $monster->setNameTagVisible(true);
            $monster->spawnToAll();
            $this->tieredMonsters[] = $monster;
        }
    }

    /**
     * Wiki tiered-outpost tick (elapsed-time based, so the 20s onRun cadence
     * does not distort the 0.2%/2s rate): capture progress, release-doubling,
     * one-outpost-per-faction, and the tier's periodic payout.
     */
    private function tickTieredOutpost() : void{
        $now = time();
        $tiered = $this->state["tiered"];
        $last = (int)($tiered["last_tick"] ?? 0);
        if($last <= 0){ $this->state["tiered"]["last_tick"] = $now; $this->save(); return; }
        $elapsed = max(0, $now - $last);
        $this->state["tiered"]["last_tick"] = $now;
        $point = $this->tieredPoint();
        [$present, $counts] = $this->presentFactions($point);
        $label = $this->tieredStateLabel();
        if($this->shouldSpawnMonsters($label)){ $this->spawnTieredMonsterWave($point); }
        if(count($present) === 0){
            $this->payTieredIncome($now);
            $this->save();
            return;
        }
        if(count($present) > 1){
            $this->save();
            return;
        }
        $factionId = (string)array_key_first($present);
        $faction = $present[$factionId];
        $owner = $this->getTieredOwner();
        if($owner === $factionId){
            // Securing / holding: no progress needed, periodic payout still accrues.
            $this->payTieredIncome($now);
            $this->save();
            return;
        }
        $speed = 1 + $this->plugin->getFactionProgression()->captureSpeedPercent($factionId) / 100;
        $gain = self::capturePercentGain((int)($counts[$factionId] ?? 1), $speed, (float)$elapsed);
        // Wiki: releasing another faction's control takes double the capture time.
        $target = $owner !== "" ? 200.0 : 100.0;
        $progress = min($target, (float)($tiered["progress"] ?? 0.0) + $gain);
        $this->state["tiered"]["progress"] = $progress;
        if($progress >= $target){
            $previous = $owner !== "" ? ($this->plugin->getDatabase()->getFactionById($owner)["name"] ?? "Unknown") : "Unclaimed";
            // Wiki: a faction may control only 1 outpost at a time (tiered + legacy).
            $this->purgeFaction($factionId);
            $this->state["tiered"] = ["tier" => $this->getTier(), "owner" => $factionId, "progress" => 100.0, "paid_at" => $now, "last_tick" => $now, "deathbans" => $this->state["tiered"]["deathbans"] ?? []];
            $this->plugin->getFactionProgression()->addXp($factionId, 500, $this->getTier() . " outpost capture");
            $this->plugin->getFactionWars()->addScore($factionId, 50, $this->getTier() . " outpost capture");
            $this->save();
            $this->plugin->getServer()->broadcastMessage("§6OUTPOST CAPTURED §8» §f" . $faction["name"] . " §7captured the " . self::TIERS[$this->getTier()]["name"] . " from " . $previous . ".");
        }else{
            $this->save();
        }
    }

    /** Tier periodic payout while held: Trainee $25,000 /f money per 5m; Vanilla 5 F Top points per hour (wiki base rate). */
    private function payTieredIncome(int $now) : void{
        $owner = $this->getTieredOwner();
        if($owner === ""){ return; }
        // Audit fix: an outpost only pays while its owner is present in the
        // world — a player faction needs an online member, an AI faction
        // needs a living AI agent. Empty-server payouts were free money.
        if(!$this->ownerHasPresence($owner)){ return; }
        $tier = self::TIERS[$this->getTier()];
        $paidAt = (int)($this->state["tiered"]["paid_at"] ?? 0);
        $money = $tier["faction_money_per_5m"] ?? null;
        if(is_int($money) && $now - $paidAt >= 300){
            if($this->plugin->getEconomy()->creditFactionBank($owner, $money, "Tiered Outpost (" . $this->getTier() . ") income")){
                $this->state["tiered"]["paid_at"] = $now;
            }
            return;
        }
        $points = $tier["points_per_hour"] ?? null;
        if(is_int($points) && $now - $paidAt >= 3600){
            $this->plugin->getFactionTerritory()->addPoints($owner, $points, "Tiered Outpost (" . $this->getTier() . ") hourly points");
            $this->state["tiered"]["paid_at"] = $now;
        }
    }

    /**
     * True when the owning faction is actually present in the world: an
     * online member for a player faction (owner id is a faction uuid), or
     * a living AI agent for an AI faction (owner id "ai:<faction-id>").
     * Pure over the inputs so tests can verify the rule without a server.
     */
    public static function ownerPresent(bool $isAiOwner, array $onlineMemberUuids, array $liveAiAgentIds, string $ownerId) : bool{
        if($isAiOwner){
            $aiId = str_starts_with($ownerId, "ai:") ? substr($ownerId, 3) : $ownerId;
            return in_array($aiId, $liveAiAgentIds, true);
        }
        return $onlineMemberUuids !== [];
    }

    private function ownerHasPresence(string $ownerId) : bool{
        if(str_starts_with($ownerId, "ai:")){
            $aiId = substr($ownerId, 3);
            $campaign = $this->plugin->getFactionCampaign();
            if($campaign === null || !$campaign->isReady()){ return false; }
            foreach($campaign->getAiAgents() as $fid => $roles){
                if((string)$fid !== $aiId){ continue; }
                foreach($roles as $role){
                    $npc = $role["npc"] ?? null;
                    if($npc instanceof \pocketmine\entity\Human && !$npc->isClosed() && $npc->isAlive()){
                        return true;
                    }
                }
            }
            return false;
        }
        $memberUuids = [];
        foreach($this->plugin->getDatabase()->getFactionMembers($ownerId) as $member){
            $memberUuids[] = (string)$member["uuid"];
        }
        $online = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(in_array($player->getUniqueId()->toString(), $memberUuids, true)){
                $online[] = $player->getUniqueId()->toString();
            }
        }
        return self::ownerPresent(false, $online, [], $ownerId);
    }

    public function onRun() : void{
        ++$this->ticks;
        if($this->ticks % 20 !== 0){ return; }
        // Primary wiki outpost (tiered) ticks on elapsed real time.
        $this->tickTieredOutpost();
        foreach($this->points as $name => $point){
            [$present, $counts] = $this->presentFactions($point);
            // Solo-first: AI faction scouts contest outposts too, or the
            // solo player captures every outpost unopposed.
            $campaign=$this->plugin->getFactionCampaign();
            if($campaign!==null && $campaign->isReady()){
                foreach($campaign->getAiAgents() as $fid=>$roles){
                    $scout=$roles["scout"]??null;
                    $npc=$scout["npc"]??null;
                    if(!$npc instanceof \pocketmine\entity\Human || $npc->isClosed() || !$npc->isAlive()){continue;}
                    if($npc->getWorld()!==$point->getWorld() || $npc->getPosition()->distanceSquared($point)>144){continue;}
                    $fname=(string)$fid;
                    foreach($campaign->getFactions() as $f){if((string)$f["id"]===(string)$fid){$fname=(string)$f["name"];break;}}
                    $present["ai:".$fid]=["faction_id"=>"ai:".$fid,"name"=>$fname];
                    $counts["ai:".$fid]=($counts["ai:".$fid]??0)+1;
                }
            }
            // Wiki (Outpost): a conquering faction holds control for as long as it remains in their
            // control — there is no 24h expiry. (The wiki's "24/7" is the event frequency, not a
            // per-capture timer; the old 24h expiry block was removed for this reason.)
            $ownedId = (string)($this->state["outposts"][$name]["owner"] ?? "");
            if(count($present) === 0){
                // Audit fix: no payout when nobody is present — the owner
                // must have a member (or AI agent) in the world.
                if($ownedId !== "" && $this->ownerHasPresence($ownedId) && time() - (int)($this->state["outposts"][$name]["paid_at"] ?? 0) >= 60){
                    if($this->plugin->getEconomy()->creditFactionBank($ownedId, (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($ownedId)) / 100), "Outpost " . $name . " income")){
                        $this->state["outposts"][$name]["paid_at"] = time();
                        $this->save();
                    }
                }
                unset($this->state["progress"][$name]);
                continue;
            }
            if(count($present) > 1){
                $ids=array_keys($present);
                $primary=(string)$ids[0];
                $hostile=false;
                foreach(array_slice($ids,1) as $otherId){
                    if(!in_array($this->plugin->getFactionDiplomacy()->relation($primary,(string)$otherId),["ally","truce"],true)){
                        $hostile=true;
                        break;
                    }
                }
                if($hostile){unset($this->state["progress"][$name]);continue;}
                $current=(string)($this->state["progress"][$name]["faction"]??"");
                if($current!=="" && isset($present[$current])){$primary=$current;}
                $present=[$primary=>$present[$primary]];
                $counts=[$primary=>$counts[$primary]];
            }
            if(count($present) !== 1){
                unset($this->state["progress"][$name]);
                continue;
            }
            $factionId = (string)array_key_first($present);
            $faction = $present[$factionId];
            $owner = (string)($this->state["outposts"][$name]["owner"] ?? "");
            if($owner === $factionId){
                $last = (int)($this->state["outposts"][$name]["paid_at"] ?? 0);
                // Audit fix: holding payout needs the owner present too —
                // presentFactions already proves a member is on the point
                // here, but keep the gate explicit for the tiered path.
                if(time() - $last >= 60 && $this->ownerHasPresence($owner)){
                    if($this->plugin->getEconomy()->creditFactionBank($factionId, (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($factionId)) / 100), "Outpost " . $name . " income")){
                        $this->state["outposts"][$name]["paid_at"] = time();
                        $this->save();
                    }
                }
                unset($this->state["progress"][$name]);
                continue;
            }
            $progress = $this->state["progress"][$name] ?? ["faction" => $factionId, "seconds" => 0];
            if(($progress["faction"] ?? "") !== $factionId){ $progress = ["faction" => $factionId, "seconds" => 0]; }
            // Wiki: 0.2% per 2s per capturer, so progress scales with the number of capturers on the
            // point; the Outpost Control faction upgrade speeds capture further.
            $rate = (int)$counts[$factionId] * (1 + $this->plugin->getFactionProgression()->captureSpeedPercent($factionId) / 100);
            $progress["seconds"] = (float)$progress["seconds"] + $rate;
            $this->state["progress"][$name] = $progress;
            if($progress["seconds"] >= $this->requiredCaptureTime($name, $factionId)){
                $previous = $owner !== "" ? ($this->plugin->getDatabase()->getFactionById($owner)["name"] ?? (str_starts_with($owner,"ai:")?substr($owner,3):"Unknown")) : "Unclaimed";
                // Wiki (Outpost): a faction may control only 1 outpost at a time.
                foreach($this->state["outposts"] as $otherName => $other){
                    if($otherName !== $name && ($other["owner"] ?? "") === $factionId){
                        unset($this->state["outposts"][$otherName]);
                        $this->plugin->getServer()->broadcastMessage("§6OUTPOST RELEASED §8» §f" . $faction["name"] . " §7gave up " . $otherName . " Outpost to hold " . $name . " (one outpost per faction).");
                    }
                }
                $this->state["outposts"][$name] = ["owner" => $factionId, "captured_at" => time(), "paid_at" => time()];
                $this->plugin->getFactionProgression()->addXp($factionId, $name === "Stronghold" ? 1500 : 500, strtolower($name) . " capture");
                $this->plugin->getFactionWars()->addScore($factionId, $name === "Stronghold" ? 150 : 50, $name . " outpost capture");
                unset($this->state["progress"][$name]);
                $this->save();
                $this->plugin->getServer()->broadcastMessage("§6OUTPOST CAPTURED §8» §f" . $faction["name"] . " §7captured " . $name . " Outpost from " . $previous . ".");
                // Quest hook: every online member of the capturing faction
                // progresses the wiki "Outpost Capturer" daily quest.
                foreach($this->plugin->getDatabase()->getFactionMembers($factionId) as $member){
                    $memberPlayer = $this->playerByUuid((string)$member["uuid"]);
                    if($memberPlayer !== null && $memberPlayer->isOnline()){
                        $this->plugin->getQuests()->recordEvent((string)$member["uuid"], \Network\Core\Player\QuestService::EVENT_OUTPOST, 1);
                    }
                }
            }else{
                $this->state["progress"][$name] = $progress;
                if($this->ticks % 100 === 0){ $this->save(); }
            }
        }
    }

    /** Wiki (Outpost) capture states: Idle / Capturing / Securing / Contested / Under Attack / Controlled. */
    private function captureStateLabel(string $name, Position $point) : string{
        $owner = (string)($this->state["outposts"][$name]["owner"] ?? "");
        $progress = $this->state["progress"][$name] ?? null;
        [$present, $counts] = $this->presentFactions($point);
        if(count($present) > 1){
            $ids = array_keys($present);
            foreach(array_slice($ids, 1) as $otherId){
                if(!in_array($this->plugin->getFactionDiplomacy()->relation((string)$ids[0], (string)$otherId), ["ally", "truce"], true)){
                    return "Contested";
                }
            }
        }
        if($owner === ""){
            return is_array($progress) ? "Capturing" : "Idle";
        }
        if(is_array($progress)){
            return ((string)($progress["faction"] ?? "") === $owner) ? "Securing" : "Under Attack";
        }
        return "Controlled";
    }

    public function show(Player $player) : void{
        // Primary wiki outpost (tiered) first.
        $tier = self::TIERS[$this->getTier()];
        $tierOwnerId = $this->getTieredOwner();
        $tierOwner = $tierOwnerId !== "" ? $this->plugin->getDatabase()->getFactionById($tierOwnerId) : null;
        $tierLabel = $tierOwner["name"] ?? (str_starts_with($tierOwnerId, "ai:") ? substr($tierOwnerId, 3) : "Unclaimed");
        $player->sendMessage("§6§lTIERED OUTPOST §7— §f" . $tier["name"] . " §8[" . $this->tieredStateLabel() . "]");
        $player->sendMessage("§eOwner: §f" . $tierLabel . " §7| §eCapture: §f" . round($this->getTieredProgress(), 1) . "% §7(0.2% per 2s per capturer, ~1000s solo; double to release)");
        $player->sendMessage("§7Rewards: §f" . implode(", ", $tier["rewards"]));
        $player->sendMessage("§7Limits: §f" . implode(", ", $tier["limitations"]));
        if($this->isDeathbanned($player->getUniqueId()->toString())){
            $player->sendMessage("§cYou are deathbanned from the outpost for " . $this->deathbanRemainingSeconds($player->getUniqueId()->toString()) . "s more.");
        }
        $player->sendMessage("§6§lFACTION OUTPOSTS §7— §flegacy points");
        foreach($this->points as $name => $point){
            $ownerId = (string)($this->state["outposts"][$name]["owner"] ?? "");
            $owner = $ownerId !== "" ? $this->plugin->getDatabase()->getFactionById($ownerId) : null;
            $label = $owner["name"] ?? (str_starts_with($ownerId,"ai:")?substr($ownerId,3):"Unclaimed");
            $progress = $this->state["progress"][$name] ?? null;
            $income = (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($ownerId)) / 100);
            $extra = "";
            if(is_array($progress)){
                $required = $this->requiredCaptureTime($name, (string)($progress["faction"] ?? ""));
                $percent = $required > 0 ? min(100, (int)round((float)$progress["seconds"] / $required * 100)) : 0;
                $extra = " §e(" . $percent . "% capturing)";
            }
            $player->sendMessage("§e" . $name . ": §f" . $label . " §8[" . $this->captureStateLabel($name, $point) . "]" . $extra . " §7| $" . number_format($income) . "/min");
        }
    }

    public function purgeFaction(string $factionId) : void{
        foreach($this->state["outposts"] as $name => $entry){
            if(($entry["owner"] ?? "") === $factionId){ unset($this->state["outposts"][$name]); }
        }
        foreach($this->state["progress"] as $name => $entry){
            if(($entry["faction"] ?? "") === $factionId){ unset($this->state["progress"][$name]); }
        }
        if(($this->state["tiered"]["owner"] ?? "") === $factionId){
            $this->state["tiered"]["owner"] = "";
            $this->state["tiered"]["progress"] = 0.0;
        }
        $this->save();
    }
}
