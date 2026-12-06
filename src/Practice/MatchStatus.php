<?php

declare(strict_types=1);

namespace Network\Core\Practice;

enum MatchStatus : string{
    case WAITING = "waiting";
    case STARTING = "starting";
    case ACTIVE = "active";
    case COMPLETED = "completed";
    case CANCELLED = "cancelled";

    public function isTerminal() : bool{
        return $this === self::COMPLETED || $this === self::CANCELLED;
    }
}
