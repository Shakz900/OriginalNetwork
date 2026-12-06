<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;

final class HolyWhiteScrollListener implements Listener{
    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        $inventory = $player->getInventory();
        $armor = $player->getArmorInventory();
        $position = $player->getPosition();
        $world = $player->getWorld();

        $keptInventory = [];
        foreach($inventory->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item)){
                $keptInventory[$slot] = CosmicEnchantItemCodec::removeHolyProtection($item);
            }else{
                $world->dropItem($position, $item);
            }
        }

        $keptArmor = [];
        foreach($armor->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item)){
                $keptArmor[$slot] = CosmicEnchantItemCodec::removeHolyProtection($item);
            }else{
                $world->dropItem($position, $item);
            }
        }

        $offhand = $player->getOffHandInventory()->getItem(0);
        $keptOffhand = null;
        if(!$offhand->isNull()){
            if(CosmicEnchantItemCodec::isHolyProtected($offhand)){
                $keptOffhand = CosmicEnchantItemCodec::removeHolyProtection($offhand);
            }else{
                $world->dropItem($position, $offhand);
            }
        }

        $event->setDrops([]);
        $event->setKeepInventory(true);
        $inventory->clearAll();
        $armor->clearAll();
        $player->getOffHandInventory()->setItem(0, \pocketmine\item\VanillaItems::AIR());
        foreach($keptInventory as $slot => $item){
            $inventory->setItem((int)$slot, $item);
        }
        foreach($keptArmor as $slot => $item){
            $armor->setItem((int)$slot, $item);
        }
        if($keptOffhand !== null){
            $player->getOffHandInventory()->setItem(0, $keptOffhand);
        }
        $count = count($keptInventory) + count($keptArmor) + ($keptOffhand !== null ? 1 : 0);
        $player->sendMessage("§aHoly White Scroll activated: ".$count." protected item(s) survived. Protection consumed.");
    }
}
