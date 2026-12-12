<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Spies — infiltration contracts (design delegated to Muse, 2026-12-11).
 *
 * Rules (documented design, balanced to the economy):
 * - A faction leader/officer hires a spy against a rival faction. Cost:
 *   $25,000 (scout, 1h) / $60,000 (infiltrate, 6h) / $150,000 (deep cover,
 *   24h). Money leaves the employer's faction bank at hire time (live layer)
 *   — a contract that cannot be paid for is never created.
 * - While active, the spy reports intel on the target: estimated strength,
 *   stockpile levels, war readiness, and recent activity. Intel is a
 *   snapshot the director already computes (scout_target / war_score /
 *   stockpile) — the spy makes it visible to the employer, it does not
 *   invent data.
 * - Detection: each hour a contract runs, the target may detect it. Base
 *   detection chance 8%/hour (scout), 12% (infiltrate), 18% (deep cover).
 *   The target running counter-intelligence doubles the chance for the next
 *   hour. On detection the contract ends exposed: the employer is named to
 *   the target, the target gains a grudge (+20), the employer's reputation
 *   drops, and the spy is lost.
 * - Counter-intelligence: $10,000 per sweep, doubles detection for 1 hour,
 *   and if a spy is active it has a flat 25% chance to expose it immediately.
 * - Consequences are recorded in ServerHistory (live layer) so a caught spy
 *   is a real diplomatic event, not a silent failure.
 *
 * Pure except for the JSON file: no PocketMine dependency. The live layer
 * (Main / FactionCommand) pays the cost, passes scout data in, and records
 * history; this class owns contract state, detection maths and intel shape.
 * State is bounded: contracts expire and are pruned on every tick.
 */
final class SpyService{
    public const KIND_SCOUT = "scout";
    public const KIND_INFILTRATE = "infiltrate";
    public const KIND_DEEP_COVER = "deep_cover";

    /** @var array<string, array<string, mixed>> kind => [cost, duration_seconds, detection_per_hour, intel_depth] */
    public const KINDS = [
        self::KIND_SCOUT => ["cost" => 25000, "duration" => 3600, "detection" => 0.08, "depth" => 1],
        self::KIND_INFILTRATE => ["cost" => 60000, "duration" => 21600, "detection" => 0.12, "depth" => 2],
        self::KIND_DEEP_COVER => ["cost" => 150000, "duration" => 86400, "detection" => 0.18, "depth" => 3],
    ];

    public const COUNTER_INTEL_COST = 10000;
    public const EXPOSURE_GRUDGE = 20;

    /** @var array{version: int, contracts: array<int, array<string, mixed>>, counter_intel: array<string, int>} */
    private array $state = ["version" => 1, "contracts" => [], "counter_intel" => []];

    public function __construct(private string $path){ $this->load(); }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["contracts"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist spy data."); }
    }

    public static function costFor(string $kind) : ?int{ return self::KINDS[$kind]["cost"] ?? null; }

    /** Start a contract. Returns the contract id, or 0 when invalid. */
    public function startContract(string $employerFaction, string $targetFaction, string $kind, ?int $now = null) : int{
        $now ??= time();
        if($employerFaction === "" || $targetFaction === "" || $employerFaction === $targetFaction){ return 0; }
        $spec = self::KINDS[$kind] ?? null;
        if($spec === null){ return 0; }
        foreach($this->state["contracts"] as $contract){
            if($contract["employer"] === $employerFaction && $contract["target"] === $targetFaction && $contract["status"] === "active"){ return 0; }
        }
        $id = (int)($now . random_int(100, 999));
        while(isset($this->state["contracts"][$id])){ ++$id; }
        $this->state["contracts"][$id] = [
            "id" => $id, "employer" => $employerFaction, "target" => $targetFaction,
            "kind" => $kind, "status" => "active", "started_at" => $now,
            "ends_at" => $now + (int)$spec["duration"], "last_detection_roll" => $now,
            "reports" => 0,
        ];
        $this->save();
        return $id;
    }

    /** @return array<int, array<string, mixed>> active contracts for an employer. */
    public function activeFor(string $employerFaction) : array{
        $this->prune(time());
        $out = [];
        foreach($this->state["contracts"] as $contract){
            if($contract["employer"] === $employerFaction && $contract["status"] === "active"){ $out[] = $contract; }
        }
        return $out;
    }

    public function activeAgainst(string $targetFaction) : array{
        $this->prune(time());
        $out = [];
        foreach($this->state["contracts"] as $contract){
            if($contract["target"] === $targetFaction && $contract["status"] === "active"){ $out[] = $contract; }
        }
        return $out;
    }

    /**
     * Detection roll for one contract over $hours elapsed. $roll is an
     * injected 0–1 float so tests are deterministic. Returns "active",
     * "exposed" or "expired". Counter-intelligence doubles the chance.
     */
    public function detectionRoll(int $contractId, float $hours, float $roll, ?int $now = null) : string{
        $now ??= time();
        $contract = $this->state["contracts"][$contractId] ?? null;
        if($contract === null || $contract["status"] !== "active"){ return "expired"; }
        if($now >= (int)$contract["ends_at"]){ $this->state["contracts"][$contractId]["status"] = "completed"; $this->save(); return "expired"; }
        $spec = self::KINDS[(string)$contract["kind"]] ?? null;
        if($spec === null){ return "active"; }
        $chance = (float)$spec["detection"] * max(0.0, $hours);
        if((int)($this->state["counter_intel"][(string)$contract["target"]] ?? 0) > $now){ $chance *= 2.0; }
        $chance = min(0.95, $chance);
        if($roll < $chance){
            $this->state["contracts"][$contractId]["status"] = "exposed";
            $this->save();
            return "exposed";
        }
        $this->state["contracts"][$contractId]["last_detection_roll"] = $now;
        $this->save();
        return "active";
    }

    /**
     * Counter-intelligence sweep by the target faction. Returns "exposed"
     * when a spy is caught immediately (25% flat), "swept" when the sweep
     * only raises detection for the next hour, "none" when no spy is active.
     * $roll is injected for tests.
     */
    public function counterIntelSweep(string $targetFaction, float $roll, ?int $now = null) : string{
        $now ??= time();
        $active = $this->activeAgainst($targetFaction);
        $this->state["counter_intel"][$targetFaction] = $now + 3600;
        if($active === []){ $this->save(); return "none"; }
        if($roll < 0.25){
            $contract = $active[0];
            $this->state["contracts"][(int)$contract["id"]]["status"] = "exposed";
            $this->save();
            return "exposed";
        }
        $this->save();
        return "swept";
    }

    /**
     * Intel report for an active contract. $targetData is the director's
     * real snapshot (strength, stockpile, war score, goal) — the spy reveals
     * it, it does not invent it. Depth 1 shows strength only; depth 2 adds
     * stockpile + war score; depth 3 adds the faction's current goal.
     */
    public function intelFor(int $contractId, array $targetData) : ?array{
        $contract = $this->state["contracts"][$contractId] ?? null;
        if($contract === null || $contract["status"] !== "active"){ return null; }
        $depth = (int)(self::KINDS[(string)$contract["kind"]]["depth"] ?? 1);
        $report = [
            "target" => $contract["target"],
            "kind" => $contract["kind"],
            "strength" => (int)($targetData["strength"] ?? 0),
        ];
        if($depth >= 2){
            $report["stockpile"] = $targetData["stockpile"] ?? [];
            $report["war_score"] = (int)($targetData["war_score"] ?? 0);
        }
        if($depth >= 3){ $report["goal"] = (string)($targetData["goal"] ?? ""); }
        $this->state["contracts"][$contractId]["reports"] = (int)($contract["reports"] ?? 0) + 1;
        $this->save();
        return $report;
    }


    // ---- Reliability, false intel, counterintelligence (2.3) ----

    /** Record whether a spy report proved accurate (receiver verifies). */
    public function recordReportOutcome(int $contractId, bool $accurate) : void{
        if(!isset($this->state["contracts"][$contractId])){ return; }
        $key = $accurate ? "accurate_reports" : "inaccurate_reports";
        $this->state["contracts"][$contractId][$key] = (int)($this->state["contracts"][$contractId][$key] ?? 0) + 1;
        $this->save();
    }

    /** Spy reliability 0..1 from verified report history (0.5 unknown). */
    public function reliability(int $contractId) : float{
        $c = $this->state["contracts"][$contractId] ?? null;
        if($c === null){ return 0.5; }
        $good = (int)($c["accurate_reports"] ?? 0); $bad = (int)($c["inaccurate_reports"] ?? 0);
        if($good + $bad === 0){ return 0.5; }
        return $good / ($good + $bad);
    }

    /**
     * Intel with reliability: deeper contracts + proven spies report
     * closer to truth; shallow/unproven spies report noisy estimates
     * (deterministic $noise -1..1 injected). A target that fed false
     * intel gets its planted numbers reported instead — counterintel.
     */
    public function intelWithReliability(int $contractId, array $targetData, float $noise) : ?array{
        $report = $this->intelFor($contractId, $targetData);
        if($report === null){ return null; }
        $contract = $this->state["contracts"][$contractId];
        $false = $this->state["false_intel"][(string)$contract["target"]] ?? null;
        $reliability = $this->reliability($contractId);
        if(is_array($false) && (int)($false["until"] ?? 0) > time()){
            $report["strength"] = (int)($false["strength"] ?? $report["strength"]);
            $report["known_weakness"] = (string)($false["known_weakness"] ?? "");
            $report["planted"] = true;
        }else{
            $error = (1.0 - $reliability) * 0.45 * max(-1.0, min(1.0, $noise));
            $report["strength"] = max(0, (int)round($report["strength"] * (1.0 + $error)));
            $report["known_weakness"] = (string)($targetData["known_weakness"] ?? "");
            $report["planted"] = false;
        }
        $report["reliability"] = round($reliability, 2);
        $report["trust_weight"] = round(0.25 + $reliability * 0.75, 2);
        return $report;
    }

    /** Target feeds false intel to infiltrators (counterintelligence). */
    public function feedFalseIntel(string $targetFaction, int $fakeStrength, string $fakeWeakness, int $seconds = 86400, ?int $now = null) : void{
        $now ??= time();
        $this->state["false_intel"][$targetFaction] = ["strength" => $fakeStrength, "known_weakness" => $fakeWeakness, "until" => $now + $seconds];
        $this->save();
    }

    /** Receiver weighs intel by spy history: act only above threshold. */
    public static function shouldActOnIntel(array $report, float $caution) : bool{
        return (float)($report["trust_weight"] ?? 0) >= 0.35 + $caution * 0.4;
    }

    /** Expire finished contracts; returns how many were closed. */
    public function prune(?int $now = null) : int{
        $now ??= time();
        $closed = 0;
        foreach($this->state["contracts"] as $id => $contract){
            if($contract["status"] === "active" && $now >= (int)$contract["ends_at"]){
                $this->state["contracts"][$id]["status"] = "completed";
                ++$closed;
            }
        }
        if($closed > 0){ $this->save(); }
        return $closed;
    }

    /** @return array<int, array<string, mixed>> all contracts, newest first. */
    public function allContracts() : array{
        $contracts = array_values($this->state["contracts"]);
        usort($contracts, static fn(array $a, array $b) : int => (int)($b["started_at"] ?? 0) <=> (int)($a["started_at"] ?? 0));
        return $contracts;
    }
}
