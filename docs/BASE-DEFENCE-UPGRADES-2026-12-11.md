# Base Defence, Faction Upgrades, Robustness & Practice Stores — 2026-12-11

Piece built 2026-12-11 18:24+ GMT from WISHLIST-CHECKLIST.md §9 (Shaakir).
Status: code complete, `php tests/base-upgrades.php` 67 PASS. Live Bedrock
verification NOT DONE (needs Shaakir's Windows server + Bedrock client).
No commit, no push. Main.php / plugin.yml / tests/run.php / tests/chunk2.php
and the checklists were NOT edited — wiring that touches them is given as
snippets in §6 for the integrator.

Files in this piece:

- `src/Factions/BaseDefenceRules.php` — pure reverse-layer / sand-wall rules.
- `src/Factions/BaseDefenceRegistry.php` — JSON store for the counts.
- `src/Factions/FactionUpgradeCatalog.php` — pure upgrade catalogue.
- `src/Factions/FactionProgressionService.php` — EXTENDED (relations
  upgrade, ally limit, testable `purchaseUpgrade()`; existing costs and
  formulas unchanged).
- `src/Player/SafeTick.php` — try/catch tick wrapper.
- `src/Bots/EventAiCap.php` — event AI entity cap.
- `tests/base-upgrades.php` — 67 standalone checks.

## 1. Reverse layers + sand walls — definitions (PLUGIN DESIGN DECISIONS)

The wiki publishes the caps but never defines either structure in
server-detectable terms (Base Building Guide §5.2, Faction Rules §3.2,
Changelog 2024-10-24). That is why this was BLOCKED in §9. The
definitions below are explicit plugin decisions, NOT wiki canon.

**Reverse layer (rev):** a horizontal layer, exactly 1 block thick,
made of obsidian, lying at or below the base's lowest floor level
(Y <= base floor Y), inside the base shell (the faction's core/base
claims). Counted PER BASE (per faction, per world). One Y level of
obsidian at/below the floor = one layer; a second obsidian Y level
below the floor = a second layer. Obsidian above the floor is ordinary
wall/floor, not a rev. Rev layers may be watered (wiki). **Cap: 10 per
base.** The 11th is refused.

**Sand wall:** a vertical plane of sand, exactly 1 block thick,
standing in the buffer zone (claimed land outside the main shell,
within 20 chunks of it). Counted PER CHUNK. **Cap: 1 per chunk, 20
total per faction** (one per chunk x a 20-chunk maxed buffer). A sand
plane 2+ blocks thick is NOT a sand wall under this definition — it is
an illegal buffer structure (staff call), not a second wall. The 2nd
wall in the same chunk is refused; a wall in another chunk is allowed
while the faction is under 20 total.

**Other wiki numbers honoured (already implemented elsewhere, not
re-built here):** shell max 15x15 chunks, buffer up to 20 chunks from
the base, base + buffer max 35x35 chunks, obsidian durability 4,
Faction Shield daily 8h window, wraps (player building technique,
not a system), vanilla cobble-gen disabled, regen defences N/A.

**Enforcement:** `BaseDefenceRules::canPlaceReverseLayer($count)` /
`canPlaceSandWall($inChunk, $total)` return bool; `...Error(...)`
returns the refusal reason (shown to the player). Counts live in
`BaseDefenceRegistry` (`base_defence.json`: reverse layers per
`world:factionId`, sand walls per `world:chunkX:chunkZ` -> faction).
Record on allowed placement, remove on break/unclaim so the slot
frees. The registry never scans the world — it trusts the hooks.

## 2. Faction upgrades — REAL list (PLUGIN DESIGN DECISIONS)

The wiki page "Faction Upgrades" is an EMPTY STUB (docs/wiki/
02-FACTIONS-RAIDING.md §2). Only three names are known from mentions
elsewhere: "Faction Power Boost" (up to +100 base power), "Explosive
Expert" (Anti-Gravity TNT source) and "Max Friendly Relations"
(relations limit to 2). No costs or tier counts are published anywhere.
Costs below are PLUGIN DEFAULTS: cost = base cost x level, max level 5.

| Upgrade | Base cost | Effect per level | Where the effect is consumed (verified) |
|---|---|---|---|
| territory | $5,000 | +2 claim power | `FactionProgressionService::bonusPower()` -> `FactionTerritoryService::claimPower()` / `regeneratePower()` cap |
| power | $6,000 | +5 claim power | same as territory (combined cap +35; the wiki +100 cannot be reached — see the `bonusPower()` comment and the pinned test) |
| income | $8,000 | +10% faction income | `FactionSpawnerService` spawner payouts + `FactionOutpostService` outpost income (`incomePercent()`) |
| members | $10,000 | +5 member slots | `FactionService::join()` / `invite()` maximum-members check (`memberLimitBonus()`) |
| outpost | $7,000 | +10% outpost capture speed | `FactionOutpostService` capture progress + `FactionStrongholdService` (`captureSpeedPercent()`) |
| relations (NEW) | $9,000 | +1 ally slot (base 1) | diplomacy accept path — wiring snippet in §6 (enforcement lives in `FactionDiplomacyService`, outside this piece's area). Level 1 gives limit 2, matching the wiki figure. |

Total 0-to-max: territory $75,000, power $90,000, income $120,000,
members $150,000, outpost $105,000, relations $135,000. Purchases go
through `FactionProgressionService::purchaseUpgrade($factionId,
$upgrade, $debit)` — validates, debits the real faction bank via the
callable, records the level, persists; a failed debit never mints a
level, a failed save restores state and the caller (`upgrade()`)
refunds. `/f upgrade` now accepts `relations` and `/f show` lists it.

**DROPPED — not shipped, with reasons:**

- **Spawner-cap upgrade:** dropped. `FactionSpawnerService::register()`
  has NO spawner cap at all (unlimited registrations). Selling "cap
  relief" would mean inventing a restriction on existing play first.
  If Shaakir wants a spawner cap, that is a separate decision (cap
  number + grandfathering), not an upgrade.
- **Power-regen upgrade:** dropped. Per-player power regen is
  wiki-fixed at +1/min (`PlayerPowerService::REGEN_PER_MINUTE`) and
  must not be changed; the faction-pool regen (+1/20 min) already
  scales through the `bonusPower()` cap, so a second regen lever
  would double-count the power upgrade.
- **Explosive Expert:** NOT built as an upgrade. Anti-Gravity TNT
  already exists as a custom TNT type; gating it behind an upgrade
  purchase would change cannoning balance with no wiki cost to use.
  Recorded, not silently dropped.

## 3. Robustness

### SafeTick (`src/Player/SafeTick.php`)

`SafeTick::run($tick, $log, $label): bool` — runs the tick, catches
any `Throwable`, logs `"SafeTick [<label>] failed: <message>"` through
the injected logger callable, returns false; the next tick still runs.
`SafeTick::wrap(...)` returns a never-throwing closure for a
`ClosureTask`. Note: PERFORMANCE-2026-12-11.md §1 claims every
repeating task is already guarded, but WISHLIST §8 says scheduled
ticks are NOT individually guarded and only `tickChunk2()` has a
visible try/catch in Main.php — SafeTick is the uniform mechanism
that makes the claim true once wired (snippet in §6).

### Event AI entity cap (`src/Bots/EventAiCap.php`)

`MAX_EVENT_AI_ENTITIES = 24`. Budget by TPS (derp tiers, consistent
with `docs/PERFORMANCE-2026-12-11.md`): **24** at >= 18 TPS,
**12** at 15–18 TPS, **0** below 15 TPS (`budgetForTps()` /
`canSpawn($live, $tps)`). The director tiers (32/16/8) are the
general visible-AI budget; event AI follows the derp tiers because
event agents are the same kind of cost as derp entities (real Human
entities with brains in front of players). Simulated (non-entity) AI
is uncapped — shedding entities never stops the simulation. The
10-second hysteresis on downgrade lives at the spawn site (caller
holds the last-degradation timestamp). Spawn site:
`FactionCampaignService::updateAiFactionAgents()` /
`reconcileAiFactionAgents()` (wiring snippet in §6).

## 4. Practice profiles vs practice ratings — VERDICT: DO NOT MIGRATE

Schemas (both in `src/Storage/Database.php`, SQLite):

- `practice_profiles (uuid PK, rating, wins, losses, streak,
  best_streak)` — kit-agnostic aggregate, one row per player.
- `practice_ratings (uuid, kit_id, rating, wins, losses, streak,
  best_streak; PK uuid+kit_id)` — per-kit rows.
- `practice_match_results` — match history (winner/loser, per-kit
  ratings after, timestamps).

Writers: `recordPracticeDuel()` / `recordPracticeParticipant()` update
the per-kit row (rating + win/loss + streak) AND the aggregate row
(wins/losses/streak only) inside one transaction. Readers:
`getPracticeProfile()` (aggregate), `getPracticeRating()` (per-kit),
`getPracticeLeaderboard()` (per-kit, added in the audit).

**Why a safe migration is not possible in this run (proven by
tests/base-upgrades.php against a throwaway Database):**

1. `practice_profiles.rating` is a DEAD field — it is never written
   by any settlement path, so it sits at the 1000 default forever
   while per-kit ratings move (test: after a duel the per-kit rating
   is 1040, the aggregate rating is still 1000). Any migration that
   treated it as real data would publish a wrong rating.
2. The aggregate `streak`/`best_streak` is GLOBAL across kits — a
   loss in any kit resets it, while per-kit streaks survive (test:
   lose a gapple duel and the aggregate streak is 0 while the
   nodebuff streak stays 1). It cannot be rebuilt from per-kit rows
   alone; rebuilding it requires replaying `practice_match_results`
   chronologically for every player, including draws (which move
   ratings but record no win/loss).
3. Only `wins`/`losses` are consistent between the stores (aggregate
   = sum over kits). A migration that kept only those fields would
   lose the global streak and the (dead) rating — i.e. it would lose
   data the live code still reads via `PlayerDataService` /
   `getPracticeProfile()`.
4. `Database.php` is a shared file (sibling agents' area) and the
   production SQLite file holds live ratings — a migration needs a
   backup, a downtime/maintenance decision and the integrator, not a
   parallel subagent run.

**Decision: leave both stores as they are, kept in sync by the
existing settlement transactions.** If Shaakir wants consolidation
later, the safe shape is: (a) stop reading `profiles.rating`
(it is dead — the honest fix is to delete the column or document it
as legacy, not to migrate data into it); (b) derive aggregate
wins/losses from per-kit sums; (c) rebuild the global streak by
replaying `practice_match_results` in timestamp order, verified
1:1 against the live aggregate before any drop. No backup was taken
because no migration was performed and no live data was touched.

## 5. Tests

`php tests/base-upgrades.php` — **67 PASS, 0 fail** (first run green).
Covers: rev cap 10 (11th refused, removal frees the slot), sand wall
1/chunk (2nd same chunk refused, other chunk OK, 21st total refused),
registry persistence across reload, all 6 upgrade costs, purchase
deducts + level rises + each consumed effect changes (bonus power,
income %, member slots, capture speed, ally limit), failed debit
mints nothing, max level refuses, unknown/dropped upgrade ids refuse,
ally counting (truces excluded), SafeTick catches + next tick runs +
error logged, event cap 24/12/0 + `canSpawn` boundaries, practice
verdict evidence (aggregate rating dead, global streak not
derivable). `php -l` clean on all 7 touched files. The pre-existing
pinned test `tests/faction-progression.php` still passes (verified
with the catalogue required first — see §6 for the one-line patch it
needs). Full suite NOT run (per task).

## 6. Wiring snippets for the integrator (shared files — NOT edited)

### 6a. `tests/faction-progression.php` — one line (required)

`FactionProgressionService` now references `FactionUpgradeCatalog`.
The standalone pinned test must load it (production autoloading
already resolves cross-file classes; only the standalone test needs
this):

```php
require_once __DIR__ . "/../src/Factions/FactionUpgradeCatalog.php";
require_once __DIR__ . "/../src/Factions/FactionProgressionService.php";
```

(Optionally also add the same line to `tests/run.php` before the
chunk-2 include if `base-upgrades.php` is ever included there.)

### 6b. `src/Factions/FactionTerritoryService.php::onPlace()` — rev/sand-wall enforcement

Main must construct the registry and pass it (or add a
`getBaseDefence()` getter mirroring `getShield()`), then inside
`onPlace()`, before the wealth accounting, for each placed block in
an owned claim:

```php
// Base defence caps (BaseDefenceRules): obsidian at/below the base
// floor is a reverse layer (max 10/base); 1-thick sand in the buffer
// is a sand wall (max 1/chunk, 20 total). $baseFloorY comes from the
// base outline (the lowest floor Y of this faction's base); buffer
// chunks are claims outside the 15x15 shell.
$world = $player->getWorld()->getFolderName();
$fid = (string)$faction["faction_id"];
$chunkX = $x >> 4; $chunkZ = $z >> 4;
if(BaseDefenceRules::isReverseLayer($block->getName(), (int)$y, $baseFloorY)){
    $err = BaseDefenceRules::reverseLayerError($this->plugin->getBaseDefence()->reverseLayerCount($world, $fid));
    if($err !== null){ $event->cancel(); $player->sendMessage("§c" . $err); return; }
    $this->plugin->getBaseDefence()->recordReverseLayer($world, $fid);
}elseif(BaseDefenceRules::isSandWall($block->getName(), 1) && BaseDefenceRules::isInBuffer($distanceFromShellChunks)){
    $registry = $this->plugin->getBaseDefence();
    $err = BaseDefenceRules::sandWallError($registry->sandWallsInChunk($world, $chunkX, $chunkZ), $registry->sandWallTotal($fid));
    if($err !== null){ $event->cancel(); $player->sendMessage("§c" . $err); return; }
    $registry->recordSandWall($world, $chunkX, $chunkZ, $fid);
}
```

Also call `removeReverseLayer()` / `removeSandWall()` from
`onBreak()` for the matching block kinds, and
`releaseFaction($factionId)` from the faction-disband path
(`FactionService` purge) so a wiped base frees its counts.
Open question for the integrator: `$baseFloorY` / the shell-vs-buffer
distance need the base outline, which no service currently stores —
the simplest correct source is the faction's lowest claimed-floor Y
recorded at base build (`FactionCampaignService::buildBase`); until
that is plumbed, enforcement can only count obsidian placements in
base claims, not verify the floor level. Do not ship the onPlace
hook with a guessed floor Y.

### 6c. `src/Factions/FactionDiplomacyService.php::accept()` — relations upgrade enforcement

Inside `accept()`, after the pending-request validation and before
writing `$this->state["relations"][$key]`, when the request type is
"ally":

```php
if((string)$request["type"] === "ally"){
    $progression = $this->plugin->getFactionProgression();
    foreach([(string)$source["faction_id"], $targetId] as $fid){
        // Count from decayed relations so lapsed allies do not block.
        $relations = FactionDiplomacyService::decayedRelations($this->state["relations"], time())["relations"];
        if(FactionProgressionService::countAllies($relations, $fid) >= $progression->allyLimit($fid)){
            $player->sendMessage("§cThat faction is at its ally limit (" . $progression->allyLimit($fid) . "). Buy the Max Friendly Relations upgrade with /f upgrade relations.");
            return false;
        }
    }
}
```

Note: `decayedRelations()` is already a public static on the service;
both sides are checked because an alliance consumes a slot for each
faction. Truces and wars are unaffected (only "ally" counts).

### 6d. `src/Main.php` — SafeTick wrapping (which tick closures to wrap)

Add a logger closure once in `onEnable()` next to the other
services, e.g. `$safeLog = fn(string $m) : void =>
$this->getLogger()->error($m);` (or a `getSafeTickLogger()` helper),
then wrap every `ClosureTask` tick. `tickChunk2()` already has its
own try/catch — wrapping it as well is harmless and makes the guard
uniform. Named `Task` subclasses (`FactionPowerRegenTask`,
`FactionTopPayoutTask`, `FactionFocusTask`, `CosmicSummonTask`,
`CosmicLeatherSetTask`, `CosmicEnchantmentPassiveTask`) cannot be
wrapped from Main — their `onRun()` bodies need
`SafeTick::run(fn() => ..., $log, "<Name>")` inside each class
(one-line change per class, integrator's call). The `ClosureTask`
wraps, in Main.php order:

```php
use Network\Core\Player\SafeTick;
// ...
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->tickChunk2(), $safeLog, "tickChunk2")), 1200);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(function() : void{
        $this->auctionHouse->sweepExpired();
        $this->escrow->sweepExpired();
        $this->factionTerritory->sweepRaidExpiry();
        $this->factionTerritory->sweepPremiumRent();
    }, $safeLog, "sweeps")), 6000);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->auctionHouse->tickBlackMarket(), $safeLog, "blackMarket")), 100);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(function() : void{ if($this->factionCampaign->isReady()){ $this->lmsService->ensureArena(); } }, $safeLog, "lmsArena")), 1200);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->aiFactionDirector->tick(), $safeLog, "aiFactionDirector")), 1200);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->genBuckets->tick(), $safeLog, "genBuckets")), GenBucketRules::TICK_PERIOD);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->chunkBusters->tick(), $safeLog, "chunkBusters")), 1);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->derps->tick(), $safeLog, "derps")), 5);
$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(
    SafeTick::wrap(fn() : void => $this->endService->ensureWorld(), $safeLog, "endWorld")), 1200);
// Also: the repeating tasks scheduled with $this->dailyChallenges,
// $this->fallenHeroes, $this->factionStrongholds, $this->factionSpawners,
// $this->factionOutposts, $this->scoreboard, $this->spawnLife,
// $this->factionCampaign, $this->endService, $this->endMobSpawner,
// $this->lmsService are service objects scheduled directly — wrap them
// only if their own onRun() gets a SafeTick guard (see note above).
```

### 6e. `src/Factions/FactionCampaignService.php` — event AI cap at the spawn site

In `reconcileAiFactionAgents()` (and any event-assignment spawn
path that calls `createAiAgent()`), before creating an agent:

```php
use Network\Core\Bots\EventAiCap;
// Count live event AI entities: aiAgents + derp defenders/skirmishers
// + event-assigned agents currently spawned (count Human entities, not
// roster records). $tps from the server; Axolotl 5.51.3 API to confirm:
// $this->plugin->getServer()->getTicksPerSecondAverage() — VERIFY
// against the real server class before shipping; fall back to 20.0
// when the method does not exist.
$tps = method_exists($this->plugin->getServer(), "getTicksPerSecondAverage")
    ? (float)$this->plugin->getServer()->getTicksPerSecondAverage() : 20.0;
if(!EventAiCap::canSpawn($liveEventAiEntities, $tps)){
    // Degraded: do not spawn the body. The AI keeps playing in
    // simulation (director tier SIMULATED) and reconciles on arrival.
    continue; // or return from the spawn branch, per call site
}
```

Hold a `lastEventCapDegradedAt` timestamp on the campaign service
and only re-check the budget every 10 s (the derp hysteresis) so the
cap does not flap when TPS hovers at 18. `updateAiFactionAgents()`
itself is the per-5-tick updater — it iterates already-spawned
agents and needs no cap check; the cap gates SPAWNING only.

### 6f. `src/Main.php` — construct the defence registry

```php
use Network\Core\Factions\BaseDefenceRegistry;
// ... in onEnable(), next to the shield construction:
$this->baseDefence = new BaseDefenceRegistry($this->getDataFolder() . "base_defence.json");
// ... and a getter mirroring getShield():
public function getBaseDefence() : BaseDefenceRegistry{ return $this->baseDefence; }
```
