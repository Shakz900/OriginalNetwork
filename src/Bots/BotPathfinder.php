<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use pocketmine\math\Vector3;
use pocketmine\world\World;
use SplPriorityQueue;

final class BotPathfinder{

    /**
     * A bounded A* search over pre-validated standing positions.
     * Each node is [x, y, z]. The walkable map is keyed as "x:y:z".
     *
     * @param array<string, true> $walkable
     * @param array{0:int,1:int,2:int} $start
     * @param array{0:int,1:int,2:int} $goal
     * @return list<array{0:int,1:int,2:int}>
     */
    public static function findPath(array $walkable, array $start, array $goal, int $maxExpanded = 1500) : array{
        $startKey = self::key($start[0], $start[1], $start[2]);
        if(!isset($walkable[$startKey])){
            $walkable[$startKey] = true;
        }
        // The start is where the bot stands, so it is always a valid node.
        // The goal is deliberately NOT force-added: when the goal cell is
        // not walkable (obstructed / outside the map), A* must fall back
        // to the closest reachable node (bestNode) instead of pretending
        // the goal is reachable and routing the bot into a wall.
        $goalKey = self::key($goal[0], $goal[1], $goal[2]);

        $open = new SplPriorityQueue();
        $open->setExtractFlags(SplPriorityQueue::EXTR_DATA);
        $open->insert(["node" => $start, "g" => 0.0], -self::heuristic($start, $goal));
        $cameFrom = [];
        $gScore = [$startKey => 0.0];
        $closed = [];
        $bestKey = $startKey;
        $bestNode = $start;
        $bestHeuristic = self::heuristic($start, $goal);
        $expanded = 0;
        $endKey = null;

        while(!$open->isEmpty() && $expanded < max(1, $maxExpanded)){
            $entry = $open->extract();
            $current = $entry["node"];
            $currentG = (float) $entry["g"];
            $currentKey = self::key($current[0], $current[1], $current[2]);
            if(isset($closed[$currentKey]) || $currentG > ($gScore[$currentKey] ?? INF)){
                continue;
            }
            $closed[$currentKey] = true;
            ++$expanded;

            $h = self::heuristic($current, $goal);
            if($h < $bestHeuristic){
                $bestHeuristic = $h;
                $bestNode = $current;
                $bestKey = $currentKey;
            }
            // Reach the requested waypoint, not merely a nearby block; obstructed goals still fall back to the closest reachable node.
            if($currentKey === self::key($goal[0], $goal[1], $goal[2])){
                $endKey = $currentKey;
                break;
            }

            foreach([[1,0],[-1,0],[0,1],[0,-1],[1,1],[1,-1],[-1,1],[-1,-1]] as [$dx, $dz]){
                $nx = $current[0] + $dx;
                $nz = $current[2] + $dz;
                $diagonal = $dx !== 0 && $dz !== 0;
                if($diagonal){
                    if(!isset($walkable[self::key($current[0] + $dx, $current[1], $current[2])])
                        || !isset($walkable[self::key($current[0], $current[1], $current[2] + $dz)])){
                        continue;
                    }
                }
                foreach([$current[1], $current[1] + 1, $current[1] - 1, $current[1] - 2, $current[1] - 3] as $ny){
                    $nextKey = self::key($nx, $ny, $nz);
                    if(!isset($walkable[$nextKey]) || isset($closed[$nextKey])){
                        continue;
                    }
                    $stepCost = ($diagonal ? 1.41421356237 : 1.0) + (abs($ny - $current[1]) * 0.35);
                    $tentative = $currentG + $stepCost;
                    if($tentative >= ($gScore[$nextKey] ?? INF)){
                        continue;
                    }
                    $cameFrom[$nextKey] = $currentKey;
                    $gScore[$nextKey] = $tentative;
                    $next = [$nx, $ny, $nz];
                    $open->insert(["node" => $next, "g" => $tentative], -($tentative + self::heuristic($next, $goal)));
                }
            }
        }

        $cursor = $endKey ?? $bestKey;
        if($cursor === $startKey || !isset($cameFrom[$cursor])){
            return [];
        }
        $path = [];
        while($cursor !== $startKey && isset($cameFrom[$cursor])){
            $path[] = self::parseKey($cursor);
            $cursor = $cameFrom[$cursor];
        }
        return array_reverse($path);
    }

    /**
     * Builds a small local navigation grid and returns a path toward the target.
     * Searches only loaded nearby terrain; no chunk generation is triggered.
     */
    public static function findWorldPath(World $world, Vector3 $from, Vector3 $to, int $radius = 8, int $maxExpanded = 1500) : array{
        $sx = (int) floor($from->x);
        $sy = (int) floor($from->y);
        $sz = (int) floor($from->z);
        $gx = (int) floor($to->x);
        $gy = (int) floor($to->y);
        $gz = (int) floor($to->z);
        $walkable = [];
        for($x = $sx - $radius; $x <= $sx + $radius; ++$x){
            for($z = $sz - $radius; $z <= $sz + $radius; ++$z){
                if(!$world->isChunkLoaded($x >> 4, $z >> 4)){
                    continue;
                }
                for($y = max($world->getMinY() + 1, $sy - 4); $y <= min($world->getMaxY() - 2, $sy + 2); ++$y){
                    $floor = $world->getBlockAt($x, $y - 1, $z);
                    if($floor->isSolid() && !str_contains(strtolower($floor->getName()), "lava")
                        && !$world->getBlockAt($x, $y, $z)->isSolid()
                        && !$world->getBlockAt($x, $y + 1, $z)->isSolid()){
                        $walkable[self::key($x, $y, $z)] = true;
                    }
                }
            }
        }
        return self::findPath($walkable, [$sx, $sy, $sz], [$gx, $gy, $gz], $maxExpanded);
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

    private static function heuristic(array $node, array $goal) : float{
        // Admissible: matches the step cost used in findPath (1.0 horizontal,
        // 0.35 per Y level). The old 1.2 Y factor overestimated ~3.4x and made
        // A* prefer long flat detours over a single step up.
        return sqrt(($node[0] - $goal[0]) ** 2 + ($node[2] - $goal[2]) ** 2) + (abs($node[1] - $goal[1]) * 0.35);
    }

    private static function key(int $x, int $y, int $z) : string{
        return $x . ":" . $y . ":" . $z;
    }

    /** @return array{0:int,1:int,2:int} */
    private static function parseKey(string $key) : array{
        $parts = explode(":", $key);
        return [(int) $parts[0], (int) $parts[1], (int) $parts[2]];
    }
}
