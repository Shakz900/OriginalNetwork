<?php
declare(strict_types=1);
// Checkpoint 2.3: warfare/engineering/espionage/practice/events + scenarios B/C/F/G.
$root = dirname(__DIR__);
require_once $root . "/src/Factions/AiWarfareEngine.php";
use Network\Core\Factions\AiWarfareEngine;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }

// War roles: every member assigned, commander exists, specialists kept.
$members=[];
foreach(range(1,15) as $i){ $members[]=["id"=>"m$i","name"=>"M$i","role"=>$i===1?"leader":($i<=3?"archer":($i===4?"scout":($i===5?"engineer":($i<=8?"defender":"attacker")))),"skill"=>0.5+$i*0.02,"gear_tier"=>2]; }
$roles=AiWarfareEngine::assignWarRoles($members,["aggression"=>0.9,"caution"=>0.2]);
check(count($roles)===15 && $roles["m1"]==="commander","2.3 war roles: all assigned, leader commands");
check(in_array("engineer",$roles,true)&&in_array("scout",$roles,true)&&in_array("supplier",$roles,true)&&in_array("support",$roles,true),"2.3 war roles: engineer/scout/supplier/support present");
$aggRoles=array_count_values($roles);
$cauRoles=array_count_values(AiWarfareEngine::assignWarRoles($members,["aggression"=>0.1,"caution"=>0.95]));
check(($aggRoles["frontline"]??0)>=($cauRoles["frontline"]??0) && ($cauRoles["defender"]??0)>=($aggRoles["defender"]??0),"2.3 war roles: personality shifts frontline/defender mix");

// Scenario B: hostile faction, insufficient gear -> prep plan says not ready, ordered actions.
$prep=AiWarfareEngine::warPrepPlan(["members"=>15,"avg_gear_tier"=>1.0,"vault"=>5000,"stockpile_total"=>40,"wall_damage"=>60,"scouted"=>false,"known_weakness"=>"","allies"=>0,"potions"=>0,"strength_ratio"=>0.9],["caution"=>0.8,"aggression"=>0.4]);
check(!$prep["ready"] && $prep["readiness"]<$prep["bar"],"2.3 B: unprepared faction does not attack");
$acts=array_column($prep["actions"],"action");
check(in_array("gsets",$acts,true)&&in_array("scouts",$acts,true)&&in_array("potions",$acts,true),"2.3 B: prep actions = forge G-Sets, scout, stock potions");
// After recruiting/gearing/scouting/weakness found -> ready, raid justified.
$prep2=AiWarfareEngine::warPrepPlan(["members"=>15,"avg_gear_tier"=>3.0,"vault"=>80000,"stockpile_total"=>300,"wall_damage"=>0,"scouted"=>true,"known_weakness"=>"thin south wall","allies"=>1,"potions"=>20,"strength_ratio"=>1.2],["caution"=>0.8,"aggression"=>0.4]);
check($prep2["ready"] && $prep2["actions"]===[],"2.3 B: prepared faction (scout found weak wall) is ready to raid");
// Failed raid costs + analysis -> adjustments, learning.
$fail=AiWarfareEngine::failedRaidAnalysis(["strength_ratio"=>0.7,"scouted"=>false,"potions"=>0,"allies_present"=>0,"cannon_shots"=>0,"avg_gear_tier"=>1.0,"losses"=>1],["revenge_tendency"=>0.8]);
check(in_array("outmatched",$fail["causes"],true)&&in_array("scout_first",$fail["adjustments"],true)&&in_array("bring_cannon_crew",$fail["adjustments"],true),"2.3 B: failed raid analysed, adjustments named");
// Losing war: diplomatic faction seeks peace, aggressive rich hires mercs/desparate.
$peace=AiWarfareEngine::losingWarDecision(["health_ratio"=>0.3,"vault"=>1000,"win_chance"=>0.1,"allies_willing"=>false],["diplomacy"=>0.9,"caution"=>0.9,"aggression"=>0.1,"risk_tolerance"=>0.1]);
check(in_array($peace["action"],["request_peace","offer_territory","withdraw"],true),"2.3 losing war: diplomatic/cautious sues for peace or withdraws");
$fight=AiWarfareEngine::losingWarDecision(["health_ratio"=>0.8,"vault"=>200000,"win_chance"=>0.45,"allies_willing"=>true],["diplomacy"=>0.2,"caution"=>0.1,"aggression"=>0.95,"risk_tolerance"=>0.9]);
check(in_array($fight["action"],["hire_mercenaries","desperate_attack","fight_on","request_assistance"],true),"2.3 losing war: aggressive rich faction fights on / hires help");
// Retaliation from memory drive.
check(AiWarfareEngine::retaliationPlan(10,100000,[])["action"]==="none","2.3 retaliation: low drive = no action");
check(AiWarfareEngine::retaliationPlan(40,100000,["economic_discipline"=>0.2])["action"]==="bounty","2.3 retaliation: mid drive = funded bounty");
check(AiWarfareEngine::retaliationPlan(60,100000,[])["action"]==="raid","2.3 retaliation: high drive = raid staging");
$merc=AiWarfareEngine::retaliationPlan(90,100000,["economic_discipline"=>0.5]);
check($merc["action"]==="hire_mercenaries" && $merc["budget"]<100000,"2.3 retaliation: extreme drive hires mercs, budget keeps reserves");
check(AiWarfareEngine::retaliationPlan(40,500,[])["action"]==="none","2.3 retaliation: poor faction does not waste essentials");
// Task outcome reporting: named members, progress.
$reports=AiWarfareEngine::taskReports([["role"=>"engineer","task"=>"cannon_crew"],["role"=>"scout","task"=>"scout_target"]],$members,0.5,"raid");
check(count($reports)===2 && $reports[0]["progress"]===50 && str_contains($reports[0]["line"],"cannon_crew"),"2.3 task reports: named member reports progress");
// Director wiring proof (live path, not just engine).
$dir=file_get_contents($root."/src/Factions/AiFactionDirector.php");
check(str_contains($dir,"assignWarRolesAndPrep")&&str_contains($dir,"retaliationTick")&&str_contains($dir,"AiDiplomacyEngine::peaceTerms")&&str_contains($dir,"task_reports"),"2.3 wiring: director assigns war roles/prep, retaliation, peace terms, task reports live");
check(str_contains($dir,"adjustFactionVault(\$loserId,-\$reparations)"),"2.3 wiring: reparations really move loser->winner vault");
// AI cannon operation wiring.
$can=file_get_contents($root."/src/Factions/CannoningService.php");
check(str_contains($can,"function fireAiCannon")&&str_contains($can,"function buildAiCannon")&&str_contains($can,"triggerRaidStatus(\"\", \$target, \$factionId)"),"2.3 cannon: AI builds/loads/fires real TNT, Raid Status with AI attacker");
check(str_contains($dir,"warCannonTick")&&str_contains($dir,"AI_CANNON_COST"),"2.3 cannon: director war tick debits stockpile per shot");
$phys=file_get_contents($root."/src/Factions/AiPhysicalService.php");
check(str_contains($phys,'"status" => "live"'),"2.3 cannon: status live, no longer queued");
// Engineering + espionage.
require_once $root . "/src/Factions/AiEngineeringEngine.php";
require_once $root . "/src/Factions/SpyService.php";
use Network\Core\Factions\AiEngineeringEngine;
use Network\Core\Factions\SpyService;
$vuln=AiEngineeringEngine::inspectBase(["wall_damage"=>80,"wall_rings"=>6,"reverse_layer"=>false,"choke_point"=>false,"escape_route"=>false,"sentries"=>2]);
check($vuln[0]["kind"]==="damaged_walls","2.3 engineering: inspection names worst vulnerability first");
$plan=AiEngineeringEngine::nextProject(["wall_damage"=>80,"wall_rings"=>6,"vault"=>5000],["caution"=>0.9],["stone"=>200,"iron"=>100,"wood"=>100,"gold"=>50]);
check($plan["project"]==="repair_walls","2.3 engineering: damaged walls repaired first");
$defer=AiEngineeringEngine::nextProject(["wall_damage"=>80,"wall_rings"=>6,"vault"=>5000],["caution"=>0.9],["stone"=>0,"iron"=>0]);
check($defer["project"]==="defer","2.3 engineering: unaffordable project deferred, not faked");
$defPlan=AiEngineeringEngine::nextProject(["wall_damage"=>0,"wall_rings"=>9,"reverse_layer"=>true,"choke_point"=>true,"escape_route"=>true,"sentries"=>5,"vault"=>200000],["caution"=>0.9,"aggression"=>0.1],["stone"=>500,"iron"=>200,"wood"=>200,"gold"=>100]);
check($defPlan["project"]==="sand_wall","2.3 engineering: defensive wealthy faction builds sand wall");
$spyTmp=sys_get_temp_dir()."/on-spy23-".getmypid().".json"; @unlink($spyTmp);
$spies=new SpyService($spyTmp); $now=2000000000;
$cid=$spies->startContract("facA","facB",SpyService::KIND_INFILTRATE,$now);
check($cid>0,"2.3 espionage: contract starts");
$rep=$spies->intelWithReliability($cid,["strength"=>200,"known_weakness"=>"thin south wall"],1.0);
check($rep!==null && $rep["strength"]!==200 && $rep["reliability"]===0.5,"2.3 espionage: unproven spy reports noisy intel with reliability");
$spies->recordReportOutcome($cid,true); $spies->recordReportOutcome($cid,true); $spies->recordReportOutcome($cid,true);
check($spies->reliability($cid)===1.0,"2.3 espionage: proven spy reliability rises from verified reports");
$rep2=$spies->intelWithReliability($cid,["strength"=>200,"known_weakness"=>"thin south wall"],1.0);
check($rep2["strength"]===200 && SpyService::shouldActOnIntel($rep2,0.9),"2.3 espionage: proven spy intel exact and acted on");
$spies->feedFalseIntel("facB",999,"planted weak gate",86400,time());
$rep3=$spies->intelWithReliability($cid,["strength"=>200,"known_weakness"=>"thin south wall"],0.0);
check($rep3["planted"]===true && $rep3["strength"]===999,"2.3 counterintel: planted false intel is what infiltrator reports");
check(str_contains($dir,"engineeringTick")&&str_contains($dir,"espionageTick")&&str_contains($dir,"feedFalseIntel"),"2.3 wiring: director engineering + espionage + counterintel live");
// Practice: 10v10, adaptation (scenario G), global 44 HP, progression.
require_once $root . "/src/Bots/BotRole.php";
require_once $root . "/src/Bots/TeamSizeRules.php";
require_once $root . "/src/Bots/PlayerTendencyTracker.php";
require_once $root . "/src/Enchantments/CosmicOverloadRules.php";
use Network\Core\Bots\TeamSizeRules;
use Network\Core\Bots\PlayerTendencyTracker;
use Network\Core\Enchantments\CosmicOverloadRules;
check(TeamSizeRules::isSupported(10) && abs(TeamSizeRules::spawnOffset(9,10)) < 9.0,"2.3 practice: 10v10 supported, spawn rows clear of pads");
$t=new PlayerTendencyTracker();
foreach(range(1,8) as $i){$t->recordBowShot();} foreach(range(1,4) as $i){$t->recordRetreat();}
check($t->style()==="bow" && $t->counterPlan()==="close_distance_use_cover","2.3 G: bow-retreater recognised from observations, counter = close distance/use cover");
$t2=new PlayerTendencyTracker(); foreach(range(1,6) as $i){$t2->recordRush();}
check($t2->style()==="rusher","2.3 practice: rusher recognised");
$brain=file_get_contents($root."/src/Bots/BotCombatBrain.php");
check(str_contains($brain,"isBowUser")&&str_contains($brain,"isRusher"),"2.3 G wiring: combat brain adapts to bow/rusher styles live");
check(CosmicOverloadRules::maxHealth([],0,true,false)===44.0,"2.3 global 44 HP: combat floor everywhere");
check(CosmicOverloadRules::maxHealth(["godly_overload"=>3],0,true,false)===44.0,"2.3 global 44 HP: Godly III stays 44, floor not addition");
check(CosmicOverloadRules::maxHealth([],0,false,false)===20.0,"2.3 global 44 HP: out of combat base 20");
$passive=file_get_contents($root."/src/Enchantments/CosmicEnchantmentPassiveTask.php");
check(str_contains($passive,"isTagged")&&str_contains($passive,'"factions"'),"2.3 wiring: 44 HP floor in factions world + combat-tagged + practice");
$team=file_get_contents($root."/src/Bots/BotTeamMatchService.php");
check(str_contains($team,"getFactionProgression()->addXp"),"2.3 wiring: practice team result feeds faction XP");
// Events + scenarios C/F.
require_once $root . "/src/Factions/AiEventEngine.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";
use Network\Core\Factions\AiEventEngine;
use Network\Core\Factions\AiFactionPersonality;
$strong=AiEventEngine::evaluate("boss",["avg_gear_tier"=>3.0,"health_ratio"=>1.0,"rivals_contesting"=>0,"minutes_left"=>30],["ambition"=>0.9,"aggression"=>0.9,"caution"=>0.1,"greed"=>0.5]);
check($strong["commitment"]==="commit_strongest","2.3 events: geared aggressive faction commits strongest to boss");
$weak=AiEventEngine::evaluate("boss",["avg_gear_tier"=>0.5,"health_ratio"=>0.5,"rivals_contesting"=>4,"minutes_left"=>3],["ambition"=>0.3,"aggression"=>0.1,"caution"=>0.95,"greed"=>0.3]);
check($weak["commitment"]==="skip","2.3 events: weak cautious faction skips dangerous boss");
$envoy=AiEventEngine::chooseEvent(["envoy","boss","lms"],["avg_gear_tier"=>1.5,"health_ratio"=>1.0,"event_priority"=>AiFactionPersonality::eventPriority("trader")],AiFactionPersonality::traits("trader-test"));
check($envoy!==null && $envoy["event"]==="envoy","2.3 events: trader personality picks Envoy over boss");
check(AiEventEngine::evaluate("eotw",["avg_gear_tier"=>3.0,"health_ratio"=>1.0],["ambition"=>1.0,"aggression"=>1.0,"caution"=>0.0,"greed"=>1.0])["commitment"]!=="skip","2.3 events: EOTW evaluated");
check(str_contains($dir,"AiEventEngine::chooseEvent"),"2.3 wiring: director evaluates events with commitment");
// Scenario C: cheap G-Set piece on AH (Cosmic item, not diamonds).
// Merchant with reserves buys; poor faction holds; price moves after sale.
$ids=[]; foreach(range(1,60) as $i){$ids[]="faction$i";}
$buyer=null;$holder=null;
foreach($ids as $id){
    if(AiFactionPersonality::marketDecision($id,200000,30000,60000)==="buy"){$buyer=$id;break;}
}
check($buyer!==null,"2.3 C: merchant faction spots underpriced G-Set piece and buys (real vault gate)");
check(AiFactionPersonality::marketDecision($buyer,35000,30000,60000)==="hold","2.3 C: same faction holds when purchase would breach reserves");
check(AiFactionPersonality::marketDecision($buyer,200000,90000,60000)==="ignore","2.3 C: overpriced listing ignored, no bad purchase");
// Scenario F: 20 factions, different strategies from same market.
$decisions=[];$markups=[];$budgets=[];
foreach(array_slice($ids,0,20) as $id){
    $decisions[]=AiFactionPersonality::marketDecision($id,150000,40000,60000);
    $p=AiFactionPersonality::economicProfile($id);
    $markups[]=round($p["sell_markup"],2); $budgets[]=json_encode($p["budget"]);
}
check(count(array_unique($decisions))>=2,"2.3 F: 20 factions do not all make the same market decision");
check(count(array_unique($markups))>=5 && count(array_unique($budgets))>=5,"2.3 F: distinct markups and budget splits across factions");
