<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerMoveEvent;

/**
 * Walk-through End portals (PlayerMoveEvent).
 *
 * - Stepping into the obsidian entry portal in the factions world (built by
 *   EndService::ensureSpawnPortal(), east of the warzone spawn) teleports
 *   the player to the End (milestone-gated by EndService::sendToEnd()).
 * - Stepping into the obsidian exit gate on the End island teleports the
 *   player back to the factions-world spawn.
 *
 * Detection is by portal bounds (EndPortalRules), not by block type, so it
 * keeps working even if the runtime lacks an End Portal block. A 3-second
 * per-player cooldown stops a teleport from bouncing back and forth.
 */
final class EndPortalListener implements Listener{
    /** PLUGIN DEFAULT: seconds between portal teleports for one player. */
    public const TELEPORT_COOLDOWN_SECONDS = 3;

    /** @var array<string, int> player uuid => last portal teleport (unix). */
    private array $lastTeleport = [];

    public function __construct(private Main $plugin){}

    public function onPlayerMove(PlayerMoveEvent $event) : void{
        $player = $event->getPlayer();
        if(!$player->isAlive()){ return; }
        $to = $event->getTo();
        $end = $this->plugin->getEndService();
        $worldName = $player->getWorld()->getFolderName();
        $factionsName = $this->plugin->getWorldRegistry()->getWorldName("factions");
        $endName = $this->plugin->getWorldRegistry()->getWorldName("end");
        $bounds = null;
        $direction = null;
        if($worldName === $factionsName){
            $bounds = $end->getEntryPortalBounds();
            $direction = "enter";
        }elseif($worldName === $endName){
            $bounds = $end->getExitPortalBounds();
            $direction = "exit";
        }
        if($bounds === null || $direction === null){ return; }
        if(!EndPortalRules::containsBlock($bounds, (int) floor($to->x), (int) floor($to->y), (int) floor($to->z))){ return; }
        $uuid = $player->getUniqueId()->toString();
        $now = time();
        if(($this->lastTeleport[$uuid] ?? 0) + self::TELEPORT_COOLDOWN_SECONDS > $now){ return; }
        $this->lastTeleport[$uuid] = $now;
        if($direction === "enter"){
            $end->sendToEnd($player);
        }else{
            $end->sendToSpawn($player);
        }
    }
}
