<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /smite — charge the raid creeper egg in hand (wiki Cannoning: "/smite
 * charges the creeper", raising its explosion radius from 4 to 6).
 * Charging is free (the wiki gives no cost). The charged egg is placed
 * with a right-click and its blast breaks ordinary blocks in radius 6
 * (obsidian spared, per wiki) — see CannoningService.
 */
final class SmiteCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("smite", "Charge the Creeper Egg in your hand (radius 4 -> 6)", "/smite");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $this->plugin->getCannoning()->chargeCreeperEgg($sender);
        return true;
    }
}
