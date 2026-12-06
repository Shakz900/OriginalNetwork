<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
use Network\Core\Main;
use Network\Core\Economy\ShopCatalog;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\item\Pickaxe;
use pocketmine\item\VanillaItems;
final class CosmicMiningListener implements Listener{
    public function __construct(private Main $plugin){}
    private static function smeltItem(string $name):?\pocketmine\item\Item{
        return match($name){
            'Iron Ingot'=>VanillaItems::IRON_INGOT(),
            'Gold Ingot'=>VanillaItems::GOLD_INGOT(),
            'Copper Ingot'=>VanillaItems::COPPER_INGOT(),
            default=>null
        };
    }
    public function onBlockBreak(BlockBreakEvent $event):void{
        if($event->isCancelled()){return;}
        $player=$event->getPlayer();$tool=$player->getInventory()->getItemInHand();
        $enchants=CosmicEnchantItemCodec::readItem($tool);
        $isPickaxe=$tool instanceof Pickaxe;
        if(!$isPickaxe&&!isset($enchants['telepathy'])){return;}
        if($isPickaxe&&isset($enchants['auto_smelt'])){
            $drops=$event->getDrops();$changed=false;
            foreach($drops as $index=>$drop){
                $name=CosmicMiningRules::smeltResultName($drop->getName());
                if($name===null){continue;}
                $result=self::smeltItem($name);
                if($result===null){continue;}
                $result->setCount($drop->getCount());$drops[$index]=$result;$changed=true;
            }
            if($changed){$event->setDrops($drops);$player->sendTip('§6Auto Smelt');}
        }
        if($isPickaxe&&isset($enchants['auto_sell'])){
            $payout=0;$supported=true;
            foreach($event->getDrops() as $drop){
                $id=ShopCatalog::findByTypeId($drop->getTypeId());$entry=$id!==null?ShopCatalog::get($id):null;
                if($entry===null){$supported=false;break;}
                $payout+=(int)$entry['sell']*$drop->getCount();
            }
            if($supported&&$payout>0&&$this->plugin->getEconomy()->adjustWallet($player,$payout,'Auto Sell mining drops')){
                $event->setDrops([]);$player->sendTip('§aAuto Sell +$'.number_format($payout));
            }
        }
        if(isset($enchants['telepathy'])&&$event->getDrops()!==[]){
            $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=[];
            foreach($event->getDrops() as $drop){foreach($inventory->addItem($drop) as $leftover){$leftovers[]=$leftover;}}
            if($leftovers===[]){$event->setDrops([]);$player->sendTip('§bTelepathy');}
            else{$inventory->setContents($before);}
        }
        $haste=(int)($enchants['haste']??0);
        if($haste>0){$player->getEffects()->add(new EffectInstance(VanillaEffects::HASTE(),40,min(2,intdiv($haste,2)),false));}
        $level=(int)($enchants['experience']??0);
        if($isPickaxe&&$level>0){$event->setXpDropAmount(CosmicMiningRules::experienceDrop($event->getXpDropAmount(),$level));}
    }
}
