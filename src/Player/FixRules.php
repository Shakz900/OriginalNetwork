<?php
declare(strict_types=1);

namespace Network\Core\Player;

/**
 * /fix repair pricing and cooldowns (pure logic, no PocketMine dependency).
 *
 * Wiki facts (changelog 2020-07-31): "Interstellar-ranked players get
 * access to /fix all (cooldown: 5 minutes)." The wiki publishes no price
 * for /fix and no cooldown for repairing a single held item, so those are
 * PLUGIN DEFAULTS: a single repair costs $50 plus up to $1,950 scaled by
 * how damaged the item is ($50 for a scratch, $2,000 for a fully broken
 * item), with a 60-second cooldown; /fix all repairs every damaged item
 * in the inventory and armor for the sum of the per-item costs, costs the
 * same per item, and keeps the wiki 5-minute cooldown.
 */
final class FixRules{
    /** PLUGIN DEFAULT: base repair price. */
    public const BASE_COST = 50;
    /** PLUGIN DEFAULT: extra price at 100% damage. */
    public const MAX_DAMAGE_COST = 1950;
    /** PLUGIN DEFAULT: cooldown between single-item repairs (seconds). */
    public const COOLDOWN_SECONDS = 60;
    /** Wiki: /fix all cooldown is 5 minutes. */
    public const COOLDOWN_ALL_SECONDS = 300;

    /**
     * Repair price for an item with $damage of $maxDurability durability
     * lost. $50 at 0 damage, $2,000 at full damage. Non-durable items
     * (max durability 0) cost the base price.
     */
    public static function costFor(int $damage, int $maxDurability) : int{
        if($damage <= 0){ return self::BASE_COST; }
        if($maxDurability <= 0){ return self::BASE_COST; }
        $fraction = min(1.0, $damage / $maxDurability);
        return self::BASE_COST + (int) ceil(self::MAX_DAMAGE_COST * $fraction);
    }

    /** Cooldown for a repair run: 5 minutes for /fix all, 60 s otherwise. */
    public static function cooldownSeconds(bool $repairAll) : int{
        return $repairAll ? self::COOLDOWN_ALL_SECONDS : self::COOLDOWN_SECONDS;
    }

    /** Seconds left on a cooldown that started at $lastUsed (unix), or 0. */
    public static function cooldownRemaining(int $lastUsed, bool $repairAll, int $now) : int{
        return max(0, $lastUsed + self::cooldownSeconds($repairAll) - $now);
    }
}
