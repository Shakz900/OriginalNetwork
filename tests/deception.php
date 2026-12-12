<?php

declare(strict_types=1);

/**
 * Deception tests — run standalone: php tests/deception.php
 * (NOT included by tests/run.php — the parent runs the full suite.)
 *
 * Covers the deliberate-AI-deception system (2026-12-11, Shaakir):
 * when AI may deceive, how it deceives, AI-vs-AI escrow scams inside
 * the REAL escrow state machine, detection/verify, consequences,
 * /report + evidence, new-player protection, value cap, budget/cooldown
 * and the vouched-middleman immunity hook.
 * The live layers (Main wiring, ReportCommand) need a PocketMine
 * server, so they are covered by php -l + the Axolotl server load test
 * instead.
 */

use Network\Core\Bots\BotMemory;
use Network\Core\Economy\DeceptionConfig;
use Network\Core\Economy\DeceptionService;
use Network\Core\Economy\EscrowDeal;
use Network\Core\Economy\EscrowStore;
use Network\Core\Economy\ReportService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Player\UnifiedReputationService;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Bots/BotMemory.php';
require_once __DIR__ . '/../src/Factions/AiFactionPersonality.php';
require_once __DIR__ . '/..//src/Gear/CosmicArmorSetService.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantService.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantApplyOutcome.php';
require_once __DIR__ . '/..//src/Enchantments/CosmicEnchantItemCodec.php';
require_once __DIR__ . '/..//src/Enchantments/EnchantmentKnowledge.php';
require_once __DIR__ . '/..//src/Factions/FactionSpawnerService.php';
require_once __DIR__ . '/../src/Factions/CosmicProgressionService.php';
require_once __DIR__ . '/../src/Factions/AiProductionService.php';
require_once __DIR__ . '/../src/Player/UnifiedReputationService.php';
require_once __DIR__ . '/../src/Economy/EscrowDeal.php';
require_once __DIR__ . '/../src/Economy/EscrowStore.php';
require_once __DIR__ . '/../src/Economy/DeceptionConfig.php';
require_once __DIR__ . '/../src/Economy/DeceptionService.php';
require_once __DIR__ . '/../src/Economy/ReportService.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-deception-" . getmypid();
@mkdir($tmp, 0777, true);
$now = 1700000000;

function freshRep(string $tmp, string $name, int $now) : UnifiedReputationService{
    return new UnifiedReputationService($tmp . "/" . $name . ".json");
}

/** Build a ready-to-scam AI-AI escrow deal record in the store. */
function aiDeal(EscrowStore $store, int $id, string $scammer, string $victim, array $extra = []) : array{
    $deal = EscrowDeal::create(
        $id, $scammer, $scammer, $victim, $victim,
        EscrowDeal::parseOffer("5000") ?? [], EscrowDeal::parseOffer("10000") ?? [],
        1700000000, 1700000000 + 86400, false, 300
    );
    $deal["status"] = EscrowDeal::STATUS_ACTIVE;
    foreach($extra as $k => $v){ $deal[$k] = $v; }
    $store->putDeal($deal);
    return $deal;
}

// ---- 1. WHEN: contexts, archetypes, decideDeception() ----
$rep = freshRep($tmp, "rep1", $now);
$svc = new DeceptionService($tmp . "/deception1.json", new DeceptionConfig(), $rep);
check(DeceptionService::isProtectedContext("escrow"), "deception: escrow is a protected context");
check(DeceptionService::isProtectedContext("jackpot"), "deception: jackpot is a protected context");
check(DeceptionService::isProtectedContext("ah"), "deception: /ah is a protected context");
check(!DeceptionService::isProtectedContext("unprotected_trade"), "deception: unprotected trade is not protected");
check(DeceptionService::baseChance("opportunistic") > DeceptionService::baseChance("defensive"), "deception: opportunistic AI deceives more readily than defensive AI");
check(DeceptionService::baseChance("trader") > DeceptionService::baseChance("aggressive"), "deception: trader AI deceives more readily than aggressive AI");

$ctx = ["aiId" => "faction-x", "archetype" => "opportunistic", "context" => "unprotected_trade", "kind" => "fake_promise", "gain" => 0, "value" => 1000, "detectionLikelihood" => 0.25, "now" => $now];
$d = $svc->decideDeception($ctx, 0.10);
check($d["allowed"] && $d["willDeceive"], "deception: opportunistic AI deceives on a low roll (chance " . $d["chance"] . ")");
$d = $svc->decideDeception($ctx, 0.90);
check($d["allowed"] && !$d["willDeceive"], "deception: same AI declines on a high roll");
$d = $svc->decideDeception(array_merge($ctx, ["context" => "escrow"]), 0.0);
check(!$d["allowed"] && $d["reason"] === "protected_context:escrow", "deception: escrow context is always denied, even on roll 0");
$d = $svc->decideDeception(array_merge($ctx, ["context" => "jackpot"]), 0.0);
check(!$d["allowed"], "deception: jackpot context is always denied");
$d = $svc->decideDeception(array_merge($ctx, ["isProtectedPlayer" => true]), 0.0);
check(!$d["allowed"] && $d["reason"] === "protected_player", "deception: protected player is always denied");
$d = $svc->decideDeception(array_merge($ctx, ["value" => DeceptionService::MAX_VALUE_PER_DECEPTION + 1]), 0.0);
check(!$d["allowed"] && $d["reason"] === "value_over_cap", "deception: value over the per-deception cap is denied");

// Disabled config + severity cap.
$off = new DeceptionService($tmp . "/deception-off.json", new DeceptionConfig(false));
check(!$off->decideDeception($ctx, 0.0)["allowed"], "deception: disabled config denies everything");
$lowOnly = new DeceptionService($tmp . "/deception-low.json", new DeceptionConfig(true, DeceptionConfig::SEVERITY_LOW));
check(!$lowOnly->decideDeception(array_merge($ctx, ["kind" => "item_swap"]), 0.0)["allowed"], "deception: medium-severity item swap denied when max severity is low");
check($lowOnly->decideDeception(array_merge($ctx, ["kind" => "lowball_bait"]), 0.0)["allowed"], "deception: low-severity lowball bait allowed when max severity is low");

// ---- 2. Budget + cooldown ----
$svc2 = new DeceptionService($tmp . "/deception2.json", new DeceptionConfig(), freshRep($tmp, "rep2", $now));
$svc2->recordAttempt("faction-y", "fake_promise", "player-1", 1000, $now);
check($svc2->cooldownRemaining("faction-y", $now) === DeceptionService::COOLDOWN_AFTER_DECEPTION_SECONDS, "deception: 1h cooldown starts after any deception attempt");
check($svc2->budgetRemaining("faction-y", $now) === DeceptionService::MAX_DECEPTIONS_PER_DAY - 1, "deception: budget drops by one per attempt");
$d = $svc2->decideDeception(array_merge($ctx, ["aiId" => "faction-y"]), 0.0);
check(!$d["allowed"] && $d["reason"] === "cooldown", "deception: cooldown blocks the next deception");
$svc2->recordAttempt("faction-y", "fake_promise", "player-1", 1000, $now + 3600);
$svc2->recordAttempt("faction-y", "fake_promise", "player-1", 1000, $now + 7200);
check($svc2->budgetRemaining("faction-y", $now + 7200) === 0, "deception: daily budget (3/day) is exhausted after 3 attempts");
$d = $svc2->decideDeception(array_merge($ctx, ["aiId" => "faction-y", "now" => $now + 10800]), 0.0);
check(!$d["allowed"] && $d["reason"] === "daily_budget_exhausted", "deception: daily budget exhaustion denies, with a reason");

// ---- 3. Player escrow immunity: deal untouched ----
$store3 = new EscrowStore($tmp . "/escrow3.json");
$deal3 = aiDeal($store3, 101, "faction-a", "faction-b");
$before = json_encode($store3->getDeal(101));
$r = $svc->attemptPlayerEscrowDeception($deal3, "faction-a");
check($r["outcome"] === "refused_player_escrow_immune" && $r["dealChanged"] === false, "deception: player escrow deception is refused");
check(json_encode($store3->getDeal(101)) === $before, "deception: refused player-escrow deception leaves the deal record byte-identical");

// ---- 4. AI-AI escrow scam, UNDETECTED: real effect ----
$rep4 = freshRep($tmp, "rep4", $now);
$store4 = new EscrowStore($tmp . "/escrow4.json");
$ledgers4 = ["faction-a" => 100000, "faction-b" => 100000];
$grudges4 = [];
$svc4 = new DeceptionService(
    $tmp . "/deception4.json", new DeceptionConfig(), $rep4, null, $store4,
    static function(string $f, int $a) use (&$ledgers4) : bool{ if(($ledgers4[$f] ?? 0) < $a){ return false; } $ledgers4[$f] -= $a; return true; },
    static function(string $f, int $a) use (&$ledgers4) : bool{ $ledgers4[$f] = ($ledgers4[$f] ?? 0) + $a; return true; },
    static function(string $victim, string $scammer, int $a) use (&$grudges4) : void{ $grudges4[$victim][$scammer] = ($grudges4[$victim][$scammer] ?? 0) + $a; },
);
$deal4 = aiDeal($store4, 201, "faction-a", "faction-b");
$swap = ["promisedItem" => "God Set Chestplate", "actualItem" => "Diamond Chestplate", "promisedValue" => 15000, "actualValue" => 900, "promisedMoney" => 10000, "actualMoney" => 10000];
$out = $svc4->attemptAiEscrowScam($deal4, "faction-a", "faction-b", $swap, 0.99, $now);
check($out["outcome"] === "scam_undetected", "ai-escrow-scam: undetected on a high detection roll");
check($out["gain"] === 14100, "ai-escrow-scam: gain is promised minus actual value ($14,100)");
check($ledgers4["faction-b"] === 100000 - 14100 && $ledgers4["faction-a"] === 100000 + 14100, "ai-escrow-scam: victim faction funds fall and scammer funds rise by the real gain");
check($rep4->score("faction-a", 50, $now) === 30, "ai-escrow-scam: scammer unified reputation drops by scam weight (-20)");
check(($grudges4["faction-b"]["faction-a"] ?? 0) === DeceptionService::GRUDGE_ON_SCAMMED, "ai-escrow-scam: victim faction gains a grudge against the scammer");
$journal4 = $store4->journal(50);
$found = false;
foreach($journal4 as $e){ if(($e["action"] ?? "") === "ai-escrow-scam" && (int)($e["deal_id"] ?? 0) === 201){ $found = true; } }
check($found, "ai-escrow-scam: undetected scam is recorded in the escrow journal");
$after4 = $store4->getDeal(201);
check(is_array($after4["deception"] ?? null) && ($after4["deception"]["actualItem"] ?? "") === "Diamond Chestplate", "ai-escrow-scam: deal record is annotated with the swap");
check(!$svc4->isBarredFromDirectTrades("faction-a", $now), "ai-escrow-scam: undetected scammer is NOT barred (nobody caught them in the act)");
check($svc4->cooldownRemaining("faction-a", $now) > 0, "ai-escrow-scam: 1h deception cooldown still applies after an undetected scam");

// ---- 5. AI-AI escrow scam, DETECTED: dispute + consequences ----
$rep5 = freshRep($tmp, "rep5", $now);
$store5 = new EscrowStore($tmp . "/escrow5.json");
$ledgers5 = ["faction-a" => 100000, "faction-b" => 100000];
$svc5 = new DeceptionService(
    $tmp . "/deception5.json", new DeceptionConfig(), $rep5, null, $store5,
    static function(string $f, int $a) use (&$ledgers5) : bool{ $ledgers5[$f] -= $a; return true; },
    static function(string $f, int $a) use (&$ledgers5) : bool{ $ledgers5[$f] += $a; return true; },
);
$deal5 = aiDeal($store5, 202, "faction-a", "faction-b");
$out5 = $svc5->attemptAiEscrowScam($deal5, "faction-a", "faction-b", $swap, 0.0, $now);
check($out5["outcome"] === "scam_detected" && $out5["detected"] === true, "ai-escrow-scam: detected on a zero detection roll");
check($out5["gain"] === 0 && $ledgers5["faction-a"] === 100000 && $ledgers5["faction-b"] === 100000, "ai-escrow-scam: detected scam moves no money");
check($store5->getDeal(202)["status"] === EscrowDeal::STATUS_DISPUTED, "ai-escrow-scam: detected scam freezes the deal as disputed in the real state machine");
check($rep5->score("faction-a", 50, $now) === 42, "ai-escrow-scam: detected attempt costs scam_attempt (-8)");
check($svc5->isBarredFromDirectTrades("faction-a", $now), "ai-escrow-scam: detected scammer is barred from direct trades");
check($svc5->barUntil("faction-a") === $now + DeceptionService::BAR_AFTER_DETECTED_ATTEMPT_SECONDS, "ai-escrow-scam: detected-attempt bar lasts 12h");

// ---- 6. Middleman + player-party immunity ----
$rep6 = freshRep($tmp, "rep6", $now);
$store6 = new EscrowStore($tmp . "/escrow6.json");
$svc6 = new DeceptionService($tmp . "/deception6.json", new DeceptionConfig(), $rep6, null, $store6);
$deal6 = aiDeal($store6, 203, "faction-a", "faction-b", ["vouched_middleman" => true]);
check($svc6->hasVouchedMiddleman($deal6), "ai-escrow-scam: vouched middleman is detected on the deal");
$out6 = $svc6->attemptAiEscrowScam($deal6, "faction-a", "faction-b", $swap, 0.99, $now);
check($out6["outcome"] === "refused" && $out6["reason"] === "vouched_middleman_immune", "ai-escrow-scam: vouched-middleman deal refuses the scam");
check($store6->getDeal(203)["status"] === EscrowDeal::STATUS_ACTIVE, "ai-escrow-scam: middleman-immune deal is untouched");
$playerUuid = "11111111-2222-3333-4444-555555555555";
$deal6b = aiDeal($store6, 204, $playerUuid, "faction-b");
$out6b = $svc6->attemptAiEscrowScam($deal6b, $playerUuid, "faction-b", $swap, 0.99, $now);
check($out6b["outcome"] === "refused" && $out6b["reason"] === "player_party_immune", "ai-escrow-scam: a deal with a player party can never be an AI-AI scam");
$deal6c = aiDeal($store6, 205, "faction-a", "faction-b");
$deal6c["status"] = EscrowDeal::STATUS_COMPLETED;
$store6->putDeal($deal6c);
$out6c = $svc6->attemptAiEscrowScam($deal6c, "faction-a", "faction-b", $swap, 0.99, $now);
check($out6c["outcome"] === "refused", "ai-escrow-scam: a completed deal cannot be scammed");

// ---- 7. Detection / verify catches a swapped item ----
$ver = DeceptionService::verifyOffer(
    ["item" => "God Set Chestplate", "count" => 1, "value" => 15000, "price" => 10000],
    ["item" => "Diamond Chestplate", "count" => 1, "value" => 900, "price" => 10000]
);
check(!$ver["clean"] && count($ver["discrepancies"]) === 2, "verify: swapped item + value mismatch are both reported");
check($ver["discrepancies"][0]["field"] === "item" && $ver["discrepancies"][0]["promised"] === "God Set Chestplate", "verify: discrepancy names the promised vs actual item");
$verClean = DeceptionService::verifyOffer(["item" => "Diamond Sword", "price" => 500], ["item" => "Diamond Sword", "price" => 500]);
check($verClean["clean"], "verify: an honest offer verifies clean");
check(str_contains(DeceptionService::warningLine(10, ["scam" => 2]), "HIGH RISK"), "warning: low-rep repeat scammer shows HIGH RISK");
check(str_contains(DeceptionService::warningLine(85, ["honoured" => 3]), "Trusted"), "warning: high-rep honoured trader shows Trusted");
$offer = $svc->makeDeceptiveOffer("faction-a", "item_swap",
    ["item" => "God Set Chestplate", "count" => 1, "value" => 15000],
    ["item" => "Diamond Chestplate", "count" => 1, "value" => 900], 10000, 10000, $now);
check($offer["gain"] === 14100 && $offer["promised"]["item"] !== $offer["actual"]["item"] && $offer["tell"] !== "", "deception: deceptive offer carries promised vs actual plus a tell");

// ---- 8. Consequences + trust rebuilding ----
$rep8 = freshRep($tmp, "rep8", $now);
$prod8 = new AiProductionService($tmp . "/prod8.json");
$svc8 = new DeceptionService($tmp . "/deception8.json", new DeceptionConfig(), $rep8, $prod8);
$svc8->applyConsequences("faction-a", $playerUuid, "scam", $now);
check($rep8->score("faction-a", 50, $now) === 30, "consequences: caught scam drops reputation by 20");
check($svc8->isBarredFromDirectTrades("faction-a", $now), "consequences: caught scammer is barred from direct trades");
check(AiProductionService::priceMultiplier($prod8->playerMemory("faction-a", $playerUuid)) === 1.5, "consequences: scammer charges the victim 1.5x afterwards");
$prod8->rememberPlayer("faction-a", $playerUuid, "scam");
check(!AiProductionService::willTradeWith($prod8->playerMemory("faction-a", $playerUuid)), "consequences: AI refuses to trade after 2 scams");
$svc8->recordHonoured("faction-a", $playerUuid, $now + 10);
check($rep8->score("faction-a", 50, $now + 10) === 32, "consequences: an honoured deal rebuilds reputation (+2)");
check($prod8->playerMemory("faction-a", $playerUuid)["honoured"] === 1, "consequences: honoured deal is remembered in AI player memory");
check($svc8->prune($now + DeceptionService::BAR_AFTER_CAUGHT_SECONDS + 1) === 1, "consequences: expired bars are pruned by the tick");

// BotMemory: victim remembers the scammer, never as unknown.
$mem = new BotMemory();
DeceptionService::recordScamInBotMemory($mem, "faction-a");
check($mem->grudgeAgainst("faction-a") > 0, "memory: BotMemory grudge rises against a scammer");
check($mem->getRelation("faction-a") === "enemy", "memory: BotMemory marks a scammer as enemy");
check($mem->topGrudge() === "faction-a", "memory: repeat scammer surfaces as the top grudge");

// ---- 9. New-player protection + value cap ----
check(DeceptionService::isProtectedPlayerStatic($now - 100, $now, 0), "protection: a player with 0 trades is protected");
check(DeceptionService::isProtectedPlayerStatic($now - 100, $now, 5), "protection: a player in their first hour is protected even with trades");
check(!DeceptionService::isProtectedPlayerStatic($now - 7200, $now, 5), "protection: an established player (2h, 5 trades) is not protected");
check($svc->withinValueCap(DeceptionService::MAX_VALUE_PER_DECEPTION), "cap: exactly the cap is allowed");
check(!$svc->withinValueCap(DeceptionService::MAX_VALUE_PER_DECEPTION + 1), "cap: one dollar over the cap is refused");
check(!DeceptionService::mayTargetItem(true, false), "cap: a player's only god set can never be targeted");
check(!DeceptionService::mayTargetItem(false, true), "cap: an irreplaceable item can never be targeted");
check(DeceptionService::mayTargetItem(false, false), "cap: an ordinary item may be targeted");

// ---- 10. /report + evidence ----
$rep10 = freshRep($tmp, "rep10", $now);
$dec10 = new DeceptionService($tmp . "/deception10.json", new DeceptionConfig(), $rep10);
$reports = new ReportService($tmp . "/reports10.json", $rep10, $dec10);
$bare = $reports->submit("reporter-uuid", "Shaakir", "faction-a", "FactionA", "he scammed me", ["reason" => "he scammed me"], $now);
check($bare === 0 && $reports->lastError() !== "", "report: typed claims alone (no real evidence) are rejected");
$weakEv = ReportService::buildEvidenceFromTrade("manual:reporter-uuid:1", "reporter-uuid", "faction-a", "God Set", "Wooden Sword", 15000, 100, $now);
$id1 = $reports->submit("reporter-uuid", "Shaakir", "faction-a", "FactionA", "promised god set, gave wooden sword", $weakEv, $now);
check($id1 > 0, "report: a report with a real trade snapshot is accepted");
check($reports->getReport($id1)["evidenceStrength"] === "strong", "report: verified trade evidence is strong");
$idDup = $reports->submit("reporter-uuid", "Shaakir", "faction-a", "FactionA", "again", $weakEv, $now);
check($idDup === 0, "report: 10-minute cooldown blocks a second report from the same reporter");
$dealEv = ReportService::buildEvidenceFromEscrowDeal(
    ["id" => 301, "creator_uuid" => "reporter-uuid", "creator_name" => "Shaakir", "counterparty_uuid" => "faction-a", "counterparty_name" => "FactionA", "status" => "completed"],
    "God Set Chestplate", "Diamond Chestplate", 15000, 900, $now
);
check(ReportService::evidenceIsValid($dealEv), "report: escrow-deal evidence validates");
$id2 = $reports->submit("reporter-uuid", "Shaakir", "faction-a", "FactionA", "escrow deal swap", $dealEv, $now + 1000);
check($id2 > 0 && $reports->openCount() === 2, "report: a second report after the cooldown is accepted");
check($reports->resolve($id1, "Staff", "upheld", false, $now + 2000), "report: staff can resolve a report as upheld");
check($rep10->score("faction-a", 50, $now + 2000) === 30, "report: upheld report drops the target reputation by scam weight (-20)");
check($dec10->isBarredFromDirectTrades("faction-a", $now + 2000), "report: upheld report bars the target from direct trades");
check(!$reports->resolve($id1, "Staff", "upheld", false, $now + 2000), "report: an already-resolved report cannot be resolved again");
check($reports->resolve($id2, "Staff", "dismissed", true, $now + 3000), "report: staff can resolve a report as dismissed-false");
check($rep10->score("reporter-uuid", 50, $now + 3000) === 42, "report: a false report costs the REPORTER reputation (-8), so the system cannot be spammed to grief");
check(count($reports->listReports("open")) === 0 && count($reports->listReports("upheld")) === 1, "report: list filters by status");

// Detection chance sanity: careful victims + bad-rep scammers are harder to fool.
check(DeceptionService::detectionChance("defensive", 50, 0) > DeceptionService::detectionChance("raider", 50, 0), "detection: a defensive victim detects more often than a raider");
check(DeceptionService::detectionChance("trader", 10, 0) > DeceptionService::detectionChance("trader", 80, 0), "detection: a low-rep scammer is easier to detect");
check(DeceptionService::detectionChance("trader", 50, 2) > DeceptionService::detectionChance("trader", 50, 0), "detection: a repeat scammer is easier to detect");

echo "ALL DECEPTION TESTS PASSED" . PHP_EOL;
