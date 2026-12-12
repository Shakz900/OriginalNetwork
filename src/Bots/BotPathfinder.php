<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use pocketmine\math\Vector3;
use pocketmine\world\World;

/**
 * Bounded A* over pre-validated standing positions.
 *
 * 2026-12-12 optimisation (measured, see docs/LOAD-TEST-2026-12-12.md):
 * the old implementation keyed every node by "x:y:z" strings, pushed
 * array payloads through SplPriorityQueue, and rebuilt neighbour keys
 * by string concatenation — 9.1ms/route on a maze grid, 24.6ms on an
 * unreachable goal (full 1500-node expansion). This version packs
 * nodes into single integers relative to the start, uses a binary
 * heap over parallel arrays, and pre-converts the walkable set once.
 * Same search semantics: admissible heuristic, diagonal corner-cut
 * prevention, Y steps +1/-1/-2/-3, closest-reachable fallback when
 * the goal cell itself is not walkable. Intelligence is unchanged —
 * only the constant factor and the per-tick budget (PathfindingBudget)
 * changed.
 */
final class BotPathfinder{

    // Packed node: dx+256 (9 bits) | dz+256 (9 bits) | dy+16 (6 bits).
    /** Pack a cell relative to a start cell (public for grid builders). */
    public static function packRelative(int $dx, int $dy, int $dz) : int{
        return self::pack($dx, $dy, $dz);
    }
    private static function pack(int $dx, int $dy, int $dz) : int{
        return (($dx + 256) << 15) | (($dz + 256) << 6) | ($dy + 16);
    }

    /**
     * @param array<string, true> $walkable keyed "x:y:z"
     * @param array{0:int,1:int,2:int} $start
     * @param array{0:int,1:int,2:int} $goal
     * @return list<array{0:int,1:int,2:int}>
     */
    public static function findPath(array $walkable, array $start, array $goal, int $maxExpanded = 1500) : array{
        [$sx, $sy, $sz] = $start;
        // Convert walkable set to packed ints relative to start once.
        $set = [];
        foreach($walkable as $key => $_){
            $parts = explode(":", (string)$key);
            if(count($parts) !== 3){ continue; }
            $dx = (int)$parts[0] - $sx; $dy = (int)$parts[1] - $sy; $dz = (int)$parts[2] - $sz;
            if($dx < -255 || $dx > 255 || $dz < -255 || $dz > 255 || $dy < -15 || $dy > 47){ continue; }
            $set[self::pack($dx, $dy, $dz)] = true;
        }
        return self::findPathPacked($set, $start, $goal, $maxExpanded);
    }

    /**
     * Core A* over a pre-packed walkable set (keys from packRelative).
     * findWorldPath builds this directly — no string keys anywhere on
     * the live path.
     * @param array<int, true> $set
     * @param array{0:int,1:int,2:int} $start
     * @param array{0:int,1:int,2:int} $goal
     * @return list<array{0:int,1:int,2:int}>
     */
    public static function findPathPacked(array $set, array $start, array $goal, int $maxExpanded = 1500) : array{
        [$sx, $sy, $sz] = $start;
        $startNode = self::pack(0, 0, 0);
        $set[$startNode] = true; // start is always valid (bot stands there)
        $gdx = $goal[0] - $sx; $gdy = $goal[1] - $sy; $gdz = $goal[2] - $sz;
        $goalNode = ($gdx >= -255 && $gdx <= 255 && $gdz >= -255 && $gdz <= 255 && $gdy >= -15 && $gdy <= 47)
            ? self::pack($gdx, $gdy, $gdz) : -1;

        // Binary heap over parallel arrays: f-score, node, g-score.
        $heapF = [self::heuristic(0, 0, 0, $gdx, $gdy, $gdz)];
        $heapN = [$startNode];
        $heapG = [0.0];
        $cameFrom = [];
        $gScore = [$startNode => 0.0];
        $closed = [];
        $bestNode = $startNode;
        $bestH = $heapF[0];
        $expanded = 0;
        $endNode = null;
        $limit = max(1, $maxExpanded);
        $dirs = [[1,0],[-1,0],[0,1],[0,-1],[1,1],[1,-1],[-1,1],[-1,-1]];
        $ySteps = [0, 1, -1, -2, -3];

        while($heapN !== [] && $expanded < $limit){
            // Pop min-f.
            $current = $heapN[0]; $currentG = $heapG[0];
            $last = count($heapN) - 1;
            if($last > 0){
                $heapF[0] = $heapF[$last]; $heapN[0] = $heapN[$last]; $heapG[0] = $heapG[$last];
            }
            array_pop($heapF); array_pop($heapN); array_pop($heapG);
            if($last > 0){
                $i = 0; $n = $last;
                while(true){
                    $l = $i * 2 + 1; $r = $l + 1; $min = $i;
                    if($l < $n && $heapF[$l] < $heapF[$min]){ $min = $l; }
                    if($r < $n && $heapF[$r] < $heapF[$min]){ $min = $r; }
                    if($min === $i){ break; }
                    [$heapF[$i], $heapF[$min]] = [$heapF[$min], $heapF[$i]];
                    [$heapN[$i], $heapN[$min]] = [$heapN[$min], $heapN[$i]];
                    [$heapG[$i], $heapG[$min]] = [$heapG[$min], $heapG[$i]];
                    $i = $min;
                }
            }
            if(isset($closed[$current]) || $currentG > ($gScore[$current] ?? INF)){ continue; }
            $closed[$current] = true;
            ++$expanded;
            $cx = (($current >> 15) & 0x1FF) - 256;
            $cz = (($current >> 6) & 0x1FF) - 256;
            $cy = ($current & 0x3F) - 16;
            $h = self::heuristic($cx, $cy, $cz, $gdx, $gdy, $gdz);
            if($h < $bestH){ $bestH = $h; $bestNode = $current; }
            if($current === $goalNode){ $endNode = $current; break; }

            foreach($dirs as [$ddx, $ddz]){
                $nx = $cx + $ddx; $nz = $cz + $ddz;
                if($nx < -255 || $nx > 255 || $nz < -255 || $nz > 255){ continue; }
                $diagonal = $ddx !== 0 && $ddz !== 0;
                if($diagonal
                    && (!isset($set[self::pack($cx + $ddx, $cy, $cz)])
                        || !isset($set[self::pack($cx, $cy, $cz + $ddz)]))){
                    continue; // no corner cutting
                }
                foreach($ySteps as $dyOff){
                    $ny = $cy + $dyOff;
                    if($ny < -15 || $ny > 47){ continue; }
                    $next = self::pack($nx, $ny, $nz);
                    if(!isset($set[$next]) || isset($closed[$next])){ continue; }
                    $tentative = $currentG + ($diagonal ? 1.41421356237 : 1.0) + abs($dyOff) * 0.35;
                    if($tentative >= ($gScore[$next] ?? INF)){ continue; }
                    $cameFrom[$next] = $current;
                    $gScore[$next] = $tentative;
                    // Push.
                    $heapF[] = $tentative + self::heuristic($nx, $ny, $nz, $gdx, $gdy, $gdz);
                    $heapN[] = $next;
                    $heapG[] = $tentative;
                    $i = count($heapN) - 1;
                    while($i > 0){
                        $parent = ($i - 1) >> 1;
                        if($heapF[$parent] <= $heapF[$i]){ break; }
                        [$heapF[$i], $heapF[$parent]] = [$heapF[$parent], $heapF[$i]];
                        [$heapN[$i], $heapN[$parent]] = [$heapN[$parent], $heapN[$i]];
                        [$heapG[$i], $heapG[$parent]] = [$heapG[$parent], $heapG[$i]];
                        $i = $parent;
                    }
                }
            }
        }

        $cursor = $endNode ?? $bestNode;
        if($cursor === $startNode || !isset($cameFrom[$cursor])){ return []; }
        $path = [];
        while($cursor !== $startNode && isset($cameFrom[$cursor])){
            $path[] = [
                $sx + ((($cursor >> 15) & 0x1FF) - 256),
                $sy + (($cursor & 0x3F) - 16),
                $sz + ((($cursor >> 6) & 0x1FF) - 256),
            ];
            $cursor = $cameFrom[$cursor];
        }
        return array_reverse($path);
    }

    /**
     * Builds a small local navigation grid and returns a path toward
     * the target. Searches only loaded nearby terrain; no chunk
     * generation is triggered. Subject to PathfindingBudget: when the
     * tick budget is spent the route is deferred (empty path, caller
     * steers directly and retries next tick) rather than blowing the
     * tick. Solidity is cached per column — the old version called
     * getBlockAt up to 3x per cell.
     */
    public static function findWorldPath(World $world, Vector3 $from, Vector3 $to, int $radius = 8, int $maxExpanded = 1500) : array{
        if(!PathfindingBudget::tryAcquire()){ return []; }
        $t0 = microtime(true);
        $sx = (int) floor($from->x);
        $sy = (int) floor($from->y);
        $sz = (int) floor($from->z);
        $gx = (int) floor($to->x);
        $gy = (int) floor($to->y);
        $gz = (int) floor($to->z);
        $walkable = [];
        $solidCache = [];
        $isSolid = static function(int $x, int $y, int $z) use ($world, &$solidCache) : int{
            $k = ($x << 20) ^ ($z << 6) ^ ($y + 64);
            if(!isset($solidCache[$k])){
                $block = $world->getBlockAt($x, $y, $z);
                $lava = str_contains(strtolower($block->getName()), "lava");
                // bit1: solid floor (never lava); bit2: blocks body/head.
                $solidCache[$k] = ($block->isSolid() && !$lava ? 1 : 0) | ($block->isSolid() || $lava ? 2 : 0);
            }
            return $solidCache[$k];
        };
        for($x = $sx - $radius; $x <= $sx + $radius; ++$x){
            for($z = $sz - $radius; $z <= $sz + $radius; ++$z){
                if(!$world->isChunkLoaded($x >> 4, $z >> 4)){ continue; }
                for($y = max($world->getMinY() + 1, $sy - 4); $y <= min($world->getMaxY() - 2, $sy + 2); ++$y){
                    if(($isSolid($x, $y - 1, $z) & 1) !== 0 && ($isSolid($x, $y, $z) & 2) === 0 && ($isSolid($x, $y + 1, $z) & 2) === 0){
                        $walkable[self::packRelative($x - $sx, $y - $sy, $z - $sz)] = true;
                    }
                }
            }
        }
        $path = self::findPathPacked($walkable, [$sx, $sy, $sz], [$gx, $gy, $gz], $maxExpanded);
        PathfindingBudget::recordRoute((microtime(true) - $t0) * 1000.0);
        return $path;
    }

    /**
     * Stuck detection + recovery: if the bot barely moved toward its
     * goal over the window, sidestep perpendicular (alternating sides)
     * and re-path. Pure so movement code and tests share it.
     * @return array{stuck: bool, offset: array{0: float, 1: float}}
     */
    public static function stuckRecovery(float $moved, float $headingX, float $headingZ, int $attempt) : array{
        if($moved >= 0.5){ return ["stuck" => false, "offset" => [0.0, 0.0]]; }
        $side = $attempt % 2 === 0 ? 1.0 : -1.0;
        $len = max(0.001, hypot($headingX, $headingZ));
        return ["stuck" => true, "offset" => [$headingZ / $len * 6.0 * $side, -$headingX / $len * 6.0 * $side]];
    }

    private static function heuristic(int $x, int $y, int $z, int $gx, int $gy, int $gz) : float{
        // Admissible: matches step costs (1.0 horizontal, 0.35/Y level).
        $dx = abs($x - $gx); $dz = abs($z - $gz);
        return max($dx, $dz) + 0.41421356237 * min($dx, $dz) + (abs($y - $gy) * 0.35);
    }
}
