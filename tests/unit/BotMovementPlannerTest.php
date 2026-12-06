<?php
declare(strict_types=1);

namespace Network\Core\Tests\Unit;

use Network\Core\Bots\BotAction;
use Network\Core\Bots\BotMovementPlanner;
use PHPUnit\Framework\TestCase;

final class BotMovementPlannerTest extends TestCase{

    public function testApproachMovesTowardTarget() : void{
        $motion = BotMovementPlanner::calculate(BotAction::APPROACH, 10.0, 0.8, 1.0, 0.0);
        self::assertGreaterThan(0.0, $motion["x"]);
        self::assertGreaterThan(0.0, ($motion["x"] * 1.0) + ($motion["z"] * 0.0));
    }

    public function testRetreatMovesAwayFromTarget() : void{
        $motion = BotMovementPlanner::calculate(BotAction::RETREAT, 1.0, 0.8, 1.0, 0.0);
        self::assertLessThan(0.0, $motion["x"]);
    }

    public function testStrafeIsLateralAtPreferredRange() : void{
        $motion = BotMovementPlanner::calculate(BotAction::STRAFE_LEFT, 2.65, 0.8, 1.0, 0.0);
        self::assertLessThan(0.000001, abs($motion["x"]));
        self::assertGreaterThan(0.0, $motion["z"]);
    }

    public function testMovementSkillIsClamped() : void{
        $low = BotMovementPlanner::calculate(BotAction::APPROACH, 10.0, -5.0, 1.0, 0.0);
        $high = BotMovementPlanner::calculate(BotAction::APPROACH, 10.0, 5.0, 1.0, 0.0);
        self::assertEqualsWithDelta(0.38, $low["x"], 0.000001);
        self::assertEqualsWithDelta(0.51, $high["x"], 0.000001);
    }
}
