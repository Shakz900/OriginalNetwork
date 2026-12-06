<?php

declare(strict_types=1);

namespace Network\Core\Matchmaking;

final class MatchmakingQueue{

    /** @var array<string, array<string, QueueEntry>> */
    private array $queues = [];

    /** @var array<string, string> UUID => queue key */
    private array $playerQueue = [];

    public function enqueue(QueueEntry $entry) : bool{
        if(isset($this->playerQueue[$entry->uuid])){
            return false;
        }
        $key = $this->queueKey($entry->kitId, $entry->ranked);
        $this->queues[$key][$entry->uuid] = $entry;
        $this->playerQueue[$entry->uuid] = $key;
        return true;
    }

    public function remove(string $uuid) : ?QueueEntry{
        $key = $this->playerQueue[$uuid] ?? null;
        if($key === null){
            return null;
        }
        $entry = $this->queues[$key][$uuid] ?? null;
        unset($this->queues[$key][$uuid], $this->playerQueue[$uuid]);
        if(($this->queues[$key] ?? []) === []){
            unset($this->queues[$key]);
        }
        return $entry;
    }

    public function findOpponent(QueueEntry $seeker, int $ratingWindow = 150, ?int $now = null) : ?QueueEntry{
        $key = $this->queueKey($seeker->kitId, $seeker->ranked);
        $candidates = $this->queues[$key] ?? [];
        $now ??= time();
        $best = null;
        $oldestQueuedAt = PHP_INT_MAX;

        foreach($candidates as $candidate){
            if($candidate->uuid === $seeker->uuid){
                continue;
            }
            $waitSeconds = max(0, $now - $candidate->queuedAt);
            $allowedWindow = $seeker->ranked
                ? $ratingWindow + (intdiv($waitSeconds, 30) * 25)
                : PHP_INT_MAX;
            if(abs($candidate->rating - $seeker->rating) > $allowedWindow){
                continue;
            }
            if($candidate->queuedAt < $oldestQueuedAt){
                $best = $candidate;
                $oldestQueuedAt = $candidate->queuedAt;
            }
        }
        return $best;
    }

    public function count(string $kitId, bool $ranked) : int{
        return count($this->queues[$this->queueKey($kitId, $ranked)] ?? []);
    }

    public function isQueued(string $uuid) : bool{
        return isset($this->playerQueue[$uuid]);
    }

    public function getEntry(string $uuid) : ?QueueEntry{
        $key = $this->playerQueue[$uuid] ?? null;
        return $key === null ? null : ($this->queues[$key][$uuid] ?? null);
    }

    private function queueKey(string $kitId, bool $ranked) : string{
        return strtolower(trim($kitId)) . "|" . ($ranked ? "ranked" : "unranked");
    }
}
