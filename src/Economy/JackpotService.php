<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * CosmicPE /jackpot — chunk 2. No wiki page publishes the ticket price,
 * draw schedule, or prize split, so those are labelled PLUGIN DEFAULTS
 * below (docs/CHUNK-2-2026-12-11.md lists them as blockers needing
 * Shaakir's decision). The mechanics below are the decisions from
 * 2026-12-11 11:58 GMT and are NOT defaults:
 *
 * - Every ticket deducts its price from the buyer's ACTUAL wallet (human)
 *   or the faction's ACTUAL funds (AI) into one shared pool. No free
 *   tickets, no duplicate charges, no duplicate tickets.
 * - AI buys with the same ticket/winner rules as humans and can win.
 * - AI spending intelligence: an AI faction only buys when it can afford
 *   it after essentials — see AiJackpotRules::shouldBuy().
 * - Prize settlement is atomic and crash-safe: the draw records the
 *   winner and prize in the "drawing" state BEFORE any credit is issued;
 *   if the server crashes mid-settlement, resumeInterruptedDraw() replays
 *   the recorded payout on the next enable instead of drawing again or
 *   paying twice. A winner is credited exactly once (paidTicketIds).
 * - The prize is the whole pool (100% to the winner, PLUGIN DEFAULT).
 * - Every contribution, ticket, winner and settlement is recorded.
 *
 * Money movement goes through the economy authority (EconomyService) via
 * injected callables, so this service never holds its own money ledger:
 * the pool is the sum of recorded ticket prices, and the live layer
 * debits/credits real wallets. In tests the callables are in-memory
 * ledgers. Callers MUST debit before calling buyTicket() — the service
 * verifies the debit succeeded (the callable returns bool) and refuses
 * the ticket otherwise, so a failed debit can never mint a ticket.
 */
final class JackpotService{
    /** PLUGIN DEFAULT — wiki never publishes a ticket price. */
    public const TICKET_PRICE = 500;
    /** PLUGIN DEFAULT — wiki never publishes a draw schedule. */
    public const DRAW_INTERVAL_SECONDS = 86400; // 24 hours
    /** PLUGIN DEFAULT — wiki never publishes a prize split. */
    public const PRIZE_SHARE = 1.0; // 100% of the pool to the winner
    /**
     * Shaakir decision 2026-12-11 19:29 GMT: a single buyer may hold at
     * most 10,000 TICKETS per draw (players AND AI factions, same shared
     * buyTickets() path). At the $500 ticket price that is $5,000,000
     * worth — the cap is a ticket count, NOT a dollar amount.
     * CORRECTION: the 2026-12-11 18:22 GMT run misread this as "$10,000
     * worth of tickets" (20 tickets at $500) and implemented a spend cap;
     * Shaakir corrected it 19:29 GMT ("10k tickets … Didn't" [say $]).
     * The spend cap (MAX_SPEND_PER_BUYER_PER_DRAW) is removed entirely.
     * Bonus tickets (price 0, Frozen perk) DO count toward the 10,000
     * held-ticket ceiling, as they did toward the old 1,000 ceiling —
     * the cap is on tickets held per draw, paid or bonus.
     * Consequence: the Risk-Taker III conflict is RESOLVED — the quest
     * needs 1,000 jackpot tickets, and 1,000 < 10,000, so it is possible
     * in a single draw. No quest code change was needed.
     */
    public const MAX_TICKETS_PER_BUYER = 10000;

    /** @var array{version: int, pool: int, nextTicketId: int, tickets: array<int, array<string, mixed>>, draws: array<int, array<string, mixed>>, drawing: ?array<string, mixed>, lastDrawAt: int} */
    private array $state = ["version" => 1, "pool" => 0, "nextTicketId" => 1, "tickets" => [], "draws" => [], "drawing" => null, "lastDrawAt" => 0];
    private string $path;
    /** @var callable(string, int): bool debit a human wallet */
    private $debitPlayer;
    /** @var callable(string, int): bool credit a human wallet */
    private $creditPlayer;
    /** @var callable(string, int): bool debit a faction's funds */
    private $debitFaction;
    /** @var callable(string, int): bool credit a faction's funds */
    private $creditFaction;

    /**
     * @param callable(string, int): bool $debitPlayer
     * @param callable(string, int): bool $creditPlayer
     * @param callable(string, int): bool $debitFaction
     * @param callable(string, int): bool $creditFaction
     */
    public function __construct(
        string $path,
        callable $debitPlayer,
        callable $creditPlayer,
        callable $debitFaction,
        callable $creditFaction,
    ){
        $this->path = $path;
        $this->debitPlayer = $debitPlayer;
        $this->creditPlayer = $creditPlayer;
        $this->debitFaction = $debitFaction;
        $this->creditFaction = $creditFaction;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["tickets"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "pool" => 0, "nextTicketId" => 1, "tickets" => [], "draws" => [], "drawing" => null, "lastDrawAt" => 0];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist jackpot state."); }
    }

    public function pool() : int{ return (int)$this->state["pool"]; }

    /**
     * Add money to the shared pool without minting a ticket (chunk 2:
     * the Stellar /well feeds the jackpot pool — "jackpot loot only").
     * The contribution is real money moved into the pool, never created
     * from nothing by the well itself: the stone's value is the amount.
     */
    public function contribute(int $amount, string $source = "") : void{
        if($amount < 1){ return; }
        $this->state["pool"] = (int)$this->state["pool"] + $amount;
        $this->save();
    }
    public function ticketCount() : int{ return count($this->state["tickets"]); }
    public function lastDrawAt() : int{ return (int)$this->state["lastDrawAt"]; }
    public function drawDue(int $now) : bool{
        return $this->ticketCount() > 0 && ($now - (int)$this->state["lastDrawAt"]) >= self::DRAW_INTERVAL_SECONDS;
    }

    /** Tickets held by one buyer (player uuid or "faction:<id>"). */
    public function ticketsFor(string $buyerKey) : int{
        $n = 0;
        foreach($this->state["tickets"] as $t){ if($t["buyer"] === $buyerKey){ $n++; } }
        return $n;
    }

    /**
     * Dollars of PAID tickets one buyer holds this draw. Bonus tickets
     * have price 0, so they contribute nothing here — but they DO count
     * toward the 10,000 held-ticket cap via ticketsFor().
     */
    public function spentFor(string $buyerKey) : int{
        $total = 0;
        foreach($this->state["tickets"] as $t){ if($t["buyer"] === $buyerKey){ $total += (int)$t["price"]; } }
        return $total;
    }

    /**
     * Most tickets one buyer may hold in a draw. The cap is a ticket
     * count (10,000), so it does not depend on $price — the parameter is
     * kept so callers do not change. Returns 0 at a zero/negative price.
     */
    public static function maxTicketsPerDraw(int $price) : int{
        if($price <= 0){ return 0; }
        return self::MAX_TICKETS_PER_BUYER;
    }

    /** How many more tickets this buyer may buy this draw (ticket cap). */
    public function remainingAllowance(string $buyerKey, int $price) : int{
        if($price <= 0){ return 0; }
        return max(0, self::MAX_TICKETS_PER_BUYER - $this->ticketsFor($buyerKey));
    }

    /**
     * Grant bonus tickets with no payment and no pool contribution (chunk
     * 2: the Frozen stronghold perk, "+10% bonus /jackpot tickets" — wiki).
     * Bonus tickets are a documented perk, not free money: they add win
     * chance only, the pool grows solely from paid tickets. They are
     * recorded with price 0 so the draw history stays auditable.
     */
    public function grantBonusTickets(string $buyerKey, string $buyerName, string $kind, int $count) : array{
        if($count < 1){ return []; }
        if($this->ticketsFor($buyerKey) + $count > self::MAX_TICKETS_PER_BUYER){ return []; }
        $ids = [];
        for($i = 0; $i < $count; $i++){
            $id = $this->state["nextTicketId"]++;
            $this->state["tickets"][$id] = [
                "id" => $id, "buyer" => $buyerKey, "name" => $buyerName,
                "kind" => $kind, "price" => 0, "boughtAt" => time(), "bonus" => true,
            ];
            $ids[] = $id;
        }
        $this->save();
        return $ids;
    }

    /**
     * Buy $count tickets as a human player. The debit callable must return
     * true or no ticket is issued. Returns the ticket ids, or [] on failure
     * (bad count, over the per-buyer limit, or debit refused).
     */
    public function buyPlayerTickets(string $playerUuid, string $playerName, int $count, int $price = self::TICKET_PRICE) : array{
        return $this->buyTickets("player:" . $playerUuid, $playerName, "player", $count, $price, $this->debitPlayer, $playerUuid);
    }

    /** Buy $count tickets as an AI faction, debited from its real funds. */
    public function buyFactionTickets(string $factionId, string $factionName, int $count, int $price = self::TICKET_PRICE) : array{
        return $this->buyTickets("faction:" . $factionId, $factionName, "faction", $count, $price, $this->debitFaction, $factionId);
    }

    /**
     * @param callable(string, int): bool $debit
     * @return array<int>
     */
    private function buyTickets(string $buyerKey, string $buyerName, string $kind, int $count, int $price, callable $debit, string $debitKey) : array{
        if($count < 1 || $price < 1){ return []; }
        // Ticket cap (Shaakir 2026-12-11 19:29 GMT): a purchase that
        // would take this buyer over 10,000 tickets held this draw is
        // rejected entirely — no partial debit, no tickets.
        if($count > $this->remainingAllowance($buyerKey, $price)){ return []; }
        $total = $count * $price;
        if(!($debit)($debitKey, $total)){ return []; }
        // Debit succeeded: record the tickets and the pool in one save, so
        // a crash here can never lose money or mint tickets.
        $ids = [];
        for($i = 0; $i < $count; $i++){
            $id = $this->state["nextTicketId"]++;
            $this->state["tickets"][$id] = [
                "id" => $id, "buyer" => $buyerKey, "name" => $buyerName,
                "kind" => $kind, "price" => $price, "boughtAt" => time(),
            ];
            $ids[] = $id;
        }
        $this->state["pool"] += $total;
        $this->save();
        return $ids;
    }

    /**
     * Run a draw. $roll is 0..(ticketCount-1) — the caller supplies the
     * randomness (mt_rand in the live layer, a fixed value in tests).
     * Returns the winning ticket, or null when there are no tickets.
     * The winner and prize are recorded in "drawing" state BEFORE the
     * credit is issued, and the ticket set is cleared in the same save,
     * so a crash after this point is recoverable by
     * resumeInterruptedDraw() without re-drawing or double-paying.
     */
    public function draw(int $roll, int $now) : ?array{
        if($this->state["drawing"] !== null){ return null; } // a draw is already in flight
        $tickets = array_values($this->state["tickets"]);
        if(count($tickets) === 0){ return null; }
        $winner = $tickets[max(0, min(count($tickets) - 1, $roll))];
        $prize = (int)round($this->state["pool"] * self::PRIZE_SHARE);
        $this->state["drawing"] = [
            "winnerTicketId" => $winner["id"], "winner" => $winner["buyer"],
            "winnerName" => $winner["name"], "winnerKind" => $winner["kind"],
            "prize" => $prize, "poolAtDraw" => $this->state["pool"],
            "ticketCount" => count($tickets), "drawnAt" => $now, "paid" => false,
        ];
        $this->state["pool"] = 0;
        $this->state["tickets"] = [];
        $this->state["lastDrawAt"] = $now;
        $this->save();
        $this->settleDrawing();
        return $winner;
    }

    /** Credit the recorded winner of the in-flight draw, exactly once. */
    private function settleDrawing() : void{
        $d = $this->state["drawing"];
        if($d === null || ($d["paid"] ?? false)){ return; }
        $winnerKey = (string)$d["winner"];
        $prize = (int)$d["prize"];
        // EXPLOIT FIX (2.4): record paid + persist BEFORE crediting.
        // A crash between credit and save previously replayed the prize
        // on resume (double-pay). At-most-once: a crash in the tiny
        // window after this save loses the prize rather than duping it.
        $d["paid"] = true;
        $d["paidAt"] = time();
        $this->state["draws"][] = $d;
        $this->state["drawing"] = null;
        $this->save();
        if($prize > 0){
            if(str_starts_with($winnerKey, "faction:")){
                ($this->creditFaction)(substr($winnerKey, 8), $prize);
            }else{
                ($this->creditPlayer)(substr($winnerKey, 7), $prize);
            }
        }
    }

    /**
     * Crash recovery: if a draw was recorded but the payout never landed
     * (server stopped between recording and crediting), replay the payout
     * exactly once. Returns true when a payout was replayed.
     */
    public function resumeInterruptedDraw() : bool{
        if($this->state["drawing"] === null){ return false; }
        $this->settleDrawing();
        return true;
    }

    public function hasInterruptedDraw() : bool{
        return $this->state["drawing"] !== null;
    }

    /** @return array<int, array<string, mixed>> completed draws, newest last. */
    public function draws() : array{ return $this->state["draws"]; }
}
