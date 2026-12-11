<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/** /well — Stellar /well (chunk 2). /well toss throws the held stone in. */
final class WellCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("well", "Stellar /well", "/well [toss]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $well = $this->plugin->getStellarWell();
        if($well === null){
            $sender->sendMessage("§cThe Stellar Well is not ready yet.");
            return true;
        }
        if(strtolower((string)($args[0] ?? "")) === "toss"){
            $error = $well->toss($sender);
            if($error !== null){ $sender->sendMessage("§c" . $error); }
            return true;
        }
        $well->status($sender);
        return true;
    }
}
