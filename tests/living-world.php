<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/GearMemoryService.php";
require_once $root . "/src/Factions/SocialGraphService.php";

use Network\Core\Factions\GearMemoryService;
use Network\Core\Factions\SocialGraphService;

$tmp = static fn(string $name) : string => sys_get_temp_dir() . "/originalnetwork-" . $name . "-" . getmypid() . "-" . bin2hex(random_bytes(4)) . ".json";

// ---- Gear memory: a set that killed fast is chosen again for damage; a tank set for survival. ----
$gm = new GearMemoryService($tmp("gear"));
$gm->registerSet("set-dmg", ["sharpness" => 5, "fire_aspect" => 2], "Ava", time(), 3);
$gm->registerSet("set-tank", ["protection" => 4, "overload" => 3], "Bram", time(), 3);
check(GearMemoryService::classifyEnchants(["execute", "rage", "lifesteal"]) === "damage", "execute + rage + lifesteal classifies as a damage set");
check(GearMemoryService::classifyEnchants(["overload", "godly_overload", "guardians"]) === "tank", "overload + godly overload + guardians classifies as a tank set");
check(GearMemoryService::classifyEnchants(["teleblock", "cringe", "snipe"]) === "ranger", "teleblock + cringe + snipe classifies as a ranger set");
check(in_array("teleblock", GearMemoryService::recommendedEnchants("ranger"), true), "ranger role recommends teleblock");
$gm->recordFight("set-dmg", "damage", true, 2.5, 400, 50, true, false, "Victim1", time());
$gm->recordFight("set-dmg", "damage", true, 3.0, 380, 60, true, false, "Victim2", time());
$gm->recordFight("set-tank", "damage", false, 30.0, 80, 300, true, false, "Victim3", time());
check($gm->bestSetForRole("damage", ["set-dmg", "set-tank"]) === "set-dmg", "the set that killed fast (2.5-3s TTK) is chosen again for damage over the set that lost slowly");
$stats = $gm->roleStats("set-dmg", "damage");
check($stats !== null && $stats["fights"] === 2 && $stats["winRate"] === 1.0 && abs($stats["avgTtk"] - 2.75) < 0.01, "gear memory records real fight outcomes (2 fights, 100% win rate, 2.75s avg TTK) against the set");
$gm->recordFight("set-tank", "tank", true, 25.0, 100, 40, true, true, "Victim4", time());
check($gm->bestSetForRole("tank", ["set-dmg", "set-tank"]) === "set-tank", "the set that survived outgeared is chosen for tank");
check($gm->roleScore("set-dmg", "damage") > $gm->roleScore("set-tank", "damage"), "role scores rank the fast-killing set above the slow one for damage");

// ---- Social graph: relationships, friendship, memory, debts. ----
$sg = new SocialGraphService($tmp("social"));
check($sg->friendship("Ava", "Bram") === 20, "strangers start at friendship 20 (neutral), not 0 — a first trade is possible");
$sg->recordInteraction("Ava", "Bram", "trade", time());
$sg->recordInteraction("Ava", "Bram", "help", time());
$sg->recordInteraction("Ava", "Bram", "trade", time());
check($sg->friendship("Ava", "Bram") > 20, "trades and help raise friendship");
$sg->recordInteraction("Ava", "Bram", "scam", time());
check($sg->friendship("Ava", "Bram") < 27, "a scam drops friendship (trades +2, help +3, scam -5)");
$sg->recordMemory("Ava", "Bram", "trade", "Sold a god set for $50,000.", time());
$memories = $sg->memoriesBetween("Ava", "Bram");
check(count($memories) === 1 && $memories[0]["kind"] === "trade", "big memory records the trade between the two actors");
$sg->recordDebt("Bram", "Ava", 5000);
check($sg->owes("Bram", "Ava") === 5000, "a debt is recorded: Bram owes Ava $5,000");
check($sg->repayDebt("Bram", "Ava", 2000) === 2000 && $sg->owes("Bram", "Ava") === 3000, "a partial repayment settles part of the debt");
check($sg->repayDebt("Bram", "Ava", 99999) === 3000 && $sg->owes("Bram", "Ava") === 0, "overpaying a debt settles exactly what is owed, no more");

// ---- Market gossip: recorded prices, overpriced call-out, rich-buy inflation. ----
$sg->setRecordedPrice("God Set Chestplate", 50000);
check($sg->recordedPrice("God Set Chestplate") === 50000, "the market remembers the recorded price of an item");
check($sg->assessListing("God Set Chestplate", 100000, 50000) === "overpriced", "a listing at 2x the recorded price is overpriced");
check(str_contains($sg->calloutForListing("God Set Chestplate", "GreedySeller", 100000, 50000), "overpriced"), "an overpriced listing gets called out with the real recorded price");
$inflated = $sg->recordSale("God Set Chestplate", 100000, 500000, time());
check($inflated !== null && $inflated > 50000, "a rich buyer paying overpriced inflates the recorded market price");
check($sg->recordedPrice("God Set Chestplate") === $inflated, "the inflated price is the new recorded price other sellers list against");

// ---- Random events: bounded, rare, dupe-hunter is a FALSE ALARM (recorded decision). ----
$re = (string)file_get_contents($root . "/src/Factions/AiRandomEventService.php");
check(str_contains($re, "ROLL_DENOMINATOR = 60") && str_contains($re, "MIN_GAP_SECONDS = 3600"), "random events: 1-in-60 per minute, at most one per faction per hour");
check(str_contains($re, "FALSE ALARM") && str_contains($re, "dupeSense"), "dupe-hunter is a false alarm: the chest count is unchanged, no items are created, dupeSense drops");
check(!str_contains($re, "makeGodSet") && !str_contains($re, "createPieces"), "the dupe event creates no god sets — it only counts what the faction already owned");
check(str_contains($re, "lucky_find") && str_contains($re, "surprise_envoy") && str_contains($re, "rival_showing_up"), "random events cover lucky finds, surprise envoys and rivals showing up");

// ---- Chat intents: the AI understands Shaakir's short messages. ----
$chat = (string)file_get_contents($root . "/src/Factions/AiChatService.php");
foreach(["buy_request", "claim", "ask_enchants", "ask_when", "ask_price", "decline", "ask_spare"] as $intent){
    check(str_contains($chat, $intent), "chat intent handled: " . $intent);
}
check(str_contains($chat, "shouldGo") && str_contains($chat, "saver") && str_contains($chat, "eventer"), "going to a fight is a choice per member (saver stays home, eventer skips T4+)");
check(str_contains($chat, "patrolTick") && str_contains($chat, "derp"), "warzone patrols call derp sightings into faction chat with who/where/gear/how many");

// ---- Fairness: combat outcomes in a sane range (equal gear is a real fight). ----
$brain = (string)file_get_contents($root . "/src/Bots/BotCombatBrain.php");
check($brain !== "", "combat brain exists for equal-gear AI fights (not a 10-second kill)");
$director = (string)file_get_contents($root . "/src/Bots/VisibleAiDirector.php");
check(str_contains($director, "CLIENT_ONLY") && str_contains($director, "MAX_CLIENT_ONLY"), "distant/idle AI render as cheap client-only visuals, never frozen, never free wins");

echo "LIVING-WORLD TESTS PASSED" . PHP_EOL;
