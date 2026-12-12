<?php
declare(strict_types=1);
// Stage C (critical audit): physical/simulated reconciliation +
// complete production lifecycle. Exercises the exact claim/demote/
// death/plan/acquire/execute calls the live campaign + director make.
$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/AiAgentStateService.php";
require_once $root . "/src/Factions/AiProductionService.php";
require_once $root . "/src/Bots/VisibleAiDirector.php";
use Network\Core\Factions\AiAgentStateService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Bots\VisibleAiDirector;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }
$t0 = 2000000000;
$tmp = sys_get_temp_dir() . "/stage-c-" . getmypid();
@mkdir($tmp, 0777, true);

// --- Reconciliation: repeated switching, no duplication ---
$agents = new AiAgentStateService("$tmp/agents.json");
$snap = ["member_id"=>"hoxton_3","name"=>"Orion","x"=>140.5,"y"=>36.0,"z"=>-20.5,"health"=>30.0,"max_health"=>44.0,
    "gear_tier"=>3,"task"=>"scout","task_progress"=>["phase"=>1,"target_id"=>"rival"],"inventory"=>[["slot"=>0,"item"=>"Iron Sword","count"=>1]]];
check($agents->claimPhysical("hoxton","scout",$snap,$t0), "stageC reconcile: first promotion claims the single physical representation");
check(!$agents->claimPhysical("hoxton","scout",$snap,$t0), "stageC reconcile: second promotion refused — agent cannot be duplicated");
for($cycle=0;$cycle<5;$cycle++){
    // Agent walks, takes damage, progresses its task while physical.
    $live = $snap; $live["x"] = 140.5 + $cycle*10; $live["health"] = 30.0 - $cycle*3;
    $live["task_progress"] = ["phase"=>1,"target_id"=>"rival","leg"=>$cycle];
    $saved = $agents->demote("hoxton","scout",$live,$t0+$cycle*60);
    check($saved !== null && $saved["tier"]==="simulated" && $saved["x"]===$live["x"] && $saved["health"]===$live["health"],
        "stageC reconcile: demotion $cycle saves exact position/health/task");
    // Promotion attempt with a convenient spawn point must NOT move it.
    $convenient = $snap; $convenient["x"]=0.5; $convenient["z"]=0.5; $convenient["health"]=44.0;
    check($agents->claimPhysical("hoxton","scout",$convenient,$t0+$cycle*60+30), "stageC reconcile: re-promotion $cycle succeeds after demotion");
    $rec = $agents->record("hoxton","scout");
    check($rec["x"]===$live["x"] && $rec["health"]===$live["health"] && ($rec["task_progress"]["leg"]??null)===$cycle
        && $rec["inventory"][0]["item"]==="Iron Sword",
        "stageC reconcile: promotion $cycle restores saved place/health/task/inventory, no convenient teleport or fabricated gear");
    $snap = $live;
}
check($agents->audit()["ok"] && $agents->physicalCount()===1, "stageC reconcile: invariant audit clean, exactly one physical agent");

// Tier decisions: far/no-player demotes, near promotes, cap respected.
check(VisibleAiDirector::tierFor(["distance"=>null,"tps"=>20,"fullEntitiesNow"=>0])==="simulated",
    "stageC tiers: no player online = simulated, no entity held for nobody");
check(VisibleAiDirector::tierFor(["distance"=>30,"tps"=>20,"fullEntitiesNow"=>0])==="full",
    "stageC tiers: player approaching mid-task promotes to full");
check(VisibleAiDirector::tierFor(["distance"=>30,"tps"=>20,"fullEntitiesNow"=>32])!=="full",
    "stageC tiers: 32-entity cap demotes instead of exceeding budget");
check(VisibleAiDirector::tierFor(["distance"=>100,"tps"=>20,"fullEntitiesNow"=>0])==="client_only",
    "stageC tiers: visible-but-far is client-only visual, not a ticking entity");

// Death: recorded, respawn gated, inventory lost not duplicated.
$dead = $agents->markDead("hoxton","scout",array_merge($snap,["respawn_x"=>140.5,"respawn_z"=>0.5,"respawn_y"=>36.0]),$t0+1000);
check($dead["deaths"]===1 && $dead["inventory"]===[] && count($dead["lost_inventory"])===1,
    "stageC death: death recorded, inventory lost exactly once");
check(!$agents->canSpawn("hoxton","scout",$t0+1000) && !$agents->claimPhysical("hoxton","scout",$snap,$t0+1060),
    "stageC death: no instant respawn during cooldown");
check($agents->claimPhysical("hoxton","scout",$snap,$t0+1000+AiAgentStateService::RESPAWN_SECONDS+1),
    "stageC death: respawn allowed after cooldown, at base");
$rec = $agents->record("hoxton","scout");
check($rec["x"]===140.5 && $rec["z"]===0.5, "stageC death: respawn position is base, not the death spot or a convenient point");

// Restart: physical claims from the dead process demote, snapshot kept.
$before = $agents->record("hoxton","scout");
$restarted = new AiAgentStateService("$tmp/agents.json");
$after = $restarted->record("hoxton","scout");
check($after["tier"]==="simulated" && $after["x"]===$before["x"] && $after["deaths"]===1,
    "stageC restart: stale physical claim demoted, snapshot/deaths survive restart");
check($restarted->audit()["ok"], "stageC restart: invariant audit clean after restart");

// Source guards: live path really gates on tier + saves on demote/death/shutdown.
$campaign = (string)file_get_contents($root . "/src/Factions/FactionCampaignService.php");
check(str_contains($campaign,"VisibleAiDirector::tierFor") && str_contains($campaign,"claimPhysical")
    && str_contains($campaign,"->demote(") && str_contains($campaign,"markDead"),
    "stageC wiring: campaign reconcile gates spawning on tier and saves state on demote/death");
check(!str_contains($campaign,'$worker["npc"]->teleport') && !str_contains($campaign,'$builder["npc"]->teleport'),
    "stageC wiring: expansion retarget no longer teleports agents to convenient locations");

// --- Production lifecycle ---
$prod = new AiProductionService("$tmp/prod.json");
$members = [["id"=>"m1","role"=>"attacker"],["id"=>"m2","role"=>"engineer"],["id"=>"m3","role"=>"officer"]];
// Empty stockpile: plan identifies every need + route, execution blocks on gathering, creates nothing.
$prod->setFactionState("alpha", 100000, []);
$plan = $prod->planProduction("alpha","godset_piece",$members);
check($plan["feasible"] && ($plan["missing"]["diamond_ore"]??0)===6 && ($plan["missing"]["iron_ore"]??0)===4
    && ($plan["missing"]["netherite_ingot"]??0)===2 && ($plan["missing"]["enchant_book_legendary"]??0)===1,
    "stageC lifecycle: godset plan traces chestplate->diamonds/iron->ores, netherite+book as market needs");
$roles = array_column($plan["steps"],"role","action");
check(in_array("worker",array_column($plan["steps"],"role"),true) && in_array("officer",array_column($plan["steps"],"role"),true),
    "stageC lifecycle: plan assigns gather work and market buying to roles/members");
$blocked = $prod->executeLifecycle("alpha","godset_piece",$members,[],$t0);
check($blocked["blocked"]==="needs_gather" && $blocked["produced"]===null && ($prod->stockpile("alpha")["godset_chestplate"]??0)===0,
    "stageC lifecycle: empty stockpile blocks on gathering — nothing silently created");
// Every recipe input has a legitimate source (no unobtainable-by-omission).
foreach(AiProductionService::RECIPES as $rid=>$recipe){
    foreach($recipe["inputs"] as $res=>$need){
        check(isset(AiProductionService::INGREDIENT_SOURCES[$res]), "stageC lifecycle: ingredient $res ($rid) has a legitimate acquisition route");
    }
}
// Limited stockpile + funds: gather ores legitimately, then execute to finished godset.
$prod->gather("alpha","diamond_ore",6); $prod->gather("alpha","iron_ore",4);
$prod->recordGather("alpha","diamond_ore",6,"m1","outpost-node-3","physical",$t0,["tool_wear"=>1]);
$fundsBefore = $prod->funds("alpha");
$done = $prod->executeLifecycle("alpha","godset_piece",$members,["netherite_ingot"=>4000,"enchant_book_legendary"=>6000],$t0+10,2.0,4.0);
check($done["produced"]!==null && $done["produced"]["item"]==="godset_chestplate",
    "stageC lifecycle: limited stockpile + market buys -> finished godset piece");
check($fundsBefore - $prod->funds("alpha") === 2*4000 + 6000,
    "stageC lifecycle: netherite + legendary book bought with real funds, exact debit");
$stock = $prod->stockpile("alpha");
check(($stock["diamond_ore"]??0)===0 && ($stock["iron_ore"]??0)===0 && ($stock["diamond"]??0)===0
    && ($stock["iron_ingot"]??0)===2 && ($stock["diamond_chestplate"]??0)===0
    && ($stock["netherite_ingot"]??0)===0 && ($stock["enchant_book_legendary"]??0)===0
    && ($stock["godset_chestplate"]??0)===1,
    "stageC lifecycle: every consumed resource accounted, exactly one finished piece remains");
check($done["decision"]==="keep", "stageC lifecycle: keep/sell decision made (gear still needed -> keep)");
check($prod->reconcileStockpile("alpha")["ok"], "stageC lifecycle: stockpile provenance reconciles after full chain");
// Market acquisition refuses gather/process resources and unaffordable buys.
check(!$prod->acquireIngredient("alpha","diamond_ore",1,1,$t0+20), "stageC lifecycle: ores cannot be bought into existence via market route");
$prod->setFactionState("poor", 6000, []);
check(!$prod->acquireIngredient("poor","enchant_book_legendary",1,6000,$t0+20) && $prod->funds("poor")===6000,
    "stageC lifecycle: unaffordable book refused, reserve intact, nothing credited");
// Brew chain: wart is market, gold processed from ore.
$prod->setFactionState("beta", 50000, ["gold_ore"=>4]);
$brew = $prod->executeLifecycle("beta","brew_potion",$members,["nether_wart"=>150],$t0+30);
check($brew["produced"]!==null && ($prod->stockpile("beta")["strength_potion"]??0)===2,
    "stageC lifecycle: potion chain smelts gold + buys wart -> 2 potions");
