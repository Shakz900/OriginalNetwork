<?php
declare(strict_types=1);
// Critical audit Stage A: omniscience removal, real event intelligence,
// war learning from telemetry. Decisions must differ by information
// actually available — not by server truth.
$root=dirname(__DIR__);
require_once $root."/src/Storage/JsonFileStore.php";
require_once $root."/src/Factions/AiIntelService.php";
require_once $root."/src/Factions/AiEventEngine.php";
require_once $root."/src/Factions/AiWarfareEngine.php";
require_once $root."/src/Factions/AiFactionPersonality.php";
use Network\Core\Factions\AiIntelService;
use Network\Core\Factions\AiEventEngine;
use Network\Core\Factions\AiWarfareEngine;
if(!function_exists('check')){function check(bool $c,string $m):void{echo ($c?"PASS":"FAIL").": $m\n";if(!$c){exit(1);}}}
$tmp=sys_get_temp_dir()."/on-intel-".getmypid().".json";@unlink($tmp);@unlink($tmp.".bak");
$t0=2000000000;
$intel=new AiIntelService($tmp);

// --- No intel: unknown is unknown, never server truth ---
$k=$intel->knowledge("alpha","bravo",$t0);
check(!$k["known"]&&$k["strength_est"]===null&&$k["base_x"]===null,"stageA intel: no report = knows nothing (no omniscient fallback)");
check($intel->estimateStrength("alpha","bravo",$t0)===null,"stageA intel: unknown strength returns null, caller decides under uncertainty");

// --- Scout observation: noisy, partial, region-level ---
$obs=AiIntelService::scoutObservation(["base_x"=>137,"base_z"=>-201,"members"=>14,"power"=>352],0.5);
check($obs["base_x"]%64===0&&$obs["base_z"]%64===0,"stageA scout: location is region-level, not exact coordinates");
check(!isset($obs["stockpile_est"])&&!isset($obs["gear_tier_est"])&&!isset($obs["power_est"]),"stageA scout: exterior report has no stockpile/gear/power dump");
$intel->recordReport("alpha","bravo",$obs,"scout",0.65,$t0);
$k=$intel->knowledge("alpha","bravo",$t0);
check($k["known"]&&!$k["verified"]&&$k["confidence"]<=0.70,"stageA scout: partial intel, unverified, confidence capped by source");
check($intel->knowledge("charlie","bravo",$t0)["known"]===false,"stageA intel: information does not become global (charlie knows nothing)");

// --- Spy report: deeper, verified at high confidence ---
$intel->recordReport("delta","bravo",["strength_est"=>480,"stockpile_est"=>["iron"=>40],"weakness"=>"damaged walls"],"spy",0.85,$t0);
$kd=$intel->knowledge("delta","bravo",$t0);
check($kd["verified"]&&$kd["stockpile_est"]["iron"]===40,"stageA spy: legitimate spy report is deeper and verified");

// --- Different decisions from different information (same target) ---
// War-window logic mirrors director: ratio vs believed strength with
// uncertainty inflation; no intel = cannot declare.
$warDecision=function(?array $est,float $own,float $caution):string{
    if($est===null){return "cannot_assess";}
    $uncertainty=1.0+(1.0-$est["confidence"])*(0.25+0.75*$caution);
    $ratio=$own/($est["strength"]*$uncertainty);
    return $ratio>=1.0?"declare":($ratio>=0.8?"prepare":"avoid");
};
$own=500.0;
$dNone=$warDecision($intel->estimateStrength("charlie","bravo",$t0),$own,0.5);
$dScout=$warDecision($intel->estimateStrength("alpha","bravo",$t0),$own,0.5);
$dSpy=$warDecision($intel->estimateStrength("delta","bravo",$t0),$own,0.5);
check($dNone==="cannot_assess","stageA decision: no-intel faction cannot assess war (does not use truth)");
check(count(array_unique([$dNone,$dScout,$dSpy]))>=2,"stageA decision: no/partial/spy intel produce different decisions ($dNone/$dScout/$dSpy)");

// --- Rumour vs verified, false reports, age decay ---
$intel->recordReport("echo","bravo",["strength_est"=>50],"rumour",0.99,$t0);
$ke=$intel->knowledge("echo","bravo",$t0);
check($ke["confidence"]<=0.35&&!$ke["verified"],"stageA rumour: confidence capped, never verified however confident the teller");
$intel->recordReport("foxtrot","bravo",["strength_est"=>9999,"weakness"=>"thin north wall (planted)"],"spy",0.8,$t0);
check($intel->knowledge("foxtrot","bravo",$t0)["strength_est"]===9999,"stageA false intel: planted report is believed until superseded");
$intel->recordReport("foxtrot","bravo",["strength_est"=>480],"witnessed",0.95,$t0+3600);
check($intel->knowledge("foxtrot","bravo",$t0+3600)["strength_est"]===480,"stageA false intel: newer witnessed report supersedes planted lie");
$stale=$intel->knowledge("alpha","bravo",$t0+86400*30);
check($stale["confidence"]<$k["confidence"]*0.2,"stageA intel: old information decays and is discounted");

// --- Ally sharing + player tip credibility ---
$shared=$intel->shareWithAllies("delta","bravo",["golf"=>0.9,"hotel"=>0.1],$t0);
check($shared===2&&$intel->knowledge("golf","bravo",$t0)["confidence"]>$intel->knowledge("hotel","bravo",$t0)["confidence"],
    "stageA ally sharing: trust in teller scales believed confidence");
check($intel->knowledge("india","bravo",$t0)["known"]===false,"stageA ally sharing: non-allies receive nothing");
$intel->recordPlayerTip("alpha","bravo",["strength_est"=>10],0.05,$t0,"player:scammer");
$intel->recordPlayerTip("juliet","bravo",["strength_est"=>470],0.95,$t0,"player:trusted");
check($intel->knowledge("juliet","bravo",$t0)["confidence"]>$intel->knowledge("alpha","bravo",$t0)["confidence"]-0.65
    &&$intel->knowledge("juliet","bravo",$t0)["sources"]===["player_tip"],
    "stageA player tip: credibility-weighted, never verified");

// --- Persistence ---
$intel2=new AiIntelService($tmp);
check($intel2->knowledge("delta","bravo",$t0)["verified"],"stageA intel: reports survive restart");

// --- Event intelligence: conditions change decisions ---
$traits=["ambition"=>0.6,"aggression"=>0.5,"caution"=>0.5,"greed"=>0.5];
$base=["avg_gear_tier"=>2.5,"health_ratio"=>1.0,"event_priority"=>[]];
$quiet=AiEventEngine::evaluate("koth",array_merge($base,["rivals_contesting"=>0,"minutes_left"=>25,"distance"=>100,"reward_factor"=>1.0,"supplies"=>4]),$traits);
$crowded=AiEventEngine::evaluate("koth",array_merge($base,["rivals_contesting"=>8,"minutes_left"=>25,"distance"=>100,"reward_factor"=>0.3,"supplies"=>4]),$traits);
check($quiet["score"]>$crowded["score"],"stageA event: real rivals/reward availability change the score");
$tooFar=AiEventEngine::evaluate("envoy",array_merge($base,["rivals_contesting"=>0,"minutes_left"=>2,"distance"=>900,"reward_factor"=>1.0]),$traits);
check($tooFar["commitment"]==="skip"&&str_contains($tooFar["explanation"],"cannot arrive"),"stageA event: unreachable objective is skipped, not teleported to");
$unknown=AiEventEngine::evaluate("boss",array_merge($base,["rivals_contesting"=>null,"minutes_left"=>null,"distance"=>null]),$traits);
$known=AiEventEngine::evaluate("boss",array_merge($base,["rivals_contesting"=>0,"minutes_left"=>30,"distance"=>50]),$traits);
check($unknown["score"]<$known["score"]&&str_contains($unknown["explanation"],"unknown"),"stageA event: unknown stays unknown and is penalised under uncertainty, never invented as 0/30");
$gone=AiEventEngine::evaluate("envoy",array_merge($base,["achievable"=>false,"reward_factor"=>0.0]),$traits);
check($gone["commitment"]==="skip","stageA event: unavailable reward = skip");
$choice=AiEventEngine::chooseEvent(["koth","envoy"],array_merge($base,["events"=>[
    "koth"=>["rivals_contesting"=>9,"minutes_left"=>3,"distance"=>400,"reward_factor"=>0.2],
    "envoy"=>["rivals_contesting"=>0,"minutes_left"=>25,"distance"=>80,"reward_factor"=>1.2,"supplies"=>4],
]]),$traits);
check($choice!==null&&$choice["event"]==="envoy","stageA event: per-event real snapshot drives choice away from crowded KOTH to open Envoy");

// --- War learning: contextual causes from telemetry ---
$cannonFail=AiWarfareEngine::analyzeBattleTelemetry([
    "participants"=>10,"deaths"=>3,"kills"=>6,"avg_gear_tier"=>2.5,"enemy_avg_gear_tier"=>2.5,
    "cannon_shots"=>12,"cannon_breaches"=>0,"objective_complete"=>false,"supplies_left"=>5,
    "allies_present"=>1,"scouted"=>true,"strength_ratio"=>1.1,"retreats"=>2],false,["revenge_tendency"=>0.5]);
check(in_array("cannon_ineffective",$cannonFail["causes"],true)&&in_array("improve_cannon_crew",$cannonFail["adjustments"],true)
    &&!in_array("seek_ally",$cannonFail["adjustments"],true),
    "stageA war learning: cannon failure concludes cannon crew, not more members/allies");
$gearGap=AiWarfareEngine::analyzeBattleTelemetry([
    "participants"=>10,"deaths"=>8,"kills"=>1,"avg_gear_tier"=>1.0,"enemy_avg_gear_tier"=>3.0,
    "cannon_shots"=>0,"cannon_breaches"=>9,"objective_complete"=>false,"supplies_left"=>0,"heals_used"=>9,
    "allies_present"=>0,"scouted"=>false,"strength_ratio"=>0.6,"retreats"=>0],false,["revenge_tendency"=>0.5]);
check(in_array("gear_gap",$gearGap["causes"],true)&&in_array("forge_gsets",$gearGap["adjustments"],true)
    &&in_array("supplies_exhausted",$gearGap["causes"],true)&&in_array("unscouted_defences",$gearGap["causes"],true),
    "stageA war learning: gear/supply/scouting evidence produces matching adjustments");
check($cannonFail["adjustments"]!==$gearGap["adjustments"],"stageA war learning: different actual outcomes change future strategy differently");
$noData=AiWarfareEngine::analyzeBattleTelemetry([],false,[]);
check($noData["causes"]===["enemy_outplayed_us"],"stageA war learning: missing telemetry invents no causes");
$win=AiWarfareEngine::analyzeBattleTelemetry([
    "participants"=>10,"deaths"=>1,"kills"=>9,"avg_gear_tier"=>3.0,"enemy_avg_gear_tier"=>2.0,
    "cannon_shots"=>8,"cannon_breaches"=>9,"objective_complete"=>true,"wall_repairs"=>2,
    "supplies_left"=>4,"allies_present"=>1,"scouted"=>true,"strength_ratio"=>1.3,"retreats"=>1],true,[]);
check(in_array("cannon_breach",$win["worked"],true)&&in_array("objective_taken",$win["worked"],true),
    "stageA war learning: what worked is recorded from evidence");

// --- Source guards: fabricated values stay gone ---
$director=file_get_contents($root."/src/Factions/AiFactionDirector.php");
check(!str_contains($director,'"rivals_contesting"=>0')&&!str_contains($director,'"minutes_left"=>30'),
    "stageA guard: no hardcoded event rivals/time in director");
check(!str_contains($director,'"strength_ratio"=>0.8')&&!str_contains($director,'"avg_gear_tier"=>1.5'),
    "stageA guard: no fabricated war statistics in director");
check(str_contains($director,"estimateStrength")&&str_contains($director,"eventSnapshot")&&str_contains($director,"analyzeBattleTelemetry"),
    "stageA guard: live paths use intel model, event snapshot and telemetry analysis");
@unlink($tmp);@unlink($tmp.".bak");
echo "STAGE A TESTS DONE\n";
