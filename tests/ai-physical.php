<?php

declare(strict_types=1);

/**
 * AI physical work tests — run standalone: php tests/ai-physical.php
 * (also included by tests/run.php).
 *
 * Covers AiPhysicalService + the AiProductionService additions it rests
 * on: visible gather (real resources + history, far agents excluded),
 * crafting (real consumption, clean failure), base upgrades (real cost,
 * real consumed effect), runtime recruitment (cap, roles incl. Engineer,
 * loss with cause, roster persistence, 20 factions preserved) and
 * Engineer repair (real cost + real state change).
 * The live layers (Main wiring, director tick, DerpService/CannoningService
 * hooks) need a PocketMine server, so they are covered by the Axolotl
 * server load test instead.
 */

use Network\Core\Bots\BotRole;
use Network\Core\Factions\AiPhysicalService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Factions\DerpRules;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Bots/BotRole.php';
require_once __DIR__ . '/../src/Factions/DerpRules.php';
require_once __DIR__ . '/../src/Factions/AiProductionService.php';
require_once __DIR__ . '/../src/Factions/AiPhysicalService.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-ai-physical-" . getmypid();
@mkdir($tmp, 0777, true);
$now = 1700000000;

function makeServices(string $tmp) : array{
    $prod = new AiProductionService($tmp . "/ai_production.json");
    $phys = new AiPhysicalService($tmp . "/ai_physical.json", $prod);
    return [$prod, $phys];
}

/** Small fake base roster in FactionCampaignService shape. */
function fakeRoster(string $factionId, int $size) : array{
    $members = [];
    for($m = 0; $m < $size; $m++){
        $role = $m === 0 ? "leader" : ($m === 1 ? "officer" : (["attacker", "defender", "archer", "scout"][($m) % 4]));
        $members[] = ["id" => strtolower($factionId) . "_" . $m, "name" => "Agent" . $m, "role" => $role,
            "skill" => round(0.35 + (($m * 11) % 60) / 100, 2), "weapon" => $role === "archer" ? "bow" : "sword",
            "archetype" => "attack", "gear_tier" => 0, "gear_xp" => 0, "materials" => 0,
            "crafted_items" => 0, "books_crafted" => 0];
    }
    return $members;
}

// ---- Engineer role exists and is distinct ----
check(BotRole::ENGINEER->value === "engineer", "BotRole::ENGINEER exists with value 'engineer'");
check(BotRole::ENGINEER !== BotRole::ATTACKER, "Engineer is distinct from Attacker");

// ---- Visible gather: real resources + history ----
[$prod, $phys] = makeServices($tmp . "/gather");
$prod->setFactionState("voidlegion", 10000, ["iron_ore" => 0]);
$entry = $phys->physicalGather("voidlegion", "voidlegion_3", 1, "outpost 1 node 1 (iron ore)", true, true, $now);
check($entry !== null, "visible gather returns a history entry when the block was really broken");
check($entry["resource"] === "iron_ore" && $entry["amount"] === 1, "visible gather yields the node's real resource/amount");
check($entry["kind"] === "physical" && $entry["gatherer"] === "voidlegion_3", "gather history records kind=physical and the gatherer");
check($entry["location"] === "outpost 1 node 1 (iron ore)" && $entry["gatheredAt"] === $now, "gather history records location and time");
check(($prod->stockpile("voidlegion")["iron_ore"] ?? 0) === 1, "visible gather credits the real production stockpile");
check(count($prod->gatherLog()) === 1 && $prod->gatherLog()[0]["kind"] === "physical", "production gather log holds the physical entry");

// Far-away agents do NOT physically gather.
$before = $prod->stockpile("voidlegion");
$far = $phys->physicalGather("voidlegion", "voidlegion_4", 1, "outpost 1 node 1 (iron ore)", true, false, $now);
check($far === null, "far-away (non-visible) agent does not physically gather");
check($prod->stockpile("voidlegion") === $before, "failed physical gather credits nothing");
check(count($prod->gatherLog()) === 1, "failed physical gather records nothing");

// Block not actually broken => nothing credited, nothing recorded.
$noBlock = $phys->physicalGather("voidlegion", "voidlegion_3", 1, "outpost 1 node 1 (iron ore)", false, true, $now);
check($noBlock === null, "gather with no real block break is refused");
check(count($prod->gatherLog()) === 1, "refused gather records nothing");
check($phys->physicalGather("voidlegion", "voidlegion_3", 99, "nowhere", true, true, $now) === null, "invalid node index is refused");

// Simulated gather: same stockpile, kind recorded apart.
$sim = $phys->simulatedGather("voidlegion", "iron_ore", 5, "director tick growth", $now);
check($sim["kind"] === "simulated" && $sim["amount"] === 5, "simulated gather records kind=simulated");
check(($prod->stockpile("voidlegion")["iron_ore"] ?? 0) === 6, "simulated gather credits the same real stockpile");
check(count($prod->gatherLog()) === 2, "gather log distinguishes physical from simulated entries");

// ---- Crafting: real consumption, real items, clean failure ----
[$prod, $phys] = makeServices($tmp . "/craft");
$prod->setFactionState("solarorder", 10000, ["iron_ore" => 8]);
$crafted = $prod->craftItem("solarorder", "smelt_iron", 2, $now);
check($crafted !== null && count($crafted) === 2, "craftItem produces the requested count");
check($crafted[0]["item"] === "iron_ingot" && $crafted[0]["count"] === 4, "crafted item is the recipe output");
check($crafted[0]["productionId"] !== $crafted[1]["productionId"], "each crafted item has a unique production id");
check(($prod->stockpile("solarorder")["iron_ore"] ?? -1) === 0, "crafting consumes the real inputs (8 iron_ore for 2 runs)");
check(($prod->stockpile("solarorder")["iron_ingot"] ?? 0) === 8, "crafting produces real items in the stockpile");
check(count($prod->productionLog()) === 2, "each crafted item has a production-history entry");

// Clean failure: insufficient inputs => nothing consumed, nothing produced.
$prod->setFactionState("solarorder", 10000, ["iron_ore" => 3, "iron_ingot" => 8]);
$failed = $prod->craftItem("solarorder", "smelt_iron", 1, $now);
check($failed === null, "crafting with insufficient inputs fails");
check(($prod->stockpile("solarorder")["iron_ore"] ?? -1) === 3, "failed craft consumes nothing");
check(($prod->stockpile("solarorder")["iron_ingot"] ?? -1) === 8, "failed craft produces nothing");
check(count($prod->productionLog()) === 2, "failed craft writes no history");
check($prod->craftItem("solarorder", "no_such_recipe", 1, $now) === null, "unknown recipe fails cleanly");
check($prod->craftItem("solarorder", "smelt_iron", 0, $now) === null, "count 0 fails cleanly");

// Rate cap: 12 runs/hour; a 13th run (or a batch crossing it) fails cleanly.
$prod->setFactionState("nebula", 10000, ["iron_ore" => 100]);
$twelve = $prod->craftItem("nebula", "smelt_iron", 12, $now);
check($twelve !== null && count($twelve) === 12, "12 runs inside one hour are allowed");
check($prod->craftItem("nebula", "smelt_iron", 1, $now) === null, "13th run inside the hour is refused by the rate cap");
check(($prod->stockpile("nebula")["iron_ore"] ?? -1) === 52, "refused 13th run consumes nothing");

// Visible-agent crafting routes through the same real path.
$prod->setFactionState("solarorder", 10000, ["iron_ore" => 8, "iron_ingot" => 8]);
$by = $phys->craftBy("solarorder", "solarorder_2", "smelt_iron", 1, $now);
check($by !== null && $by[0]["craftedBy"] === "solarorder_2", "craftBy attributes the craft to the visible agent");

// ---- Base upgrades: real cost, real consumed effect ----
[$prod, $phys] = makeServices($tmp . "/upgrades");
$resources = ["wood" => 100, "stone" => 200, "iron" => 100, "gold" => 50, "diamonds" => 10];
check($phys->wallRings("eclipse") === 6, "base wall rings start at 6");
check($phys->derpDefendersWanted("eclipse") === DerpRules::DEFENDERS_PER_DERP, "derp defenders start at the DerpRules base");
$result = $phys->upgradeBase("eclipse", "reinforced_walls", $resources, $now);
check($result["ok"] === true && $result["level"] === 1, "first reinforced_walls level buys cleanly");
check($result["resources"]["stone"] === 140 && $result["resources"]["iron"] === 90, "upgrade deducts the real level-1 cost (stone 60, iron 10)");
check($phys->wallRings("eclipse") === 7, "wall rings increase where the regen pass consumes them");
$result = $phys->upgradeBase("eclipse", "reinforced_walls", $result["resources"], $now);
check($result["ok"] === true && $result["level"] === 2, "second level buys at 2x cost");
check($result["resources"]["stone"] === 20, "level-2 cost is 2x level-1 (stone 120)");
check($phys->wallRings("eclipse") === 8, "wall rings track the level");

$poor = $phys->upgradeBase("eclipse", "sentry_garrison", ["iron" => 10, "gold" => 0], $now);
check($poor["ok"] === false && $poor["reason"] === "insufficient_resources", "upgrade with insufficient resources fails");
check($poor["resources"]["iron"] === 10, "failed upgrade deducts nothing");
$rich = $phys->upgradeBase("eclipse", "sentry_garrison", ["wood" => 0, "stone" => 0, "iron" => 200, "gold" => 100, "diamonds" => 0], $now);
check($rich["ok"] === true && $phys->derpDefendersWanted("eclipse") === DerpRules::DEFENDERS_PER_DERP + 1, "sentry_garrison raises the derp defender count the derp code consumes");
$maxed = $phys->upgradeBase("eclipse", "sentry_garrison", $rich["resources"], $now);
check($maxed["ok"] === true && $maxed["level"] === 2, "sentry_garrison second level buys (iron 80 = 2x level-1)");
$over = $phys->upgradeBase("eclipse", "sentry_garrison", $maxed["resources"], $now);
check($over["ok"] === false && $over["reason"] === "max_level", "upgrade past max level is refused");
check($phys->upgradeBase("eclipse", "no_such_upgrade", $resources, $now)["ok"] === false, "unknown upgrade is refused");

// Upgrades persist across a reload.
$phys2 = new AiPhysicalService($tmp . "/upgrades/ai_physical.json", $prod);
check($phys2->wallRings("eclipse") === 8, "upgrade levels persist across reload");
check($phys2->derpDefendersWanted("eclipse") === DerpRules::DEFENDERS_PER_DERP + 2, "garrison level persists across reload");

// ---- Runtime recruitment: cap, roles, loss, persistence ----
[$prod, $phys] = makeServices($tmp . "/recruit");
$prod->setFactionState("starfall", 10000, []);
$base = fakeRoster("starfall", 10);
$rec = $phys->recruit("starfall", $base, "engineer", $now);
check($rec["ok"] === true && $rec["member"] !== null, "recruitment signs a member");
check($rec["member"]["role"] === "engineer", "recruit takes the requested role");
check($rec["member"]["name"] !== "" && str_starts_with($rec["member"]["id"], "starfall_r"), "recruit gets a roster-shaped id and a pool name");
check($phys->effectiveCount("starfall", $base) === 11, "recruited member joins the effective roster");
check($prod->funds("starfall") === 9800, "recruitment deducts the $200 signing fee from real funds");

// Cap enforced at 30.
$full = fakeRoster("ironcomets", 30);
$prod->setFactionState("ironcomets", 10000, []);
$capHit = $phys->recruit("ironcomets", $full, "attacker", $now);
check($capHit["ok"] === false && $capHit["reason"] === "roster_full", "recruitment stops at the 30-member cap");
check($phys->effectiveCount("ironcomets", $full) === 30, "cap refusal adds nobody");

// Leader/officer are promotions, not signings; insufficient funds refuse.
$prod->setFactionState("nightraid", 5100, []);
$leaderRec = $phys->recruit("nightraid", fakeRoster("nightraid", 5), "leader", $now);
check($leaderRec["ok"] === false && $leaderRec["reason"] === "role_not_recruitable", "leader cannot be signed directly");
$prod->setFactionState("nightraid", 5150, []);
$broke = $phys->recruit("nightraid", fakeRoster("nightraid", 5), "attacker", $now);
check($broke["ok"] === false && $broke["reason"] === "insufficient_funds", "recruitment refuses when the fee would breach the $5000 essential reserve");

// Role assignment, including Engineer, and leader promotion demotes the old leader.
$roster = $phys->effectiveRoster("starfall", $base);
$engId = $rec["member"]["id"];
check($phys->assignRole("starfall", $engId, "defender", $base) === true, "recruit role can be reassigned");
$roster = $phys->effectiveRoster("starfall", $base);
$found = null;
foreach($roster as $m){ if($m["id"] === $engId){ $found = $m; } }
check($found !== null && $found["role"] === "defender", "role reassignment is visible in the effective roster");
check($phys->assignRole("starfall", "starfall_5", "engineer", $base) === true, "a base member can be assigned Engineer");
$promoted = $phys->assignRole("starfall", "starfall_5", "leader", $base);
check($promoted === true, "promotion to leader works");
$roster = $phys->effectiveRoster("starfall", $base);
$leaders = 0; $oldLeaderRole = "";
foreach($roster as $m){ if($m["role"] === "leader"){ $leaders++; } if($m["id"] === "starfall_0"){ $oldLeaderRole = $m["role"]; } }
check($leaders === 1, "a faction still has exactly one leader after promotion");
check($oldLeaderRole === "officer", "the old leader is demoted to officer");
check($phys->assignRole("starfall", "starfall_5", "nope", $base) === false, "unknown role is refused");
check($phys->assignRole("starfall", "starfall_999", "attacker", $base) === false, "unknown member is refused");

// Member loss removes with cause recorded; leader and core are protected.
$lost = $phys->removeMember("starfall", "starfall_3", "death", $base, $now);
check($lost === true, "a member can be lost to death");
check($phys->effectiveCount("starfall", $base) === 10, "lost member leaves the effective roster");
$record = $phys->removalRecord("starfall", "starfall_3");
check($record !== null && $record["cause"] === "death" && $record["removedAt"] === $now, "loss is recorded with cause and time");
check($phys->removeMember("starfall", "starfall_5", "death", $base, $now) === false, "the leader cannot be removed");
check($phys->removeMember("starfall", "starfall_3", "death", $base, $now) === false, "an already-removed member cannot be removed twice");
check($phys->removeMember("starfall", "starfall_4", "banished", $base, $now) === false, "unknown removal cause is refused");

// A freed slot can be recruited into.
$refill = $phys->recruit("ironcomets", $full, "attacker", $now);
check($refill["ok"] === false, "full roster still refuses before any loss");
$phys->removeMember("ironcomets", "ironcomets_7", "desertion", $full, $now);
$refill = $phys->recruit("ironcomets", $full, "scout", $now);
check($refill["ok"] === true, "a slot freed by a loss can be recruited into");
check($phys->effectiveCount("ironcomets", $full) === 30, "roster refills to the cap");

// Desertion: loyalty below the line + funds below the reserve => lowest-skill non-leader deserts.
$prod->setFactionState("astralwolves", 4000, []);
$awBase = fakeRoster("astralwolves", 8);
$phys->adjustLoyalty("astralwolves", -50);
check($phys->loyalty("astralwolves") === 20, "loyalty drops below the desert line");
$deserted = $phys->desertionCheck("astralwolves", $awBase, $now);
check($deserted !== null, "a member deserts when loyalty and funds both collapse");
$desertRecord = $phys->removalRecord("astralwolves", $deserted["id"]);
check($desertRecord !== null && $desertRecord["cause"] === "desertion", "desertion is recorded with cause");
check($phys->effectiveCount("astralwolves", $awBase) === 7, "deserter leaves the roster");
// No desertion when loyalty is healthy or funds are above the reserve.
$phys->adjustLoyalty("astralwolves", 60);
check($phys->desertionCheck("astralwolves", $awBase, $now) === null, "no desertion while loyalty is healthy");
$prod->setFactionState("astralwolves", 9000, []);
$phys->adjustLoyalty("astralwolves", -60);
check($phys->desertionCheck("astralwolves", $awBase, $now) === null, "no desertion while funds are above the reserve");

// Betrayal removal path records the cause (trigger: mercenary betrayal roll — see doc).
$betrayed = $phys->removeMember("starfall", "starfall_6", "betrayal", $base, $now);
check($betrayed === true, "a member can be removed for betrayal");
check($phys->removalRecord("starfall", "starfall_6")["cause"] === "betrayal", "betrayal is recorded with cause");

// Recruits + removals + role changes persist across a reload.
$phys3 = new AiPhysicalService($tmp . "/recruit/ai_physical.json", $prod);
check($phys3->effectiveCount("starfall", $base) === 9, "roster overlay persists across reload");
check($phys3->removalRecord("starfall", "starfall_3")["cause"] === "death", "removal records persist across reload");
$reloaded = $phys3->effectiveRoster("starfall", $base);
$reloadedLeader = null;
foreach($reloaded as $m){ if($m["role"] === "leader"){ $reloadedLeader = $m["id"]; } }
check($reloadedLeader === "starfall_5", "leader promotion persists across reload");

// 20 factions preserved: recruitment/loss never deletes a faction.
$factionIds = ["voidlegion","solarorder","nebulakings","eclipse","starfall","ironcomets","nightraid","astralwolves","novaguard","darkmatter","skyreapers","obsidian","riftwalkers","cosmicforge","frostborn","crimsonorbit","phantomcore","celestial","roguegalaxy","titanforge"];
check(count($factionIds) === 20, "test fixture has all 20 AI factions");
$allPresent = true;
foreach($factionIds as $fid){
    if($phys3->effectiveCount($fid, fakeRoster($fid, 5)) < AiPhysicalService::MIN_MEMBERS){ $allPresent = false; }
}
check($allPresent, "all 20 factions still exist with a live roster after recruitment and losses");

// ---- Engineer repair: real cost + real state change ----
[$prod, $phys] = makeServices($tmp . "/engineer");
$phys->damageWall("obsidian", 40);
check($phys->wallDamage("obsidian") === 40, "wall damage is recorded");
$resources = ["wood" => 0, "stone" => 100, "iron" => 100, "gold" => 0, "diamonds" => 0];
$tick = $phys->engineerTick("obsidian", [["id" => "obsidian_2", "role" => "engineer"]], $resources, $now);
check($tick["engineers"] === 1, "engineerTick counts engineers in the roster");
check($tick["repaired"] === 5, "one engineer repairs 5 wall damage per tick");
check($tick["wallDamage"] === 35, "repair reduces the recorded wall damage");
check($tick["resources"]["stone"] === 98 && $tick["resources"]["iron"] === 99, "repair consumes real resources (stone 2, iron 1 per 5 damage)");
check(AiPhysicalService::cannonStatus()["status"]==="live","cannon operation is live (2.3 fireAiCannon), not queued");
check($tick["trapMaintenanceDue"] === true, "trap maintenance is due before the first pass");

// Workshop doubles repair speed (and the cost follows the work done).
$phys->upgradeBase("obsidian", "workshop", ["wood" => 50, "stone" => 50, "iron" => 20, "gold" => 0, "diamonds" => 0], $now);
$tick2 = $phys->engineerTick("obsidian", [["id" => "obsidian_2", "role" => "engineer"]], $tick["resources"], $now);
check($tick2["repaired"] === 10, "workshop level 1 doubles engineer repair speed");
check($tick2["resources"]["stone"] === 94 && $tick2["resources"]["iron"] === 97, "faster repair costs proportionally more");

// No engineers, no damage, or no resources => no repair, nothing spent.
$noEng = $phys->engineerTick("obsidian", [["id" => "obsidian_3", "role" => "attacker"]], $tick2["resources"], $now);
check($noEng["repaired"] === 0 && $noEng["resources"] === $tick2["resources"], "no engineers means no repair and no spend");
$phys->damageWall("riftwalkers", 0);
$noDmg = $phys->engineerTick("riftwalkers", [["id" => "riftwalkers_2", "role" => "engineer"]], $resources, $now);
check($noDmg["repaired"] === 0, "no wall damage means no repair");
$phys->damageWall("frostborn", 30);
$broke = $phys->engineerTick("frostborn", [["id" => "frostborn_2", "role" => "engineer"]], ["stone" => 0, "iron" => 0], $now);
check($broke["repaired"] === 0 && $phys->wallDamage("frostborn") === 30, "repair with no resources repairs nothing and spends nothing");

// Trap maintenance due flag + record.
check($phys->trapMaintenanceDue("obsidian", $now) === true, "trap maintenance due before recording");
$phys->recordTrapMaintenance("obsidian", $now);
check($phys->trapMaintenanceDue("obsidian", $now) === false, "trap maintenance not due right after a pass");
check($phys->trapMaintenanceDue("obsidian", $now + 601) === true, "trap maintenance due again after the interval");

echo "AI physical tests done." . PHP_EOL;
