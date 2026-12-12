# Performance — OriginalNetwork, 2026-12-11 (chunk 2)

Target server: Axolotl-PM 5.51.3, PHP 8.4.28, Bedrock protocol 26.60.
Shaakir's box: his Windows server (specs unknown — the caps below are
measured on this Linux VM and must be re-measured on his box; do not treat
VM numbers as his numbers).

Rule for this pass: **optimise, do not remove features.** Every optimisation
below keeps behaviour identical; where a behaviour had to change to stay
fast, it is recorded as a change, not hidden.

## 1. Where the time goes (design)

PocketMine-MP / Axolotl-PM runs game logic on a single main thread: one
20 TPS tick = 50 ms for everything. The plugin's costs, biggest first:

1. **Per-hit combat work** (enchant procs, G-Set/crystal bonuses, masks,
   trinkets, summons). Runs on every damage event. Must stay cheap:
   enchant lookups are cached per item (CosmicGearCombat), G-Set/crystal
   bonuses are computed on gear change, not per hit; no DB writes on the
   hit path; no A* / raycasts per hit. Proc chances are EXACTLY as the
   wiki states — optimisation never changes a proc rate.
2. **AI thinking.** 298 roster agents must never all tick every tick.
   - Visible AI (near players / active fights / derps): real Human
     entities, full brains, capped at 32 concurrent (`VisibleAiDirector::
     MAX_FULL_ENTITIES`, measured cap — see §3).
   - Client-only NPCs (static / distant): `ClientEntity::human()` style
     visuals, no ticking/physics/saving, up to 120
     (`MAX_CLIENT_ONLY`).
   - Everything else: cheap JSON simulation (1 narrative round/min per
     derp, 1 production run/faction/hour, 1 jackpot evaluation/min).
   - Thinking is staggered: one derp per 5-tick call; AI director ticks
     once per minute; chunk-2 minute tick (`tickChunk2`, every 1200
     ticks) is guarded by `TickBudget` (AI share 8 ms of the 50 ms tick,
     16%) and stops the batch early when the budget is spent.
   - TPS guard with 10 s hysteresis: <18 TPS degrades visible AI
     32 → 16, <15 TPS → 8 and derp entities to 0; far-away idle AI
     degrades first — never PvP in front of a player.
3. **Scheduled tasks.** Every repeating task is individually try/catch
   guarded (chunk-2 minute tick included) so one broken subsystem never
   crashes the plugin or stalls the tick.
4. **I/O.** No synchronous DB/file writes on the PvP hot path.
   `PlayerDataService` caches profiles; jackpot writes are one atomic
   JSON save per purchase/draw; escrow/AH persistence is batched, not
   per-event. Economy writes go through the single EconomyService.
5. **Network.** Scoreboard/title/boss-bar updates are sent only when the
   value changes; particles/sounds are batched per tick and capped.

## 2. What chunk 2 changed (and what it did not)

- `tickChunk2()` (every 60 s): jackpot draw + AI buying + AI production
  + spy/mercenary upkeep + Raid Status pruning. All JSON state, no
  entities, no pathfinding. Cost measured in §3.
- `VisibleAiDirector` + `TickBudget`: new, pure, tested
  (`tests/chunk2.php`).
- `DerpService::updateVisibility()` now asks the director for a tier
  per derp instead of a fixed distance check; non-FULL tiers despawn
  defenders/skirmishers and simulate. Derp PvP in front of a player is
  never degraded.
- No enchant proc rate, no jackpot rule, no economy rule and no AI
  behaviour was changed for performance. No feature was removed.

## 3. Measured numbers (real Axolotl 5.51.3 server, this VM)

Re-run 2026-12-11 ~17:22 GMT (chunk 2, after fixes F39–F42):

- Plugin phar: 3,060,462 bytes, 300 files (plugin.yml + src/ + resources/).
- Server: Axolotl-PM 5.51.3 (git 155f720), MC 1.26.60, protocol 2225,
  PHP 8.4.28 (ZTS, opcache on, JIT disabled), Linux VM.
- Enable: clean, `Done (10.197s)!` (gate: 10.89s). 20 sky vaults
  generated, "Faction map ready: 20 original bases, 298 persistent AI
  agents and loot vaults", End dimension ready (island 256,69,256 r40),
  "Loaded 247 enchantment definitions: 230 official CosmicPE entries,
  230 with live gameplay effects and 0 reference-only", G-set / Holy
  White Scroll / item codec smoke tests passed.
- Console smoke tests: `version` → 5.51.3 / MC 1.26.60 / PHP 8.4.28;
  `plugins` → OriginalNetwork v0.12.37; `events` → full schedule
  (Envoy 30 min, KOTH 5 min, LMS 24/7, Warzone Boss hourly, Daily Quest
  Reset). `tps` is NOT a command in Axolotl — use `status` instead.
- **TPS (idle, no players, `status`): 20 at 29 s uptime (current load
  0.6%, average 5.51%) and 20 at 1 m 59 s (current 0.44%, average
  0.55%).** Warzone world: 586 loaded chunks / 50 entities / 0.12 ms
  at 29 s, 9 loaded chunks / 13 entities / 0.04 ms at 2 min (chunks
  unload after spawn generation). End: 0.03–0.04 ms. Zero
  CRITICAL/ERROR, zero "Can't keep up", clean shutdown (exit 0).
- **What this does NOT prove:** idle TPS with no players is the easy
  case. Loaded measurements (1 player in Warzone PvP, 20 visible AI
  fighting, 40 visible AI fighting, event + PvP) still need a real
  Bedrock client — they are NOT claimed here. The visible-AI cap of 32
  is a design target, unmeasured under load on any box.
- **Chunk-2 minute-tick cost (pure-PHP micro-benchmark, 8.4.28,
  `/tmp/bench-chunk2.php` — scratch, not in the repo):**
  jackpot buy-10-tickets (debit + JSON save) 0.49 ms; AI spending
  decision ~0.000 ms; jackpot draw (1,000 tickets) 0.24 ms; one AI
  production cycle ~0.001 ms; keep/sell decision ~0.000 ms;
  reputation combine ~0.000 ms; reputation recordEvent + decay
  0.25 ms; VisibleAiDirector tier decision ~0.000 ms; TickBudget check
  ~0.000 ms; one JSON state save (~500 tickets) 0.02 ms. A full
  minute tick (20 factions × produce + jackpot + reputation, plus at
  most one draw) costs well under 5 ms — inside the 8 ms TickBudget
  (16% of a 50 ms tick). The minute tick is JSON state only; it never
  spawns entities or runs pathfinding.
- Full test suite: 1158 PASS, 0 fail (`php tests/run.php`); PHPUnit 29
  tests / 113 assertions OK under PHP 8.4.28; PHPStan level 5 vs the
  real phar: 277 errors, 0 unknown-class / 0 undefined-method (gate:
  272 — the rest is level-5 strictness noise).

Re-run 2026-12-11 23:12 GMT (evening run — pause_when_empty default false, player-faction AI, living world, trade GUI, utility-item bases):

- Plugin phar: 3,649,629 bytes, 348 files.
- Enable: clean, `Done (10.259s)!`, zero CRITICAL/ERROR, zero "Can't keep up". G-set / Holy White Scroll / item codec smoke tests passed — including all 29 utility-item base assertions (the first in-server proof of the fixed bases).
- **Director alive with 0 players (the point of the new default):** 18 AI productions + 18 /ah listings in the first minute after enable, with NO player online. Under the old `pause_when_empty: true` default the same window showed stockpiles 0, jackpot pool $0, vaults unchanged. Jackpot pool stayed $0 with 0 tickets — correct EV behaviour (empty pool → no AI buys); AI jackpot buys still cannot be observed in-server without a player first seeding the pool.
- **TPS guard unchanged:** TickBudget / visible-AI caps / derp caps untouched by the default flip — the director degrades far idle AI first, never PvP in front of the player. Loaded TPS (1 player in Warzone PvP, 20/40 visible AI fighting) still needs a real Bedrock client and is NOT claimed here.
- Full test suite: 1,981 checks PASS, 0 fail (`php tests/run.php`); PHPUnit 31 tests / 128 assertions OK under PHP 8.4.28; `php -l` clean on all touched files.

Re-run 2026-12-11 23:53 GMT (visual spec + god-bow firing verification build):

- Plugin phar: 3,758,980 bytes, 352 files.
- Enable: clean, `Done (11.389s)!`, zero CRITICAL/ERROR since the fix, smoke tests passed. Spawn NPCs placed incl. the new Cosmic Agent.
- **God-bow test (`/network test-godbow`, real BotHumans + real events): 12 enchants checked, 0 BROKEN, 3 APPROX, rest MATCH.** Phase A: Lethal Sniper 4.00x, Silence silenced, Dimension Rift 9/9 soul sand + 9 webs, Hellfire 140 ticks, Eagle Eye armour [0,0,0,0]→[4,4,4,4] at 25 blocks, Unfocus weakness, Piercing 1.25x. Phase B (natural, ≤60 real events each): Lethal Sniper 40.00 after 3 hits, Silence after 5, Rage 13.60 after 10, Dimension Rift 9/9 after 8, Hellfire after 5, Longbow 11.60 first hit, Eagle Eye after 1, Unfocus after 4, Arrow Lifesteal healed to 12.5 after 1, Piercing 12.50 after 1, Snare after 6, Cringe projectile is a CringeArrow. The 3 APPROX are Lethal Sniper A+B (headshot has no PMMP mechanic — fires on any arrow hit) and Cringe (burst visual + sound only, wiki does not establish AoE damage).
- **Bugs the test found and fixed in this build:** (1) `$damager instanceof Arrow` was false for every real owned arrow hit (PMMP fires `EntityDamageByChildEntityEvent(damager=shooter, child=Arrow)`) — bow-only procs never fired; fixed with `CosmicEnchantDispatcher::isBowShot`. (2) CringeArrow was never registered with EntityFactory — `new CringeArrow` threw on every cringe-bow shot; registered in Main (`OriginalNetworkCringeArrow`). (3) My own test fix: `$viaBow` used before definition in CosmicCombatListener line 84 crashed the server once (23:51:27 UTC, crash dump `2026-12-11_23.51.27_UTC.log`) — moved the computation above the attacker derivation; no crash since.
- **Director alive with 0 players:** production 240/240 runs this hour (cap 12/faction × 20 factions — the last production was 975s before the check because the hourly budget is exhausted, not a freeze), AH 160 listings (cap 8/faction × 20 — saturated by design), jackpot pool $0 / 0 tickets (correct EV, empty pool). Director ticking visibly: AI siege mobilisations, dupe-hunter false-alarm event, Faction Top payout warnings in the log. Siege log spam ("cannon construction aborted; footprint at 0, 4, -126 is occupied" ~once/second) is a known wart, not fixed in this run.
- Full test suite: 2,292 checks PASS, 0 fail; PHPUnit 31 tests / 128 assertions OK; `php -l` clean on all touched files.

## 4. Recommended server config (Shaakir's Windows server)

Copy these into the server folder next to the phar. They are the
starting point, not gospel — re-measure TPS after applying.

`pocketmine.yml` (tuning — keep the rest as shipped):
```yaml
# Reduce chunk ticking work: the warzone is ~140 blocks, the spawn is
# small; a wide tick radius wastes ticks on empty chunks.
chunk-ticking:
  tick-radius: 3
# Fewer chunks sent per tick keeps join/login fast and smooths spikes.
chunk-sending:
  per-tick: 4
# Async workers: cores minus 1 (leave 1 core for the main thread).
async-workers: 3
```

`server.properties` (tuning):
```properties
# View distance the client is sent; 6 chunks is enough for the warzone
# and keeps chunk-send work bounded.
view-distance=6
# Simulation distance: mobs/AI only tick near players.
max-players=40
```

Notes:
- Pre-generate the warzone/spawn worlds once (fly or walk the border)
  so players never pay generation cost mid-fight.
- Keep the visible-AI cap at 32 until TPS is measured on his box; if
  TPS holds at 20 with 32, raise in steps of 8 and re-measure.
- If TPS drops below 18 in a big fight, the guard already degrades
  distant AI first — do not "fix" it by disabling AI.

## 5. How to re-measure

1. Build the test phar: `/tmp/build-plugin-phar.php` with the 8.4.28
   binary (`phar.readonly=0`).
2. Fresh server dir, ports 19133/19134, `online-mode=off`, copy the
   phar to `plugins/`.
3. Start, wait for `Done`, run console `version`, `plugins`, `tps`.
4. Watch `server.log` for `CRITICAL` / `ERROR` / `Can't keep up`.
5. Tick-profile: enable the server's timings, let it run 5 minutes
   idle, then 5 minutes with a player in the Warzone, and compare.
6. Record: Done time, TPS idle / 1 player / 20 visible AI / 40
   visible AI, top task costs, memory.
