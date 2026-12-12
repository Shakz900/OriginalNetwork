<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /withdrawsouls <amount> — withdraw harvested souls from the item in
 * hand (a Soul Tracker, or gear carrying one) as a Soul Gem.
 * /splitsouls <amount> — split a Soul Gem into a second gem of $amount.
 * Both are wiki commands (Utility Items: Soul Tracker / Soul Gem).
 */
final class SoulCommand extends Command{
    public function __construct(private Main $plugin, private string $mode){
        if($mode === "split"){
            parent::__construct("splitsouls", "Split a Soul Gem into a second gem", "/splitsouls <amount>");
        }else{
            parent::__construct("withdrawsouls", "Withdraw harvested souls from a Soul Tracker as a Soul Gem", "/withdrawsouls <amount>");
        }
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){ $sender->sendMessage("This command can only be used in-game."); return true; }
        $ces = $this->plugin->getCosmicEnchantService();
        if($ces === null){ $sender->sendMessage("§cEnchantments are not ready yet."); return true; }
        $amount = (int)($args[0] ?? 0);
        if($amount < 1){ $sender->sendMessage("§cUsage: /" . $this->getName() . " <amount>"); return true; }
        if($this->mode === "split"){
            $ces->splitSouls($sender, $amount);
        }else{
            $ces->withdrawSouls($sender, $amount);
        }
        return true;
    }
}
