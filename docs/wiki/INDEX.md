# CosmicPE Wiki — Whole-Wiki Reference Index

Read 2026-12-11 by six parallel read-only researchers, coordinated as one whole-wiki pass.
Public wiki only (`https://wiki.cosmicpe.me`). No leaked files. No code, tests, or
checklists were edited by this work — these are reference docs only, for the
implementation agent to build from.

Changelogs are **not** redone here. They were already captured in full in
`../ALL-CHANGELOGS-2026-12-11.md` (46 dates, 528 items). Each topic file below
notes where a wiki page contradicts a changelog entry.

## Topic files

| File | Topic | Lines | Size | Pages read (full) | Images reported by reader |
| --- | --- | --- | --- | --- | --- |
| [01-ENCHANTING-GEAR.md](01-ENCHANTING-GEAR.md) | Enchanting, Crystals, Custom Armor, G-Set Creation, Item Mods, Masks, Titan Attributes, Utility Items | 1,471 | ~130 KB | 8 (all opened, none failed) | 85 URL mentions |
| [02-FACTIONS-RAIDING.md](02-FACTIONS-RAIDING.md) | Factions Overview, Faction Upgrades/Rules, Base Building/Guide/Rules, Cannoning, Raiding/Guide/Rules, Monster Spawner/Spawner, Sweeper Bot | 1,475 | ~102 KB | 13 (incl. redirects) | 52 distinct URLs |
| [03-ECONOMY.md](03-ECONOMY.md) | AH & Black AH, plus economy topics found by search (spawners, /f top, Strongholds, Stellar Well, Custom Blocks, Vote/Startup) | 896 | ~53 KB | 2 opened in full; others via search-result text (see below) | 1 verified URL |
| [04-EVENTS-BOSSES.md](04-EVENTS-BOSSES.md) | Events, Envoy, Heroic Envoy Boss, KOTH, LMS, Outpost, Stronghold, Bosses, Brood Mother, King Slime, Plague Bloater, Undead Assassin, Yijki World Destroyer, End, Timeless Dragon, Arcade | 1,923 | ~110 KB | 15 opened in full; 4 via search snippets only | 122 URLs |
| [05-PROGRESSION-NPCS.md](05-PROGRESSION-NPCS.md) | Getting Started, Guide, Glossary, Player Ranks, Quests & Challenges, Milestones, Kits, Inventory Pets, Ragkii, Alchemist, Enchanter, Tinkerer | 1,242 | ~79 KB | 12 opened in full (Tinkerer/Cosmic Tinkerer/Cosmic Enchanter 429'd) | 28 URLs |
| [06-RULES-MISC.md](06-RULES-MISC.md) | Main Page, Chat & Player Conduct, Gameplay Rules, General Rules, Faction Rules (pointer), Sandbox pages, Glossary, Guide, Getting Started, Player Ranks, Milestones, Custom Blocks, Utility Items, sweep for remaining pages | 1,328 | ~78 KB | 21 | appendix, no single count given |
| **Total** | | **8,335** | **~552 KB** | | **~288+ reported** |

## Totals

- **Pages read in full:** ~70 distinct wiki pages (counting redirects/duplicates once;
  see each file for its exact list). The wiki's `Special:AllPages` lists 69 entries;
  all 69 were accounted for across the six files, plus pages found by
  `site:wiki.cosmicpe.me` search that are not on AllPages.
- **Total images:** readers reported ~288 image URLs in their "Images" sections
  (85 + 52 + 1 + 122 + 28 + 06-appendix). A mechanical cross-check after the fact
  (`grep` for distinct `https://cdn.wiki.cosmicpe.me…` URLs across all six files)
  finds **259 distinct CDN URLs** (01: 86, 02: 104, 03: 1, 04: 42, 05: 24, 06: 17).
  The two counts differ because some URLs appear in body text as well as in
  "Images" sections, some listed images are filenames without a full CDN URL,
  and some readers counted mentions rather than distinct URLs. Treat the
  per-file "Images" section as the authoritative list for that topic, and the
  259 as a distinct-URL lower bound — do not treat either number as exact.
  No images were downloaded into the repo and none are embedded in code.
  (One reader downloaded images to `/tmp/wiki-images/` only, for visual inspection.)
- **Broken images found:** 3 recorded —
  Item Mods diamond-shovel slot icon
  (`https://cdn.wiki.cosmicpe.me/2/2e/Item_diamond_shovel.png`, Cloudflare "Not Found");
  Getting Started Image 2 and Quests & Challenges Image 0 (both resolve to the
  generic WikimediaUI error SVG).
- **Per-enchant drilldown pages (~221) were NOT opened** — the Enchanting table
  (221 enchants) is transcribed in full in `01-ENCHANTING-GEAR.md`; tier per
  enchant was not captured (the tier-icon column does not survive text extraction).

## Pages that could not be opened

| Page | Reason | File | Consequence |
| --- | --- | --- | --- |
| Stronghold, Milestones, Quests & Challenges, Spawner | HTTP 429, not retried | 03-ECONOMY | Spawner mob table and Quests table partial; some Player Ranks cells marked "not stated in the snippets retrieved" |
| End, The End, Timeless Dragon, Arcade | HTTP 429, not retried | 04-EVENTS-BOSSES | Content from search snippets / old revisions only, labelled as such; Arcade Behaviour body, The End full body/scaling, Timeless Dragon detail not recovered; `End` vs `The_End` redirect unconfirmed |
| Cosmic Enchanter, Tinkerer, Cosmic Tinkerer, Getting Started (re-fetch for images) | HTTP 429, not retried | 05-PROGRESSION-NPCS | Tinkerer covered only from fragments on other pages; Getting Started Images 3–6 URLs not captured; 38 pet icons blank |
| Sweeper Bot | Upstream receive timeout, 2026-12-11 12:25 GMT, not retried | 06-RULES-MISC | Second-hand note only: redirects to Ragkii (see 02-FACTIONS-RAIDING) |
| Gen Bucket, Chunk Buster | HTTP 404 — pages do not exist | 02-FACTIONS-RAIDING | Facts recorded only from other pages/changelog |
| Faction Upgrades | Page exists but is an empty stub (published 2025-08-06) | 02-FACTIONS-RAIDING | No upgrade list/costs on the wiki |
| Envoy "Heroic Envoy" section | Empty heading on the Envoy page | 04-EVENTS-BOSSES | No content |

Follow-up needed (live browser / working `browser.open`): re-open the 429'd pages
(Stronghold, Milestones, Quests & Challenges, Spawner, End, The End,
Timeless Dragon, Arcade, Cosmic Enchanter, Tinkerer, Cosmic Tinkerer),
plus Faction Upgrades, Custom Blocks, Utility Items, Arcade and Glossary,
to fill the partial tables and the missing image URLs.

## Topics with NO wiki page

Stated explicitly in the topic files (do not invent these — they need other sources
or Shaakir's decisions):

- **Economy (03, §15):** Shop (no price list), Jackpot (no ticket price/draw rules/payout),
  Stellar Well (no costs/odds/loot table), Coin Flip (no min/max bet or flow),
  Item Flip, Cosmic Crates, Lootboxes, Vote/Vote Store (full list & prices), Fund,
  Sell signs, Economy/Money overview, `/sell` price list, `/trade`/`/pay`/`/withdraw` rules,
  standalone Black Market page. (Arcade and Faction Upgrades exist in AllPages but
  their contents could not be verified in that pass; Glossary likewise unverified.)
- **Progression (05):** Bounties, Collections, mcMMO, Soul Gems, Solo progression —
  only passing mentions.
- **Rules/misc (06):** Commands list, Settings/Cosmic Settings, Scoreboard,
  Practice/Duels (search returned zero results; Practice was on the separate
  SylphHCF server), Disguises, Emotes, Showcases, mcMMO, Soul Gems, Space Chests,
  Fallen Heroes, Faction Points, Ruins (changelog says "unlocked on day 14" but no
  Milestones row). Each file records what the wiki *does* say about these from
  other pages/changelogs.
- **Events (04):** Space Chests, Ruins, Fallen Heroes, Heroic Envoy, Hardpoint,
  Destroy the Core — no standalone pages (last two are Arcade sections).
- **Gear (01, §9):** no dedicated pages found for Enchanter, Soul Gems,
  Heroic Upgrade, or Kruul's Kombiner.
- **Factions (02):** no standalone pages for Creeper Egg, Raid Status, or Faction
  Power / a `/f` command list.

## Biggest topic areas by size

1. Events & bosses — 1,923 lines / ~110 KB (04)
2. Enchanting & gear — 1,471 lines / ~130 KB (01) — largest by bytes
3. Factions & raiding — 1,475 lines / ~102 KB (02)
4. Rules & misc — 1,328 lines / ~78 KB (06)
5. Progression & NPCs — 1,242 lines / ~79 KB (05)
6. Economy — 896 lines / ~53 KB (03)

## Key contradictions (both sides recorded, none resolved silently)

Recorded in full in each file's contradictions section; the most consequential:

- Stellar Well milestone: **7 days** (Milestones page) vs **8 days** (changelog 2024-11-07) — cited by 03, 04, 05, 06.
- `/f top` basis changed 3×: points → spawner-value alone (2024-12-12) → points again (2025-08-05).
- KOTH: cap 5→10 min (2020) → 15 min (2021); points formula 2000·(1+0.7·week) vs older 400·(1+0.1·week); combat-tag 15s vs 1-min timer on capturing; Space Demons 4 min → 3 min; death cooldown 1 min → 3 min + ban after 2 deaths.
- Envoy tier chances sum to **131%** (50+31+25+18+7), plus Heroic 6.55% vs 5% alongside-spawn.
- Raid claim expiry: **8 hours** vs **24 hours** (Raiding Rules, appears stale).
- Spawner max stack: **40x** (body) vs **10x** (2025-08-05 timeline).
- Tinkering armour into crystals: Crystals page says it awards a 20% crystal, its own Timeline (2025-08-05) says the ability was removed.
- Blackout vs Anti-MKit: flip-flopped 2021-05-09 → 2021-10-23 → 2023-10-27; current state = negates.
- G-Set max enchants: **18** vs **16** (9 + 7 orbs) vs **14** (2020) — unreconciled.
- Crystal Golem pet: **0.5%** (pet page) vs **up to 5%** (changelog 2021-03-09).
- Interstellar quests: **8/day** (current pages) vs **7/day** (2020 changelog).
- Server version: wiki Main Page **v26.50** vs this project's protocol **26.60** (per `AGENTS.md`).
- Stronghold loot points: **1,399/2h** vs **600 base / 5,400 week 6**.

## How to use these files

- The implementation agent should work from these files + `../ALL-CHANGELOGS-2026-12-11.md`.
- Shaakir's standing rule (2026-12-11 12:21 GMT): if something is missing and can be
  fixed without his input, fix it — do not just report it as missing. Only list
  as blocked what genuinely needs his decision, an external API, or a value the
  wiki never publishes.
- Where the wiki contradicts itself, the implementation agent must pick a side
  explicitly and record the choice — never silently resolve a contradiction.
