<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /arcade — CosmicPE Arcade (chunk 2).
 * /arcade warps to the Arcade. /arcade collect claims pending Arcade
 * rewards (Hardpoint / Destroy the Core / 1v1 wins). /arcade status shows
 * the Hardpoint score and the core's health.
 */
final class ArcadeCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("arcade", "CosmicPE Arcade", "/arcade [collect|status]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $arcade = $this->plugin->getArcade();
        if($arcade === null){
            $sender->sendMessage("§cThe Arcade is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? ""));
        if($sub === "collect"){
            $arcade->collect($sender);
            return true;
        }
        if($sub === "status"){
            $pending = $arcade->pendingRewards($sender->getUniqueId()->toString());
            $sender->sendMessage("§6§lARCADE STATUS");
            $sender->sendMessage("§7Core health: §f" . $arcade->coreHealth() . "§7/500");
            $sender->sendMessage("§7Pending rewards: §f$" . number_format($pending["money"]) . "§7, §f" . number_format($pending["xp"]) . " XP§7, §f" . count($pending["vouchers"]) . " voucher(s) §7— claim with §f/arcade collect");
            $sender->sendMessage("§7Hardpoint: first to 100 points (1 point per 5s of control, zone rotates every 90s). Destroy the Core: 500 health, final blow wins.");
            return true;
        }
        $arcade->sendToArcade($sender);
        return true;
    }
}
