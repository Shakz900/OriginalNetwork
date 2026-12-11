# Escrow — OriginalNetwork

A neutral, automated third party that holds both sides' assets until a
deal is fulfilled. Implemented in `src/Economy/` (`EscrowDeal`,
`EscrowStore`, `EscrowService`, `EscrowListener`), commanded by
`src/Commands/EscrowCommand.php` (`/escrow`, alias `/esc`), wired in
`src/Main.php`, configured under `escrow:` in `resources/config.yml`.

## How a deal works

1. `/escrow create <player|anyone> <your offer> <their offer>` — e.g.
   `/escrow create Steve hand 5000` (your hand item for their $5,000),
   `/escrow create anyone 10000 none` (public listing).
2. The counterparty accepts (`/escrow accept <id>`; anyone may accept a
   public listing).
3. Each side deposits their whole offer (`/escrow deposit <id>`). Money
   is debited from the wallet; the hand item is taken; a faction offer is
   locked by re-checking leadership. Deposits are persisted immediately.
4. Each side confirms (`/escrow confirm <id>`). High-value deals
   (≥ $1,000,000 total money, or any faction) need 2 confirmations
   per side.
5. On the final confirmation the service releases: money (minus the 2%
   fee) is credited, items are given (or held in the returns box when the
   recipient is offline / inventory full), faction leadership is
   transferred via `Database::transferFactionLeadership`.
6. Expiry (24h default): unfinished deals auto-refund. Disputes freeze
   the deal; staff resolve with `/escrow resolve <id> <release|refund>`.

## Offer tokens

Money: `5000`, `$5000`, `5k`, `1.5m`, `money:5000` (max $100,000,000
per side — the wallet cap). `hand`: the item in hand at deposit time
(one per side). `faction`: the offerer's faction — **the buyer must
already be a member of that faction**, because the database only
promotes existing members to leader. `none`: offer nothing.

Account selling is NOT supported: credentials cannot be held or
verified by a plugin.

## Safety / crash recovery

- Every mutation saves `escrow.json` immediately (atomic tmp+rename via
  `JsonFileStore`); corrupt files are backed up and reset.
- Release is a persisted state machine (`ready -> releasing ->
  completed`) with per-side `money_released` / `items_released` /
  `faction_released` flags. A crash mid-release resumes on next enable
  (`EscrowService::recoverInterrupted`) without paying twice.
- Refunds are likewise flagged (`money_refunded` / `items_refunded`).
- A faction that stops being transferable before release fails the
  whole deal and refunds instead of releasing half a deal.
- A held item that fails to decode freezes the deal as disputed for
  staff instead of being deleted.
- Double deposits, double confirmations and duplicate releases are
  rejected by the state machine (`EscrowDeal::canDeposit` /
  `canConfirm` / status checks).
- Full inventories: leftovers are dropped at the recipient's feet when
  online, or held in the escrow returns box (`/escrow collect`) when
  offline.
- Disconnects: deposits are already persisted; offline release goes to
  the returns box + offline-safe wallet credit. Joining players are
  told about deals waiting on them and held items (`EscrowListener`).

## Extras

- Public listings: `/escrow listings` (GUI) — create with `anyone`.
- History: `/escrow history` (own journal), `/escrow journal` (staff).
- Reputation: completed deals + volume raise the score; disputes and
  cancellations lower it. Tiers: Newcomer / Trusted Trader (10) /
  Reliable Trader (50) / Elite Trader (150). `/escrow stats`.
- Staff: `/escrow admin` (totals + disputed deals), `/escrow inspect
  <id>`, `/escrow resolve <id> <release|refund>`, `/escrow journal`.
- Audit log: every create/accept/deposit/confirm/cancel/dispute/
  resolve/expire/complete is journaled with actor, deal id and detail
  (capped at 2,000 entries, like the economy ledger).

## Requirement checklist

| Requirement | Status |
|---|---|
| Item-for-money, item-for-item, large money transfers | Implemented, build-tested (pure logic + store tests) |
| G-Sets / God Sets / enchanted gear / spawners / crate keys / rare drops | Implemented — items move via `ItemCodec`, which preserves enchantments, custom NBT, lore and durability |
| Faction ownership transfer / acquisition | Implemented, build-tested — leader-only, buyer must already be a member (DB rule), re-validated at deposit and release |
| Transaction history (players + staff) | Implemented — per-player history + staff journal |
| Deposit / lock / verify / confirm / release | Implemented, build-tested |
| Expiry auto-refund | Implemented, build-tested (sweep runs every 5 min + on menu open + on enable) |
| Dispute freeze + staff resolve release/refund | Implemented, build-tested |
| Commands (all listed in the brief) | Implemented — `/escrow` + create/view/accept/deposit/confirm/cancel/dispute/history/stats/listings/collect, staff admin/inspect/resolve/journal |
| GUI (both players, id, assets, deposit status, status, expiry, confirmations) | Implemented — MenuForm main menu, listings, my deals, detail view with state-aware action buttons |
| Persistent storage across restarts | Implemented — `escrow.json`, tested reload round-trip |
| Complete item serialisation | Implemented via `ItemCodec` (PocketMine JSON form) |
| Economy integration | Implemented — `EconomyService` only, no second economy |
| Faction integration | Implemented — `Database` faction methods only |
| Atomic handling + crash recovery | Implemented — releasing-state resume + per-step flags, tested at state-machine level |
| Journals / audit logs | Implemented |
| Anti-duplication / anti-exploit | Implemented — single-deposit, single-release, status-gated transitions, max 5 open deals per player, $100M per-side cap |
| Disconnect / reconnect handling | Implemented — persisted deposits, offline release to returns box, join notices |
| Full-inventory safety | Implemented — drop leftovers / returns box |
| Permission checks | Implemented — `originalnetwork.command` for players, `originalnetwork.admin` for staff actions |
| No asset loss on crash | Implemented as above; see "Safety" |
| Public listings | Implemented |
| High-value protection | Implemented — 2 confirmations per side + flagged in GUI |
| Completed stats | Implemented — `/escrow stats` + server totals |
| Trading reputation | Implemented — score + tiers |
| Configurable fees | Implemented — `escrow.fee-rate` (default 2%), expiry, threshold, max open deals |
| Staff dispute management | Implemented |
| Account selling | Deliberately NOT enabled (see above) |

## Verification status

- `php -l` clean on all new/changed files.
- `php tests/escrow.php`: 69 checks pass (offer parsing, state
  machine, high-value rules, reputation, store persistence, journal,
  returns, stats, corrupt-file recovery).
- `php tests/run.php`: the full suite currently fails on an unrelated
  check owned by concurrent work (player-vault tiers); escrow adds no
  failures there — it does not touch vaults, quests or run.php.
- **Runtime-verified: NO.** Live Bedrock verification (two real
  players trading, disconnect mid-deal, faction sale, staff dispute)
  needs Shaakir's server + client and has not been done.
