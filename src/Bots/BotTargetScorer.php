<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class BotTargetScorer{

    public static function score(
        BotRole $role,
        float $distanceSquared,
        float $targetHealthRatio,
        float $nearestAllyDistance,
        int $assignedAllies = 0
    ) : float{
        $distanceSquared = max(0.0, $distanceSquared);
        $targetHealthRatio = max(0.0, min(1.0, $targetHealthRatio));
        $nearestAllyDistance = max(0.0, $nearestAllyDistance);

        // Distance uses the real distance (sqrt), not distanceSquared: the
        // squared term dominated every other term beyond ~5 blocks, so bots
        // only ever chased the nearest target and ignored low-health ones.
        $distance = sqrt($distanceSquared);
        $roleScore = match($role){
            BotRole::ATTACKER => ($distance * 3.0) + ($targetHealthRatio * 24.0),
            BotRole::DEFENDER => ($distance * 3.0) + ($nearestAllyDistance * 1.8) + ($targetHealthRatio * 10.0),
            BotRole::TANK => ($distance * 3.0) + ((1.0 - $targetHealthRatio) * 22.0),
            BotRole::SUPPORT => ($distance * 3.0) + ($nearestAllyDistance * 2.2) + ($targetHealthRatio * 14.0),
            // Archers want bow range (~10 blocks): closer or further is worse.
            BotRole::ARCHER => (abs($distance - 10.0) * 2.0) + ($targetHealthRatio * 14.0),
            // Engineers fight defensively near allies, like defenders.
            BotRole::ENGINEER => ($distance * 3.0) + ($nearestAllyDistance * 1.8) + ($targetHealthRatio * 10.0)
        };
        // Execute bonus: a low-health target is worth finishing even if it
        // is not the nearest one, so the squad stops letting kills escape.
        $executeBonus = $targetHealthRatio <= 0.35 ? 8.0 : 0.0;
        // Squad focus is balanced by the separate two-bot cap in the team selector.
        return $roleScore - (min(3, max(0, $assignedAllies)) * 5.0) - $executeBonus;
    }
}
