<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\VoteService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /vote — Vote rewards (wiki Getting Started page, chunk 2).
 * /vote fund claims the one-time $100,000 Startup Fund (no voting
 * required — wiki). /vote claim is the daily-vote claim: it is BLOCKED,
 * not faked — voting happens on CosmicPE's vote site and there is no
 * vote-verification API for this server, so no daily vote reward can be
 * verified or paid. The command says so instead of inventing rewards.
 */
final class VoteCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("vote", "Vote rewards and Startup Fund", "/vote [fund|claim]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $votes = $this->plugin->getVotes();
        if($votes === null){
            $sender->sendMessage("§cVote rewards are not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? ""));
        if($sub === "fund"){
            $uuid = $sender->getUniqueId()->toString();
            if($votes->hasClaimedFund($uuid)){
                $sender->sendMessage("§eYou have already claimed your $100,000 Startup Fund.");
                return true;
            }
            if(!$votes->claimFund($uuid)){
                $sender->sendMessage("§cThe Startup Fund could not be claimed.");
                return true;
            }
            $this->plugin->getEconomy()->credit($uuid, VoteService::STARTUP_FUND, "Startup Fund");
            $sender->sendMessage("§a§lVOTE §r§aYou claimed the §f$100,000 Startup Fund§a. Welcome to the network!");
            return true;
        }
        if($sub === "claim"){
            $sender->sendMessage("§e§lVOTE §r§eDaily vote rewards cannot be verified yet: voting happens on CosmicPE's vote site and this server has no vote-verification API. No reward has been given — ask an admin about setting up vote verification.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();
        $sender->sendMessage("§a§lVOTE §r§7— §f/vote fund §7claims your one-time §a$100,000 Startup Fund §7(" . ($votes->hasClaimedFund($uuid) ? "§calready claimed§7" : "§aavailable§7") . "). §f/vote claim §7is the daily-vote claim (verification not set up yet — see /vote claim).");
        return true;
    }
}
