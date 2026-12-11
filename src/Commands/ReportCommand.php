<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\ReportService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /report — player reports + evidence (new system, 2026-12-11).
 *
 * /report <player-or-AI-faction> <reason...>
 *   Files a report. Evidence is built from REAL recorded data: the
 *   command looks up the reporter's most recent escrow deal with the
 *   target in the escrow store and attaches it as the evidence snapshot
 *   (offered vs actual, deal id, timestamps). When no deal record
 *   exists the report is still filed but labelled "weak" evidence, so
 *   staff can tell a verified record from an unverified claim. Typed
 *   claims alone (no deal/trade record at all) are rejected by
 *   ReportService — see ReportService::evidenceIsValid().
 *   Rate-limited: 10 minutes between reports, max 5/day per reporter.
 *
 * Staff (originalnetwork.admin):
 * /report list [open|upheld|dismissed] — list reports, newest first.
 * /report view <id> — full report + evidence snapshot.
 * /report resolve <id> upheld|dismissed [false] — resolve it. "upheld"
 *   drops the target's reputation (scam, −20) and bars them from
 *   direct trades. "dismissed false" (the extra "false" word) marks a
 *   deliberate false accusation and costs the REPORTER reputation (−8),
 *   so the system cannot be spammed to grief AI factions or players.
 */
final class ReportCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("report", "Report a player or AI faction for scamming, with evidence from real deal records", "/report <player|AI faction> <reason> | /report list|view|resolve ...");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        $reports = $this->plugin->getReports();
        if($reports === null){
            $sender->sendMessage("§cThe report system is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? ""));
        // Staff review works from console too — a staff member watching
        // the server log must be able to list/view/resolve reports
        // without joining in-game. Filing a report still needs a player
        // (the reporter identity is the evidence anchor).
        if($sub === "list"){
            return $this->list($sender, $reports, strtolower((string)($args[1] ?? "open")));
        }
        if($sub === "view"){
            return $this->view($sender, $reports, (int)($args[1] ?? 0));
        }
        if($sub === "resolve"){
            return $this->resolve($sender, $reports, (int)($args[1] ?? 0), strtolower((string)($args[2] ?? "")), strtolower((string)($args[3] ?? "")) === "false");
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("§cFiling a report can only be done in-game. Staff review works from console: /report list|view|resolve.");
            return true;
        }
        $targetName = (string)($args[0] ?? "");
        $reason = trim(implode(" ", array_slice($args, 1)));
        if($targetName === "" || $reason === ""){
            $sender->sendMessage("§cUsage: /report <player or AI faction> <reason> — e.g. /report NebulaKings promised a god set, gave a wooden sword");
            $sender->sendMessage("§7Reports need evidence from a real deal record. If you traded in /escrow, that deal is attached automatically.");
            return true;
        }
        $targetPlayer = $this->plugin->getServer()->getPlayerExact($targetName);
        $targetId = $targetPlayer !== null ? $targetPlayer->getUniqueId()->toString() : $targetName;
        $displayTarget = $targetPlayer !== null ? $targetPlayer->getName() : $targetName;
        $evidence = $this->buildEvidence($sender, $targetId, $displayTarget, $reason);
        $id = $reports->submit($sender->getUniqueId()->toString(), $sender->getName(), $targetId, $displayTarget, $reason, $evidence);
        if($id === 0){
            $sender->sendMessage("§cReport rejected: " . $reports->lastError());
            return true;
        }
        $strength = ReportService::evidenceStrength($evidence);
        $sender->sendMessage("§aReport #" . $id . " filed against §f" . $displayTarget . "§a (" . $strength . " evidence). Staff will review it — use §f/report view " . $id . " §ato see what was attached.");
        return true;
    }

    /**
     * Evidence from the escrow store when a deal with the target exists;
     * otherwise a "weak" trade snapshot (transaction id only, no deal
     * record — staff must investigate before upholding).
     */
    private function buildEvidence(Player $reporter, string $targetId, string $targetName, string $reason) : array{
        $escrow = $this->plugin->getEscrow();
        $reporterUuid = $reporter->getUniqueId()->toString();
        foreach($escrow->store()->dealsFor($reporterUuid) as $deal){
            $otherUuid = (string)($deal["creator_uuid"] ?? "") === $reporterUuid
                ? (string)($deal["counterparty_uuid"] ?? "")
                : (string)($deal["creator_uuid"] ?? "");
            $otherName = (string)($deal["creator_uuid"] ?? "") === $reporterUuid
                ? (string)($deal["counterparty_name"] ?? "")
                : (string)($deal["creator_name"] ?? "");
            if($otherUuid !== $targetId && strcasecmp($otherName, $targetName) !== 0){ continue; }
            $creatorAssets = \Network\Core\Economy\EscrowDeal::describeAssets(\Network\Core\Economy\EscrowDeal::assetsOf($deal["creator"] ?? []));
            $counterAssets = \Network\Core\Economy\EscrowDeal::describeAssets(\Network\Core\Economy\EscrowDeal::assetsOf($deal["counterparty"] ?? []));
            return ReportService::buildEvidenceFromEscrowDeal(
                $deal, $creatorAssets . " for " . $counterAssets, $reason,
                \Network\Core\Economy\EscrowDeal::moneyOf(\Network\Core\Economy\EscrowDeal::assetsOf($deal["creator"] ?? []))
                    + \Network\Core\Economy\EscrowDeal::moneyOf(\Network\Core\Economy\EscrowDeal::assetsOf($deal["counterparty"] ?? [])),
                0
            );
        }
        $evidence = ReportService::buildEvidenceFromTrade(
            "manual:" . $reporterUuid . ":" . time(), $reporterUuid, $targetId,
            $reason, $reason, 0, 0
        );
        // No deal record backs this one: staff must investigate.
        $evidence["verified"] = false;
        return $evidence;
    }

    private function requireStaff(CommandSender $sender) : bool{
        if(!$sender->hasPermission("originalnetwork.admin")){
            $sender->sendMessage("§cOnly staff can use that part of /report.");
            return false;
        }
        return true;
    }

    private function list(CommandSender $sender, ReportService $reports, string $status) : bool{
        if(!$this->requireStaff($sender)){ return true; }
        if(!in_array($status, ["open", "upheld", "dismissed"], true)){ $status = "open"; }
        $list = $reports->listReports($status);
        $sender->sendMessage("§6REPORTS §8» §f" . count($list) . " " . $status . " §7(" . $reports->openCount() . " open total)");
        if($list === []){
            $sender->sendMessage("§7No " . $status . " reports.");
            return true;
        }
        foreach($list as $r){
            $sender->sendMessage("§f#" . (int)$r["id"] . " §7" . date("d M H:i", (int)$r["at"]) . " §f" . (string)$r["reporterName"] . " §7→ §f" . (string)$r["targetName"] . " §8(" . (string)($r["evidenceStrength"] ?? "?") . " evidence) §7— " . (string)$r["reason"]);
        }
        $sender->sendMessage("§7View one: §f/report view <id>");
        return true;
    }

    private function view(CommandSender $sender, ReportService $reports, int $id) : bool{
        if(!$this->requireStaff($sender)){ return true; }
        $r = $reports->getReport($id);
        if($r === null){
            $sender->sendMessage("§cNo report #" . $id . ".");
            return true;
        }
        $ev = is_array($r["evidence"] ?? null) ? $r["evidence"] : [];
        $sender->sendMessage("§6REPORT #" . $id . " §8» §f" . (string)$r["reporterName"] . " §7→ §f" . (string)$r["targetName"] . " §8| " . (string)$r["status"] . " | evidence: " . (string)($r["evidenceStrength"] ?? "?"));
        $sender->sendMessage("§7Reason: §f" . (string)$r["reason"]);
        $sender->sendMessage("§7Evidence: source §f" . (string)($ev["source"] ?? "?") . " §7| deal §f#" . (int)($ev["deal_id"] ?? 0) . " §7| offered §f" . (string)($ev["offered"] ?? "?") . " §7| actual §f" . (string)($ev["actual"] ?? "?") . " §7| at §f" . date("d M Y H:i", (int)($ev["at"] ?? 0)));
        if(($r["status"] ?? "") !== "open"){
            $sender->sendMessage("§7Resolved by §f" . (string)($r["resolvedBy"] ?? "?") . "§7: " . (string)($r["resolution"] ?? ""));
        }else{
            $sender->sendMessage("§7Resolve: §f/report resolve " . $id . " upheld §7or §f/report resolve " . $id . " dismissed [false]");
        }
        return true;
    }

    private function resolve(CommandSender $sender, ReportService $reports, int $id, string $outcome, bool $falseReport) : bool{
        if(!$this->requireStaff($sender)){ return true; }
        if(!in_array($outcome, ["upheld", "dismissed"], true)){
            $sender->sendMessage("§cUsage: /report resolve <id> upheld|dismissed [false] — add §ffalse§c only when the report was a deliberate false accusation.");
            return true;
        }
        if(!$reports->resolve($id, $sender->getName(), $outcome, $falseReport)){
            $sender->sendMessage("§cCould not resolve report #" . $id . " (does not exist, or already resolved).");
            return true;
        }
        $sender->sendMessage("§aReport #" . $id . " resolved: §f" . $outcome . ($falseReport ? " (false report — reporter penalised)" : "") . "§a.");
        return true;
    }
}
