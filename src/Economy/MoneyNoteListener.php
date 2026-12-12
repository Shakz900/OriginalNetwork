<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\player\Player;

/** Right-clicking a money note deposits it (same as /moneynote deposit). */
final class MoneyNoteListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        // Axolotl 5.51.3 has no RIGHT_CLICK_AIR constant (referencing it
        // is a fatal); air clicks fire PlayerItemUseEvent instead.
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        if($this->tryDeposit($event->getPlayer())){ $event->cancel(); }
    }

    public function onItemUse(PlayerItemUseEvent $event) : void{
        if($this->tryDeposit($event->getPlayer())){ $event->cancel(); }
    }

    private function tryDeposit(Player $player) : bool{
        $notes = $this->plugin->getMoneyNotes();
        if($notes === null){ return false; }
        if($notes->value($player->getInventory()->getItemInHand()) === null){ return false; }
        $notes->deposit($this->plugin, $player);
        return true;
    }
}
