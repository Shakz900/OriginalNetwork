<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Player\UnifiedReputationService;
use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * ReportService — /report + evidence system.
 *
 * PLUGIN DESIGN DECISION (2026-12-11, Shaakir): the CosmicPE wiki
 * publishes no report/evidence system. This is an OriginalNetwork design.
 *
 * A report is only as good as its evidence. The service accepts an
 * evidence snapshot ONLY when it is built from REAL recorded data —
 * an escrow deal, a trade record or a money transfer — with the offered
 * vs actual values, the parties, amounts and timestamps. A report
 * containing only player-typed claims (no source, no deal/transaction
 * id, no offered/actual) is rejected outright. The /report command
 * builds the snapshot from the escrow store when a deal exists and
 * labels it "weak" when no deal record was found, so staff can tell
 * verified evidence from an unverified claim at a glance.
 *
 * Anti-spam: one report per reporter per 10 minutes, max 5 per day.
 * A report resolved "dismissed" as a FALSE report costs the REPORTER
 * reputation (UnifiedReputationService "scam_attempt", −8 — the existing
 * weight used for a false accusation; see the docs, it is a plugin
 * mapping, not a claim the reporter attempted a scam), so the system
 * cannot be spammed to grief AI factions or players. An "upheld"
 * report costs the TARGET: "scam" (−20) + a deception bar via
 * DeceptionService.
 *
 * Pure except for the JSON store and the injected collaborators.
 * Covered by tests/deception.php.
 */
final class ReportService{
    /** Cooldown between reports from the same reporter, in seconds. */
    public const REPORT_COOLDOWN_SECONDS = 600;
    /** Max reports one reporter may file per 24h. */
    public const MAX_REPORTS_PER_DAY = 5;
    /** Evidence sources that count as real recorded data. */
    public const VALID_EVIDENCE_SOURCES = ["escrow", "trade", "money_pay", "auction_house", "jackpot"];

    /** @var array{version: int, nextId: int, reports: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "nextId" => 1, "reports" => []];
    private string $path;
    private string $lastError = "";

    public function __construct(
        string $path,
        private ?UnifiedReputationService $reputation = null,
        private ?DeceptionService $deception = null,
    ){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["reports"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "nextId" => 1, "reports" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist report state."); }
    }

    public function lastError() : string{ return $this->lastError; }

    /**
     * Build an evidence snapshot from a REAL escrow deal record.
     * $offered/$actual are human-readable descriptions ("Diamond Sword
     * x1" vs "Wooden Sword x1"); amounts are $ values.
     */
    public static function buildEvidenceFromEscrowDeal(array $dealData, string $offered, string $actual, int $offeredValue, int $actualValue, ?int $now = null) : array{
        return [
            "source" => "escrow",
            "deal_id" => (int)($dealData["id"] ?? 0),
            "creator_uuid" => (string)($dealData["creator_uuid"] ?? ""),
            "creator_name" => (string)($dealData["creator_name"] ?? ""),
            "counterparty_uuid" => (string)($dealData["counterparty_uuid"] ?? ""),
            "counterparty_name" => (string)($dealData["counterparty_name"] ?? ""),
            "offered" => $offered, "actual" => $actual,
            "offeredValue" => $offeredValue, "actualValue" => $actualValue,
            "deal_status" => (string)($dealData["status"] ?? ""),
            "at" => $now ?? time(),
            "verified" => true,
        ];
    }

    /** Build an evidence snapshot from a REAL direct-trade / money-pay record. */
    public static function buildEvidenceFromTrade(string $transactionId, string $reporterId, string $targetId, string $offered, string $actual, int $offeredValue, int $actualValue, ?int $now = null) : array{
        return [
            "source" => "trade",
            "transaction_id" => $transactionId,
            "reporter" => $reporterId, "target" => $targetId,
            "offered" => $offered, "actual" => $actual,
            "offeredValue" => $offeredValue, "actualValue" => $actualValue,
            "at" => $now ?? time(),
            "verified" => true,
        ];
    }

    /**
     * Is this evidence snapshot built from real recorded data?
     * Requires a recognised source, a deal/transaction id, offered AND
     * actual values, and a timestamp. Player-typed claims alone fail.
     */
    public static function evidenceIsValid(array $evidence) : bool{
        $source = (string)($evidence["source"] ?? "");
        if(!in_array($source, self::VALID_EVIDENCE_SOURCES, true)){ return false; }
        $hasId = ((int)($evidence["deal_id"] ?? 0)) > 0 || ((string)($evidence["transaction_id"] ?? "")) !== "";
        if(!$hasId){ return false; }
        if(!array_key_exists("offered", $evidence) || !array_key_exists("actual", $evidence)){ return false; }
        if(((int)($evidence["at"] ?? 0)) <= 0){ return false; }
        return true;
    }

    /** "strong" when the snapshot came from a real record, "weak" when the command could not find one. */
    public static function evidenceStrength(array $evidence) : string{
        return !empty($evidence["verified"]) && self::evidenceIsValid($evidence) ? "strong" : "weak";
    }

    public function reportsInLastDay(string $reporterUuid, int $now) : int{
        $n = 0;
        foreach($this->state["reports"] as $r){
            if(($r["reporterUuid"] ?? "") === $reporterUuid && $now - (int)($r["at"] ?? 0) < 86400){ ++$n; }
        }
        return $n;
    }

    public function cooldownRemaining(string $reporterUuid, int $now) : int{
        $last = 0;
        foreach($this->state["reports"] as $r){
            if(($r["reporterUuid"] ?? "") === $reporterUuid){ $last = max($last, (int)($r["at"] ?? 0)); }
        }
        return $last === 0 ? 0 : max(0, $last + self::REPORT_COOLDOWN_SECONDS - $now);
    }

    public function canReport(string $reporterUuid, int $now) : bool{
        return $this->cooldownRemaining($reporterUuid, $now) <= 0
            && $this->reportsInLastDay($reporterUuid, $now) < self::MAX_REPORTS_PER_DAY;
    }

    /**
     * File a report. Returns the report id, or 0 on rejection (see
     * lastError()): invalid evidence, reporter rate limit, or a report
     * against yourself.
     */
    public function submit(string $reporterUuid, string $reporterName, string $targetId, string $targetName, string $reason, array $evidence, ?int $now = null) : int{
        $now ??= time();
        $this->lastError = "";
        if($reporterUuid !== "" && $reporterUuid === $targetId){
            $this->lastError = "You cannot report yourself.";
            return 0;
        }
        if(!self::evidenceIsValid($evidence)){
            $this->lastError = "No usable evidence: a report needs a real deal/trade record (offered vs actual, deal or transaction id, timestamp) — typed claims alone are not evidence.";
            return 0;
        }
        if(!$this->canReport($reporterUuid, $now)){
            $this->lastError = "Report rate limit: wait " . $this->cooldownRemaining($reporterUuid, $now) . "s, or you have filed the maximum " . self::MAX_REPORTS_PER_DAY . " reports today.";
            return 0;
        }
        $id = $this->state["nextId"]++;
        $this->state["reports"][$id] = [
            "id" => $id,
            "reporterUuid" => $reporterUuid, "reporterName" => $reporterName,
            "targetId" => $targetId, "targetName" => $targetName,
            "reason" => $reason, "evidence" => $evidence,
            "evidenceStrength" => self::evidenceStrength($evidence),
            "status" => "open", "at" => $now,
            "resolvedBy" => "", "resolution" => "", "resolvedAt" => 0,
        ];
        $this->save();
        return $id;
    }

    public function getReport(int $id) : ?array{
        return $this->state["reports"][$id] ?? null;
    }

    /** @return array<int, array<string, mixed>> reports, newest first, optionally filtered by status. */
    public function listReports(string $status = "", int $limit = 20) : array{
        $out = [];
        foreach(array_reverse($this->state["reports"]) as $r){
            if($status !== "" && ($r["status"] ?? "") !== $status){ continue; }
            $out[] = $r;
            if(count($out) >= $limit){ break; }
        }
        return $out;
    }

    public function openCount() : int{
        $n = 0;
        foreach($this->state["reports"] as $r){ if(($r["status"] ?? "") === "open"){ ++$n; } }
        return $n;
    }

    /**
     * Staff resolution. $outcome is "upheld" or "dismissed".
     * - upheld: the TARGET pays — unified reputation "scam" (−20) and a
     *   deception bar from direct trades (via DeceptionService).
     * - dismissed: nothing happens to the target — UNLESS $falseReport
     *   is true (staff judged the report a deliberate false accusation),
     *   in which case the REPORTER takes a reputation hit
     *   ("scam_attempt", −8) so the system cannot be spammed to grief
     *   AI factions or players.
     * Returns false when the report does not exist or is already resolved.
     */
    public function resolve(int $id, string $staffName, string $outcome, bool $falseReport = false, ?int $now = null) : bool{
        $now ??= time();
        $report = $this->state["reports"][$id] ?? null;
        if($report === null || ($report["status"] ?? "") !== "open"){ return false; }
        $outcome = strtolower($outcome);
        if(!in_array($outcome, ["upheld", "dismissed"], true)){ return false; }
        $report["status"] = $outcome === "upheld" ? "upheld" : "dismissed";
        $report["resolution"] = $outcome . ($falseReport ? " (false report)" : "");
        $report["resolvedBy"] = $staffName;
        $report["resolvedAt"] = $now;
        $this->state["reports"][$id] = $report;
        if($outcome === "upheld"){
            // applyConsequences() already records the "scam" reputation
            // event — record it directly ONLY when there is no deception
            // service, or the target would be hit twice (-40, not -20).
            if($this->deception !== null){
                $this->deception->applyConsequences((string)$report["targetId"], (string)$report["reporterUuid"], "scam", $now, DeceptionService::BAR_AFTER_CAUGHT_SECONDS);
            }elseif($this->reputation !== null){
                $this->reputation->recordEvent("scam", (string)$report["targetId"], (string)$report["reporterUuid"], "report #" . $id . " upheld by " . $staffName, $now);
            }
        }elseif($falseReport && $this->reputation !== null){
            // False-report penalty on the REPORTER (see class docblock).
            $this->reputation->recordEvent("scam_attempt", (string)$report["reporterUuid"], (string)$report["targetId"], "false report #" . $id, $now);
        }
        $this->save();
        return true;
    }
}
