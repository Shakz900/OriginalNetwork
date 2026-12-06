<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

enum EnchantmentTier : string{
    // Official CosmicPE rarity tiers.
    case SIMPLE = "simple";
    case UNIQUE = "unique";
    case ELITE = "elite";
    case ULTIMATE = "ultimate";
    case LEGENDARY = "legendary";
    case SOUL = "soul";
    case HEROIC = "heroic";
    case MASTERY = "mastery";

    // Legacy tiers retained so existing saved items/configuration remain readable.
    case COMMON = "common";
    case UNCOMMON = "uncommon";
    case RARE = "rare";
    case EPIC = "epic";
    case COSMIC = "cosmic";
}
