<?php

declare(strict_types=1);

namespace Network\Core\Bots;

enum BotAction : string{
    case APPROACH = "approach";
    case ATTACK = "attack";
    case STRAFE_LEFT = "strafe_left";
    case STRAFE_RIGHT = "strafe_right";
    case HEAL = "heal";
    case RETREAT = "retreat";
    case GUARD = "guard";
    case PROTECT_TEAMMATE = "protect_teammate";
    case REPOSITION = "reposition";
}
