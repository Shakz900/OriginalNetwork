<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * ONE unified reputation system — chunk 2. The chunk-1 audit found THREE
 * disconnected systems that never talked to each other:
 *
 * (1) SocialSimulation (0–100, default 50, shown by /network rep) — only
 *     changed by war kills; gates nothing except NPC chat lines.
 * (2) ServerHistory (only ever increases; getReputation() had NO caller;
 *     a "betrayal" event type existed but nothing ever recorded one).
 * (3) Escrow trading reputation (completed×10 + volume/100000 −
 *     disputed×5 − cancelled×1; tiers Newcomer / Trusted ≥10 / Reliable
 *     ≥50 / Elite ≥150; shown by /escrow stats; read by NO trade/AH/
 *     escrow/AI decision).
 *
 * This service is the single authority. It COMBINES the three existing
 * scores into one 0–100 number (combine()), it is the ONLY place that
 * records reputation events (recordEvent() — including betrayal and scam
 * events, which previously had no writer), and it owns the gates that
 * trade, escrow, AI trading and the middleman read:
 *
 * - score < 20: AI factions refuse unprotected deals with this player
 *   (escrow only), and the player cannot act as a middleman.
 * - score < 40: direct trades are refused by AI; escrow is required.
 * - score ≥ 70: trusted — AI will accept direct trades and offer better
 *   prices; the player may act as a middleman.
 *
 * Events decay: an event's weight halves every 30 days, so a reformed
 * player recovers — but betrayal and scam events are recorded in ALL
 * three underlying stores by the live layer (the live layer calls the
 * existing adjustReputation / record / recordReputation methods AND this
 * service), so the old numbers stay consistent instead of drifting apart.
 *
 * Pure except for the JSON event store; covered by tests/chunk2.php.
 */
final class UnifiedReputationService{
    /** Score below which AI refuse unprotected deals (escrow only). */
    public const ESCROW_ONLY_BELOW = 20;
    /** Score below which AI refuse direct trades (escrow required). */
    public const DIRECT_TRADE_MIN = 40;
    /** Score at which a player is trusted (middleman, better AI prices). */
    public const TRUSTED_AT = 70;

    public const TIERS = [
        0 => "Outcast",
        20 => "Newcomer",
        40 => "Known Trader",
        70 => "Trusted Trader",
        90 => "Elite Trader",
    ];

    /** Event weights (applied to the score delta, before decay). */
    public const EVENT_WEIGHTS = [
        "trade_completed" => 1,
        "trade_honoured" => 2,
        "escrow_completed" => 2,
        "war_kill" => 1,
        "betrayal" => -15,
        "scam" => -20,
        "middleman_scam" => -35,
        "scam_attempt" => -8,
        "escrow_disputed" => -5,
        "escrow_cancelled" => -1,
        "agreement_broken" => -10,
        "help_given" => 3,
    ];
    /** An event's weight halves every 30 days. */
    public const DECAY_HALF_LIFE_DAYS = 30;

    /** @var array{version: int, events: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "events" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["events"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "events" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist unified reputation state."); }
    }

    /**
     * Combine the three legacy scores into ONE 0–100 score.
     * - $social: 0–100 (SocialSimulation, default 50).
     * - $escrowScore: the raw EscrowStore score (unbounded, typically
     *   0–150+); normalised to 0–100 by tier (0 → 0, 10 → 25, 50 → 60,
     *   150 → 100).
     * - $historyReputation: ServerHistory's ever-increasing total; capped
     *   at 100 and used only as a small positive signal (a long clean
     *   history lifts the score, it cannot rescue a bad escrow record).
     * Weights: social 40%, escrow 50%, history 10%.
     */
    public static function combine(int $social, int $escrowScore, int $historyReputation) : int{
        $social = max(0, min(100, $social));
        $escrow = self::normaliseEscrow($escrowScore);
        $history = max(0, min(100, $historyReputation));
        return (int)round(0.40 * $social + 0.50 * $escrow + 0.10 * $history);
    }

    public static function normaliseEscrow(int $escrowScore) : int{
        if($escrowScore <= 0){ return 0; }
        if($escrowScore >= 150){ return 100; }
        if($escrowScore >= 50){ return 60 + (int)round(($escrowScore - 50) / 100 * 40); }
        if($escrowScore >= 10){ return 25 + (int)round(($escrowScore - 10) / 40 * 35); }
        return (int)round($escrowScore / 10 * 25);
    }

    public static function tier(int $score) : string{
        $tier = "Outcast";
        foreach(self::TIERS as $min => $name){
            if($score >= $min){ $tier = $name; }
        }
        return $tier;
    }

    /** Record a reputation event. Betrayal and scam are first-class here. */
    public function recordEvent(string $type, string $actor, string $target = "", string $detail = "", ?int $now = null) : void{
        if(!isset(self::EVENT_WEIGHTS[$type])){ return; }
        $this->state["events"][] = [
            "type" => $type, "actor" => $actor, "target" => $target,
            "detail" => $detail, "at" => $now ?? time(),
        ];
        // Keep the log bounded: the most recent 500 events only.
        if(count($this->state["events"]) > 500){
            $this->state["events"] = array_slice($this->state["events"], -500);
        }
        $this->save();
    }

    /**
     * A player's score from their recorded events, on top of a base score
     * (their combined legacy score). Events decay: weight halves every
     * 30 days. Result clamped 0–100.
     */
    public function score(string $actor, int $baseScore, ?int $now = null) : int{
        $now ??= time();
        $score = $baseScore;
        foreach($this->state["events"] as $e){
            if($e["actor"] !== $actor){ continue; }
            $ageDays = max(0, ($now - (int)$e["at"]) / 86400);
            $decay = pow(0.5, $ageDays / self::DECAY_HALF_LIFE_DAYS);
            $score += (self::EVENT_WEIGHTS[$e["type"]] ?? 0) * $decay;
        }
        return (int)round(max(0, min(100, $score)));
    }

    /**
     * A player's trust, 0–100, as the AI trade layer reads it
     * (AiChatService::answerMoneyOffer). It is the unified reputation
     * score with a neutral 50 base — a player with no recorded events
     * is trusted at 50, betrayals/scams drag it down, honoured deals
     * lift it. Same scale as score(), same decay.
     */
    public function trustFor(string $actor, ?int $now = null) : int{
        return $this->score($actor, 50, $now);
    }

    /** Has this actor ever betrayed or scammed someone? (AI memory reads this.) */
    public function hasBetrayedOrScammed(string $actor) : bool{
        foreach($this->state["events"] as $e){
            if($e["actor"] === $actor && in_array($e["type"], ["betrayal", "scam"], true)){ return true; }
        }
        return false;
    }

    /** @return array<int, array<string, mixed>> events for one actor, newest first. */
    public function eventsFor(string $actor) : array{
        $out = [];
        foreach(array_reverse($this->state["events"]) as $e){
            if($e["actor"] === $actor){ $out[] = $e; }
        }
        return $out;
    }

    // ---- Gates (read by trade, escrow, AI trading, middleman) ----

    public static function aiWillTradeUnprotected(int $score) : bool{
        return $score >= self::ESCROW_ONLY_BELOW;
    }

    public static function aiWillTradeDirect(int $score) : bool{
        return $score >= self::DIRECT_TRADE_MIN;
    }

    public static function canActAsMiddleman(int $score) : bool{
        return $score >= self::TRUSTED_AT;
    }
}
