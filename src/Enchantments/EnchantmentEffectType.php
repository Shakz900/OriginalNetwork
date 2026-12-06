<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

enum EnchantmentEffectType : string{
    case HEAL = "heal";
    case DAMAGE_BOOST = "damage_boost";
    case DAMAGE_REDUCTION = "damage_reduction";
    case SLOW = "slow";
    case WEAKNESS = "weakness";
    case REGENERATION = "regeneration";
    case SHIELD = "shield";
    case DURABILITY = "durability";
}
