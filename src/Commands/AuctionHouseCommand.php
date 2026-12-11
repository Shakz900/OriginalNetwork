<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\AuctionHouseService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /ah — Auction House.
 * Registered in Main.php.
 * (e.g. new AuctionHouseCommand($this)).
 *
 * /ah — browse listings (click to buy)
 * /ah sell <price> — list the item in your hand (10k / 1.5m / 2b suffixes)
 * /ah buy <id> — buy a listing by id
 * /ah cancel <id> — cancel your listing
 * /ah mine — your listings
 * /ah collect — collect items from expired listings
 */
final class AuctionHouseCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("ah", "Auction House: buy and sell items", "/ah [sell|buy|cancel|mine|collect] [args]");
        $this->setAliases(["auctionhouse"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $ah = $this->plugin->getAuctionHouse();
        $action = strtolower((string)($args[0] ?? ""));
        if($action === "" || $action === "browse" || $action === "list"){
            $ah->open($sender);
            return true;
        }
        if($action === "sell"){
            $price = AuctionHouseService::parsePrice((string)($args[1] ?? ""));
            if($price === null){
                $sender->sendMessage("§cUsage: /ah sell <price> — e.g. /ah sell 10k, /ah sell 1.5m, /ah sell 250000.");
                return true;
            }
            $ah->sell($sender, $price);
            return true;
        }
        if($action === "buy"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){
                $sender->sendMessage("§cUsage: /ah buy <listing id> — see ids in /ah.");
                return true;
            }
            $ah->buy($sender, $id);
            return true;
        }
        if($action === "cancel"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){
                $sender->sendMessage("§cUsage: /ah cancel <listing id> — see ids in /ah mine.");
                return true;
            }
            $ah->cancel($sender, $id);
            return true;
        }
        if($action === "mine" || $action === "my" || $action === "listings"){
            $ah->showMine($sender);
            return true;
        }
        if($action === "collect"){
            $ah->collect($sender);
            return true;
        }
        $sender->sendMessage("§cUsage: /ah [sell <price>|buy <id>|cancel <id>|mine|collect]");
        return true;
    }
}
