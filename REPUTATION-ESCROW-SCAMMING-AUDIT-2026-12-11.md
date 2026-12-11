# Reputation, Escrow & Scamming Audit — 2026-12-11

Read-only audit first (code traced entry point → service → storage → effect).
Nothing was duplicated or replaced. One real bug was found and fixed (see §6).
Live Bedrock verification: NOT DONE (needs Shaakir's Windows server + Bedrock client).

## 1. What reputation functionality already exists

There are **three separate reputation systems that are not connected to each other**.
None of them is a single "player reputation". This is the single biggest finding.

### 1a. SocialSimulation reputation — the one players actually see
- `src/Factions/SocialSimulationService.php`, persisted in `social_simulation.json`
  (`reputation[uuid => 0–100]`, default 50).
- Entry point: `/network rep [online-player]` (`NetworkCommand.php:38`) shows
  score + tier (Trusted ≥85 / Known ≥65 / Neutral ≥40 / High risk <40).
- Callers that change it: `FactionWarService` — war kill +2 to killer, −1 to victim
  (audit fix, 2026-12-11). No other caller: trading, escrow, scams, bounties,
  betrayals never touch it.
- It gates nothing except NPC chat lines: the chat personas refuse to middleman
  below 75 rep and refuse to trade below 70 rep — but **there is no middleman
  mechanic at all** (see §3), so the 75-rep gate is advice text, not enforcement.
- Weakness: `rememberEvent()` keeps only the last 10 events, so the audit trail
  behind a reputation score is tiny and overwritten within minutes of play.

### 1b. ServerHistory reputation — write-only, unbounded, never decreases
- `src/Factions/ServerHistoryService.php`, `server_history.json`
  (`reputation[actor => int]`, starts 0).
- `record("kill"|"raid"|"betrayal"|"loot", …)` adds +3 × severity (+12 for raids).
  It only ever increases — a player who raids constantly looks maximally reputable.
- `getReputation()` exists but **has no caller anywhere in the codebase**
  (verified by grep). No command, no AI decision, no trade check reads it.
- "betrayal" is a recognised event type in the `record()` switch, but **no code
  ever records a betrayal event** (grep: zero callers). The type exists; the
  behaviour does not.

### 1c. Escrow trading reputation — the only one tied to real trades
- `src/Economy/EscrowStore.php` (`reputation[uuid => {completed, cancelled,
  disputed, volume, name}]`) + `EscrowDeal::reputationScore()`:
  score = completed×10 + volume/100000 − disputed×5 − cancelled×1, floored at 0;
  tiers Newcomer / Trusted Trader (≥10) / Reliable Trader (≥50) / Elite Trader (≥150).
- Entry point: `/escrow stats` shows your own tier + score; `/escrow journal`
  shows the deal journal.
- Callers: `EscrowService::release()` records "completed" for both parties;
  `cancel()`/`dispute()` record "cancelled"/"disputed" (see bug, §6).
- It is **not read by anything**: no trade, AH listing, escrow creation or AI
  decision checks a counterparty's escrow reputation before dealing with them.
  `/network rep` shows the SocialSimulation score, not this one — so the
  reputation a player is shown is a different number from the reputation their
  trading actually built.

**Verdict §1: PARTIAL.** Three stores, three scales, one visible, none connected,
none gating trades. A player can have 50/100 social rep, an ever-growing
ServerHistory rep, and an Elite Trader escrow tier — or the reverse — at the same
time, with no system reconciling them.

## 2. What escrow functionality already exists

Verified against the code (`src/Economy/EscrowService.php`,
`EscrowDeal.php`, `EscrowStore.php`, `EscrowListener.php`, `EscrowCommand.php`).
This is the strongest system in the repo. All claims from the previous audit hold.

- **State machine:** pending → active → ready → releasing → completed, plus
  cancelled / expired / disputed / failed. Transitions enforced by
  `EscrowDeal::canAccept/canDeposit/canConfirm/canCancel/canDispute`.
- **Deposits are atomic per side:** `deposit()` debits money first, then takes
  the hand item; a failed item take refunds the money already debited
  (`refundMoney`). Items are encoded at deposit time (`ItemCodec`), so the
  exact item (enchants/NBT/lore/durability) is held — the seller cannot swap
  it for a worse one afterwards. Money is debited at deposit, not at release.
- **High-value confirmations:** deals ≥ $1,000,000 or involving a faction need
  2 confirmations per side (`requiredConfirms`); normal deals need 1.
- **Fees:** 2% of the money in the deal, taken from the seller's proceeds at
  release (`releaseSideTo`); fee is recorded on the deal.
- **Faction sales:** leader-only, buyer must already be a faction member
  (checked at create, accept AND release — a faction that stops being
  transferable fails the whole deal and refunds instead of half-completing).
- **Journal + history + stats:** every create/accept/deposit/confirm/cancel/
  dispute/resolve/expire/completed is journalled (`EscrowStore::journalAdd`,
  capped implicitly by deal volume); `/escrow history` and `/escrow journal`
  expose it; `/escrow stats` exposes reputation + server totals.
- **Returns box / recovery:** offline recipients get items/money via
  `giveOrReturn()` → returns box, claimable with `/escrow collect`;
  `recoverInterrupted()` resumes deals left in "releasing" by a crash and
  refunds deals that expired while the server was down; per-side
  `money_released` / `items_released` / `faction_released` flags make release
  idempotent, so a resumed release never pays twice. `sweepExpired()` refunds
  deposits and marks deals expired (run every 5 minutes from Main).
- **Disputes / refunds / staff:** `dispute()` freezes the deal (assets stay
  locked); `resolve()` (staff, `originalnetwork.admin`) releases or refunds;
  a faction transfer failing mid-release freezes the deal as disputed instead
  of losing assets; a held item that fails to decode freezes the deal instead
  of being deleted.
- **Limits:** max 5 open deals per player, $100,000,000 per side, at most one
  hand item per side, 24h expiry (configurable).

**Verdict §2: COMPLETE (code + tests).** Escrow genuinely protects the scams it
covers: item-swap after agreement, money-not-paid, faction-not-transferred,
crash mid-release, expiry. See §3 for what it does NOT cover.

## 3. Whether actual scamming mechanics exist

**No. There is no scamming mechanic in the game — only the word "scam" in
chat lines and quest names.** Do not mark scamming complete because reputation,
betrayal history or escrow exists.

What was checked:
- **No `/trade` command exists.** There is no direct player-to-player trade UI.
  The only ways to move value between players are: `/escrow` (protected, §2),
  `/ah` buy/sell (protected: buyer pays, seller is credited minus 5% fee, item
  delivered — `AuctionHouseService::buy`), `/money pay` (see below), and
  dropping items on the ground (unprotected by design).
- **`/money pay` is the unprotected trade path** (`MoneyCommand` →
  `EconomyService::transfer`, irreversible, no confirmation screen, no item
  attached, no record beyond the economy ledger). The classic scam — "pay me
  first, I'll give you the item after" — works exactly as stated: the victim
  pays, the scammer keeps the money, and there is no in-game mechanism to
  reverse it. The only counterplay is social: check `/network rep`, use
  `/escrow` instead, or don't pay first. The NPC chat personas say exactly
  this ("price first, then use ah or a trusted mm"), but nothing enforces it.
- **CoinFlip** (`CoinFlipService`) is a 50/50 wager with both balances checked
  before the flip and a single atomic `transfer()` — it cannot be rigged by a
  player. The quests named "Coin Flip Scammer" / "Coin Flip Scams" are just
  quest titles for winning/losing coinflip money; no scamming happens.
- **No player reports / evidence system.** There is no `/report` command, no
  way to attach evidence (screenshots are mentioned only in an NPC chat line:
  "screenshots and a clean trade history matter"). Disputes exist only inside
  escrow, where the evidence is the deal record itself.
- **No middleman mechanic.** NPC chat offers to middleman ("I can middleman
  if both sides agree") and gates it at 75 rep, but no code implements a
  middleman holding items/money. `/escrow` is the de-facto middleman and the
  chat lines now say so (fixed in this audit, §6).
- **No fake-offer / misleading-listing mechanic.** AH listings show the real
  decoded item; escrow deposits hold the real item. Nothing in the game lets
  a player (or AI) present one item and deliver another — which is good for
  security, but it means "scamming" as gameplay does not exist yet.

**Verdict §3: MISSING.** Escrow protects against scams; it does not implement
scamming as a mechanic. Any future scam/deception mechanic must be a designed
system with clear rules, counterplay and safeguards (see §5), not an emergent
property of unprotected `/money pay`.

## 4. Whether AI can deceive or betray players

**No — not as a decision. AI cannot currently deceive or betray anyone.**

- **AI–AI diplomacy** (`AiFactionDirector::updateDiplomacy`): relations form
  (shared enemy → ally), decay (ally 7d, enemy/rival 14d, truce expiry), and
  wars start — but only between non-allies. `startWarIfReady` explicitly skips
  allies and truces, and there is no code path that turns an ally into an
  enemy for gain. No betrayal decision exists; "betrayal" is only a
  `ServerHistory` event type with zero callers (§1b).
- **AI–player diplomacy** (`FactionDiplomacyService`): player factions can
  request/accept/decline/cancel alliances and set enemies. There is no
  betrayal action, no penalty for breaking an alliance, and AI factions are
  not diplomacy counterparts at all (the service only handles player factions
  from the database; AI factions live in the campaign JSON).
- **AI trading deception:** AI factions do not trade yet (see wishlist §9) —
  they have no wallet, no listings, no offers — so they cannot make fake
  promises or misleading offers. The AI economy brain buys God Sets from its
  own simulated stockpile; no player ever sees an AI offer.
- **AI memory does influence behaviour** (grudges ≥60 launch raid parties;
  2+ losses trigger avoid + counter-tactics; `BotMemory` tactic counters),
  but the memories are about combat, not about trades, agreements or trust.
  A player who scams an AI faction (impossible today — there is no trade to
  scam in) would be treated as unknown next time.
- **Spies/mercenaries** (new, 2026-12-11 decisions) are the first systems
  where deception/betrayal are designed in: spies have detection/exposure,
  mercenaries have loyalty/betrayal. They must be built on the rules in §5.

**Verdict §4: MISSING.** Betrayal exists as a word in a history event type and
in the wishlist. No AI decision, no player action, and no consequence implements it.

## 5. What is missing and needs implementation

In priority order. Every item below is a designed system, not a bug fix.

1. **One reputation, or an explicit mapping.** Decide: either unify the three
   stores into one score (social 0–100 as the display, escrow record as the
   trade component, history as the event log), or document that they are
   different things and show all three where relevant. Until then, `/network
   rep` shows a number that trading never built and escrow never reads.
   *Acceptance: a completed escrow deal moves the score `/network rep` shows;
   a disputed deal moves it down; the score is read before a trade is allowed
   to proceed unprotected.*
2. **Scam/deception rules with counterplay (designed, not emergent).**
   Minimum viable design: AI (and, later, players) may make a *negotiation
   offer* that differs from the final deal — e.g. an AI faction offers a price,
   then demands more at the escrow stage — but the escrow deposit always shows
   the exact item + money before either side confirms, so the deception is
   always visible before money moves, and walking away costs nothing.
   Consequences must be real: a detected deception records a "scam" event in
   ServerHistory, drops the deceiver's reputation in ALL THREE stores, adds a
   grudge, and makes every AI faction refuse unprotected deals with that
   player/faction for a bounded time. Counterplay: `/escrow` (always safe),
   `/network rep` + `/escrow stats` before dealing, and a player report
   command that attaches the journal entry as evidence.
3. **Player reports + evidence.** `/report <player> <reason>` storing
   reporter, target, reason, time and the relevant escrow journal / economy
   ledger entries; staff view via `/escrow journal` / a report list. Without
   this, "consequences for scams" cannot be enforced against players at all.
4. **AI betrayal decision.** A real decision in `AiFactionDirector`: an ally
   with high war score / low loyalty / a tempting target may break the
   alliance (recorded as a "betrayal" history event, reputation hit, grudge,
   immediate war declaration). It must be rare, telegraphed (alliance
   strength decays first), and never silent — the betrayed faction is told.
5. **AI memory of individual players for trading.** The new AI trading work
   must record per-player trade outcomes (honoured / broken / scam attempt)
   in `BotMemory` / director state and feed them into offer decisions:
   repeat scammers get worse prices, escrow-only terms, or refusals; reliable
   traders get better prices. This is now a stated directive (2026-12-11
   12:01 GMT) and the trading implementation must include it, not bolt it on.
6. **Middleman honesty.** Done in this audit (§6): NPC chat no longer promises
   a middleman service that does not exist; it points to `/escrow`.
7. **Reputation history depth.** `SocialSimulationService` keeps 10 events —
   too few for any dispute to be investigated. Raise the cap (or move events
   to ServerHistory, which keeps 1,200) before reports depend on it.

## 6. Bug found and fixed in this audit

**Escrow dispute/cancel reputation penalised the wrong people.**

- `EscrowService::dispute()` recorded a "disputed" mark against **both**
  parties — including the victim who opened the dispute. Opening a dispute
  against a scammer cost the victim 5 reputation points, exactly as much as
  the scammer. `cancel()` did the same with "cancelled" marks for both sides.
- `cancel()` on a public listing that nobody had accepted recorded a
  reputation entry for the empty counterparty uuid `""`.
- **Fix:** `dispute()` now records "disputed" only against the *other* party
  (the one being disputed against), and `cancel()`/`dispute()` skip empty
  uuids entirely. `EscrowStore::recordReputation()` now ignores empty uuids
  as defence in depth (a store-level invariant: no reputation record can ever
  exist for `""`).
- **Tests:** added to `tests/run.php` — cancelling an unaccepted public deal
  creates no `""` reputation record; disputing records "disputed" only for the
  other party, never for the disputer. (Service-level tests use
  `EscrowStore` directly, since `EscrowService` needs a live server.)

Also fixed in this audit (honesty, no behaviour change): the SocialSimulation
chat personas no longer offer to middleman a trade themselves; they now point
players to `/escrow`, which is the real middleman.

## 7. What escrow protects against — and what it does not

| Scam / failure | Protected? | How |
|---|---|---|
| Item swapped after agreement | Yes | Item encoded + held at deposit; seller cannot touch it |
| Money never paid | Yes | Money debited at deposit, held by escrow |
| Faction not transferred | Yes | Validated at create/accept/release; failure refunds whole deal |
| Seller disappears / goes offline | Yes | Assets held; expiry refunds; returns box for offline recipients |
| Crash mid-release | Yes | `releasing` state + per-side flags resume without double-pay |
| Deal expires | Yes | `sweepExpired()` refunds deposits |
| Dispute over terms | Partial | Deal freezes, staff resolve release/refund — but the *reason* is free text only, no attached evidence |
| Pay-first `/money pay` scam | **No** | Irreversible transfer, no item attached — use `/escrow` instead |
| Dropped-item trade scam | **No** | Ground drops are unprotected by design |
| Fake promises in chat | **No** | Chat is not a contract; only an escrow deal is |
| AI deception / betrayal | **N/A** | No AI trade or betrayal decision exists yet |

**Bottom line:** escrow is complete and trustworthy for the trades it covers.
Reputation is fragmented and mostly decorative. Scamming and betrayal do not
exist as mechanics yet — they are words in chat lines, quest titles and one
unused history event type. The new spies/mercenaries/AI-trading work must build
deception on top of escrow validation (exact item + money visible before
confirm, walk away free, recorded consequences), never by bypassing it.
