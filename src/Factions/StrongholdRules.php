<?php

declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Stronghold rules — wiki.cosmicpe.me/wiki/Stronghold (re-opened chunk 2).
 *
 * Wiki facts: a fort with 4 entrances and a control point in the centre;
 * the controlling faction gets a loot room with a replenishing chest; must
 * be walked to on foot (no /warp); capture 0.11%/s per capturer; shares
 * capture states with outposts; loot replenishes every 2h with KOTH loot.
 * Defence: barricade the 4 entrances with normal-durability blocks
 * (stone/glass/wool), durability 15 — an attacker breaks a block 15 times;
 * Chain Belt or Easter Basket item mods speed breaking. Stronghold Mask +
 * Royal Crown item mods speed capture.
 * Limitations: a faction cannot control more than 1 stronghold at a time;
 * flying is disabled around the control point; /sethome and /tpa are
 * disabled; ender pearls do not function (the Jelly Roll item mod bypasses
 * this); overworld strongholds have a 16-chunk protected land buffer.
 * Strongholds under attack periodically warn the previous capturer
 * regardless of distance.
 *
 * Pure logic; the live Stronghold service already implements the capture
 * loop and perks — this class owns the restriction checks so they are
 * testable without a server. Covered by tests/chunk2.php.
 */
final class StrongholdRules{
    public const CAPTURE_RATE_PER_SECOND = 0.0011; // 0.11% per capturer per second
    public const LOOT_REFILL_SECONDS = 7200; // 2 hours
    public const WALL_DURABILITY = 15; // breaks per block
    public const MAX_CONTROLLED_PER_FACTION = 1;
    public const PROTECTED_BUFFER_CHUNKS = 16;

    public static function canControlAnother(int $alreadyControlled) : bool{
        return $alreadyControlled < self::MAX_CONTROLLED_PER_FACTION;
    }

    /** Seconds for $capturers to reach full capture at 0.11%/s each. */
    public static function secondsToCapture(int $capturers) : float{
        if($capturers <= 0){ return INF; }
        return 100.0 / (self::CAPTURE_RATE_PER_SECOND * 100.0 * $capturers);
    }

    /** Capture progress gained in $seconds with $capturers (0–100). */
    public static function captureProgress(int $capturers, float $seconds) : float{
        return min(100.0, $capturers * self::CAPTURE_RATE_PER_SECOND * 100.0 * $seconds);
    }

    /** Ender pearls do not function — unless the player has Jelly Roll. */
    public static function canUseEnderPearl(bool $hasJellyRoll) : bool{
        return $hasJellyRoll;
    }

    public static function canFlyNearControlPoint() : bool{ return false; }
    public static function canSetHome() : bool{ return false; }
    public static function canTpa() : bool{ return false; }

    /** Breaks needed to break one barricade block (15 normally). */
    public static function breaksToDestroyWall(bool $hasChainBelt, bool $hasEasterBasket) : int{
        // The wiki says the two item mods speed breaking but publishes no
        // exact multiplier; the live layer applies a 2× speed (each break
        // counts double) — recorded here as a PLUGIN DEFAULT, not a wiki
        // value. The pure rule is the count: 15 breaks, halved with a mod.
        if($hasChainBelt || $hasEasterBasket){ return 8; }
        return self::WALL_DURABILITY;
    }

    public static function lootReady(int $lastRefillAt, int $now) : bool{
        return ($now - $lastRefillAt) >= self::LOOT_REFILL_SECONDS;
    }
}
