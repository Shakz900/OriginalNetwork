<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class MoneyCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("money", "View your wallet or pay another player", "/money [pay <player> <amount>]");
        $this->setAliases(["balance", "pay", "bal"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(strtolower($commandLabel) === "pay"){ $args = array_merge(["pay"], $args); }
        $sub = strtolower($args[0] ?? "balance");
        if($sub === "balance" || $sub === "wallet"){
            if(!$sender instanceof Player){ $sender->sendMessage("This command is player-only."); return true; }
            $this->plugin->getEconomy()->showBalance($sender);
            return true;
        }
        if($sub === "pay"){
            if(!$sender instanceof Player){ $sender->sendMessage("This command is player-only."); return true; }
            if(count($args) < 3 || !ctype_digit($args[2])){
                $sender->sendMessage("§cUsage: /money pay <online-player> <whole-number-amount>"); return true;
            }
            $target = $this->plugin->getServer()->getPlayerExact($args[1]);
            if($target === null){ $sender->sendMessage("§cThat player must be online."); return true; }
            $this->plugin->getEconomy()->transfer($sender, $target, (int)$args[2]);
            return true;
        }
        $sender->sendMessage("§cUsage: /money [balance|pay <player> <amount>]");
        return true;
    }
}
