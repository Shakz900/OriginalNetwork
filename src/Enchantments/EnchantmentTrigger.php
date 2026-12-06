<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

enum EnchantmentTrigger : string{
    case ON_HIT = "on_hit";
    case ON_DAMAGED = "on_damaged";
    case ON_KILL = "on_kill";
    case LOW_HEALTH = "low_health";
    case PASSIVE = "passive";
}
