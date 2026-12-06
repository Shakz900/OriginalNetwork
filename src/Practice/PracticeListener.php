<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;

final class PracticeListener implements Listener{

    public function __construct(private Main $plugin){}

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->plugin->getPracticeMatches()->isInMatch($player)){
            return;
        }
        $event->setKeepInventory(true);
        $event->setDrops([]);
        $event->setXpDropAmount(0);
        $event->setDeathMessage("");
        $this->plugin->getPracticeMatches()->handleDeath($player);
    }

    public function onPlayerRespawn(PlayerRespawnEvent $event) : void{
        $this->plugin->getPracticeMatches()->restoreAfterRespawn($event->getPlayer(), $event);
    }

    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        $this->plugin->getPracticeMatches()->cancelForQuit($event->getPlayer());
    }
}
