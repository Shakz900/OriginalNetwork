<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Pure, testable core of enchant-book application — extracted from
 * CosmicEnchantService::apply() so the drag-apply listener and the /ces
 * apply command share ONE implementation (no second apply path).
 *
 * Outcome resolution (identical semantics to the original apply()):
 * - successRoll <= successChance            -> "success"
 * - otherwise, destroyChance > 0 and destroyRoll <= destroyChance:
 *     destroySaveRoll < destroySaveChance   -> "rank_saved" (Heroic rank)
 *     protected (White Scroll on the item)  -> "protected"
 *     otherwise                             -> "destroyed"
 * - otherwise                               -> "failed_survived"
 *
 * Slot compatibility uses a plain item-kind string ("sword", "helmet", ...)
 * so it is unit-testable without PocketMine items; the service maps the
 * real item to a kind with instanceof checks.
 */
final class CosmicEnchantApplyOutcome{
    public const SUCCESS = "success";
    public const FAILED_SURVIVED = "failed_survived";
    public const DESTROYED = "destroyed";
    public const PROTECTED = "protected";
    public const RANK_SAVED = "rank_saved";

    public static function resolve(
        int $successChance,
        int $destroyChance,
        int $successRoll,
        int $destroyRoll,
        float $destroySaveChance,
        float $destroySaveRoll,
        bool $protected
    ) : string{
        if($successRoll <= $successChance){ return self::SUCCESS; }
        if($destroyChance > 0 && $destroyRoll <= $destroyChance){
            if($destroySaveRoll < $destroySaveChance){ return self::RANK_SAVED; }
            if($protected){ return self::PROTECTED; }
            return self::DESTROYED;
        }
        return self::FAILED_SURVIVED;
    }

    /**
     * $slotMetadata is the wiki "slot" string, e.g. "Sword and Armor" or
     * "Helmet". Tokens are split on " and " and any matching token wins.
     */
    public static function isSlotCompatible(string $slotMetadata, string $itemKind) : bool{
        $tokens = preg_split('/\s+and\s+/i', trim($slotMetadata)) ?: [];
        foreach($tokens as $token){
            $compatible = match(trim($token)){
                "Armor" => in_array($itemKind, ["armor", "helmet", "chestplate", "leggings", "boots"], true),
                "Helmet" => $itemKind === "helmet",
                "Chestplate" => $itemKind === "chestplate",
                "Leggings" => $itemKind === "leggings",
                "Boots" => $itemKind === "boots",
                "Axe" => $itemKind === "axe",
                "Sword" => $itemKind === "sword",
                "Bow" => $itemKind === "bow",
                "Pickaxe" => $itemKind === "pickaxe",
                "Tool" => in_array($itemKind, ["tool", "pickaxe", "hoe", "shovel"], true),
                "Weapon" => in_array($itemKind, ["sword", "axe", "bow"], true),
                default => false,
            };
            if($compatible){ return true; }
        }
        return false;
    }
}
