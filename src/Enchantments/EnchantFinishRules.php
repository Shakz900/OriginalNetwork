<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Pure rules finishing the APPROXIMATION enchants to their CosmicPE wiki
 * descriptions (2026-12-12). Where the wiki publishes no number, the
 * constant is a documented plugin design decision, not claimed wiki data.
 */
final class EnchantFinishRules{
    /** Assassin: up to 1.25x close, LESS beyond 2 blocks. Continuous: full bonus at 0, none at 2, penalty growing beyond. */
    public static function assassinMultiplier(int $level, float $distance, bool $shadow = false): float{
        if($level <= 0){ return 1.0; }
        $maxBonus = $shadow ? min(0.875, 0.175 * $level) : min(0.25, 0.05 * $level);
        if($distance <= 2.0){ return 1.0 + $maxBonus * (1.0 - $distance / 2.0); }
        $penaltyPerBlock = $shadow ? 0.06 : 0.04;
        return max(0.50, 1.0 - $penaltyPerBlock * $level * min(3.0, $distance - 2.0) / 3.0 - 0.02 * $level);
    }

    /** Ghost: hidden from /near only in friendly (own/ally) territory, level widens: L1 own claim, L2+ ally claim too. */
    public static function ghostHidden(int $level, bool $inOwnClaim, bool $inAllyClaim): bool{
        if($level <= 0){ return false; }
        return $inOwnClaim || ($level >= 2 && $inAllyClaim);
    }

    /** Ghostly Ghost: hidden from all /near beyond 25/50/100 blocks by level. */
    public static function ghostlyHidden(int $level, float $distance): bool{
        $range = [1 => 25.0, 2 => 50.0, 3 => 100.0][$level] ?? 0.0;
        return $range > 0.0 && $distance > $range;
    }

    /** Opening Combo: entering combat = first damaging hit after >=10s out of combat; +2%/level for 5s, 60s cooldown. */
    public static function openingComboActive(?int $lastCombatAt, ?int $procAt, int $now): bool{
        if($procAt !== null && $now - $procAt < 5){ return true; }
        return false;
    }
    public static function openingComboShouldProc(?int $lastCombatAt, ?int $lastProcAt, int $now): bool{
        if($lastProcAt !== null && $now - $lastProcAt < 60){ return false; }
        return $lastCombatAt === null || $now - $lastCombatAt >= 10;
    }
    public static function openingComboMultiplier(int $level): float{ return 1.0 + 0.02 * max(0, $level); }

    /**
     * Aegis/Holy Aegis per-attacker: damage from attackers beyond the
     * threshold-th distinct recent attacker is reduced. Aegis threshold
     * 8-level, halved. Holy Aegis threshold 1, reduction scales with
     * extra attackers (10% each, cap 50%).
     * @param list<string> $recentAttackerKeys distinct, oldest first
     */
    public static function aegisMultiplier(string $id, int $level, array $recentAttackerKeys, string $attackerKey): float{
        $order = array_values(array_unique($recentAttackerKeys));
        $pos = array_search($attackerKey, $order, true);
        $rank = $pos === false ? count($order) + 1 : $pos + 1;
        if($id === "holy_aegis"){
            $extra = max(0, $rank - 1);
            return 1.0 - min(0.50, 0.10 * $extra * max(1, $level) / 3.0);
        }
        $threshold = max(1, 8 - $level);
        return $rank > $threshold ? 0.5 : 1.0;
    }

    /**
     * Set negation exact: victim set incoming multiplier $incoming (<1 is
     * negation). Negating fraction $f of the negation restores damage by
     * multiplier (1 - (1-$incoming)*(1-$f)) / $incoming applied to the
     * already-reduced hit. Absolute Domination f = 12.5%/level cap 50%.
     * Infinite Luck: only listed specialty sets, by level tier.
     */
    public static function setNegateMultiplier(float $incoming, float $fraction): float{
        if($incoming >= 1.0 || $incoming <= 0.0 || $fraction <= 0.0){ return 1.0; }
        $f = min(0.5, $fraction);
        return (1.0 - (1.0 - $incoming) * (1.0 - $f)) / $incoming;
    }
    public static function infiniteLuckNegates(int $level, ?string $victimSetId): bool{
        $tiers = [1 => ["ranger", "yeti"], 2 => ["supreme"], 3 => ["phantom"], 4 => ["mother_of_yijki"], 5 => ["dimensional_traveler"]];
        if($victimSetId === null){ return false; }
        foreach($tiers as $tier => $sets){ if($level >= $tier && in_array($victimSetId, $sets, true)){ return true; } }
        return false;
    }

    /** Skill Swipe: steal XP points = 2*level from victim (capped by victim XP), transferred, never created. */
    public static function skillSwipeAmount(int $level, int $victimXp): int{
        return max(0, min($victimXp, 2 * max(0, $level)));
    }

    /** Poltergeist: immune Nature's Wrath snare; chance to negate set stun/damage 15%/level cap 45%. */
    public static function poltergeistNegateChance(int $level): float{ return min(0.45, 0.15 * max(0, $level)); }

    /** Death Pact anti-MKit: negated when an anti-mkit holder is within 8 blocks (proximity rule). */
    public static function deathPactNegated(bool $antiMkitWithin8): bool{ return $antiMkitWithin8; }
}
