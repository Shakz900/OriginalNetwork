<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Hub hotbar tools for the spawn spaceship.
 *
 * Layout (hub only — slots 7-8, never overwriting gear):
 * - Slot 8: compass "§6§lMENU §r§7— tap to open" (the exact custom name
 *   PlayerListener already gives on join and handles in
 *   onPlayerItemUse; this service just re-applies it, e.g. after a
 *   respawn or inventory clear, without duplicating the name).
 * - Slot 7: ender pearl "§b§lWARZONE §r§7— tap to jump in".
 *
 * The coordinator calls handleUse() from PlayerItemUseEvent: it returns
 * true when the used item is the Warzone pearl (handled — the event
 * should be cancelled so the pearl is NOT thrown/consumed, it is a
 * reusable hub tool) and teleports the player via
 * FactionCampaignService::sendToWild(). It returns false for anything
 * else, including the menu compass, so the existing PlayerListener
 * handler keeps owning that item.
 */
final class HubHotbarService{

    /** Slot 8 — must match PlayerListener's join hotbar exactly. */
    public const MENU_SLOT = 8;

    public const MENU_NAME = "§6§lMENU §r§7— tap to open";

    /** Slot 7 — Warzone pearl, beside the menu compass. */
    public const WARZONE_SLOT = 7;

    public const WARZONE_NAME = "§b§lWARZONE §r§7— tap to jump in";

    public function __construct(private Main $plugin){
    }

    /**
     * Fill slots 7-8 with the hub tools, but only where the slot is
     * empty — gear in either slot is never overwritten. Safe to call on
     * join, respawn or return to spawn.
     */
    public function buildHotbar(Player $player) : void{
        $inventory = $player->getInventory();
        if($inventory->getItem(self::MENU_SLOT)->isNull()){
            $inventory->setItem(self::MENU_SLOT, VanillaItems::COMPASS()->setCustomName(self::MENU_NAME));
        }
        if($inventory->getItem(self::WARZONE_SLOT)->isNull()){
            $inventory->setItem(self::WARZONE_SLOT, VanillaItems::ENDER_PEARL()->setCustomName(self::WARZONE_NAME));
        }
    }

    public static function isMenuItem(Item $item) : bool{
        return !$item->isNull() && $item->getCustomName() === self::MENU_NAME;
    }

    public static function isWarzoneItem(Item $item) : bool{
        return !$item->isNull() && $item->getCustomName() === self::WARZONE_NAME;
    }

    public static function isHubItem(Item $item) : bool{
        return self::isMenuItem($item) || self::isWarzoneItem($item);
    }

    /**
     * Handle a hub hotbar item use. Returns true only for the Warzone
     * pearl: the player is teleported to the wild Warzone and the caller
     * must cancel the event (the pearl is a reusable tool, not a
     * throwable). Returns false for the menu compass and everything
     * else — the caller should fall through to the other handlers.
     */
    public function handleUse(Player $player, Item $item) : bool{
        if(!self::isWarzoneItem($item)){
            return false;
        }
        $this->plugin->getFactionCampaign()->sendToWild($player);
        return true;
    }
}
