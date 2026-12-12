# Living World — OriginalNetwork, 2026-12-11

Shaakir's brief (22:19–22:33 GMT): the world must feel alive — AI remember what their gear did, everyone knows everyone, progression is slow and earned, AI play like real players with different personalities.

## Gear memory (`src/Factions/GearMemoryService.php`)

- Every fight with a set is recorded against THAT set + enchant combination: who it killed, time-to-kill, damage dealt/taken, whether it survived, whether it was outgeared. Stored in `gear_memory.json`, 50 fights per set max. TTK = 0 means "unknown" and is excluded from the average (a player kill carries no fight start — unknown TTKs must not drag the average toward instant kills).
- **Learning:** `roleScore` ranks sets per role (win rate + damage/TTK for damage; survival rate + damage taken for tank). `bestSetForRole` picks the winner. A win while outgeared counts double — the set overperformed.
- **Archetypes** the AI builds toward: damage (`execute, rage, lifesteal, cleave, …`), tank (`overload, godly_overload, guardians, angelic, …`), ranger (`teleblock, cringe, snipe, longbow, …`). `classifyEnchants` picks the archetype with the most matches (ties: damage > tank > ranger); `recommendedEnchants(role)` is the build list when no fight data exists yet.
- **Explainable:** every choice traces to a set id, its enchants, and its fight record.

## Faction base storage (`src/Factions/FactionGearChestService.php`)

- One real chest block at /f home (one block east of home), same storage as the GUI: `/f chest` opens a real 54-slot chest window (drag items in/out, persists on change and on close). Contents are real items with real NBT/enchants.
- AI members take sets FROM the chest when they need them and put sets they made INTO it.
- Full chest: deposit fails, item is not taken. Enemy raids can loot at most 3 items, only during an active Raid Status (`raidLoot`).

## Social graph (`src/Factions/SocialGraphService.php`)

- Every AI has a relationship record with every other notable AI/player: trades, fights, help, scams, allies. Gossip spreads 1 hop per minute through relationships (`gossipTick`), never instantly to everyone.
- **Friendship:** strangers start at 20 (not 0). Trade +2, help +3, scam −5, betray −15. Friendship is worth up to +10 on trade acceptance and recruitment.
- **Big memory:** append-only, capped 2,000 entries (`recordMemory`, `memoriesBetween`). Debts are real (`recordDebt`/`repayDebt`/`owes` — overpaying settles exactly what is owed).
- **Market gossip:** recorded prices per item. A listing at ≥2× the recorded price is "overpriced" and gets called out in chat with the real price. If a RICH buyer (funds ≥ $100k) buys it anyway, the recorded price moves 25% toward the sale price — other sellers list higher, AI production shifts toward what is now valuable. Real supply/demand memory, not a fixed price list.
- **Diplomacy is lived:** allies answer help calls (`AiChatService::shouldGo` extends to allied factions), enemies remember grudges and hunt each other, truces broken feed reputation (−15) + grudge (40) + gossip (`recordBetrayal`).
- **Base AI are always doing something:** `activityFor` gives every member a visible activity (grinding spawners, building a G-Set, enchanting, trading, scouting, repairing, helping allies) — deterministic per member + 10-minute bucket, never idle.

## Progression — slow, earned, staged

- **Nobody starts in a maxed God Set.** Everyone starts with what their rank gives them (G/V/M kits) and the leather base sets below.
- **AI vault seeding:** every AI has in its /pv a BASE, UN-ENCHANTED version of every special set — leather versions (all 11 sets) with NO enchants. `CosmicArmorSetService::createLeatherBasePieces` makes them: dyed per-set (fixed mapping, plugin decision — the wiki publishes no leather colour per set), set name/lore, `markSet` NBT, unbreakable, NO enchants. **Known gap:** vanilla defence is NOT bridged (leather 7 total vs diamond 20) — the slow-start gap is intentional pacing; Shaakir can overturn it.
- **The climb:** AI buy books with real XP and apply them with real success/destroy rates, piece by piece — the same slow climb the player does. Gear improves with the economy: more money → better books → better G-Sets → higher sale prices or gifts to faction members. Day-1 AI gear vs later AI gear is visibly different (tests assert it).
- **Special sets come from play:** Envoys, LMS, quests, events (existing loot systems). Building a base can give a randomisation chest with 1–2 random un-enchanted leather special-set pieces.

## Chat — faction vs public, AI talking to AI

- `AiChatService`: faction business in faction chat, callouts/trash-talk/trading in public. AI talk to each other with real content (what they are doing, what they found, what they need).
- **Intents parsed from Shaakir's short messages:** `buy_request` ("yo anyone got a traveler set for sale"), `claim` ("yeah me"), `ask_enchants` ("what enchants are on it"), `ask_when` ("when did you get it"), `ask_price`, `decline`, `ask_spare` ("anyone got a spare White Scroll?"). Spare is checked before buy_request. Answers come from the real item + real history, never a fixed script. A "yes" moves the real item (and real money if a price was agreed) via trade/escrow.
- **Teammates share:** if a member needs armour, orbs, White Scrolls, books or money and another member has a spare, they provide it (real transfer, recorded).
- **Warzone patrols + choice to go:** a patrolling AI that spots an enemy derp fight calls it into faction chat with who, where (coordinates), what gear they look to be in, how many. Then each member decides (`shouldGo`: gear within 1 tier of the enemy, loyalty ≥ 40, not busy, healthy; saver stays home, eventer skips T4+). Nobody is force-teleported.

## Personalities (6 playstyles, persistent per AI, deterministic from name hash)

grinder (XP + production), eventer (LMS/KOTH/Envoys), gambler (jackpot, ≤2 tickets/day), trader (buys on /ah, sells), saver (spends nothing, stacks money), spender (buys books + tickets). Visible in what they actually do all day.

## Random events (`src/Factions/AiRandomEventService.php`)

1-in-60 per AI faction per minute tick, at most 1 per faction per hour. Types: `lucky_find` (real random book into a member's vault + chat), `surprise_envoy` (announcement + real book, NOT a second envoy system), `rival_showing_up` (rival member spotted near the faction's base chunk, 1-hour watch flag), `dupe_hunter`.

- **Dupe-hunter decision (recorded): FALSE ALARM.** The "dupe" is a miscount of sets the faction already owned; chest/vaults are counted, the count is unchanged, NO new items are created. The hunter's credibility (`dupeSense`, starts 100) drops −25 per false alarm. It plays out in faction chat like a real player ("oh I found a dupe guys check the chest…") and the AI learns from it. A real dupe would have silently broken the economy; a false alarm keeps it honest.

## Fairness

Shaakir's faction is NOT the strongest. Same chance for all 20 AI factions + the player's. No hidden buffs, no nerfed AI, no free wins. AI gear up, pot, pearl, retreat, call for help — and can kill him. F Top, wealth and gear are the shared scoreboard and the AI act on it.

## Canonical god sets per item type (`src/Enchantments/EnchantmentKnowledge.php`)

The god bow in `docs/reference/god-bow-lore-2026-12-11.jpg` is the bow target (Flame I, Unbreaking III, Power V, Punch II, Infinity III + Lethal Sniper V, Silence IV, Rage VI, Dimension Rift IV, Hellfire V, Longbow IV, Eagle Eye V, Unfocus V, Arrow Lifesteal V, Piercing V, Snare IV, Cringe I; Souls Harvested, 12 Enchantment Slots (Orb [+3]), "Forged By Raven", PROTECTED). Armour/swords/axes have DIFFERENT targets, from the wiki catalogue slot + tier + Shaakir's named enchants placed on the piece he named:

- Helmet (10): implants III, alien_implants III, drunk IV, destruction V, death_god III, resilience IV, smoke_bomb VIII, ender_shift III, chain_lifesteal V, soul_siphon IV.
- Chestplate (12): diminish VI, vengeful_diminish III, blood_lust VI, overload III, godly_overload III, aegis VI, tank IV, armored IV, enchant_reflect X, ghost III, deathbringer III, creeper_armor III.
- Leggings (6): exterminator III, lifebloom V, nutrition III, plague_carrier VIII, tombstone X, epidemic_carrier VIII.
- Boots (12): metaphysical IV, polymorphic_metaphysical IV, rocket_escape III, guided_rocket_escape III, ender_walker V, gears III, anti_gravity III, springs III, valor V, enlighted III, clarity III, ethereal_dodge I.
- Sword (12): assassin V, shadow_assassin V, disarmor VIII, deadly_disarmor VIII, execute VII, permanent_execute VII, inversion IV, reality_inversion IV, enrage III, unrestrained_enrage III, dominate IV, absolute_domination IV.
- Axe (12): cleave VII, mighty_cleave V, bleed VI, deep_bleed VI, devour IV, vampiric_devour IV, insanity VIII, extreme_insanity VIII, hex V, bewitched_hex V, corrupt IV, maliciously_corrupt IV.

Gaps (recorded, not invented): "Obsidian Shield" (Shaakir's leggings pick) and "Enlightened" are NOT in the wiki catalogue — the wiki name is "Enlighted" (legendary, Armor); leggings use the 6 wiki leggings enchants. AI gear-makers aim for the right set for the right piece (`nextMissing`, `canApply`): slot fit + no doubling + heroic prerequisite, nothing else invented — the wiki publishes NO mutual-exclusion matrix beyond "enchantments cannot be downgraded or doubled" and heroic-replaces-base. Stacking (wiki): Angelic, Armored, Heavy, Marksman, Martyr Valor. Synergies (wiki): Bleed + Devour + Blood Lust; Bleed + Deep Wounds / Bloody Deep Wounds; Blood Lust + Bleed.

## God-gear gossip + gank planning (`src/Factions/SocialGraphService.php`, `src/Factions/AiRandomEventService.php`)

When someone completes a god bow/set, `recordGodGear` stores the real facts (owner, item, kills, souls harvested) and spreads them as gossip through the social graph (1 hop/min, max 3 hops, 24h TTL) — never instant-global. AI talk about it with real facts: "rah guys that's a mad god bow, one tap bow. Did you know Void2Steps has it and killed X and Y with it? We should gank him next time we see him in Warzone and take it off him." The `god_gear_gank` random event plans the gank on a known carrier. **Death rules:** Warzone deaths drop inventory (no keep-inventory outside practice matches, which set `setKeepInventory(true)` + `setDrops([])`) — so a gank that kills a god-gear carrier in the Warzone can really take the gear. Practice/5v5 deaths are safe.

## Hoxton diplomacy (Shaakir's faction)

Shaakir's in-game name is **Void2Steps** (digit 2, not "VoidTwoSteps"). His faction is **Hoxton**. Allies: **Homerton, HollyST, Pembury** — allies help in fights, share intel, do not attack each other. Enemies: **LondonFields, Amhurst, BethnalGreen, RR, Kingsmead** — enemies grudge-hunt, raid, gank. `FactionDiplomacyService::ensureStandingDiplomacy` writes these relations every minute tick (bypasses the ally-limit gate — the limit governs player-requested alliances, not Shaakir's named diplomacy) and `decayedRelations` never lapses standing relations.

## Faction-chat gear requests

"hey can someone make me a very strong attacking set… an Engineer set or a Dragon set" → the member with the most resources volunteers ("yeah I'll take on that job"), builds it for real (real resources, real books, correct enchants per item type, heroic prerequisites, synergy/stack rules), then delivers it: into the faction gear chest + "it's ready — your {set} {role} set is in the faction chest, come grab it from /f chest" in faction chat + a direct message to the requester. One open job per faction; if the chest is full the pieces stay in the vault and the job waits. (`PlayerFactionAiService::requestGear` / `jobTick`, `AiChatService::parseGearRequest`.)

## Chat errands (Shaakir 2026-12-11 23:30 GMT)

Faction members understand normal human chat and DO it — no commands, no forms. Intents (tolerant of short/slangy/typo'd messages): `event_koth` / `event_lms` / `event_envoy`, `gear_request`, `meet` / `drop_item`, `help`, `gank`, `status`, `return_base`. A free member (active, loyalty ≥ 40, no open errand; events/ganks need gearTier ≥ 2) travels for real — KOTH/LMS/gank 120s, envoy 90s, meet 60s, help 30s, return 60s (plugin decision: base → Warzone ~2 min; no fake instant teleport into combat — the 5s /f assist banner is the only fast travel, and only for help calls). Arrival is real: KOTH registers the member as a contender holding the hill (5-min hold), LMS spawns them in the arena (LMS timers are player-only — AI contest by fighting the holder), envoy loots the nearest live drop for real (chest removed, 150 territory points, 30 faction XP, random book into the vault), meet hands the item over for real (player inventory, or the faction chest if he is offline). If nobody can go, they say so honestly with the reason — they do not fake it. (`PlayerFactionAiService::assignErrand` / `errandTick`, `FactionCampaignService::registerKothContender` / `claimEnvoyForFaction` / `kothPosition`.)

## Visual spec — scoreboard, chat, NPC (`docs/reference/scoreboard-chat-2018-11-16.jpg`)

- **Scoreboard** (`ScoreboardService::screenshotLines`): name aqua + date white ("Syke 11/16"), "Account" green + name, "Balance" gold + $1,596,850, "XP" aqua + total XP (66,272 — `ExperienceManager::getCurrentTotalXp`, not level), "KDR" red + "10.36 [114:11]" (new `PlayerKdrService`, real PlayerDeathEvents), "Faction" yellow + "1 / 3" (members online / total). Rank/coords/KOTH/online/tokens/footer sit below the screenshot block. The red numbers down the screenshot's right edge are the scoreboard's own line numbers — not copied as text.
- **Chat** (`ChatFormat` + `CosmicChatFormatter`, set in `SocialSimulationListener` before the AI-chat early return): rank prefix with asterisks + rank name, faction tag in <>, player name, rank name in colour, then the message — e.g. `**Essential<fish> Fimble2 Wasted: ...`. Rank ids are Trainee/tier1–5/Heroic/Interstellar; symbols "-" / "*" per tier (max 4); colours grey/green/gold/purple (plugin decision — the 2018 rank names were Essential/Reality/DuckTryhards, ours differ, same shape).
- **NPC:** a "Cosmic Agent" NPC stands in the spawn ring (white robe, gold trim skin) with a big white name and "20 HP" in red below it (`SpawnNpcService::agentNametag` — the HP is the NPC's real current health, refreshed on tap). Tapping it gives the server guide.

## Bow-shot fix (found by the god-bow test, 2026-12-11)

PMMP 5.51.3 fires arrow hits as `EntityDamageByChildEntityEvent($owner, $arrow, $victim, ...)` — the DAMAGER is the shooter (a Human), the CHILD is the Arrow. Every `$damager instanceof Arrow` check in the codebase was therefore false for real owned arrow hits, so bow-only procs (Longbow, Lethal Sniper's "bow" condition, Arrow Lifesteal, Arrow Deflect, `viaBow`) never fired. Fixed with `CosmicEnchantDispatcher::isBowShot($event)` (child is an Arrow, or damager is an Arrow for ownerless arrows), applied in `CosmicGSetProcListener` (snipe/longbow + the Arrow passed to `applyWeaponProc`), `CosmicCombatListener` (all `$damager instanceof Arrow` sites), and `CosmicGearCombatListener`. Verified by `/network test-godbow` (`src/Enchantments/GodBowTestService.php`): Phase A deterministic `applyWeaponProc` per enchant, Phase B natural — up to 60 real events per enchant through the plugin manager, each must fire at least once. Dimension Rift blocks are restored after the test; the test bots are closed when it ends.

## Tests

`tests/living-world.php` (gear memory learning, social graph friendship/memory/debts, market inflation, random-event bounds, chat intents, fairness). `tests/god-bow-lore.php` (tier colours, god-bow target, heroic prerequisites, White Scroll, orb slots line, canonical sets, canApply). `tests/scoreboard-chat.php` (KDR, scoreboard lines, chat format, Cosmic Agent). Full suite: 2,292 checks PASS.
