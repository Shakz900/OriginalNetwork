<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * The decision-making brain for the 20 autonomous factions.
 *
 * This is the layer that makes AI factions play like players instead of
 * reacting like scripted NPCs. It is deliberately pure/static where possible
 * so the decisions are testable without a server: given a faction's state
 * and what it can see, it answers the questions a player asks themselves.
 *
 * - Planning: chooseGoal() picks one goal at a time (gear up -> grind ->
 *   contest -> raid -> defend -> recover) from resources, gear, grudges,
 *   wars and live events, so a faction does not flail between all of them.
 * - Strategy: assessFight() is a risk check (strength, numbers, gear, health)
 *   returning engage / retreat / regroup, and expectedValue() weighs loot
 *   against the risk of losing gear and position.
 * - Prediction: predictPosition() intercepts a moving player instead of
 *   chasing their last seen spot; shouldChase() refuses bait (a low-health
 *   target running towards friends, a target the faction keeps losing to).
 * - Team coordination: focusTarget() picks one shared target (lowest health,
 *   isolated first); flankOffset() spreads attackers so they do not stack.
 * - Adaptation: recordFightOutcome() / memory entries remember who beat the
 *   faction and how; a faction that keeps losing to the same player avoids
 *   them solo, brings a group, or switches its gear focus to tank.
 * - Economy: nextGearInvestment() decides what the faction's money is for —
 *   grind more, buy the next gear tier, or save for a God Set — from its
 *   vault, stockpile and average gear tier.
 *
 * Long-term memory lives in the director's persisted state ("memory" map,
 * faction id -> opponent key -> record) so rivalries survive restarts and
 * last days, not one fight. This file only computes with it; the director
 * owns persistence (see AiFactionDirector::recordFightOutcome()).
 */
final class AiFactionBrain{
    public const GOALS=["gear_up","grind","contest","raid","defend","recover"];

    /** XP a faction level needs is level*100 (mirrors the director). */
    public const GOD_SET_VAULT_COST=500;
    public const GEAR_INVEST_VAULT_COST=150;

    /**
     * Pick the faction's current goal. $context keys: avg_gear_tier (0-4),
     * at_war (bool), top_grudge (int 0-100), event (""|"koth"|"envoy"|"lms"|
     * "boss"|"outpost"), war_score (int), vault (int), stockpile_total (int),
     * health_ratio (0-1, average visible-agent health), members (int).
     */
    public static function chooseGoal(array $factionState,array $context) : string{
        $tier=(float)($context["avg_gear_tier"]??0.0);
        $health=(float)($context["health_ratio"]??1.0);
        $grudge=(int)($context["top_grudge"]??0);
        $event=(string)($context["event"]??"");
        $atWar=(bool)($context["at_war"]??false);
        $vault=(int)($context["vault"]??0);
        // Hurt factions recover first: no plan survives walking in at half health.
        if($health<0.45){return "recover";}
        // A faction at war defends its base before anything else.
        if($atWar){return "defend";}
        // A burning grudge becomes a raid once the faction can actually win one.
        if($grudge>=60 && $tier>=2.0){return "raid";}
        // Live events outrank grinding, but only for factions geared to contest.
        if($event!=="" && $tier>=1.0){return "contest";}
        // Under-geared factions gear up; rich ones invest; everyone else grinds.
        if($tier<2.0){return "gear_up";}
        if($vault>=self::GOD_SET_VAULT_COST && $tier>=3.0){return "gear_up";}
        return "grind";
    }

    /**
     * Risk assessment for one fight. Returns winnable/confidence/action.
     * Strength is the same scale the director uses (members*10 + power);
     * gear is average gear tier 0-4; health is a 0-1 ratio.
     */
    public static function assessFight(float $ourStrength,float $theirStrength,int $ourCount,int $theirCount,float $ourHealth,float $theirHealth,float $ourGear=0.0,float $theirGear=0.0) : array{
        $numbers=$ourCount/max(1,$theirCount);
        $strength=$ourStrength/max(1.0,$theirStrength);
        $gearFactor=1.0+(($ourGear-$theirGear)*0.12);
        $healthFactor=$ourHealth/max(0.05,$theirHealth);
        $score=$strength*$gearFactor*$healthFactor*(0.7+0.3*min(2.0,$numbers));
        $confidence=max(0.0,min(1.0,($score-0.55)/1.1));
        if($score>=1.15){$action="engage";}
        elseif($score>=0.85){$action="skirmish";}
        elseif($ourHealth<0.35){$action="retreat";}
        else{$action="regroup";}
        return ["winnable"=>$score>=1.0,"confidence"=>round($confidence,2),"score"=>round($score,2),"action"=>$action];
    }

    /** Loot vs risk: is this fight worth it? $loot is faction points/money at stake. */
    public static function expectedValue(float $winChance,int $loot,int $risk) : float{
        return round($winChance*$loot-(1.0-$winChance)*$risk,1);
    }

    /**
     * Predict where a moving target will be in $leadSeconds, so hunters cut
     * them off instead of chasing their last seen position. $velocity is
     * [x,y,z] blocks per second; the result is clamped to a sane lead.
     */
    public static function predictPosition(array $position,array $velocity,float $leadSeconds) : array{
        $lead=max(0.0,min(3.0,$leadSeconds));
        return [
            (float)$position[0]+(float)$velocity[0]*$lead,
            (float)$position[1]+(float)$velocity[1]*$lead,
            (float)$position[2]+(float)$velocity[2]*$lead,
        ];
    }

    /**
     * Should this unit chase this target right now? Refuses bait: a target
     * the faction keeps losing to (memory avoid_until in the future), a chase
     * into superior numbers, or a low-health target running towards friends.
     */
    public static function shouldChase(array $memory,string $opponentKey,int $now,int $nearbyAllies,int $nearbyEnemies,float $targetHealthRatio) : bool{
        $record=$memory[$opponentKey]??null;
        if(is_array($record) && ($record["avoid_until"]??0)>$now){return false;}
        if($nearbyEnemies>$nearbyAllies+1){return false;}
        // Low-health target with friends nearby is bait, not a kill.
        if($targetHealthRatio<0.35 && $nearbyEnemies>=$nearbyAllies && $nearbyEnemies>0){return false;}
        return true;
    }

    /** One shared focus target: lowest health, isolated targets first. */
    public static function focusTarget(array $enemies) : ?string{
        // $enemies: key => ["health_ratio"=>float,"allies_near"=>int,"distance"=>float]
        $best=null;$bestScore=PHP_FLOAT_MAX;
        foreach($enemies as $key=>$enemy){
            $score=(float)($enemy["health_ratio"]??1.0)*100.0
                +(float)($enemy["allies_near"]??0)*25.0
                +(float)($enemy["distance"]??0.0)*0.05;
            if($score<$bestScore){$bestScore=$score;$best=(string)$key;}
        }
        return $best;
    }

    /** Flank offset for attacker $index so a team spreads instead of stacking. */
    public static function flankOffset(int $index,float $distance=6.0) : array{
        $angle=deg2rad((($index%6)-2.5)*24.0);
        return [cos($angle)*$distance,sin($angle)*$distance];
    }

    /**
     * Learn from a fight. $won=false after losing agents to $opponentKey.
     * Losses stack: 2+ losses to the same opponent without a win sets an
     * avoid window (don't fight them solo for an hour) and a counter — tank
     * gear and group fights — until the faction wins one back.
     */
    public static function adaptAfterFight(array $memory,string $opponentKey,bool $won,int $now) : array{
        $record=is_array($memory[$opponentKey]??null)?$memory[$opponentKey]:["wins"=>0,"losses"=>0,"last_fight"=>0,"avoid_until"=>0,"counter"=>"none"];
        if($won){
            $record["wins"]=(int)($record["wins"]??0)+1;
            $record["losses"]=0;
            $record["avoid_until"]=0;
            $record["counter"]="none";
        }else{
            $record["losses"]=(int)($record["losses"]??0)+1;
            if((int)$record["losses"]>=2){
                $record["avoid_until"]=$now+3600;
                $record["counter"]="tank_and_group";
            }
        }
        $record["last_fight"]=$now;
        $memory[$opponentKey]=$record;
        return $memory;
    }

    /** Memory weight: a loss from 3+ days ago barely counts in decisions. */
    public static function memoryWeight(array $record,int $now) : float{
        $age=$now-(int)($record["last_fight"]??0);
        if($age<86400){return 1.0;}
        if($age<259200){return 0.5;}
        return 0.15;
    }

    /**
     * Economy brain: what should this faction do with its money next?
     * Returns one of: grind_more, invest_gear, save_godset, buy_godset.
     * Vault is the persisted faction vault (campaign roster); $diamonds is
     * the director stockpile; $avgTier is the roster's average gear tier.
     */
    public static function nextGearInvestment(int $vault,int $diamonds,float $avgTier,int $members) : string{
        if($avgTier>=3.0 && $vault>=self::GOD_SET_VAULT_COST && $diamonds>=3){return "buy_godset";}
        if($avgTier>=3.0 && $vault<self::GOD_SET_VAULT_COST){return "save_godset";}
        if($avgTier>=1.0 && $vault>=self::GEAR_INVEST_VAULT_COST){return "invest_gear";}
        return "grind_more";
    }

    /** Stockpile cost (director resources) of one faction-wide gear investment. */
    public static function gearInvestmentCost(float $avgTier) : array{
        if($avgTier>=3.0){return ["iron"=>20,"gold"=>10,"diamonds"=>3];}
        if($avgTier>=2.0){return ["iron"=>15,"gold"=>5,"diamonds"=>1];}
        return ["iron"=>10,"gold"=>2,"diamonds"=>0];
    }
}
