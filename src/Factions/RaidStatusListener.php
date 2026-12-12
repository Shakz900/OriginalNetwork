<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;

/**
 * Live wiring for CosmicPE Raid Status rules that previously existed
 * only as pure methods on RaidStatusService:
 *  - no teleporting INTO a claim under Raid Status (/f home, /f warp,
 *    /tpa, pearls into the claim);
 *  - logging out inside an enemy claim under Raid Status sends the
 *    player to spawn on next join (persisted, survives restart).
 * Teleporting OUT (escape/rescue/spawn) is never blocked.
 */
final class RaidStatusListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onTeleport(EntityTeleportEvent $event) : void{
        $player = $event->getEntity();
        if(!$player instanceof Player){ return; }
        $raid = $this->plugin->getRaidStatus();
        if($raid === null){ return; }
        $from = $event->getFrom();
        $to = $event->getTo();
        $world = $to->getWorld()->getFolderName();
        $toChunkX = $to->getFloorX() >> 4;
        $toChunkZ = $to->getFloorZ() >> 4;
        // Already inside the same raided claim: movement within it is fine.
        if($from->getWorld() === $to->getWorld()
            && ($from->getFloorX() >> 4) === $toChunkX
            && ($from->getFloorZ() >> 4) === $toChunkZ){ return; }
        if(!$raid->canTeleportTo($world, $toChunkX, $toChunkZ)){
            $event->cancel();
            $player->sendMessage("§cYou cannot teleport into a claim under Raid Status (" . $raid->remaining($world, $toChunkX, $toChunkZ) . "s remaining).");
        }
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $player = $event->getPlayer();
        $raid = $this->plugin->getRaidStatus();
        if($raid === null){ return; }
        $pos = $player->getPosition();
        $world = $player->getWorld()->getFolderName();
        $chunkX = $pos->getFloorX() >> 4;
        $chunkZ = $pos->getFloorZ() >> 4;
        if(!$raid->isActive($world, $chunkX, $chunkZ)){ return; }
        $claim = $this->plugin->getFactionTerritory()->claimAt($world, $chunkX, $chunkZ);
        $owner = $claim["owner"] ?? null;
        if($owner === null){ return; }
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if(($faction["faction_id"] ?? null) === $owner){ return; } // own claim: defender may log out at home
        $raid->markSpawnOnJoin($player->getUniqueId()->toString());
    }

    public function onJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        $raid = $this->plugin->getRaidStatus();
        if($raid === null){ return; }
        if($raid->consumeSpawnOnJoin($player->getUniqueId()->toString())){
            $player->teleport($player->getWorld()->getSpawnLocation());
            $player->sendMessage("§cYou logged out inside an enemy claim under Raid Status, so you were returned to spawn.");
        }
    }
}
