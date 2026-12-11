# OriginalNetwork

**CosmicPE-style Minecraft Bedrock PvP / Factions — rebuilt from scratch, in public.**

Solo-first factions on Axolotl-PM 5.51.3, Bedrock protocol v26.60. Log in alone and the world is alive: 20 AI factions grind, gear up, make God Sets and fight you, events run all day, and your faction members can join everything you do.

230 CosmicPE enchants live. LMS, KOTH, Envoy, bosses, End + Timeless Dragon, outposts, strongholds, cannoning, crates, Auction House, escrow, solo journey, ranks, quests — all wired in, all tested (644 tests passing).

This is an original CosmicPE-inspired reconstruction. It uses public CosmicPE wiki / changelog information for systems, enchantment names, tiers, slot compatibility and published Enchanter prices. It does **not** contain an imported copy of CosmicPE's proprietary world files or exact builds.

This is an original CosmicPE-inspired reconstruction. It uses public CosmicPE wiki/changelog information for systems, enchantment names, tiers, slot compatibility and published Enchanter prices. It does **not** contain an imported copy of CosmicPE's proprietary world files or exact builds.

## Factions and Cosmic leather GSets

- `/f create <name>`, `/f invite <online-player>`, `/f accept`, `/f leave`, `/f disband`, `/f info`.
- `/f claim`, `/f unclaim`, `/f power`, `/f top`, `/f waypoint`, `/f raidstop`.
- Warzone deaths cost 2 faction power. Claims exceeding remaining power can be overclaimed by rivals.
- `/f top` tracks placed spawners and selected valuable blocks in claimed chunks.
- Gear menu → Cosmic Leather GSets: Phantom (Speed I full-set bonus) and Yeti (Resistance I full-set bonus), 12,000 XP each.

## What's in it now

- **All 230 enchants live** — registry + dispatcher + calculator, not just catalogue entries. 247 merged entries incl. customs.
- **LMS, KOTH (5-min hold), Envoy, bosses, End + Timeless Dragon, outposts, strongholds** — see Warzone events below.
- **Escrow** — `/escrow` safe trades: item-for-money, item-for-item, big money, G-Sets / God Sets / spawners / crate keys, faction ownership transfers. Deposits locked, both confirm, expiry auto-refund, disputes frozen for staff, public listings, reputation, 2% fee.
- **Solo journey** — `/solo`: 8 stages, daily goals, rival ladder, 10-wave dungeon, bounties, collections. Faction members can party in — shared progress, scaled difficulty, shared rewards.
- **Big-brain AI** — AI factions with personalities, planning, memory, grudges, team fights, and a grind → gear → God Set → PvP loop. Bots pearl, pot, gapple, strafe, kite, flank and retreat like real players.
- **Fun layer** — first-join journey ($4,500 + 23 XP + 10 Quest Tokens), daily streaks, `/events` board, kill feed + killstreaks, NPC chatter, spawn life, hub hotbar.
- **Ranks, quests, kits, crates, AH, vaults, duels, warps, cannoning, item mods, sockets, 36 masks, soul trinkets, Holy Water, Titan Attributes** — all wired, see `docs/COSMICPE-SYSTEMS-AUDIT-2026-12-11.md`.

## Autonomous AI faction economy and warfare

- Admin diagnostics: /network ai lists all AI faction targets, stockpiles, outpost counts, war scores and the active war; /network ai <faction> filters to one faction.

- Twenty AI factions use a persistent strategic director for resource stockpiles, scouting, expansion and autonomous war declarations.
- Each completed outpost has a physical resource yard with coal, iron, gold, diamond, oak-log and stone deposits. Visible miner NPCs patrol the deposits, perform work animations, remove validated blocks, credit the faction stockpile and return after the five-minute deposit regeneration cycle.
- AI factions evaluate four cardinal outpost sites, prioritise the direction of their current scouting target, skip blocked or claimed sites, and persist the selected outpost coordinates. Miners and builders relocate to the selected site.
- Visible scouts travel to forward observation points, return to base and record an intelligence report when they reach the observation point.
- Autonomous wars mobilise ten NPCs per side from their own bases, use obstacle-aware local A* navigation, and stage infantry, archers, artillery operators and defending engineers.
- Siege crews build a physical iron-block cannon and fire real PrimedTNT shells at a three-wide 3Ã—3 obsidian entrance gate. Each of its nine blocks takes two controlled TNT impacts; vanilla block damage is disabled for registered siege shells so unrelated structures are protected.
- Defenders build side barricades as armies approach, periodically repair barricades and can rebuild a breached gate block. A base is captured only after the gate is breached, attackers reach the core and defenders are reduced to two or fewer survivors.
- AI diplomacy persists alliances, rivalries, active enemies and campaign records. The admin /network ai diagnostic shows provider readiness, alliances, rivalries and campaign phases; /network ai war <attacker-id> <defender-id> triggers a controlled admin campaign war.
- Optional external strategy advice supports OpenAI Responses or Gemini Interactions. It is asynchronous, rate-limited, server-validated and uses an API key from the Windows environment; without a key, the deterministic in-server director continues.
- The source regression suite verifies the siege, movement, diplomacy and provider integration. A connected Bedrock client test is still required to verify the visual cannon flight, block updates and movement presentation.
## Persistent server history and administration (v0.12.14)

- `/network history` shows the durable event journal. `/network memory <agent-id>` inspects stored agent memories; `/network celebrities` lists the six configured celebrity personas; `/network bounty` shows revenge marks and any future escrow bounties.
- Successful raid defender kills create an agent memory, increase the human player's tracked reputation, and issue a faction revenge mark. The faction broadcasts a grudge callout. Successful raids, KOTH captures and AI-vs-AI skirmish outcomes are added to persistent history; AI faction rivalry scores are updated for recorded skirmishes.
- Six data-driven celebrity profiles have distinct archetypes and signature behaviours. Contextual global chat callouts and periodic LFF faction-leaver events are enabled. These are currently lightweight roster/chat simulations, not fully autonomous celebrity NPCs with custom skins.
- Organic faction drama can remove a non-leadership roster member after a simulated dispute and announce an LFF message. Full player recruitment/vetting, actual insider chest theft, and mercenary contracts are not implemented yet.
- `/network control` opens the admin Bedrock Control Panel. It controls simulation pause, offline pause protection, AI campaign/drama/event toggles, live arrow damage difficulty scaling, and manual Envoy/KOTH starts.
- Offline protection defaults on and pauses the faction campaign task while the server has no online players. This pauses the entire faction simulation rather than only one human-owned faction.
- `/network simulation pause|resume` controls the pause directly. `/network event envoy|koth` forces events. `/network eotw start|stop|archive` changes the season state and can write a season archive.
- EOTW state transitions and archival are implemented, but progressive claim shutdown, EOTW loot-wave scheduling, season reset automation and world deletion are not. No world reset is performed automatically.
- Persistent files: `server_history.json` and `admin_controls.json` in plugin data. Event journal is bounded to 1,200 entries and each agent memory to 80 entries.

## Warzone events

- Hourly Envoy schedule: 15–30 physical loot chests (scaled by warzone population, none if the warzone is empty) every 30 minutes, weighted tiers Simple 50% / Unique 31% / Elite 25% / Ultimate 18% / Legendary 7% / Heroic 6.55% / Godly 2% (plugin default). Elite+ chests spawn an Undead Guardian. `/envoy time` shows the next drop.
- KOTH schedule: a central beacon event begins every 20 minutes, runs for up to 10 minutes and requires a real 5-minute hold (progress +1/tick, cap 6000). Milestones at 50% and 75%. Space Demons every 3 minutes, 200 HP, 6–16 damage scaling with capture progress. Capture awards 500 XP, 8 diamonds, 4 golden apples, a Legendary book voucher and 2,000 faction points (wiki base). `/koth` shows status, `/koth loot` the loot.
- LMS (Last Man Standing): a 24/7 round arena in the warzone near spawn (radius 25). Longest timer is the capturer; leaving, death or disconnect resets the timer. The capturer is paid scaling money and XP every minute (proximity multipliers 1.0×/1.1×/1.25×/1.5×, wiki; base $100/min is a plugin default), an Elite/Ultimate/Legendary envoy chest every 5 minutes, and one boss every hour picked by wiki chances (Brood Mother / King Slime / Undead Assassin 29.27% each, Plague Bloater 9.76%, Yijki 2.44%). `/lms` and `/lms top`.
- Warzone bosses: all five wiki bosses rotate (Brood Mother 300 HP, King Slime 300, Undead Assassin 400, Plague Bloater 300, Yijki 400 — scaled to this server's health scale; wiki lists 1500/2000 HP). Per-boss rewards and faction points (wiki base ×5: 465/500/605/510/645). Boss Eggs spawn a chosen boss in the warzone.
- Admin test: `/network eventcheck` spawns a test Envoy wave and activates KOTH immediately.

## Main gameplay loop

- `/spawn` returns to the elevated spaceship deck.
- Jump from the ship into the water landing below.
- `/wild` places the player at a random point in the central Warzone.
- Twenty faction lanes run from the Warzone to twenty bases on its perimeter.
- Each base faces inward and has a water-fed derp chute, a 1-wide / 2-high lower fighting cell, firing ledges and a breakable rescue gate.
- Water-current movement pushes a player down the chute; the lower cell retains two blocks of fighting headroom.
- Players can use TNT Charges and Creeper Eggs near derp areas to blast a rescue route open.
- A VoidLegion squad follows the player: Guardian, Archer, Medic and Demolition. Guardian now has a cooldown-limited melee attack; Medic throws real splash healing potions; Demolition clears a rescue gate if the player is trapped; Archer fires at rival captains.
- Twenty faction captains are spawned at the bases and fire real Arrow projectiles at nearby players.
- A raid spawns up to five additional live defenders.

## Native Bedrock UI

- `/menu`, `/hub` or `/gui` opens the main Bedrock-native form.
- Main menu: Practice PvP, Faction Universe, Maps & Warps, Gear & God Sets.
- Faction menu: rival raids, spaceship spawn, Warzone entry, home waypoint, faction intel and raid exit.
- Gear menu: God Set details, Cosmic Enchantment Catalogue and Cosmic Enchanter.
- Practice menu: 1v1 Bot Duel, 5v5 Team Battle and the separate tight-cell practice test, with five difficulty profiles.

## 5v5 team-battle AI

- Bots use active pursuit, orbit/circle-strafing, short-range spacing, obstacle steering and role-specific low-health disengagement rather than the previous low-speed stop/start movement. Supports retreat earlier than attackers; tanks hold their ground longer.
- Target selection is role-specific: attackers finish weakened enemies, defenders intercept threats near allies, tanks pressure durable high-health enemies, and supports peel enemies away from teammates. Squad assignments add a capped focus-fire preference so allies coordinate on the same target.
- Combat decisions are also role-aware: defenders guard when an ally is threatened, tanks commit pressure against durable opponents, and attackers commit to finishing low-health targets.
- Each role has a different preferred engagement distance and orbit speed: supports hold farther back, tanks close in, and attackers/defenders use intermediate spacing.
- Obstructed pursuit uses bounded local A* pathfinding over loaded chunks, with one-block step-up/step-down planning and a throttled waypoint cache. Normal unobstructed pursuit does not run A*.
- The player is explicitly registered as a blue-team ally; support bots can select the player as a healing target.
- Allied bots throw actual Strong Healing splash-potion projectiles. The support role heals at a higher health threshold; other roles assist at critical health. Self-healing uses a splash potion too.
- A shared player-heal cooldown prevents all four allies from wasting potions on the same instant.
- Team-battle damage events use configurable combo-oriented knockback: horizontal 0.34, vertical velocity limit 0.38 and a 3-tick attack cooldown. These are starting values informed by public PocketMine combo-KB references, not a verified Versai preset.
- The 5v5 format is one human player plus four allied bots against five enemy bots.

## Faction Universe

- Exactly 20 persistent AI factions and 298 named AI roster records.
- Faction sizes range from 4 to 30; maximum configured faction size is 30.
- Every agent record has a role, skill rating and preferred weapon.
- Faction names, members, power, vault balance, wins, losses and breach state persist in `plugin_data/OriginalNetwork/faction_campaign.json`.
- Once per minute, two opposing factions stage a live central-Warzone skirmish with four spawned NPC combatants: two melee/ranged pairs, active target selection, movement, arrows and melee damage. Events resolve on elimination or a 120-second timeout; winners gain 100 vault value and losers lose up to 100.
- The central Warzone is a 252-block-wide circular platform with twenty radial faction lanes.
- Twenty perimeter bases have named, populated vault chests and inward-facing derp entrances.
- One visible captain sentry is spawned per base; raid defenders are spawned on demand.
- Four allied VoidLegion companions hold role-specific Guardian / Archer / Medic / Demolition formation slots behind the player, rotate those slots with player yaw, and use bounded local A* routing when direct movement is blocked.
- `/faction waypoint` sets the home respawn point; a HUD direction marker points towards the home base.
- Player inventory, armour, health, hunger, game mode and position are snapshotted/restored around raid completion, stop, death/respawn, quit and shutdown.
- `/faction raidstop` exits an active raid.

## Cosmic enchantment system

- The catalogue contains all 227 enchantment entries retrieved from the public CosmicPE wiki, including official names, descriptions, rarity tiers, maximum levels and item-slot compatibility.
- All eight rarity labels are represented: Simple, Unique, Elite, Ultimate, Legendary, Soul, Heroic and Mastery.
- The XP Enchanter uses the published primary-tier prices: Simple 400 XP, Unique 800 XP, Elite 2,500 XP, Ultimate 5,000 XP and Legendary 25,000 XP. Purchase quantities include 1, 8 and 16 books.
- Enchantment-book vouchers can be right-click redeemed or redeemed with `/ces redeem`; books have random levels and success/destruction rates.
- Enchanted books can be applied to durable gear with `/ces apply <inventory-slot>` while the book is held.
- Implemented utility items: White Scroll, Magic Dust, Randomization Scroll, Black Scroll, Transmog Scroll and Enchantment Orb.
- `/ces <item-type>` searches the official slot metadata, e.g. `/ces pickaxe`, `/ces sword` or `/ces armor`.
- All 230 CosmicPE enchantments have live effects (registry + dispatcher + calculator), not just catalogue entries. The 17 repo-custom entries are covered too (247 merged).
- Every player starts with $1,000 (wiki) and a daily `/kit starter` (food, building blocks, Special Chest with a 50% spawner chance). `/bal` alias, `/sell hand|all` at shop prices +5% (wiki buff).
- Spawners use the wiki 20-mob table (values $65,000–$5,000,000, points, HP, XP). Shop sells Mystery Spawner $3,000,000 and the cheap types at wiki values, plus TNT ($50, plugin default — wiki gives no price) and all spawner-loot sell prices (Snowman Soul $3,600 wiki, rest plugin defaults). `/f points` and `/f chunk` added.
- G-Sets use wiki Custom Armor heroic bonuses (Phantom +55% out / +25% damage taken, Engineer −35% in, Dimensional Traveler +30% out, Dragon Slayer +15%/−15%, Ranger +50% bow out / −25% bow in, Mother of Yijki −35% in, KOTH +20% PvP / +20% PvE). Ancient and Mutant are implemented (Leviathan's Curse, Scorched Ripple). Armor Set Crystals carry real per-set bonuses, Omni Crystals make a piece a set wildcard, and the Tinkerer (trade a book for Secret Dust) and Alchemist (`/alchemist combine/dust`, wiki XP/rate formulas) are implemented. Black Scroll extracted books now carry 100% destroy rate (wiki).
- The older 22 experimental definitions remain as a compatibility fallback and are not presented as the official CosmicPE list.

## Gear and healing

- Godly diamond armour: Protection IV and Unbreaking III; boots also have Feather Falling IV.
- Godforged Blade: Sharpness V, Fire Aspect II and Unbreaking III.
- Void Recurve: Power V, Punch II, Flame I and Unbreaking III.
- Faction raid kits and vaults contain splash Healing and Strong Healing potions, arrows, golden apples, God gear and diamonds.
- Faction vaults also contain book vouchers and utility scrolls, orbs, TNT Charges and Creeper Eggs.

## Commands

- `/menu`, `/hub`, `/gui`
- `/spawn` — return to spaceship spawn
- `/wild` — enter the Warzone at a random location
- `/practice bot [beginner|casual|competitive|advanced|elite]`
- `/practice team [difficulty]`
- `/practice derp [difficulty]` — separate tight-cell practice test, not the faction derp
- `/practice bot stop`, `/practice derp stop`, `/practice team stop`, `/practice leave`
- `/practice status`, `/practice ranked`, `/practice unranked`
- `/faction waypoint`, `/faction raidstop`
- `/enchanter` — open the XP Enchanter
- `/ces <item-type|enchantment-name>` — search official Cosmic enchantments
- `/ces redeem`, `/ces apply <slot>`, `/ces protect <slot>`, `/ces orb <slot>`
- `/ces dust <slot>`, `/ces reroll <slot>`, `/ces extract <slot>`, `/ces transmog <slot>`
- `/network profile`, `/network worlds`
- Operator diagnostics: `/network botcheck`, `/network teamcheck`, `/network campaigncheck`, `/network mapcheck`, `/network formcheck`, `/network enchantcheck`

## Known limitations

- The map is a new implementation based on public CosmicPE references, not an imported CosmicPE world download or exact replica.
- Twenty captain sentries are visible at bases, and four player companions follow the human player. The 298 roster records are not 298 simultaneously spawned NPCs.
- Companion and 5v5 movement use bounded local A* routing when obstructed, including one-block step-up/step-down planning. This is not full-world 3D navigation; searches are limited to a small loaded area and do not trigger chunk generation. Role-specific formation spacing is implemented; live terrain and player-controlled movement still need validation.
- Autonomous skirmishes are small 2v2 central-Warzone events, not full 298-agent faction wars or base sieges. Their NPC count is capped at four per event.
- All 230 CosmicPE enchantments have live effects — see `docs/COSMICPE-SYSTEMS-AUDIT-2026-12-11.md`.
- The derp rescue charge listener, companion follow/rescue logic, book purchasing/application and PvP procs still require a live Bedrock player integration test. Server-side smoke tests do not prove the full player interaction flow.
- No client-side cheats, injectors or memory manipulation are required for this server.

## EOTW claim-collapse engine (v0.12.16)

- `/network eotw start` locks new claims, freezes F Top values, and schedules four persistent perimeter-collapse phases at 60-second intervals (safe radii 96, 64, 32, then 0 blocks around the Warzone spawn).
- Each phase removes claim records outside the new radius, persists its stage/deadline, broadcasts the collapse and records it in server history. Restarting the server does not reset the phase schedule.
- `/network eotw stop` restores normal claim and F Top tracking. The map itself is never deleted or regenerated automatically.
- This is a claim-control finale foundation. It does not yet create a full final NPC faction war, timed loot-wave cleanup, shield mechanics, or a guarded map reset.

## Faction recruitment and vetting (v0.12.15)

- `/f apply <faction>` submits a persistent application; unrestricted `/f join` is disabled. Existing direct invitations still work through `/f invite` and `/f accept`.
- Leaders and officers review pending applications with `/f applications`, then approve or reject using `/f acceptapp <uuid-prefix>` or `/f rejectapp <uuid-prefix>`.
- `/f lff <short-note>` posts a persistent Looking For Faction listing; `/f lff` displays active listings and invite shortcuts. Listings expire after seven days.
- `/f kick <online-member>` is leader-only, cannot remove the leader, and records the decision in server history.
- Application state is stored separately in `faction_recruitment.json`; invalid files are backed up rather than silently overwritten.
- This is a basic application/vetting gate, not yet a full trust-score, chest-permission or spy/insider system.

## Validation and build

Current validation performed on Axolotl-PM 5.51.3:

- All plugin PHP files pass syntax lint.
- Practice/Bot/Enchantment domain tests pass.
- SQLite schema and persistence tests pass.
- YAML manifest/config checks pass.
- v0.12.16 is deployed and loaded by Axolotl-PM 5.51.3. Recruitment and EOTW territory services load at startup. All source PHP files pass lint; Practice/Bot/Enchantment tests, SQLite tests, YAML validation and PHAR build pass. Live Bedrock application approval/rejection, kick and EOTW phase progression still need player testing.
- Campaign smoke test verifies 20 bases, 298 roster records, populated vaults, 20 captain sentries, derp cells, water channels, arrow projectiles and TNT entity construction.
- Enchantment smoke test verifies book/voucher/gear lore, White Scroll, Orb, Magic Dust, Randomization, Black Scroll, Transmog and rescue utility item codecs.
- Native form and map smoke tests pass. The 5v5 smoke test verifies world-backed A* route generation on the practice arena, real splash-potion projectile construction and configured knockback/cooldown values on a damage event.
- A live Bedrock player interaction test remains outstanding.

Build from the server root:

```powershell
.\bin\php\php.exe -d phar.readonly=0 .\build-plugin.php
Get-ChildItem .\plugins\OriginalNetwork\src -Recurse -Filter *.php | ForEach-Object { .\bin\php\php.exe -l $_.FullName }
.\bin\php\php.exe .\plugins\OriginalNetwork\tests\run.php
.\bin\php\php.exe .\plugins\OriginalNetwork\tests\database.php
.\bin\php\php.exe .\validate-yaml.php
```

PocketMine loads `plugins/OriginalNetwork.phar`; the source folder is not loaded directly.
