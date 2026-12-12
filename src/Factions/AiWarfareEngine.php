<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Warfare intelligence (Checkpoint 2.3): war roles, preparation,
 * failed-raid analysis, losing-war options, memory-driven retaliation
 * and member task-outcome reporting. Pure scoring over real state —
 * the director executes (vault debits, raid staging, bounty placement,
 * mercenary hire, peace reparations); nothing here invents resources.
 */
final class AiWarfareEngine{
    public const WAR_ROLES=["commander","frontline","archer","defender","scout","support","supplier","engineer"];

    /**
     * Assign every roster member a war role for real: leader commands,
     * roster role + skill + gear decide the rest, quotas scaled by
     * personality (aggressive = more frontline, cautious = defenders).
     * @return array<string,string> memberId => war role
     */
    public static function assignWarRoles(array $members,array $traits) : array{
        $agg=(float)($traits["aggression"]??0.5); $cau=(float)($traits["caution"]??0.5);
        $sorted=array_values($members);
        usort($sorted,static fn($a,$b)=>(((float)($b["skill"]??0.5)+(float)($b["gear_tier"]??0)*0.2)<=>((float)($a["skill"]??0.5)+(float)($a["gear_tier"]??0)*0.2)));
        $n=max(1,count($sorted));
        $quota=[
            "archer"=>max(1,(int)round($n*0.18)),
            "defender"=>max(1,(int)round($n*(0.12+$cau*0.18))),
            "scout"=>max(1,(int)round($n*0.10)),
            "support"=>max(1,(int)round($n*0.10)),
            "supplier"=>max(1,(int)round($n*0.08)),
            "engineer"=>max(1,(int)round($n*0.08)),
            "frontline"=>max(1,(int)round($n*(0.22+$agg*0.25))),
        ];
        $roles=[]; $used=[];
        // Roster specialists first (archer/scout/engineer/defender keep trade).
        $specialist=["archer"=>"archer","scout"=>"scout","engineer"=>"engineer","defender"=>"defender"];
        foreach($sorted as $m){
            $id=(string)($m["id"]??$m["name"]??""); if($id===""){continue;}
            if((string)($m["role"]??"")==="leader"){$roles[$id]="commander";$used["commander"]=($used["commander"]??0)+1;}
        }
        foreach($sorted as $m){
            $id=(string)($m["id"]??$m["name"]??""); if($id===""||isset($roles[$id])){continue;}
            $want=$specialist[(string)($m["role"]??"")]??null;
            if($want!==null && ($used[$want]??0)<$quota[$want]){$roles[$id]=$want;$used[$want]=($used[$want]??0)+1;}
        }
        foreach($sorted as $m){
            $id=(string)($m["id"]??$m["name"]??""); if($id===""||isset($roles[$id])){continue;}
            foreach(["support","supplier","frontline","defender","archer"] as $role){
                if(($used[$role]??0)<$quota[$role]){$roles[$id]=$role;$used[$role]=($used[$role]??0)+1;break;}
            }
            if(!isset($roles[$id])){$roles[$id]="frontline";}
        }
        if(!in_array("commander",$roles,true) && $sorted!==[]){
            $roles[(string)($sorted[0]["id"]??$sorted[0]["name"])]="commander";
        }
        return $roles;
    }

    /**
     * War preparation plan from real state. Readiness 0..100; missing
     * items become ordered prep actions the director works through
     * (recruit/G-Sets/enchants/potions/defences/mercs/scouts/alliances/
     * weakness/fallback). Attack only when readiness clears the
     * personality bar — cautious factions demand more.
     */
    public static function warPrepPlan(array $ctx,array $traits) : array{
        $members=(int)($ctx["members"]??0); $tier=(float)($ctx["avg_gear_tier"]??0);
        $vault=(int)($ctx["vault"]??0); $stock=(int)($ctx["stockpile_total"]??0);
        $wallDamage=(int)($ctx["wall_damage"]??0); $scouted=(bool)($ctx["scouted"]??false);
        $weakness=(string)($ctx["known_weakness"]??""); $allies=(int)($ctx["allies"]??0);
        $ratio=(float)($ctx["strength_ratio"]??1.0); $potions=(int)($ctx["potions"]??0);
        $checks=[
            "recruit"=>[$members>=10,"members ".$members."/10"],
            "gsets"=>[$tier>=2.0,"gear tier ".round($tier,1)."/2"],
            "enchants"=>[$tier>=2.5,"enchanted tier ".round($tier,1)."/2.5"],
            "potions"=>[$potions>=max(4,$members),"potions ".$potions],
            "defences"=>[$wallDamage<=20,"wall damage ".$wallDamage],
            "mercenaries"=>[$vault>=20000,"vault ".$vault." for merc wages"],
            "scouts"=>[$scouted,"target scouted: ".($scouted?"yes":"no")],
            "alliances"=>[$allies>=1,"allies ".$allies],
            "weakness"=>[$weakness!=="","weakness ".($weakness?:'unknown')],
            "fallback"=>[$stock>=100,"fallback stockpile ".$stock],
        ];
        $done=0;$actions=[];
        foreach($checks as $name=>[$ok,$why]){ if($ok){$done++;}else{$actions[]=["action"=>$name,"why"=>$why];} }
        $readiness=(int)round($done/count($checks)*100);
        $bar=(int)round(45+((float)($traits["caution"]??0.5))*40-((float)($traits["aggression"]??0.5))*15);
        $ready=$readiness>=$bar && $ratio>=0.8;
        return ["readiness"=>$readiness,"bar"=>$bar,"ready"=>$ready,"actions"=>$actions,
            "explanation"=>"Readiness ".$readiness."% vs bar ".$bar."% (strength ratio ".round($ratio,2)."); missing: ".
                ($actions===[]?"nothing":implode(", ",array_column($actions,"action")))."."];
    }

    /** Failed-raid analysis: causes from the real record -> adjustments. */
    public static function failedRaidAnalysis(array $record,array $traits) : array{
        $causes=[];$adjust=[];
        if((float)($record["strength_ratio"]??1)<0.9){$causes[]="outmatched";$adjust[]="recruit_and_regear";}
        if(!($record["scouted"]??false)){$causes[]="unscouted_defences";$adjust[]="scout_first";}
        if((int)($record["potions"]??0)<4){$causes[]="ran_out_of_potions";$adjust[]="stock_potions";}
        if((int)($record["allies_present"]??0)===0 && (float)($record["strength_ratio"]??1)<1.2){$causes[]="fought_alone";$adjust[]="seek_ally";}
        if((int)($record["cannon_shots"]??0)===0){$causes[]="no_cannon_breach";$adjust[]="bring_cannon_crew";}
        if((float)($record["avg_gear_tier"]??0)<2.0){$causes[]="undergeared";$adjust[]="forge_gsets";}
        if($causes===[]){$causes[]="enemy_outplayed_us";$adjust[]="change_tactics";}
        $retry=((float)($traits["revenge_tendency"]??0.5))>0.6 && (int)($record["losses"]??0)<3;
        return ["causes"=>$causes,"adjustments"=>array_values(array_unique($adjust)),"retry"=>$retry,
            "explanation"=>"Raid failed: ".implode(", ",$causes).". Next: ".implode(", ",array_unique($adjust))."."];
    }

    /**
     * Contextual battle analysis from REAL telemetry (Stage A).
     * Causes are evidence-based: a cannon failure concludes cannon
     * crew/engineering, not "recruit more"; a gear gap concludes
     * forging; healing exhaustion concludes supplies. Unknown fields
     * (null) produce no cause — never fabricated statistics.
     * Telemetry keys: participants, deaths, kills, avg_gear_tier,
     * enemy_avg_gear_tier, damage_dealt, damage_taken, heals_used,
     * supplies_left, allies_present, cannon_shots, cannon_breaches,
     * wall_repairs, retreats, objective_complete, strength_ratio,
     * scouted, resource_cost, reparations.
     */
    public static function analyzeBattleTelemetry(array $t,bool $won,array $traits) : array{
        $causes=[];$adjust=[];$worked=[];
        $ratio=$t["strength_ratio"]??null;
        $gear=$t["avg_gear_tier"]??null; $enemyGear=$t["enemy_avg_gear_tier"]??null;
        if($gear!==null&&$enemyGear!==null&&(float)$enemyGear-(float)$gear>=1.0){
            $causes[]="gear_gap";$adjust[]="forge_gsets";
        }
        if(($t["cannon_shots"]??null)!==null&&(int)$t["cannon_shots"]>0&&($t["cannon_breaches"]??null)!==null&&(int)$t["cannon_breaches"]===0){
            $causes[]="cannon_ineffective";$adjust[]="improve_cannon_crew";
        }
        if(($t["cannon_shots"]??null)!==null&&(int)$t["cannon_shots"]===0&&($t["objective_complete"]??null)===false){
            $causes[]="no_cannon_breach";$adjust[]="bring_cannon_crew";
        }
        if(($t["supplies_left"]??null)!==null&&(int)$t["supplies_left"]===0&&(int)($t["heals_used"]??0)>0){
            $causes[]="supplies_exhausted";$adjust[]="stock_potions";
        }
        if($ratio!==null&&(float)$ratio<0.75){$causes[]="outmatched";$adjust[]="seek_ally";}
        if(($t["allies_present"]??null)!==null&&(int)$t["allies_present"]===0&&$ratio!==null&&(float)$ratio<1.0){
            $causes[]="fought_alone";$adjust[]="seek_ally";
        }
        if(($t["scouted"]??null)===false){$causes[]="unscouted_defences";$adjust[]="scout_first";}
        if(($t["deaths"]??null)!==null&&($t["participants"]??null)!==null&&(int)$t["participants"]>0
            &&(int)$t["deaths"]>=(int)ceil((int)$t["participants"]*0.7)&&($t["retreats"]??null)!==null&&(int)$t["retreats"]===0){
            $causes[]="no_retreat_discipline";$adjust[]="retreat_earlier";
        }
        if(($t["wall_repairs"]??null)!==null&&(int)$t["wall_repairs"]>0){$worked[]="engineer_repairs";}
        if(($t["cannon_breaches"]??null)!==null&&(int)$t["cannon_breaches"]>=9){$worked[]="cannon_breach";}
        if(($t["objective_complete"]??null)===true){$worked[]="objective_taken";}
        if($won&&$causes===[]){$worked[]="current_approach";}
        if(!$won&&$causes===[]){$causes[]="enemy_outplayed_us";$adjust[]="change_tactics";}
        $retry=((float)($traits["revenge_tendency"]??0.5))>0.6;
        return ["won"=>$won,"causes"=>$causes,"adjustments"=>array_values(array_unique($adjust)),
            "worked"=>$worked,"retry"=>$retry,
            "explanation"=>($won?"Won":"Lost")." — causes: ".($causes===[]?"none identified":implode(", ",$causes)).
                "; worked: ".($worked===[]?"nothing recorded":implode(", ",$worked)).
                "; next: ".($adjust===[]?"keep approach":implode(", ",array_unique($adjust)))."."];
    }

    /**
     * Losing-war options scored from real circumstances (extends the
     * 2.2 pressure decision with territory/mercenary/desperate paths).
     */
    public static function losingWarDecision(array $ctx,array $traits) : array{
        $health=(float)($ctx["health_ratio"]??1); $vault=(int)($ctx["vault"]??0);
        $win=(float)($ctx["win_chance"]??0.5); $allies=(bool)($ctx["allies_willing"]??false);
        $agg=(float)($traits["aggression"]??0.5); $cau=(float)($traits["caution"]??0.5);
        $dip=(float)($traits["diplomacy"]??0.5); $risk=(float)($traits["risk_tolerance"]??0.5);
        $opts=[
            "request_peace"=>(1-$win)*70+$dip*40,
            "offer_territory"=>(1-$win)*55+$cau*35,
            "hire_mercenaries"=>($vault>=30000?55:5)+$agg*25,
            "request_assistance"=>($allies?60:5)+$dip*20,
            "desperate_attack"=>$agg*60+$risk*45-(1-$health)*30,
            "withdraw"=>$cau*60+(1-$health)*50,
            "fight_on"=>$win*90+$agg*30,
        ];
        arsort($opts); $action=(string)array_key_first($opts);
        return ["action"=>$action,"scores"=>array_map(static fn($v)=>round($v,1),$opts),
            "explanation"=>"Losing war (win chance ".round($win,2).", health ".round($health,2).", vault ".$vault."): ".$action."."];
    }

    /**
     * Memory-driven retaliation: drive 0..100 (SocialGraphService) +
     * vault + traits -> none / bounty / hire_mercenaries / raid, with a
     * real budget capped by reserves. Budget is spent by the caller.
     */
    public static function retaliationPlan(float $drive,int $vault,array $traits) : array{
        $reserve=(int)round($vault*(0.25+((float)($traits["economic_discipline"]??0.5))*0.35));
        $spendable=max(0,$vault-$reserve);
        if($drive<25){return ["action"=>"none","budget"=>0,"explanation"=>"Drive ".round($drive)." too low to act."];}
        if($drive>=70 && $spendable>=15000){
            return ["action"=>"hire_mercenaries","budget"=>min($spendable,(int)round($drive*400)),
                "explanation"=>"Drive ".round($drive).": hire mercenaries, budget capped above reserves."];
        }
        if($drive>=50){
            return ["action"=>"raid","budget"=>0,"explanation"=>"Drive ".round($drive).": stage a retaliation raid."];
        }
        if($spendable>=2000){
            return ["action"=>"bounty","budget"=>min($spendable,(int)round($drive*150)),
                "explanation"=>"Drive ".round($drive).": place a funded bounty."];
        }
        return ["action"=>"none","budget"=>0,"explanation"=>"Drive ".round($drive)." but vault cannot fund retaliation above reserves."];
    }

    /**
     * Member task-outcome reporting: goal tasks (role+task) get a named
     * member, a progress % from real goal state and an outcome line.
     * Reports feed the director history — members report, faction learns.
     */
    public static function taskReports(array $tasks,array $members,float $goalProgressRatio,string $goal) : array{
        $byRole=[];
        foreach($members as $m){$byRole[(string)($m["role"]??"attacker")][]=(string)($m["name"]??$m["id"]??"member");}
        $reports=[];$i=0;
        foreach($tasks as $task){
            $role=(string)($task["role"]??"attacker");
            $pool=$byRole[$role]??($byRole["attacker"]??["member"]);
            $name=$pool[$i%count($pool)]; $i++;
            $pct=(int)round(max(0.0,min(1.0,$goalProgressRatio))*100);
            $reports[]=["member"=>$name,"role"=>$role,"task"=>(string)($task["task"]??""),"goal"=>$goal,
                "progress"=>$pct,"outcome"=>$pct>=100?"complete":($pct>=50?"on track":"started"),
                "line"=>$name." (".$role."): ".(string)($task["task"]??"")." ".$pct."% for ".$goal];
        }
        return $reports;
    }
}
