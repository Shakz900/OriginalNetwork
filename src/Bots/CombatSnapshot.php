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
        public readonly bool $criticalTeammateNearby = false,
        // Opponent behaviour observed by the owning service this tick.
        public readonly bool $opponentHealing = false,
        public readonly bool $opponentPearled = false,
        // Bot's own fight state: live combo length and consumables.
        public readonly int $comboHits = 0,
        public readonly bool $hasPearl = false,
        public readonly bool $pearlReady = false,
        public readonly bool $hasSpeedPotion = false,
        public readonly bool $speedReady = false,
        public readonly bool $hasGapple = false,
        public readonly bool $gappleReady = false,
        public readonly bool $opponentMovingAway = false
    ){
        if($distance < 0 || $healthRatio < 0 || $healthRatio > 1 || $opponentHealthRatio < 0 || $opponentHealthRatio > 1 || $comboHits < 0){
            throw new InvalidArgumentException("Invalid combat snapshot values");
        }
    }
}
