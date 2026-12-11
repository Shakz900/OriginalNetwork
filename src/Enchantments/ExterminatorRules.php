<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Exterminator (Legendary, max 3, Weapon) — wiki (Enchanting table):
 * "Temporarily disable your enemies Undead Ruse Zombies, Guardians, and
 * Spirits from spawning."
 *
 * Changelog 2026-03-28 records the CosmicPE bug this fixes on our side:
 * Exterminator had INVERTED logic and silenced all enchantments except
 * the 3 it was supposed to. Our implementation silences NOTHING — it only
 * suppresses the three summon types, for a bounded duration, on the
 * specific victim that was hit. Everything else the victim wears keeps
 * working.
 *
 * Plugin defaults (the wiki publishes no chance or duration): 10% proc
 * chance per level when the wearer is hit, 10s suppression, 10s proc
 * cooldown (stored on the catalogue entry so /ces info and the proc
 * engine agree). Exterminator is a Leggings (armor) enchant — it fires
 * from the armor loop when the wearer is attacked, not from a weapon.
 */
final class ExterminatorRules{
    /** The only three summon enchantments Exterminator disables. */
    public const SUPPRESSED_ENCHANTS = ["guardians", "spirits", "undead_ruse"];
    public const SUPPRESSION_SECONDS = 10;
    public const COOLDOWN_SECONDS = 10;

    public static function procChancePerLevel() : float{ return 0.10; }

    public static function suppressionSeconds() : int{ return self::SUPPRESSION_SECONDS; }

    public static function isSuppressedEnchant(string $enchantId) : bool{
        return in_array($enchantId, self::SUPPRESSED_ENCHANTS, true);
    }
}
