<?php
declare(strict_types=1);

namespace Network\Core\Player;

/**
 * Combat tags (wiki: 15-second combat tag — the standard duration; the
 * 1-minute timer on KOTH capture is a separate KOTH rule, not this one).
 *
 * A combat tag is what makes the Stellar /well refuse a toss, the End
 * exit portal refuse a teleport, and (elsewhere) warps refuse while
 * fighting. Pure state with injectable time so the maths is unit-testable;
 * CombatTagListener owns the live instance and tags both parties on PvP
 * damage.
 */
final class CombatTagService{
    /** Wiki standard combat-tag duration. */
    public const DURATION_SECONDS = 15;

    /** @var array<string, int> player uuid => tagged until (unix) */
    private array $taggedUntil = [];

    public function tag(string $uuid, ?int $now = null, int $seconds = self::DURATION_SECONDS) : void{
        if($uuid === ""){ return; }
        $this->taggedUntil[$uuid] = ($now ?? time()) + max(0, $seconds);
    }

    public function isTagged(string $uuid, ?int $now = null) : bool{
        return $this->remaining($uuid, $now) > 0;
    }

    public function remaining(string $uuid, ?int $now = null) : int{
        $now ??= time();
        return max(0, ($this->taggedUntil[$uuid] ?? 0) - $now);
    }

    public function clear(string $uuid) : void{ unset($this->taggedUntil[$uuid]); }
}
