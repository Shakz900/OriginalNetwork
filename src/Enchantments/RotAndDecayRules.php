<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Rot and Decay (Mastery, max 10, Armor) — wiki (Enchanting table):
 * "Decay the world around you, increasingly damaging the health and
 * durability of enemies standing on decayed blocks. Also spawns Rotten
 * Corpses that deal massive durability damage to enemy players on
 * contact."
 *
 * Was NOT IMPLEMENTED: no decayed-block system and no corpse summons
 * existed. The wiki publishes no radius, duration, damage or corpse
 * numbers, so every number below is a PLUGIN DESIGN DECISION, not
 * wiki canon.
 *
 * Design decisions:
 * - Decay aura: every 5 seconds the wearer's surroundings decay out
 *   to radius (3 + level) blocks (L1 = 4, L10 = 13). Decayed ground
 *   stays decayed for 30 seconds, refreshed by each aura tick.
 *   A "decayed block" is a tracked world position (DecayService),
 *   not a changed block type — changing real blocks would grief
 *   claims and fight the claim system, and there is no second block
 *   authority (see AGENTS.md). The live tick renders the decay with
 *   particles at the wearer's feet instead.
 * - Enemy standing on decayed ground (within 1 block horizontally of
 *   a decayed position, same Y): 0.5 HP magic damage per level per
 *   second + 1 durability damage per level per second to every worn
 *   armor piece. Damage scales with level ("increasingly damaging").
 * - Rotten Corpse: when the wearer kills a player, a corpse is left
 *   at the victim's position. It lasts (20 + 2 x level) seconds
 *   (L1 = 22s, L10 = 40s) with radius (3 + 0.5 x level) blocks
 *   (L1 = 3.5, L10 = 8). Enemies inside the radius take 0.5 HP/s
 *   magic damage + 2 durability damage per level per second to every
 *   worn armor piece ("massive durability damage"). At most 3 live
 *   corpses per wearer; a 4th kill replaces the oldest.
 * - A corpse is a tracked decaying zone, NOT a spawned mob: spawning
 *   a mob would create a second summon authority next to
 *   CosmicSummonService and a corpse mob would need AI, targeting
 *   and cleanup of its own. The live tick renders it with particles
 *   at the corpse position.
 * - Same-faction members, allies and truces are never targets of the
 *   aura or a corpse (same rule as Destruction).
 */
final class RotAndDecayRules{
    /** PLUGIN DESIGN DECISION: seconds between decay-aura ticks. */
    public const AURA_INTERVAL_SECONDS = 5;
    /** PLUGIN DESIGN DECISION: decayed ground lasts this long (refreshed by the aura). */
    public const DECAY_DURATION_SECONDS = 30;
    /** PLUGIN DESIGN DECISION: decay aura base radius in blocks. */
    public const DECAY_BASE_RADIUS = 3.0;
    /** PLUGIN DESIGN DECISION: extra decay radius per Rot and Decay level. */
    public const DECAY_RADIUS_PER_LEVEL = 1.0;
    /** PLUGIN DESIGN DECISION: HP/s per level to enemies on decayed ground. */
    public const DECAY_HEALTH_DAMAGE_PER_LEVEL = 0.5;
    /** PLUGIN DESIGN DECISION: durability/s per level to enemies on decayed ground. */
    public const DECAY_DURABILITY_PER_LEVEL = 1.0;
    /** PLUGIN DESIGN DECISION: Rotten Corpse base lifetime in seconds. */
    public const CORPSE_BASE_LIFETIME_SECONDS = 20;
    /** PLUGIN DESIGN DECISION: extra corpse lifetime per level. */
    public const CORPSE_LIFETIME_PER_LEVEL = 2;
    /** PLUGIN DESIGN DECISION: Rotten Corpse base radius in blocks. */
    public const CORPSE_BASE_RADIUS = 3.0;
    /** PLUGIN DESIGN DECISION: extra corpse radius per level. */
    public const CORPSE_RADIUS_PER_LEVEL = 0.5;
    /** PLUGIN DESIGN DECISION: HP/s to enemies inside a corpse radius. */
    public const CORPSE_HEALTH_DAMAGE_PER_SECOND = 0.5;
    /** PLUGIN DESIGN DECISION: durability/s per level to enemies inside a corpse radius. */
    public const CORPSE_DURABILITY_PER_LEVEL = 2.0;
    /** PLUGIN DESIGN DECISION: max live Rotten Corpses per wearer. */
    public const MAX_CORPSES_PER_WEARER = 3;

    public static function auraIntervalSeconds() : int{
        return self::AURA_INTERVAL_SECONDS;
    }

    /** Pure maths: decay aura radius in blocks at $level. */
    public static function decayRadius(int $level) : float{
        return self::DECAY_BASE_RADIUS + self::DECAY_RADIUS_PER_LEVEL * max(0, $level);
    }

    /** Pure maths: HP/s to an enemy standing on decayed ground at $level. */
    public static function decayHealthDamagePerSecond(int $level) : float{
        return self::DECAY_HEALTH_DAMAGE_PER_LEVEL * max(0, $level);
    }

    /** Pure maths: durability/s per worn piece to an enemy on decayed ground at $level. */
    public static function decayDurabilityPerSecond(int $level) : float{
        return self::DECAY_DURABILITY_PER_LEVEL * max(0, $level);
    }

    /** Pure maths: Rotten Corpse lifetime in seconds at $level. */
    public static function corpseLifetimeSeconds(int $level) : int{
        return self::CORPSE_BASE_LIFETIME_SECONDS + self::CORPSE_LIFETIME_PER_LEVEL * max(0, $level);
    }

    /** Pure maths: Rotten Corpse radius in blocks at $level. */
    public static function corpseRadius(int $level) : float{
        return self::CORPSE_BASE_RADIUS + self::CORPSE_RADIUS_PER_LEVEL * max(0, $level);
    }

    /** Pure maths: durability/s per worn piece to an enemy inside a corpse radius at $level. */
    public static function corpseDurabilityPerSecond(int $level) : float{
        return self::CORPSE_DURABILITY_PER_LEVEL * max(0, $level);
    }
}
