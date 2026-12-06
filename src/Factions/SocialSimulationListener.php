<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;

final class SocialSimulationListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onPlayerChat(PlayerChatEvent $event) : void{
        $this->plugin->getSocialSimulation()->onPlayerChat($event->getPlayer(), $event->getMessage());
    }
}
