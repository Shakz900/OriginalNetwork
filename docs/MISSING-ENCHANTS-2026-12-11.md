# Missing Enchants — Blood Lust, Rot and Decay, Lucky — 2026-12-11

Status: **IMPLEMENTED** (pure systems + live wiring; no Bedrock live
verification yet — needs the Axolotl server load test).

Source: WISHLIST-CHECKLIST.md §9, Shaakir 2026-12-11 18:24 GMT ("fix it
if u can"). Prior status: `docs/ENCHANT-VERIFICATION-2026-12-11.md`
listed Blood Lust **NOT IMPLEMENTED** (blocked — the wiki Bleed deals
no damage, so its trigger could never fire), Rot and Decay **NOT
IMPLEMENTED** (no decay-block system, no corpse summons), and Lucky
**CANNOT VERIFY** (wiki text only: "more lucky in all Cosmic
situations").

**Every number in this document is a PLUGIN DESIGN DECISION.** The
wiki publishes no numbers for any of these three enchants (no
bleed-damage, decay, corpse, or luck numbers anywhere on the wiki
Enchanting page or in the cargo catalogue). Nothing below is wiki
canon. Where the wiki does publish a fact (trigger text, 7x7 area,
"up to 200% more"), it is quoted and labelled as wiki.

## 1. Bleed — the damage-over-time system Blood Lust needed

Wiki facts: Bleed (Ultimate, max 6, Axe): "Applies bleed stacks to
enemies that decrease their movement speed. Use in combination with
Devour and Blood Lust." The wiki Bleed applies Slowness only — it
deals **no damage**. That is why Blood Lust could never fire.

### Design decisions (PLUGIN DESIGN DECISION)

| Rule | Value |
|---|---|
| Damage | **0.5 HP per Bleed level per second** (L1 = 0.5 HP/s, L6 = 3 HP/s) |
| Duration | **5 seconds** (5 ticks) |
| Tick interval | **1 second** (matches the 20-tick passive task) |
| Stacking | **One instance per target.** Re-applying refreshes duration to the full 5s and raises the level to `max(existing, new)`. Multiple sources do **not** stack damage — the strongest bleed wins. A lower re-apply refreshes duration but does not lower the level. |
| Persistence | **Not tied to combat-tag state.** Bleed keeps ticking if the target leaves combat; it ends only on expiry or target death (`BleedService::remove()` on death, wired in `CosmicGSetProcListener::onEntityDeath`). |
| Slowness | Unchanged — the legacy `bleed` case in `CosmicCombatListener` still applies Slowness on proc (80 ticks). This service owns only the damage half. |

### Implementation

- `src/Enchantments/BleedService.php` — static entity-keyed state
  (player UUID, `npc:<id>` for NPCs — same scheme as
  `CosmicEnchantDispatcher::entityKey`). `apply()` / `isBleeding()` /
  `level()` / `tick($now)` (returns due damage events; never damages
  anything itself) / `remove()` / `reset()`. `apply()` also captures
  the attacker's Deep Bleed level for the Blood Lust heal multiplier.
- `CosmicCombatListener` (legacy `bleed` case): on a successful Bleed
  proc roll it now also calls `BleedService::apply()` with the victim
  key, level, time, attacker key, and the attacker's Deep Bleed level.
  The proc roll itself is unchanged (catalogue chance 0.10 + 0.02/level,
  7s cooldown).
- `CosmicEnchantmentPassiveTask::onRun()` (runs every 20 ticks = 1s):
  calls `BleedService::tick()` once, then applies each due event to
  the matching online player through `EntityDamageEvent` (CAUSE_MAGIC)
  so spawn protection / faction rules / cancellation all apply.
- `CosmicEnchantDispatcher::buildContext()` now passes real bleed
  state as `victimBleeding` into the combat context, and
  `CosmicEnchantEffectCalculator::conditionMatches("target_bleeding")`
  prefers it (falling back to the old Slowness proxy). Devour, Deep
  Bleed and Bloody Deep Wounds therefore key off real bleed now, not
  Slowness.

### Limitation

NPC bleed state is tracked (Devour / Blood Lust checks work for
NPCs), but the passive task can only damage online players — NPC
bleed damage has no live applier yet.

## 2. Blood Lust

Wiki (Legendary, max 6, Chestplate): "A chance to heal you whenever
an enemy player within 7x7 blocks is damaged by the Bleed enchantment."

### Design decisions (PLUGIN DESIGN DECISION)

| Rule | Value |
|---|---|
| Trigger | A bleed tick damages an **enemy of the wearer within 7 blocks** of the wearer (the wiki's 7x7 area). Fires from the bleed tick in the 1-second passive task — **not** from a weapon-proc roll and **not** on a hit. |
| The "chance" | Inherited from the Bleed proc itself. Once the target is bleeding, **every** bleed tick heals. There is no second roll (the catalogue chance for Blood Lust is 0 and the proc engine would never roll a passive enchant). |
| Heal | **1.0 HP per Blood Lust level per bleed tick** (L1 = 1 HP/s, L6 = 6 HP/s while a nearby enemy bleeds). |
| Deep Bleed synergy | Wiki (Deep Bleed): "heal allied players with Blood Lust for up to 200% more". Multiplier = `1 + min(2.0, 0.5 × Deep Bleed level on the bleeding source)`, i.e. up to **3x** at Deep Bleed VI. |
| Who heals | Every Blood Lust wearer within 7 blocks of the bleeding enemy heals, each at their own level. Same-faction members, allies and truces of the wearer never count as the bleeding "enemy". |
| Non-bleeding target | **Nothing.** No heal, no bonus damage. |

### Implementation

- `src/Enchantments/BloodLustRules.php` — pure numbers:
  `RADIUS = 7.0`, `HEAL_PER_LEVEL_PER_TICK = 1.0`,
  `healPerTick($bloodLustLevel, $deepBleedLevel)`.
- `CosmicEnchantmentPassiveTask`: after applying a bleed tick, it
  scans online players within 7 blocks of the victim, reads each
  one's worn `blood_lust` level, skips same-faction/allies/truces,
  and heals `BloodLustRules::healPerTick()`.
- Registry: `blood_lust` kind changed `heal_self` → `blood_lust`
  (new kind, added to `CosmicEnchantEffectRegistry::kinds()`). The
  dispatcher has no `blood_lust` case and returns 1.0 by default, so
  the old approximated "heal on hit vs bleeding target" can never
  double-apply — the passive-task tick is the only heal path.

## 3. Rot and Decay

Wiki (Mastery, max 10, Armor): "Decay the world around you,
increasingly damaging the health and durability of enemies standing
on decayed blocks. Also spawns Rotten Corpses that deal massive
durability damage to enemy players on contact."

### Design decisions (PLUGIN DESIGN DECISION)

| Rule | Value |
|---|---|
| Decay aura | Every **5 seconds** the wearer's surroundings decay out to radius **(3 + level)** blocks (L1 = 4, L10 = 13). Decayed ground lasts **30 seconds**, refreshed by each aura tick. |
| What a decayed block is | A **tracked world position** (`DecayService`), not a changed block type. Changing real blocks would grief claims and fight the claim system, and there is no second block authority (see `AGENTS.md`). The live tick renders decay with particles at the wearer's feet. |
| Enemy on decayed ground | **0.5 HP/s per level** magic damage + **1 durability/s per level** to every worn armor piece. Damage scales with level ("increasingly damaging"). |
| Rotten Corpse | On killing a player, a corpse is left at the victim's position. Lifetime **(20 + 2 × level) seconds** (L1 = 22s, L10 = 40s), radius **(3 + 0.5 × level)** blocks (L1 = 3.5, L10 = 8). Enemies inside take **0.5 HP/s** magic damage + **2 durability/s per level** to every worn armor piece ("massive durability damage"). Max **3 live corpses per wearer**; a 4th kill replaces the oldest. |
| What a corpse is | A **tracked decaying zone, not a spawned mob**. Spawning a mob would create a second summon authority next to `CosmicSummonService`, and a corpse mob would need AI, targeting and cleanup of its own. The live tick renders it with particles at the corpse position. |
| Targeting | Same-faction members, allies and truces are never targets of the aura or a corpse (same rule as Destruction). No proc roll on the kill — the kill itself is the trigger. |

### Implementation

- `src/Enchantments/RotAndDecayRules.php` — pure numbers (all values
  above as constants + pure maths helpers).
- `src/Enchantments/DecayService.php` — static state: decayed
  positions (`world:x:y:z` → level/owner/expiry) and corpses
  (owner/world/coords/level/expiry). `decayAround()` (disc, not cube),
  `spawnCorpse()` (max-3 cap, oldest replaced), `tickForPlayer()`
  (prunes expired entries; returns due damage events with the owner
  key so the caller can faction-filter).
- `CosmicEnchantmentPassiveTask`: refreshes the aura every 5s per
  wearer (silenced wearers skip, like Destruction) and applies
  `tickForPlayer()` damage to each player via `EntityDamageEvent`
  (CAUSE_MAGIC) + `CosmicEnchantDispatcher::damageArmor()`.
- `CosmicGSetProcListener::onEntityDeath`: after the on-kill procs,
  if the killer wears Rot and Decay, spawns the corpse at the victim's
  position and clears the victim's bleed state.
- Registry: `rot_and_decay` kind changed `effect_aoe` (wither) →
  `rot_decay` (new kind, added to `kinds()`). The old wither-AoE
  approximation is gone — the decay service is the only path.

## 4. Lucky

Wiki (Ultimate, max 10, Armor): "You will find yourself more lucky
in all Cosmic situations." No mechanic, no numbers.

### Design decisions (PLUGIN DESIGN DECISION)

| Rule | Value |
|---|---|
| Crate / lootbox rolls | Each reward whose weight is **≤ 15** (the rare tier in every crate table: totems, netherite, enchanted golden apples, keys) gets its weight multiplied by **(1 + 0.10 × Lucky level)**. Common rewards (money, XP, bulk items) keep their weight; the table is renormalised, so Lucky shifts real outcomes toward rare rewards. At L10 rare weights double (+100%). |
| Where the level comes from | The opener's **highest worn Lucky level** across armor pieces, read in `CrateService::open`. |
| XP | Unchanged: Lucky stays an `xp_bonus` enchant (+10% vanilla XP per level on kills/mining via `CosmicEnchantEffectCalculator::xpMultiplier`). |
| Envoy | **Not directly rolled.** There is no envoy loot-roll function in the plugin (EnvoyCommand is a timer; envoy chests drop crate keys). Lucky applies when those keys are opened. |
| LMS loot | Out of scope: `LmsService` has its own weighted pick for LMS rewards — a separate event-loot table, not a crate roll. |

### Implementation

- `src/Enchantments/LuckyRules.php` — pure: `weightMultiplier()`,
  `adjustedWeights()`, `levelFromArmor()`. `RARE_WEIGHT_MAX = 15`,
  `RARE_WEIGHT_BONUS_PER_LEVEL = 0.10`.
- `src/Economy/CrateCatalog::roll($crateId, $rng = null, $luckyLevel = 0)` —
  rare weights are scaled ×100 so the weighted pick stays integer-based
  (the `$rng` contract is ints in `[0, $max)`). With `$luckyLevel = 0`
  the roll is byte-identical to the old path.
- `src/Economy/CrateService::open()` — reads the opener's worn armor
  enchants and passes `LuckyRules::levelFromArmor()` into the roll.
  Applies to all three crate tables (space, cosmic, lootbox).

### Seeded proof (see `tests/enchants-missing.php`)

With a deterministic rng picking 55% through the range, the Cosmic
Crate's first reward is **netherite_ingot** without Lucky and
**diamond** with Lucky X — the same roll, shifted by the bonus.

## 5. Files changed / created

Created:

- `src/Enchantments/BleedService.php`
- `src/Enchantments/BloodLustRules.php`
- `src/Enchantments/RotAndDecayRules.php`
- `src/Enchantments/DecayService.php`
- `src/Enchantments/LuckyRules.php`
- `docs/MISSING-ENCHANTS-2026-12-11.md` (this file)
- `tests/enchants-missing.php` (91 checks, all passing)

Changed (all inside the enchantment/crate area):

- `src/Enchantments/CosmicEnchantEffectRegistry.php` — `blood_lust`
  kind `heal_self` → `blood_lust`; `rot_and_decay` kind `effect_aoe`
  → `rot_decay`; `lucky` note updated; both new kinds added to
  `kinds()`.
- `src/Enchantments/CosmicEnchantEffectCalculator.php` —
  `target_bleeding` now prefers real bleed state
  (`$ctx["victimBleeding"]`), Slowness fallback kept.
- `src/Enchantments/CosmicEnchantDispatcher.php` — `buildContext()`
  (both branches) passes `victimBleeding` from `BleedService`.
- `src/Enchantments/CosmicCombatListener.php` — legacy `bleed` case
  also applies the BleedService DoT (with the attacker's Deep Bleed
  level).
- `src/Enchantments/CosmicEnchantmentPassiveTask.php` — 1s bleed
  tick + Blood Lust heals + 5s Rot and Decay aura + decay/corpse
  damage (new `$rotDecayCooldowns` property).
- `src/Enchantments/CosmicGSetProcListener.php` — `onEntityDeath`
  spawns a Rotten Corpse for a Rot and Decay killer and clears the
  victim's bleed state.
- `src/Economy/CrateCatalog.php` — `roll()` takes `$luckyLevel`.
- `src/Economy/CrateService.php` — `open()` passes the opener's
  worn Lucky level into the roll.

NOT changed (integrator-owned): `Main.php`, `plugin.yml`,
`tests/run.php`, `tests/chunk2.php`, `WISHLIST-CHECKLIST.md`,
`AUDIT-CHECKLIST-2026-12-11.md`. No new service construction or tick
hook is needed in `Main.php`: the passive task is already scheduled
every 20 ticks (`Main.php:508`), the combat listener and G-set
listener are already registered, and all new state is static inside
the services (same pattern as `CosmicEnchantDispatcher`'s static
mark/silence/hex state). No `plugin.yml` change: no new commands.

## 6. Tests

`php tests/enchants-missing.php` — **91 checks, all passing**
(standalone; the full suite was not run, per instructions).
Covers: bleed damage numbers, 5s expiry, refresh/max-level rule,
no multi-source stacking, death cleanup; Blood Lust heal numbers,
Deep Bleed multiplier + cap, heal only via a bleed tick (nothing on
a non-bleeding target); Rot and Decay radii/durations/damage, 49-block
L1 aura disc, ground damage + expiry, corpse spawn/damage/radius/
3-cap/oldest-replaced/expiry; Lucky weight math, seeded roll shift
(netherite → diamond), crate/lootbox/unknown-crate behaviour;
registry kinds; regression on Boss Slayer, Planetary Deathbringer,
Death God, and the `target_bleeding` condition (real state + Slowness
fallback).

## 7. Still open / not live-verified

- No Bedrock live verification (needs the Axolotl server load test):
  bleed ticks dealing damage in real PvP, Blood Lust heals landing,
  decay aura + corpse damage in a real fight, crate opens with Lucky
  gear worn.
- NPC bleed damage has no live applier (state only; see §1).
- Envoy and LMS loot rolls are not Lucky-boosted (see §4) — needs a
  Shaakir decision if he wants them covered.
- `docs/ENCHANT-VERIFICATION-2026-12-11.md` still lists the old
  statuses for these three enchants; the integrator (or a verification
  pass) should update those rows to MATCH once the server load test
  confirms the live paths.
