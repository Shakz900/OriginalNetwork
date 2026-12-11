<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use pocketmine\entity\Location;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\math\Vector3;

final class RescueUtilityListener implements Listener{
    public function __construct(private Main $plugin){}

    /**
     * Vouchers redeem on right-click in AIR as well as on a block — the lore
     * says "Right-click to redeem" and redeeming needs no block.
     * (Axolotl 5.51.3: air clicks fire PlayerItemUseEvent, not
     * PlayerInteractEvent — this is the air half; the block half is below.)
     */
    public function onUseRescueUtilityAir(PlayerItemUseEvent $event):void{
        $player=$event->getPlayer();
        if(CosmicEnchantItemCodec::readVoucher($event->getItem())!==null){
            $event->cancel();
            $this->plugin->getCosmicEnchantService()->redeem($player);
        }
    }

    public function onUseRescueUtility(PlayerInteractEvent $event):void{
        $player=$event->getPlayer();
        $eventItem=$event->getItem();
        if($event->getAction()!==PlayerInteractEvent::RIGHT_CLICK_BLOCK){return;}
        if(CosmicEnchantItemCodec::readVoucher($eventItem)!==null){
            $event->cancel();
            $event->setUseItem(false);
            $this->plugin->getCosmicEnchantService()->redeem($player);
            return;
        }
        $kind=CosmicEnchantItemCodec::readRescueUtility($eventItem);
        if($kind===null){return;}
        $event->cancel();
        $event->setUseItem(false);

        if(!$this->plugin->getFactionCampaign()->isNearDerp($player)){
            $player->sendMessage("§cRescue charges only work near faction derps.");
            return;
        }

        $inventory=$player->getInventory();
        $held=$inventory->getItemInHand();
        $remaining=$held->getCount()-1;
        if($remaining<=0){$inventory->setItemInHand(\pocketmine\item\VanillaItems::AIR());}
        else{$held->setCount($remaining);$inventory->setItemInHand($held);}

        $block=$event->getBlock();
        $position=$block->getPosition();
        $yaw=deg2rad($player->getLocation()->yaw);
        $dx=-sin($yaw);
        $dz=cos($yaw);
        $charge=new PrimedTNT(new Location($position->x+0.5,$position->y+1.0,$position->z+0.5,$player->getWorld(),$player->getLocation()->yaw,0.0),null);
        $charge->setFuse($kind==="creeper"?30:55);
        $charge->setMotion(new Vector3($dx*0.35,0.28,$dz*0.35));
        $charge->spawnToAll();
        $player->sendMessage($kind==="creeper"?"§2Creeper Egg deployed! §7Clear the derp rescue gate.":"§cRescue TNT armed! §7Clear the derp rescue gate.");
    }
}
