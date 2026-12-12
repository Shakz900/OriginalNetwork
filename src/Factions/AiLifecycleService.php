<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Bots\BotGearProgression;
use Network\Core\Bots\BotRole;
use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Storage\JsonFileStore;

/**
 * Faction lifecycle authority (Shaakir, 2026-12-12 09:27-09:30 GMT).
 *
 * The simulation must represent the game: 20 cosmic AI factions plus
 * the MAIN named estate factions — Hoxton (Shaakir's player faction)
 * allied with Homerton, HollyST, Pembury and at war with
 * LondonFields, Amhurst, BethnalGreen, RR, Kingsmead. The named
 * factions are primary (prominent in world/reports/leaderboards/
 * diplomacy/wars/economy); the cosmic 20 are AI factions alongside
 * them. Neither set replaces the other.
 *
 * This service is the single authority both the live director/
 * campaign/Main tick and the headless simulation use for:
 *  - SOTW phase gates (what may be built/listed when),
 *  - individual member records (equipment, kills, deaths, assists,
 *    XP ground/spent, books, received pieces, task, achievements),
 *  - the equipment registry: every cosmic set piece has a unique id,
 *    exact slot/set/enchants, provenance (envoy/loot/lootbox/event/
 *    AH/trade source, time), owner and status
 *    (stored/equipped/listed/sold/lost/retired) with a history trail.
 *    Pieces are ACQUIRED, never manufactured from vanilla resources;
 *    G-Set/God tier is derived from enchants actually applied to the
 *    cosmic piece (CosmicProgressionService::derivedTier),
 *  - strategic equipment distribution (best fighter/defender/
 *    frontline/engineer by context, never a random recruit),
 *  - need-based AH surplus/buy decisions (the 12/hour cap is a hard
 *    maximum, never a target; nothing listed that members need),
 *  - combat accounting from actual participant equipment/skill:
 *    damage exchanges, kills attributed to the member whose damage
 *    depleted the victim, assists, potions, equipment lost,
 *    retreat by personality, territory outcome. Faction totals
 *    reconcile with member records by construction.
 *
 * Nothing here manufactures statistics: pieces exist only when a
 * real acquisition source granted them; kills exist
 * only when modelled damage from an actual equipped member depletes
 * an actual opponent. Gear stage derives from equipped pieces via
 * BotGearProgression stages — a faction gear_xp number is not a
 * substitute and is no longer used for progression.
 */
final class AiLifecycleService{
    /** The 20 cosmic AI factions (exact names, Shaakir 09:27). */
    public const COSMIC_FACTIONS = [
        "VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall",
        "IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter",
        "SkyReapers","Obsidian","RiftWalkers","CosmicForge","Frostborn",
        "CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge",
    ];
    /** Starting roster sizes for the cosmic 20 (campaign SIZES). */
    public const COSMIC_SIZES = [30,28,26,24,22,20,18,16,15,14,13,12,11,10,9,8,7,6,5,4];

    /**
     * MAIN named estate factions (Shaakir 09:29/09:30): Hoxton is his
     * player faction; the other eight are AI factions with real
     * rosters/bases/economy/diplomacy, prominent alongside the 20.
     * Sizes are main-faction scale. Base ring is closer to spawn than
     * the cosmic ring so they are the factions a player meets first.
     *
     * @var array<string,array{size:int,relation:string,angle:int}>
     */
    public const NAMED_AI_FACTIONS = [
        "Homerton"     => ["size" => 24, "relation" => "ally",  "angle" => 20],
        "HollyST"      => ["size" => 20, "relation" => "ally",  "angle" => 65],
        "Pembury"      => ["size" => 18, "relation" => "ally",  "angle" => 110],
        "LondonFields" => ["size" => 26, "relation" => "enemy", "angle" => 155],
        "Amhurst"      => ["size" => 22, "relation" => "enemy", "angle" => 200],
        "BethnalGreen" => ["size" => 24, "relation" => "enemy", "angle" => 245],
        "RR"           => ["size" => 16, "relation" => "enemy", "angle" => 290],
        "Kingsmead"    => ["size" => 28, "relation" => "enemy", "angle" => 335],
    ];
    public const PLAYER_FACTION = "Hoxton";
    /** Config key for the player who owns Hoxton (not hardcoded logic). */
    public const OWNER_CONFIG_KEY = "standing-factions.owner-name";

    public static function factionId(string $name) : string{ return strtolower($name); }
    public static function isNamedMain(string $factionId) : bool{
        foreach(self::NAMED_AI_FACTIONS as $name => $_){
            if(self::factionId($name) === $factionId){ return true; }
        }
        return $factionId === self::factionId(self::PLAYER_FACTION);
    }
    /** Standing relation of a named AI faction to Hoxton, or null. */
    public static function standingRelation(string $factionId) : ?string{
        foreach(self::NAMED_AI_FACTIONS as $name => $def){
            if(self::factionId($name) === $factionId){ return $def["relation"]; }
        }
        return null;
    }
    /** @return array<int,string> display names: main named first, then cosmic 20 */
    public static function allAiFactionNames() : array{
        return array_merge(array_keys(self::NAMED_AI_FACTIONS), self::COSMIC_FACTIONS);
    }
    public static function displayName(string $factionId) : string{
        foreach(self::allAiFactionNames() as $name){
            if(self::factionId($name) === $factionId){ return $name; }
        }
        return $factionId === self::factionId(self::PLAYER_FACTION) ? self::PLAYER_FACTION : $factionId;
    }

    // ---- SOTW phase gates ----
    /**
     * Progression phases by season age. Targets calibrated to the
     * cosmic loop: a G-Set piece needs a specialty set piece from
     * envoy/loot/lootbox/event/AH plus hours of spawner XP spent at
     * the Enchanter on books that actually apply, so the first
     * legitimate G piece cannot complete before ~6h even for a rich,
     * organised faction; a full God set is days of work.
     *
     * @var array<int,array{id:string,until:int,label:string}>
     */
    public const PHASES = [
        ["id" => "sotw_claim",       "until" => 3600,   "label" => "0-1h scout/claim/base/first envoys"],
        ["id" => "processing",       "until" => 10800,  "label" => "1-3h spawner XP/enchanter/early cosmic sets"],
        ["id" => "advanced_gather",  "until" => 21600,  "label" => "3-6h envoys/bosses, legendary books, set building"],
        ["id" => "first_advanced",   "until" => 43200,  "label" => "6-12h first advanced pieces"],
        ["id" => "divergence",       "until" => 86400,  "label" => "12-24h meaningful progression"],
        ["id" => "established",      "until" => 259200, "label" => "days 2-3 competitive advantage"],
        ["id" => "mature",           "until" => PHP_INT_MAX, "label" => "days 4-7 established factions"],
    ];
    public static function phaseIndex(int $seasonAgeSeconds) : int{
        foreach(self::PHASES as $i => $phase){
            if($seasonAgeSeconds < $phase["until"]){ return $i; }
        }
        return count(self::PHASES) - 1;
    }
    public static function phaseId(int $seasonAgeSeconds) : string{
        return self::PHASES[self::phaseIndex($seasonAgeSeconds)]["id"];
    }
    /** Minimum phase index at which a derived tier may first appear. */
    public static function minPhaseForTier(string $tier) : int{
        return match($tier){
            "cosmic", "enchanted" => 0,
            "gset" => 2,   // 3-6h at earliest: piece + XP + applied books
            "god" => 4,    // 12-24h at earliest
            default => 0,
        };
    }
    /** AH listings a faction may hold unsold at this phase (cap, not target). */
    public static function maxUnsoldListings(int $seasonAgeSeconds) : int{
        return [0, 2, 3, 4, 6, 8, 8][self::phaseIndex($seasonAgeSeconds)];
    }

    // ---- Equipment model: cosmic sets, built up with enchants ----
    public const SLOTS = ["helmet", "chestplate", "leggings", "boots", "weapon"];
    /**
     * Gear tier value per DERIVED tier. A bare specialty set piece is
     * already real progression; enchants applied to it raise it to
     * enchanted, then G-Set, then God. Legacy vanilla tiers keep
     * values only so old saves can be read and retired honestly.
     */
    public const TIER_VALUE = ["none" => 0, "legacy" => 0,
        "leather" => 1, "iron" => 2, "diamond" => 3,
        "cosmic" => 3, "enchanted" => 4, "gset" => 5, "god" => 6];
    /** Tiers that exist in the cosmic model (everything else is legacy). */
    public const COSMIC_TIERS = ["cosmic", "enchanted", "gset", "god"];

    /** Reference value of a piece in its current state. */
    public static function pieceValue(array $piece) : int{
        return CosmicProgressionService::pieceValue(
            isset($piece["set"]) && is_string($piece["set"]) ? $piece["set"] : null,
            (string)($piece["slot"] ?? "chestplate"),
            is_array($piece["enchants"] ?? null) ? $piece["enchants"] : []);
    }

    public static function archetypeForMember(array $member) : string{
        $role = (string)($member["role"] ?? "attacker");
        $botRole = match($role){
            "leader", "officer" => BotRole::TANK,
            "defender" => BotRole::DEFENDER,
            "archer" => BotRole::ARCHER,
            "scout" => BotRole::TANK,
            "engineer" => BotRole::ENGINEER,
            default => BotRole::ATTACKER,
        };
        return BotGearProgression::archetypeForRole($botRole);
    }

    // ---- Member records ----
    /**
     * Normalise a roster member into a full individual record.
     * Existing fields are preserved; missing progression fields start
     * at honest zero/empty (never invented history).
     *
     * @param array<string,mixed> $member
     * @return array<string,mixed>
     */
    public static function memberRecord(array $member, string $factionId) : array{
        return $member + [
            "faction" => $factionId,
            "equipment" => [],          // slot => piece id (equipped)
            "previous_equipment" => [], // slot => last piece id replaced/lost
            "kills" => 0, "deaths" => 0, "assists" => 0,
            "kill_streak" => 0, "best_kill_streak" => 0, "equipment_lost" => 0,
            "books_acquired" => 0, "upgrades" => [],
            "combat_xp" => 0, "damage_dealt" => 0.0, "damage_taken" => 0.0,
            "xp" => 0,                  // spendable Enchanter XP (spawner-ground)
            "xp_ground" => 0, "xp_spent" => 0, "souls" => 0,
            "mob_kills" => 0, "books_bought" => 0, "books_applied" => 0,
            "books_failed" => 0, "envoy_chests" => 0, "boss_kills" => 0,
            "warzone_seconds" => 0, "mood" => "steady", "idle_seconds" => 0,
            "gathered" => [],           // legacy/base-material record only
            "manufactured" => [],       // legacy field; nothing is manufactured now
            "received" => [],           // piece ids issued to this member
            "task" => "idle", "achievements" => [],
            "potions" => 0, "recover_until" => 0, "joined_at" => 0,
        ];
    }
    /**
     * Member gear stage from actually equipped pieces (registry
     * lookup), mapped onto BotGearProgression stages. No pieces =
     * starter, whatever any XP number says.
     *
     * @param array<string,array<string,mixed>> $piecesById
     */
    public static function memberGearStage(array $member, array $piecesById) : string{
        $values = [];
        foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
            $pieceId = $member["equipment"][$slot] ?? null;
            $piece = $pieceId !== null ? ($piecesById[$pieceId] ?? null) : null;
            $values[] = $piece !== null ? (self::TIER_VALUE[(string)$piece["tier"]] ?? 0) : 0;
        }
        $avg = array_sum($values) / 4.0;
        return match(true){
            $avg >= 5.75 => BotGearProgression::STAGE_GOD,
            $avg >= 4.75 => BotGearProgression::STAGE_GSET,
            $avg >= 3.75 => BotGearProgression::STAGE_ENCHANTED,
            $avg >= 2.75 => BotGearProgression::STAGE_DIAMOND, // bare cosmic set
            $avg >= 1.75 => BotGearProgression::STAGE_IRON,    // partial cosmic set
            default => BotGearProgression::STAGE_STARTER,
        };
    }
    /** Numeric gear tier 0..4 for legacy avg-tier consumers, from equipped pieces. */
    public static function memberGearTier(array $member, array $piecesById) : float{
        $score = BotGearProgression::gearScoreForStage(self::memberGearStage($member, $piecesById));
        return round($score * 4.0, 2);
    }
    /**
     * Canonical continuous gear tier (2026-12-12 audit fix): mean
     * TIER_VALUE over the 4 armour slots (empty slot = 0), 0..6.
     * Unlike the coarse stage score, one cosmic/G piece moves it, so
     * faction averages never read 0 while G pieces are equipped.
     * This is THE definition for snapshot avg_tier, leaderboards and
     * final-state reporting.
     */
    public static function memberPieceTierValue(array $member, array $piecesById) : float{
        $sum = 0;
        foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
            $pid = $member["equipment"][$slot] ?? null;
            $piece = $pid !== null ? ($piecesById[$pid] ?? null) : null;
            $sum += $piece !== null ? (self::TIER_VALUE[(string)($piece["tier"] ?? "none")] ?? 0) : 0;
        }
        return round($sum / 4.0, 3);
    }
    /** @param array<int,array<string,mixed>> $members */
    public static function factionAvgGearTier(array $members, array $piecesById) : float{
        if($members === []){ return 0.0; }
        $sum = 0.0;
        foreach($members as $m){ $sum += self::memberPieceTierValue($m, $piecesById); }
        return round($sum / count($members), 3);
    }

    // ---- Equipment registry (persistent) ----
    /** @var array{version:int,nextId:int,pieces:array<string,array<string,mixed>>,battles:array<int,array<string,mixed>>} */
    private array $state = ["version" => 1, "nextId" => 1, "pieces" => [], "battles" => []];
    private ?string $path;
    /** @var array<string,array<int,string>> faction => piece ids (runtime index) */
    private array $factionIndex = [];
    private int $batchDepth = 0;
    private bool $batchDirty = false;

    /** $path null = in-memory (simulation/tests); live passes a JSON path. */
    public function __construct(?string $path = null){
        $this->path = $path;
        if($path !== null && is_file($path)){
            $decoded = json_decode((string)file_get_contents($path), true);
            if(is_array($decoded) && ($decoded["version"] ?? null) === 1 && is_array($decoded["pieces"] ?? null)){
                $this->state = array_replace($this->state, $decoded);
                $this->migrateLegacyPieces();
                foreach($this->state["pieces"] as $piece){
                    $this->factionIndex[(string)($piece["faction"] ?? "")][(string)$piece["id"]] = true;
                }
            }else{
                @copy($path, $path . ".corrupt-" . time() . ".bak");
            }
        }
    }
    private function save() : void{
        if($this->path === null){ return; }
        if($this->batchDepth > 0){ $this->batchDirty = true; return; }
        JsonFileStore::write($this->path, json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
    public function beginBatch() : void{ $this->batchDepth++; }
    public function endBatch() : void{
        if($this->batchDepth > 0){ $this->batchDepth--; }
        if($this->batchDepth === 0 && $this->batchDirty){ $this->batchDirty = false; $this->save(); }
    }
    /** @return array<string,array<string,mixed>> */
    public function pieces() : array{ return $this->state["pieces"]; }
    /** @return array<string,mixed>|null */
    public function piece(string $pieceId) : ?array{ return $this->state["pieces"][$pieceId] ?? null; }
    /** @return array<int,array<string,mixed>> */
    public function piecesForFaction(string $factionId) : array{
        $out = [];
        foreach(array_keys($this->factionIndex[$factionId] ?? []) as $pieceId){
            $piece = $this->state["pieces"][$pieceId] ?? null;
            if($piece !== null && ($piece["faction"] ?? "") === $factionId){ $out[] = $piece; }
        }
        return $out;
    }
    /**
     * Honest migration of pre-cosmic saves (2026-12-12): pieces that
     * were manufactured from vanilla resources (leather/iron/diamond
     * tiers, or gset/god pieces with no acquisition source) are
     * RETIRED — not silently converted into cosmic wealth. Their
     * history records why; factions re-acquire real specialty set
     * pieces from envoys/loot/lootboxes/events/AH. Pieces already
     * carrying a legitimate acquisition source are kept and their
     * tier re-derived from applied enchants.
     */
    private function migrateLegacyPieces() : void{
        $changed = false;
        foreach($this->state["pieces"] as $id => &$piece){
            $source = (string)($piece["provenance"]["source"] ?? $piece["source"] ?? "");
            $legit = in_array($source, CosmicProgressionService::SOURCES, true)
                && isset($piece["set"]);
            if($legit){
                $piece["tier"] = CosmicProgressionService::derivedTier(
                    is_array($piece["enchants"] ?? null) ? $piece["enchants"] : [],
                    (string)($piece["slot"] ?? "chestplate"),
                    (string)($piece["weapon_kind"] ?? "sword"));
                $piece["value"] = self::pieceValue($piece);
                continue;
            }
            if(($piece["status"] ?? "") === "retired"){ continue; }
            $piece["legacy_tier"] = (string)($piece["tier"] ?? "unknown");
            $piece["tier"] = "legacy";
            $piece["status"] = "retired";
            $piece["owner"] = null;
            $piece["value"] = 0;
            $piece["history"][] = ["at" => time(), "event" => "retired_legacy_manufactured",
                "owner" => null];
            $changed = true;
        }
        unset($piece);
        if($changed){ $this->save(); }
    }

    /**
     * Register a cosmic piece a faction just ACQUIRED. $descriptor is
     * a CosmicProgressionService loot piece (set/slot/weapon_kind);
     * $source must be a legitimate acquisition route. The piece
     * starts bare (tier cosmic, no enchants) unless $enchants carries
     * enchants already on it (AH/trade/loot of a built piece).
     *
     * @param array<string,mixed> $descriptor
     * @param array<string,mixed> $provenance
     * @param array<string,int> $enchants
     * @return array<string,mixed> the piece record
     */
    public function registerAcquiredPiece(string $factionId, array $descriptor, string $source,
        string $acquiredBy, int $now, array $provenance = [], array $enchants = []) : array{
        $id = "piece-" . $this->state["nextId"]++;
        $set = isset($descriptor["set"]) && is_string($descriptor["set"]) ? $descriptor["set"] : null;
        $slot = (string)($descriptor["slot"] ?? "chestplate");
        $weaponKind = isset($descriptor["weapon_kind"]) && is_string($descriptor["weapon_kind"])
            ? $descriptor["weapon_kind"] : null;
        $piece = [
            "id" => $id, "faction" => $factionId, "faction_id" => $factionId,
            "name" => CosmicProgressionService::setName($set) . " " . ucfirst($slot),
            "slot" => $slot,
            "set" => $set, "set_name" => CosmicProgressionService::setName($set),
            "weapon_kind" => $weaponKind, "enchants" => $enchants,
            "tier" => CosmicProgressionService::derivedTier($enchants, $slot, $weaponKind ?? "sword"),
            "status" => "stored", "owner" => null, "acquired_by" => $acquiredBy,
            "rarity" => $set === null ? "cosmic weapon" : CosmicProgressionService::setName($set),
            "original_faction" => $factionId, "original_member" => $acquiredBy,
            "acquired_at" => $now,
            "source" => $source, "created_at" => $now,
            "provenance" => $provenance + ["source" => $source, "acquired_by" => $acquiredBy, "at" => $now],
            "holy_protected" => false,
            "history" => [["at" => $now, "event" => "acquired_" . $source, "by" => $acquiredBy]],
        ];
        $piece["value"] = self::pieceValue($piece);
        $this->state["pieces"][$id] = $piece;
        $this->factionIndex[$factionId][$id] = true;
        $this->save();
        return $piece;
    }

    /**
     * Record enchants applied to a piece (Enchanter book outcome).
     * Tier and value re-derive from what is now on the piece; returns
     * the updated piece or null when unknown/retired.
     *
     * @param array<string,int> $enchants full enchant map after application
     * @return array<string,mixed>|null
     */
    public function updatePieceEnchants(string $pieceId, array $enchants, int $now, string $event) : ?array{
        if(!isset($this->state["pieces"][$pieceId])){ return null; }
        $piece = &$this->state["pieces"][$pieceId];
        if(($piece["status"] ?? "") === "retired"){ unset($piece); return null; }
        $piece["enchants"] = $enchants;
        $piece["tier"] = CosmicProgressionService::derivedTier($enchants,
            (string)$piece["slot"], (string)($piece["weapon_kind"] ?? "sword"));
        $piece["value"] = self::pieceValue($piece);
        $piece["history"][] = ["at" => $now, "event" => $event, "owner" => $piece["owner"] ?? null];
        $out = $piece;
        unset($piece);
        $this->save();
        return $out;
    }

    /** Mark/unmark white-scroll protection on a piece. */
    public function setPieceProtected(string $pieceId, bool $protected, int $now) : bool{
        if(!isset($this->state["pieces"][$pieceId])){ return false; }
        $this->state["pieces"][$pieceId]["holy_protected"] = $protected;
        $this->state["pieces"][$pieceId]["history"][] = ["at" => $now,
            "event" => $protected ? "white_scroll_applied" : "white_scroll_consumed", "owner" => null];
        $this->save();
        return true;
    }

    /**
     * Transfer a piece to another faction (AH sale, trade, sell-back,
     * looted in war). Provenance chain is preserved and extended —
     * a taken G-Set keeps its identity and history.
     */
    public function transferPiece(string $pieceId, string $toFaction, string $status,
        ?string $owner, int $now, string $event) : bool{
        if(!isset($this->state["pieces"][$pieceId])){ return false; }
        $from = (string)($this->state["pieces"][$pieceId]["faction"] ?? "");
        $this->state["pieces"][$pieceId]["faction"] = $toFaction;
        $this->state["pieces"][$pieceId]["faction_id"] = $toFaction;
        $this->state["pieces"][$pieceId]["status"] = $status;
        $this->state["pieces"][$pieceId]["owner"] = $owner;
        $this->state["pieces"][$pieceId]["history"][] = ["at" => $now,
            "event" => $event, "from" => $from, "to" => $toFaction];
        $this->factionIndex[$toFaction][$pieceId] = true;
        $this->save();
        return true;
    }

    /** Transition a piece's status/owner with history. False if unknown. */
    public function transitionPiece(string $pieceId, string $status, ?string $owner, int $now, string $event) : bool{
        if(!isset($this->state["pieces"][$pieceId])){ return false; }
        $this->state["pieces"][$pieceId]["status"] = $status;
        $this->state["pieces"][$pieceId]["owner"] = $owner;
        $this->state["pieces"][$pieceId]["history"][] = ["at" => $now, "event" => $event, "owner" => $owner];
        $this->save();
        return true;
    }
    /**
     * Set status from equipped pieces: cosmic_set = 4 armour slots of
     * the same specialty set (the set bonus is live); gset = that set
     * with every piece built to G-Set tier or better through applied
     * enchants; god = every piece God tier plus a God weapon.
     *
     * @param array<string,array<string,mixed>> $piecesById
     * @return array{cosmic_set:?string,gset:?string,god:bool,set_pieces:int}
     */
    public static function memberSetStatus(array $member, array $piecesById) : array{
        $sets = []; $tiersBySet = []; $godArmour = 0;
        foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
            $pieceId = $member["equipment"][$slot] ?? null;
            $piece = $pieceId !== null ? ($piecesById[$pieceId] ?? null) : null;
            if($piece === null || ($piece["set"] ?? null) === null){ continue; }
            if(($piece["status"] ?? "") === "retired"){ continue; }
            $set = (string)$piece["set"];
            $sets[$set] = ($sets[$set] ?? 0) + 1;
            $tiersBySet[$set][] = self::TIER_VALUE[(string)($piece["tier"] ?? "cosmic")] ?? 3;
            if(($piece["tier"] ?? "") === "god"){ $godArmour++; }
        }
        $cosmicSet = null; $setPieces = 0;
        foreach($sets as $set => $count){
            if($count > $setPieces){ $setPieces = $count; }
            if($count >= 4){ $cosmicSet = $set; }
        }
        $gset = null;
        if($cosmicSet !== null){
            $minTier = min($tiersBySet[$cosmicSet] ?? [0]);
            if($minTier >= self::TIER_VALUE["gset"]){ $gset = $cosmicSet; }
        }
        $weaponId = $member["equipment"]["weapon"] ?? null;
        $weapon = $weaponId !== null ? ($piecesById[$weaponId] ?? null) : null;
        $god = $gset !== null && $godArmour >= 4 && $weapon !== null
            && ($weapon["tier"] ?? "") === "god";
        return ["cosmic_set" => $cosmicSet, "gset" => $gset, "god" => $god,
            "set_pieces" => $setPieces];
    }

    /**
     * Every complete set a member OWNS (equipped + stored spares
     * assigned to them), not just the one worn: Shaakir 11:30 GMT,
     * by day 5-6 a typical member should hold a few G-Sets and keep
     * striving for fully maxed sets. Fully maxed = 4 armour pieces
     * of one set, every piece God tier with 12+ enchants (screenshot max spec 12-15/piece, 14-16 slots), plus a God
     * weapon owned. Counts are read off registry pieces only.
     *
     * @param array<string,array<string,mixed>> $piecesById
     * @return array{cosmic:int,gset:int,god:int,maxed:int,sets:array<int,array{set:string,tier:string,enchants:int,slots:array<string,int>}>}
     */
    public static function memberOwnedSets(array $member, array $piecesById) : array{
        $slots = ["helmet", "chestplate", "leggings", "boots"];
        $bySet = []; $godWeapon = false;
        foreach($piecesById as $piece){
            if(($piece["owner"] ?? null) !== ($member["id"] ?? null)){ continue; }
            if(in_array($piece["status"] ?? "", ["lost", "retired", "sold", "listed"], true)){ continue; }
            if(($piece["slot"] ?? "") === "weapon"){
                if(($piece["tier"] ?? "") === "god"){ $godWeapon = true; }
                continue;
            }
            if(($piece["set"] ?? null) === null || !in_array($piece["slot"] ?? "", $slots, true)){ continue; }
            $bySet[(string)$piece["set"]][(string)$piece["slot"]][] = $piece;
        }
        $out = ["cosmic" => 0, "gset" => 0, "god" => 0, "maxed" => 0, "sets" => []];
        foreach($bySet as $set => $bySlot){
            // Greedy complete sets: one piece per slot, best tier first.
            foreach($bySlot as &$list){
                usort($list, static fn($a, $b) =>
                    (self::TIER_VALUE[(string)($b["tier"] ?? "cosmic")] ?? 0)
                    <=> (self::TIER_VALUE[(string)($a["tier"] ?? "cosmic")] ?? 0));
            }
            unset($list);
            while(true){
                $picked = [];
                foreach($slots as $slot){
                    if(empty($bySlot[$slot])){ break; }
                    $picked[$slot] = array_shift($bySlot[$slot]);
                }
                if(count($picked) < 4){ break; }
                $minTier = min(array_map(static fn($pc) =>
                    self::TIER_VALUE[(string)($pc["tier"] ?? "cosmic")] ?? 0, $picked));
                $enchants = array_sum(array_map(static fn($pc) =>
                    count($pc["enchants"] ?? []), $picked));
                $tier = $minTier >= self::TIER_VALUE["god"] ? "god"
                    : ($minTier >= self::TIER_VALUE["gset"] ? "gset" : "cosmic");
                $out["cosmic"]++;
                if($tier !== "cosmic"){ $out["gset"]++; }
                if($tier === "god"){ $out["god"]++; }
                $maxed = $tier === "god" && $godWeapon && array_reduce($picked,
                    static fn($c, $pc) => $c && count($pc["enchants"] ?? []) >= 12, true);
                if($maxed){ $out["maxed"]++; }
                $out["sets"][] = ["set" => CosmicProgressionService::setName($set),
                    "tier" => $maxed ? "maxed" : $tier, "enchants" => $enchants,
                    "slots" => array_map(static fn($pc) => count($pc["enchants"] ?? []), $picked)];
            }
        }
        return $out;
    }

    /**
     * Owned-set counts for EVERY member in one pass over the registry
     * (snapshots/reporting; memberOwnedSets per member is O(roster x
     * pieces) and too slow at tuned piece volumes).
     *
     * @param array<string,array<string,mixed>> $piecesById
     * @return array<string,array{cosmic:int,gset:int,god:int,maxed:int,sets:array}>
     */
    public static function ownedSetsByMember(array $piecesById) : array{
        $byOwner = [];
        foreach($piecesById as $piece){
            $owner = $piece["owner"] ?? null;
            if(is_string($owner) && $owner !== ""){ $byOwner[$owner][] = $piece; }
        }
        $out = [];
        foreach($byOwner as $owner => $owned){
            $out[$owner] = self::memberOwnedSets(["id" => $owner],
                array_combine(array_map(static fn($pc) => (string)$pc["id"], $owned), $owned));
        }
        return $out;
    }

    /** Long-term objective ladder: complete -> few sets -> fully maxed. */
    public static function memberObjective(array $member, array $piecesById) : string{
        $owned = self::memberOwnedSets($member, $piecesById);
        if($owned["maxed"] >= 1){ return "max_more_sets"; }
        if($owned["gset"] >= 3){ return "fully_maxed_set"; }
        if($owned["gset"] >= 1){ return "few_gsets"; }
        if($owned["cosmic"] >= 1){ return "complete_gset"; }
        return "first_cosmic_set";
    }


    /**
     * Faction set-completion intelligence (Shaakir 2026-12-12):
     * strongest candidate member+set, missing slots, compatible
     * pieces held anywhere in the faction, and exact bottleneck.
     * Complete only when one member possesses all 4 compatible
     * armour pieces; G/God only when every piece is that tier.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,array<string,mixed>> $piecesById
     * @return array<string,mixed>
     */
    public static function setProgress(array $members, array $piecesById, string $factionId) : array{
        $slots = ["helmet", "chestplate", "leggings", "boots"];
        $owned = [];
        foreach($piecesById as $piece){
            if(($piece["faction"] ?? "") !== $factionId){ continue; }
            if(in_array($piece["status"] ?? "", ["lost", "retired", "sold"], true)){ continue; }
            if(($piece["set"] ?? null) === null || !in_array($piece["slot"] ?? "", $slots, true)){ continue; }
            $owned[] = $piece;
        }
        $best = null;
        foreach($members as $member){
            $bySet = [];
            foreach($slots as $slot){
                $pid = $member["equipment"][$slot] ?? null;
                $piece = $pid !== null ? ($piecesById[$pid] ?? null) : null;
                if($piece !== null && ($piece["set"] ?? null) !== null){
                    $bySet[(string)$piece["set"]][$slot] = $piece;
                }
            }
            foreach($bySet as $set => $have){
                $enchants = 0; $gPieces = 0; $godPieces = 0;
                foreach($have as $piece){
                    $enchants += count($piece["enchants"] ?? []);
                    if(in_array($piece["tier"] ?? "", ["gset", "god"], true)){ $gPieces++; }
                    if(($piece["tier"] ?? "") === "god"){ $godPieces++; }
                }
                $score = count($have) * 60 + $gPieces * 40 + $enchants * 3
                    + (float)($member["skill"] ?? 0.5) * 10;
                if($best === null || $score > $best["score"]){
                    $missing = array_values(array_diff($slots, array_keys($have)));
                    $available = [];
                    foreach($owned as $piece){
                        if(($piece["set"] ?? "") === $set
                            && in_array($piece["slot"] ?? "", $missing, true)
                            && ($piece["owner"] ?? null) !== ($member["id"] ?? null)){
                            $available[] = (string)$piece["id"];
                        }
                    }
                    $best = ["member_id" => (string)($member["id"] ?? ""),
                        "member_name" => (string)($member["name"] ?? ""),
                        "set" => $set, "set_name" => CosmicProgressionService::setName($set),
                        "have_slots" => array_keys($have), "missing_slots" => $missing,
                        "have" => count($have), "g_pieces" => $gPieces,
                        "god_pieces" => $godPieces, "enchants" => $enchants,
                        "available_compatible" => $available, "score" => $score];
                }
            }
        }
        if($best === null){
            $best = ["member_id" => "", "member_name" => "", "set" => null,
                "set_name" => "", "have_slots" => [], "missing_slots" => $slots,
                "have" => 0, "g_pieces" => 0, "god_pieces" => 0, "enchants" => 0,
                "available_compatible" => [], "score" => 0.0];
        }
        // Complete sets actually possessed by individual members.
        $completeCosmic = []; $completeG = []; $completeGod = [];
        foreach($members as $member){
            $status = self::memberSetStatus($member, $piecesById);
            if($status["cosmic_set"] !== null){
                $completeCosmic[] = ["member" => (string)($member["name"] ?? ""),
                    "set" => CosmicProgressionService::setName($status["cosmic_set"])];
            }
            if($status["gset"] !== null){
                $completeG[] = ["member" => (string)($member["name"] ?? ""),
                    "set" => CosmicProgressionService::setName($status["gset"])];
            }
            if($status["god"]){
                $completeGod[] = ["member" => (string)($member["name"] ?? ""),
                    "set" => CosmicProgressionService::setName($status["gset"])];
            }
        }
        // Bottleneck is never blank: every state explains itself.
        if($members === []){
            $reason = "no members on roster to equip a set";
        }elseif($completeGod !== []){
            $reason = "complete God Set possessed";
        }elseif($completeG !== []){
            $reason = "complete G-Set possessed";
        }elseif($best["have"] >= 4 && $best["g_pieces"] < 4){
            $reason = "complete cosmic set equipped but only " . $best["g_pieces"]
                . "/4 pieces built to G tier (enchants/XP bottleneck)";
        }elseif($best["have"] > 0 && $best["available_compatible"] !== []){
            $reason = "compatible pieces exist in faction but were not consolidated onto "
                . $best["member_name"] . " (distribution bottleneck)";
        }elseif($best["have"] > 0){
            $reason = "candidate " . $best["member_name"] . " has " . $best["have"]
                . "/4 " . $best["set_name"] . " pieces; missing "
                . implode("/", $best["missing_slots"]) . " never acquired/traded in";
        }elseif(count($owned) > 0){
            $reason = count($owned) . " compatible armour piece(s) held stored/listed "
                . "but none equipped by any member yet (distribution bottleneck)";
        }else{
            $reason = "no compatible cosmic armour acquired yet in 7 days "
                . "(acquisition bottleneck: envoys/bosses/KOTH/lootboxes/AH yielded none)";
        }
        return ["candidate" => $best, "complete_cosmic" => $completeCosmic,
            "complete_gset" => $completeG, "complete_god" => $completeGod,
            "reason" => $reason, "owned_armour_pieces" => count($owned)];
    }

    /**
     * Consolidate compatible pieces onto the strongest candidate:
     * stored pieces and pieces equipped by members with a weaker
     * claim on that set move to fill the candidate's missing slots.
     * Never breaks a donor's own complete/near-complete set.
     * Mutates $members; registry transitions recorded with history.
     *
     * @param array<int,array<string,mixed>> $members
     * @return array<int,array<string,mixed>> moves made
     */
    public function consolidateSets(array &$members, string $factionId, int $now) : array{
        $moves = [];
        for($guard = 0; $guard < 8; $guard++){
            $progress = self::setProgress($members, $this->pieces(), $factionId);
            $cand = $progress["candidate"];
            if(($cand["set"] ?? null) === null || $cand["missing_slots"] === []){ break; }
            $moved = false;
            foreach($cand["missing_slots"] as $slot){
                $donorPiece = null; $donorMember = null;
                foreach($this->pieces() as $piece){
                    if(($piece["faction"] ?? "") !== $factionId
                        || ($piece["set"] ?? "") !== $cand["set"]
                        || ($piece["slot"] ?? "") !== $slot){ continue; }
                    if(($piece["status"] ?? "") === "stored"){
                        $donorPiece = $piece; $donorMember = null; break;
                    }
                    if(($piece["status"] ?? "") === "equipped"
                        && ($piece["owner"] ?? null) !== $cand["member_id"]){
                        // Donor claim strength on this set.
                        $donorCount = 0;
                        foreach($members as $m){
                            if((string)($m["id"] ?? "") !== (string)($piece["owner"] ?? "")){ continue; }
                            foreach($m["equipment"] ?? [] as $eqId){
                                $eq = $this->pieces()[$eqId] ?? null;
                                if($eq !== null && ($eq["set"] ?? "") === $cand["set"]){ $donorCount++; }
                            }
                            $donorMember = $m;
                        }
                        if($donorCount <= (int)$cand["have"] || (int)$cand["have"] >= 3){
                            $donorPiece = $piece; break;
                        }
                        $donorMember = null;
                    }
                }
                if($donorPiece === null){ continue; }
                foreach($members as &$m){
                    if($donorMember !== null && (string)$m["id"] === (string)$donorMember["id"]){
                        unset($m["equipment"][$slot]);
                        $m["previous_equipment"][$slot] = $donorPiece["id"];
                    }
                    if((string)$m["id"] === (string)$cand["member_id"]){
                        $prev = $m["equipment"][$slot] ?? null;
                        if($prev !== null){
                            $m["previous_equipment"][$slot] = $prev;
                            $this->transitionPiece((string)$prev, "stored", null, $now,
                                "replaced_by_set_consolidation");
                        }
                        $m["equipment"][$slot] = $donorPiece["id"];
                        $m["received"][] = $donorPiece["id"];
                        $m["upgrades"][] = ["at" => $now, "piece" => $donorPiece["id"],
                            "reason" => "set_consolidation"];
                    }
                }
                unset($m);
                $this->transitionPiece((string)$donorPiece["id"], "equipped",
                    (string)$cand["member_id"], $now,
                    "set_consolidation_to_" . $cand["member_name"]);
                $moves[] = ["piece_id" => (string)$donorPiece["id"],
                    "piece" => (string)$donorPiece["name"], "slot" => $slot,
                    "from" => $donorMember["name"] ?? "faction storage",
                    "to" => $cand["member_name"], "set" => $cand["set_name"]];
                $moved = true;
                break;
            }
            if(!$moved){ break; }
        }
        return $moves;
    }

    /**
     * Roster-wide spare-set assembly (few G-Sets per member): stored
     * spare pieces are reassigned between members so complete sets
     * form instead of fragments sitting on different owners. Only
     * stored spares move; equipped gear is never stripped. Greedy by
     * set: complete sets go to members with fewest owned sets.
     * Returns number of pieces reassigned.
     */
    public function assembleOwnedSets(array $members, string $factionId, int $now) : int{
        $slots = ["helmet", "chestplate", "leggings", "boots"];
        $bySetSlot = [];
        foreach($this->piecesForFaction($factionId) as $piece){
            if(($piece["status"] ?? "") !== "stored"
                || ($piece["set"] ?? null) === null
                || !in_array($piece["slot"] ?? "", $slots, true)){ continue; }
            $bySetSlot[(string)$piece["set"]][(string)$piece["slot"]][] = $piece;
        }
        if($bySetSlot === [] || $members === []){ return 0; }
        $factionPieces = [];
        foreach($this->piecesForFaction($factionId) as $pc){ $factionPieces[(string)$pc["id"]] = $pc; }
        $owned = self::ownedSetsByMember($factionPieces);
        $memberIds = array_map(static fn($m) => (string)$m["id"], $members);
        $moved = 0;
        foreach($bySetSlot as $set => $bySlot){
            foreach($bySlot as &$list){
                usort($list, static fn($a, $b) =>
                    count($b["enchants"] ?? []) <=> count($a["enchants"] ?? []));
            }
            unset($list);
            while(true){
                $complete = true;
                foreach($slots as $slot){ if(empty($bySlot[$slot])){ $complete = false; break; } }
                if(!$complete){ break; }
                // Member with fewest owned G/cosmic sets gets the set.
                usort($memberIds, static function($a, $b) use ($owned){
                    $sa = ($owned[$a]["gset"] ?? 0) * 10 + ($owned[$a]["cosmic"] ?? 0);
                    $sb = ($owned[$b]["gset"] ?? 0) * 10 + ($owned[$b]["cosmic"] ?? 0);
                    return $sa <=> $sb;
                });
                $owner = $memberIds[0];
                foreach($slots as $slot){
                    $piece = array_shift($bySlot[$slot]);
                    if(($piece["owner"] ?? null) !== $owner){
                        $this->transitionPiece((string)$piece["id"], "stored", $owner, $now,
                            "spare_set_assembly");
                        $moved++;
                    }
                }
                $owned[$owner]["cosmic"] = (int)($owned[$owner]["cosmic"] ?? 0) + 1;
                $owned[$owner]["gset"] = (int)($owned[$owner]["gset"] ?? 0) + 1;
            }
        }
        return $moved;
    }

    // ---- Strategic distribution ----
    /**
     * Who should receive a piece: role/context fit, skill, proven
     * kills, current gear gap in that slot, tenure. A first G-Set
     * goes to the best frontline fighter/defender, not a recruit.
     * $context: war|defence|siege|peace. Returns member id + reason,
     * or null when nobody needs it (genuine surplus).
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,array<string,mixed>> $piecesById
     * @return array{member_id:string,score:float,reason:string}|null
     */
    public static function distributionChoice(array $members, array $piece, array $piecesById,
        string $context = "peace", int $now = 0) : ?array{
        $slot = (string)$piece["slot"];
        $pieceTier = self::TIER_VALUE[(string)($piece["tier"] ?? "cosmic")] ?? 3;
        $pieceValue = (int)($piece["value"] ?? self::pieceValue($piece));
        $best = null;
        foreach($members as $member){
            if((int)($member["recover_until"] ?? 0) > $now){ continue; }
            $currentId = $member["equipment"][$slot] ?? null;
            $current = $currentId !== null ? ($piecesById[$currentId] ?? null) : null;
            $currentTier = $current !== null ? (self::TIER_VALUE[(string)($current["tier"] ?? "cosmic")] ?? 3) : 0;
            $currentValue = $current !== null ? (int)($current["value"] ?? self::pieceValue($current)) : 0;
            // Upgrade = higher derived tier, or same tier with clearly
            // more built value, or completing their specialty set.
            $completesSet = ($piece["set"] ?? null) !== null && $slot !== "weapon"
                && ($current === null || ($current["set"] ?? null) !== $piece["set"]);
            $setCount = 0;
            if(($piece["set"] ?? null) !== null){
                foreach($member["equipment"] ?? [] as $eqId){
                    $eq = $piecesById[$eqId] ?? null;
                    if($eq !== null && ($eq["set"] ?? null) === $piece["set"]){ $setCount++; }
                }
            }
            $isUpgrade = $current === null || $pieceTier > $currentTier
                || ($pieceTier === $currentTier && $pieceValue > $currentValue * 1.25)
                || ($completesSet && $setCount >= 2 && $pieceTier >= $currentTier);
            if(!$isUpgrade){ continue; }
            $role = (string)($member["role"] ?? "attacker");
            $roleFit = match($context){
                "defence" => ["defender" => 30, "engineer" => 22, "leader" => 26, "officer" => 20, "attacker" => 12, "archer" => 14, "scout" => 6][$role] ?? 10,
                "siege" => ["attacker" => 30, "engineer" => 24, "leader" => 26, "officer" => 20, "defender" => 14, "archer" => 16, "scout" => 6][$role] ?? 10,
                "war" => ["attacker" => 28, "defender" => 24, "leader" => 26, "officer" => 20, "archer" => 18, "engineer" => 12, "scout" => 8][$role] ?? 10,
                default => ["leader" => 24, "officer" => 20, "attacker" => 18, "defender" => 18, "archer" => 14, "engineer" => 12, "scout" => 8][$role] ?? 10,
            };
            if($slot === "weapon" && $role === "archer"){ $roleFit += 6; }
            // Set completion: a member already wearing pieces of this
            // set is first in line for the next piece of it.
            $setBonus = 0.0;
            if(($piece["set"] ?? null) !== null){
                foreach($member["equipment"] ?? [] as $eqId){
                    $eq = $piecesById[$eqId] ?? null;
                    if($eq !== null && ($eq["set"] ?? null) === $piece["set"]){ $setBonus += 140.0; }
                }
            }
            $score = $roleFit + $setBonus
                + (float)($member["skill"] ?? 0.5) * 25.0
                + min(20.0, (int)($member["kills"] ?? 0) * 1.5)
                + ($pieceTier - $currentTier) * 6.0
                + min(10.0, max(0, $pieceValue - $currentValue) / 4000.0)
                + min(8.0, max(0, $now - (int)($member["joined_at"] ?? $now)) / 86400.0);
            if($best === null || $score > $best["score"]){
                $best = ["member_id" => (string)$member["id"], "score" => round($score, 2),
                    "reason" => "$role fit for $context, skill " . ($member["skill"] ?? "?")
                        . ", kills " . (int)($member["kills"] ?? 0)
                        . ", " . ($piece["set_name"] ?? "Cosmic") . " $slot upgrade"];
            }
        }
        return $best;
    }
    /**
     * Is a stored piece genuine surplus? Only when no member would be
     * upgraded by it, the faction holds a spare for the slot beyond
     * its reserve, and the phase allows listing at all.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,array<string,mixed>> $piecesById
     */
    public static function isSurplusPiece(array $members, array $piece, array $piecesById,
        int $storedSparesForSlot, int $seasonAgeSeconds) : bool{
        if(self::phaseIndex($seasonAgeSeconds) < 1){ return false; } // no AH in first hour
        if(self::distributionChoice($members, $piece, $piecesById, "peace") !== null){ return false; }
        // Keep at least one spare per slot for deaths/replacements;
        // god pieces are never surplus while any member lacks god tier.
        $minSpares = in_array((string)($piece["tier"] ?? "cosmic"), ["enchanted", "gset", "god"], true) ? 2 : 1;
        if($storedSparesForSlot < $minSpares){ return false; }
        return true;
    }
    /**
     * Need-based AH buy decision for COSMIC items only. Vanilla
     * resources/gear are never needed (they are not progression).
     * Need = a member slot/set upgrade, a scroll/orb/book/spawner/
     * lootbox/pet shortage against real faction state passed in
     * $shortage (item key => units still wanted), or potion shortage.
     * Price/reserve/personality gates are the caller's.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,array<string,mixed>> $piecesById
     * @param array<string,int> $shortage cosmic item key => units wanted
     * @return array{need:bool,reason:string}
     */
    public static function buyNeed(string $itemName, array $members, array $piecesById,
        array $shortage = [], int $potionStock = 99) : array{
        $key = strtolower(str_replace([" ", "-"], "_", trim($itemName)));
        $key = preg_replace('/§./u', '', $key) ?? $key;
        if(!CosmicProgressionService::isCosmicMarketItem($key)){
            return ["need" => false, "reason" => "$key is not cosmic progression content"];
        }
        if(isset($shortage[$key]) && $shortage[$key] > 0){
            return ["need" => true, "reason" => "faction shortage: $key x" . $shortage[$key]];
        }
        if($key === "strength_potion" && $potionStock < count($members)){
            return ["need" => true, "reason" => "potion stock below roster size"];
        }
        // Specialty set piece by name: "engineer_chestplate",
        // "dimensional_traveler_boots", "gset_chestplate", "god_boots".
        foreach(CosmicProgressionService::sets() as $setId => $setName){
            foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
                if($key === $setId . "_" . $slot
                    || $key === strtolower(str_replace(" ", "_", $setName)) . "_" . $slot){
                    $piece = ["slot" => $slot, "tier" => "cosmic", "set" => $setId,
                        "set_name" => $setName, "enchants" => []];
                    $piece["value"] = self::pieceValue($piece);
                    $choice = self::distributionChoice($members, $piece, $piecesById, "peace");
                    return $choice !== null
                        ? ["need" => true, "reason" => "$setName $slot fills a member gap"]
                        : ["need" => false, "reason" => "no member needs a $setName $slot"];
                }
            }
        }
        foreach(["gset" => "gset", "god" => "god", "godset" => "gset"] as $prefix => $tier){
            foreach(["helmet", "chestplate", "leggings", "boots", "weapon"] as $slot){
                if($key === $prefix . "_" . $slot){
                    $piece = ["slot" => $slot, "tier" => $tier, "set" => null,
                        "set_name" => "Cosmic", "enchants" => array_fill_keys(
                            ["a","b","c","d","e","f","g","h","i"], 3)];
                    $piece["value"] = self::pieceValue($piece);
                    $choice = self::distributionChoice($members, $piece, $piecesById, "peace");
                    return $choice !== null
                        ? ["need" => true, "reason" => "$tier $slot upgrades a member"]
                        : ["need" => false, "reason" => "no member needs a $tier $slot"];
                }
            }
        }
        return ["need" => false, "reason" => "no identified need for $key"];
    }

    // ---- Task assignment ----
    /**
     * Assign each member a task for this cycle from phase, goal,
     * role, personality and mood. The CosmicPE loop: grind spawners
     * at home for XP, enchant at the Enchanter, contest envoys/
     * bosses/Warzone, build/defend the base, scout, patrol. Nobody
     * gathers wood/dirt for sale; "build" is the only task that
     * touches base materials, and only against a real project.
     * Rotation + mood make routines vary like real players.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,float> $traits
     * @return array<string,string> member id => task
     */
    public static function assignTasks(array $members, string $goal, array $traits,
        int $seasonAgeSeconds, int $cycle) : array{
        $phase = self::phaseIndex($seasonAgeSeconds);
        $tasks = [];
        foreach($members as $i => $member){
            $role = (string)($member["role"] ?? "attacker");
            $mood = (string)($member["mood"] ?? "steady");
            $rotate = ($i + $cycle) % 10;
            $task = match(true){
                $role === "scout" => $rotate < 5 ? "patrol" : ($rotate < 8 ? "envoy" : "scout"),
                $role === "engineer" => $rotate < 6 ? "build" : ($rotate < 8 ? "grind" : "enchant"),
                $role === "leader" || $role === "officer" => $rotate < 4 ? "command" : ($rotate < 7 ? "grind" : "patrol"),
                $goal === "defend" || $goal === "recover" => $rotate < 5 ? "defend" : "grind",
                $goal === "raid" || $goal === "war" => $rotate < 5 ? "patrol" : "grind",
                $goal === "contest" => $rotate < 5 ? "envoy" : "grind",
                $phase === 0 => $rotate < 4 ? "build" : ($rotate < 7 ? "grind" : "envoy"),
                default => $rotate < 5 ? "grind" : ($rotate < 7 ? "envoy" : ($rotate < 9 ? "build" : "defend")),
            };
            if($mood === "bored" && in_array($task, ["grind", "build", "defend"], true) && $rotate < 6){
                $task = "patrol"; // bored members propose Warzone patrols
            }
            if($mood === "focused" && $task === "patrol"){ $task = "grind"; }
            if((float)($traits["greed"] ?? 0.5) > 0.7 && $task === "defend"){ $task = "envoy"; }
            $tasks[(string)$member["id"]] = $task;
        }
        return $tasks;
    }

    // ---- Combat accounting ----
    /**
     * Resolve a battle from actual participants: equipment stage,
     * set multipliers (CosmicArmorSetService::splitMultipliers),
     * skill, role, potions carried. Round-by-round damage exchanges
     * with focus fire; a kill is recorded only when a member's HP is
     * depleted, attributed to the attacker whose hit depleted it,
     * assists to other damagers of that victim. Retreat at the
     * personality health threshold. Equipment of the dead is lost
     * (holy-protected god pieces survive, scroll consumed).
     * Deterministic for a given seed (reproducible, not rerolled).
     *
     * Members are mutated in place (kills/deaths/assists/xp/potions/
     * recover_until/equipment loss applied by caller via result).
     *
     * @param array<int,array<string,mixed>> $attackers
     * @param array<int,array<string,mixed>> $defenders
     * @param array<string,array<string,mixed>> $piecesById
     * @param array<string,float> $attackerTraits
     * @param array<string,float> $defenderTraits
     * @return array<string,mixed> battle record
     */
    public static function resolveBattle(array &$attackers, array &$defenders, array $piecesById,
        array $attackerTraits, array $defenderTraits, int $now, int $seed,
        string $attackerFaction = "", string $defenderFaction = "", string $context = "warzone") : array{
        $mkUnit = static function (array $member, string $side) use ($piecesById) : array{
            $stage = self::memberGearStage($member, $piecesById);
            $setStatus = self::memberSetStatus($member, $piecesById);
            $mult = CosmicArmorSetService::splitMultipliers(
                $setStatus["cosmic_set"] ?? $setStatus["gset"], [], false, true);
            $hp = match($stage){
                BotGearProgression::STAGE_GOD, BotGearProgression::STAGE_GSET => 44.0, // Godly Overload cap
                BotGearProgression::STAGE_ENCHANTED => 40.0,
                BotGearProgression::STAGE_DIAMOND => 34.0,
                BotGearProgression::STAGE_IRON => 27.0,
                default => 20.0,
            };
            $weaponId = $member["equipment"]["weapon"] ?? null;
            $weapon = $weaponId !== null ? ($piecesById[$weaponId] ?? null) : null;
            $weaponTier = $weapon !== null ? (self::TIER_VALUE[(string)$weapon["tier"]] ?? 0) : 0;
            $damage = (2.2 + $weaponTier * 0.8) * (0.75 + (float)($member["skill"] ?? 0.5) * 0.6)
                * (float)$mult["outgoing"];
            $armour = 1.0 - min(0.62, BotGearProgression::gearScoreForStage($stage) * 0.55);
            return ["member" => $member, "side" => $side, "hp" => $hp, "max_hp" => $hp,
                "damage" => $damage, "armour" => $armour * (float)$mult["incoming"],
                "alive" => true, "damagers" => [], "potions_used" => 0, "stage" => $stage];
        };
        $units = [];
        foreach($attackers as $m){ $units[] = $mkUnit($m, "attacker"); }
        foreach($defenders as $m){ $units[] = $mkUnit($m, "defender"); }
        $retreatAt = [
            "attacker" => AiFactionPersonality::retreatHealthRatio(
                self::archetypeFromTraits($attackerTraits)),
            "defender" => AiFactionPersonality::retreatHealthRatio(
                self::archetypeFromTraits($defenderTraits)),
        ];
        $kills = []; $damageBy = []; $rounds = 0; $retreated = null;
        $rng = $seed === 0 ? 123456789 : $seed;
        $nextRand = static function () use (&$rng) : float{
            $rng = ($rng * 1103515245 + 12345) & 0x7FFFFFFF;
            return $rng / 0x7FFFFFFF;
        };
        while($rounds < 60){
            $rounds++;
            $alive = ["attacker" => 0, "defender" => 0];
            $hpSum = ["attacker" => 0.0, "defender" => 0.0];
            $hpMax = ["attacker" => 0.0, "defender" => 0.0];
            foreach($units as $u){
                $hpMax[$u["side"]] += $u["max_hp"];
                if($u["alive"]){ $alive[$u["side"]]++; $hpSum[$u["side"]] += max(0.0, $u["hp"]); }
            }
            if($alive["attacker"] === 0 || $alive["defender"] === 0){ break; }
            foreach(["attacker", "defender"] as $side){
                if($hpMax[$side] > 0 && $hpSum[$side] / $hpMax[$side] < $retreatAt[$side]){
                    $retreated = $side; break 2;
                }
            }
            foreach($units as $i => $u){
                if(!$u["alive"]){ continue; }
                // Potion: drink when hurt and carrying one.
                if($u["hp"] < $u["max_hp"] * 0.4 && (int)($u["member"]["potions"] ?? 0) > 0){
                    $units[$i]["member"]["potions"] = (int)$u["member"]["potions"] - 1;
                    $units[$i]["potions_used"]++;
                    $units[$i]["hp"] = min($u["max_hp"], $u["hp"] + 16.0);
                    continue;
                }
                // Focus fire: weakest living enemy (archers pick low HP).
                $target = null; $targetHp = PHP_FLOAT_MAX;
                foreach($units as $j => $enemy){
                    if($enemy["side"] === $u["side"] || !$enemy["alive"]){ continue; }
                    $score = $enemy["hp"] + $nextRand() * 6.0;
                    if($score < $targetHp){ $targetHp = $score; $target = $j; }
                }
                if($target === null){ continue; }
                $hit = $u["damage"] * 0.5 * (0.8 + $nextRand() * 0.45) * $units[$target]["armour"];
                $units[$target]["hp"] -= $hit;
                $units[$target]["damagers"][(string)$u["member"]["id"]] =
                    ($units[$target]["damagers"][(string)$u["member"]["id"]] ?? 0.0) + $hit;
                $damageBy[(string)$u["member"]["id"]] = ($damageBy[(string)$u["member"]["id"]] ?? 0.0) + $hit;
                if($units[$target]["hp"] <= 0 && $units[$target]["alive"]){
                    $units[$target]["alive"] = false;
                    $assists = [];
                    foreach($units[$target]["damagers"] as $damagerId => $dmg){
                        if($damagerId !== (string)$u["member"]["id"] && $dmg > 1.0){ $assists[] = $damagerId; }
                    }
                    $kills[] = ["killer" => (string)$u["member"]["id"],
                        "killer_name" => (string)($u["member"]["name"] ?? ""),
                        "victim_name" => (string)($units[$target]["member"]["name"] ?? ""),
                        "killer_faction" => (string)($u["member"]["faction"] ?? ($u["side"] === "attacker" ? $attackerFaction : $defenderFaction)),
                        "victim" => (string)$units[$target]["member"]["id"],
                        "victim_faction" => (string)($units[$target]["member"]["faction"] ?? ($units[$target]["side"] === "attacker" ? $attackerFaction : $defenderFaction)),
                        "assists" => $assists, "round" => $rounds,
                        "at" => $now, "location" => $context, "outcome" => "died",
                        "killer_stage" => $u["stage"],
                        "victim_stage" => $units[$target]["stage"],
                        "killer_equipment" => array_values($u["member"]["equipment"] ?? []),
                        "victim_equipment" => array_values($units[$target]["member"]["equipment"] ?? []),
                        "loot" => [], "equipment_lost" => []];
                }
            }
        }
        $aliveCount = ["attacker" => 0, "defender" => 0];
        foreach($units as $u){ if($u["alive"]){ $aliveCount[$u["side"]]++; } }
        $winner = $retreated !== null
            ? ($retreated === "attacker" ? "defender" : "attacker")
            : ($aliveCount["attacker"] >= $aliveCount["defender"] ? "attacker" : "defender");
        // Apply outcomes to member records.
        $byId = [];
        foreach($units as $u){ $byId[(string)$u["member"]["id"]] = $u; }
        $apply = static function (array &$members) use ($byId, $kills, $damageBy, $now) : void{
            foreach($members as &$member){
                $u = $byId[(string)$member["id"]] ?? null;
                if($u === null){ continue; }
                $member["potions"] = (int)($u["member"]["potions"] ?? $member["potions"] ?? 0);
                $member["damage_dealt"] = (float)($member["damage_dealt"] ?? 0) + (float)($damageBy[(string)$member["id"]] ?? 0);
                $member["combat_xp"] = (int)($member["combat_xp"] ?? 0) + (int)round((float)($damageBy[(string)$member["id"]] ?? 0));
                if(!$u["alive"]){
                    $member["deaths"] = (int)($member["deaths"] ?? 0) + 1;
                    $member["kill_streak"] = 0;
                    $member["recover_until"] = $now + 7200;
                }
                foreach($kills as $kill){
                    if($kill["killer"] === (string)$member["id"]){
                        $member["kills"] = (int)($member["kills"] ?? 0) + 1;
                        $member["kill_streak"] = (int)($member["kill_streak"] ?? 0) + 1;
                        $member["best_kill_streak"] = max((int)($member["best_kill_streak"] ?? 0),
                            (int)$member["kill_streak"]);
                        $member["combat_xp"] = (int)$member["combat_xp"] + 25;
                    }
                    if(in_array((string)$member["id"], $kill["assists"], true)){
                        $member["assists"] = (int)($member["assists"] ?? 0) + 1;
                    }
                }
            }
            unset($member);
        };
        $apply($attackers); $apply($defenders);
        $participants = [];
        foreach($units as $u){
            $setStatus = self::memberSetStatus($u["member"], $piecesById);
            $gear = [];
            foreach($u["member"]["equipment"] ?? [] as $slot => $pieceId){
                $piece = $piecesById[$pieceId] ?? null;
                if($piece !== null){
                    $gear[] = ($piece["set_name"] ?? "Cosmic") . " " . $slot
                        . " (" . ($piece["tier"] ?? "cosmic") . ", "
                        . count($piece["enchants"] ?? []) . " enchants)";
                }
            }
            $participants[] = ["member_id" => (string)$u["member"]["id"],
                "name" => (string)($u["member"]["name"] ?? ""), "side" => $u["side"],
                "faction" => (string)($u["member"]["faction"] ?? ""),
                "role" => (string)($u["member"]["role"] ?? ""), "stage" => $u["stage"],
                "set" => $setStatus["cosmic_set"], "gset" => $setStatus["gset"],
                "god" => $setStatus["god"], "gear" => $gear,
                "survived" => $u["alive"], "potions_used" => $u["potions_used"],
                "damage" => round((float)($damageBy[(string)$u["member"]["id"]] ?? 0), 1)];
        }
        $record = [
            "at" => $now, "attacker_faction" => $attackerFaction, "defender_faction" => $defenderFaction,
            "winner" => $winner, "retreated" => $retreated, "rounds" => $rounds,
            "participants" => $participants, "kills" => $kills,
            "attacker_kills" => count(array_filter($kills, static fn($k) => $k["killer_faction"] === $attackerFaction)),
            "defender_kills" => count(array_filter($kills, static fn($k) => $k["killer_faction"] === $defenderFaction)),
            "potions_used" => array_sum(array_column($participants, "potions_used")),
            "territory" => $winner === "attacker" ? "attacker gained ground" : "defender held",
            "context" => $context,
            "first_kill_round" => $kills === [] ? null : (int)$kills[0]["round"],
            "turning_point" => $retreated !== null
                ? $retreated . " side retreated after " . $rounds . " rounds"
                : ($kills === [] ? "no kills; both sides disengaged"
                    : "first kill in round " . (int)$kills[0]["round"] . " ("
                        . ($kills[0]["killer_name"] ?? "") . " dropped "
                        . ($kills[0]["victim_name"] ?? "") . ")"),
        ];
        return $record;
    }
    /** @param array<string,float> $traits */
    private static function archetypeFromTraits(array $traits) : string{
        $aggression = (float)($traits["aggression"] ?? 0.5);
        $caution = (float)($traits["caution"] ?? 0.5);
        if($aggression > 0.7){ return "aggressive"; }
        if($caution > 0.7){ return "defensive"; }
        if((float)($traits["greed"] ?? 0.5) > 0.75 && $aggression < 0.4){ return "trader"; }
        return "opportunistic";
    }
    public function recordBattle(array $record) : void{
        $this->state["battles"][] = $record;
        if(count($this->state["battles"]) > 500){
            $this->state["battles"] = array_slice($this->state["battles"], -500);
        }
        $this->save();
    }
    /** @return array<int,array<string,mixed>> */
    public function battles() : array{ return $this->state["battles"]; }

    /**
     * Leaderboards from member records: top fighters (kills, then
     * assists, then damage) and strongest factions (net worth +
     * equipped gear value + wins).
     *
     * @param array<string,array<int,array<string,mixed>>> $membersByFaction
     * @return array<int,array<string,mixed>>
     */
    public static function fighterLeaderboard(array $membersByFaction, int $limit = 20) : array{
        $rows = [];
        foreach($membersByFaction as $factionId => $members){
            foreach($members as $member){
                $rows[] = ["member_id" => (string)$member["id"], "name" => (string)($member["name"] ?? ""),
                    "faction" => self::displayName($factionId),
                    "main_faction" => self::isNamedMain($factionId),
                    "kills" => (int)($member["kills"] ?? 0), "deaths" => (int)($member["deaths"] ?? 0),
                    "assists" => (int)($member["assists"] ?? 0),
                    "kd" => round((int)($member["kills"] ?? 0) / max(1, (int)($member["deaths"] ?? 0)), 2),
                    "damage" => round((float)($member["damage_dealt"] ?? 0), 1)];
            }
        }
        usort($rows, static fn($a, $b) => [$b["kills"], $b["assists"], $b["damage"]] <=> [$a["kills"], $a["assists"], $a["damage"]]);
        return array_slice($rows, 0, $limit);
    }
}
