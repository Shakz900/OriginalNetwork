# Muse live progress — OriginalNetwork

Honest status ledger. Automated tests, in-server Axolotl load tests and
live Bedrock gameplay are three different things and are never merged.
**Live Bedrock verification has NOT been done for anything below** —
it needs Shaakir's Windows server + Bedrock client.

## 2026-12-12 ~09:00-09:30 GMT — Outstanding-issues pass (Shaakir 08:55/08:57)

- Commits local, NOT pushed: 9fa7651 economy/betrayal, 55f92a1
  pathfinding budget+packed A*/practice leaderboard/trust tiers,
  581877b sim daily snapshots, 688f734+3673324 PHPStan fixes.
  Parent verifies/pushes/phar+hash (placeholder in
  FINAL-VERIFICATION.md).
- Economy deflation root-caused + fixed without fictional money;
  7-day sim vaults 294,154 -> 513,216, exact reconciliation,
  simulated player demand separated (8 sales, $15,122).
  docs/SIM-7DAY-REPORT-2026-12-12.md daily per-faction snapshots.
- Betrayals 0 in stable 7-day run = valid, not forced; mechanic
  proven under genuine deteriorated conditions in tests.
- PHPStan 446 -> ~212 genuine (ENGINEER match crash, Phoenix
  proc-gate bug, dead guards incl. nonexistent OBSIDIAN_SLAB).
- /network perf + docs/LOAD-TEST-2026-12-12.md runbook for Shaakir.
- Suite exit 0. Live Bedrock still NOT done.

## 2026-12-12 ~08:40-08:52 GMT — Reconciliation pass (Shaakir review)

- Git: Stage A-D local head 0613519 was parent snapshot-pushed
  6027eb1+db27825 (464 eligible files, verified vs 27-entry sync
  record; 12 reference JPGs excluded binary, local only). Builders
  never pushed by protocol. This pass: 11e5f9e, fda9e3c, 5585972
  local, NOT pushed — parent verifies/pushes/phar.
- Fixes: cannon abort exponential backoff + abandon after 8 +
  no shells from unbuilt cannon (was 44-line spam, fired anyway);
  war vault transfer conservation (winner gained 100 even when
  loser had <100 — fictional money); BotHuman setCanSaveWithChunk
  (false) everywhere (no raw Human spawns) + onDisable despawnAll
  for derp/merc/player-faction/LMS/End/heroes + final non-player
  sweep; Raid Status teleport-in block + logout-in-enemy-raid
  spawn-on-join wired (was pure methods only); RIGHT_CLICK_AIR
  fatal fixed in money-note/lootbox/soul-mode (constant does not
  exist in Axolotl 5.51.3; air clicks now PlayerItemUseEvent).
- Checklist: 20 stale §1-8 rows reconciled against source/tests
  (AI trading/spies/mercs/parties/raid status/betrayal no longer
  MISSING/PARTIAL-by-staleness; PARTIAL kept where honest).
- Proof at 5585972: suite 2,691 PASS exit 0; php -l 365 clean;
  PHPUnit 31/128; validate-source exit 0; PHPStan L5 446 = baseline
  (3 real RIGHT_CLICK_AIR now fixed); Axolotl load Done (9.195s),
  0 CRITICAL/ERROR, 0 leaked entities, phar 4,038,716 bytes;
  SIM_DAYS=7 sim exit 0, money/ledgers reconcile exactly.
- Authoritative separation: FINAL-VERIFICATION.md.
  Live Bedrock NOT done. Blockers unchanged: vote site, Hardpoint
  coords, jackpot defaults unconfirmed.

## 2026-12-12 — Critical audit Stage C (reconciliation, production lifecycle)

- **Agents are records first, entities second**: new
  `AiAgentStateService` (`ai_agent_state.json`), one persistent
  record per faction|role agent with a single-representation
  invariant — promotion cannot duplicate an agent. Campaign
  reconcile now gates spawning on `VisibleAiDirector` tier
  (nearest-player distance, TPS, 32 FULL cap; event scouts stay
  physical) instead of spawning up to 60 entities for all 20
  factions unconditionally. Demotion saves exact
  position/health/gear/task/inventory; promotion restores the
  record, never a convenient full-health spawn. Death is recorded
  with a 120s respawn gate at base, inventory lost once; restart
  demotes stale physical claims keeping snapshots; expansion
  retarget walks instead of teleporting.
- **Production lifecycle complete on paper and in execution**:
  every recipe ingredient has a legitimate source
  (gather/process/market); recursive planner assigns roles and
  reports missing/unobtainable; market ingredients
  (netherite, legendary book, nether wart — previously
  unobtainable, recipes could never run) are bought with
  reserve-guarded real funds; `executeLifecycle` runs
  plan -> buy -> process -> craft -> keep/sell -> reassess.
  Empty stockpile blocks on gathering with assignments, creates
  nothing; limited stockpile + funds finishes a godset piece
  with exact accounting and provenance reconciliation.
- Proof: tests/stage-c.php (54 checks). Full suite 2,635 PASS
  exit 0, PHPUnit 31/128 OK, php -l clean, Axolotl load Done
  (8.322s), 0 CRITICAL/ERROR, phar 4,009,598 bytes.
  Live Bedrock NOT done. Honest gaps: client-only ghosts not
  yet shown for demoted agents; market prices are reference
  prices, not live AH ingredient purchases; Stage D (loaded
  performance, wishlist gaps, long 20-faction simulation)
  pending parent verification of Stage C.

## 2026-12-12 — Critical audit Stage B (scheduling, resources, AH supply)

- **Autonomous recruitment now executes**: director tick claims each
  faction's staggered `recruit` slot; `autonomousRecruitDecision`
  (ambition/aggression/war target roster, caution reserve, role by
  largest quota deficit, cap) gates a real vault debit of RECRUIT_FEE
  into `AiPhysicalService::recruit()`, refunded on failure.
- **Player-faction grind decoupled from housekeeping**: each member
  claims their own persistent `member_grind` slot (playstyle-scaled,
  grinder fastest / saver slowest), checked every 5s tick; gear jobs
  and chat errands behind a persisted ~60s gate. No login/restart
  burst (seeded future, offline bound discards missed slots).
- **Resource provenance ledger** (`AiResourceLedger`,
  `ai_resource_ledger.json`): every director stockpile mutation —
  simulated gather (named workers assigned by need/role/skill, tool
  upkeep consumed from stock, worn-tool yield halving, same caps as
  physical), physical node mining, construction, wall repair,
  cannon shots/refunds, engineering, production debits/refunds,
  gear investment — records faction/actor/resource/delta/balance
  chain/kind/location/reason/consumed/deposited. Opening + net
  reconciles to stockpile; unexplained increments break it visibly.
  Production stockpile gained baseline+net reconciliation and
  gather logs record actual credited amounts with consumed/deposited.
- **AH AI supply is genuinely percentage-based**: 40% of live
  listings (config `auction-house.ai-supply-percent`), bootstrap
  allowance 4 for an empty market, absolute safety cap 40
  (configurable); price band 0.5x-2.5x recorded price (no dumping,
  no artificial inflation); expired/cancelled AI listings return
  items to the faction gear chest instead of a stranded player
  returns box; `cancelForFaction` added. Pacing/cooldowns unchanged.
- Proof: tests/stage-b.php (38 checks) — recruitment decisions,
  per-member stagger/no-burst/restart, ledger reconciliation across
  gather/spend/refund/raid/restart + tamper detection, gather-plan
  constraints, production reconciliation, AH percentage/band/returns
  wiring. Full suite 2,581 PASS exit 0. Live Bedrock NOT done.
  Stage C (physical/simulated reconciliation, production lifecycle)
  and D (loaded performance, wishlist gaps, long simulation) pending
  parent verification of Stage B.

## 2026-12-12 — Realistic game timing (AH pacing / schedules / offline)

Shaakir inspected AuctionHouseService: the 8-listing faction cap and
40-listing global AI cap bound holdings but not timing. Implemented
and wired into the real execution paths:

- **Persistent staggered schedules** (`AiScheduleService`,
  `ai_schedule.json`): every faction has its own next-due per activity
  (director, gather, scout, build, produce, list, buy, jackpot,
  retaliation, engineering, espionage). Director + chunk-2 ticks fire
  every 5s; claims decide who acts. Periods scale with personality
  (patience/caution/greed/aggression) and market heat.
- **AH pacing**: per-faction listing cooldown (~20 min, personality
  scaled) + global AI rate limit (1 listing / 90s + jitter, max
  30/hour), claimed atomically inside `listForFaction` — the single
  gate for all AI listings. 8/40 caps retained.
- **Surplus only**: produce-for-sale only from stockpile above the
  reserve for equipment, defence, upgrades and current goal; the
  stockpile is really debited when listing.
- **Bounded offline progress**: restart after >15 min re-staggers all
  overdue schedules over their periods; missed slots are discarded,
  never replayed. 8 hours away ≠ 8 hours of catch-up in one second.
- **No login-triggered activity**: join handlers touch no AI economy;
  simulation ticks run with zero players online.
- **SOTW**: zero starting stockpile, schedules seeded in the future —
  no instant bases, fabricated stockpiles or opening AH dump.
- **Persistence**: atomic JsonFileStore writes + .bak recovery;
  claim persisted before action, so a crash loses at most one cycle
  and can never duplicate items/money.

Proof (`tests/ai-timing.php`, 36 checks): 20 factions listing as fast
as allowed for 2 simulated hours = 60 listings, max 1 in any minute,
min gap 90s; 8h-offline restart = 0 listings and single-digit
produce/buy/jackpot in the first minute; login paths clean; surplus
consumption exact, reserve intact, same stock cannot sell twice;
cooldowns survive restart and corrupt-file recovery.
Suite **2,513 PASS exit 0**, PHPUnit 31/128 OK, php -l clean
(360 src files). Axolotl 5.51.3 load: Done (8.475s), 0
CRITICAL/ERROR, schedule persisted for 20 factions with spread due
times, 0 AH listings during ~45s runtime, clean stop.
Phar 3,932,402 bytes. Commits: 52ed772, 4eb15c8 + tests/docs.
Not pushed by the builder — parent verifies and pushes.

Honest gaps: autonomous recruitment has no tick path yet (schedule
slot reserved); player-faction grind runs on the 1-minute
housekeeping gate per member; live pacing feel unverified in Bedrock.

## Critical audit Stage A (2026-12-12, latest)

Omniscience removed: AiIntelService — factions know only scout/spy/
ally/witness/player-tip/rumour reports with confidence + decay;
war/scout/prep/alliance/outpost decisions read believed intel only;
no intel = no war declaration. Event intelligence real: actual
competitors/time/reward/distance/supplies, unknowns stay null and
are penalised, unreachable events skipped. War learning from measured
battle telemetry with contextual causes (cannon failure != recruit
more), lessons persisted per opponent.
Suite **2,543 PASS exit 0**, PHPUnit 31/128 OK, php -l clean.
Phar 3,961,927 bytes. Axolotl load Done (9.537s), 0 CRITICAL/ERROR,
ai_intel.json persisted, AI war declared live, 0 players.
Commits: 60eb423, a0d371b, 9b39ae5 + tests/docs.
Not pushed by builder — parent verifies/pushes/phar.
Live Bedrock NOT done. Stage B-D not started (scheduling gaps,
resource provenance, AH supply %, physical/simulated reconciliation,
production lifecycle, loaded performance, wishlist gaps, long
20-faction simulation).

## Critical audit Stage D (2026-12-12, latest)

Trust tiers (1 chest / 2 vault, `/f trust <player> [1|2]`), mercenary
wage escrow (idempotent settle, exact reconciliation), live AH
ingredient prices bounded 0.5x-2.5x, client-only packet ghosts on
demotion (cap 120), real roster gear-tier keep/sell + weakest-member
gear issue, batched per-tick persistence (perf defect found by sim),
AI vault rescale $15k+members*$1.5k (spy/merc prices were unreachable
at old seed), player->AI diplomacy evaluated from alliance value,
scam relation damage + gossip propagation.
Long sim (headless services, not Bedrock): 20 factions, 3 simulated
days + 8h offline restart — 47,712 gathered, 838 listings (max
12/hour), 195 sales, 43 wars, 31 alliances, 279 recruits, 11 mercs,
6 spies; restart burst 0, money + ledgers reconcile exactly.
Economy deflationary without player demand (honest).
In-server loaded (0 players): AI war + 20-unit siege + cannon live,
88-153 warzone entities, TPS 20 current / ~19.1 average, ~195MB main
thread, 0 errors, restart resumed same war. Cannon abort-retry spam
+ leaked-entity unload warnings recorded. No player/Bedrock load
tested — that remains Shaakir's live test.
Suite 2,665 PASS exit 0, PHPUnit 31/128, php -l 364 files clean,
PHPStan L5 baseline 446 pre-existing findings (none new in Stage D files).
Details: docs/AI-LOGIC-AUDIT-2026-12-12.md Stage D section.
Not pushed by builder — parent verifies/pushes/phar.

## Earlier 2026-12-12 checkpoints (summary)

- Checkpoint 1 (playable fun): screenshot look, teammates fight,
  director real health/events, survival override. 2,341 PASS.
- 2.1: Phoenix save, production duplication killed, mercenaries fight
  with self-interest, personality economics + AH buying. 2,379 PASS.
- 2.2: contextual memory/rumour spread, decision engine, diplomacy
  re-evaluation, outcome learning, scenarios A/D/E/H. 2,413 PASS.
- 2.3: warfare roles/prep, AI cannons, engineering, espionage,
  practice adaptation, 10v10, global 44 HP, events, scenarios B/C/F/G.
- 2.4: exploit fixes (money-note tamper, jackpot double-pay, AH cap),
  leader succession, persistence hardening, ledger. 2,478 PASS.
- Details: `docs/AI-LOGIC-AUDIT-2026-12-12.md`, `WISHLIST-CHECKLIST.md` §11.
- Blocked on Shaakir: /vote site, Hardpoint coordinates, jackpot
  defaults ($500/24h/100% unconfirmed), live Bedrock play feedback.

## 2026-12-12 lifecycle pass (09:27–09:30 GMT brief)

Main named factions (Hoxton player faction seeded for owner;
Homerton/HollyST/Pembury allies; LondonFields/Amhurst/
BethnalGreen/RR/Kingsmead enemies) are real roster factions
alongside the exact cosmic 20. AiLifecycleService: phase gates,
equipment registry/provenance, strategic distribution, need-based
AH, attributed combat. No free gear_xp progression. 7-day sim:
first advanced 12.8h, G-Set piece 17.4h, complete G-Set 23.8h,
514 AH listings (was 1,963), 348 sales, money exact, report
docs/SIM-7DAY-REPORT-2026-12-12.md. Suite 2,719 PASS exit 0
(builder). Not pushed — parent verifies/pushes/phar. Bedrock
verification still Shaakir's; live G-Set manufacture jobs partial
(registry/distribution/gates live, job tick is simulation-driven).

## 2026-12-12 ~09:53 GMT — Enchant finish (Shaakir: all enchants to wiki descriptions)
- APPROXIMATION 23 -> 3 (Blood Lust/Lucky/Rot and Decay: wiki publishes
  no mechanic/numbers; defined working mechanics, not claimed fidelity).
- Fixed: assassin/shadow continuous, ghost/ghostly /near gating (no
  blanket invisibility), opening combo entering-combat, per-attacker
  aegis/holy, exact set negation + infinite luck tiers, skill swipe XP
  steal, target tracking visual, detonate block destruction + fuse
  smelt, obsidian instant break, nature wrath snare + poltergeist,
  death pact anti-mkit, skill XP ledger for nimble/skilling/training.
- Suite 2,753 PASS exit 0. Axolotl load not rerun this pass; Bedrock
  NOT verified (Shaakir).

## 2026-12-12 09:58–10:03 GMT — Cosmic progression rework (Shaakir)

- Iron-armour/wood-dirt model killed. Cosmic sets from envoys/
  bosses/KOTH/lootboxes/crates/AH; spawner XP -> Enchanter books ->
  applied enchants derive G/God; cosmic-only AH; bases core loop;
  emergent patrol/ally-call wars with loot disposition; SOTW arc.
- Commits d53d221, d4753a2, 142e3e3, e717f02 + tests/docs. Suite
  2,736 PASS exit 0. Sim report replaced (rich leaderboards/fights/
  AH/episodes, no vanilla items). Axolotl load not rerun; Bedrock
  NOT done.

## 2026-12-12 critical correction (parent pushed 7b9dec4+b57bad6, phar f6dacdaa...64d5e)
Commits a7f4826, ec5c96f, 3ab1ee4. Exact 604800s endpoint, immutable daily snapshots, ledgers, scheduler-gated activities, set-completion intelligence, G-Set defect fixes. Stage-d exit 0/79 PASS; full suite exit 0/2,740 PASS. Report regenerated docs/SIM-7DAY-REPORT-2026-12-12.md (360 pieces, 4 complete Cosmic, 0 complete G main run, 3/10 multi-seed complete G). Parent: verify, snapshot-push, PHAR+hash. Axolotl not rerun; Bedrock not verified.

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

## 2026-12-12 ~11:30-13:40 GMT — G-Set tuning / max spec / loot / owner grant

- Shaakir: few G-Sets per member by day 5-6, strive fully maxed,
  looted sets/weapons AH premium / faction chest / leader offer
  (choice, not automatic), heroic purple only atop orange with few
  purples in SOTW, max spec 14-16 slots from screenshots, widen
  tiered sim, Void2Steps every cosmic set maxed on next join.
- Implemented: TUNING cadence sim=live (envoy 1800s/24 chests, boss
  + KOTH hourly), multi-piece enchanted loot (phase-capped, heroic
  drops day 2+ minority), spawner throughput, elite/ultimate book
  preference, roster-wide enchanting 3/member/visit + spares,
  spare-set assembly, objective ladder to fully maxed, group loot
  disposition + AH bundles, MAX_SPEC/finalEnchants, VisibleAiDirector
  FULL 96 / ghost 192 blocks caps 40/160, OwnerGrantService 47 items
  idempotent PV-first. Detail: docs/GSET-TUNING-2026-12-12.md.
- Sim (main seed): day 5 G/member median 1 mean 1.15, day 6 median 1
  mean 1.80, day 7 median 2 mean 2.56; fully maxed 0 by day 7
  (continuing grind); money conserved, betrayals 0 genuine.
  Live Bedrock NOT done.
