<?php

declare(strict_types=1);

/**
 * Jackpot $10,000/player/draw cap tests — run standalone:
 * php tests/jackpot-cap.php
 *
 * Shaakir decision 2026-12-11 18:22 GMT: a buyer may spend at most
 * $10,000 on paid tickets per draw (20 tickets at the $500 ticket
 * price). Bonus tickets (price 0) do not count toward the cap. The same
 * cap binds each AI faction per draw, computed from the ticket price.
 * Also covers the Stellar Well stone values (pebble $1,000, stone
 * $10,000 — confirmed, unchanged).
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

// ---- Spend-cap helpers ----
check(JackpotService::MAX_SPEND_PER_BUYER_PER_DRAW === 10000, "cap: MAX_SPEND_PER_BUYER_PER_DRAW is \$10,000");
check(JackpotService::maxTicketsPerDraw(500) === 20, "cap: 20 tickets per draw at \$500");
check(JackpotService::maxTicketsPerDraw(250) === 40, "cap: 40 tickets per draw at \$250");
check(JackpotService::maxTicketsPerDraw(0) === 0, "cap: no tickets at a zero price");

// ---- Player cap: 20 tickets OK, 21st rejected, 0 remaining ----
$playerLedger = [];
$factionLedger = [];
$jackpot = makeJackpot($tmp . "/cap1.json", $playerLedger, $factionLedger);
$playerLedger["player-1"] = 100000;
check($jackpot->remainingAllowance("player:player-1", 500) === 20, "cap: fresh buyer may buy 20 tickets at \$500");
check($jackpot->spentFor("player:player-1") === 0, "cap: fresh buyer has spent \$0 this draw");
$ids = $jackpot->buyPlayerTickets("player-1", "Shaakir", 20);
check(count($ids) === 20, "cap: buying 20 tickets at \$500 succeeds");
check($jackpot->spentFor("player:player-1") === 10000, "cap: 20 tickets cost exactly \$10,000");
check($jackpot->remainingAllowance("player:player-1", 500) === 0, "cap: 0 tickets remaining after spending \$10,000");
check($jackpot->pool() === 10000, "cap: pool grew by the \$10,000 of paid tickets");
$balanceBefore = $playerLedger["player-1"];
$rejected = $jackpot->buyPlayerTickets("player-1", "Shaakir", 1);
check($rejected === [], "cap: the 21st ticket is rejected");
check($playerLedger["player-1"] === $balanceBefore, "cap: a rejected purchase debits nothing (no partial debit)");
check($jackpot->ticketsFor("player:player-1") === 20, "cap: a rejected purchase mints no ticket");
check($jackpot->pool() === 10000, "cap: a rejected purchase adds nothing to the pool");

// ---- Player cap: 15 then 6 rejected, 5 OK ----
$jackpot2 = makeJackpot($tmp . "/cap2.json", $playerLedger, $factionLedger);
$playerLedger["player-2"] = 100000;
check(count($jackpot2->buyPlayerTickets("player-2", "Tester", 15)) === 15, "cap: buying 15 tickets succeeds");
check($jackpot2->remainingAllowance("player:player-2", 500) === 5, "cap: 5 tickets remaining after buying 15");
$balanceBefore = $playerLedger["player-2"];
check($jackpot2->buyPlayerTickets("player-2", "Tester", 6) === [], "cap: buying 6 more (15 + 6 = 21) is rejected entirely");
check($playerLedger["player-2"] === $balanceBefore, "cap: the rejected 6-ticket purchase debits nothing");
check($jackpot2->ticketsFor("player:player-2") === 15, "cap: the rejected purchase mints no tickets");
check(count($jackpot2->buyPlayerTickets("player-2", "Tester", 5)) === 5, "cap: buying the remaining 5 tickets succeeds");
check($jackpot2->spentFor("player:player-2") === 10000 && $jackpot2->remainingAllowance("player:player-2", 500) === 0, "cap: buyer is at exactly \$10,000 after 15 + 5");

// ---- Cap is per buyer, and a draw resets it ----
$playerLedger["player-3"] = 100000;
check(count($jackpot2->buyPlayerTickets("player-3", "Other", 20)) === 20, "cap: the cap is per buyer — another player may still buy 20");
$winner = $jackpot2->draw(0, 1700000000);
check($winner !== null, "cap: draw runs after capped buying");
check($jackpot2->ticketsFor("player:player-2") === 0 && $jackpot2->spentFor("player:player-2") === 0, "cap: a draw clears tickets and spend for the next draw");
check($jackpot2->remainingAllowance("player:player-2", 500) === 20, "cap: full 20-ticket allowance returns after a draw");

// ---- AI cap: never more than floor(10000 / price) ----
check(AiJackpotRules::ticketsToBuy(10000000, 100000000, 10, 500) <= 20, "cap AI: a huge balance + huge pool never buys more than 20 at \$500");
check(AiJackpotRules::ticketsToBuy(10000000, 100000000, 10, 500) === 20, "cap AI: a huge balance + huge pool buys exactly the 20-ticket cap at \$500");
check(AiJackpotRules::ticketsToBuy(10000000, 100000000, 10, 250) === 40, "cap AI: the cap is 40 at \$250, computed from the price");
check(AiJackpotRules::ticketsToBuy(10000000, 100000000, 10, 250) <= JackpotService::maxTicketsPerDraw(250), "cap AI: AI tickets never exceed the spend cap at \$250");
// The 10%-of-free-funds and essential-reserve rules still bind below the cap.
check(AiJackpotRules::ticketsToBuy(100000, 100000, 10, 500) === 19, "cap AI: 10% of free funds still binds below the cap (19 at \$500)");
check(AiJackpotRules::ticketsToBuy(4000, 100000, 10, 500) === 0, "cap AI: a faction at/below the \$5,000 reserve still buys nothing");

// ---- Bonus tickets do not consume the spend cap ----
$jackpot3 = makeJackpot($tmp . "/cap3.json", $playerLedger, $factionLedger);
$playerLedger["player-4"] = 100000;
check(count($jackpot3->buyPlayerTickets("player-4", "Bonus", 20)) === 20, "cap bonus: buying 20 paid tickets succeeds");
check($jackpot3->remainingAllowance("player:player-4", 500) === 0, "cap bonus: no paid allowance left after 20 paid tickets");
$bonus = $jackpot3->grantBonusTickets("player:player-4", "Bonus", "player", 2);
check(count($bonus) === 2, "cap bonus: 2 bonus tickets are still granted at the cap");
check($jackpot3->ticketsFor("player:player-4") === 22, "cap bonus: bonus tickets add win chance (22 tickets held)");
check($jackpot3->spentFor("player:player-4") === 10000, "cap bonus: bonus tickets add \$0 to paid spend");
check($jackpot3->remainingAllowance("player:player-4", 500) === 0, "cap bonus: bonus tickets do not change the paid allowance");
check($jackpot3->pool() === 10000, "cap bonus: pool only grows by paid tickets, not bonus tickets");

// ---- Pool only grows by paid tickets (faction buys respect the cap too) ----
$factionLedger["rich"] = 100000;
$jackpot4 = makeJackpot($tmp . "/cap4.json", $playerLedger, $factionLedger);
check(count($jackpot4->buyFactionTickets("rich", "Rich", 20)) === 20, "cap faction: an AI faction may buy 20 tickets");
check($jackpot4->buyFactionTickets("rich", "Rich", 1) === [], "cap faction: the same \$10,000 cap rejects the faction's 21st ticket");
check($jackpot4->pool() === 10000, "cap faction: faction pool is exactly the \$10,000 of paid tickets");

echo "All jackpot-cap checks passed." . PHP_EOL;
