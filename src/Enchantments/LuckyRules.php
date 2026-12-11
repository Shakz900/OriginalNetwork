<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Lucky (Ultimate, max 10, Armor) — wiki (Enchanting table):
 * "You will find yourself more lucky in all Cosmic situations."
 *
 * The wiki publishes no numbers and no mechanic, so every number
 * below is a PLUGIN DESIGN DECISION, not wiki canon.
 *
 * What Lucky actually does (this implementation):
 * 1. Crate / lootbox rolls (the real loot-roll code is
 *    CrateCatalog::roll, called by CrateService::open): each reward
 *    whose weight is at most RARE_WEIGHT_MAX (15 — the rare tier in
 *    every crate table: totems, netherite, enchanted golden apples,
 *    keys) gets its weight multiplied by (1 + 0.10 x Lucky level).
 *    Common rewards (money, XP, bulk items) keep their weight, and
 *    the table is renormalised, so Lucky shifts real outcomes toward
 *    the rare rewards. At L10 rare weights double (+100%).
 *    The Lucky level is read from the opener's worn armor (highest
 *    level across pieces) in CrateService::open.
 * 2. XP (unchanged from before): the registry keeps Lucky as an
 *    xp_bonus enchant (+10% vanilla XP per level on kills/mining
 *    via CosmicEnchantEffectCalculator::xpMultiplier).
 *
 * What Lucky does NOT do (checked, no roll code exists):
 * - Envoy: there is no envoy loot-roll function in the plugin
 *   (EnvoyCommand is a timer; envoy chests drop crate keys). Lucky
 *   applies when those keys are opened, not at the drop.
 * - LMS loot: LmsService has its own weighted pick for LMS rewards;
 *   it is a separate event-loot table, not a crate roll, and is out
 *   of scope for this enchant.
 */
final class LuckyRules{
    /** PLUGIN DESIGN DECISION: extra rare-reward weight per Lucky level (+10%/level). */
    public const RARE_WEIGHT_BONUS_PER_LEVEL = 0.10;
    /** PLUGIN DESIGN DECISION: rewards at or below this weight count as "rare" for Lucky. */
    public const RARE_WEIGHT_MAX = 15;

    /** Pure maths: weight multiplier for a reward of weight $weight at $luckyLevel. */
    public static function weightMultiplier(int $weight, int $luckyLevel) : float{
        if($luckyLevel < 1 || $weight > self::RARE_WEIGHT_MAX){
            return 1.0;
        }
        return 1.0 + self::RARE_WEIGHT_BONUS_PER_LEVEL * $luckyLevel;
    }

    /**
     * Pure maths: Lucky-adjusted weights for a reward table.
     * @param array<int, array<string, mixed>> $rewards entries with a "weight" key.
     * @return array<int, float> adjusted weight per reward index.
     */
    public static function adjustedWeights(array $rewards, int $luckyLevel) : array{
        $out = [];
        foreach($rewards as $i => $reward){
            $weight = (int)($reward["weight"] ?? 0);
            $out[$i] = $weight * self::weightMultiplier($weight, $luckyLevel);
        }
        return $out;
    }

    /** Highest Lucky level across a player's worn armor enchants (0 when none). @param array<string,int> $armorEnchants */
    public static function levelFromArmor(array $armorEnchants) : int{
        return (int)($armorEnchants["lucky"] ?? 0);
    }
}
