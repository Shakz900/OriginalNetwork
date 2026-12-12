<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Pure drag-apply resolver for CosmicPE-style click-and-drag applying.
 *
 * A drag-apply is a two-action swap in the player's main inventory: the
 * consumable leaves its slot and lands on the target item's slot, while the
 * target item moves to the consumable's slot. The resolver works on plain
 * kind strings so it is unit-testable without PocketMine transactions:
 *   move = ["slot" => int, "source" => ?string kind, "target" => ?string kind]
 * where a kind is a consumable kind (below), "gear", "book" or null (empty).
 *
 * Consumable -> target mapping (the same methods the /ces, /itemmod,
 * /mask, /titan and /trinket commands already call — the listener reuses
 * those methods, it never re-implements them):
 *   book, white_scroll, holy_scroll, orb, transmog, black_scroll,
 *   heroic_scroll, crystal, omni_crystal, anti_mkit_crystal,
 *   crystal_extractor, item_mod, mask, titan_orb,
 *   titan_booster, holy_water  -> "gear"
 *   dust, randomization, mastery_shard -> "book"
 * Godly Black Scroll is deliberately NOT here: it needs the player to
 * choose WHICH enchantment to extract, which a drag cannot express —
 * /ces extractgodly <slot> <enchant> stays the only path (recorded in the
 * wishlist as a PARTIAL gap, not silently "fixed").
 *
 * Same-kind pairs (book onto book, scroll onto scroll) are NOT drag-applies
 * — the player is just rearranging items and the vanilla move must proceed.
 */
final class CosmicDragApply{
    /** @var array<string, string> consumable kind => target kind ("gear"|"book") */
    public const CONSUMABLE_TARGETS = [
        "book" => "gear",
        "white_scroll" => "gear",
        "holy_scroll" => "gear",
        "orb" => "gear",
        "transmog" => "gear",
        "godly_transmog" => "gear",
        "heroic_upgrade" => "gear",
        "item_lore_crystal" => "gear",
        "soul_tracker" => "gear",
        "black_scroll" => "gear",
        "heroic_scroll" => "gear",
        "crystal" => "gear",
        "omni_crystal" => "gear",
        "anti_mkit_crystal" => "gear",
        "crystal_extractor" => "gear",
        "item_mod" => "gear",
        "mask" => "gear",
        "titan_orb" => "gear",
        "titan_booster" => "gear",
        "holy_water" => "gear",
        "dust" => "book",
        "randomization" => "book",
        "mastery_shard" => "book",
    ];

    /**
     * @param array<int, array{slot: int, source: ?string, target: ?string}> $moves
     * @return array{consumable: string, consumableSlot: int, targetSlot: int}|null
     */
    public static function resolve(array $moves) : ?array{
        foreach($moves as $move){
            $consumable = $move["target"] ?? null;
            if($consumable === null || !isset(self::CONSUMABLE_TARGETS[$consumable])){ continue; }
            $sourceKind = $move["source"] ?? null;
            if($sourceKind === null || $sourceKind === $consumable){ continue; }
            if($sourceKind !== self::CONSUMABLE_TARGETS[$consumable]){ continue; }
            $targetSlot = (int)$move["slot"];
            foreach($moves as $other){
                if((int)$other["slot"] === $targetSlot){ continue; }
                if(($other["source"] ?? null) !== $consumable){ continue; }
                $otherTarget = $other["target"] ?? null;
                if($otherTarget === null || $otherTarget === $consumable){ continue; }
                if($otherTarget !== self::CONSUMABLE_TARGETS[$consumable]){ continue; }
                return ["consumable" => $consumable, "consumableSlot" => (int)$other["slot"], "targetSlot" => $targetSlot];
            }
        }
        return null;
    }
}
