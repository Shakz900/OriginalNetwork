<?php
declare(strict_types=1);
// Stage D (critical audit): wishlist-gap fixes, loaded-work
// benchmarks, and the long-running 20-faction multi-day simulation
// with restart continuation. The simulation drives the REAL
// services the live director/chunk-2 tick use (schedule claims,
// gather plans + resource ledger, production, intel, social memory,
// decision/diplomacy/warfare/event engines, mercenary escrow) with
// simulated time. It is NOT Bedrock gameplay and never claims to be.
$root = dirname(__DIR__);
require_once $root . "/tests/stubs/PocketMineTaskStub.php";
foreach ([
    "/src/Storage/JsonFileStore.php",
    "/src/Factions/AiFactionPersonality.php",
    "/src/Factions/AiScheduleService.php",
    "/src/Enchantments/CosmicEnchantService.php",
    "/src/Enchantments/CosmicEnchantApplyOutcome.php",
    "/src/Enchantments/CosmicEnchantItemCodec.php",
    "/src/Enchantments/EnchantmentKnowledge.php",
    "/src/Factions/FactionSpawnerService.php",
    "/src/Factions/CosmicProgressionService.php",
    "/src/Factions/AiSocialInitiativeService.php",
    "/src/Factions/AiProductionService.php",
    "/src/Factions/AiResourceLedger.php",
    "/src/Factions/AiIntelService.php",
    "/src/Factions/SocialGraphService.php",
    "/src/Factions/AiDecisionEngine.php",
    "/src/Factions/AiDiplomacyEngine.php",
    "/src/Factions/AiWarfareEngine.php",
    "/src/Factions/AiEventEngine.php",
    "/src/Factions/MercenaryService.php",
    "/src/Factions/FactionTrustRules.php",
    "/src/Bots/BotDifficulty.php",
    "/src/Bots/BotRole.php",
    "/src/Bots/BotAction.php",
    "/src/Bots/BotTargetScorer.php",
    "/src/Bots/BotFormation.php",
    "/src/Bots/BotMovementPlanner.php",
    "/src/Bots/BotProfile.php",
    "/src/Bots/PlayerTendencyTracker.php",
    "/src/Bots/CombatSnapshot.php",
    "/src/Bots/BotCombatBrain.php",
    "/src/Bots/PathfindingBudget.php",
    "/src/Bots/BotGearProgression.php",
    "/src/Gear/CosmicArmorSetService.php",
    "/src/Gear/CosmicLoadoutService.php",
    "/src/Factions/AiLifecycleService.php",
    "/src/Factions/AiPhysicalService.php",
    "/src/Factions/AiFactionBrain.php",
    "/src/Bots/BotPathfinder.php",
] as $f) { require_once $root . $f; }
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Factions\AiResourceLedger;
use Network\Core\Factions\AiIntelService;
use Network\Core\Factions\SocialGraphService;
use Network\Core\Factions\AiDecisionEngine;
use Network\Core\Factions\AiDiplomacyEngine;
use Network\Core\Factions\AiWarfareEngine;
use Network\Core\Factions\AiEventEngine;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\MercenaryService;
use Network\Core\Factions\FactionTrustRules;
use Network\Core\Bots\BotCombatBrain;
use Network\Core\Bots\BotProfile;
use Network\Core\Bots\BotDifficulty;
use Network\Core\Bots\CombatSnapshot;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Bots\PathfindingBudget;
use Network\Core\Bots\PlayerTendencyTracker;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }
$t0 = 2000000000;
$tmp = sys_get_temp_dir() . "/stage-d-" . getmypid();
@mkdir($tmp, 0777, true);

// ---------- D1: trust tiers ----------
check(FactionTrustRules::canOpen(1, "Chest") && FactionTrustRules::canOpen(1, "Barrel")
    && !FactionTrustRules::canOpen(1, "Trapped Chest"),
    "stageD trust: tier 1 opens chests/barrels, vault (trapped chest) stays locked");
check(FactionTrustRules::canOpen(2, "Trapped Chest") && !FactionTrustRules::canOpen(0, "Chest"),
    "stageD trust: tier 2 opens vaults, untrusted opens nothing");
check(FactionTrustRules::tierOf(["name" => "x"]) === 2 && FactionTrustRules::tierOf(null) === 0,
    "stageD trust: legacy grants keep the access they already had");

// ---------- D1: mercenary wage escrow ----------
$mercs = new MercenaryService("$tmp/mercs.json");
$cost = MercenaryService::totalCost("archer", 4);
$mid = $mercs->hire("hoxton", "archer", 4, "homerton", $t0);
check($mid > 0 && $cost !== null && ($mercs->getContract($mid)["escrow_total"] ?? 0) === $cost,
    "stageD merc escrow: full contract cost held against the contract at signing");
check($mercs->settleWages($mid, $t0 + 3600) > 0, "stageD merc escrow: first wage hour settles from escrow");
check($mercs->settleWages($mid, $t0 + 3600) === 0, "stageD merc escrow: settling again pays nothing twice");
$owed = $mercs->terminate($mid, $t0 + 3600, "terminated");
$c = $mercs->getContract($mid);
check($owed !== null && ($c["wages_paid"] ?? 0) === $owed && ($c["refund_due"] ?? 0) > 0
    && ($c["fee"] + $c["wages_paid"] + $c["refund_due"]) === $cost,
    "stageD merc escrow: fee + wages paid + refund due reconciles to escrow exactly");
$mid2 = $mercs->hire("hoxton", "grunt", 2, "homerton", $t0);
$mercs->prune($t0 + 3 * 3600);
$c2 = $mercs->getContract($mid2);
check($c2["status"] === "expired" && ($c2["wages_paid"] ?? 0) === MercenaryService::wagesOwed($c2, $t0 + 3 * 3600)
    && ($c2["refund_due"] ?? -1) === 0,
    "stageD merc escrow: full term settles every wage hour, no refund owed");

// ---------- D1: live AH ingredient prices ----------
$prices = AiProductionService::liveMarketPrices([
    ["item_name" => "White Scroll", "price" => 999999],
    ["item_name" => "white_scroll", "price" => 10],
    ["item_name" => "Enchant Book Legendary", "price" => 8000],
], ["nether_wart" => 300]);
$ref = AiProductionService::INGREDIENT_SOURCES["white_scroll"]["reference_price"];
check($prices["white_scroll"] >= (int)ceil($ref * 0.5) && $prices["white_scroll"] <= (int)floor($ref * 2.5),
    "stageD market prices: manipulated listings bounded to 0.5x-2.5x reference");
check(isset($prices["enchant_book_legendary"], $prices["white_scroll"]),
    "stageD market prices: every market ingredient priced from listings/recorded/reference");

// ---------- D1: ghost + gear wiring (source guards on live paths) ----------
$campaign = (string)file_get_contents($root . "/src/Factions/FactionCampaignService.php");
check(str_contains($campaign, "showAgentGhost") && str_contains($campaign, "MAX_CLIENT_ONLY")
    && str_contains($campaign, "getClientEntities()?->remove"),
    "stageD ghosts: client-only demotion shows a capped packet ghost, promotion removes it");
$main = (string)file_get_contents($root . "/src/Main.php");
check(str_contains($main, "tickCosmicProgression") && !str_contains($main, "recordProducedGear"),
    "stageD gear: cosmic progression tick replaces manufactured gear issue");

// ---------- Loaded-work benchmarks (not idle) ----------
// 40 AI fighting: every bot decides every tick for 200 ticks (10s).
$brain = new BotCombatBrain();
$profile = new BotProfile(BotDifficulty::ELITE, 200, 1.0, 0.84, 0.0, 9, 11, 2.9, 3.0);
$start = microtime(true);
$actions = 0;
for ($tick = 0; $tick < 200; $tick++) {
    for ($bot = 0; $bot < 40; $bot++) {
        $health = 44.0 - (($tick + $bot * 7) % 40);
        $snap = new CombatSnapshot(2.0 + ($bot % 12), max(0.05, $health / 44.0), 0.8,
            $bot % 3 === 0, false, true, false, $bot % 5 === 0, false, $bot % 4, true, true);
        if ($brain->decide($profile, $snap, new PlayerTendencyTracker()) !== null) { $actions++; }
    }
}
$combatMs = (microtime(true) - $start) * 1000;
check($actions > 0 && $combatMs < 5000,
    "stageD perf: 40 AI x 200 combat ticks decided in " . round($combatMs) . "ms (" . round($combatMs / 200, 2) . "ms/tick of brain work)");
// Pathfinder under load: 40 routes across a walled grid.
$walkable = [];
for ($x = 0; $x < 40; $x++) { for ($z = 0; $z < 40; $z++) { if (!($x === 20 && $z < 35)) { $walkable["$x:0:$z"] = true; } } }
$start = microtime(true); $routed = 0;
for ($i = 0; $i < 40; $i++) {
    $path = BotPathfinder::findPath($walkable, [1, 0, 1 + $i % 38], [38, 0, 38 - $i % 38]);
    if ($path !== []) { $routed++; }
}
$pathMs = (microtime(true) - $start) * 1000;
check($routed === 40 && $pathMs < 5000,
    "stageD perf: 40 pathfinding routes around walls in " . round($pathMs) . "ms");
// 20-faction strategic cycle: goal + event + diplomacy evaluation.
$names = ["VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall","IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter","SkyReapers","Obsidian","RiftWalkers","CosmicForge","Frostborn","CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge"];
$ids = array_map(static fn($n) => strtolower($n), $names);
$start = microtime(true);
for ($cycle = 0; $cycle < 60; $cycle++) {
    foreach ($ids as $id) {
        $traits = AiFactionPersonality::traits($id);
        AiDecisionEngine::decideGoal(["avg_gear_tier" => 1.5, "at_war" => $cycle % 7 === 0,
            "top_grudge" => 40, "event" => "koth", "war_score" => 0, "vault" => 50000,
            "stockpile_total" => 300, "health_ratio" => 0.9, "members" => 15], $traits, "grind", 300);
        AiEventEngine::chooseEvent(["koth", "envoy", "boss"],
            ["avg_gear_tier" => 1.5, "health_ratio" => 0.9, "events" => []], $traits);
        AiDiplomacyEngine::allianceValue($traits, 10.0, 1, 100.0, 120.0, 0);
    }
}
$decisionMs = (microtime(true) - $start) * 1000;
check($decisionMs < 5000,
    "stageD perf: 60 strategic cycles x 20 factions (goal+event+diplomacy) in " . round($decisionMs) . "ms");

// ---------- Lifecycle: main named factions + cosmic 20 (2026-12-12) ----------
require_once __DIR__ . "/lifecycle-sim.php";
use Network\Core\Factions\AiLifecycleService;
use Network\Core\Gear\CosmicLoadoutService;

check(AiLifecycleService::COSMIC_FACTIONS === ["VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall",
    "IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter","SkyReapers","Obsidian","RiftWalkers",
    "CosmicForge","Frostborn","CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge"],
    "lifecycle: exact 20 cosmic AI faction names preserved");
check(array_keys(AiLifecycleService::NAMED_AI_FACTIONS) === ["Homerton","HollyST","Pembury","LondonFields",
    "Amhurst","BethnalGreen","RR","Kingsmead"]
    && AiLifecycleService::standingRelation("homerton") === "ally"
    && AiLifecycleService::standingRelation("kingsmead") === "enemy"
    && AiLifecycleService::isNamedMain("hoxton"),
    "lifecycle: main named factions exist with standing relations to Hoxton");
$campaignSrc = file_get_contents($root . "/src/Factions/FactionCampaignService.php");
$mainSrc = file_get_contents($root . "/src/Main.php");
check(str_contains($campaignSrc, '"Homerton","HollyST","Pembury","LondonFields","Amhurst","BethnalGreen","RR","Kingsmead"')
    && str_contains($mainSrc, "ensureStandingPlayerFaction")
    && str_contains(file_get_contents($root . "/config.yml"), "standing-factions:"),
    "lifecycle: named factions in campaign roster, Hoxton seeded for owner via config");
check(AiLifecycleService::phaseIndex(1800) === 0 && AiLifecycleService::phaseIndex(7200) === 1
    && AiLifecycleService::phaseIndex(14400) === 2 && AiLifecycleService::phaseIndex(28800) === 3
    && AiLifecycleService::minPhaseForTier("gset") === 2
    && AiLifecycleService::maxUnsoldListings(1800) === 0
    && AiLifecycleService::maxUnsoldListings(90000) === 8,
    "lifecycle: SOTW phase gates (no AH/G-Set manufacture in first hour)");
$blueprint = CosmicLoadoutService::blueprint("tank");
check($blueprint !== null && ($blueprint["armor"]["chestplate"]["overload"] ?? 0) >= 1,
    "lifecycle: CosmicLoadoutService blueprint is the canonical God build target");
// Cosmic progression authority: loot -> XP -> book -> applied -> tier.
use Network\Core\Factions\CosmicProgressionService;
use Network\Core\Factions\AiSocialInitiativeService;
$loot = CosmicProgressionService::lootRoll("envoy", "legendary", 4242, 3);
check(array_filter($loot, static fn($d) => ($d["kind"] ?? "") === "item"
    && !CosmicProgressionService::isCosmicMarketItem((string)$d["item"])) === [],
    "cosmic: envoy loot is cosmic content only");
check(!CosmicProgressionService::isCosmicMarketItem("iron_chestplate")
    && !CosmicProgressionService::isCosmicMarketItem("wood")
    && !CosmicProgressionService::isCosmicMarketItem("diamond")
    && CosmicProgressionService::isCosmicMarketItem("white_scroll")
    && CosmicProgressionService::isCosmicMarketItem("phantom_chestplate"),
    "cosmic: AH classification excludes vanilla, includes cosmic sets/scrolls");
$grind = CosmicProgressionService::spawnerGrind(
    [["type" => "zombie", "level" => 1]], 0.6, 3600, 777);
check($grind["xp"] > 0 && $grind["kills"] > 0
    && CosmicProgressionService::spawnerGrind([], 0.6, 3600, 777)["xp"] === 0,
    "cosmic: spawner grinding earns XP only with installed spawners");
check(CosmicProgressionService::bookCostXp("legendary") === 25000
    && CosmicProgressionService::derivedTier([], "chestplate") === "cosmic"
    && CosmicProgressionService::derivedTier(
        ["a"=>1,"b"=>1,"c"=>1,"d"=>1,"e"=>1,"f"=>1,"g"=>1], "chestplate") === "gset",
    "cosmic: Enchanter prices real; G tier derived from applied enchants");
// Emergent social capability path (no scripted outcome).
$bored = AiLifecycleService::memberRecord(["id"=>"b1","name"=>"Bored","role"=>"attacker",
    "skill"=>0.7,"mood"=>"bored","idle_seconds"=>3600], "hoxton");
check(AiSocialInitiativeService::propose($bored,
        ["aggression"=>0.9,"diplomacy"=>0.6,"caution"=>0.2], ["phase"=>0], 123) !== "warzone_patrol",
    "social pacing: no Warzone gank proposal in first SOTW phase");
$gank = AiSocialInitiativeService::allyCallDecision("gank",
    ["diplomacy"=>0.9,"aggression"=>0.9,"caution"=>0.1], 45.0, 80.0, 2.5, 0.8, 12, 999, 1);
check($gank["come"] === false, "social pacing: ally gank call refused before gear exists");
$disp = AiSocialInitiativeService::lootDisposition(
    ["tier"=>"god","value"=>60000], false, ["greed"=>0.9], 500000, 555);
check(in_array($disp["action"], ["keep","store","ah","sell_back"], true),
    "social: loot disposition decision exists (keep/store/AH/sell-back)");
// Strategic distribution: best fighter beats fresh recruit.
$lc = new AiLifecycleService();
$piece = $lc->registerAcquiredPiece("kingsmead",
    ["kind"=>"piece","set"=>"phantom","slot"=>"chestplate"], "envoy", "envoy_party", 1000);
check($piece["tier"] === "cosmic" && $piece["source"] === "envoy",
    "lifecycle: acquired cosmic piece registered with provenance, bare tier");
$members = [
    AiLifecycleService::memberRecord(["id" => "recruit", "name" => "Recruit", "role" => "attacker",
        "skill" => 0.4, "kills" => 0, "joined_at" => 999], "kingsmead"),
    AiLifecycleService::memberRecord(["id" => "fighter", "name" => "Fighter", "role" => "attacker",
        "skill" => 0.9, "kills" => 12, "joined_at" => 0], "kingsmead"),
];
$choice = AiLifecycleService::distributionChoice($members, $piece, $lc->pieces(), "war", 1000);
check($choice !== null && $choice["member_id"] === "fighter",
    "lifecycle: distribution gives cosmic piece to best fighter, not random recruit (" . ($choice["reason"] ?? "") . ")");
$needMembers = [AiLifecycleService::memberRecord(["id" => "a", "role" => "attacker", "skill" => 0.5], "x")];
check(AiLifecycleService::buyNeed("phantom_chestplate", $needMembers, [])["need"]
    && !AiLifecycleService::buyNeed("iron_chestplate", $needMembers, [])["need"]
    && !AiLifecycleService::buyNeed("wood", $needMembers, [])["need"],
    "lifecycle: AH buying need-based cosmic only (set gap yes, vanilla never)");
// Combat attribution reconciles with member records.
$attackers = $members;
for ($i = 0; $i < 3; $i++) {
    $attackers[] = AiLifecycleService::memberRecord(["id" => "atk$i", "name" => "Atk$i",
        "role" => "attacker", "skill" => 0.85], "kingsmead");
}
$defenders = [
    AiLifecycleService::memberRecord(["id" => "d1", "name" => "Def", "role" => "defender", "skill" => 0.3], "homerton"),
    AiLifecycleService::memberRecord(["id" => "d2", "name" => "Def2", "role" => "defender", "skill" => 0.3], "homerton"),
];
$battle = AiLifecycleService::resolveBattle($attackers, $defenders, $lc->pieces(),
    ["aggression" => 0.95, "caution" => 0.1], ["aggression" => 0.9, "caution" => 0.1],
    2000, 424242, "kingsmead", "homerton");
$memberKills = array_sum(array_column(array_merge($attackers, $defenders), "kills")) - 12; // fighter preset
check($memberKills === count($battle["kills"]) && count($battle["kills"]) > 0
    && array_sum(array_column(array_merge($attackers, $defenders), "deaths")) === count($battle["kills"]),
    "lifecycle: battle kills/deaths attributed to individual members and reconcile");

// Main 7-day scenario.
$simStart = microtime(true);
$sim = lifecycleSimScenario();
$simMs = (microtime(true) - $simStart) * 1000;
check(count($sim["factions"]) === 28 && isset($sim["factions"]["kingsmead"], $sim["factions"]["pembury"],
    $sim["factions"]["voidlegion"], $sim["factions"]["titanforge"]),
    "lifecycle sim: 8 main named + 20 cosmic factions all simulated");
check($sim["conservation_ok"], "lifecycle sim: money conserved exactly (vaults {$sim['vault_sum']} + sinks {$sim['sinks']} - player demand {$sim['player_demand']} = seed {$sim['seed_total']})");
$first = $sim["firsts"];
check($first["cosmic_piece"] !== null && $first["cosmic_piece"]["at"] <= 21600,
    "lifecycle sim: first cosmic set piece from loot early (" . round($first["cosmic_piece"]["at"] / 3600, 1) . "h, {$first['cosmic_piece']['source']})");
check($first["advanced_piece"] === null || $first["advanced_piece"]["at"] >= 21600,
    "lifecycle sim: no advanced G/God piece in first 6h (SOTW arc)");
check($first["gset_piece"] !== null && $first["gset_piece"]["at"] <= 432000,
    "lifecycle sim: first G-Set piece built on cosmic set by day 5 (" . round(($first["gset_piece"]["at"] ?? 0) / 3600, 1) . "h)");
check($first["warzone_war"] === null || $first["warzone_war"]["at"] >= 43200,
    "lifecycle sim: no emergent gank war before 12h — gear first");
check($first["ah_listing"] !== null && $first["ah_listing"]["at"] > 3600
    && count($sim["listings"]) < 1000 && count($sim["listings"]) > 50,
    "lifecycle sim: AH quiet early, " . count($sim["listings"]) . " listings/7d (cap is maximum, not target), first at " . round($first["ah_listing"]["at"] / 3600, 1) . "h");
$sales = count(array_filter($sim["listings"], static fn($l) => $l["status"] === "sold"));
check($sales > 20, "lifecycle sim: legitimate AH sales with need-based buying ($sales sales)");
check($sim["hoxton_raids"] > 0 && $sim["ally_help"] > 0 && $sim["intel_shares"] > 0,
    "lifecycle sim: enemy main factions raid Hoxton ({$sim['hoxton_raids']}), allies help defend ({$sim['ally_help']}) and share intel ({$sim['intel_shares']})");
$totalKills = 0; $memberKillSum = 0;
foreach ($sim["factions"] as $f) {
    $totalKills += (int)($f["totals"]["kills"] ?? 0);
    foreach ($f["members"] as $m) { $memberKillSum += (int)($m["kills"] ?? 0); }
}
check($totalKills > 0 && $memberKillSum >= $totalKills,
    "lifecycle sim: faction kill totals reconcile with individual member records ($totalKills faction, $memberKillSum member)");
$cp1 = $sim["checkpoints"][3600]; $cpFinal = $sim["checkpoints"]["final"];
$tier1 = array_sum(array_column($cp1, "avg_tier")) / count($cp1);
$tier7 = array_sum(array_column($cpFinal, "avg_tier")) / count($cpFinal);
check($tier7 > $tier1, "lifecycle sim: cosmic gear progression over 7 days (avg tier " . round($tier1, 2) . " at 1h -> " . round($tier7, 2) . " day 7)");
$ledgerOk = true;
foreach ($sim["factions"] as $id => $f) {
    if (!$sim["ledger"]->reconcile($id, $f["stock"])["ok"]) { $ledgerOk = false; echo "ledger mismatch $id\n"; }
}
check($ledgerOk, "lifecycle sim: every stockpile reconciles with provenance ledger");
$report = lifecycleSimReport($sim);
$reportOk = true;
foreach (AiLifecycleService::allAiFactionNames() as $name) {
    if (!str_contains($report, $name)) { $reportOk = false; echo "report missing $name\n"; }
}
for ($d = 1; $d <= 7; $d++) { if (!str_contains($report, "## Day $d")) { $reportOk = false; } }
check($reportOk, "lifecycle sim: report covers every day and every faction (main first)");
if (getenv("SIM_REPORT") === "1") {
    file_put_contents($root . "/docs/SIM-7DAY-REPORT-2026-12-12.md", $report);
    echo "report written\n";
}
echo "lifecycle sim: 7 days, 28 factions in " . round($simMs) . "ms wall; listings " . count($sim["listings"])
    . ", sales $sales, battles " . count($sim["battles"]) . ", betrayals {$sim['betrayals']}\n";

// Scenario variants (coarse steps): divergence must be real.
$wealthy = lifecycleSimScenario(["coarse" => true, "seed_boost" => ["kingsmead" => 120000]]);
$struggling = lifecycleSimScenario(["coarse" => true,
    "shock" => ["pembury", 172800, 0.25, 8]]);
check($wealthy["conservation_ok"] && $struggling["conservation_ok"],
    "lifecycle scenarios: money conserved in wealthy/struggling variants");
check($wealthy["checkpoints"]["final"]["kingsmead"]["net_worth"]
    > $sim["checkpoints"]["final"]["kingsmead"]["net_worth"],
    "lifecycle scenarios: wealthy-aggressive Kingsmead ends ahead of main run");
check($struggling["checkpoints"]["final"]["pembury"]["net_worth"]
    < $sim["checkpoints"]["final"]["pembury"]["net_worth"],
    "lifecycle scenarios: shocked/struggling Pembury ends behind main run (no day-3 handout)");
$halved = lifecycleSimScenario(["coarse" => true, "roster_scale" => ["voidlegion" => 0.5]]);
check($halved["checkpoints"][86400]["voidlegion"]["members"]
        < $wealthy["checkpoints"][86400]["voidlegion"]["members"]
    && $halved["checkpoints"]["final"]["voidlegion"]["net_worth"]
        !== $wealthy["checkpoints"]["final"]["voidlegion"]["net_worth"],
    "lifecycle scenarios: roster-halved faction trajectory differs from dominant roster");

// ---------- Economy/betrayal/trust/pathfinding checks (2026-12-12) ----------
$sg2 = new SocialGraphService("$tmp/demand.json");
$sg2->setRecordedPrice("Diamond Sword", 750);
check($sg2->recordedPrice("diamond_sword") === 750,
    "economy: market keys normalised (Diamond Sword == diamond_sword)");
$sg2->recordSale("diamond_sword", 600, 50000, $t0, "player");
$afterDown = $sg2->recordedPrice("diamond_sword");
check($afterDown < 750 && $afterDown > 600,
    "economy: recorded price moves toward a lower sale by EMA, not a one-way ratchet to it ($afterDown)");
$sg2->recordSale("diamond_sword", 900, 50000, $t0 + 3600, "player");
check($sg2->recordedPrice("diamond_sword") > $afterDown,
    "economy: recorded price also rises toward a higher sale (two-way learning)");
check($sg2->demandIndex("diamond_sword", $t0 + 3600) >= 1.9
    && $sg2->demandIndex("diamond_sword", $t0 + 3600 + 86400 * 12) < 0.2,
    "economy: player demand registers and decays over days");
check($sg2->demandAdjustedPrice("diamond_sword", 750, $t0 + 3600) > 750
    && $sg2->demandAdjustedPrice("never_sold_item", 750, $t0) < 750,
    "economy: hot items ask more, cold items discount");
check(AiProductionService::recipeMarginScore("forge_sword", [], []) === -INF,
    "economy: vanilla recipe margin retired");
check(AiProductionService::keepOrSell("white_scroll", 0, 2.0, 4.0, 520, 500, 2.0) === "sell"
    && AiProductionService::keepOrSell("white_scroll", 0, 2.0, 4.0, 520, 500, 0.0) === "keep"
    && AiProductionService::keepOrSell("white_scroll", 0, 1.0, 4.0, 520, 500, 2.0) === "keep",
    "economy: sell cosmic surplus into real demand; keep when cold or under-geared");

// Betrayal: deteriorated + incentive + risk => betray; stable => never.
$snake = ["betrayal_willingness" => 0.85, "loyalty" => 0.2, "caution" => 0.3];
$loyal = ["betrayal_willingness" => 0.15, "loyalty" => 0.85, "caution" => 0.7];
check(AiDiplomacyEngine::abandonDecision($snake, -5.0, 85, 200000,
    ["opinion" => -40.0, "shared_enemies" => 0, "alliance_age_days" => 1.0,
     "their_betrayals" => 1, "desperation" => 0.8, "ally_strength_ratio" => 0.5])["action"] === "betray",
    "betrayal: deteriorated relationship + loot + weak ally + desperation => betray");
check(AiDiplomacyEngine::abandonDecision($snake, 45.0, 85, 500000,
    ["opinion" => 40.0, "shared_enemies" => 2, "alliance_age_days" => 10.0,
     "their_betrayals" => 0, "desperation" => 0.0, "ally_strength_ratio" => 0.5])["action"] === "support",
    "betrayal: contented alliance is never betrayed for loot alone");
check(AiDiplomacyEngine::abandonDecision($loyal, -5.0, 85, 200000,
    ["opinion" => -40.0, "shared_enemies" => 0, "alliance_age_days" => 1.0,
     "their_betrayals" => 1, "desperation" => 0.8, "ally_strength_ratio" => 0.5])["action"] !== "betray",
    "betrayal: loyal personality does not betray under the same pressure");
check(AiDiplomacyEngine::abandonDecision($snake, 0.0, 20, 0,
    ["opinion" => 0.0, "shared_enemies" => 1, "alliance_age_days" => 5.0,
     "their_betrayals" => 0, "desperation" => 0.0, "ally_strength_ratio" => 1.4])["action"] !== "betray",
    "betrayal: strong ally (retaliation risk) + no loot + shared enemy => no betrayal");

// Trust tiers completed.
check(FactionTrustRules::canOpen(1, "Red Shulker Box") && FactionTrustRules::canOpen(1, "Hopper")
    && FactionTrustRules::canOpen(1, "Furnace") && !FactionTrustRules::canOpen(1, "Trapped Chest")
    && FactionTrustRules::requiredTier("Ender Chest") === null,
    "trust: shulker/hopper/furnace tier 1, vault tier 2, ender chest personal");
check(FactionTrustRules::tierOf(["tier" => 2, "expires_at" => $t0 - 1], $t0) === 0
    && FactionTrustRules::tierOf(["tier" => 1, "expires_at" => $t0 + 3600], $t0) === 1,
    "trust: expired grant grants nothing, live grant keeps tier");

// Pathfinding budget.
PathfindingBudget::resetStats();
PathfindingBudget::beginTick(100, 20.0);
$acquired = 0;
for ($i = 0; $i < 20; $i++) { if (PathfindingBudget::tryAcquire()) { $acquired++; } }
check($acquired === PathfindingBudget::MAX_ROUTES_PER_TICK
    && PathfindingBudget::stats()["deferred"] === 20 - $acquired,
    "pathfinding: per-tick route cap holds, deferrals counted ($acquired routes)");
PathfindingBudget::beginTick(101, 12.0);
check(PathfindingBudget::budgetMs() === PathfindingBudget::BUDGET_MS_PER_TICK / 2,
    "pathfinding: budget halves under TPS pressure instead of cutting AI decisions");
PathfindingBudget::resetStats();

check(count($sim["daily_snap"]) >= 7,
    "stageD sim: daily snapshots recorded (" . count($sim["daily_snap"]) . " snapshots)");
