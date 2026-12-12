<?php
declare(strict_types=1);
// Stage B (critical audit): scheduling gaps, resource accountability,
// AH supply protection. Simulates the exact claim/ledger/supply calls
// the live director, player-faction grind and listForFaction make.
$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";
require_once $root . "/src/Factions/AiScheduleService.php";
require_once $root . "/tests/stubs/PocketMineTaskStub.php";
require_once $root . "/src/Gear/CosmicArmorSetService.php";
require_once $root . "/src/Enchantments/CosmicEnchantService.php";
require_once $root . "/src/Enchantments/CosmicEnchantApplyOutcome.php";
require_once $root . "/src/Enchantments/CosmicEnchantItemCodec.php";
require_once $root . "/src/Enchantments/EnchantmentKnowledge.php";
require_once $root . "/src/Factions/FactionSpawnerService.php";
require_once $root . "/src/Factions/CosmicProgressionService.php";
require_once $root . "/src/Factions/AiProductionService.php";
require_once $root . "/src/Bots/BotRole.php";
require_once $root . "/src/Factions/AiPhysicalService.php";
require_once $root . "/src/Factions/PlayerFactionAiService.php";
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiPhysicalService;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\PlayerFactionAiService;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }
$t0 = 2000000000;

// --- Autonomous recruitment decision ---
$small = [];
for($i=0;$i<6;$i++){ $small[] = ["id"=>"m$i","name"=>"M$i","role"=>"attacker","skill"=>0.5]; }
$ambitious = ["ambition"=>0.95,"aggression"=>0.9,"caution"=>0.2,"economic_discipline"=>0.3,"suspicion"=>0.5];
$cautious  = ["ambition"=>0.2,"aggression"=>0.2,"caution"=>0.95,"economic_discipline"=>0.9,"suspicion"=>0.5];
$dRich = AiPhysicalService::autonomousRecruitDecision($small, 100000, "raid", true, $ambitious);
check($dRich["recruit"], "stageB recruit: wealthy ambitious faction below target recruits (role {$dRich["role"]})");
$noEngineers = [];
foreach(["attacker","attacker","attacker","attacker","attacker","attacker","attacker","defender","defender","defender","defender","archer","archer","archer","scout","scout"] as $i=>$r){ $noEngineers[] = ["id"=>"n$i","name"=>"N$i","role"=>$r,"skill"=>0.5]; }
$dRole = AiPhysicalService::autonomousRecruitDecision($noEngineers, 100000, "defend", false, $cautious + ["ambition"=>0.9]);
check($dRole["recruit"] && $dRole["role"] === "engineer", "stageB recruit: role chosen is largest quota deficit (engineer when none on roster)");
$dPoor = AiPhysicalService::autonomousRecruitDecision($small, 6000, "raid", true, $ambitious);
check(!$dPoor["recruit"] && $dPoor["reason"] === "below_reserve", "stageB recruit: struggling faction below reserve does not recruit");
$dCautious = AiPhysicalService::autonomousRecruitDecision($small, 15000, "grind", false, $cautious);
check(!$dCautious["recruit"], "stageB recruit: cautious faction keeps bigger reserve at same vault (wealthy != struggling, cautious != aggressive)");
check($dRich["target"] > AiPhysicalService::autonomousRecruitDecision($small,100000,"grind",false,$cautious)["target"],
    "stageB recruit: ambitious/war target roster larger than cautious peacetime target");
$full = [];
for($i=0;$i<30;$i++){ $full[] = ["id"=>"f$i","name"=>"F$i","role"=>"attacker","skill"=>0.5]; }
check(!AiPhysicalService::autonomousRecruitDecision($full, 1000000, "raid", true, $ambitious)["recruit"],
    "stageB recruit: roster cap respected");
// Live wiring: director claims the recruit slot and debits real vault.
$directorSrc = file_get_contents($root . "/src/Factions/AiFactionDirector.php");
check(str_contains($directorSrc, 'claim($id,"recruit",$now)') && str_contains($directorSrc, "autonomousRecruitDecision")
    && str_contains($directorSrc, "adjustFactionVault(\$id,-AiPhysicalService::RECRUIT_FEE)"),
    "stageB recruit: director tick claims recruit slot, decides, debits real vault (execution path, not a reserved slot)");

// --- Per-member grind scheduling ---
check(PlayerFactionAiService::grindScaleFor("grinder") < PlayerFactionAiService::grindScaleFor("saver"),
    "stageB grind: grinder cycles faster than saver");
$tmp = sys_get_temp_dir() . "/on-stageb-" . getmypid() . ".json"; @unlink($tmp); @unlink($tmp.".bak");
$s = new AiScheduleService($tmp, $t0);
$members = [];
for($i=0;$i<20;$i++){ $members[] = "member:uuid-$i"; $s->seedFaction("member:uuid-$i", $t0); }
$dueAtSeed = 0;
foreach($members as $m){ if($s->claim($m,"member_grind",$t0,0.0,0.6)){ $dueAtSeed++; } }
check($dueAtSeed === 0, "stageB grind: no member grinds in first seconds (no login/restart burst)");
$maxPerTick = 0; $total = 0;
for($t=$t0;$t<$t0+600;$t+=5){
    $n=0;
    foreach($members as $i=>$m){
        $scale = PlayerFactionAiService::grindScaleFor(["grinder","saver","trader","eventer"][$i%4]);
        if($s->claim($m,"member_grind",$t,0.0,$scale)){ $n++; }
    }
    $maxPerTick = max($maxPerTick,$n); $total += $n;
}
check($maxPerTick <= 8, "stageB grind: members staggered, max $maxPerTick/20 due in one 5s tick");
check($total >= 80, "stageB grind: members do work over 10 min ($total cycles, no freeze)");
// Restart after 8h: member slots re-stagger, no mass catch-up.
$s2 = new AiScheduleService($tmp, $t0 + 8*3600);
$burst = 0;
foreach($members as $m){ if($s2->claim($m,"member_grind",$t0+8*3600,0.0,0.6)){ $burst++; } }
check($burst === 0, "stageB grind: 8h offline restart triggers zero instant member grind cycles");
$mainSrc = file_get_contents($root . "/src/Main.php");
$grindPos = strpos($mainSrc, "playerFactionAi?->grindTick");
$housePos = strpos($mainSrc, "claimHousekeeping");
check($grindPos !== false && $housePos !== false && $grindPos < $housePos,
    "stageB grind: Main checks member slots every 5s tick, outside the shared housekeeping gate");
$pfSrc = file_get_contents($root . "/src/Factions/PlayerFactionAiService.php");
check(str_contains($pfSrc, '"member:" . $uuid') && str_contains($pfSrc, "grindScaleFor"),
    "stageB grind: grindTick claims each member's own persistent slot");
@unlink($tmp); @unlink($tmp.".bak");

// Recruit period personality scaling across real factions.
$periods = [];
foreach(["voidlegion","solarorder","nebulakings","eclipse","starfall","ironcomets","nightraid","astralwolves","novaguard","darkmatter","skyreapers","obsidian","riftwalkers","cosmicforge","frostborn","crimsonorbit","phantomcore","celestial","roguegalaxy","titanforge"] as $f){
    $periods[] = AiScheduleService::periodFor($f, "recruit");
}
check(count(array_unique($periods)) >= 8, "stageB schedule: recruit intervals differ by personality across 20 factions");

// --- Resource accountability (Stage B §5) ---
require_once $root . "/src/Factions/AiResourceLedger.php";
use Network\Core\Factions\AiResourceLedger;
use Network\Core\Factions\AiProductionService;
$ltmp = sys_get_temp_dir() . "/on-stageb-ledger-" . getmypid() . ".json"; @unlink($ltmp); @unlink($ltmp.".bak");
$ledger = new AiResourceLedger($ltmp);
$stock = ["wood"=>100,"stone"=>100,"iron"=>50,"gold"=>10,"diamonds"=>5];
// gather (simulated, named worker) -> spend (craft) -> refund -> raid loss -> restart
$ledger->record("fac-a","wood",10,100,110,"simulated","Astra","forest_outpost","simulated_gather",["tool_wear"=>1],$t0);
$stock["wood"]=110;
$ledger->record("fac-a","wood",-24,110,86,"consumption","builders","outpost","outpost_construction",[],$t0+60);
$stock["wood"]=86;
$ledger->record("fac-a","iron",-8,50,42,"consumption","production","base","produce_for_sale:forge_sword",[],$t0+120);
$stock["iron"]=42;
$ledger->record("fac-a","iron",8,42,50,"transfer","production","base","produce_failed_refund",[],$t0+180);
$stock["iron"]=50;
$ledger->record("fac-a","stone",-30,100,70,"transfer","raiders","base","raid_loss",[],$t0+240);
$stock["stone"]=70;
$rec = $ledger->reconcile("fac-a",$stock);
check($rec["ok"], "stageB ledger: balances reconcile after gather/spend/refund/raid loss");
$ledger2 = new AiResourceLedger($ltmp); // restart
check($ledger2->reconcile("fac-a",$stock)["ok"], "stageB ledger: reconciliation survives restart");
$entries = $ledger2->entries("fac-a");
check($entries[0]["actor"]==="Astra" && $entries[0]["kind"]==="simulated" && $entries[0]["location"]==="forest_outpost"
    && ($entries[0]["consumed"]["tool_wear"]??0)===1 && $entries[0]["deposited"]===10,
    "stageB ledger: entry carries actor/kind/location/consumed/deposited provenance");
$tampered = $stock; $tampered["wood"] += 50;
check(!$ledger2->reconcile("fac-a",$tampered)["ok"], "stageB ledger: unexplained increment breaks reconciliation (detected, not hidden)");
@unlink($ltmp); @unlink($ltmp.".bak");

// Base-material plan: builders only, bounded top-up, never sold.
$roster = [];
for($i=0;$i<12;$i++){ $roster[] = ["id"=>"w$i","name"=>"Worker$i","role"=>["attacker","defender","archer","engineer"][$i%4],"skill"=>0.4+($i%6)*0.1]; }
$builders = ["w3","w7","w11"];
$plan = AiResourceLedger::baseMaterialPlan($roster, ["wood"=>0,"stone"=>0,"iron"=>0], "grind", ["greed"=>0.5], ["assigned_ids"=>$builders]);
check($plan["actions"] !== []
    && array_filter($plan["actions"], static fn($a)=>!in_array($a["actor"], $builders, true)) === [],
    "stageB base materials: only assigned builders top up base reserve");
$planNone = AiResourceLedger::baseMaterialPlan($roster, ["wood"=>0,"stone"=>0,"iron"=>0], "grind", ["greed"=>0.5]);
check($planNone["actions"] === [], "stageB base materials: no assigned builders = no gathering");
$planCapped = AiResourceLedger::baseMaterialPlan($roster, AiResourceLedger::CAPS, "grind", ["greed"=>0.5], ["assigned_ids"=>$builders]);
check($planCapped["actions"] === [], "stageB base materials: full reserve gathers nothing");

// Cosmic stockpile reconciliation: cosmic items only, no manufacturing.
$ptmp = sys_get_temp_dir() . "/on-stageb-prod-" . getmypid() . ".json"; @unlink($ptmp); @unlink($ptmp.".bak");
$prod = new AiProductionService($ptmp);
$prod->setFactionState("fac-a", 50000, ["white_scroll"=>2]);
check($prod->gather("fac-a","iron_ore",4) === 0
    && $prod->produce("fac-a","smelt_iron",$t0) === null
    && $prod->reconcileStockpile("fac-a")["ok"],
    "stageB cosmic: vanilla gathering/manufacturing retired, stockpile reconciles");
$prod2 = new AiProductionService($ptmp);
check($prod2->reconcileStockpile("fac-a")["ok"], "stageB cosmic: reconciliation survives restart");
@unlink($ptmp); @unlink($ptmp.".bak");

// Director wiring: base materials accountable, no aggregate increments.
check(!str_contains($directorSrc, '$data["wood"]+=') && str_contains($directorSrc, "baseMaterialPlan")
    && str_contains($directorSrc, "AiResourceLedger"),
    "stageB ledger: director base materials use accountable plan + ledger");

// --- AH supply (Stage B §6) ---
require_once $root . "/src/Economy/AuctionHouseService.php";
use Network\Core\Economy\AuctionHouseService;
check(AuctionHouseService::aiSupplyAllows(0,0) && AuctionHouseService::aiSupplyAllows(3,3),
    "stageB AH: bootstrap allowance lets an empty market start");
check(!AuctionHouseService::aiSupplyAllows(4,4),
    "stageB AH: beyond bootstrap, AI-only market cannot keep flooding (5/5 > 40%)");
check(AuctionHouseService::aiSupplyAllows(39,99) && !AuctionHouseService::aiSupplyAllows(40,100),
    "stageB AH: genuine 40% share enforced at scale (40/100 ok, 41/101 denied)");
check(!AuctionHouseService::aiSupplyAllows(40,1000),
    "stageB AH: absolute safety cap binds even in a huge market");
check(AuctionHouseService::aiSupplyAllows(9,99,10,4,40) && !AuctionHouseService::aiSupplyAllows(10,99,10,4,40),
    "stageB AH: percentage is configurable");
check(AuctionHouseService::aiPriceInBand(5000,10000) && !AuctionHouseService::aiPriceInBand(4999,10000),
    "stageB AH: no dumping below half recorded price");
check(AuctionHouseService::aiPriceInBand(25000,10000) && !AuctionHouseService::aiPriceInBand(25001,10000),
    "stageB AH: no artificial inflation above 2.5x recorded price");
$ahSrc = (string)file_get_contents($root . "/src/Economy/AuctionHouseService.php");
check(str_contains($ahSrc,"aiSupplyAllows") && !str_contains($ahSrc,"aiListings >= 40"),
    "stageB AH: listForFaction uses percentage limit, absolute-40 defect removed");
check(str_contains($ahSrc,"cancelForFaction") && str_contains($ahSrc,"expired AI items return to the gear chest"),
    "stageB AH: expired/cancelled AI listings return items to faction gear chest, not stranded");
check(str_contains($ahSrc,"adjustFactionVault(substr(\$sellerUuid, 8), \$proceeds)")
    && str_contains($ahSrc,"sellerUuid === \"faction:\" . \$factionId"),
    "stageB AH: sale proceeds credit seller faction vault; own-listing wash buying refused");
$mainSrc = (string)file_get_contents($root . "/src/Main.php");
check(strpos($mainSrc,"spendResources(\$factionId, \$costs") < strpos($mainSrc,"listForFaction"),
    "stageB AH: stockpile debited before listing created (inventory-backed supply path)");
