<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Faction Shield (wiki: Base Building Guide) — pure rules, no PocketMine
 * types, so tests can cover the window math without a server.
 *
 * - Every faction gets a daily 8-hour shield window. During it, base
 *   claims (including the core claim) are protected from explosive damage.
 * - Custom blocks and spawners cannot be mined or exploded in protected
 *   claims from 1 hour before until 1 hour after the window.
 * - Base claims can neither be unclaimed nor overclaimed during the
 *   shield window.
 * - The shield can be configured to begin at any minute of the day; once
 *   configured it commences daily automatically. Timings cannot be
 *   reconfigured from 1 hour before until 1 hour after the window.
 * - The shield is basic protection for low-member hours; it does NOT
 *   protect against insiders (members can still break/build in their own
 *   claims — the territory rules already let members act in their own
 *   land).
 * - Raid claims and premium claims are NOT protected by the shield.
 * - Base claims created during an active shield are NOT protected.
 *
 * Plugin decisions (the wiki does not publish them):
 * - A faction that never configured a start time shields 00:00–08:00
 *   server time (DEFAULT_START_MINUTE = 0) — "every faction gets a daily
 *   8-hour shield window" is honoured rather than inventing a per-faction
 *   time.
 * - "Protected from explosive damage" cancels the whole explosion whose
 *   centre is in a protected claim (blocks and entities), and the custom
 *   blast code additionally skips protected blocks per-block so a blast
 *   centred outside a protected claim cannot clip its edge.
 * - Mining protection for custom blocks/spawners is already covered for
 *   outsiders by territory rules (non-members cannot break anything in
 *   another faction's claim); the shield's marginal effect is on
 *   explosions, which the cannoning code enforces.
 * - Shield configuration is leader-only (the wiki does not say who may
 *   configure it; leaders own faction settings elsewhere in this plugin).
 */
final class FactionShieldRules{
    /** Daily shield window length (wiki: 8 hours). */
    public const SHIELD_SECONDS = 8 * 3600;
    /** Reconfiguration lockout before/after the window (wiki: 1 hour). */
    public const LOCKOUT_SECONDS = 3600;
    public const DAY_SECONDS = 86400;
    /** Default window start when a faction never configured one: midnight. */
    public const DEFAULT_START_MINUTE = 0;

    /** Start of the shield window on the day beginning at $dayStart (UTC midnight). */
    public static function windowStart(int $dayStart, int $startMinute): int{
        return $dayStart + max(0, min(1439, $startMinute)) * 60;
    }

    /**
     * The shield window containing $now, or null.
     * A window starting late in the day runs past midnight, so yesterday's
     * window is checked too.
     *
     * @return array{start: int, end: int}|null
     */
    public static function activeWindow(int $startMinute, int $now): ?array{
        $dayStart = (int)floor($now / self::DAY_SECONDS) * self::DAY_SECONDS;
        foreach([$dayStart, $dayStart - self::DAY_SECONDS] as $day){
            $start = self::windowStart($day, $startMinute);
            $end = $start + self::SHIELD_SECONDS;
            if($now >= $start && $now < $end){ return ["start" => $start, "end" => $end]; }
        }
        return null;
    }

    public static function isShieldActive(int $startMinute, int $now): bool{
        return self::activeWindow($startMinute, $now) !== null;
    }

    /** Start of the next shield window at or after $now. */
    public static function nextWindowStart(int $startMinute, int $now): int{
        $dayStart = (int)floor($now / self::DAY_SECONDS) * self::DAY_SECONDS;
        $today = self::windowStart($dayStart, $startMinute);
        return $now < $today ? $today : $today + self::DAY_SECONDS;
    }

    /**
     * True when timings cannot be reconfigured: from 1 hour before until
     * 1 hour after the window (which includes the window itself).
     */
    public static function isInLockout(int $startMinute, int $now): bool{
        if(self::activeWindow($startMinute, $now) !== null){ return true; }
        $next = self::nextWindowStart($startMinute, $now);
        if($now >= $next - self::LOCKOUT_SECONDS && $now < $next){ return true; }
        $prevEnd = $next - self::DAY_SECONDS + self::SHIELD_SECONDS;
        return $now >= $prevEnd && $now < $prevEnd + self::LOCKOUT_SECONDS;
    }

    public static function canReconfigure(int $startMinute, int $now): bool{
        return !self::isInLockout($startMinute, $now);
    }

    /** Only base and core claims are ever shield-protected (raid/premium are not). */
    public static function isShieldableClaim(string $claimType): bool{
        return $claimType === ClaimTypeRules::TYPE_BASE || $claimType === ClaimTypeRules::TYPE_CORE;
    }

    /**
     * Explosion protection: the 8-hour window, base/core claims only, and
     * only when the claim was created before this window started (claims
     * created during an active shield are NOT protected).
     */
    public static function isClaimProtected(string $claimType, int $claimedAt, int $startMinute, int $now): bool{
        if(!self::isShieldableClaim($claimType)){ return false; }
        $window = self::activeWindow($startMinute, $now);
        if($window === null){ return false; }
        return $claimedAt < $window["start"];
    }

    /**
     * Custom-block / spawner protection: the extended window — from 1 hour
     * before until 1 hour after the shield window. Same claim-type and
     * created-before-the-window rules as explosion protection.
     */
    public static function isValuableProtected(string $claimType, int $claimedAt, int $startMinute, int $now): bool{
        if(!self::isShieldableClaim($claimType)){ return false; }
        // The extended window is [start - 1h, end + 1h). Outside the active
        // window the relevant window may be the one that just ended
        // (yesterday's start) or the one about to start (today's start),
        // so both are checked. A claim created during a window is not
        // protected by that window, but is by later ones it predates.
        $dayStart = (int)floor($now / self::DAY_SECONDS) * self::DAY_SECONDS;
        foreach([$dayStart, $dayStart - self::DAY_SECONDS] as $day){
            $start = self::windowStart($day, $startMinute);
            $end = $start + self::SHIELD_SECONDS;
            if($claimedAt >= $start){ continue; }
            if($now >= $start - self::LOCKOUT_SECONDS && $now < $end + self::LOCKOUT_SECONDS){ return true; }
        }
        return false;
    }

    /** Parse "HH:MM" (24-hour) into minutes since midnight, or null. */
    public static function parseStartTime(string $time): ?int{
        if(preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])$/', trim($time), $m) !== 1){ return null; }
        return (int)$m[1] * 60 + (int)$m[2];
    }

    /** Minutes since midnight as "HH:MM". */
    public static function formatStartMinute(int $minute): string{
        $minute = max(0, min(1439, $minute));
        return sprintf("%02d:%02d", (int)($minute / 60), $minute % 60);
    }
}
