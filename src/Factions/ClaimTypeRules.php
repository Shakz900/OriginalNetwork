<?php

declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Claim-type rules — pure logic, no PocketMine types.
 *
 * Wiki facts (wiki.cosmicpe.me, "Base Building"): "Claims are of four
 * types—core, base, raid, and premium. A core claim is the first piece of
 * land claimed by the faction, and determines location of the base. A core
 * claim cannot be unclaimed without unclaiming all claims (i.e., by running
 * /f unclaimall). Base claims are land that is connected to the core claim.
 * Raid claims are land disconnected from the base claim, and appear
 * dark-green in /f map to distinguish them from base claims (which appear
 * light-green). A raid claim is automatically unclaimed after 8 hours.
 * ... Premium claims are land claimed within a distance of ≤ 3 chunks from
 * the warzones in overworld or the nether. Unlike other kinds of claims,
 * premium claims are a weekly rental and are priced relative to their
 * distance from the warzone." Rental prices: 1 chunk $1,500,000 +
 * ($500,000 weekly increment); 2 chunks $1,125,000 + ($375,000 weekly
 * increment); 3 chunks $750,000 + ($250,000 weekly increment). "When a
 * base claim disconnects from its core claim, it is immediately transformed
 * into a raid claim. ... a raid claim turns into a base claim upon being
 * connected to another base claim." Timeline 2024-12-12: "claims >35 chunks
 * away from core will automatically be considered a raid claim" and "raid
 * claims expire after 8 hours (previously 24 hours)".
 *
 * Plugin defaults / interpretations (flagged): this plugin's whole
 * factions world IS the warzone, so "distance from the warzone" is measured
 * from the warzone spawn chunk; the wiki's "$X + ($Y weekly increment)" is
 * read as an $X one-off claim price plus a flat $Y rent each following
 * week (the wiki does not say the rent itself grows).
 */
final class ClaimTypeRules{

    public const TYPE_CORE = "core";
    public const TYPE_BASE = "base";
    public const TYPE_RAID = "raid";
    public const TYPE_PREMIUM = "premium";

    /** Wiki: raid claims auto-unclaim after 8 hours. */
    public const RAID_EXPIRY_SECONDS = 8 * 3600;
    /** Wiki: claims >35 chunks from the core are raid claims. */
    public const MAX_BASE_DISTANCE_CHUNKS = 35;
    /** Wiki: premium claims are within 3 chunks of the warzone. */
    public const PREMIUM_MAX_DISTANCE_CHUNKS = 3;
    public const PREMIUM_RENT_SECONDS = 7 * 86400;

    /**
     * Wiki premium rental table: distance (chunks from warzone) =>
     * [one-off claim price, weekly rent].
     */
    public const PREMIUM_RENT = [
        1 => ["initial" => 1500000, "weekly" => 500000],
        2 => ["initial" => 1125000, "weekly" => 375000],
        3 => ["initial" => 750000, "weekly" => 250000],
    ];

    /** @return array{initial: int, weekly: int}|null */
    public static function premiumRent(int $distanceChunks) : ?array{
        return self::PREMIUM_RENT[$distanceChunks] ?? null;
    }

    /**
     * Classify a newly claimed chunk.
     *
     * @param bool $isFirstClaim faction has no claims yet
     * @param bool $connectedToCore reachable from the core through same-faction claims
     * @param int $chebyshevFromCore Chebyshev chunk distance from the core claim
     * @param int|null $distanceToWarzoneChunks chunk distance to the warzone spawn chunk (null = unknown)
     */
    public static function classify(bool $isFirstClaim, bool $connectedToCore, int $chebyshevFromCore, ?int $distanceToWarzoneChunks) : string{
        if($isFirstClaim){
            return self::TYPE_CORE;
        }
        if($distanceToWarzoneChunks !== null && $distanceToWarzoneChunks >= 1 && $distanceToWarzoneChunks <= self::PREMIUM_MAX_DISTANCE_CHUNKS){
            return self::TYPE_PREMIUM;
        }
        if(!$connectedToCore || $chebyshevFromCore > self::MAX_BASE_DISTANCE_CHUNKS){
            return self::TYPE_RAID;
        }
        return self::TYPE_BASE;
    }

    public static function isRaidExpired(int $claimedAt, int $now) : bool{
        return $now - $claimedAt >= self::RAID_EXPIRY_SECONDS;
    }

    public static function isPremiumRentDue(int $rentDueAt, int $now) : bool{
        return $now >= $rentDueAt;
    }
}
