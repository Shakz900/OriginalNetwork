# CosmicPE systems audit — 2026-12-11

Source: public CosmicPE wiki (wiki.cosmicpe.me, fetched 2026-12-11) + official
YouTube/public sources. No leaked/pirated files used; Muq's files are lost,
so everything is a rebuild from public docs. Where the wiki gives no number,
the code flags the value as a PLUGIN DEFAULT in a comment.

## Implemented in commit 4555afc

- **LMS (was entirely missing):** 24/7 arena near warzone spawn, per-player
  timers, capturer paid scaling money/XP per minute (wiki proximity
  multipliers 1.0/1.1/1.25/1.5×; base $100/min is a plugin default), envoy
  chest every 5 min, hourly boss by wiki chances. `/lms`, `/lms top`.
- **KOTH hold bug fixed:** progress was +20 per *second* (updateWorldEvents
  runs tick%20); now +1/tick, cap 6000 = a real 5-minute hold (user's choice;
  wiki says 15 min, changelog 10 min). Milestones at 50%/75%. Space Demons
  every 3 min, 200 HP, 6–16 damage. KOTH faction points 500 → 2000 (wiki base;
  week scaling not implemented — map age is not tracked).
- **Envoy:** weighted tiers (Simple 50, Unique 31, Elite 25, Ultimate 18,
  Legendary 7, Heroic 6.55, Godly 2 plugin default), 15–30 chests scaled by
  warzone population, no spawn if empty, Undead Guardians on Elite+ chests.
  `/envoy time`.
- **Bosses:** all 5 wiki bosses (HP scaled 300/400 to this server's scale;
  wiki 1500/2000), per-boss rewards and points (wiki base ×5). Boss Eggs.
  `/koth loot` shows the implemented loot (not the wiki Lootbag).
- **Economy/kit:** $1,000 starting balance, daily `/kit starter` + Special
  Chest, `/bal`, `/sell hand|all` (+5% wiki buff).
- **Spawners/shop:** wiki 20-mob table (value/points/HP/XP), Mystery Spawner
  $3,000,000, cheap types at wiki values, TNT $50 (plugin default), spawner
  loot sell prices (Snowman Soul $3,600 wiki). `/f points`, `/f chunk`.
- **Gear:** G-set numbers corrected to wiki heroic bonuses; Ancient + Mutant
  implemented; Armor Set Crystals with real per-set bonuses; Omni Crystal
  wildcard; Tinkerer (Secret Dust); Alchemist (wiki combine formulas);
  Black Scroll extracted books 100% destroy rate.

## Implemented 2026-12-11 (follow-up round — all "still missing" items)

Commits `4b81da9`, `310d109`, `445ef93`, `d0e3ed9`, `156cd1f`, `058bcf7`,
plus Main.php wiring (all new services/commands registered in `Main.php`).

- **End dimension + Timeless Dragon + End Envoy:** `cosmic_end` world,
  island built in code (end-stone disc radius 40, 5 obsidian pillars,
  dragon-egg pedestal, Titan Altar, obsidian exit gate). `/end` in,
  `/spawn` out. Timeless Dragon boss (400 HP scaled, TNT rain / fire
  breath / landing slam; respawn 30 min / 1 h are plugin defaults).
  End Envoy every 4 h, 15–30 chests, Heroic tier locked to the 21-day
  milestone. Caveats: no walk-through portal listener yet; no End mob
  spawner, so the envoy timer-shortening kill hook is uncalled;
  fireballs are realised as TNT rain (no fireball entity in PocketMine).
- **Ranks, rank quests, `/reclaim`, daily quests / Quest Tokens:**
  8 wiki ranks, `/rank`, `/reclaim` bundles per tier, `/quest` +
  Quest Master shop. 19 wiki quests are listed as unavailable with
  reasons (they need systems that do not exist, e.g. voting,
  boosters). Rank-quest requirements are plugin defaults (wiki
  confirms they exist, publishes none). Daily Challenges (global
  top-3) not implemented.
- **Kits (G/V/M/C), gems:** G-Kits, Evolution (V), Mastery (M) and
  Custom (C) kits via `/kit`; gems unlock kits. Only 6 G-Kits
  implemented (only "Loki" is a wiki-attested name); gear contents
  and some cooldowns are plugin defaults. Fallen Heroes not
  implemented (no source system).
- **Item Mods, Armor Sockets, Masks (36 wiki masks):** 128 wiki item
  mods, socket rules (max 3/piece, matching types), all 36 masks
  with wiki effects (`/mask`, `/remmask`). Conditional/proc effects
  stay as description text where no number exists.
- **Soul trinkets, Holy Water, Titan Attributes:** all 7 trinkets
  with wiki soul costs/cooldowns, Holy Water raising the Holy White
  Scroll cap, 5 Titan Attributes with the exact wiki XP curve.
  Eos (ally detection) and Kronos (Rage system) are wired into the
  combat listener (area 2, see "Wiring gaps closed" below).
- **Cannoning:** 8 custom TNTs with wiki behaviours, obsidian 4 DP /
  enchanting table 6 DP, 500 TNT cap, creeper eggs (primed charge —
  PocketMine has no Creeper entity; `/smite` charging not
  implemented), core-breach scoring with 8 h cooldown. Cannon Planet
  is a test range in the factions world, not a separate server.
- **Power model:** per-player power is now tracked alongside the
  faction pool (`PlayerPowerService`: max 150, +1/min even offline,
  −10/death, floor −20, `/f power`). Claim/overclaim checks now use the
  wiki model as the capacity source: `FactionTerritoryService::
  claimPower()` = max(pool, sum of members' per-player power) + the
  "Faction Power Boost" /f upgrade (up to +100). The pool stays as a
  floor, so no faction loses claim capacity it already had; the pinned
  progression tests (which pin only the upgrade bonus) were not edited.
  `/f power` shows pool power, claim capacity and the wiki faction power.
- **Faction Top payouts:** weekly payouts added alongside daily
  (`daily+weekly` mode, 7× daily amounts as plugin default — wiki
  amounts are Discord-only). End-of-map bonus is reported, never
  auto-paid (amount unknown).
- **Outposts:** tiered outpost implemented (Trainee/Hero/Vanilla,
  +0.2%/2 s per capturer ≈1000 s solo, double time to release,
  8-min deathban, monsters in waves of up to 4). Legacy 4-point
  outposts kept and labelled legacy.
- **Strongholds:** 3 wiki strongholds (Infernal, Frozen, Abyssal)
  with capture, 1,399 points, 2 h loot-room refills, 15-DP
  barricades, one per faction. Perks are wired into economy/enchanter/
  combat (area 2); in-world positions
  are scaled-down equivalents (wiki coords lie outside the built
  map).
- **Crates/lootboxes, `/ah`, `/pv`, `/duel`, `/warp`, `/settings`,
  `/scoreboard` customisation:** Space/Cosmic crates + weekly
  Starfall lootbox (all reward tables are plugin defaults — no loot
  tables on the wiki), `/ah` (24 h, 8-item cap, 5% fee plugin
  default), `/pv` 1–3 (wiki rank-gates 1–18; cap of 3 is a plugin
  default), `/duel` with wager escrow via practice matches, `/warp`
  (spawn/warzone/practice/lms/end), `/settings` HUD toggles,
  `/scoreboard` customisation in the single existing scoreboard
  service.
- **Milestones/time-gated unlocks:** all 33 wiki milestones, map-start
  persisted, `/milestone` lists unlocks with time remaining. End at
  3 days, Heroic Envoy Boss at 12 days. Milestone-gated enchant
  limits/kits/BAH/masks are enforced (area 2).
- **Premium claims, core claims, raid claims, `/f map`,
  `/f unclaimall`, claim-distance rules:** first claim = core,
  connected = base, disconnected/>35 chunks = raid (auto-unclaims
  after 8 h), ≤3 chunks from warzone spawn = premium with wiki rent
  table, `/f map` 13×9 ASCII grid.

## Wiring gaps closed (2026-12-11, area 2)

Data-only buffs/perks from the audit above are now hooked into the live
systems. Pure maths lives in `Gear/CosmicBuffResolver.php` (testable
without a server); listeners/services resolve ownership and rank.

- **Stronghold perks:** Infernal fly (passive task), -10% enchanter
  discount (enchanter prices), no /ah tax (seller fee 0 on /ah sales),
  +15% damage vs heroic armour and Abyssal set-bonus negation + 33%
  Monopoly negation (combat listeners; Frozen owners are immune to the
  Abyssal negation), Infernal Tombstone immunity (trinket listener),
  Frozen +20% faction points (every `FactionProgressionService::addXp`
  gain), Frozen sell boost (wired into /sell and /shop, dormant — the
  three block items are not in the shop catalog yet).
- **Titan Attributes:** Eos ally detection (same faction or ally/truce
  diplomacy within 8 blocks — a share of damage dealt heals them
  instead of hurting the target; Ouranos splash also skips allies).
  Kronos Rage stacks (CosmicTitanState: +1 per landed hit, +2% damage
  per stack capped at 10, retention on damage taken per level).
- **Tier XP/mcMMO/damage buffs:** outpost-tier XP/mcMMO (Trainee
  1.25x, Hero 1.5x, Vanilla 1.75x) applied to mining XP drops,
  xp_bonus enchant procs and /reclaim credit; rank mcMMO multipliers
  (Tier 2-4 2.0x, Tier 5 3.0x, Heroic/Interstellar 4.0x, wiki Player
  Ranks) applied to the same channels; Trainee +10% damage vs heroic
  armour and +7.5% set-bypass chance, Hero +10% Soul Enchant damage
  in combat; Heroic +5% /sell, +10% book success (Interstellar),
  10% book-keep / destroy-save (Heroic+) in the enchanter; outpost
  deathban 5 min for Heroic+, 8 min otherwise.
- **Outpost monster damage:** tiered-outpost monsters deal the wiki
  16 HP per hit (set in the combat listener from the tracked monster
  list).
- **Milestone-gated limits (enforced, with unlock times in the
  message):** enchant limit caps item capacity (7 at SOTW → 15 day 7 →
  none day 8); G/V/M/C kits gated by day 0/3/7/10; /bah closed before
  day 7 (no batches start, no bids; 1x/2x/3x item counts already wired
  by area 3); masks capped 1 → 2/3/4/5 at days 3/5/7/10; Titan
  Attributes gated to day 7.

## Dead-end / placeholder sweep (2026-12-11, area 5)

Every item below was a dead button, unwired service, stale menu copy or
stand-in item; each is now wired to a real system or replaced with a
working alternative. No live Bedrock verification was done.

- **Menu enchant catalogue:** was stale ("227 named, 77 live") and its
  per-tier counts were all 0 (it counted `referenceOnly` entries, of
  which there are none — all 230 are live). Now counts live entries per
  tier from the catalogue, tier pages list the live enchants, and the
  mislabelled "Legacy / Experimental" button is gone.
- **Menu armor sets:** Ancient/Mutant were shown as "Wiki info only /
  cannot be earned yet" although all 11 sets are live with skills
  (incl. Leviathan's Curse / Scorched Ripple) and obtainable via /gset.
  Menu now marks all 11 [Live].
- **/duel spectate:** only listed live duels. Now teleports the player
  above the duel's arena in spectator mode (`/duel spectate [player]`,
  `/duel spectate leave`), snapshots/restores position + gamemode, and
  returns spectators when the match ends (draw/cancel/win/quit).
- **Target Tracking / /f focus:** the bow enchant only showed a tip
  ("no /f focus system"). `/f focus <player|clear>` now exists
  (FactionDiplomacyService, persisted per faction) and the enchant
  proc sets it for the attacker's faction.
- **/reclaim stand-ins:** Transmog Scrolls were paper stand-ins although
  a real transmog system exists — bundles now give real scrolls
  (CosmicEnchantItemCodec + /ces transmog). mcMMO Credit Notes redeem
  on right-click for vanilla XP (10 XP/credit, plugin default — the
  codebase's established mcMMO approximation). Faction Crystals redeem
  on right-click for +250 F Top points (plugin default; not consumed
  without a faction). Redemption lives in PlayerListener.
- **/rank perks that did not exist:** `/filter`, `/home`, `/emote`
  were advertised with rank limits but had no commands. /filter was
  already implemented (FilterService + FilterCommand, multi-config,
  InventoryPickupItemEvent enforcement) but never wired into Main — now
  constructed, registered as a listener and its command registered.
  /home (HomeService, personal homes, rank-gated 3–15) and /emote
  (EmoteService, 50 emotes, rank-gated 5–50) are new and wired.
- **/pv rank gating:** vaults were capped at 3 for everyone although
  the wiki/rank table gates 1 (Trainee) to 18 (Heroic). vaultLimit()
  now enforces RankService::rankLimits()["pv"]; MAX_VAULTS is the
  18-vault absolute cap.
- **Stale "NOT registered" docblocks:** 12 command docblocks and the
  SpawnNpcService header still claimed commands/services were
  unregistered/unwired although all are registered in Main.php.
  Corrected to "Registered in Main.php" (doc-only change).

## Implemented 2026-12-11 (area 3: End portal, End spawner, heroic envoy, /smite, /filter, /fix, Black Market AH)

- **End walk-through portal:** obsidian entry portal in the factions world
  (east of the warzone spawn, built by `EndService::ensureSpawnPortal()`)
  and portal blocks inside the island's obsidian exit gate; stepping into
  either teleports (entry → End, exit → factions spawn) via
  `EndPortalListener` (PlayerMoveEvent, bounds-based, 3 s per-player
  cooldown). `/end` / `/spawn` still work as before.
- **End mob spawner:** `EndMobSpawnerService` spawns End Stalker / Crawler /
  Brute NPCs around a real monster-spawner block on the island (every 10 s,
  max 8, only while players are in the End); mobs chase and melee, drop
  ender pearls + XP, and every kill calls the existing
  `EndService::recordEndMonsterKill()` hook, shortening the End Envoy timer
  by 60 ticks (3 s, PLUGIN DEFAULT).
- **Heroic-only envoy wave:** `FactionCampaignService::spawnHeroicEnvoyWave()`
  (called from `LmsService::handleHeroicBossDeath()`) spawns a real envoy
  wave where every chest is Heroic tier with a Heroic voucher and an Undead
  Guardian — not a weighted generic envoy.
- **`/smite`:** `CannoningService::chargeCreeperEgg()` charges the held raid
  creeper egg (radius 4 → 6, wiki); right-clicking a block with an egg
  places it (new `PlayerInteractEvent` handler) and the detonation now
  applies a real blast that breaks ordinary blocks in the wiki radius and
  drops them (spawners collectable), sparing obsidian / enchanting tables /
  bedrock (wiki: creeper eggs cannot break obsidian). Wired into Main.php
  (SmiteCommand).
- **`/fix`:** `FixService` repairs the held item for money ($50–$2,000 by
  damage, PLUGIN DEFAULT; 60 s cooldown, PLUGIN DEFAULT) and `/fix all`
  for Interstellar rank only with the wiki 5-minute cooldown, restoring
  durability to 0 damage on every repaired item. Wired into Main.php
  (FixCommand).
- **Black Market AH (`/bah`):** extended `AuctionHouseService` with a
  market parameter — same authority, same `auction_house.json`, same
  returns box (`/ah collect`). `BlackMarketAuction` is the pure state
  machine: 1–3 server-generated items every 30 min (bah_1x/2x/3x
  milestones), 5-minute auctions, $100,000 starting bid, wiki increment
  table, immediate charge with full refund when outbid, 15 s anti-snipe
  extension (PLUGIN DEFAULT), winners announced and paid into the returns
  box. Wired into Main.php (BlackMarketCommand + 5 s tick).

## Implemented 2026-12-11 (area 4 — combat wiring + power claims + focus + summons + Tinkerer)

- **PvE/PvP combat split:** `CosmicArmorSetService::splitMultipliers()`
  (pure, tested) + `CosmicCombatListener` — KOTH +20% PvP Damage applies
  only against players and +20% PvE Damage only against mobs/bosses
  (wiki: Custom Armor lists them as two separate bonuses); other sets'
  outgoing applies to both, as before. Crystal PvE (+12.5% KOTH) joins
  the PvE bonus. Mods/masks already split via `CosmicGearCombatListener`
  (`vsBoss`).
- **Ancient knockback:** `getKnockbackReduction()` is now applied in
  `CosmicCombatListener` via `EntityDamageByEntityEvent::setKnockback()`
  (guarded by `method_exists`, so a fork without it still runs) — full
  Ancient set halves knockback taken. Pure helpers
  `knockbackReductionForSet()` / `reduceKnockback()` are tested.
- **/f focus (was already stored, now a real system):**
  `FactionDiplomacyService` focus entries now cover a player OR a whole
  faction (`/f focus <player|faction>`, re-focus replaces, `/f focus
  clear`, `/f focus` shows); setting/clearing notifies online faction
  members, and `FactionFocusTask` (5s) re-applies GLOWING to the focused
  target — visible through walls, the closest real equivalent of the
  wiki's pink floating arrow + "** FOCUSING **" text (no vanilla Bedrock
  arrow exists). Target Tracking bow enchant already set focus via the
  dispatcher; it now focuses a target the whole faction can see.
- **Summon enchants are real entities:** `CosmicSummonService` +
  `CosmicSummonTask` (1s tick: expiry, steering, melee, spirit healing).
  Obsidian Guardians → Iron Golem, Robotic Ruse → Human robot NPC (no
  robot entity exists in PocketMine), Undead Ruse → Zombies, Epidemic /
  Plague Carrier → Creepers, Spirits → healing Blaze; mob classes resolve
  across old/new PocketMine namespaces with Human/Zombie fallbacks, max 3
  per holder, 30s duration (counts/health/duration are plugin defaults —
  the wiki publishes no numbers). The tick re-points native mobs at the
  nearest enemy via `Entity::setTargetEntity()` so summons never attack
  allies; Human summons are steered and made to attack by the tick. The
  wiki auras (golem pull + slowness, robot hunger/slowness) are kept
  alongside the entity. Wired into both dispatcher summon cases and the
  Spirits heal_ally cases.
- **Tinkerer armor crystal:** the spawn Tinkerer NPC tap and `/tinkerer`
  now run `CosmicEnchantService::tinker()` — books become Secret Dust +
  XP as before, and a held special set armor piece becomes an Armor Set
  Crystal for that set carrying a 20% success rate (wiki: Crystals),
  stored on the item and rolled by `/ces crystalapply` (a failed roll
  consumes the crystal; rate-less crystals still apply at 100%).

## Still missing / not fully wired (honest list — wiring completion round, 2026-12-11)

All gaps from the previous round are now wired (see area 1–5 sections below). What remains genuinely unwireable, with reasons:

- Daily Challenges and Fallen Heroes: **done** (area 1 — see below).
- Quests still unavailable (2): Vote For The Server (needs external vote-site verification; an unverified reward would be fake); Risk-Taker III (needs a jackpot system — ticket sales + draw — which does not exist). 3 daily challenges inactive (2 × `/bah`, 1 × `/well` — no `/well` system; `/bah` challenges were written before Black Market AH existed and were not re-enabled in this round).
- End "every 100 kills" bundle (no wiki details); the End Envoy timer shortening itself is now wired via the End mob spawner.
- Stronghold perks that have no system to hook: Frozen Coin Flip tax and /jackpot tickets (no jackpot system; /coinflip has no house tax to reduce), Abyssal custom block generator output (no generator system) and +10% mob spawner spawn rates (spawners are vanilla spawner blocks, server-side ticks). Frozen sell boost is wired but dormant: the three block items are not in the shop catalog yet.
- Outpost Vanilla "+7.5% chance to block incoming Soul Enchant Damage" (soul-enchant damage has no isolated channel in the combat listeners).
- Heroic +25% XP from spawner mobs (RankService::spawnerXpMultiplier is exposed; vanilla mob XP drops are server-side, so there is no hook yet).
- `/filter`: only one filter authority remains in the tree — the wired `FilterService` (`src/Player/ItemFilterService.php` from another workstream is no longer present). No merge needed.
- /ah rank limits (listings count / tax %) are still flat plugin defaults (8 listings, 5% fee) although /rank advertises rank-scaled values; deliberately not changed in this round — rank-scaling them would change existing /ah behaviour.
- LmsCommand's null-service guard ("LMS is not wired up yet") is unreachable now that Main always injects the service; the guard was left as defensive code.
- Per-player power: claim capacity is now `max(faction pool, wiki member sum) + /f upgrade boost` — the pool stays as a floor, so no faction loses capacity; no pinned test was edited to achieve this.

## Known approximations (flagged in code)

- LMS money base $100/min, Godly envoy weight 2, TNT $50, most spawner-loot
  sell prices, Secret Dust amounts, LMS proximity = nearest rival in arena.
- Boss HP scaled down (300/400) from wiki 1500/2000 to fit this server's
  20-HP player scale; boss points are wiki base ×5.
- KOTH PvE bonus (+20%) and Ancient −50% knockback are now applied by
  CosmicCombatListener (see area-4 section above); summon counts/health/
  duration (1 golem 40 HP, 2 zombies/creepers 20 HP, 30s, max 3/holder)
  are plugin defaults — the wiki publishes no numbers.
- Crate/lootbox reward tables, weekly F Top amounts, AH fee, duel kit/timeout, and several boss/loot amounts are plugin defaults (wiki gives no numbers); each is flagged `PLUGIN DEFAULT` in code. /pv is now rank-gated 1–18 vaults (was a flat cap of 3).

## Implemented 2026-12-11 (area 1 — Daily Challenges, Fallen Heroes, unavailable quests)

Sources: public wiki.cosmicpe.me — `Quests & Challenges` page and `Kits#Fallen_Heros`, read 2026-12-11.

- **Daily Challenges** (`DailyChallengeService`, `DailyChallengeRules`, `ChallengeListener`, `/daily` + `/challenges`): 5 challenges per day, deterministic rotation seeded on the date; 19 wiki challenge types, 16 active (3 inactive: 2 × `/bah` — no Black Market AH in this plugin; 1 × `/well` — no `/well` system). Progress tracked live from existing events (kills, envoy chests, bosses, LMS/End/warzone time, coinflips, enchanter spend, titan levels, heads, quests completed). Day-end finalisation pays the wiki top-3 rewards (70,000/30,000/15,000 XP + 40/20/8 faction points exact; Godly/Legendary items paid as enchantment-book vouchers and Stellar Stone/Pebble as crate keys + money — PLUGIN DEFAULT substitutes, flagged in code). Unclaimed rewards are claimable with `/daily claim`; menu entry added, scoreboard footer links `/daily`.
- **Fallen Heroes** (`FallenHeroService`, `FallenHeroRules`, `/fallenhero` + `/fh` + `/collect`): wiki mechanic — player-spawned mini-bosses in the Warzone only (Human NPC with diamond gear, chase/attack AI, 90 s inactivity despawn returning the spawn item to `/collect`). Death drops gear on the ground (stealable) and rolls the wiki gem chance (Mystery 50% gem-or-gear, specific G-Kit / V-Kit 20% gem). Redeeming a held gem permanently unlocks or levels up the G-Kit tier. Hero kills count as boss kills.
- **Unavailable quests — 17 of 19 wired for real** (`QuestService` catalog 8 → 40): all 9 coinflip quests via a minimal `/coinflip` service (wagers $1,000–$1,000,000, 50/50, winner takes loser's wager); Definitely/Might be AFK via vanilla XP gains; Envoy Looter I/II/III via envoy chests (warzone/End/LMS, first open per chest per day); Envoy Summoner I/II via a new Quest Master `envoy_summon` shop item calling `forceEnvoy()`; Journeyman Alchemist via the existing alchemist event (50 trades); Legendary Looter via opening 5 Cosmic Crates (closest real equivalent to Legendary Chests); Mob Examiner I/II via buying Mystery Mob Spawners; Nametag Customization via Item Nametag use; Randomization II/III via `/ces reroll`; Saver of Worlds / Spider Slayer via a live boss-damage ledger; Saving Grace via white scroll consumed on failed enchant; XP Booster I/II/III + mcMMO Booster I/II/III via a minimal `BoosterService` (XP booster doubles vanilla XP 30 min; mcMMO booster grants +500 faction progression XP — no mcMMO system exists, flagged in code).
- **Still unavailable (2), with reasons in code**: Vote For The Server (needs an external vote-site integration to verify a vote; an unverified reward would be fake); Risk-Taker III (needs a jackpot system — ticket sales + draw — which does not exist).
- Quest Master shop gained 4 entries (`envoy_summon` 5 tokens, `fallen_hero_mystery` 3, `xp_booster` 2, `mcmmo_booster` 2 — PLUGIN DEFAULT prices).
- Tests: `tests/run.php` — quest catalog count 40, challenge rules/rotation/rewards, hero gem chances, coinflip bounds, booster expiry, challenge DB (scores, sets, rewards, `/collect` stash), boss-damage ledger, XP batching. Full suite green at time of writing (see commit message).

## Fun / player-experience layer (2026-12-11, this round)

Goal: the server must feel fun on first login, not just be complete on
paper. Built from the public CosmicPE wiki + YouTube observation only;
no leaked files. All balance numbers below are PLUGIN DEFAULTS.

### Player journey (log in -> ...)
1. **Log in** — teleport to the spaceship spawn, WELCOME title, $1,000
   welcome bonus (once, PlayerListener), daily reward auto-claimed
   (DailyRewardService), and a "YOUR NEXT STEP" line telling the player
   exactly what to do next.
2. **Step 1 — Join a faction** — `/f create <name>` or `/f join <name>`
   ($250 + 1 XP + 1 Quest Token). No faction yet? Ragkii and the scoreboard
   both nudge the player toward it.
3. **Step 2 — Claim land** — `/f claim` ($500 + 2 XP + 1 token).
4. **Step 3 — Grind** — mine 10 blocks/kills OR earn $500
   ($500 + 3 XP + 2 tokens). Mining, PvP kills and wallet earnings all
   count (CosmicMiningListener, KillFeedListener, EconomyService).
5. **Step 4 — Gear up** — visit the Enchanter (`/enchanter`, or tap the
   Enchanter NPC on spawn) ($500 + 2 XP + 1 token).
6. **Step 5 — Fight** — win a practice duel, or get a PvP kill
   ($750 + 5 XP + 2 tokens).
7. **Step 6 — Raid** — start a raid on a rival base
   ($1,000 + 10 XP + 3 tokens). Total journey: $4,500 + 23 XP + 10 tokens.
   Progress is shown in `/menu` > Your Journey and in the join message.
   OnboardingService persists progress in onboarding.json; steps cannot be
   skipped or replayed. The $1,000 welcome bonus is granted once by
   PlayerListener — markWelcomeGranted() moves the player to step 1
   without paying it twice.

### Daily reasons to log in
- Daily reward streak (UTC calendar day): day 1 $500, day 2 $750,
  day 3 $1,000 + 1 token, day 4 $1,250 + 1 token, day 5+ $1,500 +
  2 tokens + 1 Cosmic Key. Missed day resets the streak.
  Auto-claimed on join; the "today" line also names unclaimed daily
  quests and whether KOTH is live.
- Daily Challenges (global top-3, wired by the parallel sweep),
  daily quests / Quest Tokens, `/kit starter` daily, Envoy every
  30 min, KOTH ~every 20 min, hourly warzone boss, LMS 24/7,
  End Envoy every 4h — see `/events`.

### Cosmic feel (minor details)
- CosmicStyle.php: one formatting voice — gold/purple headers,
  per-kind announcements (envoy/koth/lms/boss/kill/faction/crate/
  milestone), money/time/progress-bar helpers. Bedrock has no custom
  fonts, so "fonts" = consistent bold headers, colour codes and the
  glyphs ★ ✦ » █ ░ (emoji / ⚔ / ☠ deliberately avoided: they mojibake).
- /events command + MenuService "What's On" board: real countdowns
  only (Envoy/KOTH/boss getters are public; rows with no getter say
  "check /envoy time" / "check /lms" instead of inventing a timer).
- Kill feed: world-scoped kill lines with weapon + top enchant,
  FIRST BLOOD (once per session), REVENGE, STREAK ENDED, killstreak
  callouts (3/5/8/12/15 pay $250–$3,500 + tokens/XP, 15 also a
  Cosmic Key), flame/XP chime per kill, explosion + title at 5+.
  Death message replaced with the feed line (same pattern as
  BotMatchService). Killstreaks clear on quit.
- Spawn life: SpawnLifeService ticks every 10s — beacon particles,
  drop-shaft particles, and a contextual tip at most once per
  5 min per player (NPC hint: KOTH live -> no faction -> unclaimed
  land -> low balance -> rotating tip). Ragkii the sweeper now talks
  (rotating lines) instead of one static line; Enchanter/Tinkerer/
  Shopkeeper have 6 chatter lines each plus a Scout greeter.
- Hub hotbar: slot 8 MENU compass (unchanged name, existing handler),
  slot 7 WARZONE ender pearl (tap to jump in, never thrown/consumed),
  both only into empty slots.
- MenuService: main menu now has "What's On — Events" and
  "Your Journey" buttons; the stale "77 live enchantments" line was
  already corrected to 230 by the parallel sweep.
