# OriginalNetwork — Final Verification Checklist (2026-12-12 reconciliation)

Single authoritative status separation. **LIVE-BEDROCK-VERIFIED is
empty for everything** — no Bedrock client test has been done; that
is Shaakir's Windows server + client step and is never claimed here.

## Git reconciliation (point 1)

- Stage A–D local commits: `60eb423 a0d371b 9b39ae5 73a41b1`
  (A), `3eabd03 af0a8f7 c49fb5d 1309991` (B), `68bb76d bbc173b
  80dca7f` (C), `8cd6226 0613519` (D), on top of timing head
  `5fd9308`. 33 files changed A–D.
- Builders did not push (by protocol); **parent snapshot-pushed**
  Stage D as `6027eb1` + `db27825` (464 eligible files). Verified
  against sync record `OriginalNetwork.muse-github-snapshot-sync.json`
  (27 entries): last two pushes contain exactly the 464 eligible
  files, none missing, none extra.
- Excluded from public repo by snapshot rules: 12 binary reference
  images (`docs/reference/*.jpg`, incl. god-bow/scoreboard/cosmic-ref
  01–10). They exist locally only. No other unpushed Stage A–D change.
- This reconciliation adds local commits `11e5f9e`, `fda9e3c`,
  `5585972` (+ this docs commit) — **not yet pushed**; parent
  verifies/pushes/phar. Final verified code SHA: `5585972`.

## Verification run against `5585972` (point 3)

| Check | Result |
|---|---|
| Full suite `tests/run.php` | **2,691 PASS, exit 0** (was 2,665; +26 reconciliation) |
| `php -l` all src | 365 files clean |
| PHPUnit | 31 tests / 128 assertions OK |
| validate-source | exit 0 (1 pre-existing EndMobSpawnerService warning) |
| PHPStan L5 vs Axolotl 5.51.3 phar | 446 findings, exit 1 — exactly the recorded baseline, none new in touched files; 3 were real (`RIGHT_CLICK_AIR` undefined) and are now fixed, so baseline should drop on next run |
| Axolotl 5.51.3 load (phar 4,038,716 bytes) | Done (9.195s), 0 CRITICAL/ERROR/Fatal, **0 leaked-entity warnings**, clean stop, 0 players |
| 7-day 20-faction sim (`SIM_DAYS=7`) | exit 0; gathered 71,632, listed 1,990 (max 12/hour), sold 378, wars 154, alliances 31, recruits 311, mercs 19, scouts 21,639, events 3,910; money reconciles exactly (294,154 + 588,146 − 135,300 = 747,000); stockpiles reconcile with provenance ledger; restart burst bounded |
| Live Bedrock | **NOT DONE** |

## Status by area

| Area | IMPLEMENTED | AUTOMATED-TESTED | AXOLOTL-LOAD-TESTED | LIVE-BEDROCK-VERIFIED |
|---|---|---|---|---|
| 20 AI factions, intel/no-omniscience, event intel, war telemetry | yes | stage-a | yes (war declared live, Stage A) | no |
| Scheduling/timing, recruitment, provenance, AH 40% supply | yes | stage-b, ai-timing | yes | no |
| Physical/simulated reconciliation, production lifecycle | yes | stage-c | yes | no |
| Trust tiers, merc escrow, diplomacy, scam propagation, ghosts | yes | stage-d | yes (siege TPS ~19–20, 0 players) | no |
| Cannon backoff, entity-leak fix, raid teleport/logout | yes (2026-12-12) | reconciliation | yes (0 leaked, 0 abort spam) | no |
| Economy conservation (jackpot/AH/escrow/merc/war vault) | yes | reconciliation, escrow, jackpot-cap, stage-b/d | partial | no |
| Practice parties, 1v1/5v5/6v6/10v10 | yes | parties-teammodes | load only | no |
| CosmicPE Raid Status | yes | chunk2, reconciliation | load only | no |
| Betrayal mechanics | yes | checkpoint22/23, stage-d | load only | no (0 betrayals in sim) |
| Enchants (230) | yes, APPROX 23 | enchant tests | smoke tests in-server | no |
| /vote claim | BLOCKED — no vote site/verification API | — | — | — |
| Hardpoint arena | BLOCKED — no coordinates from Shaakir | — | — | — |
| Jackpot defaults $500/24h/100% | plugin defaults, unconfirmed by Shaakir | jackpot-cap | load only | no |

## Outstanding defects / honest gaps

- Economy deflationary without player demand (7-day sim vaults
  747k → 294k); earning progression PARTIAL.
- Betrayals 0 in both sim runs — mechanic exists, emergence rate
  unproven live.
- PHPStan 446 baseline (always-true/false, method_exists, unused
  properties) — recorded, not clean.
- Pathfinding ~11.6ms/route is the loaded hot spot (budget-gated).
- Named Task subclasses not SafeTick-wrapped.
- Player-load performance (1 player vs 20 AI, PvP) untested.
- 12 reference JPGs local-only (snapshot binary exclusion).

## 2026-12-12 outstanding-issues pass (Shaakir 08:55 + 08:57 GMT)

Local commits (parent-verified 2,708 PASS exit 0, snapshot-pushed):
`9fa7651` economy/betrayal, `55f92a1` pathfinding budget+packed A*,
practice leaderboard, trust tiers, `581877b` sim daily snapshots,
`688f734` + `3673324` PHPStan genuine fixes, `/network perf`,
load-test runbook, final local SHA `5e704b1`.
Phar built from that tree: 4,065,557 bytes,
SHA-256 `e8439d205a4bd9ebe4b985af7e565d744af22012f06776fa8d371e530114f134`.

- Economy: root causes were one-way downward recorded-price ratchet,
  AI sell markup (1.15–2.0x) above AI buy threshold (<1.0) so AI
  listings were unbuyable by AI, market keys missing each other
  ("Diamond Sword" vs "diamond_sword"), and $25k spies/$19k mercs
  draining ~$700-item vaults ungated. Fixed: decayed demand index
  (player sale weight 1.0, faction 0.4, 3-day half-life), two-way
  EMA recorded prices bounded ±20%/sale, demand-adjusted listing
  prices (cold −8%, hot +35%), markup recentred ~0.94–1.2, buy
  threshold ~0.82–1.1, demand-aware recipe choice, discretionary
  spend gates (spy ≤20%, merc ≤25% of vault, reserve intact).
  No fictional money: every source/sink explicit.
- 7-day sim (SIM_DAYS=7, report docs/SIM-7DAY-REPORT-2026-12-12.md
  with daily per-faction snapshots): gathered 68,105; listed 1,963
  (max 12/hour); sold 501 (AI-AI 493, simulated-player 8, tracked
  separately); wars 148; alliances 33; **betrayals 0 — stable run,
  valid outcome, not forced**; recruits 292; mercs 5; spies 2;
  money reconciles exactly: vaults 513,216 + sinks 248,906 −
  player demand 15,122 = initial 747,000 (vaults were 294,154).
- Betrayal: was structurally near-impossible (loot/theirBetrayals
  hardcoded 0, alliances never re-evaluated in sim). Now requires
  deteriorated relationship (value<10, opinion<15), real believed
  loot from intel only, alliance age, shared enemies, desperation,
  strength ratio; no randomness, no quota. Tests prove snake+
  collapsed+weak+desperate betrays, loyal/contented never does.
- Pathfinding: budget 2.5ms/tick, max 6 routes/tick, halved <15 TPS,
  quartered <10, deferrals counted (`/network perf` shows it).
  Packed-int A* + binary heap + octile heuristic: maze 9.09→6.84ms
  (−25%), unreachable 24.6→19.9ms, live radius-8 grid 0.092ms
  (VM-measured; string-key path slower on small grids — honest).
  Decision quality not reduced for TPS.
- Practice leaderboard: `/practice top [kit|overall]`, games-weighted
  overall (min 3 games), own placement, ties share place.
- Trust tiers: tier1 containers expanded (shulker/hopper/dispenser/
  dropper/furnaces/brewing), tier2 trapped-chest vaults, ender chest
  personal/never gated, grant expiry, `/f trust list`, offline
  revoke, blocked-access audit throttled 1/10s.
- PHPStan L5: **446 → ~212** genuine reduction, no blanket ignores:
  ENGINEER match arms (would throw UnhandledMatchError), Phoenix
  proc-gate brace bug ($sneakBonus undefined, gate swallowed), dead
  fork-compat method_exists guards removed (incl. OBSIDIAN_SLAB
  which does not exist in Axolotl 5.51.3), undefined $battleX/Z,
  incomplete state shapes completed, dead LMS fallback removed.
  Remaining ~212 are mostly always-true/false narrowing and
  shape-offset noise; recorded, not suppressed.
- Load test: docs/LOAD-TEST-2026-12-12.md runbook (baseline, AI war,
  PvP+AI, cannons, chunks, KOTH, restart under load) + `/network
  perf` instrumentation. Headless numbers are NOT live verification.
- Suite at final SHA: exit 0 (2,708 PASS lines; stage-d sim counts
  vary by run). LIVE-BEDROCK-VERIFIED stays empty.

## 2026-12-12 lifecycle pass (Shaakir 09:27–09:30 GMT)

Shaakir rejected the previous 7-day sim as not demonstrating the
gameplay lifecycle, and corrected the faction hierarchy: **Hoxton,
Homerton, HollyST, Pembury, LondonFields, Amhurst, BethnalGreen,
RR, Kingsmead are the MAIN factions**; the 20 cosmic names are AI
factions alongside them. Neither set dropped.

Local commits (builder, not pushed — parent verifies/pushes/phar):
`f14ee28` lifecycle authority, `bea0407` live wiring, `ea194d1`
simulation, `c2a1b38` stage-d checks + report. Suite: **2,719 PASS
exit 0** (builder-run; parent to verify).

- `AiLifecycleService` is the single authority shared by live ticks
  and simulation: SOTW phase gates (0–1h basic/no AH, 1–3h early
  gear/limited surplus AH, 3–6h advanced ingredients, 6–12h first
  advanced pieces, 12–24h divergence, days 2–3 advantage, days 4–7
  established), equipment registry (unique piece id, slot, set,
  real blueprint enchants via `CosmicLoadoutService::blueprint`,
  provenance inputs/crafter/time, owner/status/history), strategic
  distribution, need-based AH surplus/buy decisions, task
  assignment, combat accounting (damage exchanges, kill attribution,
  assists, potions, retreat, equipment loss, holy protection).
- Main named factions are real campaign-roster AI factions (8 named
  + 20 cosmic = 28, main ring closer to spawn, save migration
  appends named factions to existing 20-faction saves). Hoxton is
  seeded as the owner's player faction on join
  (`standing-factions.owner-name` config, not hardcoded logic);
  standing diplomacy binds to real records, never lapses/betrays;
  enemy main factions hold standing grudges vs Hoxton.
- Live gear progression no longer grants free gear_xp/materials:
  member tier derives from equipped registry pieces;
  `recordProducedGear` registers a real piece and issues it
  strategically. AH production/buying phase- and need-gated.
  Honest partial: live G-Set manufacture is not yet job-driven in
  the tick (registry/distribution/phase gates are; the simulation
  drives full manufacture jobs through the same catalogue/costs).
- 7-day simulation (`tests/lifecycle-sim.php`, report
  `docs/SIM-7DAY-REPORT-2026-12-12.md`, every day every faction,
  main first): first advanced piece 12.8h, first G-Set piece 17.4h,
  first complete G-Set 23.8h (leader, planned manufacture), first
  God piece 29.2h, no complete God Set in 7 days (honest), AH 514
  listings/7d (3.1/hour average — cap is a maximum, not a target;
  was 1,963), 348 sales, first listing 18.2h genuine surplus,
  expired listings return to storage, 33 battles with attributed
  kills, 13 Hoxton raids with ally help + intel sharing, betrayals
  0 (stable run, valid), money conserved exactly, stockpiles
  reconcile with provenance ledger. Scenarios: wealthy-aggressive,
  shocked/struggling, roster-halved trajectories diverge.
- Categories kept separate: this is simulation + automated tests.
  Axolotl load not rerun this pass. LIVE-BEDROCK-VERIFIED stays
  empty — Shaakir's client test only.

## Enchant finish 2026-12-12
IMPLEMENTED + AUTOMATED-TESTED: 20 former APPROXIMATION enchants fixed
to wiki descriptions (see docs/ENCHANT-VERIFICATION-2026-12-11.md
§Enchant finish); suite 2,753 PASS exit 0. Remaining APPROXIMATION 3
(Blood Lust, Lucky, Rot and Decay — wiki undefined). AXOLOTL-LOAD not
rerun this pass. LIVE-BEDROCK-VERIFIED: empty.

## Cosmic progression rework (2026-12-12 09:58–10:03 GMT, Shaakir)

Vanilla progression retired: no iron armour manufacturing, no
wood/dirt/ingot economy or AH content. Specialty cosmic sets come
from envoys/bosses/KOTH/lootboxes/crates/AH-trade; XP from installed
spawner-room grinding; Enchanter books (published XP prices, real
redeem/apply rates) applied to cosmic pieces derive enchanted/
G-Set/God tiers. Bases built/upgraded/defended; base materials
bounded builders-only, never sold; gold/diamonds migrated out with
ledger record; legacy manufactured pieces retired in registry, not
converted to wealth. Emergent social life: mood/boredom proposals,
party acceptance, Warzone patrol/spot, ally gank/help call-ins with
travel delay/decline, multi-faction fights, retreat, loot
keep/store/AH/sell-back negotiation with provenance. SOTW pacing:
early grind/base/cautious envoys, wars scale with gear (no gank war
before 12h in sim).

- Local commits: d53d221 (progression/social authority + lifecycle),
  d4753a2 (vanilla retirement), 142e3e3 (live wiring), e717f02
  (7-day sim + report), + tests/docs commit. NOT pushed; parent
  verifies/pushes/phar+hash.
- Full suite: 2,736 PASS, exit 0 (old vanilla-production checks
  replaced with cosmic-retirement assertions).
- 7-day sim (docs/SIM-7DAY-REPORT-2026-12-12.md): first cosmic piece
  3h (envoy), first G-Set piece 39h, first emergent Warzone war 20h,
  164 AH listings / 153 sales cosmic-only, 58 battles, betrayals 0,
  money conserved exactly. Complete cosmic/G/God set not reached in
  7 days in this run — recorded honestly, not manufactured.
- Axolotl load: NOT rerun in this pass. Live Bedrock: NOT DONE
  (Shaakir's client test only).

## Critical correction + G-Set investigation (2026-12-12, local head 3ab1ee4, parent push/PHAR pending)

- Exact 168h endpoint: 672 steps of 900s, final snapshot at 604800s, missing checkpoint throws; daily snapshots immutable (tested).
- Equipment/combat/AH ledgers item-level; scheduler governs lifecycle activities; restart re-stagger/no-burst tested.
- G-Set zero investigated, defects fixed (not drop-rate forcing): incompatible revealed books were trapped (now faction-wide compatible application, stored-book reuse via canApply, excess traded), enchanting scattered (now candidate-focused), consolidation tie-break, battle sync overwrote equipment, book tier capped by piece development.
- Organic main run: 360 pieces, 4 complete Cosmic sets, 0 complete G-Sets, first G piece 18h; multi-seed coarse: complete G-Set in 3/10 scenarios; controlled A completes G-Set via real mechanics (29 applied books). Zero in main run is legitimate difficulty + candidate enchant bottleneck, evidence in docs/SIM-7DAY-REPORT-2026-12-12.md.
- Tests: tests/stage-d.php exit 0 (79 PASS); tests/run.php exit 0 (2,740 PASS lines).
- Axolotl load: not rerun this pass. Live Bedrock: NOT verified.
- PHAR/hash: parent built 4,198,480 bytes, SHA-256 f6dacdaa...64d5e, pushed 7b9dec4+b57bad6.

## Fix-all + audit-inconsistency correction (2026-12-12, Shaakir "Fix all")

Parent snapshot-pushed previous head `1a66f39` as `7b9dec4` + `b57bad6`
(phar 4,198,480 bytes, SHA-256 f6dacdaa...64d5e) — earlier "unpushed"
statements for that work are superseded. New local commits (parent
verifies/pushes/phar): `9f3e130` canonical reporting, `80e23e1` AH
registry/sell-back/Hoxton envoy/registry dressing, `0f7a501` internal
politics + book strategy, `b88b683` live social party, `ac36cb1` sim
report, `2aa12ca` scenario assertion, `2ffd5d7` Axolotl load fixes.

Audit inconsistencies fixed, no drop-rate changes, no forced G-Set:
- One canonical definition: set-progress, final state, leaderboards
  all read the immutable final snapshot + equipment ledger (root
  cause was final-state reading `$final[$fid]` instead of
  `$final["factions"][$fid]`, zeroing sets/avg tier/bottleneck).
- Avg gear tier is continuous mean TIER_VALUE over armour slots
  (0-6); Strongest Sets leaderboard non-zero (RR 1.18 top).
- Bottleneck never blank for any faction (incl. no candidate/pieces).
- Determinism: main run 900s fine steps vs multi-seed 3600s coarse
  are different labelled inputs and legitimately diverge; identical
  inputs proven deterministic by summary-hash test in stage-d.
- Regenerated exact-168h report: main fine run now organically
  1 complete Cosmic + 1 complete G-Set (RR), 124 listings/96 sales,
  61 battles, betrayals 0; coarse multi-seed complete G in 5/10
  scenarios (7 sets total), normal coarse seed 20261212 zero —
  labelled coarse, not a contradiction.

Fix-all implementations:
1. Live social party end-to-end (AiSocialPartyService + campaign):
   proposal in faction chat -> accept/decline -> travel (scout
   steered) -> Warzone patrol -> presence spotting -> ally/enemy
   call-ins -> resolveBattle multi-faction fight -> retreat ->
   loot disposition keep/store/AH/sell-back. SOTW gates preserved.
2. AH listings carry registry piece_id; faction buys transfer the
   exact piece + strategic distribution (player-listed pieces
   adopted with enchants); cancel/expiry returns piece to stored
   registry (no physical duplicate); player buys mark piece sold.
   Sell-back settles via escrow hold (victim debit -> transfer ->
   winner credit minus 2% fee, exact refund on failure; AI-to-AI
   only, player escrow immune).
3. Hoxton envoy: grant before chest clear; non-campaign player
   faction loot registers stored + gear-chest consumables; empty
   grant aborts claim with chest intact.
4. Visible agents dressed from equipped registry pieces
   (dressFromRegistry; empty slot = nothing worn; demote/promote
   snapshot carries equipment ids; skirmish/raid/captain/scout).
5. Internal politics (AiInternalPoliticsService): influence,
   rivalries/disagreement, dissatisfaction, leaving risk,
   challenge/succession from records, stability/morale effects —
   sim + live. Stable factions: no manufactured coup.
6. Book strategy: canonical fit scoring, candidate-first stored
   book management, inter-faction stored-book swap/sale, targeted
   AH book shortage from missing slots. No forced drops.
7. Axolotl 5.51.3 load rerun on new PHAR: Done (12.107s), exit 0,
   0 CRITICAL/ERROR/Fatal, 0 leaked entities, 0 cannon spam.
   Found+fixed two pre-existing load defects: missing
   AiLifecycleService import in Main (plugin failed to enable),
   VanillaBlocks::END_PORTAL() undefined in 5.51.3 (Nether portal
   fallback per docblock).
8. Tests: full suite exit 0, 2,767 PASS lines (includes stage-d
   acceptance). Builder PHAR 4,246,437 bytes, SHA-256
   28329a7d7cf3f2e2a024c870b74b7aaaaae3fb26afde122d2928398ebcfc9b6d
   (parent rebuilds for cross-check). Live Bedrock NOT verified.

## G-Set tuning pass (2026-12-12 11:30-13:40 GMT)

IMPLEMENTED + AUTOMATED-TESTED (stage-d/full suite, see
docs/GSET-TUNING-2026-12-12.md and regenerated
docs/SIM-7DAY-REPORT-2026-12-12.md): few G-Sets/member by day 5-6
(day 6 median 1, mean 1.80; day 7 median 2, mean 2.56), fully-maxed objective ladder (0 maxed
by day 7, honest), heroic-on-orange enforced + purple scarcity,
looted bundle AH/chest/leader disposition, tiered sim FULL 96 /
ghost 192 blocks, owner grant 47 maxed items one-time idempotent.
AXOLOTL-LOAD-TESTED: pending parent phar/load rerun.
LIVE-BEDROCK-VERIFIED: NOT DONE (owner grant, tiered visibility and
all tuning need Shaakir's server + client).
