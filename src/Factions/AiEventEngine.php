<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Event participation intelligence (Checkpoint 2.3): SOTW, Envoys,
 * KOTH, Outposts, bosses, LMS, EOTW evaluated on reward / risk /
 * competition / timing / gear. Commitment is skip, scout team, or
 * strongest fighters — never a disconnected random teleport: the
 * director orders contest, agents prepare/travel/participate/collect
 * through FactionCampaignService, then return to their goal.
 */
final class AiEventEngine{
    /** event => [reward, risk, gear_needed] plugin defaults from loot value. */
    public const EVENTS=[
        "sotw"=>["reward"=>90,"risk"=>40,"gear"=>0.0],
        "envoy"=>["reward"=>65,"risk"=>35,"gear"=>1.0],
        "koth"=>["reward"=>80,"risk"=>70,"gear"=>2.0],
        "outpost"=>["reward"=>55,"risk"=>45,"gear"=>1.5],
        "boss"=>["reward"=>95,"risk"=>85,"gear"=>2.5],
        "lms"=>["reward"=>60,"risk"=>60,"gear"=>1.5],
        "eotw"=>["reward"=>100,"risk"=>90,"gear"=>2.5],
    ];

    /**
     * Evaluate one event from REAL context (Stage A). rivals_contesting
     * and minutes_left may be null = unknown: the faction decides
     * under uncertainty (caution-scaled penalty), never on invented
     * numbers. Travel achievability: scout speed ~200 blocks/min
     * conservative; if it cannot arrive before expiry, skip.
     */
    public static function evaluate(string $event,array $ctx,array $traits) : array{
        $def=self::EVENTS[$event]??null;
        if($def===null){return ["event"=>$event,"commitment"=>"skip","score"=>0.0,"explanation"=>"Unknown event."];}
        if(($ctx["achievable"]??true)===false){
            return ["event"=>$event,"commitment"=>"skip","score"=>0.0,
                "explanation"=>ucfirst($event).": objective no longer available -> skip."];
        }
        $tier=(float)($ctx["avg_gear_tier"]??0); $health=(float)($ctx["health_ratio"]??1);
        $rivals=$ctx["rivals_contesting"]??null;
        $minutesLeft=$ctx["minutes_left"]??null;
        $distance=$ctx["distance"]??null;
        $rewardFactor=(float)($ctx["reward_factor"]??1.0);
        $supplies=$ctx["supplies"]??null;
        $amb=(float)($traits["ambition"]??0.5); $agg=(float)($traits["aggression"]??0.5);
        $cau=(float)($traits["caution"]??0.5); $greed=(float)($traits["greed"]??0.5);
        // Achievability: cannot arrive in time -> not worth it.
        if($minutesLeft!==null && $distance!==null){
            $travelMinutes=(float)$distance/200.0;
            if($travelMinutes>=(float)$minutesLeft){
                return ["event"=>$event,"commitment"=>"skip","score"=>0.0,
                    "explanation"=>ucfirst($event).": ".round((float)$distance)." blocks away, ~".round($travelMinutes,1).
                        "m travel vs ".$minutesLeft."m left -> cannot arrive, skip."];
            }
        }
        $gearFactor=$tier>=$def["gear"]?1.0:max(0.15,$tier/max(0.5,$def["gear"]));
        $priorityBonus=0.0;
        $priority=(array)($ctx["event_priority"]??[]);
        $pos=array_search($event,$priority,true);
        if($pos!==false){$priorityBonus=max(0,20-$pos*5);}
        $uncertainty=0.0;
        if($rivals===null){$uncertainty+=8.0*(0.5+$cau);}       // unknown competition
        if($minutesLeft===null){$uncertainty+=4.0*(0.5+$cau);}  // unknown deadline
        if($distance===null){$uncertainty+=4.0*(0.5+$cau);}     // unknown travel
        $score=$def["reward"]*$rewardFactor*(0.6+$amb*0.5+$greed*0.3)*$gearFactor*$health+$priorityBonus
            -$def["risk"]*(0.5+$cau*0.7-$agg*0.3)
            -($rivals!==null?(int)$rivals*7:0)
            -($minutesLeft!==null&&(int)$minutesLeft<5?25:0)
            -($distance!==null?min(20.0,(float)$distance/40.0):0)
            -($supplies!==null&&(int)$supplies<=0?12:0)
            -$uncertainty;
        $commitment=$score>=45?"commit_strongest":($score>=15?"scout_team":"skip");
        return ["event"=>$event,"commitment"=>$commitment,"score"=>round($score,1),
            "explanation"=>ucfirst($event).": reward ".round($def["reward"]*$rewardFactor).", risk ".$def["risk"].
                ", gear ".round($tier,1)."/".$def["gear"].
                ", rivals ".($rivals===null?"unknown":(string)(int)$rivals).
                ", ".($minutesLeft===null?"time unknown":$minutesLeft."m left").
                ($distance!==null?", ".round((float)$distance)." blocks":"").
                " -> ".$commitment." (".round($score,1).")."];
    }

    /**
     * Best live event, or null when all are skips. $ctx may carry a
     * per-event "events" map (real snapshot from the campaign);
     * shared fields (gear/health/priority) apply to every event.
     */
    public static function chooseEvent(array $liveEvents,array $ctx,array $traits) : ?array{
        $best=null;
        foreach($liveEvents as $event){
            $event=(string)$event;
            $perEvent=is_array($ctx["events"][$event]??null)?$ctx["events"][$event]:[];
            $eval=self::evaluate($event,array_merge($ctx,$perEvent),$traits);
            if($eval["commitment"]==="skip"){continue;}
            if($best===null||$eval["score"]>$best["score"]){$best=$eval;}
        }
        return $best;
    }
}
