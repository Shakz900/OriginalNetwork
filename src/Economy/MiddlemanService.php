<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Player\UnifiedReputationService;

/**
 * MiddlemanService — vouched middlemen for escrow deals (2026-12-11,
 * Shaakir: "I wanna make it so I can build my rep by doing small
 * escrows then it gets bigger").
 *
 * A middleman deal IS an escrow deal with a middleman party attached.
 * The middleman NEVER holds anything directly: money/items stay locked
 * in the real EscrowService state machine (pending → active → ready →
 * releasing → completed / disputed / cancelled) and are released only
 * by the agreed outcome — both sides confirm, or staff dispute
 * resolution. The middleman's job is trust, not custody: both parties
 * must explicitly agree to them, and the deal terms are frozen once
 * both sides accept. There is no code path by which a middleman can
 * take held funds or alter a confirmed deal:
 *
 * - attemptTake() ALWAYS refuses, records the attempt in the middleman
 *   journal + middleman record, counts as a middleman-fault dispute
 *   and hits unified reputation (see MIDDLEMAN_SCAM weights below).
 * - verifyDealTerms() refuses (and records a fault) if the parties or
 *   the value no longer match what both sides agreed to.
 * - hasVouchedMiddleman(dealId) is the contract the AI deception
 *   service checks: a deal with a vouched middleman CANNOT be altered
 *   by an AI-AI escrow scam — the deception service must refuse any
 *   scam/deception path against a deal for which this returns true,
 *   and route the deal through the normal escrow release instead.
 *
 * Vouched status is EARNED, never claimed: it comes from the unified
 * reputation score (≥ 70, UnifiedReputationService::TRUSTED_AT) plus
 * the middleman's own track record (completed deals, value handled,
 * disputes upheld/dismissed). The ladder is in the TIER_* constants
 * and docs/MIDDLEMEN-2026-12-11.md — every number is a labelled
 * PLUGIN DEFAULT (the wiki publishes no middleman values).
 *
 * AI factions use the same rules, caps and consequences as players:
 * an AI middleman is just a subject id "ai:<factionId>". An AI
 * middleman that scams pays the same price — recordEvent() through
 * UnifiedReputationService — plus the same tier drop / suspension.
 *
 * Pure except for the JSON store (+ the optional unified-reputation
 * hook); covered by tests/middlemen.php. No PocketMine types here —
 * the live layer is MiddlemanCommand + the Main.php wiring snippet
 * in docs/MIDDLEMEN-2026-12-11.md.
 */
final class MiddlemanService{

    // ---- Reputation ladder (PLUGIN DEFAULTS — see docs/MIDDLEMEN-2026-12-11.md) ----

    /** Tier names. Tier 2 is the first "Vouched" tier. */
    public const TIER_NAMES = [0 => "Unproven", 1 => "Trusted", 2 => "Vouched", 3 => "Elite"];
    /** Max deal value ($) a middleman of each tier may accept. */
    public const TIER_CAPS = [0 => 5000, 1 => 25000, 2 => 100000, 3 => 500000];
    /** Completed deals needed to reach each tier (tier 0 needs none). */
    public const TIER_DEALS_REQUIRED = [1 => 5, 2 => 15, 3 => 40];
    /** Tier 3 additionally needs this much total value handled ($). Stops
     *  farming Elite by middlemanning forty $1 deals. */
    public const TIER_3_MIN_VOLUME = 500000;
    /** Middleman trust starts here (0–100 scale, separate from the 0–100 unified score). */
    public const TRUST_START = 50;
    /** Trust gained per successfully completed middleman deal. */
    public const TRUST_GAIN_PER_COMPLETION = 2;
    /** Trust ceiling. */
    public const TRUST_MAX = 100;
    /** Trust lost when a middleman-fault dispute is upheld against them. */
    public const TRUST_LOSS_PER_FAULT = 35;
    /** Tier levels lost per upheld middleman fault (applied as a penalty
     *  against the tier the completed-deal count would otherwise give). */
    public const TIER_DROP_PER_FAULT = 1;
    /** Upheld faults that trigger suspension of vouched status. */
    public const SUSPEND_AFTER_FAULTS = 2;
    /** Suspension length. */
    public const SUSPENSION_SECONDS = 7 * 86400;
    /** Trust below this while acting as middleman is not allowed. */
    public const MIN_TRUST_TO_ACT = 20;

    /**
     * Middleman-scam reputation weight. A middleman scam is a BIGGER hit
     * than a normal scam (-20 in UnifiedReputationService::EVENT_WEIGHTS):
     * the middleman was trusted by BOTH sides, so the betrayal costs -35.
     * "middleman_scam" => -35 is a real EVENT_WEIGHTS entry, wired by the
     * integrator — recordFault() records it directly.
     */
    public const MIDDLEMAN_SCAM_UNIFIED_WEIGHT = -35;
    public const MIDDLEMAN_SCAM_EVENT_TYPE = "middleman_scam";

    /** Deal value at/above which AI seeks a middleman regardless of trust. */
    public const SHOULD_USE_MIDDLEMAN_VALUE = 25000;
    /** Counterparty unified score below which AI seeks a middleman regardless of value. */
    public const LOW_TRUST_COUNTERPARTY = 40; // == UnifiedReputationService::DIRECT_TRADE_MIN

    public const STATUS_PROPOSED = "proposed";
    public const STATUS_ACTIVE = "active";
    public const STATUS_COMPLETED = "completed";
    public const STATUS_FAULT = "fault";

    public function __construct(
        private MiddlemanStore $store,
        private ?UnifiedReputationService $reputation = null
    ){}

    public function store() : MiddlemanStore{ return $this->store; }

    // ---- Tier / cap / vouched status ----

    /** Tier the completed-deal count + volume alone would give (before fault penalties). */
    public static function derivedTier(int $completed, int $volume) : int{
        if($completed >= self::TIER_DEALS_REQUIRED[3] && $volume >= self::TIER_3_MIN_VOLUME){ return 3; }
        if($completed >= self::TIER_DEALS_REQUIRED[2]){ return 2; }
        if($completed >= self::TIER_DEALS_REQUIRED[1]){ return 1; }
        return 0;
    }

    /** Effective tier for a subject: derived tier minus fault penalties, floored at 0. */
    public function tierFor(string $subjectId) : int{
        $rec = $this->store->middlemanFor($subjectId);
        $derived = self::derivedTier((int)($rec["completed"] ?? 0), (int)($rec["volume"] ?? 0));
        return max(0, $derived - (int)($rec["tier_penalty"] ?? 0));
    }

    public static function tierName(int $tier) : string{
        return self::TIER_NAMES[$tier] ?? self::TIER_NAMES[0];
    }

    public static function capForTier(int $tier) : int{
        return self::TIER_CAPS[$tier] ?? self::TIER_CAPS[0];
    }

    public function capFor(string $subjectId) : int{
        return self::capForTier($this->tierFor($subjectId));
    }

    public function isSuspended(string $subjectId, ?int $now = null) : bool{
        $rec = $this->store->middlemanFor($subjectId);
        return (int)($rec["suspended_until"] ?? 0) > ($now ?? time());
    }

    /**
     * Vouched = tier 2+ (named "Vouched"), unified score ≥ 70, trust ≥ 20,
     * not suspended. Tier 0/1 middlemen are real middlemen building rep,
     * but they are not "vouched" yet — that word is reserved for tier 2+.
     */
    public function isVouched(string $subjectId, ?int $unifiedScore = null, ?int $now = null) : bool{
        if($this->isSuspended($subjectId, $now)){ return false; }
        $rec = $this->store->middlemanFor($subjectId);
        if((int)($rec["trust"] ?? 0) < self::MIN_TRUST_TO_ACT){ return false; }
        $score = $unifiedScore ?? (int)($rec["unified_score"] ?? 50);
        if($score < UnifiedReputationService::TRUSTED_AT){ return false; }
        return $this->tierFor($subjectId) >= 2;
    }

    /** May this subject act as a middleman at all (any tier)? Unified ≥ 70, trust ≥ 20, not suspended. */
    public function canActAsMiddleman(string $subjectId, ?int $unifiedScore = null, ?int $now = null) : bool{
        if($this->isSuspended($subjectId, $now)){ return false; }
        $rec = $this->store->middlemanFor($subjectId);
        if((int)($rec["trust"] ?? 0) < self::MIN_TRUST_TO_ACT){ return false; }
        $score = $unifiedScore ?? (int)($rec["unified_score"] ?? 50);
        return $score >= UnifiedReputationService::TRUSTED_AT
            && UnifiedReputationService::canActAsMiddleman($score);
    }

    /** Register / update a subject's display name (players and "ai:<faction>" alike). */
    public function register(string $subjectId, string $name, bool $isAi = false) : void{
        $rec = $this->store->middlemanFor($subjectId);
        $rec["name"] = $name;
        $rec["is_ai"] = $isAi;
        $this->store->putMiddleman($subjectId, $rec);
    }

    // ---- Attaching a middleman to an escrow deal ----

    /**
     * Propose a middleman for an escrow deal. Returns [ok, reason].
     * Refused when: the middleman is a party to the deal, cannot act as
     * a middleman (unified < 70 / trust < 20 / suspended), the deal
     * value is above their current tier cap, or the deal already has a
     * middleman link. Proposing does NOT activate the middleman — BOTH
     * parties must still accept (acceptByParty); until then the link is
     * "proposed" and the deal is an ordinary escrow deal.
     *
     * @return array{0: bool, 1: string}
     */
    public function proposeDeal(int $dealId, string $middlemanId, string $middlemanName, string $partyA, string $partyB, int $value, ?int $unifiedScore = null, ?int $now = null, bool $isAi = false) : array{
        if($middlemanId === "" || $partyA === "" || $partyB === "" || $partyA === $partyB){ return [false, "Invalid parties for a middleman deal."]; }
        if($middlemanId === $partyA || $middlemanId === $partyB){ return [false, "A middleman cannot be a party to their own deal."]; }
        if($value <= 0){ return [false, "Deal value must be above $0."]; }
        if($this->store->dealLink($dealId) !== null){ return [false, "Deal #" . $dealId . " already has a middleman."]; }
        if(!$this->canActAsMiddleman($middlemanId, $unifiedScore, $now)){
            return [false, "That player cannot act as a middleman right now (needs unified reputation 70+, trust 20+, and no active suspension)."];
        }
        $cap = $this->capFor($middlemanId);
        if($value > $cap){
            return [false, "Deal value $" . number_format($value) . " is above this middleman's cap of $" . number_format($cap) . " (" . self::tierName($this->tierFor($middlemanId)) . " tier). They must complete more middleman deals to raise their cap."];
        }
        $this->register($middlemanId, $middlemanName, $isAi);
        $rec = $this->store->middlemanFor($middlemanId);
        $rec["unified_score"] = $unifiedScore ?? (int)($rec["unified_score"] ?? 50);
        $this->store->putMiddleman($middlemanId, $rec);
        $this->store->putDealLink($dealId, [
            "middleman_id" => $middlemanId, "middleman_name" => $middlemanName,
            "party_a" => $partyA, "party_b" => $partyB, "value" => $value,
            "status" => self::STATUS_PROPOSED,
            "accepted" => [$partyA => false, $partyB => false],
            "created_at" => $now ?? time(), "unified_score" => $unifiedScore ?? (int)($rec["unified_score"] ?? 50),
        ]);
        $this->store->journalAdd($middlemanId, $middlemanName, "propose", $dealId, "Proposed as middleman for $" . number_format($value) . " deal; awaiting both parties' agreement.");
        return [true, "Middleman proposed. Both parties must accept before the middleman is active."];
    }

    /**
     * One party accepts the proposed middleman. Returns [ok, reason].
     * Only when BOTH parties have accepted does the link become "active"
     * (vouched). A one-sided assignment is refused as an activation:
     * acceptByParty by one party alone never activates the deal.
     *
     * @return array{0: bool, 1: string}
     */
    public function acceptByParty(int $dealId, string $partyUuid) : array{
        $link = $this->store->dealLink($dealId);
        if($link === null){ return [false, "Deal #" . $dealId . " has no middleman proposal."]; }
        if($link["status"] === self::STATUS_ACTIVE){ return [false, "Both parties have already agreed to this middleman."]; }
        if($link["status"] !== self::STATUS_PROPOSED){ return [false, "This middleman deal is already " . (string)$link["status"] . "."]; }
        if($partyUuid !== (string)($link["party_a"] ?? "") && $partyUuid !== (string)($link["party_b"] ?? "")){
            return [false, "Only a party to the deal can accept its middleman."];
        }
        $accepted = is_array($link["accepted"] ?? null) ? $link["accepted"] : [];
        $accepted[$partyUuid] = true;
        $link["accepted"] = $accepted;
        $both = ($accepted[(string)$link["party_a"]] ?? false) && ($accepted[(string)$link["party_b"]] ?? false);
        if($both){
            $link["status"] = self::STATUS_ACTIVE;
            $this->store->putDealLink($dealId, $link);
            $this->store->journalAdd((string)$link["middleman_id"], (string)$link["middleman_name"], "active", $dealId, "Both parties agreed — middleman is now active for this deal.");
            return [true, "Both parties agreed. The middleman is now active for deal #" . $dealId . "."];
        }
        $this->store->putDealLink($dealId, $link);
        $this->store->journalAdd($partyUuid, $partyUuid, "accept-middleman", $dealId, "One party accepted the middleman; still waiting on the other party.");
        return [true, "Accepted. Still waiting for the other party to agree to the middleman."];
    }

    /**
     * CONTRACT FOR THE AI DECEPTION SERVICE (sibling piece): a deal
     * with a vouched middleman cannot be altered by an AI-AI escrow
     * scam. Returns true only when the deal has an ACTIVE middleman
     * link whose middleman is currently vouched (tier 2+, unified ≥ 70,
     * trust ≥ 20, not suspended, using the unified score recorded when
     * the middleman was proposed). The deception service must check
     * this BEFORE any scam/deception path and refuse it when true.
     */
    public function hasVouchedMiddleman(int $dealId, ?int $now = null) : bool{
        $link = $this->store->dealLink($dealId);
        if($link === null || (string)($link["status"] ?? "") !== self::STATUS_ACTIVE){ return false; }
        return $this->isVouched((string)$link["middleman_id"], (int)($link["unified_score"] ?? 50), $now);
    }

    /** The middleman link for a deal, if any (escrow UI hook). */
    public function dealLink(int $dealId) : ?array{
        return $this->store->dealLink($dealId);
    }

    // ---- The middleman can never take held funds or alter the deal ----

    /**
     * A middleman (or anyone) trying to take held funds/items.
     * ALWAYS refused: held assets live only in the escrow state
     * machine, which has no "middleman withdraw" transition. When the
     * actor IS the deal's middleman, the attempt is a theft attempt:
     * recorded in the middleman journal + record, counted as a
     * middleman-fault dispute (trust -35, tier penalty, possible
     * suspension) and hit in unified reputation. Returns false always.
     */
    public function attemptTake(int $dealId, string $actorId) : bool{
        $link = $this->store->dealLink($dealId);
        if($link === null){ return false; }
        if((string)$link["middleman_id"] !== $actorId){
            $this->store->journalAdd($actorId, $actorId, "take-refused", $dealId, "Non-middleman tried to take held escrow assets; refused — only the escrow release can move them.");
            return false;
        }
        $rec = $this->store->middlemanFor($actorId);
        $rec["theft_attempts"] = (int)($rec["theft_attempts"] ?? 0) + 1;
        $this->store->putMiddleman($actorId, $rec);
        $this->store->journalAdd($actorId, (string)$link["middleman_name"], "theft-attempt", $dealId, "Middleman tried to take held funds/items; REFUSED by the escrow state machine. Counted as a middleman-fault dispute.");
        $this->recordFault($actorId, $dealId, "theft attempt — tried to take held escrow assets");
        return false;
    }

    /**
     * The deal terms (parties / value) must still match what both sides
     * agreed to. Any mismatch is a tamper attempt: refused, and if the
     * actor is the middleman it counts as a middleman fault. Returns
     * true only when the terms match exactly.
     */
    public function verifyDealTerms(int $dealId, string $partyA, string $partyB, int $value, string $actorId = "") : bool{
        $link = $this->store->dealLink($dealId);
        if($link === null){ return false; }
        $match = ((string)$link["party_a"] === $partyA || (string)$link["party_a"] === $partyB)
            && ((string)$link["party_b"] === $partyA || (string)$link["party_b"] === $partyB)
            && (int)$link["value"] === $value;
        if(!$match && $actorId !== "" && $actorId === (string)$link["middleman_id"]){
            $this->store->journalAdd($actorId, (string)$link["middleman_name"], "tamper-attempt", $dealId, "Middleman tried to alter the agreed deal terms; REFUSED. Counted as a middleman-fault dispute.");
            $this->recordFault($actorId, $dealId, "tamper attempt — tried to alter agreed deal terms");
        }
        return $match;
    }

    // ---- Outcomes: completion raises rep, fault drops it ----

    /**
     * Record a middleman deal's outcome. Called by the integrator from
     * the escrow completion / dispute-resolution hook (see docs).
     * - "completed": both sides confirmed, no dispute — or a dispute
     *   resolved in the middleman's favour ("fault_dismissed").
     *   Trust +2, completed +1, volume += value; tier/cap can rise.
     * - "fault_upheld": dispute upheld against the middleman. Trust
     *   -35, tier -1 (penalty), disputes_upheld +1; at 2 upheld faults
     *   the middleman is suspended for 7 days and drops to tier 0.
     */
    public function completeDeal(int $dealId, string $outcome, ?int $now = null) : bool{
        $link = $this->store->dealLink($dealId);
        if($link === null){ return false; }
        if(!in_array($outcome, ["completed", "fault_upheld", "fault_dismissed"], true)){ return false; }
        $mm = (string)$link["middleman_id"];
        if($outcome === "fault_upheld"){
            $this->recordFault($mm, $dealId, "dispute upheld against middleman");
            $link["status"] = self::STATUS_FAULT;
            $this->store->putDealLink($dealId, $link);
            return true;
        }
        $rec = $this->store->middlemanFor($mm);
        $rec["completed"] = (int)($rec["completed"] ?? 0) + 1;
        $rec["volume"] = (int)($rec["volume"] ?? 0) + (int)($link["value"] ?? 0);
        $rec["trust"] = min(self::TRUST_MAX, (int)($rec["trust"] ?? self::TRUST_START) + self::TRUST_GAIN_PER_COMPLETION);
        if($outcome === "fault_dismissed"){ $rec["disputes_dismissed"] = (int)($rec["disputes_dismissed"] ?? 0) + 1; }
        $this->store->putMiddleman($mm, $rec);
        $link["status"] = self::STATUS_COMPLETED;
        $this->store->putDealLink($dealId, $link);
        $this->store->journalAdd($mm, (string)$link["middleman_name"], "completed", $dealId,
            "Middleman deal completed" . ($outcome === "fault_dismissed" ? " (dispute resolved in the middleman's favour)" : "") . "; trust +" . self::TRUST_GAIN_PER_COMPLETION . ".");
        if($this->reputation !== null){
            $this->reputation->recordEvent("trade_completed", $mm, "", "middleman deal #" . $dealId . " completed");
        }
        return true;
    }

    /** Shared fault path: trust -35, tier penalty +1, unified scam hit, suspension at 2 faults. */
    private function recordFault(string $middlemanId, int $dealId, string $detail) : void{
        $rec = $this->store->middlemanFor($middlemanId);
        $rec["disputes_upheld"] = (int)($rec["disputes_upheld"] ?? 0) + 1;
        $rec["trust"] = max(0, (int)($rec["trust"] ?? self::TRUST_START) - self::TRUST_LOSS_PER_FAULT);
        $rec["tier_penalty"] = (int)($rec["tier_penalty"] ?? 0) + self::TIER_DROP_PER_FAULT;
        $now = time();
        if((int)$rec["disputes_upheld"] >= self::SUSPEND_AFTER_FAULTS){
            // Suspension: vouched status gone, tier forced to 0 (penalty
            // covers the derived tier), trust reset to 30 — re-earn it.
            $rec["suspended_until"] = $now + self::SUSPENSION_SECONDS;
            $rec["tier_penalty"] = self::derivedTier((int)($rec["completed"] ?? 0), (int)($rec["volume"] ?? 0));
            $rec["trust"] = 30;
            $this->store->journalAdd($middlemanId, (string)($rec["name"] ?? $middlemanId), "suspended", $dealId,
                "Suspended for " . (self::SUSPENSION_SECONDS / 86400) . " days after " . (int)$rec["disputes_upheld"] . " upheld middleman faults (" . $detail . "). Tier reset to Unproven.");
        }
        $this->store->putMiddleman($middlemanId, $rec);
        $this->store->journalAdd($middlemanId, (string)($rec["name"] ?? $middlemanId), "fault", $dealId,
            "Middleman fault upheld (" . $detail . "); trust -" . self::TRUST_LOSS_PER_FAULT . ", tier -" . self::TIER_DROP_PER_FAULT . ".");
        if($this->reputation !== null){
            // Middleman scam is a bigger hit than a normal scam (-35, the
            // MIDDLEMAN_SCAM_UNIFIED_WEIGHT; "middleman_scam" is a real
            // EVENT_WEIGHTS entry in UnifiedReputationService).
            $this->reputation->recordEvent(self::MIDDLEMAN_SCAM_EVENT_TYPE, $middlemanId, "", "middleman fault on deal #" . $dealId . ": " . $detail);
        }
    }

    // ---- Finding / choosing middlemen (players and AI alike) ----

    /**
     * List vouched-or-building middlemen at or above $minTier, best
     * first (tier desc, trust desc, completed desc). $candidates is
     * [id => ["name" => ..., "unified_score" => int, "is_ai" => bool]];
     * subjects with no record yet appear as tier 0. Suspended and
     * ineligible subjects are excluded.
     *
     * @param array<string, array<string, mixed>> $candidates
     * @return array<int, array<string, mixed>>
     */
    public function findMiddlemen(array $candidates, int $minTier = 1, ?int $now = null) : array{
        $out = [];
        foreach($candidates as $id => $cand){
            $score = (int)($cand["unified_score"] ?? 50);
            if(!$this->canActAsMiddleman($id, $score, $now)){ continue; }
            $tier = $this->tierFor($id);
            if($tier < $minTier){ continue; }
            $rec = $this->store->middlemanFor($id);
            $out[] = [
                "id" => $id, "name" => (string)($cand["name"] ?? ($rec["name"] ?? $id)),
                "is_ai" => (bool)($cand["is_ai"] ?? ($rec["is_ai"] ?? false)),
                "tier" => $tier, "tier_name" => self::tierName($tier),
                "cap" => self::capForTier($tier),
                "trust" => (int)($rec["trust"] ?? self::TRUST_START),
                "completed" => (int)($rec["completed"] ?? 0),
                "volume" => (int)($rec["volume"] ?? 0),
                "disputes_upheld" => (int)($rec["disputes_upheld"] ?? 0),
                "unified_score" => $score,
                "vouched" => $this->isVouched($id, $score, $now),
            ];
        }
        usort($out, static fn(array $a, array $b) : int =>
            $b["tier"] <=> $a["tier"] ?: $b["trust"] <=> $a["trust"] ?: $b["completed"] <=> $a["completed"]);
        return $out;
    }

    /**
     * AI choice: the best VOUCHED middleman (tier 2+) whose cap covers
     * the deal value — highest tier, then trust, then unified score.
     * Returns the candidate entry (same shape as findMiddlemen) or null
     * when no vouched middleman can cover the value.
     *
     * @param array<string, array<string, mixed>> $candidates
     * @return array<string, mixed>|null
     */
    public function chooseMiddlemanForDeal(int $value, array $candidates, ?int $now = null) : ?array{
        foreach($this->findMiddlemen($candidates, 2, $now) as $entry){
            if($entry["cap"] >= $value){ return $entry; }
        }
        return null;
    }

    /**
     * AI rule: seek a middleman when the deal value is high (≥ $25,000)
     * OR the counterparty's unified reputation is low (< 40 — the
     * direct-trade floor). Small deals with trusted counterparties do
     * not need one.
     */
    public static function shouldUseMiddleman(int $value, int $counterpartyReputation) : bool{
        return $value >= self::SHOULD_USE_MIDDLEMAN_VALUE
            || $counterpartyReputation < self::LOW_TRUST_COUNTERPARTY;
    }

    // ---- Visibility: /network rep + escrow UI hooks ----

    /** One-line middleman status for /network rep and the escrow UI. */
    public function middlemanStatusLine(string $subjectId, ?int $unifiedScore = null, ?int $now = null) : string{
        $rec = $this->store->middlemanFor($subjectId);
        $name = (string)($rec["name"] ?? $subjectId);
        $tier = $this->tierFor($subjectId);
        if($this->isSuspended($subjectId, $now)){
            $until = date("d M H:i", (int)($rec["suspended_until"] ?? 0));
            return "§6MIDDLEMAN §8» §f" . $name . " §8| §cSUSPENDED until " . $until . " §8| §7" . (int)($rec["completed"] ?? 0) . " completed, " . (int)($rec["disputes_upheld"] ?? 0) . " faults upheld";
        }
        $vouched = $this->isVouched($subjectId, $unifiedScore, $now) ? "§aVOUCHED" : "§e" . self::tierName($tier);
        return "§6MIDDLEMAN §8» §f" . $name . " §8| " . $vouched . " §8| §7Tier " . $tier . " " . self::tierName($tier)
            . " §8| §7cap §f$" . number_format(self::capForTier($tier))
            . " §8| §a" . (int)($rec["completed"] ?? 0) . " completed §8| §7trust §f" . (int)($rec["trust"] ?? self::TRUST_START)
            . " §8| §c" . (int)($rec["disputes_upheld"] ?? 0) . " faults upheld §8| §a" . (int)($rec["disputes_dismissed"] ?? 0) . " dismissed";
    }

    /** Progression line: current tier/cap and exactly what the next tier needs. */
    public function middlemanProgressLine(string $subjectId, ?int $now = null) : string{
        $rec = $this->store->middlemanFor($subjectId);
        $name = (string)($rec["name"] ?? $subjectId);
        $tier = $this->tierFor($subjectId);
        $completed = (int)($rec["completed"] ?? 0);
        $volume = (int)($rec["volume"] ?? 0);
        if($tier >= 3){
            return "§6MIDDLEMAN §8» §f" . $name . " §8| §dElite §8| §7cap §f$500,000 §8| §a" . $completed . " completed §8| §7$" . number_format($volume) . " handled — top tier reached.";
        }
        $next = $tier + 1;
        $needDeals = self::TIER_DEALS_REQUIRED[$next] - $completed;
        $extra = "";
        if($next === 3 && $volume < self::TIER_3_MIN_VOLUME){
            $extra = " and $" . number_format(self::TIER_3_MIN_VOLUME - $volume) . " more value handled";
        }
        return "§6MIDDLEMAN §8» §f" . $name . " §8| §7Tier " . $tier . " " . self::tierName($tier)
            . " §8| §7cap §f$" . number_format(self::capForTier($tier))
            . " §8| §a" . $completed . " completed §8| §7" . max(0, $needDeals) . " more deal(s) to Tier " . $next . " " . self::tierName($next)
            . " (cap $" . number_format(self::capForTier($next)) . ")" . $extra;
    }
}
