<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * The 3 CosmicPE strongholds, from the wiki (wiki.cosmicpe.me/wiki/Stronghold).
 *
 * Wiki facts:
 * - A stronghold is a fort with 4 entrances and a control point at its centre.
 *   The controlling faction gets a loot room with a replenishing loot chest,
 *   plus multipliers and combat perks.
 * - Locations: Infernal (5000x, 5000z, overworld), Frozen (-5000x, -5000z,
 *   overworld), Abyssal (255x, 5z, End). Frequency 24/7.
 * - Capture: standing in the control point raises capture by 0.11% per second
 *   per capturer. Stronghold Mask and the Royal Crown item mod speed it up.
 *   Strongholds share the same capture states as outposts.
 * - Loot: on gaining control, use any [Loot Room] sign to collect from a
 *   replenishing chest; the chest replenishes once every 2 hours with KOTH loot.
 * - Defence: the controlling faction can barricade the 4 entrances with normal
 *   durability blocks (stone, glass, wool...); blocks have 15 durability
 *   points, so attackers must break a block 15 times for it to break.
 * - Limitations: a faction cannot control more than 1 stronghold at a time.
 *   Flying is disabled around the control point; /sethome and /tpa are
 *   disabled; ender pearls do not function (Jelly Roll item mod bypasses).
 * - Overworld strongholds have a 16-chunk protected-land buffer.
 * - Rewards (wiki map configuration): Infernal — fly everywhere regardless of
 *   rank, -10% /enchanter discount, no /ah tax, 1,399 faction points / loot
 *   every 2 hours, +15% damage to players in heroic armour, immune to
 *   Tombstone. Frozen — +20% faction point multiplier, higher /sell price
 *   (Emerald/Gold/Iron Block), -2.5% Coin Flip tax, +10% bonus /jackpot
 *   tickets, 1,399 faction points / loot every 2 hours, immune to Abyssal
 *   stronghold perks. Abyssal — negate ALL enemy armour set bonuses, 33%
 *   chance to negate Monopoly effect, 1.5x custom block generator output,
 *   +10% mob spawner spawn rates, 1,399 faction points / loot every 2 hours.
 *
 * Plugin defaults (flagged):
 * - This server's factions map is a ~140-block warzone with bases at radius
 *   ~140, and it has no End world, so the wiki coordinates (5000, 5000) lie
 *   outside the built map and Abyssal's End location does not exist here.
 *   In-world positions are therefore scaled-down equivalents in the factions
 *   world (Infernal +96/+96, Frozen -96/-96, Abyssal +96/-96); the wiki
 *   coordinates are kept in the definitions for reference.
 * - Capture radius is 12 blocks (plugin default; the wiki gives no radius).
 * - Releasing an enemy-held stronghold takes double the capture time, mirroring
 *   the wiki outpost rule (strongholds "share the same capture states").
 * - Perk enforcement is wired into the live systems (2026-12-11, area 2):
 *   see FactionStrongholdService::hasPerkForPlayer() and the hook sites it
 *   names (enchanter, /ah, /sell, combat listeners, faction points). Still
 *   unwired, with no system to hook: Coin Flip tax, /jackpot tickets,
 *   custom block generator output, spawner spawn rates.
 *
 * Pure logic: no PocketMine dependency, covered by tests/run.php.
 */
final class StrongholdDefinitions{
    public const CAPTURE_PERCENT_PER_SECOND_PER_CAPTURER = 0.11;
    public const LOOT_REFILL_SECONDS = 7200;
    public const FACTION_POINTS = 1399;
    public const WALL_DURABILITY = 15;
    public const CAPTURE_RADIUS = 12;
    public const PROTECTED_BUFFER_CHUNKS = 16;

    /** @var array<string, array<string, mixed>> */
    private const STRONGHOLDS = [
        "infernal" => [
            "name" => "Infernal", "world" => "overworld",
            "wiki_x" => 5000, "wiki_z" => 5000,
            "offset_x" => 96, "offset_z" => 96,
            "perks" => [
                "infernal_fly" => "Fly everywhere regardless of rank",
                "infernal_enchanter_discount" => "-10% /enchanter discount",
                "infernal_no_ah_tax" => "No /ah tax",
                "infernal_heroic_damage" => "+15% damage to players in heroic armour",
                "infernal_tombstone_immune" => "Immune to Tombstone",
            ],
        ],
        "frozen" => [
            "name" => "Frozen", "world" => "overworld",
            "wiki_x" => -5000, "wiki_z" => -5000,
            "offset_x" => -96, "offset_z" => -96,
            "perks" => [
                "frozen_point_multiplier" => "+20% faction point multiplier",
                "frozen_sell_boost" => "Higher /sell price (Emerald Block, Gold Block, Iron Block)",
                "frozen_coinflip_tax" => "-2.5% Coin Flip tax",
                "frozen_jackpot_bonus" => "+10% bonus /jackpot tickets",
                "frozen_abyssal_immune" => "Immune to Abyssal Stronghold perks",
            ],
        ],
        "abyssal" => [
            "name" => "Abyssal", "world" => "end",
            "wiki_x" => 255, "wiki_z" => 5,
            "offset_x" => 96, "offset_z" => -96,
            "perks" => [
                "abyssal_negate_set_bonuses" => "Negate ALL enemy armour set bonuses",
                "abyssal_negate_monopoly" => "33% chance to negate Monopoly effect",
                "abyssal_generator_boost" => "1.5x custom block generator output",
                "abyssal_spawner_boost" => "+10% mob spawner spawn rates",
            ],
        ],
    ];

    /** @return string[] */
    public static function ids() : array{ return array_keys(self::STRONGHOLDS); }

    /** @return array<string, array<string, mixed>> */
    public static function all() : array{ return self::STRONGHOLDS; }

    /** @return array<string, mixed>|null */
    public static function get(string $id) : ?array{ return self::STRONGHOLDS[$id] ?? null; }

    public static function displayName(string $id) : string{ return (string)(self::STRONGHOLDS[$id]["name"] ?? $id); }

    /** @return array<string, string> perk id => description. */
    public static function perks(string $id) : array{ return (array)(self::STRONGHOLDS[$id]["perks"] ?? []); }

    /**
     * Seconds for one faction to capture an unheld stronghold solo
     * (100% / 0.11% per second), before any capture-speed bonuses.
     */
    public static function soloCaptureSeconds() : float{
        return 100.0 / self::CAPTURE_PERCENT_PER_SECOND_PER_CAPTURER;
    }

    /** Capture progress gained in $seconds by $capturers (before speed bonuses). */
    public static function captureProgress(float $seconds, int $capturers) : float{
        return self::CAPTURE_PERCENT_PER_SECOND_PER_CAPTURER * $seconds * max(0, $capturers);
    }
}
