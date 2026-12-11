<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Raid-breach rules, from the CosmicPE wiki (wiki.cosmicpe.me/wiki/Cannoning and /wiki/Raiding).
 *
 * - Breaching a faction core chunk (TNT from a raid claim into the core chunk) steals faction points; TNT must be lobbed at minimum Y > 20. Y <= 100: 10%, Y <= 150: 15%, Y <= 250: 20%, Y <= 255: 25%.
 * - The breached faction is placed on an 8-hour shield/cooldown (wiki text is truncated at "8 HOUR"; the exact effect is not stated, so this plugin records an 8-hour breach cooldown and does not invent a shield mechanic).
 * - Raid session (wiki Raiding / Defending): obsidian warmup, gen-buckets disabled, no teleport to claims under raid, no unclaiming claims under raid.
 * - An explosion underwater will not damage blocks, but supplies knockback.
 *
 * Pure logic: no PocketMine dependency, covered by tests/run.php.
 */
final class RaidBreachRules{
    public const MIN_BREACH_Y = 21;
    public const MAX_Y = 255;
    /** Wiki: breached faction placed on an 8-hour cooldown (exact effect unstated). */
    public const BREACH_COOLDOWN_SECONDS = 8 * 3600;

    /**
     * Percentage of the defending faction's points stolen by a core breach at
     * this Y level, or null when the lob cannot breach (Y <= 20 or Y > 255).
     */
    public static function breachPercent(float $y) : ?float{
        if($y < self::MIN_BREACH_Y || $y > self::MAX_Y){ return null; }
        if($y <= 100){ return 10.0; }
        if($y <= 150){ return 15.0; }
        if($y <= 250){ return 20.0; }
        return 25.0;
    }

    public static function canExplode(float $y) : bool{ return $y <= self::MAX_Y; }

    /** Wiki: an underwater explosion damages no blocks (knockback only). */
    public static function damagesBlocks(bool $underwater) : bool{ return !$underwater; }
}
