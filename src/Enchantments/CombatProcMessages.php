<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Combat proc chat lines, screenshot ref-02 (2026-12-12):
 *   §b* §7+150% damage to zRunHxrder for 10s
 *   §6Blood Lust [§c+ 1 HP§6]
 *   §e* NEUTRALIZE [zRunHxrder] *
 *   §a+ 5 Pet Exp [5/1800]
 *   §e* MARK OF THE BEAST [zRunHxrder: 3.0] *
 *   §aBANSHEE RKO, MONOPOLY MASK, THANOS MASK [zRunHxrder (+ §cPhantom Hood [7]§a)]
 * Pure formatters; callers send to the proccing player.
 */
final class CombatProcMessages{

    public static function damageBoost(string $target, int $percent, int $seconds) : string{
        return "§b* §7+" . $percent . "% damage to " . $target . " for " . $seconds . "s";
    }

    public static function bloodLust(float $heal) : string{
        $amount = rtrim(rtrim(number_format($heal, 1), "0"), ".");
        return "§6Blood Lust [§c+ " . $amount . " HP§6]";
    }

    public static function neutralize(string $target) : string{
        return "§e* NEUTRALIZE [" . $target . "] *";
    }

    public static function petExp(int $gained, int $current, int $needed) : string{
        return "§a+ " . $gained . " Pet Exp [" . $current . "/" . $needed . "]";
    }

    public static function markOfTheBeast(string $target, float $multiplier) : string{
        return "§e* MARK OF THE BEAST [" . $target . ": " . number_format($multiplier, 1) . "] *";
    }

    /** Mask/pet proc line naming the armour piece it stripped/negated. */
    public static function maskProc(array $sources, string $target, string $pieceName, int $pieceCount) : string{
        return "§a" . implode(", ", array_map(static fn(string $s) : string => strtoupper($s), $sources))
            . " [" . $target . " (+ §c" . $pieceName . " [" . $pieceCount . "]§a)]";
    }
}
