<?php
declare(strict_types=1);

namespace Network\Core\Tests\Unit;

use Network\Core\Bots\BotPathfinder;
use PHPUnit\Framework\TestCase;

final class BotPathfinderTest extends TestCase{

    /** @return array<string, true> */
    private function grid(int $minX, int $maxX, int $minZ, int $maxZ, int $y = 0) : array{
        $walkable = [];
        for($x = $minX; $x <= $maxX; ++$x){
            for($z = $minZ; $z <= $maxZ; ++$z){
                $walkable[$x . ":" . $y . ":" . $z] = true;
            }
        }
        return $walkable;
    }

    public function testFindsExactStraightPath() : void{
        $path = BotPathfinder::findPath($this->grid(0, 4, 0, 0), [0, 0, 0], [4, 0, 0]);
        self::assertCount(4, $path);
        self::assertSame([4, 0, 0], $path[array_key_last($path)]);
    }

    public function testRoutesAroundBlockedCellToExactGoal() : void{
        $walkable = $this->grid(0, 4, 0, 2);
        unset($walkable["2:0:1"]);
        $path = BotPathfinder::findPath($walkable, [0, 0, 1], [4, 0, 1], 300);
        self::assertNotEmpty($path);
        self::assertSame([4, 0, 1], $path[array_key_last($path)]);
        self::assertNotContains([2, 0, 1], $path);
    }

    public function testObstructedGoalFallsBackToClosestReachableWaypoint() : void{
        $path = BotPathfinder::findPath($this->grid(0, 2, 0, 0), [0, 0, 0], [3, 0, 0], 20);
        self::assertSame([[1, 0, 0], [2, 0, 0]], $path);
    }

    public function testCannotCutBlockedDiagonalCorner() : void{
        $walkable = [
            "0:0:0" => true,
            "1:0:1" => true
        ];
        self::assertSame([], BotPathfinder::findPath($walkable, [0, 0, 0], [1, 0, 1]));
    }

    public function testSupportsSingleBlockStepUp() : void{
        $walkable = [
            "0:0:0" => true,
            "1:1:0" => true
        ];
        $path = BotPathfinder::findPath($walkable, [0, 0, 0], [1, 1, 0]);
        self::assertSame([[1, 1, 0]], $path);
    }

    /**
     * Audit regression: a winding 40-row corridor needs ~820 expansions.
     * The old 600-node search limit returned a partial path that stopped
     * mid-corridor; the raised 1500 limit reaches the goal.
     */
    public function testLongWindingCorridorReachesGoal() : void{
        $walkable = [];
        for($z = 0; $z < 40; ++$z){
            if($z % 2 === 0){
                for($x = 0; $x < 40; ++$x){
                    $walkable[$x . ":0:" . $z] = true;
                }
            }else{
                $x = ($z % 4 === 1) ? 39 : 0;
                $walkable[$x . ":0:" . $z] = true;
            }
        }
        $partial = BotPathfinder::findPath($walkable, [0, 0, 0], [0, 0, 39], 600);
        self::assertNotSame([0, 0, 39], $partial[array_key_last($partial)] ?? null);
        $path = BotPathfinder::findPath($walkable, [0, 0, 0], [0, 0, 39]);
        self::assertNotEmpty($path);
        self::assertSame([0, 0, 39], $path[array_key_last($path)]);
    }

    public function testUnreachableGoalReturnsPartialPathNotEmpty() : void{
        $walkable = $this->grid(0, 2, 0, 0);
        $path = BotPathfinder::findPath($walkable, [0, 0, 0], [9, 0, 0]);
        self::assertNotEmpty($path);
        self::assertSame([2, 0, 0], $path[array_key_last($path)]);
    }
}
