<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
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

    /**
     * Right-click a block with a Chunk Buster to clear that block's chunk.
     * (Axolotl 5.51.3: PlayerInteractEvent only fires for block clicks;
     * air clicks arrive as PlayerItemUseEvent — see onUseAir below.)
     */
    public function onInteract(PlayerInteractEvent $event) : void{
        $action = $event->getAction();
        if($action !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $player = $event->getPlayer();
        $item = $event->getItem();
        if(!ChunkBusterItems::isChunkBuster($item)){ return; }
        $event->cancel();
        $block = $event->getBlock();
        [$chunkX, $chunkZ] = ChunkBusterRules::chunkOf($block->getPosition()->getFloorX(), $block->getPosition()->getFloorZ());
        $this->useBuster($player, $chunkX, $chunkZ);
    }

    /** Right-clicking air busts the chunk the player is standing in. */
    public function onUseAir(PlayerItemUseEvent $event) : void{
        $player = $event->getPlayer();
        if(!ChunkBusterItems::isChunkBuster($event->getItem())){ return; }
        $event->cancel();
        [$chunkX, $chunkZ] = ChunkBusterRules::chunkOf($player->getPosition()->getFloorX(), $player->getPosition()->getFloorZ());
        $this->useBuster($player, $chunkX, $chunkZ);
    }

    /** Queue the chunk and consume the buster, but only on success. */
    private function useBuster(Player $player, int $chunkX, int $chunkZ) : void{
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
