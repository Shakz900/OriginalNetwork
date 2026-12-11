# Axolotl 5.51.3 API Compatibility Audit

**Gate ordered by Shaakir 2026-12-11 13:26 GMT. Audit AND fix — not audit-only.**
**Target:** Axolotl-PM 5.51.3 (PocketMine-MP API 5.x), PHP 8.4.28, Bedrock protocol 26.60.
**Status: COMPLETE — all P0/P1 findings fixed, tests re-run, plugin built and enabled on the real Axolotl 5.51.3 server. Committed locally 2026-12-11; NOT pushed (parent verifies and pushes).**

## Environment actually used (verified, not assumed)

| Item | Evidence |
|---|---|
| Axolotl source | `github.com/axolotl-pm/PocketMine-MP`, tag `5.51.3` (commit `155f720`), cloned to `/tmp/axolotl-5.51.3` |
| Axolotl server binary | `PocketMine-MP.phar` 5.51.3, downloaded from `github.com/axolotl-pm/PocketMine-MP/releases/download/5.51.3/PocketMine-MP.phar` (3,655,166 bytes, valid phar), extracted to `/tmp/axolotl-phar` — **this is the API source of truth** |
| PHP for the server | Official Axolotl PHP binary `PHP-8.4-Linux-x86_64-PM5.tar.gz` from `github.com/axolotl-pm/PHP-Binaries` release `pm5-php-8.4-latest` (24 Nov 2026). `/tmp/axolotl-server/bin/php7/bin/php -v` = **PHP 8.4.28 (cli) (ZTS, 64-bit)**, with `pmmpthread`, `chunkutils2`, `leveldb`, `yaml`, `igbinary`, `gmp`, `crypto`, `morton`, `encoding` loaded. One fix applied to its `php.ini`: the shipped `extension_dir` pointed at the build machine (`/home/runner/work/PHP-Binaries/...`); set to the local path so `opcache.so` loads. |
| System PHP (this VM) | PHP 8.3.6 — **not** the target; used only for the first lint sweep. All target checks below ran on the 8.4.28 binary. |
| PHPStan | 2.4.0 (`/tmp/phpstan.phar`), level 5, `phpVersion: 80400`, config `phpstan.neon` in the repo root (dev-only, not packaged in the PHAR). Scan dirs: `/tmp/axolotl-phar/src`, `/tmp/axolotl-phar/generated`, `/tmp/axolotl-phar/vendor`. |
| Composer dev deps | Installed with the 8.4.28 binary: PHPUnit 11.5.58, nikic/php-parser 5.x (`vendor/`, gitignored, never packaged). |
| Axolotl API deps | `composer install` in the cloned source (16M vendor) — used only as a cross-check. |

## Method note — the generated-classes trap

`VanillaBlocks`, `VanillaItems` and `VanillaEffects` are **build-time generated
classes** in Axolotl 5.51.3: they live in `generated/` inside the built phar and
do NOT exist in the source tree (`src/block/VanillaBlocksInputs.php` etc. are
inputs, not the classes). A PHPStan scan of the git clone alone reports ~900
false "unknown class" errors for them. The first scan (1,346 errors) was
discarded as invalid for that reason; the authoritative scan uses the extracted
phar (409 errors, of which 39 are unknown-class and the rest are real).

## Test evidence

| Check | Result |
|---|---|
| `php -l` every file (297 files), PHP 8.3.6 | 0 errors |
| `php -l` every file (297 files), **PHP 8.4.28** | **0 errors** (final run, after all fixes) |
| `tests/run.php`, PHP 8.4.28 | **PASS** (final line "ALL PRACTICE, BOT AND ENCHANTMENT DOMAIN TESTS PASSED") |
| PHPUnit `tests/unit`, PHP 8.4.28, before fixes | 29 tests, **1 failure** — `BotPathfinderTest::testObstructedGoalFallsBackToClosestReachableWaypoint` (see F0) |
| PHPUnit `tests/unit`, PHP 8.4.28, final | **OK (29 tests, 113 assertions)** |
| PHPStan level 5 vs phar, first valid run | **409 errors** (see findings) |
| PHPStan level 5 vs phar, final run | **272 errors, 0 undefined/unknown-class** — all remaining are level-5 strictness noise (see §Remaining PHPStan level-5 noise); every P0/P1 API error is gone |
| Server load test on Axolotl 5.51.3 | **PASSED** — plugin built, enabled, ticked clean for several minutes, console smoke tests clean (see §Server load test) |

## Findings

Severity: **P0** = fatal/crash on the target (must fix for the gate) · **P1** =
wrong behaviour at runtime (must fix) · **P2** = latent / code-quality (fix if
real, record otherwise).

### F0 — P1 — `BotPathfinder::findPath` force-added an unwalkable goal (pre-existing logic bug, found by the unit suite)

- **File:** `src/Bots/BotPathfinder.php`
- **What:** `findPath()` inserted the goal into the walkable map when it was
  not there, so an obstructed goal ([3,0,0] outside a 0..2 grid) was treated
  as reachable and returned in the path. The method's own comment and its
  `bestNode` fallback say obstructed goals must fall back to the closest
  reachable node.
- **Fix:** removed the goal force-add (the start force-add stays — a bot's own
  position is always a valid node). Verified against both suites: the unit
  test now passes and `tests/run.php`'s unreachable-goal check
  (`[9,0,0]` → last node `[4,0,0]`) still passes.
- **Evidence:** PHPUnit 29/29 OK after the fix; `tests/run.php` still passes.

### F1 — P0 — `pocketmine\utils\UUID` / `pocketmine\utils\Uuid` do not exist in Axolotl 5.51.3

- **Files:** `src/Commands/SoloCommand.php` (3), `src/Economy/AuctionHouseService.php` (3),
  `src/Economy/EscrowService.php` (1), `src/Enchantments/CosmicSummonService.php` (1),
  `src/Factions/FactionDiplomacyService.php` (1), `src/Player/DailyChallengeService.php` (1),
  `src/Player/FallenHeroService.php` (1), `src/Practice/PracticeMatchService.php` (1),
  `src/Practice/DuelService.php` (2). Also 5 sites pass a raw string to
  `Server::getPlayerByUUID()` (`src/Events/LmsService.php` ×2,
  `src/Factions/FactionOutpostService.php`, `src/UI/ScoreboardService.php`, +1 more).
- **API fact:** `Server::getPlayerByUUID(Ramsey\Uuid\UuidInterface $uuid)` —
  the server itself uses `Ramsey\Uuid\UuidInterface` (`src/player/Player.php`
  imports it). There is no `pocketmine\utils\UUID`/`Uuid` class in the phar.
- **Fix:** replace every `pocketmine\utils\UUID::fromString()` /
  `pocketmine\utils\Uuid::fromString()` with `Ramsey\Uuid\Uuid::fromString()`
  (already the correct pattern in `src/Factions/FactionRecruitmentService.php`),
  and wrap raw-string arguments in `Uuid::fromString()`.
- **Status:** FIXED. Every site converted; verified by PHPStan (no `pocketmine\utils\UUID` references remain) and by the final test runs.

### F2 — P0 — `pocketmine\event\player\PlayerTeleportEvent` removed; no teleport cause exists

- **File:** `src/Factions/DerpListener.php` (ender-pearl block for derps).
- **API fact:** Axolotl 5.51.3 has only `pocketmine\event\entity\EntityTeleportEvent`
  (`Entity $entity, Position $from, Position $to`, cancellable, **no cause**).
  `Entity::teleport()` / `Player::teleport()` fire it for every teleport.
  `EnderPearl::onHit()` calls `$owner->teleport($hitVector)` in the same tick
  that `ProjectileHitEvent` fires (verified in `src/entity/projectile/Projectile.php`
  lines ~219–233: `$ev->call(); $this->onHit($ev);`).
- **Fix:** listen to `ProjectileHitEvent` (base class; concrete events are
  `ProjectileHitBlockEvent` / `ProjectileHitEntityEvent`) and record, for an
  EnderPearl owned by a player, the hit vector + time. In `EntityTeleportEvent`,
  treat a teleport as a pearl teleport only when the same player's pearl hit
  within the last 1.0s and the destination is within 2 blocks of the recorded
  hit vector — then apply `DerpRules::pearlBlocked()` exactly as before.
  This is precise (no warp false positives: a warp would have to land exactly
  where a pearl hit within 1s), and keeps the anti-escape feature intact.
- **Status:** FIXED. Rewrote `DerpListener.php`: `onPearlHit(ProjectileHitEvent)`
  records the hit vector + `microtime(true)` per player uuid; `onTeleport(EntityTeleportEvent)`
  matches only when the same player's pearl hit within 1.0s AND the destination is
  within 2 blocks of the recorded hit vector, then applies `DerpRules::pearlBlocked()`
  exactly as before. Verified: `php -l` clean, PHPStan clean for the file, and the
  plugin enables on the real server (derp systems load; pearl behaviour itself needs
  a Bedrock client to observe — recorded as unverified in-game, not as passing).

### F3 — P0 — `pocketmine\event\player\PlayerInteractEntityEvent` renamed

- **Files:** `src/Player/PlayerListener.php`, `src/Player/ChallengeListener.php`
  (plus a comment in `src/NPC/SpawnNpcService.php`).
- **API fact:** the event is now `pocketmine\event\player\PlayerEntityInteractEvent`
  (`Player`, `Entity`, `Vector3 $clickPos`; `getEntity()`, `getPlayer()`,
  `getClickPosition()`). There is **no `getItem()`** — neither listener uses it
  (both use `getEntity()`/`getPlayer()` only; ChallengeListener reads the held
  item from the player's inventory), so a straight rename is behaviour-identical.
- **Status:** FIXED in `PlayerListener.php` and `ChallengeListener.php` (event class renamed; comment updated in `SpawnNpcService.php`).

### F4 — P0 — `pocketmine\event\inventory\InventoryPickupItemEvent` removed

- **File:** `src/Player/FilterService.php` (`onInventoryPickup`, the /filter
  enforcement point).
- **API fact:** replaced by `pocketmine\event\entity\EntityItemPickupEvent`
  (`Entity $collector, Entity $origin, Item $item, ?Inventory $inventory`):
  `getEntity()` is the collector, `getItem()` returns the `Item` directly
  (not an `ItemEntity`), `getInventory()` is nullable.
- **Fix:** listen to `EntityItemPickupEvent`; collector is `$event->getEntity()`
  (must be a `Player`); item is `$event->getItem()`; cancel to leave the item
  on the ground, exactly as before.
- **Status:** FIXED in `FilterService.php` (docblock updated to the new event).

### F5 — P0 — `pocketmine\entity\Spider` / `Skeleton` (and Creeper/Blaze/IronGolem) do not exist

- **File:** `src/Factions/FactionOutpostService.php:385-386`
  (`new Spider($loc)` / `new Skeleton($loc)` in `spawnTieredMonsterWave`) —
  direct instantiation of non-existent classes = fatal `Error` at runtime.
- **API fact:** Axolotl 5.51.3's `EntityFactory` registers only
  AreaEffectCloud, Arrow, Egg, EndCrystal, EnderPearl, ExperienceBottle,
  ExperienceOrb, FallingBlock, IceBomb, ItemEntity, Painting, PrimedTNT,
  Snowball, SplashPotion, Trident, Squid, Villager, **Zombie**, Human.
  No Skeleton, Spider, Creeper, Blaze, IronGolem or any other hostile mob.
- **Fix:** spawn `Zombie` for every wave type (the wave's health and its
  `§cOutpost <Type> (HP)` name tag are kept, so the wave still spawns, still
  fights, still caps at 4 alive). The wiki monster *type* is preserved in the
  name tag; the body is a zombie because the server ships no other hostile
  mob class. Recorded honestly — the wave feature is NOT removed.
- **Note:** `src/Enchantments/CosmicSummonService.php::resolveMobClass()` was
  already defensive (`class_exists` checks, falls back to a Human guardian),
  so skeleton/spider/creeper/blaze/iron-golem summons degrade to Human
  guardians on this fork by design. No code change needed there; behaviour
  recorded here.
- **Status:** FIXED (outpost waves) — `FactionOutpostService.php:385-386` now spawns `Zombie` for every wave type, keeping the wiki type in the name tag and spec health; unused Skeleton/Spider imports removed. Only Spider/Skeleton direct instantiations in all of `src/` were the outpost ones (verified by grep).

### F6 — P0 — `VanillaEffects::GLOWING()` does not exist (no Glowing effect in Axolotl/Bedrock)

- **Files:** `src/Bots/BotTeamMatchService.php:899` (Ranger set "marks" enemies),
  `src/Factions/FactionDiplomacyService.php:385,394,417` (focus highlight),
  `src/Gear/CosmicArmorSetService.php:293` (Ranger set).
- **API fact:** the generated `VanillaEffects` has no `GLOWING`, and there is
  no Glowing effect class in `src/entity/effect/` at all. Bedrock has no
  outline/glow status effect.
- **Fix:** replace the effect with a Bedrock-visible marker that preserves the
  intent ("you can see the marked target"): a red `DustParticle` burst above
  the target's head — re-applied every 5s by the existing focus tick
  (`FactionFocusTask` → `applyFocusHighlight()`), and one burst on Ranger-set
  procs alongside the existing Slowness. Particles are transient, so
  `clearHighlightUuid()` drops the (now meaningless) effect-removal and keeps
  the bookkeeping. The mark's duration/coverage semantics are unchanged.
- **Status:** FIXED — `FactionDiplomacyService::applyFocusHighlight()` now calls new `markTarget(Player)` (3 red dust particles at head height, re-applied every 5s by `FactionFocusTask`); Ranger-set one-shots in `BotTeamMatchService.php:899` and `Gear/CosmicArmorSetService.php:293` spawn one red dust burst at the target alongside the existing Slowness.

### F7 — P0 — `VanillaItems::ENDER_EYE()` does not exist

- **Files:** `src/Enchantments/CosmicEnchantItemCodec.php:597,1519,1717`
  (Enchantment Orb, Item Mod, Titan Attribute Booster — all wiki Ender-Eye icons).
- **API fact:** no `EnderEye` class in `src/item/`, no `ENDER_EYE` in the
  generated registry (only `ENDER_PEARL`, `SPIDER_EYE`, `FERMENTED_SPIDER_EYE`).
- **Fix:** base item becomes `VanillaItems::ENDER_PEARL()` (closest visual, same
  ender family). Identification of these items is by NBT utility strings, not
  type id, so behaviour is unchanged; only the base icon changes (eye → pearl).
  Custom names and lore are untouched.
- **Status:** FIXED — base item is `VanillaItems::ENDER_PEARL()` in `CosmicEnchantItemCodec.php:597,1519,1717`.

### F8 — P0 — `VanillaItems::COOKED_BEEF()` does not exist

- **Files:** `src/Commands/KitCommand.php:49`, `src/Economy/ShopCatalog.php:115`,
  `src/Player/KitService.php:249`.
- **API fact:** the generated registry has `STEAK()` (cooked beef's in-game name
  is "Steak") and `RAW_BEEF()`, but no `COOKED_BEEF()`.
- **Fix:** `VanillaItems::STEAK()` — same item, correct name.
- **Status:** FIXED in `KitCommand.php:49`, `ShopCatalog.php:115`, `KitService.php:249`.

### F9 — P1 — `PlayerInteractEvent::RIGHT_CLICK_AIR` constant removed

- **Files:** `src/Enchantments/CosmicTrinketListener.php:43`,
  `src/Enchantments/RescueUtilityListener.php:22`,
  `src/Factions/ChunkBusterListener.php:26`.
- **API fact:** `PlayerInteractEvent` in 5.51.3 defines only
  `LEFT_CLICK_BLOCK = 0` and `RIGHT_CLICK_BLOCK = 1`. Right-clicking air with
  an item no longer fires this event at all — it fires `PlayerItemUseEvent`.
- **Fix:** move the air-use handling to `PlayerItemUseEvent` handlers in the
  same listeners (vouchers redeem on air-click, trinkets activate on air-click,
  chunk busters queue from the player's chunk on air-click), keeping the
  block-click handling on `PlayerInteractEvent::RIGHT_CLICK_BLOCK` exactly as
  before. No feature is dropped: the lore promise "Right-click to redeem" now
  works in air again, via the event the server actually fires.
- **Status:** FIXED. `CosmicTrinketListener` now has `onTrinketUse` (block, cancels + `setUseItem(false)`) and `onTrinketUseAir` (`PlayerItemUseEvent`, cancels only) sharing a private `handleUse(Player, Item, Closure $preventUse)` — soul-pearl/escapist-pearl paths still do NOT cancel so the vanilla throw proceeds. `RescueUtilityListener` gained `onUseRescueUtilityAir` (voucher redeem only; rescue charges still need a block). `ChunkBusterListener` gained `onUseAir` (player's chunk) with the queue/consume tail shared via `useBuster()`. `PlayerItemUseEvent` verified in the phar: `getItem()`, cancellable, no `setUseItem`.

### F10 — P1 — `BossEventPacket` fields changed (bedrock-protocol 64)

- **File:** `src/UI/ScoreboardService.php:368-386`.
- **API fact:** `BossEventPacket` now has `$bossActorUniqueId` (int),
  `$eventType`, `$healthPercent`, `$title`, `$filteredTitle`,
  `$color` (`BossBarColor` enum: PINK/BLUE/RED/GREEN/YELLOW/PURPLE/REBECCA_PURPLE/WHITE),
  `$overlay` (`BossBarOverlay` enum: PROGRESS/NOTCHED_6/10/12/20). There is no
  `$playerActorUniqueId` or `$darkenScreen`, and `$color`/`$overlay` no longer
  accept ints. Factory methods exist: `show()`, `hide()`, `registerPlayer()`,
  `unregisterPlayer()`, `healthPercent()`, `title()`, `properties()`.
- **Fix:** rewrite the boss-bar send to use the factory methods (or the enum
  fields + `bossActorUniqueId`), preserving the same bar behaviour.
- **Status:** FIXED in `ScoreboardService.php` — first show uses `BossEventPacket::show($actorId, $title, $percent, BossBarColor::PINK, BossBarOverlay::PROGRESS)` (preserves old colours PINK=0, PROGRESS=0), updates use `healthPercent()` / `title()`, hide uses `BossEventPacket::hide($actorId)`.

### F11 — P1 — `SetDisplayObjectivePacket` no longer uses `ScoreboardSlot` / `ScoreboardSortOrder`

- **File:** `src/UI/ScoreboardService.php:186,190`.
- **API fact:** `pocketmine\network\mcpe\protocol\types\ScoreboardSlot` and
  `ScoreboardSortOrder` do not exist. `SetDisplayObjectivePacket::create(string $displaySlot, string $objectiveName, string $displayName, string $criteriaName, int $sortOrder)`
  uses string slots (`DISPLAY_SLOT_LIST/SIDEBAR/BELOW_NAME`) and int sort orders
  (`SORT_ORDER_ASCENDING = 0`, `SORT_ORDER_DESCENDING = 1`).
- **Fix:** `SetDisplayObjectivePacket::DISPLAY_SLOT_SIDEBAR` and
  `SetDisplayObjectivePacket::SORT_ORDER_DESCENDING`.
- **Status:** FIXED in `ScoreboardService.php:186,190`.

### F12 — P1 — `Item::getDamage()` / `setDamage()` are not on `Item` (they are on `Durable`)

- **Files:** `src/Player/FixService.php:50,147,154`,
  `src/Player/InventoryPetListener.php:91,94`.
- **API fact:** `pocketmine\item\Durable` defines `getDamage(): int` /
  `setDamage(int): Item`. Plain `Item` has no such methods.
- **Fix:** guard with `$item instanceof Durable` and call the methods on the
  `Durable` type (the pattern `CosmicEnchantDispatcher` already uses).
- **Status:** FIXED in `FixService.php` (price + both repair loops check `instanceof Durable` directly) and `InventoryPetListener.php` "repair_all" (guards + `use pocketmine\item\Durable`).

### F13 — P1 — `Living::setMaxHealth()` takes `int`, call sites pass `float`

- **Files (12):** `src/Enchantments/CosmicEnchantmentPassiveTask.php:43`,
  `src/Events/LmsService.php:290,329`,
  `src/Factions/FactionCampaignService.php:331,416,2002,3095,3175,3808`,
  `src/Player/FallenHeroService.php:96`, plus 2 more in the same files.
- **API fact:** `Living::setMaxHealth(int $amount)` — `$this->healthAttr->setMaxValue($amount)`.
  PHP coerces float→int only in non-strict mode; these files declare
  `strict_types=1`, so a float argument is a `TypeError` at runtime.
  (This is also why the Godly Overload III = 44 HP anchor must be passed as
  the int `44`, not `44.0`.)
- **Fix:** cast to `(int)` at each call site.
- **Status:** FIXED at all 12 sites with `(int)round(...)` for float expressions and int literals for `.0` constants (`CosmicEnchantmentPassiveTask.php:43`, `LmsService.php:290,329`, `FactionCampaignService.php:331,416,2002,3095,3175,3808`, `FallenHeroService.php:96`, `EndMobSpawnerService.php:128`, `EndService.php:445`).

### F14 — P1 — `PrimedTNT` constructor takes `(Location, ?CompoundTag)`, call sites pass `(Location, Player)`

- **Files:** `src/Factions/CannoningService.php:146,156`.
- **API fact:** `PrimedTNT` has no own constructor; `Entity::__construct(Location $location, ?CompoundTag $nbt = null)`.
  (Verified against the server's own usage: `new PrimedTNT(Location::fromObject(...))` in `src/block/TNT.php`.)
- **Fix:** drop the `Player` argument — the owner is already tracked by name
  in `CannoningService::$tracked[$tnt->getId()]["owner"]`, so no attribution
  is lost.
- **Status:** FIXED in `CannoningService.php:146,156`.

### F15 — P1 — `SignText` constructor signature changed

- **File:** `src/Factions/FactionCampaignService.php:1801`.
- **API fact:** `SignText::__construct(?array $lines = null, ?Color $baseColor = null, bool $glowing = false)` —
  at most 3 parameters, lines as an array, base colour as a `Color`, glowing as
  a bool. The call site passes 4 strings.
- **Fix:** rewrite the call to the new signature with the same text/colour.
- **Status:** FIXED in `FactionCampaignService.php:1801` — now `new SignText([$line1, $line2, "", ""])`.

### F16 — P1 — `Arrow` constructor requires `$critical` (no default)

- **File:** `src/Bots/BotTeamMatchService.php:815` — `new Arrow($location, $bot)`
  (2 args); `Arrow::__construct(Location, ?Entity, bool $critical, ?CompoundTag $nbt = null)`.
- **Fix:** pass `false` for `$critical`, matching every other call site in the
  codebase (`FactionCampaignService`, `DerpService`).
- **Status:** FIXED in `BotTeamMatchService.php:815`.

### F17 — P2 — RESOLVED, no code change — state keys read but never written (all writes exist)

PHPStan level-5 reports several array offsets that "do not exist" on the
shapes it infers. Each candidate was checked by grep for writes:

- `temporaryFactionWar`, `focusCalledFor`, `nextPlayerHeal`, `allyName`
  (BotTeamMatchService): all four are written at line 144 (the faction-war
  match start) and `focusCalledFor`/`nextPlayerHeal` also at 216–217 (the
  regular match start). PHPStan infers the shape from the regular-match
  literal, which legitimately lacks `temporaryFactionWar`/`allyName` — a
  regular match must NOT be a faction war. The `??` reads are the correct
  guard for the two match shapes.
- `is_war`, `siege` (FactionCampaignService): both written at 3823–3824 in
  the skirmish-start array; reads use `??`.
- `retreating`: written at 3817 (`"retreating"=>false` in unit init) and
  4121/4136; reads use `??false`.
- `expires` / `power` / `updated_at` / `tnt`: always exist; the `??` reads
  are harmless defensive code.

**No read was deleted and no write was added** — every key has a real write
on the path that needs it, and the `??` guards are correct for the alternate
shape. PHPStan cannot see the union shape, hence the reports. Recorded as
analyser noise, not a bug.

### F18 — P0 — Item JSON persistence removed entirely in 5.51.3 (`ItemCodec` broken on both ends)

- **File:** `src/Economy/ItemCodec.php` (used by Auction House listings, player vaults, expired-listing returns — every persisted item in the plugin).
- **API fact:** `Item::jsonSerialize()` now **throws `LogicException`**
  ("json_encode()ing Item instances is no longer supported"), and
  `Item::jsonDeserialize()` does not exist anywhere in the phar. The only
  supported persistence forms are NBT (`Item::nbtSerialize()` /
  `Item::nbtDeserialize(CompoundTag)`), plus `Item::legacyJsonDeserialize(array)`
  which exists solely to read old JSON data.
- **Fix:** `encode()` now writes the NBT form base64-encoded
  (`["format" => "nbt_b64", "nbt_b64" => base64_encode((new LittleEndianNbtSerializer())->write(new TreeRoot($item->nbtSerialize())))]`);
  `decode()` reads the NBT form, and falls back to `Item::legacyJsonDeserialize()`
  for entries written by the old JSON form — so existing Auction House listings
  and vaults keep working. Corrupt entries still decode to null and are skipped.
- **Status:** FIXED. Verified in-server: the onEnable smoke test logs
  "Cosmic G-set, Holy White Scroll and item codec smoke tests passed."

### F19 — P0 — `VanillaItems::TNT()` / `VanillaItems::TRIPWIRE_HOOK()` do not exist

- **Files:** `src/Commands/QuestCommand.php:191` (TNT ×64 quest reward),
  `src/Player/KitService.php:252` (kit TNT), `src/Economy/CrateService.php:32` (Space Key).
- **API fact:** TNT and tripwire hook exist as **blocks** only
  (`VanillaBlocks::TNT()`, `VanillaBlocks::TRIPWIRE_HOOK()`); there is no
  item-form factory for either.
- **Fix:** `VanillaBlocks::TNT()->asItem()` / `VanillaBlocks::TRIPWIRE_HOOK()->asItem()`
  (same pattern the codebase already uses for ender chests and wool).
- **Status:** FIXED.

### F20 — P1 — `Player::addXp()` / `addXpLevels()` / `getXpLevel()` do not exist

- **Files:** `src/Commands/SoloCommand.php:226,240`, `src/Player/OnboardingService.php:184`,
  `src/UI/ScoreboardService.php:264`.
- **API fact:** XP lives on `pocketmine\entity\ExperienceManager`
  (`Human::getXpManager()`): `addXp(int)`, `addXpLevels(int)`,
  `getXpLevel()`.
- **Fix:** all call sites now go through `$player->getXpManager()->...`.
  The test stub (`tests/stubs/PocketMinePlayerStub.php`) was updated to mirror
  the real API: a stub `ExperienceManager` backed by the stub Player's
  `$xpLevels`, and `Player::getXpManager()`; the stub's old `addXpLevels()`
  (which mirrored the removed API) was deleted. No production test calls it
  directly — verified by grep.
- **Status:** FIXED. `tests/run.php` failed on this exact line before the stub
  update (`Call to undefined method Player::getXpManager()` in `OnboardingService::completeStep`)
  and passes after it.

### F21 — P1 — `CommandSender::isOp()` does not exist

- **File:** `src/Commands/CannonCommand.php:36` (`/cannon give`, operator-only).
- **API fact:** only `Server::isOp(string $name)` exists.
- **Fix:** `$sender instanceof Player && !$sender->getServer()->isOp($sender->getName())`
  — console is implicitly an operator, as before.
- **Status:** FIXED.

### F22 — P0 — `VanillaItems::PLAYER_HEAD()` / `VanillaBlocks::PLAYER_HEAD()` do not exist (head drops were dead code)

- **Files:** `src/Enchantments/CosmicEnchantDispatcher.php:747-748` (Headless
  enchantment head drop — guarded by `method_exists(VanillaItems::class, "PLAYER_HEAD")`,
  so it silently never dropped), `src/Player/ChallengeListener.php:196-200`
  (daily-challenge head-pickup counter — same dead guard),
  `src/Enchantments/CosmicEnchantItemCodec.php:1578` (mask base item — fatal).
- **API fact:** player heads are `VanillaBlocks::MOB_HEAD()` with
  `MobHeadType::PLAYER` (`src/block/utils/MobHeadType.php` has a `PLAYER` case;
  `MobHead::setMobHeadType()` returns `self`).
- **Fix:** all three sites now use
  `VanillaBlocks::MOB_HEAD()->setMobHeadType(MobHeadType::PLAYER)->asItem()`.
  The Headless drop and the head-pickup counter work again (they were
  silently dead, not just uncompilable); the mask base item is the same
  player-head item as before.
- **Status:** FIXED.

### F23 — P1 — `BlockPlaceEvent::getBlock()` does not exist

- **File:** `src/Factions/FactionStrongholdService.php:262` (barricade durability).
- **API fact:** `BlockPlaceEvent` has `getTransaction(): BlockTransaction`
  (whose `getBlocks()` yields `[$x, $y, $z, $block]` tuples) and
  `getBlockAgainst()` / `getItem()`, but no `getBlock()`.
- **Fix:** iterate the transaction blocks and apply the barricade check to
  each (correct for multi-block placements such as doors/beds, where the old
  single-block call would have missed blocks).
- **Status:** FIXED.

### F24 — P1 — `PlayerExperienceChangeEvent` is level/progress based, not XP-points based

- **File:** `src/Player/ChallengeListener.php` (`onExperienceChange`).
- **API fact:** the event extends `EntityEvent` (not `PlayerEvent`): there is
  no `getPlayer()`, `getOldExperience()`, `getNewExperience()` or
  `setNewExperience()`. It has `getEntity(): Human`, `getOldLevel()`,
  `getNewLevel(): ?int`, `getOldProgress()`, `getNewProgress(): ?float`,
  `setNewLevel()`, `setNewProgress()`.
- **Fix:** rewritten on the level API — gain = new level − old level, XP
  boosters double the level gain via `setNewLevel()`, player from
  `getEntity()` with an `instanceof Player` check. The old handler was dead
  code (its `method_exists` guards returned early on every XP gain), so this
  also restores the XP-quest feature.
- **Status:** FIXED.

### F25 — P1 — `EntityItemPickupEvent::getItem()->getItem()` double-unwrap (leftover from the F4 migration)

- **Files:** `src/Player/ChallengeListener.php:199`,
  `src/Player/InventoryPetListener.php:145` (autosell).
- **API fact:** `EntityItemPickupEvent::getItem()` already returns the `Item`
  directly; `Item` has no `getItem()`.
- **Fix:** use `$event->getItem()` directly at both sites.
- **Status:** FIXED.

### F26 — P1 — `Item::flagForDespawn()` does not exist (it is an `ItemEntity` method)

- **File:** `src/Player/InventoryPetListener.php:154` (autosell despawn).
- **API fact:** `flagForDespawn()` lives on `pocketmine\entity\object\ItemEntity`;
  the event exposes the entity as `getOrigin()`.
- **Fix:** `$origin = $event->getOrigin(); if($origin instanceof ItemEntity){ $origin->flagForDespawn(); }`.
- **Status:** FIXED.

### F27 — P0 — `VanillaEffects::DAMAGE_RESISTANCE()` does not exist

- **File:** `src/Player/InventoryPetListener.php:81,87` (pet damage-reduction / knockback-immunity effects).
- **API fact:** the effect is `VanillaEffects::RESISTANCE()` (confirmed in the generated registry).
- **Fix:** `RESISTANCE()` at both sites.
- **Status:** FIXED.

### F28 — P1 — Scoreboard packets changed (protocol 64): `SetScorePacket` / `ScorePacketEntry`

- **File:** `src/UI/ScoreboardService.php:186-240`.
- **API fact:** `SetScorePacket::create(array $entries)` takes only the entry
  array — no `TYPE_CHANGE` / `TYPE_REMOVE` constants. `ScorePacketEntry` has
  no `$type` / `TYPE_FAKE_PLAYER`; it has `$action: ScorePacketEntryAction`
  (enum: `REMOVE`, `CHANGE_PLAYER`, `CHANGE_ENTITY`, `CHANGE_FAKE_PLAYER`).
- **Fix:** `SetScorePacket::create($entries)` / `create($changes)` / `create($removals)`;
  changes use `ScorePacketEntryAction::CHANGE_FAKE_PLAYER`, removals use
  `ScorePacketEntryAction::REMOVE`.
- **Status:** FIXED.

### F29 — P1 — `BossEventPacket` hide site missed by the F10 fix

- **File:** `src/UI/ScoreboardService.php:398-401` (`hideBossBar` built the packet
  by hand with `$playerActorUniqueId` / `$darkenScreen` / int colour/overlay).
- **Fix:** `BossEventPacket::hide($actorId)` factory.
- **Status:** FIXED.

### F30 — P1 — `Player::getAttackCooldown()` does not exist (it is on the damage event)

- **File:** `src/Factions/FactionDiplomacyService.php:519` (friendly-fire tip throttle).
- **API fact:** `getAttackCooldown()` is defined on `EntityDamageEvent`, not on `Player`.
- **Fix:** `$event->getAttackCooldown() >= 0.9`.
- **Status:** FIXED.

### F31 — P1 — `Item::asItem()` does not exist

- **File:** `src/Economy/EscrowService.php:279` (`VanillaItems::AIR()->asItem()`).
- **API fact:** `asItem()` is a `Block` method; an `Item` already is an item.
  (Grep confirmed this was the only `->asItem()` call on an Item in `src/`;
  the others are `Block::asItem()` and are correct.)
- **Fix:** `VanillaItems::AIR()`.
- **Status:** FIXED.

### F32 — P0 — `VanillaItems::BEEF()` / `PORKCHOP()` / `MUTTON()` / `CHICKEN()` do not exist

- **File:** `src/Economy/ShopCatalog.php:111-114`.
- **API fact:** raw meats are `RAW_BEEF()`, `RAW_PORKCHOP()`, `RAW_MUTTON()`, `RAW_CHICKEN()`.
- **Fix:** `RAW_*` at all four sites.
- **Status:** FIXED.

### F33 — P1 — `JackpotService::$lastDrawAt` never existed (chunk-2 code, found by PHPStan)

- **File:** `src/Economy/JackpotService.php:102` (`drawDue()` read `$this->lastDrawAt`;
  the value lives in `$this->state["lastDrawAt"]`).
- **Fix:** `($now - (int)$this->state["lastDrawAt"]) >= self::DRAW_INTERVAL_SECONDS`.
- **Status:** FIXED.

### F34 — P0 — Multi-class files are invisible to the plugin classloader (found by the server load test, not by PHPStan)

- **Files:** `src/Factions/RaidRules.php` defined **three** classes
  (`TntCapTracker`, `RaidBreachRules`, `CreeperEggRules`) and
  `src/Gear/CosmicSoulTrinketCatalog.php` defined **two**
  (`CosmicSoulTrinketCatalog`, `CosmicTrinketState`). PMMP's classloader maps
  class → file by name, so the second/third classes in a file can never be
  loaded at runtime — even though `php -l`, PHPUnit and PHPStan (which read
  the file) all pass.
- **Failure seen in-server:** enable died with
  `Class "Network\Core\Factions\TntCapTracker" not found` (from
  `CannoningService`, which constructs it in `Main::onEnable`). The same
  fatal would have hit `RaidBreachRules` / `CreeperEggRules` (used by
  `CannoningService`) and `CosmicTrinketState` (used by both trinket listeners).
- **Fix:** split into one class per file, classes unchanged:
  `src/Factions/TntCapTracker.php`, `src/Factions/RaidBreachRules.php`,
  `src/Factions/CreeperEggRules.php`, `src/Gear/CosmicTrinketState.php`;
  deleted `src/Factions/RaidRules.php`; updated `tests/run.php` requires
  (which had required the old file). A sweep confirms no other `src/` file
  defines more than one class.
- **Status:** FIXED. The next server run passed this point.

### F35 — P0 — `Enchantment::getName()` returns `Translatable|string` in 5.51.3

- **File:** `src/Enchantments/CosmicEnchantItemCodec.php:330-331` (`writeItem`
  lore builder): `str_replace(" ", "_", $instance->getType()->getName())`.
- **API fact:** `Enchantment::getName(): Translatable|string` — vanilla
  enchantments return a translation key such as
  `"enchantment.minecraft.sharpness"`. Passing the `Translatable` object to
  `str_replace()` is a `TypeError` under `strict_types=1`.
- **Failure seen in-server:** enable died in `CosmicEnchantService::smokeTest()`
  → `CosmicLoadoutService::createLoadout('tank')` → `writeItem(...)` with
  `str_replace(): Argument #3 ($subject) must be of type array|string, pocketmine\lang\Translatable given`.
- **Fix:** when the name is a `Translatable`, take the last segment of its
  text (`"sharpness"`) — exactly the key `CosmicLoreRules::VANILLA_NAMES` is
  keyed by; plain strings pass through unchanged. (One call site in all of
  `src/` — verified by grep.)
- **Status:** FIXED. The next server run logs "Cosmic G-set, Holy White Scroll and item codec smoke tests passed."

### F36 — P0 — Commands use permissions not declared in `plugin.yml`

- **Files:** `src/Commands/NearCommand.php:24` (`originalnetwork.near`),
  `src/Commands/DerpCommand.php:21` (`originalnetwork.derp`).
- **API fact:** Axolotl 5.51.3 throws on enable when a command is registered
  with a permission the plugin never declared:
  `Cannot use non-existing permission "originalnetwork.near"`.
- **Failure seen in-server:** enable died at command registration.
- **Fix:** declared both permissions in `plugin.yml.build` (`default: true`,
  same as `originalnetwork.command` — both are player-facing commands). No
  command behaviour changed.
- **Status:** FIXED.

### F37 — P0 — Plugin phar built without `resources/` (test-harness packaging gap, not a code bug)

- **What:** the first server run failed enable with
  `Bundled config.yml resource is unavailable` because the hand-built test
  phar contained only `src/` + `plugin.yml`. `Main::onEnable` reads
  `config.yml`, `generated-config.yml` and `cosmic-enchantments.json` via
  `getResource()`.
- **Fix:** the phar build script now includes `resources/` at the phar root.
  The repo's own Windows build pipeline (`dev-pipeline.ps1`) was not available
  here, so the test phar was built with a local script
  (`/tmp/build-plugin-phar.php`, `phar.readonly=0`, 8.4.28 binary):
  `plugin.yml` (from `plugin.yml.build`) + `src/` + `resources/`, 285 files,
  2,952,686 bytes. Dev deps, `vendor/`, `tests/`, `tools/`, docs and
  `phpstan.neon` are excluded, per the repo's PHAR rules.
- **Status:** FIXED (packaging). The next run enabled.

### F38 — P2 — `Enchantment::getName()` union type also affects nothing else

- Checked by grep: the only `getType()->getName()` call on an enchantment in
  `src/` was F35. `Item::getName()` and `Block::getName()` still return
  `string` in 5.51.3 (verified in the phar), so no other `getName()` call
  needs the same treatment.
- **Status:** CHECKED, no change needed.

### Remaining PHPStan level-5 noise (not API issues)

After F1–F38, the remaining errors are level-5 strictness
findings (`??` on always-existing offsets, always-true/false conditions from
defensive `method_exists` guards, unreachable-code warnings in defensive
branches). Those are recorded here as non-blocking: they do not crash, do not
change behaviour, and "fixing" them by deleting defensive code would make the
plugin *less* robust. The gate is API compatibility, not a zero-error PHPStan
run — the final count and the full list are attached in the evidence section.

## Server load test

**PASSED 2026-12-11 ~13:54 GMT.** Built the plugin phar from the fixed source
(local build script `/tmp/build-plugin-phar.php`, 8.4.28 binary:
`plugin.yml` from `plugin.yml.build` + `src/` + `resources/`, 285 files,
2,952,686 bytes; dev deps, `vendor/`, `tests/`, `tools/`, docs excluded) and
ran it on the real Axolotl 5.51.3 server binary
(`/tmp/PocketMine-MP-5.51.3.phar`, tag commit `155f720`) with the official PHP
8.4.28 binary, in a fresh server dir (`/tmp/axolotl-test-server`, ports
19133/19134). Four runs were needed — each earlier run found and fixed one
more enable-time fatal (F37 missing `resources/`, F34 multi-class files, F35
`Translatable` enchantment name, F36 undeclared permissions). The final run:

- `version` → Axolotl-PM **5.51.3** (git hash `155f7209e725cf70dc0dd684479d791a7310990e),
  MC 1.26.60, protocol 2225, **PHP 8.4.28**.
- `plugins` → `OriginalNetwork v0.12.37` (1 plugin).
- Plugin enabled cleanly: all 20 sky vaults generated, spawn NPCs placed
  (Tinkerer, Enchanter, Shopkeeper, Ragkii), "Faction map ready: 20 original
  bases, 298 persistent AI agents and loot vaults", LMS arena built, End entry
  portal built, `cosmic_end` world generated, "End dimension ready",
  "Cosmic G-set, Holy White Scroll and item codec smoke tests passed",
  "Loaded 247 enchantment definitions: 230 official CosmicPE entries, 230 with
  live gameplay effects and 0 reference-only", "Done (10.89s)!".
- Server ticked clean for several minutes after "Done" with **zero
  CRITICAL / ERROR lines** (only GC runs and spawn-terrain generation logs);
  the 1-tick tasks (`FactionCampaign`, `EndService`, `LmsService`) ran without
  errors. No "Can't keep up" warnings.
- Console smoke tests: `events` printed the full event schedule (Envoy, KOTH
  5 min, LMS, Warzone Boss, Daily Quest Reset); `derp` and `near` refused
  gracefully from console ("This command can only be used in-game." /
  "Only players can use /near.") with no crash; `factiontop` is not a
  registered command ("Unknown command" — the FactionTop payout is a scheduled
  task, not a command; not a bug).
- Clean shutdown via console `stop` (exit 0, worlds unloaded, plugin disabled
  cleanly).

**Unverified (needs a Bedrock client — recorded as unverified, not passing):**
combat, pets, factions, bots, inventory interactions, events firing with
players online, derp pearl-block behaviour in-game, trinket/voucher air-click
behaviour in-game. The server-side code paths for all of these are the fixed
ones above; only the live client observation is missing. Live verification is
Shaakir's (Windows server + Bedrock client) — never claimed here.

**Harness artifacts (not plugin bugs):** one shutdown crash in an earlier run
happened because the test harness deleted the server's `worlds/` directory
while the server was still running (world save failed on unload); the plugin
had already disabled cleanly. The final run's shutdown was clean.

## Gate status

- [x] php -l clean on PHP 8.4.28 — **DONE (297/297, 0 errors)**
- [x] PHPUnit + tests/run.php green on PHP 8.4.28 — **DONE (29/29, 113 assertions + full run.php PASS)**
- [x] PHPStan level 5 vs the real 5.51.3 phar — **DONE (409 → 272; 0 undefined/unknown-class; rest is level-5 strictness noise)**
- [x] All P0/P1 findings fixed + tests re-run — **DONE (F0–F38; F17/F38 checked, no change needed)**
- [x] Plugin builds and enables on Axolotl 5.51.3 — **DONE (final run: "Done (10.89s)", zero CRITICAL/ERROR)**
- [x] In-server smoke tests — **DONE (console: plugins/version/events/derp/near; several minutes of clean ticking; clean shutdown)**
- [ ] Live Bedrock client verification — **NOT DONE / NOT POSSIBLE HERE** (needs Shaakir's Windows server + Bedrock client; never claimed)

## Appendix — chunk-2 findings F39–F42 (2026-12-11, found by the re-run server load test)

Chunk 2 added new code after the gate. The re-run load test caught four
more enable-time / API faults of the same class the gate was built for
(valid PHP, invalid PocketMine). All fixed for real, no stubs, no
features removed. Full detail in docs/CHUNK-2-2026-12-11.md.

- **F39 — P0 — `Main.php` used `ClosureTask` with no import** (chunk-2
  minute tick). Enable died: `Class "Network\Core\ClosureTask" not
  found`. Fix: `use pocketmine\scheduler\ClosureTask;`.
- **F40 — P0 — `PlayerTeleportEvent` does not exist in 5.51.3.**
  `FactionStrongholdService` and `ArcadeListener` used it (with
  `TeleportCause::ENDER_PEARL`). Enable died. Fix: `EntityTeleportEvent`
  + `ProjectileHitEvent` pearl-hit matching (same tick, destination
  within 2 blocks of the hit vector) — the DerpListener pattern.
- **F41 — P0 — `PlayerCommandPreprocessEvent` does not exist in 5.51.3.**
  `EndRulesListener` used it. Enable died. Fix:
  `pocketmine\event\server\CommandEvent` (`getCommand()` has no
  leading slash; `getSender()` is the CommandSender).
- **F42 — P0 — `BlockPlaceEvent::getBlock()` does not exist in 5.51.3.**
  `SpawnerStackListener::onPlace` used it. Fix: transaction blocks
  (same pattern as gate F23).

## Appendix — in-server behaviour-test finding F43 (2026-12-11, found by the deception/missing-logic run)

- **F43 — P0 — stale `TickBudget` silently disabled the whole chunk-2
  minute tick on a live server.** `Main.php` built ONE `TickBudget` at
  enable (line 421) and `tickChunk2()` reused it (`$this->tickBudget ??
  new TickBudget()`). A `TickBudget` measures elapsed time from its own
  construction, so 8ms after enable `hasBudget()` is false FOREVER and
  the per-faction loop breaks before the first faction on every run —
  no error, no log line, no crash. Consequence: AI jackpot buys, AI
  production runs and /ah listings NEVER executed on a live server,
  even though the unit tests (which build a fresh budget per check)
  passed and the chunk-2 load test measured the tick as "well under
  5ms" (measured with a fresh budget, not the stored one). Found by
  the in-server test: after ~8 minutes unpaused the director had
  gathered real stockpiles (wood 236 / stone 306 / iron 100 / gold 4)
  but `ai_production.json` had never been written once (mtime still
  the first run) and `productionLog` was empty. Fix: `tickChunk2()`
  constructs a fresh `TickBudget` at the start of every run (and
  refreshes the stored one so `getTickBudget()` stays meaningful).
  Regression checks added in `tests/chunk2.php` (a budget built at
  enable has no budget left 60s later; a fresh budget has the full
  8ms). Suite 1836 PASS after the fix. Re-verified in-server — see
  docs/MISSING-LOGIC-2026-12-11.md "In-server behaviour test".
- **Re-verification (chunk 2):** `php -l` clean 297/297 on PHP 8.4.28;
  `tests/run.php` 1158 PASS; PHPUnit 29 tests / 113 assertions OK;
  PHPStan level 5 vs the real phar 277 errors, 0 unknown-class /
  0 undefined-method (gate: 272 — rest is level-5 strictness noise;
  two dead properties removed: `Main::$aiJackpotRules`,
  `EndRulesListener::$plugin`); server load test re-run PASSED
  (phar 3,060,462 bytes / 300 files, `Done (10.197s)`, zero
  CRITICAL/ERROR, `status` shows TPS 20 idle, clean shutdown exit 0).
- [ ] Live Bedrock client verification — **NOT DONE / NOT POSSIBLE HERE**.
