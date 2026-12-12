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

    public static function evaluate(string $event,array $ctx,array $traits) : array{
        $def=self::EVENTS[$event]??null;
        if($def===null){return ["event"=>$event,"commitment"=>"skip","score"=>0.0,"explanation"=>"Unknown event."];}
        $tier=(float)($ctx["avg_gear_tier"]??0); $health=(float)($ctx["health_ratio"]??1);
        $rivals=(int)($ctx["rivals_contesting"]??0); $minutesLeft=(int)($ctx["minutes_left"]??30);
        $amb=(float)($traits["ambition"]??0.5); $agg=(float)($traits["aggression"]??0.5);
        $cau=(float)($traits["caution"]??0.5); $greed=(float)($traits["greed"]??0.5);
        $gearFactor=$tier>=$def["gear"]?1.0:max(0.15,$tier/max(0.5,$def["gear"]));
        $priorityBonus=0.0;
        $priority=(array)($ctx["event_priority"]??[]);
        $pos=array_search($event,$priority,true);
        if($pos!==false){$priorityBonus=max(0,20-$pos*5);}
        $score=$def["reward"]*(0.6+$amb*0.5+$greed*0.3)*$gearFactor*$health+$priorityBonus
            -$def["risk"]*(0.5+$cau*0.7-$agg*0.3)
            -$rivals*7
            -($minutesLeft<5?25:0);
        $commitment=$score>=45?"commit_strongest":($score>=15?"scout_team":"skip");
        return ["event"=>$event,"commitment"=>$commitment,"score"=>round($score,1),
            "explanation"=>ucfirst($event).": reward ".$def["reward"].", risk ".$def["risk"].
                ", gear ".round($tier,1)."/".$def["gear"].", rivals ".$rivals.
                ", ".$minutesLeft."m left -> ".$commitment." (".round($score,1).")."];
    }

    /** Best live event for this faction, or null when all are skips. */
    public static function chooseEvent(array $liveEvents,array $ctx,array $traits) : ?array{
        $best=null;
        foreach($liveEvents as $event){
            $eval=self::evaluate((string)$event,$ctx,$traits);
            if($eval["commitment"]==="skip"){continue;}
            if($best===null||$eval["score"]>$best["score"]){$best=$eval;}
        }
        return $best;
    }
}
