<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\QuestService;
use Network\Core\Player\RankService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /rank — show your rank, its perks and your rank-quest progress.
 * /rank claim — promote to the next rank once the rank quest is complete.
 * /rank <player> is not supported: ranks are per-account and not
 * transferable (wiki), and there is no admin rank command yet.
 */
final class RankCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("rank", "Show your rank and rank-quest progress", "/rank [claim]");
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
        $uuid = $sender->getUniqueId()->toString();
        $ranks = $this->plugin->getRanks();
        $quests = $this->plugin->getQuests();
        $rank = $ranks->getRank($uuid);

        if(strtolower($args[0] ?? "") === "claim"){
            $next = RankService::nextRank($rank);
            if($next === null){
                $sender->sendMessage("§6RANK §8» §fYou already hold the highest rank, §bInterstellar§f.");
                return true;
            }
            $progress = $ranks->getRankQuestProgress($uuid);
            if(!RankService::rankQuestComplete($rank, $progress)){
                $sender->sendMessage("§cYour rank quest is not complete yet. Run §f/rank §cto see what is left.");
                return true;
            }
            $promoted = $ranks->promote($uuid);
            if($promoted === null){
                $sender->sendMessage("§cCould not promote your rank.");
                return true;
            }
            $sender->sendMessage("§6§lRANK UP! §r§fYou are now §b" . RankService::displayName($promoted) . "§f! Run §e/reclaim §fto collect your new rank rewards.");
            return true;
        }

        $limits = RankService::rankLimits($rank);
        $sender->sendMessage("§6§lRANK §r§8» §fYour rank: §b" . RankService::displayName($rank) . " §8(Tier " . RankService::tier($rank) . ")");
        $sender->sendMessage("§7Daily quests: §f" . RankService::questsPerRank($rank) . " §8| §7Quest Tokens: §e" . $quests->tokens($uuid) . " §8| §7/reclaim: " . ($ranks->canReclaim($uuid) ? "§aREADY" : "§7claimed"));
        $sender->sendMessage("§7Perks: §f/pv 1-" . $limits["pv"] . " §8· §f" . $limits["ah_listings"] . " /ah listings §8· §f" . $limits["ah_tax"] . "% /ah tax §8· §f" . $limits["filters"] . " /filters §8· §f" . $limits["homes"] . " /homes §8· §f" . $limits["emotes"] . " /emotes");

        $next = RankService::nextRank($rank);
        if($next === null){
            $sender->sendMessage("§7You hold the highest rank. §e/quests §7still earns Quest Tokens every day.");
            return true;
        }
        $objectives = RankService::rankQuest($rank);
        $progress = $ranks->getRankQuestProgress($uuid);
        $sender->sendMessage("§7Rank quest for §b" . RankService::displayName($next) . "§7 (PLUGIN DEFAULT objectives — the wiki confirms rank quests exist but does not list them):");
        foreach($objectives as $event => $required){
            $done = (int)($progress[$event] ?? 0);
            $label = match($event){
                QuestService::EVENT_KILL => "enemy faction kills",
                QuestService::EVENT_TINKER => "items tinkered",
                QuestService::EVENT_OUTPOST => "outposts captured",
                default => $event,
            };
            $sender->sendMessage("  " . ($done >= $required ? "§a✔" : "§7•") . " §f" . min($done, $required) . "/" . $required . " " . $label);
        }
        $sender->sendMessage("§7Run §e/rank claim §7when every objective is done.");
        return true;
    }
}
