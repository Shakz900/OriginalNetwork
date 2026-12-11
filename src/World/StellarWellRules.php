<?php

declare(strict_types=1);

namespace Network\Core\World;

/**
 * Stellar /well rules — wiki: no standalone Stellar Well page exists. What
 * the wiki does publish: Milestones (Stellar /well unlocks at day 7 —
 * current page wins over the 8-day changelog entry); Quests & Challenges
 * ("Most Stones Tossed in Stellar /well" is a daily challenge; Risk-Taker
 * III is "buy 1,000 jackpot tickets" — separate from the well); changelog
 * 2025-08-05 ("jackpot loot only" for the well).
 *
 * Everything below that is not a wiki fact is a labelled PLUGIN DEFAULT
 * (see docs/CHUNK-2-2026-12-11.md — the well's costs/odds/loot table are
 * blockers needing Shaakir's decision; these defaults make the system
 * work and are trivially changeable in one place).
 *
 * Stones: Stellar Pebble (small), Stellar Stone (standard). Tossing a
 * stone enters that stone's value into the shared jackpot pool (the well
 * feeds /jackpot — "jackpot loot only") and grants well points; the daily
 * challenge counts stones tossed. A stone cannot be tossed before the
 * day-7 milestone, and a stone tossed while the player is combat-tagged is
 * refused (a well toss is a peaceful act, same rule as /warp).
 */
final class StellarWellRules{
    /** Milestone: Stellar /well unlocks at day 7 (Milestones page). */
    public const MILESTONE_DAYS = 7;
    /** PLUGIN DEFAULT: stone values fed into the jackpot pool. */
    public const STONE_VALUES = [
        "pebble" => 1000,
        "stone" => 10000,
    ];
    /** PLUGIN DEFAULT: well points per stone (drives the daily challenge). */
    public const STONE_POINTS = [
        "pebble" => 1,
        "stone" => 5,
    ];

    public static function canUseWell(int $accountAgeDays, bool $combatTagged) : bool{
        return $accountAgeDays >= self::MILESTONE_DAYS && !$combatTagged;
    }

    public static function isKnownStone(string $stone) : bool{
        return isset(self::STONE_VALUES[strtolower(trim($stone))]);
    }

    /** Value a stone adds to the shared jackpot pool. */
    public static function stoneValue(string $stone) : int{
        return self::STONE_VALUES[strtolower(trim($stone))] ?? 0;
    }

    public static function stonePoints(string $stone) : int{
        return self::STONE_POINTS[strtolower(trim($stone))] ?? 0;
    }
}
