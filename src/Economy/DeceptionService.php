<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Bots\BotMemory;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiProductionService;
use Network\Core\Player\UnifiedReputationService;
use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * DeceptionService — deliberate AI deception rules, detection, consequences
 * and AI-vs-AI escrow scams.
 *
 * PLUGIN DESIGN DECISION (2026-12-11, Shaakir 18:18–18:19 GMT): the
 * CosmicPE wiki publishes NO deception mechanic. Nothing in this file is
 * wiki canon; every rule, chance and number below is an OriginalNetwork
 * design decision, recorded in docs/AI-DECEPTION-RULES-2026-12-11.md.
 *
 * THE SPLIT (the one rule that matters most):
 * - Against a PLAYER, AI may deceive ONLY in UNPROTECTED direct trades /
 *   negotiations. Escrow with a player is ALWAYS safe: the escrow state
 *   machine holds the exact deposited item/money and a deal cannot be
 *   deceptively altered after confirmation (see
 *   attemptPlayerEscrowDeception() — it always refuses, and the test
 *   proves the deal record is untouched).
 * - Against ANOTHER AI FACTION, AI CAN scam inside escrow (Shaakir
 *   18:19 GMT). That path goes through the REAL escrow state machine
 *   (pending → active → ready → releasing → completed / disputed /
 *   cancelled) — it never bypasses validation and never invents a second
 *   escrow. The scam is a deceptive offer/confirmation the victim AI
 *   accepted; on release the victim receives the lesser item / worse
 *   terms, with a real money/item effect on faction funds, a journal
 *   entry, a reputation drop and a grudge.
 *
 * Hard bounds (apply at every severity, even with deception enabled):
 * - No deception against a player in their first hour / first 3 trades.
 * - No deception that takes a player's ONLY god set / irreplaceable item.
 * - MAX_VALUE_PER_DECEPTION caps what one deception can cost the victim.
 * - AI NEVER bypasses transaction security, duplicates items/money,
 *   steals via exploits, or uses admin powers. Every deception is a real
 *   in-game action whose promised-vs-actual difference is inspectable
 *   BEFORE the victim confirms — there is no hidden theft.
 *
 * Pure except for the JSON state store and the injected collaborators
 * (unified reputation, AI production player-memory, escrow store, and
 * the live-layer callbacks for faction ledgers / grudges / diplomacy /
 * middleman checks, which the integrator wires in Main — see the docs).
 * Covered by tests/deception.php.
 */
final class DeceptionService{
    // ---- Design numbers (see docs/AI-DECEPTION-RULES-2026-12-11.md for WHY) ----
    /** Most a victim can lose to ONE deception, in $ (or item value). */
    public const MAX_VALUE_PER_DECEPTION = 250000;
    /** Max deceptions one AI faction may attempt per 24h. */
    public const MAX_DECEPTIONS_PER_DAY = 3;
    /** Max deceptions one AI faction may attempt per hour. */
    public const MAX_DECEPTIONS_PER_HOUR = 1;
    /** Cooldown after ANY deception (attempted or successful), in seconds. */
    public const COOLDOWN_AFTER_DECEPTION_SECONDS = 3600;
    /** Bar from direct trades after being CAUGHT scamming, in seconds. */
    public const BAR_AFTER_CAUGHT_SECONDS = 86400;
    /** Bar after a DETECTED attempt that never completed, in seconds. */
    public const BAR_AFTER_DETECTED_ATTEMPT_SECONDS = 43200;
    /** New players are protected for their first hour AND first 3 trades. */
    public const NEW_PLAYER_PROTECTION_SECONDS = 3600;
    public const NEW_PLAYER_PROTECTION_TRADES = 3;
    /** Grudge added to the victim AI faction when it is scammed (undetected). */
    public const GRUDGE_ON_SCAMMED = 40;
    /** Grudge added when a scam attempt is detected before release. */
    public const GRUDGE_ON_DETECTED_ATTEMPT = 25;

    /**
     * Per-archetype BASE chance an AI even considers deceiving, before
     * gain / detection / reputation modifiers (decideDeception()).
     * Opportunistic/trader factions live by the deal; defensive factions
     * almost never risk their standing; aggressive factions prefer a
     * straight fight to a con. "Honourable" is not an archetype in
     * AiFactionPersonality — it maps to defensive here.
     */
    public const BASE_CHANCE = [
        "opportunistic" => 0.35,
        "trader" => 0.30,
        "raider" => 0.18,
        "aggressive" => 0.08,
        "defensive" => 0.05,
        "honourable" => 0.05,
    ];

    /** Contexts where deception is NEVER allowed (protected settlement). */
    public const PROTECTED_CONTEXTS = ["escrow", "ah", "auction_house", "jackpot", "atomic", "middleman"];
    /** Contexts where deception MAY be attempted (unprotected only). */
    public const UNPROTECTED_CONTEXTS = ["unprotected_trade", "direct_trade", "negotiation", "money_pay"];

    /** Deception kinds, with the severity each needs. */
    public const KINDS = [
        "lowball_bait" => DeceptionConfig::SEVERITY_LOW,      // quote low, demand more at the last step
        "false_scarcity" => DeceptionConfig::SEVERITY_LOW,    // "last one" when stock exists
        "item_swap" => DeceptionConfig::SEVERITY_MEDIUM,      // promised item vs actual item differs
        "fake_promise" => DeceptionConfig::SEVERITY_MEDIUM,   // promised terms vs actual terms differ
        "honour_then_betray" => DeceptionConfig::SEVERITY_HIGH, // break a truce/deal for a gain
    ];

    /** @var array{version: int, deceptions: array<string, array<int, int>>, bars: array<string, int>, scams: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "deceptions" => [], "bars" => [], "scams" => []];
    private string $path;

    /**
     * @param callable|null $factionDebit   (string $factionId, int $amount): bool — debit real faction funds.
     * @param callable|null $factionCredit  (string $factionId, int $amount): bool — credit real faction funds.
     * @param callable|null $addGrudge      (string $victimFactionId, string $scammerFactionId, int $amount): void
     * @param callable|null $diplomacyDamage (string $victimFactionId, string $scammerFactionId): void — live-layer diplomacy hook (integrator wires; see docs).
     * @param callable|null $middlemanCheck (array $dealData): bool — true when the deal has a VOUCHED middleman (sibling middleman system wires this; default: read $dealData["vouched_middleman"]).
     */
    public function __construct(
        string $path,
        private DeceptionConfig $config = new DeceptionConfig(),
        private ?UnifiedReputationService $reputation = null,
        private ?AiProductionService $aiProduction = null,
        private ?EscrowStore $escrowStore = null,
        private $factionDebit = null,
        private $factionCredit = null,
        private $addGrudge = null,
        private $diplomacyDamage = null,
        private $middlemanCheck = null,
    ){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["deceptions"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "deceptions" => [], "bars" => [], "scams" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist deception state."); }
    }

    public function config() : DeceptionConfig{ return $this->config; }

    // ---- 1. WHEN AI may deceive -------------------------------------------

    public static function baseChance(string $archetype) : float{
        return self::BASE_CHANCE[strtolower($archetype)] ?? 0.05;
    }

    /** Archetype for a faction id, via the deterministic personality. */
    public static function archetypeFor(string $factionId) : string{
        return AiFactionPersonality::archetype($factionId);
    }

    public static function isProtectedContext(string $context) : bool{
        return in_array(strtolower($context), self::PROTECTED_CONTEXTS, true);
    }

    public static function isUnprotectedContext(string $context) : bool{
        return in_array(strtolower($context), self::UNPROTECTED_CONTEXTS, true);
    }

    /** A player is protected in their first hour on the server or until their first 3 trades complete. */
    public function isProtectedPlayer(int $firstSeenAt, int $now, int $completedTrades = 0) : bool{
        if($completedTrades < self::NEW_PLAYER_PROTECTION_TRADES){ return true; }
        return ($now - $firstSeenAt) < $this->config->newPlayerProtectionSeconds;
    }

    /** Static form (no config needed): first hour OR fewer than 3 trades. */
    public static function isProtectedPlayerStatic(int $firstSeenAt, int $now, int $completedTrades = 0) : bool{
        if($completedTrades < self::NEW_PLAYER_PROTECTION_TRADES){ return true; }
        return ($now - $firstSeenAt) < self::NEW_PLAYER_PROTECTION_SECONDS;
    }

    /** The per-deception value cap: true when the value at stake is within it. */
    public function withinValueCap(int $value) : bool{
        return $value >= 0 && $value <= $this->config->maxValuePerDeception;
    }

    /** An item that is the victim's only god set or otherwise irreplaceable may never be the target. */
    public static function mayTargetItem(bool $isOnlyGodSet, bool $isIrreplaceable) : bool{
        return !$isOnlyGodSet && !$isIrreplaceable;
    }

    /** Deceptions this AI attempted in the last 24h / last hour (budget). */
    public function deceptionsInLastDay(string $aiId, int $now) : int{
        $n = 0;
        foreach($this->state["deceptions"][$aiId] ?? [] as $t){ if($now - (int)$t < 86400){ ++$n; } }
        return $n;
    }

    public function deceptionsInLastHour(string $aiId, int $now) : int{
        $n = 0;
        foreach($this->state["deceptions"][$aiId] ?? [] as $t){ if($now - (int)$t < 3600){ ++$n; } }
        return $n;
    }

    public function budgetRemaining(string $aiId, int $now) : int{
        return max(0, self::MAX_DECEPTIONS_PER_DAY - $this->deceptionsInLastDay($aiId, $now));
    }

    /** Seconds until this AI may deceive again (0 = no cooldown). */
    public function cooldownRemaining(string $aiId, int $now) : int{
        $stamps = $this->state["deceptions"][$aiId] ?? [];
        if($stamps === []){ return 0; }
        $last = max($stamps);
        return max(0, $last + self::COOLDOWN_AFTER_DECEPTION_SECONDS - $now);
    }

    /** True when this AI is barred from direct (unprotected) trades right now. */
    public function isBarredFromDirectTrades(string $aiId, int $now) : bool{
        return ($this->state["bars"][$aiId] ?? 0) > $now;
    }

    public function barUntil(string $aiId) : int{
        return (int)($this->state["bars"][$aiId] ?? 0);
    }

    /**
     * The central gate. $ctx keys: aiId, archetype, context, kind,
     * gain (int $), value (int $ at stake), detectionLikelihood (0–1),
     * isProtectedPlayer (bool), isOnlyGodSet (bool), isIrreplaceable (bool),
     * now (int). $roll is 0–1 (caller supplies randomness so tests are deterministic).
     * Returns ["allowed", "willDeceive", "chance", "reason"].
     */
    public function decideDeception(array $ctx, float $roll) : array{
        $aiId = (string)($ctx["aiId"] ?? "");
        $now = (int)($ctx["now"] ?? time());
        $kind = (string)($ctx["kind"] ?? "fake_promise");
        $context = (string)($ctx["context"] ?? "unprotected_trade");
        $denied = static fn(string $reason) : array => ["allowed" => false, "willDeceive" => false, "chance" => 0.0, "reason" => $reason];
        if(!$this->config->enabled){ return $denied("deception_disabled"); }
        if(self::isProtectedContext($context)){ return $denied("protected_context:" . $context); }
        if(!self::isUnprotectedContext($context)){ return $denied("unknown_context:" . $context); }
        if(!empty($ctx["isProtectedPlayer"])){ return $denied("protected_player"); }
        if(!empty($ctx["isOnlyGodSet"]) || !empty($ctx["isIrreplaceable"])){ return $denied("irreplaceable_item"); }
        $value = (int)($ctx["value"] ?? 0);
        if(!$this->withinValueCap($value)){ return $denied("value_over_cap"); }
        $severity = self::KINDS[$kind] ?? DeceptionConfig::SEVERITY_MEDIUM;
        if(!$this->config->allowsSeverity($severity)){ return $denied("severity_over_max:" . $severity); }
        if($aiId !== "" && $this->isBarredFromDirectTrades($aiId, $now)){ return $denied("barred_from_direct_trades"); }
        if($aiId !== "" && $this->cooldownRemaining($aiId, $now) > 0){ return $denied("cooldown"); }
        if($aiId !== "" && $this->budgetRemaining($aiId, $now) <= 0){ return $denied("daily_budget_exhausted"); }
        // Weigh it like a human would: base inclination × gain × (1 − detection).
        $archetype = (string)($ctx["archetype"] ?? "opportunistic");
        $gain = max(0, (int)($ctx["gain"] ?? 0));
        $detection = max(0.0, min(1.0, (float)($ctx["detectionLikelihood"] ?? 0.25)));
        $chance = self::baseChance($archetype)
            * (1.0 + min(1.0, $gain / 50000.0) * 0.5)
            * (1.0 - $detection * 0.5);
        $chance = max(0.0, min(0.60, $chance));
        return [
            "allowed" => true,
            "willDeceive" => $roll < $chance,
            "chance" => round($chance, 4),
            "reason" => $roll < $chance ? "deceive" : "declined_by_roll",
        ];
    }

    // ---- 2. HOW AI deceives -----------------------------------------------

    /**
     * Build a concrete deceptive offer: what was PROMISED vs what is
     * ACTUALLY offered. The trade/negotiation layer presents BOTH — the
     * player inspects the actual item/NBT before accepting, so the
     * deception is in the promise, never a hidden theft.
     * $promised/$actual: ["item" => name, "count" => n, "value" => $].
     * Returns the offer record (also usable as /report evidence).
     */
    public function makeDeceptiveOffer(string $aiId, string $kind, array $promised, array $actual, int $promisedPrice, int $actualPrice, ?int $now = null) : array{
        $now ??= time();
        $gain = max(0, ((int)($promised["value"] ?? 0) - (int)($actual["value"] ?? 0)) + ($actualPrice - $promisedPrice));
        return [
            "aiId" => $aiId, "kind" => $kind,
            "severity" => self::KINDS[$kind] ?? DeceptionConfig::SEVERITY_MEDIUM,
            "promised" => $promised, "actual" => $actual,
            "promisedPrice" => $promisedPrice, "actualPrice" => $actualPrice,
            "gain" => $gain, "at" => $now,
            "tell" => self::tellFor($kind),
        ];
    }

    /** An inconsistency / "tell" the player can spot in chat or the offer. */
    public static function tellFor(string $kind) : string{
        return match($kind){
            "lowball_bait" => "The price changed between the first quote and the final offer.",
            "false_scarcity" => "They claim it is the last one, but the same item was listed moments ago.",
            "item_swap" => "The item name looks right, but the enchantments / lore do not match what was promised.",
            "fake_promise" => "The terms they repeat do not match the terms written in the offer.",
            "honour_then_betray" => "Their recent deals show a broken agreement — this truce may not hold.",
            default => "Something about this offer does not add up.",
        };
    }

    /**
     * Record that a deception was ATTEMPTED (budget + cooldown). Call
     * this whenever decideDeception() returns willDeceive, whether or not
     * the victim spots it — the budget is spent on the attempt.
     */
    public function recordAttempt(string $aiId, string $kind, string $victimId, int $value, ?int $now = null) : void{
        $now ??= time();
        $this->state["deceptions"][$aiId][] = $now;
        // Prune stamps older than a day so the list stays bounded.
        $this->state["deceptions"][$aiId] = array_values(array_filter(
            $this->state["deceptions"][$aiId], static fn($t) => $now - (int)$t < 86400
        ));
        $this->state["scams"][] = [
            "aiId" => $aiId, "kind" => $kind, "victim" => $victimId,
            "value" => $value, "at" => $now, "outcome" => "attempted",
        ];
        if(count($this->state["scams"]) > 500){ $this->state["scams"] = array_slice($this->state["scams"], -500); }
        $this->save();
    }

    // ---- Player-escrow immunity -------------------------------------------

    /**
     * A player escrow deal can NEVER be deceptively altered after
     * confirmation. This always refuses and never touches the deal —
     * the test proves the deal record is byte-identical afterwards.
     * The live layer must route player escrow through EscrowService only;
     * this is the guard the trade layer calls before any AI offer.
     */
    public function attemptPlayerEscrowDeception(array $dealData, string $aiId) : array{
        return [
            "outcome" => "refused_player_escrow_immune",
            "dealId" => (int)($dealData["id"] ?? 0),
            "aiId" => $aiId,
            "reason" => "Escrow with a player is always safe: deposited items/money are held by the escrow state machine and cannot be altered after confirmation.",
            "dealChanged" => false,
        ];
    }

    // ---- 3. AI-vs-AI escrow scams ------------------------------------------

    /** True when a party id is a player (UUID) rather than an AI faction id. */
    public static function looksLikePlayerId(string $id) : bool{
        return $id !== "" && (str_starts_with($id, "player:") || substr_count($id, "-") >= 4);
    }

    /** True when the escrow deal has a VOUCHED middleman — then NO AI-AI escrow scam may alter it. */
    public function hasVouchedMiddleman(array $dealData) : bool{
        if($this->middlemanCheck !== null){
            return (bool)($this->middlemanCheck)($dealData);
        }
        // Default hook point (integrator wires the sibling middleman
        // system here): the deal record carries "vouched_middleman": true.
        return !empty($dealData["vouched_middleman"]) || !empty($dealData["middleman_vouched"]);
    }

    /**
     * Chance the victim AI detects the scam before release, 0.05–0.85.
     * Careful archetypes, a scammer with a bad reputation, and a scammer
     * the victim has caught before all raise it.
     */
    public static function detectionChance(string $victimArchetype, int $scammerRepScore, int $pastScamsByScammer) : float{
        $base = match(strtolower($victimArchetype)){
            "defensive", "trader" => 0.40,
            "opportunistic" => 0.35,
            "aggressive" => 0.30,
            "raider" => 0.25,
            default => 0.30,
        };
        if($scammerRepScore < 40){ $base += 0.10; }
        $base += min(0.30, max(0, $pastScamsByScammer) * 0.15);
        return max(0.05, min(0.85, $base));
    }

    /** How many scams this AI has pulled (from this service's log). */
    public function pastScamCount(string $aiId) : int{
        $n = 0;
        foreach($this->state["scams"] as $s){
            if(($s["aiId"] ?? "") === $aiId && in_array($s["outcome"] ?? "", ["scam_undetected", "scam_detected"], true)){ ++$n; }
        }
        return $n;
    }

    /**
     * Attempt an AI-vs-AI escrow scam inside the REAL escrow state
     * machine. $dealData is the raw EscrowDeal record (from
     * EscrowStore::getDeal). $swap: promised/actual item + money:
     * ["promisedItem", "actualItem", "promisedValue", "actualValue",
     *  "promisedMoney", "actualMoney"].
     * $detectionRoll is 0–1 (caller supplies randomness).
     *
     * Effects, on success (undetected): the victim faction's funds are
     * debited the gain and the scammer's credited it (via the injected
     * ledger callbacks — real money, never invented), the deal record is
     * annotated, the escrow journal gets an entry, the scammer's unified
     * reputation drops ("scam", −20), the victim gains a grudge and the
     * diplomacy hook fires. On detection: the deal is frozen as disputed
     * in the store, the scammer takes "scam_attempt" (−8) + a bar.
     * A vouched-middleman deal, a player party, a terminal/disputed deal,
     * a barred scammer, an over-cap gain, or a disabled config all refuse
     * without touching the deal.
     */
    public function attemptAiEscrowScam(array $dealData, string $scammerFactionId, string $victimFactionId, array $swap, float $detectionRoll, ?int $now = null) : array{
        $now ??= time();
        $dealId = (int)($dealData["id"] ?? 0);
        $refused = static fn(string $reason) : array => ["outcome" => "refused", "reason" => $reason, "dealId" => $dealId, "gain" => 0, "detected" => false];
        if(!$this->config->enabled){ return $refused("deception_disabled"); }
        if($this->hasVouchedMiddleman($dealData)){ return $refused("vouched_middleman_immune"); }
        // Player parties are never valid AI-AI scam targets.
        $creator = (string)($dealData["creator_uuid"] ?? "");
        $counter = (string)($dealData["counterparty_uuid"] ?? "");
        if(self::looksLikePlayerId($creator) || self::looksLikePlayerId($counter)
            || self::looksLikePlayerId($scammerFactionId) || self::looksLikePlayerId($victimFactionId)){
            return $refused("player_party_immune");
        }
        if($scammerFactionId === "" || $victimFactionId === "" || $scammerFactionId === $victimFactionId){
            return $refused("invalid_parties");
        }
        $status = (string)($dealData["status"] ?? "");
        if(!in_array($status, [EscrowDeal::STATUS_ACTIVE, EscrowDeal::STATUS_READY], true)){
            return $refused("deal_not_scammable_status:" . $status);
        }
        $gain = max(0, ((int)($swap["promisedValue"] ?? 0) - (int)($swap["actualValue"] ?? 0))
            + ((int)($swap["promisedMoney"] ?? 0) - (int)($swap["actualMoney"] ?? 0)));
        if(!$this->withinValueCap($gain)){ return $refused("value_over_cap"); }
        if($this->isBarredFromDirectTrades($scammerFactionId, $now)){ return $refused("scammer_barred"); }
        if($this->cooldownRemaining($scammerFactionId, $now) > 0){ return $refused("scammer_cooldown"); }
        if($this->budgetRemaining($scammerFactionId, $now) <= 0){ return $refused("daily_budget_exhausted"); }

        $this->recordAttempt($scammerFactionId, "ai_escrow_scam", $victimFactionId, $gain, $now);
        $victimArchetype = self::archetypeFor($victimFactionId);
        $scammerRep = $this->reputation !== null ? $this->reputation->score($scammerFactionId, 50, $now) : 50;
        $chance = self::detectionChance($victimArchetype, $scammerRep, $this->pastScamCount($scammerFactionId));
        $detected = $detectionRoll < $chance;
        $annotation = [
            "scammer" => $scammerFactionId, "victim" => $victimFactionId,
            "promisedItem" => (string)($swap["promisedItem"] ?? ""),
            "actualItem" => (string)($swap["actualItem"] ?? ""),
            "promisedValue" => (int)($swap["promisedValue"] ?? 0),
            "actualValue" => (int)($swap["actualValue"] ?? 0),
            "promisedMoney" => (int)($swap["promisedMoney"] ?? 0),
            "actualMoney" => (int)($swap["actualMoney"] ?? 0),
            "gain" => $gain, "detected" => $detected, "at" => $now,
        ];

        if($detected){
            // Freeze the deal as disputed (real state-machine transition).
            if($this->escrowStore !== null){
                $raw = $this->escrowStore->getDeal($dealId);
                if($raw !== null){
                    $raw["status"] = EscrowDeal::STATUS_DISPUTED;
                    $raw["dispute_reason"] = "AI escrow scam detected: " . $victimFactionId . " spotted the swap before release.";
                    $raw["disputed_by"] = $victimFactionId;
                    $raw["deception"] = $annotation;
                    $this->escrowStore->putDeal($raw);
                }
                $this->escrowStore->journalAdd($victimFactionId, $victimFactionId, "ai-escrow-scam-detected", $dealId,
                    $scammerFactionId . " tried to swap " . $annotation["promisedItem"] . " for " . $annotation["actualItem"] . " (gain $" . number_format($gain) . "); deal frozen as disputed.");
            }
            $this->applyConsequences($scammerFactionId, $victimFactionId, "scam_attempt", $now, self::BAR_AFTER_DETECTED_ATTEMPT_SECONDS);
            $this->markScamOutcome($scammerFactionId, $victimFactionId, $gain, "scam_detected", $now);
            return ["outcome" => "scam_detected", "reason" => "victim_detected", "dealId" => $dealId, "gain" => 0, "detected" => true, "detectionChance" => round($chance, 4), "annotation" => $annotation];
        }

        // Undetected: real effect — victim pays the gain, scammer receives it.
        if($gain > 0){
            if($this->factionDebit !== null){ ($this->factionDebit)($victimFactionId, $gain); }
            if($this->factionCredit !== null){ ($this->factionCredit)($scammerFactionId, $gain); }
        }
        if($this->escrowStore !== null){
            $raw = $this->escrowStore->getDeal($dealId);
            if($raw !== null){
                $raw["deception"] = $annotation;
                $this->escrowStore->putDeal($raw);
            }
            $this->escrowStore->journalAdd($scammerFactionId, $scammerFactionId, "ai-escrow-scam", $dealId,
                $scammerFactionId . " swapped " . $annotation["promisedItem"] . " for " . $annotation["actualItem"] . " against " . $victimFactionId . " (gain $" . number_format($gain) . ", undetected).");
        }
        // Undetected at release — but the victim still received the
        // lesser item, so the shortfall is noticed afterwards: reputation
        // + grudge land (the audit trail), but no direct-trade bar, since
        // nobody caught the scammer in the act. The 1h cooldown from
        // recordAttempt() still applies.
        $this->applyConsequences($scammerFactionId, $victimFactionId, "scam", $now, 0);
        $this->markScamOutcome($scammerFactionId, $victimFactionId, $gain, "scam_undetected", $now);
        return ["outcome" => "scam_undetected", "reason" => "victim_did_not_detect", "dealId" => $dealId, "gain" => $gain, "detected" => false, "detectionChance" => round($chance, 4), "annotation" => $annotation];
    }

    private function markScamOutcome(string $scammer, string $victim, int $gain, string $outcome, int $now) : void{
        // Update the "attempted" entry this call just logged.
        for($i = count($this->state["scams"]) - 1; $i >= 0; --$i){
            if(($this->state["scams"][$i]["aiId"] ?? "") === $scammer && ($this->state["scams"][$i]["outcome"] ?? "") === "attempted"){
                $this->state["scams"][$i]["outcome"] = $outcome;
                $this->state["scams"][$i]["gain"] = $gain;
                break;
            }
        }
        $this->save();
    }

    // ---- 4. Detection + counterplay ----------------------------------------

    /**
     * Compare what was PROMISED with what is ACTUALLY offered.
     * $promised/$actual: ["item" => name, "count" => n, "value" => $, "price" => $]
     * (any keys present are compared). Returns ["clean" => bool, "discrepancies" => [...]].
     * The trade layer calls this as the "verify" step before the player accepts.
     */
    public static function verifyOffer(array $promised, array $actual) : array{
        $discrepancies = [];
        foreach($promised as $field => $promisedValue){
            if(!array_key_exists($field, $actual)){ continue; }
            $actualValue = $actual[$field];
            if($actualValue !== $promisedValue){
                $discrepancies[] = ["field" => (string)$field, "promised" => $promisedValue, "actual" => $actualValue];
            }
        }
        return ["clean" => $discrepancies === [], "discrepancies" => $discrepancies];
    }

    /**
     * One-line risk warning for the reputation display (the rep command
     * calls this — it does NOT edit the rep command; see wiring snippet
     * in the docs). $memory is the AiProductionService playerMemory array.
     */
    public static function warningLine(int $repScore, array $memory) : string{
        $scams = (int)($memory["scam"] ?? 0);
        $broken = (int)($memory["broken"] ?? 0);
        if($repScore < UnifiedReputationService::ESCROW_ONLY_BELOW || $scams >= 2){
            return "§cHIGH RISK — this faction has scammed before. Use /escrow only; never pay first.";
        }
        if($repScore < UnifiedReputationService::DIRECT_TRADE_MIN || $scams === 1 || $broken > 0){
            return "§eCaution — low reputation / broken deals on record. Inspect the actual item before accepting, or use /escrow.";
        }
        if($repScore >= UnifiedReputationService::TRUSTED_AT && ($memory["honoured"] ?? 0) >= 3){
            return "§aTrusted trader — 3+ honoured deals, no scams on record.";
        }
        return "§7No scam history on record. Still verify the actual item before accepting any direct trade.";
    }

    // ---- 5. Consequences + trust rebuilding --------------------------------

    /**
     * Apply the consequences of a caught / detected deception:
     * unified reputation event (scam −20 / scam_attempt −8 /
     * agreement_broken −10 / betrayal −15), a grudge for the victim
     * (via the injected callback and via BotMemory — see
     * recordScamInBotMemory()), a bar from direct trades, and the
     * diplomacy hook. Also records the outcome in AiProductionService
     * player-memory when the victim is a player.
     */
    public function applyConsequences(string $scammerId, string $victimId, string $eventType, ?int $now = null, int $barSeconds = self::BAR_AFTER_CAUGHT_SECONDS) : void{
        $now ??= time();
        if($this->reputation !== null && isset(UnifiedReputationService::EVENT_WEIGHTS[$eventType])){
            $this->reputation->recordEvent($eventType, $scammerId, $victimId, "deception consequence", $now);
        }
        if($victimId !== "" && $this->addGrudge !== null){
            $amount = $eventType === "scam" ? self::GRUDGE_ON_SCAMMED : self::GRUDGE_ON_DETECTED_ATTEMPT;
            ($this->addGrudge)($victimId, $scammerId, $amount);
        }
        if($victimId !== "" && $this->diplomacyDamage !== null){
            ($this->diplomacyDamage)($victimId, $scammerId);
        }
        if($barSeconds > 0){
            $this->state["bars"][$scammerId] = max($this->state["bars"][$scammerId] ?? 0, $now + $barSeconds);
        }
        if($this->aiProduction !== null && self::looksLikePlayerId($victimId)){
            $outcome = $eventType === "scam" ? "scam" : ($eventType === "scam_attempt" ? "scam_attempt" : "broken");
            $this->aiProduction->rememberPlayer($scammerId, $victimId, $outcome);
        }
        $this->save();
    }

    /** A repeat scammer is never treated as unknown: feed the outcome into BotMemory's grudge channel. */
    public static function recordScamInBotMemory(BotMemory $memory, string $scammerName) : void{
        // BotMemory's grudge is deaths-minus-kills by name; a scam is
        // recorded as a harm by that name, so grudgeAgainst($scammer)
        // rises and topGrudge() will surface repeat scammers. It also
        // marks the relation as enemy so future negotiations start cold.
        $memory->recordDeath($scammerName, 0.0, 0.0);
        $memory->setRelation($scammerName, "enemy");
    }

    /** Honouring deals rebuilds trust: reputation +2 (trade_honoured) and AI player-memory honoured. */
    public function recordHonoured(string $aiId, string $counterpartyId, ?int $now = null) : void{
        $now ??= time();
        if($this->reputation !== null){
            $this->reputation->recordEvent("trade_honoured", $aiId, $counterpartyId, "honoured deal", $now);
        }
        if($this->aiProduction !== null && self::looksLikePlayerId($counterpartyId)){
            $this->aiProduction->rememberPlayer($aiId, $counterpartyId, "honoured");
        }
        $this->save();
    }

    /** Expire old bars; returns the number cleared. Called from the minute tick. */
    public function prune(?int $now = null) : int{
        $now ??= time();
        $cleared = 0;
        foreach($this->state["bars"] as $aiId => $until){
            if($until <= $now){ unset($this->state["bars"][$aiId]); ++$cleared; }
        }
        if($cleared > 0){ $this->save(); }
        return $cleared;
    }

    /** @return array<int, array<string, mixed>> the deception/scam log, newest first. */
    public function scamLog(int $limit = 50) : array{
        return array_slice(array_reverse($this->state["scams"]), 0, $limit);
    }
}
