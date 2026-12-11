<?php

declare(strict_types=1);

/**
 * Vouched middlemen tests — run standalone: php tests/middlemen.php
 *
 * Covers MiddlemanService / MiddlemanStore (pure, no Bedrock server):
 * both-parties agreement, hold-and-release via the escrow outcome hook,
 * middleman cannot take held funds, the rep ladder (caps rise with
 * completed deals), disputes dropping rep/cap and suspending, AI
 * middleman choice, and the status/progress visibility lines.
 * The live layers (Main wiring, MiddlemanCommand, escrow release
 * itself) need a PocketMine server, so they are covered by the Axolotl
 * server load test instead — see docs/MIDDLEMEN-2026-12-11.md.
 */

use Network\Core\Economy\MiddlemanService;
use Network\Core\Economy\MiddlemanStore;
use Network\Core\Player\UnifiedReputationService;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Economy/MiddlemanStore.php';
require_once __DIR__ . '/../src/Economy/MiddlemanService.php';
require_once __DIR__ . '/../src/Player/UnifiedReputationService.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-middlemen-" . getmypid();
@mkdir($tmp, 0777, true);

$rep = new UnifiedReputationService($tmp . "/unified_reputation.json");
$service = new MiddlemanService(new MiddlemanStore($tmp . "/middlemen.json"), $rep);

/** Complete $n middleman deals for $mm at $value each (propose + both accept + complete). */
function completeDeals(MiddlemanService $service, string $mm, int $n, int $value, int &$dealId) : void{
    for($i = 0; $i < $n; ++$i){
        ++$dealId;
        [$ok] = $service->proposeDeal($dealId, $mm, $mm, "party-a", "party-b", $value, 80);
        check($ok, "middleman: propose deal #" . $dealId . " for " . $mm . " at $" . number_format($value));
        $service->acceptByParty($dealId, "party-a");
        $service->acceptByParty($dealId, "party-b");
        check($service->completeDeal($dealId, "completed"), "middleman: deal #" . $dealId . " completes for " . $mm);
    }
}

$dealId = 1000;
$mm = "mm-shaakir";
$partyA = "party-a";
$partyB = "party-b";

// ---- Ladder: Unproven starts at $5,000 cap ----
check($service->tierFor($mm) === 0, "ladder: new middleman is Tier 0 Unproven");
check($service->capFor($mm) === 5000, "ladder: Tier 0 cap is \$5,000");
check(!$service->isVouched($mm, 80), "ladder: Tier 0 is not vouched yet");
check($service->canActAsMiddleman($mm, 80), "ladder: Tier 0 with unified rep 80 may still middleman small deals");
check(!$service->canActAsMiddleman($mm, 69), "ladder: unified rep below 70 cannot act as middleman");

// ---- Deal above cap refused ----
[$ok, $reason] = $service->proposeDeal(1, $mm, "Shaakir", $partyA, $partyB, 6000, 80);
check(!$ok && str_contains($reason, "cap"), "cap: \$6,000 deal refused for Tier 0 (\$5,000 cap)");
check($service->dealLink(1) === null, "cap: refused proposal leaves no deal link");

// ---- Middleman cannot be a party to their own deal ----
[$ok] = $service->proposeDeal(2, $mm, "Shaakir", $mm, $partyB, 1000, 80);
check(!$ok, "parties: middleman cannot be a party to their own deal");

// ---- Both parties must agree (one-sided assignment refused) ----
[$ok] = $service->proposeDeal(3, $mm, "Shaakir", $partyA, $partyB, 1000, 80);
check($ok, "agreement: proposal accepted for a \$1,000 deal");
check(!$service->hasVouchedMiddleman(3), "agreement: proposed (not yet accepted) deal has no vouched middleman");
[$ok, $reason] = $service->acceptByParty(3, $partyA);
check($ok && str_contains($reason, "other party"), "agreement: first party accepts, still waiting on the other");
check(!$service->hasVouchedMiddleman(3), "agreement: one-sided acceptance does NOT activate the middleman");
check($service->dealLink(3)["status"] === MiddlemanService::STATUS_PROPOSED, "agreement: link stays proposed after one acceptance");
[$ok, $reason] = $service->acceptByParty(3, $partyB);
check($ok && str_contains($reason, "Both parties agreed"), "agreement: second party accepts, middleman activates");
check($service->dealLink(3)["status"] === MiddlemanService::STATUS_ACTIVE, "agreement: link is active once both parties agree");
check(!$service->hasVouchedMiddleman(3), "agreement: active link is still not 'vouched' while the middleman is Tier 0");

// ---- Hold and release: both confirm -> right party gets the outcome; middleman record grows ----
check($service->completeDeal(3, "completed"), "release: active middleman deal completes (escrow release moves the assets, this records the middleman outcome)");
check($service->tierFor($mm) === 0, "release: 1 completed deal keeps Tier 0");
check($service->store()->middlemanFor($mm)["completed"] === 1, "release: completed count is 1");
check($service->store()->middlemanFor($mm)["trust"] === 52, "release: trust rises +2 per completed deal (50 -> 52)");

// ---- Ladder: 5 deals -> Tier 1 Trusted, $25,000 cap ----
completeDeals($service, $mm, 4, 1000, $dealId);
check($service->tierFor($mm) === 1, "ladder: 5 completed deals -> Tier 1 Trusted");
check($service->capFor($mm) === 25000, "ladder: Tier 1 cap is \$25,000");
check($service->store()->middlemanFor($mm)["trust"] === 60, "ladder: trust is 60 after 5 completions (+2 each)");

// ---- Ladder: 15 deals -> Tier 2 Vouched, $100,000 cap ----
completeDeals($service, $mm, 10, 5000, $dealId);
check($service->tierFor($mm) === 2, "ladder: 15 completed deals -> Tier 2 Vouched");
check($service->capFor($mm) === 100000, "ladder: Tier 2 cap is \$100,000");
check($service->isVouched($mm, 80), "ladder: Tier 2 with unified rep 80 IS vouched");
check($service->hasVouchedMiddleman(3) === false, "vouched: old completed deal #3 no longer counts (status completed, not active)");

// ---- Vouched middleman on a live deal: hasVouchedMiddleman true ----
++$dealId;
[$ok] = $service->proposeDeal($dealId, $mm, "Shaakir", $partyA, $partyB, 50000, 80);
check($ok, "vouched: Tier 2 middleman may take a \$50,000 deal (under \$100,000 cap)");
$service->acceptByParty($dealId, $partyA);
$service->acceptByParty($dealId, $partyB);
check($service->hasVouchedMiddleman($dealId), "vouched: active deal with a Tier 2 middleman HAS a vouched middleman (AI deception must not touch it)");
check($service->verifyDealTerms($dealId, $partyA, $partyB, 50000), "terms: unchanged deal terms verify");

// ---- Middleman cannot take held funds: attempt refused, recorded, fault counted ----
check($service->attemptTake($dealId, $mm) === false, "theft: middleman attemptTake() is ALWAYS refused — held funds never move to the middleman");
$rec = $service->store()->middlemanFor($mm);
check((int)$rec["theft_attempts"] === 1, "theft: attempt recorded in the middleman record");
check((int)$rec["disputes_upheld"] === 1, "theft: attempt counts as a middleman-fault dispute");
check((int)$rec["trust"] === 80 - 35, "theft: trust drops -35 on a middleman fault (80 -> 45)");
check($service->tierFor($mm) === 1, "theft: tier drops 1 on a fault (Vouched 2 -> Trusted 1)");
check($service->capFor($mm) === 25000, "theft: cap drops with the tier (\$100,000 -> \$25,000)");
check(!$service->hasVouchedMiddleman($dealId), "theft: after the fault the middleman is no longer vouched for this deal");
$scams = array_filter($rep->eventsFor($mm), static fn(array $e) : bool => $e["type"] === "middleman_scam");
check(count($scams) === 1, "theft: fault hits unified reputation as a middleman_scam event (weight -35, bigger than a normal scam's -20)");
check(UnifiedReputationService::EVENT_WEIGHTS["middleman_scam"] === -35, "theft: middleman_scam weight is -35 in EVENT_WEIGHTS (bigger than a normal scam's -20)");
check($service->attemptTake($dealId, "someone-else") === false, "theft: a non-middleman cannot take held funds either");

// ---- Tamper: altering agreed terms refused ----
check(!$service->verifyDealTerms($dealId, $partyA, $partyB, 99999), "tamper: changed deal value does not verify");
check(!$service->verifyDealTerms($dealId, $partyA, "party-c", 50000), "tamper: changed party does not verify");

// ---- Dispute drops rep/cap and can suspend (2nd upheld fault) ----
check($service->completeDeal($dealId, "fault_upheld"), "dispute: second upheld fault records");
$rec = $service->store()->middlemanFor($mm);
check((int)$rec["disputes_upheld"] === 2, "dispute: 2 upheld faults on record");
check($service->isSuspended($mm), "dispute: 2 upheld faults suspends vouched status");
check($service->tierFor($mm) === 0, "dispute: suspension resets tier to Unproven");
check((int)$rec["trust"] === 30, "dispute: trust resets to 30 on suspension");
check(!$service->canActAsMiddleman($mm, 80), "dispute: suspended middleman cannot act");
[$ok, $reason] = $service->proposeDeal(9999, $mm, "Shaakir", $partyA, $partyB, 1000, 80);
check(!$ok && str_contains($reason, "suspension"), "dispute: suspended middleman cannot take a new deal");

// ---- Dispute resolved in the middleman's favour counts as a completion ----
$mm2 = "mm-clean";
completeDeals($service, $mm2, 5, 1000, $dealId);
++$dealId;
[$ok] = $service->proposeDeal($dealId, $mm2, "Clean", $partyA, $partyB, 1000, 80);
check($ok, "favour: proposal for a dispute-in-favour test deal");
$service->acceptByParty($dealId, $partyA);
$service->acceptByParty($dealId, $partyB);
check($service->completeDeal($dealId, "fault_dismissed"), "favour: dispute resolved in the middleman's favour completes");
$rec2 = $service->store()->middlemanFor($mm2);
check((int)$rec2["completed"] === 6 && (int)$rec2["disputes_dismissed"] === 1, "favour: dismissed dispute counts as a completed deal and records the dismissal");

// ---- Ladder: Tier 3 Elite needs 40 deals AND $500,000 volume ----
$mm3 = "mm-elite";
completeDeals($service, $mm3, 15, 5000, $dealId); // 15 deals, $75k -> Tier 2
check($service->tierFor($mm3) === 2, "elite: 15 deals at \$5,000 -> Tier 2, not Elite (volume too low)");
completeDeals($service, $mm3, 25, 20000, $dealId); // 40 deals, $575k total
check($service->tierFor($mm3) === 3, "elite: 40 deals + \$575,000 handled -> Tier 3 Elite");
check($service->capFor($mm3) === 500000, "elite: Tier 3 cap is \$500,000");
check($service->isVouched($mm3, 80), "elite: Tier 3 is vouched");

// ---- AI: seeks high-rep middlemen for high-value / low-trust deals, skips them for small trusted deals ----
check(MiddlemanService::shouldUseMiddleman(50000, 80), "ai: AI seeks a middleman for a high-value (\$50,000) deal");
check(MiddlemanService::shouldUseMiddleman(1000, 20), "ai: AI seeks a middleman when the counterparty rep is low (20)");
check(!MiddlemanService::shouldUseMiddleman(1000, 80), "ai: AI skips a middleman for a small (\$1,000) deal with a trusted counterparty");
check(!MiddlemanService::shouldUseMiddleman(24999, 40), "ai: AI skips a middleman just under both thresholds (\$24,999, rep 40)");

$candidates = [
    "ai:nebulakings" => ["name" => "NebulaKings", "unified_score" => 85, "is_ai" => true],
    $mm3 => ["name" => "Elite", "unified_score" => 80, "is_ai" => false],
    $mm2 => ["name" => "Clean", "unified_score" => 80, "is_ai" => false],
];
$chosen = $service->chooseMiddlemanForDeal(100000, $candidates);
check($chosen !== null && $chosen["id"] === $mm3, "ai: chooseMiddlemanForDeal picks the highest-tier middleman whose cap covers \$100,000 (Elite, \$500,000 cap)");
check($service->chooseMiddlemanForDeal(600000, $candidates) === null, "ai: no middleman is chosen above every cap (\$600,000 > \$500,000 Elite cap)");
$found = $service->findMiddlemen($candidates, 2);
check(count($found) === 1 && $found[0]["id"] === $mm3, "ai: findMiddlemen(minTier 2) lists only vouched middlemen (suspended/faulty and Tier 1 excluded)");

// AI middleman follows the same rules: an AI with 15 completions is Vouched, and a fault costs it the same.
$aiMm = "ai:nebulakings";
completeDeals($service, $aiMm, 15, 5000, $dealId);
check($service->tierFor($aiMm) === 2 && $service->isVouched($aiMm, 85), "ai: AI middleman earns Vouched the same way (15 deals)");
++$dealId;
[$ok] = $service->proposeDeal($dealId, $aiMm, "NebulaKings", $partyA, $partyB, 10000, 85, null, true);
check($ok, "ai: AI middleman may take a deal under its cap");
$service->acceptByParty($dealId, $partyA);
$service->acceptByParty($dealId, $partyB);
check($service->attemptTake($dealId, $aiMm) === false, "ai: AI middleman theft attempt refused like a player's");
check($service->tierFor($aiMm) === 1, "ai: AI middleman pays the same tier price for a fault (2 -> 1)");

// ---- Visibility: status + progress lines ----
$line = $service->middlemanStatusLine($mm3, 80);
check(str_contains($line, "Elite") && str_contains($line, "$500,000") && str_contains($line, "40 completed"), "visibility: status line shows tier, cap and completed count");
$progress = $service->middlemanProgressLine($mm3);
check(str_contains($progress, "top tier reached"), "visibility: progress line shows Elite has reached the top tier");
$progress2 = $service->middlemanProgressLine($mm2);
check(str_contains($progress2, "Tier 1") && str_contains($progress2, "more deal(s) to Tier 2"), "visibility: progress line shows deals remaining to the next tier");
$suspendedLine = $service->middlemanStatusLine($mm, 80);
check(str_contains($suspendedLine, "SUSPENDED"), "visibility: suspended middleman's status line says SUSPENDED");

echo "All middleman tests passed." . PHP_EOL;
