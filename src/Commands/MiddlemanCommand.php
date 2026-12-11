<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\MiddlemanService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /middleman — vouched middlemen for escrow deals.
 *
 * A middleman never holds anything directly: money/items stay locked
 * in the real escrow state machine and are released only by the agreed
 * outcome. The middleman is the trusted third party both sides agree
 * to. Vouched status is earned (unified rep 70+ plus completed
 * middleman deals), never claimed — see MiddlemanService and
 * docs/MIDDLEMEN-2026-12-11.md for the tier ladder.
 *
 *   /middleman list [minTier]        — vouched middlemen, best first
 *   /middleman status [player]       — tier / cap / deals / disputes
 *   /middleman progress              — your own ladder progress
 *   /middleman propose <dealId> <player> — propose a middleman for an escrow deal
 *   /middleman accept <dealId>       — agree to the proposed middleman (both parties must)
 *   /middleman info <dealId>         — who is middlemanning a deal
 *
 * Wiring: Main must construct the service and expose getMiddlemen()
 * (snippet in docs/MIDDLEMEN-2026-12-11.md). Until then this command
 * reports "not ready yet" instead of crashing.
 */
final class MiddlemanCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("middleman", "Vouched middlemen for escrow deals", "/middleman [list|status|progress|propose|accept|info]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        $service = $this->plugin->getMiddlemen();
        if($service === null){
            $sender->sendMessage("§cThe middleman service is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? "list"));
        // Read-only lookups work from console so staff can see who is
        // vouched without joining in-game. Anything that acts as a
        // party (status of someone else is fine, but propose/accept
        // need the sender's own identity) stays player-only below.
        if($sub === "info"){
            $dealId = (int)($args[1] ?? 0);
            $link = $dealId > 0 ? $service->dealLink($dealId) : null;
            if($link === null){
                $sender->sendMessage("§7Deal #" . $dealId . " has no middleman.");
                return true;
            }
            $sender->sendMessage("§6MIDDLEMAN §8» §f" . (string)$link["middleman_name"] . " §8| §7deal #" . $dealId . " §8| §7$" . number_format((int)$link["value"]) . " §8| §7" . (string)$link["status"]
                . " §8| §7vouched for this deal: " . ($service->hasVouchedMiddleman($dealId) ? "§aYES" : "§eNO"));
            return true;
        }
        if($sub === "list"){
            $minTier = max(0, min(3, (int)($args[1] ?? 1)));
            $candidates = [];
            foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
                $id = $online->getUniqueId()->toString();
                $candidates[$id] = ["name" => $online->getName(), "unified_score" => $this->plugin->unifiedReputationScore($id), "is_ai" => false];
            }
            return $this->sendList($sender, $service, $candidates, $minTier);
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThat part of /middleman can only be used in-game. Console can use: /middleman list|info.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();

        if($sub === "status"){
            $target = $sender;
            $requested = (string)($args[1] ?? "");
            if($requested !== ""){
                foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
                    if(strcasecmp($online->getName(), $requested) === 0){ $target = $online; break; }
                }
            }
            $score = $this->plugin->unifiedReputationScore($target->getUniqueId()->toString());
            $sender->sendMessage($service->middlemanStatusLine($target->getUniqueId()->toString(), $score));
            $sender->sendMessage($service->middlemanProgressLine($target->getUniqueId()->toString()));
            return true;
        }
        if($sub === "progress"){
            $score = $this->plugin->unifiedReputationScore($uuid);
            $sender->sendMessage($service->middlemanStatusLine($uuid, $score));
            $sender->sendMessage($service->middlemanProgressLine($uuid));
            return true;
        }
        if($sub === "propose"){
            $dealId = (int)($args[1] ?? 0);
            $mmName = (string)($args[2] ?? "");
            if($dealId <= 0 || $mmName === ""){
                $sender->sendMessage("§cUsage: /middleman propose <escrow deal id> <player>");
                return true;
            }
            $deal = $this->plugin->getEscrow()->store()->getDeal($dealId);
            if($deal === null){
                $sender->sendMessage("§cNo escrow deal #" . $dealId . ".");
                return true;
            }
            $mm = null;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
                if(strcasecmp($online->getName(), $mmName) === 0){ $mm = $online; break; }
            }
            if($mm === null){
                $sender->sendMessage("§c" . $mmName . " is not online right now.");
                return true;
            }
            $creator = (string)($deal["creator_uuid"] ?? "");
            $counter = (string)($deal["counterparty_uuid"] ?? "");
            if($uuid !== $creator && $uuid !== $counter){
                $sender->sendMessage("§cOnly a party to deal #" . $dealId . " can propose its middleman.");
                return true;
            }
            $value = (int)(\Network\Core\Economy\EscrowDeal::moneyOf(\Network\Core\Economy\EscrowDeal::assetsOf($deal["creator"] ?? []))
                + \Network\Core\Economy\EscrowDeal::moneyOf(\Network\Core\Economy\EscrowDeal::assetsOf($deal["counterparty"] ?? [])));
            $mmUuid = $mm->getUniqueId()->toString();
            [$ok, $reason] = $service->proposeDeal($dealId, $mmUuid, $mm->getName(), $creator, $counter === "" ? $uuid : $counter, $value,
                $this->plugin->unifiedReputationScore($mmUuid));
            $sender->sendMessage(($ok ? "§a" : "§c") . $reason);
            if($ok){
                $mm->sendMessage("§6§lMIDDLEMAN §r§f" . $sender->getName() . " §7proposed you as middleman for escrow #" . $dealId . " (§f$" . number_format($value) . "§7). Both parties must accept with §f/middleman accept " . $dealId . "§7.");
            }
            return true;
        }
        if($sub === "accept"){
            $dealId = (int)($args[1] ?? 0);
            if($dealId <= 0){
                $sender->sendMessage("§cUsage: /middleman accept <escrow deal id>");
                return true;
            }
            [$ok, $reason] = $service->acceptByParty($dealId, $uuid);
            $sender->sendMessage(($ok ? "§a" : "§c") . $reason);
            return true;
        }
        // list (default) — handled at the top of execute() so console
        // can use it too; reaching here means an unknown subcommand.
        $sender->sendMessage("§cUnknown /middleman subcommand. Usage: /middleman [list|status|progress|propose|accept|info]");
        return true;
    }

    private function sendList(CommandSender $sender, MiddlemanService $service, array $candidates, int $minTier) : bool{
        $found = $service->findMiddlemen($candidates, $minTier);
        $sender->sendMessage("§6§lMIDDLEMEN §r§7— tier " . $minTier . "+, best first. New middlemen start at $5,000 cap and earn bigger caps by completing deals (§f/middleman progress§7).");
        if($found === []){
            $sender->sendMessage("§7No middlemen at tier " . $minTier . "+ online right now.");
            return true;
        }
        foreach($found as $entry){
            $sender->sendMessage("§f" . (string)$entry["name"] . " §8| §eTier " . (int)$entry["tier"] . " " . (string)$entry["tier_name"]
                . " §8| §7cap §f$" . number_format((int)$entry["cap"]) . " §8| §a" . (int)$entry["completed"] . " completed §8| §7trust §f" . (int)$entry["trust"]
                . ($entry["vouched"] ? " §8| §aVOUCHED" : ""));
        }
        return true;
    }
}
