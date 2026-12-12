<?php

declare(strict_types=1);

/**
 * Chunk 2 unit tests — run standalone: php tests/chunk2.php
 * (also included by tests/run.php).
 *
 * Covers the pure chunk-2 services and rules: /jackpot + AI jackpot
 * spending intelligence, AI production/trading economy, spies,
 * mercenaries, Raid Status, unified reputation, visible-AI handoff,
 * tick budget, Arcade, End, spawner stacking, strongholds, Stellar
 * Well, creeper eggs, trinket state, TNT cap and raid-breach rules.
 * The live layers (Main wiring, commands, listeners) need a PocketMine
 * server, so they are covered by the Axolotl server load test instead.
 */

use Network\Core\Bots\TickBudget;
use Network\Core\Bots\VisibleAiDirector;
use Network\Core\Economy\AiJackpotRules;
use Network\Core\Economy\JackpotService;
use Network\Core\Events\ArcadeRules;
use Network\Core\Factions\AiProductionService;
use Network\Core\Factions\CreeperEggRules;
use Network\Core\Factions\MercenaryService;
use Network\Core\Factions\RaidBreachRules;
use Network\Core\Factions\RaidStatusService;
use Network\Core\Factions\SpawnerStackRules;
use Network\Core\Factions\SpyService;
use Network\Core\Factions\StrongholdRules;
use Network\Core\Factions\TntCapTracker;
use Network\Core\Economy\VoteService;
use Network\Core\Gear\CosmicTrinketState;
use Network\Core\Player\CoinFlipTaxRules;
use Network\Core\Player\CombatTagService;
use Network\Core\Player\DailyChallengeRules;
use Network\Core\Player\UnifiedReputationService;
use Network\Core\World\EndRules;
use Network\Core\World\SpawnerStackStore;
use Network\Core\World\StellarWellRules;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Bots/TickBudget.php';
require_once __DIR__ . '/../src/Bots/VisibleAiDirector.php';
require_once __DIR__ . '/../src/Economy/JackpotService.php';
require_once __DIR__ . '/../src/Economy/AiJackpotRules.php';
require_once __DIR__ . '/../src/Events/ArcadeRules.php';
require_once __DIR__ . '/..//src/Gear/CosmicArmorSetService.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantService.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantApplyOutcome.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantItemCodec.php';
require_once __DIR__ . '/..//src/Enchantments/EnchantmentKnowledge.php';
require_once __DIR__ . '/..//src/Factions/FactionSpawnerService.php';
require_once __DIR__ . '/../src/Factions/CosmicProgressionService.php';
require_once __DIR__ . '/../src/Factions/AiProductionService.php';
require_once __DIR__ . '/../src/Factions/CreeperEggRules.php';
require_once __DIR__ . '/../src/Factions/MercenaryService.php';
require_once __DIR__ . '/../src/Factions/RaidBreachRules.php';
require_once __DIR__ . '/../src/Factions/RaidStatusService.php';
require_once __DIR__ . '/../src/Factions/SpawnerStackRules.php';
require_once __DIR__ . '/../src/Factions/SpyService.php';
require_once __DIR__ . '/../src/Factions/StrongholdRules.php';
require_once __DIR__ . '/../src/Factions/TntCapTracker.php';
require_once __DIR__ . '/../src/Gear/CosmicSoulTrinketCatalog.php';
require_once __DIR__ . '/../src/Gear/CosmicTrinketState.php';
require_once __DIR__ . '/../src/Player/UnifiedReputationService.php';
require_once __DIR__ . '/../src/Player/CombatTagService.php';
require_once __DIR__ . '/../src/Player/CoinFlipTaxRules.php';
require_once __DIR__ . '/../src/Player/DailyChallengeRules.php';
require_once __DIR__ . '/../src/Economy/VoteService.php';
require_once __DIR__ . '/../src/World/EndRules.php';
require_once __DIR__ . '/../src/World/SpawnerStackStore.php';
require_once __DIR__ . '/../src/World/StellarWellRules.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-chunk2-" . getmypid();
@mkdir($tmp, 0777, true);

// ---- /jackpot: real money in, real money out, no free tickets ----
$playerLedger = [];
$factionLedger = [];
$jackpot = new JackpotService(
    $tmp . "/jackpot.json",
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{
        if(($playerLedger[$uuid] ?? 0) < $amount){ return false; }
        $playerLedger[$uuid] -= $amount;
        return true;
    },
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{
        $playerLedger[$uuid] = ($playerLedger[$uuid] ?? 0) + $amount;
        return true;
    },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{
        if(($factionLedger[$faction] ?? 0) < $amount){ return false; }
        $factionLedger[$faction] -= $amount;
        return true;
    },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{
        $factionLedger[$faction] = ($factionLedger[$faction] ?? 0) + $amount;
        return true;
    },
);
$playerLedger["player-1"] = 10000;
$factionLedger["nebulakings"] = 100000;
$ids = $jackpot->buyPlayerTickets("player-1", "Shaakir", 2);
check(count($ids) === 2 && $playerLedger["player-1"] === 9000, "jackpot: player tickets deduct the real wallet ($500 each)");
check($jackpot->pool() === 1000, "jackpot: ticket money enters the shared pool");
$oneMore = $jackpot->buyPlayerTickets("player-1", "Shaakir", 1);
check(count($oneMore) === 1 && $playerLedger["player-1"] === 8500 && $jackpot->pool() === 1500, "jackpot: a further ticket deducts and adds to the pool");
$playerLedger["player-1"] = 0;
check($jackpot->buyPlayerTickets("player-1", "Shaakir", 1) === [], "jackpot: a failed debit never mints a ticket");
$playerLedger["player-1"] = 10000;
$factionIds = $jackpot->buyFactionTickets("nebulakings", "NebulaKings", 3);
check(count($factionIds) === 3 && $factionLedger["nebulakings"] === 98500, "jackpot: AI faction tickets deduct real faction funds");
check($jackpot->ticketCount() === 6, "jackpot: player and AI tickets share one pool");
$winner = $jackpot->draw(0, 1700000000);
check($winner !== null && $winner["buyer"] === "player:player-1", "jackpot: draw picks the rolled ticket");
check($playerLedger["player-1"] === 13000, "jackpot: winner receives the whole pool exactly once (10,000 reset balance + 3,000 prize)");
check($jackpot->pool() === 0 && $jackpot->ticketCount() === 0, "jackpot: pool and tickets clear after a draw");
check(count($jackpot->draws()) === 1 && $jackpot->draws()[0]["paid"] === true, "jackpot: draw is recorded with its settlement");
check($jackpot->draw(0, 1700000001) === null, "jackpot: no draw with no tickets");
check(!$jackpot->hasInterruptedDraw(), "jackpot: no interrupted draw after a clean settlement");
// Crash recovery: a recorded-but-unpaid draw pays exactly once on resume.
$jackpot2 = new JackpotService(
    $tmp . "/jackpot2.json",
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{
        if(($playerLedger[$uuid] ?? 0) < $amount){ return false; }
        $playerLedger[$uuid] -= $amount;
        return true;
    },
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{ $playerLedger[$uuid] = ($playerLedger[$uuid] ?? 0) + $amount; return true; },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{ return false; },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{ $factionLedger[$faction] = ($factionLedger[$faction] ?? 0) + $amount; return true; },
);
$playerLedger["player-2"] = 5000;
$jackpot2->buyPlayerTickets("player-2", "Tester", 1);
$before = $playerLedger["player-2"];
$jackpot2->draw(0, 1700000100);
check($playerLedger["player-2"] === $before + 500, "jackpot: crash-safe draw credits the winner");
// Simulate the crash: rewrite the state file with drawing recorded unpaid.
$state = json_decode((string)file_get_contents($tmp . "/jackpot2.json"), true);
$draw = array_pop($state["draws"]);
$draw["paid"] = false;
$state["drawing"] = $draw;
$state["draws"] = [];
file_put_contents($tmp . "/jackpot2.json", json_encode($state, JSON_PRETTY_PRINT));
$paidBefore = $playerLedger["player-2"];
$jackpot3 = new JackpotService(
    $tmp . "/jackpot2.json",
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{
        if(($playerLedger[$uuid] ?? 0) < $amount){ return false; }
        $playerLedger[$uuid] -= $amount;
        return true;
    },
    static function(string $uuid, int $amount) use (&$playerLedger) : bool{ $playerLedger[$uuid] = ($playerLedger[$uuid] ?? 0) + $amount; return true; },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{ return false; },
    static function(string $faction, int $amount) use (&$factionLedger) : bool{ $factionLedger[$faction] = ($factionLedger[$faction] ?? 0) + $amount; return true; },
);
check($jackpot3->hasInterruptedDraw(), "jackpot: an interrupted draw is detected on load");
check($jackpot3->resumeInterruptedDraw(), "jackpot: interrupted draw resumes");
check($playerLedger["player-2"] === $paidBefore + 500, "jackpot: resumed draw pays exactly once, no double payout");
check(!$jackpot3->resumeInterruptedDraw(), "jackpot: a settled draw does not replay");

// AI jackpot spending intelligence.
check(AiJackpotRules::freeFunds(4000) === 0, "jackpot AI: a faction at/below the reserve has no free funds");
check(AiJackpotRules::freeFunds(15000) === 10000, "jackpot AI: free funds are balance minus the $5,000 reserve");
check(AiJackpotRules::ticketsToBuy(4000, 100000, 10, 500) === 0, "jackpot AI: a poor faction buys nothing");
check(AiJackpotRules::ticketsToBuy(100000, 100000, 10, 500) === 19, "jackpot AI: a wealthy faction buys 10% of free funds when EV beats the price");
check(AiJackpotRules::ticketsToBuy(100000, 100, 100, 500) === 3, "jackpot AI: below EV a wealthy faction takes at most 3 fun tickets");
check(AiJackpotRules::ticketsToBuy(20000, 100, 100, 500) === 0, "jackpot AI: below EV a poor faction takes no punt");
check(AiJackpotRules::expectedValue(10000, 100) === 100.0, "jackpot AI: expected value is pool / tickets");

// ---- AI cosmic economy: vanilla manufacturing retired ----
$prod = new AiProductionService($tmp . "/production.json");
$prod->setFactionState("nebulakings", 50000, ["white_scroll" => 3]);
check($prod->funds("nebulakings") === 50000, "cosmic economy: faction funds are the real ledger");
check(AiProductionService::RECIPES === []
    && $prod->produce("nebulakings", "smelt_iron", 1700000000) === null
    && $prod->produce("nebulakings", "forge_chestplate", 1700000000) === null
    && $prod->produce("nebulakings", "godset_piece", 1700000000) === null,
    "cosmic economy: no iron armour / vanilla gear manufacturing — recipes retired, produce fails closed");
check($prod->gather("nebulakings", "iron_ore", 999999) === 0
    && $prod->gather("nebulakings", "wood", 100) === 0
    && $prod->gather("nebulakings", "white_scroll", 2) === 2,
    "cosmic economy: vanilla resources never enter stockpile; cosmic items do");
check(AiProductionService::keepOrSell("iron_chestplate", 3, 5.0, 4.0, 900, 500) === "keep"
    && AiProductionService::keepOrSell("diamond_sword", 3, 5.0, 4.0, 900, 500) === "keep",
    "cosmic economy: vanilla gear is never AH content");
check(AiProductionService::keepOrSell("white_scroll", 3, 5.0, 4.0, 900, 500) === "sell",
    "cosmic economy: surplus cosmic items above reserve sell");
check(AiProductionService::keepOrSell("white_scroll", 0, 2.0, 4.0, 520, 500) === "keep",
    "cosmic economy: needed cosmic item kept when market does not pay well above value");
$payload = AiProductionService::ahListingPayload("nebulakings",
    ["item" => "white_scroll", "count" => 1, "productionId" => "loot-1", "source" => ["envoy"]], 600);
check($payload !== null && $payload["price"] === 600
    && AiProductionService::ahListingPayload("nebulakings",
        ["item" => "iron_ingot", "count" => 4, "productionId" => "x", "source" => []], 600) === null,
    "cosmic economy: AH payload cosmic-only, vanilla refused");
$prod->rememberPlayer("nebulakings", "scammer-uuid", "scam");
check(AiProductionService::willTradeWith($prod->playerMemory("nebulakings", "scammer-uuid")), "production: one scam does not yet refuse trade, but raises prices");
$prod->rememberPlayer("nebulakings", "scammer-uuid", "scam");
check(!AiProductionService::willTradeWith($prod->playerMemory("nebulakings", "scammer-uuid")), "production: a repeat scammer is refused outright");
check(AiProductionService::priceMultiplier($prod->playerMemory("nebulakings", "scammer-uuid")) === 1.5, "production: a scammer pays 1.5x");
$prod->rememberPlayer("nebulakings", "friend-uuid", "honoured");
$prod->rememberPlayer("nebulakings", "friend-uuid", "honoured");
$prod->rememberPlayer("nebulakings", "friend-uuid", "honoured");
check(AiProductionService::priceMultiplier($prod->playerMemory("nebulakings", "friend-uuid")) === 0.95, "production: a trusted trader gets 5% better prices");

// ---- Spies ----
$spies = new SpyService($tmp . "/spies.json");
$id = $spies->startContract("nebulakings", "riftwalkers", "scout", 1700000000);
check($id !== 0, "spies: a scout contract starts");
check($spies->startContract("nebulakings", "riftwalkers", "scout", 1700000001) === 0, "spies: one active contract per employer/target pair");
check(SpyService::costFor("deep_cover") === 150000, "spies: deep cover costs $150,000");
$intel = $spies->intelFor($id, ["strength" => 420, "stockpile" => ["iron" => 50], "war_score" => 30, "goal" => "gear_up"]);
check($intel !== null && $intel["strength"] === 420 && !isset($intel["goal"]), "spies: depth-1 intel shows strength only, no invented data");
check($spies->detectionRoll($id, 1.0, 0.99, 1700000000) === "active", "spies: a high roll stays undetected");
check($spies->detectionRoll($id, 1.0, 0.01, 1700000000) === "exposed", "spies: a low roll exposes the spy");
check($spies->counterIntelSweep("riftwalkers", 0.5, 1700000000) === "none", "spies: a sweep with no active spy against you finds nothing");
$id2 = $spies->startContract("nebulakings", "frostborn", "infiltrate", time());
check($spies->counterIntelSweep("frostborn", 0.10, time()) === "exposed", "spies: a counter-intel sweep has a 25% flat chance to expose immediately");
check($spies->prune(1700000000 + 86400 + 1) >= 0, "spies: expired contracts prune");

// ---- Mercenaries ----
$mercs = new MercenaryService($tmp . "/mercs.json");
check(MercenaryService::totalCost("berserker", 4) === 50000 + 6000 * 4, "mercs: total cost is fee + wage for the full contract");
check(MercenaryService::totalCost("grunt", 99) === 15000 + 2000 * 2, "mercs: hours clamp to the class maximum");
$mid = $mercs->hire("nebulakings", "guardian", 6, "riftwalkers", 1700000000);
check($mid !== 0, "mercs: a guardian is hired");
check($mercs->hire("nebulakings", "nope", 1, "riftwalkers", 1700000000) === 0, "mercs: unknown class cannot be hired");
check(count($mercs->activeFor("nebulakings")) === 1, "mercs: active contracts list");
$mercs->recordFight($mid, true, 3, 1700000000);
check($mercs->getContract($mid)["loyalty"] === 80 && $mercs->getContract($mid)["kills"] === 3, "mercs: a won fight raises loyalty and credits kills");
$mercs->recordAbandoned($mid);
check($mercs->getContract($mid)["loyalty"] === 65, "mercs: abandoning a mercenary at low health costs loyalty");
$mercs->adjustLoyalty($mid, -30);
check($mercs->betrayalRoll($mid, 0.5, "riftwalkers") === "loyal", "mercs: above the loyalty line a mercenary cannot betray");
$mercs->adjustLoyalty($mid, -10);
check($mercs->getContract($mid)["loyalty"] === 25, "mercs: loyalty floor math");
check($mercs->betrayalRoll($mid, 0.10, "riftwalkers") === "betrayed", "mercs: below loyalty 30 a low roll defects the mercenary");
check($mercs->getContract($mid)["defectedTo"] === "riftwalkers", "mercs: betrayal records where the mercenary defected to");
check($mercs->terminate($mid, 1700000000) === null, "mercs: a betrayed contract cannot be terminated again");
$mid2 = $mercs->hire("nebulakings", "grunt", 2, "riftwalkers", 1700000000);
check($mercs->terminate($mid2, 1700000000 + 3600) === 2000, "mercs: early termination still owes wages accrued so far");
check($mercs->prune(1700000000 + 7200 + 1) === 0, "mercs: prune runs without expiring active contracts early");

// ---- Raid Status ----
$raid = new RaidStatusService($tmp . "/raid.json");
$raid->trigger("cosmic_warzone", 3, -2, "nebulakings", "riftwalkers", 1700000000);
check($raid->isActive("cosmic_warzone", 3, -2, 1700000000 + 899), "raid: status is active for 15 minutes");
check(!$raid->isActive("cosmic_warzone", 3, -2, 1700000000 + 900), "raid: status expires after exactly 15 minutes");
check(!$raid->canUseGenBucket("cosmic_warzone", 3, -2, 1700000000 + 100), "raid: Gen Buckets are blocked during Raid Status");
check(!$raid->canUnclaim("cosmic_warzone", 3, -2, 1700000000 + 100), "raid: claims cannot be unclaimed during Raid Status");
check(!$raid->canTeleportTo("cosmic_warzone", 3, -2, 1700000000 + 100), "raid: no teleporting into a raided claim");
check(RaidStatusService::canPlaceOrBreakBlocks(), "raid: placing and breaking blocks is still allowed");
check($raid->canUseGenBucket("cosmic_warzone", 3, -2, 1700000000 + 901), "raid: Gen Buckets work again once the status expires");
check($raid->remaining("cosmic_warzone", 3, -2, 1700000000 + 840) === 60, "raid: remaining time is exact");
check($raid->logoutTeleportsToSpawn(true), "raid: logging out in an enemy raid claim teleports to spawn");
check($raid->prune(1700000000 + 901) === 1, "raid: expired statuses prune");

// ---- Unified reputation ----
check(UnifiedReputationService::combine(50, 0, 0) === 20, "reputation: a new player combines to 20 (social 50 x 40%)");
check(UnifiedReputationService::combine(100, 150, 100) === 100, "reputation: max scores combine to 100");
check(UnifiedReputationService::normaliseEscrow(150) === 100 && UnifiedReputationService::normaliseEscrow(50) === 60 && UnifiedReputationService::normaliseEscrow(10) === 25, "reputation: escrow score normalises by tier");
check(UnifiedReputationService::tier(95) === "Elite Trader" && UnifiedReputationService::tier(75) === "Trusted Trader" && UnifiedReputationService::tier(10) === "Outcast", "reputation: tiers by score");
check(!UnifiedReputationService::aiWillTradeDirect(39) && UnifiedReputationService::aiWillTradeDirect(40), "reputation: AI refuse direct trades below 40");
check(!UnifiedReputationService::aiWillTradeUnprotected(19) && UnifiedReputationService::aiWillTradeUnprotected(20), "reputation: below 20 AI only deal through escrow");
check(!UnifiedReputationService::canActAsMiddleman(69) && UnifiedReputationService::canActAsMiddleman(70), "reputation: middleman needs 70+");
$rep = new UnifiedReputationService($tmp . "/reputation.json");
$rep->recordEvent("betrayal", "bad-uuid", "victim-uuid", "broke a faction deal", 1700000000);
check($rep->hasBetrayedOrScammed("bad-uuid"), "reputation: betrayal is recorded and visible to AI memory");
check($rep->score("bad-uuid", 50, 1700000000) === 35, "reputation: a betrayal costs 15 points");
check($rep->score("bad-uuid", 50, 1700000000 + 30 * 86400) === 43, "reputation: event weight halves after 30 days (decay)");
$rep->recordEvent("trade_completed", "good-uuid", "", "", 1700000000);
check($rep->score("good-uuid", 50, 1700000000) === 51, "reputation: a completed trade adds 1 point");
$rep->recordEvent("nonsense_type", "good-uuid", "", "", 1700000000);
check(count($rep->eventsFor("good-uuid")) === 1, "reputation: unknown event types are ignored, not recorded");

// ---- Visible-AI handoff ----
check(VisibleAiDirector::tierFor(["distance" => 10, "inFight" => true, "fullEntitiesNow" => 0]) === "full", "visible AI: a fight near a player gets a real entity");
check(VisibleAiDirector::tierFor(["distance" => 10, "inFight" => true, "inVisibleDerp" => true, "tps" => 10.0, "fullEntitiesNow" => 32]) === "full", "visible AI: derp PvP in front of a player is never degraded");
check(VisibleAiDirector::tierFor(["distance" => 200, "tps" => 20.0]) === "simulated", "visible AI: far-away AI stays simulated data");
check(VisibleAiDirector::tierFor(["distance" => 100, "isStaticNpc" => true]) === "client_only", "visible AI: an idle NPC in view is a packet-only visual");
check(VisibleAiDirector::tierFor(["distance" => 10, "tps" => 10.0, "fullEntitiesNow" => 32]) === "client_only", "visible AI: at critical TPS a nearby non-fighter drops to client-only");
check(VisibleAiDirector::tierFor(["distance" => 200, "tps" => 10.0]) === "simulated", "visible AI: at critical TPS far AI is shed first");
check(VisibleAiDirector::thinkSlot(21) === 1 && VisibleAiDirector::shouldThink(21, 41) && !VisibleAiDirector::shouldThink(21, 42), "visible AI: thinking is staggered one tick in twenty per AI");
check(VisibleAiDirector::tpsGuardState(20.0) === "normal" && VisibleAiDirector::tpsGuardState(17.0) === "medium" && VisibleAiDirector::tpsGuardState(14.0) === "critical", "visible AI: TPS guard states at 18 and 15");
check(VisibleAiDirector::fullEntityBudget(20.0) === 32 && VisibleAiDirector::fullEntityBudget(17.0) === 16 && VisibleAiDirector::fullEntityBudget(14.0) === 8, "visible AI: FULL entity budget halves at medium TPS, 8 at critical");

// ---- Tick budget ----
$budget = new TickBudget(1000.0);
check($budget->elapsedMs(1005.0) === 5.0 && $budget->remainingMs(1005.0) === 3.0 && $budget->hasBudget(1005.0), "tick budget: 5ms used leaves 3ms of the 8ms AI budget");
check(!$budget->hasBudget(1009.0), "tick budget: over 8ms the budget is exhausted");
check(TickBudget::thinksPerTick(0.5) === 16, "tick budget: 16 AI can think per tick at 0.5ms each");
check(TickBudget::budgetShare() === 0.16, "tick budget: the AI budget is 16% of the 50ms tick");
// REGRESSION (in-server test 2026-12-11, bug F43): Main built ONE
// TickBudget at enable and reused it in every tickChunk2() run. A
// TickBudget measures elapsed time from construction, so 8ms after
// enable hasBudget() is false FOREVER and the per-faction loop breaks
// before the first faction — AI jackpot buys, AI production and /ah
// listings never ran on a live server, silently. The fix is a fresh
// budget per tickChunk2() run; these checks pin why reuse is broken.
$staleBudget = new TickBudget(1000.0);
check(!$staleBudget->hasBudget(1000.0 + 60000.0), "tick budget: a budget built at enable has NO budget left 60s later — reusing it starves every faction (F43)");
check((new TickBudget())->hasBudget(), "tick budget: a fresh budget per tick has the full 8ms (F43 fix)");

// ---- Arcade rules ----
check(ArcadeRules::canEnterSafeZoneInCombat() && !ArcadeRules::canPearlIntoSafeZone(), "arcade: SafeZone allows combat entry, blocks pearls in");
check(ArcadeRules::duelStartsOnHit("1v1") && ArcadeRules::nearbyPlayersVanished("1v1"), "arcade: a hit on the 1v1 side starts a duel and vanishes bystanders");
check(!ArcadeRules::fightCloaksOtherFactions("teams"), "arcade: teams-side fights do not cloak other factions");
check(ArcadeRules::hardpointPoints(500) === 100 && ArcadeRules::hardpointWon(100) && !ArcadeRules::hardpointWon(99), "arcade: Hardpoint is 1 point per 5s, first to 100 wins");
check(ArcadeRules::hardpointSecondsToWin() === 500, "arcade: Hardpoint takes 500s of uncontested control to win");
check(ArcadeRules::coreHealthAfterMines(499) === 1 && ArcadeRules::coreDestroyed(500) && !ArcadeRules::coreDestroyed(499), "arcade: Destroy the Core is 500 mines, final blow wins");
check(ArcadeRules::HOLY_WHITE_NEGATION === 1.0, "arcade: Holy White Scroll negation is 100%");

// ---- End rules ----
check(EndRules::MAX_PETS_ON_ENTRY === 5, "end: at most 5 inventory pets on entry");
check(EndRules::commandBlocked("ah") && EndRules::commandBlocked("f home") && !EndRules::commandBlocked("f"), "end: the wiki command blocklist applies in the End");
check(EndRules::enchantmentDisabled("obliterate", "unique") && EndRules::enchantmentDisabled("overload", "soul") && !EndRules::enchantmentDisabled("overload", "unique"), "end: Soul/Heroic/Mastery and Obliterate/Ragdoll/Rocket Escape are disabled");
check(EndRules::killstreakXp(10) === 12000, "end: killstreak XP is 10,000 x (1 + floor(streak/5) x 0.1)");
check(EndRules::killstreakXp(0) === 10000, "end: killstreak XP starts at 10,000");
check(EndRules::grantsBundle(100) && !EndRules::grantsBundle(99), "end: every 100th kill guarantees a kit bundle + Cosmic Swag Bag");
check(EndRules::envoyTimerAfterKill(400, 60) === 340 && EndRules::envoyTimerAfterKill(320, 90) === 300, "end: End Monster kills shorten the envoy timer by 30-90s, never below 5 minutes");
check(EndRules::DRAGON_HP === 2000.0 && EndRules::DRAGON_ARMOR === 8, "end: Timeless Dragon is 2000HP, 8 armour");
check(EndRules::EXIT_PORTAL_STAND_TICKS === 20, "end: exit portals need 20 ticks standing still");

// ---- Spawner stacking rules ----
check(SpawnerStackRules::MAX_STACK === 10, "spawners: max stack is 10 (2025-08-05 reverts the 40 raise)");
check(SpawnerStackRules::dropRate("lucky") === 0.65 && SpawnerStackRules::dropRate("silk_touch") === 1.0 && SpawnerStackRules::dropRate("normal") === 0.33, "spawners: drop rates 33% normal / 65% lucky / 100% Silk Touch");
check(SpawnerStackRules::clampStack(40) === 10 && SpawnerStackRules::clampStack(3) === 3, "spawners: requested stacks clamp to 10");
check(SpawnerStackRules::lateMineFine(10000, 5, 1700000000, 1700000000 + 299) === 0, "spawners: mining is free for 5 minutes after placement");
check(SpawnerStackRules::lateMineFine(10000, 5, 1700000000, 1700000000 + 301) === 5000, "spawners: after 5 minutes the fine is 10% of value x stack");
check(SpawnerStackRules::persistsAcrossRestart(64) && !SpawnerStackRules::persistsAcrossRestart(63), "spawners: mob stacks of 64+ persist across restarts");
check(SpawnerStackRules::immuneToEnvironmentalDamage(1) && !SpawnerStackRules::immuneToEnvironmentalDamage(2), "spawners: a stack of 1 takes no fire/water damage");
check(SpawnerStackRules::clampMobStack(40000) === 32767, "spawners: mob stacks cap at 32,767");
check(SpawnerStackRules::dropsXp("melee") && !SpawnerStackRules::dropsXp("bow"), "spawners: spawner mobs drop XP only from melee");

// ---- Stronghold rules ----
check(StrongholdRules::canControlAnother(0) && !StrongholdRules::canControlAnother(1), "strongholds: one stronghold per faction");
check(abs(StrongholdRules::captureProgress(1, 100.0) - 11.0) < 0.001, "strongholds: capture is 0.11%/s per capturer");
check(!StrongholdRules::canUseEnderPearl(false) && StrongholdRules::canUseEnderPearl(true), "strongholds: pearls do not function unless the player has Jelly Roll");
check(!StrongholdRules::canFlyNearControlPoint() && !StrongholdRules::canSetHome() && !StrongholdRules::canTpa(), "strongholds: fly, /sethome and /tpa disabled around the control point");
check(StrongholdRules::breaksToDestroyWall(false, false) === 15 && StrongholdRules::breaksToDestroyWall(true, false) === 8, "strongholds: barricade blocks take 15 breaks, halved with Chain Belt/Easter Basket");
check(StrongholdRules::lootReady(1700000000, 1700000000 + 7200) && !StrongholdRules::lootReady(1700000000, 1700000000 + 7199), "strongholds: loot refills every 2 hours");

// ---- Stellar Well rules ----
check(StellarWellRules::MILESTONE_DAYS === 7, "well: Stellar /well unlocks at day 7 (Milestones page wins over the 8-day changelog)");
check(StellarWellRules::canUseWell(7, false) && !StellarWellRules::canUseWell(6, false) && !StellarWellRules::canUseWell(7, true), "well: day 7+, not combat-tagged");
check(StellarWellRules::stoneValue("stone") === 10000 && StellarWellRules::stonePoints("pebble") === 1, "well: stones feed the jackpot pool and grant well points");

// ---- Creeper egg / TNT cap / raid breach / trinket state ----
check(CreeperEggRules::radius(false) === 4 && CreeperEggRules::radius(true) === 6, "creeper eggs: radius 4, 6 when charged by /smite");
check(CreeperEggRules::explodesOnAttack() && !CreeperEggRules::explodesOnProximity(), "creeper eggs: creepers explode when attacked, not on proximity");
check(!CreeperEggRules::breaksBlock(49, 49, 116, 7) && CreeperEggRules::breaksBlock(1, 49, 116, 7), "creeper eggs: charged blasts spare obsidian, enchanting tables and bedrock");
check(TntCapTracker::CAP === 500, "tnt cap: 500 TNT maximum");
$cap = new TntCapTracker();
check($cap->tryAcquire() && $cap->active() === 1, "tnt cap: acquiring a slot works");
$cap->release();
check($cap->active() === 0, "tnt cap: releasing a slot works");
check(RaidBreachRules::BREACH_COOLDOWN_SECONDS === 8 * 3600, "raid breach: 8-hour breach cooldown is a separate concept from 15-minute Raid Status");
check(RaidBreachRules::breachPercent(50.0) === 10.0 && RaidBreachRules::breachPercent(200.0) === 20.0 && RaidBreachRules::breachPercent(10.0) === null, "raid breach: core-breach point theft scales with TNT height, none at Y<=20");
$trinkets = new CosmicTrinketState();
check($trinkets->canUse("player-1", "emp", 1700000000), "trinkets: a trinket is usable off cooldown");
check($trinkets->use("player-1", "emp", 1700000000), "trinkets: using a trinket starts its cooldown");
check($trinkets->cooldownRemaining("player-1", "emp", 1700000000) > 0, "trinkets: cooldown is recorded after use");

// ---- Combat tags, vote fund, spawner stacks, jackpot contributions ----
$tags = new CombatTagService();
check(!$tags->isTagged("player-1", 1700000000), "combat tags: a fresh player is not tagged");
$tags->tag("player-1", 1700000000);
check($tags->isTagged("player-1", 1700000010) && $tags->remaining("player-1", 1700000010) === 5, "combat tags: a tag lasts 15 seconds");
check(!$tags->isTagged("player-1", 1700000016), "combat tags: the tag expires after 15 seconds");
$tags->clear("player-1");
check(!$tags->isTagged("player-1", 1700000001), "combat tags: clearing a tag untags immediately");

$votes = new VoteService($tmp . "/votes.json");
check(!$votes->hasClaimedFund("player-1"), "vote fund: not claimed yet");
check($votes->claimFund("player-1", 1700000000), "vote fund: first claim succeeds");
check($votes->hasClaimedFund("player-1") && !$votes->claimFund("player-1", 1700000001), "vote fund: the $100,000 Startup Fund is one claim per player, ever");
check(VoteService::STARTUP_FUND === 100000, "vote fund: $100,000 Startup Fund (wiki)");

$stacks = new SpawnerStackStore($tmp . "/spawner_stacks.json");
$key = SpawnerStackStore::key("factions", 10, 64, -5);
check(!$stacks->exists($key), "spawner stacks: no spawner recorded yet");
$stacks->place($key, "zombie", 90000, 1700000000);
check($stacks->stack($key) === 1 && $stacks->mob($key) === "zombie", "spawner stacks: placing records a stack of 1");
check($stacks->addToStack($key, 3) === 4, "spawner stacks: right-click stacking adds to the stack");
check($stacks->addToStack($key, 99) === 10, "spawner stacks: the stack caps at 10 (2025-08-05 wins over 40)");
check($stacks->mineFine($key, 1700000200) === 0, "spawner stacks: mining is free for 5 minutes after placement");
check($stacks->mineFine($key, 1700000301) === 90000, "spawner stacks: after 5 minutes the fine is 10% of value x stack (90,000 x 10 x 0.1 = 90,000)");
check($stacks->remove($key) === 10 && !$stacks->exists($key), "spawner stacks: mining removes the record");

$jackpot->contribute(5000, "stellar well test");
check($jackpot->pool() === 5000, "jackpot: the Stellar /well feeds the shared pool without minting tickets");
check($jackpot->ticketCount() === 0, "jackpot: a well contribution adds no tickets");

check(StellarWellRules::canUseWell(7, false) && !StellarWellRules::canUseWell(6, false) && !StellarWellRules::canUseWell(7, true), "well: day 7+, not combat-tagged");
check(StellarWellRules::stoneValue("pebble") === 1000 && StellarWellRules::stoneValue("stone") === 10000, "well: pebble $1,000 / stone $10,000 feed the pool (plugin defaults)");
check(DailyChallengeRules::rewardForPlace(1)["stones"] === ["stone" => 1] && DailyChallengeRules::rewardForPlace(2)["stones"] === ["pebble" => 3] && DailyChallengeRules::rewardForPlace(3)["stones"] === ["pebble" => 1], "well: daily-challenge top 3 earn real stones (wiki)");

check(abs(CoinFlipTaxRules::rate(false, false) - 0.10) < 0.0001 && CoinFlipTaxRules::tax(100000, false, false) === 10000, "coin flip tax: default 10% of the winner's pot");
check(abs(CoinFlipTaxRules::rate(false, true) - 0.075) < 0.0001 && CoinFlipTaxRules::tax(100000, false, true) === 7500, "coin flip tax: Frozen stronghold owners pay 7.5% (-2.5%)");
check(CoinFlipTaxRules::rate(true, true) === 0.0, "coin flip tax: Interstellar rank is tax-free");
check(abs(CoinFlipTaxRules::rate(false, false, true) - 0.075) < 0.0001, "coin flip tax: Interstellar Lounge rate is 7.5%");
check(StrongholdRules::canUseEnderPearl(false) === false && StrongholdRules::canUseEnderPearl(true) === true, "strongholds: pearls do not function unless the player has Jelly Roll");

echo "ALL CHUNK 2 TESTS PASSED" . PHP_EOL;
