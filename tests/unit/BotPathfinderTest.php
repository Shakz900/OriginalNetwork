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
}
