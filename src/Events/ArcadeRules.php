<?php

declare(strict_types=1);

namespace Network\Core\Events;

/**
 * Arcade rules — wiki.cosmicpe.me/wiki/Arcade. This page was missing from
 * the implementation entirely (no Arcade code existed before chunk 2).
 *
 * Wiki facts: /warp arcade, PvP-focused warp, 1v1 side + teams side.
 * Global: 100% Holy White Scroll negation; a player CAN enter the SafeZone
 * while in combat; a player CANNOT ender pearl into the SafeZone.
 * 1v1 side: hitting a player initiates a 1v1; other nearby players are
 * vanished temporarily; friendly-fire is enabled. Teams side: initiating a
 * fight with a faction does NOT cloak other factions.
 *
 * Hardpoint (teams side): factions earn points by controlling a zone that
 * rotates every 90 seconds; 1 point per 5 seconds of uncontested control;
 * first faction to 100 points wins; rewards go to /collect.
 *
 * Destroy the Core (teams side): an obsidian core with 500 health, mined
 * 500 times to destroy; the player who lands the final blow wins; rewards
 * go to /collect.
 *
 * Pure logic, covered by tests/chunk2.php. The live layer (warp, vanishing,
 * /collect delivery) is a Main wiring task; this class owns the rules and
 * the event state machines so they are testable without a server.
 */
final class ArcadeRules{
    public const HOLY_WHITE_NEGATION = 1.0; // 100%
    public const HARDPOINT_ZONE_ROTATE_SECONDS = 90;
    public const HARDPOINT_POINT_SECONDS = 5;
    public const HARDPOINT_WIN_POINTS = 100;
    public const CORE_HEALTH = 500;

    public static function canEnterSafeZoneInCombat() : bool{ return true; }
    public static function canPearlIntoSafeZone() : bool{ return false; }
    /** 1v1 side: a hit initiates a 1v1 and nearby players are vanished. */
    public static function duelStartsOnHit(string $side) : bool{ return $side === "1v1"; }
    public static function nearbyPlayersVanished(string $side) : bool{ return $side === "1v1"; }
    /** Teams side: starting a fight does NOT cloak other factions. */
    public static function fightCloaksOtherFactions(string $side) : bool{ return false; }

    /**
     * Hardpoint points earned for $seconds of uncontested control.
     * 1 point per full 5 seconds.
     */
    public static function hardpointPoints(int $seconds) : int{
        return max(0, intdiv(max(0, $seconds), self::HARDPOINT_POINT_SECONDS));
    }

    public static function hardpointWon(int $points) : bool{
        return $points >= self::HARDPOINT_WIN_POINTS;
    }

    /** Seconds of uncontested control needed to reach 100 points. */
    public static function hardpointSecondsToWin() : int{
        return self::HARDPOINT_WIN_POINTS * self::HARDPOINT_POINT_SECONDS;
    }

    /** Destroy the Core: mines remaining before the core is destroyed. */
    public static function coreHealthAfterMines(int $mines) : int{
        return max(0, self::CORE_HEALTH - max(0, $mines));
    }

    public static function coreDestroyed(int $mines) : bool{
        return $mines >= self::CORE_HEALTH;
    }
}
