<?php
declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerQuitEvent;

/**
 * Right-click an AI to trade with it (the walk-up path), and the
 * disconnect path that re-homes trade items into the player's vault.
 * Registered in Main. The quit handler runs before
 * VirtualWindowListener's close handler so a disconnecting trade is
 * cancelled into the vault exactly once.
 */
final class TradeInteractListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onEntityInteract(PlayerEntityInteractEvent $event) : void{
        $entity = $event->getEntity();
        // Real players are Player instances — only AI (plain Human)
        // entities are tradeable here.
        if($entity instanceof Player || !$entity instanceof Human){ return; }
        $trade = $this->plugin->getTrade();
        if($trade === null){ return; }
        // Only AI entities (name-tagged NPCs / bots) are tradeable;
        // right-clicking a real player does nothing here.
        if($trade->partnerFor($entity) === null){ return; }
        $event->cancel();
        $trade->openWith($event->getPlayer(), $entity);
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $trade = $this->plugin->getTrade();
        if($trade === null){ return; }
        $trade->onPlayerQuit($event->getPlayer());
    }
}
