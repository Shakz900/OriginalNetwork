# AI Physical Work — 2026-12-11 (chunk 2 follow-up)

Decision: Shaakir, 2026-12-11 18:24 GMT. The economy brain grows stockpiles
by tick; this pass makes the work genuine where a player can see it, and
keeps the cheap simulation honest where they cannot.

Code: `src/Factions/AiPhysicalService.php` (new), `src/Factions/AiProductionService.php`
(`craftItem()`, `recordGather()`/`gatherLog()`, `spendFunds()`),
`src/Bots/BotRole.php` (`ENGINEER`). Tests: `tests/ai-physical.php` (102 checks).

## 1. What is physical vs simulated, and why

PocketMine runs game logic on a single main thread (20 TPS = 50 ms per tick
for everything). 298 roster agents can never all physically act every tick.
The split follows the visible-AI / derp LOD pattern in
`docs/PERFORMANCE-2026-12-11.md` and `VisibleAiDirector`:

| Path | When | What happens | Cost |
|---|---|---|---|
| Physical | Agent is FULL tier: within 64 blocks of a real player (`VisibleAiDirector::FULL_ENTITY_DISTANCE`), in a visible fight/derp/event | The agent breaks a real outpost ore node. The block is validated and removed by `AiFactionDirector::minePhysicalNode()`; `AiPhysicalService::physicalGather()` then credits the production stockpile and writes a gather-history entry (item, amount, gatherer, time, location, kind=`physical`). | One block check + one JSON save, only for visible agents, staggered by think slot. |
| Simulated | Agent is CLIENT_ONLY or SIMULATED tier (far from every player) | The director's existing per-minute tick growth (`AiFactionDirector::tick()`), accounted through `AiPhysicalService::simulatedGather()` with kind=`simulated`. No blocks, no entities, no pathfinding. | ~0.001 ms per faction per minute (measured, chunk 2). |

A physical gather is refused — nothing credited, nothing recorded — when the
agent is not visible, the block was not actually broken, or the node index is
invalid. The two paths share the same stockpile and the same history shape,
so they are auditable apart: `AiProductionService::gatherLog()` carries the
`kind` field on every entry.

Two ledgers, one action: an outpost node feeds both the director stockpile
(building materials: wood/stone/iron/gold/diamonds, via the existing
`minePhysicalNode()` credit) and the production stockpile (ores, via
`physicalGather()`). That is a deliberate design choice — raw ore for the
economy brain, building material for the base — not hidden duplication.

## 2. Recipes (crafting)

Recipes live in `AiProductionService::RECIPES` (single authority, reused here):

| Recipe | Inputs | Output | Value |
|---|---|---|---|
| `smelt_iron` | iron_ore 4 | iron_ingot 4 | 40 |
| `smelt_gold` | gold_ore 4 | gold_ingot 4 | 80 |
| `cut_diamond` | diamond_ore 2 | diamond 2 | 200 |
| `forge_sword` | diamond 2, iron_ingot 2 | diamond_sword 1 | 500 |
| `forge_chestplate` | diamond 6, iron_ingot 2 | diamond_chestplate 1 | 900 |
| `forge_helmet` | diamond 4 | diamond_helmet 1 | 600 |
| `godset_piece` | diamond_chestplate 1, netherite_ingot 2, enchant_book_legendary 1 | godset_chestplate 1 | 15000 |
| `brew_potion` | nether_wart 1, gold_ingot 1 | strength_potion 2 | 120 |

`AiProductionService::craftItem($factionId, $recipeId, $count, $now)` pre-checks
the TOTAL inputs for all `$count` runs and the hourly rate-cap headroom
(12 runs/faction/hour, `MAX_RUNS_PER_HOUR`) before consuming anything, so a
failed craft is clean: nothing consumed, nothing produced, no history. Each
run goes through `produce()`, so every item keeps its unique production id
and full source history. `AiPhysicalService::craftBy()` routes a visible
agent's craft through the same path and stamps `craftedBy` on the result.

## 3. Base upgrades

Costs are in director stockpile resources (wood/stone/iron/gold/diamonds).
Each level costs level × the listed cost (level 2 costs 2× level 1).
`upgradeBase()` deducts from the balances the caller passes in and returns
the new balances; a failed purchase deducts nothing.

| Upgrade | Max level | Cost / level | Effect (and where it is consumed) |
|---|---|---|---|
| `reinforced_walls` | 3 | stone 60, iron 10 | +1 wall ring restored per regen pass per level. `AiPhysicalService::wallRings()` = 6 + level; consumed by `FactionCampaignService::updateVaultRegen()` (wiring below). |
| `sentry_garrison` | 2 | iron 40, gold 10 | +1 derp defender per level. `AiPhysicalService::derpDefendersWanted()` = `DerpRules::DEFENDERS_PER_DERP` (2) + level; consumed by `DerpService::updateVisibility()` (wiring below). |
| `workshop` | 2 | wood 50, stone 50, iron 20 | Engineers repair (1 + level)× as fast. Consumed by `AiPhysicalService::repairTick()`. |

Dropped, with reasons (per the brief: wire it or drop it and record why):

- **Faster power regen — dropped.** `FactionTerritoryService::regeneratePower()`
  only touches player factions from the database; AI roster power has no regen
  consumer, so the upgrade would be a number nothing reads.
- **Extra captain sentry — dropped.** `FactionCampaignService::spawnFactionSentries()`
  spawns exactly one captain sentry per base (enforced: "Expected one active
  faction captain sentry per base"). The `sentry_garrison` upgrade covers extra
  defenders through derps instead, which `DerpService` really spawns.

## 4. Recruitment rules + caps

- Roster cap: **30 members** (`AiPhysicalService::MAX_MEMBERS`, mirrors
  `factions.maximum-members` default 30 used by `FactionRecruitmentService`).
  Most factions start near it (map-build sizes 4–30), so recruitment mostly
  fills slots freed by losses — a full roster refuses with `roster_full`.
- Signing fee: **$200** per recruit, from the faction's production funds,
  refused when it would breach the **$5,000 essential reserve**
  (`AiProductionService::ESSENTIAL_RESERVE`).
- Recruitable roles: attacker, defender, archer, scout, **engineer**.
  Leader/officer are promotions via `assignRole()`, not signings; promoting
  to leader demotes the current leader to officer (exactly one leader).
- Recruit pool: the 50-name canonical agent pool
  (`AiPhysicalService::RECRUIT_NAMES`, same pool `FactionCampaignService`
  builds rosters from); the first name not already on the faction is picked.
  Recruits get a roster-shaped record (`id`, `name`, `role`, `skill`,
  `weapon`, `archetype`, `gear_tier`, `gear_xp`, `materials`,
  `crafted_items`, `books_crafted`, `recruited_at`).
- Persistence: recruits, removals and role overrides live in the
  `AiPhysicalService` JSON overlay (`ai_physical.json`); `effectiveRoster()`
  merges the overlay over the base roster from `faction_campaign.json`.
  The base roster file is never rewritten by this service.
- Member loss: causes `death`, `desertion`, `betrayal`, `kick`. The leader
  cannot be removed (promote a successor first) and a faction keeps a
  **2-member core** (`MIN_MEMBERS`). Every loss is recorded with cause +
  time (`removalRecord()`).
- Desertion: when loyalty < **30** (mirrors
  `MercenaryService::BETRAYAL_LOYALTY_LINE`) AND funds < $5,000, the
  lowest-skill non-leader member deserts (`desertionCheck()`). Loyalty
  starts at 70; the live layer adjusts it on war outcomes (wiring below).
- Betrayal: the trigger is the existing mercenary path —
  `MercenaryService::betrayalRoll()` in `Main::tickChunk2()` — which should
  call `removeMember(..., "betrayal")` for the defecting member (wiring
  below). Spy exposure is recorded the same way. No spy/mercenary API fires
  a roster-betrayal event today, so the call is wired at the existing
  betrayal branch, not invented.
- **All 20 factions are preserved.** Recruitment and loss only ever change
  members inside a faction; no code path here deletes a faction.

## 5. Engineer behaviour

`BotRole::ENGINEER` ("engineer") — distinct from the Engineer G-Set (player
gear). Engineers are counted from the effective roster in
`AiPhysicalService::engineerTick()`, which the director/minute tick calls:

- **Repair (real):** each engineer repairs 5 wall damage per tick
  (×(1 + workshop level)), costing stone 2 + iron 1 per 5 damage from the
  director stockpile. Repair reduces the recorded `wallDamage` (0–100,
  set by `damageWall()` when a base is hit in war/raid) and spends real
  resources; with no damage, no engineers, or no resources it is a no-op
  that spends nothing. The physical block restore itself is the existing
  `FactionCampaignService::updateVaultRegen()` pass (one faction/second).
- **Trap maintenance (real hook):** maintenance is due every 10 minutes
  (`trapMaintenanceDue()`); the live layer answers it with
  `DerpService::rebuild($factionId)`, which rebuilds the faction's derp
  (the real trap structure). `recordTrapMaintenance()` stamps the pass.
- **Cannon operation (queued, not faked):** `cannonStatus()` returns
  `queued` — `CannoningService` has no AI hook; `spawnCustomTnt()` requires
  a `Player` owner. The hook needed is an AI-facing fire method on
  `CannoningService` (see wiring below). Engineers never pretend to fire.

Engineer skin (live layer): reuse the tinkerer skin,
`BotMatchService::createRoleSkin(BotMatchService::ROLE_TINKERER)`, until a
dedicated engineer skin exists.

## 6. Wiring for the integrator (Main.php / director / derp — NOT applied here)

Construction in `Main::onEnable()`, next to the existing production service
(`$this->getDataFolder() . "ai_production.json"` is line ~396):

```php
$this->aiPhysical = new AiPhysicalService(
    $this->getDataFolder() . "ai_physical.json",
    $this->aiProduction
);
// + property: private ?AiPhysicalService $aiPhysical = null;
// + accessor: public function getAiPhysical() : ?AiPhysicalService{ return $this->aiPhysical; }
```

Director minute tick (`AiFactionDirector::tick()`, per faction, after the
brain goal is chosen): use the merged roster and run engineers + desertion.
The director currently iterates `$faction["members"]` from
`getFactionCampaign()->getFactions()`; the merged roster must replace it:

```php
$members = $this->plugin->getAiPhysical()?->effectiveRoster($id, $faction["members"]) ?? $faction["members"];
// Use $members (not $faction["members"]) for the worker/scout/builder counts,
// the skill average, and the gear-tier average in tick().
// Engineer role counts as a builder: add "engineer" to the builders list
// (in_array($role, ["leader","officer","defender","engineer"], true)).
// Then, once per minute per faction:
$physical = $this->plugin->getAiPhysical();
if($physical !== null){
    $eng = $physical->engineerTick($id, $members, $this->getStockpile($id), $now);
    // Apply $eng["resources"] back to the director stockpile (wood/stone/iron/gold/diamonds).
    if($eng["trapMaintenanceDue"]){
        $this->plugin->getDerps()?->rebuild($id); // DerpService accessor name TBD by integrator
        $physical->recordTrapMaintenance($id, $now);
    }
    $physical->desertionCheck($id, $faction["members"], $now);
}
```

Visible gather (live layer, wherever a FULL-tier agent acts — the derp /
visible-AI update): the agent's node is broken through the existing method,
then recorded here:

```php
$broken = $this->aiFactionDirector->minePhysicalNode($factionId, $expansionStep, $nodeIndex);
$entry = $this->aiPhysical->physicalGather(
    $factionId, $memberId, $nodeIndex,
    "outpost {$expansionStep} node {$nodeIndex}", $broken, $isVisible /* VisibleAiDirector tier === FULL */, time()
);
```

Wall rings — `FactionCampaignService::updateVaultRegen()`: replace the fixed
`$radii=[11,13,15,17,19,21];` with the upgraded count:

```php
$rings = $this->plugin->getAiPhysical()?->wallRings($f["id"]) ?? 6;
$radii = array_map(static fn(int $i): int => 11 + $i * 2, range(0, $rings - 1));
```

Derp defenders — `DerpService::updateVisibility()`, line ~403:

```php
$wantDefenders = min(
    $this->plugin->getAiPhysical()?->derpDefendersWanted($id) ?? DerpRules::DEFENDERS_PER_DERP,
    $budget
);
```

Loyalty — `AiFactionDirector::resolveWar()` / `resolveDraw()`: after the
existing XP awards, call
`$this->plugin->getAiPhysical()?->adjustLoyalty($winnerId, 5);` and
`$this->plugin->getAiPhysical()?->adjustLoyalty($loserId, -10);`.

Betrayal — `Main::tickChunk2()`, mercenary branch (the existing
`$result === "betrayed"` block): the defecting mercenary is a roster member
of `$contract["employer"]`; remove it with cause `betrayal`:

```php
// $contract["member_id"] is NOT a field today — the integrator must record
// which roster member the mercenary contract covers when the contract is
// created (MercenaryService), then:
// $this->aiPhysical?->removeMember((string)$contract["employer"], $memberId, "betrayal", $rosterMembers, $now);
```

Cannon hook needed (not implemented — `CannoningService` is outside this
piece): an AI-facing method such as
`CannoningService::fireAsFaction(string $factionId, string $type, Position $pos): ?PrimedTNT`
that does what `spawnCustomTnt()` does without a `Player` owner, so
`engineerTick()` can report cannon work as done instead of queued.

Wall damage input (not implemented — the war/raid code is outside this
piece): when a base takes raid/war damage, the caller should run
`$this->plugin->getAiPhysical()?->damageWall($defenderFactionId, $amount);`
so engineers have damage to repair. Until that call exists, `wallDamage`
stays 0 and repair is a no-op — by design, not by omission.
