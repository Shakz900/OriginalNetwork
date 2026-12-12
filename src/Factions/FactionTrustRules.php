<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Chest trust tiers (Stage D, completed 2026-12-12): 1 = everyday
 * containers (chests, barrels, shulker boxes, furnaces, brewing
 * stands, hoppers, dispensers, droppers), 2 = + trapped chests
 * (vaults). Ender chests are personal storage, never faction-gated.
 * Grants may carry an expiry; an expired grant is no grant. Pure
 * rules so the permission matrix is testable without a live server;
 * FactionTrustService enforces them on real interact events.
 */
final class FactionTrustRules{
    public const TIER_CHEST = 1;
    public const TIER_VAULT = 2;
    public static function requiredTier(string $blockName) : ?int{
        if($blockName === "Trapped Chest"){ return self::TIER_VAULT; }
        if(in_array($blockName, ["Chest", "Barrel", "Hopper", "Dispenser", "Dropper",
            "Furnace", "Blast Furnace", "Smoker", "Brewing Stand"], true)
            || str_ends_with($blockName, "Shulker Box")){
            return self::TIER_CHEST;
        }
        return null;
    }
    /** Every container block name the interact listener must check. */
    public static function isContainer(string $blockName) : bool{
        return self::requiredTier($blockName) !== null;
    }
    public static function canOpen(int $tier, string $blockName) : bool{
        $need = self::requiredTier($blockName);
        return $need !== null && $tier >= $need;
    }
    /**
     * Legacy grants (no tier recorded) keep full access they already
     * had. Expired grants (expires_at in the past) grant nothing.
     */
    public static function tierOf(?array $grant, ?int $now = null) : int{
        if($grant === null){ return 0; }
        $expires = (int)($grant["expires_at"] ?? 0);
        if($expires > 0 && ($now ?? time()) >= $expires){ return 0; }
        return max(1, min(2, (int)($grant["tier"] ?? self::TIER_VAULT)));
    }
}
