<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\player\Player;

/**
 * Solo journey — the single-player progression path, built so faction
 * members can join in instead of being locked out.
 *
 * The loop, as a player experiences it:
 *   log in -> today's session goals (/solo goals) -> grind toward the next
 *   journey stage -> win a KOTH / raid a rival / clear a dungeon wave ->
 *   collect a G-Set piece, mask or trinket -> climb the rival ladder ->
 *   get a bounty on your head -> defend it.
 *
 * Three parts, all in this one service so they share one save file:
 *   1. Journey stages (8, sequential, one at a time) — the long arc from
 *      first kill to God Set. Rewards are PLUGIN DEFAULTS.
 *   2. Session goals (3 per day, deterministic per player+day, like the
 *      daily quests in QuestService) — the reason to log in today.
 *   3. Bounties + collections — the world reacting to you.
 *
 * FACTION CO-OP (the key requirement): nothing here is solo-only.
 * - A party is the player plus any faction members who joined with
 *   /solo party. Party members' progress counts toward EVERY party
 *   member's stage and session goals at full rate (shared progress —
 *   playing together never slows anyone down).
 * - Money rewards are split equally across the party (remainder to the
 *   leader); Quest Tokens and XP go to each contributor in full, so
 *   helping a factionmate never costs you your own reward.
 * - Stage / goal / bounty announcements credit the player AND their
 *   faction (the live layer passes the faction name through).
 * - Dungeon and rival-ladder difficulty scale with party size (see
 *   RivalLadderService::scaleForParty() and SoloDungeonService), so a
 *   team does not trivialise content and a solo player is never locked
 *   out of it.
 *
 * Persistence: one JSON file (solo-journey.json) via JsonFileStore, like
 * OnboardingService. No Database change, so no migration is needed.
 * Rewards use the existing authorities only: money via EconomyService
 * and Quest Tokens via Database::addQuestTokens.
 */
final class SoloJourneyService{

    // -- Journey stages -----------------------------------------------------

    /** Stage value stored once every stage is complete. */
    public const COMPLETE = 8;

    /** Events this service understands (QuestService event names reused). */
    public const EVENT_KILL = "kill";
    public const EVENT_KOTH_WIN = "koth_win";
    public const EVENT_LMS_WIN = "lms_win";
    public const EVENT_ENVOY_LOOT = "envoy_loot";
    public const EVENT_BOSS_KILL = "boss_kill";
    public const EVENT_RAID_BREACH = "raid_breach";
    public const EVENT_GSET_PIECE = "gset_piece";
    public const EVENT_DUNGEON_WAVE = "dungeon_wave";
    public const EVENT_MASK_FOUND = "mask_found";
    public const EVENT_TRINKET_FOUND = "trinket_found";
    public const EVENT_OUTPOST = "outpost";

    /**
     * Journey stages. Fields: name, instruction, event, target, money,
     * xp (levels), tokens. All reward numbers are PLUGIN DEFAULTS.
     *
     * @var array<int, array{name:string, instruction:string, event:string, target:int, money:int, xp:int, tokens:int}>
     */
    public const STAGES = [
        0 => ["name" => "First Blood", "instruction" => "Kill 1 enemy player in the Warzone", "event" => self::EVENT_KILL, "target" => 1, "money" => 500, "xp" => 1, "tokens" => 1],
        1 => ["name" => "First G-Set Piece", "instruction" => "Get your first G-Set piece (crate, shop, boss or dungeon)", "event" => self::EVENT_GSET_PIECE, "target" => 1, "money" => 1000, "xp" => 2, "tokens" => 2],
        2 => ["name" => "King of the Hill", "instruction" => "Win a KOTH — hold the beacon for the full 5 minutes", "event" => self::EVENT_KOTH_WIN, "target" => 1, "money" => 2500, "xp" => 5, "tokens" => 2],
        3 => ["name" => "Raider", "instruction" => "Breach a rival base 3 times", "event" => self::EVENT_RAID_BREACH, "target" => 3, "money" => 5000, "xp" => 5, "tokens" => 3],
        4 => ["name" => "Boss Slayer", "instruction" => "Land the killing blow on 3 warzone / LMS / End bosses", "event" => self::EVENT_BOSS_KILL, "target" => 3, "money" => 7500, "xp" => 8, "tokens" => 3],
        5 => ["name" => "Envoy Hunter", "instruction" => "Loot 25 Envoy chests", "event" => self::EVENT_ENVOY_LOOT, "target" => 25, "money" => 10000, "xp" => 8, "tokens" => 4],
        6 => ["name" => "Dungeon Delver", "instruction" => "Clear 10 solo-dungeon waves (/solo dungeon)", "event" => self::EVENT_DUNGEON_WAVE, "target" => 10, "money" => 15000, "xp" => 10, "tokens" => 5],
        7 => ["name" => "God Set", "instruction" => "Complete a full God Set — all 4 pieces of one G-Set", "event" => self::EVENT_GSET_PIECE, "target" => 4, "money" => 50000, "xp" => 20, "tokens" => 10],
    ];

    // -- Session goals (3 per day) ------------------------------------------

    /**
     * Session-goal pool. Same shape as STAGES entries. PLUGIN DEFAULTS.
     *
     * @var array<string, array{name:string, instruction:string, event:string, target:int, money:int, xp:int, tokens:int}>
     */
    public const SESSION_GOALS = [
        "warm_up_kills" => ["name" => "Warm-Up", "instruction" => "Kill 3 enemy players", "event" => self::EVENT_KILL, "target" => 3, "money" => 1000, "xp" => 2, "tokens" => 1],
        "envoy_run" => ["name" => "Envoy Run", "instruction" => "Loot 5 Envoy chests", "event" => self::EVENT_ENVOY_LOOT, "target" => 5, "money" => 1500, "xp" => 2, "tokens" => 1],
        "outpost_run" => ["name" => "Outpost Run", "instruction" => "Capture 1 Outpost", "event" => self::EVENT_OUTPOST, "target" => 1, "money" => 2000, "xp" => 3, "tokens" => 1],
        "boss_hunt" => ["name" => "Boss Hunt", "instruction" => "Land the killing blow on 1 boss", "event" => self::EVENT_BOSS_KILL, "target" => 1, "money" => 3000, "xp" => 5, "tokens" => 2],
        "dungeon_run" => ["name" => "Dungeon Run", "instruction" => "Clear 3 solo-dungeon waves", "event" => self::EVENT_DUNGEON_WAVE, "target" => 3, "money" => 2500, "xp" => 4, "tokens" => 2],
        "raid_run" => ["name" => "Raid Run", "instruction" => "Breach a rival base 1 time", "event" => self::EVENT_RAID_BREACH, "target" => 1, "money" => 2500, "xp" => 4, "tokens" => 2],
        "mask_hunt" => ["name" => "Mask Hunt", "instruction" => "Find 1 mask", "event" => self::EVENT_MASK_FOUND, "target" => 1, "money" => 2000, "xp" => 3, "tokens" => 2],
        "koth_push" => ["name" => "KOTH Push", "instruction" => "Win 1 KOTH", "event" => self::EVENT_KOTH_WIN, "target" => 1, "money" => 4000, "xp" => 5, "tokens" => 2],
        "lms_push" => ["name" => "LMS Push", "instruction" => "Win 1 LMS round", "event" => self::EVENT_LMS_WIN, "target" => 1, "money" => 4000, "xp" => 5, "tokens" => 2],
        "gear_up" => ["name" => "Gear Up", "instruction" => "Get 2 G-Set pieces", "event" => self::EVENT_GSET_PIECE, "target" => 2, "money" => 3000, "xp" => 4, "tokens" => 2],
        "trinket_hunt" => ["name" => "Trinket Hunt", "instruction" => "Find 1 soul trinket", "event" => self::EVENT_TRINKET_FOUND, "target" => 1, "money" => 3000, "xp" => 4, "tokens" => 2],
        "slayer" => ["name" => "Slayer", "instruction" => "Kill 10 enemy players", "event" => self::EVENT_KILL, "target" => 10, "money" => 5000, "xp" => 6, "tokens" => 3],
    ];

    /** Session goals assigned per day. */
    public const SESSION_GOAL_COUNT = 3;

    // -- Collections ----------------------------------------------------------

    /** G-Set ids (CosmicArmorSetService::SETS keys) — 11 in total. */
    public const GSET_IDS = ["phantom", "yeti", "engineer", "dimensional_traveler", "dragon_slayer", "ranger", "mother_of_yijki", "supreme", "koth", "ancient", "mutant"];

    /** Soul trinket ids (CosmicSoulTrinketCatalog::TRINKETS keys) — 7. */
    public const TRINKET_IDS = ["forcefield", "soul_pearl", "tombstone", "soul_shield", "soul_sword", "soul_bow", "soul_charm"];

    /** Masks in the catalogue (CosmicMaskCatalog, 36). Tracked by name. */
    public const MASK_TOTAL = 36;

    /** Completing a whole collection grants this many Quest Tokens. PLUGIN DEFAULT. */
    public const COLLECTION_COMPLETE_TOKENS = 5;

    // -- Bounties -------------------------------------------------------------

    /** A bounty lives this long before it expires unclaimed. */
    public const BOUNTY_TTL_SECONDS = 3600;

    /** Killstreak that puts a bounty on a player's head automatically. */
    public const BOUNTY_KILLSTREAK = 3;

    /** Base bounty value; +$1,000 per kill past the threshold. PLUGIN DEFAULT. */
    public const BOUNTY_BASE = 5000;

    /** @var array<string, array{stage:int, progress:int, goals:array<string, array{progress:int, claimed:bool}>, goal_day:string, found_gsets:list<string>, found_trinkets:list<string>, found_masks:list<string>}> */
    private array $players = [];

    /** @var array<string, array{amount:int, placed_by:string, reason:string, expires:int}> target uuid => bounty */
    private array $bounties = [];

    /** @var array<string, list<string>> leader uuid => party member uuids (leader first) */
    private array $parties = [];

    /**
     * @param mixed $creditMoney callable(string $uuid, int $amount, string $reason): bool
     * @param mixed $grantTokens callable(string $uuid, int $amount): int
     */
    public function __construct(
        private string $dataPath,
        private mixed $creditMoney = null,
        private mixed $grantTokens = null,
    ){
        $this->load();
    }

    /** Live wiring: money via EconomyService, tokens via the Database. */
    public static function fromPlugin(Main $plugin) : self{
        return new self(
            $plugin->getDataFolder() . "solo-journey.json",
            static fn(string $uuid, int $amount, string $reason): bool => $plugin->getEconomy()->credit($uuid, $amount, $reason),
            static fn(string $uuid, int $amount): int => $plugin->getDatabase()->addQuestTokens($uuid, $amount),
        );
    }

    public static function today() : string{
        return gmdate("Y-m-d");
    }

    // -- Pure helpers ---------------------------------------------------------

    /** Split $total money across $count party members; remainder goes to the leader (index 0). */
    public static function splitMoney(int $total, int $count) : array{
        if($count <= 0){
            return [];
        }
        $each = intdiv($total, $count);
        $shares = array_fill(0, $count, $each);
        $shares[0] += $total - $each * $count;
        return $shares;
    }

    /** Deterministic session goals for a player+day (same set all day). */
    public static function assignSessionGoals(string $uuid, string $day, int $count = self::SESSION_GOAL_COUNT) : array{
        $ids = array_keys(self::SESSION_GOALS);
        $total = count($ids);
        if($count <= 0 || $total === 0){
            return [];
        }
        $count = min($count, $total);
        $offset = (int)(crc32($uuid . "|solo|" . $day) % $total);
        $picked = [];
        for($i = 0; $i < $count; ++$i){
            $picked[] = $ids[($offset + $i) % $total];
        }
        return $picked;
    }

    /** Collection completion: unique found / total, 0.0–1.0. Pure. */
    public static function collectionFraction(array $found, int $total) : float{
        if($total <= 0){
            return 1.0;
        }
        return min(1.0, count(array_unique($found)) / $total);
    }

    /** Bounty value for a killstreak: base + $1,000 per kill past the threshold. Pure. */
    public static function bountyForStreak(int $streak) : int{
        if($streak < self::BOUNTY_KILLSTREAK){
            return 0;
        }
        return self::BOUNTY_BASE + ($streak - self::BOUNTY_KILLSTREAK) * 1000;
    }

    public static function stageName(int $stage) : string{
        return self::STAGES[$stage]["name"] ?? "Legend";
    }

    // -- Journey stages -------------------------------------------------------

    public function getStage(string $uuid) : int{
        return $this->state($uuid)["stage"];
    }

    public function isComplete(string $uuid) : bool{
        return $this->getStage($uuid) >= self::COMPLETE;
    }

    /** What the player should do next on the journey. */
    public function nextInstruction(string $uuid) : string{
        $stage = $this->getStage($uuid);
        if($stage >= self::COMPLETE){
            return "Journey complete — you are a Legend. Keep climbing the rival ladder and defending your bounty.";
        }
        $state = $this->state($uuid);
        return self::STAGES[$stage]["instruction"] . " (" . $state["progress"] . "/" . self::STAGES[$stage]["target"] . ")";
    }

    /**
     * Record an event for a player — and, when they are in a party, for
     * every party member too (shared progress at full rate). Returns, per
     * player uuid, the stages / session goals completed by this event.
     * Money rewards are split across the party; tokens go to each
     * contributor in full.
     *
     * @param list<string> $partyUuids party members (actor first); [] = solo
     * @return array<string, array{stages:list<int>, goals:list<string>}>
     */
    public function recordEvent(string $uuid, string $event, int $amount = 1, array $partyUuids = []) : array{
        $members = $partyUuids === [] ? [$uuid] : array_values(array_unique($partyUuids));
        if(!in_array($uuid, $members, true)){
            array_unshift($members, $uuid);
        }
        $results = [];
        foreach($members as $index => $member){
            $results[$member] = $this->applyEventToPlayer($member, $event, $amount, count($members), $index);
        }
        $this->save();
        return $results;
    }

    /** Advance one player's stage + session goals for an event. $shareIndex is the member's index in the party (0 = leader, gets any remainder). */
    private function applyEventToPlayer(string $uuid, string $event, int $amount, int $partySize, int $shareIndex = 0) : array{
        // Ensure today's goals exist FIRST: ensureGoals() reloads the
        // player's state, so it must run before this method mutates it.
        $this->ensureGoals($uuid);
        $state = $this->state($uuid);
        $completedStages = [];
        $completedGoals = [];
        $stage = $state["stage"];
        if($stage < self::COMPLETE && self::STAGES[$stage]["event"] === $event){
            $state["progress"] = min(self::STAGES[$stage]["target"], $state["progress"] + max(0, $amount));
            if($state["progress"] >= self::STAGES[$stage]["target"]){
                $completedStages[] = $stage;
                $reward = self::STAGES[$stage];
                $this->grantMoney($uuid, self::splitMoney($reward["money"], $partySize)[$shareIndex] ?? $reward["money"], "solo journey stage " . $stage . " (" . $reward["name"] . ")");
                if($reward["tokens"] > 0 && is_callable($this->grantTokens)){
                    ($this->grantTokens)($uuid, $reward["tokens"]);
                }
                $state["stage"] = $stage + 1;
                $state["progress"] = 0;
            }
        }
        foreach($state["goals"] as $goalId => $goal){
            $definition = self::SESSION_GOALS[$goalId] ?? null;
            if($definition === null || $definition["event"] !== $event || $goal["claimed"]){
                continue;
            }
            if($goal["progress"] >= $definition["target"]){
                continue;
            }
            $goal["progress"] = min($definition["target"], $goal["progress"] + max(0, $amount));
            $state["goals"][$goalId] = $goal;
            if($goal["progress"] >= $definition["target"]){
                $completedGoals[] = $goalId;
            }
        }
        $this->players[$uuid] = $state;
        return ["stages" => $completedStages, "goals" => $completedGoals];
    }

    /**
     * Claim a completed session goal's reward. Money is split across the
     * player's current party; tokens go to the claimer in full. Returns
     * the money granted, 0 when not claimable.
     */
    public function claimSessionGoal(string $uuid, string $goalId, array $partyUuids = []) : int{
        $this->ensureGoals($uuid);
        $state = $this->state($uuid);
        $goal = $state["goals"][$goalId] ?? null;
        $definition = self::SESSION_GOALS[$goalId] ?? null;
        if($goal === null || $definition === null || $goal["claimed"] || $goal["progress"] < $definition["target"]){
            return 0;
        }
        $state["goals"][$goalId]["claimed"] = true;
        $this->players[$uuid] = $state;
        $this->save();
        $members = $partyUuids === [] ? [$uuid] : array_values(array_unique($partyUuids));
        $index = array_search($uuid, $members, true);
        $share = self::splitMoney($definition["money"], count($members))[is_int($index) ? $index : 0] ?? $definition["money"];
        $this->grantMoney($uuid, $share, "solo session goal " . $goalId);
        if($definition["tokens"] > 0 && is_callable($this->grantTokens)){
            ($this->grantTokens)($uuid, $definition["tokens"]);
        }
        return $share;
    }

    /** Today's session goals with progress for a player. */
    public function sessionGoals(string $uuid) : array{
        $this->ensureGoals($uuid);
        return $this->state($uuid)["goals"];
    }

    private function ensureGoals(string $uuid) : void{
        $state = $this->state($uuid);
        $day = self::today();
        if($state["goal_day"] === $day && $state["goals"] !== []){
            return;
        }
        $goals = [];
        foreach(self::assignSessionGoals($uuid, $day) as $goalId){
            $goals[$goalId] = ["progress" => 0, "claimed" => false];
        }
        $state["goals"] = $goals;
        $state["goal_day"] = $day;
        $this->players[$uuid] = $state;
        $this->save();
    }

    // -- Parties (faction co-op) ----------------------------------------------

    /** Start / replace a party: leader + faction members. Returns the party list (leader first). */
    public function createParty(string $leaderUuid, array $memberUuids) : array{
        $party = array_values(array_unique(array_merge([$leaderUuid], $memberUuids)));
        $this->parties[$leaderUuid] = $party;
        $this->save();
        return $party;
    }

    /** Party led by $leaderUuid, or [] when none. */
    public function partyOf(string $leaderUuid) : array{
        return $this->parties[$leaderUuid] ?? [];
    }

    /** The party $uuid is a member of (led by anyone), or [] when in none. */
    public function partyContaining(string $uuid) : array{
        foreach($this->parties as $members){
            if(in_array($uuid, $members, true)){
                return $members;
            }
        }
        return [];
    }

    /** Disband the party led by $leaderUuid. */
    public function disbandParty(string $leaderUuid) : void{
        unset($this->parties[$leaderUuid]);
        $this->save();
    }

    // -- Collections ----------------------------------------------------------

    /** Record a found item (G-Set piece / trinket / mask name). Returns true when it was new. */
    public function recordFound(string $uuid, string $category, string $id) : bool{
        $state = $this->state($uuid);
        $key = match($category){
            "gset" => "found_gsets",
            "trinket" => "found_trinkets",
            "mask" => "found_masks",
            default => null,
        };
        if($key === null){
            return false;
        }
        if(in_array($id, $state[$key], true)){
            return false;
        }
        $wasComplete = $this->collectionFraction($state[$key], $this->categoryTotal($category)) >= 1.0;
        $state[$key][] = $id;
        $this->players[$uuid] = $state;
        $this->save();
        if(!$wasComplete && $this->collectionFraction($state[$key], $this->categoryTotal($category)) >= 1.0 && is_callable($this->grantTokens)){
            ($this->grantTokens)($uuid, self::COLLECTION_COMPLETE_TOKENS);
        }
        return true;
    }

    public function categoryTotal(string $category) : int{
        return match($category){
            "gset" => count(self::GSET_IDS),
            "trinket" => count(self::TRINKET_IDS),
            "mask" => self::MASK_TOTAL,
            default => 0,
        };
    }

    /** Collection progress per category: found count, total, fraction. */
    public function collectionProgress(string $uuid) : array{
        $state = $this->state($uuid);
        $out = [];
        foreach(["gset" => "found_gsets", "trinket" => "found_trinkets", "mask" => "found_masks"] as $category => $key){
            $total = $this->categoryTotal($category);
            $out[$category] = ["found" => count(array_unique($state[$key])), "total" => $total, "fraction" => self::collectionFraction($state[$key], $total)];
        }
        return $out;
    }

    // -- Bounties ---------------------------------------------------------------

    /**
     * Place (or raise) a bounty on $targetUuid. Returns the bounty amount.
     * Bounties are paid from the server (PLUGIN DEFAULT values), never
     * taken from a player's wallet, so placing one cannot be used to drain
     * anyone — the risk is only that someone collects it.
     */
    public function placeBounty(string $targetUuid, string $placedBy, string $reason, int $amount, int $now) : int{
        $existing = $this->bounties[$targetUuid] ?? null;
        $amount = max(0, $amount);
        if($existing !== null && $existing["expires"] > $now){
            $amount = max($existing["amount"], $amount);
        }
        $this->bounties[$targetUuid] = ["amount" => $amount, "placed_by" => $placedBy, "reason" => $reason, "expires" => $now + self::BOUNTY_TTL_SECONDS];
        $this->save();
        return $amount;
    }

    /** Automatic bounty from a killstreak. Returns the amount, 0 when below threshold. */
    public function placeStreakBounty(string $targetUuid, int $streak, int $now) : int{
        $amount = self::bountyForStreak($streak);
        if($amount <= 0){
            return 0;
        }
        return $this->placeBounty($targetUuid, "server", $streak . "-kill streak", $amount, $now);
    }

    /** Live bounty on a player, or null when none / expired. */
    public function bountyOn(string $targetUuid, int $now) : ?array{
        $bounty = $this->bounties[$targetUuid] ?? null;
        if($bounty === null || $bounty["expires"] <= $now){
            return null;
        }
        return $bounty;
    }

    /**
     * Claim a bounty: $killerUuid killed $targetUuid. Returns the amount
     * paid, 0 when there is no live bounty, the killer is the target, or
     * $sameFaction is true (factionmates cannot farm each other's bounty).
     * The bounty is removed exactly once — a second claim pays 0.
     */
    public function claimBounty(string $killerUuid, string $targetUuid, int $now, bool $sameFaction = false) : int{
        if($killerUuid === $targetUuid || $sameFaction){
            return 0;
        }
        $bounty = $this->bountyOn($targetUuid, $now);
        if($bounty === null){
            return 0;
        }
        unset($this->bounties[$targetUuid]);
        $this->save();
        $this->grantMoney($killerUuid, (int)$bounty["amount"], "bounty collected on " . $targetUuid);
        return (int)$bounty["amount"];
    }

    /** Remove expired bounties. Returns how many were removed. */
    public function sweepExpiredBounties(int $now) : int{
        $removed = 0;
        foreach($this->bounties as $target => $bounty){
            if($bounty["expires"] <= $now){
                unset($this->bounties[$target]);
                ++$removed;
            }
        }
        if($removed > 0){
            $this->save();
        }
        return $removed;
    }

    // -- Snapshot for scoreboard / menu ----------------------------------------

    /**
     * Pure progress snapshot for the scoreboard/menu layer.
     *
     * @return array{stage:int, stage_name:string, instruction:string, goals:array<string, array{progress:int, claimed:bool}>, collections:array<string, array{found:int, total:int, fraction:float}>, bounty:?array{amount:int, placed_by:string, reason:string, expires:int}}
     */
    public function snapshot(string $uuid, int $now) : array{
        return [
            "stage" => $this->getStage($uuid),
            "stage_name" => self::stageName($this->getStage($uuid)),
            "instruction" => $this->nextInstruction($uuid),
            "goals" => $this->sessionGoals($uuid),
            "collections" => $this->collectionProgress($uuid),
            "bounty" => $this->bountyOn($uuid, $now),
        ];
    }

    // -- Live path --------------------------------------------------------------

    /** Live path: record an event for an online player (party = their /solo party). */
    public function recordEventFor(Player $player, string $event, int $amount = 1) : array{
        $uuid = $player->getUniqueId()->toString();
        $party = [];
        foreach($this->parties as $members){
            if(in_array($uuid, $members, true)){
                $party = $members;
                break;
            }
        }
        return $this->recordEvent($uuid, $event, $amount, $party);
    }

    private function grantMoney(string $uuid, int $amount, string $reason) : void{
        if($amount > 0 && is_callable($this->creditMoney)){
            ($this->creditMoney)($uuid, $amount, $reason);
        }
    }

    /** @return array{stage:int, progress:int, goals:array<string, array{progress:int, claimed:bool}>, goal_day:string, found_gsets:list<string>, found_trinkets:list<string>, found_masks:list<string>} */
    private function state(string $uuid) : array{
        return $this->players[$uuid] ?? ["stage" => 0, "progress" => 0, "goals" => [], "goal_day" => "", "found_gsets" => [], "found_trinkets" => [], "found_masks" => []];
    }

    private function load() : void{
        if(!is_file($this->dataPath)){
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->dataPath), true);
        if(!is_array($decoded)){
            return;
        }
        foreach($decoded["players"] ?? [] as $uuid => $row){
            if(!is_string($uuid) || !is_array($row)){
                continue;
            }
            $this->players[$uuid] = [
                "stage" => min(self::COMPLETE, max(0, (int)($row["stage"] ?? 0))),
                "progress" => max(0, (int)($row["progress"] ?? 0)),
                "goals" => is_array($row["goals"] ?? null) ? $row["goals"] : [],
                "goal_day" => (string)($row["goal_day"] ?? ""),
                "found_gsets" => array_values(array_filter(array_map("strval", (array)($row["found_gsets"] ?? [])))),
                "found_trinkets" => array_values(array_filter(array_map("strval", (array)($row["found_trinkets"] ?? [])))),
                "found_masks" => array_values(array_filter(array_map("strval", (array)($row["found_masks"] ?? [])))),
            ];
        }
        foreach($decoded["bounties"] ?? [] as $uuid => $row){
            if(!is_string($uuid) || !is_array($row)){
                continue;
            }
            $this->bounties[$uuid] = ["amount" => max(0, (int)($row["amount"] ?? 0)), "placed_by" => (string)($row["placed_by"] ?? "server"), "reason" => (string)($row["reason"] ?? ""), "expires" => (int)($row["expires"] ?? 0)];
        }
        foreach($decoded["parties"] ?? [] as $leader => $members){
            if(!is_string($leader) || !is_array($members)){
                continue;
            }
            $this->parties[$leader] = array_values(array_unique(array_map("strval", $members)));
        }
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "players" => $this->players, "bounties" => $this->bounties, "parties" => $this->parties], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        JsonFileStore::write($this->dataPath, $json);
    }
}
