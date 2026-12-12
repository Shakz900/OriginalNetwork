<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class PracticeCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("practice", "Bot duels, derp PvP, team battles and Practice matchmaking", "/practice <bot|derp|team|ranked|unranked|leave|status|top|party>");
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
                // Optional team size: /practice team <difficulty> [5|6].
                // 10v10 is not available in the bot arena (see
                // TeamSizeRules) — the service refuses it with a reason.
                $teamSize = (int) ($args[2] ?? \Network\Core\Bots\TeamSizeRules::DEFAULT_TEAM_SIZE);
                $this->plugin->getBotTeamMatches()->start($sender, $difficulty, $teamSize);
                return true;
            case "party":
                // Parties live in PartyCommand (/party); /practice party
                // is the same command under the practice umbrella.
                (new PartyCommand($this->plugin))->execute($sender, "party", array_slice($args, 1));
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
            case "top":
                // Leaderboard: per-kit, overall across kits, and the
                // sender's own placement. Unknown kits are named as
                // unknown (with the real kit list), not shown as empty.
                $db = $this->plugin->getDatabase();
                $kit = strtolower($args[1] ?? "nodebuff");
                if($kit === "overall" || $kit === "all"){
                    $rows = $db->getPracticeLeaderboardOverall(10);
                    if($rows === []){
                        $sender->sendMessage("§bPractice Top §7| §fNo ranked results yet — play a ranked duel first.");
                        return true;
                    }
                    $sender->sendMessage("§b§lPRACTICE TOP §r§7— overall (games-weighted, min 3 games)");
                    foreach($rows as $place => $row){
                        $sender->sendMessage("§e#" . ($place + 1) . " §f" . $row["name"] . " §7— §b" . $row["rating"] . " Elo §8| §a" . $row["wins"] . "W §c" . $row["losses"] . "L §7(" . $row["kits"] . " kits, best streak " . $row["best_streak"] . ")");
                    }
                    return true;
                }
                $knownKits = $db->getPracticeKits();
                if($knownKits !== [] && !in_array($kit, $knownKits, true)){
                    $sender->sendMessage("§cUnknown kit §f" . $kit . "§c. Kits with ranked results: §f" . implode(", ", $knownKits) . "§c — or §f/practice top overall§c.");
                    return true;
                }
                $rows = $db->getPracticeLeaderboard($kit, 10);
                if($rows === []){
                    $sender->sendMessage("§bPractice Top §7| §fNo ranked results for kit §e" . $kit . " §fyet — play a ranked duel first.");
                    return true;
                }
                $sender->sendMessage("§b§lPRACTICE TOP §r§7— " . $kit);
                foreach($rows as $place => $row){
                    $sender->sendMessage("§e#" . ($place + 1) . " §f" . $row["name"] . " §7— §b" . $row["rating"] . " Elo §8| §a" . $row["wins"] . "W §c" . $row["losses"] . "L §7(best streak " . $row["best_streak"] . ")");
                }
                $mine = $db->getPracticeRank($sender->getUniqueId()->toString(), $kit);
                $sender->sendMessage($mine !== null
                    ? "§7You: §e#" . $mine["place"] . "§7 of " . $mine["total"] . " — §b" . $mine["rating"] . " Elo §8| §a" . $mine["wins"] . "W §c" . $mine["losses"] . "L"
                    : "§7You are unranked in " . $kit . " — play a ranked duel to place.");
                return true;
            case "status":
                $sender->sendMessage("§bPractice §7| §fSolo bot duels and 5v5/6v6 team battles are ready.");
                $sender->sendMessage("§7Use §f/practice bot <difficulty> §7for 1v1, §f/practice derp <difficulty> §7for tight-trap PvP, or §f/practice team <difficulty> [5|6] §7for team battles.");
                $sender->sendMessage("§7Use §f/practice bot stop §7or §f/practice team stop §7to leave. Parties: §f/party create §7then §f/party queue§7 (unranked, same-size party vs party).");
                return true;
            default:
                $sender->sendMessage("§cUsage: /practice <bot|derp|team|ranked|unranked|leave|status|top [kit]|party ...>");
                return true;
        }
    }
}
