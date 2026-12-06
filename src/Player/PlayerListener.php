<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;

final class PlayerListener implements Listener{

    public function __construct(private Main $plugin){}

    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $this->plugin->getPlayerData()->load($event->getPlayer());
    }
}
