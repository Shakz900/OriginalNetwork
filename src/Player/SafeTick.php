<?php
declare(strict_types=1);

namespace Network\Core\Player;

/**
 * SafeTick — one throwing tick fails that tick, not the plugin.
 *
 * WISHLIST-CHECKLIST.md §8: "scheduled ticks are not individually
 * try/catch-guarded (PocketMine's scheduler logs task exceptions rather
 * than crashing the plugin, but a throwing tick still fails that
 * tick)". PERFORMANCE-2026-12-11.md §1 claims every repeating task IS
 * guarded — the two records disagree, and tickChunk2() is the only
 * tick with a visible try/catch in Main.php. SafeTick is the single
 * uniform mechanism so the claim becomes true everywhere it is wired
 * in: wrap the tick callable, log the failure through the plugin
 * logger, return false, and let the NEXT tick run.
 *
 * Pure except for the injected log callable — the caller supplies the
 * logger (in Main: fn(string $m) : void => $this->getLogger()->error($m)).
 * No PocketMine types, so tests can cover it without a server.
 */
final class SafeTick{
    /**
     * Run one tick safely. Returns true when the tick ran clean, false
     * when it threw (the error is logged, the exception is swallowed).
     */
    public static function run(callable $tick, callable $log, string $label) : bool{
        try{
            $tick();
            return true;
        }catch(\Throwable $exception){
            $log("SafeTick [" . $label . "] failed: " . $exception->getMessage());
            return false;
        }
    }

    /**
     * Wrap a tick callable into a guarded closure for a ClosureTask:
     * SafeTick::wrap(fn() => $this->tickChunk2(), $log, "tickChunk2").
     * The returned closure never throws.
     */
    public static function wrap(callable $tick, callable $log, string $label) : \Closure{
        return static function() use ($tick, $log, $label) : void{
            self::run($tick, $log, $label);
        };
    }
}
