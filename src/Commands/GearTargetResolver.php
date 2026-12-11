<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * Resolves a gear target argument ("helmet", "chestplate", "leggings",
 * "boots", or an inventory slot number 0-35) to the item in that slot,
 * and stores a modified item back into the same slot. Used by /itemmod,
 * /titan and /trinket holy, which all work on "hold the consumable, name
 * the target slot" because the player's hand is already occupied.
 */
final class GearTargetResolver{
    public static function resolve(Player $player, string $arg): ?Item{
        $arg = strtolower(trim($arg));
        $armor = $player->getArmorInventory();
        $item = match($arg){
            "helmet" => $armor->getHelmet(),
            "chestplate" => $armor->getChestplate(),
            "leggings" => $armor->getLeggings(),
            "boots" => $armor->getBoots(),
            default => null,
        };
        if($item !== null){ return $item->isNull() ? null : $item; }
        if(is_numeric($arg)){
            $slot = (int)$arg;
            if($slot < 0 || $slot > 35){ return null; }
            $item = $player->getInventory()->getItem($slot);
            return $item->isNull() ? null : $item;
        }
        return null;
    }

    public static function store(Player $player, string $arg, Item $item): bool{
        $arg = strtolower(trim($arg));
        $armor = $player->getArmorInventory();
        switch($arg){
            case "helmet": $armor->setHelmet($item); return true;
            case "chestplate": $armor->setChestplate($item); return true;
            case "leggings": $armor->setLeggings($item); return true;
            case "boots": $armor->setBoots($item); return true;
            default:
                if(is_numeric($arg)){
                    $slot = (int)$arg;
                    if($slot < 0 || $slot > 35){ return false; }
                    $player->getInventory()->setItem($slot, $item);
                    return true;
                }
                return false;
        }
    }

    /** "helmet"|"chestplate"|"leggings"|"boots"|"weapon"|"tool"|"other" for a target item, used to check mod-slot compatibility. */
    public static function pieceKind(Player $player, string $arg, Item $item): string{
        $arg = strtolower(trim($arg));
        if(in_array($arg, ["helmet", "chestplate", "leggings", "boots"], true)){ return $arg; }
        if($item instanceof \pocketmine\item\Sword){ return "sword"; }
        if($item instanceof \pocketmine\item\Axe){ return "axe"; }
        if($item instanceof \pocketmine\item\Pickaxe){ return "pickaxe"; }
        if($item instanceof \pocketmine\item\Shovel || $item instanceof \pocketmine\item\Hoe){ return "tool"; }
        if($item instanceof \pocketmine\item\Armor){
            return match($item->getArmorSlot()){
                \pocketmine\inventory\ArmorInventory::SLOT_HEAD => "helmet",
                \pocketmine\inventory\ArmorInventory::SLOT_CHEST => "chestplate",
                \pocketmine\inventory\ArmorInventory::SLOT_LEGS => "leggings",
                \pocketmine\inventory\ArmorInventory::SLOT_FEET => "boots",
                default => "other",
            };
        }
        return "other";
    }
}
