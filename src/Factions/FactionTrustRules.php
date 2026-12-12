<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Chest trust tiers (Stage D): 1 = normal chests/barrels,
 * 2 = + trapped chests (vaults). Pure rules so the permission
 * matrix is testable without a live server; FactionTrustService
 * enforces them on real interact events.
 */
final class FactionTrustRules{
    public const TIER_CHEST = 1;
    public const TIER_VAULT = 2;
    public static function requiredTier(string $blockName) : ?int{
        return match($blockName){
            "Chest", "Barrel" => self::TIER_CHEST,
            "Trapped Chest" => self::TIER_VAULT,
            default => null,
        };
    }
    public static function canOpen(int $tier, string $blockName) : bool{
        $need = self::requiredTier($blockName);
        return $need !== null && $tier >= $need;
    }
    /** Legacy grants (no tier recorded) keep full access they already had. */
    public static function tierOf(?array $grant) : int{
        if($grant === null){ return 0; }
        return max(1, min(2, (int)($grant["tier"] ?? self::TIER_VAULT)));
    }
}
