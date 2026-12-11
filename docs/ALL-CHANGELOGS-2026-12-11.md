# CosmicPE Wiki — All Changelogs (Consolidated Reference)

Compiled 2026-12-11 from the public CosmicPE Wiki only.

- Index: https://wiki.cosmicpe.me/wiki/Changelog (512 lines, read in full)
- Individual pages: https://wiki.cosmicpe.me/wiki/Changelog:YYYY-MM-DD
- 46 dated entries, newest first, every item transcribed faithfully with exact numbers kept.
- This is a REFERENCE document only. It makes no claim about OriginalNetwork — do not treat any item here as verified against our server.
- Caveats:
  - The index page itself truncates some entries (e.g. "3 entries were not displayed" on 2024-02-01, "8 entries" on 2023-10-27, "9 entries" on 2020-07-31, and smaller counts on several 2021 dates). The individual pages were read in full by the readers and returned complete text; where an individual page was itself short, that is recorded as-is.
  - The "Published" timestamp on each wiki page is the wiki import/publish time, not the changelog date.
  - 2025-08-05 claims "(4)" Item Mods but names only 2.
  - 2020-09-24: the Holy White Scrolls bullet ends mid-sentence in the page text ("...and the item's corruption,") — transcribed exactly as shown.

---

## 2026-04-04

Source: https://wiki.cosmicpe.me/wiki/Changelog:2026-04-04

- /dil: Introduced a new command to view personal death inventory logs.
- B2 Bomber, Cowification, Death Coffin, Destruction, Dimensional Traveler ability, Hellfire, Infernal, Party Killer (Shockwave effect), Self Destruct, Titan Pet (Shockwave effect) now damage non-players.
- Raiding: Logging out in enemy raid claim immediately teleports player to spawn.
- Bug fix: Death Coffin, Double Strike enchantments were (largely) non functional.
- Bug fix: Dimensional Traveler ability did not do any meaningful damage.
- Bug fix: Ender pearls teleported few blocks away from site when travelling along +x or +z directions.
- Bug fix: Falling sand and TNTs phased through unloaded chunks.
- Bug fix: Ouranos titan attribute was non functional.

## 2026-03-28

Source: https://wiki.cosmicpe.me/wiki/Changelog:2026-03-28

- Bug fix: /icf occasionally prevented play due to "You are in an ongoing item flip with xyz."
- Bug fix: Execute, Permanent Execute had severely reduced proc rates.
- Bug fix: Exterminator enchantment had inverted logic and silenced all enchantments except the 3 it was supposed to.
- Bug fix: KOTH awarded the winning faction 2 KOTH points.
- Bug fix: KOTH escape phase did not combat tag capturer.
- Bug fix: Outpost (Vanilla) gave 3x XP from /tinkerer instead of 2x.
- Bug fix: Outpost (Vanilla, Trainee) spawner reward made rates slower instead of faster.
- Bug fix: Reflective block only worked while sneaking instead of having higher proc rate while sneaking.
- Bug fix: Self destruct TNT dealt extremely low damage.
- Bug fix: Timeless Dragon Minion often died to fall damage from spawning high in the sky.
- Bug fix: Timeless Dragon Minion and Yijki World Destroyer Minion wore at-most 1 armorpiece.
- Bug fix: Tombstone Anvil displayed incorrect armor damage reduction values in chat.
- Bug fix: Warlord CKit gave unattainable item mods.
- Cosmic Settings (/settings): Added ability to toggle texture of held-item.
- KOTH: Upon capturing, a 1-minute combat timer is now set on the capturer.
- /f tl now spawns a temporary waypoint to the target's location.

## 2026-03-16

Source: https://wiki.cosmicpe.me/wiki/Changelog:2026-03-16

- Loot Tables: Increased chance of getting higher tiered items in Envoys & Space Chests.
- Loot Tables: Increased spawn rate of Legendary, Elite and Ultimate envoys.
- Item Mods: Added the following Item Mods: Hazmat Boots, Utility Belt, King's Sceptre.

## 2025-08-20

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-08-20

- Bug fix: /bah GUI did not register clicks due to frequent item updates.
- Bug fix: /pv search functionality skipped certain items (was inaccurate).
- Bug fix: Auction house sometimes displayed an incorrect listing.
- Bug fix: Certain combat items did not work whilst right-clicking terrain.
- Bug fix: Dueling with a spawn-confined player resulted in loss of items.
- Bug fix: Gen buckets were not placeable 1 block away from enemy chunk.
- Bug fix: "Mute spawner entities" server setting muted entities despite being disabled.
- Bug fix: Obsidian could not be bought from /shop GUI.
- Bug fix: Players could purchase points multiple times in the day by viewing /fp buy UI at the same time.
- Bug fix: Resource pack caused random freezes during gameplay.
- Bug fix: Server kicked players for 'Packet processing error' while breaking blocks along the chunk borders of protected territory and non-protected territory.
- Bug fix: Stitches pet worked on other players in Arcade 1v1.
- Bug fix: Yeti axe dealt more durability damage than stated.
- Emojis: Added auto substitution for 'cya', 'gg', 'kekw', 'kms', 'lol', 'shh', and 'xd'. This feature can be toggled in /settings.
- Faction action: Added "TP Neutrals" - teleport a non-enemy to claim (default: usable by the leader only).
- Faction points: buffed progression algorithm for KOTH and stronghold.
- Faction points: nerfed progression value for custom blocks and spawners.
- Iron doors can once again be opened with hand.
- TPA/TPAHere: Strengthened edge-cases when leaving/joining factions during teleportation.

## 2025-08-05

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-08-05

- Created CosmicPE Wiki for better documentation and centralisation of information.
- Added /f roster — a way to let certain players join the faction without an invitation.
- Added /f shield.
- Added faction logs for /f invite, /f roster add, and /f roster remove, /f shield.
- Introduced a new points-based /f top system, check out the full details on the CosmicPE Wiki -> Faction Overview.
- As we have switched to points-based /f top, max spawner stack size has been reverted to 10.
- Added /warp arcade: A closed space for 1v1s, team pvp, and EVENTS.
- Added Hardpoint.
- Added Destroy the Core.
- Bug fix: Cursed block pet would not give back permanent buffs after 10s.
- Overclaim connectivity requirement is eased — any claim with 1 unconnected side is eligible (previously only claims with 2-3 unconnected sides were eligible).
- Reduced GUI animations in Auction House, Cosmic Stellar-Well.
- Removed /nether.
- Server location: We have relocated all our servers from the EU to the US.
- Stacked stones can now be directly placed in the Stellar-Well.
- Heroic Stellar Well Stones will now only roll jackpot loot.
- Heavily reduced the max stack size of Heroic Stellar Well Stones from various sources.
- Reverted to a previous /end map.
- Added the following Item Mods (4): (Mutated) Blood Diamond Amulet, (Mutated) Whisk Taker, with more to be added every week. (Page says "(4)" but names only these 2.)
- Added custom models and textures for some Armor Item Mods. We will eventually add custom models for all armor Item Mods.
- Added custom models for weapon Item Mods. Weapon models can be disabled with /tbd.
- Added 2022, 2023 and 2024 Cosmic Crates.
- Removed Wool, End Stone and Sand Stone variants from /genbucket.
- Removed the ability to /tinker armor set pieces into single crystals to ensure steady map progression.

## 2025-02-13

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-02-13

- NEW LOOTBOX INBOUND! The Shard Merchant has yet another offer this week! Test your luck with the new Lootbox: Be Mine Box now available until EOTW!
- Bug fix: Armor stands could be placed in enemy territory.
- Bug fix: Cursed block pet would not give back permanent buffs after 10s.
- Bug fix: Item /filter would not preserve upon rejoining server.
- Loot Tables: Added quad crystals to heroic envoys.
- Loot Tables: Removed double crystals from heroic envoys — triples and quads only from heroic envoys.
- Loot Tables: Added quad crystals (high drop chance) to KOTH Lootbag and Timeless Dragon.
- Loot Tables: Gave timeless dragon a high chance to drop monumental mystery crate.
- Loot Tables: Added double and triple armor crystals to godly chests.
- Loot Tables: Added crystal extractors to legendary and godly chests.
- Loot Tables: Added quad crystals to /bah.
- Loot Tables: Improved /end envoy loot.
- Loot Tables: Significantly reduced the chance of single item mods appearing on bah.
- Loot Tables: Resolved an issue with Perfect KADP DADY Armorset lootbox causing crystal lore to persist after crystal extractor had been used — for those affected please make a ticket.

## 2025-02-07

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-02-07

- NEW LOOTBOX INBOUND! The Shard Merchant has yet another offer this week! Test your luck with the new Lootbox: The Incident now available until next week!
- Combat: Reduced tick damage from various sources (incl. bleed and nature wrath).
- Crystal: Buffed phantom armor Crystal to +12.5%.
- Discord Nitro: Added automatic distribution (and withdrawal) of nitro cape and lootbox to nitro boosters.
- Item Mod: Removed Inverted Knockback ability of Party Blade.
- Loot Tables: Reintroduced armor set crystals.
- Loot Tables: Improved heroic envoy loot.
- Loot Tables: Added double and triple (rarer) crystals to heroic envoys.
- Loot Tables: Gave triple crystals a slightly higher drop chance in KOTH Lootbag and Timeless Dragon.
- Loot Tables: Added single armor crystals to godly chests.
- Loot Tables: Gave timeless dragon a high chance to drop heroic envoy loot.
- Loot Tables: Gave KOTH Lootbag a high chance to drop heroic envoy loot.
- Loot Tables: Significantly Improved /bah loot.
- Loot Tables: Improved /end envoy loot.
- Loot Tables: Re-introduced Amulet of Corruption into various loot tables.
- Tinkerer: Re-introduced ability to tinker armor set pieces for 20% armor crystals.
- Extra Note: We are softly re-enabling crystals this map to examine their performance for their potential formal re-introduction next season.

## 2025-01-30

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-01-30

- NEW COSMIC CRATE INBOUND! The Shard Merchant has yet another offer this week! Test your luck with the new COSMIC CRATE: FEBRUARY 2025 now available!
- Bug fix: Block outline would not be displayed when using creeper eggs and potatoes in other's claims.
- Bug fix: Envoys could not be broken.
- Combat: A sound is played when a holy white scroll negator (or the likes) procs.
- Duels: Players can now spectate ongoing duels using /duel spectate.
- Faction: All successful custom item interactions against blocks are now logged (incl. creeper egg and chunk busters).
- Space Chest: Reworked animation to complete faster.

## 2025-01-23

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-01-23

- NEW LOOTBOX INBOUND! The Shard Merchant has yet another offer this week! Test your luck with the new Lootbox: KEKW now available until next week!
- Bug Fix: Creepers (from creeper eggs) would fall too fast.
- Bug Fix: Redstone dust obtained from uncrafting redstone blocks would not function correctly.
- Bug Fix: Yeti '50% Phoenix Feather Negation' would work against Abyssal stronghold capturers.
- Chunk Buster: A bypassable warning is shown when used in chunks with special blocks (previously, this warning was not bypassable).
- Faction: /f focus arrow no longer appears over disguised players.
- Faction: Upon death, players cannot teleport back to raid claims for 15 seconds.
- Loot Tables: Added 2020 Halves to end envoys.
- Loot Tables: Added randomization scrolls to envoys and space chests.
- Loot Tables: Increased 2020 /cc drop rate from Timeless Dragon.
- Loot Tables: Increased Rarity of 2019 Halves in Envoys and Space Chests.
- Loot Tables: Slightly buffed legendary/godly space chests & envoys.
- Monster Spawner: Ability to break spawners is disabled while under raid.
- Pressure Plate: Mechanism is now disabled in raid claims.

## 2025-01-19

Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-01-19

- Bug fix: Raid sessions were not properly triggered, causing players to use gen buckets in base claims whilst being raided.
- Bug fix: Repeaters would randomly stop functioning.
- Faction: Increased max faction power from 100 to 150 per player.
- Gen Bucket: Increased speed of sand gen buckets when used in raid claims.
- Redstone: Fixed bug causing repeaters to randomly stop functioning. (The repeater bug appears twice on the page — once as a "Bug fix" line and once as a "Redstone" line; both transcribed as written.)

---

## 2024-12-12 — Back to our Roots! | Spirit Map #2

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-12-12

- /f chunk: spawner value breakdown is now shown (previously value breakdown by entity type was not shown).
- /f potential: added command to list your faction's current spawner value and max potential spawner value.
- /f setwarp: passwords can now be set to warps using /f setwarp [password] — remember: commands are logged and exportable on-demand (do not use your actual account passwords!).
- /f title: added back ability to assign titles to faction members (your titles will not appear to other factions in /f info).
- /f top playtime: added command to list your factions members by most playtime.
- /f top spawnercontrib: added command to list your factions members by most spawner value contribution.
- /jackpot: raised the ticket cap — maximum purchasable tickets now scale by planet age (previously 1,000).
- /perks: added command to list your unlocked (and locked) rank perks.
- /suicide: brought back ability to commit suicide (useful when in hostage situations).
- /waypoint: players can now set multiple waypoints but have only 1 active at a time (previously only 1 waypoint was allowed).
- Bug fix: cannoning inconsistencies occurred based on location of cannon and redstone wiring.
- Bug fix: redstone ticks were miscalculated in various situations.
- Faction: /f top is now based off spawner value alone.
- Faction: base claims will combat-tag players for 30s instead of 15s.
- Faction: claims >35 chunks away from core will automatically be considered a raid claim (previously all claims connected to core were considered base claim).
- Faction: raid claims appear dark-green in /f map (previously green colored).
- Faction: raid claims expire after 8 hours (previously 24 hours).
- Faction: spawner value accrues over a 14 day period (previously value applied instantly).
- Faction: spawner value accrues after grace period only.
- Grace: gen buckets and chunk busters will be disabled once grace is concluded — we will monitor this change and will provide an update in the future.
- Loot Pool: decreased rarity of heroic upgrades.
- Loot Pool: slightly increased rarity of (heroic) black scrolls.
- Loot Pool: slightly increased rarity of heroic armor sets.
- Loot Pool: limited sources of stellar stones and pebbles while locked on /milestone — you will still receive stones from Lootboxes and CC's that have them.
- Loot Pool: removed explosive snowballs from various cosmic crates.
- Loot Pool: increased rarity of certain custom blocks.
- Loot Pool: slightly increased rarity of phoenix feathers.
- Loot Pool: slightly increased rarity of heroic pets.
- Loot Pool: slightly decreased rarity of pet eggs.
- Loot Pool: resolved some cosmic crates not giving items.
- Loot Pool: slightly scaled down end envoys.
- Loot Pool: added higher variety of items to end envoys.
- Loot Pool: slightly nerfed timeless dragon loot.
- Milestone: starting enchant limit increased to 7.
- Milestone: /end milestone unlocked on day 3.
- Milestone: ruins unlocked on day 14.
- Milestone: heroic envoys unlocked on day 21.
- Obsidian: Hand-placed obsidian requires a 5m period before becoming 4/4 durable (previously, obsidian instantly gained 4/4 durability on placement).
- Redstone: introduced basic redstone comparator behaviour.
- Soul Gems: moving gems outside hotbar will not disable soul mode (previously soul mode would disable if gem was moved).
- Spawner: max block stack size has been increased to 40 (previously 10).
- Spawner: to make it easier to pickup dropped spawners, stack of spawners are dropped upon being broken (previously each spawner would drop individually instead as a stack).

## 2024-11-21

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-11-21

- /filldebug: /fill but outputs debug messages (to understand why /fill might have failed).
- /shop: added ability to purchase inventory/stack from command (/shop tnt inv, /shop tnt stack).
- Bug fix: /fill would sometimes not work.
- Bug fix: /f chunk resulted in a crash.
- Bug fix: Incorrect durability value was displayed in inventory when custom armorset models were equipped.
- Phoenix Feather: Death from falling in the void no longer activates feather.

## 2024-11-14

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-11-14

- /bah: Reduced GUI switching/reopening by reusing same inventory.
- /bah: Removed ability to place bid using command /bah bid.
- /fill: Removed 64 dispenser max limit.
- /filter: Reduced GUI switching/reopening by reusing same inventory.
- /quest shop: Reduced GUI switching/reopening by reusing same inventory.
- /tinkerer menu is now reusable — it does not close after completing a trade.
- Bug fix: Absolute Domination would not negate armorset protective abilities.
- Bug fix: Bat /disguise would not be visible.
- Bug fix: Infinite Luck would not negate armorset protective abilities.
- Bug fix: Item Mod (Party Blade) would not invert knockback from Knockback enchantment.
- Faction Focus: /f focus now unfocuses previous target (/f unfocus is not needed).
- Faction Log: /f ban and /f unban are now logged.
- Holy White Scroll: Items will no longer persist when loot gets teleported to the last attacked player during void damage.
- Interstellar Black Market: Reduced GUI switching/reopening by reusing same inventory.
- Inventory Pet: Pets on cooldown turn into wither skulls in player inventory.
- XP Bottles now support the quick-redeem server setting.

## 2024-11-07

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-11-07

- Bug fix: Bleed effect (and other custom damage sources) resulted in reduced knockback.
- Bug fix: KOTH lootbag gave 2x '0x Air' upon closing after countdown to 0.
- Bug fix: Phantom armorset reduced incoming damage instead of increasing.
- Bug fix: Sweeper would sometimes fall from the spaceship into the warzone.
- Dimensional Traveler Armor Set no longer features 50% holy white scroll negation.
- Enchanted Books now display their Max Level in lore.
- Frozen stronghold perk is no longer restricted to /end.
- Gen buckets: added slabs and ice to /genbucket /shop.
- Milestone: Brought stellar-well requirement down to 8 days.
- Tweaked progression algorithm for faction points from bosses, envoys, and stronghold.
- Vengeance Mask perk is no longer restricted to /end.

## 2024-10-24

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-10-24

- Added Chunk Busters — an innovation and convenient way to clear out chunks fast with no manual labour!
- Added 4x Chunk Busters to Vote Lootbox.
- Base/buffer rule limitations: Reverse Layers are limited to 10 per base. Sand walls need to be limited to one per chunk. A total of 20 in max buffer!
- Added Mystery Lootbox II to bring previously unobtainable Lootboxes into the item pool.
- Added Exotic Mystery Crate II to bring previously unobtainable 2021 /cc's into the item pool.
- Revamped KOTH Lootbag.
- Increased KOTH Lootbag Items to 10.
- Removed KOTH Lootbag from all other loot tables and lootboxes.
- Adjusted the rarity of various items with the intention of making them a bit more valuable throughout the map.
- Added Monumental Mystery Crate. Includes 2022 /cc's onward.
- Added a 3 day expiry to all Faction Point Notes.
- Faction Points are no longer combinable.
- Removed Heroic Dragon Slayer Upgrade from all Loot tables.
- Increased drop rate of various items in Timeless Dragon loot pool.
- Increased drop rate of various valuable items in higher tiered Space Chests and Envoys.
- Adjusted the rarity of various items to make them more attainable throughout the map.
- Added 3 new /duel maps: Sanctum of Dawnfire, Sanctum of Frozen Spires, Sanctum of Highland Peaks.
- Removed optional faction point requirement in /fund with the intention of making the map scaling less accelerated.
- Renamed /fund to /milestone.
- On claiming a faction land, players will be notified in chat about the type of claim (core, premium, base, or raid).
- /f focus arrow now appears even through walls.
- /f showclaims now lists the type of claim (core, premium, base, or raid).
- Removed /warp battlefield.
- Heroic Envoys have been added to /milestone.
- Heroic Envoy Boss now spawns at LMS.
- Heroic Envoys have been updated. Upon reaching Heroic Envoys /milestone, both /end and Warzone envoys will have a 5% chance to spawn a Heroic Envoy alongside them. In these scenarios, Heroic Envoy Chests will spawn in less quantity.
- Heroic Envoy Boss will summon ONLY Heroic Envoys upon death.
- /f unclaimall is now disabled after a period of 1 weeks (planet/age).
- /f action: coleaders no longer by default have access to downloading logs, setting /f invite to open, /f rename, and /f label.
- /f action: removed permission for /f disband (only the leader may disband the faction).
- Raid Status: If an enemy shoots a TNT in your faction's claim, the claim will be on 'Raid Status' for 15 minutes. While on 'Raid Status' you cannot use Gen Buckets in that claim. Additionally, you cannot unclaim that claim either. You may still place and break blocks in claims with an ongoing 'Raid Status'.
- Cosmo-Slot Bot renamed to Cosmic Stellar Well (partnership initiatives).
- Stellar Well Stones (previously Cosmo-Slot Bot Tickets) now expire after 3 days by default.
- Shard pricing reduced on webstore: Shards (5x): 4.99 USD -> 3.49 USD (save $1.50); Shards (10x): 8.99 USD -> 6.49 USD (save $2.50); Shards (30x): 25.99 USD -> 20.99 USD (save $5.00). Players who purchased Shards last season receive additional Shards as compensation at the start of this season.

## 2024-03-25

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-03-25

- Arcane Creepers now update nearby water blocks.
- Fixed bug: Infinite Luck IV does not negate Yijki ability.

## 2024-03-14

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-03-14

- /f unclaimall now deducts 30 pct faction points upon execution, followed by increments of 4 pct every hour (30pct, 4pct, 8pct, 12pct, etc.).
- Anti-TNT Forcefields are once again vulnerable to creeper explosions occurring outside water.
- Escapist Pearls no longer work in faction claims (except for premium claims).
- Fixed bug: Ability to throw pearls during duel countdown.
- Fixed bug: Custom blocks and Mob Spawners broken underwater do not drop items in few situations.
- Fixed bug: Pearls could not be thrown when near the world border.
- Fixed bug: Placing ticket with an expiry date in /slot machine removes the expiry date.

## 2024-03-07

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-03-07

- There will be no new Lootbox this week. The purchase limit on March 2024 has been reset as well as your /slot Meta Chance. The Lootbox intended to be released today can be viewed at the Lootbox Merchant at /spawn. Items are subject to change.
- /near displays players sorted by distance.
- Added Kurapika and Kurapika Manga capes. (@That1GreenGuy).
- Core Chunk breaches are now broadcasted in public chat (use /stfu to toggle these messages).
- Creeper explosions now break custom blocks and containers (chests, barrels, etc.) underwater (1-block blast radius).
- Faction upgrades no longer yield faction points as a reward.
- Fixed bug: Dispensers and Pistons change their facing direction a split-second after placement.
- Fixed bug: Escapist Pearls did not mention their ability to phase through players.
- Fixed bug: Item Mod (Corpse Grinder) +15% outgoing damage was effective against non-player entities.
- Fixed bug: Piston heads were not visible when extended.
- Reduced Yeti's attack speed bonus by 50%. We are still looking into buffing other armorsets and bringing them up to speed.

## 2024-02-01

Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-02-01

- Added /currency — all your currencies in one place.
- Added /pv search <...phrase> — search for items across all vaults. Items are searched case-insensitively for the occurrence of all specified phrases. Use double quotations ("") to match multiple consecutive words. Example: /pv search death god searches for items containing both 'death' and 'god' phrases; this will match an item containing 'Death God' in their name/lore, and also an item containing 'Death Coffin' and 'Godly Overload' (in no specific order) in their name/lore. /pv search "death god" searches for items consecutively containing the words 'fallen hero' [as written on the page]; this will only match items containing 'Death God' in their name/lore.
- Added compass bar (can be toggled through Cosmic /settings).
- Added player logs for /sethome and /deletehome — makes past homes and deleted homes more accessible, especially in situations when homes on enemy territories are auto-deleted.
- Faction default capacity has been lowered from 20 to 15 players (upgradable to 25 through /f upgrades).
- Fallen Heroes now de-spawn after 1m 30s of inactivity and are available in player's /collect.
- Item Mod custom textures have been disabled until further notice (while we work on tweaking the first-person swinging animation).
- Items dropped in void in /end will now always land on the closest surface instead of being consumed by void.
- Loot Tables: Chance of obtaining Cosmo-Slot Bot Ticket from various loot tables were reduced.
- Strongholds under attack will periodically warn the previous capturer of the progress regardless of whether they are near the stronghold. Use /notif stronghold to hide this message.
- Bug fix: Detonate enchantment sometimes breaks blocks in the wrong direction.
- Bug fix: KOTH rainbow armor rubber-bands when attempting to unequip.
- Bug fix: Jackpot double-counting winnings.
- (Index note: this date's index summary said "3 entries were not displayed"; the individual page returned the full list above.)

## 2023-10-27 — Jungle Planet | BETA Release

Source: https://wiki.cosmicpe.me/wiki/Changelog:2023-10-27

- Challenges added: Most /end Envoys Broken; Most Items Bought on /bah; Most Money Spent on /bah; Most /lms Envoys Broken; Most Players Knocked in /end; Most /slot Tickets Rolled; Most Time Spent in End; Most Time Spent in Warzone; Most Titan Attributes Levelled.
- Custom Blocks: Added Cosmic Barrel (can be purchased in /shop). Cosmic Barrel advantages: better alternative to collection chests, makes them redundant; less chests = better FPS; dynamic texture indicating total price of items in the chest — an iron ring indicates the barrel contains items worth a total of $1m or less, a gold ring indicates $1m or more, a diamond ring indicates $10m or more; instantaneous /sell all; one block that does it all — no collection chest spam, no atm machines, no atm safes. Removed ATM Machine, ATM Safe, Collection Chest.
- Custom Kits (/ckits): Custom Kits are upgradable kits that allows you to unlock attributes which increase your chance at better items. This can include better Item Mods, enchantments, and much more! Visit the CosmicPE Dummies Guide to learn more.
- Duels: Cosmic Dueling is the test of skill against players in the PvP aspect of factions.
- Emojis: fresh set of emojis introduced for in-game chat; can decorate scoreboards and signposts; obtainable 'Emoji Packs' to be introduced; view via /emojis.
- Enchantments: "Dimension Rift" no longer works in /end.
- Gen Buckets: advanced Cosmonaut building tools used to automatically generate specific blocks at a fixed rate and range to help establish bases at a faster pace.
- Item Flip: identical to a traditional Coin Flip however instead of wagering money you can wager items!
- Health Bars: All healthbars use "|" in place of "❤" symbol to denote health; player healthbars use 60x "|" instead of 8x "❤"; healthbars no longer display health amount; healthbars display a buffered health loss (with a 15-tick buffer duration) in yellow; healthbars display buffered health loss amount towards the right side of the healthbar.
- Item Mods implemented: Amulet of Kings, Anti Corona Mask, Autumn Amulet, Baby Reindeer, Blade of Darkness, Blighted Life Support, Bug-Out Bag, Calculator, Cosmic Key, Drinking Helmet, Grim Axe, Grim Cloak, Heartbreaker, Icicle Amulet, Jelly Roll, Keg, Luau Lei, Matrix Master Belt, Momento Mori, Morningstar, Pepe Clapper, Pie Belt, Rose Amulet, Royal Belt, Sack of Goodies, Shock Therapy, Silent Death, Snowflake, Spinal Tap, Tactical Belt, Teddy Slippers, The Crumble, Tiki Mask, Trident of the Deep.
- Logging Improvements: Added "Custom Block Action" faction log to track actions such as selling cosmic barrels, placing and taking item out of consecration altars, pet incubators etc.
- Ocean Chunk Busters: advanced Cosmonaut nuking tools used to obliterate entire chunks of water to save time and begin the trenching process sooner instead of manually removing water with sponges.
- /render preferences: new toggle "Defer Rendering" (enabled by default). Instead of rendering custom blocks when a chunk is rendered, "Defer Rendering" defers it until you are within 1 sub-chunk of the custom block. NOTE: "Defer Rendering" only defers rendering and does not affect un-rendering.
- Vote Store: new method to get exclusive in-game packages in return for voting for CosmicPE and receiving Vote Points, purchasable on the CosmicPE Website at https://cosmicpe.me/client/factions/votestore/. Items: Coin Flip Tax Reduction (for 1 day) (-2.5%); CosmicPE Graphics (CosmicPE logos, backgrounds, and more); Cosmo-Slot Bot Ticket Scraps (3x); Gaming Chair Disguise (for 3 days); Near Upgrade (for 12 days) (128 block radius); Ocean Chunk Buster (2x); Startup Fund ($100,000).
- Behaviour changes:
  - /craft is an alias for /workbench.
  - /near's distance has been increased from 48 blocks to 128 blocks. Prior to this change, Ghostly Ghost II and Ghostly Ghost III were redundant.
  - /tpahere displays whether the target location is a pvp-enabled or a pvp-disabled zone.
  - All players can use /envoy (regardless of rank).
  - Blackout once again negates anti-mkit crystals.
  - Coin Flip Tax rates have changed! Tax rate by default is 10%; tax rate in Interstellar Lounge is 7.5%; tax rate after capturing the Frozen stronghold is reduced by 2.5%.
  - Cosmic Envoy Summon now summons 3 envoys ranging from Simple to Legendary tier. This differs from prior behavior which summoned an envoy throughout the warzone. This change matches CosmicPVP's envoy summon behavior.
  - Envoys despawn after 5 minutes.
  - Evolution Gem cannot be redeemed before unlocking the /vkit.
  - Evolution Gem cannot be redeemed while the /vkit is on cooldown.
  - Kit cooldowns will continue reducing only until 24 hours since the player's last login. This applies to ALL kits (/kit, /ckit, /gkit, /mkit, and /vkit). Players must regularly join the server (once a day) to ensure their kit cooldowns are reducing.
  - Limited /mkits to yield the following: "Mark of the Beast" and "Mortal Coil" only on helmets; "Horrify" and "Rot And Decay" only on leggings.
  - LMS envoys now feature chests from Elite to Godly tier. Prior to this change, LMS envoys did not feature Godly tier. This change matches CosmicPVP's envoy summon behavior.
  - Nerfed /mkit armorpieces: Helmets now give +2 armor value (previously gave +3); Chestplates now give +4 armor value (previously gave +8); Leggings now give +3 armor value (previously gave +6); Boots now give +2 armor value (previously gave +3).
  - Nerfed Mortal Coil's duration and proc rate.
  - New Outpost Rewards: Trainee Outpost: 7.5% Chance to bypass Heroic Armor defensive buffs; Hero Outpost: +10% Soul Enchant Damage; Vanilla Outpost: 7.5% Chance to block Incoming Soul Enchant Damage. This change matches CosmicPVP's outpost reward list.
  - Added new stronghold reward: Infernal Stronghold — Immune to Tombstone.
  - Added new stronghold reward: Frozen Stronghold — Immune to Abyssal Stronghold Perks while in /end. These changes match CosmicPVP's stronghold reward list.
  - Premium Faction Claims deduct an increasing and weekly recurring amount from the faction's /f money. Factions are warned a day prior about the upcoming payment when they join the server. Only those with /f showclaims permissions are sent the warning. Failure to deduct results in an automatic unclaim.
  - Rare Candy activates pet cooldown on use.
  - Server-enforced resource pack is now required when joining the server. This was done to mitigate FPS drop from custom blocks that were previously implemented as 'retextured player skins'. Upcoming changes will feature more extensive use of resource packs.
  - Stacked mobs will no longer despawn after 64 of them were killed in the stack (previously, the despawn condition was to have a stack size > 50).
  - Vengeance Mask's perk (Immune to Abyssal Stronghold Perks in /end) only works while in /end.
  - Iron Golems now drop iron ingots instead of iron blocks.
- (Index note: this date's index summary said "8 entries were not displayed"; the individual page returned the full list above.)

---

## 2021-10-23

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-10-23

- Server Rule Update: Undermining the Spirit of the Game -> Unclaiming your core chunk to prevent raiding.
- Added Item Mod: Ornamental Carnage.
- Added Item Mod: Stormbreaker.
- Item Mods: Atomic Detonate V (from Bone Grinder) summons a 9x9x9 block explosion.
- Faction System Changes: Core claims are disabled in /nether; Faction Power has been increased from 40 to 100; Faction Power reduction from death has been increased from 4 to 10 Power.
- Mask: Thanos Mask now negates Phoenix Feathers.
- Bug Fix: Big Tims no longer negates non-offensive heroic pet abilities.
- Bug Fix: Blackout no longer negates anti-mkit crystals.
- Bug Fix: Nandaka and Akuma are both fully customisable.
- Bug Fix: Fixed an issue with a KOTH map with no border.
- (Index note: this date's index summary said "1 entry was not displayed".)

## 2021-10-04

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-10-04

- Lootbox: Apple Crisp — This week's lootbox features some of the newly added custom enchantments among other loots. Use /lootbox (or /lb) to view its loot table.
- Custom Enchants: Added Heroic Enchantment "Bitter Overwhelm"; Added Mastery Enchantment "Opening Combo"; Added Mastery Enchantment "Soul Master"; Wumpus is no longer obtainable from Enchantment Books.
- Miscellaneous: 1 minute cooldown on /back; Automatic /f chunk [on / off] (the auto-updater will filter out unclaimed territories when displaying /f chunk information); Collection chests drop money note (at 30% money loss) when broken; Escapist pearls now go through players; /f claim can be used to establish raid claims regardless of distance from other factions' core chunks. The 20-chunk limitation will still exist but will only apply to core-core claims; Fixed some inconsistency between Cannon Planet and Dungeon Planet cannoning mechanisms; Slot-Bot broadcasts display meta spin, flash-sale and heroic ticket sources.
- (Index note: this date's index summary said "2 entries were not displayed".)

## 2021-08-23

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-08-23

- Added Challenges! Daily Challengers offer players to compete for prizes over the course of a days time. 5 /challenges are listed once a day, with the prizes being OP loot for the top 3 placers of a specific challenge. Run /challenges to view rewards and the challenges!

## 2021-08-22

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-08-22

- Lootbox: A new Lootbox: Trial by Fire is now available on the webstore (shop.cosmicpe.me).
- K.O.T.H Updates: Introducing KOTH Milestones: When a faction reaches a milestone and is knocked off, the timer for members of the faction will be restarted from their last-reached milestone! KOTH Milestones: 10 minutes, 5 minutes, 2 minutes, 1 minute, and 30 seconds. Following the addition of milestones, KOTH capture time has been increased from 10 minutes to 15 minutes.
- Miscellaneous: Added Global Multipliers (/multipliers); Added new custom enchantments: Divine Light, Righteous Anti-Gank; Bloodhound Pet's [TAG] ability will now combat-tag players.
- (Index note: this date's index summary said "2 entries were not displayed".)

## 2021-08-16

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-08-16

- Added Strongholds: Strongholds are physically located capture points in the world featuring rewards for all members of the controlling faction. Use /stronghold (or the short-hand /sh) command to view more info about strongholds.
- Added Stronghold Mask.
- Item Mods introduced: Bunny Ears, Candy Blade, Easter Basket, Jumbo Chocolate Sword, Rainbow Belt.
- (Index note: this date's index summary said "1 entry was not displayed".)

## 2021-07-24

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-07-24

- Faction Size Update: Faction size has been reduced to a maximum of 20 players (without upgrade) and up to 30 players (with upgrade).
- Combat Logger Update: Combat Loggers will now try to persist items that are holy-whitescrolled or pet-leashed.
- /f claim Limitations: Excluding premium claims, land can no longer be /f claim-ed 17 chunks within any other faction's core claim. Factions will still be able to over-claim other faction claims within 17 chunk radius from other faction's core claim. Over-claimed land in the 17 chunk radius cannot be re-claimed by any faction other than the faction owning the core claim.
- New /fund Goals: Cosmo-Slot Bot (300,000 faction points OR 14 days); Armor Sockets (87,500 faction points OR 9 days).
- Armor Stand Limitations: Armor Stands have been limited to 8 per chunk. Armor Stands can not be moved by liquid currents.
- /playtime Command: View your or another player's total playtime across the Cosmoverse.
- Faction Relations Limitations: Faction relations limit has been reduced to 1 ally and 1 truce. You may purchase the Max Friendly Relations /f upgrade to increase this limit to 2.
- Enchantments: The following enchantments can now be applied onto axes: Lifesteal, Demonic Lifesteal, Solitude, Perfect Solitude, Silence, Deep Wounds, Bloody Deep Wounds.
- Custom blocks added: Box of Chocolates, Cosmic Trophy, Milk and Cookies.
- Item mods added: First-Aid Fanny Pack, Rubber Chicken, Leviathan Trophy, Golden Admirer.
- (Index note: this date's index summary said "6 entries were not displayed".)

## 2021-05-30

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-05-30

- Custom Block /render: Custom Block rendering can now be altered via /render. Select between "Minimal" which swaps custom block textures with a minimal texture, and "Hidden" which disables rendering of custom blocks completely.
- Skrrt Pet no longer combat-tags the user.
- Skrrt Pet now has a 5 second global cooldown, similar to Feign Death Pet.

## 2021-05-09

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-05-09

- Lootbox: Item Mod GALORE! A new lootbox is now live, consisting of new item mods and a new custom block. Purchase them via shop.cosmicpe.me!
- Bug Fix: Cursed Block Pet not working properly in /nether warzone.
- Bug Fix: Outpost Mask and Monopoly Mask not working in any outposts.
- Bug Fix: Phoenix Feather deducting twice (and in some instances not working) when receiving damage from two different sources.
- Bug Fix: Titan Attributes not leveling up to max level.
- Bug Fix: trinkets and soul enchantments processing even when having insufficient souls.
- Bug Fix: /ah sell now supports "k", "m", "b" suffixes.
- Bug Fix: /cmdalias limitation has been upped from 30 to 64 alias mappings.
- Bug Fix: Blackout now affects Anti-MKit crystals.
- Bug Fix: Collection Chests now open a form interface with "Sell Inventory", "Change Filter" buttons to speed up manually selling collection chest inventories.
- Bug Fix: Item Skins of different Armor Socket types can now be applied onto the same item at the same time.
- Bug Fix: Pile of Coal Custom Block now affects Armor Sockets as well.
- Bug Fix: Slot Bot now has an "Insert All" option at the bottom left.
- Bug Fix: "Spooky Aura" Cauldron Effect now sends a chat message to pet user when their pet ability is cancelled.
- Bug Fix: Vanilla and Trainee outposts no longer allow item mods.
- Added Custom Block: Enchanted Meteorite.
- Added Item Mod: Amulet of Corruption.
- Added Item Mod: Amulet of Destruction.
- Added Item Mod: Bunny Slippers.
- Added Item Mod: Chad Sunglasses.
- Added Item Mod: Corrupt Cosmonaut Helmet.
- Added Item Mod: Cowboy Boots.
- Added Item Mod: Cursed Wings.
- Added Item Mod: Ice Crown.
- Added Item Mod: Neon Emotions.
- Added Item Mod: Rainbow Backpack.
- Added Item Mod: Santa Boots.
- Added Item Mod: Soul Harvester.
- Added Item Mod: Teddy Backpack.

## 2021-05-02

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-05-02

- Lootbox: Trials, New Item Mods, & More! Lootbox: Trials contains an all new Admin Axe (rare item). Also 50 Slot Bot Tickets mentioned.
- Added Item Mod: 40K Gold Chain.
- Added Item Mod: Amulet of Angels.
- Added Item Mod: Blade of Love.
- Added Item Mod: Deep Space Backpack.
- Added Item Mod: Flaming Halo.
- Added Item Mod: Divine Sash.
- IMPORTANT: From now on, Chestplates will require a Backpack OR Amulet Socket to be attached onto them in order to apply Item Mods. Leggings require a Belt Socket. Your current Gucci Belts and Portable Picnics will still work without the Sockets, but it is recommended to apply a Socket to your items. You don't need to remove the Itemmod from the item, just place a Socket over it.

## 2021-04-13

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-04-13

- Added a confirmation screen when buying items from /quest shop.
- Added /cf historywith [page] to view coinflip history against a certain player.
- Added ability to place bounties on offline players.
- Added "Break and Place Dispensers" /f label.
- All faction members are now able to view faction upgrades, irrespective of the "Faction Upgrades" /f action permission.
- /citem, /cbrag, /bah and /jp are now usable in outposts.

## 2021-04-09

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-04-09

- Cosmic Crate: SPRING 2021: The first Cosmic Crate of Lava Planet is out! Do /cc to check it out!
- Memory Chests have been updated to include every 2020 /cc.
- Coveted items like Admin Weapons, Lootboxes, Penta Masks etc have an increased chance to come up on /bah.

## 2021-04-02

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-04-02

- Lootbox: Bunkers: A new Lootbox has been released into the Cosmoverse! Head to the Lootbox Merchant to check it out!
- Two new Custom Blocks have been discovered:
  - ATM Machine: Right-click to sell items from 10% of collection chests within the chunk it's placed in.
  - ATM Safe: Increases ability of ATM Machines to scan for collection chests by 18% within the chunk its placed in.
  - No more /sell chunk suggestions PLEASE!
  - You can get these Custom Blocks from Godly Space Chests, and they are guaranteed in this week's Lootbox!
- (Index note: this date's index summary said "1 entry was not displayed".)

## 2021-03-26

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-03-26

- Lootbox: After Party: is now live! Head to the Lootbox Merchant to check it out! shop.cosmicpe.me
- Added a wider range of items to the /bah loot table.

## 2021-03-23

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-03-23

- Command Aliases: Cosmonauts, we've noticed you sacrifice your time and effort into something as silly as /shop splash_potion_healing_2 27, which you may now reduce to something as simple as /pots with the help of /cmdalias.
- In addition to displaying monster spawner value, running the /f chunk command now displays total custom block points along with a breakdown of it.
- Falling sand when broken no longer results in sand in the form of dropped items.

## 2021-03-19

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-03-19

- Lootbox: No CC: The first Lootbox of Lava Planet is now out! Head to the Lootbox Merchant to check it out! shop.cosmicpe.me

## 2021-03-09

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-03-09

- Faction Points: /f top is based off of faction points. All faction points are either earned or purchased. Faction points are protected by your "Core Chunk". For more information, visit discord.gg (#faction-points) — link given as https://discord.gg/JKzEkMgrg2.
- /fund: Planetary funding is now based off of /f top faction points. Fund goals unlock when the cumulative faction points reach the goal requirement. In addition to it, goals feature an alternative age requirement where they are unlocked once the planet reaches a specific age.
- Titan Attributes: Titan Attributes are a heroic sword attachment, giving your weapon special abilities. They can be levelled up during a periodic Titan Altar event that happens in the /end. For more information, visit discord.gg (#titan-attributes).
- Premium Claims: Claims up to three chunks from the warzone are regarded as premium claims. Owning this claim requires paying a one-time premium fee. The closer the claim is to the warzone, the higher is the fee. For more information, visit discord.gg (#faction-claims).
- Added Crystal Golem Inventory Pet: A pet that increases the application chance of armor set crystals by up to 5%.
- Chunks that lie outside the world border are once again solid and empty.
- Auto Smelt, Detonate and Fuse work well together.
- Bedrock at 5 > Y > 0 in faction claims is no longer minable as it no longer generates.
- Pressure plates can no longer be stacked on top of one another.
- Monster spawners can once again be placed in claims close to warzone.
- Custom Blocks can once again be placed in claims close to warzone.
- Explosions now affect claims close to warzone.
- Faction Map highlights chunks not within the world border with dark grey color.
- Added "Core Chunk Breach", "Claim Land" and "Unclaim Land" faction log entry.
- Explosions will ONLY occur at Y <= 255 (previously, explosions could occur at Y > 255 if it happened mid-air).
- Added "Display Reputation Points" toggle in Cosmic Settings.
- Monster spawners and fat buckets will no longer despawn in lava.
- During server restarts, players will get transferred to the hub and be placed in a queue until server gets back online.

## 2021-02-24

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-02-24

- Multi-Masks have gotten a visual overhaul! Dual-Masks -> Blue; Triple-Masks -> Magenta; Quad-Masks -> Black & Rainbow Question Mark (Original); Penta-Masks -> Rainbow.
- Ability to toggle filters without selecting button from form using /filter [number].
- Ability to wear player heads (place and break old heads for this to work).
- 3 New Masks: Grave Digger, Death Wish, Holy.
- New "Disguise" scoreboard entry.
- "Auto set" property in /f label edit -> Manage Properties.
- 3 new Penta-Masks added to /bah.
- Two new Custom Blocks: Mini Snowman, Mini Christmas Tree.
- Hack Terminals now display the amount of time left required to extract enchants when sneaking and tapping the terminal.
- Guardians have a 1-2 hit delay when attacking.
- /sethome is now a configurable permission in /f label.
- Tap to pot for PE users.
- Enemy Enters claim and Neutral Enters claim added to faction logs.
- (Index note: this date's index summary said "1 entry was not displayed".)

## 2021-02-07

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-02-07

- New Heroic Enchants! It's time to blow some new life into those God Sets. We have introduced 9 new Heroic Enchants!
- Added Heroic Enchantment: Maliciously Corrupt.
- Added Heroic Enchantment: Bloody Deep Wounds.
- Added Heroic Enchantment: Brutal Barbarian.
- Added Heroic Enchantment: Unrestrained Enrage.
- Added Heroic Enchantment: Holy Aegis.
- Added Heroic Enchantment: Martyr Valor.
- Added Heroic Enchantment: Nocturnal Insomnia.
- Added Heroic Enchantment: Reality Inversion.
- Added Heroic Enchantment: Permanent Execute.

## 2021-01-24

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-01-24

- Lootbox: Absolute Zero: A new Lootbox has been released into the Cosmoverse! Check it out!

## 2021-01-20

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-01-20

- Lootbox: Bundle Up: A new Lootbox has released, featuring three new Custom Blocks: Jack O Lantern, Pet Incubator and Creeper Disruptor. Get your hands on it before it's too late!

## 2021-01-10

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-01-10

- Lootbox: New Year, No Me: A new Lootbox has released on shop.cosmicpe.me.

## 2021-01-08

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-01-08

- Night Vision (/nv) Perk: A permanent night vision effect perk is now available for Tier 4 and above. The perk can be toggled via Cosmic Settings or /nv.

## 2021-01-01

Source: https://wiki.cosmicpe.me/wiki/Changelog:2021-01-01

- A Happy New Year! Enjoy this New Year with a 20.21 percent webstore discount. The new Cosmic Crate features many new Custom Blocks and Inventory Pets. To view the complete loot table, run /cc.

---

## 2020-09-24

Source: https://wiki.cosmicpe.me/wiki/Changelog:2020-09-24

- Bug Fixes & Info — Please Read.
- Grace Period, Bosses, and KOTH will all be disabled or re-enabled on the 26th Sept, 2PM EST.
- Made some changes to liquids in hope to reduce lag. [TESTING PHASE]
- Made some changes to entities in hope to reduce lag. [TESTING PHASE]
- Fixed an issue at Hero Outpost where the Safezone region was incorrect.
- /f assist can no longer be used in combat.
- You can now use /echest properly.
- /bah bidding increments were fixed.
- Removed "Taxes Paid" from /cf stats as it displayed the incorrect info and cannot be tracked accurately.
- Removed "Potion" phase from Yijki Boss as Health Potions were healing it instead of damaging.
- Fixed an issue when applying Holy White Scrolls and the item's corruption, [ends mid-sentence in the page text as returned — transcribed exactly as shown].
- Fixed an issue with some ranks having no /heal cooldown.

## 2020-09-10

Source: https://wiki.cosmicpe.me/wiki/Changelog:2020-09-10

- SERVER RULE SANCTION CHANGES.
- The punishments for Toxicity, Spamming, Advertising, Sexually Inappropriate Material, and Inappropriate Labels will be increased to a 5 DAY ban upon receiving the 2ND WARNING. This means you will only ever receive one warning. The second violation will result in a ban. This change has been made because recently many individuals have been exploiting the rules by taking advantage of the leniency. This was done by deliberately violating the rules in order to receive warnings from our staff and get kicked from the server to essentially avoid being killed in derps. One individual thought it was appropriate to openly spam racist messages to receive a warning and avoid being killed. They are now permanently banned for taking advantage of our leniency.
- Trapping rule change: the space a player is entitled to has been changed. Players are now entitled to an area of 3 blocks in height and 1 block in width (3x1 area). This change has been made to compensate for the anti-phase since many players have been getting stuck when pistons push blocks overhead. This means the pistons must be located at least 2 blocks above the players head. You must now adjust your pistons to be in line with this rule.

## 2020-07-31

Source: https://wiki.cosmicpe.me/wiki/Changelog:2020-07-31

- Commands:
  - /apply: A quick way to re-equip all your armorpieces (cannot be used in combat).
  - /back: Players can no longer teleport to their deathpoint if they die due to a self-inflicting death.
  - /ces: Players can now easily search for enchants compatible with a particular item type. For example, /ces pickaxe.
  - /changelog: In-game changelog will now list changelogs of only the last date.
  - /fix: Interstellar-ranked players get access to /fix all (cooldown: 5 minutes).
  - /item: Item lores flowing out of view? No worries, this command will list all your item's lores in a form interface.
  - /near: Players can execute /near to look for a specific player.
  - /notification: Added ability to block non-player chat message (death messages, jackpot broadcasts etc).
- Enchanting:
  - Added several new simple, unique, elite, ultimate, legendary, soul and heroic enchantments.
  - Added a new category of enchantments — "Mastery".
- Godly Transmog Scroll: A new scroll which gives you the ability to customise the order of your enchants to your own liking.
- Holy White Scroll: A new scroll which allows items to be kept after death. Be warned, Holy White Scrolls will not be applicable once the item has become corrupt.
- Holy Water: Holy Water will essentially give you an extra life on any (semi-)corrupt gear or weapon of your choice!
- Events:
  - Bosses: Added new legendary bosses — Plague Bloater and Yijki, World Destroyer.
  - Heroic Envoy Boss: A new automated event which sports a buffed Plague Bloater that wreaks havoc in the Battlefield.
  - KOTH: The following changes have been made to KOTH.
    - New KOTH maps have been introduced.
    - KOTH loot has been updated. For reference, check /koth loot.
    - KOTH set bonuses have been added.
    - KOTH set has a groovy animation.
    - KOTH weapons have been added.
    - KOTH cap timer has been increased from 5 to 10 minutes.
    - Space Demons will spawn every 4 minutes.
    - KOTH death cooldown has been set to 1 minute before /koth warp can be used again.
    - Loot protection has been disabled in KOTH.
    - Soul enchants cost will DOUBLE in KOTH.
    - Leadership has been nerfed significantly in KOTH.
    - Ragdoll, Shockwave and Rocket Escape have been disabled in KOTH.
    - Flight has been disabled within the KOTH arena.
    - Knockback has been limited to 2.
  - End Update: The End Dimension has been given a face lift which includes a new map with more opportunities to gain rewards!
    - Timeless Dragon boss has been added. This boss hibernates in the End. Select the egg to see when the boss is active and reap great rewards upon victory.
    - End Creepers now have a chance to drop Raid Creeper Eggs, Vile Creeper Pets and Raid Creeper Pets.
    - Every 100 End Monster kills guarantees a /gkit or /vkit bundle PLUS a Cosmic Swag Bag.
    - End Monsters now have a chance to drop World Destroyer Pets.
    - /warp end pet limit set to a maximum of 5 pets.
  - Warzone LMS: A new event which requires both strength and endurance to be the Last Man Standing. To become the LMS you must defeat or knock off everyone that has been in the arena longer than you. The person who survives the longest is announced in the Global Chat. You must also keep moving otherwise your multipliers will reset!
    - This operates as a 24H KOTH. He who remains within the LMS region longer will be rewarded.
    - REWARDS: You can receive either EXP or Money for every minute you spend within the LMS arena. The amount you receive is determined by how close you are to the centre of the LMS arena AND how long you have been in the LMS arena. You can also receive Quest Tokens for every 5 minutes. Special envoys will also spawn within the LMS arena.
    - LIMITATIONS: Similar to KOTH enchants like Obliterate are limited within the LMS arena. Flight is disabled within the LMS arena. The hourly warzone boss will spawn on/near the LMS player. Disguises are disabled in LMS arena.
  - Outposts: A new 24H active event which sports capturable and controllable outposts that boast specific 3 tiers of rewards which benefit an entire faction: Boosted XP; Boosted mcMMO; Custom sell signs specific to each Outpost; And much more!
    - To capture an Outpost, only YOUR faction must stand within the cap point. Your overall progress will be displayed on the scoreboard. Outposts can be captured faster by having more faction members standing on the cap point.
    - If a member of any other faction steps on the cap point they will block any further progress until they are removed. This includes allies, truces, neutrals and enemies.
    - If a faction is removed from the cap point their progress will need to be destroyed before another faction is able to capture and control!
    - Upon successful capping, members will be automatically teleported to the Defender Spawn Point which gives you access to unique sell signs specific to each outpost. Other players in the area will be teleported to the Attacker Spawn Point.
    - LIMITATIONS: Outpost specific limitations; Enderpearls do not work in Outpost worlds; Commands are limited similar to KOTH.
- Factions, Bases and Raiding:
  - Introducing Anti Gravity TNT: A new space-age anti-physics TNT technology has been developed. This TNT will only affect blocks with gravity, and does not cause any physics events. (Sand, gravel, anvils..etc). This can be obtained from End Creepers and the new Explosive Expert /f upgrade.
  - Base Size Limit: A maximum base size limitation has been implemented in to the rules. The max base size for all factions will be limited to 15x15 chunks from this point onwards. With that said, typical buffer defenses will not be permitted within the faction base.
  - Players are permitted to create grinder boxes and water protect the exterior.
  - Players are permitted to implement reverse layers between base floors.
  - Players are permitted to implement regenerating reverse layers between base floors.
  - Players are NOT permitted to include regens within the base.
  - Players are NOT permitted to include watered walls within the base.
  - Buffer Size Limit: A maximum buffer size limitation has been implemented in to the rules. The max buffer size for all faction bases is 20 chunks. This is 320 blocks in each direction and is measured from the exterior wall of the base and does not include the base itself.
  - Faction Banners: Banners are a limited time "/tpahere" for faction members. They can be placed in all claim types with the exception of KOTH worlds. It will take 5 seconds to teleport to a banner upon placing it. The teleportation is cancelled if a banner is broken or expires.
    - To acquire a banner, a player would have to execute /f banner for a small fee of $100,000. It will also cost 500 souls to place the banner.
    - Banners can not be spam placed nor can they be overridden if a banner is currently active. This means only 1 banner can be active at a time. Travelling to a banner will bypass TP exhaustion.
    - To teleport to a faction banner, execute /f assist. A placed banner will last for 10s before disappearing.
    - Players can not use banners to escape the end.
    - Players can not place banners in the end.
  - Faction Power: Faction power has been changed to 40 per faction member. The maximum power loss is -20.
  - Faction Relations Limit: Each faction is now limited to having 3 truces and allies. There is also a 24H cooldown on retrucing someone that has been untruced.
  - Faction Reputation Points: Reputation points have been awarded to the top 10 factions of last season.
  - Faction Upgrades and Heroic Faction Upgrades: New faction upgrades have been introduced!
  - Reduce Insiding: When players in an ally/truce claim are kicked, they will be sent to spawn. Players can no longer create factions whilst in another faction claim.
  - /suicide and /back: Added limitation to reduce risk of insiding. Players can no longer use these commands, go to spawn, leave a faction and go back to their deathpoints.
- Gears, Kits and PvP:
  - 14 Lore Enchantment Orbs: The limits have been increased once again! Go out and hunt for those orbs to create the best set possible!
  - Admin Weapons: A collection of Admin Weapons have been added.
  - Coloured Item Lore Crystal: Want to have the best lore in the Cosmoverse? Well now you can! And in colour!
  - Combat Text: Combat text displays damage and enchant procs on-screen! This is also configurable via the Cosmic Settings.
  - Enderpearl Behaviour: Enderpearl cooldown will now start when a pearl is thrown.
  - Mystery Fallen Heros: This Fallen Hero can differentiate into any of the Fallen Heros once placed. They also have a higher 50 pct chance of dropping a Gkit Gem!
  - Gkits and Vkits: New Gkits and Vkits have been added and improved!
  - Kill Loot Timer: A 60 second kill loot timer has been added. If you die, only the killer will be able to pick up your loot until those 60 seconds have passed.
  - Masks: A collection of masks have been added! Each one boasts unique perks. They can be equip by dragging and dropping onto a helmet.
  - Mastery Kits: Introducing a new selection of kits — Mastery Kits. This is a whole new take on what a kit is on Cosmic. This will feature highly coveted enchants which are exclusive to M-Kits only. To unlock these kits, you must have the M-Kit Gem and the required /gkits at a specific level. On successful application you will lose access to those gkits and unlock permanent access to the M-Kit.
    - Enchantment books can only be applied to /mkits provided that they have a Mastery Shard applied to the book.
    - To obtain a Mastery Shard, simply tinker a Mastery gear.
    - 1 week cooldown.
    - Black Scrolls do not work on Mastery Kits.
    - Heroic Black Scrolls do not work on Mastery Kits.
    - Holy White Scrolls do not work on Mastery Kits.
  - Introducing Anti M-Kit Crystal: This refined crystal will empower you to stand up to those who dare challenge you in M-Kits.
    - Anti M-Kit Crystal can be obtained by tinkering Mastery Shards. Each shard will convert into a 1 pct Anti M-Kit Crystal.
    - The more shards in a stack you tinker at once, the higher the pct of the crystal. These crystals can also be combined to make a higher pct crystal before applying. These crystals can be applied to any armor, especially with Armor Crystals.
    - You cannot apply more than 1 Anti M-Kit crystal to a piece of gear.
  - mcMMO: /Excavation and /Acrobatics mcMMO have been added.
  - NPC: Previously logging out in combat would result in instant death. But now an NPC will spawn in your place. If you log back in before the NPC is killed you will take its place. If the combat timer runs out, the NPC will survive and disappear. NPCs can be helped by splashing them with health pots.
  - Omni Gems: Gkit and Vkit Omni Gems have been added.
  - Inventory Pets: A collection of pets have been added. Each one boasts unique perks. They can be activated by right-clicking.
  - T5+: Time to buff that top tier rank! This will give you that edge over other players. Rank perks include:
    - Permanent vanilla XP multiplier of 1.2x. This works with Faction XP boosters too!
    - When applying custom enchantment books there is a chance of not consuming the book. This means you could apply a Natures Wrath book to your legs and still have it in your inventory.
    - When a failed custom enchantment book fails to apply, there is a 10% chance of it being saved!
    - /feed a friend.
    - mcMMO multiplier increased from 3x to 4x.
    - /pv increase from 15 to 18.
    - ah limit increased from 6 to 8 items.
    - Access to weekly /kit Heroic which boasts some OP loot and includes one BONUS item!
    - Access to /bless — removes debuffs.
    - Larger /f map + scoreboard map!
    - 5 pct sell price buff when using /sell hand or /sell all.
    - and much more!
  - Interstellar: Time to buff that T5+. A plus plus for those pro gamers to spice things up. Rank perks include:
    - /kit interstellar
    - /fix all (5m cd)
    - +10% Enchantment Book success
    - 7x Player /quests per day
    - Up to 12x /ah listings
    - Aqua Global Chat Colour
    - Access to /warp interstellar — a /cf tax free zone and much more!
    - Access to Blackmarket NPC
    - Access to Rainbow Sheep /disguise
    - VIP X Lobby Rank
    - Perks from previous ranks
  - Monster Soul Tracker: This tracker will allow you to harvest souls from mobs. Very convenient for you hard-core grinders!
  - Block Broken Tracker: This tracker will allow you to keep track of the blocks broken by the tool it is applied to!
  - XP Tracker: This tracker will allow you to keep track of the XP grinded by the weapon it is applied to!
  - Rank Quests: Rank Quests from T1-T5 have been added.
  - Special Armor Sets: Special Armor Sets have been added! Each one is obtained differently and has its own unique ability. They are also shaded to represent their colour. These sets include: Phantom, Yeti, Ranger, Engineer, Mother of Yijki, Supreme, Dimensional Traveler, Dragon Slayer.
  - Introducing Armor Set Crystals: A revolutionary way to turn pointless gear into something that should be feared. You can now customise your own sets with Armor Crystals. To obtain armor crystals, simply tinker any custom armor set piece to get 20 pct success crystal. Apply these to all set pieces to complete the set and benefit from the bonus.
  - Armor Crystals Limitations:
    - Armor Crystals can not be applied to other Armor Set pieces.
    - One Armor Crystal per piece.
    - Armor Crystals can not be applied to armor with Mastery Enchants.
    - The added damage from the Armor Crystals does not apply to Mortal Coil...etc.
  - Crystal Extractor: Crystal Extractors will remove a random crystal from a piece of armor and give you the crystal at the specified pct.
  - Trinkets: The following trinkets have been added: EMP Pulse, Fat Bucket, Speed Trinket, Stun Creeper, Anti Projectile Forcefield, Escapist Pearl, Soul Anvil, Soul Pearl, Haunted Tombstone, Phoenix Feather, Battle Staff of Yijki.
- In-Game Mechanics:
  - Auction House Categories: /ah has a new "category view" option which better organises items. This should allow you to locate items faster!
  - Black Market Auction House: BAH is an automated auction which allows you to bid against others to get your hands on some great loot! Every 30 minutes, a new item will be added and each auction will last for 5 minutes. The initial bid is $100,000 and will increase in certain increments. Outbid everyone to win!
  - Coin Flip: Coinflip is a new way for players to place bets and prove how lucky they are! Or just...you know...worsen your gambling addiction.
  - Cosmic Crates: CCs take space chests to a whole new level. These crates offer OP loot and will only get better each time! They can be purchased from the webstore or obtained through a few methods in-game. For example, Vote Store, Lootboxes and many more.
  - Disguises: Holographic Camo Technology has been discovered in the Cosmoverse! This will allow you to disguise as different mobs. And there are baby versions of each mob!
  - /enchanter Improvement: Enchant GUI has been improved. You can now purchase larger stacks of books!
  - Fund: Fund options and prices have been updated!
  - Item Filter: /filter has been given a visual overhaul as well as some new filter options. You can also create and switch between multiple configurations for different occasions!
  - Item Tracking: Item tracking has been added for certain special items. This should help reduce the impact duplication exploits have on the economy and gameplay in general.
  - Lootboxes: Lootboxes are special items which can be redeemed to receive a randomised assortment of epic loot! Every week will feature a new custom themed lootbox with unique items, some of which can be exclusive to the lootbox of that week! Once that week is over, the lootbox and treasure will be gone forever! These will be available to purchase on the webstore and can be obtained by other means.
  - Player Quests: Quests are different tasks assigned to each player to complete within 24 hours. The number of daily quests is determined by your rank. Once you have completed a quest you can claim your reward which comes in the form of Quest Tokens. These can be exchanged in /quest shop for all kinds of awesome loot! For example, low tier ranks! If you think that isn't OP enough, every Saturday there will be an additional ultra rare unique item which is randomised each week!
  - Reclaims: Ranked players will now receive their reclaims at the start of a new season!
  - Shop: /shop has been updated with new blocks which should allow you to craft a huge variety of blocks for decoration! Oh and...you can also strip logs with an axe! More variety!
  - Stackable Spawners: Stackable spawners will now give you the ability to house more spawners within a smaller area! Simply right click a spawner with a placed spawner of the same kind! You can stack up to 10 spawners.
    - To check how many are stacked, simply right click the spawner with your hand.
  - Snowman Spawner: Snowman Spawners are intended to be grinded just like IG's but there's a catch. Whilst they do boast a significantly higher payout they have a 5% pct chance to drop Snowman Souls. Each drop sells for $3600.
- Emotes (/emotes): All players will have access to list of default emotes (cool, cry, diamondhoe, facepalm, fire, fu*ku, gapple, heart, moneybag, thanosthonk, heisen). You can can upload your own emotes via /emoteupload. The number of emotes you can upload is limited by your rank. You can however obtain emote expansion (custom item) in-game to increase your emote slots.
- /f focus: Focusing an enemy now renders a pink floating arrow above their head along with a bouncy text reading "** FOCUSING **".
- Home Expansion: Max Home Increase expansion item has been added. This will allow you to increase the max number of /homes you can have regardless of your rank!
- Player Heads: Player heads will now render their skin and display the death report while aimed at.
- Scoreboard Crafting: Customize your scoreboard as you like with the new /scoreboard selection method. Start off with a pre-defined scoreboard (Default, Server Info, Armor HUD) and modify each line to your liking, or create a whole new scoreboard from scratch! You are limited to the following lines in your scoreboard: Balance: Your current balance as 999,999,999; Combat Tag: Combat timer (in seconds); Faction: Faction name, online and total player count (wildcard-based); Gamertag: Your gamertag; Kill-Death Ratio: Kills, deaths and ratio as 2.33 [7:3]; Message: Any custom message; Ping: Your current latency (in ms, colour-coded); Player Count: Server player count as 23 / 75; Server TPS: Server TPS as 20.00 (19.95 av); XP: Total experience as 99,999; Held Item Info: Held item's name and durability (wildcard-based); Helmet Item Info: Helmet' name and durability (wildcard-based); Chestplate Item Info: Chestplate's name and durability (wildcard-based); Leggings Item Info: Leggings' name and durability (wildcard-based); Boots Item Info: Boots' name and durability (wildcard-based).
- Server Settings Updates:
  - Automatic Lighting: (Requires Heroic rank) This invisible companion brightens your surrounding, you get to pick the lighting level [0 (dimmest) to 15 (brightest)].
  - Form Palette: For those using a dark themed texture pack, the "Bleached" palette may make the text more visible.
  - Quick Redeem: Items compatible with this option can be redeemed all at once by redeeming one while sneaking. For example: a stack of custom enchanted books can be redeemed all at once by sneaking while redeeming one.
- Showcase (/showcase): Show off the items you've obtained by placing them in your showcase. You can view other players' showcases via /showcase . Your showcase can be publicly viewed off-game on your profile page (https://cosmicpe.me/u/gamertag).
- Showcase Expansion: Showcase expansion item has been added. Now you can increase the number of showcase slots you have regardless of your rank!
- (Index note: this date's index summary said "9 entries were not displayed"; the individual page returned the full list above.)

---

# Cross-cutting themes

## KOTH rules across dates
- 2020-07-31: cap timer increased from 5 to 10 minutes; Space Demons every 4 min; death cooldown 1 min before /koth warp; loot protection disabled; Soul enchant costs DOUBLE in KOTH; Leadership nerfed significantly; Ragdoll, Shockwave, Rocket Escape disabled; flight disabled; knockback limited to 2.
- 2021-08-22: KOTH Milestones added (10, 5, 2, 1 minutes, 30 seconds — timer restarts from last-reached milestone when knocked off); capture time increased from 10 to 15 minutes.
- 2024-10-24: KOTH Lootbag revamped, items increased to 10; Lootbag removed from all other loot tables/lootboxes.
- 2025-02-07: triple crystals slightly higher drop chance in KOTH Lootbag; KOTH Lootbag high chance to drop heroic envoy loot.
- 2025-02-13: quad crystals (high drop chance) added to KOTH Lootbag.
- 2026-03-28: KOTH awarded the winning faction 2 KOTH points (bug); KOTH escape phase did not combat tag capturer (bug); upon capturing, a 1-minute combat timer is now set on the capturer.
- 2020-09-24: KOTH disabled/re-enabled on 26th Sept, 2PM EST (with Grace Period and Bosses).

## Faction power changes
- 2020-07-31: 40 per faction member; maximum power loss -20.
- 2021-10-23: increased from 40 to 100; power reduction from death increased from 4 to 10 Power.
- 2025-01-19: increased max faction power from 100 to 150 per player.
- 2024-12-12: base claims combat-tag players for 30s instead of 15s; claims >35 chunks from core are automatically raid claims; raid claims expire after 8 hours (was 24 hours); spawner value accrues over 14 days, after grace period only.
- 2024-03-14: /f unclaimall deducts 30% faction points on execution, then +4% every hour (30%, 4%, 8%, 12%...).

## Faction relations / size limits
- 2020-07-31: 3 truces and allies per faction; 24H cooldown on retrucing someone untruced.
- 2021-07-24: relations limit reduced to 1 ally and 1 truce; Max Friendly Relations /f upgrade increases it to 2. Faction size max 20 players (without upgrade), up to 30 (with upgrade).
- 2024-02-01: faction default capacity lowered from 20 to 15 players (upgradable to 25 through /f upgrades).
- 2021-07-24: land cannot be /f claim-ed within 17 chunks of another faction's core claim (excluding premium claims); over-claim within 17 chunks possible, but over-claimed land cannot be re-claimed by anyone except the core owner.
- 2021-10-04: /f claim can establish raid claims regardless of distance from other factions' core chunks; 20-chunk limitation applies only to core-core claims.

## Faction points / /f top
- 2021-03-09: /f top based on faction points (earned or purchased), protected by "Core Chunk"; /fund based on /f top faction points, goals unlock at cumulative points or planet age.
- 2024-10-24: /fund renamed to /milestone; optional faction point requirement in /fund removed.
- 2024-12-12: /f top now based off spawner value alone; spawner value accrues over 14 days.
- 2025-08-05: new points-based /f top system introduced; max spawner stack size reverted to 10 as a result.
- 2025-08-20: faction points progression buffed for KOTH and stronghold, nerfed for custom blocks and spawners.
- 2024-11-07: progression algorithm tweaked for faction points from bosses, envoys, stronghold.

## Raid Status / raiding
- 2024-10-24: enemy TNT in a faction claim puts the claim on 'Raid Status' for 15 minutes; no Gen Buckets in that claim, cannot unclaim it; placing/breaking blocks still allowed.
- 2025-01-19: raid sessions were not properly triggered, causing gen buckets to be usable in base claims whilst being raided (bug).
- 2025-01-23: upon death, players cannot teleport back to raid claims for 15 seconds; spawners cannot be broken while under raid; pressure plate mechanism disabled in raid claims.
- 2026-04-04: logging out in enemy raid claim immediately teleports player to spawn.
- 2024-12-12: claims >35 chunks from core are automatically raid claims; raid claims expire after 8 hours (was 24 hours).
- 2021-10-23: unclaiming your core chunk to prevent raiding is a rule violation (Undermining the Spirit of the Game).

## Spawner stack size
- 2020-07-31: stackable spawners, up to 10.
- 2024-12-12: max block stack size increased to 40 (previously 10).
- 2025-08-05: max spawner stack size reverted to 10 (points-based /f top switch).

## Crystals / armor set crystals
- 2020-07-31: Armor Set Crystals introduced — tinker any custom armor set piece to get 20% crystal; one per piece; cannot apply to other set pieces or to armor with Mastery Enchants; Anti M-Kit Crystal from tinkering Mastery Shards, 1% per shard, max 1 per piece.
- 2021-03-09: Crystal Golem pet increases armor set crystal application chance by up to 5%.
- 2025-02-07: armor set crystals reintroduced (soft re-enable); tinker armor set pieces for 20% armor crystals; double + triple (rarer) crystals to heroic envoys; single armor crystals to godly chests; phantom armor Crystal buffed to +12.5%.
- 2025-02-13: quad crystals to heroic envoys; double crystals REMOVED from heroic envoys (triples and quads only); double + triple armor crystals to godly chests; crystal extractors to legendary + godly chests; quad crystals to /bah; crystal lore persisting after crystal extractor use (bug, Perfect KADP DADY Armorset lootbox).
- 2025-08-05: ability to /tinker armor set pieces into single crystals REMOVED to ensure steady map progression.

## Enchant bug fixes (recurring)
- 2024-02-01: Detonate sometimes breaks blocks in the wrong direction.
- 2024-11-14: Absolute Domination, Infinite Luck would not negate armorset protective abilities; Party Blade would not invert knockback.
- 2024-03-25: Infinite Luck IV does not negate Yijki ability.
- 2026-03-28: Execute / Permanent Execute severely reduced proc rates; Exterminator inverted logic (silenced all enchants except the 3 it should); Reflective Block only worked while sneaking.
- 2026-04-04: Death Coffin, Double Strike (largely) non functional; Dimensional Traveler ability did no meaningful damage; B2 Bomber, Cowification, Death Coffin, Destruction, Dimensional Traveler, Hellfire, Infernal, Party Killer, Self Destruct, Titan Pet now damage non-players.
- 2023-10-27: Dimension Rift no longer works in /end; Mortal Coil duration and proc rate nerfed.
- 2024-11-07: Bleed (and other custom damage sources) resulted in reduced knockback; Phantom armorset reduced incoming damage instead of increasing.

## Pet fixes (recurring)
- 2020-07-31: Inventory Pets added, activated by right-clicking; /warp end pet limit max 5 pets; End Creepers can drop Vile Creeper Pets and Raid Creeper Pets; End Monsters can drop World Destroyer Pets.
- 2021-05-30: Skrrt Pet no longer combat-tags the user; Skrrt Pet 5 second global cooldown (like Feign Death Pet).
- 2025-01-19 / 2025-02-13 / 2025-08-05: Cursed block pet would not give back permanent buffs after 10s (reported three times).
- 2021-05-09: Cursed Block Pet not working properly in /nether warzone; Phoenix Feather deducting twice.
- 2021-10-23: Big Tims no longer negates non-offensive heroic pet abilities.
- 2024-11-14: Pets on cooldown turn into wither skulls in player inventory.
- 2023-10-27: Rare Candy activates pet cooldown on use.
- 2025-08-20: Stitches pet worked on other players in Arcade 1v1 (bug).

## Loot tables / envoys / chests
- 2025-02-07 and 2025-02-13: heroic envoy loot improved repeatedly; double/triple/quad crystal availability in heroic envoys, KOTH Lootbag, Timeless Dragon, godly chests, /bah.
- 2026-03-16: increased chance of higher tiered items in Envoys & Space Chests; increased spawn rate of Legendary, Elite, Ultimate envoys.
- 2024-10-24: Timeless Dragon loot pool drop rates increased; higher tiered Space Chests and Envoys drop rates increased; Monumental Mystery Crate added (2022 /cc's onward).
- 2024-12-12: heroic upgrades rarer; heroic black scrolls / heroic armor sets slightly less rare; end envoys scaled down, more variety; timeless dragon loot slightly nerfed.
- 2023-10-27: envoys despawn after 5 minutes; Cosmic Envoy Summon summons 3 envoys (Simple to Legendary).

## Economy / gambling
- 2020-07-31: Black Market — every 30 min a new item, 5-min auction, initial bid $100,000; Coin Flip; /ah limit 6 -> 8 (T5+), up to 12x listings (Interstellar).
- 2023-10-27: Coin Flip tax 10% default, 7.5% Interstellar Lounge, -2.5% after capturing Frozen stronghold; Vote Store items incl. Coin Flip Tax Reduction -2.5% (1 day), Startup Fund $100,000.
- 2024-02-01: Jackpot double-counting winnings (bug).
- 2024-12-12: /jackpot ticket cap raised — max purchasable tickets now scale by planet age (was 1,000).
- 2025-08-05: Heroic Stellar Well Stones only roll jackpot loot; max stack size heavily reduced.
- 2021-10-04: Slot-Bot broadcasts display meta spin, flash-sale and heroic ticket sources; collection chests drop money note at 30% money loss when broken.

## New commands (recurring additions)
- /dil (2026-04-04), /f roster, /f shield (2025-08-05), /f potential, /f top playtime, /f top spawnercontrib, /perks, /waypoint multi (2024-12-12), /filldebug (2024-11-21), /currency, /pv search (2024-02-01), /apply, /ces search, /item, /near player search, /notification (2020-07-31), /challenges (2021-08-23), /multipliers (2021-08-22), /stronghold /sh (2021-08-16), /playtime (2021-07-24), /duel spectate (2025-01-30), /nv (2021-01-08), /cf historywith (2021-04-13).

---

# Conflicts between changelog dates

Recorded as-is; NOT resolved here. (A later date normally supersedes an earlier one, but the wiki does not always say so explicitly — both values are kept.)

1. **KOTH cap timer:** 2020-07-31 says increased from 5 to 10 minutes. 2021-08-22 says capture time increased from 10 to 15 minutes (after milestones added). So the sequence is 5 -> 10 -> 15 minutes.
2. **Faction power per member:** 2020-07-31: 40 per member, max loss -20. 2021-10-23: increased from 40 to 100; death power loss 4 -> 10. 2025-01-19: increased max from 100 to 150 per player.
3. **Faction relations limit:** 2020-07-31: 3 truces and allies, 24H re-truce cooldown. 2021-07-24: reduced to 1 ally and 1 truce; Max Friendly Relations upgrade raises it to 2.
4. **Faction size / capacity:** 2021-07-24: max 20 players (without upgrade), up to 30 (with upgrade). 2024-02-01: default capacity lowered from 20 to 15 players (upgradable to 25 through /f upgrades).
5. **Spawner max stack size:** 2020-07-31: up to 10. 2024-12-12: increased to 40 (previously 10). 2025-08-05: reverted to 10 (points-based /f top switch).
6. **Raid claim expiry:** 2024-12-12: raid claims expire after 8 hours (previously 24 hours). Earlier entries treat raid claims as the claim type for distant claims without an expiry stated.
7. **Base claim combat-tag duration:** 2024-12-12: base claims combat-tag players for 30s instead of 15s.
8. **Crystal availability (tinkering armor set pieces):** 2020-07-31 and 2025-02-07: tinker armor set pieces for 20% armor crystals. 2025-08-05: ability to /tinker armor set pieces into single crystals REMOVED.
9. **Heroic envoy crystals:** 2025-02-07: double and triple (rarer) crystals added to heroic envoys. 2025-02-13: double crystals REMOVED from heroic envoys — triples and quads only.
10. **Blackout vs anti-mkit crystals:** 2021-10-23: Blackout no longer negates anti-mkit crystals. 2021-05-09 (earlier): Blackout now affects Anti-MKit crystals. 2023-10-27: Blackout once again negates anti-mkit crystals. The three entries disagree across time (affects -> does not negate -> once again negates).
11. **/f top basis:** 2021-03-09: /f top based on faction points. 2024-12-12: /f top now based off spawner value alone. 2025-08-05: new points-based /f top system introduced.
12. **Yeti attack speed / durability:** 2024-03-07: Yeti's attack speed bonus reduced by 50%. 2025-08-20: Yeti axe dealt more durability damage than stated (bug).
13. **Collection chests / ATM / Cosmic Barrel:** 2021-04-02: ATM Machine and ATM Safe added (sell from 10% of collection chests; +18% scan). 2023-10-27: Cosmic Barrel added; ATM Machine, ATM Safe and Collection Chest REMOVED.
14. **/bah bid by command:** 2024-11-14: ability to place bid using /bah bid REMOVED. Earlier entries (2020-09-24) reference /bah bidding increments being fixed, implying command bidding existed.
15. **Cursed Block Pet buffs after 10s:** reported as a bug on 2025-01-19 (in 2025-08-05 text), again on 2025-02-13, and again on 2025-08-05 — the same fix appears three times, suggesting it recurred or was re-reported.
16. **Enderpearl / Escapist Pearl behaviour:** 2020-07-31: enderpearl cooldown starts when thrown. 2021-10-04: escapist pearls go through players. 2024-03-07: escapist pearls did not mention their ability to phase through players (bug). 2024-03-14: escapist pearls no longer work in faction claims (except premium claims).
17. **Jackpot ticket cap:** 2024-12-12: raised, max purchasable tickets now scale by planet age (previously 1,000). No earlier cap value is given elsewhere in the changelogs.
18. **KOTH points:** 2026-03-28: KOTH awarded the winning faction 2 KOTH points (listed as a bug fix, i.e. this was wrong). No other date states the correct KOTH point award in these changelogs.
19. **Outpost (Vanilla) XP from /tinkerer:** 2026-03-28: gave 3x XP instead of 2x (bug). Correct value per that entry is 2x.
20. **Milestone / stellar-well requirement:** 2024-11-07: stellar-well requirement brought down to 8 days. 2024-12-12: /end milestone day 3, ruins day 14, heroic envoys day 21; starting enchant limit 7.

---

*End of consolidated reference. 46 changelog dates. No claims about OriginalNetwork are made in this file.*
