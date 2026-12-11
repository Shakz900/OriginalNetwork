<?php

declare(strict_types=1);

namespace Network\Core\Matchmaking;

final class MatchmakingQueue{

    /**
     * Largest party that may queue together. Matches
     * PartyService::MAX_MEMBERS (5v5 team size); kept as a local
     * constant so the queue does not depend on the party service.
     */
    public const MAX_PARTY_SIZE = 5;

    /** @var array<string, array<string, QueueEntry>> */
    private array $queues = [];

    /** @var array<string, string> UUID => queue key */
    private array $playerQueue = [];

    public function enqueue(QueueEntry $entry) : bool{
        if($entry->partyId !== null){
            return false;
        }
        if(isset($this->playerQueue[$entry->uuid])){
            return false;
        }
        $key = $this->queueKey($entry->kitId, $entry->ranked);
        $this->queues[$key][$entry->uuid] = $entry;
        $this->playerQueue[$entry->uuid] = $key;
        return true;
    }

    /**
     * Queue a whole party together (2026-12-11, Wishlist §9).
     * The entry is stored once, keyed by the leader, and every member
     * is marked queued, so the party can only ever enter one match
     * together. Ranked party queue is OFF by design (plugin default):
     * Elo is per-player/per-kit and a party has no defined combined
     * rating, so ranked play stays solo-only — a ranked party entry
     * is refused here, not silently downgraded.
     */
    public function enqueueParty(QueueEntry $entry) : bool{
        if($entry->partyId === null || $entry->memberUuids === []){
            return false;
        }
        if($entry->ranked){
            return false;
        }
        $members = array_values(array_unique($entry->memberUuids));
        if(count($members) < 2 || count($members) > self::MAX_PARTY_SIZE){
            return false;
        }
        if(!in_array($entry->uuid, $members, true)){
            return false;
        }
        foreach($members as $memberUuid){
            if(isset($this->playerQueue[$memberUuid])){
                return false;
            }
        }
        if($this->getPartyEntry($entry->partyId) !== null){
            return false;
        }
        $key = $this->queueKey($entry->kitId, false);
        $this->queues[$key][$entry->uuid] = $entry;
        foreach($members as $memberUuid){
            $this->playerQueue[$memberUuid] = $key;
        }
        return true;
    }

    /**
     * Find an opposing party for a party seeker: same kit, unranked,
     * a different party, and the SAME size, so both sides field equal
     * teams. Returns null when no equal-sized party is waiting.
     */
    public function findPartyOpponent(QueueEntry $seeker, ?int $now = null) : ?QueueEntry{
        if($seeker->partyId === null){
            return null;
        }
        $key = $this->queueKey($seeker->kitId, false);
        $candidates = $this->queues[$key] ?? [];
        $best = null;
        $oldestQueuedAt = PHP_INT_MAX;
        foreach($candidates as $candidate){
            if($candidate->partyId === null || $candidate->partyId === $seeker->partyId){
                continue;
            }
            if(count($candidate->memberUuids) !== count($seeker->memberUuids)){
                continue;
            }
            if($candidate->queuedAt < $oldestQueuedAt){
                $best = $candidate;
                $oldestQueuedAt = $candidate->queuedAt;
            }
        }
        return $best;
    }

    public function getPartyEntry(string $partyId) : ?QueueEntry{
        foreach($this->queues as $entries){
            foreach($entries as $entry){
                if($entry->partyId === $partyId){
                    return $entry;
                }
            }
        }
        return null;
    }

    public function isPartyQueued(string $partyId) : bool{
        return $this->getPartyEntry($partyId) !== null;
    }

    /**
     * Remove a whole party from the queue (leader leaves, member
     * leaves, kick, disband, or match start). Every member's queued
     * marker is cleared, so nobody is left stranded in the queue.
     */
    public function removeParty(string $partyId) : ?QueueEntry{
        $entry = $this->getPartyEntry($partyId);
        if($entry === null){
            return null;
        }
        $key = $this->queueKey($entry->kitId, $entry->ranked);
        unset($this->queues[$key][$entry->uuid]);
        foreach($entry->memberUuids as $memberUuid){
            unset($this->playerQueue[$memberUuid]);
        }
        if(($this->queues[$key] ?? []) === []){
            unset($this->queues[$key]);
        }
        return $entry;
    }

    /**
     * Removing any member of a queued party removes the whole party:
     * a party must never be split across matches, and a party that
     * lost a member mid-queue is no longer the team that queued.
     */
    public function remove(string $uuid) : ?QueueEntry{
        $key = $this->playerQueue[$uuid] ?? null;
        if($key === null){
            return null;
        }
        $entry = $this->queues[$key][$uuid] ?? null;
        if($entry === null){
            // Party entries are keyed by the leader's uuid, so a
            // non-leader member is not a key in this bucket — find the
            // party entry that lists them as a member instead.
            foreach($this->queues[$key] ?? [] as $candidate){
                if($candidate->partyId !== null && in_array($uuid, $candidate->memberUuids, true)){
                    $entry = $candidate;
                    break;
                }
            }
        }
        if($entry !== null && $entry->partyId !== null){
            return $this->removeParty($entry->partyId);
        }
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
            // Solo seekers never match a party entry: a party only
            // plays another equal-sized party (findPartyOpponent).
            if($candidate->partyId !== null || $seeker->partyId !== null){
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
