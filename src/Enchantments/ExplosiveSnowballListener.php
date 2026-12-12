<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;

/**
 * Explosive Snowball (wiki: Utility Items): right-click to launch the
 * user (and anyone nearby) away, and place an inter-dimensional rift
 * at the user's location — the snowball form of the /f banner beacon.
 * The rift lasts 10s and /f assist travels to it in 5s, exactly like
 * a banner; the item itself is the cost, so no extra souls are charged
 * (plugin decision — the wiki lists "Duration: Item specific" and
 * "Soul Cost: Item specific" with no numbers). Air clicks fire
 * PlayerItemUseEvent, block clicks fire PlayerInteractEvent — both
 * halves are handled, like RescueUtilityListener.
 */
final class ExplosiveSnowballListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onUseSnowballAir(PlayerItemUseEvent $event) : void{
        if(!CosmicEnchantItemCodec::isExplosiveSnowball($event->getItem())){ return; }
        $event->cancel();
        $this->useSnowball($event->getPlayer());
    }

    public function onUseSnowballBlock(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        if(!CosmicEnchantItemCodec::isExplosiveSnowball($event->getItem())){ return; }
        $event->cancel();
        $event->setUseItem(false);
        $this->useSnowball($event->getPlayer());
    }

    private function useSnowball(\pocketmine\player\Player $player) : void{
        $ai = $this->plugin->getPlayerFactionAi();
        if($ai === null){ $player->sendMessage("§cFaction AI is not ready yet."); return; }
        // Launch the user up and away from where they face, and anyone
        // within 5 blocks away from the user. No block damage, no fall
        // damage immunity — the launch is the fun, the rift is the use.
        $yaw = deg2rad($player->getLocation()->yaw);
        $dx = -sin($yaw);
        $dz = cos($yaw);
        $player->setMotion(new Vector3($dx * 0.6, 1.1, $dz * 0.6));
        $pos = $player->getPosition();
        foreach($player->getWorld()->getNearbyEntities($pos, 5) as $entity){
            if(!$entity instanceof \pocketmine\player\Player || $entity === $player){ continue; }
            $away = $entity->getPosition()->subtract($pos->x, $pos->y, $pos->z)->normalize();
            $entity->setMotion(new Vector3($away->x * 0.8, 0.7, $away->z * 0.8));
        }
        $inventory = $player->getInventory();
        $held = $inventory->getItemInHand();
        $inventory->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
        $ai->placeRift($this->plugin, $player, time());
    }
}
