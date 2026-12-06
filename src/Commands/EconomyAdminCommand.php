<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;

final class EconomyAdminCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("economy", "Administer player cash balances", "/economy <give|take|set> <online-player> <amount>");
        $this->setAliases(["eco"]);
        $this->setPermission("originalnetwork.admin");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        $type = strtolower($args[0] ?? "");
        if(!in_array($type, ["give", "take", "set"], true) || count($args) < 3 || !ctype_digit($args[2])){
            $sender->sendMessage("§cUsage: /eco <give|take|set> <online-player> <amount>");
            return true;
        }
        $target = $this->plugin->getServer()->getPlayerExact($args[1]);
        if($target === null){ $sender->sendMessage("§cThat player must be online."); return true; }
        $amount = (int)$args[2];
        if(!$this->plugin->getEconomy()->administer($type, $target, $amount, $sender->getName())){
            $sender->sendMessage("§cInvalid economy adjustment.");
            return true;
        }
        $sender->sendMessage("§a" . ucfirst($type) . " adjustment applied to " . $target->getName() . ".");
        return true;
    }
}
