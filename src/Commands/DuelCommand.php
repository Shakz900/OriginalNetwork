<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /duel — challenge another player to a NoDebuff duel in the practice arenas.
 * Registered in Main.php.
 *
 * /duel <player> [wager] — send a challenge
 * /duel accept [player] — accept a pending challenge
 * /duel deny [player] — decline a pending challenge
 * /duel cancel — withdraw your outgoing challenge
 * /duel spectate [player|leave] — teleport above a live duel to watch it
 */
final class DuelCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("duel", "Challenge a player to a duel", "/duel <player> [wager]|accept|deny|cancel|spectate [player|leave]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $duels = $this->plugin->getDuels();
        $action = strtolower((string)($args[0] ?? ""));
        if($action === "accept"){
            $duels->accept($sender, (string)($args[1] ?? ""));
            return true;
        }
        if($action === "deny" || $action === "decline"){
            $duels->deny($sender, (string)($args[1] ?? ""));
            return true;
        }
        if($action === "cancel"){
            $duels->cancel($sender);
            return true;
        }
        if($action === "spectate"){
            $duels->spectate($sender, (string)($args[1] ?? ""));
            return true;
        }
        if($action === ""){
            $sender->sendMessage("§cUsage: /duel <player> [wager] — or /duel accept|deny|cancel|spectate.");
            return true;
        }
        $wager = 0;
        if(isset($args[1])){
            $parsed = \Network\Core\Economy\AuctionHouseService::parsePrice((string)$args[1]);
            if($parsed === null){
                $sender->sendMessage("§cWager must be a number (k/m/b suffixes work, e.g. 10k).");
                return true;
            }
            $wager = $parsed;
        }
        $duels->challenge($sender, (string)$args[0], $wager);
        return true;
    }
}
