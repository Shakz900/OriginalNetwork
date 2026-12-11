<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /stronghold (alias /sh) — the 3 wiki strongholds (Infernal / Frozen /
 * Abyssal), separate from the 4 outpost points. /stronghold loot collects
 * the controlling faction's replenishing loot-room chest (2-hour refill).
 * Registered in Main.php.
 */
final class StrongholdCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("stronghold", "Show stronghold status or collect loot-room loot", "/stronghold [loot]");
        $this->setAliases(["sh"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        $strongholds = $this->plugin->getFactionStrongholds();
        if(strtolower((string)($args[0] ?? "")) === "loot"){
            if(!$sender instanceof Player){
                $sender->sendMessage("§cOnly players can collect stronghold loot.");
                return true;
            }
            $reason = null;
            $loot = $strongholds->collectLoot($sender, $reason);
            if($loot === []){
                $sender->sendMessage("§c" . ($reason ?? "No loot available."));
                return true;
            }
            $sender->sendMessage("§6§lSTRONGHOLD LOOT §r§aCollected: §f" . implode("§7, §f", $loot) . "§a. The chest refills in 2 hours.");
            return true;
        }
        if($sender instanceof Player){
            $strongholds->show($sender);
            return true;
        }
        $sender->sendMessage("Strongholds: Infernal, Frozen, Abyssal. See /stronghold in-game.");
        return true;
    }
}
