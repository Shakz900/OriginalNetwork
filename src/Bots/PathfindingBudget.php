<?php
declare(strict_types=1);
namespace Network\Core\Bots;

/**
 * Measurable pathfinding performance budget (2026-12-12 perf pass).
 *
 * Before this, pathfinding was "budget-gated" only by maxExpanded per
 * route: 40 bots re-pathing in one tick could each spend ~10ms and
 * blow the 50ms tick, with no measurement. Now:
 *  - at most MAX_ROUTES_PER_TICK routes start per server tick;
 *  - at most BUDGET_MS_PER_TICK of pathfinding time per tick
 *    (halved automatically when TPS < 15, quartered below 10 —
 *    scheduling/caching absorbs load before decision quality is cut);
 *  - a route that cannot start is DEFERRED (counted, caller steers
 *    directly this tick and retries next tick), never queued forever;
 *  - stats() exposes routes/deferred/ms so the load test and
 *    /network perf can prove the budget holds.
 * Pure + static so every caller shares one budget; Main resets it
 * once per tick via beginTick().
 */
final class PathfindingBudget{
    public const BUDGET_MS_PER_TICK = 2.5;
    public const MAX_ROUTES_PER_TICK = 6;
    public const MAX_EXPANDED_DEFAULT = 900;

    private static int $tick = -1;
    private static int $routesThisTick = 0;
    private static float $msThisTick = 0.0;
    private static float $tps = 20.0;
    private static int $totalRoutes = 0;
    private static int $totalDeferred = 0;
    private static float $totalMs = 0.0;
    private static float $worstRouteMs = 0.0;

    public static function beginTick(int $tick, float $tps = 20.0) : void{
        if($tick === self::$tick){ return; }
        self::$tick = $tick;
        self::$routesThisTick = 0;
        self::$msThisTick = 0.0;
        self::$tps = $tps;
    }
    public static function budgetMs() : float{
        if(self::$tps < 10.0){ return self::BUDGET_MS_PER_TICK / 4.0; }
        if(self::$tps < 15.0){ return self::BUDGET_MS_PER_TICK / 2.0; }
        return self::BUDGET_MS_PER_TICK;
    }
    /** May a route start now? Deferred routes are counted, not hidden. */
    public static function tryAcquire() : bool{
        if(self::$routesThisTick >= self::MAX_ROUTES_PER_TICK
            || self::$msThisTick >= self::budgetMs()){
            self::$totalDeferred++;
            return false;
        }
        self::$routesThisTick++;
        return true;
    }
    public static function recordRoute(float $ms) : void{
        self::$msThisTick += $ms;
        self::$totalMs += $ms;
        self::$totalRoutes++;
        self::$worstRouteMs = max(self::$worstRouteMs, $ms);
    }
    /** @return array{routes:int,deferred:int,total_ms:float,avg_ms:float,worst_ms:float,budget_ms:float,max_routes:int,tps:float} */
    public static function stats() : array{
        return [
            "routes" => self::$totalRoutes,
            "deferred" => self::$totalDeferred,
            "total_ms" => round(self::$totalMs, 2),
            "avg_ms" => self::$totalRoutes > 0 ? round(self::$totalMs / self::$totalRoutes, 3) : 0.0,
            "worst_ms" => round(self::$worstRouteMs, 3),
            "budget_ms" => self::budgetMs(),
            "max_routes" => self::MAX_ROUTES_PER_TICK,
            "tps" => self::$tps,
        ];
    }
    public static function resetStats() : void{
        self::$tick = -1; self::$routesThisTick = 0; self::$msThisTick = 0.0;
        self::$totalRoutes = 0; self::$totalDeferred = 0;
        self::$totalMs = 0.0; self::$worstRouteMs = 0.0; self::$tps = 20.0;
    }
}
