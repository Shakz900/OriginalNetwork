<?php
declare(strict_types=1);

namespace Network\Core\Tests\Unit;

use Network\Core\Player\OnboardingService;
use PHPUnit\Framework\TestCase;

/**
 * OnboardingService: first-join guided journey (steps 0..6).
 * Pure/uuid paths only — the Player-taking methods (completeStep,
 * claimWelcome) need a Bedrock server and are covered by tests/run.php
 * style checks only where a stub Player exists; they are not exercised
 * here. Rewards are verified through stub callables.
 */
final class OnboardingServiceTest extends TestCase{

    private string $file = "";
    /** @var list<array<string, mixed>> */
    private array $grants = [];

    protected function setUp() : void{
        $this->file = sys_get_temp_dir() . "/originalnetwork-onboarding-unit-" . getmypid() . "-" . bin2hex(random_bytes(4)) . ".json";
        $this->grants = [];
    }

    protected function tearDown() : void{
        @unlink($this->file);
    }

    private function service() : OnboardingService{
        return new OnboardingService(
            $this->file,
            function(string $uuid, int $amount, string $reason) : bool{
                $this->grants[] = ["kind" => "money", "uuid" => $uuid, "amount" => $amount, "reason" => $reason];
                return true;
            },
            function(string $uuid, int $amount) : int{
                $this->grants[] = ["kind" => "tokens", "uuid" => $uuid, "amount" => $amount];
                return $amount;
            },
        );
    }

    public function testNewPlayerStartsAtStepZero() : void{
        $service = $this->service();
        self::assertSame(0, $service->getStep("uuid-new"));
        self::assertFalse($service->isComplete("uuid-new"));
        self::assertStringContainsString("/kit starter", $service->nextInstruction("uuid-new"));
    }

    public function testAdvanceGrantsStepRewardAndMovesOn() : void{
        $service = $this->service();
        self::assertTrue($service->advance("uuid-a", 0));
        self::assertSame(1, $service->getStep("uuid-a"));
        self::assertSame([["kind" => "money", "uuid" => "uuid-a", "amount" => 1000, "reason" => "onboarding step 0 (Welcome)"]], $this->grants);
    }

    public function testAdvanceRejectsSkippedAndRepeatedSteps() : void{
        $service = $this->service();
        self::assertFalse($service->advance("uuid-a", 1), "cannot skip step 0");
        self::assertTrue($service->advance("uuid-a", 0));
        self::assertFalse($service->advance("uuid-a", 0), "cannot replay a completed step");
        self::assertFalse($service->advance("uuid-a", 99), "unknown steps are rejected");
    }

    public function testFullJourneyCompletesAndPaysEveryReward() : void{
        $service = $this->service();
        self::assertFalse($service->recordFactionJoined("uuid-a"), "faction step is not current before welcome");
        for($step = 0; $step <= 6; ++$step){
            self::assertTrue($service->advance("uuid-a", $step), "step $step advances");
        }
        self::assertTrue($service->isComplete("uuid-a"));
        self::assertSame(OnboardingService::COMPLETE, $service->getStep("uuid-a"));
        self::assertStringContainsString("complete", $service->nextInstruction("uuid-a"));
        $money = array_sum(array_map(static fn(array $g): int => $g["kind"] === "money" ? $g["amount"] : 0, $this->grants));
        $tokens = array_sum(array_map(static fn(array $g): int => $g["kind"] === "tokens" ? $g["amount"] : 0, $this->grants));
        self::assertSame(4500, $money, "journey pays $4,500 in total");
        self::assertSame(10, $tokens, "journey pays 10 Quest Tokens in total");
    }

    public function testGrindStepCompletesAtTenActions() : void{
        $service = $this->service();
        $service->advance("uuid-a", 0);
        $service->advance("uuid-a", 1);
        $service->advance("uuid-a", 2);
        self::assertSame(3, $service->getStep("uuid-a"));
        for($i = 0; $i < 9; ++$i){
            self::assertFalse($service->recordGrind("uuid-a"), "9 grind actions do not finish step 3");
        }
        self::assertTrue($service->recordKill("uuid-a"), "the 10th action completes step 3");
        self::assertSame(4, $service->getStep("uuid-a"));
    }

    public function testGrindStepCompletesByEarningFiveHundred() : void{
        $service = $this->service();
        $service->advance("uuid-a", 0);
        $service->advance("uuid-a", 1);
        $service->advance("uuid-a", 2);
        self::assertFalse($service->recordEarn("uuid-a", 499));
        self::assertTrue($service->recordEarn("uuid-a", 1), "$500 earned completes step 3");
        self::assertSame(4, $service->getStep("uuid-a"));
    }

    public function testGrindProgressIsVisible() : void{
        $service = $this->service();
        $service->advance("uuid-a", 0);
        $service->advance("uuid-a", 1);
        $service->advance("uuid-a", 2);
        $service->recordGrind("uuid-a", 4);
        $service->recordEarn("uuid-a", 120);
        $progress = $service->progress("uuid-a");
        self::assertSame(3, $progress["step"]);
        self::assertSame(4, $progress["grind"]);
        self::assertSame(10, $progress["grind_target"]);
        self::assertSame(120, $progress["earned"]);
        self::assertSame(500, $progress["earn_target"]);
        self::assertFalse($progress["complete"]);
    }

    public function testSemanticHooksAdvanceTheirSteps() : void{
        $service = $this->service();
        $service->advance("uuid-a", 0);
        self::assertTrue($service->recordFactionJoined("uuid-a"));
        self::assertTrue($service->recordLandClaimed("uuid-a"));
        // Step 3 needs grind/earn; hooks for 4/5/6 must wait their turn.
        self::assertFalse($service->recordGearUp("uuid-a"));
        for($i = 0; $i < 10; ++$i){
            $service->recordGrind("uuid-a");
        }
        self::assertTrue($service->recordGearUp("uuid-a"));
        self::assertTrue($service->recordFight("uuid-a"));
        self::assertTrue($service->recordRaid("uuid-a"));
        self::assertTrue($service->isComplete("uuid-a"));
    }

    public function testProgressSurvivesReloadAndResetRestarts() : void{
        $service = $this->service();
        $service->advance("uuid-a", 0);
        $service->advance("uuid-a", 1);
        $reloaded = $this->service();
        self::assertSame(2, $reloaded->getStep("uuid-a"));
        $reloaded->reset("uuid-a");
        self::assertSame(0, $reloaded->getStep("uuid-a"));
        self::assertFalse($reloaded->isComplete("uuid-a"));
    }

    public function testStepRewardsArePluginDefaults() : void{
        self::assertSame(["money" => 1000, "xp" => 0, "tokens" => 0], OnboardingService::rewardForStep(0));
        self::assertSame(["money" => 1000, "xp" => 10, "tokens" => 3], OnboardingService::rewardForStep(6));
        self::assertSame(["money" => 0, "xp" => 0, "tokens" => 0], OnboardingService::rewardForStep(99));
    }
}
