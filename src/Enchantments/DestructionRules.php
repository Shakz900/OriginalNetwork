<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Destruction (Legendary, max 5, Armor) — wiki (Enchanting table):
 * "Automatically damages and debuffs all nearby enemies."
 *
 * Plugin defaults (the wiki publishes no radius, damage, debuff or
 * interval): every 10 seconds, enemies within 6 blocks take 1 HP of
 * magic damage and Slowness I for 3 seconds. Damage is dealt through
 * EntityDamageByEntityEvent with the wearer as damager, so spawn
 * protection, faction friendly-fire rules and combat-tag handling all
 * still apply, and the hit can be cancelled like any other hit.
 * Same-faction members, allies and truces are never targets.
 */
final class DestructionRules{
    public const INTERVAL_SECONDS = 10;
    public const RADIUS = 6.0;
    public const DAMAGE = 1.0;
    public const DEBUFF_SECONDS = 3;

    public static function intervalSeconds() : int{ return self::INTERVAL_SECONDS; }

    public static function radius() : float{ return self::RADIUS; }

    public static function damage() : float{ return self::DAMAGE; }

    public static function debuffSeconds() : int{ return self::DEBUFF_SECONDS; }

    public static function ready(int $lastFiredAt, int $now) : bool{
        return $now - $lastFiredAt >= self::INTERVAL_SECONDS;
    }
}
