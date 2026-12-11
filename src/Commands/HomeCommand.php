<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /home — personal homes (rank-gated count, see HomeService).
 * /home [name] — teleport to a home (your only home when unnamed)
 * /home set <name> — save your current location as a home
 * /home del <name> — delete a home
 * /home list — list your homes
 * /sethome <name> is an alias for /home set <name>.
 */
final class HomeCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("home", "Teleport to a personal home", "/home [name|set <name>|del <name>|list]");
        $this->setAliases(["homes", "sethome"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $homes = $this->plugin->getHomes();
        if(strtolower($commandLabel) === "sethome"){
            $homes->setHome($sender, (string)($args[0] ?? "home"));
            return true;
        }
        $action = strtolower((string)($args[0] ?? ""));
        if($action === "set"){
            $homes->setHome($sender, (string)($args[1] ?? "home"));
            return true;
        }
        if($action === "del" || $action === "delete" || $action === "remove"){
            $homes->deleteHome($sender, (string)($args[1] ?? ""));
            return true;
        }
        if($action === "list"){
            $homes->listHomes($sender);
            return true;
        }
        $homes->goHome($sender, $action);
        return true;
    }
}
