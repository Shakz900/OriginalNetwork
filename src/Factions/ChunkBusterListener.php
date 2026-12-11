<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Uses Chunk Busters (wiki: Base Building Guide). Right-click a block
 * with a Chunk Buster in hand to clear that block's chunk (Y:0–Y:256);
 * right-clicking air busts the chunk the player is standing in.
 *
 * Only the player's own faction claims can be busted — the chunk must be
 * claimed by the player's faction. The buster is consumed only on a
 * successful queue.
 */
final class ChunkBusterListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        $action = $event->getAction();
        if($action !== PlayerInteractEvent::RIGHT_CLICK_BLOCK && $action !== PlayerInteractEvent::RIGHT_CLICK_AIR){ return; }
        $player = $event->getPlayer();
        $item = $event->getItem();
        if(!ChunkBusterItems::isChunkBuster($item)){ return; }
        $event->cancel();
        if($action === PlayerInteractEvent::RIGHT_CLICK_BLOCK){
            $block = $event->getBlock();
            [$chunkX, $chunkZ] = ChunkBusterRules::chunkOf($block->getPosition()->getFloorX(), $block->getPosition()->getFloorZ());
        }else{
            [$chunkX, $chunkZ] = ChunkBusterRules::chunkOf($player->getPosition()->getFloorX(), $player->getPosition()->getFloorZ());
        }
        if(!$this->bust($player, $chunkX, $chunkZ)){ return; }
        $held = $player->getInventory()->getItemInHand();
        $player->getInventory()->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
    }

    /** Queue the chunk for clearing. False when refused (buster not consumed). */
    public function bust(Player $player, int $chunkX, int $chunkZ): bool{
        $world = $player->getWorld();
        if($world->getFolderName() !== (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone")){
            $player->sendMessage("§cChunk Busters can only be used in the Faction Warzone.");
            return false;
        }
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){
            $player->sendMessage("§cCreate or join a faction first.");
            return false;
        }
        $claim = $this->plugin->getFactionTerritory()->claimAt($world->getFolderName(), $chunkX, $chunkZ);
        if(($claim["owner"] ?? null) !== $faction["faction_id"]){
            $player->sendMessage("§cChunk Busters only work in your own faction's claims.");
            return false;
        }
        $this->plugin->getChunkBusters()->queue($world->getFolderName(), $chunkX, $chunkZ, (string)$faction["faction_id"]);
        $player->sendMessage("§aChunk Buster queued — clearing chunk (" . $chunkX . ", " . $chunkZ . "), Y:0 to Y:256.");
        return true;
    }
}
