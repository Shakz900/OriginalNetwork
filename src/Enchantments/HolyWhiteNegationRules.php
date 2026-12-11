<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Holy White Scroll negation (wiki: G-Set Creation / Custom Armor /
 * Masks / Inventory Pets). A Holy White Scroll normally keeps a piece of
 * gear on death, but it can be negated:
 *
 * - Phantom set (full 4 pieces, Omni counts): "Guarantees one piece of
 *   Holy White Scroll'd equipment to drop per kill."
 * - Monopoly mask: 33% Holy White Scroll negation.
 * - Thanos mask: 6.66% Holy White Scroll negation.
 * - Banshee pet (level 10): "Negates enemy Holy White Scrolls (5s)" —
 *   while the 5s window is active, the victim's Holy White Scrolls do
 *   not work at all.
 * - "Various Item Mods" are also named by the wiki, but no specific mod
 *   is named in any transcribed table — CANNOT VERIFY which mods; no mod
 *   negation is implemented (recorded in WISHLIST-CHECKLIST.md §9).
 *
 * Precedence (plugin decision — the wiki does not specify how the
 * negations interact): Banshee window beats Phantom, Phantom beats the
 * mask roll. A mask roll is per protected piece: each piece
 * independently rolls the killer's mask chance.
 *
 * Pure rules (no PocketMine types) so tests can cover them without a
 * server. The live layer (HolyWhiteScrollListener) supplies the killer's
 * mask flags / set / Banshee window and the victim's protected slots.
 */
final class HolyWhiteNegationRules{
    /** Monopoly mask: 33% Holy White Scroll negation (wiki: Masks). */
    public const MONOPOLY_MASK_CHANCE = 0.33;
    /** Thanos mask: 6.66% Holy White Scroll negation (wiki: Masks). */
    public const THANOS_MASK_CHANCE = 0.0666;
    /** Banshee pet negates at level 10 (the row is labelled 10, the pet's max level). */
    public const BANSHEE_REQUIRED_LEVEL = 10;
    /** Banshee pet: negates enemy Holy White Scrolls for 5 seconds (wiki: Inventory Pets). */
    public const BANSHEE_NEGATION_SECONDS = 5;

    /**
     * Negation chance from the killer's worn mask flags. A player wears
     * one mask; if several flags are somehow present, the strongest wins.
     *
     * @param string[] $maskFlags flags from CosmicMaskCatalog (e.g.
     *   "holy_scroll_negation_33", "holy_scroll_negation_6_66").
     */
    public static function maskNegationChance(array $maskFlags): float{
        $chance = 0.0;
        if(in_array("holy_scroll_negation_33", $maskFlags, true)){ $chance = max($chance, self::MONOPOLY_MASK_CHANCE); }
        if(in_array("holy_scroll_negation_6_66", $maskFlags, true)){ $chance = max($chance, self::THANOS_MASK_CHANCE); }
        return $chance;
    }

    /** True when a per-piece mask roll negates this piece ($roll in [0, 1)). */
    public static function negatedByMask(float $chance, float $roll): bool{
        return $chance > 0.0 && $roll < $chance;
    }

    /**
     * Phantom set: exactly one protected piece drops. $protectedSlots is
     * the list of the victim's protected item locations (any values);
     * $pickIndex selects which one (the caller rolls it). Returns the
     * chosen location, or null when there is nothing protected.
     *
     * @param array<int|string, mixed> $protectedSlots
     */
    public static function phantomDropSlot(array $protectedSlots, int $pickIndex): mixed{
        $slots = array_values($protectedSlots);
        if($slots === []){ return null; }
        return $slots[$pickIndex % count($slots)];
    }

    /** Banshee window: active only at level 10, for 5s after the pet is used. */
    public static function bansheeActive(int $level, int $usedAt, int $now): bool{
        return $level >= self::BANSHEE_REQUIRED_LEVEL && $usedAt > 0 && $now >= $usedAt && $now - $usedAt < self::BANSHEE_NEGATION_SECONDS;
    }
}
