<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use LogicException;

final class PracticeArenaAllocator{

    private const ARENA_SPACING = 64;
    private const ARENAS_PER_ROW = 10;

    /** @var array<string, PracticeArenaSlot> */
    private array $allocated = [];

    public function allocate(string $matchId) : PracticeArenaSlot{
        if($matchId === ""){
            throw new LogicException("Match ID cannot be empty");
        }
        if(isset($this->allocated[$matchId])){
            return $this->allocated[$matchId];
        }

        $used = [];
        foreach($this->allocated as $slot){
            $used[$slot->index] = true;
        }

        $index = 0;
        while(isset($used[$index])){
            ++$index;
        }

        $slot = new PracticeArenaSlot(
            $index,
            ($index % self::ARENAS_PER_ROW) * self::ARENA_SPACING,
            intdiv($index, self::ARENAS_PER_ROW) * self::ARENA_SPACING
        );
        $this->allocated[$matchId] = $slot;
        return $slot;
    }

    public function release(string $matchId) : void{
        unset($this->allocated[$matchId]);
    }

    /** Arena slot already allocated to a match, or null when it has none. */
    public function slotFor(string $matchId) : ?PracticeArenaSlot{
        return $this->allocated[$matchId] ?? null;
    }

    public function getActiveCount() : int{
        return count($this->allocated);
    }
}
