<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\DailyChallengeRules;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /daily + /challenges — Daily Challenges (wiki: Quests & Challenges).
 *
 * - /daily — today's 5 challenges, your scores and the top 3.
 * - /daily top <challenge> — leaderboard for one challenge.
 * - /daily claim — claim all unclaimed top-3 rewards.
 * - /daily rewards — what each place pays.
 */
final class DailyChallengeCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("daily", "Daily Challenges — global tasks, top 3 rewarded", "/daily [top <challenge> | claim | rewards]");
        $this->setAliases(["challenges"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "claim"){
            $claimed = $this->plugin->getDailyChallenges()->claimRewards($sender);
            if($claimed === 0){
                $sender->sendMessage("§6DAILY CHALLENGES §8» §fYou have no unclaimed rewards. Finish in the top 3 of a challenge to earn one.");
            }
            return true;
        }
        if($sub === "rewards"){
            $sender->sendMessage("§6§lDAILY CHALLENGE REWARDS §r§8» §ftop 3 per challenge, paid at day end");
            foreach(DailyChallengeRules::REWARDS as $place => $entry){
                $sender->sendMessage(
                    "  §e#" . $place . " §8— §f" . number_format($entry["xp"]) . " XP §8| §a$" . number_format($entry["money"])
                    . " §8| §d" . $entry["legendary_vouchers"] . " Legendary vouchers"
                    . ($entry["godly_vouchers"] > 0 ? " §8| §5" . $entry["godly_vouchers"] . " Godly voucher" : "")
                    . " §8| §6" . $entry["faction_points"] . " faction pts §8| §e1 " . ucfirst((string)$entry["crate_key"]) . " Key"
                );
            }
            return true;
        }
        if($sub === "top"){
            return $this->showTop($sender, strtolower($args[1] ?? ""));
        }
        $this->plugin->getDailyChallenges()->showDaily($sender);
        return true;
    }

    private function showTop(Player $player, string $challengeId) : bool{
        $challenges = $this->plugin->getDailyChallenges()->todayChallenges();
        if($challengeId === "" || !in_array($challengeId, $challenges, true)){
            $player->sendMessage("§6DAILY CHALLENGES §8» §ftoday's challenges: §e" . implode(", ", $challenges));
            $player->sendMessage("§7Usage: §e/daily top <challenge>");
            return true;
        }
        $definition = DailyChallengeRules::CATALOG[$challengeId];
        $player->sendMessage("§6§l" . strtoupper($definition["name"]) . " §r§8» §f" . $definition["description"]);
        $top = $this->plugin->getDailyChallenges()->top($challengeId, 10);
        if($top === []){
            $player->sendMessage("§7No scores yet today.");
            return true;
        }
        foreach($top as $index => $entry){
            $player->sendMessage("  §e#" . ($index + 1) . " §f" . $entry["name"] . " §8— §f" . DailyChallengeRules::displayScore($challengeId, (int)$entry["score"]));
        }
        return true;
    }
}
