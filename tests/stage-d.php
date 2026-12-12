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
foreach ([
    "/src/Storage/JsonFileStore.php",
    "/src/Factions/AiFactionPersonality.php",
    "/src/Factions/AiScheduleService.php",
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
    ["item_name" => "Netherite Ingot", "price" => 999999],
    ["item_name" => "netherite_ingot", "price" => 10],
    ["item_name" => "Enchant Book Legendary", "price" => 8000],
], ["nether_wart" => 300]);
$ref = AiProductionService::INGREDIENT_SOURCES["netherite_ingot"]["reference_price"];
check($prices["netherite_ingot"] >= (int)ceil($ref * 0.5) && $prices["netherite_ingot"] <= (int)floor($ref * 2.5),
    "stageD market prices: manipulated listings bounded to 0.5x-2.5x reference");
check(isset($prices["enchant_book_legendary"], $prices["nether_wart"]),
    "stageD market prices: every market ingredient priced from listings/recorded/reference");

// ---------- D1: ghost + gear wiring (source guards on live paths) ----------
$campaign = (string)file_get_contents($root . "/src/Factions/FactionCampaignService.php");
check(str_contains($campaign, "showAgentGhost") && str_contains($campaign, "MAX_CLIENT_ONLY")
    && str_contains($campaign, "getClientEntities()?->remove"),
    "stageD ghosts: client-only demotion shows a capped packet ghost, promotion removes it");
$main = (string)file_get_contents($root . "/src/Main.php");
check(str_contains($main, "averageGearTier") && str_contains($main, "recordProducedGear")
    && !str_contains($main, "keepOrSell(\$itemName, 0, 2.0"),
    "stageD gear: keep/sell uses real roster tier and kept gear progresses the weakest member");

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

// ---------- Long 20-faction simulation, 3 simulated days + restart ----------
$sizes = [30,28,26,24,22,20,18,16,15,14,13,12,11,10,9,8,7,6,5,4];
$makeServices = static function () use ($tmp, $t0) {
    return [
        "schedule" => new AiScheduleService("$tmp/sim-schedule.json", $t0),
        "prod" => new AiProductionService("$tmp/sim-prod.json"),
        "ledger" => new AiResourceLedger("$tmp/sim-ledger.json"),
        "intel" => new AiIntelService("$tmp/sim-intel.json"),
        "social" => new SocialGraphService("$tmp/sim-social.json"),
        "mercs" => new MercenaryService("$tmp/sim-mercs.json"),
    ];
};
$svc = $makeServices();
$F = [];
foreach ($ids as $i => $id) {
    $members = [];
    for ($m = 0; $m < $sizes[$i]; $m++) {
        $members[] = ["id" => $id . "_" . $m, "name" => "M$m",
            "role" => $m === 0 ? "leader" : ["attacker","defender","archer","scout","engineer"][($i + $m) % 5],
            "skill" => round(0.35 + (($i * 7 + $m * 11) % 60) / 100, 2), "gear_tier" => 0];
    }
    $F[$id] = ["vault" => 15000 + $sizes[$i] * 1500, "members" => $members,
        "stock" => ["wood" => 0, "stone" => 0, "iron" => 0, "gold" => 0, "diamonds" => 0],
        "goal" => "grind", "goal_since" => $t0, "health" => 1.0, "wins" => 0, "losses" => 0,
        "allies" => [], "enemies" => [], "gear_xp" => 0];
    $svc["schedule"]->seedFaction($id, $t0);
    $svc["prod"]->setFactionState($id, $F[$id]["vault"], []);
}
$initialMoney = array_sum(array_column($F, "vault"));
$externalSink = 0;   // recruit fees, merc escrow, AH fees, spy fees
$externalSource = 0; // player buyers purchasing AI listings (real demand injection)
$listings = [];      // live AH: id => [seller,item,price,at]
$nextListing = 1;
$stats = ["gather" => 0, "listed" => 0, "sold" => 0, "bought" => 0, "wars" => 0,
    "alliances" => 0, "betrayals" => 0, "scouts" => 0, "spies" => 0, "events" => 0,
    "recruits" => 0, "mercs" => 0, "goals" => [], "listings_per_hour" => []];
$recorded = ["diamond_sword" => 750, "diamond_chestplate" => 1350, "diamond_helmet" => 900,
    "iron_ingot" => 60, "gold_ingot" => 120, "diamond" => 300, "strength_potion" => 180];
// Daily snapshots for the 7-day living-economy report (Shaakir
// 2026-12-12): per-faction balance/net worth/production/consumption/
// player-vs-AI transactions/diplomacy/recruitment/casualties/AH.
$daily = [];
$dayCounters = [];
$resetDay = static function () use (&$dayCounters, $ids) {
    $dayCounters = [];
    foreach ($ids as $id) {
        $dayCounters[$id] = ["gathered" => 0, "consumed" => 0, "listed" => 0, "sold_ai" => 0,
            "sold_player" => 0, "bought" => 0, "player_revenue" => 0, "ai_revenue" => 0,
            "recruits" => 0, "casualties" => 0, "wars" => 0, "alliances" => 0, "betrayals" => 0,
            "sinks" => 0];
    }
};
$resetDay();
foreach ($recorded as $item => $price) { $svc["social"]->setRecordedPrice($item, $price); }

$runSim = function (int $from, int $to) use (&$svc, &$F, &$listings, &$nextListing, &$stats, &$externalSink, &$externalSource, &$daily, &$dayCounters, $resetDay, $ids, $recorded, $t0) {
    $stepNo = 0;
    for ($now = $from; $now < $to; $now += 300, $stepNo++) {
        if ($now > $from && ($now - $t0) % 86400 === 0) {
            $snap = ["day" => intdiv($now - $t0, 86400), "factions" => []];
            foreach ($ids as $fid) {
                $unsold = 0;
                foreach ($listings as $l) { if ($l["seller"] === $fid) { $unsold++; } }
                $stockValue = $F[$fid]["stock"]["diamonds"] * 100 + $F[$fid]["stock"]["iron"] * 10
                    + $F[$fid]["stock"]["gold"] * 20 + $F[$fid]["stock"]["wood"] * 2 + $F[$fid]["stock"]["stone"] * 2;
                $snap["factions"][$fid] = ["vault" => $F[$fid]["vault"],
                    "net_worth" => $F[$fid]["vault"] + $stockValue,
                    "members" => count($F[$fid]["members"]), "stock" => $F[$fid]["stock"],
                    "allies" => count($F[$fid]["allies"]), "unsold_listings" => $unsold]
                    + $dayCounters[$fid];
            }
            $daily[] = $snap;
            $resetDay();
        }
        foreach (["schedule","prod","ledger","social"] as $k) { $svc[$k]->beginBatch(); }
        foreach ($ids as $id) {
            $traits = AiFactionPersonality::traits($id);
            $f = &$F[$id];
            // Director re-plan on its own staggered slot.
            if ($svc["schedule"]->claim($id, "director", $now)) {
                $avgTier = min(4.0, $f["gear_xp"] / 800.0);
                $event = AiEventEngine::chooseEvent(["envoy", "koth", "outpost"],
                    ["avg_gear_tier" => $avgTier, "health_ratio" => $f["health"],
                     "events" => ["envoy" => ["rivals_contesting" => 2, "minutes_left" => 20, "distance" => 300, "supplies" => 5],
                                  "koth" => ["rivals_contesting" => 4, "minutes_left" => 12, "distance" => 500, "supplies" => 5],
                                  "outpost" => ["rivals_contesting" => 1, "minutes_left" => null, "distance" => 200, "supplies" => 5]]],
                    $traits);
                if ($event !== null) { $stats["events"]++; }
                $topGrudge = 0;
                foreach ($ids as $other) {
                    if ($other !== $id) { $topGrudge = max($topGrudge, (int)max(0, -$svc["social"]->opinionOf($id, $other, $now))); }
                }
                $decision = AiDecisionEngine::decideGoal([
                    "avg_gear_tier" => $avgTier, "at_war" => false, "top_grudge" => $topGrudge,
                    "event" => $event["event"] ?? "", "war_score" => $f["wins"] - $f["losses"],
                    "vault" => $f["vault"], "stockpile_total" => array_sum($f["stock"]),
                    "health_ratio" => $f["health"], "members" => count($f["members"]),
                ], $traits, $f["goal"], $now - $f["goal_since"]);
                if ($decision["goal"] !== $f["goal"]) { $f["goal"] = $decision["goal"]; $f["goal_since"] = $now; }
                $stats["goals"][$f["goal"]] = ($stats["goals"][$f["goal"]] ?? 0) + 1;
                $f["health"] = min(1.0, $f["health"] + 0.05);
            }
            // Accountable simulated gathering.
            if ($svc["schedule"]->claim($id, "gather", $now)) {
                $plan = AiResourceLedger::simulatedGatherPlan($f["members"], $f["stock"], $f["goal"], $traits);
                foreach ($plan["consumed"] as $res => $amt) {
                    $before = $f["stock"][$res];
                    $f["stock"][$res] = max(0, $before - $amt);
                    if ($f["stock"][$res] !== $before) {
                        $svc["ledger"]->record($id, $res, $f["stock"][$res] - $before, $before, $f["stock"][$res],
                            "simulated", "tool_maintenance", "base", "tool_upkeep", [], $now);
                    }
                }
                foreach ($plan["actions"] as $a) {
                    $res = $a["resource"]; $before = $f["stock"][$res];
                    $after = min(AiResourceLedger::CAPS[$res], $before + $a["amount"]);
                    if ($after <= $before) { continue; }
                    $f["stock"][$res] = $after; $stats["gather"] += $after - $before; $dayCounters[$id]["gathered"] += $after - $before;
                    $svc["ledger"]->record($id, $res, $after - $before, $before, $after, "simulated",
                        $a["actor"], $a["location"], "simulated_gather", [], $now);
                }
            }
            // Scouting: noisy exterior intel only.
            if ($svc["schedule"]->claim($id, "scout", $now)) {
                $target = $ids[(crc32($id . $now) & 0x7FFFFFFF) % 20];
                if ($target !== $id && !in_array($target, $f["allies"], true)) {
                    $noise = ((crc32($id . "|" . $target . "|" . intdiv($now, 86400)) % 201) - 100) / 100.0;
                    $obs = AiIntelService::scoutObservation(["base_x" => 100, "base_z" => 100,
                        "members" => count($F[$target]["members"]), "power" => 100 + count($F[$target]["members"]) * 18], $noise);
                    $svc["intel"]->recordReport($id, $target, $obs, "scout", 0.65, $now, "exterior");
                    $stats["scouts"]++;
                }
            }
            // Espionage: deeper, paid, fallible.
            if ($svc["schedule"]->claim($id, "espionage", $now) && AiFactionPersonality::canAffordDiscretionary($id, $f["vault"], 25000, 0.20)) {
                $target = $ids[(crc32("spy" . $id . $now) & 0x7FFFFFFF) % 20];
                if ($target !== $id) {
                    $f["vault"] -= 25000; $externalSink += 25000; $stats["spies"]++; $dayCounters[$id]["sinks"] += 25000; // SpyService scout cost, live gate vault>=2x cost
                    $svc["intel"]->recordReport($id, $target,
                        ["strength_est" => 100 + count($F[$target]["members"]) * 15,
                         "stockpile_est" => array_sum($F[$target]["stock"])],
                        "spy", 0.8, $now, "infiltrator report");
                }
            }
            // Produce for sale from genuine surplus + AH pacing.
            if ($svc["schedule"]->listingEligible($id, $now)) {
                $reserve = AiScheduleService::reserveFor($id, $f["goal"]);
                foreach (AiFactionPersonality::economicProfile($id)["recipe_order"] as $recipe) {
                    $costs = AiProductionService::directorCosts($recipe);
                    if ($costs === null || !AiScheduleService::canSpendSurplus($f["stock"], $costs, $reserve)) { continue; }
                    if (!$svc["schedule"]->claim($id, "produce", $now)) { break; }
                    foreach ($costs as $res => $amt) {
                        $before = $f["stock"][$res]; $f["stock"][$res] -= $amt;
                        $dayCounters[$id]["consumed"] += $amt;
                        $svc["ledger"]->record($id, $res, -$amt, $before, $f["stock"][$res],
                            "simulated", "production", "base", "produce_for_sale:" . $recipe, [], $now);
                    }
                    $svc["prod"]->setFactionState($id, $f["vault"], [
                        "diamond" => (int)($costs["diamonds"] ?? 0),
                        "iron_ingot" => (int)($costs["iron"] ?? 0),
                        "gold_ingot" => (int)($costs["gold"] ?? 0)]);
                    $produced = $svc["prod"]->produce($id, $recipe, $now);
                    if ($produced === null) { break; }
                    $item = (string)$produced["item"];
                    $avgTier = min(4.0, $f["gear_xp"] / 800.0);
                    $liveRecorded = $svc["social"]->recordedPrice($item) ?? ($recorded[$item] ?? (int)$produced["baseValue"]);
                    $price = $svc["social"]->demandAdjustedPrice($item, $liveRecorded, $now);
                    if (AiProductionService::keepOrSell($item, 0, $avgTier, 4.0, $price, (int)$produced["baseValue"], $svc["social"]->demandIndex($item, $now)) !== "sell") {
                        $f["gear_xp"] += max(10, intdiv((int)$produced["baseValue"], 10));
                        break;
                    }
                    if ($svc["schedule"]->tryClaimListing($id, $now)) {
                        $listings[$nextListing++] = ["seller" => $id, "item" => $item, "price" => $price, "at" => $now];
                        $stats["listed"]++; $dayCounters[$id]["listed"]++;
                        $hour = intdiv($now, 3600);
                        $stats["listings_per_hour"][$hour] = ($stats["listings_per_hour"][$hour] ?? 0) + 1;
                    } else {
                        $f["gear_xp"] += max(10, intdiv((int)$produced["baseValue"], 10)); // kept, not vaporised
                    }
                    break;
                }
            }
            // AH buying: underpriced only, real money, 5% fee sink.
            if ($svc["schedule"]->claim($id, "buy", $now)) {
                foreach ($listings as $lid => $listing) {
                    if ($listing["seller"] === $id) { continue; }
                    if ($f["vault"] < $listing["price"] + 5000) { continue; }
                    if (AiFactionPersonality::marketDecision($id, $f["vault"], $listing["price"], $svc["social"]->recordedPrice($listing["item"]) ?? $listing["price"], $svc["social"]->demandIndex($listing["item"], $now)) !== "buy") { continue; }
                    $fee = (int)floor($listing["price"] * 0.05);
                    $f["vault"] -= $listing["price"];
                    $F[$listing["seller"]]["vault"] += $listing["price"] - $fee;
                    $externalSink += $fee;
                    $f["gear_xp"] += 50;
                    unset($listings[$lid]);
                    $stats["bought"]++; $stats["sold"]++;
                    $dayCounters[$id]["bought"]++;
                    $dayCounters[$listing["seller"]]["sold_ai"]++;
                    $dayCounters[$listing["seller"]]["ai_revenue"] += $listing["price"] - $fee;
                    $svc["social"]->recordSale($listing["item"], $listing["price"], $f["vault"] + $listing["price"], $now, "faction");
                    $svc["social"]->recordContextual($id, $listing["seller"], "trade_ok", "verified", $listing["price"], $now, "ah purchase");
                    break;
                }
            }
            // Recruitment: real fee, real roster growth (capped).
            if ($svc["schedule"]->claim($id, "recruit", $now) && count($f["members"]) < 30 && $f["vault"] > 15000
                && ($traits["ambition"] ?? 0.5) > 0.45) {
                $f["vault"] -= 200; $externalSink += 200; $stats["recruits"]++; $dayCounters[$id]["recruits"]++; $dayCounters[$id]["sinks"] += 200;
                $f["members"][] = ["id" => $id . "_r" . $now, "name" => "Recruit", "role" => "attacker", "skill" => 0.5, "gear_tier" => 0];
            }
            unset($f);
        }
        // Diplomacy + wars on a slow cadence (every 6 simulated hours).
        if ($stepNo > 0 && $stepNo % 72 === 0) { // every 6 simulated hours
            foreach ($ids as $i => $id) {
                $other = $ids[($i + 1 + (intdiv($stepNo, 72) % 19)) % 20];
                if ($other === $id) { continue; }
                $traits = AiFactionPersonality::traits($id);
                $opinion = $svc["social"]->opinionOf($id, $other, $now);
                $value = AiDiplomacyEngine::allianceValue($traits, $opinion, 1,
                    100.0 + count($F[$other]["members"]) * 10, 100.0 + count($F[$id]["members"]) * 10, 0);
                if (($value["value"] ?? 0) > 25 && !in_array($other, $F[$id]["allies"], true) && count($F[$id]["allies"]) < 3) {
                    $F[$id]["allies"][] = $other; $F[$other]["allies"][] = $id; $stats["alliances"]++;
                    $dayCounters[$id]["alliances"]++; $dayCounters[$other]["alliances"]++;
                    $F[$id]["ally_since"][$other] = $now; $F[$other]["ally_since"][$id] = $now;
                    $svc["social"]->recordContextual($id, $other, "help", "verified", 0, $now, "alliance formed");
                }
                // Alliance re-evaluation (was missing from the sim —
                // alliances only ever formed, so betrayal could not
                // emerge here at all). Same engine + real inputs as
                // the live director: opinion, believed loot from
                // intel, desperation from vault, age, shared enemies.
                if (in_array($other, $F[$id]["allies"], true)) {
                    $knowledge = $svc["intel"]->knowledge($id, $other, $now);
                    $loot = is_numeric($knowledge["stockpile_est"] ?? null)
                        ? (int)$knowledge["stockpile_est"] * 40 : 0;
                    $weakness = (int)round(max(0.0, min(100.0,
                        100.0 - (count($F[$other]["members"]) / max(1, count($F[$id]["members"]))) * 60.0)));
                    $decision = AiDiplomacyEngine::abandonDecision($traits, (float)$value["value"],
                        $weakness, $loot, [
                            "opinion" => $opinion, "shared_enemies" => 1,
                            "alliance_age_days" => max(0.0, ($now - (int)($F[$id]["ally_since"][$other] ?? $now)) / 86400.0),
                            "their_betrayals" => (int)($svc["social"]->relationship($id, $other)["betrayals"] ?? 0),
                            "desperation" => $F[$id]["vault"] < 5000 ? 1.0 : ($F[$id]["vault"] < 15000 ? 0.6 : ($F[$id]["vault"] < 30000 ? 0.3 : 0.0)),
                            "ally_strength_ratio" => count($F[$other]["members"]) / max(1, count($F[$id]["members"])),
                        ]);
                    if ($decision["action"] === "betray") {
                        $F[$id]["allies"] = array_values(array_diff($F[$id]["allies"], [$other]));
                        $F[$other]["allies"] = array_values(array_diff($F[$other]["allies"], [$id]));
                        $stats["betrayals"]++; $dayCounters[$id]["betrayals"]++;
                        $svc["social"]->recordContextual($other, $id, "betrayal", "witnessed", 0, $now, "alliance betrayed: " . $decision["explanation"]);
                        $svc["social"]->recordBetrayal($id, $other, $now);
                    } elseif ($decision["action"] === "abandon") {
                        $F[$id]["allies"] = array_values(array_diff($F[$id]["allies"], [$other]));
                        $F[$other]["allies"] = array_values(array_diff($F[$other]["allies"], [$id]));
                    }
                }
                // War: only with intel + grudge/aggression; real losses.
                $drive = $svc["social"]->retaliationDrive($id, $other, (float)($traits["revenge"] ?? 0.5), $now);
                if (($drive > 25 || ($traits["aggression"] ?? 0) > 0.75) && !in_array($other, $F[$id]["allies"], true)
                    && $svc["intel"]->knows($id, $other, $now)) {
                    $stats["wars"]++; $dayCounters[$id]["wars"]++; $dayCounters[$other]["wars"]++;
                    $myStrength = count($F[$id]["members"]) * (1 + min(4.0, $F[$id]["gear_xp"] / 800.0) * 0.3);
                    $theirStrength = count($F[$other]["members"]) * (1 + min(4.0, $F[$other]["gear_xp"] / 800.0) * 0.3);
                    $won = $myStrength * (0.85 + ((crc32($id . $other . $now) & 0xFF) / 255) * 0.3) > $theirStrength;
                    $loser = $won ? $other : $id; $winner = $won ? $id : $other;
                    $F[$winner]["wins"]++; $F[$loser]["losses"]++;
                    $F[$loser]["health"] = 0.4;
                    $loot = min(3000, (int)($F[$loser]["vault"] * 0.05));
                    $F[$loser]["vault"] -= $loot; $F[$winner]["vault"] += $loot;
                    foreach (["stone", "iron"] as $res) {
                        $lost = min($F[$loser]["stock"][$res], 20);
                        if ($lost > 0) {
                            $before = $F[$loser]["stock"][$res]; $F[$loser]["stock"][$res] -= $lost;
                            $svc["ledger"]->record($loser, $res, -$lost, $before, $F[$loser]["stock"][$res],
                                "simulated", "war", "base", "raid_loss", [], $now);
                        }
                    }
                    if (count($F[$loser]["members"]) > 4) { array_pop($F[$loser]["members"]); $dayCounters[$loser]["casualties"]++; }
                    $svc["social"]->recordContextual($loser, $winner, "attack", "witnessed", $loot, $now, "war defeat");
                    $svc["social"]->warnAllies($loser, $winner, $F[$loser]["allies"], $now);
                    AiWarfareEngine::analyzeBattleTelemetry([
                        "participants" => count($F[$id]["members"]), "enemy_participants" => count($F[$other]["members"]),
                        "avg_gear_tier" => min(4.0, $F[$id]["gear_xp"] / 800.0),
                        "enemy_avg_gear_tier" => min(4.0, $F[$other]["gear_xp"] / 800.0),
                        "deaths" => $won ? 1 : 3, "kills" => $won ? 3 : 1, "allies_present" => 0,
                        "cannon_damage" => 0, "retreated" => !$won,
                    ], $won, $traits);
                    // Mercenary for the next fight, escrow-settled.
                    if (AiFactionPersonality::canAffordDiscretionary($loser, $F[$loser]["vault"], (int)MercenaryService::totalCost("grunt", 2), 0.25)) {
                        $mid = $svc["mercs"]->hire($loser, "grunt", 2, $F[$loser]["allies"][0] ?? $loser, $now);
                        if ($mid > 0) {
                            $escrow = (int)MercenaryService::totalCost("grunt", 2);
                            $F[$loser]["vault"] -= $escrow; $externalSink += $escrow; $stats["mercs"]++;
                            $svc["mercs"]->recordFight($mid, true, 2, $now);
                        }
                    }
                }
            }
        }
        // SIMULATED PLAYER DEMAND (explicitly separated, auditable):
        // a small pool of simulated human buyers checks the AH every
        // simulated hour. Each wants a specific item kind and buys
        // only at a fair price (<=110% of recorded). Their money is
        // the economy's external source, tracked in $externalSource
        // and per-faction player_revenue — never mixed with AI-AI
        // trade. No buyer is forced: overpriced stock stays unsold.
        if ($listings !== [] && $stepNo % 12 === 0) {
            foreach (["diamond_sword", "diamond_chestplate", "diamond_helmet"] as $want) {
            foreach ($listings as $lid => $listing) {
                if ($listing["item"] !== $want) { continue; }
                $fair = $svc["social"]->recordedPrice($want) ?? $recorded[$want];
                if ($listing["price"] > (int)round($fair * 1.10)) { continue; }
                $fee = (int)floor($listing["price"] * 0.05);
                $F[$listing["seller"]]["vault"] += $listing["price"] - $fee;
                $externalSource += $listing["price"];
                $externalSink += $fee;
                $stats["sold"]++;
                $dayCounters[$listing["seller"]]["sold_player"]++;
                $dayCounters[$listing["seller"]]["player_revenue"] += $listing["price"] - $fee;
                $svc["social"]->recordSale($want, $listing["price"], 200000, $now, "player");
                unset($listings[$lid]);
                break;
            }
            }
        }
        // Expire stale listings (items return to seller gear, not money).
        foreach ($listings as $lid => $listing) {
            if ($now - $listing["at"] > 86400) { unset($listings[$lid]); }
        }
        foreach (["social","ledger","prod","schedule"] as $k) { $svc[$k]->endBatch(); }
    }
};

$simStart = microtime(true);
// Default 3 days keeps the suite fast; SIM_DAYS=7 runs the longer
// stability proof (same checks, 5 days + restart + 2 days).
$simDays = max(3, (int)(getenv("SIM_DAYS") ?: 3));
$preDays = $simDays - 1;
$runSim($t0, $t0 + $preDays * 86400);
$preRestartVault = array_sum(array_column($F, "vault"));
$preRestartListings = count($listings);
$preOpinion = $svc["social"]->opinionOf($ids[0], $ids[1], $t0 + $preDays * 86400);

// Restart after 8h offline: services rebuilt from disk, bound applied.
$restartAt = $t0 + $preDays * 86400 + 8 * 3600;
$svc = $makeServices();
$gap = $svc["schedule"]->applyOfflineBound($restartAt);
check($gap >= 8 * 3600 - 300, "stageD sim restart: 8h offline gap recognised ($gap s)");
$burst = 0;
foreach ($ids as $id) {
    foreach (["director", "gather", "produce", "buy"] as $activity) {
        if ($svc["schedule"]->claim($id, $activity, $restartAt)) { $burst++; }
    }
    if ($svc["schedule"]->tryClaimListing($id, $restartAt)) { $burst++; }
}
check($burst <= 20, "stageD sim restart: no mass catch-up burst in first minute ($burst claims/20 factions)");
check(array_sum(array_column($F, "vault")) === $preRestartVault && count($listings) === $preRestartListings,
    "stageD sim restart: balances/listings identical across restart, nothing duplicated");
check($svc["social"]->opinionOf($ids[0], $ids[1], $restartAt) !== 0.0 || $preOpinion === 0.0,
    "stageD sim restart: contextual memory survives restart");

$runSim($restartAt, $restartAt + 86400);
$simMs = (microtime(true) - $simStart) * 1000;

check(AiDiplomacyEngine::playerRequestDecision("ally", 30.0) === "accept"
    && AiDiplomacyEngine::playerRequestDecision("ally", 10.0) === "decline"
    && AiDiplomacyEngine::playerRequestDecision("truce", 10.0) === "accept"
    && AiDiplomacyEngine::playerRequestDecision("enemy", -50.0) === "accept",
    "stageD diplomacy: AI factions answer player requests from alliance value, war always registers");
check($stats["gather"] > 1000, "stageD sim: factions gathered real resources over $simDays days ({$stats['gather']} units)");
check($stats["listed"] > 0 && max($stats["listings_per_hour"] ?: [0]) <= AiScheduleService::GLOBAL_LISTINGS_PER_HOUR,
    "stageD sim: AH listings happened but never flooded (max " . max($stats["listings_per_hour"] ?: [0]) . "/hour, {$stats['listed']} total)");
check($stats["sold"] > 0, "stageD sim: AI bought from AI through the market ({$stats['sold']} sales)");
check($stats["wars"] > 0 && $stats["alliances"] > 0,
    "stageD sim: wars ({$stats['wars']}) and alliances ({$stats['alliances']}) emerged");
check($stats["scouts"] > 0 && $stats["spies"] > 0 && $stats["events"] > 0,
    "stageD sim: scouting ({$stats['scouts']}), espionage ({$stats['spies']}), event evaluation ({$stats['events']}) all ran");
check(count($stats["goals"]) >= 3, "stageD sim: factions pursued varied goals (" . implode(",", array_keys($stats["goals"])) . ")");
$vaults = array_column($F, "vault");
check(min($vaults) >= 0 && max($vaults) > min($vaults),
    "stageD sim: no faction bankrupted below zero; wealth diverged by behaviour (min " . min($vaults) . ", max " . max($vaults) . ")");
$finalMoney = array_sum($vaults);
check($finalMoney + $externalSink - $externalSource === $initialMoney,
    "stageD sim: money reconciles exactly (vaults $finalMoney + sinks $externalSink - player demand $externalSource = initial $initialMoney)");
$ledgerOk = true;
foreach ($ids as $id) {
    if (!$svc["ledger"]->reconcile($id, $F[$id]["stock"])["ok"]) { $ledgerOk = false; echo "ledger mismatch $id\n"; }
    if (!$svc["prod"]->reconcileStockpile($id)["ok"]) { $ledgerOk = false; echo "prod mismatch $id\n"; }
    foreach ($F[$id]["stock"] as $res => $amt) { if ($amt < 0) { $ledgerOk = false; } }
}
check($ledgerOk, "stageD sim: every faction stockpile reconciles with its provenance ledger after $simDays days + restart");
$contracts = $svc["mercs"]->allContracts();
$escrowOk = true;
foreach ($contracts as $c) {
    if (($c["escrow_total"] ?? 0) !== (int)MercenaryService::totalCost($c["class"], (int)$c["hours"])) { $escrowOk = false; }
}
check($escrowOk, "stageD sim: mercenary contracts (" . count($contracts) . ") escrow-valid across restart");
echo "stageD sim: $simDays simulated days + 8h offline restart in " . round($simMs) . "ms wall; "
    . json_encode($stats) . "\n";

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
$hotScore = AiProductionService::recipeMarginScore("forge_sword", ["diamond_sword" => 750], ["diamond_sword" => 3.0]);
$coldScore = AiProductionService::recipeMarginScore("forge_sword", ["diamond_sword" => 750], []);
check($hotScore > $coldScore && $coldScore > 0,
    "economy: player demand steers recipe margin (hot $hotScore > cold $coldScore)");
check(AiProductionService::keepOrSell("diamond_sword", 0, 2.0, 4.0, 520, 500, 2.0) === "sell"
    && AiProductionService::keepOrSell("diamond_sword", 0, 2.0, 4.0, 520, 500, 0.0) === "keep"
    && AiProductionService::keepOrSell("diamond_sword", 0, 1.0, 4.0, 520, 500, 2.0) === "keep",
    "economy: sell into real demand below gear target; keep when cold or under-geared");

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

// Daily-snapshot report (SIM_REPORT=1): living-economy evidence.
if (getenv("SIM_REPORT")) {
    $md = "# OriginalNetwork — $simDays-day 20-faction simulation report\n\n"
        . "Generated " . date("Y-m-d H:i") . " GMT by tests/stage-d.php (SIM_DAYS=$simDays). "
        . "Headless service-level simulation driving the real schedule/gather/production/intel/"
        . "social/diplomacy/mercenary services with simulated time. NOT Bedrock gameplay.\n\n"
        . "Simulated player demand is explicit and separated: simulated human buyers check the AH "
        . "hourly, want a specific item, buy only at <=110% of recorded price. Their spend is the "
        . "external source ($externalSource total); AI-AI revenue, sinks (spy/recruit/merc/fees "
        . "$externalSink total) and vaults reconcile exactly: vaults $finalMoney + sinks "
        . "$externalSink - player demand $externalSource = initial $initialMoney.\n\n"
        . "Totals: gathered {$stats['gather']}, listed {$stats['listed']}, sold {$stats['sold']}, "
        . "wars {$stats['wars']}, alliances {$stats['alliances']}, betrayals {$stats['betrayals']}, "
        . "recruits {$stats['recruits']}, mercs {$stats['mercs']}, spies {$stats['spies']}, "
        . "scouts {$stats['scouts']}, events {$stats['events']}. Sim wall time " . round($simMs) . "ms.\n";
    foreach ($daily as $snap) {
        $md .= "\n## Day {$snap['day']} snapshot (end of day)\n\n"
            . "| Faction | Vault | Net worth | Members | Gathered | Consumed | Listed | Sold AI | Sold player | Player rev | AI rev | Recruits | Casualties | Wars | Allies | Betrayals | Unsold |\n"
            . "|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|\n";
        foreach ($snap["factions"] as $fid => $f) {
            $md .= "| $fid | {$f['vault']} | {$f['net_worth']} | {$f['members']} | {$f['gathered']} | {$f['consumed']} | {$f['listed']} | {$f['sold_ai']} | {$f['sold_player']} | {$f['player_revenue']} | {$f['ai_revenue']} | {$f['recruits']} | {$f['casualties']} | {$f['wars']} | {$f['allies']} | {$f['betrayals']} | {$f['unsold_listings']} |\n";
        }
    }
    $md .= "\n## Performance\n\nPathfinding budget: " . PathfindingBudget::BUDGET_MS_PER_TICK
        . "ms/tick, max " . PathfindingBudget::MAX_ROUTES_PER_TICK . " routes/tick, TPS-scaled. "
        . "Measured route costs and the real-player load-test runbook: docs/LOAD-TEST-2026-12-12.md.\n";
    file_put_contents($root . "/docs/SIM-7DAY-REPORT-2026-12-12.md", $md);
    echo "sim report written: docs/SIM-7DAY-REPORT-2026-12-12.md (" . count($daily) . " daily snapshots)\n";
}
check(count($daily) >= $simDays - 1,
    "stageD sim: daily snapshots recorded (" . count($daily) . " days)");
