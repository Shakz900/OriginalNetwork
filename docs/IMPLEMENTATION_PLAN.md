# OriginalNetwork implementation status — v0.12.14

## Implemented

### Cosmic-inspired world layout
- Separate `cosmic_warzone` world; previous practice and legacy worlds remain separate.
- Elevated spaceship spawn deck with glass cockpit, wings and gold details.
- A central water landing below the ship for the jump into the Warzone.
- 252-block-wide circular central PvP platform.
- Twenty radial faction lanes connect the Warzone to twenty perimeter bases.
- Each base faces inward toward the Warzone and has a water-fed derp chute.
- Derp cell is one block wide and two blocks high, with a lower water platform, side firing ledges and a breakable rescue gate.
- TNT Charges and Creeper Egg rescue charges work only near faction derps.
- The map is an original reconstruction based on public CosmicPE references, not an imported copy of CosmicPE's private world files.

### Faction universe and AI
- Exactly 20 persistent AI factions and 298 named AI roster records.
- Faction sizes range from 4 to 30; maximum configured size is 30.
- Each record has a role, skill rating and preferred weapon.
- Faction power, vault balance, wins/losses and breach state persist.
- Human faction invitations: leaders/officers can invite online players; invitations expire after two minutes and are accepted with `/f accept`.
- Human faction chunk claims persist by world/chunk coordinates. Leaders/officers can `/f claim` and `/f unclaim`; rival claims become overclaimable when the owner's power falls below its claim count.
- Human faction power starts at 10; a death in the Faction Warzone removes 2 power. `/f power` shows current power, claims and exposure.
- Build/break protection applies inside claimed chunks. `/f top` tracks placed spawners, obsidian, diamond, emerald, gold and iron blocks in faction claims.
- Cosmic leather GSets: dyed Phantom and Yeti four-piece sets, purchasable for 12,000 XP in the Gear menu. Full Phantom grants Speed I; full Yeti grants Resistance I.
- Hourly Envoy event places 24 physical loot chests across the central Warzone, with diamonds, golden apples, tiered book vouchers, White Scrolls and occasional Enchantment Orbs.
- KOTH event starts every 20 minutes, lasts up to 10 minutes and requires a 2-minute hold; capture rewards 500 XP, 8 diamonds, 4 golden apples and a Legendary book voucher. Bedrock actionbar shows capture progress.
- `/network eventcheck` smoke test spawns an Envoy wave and activates the KOTH beacon immediately.
- Physical autonomous 2v2 faction skirmishes spawn four NPC combatants in the central Warzone, with melee pursuit, bow kiting, arrow shots, damage, elimination/timeout resolution and persistent win/loss/vault updates. Events start once per minute while the faction world is ready.
- Twenty visible faction captain sentries are spawned at the bases and fire Arrow projectiles at nearby players.
- Up to five additional defenders spawn during a raid.
- Four VoidLegion companions follow the player in distinct role-specific formation slots that rotate with player yaw. Obstructed companion movement uses the same bounded local A* navigation as 5v5 bots.
- Medic provides healing support; Demolition opens a rescue gate when the player is trapped; Archer targets nearby rival sentries/raid defenders.
- `/spawn`, `/wild`, `/faction waypoint` and `/faction raidstop` are available.
- Player state snapshot restoration covers raid stop, win, death/respawn, quit and shutdown.

### Native UI and Practice
- Bedrock-native main, Practice, Faction, Maps and Gear menus.
- Practice 1v1 bot duels and 5v5 team battles with five selectable difficulty profiles.
- 5v5 AI now pursues targets, circle-strafes, manages distance, locally steers around obstacles and retreats at low health.
- Obstructed 5v5 pursuit uses bounded local A* routing across loaded chunks, with one-block step-up/step-down planning and throttled waypoints. Low-health retreats route away from the opponent instead of accidentally pathing back into danger.
- Role-aware target scoring differentiates attackers (finish weakened enemies), defenders (intercept enemies threatening allies), tanks (pressure durable targets) and supports (peel enemies away from teammates). A capped per-tick squad assignment bonus encourages coordinated focus-fire.
- Role-aware combat decisions make defenders guard threatened allies, tanks commit pressure against durable opponents and attackers commit to finishing low-health targets.
- Role-specific engagement distances and orbit speeds make supports hold farther back, tanks close in and attackers/defenders use intermediate spacing. Supports disengage at a higher health threshold; tanks hold pressure longer.
- Target selection weighs enemy distance and health to coordinate focus fire.
- Blue-team bots recognise the human player as an ally; support and other critically healthy allies throw actual Strong Healing splash potions at injured teammates.
- Self-healing also uses splash-potion projectiles; shared player-heal cooldown prevents potion waste.
- Team battle knockback is configurable: horizontal 0.34, vertical limit 0.38, attack cooldown 3 ticks. This is a combo-oriented starting profile, not a verified Versai preset.
- Separate tight-cell practice test; it is not presented as the faction derp mode.
- Practice Arena and derp test map are built and validated.
- Bot and 5v5 NPC construction/spawn/despawn smoke tests pass.

### Cosmic enchantments
- 227 official CosmicPE enchantment entries are catalogued with names, descriptions, eight rarity tiers, maximum levels and item-slot compatibility.
- `/ces pickaxe`, `/ces sword`, `/ces armor` and enchantment-name searches use official slot metadata.
- XP Enchanter implements published primary-tier prices and 1/8/16 book purchases.
- Vouchers, right-click/command redemption, random book levels and success/destruction rates are implemented.
- Book application, White Scroll protection, Magic Dust, Randomization Scroll, Black Scroll, Transmog Scroll and Enchantment Orb are implemented.
- Fifteen selected Cosmic enchantments have live combat procs: Confusion, Berserk, Molten, Lifesteal, Vampire, Bleed, Trap, Snare, Poison, Venom, Deathbringer, Execute, Armored, Tank and Arrow Deflect.
- The remaining 212 official entries are explicitly reference-only and excluded from random book redemption.
- The previous 22 experimental definitions remain for compatibility.

### Gear and healing
- Godly diamond armour, Godforged Blade and Void Recurve.
- Vaults include God gear, healing splash potions, strong healing splash potions, arrows, golden apples, diamonds, book vouchers and utility items.
- Raid kits include healing potions.

## Validation completed on Axolotl-PM 5.51.3

1. All plugin PHP files pass syntax lint.
2. Practice/Bot/Enchantment domain tests pass, including companion formation slot separation, yaw rotation and fallback behavior.
3. SQLite schema and persistence tests pass.
4. YAML manifest/config validator passes.
5. PHAR builds successfully.
6. Main server loaded v0.12.13 successfully on Bedrock protocol v26.60; the faction world is queued at startup, and campaign, team, bot, map, form, enchantment and world-event smoke commands passed after deployment.
7. `/network campaigncheck`: verifies 20 bases, 298 records, populated vaults, 20 sentries, derp cells, water channels, faction-world A* navigation, arrow projectiles and TNT entity construction.
8. `/network enchantcheck`: verifies voucher/book/item lore codecs, White Scroll, Orb, Magic Dust, Randomization, Black Scroll, Transmog and rescue-item codecs.
9. `/network formcheck`: native form interface and JSON payload pass.
10. `/network mapcheck`: Practice Arena and tight-cell practice map pass.
11. `/network botcheck` and `/network teamcheck`: NPC spawn/despawn, world-backed A* path generation, healing-potion projectile construction and configured team knockback event values pass.
12. `/spawn`, `/wild`, `/enchanter`, `/ces` and `/network eventcheck` command registration verified; the event smoke test spawned 24 chests and started the central KOTH beacon.

## Remaining work

1. Live Bedrock player integration: open forms, use /spawn and /wild, observe companions, enter derps, use TNT/Creeper Egg, redeem/apply books, trigger combat procs, raid, loot, die/respawn and verify state restoration.
2. Implement individual combat procs for the remaining 212 official enchantments.
3. Live-test companion formation spacing, combat positioning and obstacle routing; the role-specific formation slots and bounded local A* routing are implemented but not yet validated with a human player.
4. Expand physical autonomous battles beyond capped 2v2 central-Warzone skirmishes into full faction raids, base assaults and siege objectives.
5. Complete the wider Cosmic faction progression layer: persistent faction points, AI faction claims, allies/truces, shields, raid windows, siege objectives, Outposts, AI-contested KOTH/boss events and seasonal payouts. Human claims, death power, placed-block-value F Top, timed KOTH and hourly Envoys are implemented.
6. Implement competitive custom cannon/sand simulation, obsidian durability tiers, season grace periods and base-wall regeneration.
7. Add Masks, Gear Crystals, Titan attributes, Inventory Pets, quests, Cosmic Crates, rank vouchers and cosmetic progression.
8. Build the player economy: /shop, persistent balances, auction house, escrow-backed /trade and AI market agents.
9. Implement Outposts, bosses/dungeons, AI-contested KOTH, AI faction claims/building/raids and full seasonal F Top payouts.
10. Expand the AI population from lightweight roster records and a small active NPC budget into persistent persona-driven agents with unique skins/ranks, offline progression, resource gathering, base construction, market activity and coordinated Warzone decisions. Current 298 records are not 298 simultaneously spawned human-like NPCs.
11. Continue visual map refinement from public references. No official downloadable CosmicPE world file was located, so the current world is an original reconstruction.

## Performance design

- 298 faction agents remain lightweight persistent records.
- Twenty faction captain sentries are active; four companions are spawned per player in the faction world.
- Up to five extra raid defenders spawn on demand.
- Derp currents update every five server ticks; faction waypoint/sentry/companion logic updates once per second; 5v5 combat steering updates every two server ticks while a match is active.
- Four-NPC autonomous skirmishes run one at a time; the next event is queued every 1,200 server ticks (one minute) after the Warzone world is initialized.
- The central Warzone chunks are populated once and the platform uses a persistent marker to avoid rebuilding the full disk on every boot.
- Do not raise active NPC counts without profiling the target PC.

## New feature directive — persistent memory, drama and EOTW

A full developer specification has been added at docs/FEATURE_SPEC_MEMORY_DRAMA_EOTW.md. It defines persistent agent memory and grudges, evidence-based player reputation, 5–10 server celebrity personas, faction rivalries and LFF/insider drama, escrow-gated mercenary contracts, an EOTW season lifecycle with guarded map reset, and a permission-gated Bedrock Admin Control Panel with offline protection, live AI difficulty and forced Envoy/KOTH controls.

**Status: partially implemented across v0.12.14–v0.12.18.** Persistent history, agent memories, six celebrity profile records, lightweight faction drama, admin controls, and a persistent application/LFF vetting workflow are implemented. Probabilistic AI insider/spy behaviour, escrow-backed mercenaries, autonomous celebrity NPCs, and the complete EOTW lifecycle remain outstanding. Basic trusted outsider chest access and auditing are implemented in v0.12.17. Offline protection must be enforced at the raid/claim mutation boundary, and EOTW must never wipe a world without explicit confirmation and backup.

## v0.12.19 — direct AI companion squad orders

- Existing four deployed VoidLegion companions now support `/f order follow`, `/f order hold`, and `/f order guard`.
- Follow maintains the existing player-relative formation; hold stops companion movement; guard anchors the squad formation at the command location.
- Existing medic, guardian, archer and demolition support routines remain active while the squad is ordered to hold/guard.
- Orders are session-scoped and reset when the squad despawns; persistent roster recruitment and equipment management remain future work.

## v0.12.18 — persistent cash wallet foundation

- Added a persistent cash ledger with bounded transaction history and atomic save-before-notify transfers.
- `/money` and `/balance` display wallet cash; `/pay <player> <amount>` and `/money pay` transfer to online players.
- `/eco give|take|set <player> <amount>` is admin-only and records each adjustment.
- Balances start at zero. No fake earning loop has been added: shop sales, quests, auction-house settlements and mercenary escrow must call this ledger when those systems are implemented.
- XP remains a separate progression currency; this cash ledger does not convert or overwrite vanilla XP.

## v0.12.17 — faction container trust and access audit

- Added persistent per-faction trusted-user grants for claimed Warzone chests, trapped chests and barrels.
- Faction members retain access; leaders/officers can grant or revoke an online outsider using `/f trust <player>` and `/f untrust <player>`.
- Unauthorized interaction is cancelled and recorded in a bounded persistent access audit; leaders/officers can inspect `/f audit`.
- Claim ownership is resolved by the block's world and chunk; unclaimed containers and containers outside the Factions world are unchanged.
- This is a first permission/vetting layer, not yet a probabilistic AI insider. Inventory-open and double-chest edge cases still need live Bedrock verification.
- Validation: PHP lint, domain/database tests, YAML validation and PHAR packaging passed for v0.12.17.

## v0.12.16 — persistent EOTW claim collapse

- Added four-stage EOTW claim collapse with persistent phase/deadline state, safe radii 96/64/32/0, claim locking, and frozen F Top wealth accounting. Phase announcements and audit records are written to history.
- Stopping EOTW restores claim and F Top tracking. No world deletion or automatic map reset is performed.
- Validation: full PHP lint, existing domain/database tests, YAML validation and PHAR build; server startup smoke check required. Still outstanding: EOTW loot waves, shield handling, final AI faction battle, final payouts and explicit backup-confirmed map reset.

## v0.12.15 — faction recruitment and roster controls

- Added persistent faction applications with leader/officer review, approve/reject, and a public LFF board. Applications are keyed by UUID and survive restarts.
- Disabled unrestricted `/f join`; online invites remain an explicit acceptance path.
- Added leader-only member kick with history audit; the leader cannot be kicked.
- Validation completed: full PHP lint, Practice/Bot/Enchantment tests, SQLite tests, YAML validation and PHAR build all pass. Axolotl-PM 5.51.3 loads v0.12.15 successfully; `/faction` help confirms the new command surface and `/list` confirms 0/8 players. Live Bedrock application acceptance/rejection still needs player testing.
- Still outstanding: chest-level member permissions, vetted insider/spy behaviours, trust scoring, mercenary escrow and complete EOTW engine.

## v0.12.14 — implemented first slice of memory/drama/control systems

- Added versioned, bounded persistent server event journal and per-agent memory store in `server_history.json`; invalid save files are retained as timestamped backups before a clean initial state is created.
- Successful raid defender kills now write a memory against the exact agent ID, raise the killer's tracked reputation, create a faction revenge mark, and broadcast a grudge callout. Successful raids and KOTH captures are journaled.
- AI-vs-AI skirmish results now update persistent rivalry scores between the two faction IDs.
- Added six data-driven celebrity persona records, periodic persona-style global chat callouts, and low-frequency simulated faction member departures with LFF announcements.
- Added persistent admin controls in `admin_controls.json`, a Bedrock Control Panel at `/network control`, server-empty offline simulation pause protection, manual event starts, and four difficulty tiers that scale faction arrow damage live.
- Added `/network history`, `/network memory <agent-id>`, `/network celebrities`, `/network bounty`, `/network simulation pause|resume`, `/network event envoy|koth`, and `/network eotw start|stop|archive`.
- EOTW state and season archive exist; claim collapse, EOTW wave scheduler, automatic season map reset, mercenary escrow, true insider chest access, full recruit/vetting and custom celebrity skins remain unimplemented. Do not describe these as complete.
- Validation: all plugin PHP files linted; existing Practice/Bot/Enchantment tests passed; SQLite tests passed; YAML validation passed after updating expected plugin version; PHAR built; Axolotl-PM 5.51.3 loaded v0.12.14 successfully; live console checks passed for history persistence, control settings, simulation pause/resume, Envoy and KOTH force-starts.


## v0.12.20 - persistent social simulation foundation

- Added a versioned persistent social data store with bounded recent-event and conversation history.
- Added player reputation scores (default 50/100), capped from 0 to 100, with /network rep and /network rep <online-player> lookup.
- Added six distinct NPC chat personas and contextual responses to player chat, including trade, middleman, reputation, KOTH, LFF, raid and fight topics.
- Replies are delayed through the PocketMine scheduler and rate-limited; all chat/world mutations remain on the main thread. No synchronous LLM/network request is made.
- This is a deterministic dialogue foundation only: no live LLM, player-to-NPC private messaging, item trading, scam execution or escrow settlement is implemented yet.
