<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Pure Cringe Bow rules — PM-free so tests/run.php can cover them.
 * The live CringeArrow / CringeBowListener delegate to this class.
 *
 * Wiki status (checked 2026-12-11): the CosmicPE Cringe page
 * (wiki.cosmicpe.me/wiki/CustomEnchant:Cringe) 404s, Cringe is absent
 * from the wiki Enchanting table and from the wiki cargo catalogue, and
 * no public source establishes what Cringe does beyond the firework
 * arrow itself. So: NO AoE/explosion damage is implemented — the burst
 * is visual + sound only, and that is recorded as a documented
 * limitation, not invented as a mechanic. If the wiki later publishes
 * AoE damage, it belongs here, bounded (radius, damage, no block
 * damage, respects faction/PvP rules).
 *
 * "God Bow": there is no separate God Bow item on CosmicPE. The G-BOW
 * in CosmicLoadoutService (teleblock V + cringe I, Power V / Punch II /
 * Flame I / Infinity I) IS the god-tier bow — that is why no duplicate
 * "God Bow" item is created.
 */
final class CringeRules{
    /** Enlarged hitbox (vanilla arrow is 0.25 x 0.25). */
    public const HITBOX_WIDTH = 0.75;
    public const HITBOX_HEIGHT = 0.75;

    /** @return array{float, float} [width, height]. */
    public static function hitboxSize() : array{
        return [self::HITBOX_WIDTH, self::HITBOX_HEIGHT];
    }

    /** Replace the vanilla arrow only when the bow has Cringe level 1+. */
    public static function shouldReplace(array $bowEnchants) : bool{
        return ((int)($bowEnchants["cringe"] ?? 0)) >= 1;
    }

    /**
     * Burst position for a hit: the ray-trace hit point when available,
     * otherwise the arrow's current position. A null ray trace must never
     * crash the burst.
     * @param array{float, float, float}|null $rayTraceHit [x, y, z]
     * @param array{float, float, float} $fallback [x, y, z]
     * @return array{float, float, float}
     */
    public static function burstPosition(?array $rayTraceHit, array $fallback) : array{
        return $rayTraceHit ?? $fallback;
    }
}
