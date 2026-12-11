<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /warp — teleport to a named place that exists on this server.
 * Registered in Main.php.
 * (e.g. new WarpCommand($this)).
 *
 * /warp — list warps
 * /warp <spawn|warzone|practice|lms>
 */
final class WarpCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("warp", "Teleport to a named location", "/warp [name]");
        $this->setAliases(["warps"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $this->plugin->getWarps()->warp($sender, (string)($args[0] ?? ""));
        return true;
    }
}
