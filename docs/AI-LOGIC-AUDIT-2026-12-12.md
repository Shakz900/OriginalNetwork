# AI logic audit — 2026-12-12 (Checkpoint 1)

Status key: CODE COMPLETE / TESTS PASSING / LIVE VERIFIED (in-server).
Live Bedrock verification NOT done for any item.

| # | Point | Before (evidence) | Now | Proof |
|---|---|---|---|---|
| 1 | Brain functions unused | Director called only chooseGoal; assessFight/shouldChase/predictPosition already live in scout hunt, focusTarget/flankOffset in derp/skirmish | focusTarget also drives teammate focus-fire; predictPosition drives teammate chase | tests/checkpoint1-ai.php |
| 2 | health_ratio=1.0 | AiFactionDirector hardcoded 1.0, recover unreachable | `agentHealthRatio()` real visible-agent average | checkpoint1-ai string+goal tests |
| 3 | KOTH-only event context | `"event"=>isKothActive?"koth":""` | `activeEvents()` koth/envoy/boss/lms/outpost, personality `eventPriority` picks | checkpoint1-ai |
| 4 | Goals are strings | goal stored, no action/progress | goal_since/progress/event, orderRecover/orderContest execute, history record | checkpoint1-ai |
| 5 | BotCombatBrain survival priority | ATTACK/COMBO/BOW hysteresis before survival | emergency override first (retreat/pearl/heal) | regression tests checkpoint1-ai |
| 6 | BotPathfinder limits | ±1 Y, no stuck helper | 3-block drops, lava-floor avoidance, stuckRecovery sidestep; teammate jump | checkpoint1-ai |
| 7 | Player-faction responders ordinary Human | spawned unequipped, stood still | equipped by tier (44 HP), focus-fire, predicted chase, heal <55%, retreat <25%, follow/regroup | live tick code + string test; in-server load |
| 8 | Independent factions | existing production/trade/war/diplomacy | unchanged, director goals now act | suite |
| 9 | Physical vs simulated honesty | LOD split exists | unchanged; simulated never claimed physical | docs |
| 10 | Integration tests | unit only for brain | checkpoint1-ai asserts live-path wiring + decisions | suite 2341 PASS |
| 11 | Scenario tests | partial | recover/contest/survival/drop scenarios in checkpoint1-ai; full A–H = Checkpoint 2 | — |
| 12 | Suite + server | — | full suite + PHPUnit + php -l + Axolotl load (see report) | report |

Checkpoint 2 (deep 35-section standard) not started: decision-engine
depth, contextual memory/rumour, budgets, marketplace intelligence,
warfare roles, engineering, diplomacy re-evaluation, espionage,
mercenary self-interest, practice adaptation, learning, persistence
hardening, scenarios A–H, exploit tests, ledger reconciliation,
10v10, AI cannons, global 44 HP completion.

## Checkpoint 2.1 — known-defect fixes (2026-12-12)

| Defect | Fix | Proof |
|---|---|---|
| Phoenix death-save unreachable (registry heal_self swallowed it) | PhoenixRules, deterministic lethal save before registry branch, cooldown-bounded | tests/checkpoint2.php |
| Production re-sync duplication (director stockpile re-minted via AH, ore x4/x2 + double-count, never debited) | Director stockpile debited per recipe (directorCosts 1:1), refund on failure, ore recipes have no sync path | exploit test: same stock cannot forge twice |
| expectedValue / willTradeWith dead | Live AH-buy gates in minute tick with personality marketDecision | checkpoint2 wiring tests |
| Mercenaries paid, never fight | MercenaryLiveService real entity beside employer, class gear, focus/chase/hit, kills recorded; self-interest evaluateOffer (counter/refuse) + combatDecision (retreat/abandon) | checkpoint2 |
| Personalities zero economic effect | 20-trait vector + economicProfile (reserve/markup/buy threshold/jackpot share/recipe order/budget split) wired into production, AH sell/buy, jackpot | same-situation-different-decisions test |
| Physical-gather credit fictional | Physical requires real spawned responder entity; else honest simulated | checkpoint2 |
| Pet Exp / mask-proc / +150% chat send sites missing | Sent at real proc points (pet use, dmg_boost >=2.5x, mask-boosted hit throttled) | checkpoint2 |
| Gear name symbols/[count] renaming | gearName(): gold + aqua [count], -==>> <<==- wrap at 15+, no stacking; all enchanted gear renamed | checkpoint2 |
| Divine Enlighted spelling | Wiki spelling is "Enlighted" (EnchantmentKnowledge) — not a bug, no change | docs |

Suite 2,379 PASS, PHPUnit 31/128 OK, php -l clean (354 src files),
Axolotl 5.51.3 load: Done (9.801s), 0 CRITICAL/ERROR, clean stop.
Live Bedrock verification NOT done.

Still open for 2.2+: decision-engine depth, contextual memory/rumour
spread, warfare roles/prep, engineering, diplomacy re-evaluation,
espionage/counterintel, practice adaptation, learning, persistence
hardening, scenarios A-H, exploit suite (simultaneous tx/disconnect
dupe, AH distortion, leader death/defection, TPS 20 factions+events),
ledger reconciliation, 10v10, AI cannons, global 44 HP, practice->
Factions progression.

## Checkpoint 2.2 — memory, decisions, diplomacy, learning (2026-12-12)

| Item | Implementation | Proof |
|---|---|---|
| Contextual memory | SocialGraphService contextual records: holder->subject, kind weights, source confidence (witnessed/verified/trusted_report/rumour/unverified), importance, age decay (serious half-life 60d), opinion -100..100, persists | tests/checkpoint22.php scenario A/E |
| No universal memory | warnAllies only to allies, source weighed by ally's trust in teller; C knows nothing; rumour < trusted report | scenario A |
| Memory consequences | tradeTerms refuse_direct/escrow_only/upfront/trusted pricing, honoured live in AiChatService::answerMoneyOffer; retaliationDrive trait-scaled; war help softens, never erases | scenario A/E + wiring test |
| Decision engine | AiDecisionEngine utility scoring all 6 goals (benefit/risk/personality/commitment), hysteresis, emergency override, explanations from actual factors, operational tasks per goal; director live path uses it, stores goal_explanation/goal_tasks | same-situation-different-personality tests |
| Diplomacy re-evaluation | AiDiplomacyEngine allianceValue/abandonDecision/peaceTerms; director re-weighs allies every diplomacy cycle, lapses collapsed alliances, betrayal only when temptation >> loyalty + value<0, with contextual memory + grudge + history consequences | diplomacy tests + wiring |
| Outcome learning | strategyAdjustment from fight memory (seek_ally/stop_attacking/recruit/scout_first/press), stored per opponent in director; merchantReliability; route trap avoidance; mercenary budget ROI | learning tests |
| Scenarios | A (scammed), D (pressure), E (valuable ally), H (resource crisis) integration-tested | checkpoint22.php |

Suite 2,413 PASS exit 0, PHPUnit 31/128 OK, php -l clean (356 src
files), phar 3,865,444 bytes, Axolotl 5.51.3 load Done (8.655s),
0 CRITICAL/ERROR, clean stop. Live Bedrock NOT done.
Honest gaps: bounty/mercenary retaliation from memory not yet wired
(retaliationDrive exists, director raid staging not yet driven by it);
goal_tasks assigned but member-level outcome reporting partial;
peaceTerms not yet applied in resolveWar. Next: 2.3 warfare/
engineering/espionage/practice/events, then 2.4 hardening/ledger.

## Checkpoint 2.3 — warfare/engineering/espionage/practice/events (2026-12-12)

| Item | Implementation | Proof |
|---|---|---|
| War roles/prep | AiWarfareEngine assignWarRoles (commander/frontline/archer/defender/scout/support/supplier/engineer, personality quotas) + warPrepPlan readiness/bar/actions; director assigns on war start | tests/checkpoint23.php scenario B |
| Failed raid / losing war | failedRaidAnalysis causes+adjustments stored on loser; losingWarDecision peace/territory/mercs/assistance/desperate/withdraw | checkpoint23 |
| Retaliation live | retaliationDrive -> bounty (vault-funded) / mercenary hire (vault debited) / raid staging, throttled | checkpoint23 wiring |
| Peace terms applied | resolveWar reparations loser vault -> winner vault, capped at holdings | checkpoint23 wiring |
| Task outcome reporting | named member task_reports in director state | checkpoint23 |
| AI cannons | CannoningService::fireAiCannon build/load/fire real TNT, 500 cap, Raid Status AI attacker; director war tick debits stockpile, wall damage | checkpoint23 + Axolotl-verified blocks |
| Engineering | AiEngineeringEngine inspectBase vulnerabilities + nextProject (repair/reverse/sand/choke/escape/sentry/workshop), personality/wealth, defer unaffordable; director executes via upgrades/repair | checkpoint23 |
| Espionage | spy reliability from verified reports, noisy intel, planted false intel, shouldActOnIntel; director hires spies, consumes weakness, counterintel sweep+plant | checkpoint23 |
| Practice | style classification + counterPlan, brain adapts bow/rusher/retreater (scenario G); 10v10 shipped (compressed spawn, full rosters); practice->faction XP | checkpoint23 |
| Global 44 HP | combat floor 44 in factions world + combat-tagged + practice; Godly III stays 44 | checkpoint23 |
| Events | AiEventEngine SOTW/Envoy/KOTH/Outpost/boss/LMS/EOTW reward/risk/competition/timing/gear, skip/scout/strongest; director live | checkpoint23 |
| Scenarios | B war prep, C market opportunity (G-Set, not diamonds), F 20-faction competition, G bow-retreater | checkpoint23 |

Suite 2,462 PASS exit 0, PHPUnit 31/128 OK, php -l clean (359 src
files), phar 3,908,692 bytes, Axolotl 5.51.3 load: plugin enabled,
worlds built, AI war declared live, clean stop. Live Bedrock NOT done.
Next: 2.4 hardening + ledger.

## Checkpoint 2.4 — hardening + ledger (2026-12-12)
Exploit fixes: money-note NBT tamper (issued ledger authoritative),
jackpot crash double-pay (paid persisted before credit, at-most-once),
AH AI-supply distortion cap (40 AI listings max, no dumping below half
recorded price). Leader succession on death/defection. Persistence:
JsonFileStore::readJson .bak recovery + schema rejection + claimOnce
idempotency. Performance measured: 20 factions decision+events 0.64ms.
LLM advisory/timeout/fallback verified. Ledger reconciled:
WISHLIST-CHECKLIST.md §11 + AUDIT-CHECKLIST addendum, stale lines fixed.
Suite 2,478 PASS exit 0, PHPUnit 31/128 OK, php -l clean (359 files),
phar 3,913,315 bytes, Axolotl load Done (8.288s), 0 CRITICAL/ERROR,
clean stop. Live Bedrock NOT done.

## Realistic game timing (2026-12-12, Shaakir AH inspection)
Before: 8-listing faction cap + 40 global AI cap bounded AH holdings,
but every faction gathered/produced/bought/listed on the same minute
tick (director + chunk-2 both 1200 ticks, all 20 factions), several
throttles initialised at 0 fired together on first tick, and overdue
timers after offline time all fired at restart.
Fix, wired into real paths: new AiScheduleService (ai_schedule.json,
JsonFileStore atomic + .bak). Director and chunk-2 ticks now fire
every 5s; per-faction persistent next-due claims decide who acts
(director/gather/scout/build/produce/list/buy/jackpot/retaliation/
engineering/espionage), periods scaled by personality traits and
market heat, deterministic stagger + run-count jitter. Claim
reschedules from now — missed slots discarded, never replayed.
Restart after >15min offline re-staggers every overdue schedule over
its period (bounded: at most 1 cycle/activity, spread out); global
listing gate pushed out. AH: listForFaction claims per-faction
cooldown (~20min personality-scaled) + global rate limit (1 per
90s+jitter, max 30/hour) atomically; caps retained. Produce-for-sale
only on the faction's produce slot, only when a listing slot is
available, only from stockpile above reserveFor() (equipment/defence/
upgrades/goal), then spendResources really debits it. Housekeeping
gated 1/minute. Join handlers touch none of this; ticks run with 0
players. SOTW: zero stockpile defaults + schedules seeded in future.
Denied player-faction listings keep the item in the gear chest.
Proof: tests/ai-timing.php 36 checks — 2h simulated flood = 60
listings, max 1/minute, min gap 90s; 8h offline restart = 0 listings
and single-digit produce/buy/jackpot in first minute; login source
checks; surplus consumption exact; persistence + .bak recovery.
Suite 2,513 PASS exit 0, PHPUnit 31/128 OK, php -l clean (360 files),
phar 3,932,402 bytes, Axolotl load Done (8.475s), 0 CRITICAL/ERROR,
ai_schedule.json persisted for 20 factions with spread due times,
0 AH listings during ~45s runtime, clean stop. Live Bedrock NOT done.
Honest gap: autonomous recruitment has no tick execution path yet
(recruit activity slot exists in the schedule); player-faction grind
still runs on the 1-minute housekeeping gate per member.

## Critical audit Stage A — omniscience, event intelligence, war learning (2026-12-12)

Findings confirmed in code: `chooseScoutTarget()` read exact enemy
base coords/members/power; tick passed `rivals_contesting=0,
minutes_left=30`; `resolveWar()` analysed with fixed 0.8/0/1.5.
Also found: outpost expansion aimed at exact scout-target coords,
war declaration used exact defender strength+iron, alliance value
used exact ally strength, spy weakness was hardcoded "thin south
wall", strategic LLM snapshot dumped every faction's members/power/
stockpile.

Fixes, wired into live paths:
- `AiIntelService` (`ai_intel.json`): reports with source
  (witnessed/scout/spy/ally_report/player_tip/rumour), confidence
  ceilings per source, timestamps, age decay, bounded memory.
  Knowledge is per-holder; unknown fields stay null; estimateStrength
  returns null when unknown. Scout = noisy exterior observation,
  region-level location, no stockpile/gear/power. Spy = depth-gated,
  reliability-noised, weakness from observed wall state; planted
  false intel believed until superseded. Ally sharing trust-weighted;
  player tips credibility-weighted, never verified.
- Director reads enemy strength/location ONLY via intel: scout
  choice (exploration vs believed strength/distance/staleness), war
  declaration (no intel = no war; uncertainty inflates assumed
  defender strength by caution), war prep ratio, alliance value,
  outpost direction. LLM snapshot is public info only.
- `FactionCampaignService::eventSnapshot()`: real competitors (AI
  assignments + players near objective + KOTH progress), real
  minutes left (KOTH/envoy/SOTW), null where no timer exists
  (boss/LMS/outpost/EOTW), reward availability (KOTH progress,
  envoy count/tier, boss health), travel distance, scout supplies.
  `AiEventEngine` penalises unknowns under uncertainty, skips
  unreachable objectives (travel time vs expiry) and unavailable
  rewards. No invented 0/30 anywhere.
- War telemetry measured from actual units/siege (participants,
  roles, weapons, gear tiers, deaths/kills, damage dealt/taken,
  heals, supplies left, retreats, cannon shots/breaches, wall
  repairs, objective, duration) passed to `resolveWar()`;
  `AiWarfareEngine::analyzeBattleTelemetry()` gives contextual
  causes (cannon failure -> cannon crew, not recruits; gear gap ->
  forge; supplies exhausted -> stock potions). Lessons persist per
  opponent (`war_lessons`), telemetry stored, both sides record
  witnessed gear intel. Missing fields produce no cause.

Proof: tests/stage-a-intel.php 30 checks — no/partial/spy intel give
different war decisions on the same target; rumour caps; false intel
believed then superseded; decay; ally trust scaling; persistence;
event score changes with rivals/reward, unreachable skip, unknown
penalised, per-event choice; cannon-failure vs gear-gap adjustments
differ; source guards against fabricated values returning.
Suite 2,543 PASS exit 0, PHPUnit 31/128 OK, php -l clean.
Phar 3,961,927 bytes. Axolotl 5.51.3 load: Done (9.537s), 0
CRITICAL/ERROR, ai_intel.json persisted, AI war declared live in
~35s runtime, 0 players. Live Bedrock NOT done.

Honest gaps: scout gathering is director-tick observation, not a
physically walked scout route verified in Bedrock; allies_present in
telemetry is 0 (no allied units field in current battle staging —
recorded as measured, not assumed); damage_dealt counts landed melee
hits at unit damage value, bow damage not yet counted; Stage B-D
(scheduling gaps, resource provenance, AH %, reconciliation,
production lifecycle, performance, wishlist gaps, long simulation)
not started.

## Stage B — scheduling gaps, resource accountability, AH supply (2026-12-12)

Fixed: (4) autonomous recruitment had a reserved schedule slot but
no tick execution path — director now claims it, decides by
personality/wealth/war/role deficit, debits the real vault;
player-faction grind ran all members on the shared 1-minute
housekeeping gate — now per-member persistent slots, playstyle
scaled, checked every 5s, no login/restart burst. (5) director
gather incremented wood/stone/iron/gold/diamonds by roster x skill
with no provenance — replaced by named-worker simulated gather
plans (need/role/skill assignment, tool upkeep consumed, caps) and
AiResourceLedger recording every stockpile mutation with balance
chains; production stockpile reconciles baseline+net. (6) AH "40%"
AI supply was an absolute 40 — now a genuine configurable
percentage with bootstrap allowance + absolute safety cap, price
band 0.5x-2.5x, expired/cancelled AI items return to the gear
chest. Proof: tests/stage-b.php, suite 2,581 PASS exit 0.
Honest gaps: raid resource loss is ledger-recorded when it happens
via spend/transfer paths but AI-vs-AI wars still transfer vault
money, not stockpile materials; physical gather provenance covers
outpost nodes, visible-worker field gathering credits the
production stockpile (reconciled there); live Bedrock unverified.

## Stage C — physical/simulated reconciliation + production lifecycle (2026-12-12)

Findings confirmed: campaign reconcile spawned scout+worker+builder
Human entities for all 20 factions unconditionally (up to 60 FULL
entities, VisibleAiDirector/ClientEntityLayer never consulted on
this path), death/closure instantly respawned full-health at base
with task/inventory/health lost, expansion retarget teleported
agents, and godset/brew ingredients (netherite_ingot,
enchant_book_legendary, nether_wart) had no acquisition path at
all — those recipes could never legitimately run.

Fixes: AiAgentStateService (ai_agent_state.json) — one persistent
record per faction|role agent, single-representation invariant
(claimPhysical refuses duplication), demote saves exact
position/health/gear/task-progress/inventory/history, promote
restores the record (convenient spawn points ignored), death
records + 120s respawn gate at base with inventory lost once,
restart demotes stale physical claims keeping snapshots.
Campaign reconcile now tier-gates via VisibleAiDirector (distance
to nearest player, TPS, 32 cap; event scouts stay physical),
seeds simulated records, checkpoints physical agents, saves on
demote/death/shutdown; expansion retarget walks instead of
teleporting. Production: INGREDIENT_SOURCES for every input
(gather/process/market), recursive planProduction with role
assignment + missing/unobtainable, acquireIngredient buys market
ingredients with reserve-guarded real funds + provenance,
executeLifecycle plan->buy->process->craft->keep/sell->reassess,
gather shortages block with assignments, nothing fabricated.
Proof: tests/stage-c.php 54 checks (5 switch cycles, tiers/cap,
death/restart, source guards, empty->blocked, limited->godset
exact accounting, reserve refusal, brew chain). Suite 2,635 PASS
exit 0, PHPUnit 31/128, php -l clean, validate-source exit 0
(pre-existing EndMobSpawnerService warning), Axolotl load Done
(8.322s) 0 CRITICAL/ERROR, phar 4,009,598 bytes.
Honest gaps: client-only ghost visuals not yet shown for demoted
agents (tier recorded, packets not sent on this path); market
ingredient prices are reference prices, not live AH purchases;
member gear-tier materials/xp progression remains abstract;
live Bedrock handoff/production feel NOT verified. Stage D
(loaded performance, wishlist gaps, long simulation) pending.

## Stage D — loaded performance, wishlist gaps, long simulation (2026-12-12)

Fixes:
- Trust tiers: FactionTrustRules (pure) — tier 1 chests/barrels,
  tier 2 + trapped-chest vaults; `/f trust <player> [1|2]`; legacy
  grants keep tier-2 access; interact handler enforces with
  vault-specific message.
- Mercenary wage escrow: full contract cost held at signing,
  settleWages() pays each accrued hour exactly once (idempotent),
  terminate settles + records refund_due, expiry settles full term;
  fee + wages + refund reconciles to escrow exactly.
- Live market ingredient prices: AiProductionService::liveMarketPrices
  — cheapest genuine AH listing per ingredient, bounded 0.5x-2.5x
  reference (manipulation-proof), fallback recorded then reference.
- Client-only ghosts: demotion to client-only tier shows a capped
  (120) packet ghost at the exact saved position to viewers within
  128 blocks; promotion/simulated demotion removes it — one
  representation invariant preserved.
- Gear progression: keep/sell uses real averageGearTier() (was
  hardcoded 2.0); kept produced gear issued to weakest member as
  gear_xp/materials via recordProducedGear (was vanishing).
- Batched persistence (perf defect found by the long simulation):
  schedule/ledger/production/social saves coalesce per tick via
  beginBatch/endBatch, wired into director + chunk-2 ticks. Crash
  mid-batch loses at most that tick's claims — same bound as before,
  never duplicates.
- AI vault rescale (economy defect found by simulation): seed was
  $1,200+members*$350 (max ~$11.7k) while cheapest spy is $25k
  (gate vault >= $50k) and cheapest mercenary ~$19k — AI espionage
  and hiring were unreachable. Seed now $15,000+members*$1,500
  ($21k-$60k). Existing saves keep their balances.
- Player->AI diplomacy: `/f ally|truce|enemy <AI faction>` now
  evaluated by AiDiplomacyEngine::playerRequestDecision from real
  alliance value (traits + remembered opinion + strength); standing
  Hoxton diplomacy never overridden; war declarations always
  register and are remembered.
- Scam consequences: diplomacy-damage hook now does real relation
  damage (damageRelation, standing-safe) + witnessed scam memory +
  bounded scam gossip propagation (previously grudge-only interim).

Long simulation (tests/stage-d.php, headless service-level — NOT
director-tick or Bedrock proof): 20 factions (30..4 members),
3 simulated days at 300s steps driving real schedule/production/
ledger/intel/social/decision/diplomacy/warfare/event/mercenary
services, 8h offline restart mid-run (services rebuilt from disk,
applyOfflineBound). Results: gathered 47,712 units; 838 AH listings
(max 12/hour, cap 30); 195 sales (AI-AI + tracked player demand);
43 wars, 31 alliances, 279 recruits, 11 mercenary contracts,
6 spy contracts, 9,421 scouts, 1,612 event commitments; goals
gear_up/contest/raid/recover; restart burst 0 claims/20 factions,
balances/listings/memory identical across restart; money reconciles
exactly (vaults 381,745 + sinks 422,555 - player demand 57,300 =
initial 747,000); every stockpile reconciles with provenance ledger.
Honest observations: economy is deflationary without player demand
(vaults 747k -> 382k in 3 days; spy/merc/recruit sinks exceed AH
income at current prices); betrayals 0 in this run; gear_up still
dominates goal time.

Loaded performance (headless benchmarks, this VM: 4 vCPU visible /
1.5 shared, ~8GB RAM mostly used — NOT a production host):
40 AI x 200 combat-brain ticks 16ms (0.08ms/tick); 40 pathfinding
routes around walls 463ms (~11.6ms/route — pathfinding is the hot
spot, budget-gated live); 60 strategic cycles x 20 factions 24ms.
In-server Axolotl 5.51.3, 0 players, AI war + siege live:
NebulaKings declared war on Eclipse unprompted, siege mobilised
20 units, cannon fired at gate; warzone 88-153 entities, world tick
1.65-5.95ms, current TPS 20, average TPS 19.0-19.2, main-thread
memory ~195MB, 0 ERROR/Exception/Fatal across two boots. Restart
boot resumed the same war/siege (state persisted), one current-TPS
dip to 2.15 during mobilisation chunk load. GC pauses 200ms+
observed during initial world generation under VM memory pressure.
Honest gaps: no Bedrock client/player load tested (1 player vs
20 AI, PvP, simultaneous interactions remain Shaakir's live test);
cannon construction-abort retry spam (44 log lines, footprint
occupied — retries ~1s, should back off); leaked-entity warnings
for agents in ungenerated chunks on unload (not saved);
pathfinding cost per route is the main loaded-risk.

Wishlist-gap statuses: player diplomacy CODE COMPLETE/TESTS
PASSING (above); trust tiers CODE COMPLETE/TESTS PASSING; earning
progression PARTIAL (vault rescale + AH income real, deflation
noted); enchants — "2 unimplemented + 1 unverifiable" is stale:
230 verified, NOT IMPLEMENTED 0, CANNOT VERIFY 0, APPROX 23 remain
(never claim CosmicPE fidelity); vote BLOCKED BY EXTERNAL
REQUIREMENT (no verification API, needs Shaakir's vote site);
AI equipment-tier progression CODE COMPLETE/TESTS PASSING (real
roster tier + weakest-member issue); AI in events PARTIAL (engine
commits across SOTW-EOTW, live participation per-event not all
Bedrock-verified); practice coordination CODE COMPLETE (roles,
focus callout, retreat calls in BotTeamMatchService; live feel
unverified); mercenary payment enforcement CODE COMPLETE/TESTS
PASSING (escrow); scam propagation CODE COMPLETE/TESTS PASSING
(relation damage + gossip).

Suite 2,665 PASS exit 0 (tests/stage-d.php wired into tests/run.php).
Static analysis: PHPStan level 5 against extracted Axolotl 5.51.3
phar reports 446 findings repo-wide (exit 1) — overwhelmingly
pre-existing always-true/false, method_exists and unused-property
notices; no new Stage D code introduced findings in its files.
Recorded as baseline, not claimed clean. php -l clean on all 364
src files; validate-source exit 0 (pre-existing EndMobSpawnerService
unregistered warning); PHPUnit 31 tests / 128 assertions OK.
