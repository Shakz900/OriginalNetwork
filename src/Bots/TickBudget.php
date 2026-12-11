<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Per-tick time budget — chunk 2 performance pass. A 20 TPS server has
 * 50ms per tick; the AI layer is budgeted 8ms of it so PvP never waits
 * on AI thinking. Work that does not fit is deferred to the next tick
 * instead of overrunning the tick — the scheduler never runs a deferred
 * batch twice in one tick.
 *
 * Pure logic, covered by tests/chunk2.php.
 */
final class TickBudget{
    /** AI work budget per tick: 8ms of the 50ms tick. */
    public const AI_BUDGET_MS = 8.0;
    public const TICK_MS = 50.0;

    private float $startedAt;

    public function __construct(?float $startedAt = null){
        $this->startedAt = $startedAt ?? (microtime(true) * 1000.0);
    }

    public function elapsedMs(?float $nowMs = null) : float{
        return max(0.0, ($nowMs ?? (microtime(true) * 1000.0)) - $this->startedAt);
    }

    public function remainingMs(?float $nowMs = null) : float{
        return self::AI_BUDGET_MS - $this->elapsedMs($nowMs);
    }

    public function hasBudget(?float $nowMs = null) : bool{
        return $this->remainingMs($nowMs) > 0.0;
    }

    /** How many AI can think this tick if each think costs $msPerThink. */
    public static function thinksPerTick(float $msPerThink, float $budgetMs = self::AI_BUDGET_MS) : int{
        if($msPerThink <= 0){ return 0; }
        return (int)floor($budgetMs / $msPerThink);
    }

    /** Fraction of the 50ms tick the AI budget is (16%). */
    public static function budgetShare() : float{
        return self::AI_BUDGET_MS / self::TICK_MS;
    }
}
