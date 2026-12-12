<?php
declare(strict_types=1);
namespace Network\Core\Factions;
/**
 * Engineering intelligence (Checkpoint 2.3): inspect a base, name its
 * vulnerabilities (damaged walls, thin rings, exposed entry, no choke
 * point, missing reverse layer/sand wall, no escape route), and pick
 * the next project by personality + wealth + real stockpile. Projects
 * execute through AiPhysicalService upgrades/repair with real material
 * consumption — this engine only decides, never mints blocks.
 */
final class AiEngineeringEngine{
    public const PROJECTS=[
        "repair_walls"=>["cost"=>["stone"=>10,"iron"=>5],"upgrade"=>null],
        "reinforced_walls"=>["cost"=>["stone"=>60,"iron"=>10],"upgrade"=>"reinforced_walls"],
        "reverse_layer"=>["cost"=>["stone"=>80,"iron"=>15],"upgrade"=>"reinforced_walls"],
        "sand_wall"=>["cost"=>["stone"=>40,"wood"=>20],"upgrade"=>null],
        "sentry_garrison"=>["cost"=>["iron"=>40,"gold"=>10],"upgrade"=>"sentry_garrison"],
        "workshop"=>["cost"=>["wood"=>50,"stone"=>50,"iron"=>20],"upgrade"=>"workshop"],
        "escape_route"=>["cost"=>["wood"=>30,"stone"=>30],"upgrade"=>null],
        "choke_point"=>["cost"=>["stone"=>50,"iron"=>10],"upgrade"=>null],
    ];

    /** Inspect base state -> vulnerabilities with severity 0..100. */
    public static function inspectBase(array $ctx) : array{
        $vuln=[];
        $damage=(int)($ctx["wall_damage"]??0);
        if($damage>20){$vuln[]=["kind"=>"damaged_walls","severity"=>min(100,$damage),"detail"=>"wall damage ".$damage];}
        $rings=(int)($ctx["wall_rings"]??6);
        if($rings<8){$vuln[]=["kind"=>"thin_walls","severity"=>(8-$rings)*18,"detail"=>$rings." wall rings"];}
        if(empty($ctx["reverse_layer"])){$vuln[]=["kind"=>"no_reverse_layer","severity"=>45,"detail"=>"no reverse layer/sand wall"];}
        if(empty($ctx["choke_point"])){$vuln[]=["kind"=>"open_entry","severity"=>40,"detail"=>"entry has no choke point"];}
        if(empty($ctx["escape_route"])){$vuln[]=["kind"=>"no_escape_route","severity"=>30,"detail"=>"no escape route"];}
        if((int)($ctx["sentries"]??0)<3){$vuln[]=["kind"=>"undermanned_defence","severity"=>35,"detail"=>"sentries ".(int)($ctx["sentries"]??0)];}
        usort($vuln,static fn($a,$b)=>$b["severity"]<=>$a["severity"]);
        return $vuln;
    }

    /**
     * Next engineering project: worst vulnerability first, personality
     * shapes design (defensive= layers, wealthy=elaborate, aggressive=
     * workshop/sentries for offence), deferred when stockpile cannot pay.
     */
    public static function nextProject(array $ctx,array $traits,array $stockpile) : array{
        $vuln=self::inspectBase($ctx);
        $map=["damaged_walls"=>"repair_walls","thin_walls"=>"reinforced_walls","no_reverse_layer"=>"reverse_layer",
            "open_entry"=>"choke_point","no_escape_route"=>"escape_route","undermanned_defence"=>"sentry_garrison"];
        $cau=(float)($traits["caution"]??0.5); $agg=(float)($traits["aggression"]??0.5);
        $wealth=(int)($ctx["vault"]??0);
        $candidates=[];
        foreach($vuln as $v){$candidates[]=$map[$v["kind"]];}
        if($cau>0.6){$candidates[]="sand_wall";}
        if($agg>0.6){$candidates[]="workshop";}
        if($wealth>=100000){$candidates[]="reverse_layer";}
        $candidates=array_values(array_unique($candidates));
        foreach($candidates as $project){
            $cost=self::PROJECTS[$project]["cost"]; $affordable=true;
            foreach($cost as $res=>$amt){if((int)($stockpile[$res]??0)<$amt){$affordable=false;break;}}
            if($affordable){
                return ["project"=>$project,"cost"=>$cost,"upgrade"=>self::PROJECTS[$project]["upgrade"],
                    "vulnerabilities"=>$vuln,
                    "explanation"=>"Engineers chose ".$project." (worst vulnerability: ".($vuln[0]["kind"]??"none").", caution ".round($cau,2).", vault ".$wealth.")."];
            }
        }
        return ["project"=>"defer","cost"=>[],"upgrade"=>null,"vulnerabilities"=>$vuln,
            "explanation"=>"Engineering deferred: stockpile cannot fund ".($candidates[0]??"any project")."; gather first."];
    }
}
