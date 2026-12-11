<?php

declare(strict_types=1);

/**
 * Escrow unit tests — run standalone: php tests/escrow.php
 *
 * Covers the pure parts (EscrowDeal state machine + offer parser +
 * reputation, EscrowStore persistence/journal/returns/stats). The live
 * EscrowService needs a PocketMine server (Player/Economy/Database), so
 * it is covered by php -l and by the runtime checklist in docs/ESCROW.md,
 * not by this file.
 */

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Economy/EscrowDeal.php';
require_once __DIR__ . '/../src/Economy/EscrowStore.php';

use Network\Core\Economy\EscrowDeal;
use Network\Core\Economy\EscrowStore;

$passed = 0;
function check(bool $condition, string $message) : void{
    global $passed;
    if(!$condition){
        throw new RuntimeException("FAILED: " . $message);
    }
    ++$passed;
    echo "PASS: " . $message . PHP_EOL;
}

// --- Offer parsing ----------------------------------------------------------
check(EscrowDeal::parseOffer("") === [], "empty offer parses as nothing");
check(EscrowDeal::parseOffer("none") === [], "\"none\" parses as nothing");
check(EscrowDeal::parseOffer("5000") === [["kind" => "money", "amount" => 5000]], "plain money parses");
check(EscrowDeal::parseOffer("\$5000")[0]["amount"] === 5000, "\"\$5000\" parses");
check(EscrowDeal::parseOffer("5k")[0]["amount"] === 5000, "\"5k\" parses as 5000");
check(EscrowDeal::parseOffer("1.5m")[0]["amount"] === 1500000, "\"1.5m\" parses as 1500000");
check(EscrowDeal::parseOffer("money:250")[0]["amount"] === 250, "\"money:250\" parses");
check(EscrowDeal::parseOffer("hand")[0]["kind"] === "item", "\"hand\" parses as an item offer");
check(EscrowDeal::parseOffer("faction")[0]["kind"] === "faction", "\"faction\" parses as a faction offer");
check(EscrowDeal::parseOffer("faction:Dragons")[0]["faction_name"] === "dragons", "faction name is recorded lowercased");
check(EscrowDeal::parseOffer("hand,5000") !== null && count(EscrowDeal::parseOffer("hand,5000")) === 2, "combined hand + money offer parses");
check(EscrowDeal::parseOffer("banana") === null, "unknown token is rejected");
check(EscrowDeal::parseOffer("0") === null, "zero money is rejected");
check(EscrowDeal::parseOffer("-5") === null, "negative money is rejected");
check(EscrowDeal::parseOffer("account") === null, "account selling is not an offer kind");
check(EscrowDeal::parseMoney("2b") === 2000000000, "\"2b\" parses as 2 billion");
check(EscrowDeal::parseMoney("abc") === null, "non-money token is rejected by parseMoney");

$money = EscrowDeal::parseOffer("5000");
check(EscrowDeal::moneyOf($money) === 5000, "moneyOf sums money assets");
check(EscrowDeal::moneyOf(EscrowDeal::parseOffer("hand")) === 0, "moneyOf is 0 for item offers");
check(EscrowDeal::hasFaction(EscrowDeal::parseOffer("faction")), "hasFaction detects faction offers");
check(!EscrowDeal::hasFaction(EscrowDeal::parseOffer("5000")), "hasFaction is false for money offers");
check(EscrowDeal::hasItems(EscrowDeal::parseOffer("hand")), "hasItems detects item offers");
check(EscrowDeal::describeAssets(EscrowDeal::parseOffer("5000")) === "\$5,000", "money describes as \$5,000");
check(EscrowDeal::describeAssets([]) === "nothing", "empty offer describes as nothing");
check(EscrowDeal::describeAssets(EscrowDeal::parseOffer("hand")) === "item in hand", "hand describes as item in hand");

// --- Deal lifecycle -----------------------------------------------------------
$now = time();
$deal = new EscrowDeal(EscrowDeal::create(
    12345, "uuid-a", "Alice", "uuid-b", "Bob",
    EscrowDeal::parseOffer("5000"), EscrowDeal::parseOffer("hand"),
    $now, $now + 86400, false, 100
));
check($deal->status() === EscrowDeal::STATUS_PENDING, "new deal starts pending");
check($deal->isParty("uuid-a") && $deal->isParty("uuid-b") && !$deal->isParty("uuid-c"), "party membership is exact");
check($deal->sideOf("uuid-a") === "creator" && $deal->sideOf("uuid-b") === "counterparty" && $deal->sideOf("uuid-c") === "", "sideOf resolves both parties");
check($deal->canAccept("uuid-b") && !$deal->canAccept("uuid-a") && !$deal->canAccept("uuid-c"), "only the named counterparty can accept");
check(!$deal->canDeposit("uuid-a"), "deposit is blocked before accept");
check($deal->canCancel("uuid-a", false) && $deal->canDispute("uuid-b", false), "parties can cancel/dispute a pending deal");
check(!$deal->isHighValue(1000000), "a \$5,000 deal is not high-value");
check($deal->requiredConfirms(1000000) === 1, "normal deals need 1 confirmation per side");
check(!$deal->isExpired($now + 10), "deal is not expired before its deadline");
check($deal->isExpired($now + 86400), "deal is expired at its deadline");
check(!$deal->isTerminal(), "pending deal is not terminal");

// High-value: faction deals and big money need 2 confirmations.
$factionDeal = new EscrowDeal(EscrowDeal::create(
    12346, "uuid-a", "Alice", "uuid-b", "Bob",
    EscrowDeal::parseOffer("faction"), EscrowDeal::parseOffer("100000"),
    $now, $now + 86400, false, 2000
));
check($factionDeal->isHighValue(1000000), "faction deals are always high-value");
check($factionDeal->requiredConfirms(1000000) === 2, "high-value deals need 2 confirmations per side");
$bigDeal = new EscrowDeal(EscrowDeal::create(
    12347, "uuid-a", "Alice", "uuid-b", "Bob",
    EscrowDeal::parseOffer("2000000"), EscrowDeal::parseOffer("none"),
    $now, $now + 86400, false, 40000
));
check($bigDeal->isHighValue(1000000), "deals at the money threshold are high-value");

// Public deals: anyone except the creator may accept.
$public = new EscrowDeal(EscrowDeal::create(
    12348, "uuid-a", "Alice", "", "",
    EscrowDeal::parseOffer("10000"), EscrowDeal::parseOffer("none"),
    $now, $now + 86400, true, 200
));
check($public->isPublic() && $public->canAccept("uuid-z") && !$public->canAccept("uuid-a"), "public deals accept any non-creator");

// State transitions on the stored record.
$raw = $deal->toArray();
$raw["status"] = EscrowDeal::STATUS_ACTIVE;
$active = new EscrowDeal($raw);
check($active->canDeposit("uuid-a") && $active->canDeposit("uuid-b"), "both sides can deposit once active");
$raw["creator"]["deposited"] = true;
$oneIn = new EscrowDeal($raw);
check(!$oneIn->canDeposit("uuid-a") && $oneIn->canDeposit("uuid-b"), "a deposited side cannot deposit twice");
check(!$oneIn->allDeposited(), "one deposit is not both deposits");
$raw["counterparty"]["deposited"] = true;
$raw["status"] = EscrowDeal::STATUS_READY;
$ready = new EscrowDeal($raw);
check($ready->allDeposited() && $ready->canConfirm("uuid-a") && $ready->canConfirm("uuid-b"), "both deposits unlock confirmations");
check(!$ready->allConfirmed(1000000), "no confirmations yet is not all confirmed");
$raw["creator"]["confirms"] = 1;
$raw["counterparty"]["confirms"] = 1;
$confirmed = new EscrowDeal($raw);
check($confirmed->allConfirmed(1000000), "one confirmation per side completes a normal deal");
$raw["status"] = EscrowDeal::STATUS_COMPLETED;
$done = new EscrowDeal($raw);
check($done->isTerminal() && !$done->canCancel("uuid-a", false) && !$done->canDeposit("uuid-a") && !$done->canConfirm("uuid-a"), "completed deals accept no further actions");

// Disputed deals: only staff resolve; parties cannot cancel out of one.
$raw["status"] = EscrowDeal::STATUS_DISPUTED;
$disputed = new EscrowDeal($raw);
check($disputed->isDisputed() && !$disputed->canCancel("uuid-a", false) && !$disputed->canCancel("uuid-a", true), "disputed deals cannot be cancelled by anyone — staff must resolve them");

// --- Reputation ---------------------------------------------------------------
check(EscrowDeal::reputationScore(["completed" => 0, "disputed" => 0, "cancelled" => 0, "volume" => 0]) === 0, "newcomer starts at 0 reputation");
check(EscrowDeal::reputationTier(0) === "Newcomer", "score 0 is Newcomer");
check(EscrowDeal::reputationTier(10) === "Trusted Trader", "score 10 is Trusted Trader");
check(EscrowDeal::reputationTier(50) === "Reliable Trader", "score 50 is Reliable Trader");
check(EscrowDeal::reputationTier(150) === "Elite Trader", "score 150 is Elite Trader");
check(EscrowDeal::reputationScore(["completed" => 2, "disputed" => 1, "cancelled" => 0, "volume" => 500000]) === 20, "reputation score weights completions, volume and disputes");

// --- Store: persistence, journal, returns, reputation -------------------------
$tmp = sys_get_temp_dir() . "/escrow-test-" . getmypid() . ".json";
@unlink($tmp);
$store = new EscrowStore($tmp);
check($store->getDeal(12345) === null, "fresh store has no deals");
$store->putDeal($deal->toArray());
check($store->getDeal(12345) !== null && $store->getDeal(12345)["creator_name"] === "Alice", "deal survives a store write");
$reloaded = new EscrowStore($tmp);
check($reloaded->getDeal(12345) !== null, "deal survives a store reload (crash recovery reads the same file)");
check(count($reloaded->dealsFor("uuid-a")) === 1 && count($reloaded->dealsFor("uuid-c")) === 0, "dealsFor filters by party");
check($reloaded->openDealCount("uuid-a") === 1, "pending deal counts as open");
$store->putDeal($public->toArray());
check(count($store->publicListings()) === 1, "public pending deals appear in listings");
$store->journalAdd("uuid-a", "Alice", "create", 12345, "Offer: \$5,000 for item in hand.");
$store->journalAdd("uuid-b", "Bob", "accept", 12345, "Deal accepted.");
check(count($store->historyFor("uuid-a")) === 1 && $store->historyFor("uuid-a")[0]["action"] === "create", "per-player history filters the journal");
check(count($store->journal(10)) === 2, "staff journal lists all entries");
$store->addReturn("uuid-b", ["id" => 1, "count" => 1]);
check($store->returnsCount("uuid-b") === 1, "returns box holds an offline item");
$store->setReturns("uuid-b", []);
check($store->returnsCount("uuid-b") === 0, "returns box empties after collection");
$store->recordReputation("uuid-a", "Alice", "completed", 5000);
$record = $store->reputationFor("uuid-a");
check((int)$record["completed"] === 1 && (int)$record["volume"] === 5000, "reputation records completions and volume");
$stats = $store->stats();
check((int)$stats["total"] === 2 && (int)$stats["open"] === 2 && (int)$stats["completed"] === 0, "store stats count open deals");
$doneRaw = $deal->toArray();
$doneRaw["status"] = EscrowDeal::STATUS_COMPLETED;
$store->putDeal($doneRaw);
$stats = $store->stats();
check((int)$stats["completed"] === 1 && (int)$stats["volume"] === 5000 && (int)$stats["open"] === 1, "completed deals add their money to volume");

// Corrupt store file: backed up, reset, no crash.
file_put_contents($tmp, "{not json");
$corrupt = new EscrowStore($tmp);
check($corrupt->getDeal(12345) === null, "corrupt store resets instead of crashing");
check(count(glob($tmp . ".corrupt-*")) >= 1, "corrupt store keeps a backup");
@unlink($tmp);
foreach(glob($tmp . ".corrupt-*") as $backup){ @unlink($backup); }

echo "ALL ESCROW TESTS PASSED (" . $passed . " checks)" . PHP_EOL;
