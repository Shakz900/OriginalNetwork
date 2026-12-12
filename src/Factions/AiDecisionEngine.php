<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Utility decision engine (Checkpoint 2.2). Strategic goal choice is
 * scored, not a chain of ifs: every candidate goal gets utility from
 * benefit/cost/success/risk/time/resources/opportunity/urgency/
 * personality/objectives/commitments, with hysteresis so factions
 * commit instead of flip-flopping — but emergency (health<0.45 or
 * at-war defence) always overrides commitment. Explanations are built
 * from the actual scored factors, never invented afterwards.
 * Operational layer: goal -> member tasks (role assignments) that the
 * director/physical layer execute and report outcomes back into.
 */
final class AiDecisionEngine{
    /** @return array{goal:string,scores:array<string,float>,explanation:string,tasks:array<int,array{role:string,task:string}>} */
    public static function decideGoal(array $context,array $traits,string $currentGoal,int $goalAgeSeconds) : array{
        $tier=(float)($context["avg_gear_tier"]??0); $health=(float)($context["health_ratio"]??1);
        $grudge=(int)($context["top_grudge"]??0); $event=(string)($context["event"]??"");
        $atWar=(bool)($context["at_war"]??false); $vault=(int)($context["vault"]??0);
        $stock=(int)($context["stockpile_total"]??0); $members=max(1,(int)($context["members"]??1));
        $agg=$traits["aggression"]??0.5; $cau=$traits["caution"]??0.5; $greed=$traits["greed"]??0.5;
        $amb=$traits["ambition"]??0.5; $risk=$traits["risk_tolerance"]??0.5; $rev=$traits["revenge_tendency"]??0.5;
        $factors=[];
        $score=function(string $goal,float $base,array $why)use(&$factors):float{
            $factors[$goal]=$why; return $base;
        };
        $scores=[
            "recover"=>$score("recover",(1.0-$health)*140*(0.7+$cau*0.6),["health ".round($health,2),"caution ".round($cau,2)]),
            "defend"=>$score("defend",($atWar?110:8)*(0.7+$cau*0.5),[$atWar?"at war":"no war","caution ".round($cau,2)]),
            "raid"=>$score("raid",($grudge*0.9)*($tier>=2?1:0.25)*(0.5+$agg*0.7+$rev*0.4)*(0.6+$risk*0.6),["grudge ".$grudge,"gear tier ".round($tier,1),"aggression ".round($agg,2)]),
            "contest"=>$score("contest",($event!==""?55:0)*($tier>=1?1:0.2)*(0.6+$amb*0.7),["event ".($event?:'none'),"ambition ".round($amb,2)]),
            "gear_up"=>$score("gear_up",max(0,(2.5-$tier))*38+($vault>=500?22:($vault>=150?10:0)),["gear tier ".round($tier,1),"vault ".$vault]),
            "grind"=>$score("grind",34+$greed*22+($stock<100?14:0),["greed ".round($greed,2),"stockpile ".$stock]),
        ];
        // Hysteresis/commitment: current goal keeps a bonus that fades
        // after 10 minutes; emergency goals ignore it entirely.
        $emergency=$health<0.45||$atWar;
        if(!$emergency && isset($scores[$currentGoal]) && $goalAgeSeconds<600){
            $scores[$currentGoal]+=12.0*(1.0-$goalAgeSeconds/600);
            $factors[$currentGoal][]="commitment (".(int)$goalAgeSeconds."s in)";
        }
        arsort($scores);
        $goal=(string)array_key_first($scores);
        if($health<0.45){$goal="recover";}
        elseif($atWar && $goal!=="recover"){$goal="defend";}
        $runner=array_keys($scores)[1]??"grind";
        $explanation="Chose ".$goal." (".round($scores[$goal],1).") over ".$runner." (".round($scores[$runner]??0,1)."): ".implode(", ",$factors[$goal]??[]).".";
        return ["goal"=>$goal,"scores"=>array_map(static fn($v)=>round($v,1),$scores),"explanation"=>$explanation,"tasks"=>self::tasksFor($goal,$members,$event)];
    }
    /** Operational tasks: who does what to serve the strategic goal. */
    public static function tasksFor(string $goal,int $members,string $event="") : array{
        $plan=match($goal){
            "recover"=>[["defender","guard_base"],["support","heal_and_rest"],["miner","gather_supplies"]],
            "defend"=>[["defender","hold_walls"],["archer","watch_towers"],["engineer","repair_defences"],["scout","watch_approaches"]],
            "raid"=>[["scout","scout_target"],["attacker","frontline"],["archer","support_fire"],["engineer","cannon_crew"],["supplier","carry_potions"]],
            "contest"=>[["attacker","contest_".($event?:'event')], ["archer","support_fire"],["scout","watch_rivals"]],
            "gear_up"=>[["miner","gather_materials"],["crafter","forge_gear"],["enchanter","enchant_gear"],["trader","buy_books_scrolls"]],
            default=>[["miner","gather_materials"],["trader","sell_surplus"],["scout","patrol_territory"]],
        };
        return array_map(static fn($t)=>["role"=>$t[0],"task"=>$t[1]],array_slice($plan,0,max(1,min(count($plan),$members))));
    }
    /**
     * Scenario H resource-crisis choice: one stockpile, three wants.
     * Personality decides priority; returns ordered allocation + why.
     */
    public static function allocateCrisis(array $traits,int $stockpile,array $costs) : array{
        $want=[
            "base"=>($traits["caution"]??0.5)*100,
            "war_gear"=>($traits["aggression"]??0.5)*100,
            "reserves"=>($traits["economic_discipline"]??0.5)*100,
        ];
        arsort($want); $remaining=$stockpile; $alloc=[];
        foreach($want as $k=>$w){$need=(int)($costs[$k]??0);$give=min($need,$remaining);$alloc[$k]=$give;$remaining-=$give;}
        $top=(string)array_key_first($want);
        return ["allocation"=>$alloc,"priority"=>$top,"explanation"=>"Prioritised ".$top." (trait score ".round($want[$top],1).") with stockpile ".$stockpile."."];
    }
    /** Scenario D: losing faction options scored from real circumstances. */
    public static function pressureDecision(array $traits,float $healthRatio,int $vault,int $reserveNeeded,bool $alliesWilling,float $winChance) : array{
        $opts=[
            "request_peace"=>(1-$winChance)*70+($traits["diplomacy"]??0.5)*40,
            "hire_mercenaries"=>($vault>$reserveNeeded*2?45:5)+($traits["aggression"]??0.5)*25,
            "request_assistance"=>$alliesWilling?55:8,
            "desperate_attack"=>($traits["aggression"]??0.5)*60*$winChance+($traits["risk_tolerance"]??0.5)*20+($traits["aggression"]??0.5)*(1-$winChance)*55,
            "withdraw"=>(1-$healthRatio)*60+($traits["caution"]??0.5)*35,
            "offer_territory"=>(1-$winChance)*40+($traits["patience"]??0.5)*20,
        ];
        arsort($opts); $choice=(string)array_key_first($opts);
        return ["choice"=>$choice,"scores"=>array_map(static fn($v)=>round($v,1),$opts),
            "explanation"=>"Chose ".$choice.": health ".round($healthRatio,2).", vault ".$vault.", win chance ".round($winChance,2).", allies ".($alliesWilling?"willing":"reluctant")."."];
    }
}
