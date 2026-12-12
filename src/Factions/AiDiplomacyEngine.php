<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Diplomacy re-evaluation + outcome learning (Checkpoint 2.2).
 * Alliances are continuously weighed, never permanent flags: trust,
 * history, relative strength, benefit, shared enemies, reliability.
 * Learning: repeated outcomes change strategy in bounded, persistent
 * ways — no personality flips, no omniscience (only recorded facts).
 */
final class AiDiplomacyEngine{
    /** Score an alliance with $other from $self's perspective. */
    public static function allianceValue(array $traits,float $opinionOfOther,int $sharedEnemies,float $theirStrength,float $ourStrength,int $theirBetrayals) : array{
        $value=($traits["diplomacy"]??0.5)*30+($traits["cooperation"]??0.5)*20
            +$opinionOfOther*0.35+$sharedEnemies*14
            +min(25.0,$theirStrength/max(1.0,$ourStrength)*18)
            -$theirBetrayals*28-($traits["suspicion"]??0.5)*10;
        $verdict=$value>=45?"ally":($value>=25?"non_aggression":($value>=5?"neutral":"avoid"));
        return ["value"=>round($value,1),"verdict"=>$verdict,
            "explanation"=>"Alliance value ".round($value,1).": opinion ".round($opinionOfOther,1).", shared enemies ".$sharedEnemies.", their betrayals ".$theirBetrayals."."];
    }
    /**
     * Stage D player->AI diplomacy: an AI faction answers a player's
     * request from its real alliance value (traits + remembered
     * opinion + relative strength), never a coin flip. War
     * declarations are always registered (you can declare war on
     * anyone; they remember it).
     */
    public static function playerRequestDecision(string $type,float $allianceValue) : string{
        return match($type){
            "ally"=>$allianceValue>=25?"accept":"decline",
            "truce"=>$allianceValue>=5?"accept":"decline",
            "enemy"=>"accept",
            default=>"decline",
        };
    }
    /** Should we abandon/betray an existing ally? Only when value collapsed AND personality permits. */
    public static function abandonDecision(array $traits,float $allianceValue,int $allyWeakness,int $lootOpportunity) : array{
        $temptation=($traits["betrayal_willingness"]??0.3)*60+min(30,$lootOpportunity/5000)+$allyWeakness*0.3;
        $loyalty=($traits["loyalty"]??0.5)*70+max(0.0,$allianceValue);
        $action=$temptation>$loyalty+35?"betray":($allianceValue<5?"abandon":"support");
        return ["action"=>$action,"temptation"=>round($temptation,1),"loyalty"=>round($loyalty,1),
            "explanation"=>ucfirst($action).": temptation ".round($temptation,1)." vs loyalty ".round($loyalty,1).", alliance value ".round($allianceValue,1)."."];
    }
    /** Peace terms after a war: reparations scaled by damage + greed/diplomacy. */
    public static function peaceTerms(array $traits,int $damageDone,int $winnerVault) : array{
        $reparations=(int)round($damageDone*(0.3+($traits["greed"]??0.5)*0.7));
        return ["reparations"=>min($reparations,max(0,$winnerVault)),"truce_seconds"=>3600,
            "explanation"=>"Reparations ".$reparations." from damage ".$damageDone." (greed ".round($traits["greed"]??0.5,2).")."];
    }
    /**
     * Learning from recorded fight memory vs one opponent.
     * Repeated losses -> recruit/scout_first/seek_ally/stop_attacking,
     * chosen by traits; wins -> press_advantage. Bounded adjustment.
     */
    public static function strategyAdjustment(array $memoryRecord,array $traits,int $now) : array{
        $losses=(int)($memoryRecord["losses"]??0); $wins=(int)($memoryRecord["wins"]??0);
        $avoidUntil=(int)($memoryRecord["avoid_until"]??0);
        if($losses>=4){
            $action=($traits["diplomacy"]??0.5)>0.6?"seek_ally":(($traits["caution"]??0.5)>0.6?"stop_attacking":"recruit_and_regear");
        }elseif($losses>=2){$action="scout_first_tank_and_group";}
        elseif($wins>=2){$action="press_advantage";}
        else{$action="no_change";}
        return ["action"=>$action,"avoid_until"=>$avoidUntil,"losses"=>$losses,"wins"=>$wins,
            "explanation"=>"After ".$wins."W/".$losses."L vs this opponent: ".$action."."];
    }
    /** Merchant reliability from recorded trade outcomes (0..100). */
    public static function merchantReliability(int $goodTrades,int $scams,int $brokenPromises) : float{
        return max(0.0,min(100.0,50+$goodTrades*6-$scams*30-$brokenPromises*15));
    }
    /** Route learning: a route that trapped the bot twice is avoided. */
    public static function routeAvoided(array $routeRecord,int $now) : bool{
        return (int)($routeRecord["traps"]??0)>=2 && $now<(int)($routeRecord["avoid_until"]??0);
    }
    public static function recordTrap(array $routeRecord,int $now) : array{
        $routeRecord["traps"]=(int)($routeRecord["traps"]??0)+1;
        if($routeRecord["traps"]>=2){$routeRecord["avoid_until"]=$now+86400;}
        return $routeRecord;
    }
    /** Mercenary-spend learning: overspend without wins cuts future budget share. */
    public static function mercenaryBudgetShare(float $baseShare,int $spent,int $warsWonWithMercs,int $warsLostWithMercs) : float{
        if($spent<=0){return $baseShare;}
        $roi=$warsWonWithMercs-max(0,$warsLostWithMercs);
        return round(max(0.0,min(0.4,$baseShare+($roi*0.03)-($spent>200000?0.05:0))),3);
    }
}
