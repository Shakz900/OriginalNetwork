<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\ShopCatalog;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * /sell hand | /sell all.
 * Wiki sell-price buff: the catalog sell price is multiplied by 1.05 and
 * rounded down per item, then multiplied by the stack count.
 */
final class SellCommand extends Command{

    public const SELL_BUFF = 1.05;

    public function __construct(private Main $plugin){
        parent::__construct("sell", "Sell items for money at the shop sell price (+5%)", "/sell <hand|all>");
        $this->setPermission("originalnetwork.command");
    }

    /** Buffed per-item sell price: floor(catalog sell price * 1.05). */
    public static function buffedSellPrice(int $baseSellPrice) : int{
        return (int)floor($baseSellPrice * self::SELL_BUFF);
    }

    /**
     * Per-item sell price for a player: the wiki +5% /sell buff, x Frozen
     * +10% on Emerald/Gold/Iron Block (wiki: Stronghold), x Heroic +5%
     * (wiki: Player Ranks). $itemId is the ShopCatalog id.
     */
    public function unitPriceFor(Player $player, int $baseSellPrice, string $itemId) : int{
        $rank = $this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        return \Network\Core\Gear\CosmicBuffResolver::sellUnitPrice(
            $baseSellPrice,
            self::SELL_BUFF,
            $this->plugin->getFactionStrongholds()->sellBoostPercent($player, $itemId) > 0,
            \Network\Core\Player\RankService::sellMultiplier($rank) > 1.0
        );
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $mode = strtolower($args[0] ?? "hand");
        if($mode === "all"){
            $this->sellAll($sender);
            return true;
        }
        if($mode === "hand"){
            $this->sellHand($sender);
            return true;
        }
        $sender->sendMessage("§cUsage: /sell <hand|all>");
        return true;
    }

    private function sellHand(Player $player) : void{
        $inventory = $player->getInventory();
        $held = $inventory->getItemInHand();
        if($held->isNull()){
            $player->sendMessage("§cHold an item to sell it.");
            return;
        }
        $id = ShopCatalog::find($held);
        $entry = $id !== null ? ShopCatalog::get($id) : null;
        $sell = $entry !== null ? (int)($entry["sell"] ?? 0) : 0;
        if($id === null || $entry === null || $sell <= 0){
            $player->sendMessage("§cThat item cannot be sold.");
            return;
        }
        $count = $held->getCount();
        $payout = $this->unitPriceFor($player, $sell, (string)$id) * $count;
        $inventory->setItemInHand(VanillaItems::AIR());
        if(!$this->plugin->getEconomy()->adjustWallet($player, $payout, "Sell: " . $entry["label"] . " x" . $count)){
            $inventory->setItemInHand($held);
            $player->sendMessage("§cSale could not be saved. Your items were returned.");
            return;
        }
        $player->sendMessage("§aSold " . $count . "x " . $entry["label"] . " for $" . number_format($payout) . ".");
    }

    private function sellAll(Player $player) : void{
        $inventory = $player->getInventory();
        $sold = [];
        $total = 0;
        foreach($inventory->getContents() as $slot => $item){
            if($item->isNull()){
                continue;
            }
            $id = ShopCatalog::find($item);
            $entry = $id !== null ? ShopCatalog::get($id) : null;
            $sell = $entry !== null ? (int)($entry["sell"] ?? 0) : 0;
            if($id === null || $entry === null || $sell <= 0){
                continue;
            }
            $count = $item->getCount();
            $total += $this->unitPriceFor($player, $sell, (string)$id) * $count;
            $sold[$slot] = ["item" => $item, "label" => (string)$entry["label"], "count" => $count];
        }
        if($sold === [] || $total <= 0){
            $player->sendMessage("§cYou have no sellable items in your inventory.");
            return;
        }
        foreach(array_keys($sold) as $slot){
            $inventory->setItem($slot, VanillaItems::AIR());
        }
        if(!$this->plugin->getEconomy()->adjustWallet($player, $total, "Sell all (" . count($sold) . " stacks)")){
            foreach($sold as $slot => $row){
                $inventory->setItem($slot, $row["item"]);
            }
            $player->sendMessage("§cSale could not be saved. Your items were returned.");
            return;
        }
        $player->sendMessage("§aSold " . count($sold) . " stack(s) for $" . number_format($total) . ".");
    }
}
