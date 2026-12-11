<?php

declare(strict_types=1);

/**
 * Jackpot 10,000-tickets-per-buyer-per-draw cap tests — run standalone:
 * php tests/jackpot-cap.php
 *
 * Shaakir decision 2026-12-11 19:29 GMT: a buyer may hold at most
 * 10,000 TICKETS per draw (players AND AI factions, same shared
 * buyTickets() path). At $500/ticket that is $5,000,000 worth — the cap
 * is a ticket count, NOT a dollar amount. This CORRECTS the 2026-12-11
 * 18:22 GMT misreading ("$10,000 worth of tickets" = 20 tickets), which
 * implemented a spend cap. The spend cap is gone.
 * Bonus tickets (price 0) count toward the 10,000 held-ticket ceiling.
 * The same cap binds each AI faction per draw.
 * Also covers the Stellar Well stone values (pebble $1,000, stone
 * $10,000 — confirmed, unchanged).
 * Consequence: Risk-Taker III ("buy 1,000 jackpot tickets") is possible
 * under a 10,000-ticket cap — buying 1,000 tickets in one draw succeeds.
 */

use Network\Core\Economy\AiJackpotRules;
use Network\Core\Economy\JackpotService;
use Network\Core\World\StellarWellRules;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Economy/JackpotService.php';
require_once __DIR__ . '/../src/Economy/AiJackpotRules.php';
require_once __DIR__ . '/../src/World/StellarWellRules.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-jackpot-cap-" . getmypid();
@mkdir($tmp, 0777, true);

function makeJackpot(string $path, array &$playerLedger, array &$factionLedger) : JackpotService{
    return new JackpotService(
        $path,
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
}

// ---- Stellar Well stone values (confirmed, unchanged) ----
check(StellarWellRules::stoneValue("stone") === 10000, "well: a Stellar Stone is worth \$10,000 to the jackpot pool");
check(StellarWellRules::stoneValue("pebble") === 1000, "well: a Stellar Pebble is worth \$1,000 to the jackpot pool");
check(StellarWellRules::STONE_VALUES["stone"] === 10000 && StellarWellRules::STONE_VALUES["pebble"] === 1000, "well: STONE_VALUES are stone \$10,000 / pebble \$1,000");

// ---- Ticket-cap helpers (price-independent: 10,000 tickets, any price) ----
check(JackpotService::MAX_TICKETS_PER_BUYER === 10000, "cap: MAX_TICKETS_PER_BUYER is 10,000 tickets");
check(JackpotService::maxTicketsPerDraw(500) === 10000, "cap: 10,000 tickets per draw at \$500");
check(JackpotService::maxTicketsPerDraw(250) === 10000, "cap: 10,000 tickets per draw at \$250 (cap is a ticket count, not a dollar amount)");
check(JackpotService::maxTicketsPerDraw(0) === 0, "cap: no tickets at a zero price");

// ---- Player cap: 10,000 tickets OK, 10,001st rejected, 0 remaining ----
$playerLedger = [];
$factionLedger = [];
$jackpot = makeJackpot($tmp . "/cap1.json", $playerLedger, $factionLedger);
$playerLedger["player-1"] = 10000000;
check($jackpot->remainingAllowance("player:player-1", 500) === 10000, "cap: fresh buyer may buy 10,000 tickets");
check($jackpot->spentFor("player:player-1") === 0, "cap: fresh buyer has spent \$0 this draw");
$ids = $jackpot->buyPlayerTickets("player-1", "Shaakir", 10000);
check(count($ids) === 10000, "cap: buying 10,000 tickets at \$500 succeeds");
check($jackpot->spentFor("player:player-1") === 5000000, "cap: 10,000 tickets cost exactly \$5,000,000");
check($jackpot->remainingAllowance("player:player-1", 500) === 0, "cap: 0 tickets remaining after buying 10,000");
check($jackpot->pool() === 5000000, "cap: pool grew by the \$5,000,000 of paid tickets");
$balanceBefore = $playerLedger["player-1"];
$rejected = $jackpot->buyPlayerTickets("player-1", "Shaakir", 1);
check($rejected === [], "cap: the 10,001st ticket is rejected");
check($playerLedger["player-1"] === $balanceBefore, "cap: a rejected purchase debits nothing (no partial debit)");
check($jackpot->ticketsFor("player:player-1") === 10000, "cap: a rejected purchase mints no ticket");
check($jackpot->pool() === 5000000, "cap: a rejected purchase adds nothing to the pool");

// ---- Player cap: 9,999 then 2 rejected, 1 OK ----
$jackpot2 = makeJackpot($tmp . "/cap2.json", $playerLedger, $factionLedger);
$playerLedger["player-2"] = 10000000;
check(count($jackpot2->buyPlayerTickets("player-2", "Tester", 9999)) === 9999, "cap: buying 9,999 tickets succeeds");
check($jackpot2->remainingAllowance("player:player-2", 500) === 1, "cap: 1 ticket remaining after buying 9,999");
$balanceBefore = $playerLedger["player-2"];
check($jackpot2->buyPlayerTickets("player-2", "Tester", 2) === [], "cap: buying 2 more (9,999 + 2 = 10,001) is rejected entirely");
check($playerLedger["player-2"] === $balanceBefore, "cap: the rejected 2-ticket purchase debits nothing");
check($jackpot2->ticketsFor("player:player-2") === 9999, "cap: the rejected purchase mints no tickets");
check(count($jackpot2->buyPlayerTickets("player-2", "Tester", 1)) === 1, "cap: buying the remaining 1 ticket succeeds");
check($jackpot2->spentFor("player:player-2") === 5000000 && $jackpot2->remainingAllowance("player:player-2", 500) === 0, "cap: buyer is at exactly 10,000 tickets after 9,999 + 1");

// ---- Risk-Taker III: 1,000 tickets in one draw is possible under the cap ----
$playerLedger["player-rt"] = 1000000;
check(count($jackpot2->buyPlayerTickets("player-rt", "RiskTaker", 1000)) === 1000, "cap risk-taker: buying 1,000 jackpot tickets (Risk-Taker III) succeeds under the 10,000-ticket cap");
check($jackpot2->remainingAllowance("player:player-rt", 500) === 9000, "cap risk-taker: 9,000 tickets still allowed after the 1,000-ticket quest buy");

// ---- Cap is per buyer, and a draw resets it ----
$playerLedger["player-3"] = 10000000;
check(count($jackpot2->buyPlayerTickets("player-3", "Other", 10000)) === 10000, "cap: the cap is per buyer — another player may still buy 10,000");
$winner = $jackpot2->draw(0, 1700000000);
check($winner !== null, "cap: draw runs after capped buying");
check($jackpot2->ticketsFor("player:player-2") === 0 && $jackpot2->spentFor("player:player-2") === 0, "cap: a draw clears tickets and spend for the next draw");
check($jackpot2->remainingAllowance("player:player-2", 500) === 10000, "cap: full 10,000-ticket allowance returns after a draw");

// ---- AI cap: never more than 10,000 tickets, whatever the balance/price ----
check(AiJackpotRules::ticketsToBuy(500000000, 100000000, 10, 500) <= 10000, "cap AI: a huge balance + huge pool never buys more than 10,000 at \$500");
check(AiJackpotRules::ticketsToBuy(500000000, 100000000, 10, 500) === 10000, "cap AI: a huge balance + huge pool buys exactly the 10,000-ticket cap at \$500");
check(AiJackpotRules::ticketsToBuy(500000000, 100000000, 10, 250) === 10000, "cap AI: the cap is 10,000 at \$250 too (ticket count, not dollars)");
check(AiJackpotRules::ticketsToBuy(500000000, 100000000, 10, 250) <= JackpotService::maxTicketsPerDraw(250), "cap AI: AI tickets never exceed the ticket cap at \$250");
// The 10%-of-free-funds and essential-reserve rules still bind below the cap.
check(AiJackpotRules::ticketsToBuy(100000, 100000, 10, 500) === 19, "cap AI: 10% of free funds still binds below the cap (19 at \$500)");
check(AiJackpotRules::ticketsToBuy(4000, 100000, 10, 500) === 0, "cap AI: a faction at/below the \$5,000 reserve still buys nothing");

// ---- Bonus tickets count toward the 10,000 held-ticket ceiling ----
$jackpot3 = makeJackpot($tmp . "/cap3.json", $playerLedger, $factionLedger);
$playerLedger["player-4"] = 10000000;
check(count($jackpot3->buyPlayerTickets("player-4", "Bonus", 9990)) === 9990, "cap bonus: buying 9,990 paid tickets succeeds");
check($jackpot3->remainingAllowance("player:player-4", 500) === 10, "cap bonus: 10 tickets remaining after 9,990 paid tickets");
$bonus = $jackpot3->grantBonusTickets("player:player-4", "Bonus", "player", 2);
check(count($bonus) === 2, "cap bonus: 2 bonus tickets are still granted below the cap");
check($jackpot3->ticketsFor("player:player-4") === 9992, "cap bonus: bonus tickets add win chance (9,992 tickets held)");
check($jackpot3->spentFor("player:player-4") === 4995000, "cap bonus: bonus tickets add \$0 to paid spend");
check($jackpot3->remainingAllowance("player:player-4", 500) === 8, "cap bonus: bonus tickets consume 2 of the remaining allowance");
check($jackpot3->pool() === 4995000, "cap bonus: pool only grows by paid tickets, not bonus tickets");
check(count($jackpot3->buyPlayerTickets("player-4", "Bonus", 8)) === 8, "cap bonus: buying the last 8 paid tickets reaches exactly 10,000 held");
check($jackpot3->grantBonusTickets("player:player-4", "Bonus", "player", 1) === [], "cap bonus: no bonus ticket is granted at the 10,000 held-ticket cap");

// ---- Pool only grows by paid tickets (faction buys respect the cap too) ----
$factionLedger["rich"] = 10000000;
$jackpot4 = makeJackpot($tmp . "/cap4.json", $playerLedger, $factionLedger);
check(count($jackpot4->buyFactionTickets("rich", "Rich", 10000)) === 10000, "cap faction: an AI faction may buy 10,000 tickets");
check($jackpot4->buyFactionTickets("rich", "Rich", 1) === [], "cap faction: the same 10,000-ticket cap rejects the faction's 10,001st ticket");
check($jackpot4->pool() === 5000000, "cap faction: faction pool is exactly the \$5,000,000 of paid tickets");

echo "All jackpot-cap checks passed." . PHP_EOL;
