<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class BotCombatBrain{

    public function decide(
        BotProfile $profile,
        CombatSnapshot $state,
        PlayerTendencyTracker $opponent,
        BotRole $role = BotRole::ATTACKER
    ) : BotAction{
        // Survival decisions take priority over target pressure.
        if($state->healthRatio <= 0.18){
            return BotAction::RETREAT;
        }
        if($state->healthRatio <= 0.42 && $state->hasHealingItem && $state->healingReady){
            return BotAction::HEAL;
        }
        $retreatThreshold = match($role){
            BotRole::SUPPORT => 0.36,
            BotRole::DEFENDER => 0.30,
            BotRole::ATTACKER => 0.27,
            BotRole::TANK => 0.23
        };
        if($state->healthRatio <= $retreatThreshold){
            return BotAction::RETREAT;
        }
        if($role === BotRole::SUPPORT && $state->criticalTeammateNearby){
            return BotAction::PROTECT_TEAMMATE;
        }
        if(!$state->lineOfSight){
            return BotAction::REPOSITION;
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

        if($opponent->getAggression() >= 0.75 && $state->healthRatio < 0.55){
            return BotAction::GUARD;
        }
        if($opponent->getHealingFrequency() >= 0.35 && $state->opponentHealthRatio < 0.60){
            return BotAction::ATTACK;
        }

        if(random_int(1, 1000) <= (int) round($profile->mistakeRate * 1000)){
            return random_int(0, 1) === 0 ? BotAction::STRAFE_LEFT : BotAction::STRAFE_RIGHT;
        }
        if(random_int(1, 1000) <= (int) round($profile->aimAccuracy * 1000)){
            return BotAction::ATTACK;
        }
        return random_int(0, 1) === 0 ? BotAction::STRAFE_LEFT : BotAction::STRAFE_RIGHT;
    }
}
