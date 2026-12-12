<?php
declare(strict_types=1);

namespace Network\Core\UI;

use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;

/**
 * A clickable-item menu on the virtual chest framework — the
 * inventory-GUI replacement for MenuForm's big rectangle buttons.
 *
 * One entry = one real item in the chest (the item itself, with its
 * name + lore carrying the price/details). Clicking an item runs its
 * action; nothing is picked up, nothing moves. The player's own
 * inventory stays visible along the bottom, exactly like a chest.
 *
 * Clicks are handled in the window's onSlot: a click IS a slot change
 * (the item would move to the cursor), so the handler rejects the
 * move, closes the window, and runs the action on the next tick
 * (the transaction must finish first). 45 entries per page; the
 * bottom row holds prev / close-or-back / next glass.
 *
 * @param array<int, array{item: Item, action: callable(Player): void}> $entries
 */
final class VirtualMenu{
    public const PAGE_SIZE = 45;
    private const PREV_SLOT = 45;
    private const BACK_SLOT = 49;
    private const NEXT_SLOT = 53;

    /**
     * Open a menu. $onBack runs when the player clicks the back/close
     * glass (null = just close). $backLabel is the glass name
     * ("§7Back" or "§cClose"). The deferred action runs on the server
     * scheduler one tick after the click, so no plugin reference is
     * needed here.
     */
    public static function open(Player $player, string $title, array $entries, ?callable $onBack = null, string $backLabel = "§cClose", int $page = 0) : bool{
        $pages = max(1, (int)ceil(count($entries) / self::PAGE_SIZE));
        $page = max(0, min($pages - 1, $page));
        $slice = array_slice($entries, $page * self::PAGE_SIZE, self::PAGE_SIZE);
        $inv = new VirtualInventory(54, VirtualWindow::fakePosFor($player), $title);
        foreach($slice as $i => $entry){
            $inv->setItem($i, $entry["item"]);
        }
        for($slot = 45; $slot <= 53; $slot++){
            if(in_array($slot, [self::PREV_SLOT, self::BACK_SLOT, self::NEXT_SLOT], true)){ continue; }
            $inv->setItem($slot, VirtualGlass::divider());
        }
        $inv->setItem(self::PREV_SLOT, $page > 0 ? VirtualGlass::lime("§a§l← Previous page") : VirtualGlass::divider());
        $inv->setItem(self::BACK_SLOT, VirtualGlass::red($backLabel));
        $inv->setItem(self::NEXT_SLOT, $page < $pages - 1 ? VirtualGlass::lime("§a§lNext page →") : VirtualGlass::divider());
        $inv->onSlot = static function(Player $viewer, int $slot, Item $old, Item $new) use ($title, $entries, $slice, $page, $pages, $onBack, $backLabel) : bool{
            $action = null;
            if($slot === self::PREV_SLOT && $page > 0){
                $action = static function(Player $p) use ($title, $entries, $onBack, $backLabel, $page) : void{
                    self::open($p, $title, $entries, $onBack, $backLabel, $page - 1);
                };
            } elseif($slot === self::NEXT_SLOT && $page < $pages - 1){
                $action = static function(Player $p) use ($title, $entries, $onBack, $backLabel, $page) : void{
                    self::open($p, $title, $entries, $onBack, $backLabel, $page + 1);
                };
            } elseif($slot === self::BACK_SLOT){
                $action = $onBack;
            } elseif(isset($slice[$slot])){
                $action = $slice[$slot]["action"];
            }
            if($action === null){ return false; }
            VirtualWindow::close($viewer);
            $viewer->getServer()->getScheduler()->scheduleDelayedTask(new ClosureTask(static function() use ($action, $viewer) : void{
                if($viewer->isOnline()){ ($action)($viewer); }
            }), 1);
            return false;
        };
        return VirtualWindow::open($player, $inv);
    }
}
