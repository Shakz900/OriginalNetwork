<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;

/**
 * Persistent staggered AI schedules + realistic game timing
 * (Shaakir, 2026-12-12). The 8-listing faction cap and 40-listing
 * global AI cap bound how much AI can hold on /ah, but they do not
 * solve timing: before this, every faction gathered, produced,
 * bought and listed on the same minute tick, and a restart after
 * hours offline made every overdue timer fire at once.
 *
 * Rules enforced here, in the real execution path (director tick,
 * chunk-2 tick, AuctionHouseService::listForFaction):
 *  - Every faction has its own persistent next-due time per activity,
 *    seeded at a deterministic personality-influenced offset. Factions
 *    do not all act on the same tick.
 *  - A claim runs an activity AT MOST ONCE and reschedules from NOW.
 *    Missed slots are discarded, never replayed: 8 hours offline is
 *    not 8 hours of catch-up in one second.
 *  - On restart after a long gap, every overdue schedule is
 *    re-staggered into the future (bounded offline progress: at most
 *    one cycle per activity, spread over its period).
 *  - AH listing has a persistent per-faction cooldown AND a global
 *    AI listing rate limit, claimed atomically together so a denied
 *    global slot never eats the faction cooldown (or vice versa).
 *  - Nothing here is triggered by a player logging in. Claims only
 *    happen from the server's own repeating ticks, which run with
 *    zero players online.
 *  - SOTW: a fresh faction is seeded with future due times and zero
 *    stockpile (director defaults) — no instant developed base, no
 *    fabricated stockpile, no opening AH dump.
 *  - Persistence via JsonFileStore (atomic rename + .bak recovery).
 *    A crash between claim and action loses at most that one cycle;
 *    it can never duplicate items or money because the claim is
 *    persisted before the action runs.
 */
final class AiScheduleService{
    /** Base period (seconds) per activity before personality scaling. */
    public const BASE_PERIODS = [
        "director" => 60,     // strategic re-plan / goal / engineer
        "gather" => 1800,     // gathering work block (30m of assigned work)
        "scout" => 300,
        "build" => 600,       // expansion / engineering project
        "produce" => 900,     // production job check (craft time is in the job)
        "list" => 1200,       // per-faction AH listing cooldown
        "buy" => 600,         // AH buying scan
        "jackpot" => 600,     // jackpot ticket buying
        "recruit" => 900,
        "retaliation" => 1800,
        "engineering" => 600,
        "espionage" => 3600,
        "housekeeping" => 60, // global chunk-2 housekeeping
        "member_grind" => 60, // one player-faction AI member's work cycle (keyed member:<uuid>)
        // Cosmic lifecycle activities (2026-12-12 correction): the
        // scheduler governs the whole AI world, not just AH listing.
        "mining" => 1800,       // base-material work block (builders only)
        "spawner" => 900,       // spawner-room management / grind rotation
        "enchanting" => 900,    // Enchanter visit (buy/redeem/apply books)
        "envoy" => 1800,        // envoy wave participation (live wave every 30min)
        "koth" => 3600,         // KOTH participation decision
        "boss" => 3600,         // boss event participation (live hourly)
        "diplomacy" => 86400,   // alliance re-evaluation / betrayal decision
        "war" => 43200,         // war mobilisation / patrol proposal
        "raid" => 43200,        // raid mobilisation
        "distribution" => 900,  // equipment distribution sweep
        "restock" => 1800,      // potions/scrolls restocking
        "trading" => 900,       // direct trade / sell-back negotiation scan
        "social" => 1800,       // social party proposal scan (staggered)
    ];
    /** Global AI AH listing rate limit: at most one AI listing per this many seconds (+jitter). */
    public const GLOBAL_LISTING_INTERVAL = 90;
    /** Hard ceiling of AI listings in any rolling hour, whatever the interval allows. */
    public const GLOBAL_LISTINGS_PER_HOUR = 30;
    /** Gap after which restart re-staggers overdue schedules instead of firing them. */
    public const OFFLINE_THRESHOLD_SECONDS = 900;
    /** Offline progress is bounded to at most this many cycles per activity. */
    public const MAX_OFFLINE_CYCLES = 1;

    /** @var array{version:int,last_seen:int,last_offline_gap:int,factions:array<string,array<string,array{next_due:int,last_run:int,count:int}>>,global:array{next_ai_listing:int,listing_window:array<int,int>,housekeeping_next:int}} */
    private array $state = ["version"=>1,"last_seen"=>0,"last_offline_gap"=>0,"factions"=>[],
        "global"=>["next_ai_listing"=>0,"listing_window"=>[],"housekeeping_next"=>0]];
    private string $path;
    private int $batchDepth = 0;
    private bool $batchDirty = false;

    public function __construct(string $path, int $now){
        $this->path = $path;
        $decoded = JsonFileStore::readJson($path, 1, ["factions","global"]);
        if(is_array($decoded)){ $this->state = array_replace($this->state, $decoded); }
        $this->applyOfflineBound($now);
        $this->state["last_seen"] = $now;
        $this->save();
    }

    private function save() : void{
        // Stage D batched persistence: inside a tick batch, writes
        // coalesce into one flush at endBatch(). A crash mid-batch
        // loses at most that tick's claims/records (the same
        // at-most-one-cycle bound as before), never duplicates.
        if($this->batchDepth > 0){ $this->batchDirty = true; return; }
        JsonFileStore::write($this->path, json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
    public function beginBatch() : void{ $this->batchDepth++; }
    public function endBatch() : void{
        if($this->batchDepth > 0){ $this->batchDepth--; }
        if($this->batchDepth === 0 && $this->batchDirty){ $this->batchDirty = false; $this->save(); }
    }


    /** Personality-scaled period: patient/cautious factions act less often; greedy list/buy sooner; aggressive produce/gamble sooner. Market heat shortens listing cooldown for traders. */
    public static function periodFor(string $factionId, string $activity, float $marketHeat = 0.0) : int{
        $base = self::BASE_PERIODS[$activity] ?? 300;
        $t = AiFactionPersonality::traits($factionId);
        $factor = 1.0 + ($t["patience"] - 0.5) * 0.5 + ($t["caution"] - 0.5) * 0.3;
        if(in_array($activity, ["list","buy"], true)){ $factor -= ($t["greed"] - 0.5) * 0.5; }
        if(in_array($activity, ["produce","jackpot","gather"], true)){ $factor -= ($t["aggression"] - 0.5) * 0.3; }
        if($activity === "recruit"){ $factor -= ($t["ambition"] - 0.5) * 0.6 + ($t["aggression"] - 0.5) * 0.2; }
        if($activity === "member_grind"){ $factor -= ($t["competitiveness"] - 0.5) * 0.4; }
        if($activity === "list" && $marketHeat > 0.0){
            // Hot market (recorded price well above base): greedy/trader
            // factions bring surplus to market sooner, cautious barely move.
            $factor -= min(0.35, $marketHeat * 0.25) * (0.4 + $t["greed"] * 0.6);
        }
        return max(15, (int)round($base * max(0.45, min(1.8, $factor))));
    }

    /** Deterministic offset in [0, period) so 20 factions spread across the period, stable across restarts. */
    public static function staggerOffset(string $factionId, string $activity, int $period) : int{
        if($period <= 1){ return 0; }
        return (int)(crc32($factionId . "|" . $activity . "|stagger") & 0x7FFFFFFF) % $period;
    }

    /** Seed a faction's schedules in the future (SOTW / first sight). Never due immediately. */
    public function seedFaction(string $factionId, int $now) : void{
        $changed = false;
        foreach(self::BASE_PERIODS as $activity => $base){
            if($activity === "housekeeping"){ continue; }
            if(!isset($this->state["factions"][$factionId][$activity])){
                $period = self::periodFor($factionId, $activity);
                $this->state["factions"][$factionId][$activity] = [
                    // Stagger start within 10 minutes even for hourly
                    // activities: SOTW factions begin work promptly,
                    // just not all on the same tick.
                    "next_due" => $now + 5 + self::staggerOffset($factionId, $activity, min($period, 600)),
                    "last_run" => 0, "count" => 0,
                ];
                $changed = true;
            }
        }
        if($changed){ $this->save(); }
    }

    public function nextDue(string $factionId, string $activity) : ?int{
        $v = $this->state["factions"][$factionId][$activity]["next_due"] ?? null;
        return $v === null ? null : (int)$v;
    }

    public function runCount(string $factionId, string $activity) : int{
        return (int)($this->state["factions"][$factionId][$activity]["count"] ?? 0);
    }

    /**
     * Claim one run of an activity. True at most once per period;
     * reschedules from $now (missed slots discarded — no backlog
     * replay, however long the server was offline). First sight of a
     * faction seeds it in the future and returns false, so a fresh
     * SOTW faction never acts in its first seconds.
     */
    public function claim(string $factionId, string $activity, int $now, float $marketHeat = 0.0, float $scale = 1.0) : bool{
        if(!isset($this->state["factions"][$factionId][$activity])){
            $this->seedFaction($factionId, $now);
            return false;
        }
        $entry = &$this->state["factions"][$factionId][$activity];
        if($now < (int)$entry["next_due"]){ unset($entry); return false; }
        $period = max(15, (int)round(self::periodFor($factionId, $activity, $marketHeat) * max(0.4, min(2.5, $scale))));
        $entry["count"] = (int)$entry["count"] + 1;
        $entry["last_run"] = $now;
        // Jitter by run count so factions drift apart over time instead
        // of re-synchronising on a shared period boundary.
        $jitter = (int)(crc32($factionId . "|" . $activity . "|" . $entry["count"]) & 0x7FFFFFFF) % max(1, (int)($period * 0.25));
        $entry["next_due"] = $now + $period + $jitter;
        unset($entry);
        $this->state["last_seen"] = $now;
        $this->save();
        return true;
    }

    /** Peek without consuming: would a listing claim succeed right now? */
    public function listingEligible(string $factionId, int $now) : bool{
        $due = $this->nextDue($factionId, "list");
        if($due === null || $now < $due){ return false; }
        if($now < (int)$this->state["global"]["next_ai_listing"]){ return false; }
        $window = array_filter($this->state["global"]["listing_window"], static fn($t) => $now - (int)$t < 3600);
        return count($window) < self::GLOBAL_LISTINGS_PER_HOUR;
    }

    /**
     * Atomically claim an AI AH listing slot: per-faction cooldown AND
     * global rate limit together. Either both are consumed or neither
     * is — a faction denied by the global limit keeps its cooldown
     * ready for the next global slot, and 20 factions due at once
     * still produce at most one listing per global interval.
     */
    public function tryClaimListing(string $factionId, int $now, float $marketHeat = 0.0) : bool{
        if(!isset($this->state["factions"][$factionId]["list"])){
            $this->seedFaction($factionId, $now);
            return false;
        }
        if(!$this->listingEligible($factionId, $now)){ return false; }
        $entry = &$this->state["factions"][$factionId]["list"];
        $period = self::periodFor($factionId, "list", $marketHeat);
        $entry["count"] = (int)$entry["count"] + 1;
        $entry["last_run"] = $now;
        $jitter = (int)(crc32($factionId . "|list|" . $entry["count"]) & 0x7FFFFFFF) % max(1, (int)($period * 0.25));
        $entry["next_due"] = $now + $period + $jitter;
        unset($entry);
        $globalJitter = (int)(crc32($factionId . "|global-list|" . $now) & 0x7FFFFFFF) % 31;
        $this->state["global"]["next_ai_listing"] = $now + self::GLOBAL_LISTING_INTERVAL + $globalJitter;
        $window = array_values(array_filter($this->state["global"]["listing_window"], static fn($t) => $now - (int)$t < 3600));
        $window[] = $now;
        $this->state["global"]["listing_window"] = $window;
        $this->state["last_seen"] = $now;
        $this->save();
        return true;
    }

    /** Global housekeeping gate (chunk-2 sweeps etc.), once per period regardless of tick rate. */
    public function claimHousekeeping(int $now) : bool{
        if($now < (int)$this->state["global"]["housekeeping_next"]){ return false; }
        $this->state["global"]["housekeeping_next"] = $now + self::BASE_PERIODS["housekeeping"];
        $this->state["last_seen"] = $now;
        $this->save();
        return true;
    }

    /**
     * Bounded offline progress. If the server was away longer than the
     * threshold, every overdue schedule is re-staggered into the
     * future spread over its own period, and the global listing gate
     * is pushed out too. The world then develops naturally from
     * restart — at most MAX_OFFLINE_CYCLES per activity is ever
     * "owed", and even that arrives spread out, never as a burst.
     * Returns the offline gap in seconds (0 when none).
     */
    public function applyOfflineBound(int $now) : int{
        $lastSeen = (int)($this->state["last_seen"] ?? 0);
        if($lastSeen <= 0){ return 0; }
        $gap = $now - $lastSeen;
        if($gap < self::OFFLINE_THRESHOLD_SECONDS){ return 0; }
        foreach($this->state["factions"] as $factionId => $activities){
            foreach($activities as $activity => $entry){
                if((int)($entry["next_due"] ?? 0) <= $now){
                    $period = self::periodFor((string)$factionId, (string)$activity);
                    $this->state["factions"][$factionId][$activity]["next_due"] =
                        $now + 5 + self::staggerOffset((string)$factionId, (string)$activity, $period);
                }
            }
        }
        if((int)$this->state["global"]["next_ai_listing"] <= $now){
            $this->state["global"]["next_ai_listing"] = $now + self::GLOBAL_LISTING_INTERVAL;
        }
        $this->state["global"]["listing_window"] = array_values(array_filter(
            $this->state["global"]["listing_window"], static fn($t) => $now - (int)$t < 3600));
        $this->state["global"]["housekeeping_next"] = max((int)$this->state["global"]["housekeeping_next"], $now + 30);
        $this->state["last_offline_gap"] = $gap;
        $this->save();
        return $gap;
    }

    public function lastOfflineGap() : int{ return (int)($this->state["last_offline_gap"] ?? 0); }

    /**
     * Resource reserve a faction keeps back before anything is surplus:
     * equipment (diamonds/iron/gold for the next gear cycle), defence
     * (stone/wood for walls/repairs), upgrades and planned activity
     * (goal-driven: defending/raiding factions hold more). Cautious and
     * defensive factions reserve more; greedy ones reserve less.
     *
     * @return array<string,int>
     */
    public static function reserveFor(string $factionId, string $goal = "grind", float $avgGearTier = 0.0) : array{
        $t = AiFactionPersonality::traits($factionId);
        $scale = 0.7 + $t["caution"] * 0.8 + $t["economic_discipline"] * 0.4 - $t["greed"] * 0.3;
        if(in_array($goal, ["defend","recover"], true)){ $scale *= 1.5; }
        if($goal === "raid"){ $scale *= 1.25; }
        if($avgGearTier < 2.0){ $scale *= 1.3; } // still gearing up: keep materials
        $r = static fn(int $base) : int => max(0, (int)round($base * $scale));
        return ["wood"=>$r(60),"stone"=>$r(80),"iron"=>$r(24)]; // base-building reserve only
    }

    /** Genuine surplus above reserve, per resource. */
    public static function surplus(array $stockpile, array $reserve) : array{
        $out = [];
        foreach($reserve as $res => $keep){
            $out[$res] = max(0, (int)($stockpile[$res] ?? 0) - (int)$keep);
        }
        return $out;
    }

    /** True only when spending $costs leaves the full reserve intact. */
    public static function canSpendSurplus(array $stockpile, array $costs, array $reserve) : bool{
        foreach($costs as $res => $amount){
            if((int)($stockpile[$res] ?? 0) - (int)$amount < (int)($reserve[$res] ?? 0)){ return false; }
        }
        return true;
    }
}
