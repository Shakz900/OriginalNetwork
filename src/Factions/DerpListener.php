<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerTeleportEvent;
use pocketmine\player\Player;

/**
 * Ender-pearl block for Warzone-Edge derps (spec: anti-escape rules).
 *
 * No pearl escape from inside the shaft/chamber: a pearl thrown from
 * inside a derp that would land outside is cancelled, and a pearl thrown
 * from outside that would land inside the shaft is cancelled. Any other
 * pearl teleport is unaffected. The tripwire/fence layers are the visible
 * representation; this listener is the enforcement, because in vanilla a
 * pearl passes through string and open fence gates.
 */
final class DerpListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onTeleport(PlayerTeleportEvent $event) : void{
        if($event->getCause() !== PlayerTeleportEvent::CAUSE_ENDER_PEARL){ return; }
        $player = $event->getPlayer();
        if(!$player instanceof Player){ return; }
        $derps = $this->plugin->getDerps();
        $from = $event->getFrom();
        $to = $event->getTo();
        foreach($derps->derps() as $derp){
            if(($derp["world"] ?? "") !== DerpService::WORLD_NAME){ continue; }
            if(DerpRules::pearlBlocked([$from->x, $from->y, $from->z], [$to->x, $to->y, $to->z], $derp)){
                $event->cancel();
                $player->sendMessage("§cEnder pearls cannot cross the derp shaft — the tripwire and fence layers catch them.");
                return;
            }
        }
    }
}
