<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Overload / Godly Overload max-health rules (pure, unit-tested).
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Enchanting, checked 2026-12-11):
 * - Overload (Legendary, max level 3, Armor): "Permanent increase in hearts."
 * - Godly Overload (Heroic, max level 3, Armor): "A very large permanent
 *   increase in hearts." Applying Godly Overload removes the base Overload
 *   from the same item (already enforced in CosmicEnchantService::apply()).
 * - Mortal Coil: "Outgoing damage has up to a 7.5% chance to weaken or
 *   disable health increasing enchantments (Overload) for the target for
 *   up to 4 seconds (based on level)."
 * The wiki publishes NO per-level heart numbers and NO stacking rule.
 *
 * Plugin defaults (recorded here, in docs and in the checklist — NOT
 * presented as wiki facts):
 * - Overload: +4 max HP (2 hearts) per level. Godly Overload: +8 max HP
 *   (4 hearts) per level. Anchor from Shaakir: Godly Overload III gives
 *   44 HP total (20 base + 24 bonus = 3 x 8). Overload III gives 32 HP.
 * - Stacking: HIGHEST level across all worn armor pieces only, never
 *   summed. Summing 4 pieces would give 20 + 96 = 116 HP for Godly III,
 *   which contradicts the 44 HP anchor; the wiki gives no stacking rule,
 *   so highest-only is the documented choice.
 * - Godly wins over base Overload when both are present (they cannot
 *   coexist on one piece, but can be spread across pieces).
 * - Mortal Coil suppression (CosmicEnchantDispatcher::suppressOverload)
 *   zeroes the Overload bonus while active; the passive task re-applies
 *   it when the suppression expires. Lover mask wearers are immune to
 *   Mortal Coil entirely (wiki mask description).
 * - 5v5 practice matches set a flat 44 HP. That is a FLOOR, not an
 *   addition: max(44, overload-based max). A player with Godly Overload
 *   III already at 44 HP gets no extra hearts in 5v5.
 */
final class CosmicOverloadRules{
    public const BASE_MAX_HEALTH = 20.0;
    public const OVERLOAD_HP_PER_LEVEL = 4.0;
    public const GODLY_OVERLOAD_HP_PER_LEVEL = 8.0;
    public const FIVE_VS_FIVE_MAX_HEALTH = 44.0;
    /** Global combat floor (2.3): 44 HP in every combat context. */
    public const GLOBAL_COMBAT_MAX_HEALTH = 44.0;

    /** @param array<string, int> $armorEnchants id => level, highest per id. */
    public static function overloadBonus(array $armorEnchants) : float{
        $godly = (int)($armorEnchants["godly_overload"] ?? 0);
        if($godly > 0){ return $godly * self::GODLY_OVERLOAD_HP_PER_LEVEL; }
        $base = (int)($armorEnchants["overload"] ?? 0);
        return $base * self::OVERLOAD_HP_PER_LEVEL;
    }

    /**
     * Full max health for a player: base + item-mod/mask hearts (2 HP per
     * heart) + Overload bonus (0 while Mortal Coil-suppressed), with the
     * 5v5 floor applied when in a match.
     */
    public static function maxHealth(array $armorEnchants, int $modMaskHearts, bool $inCombat, bool $overloadSuppressed) : float{
        $max = self::BASE_MAX_HEALTH + 2.0 * $modMaskHearts;
        if(!$overloadSuppressed){ $max += self::overloadBonus($armorEnchants); }
        if($inCombat){ $max = max(self::GLOBAL_COMBAT_MAX_HEALTH, $max); }
        return $max;
    }

    /** Mortal Coil suppression duration in seconds (wiki: up to 4s by level). Plugin default: level + 1, capped at 4. */
    public static function mortalCoilSuppressionSeconds(int $level) : int{
        return min(4, max(1, $level + 1));
    }
}
