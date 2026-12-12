# Missing Logic — 2026-12-11

The pass Shaakir ordered 2026-12-11 18:22 GMT: "What else is missing logic
and why and fix it if u can". Source of truth: `WISHLIST-CHECKLIST.md` §9 +
`docs/CHUNK-2-2026-12-11.md` blockers. Every item below was either fixed in
this run or is recorded as blocked with the plain reason. Where the wiki
publishes no mechanic, the numbers are explicit **plugin design decisions**,
not CosmicPE canon.

Suite after this pass: `php tests/run.php` **1834 PASS, 0 fail** (was 1158).
PHPUnit **29 tests, 113 assertions, OK**. `php -l` clean on all src files
(system PHP and PHP 8.4.28). Axolotl 5.51.3 load test re-run — see
"In-server behaviour test" below. Live Bedrock verification NOT DONE
anywhere — needs Shaakir's Windows server + client.

## 1. Parties — FIXED

**Why missing:** Practice only did duels and player+4-bot team battles; there
was no party system at all, so friends could not queue together.

**Fixed:** `src/Player/PartyService.php` (`parties.json`) + `src/Commands/PartyCommand.php`
(`/party`, plus `/practice party ...` forwarding in `PracticeCommand.php`) +
queue-as-party in `MatchmakingQueue` (`enqueueParty`, `findPartyOpponent`,
`removeParty`, `isPartyQueued`; `QueueEntry` gained `partyId` + `memberUuids`)
+ team matches in `MatchManager::createTeamMatch` (any team size).
Solo `findOpponent` never matches a party entry; leaving/kicking/disbanding
mid-queue removes the whole party.

**Decisions (plugin defaults):** party cap **5** (matches 5v5); invites expire
**60s**; parties queue **UNRANKED only** — ranked party queue is OFF because
Elo is per-player/per-kit, so a ranked party entry is refused, not silently
downgraded; on leader-leave the longest-standing member is promoted.

**Tests:** `tests/parties-teammodes.php`, 74 checks PASS (incl. the real bug
found by the tests: `MatchmakingQueue::remove()` could not remove a
non-leader party member — entries were keyed by leader — fixed).

## 2. Hall of Fame — FIXED

**Why missing:** past-season records existed only as raw season archives;
nothing displayed them.

**Fixed:** `src/Factions/HallOfFameService.php`, Hall of Fame page appended to
`/network history` (in `NetworkCommand`), reading `season-*-archive.json`
(`ServerHistoryService` NOT edited). Rankings: most war score, most KOTH
captures, most faction-war kills, most AI war victories, highest reputation.

**Omitted, with reason:** Top F Top / richest faction — archives contain no
faction wealth and `faction_top_payout` events name no faction, so the
ranking cannot be derived without inventing data. The output says so itself.

**Tests:** covered in `tests/parties-teammodes.php`. Verified in-server
(console `/network history` shows the HALL OF FAME section).

## 3. Larger team modes — FIXED (6v6 shipped; 10v10 not in the bot arena)

**Why missing:** `BotTeamMatchService` was hard-coded to 5v5.

**Fixed:** generalised to configurable team sizes (`src/Bots/TeamSizeRules.php`,
`ALLOWED_TEAM_SIZES = [5, 6]`). **6v6 shipped** (adds an archer ally + a
second attacker enemy; spawn spread −5..+5 inside the 25×25 arena, clear of
the ±9 spawn pads). Arena slots scale with team size.

**Not shipped, with reason:** 10v10 for the bot arena — spawn rows would sit
on the gold spawn pads and it doubles per-tick bot AI cost. Real 10v10
already exists as a temporary faction war (`startFactionWar`).

**Tests:** `tests/parties-teammodes.php`, 74 checks PASS.

## 4. Blood Lust — FIXED

**Why missing:** BLOCKED — the wiki Bleed enchant only applies Slowness (no
damage), so "an enemy damaged by the Bleed enchantment" could never happen
and Blood Lust's trigger could never fire, on CosmicPE either.

**Fixed:** built the bleed-damage system the trigger needs.
`src/Enchantments/BleedService.php` + `BloodLustRules.php` — Bleed is now a
real damage-over-time effect: **0.5 HP/level/sec, 5s duration, 1s ticks, one
instance per target, re-apply refreshes duration and takes the max level, no
stacking**, persists outside combat, ends on death/expiry. Blood Lust heals
on bleed ticks only: **1.0 HP/level/tick** on an enemy within 7 blocks (wiki
7x7), **×(1 + min(2.0, 0.5×Deep Bleed level))** up to 3×; no separate proc
roll; nothing on a non-bleeding target.

**Decisions:** all numbers are plugin design decisions — the wiki publishes
no bleed-damage numbers. NPC bleed state is tracked but the passive task can
only damage online players — NPC bleed damage has no live applier yet.

**Tests:** `tests/enchants-missing.php`, 91 checks PASS.

## 5. Rot and Decay — FIXED

**Why missing:** the wiki describes decayed blocks + Rotten Corpses but
publishes no numbers and no such systems existed.

**Fixed:** `src/Enchantments/RotAndDecayRules.php` + `DecayService.php`.
Aura every 5s, radius **3+level** (L1=4, L10=13), ground lasts **30s**,
**0.5 HP/s + 1 durability/s per level** on decayed ground. Corpse on kill:
lifetime **20+2s/level** (L1=22s, L10=40s), radius **3+0.5×level** (L1=3.5,
L10=8), **0.5 HP/s + 2 durability/s per level** in radius, max **3 corpses
per wearer** (oldest replaced). Decayed blocks/corpses are tracked
positions/zones, not changed blocks or spawned mobs. Same-faction, allies
and truces are never targeted.

**Decisions:** all numbers are plugin design decisions.

**Tests:** `tests/enchants-missing.php`, 91 checks PASS.

## 6. Lucky — FIXED

**Why missing:** CANNOT VERIFY — the wiki text is only "more lucky in all
Cosmic situations", no mechanic published.

**Fixed:** defined a real mechanic (`src/Enchantments/LuckyRules.php`) and
wired it in: rare crate rewards (weight ≤15) get **+10% roll weight per
Lucky level** (L10 = 2×), commons untouched, level = highest worn; XP bonus
**+10%/level** kept. `CrateCatalog::roll($crateId, $rng, $luckyLevel)` is
byte-identical at Lucky 0; `CrateService::open()` passes the opener's highest
worn Lucky level.

**Decisions:** the mechanic and all numbers are plugin design decisions.
Envoy has no loot-roll code (timer only; keys roll with Lucky when opened)
and LMS loot is out of scope — both need Shaakir's decision.

**Tests:** `tests/enchants-missing.php`, 91 checks PASS.

## 7. AI physical gathering / crafting / base upgrades — FIXED

**Why missing:** the economy brain grew stockpiles by tick; nothing was
physically gathered or crafted where a player could see it.

**Fixed:** `src/Factions/AiPhysicalService.php` (`ai_physical.json`) +
`AiProductionService` extended (`craftItem()`, `recordGather()`/`gatherLog()`,
`spendFunds()`). Gathering: 8 outpost nodes mirroring
`AiFactionDirector::minePhysicalNode()` (coal 2, iron/gold/diamond ore 1,
wood 3, stone 2). Crafting: all 8 recipes (smelt iron/gold, cut diamond,
forge sword/chestplate/helmet, godset piece, brew potion) now consume real
stockpile resources and produce real items with production histories. Base
upgrades are real construction (faction spends resources, base gains the
upgrade, recorded in the faction record): `reinforced_walls` (max 3, stone
60 + iron 10/level → +1 wall ring/level, base 6), `sentry_garrison` (max 2,
iron 40 + gold 10/level → +1 derp defender/level, base 2), `workshop` (max 2,
wood/stone 50 + iron 20/level → engineers repair (1+level)× as fast). Cost
per level = level × base cost. Rate cap 12 runs/faction/hour, stockpile cap
10,000, essential reserve $5,000.

**Physical vs simulated:** gathering/crafting is FULL (visible) only within
64 blocks of a real player; elsewhere it is cheap simulation with the same
accounting (resources consumed, items produced, histories written) — the
economy is never faked, only the rendering is LOD'd. Same pattern as derps.

**Dropped, with reasons:** faster power regen (no AI consumer exists);
extra captain sentries (exactly 1/base is hard-coded; the garrison upgrade
covers extra defenders via derps).

**Tests:** `tests/ai-physical.php`, 102 checks PASS.

## 8. Runtime recruitment — FIXED

**Why missing:** rosters were fixed at map build; factions could never gain
or lose members after the world was generated.

**Fixed:** factions recruit new AI members from a **50-name pool** (cap **30
members**, **$200 signing fee**, reserve-guarded), assign roles dynamically
(leader/officer/attacker/defender/archer/scout/engineer), and lose members:
desertion at **loyalty <30 AND funds <$5,000** (lowest-skill non-leader
deserts); war resolve adjusts loyalty (+5 winner / −10 loser). Wired into
`AiFactionDirector::tick()` via `effectiveRoster()` (engineer counts as
builder).

**Decisions:** recruitment persists as an overlay in `ai_physical.json`,
NOT by rewriting `faction_campaign.json` — the base roster stays the map's
record and the overlay is the live truth.

**Tests:** `tests/ai-physical.php`, 102 checks PASS.

## 9. Engineer role — FIXED

**Why missing:** there was an Engineer G-Set but no Engineer AI role.

**Fixed:** `BotRole` gained `ENGINEER = "engineer"` (backed enum, distinct
from the Engineer G-Set). Engineers repair **5 wall damage/tick** (stone 2 +
iron 1 per 5 damage), do trap maintenance (due every **600s** via
`DerpService::rebuild()`), and count as builders in the merged roster.

**Honestly queued, not faked:** cannon operation — no AI hook exists in
`CannoningService` (`spawnCustomTnt()` needs a Player owner). Recorded as
queued; needs a design decision on how an AI fires a cannon.

**Tests:** `tests/ai-physical.php`, 102 checks PASS.

## 10. Reverse layers + sand walls — FIXED

**Why missing:** BLOCKED pending a definition — the Base Building Guide caps
reverse layers at 10 and sand walls at 1/chunk but defines neither in a way
a server can detect.

**Fixed — definitions (plugin design decisions, recorded here):**
- **Reverse layer** = a horizontal, 1-block-thick obsidian layer at or
  below the base's lowest floor level, inside the shell. Max **10 per base**,
  one layer per Y level; the 11th is refused.
- **Sand wall** = a vertical, exactly-1-block-thick sand plane in the
  buffer (1–20 chunks from the shell). Max **1 per chunk, 20 total per
  faction**; a 2nd in the same chunk or the 21st total is refused. A 2+ thick
  sand plane is not a sand wall (staff call). Extending an existing wall via
  sand neighbours is free.

**Enforced** in `FactionTerritoryService::claim()` (records `base_floor_y`
on the faction's first/core claim from the claimer's Y), `onPlace()`,
`onBreak()` (frees a slot when the last block of a layer/wall is broken),
`unclaim()` / `unclaimAll()` / `releaseFaction()`. Legacy bases with no
recorded floor are skipped, never guessed — the floor Y must come from a
real claim, not an assumption.

**Tests:** `tests/base-upgrades.php`, 67 checks PASS.

## 11. Robustness — FIXED (practice migration: DO NOT MIGRATE)

**Fixed:** `src/Player/SafeTick.php` — `run()`/`wrap()`: a throwing tick
returns false, is logged with its label, and the next tick still runs. All 9
ClosureTask ticks in `Main.php` are wrapped (`tickChunk2`, `endWorld`,
`sweeps`, `blackMarket`, `lmsArena`, `aiFactionDirector`, `genBuckets`,
`chunkBusters`, `derps`). Named Task subclasses are NOT yet wrapped —
recorded, not silently claimed.

**Event AI cap:** `src/Bots/EventAiCap.php` — `MAX_EVENT_AI_ENTITIES = 24`,
budget **24 / 12 / 0 at ≥18 / 15–18 / <15 TPS**, enforced in
`FactionCampaignService::startAutonomousSkirmish` (degraded wars are 6v6 and
balanced; at 0 the skirmish is skipped with a log line).

**Practice stores — DO NOT MIGRATE:** `practice_profiles.rating` is a dead
field (never written by settlement paths, stays 1000 while per-kit rating
moves) and aggregate `streak` is global across kits (cannot be rebuilt from
per-kit rows without replaying `practice_match_results` chronologically).
Only wins/losses are consistent. Both stores stay, kept in sync by existing
settlement transactions. A safe 1:1 migration does not exist — recorded here
with the exact reason, not left as a vague blocker.

**Tests:** `tests/base-upgrades.php`, 67 checks PASS (incl. the verdict
checks proving the dead field and the global streak).

## 12. Faction upgrades — FIXED

**Why missing:** the wiki Faction Upgrades page is an empty stub — no
upgrade list or costs exist to implement.

**Fixed:** a real upgrade list built as a plugin design decision
(`src/Factions/FactionUpgradeCatalog.php` +
`FactionProgressionService::purchaseUpgrade()`):

| Upgrade | Base cost | Effect per level | Max |
|---|---|---|---|
| territory | $5,000 | +2 claim power | 5 |
| power | $6,000 | +5 power | 5 |
| income | $8,000 | +10% income | 5 |
| members | $10,000 | +5 member slots | 5 |
| outpost | $7,000 | +10% capture speed | 5 |
| relations (NEW) | $9,000 | +1 ally slot (base 1 — level 1 = limit 2, matching the wiki figure) | 5 |

Cost = base × level. All 5 existing effects were verified consumed at real
sites. Ally-limit enforcement is wired into
`FactionDiplomacyService::accept()` (refused at the limit, message points
to `/f upgrade relations`); truces/wars unaffected.

**Dropped, with reasons:** spawner-cap upgrade (no cap exists in
`FactionSpawnerService::register()` — selling relief would mean inventing a
restriction first); power-regen upgrade (per-player regen is wiki-fixed
+1/min; pool regen already scales via `bonusPower()`); Explosive Expert as
an upgrade (Anti-Gravity TNT already exists; gating it would change
cannoning balance with no wiki cost).

**Two upgrade authorities — reconciled, not merged:** `FactionUpgradeCatalog`
(faction progression upgrades above) and `AiPhysicalService::UPGRADES` (base
upgrades: reinforced_walls / sentry_garrison / workshop) are DIFFERENT
systems with different currencies and effects. They are kept separate and
documented as distinct — base upgrades vs faction upgrades.

**Tests:** `tests/base-upgrades.php`, 67 checks PASS.

## Still blocked — DO NOT BUILD (genuinely cannot without an external system)

- **`/vote` claim rewards** — voting happens on vote.cosmicpe.me and the
  wiki publishes no vote rewards and no verification API. An unverified
  reward would be fake. `/vote fund` is live ($100,000 startup fund, one
  claim per player ever); claim stays blocked with the plain explanation.
  Needs Shaakir's choice of vote site.
- **End G-Set "Legendary & below" enforcement** — a player-guide convention
  on the wiki G-Set Creation page with no enforcement mechanic published.
  Left unenforced, recorded, no invented restriction.

## Open decisions still needing Shaakir

- **Risk-Taker III vs the jackpot cap — RESOLVED 2026-12-11 19:29 GMT:**
  Shaakir corrected the cap to 10,000 TICKETS per buyer per draw (the
  18:22 GMT "$10,000 worth" was a misreading). The quest "buy 1,000
  jackpot tickets" needs 1,000 tickets and 1,000 < 10,000, so it is
  possible in a single draw. No quest code change needed. Conflict
  closed; see docs/JACKPOT-CAP-2026-12-11.md.
- **Jackpot price/draw/payout** ($500/ticket, 24h draw, 100% pool) — still
  plugin defaults, only the cap (10,000 tickets) is confirmed.
- **Hardpoint arena coordinates** — `hardpointTick` is callable but no
  arena coordinates feed it.
- **Envoy / LMS Lucky coverage** — see §6.
- **AI-AI diplomacy damage** — deception's diplomacy hook is interim
  (extra grudge +10); no AI-AI diplomacy call exists yet.
- **Engineer cannon operation** — see §9.

## In-server behaviour test — 2026-12-11 18:39–18:52 GMT

Real Axolotl-PM 5.51.3 server (MC 1.26.60, protocol 2225, PHP 8.4.28),
plugin phar built from the fixed source, fresh world, no Bedrock client.
Four server runs in total (two before the F43 fix, one crash test, one
after the fix).

**Enable:** "Done (10.505s)", "Done (10.625s)", "Done (9.115s)" (crash
restart), "Done (8.987s)" (post-fix) — plugin enabled cleanly every time,
20 sky vaults, 298 AI agents, 247 enchantment definitions (230 official,
230 live), End ready, LMS arena built. **Zero CRITICAL/ERROR in server.log
across all four runs.** Clean shutdown exit 0 on both `stop` runs.

**Console commands:** `events` full schedule (KOTH 5 min confirmed);
`network history` shows SERVER HISTORY + the new HALL OF FAME page;
`jackpot status` → "Pool $0 | tickets 0 | next draw in 00:00";
`report list` → "0 open (0 open total)"; `middleman list` → tier 1+ list;
`middleman info 1` → "Deal #1 has no middleman."; `report view 1` → "No
report #1." Before the console fix (18:43 GMT) the jackpot/report/
middleman commands refused console with "only in-game" — fixed in
`ReportCommand` / `MiddlemanCommand` / `JackpotCommand` (staff/read-only
paths now take `CommandSender`; filing a report, proposing/accepting a
middleman and buying tickets stay player-only), re-tested in-server.

**TPS:** `status` — Current TPS 20 (14.17%), Average TPS 19.23, warzone
7.8ms with 772 entities, End 0.05ms. Idle TPS 20 throughout.

**Crash test:** `kill -9` on the server process mid-run (exit 137 as
intended), restart on the same data — clean enable, all JSON stores loaded
intact, no corruption, no half-settled draw (jackpot had no tickets, so
the draw-resume path itself could not be exercised — recorded honestly).

**AI activity — the important findings:**

1. With zero players online and the default `pause_when_empty: true`
   (`AdminControlService::isPaused()` — offline protection +
   pause-when-empty + 0 players), the whole AI director is frozen BY
   DESIGN: after ~8 minutes, director stockpiles were all 0,
   `ai_production` / `jackpot` / `deception` stores empty, faction
   vaults unchanged (128,300 total). That is offline protection, not a
   bug — but it means **AI behaviour cannot be observed in-server
   without a player online**.
2. To observe it, the test server's `admin_controls.json` was set to
   `pause_when_empty: false` (test-server config only, not source) and
   the server restarted. The director immediately declared "AI FACTION
   WAR NovaGuard has had enough of AstralWolves", ran a full siege
   simulation to completion (gate progress 0/9 → 9/9, "AstralWolves
   sounds the retreat"), declared watchtower/outpost expansions
   (SolarOrder, NebulaKings, Eclipse, Starfall), and gathered real
   stockpiles (wood 236 / stone 306 / iron 100 / gold 4 across 20
   factions after ~4 min).
3. **F43 — the minute tick was silently dead on a live server.**
   Despite the stockpiles, `ai_production.json` was never written once
   (mtime still the first run, `productionLog` empty) and no faction
   ever produced. Cause: `Main.php` built ONE `TickBudget` at enable
   and reused it in every `tickChunk2()` run; a `TickBudget` measures
   elapsed time from construction, so 8ms after enable `hasBudget()`
   is false forever and the per-faction loop breaks before the first
   faction — no error, no log line. The unit tests passed because they
   build a fresh budget per check, and the chunk-2 load test measured
   the tick as "well under 5ms" with a fresh budget too. Fix:
   `tickChunk2()` constructs a fresh `TickBudget` at the start of
   every run. Regression checks in `tests/chunk2.php`. Recorded as F43
   in `AXOLOTL-API-COMPATIBILITY-AUDIT.md`.
4. **Post-fix verification:** rebuilt phar (3,336,642 bytes), restarted,
   ~3 minutes of ticking — `ai_production.json` written 18:51:32, **20
   factions, 60 production entries** (prod-1…prod-60, e.g. VoidLegion
   `smelt_iron` → 4× iron_ingot, $40, source `iron_ore: 4`), **60 /ah
   listings**. Jackpot pool stayed $0 with 0 tickets — correct EV
   behaviour (empty pool → no AI buys); AI jackpot buys still cannot
   be observed in-server without a player first seeding the pool.

**Update 2026-12-11 23:04 GMT — finding #1 above no longer applies.**
Shaakir: "I'm gonna be the only player online so the ai director should
not freeze". The `pause_when_empty` DEFAULT is now false in source
(`AdminControlService`, with a one-time legacy migration
`pause_when_empty_default_v2` so existing `admin_controls.json` files
written under the old default are migrated to off exactly once; an admin
who deliberately re-enables the pause keeps their choice). In-server
re-verification 2026-12-11 23:12 GMT: Done (10.259s), zero
CRITICAL/ERROR, director alive with 0 players — 18 AI productions +
18 /ah listings in the first minute. The TPS guard / TickBudget /
visible-AI caps are unchanged (degrade far idle AI first, never PvP in
front of the player). To turn the pause back on: set
`pause_when_empty: true` in the plugin's `admin_controls.json`
(or via the admin control panel) and restart.

**Minor wart observed (not fixed in this run):** the siege logs
"cannon construction aborted; footprint at -68, 4, 113 is occupied"
roughly once a second for the whole siege — a retry with no back-off.
Cosmetic log spam; fixing it means touching siege logic, left for a
later pass.

**What could NOT be tested without a Bedrock client:** filing a
`/report` (needs a player reporter), buying jackpot tickets (needs a
player wallet), proposing/accepting a middleman (needs two online
parties), a deceptive offer being shown to a player, Bleed / Rot and
Decay / Lucky triggers on a real player, physical AI gathering visible
to a player, disconnect-mid-trade, two deals at once, a middleman
dispute, a false report, a crash mid-draw with tickets sold. The unit
tests cover the logic (1836 PASS); the live-player paths stay
unverified until Shaakir's Windows server + client.
