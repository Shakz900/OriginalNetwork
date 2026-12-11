# Jackpot $10,000/player/draw cap + Stellar Well stone values

Shaakir decision 2026-12-11 18:22 GMT. This replaces the plugin defaults
(no spend limit) for the jackpot only. Ticket price, draw schedule and
prize split below are still the plugin defaults from chunk 2 — Shaakir
has now confirmed the $10,000 cap only.

## The numbers

- Ticket: **$500** (plugin default — the CosmicPE wiki never publishes a
  ticket price).
- Draw: **every 24 hours** (plugin default — the wiki never publishes a
  draw schedule).
- Prize: **100% of the pool to the winner** (plugin default — the wiki
  never publishes a prize split).
- **Cap: $10,000 of paid tickets per buyer per draw**
  (`JackpotService::MAX_SPEND_PER_BUYER_PER_DRAW`). At $500 that is
  **20 tickets**. The cap is computed from the price
  (`maxTicketsPerDraw($price)` = floor(10000 / price)), so it stays
  correct if the ticket price ever changes — it is not a hardcoded 20.
- **Same cap per AI faction per draw.** `AiJackpotRules::ticketsToBuy()`
  never returns more than floor(10000 / price) (20 at $500, 40 at $250).
  The old fixed `MAX_TICKETS_PER_DRAW = 25` ceiling was removed: a fixed
  ticket count is wrong when the price changes. The 10%-of-free-funds
  rule and the $5,000 essential reserve are unchanged.
- **Bonus tickets excluded.** Frozen stronghold perk bonus tickets cost
  $0 and add win chance only; they do not count toward the $10,000 spend
  cap and do not add money to the pool. The pool grows only from paid
  tickets (plus Stellar Well stone contributions — see below).
- **Rejection is all-or-nothing.** A purchase that would take a buyer's
  paid spend for the draw over $10,000 is rejected entirely: no partial
  debit, no tickets. `/jackpot buy` tells the player the $10,000 cap,
  how many tickets they already hold this draw, and how many more they
  can still buy; a successful buy shows the remaining allowance.

## Stellar Well stone values (confirmed, unchanged)

`StellarWellRules::STONE_VALUES` was already pebble = $1,000 and
stone = $10,000, and was not changed. Tossing a stone adds its value to
the shared jackpot pool ("jackpot loot only", changelog 2025-08-05).

## CONFLICT — Risk-Taker III (needs Shaakir's decision, NOT redefined here)

Quest "Risk-Taker III" is "buy 1,000 jackpot tickets"
(`QuestService::UNAVAILABLE_WIKI_QUESTS` — currently unavailable).
Buying 1,000 tickets in one draw costs $500,000 at $500/ticket, far
over the new $10,000/draw cap, so the quest as written is now
unreachable in a single draw — and no multi-draw accumulation exists
for it either. `JackpotService::MAX_TICKETS_PER_BUYER` (1000) is kept
as-is; only the spend cap binds. Options for Shaakir (no action taken):

1. Redefine the quest (e.g. buy 1,000 tickets in total across draws,
   or buy the 20-ticket cap in one draw), or
2. Exempt the quest from the cap, or
3. Leave Risk-Taker III unavailable permanently.

Do NOT redefine the quest, change the cap, or add an exemption without
his explicit decision.

## Tests

`tests/jackpot-cap.php` — run standalone: `php tests/jackpot-cap.php`.
Covers the cap, the AI cap at $500 and $250, bonus-ticket exclusion,
pool-only-from-paid-tickets, and the Stellar Well stone values.
