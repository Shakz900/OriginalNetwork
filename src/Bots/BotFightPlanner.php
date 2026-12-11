<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * The planning layer above the per-tick combat brain: goals, risk checks,
 * prediction and loot-vs-risk. Pure math, no world access — the owning
 * service feeds it snapshots and executes the verdict.
 *
 * Goals run in priority order: defend the base, regroup when hurt, contest
 * a live event when geared, hunt when a fight is winnable, otherwise gear
 * up and grind. Fights are only taken when the numbers say they are
 * winnable; otherwise the bot baits, regroups or walks away.
 */
final class BotFightPlanner{

    public const GOAL_GEAR_UP = "gear_up";
    public const GOAL_GRIND = "grind";
    public const GOAL_HUNT = "hunt";
    public const GOAL_RAID = "raid";
    public const GOAL_CONTEST = "contest";
    public const GOAL_DEFEND = "defend";
    public const GOAL_REGROUP = "regroup";

    /**
     * Is this fight winnable? Health, gear and numbers each weigh in.
     * @return array{score: float, verdict: string, reason: string}
     * Verdict is one of: fight, bait, regroup, retreat.
     */
    public static function assessFight(
        float $ownHealth,
        float $ownGear,
        float $enemyHealth,
        float $enemyGear,
        int $allies,
        int $enemies
    ) : array{
        $ownHealth = max(0.0, min(1.0, $ownHealth));
        $enemyHealth = max(0.0, min(1.0, $enemyHealth));
        $ownGear = max(0.0, min(1.0, $ownGear));
        $enemyGear = max(0.0, min(1.0, $enemyGear));
        $numbers = max(-1.0, min(1.0, ($allies - $enemies) / 3.0));
        $score = (0.4 * ($ownHealth - $enemyHealth))
            + (0.3 * ($ownGear - $enemyGear))
            + (0.3 * $numbers);
        if($score >= 0.15){
            return ["score" => $score, "verdict" => "fight", "reason" => "health, gear and numbers favour us"];
        }
        if($score <= -0.30){
            return ["score" => $score, "verdict" => "retreat", "reason" => "outmatched on health, gear or numbers"];
        }
        if($allies > 0 && $numbers >= 0.0){
            return ["score" => $score, "verdict" => "bait", "reason" => "even fight with backup nearby: bait them in"];
        }
        return ["score" => $score, "verdict" => "regroup", "reason" => "even fight with no backup: regroup first"];
    }

    /** Linear prediction: where a moving target will be in $ticks ticks. @return array{0: float, 1: float, 2: float} */
    public static function predictPosition(array $position, array $velocity, float $ticks) : array{
        return [
            $position[0] + ($velocity[0] * $ticks),
            $position[1] + ($velocity[1] * $ticks),
            $position[2] + ($velocity[2] * $ticks)
        ];
    }

    /**
     * Intercept point: where to run to cut a fleeing target off, instead of
     * chasing their trail. Two refinement passes are enough at PvP ranges.
     * @return array{0: float, 1: float, 2: float}
     */
    public static function interceptPoint(array $ownPosition, array $targetPosition, array $targetVelocity, float $ownSpeed) : array{
        $ownSpeed = max(0.05, $ownSpeed);
        $predicted = $targetPosition;
        for($i = 0; $i < 2; ++$i){
            $dx = $predicted[0] - $ownPosition[0];
            $dz = $predicted[2] - $ownPosition[2];
            $ticks = sqrt($dx * $dx + $dz * $dz) / $ownSpeed;
            $predicted = self::predictPosition($targetPosition, $targetVelocity, $ticks);
        }
        return $predicted;
    }

    /**
     * Should we chase this target, or is it a trap? Never chase into a spot
     * where this bot already died, never chase while badly hurt into a
     * healthier enemy, and never chase into a bigger group.
     */
    public static function shouldChase(
        float $ownHealth,
        float $enemyHealth,
        int $allies,
        int $enemies,
        bool $targetNearTrapSpot,
        bool $targetHealing
    ) : bool{
        if($targetNearTrapSpot){
            return false;
        }
        if($ownHealth < 0.35 && $enemyHealth > $ownHealth){
            return false;
        }
        if($enemies > $allies + 1){
            return false;
        }
        if($enemyHealth < 0.40){
            return true;
        }
        if($targetHealing){
            return $ownHealth > 0.6;
        }
        return $ownHealth >= $enemyHealth;
    }

    /**
     * Loot vs risk: is the prize worth the danger? A near-certain death
     * needs a big prize; a safe fight is worth taking for almost anything.
     * @return array{loot: float, risk: float, worthIt: bool}
     */
    public static function lootVsRisk(float $lootValue, float $riskScore) : array{
        $riskScore = max(0.0, min(1.0, $riskScore));
        return [
            "loot" => $lootValue,
            "risk" => $riskScore,
            "worthIt" => $lootValue * (1.0 - $riskScore) > 25.0
        ];
    }

    /**
     * Next long-term goal from the faction loop, in priority order.
     * $gearedEnough means the bot's gear can actually contest or hunt.
     */
    public static function nextGoal(
        string $gearStage,
        float $healthRatio,
        bool $baseUnderAttack,
        bool $eventActive,
        bool $gearedEnough
    ) : string{
        if($baseUnderAttack && $healthRatio > 0.35){
            return self::GOAL_DEFEND;
        }
        if($healthRatio <= 0.30){
            return self::GOAL_REGROUP;
        }
        if($eventActive && $gearedEnough){
            return self::GOAL_CONTEST;
        }
        if($gearedEnough && in_array($gearStage, [BotGearProgression::STAGE_GSET, BotGearProgression::STAGE_GOD], true)){
            return self::GOAL_HUNT;
        }
        if($gearStage === BotGearProgression::STAGE_STARTER || $gearStage === BotGearProgression::STAGE_IRON){
            return self::GOAL_GRIND;
        }
        return self::GOAL_GEAR_UP;
    }
}
