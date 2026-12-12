<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Deterministic per-faction personality for the 20 autonomous factions.
 *
 * Before this file every AI faction behaved identically: same war window
 * (strength ratio 0.62-1.65), same scout target (nearest non-ally), same
 * event interest, same retreat behaviour (none). Personality is derived
 * purely from the faction id (crc32), so it is stable across restarts and
 * needs no extra persisted state — the director only stores the outcomes
 * (grudges, level, truces), never the personality itself.
 *
 * Archetypes:
 * - aggressive: declares wars on near-parity or stronger foes, hunts the
 *   strongest / enemy targets, contests bosses and KOTH first, retreats late.
 * - defensive: only fights wars it is likely to win, scouts the nearest
 *   threat, holds outposts and KOTH, retreats early, offers truces when beaten.
 * - opportunistic: fights winnable wars, chases loot events (Envoy) first,
 *   scouts the weakest nearby target.
 * - trader: almost never declares war (needs a clear advantage), scouts
 *   for information only, prioritises Envoy and outpost income, retreats early.
 * - raider: declares on weaker targets, hunts the weakest faction and the
 *   biggest player-faction grudge, prioritises Envoy/LMS loot, retreats late.
 *
 * Difficulty 1-5 scales how sharply the archetype is expressed (war window
 * widening, retreat threshold, gear focus). It is cosmetic pressure, not a
 * separate power stat: a difficulty-5 trader still will not start wars.
 */
final class AiFactionPersonality{
    public const ARCHETYPES=["aggressive","defensive","opportunistic","trader","raider"];

    /** Archetype for a faction id, deterministic across restarts. */
    public static function archetype(string $factionId) : string{
        return self::ARCHETYPES[abs(crc32($factionId))%count(self::ARCHETYPES)];
    }

    /** Difficulty 1-5 for a faction id, deterministic across restarts. */
    public static function difficulty(string $factionId) : int{
        return (abs(crc32($factionId."|difficulty"))%5)+1;
    }

    /** Full personality snapshot for a faction id. */
    public static function forFaction(string $factionId) : array{
        $archetype=self::archetype($factionId);
        $difficulty=self::difficulty($factionId);
        return [
            "archetype"=>$archetype,
            "difficulty"=>$difficulty,
            "war_min"=>self::warMinRatio($archetype,$difficulty),
            "war_max"=>self::warMaxRatio($archetype,$difficulty),
            "retreat_health"=>self::retreatHealthRatio($archetype,$difficulty),
            "gear_focus"=>self::gearFocus($archetype),
            "event_priority"=>self::eventPriority($archetype),
            "scout_preference"=>self::scoutPreference($archetype),
        ];
    }

    /** Minimum attacker:defender strength ratio at which this faction will declare war. */
    public static function warMinRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>0.55,
            "defensive"=>0.85,
            "opportunistic"=>0.62,
            "trader"=>1.10,
            "raider"=>0.50,
            default=>0.62,
        };
        // Higher difficulty widens the window downwards (bolder), lower narrows it.
        return max(0.40,round($base-(($difficulty-3)*0.03),2));
    }

    /** Maximum attacker:defender strength ratio at which this faction will declare war. */
    public static function warMaxRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>1.90,
            "defensive"=>1.30,
            "opportunistic"=>1.65,
            "trader"=>1.40,
            "raider"=>1.50,
            default=>1.65,
        };
        return round($base+(($difficulty-3)*0.05),2);
    }

    /** Health fraction below which this faction's units break off and regroup. */
    public static function retreatHealthRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>0.15,
            "defensive"=>0.45,
            "opportunistic"=>0.30,
            "trader"=>0.45,
            "raider"=>0.20,
            default=>0.30,
        };
        return max(0.10,min(0.55,round($base-(($difficulty-3)*0.02),2)));
    }

    /** What this faction spends its gear progression on: damage, tank or balanced. */
    public static function gearFocus(string $archetype) : string{
        return match($archetype){
            "aggressive","raider"=>"damage",
            "defensive"=>"tank",
            default=>"balanced",
        };
    }

    /** Event types in the order this faction wants to contest them. */
    public static function eventPriority(string $archetype) : array{
        return match($archetype){
            "aggressive"=>["boss","koth","envoy","lms","outpost"],
            "defensive"=>["outpost","koth","boss","envoy","lms"],
            "opportunistic"=>["envoy","koth","outpost","boss","lms"],
            "trader"=>["envoy","outpost","koth","lms","boss"],
            "raider"=>["envoy","lms","boss","koth","outpost"],
            default=>["koth","envoy","boss","outpost","lms"],
        };
    }

    /** Rank of an event type in this faction's priority list (0 = most wanted). */
    public static function eventRank(string $factionId,string $event) : int{
        $priority=self::eventPriority(self::archetype($factionId));
        $rank=array_search($event,$priority,true);
        return $rank===false?count($priority):(int)$rank;
    }

    /** How this faction picks a scout target: strongest, weakest, nearest or enemy. */
    public static function scoutPreference(string $archetype) : string{
        return match($archetype){
            "aggressive"=>"strongest",
            "defensive"=>"nearest",
            "opportunistic"=>"weakest",
            "trader"=>"nearest",
            "raider"=>"weakest",
            default=>"nearest",
        };
    }

    /** Whether this faction offers a truce instead of a rivalry when it loses a war. */
    public static function offersTruceOnLoss(string $archetype) : bool{
        return in_array($archetype,["defensive","trader"],true);
    }

    /**
     * 20-trait vector (Checkpoint 2.1, core AI standard §2). Archetype
     * sets the centre of each trait; a per-faction seed offsets it, so
     * two aggressive factions differ measurably. Every trait is 0..1
     * and consumed by real decisions (economics below, war/retreat
     * above) — never a cosmetic label.
     *
     * @return array<string, float>
     */
    public static function traits(string $factionId) : array{
        $archetype = self::archetype($factionId);
        $centres = [
            // aggression caution greed loyalty ambition risk intelligence patience diplomacy suspicion
            "aggressive"    => [0.85,0.25,0.45,0.55,0.80,0.80,0.50,0.30,0.25,0.55],
            "defensive"     => [0.25,0.85,0.35,0.75,0.40,0.25,0.65,0.80,0.65,0.70],
            "opportunistic" => [0.55,0.45,0.70,0.40,0.65,0.65,0.60,0.45,0.50,0.60],
            "trader"        => [0.15,0.60,0.85,0.60,0.55,0.40,0.75,0.75,0.85,0.45],
            "raider"        => [0.75,0.35,0.75,0.35,0.70,0.75,0.45,0.25,0.20,0.65],
        ][$archetype] ?? [0.5,0.5,0.5,0.5,0.5,0.5,0.5,0.5,0.5,0.5];
        $names = ["aggression","caution","greed","loyalty","ambition","risk_tolerance","intelligence","patience","diplomacy","suspicion"];
        $traits = [];
        foreach($names as $i => $name){
            $offset = ((crc32($factionId . "|" . $name) & 0xFF) / 255.0 - 0.5) * 0.3;
            $traits[$name] = max(0.0, min(1.0, $centres[$i] + $offset));
        }
        // Derived traits: combinations, not independent dice.
        $traits["competitiveness"] = min(1.0, ($traits["ambition"] + $traits["aggression"]) / 2 + 0.1);
        $traits["economic_discipline"] = min(1.0, ($traits["caution"] + $traits["patience"] + $traits["intelligence"]) / 3 + ($archetype === "trader" ? 0.2 : 0.0));
        $traits["military_discipline"] = min(1.0, ($traits["intelligence"] + $traits["patience"]) / 2 + ($archetype === "defensive" ? 0.2 : 0.0));
        $traits["trustworthiness"] = max(0.0, min(1.0, ($traits["loyalty"] + $traits["diplomacy"]) / 2 - $traits["greed"] * 0.2));
        $traits["revenge_tendency"] = min(1.0, ($traits["aggression"] + $traits["suspicion"]) / 2);
        $traits["territorial_ambition"] = min(1.0, ($traits["ambition"] + $traits["aggression"]) / 2);
        $traits["cooperation"] = max(0.0, min(1.0, ($traits["diplomacy"] + $traits["loyalty"]) / 2));
        $traits["betrayal_willingness"] = max(0.0, min(1.0, $traits["greed"] * 0.5 + (1.0 - $traits["loyalty"]) * 0.5));
        $traits["loss_tolerance"] = max(0.0, min(1.0, $traits["risk_tolerance"] * 0.7 + $traits["aggression"] * 0.3));
        $traits["risk_appetite"] = $traits["risk_tolerance"];
        return $traits;
    }

    /**
     * Economic profile (Checkpoint 2.1): personality with mechanical
     * economic consequences. Same market, same balance — a trader, a
     * defensive saver and an aggressive spender decide differently.
     *
     * @return array{reserve_fraction: float, sell_markup: float, buy_threshold: float, jackpot_share: float, recipe_order: array<int,string>, budget: array<string,float>}
     */
    public static function economicProfile(string $factionId) : array{
        $t = self::traits($factionId);
        $archetype = self::archetype($factionId);
        return [
            // Share of vault kept untouched as emergency reserve.
            "reserve_fraction" => round(0.10 + $t["caution"] * 0.35 + $t["economic_discipline"] * 0.15, 3),
            // AH list price = base value x markup. Greedy lists high and
            // waits; disciplined lists near market and turns stock over.
            "sell_markup" => round(0.94 + $t["greed"] * 0.34 - $t["economic_discipline"] * 0.10, 3),
            // Buy from AH only when price <= recorded value x threshold.
            // Traders pounce on underpriced stock; cautious factions
            // need a deep discount; aggressive pay up for gear now.
            "buy_threshold" => round(0.82 + $t["greed"] * 0.18 + $t["aggression"] * 0.22 - $t["caution"] * 0.12, 3),
            // Share of free funds risked on jackpot per draw.
            "jackpot_share" => round(max(0.0, $t["risk_appetite"] * 0.18 - $t["economic_discipline"] * 0.08), 3),
            // Cosmic acquisition priorities (no manufacturing).
            "recipe_order" => match($archetype){
                "aggressive", "raider" => ["cosmic_weapon", "cosmic_chestplate", "enchant_book_legendary"],
                "defensive" => ["cosmic_chestplate", "white_scroll", "cosmic_helmet"],
                default => ["cosmic_chestplate", "enchant_book_ultimate", "cosmic_weapon"],
            },
            // Budget split of spendable funds (sums to 1.0).
            "budget" => self::budgetSplit($t, $archetype),
        ];
    }

    /** @return array<string,float> */
    private static function budgetSplit(array $t, string $archetype) : array{
        $raw = [
            "gear" => 0.25 + $t["aggression"] * 0.3,
            "base" => 0.15 + $t["caution"] * 0.3,
            "trading" => 0.10 + $t["greed"] * 0.35,
            "mercenaries" => 0.05 + $t["aggression"] * 0.15,
            "events" => 0.10 + $t["competitiveness"] * 0.15,
            "savings" => 0.10 + $t["economic_discipline"] * 0.3,
        ];
        $sum = array_sum($raw);
        foreach($raw as $k => $v){ $raw[$k] = round($v / $sum, 3); }
        return $raw;
    }

    /**
     * Marketplace decision for one listing (pure): buy / hold / ignore
     * from price vs recorded value, reserve, and personality. This is
     * the live AH-buy gate — expectedValue/willTradeWith feed it.
     */
    /**
     * Reserve/budget-aware discretionary spend gate (spy/merc/bounty):
     * a single purchase may not exceed $maxShare of the vault nor dip
     * into the personality emergency reserve. This is the deflation
     * brake — $25k spies and $19k mercs against ~$700 item prices
     * drained vaults faster than trade could refill them when the
     * only gate was "vault >= 2x cost".
     */
    public static function canAffordDiscretionary(string $factionId, int $vault, int $cost, float $maxShare = 0.20) : bool{
        if($cost <= 0 || $vault < $cost){ return false; }
        if($cost > (int)floor($vault * $maxShare)){ return false; }
        $reserve = (int)floor($vault * self::economicProfile($factionId)["reserve_fraction"]);
        return $vault - $cost >= $reserve;
    }
    public static function marketDecision(string $factionId, int $vault, int $price, int $recordedValue, float $demandIndex = 0.0) : string{
        if($price < 1 || $recordedValue < 1){ return "ignore"; }
        $profile = self::economicProfile($factionId);
        $reserve = (int)floor($vault * $profile["reserve_fraction"]);
        if($vault - $price < $reserve){ return "hold"; }
        // Hot items (real recent demand) are worth paying nearer market for.
        $threshold = $profile["buy_threshold"] + min(0.18, $demandIndex * 0.06);
        if($price <= (int)floor($recordedValue * $threshold)){ return "buy"; }
        return "ignore";
    }
}
