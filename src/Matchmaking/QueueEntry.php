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
        public readonly int $queuedAt,
        /**
         * Party queue: null for a solo entry. A party entry is keyed by
         * its leader's uuid; $memberUuids holds every member (including
         * the leader) so the queue can never split a party across
         * different matches. Parties queue UNRANKED only — see
         * MatchmakingQueue::enqueueParty.
         */
        public readonly ?string $partyId = null,
        public readonly array $memberUuids = []
    ){
        if($uuid === "" || $playerName === "" || $kitId === ""){
            throw new InvalidArgumentException("Queue entry identity and kit must not be empty");
        }
        if($rating < 0 || $queuedAt < 0){
            throw new InvalidArgumentException("Rating and queue timestamp must be non-negative");
        }
        if($partyId !== null && (!in_array($uuid, $memberUuids, true) || count($memberUuids) < 2)){
            throw new InvalidArgumentException("A party queue entry must list at least two members including its leader");
        }
    }
}
