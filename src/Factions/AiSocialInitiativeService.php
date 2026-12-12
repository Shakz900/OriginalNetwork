<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Emergent player-like social initiative (Shaakir, 2026-12-12
 * 10:01 GMT). AI members get bored, propose things in faction chat
 * ("you want to go into warzone and see what enemies are lurking"),
 * mates accept or decline by personality/gear/task/mood, parties
 * patrol the Warzone, spot whoever is actually there (intel from
 * presence, never omniscience), call allies in, fight multi-faction
 * battles, retreat when beaten, and decide what to do with looted
 * sets: keep for the faction, store in the base vault, sell on the
 * AH, or negotiate a sell-back to the victim faction at a high
 * price. Nothing is scripted: every decision is a function of
 * personality, mood, gear, relationships, distance and circumstance,
 * with seeded variation so different runs diverge.
 *
 * Pure decisions only — live callers turn them into real chat,
 * real movement and real battles; the simulation drives the same
 * decisions through the same combat accounting.
 */
final class AiSocialInitiativeService{

    public const ACTIVITIES = ["warzone_patrol", "envoy", "boss", "grind", "raid", "koth"];

    private static function rand(int &$state) : float{
        $state = ($state * 1103515245 + 12345) & 0x7FFFFFFF;
        return $state / 0x7FFFFFFF;
    }

    /**
     * Mood drift for one member over a cycle. Idle/grinding members
     * get bored; bored members propose things; a fight or a big loot
     * makes members confident; deaths make them wary. Returns the
     * new mood (steady|bored|confident|wary|focused).
     */
    public static function driftMood(array $member, string $task, array $traits, int $seed) : string{
        $state = $seed === 0 ? 424242 : abs($seed);
        $roll = self::rand($state);
        $idle = (int)($member["idle_seconds"] ?? 0);
        if($task === "patrol" || $task === "envoy"){ return $roll < 0.5 ? "confident" : "steady"; }
        if($task === "grind" && $roll < 0.30 + $idle / 20000.0){ return "bored"; }
        if($task === "build" && $roll < 0.18){ return "bored"; }
        if($roll < 0.08){ return "focused"; }
        if($roll < 0.14 && (float)($traits["caution"] ?? 0.5) > 0.6){ return "wary"; }
        return (string)($member["mood"] ?? "steady") === "bored" && $roll < 0.6
            ? "bored" : "steady";
    }

    /**
     * Does this member spontaneously propose an activity right now?
     * Boredom + aggression/social traits drive it; wary members and
     * members mid-task rarely do. Returns activity or null.
     *
     * @param array<string,float> $traits
     * @param array<string,mixed> $context phase, event live, gear tier
     */
    public static function propose(array $member, array $traits, array $context, int $seed) : ?string{
        $state = $seed === 0 ? 171717 : abs($seed);
        $mood = (string)($member["mood"] ?? "steady");
        $chance = 0.02
            + ($mood === "bored" ? 0.22 : 0.0)
            + ($mood === "confident" ? 0.08 : 0.0)
            + (float)($traits["aggression"] ?? 0.5) * 0.06
            + (float)($traits["diplomacy"] ?? 0.5) * 0.03
            - ($mood === "wary" ? 0.05 : 0.0)
            - (float)($traits["caution"] ?? 0.5) * 0.03;
        if(self::rand($state) >= max(0.0, $chance)){ return null; }
        $phase = (int)($context["phase"] ?? 0);
        // SOTW arc (Shaakir 10:03): nobody gank-wars in the first
        // minutes with no loot/gear. Early = grind/base/cautious
        // envoys; patrols and fights scale up as sets are built.
        $options = match(true){
            $phase === 0 => ["grind" => 6.0, "envoy" => 2.0],
            $phase === 1 => ["grind" => 4.0, "envoy" => 4.0, "warzone_patrol" => 1.5],
            $phase === 2 => ["grind" => 3.0, "envoy" => 4.0, "warzone_patrol" => 3.5],
            default => ["warzone_patrol" => 5.0, "envoy" => 4.0, "grind" => 2.0],
        };
        if($phase >= 2){ $options["boss"] = 2.5; $options["koth"] = 2.0; }
        if($phase >= 4 && (float)($traits["aggression"] ?? 0.5) > 0.55){ $options["raid"] = 2.0; }
        if(!empty($context["envoy_live"])){ $options["envoy"] += 4.0; }
        if(!empty($context["boss_live"])){ $options["boss"] = ($options["boss"] ?? 0) + 4.0; }
        $total = array_sum($options);
        $roll = self::rand($state) * $total;
        foreach($options as $activity => $weight){
            $roll -= $weight;
            if($roll <= 0){ return $activity; }
        }
        return "warzone_patrol";
    }

    /** Faction-chat line for a proposal, in the member's voice. */
    public static function proposalLine(string $memberName, string $activity, int $seed) : string{
        $lines = [
            "warzone_patrol" => [
                "you want to go into warzone and see what enemies are lurking",
                "bored at spawn, anyone want a warzone patrol?",
                "lets fly around warzone, see whos out there",
            ],
            "envoy" => [
                "envoys soon, whos coming to contest them?",
                "lets go grab envoys before the other factions do",
            ],
            "boss" => [
                "boss is up, need a party, whos in?",
                "lets take the boss, need bodies",
            ],
            "grind" => [
                "spawner room grind, need XP for books, join me",
                "grinding XP at base if anyone wants in",
            ],
            "raid" => [
                "think we can raid tonight? whos geared?",
                "lets go cause problems at an enemy base",
            ],
            "koth" => [
                "koth soon, lets hold the hill",
                "anyone for koth? free loot if we hold",
            ],
        ];
        $pool = $lines[$activity] ?? $lines["warzone_patrol"];
        $state = $seed === 0 ? 99 : abs($seed);
        return $memberName . " » " . $pool[(int)floor(self::rand($state) * count($pool)) % count($pool)];
    }

    /**
     * Does a mate accept the proposal? Personality, mood, role, gear
     * gap and current task decide; nobody is forced.
     *
     * @param array<string,float> $traits
     */
    public static function accepts(array $member, string $activity, array $traits,
        float $gearTier, int $seed) : bool{
        $state = $seed === 0 ? 313131 : abs($seed);
        $mood = (string)($member["mood"] ?? "steady");
        $chance = 0.35
            + (float)($traits["aggression"] ?? 0.5) * 0.25
            + ($mood === "bored" ? 0.25 : 0.0)
            + ($mood === "confident" ? 0.12 : 0.0)
            - ($mood === "wary" ? 0.20 : 0.0)
            - (float)($traits["caution"] ?? 0.5) * 0.15;
        if(in_array($activity, ["raid", "boss"], true) && $gearTier < 1.5){ $chance -= 0.25; }
        if($activity === "grind" && (int)($member["xp"] ?? 0) > 20000){ $chance -= 0.15; }
        if(($member["task"] ?? "") === "build" && ($member["role"] ?? "") === "engineer"){
            $chance -= 0.20; // engineers stay on the base project
        }
        return self::rand($state) < max(0.03, min(0.95, $chance));
    }

    /**
     * Ally call-in decision: will the allied faction come, how many,
     * and how late? Relationship, distance, gear, risk and
     * personality decide; declining and arriving late are real
     * outcomes. $kind: gank (come hit them with us) | help (we are
     * losing, save us).
     *
     * @param array<string,float> $traits ally personality
     * @return array{come:bool,party:int,delay_seconds:int,reason:string}
     */
    public static function allyCallDecision(string $kind, array $traits, float $opinion,
        float $distanceBlocks, float $allyGearTier, float $enemyStrengthRatio,
        int $allyMembers, int $seed, int $phase = 3) : array{
        // No ally gank wars before factions have gear worth fighting
        // over; distress help for a base defence is always answered.
        if($kind === "gank" && $phase < 2){
            return ["come" => false, "party" => 0, "delay_seconds" => 0,
                "reason" => "too early, still gearing up"];
        }
        $state = $seed === 0 ? 606060 : abs($seed);
        $score = 0.35
            + $opinion / 200.0
            + (float)($traits["diplomacy"] ?? 0.5) * 0.25
            + (float)($traits["aggression"] ?? 0.5) * ($kind === "gank" ? 0.20 : 0.08)
            - (float)($traits["caution"] ?? 0.5) * max(0.0, $enemyStrengthRatio - 1.0) * 0.35
            - min(0.25, $distanceBlocks / 4000.0)
            + ($allyGearTier >= 2.5 ? 0.08 : -0.05);
        if($kind === "help"){ $score += 0.10; } // allies answer distress more
        $come = self::rand($state) < max(0.03, min(0.97, $score));
        if(!$come){
            return ["come" => false, "party" => 0, "delay_seconds" => 0,
                "reason" => $enemyStrengthRatio > 1.4
                    ? "too risky, enemy too strong" : "busy / not worth it right now"];
        }
        $party = max(2, min(10, (int)round($allyMembers * (0.25 + self::rand($state) * 0.25))));
        // Travel time is real: distance at flight/ride speed + muster.
        $delay = (int)round(120 + $distanceBlocks / 18.0 + self::rand($state) * 240);
        return ["come" => true, "party" => $party, "delay_seconds" => $delay,
            "reason" => $kind === "gank" ? "coming to gank with you" : "coming to help, hold on"];
    }

    /**
     * What to do with a looted cosmic piece/set. Keep when a member
     * needs it (strategic distribution), store as a base spare when
     * it is high tier, sell back to the victim faction when they are
     * rich and the piece is valuable (they will pay over market to
     * get their God set back), otherwise AH it. Greed and diplomacy
     * tilt the choice; every outcome is recorded by the caller.
     *
     * @param array<string,float> $traits winner personality
     * @return array{action:string,ask_price:int,reason:string}
     *         action: keep|store|ah|sell_back
     */
    public static function lootDisposition(array $piece, bool $memberNeedsIt,
        array $traits, int $victimVault, int $seed) : array{
        $state = $seed === 0 ? 808080 : abs($seed);
        $value = (int)($piece["value"] ?? 5000);
        $tier = (string)($piece["tier"] ?? "cosmic");
        if($memberNeedsIt && self::rand($state) < 0.85){
            return ["action" => "keep", "ask_price" => 0,
                "reason" => "a member needs this piece; issued strategically"];
        }
        $greed = (float)($traits["greed"] ?? 0.5);
        $sellBackChance = ($tier === "god" || $tier === "gset") && $victimVault > $value * 2
            ? 0.25 + $greed * 0.35 : 0.05;
        $roll = self::rand($state);
        if($roll < $sellBackChance){
            return ["action" => "sell_back",
                "ask_price" => (int)round($value * (1.6 + $greed * 0.9)),
                "reason" => "victim faction will pay over market to get it back"];
        }
        if(in_array($tier, ["gset", "god"], true) && self::rand($state) < 0.45){
            return ["action" => "store", "ask_price" => 0,
                "reason" => "high-tier spare for the base vault"];
        }
        return ["action" => "ah", "ask_price" => (int)round($value * (0.95 + $greed * 0.3)),
            "reason" => "genuine surplus; listed on the AH"];
    }

    /**
     * Sell-back negotiation: victim faction counters, winner accepts
     * or holds. One round here; caller may loop with the counter as
     * the new ask. Escrow-safe settlement is the caller's (real
     * escrow state machine; player escrow always immune).
     *
     * @param array<string,float> $victimTraits
     * @param array<string,float> $winnerTraits
     * @return array{accepted:bool,counter:int,reason:string}
     */
    public static function sellBackNegotiation(int $askPrice, int $pieceValue,
        int $victimVault, array $victimTraits, array $winnerTraits, int $seed) : array{
        $state = $seed === 0 ? 909090 : abs($seed);
        $desperation = (float)($victimTraits["greed"] ?? 0.5) < 0.4 ? 1.3 : 1.0;
        $maxPay = (int)round($pieceValue * (1.25 + self::rand($state) * 0.55) * $desperation);
        if($askPrice <= $maxPay && $victimVault >= $askPrice){
            return ["accepted" => true, "counter" => $askPrice,
                "reason" => "paid the ask to recover the set"];
        }
        $counter = min($victimVault, (int)round($maxPay * (0.8 + self::rand($state) * 0.2)));
        $winnerFloor = (int)round($pieceValue * (1.05 + (float)($winnerTraits["greed"] ?? 0.5) * 0.4));
        if($counter >= $winnerFloor && $counter >= (int)round($askPrice * 0.7)){
            return ["accepted" => true, "counter" => $counter,
                "reason" => "met in the middle after negotiation"];
        }
        return ["accepted" => false, "counter" => $counter,
            "reason" => "victim would not meet the price; winner keeps/lists it"];
    }
}
