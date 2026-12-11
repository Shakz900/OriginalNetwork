<?php

declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * AI jackpot spending intelligence — chunk 2, decision 2026-12-11 11:58 GMT.
 *
 * An AI faction buys jackpot tickets only when it can afford them after
 * essentials: it must keep a reserve for equipment, upgrades and
 * production (a faction never drains the funds it needs to progress), and
 * it weighs the pool size, ticket price and expected value. Wealthier
 * factions participate more; poorer factions conserve. A faction never
 * buys more than a small share of its free funds in one draw, and never
 * more than the per-buyer ticket cap. The same $10,000/draw spend cap
 * that binds human players (Shaakir decision 2026-12-11 18:22 GMT,
 * JackpotService::MAX_SPEND_PER_BUYER_PER_DRAW) binds each AI faction
 * per draw — ticketsToBuy() never returns more than
 * floor(10000 / price) (20 at $500), whatever the price or balance.
 *
 * Expected value per ticket: pool × (1 / totalTickets) — the prize is the
 * whole pool, so EV = pool / totalTickets before this buy (0 when the
 * pool is empty). A ticket is worth buying on EV alone only when
 * EV ≥ price; factions with a "gambler" streak may buy a few tickets
 * below EV for the upside, but never more than the free-funds cap.
 *
 * Pure logic, covered by tests/chunk2.php.
 */
final class AiJackpotRules{
    /** Funds an AI faction always keeps for essentials (gear/upkeep). */
    public const ESSENTIAL_RESERVE = 5000;
    /** At most this share of free funds goes to jackpot tickets per draw. */
    public const MAX_FREE_FUNDS_SHARE = 0.10; // 10%
    /**
     * REMOVED 2026-12-11 (Shaakir decision 18:22 GMT): the old fixed
     * MAX_TICKETS_PER_DRAW = 25 ceiling. A fixed ticket count is wrong
     * when the price changes — the per-draw cap is now the $10,000
     * spend cap, computed from the price by
     * JackpotService::maxTicketsPerDraw($price) (20 at $500, 40 at
     * $250). See ticketsToBuy().
     */

    /** Free funds after the essential reserve. Never negative. */
    public static function freeFunds(int $balance) : int{
        return max(0, $balance - self::ESSENTIAL_RESERVE);
    }

    /** Expected value of one ticket given the current pool and ticket count. */
    public static function expectedValue(int $pool, int $totalTickets) : float{
        if($totalTickets <= 0 || $pool <= 0){ return 0.0; }
        return $pool / $totalTickets;
    }

    /**
     * How many tickets should this faction buy right now?
     * 0 when it cannot afford any (balance at or below the reserve), or
     * when the price is above the free-funds cap. Otherwise the smaller
     * of: tickets affordable from 10% of free funds, the per-draw cap,
     * the per-buyer cap, and the $10,000/draw spend cap
     * (JackpotService::maxTicketsPerDraw($price)) — with one refinement:
     * when EV is at least the price, the faction buys the full
     * affordable amount; when EV is below the price, it buys at most 3
     * "fun" tickets (and only if it is wealthy — free funds above
     * $50,000).
     */
    public static function ticketsToBuy(int $balance, int $pool, int $totalTickets, int $price) : int{
        if($price <= 0){ return 0; }
        $free = self::freeFunds($balance);
        if($free < $price){ return 0; }
        $affordable = (int)floor($free * self::MAX_FREE_FUNDS_SHARE / $price);
        $affordable = min($affordable, JackpotService::MAX_TICKETS_PER_BUYER, JackpotService::maxTicketsPerDraw($price));
        if($affordable <= 0){ return 0; }
        if(self::expectedValue($pool, $totalTickets) >= $price){ return $affordable; }
        // Below EV: only wealthy factions take a small punt.
        if($free < 50000){ return 0; }
        return min(3, $affordable);
    }

    public static function shouldBuy(int $balance, int $pool, int $totalTickets, int $price) : bool{
        return self::ticketsToBuy($balance, $pool, $totalTickets, $price) > 0;
    }
}
