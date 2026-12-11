# 03 — Economy (CosmicPE Wiki research)

> **Scope:** Public CosmicPE wiki only (`https://wiki.cosmicpe.me/wiki/`), read 2026-12-11.
> **Method:** Starting page `AH & Black AH` was opened in full. `Special:AllPages`
> was opened in full (69 pages, listed in §1). Every other economy topic was then
> searched with `site:wiki.cosmicpe.me` queries; pages were read via the full-page
> open where possible and via search-result text otherwise (see Limitations).
> **Rule applied throughout:** where a number, command, price or rule is not stated
> on the wiki, this file says so — it is NOT invented. Where two wiki sources
> disagree, BOTH values are recorded with their URLs. Where the wiki disagrees
> with `~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md`
> (itself a transcription of wiki Changelog pages), the contradiction is flagged
> in §12 and not resolved silently.
> **Do NOT hotlink or embed any image listed in §13 into code** — reference only.

---

## 1. What the wiki actually has — AllPages inventory

`Special:AllPages` — https://wiki.cosmicpe.me/wiki/Special:AllPages — lists 69 pages
(read 2026-12-11). There is **no separate page** for Shop, Jackpot, Stellar Well,
Coin Flip, Economy, Money, Sell signs, Cosmic Crates, Lootboxes, Vote, Fund, or
Black Market. The full list (verbatim):

AH & Black AH · Alchemist · Arcade · Base Building · Base Building Guide ·
Base Rules · Bosses · Brood Mother · Cannoning · Changelog · Chat & Player
Conduct · Cosmic Alchemist · Cosmic Enchanter · Cosmic Tinkerer · Crystals ·
Custom Armor · Custom Blocks · Enchanter · Enchanting · End · Envoy · Events ·
Faction Rules · Faction Upgrades · Factions Overview · Factions overview ·
G-Set Creation · Gameplay Rules · General Rules · General rules ·
Getting Started · Getting started · Glossary · Guide · Heroic Envoy Boss ·
Inventory Pets · Item Mods · KOTH · King Slime · King of the Hill · Kits ·
LMS · Last Man Standing · Main Page · Masks · Milestones · Monster Spawner ·
Outpost · Plague Bloater · Player Ranks · Player ranks · Quests & Challenges ·
Ragkii · Raiding · Raiding Guide · Raiding Rules · Sandbox · Sandbox2 ·
Sandbox3 · Spawner · Stronghold · Sweeper Bot · The End · Timeless Dragon ·
Tinkerer · Titan Attributes · Undead Assassin · Utility Items ·
Yijki World Destroyer

Pages below that are genuinely economy/trading/currency-relevant and were used
for this file: **AH & Black AH** (fully opened), **Stronghold**, **Milestones**,
**Quests & Challenges**, **Spawner / Monster Spawner**, **Factions Overview**,
**Getting Started**, **Player Ranks**, **Custom Blocks** (via Sandbox template
renders), **The End**, **Enchanting** (Soul Gems / Auto Sell), **Kits**,
**Events**, **Changelog** pages (used only as cross-checks; the changelog
transcription itself lives in `ALL-CHANGELOGS-2026-12-11.md` and was NOT redone).

---

## 2. Auction House (`/ah`)

Source: https://wiki.cosmicpe.me/wiki/AH_%26_Black_AH (fully opened 2026-12-11;
published 2025-03-24T18:16:26Z).

- Definition (wiki spelling preserved): "Aution House, more commonly known as
  `(/ah)`, is acts as a marketplace where players can buy and sell items without
  the need for direct trading. It serves as a central hub for general item
  aquisition, allowing players to list items for sale, browse available listings,
  and purchase items from other players."
- **NOT a bidding auction.** "The Auction House does not operate as a
  traditional bidding-based auction. For a system that supports auctions with
  bids, see Black Auction House."
- Listing: `/ah` opens a GUI with all items available for purchase.
- **Sales fee: charged per listing, rate depends on rank** (see §9 for the
  per-rank rates). **Controlling Infernal Stronghold waives this fee**
  ("No /ah Tax" — Stronghold page, §7).
- **Simultaneous-listing cap: depends on rank** (see §9).
- Sell command: `/ah sell <value>`. Suffixes: `k` = ×1,000; `m` = ×1,000,000;
  `b` = ×1,000,000,000. (Changelog timeline on the same page: "2021-05-09 —
  Bug Fix: /ah sell now supports `k`, `m`, `b` suffixes.")
- **Expiry: each item listed on `/ah` expires after 24 hours.** If unsold, the
  item moves to the player's **collection bin**, accessed at the bottom of the
  `/ah` UI.
- Buying: the `/ah` UI displays all available listings, including item details
  and seller names. `/ah` can be filtered by item type using the controls at
  the bottom of the UI. Items are purchased by simply clicking on an item.
- Category view: changelog (2024-03-25, via `ALL-CHANGELOGS-2026-12-11.md`):
  "`/ah` has a new 'category view' option which better organises items."
- **Not stated on the wiki AH page:** minimum/maximum listing price, whether
  the sales fee is charged at listing time or at sale time, whether the fee is
  refunded on expiry, whether relisting is possible, or the exact fee
  percentages (those live on the Player Ranks page, §9).
- `/ah` is **disabled in the End** (see §10).

### AH timeline (from the AH page itself)

| Date | Entry |
|---|---|
| 2025-02-13 | Loot Tables: Added quad crystals to /bah |
| 2025-02-07 | Loot Tables: Significantly Improved /bah loot |
| 2024-11-14 | /bah: Reduced GUI switching/reopening by reusing same inventory; /bah: Removed ability to place bid using command /bah bid |
| 2021-05-09 | Bug Fix: /ah sell now supports "k", "m", "b" suffixes. |
| 2021-04-13 | /citem, /cbrag, /bah and /jp are now usable in outposts. |
| 2021-04-09 | Coveted items like Admin Weapons, Lootboxes, Penta Masks etc have an increased chance to come up on /bah. |
| 2021-03-26 | Added a wider range of items to the /bah loot table. |
| 2021-02-24 | 3 new Penta-Masks added to /bah. |
| 2020-09-24 | /bah bidding increments were fixed. |

---

## 3. Black Auction House / Black Market Auction House (`/bah`)

Source: https://wiki.cosmicpe.me/wiki/AH_%26_Black_AH (same page as §2).

- "The Black Market Auction House, aka `/bah` is a special auction house that
  generates common, rare and sometimes unobtainable items for players to bid on."
- **Generation: one, two or three items are generated on `/bah` every
  30 minutes, depending on the `/bah` milestone** (see §8: 1 item at 7 days,
  2 items at 14 days, 3 items at 21 days).
- Bidding: players bid by **clicking on the item and placing a bid** in the GUI.
  **The command `/bah bid` was REMOVED 2024-11-14** — command bidding no
  longer exists.
- **Bid increments** (exact table from the wiki):

| Current Bid | Bid Increment |
|---|---|
| Less than **1,000,000** | **100,000** |
| Less than **10,000,000** | **500,000** |
| Less than **20,000,000** | **1,000,000** |
| Less than **50,000,000** | **2,000,000** |
| Less than **100,000,000** | **5,000,000** |
| Less than **250,000,000** | **10,000,000** |
| Less than **500,000,000** | **25,000,000** |
| **500,000,000 or more** | **100,000,000** |

- **NOT stated on the current wiki AH page:** the auction duration and the
  initial bid. The changelog (2020-07-31, via
  `ALL-CHANGELOGS-2026-12-11.md`) states: "Every 30 minutes, a new item will
  be added and **each auction will last for 5 minutes. The initial bid is
  $100,000** and will increase in certain increments. Outbid everyone to win!"
  That 5-minute / $100,000 figure is **changelog-only** — it does not appear on
  the current AH wiki page, so treat it as historical, not as confirmed-current.
- Loot notes from the timeline: quad crystals added to `/bah` 2025-02-13;
  `/bah` loot "Significantly Improved" 2025-02-07; coveted items (Admin
  Weapons, Lootboxes, Penta Masks) have an increased chance to come up on
  `/bah` (2021-04-09).
- `/bah` is usable in outposts (2021-04-13).
- Related: the **Interstellar Black Market** — an NPC in the Interstellar
  Lounge (`/warp interstellar`), accessible to Interstellar-ranked players
  (Player Ranks page, §9). Its inventory/prices are **not documented** on the
  wiki. Changelog 2024-11-14 notes its GUI was also made reusable. There is
  **no dedicated "Black Market" wiki page** — do not confuse the Interstellar
  Blackmarket NPC with `/bah`.

---

## 4. Shop (`/shop`) — NO dedicated page

- **There is no Shop page on the wiki.** Everything below is fragmentary,
  gathered from mentions on other pages and changelog entries.
- `/shop` is a GUI/command shop. Command form: `/shop <item> <amount>`
  (example from changelog: `/shop splash_potion_healing_2 27`, which can be
  shortened with `/cmdalias`, e.g. `/pots`).
- Bulk buying (changelog 2024-11-21): "`/shop`: added ability to purchase
  inventory/stack from command (`/shop tnt inv`, `/shop tnt stack`)."
- **Spawners from `/shop`:** "Most spawners can be bought directly from
  `/shop`, but few spawners are obtainable only through a mystery monster
  spawner. **A mystery spawner costs $3,000,000 in `/shop`** and gives a random
  spawner. However, high-demand spawners are locked behind loot pools."
  (Spawner page — https://wiki.cosmicpe.me/wiki/Spawner)
- **Gen Bucket shop:** `/genbucket /shop` — slabs and ice were added
  (changelog 2024-11-07). No prices on the wiki.
- **Cosmic Barrel** can be purchased in `/shop` (changelog 2023-10-27).
  No price on the wiki.
- **Obsidian** could not be bought from the `/shop` GUI (bug, fixed —
  changelog, undated entry in `ALL-CHANGELOGS-2026-12-11.md`).
- `/shop` was "updated with new blocks" for decoration/crafting variety
  (changelog 2024-03-25). No item list or price list on the wiki.
- **NOT on the wiki anywhere:** a `/shop` price list, sell-price list, or
  full catalogue. **`/shop` sell values are not documented.** `/shop` is
  disabled in the End (§10).
- The **webstore** (`shop.cosmicpe.me`, mentioned in changelog 2021-05-09 for
  a Lootbox) is a real-money store, distinct from in-game `/shop`. Only Tier 2,
  Tier 4 and Tier 5 ranks are obtainable from the webstore (Player Ranks page).

---

## 5. Selling (`/sell`) — NO dedicated page

- **There is no `/sell` page on the wiki.** Fragments only:
- Commands attested on the wiki: `/sell`, `/sell hand`, `/sell all`.
  (`/sell` is listed among commands disabled in the End, §10; `/sell hand` /
  `/sell all` in rank perks, §9.)
- **Rank sell buffs:** Tier 5+ ("T5+"): "**5 pct sell price buff when using
  `/sell hand` or `/sell all**" (changelog 2020-07-31). Player Ranks page:
  "**+5% /sell multiplier**" (listed under Tier 5 perks).
- **Auto Sell enchantment** (Mastery tier, max level 1, Pickaxe):
  "Automatically sells all blocks broken by your pickaxe for /shop value."
  (Enchanting page — https://wiki.cosmicpe.me/wiki/Enchanting)
- **Sell Bot inventory pet** (max level 3): "Automatically /sell all items
  you pickup for the next 1m!" (Custom Blocks / Inventory Pets template data
  as rendered on Sandbox.)
- **40K Gold Chain item mod:** "+2% /sell prices."
- **Frozen Stronghold:** "Higher /sell price (Emerald Block, Gold Block,
  Iron Block)" — **no percentage or amount is given** on the wiki.
- **Snowman Soul:** "Snowman Spawners … have a 5% pct chance to drop
  Snowman Souls. **Each drop sells for $3600**." (changelog 2024-03-25.)
- **Collection chests** (removed): "collection chests drop money note at 30%
  money loss when broken" (changelog 2021-10-04). Collection Chest, ATM
  Machine and ATM Safe were **removed** when Cosmic Barrel was added
  (changelog 2023-10-27) — see §11.
- **"/sell chunk suggestions":** changelog notes "No more /sell chunk
  suggestions PLEASE!" — i.e. that feature/request was rejected/removed; no
  `/sell chunk` command is documented.
- **NOT on the wiki:** base sell prices for any block/item (except the
  $3,600 Snowman Soul above), the `/sell` syntax beyond `hand`/`all`, or
  whether `/sell` has a cooldown, tax or limit.

---

## 6. Jackpot (`/jackpot`, `/jp`) — NO dedicated page

- **There is no Jackpot page on the wiki.** Only these fragments exist:
- Command: `/jackpot` (alias `/jp` — attested 2021-04-13: "`/citem`, `/cbrag`,
  `/bah` and `/jp` are now usable in outposts").
- **Ticket cap (changelog 2024-12-12):** "`/jackpot`: raised the ticket cap —
  **maximum purchasable tickets now scale by planet age (previously 1,000)**."
  No formula, no current cap number, no ticket price on the wiki.
- **Frozen Stronghold:** "+10% bonus /jackpot tickets."
- **Bug (changelog 2024-02-01):** "Bug fix: Jackpot double-counting winnings."
- **Quests:** "Risk-Taker III — Buy 1,000 jackpot tickets — 3 Quest Tokens"
  (Quests & Challenges page; see §9 for the full quest-challenge economy).
- **Heroic Stellar Well Stones** "will now only roll jackpot loot"
  (changelog 2025-08-05) — see §7.
- **NOT on the wiki:** ticket price, draw frequency/rules, how a winner is
  picked, prize pool calculation, payout split, or whether tickets are
  refundable. **Do not invent any of these.**

---

## 7. Stellar Well (`/well`) — NO dedicated page

- **There is no Stellar Well page on the wiki.** Fragments only:
- Former name: **Cosmo-Slot Bot**. Renamed to **Cosmic Stellar Well**
  (changelog 2024-10-24, "partnership initiatives").
- Currency: **Stellar Well Stones** (previously Cosmo-Slot Bot Tickets).
  "**Stellar Well Stones … now expire after 3 days by default**"
  (changelog 2024-10-24).
- **Heroic Stellar Well Stones:** "will now only roll jackpot loot" and
  "Heavily reduced the max stack size of Heroic Stellar Well Stones from
  various sources" (changelog 2025-08-05). No numbers for the new max stack
  size on the wiki.
- **Stellar Pebbles:** a lesser form. Challenge rewards give "Stellar Pebble
  (3)" for 2nd place and "Stellar Pebble (1)" for 3rd (see §9). Loot-pool note
  (changelog 2024-12-12): "limited sources of stellar stones and pebbles
  while locked on /milestone — you will still receive stones from Lootboxes
  and CC's that have them."
- **Cosmic Trophy** custom block: "**0.25% chance to draw the Stellar-Well
  without consuming your stone**. … NOTE: Place up to 8 per chunk for an
  increase of up to 2%" (Custom Blocks data). Cost to mine: $10,000,000
  (after 5 minutes).
- **Milestones:** Stellar `/well` access at **7 days**; "Stellar Stones in
  Loot" at 9 days (Milestones page — but see the contradiction in §12:
  changelog says the stellar-well requirement was brought down to **8 days**).
- **Challenge:** "Most Stones Tossed in Stellar /well — Toss as many stones
  in the /well as possible!" (Quests & Challenges page.)
- **Challenge reward:** 1st place includes "Stellar Stone (3 days)" —
  i.e. a stone with a 3-day expiry (Quests & Challenges page).
- **Slot-Bot history (changelog):** "Slot-Bot broadcasts display meta spin,
  flash-sale and heroic ticket sources" (2021-10-04); "Chance of obtaining
  Cosmo-Slot Bot Ticket from various loot tables were reduced" (2024-12-12).
  `/slot` tickets are also a challenge category ("Most /slot Tickets Rolled").
- **Stacked stones** "can now be directly placed in the Stellar-Well"
  (changelog, undated entry). GUI animations in the Cosmic Stellar-Well were
  reduced (same entry).
- **NOT on the wiki:** what a stone costs, odds/weights of the well's loot,
  the loot table itself, or the `/well` command syntax beyond the name.

---

## 8. Coin Flip (`/coinflip`, `/cf`) and Item Flip (`/itemflip`) — NO dedicated page

- **There is no Coin Flip page on the wiki.** Fragments only:
- Commands: `/coinflip`, alias `/cf`. History: "`/cf historywith [page]` to
  view coinflip history against a certain player" (changelog 2021-04-13).
- **Milestone:** `/coinflip` unlocks at **5 days** ("Enables `/cf`")
  (Milestones page — https://wiki.cosmicpe.me/wiki/Milestones).
- **Tax rates (changelog 2023-10-27, repeated in
  `ALL-CHANGELOGS-2026-12-11.md`):**
  - Default: **10%**
  - In Interstellar Lounge: **7.5%**
  - After capturing the Frozen stronghold: **reduced by 2.5%**
  - Interstellar rank: access to `/warp interstellar` — "**a /cf tax free
    zone**" (Player Ranks / changelog 2020-07-31).
  - Vote Store item: **Coin Flip Tax Reduction −2.5% (for 1 day)**
    (changelog 2024-03-25).
  - Frozen Stronghold reward: "**−2.5% Coin Flip Tax**" (Stronghold page).
  - **How these stack (e.g. Lounge 7.5% + Frozen −2.5% + Vote Store −2.5%)
    is NOT stated on the wiki.** Do not assume they stack.
- **Item Flip:** "Item Flip is identical to a traditional Coin Flip however
  instead of wagering money you can wager items!" (changelog). Command
  `/itemflip` (listed among End-disabled commands, §10).
- **Quests (Quests & Challenges page):** Coin Flip Scammer I/II/III — win
  $50,000 / $150,000 / $300,000 from Coin Flip matches (1 / 2 / 3 Quest
  Tokens); Coin Flip Scams I/II/III — lose $50,000 / $200,000 / $350,000
  (1 / 2 / 3 tokens); Coin Flips I/II/III — win 5 / 10 / 15 matches
  (1 / 2 / 3 tokens). Challenge: "Most Coinflips Won".
- **NOT on the wiki:** minimum/maximum bet, whether the flip is PvP
  (player-vs-player) or vs the house, the exact tax base (winner's pot vs
  bet), or matchmaking/accept flow.

---

## 9. Faction points (`/f top`, `/f points`) and rank economy

### 9.1 `/f top` — points-based (current wiki state)

Source: https://wiki.cosmicpe.me/wiki/Factions_Overview

- "`/f top` is operates using a points-based system."
- "Positions #1, #2, and #3 are eligible for weekly rewards, as well as a
  larger reward at the end of the map. Rewards can be seen in the **CosmicPE
  Discord**." (No reward amounts on the wiki.)
- "Points based `/f top` measures the amount of faction points (`/f points`)
  that factions have accumulated through various activities, spawners, and
  custom blocks."
- "**All faction points are either earned or purchased. Faction points are
  protected by a core chunk, and cannot be obtained without one.**"
- Buying points: "`/factionpoints buy`, to purchase a set amount every
  **24 hours**. The purchasable amount … scales with map age." **No price
  and no amount are given on the wiki.**
- Spawners and custom blocks "generate faction points every 24 hours. The
  amount of faction points given scales with the age of the placed block,
  **maxing out at 14 days**."
- Activity points scale with map age; "Each activity source has a different
  scaling function (linear, logarithmic) and a different scaling algorithm.
  For instance, KOTH's scaling function is defined as
  `pts = 2000 · (1 + 0.7 · week)` while for strongholds, it is
  `pts = 600 + 4800 ÷ (1 + e^(−12(ageRatio − 0.5)))` where `ageRatio ∈ [0,1]`.
  To prevent unintended meta-grinding, the scaling formulas are otherwise
  kept proprietary and subjected to change."
- **Sources of `/f points` table (exact, current revision):**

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

  Check: KOTH week 6 = 2000·(1+0.7·6) = 2000·5.2 = 10,400 ✓ (matches table).
- **Raiding / stealing points:** "Faction Points can be 'stolen' by enemy
  factions via Raiding. 'Breaching' another faction's core chunk refers to
  firing TNT from a raid claim into another faction's core chunk. The amount
  of points acquired from breaching another faction's core chunk increases
  the higher the Y level of the breach to a maximum of **25%**. TNT must be
  lobbed at a minimum **Y > 20** to breach a faction's core."
  - Y ≤ 100: **10%** points
  - Y ≤ 150: **15%** points
  - Y ≤ 250: **20%** points
  - Y ≤ 255: **25%** points
- **Faction Crystals** (older revision of the same page, now removed from the
  current text — recorded, not current): "Faction Crystals will equate to
  **2 POINTS** each when used on an faction upgrade. Heroic Faction Crystals
  will equate to **10 POINTS** each when used on an `/f upgrade`."
  `/f upgrade` "gives a base power value of up to **+100** to a faction."
- **`/f top` history — three different bases over time** (see §12.2):
  points-based (2021-03-09) → spawner-value alone (2024-12-12) →
  points-based again (2025-08-05, "Spirit Planet #2 Points Based /f top").
  The current wiki page is the points-based version.
- Related commands attested in changelogs: `/f top playtime`,
  `/f top spawnercontrib` (list members by most spawner value contribution),
  `/f potential` (current spawner value and max potential spawner value),
  `/f chunk` (spawner value breakdown).

### 9.2 `/f top` — spawner-value era (superseded, for reference only)

- Changelog 2024-12-12: "Faction: /f top is now based off spawner value
  alone." / "Spawner: spawner value accrues over a 14 day period (previously
  value applied instantly)." / "Spawner: spawner value accrues after grace
  period only."
- Spawner values (Spawner page) double as the old value-based `/f top`
  currency — see §11 for the per-mob values.

### 9.3 Player ranks — AH tax and listing caps

Source: https://wiki.cosmicpe.me/wiki/Player_Ranks

- "CosmicPE has a hierarchical **ranks** system of **8 ranks** obtainable
  in-game. Ranks are tiered 1–5, or 0–7 if counting Trainee, Heroic, and
  Interstellar ranks."
- "Ranks 1–5 come with a set of items obtainable by executing `/reclaim`
  once every season or after unlocking the rank."
- "Only Tier 2, Tier 4, and Tier 5 are obtainable from webstore (but can
  still be obtained in-game)."

| Rank | /ah listing tax | Max simultaneous /ah listings | Other economy perks |
|---|---|---|---|
| Trainee (default) | **1.5%** | **1** | — |
| Tier 1 | **not stated in the snippets retrieved** | **2** | — |
| Tier 2 | **1.25%** | **3** | — |
| Tier 3 | **1%** | **4** | — |
| Tier 4 | **0.75%** | **5** | — |
| Tier 5 | **not stated in the snippets retrieved** | **6**, then **8** (T5+ buff, see below) | **+5% /sell multiplier** |
| Heroic | **not stated in the snippets retrieved** | **not stated** | — |
| Interstellar | **not stated in the snippets retrieved** (inherits previous tiers) | **12** | `/kit interstellar`; `/fix all`; Rainbow Sheep `/disguise`; Interstellar Lounge `/warp` featuring the Interstellar Blackmarket NPC; +10% success rate applying enchanted books; `/warp interstellar` is a /cf tax-free zone |

- T5+ buff (changelog 2020-07-31): "ah limit increased from **6 to 8**
  items" and "5 pct sell price buff when using /sell hand or /sell all".
  The Player Ranks page lists both "6" and "8" under Tier 5 — the 8 is the
  T5+ figure; the page does not label which is which in the retrieved text.
- **Gaps (do NOT fill in):** Tier 1, Tier 5, Heroic and Interstellar /ah tax
  rates are not given in the retrieved Player Ranks text; the rank-up costs /
  requirements are not in the economy scope of this file. The full rank page
  could not be re-opened (see Limitations) — these cells need a live re-check.
- `/f banner`: "a small fee of **$100,000**" (changelog 2020-07-31).

### 9.4 Quests & Challenges — economy rewards

Source: https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges

- **Daily Challenges:** "5 challenges are generated every 24 hours, and the
  top 3 players per challenge earn special rewards."
  - 1st Place: **1x Godly Item, 8x Legendary Items, 70,000 XP, Stellar Stone
    (3 days), 40+ Faction Points (3-day expiry)**
  - 2nd Place: **6x Legendary Items, 30,000 XP, Stellar Pebble (3), 20+
    Faction Points (3-day expiry)**
  - 3rd Place: **3x Legendary Items, 15,000 XP, Stellar Pebble (1), 8+
    Faction Points (3-day expiry)**
  - Challenge names with economy relevance: Most Coinflips Won; Most Items
    Bought on /bah; Most Money Spent on /bah; Most Stones Tossed in Stellar
    /well; Most Quests Completed.
- **Quests:** player-specific tasks, refreshed every 24 hours; "number of
  available quests depends on the rank of the player." Interstellar rank:
  "**7x Player /quests per day**" (changelog 2020-07-31).
  - View: `/quests`. Claim: click to claim Quest Tokens on completion.
  - **Quest Tokens** are exchanged at the **Quest Master at `/spawn`** for
    loot and Utility Items, or via **`/quest shop`**. The **Mystery Merchant**
    "holds the same inventory as the Quest Master, with the exception of one
    rare unique item that is randomized each week." (Changelog 2024-03-25
    adds: "every Saturday there will be an additional ultra rare unique item
    which is randomised each week" — the two wordings are both recorded;
    see §12.4.)
  - Economy quest rows retrieved (name — requirement — Quest Tokens):
    Coin Flip Scammer I — Win $50,000 from Coin Flip — 1; II — Win
    $150,000 — 2; III — Win $300,000 — 3. Coin Flip Scams I — Lose $50,000
    — 1; II — Lose $200,000 — 2; III — Lose $350,000 — 3. Coin Flips I —
    Win 5 matches — 1; II — Win 10 — 2; III — Win 15 — 3.
    Risk-Taker III — Buy 1,000 jackpot tickets — 3. (Risk-Taker I/II rows
    were not in the retrieved text.)
  - The full quest table was NOT fully retrieved — other quest rows exist
    on the page but were not captured; do not treat the rows above as the
    complete list.
- **Quest shop confirmation:** "Added a confirmation screen when buying
  items from /quest shop" (changelog 2021-04-13).

### 9.5 Vote & Startup Fund — NO dedicated Vote page

Source: https://wiki.cosmicpe.me/wiki/Getting_Started (Getting started page)

- "**Every player starts with $1,000 bank balance.**"
- "**Vote daily** for the server. Enter your gamertag when voting on our
  vote page, then run **`/vote claim`** in-game to receive rewards."
  Vote page: `vote.cosmicpe.me` (linked from the wiki). Voting is free and
  can be done daily. **The specific daily vote rewards are NOT listed on
  the wiki.**
- "**Claim $100,000 Startup Fund** from the vote store — no voting required."
  Vote store: `vs.cosmicpe.me`.
- **Vote Store items (changelog 2024-03-25):** "new method to get exclusive
  in-game packages in return for voting for CosmicPE and receiving Vote
  Points, purchasable on the CosmicPE Website at
  https://cosmicpe.me/client/factions/votestore/. Items: Coin Flip Tax
  Reduction (for 1 day) (−2.5%); CosmicPE Graphics (CosmicPE logos,
  backgrounds, and more); Cosmo-Slot Bot Ticket Scraps (3x); Gaming Chair
  Disguise (for 3 days); Near Upgrade (for 12 days) (128 block radius);
  Ocean Chunk Buster (2x); Startup Fund ($100,000)."
  **No Vote Point prices are given for any of these items on the wiki.**
- Trainee daily `/kit starter` gives "food, building blocks, and a special
  chest" (Getting Started page).
- **Fund:** changelog 2024-03-25: "Fund: Fund options and prices have been
  updated!" — **no options, no prices, no page.** Do not invent.

---

## 10. Money, bank, trading — fragments only

- **Starting balance: $1,000** bank balance for every player
  (Getting Started page).
- **Balance display:** `/bal` / `/balance`; scoreboard can show live balance:
  run `/scoreboard` or `/sb`, then click *NEW*; settings via pause menu →
  Settings → Cosmic Settings, or `/settings` (Getting Started page).
- **Money Notes:** physical money items. "Money Notes and XP Bottles cannot
  be redeemed while in end, however, they can be stacked on top of one
  another to conserve inventory space." (The End page —
  https://wiki.cosmicpe.me/wiki/The_End)
- **`/withdraw`** is attested only as a command name in the End-disabled list
  (below). Its syntax/amounts are NOT documented on the wiki.
- **`/trade`** is attested only as a command name in the End-disabled list.
  No trade rules, no trade tax, no trade window description on the wiki.
- **`/pay`** — no wiki page and no mention retrieved. **Not documented.**
- **`/currency`** — attested as a command added 2024-02-01 (changelog).
  No description on the wiki.
- **Commands disabled in the End** (The End page, exact list):
  `/ah`, `/alchemist`, `/clearhand`, `/clearinventory`, `/collect`,
  `/confirm`, `/deathpoint`, `/delhome`, `/echest`, `/enchanter`,
  `/f assist`, `/f chest`, `/f home`, `/fill`, `/f vault`, `/f warp`,
  `/gkit`, `/home`, `/hub`, `/itemflip`, `/kit`, `/koth`, `/mkit`, `/nick`,
  `/pv`, `/relog`, `/sell`, `/server`, `/sethome`, `/shop`, `/showcase`,
  `/smite`, `/spawn`, `/tinkerer`, `/title`, `/tnt`, `/top`, `/tpa`,
  `/tpaccept`, `/tpahere`, `/tpdeny`, `/trade`, `/vkit`, `/warp`, `/wild`,
  `/withdraw`, `/xpbottle`
  (Economy-relevant ones in that list: `/ah`, `/sell`, `/shop`, `/trade`,
  `/withdraw`, `/itemflip`, `/collect`, `/f vault`, `/f chest`.)
- **Soul Gems / souls** (Enchanting page): "Soul enchantments are applicable
  right away, but cost souls for their activation. Players will need enough
  soul gems in their inventory for the enchantment to process." Soul Master:
  "Soul Enchants deal +(2 × level)% Outgoing Damage but cost +(10 × level)%
  more souls." Soul Siphon "siphons souls and durability from enemies in
  large quantities". **Souls are an enchantment fuel, NOT a general currency
  on the wiki** — no soul prices, no soul shop, no soul trading is documented.
  Changelog: "Soul Gems: moving gems outside hotbar will not disable soul
  mode"; "Bug Fix: trinkets and soul enchantments processing even when having
  insufficient souls."
- **No "Economy" or "Money" wiki page exists.** No interest, no bank fees,
  no wallet cap, no money cap is documented anywhere retrieved.

---

## 11. Spawners & custom blocks — the grind economy

### 11.1 Monster Spawner

Source: https://wiki.cosmicpe.me/wiki/Spawner (also titled "Monster Spawner").

- "Monster Spawners are the primary source of value in a value-based /f top
  map" (historical wording — value-based /f top was superseded by
  points-based, §9.1/§12.2).
- "Mobs from spawners are a means to grind player XP by killing. They are
  also the primary method to grind money overnight by setting up automated
  death traps."
- **Drop rates (spawner itself when broken):** 33% by normal explosion;
  65% by lucky explosion; 100% by pickaxe (Silk Touch).
- **Mining fine:** "Once placed, a spawner block can be mined using a Silk
  Touch enchanted pickaxe. A spawner is free to mine for the next **5
  minutes**. After this grace period, there is a fine of **10% the spawner
  valuation**. If the spawner is stacked, this fine is appropriately
  multiplied."
- **Mob stack cap:** "A mob from spawner will stack up to **32,767x**
  (i.e. 2^15 − 1), after which its stack size will cease to increase."
  (This is the *mob* stack cap — distinct from the *block* stack cap; see
  §12.5.)
- **Spawner block stack cap (changelog sequence):** 10 (2020-07-31) →
  40 (2024-12-12) → 10 again (2025-08-05, points-based /f top switch).
- Spawner mobs: "largely immobile … may be transported … using a fishing
  rod"; "will drop player XP only when inflicted by melee damage, but will
  always drop loot regardless of the source of inflicted damage."
- **Spawner mob values & faction points (exact rows retrieved — PARTIAL
  table; rows not listed here were not captured, not absent):**

| Mob | Health | Value | Faction points | XP | Loot |
|---|---|---|---|---|---|
| Bat | 6 HP | $3,000,000 | 9 | 0 EXP | — |
| Blaze | 20 HP (×10 HP shown in source) | $390,000 | 6 | 13 EXP | Blaze Rod (1x) (50% chance) |
| Cave Spider | 12 HP (×6 HP shown) | $90,000 | 4 | 5 EXP | String (0–2x), Spider Eye (1x) |
| Chicken | 4 HP | $65,000 | 3 | 1–3 EXP | Chicken (1x), Cooked Chicken (1x), Feather (0–2x) |
| Cow | 10 HP | $162,000 | 4 | 1–3 EXP | Raw Beef (1–3x), Steak (1–3x), Leather (0–2x) |
| Enderman | 40 HP (×20 HP shown) | $390,000 | 6 | 5 EXP | Ender Pearl (1x) (50% chance) |
| Ghast | 10 HP | $5,000,000 | 12 | 5 EXP | Emerald (1–3x) |
| Iron Golem | 100 HP (×50 HP shown) | $2,000,000 | 7 | 0 EXP | Iron Ingot (3–5x) |
| Magma Cube | 20 HP (×10 HP shown) | $4,000,000 | 11 | 20 EXP | Diamond (1–3x) |
| Mooshroom | 55 HP (×27.5 HP shown) | $3,000,000 | 9 | 1–3 EXP | Gold Ingot (1–3x) |
| Snowman | 4 HP | $3,000,000 | 9 | 0 EXP | Snowman Soul (1x) (5% chance) |

  Notes: some rows in the source render health twice (e.g. "20HP × 10 HP") —
  both figures are recorded as shown; the wiki does not explain the doubling.
  Some spawners are "Exclusive from mystery monster spawners" and some
  "Exclusive from events and other loot pools" (the page's own labels; the
  retrieved text does not map every mob to a label).
- **Timeline note on the Spawner page:** "2025-08-05 — As we have switched
  to points-based /f top, max spawner stack size has [been changed…]"
  (text truncated in retrieval; the changelog records the change as
  40 → 10).

### 11.2 Custom Blocks with economy effects

Source: Custom Blocks data as rendered on Sandbox / Custom Blocks pages.

- **Cosmic Barrel:** "An infinite-storage container which collects mob
  drops from mobs located in the chunk this custom block is placed in.
  Provides a convenient mechanism to view, obtain, and sell all mob drops.
  NOTE: **ONLY 1 Cosmic Barrel can be placed per chunk**." Purchasable in
  `/shop` (changelog). Ring indicator (changelog 2023-10-27): "dynamic
  texture indicating total price of items in the chest — **an iron ring
  indicates the barrel contains items worth a total of $1m or less, a gold
  ring indicates $1m or more, a diamond ring indicates $10m or more**;
  instantaneous /sell all; one block that does it all — no collection chest
  spam, no atm machines, no atm safes." (ATM Machine, ATM Safe, Collection
  Chest removed at the same time.)
- **Cosmic Trophy:** 0.25% chance to draw the Stellar-Well without
  consuming your stone; up to 8 per chunk for up to 2%. Cost to mine:
  $10,000,000 (after 5 minutes). (§7)
- **Faction Crystal Generator:** "use this generator to create your own
  Faction Crystals from the comfort of your own base." Cost to Mine:
  $10,000,000 (after 5 minutes). EXP Cost: **up to 5,000/hour (1,000 EXP
  per Faction Crystal)**. Faction Crystals: **up to 5/hour (gradually
  increases over 7 days)**.
- **Amplifier:** success +1% per day placed (up to +5%), destroy −1% per
  day placed (up to −5%) for books from the Hack Terminal in the same
  chunk; up to 10 per chunk → up to +50% success / −50% destroy. Cost to
  Mine: $10,000,000 (after 5 minutes).
- **Champagne Bottle:** right-click pops it, "increasing all mob drops by
  20% for a limited time (5m for each day placed, up to 20m)". Cost to
  Mine: $25,000,000 (after 5 minutes).
- Other custom blocks in the same table carry "Cost to Mine: $25,000,000
  (after 5 minutes)" — the retrieved text does not name every block
  attached to that figure; do not attribute it to a specific block.
- **Faction Upgrades page** (https://wiki.cosmicpe.me/wiki/Faction_Upgrades)
  exists in AllPages but its contents were NOT retrievable in this pass
  (see Limitations) — upgrade names, costs and effects are therefore NOT
  recorded here. The only upgrade facts captured are from other pages:
  Kit Evolution faction upgrade (permanently increases V-Kit level-up
  chance); Max Friendly Relations upgrade (raises relations to 2 allies /
  2 truces, per changelog history); `/f upgrade` base power up to +100
  (§9.1).

---

## 12. Strongholds — economy perks

Source: https://wiki.cosmicpe.me/wiki/Stronghold

- Stronghold = "a fort with 4 entrances and a control point at its center."
  Locations: **Infernal (5000x, 5000z, overworld)**; **Frozen (−5000x,
  −5000z, overworld)**; **Abyssal (255x, 5z, end)**. Overworld strongholds
  have a **16 chunk** protected-land buffer. Capture: standing in the
  control point increases capture percentage by **0.11% per second per
  capturer**. A faction cannot control more than 1 stronghold at a time.
  Loot chest replenishes **once every 2 hours** with KOTH loot.
  Command: `/stronghold` (shorthand `/sh`).
- **Rewards table (exact):**

| Stronghold | Economy rewards (plus combat perks, see note) |
|---|---|
| Infernal (5000x, 5000z, overworld) | **No /ah Tax**; **1,399 Faction Points / Loot every 2 hours** (refill in: 30m 49s — as printed on the page); −10% /enchanter discount; fly everywhere regardless of rank; +15% DMG to players in heroic armor; Immune to Tombstone |
| Frozen (−5000x, −5000z, overworld) | **+20% Faction Point multiplier**; **Higher /sell price (Emerald Block, Gold Block, Iron Block)** — no % given; **−2.5% Coin Flip Tax**; **+10% bonus /jackpot tickets**; **1,399 Faction Points / Loot every 2 hours** (refill in: 30m 49s); Immune to Abyssal Stronghold Perks |
| Abyssal (255x, 5z, end) | **1.5x Custom Block Generator Output**; **10% Mob Spawner Spawn Rates**; **1,399 Faction Points / Loot every 2 hours** (refill in: 30m 49s); Negate ALL ENEMY Armor Set Bonuses; 33% chance to negate Monopoly Effect |

- **Apparent inconsistency (recorded, not resolved):** the Stronghold page
  says **1,399 Faction Points / Loot every 2 hours**, while the Factions
  Overview sources table says Stronghold–Loot gives **600 base points**
  (5,400 at week 6). These may be different quantities (per-loot-room
  figure vs the scaling-formula figure — the stronghold formula in §9.1 is
  `600 + 4800 ÷ (1 + e^(−12(ageRatio − 0.5)))`, which at ageRatio 1 ≈ 5,398
  ≈ the 5,400 week-6 figure), but the wiki does not explain the
  relationship. **Do not merge them.** Also note an older revision of the
  Factions Overview table had Stronghold–Loot at **600 → 1,400** at week 6,
  vs the current **600 → 5,400** — the week-6 value changed between
  revisions; the current page says 5,400.
- Timeline: "2023-10-27 — Tax rate after capturing the Frozen stronghold is
  reduced by 2.5%".

---

## 13. Milestones gating economy features

Source: https://wiki.cosmicpe.me/wiki/Milestones

- "Milestones is a time-based progression system. These are unlockable
  features and mechanics that gradually become available as the world ages."

| Milestone | Unlock time | Description |
|---|---|---|
| /bah (1x Listings) | 7 Days | /bah will list 1 item every 30 minutes. |
| /bah (2x Listings) | 14 Days | Doubles listing capacity in /bah. |
| /bah (3x Listings) | 21 Days | Triples listing capacity in /bah. |
| /coinflip | 5 Days | Enables `/cf`. |
| Stellar /well | 7 Days | Access to the Stellar `/well`. |
| Stellar Stones in Loot | 9 Days | Enables stellar_well items in loot tables. |
| /ckits | 10 Days | Custom kits become available. |
| /vkits | 3 Days | /vkit becomes available. |
| /mkits | 7 Days | /mkit becomes available. |
| /gkits | 0 Days | /gkits are accessible from SOTW. |
| Enchant limit 7 → 15 → none | 0–8 Days | Base 7; +1/day to 15 at 7 days; no limit at 8 days. |

- **Contradiction:** the Milestones page says Stellar `/well` at **7 days**;
  changelog 2024-11-07 says "Milestone: Brought stellar-well requirement
  down to **8 days**" (see §14.1). Both are recorded; the wiki pages
  disagree with each other.
- Other milestone unlocks on the same page (non-economy, for context):
  `/disguises` 1 day; `/end` day 3, ruins day 14, heroic envoys day 21
  (changelog 2024-12-12).

---

## 14. Contradictions & conflicts (wiki vs wiki, wiki vs changelog)

Do NOT resolve these silently. All values below are kept as found.

### 14.1 Stellar Well milestone: 7 days vs 8 days
- Wiki Milestones page: Stellar `/well` — **7 Days**.
  https://wiki.cosmicpe.me/wiki/Milestones
- Changelog 2024-11-07 (via `ALL-CHANGELOGS-2026-12-11.md` §20): stellar-well
  requirement "brought down to **8 days**".
- The changelog file itself flags this as conflict #20. No later entry
  reconciles it.

### 14.2 `/f top` basis changed three times
- 2021-03-09 (changelog): `/f top` based on faction points.
- 2024-12-12 (changelog): "`/f top` is now based off spawner value alone."
- 2025-08-05 (changelog + current Factions Overview page): points-based
  `/f top` reintroduced ("Spirit Planet #2 Points Based /f top").
- Current wiki state = points-based. The 2024-12-12 spawner-value statements
  are superseded, not wrong for their date — but any implementation must pick
  the current (points-based) system and note the history.

### 14.3 Stronghold loot points: 1,399 vs 600 / 5,400
- Stronghold page: **1,399 Faction Points / Loot every 2 hours**.
- Factions Overview: Stronghold–Loot **600 base / 5,400 at week 6**.
- Older Factions Overview revision: Stronghold–Loot **600 → 1,400** at
  week 6 (vs current 5,400). See §12. Relationship between the figures is
  unexplained on the wiki.

### 14.4 KOTH points formula changed between revisions
- Current Factions Overview: `pts = 2000 · (1 + 0.7 · week)` → 10,400 at
  week 6.
- An earlier revision of the same page: `pts = 400 · (1 + 0.1 · week)`,
  stronghold `pts = 600 + 800 ÷ (1 + e^(−12(ageRatio − 0.5)))`.
  Current stronghold formula uses **4800** where the old one used **800**.
  The current page is authoritative for current values; the old formulas
  are recorded here only as revision history.

### 14.5 Mystery Merchant / Quest Master unique item
- Quests & Challenges page: Mystery Merchant "holds the same inventory as
  the Quest Master, with the exception of one rare unique item that is
  randomized each week."
- Changelog 2024-03-25: "every Saturday there will be an additional ultra
  rare unique item which is randomised each week!"
- Both wordings are kept; whether the Saturday item and the Mystery
  Merchant item are the same item is NOT stated.

### 14.6 `/bah` auction length & starting bid — changelog-only
- Changelog 2020-07-31: 5-minute auctions, initial bid $100,000.
- Current AH wiki page: no duration, no initial bid. Not a contradiction —
  a gap. The changelog figure must not be presented as confirmed-current
  without a live check.

### 14.7 Faction Crystals — removed from current page
- Older Factions Overview revision: Faction Crystal = 2 points, Heroic
  Faction Crystal = 10 points on `/f upgrade`.
- Current Factions Overview page: this passage is gone. Whether Faction
  Crystals still convert to points is therefore **unconfirmed on the
  current wiki**; the Faction Crystal Generator block still exists (§11.2).

---

## 15. Topics with NO wiki page (explicit)

The following have **no dedicated page** on `wiki.cosmicpe.me`
(verified against `Special:AllPages`, read 2026-12-11, and by
`site:wiki.cosmicpe.me` searches that returned only changelog/other-page
mentions). Anything about them in this file comes only from the fragments
cited in the sections above — the rest is undocumented on the wiki:

| Topic | Status |
|---|---|
| Shop (`/shop`) — catalogue & prices | NO page. No price list anywhere on the wiki. §4 |
| Jackpot (`/jackpot`, `/jp`) — price, draw rules, payout | NO page. Ticket price, draw frequency, winner selection, prize pool all undocumented. §6 |
| Stellar Well (`/well`) — costs, odds, loot table | NO page. Stone cost, odds/weights, loot table undocumented. §7 |
| Coin Flip (`/coinflip`, `/cf`) — limits, flow | NO page. Min/max bet, tax base, match flow undocumented. §8 |
| Item Flip (`/itemflip`) | NO page. One-sentence changelog description only. §8 |
| Cosmic Crates / Cosmic Crate contents | NO page. Only: purchasable from webstore, obtainable in-game (Vote Store, Lootboxes, etc.); "CCs … will only get better each time"; Monumental Mystery Crate added 2024-10-24; some CCs "not giving items" bug (2024-12-12). No contents/odds. |
| Lootboxes (weekly) | NO page. Only: weekly themed lootbox, "gone forever" after the week; purchasable on webstore or obtained by other means. No contents/odds. |
| Vote / Vote Store (full list & prices) | NO page. Only the fragments in §9.5; no Vote Point prices. |
| Fund (options & prices) | NO page. Only "Fund options and prices have been updated!" (2024-03-25). |
| Sell signs | NO page; no mention retrieved at all. |
| Economy / Money (overview page) | NO page. No money cap, interest, bank fees documented. |
| `/sell` price list | NO page. Only $3,600 Snowman Soul (§5). |
| `/trade`, `/pay`, `/withdraw` rules | NO page. Command names only (§10). |
| Black Market (standalone page) | NO page. `/bah` is on the AH page (§3); Interstellar Blackmarket NPC is mentioned on Player Ranks (§3, §9.3) with no inventory/prices. |
| Arcade | Page EXISTS in AllPages, but `site:wiki.cosmicpe.me` searches for Arcade + coinflip/itemflip/slot returned **no results**, and the page could not be opened in this pass (see Limitations). Its contents are **unverified** — it may be a stub/empty page. Do NOT assume it documents gambling. |
| Faction Upgrades (contents) | Page EXISTS in AllPages, but its contents were NOT retrievable in this pass (see Limitations). Upgrade names/costs/effects are NOT recorded here. |
| Glossary | Page EXISTS in AllPages; no economy definitions were retrieved from it in this pass. Unverified. |

---

## 16. Images

> Per the 2026-12-11 follow-up: every image on every wiki page read, with
> its URL, caption/alt, page/section, and what it shows beyond the text.
> **Status of this section is INCOMPLETE — see the limitation note at the
> end of it.** Only ONE image URL could be verified verbatim in this pass
> (below, #1). All other entries are `File:` references as they appear in
> wiki search-result text — their `cdn.wiki.cosmicpe.me` URLs were NOT
> retrieved, and **must NOT be guessed or constructed** (MediaWiki hashed
> upload paths cannot be derived from a file name). No image was downloaded
> into the repo. No image is hotlinked or embedded into code anywhere in
> this file.

### 16.1 Verified image (full CDN URL, from the opened page)

| # | Page / Section | Image URL (verbatim) | Caption / alt (as returned) | What it shows / tells us beyond the text |
|---|---|---|---|---|
| 1 | AH & Black AH — Black Auction House section | https://cdn.wiki.cosmicpe.me/2/24/Bah.jpeg | No caption or alt text was returned by the page fetch; the image is placed directly under the "Black Auction House" heading, before the Functionality text. | File name `Bah.jpeg` indicates a `/bah` screenshot. The fetch returned only the URL, not the pixels — **the actual contents (GUI layout, item shown, bid buttons, colours) could NOT be inspected in this pass**. Do not claim it shows any specific GUI element. |

### 16.2 Image file references seen in search-result text (NO verified CDN URL)

These `File:` names appear in wiki markup quoted in search results. They
prove an image exists on that page, and the caption/context is as quoted.
The CDN URL for each is **unknown — not retrieved, not guessed**.

| Page | File (as written in wiki markup) | Caption / context as quoted | What it likely shows |
|---|---|---|---|
| Stronghold (infobox) | `Stronghold.webp` (was `Stronghold.png` in an older revision) | Infobox image, name = Stronghold | Stronghold overview image; file was converted png → webp in the 2025-03-27 revision. |
| Stronghold — List of Available Strongholds | `StrongholdInfernal.webp` (was `.png`) | Caption: "**Infernal (5000x, 5000z, overworld)**" | Screenshot/render of the Infernal stronghold structure. |
| Stronghold — List of Available Strongholds | `StrongholdFrozen.webp` (was `.png`) | Caption: "**Frozen (−5000x, −5000z, overworld)**" | Screenshot/render of the Frozen stronghold structure. |
| Stronghold — List of Available Strongholds | `StrongholdAbyssal.webp` (was `.png`) | Caption: "**Abyssal (255x, 5z, end)**" | Screenshot/render of the Abyssal stronghold structure. |
| Stronghold | `StrongholdControlPoint.webp` | Caption: "Control point" | The capture/control point inside a stronghold. |
| Stronghold | `StrongholdWall.webp` | Caption: "A barricaded defense wall" | A barricaded/defensive wall at a stronghold entrance. |
| Factions Overview | `Spirit Points Based.png` (400px thumb) | Caption: "Spirit Planet #2 Points Based /f top." | A screenshot of the points-based `/f top` leaderboard UI for Spirit Planet #2. |
| Crystals | `omnicrystal.jpeg` (350px thumb) | In the Omni Crystals section | Sprite/render of an Omni Crystal item. |
| Masks / Item Mods (template data) | `Mask_animal_control.webp`, `Mask_anonymous.webp`, `Mask_anti_silence.webp`, `Mask_boss.webp`, `Mask_bunny.webp`, `Mask_rift.webp`, … (36 mask rows in `Template:Mask`) | Mask thumbnails in the Available Masks table | Mask item sprites; not economy-critical, but the Anonymous mask's source is listed as "Cosmic Crate Lootbox". |
| Enchanting / Enchanter | (icon templates, e.g. `Template:Icon/snowball` for Omni Crystal, `Template:Icon/disc` for Custom Kit Unlock) | Inline icons, no captions | Item icons only. |

### 16.3 Images NOT found / not verifiable

- **No shop GUI screenshot, no `/ah` GUI screenshot, no `/sell` screenshot,
  no Stellar Well GUI screenshot, no Coin Flip GUI screenshot, and no crate /
  lootbox contents image was returned by any page fetch or search result in
  this pass.** The AH page's only image is the `/bah` image (#1 above).
- No image on any economy page was confirmed broken — but equally, no image
  beyond #1 was actually loaded, so **no load-failure verdict can be given
  for the rest**.

### 16.4 Image-survey limitation (read this before relying on §16)

After the AH page and AllPages were opened successfully, `browser.open`
began returning **HTTP 429 (rate limit, "exceeded the maximum number of
requests allowed")** for every further page open, and the runtime instruction
was **not to repeat those requests**. That is why §§3–15 rely on
`browser.search` text for pages other than AH & Black AH / AllPages, and
why only one CDN image URL is verified. A follow-up pass with a working
`browser.open` (or a live-browser agent) should re-open, in this order,
Stronghold, Milestones, Quests & Challenges, Spawner, Factions Overview,
Getting Started, Player Ranks, Custom Blocks, Utility Items, Arcade,
Faction Upgrades, Glossary and Kits, and record each page's `Images:`
footnote (the fetch appends one, as it did for the AH page) with the
verbatim `cdn.wiki.cosmicpe.me` URL, caption, and a description of what
each image actually depicts (GUI layout, button positions, colours).

---

## 17. Limitations of this file

1. **Only 2 pages were opened in full** (`AH & Black AH`,
   `Special:AllPages`). All other page content comes from `browser.search`
   result text (snippets + revision diffs), which truncates long tables —
   e.g. the Spawner mob table (§11.1) and the Quests table (§9.4) are
   **partial by retrieval, not by wiki content**.
2. **Four `browser.open` calls (Stronghold, Milestones, Quests &
   Challenges, Spawner) failed with HTTP 429** and were not retried, per
   runtime instruction. A later `browser.open` (Stronghold, for the image
   survey) also failed with 429.
3. **Player Ranks tax/listing cells** for Tier 1, Tier 5, Heroic and
   Interstellar (§9.3) and the **Faction Upgrades page contents** (§11.2)
   need a live re-check.
4. **Arcade and Glossary** pages were not verified beyond their AllPages
   listing.
5. Changelog-derived facts in this file are taken from
   `ALL-CHANGELOGS-2026-12-11.md` (a transcription of wiki Changelog pages)
   and are labelled as such; the changelog pages themselves were not
   re-read, per the brief.
6. All wiki content is dated: AH page published 2025-03-24; most pages last
   revised Feb–Aug 2025; wiki created 2025-08-05. Values may have changed
   since — notably anything dated 2026 in the changelog file
   (e.g. 2026-03-16 / 2026-03-28 entries) postdates the main wiki pages.

---

## Sources

- https://wiki.cosmicpe.me/wiki/AH_%26_Black_AH — AH & Black AH (opened in full)
- https://wiki.cosmicpe.me/wiki/Special:AllPages — All pages (opened in full)
- https://wiki.cosmicpe.me/wiki/Stronghold
- https://wiki.cosmicpe.me/wiki/Milestones
- https://wiki.cosmicpe.me/wiki/Quests_%26_Challenges
- https://wiki.cosmicpe.me/wiki/Spawner
- https://wiki.cosmicpe.me/wiki/Factions_Overview
- https://wiki.cosmicpe.me/wiki/Getting_Started
- https://wiki.cosmicpe.me/wiki/Player_Ranks
- https://wiki.cosmicpe.me/wiki/The_End
- https://wiki.cosmicpe.me/wiki/Enchanting
- https://wiki.cosmicpe.me/wiki/Kits
- https://wiki.cosmicpe.me/wiki/Changelog (incl. Changelog:2020-07-31, Changelog:2024-03-25, Changelog:2024-10-24, Changelog:2024-11-07, Changelog:2024-11-14, Changelog:2024-11-21, Changelog:2024-12-12)
- https://wiki.cosmicpe.me/wiki/Custom_Blocks (via Sandbox template renders)
- `~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md` — cross-check only; not redone.
