<?php
declare(strict_types=1);
namespace Network\Core\Economy;
use Network\Core\Main;
use Network\Core\UI\MenuForm;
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
            '§aBuy 16 items','§aBuy 64 items','§cSell held stack','§7Close'
        ],function(Player $p,int $choice):void{if($choice===0){$this->openBuy($p,16);}elseif($choice===1){$this->openBuy($p,64);}elseif($choice===2){$this->sellHeld($p);}}));
    }
    private function openBuy(Player $player,int $amount):void{
        $buttons=[];$ids=[];
        foreach(ShopCatalog::all() as $id=>$entry){$buttons[]='§f'.$amount.'x '.$entry['label'].' §8- §a$'.number_format($entry['buy']*$amount);$ids[]=$id;}
        $buttons[]='§7Back';
        $player->sendForm(new MenuForm('§l§6BUY SUPPLIES','§7Select a stack. Items are only charged if your inventory can receive the full purchase.',$buttons,function(Player $p,int $choice)use($ids,$amount):void{if(isset($ids[$choice])){$this->buy($p,$ids[$choice],$amount);}else{$this->open($p);}}));
    }
    private function buy(Player $player,string $id,int $amount):void{
        $entry=ShopCatalog::get($id);$item=ShopCatalog::item($id);
        if($entry===null||$item===null||!in_array($amount,[16,64],true)){return;}
        $cost=(int)$entry['buy']*$amount;$uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$cost){$player->sendMessage('§cNot enough money. Purchase costs $'.number_format($cost).'.');return;}
        $item->setCount($amount);$inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the complete stack before buying. No money was taken.');return;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$cost,'Shop purchase: '.$entry['label'].' x'.$amount)){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. Items were returned and no charge was made.');return;}
        $player->sendMessage('§aPurchased '.$amount.'x '.$entry['label'].' for $'.number_format($cost).'.');
    }
    private function sellHeld(Player $player):void{
        $held=$player->getInventory()->getItemInHand();$id=ShopCatalog::findByTypeId($held->getTypeId());
        if($held->isNull()||$id===null){$player->sendMessage('§cHold a supported shop item to sell it.');return;}
        $entry=ShopCatalog::get($id);$count=$held->getCount();$payout=(int)$entry['sell']*$count;
        $player->getInventory()->setItemInHand(VanillaItems::AIR());
        if(!$this->plugin->getEconomy()->adjustWallet($player,$payout,'Shop sale: '.$entry['label'].' x'.$count)){$player->getInventory()->setItemInHand($held);$player->sendMessage('§cSale could not be saved. Your items were returned.');return;}
        $player->sendMessage('§aSold '.$count.'x '.$entry['label'].' for $'.number_format($payout).'.');
    }
}
