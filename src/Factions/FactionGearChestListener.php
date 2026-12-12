<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\Chest;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\player\Player;

/**
 * The real chest block at a faction home IS the faction gear chest:
 * right-clicking it opens the shared chest form instead of a vanilla
 * chest. Enemies may only loot it while a Raid Status is active on
 * the faction's claim (at most RAID_LOOT_MAX items, via raidLoot());
 * outside a raid they get a message, not the contents.
 */
final class FactionGearChestListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $block = $event->getBlock();
        if(!$block instanceof Chest){ return; }
        $player = $event->getPlayer();
        $pos = $block->getPosition();
        $world = $pos->getWorld();
        $chest = $this->plugin->getFactionGearChest();
        if($chest === null){ return; }
        $factionId = $chest->factionAtChestBlock($world->getFolderName(), (int)$pos->x, (int)$pos->y, (int)$pos->z);
        if($factionId === null){ return; }
        $event->cancel();
        $own = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($own !== null && (string)($own["faction_id"] ?? "") === $factionId){
            $chest->openChest($this->plugin, $player);
            return;
        }
        // Enemy player: loot only under an active Raid Status on this claim.
        $raid = $this->plugin->getRaidStatus();
        $chunkX = (int)$pos->x >> 4;
        $chunkZ = (int)$pos->z >> 4;
        $active = $raid !== null && $raid->isActive($world->getFolderName(), $chunkX, $chunkZ);
        if(!$active){
            $player->sendMessage("§cThat gear chest belongs to another faction — you can only loot it during a Raid Status on this claim.");
            return;
        }
        $looted = $chest->raidLoot($factionId, true);
        if($looted === []){
            $player->sendMessage("§eThe gear chest is empty.");
            return;
        }
        foreach($looted as $item){
            $leftovers = $player->getInventory()->addItem($item);
            foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        }
        $player->sendMessage("§6You looted §f" . count($looted) . " §6item(s) from the enemy gear chest!");
        $this->plugin->getHistory()->record("gear_chest_raid_loot", $player->getName(), "", $factionId, "Raided " . count($looted) . " item(s) from a faction gear chest", 3);
    }
}
