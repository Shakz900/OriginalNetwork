<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class BotCombatBrain{

    /**
     * How hard a difficulty presses: higher aggression holds fights longer,
     * pearls from closer, punishes healing sooner and gapples later.
     */
    public static function aggression(BotDifficulty $difficulty) : float{
        return match($difficulty){
            BotDifficulty::BEGINNER => 0.6,
            BotDifficulty::CASUAL => 0.8,
            BotDifficulty::COMPETITIVE => 1.0,
            BotDifficulty::ADVANCED => 1.1,
            BotDifficulty::ELITE => 1.25
        };
    }

    public function decide(
        BotProfile $profile,
        CombatSnapshot $state,
        PlayerTendencyTracker $opponent,
        BotRole $role = BotRole::ATTACKER,
        ?BotAction $lastAction = null,
        ?BotPersonality $personality = null
    ) : BotAction{
        $aggression = max(0.4, min(1.5, self::aggression($profile->difficulty) + ($personality?->aggressionBonus() ?? 0.0)));
        // Hysteresis: do not flip-flop every tick. A retreating bot keeps
        // retreating until it has recovered past the threshold + a margin,
        // and an attacking bot keeps pressing while the target is in range.
        $retreatThreshold = match($role){
            BotRole::SUPPORT => 0.36,
            BotRole::DEFENDER => 0.30,
            BotRole::ARCHER => 0.30,
            BotRole::ATTACKER => 0.27,
            BotRole::TANK => 0.23,
            BotRole::ENGINEER => 0.34
        };
        // Aggressive difficulties hold the fight longer before disengaging.
        $retreatThreshold = max(0.15, $retreatThreshold - ($aggression - 1.0) * 0.05 + ($personality?->retreatBonus() ?? 0.0));
        if($lastAction === BotAction::RETREAT && $state->healthRatio < $retreatThreshold + 0.08){
            return BotAction::RETREAT;
        }
        // EMERGENCY OVERRIDE (Checkpoint 1 regression): critical survival
        // beats hysteresis — a bot at death's door never keeps ATTACK /
        // COMBO / BOW just because it was doing it last tick.
        if($state->healthRatio <= 0.18){
            return BotAction::RETREAT;
        }
        if($state->healthRatio <= 0.30 && $state->distance <= 8.0 && $state->hasPearl && $state->pearlReady){
            return BotAction::PEARL;
        }
        if($state->healthRatio <= 0.42 && $state->hasHealingItem && $state->healingReady){
            return BotAction::HEAL;
        }
        if($lastAction === BotAction::ATTACK && $state->lineOfSight && $state->distance <= $profile->maximumReach){
            return BotAction::ATTACK;
        }
        if($lastAction === BotAction::COMBO && $state->lineOfSight && $state->distance <= $profile->maximumReach && $state->comboHits >= 1){
            return BotAction::COMBO;
        }
        if($lastAction === BotAction::BOW && $role === BotRole::ARCHER && $state->lineOfSight && $state->distance >= 5.0 && $state->distance <= 16.0){
            return BotAction::BOW;
        }
        // Punish: the opponent is mid-heal / just pearled and we are close
        // enough to make them regret it instead of letting them reset.
        $punishRange = $profile->maximumReach + (2.0 * $aggression);
        if($state->healthRatio > 0.35 && ($state->opponentHealing || $state->opponentPearled)
            && $state->lineOfSight && $state->distance <= $punishRange){
            return BotAction::PUNISH;
        }
        // Exploit a habitual healer: stay on them while they are low instead
        // of backing off and handing them a free reset.
        if($opponent->isHabitualHealer() && $state->opponentHealthRatio < 0.60 && $state->healthRatio > 0.45
            && $state->lineOfSight && $state->distance <= $punishRange){
            return BotAction::PUNISH;
        }
        // Gapple: only when there is space to eat it — never mid-combo or
        // nose-to-nose, where the opponent just hits through the eat.
        $gappleThreshold = 0.45 + ($aggression * 0.08);
        if($state->healthRatio <= $gappleThreshold && $state->distance >= 4.0
            && $state->hasGapple && $state->gappleReady && $state->comboHits < 2){
            return BotAction::GAPPLE;
        }
        // Escape pearl: hurt, opponent on top of us, pearl ready — blink out
        // instead of eating another combo.
        if($state->healthRatio <= 0.30 && $state->distance <= 8.0 && $state->hasPearl && $state->pearlReady){
            return BotAction::PEARL;
        }
        if($state->healthRatio <= $retreatThreshold){
            return BotAction::RETREAT;
        }
        // Gap-close pearl: healthy, far away, pearl ready — close the gap
        // instantly instead of jogging across the arena.
        $pearlMinDistance = 14.0 - ($aggression * 4.0);
        if($state->healthRatio >= 0.50 && $state->distance >= $pearlMinDistance
            && $state->hasPearl && $state->pearlReady && $state->lineOfSight){
            return BotAction::PEARL;
        }
        // Speed: run down a fleeing opponent (or a habitual retreater)
        // instead of jogging after them at walk speed.
        $chasing = $state->distance >= 4.0 && $state->distance <= 10.0
            && ($state->opponentMovingAway || $opponent->isHabitualRetreater());
        if($chasing && $state->hasSpeedPotion && $state->speedReady && $state->healthRatio > 0.40){
            return BotAction::SPEED;
        }
        if($role === BotRole::SUPPORT && $state->criticalTeammateNearby){
            return BotAction::PROTECT_TEAMMATE;
        }
        if(!$state->lineOfSight){
            return BotAction::REPOSITION;
        }
        // Style adaptation (2.3, scenario G): bow-and-retreat opponent ->
        // close distance instead of trading at range; rusher -> hold
        // spacing; retreater -> pressure but never blind-chase far.
        if($opponent->isBowUser() && $role !== BotRole::ARCHER && $state->distance > 5.0 && $state->healthRatio > 0.40){
            return BotAction::APPROACH;
        }
        if($opponent->isRusher() && $state->distance < 3.0 && $state->healthRatio > 0.35){
            return BotAction::REPOSITION;
        }
        if($opponent->isHabitualRetreater() && $state->distance > 12.0){
            return BotAction::REPOSITION;
        }
        // Archer kiting: hold bow range and never walk into sword range.
        if($role === BotRole::ARCHER){
            if($state->distance > 16.0){
                return BotAction::APPROACH;
            }
            return BotAction::BOW;
        }
        if($state->distance > $profile->maximumReach){
            return BotAction::APPROACH;
        }
        if($role === BotRole::DEFENDER && $state->criticalTeammateNearby){
            return BotAction::GUARD;
        }
        if($role === BotRole::TANK && $state->opponentHealthRatio >= 0.70){
            return BotAction::ATTACK;
        }
        if($role === BotRole::ATTACKER && $state->opponentHealthRatio <= 0.35){
            return BotAction::ATTACK;
        }
        // Combo pressure: hits are landing, keep swinging instead of
        // resetting to a neutral strafe.
        if($state->comboHits >= 2 && $state->lineOfSight && $state->distance <= $profile->maximumReach){
            return BotAction::COMBO;
        }

        if($opponent->getAggression() >= 0.75 && $state->healthRatio < 0.55){
            return BotAction::GUARD;
        }
        if($opponent->getHealingFrequency() >= 0.35 && $state->opponentHealthRatio < 0.60){
            return BotAction::ATTACK;
        }

        if(random_int(1, 1000) <= (int) round($profile->mistakeRate * 1000)){
            return random_int(0, 1) === 0 ? BotAction::STRAFE_LEFT : BotAction::STRAFE_RIGHT;
        }
        // In range with line of sight and no reason to hold back: press the
        // attack. Previously this fell through to a random strafe, so
        // mid-health bots wandered instead of fighting. Low-aim bots still
        // strafe instead of committing to attacks they cannot land.
        if($profile->aimAccuracy < 0.5){
            return random_int(0, 1) === 0 ? BotAction::STRAFE_LEFT : BotAction::STRAFE_RIGHT;
        }
        return BotAction::ATTACK;
    }
}
