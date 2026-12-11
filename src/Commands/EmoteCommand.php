<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /emote — chat emotes, rank-gated (see EmoteService: higher ranks
 * unlock more of the 50 emotes).
 * /emote list — list the emotes your rank unlocks
 * /emote <name> — perform an emote in your world
 */
final class EmoteCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("emote", "Perform a chat emote", "/emote <name|list>");
        $this->setAliases(["emotes"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $emotes = $this->plugin->getEmotes();
        $action = strtolower((string)($args[0] ?? "list"));
        if($action === "list" || $action === ""){
            $emotes->listEmotes($sender);
            return true;
        }
        $emotes->perform($sender, $action);
        return true;
    }
}
