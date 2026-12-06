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

        $roleScore = match($role){
            BotRole::ATTACKER => $distanceSquared + ($targetHealthRatio * 24.0),
            BotRole::DEFENDER => $distanceSquared + ($nearestAllyDistance * 1.8) + ($targetHealthRatio * 10.0),
            BotRole::TANK => $distanceSquared + ((1.0 - $targetHealthRatio) * 22.0),
            BotRole::SUPPORT => $distanceSquared + ($nearestAllyDistance * 2.2) + ($targetHealthRatio * 14.0)
        };
        // Squad focus is balanced by the separate two-bot cap in the team selector.
        return $roleScore - (min(3, max(0, $assignedAllies)) * 5.0);
    }
}
