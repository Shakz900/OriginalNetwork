<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Reflective Block (Heroic, max 3, Sword) — wiki (Enchanting table):
 * "A high chance to greatly decrease or completely negate incoming
 * damage while blocking, and to reflect an incoming attack back on the
 * attacker whether you are blocking or not."
 *
 * Changelog 2026-03-28 records the CosmicPE bug: Reflective Block
 * only worked while sneaking, instead of having a HIGHER proc rate
 * while sneaking. Our dispatcher reflect branch has no sneak gate at
 * all, so the bug is absent — it fires unsneaked. The missing half was
 * the higher rate while sneaking, implemented here.
 *
 * Plugin default (the wiki publishes no number for the sneak bonus):
 * +5% proc chance per level while sneaking, capped at +10% total
 * (the proc engine rejects a chance bonus above 0.10).
 */
final class ReflectiveBlockRules{
    public const SNEAK_BONUS_PER_LEVEL = 0.05;
    public const MAX_SNEAK_BONUS = 0.10;

    public static function sneakChanceBonus(int $level) : float{
        return min(self::MAX_SNEAK_BONUS, self::SNEAK_BONUS_PER_LEVEL * max(0, $level));
    }
}
