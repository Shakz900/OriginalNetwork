<?php

declare(strict_types=1);

namespace Network\Core\Bots;

enum BotRole : string{
    case ATTACKER = "attacker";
    case DEFENDER = "defender";
    case SUPPORT = "support";
    case TANK = "tank";
    case ARCHER = "archer";
}
