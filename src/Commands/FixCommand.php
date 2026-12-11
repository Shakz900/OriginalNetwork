<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /fix — repair the held item for money (see FixRules for prices).
 * /fix all — repair every damaged item (wiki: Interstellar rank only,
 * 5-minute cooldown).
 */
final class FixCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("fix", "Repair the item in your hand (/fix all: Interstellar)", "/fix [all]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        if(isset($args[0]) && strtolower((string) $args[0]) === "all"){
            $this->plugin->getFixService()->repairAll($sender);
            return true;
        }
        $this->plugin->getFixService()->repairHeld($sender);
        return true;
    }
}
