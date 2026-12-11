<?php

declare(strict_types=1);

namespace Network\Core\World;

/**
 * The End rules — wiki.cosmicpe.me/wiki/End and /wiki/Timeless_Dragon.
 *
 * Pure rules extracted from the pages (the live EndService already builds
 * the island, dragon and envoy timers; this class owns the rules that were
 * missing or only implicit, so they are testable without a server).
 *
 * Wiki facts:
 * - Entry: at most 5 inventory pets; Soul, Heroic and Mastery enchantments
 *   are disabled, along with Obliterate, Ragdoll and Rocket Escape.
 * - Void death does NOT destroy items: they are teleported to the last
 *   attacker's position. Items thrown into the void teleport to the
 *   nearest land. Logging out before falling into the void = death, with
 *   NO combat NPC spawned.
 * - Exit portals: stand still in the portal for 20 ticks (1s), take no
 *   damage, and not be combat-tagged, to teleport to the overworld.
 * - End Monster: 200HP, 20 armour, diamond sword, Wither I for 10s on hit;
 *   each kill shortens the End Envoy timer by 30–90s, never below 5 min.
 * - Killstreak XP: starts at 10,000 XP, multiplier
 *   m = 1.0 + floor(streak/5) × 0.1; every 100th kill guarantees a /gkit
 *   or /vkit bundle plus a Cosmic Swag Bag; streak resets on exiting End.
 * - End Envoy: 4-hour timer, 15–30 chests, better loot than overworld.
 * - Timeless Dragon: 2000HP, 8 armour, spawns every 4h, heals 1HP/1.25s,
 *   immune to status effects, suffocation and fire; TNT swarm 4HP + 1HP
 *   per 0.5s for 2–4s; up to 14 Wandering Souls (40HP, Wither II 5s);
 *   phases Perching ~5s / Circling 8–16s / Diving 15HP + knockback /
 *   Death 5s; top 3 damagers each get 2× Godly Chest.
 * - Disabled in End: disguises, faction banners, flight, redeeming Money
 *   Notes / XP Bottles (stacking them is allowed), and the long command
 *   blocklist in BLOCKED_COMMANDS.
 */
final class EndRules{
    public const MAX_PETS_ON_ENTRY = 5;
    public const EXIT_PORTAL_STAND_TICKS = 20;
    public const END_MONSTER_HP = 200.0;
    public const END_MONSTER_ARMOR = 20;
    public const END_MONSTER_WITHER_SECONDS = 10;
    public const ENVOY_REDUCTION_MIN_SECONDS = 30;
    public const ENVOY_REDUCTION_MAX_SECONDS = 90;
    public const ENVOY_TIMER_FLOOR_SECONDS = 300; // never below 5 minutes
    public const END_ENVOY_INTERVAL_SECONDS = 4 * 3600;
    public const END_ENVOY_MIN_CHESTS = 15;
    public const END_ENVOY_MAX_CHESTS = 30;
    public const KILLSTREAK_BASE_XP = 10000;
    public const KILLSTREAK_BUNDLE_EVERY = 100;
    public const DRAGON_HP = 2000.0;
    public const DRAGON_ARMOR = 8;
    public const DRAGON_SPAWN_INTERVAL_SECONDS = 4 * 3600;
    /** Dragon heals 1 HP every 1.25 seconds. */
    public const DRAGON_REGEN_HP = 1.0;
    public const DRAGON_REGEN_SECONDS = 1.25;
    public const MAX_WANDERING_SOULS = 14;
    public const WANDERING_SOUL_HP = 40.0;
    public const DRAGON_DIVE_DAMAGE = 15.0;
    public const DRAGON_TNT_DAMAGE = 4.0;

    /** Enchantments disabled in the End (by id). */
    public const DISABLED_ENCHANTMENTS = [
        "obliterate", "ragdoll", "rocket_escape",
    ];
    /** Enchantment tiers disabled in the End. */
    public const DISABLED_TIERS = ["soul", "heroic", "mastery"];

    /** Commands that do not work while in the End (wiki blocklist). */
    public const BLOCKED_COMMANDS = [
        "ah", "alchemist", "clearhand", "clearinventory", "collect",
        "confirm", "deathpoint", "delhome", "echest", "enchanter",
        "f assist", "f chest", "f home", "fill", "f vault", "f warp",
        "gkit", "home", "hub", "itemflip", "kit", "koth", "mkit", "nick",
        "pv", "relog", "sell", "server", "sethome", "shop", "showcase",
        "smite", "spawn", "tinkerer", "title", "tnt", "top", "tpa",
        "tpaccept", "tpahere", "tpdeny", "trade", "vkit", "warp", "wild",
        "withdraw", "xpbottle",
    ];

    public static function canEnterEnd(int $petCount) : bool{
        return $petCount <= self::MAX_PETS_ON_ENTRY;
    }

    public static function enchantmentDisabled(string $enchantId, string $tier) : bool{
        return in_array(strtolower(trim($enchantId)), self::DISABLED_ENCHANTMENTS, true)
            || in_array(strtolower(trim($tier)), self::DISABLED_TIERS, true);
    }

    public static function commandBlocked(string $command) : bool{
        return in_array(strtolower(trim($command)), self::BLOCKED_COMMANDS, true);
    }

    /**
     * Exit portal: needs 20 ticks standing still, no damage taken, not
     * combat-tagged.
     */
    public static function canUseExitPortal(int $standTicks, bool $tookDamage, bool $combatTagged) : bool{
        return $standTicks >= self::EXIT_PORTAL_STAND_TICKS && !$tookDamage && !$combatTagged;
    }

    /**
     * End Monster kill shortens the envoy timer by 30–90s, never below
     * 5 minutes. $reductionSeconds is the rolled value (30–90).
     */
    public static function envoyTimerAfterKill(int $timerSeconds, int $reductionSeconds) : int{
        $reduction = max(self::ENVOY_REDUCTION_MIN_SECONDS, min(self::ENVOY_REDUCTION_MAX_SECONDS, $reductionSeconds));
        return max(self::ENVOY_TIMER_FLOOR_SECONDS, $timerSeconds - $reduction);
    }

    /** Killstreak XP multiplier: m = 1.0 + floor(streak/5) × 0.1. */
    public static function killstreakMultiplier(int $streak) : float{
        return 1.0 + (intdiv(max(0, $streak), 5) * 0.1);
    }

    public static function killstreakXp(int $streak) : int{
        return (int)round(self::KILLSTREAK_BASE_XP * self::killstreakMultiplier($streak));
    }

    /** Every 100th End Monster kill guarantees a kit bundle + Swag Bag. */
    public static function grantsBundle(int $streak) : bool{
        return $streak > 0 && $streak % self::KILLSTREAK_BUNDLE_EVERY === 0;
    }

    /** Dragon regen over $seconds (1 HP per 1.25s). */
    public static function dragonRegen(int $seconds) : float{
        return (float)floor(max(0, $seconds) / self::DRAGON_REGEN_SECONDS) * self::DRAGON_REGEN_HP;
    }

    /** Timeless Dragon phase durations (seconds). */
    public static function phaseDuration(string $phase) : ?array{
        return match(strtolower(trim($phase))){
            "perching" => ["min" => 5, "max" => 5],
            "circling" => ["min" => 8, "max" => 16],
            "death" => ["min" => 5, "max" => 5],
            default => null,
        };
    }
}
