<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class PracticeCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("practice", "Bot duels, derp PvP, team battles and Practice matchmaking", "/practice <bot|derp|team|ranked|unranked|leave|status>");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }

        $subcommand = strtolower($args[0] ?? "status");
        switch($subcommand){
            case "bot":
            case "solo":
                $difficulty = strtolower($args[1] ?? (string) $this->plugin->getConfig()->getNested("bots.default-difficulty", "casual"));
                if($difficulty === "stop" || $difficulty === "leave"){
                    $this->plugin->getBotMatches()->stop($sender);
                    return true;
                }
                $this->plugin->getBotMatches()->start($sender, $difficulty);
                return true;
            case "derp":
                $difficulty = strtolower($args[1] ?? (string) $this->plugin->getConfig()->getNested("bots.default-difficulty", "casual"));
                if($difficulty === "stop" || $difficulty === "leave"){
                    $this->plugin->getBotMatches()->stop($sender);
                    return true;
                }
                $this->plugin->getBotMatches()->start($sender, $difficulty, true);
                return true;
            case "team":
                $difficulty = strtolower($args[1] ?? (string) $this->plugin->getConfig()->getNested("bots.default-difficulty", "casual"));
                if($difficulty === "stop" || $difficulty === "leave"){
                    $this->plugin->getBotTeamMatches()->stop($sender);
                    return true;
                }
                $this->plugin->getBotTeamMatches()->start($sender, $difficulty);
                return true;
            case "ranked":
                $this->plugin->getPracticeMatches()->queue($sender, true);
                return true;
            case "unranked":
                $this->plugin->getPracticeMatches()->queue($sender, false);
                return true;
            case "leave":
                if($this->plugin->getBotTeamMatches()->isBusy($sender)){
                    $this->plugin->getBotTeamMatches()->stop($sender);
                }elseif($this->plugin->getBotMatches()->isBusy($sender)){
                    $this->plugin->getBotMatches()->stop($sender);
                }else{
                    $this->plugin->getPracticeMatches()->leave($sender);
                }
                return true;
            case "status":
                $sender->sendMessage("§bPractice §7| §fSolo bot duels and 5v5 team battles are ready.");
                $sender->sendMessage("§7Use §f/practice bot <difficulty> §7for 1v1, §f/practice derp <difficulty> §7for tight-trap PvP, or §f/practice team <difficulty> §7for 5v5.");
                $sender->sendMessage("§7Use §f/practice bot stop §7or §f/practice team stop §7to leave.");
                return true;
            default:
                $sender->sendMessage("§cUsage: /practice <bot|derp|team|ranked|unranked|leave|status>");
                return true;
        }
    }
}
