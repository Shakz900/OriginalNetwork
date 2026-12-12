<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /trade — open a trade with the nearest AI standing next to you.
 * The primary way to trade is right-clicking an AI (TradeInteractListener);
 * this command is the keyboard fallback for the same action.
 */
final class TradeCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("trade", "Trade with the AI standing next to you", "/trade");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $trade = $this->plugin->getTrade();
        if($trade === null){
            $sender->sendMessage("§cTrading is unavailable right now.");
            return true;
        }
        $trade->openNearest($sender);
        return true;
    }
}
