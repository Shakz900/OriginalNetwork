# Jackpot 10,000-tickets-per-buyer-per-draw cap + Stellar Well stone values

Shaakir decision 2026-12-11 19:29 GMT: the cap is **10,000 TICKETS per
buyer per draw**. Ticket price, draw schedule and prize split below are
still the plugin defaults from chunk 2 — Shaakir has confirmed the cap
only (in tickets).

CORRECTION: the 2026-12-11 18:22 GMT run misread this as "$10,000
worth of tickets" (20 tickets at $500) and implemented a spend cap
(`MAX_SPEND_PER_BUYER_PER_DRAW`). Shaakir corrected it 19:29 GMT
("10k tickets … Didn't" [say $]). The spend cap is removed entirely;
the cap is now `JackpotService::MAX_TICKETS_PER_BUYER = 10000`.

## The numbers

- Ticket: **$500** (plugin default — the CosmicPE wiki never publishes a
  ticket price).
- Draw: **every 24 hours** (plugin default — the wiki never publishes a
  draw schedule).
- Prize: **100% of the pool to the winner** (plugin default — the wiki
  never publishes a prize split).
- **Cap: 10,000 tickets per buyer per draw**
  (`JackpotService::MAX_TICKETS_PER_BUYER`). At $500 that is
  **$5,000,000 worth** — the cap is a ticket count, NOT a dollar amount,
  so it does not change if the ticket price ever changes.
- **Same cap per AI faction per draw.** `AiJackpotRules::ticketsToBuy()`
  never returns more than 10,000, whatever the price or balance. The
  10%-of-free-funds rule and the $5,000 essential reserve are unchanged
  and still bind below the cap in practice (a faction needs $50,000,000
  of free funds before the 10% rule alone would reach 10,000 tickets
  at $500).
- **Bonus tickets count toward the cap.** Frozen stronghold perk bonus
  tickets cost $0 and add win chance only, and do not add money to the
  pool — but they count toward the 10,000 held-ticket ceiling, as they
  did toward the old 1,000 held-ticket ceiling. The pool grows only from
  paid tickets (plus Stellar Well stone contributions — see below).
- **Rejection is all-or-nothing.** A purchase that would take a buyer
  over 10,000 tickets held this draw is rejected entirely: no partial
  debit, no tickets. `/jackpot buy` tells the player the 10,000-ticket
  cap, how many tickets they already hold this draw, and how many more
  they can still buy (in tickets); a successful buy shows the remaining
  allowance.

## Stellar Well stone values (confirmed, unchanged)

`StellarWellRules::STONE_VALUES` was already pebble = $1,000 and
stone = $10,000, and was not changed by this correction — the $10,000
here is a STONE VALUE, not the jackpot cap. Tossing a stone adds its
value to the shared jackpot pool ("jackpot loot only", changelog
2025-08-05).

## RESOLVED — Risk-Taker III (was a conflict, now resolved by the correction)

Quest "Risk-Taker III" is "buy 1,000 jackpot tickets"
(`QuestService::UNAVAILABLE_WIKI_QUESTS` — currently unavailable).
Under the misread $10,000 spend cap it needed $500,000 in one draw and
was unreachable, which is why it was listed as an open conflict needing
Shaakir's decision. Under the corrected 10,000-ticket cap, 1,000 <
10,000, so the quest IS possible in a single draw. No quest code change
was needed and none was made; the quest stays unavailable only because
its availability is a separate QuestService matter, not because of the
cap. The conflict is closed.

## Tests

`tests/jackpot-cap.php` — run standalone: `php tests/jackpot-cap.php`.
Covers the 10,000-ticket cap (10,000 OK, 10,001st rejected, remaining
allowance in tickets), the AI cap at $500 and $250, bonus tickets
counting toward the held-ticket ceiling, Risk-Taker III's 1,000-ticket
buy succeeding, pool-only-from-paid-tickets, and the Stellar Well stone
values.
