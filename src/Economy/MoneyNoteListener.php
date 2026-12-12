<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;

/** Right-clicking a money note deposits it (same as /moneynote deposit). */
final class MoneyNoteListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        $action = $event->getAction();
        if($action !== PlayerInteractEvent::RIGHT_CLICK_AIR && $action !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $player = $event->getPlayer();
        $notes = $this->plugin->getMoneyNotes();
        if($notes === null){ return; }
        if($notes->value($player->getInventory()->getItemInHand()) === null){ return; }
        $event->cancel();
        $notes->deposit($this->plugin, $player);
    }
}
