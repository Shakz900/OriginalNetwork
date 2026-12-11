# 02 — Factions & Raiding — CosmicPE Wiki Research

> READ-ONLY wiki research for the OriginalNetwork Minecraft plugin (CosmicPE rebuild).
> Source: public CosmicPE Wiki only (`https://wiki.cosmicpe.me/wiki/`). No leaked files.
> Researched: 2026-12-11. Pages were read in full via the wiki text fetcher on that date
> (crawl timestamps on the pages themselves: mostly 2026-12-11 12:25–12:26 UTC).
> This file captures numbers, commands, rules and images exactly as the wiki states them.
> Where pages contradict each other, BOTH versions are recorded — nothing was resolved silently.
> Where a page is a stub / empty / a redirect, that is recorded explicitly.
> Do NOT hotlink or embed these images into code — the image list is reference only.
> Do NOT download images into the repo unless the source URL is recorded alongside.

## 0. Pages read — status table

| # | Page (as assigned) | URL | Status on 2026-12-11 |
|---|---|---|---|
| 1 | Factions Overview | https://wiki.cosmicpe.me/wiki/Factions_Overview | Read in full. Published 2025-08-16T09:26:44Z (latest revision shown). 1 image. |
| 1b | Factions overview (duplicate, lowercase "o") | https://wiki.cosmicpe.me/wiki/Factions_overview | **Redirect, NOT a duplicate page.** "(Redirected from Factions overview)" to Factions Overview. Same content, same 1 image. |
| 2 | Faction Upgrades | https://wiki.cosmicpe.me/wiki/Faction_Upgrades | **STUB / EMPTY.** Page exists, published 2025-08-06T00:55:56Z, but contains NO content at all — only the line "Your IP address will be publicly visible if you make any edits." No images, no upgrade list, no costs. See §2. |
| 3 | Faction Rules | https://wiki.cosmicpe.me/wiki/Faction_Rules | Read in full. Published 2025-08-16T09:24:29Z. No images. |
| 4 | Base Building | https://wiki.cosmicpe.me/wiki/Base_Building | Read in full. Published 2025-07-17T08:42:34Z. 5 images listed (a 6th image marker, [Image 2], is referenced in the text but has NO URL in the page's image list — see §4 / §12). |
| 5 | Base Building Guide | https://wiki.cosmicpe.me/wiki/Base_Building_Guide | Read in full. Published 2025-08-12T00:22:06Z. 3 images. |
| 6 | Base Rules | https://wiki.cosmicpe.me/wiki/Base_Rules | **Redirect, NOT a separate page.** "(Redirected from Base Rules)" to Faction Rules. Identical content to §3, no images. |
| 7 | Cannoning | https://wiki.cosmicpe.me/wiki/Cannoning | Read in full. Published 2026-12-11T11:03:14Z. 3 images (2 of them are generic Wikimedia UI icons, not content — see §7 / §12). |
| 8 | Raiding | https://wiki.cosmicpe.me/wiki/Raiding | Read in full. Published 2025-08-06T02:58:38Z. 3 images. |
| 9 | Raiding Guide | https://wiki.cosmicpe.me/wiki/Raiding_Guide | Read in full. Published 2025-08-06T00:39:45Z. 10 images — all cannon-build diagrams. |
| 10 | Raiding Rules | https://wiki.cosmicpe.me/wiki/Raiding_Rules | Read in full. Published 2025-08-16T09:23:54Z. No images. |
| 11 | Monster Spawner | https://wiki.cosmicpe.me/wiki/Monster_Spawner | Read in full. Published 2025-08-07T02:43:14Z. 23 image URLs listed (1 spawner block, 1 mob-stack photo, 20 mob-spawner icons, 1 heart icon — repeated heart icons in the table share one URL and are not re-listed by the wiki). |
| 12 | Spawner | https://wiki.cosmicpe.me/wiki/Spawner | **Redirect, NOT a separate page.** "(Redirected from Spawner)" to Monster Spawner. Identical content and images to §11. |
| 13 | Sweeper Bot | https://wiki.cosmicpe.me/wiki/Sweeper_Bot | **Redirect to an unrelated NPC page, NOT a faction mechanic.** "(Redirected from Sweeper Bot)" to Ragkii. See §13. 5 images. |

### Pages searched for but NOT found as standalone wiki pages

Searched with `site:wiki.cosmicpe.me` (2026-12-11) and by direct URL. These have NO
standalone wiki page; the facts below come only from sections of the pages above and
from the wiki Changelog (cited where used):

- **Gen Bucket** — direct URL https://wiki.cosmicpe.me/wiki/Gen_Bucket → **HTTP 404, page does not exist.**
- **Chunk Buster** — direct URL https://wiki.cosmicpe.me/wiki/Chunk_Buster → **HTTP 404, page does not exist.**
- **Creeper Egg** — no standalone page found; covered only as a section of Cannoning (§7).
- **Raid Status** — no standalone page found; covered only in the wiki Changelog
  (2024-10-24 entry, https://wiki.cosmicpe.me/wiki/Changelog:2024-10-24) and in
  Raiding §8 / Base Building §4 (as "Raid Session" — see contradiction C5 in §14).
- **Faction Power / /f commands list** — no standalone page found; power is a section
  of Factions Overview (§1) and Raiding (§8). No wiki page listing all `/f` commands
  was found. Commands below are only those named on the pages read.
- **Faction Upgrades** — page exists but is empty (see §2 above); upgrade names below
  come only from mentions on other pages / in the changelog file.

---

## 1. Factions Overview

- Source: https://wiki.cosmicpe.me/wiki/Factions_Overview
- Duplicate check: https://wiki.cosmicpe.me/wiki/Factions_overview redirects here (see §0, #1b).

> "CosmicPE Factions is a multiplayer game mode which revolves around creating and managing
> groups called factions, which are player-run organizations that claim land, form alliances,
> wage wars, and strive for dominance on the server."
> "Factions introduces a strategic element to Minecraft by encouraging teamwork,
> base-building, and raiding. The core goal is to grow your faction, amass resources,
> and either cooperate with or conquer other factions."
> "In order to play on CosmicPE, users must first join the **CosmicPE Discord** and follow
> the steps in the **#verification** channel."

### 1.1 Faction Top (`/f top`)

- "`/f top` is operates using a points-based system." [sic — wiki's wording]
- Positions **#1, #2, and #3** are eligible for **weekly rewards**, as well as a **larger
  reward at the end of the map**. Rewards can be seen in the **CosmicPE Discord**.
- **Point Based** — "Spirit Planet #2 Points Based /f top."
  - Points-based `/f top` measures the amount of faction points (`/f points`) that factions
    have accumulated through various activities, spawners, and custom blocks.
  - "All faction points are either earned or purchased. Faction points are protected by a
    core chunk, and cannot be obtained without one."
  - NOTE — older revisions of this same page (found via search, e.g. revision 2025-08-05)
    described **two** `/f top` systems: spawner-value-based AND points-based, with the
    primary system per planet announced in Discord, and a "Value Based" section stating
    "Each spawner type has a different total value, which accrues over a period of 14 days.
    Spawners are obtained from various Events, Raiding and various lootboxes." The
    **current** page read on 2026-12-11 contains NO Value Based section — it is
    points-based only. Recorded as a revision change, not resolved. See contradiction C1 (§14).

#### Obtainability — `/f points`

- "There are multiple ways to obtain faction points. The easiest is by using
  `/factionpoints buy`, to purchase a set amount **every 24 hours**. The purchasable
  amount of scales with map age."
  - Older revision wording (2025-08-06): "The purchasable amount of scales by **110% each week**."
    The current page does NOT give the 110%/week figure — it says only "scales with map age".
- "Individual monster spawners and custom blocks generate faction points **every 24 hours**.
  The amount of faction points given scales with the age of the placed block, **maxing out
  at 14 days**."
- "Various miscellaneous activities also grant faction points. The amount of `/f points`
  obtained these activities scales with map age. Each activity source has a different
  scaling function (linear, logarithmic) and a different scaling algorithm. For instance,
  KOTH's scaling function is defined as $pts=2000⋅(1+0.7⋅week)$ while for strongholds,
  it is $pts=600+4800÷(1+e−12(ageRatio−0.5))$ where $ageRatio∈[0,1]$. To prevent
  unintended meta-grinding, the scaling formulas are otherwise kept proprietary and
  subjected to change."
  - CONTRADICTION ACROSS REVISIONS (not resolved): an older revision of the same page
    gave KOTH as $pts=400⋅(1+0.1⋅week)$ and strongholds as
    $pts=600+800÷(1+e−12(ageRatio−0.5))$. Current page (2026-12-11) gives the
    2000 / 4800 figures above. See C1 (§14).
- Faction Crystals (mentioned here, though the Faction Upgrades page itself is empty):
  "Faction Crystals will equate to **2 POINTS** each when used on an faction upgrade.
  Heroic Faction Crystals will equate to **10 POINTS** each when used on an `/f upgrade`."

#### Sources of `/f points` — full table as on the page

| Source | Base Points Given | Points Given at Week 6 |
|---|---|---|
| Boss — Brood Mother | 93 | 120 |
| Boss — Heroic Envoy Boss | 103 | 140 |
| Boss — King Slime | 100 | 125 |
| Boss — Plague Bloater | 102 | 140 |
| Boss — Undead Assassin | 121 | 155 |
| Boss — Yijki World Destroyer | 129 | 170 |
| Envoy / Space Chest — Simple | 2 | 41 |
| Envoy / Space Chest — Unique | 3 | 52 |
| Envoy / Space Chest — Elite | 4 | 61 |
| Envoy / Space Chest — Ultimate | 6 | 74 |
| Envoy / Space Chest — Legendary | 8 | 90 |
| Envoy / Space Chest — Godly | 11 | 108 |
| KOTH | 2000 | 10400 |
| Stronghold — Loot | 600 | 5400 |
| Vanilla Outpost | 5 per hour | 8 per hour |

#### Raiding (subsection of Faction Top)

- "Faction Points can be 'stolen' by enemy factions via Raiding. 'Breaching' another
  faction's core chunk refers to firing TNT from a raid claim into another faction's
  core chunk. The amount of points acquired from breaching another faction's core chunk
  increases the higher the Y level of the breach to a maximum of **25%**. TNT must be
  lobbed at a **minimum Y > 20** to breach a faction's core."
- Breach percentages (by Y level of the breach):
  - Y <= 100: **10%** points
  - Y <= 150: **15%** points
  - Y <= 250: **20%** points
  - Y <= 255: **25%** points
- "The breached faction will be placed on a **8 HOUR 'Raid Cooldown'**, where any
  attempts to core chunk breach again will be nullified."
- "It is encouraged to attempt to steal spawners and custom blocks when raiding in order
  to hinder the defending faction's `/f point` progression."

### 1.2 Faction Power

- "Power is inherently a member attribute, meaning every player has their own separate
  power (run `/f power` to check your current power). Power of a faction is the cumulative
  sum of powers of all members. Conversely, a faction can increase their power capacity
  by having more members. The only other way to increase power capacity is the
  'Faction Power Boost' `/f upgrade`, which gives a base power value of **up to +100**
  to a faction."
- "**The maximum power a player can have is 150.** Power replenishes by **+1 every minute**,
  and happens even when offline. A player will lose **10 power upon death in any
  wilderness territories**. Power will **never drop below -20**, meaning a player with
  -20 power will not lose any power upon death."
- "Power determines the amount of chunks a faction can claim (run `/f info` to view power
  of your faction). It is however possible for a faction to be in a state where they have
  more land than power. This is because power can be lost by dying in the wilderness or
  from a member leaving the faction. In this state, the faction remains vulnerable to
  overclaiming — a scenario where any outsider can seize land from the faction."

### 1.3 Images — Factions Overview

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/5/55/Spirit_Points_Based.png/400px-Spirit_Points_Based.png.webp`
  — in "Point Based" section, captioned in text "Spirit Planet #2 Points Based /f top."
  What it shows (from context): a screenshot/graphic of the points-based `/f top`
  leaderboard for Spirit Planet #2. No other images on this page.

---

## 2. Faction Upgrades

- Source: https://wiki.cosmicpe.me/wiki/Faction_Upgrades
- **STUB / EMPTY — recorded explicitly. The page contains no upgrade list, no costs,
  no tiers, no commands beyond what is quoted below. Do not invent contents.**
- Full page text as read on 2026-12-11: title "Faction Upgrades - CosmicPE Wiki",
  then "Your IP address will be publicly visible if you make any edits.", then
  "Additional Details — Published: 2025-08-06T00:55:56Z". Nothing else. No images.

### 2.1 Upgrade names known ONLY from mentions on other pages / the changelog file

These are NOT on the Faction Upgrades page. They are collected here so the gap is visible:

- "Faction Power Boost" `/f upgrade` — "gives a base power value of up to **+100** to a
  faction" (Factions Overview §1.2).
- "Explosive Expert" `/f upgrade` — source of Anti-Gravity TNT, with End Creepers
  (Cannoning §7, Timeline 2020-07-31; also changelog file).
- "Max Friendly Relations" `/f upgrade` — increases the faction relations limit to **2**
  (changelog file; the wiki pages read give the base limit only via the changelog, not
  in the Factions Overview text — see §11, C6).
- Faction Crystals = **2 POINTS** each, Heroic Faction Crystals = **10 POINTS** each,
  "when used on an `/f upgrade`" (Factions Overview §1.1).
- Changelog file (`docs/ALL-CHANGELOGS-2026-12-11.md`): "Faction upgrades no longer
  yield faction points as a reward." (2024-03-14 entry) and "All faction members are
  now able to view faction upgrades, irrespective of the 'Faction Upgrades' `/f action`
  permission."
- No costs in $/souls, no tier counts, no other upgrade names were found on any wiki
  page read. That information is **missing from the public wiki as read**.

---

## 3. Faction Rules

- Source: https://wiki.cosmicpe.me/wiki/Faction_Rules
- Also reached via redirect from https://wiki.cosmicpe.me/wiki/Base_Rules (see §0, #6).
- No images on this page.

### 3.1 Strike system (preamble — applies to all faction rules)

- "CosmicPE has a striking systems for factions who carry out illegal activities."
- "Each time a faction is strike'd, they are ineligible for **that week's `/f top`
  rewards**, and will be placed on a **points lock for the remainder of the week**."
- 1st Strike = **Warning Strike**
- 2nd = **30% Reduction of Value/Points**
- 3rd Strike = **40% Reduction of Value/Points**
- 4th Strike = **50% Reduction of Value/Points**
- 5th Strike = **Full DQ**
- "All reductions are calculated at the **end of the season**."
- "**Excessive offences will be at the discretion of the upper staff and punishment
  will be at the discretion of the Admins.**"

### 3.2 Base & Buffer

- "The main shell of a base can not exceed **15 x 15 chunks** in size. The 'buffer' can
  extend up to **20 chunks** from the base."
- "In total, the maximum size a base + buffer can be is **35x35 chunks**."
- "Players are permitted to create grinder boxes and water protect the exterior of
  their grinder boxes."
- "Players are permitted to implement reverse layers between base floors (**10 layers
  maximum, 1 block thick**)."
- "**1x sand wall per chunk, a maximum of 20 in a maxed buffer.**"
- Failure to comply — punishments:
  - 1st Offence: Warning, **24 Hours** to resolve non-compliant structures/claims.
    "If not resolved in 24 hours, it will be treated as a 2nd offence. If you are
    intentionally using this 24 hour period to circumvent this rule, staff reserve
    the right to escalate the punishment."
  - 2nd+ Offence: Faction Strikes.

### 3.3 Illegal Value Protection

- "Spawners and Custom Blocks must be exposed at all times within your base."
- "This means you are not permitted to encase them with any blocks that would render
  them unraidable. This can include but is not limited to:
  - Encasing in water/water protected blocks
  - Encasing in Obsidian or any other unceggable blocks
  - Protecting with TNT
  - Flooding inside grinder boxes"
- "You are not permitted to make multiple small boxes for your spawners to stop
  factions from raiding them. This includes, but is not limited to:
  - Boxes that have no obvious intention of using the spawners for grinding/money-making
    methods, but yet are for the intention of storing spawners and the avoidance of
    other factions raiding that box or acquiring value"
- "Large member boxes are permitted to be split into different boxes, but each needs
  to be a minimum of **2x2x3 (32x32x32 blocks)** chunks in order to address the above
  guideline." [sic — wiki gives both "2x2x3" and "(32x32x32 blocks)"; recorded verbatim,
  not reconciled.]
- Punishments: **1st+ Offence: Faction Strike.**

### 3.4 Illegal Buffer Repairs

- "Base/Buffer repairs can not be conducted with GEN BUCKETS for the repair of base
  and/or buffer walls during an ON-GOING raid. While Gen Buckets are disabled during
  a Raid Session, any attempts to circumvent this restriction will result in a punishment."
- "You must place blocks **BY HAND** to repair any damage."
- "Intentionally using blocks that cause FPS lag for attackers is strictly forbidden.
  This can include but is not limited to: Enchantment Tables, Carpets, Chests."
- Punishments: 1st Offence: **7d Ban**; 2nd+ Offence: **7d ban to perpetrator and
  Faction Strike.**

### 3.5 Core Chunks & Faction Point System

- "Players are not permitted to undermine the faction point system or core chunks.
  They must be used as intended and nothing more. This can include but is not limited to:
  - Lining up alt faction core chunks in a straight line
  - Using your core chunk on enemy claims so that your raid claims will not expire
  - Unclaiming your base/claims to prevent raiding
  - Using alternate factions / accounts to 'hold' or 'farm' points is not permitted
  - Farming points at all is not permitted (including making agreements to raid)"
- Punishments: **1st+ Offence: Faction Strike.**

---

## 4. Base Building

- Source: https://wiki.cosmicpe.me/wiki/Base_Building
- "This article is about setting up a faction territory. For basebuilding rules, see Category:Rules."
- "A **base** is the main territory of a faction and constitutes all of their tangible
  assets (i.e., spawners, custom blocks, and loot). Bases are often protected by multiple
  layers of watered walls to lengthen or even prevent certain forms of raiding."

### 4.1 Claiming land

- "A claim is a **16×256×16** piece of land aligned to chunk coordinates. The terms
  *chunk*, *claim*, and *land* are often used interchangeably."
- "A faction member can claim land for their faction by running **`/f claim`**, and
  using **`/f map`** to analyze nearby claims."
- "Power determines the amount of chunks a faction can claim (run **`/f info`** to view
  power of your faction). It is possible for a faction to be in a state where they have
  more land than power. In this state, the faction remains vulnerable to overclaiming —
  a scenario where any outsider can seize land from the faction."

### 4.2 Claim types — four types: core, base, raid, premium

- "Land claims are of four types — *core*, *base*, *raid*, and *premium*."
- **Core claim:** "the first piece of land claimed by the faction, and determines
  location of the base. A core claim cannot be unclaimed without unclaiming all claims
  (i.e., by running **`/f unclaimall`**)."
- **Base claims:** "land that is connected to the core claim or other base claims."
- **Raid claims:** "land disconnected from the base claim, and appear **dark-green**
  in `/f map` to distinguish them from base claims (which appear **light-green**).
  A raid claim is **automatically unclaimed after 8 hours**. This is unlike core and
  base claims which are persistent."
  - CONTRADICTION: Raiding Rules (§10) says raid claims "automatically unclaim/expire
    after **24 HOURS**". See C2 (§14).
- **Premium claims:** "land claimed within a distance of **≤ 3 chunks** from the
  warzones in overworld or the nether. Unlike other kinds of claims, premium claims
  are a **weekly rental** and are priced relative to their distance from the warzone.
  Failure to pay timely rent will automatically unclaim the land, immediately leaving
  the claim unprotected and up for grab by any outside faction. Run
  **`/f showpremiumclaims`** to view due rent."
  - CONTRADICTION with changelog file: an older changelog entry describes premium
    claims as a "one-time premium fee", not a weekly rental. See C4 (§14).

#### Rental prices of premium claims (as on the page)

| Distance | Price |
|---|---|
| 1 chunk (i.e., connected to warzone) | **$1,500,000 + ($500,000 weekly increment)** |
| 2 chunks | **$1,125,000 + ($375,000 weekly increment)** |
| 3 chunks | **$750,000 + ($250,000 weekly increment)** |

### 4.3 Claim transformation

- "The type of a claim is largely determined by its connectivity (except for a core claim).
  When a base claim disconnects from its core claim, it is **immediately transformed
  into a raid claim**. This can happen from unclaiming land (i.e., by running **`/f unclaim`**).
  Likewise, a raid claim turns into a base claim upon being connected to another base claim.
  This makes raid and base claims volatile. On the contrary, core and premium claims
  remain non-transformable."

### 4.4 Permission labels (`/f label`)

- "Hierarchical evaluation of faction label permissions, starting with the label with
  the highest priority, and falling back to default (pre-configured) permissions."
- "A label is a collection of terrain permissions for players, member roles, and other
  friendly factions. Labels can be assigned to specific claims. Labels can be configured
  using the **`/f label`** command."
- "Labels consist of **6 properties** — a name (unique), a priority value (**default: 0**),
  an *auto-set* toggle (**default: false**), a collection of player permissions, a
  collection of role permissions, and a collection of faction permissions. Multiple
  labels can be assigned to one claim, in which case the label with the highest priority
  is evaluated first. Labels with auto-set toggle enabled are automatically applied to
  any new claims."
- "Permission collections are also known as *permission groups*. The 3 permission groups
  are: player · role · faction. When a player is applicable to multiple permission groups
  within a label, the *player* permission group takes priority, followed by *role*
  permissions, and lastly *faction* permissions."
- "For every label, player permission is evaluated first, followed by role permissions,
  and finally faction permissions."
- "Running **`/f label create mylabel`** creates a label named *mylabel*. This label is
  ineffective by default. The label can be assigned to a specific chunk, to all chunks
  touching a chunk, or to all claimed chunks through **`/f label edit mylabel`** and
  heading to the `Manage Claims` section. The same panel also offers ways to rename,
  change priority, and set permissions for different players, roles, and factions.
  Permissions in a given chunk for a given player (whether online or offline) can be
  tested by standing in the chunk and running **`/f label test <player>`**."
  - Example output: "`/f label test` to evaluate permissions of a player for a given chunk"
    (see image [Image 5] in §12).
- "A permission can be given one of **3 values** — *allow*, *deny*, and *default*.
  If a permission is set to *default*, the label is effectively ignored and the next
  label is evaluated. If a label with a non-default value (i.e., *allow* or *deny*) is
  not found, then default (i.e., hardcoded) role permission are used as fallback, and
  apply only to members of the faction."

#### Label permissions table (verbatim; "Default Roles" column as printed — roles are run together with no separator on the wiki)

| Permission | Description | Default Roles |
|---|---|---|
| Break and Place Dispensers | Ability to break and place dispensers | Leader, Co-Leader, Moderator |
| Break Blocks | Ability to break blocks | Leader, Co-Leader, Moderator, Member |
| Break Spawners | Ability to break Spawners | Leader, Co-Leader |
| Break String | Ability to break String | Leader, Co-Leader |
| Place Blocks | Ability to place blocks | Leader, Co-Leader, Moderator, Member |
| Place Spawners | Ability to place Spawners | Leader, Co-Leader |
| Place String | Ability to place String | Leader, Co-Leader |
| Set Home | Ability to /sethome | Leader, Co-Leader, Moderator, Member, Recruit |
| Use Buttons | Ability to use buttons | Leader, Co-Leader, Moderator |
| Use Containers | Ability to open containers | Leader, Co-Leader, Moderator, Member |
| Use Creeper Eggs | Ability to use Creeper Eggs | Leader |
| Use Doors | Ability to use Doors | Leader, Co-Leader, Moderator |
| Use Levers | Ability to use levers | Leader, Co-Leader, Moderator |
| Use Obsidian | Ability to use Obsidian | Leader, Co-Leader, Moderator, Member |
| Use Sponges & Chunk Busters | Ability to break/place Chunk Busters | Leader, Co-Leader, Moderator, Member |
| Use TNT | Ability to use TNT | Leader, Co-Leader |

(The wiki repeats the table header "Permission | Description | Default Roles" a second time
after the last row, with no further rows — recorded as printed.)

### 4.5 Defence — Faction Shield (`/f shield`)

- "Status of the faction's shield is visible to all members by running **`/f shield`**."
- "Every faction is entitled to a **daily 8-hour shield window**. During this period,
  base claims (including the core claim) are protected from explosive damage. Base
  claims created during an active shield are not protected."
- "Shield is intended as a basic protection to cover hours of low member availability
  when live counter defense is not feasible. It does not protected against insiders.
  Raid cl…" [text as fetched; the sentence is cut off at this point on the Base
  Building page — the full shield wording is on the Base Building Guide, §5.5, below.]
- Full shield rules (Base Building Guide §5.5, which the Base Building page points to):
  see §5.5.

### 4.6 Base Building — Timeline entries (as printed on the page)

| Date | Entry |
|---|---|
| 2025-01-23 | Faction: Upon death, players cannot teleport back to raid claims for 15 seconds. Pressure Plate: Mechanism is now disabled in raid claims. |
| 2025-01-19 | Gen Bucket: Increased speed of sand gen buckets when used in raid claims. |
| 2024-12-12 | Faction: base claims will combat-tag players for **30s instead of 15s**. Faction: claims **>35 chunks away from core** will automatically be considered a raid claim (previously all claims connected to core were considered base claim). Faction: raid claims appear dark-green in /f map (previously green colored). Faction: raid claims expire after **8 hours** (previously 24 hours). |
| 2024-10-24 | Reverse Layers are limited to **10 per base**. Sand walls need to be limited to one per chunk. A total of **20 in max buffer**! |
| 2021-10-04 | `/f claim` can be used to establish raid claims regardless of distance from other factions' core chunks. The **20-chunk limitation** will still exist but will only apply to core-core claims. |
| 2021-07-24 | Excluding premium claims, land can no longer be `/f claim`-ed **17 chunks within any other faction's core claim**. Factions will still be able to over-claim other faction claims within 17 chunk radius from other faction's core claim. Over-claimed land in the 17 chunk radius cannot be re-claimed by any faction other than the faction owning the core claim. |
| 2020-07-31 | Base Size Limit: A maximum base size limitation has been implemented in to the rules. The max base size for all factions will be limited to **15×15 chunks** from this point onwards. With that said, typical buffer defenses will not be permitted within the faction base. Buffer Size Limit: A maximum buffer size limitation has been implemented in to the rules. The max buffer size for all faction bases is **20 chunks**. This is **320 blocks** in each direction and is measured from the exterior wall of the base and does not include the base itself. |

Note: the **>35 chunks from core = raid claim** rule and the **17-chunk / 20-chunk
core-claim distance** rules appear ONLY in this Timeline on the Base Building page;
the page's main body text does not state them. Recorded as an omission/gap, not a
contradiction.

### 4.7 Images — Base Building

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/7/79/FactionBase_Killerz_Void2.png/400px-FactionBase_Killerz_Void2.png.webp`
  — lead image. Caption: "Top-down view of *Killerz* faction base from Void Map #2.
  Black box is the base while the surrounding gridlines are watered walls for defense
  (i.e., buffers). Image is checkerboarded to distinguish chunks." What it tells us
  beyond text: a real base layout — central black square (the base shell) surrounded by
  a grid of watered buffer walls, chunk-checkerboarded.
- [Image 1] `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg`
  — generic Wikimedia disambiguation UI icon, not content.
- [Image 2] — **referenced in the "Claiming land" section as `[Image 2]` but NO URL
  is given for it in the page's Images footnote.** Recorded as missing/unlisted; its
  content cannot be described from the fetch.
- [Image 3] `https://cdn.wiki.cosmicpe.me/thumb/c/c0/FactionMap.webp/300px-FactionMap.webp`
  — in "Claim types". Caption: "A top-down view of faction claims rendered by `/f map`,
  showing the core claim (yellow), base claims (light green), and raid claims
  (dark green) of a faction." What it tells us beyond text: the exact `/f map` colour
  coding — yellow core, light-green base, dark-green raid.
- [Image 4] `https://cdn.wiki.cosmicpe.me/7/7b/FactionLabelEvaluation.svg`
  — in "Permission labels". Caption: "Hierarchical evaluation of faction label
  permissions, starting with the label with the highest priority, and falling back
  to default (pre-configured) permissions." A flowchart/diagram of label evaluation order.
- [Image 5] `https://cdn.wiki.cosmicpe.me/thumb/7/76/FactionLabelTest.png/300px-FactionLabelTest.png.webp`
  — in "Permission labels". Caption: "Output from running `/f label test` to evaluate
  permissions of a player for a given chunk." A screenshot of the `/f label test` output UI.

---

## 5. Base Building Guide

- Source: https://wiki.cosmicpe.me/wiki/Base_Building_Guide
- "Making a base can be a long and exhaustive task. This guide was made to give a few
  tips and tricks on how to build the best base while being time efficient."

### 5.1 Basics

- "The main objective behind a base is to protect both spawner and custom block value
  for as long as possible in order to place high on `/f top`."
- "Faction bases often include 'boxes', usually a **1x1, 2x2 or larger, chunk sections**
  of the base that is given to members of the faction. This is usually at the discretion
  of the faction leader. It is in these boxes where grinders and custom blocks are
  typically stored."
- "It is important to have a competent base to make Raiding as hard as possible for
  enemies. The outer shell (blocks that the base is made of) of your base should be made
  out of Obsidian, as Obsidian has a durability value of **4**, meaning it takes **4
  instances of explosions** to break an obsidian blocks."

### 5.2 Defence — wraps and reverse layers

- "A defense is a countermeasure a faction puts in place to deter or delay raiders
  with the goal to buy themselves some time."
- "Vanilla cobblestone generation is disabled on CosmicPE to preserve server
  performance, therefore defences on CosmicPE are much simpler than on Java faction
  servers. 'Regen' defences are completely disabled meaning the most effective base
  defence on CosmicPE is wraps."
- "'Wraps' simply refer to a layer/wall of blocks that wrap around the entirety of the
  base with a **watered 1 block gap** between wraps. At **Y:0** slabs are placed in
  between these gaps to prevent sand stacking."
- "Reverse layers (revs) is a layer inside a base that is located at the bottom of the
  base intended to prevent attackers from breaching from the bottom up. A faction can
  have a maximum of **10 reverse layers** inside their base. Rev layers can be watered."
- "Base interiors are NOT permitted to have any typical base defences aside from reverse
  layers (revs)."

### 5.3 Faction Shield (`/f shield`) — full wording (this page, not Base Building)

- "Status of the faction's shield is visible to all members by running **`/f shield`**."
- "Every faction is entitled to a **daily 8-hour shield window**. During this period,
  base claims (including the core claim) are protected from explosive damage."
- "**Custom blocks and spawners cannot be mined or exploded in protected claims 1 hour
  before until 1 hour after the window.**"
- "**Base claims can neither be unclaimed nor overclaimed during the shield window.**"
- "A shield can be configured to begin at **any minute of the day**. Once configured,
  the shield automatically commences daily. Timings and status are visible to all
  members by running `/f shield`. Timings cannot be reconfigured from **1 hour before
  until 1 hour after** the shield window."
- "Shield is intended as a basic protection to cover hours of low member availability
  when live counter defense is not feasible. It does not protected against insiders.
  **Raid claims and premium claims are not protected by shield. Base claims created
  during an active shield are not protected.**"

### 5.4 Base Defences & Guidelines

- "In accordance with Faction Rules, bases can be a maximum of **15x15 chunks** in
  size. This refers to the main shell of the base (typically made with obsidian), it
  does not include the defences."
- "The 'buffer' can extend up to **20 chunks** from the base. A buffer refers to the
  area outside of the main shell, where defences are normally placed."
- "In total, the maximum size a base + buffer can be is **35x35 chunks**."
- "Factions are permitted **ONE sand wall per chunk** in their buffer. Sand walls can
  be placed next to each other so long as they are both in different chunks."
- "Base interiors are NOT permitted to have any typical base defences aside from reverse
  layers (revs). Factions are permitted a maximum of **10 watered reverse layers**."

### 5.5 Building Process

- "The most ideal place to make a base is in one of the **four corners of the
  overworld**. This cuts down the amount of basework in half, as two whole sides of
  the defences do not need to be made."
- "Once a suitable place has been found to create a base, the first objective is to
  'trench'. Trenching simply refers to clearing out a large area, usually **35x35
  chunks, from Y:0 to Y:256** in order to build a base. Previously, trenching had to
  be done by hand, however in **October 2024 Chunk Busters were added**, speeding up
  the trenching process. Chunk Busters clear the chunk of any existing land, and can
  be found on **`/shop` -> 'Base Grind'**."
- "Once the area has been cleared, it is important to make an outline of the base and
  it's defences at **Y:0**. This way, base sizing and compliance with the rules can be
  ensured, as well as maximum protection. **`/f map`** can be used to calculate base
  sizing, or the 'Highlight Sub Chunks' option can be enabled in **`/settings`** to
  count manually."
- "Once the outline has been made, the base can be created. 'Gen Buckets' can be used
  to alleviate the amount of manual block placement. Gen Buckets generate a specific
  block in a specific direction at a rate of **8 blocks/second**. Block type and
  direction can be specified when being bought in the 'Gen Buckets' section in `/shop`."

### 5.6 Images — Base Building Guide

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/b/bd/Wraps.png/300px-Wraps.png.webp`
  — in "Defence". Caption: "A base with wraps." Shows wrap walls around a base.
- [Image 1] `https://cdn.wiki.cosmicpe.me/thumb/d/d5/Faction_shield.png/300px-Faction_shield.png.webp`
  — in "Faction Shield". Screenshot/graphic of the faction shield status UI (the
  `/f shield` display). No button/layout detail is given in text; the image is the
  only record of what the shield UI looks like.
- [Image 2] `https://cdn.wiki.cosmicpe.me/thumb/0/0c/Faction_base.png/250px-Faction_base.png.webp`
  — in "Base Defences & Guidelines". Caption: "A compliant faction base." Shows a
  compliant base layout (shell + buffer) as a visual reference for the 15×15 / 20-chunk
  limits.

---

## 6. Base Rules

- Source: https://wiki.cosmicpe.me/wiki/Base_Rules
- **Redirect to Faction Rules.** "(Redirected from Base Rules)" — the page title shown
  is "Faction Rules - CosmicPE Wiki" and the content is identical to §3 above, including
  the strike system, Base & Buffer, Illegal Value Protection, Illegal Buffer Repairs,
  and Core Chunks & Faction Point System sections. No separate "Base Rules" content
  exists. No images.

---

## 7. Cannoning

- Source: https://wiki.cosmicpe.me/wiki/Cannoning
- "This article is about explosion mechanics. For other forms of raiding, see Raiding."
- "**Cannoning** is a method of raiding a faction whereby an initiator (i.e., the
  attacker) breaches a defending faction's base by launching TNTs at their walls.
  Cannoning exploits a property that water-protected walls can be breached by causing
  a TNT to explode inside a block (particularly, sand) than inside water (which would
  cancel the explosion)."
- "Cannoning mechanics differ across minecraft faction servers — what works on other
  faction servers may not necessarily function 1:1 on CosmicPE. CosmicPE hosts a free
  **Cannon Planet** creative-mode server with TNT and redstone enabled, whereby players
  can collaborate and build full-fledged cannons on their **40×40 chunk plots** before
  rebuilding the same on the main factions planet."
- "Redstone mechanics on CosmicPE are coded from scratch, meaning they are neither at
  par with Minecraft: Bedrock Edition nor Minecraft: Java Edition. However, **Java
  1.8.8 is used as a reference** to test logic of the mechanics."

### 7.1 Block Behaviour

- "In cannoning mechanics, obsidian and enchantment tables are considered specialty
  blocks because they have a different durability mechanism. Blast resistance of both
  blocks is lowered, meaning obsidian is not immune to explosions. **Obsidian has 4
  durability points (DP), while enchantment tables have 6 DP. Explosions reduce DP by
  1 and a block breaks when it loses all DP.** These specialty blocks can be queried
  for their DP by **right-clicking them using a potato**. There is a **5-minute
  accruement period** from the time a durable block is placed, prior to which the block
  has effectively **0 DP**."
- "Fence gates, brewing stands, carpets, daylight sensors, spawners, and player heads
  blow up **even when water protected**."
- "Water will not flow into lava (hence not form stone or obsidian as a result).
  Water and lava can both be sponged. Water flows instantaneously along Y axis."

### 7.2 TNT

- "TNTs can be lobbed over Y255, however they will **not explode nor deal durability
  damage if the explosion occurs at any point above Y255**."
- "There is a **TNT limit of 500** on the server, including any custom TNT spawned by
  custom enchantments and world events (e.g., bosses)."
- "TNT is not affected by water currents. An explosion that occurs underwater will not
  damage blocks, but will supply knockback to surrounding entities."
- "Besides normal (vanilla) TNT, there are **8 other types of custom TNTs** on the
  server relevant to cannoning."
  - **Gigantic TNT**: "Explodes in a much larger radius. Spawns 2 extra explosions at
    $y+3$ and $y−3$ of TNT, and another 3 explosions at either $x+3$, $z+3$ or $x−3$ and $z−3$."
  - **Lethal TNT**: "A more dense explosion. Creates **4x extra TNT explosions** at the
    same location of the original. This effectively destroys **4/4 obsidian in one explosion**."
  - **Lucky TNT**: "Increases chances of a spawner dropping from the explosion by **2x**."
  - **Tactical TNT**: "Explosion only affects spawners. No other blocks are affected."
  - **Mimic TNT**: "Repeats an explosion many times. Spawns a TNT explosion at the same
    location **every 5 seconds for the total of 15 seconds (i.e., 3 explosions)**."
  - **Hex TNT**: "Weakens block durability of any durability blocks it damages.
    Durability blocks take **2x damage for 30 seconds** since this explosion."
  - **Silent TNT**: "Quiet, makes much less noise. Explosion can only be heard by players
    with **16x16 blocks (horizontally)**." [sic — wiki's unit; recorded verbatim.]
  - **Anti-Gravity TNT**: "Explosion only affects blocks with gravity (e.g., sand), and
    do not cause any physical events."

### 7.3 Creeper Egg

- "A creeper egg is a portable source of explosion. Unlike TNT, a creeper egg can be
  placed **even in enemy territory**. This makes it possible to collect spawners and
  other blocks in enemy land, which otherwise cannot be mined using tools. Like custom
  TNTs, custom creepers exist. **A lucky creeper is the most effective method to collect
  spawners from enemy land. Creeper eggs cannot break obsidian blocks.**"
- "Creepers are neutral, meaning they will not explode soon as they are spawned or are
  in the vicinity of a player. Instead, they explode upon being attacked. A creeper has
  an **explosion radius of 4**, however this can be increased to **6** by using the
  **`/smite`** command to charge the creeper. Creepers have a lower mass than vanilla,
  meaning they are less influenced by gravity and will appear to float (to some extent)
  when in air. A creeper may be killed before it explodes, causing it to drop as a
  creeper egg."

### 7.4 Limitations (redstone / physics)

- "When a piston pulses (i.e., turning on and off) near pulsing redstone repeaters,
  the repeater closest to the piston will experience a slight increase in their game
  tick speed. This causes the pulse of the repeater to accelerate slightly. In such
  cases, repositioning the repeater away from the piston will be necessary to avoid
  an inconsistent pulse across the circuit."
- "Slime blocks do not properly function (against *Minecraft* vanilla mechanics)."
- "Only basic redstone comparator functionality exists. Comparators can be used only
  to compare signal strength or measure states of a container block. A comparator
  connected to a container (as input) works as follows: **0 items — 1 power, 42 items —
  2 power, 41 items — 3 power, and so on. A full dispenser emits maximum power (i.e., 15).**"
  [sic — the 42-items/2-power vs 41-items/3-power ordering is as printed on the wiki;
  recorded verbatim, not corrected.]
- "Sand falls naturally from **y=1–16. Above y=16, sand instantly teleports to ground**
  (without converting to falling blocks) as a server optimization strategy. This can
  impact sand compartments." [marked "[clarification needed]" on the wiki.]

### 7.5 Tips & Tricks

- "Refilling dispensers with TNTs while cannoning is often tedious. Players can use
  the **`/fill`** command to auto-fill dispensers in their vicinity. Sand gen buckets
  can be purchased from **`/shop`** to help with sand-stacking. If you built a cannon
  on cannon planet, there is a way to **export it as a schematic** (YouTube link on the
  wiki) and then use it for reference on the main faction server, though this is not
  managed by CosmicPE."

### 7.6 Cannoning — Timeline entries (as printed)

| Date | Entry |
|---|---|
| 2025-01-30 | Faction: All successful custom item interactions against blocks are now logged (incl. creeper egg and chunk busters). |
| 2024-12-12 | Bug fix: cannoning inconsistencies occurred based on location of cannon and redstone wiring. Obsidian: Hand-placed obsidian requires a **5m period** before becoming 4/4 durable (previously, obsidian instantly gained 4/4 durability on placement). |
| 2024-11-21 | /filldebug: /fill but outputs debug messages (to understand why /fill might have failed). Bug fix: /fill would sometimes not work. |
| 2024-11-14 | /fill: Removed **64 dispenser max limit**. |
| 2024-03-14 | Anti-TNT Forcefields are once again vulnerable to creeper explosions occurring outside water. |
| 2024-03-07 | Creeper explosions now break custom blocks and containers (chests, barrels, etc.) underwater (**1-block blast radius**). |
| 2021-10-04 | Fixed some inconsistency between Cannon Planet and Dungeon Planet cannoning mechanisms. |
| 2020-07-31 | Introducing Anti Gravity TNT: A new space-age anti-physics TNT technology has been developed. This TNT will only affect blocks with gravity, and does not cause any physics events. (Sand, gravel, anvils..etc). This can be obtained from End Creepers and the new Explosive Expert /f upgrade. |

### 7.7 Images — Cannoning

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/e/ee/RaidingUsingCannon.webp/400px-RaidingUsingCannon.webp`
  — lead image. Caption: "TNTs exploding within sand blocks to evade water-protected
  walls." Shows TNT exploding inside sand against a water-protected wall — the core
  cannoning trick, in a single screenshot.
- [Image 1] `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg`
  — generic Wikimedia disambiguation UI icon, not content.
- [Image 2] `https://cdn.wiki.cosmicpe.me/f/f3/WikimediaUI-Error.svg`
  — generic Wikimedia error UI icon, not content. (It appears where a redstone-mechanics
  note/image would be; no content image is supplied there.)

---

## 8. Raiding

- Source: https://wiki.cosmicpe.me/wiki/Raiding
- "Raiding is the act of attacking and infiltrating another faction's base to steal
  their valuables, destroy their defenses, or claim their territory."
- "There are two types of raiding: **Cannoning** [and] **Overclaiming**."

### 8.1 Overclaiming

- "Overclaiming refers to when a faction does not have enough power to maintain their claims."
- "Every faction has 'Power'. Power is the currency used to claim land from the
  wilderness or other factions. **Each faction member provides a faction with 150 power.**"
- "When a faction member dies in a non-warzone area, the faction loses **10 power**.
  Power is regenerated at a rate of **1 power/minute**."
- "In the event that a faction has more land than it does power, they can be overclaimed
  by another faction. This can happen if:
  - A faction member leaves a faction, resulting in **-150 power**, or,
  - Dying a number of times, resulting in a faction having more land than power."
- "The overclaiming process can only begin from an **outermost claim**, and when a
  target claim is **not surrounded by claims on all four sides**."
- "**Core Chunks cannot be overclaimed.**"

### 8.2 Defending — Raid Session

- "**Obsidian cannot be placed more than 15 chunks away from the main shell** of your
  faction's base."
- "While defending your faction's base, your faction will be entered into a **Raid Session**.
  During a raid session:
  - Obsidian has a warmup time.
  - Gen-buckets are disabled.
  - Cannot teleport to claims that are under raid.
  - Cannot unclaim chunks that are under raid."
- NOTE: the wiki does NOT give the obsidian warmup duration in seconds/minutes here,
  and does not give a Raid Session duration here. The related "Raid Status" rule from
  the Changelog (2024-10-24) is **15 minutes** — see §11, C5. The two terms ("Raid
  Session" here vs "Raid Status" in the changelog) are both recorded verbatim; the wiki
  does not state whether they are the same thing.
- Related changelog facts (from the wiki Changelog, via search — not from this page):
  "Monster Spawner: Ability to break spawners is disabled while under raid" and
  "Pressure Plate: Mechanism is now disabled in raid claims" and "Upon death, players
  cannot teleport back to raid claims for **15 seconds**" and "base claims will
  combat-tag players for **30s** instead of 15s".

### 8.3 Objective — core chunk breach (same numbers as Factions Overview §1.1)

- "Faction Points can be 'stolen' from enemy factions via Raiding. 'Breaching' another
  faction's core chunk refers to firing TNT from a raid claim into another faction's
  core chunk. The amount of points acquired from breaching another faction's core chunk
  increases the higher the Y level of the breach to a maximum of **25%**. TNT must be
  lobbed at a **minimum Y > 20** to breach a faction's core."
  - Y <= 100: **10%** points
  - Y <= 150: **15%** points
  - Y <= 250: **20%** points
  - Y <= 255: **25%** points
- "The breached faction will be placed on a **8 HOUR 'Raid Cooldown'**, where any
  attempts to core chunk breach again will be nullified."
- "It is encouraged to attempt to steal spawners and custom blocks when raiding in
  order to hinder the defending faction's `/f point` progression."

### 8.4 Images — Raiding

- [Image 0] `https://cdn.wiki.cosmicpe.me/c/c7/Overclaiming_connectivity_requirement.svg`
  — in "Overclaiming". Caption: "Connectivity requirement to overclaim a chunk."
  A diagram showing which claims are overclaimable based on connectivity/surrounding claims.
- [Image 1] `https://cdn.wiki.cosmicpe.me/thumb/f/f8/Fdesc.png/561px-Fdesc.png.webp`
  — in "Overclaiming". Alt text: "An overclaimable faction." A screenshot of a faction
  description/info display showing a faction in an overclaimable state.
- [Image 2] `https://cdn.wiki.cosmicpe.me/thumb/c/c8/Fmap.png/329px-Fmap.png.webp`
  — in "Overclaiming". Alt text: "Overclaiming can only begin from an outermost claim."
  A `/f map` screenshot showing an outermost claim as the only valid overclaim start point.

---

## 9. Raiding Guide

- Source: https://wiki.cosmicpe.me/wiki/Raiding_Guide
- NOTE: despite the title, this page is NOT a general raiding guide — it is a
  **build-it-yourself cannon construction guide**, in four modules plus wiring and
  watering. No overclaiming, no core-breach, no defence content. All 10 images are
  cannon-build diagrams (see §9.6 / §12).

### 9.1 Booster Module

- "The **Booster Module** is essential to compress a cannon's power, allowing for more
  efficient shooting and stronger explosions. It's crucial for the cannon's functionality
  and its distance coverage."
- Build-it-yourself: "Begin by aligning your dispensers to dispense on a centered block
  *(as shown in the image)*, there will be **3 pillars** of dispensers that are each
  **7 dispensers high** with **4 blocks below** to create the platform of the cannon.
  Place the remaining **16 blocks** as shown where there is a **2-block separation**
  above and below the platforms."
- Blocks required: **21 Dispensers, 20 Blocks.**

### 9.2 Power Module

- "The **Power Module** is responsible for the total distance a cannon can fire. The
  more power you dispense, the farther your cannon will reach."
- Build-it-yourself: "Follow the example given with blue terracotta to show block
  placement. Start by extending from the power module **7 blocks forward** with the
  first block being the wall to separate both modules and the next **6 blocks** to be
  a blueprint for the **6 pillars** of dispensers on both sides. Afterwards, build the
  **supporting platforms** for the dispenser to rest on, following the example provided."
- "Finally, complete this module by placing in the **84 dispensers** accordingly. It's
  important to consider at this point the cannon should be symmetrical on both sides
  if not, then something is missing."
- Blocks required: **96 Blocks, 84 Dispensers.**

### 9.3 Nuker Module

- "The **Nuker Module** is the heart of a cannon. Which is responsible for the explosions
  that go through the base itself."
- Build-it-yourself: "Start by placing a **6-block floor** as indicated by the red blocks.
  The first pillar should be **7-blocks high** on each side to separate the Nuker from
  the Power Module. Add **ladders** in the center of the pillars and place **cobwebs**
  in the next **5 blocks**, where the TNT will land."
- "On both sides of the cobwebs, place blocks going **2 blocks up** on each side to
  contain the TNT. This section is where the symmetry of the cannon ends, as the actual
  dispensing of the Nuker will differ. The pattern should be: **dispenser, sticky piston,
  1 block space**, repeat this pattern to make **3 rows** of dispensers and sticky pistons."
- "Next, rotate to the opposite side and place **sticky pistons** with **redstone blocks**
  facing downward. Ensure the **redstone blocks activate the sticky pistons** *(not the
  dispensers)*. Use the image provided as a model."
- "Nuker Module, completed with blocks to serve as redstone wiring platforms using
  **17 additional blocks**."
- Blocks required: **47 Blocks, 15 Dispensers, 15 Redstone Blocks, 15 Sticky Pistons,
  7 Ladders.**

### 9.4 Redstone Wiring

- "Wiring of a cannon brings the entire construction to life. Bringing the integration
  needed for the individual modules to work as one."
- Build-it-yourself: "Redstone is all about symmetry and repetition. Whatever you do on
  one side of the cannon, repeat it on the other. For the **Booster** and **Power Modules**,
  wire the redstone symmetrically, with **no changes to the repeater timings**. Make sure
  to include **2 blocks** that will serve as redstone connection between the lower and
  upper half with a **button** to activate the cannon."
- "For the **Nuker**, start by placing **1 piece of redstone** to connect the Power Module.
  Then, place **2 repeaters at max ticks**. Fill in the remaining spaces with **2 redstone
  torches**, followed by redstone and additional repeaters. Pay close attention to the
  timing, incorrect timing may cause the cannon to misfire and possibly blow up."
- Blocks required: **46 Redstone Dust, 46 Redstone Repeaters, 2 Redstone Torches,
  2 Blocks, 1 Button.**

### 9.5 Watering

- "Water provides protection against the explosions that'll occur from the booster &
  power as the cannon is firing."
- Build-it-yourself: "Place **1 water bucket** in the highlighted white box at the floor
  of the Booster Module. This will provide water protection for the Power Module up to
  the ladders separating the Nuker from the Power."
- Blocks required: **1 Water Bucket.**

### 9.6 Images — Raiding Guide (all 10, in page order)

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/7/76/BoosterModule.jpeg/400px-BoosterModule.jpeg.webp`
  — Booster Module. Caption: "Booster Module Preview with height marked via purple and
  white concrete." Shows the booster build with purple/white concrete height markers.
- [Image 1] `https://cdn.wiki.cosmicpe.me/thumb/5/5c/PowerModule.png/400px-PowerModule.png.webp`
  — Power Module. Caption: "Power module with blue terracotta placed and purple and white
  concrete to mark the length of the platform." Blue terracotta shows block placement.
- [Image 2] `https://cdn.wiki.cosmicpe.me/thumb/f/fb/PowerModuleFull.png/400px-PowerModuleFull.png.webp`
  — Power Module. Caption: "Completed Power Module with dispensers."
- [Image 3] `https://cdn.wiki.cosmicpe.me/thumb/6/6f/NukerModule.png/400px-NukerModule.png.webp`
  — Nuker Module. Caption: "Nuker Module first of 3 parts built with ladders and cobwebs."
- [Image 4] `https://cdn.wiki.cosmicpe.me/thumb/4/4c/NukerModulePart.png/400px-NukerModulePart.png.webp`
  — Nuker Module. Caption: "Nuker Module second of 3 parts built with sticky pistons
  and redstone blocks."
- [Image 5] `https://cdn.wiki.cosmicpe.me/thumb/b/b4/NukerModuleFull.png/400px-NukerModuleFull.png.webp`
  — Nuker Module. Caption: "Nuker Module, completed with blocks to serve as redstone
  wiring platforms using 17 additional blocks."
- [Image 6] `https://cdn.wiki.cosmicpe.me/thumb/8/85/WiringBackView.png/400px-WiringBackView.png.webp`
  — Redstone Wiring. Caption (as printed — repeats the Booster caption): "Booster Module
  Preview with height marked via purple and white concrete." Shows the rear view of the
  cannon wiring.
- [Image 7] `https://cdn.wiki.cosmicpe.me/thumb/8/89/WiringSideView.png/400px-WiringSideView.png.webp`
  — Redstone Wiring. Caption: "Right side view showcasing wiring to connect the Nuker
  module to the cannon."
- [Image 8] `https://cdn.wiki.cosmicpe.me/thumb/8/88/WiringBirdsEye.png/400px-WiringBirdsEye.png.webp`
  — Redstone Wiring. Caption: "Birds eye view of the Nuker showing wiring with redstone ticks."
- [Image 9] `https://cdn.wiki.cosmicpe.me/thumb/0/0a/WateredCannon.jpeg/400px-WateredCannon.jpeg.webp`
  — Watering. No caption text on the page beyond the section; the image shows the
  watered cannon with the highlighted white box where the 1 water bucket goes.

---

## 10. Raiding Rules

- Source: https://wiki.cosmicpe.me/wiki/Raiding_Rules
- NOTE: unlike Faction Rules (§3), this page does NOT repeat the 1st–5th strike list.
  It opens only with: "CosmicPE has a striking systems for factions who carry out
  illegal activities." and "**Excessive offences will be at the discretion of the upper
  staff and punishment will be at the discretion of the Admins.**" No images.

### 10.1 Raid Claims

- "Raid Claims are temporary claims that automatically unclaim/expire after **24 HOURS**
  and are intended to raid or apply pressure to an opposing faction ONLY."
  - CONTRADICTION: Base Building (§4.2) and the wiki Changelog (2024-12-12, "raid claims
    expire after 8 hours (previously 24 hours)") both say **8 hours**. See C2 (§14).
- "Factions can have up to **100 active raid claims** at a time, with the maximum size
  being **10x10**, intended for cannon boxes. It is recommended to not make a 10x10
  cannon box, in order to leave some raid claims available for barrel claims."
- "Factions are NOT allowed to use alt factions to increase this size restriction."
- "Factions ARE permitted to have multiple cannon boxes, granted they are within the
  100 claims available to them."
- "Factions ARE permitted to continuously reclaim and maintain their cannon box."
- "Factions ARE permitted to claim additional Cannon Boxes to counter cannon a defensive
  cannon, granted they are within the 100 claims available to them."
- "Any attempts to twist or circumvent these guidelines will result in a punishment."
- Punishments: "1st Offence: Faction Strike — Punishment is at the discretion of
  admins/owners but will often begin with a conversation with the faction violating
  this rule."

### 10.2 Auto Cannons

- "Construction and use of an auto-cannon is strictly forbidden. All cannons must be
  manually operated. Attempting to circumvent this rule will result in a punishment.
  This can include but is not limited to:
  - Shooting via repeating circuit
  - Shooting via pressure plate and AFK pool
  - Scripting alt accounts to shoot for automatically"
- Punishments: 1st Offence: **7d Ban**; 2nd Offence: **14d Ban**.

---

## 11. Monster Spawner (incl. "Spawner" redirect)

- Source: https://wiki.cosmicpe.me/wiki/Monster_Spawner
- Also reached via redirect from https://wiki.cosmicpe.me/wiki/Spawner ("(Redirected from Spawner)").
- Infobox: Blast Resistance **25**; Fireproof **Yes**; Drop Rate **33% by normal
  explosion, 65% by lucky explosion, 100% by pickaxe (Silk Touch)**.

> "**Monster Spawner** or simply a **Spawner** is a block that spawns mobs (or monsters).
> Mobs from spawners are a means to grind player XP by killing. They are also the primary
> method to grind money overnight by setting up automated death traps. Spawner mobs come
> in varying XP drops, drop rates, sell prices, and health."
> "Monster Spawners are the primary source of value in a value-based /f top map."

### 11.1 Behavior

- "Activation is based on render distance — a spawner is active when there is at least
  **1 player viewing the chunk**. This equates to **5 chunks (80 blocks horizontally,
  ∞ blocks vertically)**."
- "Mobs from spawners stack within the chunk based on type. This means there can only
  be **1 stack of Cow, 1 stack of Zombie, 1 stack of Blaze, etc. in a chunk**."
- "A spawner will spawn a mob only within the same chunk that it is placed in, and
  always **0–3 blocks above** the spawner. The exception is when the spawner is placed
  near Y255, which is when the mob spawns below the spawner. More spawners lead to
  higher rate of replenishment (i.e., larger stack sizes)."
- "Right-clicking a spawner block while holding a spawner in hand (of the same type)
  increases the stack size of the placed spawner by **+1**. Multiple spawners can be
  stacked within the same block, **up to 40x spawners within the same block**. Stacked
  spawners function the same way as individual spawners, meaning a stack of 5x spawners
  is no different than having 5 separate spawners placed within the same chunk."
  - CONTRADICTION (internal to this page + changelog file): the page's own Timeline
    (2025-08-05) says "As we have switched to points-based /f top, max spawner stack
    size has been **reverted to 10**", and the changelog file
    (`docs/ALL-CHANGELOGS-2026-12-11.md`) says the same. The body text above still
    says 40x. See C3 in §14.
- "Once placed, a spawner block can be mined using a Silk Touch enchanted pickaxe.
  A spawner is **free to mine for the next 5 minutes**. After this grace period, there
  is a **fine of 10% the spawner valuation**. If the spawner is stacked, this fine is
  appropriately multiplied."

### 11.2 Stacking (mob stacking)

- "Mob stacking is a behavior that reduces frames-per-second (FPS) and server performance
  by limiting the number of mobs in a chunk in a way that does not hinder the functional
  output from having otherwise individual mobs. When a spawner mob is killed, its stack
  size depletes by 1 and another mob (of the same type) is spawned at its location. If
  the damage dealt exceeds the maximum health of the mob, the remainder of the damage
  is passed to the next mob stack. This makes it possible to deplete >1 stack in one hit."
- "A mob from spawner will stack up to **32,767x (i.e., $2^{15}−1$)**, after which its
  stack size will cease to increase."
- "Stack size also determines persistence. A mob with a stack size **≥64 will not
  despawn** on chunk reloads and server restarts. A mob with a stack size of 1 will
  cease to take fire damage (or water damage in case of nether mobs)."
- "In a claimed territory, a member of the faction may run **`/smite`** to forcefully
  despawn a stack of mobs. This will not result in any loot drops or XP gains."
  - NOTE: `/smite` is also the command that charges a creeper to explosion radius 6
    (Cannoning §7.3) — same command, two uses, both recorded verbatim.

### 11.3 Properties

- "Spawner mobs are largely immobile, meaning they will not respond to water currents
  and knockbacks. However, they may be transported from one location to another using
  a fishing rod."
- "Spawner mobs will drop player XP **only when inflicted by melee damage**, but will
  always drop loot regardless of the source of inflicted damage."
- "Most spawners can be bought directly from **`/shop`**, but few spawners are
  obtainable only through a mystery monster spawner. A mystery spawner costs
  **$3,000,000** in `/shop` and gives a random spawner. However, high-demand spawners
  are locked behind loot pools."

### 11.4 Spawner Mob Properties — full table as on the page

"Value" = $ price AND faction points per spawner (both given in the same cell).
"Exclusive from mystery monster spawners" and "Exclusive from events and other loot
pools" are marked on the page with icons/notes whose exact per-row assignment is NOT
readable from the text fetch (the legend appears after the table without row markers)
— recorded as a gap, not guessed.

| Mob | Health | Value ($ + faction points) | Hitbox | XP | Loot |
|---|---|---|---|---|---|
| Bat | 6 HP | $3,000,000 — 9 faction points | 0.50w x 0.90h | 0 EXP | — (none listed) |
| Blaze | 20 HP | $390,000 — 6 faction points | 0.60w x 1.80h | 13 EXP | Blaze Rod (1x) (50% chance) |
| Cave Spider | 12 HP | $90,000 — 4 faction points | 0.70w x 0.50h | 5 EXP | String (0–2x), Spider Eye (1x) |
| Chicken | 4 HP | $65,000 — 3 faction points | 0.40w x 0.70h | 1–3 EXP | Chicken (1x), Cooked Chicken (1x), Feather (0–2x) |
| Cow | 10 HP | $162,000 — 4 faction points | 0.90w x 1.40h | 1–3 EXP | Raw Beef (1–3x), Steak (1–3x), Leather (0–2x) |
| Creeper | 20 HP | $390,000 — 6 faction points | 0.60w x 1.70h | 5 EXP | Gunpowder (1–2x) (66% chance) |
| Enderman | 40 HP | $390,000 — 6 faction points | 0.60w x 2.90h | 5 EXP | Ender Pearl (1x) (50% chance) |
| Ghast | 10 HP | $5,000,000 — 12 faction points | 2.00w x 2.00h | 5 EXP | Emerald (1–3x) |
| Iron Golem | 100 HP | $2,000,000 — 7 faction points | 1.05w x 2.17h | 0 EXP | Iron Ingot (3–5x) |
| Magma Cube | 20 HP | $4,000,000 — 11 faction points | 1.02w x 1.04h | 20 EXP | Diamond (1–3x) |
| Mooshroom | 55 HP | $3,000,000 — 9 faction points | 0.90w x 1.40h | 1–3 EXP | Gold Ingot (1–3x) |
| Pig | 10 HP | $65,000 — 3 faction points | 0.90w x 0.90h | 1–3 EXP | Raw Porkchop (1–3x), Cooked Porkchop (1–3x) |
| Sheep | 8 HP | $95,000 — 4 faction points | 0.90w x 1.30h | 1–3 EXP | Raw Mutton (1–2x), Cooked Mutton (1–2x), Wool (1x) |
| Skeleton | 20 HP | $115,000 — 4 faction points | 0.60w x 1.99h | 5 EXP | Bone (0–2x), Arrow (0–2x) |
| Slime | 16 HP | $1,300,000 — 6 faction points | 1.02w x 1.02h | 4 EXP | Slimeball (1–2x) (66% chance) |
| Snowman | 4 HP | $3,000,000 — 9 faction points | 0.70w x 1.90h | 0 EXP | Snowman Soul (1x) (5% chance) |
| Spider | 16 HP | $95,000 — 4 faction points | 1.40w x 0.90h | 5 EXP | String (0–2x), Spider Eye (1x) |
| Wolf | 8 HP | $95,000 — 4 faction points | 0.60w x 0.85h | 1–3 EXP | — (none listed) |
| Zombie | 20 HP | $115,000 — 4 faction points | 0.60w x 1.95h | 5 EXP | Rotten Flesh (0–2x), Potato (1x) (10% chance), Iron Ingot (1x) (10% chance), Carrot (1x) (10% chance) |
| Zombie Pigman | 20 HP | $390,000 — 6 faction points | 0.60w x 1.95h | 5 EXP | Rotten Flesh (0–1x), Gold Nugget (0–1x), Gold Ingot (1x) (10% chance) |

### 11.5 Monster Spawner — Timeline entries (as printed)

| Date | Entry |
|---|---|
| 2025-08-05 | As we have switched to points-based /f top, max spawner stack size has been reverted to **10**. |
| 2024-12-12 | Spawner: max block stack size has been increased to **40 (previously 10)**. Spawner: to make it easier to pickup dropped spawners, stack of spawners are dropped upon being broken (previously each spawner would drop individually instead as a stack). |
| 2024-03-14 | Fixed bug: Custom blocks and Mob Spawners broken underwater do not drop items in few situations. |
| 2021-03-09 | Monster spawners can once again be placed in claims close to warzone. Monster spawners and fat buckets will no longer despawn in lava. |
| 2020-07-31 | Stackable Spawners: Stackable spawners will now give you the ability to house more spawners within a smaller area! Simply right click a spawner with a placed spawner of the same kind! You can stack up to **10 spawners**. Snowman Spawner: Snowman Spawners are intended to be grinded just like IG's but there's a catch. Whilst they do boast a significantly higher payout they have a **5%** chance to drop Snowman Souls. Each drop sells for **$3600**. |

### 11.6 Images — Monster Spawner

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/0/06/MonsterSpawner.webp/400px-MonsterSpawner.webp`
  — infobox image: the Monster Spawner block itself.
- [Image 1] `https://cdn.wiki.cosmicpe.me/thumb/6/60/MonsterSpawnerMobStack.webp/300px-MonsterSpawnerMobStack.webp`
  — in "Stacking". Caption: "A stack of **28,935x Enderman** depletes while another
  Enderman takes its place." A screenshot of a huge stacked Enderman mob.
- Mob-spawner icons, one per row of the properties table (each is the in-game spawner
  item sprite for that mob):
  - Bat: `https://cdn.wiki.cosmicpe.me/thumb/8/80/MonsterSpawner_bat.webp/63px-MonsterSpawner_bat.webp`
  - Blaze: `https://cdn.wiki.cosmicpe.me/thumb/1/1a/MonsterSpawner_blaze.webp/25px-MonsterSpawner_blaze.webp`
  - Cave Spider: `https://cdn.wiki.cosmicpe.me/thumb/a/a9/MonsterSpawner_cave_spider.webp/66px-MonsterSpawner_cave_spider.webp`
  - Chicken: `https://cdn.wiki.cosmicpe.me/thumb/2/25/MonsterSpawner_chicken.webp/42px-MonsterSpawner_chicken.webp`
  - Cow: `https://cdn.wiki.cosmicpe.me/thumb/9/90/MonsterSpawner_cow.webp/40px-MonsterSpawner_cow.webp`
  - Creeper: `https://cdn.wiki.cosmicpe.me/thumb/4/49/MonsterSpawner_creeper.webp/24px-MonsterSpawner_creeper.webp`
  - Enderman: `https://cdn.wiki.cosmicpe.me/thumb/f/f5/MonsterSpawner_enderman.webp/50px-MonsterSpawner_enderman.webp`
  - Ghast: `https://cdn.wiki.cosmicpe.me/thumb/8/85/MonsterSpawner_ghast.webp/40px-MonsterSpawner_ghast.webp`
  - Iron Golem: `https://cdn.wiki.cosmicpe.me/thumb/d/df/MonsterSpawner_iron_golem.webp/26px-MonsterSpawner_iron_golem.webp`
  - Magma Cube: `https://cdn.wiki.cosmicpe.me/thumb/7/78/MonsterSpawner_magma_cube.webp/50px-MonsterSpawner_magma_cube.webp`
  - Mooshroom: `https://cdn.wiki.cosmicpe.me/thumb/5/53/MonsterSpawner_mooshroom.webp/36px-MonsterSpawner_mooshroom.webp`
  - Pig: `https://cdn.wiki.cosmicpe.me/thumb/4/41/MonsterSpawner_pig.webp/54px-MonsterSpawner_pig.webp`
  - Sheep: `https://cdn.wiki.cosmicpe.me/thumb/5/5f/MonsterSpawner_sheep.webp/43px-MonsterSpawner_sheep.webp`
  - Skeleton: `https://cdn.wiki.cosmicpe.me/thumb/7/7a/MonsterSpawner_skeleton.webp/30px-MonsterSpawner_skeleton.webp`
  - Slime: `https://cdn.wiki.cosmicpe.me/thumb/e/e6/MonsterSpawner_slime.webp/50px-MonsterSpawner_slime.webp`
  - Snowman (Snow Golem): `https://cdn.wiki.cosmicpe.me/thumb/1/1c/MonsterSpawner_snow_golem.webp/26px-MonsterSpawner_snow_golem.webp`
  - Spider: `https://cdn.wiki.cosmicpe.me/thumb/d/d6/MonsterSpawner_spider.webp/64px-MonsterSpawner_spider.webp`
  - Wolf: `https://cdn.wiki.cosmicpe.me/thumb/b/b8/MonsterSpawner_wolf.webp/55px-MonsterSpawner_wolf.webp`
  - Zombie: `https://cdn.wiki.cosmicpe.me/thumb/4/4f/MonsterSpawner_zombie.webp/30px-MonsterSpawner_zombie.webp`
  - Zombie Pigman: `https://cdn.wiki.cosmicpe.me/thumb/f/f6/MonsterSpawner_zombie_pigman.webp/37px-MonsterSpawner_zombie_pigman.webp`
- Heart icon (used repeatedly in the Health column, ♥): `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — the wiki's image list gives this URL once (as [Image 3]); the repeated heart
  markers in the table ([Image 4], [Image 5], [Image 7], etc.) are not given separate
  URLs by the wiki and are presumed to be the same file. Recorded as such, not assumed
  to be distinct files.

---

## 12. Sweeper Bot → Ragkii

- Source: https://wiki.cosmicpe.me/wiki/Sweeper_Bot — **redirects to Ragkii**.
  "(Redirected from Sweeper Bot)", page title "Ragkii - CosmicPE Wiki".
- **This is NOT a faction/raiding mechanic.** Ragkii is a spawn NPC.
- Infobox: Name **Ragkii, the Floor Conqueror**; Location **Spawn**; Behavior **Passive**;
  Occupation **Sweeper**; Accessibility **Not applicable**.
- "**Ragkii, the Floor Conqueror**, or simply **Ragkii**, is a robot who sweeps the floor
  surrounding the drop point at spawn. He appears tired occasionally and takes breaks
  from time to time, but remains committed to his craft. Ragkii holds a broom in his
  hand at all times, except when he is taking a break."
- Trivia: "Ragkii was added during **Monster Planet (Map #2)** which took place during
  **Halloween**, which is where the robot gets its **orange and black suit colors** from."
- Timeline: 2024-11-07 — "Bug fix: Sweeper would sometimes fall from the spaceship
  into the warzone."
- No faction, raid, spawner, or base relevance is stated on this page.

### 12.1 Images — Sweeper Bot / Ragkii

- [Image 0] `https://cdn.wiki.cosmicpe.me/thumb/8/8b/Ragkii.webp/400px-Ragkii.webp`
  — infobox portrait of Ragkii, the robot sweeper (orange and black suit, holding a broom).
- [Image 1] `https://cdn.wiki.cosmicpe.me/thumb/3/37/Ragkii_Sweeping1.webp/321px-Ragkii_Sweeping1.webp`
  — Gallery: "Ragkii sweeping the floor."
- [Image 2] `https://cdn.wiki.cosmicpe.me/thumb/8/89/Ragkii_Sweeping2.webp/321px-Ragkii_Sweeping2.webp`
  — Gallery: "Ragkii sweeping the floor (different angle)."
- [Image 3] `https://cdn.wiki.cosmicpe.me/thumb/f/f3/Ragkii_Tired.webp/321px-Ragkii_Tired.webp`
  — Gallery: "Ragkii appearing tired."
- [Image 4] `https://cdn.wiki.cosmicpe.me/thumb/1/1f/Ragkii_Break.webp/320px-Ragkii_Break.webp`
  — Gallery: "Ragkii taking an evening break."

---

## 13. Extra pages found via site search (no standalone page for most)

These facts come from the wiki Changelog and from search-result snippets, NOT from a
dedicated page. They are included because the brief asked for them explicitly
(faction power, claims, `/f` commands, raid status, gen buckets, chunk busters,
creeper eggs). No standalone page was found for any of them (Gen Bucket and
Chunk Buster direct URLs returned HTTP 404 — see §0).

### 13.1 Raid Status (Changelog 2024-10-24)

- Source: https://wiki.cosmicpe.me/wiki/Changelog:2024-10-24
- "Introducing Raid Status Claims — If an enemy shoots a TNT in your faction's claim,
  the claim will be on 'Raid Status' for **15 minutes**."
- "While on 'Raid Status' you **cannot use Gen Buckets** in that claim. Additionally,
  you **cannot unclaim** that claim either."
- "You may still **place and break blocks** in claims with an ongoing 'Raid Status'."
- See contradiction C5 (§14) — "Raid Status" (15 min, changelog) vs "Raid Session"
  (Raiding §8, no duration given).

### 13.2 Gen Buckets (no standalone page; facts from pages read + changelog)

- "Gen Buckets generate a specific block in a specific direction at a rate of
  **8 blocks/second**. Block type and direction can be specified when being bought in
  the 'Gen Buckets' section in `/shop`." (Base Building Guide §5.5)
- "Sand gen buckets can be purchased from `/shop` to help with sand-stacking."
  (Cannoning §7.5)
- "Gen Bucket: Increased speed of sand gen buckets when used in raid claims."
  (Changelog 2025-01-19; no numeric speed given.)
- "Gen buckets: added slabs and ice to `/genbucket` /shop." (Changelog)
- "Gen buckets and chunk busters will be disabled once grace is concluded."
  (Changelog 2024-12-12, Grace entry.)
- "Gen buckets were not placeable 1 block away from enemy chunk" — bug fix
  (Changelog 2025-08-20 entry, via search).
- "Removed Wool, End Stone and Sand Stone variants from `/genbucket`." (Changelog)
- Gen Buckets are "advanced Cosmonaut building tools used to automatically generate
  specific blocks at a fixed rate and range to help establish bases at a faster pace."
  (Changelog)
- Gen buckets are **disabled during a Raid Session** (Raiding §8.2) and **cannot be
  used to repair base/buffer walls during an on-going raid** — repairs must be by hand
  (Faction Rules §3.4).

### 13.3 Chunk Busters (no standalone page; facts from pages read + changelog)

- "Added Chunk Busters — an innovation and convenient way to clear out chunks fast
  with no manual labour!" (Changelog 2024-10-24)
- "Added **4x Chunk Busters to Vote Lootbox**." (Changelog 2024-10-24)
- "Chunk Busters clear the chunk of any existing land, and can be found on
  **`/shop` -> 'Base Grind'**." (Base Building Guide §5.5)
- "Chunk Buster: A bypassable warning is shown when used in chunks with special
  blocks (previously, this warning was not bypassable)." (Changelog 2025-01-23)
- "Ocean Chunk Busters: Ocean Busters are advanced Cosmonaut nuking tools used to
  obliterate entire chunks of water to save time and begin the trenching process
  sooner instead of manually removing water with sponges." (Changelog)
- "Gen buckets and chunk busters will be disabled once grace is concluded."
  (Changelog 2024-12-12, Grace entry.)
- "Use Sponges & Chunk Busters" is a label permission, default roles Leader /
  Co-Leader / Moderator / Member (Base Building §4.4).

### 13.4 `/f` commands named on the pages read (no complete command list exists on the wiki as read)

`/f top`, `/f points`, `/factionpoints buy`, `/f power`, `/f info`, `/f claim`,
`/f map`, `/f unclaim`, `/f unclaimall`, `/f showclaims`, `/f showpremiumclaims`,
`/f label`, `/f label create <name>`, `/f label edit <name>`, `/f label test <player>`,
`/f shield`, `/f upgrade`, `/f chunk`, `/f potential`, `/f top spawnercontrib`,
`/f top playtime`, `/f setwarp [password]`, `/f roster`, `/f focus`, `/f unfocus`,
`/f invite`, `/f ban`, `/f unban`, `/f action`, `/f assist`, `/f money`, `/f title`,
`/f rename`, `/f disband`, `/f showclaims` (duplicate listing intentional — it appears
in both Base Building and the changelog), plus non-`/f` commands named in context:
`/shop`, `/genbucket`, `/smite`, `/fill`, `/filldebug`, `/settings`, `/back`,
`/stronghold` (or `/sh`), `/stfu`, `/fund`.
No syntax, arguments, or permission requirements beyond those quoted in the sections
above are given on the wiki pages read. Do not invent them.

### 13.5 Other faction numbers from the changelog file (for cross-checking; NOT wiki-page text)

From `~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md` (already done,
do NOT redo changelogs — cited here only where a wiki page contradicts or omits it):

- Faction default capacity lowered from **20 to 15 players** (upgradable to **25**
  through `/f upgrades`); earlier: maximum **20 players** without upgrade, up to
  **30 players** with upgrade. **The wiki pages read give NO member-cap number.**
- Faction relations limit reduced to **1 ally and 1 truce**; "Max Friendly Relations"
  `/f upgrade` increases this to **2**. Earlier limit was **3 truces and allies**,
  with a **24H cooldown** on retrucing someone that has been untruced.
- `/f unclaimall` deducts **30% faction points** upon execution, followed by
  increments of **4% every hour** (30%, 4%, 8%, 12%, etc.). **Not stated on any wiki
  page read.**
- `/f unclaimall` is disabled after a period of **1 week** (planet/age).
- "Faction Points are no longer combinable" and "Added a **3 day expiry** to all
  Faction Point Notes."
- Core Chunk breaches are broadcast in public chat (use **`/stfu`** to toggle).
- "Escapist Pearls no longer work in faction claims (except for premium claims)."
- "Bedrock at 5 > Y > 0 in faction claims is no longer minable as it no longer generates."
- Faction Banners: "It will take **5 seconds** to teleport to a banner upon placing
  it. The teleportation is cancelled if a banner is broken or expires." Teleport via
  **`/f assist`**. "A placed banner will last for **10s** before disappearing."
- Base claims combat-tag players for **30s instead of 15s** (2024-12-12).
- "Logging out in enemy raid claim immediately teleports player to spawn."

---

## 14. Contradictions — recorded, NOT resolved

### C1. Faction Top system: points-only (current) vs points + value (older revisions)

- CURRENT page (read 2026-12-11, published 2025-08-16):
  https://wiki.cosmicpe.me/wiki/Factions_Overview — "`/f top` is operates using a
  points-based system." No Value Based section.
- OLDER revisions of the same page (search results, e.g. revision 2025-08-05):
  "CosmicPE has two Faction Top (/f top) systems, spawner value based /f top and
  point based /f top" and a "Value Based" section: "Each spawner type has a different
  total value, which accrues over a period of 14 days."
- Same split in the changelog file: 2024-12-12 "/f top is now based off spawner value
  alone" vs the later switch to points-based /f top.
- Also the KOTH / stronghold scaling formulas differ between revisions of the same page:
  - Current: KOTH $pts=2000⋅(1+0.7⋅week)$; stronghold $pts=600+4800÷(1+e^{−12(ageRatio−0.5)})$.
  - Older revision: KOTH $pts=400⋅(1+0.1⋅week)$; stronghold $pts=600+800÷(1+e^{−12(ageRatio−0.5)})$.
  - Both from https://wiki.cosmicpe.me/wiki/Factions_Overview (different revisions).

### C2. Raid claim expiry: 8 hours vs 24 hours

- **8 hours:** Base Building, https://wiki.cosmicpe.me/wiki/Base_Building —
  "A raid claim is automatically unclaimed after 8 hours." Also Base Building Timeline
  2024-12-12: "raid claims expire after 8 hours (previously 24 hours)."
  Also the changelog file, 2024-12-12: same 8-hours (previously 24 hours) wording.
- **24 HOURS:** Raiding Rules, https://wiki.cosmicpe.me/wiki/Raiding_Rules —
  "Raid Claims are temporary claims that automatically unclaim/expire after 24 HOURS".
- The Raiding Rules page appears stale on this point (it still states the pre-2024-12-12
  value). Recorded as found; the 8-hour figure has two corroborating sources, the
  24-hour figure has one.

### C3. Spawner max stack size: 40x (body) vs 10x (timeline + changelog)

- **40x:** Monster Spawner body, https://wiki.cosmicpe.me/wiki/Monster_Spawner —
  "Multiple spawners can be stacked within the same block, up to 40x spawners within
  the same block."
- **10x:** Same page's Timeline, 2025-08-05 — "As we have switched to points-based
  /f top, max spawner stack size has been reverted to 10." AND the changelog file
  (`docs/ALL-CHANGELOGS-2026-12-11.md`): "As we have switched to points-based /f top,
  max spawner stack size has been reverted to 10."
- History on the same page: 2020-07-31 stack up to 10; 2024-12-12 increased to 40
  (previously 10); 2025-08-05 reverted to 10. The body text was not updated to match
  the latest timeline entry.

### C4. Premium claims: weekly rental (wiki) vs one-time fee (changelog file)

- **Weekly rental:** Base Building, https://wiki.cosmicpe.me/wiki/Base_Building —
  "premium claims are a weekly rental and are priced relative to their distance from
  the warzone" with prices $1,500,000 + $500,000 weekly increment (1 chunk),
  $1,125,000 + $375,000 (2 chunks), $750,000 + $250,000 (3 chunks); "Failure to pay
  timely rent will automatically unclaim the land."
- **One-time fee:** changelog file (`docs/ALL-CHANGELOGS-2026-12-11.md`) —
  "Premium Claims: Claims up to three chunks from the warzone are regarded as premium
  claims. Owning this claim requires paying a one-time premium fee. The closer the
  claim is to the warzone, the higher is the fee."
- The changelog file ALSO contains a later entry consistent with the wiki: "Premium
  Faction Claims deduct an increasing and weekly recurring amount from the faction's
  /f money. Factions are warned a day prior about the upcoming payment… Failure to
  deduct results in an automatic unclaim." So the changelog file itself contains both
  wordings at different dates; the wiki's weekly-rental wording matches the later
  changelog entry.

### C5. "Raid Session" vs "Raid Status" — same thing or not? (terminology + duration gap)

- **Raid Session:** Raiding, https://wiki.cosmicpe.me/wiki/Raiding — "While defending
  your faction's base, your faction will be entered into a Raid Session. During a raid
  session: Obsidian has a warmup time [no duration given]. Gen-buckets are disabled.
  Cannot teleport to claims that are under raid. Cannot unclaim chunks that are under raid."
  No duration is given on this page.
- **Raid Status:** Changelog 2024-10-24, https://wiki.cosmicpe.me/wiki/Changelog:2024-10-24 —
  "If an enemy shoots a TNT in your faction's claim, the claim will be on 'Raid Status'
  for **15 minutes**. While on 'Raid Status' you cannot use Gen Buckets in that claim.
  Additionally, you cannot unclaim that claim either. You may still place and break
  blocks in claims with an ongoing 'Raid Status'."
- The wiki does not state whether "Raid Session" and "Raid Status" are the same
  mechanic. Triggers differ as written (defending a base vs an enemy TNT landing in a
  claim). Recorded verbatim; do not merge them without a source.

### C6. Faction size / relations limits — wiki silent, changelog file specific (gap, not a direct contradiction)

- The wiki pages read give NO faction member cap and NO ally/truce limit.
- Changelog file: default capacity **20 → 15** players, upgradable to **25** through
  `/f upgrades` (and an earlier entry: max 20 without upgrade, up to 30 with upgrade);
  relations limit **1 ally + 1 truce**, "Max Friendly Relations" upgrade raises it to
  **2** (earlier limit: 3 truces and allies, 24H retruce cooldown).
- Because the Faction Upgrades page is empty (§2), none of these numbers can be
  verified against the wiki. Treat the changelog figures as the only source, and the
  wiki gap as a research gap.

### C7. Faction Power history — consistent now, changed over time (not a contradiction)

- Current wiki (all pages): max **150** per player, **+1/min** regen, **-10** on death
  in wilderness/non-warzone, floor **-20**.
- Changelog file history: 2020-07-31: **40** per member, max loss -20; 2021-10-23:
  increased **40 → 100**, death loss **4 → 10**; 2025-01-19: increased **100 → 150**.
  Current wiki matches the latest changelog value. No live contradiction.

### C8. Member-box size wording — verbatim oddity (Faction Rules)

- Faction Rules, https://wiki.cosmicpe.me/wiki/Faction_Rules: "each needs to be a
  minimum of **2x2x3 (32x32x32 blocks)** chunks" — "2x2x3" and "32x32x32 blocks" do not
  obviously agree (2 chunks = 32 blocks, 3 chunks = 48 blocks, so 2x2x3 chunks would
  be 32x32x48 blocks, not 32x32x32). Recorded verbatim; not reconciled.

### C9. Comparator values — verbatim oddity (Cannoning)

- Cannoning, https://wiki.cosmicpe.me/wiki/Cannoning: "0 items — 1 power, **42 items —
  2 power, 41 items — 3 power**, and so on." The 42-before-41 ordering is as printed;
  recorded verbatim, not corrected.

---

## 15. Gaps — what the wiki (as read) does NOT say

- Faction Upgrades: page empty; no upgrade list, tiers, or costs in $/souls anywhere
  on the pages read (§2).
- No complete `/f` command list on any page read (§13.4 is only the commands named
  in passing).
- No faction member cap, no ally/truce limit, no `/f unclaimall` point penalty, no
  raid-claim cap (100) or size cap (10×10) except on the Raiding Rules page (§10.1).
- No Gen Bucket or Chunk Buster standalone page (both direct URLs 404, §0/§13).
- No standalone Creeper Egg, Raid Status, or Faction Power page (§0/§13).
- Spawner table: which rows are "Exclusive from mystery monster spawners" vs
  "Exclusive from events and other loot pools" is not assignable from the text fetch (§11.4).
- Base Building [Image 2] has no URL in the page's image list (§4.7).
- Obsidian "warmup time" during a Raid Session has no duration on the Raiding page (§8.2).
- No soul costs, no $ costs for upgrades, cannons, or claims beyond the premium-claim
  rents and spawner/mystery-spawner prices quoted above.

---

## 16. Images — consolidated list (ALL images on ALL pages read)

Reference only. Do NOT hotlink or embed into code. Do NOT download into the repo
unless the source URL is recorded alongside (it is, below). If an image fails to load
/ is a broken link, that is recorded in its entry — **no image on the pages read was
found to be a broken link in the fetch** (every image below was returned by the wiki
with a `cdn.wiki.cosmicpe.me` URL), except Base Building [Image 2], whose URL was
never supplied by the wiki (see entry).

### 16.1 Factions Overview (1 image)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/5/55/Spirit_Points_Based.png/400px-Spirit_Points_Based.png.webp | Factions Overview / Point Based | "Spirit Planet #2 Points Based /f top" | Points-based `/f top` leaderboard graphic for Spirit Planet #2. |

### 16.2 Faction Upgrades (0 images)

No images. Page is an empty stub (§2).

### 16.3 Faction Rules (0 images)

No images.

### 16.4 Base Building (5 URLs listed; 1 marker with no URL)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/7/79/FactionBase_Killerz_Void2.png/400px-FactionBase_Killerz_Void2.png.webp | Base Building / lead | "Top-down view of Killerz faction base from Void Map #2. Black box is the base while the surrounding gridlines are watered walls for defense (i.e., buffers). Image is checkerboarded to distinguish chunks." | Real base layout: central black base shell surrounded by a grid of watered buffer walls, chunk-checkerboarded. |
| 2 | https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg | Base Building / lead | — (UI icon) | Generic Wikimedia disambiguation icon, not content. |
| 3 | **NO URL SUPPLIED BY THE WIKI** | Base Building / Claiming land ([Image 2]) | — | Referenced in text but absent from the page's Images footnote. Content unknown; recorded as missing/unlisted, not invented. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/c/c0/FactionMap.webp/300px-FactionMap.webp | Base Building / Claim types | "A top-down view of faction claims rendered by /f map, showing the core claim (yellow), base claims (light green), and raid claims (dark green) of a faction." | `/f map` colour coding: yellow core, light-green base, dark-green raid. |
| 5 | https://cdn.wiki.cosmicpe.me/7/7b/FactionLabelEvaluation.svg | Base Building / Permission labels | "Hierarchical evaluation of faction label permissions, starting with the label with the highest priority, and falling back to default (pre-configured) permissions." | Flowchart/diagram of label permission evaluation order. |
| 6 | https://cdn.wiki.cosmicpe.me/thumb/7/76/FactionLabelTest.png/300px-FactionLabelTest.png.webp | Base Building / Permission labels | "Output from running /f label test to evaluate permissions of a player for a given chunk." | Screenshot of the `/f label test` output UI. |

### 16.5 Base Building Guide (3 images)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/b/bd/Wraps.png/300px-Wraps.png.webp | Base Building Guide / Defence | "A base with wraps." | Wrap walls around a base. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/d/d5/Faction_shield.png/300px-Faction_shield.png.webp | Base Building Guide / Faction Shield | — (no caption text) | Faction shield status UI (`/f shield` display). Only record of what the shield UI looks like. |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/0/0c/Faction_base.png/250px-Faction_base.png.webp | Base Building Guide / Base Defences & Guidelines | "A compliant faction base." | Compliant base layout (shell + buffer) as a visual reference for the 15×15 / 20-chunk limits. |

### 16.6 Base Rules (0 images)

Redirect to Faction Rules (§6). No images.

### 16.7 Cannoning (3 images; 2 are UI icons)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/e/ee/RaidingUsingCannon.webp/400px-RaidingUsingCannon.webp | Cannoning / lead | "TNTs exploding within sand blocks to evade water-protected walls." | TNT exploding inside sand against a water-protected wall — the core cannoning trick. |
| 2 | https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg | Cannoning / lead | — (UI icon) | Generic Wikimedia disambiguation icon, not content. |
| 3 | https://cdn.wiki.cosmicpe.me/f/f3/WikimediaUI-Error.svg | Cannoning / redstone note | — (UI icon) | Generic Wikimedia error icon, not content; appears where a redstone-mechanics note/image would be. |

### 16.8 Raiding (3 images)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/c/c7/Overclaiming_connectivity_requirement.svg | Raiding / Overclaiming | "Connectivity requirement to overclaim a chunk." | Diagram of which claims are overclaimable based on connectivity/surrounding claims. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/f/f8/Fdesc.png/561px-Fdesc.png.webp | Raiding / Overclaiming | "An overclaimable faction." | Screenshot of a faction description/info display showing a faction in an overclaimable state. |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/c/c8/Fmap.png/329px-Fmap.png.webp | Raiding / Overclaiming | "Overclaiming can only begin from an outermost claim." | `/f map` screenshot showing an outermost claim as the only valid overclaim start point. |

### 16.9 Raiding Guide (10 images — all cannon-build diagrams)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/7/76/BoosterModule.jpeg/400px-BoosterModule.jpeg.webp | Raiding Guide / Booster Module | "Booster Module Preview with height marked via purple and white concrete." | Booster build; purple/white concrete height markers. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/5/5c/PowerModule.png/400px-PowerModule.png.webp | Raiding Guide / Power Module | "Power module with blue terracotta placed and purple and white concrete to mark the length of the platform." | Power module; blue terracotta shows block placement; purple/white concrete marks platform length. |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/f/fb/PowerModuleFull.png/400px-PowerModuleFull.png.webp | Raiding Guide / Power Module | "Completed Power Module with dispensers." | Completed power module with dispensers in place. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/6/6f/NukerModule.png/400px-NukerModule.png.webp | Raiding Guide / Nuker Module | "Nuker Module first of 3 parts built with ladders and cobwebs." | Nuker module part 1: ladders and cobwebs. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/4/4c/NukerModulePart.png/400px-NukerModulePart.png.webp | Raiding Guide / Nuker Module | "Nuker Module second of 3 parts built with sticky pistons and redstone blocks." | Nuker module part 2: sticky pistons and redstone blocks. |
| 6 | https://cdn.wiki.cosmicpe.me/thumb/b/b4/NukerModuleFull.png/400px-NukerModuleFull.png.webp | Raiding Guide / Nuker Module | "Nuker Module, completed with blocks to serve as redstone wiring platforms using 17 additional blocks." | Completed nuker module with redstone wiring platforms. |
| 7 | https://cdn.wiki.cosmicpe.me/thumb/8/85/WiringBackView.png/400px-WiringBackView.png.webp | Raiding Guide / Redstone Wiring | Caption as printed repeats the Booster caption: "Booster Module Preview with height marked via purple and white concrete." | Rear view of the cannon wiring (caption appears to be a wiki copy-paste error; recorded as printed). |
| 8 | https://cdn.wiki.cosmicpe.me/thumb/8/89/WiringSideView.png/400px-WiringSideView.png.webp | Raiding Guide / Redstone Wiring | "Right side view showcasing wiring to connect the Nuker module to the cannon." | Side view of wiring connecting the Nuker module. |
| 9 | https://cdn.wiki.cosmicpe.me/thumb/8/88/WiringBirdsEye.png/400px-WiringBirdsEye.png.webp | Raiding Guide / Redstone Wiring | "Birds eye view of the Nuker showing wiring with redstone ticks." | Top-down view of Nuker wiring with redstone tick markings. |
| 10 | https://cdn.wiki.cosmicpe.me/thumb/0/0a/WateredCannon.jpeg/400px-WateredCannon.jpeg.webp | Raiding Guide / Watering | — (no caption text) | Watered cannon; highlighted white box where the 1 water bucket goes. |

### 16.10 Raiding Rules (0 images)

No images.

### 16.11 Monster Spawner / Spawner (23 URLs listed)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/0/06/MonsterSpawner.webp/400px-MonsterSpawner.webp | Monster Spawner / infobox | "Monster Spawner" | The Monster Spawner block itself. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/6/60/MonsterSpawnerMobStack.webp/300px-MonsterSpawnerMobStack.webp | Monster Spawner / Stacking | "A stack of 28,935x Enderman depletes while another Enderman takes its place." | Screenshot of a huge stacked Enderman mob. |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/8/80/MonsterSpawner_bat.webp/63px-MonsterSpawner_bat.webp | Monster Spawner / Properties table — Bat | Bat spawner icon | Bat spawner item sprite. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/1/1a/MonsterSpawner_blaze.webp/25px-MonsterSpawner_blaze.webp | Properties table — Blaze | Blaze spawner icon | Blaze spawner item sprite. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/a/a9/MonsterSpawner_cave_spider.webp/66px-MonsterSpawner_cave_spider.webp | Properties table — Cave Spider | Cave Spider spawner icon | Cave Spider spawner item sprite. |
| 6 | https://cdn.wiki.cosmicpe.me/thumb/2/25/MonsterSpawner_chicken.webp/42px-MonsterSpawner_chicken.webp | Properties table — Chicken | Chicken spawner icon | Chicken spawner item sprite. |
| 7 | https://cdn.wiki.cosmicpe.me/thumb/9/90/MonsterSpawner_cow.webp/40px-MonsterSpawner_cow.webp | Properties table — Cow | Cow spawner icon | Cow spawner item sprite. |
| 8 | https://cdn.wiki.cosmicpe.me/thumb/4/49/MonsterSpawner_creeper.webp/24px-MonsterSpawner_creeper.webp | Properties table — Creeper | Creeper spawner icon | Creeper spawner item sprite. |
| 9 | https://cdn.wiki.cosmicpe.me/thumb/f/f5/MonsterSpawner_enderman.webp/50px-MonsterSpawner_enderman.webp | Properties table — Enderman | Enderman spawner icon | Enderman spawner item sprite. |
| 10 | https://cdn.wiki.cosmicpe.me/thumb/8/85/MonsterSpawner_ghast.webp/40px-MonsterSpawner_ghast.webp | Properties table — Ghast | Ghast spawner icon | Ghast spawner item sprite. |
| 11 | https://cdn.wiki.cosmicpe.me/thumb/d/df/MonsterSpawner_iron_golem.webp/26px-MonsterSpawner_iron_golem.webp | Properties table — Iron Golem | Iron Golem spawner icon | Iron Golem spawner item sprite. |
| 12 | https://cdn.wiki.cosmicpe.me/thumb/7/78/MonsterSpawner_magma_cube.webp/50px-MonsterSpawner_magma_cube.webp | Properties table — Magma Cube | Magma Cube spawner icon | Magma Cube spawner item sprite. |
| 13 | https://cdn.wiki.cosmicpe.me/thumb/5/53/MonsterSpawner_mooshroom.webp/36px-MonsterSpawner_mooshroom.webp | Properties table — Mooshroom | Mooshroom spawner icon | Mooshroom spawner item sprite. |
| 14 | https://cdn.wiki.cosmicpe.me/thumb/4/41/MonsterSpawner_pig.webp/54px-MonsterSpawner_pig.webp | Properties table — Pig | Pig spawner icon | Pig spawner item sprite. |
| 15 | https://cdn.wiki.cosmicpe.me/thumb/5/5f/MonsterSpawner_sheep.webp/43px-MonsterSpawner_sheep.webp | Properties table — Sheep | Sheep spawner icon | Sheep spawner item sprite. |
| 16 | https://cdn.wiki.cosmicpe.me/thumb/7/7a/MonsterSpawner_skeleton.webp/30px-MonsterSpawner_skeleton.webp | Properties table — Skeleton | Skeleton spawner icon | Skeleton spawner item sprite. |
| 17 | https://cdn.wiki.cosmicpe.me/thumb/e/e6/MonsterSpawner_slime.webp/50px-MonsterSpawner_slime.webp | Properties table — Slime | Slime spawner icon | Slime spawner item sprite. |
| 18 | https://cdn.wiki.cosmicpe.me/thumb/1/1c/MonsterSpawner_snow_golem.webp/26px-MonsterSpawner_snow_golem.webp | Properties table — Snowman | Snowman (Snow Golem) spawner icon | Snowman spawner item sprite. |
| 19 | https://cdn.wiki.cosmicpe.me/thumb/d/d6/MonsterSpawner_spider.webp/64px-MonsterSpawner_spider.webp | Properties table — Spider | Spider spawner icon | Spider spawner item sprite. |
| 20 | https://cdn.wiki.cosmicpe.me/thumb/b/b8/MonsterSpawner_wolf.webp/55px-MonsterSpawner_wolf.webp | Properties table — Wolf | Wolf spawner icon | Wolf spawner item sprite. |
| 21 | https://cdn.wiki.cosmicpe.me/thumb/4/4f/MonsterSpawner_zombie.webp/30px-MonsterSpawner_zombie.webp | Properties table — Zombie | Zombie spawner icon | Zombie spawner item sprite. |
| 22 | https://cdn.wiki.cosmicpe.me/thumb/f/f6/MonsterSpawner_zombie_pigman.webp/37px-MonsterSpawner_zombie_pigman.webp | Properties table — Zombie Pigman | Zombie Pigman spawner icon | Zombie Pigman spawner item sprite. |
| 23 | https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp | Properties table — Health column (♥, repeated) | Heart icon | Red heart icon used for HP in the table. The wiki lists this URL once; repeated heart markers share it (see §11.6). |

### 16.12 Sweeper Bot / Ragkii (5 images)

| # | URL | Page / section | Caption / alt | What it shows |
|---|---|---|---|---|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/8/8b/Ragkii.webp/400px-Ragkii.webp | Ragkii / infobox | "Ragkii, the Floor Conqueror" | Portrait of Ragkii, robot sweeper in orange and black suit holding a broom. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/3/37/Ragkii_Sweeping1.webp/321px-Ragkii_Sweeping1.webp | Ragkii / Gallery | "Ragkii sweeping the floor" | Ragkii sweeping the floor at spawn. |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/8/89/Ragkii_Sweeping2.webp/321px-Ragkii_Sweeping2.webp | Ragkii / Gallery | "Ragkii sweeping the floor (different angle)" | Ragkii sweeping, different angle. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/f/f3/Ragkii_Tired.webp/321px-Ragkii_Tired.webp | Ragkii / Gallery | "Ragkii appearing tired" | Ragkii appearing tired. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/1/1f/Ragkii_Break.webp/320px-Ragkii_Break.webp | Ragkii / Gallery | "Ragkii taking an evening break" | Ragkii taking an evening break. |

### 16.13 Image totals

- Pages with images: Factions Overview 1, Base Building 5 URLs (+1 marker with no URL),
  Base Building Guide 3, Cannoning 3 (2 UI icons), Raiding 3, Raiding Guide 10,
  Monster Spawner 23 URLs, Sweeper Bot/Ragkii 5. Total distinct image URLs listed: **52**
  (53 listings minus 1 duplicate: the Wikimedia disambiguation SVG
  `WikimediaUI-ArticleDisambiguation-ltr.svg` appears on both Base Building and
  Cannoning), plus 1 missing/unlisted marker (Base Building
  [Image 2]) and 3 pages with zero images (Faction Upgrades, Faction Rules, Raiding Rules;
  Base Rules is a redirect to Faction Rules).
- No image was downloaded into the repo. All URLs above are `cdn.wiki.cosmicpe.me` URLs
  verbatim as returned by the wiki fetch on 2026-12-11.

---

## Sources

- All page URLs in §0. Base: https://wiki.cosmicpe.me/wiki/
- Changelog cross-checks only: `~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md`
  (local file, already done — not redone here) and the wiki Changelog 2024-10-24 page:
  https://wiki.cosmicpe.me/wiki/Changelog:2024-10-24
- Research date: 2026-12-11. Wiki pages change; "Published" dates per page are given
  in each section above.
