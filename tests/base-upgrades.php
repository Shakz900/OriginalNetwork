<?php

declare(strict_types=1);

/**
 * Base defence + faction upgrades + robustness tests — run standalone:
 * php tests/base-upgrades.php (also safe to include from tests/run.php).
 *
 * Covers the pure 2026-12-11 piece: reverse layers + sand walls
 * (BaseDefenceRules / BaseDefenceRegistry), the faction upgrade list
 * (FactionUpgradeCatalog + FactionProgressionService::purchaseUpgrade),
 * SafeTick, the event AI entity cap (EventAiCap), and the
 * practice_profiles vs practice_ratings verdict (read-only evidence
 * against a throwaway Database — NO migration is performed).
 * The live layers (Main wiring, commands, listeners, territory
 * onPlace enforcement, diplomacy accept) need a PocketMine server, so
 * they are covered by the Axolotl server load test instead.
 */

use Network\Core\Bots\EventAiCap;
use Network\Core\Factions\BaseDefenceRegistry;
use Network\Core\Factions\BaseDefenceRules;
use Network\Core\Factions\FactionProgressionService;
use Network\Core\Factions\FactionUpgradeCatalog;
use Network\Core\Player\SafeTick;
use Network\Core\Storage\Database;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Factions/BaseDefenceRules.php';
require_once __DIR__ . '/../src/Factions/BaseDefenceRegistry.php';
require_once __DIR__ . '/../src/Factions/FactionUpgradeCatalog.php';
require_once __DIR__ . '/../src/Factions/FactionProgressionService.php';
require_once __DIR__ . '/../src/Player/SafeTick.php';
require_once __DIR__ . '/../src/Bots/EventAiCap.php';
require_once __DIR__ . '/../src/Storage/Database.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-base-upgrades-" . getmypid();
@mkdir($tmp, 0777, true);

// ---- Reverse layers: definition + cap 10 ----
check(BaseDefenceRules::MAX_REVERSE_LAYERS === 10, "revs: wiki cap is 10 per base");
check(BaseDefenceRules::isReverseLayer("Obsidian", 5, 10), "revs: obsidian at/below the base floor is a reverse layer");
check(!BaseDefenceRules::isReverseLayer("Obsidian", 11, 10), "revs: obsidian above the floor is wall, not a rev");
check(!BaseDefenceRules::isReverseLayer("Stone", 5, 10), "revs: only obsidian counts as a reverse layer");
check(BaseDefenceRules::canPlaceReverseLayer(9), "revs: the 10th layer is allowed");
check(!BaseDefenceRules::canPlaceReverseLayer(10), "revs: the 11th layer is refused");
check(BaseDefenceRules::reverseLayerError(10) !== null && str_contains((string)BaseDefenceRules::reverseLayerError(10), "10"), "revs: the refusal names the cap");

// ---- Sand walls: definition + 1 per chunk, 20 total ----
check(BaseDefenceRules::MAX_SAND_WALLS_PER_CHUNK === 1 && BaseDefenceRules::MAX_SAND_WALLS_TOTAL === 20, "sand walls: 1 per chunk, 20 total in a maxed buffer");
check(BaseDefenceRules::isSandWall("Sand", 1), "sand walls: a 1-block-thick sand plane is a sand wall");
check(!BaseDefenceRules::isSandWall("Sand", 2), "sand walls: a 2-block-thick sand plane is not a sand wall");
check(!BaseDefenceRules::isSandWall("Gravel", 1), "sand walls: only sand counts");
check(BaseDefenceRules::canPlaceSandWall(0, 0), "sand walls: the first wall in a chunk is allowed");
check(!BaseDefenceRules::canPlaceSandWall(1, 1), "sand walls: a second wall in the same chunk is refused");
check(BaseDefenceRules::canPlaceSandWall(0, 19), "sand walls: a wall in another chunk is allowed while under the total");
check(!BaseDefenceRules::canPlaceSandWall(0, 20), "sand walls: the 21st wall overall is refused");
check(BaseDefenceRules::isInBuffer(20) && !BaseDefenceRules::isInBuffer(21) && !BaseDefenceRules::isInBuffer(0), "sand walls: the buffer is 1-20 chunks from the shell");

// ---- Registry: counts persist, removal frees the slot ----
$registry = new BaseDefenceRegistry($tmp . "/base_defence.json");
for($i = 0; $i < 10; ++$i){ $registry->recordReverseLayer("cosmic_warzone", "faction-a"); }
check($registry->reverseLayerCount("cosmic_warzone", "faction-a") === 10, "registry: 10 reverse layers recorded for the base");
check(!BaseDefenceRules::canPlaceReverseLayer($registry->reverseLayerCount("cosmic_warzone", "faction-a")), "registry: the 11th reverse layer is refused from the stored count");
check($registry->removeReverseLayer("cosmic_warzone", "faction-a") === 9, "registry: removing a layer frees a slot");
check(BaseDefenceRules::canPlaceReverseLayer($registry->reverseLayerCount("cosmic_warzone", "faction-a")), "registry: a freed slot allows a layer again");
check($registry->recordSandWall("cosmic_warzone", 3, -2, "faction-a"), "registry: the first sand wall in a chunk records");
check(!$registry->recordSandWall("cosmic_warzone", 3, -2, "faction-a"), "registry: a second sand wall in the same chunk is refused");
check($registry->sandWallsInChunk("cosmic_warzone", 3, -2) === 1 && $registry->sandWallsInChunk("cosmic_warzone", 4, -2) === 0, "registry: per-chunk sand wall counts are exact");
check($registry->recordSandWall("cosmic_warzone", 4, -2, "faction-a") && $registry->sandWallTotal("faction-a") === 2, "registry: a wall in another chunk is allowed and counted in the total");
check($registry->removeSandWall("cosmic_warzone", 3, -2) && $registry->sandWallsInChunk("cosmic_warzone", 3, -2) === 0, "registry: removing a sand wall frees its chunk");
$registry2 = new BaseDefenceRegistry($tmp . "/base_defence.json");
check($registry2->reverseLayerCount("cosmic_warzone", "faction-a") === 9 && $registry2->sandWallTotal("faction-a") === 1, "registry: counts survive a reload from disk");

// ---- Faction upgrades: catalogue costs ----
check(count(FactionUpgradeCatalog::ids()) === 6, "upgrades: 6 shipped upgrades (territory, power, income, members, outpost, relations)");
check(FactionUpgradeCatalog::costFor("territory", 1) === 5000 && FactionUpgradeCatalog::costFor("power", 1) === 6000, "upgrades: territory $5,000 / power $6,000 at level 1 (unchanged)");
check(FactionUpgradeCatalog::costFor("income", 1) === 8000 && FactionUpgradeCatalog::costFor("members", 1) === 10000 && FactionUpgradeCatalog::costFor("outpost", 1) === 7000, "upgrades: income $8,000 / members $10,000 / outpost $7,000 at level 1 (unchanged)");
check(FactionUpgradeCatalog::costFor("relations", 1) === 9000 && FactionUpgradeCatalog::costFor("relations", 5) === 45000, "upgrades: relations $9,000 at level 1, $45,000 at level 5 (cost = base x level)");
check(FactionUpgradeCatalog::costFor("relations", 3) === 27000 && FactionUpgradeCatalog::totalCost("relations") === 135000, "upgrades: relations level 3 costs $27,000, 0-to-max costs $135,000");
check(FactionUpgradeCatalog::costFor("nope", 1) === null && FactionUpgradeCatalog::costFor("power", 6) === null, "upgrades: unknown upgrade / level 6 has no cost");

// ---- Faction upgrades: purchase deducts, level rises, effect applies ----
$reflection = new ReflectionClass(FactionProgressionService::class);
$service = $reflection->newInstanceWithoutConstructor();
$stateProp = $reflection->getProperty("state");
$pathProp = $reflection->getProperty("path");
$pathProp->setValue($service, $tmp . "/faction_progression.json");
$stateProp->setValue($service, ["version" => 1, "factions" => ["unit" => ["xp" => 0, "upgrades" => []]]]);
$bank = 100000;
$debit = static function(int $cost) use (&$bank) : bool{
    if($bank < $cost){ return false; }
    $bank -= $cost;
    return true;
};
$result = $service->purchaseUpgrade("unit", "power", $debit);
check($result["ok"] && $result["cost"] === 6000 && $result["level"] === 1 && $bank === 94000, "upgrades: buying power level 1 deducts $6,000 from the bank");
check($service->upgradeLevel("unit", "power") === 1 && $service->bonusPower("unit") === 5, "upgrades: power level 1 raises the consumed bonus power to +5");
$result = $service->purchaseUpgrade("unit", "territory", $debit);
check($result["ok"] && $result["cost"] === 5000 && $service->bonusPower("unit") === 7, "upgrades: territory level 1 adds +2, consumed bonus power is now +7");
$result = $service->purchaseUpgrade("unit", "income", $debit);
check($result["ok"] && $service->incomePercent("unit") === 10, "upgrades: income level 1 raises the consumed income bonus to +10%");
$result = $service->purchaseUpgrade("unit", "members", $debit);
check($result["ok"] && $service->memberLimitBonus("unit") === 5, "upgrades: members level 1 raises the consumed member limit by +5");
$result = $service->purchaseUpgrade("unit", "outpost", $debit);
check($result["ok"] && $service->captureSpeedPercent("unit") === 10, "upgrades: outpost level 1 raises the consumed capture speed to +10%");
$result = $service->purchaseUpgrade("unit", "relations", $debit);
check($result["ok"] && $result["cost"] === 9000 && $service->allyLimit("unit") === 2, "upgrades: relations level 1 raises the ally limit to 2 (wiki figure)");
check($service->allyLimit("fresh") === 1, "upgrades: a faction with no relations upgrade has the base ally limit of 1");
$bank = 100;
$poor = $service->purchaseUpgrade("unit", "power", $debit);
check(!$poor["ok"] && $poor["error"] === "insufficient_funds" && $service->upgradeLevel("unit", "power") === 1 && $bank === 100, "upgrades: a failed debit never mints a level and never touches the bank");
$unknown = $service->purchaseUpgrade("unit", "spawners", $debit);
check(!$unknown["ok"] && $unknown["error"] === "unknown_upgrade", "upgrades: a dropped upgrade id (spawner cap) cannot be purchased");
$stateProp->setValue($service, ["version" => 1, "factions" => ["maxed" => ["xp" => 0, "upgrades" => ["power" => 5]]]]);
$bank = 1000000;
$maxed = $service->purchaseUpgrade("maxed", "power", $debit);
check(!$maxed["ok"] && $maxed["error"] === "max_level" && $bank === 1000000, "upgrades: level 5 is the maximum — no further purchase, no debit");
check(FactionProgressionService::countAllies(["a|b" => ["type" => "ally"], "a|c" => ["type" => "ally"], "a|d" => ["type" => "truce"], "b|c" => ["type" => "ally"]], "a") === 2, "upgrades: ally counting counts allies only, truces excluded, other factions' allies excluded");
check(FactionProgressionService::countAllies(["a|b" => ["type" => "ally"]], "z") === 0, "upgrades: ally counting returns 0 for an unrelated faction");
// Purchase persists: a fresh instance over the same file sees the levels.
$service2 = $reflection->newInstanceWithoutConstructor();
$pathProp->setValue($service2, $tmp . "/faction_progression.json");
$stateProp->setValue($service2, ["version" => 1, "factions" => json_decode((string)file_get_contents($tmp . "/faction_progression.json"), true)["factions"]]);
check($service2->upgradeLevel("unit", "relations") === 1 && $service2->allyLimit("unit") === 2, "upgrades: a purchased level survives a reload from disk");

// ---- SafeTick: a throwing tick fails that tick, not the plugin ----
$log = [];
$logger = static function(string $message) use (&$log) : void{ $log[] = $message; };
check(SafeTick::run(static function() : void{}, $logger, "clean") === true, "safetick: a clean tick returns true");
check(SafeTick::run(static function() : void{ throw new RuntimeException("boom"); }, $logger, "boom-tick") === false, "safetick: a throwing tick returns false instead of crashing");
check(count($log) === 1 && str_contains($log[0], "boom-tick") && str_contains($log[0], "boom"), "safetick: the failure is logged with the tick label and the error");
$ran = 0;
$guarded = SafeTick::wrap(static function() use (&$ran) : void{ ++$ran; throw new RuntimeException("again"); }, $logger, "wrapped");
$guarded();
$guarded();
check($ran === 2, "safetick: a wrapped tick still runs on the next call after throwing");
check(SafeTick::run(static function() : void{ throw new RuntimeException("x"); }, $logger, "t1") === false
    && SafeTick::run(static function() : void{}, $logger, "t2") === true, "safetick: the tick after a failure runs normally");

// ---- Event AI cap: 24 / 12 / 0 by TPS ----
check(EventAiCap::MAX_EVENT_AI_ENTITIES === 24, "event AI cap: 24 concurrent event AI entities at healthy TPS");
check(EventAiCap::budgetForTps(20.0) === 24 && EventAiCap::budgetForTps(17.0) === 12 && EventAiCap::budgetForTps(14.0) === 0, "event AI cap: budget degrades 24 -> 12 below 18 TPS -> 0 below 15 TPS (derp tiers)");
check(EventAiCap::canSpawn(23, 20.0) && !EventAiCap::canSpawn(24, 20.0), "event AI cap: the 24th entity spawns, the 25th does not");
check(!EventAiCap::canSpawn(0, 14.0), "event AI cap: no event AI spawns at critical TPS");
check(EventAiCap::canSpawn(11, 17.0) && !EventAiCap::canSpawn(12, 17.0), "event AI cap: the degraded budget of 12 is enforced at medium TPS");

// ---- Practice stores verdict: NO migration (evidence, throwaway DB) ----
// practice_profiles: kit-agnostic aggregate (rating/wins/losses/streak).
// practice_ratings: per-kit rows (rating/wins/losses/streak per kit).
// A duel must move the per-kit rating; the aggregate rating must NOT
// move (it is never written by recordPracticeDuel /
// recordPracticeParticipant), and the aggregate streak is global
// across kits, so it cannot be rebuilt from per-kit rows alone.
$dbPath = $tmp . "/practice-verdict.sqlite";
$db = new Database($dbPath);
$db->initialize();
$db->touchPlayer("uuid-a", "Alice");
$db->touchPlayer("uuid-b", "Bob");
$db->recordPracticeDuel("match-1", "nodebuff", true, "uuid-a", "uuid-b", 1040, 980, 1700000000, 1700000100);
check($db->getPracticeRating("uuid-a", "nodebuff") === 1040, "practice verdict: the per-kit rating moves after a duel (1040)");
check($db->getPracticeProfile("uuid-a")["rating"] === 1000, "practice verdict: the aggregate profile rating NEVER moves (still the 1000 default) — it is a dead field");
check($db->getPracticeProfile("uuid-a")["wins"] === 1 && $db->getPracticeProfile("uuid-a")["streak"] === 1, "practice verdict: aggregate wins/streak do move (wins 1, streak 1)");
$db->recordPracticeDuel("match-2", "gapple", true, "uuid-b", "uuid-a", 1010, 1030, 1700000200, 1700000300);
check($db->getPracticeRating("uuid-a", "gapple") === 1030 && $db->getPracticeRating("uuid-a", "nodebuff") === 1040, "practice verdict: per-kit ratings stay independent across kits");
check($db->getPracticeProfile("uuid-a")["streak"] === 0, "practice verdict: the aggregate streak resets on a loss in ANY kit — it is global, not derivable from per-kit streaks");
check($db->getPracticeProfile("uuid-a")["wins"] === 1 && $db->getPracticeProfile("uuid-a")["losses"] === 1, "practice verdict: aggregate wins/losses are the only fields consistent with the per-kit sums — no safe 1:1 migration exists, both stores stay");

echo "ALL BASE DEFENCE + UPGRADE TESTS PASSED" . PHP_EOL;
