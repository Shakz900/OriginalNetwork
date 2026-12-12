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
