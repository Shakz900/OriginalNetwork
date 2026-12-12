<?php
declare(strict_types=1);

namespace Network\Core\UI;

use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\player\Player;

/** Small glass-pane helpers shared by the virtual windows (trade, menus). */
final class VirtualGlass{
    public static function pane(DyeColor $color, string $name, array $lore = []) : Item{
        $pane = VanillaBlocks::STAINED_GLASS_PANE();
        if(method_exists($pane, "setColor")){ $pane->setColor($color); }
        $item = $pane->asItem();
        $item->setCustomName($name);
        if($lore !== []){ $item->setLore($lore); }
        return $item;
    }

    public static function divider() : Item{ return self::pane(DyeColor::GRAY(), "§8—"); }
    public static function lime(string $name, array $lore = []) : Item{ return self::pane(DyeColor::LIME(), $name, $lore); }
    public static function red(string $name, array $lore = []) : Item{ return self::pane(DyeColor::RED(), $name, $lore); }
}
