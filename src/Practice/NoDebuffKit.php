<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;
use pocketmine\player\GameMode;
use pocketmine\player\Player;

final class NoDebuffKit{

    public const ID = "nodebuff";

    public function apply(Player $player) : void{
        $inventory = $player->getInventory();
        $armor = $player->getArmorInventory();

        $inventory->clearAll();
        $armor->clearAll();

        $inventory->setItem(0, VanillaItems::DIAMOND_SWORD());
        $inventory->setItem(1, VanillaItems::ENDER_PEARL()->setCount(16));
        $inventory->setItem(2, VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $inventory->setItem(3, VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $inventory->setItem(4, VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $inventory->setItem(5, VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $inventory->setItem(6, VanillaItems::SPLASH_POTION()->setType(PotionType::SWIFTNESS()));
        $inventory->setItem(7, VanillaItems::SPLASH_POTION()->setType(PotionType::SWIFTNESS()));
        $inventory->setItem(8, VanillaItems::GOLDEN_APPLE()->setCount(4));
        $inventory->setHeldItemIndex(0);

        $armor->setContents([
            0 => VanillaItems::DIAMOND_HELMET(),
            1 => VanillaItems::DIAMOND_CHESTPLATE(),
            2 => VanillaItems::DIAMOND_LEGGINGS(),
            3 => VanillaItems::DIAMOND_BOOTS()
        ]);

        $player->setGamemode(GameMode::SURVIVAL());
        $player->setHealth((float) $player->getMaxHealth());
        $player->getHungerManager()->setFood(20.0);
        $player->getHungerManager()->setSaturation(20.0);
    }
}
