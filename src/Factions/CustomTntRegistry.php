<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Custom TNT definitions, from the CosmicPE wiki (wiki.cosmicpe.me/wiki/Cannoning).
 *
 * Wiki facts used here:
 * - Besides vanilla TNT there are 8 custom TNT types.
 * - TNT cap is 500 server-wide, including custom TNT from enchants and world events.
 * - TNT lobbed over Y255 will not explode nor deal durability damage above Y255.
 * - Gigantic: much larger radius; 2 extra explosions at y+3 / y-3 and 3 more at
 *   either x+3,z+3 or x-3,z-3.
 * - Lethal: 4x extra explosions at the same location; destroys 4/4 obsidian in one hit.
 * - Lucky: 2x spawner-drop chance from the explosion.
 * - Tactical: explosion only affects spawners.
 * - Mimic: repeats an explosion every 5 seconds for 15 seconds (3 explosions total).
 * - Hex: durability blocks it damages take 2x damage for 30 seconds.
 * - Silent: much less noise; only heard within 16x16 blocks (horizontally).
 * - Anti-Gravity: only affects blocks with gravity (e.g. sand); no physical events.
 *
 * Plugin defaults (wiki gives no numbers — flagged as such):
 * - Blast radii: vanilla 4.0, Gigantic 8.0, everything else 4.0.
 * - Gigantic's "another 3 explosions" diagonal wording is ambiguous; this plugin
 *   reads it as 2 diagonal explosions at (x+3,z+3) and (x-3,z-3), plus the 2
 *   vertical ones (4 extra explosions total).
 * - Vanilla audible radius 64 blocks (plugin default; wiki only gives Silent's 16).
 * - Mimic's repeats are the same type at the same location, 100 ticks apart.
 *
 * Pure logic: no PocketMine dependency, covered by tests/run.php.
 */
final class CustomTntRegistry{
    public const TNT_CAP = 500;
    public const MAX_Y = 255;

    /** @var array<string, array<string, mixed>> */
    private const TYPES = [
        "vanilla" => [
            "name" => "TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [], "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Standard TNT.",
        ],
        "gigantic" => [
            "name" => "Gigantic TNT", "radius" => 8.0, "obsidian_dp" => 1,
            "extra_offsets" => [[0, 3, 0], [0, -3, 0], [3, 0, 3], [-3, 0, -3]],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Much larger radius, with extra explosions above, below and diagonally.",
        ],
        "lethal" => [
            "name" => "Lethal TNT", "radius" => 4.0, "obsidian_dp" => 4,
            "extra_offsets" => [[0, 0, 0], [0, 0, 0], [0, 0, 0], [0, 0, 0]],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Dense explosion: 4x damage at the same spot, destroys 4/4 obsidian in one hit.",
        ],
        "lucky" => [
            "name" => "Lucky TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 2.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "2x chance a spawner drops from the explosion.",
        ],
        "tactical" => [
            "name" => "Tactical TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => true, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Explosion only affects spawners; no other blocks are affected.",
        ],
        "mimic" => [
            "name" => "Mimic TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 3, "repeat_interval_ticks" => 100,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Repeats the explosion every 5 seconds for 15 seconds (3 explosions).",
        ],
        "hex" => [
            "name" => "Hex TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 30, "audible_radius" => 64,
            "physical_events" => true,
            "description" => "Durability blocks it damages take 2x damage for 30 seconds.",
        ],
        "silent" => [
            "name" => "Silent TNT", "radius" => 4.0, "obsidian_dp" => 1,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => false,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 16,
            "physical_events" => true,
            "description" => "Quiet explosion, only heard within 16x16 blocks.",
        ],
        "anti_gravity" => [
            "name" => "Anti-Gravity TNT", "radius" => 4.0, "obsidian_dp" => 0,
            "extra_offsets" => [],
            "spawner_drop_multiplier" => 1.0,
            "spawners_only" => false, "gravity_only" => true,
            "repeat_count" => 1, "repeat_interval_ticks" => 0,
            "hex_seconds" => 0, "audible_radius" => 64,
            "physical_events" => false,
            "description" => "Only affects blocks with gravity (e.g. sand); causes no physical events.",
        ],
    ];

    /** @return string[] ids of the 8 custom types (vanilla excluded). */
    public static function customIds() : array{
        return array_values(array_filter(array_keys(self::TYPES), static fn(string $id) : bool => $id !== "vanilla"));
    }

    /** @return array<string, array<string, mixed>> all 9 types keyed by id. */
    public static function all() : array{ return self::TYPES; }

    public static function exists(string $id) : bool{ return isset(self::TYPES[$id]); }

    public static function isCustom(string $id) : bool{ return $id !== "vanilla" && isset(self::TYPES[$id]); }

    /** @return array<string, mixed>|null */
    public static function get(string $id) : ?array{ return self::TYPES[$id] ?? null; }

    public static function displayName(string $id) : string{ return (string)(self::TYPES[$id]["name"] ?? "TNT"); }

    public static function radius(string $id) : float{ return (float)(self::TYPES[$id]["radius"] ?? 4.0); }

    /** Obsidian durability points removed by one hit of this TNT (wiki: Lethal removes 4). */
    public static function obsidianDp(string $id) : int{ return (int)(self::TYPES[$id]["obsidian_dp"] ?? 1); }

    public static function spawnerDropMultiplier(string $id) : float{ return (float)(self::TYPES[$id]["spawner_drop_multiplier"] ?? 1.0); }

    public static function spawnersOnly(string $id) : bool{ return (bool)(self::TYPES[$id]["spawners_only"] ?? false); }

    public static function gravityOnly(string $id) : bool{ return (bool)(self::TYPES[$id]["gravity_only"] ?? false); }

    public static function hexSeconds(string $id) : int{ return (int)(self::TYPES[$id]["hex_seconds"] ?? 0); }

    public static function audibleRadius(string $id) : int{ return (int)(self::TYPES[$id]["audible_radius"] ?? 64); }

    public static function physicalEvents(string $id) : bool{ return (bool)(self::TYPES[$id]["physical_events"] ?? true); }

    /** Extra explosion offsets relative to the primary blast (Gigantic / Lethal). */
    public static function extraOffsets(string $id) : array{ return (array)(self::TYPES[$id]["extra_offsets"] ?? []); }

    /**
     * Full explosion plan: every blast (primary + extras + Mimic repeats) with
     * the tick offset it fires on. Wiki: above Y255 nothing explodes or deals
     * durability damage, so a plan above Y255 is empty.
     *
     * @return array<int, array{x: float, y: float, z: float, tick_offset: int, radius: float, type: string}>
     */
    public static function plan(string $type, float $x, float $y, float $z) : array{
        if($y > self::MAX_Y || !isset(self::TYPES[$type])){ return []; }
        $def = self::TYPES[$type];
        $blasts = [];
        $repeats = (int)$def["repeat_count"];
        $interval = (int)$def["repeat_interval_ticks"];
        for($repeat = 0; $repeat < $repeats; ++$repeat){
            $tickOffset = $repeat * $interval;
            $blasts[] = ["x" => $x, "y" => $y, "z" => $z, "tick_offset" => $tickOffset, "radius" => (float)$def["radius"], "type" => $type];
            foreach((array)$def["extra_offsets"] as [$ox, $oy, $oz]){
                $blasts[] = ["x" => $x + $ox, "y" => $y + $oy, "z" => $z + $oz, "tick_offset" => $tickOffset, "radius" => (float)$def["radius"], "type" => $type];
            }
        }
        return $blasts;
    }

    /** Spawner drop chance after this TNT's multiplier (wiki: Lucky is 2x). */
    public static function spawnerDropChance(string $type, float $baseChance) : float{
        return min(1.0, max(0.0, $baseChance) * self::spawnerDropMultiplier($type));
    }
}
