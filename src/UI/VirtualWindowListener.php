<?php
declare(strict_types=1);

namespace Network\Core\UI;

use pocketmine\event\inventory\InventoryCloseEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\inventory\transaction\action\SlotChangeAction;

/**
 * Routes virtual-window activity to the window's own handlers.
 *
 * - InventoryTransactionEvent: any SlotChangeAction touching a
 *   VirtualInventory is offered to its $onSlot handler (and $onClick
 *   for clicks that do not move an item). A handler returning false
 *   cancels the whole transaction — that is how read-only slots,
 *   dividers and control glass stay put, and how a menu click is
 *   turned into an action instead of a pickup.
 * - InventoryCloseEvent / PlayerQuitEvent: the window's $onClose
 *   runs (trade cancel + item return, menu cleanup). Close always
 *   fires for the viewer, including Esc and disconnect — so a trade
 *   can never strand the player's items in a closed window.
 *
 * The existing CosmicDragApplyListener only looks at moves inside the
 * player's own inventory, so a drag between the player inventory and
 * a virtual window never triggers a drag-apply — the two listeners do
 * not fight. This listener is registered in Main.
 */
final class VirtualWindowListener implements Listener{
    public function onTransaction(InventoryTransactionEvent $event) : void{
        $transaction = $event->getTransaction();
        $player = $transaction->getSource();
        $virtual = null;
        $changes = [];
        foreach($transaction->getActions() as $action){
            if(!$action instanceof SlotChangeAction){ continue; }
            $inv = $action->getInventory();
            if($inv instanceof VirtualInventory){
                $virtual = $inv;
                $changes[] = $action;
            }
        }
        if($virtual === null || $changes === []){ return; }
        // A click on a control is itself a slot change (the glass would
        // move to the cursor) — the handler rejects the move and performs
        // the action instead. A drag into an offer slot is allowed and
        // the handler re-prices afterwards.
        $handler = $virtual->onSlot;
        if($handler === null){ return; }
        foreach($changes as $action){
            $ok = ($handler)($player, $action->getSlot(), $action->getSourceItem(), $action->getTargetItem());
            if($ok === false){ $event->cancel(); return; }
        }
    }

    public function onClose(InventoryCloseEvent $event) : void{
        $inv = $event->getInventory();
        if(!$inv instanceof VirtualInventory){ return; }
        $handler = $inv->onClose;
        if($handler !== null){ ($handler)($event->getPlayer()); }
        VirtualWindow::restoreFakeBlock($event->getPlayer(), $inv);
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $player = $event->getPlayer();
        $current = $player->getCurrentWindow();
        if($current instanceof VirtualInventory){
            $handler = $current->onClose;
            if($handler !== null){ ($handler)($player); }
        }
    }
}
