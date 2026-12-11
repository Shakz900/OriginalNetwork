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

    /**
     * Flanking point beside a target: the target's position pushed sideways
     * (perpendicular to the bot's approach direction) so an attacker that
     * joins an already-engaged target comes in from the side instead of
     * queuing up behind the first attacker.
     *
     * @return array{0: float, 1: float} world X/Z of the flank point
     */
    public static function flankPoint(float $targetX, float $targetZ, float $towardX, float $towardZ, float $side, float $offset = 3.5) : array{
        $length = max(0.001, sqrt($towardX * $towardX + $towardZ * $towardZ));
        $nx = $towardX / $length;
        $nz = $towardZ / $length;
        $s = $side < 0.0 ? -1.0 : 1.0;
        return [$targetX + (-$nz * $s * $offset), $targetZ + ($nx * $s * $offset)];
    }

    /**
     * Regroup point: the midpoint between a retreating bot and its nearest
     * living teammate, so a low bot falls back toward help instead of into
     * open ground alone.
     *
     * @return array{0: float, 1: float} world X/Z of the regroup point
     */
    public static function regroupPoint(float $botX, float $botZ, float $allyX, float $allyZ) : array{
        return [($botX + $allyX) / 2.0, ($botZ + $allyZ) / 2.0];
    }
}
