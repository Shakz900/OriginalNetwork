<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * CosmicPE soul trinkets (wiki: Utility Items — "Trinkets & PvP").
 * Trinkets are mostly soul-powered utility items that grant temporary but
 * impactful abilities during combat or exploration. Soul costs and
 * cooldowns below are the wiki numbers.
 *
 * Item bases follow the wiki icons: Forcefield Torch and EMP Pulse are
 * torches, Battlestaff of Yijki is a blaze rod, Haunted Tombstone is clay,
 * Soul Anvil is an anvil, Soul Pearl and Escapist Pearl are ender pearls.
 */
final class CosmicSoulTrinketCatalog{
    /** @var array<string, array<string, mixed>> */
    private const TRINKETS = [
        "forcefield" => [
            "name" => "Anti Projectile Forcefield", "base" => "redstone_torch",
            "soulCost" => 100, "cooldown" => 40,
            "desc" => "Generates a protective forcefield around the player, negating incoming projectile damage by -50% for 15 seconds. Soul Cost: 100 souls. Cooldown: 40s.",
        ],
        "soul_pearl" => [
            "name" => "Soul Pearl", "base" => "ender_pearl",
            "soulCost" => 5, "cooldown" => 0,
            "desc" => "A rare trinket that functions like a normal ender pearl, but costs souls instead of being consumed on use. Soul Cost: 5/pearl.",
        ],
        "tombstone" => [
            "name" => "Haunted Tombstone", "base" => "clay",
            "soulCost" => 500, "cooldown" => 180,
            "desc" => "Summons a barrage of Tombstone X to rain down upon your enemies. All enemies hit by Tombstones in radius are frozen + silenced! Radius: 16. Soul Cost: 500 souls. Cooldown: 3m.",
        ],
        "soul_anvil" => [
            "name" => "Soul Anvil", "base" => "anvil",
            "soulCost" => 100, "cooldown" => 90,
            "desc" => "A powerful trinket that heals durability of all equipped armor by 10% in exchange for souls. Soul Cost: 100/use. Cooldown: 90s.",
        ],
        "battlestaff" => [
            "name" => "Battlestaff of Yijki", "base" => "blaze_rod",
            "soulCost" => 375, "cooldown" => 120,
            "desc" => "An evil nether bark staff imbued with the essence of Yijki. Effect: Revenge of Yijki. Soul Cost: 375 souls. Cooldown: 120s.",
        ],
        "emp" => [
            "name" => "EMP Pulse", "base" => "redstone_torch",
            "soulCost" => 300, "cooldown" => 300,
            "desc" => "Emits a large electromagnetic pulse, combat tagging ALL players within the device's radius. Players can only be effected by 1 EMP every 3 minutes. Radius: 7x128x7. Soul Cost: 300 souls. Cooldown: 300s.",
        ],
        "escapist_pearl" => [
            "name" => "Escapist Pearl", "base" => "ender_pearl",
            "soulCost" => 0, "cooldown" => 0,
            "desc" => "An elusive teleportation pearl capable of phasing through string, cobweb and players. Escapist Pearls cease to function in faction claims other than premium claims.",
        ],
    ];

    public const FORCEFIELD_DURATION_SECONDS = 15;
    public const FORCEFIELD_PROJECTILE_REDUCTION = 0.50;
    public const TOMBSTONE_RADIUS = 16;
    public const TOMBSTONE_FREEZE_SECONDS = 3;
    public const EMP_RADIUS_XZ = 7;
    public const EMP_RADIUS_Y = 128;
    /** Wiki: players can only be affected by 1 EMP every 3 minutes. */
    public const EMP_IMMUNITY_SECONDS = 180;
    public const BATTLESTAFF_RADIUS = 5;
    /** PLUGIN DEFAULT: Battlestaff Revenge of Yijki damage (the wiki names the effect but gives no number). */
    public const BATTLESTAFF_DAMAGE = 4.0;

    /** @return array<string, array<string, mixed>> */
    public static function all(): array{ return self::TRINKETS; }

    /** @return array<string, mixed>|null */
    public static function get(string $id): ?array{ return self::TRINKETS[strtolower(trim($id))] ?? null; }

    public static function normalize(string $name): ?string{
        $key = strtolower(trim($name));
        $key = str_replace([" ", "-"], "_", $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? "";
        if(isset(self::TRINKETS[$key])){ return $key; }
        foreach(self::TRINKETS as $id => $trinket){
            if(strtolower($trinket["name"]) === strtolower(trim($name))){ return $id; }
        }
        return null;
    }
}
