<?php
declare(strict_types=1);

namespace Network\Core\Player;

use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\CompoundTag;

/**
 * Live-layer pet items. Pet identity lives in the same "ON" NBT compound
 * the enchantment codec uses, so it never shows as a lore marker. The item
 * itself is an Egg (a pet is a living creature in your inventory); Rare
 * Candy is Sugar. Lore shows the wiki ability text, max level and category
 * in human-readable form only.
 */
final class InventoryPetItems{
    public static function makePetItem(string $petId, int $level = 1) : ?Item{
        $pet = InventoryPetCatalog::get($petId);
        if($pet === null){ return null; }
        $item = VanillaItems::EGG()
            ->setCustomName("§d" . $pet["name"] . " Pet §7[Lv " . $level . "]")
            ->setLore([
                "§7" . $pet["effect"]["detail"],
                "§8Max level: " . $pet["max_level"] . " §7| Category: " . $pet["category"],
                "§eRight-click to use §7— §f/pets §7for all your pets.",
            ]);
        $tag = $item->getNamedTag();
        $on = CompoundTag::create();
        $on->setString("pet_id", $petId);
        $on->setInt("pet_level", $level);
        $tag->setTag("ON", $on);
        $item->setNamedTag($tag);
        return $item;
    }

    public static function makeRareCandy() : Item{
        $item = VanillaItems::SUGAR()
            ->setCustomName("§dRare Candy")
            ->setLore([
                "§7Apply to a pet: +1 level.",
                "§cOnly one Rare Candy per pet every 24 hours.",
                "§eHold a pet and run §f/pet candy§e.",
            ]);
        $tag = $item->getNamedTag();
        $on = CompoundTag::create();
        $on->setByte("rare_candy", 1);
        $tag->setTag("ON", $on);
        $item->setNamedTag($tag);
        return $item;
    }

    public static function petIdOf(Item $item) : ?string{
        $on = $item->getNamedTag()->getTag("ON");
        if(!$on instanceof CompoundTag){ return null; }
        $id = $on->getString("pet_id", "");
        return $id !== "" && InventoryPetCatalog::exists($id) ? $id : null;
    }

    public static function isRareCandy(Item $item) : bool{
        $on = $item->getNamedTag()->getTag("ON");
        if(!$on instanceof CompoundTag){ return false; }
        return $on->getByte("rare_candy", 0) !== 0;
    }

    /** Refresh the level shown on a pet item after it levels up. */
    public static function withLevel(Item $item, int $level) : Item{
        $id = self::petIdOf($item);
        if($id === null){ return $item; }
        $pet = InventoryPetCatalog::get($id);
        if($pet === null){ return $item; }
        $item->setCustomName("§d" . $pet["name"] . " Pet §7[Lv " . $level . "]");
        $on = $item->getNamedTag()->getTag("ON");
        if($on instanceof CompoundTag){ $on->setInt("pet_level", $level); $item->getNamedTag()->setTag("ON", $on); }
        return $item;
    }
}
