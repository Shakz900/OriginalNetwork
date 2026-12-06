<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use InvalidArgumentException;

final class CombatSnapshot{

    public function __construct(
        public readonly float $distance,
        public readonly float $healthRatio,
        public readonly float $opponentHealthRatio,
        public readonly bool $hasHealingItem,
        public readonly bool $healingReady,
        public readonly bool $lineOfSight,
        public readonly bool $criticalTeammateNearby = false
    ){
        if($distance < 0 || $healthRatio < 0 || $healthRatio > 1 || $opponentHealthRatio < 0 || $opponentHealthRatio > 1){
            throw new InvalidArgumentException("Invalid combat snapshot values");
        }
    }
}
