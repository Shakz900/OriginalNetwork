<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /bah — Black Market Auction House (wiki "AH & Black AH").
 *
 * /bah — browse the live timed auction(s) and bid
 * /bah bid <id> — place the next bid (current + wiki increment)
 * /bah time — when the next batch starts / how long the live auctions have left
 *
 * One to three server-generated items appear every 30 minutes (by the
 * bah_1x/2x/3x milestones); each auction lasts 5 minutes from a $100,000
 * starting bid. Winners claim the item with /ah collect.
 */
final class BlackMarketCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("bah", "Black Market Auction House: bid on rare loot", "/bah [bid <id>|time]");
        $this->setAliases(["blackmarket", "blackah"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $ah = $this->plugin->getAuctionHouse();
        $action = strtolower((string) ($args[0] ?? ""));
        if($action === "" || $action === "browse" || $action === "list"){
            $ah->openBlackMarket($sender);
            return true;
        }
        if($action === "bid"){
            $id = (int) ($args[1] ?? 0);
            if($id <= 0){
                $sender->sendMessage("§cUsage: /bah bid <id> — see ids in /bah.");
                return true;
            }
            $ah->bidBlackMarket($sender, $id);
            return true;
        }
        if($action === "time"){
            if(!$ah->isBahOpen()){
                $sender->sendMessage($ah->bahLockedMessage());
                return true;
            }
            $bm = $ah->getBlackMarket();
            $auctions = $bm->auctions();
            if($auctions === []){
                $next = max(0, $bm->getNextStartAt() - time());
                $sender->sendMessage("§0§lBLACK MARKET §r§eNext auction batch in about §f" . (int) ceil($next / 60) . " minute" . ((int) ceil($next / 60) === 1 ? "" : "s") . "§e.");
            }else{
                foreach($auctions as $auction){
                    $left = max(0, (int) $auction["ends_at"] - time());
                    $sender->sendMessage("§0§lBLACK MARKET §r§eAuction §f#" . (int) $auction["id"] . "§e ends in §f" . $left . "s§e (current bid §f$" . number_format((int) $auction["current_bid"]) . "§e).");
                }
            }
            return true;
        }
        $sender->sendMessage("§cUsage: /bah [bid <id>|time]");
        return true;
    }
}
