<?php
declare(strict_types=1);

namespace Network\Core\Player;

/**
 * Coin Flip tax (wiki Coin Flip fragments + Stronghold page, changelog
 * 2023-10-27). Pure rules.
 *
 * - Default: 10% of the winner's pot.
 * - Interstellar rank: tax-free (0%).
 * - Frozen stronghold owner: -2.5%.
 * - Interstellar Lounge: 7.5% instead of 10% — NOT evaluable here (no
 *   Interstellar Lounge world/warp exists in this plugin), so the rule
 *   takes it as a flag for when one does.
 * - Vote Store item (-2.5% for 1 day): no Vote Store purchase system
 *   exists, so it cannot be evaluated yet.
 *
 * Stacking is NOT stated on the wiki. PLUGIN DEFAULT stacking: start
 * from the base (10%, or 7.5% in the Lounge), subtract 2.5% for Frozen
 * ownership, floor at 0%; Interstellar rank overrides everything to 0%.
 * The tax is taken from the winner's winnings and burned (the wiki
 * names no recipient).
 */
final class CoinFlipTaxRules{
    public const BASE_RATE = 0.10;
    public const LOUNGE_RATE = 0.075;
    public const FROZEN_REDUCTION = 0.025;

    public static function rate(bool $interstellarRank, bool $frozenOwner, bool $inLounge = false) : float{
        if($interstellarRank){ return 0.0; }
        $rate = $inLounge ? self::LOUNGE_RATE : self::BASE_RATE;
        if($frozenOwner){ $rate -= self::FROZEN_REDUCTION; }
        return max(0.0, $rate);
    }

    public static function tax(int $pot, bool $interstellarRank, bool $frozenOwner, bool $inLounge = false) : int{
        return (int)floor(max(0, $pot) * self::rate($interstellarRank, $frozenOwner, $inLounge));
    }
}
