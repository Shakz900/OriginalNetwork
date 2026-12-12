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
