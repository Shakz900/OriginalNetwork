<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Repair Guard (Elite, max 3, Armor) — wiki (Enchanting table):
 * "Whenever you remove a low durability piece of armor to repair it, you
 * will get up to 10 absorption hearts (depending on level) while you are
 * fixing it."
 *
 * The "up to 10 hearts" scales linearly with level (max level 3):
 * level 1 -> 4 hearts, level 2 -> 7 hearts, level 3 -> 10 hearts.
 * Absorption amplifier is hearts-1 (each amplifier level is 2 HP).
 *
 * Plugin default (the wiki gives no duration; "while you are fixing it"
 * is instantaneous in a /fix): the absorption lasts 60 seconds after the
 * repair completes, so it is usable rather than expiring instantly.
 * Applied to the highest Repair Guard level among the armor pieces
 * actually repaired by /fix or /fix all.
 */
final class RepairGuardRules{
    public const MAX_HEARTS = 10;
    public const MAX_LEVEL = 3;
    public const DURATION_SECONDS = 60;

    public static function absorptionHearts(int $level) : int{
        $level = max(0, min(self::MAX_LEVEL, $level));
        if($level <= 0){ return 0; }
        return (int)ceil(self::MAX_HEARTS * $level / self::MAX_LEVEL);
    }

    public static function durationSeconds() : int{ return self::DURATION_SECONDS; }
}
