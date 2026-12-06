<?php

declare(strict_types=1);

namespace Network\Core\Bots;

enum BotDifficulty : string{
    case BEGINNER = "beginner";
    case CASUAL = "casual";
    case COMPETITIVE = "competitive";
    case ADVANCED = "advanced";
    case ELITE = "elite";
}
