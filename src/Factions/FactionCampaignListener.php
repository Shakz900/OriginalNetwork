<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\inventory\BlockInventory;
use pocketmine\block\tile\Chest;
use pocketmine\entity\Human;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityPreExplodeEvent;
use pocketmine\event\Listener;
use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;

final class FactionCampaignListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onSiegeTntExplode(EntityPreExplodeEvent $event):void{$this->plugin->getFactionCampaign()->handleSiegeTntExplosion($event);}

    public function onEntityDeath(EntityDeathEvent $event):void{
        $entity=$event->getEntity();
        if($entity instanceof Human){$this->plugin->getFactionCampaign()->handleEntityDeath($entity);}
    }

    public function onVaultOpen(InventoryOpenEvent $event):void{
        $inventory=$event->getInventory();
        if(!$inventory instanceof BlockInventory){return;}
        $holder=$inventory->getHolder();
        $tile=$holder->getWorld()->getTileAt($holder->getFloorX(),$holder->getFloorY(),$holder->getFloorZ());
        if($tile instanceof Chest){$this->plugin->getFactionCampaign()->handleVaultOpen($event,$tile);}
    }

    public function onPlayerDeath(PlayerDeathEvent $event):void{$this->plugin->getFactionCampaign()->handleDeath($event->getPlayer());}
    public function onPlayerRespawn(PlayerRespawnEvent $event):void{$this->plugin->getFactionCampaign()->handleRespawn($event->getPlayer());}
    public function onPlayerQuit(PlayerQuitEvent $event):void{$this->plugin->getFactionCampaign()->handleQuit($event->getPlayer());}
}
