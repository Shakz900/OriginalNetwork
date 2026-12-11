<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;

/**
 * Thin listener for the tiered outpost deathban. FactionOutpostService is a
 * Task (and the pinned tests stub only pocketmine\scheduler\Task), so the
 * Listener lives here instead of on the service itself.
 */
final class FactionOutpostListener implements Listener{
    public function __construct(private Main $plugin){}
    public function onDeath(PlayerDeathEvent $event) : void{
        $this->plugin->getFactionOutposts()->onDeath($event);
    }
}
