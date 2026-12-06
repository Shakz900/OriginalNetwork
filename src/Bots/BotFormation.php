<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class BotFormation{

    /** @var array<int, array{0: float, 1: float}> */
    private const SLOTS = [
        [-1.25, 1.7], // Guardian: close, left-rear interception position.
        [1.45, 2.4],  // Archer: right-rear firing lane.
        [0.0, 3.3],   // Medic: protected centre-rear position.
        [-2.35, 2.8]  // Demolition: wide left flank.
    ];

    /** @return array{0: float, 1: float} X/Z offset from the player */
    public static function offset(int $roleIndex, float $yawDegrees) : array{
        [$lateral, $behind] = self::SLOTS[$roleIndex] ?? [0.0, 2.0];
        $yaw = deg2rad($yawDegrees);
        $backX = sin($yaw);
        $backZ = -cos($yaw);
        $rightX = cos($yaw);
        $rightZ = sin($yaw);
        return [
            $backX * $behind + $rightX * $lateral,
            $backZ * $behind + $rightZ * $lateral
        ];
    }
}
