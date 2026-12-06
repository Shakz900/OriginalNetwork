<?php

declare(strict_types=1);

namespace Network\Core\Matchmaking;

use InvalidArgumentException;

final class QueueEntry{

    public function __construct(
        public readonly string $uuid,
        public readonly string $playerName,
        public readonly string $kitId,
        public readonly bool $ranked,
        public readonly int $rating,
        public readonly int $queuedAt
    ){
        if($uuid === "" || $playerName === "" || $kitId === ""){
            throw new InvalidArgumentException("Queue entry identity and kit must not be empty");
        }
        if($rating < 0 || $queuedAt < 0){
            throw new InvalidArgumentException("Rating and queue timestamp must be non-negative");
        }
    }
}
