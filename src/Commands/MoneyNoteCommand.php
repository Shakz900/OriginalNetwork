<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /moneynote <amount> — withdraw balance into a tradeable money note.
 * /moneynote deposit — deposit the held note back into your wallet.
 * Right-clicking a note does the same as deposit.
 */
final class MoneyNoteCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("moneynote", "Withdraw balance into a money note, or deposit one", "/moneynote <amount>|deposit");
        $this->setAliases(["banknote", "note"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){ $sender->sendMessage("This command can only be used in-game."); return true; }
        $notes = $this->plugin->getMoneyNotes();
        if($notes === null){ $sender->sendMessage("§cMoney notes are not ready yet."); return true; }
        $sub = strtolower((string)($args[0] ?? ""));
        if($sub === "deposit"){
            $notes->deposit($this->plugin, $sender);
            return true;
        }
        $amount = (int)($args[0] ?? 0);
        if($amount < 1){
            $sender->sendMessage("§cUsage: /moneynote <amount> — or /moneynote deposit with a note in hand.");
            return true;
        }
        $notes->withdraw($this->plugin, $sender, $amount);
        return true;
    }
}
