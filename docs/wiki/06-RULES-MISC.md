# 06 — Rules, Server Facts & Misc (CosmicPE Wiki Research)

Read-only wiki research for the OriginalNetwork Minecraft plugin (CosmicPE rebuild).
Public wiki only: base `https://wiki.cosmicpe.me/wiki/`. No code, tests, or checklists
were touched. Read 2026-12-11 (all pages crawled by the wiki fetcher that day unless
a different "Published" timestamp is noted — the wiki's "Published" timestamp is the
wiki import/publish time, not necessarily the content date).

Scope of this file: Main Page (server facts), all Rules pages, Sandbox pages,
Glossary, Guide (category page), Getting Started, Player Ranks, Milestones,
Custom Blocks, Utility Items, Sweeper Bot, plus every remaining wiki page found via
`Special:AllPages` that no other topic file covers, and topics searched for that
have NO wiki page. Changelogs are NOT redone here — see
`../ALL-CHANGELOGS-2026-12-11.md` (changelog entries are cited only where they
contradict, or fill a gap in, a page in this file).

Cross-references to sibling topic files (same wiki set, read 2026-12-11):
- Faction Rules — transcribed in full in `02-FACTIONS-RAIDING.md` §3; this file
  carries only a pointer + the redirect note (§6 below).
- Getting Started, Guide, Glossary, Player Ranks, Milestones — also transcribed in
  `05-PROGRESSION-NPCS.md` (§§1–4, 6). This file still transcribes them in full
  because they are assigned here; where the two files differ, both readings are
  recorded — see §15 Contradictions.
- Utility Items — listed in `01-ENCHANTING-GEAR.md` §0 table only; its content is
  NOT transcribed there, so §10 below is the only transcription.
- Sweeper Bot — `02-FACTIONS-RAIDING.md` §0 table records it as a redirect to
  Ragkii; see §14.2 below.
- The End — opened here by an index mistake; its content belongs to
  `04-EVENTS-BOSSES.md` and is NOT transcribed here (one-line pointer in §0).

## 0. Pages read — status table

| # | Page | URL | Status |
| --- | --- | --- | --- |
| 1 | Main Page | https://wiki.cosmicpe.me/wiki/Main_Page | Read in full. 13 images (see §16). |
| 2 | Chat & Player Conduct | https://wiki.cosmicpe.me/wiki/Chat_%26_Player_Conduct | Read in full. No images. Banned Skins row appears TWICE verbatim (§3). |
| 3 | Gameplay Rules | https://wiki.cosmicpe.me/wiki/Gameplay_Rules | Read in full. 3 images (owner skins). |
| 4 | General Rules | https://wiki.cosmicpe.me/wiki/General_Rules | Redirect to Chat & Player Conduct (same content as #2). |
| 5 | General rules | https://wiki.cosmicpe.me/wiki/General_rules | EMPTY stub — no rules content at all (§5). No images. |
| 6 | Faction Rules | https://wiki.cosmicpe.me/wiki/Faction_Rules | Read in full, but transcribed in `02-FACTIONS-RAIDING.md` §3 — pointer only here (§6). No images. |
| 7 | Base Rules | https://wiki.cosmicpe.me/wiki/Base_Rules | Redirect to Faction Rules (identical content). |
| 8 | Sandbox | https://wiki.cosmicpe.me/wiki/Sandbox | NOT empty — draft tables for Inventory Pets (38) + Custom Blocks (34) (§7). No image URLs returned in fetch. |
| 9 | Sandbox2 | https://wiki.cosmicpe.me/wiki/Sandbox2 | Test page (§7). No images. |
| 10 | Sandbox3 | https://wiki.cosmicpe.me/wiki/Sandbox3 | Test page (§7). 1 image (LMS thumbnail). |
| 11 | Glossary | https://wiki.cosmicpe.me/wiki/Glossary | Read in full (§8). No images. |
| 12 | Guide | https://wiki.cosmicpe.me/wiki/Guide | Category page, NOT a guide article (§14.1). 1 image. Member-page names not rendered in fetch. |
| 13 | Getting Started | https://wiki.cosmicpe.me/wiki/Getting_Started | Redirect to Getting started (§12). |
| 14 | Getting started | https://wiki.cosmicpe.me/wiki/Getting_started | Read in full (§12). 3 images with URLs + 4 image slots with NO URL + 1 video. |
| 15 | Player Ranks | https://wiki.cosmicpe.me/wiki/Player_Ranks | Redirect to Player ranks (§13). |
| 16 | Player ranks | https://wiki.cosmicpe.me/wiki/Player_ranks | Read in full (§13). No images. |
| 17 | Custom Blocks | https://wiki.cosmicpe.me/wiki/Custom_Blocks | Read in full (§9). 34 blocks. No image URLs returned in fetch (icon column empty). |
| 18 | Utility Items | https://wiki.cosmicpe.me/wiki/Utility_Items | Read in full (§10). 1 image (Glowstone Dust). |
| 19 | Milestones | https://wiki.cosmicpe.me/wiki/Milestones | Read in full (§11; also in 05 §6). No images. |
| 20 | Sweeper Bot | https://wiki.cosmicpe.me/wiki/Sweeper_Bot | COULD NOT OPEN — upstream fetch timeout, 2026-12-11 12:25 GMT (§14.2). Per `02-FACTIONS-RAIDING.md` §0 it redirects to Ragkii. |
| 21 | The End | https://wiki.cosmicpe.me/wiki/The_End | Opened by index mistake (outlink 62 vs 61); NOT transcribed here — belongs to `04-EVENTS-BOSSES.md`. 5 images with URLs + 6 image slots with no URL (§16). |

`Special:AllPages` (https://wiki.cosmicpe.me/wiki/Special:AllPages, read 2026-12-11)
lists 69 entries (0–68). Every entry is accounted for: the pages above, plus the
pages owned by the other topic files (enchanting/gear, factions/raiding, economy,
events/bosses, progression/NPCs), plus Changelog (already done in
`../ALL-CHANGELOGS-2026-12-11.md`). No AllPages entry is left unassigned.

---

## 1. Main Page — server facts

Source: https://wiki.cosmicpe.me/wiki/Main_Page

| Fact | Value (verbatim from the page infobox / text) |
| --- | --- |
| Owners | NeedleGalaxy (Muqsit), GxldenSteel, Speedwxgon (Art) — "owned and operated by 3 administrators" |
| Opening Date | July 3, 2016 |
| Game Type | Factions & PvP |
| Platform | Minecraft: Bedrock Edition |
| Server IP | play.cosmicpe.me:19132 |
| Server Version | v26.50 (as displayed on the Main Page when crawled 2026-12-11) |
| Server Region | US (Virginia) |

Text: "CosmicPE is a Minecraft Bedrock server exclusively featuring the factions
gamemode. … CosmicPE is only available on Minecraft: Bedrock Edition and supports
cross-platform across PC, PlayStation, Xbox, Android, iOS, and other supported
platforms."

### 1.1 History (verbatim substance)

- CosmicPE was founded in 2016 by NeedleGalaxy and MonkeyDLuffy368 as a rebrand of
  the then-popular survival, factions, PvP, and minigames server RumBenCraft.
- CosmicPE previously featured SkyWars and Murder Mystery gamemodes (both c. 2017),
  "but these were soon dropped to shift focus towards a new Hardcore Factions (HCF)
  gamemode during the same year."
- SylphHCF was founded by the developers of CosmicPE (NeedleGalaxy and Speedwxgon)
  in 2017 featuring HCF and Practice gamemodes. In 2018, CosmicPE went offline for
  a planned rewrite. In late 2019, SylphHCF went offline to speed up the CosmicPE
  rewrite. In 2020, CosmicPE release[d] Void Map #2, the first map since rewrite
  featuring an extensive changelog of additions. [sic — "release" is the wiki's word]
- Main Page also carries a featured-news strip at the top: "Patch, BUGFIX,
  COSMIC CRATE, 8 months ago" (no further detail in the fetch).

### 1.2 Images — Main Page

See §16 (Images appendix) for the full URL list: site banner (SVG + wide WebP),
lobby screenshot, the 3 owners' skins, the US flag icon, a globe icon, and
co-founder MonkeyDLuffy368's skin in the History section.

---

## 2. Rules — shared preamble (all rules pages)

Source: https://wiki.cosmicpe.me/wiki/Chat_%26_Player_Conduct (identical preamble
on https://wiki.cosmicpe.me/wiki/Gameplay_Rules and
https://wiki.cosmicpe.me/wiki/Faction_Rules)

- "The rules have been established for the community to abide by at all times. This
  will aim to ensure that everyone is safe and has an enjoyable experience."
- "Players are responsible for reading the rules upon joining. Disobeying the rules
  will result in the punishments stated below."
- "This list does not constitute the full extent of the rules but highlights major
  principles that all players should follow."
- "**If you are unsure about an action, ask a staff member. Do NOT assume it is
  legal.**"
- "**Excessive offences will be at the discretion of the upper staff and punishment
  will be at the discretion of the Admins.**"

---

## 3. Chat & Player Conduct — full rules

Source: https://wiki.cosmicpe.me/wiki/Chat_%26_Player_Conduct

### 3.1 Spamming

- Definition: "the act of sending irrelevant or unsolicited messages over the
  Internet. This is strictly forbidden in the Global Chat and will not be tolerated
  under any circumstances."
- Includes, but is not limited to: repeated use of the same word/phrase **3 or more
  times** to attract attention or to annoy others; repeated use of random
  characters/patterns; flooding the Global Chat.
- Punishments: 1st Offence: Warning; 2nd Offence: **8h Mute**; 3rd Offence:
  **24h Mute**; 4th Offence: **3d Ban**; 5th+ Offence: **7d Ban**.
- "Warnings issued for spamming will expire after **24 hours**."

### 3.2 Excessive Toxicity

- "Toxicity is the act of displaying bad attitude and behaviour by being very
  unpleasant towards others. CosmicPE is an ALL inclusive server and this will not
  be tolerated in the Global Chat. Keep everything family friendly. You are expected
  to respect each other as civilised humans regardless of your backgrounds and
  beliefs."
- Staff are volunteers; "They do not have the option of ignoring rule breakers. If
  you choose to disrespect or disregard them, you risk punishment."
- "Factions is a war based strategic game, we completely recognize that players will
  get upset, will flame each other, banter, and sometimes even lose their cool. What
  players have to remember is that there is a line between mocking an individual's
  in-game abilities or skills, and making threatening, hostile statements about/
  towards them as a person."
- "**This rule also extends to renamed items in chat being item'd, player names and
  nicks, and faction names.**"
- Includes, but is not limited to: excessive bypassing the default MC chat filter
  (casual cursing is fine); discrimination (Homophobia, Racism, Ageism, Sexism…
  etc). This includes the use of slurs such as "Ni**er", "N*zi" and "G*y" to insult
  others; promoting and/or encouraging suicide/self harm; staff disrespect;
  harassment; blasphemy; bullying; promoting and/or requesting sexually
  inappropriate material.
- Punishments: 1st Offence: Warning; 2nd Offence: **24h Mute**; 3rd Offence:
  **3d Ban**; 4th+ Offence: **7d Ban**.
- "Warnings issued for excessive toxicity will expire after **24 hours**."

### 3.3 DDOS Threats

- 'Threatening/admitting to "DoS or Dox" players is strictly forbidden and will not
  be tolerated whether you are joking, mocking, encouraging etc. Privacy is a very
  serious matter and should not be treated as a joke.'
- Violations include, but are not limited to: sharing one's personal information
  such as Full Names, IPs, Location…etc (Doxing); DoS threats.
- Punishments: 1st Offence: **Permanent Ban**.

### 3.4 Advertising

- "Advertising in the global chat is strictly forbidden and will not be tolerated."
- Includes, but is not limited to: server IPs/links/names/references (excluding
  featured servers); Discord invites; links/names/references which display content
  that is not related to CosmicPE.
- Punishments: 1st Offence: Warning; 2nd Offence: **8h Mute**; 3rd Offence:
  **24h Mute**; 4th Offence: **3d Ban**; 5th+ Offence: **7d Ban**.
- "Warnings issued for advertising will expire after **24 hours**."

### 3.5 Banned Skins — appears TWICE verbatim on the page

The Banned Skins row is duplicated on the wiki page itself (identical text twice,
once before Punishment Evasion and once after it). Both copies transcribed once
here; the duplication is a wiki-side quirk, see §15 C3.

- "The use of Inappropriate Skins at any time is not permitted. For example, skins
  that depict racist figures such as Hitler."
- "Wearing banned skins during PvP to provide yourself with an unfair advantage
  against other players is also strictly forbidden and will not be tolerated. Skins
  must be of normal size."
- Forbidden skins include, but are not limited to: height altered skins; invisible
  skins; 4D skins; nude skins; skins of racist figure.
- Punishments: 1st Offence: Warning and chance to remove banned material; 2nd
  Offence: **3d Ban**.
- The row ends: "Warnings issued for advertising will expire after **72 hours**."
  [sic — the Banned Skins row says "advertising"; apparent copy-paste error on the
  wiki. Recorded verbatim, not corrected.]

### 3.6 Punishment Evasion

- "Bypassing any punishment through the use of alternate accounts is not permitted.
  Successful attempts to evade such punishments will result in a harsher punishment
  without warning."
- "Players who knowingly harbour those who are evading their punishments will also
  risk a harsh punishment."
- "**SHARING ACCOUNTS IS HIGHLY DISCOURAGED. DO NOT PUT YOURSELF AT RISK.**"
- Punishments: 1st Offence: **Permanent Ban**.

### 3.7 Chargebacks

- "Chargebacks are against CosmicPE's ToS. No assistance will be provided with this
  process."
- "Your PayPal account will also be BANNED from making purchases on the CosmicPE
  Webstore and any other Tebex Webstore."
- "Any successful attempt to abuse the system by purchasing item(s) from the
  CosmicPE Webstore only to file a chargeback in order to have the player
  permanently banned may result in your account and PayPal account being banned
  from the CosmicPE Network."
- Webstore security: "grants you the ability to configure your security on the
  CosmicPE Webstore" (shop.cosmicpe.me, Settings). "IP-RESTRICTED configuration is
  recommended to prevent other players from making purchases for you. This ensures
  that others can not purchase items for you and issue a chargeback in the future,
  resulting in the permanent ban of your account from the CosmicPE Network."
- "It is DEFINITELY more safe and recommended to have payments for items (such as
  Ranks) made by your own PayPal account when another person is offering to
  purchase something for you as they will not be able to submit the chargeback
  against you."
- Punishments: 1st Offence: **Permanent Ban**.

Images on this page: none (no Images footnote in the fetch).

---

## 4. Gameplay Rules — full rules

Source: https://wiki.cosmicpe.me/wiki/Gameplay_Rules

### 4.1 Trapping

- "Players are entitled to an area of **2 blocks in height and 1 block in width
  (2×1 AREA)** without being obstructed. Trappers are permitted to have blocks
  placed overhead to isolate players into a confined 2×1 area."
- "Players must be given a fighting chance to defend themselves at all times. If a
  player chooses to enter a dangerous area they do so at their own risk and may
  face death."
- Banned traps include, but are not limited to: instant kills (e.g. hitting players
  from high places, resulting in death upon impact); traps which inhibit the use of
  `/spawn` or `/home` once out of combat, leaving the player trapped indefinitely
  (e.g. AFK water flow traps…etc); traps which inhibit players from defending
  themselves via hitting, eating, potting…etc (e.g. placing levers, crafting tables
  or anything of a similar nature to obstruct view and inhibit the players ability
  to fight); asking for "Wild PvP" or anything of the sort in which players unclaim
  land with the intention to claim on the arrival of another player.
- Punishments: 1st Offence: Warning; 2nd+ Offence: **7d Ban**.
- "Warnings issued for trapping will expire after **72 hours**."

### 4.2 Crushers

- "Construction and/or use of any crusher-style trap/derp which suffocates players
  and/or inhibits players from defending themselves through fighting, potting or
  eating etc… is strictly forbidden."
- "In the event where an enemy has glitched into a block, the attacker is to mine
  them out in order to ensure the victim has a fighting chance."
- Violations include, but are not limited to: any type of suffocation (pistons,
  sand, gravel, levers, anvils…etc) — excluding water.
- Punishments: 1st Offence: Warning; 2nd+ Offence: **7d Ban**.
- "Warnings issued for crushers will expire after **72 hours**."

### 4.3 Glitching

- "Glitching into or out of any construct (including bases and traps) is strictly
  forbidden. This does include entering inaccessible parts of the warzone(s). Taking
  advantage of any other forms of glitching will result in the same punishment."
- Methods include, but are not limited to: enderpearls; block breaking; ceggs;
  F5 key.
- Punishments: 1st Offence: Warning (if no losses to any faction bases); 2nd+
  Offence: **7d Ban**.
- "Warnings issued for glitching will expire after **72 hours**."

### 4.4 Exploits

- "Utilising any glitch/exploit within CosmicPE and Minecraft itself to provide
  yourself or others with an unfair advantage against other players is strictly
  forbidden."
- "If any major exploits are found, they are to be reported to NeedleGalaxy,
  GxldenSteel, or Speedwxgon." (the three owners; their skins are the page's only
  images — see §16.)
- Includes, but is not limited to: item duplication; buying/accepting/selling items
  obtained illegitimately; other major exploits.
- Punishments: 1st Offence: **14–70d Ban**.
- "Warnings issued for glitching will expire after **72 hours**." [sic — the
  Exploits row repeats the glitching warning-expiry line verbatim.]

### 4.5 Cheating

- "Hacked clients, macros, resource packs and so on, which modify your gaming
  experience on our server to provide you with an unfair advantage against other
  players [are] strictly forbidden."
- Includes, but is not limited to: hacked clients (Cheat Engine, Horion…etc);
  banned resource packs (x-ray, minimaps with player locations…etc); macros or
  hardware modifications (timer, autoclicking, double clicking, paperweights and
  anything that replicates the behaviour of an autoclicker); automating
  aspects/actions within the game (auto-jump, auto-run, auto-feed…etc).
- Punishments: 1st Offence: **7d Ban**; 2nd Offence: **14d Ban**.
- "**Excessive offenses that follow will be reviewed by upper staff and punishment
  for continued abuse will be at the discretion of the Admins / Owners.**"

### 4.6 Harbouring/Teaming with Cheaters

- "Knowingly aiding/allying with a hacker will result in a TEMPORARY BAN without
  warning for the same ban reason as the hacker."
- "Claiming innocence will **NOT** change the outcome of the punishment."
- "**It is recommended that you avoid joining the factions of known offenders to
  prevent being at the wrong place at the wrong time. Again, claiming innocence
  will NOT change the outcome of the punishment.**"
- Appeals: "Those who appeal are required to be screen-shared by a CosmicPE Staff
  Member which must be recorded by the staff ONLY. Any attempt to deceive us by
  lying to claim innocence and still found to be guilty through an SS will result
  in an EXTENDED TEMPORARY BAN for **14 DAYS**."
- Punishments: 1st Offence: **7d Ban**; 2nd Offence: **14d Ban**.
- "**Excessive offenses that follow will be reviewed by upper staff and punishment
  for continued abuse will be at the discretion of the Admins / Owners.**"

Images on this page: the 3 owner skins (NeedleGalaxy, GxldenSteel, Speedwxgon —
same URLs as Main Page) in the Exploits row. See §16.

---

## 5. General Rules / General rules — redirect + empty stub

### 5.1 "General Rules" (capital R) — redirect

Source: https://wiki.cosmicpe.me/wiki/General_Rules

The page opens "(Redirected from General Rules)" and shows the **Chat & Player
Conduct** content verbatim (identical to §3 above, including the duplicated Banned
Skins row and the "Published: 2026-12-11T11:14:32Z" stamp). There is no separate
"General Rules" ruleset — it is an alias for Chat & Player Conduct.

### 5.2 "General rules" (lowercase r) — EMPTY stub

Source: https://wiki.cosmicpe.me/wiki/General_rules — Published: 2025-02-28T17:46:42Z

This page has **no rules content at all**. Its entire body is the MediaWiki notice:
"Your IP address will be publicly visible if you make any edits." Do not treat it
as a rules page; the live rules live on Chat & Player Conduct (§3), Gameplay Rules
(§4) and Faction Rules (§6).

---

## 6. Faction Rules — pointer only (transcribed in 02-FACTIONS-RAIDING.md)

Source: https://wiki.cosmicpe.me/wiki/Faction_Rules — Published: 2025-08-16T09:24:29Z.
No images.

Per the brief, Faction Rules is NOT duplicated here in detail. Full transcription:
`02-FACTIONS-RAIDING.md` §3 (strike system §3.1, Base & Buffer §3.2, Illegal Value
Protection §3.3, Illegal Buffer Repairs §3.4, Core Chunks & Faction Point System
§3.5). One-line summary of what that file records, for index purposes only:

- Strike ladder (each strike also = ineligible for that week's `/f top` rewards +
  points lock for the remainder of the week): 1st = Warning Strike; 2nd = 30%
  reduction of Value/Points; 3rd = 40%; 4th = 50%; 5th = Full DQ; all reductions
  calculated at the end of the season.
- Base shell max 15×15 chunks; buffer up to 20 chunks from the base; total max
  35×35 chunks; max 10 reverse layers (1 block thick) between base floors; 1× sand
  wall per chunk, max 20 in a maxed buffer; 24 hours to resolve non-compliance.
- Spawners and Custom Blocks must be exposed at all times (no water/obsidian/
  unceggable encasing, no TNT protection, no flooding grinder boxes, no small
  storage boxes); split member boxes must each be a minimum of 2×2×3 chunks —
  the wiki parenthetical "(32x32x32 blocks)" is internally inconsistent, see §15 C4.
- No Gen Bucket repairs during an ongoing raid (Gen Buckets disabled during a Raid
  Session); repair by hand; no intentional FPS-lag blocks (enchantment tables,
  carpets, chests).
- No undermining core chunks / the faction point system (alt-faction core-chunk
  lines, parking a core chunk on enemy claims so raid claims never expire,
  unclaiming to prevent raiding, alt factions/accounts holding or farming points,
  farming points at all including by agreement).

### 6.1 "Base Rules" — redirect

Source: https://wiki.cosmicpe.me/wiki/Base_Rules

"(Redirected from Base Rules)" to Faction Rules — identical content, no separate
page. (The fetch's "Published" stamp on this redirect read 2026-12-11T12:23:54Z,
i.e. the crawl time, not a content date.)

---

## 7. Sandbox, Sandbox2, Sandbox3

### 7.1 Sandbox — NOT empty: draft tables (Inventory Pets + Custom Blocks)

Source: https://wiki.cosmicpe.me/wiki/Sandbox — Published: 2025-04-23T15:57:25Z

Sandbox is a working draft page, not a test page. It contains two full tables:

1. **"Available Inventory Pets"** — 38 pets with max level + ability (table below).
   This is the same pet list as the canonical Inventory Pets page (transcribed in
   full in `05-PROGRESSION-NPCS.md` §8.2, which also counts 38 pets). Values below
   are transcribed from the Sandbox copy; where Sandbox and the canonical page
   differ, see §15 (the Crystal Golem / Evolution discrepancies in `05` §11.3–11.4
   concern the canonical page vs the changelog, not Sandbox vs canonical).
2. **"Available Custom Blocks"** — 34 blocks, wording identical to the canonical
   Custom Blocks page (§9 below). NOT repeated here; see §9.

No image URLs were returned for this page in the text fetch — the icon column of
both tables rendered empty. (Icons presumably exist on the live page but were not
exposed by the crawl; recorded as "no URLs returned", not as "no images".)

#### 7.1.1 Available Inventory Pets (Sandbox copy — full table)

| Pet | Max level | Ability (verbatim substance) |
| --- | --- | --- |
| Abominable Snowman | 3 | [Polymorph] target player, transforming them into a harmless, immobile snowman for 14s. Any melee damage dealt to them will break the spell. |
| Aether Fairy | 5 | Gives caster Aether Fairy buff for 30s, decreasing incoming damage by 5%. Does not stack. |
| Alchemist | 10 | Spawns up to 3x items from the Alchemist /vkit (LVL: 1) loot table. |
| Anti Teleblock | 10 | Removes [Teleblock]. |
| Arcane Creeper | 5 | Spawn an Arcane Creeper. A specialty creeper that deletes all: Enchantment Tables, Daylight Sensors, Stairs, Slabs. |
| Banner | 10 | Spawn, Place /f banner at current location. (no soul cost) |
| Banshee | 10 | Activates [RKO]: 1.5x DMG to all players (8s); Immune to Freezes (8s); Gears V (8s); AoE (8x8) Silence IV (8s); Negates enemy Phoenix (5s); Negates enemy Holy White Scrolls (5s). |
| Blackscroll | 10 | Increase the % success rate of enchantment books generated by the next blackscroll or heroic blackscroll you use by 1%. |
| Blacksmith | 10 | Fixes all of your active equipment. |
| Bless | 5 | Instant /bless. |
| Bloodhound | 6 | Affects target player with [Tag]: Auto-/f focus target player; Anti-Bless Slowness I (10s); Silence target player (10s); 1.5x DMG to target player for (10s); Target visible on /near for (30s); Target cannot use Titan Pet for (10s). |
| Crystal Golem | 10 | Increase the % application chance of the next Armor Set Crystal you attempt to apply by 0.5%. |
| Cursed Block | 3 | All blocks in a 3x3 area become "Cursed" for 10s, removing enemy's Jump Boost and Speed, and increasing your outgoing damage by +10% when enemies are standing on any of them. |
| Demonic Impling | 5 | Gives caster Demonic Impling buff for 30s, increasing outgoing damage by 5%. Does not stack. |
| Enchanter | 10 | Increase the % success rate of the next enchantment book you attempt to apply by 1%. |
| Evolution | 10 | Increases level of lowest /vkit by 1 and a 1% chance to double level up. |
| Exploding Turkey | 5 | Shoots an Explosive Turkey that will detonate upon contact, applying Knockback I and a Freeze (2s) to enemies within a 3x3 radius of the explosion. |
| Feign Death | 4 | Fake your own death. [Feign Death] |
| Fiery Spirit | 4 | Reduces any active Silence/Blackout effect's duration by 4s. |
| Gaia | 4 | Call upon the wrath of Nature. [Nature Wrath I] (50% Duration) |
| Jailbreak | 5 | Spawns 1x Arcane TNT in a random 3x3 radius around the caster. Arcane TNT deletes all: Enchantment Tables, Daylight Sensors, Stairs, Slabs. |
| Lava Elemental | 10 | Fills up to 32x empty buckets in your inventory into lava! + Adds 25x Fat Bucket charges to all Fat Buckets! |
| Loyal Goblin | 3 | Removes any active Soul Tether effect. |
| Raid Creeper | 5 | Spawn a Raid Creeper (Lucky + Tactical) (100% Spawner Drop Rate). |
| Sell Bot | 3 | Automatically /sell all items you pickup for the next 1m! |
| Shackled Golem | 4 | Immune to (almost) all knockback for 11s. |
| Skrrt | 5 | Activates [Skrrt]: Freezes enemy players within 16x16 for (2s); Disables /fly; combat tags enemy players within 16x16; Apply Gears V for (2s); Invulnerable for (2s); Cannot attack for (2s). |
| Smite | 5 | Casts a powerful /smite at the target entity. If affecting a player, they will also be frozen in place for 1.25s. |
| Stitches | 4 | Silence nearby enemy pets, preventing any enemy player from using pets in a 8x8 radius for 22s. |
| Tesla | 10 | Removes all soul costs from any action for 5s. |
| Titan | 5 | Activates [Unbreakable]: Immune to Freezes (10s); Immune to Teleblock (10s); -50% Incoming DMG (10s); 1.25x DMG to all players (10s); Gears IV (20s); Shockwave II effect; Clears all Freezes; Automatic /fix all. |
| Vile Creeper | 5 | Spawn a Vile Creeper. Corrupts the area it explodes in, applying [Rot and Decay V] for a 5 second duration. |
| Warlock | 6 | Call upon the evil forces of [Demonic Gateway I]. |
| Water Elemental | 10 | [Fills] empty buckets in your inventory into water! [Wiki text as fetched reads "empty buckets in your inventory into water!" — verb implied from the Lava Elemental row.] |
| Witcher Pet | 5 | Activates [WITCHER]: Immune to (almost) all Knockback (10s); Teleblocks enemies in a 8x8 radius (10s); Freezes enemies in a 8x8 radius (1s); Negates enemy Ragdoll in a 8x8 radius (5s); Silences enemy Soul Enchants in a 8x8 radius (5s). |
| World Destroyer | 6 | Summon the power of Yijki's [Dimensional Cage] ability (3s). |
| XP Booster | 10 | Gain a 1.425x Vanilla XP increase for 5m! |
| Yijki Controller | 5 | Randomizes the current ability + weakness of any Yijki Boss nearby. |

### 7.2 Sandbox2 — test page, no content

Source: https://wiki.cosmicpe.me/wiki/Sandbox2 — Published: 2025-05-03T09:02:56Z

One line, as briefed: a template test page — "Quick facts: Sandbox2, Indicator,
Hello world, Subtitle, 1st section, 1st section's subtitle, 1st item's label,
item's content, 2nd section, …" No real content. No images.

### 7.3 Sandbox3 — test page, no content

Source: https://wiki.cosmicpe.me/wiki/Sandbox3 — Published: 2025-03-25T16:23:32Z

One line, as briefed: an image-thumbnail test page — "This is a thumbnail sized
image", "This is a 400px thumbnail sized image", sections "Test" and "Test 2", a
"Quick facts: Sandbox3 / Ant hill / Rare world structure" template test. One
image: a 300px LMS thumbnail (see §16). No real content.

---

## 8. Glossary — full list

Source: https://wiki.cosmicpe.me/wiki/Glossary — Published: 2026-12-11T11:14:36Z.
No images. Transcribed exactly as on the page (grouped by letter; no A, E, F, J,
K, Q, R, U, V, W, X, Y, Z sections exist on the page).

- **B:** bidi — Bidirectional Teleportation; bs — Black Scroll.
- **C:** cb — Custom Block; cc — Cosmic Crate; ce — Custom Enchantments; cf — Coin Flip.
- **D:** dc — Disconnect, Disconnected; dd8 — Deadly Disarmor VIII.
- **G:** gloot — Godly loot; go3 — Godly Overload III; gset — God set.
- **H:** hackusating — Accusing a player of cheating.
- **I:** icf — Item Coin Flip; ig — Iron Golem.
- **L:** lb — Lootbox; lt — Loot Table.
- **M:** motb — Mark of The Beast.
- **N:** nan — Nandaka (Admin Weapon).
- **O:** ow — Overworld.
- **P:** ptb config — A phrase used when hackusating a player.
- **S:** sh — Stronghold.
- **T:** the incident — An incident where a trusted CosmicPE builder abused their
  power; trav — Dimensional Traveler (Armor Set); turkipvp — An action of twerking
  for items lost upon a recent death.

Also transcribed in `05-PROGRESSION-NPCS.md` §3.

---

## 9. Custom Blocks — full list (34 blocks)

Source: https://wiki.cosmicpe.me/wiki/Custom_Blocks — Published: 2026-12-11T11:26:36Z

Intro (verbatim substance): "Custom Blocks are uniquely modelled blocks that
provide special abilities." "Custom Blocks provide periodical Faction Points, and
cost money to mine depending on the custom block." (No per-block mining cost or
Faction Points amount is stated on the page. "Faction Points" links out, but there
is no standalone Faction Points page on Special:AllPages.)

The same 34-block table also appears on the Sandbox draft page (§7.1) with
identical wording. No image URLs were returned for this page in the text fetch —
the icon column rendered empty (see §16 note).

| Name | Effect (verbatim substance; per-chunk caps as stated) |
| --- | --- |
| Amplifier | Increases the success rate (+1% for each day placed, up to +5%) and decreases the destroy rate (−1% for each day placed, up to −5%) of books extracted from the Hack Terminal custom block in the same chunk. NOTE: Place up to 10 per chunk for a Success Rate increase of up to 50% and a Destroy Rate decrease of up to 50%. |
| Anti TNT Forcefield | Negates all Custom TNT, making it behave like regular TNT in the chunk it is placed in. |
| Boom Crate | Generates custom TNT (3 for each day placed, up to a maximum of 21). "Primed to detonate as the clock strikes midnight". |
| Bountiful Horn | Increases the upper dust range by 1% when tinkering books in the chunk it is placed in. NOTE: Place up to 4 per chunk for an increase of up to 4%. |
| Box of Chocolates | Generates custom creepers (4 for each day placed, up to a maximum of 24). |
| Candy Cane Plantation | Increases Outgoing Damage to enemy players by +1% in the chunk this custom block is placed in. NOTE: Place up to 10 per chunk for an increase of up to 10%. |
| Cauldron | Receive one of the following player world buffs for 5 minutes: Phantasm: +5% Outgoing Damage; Stolen Mind: −5% Incoming Damage; Spooky Aura: Immune to Heroic Pets. |
| Champagne Bottle | Right-Click to pop, increasing all mob drops by 20% for a limited time (5m for each day placed, up to 20m). NOTE: Place up to 1 per chunk. |
| Christmas Cards | Configure a custom hologram message. NOTE: Place up to 3 per chunk. |
| Consecration Altar | Cleanse Time: 2 days. Cleanses Holy White Scroll corruption from any piece of gear that is corrupted or semi-corrupted by 1 phase. |
| Cosmic Barrel | An infinite-storage container which collects mob drops from mobs located in the chunk this custom block is placed in. Provides a mechanism to view, obtain, and sell all mob drops. NOTE: ONLY 1 Cosmic Barrel can be placed per chunk. |
| Cosmic Trophy | 0.25% chance to draw the Stellar-Well without consuming your stone. NOTE: Place up to 8 per chunk for an increase of up to 2%. |
| Creeper Disrupter | Negates 50% of all Custom Creepers, making it behave like regular Creepers in the chunk it is placed in. |
| Dark Matter | Level up any unlocked /gkit. |
| Enchanted Meteorite | Increases the success rate and decreases the destroy rate by 1% when revealing unexamined enchantment books. NOTE: Place up to 3 per chunk for a Success Rate increase of up to 3% and a Destroy Rate decrease of up to 3%. |
| Faction Crystal Generator | "Use this generator to create your own Faction Crystals from the comfort of your own base." (No rate/amount stated.) |
| Forbidden Books | Converts monster souls to soul at a more efficient (up to 100% over a 7 day period) rate. |
| Ghast Totem | Increases Ghast kill amount by up to 25% in the chunk it is placed in. The kill amount % will gradually increase over 3 days. NOTE: Place up to 8 per chunk for an increase of up to 200%. |
| Hack Terminal | Items placed in the Hack Terminal will have all their enchants removed and converted into enchant books after the Extraction Time has elapsed. Each book's success rate and destroy rate can be increased and decreased respectively if Amplifier custom blocks are placed within the same chunk. (No Extraction Time value stated on the page.) |
| Halloween Candles | Chance to either redeem a weekly lootbox while not consuming it, or consume the lootbox but give only 1 guaranteed item when right-clicking this block with the lootbox in your hand. |
| Jack O' Lantern | Doubles drop rates of items dropped by mobs in /warp end for 20 minutes on use. |
| Leviathan Totem | Chance to double mob spawner drops (1% for each day placed, up to 5%) in the chunk it is placed in. NOTE: Place up to 4 per chunk for an increase of up to 20%. |
| Milk and Cookies | Receive one of the following effects: 2x End Monster Loot for 30m; +25% Outgoing PvE Damage for 20m; −25% Incoming PvE Damage for 20m; +30% Outgoing Boss Damage for 20m. |
| Mini Christmas Tree | Obsidian in the chunk this custom block is placed in is given a 2s "cooldown" between each durability damage, meaning obsidian walls will no longer get 1 shot by cannons. NOTE: Place up to 3 per chunk for a cooldown of up to 6s. |
| Mini Snowman | Iron Golems killed in the chunk this custom block is placed in have a chance (+0.1% for each day placed, up to +0.5%) to drop Snowman Souls instead of Iron. NOTE: Place up to 3 per chunk for an increase of up to 1.5%. |
| Pet Incubator | "This incubator increases any pet's level by 1." |
| Pile of Coal | Increases success rate (+1% for each day placed, up to 2%) when applying Enchantment Orbs and Armor Sockets in the chunk this custom block is placed in. NOTE: Place up to 5 per chunk for an increase of up to 10%. |
| Planet Monitor | Gives extra EXP (+1% for each day placed, up to 5%) for each item tinkered. |
| Pumpkin Pie | Receive one of the following effects: Immune to Silence for 5–10m; Jump Boost III–IV for 5–15m; Speed III–IV for 5–15m. |
| Roast Turkey | Receive one of the following effects: No Soul Enchant Costs for 5–10m; Immune to Holy White Scroll Negations for 5–10m; −50% Combat Tag Duration for 15m; Immune to Trap for 5–10m. |
| Skull of Doom | "This skull increases any sword's Titan Attribute level up 1." |
| Snowball Pile | Increases walk speed by 10% for all allies in the chunk this custom block is placed in. NOTE: Place up to 5 per chunk for an increase of up to 50%. |
| Soul Gem Generator | "Possessed with souls, this generator is enriched with soul gems ready to be dispensed in exchange for experience bottles." (No rate/amount stated.) |
| Soul Lure | Increases Snowman Soul drop rate by up to 25% in the chunk it is placed in. The drop rate % will gradually increase over 3 days. NOTE: Place up to 4 per chunk for an increase of up to 200%. |

---

## 10. Utility Items — full list

Source: https://wiki.cosmicpe.me/wiki/Utility_Items — Published: 2026-12-11T12:23:45Z.
One image (Glowstone Dust, §16). This page's content is NOT transcribed in any
other topic file.

### 10.1 Trinkets & PvP

"Trinkets are mostly soul-powered utility items that grant players temporary but
impactful abilities during combat or exploration." (Each item's Minecraft item
type is given on the page after its name, e.g. "Anti Projectile Forcefield Torch";
those base items are recorded in brackets below.)

- **Anti Projectile Forcefield** [Torch] — Generates a protective forcefield around
  the player, negating incoming projectile damage by −50% for 15 seconds. Soul
  Cost: 100 souls. Cooldown: 40s.
- **Battlestaff of Yijki** [Blaze Rod] — "An evil nether bark staff imbued with the
  essence of Yijki." Effect: Revenge of Yijki. Soul Cost: 375 souls. Cooldown: 120s.
- **EMP Pulse** [Redstone Torch] — "Emits a large electromagnetic pulse, combat
  tagging ALL players within the device's radius. Players can only be effected by
  1 EMP every 3 minutes." Radius: 7x128x7. Soul Cost: 300 souls. Cooldown: 300s.
- **Escapist Pearl** [Ender Pearl] — "An elusive teleportation pearl capable of
  phasing through: String, Cobweb, Players." "Escapist Pearls cease to function in
  faction claims other than premium claims." (No soul cost / cooldown stated.)
- **Explosive Snowball** [Snowball] — "A rare snowball imbued with TNT launching
  the user and anyone nearby away." NOTE — the text immediately following this
  entry on the wiki page reads: "Place down to create an inter-dimensional rift
  that allows faction members to travel to your location using the `/f assist`
  command. Duration: Item specific. Soul Cost: Item specific." That rift text does
  not match a snowball and appears to belong to a different (unnamed on the page)
  item whose heading is missing/merged in the wiki markup. Recorded as printed;
  see §15 C8.
- **Haunted Tombstone** [Clay] — "Summons a barrage of Tombstone X to rain down upon
  your enemies. All enemies hit by Tombstones in radius are frozen + silenced!"
  Radius: 16. Soul Cost: 500 souls. Cooldown: 3m.
- **Soul Anvil** [Anvil] — "A powerful trinket that heals durability of all equipped
  armor by 10% in exchange for souls." Soul Cost: 100/use. Cooldown: 90s.
- **Soul Gem** [Emerald] — "Enables the use of soul enchants and trinkets while in
  soul mode. Click to activate soul mode. Soul Gem must remain in inventory for
  soul mode to remain active." `/splitsouls <amount>` will deduct the `<amount>`
  requested and create another soul gem. Soul Gems can be stacked to combine soul
  counts. (See §14.3 — no dedicated Soul Gems wiki page exists.)
- **Soul Pearl** [Ender Pearl] — "A rare trinket that functions like a normal ender
  pearl, but costs souls instead of being consumed on use." Soul Cost: 5/pearl.

### 10.2 G-Set Creation & Customization

- **Alchemy Shard** [Firework Star] — No description on the page (heading + item
  type only).
- **Armor Socket** [Tripwire Hook] — "Armor Sockets are specialized upgrade slots
  that can be applied to leggings and chestplates, enabling advanced item
  customization. These sockets are a prerequisite for equipping powerful Amulet,
  Backpack, and Belt Item Mods. Armor Sockets can have up to three slots
  (Multi-Armor Socket), allowing for three different Item Mods to be equipped at
  once." This item has a % success rate (value not stated).
- **(Heroic/Godly) Black Scroll** [Ink Sac] — **Black Scroll**: Removes a random
  enchantment from an item and converts it into an enchantment book with the same
  success rate stated on the black scroll item, and 100% destroy rate. A normal
  black scroll will not extract heroic or mastery enchants. **Heroic Black Scroll**:
  Functions identically to a normal black scroll, with the added functionality of
  removing heroic enchants. This item also does not have a static book success
  rate, but rather a range between $x−y$ stated on the item. **Godly Black Scroll**:
  Removes a *specific* enchantment from an item. Godly Black scrolls also do not
  feature a static book success rate, but rather a range between $x−y$ stated on
  the item.
- **Enchantment Orb** [Ender Eye] — "Increases the amount of applicable enchants on
  armor pieces (Armor Enchantment Orb) or weapons (Weapon Enchantment Orb). Orbs
  can range from [10] - [16] enchants." This item has a % success rate (value not
  stated).
- **Heroic Upgrade** [Yellow Dye] — "An item that converts existing diamond armor
  set equipment into it's heroic counterpart." [sic] This item has a % success rate
  (value not stated).
- **Holy Water** [Milk Bucket] — "A consumable that increases the number of Holy
  White Scrolls that can be applied to a semi-corrupted item by `<amount>`."
- **(Coloured) Item Lore Crystal** [Red Dye] — "Apply a custom line of lore to
  customize equipment." **Colored Item Lore Crystal**: Apply a *colored* custom
  line of lore to customize equipment.
- **Magic Dust** [Sugar / Glowstone Dust] — "Also known as **Primal Dust** (Glowstone
  Dust image) if rate is ≥10%, increases the success rate of an enchantment book
  by a pre-set %." (No % value stated on the page.)
- **Omni Crystal** [Snowball] — "Converts any non-specialty armor equipment into
  Omni, allowing it to be used with any armor set." This item has a % success rate
  (value not stated).
- **(Godly) Randomization Scroll** [Paper] — "Apply onto an enchanted book to reroll
  the success and destroy rates. Each tier of enchantment has it's own
  randomization scroll." [sic] **Godly Randomization Scroll**: Functions like a
  normal randomization scroll but works on all enchantment tiers.
- **Soul Tracker** [Paper] — "Collects souls depending on the tier of randomization
  scroll." [sic — the page says "randomization scroll" where "soul tracker" tier
  is meant; recorded verbatim.] **Simple**: 5 souls/1 player kill; **Unique**: 10
  souls/1 player kill; **Elite**: 15 souls/1 player kill; **Ultimate**: 20 souls/1
  player kill; **Legendary**: 25 souls/1 player kill; **Godly**: 40 souls/1 player
  kill. "Previously tracked souls will be released on application."
  `/withdrawsouls <amount>` will withdraw harvested souls from the item in hand,
  giving the player a Soul Gem.
- **Titan Attribute Booster** [Ender Eye] — "Increases the level of any titan
  attribute imbued on a weapon, increasing it's level by +1." [sic] "Only 1 booster
  is applicable per 24 hours." Extracts the Titan Attribute orb from a weapon,
  resetting it's level to 1. The orb will have a 100% success rate. (The extraction
  sentence appears under this same heading on the page; whether extraction is a
  second function of the booster or a separate item is not distinguished on the
  page.)
- **(Godly) Transmog Scroll** [Paper] — "Organizes enchantments by rarity and adds
  a lore count (e.g. [12]) to item name." **Godly Transmog Scroll**: Allows
  cusomization [sic] of the order of enchantments on an item.
- **(Holy) White Scroll** [Map] — "Applicable to a piece of equipment to protect it
  from the next failed book application by consuming the scroll instead of
  destroying the item." **Holy White Scroll**: "Applicable to a piece of equipment
  that gives a 100% chance of retaining the item upon death and Semi-Corrupts it.
  Upon the application of 3 holy white scrolls, the item will become corrupted,
  preventing the use of further holy white scrolls." "Holy White Scrolls can be
  negated by various sources such as Phantom set, Monopoly mask and various
  Inventory Pets and Item Mods."

---

## 11. Milestones — time-based progression unlocks

Source: https://wiki.cosmicpe.me/wiki/Milestones — Published: 2026-12-11T12:23:52Z.
No images. Also transcribed in `05-PROGRESSION-NPCS.md` §6.

"**Milestones** is a time-based progression system. These are unlockable features
and mechanics that gradually become available as the world ages." Unlock times are
in days since the world/map started (SOTW = start of the world, referenced by the
Kits rows). The changelog file records `/fund` renamed to `/milestone`
(`../ALL-CHANGELOGS-2026-12-11.md`).

### 11.1 Black Market Auction House

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| /bah (1x Listings) | 7 Days | /bah will list 1 item every 30 minutes. |
| /bah (2x Listings) | 14 Days | Doubles listing capacity in /bah. |
| /bah (3x Listings) | 21 Days | Triples listing capacity in /bah. |

### 11.2 Enchantment Slots

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| 7 Enchant Limit | 0 Days | Base enchant limit for gear. |
| 8 Enchant Limit | 1 Day | Can use up to 8 enchants. |
| 9 Enchant Limit | 2 Days | Can use up to 9 enchants. |
| 10 Enchant Limit | 3 Days | Can use up to 10 enchants. |
| 11 Enchant Limit | 4 Days | Can use up to 11 enchants. |
| 12 Enchant Limit | 5 Days | Can use up to 12 enchants. |
| 13 Enchant Limit | 6 Days | Can use up to 13 enchant. [sic] |
| 15 Enchant Limit | 7 Days | Can use up to 15 enchants. |
| No Enchant Limit | 8 Days | Removes enchant limits altogether. |

Note the jump: 13 at day 6, then 15 at day 7 — there is no 14-enchant milestone
on the page. Also note the changelog file: "Milestone: starting enchant limit
increased to 7" — consistent with the 0-day row.

### 11.3 Masks

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| Double Masks | 3 Days | Enables useage of double masks. [sic] |
| Triple Masks | 5 Days | Enables useage of triple masks. |
| Quad Masks | 7 Days | Enables useage of quad masks. |
| Penta Masks | 10 Days | Enables useage of penta masks. |

### 11.4 Sockets & Titan Attributes

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| Single Armor Sockets | 5 Days | Allows use of Amulets, Backpacks and Belts. |
| Double Armor Sockets | 10 Days | Allows use of double Amulets, Backpacks and Belts. |
| Titan Attributes | 7 Days | Enables Titan Attributes. |

### 11.5 Kits

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| /gkits | 0 Days | /gkits are accessible from SOTW. |
| /vkits | 3 Days | /vkit becomes available. |
| /mkits | 7 Days | /mkit becomes available. |
| /ckits | 10 Days | /ckit becomes available. |

### 11.6 Other Unlocks

| Milestone | Unlock Time | Description |
| --- | --- | --- |
| /coinflip | 5 Days | Enables `/cf`. |
| /disguises | 1 Day | Unlocks `/disguise`. |
| /warp End | 3 Days | Access to the End dimension. |
| Heroic Armor | 5 Days | Heroic Armor is enabled. |
| Heroic Envoy Boss | 12 Days | Heroic Envoy Boss will spawn at LMS every $x$ hours. [$x$ is literally on the wiki — the hour value is a placeholder, not given.] |
| Heroic Envoys | 21 Days | Enables heroic envoys. |
| Heroic Pets | 7 Days | Heroic pets become usable. |
| Holy Water | 7 Days | Holy Water becomes available. |
| Holy White Scroll | 7 Days | Holy White Scrolls enabled. |
| Stellar /well | 7 Days | Access to the Stellar `/well`. |

Contradiction: the changelog file's 2024-11-07 entry says "Milestone: Brought
stellar-well requirement down to 8 days", but this page says 7 days — see §15 C1.
Gap: the changelog also says "ruins unlocked on day 14" — no ruins row exists on
the Milestones page; see §15 C5.

---

## 12. Getting Started / Getting started — full guide

Sources: https://wiki.cosmicpe.me/wiki/Getting_Started (redirects here) and
https://wiki.cosmicpe.me/wiki/Getting_started — Published: 2026-12-11T11:46:53Z.
Both capitalisations are the SAME page (identical text; the capital-S title shows
"(Redirected from Getting Started)"). Also transcribed in `05-PROGRESSION-NPCS.md`
§1.

- "Factions gameplay centers around four main elements: base building, grinding,
  raiding, and combat."
- Base building "starts with claiming the first piece of land (the *core claim*)
  and constructing defenses around it."
- "Grinding means farming resources (in-game money and XP) using automated monster
  farms."
- "Raiding involves attacking rival enemy factions with TNT cannons to break into
  their core claim."
- "Combat includes both PvP and PvE,, and it ties directly into the other three
  aspects." [sic — double comma on the wiki]
- "A typical faction begins by building a base, then moves into grinding. Raiding
  is more advanced and combat naturally happens along the way."
- "When you first join, you'll spawn inside a spaceship. Here you will find the
  Tinkerer, the Enchanter, and other NPCs. Jump down to enter the warzone and use
  `/spawn` to return to the spaceship at any time."

### 12.1 Server customization (Cosmic Settings + scoreboard)

"Server customization lets you see live coordinates, dropped item names, your live
balance, and faction land claim borders."

**How to enable coordinates** (learning objective: "Enable coordinates and show
your live balance on screen"):

1. Go to *Pause Menu* → *Settings* → *Cosmic Settings* or run `/settings`.
2. Set **Display Coordinates** to *Always*.
3. To see claim borders, enable **Highlight Sub-Chunks**.
4. To display dropped item names, enable **Display dropped item name**.

**How to show balance on a scoreboard:**

1. Run `/scoreboard` command, then click **NEW**.
2. Name your scoreboard (e.g., *my scoreboard*).
3. For the template, pick *Default*, then submit.
4. Click **Back**, select your new scoreboard, and close.

"Your scoreboard can also be customized to track XP, armor durability, server TPS,
ping, and more."

### 12.2 Redeeming the starter kit

"**Learning objective:** Get free items and money right away."

- "Every player starts with **$1,000** and the default Trainee rank. As a trainee,
  you can claim the daily `/kit starter` which includes food, building blocks, and
  a special chest. Right-click (or long-hold on mobile) to open the special chest.
  If you are lucky, you might even get a spawner."
- "**Vote daily** for the server. Enter your gamertag when voting on our vote page
  (vote.cosmicpe.me), then run `/vote claim` in-game to receive rewards."
- "**Claim $100,000 Startup Fund** from the vote store (vs.cosmicpe.me) — no voting
  required." (Consistent with the changelog file's Vote Store entry, which lists
  "Startup Fund ($100,000)".)

### 12.3 Acquire a rank

"**Learning objective:** Upgrading from a Trainee to a Tier #1 ranked player."

"Player ranks are easy to come by — you need not purchase one from the store.
Hunting envoys and capturing the LMS is the quickest way to get hold of a rank
quest. A rank quest rewards you with a permanent rank upgrade (which means a new
daily /kit and more perks). Look out for an envoy broadcast in chat." (Full rank
perks: §13 below.)

### 12.4 Build a faction

"**What you will learn?** To create a faction and setup a communal base."

- "A faction is a team of players. Start by making your own faction by running
  `/f create <name>`. Invite players using `/f invite <player>` and they can join
  with `/f join <name>`."
- "Next, run `/wild` to teleport to a random place in the wilderness. Claim your
  first chunk of land with `/f claim`. This becomes your core claim — protect it at
  all cost. Surround your core with more claims and then build an obsidian encasing
  around it. Take advantage of bedrock (which cannot explode) and Y255 (world
  height limit above which TNTs do not explode). Take advantage of world border at
  X/Z=-15008 or X/Z=15007 (the border acts like a free indestructible wall)."

### 12.5 Talk to us

The "Talk to us" section contains an image only ([Image 6] in the page text) and
no text content in the fetch — no Discord link, username, or contact text was
returned. Recorded as-is; the link/text may exist on the live page but was not
exposed by the crawl. See §16.

### 12.6 Images — Getting Started

Image 0 (warzone with central spaceship spawn), Image 1 (settings screen),
Image 2 (an error SVG — a broken/missing image), Images 3–6 (starter kit, rank,
faction, talk-to-us) with NO URLs returned, plus the starter-kit MP4 video.
Full list in §16.

---

## 13. Player Ranks — full hierarchy (8 ranks)

Sources: https://wiki.cosmicpe.me/wiki/Player_Ranks (redirects here) and
https://wiki.cosmicpe.me/wiki/Player_ranks — Published: 2026-12-11T11:08:17Z.
Both capitalisations are the SAME page. No images. Also transcribed in
`05-PROGRESSION-NPCS.md` §4.

- "CosmicPE has a hierarchical **ranks** system of **8 ranks** obtainable in-game.
  Ranks are tiered 1–5, or 0–7 if counting Trainee, Heroic, and Interstellar
  ranks."
- "Once unlocked, a rank is permanently associated with a player account. Ranks
  cannot be transferred from one account to another."
- "Ranks 1–5 come with a set of items obtainable by executing `/reclaim` once every
  season or after unlocking the rank."
- "Only Tier 2, Tier 4, and Tier 5 are obtainable from webstore (but can still be
  obtained in-game). This has been the case since the beginning of CosmicPE. Prior
  to the 2020 rewrite, only these 3 ranks were obtainable on the server. Remaining
  ranks were introduced along with rank quests after the rewrite."
- Every tier's perks include "and perks from the previous tiers" (cumulative).

### 13.1 Trainee (Default) Rank Perks

- Ability to configure 1 /filter
- Ability to use starter /kit
- Access to /pv 1
- 1.5% tax rate on listing an item in /ah
- Ability to list 1 item in /ah at a time
- Ability to configure up to 5 /emotes
- Ability to configure up to 3 /homes
- Outpost Deathban duration of 8m

### 13.2 Tier 1 Rank Perks

`/reclaim` rewards: 50 mcMMO Credit Note; $11,250 Cash Note; 5,000XP Bottle.

- Ability to configure 2 /filter
- Access to Tier #1 /kit
- Access to /pv 1–3
- Ability to list 2 items in /ah at a time
- Ability to configure up to 10 /emotes
- Ability to configure up to 4 /homes
- Access to Cow /disguise
- Access to /deathpoint, /fix, /genbucket, /near, /ptime, /pweather, /top, /sell
- Ability to use [brag] in chat
- Ability to use [item] in chat

### 13.3 Tier 2 Rank Perks

`/reclaim` rewards: 150 mcMMO Credit Note; $30,000 Space Cash Note; 10,000XP Bottle.

- Ability to configure 3 /filters
- Access to Tier #2 /kit
- Access to /pv 1–6
- 1.25% tax rate on listing an item in /ah
- Ability to list 3 item in /ah at a time [sic]
- Ability to configure up to 15 /emotes
- Ability to configure up to 6 /homes
- Access to Horse /disguise
- Access to /feed command (10m cooldown)
- 2.0x mcMMO skill multiplier

### 13.4 Tier 3 Rank Perks

`/reclaim` rewards: 300 mcMMO Credit Note; $67,500 Space Cash Note; 25,000XP Bottle.

- Ability to configure 5 /filters
- Access to Tier #3 /kit
- Access to /pv 1–9
- 1% tax rate on listing an item in /ah
- Ability to list 4 item in /ah at a time [sic]
- Ability to configure up to 20 /emotes
- Ability to configure up to 8 /homes
- Access to Sheep /disguise
- Access to /feed command (5m cooldown)
- Access to /nick command
- Access to /workbench command

### 13.5 Tier 4 Rank Perks

`/reclaim` rewards: 500 mcMMO Credit Note; $202,500 Space Cash Note; 75,000XP
Bottle; Transmog Scroll; 2x Faction Crystal.

- Ability to configure 8 /filters
- Access to /pv 1–12
- 0.75% tax rate on listing an item in /ah
- Ability to list 5 item in /ah at a time [sic]
- Ability to configure up to 25 /emotes
- Ability to configure up to 10 /homes
- Access to Pig /disguise
- Access to /feed command (2m cooldown)
- Access to Tier #4 /kit
- Access to /heal command (4m cooldown)
- Access to /smite command (/lightning) (2m cooldown)
- Access to /nv command (or the 'Night Vision' Cosmic Settings toggle)
- Ability to FLY nearly everywhere

### 13.6 Tier 5 Rank Perks

`/reclaim` rewards: 800 mcMMO Credit Note; $500,000 Space Cash Note; 150,000XP
Bottle; 2x Transmog Scroll; 1x Item Nametag; 5x Faction Crystals.

- Access to Tier #5 /kit
- Ability to configure 12 /filters
- Access to /pv 1–15
- Ability to list 6 item in /ah at a time
- Ability to configure up to 35 /emotes
- Ability to configure up to 15 /homes
- Access to Creeper /disguise
- Access to /feed command (1m cooldown)
- 3.0x mcMMO skill multiplier
- Access to /heal command (2m cooldown)
- Access to /smite command (/lightning) (1m cooldown)
- Access to /bless command
- Access to /fill command
- Access to /f chunk command
- Ability to configure sneak emote
- Ability to set a profile background on https://cosmicpe.me/

Note: Tier 5 lists NO /ah tax rate on the page (Trainee 1.5%, Tier 2 1.25%, Tier 3
1%, Tier 4 0.75% — Tier 5's rate is simply not stated; not inferred).

### 13.7 Heroic Tier (Tier 5+) Rank Perks

`/reclaim` rewards: same as Tier 5 rank ("This rank features `/reclaim` rewards
from Tier 5 rank").

- Access to /echest command
- Access to /pv 1–18
- Ability to list 8 item in /ah at a time [sic]
- Ability to configure up to 50 /emotes
- Access to Skeleton Horse /disguise
- Access to Tier #5+ (Heroic) /kit
- 4.0x mcMMO skill multiplier
- A much larger /f map and Faction Map scoreboard
- Ability to /feed other players
- Outpost Deathban duration of 5m
- +5% /sell multiplier
- 10% chance to not consume book when applying an enchanted book
- 10% chance to not destroy item in the event an enchanted book attempts to destroy an item
- +25% XP from spawner mobs
- Access to 'Automatic Lighting' Cosmic Settings feature

### 13.8 Interstellar Rank Perks

`/reclaim` rewards: same as Tier 5 rank.

- Access to Interstellar /kit
- Ability to list 12 item in /ah at a time [sic]
- Access to Rainbow Sheep /disguise
- Access to /fix all command
- Access to Interstellar Lounge /warp, featuring the Interstellar Blackmarket NPC
- +10% success rate when applying enchanted books

Note: the 2020-07-31 changelog (see `../ALL-CHANGELOGS-2026-12-11.md`) says
Interstellar `/fix all` has a 5-minute cooldown; the Player Ranks page states no
cooldown. Recorded as an unresolved difference — see §15 C7.

---

## 14. Guide (category page), Sweeper Bot, and topics with no wiki page

### 14.1 Guide — a category page, not a guide article

Source: https://wiki.cosmicpe.me/wiki/Guide — Published: 2026-12-11T12:23:52Z.
Also covered in `05-PROGRESSION-NPCS.md` §2.

"Guide" is `Category:Guide`, not an article. Its text: "An admin holding the
*Trident of the Deep*." (caption of its thumbnail image — see §16.) "Whether you
are just getting started, or are even someone experienced with combat mechanics
but seek to explore raiding strategies or specialize in other areas of competition,
this place is for you. Guides intend to cover all domains and provide outcome-based
tips, tricks, tutorials, and strategies to give you a head-start." Followed by the
quote: "When you were partying, I studied Cannoning tactics. When you were
crafting fancy leather, I mastered Custom Enchantments. While you wasted your days
grinding cobblestone for vanity, I cultivated Titan Attributes. And now that your
base is under siege and the world burns, you have the audacity to come to me for
help?"

"## Pages in category 'Guide': The following 3 pages are in this category, out of
3 total." — the three member-page names were NOT rendered in the text fetch, so
they are recorded here as unknown from this read. (Candidates from AllPages would
be Base Building Guide, Raiding Guide, and Getting Started, but that is a guess
and is NOT asserted — the fetch simply did not expose the names.)

### 14.2 Sweeper Bot — could not open; redirect reported by the factions reader

Source attempted: https://wiki.cosmicpe.me/wiki/Sweeper_Bot

- My fetch failed on 2026-12-11 12:25 GMT with an upstream receive timeout
  (`RECV_TIMEOUT`, no HTTP status) and was not retried. I did NOT read this page
  myself.
- `02-FACTIONS-RAIDING.md` §0 (that reader opened it successfully) records:
  "Redirect to an unrelated NPC page, NOT a faction mechanic. '(Redirected from
  Sweeper Bot)' to Ragkii. … 5 images." Ragkii itself is covered in
  `05-PROGRESSION-NPCS.md` §9.1. Treat the redirect as second-hand within this
  wiki set until re-verified.
- Changelog cross-reference (from `../ALL-CHANGELOGS-2026-12-11.md`, 2024-11-07):
  "Bug fix: Sweeper would sometimes fall from the spaceship into the warzone."
  So the Sweeper is an entity associated with the spawn spaceship. Nothing further
  about the Sweeper Bot was verified by this read.

### 14.3 Topics with NO wiki page (verified via Special:AllPages + site search)

Checked against the full AllPages list (69 entries, 2026-12-11) and
`site:wiki.cosmicpe.me` searches on 2026-12-11. None of the following has a
standalone wiki page. Facts below come only from sections of the pages read above
and from the changelog file (cited where used). Do not invent a page for any of
them.

- **Commands list / Commands** — NO page. Commands appear only scattered across
  other pages (e.g. the disabled-commands list on The End, §0 #21 — belongs to
  `04-EVENTS-BOSSES.md`) and in changelog entries (e.g. Changelog:2020-07-31
  lists /apply, /back, /ces, /changelog, /fix, /item, /near, /notification,
  /enchants, /suicide). There is no wiki page listing all commands.
- **Settings / Cosmic Settings** — NO dedicated page. Covered only in Getting
  Started §12.1: Pause Menu → Settings → Cosmic Settings, or `/settings`; toggles
  named on the wiki: Display Coordinates (Always), Highlight Sub-Chunks, Display
  dropped item name, Night Vision (Tier 4, §13.5), Automatic Lighting (Heroic,
  §13.7). The changelog file adds: compass bar "can be toggled through Cosmic
  /settings" (2024-02-01) and `/currency` — "all your currencies in one place"
  (2024-02-01).
- **Scoreboard** — NO dedicated page. Covered only in Getting Started §12.1:
  `/scoreboard` → NEW → name it → template Default → Back → select it. "Can also
  be customized to track XP, armor durability, server TPS, ping, and more."
- **Practice / Duels** — NO page. `site:wiki.cosmicpe.me Practice Duels duel maps`
  returned zero results. Practice existed on the separate SylphHCF server (Main
  Page §1.1: "HCF and Practice gamemodes", 2017). Duels exist in-game per the
  changelog file: "Duels: Cosmic Dueling is the test of skill against players in
  the PvP aspect of factions"; "/duel spectate" (2025-01-30); "Added 3 new /duel
  maps: Sanctum of Dawnfire, Sanctum of Frozen Spires, Sanctum of Highland Peaks";
  "Bug fix: Ability to throw pearls during duel countdown"; "Bug fix: Dueling with
  a spawn-confined player resulted in loss of items."
- **Disguises** — NO dedicated page. What the wiki does say: `/disguise` unlocks
  at Milestones day 1 (§11.6); per-tier disguises on Player Ranks (§13): Cow (T1),
  Horse (T2), Sheep (T3), Pig (T4), Creeper (T5), Skeleton Horse (Heroic), Rainbow
  Sheep (Interstellar); "Disguises are disabled in the End" (The End page);
  "/f focus arrow no longer appears over disguised players" (changelog 2025-01-23);
  changelog: "Disguises: Holographic Camo Technology has been discovered in the
  Cosmoverse! This will allow you to disguise as different mobs. And there are baby
  versions of each mob!"
- **Emotes** — NO dedicated page. What the wiki does say: /emotes counts per rank
  (§13): Trainee 5, T1 10, T2 15, T3 20, T4 25, T5 35, Heroic 50; Tier 5 can
  "configure sneak emote". Changelog 2020-07-31: "Emotes (/emotes): All players
  will have access to list of default emotes (cool, cry, diamondhoe, facepalm,
  fire, fu*ku, gapple, heart, moneybag, thanosthonk, heisen). You can can upload
  your own emotes via /emoteupload." [sic] Changelog file also records: "Emojis:
  fresh set of emojis introduced for in-game chat; can decorate scoreboards and
  signposts; obtainable 'Emoji Packs' to be introduced; view via /emojis."
- **Showcases** — NO dedicated page. `/showcase` is named only as a command
  disabled while in the End (The End page, §0 #21). No description anywhere on the
  wiki pages read.
- **mcMMO** — NO dedicated page. What the wiki does say: mcMMO Credit Notes in
  `/reclaim` (§13): 50 (T1), 150 (T2), 300 (T3), 500 (T4), 800 (T5); mcMMO skill
  multipliers: 2.0x (T2), 3.0x (T5), 4.0x (Heroic). No skill list, no levelling
  explanation on any page read.
- **Soul Gems** — NO dedicated page. Covered only as the Soul Gem utility item
  (§10.1: `/splitsouls <amount>`, stack to combine) and the Soul Gem Generator
  custom block (§9: dispenses soul gems in exchange for experience bottles).
- **Space Chests** — NO dedicated page. Mentioned only in changelog entries:
  "Space Chest: Reworked animation to complete faster" (2025-01-30); "Loot Tables:
  Increased chance of getting higher tiered items in Envoys & Space Chests";
  "Added randomization scrolls to envoys and space chests"; "Slightly buffed
  legendary/godly space chests & envoys"; "Increased drop rate of various valuable
  items in higher tiered Space Chests and Envoys"; "You can get these Custom Blocks
  from Godly Space Chests, and they are guaranteed in this week's Lootbox!"
- **Fallen Heroes** — NO dedicated page. Changelog file only: "Fallen Heroes now
  de-spawn after 1m 30s of inactivity and are available in player's /collect"
  (2024-02-01). (`05-PROGRESSION-NPCS.md` §7.2 records a "Fallen Heros" section
  on the Kits page — that is the kits reader's topic, not a standalone page.)
- **Faction Points** — NO dedicated page (linked from the Custom Blocks intro, §9,
  but absent from AllPages). Points mechanics live on Factions Overview / Faction
  Top — see `02-FACTIONS-RAIDING.md` §1.
- **Ruins** — NO page and NO section. Changelog file only: "Milestone: ruins
  unlocked on day 14." The Milestones page (§11) has no ruins row — see §15 C5.

---

## 15. Contradictions, wiki-internal inconsistencies & gaps

Recorded as found — both sides kept, nothing resolved silently.

- **C1 — Stellar Well milestone: 7 days (Milestones page) vs 8 days (changelog).**
  Milestones page (§11.6): "Stellar /well — 7 Days". Changelog file, 2024-11-07
  (https://wiki.cosmicpe.me/wiki/Changelog:2024-11-07): "Milestone: Brought
  stellar-well requirement down to 8 days." Either the requirement was later
  lowered again to 7 days without a changelog entry in the file, or one of the two
  is stale. (Also noted independently in `05-PROGRESSION-NPCS.md` §11.1.)
- **C2 — Server version: v26.50 (wiki Main Page) vs protocol 26.60 (this project).**
  Main Page infobox (§1) says Server Version v26.50 (crawled 2026-12-11). This
  repository targets Bedrock protocol 26.60 (see `../AGENTS.md`: "Bedrock protocol
  26.60"; Axolotl-PM 5.51.3, PHP 8.4.28). Flagged, not resolved — the wiki may lag
  the live server, or the version fields may mean different things (server version
  vs protocol version).
- **C3 — Banned Skins row duplicated on Chat & Player Conduct; wrong warning line.**
  The Banned Skins entry appears twice verbatim on
  https://wiki.cosmicpe.me/wiki/Chat_%26_Player_Conduct (§3.5), and its expiry
  line reads "Warnings issued for advertising will expire after 72 hours" — the
  word "advertising" inside a Banned Skins row is an apparent copy-paste error on
  the wiki. Recorded verbatim.
- **C4 — Faction Rules box size: "2x2x3 (32x32x32 blocks) chunks" is self-inconsistent.**
  Faction Rules (§6): "each needs to be a minimum of 2x2x3 (32x32x32 blocks)
  chunks". 2 chunks = 32 blocks, so 2×2×3 chunks = 32×32×48 blocks, not
  32×32×32. The wiki's own parenthetical contradicts its own dimensions. (Full
  text in `02-FACTIONS-RAIDING.md` §3.3.)
- **C5 — Ruins milestone missing from the Milestones page.**
  Changelog file: "Milestone: ruins unlocked on day 14." The Milestones page
  (§11) lists no ruins row at any day. Gap, not a direct contradiction — the wiki
  page may be incomplete.
- **C6 — "General Rules" vs "General rules" are different pages.**
  Capital-R General Rules redirects to Chat & Player Conduct (§5.1); lowercase-r
  General rules is an empty stub (§5.2). Same for Getting Started / Getting
  started and Player Ranks / Player ranks — each pair is one page, but the
  General Rules pair is NOT. Do not assume capitalisation variants are the same
  page.
- **C7 — Interstellar /fix all cooldown: stated in changelog, absent on ranks page.**
  Changelog 2020-07-31: "/fix: Interstellar-ranked players get access to /fix all
  (cooldown: 5 minutes)." Player Ranks (§13.8) lists "/fix all" with no cooldown.
  Unresolved difference — the page may simply omit the cooldown.
- **C8 — Utility Items: Explosive Snowball entry appears to merge two items.**
  The rift/"/f assist" text under Explosive Snowball (§10.1) does not describe a
  snowball; a heading (likely a "Faction Banner"-type teleport item) appears to be
  missing or merged in the wiki markup. Recorded as printed.
- **C9 — Getting Started image slots 3–6 have no URLs; slot 2 is an error icon.**
  See §16 — the text references [Image 3] (starter kit), [Image 4] (rank),
  [Image 5] (faction), [Image 6] (talk to us), but the fetch footnote resolves
  none of them, and [Image 2] resolves to a WikimediaUI error SVG. Either the
  images are missing on the wiki or the crawl did not expose them.
- **C10 — Sandbox duplicates the canonical pages.**
  The Sandbox Custom Blocks table is word-identical to the canonical Custom Blocks
  page (§9), and its Inventory Pets table matches the canonical Inventory Pets page
  (38 pets, `05-PROGRESSION-NPCS.md` §8.2). Sandbox is a draft copy, not an
  independent source — do not treat Sandbox values as second confirmation.
- **C11 — Further contradictions found by sibling readers (not re-verified here).**
  `05-PROGRESSION-NPCS.md` §11 records: Interstellar daily quests 8 (Quests /
  Player Ranks pages) vs 7 (changelog 2020-07-31); Crystal Golem pet 0.5%
  (Inventory Pets) vs "up to 5%" (changelog); Evolution Pet double-level chance
  1% (Inventory Pets) vs 10% (Kits); soul enchantments "cost souls for
  applicability" vs "applicable right away, cost souls for activation". Cited
  here so they are not lost; verification is that file's.

---

## 16. Images appendix — every image on every page read

Reference only. Do NOT hotlink or embed these into code. No images were downloaded
into the repo. URLs are verbatim from the wiki text fetches (cdn.wiki.cosmicpe.me
and skins.cosmicpe.me). Where the fetch returned NO url for an image slot, that is
recorded explicitly as "no URL returned" rather than inventing one.

### 16.1 Main Page — https://wiki.cosmicpe.me/wiki/Main_Page

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/b/b1/Banner.svg | Site banner (SVG), top of the Main Page. |
| 1 | https://cdn.wiki.cosmicpe.me/9/95/Banner_wide.webp | Wide banner image. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/0/07/Lobby.webp/400px-Lobby.webp | 400px thumbnail of the lobby (in-game screenshot). |
| 3 | https://skins.cosmicpe.me/ming/NeedleGalaxy.webp | Owner NeedleGalaxy's (Muqsit) Minecraft skin/head. |
| 4 | https://skins.cosmicpe.me/ming/GxldenSteel.webp | Owner GxldenSteel's skin/head. |
| 5 | https://skins.cosmicpe.me/ming/Speedwxgon.webp | Owner Speedwxgon's (Art) skin/head. |
| 6 | https://cdn.wiki.cosmicpe.me/3/33/Flag_us.png | US flag icon next to "Server Region: US (Virginia)". |
| 7 | https://cdn.wiki.cosmicpe.me/1/12/WikimediaUI-Globe.svg | Globe icon next to the "Play now" link. |
| 8–10 | (same skin URLs as 3–5, reused in the intro paragraph) | Owner skins repeated in the intro text. |
| 11 | https://skins.cosmicpe.me/ming/MonkeyDLuffy368.webp | Co-founder MonkeyDLuffy368's skin (History section). |

### 16.2 Chat & Player Conduct — no images

https://wiki.cosmicpe.me/wiki/Chat_%26_Player_Conduct — the fetch returned no
Images footnote. No images recorded for this page.

### 16.3 Gameplay Rules — owner skins (report-exploits row)

https://wiki.cosmicpe.me/wiki/Gameplay_Rules — 3 images, the same skin URLs as
Main Page §16.1 #3–5 (NeedleGalaxy, GxldenSteel, Speedwxgon), shown inline in the
Exploits row ("report to [skins] NeedleGalaxy, GxldenSteel, or Speedwxgon"). No
other images.

### 16.4 Faction Rules / Base Rules / General rules — no images

https://wiki.cosmicpe.me/wiki/Faction_Rules,
https://wiki.cosmicpe.me/wiki/Base_Rules,
https://wiki.cosmicpe.me/wiki/General_rules — no Images footnotes in any fetch.
No images recorded.

### 16.5 Sandbox — no image URLs returned

https://wiki.cosmicpe.me/wiki/Sandbox — both tables (Inventory Pets, Custom
Blocks) have an icon column that rendered EMPTY in the text fetch; no image URLs
were returned. The icons presumably exist on the live page but were not exposed
by the crawl. Recorded as "no URLs returned", not as "no images".

### 16.6 Sandbox2 — no images

https://wiki.cosmicpe.me/wiki/Sandbox2 — no images.

### 16.7 Sandbox3 — 1 image

https://wiki.cosmicpe.me/wiki/Sandbox3

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/thumb/0/0c/LMS.webp/300px-LMS.webp | 300px thumbnail of an LMS image, used in the "This is a 400px thumbnail sized image" / thumbnail-size test. |

### 16.8 Glossary — no images

https://wiki.cosmicpe.me/wiki/Glossary — no images.

### 16.9 Guide (category page) — 1 image

https://wiki.cosmicpe.me/wiki/Guide

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/thumb/0/02/Guide_thumb.webp/300px-Guide_thumb.webp | 300px thumbnail captioned "An admin holding the *Trident of the Deep*." Shows an admin player holding the Trident of the Deep item. |

Note: the fetch says "The following 3 pages are in this category, out of 3 total"
but the member-page names were not rendered — see §14.1.

### 16.10 Getting Started — 3 URLs + 4 unresolved slots + 1 video

https://wiki.cosmicpe.me/wiki/Getting_started (and redirect
https://wiki.cosmicpe.me/wiki/Getting_Started)

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/thumb/3/3c/Getting_started_warzone.png/300px-Getting_started_warzone.png.webp | 300px thumbnail captioned "A warzone from Demon planet with spaceship (safezone) spawnpoint at the center." Shows the warzone terrain with the central spaceship spawn — the safezone players spawn into. |
| 1 | https://cdn.wiki.cosmicpe.me/thumb/4/42/Getting_started_configure_your_settings.webp/300px-Getting_started_configure_your_settings.webp | 300px thumbnail in the "Server customization" section — a settings screen (Cosmic Settings / HUD options). Exact buttons not legible from the URL alone; the section text (§12.1) is the source for the steps. |
| 2 | https://cdn.wiki.cosmicpe.me/f/f3/WikimediaUI-Error.svg | A WikimediaUI ERROR icon — this renders where an image failed to load. Almost certainly a broken/missing image in the "Server customization" section (it appears immediately after Image 1 in the text). Recorded as a broken image, not as content. |
| 3 | NO URL RETURNED | [Image 3] in the "Redeeming the starter kit" section. Slot exists in the text; the fetch footnote resolves no URL. Unresolved/missing. |
| 4 | NO URL RETURNED | [Image 4] in the "Acquire a rank" section. Unresolved/missing. |
| 5 | NO URL RETURNED | [Image 5] in the "Build a faction" section. Unresolved/missing. |
| 6 | NO URL RETURNED | [Image 6] in the "Talk to us" section — the section's ONLY content is this image. Unresolved/missing. |
| — (video) | https://cdn.wiki.cosmicpe.me/1/1b/Getting_started_starter_kit.mp4 | Video, not an image: "Redeeming the starter kit." Linked in the starter-kit section. |

### 16.11 Player Ranks — no images

https://wiki.cosmicpe.me/wiki/Player_ranks — no Images footnote. No images.

### 16.12 Custom Blocks — no image URLs returned

https://wiki.cosmicpe.me/wiki/Custom_Blocks — the icon column rendered EMPTY in
the text fetch; no image URLs returned. Same note as Sandbox (§16.5): icons
presumably exist on the live page but were not exposed by the crawl.

### 16.13 Utility Items — 1 image

https://wiki.cosmicpe.me/wiki/Utility_Items

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png | Glowstone Dust item sprite, shown inline in the Magic Dust entry (§10.2): Magic Dust is "also known as Primal Dust (Glowstone Dust image) if rate is ≥10%". The sprite is the vanilla Glowstone Dust icon — it tells us Primal Dust uses the Glowstone Dust item form. |

### 16.14 Milestones — no images

https://wiki.cosmicpe.me/wiki/Milestones — no images.

### 16.15 The End — read by index mistake (belongs to 04-EVENTS-BOSSES.md)

https://wiki.cosmicpe.me/wiki/The_End — content NOT transcribed here, but the
images seen in that fetch are recorded so the image inventory is complete:

| # | URL | What it is / depicts |
| --- | --- | --- |
| 0 | https://cdn.wiki.cosmicpe.me/thumb/3/33/End.png/400px-End.png.webp | 400px infobox image of The End. |
| 1 | https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp | Heart icon (used for HP figures, e.g. End Monster 200HP). |
| 2 | https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp | Armor icon (used for armor-point figures). |
| 3 | https://cdn.wiki.cosmicpe.me/a/a6/WikimediaUI-Article-ltr.svg | Article/section icon (End Envoy section marker). |
| 4–9 | NO URLS RETURNED | [Image 4] (Timeless Dragon section image) and [Images 5–9] (heart/armor icons in the dragon stat line) — referenced in the text but absent from the fetch footnote. Unresolved. |
| 10 | https://cdn.wiki.cosmicpe.me/thumb/8/81/Faction_banner.png/16px-Faction_banner.png.webp | 16px Faction Banner icon (Limitations section: "Faction Banners do not function in the End"). |
