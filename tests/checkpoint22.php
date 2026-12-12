<?php
declare(strict_types=1);
// Checkpoint 2.2: contextual memory, decision engine, diplomacy, learning.
$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/SocialGraphService.php";
use Network\Core\Factions\SocialGraphService;
$tmp = sys_get_temp_dir() . "/on-ckpt22-" . getmypid() . ".json"; @unlink($tmp);
$g = new SocialGraphService($tmp); $now = 2000000000;
// Scenario A: player scams faction A (witnessed). A refuses direct trade.
$g->recordContextual("facA","player1","scam","witnessed",60000,$now,"took the G-set, never paid");
check($g->tradeTerms("facA","player1",$now)["mode"] === "refuse_direct", "2.2 A: scammed faction refuses direct trade");
// B trusts A (good history) -> hears trusted report -> cautious, not refusal.
$g->recordContextual("facB","facA","help","witnessed",0,$now);
$g->recordContextual("facB","facA","trade_ok","verified",20000,$now);
$learned = $g->warnAllies("facA","player1",["facB"],$now);
check($learned === ["facB"], "2.2 A: ally B learns via warning");
check($g->tradeTerms("facB","player1",$now)["mode"] !== "normal", "2.2 A: B is cautious after trusted report");
check($g->tradeTerms("facB","player1",$now)["mode"] !== "refuse_direct", "2.2 A: report alone does not equal witnessed refusal");
// C never heard: neutral.
check(!$g->knowsAbout("facC","player1") && $g->tradeTerms("facC","player1",$now)["mode"] === "normal", "2.2 A: C knows nothing, treats player normally");
// Rumour from distrusted teller barely moves opinion.
$g->recordContextual("facD","facX","scam","witnessed",0,$now);
$g->warnAllies("facA","player1",["facD"],$now); // facD has no trust in facA -> rumour
check(abs($g->opinionOf("facD","player1",$now)) < abs($g->opinionOf("facB","player1",$now)), "2.2 A: rumour weighs less than trusted report");
// Later genuine war help softens A but does not erase the scam.
$before = $g->opinionOf("facA","player1",$now);
$g->recordContextual("facA","player1","war_help","witnessed",0,$now+86400);
$after = $g->opinionOf("facA","player1",$now+86400);
check($after > $before && $after < 0, "2.2 A: war help softens, scam not erased");
// Age decay: opinion fades over months, serious slower than minor.
check(abs($g->opinionOf("facA","player1",$now+86400*180)) < abs($after), "2.2: memory decays with age");
// Persistence across restart.
$g2 = new SocialGraphService($tmp);
check($g2->knowsAbout("facA","player1"), "2.2: contextual memory survives restart");
// Scenario E: repeated help/trades -> trusted pricing.
foreach(range(1,3) as $i){ $g->recordContextual("facE","player2","trade_ok","verified",10000,$now); $g->recordContextual("facE","player2","help","witnessed",0,$now); }
check($g->tradeTerms("facE","player2",$now)["price_multiplier"] < 1.0, "2.2 E: proven ally gets better pricing");
// Retaliation drive scales with revenge trait.
check($g->retaliationDrive("facA","player1",1.0,$now) > $g->retaliationDrive("facA","player1",0.0,$now), "2.2: revenge trait scales retaliation");
// Live wiring: AiChat honours terms.
$chat = (string)file_get_contents($root . "/src/Factions/AiChatService.php");
check(str_contains($chat, "tradeTerms(") && str_contains($chat, "refuse_direct"), "2.2: live trade path honours memory terms");
@unlink($tmp);
// Decision engine: same situation, different personalities, different goals.
require_once $root . "/src/Factions/AiDecisionEngine.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";
use Network\Core\Factions\AiDecisionEngine;
use Network\Core\Factions\AiFactionPersonality;
$ctx=["avg_gear_tier"=>2.5,"health_ratio"=>0.95,"top_grudge"=>70,"event"=>"envoy","at_war"=>false,"vault"=>300,"stockpile_total"=>200,"members"=>10];
$agg=AiDecisionEngine::decideGoal($ctx,["aggression"=>0.95,"caution"=>0.1,"greed"=>0.3,"ambition"=>0.9,"risk_tolerance"=>0.9,"revenge_tendency"=>0.95],"grind",9999);
$cau=AiDecisionEngine::decideGoal($ctx,["aggression"=>0.1,"caution"=>0.95,"greed"=>0.3,"ambition"=>0.2,"risk_tolerance"=>0.1,"revenge_tendency"=>0.1],"grind",9999);
check($agg["goal"]==="raid", "2.2: aggressive+revenge faction raids on grudge");
check($cau["goal"]!=="raid", "2.2: cautious faction does not raid same situation");
check(str_contains($agg["explanation"],"grudge 70"), "2.2: explanation from actual factors");
check($agg["tasks"]!==[] && $agg["tasks"][0]["role"]==="scout", "2.2: raid goal assigns scout task first");
// Emergency overrides commitment; hysteresis prevents flip-flop.
$hurt=AiDecisionEngine::decideGoal(array_merge($ctx,["health_ratio"=>0.3]),["aggression"=>0.95,"caution"=>0.1,"greed"=>0.3,"ambition"=>0.9,"risk_tolerance"=>0.9,"revenge_tendency"=>0.95],"raid",10);
check($hurt["goal"]==="recover", "2.2: emergency health overrides committed raid");
$commit=AiDecisionEngine::decideGoal(["avg_gear_tier"=>2.5,"health_ratio"=>0.95,"top_grudge"=>0,"event"=>"","at_war"=>false,"vault"=>0,"stockpile_total"=>50,"members"=>8],["aggression"=>0.5,"caution"=>0.5,"greed"=>0.55,"ambition"=>0.5,"risk_tolerance"=>0.5,"revenge_tendency"=>0.5],"grind",30);
check($commit["goal"]==="grind", "2.2: hysteresis keeps committed goal");
// Scenario H: crisis allocation differs by personality.
$def=AiDecisionEngine::allocateCrisis(["caution"=>0.95,"aggression"=>0.1,"economic_discipline"=>0.4],100,["base"=>80,"war_gear"=>80,"reserves"=>80]);
$atk=AiDecisionEngine::allocateCrisis(["caution"=>0.1,"aggression"=>0.95,"economic_discipline"=>0.4],100,["base"=>80,"war_gear"=>80,"reserves"=>80]);
check($def["priority"]==="base" && $atk["priority"]==="war_gear", "2.2 H: defensive builds, aggressive equips, same stockpile");
check(array_sum($def["allocation"])<=100, "2.2 H: allocation never exceeds stockpile");
// Scenario D: losing faction, personality decides.
$diplo=AiDecisionEngine::pressureDecision(["diplomacy"=>0.95,"aggression"=>0.1,"caution"=>0.6,"patience"=>0.8,"risk_tolerance"=>0.1],0.4,1000,5000,false,0.15);
$desp=AiDecisionEngine::pressureDecision(["diplomacy"=>0.05,"aggression"=>0.95,"caution"=>0.05,"patience"=>0.1,"risk_tolerance"=>0.95],0.4,1000,5000,false,0.15);
check($diplo["choice"]!==$desp["choice"], "2.2 D: diplomatic vs aggressive losing factions choose differently");
$dir=(string)file_get_contents($root."/src/Factions/AiFactionDirector.php");
check(str_contains($dir,"AiDecisionEngine::decideGoal") && str_contains($dir,"goal_tasks"), "2.2: director live path uses decision engine + tasks");
// Diplomacy re-evaluation + learning.
require_once $root . "/src/Factions/AiDiplomacyEngine.php";
use Network\Core\Factions\AiDiplomacyEngine;
$diploTraits=["diplomacy"=>0.9,"cooperation"=>0.85,"suspicion"=>0.2,"loyalty"=>0.85,"betrayal_willingness"=>0.1,"greed"=>0.3,"caution"=>0.6];
$snakeTraits=["diplomacy"=>0.1,"cooperation"=>0.1,"suspicion"=>0.7,"loyalty"=>0.1,"betrayal_willingness"=>0.95,"greed"=>0.9,"caution"=>0.2];
check(AiDiplomacyEngine::allianceValue($diploTraits,30,2,300,300,0)["verdict"]==="ally", "2.2: diplomatic faction values alliance with shared enemies");
check(AiDiplomacyEngine::allianceValue($diploTraits,-40,0,100,300,2)["verdict"]==="avoid", "2.2: betrayals + bad opinion kill alliance value");
check(AiDiplomacyEngine::abandonDecision($diploTraits,50,80,200000)["action"]==="support", "2.2: loyal faction supports valuable ally");
check(AiDiplomacyEngine::abandonDecision($snakeTraits,-10,90,500000)["action"]==="betray", "2.2: disloyal greedy faction betrays collapsed alliance");
check(AiDiplomacyEngine::peaceTerms($snakeTraits,100000,1000000)["reparations"]>AiDiplomacyEngine::peaceTerms($diploTraits,100000,1000000)["reparations"], "2.2: greedy demands higher reparations");
// Learning: repeated defeats change strategy, by personality.
$mem=["wins"=>0,"losses"=>4,"avoid_until"=>0];
check(AiDiplomacyEngine::strategyAdjustment($mem,$diploTraits,$now)["action"]==="seek_ally", "2.2: repeated losses -> diplomatic seeks ally");
check(AiDiplomacyEngine::strategyAdjustment($mem,["diplomacy"=>0.1,"caution"=>0.9],$now)["action"]==="stop_attacking", "2.2: repeated losses -> cautious stops attacking");
check(AiDiplomacyEngine::strategyAdjustment(["wins"=>3,"losses"=>0],$diploTraits,$now)["action"]==="press_advantage", "2.2: wins -> press advantage");
check(AiDiplomacyEngine::merchantReliability(5,0,0)>AiDiplomacyEngine::merchantReliability(0,1,0), "2.2: reliable merchant recognised over scammer");
$route=AiDiplomacyEngine::recordTrap([],$now); $route=AiDiplomacyEngine::recordTrap($route,$now);
check(AiDiplomacyEngine::routeAvoided($route,$now+10), "2.2: trapping route avoided after two traps");
check(AiDiplomacyEngine::mercenaryBudgetShare(0.15,300000,0,2)<0.15, "2.2: mercenary overspend without wins cuts budget");
$dir2=(string)file_get_contents($root."/src/Factions/AiFactionDirector.php");
check(str_contains($dir2,"AiDiplomacyEngine::allianceValue")&&str_contains($dir2,"strategyAdjustment"), "2.2: director live path re-evaluates alliances + learns");
