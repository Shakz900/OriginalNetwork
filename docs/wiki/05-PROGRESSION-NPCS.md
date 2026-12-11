# 05 — Progression & NPCs (CosmicPE Wiki research)

> **Scope / method — READ ONLY.** Public CosmicPE Wiki only (`https://wiki.cosmicpe.me/wiki/`).
> No code, tests or checklists in `~/workspace/OriginalNetwork` were edited. No leaked files used.
> Researched 2026-12-11. Page "Published" timestamps below are the wiki import/publish times
> returned by the wiki fetch, not necessarily the date the content was written.
> Every number, command, item name and rule below is transcribed from the page cited;
> where the fetched text truncated a list with `...`, that is recorded, not filled in.
> **Images:** see §12 — every image returned by the wiki fetch for every page read is listed
> there with its verbatim `cdn.wiki.cosmicpe.me` URL, caption/alt, page/section, and what it
> shows that the text does not. Images are reference only — NOT hotlinked or embedded in
> code, and NO images were downloaded into the repo.
>
> **Pages NOT opened (gap — see §13):** `Tinkerer`, `Cosmic_Tinkerer`, `Cosmic_Enchanter`.
> All three `browser.open` attempts returned HTTP 429 (rate limit) and, per the runtime
> instruction on a failed browser call, were NOT retried. Their text and images are therefore
> NOT in this file. What is known about the Tinkerer only from other pages is in §9.4.
> A re-fetch of `Getting_Started` for its full image list also hit 429 and was not retried;
> its Images 3–6 URLs were never returned (see §12.1).

## Contents
1. Getting Started (+ duplicate title) · 2. Guide · 3. Glossary · 4. Player Ranks (+ duplicate)
5. Quests & Challenges · 6. Milestones · 7. Kits · 8. Inventory Pets · 9. NPCs: Ragkii,
   Alchemist / Cosmic Alchemist, Enchanter / Cosmic Enchanter, Tinkerer / Cosmic Tinkerer
10. Extra progression pages found by `site:wiki.cosmicpe.me` search · 11. Contradictions
    (wiki-vs-wiki and wiki-vs-changelog) · 12. Images — every image on every page read
13. Pages not opened / stubs / gaps

---

## 1. Getting Started

**Source:** https://wiki.cosmicpe.me/wiki/Getting_Started
— "Redirected from Getting Started", i.e. `Getting Started` (capital S) and
`Getting started` (lowercase s) are the SAME page; the capital-S title is a redirect.
Published (wiki fetch): 2026-12-11T11:46:53Z. Page crawled 2026-12-11 12:23 UTC.

### 1.1 The four pillars
Factions gameplay centres on four main elements:
- **Base building** — claiming the first piece of land (the *core claim*) and constructing
  defences around it.
- **Grinding** — farming resources (in-game money and XP) using automated monster farms.
- **Raiding** — attacking rival enemy factions with TNT cannons to break into their core claim.
- **Combat** — both PvP and PvE, tied directly into the other three aspects.
"A typical faction begins by building a base, then moves into grinding. Raiding is more
advanced and combat naturally happens along the way."

### 1.2 Spawn
- On first join you spawn inside a **spaceship** (safezone spawnpoint at the centre of a
  warzone from Demon planet — see Image 0, §12.1).
- In the spaceship you will find the **Tinkerer**, the **Enchanter**, and other NPCs.
  (Older revisions of this page also named "a fellow sweeper" / Ragkii here; the current
  text says only "the Tinkerer, the Enchanter, and other NPCs".)
- Jump down to enter the warzone. Use **`/spawn`** to return to the spaceship at any time.

### 1.3 Server customization
- Lets you see live coordinates, dropped item names, your live balance, and faction land
  claim borders.
- **Enable coordinates:** Pause Menu → Settings → Cosmic Settings, or run **`/settings`**;
  set **Display Coordinates** to *Always*; to see claim borders enable **Highlight Sub-Chunks**;
  to display dropped item names enable **Display dropped item name**.
- **Show balance on a scoreboard:** run **`/scoreboard`** (alias **`/sb`**), click **NEW**,
  name it (e.g. `my scoreboard`), template *Default*, submit, click **Back**, select it,
  close. Scoreboard can also track live XP, armor durability, server TPS, ping, and more.

### 1.4 Redeeming the starter kit — free items
- **Every player starts with $1,000** and the default **Trainee** rank.
- As a Trainee you can claim the daily **`/kit starter`**, which includes food, building
  blocks, and a special chest. Right-click (or long-hold on mobile) to open the special
  chest. "If you are lucky, you might even get a spawner." Older revision text: "You may
  get a spawner or two from this special chest if you are super lucky."
- **Vote daily** for the server. Enter your gamertag when voting on the vote page
  (vote.cosmicpe.me), then run **`/vote claim`** in-game to receive rewards.
- **Claim $100,000 Startup Fund** from the vote store (vs.cosmicpe.me) — no voting required.

### 1.5 Acquire a rank
- "Player ranks are easy to come by — you need not purchase one from the store. Hunting
  **envoys** and capturing the **LMS** is the quickest way to get hold of a rank quest."
  (Older revisions said envoys only; the current text adds LMS.)
- "A rank quest rewards you with a permanent rank upgrade (which means a new daily /kit
  and more perks). Look out for an envoy broadcast in chat."

### 1.6 Build a faction
- A faction is a team of players. Create one with **`/f create <name>`**. Invite with
  **`/f invite <player>`**; they join with **`/f join <name>`**.
- Run **`/wild`** to teleport to a random place in the wilderness. Claim your first chunk
  with **`/f claim`** — this becomes your **core claim**, "protect it at all cost".
- Surround the core with more claims, then build an obsidian encasing around it.
- Take advantage of **bedrock** (cannot explode) and **Y255** (world height limit above
  which TNTs do not explode).
- World border at **X/Z = -15008 or X/Z = 15007** (the border acts like a free
  indestructible wall).

### 1.7 Talk to us
- Section heading exists ("What you will learn? How to reach us directly for more help.")
  but **no contact details / links were returned in the fetched text** — recorded as-is,
  not filled in.

---

## 2. Guide

**Source:** https://wiki.cosmicpe.me/wiki/Guide
Published: 2025-07-17T10:11:48Z.

- **`Guide` is NOT an article — it is `Category:Guide`.** The page is a category index.
- Intro text (verbatim, in full): "Whether you are just getting started, or are even
  someone experienced with combat mechanics but seek to explore raiding strategies or
  specialize in other areas of competition, this place is for you. Guides intend to cover
  all domains and provide outcome-based tips, tricks, tutorials, and strategies to give
  you a head-start."
- Epigraph (verbatim): "When you were partying, I studied Cannoning tactics. / When you
  were crafting fancy leather, I mastered Custom Enchantments. / While you wasted your
  days grinding cobblestone for vanity, I cultivated Titan Attributes. / And now that your
  base is under siege and the world burns, you have the audacity to come to me for help?"
- **"The following 3 pages are in this category, out of 3 total." — but the fetched text
  did NOT return the names of those 3 pages.** Recorded as a gap (§13); the page titles
  are not invented here. (Getting Started is presumably one of them; the other two are
  unknown from this fetch.)
- Image: admin holding the *Trident of the Deep* — see §12.2.

---

## 3. Glossary

**Source:** https://wiki.cosmicpe.me/wiki/Glossary
Published (wiki fetch): 2026-12-11T11:14:36Z.

- A short slang/abbreviation glossary. No numbers, commands, costs or mechanics beyond
  the expansions. Full transcription (letter headings as on the page; letters A, E, F, J,
  K, Q, R, U, V, W, X, Y, Z have no entries on the page as fetched):
- **B:** `bidi` — Bidirectional Teleportation; `bs` — Black Scroll
- **C:** `cb` — Custom Block; `cc` — Cosmic Crate; `ce` — Custom Enchantments;
  `cf` — Coin Flip
- **D:** `dc` — Disconnect, Disconnected; `dd8` — Deadly Disarmor VIII
- **G:** `gloot` — Godly loot; `go3` — Godly Overload III; `gset` — God set
- **H:** `hackusating` — Accusing a player of cheating
- **I:** `icf` — Item Coin Flip; `ig` — Iron Golem
- **L:** `lb` — Lootbox; `lt` — Loot Table
- **M:** `motb` — Mark of The Beast
- **N:** `nan` — Nandaka (Admin Weapon)
- **O:** `ow` — Overworld
- **P:** `ptb config` — A phrase used when hackusating a player
- **S:** `sh` — Stronghold
- **T:** `the incident` — An incident where a trusted CosmicPE builder abused their power;
  `trav` — Dimensional Traveler (Armor Set); `turkipvp` — An action of twerking for items
  lost upon a recent death
- No images on this page (none returned).

---

## 4. Player Ranks

**Source:** https://wiki.cosmicpe.me/wiki/Player_Ranks
— "Redirected from Player Ranks", i.e. `Player Ranks` and `Player ranks` are the SAME page.
Published (wiki fetch): 2026-12-11T11:08:17Z.

### 4.1 System rules (verbatim in substance)
- CosmicPE has a hierarchical **ranks** system of **8 ranks** obtainable in-game.
- Ranks are tiered **1–5, or 0–7 if counting Trainee, Heroic, and Interstellar**.
- Once unlocked, a rank is **permanently** associated with a player account.
  **Ranks cannot be transferred** from one account to another.
- Ranks 1–5 come with a set of items obtainable by executing **`/reclaim` once every
  season or after unlocking the rank**.
- **Only Tier 2, Tier 4, and Tier 5 are obtainable from webstore** (but can still be
  obtained in-game). "This has been the case since the beginning of CosmicPE. Prior to
  the 2020 rewrite, only these 3 ranks were obtainable on the server. Remaining ranks were
  introduced along with rank quests after the rewrite."
- No rank *prices* (in-game money or webstore $) are given anywhere on this page.

### 4.2 Trainee (Default) Rank Perks
- Ability to configure **1 /filter**
- Ability to use starter **/kit**
- Access to **/pv 1**
- **1.5% tax rate** on listing an item in **/ah**
- Ability to list **1 item** in /ah at a time
- Ability to configure up to **5 /emotes**
- Ability to configure up to **3 /homes**
- Outpost Deathban duration of **8m**

### 4.3 Tier 1 Rank Perks
`/reclaim` rewards:
- **50 mcMMO Credit Note**
- **$11,250 Cash Note**
- **5,000XP Bottle**

Perks:
- Ability to configure **2 /filter**; Access to Tier #1 **/kit**; Access to **/pv 1–3**
- Ability to list **2 items** in /ah at a time
- Ability to configure up to **10 /emotes**; up to **4 /homes**
- Access to **Cow /disguise**
- Access to **/deathpoint**, **/fix**, **/genbucket**, **/near**, **/ptime**, **/pweather**,
  **/top**, **/sell**
- Ability to use **[brag]** in chat; ability to use **[item]** in chat

### 4.4 Tier 2 Rank Perks
`/reclaim` rewards:
- **150 mcMMO Credit Note**; **$30,000 Space Cash Note**; **10,000XP Bottle**

Perks:
- Ability to configure **3 /filters**; Access to Tier #2 /kit; Access to **/pv 1–6**
- **1.25% tax rate** on listing an item in /ah; list **3 items** in /ah at a time
- Up to **15 /emotes**; up to **6 /homes**
- Access to **Horse /disguise**
- Access to **/feed** command (**10m cooldown**)
- **2.0x mcMMO skill multiplier**
- "and perks from the previous tiers"

### 4.5 Tier 3 Rank Perks
`/reclaim` rewards:
- **300 mcMMO Credit Note**; **$67,500 Space Cash Note**; **25,000XP Bottle**

Perks:
- Ability to configure **5 /filters**; Access to Tier #3 /kit; Access to **/pv 1–9**
- **1% tax rate** on listing an item in /ah; list **4 items** in /ah at a time
- Up to **20 /emotes**; up to **8 /homes**
- Access to **Sheep /disguise**
- Access to **/feed** command (**5m cooldown** — reduced from 10m at Tier 2)
- Access to **/nick**, **/workbench**
- "and perks from the previous tiers"
- (No mcMMO multiplier is listed at Tier 3; Tier 2 gives 2.0x, Tier 5 gives 3.0x — the
  page does not state a Tier 3 or Tier 4 multiplier. Recorded as-is.)

### 4.6 Tier 4 Rank Perks
`/reclaim` rewards:
- **500 mcMMO Credit Note**; **$202,500 Space Cash Note**; **75,000XP Bottle**
- **Transmog Scroll**; **2x Faction Crystal**

Perks:
- Ability to configure **8 /filters**; Access to **/pv 1–12**
- **0.75% tax rate** on listing an item in /ah; list **5 items** in /ah at a time
- Up to **25 /emotes**; up to **10 /homes**
- Access to **Pig /disguise**
- Access to **/feed** command (**2m cooldown**)
- Access to Tier #4 /kit
- Access to **/heal** command (**4m cooldown**)
- Access to **/smite** command (**/lightning**) (**2m cooldown**)
- Access to **/nv** command (or the 'Night Vision' Cosmic Settings toggle)
- Ability to **FLY nearly everywhere**
- "and perks from the previous tiers"

### 4.7 Tier 5 Rank Perks
`/reclaim` rewards:
- **800 mcMMO Credit Note**; **$500,000 Space Cash Note**; **150,000XP Bottle**
- **2x Transmog Scroll**; **1x Item Nametag**; **5x Faction Crystals**

Perks:
- Access to Tier #5 /kit; Ability to configure **12 /filters**; Access to **/pv 1–15**
- Ability to list **6 items** in /ah at a time
- Up to **35 /emotes**; up to **15 /homes**
- Access to **Creeper /disguise**
- Access to **/feed** command (**1m cooldown**)
- **3.0x mcMMO skill multiplier**
- Access to **/heal** command (**2m cooldown**); **/smite** (**/lightning**) (**1m cooldown**)
- Access to **/bless**, **/fill**, **/f chunk**
- Ability to configure sneak emote
- Ability to set a profile background on https://cosmicpe.me/
- "and perks from the previous tiers"
- (No /ah tax rate is listed at Tier 5; Tier 4 gives 0.75%. Recorded as-is.)

### 4.8 Heroic Tier (Tier 5+) Rank Perks
- "This rank features `/reclaim` rewards from Tier 5 rank." (i.e. the same Tier 5
  reclaim list above; no separate Heroic reclaim is listed.)
- Access to **/echest**; Access to **/pv 1–18**
- Ability to list **8 items** in /ah at a time; up to **50 /emotes**
- Access to **Skeleton Horse /disguise**
- Access to Tier #5+ (Heroic) **/kit**
- **4.0x mcMMO skill multiplier**
- A much larger **/f map** and Faction Map scoreboard
- Ability to **/feed other players**
- Outpost Deathban duration of **5m** (down from 8m at Trainee)
- **+5% /sell multiplier**
- **10% chance to not consume book** when applying an enchanted book
- **10% chance to not destroy item** in the event an enchanted book attempts to destroy
  an item
- **+25% XP from spawner mobs**
- Access to **'Automatic Lighting'** Cosmic Settings feature
- "and perks from the previous tiers"

### 4.9 Interstellar Rank Perks
- "This rank features `/reclaim` rewards from Tier 5 rank." (same Tier 5 reclaim list.)
- Access to **Interstellar /kit**
- Ability to list **12 items** in /ah at a time
- Access to **Rainbow Sheep /disguise**
- Access to **/fix all** command
- Access to Interstellar Lounge **/warp**, featuring the **Interstellar Blackmarket NPC**
- **+10% success rate** when applying enchanted books
- "and perks from the previous tiers"
- (No /ah tax rate, /pv range, /homes or /emotes count is listed for Interstellar beyond
  inheriting previous tiers. Recorded as-is.)

### 4.10 Rank-perk summary table (derived only from §§4.2–4.9 above — no new facts)
| Rank | /ah tax | /ah listings | /pv | /homes | /emotes | /filters | mcMMO mult. | /feed cd | /heal cd |
|---|---|---|---|---|---|---|---|---|---|
| Trainee | 1.5% | 1 | 1 | 3 | 5 | 1 | — | — | — |
| Tier 1 | (not stated; inherits Trainee 1.5%?) | 2 | 1–3 | 4 | 10 | 2 | — | — | — |
| Tier 2 | 1.25% | 3 | 1–6 | 6 | 15 | 3 | 2.0x | 10m | — |
| Tier 3 | 1% | 4 | 1–9 | 8 | 20 | 5 | — (not stated) | 5m | — |
| Tier 4 | 0.75% | 5 | 1–12 | 10 | 25 | 8 | — (not stated) | 2m | 4m |
| Tier 5 | (not stated) | 6 | 1–15 | 15 | 35 | 12 | 3.0x | 1m | 2m |
| Heroic (5+) | (not stated) | 8 | 1–18 | (not stated) | 50 | (not stated) | 4.0x | (inherits 1m + can feed others) | (inherits 2m) |
| Interstellar | (not stated) | 12 | (not stated) | (not stated) | (not stated) | (not stated) | (inherits 4.0x) | (inherits) | (inherits) |


---

## 5. Quests & Challenges

**Source:** https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges
Published (wiki fetch): 2026-12-11T10:57:07Z. (Revision history cited in search results:
latest revision 11:03, 15 April 2025, by Speedwxgon.)

### 5.1 Daily Challenges
- Challenges are **global PvP styled tasks** that players can complete on the server.
- **5 challenges are generated every 24 hours**, and the **top 3 players per challenge**
  earn special rewards.
- Some challenges require unlocking specific **Milestones** before they become active
  (named in an older revision as e.g. `end_warp`, `bah_listing_single`).

**Challenge rewards (top 3 per challenge):**
- **1st Place:** 1x Godly Item, 8x Legendary Items, **70,000 XP**, **Stellar Stone (3 days)**,
  **40+ Faction Points (3-day expiry)**
- **2nd Place:** 6x Legendary Items, **30,000 XP**, **Stellar Pebble (3)**, **20+ Faction Points
  (3-day expiry)**
- **3rd Place:** 3x Legendary Items, **15,000 XP**, **Stellar Pebble (1)**, **8+ Faction Points
  (3-day expiry)**
- "Faction Points will scale as the map ages."

**List of all Challenges (21, in full as on the page):**
| Challenge Name | Description |
|---|---|
| Most Bosses Killed | Land in the top 5 when defeating a boss. |
| Most Coinflips Won | Win as many /coinflip matches as possible! |
| Most Enchant Books Opened | Open as many custom enchantment books as you can. |
| Most /end Envoys Broken | Open /end envoys — use left-click or long-hold to break the chests. |
| Most End Monsters Killed | Kill end monsters in the /end dimension. |
| Most Envoys Broken | Open envoys — use left-click or long-hold to break the chests. |
| Most Items Bought on /bah | Buy as many items from /bah as possible! |
| Most Money Spent on /bah | Spend as much money on /bah as possible to win the bid! |
| Most /lms Envoys Broken | Open /lms envoys — use left-click or long-hold to break the chests. |
| Most Players Knocked in /end | Knock off as many different players into the void in /end as possible! |
| Most Quests Completed | Complete as many daily player quests (see /quests) as possible! |
| Most Stones Tossed in Stellar /well | Toss as many stones in the /well as possible! |
| Most Time Spent as LMS | Stand in the LMS as the first man standing for as long as possible. |
| Most Time Spent in End | Stand in PvP-enabled regions of /end for as long as possible! |
| Most Time Spent in Warzone | Stand in the Warzone for as long as possible! |
| Most Titan Attributes Levelled | Level-up as many Titan Attributes as possible! |
| Most Player Heads Collected | Collect player heads by killing players with Headless enchantment or the likes. |
| Most Unique Player Kills | Kill as many different players as possible! |
| Most XP Spent at Enchanter | Spend as much XP at /enchanter as possible! |

(Note: "Most Bosses Killed" says "Land in the top 5" while the rewards section says top 3
earn rewards — both as written on the page; see §11.)

### 5.2 Quests
- Unlike Challenges, Quests are **player specific tasks** that players can complete to
  earn **Quest Tokens**. Quests are **refreshed every 24 hours** and the number of
  available quests depends on the rank of the player:
  - Trainee → **1 Quest**; Tier 1 → **2**; Tier 2 → **3**; Tier 3 → **4**; Tier 4 → **5**;
    Tier 5 → **6**; Heroic Tier (Tier 5+) → **7**; Interstellar → **8 Quests & Access to
    the Black Market Quest Master**
- To view daily quests, **`/quests`** opens the quest interface which lists all available
  quests and progress. Upon quest completion, claiming quest tokens is "as simple as
  clicking 'Claim Reward'".

### 5.3 Quest Master / Mystery Merchant / Black Market Quest Master
- Quest Tokens can be exchanged at the **Quest Master at `/spawn`** for "all kinds of
  loot and Utility Items". Alternatively run **`/quest shop`** to trade with the Quest Master.
- **Every Saturday**, the Quest Master is replaced with the **"Mystery Merchant"**. The
  Mystery Merchant holds the same inventory as the Quest Master, with the exception of
  **one rare unique item that is randomized each week**.
- **Interstellar** players also have access to the **Black Market Quest Master**, exclusively
  located at **`/warp interstellar`**. This merchant has a **different item offering** than
  the regular Quest Master, and has a **Mystery item that rerolls every hour**.
- The page does **not** list the Quest Master's shop inventory or any token prices —
  recorded as a gap, not invented.

### 5.4 Available Quests — full table (name | description | earned Quest Tokens)
| Name | Description | Tokens |
|---|---|---|
| Coin Flip Scammer I | Win $50,000 from Coin Flip matches | 1 |
| Coin Flip Scammer II | Win $150,000 from Coin Flip matches | 2 |
| Coin Flip Scammer III | Win $300,000 from Coin Flip matches | 3 |
| Coin Flip Scams I | Lose $50,000 from Coin Flip matches | 1 |
| Coin Flip Scams II | Lose $200,000 from Coin Flip matches | 2 |
| Coin Flip Scams III | Lose $350,000 from Coin Flip matches | 3 |
| Coin Flips I | Win 5 Coin Flip matches | 1 |
| Coin Flips II | Win 10 Coin Flip matches | 2 |
| Coin Flips III | Win 15 Coin Flip matches | 3 |
| Definitely AFK | Earn a total of 500,000 EXP from grinding | 3 |
| Envoy Looter I | Loot 15 Envoy Chests in a Day | 1 |
| Envoy Looter II | Loot 30 Envoy Chests in a Day | 2 |
| Envoy Looter III | Loot 50 Envoy Chests in a Day | 3 |
| Envoy Summoner I | Summon 1 envoys | 1 |
| Envoy Summoner II | Summon 2 envoys | 2 |
| Journeyman Alchemist | Make 50 trades with the Alchemist | 2 |
| Legendary Looter | Open 5 Legendary Chests | 3 |
| Master Tinkerer | Tinker 250 items | 3 |
| Might be AFK | Earn a total of 250,000 EXP from grinding | 2 |
| Mob Examiner I | Open 1 Mystery Mob Spawners | 1 |
| Mob Examiner II | Open 3 Mystery Mob Spawners | 2 |
| Nametag Customization | Use an Item Nametag | 1 |
| Novice Tinkerer | Tinker 50 items | 1 |
| Outpost Capturer | Capture an Outpost | 1 |
| Randomization II | Use 10 Randomization Scrolls | 2 |
| Randomization III | Use 20 Randomization Scrolls | 3 |
| Risk-Taker III | Buy 1,000 jackpot tickets | 3 |
| Saver of Worlds | Get top damage on a Yijki World Destroyer | 3 |
| Saving Grace | Break 3 Whitescrolls | 3 |
| Slaughter House I | Kill 5 enemy faction players | 1 |
| Slaughter House II | Kill 10 enemy faction players | 2 |
| Slaughter House III | Kill 25 enemy faction players | 3 |
| Spider Slayer | Get top damage on a Brood Mother | 1 |
| Vote For The Server | Vote for the server, use /vote for help | 1 |
| XP Booster I | Successfully use 1 XP Booster | 1 |
| XP Booster II | Successfully use 2 XP Boosters | 2 |
| XP Booster III | Successfully use 3 XP Boosters | 3 |
| mcMMO Booster I | Successfully use 1 mcMMO Booster | 1 |
| mcMMO Booster II | Successfully use 2 mcMMO Boosters | 2 |
| mcMMO Booster III | Successfully use 3 mcMMO Boosters | 3 |

Gaps in the table as written: there is no "Randomization I", no "Risk-Taker I/II",
no "Envoy Summoner III", no "Journeyman/Novice Alchemist" tier besides Journeyman,
and no "Master Alchemist" quest — the page lists exactly the 40 rows above, with those
numbering gaps. "Each quest rewards Quest Tokens, which can be redeemed in-game."

---

## 6. Milestones

**Source:** https://wiki.cosmicpe.me/wiki/Milestones
Published: 2025-03-30T20:00:54Z.

- "**Milestones** is a time-based progression system. These are unlockable features and
  mechanics that gradually become available as the world ages."
- Unlock times are in **days since world start (SOTW)**. Full tables:

### 6.1 Black Market Auction House
| Milestone | Unlock Time | Description |
|---|---|---|
| /bah (1x Listings) | 7 Days | /bah will list 1 item every 30 minutes. |
| /bah (2x Listings) | 14 Days | Doubles listing capacity in /bah. |
| /bah (3x Listings) | 21 Days | Triples listing capacity in /bah. |

### 6.2 Enchantment Slots
| Milestone | Unlock Time | Description |
|---|---|---|
| 7 Enchant Limit | 0 Days | Base enchant limit for gear. |
| 8 Enchant Limit | 1 Day | Can use up to 8 enchants. |
| 9 Enchant Limit | 2 Days | Can use up to 9 enchants. |
| 10 Enchant Limit | 3 Days | Can use up to 10 enchants. |
| 11 Enchant Limit | 4 Days | Can use up to 11 enchants. |
| 12 Enchant Limit | 5 Days | Can use up to 12 enchants. |
| 13 Enchant Limit | 6 Days | Can use up to 13 enchant. [sic — singular "enchant" on the page] |
| 15 Enchant Limit | 7 Days | Can use up to 15 enchants. |
| No Enchant Limit | 8 Days | Removes enchant limits altogether. |

Note: the sequence jumps 13 → 15; **no 14-enchant limit milestone is listed**.

### 6.3 Masks
| Milestone | Unlock Time | Description |
|---|---|---|
| Double Masks | 3 Days | Enables useage of double masks. [sic] |
| Triple Masks | 5 Days | Enables useage of triple masks. |
| Quad Masks | 7 Days | Enables useage of quad masks. |
| Penta Masks | 10 Days | Enables useage of penta masks. |

### 6.4 Sockets & Titan Attributes
| Milestone | Unlock Time | Description |
|---|---|---|
| Single Armor Sockets | 5 Days | Allows use of Amulets, Backpacks and Belts. |
| Double Armor Sockets | 10 Days | Allows use of double Amulets, Backpacks and Belts. |
| Titan Attributes | 7 Days | Enables Titan Attributes. |

### 6.5 Kits
| Milestone | Unlock Time | Description |
|---|---|---|
| /gkits | 0 Days | /gkits are accessible from SOTW. |
| /vkits | 3 Days | /vkit becomes available. |
| /mkits | 7 Days | /mkit becomes available. |
| /ckits | 10 Days | /ckit becomes available. |

### 6.6 Other Unlocks
| Milestone | Unlock Time | Description |
|---|---|---|
| /coinflip | 5 Days | Enables `/cf`. |
| /disguises | 1 Day | Unlocks `/disguise`. |
| /warp End | 3 Days | Access to the End dimension. |
| Heroic Armor | 5 Days | Heroic Armor is enabled. |
| Heroic Envoy Boss | 12 Days | Heroic Envoy Boss will spawn at LMS every $x$ hours. [$x$ is literally "$x$" on the page — the hour interval is NOT given.] |
| Heroic Envoys | 21 Days | Enables heroic envoys. |
| Heroic Pets | 7 Days | Heroic pets become usable. |
| Holy Water | 7 Days | Holy Water becomes available. |
| Holy White Scroll | 7 Days | Holy White Scrolls enabled. |
| Stellar /well | 7 Days | Access to the Stellar `/well`. |

---

## 7. Kits

**Source:** https://wiki.cosmicpe.me/wiki/Kits
Published (wiki fetch): 2026-12-11T12:12:03Z.

### 7.1 General rules
- "A **kit** is a bundle of items a player can unlock and redeem periodically.
  **Every kit has a minimum cooldown 24 hours**, and ranges higher for kits with
  higher-valued items."
- 4 kit types, each with their own unique functionality and upgrade potentials:
  **G-Kits, Evolution Kits (V-Kits), Mastery Kits (M-Kits), Custom Kits (C-Kits)**.
- To obtain a kit, a player must first obtain a **G-Kit, V-Kit, M-Kit or C-Kit Gem**.
  The **only exception is a rank kit**, which is unlocked along with the rank itself.
- Gems can be obtained by participating in various **events**, defeating **bosses** and
  **fallen heros**, redeeming **lootboxes**, and other activities.
- The page does **not** list individual kit contents (item-by-item contents per named
  G-Kit/V-Kit) — only the systems, counts and rules below. Recorded as a gap.

### 7.2 Fallen Heros
- G-Kit and V-Kit Gems have a chance to be dropped by **Fallen Heros**. Fallen Heros are
  **player-spawned mini-bosses** that players must battle for a chance to permanently
  unlock a G-Kit or V-Kit.
- G-Kit Fallen Heroes usually appear as **"Mystery Fallen Heroes"**, spawning with a
  **random G-Kit loadout** that matches the potential gem drop. They have a **50% chance
  to drop either the gear or the gem**.
- Some Lootboxes contain specific G-Kit Fallen Heroes, which have a **20% chance to drop
  the gem**.
- V-Kit Fallen Heros are **not randomised** and function identically to G-Kit specific
  Fallen Heros.
- Fallen Heros can **only be spawned in the Warzone**, and upon death, items are dropped
  on the ground, meaning that drops **can be stolen by other players**.
- Named Fallen Heroes pictured on the page: **Mystery Fallen Hero, Fallen Hero: Loki,
  Fallen Hero: Phoenix** (see §12.7).

### 7.3 G-Kits
- G-Kits come equipped with various enchantments. **All G-Kits have 3 tiers**; the higher
  the tier, the higher the chance of enchantments being a higher level.
- G-Kit gems can be obtained from various Events, Bosses, Fallen Heros, Lootboxes, and
  other activities.
- Players can use an **Omni Gem** (`/gkit`), or just another G-Kit gem to level up G-Kits.
  "This is the most popular way of levelling up G-Kits."
- **There are 27 G-Kits in total.** (The 27 names are NOT listed on this page.)

### 7.4 Evolution Kits (V-Kits)
- Evolution Kits, more commonly known as **`/vkits`**, progressively improve through usage.
  Each access has a chance to level up the kit, unlocking milestone rewards and enhanced
  equipment. Higher levels yield better loot and abilities.
- **There are 8 V-Kits: Phoenix, Troll, Alchemist, Ogre, Slayer, Judgement, Lucky, Mimic.**
- **All V-Kits have 10 levels.** When redeeming a V-Kit, the chance for it to level up is
  **$(1 - (level/10)) × 100\%$**. This can be permanently increased with the
  **Kit Evolution** faction upgrade.
- The **Evolution Pet** increases the player's lowest unlocked V-Kit by 1, and has a
  maximum of **10% chance to double level up** the lowest V-Kit.
  (Inventory Pets page, §8, says the Evolution pet: "Increases level of lowest /vkit by 1
  and a 1% chance to double level up" — see contradiction §11.4.)
- Alternatively, players can use an **Omni Gem** (`/vkit`), or just another V-Kit gem to
  level up V-Kits. "This is the most popular way of levelling up V-Kits."

### 7.5 Mastery Kits (M-Kits)
- Mastery Kits, more often known as **`/mkits`**, are highly coveted kits that feature
  **mastery enchants**. Like all non-rank kits, a Mastery Kit gem is needed to unlock a M-Kit.
- Mastery Kit gems function differently to G-Kit and V-Kit gems. **Each M-Kit Gem requires
  certain G-Kits to be unlocked and levelled to tier 3 in order to be redeemed.**
- **Upon redeeming a M-Kit gem, access to the required G-Kits is lost.**
- M-Kit equipment appears as heroic, is color-coded, similar to armor sets, and is
  **stronger than diamond, but is ≈50% weaker than heroic armor**.
- M-Kit Limitations:
  - Enchantment books can only be applied to M-Kit items provided that the books have a
    **Mastery Shard** equipped. Mastery Shards are obtained by **tinkering M-Kit equipment**.
  - **ALL M-Kits have a 1 week cooldown.**
  - M-Kit equipment is **not compatible with ALL Black Scrolls**.
  - **Holy White Scrolls are NOT compatible** with M-Kit equipment.
- Named M-Kits on the page (3 — the page does not say whether these are all of them):
  - **Ghost** (Ghost Blaze Rod) — *"The armor of an eternal entity known only as the
    Ghost. It will haunt you until you meet your inevitable fate."* Comes with the
    **Ghost Mask**. Possible Mastery Enchants: **Mark of the Beast, Poltergeist, Horrify,
    Feign Death**.
  - **Necromancer** (Necromancer Blaze Rod) — *"The cursed robes of the universally
    feared puppeteer of the undead, the Necromancer. Death is no longer your enemy."*
    Comes with the **Necromancer Mask**. Possible Mastery Enchants: **Mortal Coil,
    Soul Siphon, Demonic Gateway, Rot and Decay**.
  - **Death Knight** (Death Knight Cyan Dye) — *"The cursed runeforged set of armor
    created for the Death Knight, a master in both melee combat and the use of offensive
    dark magic. How can you kill what is already dead?"* Comes with the **Death Knight
    Mask**. Possible Mastery Enchants: **Chain Lifesteal, Death Pact, Tombstone, Permafrost**.
  - "All mastery enchants can be viewed here." (link target not returned in fetch text.)

### 7.6 Custom Kits (C-Kits)
- Custom Kits, more commonly known as **`/ckits`**, can be upgraded and customised to the
  player's liking. C-Kits can be unlocked using a **Custom Kit Unlock** (disc icon).
- **There are two `/ckits`: Warlord, Mutant.**
- C-Kits are upgraded with a **Custom Kit Upgrade** (Flint icon). Mutant and Warlord both
  have their own upgrade categories and maximum amount of upgrade slots, however, **all
  upgrade slots can be used freely**.
- C-Kit upgrades can be **reset to zero** by using a **Custom Kit Wipe** (Paper icon).
  Custom Kit Upgrades (Flint) are **not refunded** upon use.
- **`/ckit preview <ckit>`** shows one set option for each upgrade category and also
  randomises the tier of that category.
- **Warlord** — *"A versatile kit optimized for your gameplay that only the best
  Cosmonaults in the galaxy can fully upgrade."* [sic — "Cosmonaults" on the page]
  - Total Upgrade Slots: **5**; Cooldown: **4 Days**
  - Upgrade Categories: Custom Enchantments — Better Custom Enchants; Armor Set Crystals —
    Better Armor Set Crystals; Item Mods — Better Item Mods
- **Mutant** — *"A renegade mutant armor set crafted to the expertise of the sensei."*
  The **Mutant Armor Set is exclusive to the Mutant `/ckit`**.
  - Total Upgrade Slots: **10**; Cooldown: **4 Days**
  - Upgrade Categories: Outgoing Damage — Increase Outgoing Damage; Incoming Damage —
    Decrease Incoming Damage; Scorched Ripple Ability — Increased proc chance of Scorched
    Ripple (cannot be upgraded with the Lingering TNT ability); Lingering TNT Ability —
    Increased proc chance of Lingering TNT (cannot be upgraded with the Scorched Ripple
    ability)
  - Mutant Limitations:
    - Mutant `/ckit` can only be upgraded **1x every 24 hours**.
    - Wearing a Mutant set with **mismatching abilities** will result in **neither of the
      abilities proc'ing**.
    - Wearing a Mutant set with **mismatching outgoing/incoming damage upgrades** will use
      the **lowest value** for each damage bonus.
    - Mutant items **cannot be used with Omni Crystals**.

---

## 8. Inventory Pets

**Source:** https://wiki.cosmicpe.me/wiki/Inventory_Pets
Published: 2025-08-16T09:25:03Z. (Search-index copy: oldid=3531, "Last Updated: 586 days ago".)

### 8.1 What pets are / levelling
- "Inventory Pets, aka 'Pets', are items essential to PvP and **G-Set Creation**. Pets are
  living creatures that exist in your inventory and give you amazing special effects,
  drops, buffs, utilities, and defences in exchange for care and feeding."
- "Inventory pets are similar to trinkets in the sense of they have buffs which you can
  use on right-click." (search-index copy)
- To come under the effect of a Pet, **simply right-click the pet in hand**. Each pet gains
  a unique amount of experience upon use, depending on its individual mechanics and
  attributes. Each pet also has a different max level.
- **Rare Candy:** a rare candy can be used to add **+1 to the level of a Pet**. **Only one
  rare candy can be applied per pet every 24 hours.**
- The page gives **no XP-per-use numbers, no per-level scaling tables, and no cooldown
  durations per pet** — only max levels and ability text below. Recorded as a gap.
- No pet icons/images were returned in the fetched text for this page (see §12.8).

### 8.2 Available Inventory Pets — full table (38 pets as counted on the page)
| Name — Max level | Ability (verbatim, as fetched) |
|---|---|
| Abominable Snowman — 3 | [Polymorph] target player, transforming them into a harmless, immobile snowman for 14s. Any melee damage dealt to them will break the spell. |
| Aether Fairy — 5 | Gives caster Aether Fairy buff for 30s. decreasing incoming damage by 5%. Does not stack. |
| Alchemist — 10 | Spawns up to 3x items from the Alchemist /vkit (LVL: 1) loot table |
| Anti Teleblock — 10 | Removes [Teleblock] |
| Arcane Creeper — 5 | Spawn an Arcane Creeper. A specialty creeper that deletes all: Enchantment Tables, Daylight Sensors, Stairs, Slabs |
| Banner — 10 | Spawn, Place /f banner at current location. (no soul cost) |
| Banshee — 10 | Activates [RKO]: 1.5x DMG to all players (8s); Immune to Freezes (8s); Gears V (8s); AoE (8x8) Silence IV (8s); Negates enemy Phoenix (5s); Negates enemy Holy White Scrolls (5s) |
| Blackscroll — 10 | Increase the % success rate of enchantment books generated by the next blackscroll or heroic blackscroll you use by 1% |
| Blacksmith — 10 | Fixes all of your active equipment. |
| Bless — 5 | Instant /bless |
| Bloodhound — 6 | Affects target player with [Tag]: Auto-/f focus target player; Anti-Bless Slowness I (10s); Silence target player (10s); 1.5x DMG to target player for (10s); Target visible on /near for (30s); Target cannot use Titan Pet for (10s) |
| Crystal Golem — 10 | Increase the % application chance of the next Armor Set Crystal you attempt to apply by 0.5% |
| Cursed Block — 3 | All blocks in a 3x3 area become "Cursed" for 10s, removing enemy's Jump Boost and Speed, and increasing your outgoing damage by +10% when enemies are standing on any of them. |
| Demonic Impling — 5 | Gives caster Demonic Impling buff for 30s. increasing outgoing damage by 5%. Does not stack. |
| Enchanter — 10 | Increase the % success rate of the next enchantment book you attempt to apply by 1% |
| Evolution — 10 | Increases level of lowest /vkit by 1 and a 1% chance to double level up. |
| Exploding Turkey — 5 | Shoots an Explosive Turkey that will detonate upon contact, applying Knockback I and a Freeze (2s) to enemies within a 3x3 radius of the explosion. |
| Feign Death — 4 | Fake your own death. [Feign Death] |
| Fiery Spirit — 4 | Reduces any active Silence/Blackout effect's duration by 4s. |
| Gaia — 4 | Call upon the wrath of Nature. [Nature Wrath I] (50% Duration) |
| Jailbreak — 5 | Spawns 1x Arcane TNT in a random 3x3 radius around the caster. Arcane TNT deletes all: Enchantment Tables, Daylight Sensors, Stairs, Slabs |
| Lava Elemental — 10 | Fills up to 32x empty buckets in your inventory into lava! + Adds 25x Fat Bucket charges to all Fat Buckets! |
| Loyal Goblin — 3 | Removes any active Soul Tether effect. |
| Raid Creeper — 5 | Spawn a Raid Creeper (Lucky + Tactical) (100% Spawner Drop Rate) |
| Sell Bot — 3 | Automatically /sell all items you pickup for the next 1m! |
| Shackled Golem — 4 | Immune to (almost) all knockback for 11s. |
| Skrrt — 5 | Activates [Skrrt]: Freezes enemy players within 16x16 for (2s); Disables /fly, combat tags enemy players within 16x16; Apply Gears V for (2s); Invulnerable for (2s); Cannot attack for (2s) |
| Smite — 5 | Casts a powerful /smite at the target entity. If affecting a player, they will also be frozen in place for 1.25s. |
| Stitches — 4 | Silence nearby enemy pets, preventing any enemy player from using pets in a 8x8 radius for 22s. |
| Tesla — 10 | Removes all soul costs from any action for 5s. |
| Titan — 5 | Activates [Unbreakable]: Immune to Freezes (10s); Immune to Teleblock (10s); -50% Incoming DMG (10s); 1.25x DMG to all players (10s); Gears IV (20s); Shockwave II effect; Clears all Freezes; Automatic /fix all |
| Vile Creeper — 5 | Spawn a Vile Creeper. Corrupts the area it explodes in, applying [Rot and Decay V] for a 5 second duration. |
| Warlock — 6 | Call upon the evil forces of [Demonic Gateway I] |
| Water Elemental — 10 | [Fills up to 32x?] empty buckets in your inventory into water! [Page text as fetched: "empty buckets in your inventory into water!" — the leading quantity is missing in the fetch; Lava Elemental above says "up to 32x". Recorded exactly as fetched.] |
| Witcher Pet — 5 | Activates [WITCHER]: Immune to (almost) all Knockback (10s); Teleblocks enemies in a 8x8 radius (10s); Freezes enemies in a 8x8 radius (1s); Negates enemy Ragdoll in a 8x8 radius (5s); Silences enemy Soul Enchants in a 8x8 radius (5s) |
| World Destroyer — 6 | Summon the power of Yijki's [Dimensional Cage] ability (3s). |
| XP Booster — 10 | Gain a 1.425x Vanilla XP increase for 5m! |
| Yijki Controller — 5 | Randomizes the current ability + weakness of any Yijki Boss nearby. |

Notes on the table as fetched: the page's own table header repeats at the bottom
("| Name | Ability |" appears again after Yijki Controller). No "Heroic" pet tier is
distinguished in this table, although Milestones (§6.6) says "Heroic pets become usable"
at 7 days and the changelog (see §11) mentions heroic pets / pet eggs as loot.
"Heroic" in pet names on this page: none — the Blackscroll pet mentions "heroic
blackscroll" only as an item it buffs.


---

## 9. NPCs

### 9.1 Ragkii

**Source:** https://wiki.cosmicpe.me/wiki/Ragkii
Published (wiki fetch): 2026-12-11T12:09:52Z.

Infobox (verbatim):
| Field | Value |
|---|---|
| Name | Ragkii, the Floor Conqueror |
| Location | Spawn |
| Behavior | Passive |
| Occupation | Sweeper |
| Accessibility | Not applicable |

- "**Ragkii, the Floor Conqueror**, or simply **Ragkii**, is a robot who sweeps the floor
  surrounding the drop point at spawn. He appears tired occasionally and takes breaks
  from time to time, but remains committed to his craft. Ragkii holds a broom in his hand
  at all times, except when he is taking a break."
- **No shop, no trades, no commands, no costs, no rewards.** Ragkii is a flavour/ambient
  NPC only, as far as this page states. (Do not invent a Ragkii quest or shop.)
- Gallery (4 images, §12.9): sweeping (×2 angles), appearing tired, taking an evening break.
- Trivia: "Ragkii was added during **Monster Planet (Map #2)** which took place during
  **Halloween**, which is where the robot gets its **orange and black suit colors** from."
- Timeline: **2024-11-07** — "Bug fix: Sweeper would sometimes fall from the spaceship
  into the warzone".
- Older revisions / changelog refer to Ragkii as "Sweeper" (e.g. changelog 2024-11-07:
  "Bug fix: Sweeper would sometimes fall from the spaceship into the warzone").

### 9.2 Alchemist — DUPLICATE / REDIRECT confirmed

**Sources:**
- https://wiki.cosmicpe.me/wiki/Alchemist — **"(Redirected from Alchemist)"**
- https://wiki.cosmicpe.me/wiki/Cosmic_Alchemist — the canonical page

Both URLs return the **identical** page, titled **"Cosmic Alchemist"**.
Published (wiki fetch): 2026-12-11T11:26:34Z (both URLs).

Infobox (verbatim):
| Field | Value |
|---|---|
| Name | Cosmic Alchemist |
| Location | Spawn, `/alchemist` |
| Behavior | Passive |
| Occupation | Trader |
| Accessibility | Everyone |

- "The **Cosmic Alchemist** or the **Alchemist** is a non-player character (NPC) who
  resides at **`/spawn`**. In exchange for XP, he offers to combine enchanted books to
  upgrade their level, and combine magic dusts to upgrade their tier. The Alchemist is
  also accessible outside of spawn (remotely) by executing the **`/alchemist`** command."

**Trade Offers — books:**
- Trading with the Alchemist **costs XP**.
- **Two custom enchanted books of the same enchantment and level** can be combined to
  yield a book of the same enchantment with a **+1 level**.
- **Books at maximum level** of the enchantment **cannot be combined**.
- **Only primary-tier books may be combined**, however this restriction can be lifted by
  applying an **alchemy shard** onto the two books.
- (Primary tiers per the Enchanting page, §10.1: Simple, Unique, Elite, Ultimate,
  Legendary. Special tiers Soul/Heroic/Mastery are therefore excluded unless alchemy-sharded.)

**Trade Offers — magic dusts:**
- **Magic Dust of the same tier** can be traded to form a magic dust of the **next higher tier**.
- **Only magic dusts of primary tiers (excluding the Legendary tier) may be combined.**
  (Legendary dust therefore cannot be combined upward — there is no tier above it.)

**Trade Evaluation — books (exact formulas as on the page):**
- New success rate: **S′ = (S1 + S2) × 0.25** — 25% of the sum of success rates of both books.
- New destroy rate: **D′ = [(D1 + D2) × 0.25] + max(D1, D2)** — 25% of the sum of destroy
  rates, plus an added penalty of the maximum of the two destroy rates.
- XP cost, by enchantment rarity (tier T) and level (L):
  - Simple: **XP = 286 + 26(L − 2)**
  - Unique: **XP = 572 + 26(L − 2)**
  - Elite: **XP = 1,912 + 26(L − 2)**
  - Ultimate: **XP = 2,580 + 26(L − 2)**
  - Otherwise (i.e. Legendary, and any other tier the formula's "otherwise" catches):
    **XP = 30,000 + 1,912(L − 2)**
  - Worked examples (computed from the formulas, not on the page — arithmetic only):
    Simple L2 = 286 XP; Simple L3 = 312 XP; Unique L2 = 572 XP; Elite L2 = 1,912 XP;
    Ultimate L2 = 2,580 XP; Legendary/other L2 = 30,000 XP, L3 = 31,912 XP.

**Trade Evaluation — magic dusts (exact formulas as on the page):**
- New rate: **R′ = the mean success rate of the two dusts.**
- XP cost, by R′ and the new enchantment tier (T′):
  - T′ = Unique: **XP = R′ × 130**
  - T′ = Elite: **XP = R′ × 406**
  - T′ = Ultimate: **XP = round(R′ × 812.5)**
  - T′ = Legendary: **XP = round(R′ × 4,062.5)**
  - (No formula is given for T′ = Simple — a Simple dust cannot be the *result* of
    combining two same-tier dusts upward, since it is the lowest tier. Recorded as-is.)

- Gallery: 1 image — "Trade Window" GUI screenshot (§12.10).

### 9.3 Enchanter — DUPLICATE / REDIRECT confirmed

**Sources:**
- https://wiki.cosmicpe.me/wiki/Enchanter — **"(Redirected from Enchanter)"**
- https://wiki.cosmicpe.me/wiki/Cosmic_Enchanter — the canonical page

**The `Enchanter` URL was opened successfully and returned the full "Cosmic Enchanter"
page.** The `Cosmic_Enchanter` URL itself was **NOT opened** — its open attempt hit
HTTP 429 and was not retried (§13). The two titles are therefore *presumed* the same
page (redirect pattern matches Alchemist exactly), but the canonical-URL fetch was not
completed — that is a stated gap, not a verified duplicate.
Published (wiki fetch, via Enchanter URL): 2026-12-11T11:08:15Z.

Infobox (verbatim):
| Field | Value |
|---|---|
| Name | Cosmic Enchanter |
| Location | Spawn, `/enchanter` |
| Behavior | Passive |
| Occupation | Trader |
| Accessibility | Everyone |

- "The **Cosmic Enchanter** or the **Enchanter** is a non-player character (NPC) who
  resides at **`/spawn`**. He offers **Simple, Unique, Elite, Ultimate, and Legendary**
  custom enchantment books in exchange for player XP. The Enchanter is also accessible
  outside of spawn (remotely) by executing the **`/enchanter`** command."

**Trade Offers — exact price table (XP per book):**
- Players can exchange XP for enchantment books in increments of **1x, 8x, and 16x**.
- "The item will drop on ground when there is insufficient space in player inventory."
- No discount for bulk: 8x and 16x prices are exact multiples of the 1x price.

| Item | 1x | 8x | 16x |
|---|---|---|---|
| Simple Enchantment Book | 400 EXP | 3,200 EXP | 6,400 EXP |
| Unique Enchantment Book | 800 EXP | 6,400 EXP | 12,800 EXP |
| Elite Enchantment Book | 2,500 EXP | 20,000 EXP | 40,000 EXP |
| Ultimate Enchantment Book | 5,000 EXP | 40,000 EXP | 80,000 EXP |
| Legendary Enchantment Book | 25,000 EXP | 200,000 EXP | 400,000 EXP |

- Gallery: 1 image — "Trade Window" GUI screenshot (§12.11).
- Timeline: **2020-07-31** — "/enchanter Improvement: Enchant GUI has been improved.
  You can now purchase larger stacks of books!"

### 9.4 Tinkerer / Cosmic Tinkerer — NOT OPENED (gap)

- `https://wiki.cosmicpe.me/wiki/Tinkerer` and
  `https://wiki.cosmicpe.me/wiki/Cosmic_Tinkerer` were **both NOT opened**: each
  `browser.open` attempt returned HTTP 429 and, per the runtime instruction, was NOT
  retried. **No Tinkerer page text, prices, rates or images are in this file.**
- Whether `Tinkerer` is a redirect of `Cosmic_Tinkerer` (as with Alchemist/Enchanter)
  is **unverified** — do not assume it.
- What other pages already read say about the Tinkerer (only these fragments; NOT a
  substitute for the Tinkerer page):
  - Getting Started (§1.2): the Tinkerer is an NPC in the spawn spaceship, alongside
    the Enchanter.
  - Enchanting (search snippet, §10.1): "If a book has unviable success or destroy rates,
    players may choose to trade it with the Tinkerer in exchange for **secret dust**."
  - Quests (§5.4): **Novice Tinkerer** — Tinker 50 items (1 Quest Token);
    **Master Tinkerer** — Tinker 250 items (3 Quest Tokens).
  - Kits (§7.5): **Mastery Shards are obtained by tinkering M-Kit equipment**;
    tinkering Mastery Shards gives Anti M-Kit Crystals (changelog, §11).
  - Changelog file (`docs/ALL-CHANGELOGS-2026-12-11.md`, already compiled — not re-done):
    2025-08-05 "Removed the ability to /tinker armor set pieces into single crystals";
    2025-02-07 "Tinkerer: Re-introduced ability to tinker armor set pieces for 20%
    armor crystals"; 2024-11-14 "/tinkerer menu is now reusable — it does not close
    after completing a trade"; 2026-03-28 "Outpost (Vanilla) gave 3x XP from /tinkerer
    instead of 2x" (bug; correct value 2x).
  - The Tinkerer's command is referenced as **`/tinkerer`** in the changelog; the NPC's
    own page (unread) would confirm location / remote access / full trade table.

---

## 10. Extra progression pages found by `site:wiki.cosmicpe.me` search

Searches run: `site:wiki.cosmicpe.me Getting Started`, `Player Ranks`,
`Quests Challenges Milestones`, `Inventory Pets Ragkii`, `Alchemist Enchanter Tinkerer`,
`Guide Glossary Milestones Kits`, `"Cosmic Alchemist" OR "Cosmic Enchanter" OR "Cosmic Tinkerer"`,
`Bounties Collections mcMMO Soul Gems XP`, `G-Kits V-Kits M-Kits C-Kits rank kits`,
`"Quest Master" shop tokens Utility Items`.
Findings:

### 10.1 Enchanting — directly relevant, read only via search snippets (NOT fully opened)
- **Source (search result only):** https://wiki.cosmicpe.me/wiki/Enchanting
  (oldid=1789 / 2002 in search results). Full page NOT opened; the facts below are
  from search snippets only, and the page's full enchantment table (100+ rows) and its
  images were NOT captured. Flagged for a follow-up read.
- "Enchanting is a method to upgrade weapons and armorpieces."
- CosmicPE features both traditional vanilla enchantments and custom enchantments.
  Enchantment tables can be used to obtain and apply vanilla enchantments.
- Custom enchantments can be applied only by obtaining custom enchanted books.
  Custom enchantments are categorized into tiers (or rarity). **5 primary tiers —
  Simple, Unique, Elite, Ultimate, and Legendary — and 3 special tiers — Soul, Heroic,
  and Mastery.**
- "The primary way to gather custom enchantments is by obtaining enchantment books
  from the Enchanter. Right-clicking redeems the enchantment book and gives a
  randomized enchanted book for the tier with a random level, success rate, and
  destroy rate."
- "In the event an item having masks or item mods attached is destroyed, they will be
  retained and given back to player in their `/collect` inventory."
- "Special-tier enchantment books can be obtained by participating in events. Events
  also reward players with pre-enchanted weapons and armorpieces, magic dusts,
  alchemy shards, and randomization scrolls."
- "Enchantments on an item can be upgraded by applying an enchantment book with an
  enchantment with a superior level. Applying a heroic enchantment onto an item removes
  the respective primary-tier enchantment from the item."
- Utility items (from search snippet): **Alchemy Shard** — "Applying this shard onto a
  special-tier enchanted book allows the Alchemist to combine books."; **Transmog Scroll**
  — "Organizes enchantments by rarity and adds a lore count (e.g. `[12]`) to item name."
- Soul enchantments: two snippet wordings exist — "Soul enchantments cost souls for
  their applicability. Players will need enough soul gems in their inventory for the
  enchantment to process." vs "Soul enchantments are applicable right away, but cost
  souls for their activation." (see §11.5). Soul enchant example: **Soul Master** —
  "Soul Enchants deal +(2 × level)% Outgoing Damage but cost +(10 × level)% more souls."
  **Soul Hardened** — "Up to 50% chance to block enemy soul trap, armor takes less
  durability damage."
- mcMMO-linked enchants (examples from snippets): **Nimble** — "Increases mcMMO XP
  gained in Acrobatics while equipped." (Unique, 5, Boots); **Skilling** — "Increases
  mcMMO XP gained in all GATHERING skills while equipped." (Unique, 10, Weapon and Tool);
  **Training** — "Increases mcMMO XP gained in all COMBAT skills while equipped.";
  **Skill Swipe** — "A chance to steal some of your enemy's EXP every time you damage
  them." (Unique, 5, Sword).

### 10.2 No dedicated pages found for these (search returned no standalone page)
- **Bounties** — no standalone wiki page found by search. (Changelog 2021-04-13 notes
  "Added ability to place bounties on offline players" — that is the only bounty fact
  found; no bounty costs/rewards page exists on the wiki as searched.)
- **Collections** — no standalone "Collections" page found. (The word appears only in
  passing, e.g. collection chests in changelog entries.)
- **mcMMO (standalone page)** — no dedicated mcMMO page found. mcMMO appears only as:
  rank multipliers (§4), mcMMO Credit Notes in `/reclaim` (§4), mcMMO Booster quests
  (§5.4), mcMMO XP enchants (§10.1), and Outpost XP/mcMMO multipliers (changelog).
  No skill list, XP curve, or level caps were found on the wiki.
- **Soul Gems (standalone page)** — no dedicated page found. Soul Gems appear only as
  the currency for Soul enchantments (§10.1) and in changelog 2024-12-12 ("moving gems
  outside hotbar will not disable soul mode").
- **Solo progression** — no page of that name found.
- **Ranks/perks (beyond Player Ranks)** — no separate page; `/perks` command is noted
  in changelog 2024-12-12 ("/perks: added command to list your unlocked (and locked)
  rank perks").

### 10.3 Other pages that surfaced and are progression-adjacent (not fully read)
- **Outpost** — search snippets show Outpost maps ranked by difficulty (Trainee easiest,
  Vanilla hardest), rewards including XP/mcMMO multipliers, $25,000 /f money per 5m
  (Trainee), **200% Tinkerer XP Payout** (Vanilla, per snippet; changelog says the
  correct Vanilla value is 2x — consistent), +10% Soul Enchant Damage (Hero),
  7.5% chance to bypass Heroic Armor defensive buffs (Trainee). Not fully read; its
  full reward/limitation tables are a follow-up.
- **Utility Items** — linked from Quests & Challenges ("loot and Utility Items") and
  from Kits (Omni Gem). Not fully read; no token-price list captured.
- **Events / Bosses** — linked from Kits as gem sources. Not read (outside this file's
  page list, except as cited).
- **Changelog** — already compiled separately in
  `docs/ALL-CHANGELOGS-2026-12-11.md`; not re-done here. Changelog facts are cited
  in §11 only where they contradict or supplement the pages above.
- **Special:AncientPages** — confirms page creation dates: Cosmic Enchanter
  (00:44, 2 March 2025), Cosmic Tinkerer (11:28, 17 March 2025), Cosmic Alchemist
  (11:28, 17 March 2025), Inventory Pets (09:25, 16 August 2025), Ragkii
  (18:30, 17 August 2025). Enchanting's newest page version is dated 07:45,
  10 March 2026 in that list.

---

## 11. Contradictions — wiki-vs-wiki and wiki-vs-changelog

Recorded BOTH sides with sources. Nothing below was silently resolved.
Changelog citations are to `docs/ALL-CHANGELOGS-2026-12-11.md` (already compiled
2026-12-11 from the public wiki; not re-read in full for this file — the relevant
lines were grepped: see report).

### 11.1 Stellar Well milestone: 7 days (Milestones page) vs 8 days (changelog)
- **Milestones page** (§6.6): "Stellar /well — 7 Days — Access to the Stellar /well."
  Source: https://wiki.cosmicpe.me/wiki/Milestones
- **Changelog 2024-11-07:** "Milestone: Brought stellar-well requirement down to 8 days."
  Source: `docs/ALL-CHANGELOGS-2026-12-11.md` (§2024-11-07).
- Both cannot be the current value unless the requirement was lowered again from 8 to
  7 after 2024-11-07 with no changelog entry captured. Flagged, not resolved.

### 11.2 Interstellar daily quests: 8 (Quests/Player Ranks pages) vs 7 (changelog 2020-07-31)
- **Quests & Challenges** (§5.2) and **Player Ranks** (§4.9): Interstellar → **8 Quests**
  & Access to the Black Market Quest Master.
  Sources: https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges ,
  https://wiki.cosmicpe.me/wiki/Player_Ranks
- **Changelog 2020-07-31** (Interstellar buff): "**7x Player /quests per day**" and
  "/kit interstellar".
  Source: `docs/ALL-CHANGELOGS-2026-12-11.md` (§2020-07-31).
- Either the count was raised 7 → 8 after 2020, or one source is stale. Flagged.

### 11.3 Crystal Golem pet: 0.5% (Inventory Pets) vs "up to 5%" (changelog)
- **Inventory Pets** (§8.2): "Increase the % application chance of the next Armor Set
  Crystal you attempt to apply by **0.5%**" (Max level: 10).
  Source: https://wiki.cosmicpe.me/wiki/Inventory_Pets
- **Changelog 2021-03-09:** "Added Crystal Golem Inventory Pet: A pet that increases the
  application chance of armor set crystals by **up to 5%**."
  Source: `docs/ALL-CHANGELOGS-2026-12-11.md` (§2021-03-09).
- Reconciliation hypothesis (NOT verified, stated as hypothesis only): 0.5% per level ×
  10 max levels = 5% at max level. The pet page does not state per-level scaling, so
  this remains an apparent contradiction until the pet page or a level table confirms it.

### 11.4 Evolution Pet double-level chance: 1% (Inventory Pets) vs 10% (Kits)
- **Inventory Pets** (§8.2): Evolution — "Increases level of lowest /vkit by 1 and a
  **1% chance to double level up**." Source: https://wiki.cosmicpe.me/wiki/Inventory_Pets
- **Kits** (§7.4): "The Evolution Pet increases the player's lowest unlocked V-Kit by 1,
  and has a maximum of **10% chance to double level up** the lowest V-Kit."
  Source: https://wiki.cosmicpe.me/wiki/Kits
- 1% vs 10% — possibly base 1% scaling to a 10% maximum by pet level, but neither page
  states that scaling. Flagged as a direct wiki-vs-wiki contradiction.

### 11.5 Soul enchantments: "cost souls for applicability" vs "applicable right away, cost souls for activation"
- **Enchanting search snippet (variant A):** "Soul enchantments cost souls for their
  applicability. Players will need enough soul gems in their inventory for the
  enchantment to process."
- **Enchanting search snippet (variant B, different revision):** "Soul enchantments are
  applicable right away, but cost souls for their activation. Players will need enough
  soul gems in their inventory for the enchantment to process."
- Both from https://wiki.cosmicpe.me/wiki/Enchanting (different revisions / crawl dates).
  The practical difference (can you apply the enchant without souls, paying only on
  activation?) is unresolved from snippets; the full page needs reading.

### 11.6 Getting Started — rank-quest route: envoys only vs envoys + LMS
- **Older revisions** (search results, oldid=4284/4286): "Hunting envoys is the quickest
  easiest way to get hold of a rank quest."
- **Current page** (§1.5): "Hunting envoys and **capturing the LMS** is the quickest way
  to get hold of a rank quest."
- Revision change, not a live contradiction — recorded so a reader of an old revision
  is not misled. Source: https://wiki.cosmicpe.me/wiki/Getting_Started (current) vs
  its revision history.

### 11.7 Challenge reward scope: "top 3" vs "top 5" (same page)
- **Quests & Challenges §5.1 rewards:** "the top 3 players per challenge earn special rewards."
- **Same page, challenge list:** "Most Bosses Killed — Land in the **top 5** when defeating
  a boss."
- Source (both): https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges — internal
  inconsistency on the page itself; whether top-5 boss-killers are ranked but only
  top 3 paid is not stated.

### 11.8 /fix all cooldown: stated in changelog, absent on Player Ranks page
- **Player Ranks §4.9:** Interstellar — "Access to /fix all command" — no cooldown given.
  Source: https://wiki.cosmicpe.me/wiki/Player_Ranks
- **Changelog (2020-09-10 section, line ~726 of the compiled file):** "/fix: Interstellar-ranked
  players get access to /fix all (**cooldown: 5 minutes**)."
  Source: `docs/ALL-CHANGELOGS-2026-12-11.md`.
- Not a direct contradiction (absence ≠ denial), but an implementer following only the
  Ranks page would miss the 5-minute cooldown.

### 11.9 Other changelog supplements (not contradictions — values the main pages omit)
- **Kit cooldowns:** Changelog 2023-10-27 — "Kit cooldowns will continue reducing only
  until 24 hours since the player's last login. This applies to ALL kits (/kit, /ckit,
  /gkit, /mkit, and /vkit). Players must regularly join the server (once a day) to
  ensure their kit cooldowns are reducing." The Kits page (§7.1) gives only the 24h
  minimum cooldown, not this login rule.
- **Rare Candy / pet cooldown:** Changelog 2023-10-27 — "Rare Candy activates pet
  cooldown on use." Inventory Pets (§8.1) gives only "one rare candy per pet every
  24 hours".
- **Skrrt pet:** Changelog 2021-05-30 — "Skrrt Pet no longer combat-tags the user.
  Skrrt Pet now has a 5 second global cooldown, similar to Feign Death Pet." The pet
  table (§8.2) lists neither the 5s cooldown nor the no-combat-tag rule.
- **Cursed Block pet:** Changelog 2025-01-19 / 2025-02-13 / 2025-08-05 — the bug "Cursed
  block pet would not give back permanent buffs after 10s" is reported three times
  (recurring / re-reported). Pet duration on the page is 10s (§8.2).
- **Tinkerer / armor crystals:** Changelog 2025-02-07 — "Tinkerer: Re-introduced ability
  to tinker armor set pieces for 20% armor crystals" — vs 2025-08-05 — "Removed the
  ability to /tinker armor set pieces into single crystals". The Tinkerer page itself
  was not read (§9.4), so the current state is unknown from this file.
- **Milestone history (consistent with §6):** Changelog 2024-12-12 — "Milestone: starting
  enchant limit increased to 7. /end milestone unlocked on day 3. Ruins unlocked on
  day 14. Heroic envoys unlocked on day 21." The current Milestones page lists the
  7-limit at 0 days, /warp End at 3 days and Heroic Envoys at 21 days (consistent),
  but **does not list a "ruins" milestone at day 14 at all** — either renamed/removed
  or omitted from the Milestones page.
- **M-Kit armour nerf (changelog only):** 2023-10-27 — M-Kit helmets +2 armor (was +3),
  chestplates +4 (was +8), leggings +3 (was +6), boots +2 (was +3); M-Kits limited
  to "Mark of the Beast" and "Mortal Coil" only on helmets, "Horrify" and "Rot And
  Decay" only on leggings. The Kits page (§7.5) lists broader possible mastery
  enchants per M-Kit (e.g. Ghost: Mark of the Beast, Poltergeist, Horrify, Feign Death
  — without slot restrictions). Slot-restriction vs per-kit list is unresolved.

### 11.10 No other direct contradictions found
- Milestones vs changelog on /end (day 3), heroic envoys (day 21), starting enchant
  limit (7): **consistent**.
- Outpost Tinkerer XP 200% (Outpost snippet) vs changelog correct value 2x: **consistent**.
- Heroic rank perks on Player Ranks vs changelog 2020-07-31 T5+ buff (mcMMO 3x→4x,
  /pv 15→18, /feed a friend, 1.2x vanilla XP multiplier): the 4.0x mcMMO, /pv 1–18 and
  /feed-others match; the **1.2x vanilla XP multiplier is not on the current Ranks
  page** (omission, §11.8-style).

---

## 12. Images — every image on every page read

Rules applied: URL verbatim as returned by the wiki fetch; caption/alt as on the page;
page + section; what the image shows that the text does not. "URL not returned" means
the fetch text referenced an image marker (e.g. `[Image 3]`) but the fetch footnote
did not include its URL — the image is recorded, not guessed.
**No images were downloaded, hotlinked into code, or embedded. Reference list only.**

### 12.1 Getting Started — https://wiki.cosmicpe.me/wiki/Getting_Started
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/3/3c/Getting_started_warzone.png/300px-Getting_started_warzone.png.webp | "A warzone from Demon planet with spaceship (safezone) spawnpoint at the center." — lead image. Shows the warzone terrain with the central spaceship spawn; establishes the spawn is a spaceship in the middle of the warzone, which the text alone does not visualise. |
| Image 1 | https://cdn.wiki.cosmicpe.me/thumb/4/42/Getting_started_configure_your_settings.webp/300px-Getting_started_configure_your_settings.webp | No caption returned. — "Server customization" section. Filename indicates a settings-screen screenshot (Cosmic Settings); the text gives the menu path, the image presumably shows the actual settings UI. Contents not verifiable from the URL alone. |
| Image 2 | https://cdn.wiki.cosmicpe.me/f/f3/WikimediaUI-Error.svg | **BROKEN / placeholder image.** URL is the generic WikimediaUI error SVG, not a real screenshot. Appears in the "Server customization" section (second image slot). Recorded as a broken image link on the live page. |
| Image 3 | URL NOT RETURNED by the fetch (marker `[Image 3]` present in text) | No caption returned. — "Redeeming the starter kit" section. Text adjacent: starter-kit video link https://cdn.wiki.cosmicpe.me/1/1b/Getting_started_starter_kit.mp4 ("Redeeming the starter kit."). The image is presumably a still/thumbnail for that video; URL unknown — re-fetch to recover it hit 429 (§13). |
| Image 4 | URL NOT RETURNED (marker present) | No caption returned. — "Acquire a rank" section. Subject unknown from fetch. |
| Image 5 | URL NOT RETURNED (marker present) | No caption returned. — "Build a faction" section. Subject unknown from fetch. |
| Image 6 | URL NOT RETURNED (marker present) | No caption returned. — "Talk to us" section. Subject unknown from fetch. |
| (video) | https://cdn.wiki.cosmicpe.me/1/1b/Getting_started_starter_kit.mp4 | "Redeeming the starter kit." — video (not a still image) in §1.4. Shows the starter-kit redemption in-game. Listed here because it is the section's visual; it is a video file, not an image. |

### 12.2 Guide — https://wiki.cosmicpe.me/wiki/Guide
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/0/02/Guide_thumb.webp/300px-Guide_thumb.webp | "An admin holding the *Trident of the Deep*." — lead/category thumbnail. Shows an admin character holding the Trident of the Deep item; the only visual on the category page, and the only depiction of that item captured in this file. |

### 12.3 Glossary — https://wiki.cosmicpe.me/wiki/Glossary
- **No images.** None returned in the fetch; no image markers in the text.

### 12.4 Player Ranks — https://wiki.cosmicpe.me/wiki/Player_Ranks
- **No images.** None returned in the fetch; no image markers in the text.
- Note: the page contains one external (non-image) link, https://cosmicpe.me/ (profile
  background setting, §4.7). That is a website link, not an image.

### 12.5 Quests & Challenges — https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/f/f3/WikimediaUI-Error.svg | **BROKEN / placeholder image.** Generic WikimediaUI error SVG. Appears after the challenge list, just before "Some challenges require unlocking specific Milestones…" — i.e. an image that should illustrate challenges/milestones is broken on the live page. |

### 12.6 Milestones — https://wiki.cosmicpe.me/wiki/Milestones
- **No images.** None returned in the fetch; no image markers in the text.

### 12.7 Kits — https://wiki.cosmicpe.me/wiki/Kits
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/7/75/Fallen_hero.jpeg/250px-Fallen_hero.jpeg.webp | "Fallen Hero Mini-Boss" — Fallen Heros section. Shows a Fallen Hero mini-boss in-game (appearance/gear); the text describes them as player-spawned mini-bosses but gives no visual description. |
| Image 1 | https://cdn.wiki.cosmicpe.me/thumb/4/4f/Mystery_fallen_hero.jpeg/299px-Mystery_fallen_hero.jpeg.webp | "Mystery Fallen Hero" — Fallen Heros section. Shows the Mystery variant with a random G-Kit loadout; distinguishes it visually from the named Fallen Heroes below. |
| Image 2 | https://cdn.wiki.cosmicpe.me/thumb/8/8d/Loki_fallen_hero.jpeg/296px-Loki_fallen_hero.jpeg.webp | "Fallen Hero: Loki" — Fallen Heros section. Shows Loki's Fallen Hero loadout/appearance. |
| Image 3 | https://cdn.wiki.cosmicpe.me/thumb/8/87/Phoenix_vkit.jpeg/295px-Phoenix_vkit.jpeg.webp | "Fallen Hero: Phoenix" — Fallen Heros section. Shows the Phoenix V-Kit Fallen Hero; also the visual for the Phoenix V-Kit itself. |
| Image 4 | https://cdn.wiki.cosmicpe.me/thumb/a/a5/Ghost_mkit2.jpeg/300px-Ghost_mkit2.jpeg.webp | "Ghost M-Kit Equipment" — Mastery Kits / Ghost. Shows the Ghost M-Kit armour set (colour/appearance); the text gives only the flavour quote and enchant list, so the image is the sole source for what the set looks like. |
| Image 5 | https://cdn.wiki.cosmicpe.me/thumb/4/40/Necromancer_mkit.jpeg/300px-Necromancer_mkit.jpeg.webp | "Necromancer M-Kit Equipment" — Mastery Kits / Necromancer. Shows the Necromancer set + mask appearance. |
| Image 6 | https://cdn.wiki.cosmicpe.me/thumb/1/14/Deathknight_mkit.jpeg/300px-Deathknight_mkit.jpeg.webp | "Death Knight M-Kit Equipment" — Mastery Kits / Death Knight. Shows the Death Knight set + mask appearance. |
| Image 7 | https://cdn.wiki.cosmicpe.me/thumb/5/58/Mutant.png/300px-Mutant.png.webp | "Mutant /ckit tooltip." — Custom Kits section. Shows the Mutant C-Kit tooltip in-game (item tooltip layout/stats as rendered); the text does not reproduce the tooltip contents. |
| Image 8 | https://cdn.wiki.cosmicpe.me/2/2e/Flint.png | "Flint" (icon) — Custom Kits. The Custom Kit Upgrade item sprite (flint). Small icon; identifies the upgrade item visually. |
| Image 9 | https://cdn.wiki.cosmicpe.me/b/b2/Paper.png | "Paper" (icon) — Custom Kits. The Custom Kit Wipe item sprite (paper). |
| Image 10 | (same Flint file as Image 8 — marker `[Image 10: Flint]` in text; URL https://cdn.wiki.cosmicpe.me/2/2e/Flint.png as returned for the Flint icon) | "Flint" — Custom Kits, second use of the Custom Kit Upgrade icon in the sentence "Custom Kit Upgrades (Flint) are not refunded upon use." Duplicate use of the same sprite. |

### 12.8 Inventory Pets — https://wiki.cosmicpe.me/wiki/Inventory_Pets
- **No images returned in the fetch.** The pet table's icon column rendered empty in
  the fetched text (the first table column is blank for every row). Pet sprites/icons
  therefore were NOT captured for any of the 38 pets — a gap (§13). The table text
  (§8.2) is complete; the visuals are missing.

### 12.9 Ragkii — https://wiki.cosmicpe.me/wiki/Ragkii
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/8/8b/Ragkii.webp/400px-Ragkii.webp | Infobox portrait (no caption). Shows Ragkii the robot in his orange-and-black suit holding his broom — the only source in this file for his appearance; the text says only "robot" + "orange and black suit colors" (in Trivia). |
| Image 1 | https://cdn.wiki.cosmicpe.me/thumb/3/37/Ragkii_Sweeping1.webp/321px-Ragkii_Sweeping1.webp | "Ragkii sweeping the floor" — Gallery. Shows Ragkii sweeping the floor around the spawn drop point, broom in hand. |
| Image 2 | https://cdn.wiki.cosmicpe.me/thumb/8/89/Ragkii_Sweeping2.webp/321px-Ragkii_Sweeping2.webp | "Ragkii sweeping the floor (different angle)" — Gallery. Same activity from a second angle; shows the drop-point area layout. |
| Image 3 | https://cdn.wiki.cosmicpe.me/thumb/f/f3/Ragkii_Tired.webp/321px-Ragkii_Tired.webp | "Ragkii appearing tired" — Gallery. Shows Ragkii's tired pose/state; visual evidence for the text "He appears tired occasionally". |
| Image 4 | https://cdn.wiki.cosmicpe.me/thumb/1/1f/Ragkii_Break.webp/320px-Ragkii_Break.webp | "Ragkii taking an evening break" — Gallery. Shows Ragkii on break (no broom in hand, per the text "holds a broom … except when he is taking a break"). |

### 12.10 Alchemist / Cosmic Alchemist — https://wiki.cosmicpe.me/wiki/Alchemist (= https://wiki.cosmicpe.me/wiki/Cosmic_Alchemist)
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/2/2f/CosmicAlchemist.webp/400px-CosmicAlchemist.webp | Infobox portrait (no caption). Shows the Cosmic Alchemist NPC's appearance at spawn. |
| Image 1 | https://cdn.wiki.cosmicpe.me/thumb/b/b3/AlchemistUI.webp/240px-AlchemistUI.webp | "Trade Window" — Gallery. Screenshot of the Alchemist trade GUI: shows the layout of the book/dust combining interface (slots, buttons) that the text describes only in formulas. Button positions / slot layout are visible only in this image. |
- Both URLs return the same two images (identical page).

### 12.11 Enchanter / Cosmic Enchanter — https://wiki.cosmicpe.me/wiki/Enchanter (Cosmic_Enchanter NOT opened, §13)
| # | URL (verbatim) | Caption / alt — section — what it shows |
|---|---|---|
| Image 0 | https://cdn.wiki.cosmicpe.me/thumb/1/1a/Enchanter.webp/400px-Enchanter.webp | Infobox portrait (no caption). Shows the Cosmic Enchanter NPC's appearance at spawn. |
| Image 1 | https://cdn.wiki.cosmicpe.me/thumb/d/db/EnchanterUI.webp/395px-EnchanterUI.webp | "Trade Window" — Gallery. Screenshot of the Enchanter trade GUI: shows the book offers (Simple/Unique/Elite/Ultimate/Legendary) and the 1x/8x/16x purchase increments as laid out in-game; the text gives the prices, the image gives the layout. |
- Images for the canonical `Cosmic_Enchanter` URL are presumed identical (redirect pattern)
  but were NOT verified, because that URL was not opened (§13).

### 12.12 Tinkerer / Cosmic Tinkerer — NOT OPENED
- No images captured. The Tinkerer NPC portrait and trade-GUI screenshot (if any) are
  unknown — see §9.4 / §13.

### 12.13 Enchanting (search snippets only — NOT fully opened)
- No image URLs captured. The search snippets mention book colour-coding ("custom
  enchanted books color-coded based on their rarity, from simple (top-left) to legendary
  (top-right), followed by soul, heroic, and mastery (bottom)") — i.e. there IS a books
  image on that page — but its URL was not returned by search and the page was not
  opened. Flagged for follow-up.

### 12.14 Image summary counts
| Page | Images returned | Broken / placeholder | URL not returned |
|---|---|---|---|
| Getting Started | 3 (of 7 markers) | 1 (Image 2, WikimediaUI-Error.svg) | 4 (Images 3–6) |
| Guide | 1 | 0 | 0 |
| Glossary | 0 | 0 | 0 |
| Player Ranks | 0 | 0 | 0 |
| Quests & Challenges | 1 | 1 (Image 0, WikimediaUI-Error.svg) | 0 |
| Milestones | 0 | 0 | 0 |
| Kits | 11 markers / 10 distinct files | 0 | 0 |
| Inventory Pets | 0 (icons blank in fetch) | 0 | 38 pet icons not captured |
| Ragkii | 5 | 0 | 0 |
| Alchemist / Cosmic Alchemist | 2 | 0 | 0 |
| Enchanter (via Enchanter URL) | 2 | 0 | 0 |
| Tinkerer / Cosmic Tinkerer | 0 — page not opened | — | all unknown |
| Cosmic Enchanter (canonical URL) | 0 — page not opened | — | presumed same as Enchanter, unverified |
| Enchanting | 0 — page not fully opened | — | at least 1 known (books colour chart), URL unknown |

---

## 13. Pages not opened / stubs / gaps

### 13.1 Pages that could NOT be opened (HTTP 429, not retried per runtime instruction)
| Page | URL attempted | Result |
|---|---|---|
| Cosmic Enchanter | https://wiki.cosmicpe.me/wiki/Cosmic_Enchanter | browser.open → 429, 3 attempts exhausted. Text/images presumed identical to Enchanter (§9.3) but unverified. |
| Tinkerer | https://wiki.cosmicpe.me/wiki/Tinkerer | browser.open → 429, 3 attempts exhausted. No text or images. |
| Cosmic Tinkerer | https://wiki.cosmicpe.me/wiki/Cosmic_Tinkerer | browser.open → 429, 3 attempts exhausted. No text or images. Redirect relationship Tinkerer ↔ Cosmic Tinkerer unverified. |
| Getting Started (re-fetch for images) | https://wiki.cosmicpe.me/wiki/Getting_Started | Re-open for full image list → 429. Original successful fetch stands; Images 3–6 URLs remain unknown (§12.1). |

### 13.2 Duplicates / redirects — verified
- **Getting Started → Getting started:** redirect, same page (§1).
- **Player Ranks → Player ranks:** redirect, same page (§4).
- **Alchemist → Cosmic Alchemist:** redirect, identical page, both URLs opened (§9.2).
- **Enchanter → Cosmic Enchanter:** redirect stated on the Enchanter page ("Redirected
  from Enchanter"); canonical URL not opened, so the duplicate is stated by the page
  itself but not independently verified by fetching the canonical URL (§9.3).

### 13.3 Stubs / empty sections found
- **Guide:** not a stub, but a category index whose 3 member-page names were not
  returned in the fetch (§2).
- **Getting Started §1.7 "Talk to us":** heading present, no contact details returned.
- **Kits:** the 27 G-Kit names are not listed; individual G-Kit/V-Kit contents are not
  listed; the "All mastery enchants can be viewed here" link target was not returned.
- **Quests & Challenges:** Quest Master shop inventory and token prices are not listed.
- **Inventory Pets:** no XP-per-use, per-level scaling, or per-pet cooldown numbers;
  pet icons not captured (§12.8).
- **Milestones:** Heroic Envoy Boss interval is literally "$x$ hours" on the page.

### 13.4 Pages searched for but with no standalone wiki page found
Bounties, Collections, mcMMO (standalone), Soul Gems (standalone), Solo progression —
see §10.2. No dedicated page was found for any of these by `site:wiki.cosmicpe.me`
search; only passing mentions elsewhere.

### 13.5 Follow-up reads recommended (not done here — rate-limit / scope)
1. Tinkerer + Cosmic Tinkerer (full text, prices/rates, images) — highest priority gap.
2. Cosmic Enchanter canonical URL (verify duplicate + images).
3. Enchanting (full page: full enchantment table, book colour-chart image URL, utility items).
4. Getting Started Images 3–6 URLs (single re-fetch after rate-limit cooldown).
5. Inventory Pets pet icons (38 sprites).
6. Guide category member pages (names not returned).
7. Outpost + Utility Items (full reward/price tables) — progression-adjacent.
8. Quest Master shop inventory / token prices (no page found listing them — may not exist on the wiki).

---

*End of file. Sources are the public CosmicPE Wiki pages cited per section, fetched
2026-12-11, plus `site:wiki.cosmicpe.me` search results where a page was not fully
opened (marked as such). Changelog comparisons cite
`~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md` (compiled 2026-12-11,
not re-done here).*
