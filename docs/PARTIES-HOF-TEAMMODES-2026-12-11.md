# Parties + Hall of Fame + Larger Team Modes — 2026-12-11

Wishlist §9 blockers (Shaakir 2026-12-11 18:24 GMT: "fix it if u can").
Status: code complete, automated tests passing (`php tests/parties-teammodes.php`, 74 checks).
Live Bedrock verification NOT DONE (needs Shaakir's Windows server + Bedrock client).

## 1. Parties

- Service: `src/Player/PartyService.php` — pure service over `parties.json`
  (created in the plugin data folder as `parties.json`; corrupt-file
  backup + clean-state recovery, same pattern as `ServerHistoryService`).
- Commands: `/party create|invite <player>|accept [leader]|decline [leader]|
  leave|kick <player>|disband|list|queue|unqueue` (`src/Commands/PartyCommand.php`),
  also reachable as `/practice party ...` (forwarded by `PracticeCommand`).
- Flows: create → invite → accept/decline; leader-only invite/kick/
  disband/queue; leader leaving promotes the longest-standing member;
  last member leaving disbands; accepting clears the player's other
  pending invites (they are now in a party).

### Plugin defaults (explicit design decisions, NOT wiki canon)

- **Party cap 5** — matches the 5v5 team size (`PartyService::MAX_MEMBERS`).
  A 6th member is refused at invite time, and again at accept time.
- **Invites expire after 60 seconds** (`INVITE_EXPIRY_SECONDS`); expired
  invites are pruned and cannot be accepted.
- **Parties queue UNRANKED only; ranked party queue is OFF.** Elo is
  per-player/per-kit and a party has no defined combined rating, so
  ranked play stays solo-only. A ranked party entry is refused by
  `MatchmakingQueue::enqueueParty`, not silently downgraded.

### Queue-as-party

- `src/Matchmaking/QueueEntry.php`: optional `partyId` + `memberUuids`
  (leader's uuid keys the entry; all members listed, leader included).
- `src/Matchmaking/MatchmakingQueue.php`: `enqueueParty`,
  `findPartyOpponent` (same kit, unranked, different party, **same
  member count** — equal teams only), `removeParty`, `getPartyEntry`,
  `isPartyQueued`. `findOpponent` (solo) never matches a party entry.
- The queue **never splits a party**: the entry is stored once and every
  member is marked queued. `remove(uuid)` on any member removes the
  whole party (this caught a real bug in testing: entries are keyed by
  the leader, so a non-leader member's removal now finds the party
  entry by membership first).
- `src/Practice/MatchManager.php`: new `createTeamMatch` (any team
  sizes ≥ 1, mode `unranked_team` by default).
- `src/Practice/PracticeMatchService.php`: new `queueParty(partyId,
  players)` — enqueues the party, pairs it with an equal-sized waiting
  party and starts the team match via new `startTeamMatch` (one arena
  slot, one snapshot + kit per player, teams on opposite sides with the
  same 2-block spawn spread as bot team battles); new
  `removePartyFromQueue` / `isPartyQueued` used by `/party leave|kick|
  disband|unqueue`. `leave()` and `cancelForQuit()` clear every party
  member's queued record, and a team match where everyone disconnects
  is a cancel (the duel `drawMatch` path settles exactly two players).
- Leaving / kicking / disbanding mid-queue removes the whole party
  from the queue cleanly — no member is left stranded queued.

## 2. Hall of Fame

- Service: `src/Factions/HallOfFameService.php` — reads
  `season-<n>-archive.json` files written by
  `ServerHistoryService::archiveSeason`, plus the live season's events
  and reputation when the caller passes them in. `hallOfFamePage()`
  returns a structured page; `formatPage()` returns chat lines for
  `/network history`. `ServerHistoryService` itself was NOT edited.
- Categories, each from fields that actually exist in the archives
  (`events[]` with type/actor/target/faction/detail, `reputation{}`,
  `season{}`):
  - **Most war score** — `faction_war_score` events; amount parsed
    from the detail suffix `(+N war score)` written by
    `FactionWarService::addScore`, summed per faction.
  - **Most KOTH captures** — `koth` events, counted per actor (player
    UUID or faction id, exactly as recorded).
  - **Most faction-war kills** — `faction_war_kill` + `kill` events,
    counted per faction field (actor fallback).
  - **Most AI war victories** — `ai_war_result` events, counted per
    actor (winning faction id).
  - **Highest reputation** — the archive `reputation` map, top scores.
- **OMITTED, recorded not invented: Top F Top / richest faction.**
  Season archives record NO faction wealth or balance, and the
  `faction_top_payout` / `faction_top_weekly_payout` events name no
  faction at all (actor `system`, generic detail). No richest-faction
  ranking can be derived without inventing data. The page carries this
  in its `omitted` list, shown in chat. Unblocking it needs season
  archives to record per-faction wealth (a `ServerHistoryService`
  change, out of scope here).
- Empty archives produce an empty page, never invented records.

## 3. Larger team modes

- Rules: `src/Bots/TeamSizeRules.php` — `ALLOWED_TEAM_SIZES = [5, 6]`,
  role rosters per size, `spawnOffset` (2-block centred spawn spread).
- `src/Bots/BotTeamMatchService.php`: `start(Player, difficulty,
  teamSize = 5)`; `beginMatch` builds rosters/spread from
  `TeamSizeRules` and stores `teamSize` on the match; victory message
  uses the size. `/practice team <difficulty> [5|6]`.
- **Shipped: 5v5 and 6v6.** 5v5 keeps the exact original rosters
  (4 ally bots + player vs 5 enemies). 6v6 adds an archer ally and a
  second attacker enemy; spawn spread spans −5..+5, inside the 25×25
  arena and clear of the gold spawn pads at z ±9.
- **10v10 NOT shipped for the bot arena.** Reasons: the bot arena
  (`PracticeArenaBuilder::buildPractice`) is a single 25×25 floor —
  ten fighters a side at 2-block spacing need spawn rows at z −9..+9,
  sitting on top of the gold spawn pads at z ±9 and packing 20
  combatants into one small arena; 19 bots ticking `BotCombatBrain` +
  bounded A* roughly doubles the per-tick bot cost of 5v5; and a real
  10v10 already exists as the temporary faction war
  (`startFactionWar`, open battlefield, not the bot arena).
  `TeamSizeRules::requireSupported(10)` throws with that reason, and
  `/practice team <difficulty> 10` reports it in-game.
- The arena allocator needed no change: `PracticeArenaAllocator`
  allocates one whole arena slot per match, not one slot per player,
  so slots already scale with team size — what scales is the in-arena
  spawn spread and the role rosters.

## Tests

`tests/parties-teammodes.php` — 74 checks, all passing
(`php tests/parties-teammodes.php`). Covers: party
create/invite/accept/decline/leave/kick/disband, invite expiry, cap 5
(6th refused), leader-leave promotion, persistence across reload,
queue-as-party togetherness, ranked refusal, equal-size-only pairing,
mid-queue removal clearing every member, solo-queue regression,
6v6 rosters + spawn spread, 10v10 refusal with reason, 6v6
`createTeamMatch` (6 per side), 1v1 duel regression, Hall of Fame
from real archive files (war score 150+50=200 ordering, KOTH, war
kills, AI war wins, reputation), the omitted F Top category, and the
empty-archives case. One real bug found and fixed by the tests:
`MatchmakingQueue::remove()` could not remove a non-leader party
member (entries are keyed by the leader).

Not covered here (needs a live server): `/party` and `/practice party`
in-game, `BotTeamMatchService::start` 6v6 spawning/fighting, and the
`/network history` Hall of Fame render — Axolotl server load test.

## Files created / changed

Created: `src/Player/PartyService.php`, `src/Commands/PartyCommand.php`,
`src/Bots/TeamSizeRules.php`, `src/Factions/HallOfFameService.php`,
`tests/parties-teammodes.php`, this doc.
Changed: `src/Matchmaking/QueueEntry.php` (optional party fields),
`src/Matchmaking/MatchmakingQueue.php` (party queue methods + solo
never matches a party), `src/Practice/MatchManager.php`
(`createTeamMatch`), `src/Practice/PracticeMatchService.php`
(`queueParty`, `startTeamMatch`, `removePartyFromQueue`,
`isPartyQueued`, party-aware `leave`/`cancelForQuit`),
`src/Bots/BotTeamMatchService.php` (teamSize parameter, rosters and
messages scale), `src/Commands/PracticeCommand.php` (`party`
forwarding, `team` size argument, updated usage/status text).
NOT changed (integrator owns): `Main.php`, `plugin.yml.build`
(no change needed — commands are code-registered like all others),
`tests/run.php`, `WISHLIST-CHECKLIST.md`,
`AUDIT-CHECKLIST-2026-12-11.md`, `ServerHistoryService.php`,
`FactionService.php`.

## Wiring for the integrator (exact snippets)

`Main.php` — properties + construction (place with the other
services, e.g. next to `practiceMatches` / `botTeamMatches`):

```php
private ?PartyService $parties = null;
private ?HallOfFameService $hallOfFame = null;

// in onEnable, with the other service construction:
$this->parties = new PartyService($this->getDataFolder() . "parties.json");
$this->hallOfFame = new HallOfFameService($this->getDataFolder());

// getters (nullable, chunk-2 style — commands null-check):
public function getPartyService() : ?PartyService{ return $this->parties; }
public function getHallOfFame() : ?HallOfFameService{ return $this->hallOfFame; }

// command registration, with the other commands:
$commandMap->register("originalnetwork", new PartyCommand($this));
```

Needed imports in `Main.php`: `Network\Core\Player\PartyService`,
`Network\Core\Factions\HallOfFameService`,
`Network\Core\Commands\PartyCommand`.

`/network history` hook — in `NetworkCommand.php`, inside the
existing `if($subcommand === "history")` block, after the event
lines (do NOT replace the existing history output):

```php
$hallOfFame = $this->plugin->getHallOfFame();
if($hallOfFame !== null){
    foreach($hallOfFame->formatPage($hallOfFame->hallOfFamePage(
        $this->plugin->getHistory()->getEvents(50),
        [] // live reputation: ServerHistoryService exposes reputation per player only; pass [] until a getReputationMap() exists
    )) as $line){
        $sender->sendMessage($line);
    }
}
```

`tests/run.php` — add one line with the other test includes:

```php
require_once __DIR__ . '/parties-teammodes.php';
```
