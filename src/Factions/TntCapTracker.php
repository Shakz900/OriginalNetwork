<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/** Server-wide TNT cap (wiki Cannoning): 500 active TNT, including custom TNT and boss/event TNT. Pure logic. */
final class TntCapTracker{
    public const CAP = 500;

    private int $active = 0;

    public function tryAcquire(int $count = 1) : bool{
        if($count < 1 || $this->active + $count > self::CAP){ return false; }
        $this->active += $count;
        return true;
    }

    public function release(int $count = 1) : void{ $this->active = max(0, $this->active - max(0, $count)); }

    public function active() : int{ return $this->active; }

    public function remaining() : int{ return self::CAP - $this->active; }

    public function isFull() : bool{ return $this->active >= self::CAP; }
}
