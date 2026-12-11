<?php
declare(strict_types=1);

namespace Network\Core\Tests\Unit;

use Network\Core\Player\DailyRewardService;
use PHPUnit\Framework\TestCase;

/**
 * DailyRewardService: UTC-calendar-day login streaks.
 * The Player-taking method (claimDaily) needs a Player object and is
 * exercised in tests/run.php via a lightweight stub; this file covers
 * the pure reward/streak maths plus the uuid-based streak state, using
 * a clock override so no real dates are involved.
 */
final class DailyRewardServiceTest extends TestCase{

    private string $file = "";
    /** @var list<array<string, mixed>> */
    private array $grants = [];
    private int $now;

    protected function setUp() : void{
        $this->file = sys_get_temp_dir() . "/originalnetwork-daily-unit-" . getmypid() . "-" . bin2hex(random_bytes(4)) . ".json";
        $this->grants = [];
        // 2026-12-11 12:00:00 UTC.
        $this->now = (int) gmmktime(12, 0, 0, 12, 11, 2026);
    }

    protected function tearDown() : void{
        @unlink($this->file);
    }

    private function service(?int $now = null) : DailyRewardService{
        $clock = $now ?? $this->now;
        return new DailyRewardService(
            $this->file,
            function(string $uuid, int $amount, string $reason) : bool{
                $this->grants[] = ["kind" => "money", "uuid" => $uuid, "amount" => $amount];
                return true;
            },
            function(string $uuid, int $amount) : int{
                $this->grants[] = ["kind" => "tokens", "uuid" => $uuid, "amount" => $amount];
                return $amount;
            },
            null,
            static fn() : int => $clock,
        );
    }

    public function testRewardTableScalesWithStreak() : void{
        self::assertSame(["money" => 500, "tokens" => 0, "crate_key" => null], DailyRewardService::rewardForStreak(1));
        self::assertSame(["money" => 750, "tokens" => 0, "crate_key" => null], DailyRewardService::rewardForStreak(2));
        self::assertSame(["money" => 1000, "tokens" => 1, "crate_key" => null], DailyRewardService::rewardForStreak(3));
        self::assertSame(["money" => 1250, "tokens" => 1, "crate_key" => null], DailyRewardService::rewardForStreak(4));
        self::assertSame(["money" => 1500, "tokens" => 2, "crate_key" => "cosmic"], DailyRewardService::rewardForStreak(5));
        self::assertSame(DailyRewardService::rewardForStreak(5), DailyRewardService::rewardForStreak(30), "day 5+ repeats the day-5 reward");
        self::assertSame(DailyRewardService::rewardForStreak(1), DailyRewardService::rewardForStreak(0), "streak clamps to day 1");
    }

    public function testYesterdayDetectionIsCalendarBased() : void{
        self::assertTrue(DailyRewardService::isYesterday("2026-12-10", "2026-12-11"));
        self::assertFalse(DailyRewardService::isYesterday("2026-12-11", "2026-12-11"));
        self::assertFalse(DailyRewardService::isYesterday("2026-12-09", "2026-12-11"));
        self::assertTrue(DailyRewardService::isYesterday("2026-12-31", "2027-01-01"), "year boundary still counts as yesterday");
    }

    public function testSecondsUntilNextClaim() : void{
        self::assertSame(43200, DailyRewardService::secondsUntilNextClaim($this->now), "noon UTC leaves 12h until midnight");
        self::assertSame(1, DailyRewardService::secondsUntilNextClaim($this->now + 43199));
        self::assertSame("2d 4h 12m", DailyRewardService::formatRemaining(2 * 86400 + 4 * 3600 + 12 * 60));
        self::assertSame("now", DailyRewardService::formatRemaining(0));
    }

    public function testNewPlayerCanClaimAndHasNoStreak() : void{
        $service = $this->service();
        self::assertSame(0, $service->streak("uuid-new"));
        self::assertTrue($service->canClaim("uuid-new"));
        self::assertNull($service->lastClaimDate("uuid-new"));
        self::assertSame(0, $service->nextClaimIn("uuid-new"));
    }

    public function testStreakStatePersistsAcrossReloads() : void{
        // claimDaily needs a Player, so seed the JSON the way claimDaily
        // would have written it, then verify the uuid-based readers.
        file_put_contents($this->file, json_encode([
            "version" => 1,
            "players" => ["uuid-a" => ["streak" => 3, "last_claim" => "2026-12-11"]],
        ]));
        $reloaded = $this->service();
        self::assertSame(3, $reloaded->streak("uuid-a"));
        self::assertFalse($reloaded->canClaim("uuid-a"), "already claimed today");
        self::assertSame("2026-12-11", $reloaded->lastClaimDate("uuid-a"));
        self::assertSame(43200, $reloaded->nextClaimIn("uuid-a"), "next claim opens at UTC midnight");
    }

    public function testMissedDayBreaksTheStreak() : void{
        file_put_contents($this->file, json_encode([
            "version" => 1,
            "players" => ["uuid-a" => ["streak" => 4, "last_claim" => "2026-12-09"]],
        ]));
        $service = $this->service();
        self::assertSame(0, $service->streak("uuid-a"), "last claim two days ago means the streak is gone");
        self::assertTrue($service->canClaim("uuid-a"));
    }

    public function testYesterdayKeepsTheStreakAlive() : void{
        file_put_contents($this->file, json_encode([
            "version" => 1,
            "players" => ["uuid-a" => ["streak" => 4, "last_claim" => "2026-12-10"]],
        ]));
        $service = $this->service();
        self::assertSame(4, $service->streak("uuid-a"));
        self::assertTrue($service->canClaim("uuid-a"));
    }

    public function testDailySummaryLineCoversClaimQuestsAndKoth() : void{
        $line = DailyRewardService::dailySummaryLine(2, true, 1, 3, true, 600);
        self::assertStringContainsString("Daily reward ready", $line);
        self::assertStringContainsString("$1,000", $line);
        self::assertStringContainsString("day 3 streak", $line);
        self::assertStringContainsString("Daily quests: 1/3 unclaimed", $line);
        self::assertStringContainsString("KOTH is LIVE", $line);
        self::assertStringContainsString("10m left", $line);

        $claimed = DailyRewardService::dailySummaryLine(5, false, 0, 3, false, null, 3600);
        self::assertStringContainsString("Daily reward claimed", $claimed);
        self::assertStringContainsString("5-day streak", $claimed);
        self::assertStringContainsString("Next KOTH in 1h", $claimed);
    }
}
