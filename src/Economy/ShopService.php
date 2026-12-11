<?php
declare(strict_types=1);
namespace Network\Core\Economy;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Main;
use Network\Core\UI\MenuForm;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
final class ShopService{
    public function __construct(private Main $plugin){
        foreach(array_keys(ShopCatalog::all()) as $id){
            if(ShopCatalog::item($id)===null){throw new \RuntimeException("Shop item is not supported by this server API: ".$id);}
        }
    }
    public function open(Player $player):void{
        $player->sendForm(new MenuForm('§l§6NETWORK SHOP','§7Wallet: §a$'.number_format($this->plugin->getEconomy()->balance($player->getUniqueId()->toString())).'\n§7Buy supplies or sell a supported item stack from your hand.',[
            '§aBuy 16 items','§aBuy 64 items','§cSell held stack','§eBuy spawner','§cBuy TNT','§7Close'
        ],function(Player $p,int $choice):void{
            if($choice===0){$this->openBuy($p,16);}
            elseif($choice===1){$this->openBuy($p,64);}
            elseif($choice===2){$this->sellHeld($p);}
            elseif($choice===3){$this->openSpawnerBuy($p);}
            elseif($choice===4){$this->openTntBuy($p);}
        }));
    }
    private function openBuy(Player $player,int $amount):void{
        $buttons=[];$ids=[];
        foreach(ShopCatalog::all() as $id=>$entry){
            if(($entry['buy'] ?? null) === null){ continue; }
            $buttons[]='§f'.$amount.'x '.$entry['label'].' §8- §a$'.number_format($entry['buy']*$amount);$ids[]=$id;
        }
        $buttons[]='§7Back';
        $player->sendForm(new MenuForm('§l§6BUY SUPPLIES','§7Select a stack. Items are only charged if your inventory can receive the full purchase.',$buttons,function(Player $p,int $choice)use($ids,$amount):void{if(isset($ids[$choice])){$this->buy($p,$ids[$choice],$amount);}else{$this->open($p);}}));
    }
    private function buy(Player $player,string $id,int $amount):void{
        $entry=ShopCatalog::get($id);$item=ShopCatalog::item($id);
        if($entry===null||$item===null||($entry['buy'] ?? null)===null||!in_array($amount,[16,64],true)){return;}
        $cost=(int)$entry['buy']*$amount;$uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$cost){$player->sendMessage('§cNot enough money. Purchase costs $'.number_format($cost).'.');return;}
        $item->setCount($amount);$inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the complete stack before buying. No money was taken.');return;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$cost,'Shop purchase: '.$entry['label'].' x'.$amount)){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. Items were returned and no charge was made.');return;}
        $player->sendMessage('§aPurchased '.$amount.'x '.$entry['label'].' for $'.number_format($cost).'.');
    }
    private function openSpawnerBuy(Player $player):void{
        $buttons=[];$types=[];
        foreach(ShopCatalog::SPAWNER_BUY as $type=>$price){
            $label=$type==='mystery' ? 'Mystery Monster Spawner' : FactionSpawnerService::displayName($type).' Spawner';
            $buttons[]='§f'.$label.' §8- §a$'.number_format($price);$types[]=$type;
        }
        $buttons[]='§7Back';
        $player->sendForm(new MenuForm('§l§6BUY SPAWNER','§7Spawners are sold one at a time. A Mystery spawner is a random type. Place it in claimed land, then §f/f spawner register§7.',$buttons,function(Player $p,int $choice)use($types):void{if(isset($types[$choice])){$this->buySpawner($p,$types[$choice]);}else{$this->open($p);}}));
    }
    /**
     * Buy one spawner. $type is a MOB_TYPES key or "mystery" (random type,
     * $3,000,000 wiki price). Returns false if the type is unknown, the
     * player cannot afford it, or there is no inventory room.
     */
    public function buySpawner(Player $player,string $type):bool{
        $type=strtolower(trim($type));
        $price=ShopCatalog::spawnerPrice($type);
        if($price===null){$player->sendMessage('§cUnknown spawner type.');return false;}
        $wasMystery=$type==='mystery';
        if($wasMystery){
            $keys=array_keys(FactionSpawnerService::MOB_TYPES);
            $type=$keys[array_rand($keys)];
        }
        $uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$price){$player->sendMessage('§cNot enough money. That spawner costs $'.number_format($price).'.');return false;}
        $item=FactionSpawnerService::makeSpawnerItem($type);
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the spawner before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$price,'Shop purchase: '.FactionSpawnerService::displayName($type).' Spawner')){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The spawner was returned and no charge was made.');return false;}
        // Quest: Mob Examiner — opening a Mystery Mob Spawner means buying
        // the mystery (random-type) spawner from the shop.
        if($wasMystery){
            $this->plugin->getQuests()->recordEvent($uuid, \Network\Core\Player\QuestService::EVENT_MYSTERY_SPAWNER, 1);
        }
        $player->sendMessage('§aPurchased a '.FactionSpawnerService::displayName($type).' Spawner for $'.number_format($price).'.');
        return true;
    }
    private function openTntBuy(Player $player):void{
        $buttons=['§f1x TNT §8- §a$50','§f16x TNT §8- §a$800','§f64x TNT §8- §a$3,200','§7Back'];
        $player->sendForm(new MenuForm('§l§6BUY TNT','§7TNT costs §a$50 §7each.',$buttons,function(Player $p,int $choice):void{
            if($choice===0){$this->buyTnt($p,1);}
            elseif($choice===1){$this->buyTnt($p,16);}
            elseif($choice===2){$this->buyTnt($p,64);}
            else{$this->open($p);}
        }));
    }
    /**
     * Buy TNT at $50 each (plugin default price — the wiki gives no TNT
     * price). $count is clamped to 1-64. Returns false if the player cannot
     * afford it or there is no inventory room.
     */
    public function buyTnt(Player $player,int $count):bool{
        $count=max(1,min(64,$count));
        $cost=50*$count;$uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$cost){$player->sendMessage('§cNot enough money. That TNT costs $'.number_format($cost).'.');return false;}
        $item=VanillaBlocks::TNT()->asItem()->setCount($count);
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the TNT before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$cost,'Shop purchase: TNT x'.$count)){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The TNT was returned and no charge was made.');return false;}
        $player->sendMessage('§aPurchased '.$count.'x TNT for $'.number_format($cost).'.');
        return true;
    }
    private function sellHeld(Player $player):void{
        $held=$player->getInventory()->getItemInHand();$id=ShopCatalog::find($held);
        $entry=$id!==null?ShopCatalog::get($id):null;
        if($held->isNull()||$id===null||$entry===null||(int)($entry['sell']??0)<=0){$player->sendMessage('§cHold a supported shop item to sell it.');return;}
        $count=$held->getCount();
        // Frozen sell boost (wiki: Stronghold) and Heroic +5% (wiki: Player
        // Ranks) apply here too. This path never had the /sell +5% wiki
        // buff, so its base multiplier stays 1.0.
        $rank=$this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        $unit=\Network\Core\Gear\CosmicBuffResolver::sellUnitPrice((int)$entry['sell'],1.0,
            $this->plugin->getFactionStrongholds()->sellBoostPercent($player,(string)$id)>0,
            \Network\Core\Player\RankService::sellMultiplier($rank)>1.0);
        $payout=$unit*$count;
        $player->getInventory()->setItemInHand(VanillaItems::AIR());
        if(!$this->plugin->getEconomy()->adjustWallet($player,$payout,'Shop sale: '.$entry['label'].' x'.$count)){$player->getInventory()->setItemInHand($held);$player->sendMessage('§cSale could not be saved. Your items were returned.');return;}
        $player->sendMessage('§aSold '.$count.'x '.$entry['label'].' for $'.number_format($payout).'.');
    }
}
