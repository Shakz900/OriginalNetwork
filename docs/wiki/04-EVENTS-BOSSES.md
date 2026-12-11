# 04 — Events & Bosses — CosmicPE Wiki Research

> **Source:** Public CosmicPE Wiki only — `https://wiki.cosmicpe.me/wiki/`
> **Researched:** 2026-12-11 (pages crawled 2026-12-11 12:23–12:24 UTC unless stated otherwise).
> **Scope:** Read-only research for the OriginalNetwork Minecraft plugin (CosmicPE rebuild).
> No code, tests or checklists were edited. This file is reference only.
> **Images:** Reference only — URLs are listed as plain text in the "Images" section of
> each page entry. Images are NOT hotlinked / embedded in code and were NOT downloaded
> into the repo. Where a cdn URL was not returned by the wiki crawl, only the wiki
> file name is recorded — do not guess a cdn URL from a file name.

## How to read this file

- Every number below is copied from the wiki page named in the section header.
  Numbers were **not** summarised away, rounded, or "fixed".
- Where two wiki pages (or two revisions / two sections of one page) contradict each
  other, **both** values are recorded with their URLs — see §0.3. Nothing was
  resolved silently.
- Where a page is a stub / empty / a redirect / a duplicate, that is stated explicitly.
- Where the wiki text itself is incomplete (e.g. a literal `x` where a number should
  be, a missing `%`, a truncated reward list), that is recorded verbatim.
- "Published" dates below are the wiki page's own `Published:` stamp as returned
  by the crawl, not the last-edit date.
- HP in the wiki is written as e.g. `1500HP ♥ × 750` — i.e. 1500 health points =
  750 hearts. Both forms are kept where the wiki gives both.
- Commands are given exactly as on the wiki, e.g. `/koth loot`, `/lms`, `/lms top`,
  `/warp koth`, `/warp outpost`, `/warp end`, `/warp arcade`, `/stronghold` (`/sh`),
  `/titan`, `/collect`.

## 0.1 — Pages read (direct wiki fetch, full text)

| # | Wiki page | URL | Result |
|---|---|---|---|
| 1 | Events | https://wiki.cosmicpe.me/wiki/Events | Read in full — 22 lines, short index page |
| 2 | Envoy | https://wiki.cosmicpe.me/wiki/Envoy | Read in full — 45 lines |
| 3 | Heroic Envoy Boss | https://wiki.cosmicpe.me/wiki/Heroic_Envoy_Boss | Read in full — 37 lines |
| 4 | KOTH | https://wiki.cosmicpe.me/wiki/KOTH | Read in full — 113 lines |
| 5 | King of the Hill | https://wiki.cosmicpe.me/wiki/King_of_the_Hill | Read in full — 113 lines, **identical to KOTH** |
| 6 | LMS | https://wiki.cosmicpe.me/wiki/LMS | Read in full — 91 lines |
| 7 | Last Man Standing | https://wiki.cosmicpe.me/wiki/Last_Man_Standing | Read in full — 91 lines, **identical to LMS** |
| 8 | Outpost | https://wiki.cosmicpe.me/wiki/Outpost | Read in full — 130 lines |
| 9 | Stronghold | https://wiki.cosmicpe.me/wiki/Stronghold | Read in full — 92 lines |
| 10 | Bosses | https://wiki.cosmicpe.me/wiki/Bosses | Read in full — 38 lines (current revision, summary/table only) |
| 11 | Brood Mother | https://wiki.cosmicpe.me/wiki/Brood_Mother | Read in full — 89 lines |
| 12 | King Slime | https://wiki.cosmicpe.me/wiki/King_Slime | Read in full — 105 lines |
| 13 | Plague Bloater | https://wiki.cosmicpe.me/wiki/Plague_Bloater | Read in full — 100 lines |
| 14 | Undead Assassin | https://wiki.cosmicpe.me/wiki/Undead_Assassin | Read in full — 106 lines |
| 15 | Yijki World Destroyer | https://wiki.cosmicpe.me/wiki/Yijki_World_Destroyer | Read in full — 114 lines |

## 0.2 — Pages NOT directly opened (browser fetch rate-limited, 429)

The four fetches below returned HTTP 429 (`browser_open upstream unavailable
after 3 attempts`, "You have exceeded the maximum number of requests allowed
within a given time frame") on 2026-12-11 ~12:24 UTC. They were **not retried**
through `browser.open`. What is recorded for them below comes **only** from
`browser.search` results (search-index snippets / old revisions), and is
labelled as such in each section. A live-browser re-check is still needed for
full text and for their image lists.

| Wiki page | URL that could not be opened | What was recovered instead |
|---|---|---|
| End | https://wiki.cosmicpe.me/wiki/End | Search snippets for `The_End` (see §14) — no standalone `End` text recovered; `End` is treated as unconfirmed / probable redirect to `The_End`, **not proven** |
| The End | https://wiki.cosmicpe.me/wiki/The_End | Search snippets, incl. oldid=3110 / 3109 revisions: intro, infobox, disabled-commands list, End Envoy timer; plus Titan Altar details via `Titan_Attributes` search results |
| Timeless Dragon | https://wiki.cosmicpe.me/wiki/Timeless_Dragon | **No standalone page found in search at all.** Content recovered only from the `Bosses` page — current revision (name + 2000 HP + no egg only) and the 2025-02-27 old revision (abilities, rewards, Dragon Slayer set, Dragon Mask, `timeless_dragon.gif` file name) |
| Arcade | https://wiki.cosmicpe.me/wiki/Arcade | Search snippets (multiple revisions, incl. oldid=3806/3807/3810): intro, infobox (`image = End.png`, `loc = /warp arcade`, `freq = 24/7`), Hardpoint and Destroy the Core in full; the "Arcade Behaviour" / "Global Arcade Behaviour" section body was **not** recovered (shown only as `...` in search) |

## 0.3 — Contradictions and wiki-internal inconsistencies (recorded, not resolved)

1. **KOTH combat-tag duration / trigger — two different values on the same page.**
   - Behaviour (§4): "Once the countdown reaches 0, the controller is combat-tagged
     for **15 seconds**."
   - Timeline 2026-03-28 (§4): "KOTH: Upon capturing, a **1-minute combat timer**
     is now set on the capturer." Also: "Bug fix: KOTH escape phase did not combat
     tag capturer" (same date).
   - Source: https://wiki.cosmicpe.me/wiki/KOTH
   - Changelog file `docs/ALL-CHANGELOGS-2026-12-11.md` lines 37–39, 48, 894
     records the same 2026-03-28 entries (1-minute timer; escape-phase bug), so the
     wiki page and the changelog agree with each other — the contradiction is
     **inside the KOTH page itself** (15 s at countdown-0 vs 1 min on capturing).
2. **KOTH cap time / siege interval / death cooldown — changed over time, old values
   still present in the page Timeline (evolution, not an error, but do not mix them).**
   - 2020-07-31: cap timer increased from **5 to 10 minutes**; "KOTH Space Demons
     will spawn every **4 minutes**"; "KOTH death cooldown has been set to
     **1 minute** before `/koth warp` can be used again."
   - 2021-08-22: "KOTH capture time has been increased from **10 minutes to
     15 minutes**" (milestones added).
   - Current Behaviour (§4): capture **15 minutes**; siege **every 3 minutes**;
     "Upon death, players cannot return back to the arena for **3 minutes**. After
     **2 deaths**, players are banned from entering."
   - Source: https://wiki.cosmicpe.me/wiki/KOTH
   - Changelog file lines 467, 745–747, 888–890 record the same sequence
     (5 → 10 → 15 min; demons 4 min; death cooldown 1 min in 2020). No contradiction
     with the changelog; the current values are 15 min / 3 min / 3 min + 2-death ban.
3. **Envoy loot-tier chances sum to more than 100%.**
   - Envoy (§2): "Loot Tier Chances, **Simple – 50%, Unique – 31%, Elite – 25%,
     Ultimate – 18%, Legendary – 7%**" — 50+31+25+18+7 = **131%**.
     "**Heroic – 6.55%** (Requires Heroic Envoy Milestone)" is listed in addition.
   - Recorded exactly as printed. If these are meant to be mutually exclusive
     tier rolls they cannot all be true as written; if they are independent rolls
     the wiki does not say so.
   - Source: https://wiki.cosmicpe.me/wiki/Envoy
4. **Heroic Envoy spawn chance — 6.55% vs 5%.**
   - Envoy (§2): Heroic tier **6.55%**.
   - Changelog (search result, `Changelog` / `Changelog:2024-10-24`):
     "Upon reaching Heroic Envoys /milestone, both /end and Warzone envoys will
     have a **5% chance to spawn a Heroic Envoy alongside them**."
     Source: https://wiki.cosmicpe.me/wiki/Changelog
   - These may be different quantities (tier chance vs alongside-spawn chance);
     the wiki does not explain the relationship. Both recorded.
   - Changelog file lines 320–321 record the same 5% statement. No contradiction
     with the changelog file.
5. **LMS "keep moving" rule — present in 2020 changelog, absent from current LMS page.**
   - Changelog 2020-07-31 (changelog file lines 760–763; wiki `Changelog:2020-07-31`):
     "You must also keep moving otherwise your multipliers will reset!"
   - Current LMS page (§6/§7): no movement rule is stated. Timer resets only on
     "Leaving, disconnecting, and death". Rewards scale on time + proximity to
     centre (§6/§7, Scaling Factor table).
   - Source: https://wiki.cosmicpe.me/wiki/Last_Man_Standing and
     https://wiki.cosmicpe.me/wiki/Changelog:2020-07-31
   - Also: 2020 changelog says rewards are "either EXP **or** Money for every
     minute"; current page says scaling rewards are "money **and** XP … accumulated
     every minute" and are "both directly applied". Both recorded.
6. **Heroic Envoy Boss rewards — Top-5 list is truncated on its own page.**
   - Heroic Envoy Boss (§3): "Rewards — Distributed to Top 5 Damagers: 1. 1x Godly
     Chest / 2. 1x Godly Chest" — ranks 3, 4 and 5 are **not listed** on the page
     as crawled (only 2 entries). Do not assume ranks 3–5 are also Godly Chests.
   - Source: https://wiki.cosmicpe.me/wiki/Heroic_Envoy_Boss
7. **Heroic Envoy Boss spawn location — "LMS" in quick facts vs "Battlefield" in changelog.**
   - Heroic Envoy Boss (§3) quick facts: "Spawn behavior — LMS".
   - LMS Timeline (§6/§7): "2024-10-24 — Heroic Envoy Boss now spawns at LMS" — agrees.
   - Changelog 2020-07-31: "Heroic Envoy Boss: A new automated event which sports
     a buffed Plague Bloater that wreaks havoc in the **Battlefield**."
     (Battlefield was later removed — see changelog file line 163 / Changelog
     2024-10-24: "Removed /warp battlefield".)
   - Source: https://wiki.cosmicpe.me/wiki/Heroic_Envoy_Boss ,
     https://wiki.cosmicpe.me/wiki/Changelog:2020-07-31
   - This is a historical change (Battlefield → LMS), not a live contradiction.
8. **Arcade Hardpoint location — "teams side of Arcade" vs "Factions: Pirate … across multiple worlds".**
   - Arcade search snippets, most revisions: "Hardpoint is a competitive PvP event
     on the **teams side of Arcade**."
   - One Arcade search revision (oldid=3806): "Hardpoint is a recurring competitive
     PvP event on **Factions: Pirate** where players fight to earn points by
     controlling dynamic, rotating zones … Zones rotate every 90 seconds, and are
     located **across multiple worlds**, making Hardpoint a fast-paced and uniquely
     multiverse experience."
   - Source: https://wiki.cosmicpe.me/wiki/Arcade (search results; page itself not opened)
   - Both recorded in §16. The 100-point win / 1 point per 5 s / 90 s rotation
     numbers are identical in both versions.
9. **Timeless Dragon — current `Bosses` page vs old `Bosses` revision.**
   - Current `Bosses` page (§8, crawled 2026-12-11): Timeless Dragon row is only
     "2000HP, Has Boss Egg: No" — no abilities, no rewards, no spawn details.
   - Old `Bosses` revision 2025-02-27 (oldid=518/519, via search): full section —
     abilities (fireballs, TNT rain, ground-slam), rewards "up to 6 Godly DPS
     (max 2 per player)", loot list, Dragon Slayer Armor Set, Dragon Mask.
   - The current page appears to have had the per-boss detail sections removed in
     the 2025-08-16 revision (Muqsit) in favour of the summary table; the detail
     now lives (if anywhere) on the standalone `Timeless_Dragon` page, which could
     not be opened (see §0.2). Do not treat the old-revision detail as current
     without re-checking that standalone page.
   - Sources: https://wiki.cosmicpe.me/wiki/Bosses ,
     https://wiki.cosmicpe.me/index.php?title=Bosses&oldid=518
10. **Undead Assassin "Spawned to Player" dialog is word-for-word identical to
    Plague Bloater's.**
    - Undead Assassin (§14): Spawned to Player — "*Your presence irritates me,
      I shall turn you to dust!*"
    - Plague Bloater (§13): Spawned to Player — "*Your presence irritates me,
      I shall turn you to dust!*" (identical).
    - Recorded as printed; almost certainly a wiki copy-paste error, but the
      wiki is the source — do not "correct" it in the rebuild without a decision.
11. **Yijki minion Sharpness chance — unit missing in the wiki text.**
    - Yijki (§15): "Each minion has a **33 to spawn** with a Sharpness I-V diamond
      sword." No `%` (or other unit) is printed. Recorded verbatim; do not assume 33%.
12. **End Envoy Undead Guardian chance — literal placeholder.**
    - Envoy (§2): "End envoys have a **x chance** to spawn Undead Guardians."
      (Overworld: "elite or above have a 50-70% chance".) The `x` is in the wiki.
13. **Outpost (Vanilla) /tinkerer XP — page says 200%, changelog bug says 3x vs 2x.**
    - Outpost (§8) Vanilla rewards: "**200% Tinkerer XP Payout**".
    - Changelog 2026-03-28: "Bug fix: Outpost (Vanilla) gave **3x XP from
      /tinkerer instead of 2x**" — i.e. correct value is 2x = 200%.
    - These agree (200% = 2x). Recorded here only because the changelog file
      line 1000 flags it; no contradiction.
    - Source: https://wiki.cosmicpe.me/wiki/Outpost ; changelog file lines 39, 1000.
14. **Stronghold "refill in: 30m 49s" is a snapshot, not a rate.**
    - Stronghold (§9) rewards table, all three strongholds: "1,399 Faction Points /
      Loot every 2 hours (**refill in: 30m 49s**)". The 30m 49s is the countdown
      captured at the time the wiki screenshot/table was made, not a second timer.
    - The replenish rule in the body text is "once every **2 hours**".
15. **Boss rewards in old `Bosses` revisions vs current individual boss pages.**
    - Old revision (2025-02-27, diff 4222): Brood Mother "Up to **5 Ultimate**
      Space Chests"; King Slime "Up to **3 Ultimate** Space Chests" + "Up to
      **2 Legendary** Space Chests"; Undead Assassin "Up to **2 Ultimate** Spaces
      Chests" + "Up to **3 Legendary** Space Chests".
    - Current individual pages (§11–§14): rewards are a fixed Top-5 distribution
      of 1x chests each (e.g. Brood Mother: 5x 1x Ultimate Chest, one per rank).
    - The old text is superseded; it is noted here so a reader of the diff
      history is not confused. Current pages govern.
16. **Faction Points from bosses — values in `Factions Overview` (via search).**
    - `Factions Overview` (search result, diff 4233): Boss — Brood Mother **93**
      base / **120** at Week 6; Heroic Envoy Boss **103 / 140**; King Slime
      **100 / 125**; Plague Bloater **102 / 140**; Undead Assassin **121 / 155**;
      Yijki World Destroyer **129 / 170**. KOTH **2000 / 10400**.
    - An older revision in the same diff had Brood Mother at **5** points — superseded.
    - Source: https://wiki.cosmicpe.me/index.php?title=Factions_Overview&diff=4233&oldid=2161
    - This is a cross-reference, not a page in the brief; included because the
      boss pages themselves give no faction-point values.

## 0.4 — Other event / boss pages found by search (beyond the brief list)

Searches run 2026-12-11 with `site:wiki.cosmicpe.me`:

- **Hardpoint** — no standalone page found; it is a section of `Arcade` (§16).
- **Destroy the Core (DTC)** — no standalone page found; it is a section of
  `Arcade` (§16).
- **Space Chests** — **no standalone wiki page found**. "Space Chest" appears only
  as a reward item (boss rewards, envoy/chest loot) and in changelog loot-table
  entries ("Slightly buffed legendary/godly space chests & envoys", "Space Chest:
  Reworked animation to complete faster", 2025-01-30). No loot table, tier list
  or spawn rules for Space Chests were found on a dedicated page.
- **Ruins** — **no standalone wiki page found**. Only changelog mentions:
  "Milestone: ruins unlocked on day **14**" (Changelog, 2024-12-12 entry).
  Source: https://wiki.cosmicpe.me/wiki/Changelog
- **Fallen Heroes** — **no standalone wiki page found**. Only mentioned as a
  Timeless Dragon loot item: "LOOT CONSISTS OF: … Fallen Heroes …"
  (old `Bosses` revision, §15). No stats, drop rate or description found.
- **Titan Altar** — no standalone page found in the searches run; it is covered
  via `Titan_Attributes` (§14.2) and `The_End` (§14): spawns in `/end` every
  **8 hours**, lasts **20 minutes**, at PvP-enabled altar (`-177, -24`); cannot
  spawn while the Timeless Dragon is alive; next event via `/titan`.
- **Heroic Envoy / Heroic Envoy Milestone** — no standalone page found. Covered
  in `Envoy` (§2, empty "Heroic Envoy" section), in the changelog (heroic envoys
  unlocked day **21** on `/milestone`; 5% alongside-spawn chance), and in
  `Heroic_Envoy_Boss` (§3).
- **End Monsters / End Creepers** — mentioned on `The_End` / `Envoy` / changelog
  pages (killing End Monsters shortens the End Envoy timer; "Every 100 End
  Monster kills guarantees a /gkit or /vkit bundle PLUS a Cosmic Swag Bag" —
  Changelog:2020-07-31). No standalone page was in the brief and none was opened.
- No other dedicated event/boss pages surfaced in the three `site:wiki.cosmicpe.me`
  searches run (Events/Envoy/KOTH/LMS/Outpost/Stronghold/Bosses;
  Brood Mother/King Slime/Plague Bloater/Undead Assassin/Yijki/Timeless Dragon;
  Hardpoint/Destroy the Core/Space Chests/Ruins/Fallen Heroes/Arcade/End).

---


# 1 — Events (index page)

- **Source:** https://wiki.cosmicpe.me/wiki/Events
- **Published:** 2026-12-11T11:14:48Z
- **Status:** Read in full. Short index page only — no timers, numbers, commands or
  loot tables on this page itself; it links out to the four event pages below.

> "**Events** are the primary means to gather money, player XP, enchantments,
> exclusive spawners, TNTs and creeper eggs, and a variety of other upgrades,
> multipliers, and faction-wide perks."

*List of Events* (table on the page):

| Event | Description (verbatim) |
|---|---|
| **King of the Hill** | A daily event where factions capture a control point for a variety of combat equipment loot. |
| **Last Man Standing** | A 24/7 event where the person who spent the longest time in the arena accumulates scaling money and XP rewards. |
| **Outpost** | A 24/7 event with varying combat limitations where faction in possession of the control point is rewarded with various multipliers and discounts. |
| **Stronghold** | A 24/7 event where a faction must defend a fort from attackers. Rewards include multipliers, combat perks, and KOTH loot. |

Note: Envoy, Bosses, Arcade, Heroic Envoy Boss and The End / Timeless Dragon are
**not** listed on this Events index page, even though they are events/bosses
elsewhere on the wiki. No schedule, command list or reward table on this page.

### Images — Events

- **No images** were listed in the crawled text of this page (no `Images:` footnote
  was returned). Recorded as: no image recovered for this page; do not assume the
  page has none in the live browser — the crawl returned text only.

---

# 2 — Envoy

- **Source:** https://wiki.cosmicpe.me/wiki/Envoy
- **Published:** 2025-08-16T16:16:23Z
- **Status:** Read in full. Overworld and End sections present; **"Heroic Envoy"
  section is an empty heading (stub)** — see below.

> "A **Cosmic Envoy**, aka '**envoy**' is a timed event that spawns supply crates
> throughout the overworld warzone **every 30 minutes**."

Three types of envoys:

- Overworld Envoys
- End Envoys
- Heroic Envoys

## 2.1 Overworld Envoys

- "Overworld envoys will spawn chests filled with loot in the warzone **every
  30 minutes**."
- "The quantity of envoy chests that spawn is dependent of the number of people
  in the warzone, the more players, the more envoy chests. If there are **no
  players in the warzone, the envoy will not spawn**."
- **Minimum Envoy Count: 15**
- **Maximum Envoy Count: 30**
- "Overworld envoy chests are tiered. The higher the rarity, the better the loot."
- "Loot Tier Chances, **Simple – 50%, Unique – 31%, Elite – 25%, Ultimate – 18%,
  Legendary – 7%**"
  - See contradiction §0.3(3): these sum to 131%.
- "**Heroic – 6.55%** (Requires Heroic Envoy Milestone)"
- "Envoy chests that are **elite or above have a 50-70% chance** of spawning
  **Undead Guardians**. These mobs will **combat tag** players and have the
  potential to kill if unprepared."

Cross-reference (changelog, not this page): "All players can use `/envoy`
(regardless of rank)"; "Envoys despawn after **5 minutes**"; "Cosmic Envoy Summon
now summons **3 envoys ranging from Simple to Legendary tier**" (2023-10-27).
Source: https://wiki.cosmicpe.me/wiki/Changelog — recorded here only as a
cross-reference; the Envoy page itself does not state a despawn time or the
`/envoy` command.

## 2.2 End Envoy

- "End Envoys function similar to Overworld Envoys, but rather than being on a
  30 minute timer, it is on a **4 hour timer**."
- "**Killing End Monsters can shorten this timer**." (No amount / per-kill
  reduction is given on this page.)
- "End envoy loot table is seperate [sic], and better than the regular overworld
  envoy." (No End loot table is printed on this page.)
- **Minimum Envoy Count: 15**
- **Maximum Envoy Count: 30**
- "End envoys have a **x chance** to spawn Undead Guardians." — literal `x` in
  the wiki; see §0.3(12).

## 2.3 Heroic Envoy

- **STUB — the page has the heading "Heroic Envoy" and no body text at all
  underneath it.** Nothing about Heroic Envoy spawn rules, loot, counts or
  timers is on this page.
- What is known from elsewhere (not this page):
  - Heroic tier 6.55%, requires Heroic Envoy Milestone (§2.1).
  - Changelog: "Heroic Envoys have been added to /milestone"; "Milestone:
    heroic envoys unlocked on day **21**"; "Upon reaching Heroic Envoys
    /milestone, both /end and Warzone envoys will have a **5% chance to spawn a
    Heroic Envoy alongside them**. In these scenarios, Heroic Envoy Chests will
    spawn in less quantity."; "Heroic Envoy Boss will summon ONLY Heroic Envoys
    upon death." Source: https://wiki.cosmicpe.me/wiki/Changelog
  - Changelog file `docs/ALL-CHANGELOGS-2026-12-11.md` lines 318–321 record the
    same 5% / ONLY-Heroic statements.

### Images — Envoy

- **No images** were listed in the crawled text of this page (no `Images:` footnote
  was returned). Recorded as: no image recovered for this page.

---

# 3 — Heroic Envoy Boss

- **Source:** https://wiki.cosmicpe.me/wiki/Heroic_Envoy_Boss
- **Published:** 2025-03-19T20:54:03Z
- **Status:** Read in full. Short page; quick-facts box + 2 sentences of body text.
  The Top-5 reward list is truncated (see §0.3(6)).

Quick facts (as printed):

- **Health points: 2048HP ♥ × 1024**
- **Armor points: 20 (🛡 × 10)**
- **Attack strength: 50HP ♥ × 25**
- **Spawn behavior: LMS**
- **Rewards: Distributed to Top 5 Damagers**
  - 1. **1x Godly Chest**
  - 2. **1x Godly Chest**
  - (Ranks 3–5: **not listed** on the page as crawled.)

Body text (verbatim):

> "The **Heroic Envoy Boss** is a giant infectious **Plague Bloater** lookalike
> that has buffed attack and offers better rewards. [*clarification needed*]
> Upon death, it spawns **16 exclusive heroic-tier envoys in a 16x16 radius**."

- "See also: Boss: Plague Bloater" (§13).
- Cross-reference: `Bosses` table (§8) also lists Heroic Envoy Boss at **2048 HP**,
  Has Boss Egg: **No**.
- Cross-reference: LMS Timeline (§6/§7): "2024-10-24 — Heroic Envoy Boss now
  spawns at LMS."
- Cross-reference: Faction Points (via `Factions_Overview` search): Heroic Envoy
  Boss **103** base / **140** at Week 6 (§0.3(16)).

### Images — Heroic Envoy Boss

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/d/da/PlagueBloater.webp/400px-PlagueBloater.webp`
  — Boss render: the Plague Bloater model (giant infectious zombie variant) used
  as the Heroic Envoy Boss lookalike. This is the same file as the Plague Bloater
  page's main image (§13). What it adds over the text: the boss is a large
  greenish bloated zombie figure, not a distinct model of its own.
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon used next to the 2048 HP value in the quick-facts box.
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour/shield icon used next to the 20 armour points value.
- Image 4 — `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg`
  — Small disambiguation UI icon (the "See also" marker). No gameplay information.
- **Gap:** Image 3 was **not listed** in the crawl's `Images:` footnote (the
  footnote jumps from Image 2 to Image 4). Its URL / content could not be recovered
  from the crawl. The attack-strength heart icon (♥ × 25) presumably corresponds
  to it, but that is not stated in the crawl — recorded as unrecovered, not assumed.

---

# 4 — KOTH / King of the Hill

- **Sources:** https://wiki.cosmicpe.me/wiki/KOTH and
  https://wiki.cosmicpe.me/wiki/King_of_the_Hill
- **Published:** 2025-03-01T16:24:21Z (both URLs return the same stamp)
- **Status:** Read in full, both URLs.
  **DUPLICATE: the two URLs return byte-identical content (113 lines each).**
  `KOTH` is the short title; `King_of_the_Hill` is the same page under its full
  name — treat as one page, not two sources. Any future edit must be made once.

Infobox:

| Field | Value |
|---|---|
| King of the Hill (KOTH) | |
| Location | `/warp koth` |
| Frequency | Daily (scheduled) |
| Rewards | Combat Equipment (variety; updated biweekly) |

> "The **King of the Hill** or **KOTH** is a daily arena event where contesting
> factions capture a control point for **15 minutes**. Rewards include a variety
> of combat equipment."

## 4.1 Behavior

- "The **first faction within the control point gains control** of the KOTH.
  Enemies must knock or kill the controller to regain access."
- "Controllers must ensure they remain within the control point at all times,
  otherwise **their capture time resets**."
- "Once the countdown reaches **0**, the controller is **combat-tagged for
  15 seconds**. At this stage, enemies still have a chance to overtake the winner
  by killing the controller in the KOTH arena. The event is closed once the
  controlling player **leaves combat**."
  - See §0.3(1): Timeline 2026-03-28 on the same page says a **1-minute** combat
    timer is set on the capturer **upon capturing**.
- "Reward is given in the form of a '**KOTH Lootbag**' upon leaving the arena.
  Loot table can be previewed in-game at any time using **`/koth loot`**."

### Capture Milestones

- "Capture milestones of **10 minutes, 5 minutes, 2 minutes, 1 minute, and
  30 seconds**, are in place to offset the reset time. This means upon regaining
  control, a faction that lost capture at **3-minute mark** will have their
  countdown timer continue from **5 minutes** instead of 15 minutes."
  - Note the worked example: losing at 3 minutes remaining restarts at the
    5-minute milestone (the last milestone passed), not at 3 minutes.

### Monster Siege

- "A siege occurs **every 3 minutes** during which monsters in varying numbers
  and strength are spawned."
- "A buffed '**KOTH Space Demon**' zombie is spawned with **20HP ♥ × 10 HP**,
  **20 (🛡 × 10) armor** protection that deals **6HP ♥ ♥ ♥ to 16HP ♥ × 8 HP**
  damage (varying by capture duration)."
  - The damage string is reproduced exactly as crawled; the heart-icon
    rendering makes the lower bound ambiguous in text form (6HP with 3 heart
    icons). Do not normalise it.

## 4.2 Schedule

"The existing KOTH schedule is as follows:"

| Weekday | Time |
|---|---|
| Monday | **09:00 PM UTC** |
| Tuesday | **09:00 PM UTC** |
| Wednesday | **09:00 PM UTC** |
| Thursday | **08:00 PM UTC** |
| Friday | **10:00 PM UTC** |
| Saturday | **12:00 PM UTC** |
| Sunday | **03:00 PM UTC** |

No timezone other than UTC is given; no second daily slot is listed.

## 4.3 Limitations

Verbatim:

> "Ragdoll, Shockwave, and (Guided) Rocket Escape custom enchantments will not
> function. Knockback is limited to **50%** the normal knockback. Explosive
> Snowballs are banned. Upon death, players cannot return back to the arena for
> **3 minutes**. After **2 deaths**, players are banned from entering. Disguises
> are disabled. Flying is disabled everywhere outside the safezone."

Historical limitations in the Timeline (same page) that differ from the current
list — recorded for the rebuild, do not mix with current rules:

- 2020-07-31: "Loot protection has been disabled in KOTH. Soul enchants cost
  will **DOUBLE** in KOTH. Leadership has been nerfed significantly in KOTH.
  Ragdoll, Shockwave and Rocket Escape have been disabled in KOTH. Flight has
  been disabled within the KOTH arena." + cap 5→10 min, Space Demons every
  4 min, death cooldown 1 min (see §0.3(2)).
- Changelog file lines 745–752, 888–889 record the same 2020 entries.

## 4.4 Gallery (arena maps)

Four arenas are pictured (see Images below):

- Cosmonaut Arena
- Endless Void Arena
- Infernal Abyss Arena
- Mount Olympus Arena

No per-arena capture-time, layout or loot difference is stated on this page.

## 4.5 Timeline (on the KOTH page)

| Date | Entry (verbatim, condensed only by removing duplicated spaces) |
|---|---|
| 2026-03-28 | Bug fix: KOTH awarded the winning faction **2 KOTH points**. Bug fix: KOTH escape phase did not combat tag capturer. KOTH: Upon capturing, a **1-minute combat timer** is now set on the capturer. |
| 2025-02-13 | Loot Tables: Added **quad crystals (high drop chance)** to KOTH Lootbag and Timeless Dragon |
| 2025-02-07 | Loot Tables: Gave **triple crystals a slightly higher drop chance** in KOTH Lootbag and Timeless Dragon. Loot Tables: Gave KOTH Lootbag a **high chance to drop heroic envoy loot** |
| 2024-11-07 | Bug fix: KOTH lootbag gave **2x '0x Air'** upon closing after countdown to 0 |
| 2024-10-24 | Revamped KOTH Lootbag. Increased KOTH Lootbag Items to **10**. Removed KOTH Lootbag from all other loot tables and lootboxes. |
| 2024-02-01 | Bug fix: KOTH rainbow armor rubber-bands when attempting to unequip |
| 2021-10-23 | Bug Fix: Fixed an issue with a KOTH map with no border. |
| 2021-08-22 | Introducing KOTH Milestones: When a faction reaches a milestone and is knocked off, the timer for members of the faction will be restarted from their last-reached milestone! Following the addition of milestones, KOTH capture time has been increased from **10 minutes to 15 minutes**. |
| 2020-07-31 | New KOTH maps have been introduced. KOTH set bonuses have been added. KOTH weapons have been added. KOTH cap timer has been increased from **5 to 10 minutes**. KOTH Space Demons will spawn **every 4 minutes**. KOTH death cooldown has been set to **1 minute** before `/koth warp` can be used again. Loot protection has been disabled in KOTH. Soul enchants cost will DOUBLE in KOTH. Leadership has been nerfed significantly in KOTH. Ragdoll, Shockwave and Rocket Escape have been disabled in KOTH. Flight has been disabled within the KOTH arena. |

- Cross-reference: Faction Points (via `Factions_Overview` search): KOTH
  **2000** base / **10400** at Week 6 (§0.3(16)).
- Cross-reference: changelog file lines 894, 999 note the 2026-03-28 "2 KOTH
  points" entry was listed as a **bug fix** (i.e. awarding 2 points was wrong);
  no correct KOTH point award is stated in the changelogs.

### Images — KOTH / King of the Hill

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/9/99/KOTH.webp/400px-KOTH.webp`
  — Infobox header image for King of the Hill. What it shows beyond the text:
  the KOTH branding / arena key art (no layout or numbers in the image as
  described by the crawl).
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon, used for the KOTH Space Demon's 20 HP.
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon, used for the Space Demon's 20 armour points.
- Image 7 — `https://cdn.wiki.cosmicpe.me/thumb/5/5f/KOTHCosmonaut.webp/321px-KOTHCosmonaut.webp`
  — Gallery: **Cosmonaut Arena**. Caption: "Cosmonaut Arena".
- Image 8 — `https://cdn.wiki.cosmicpe.me/thumb/e/ee/KOTHEndlessVoid.webp/321px-KOTHEndlessVoid.webp`
  — Gallery: **Endless Void Arena**. Caption: "Endless Void Arena".
- Image 9 — `https://cdn.wiki.cosmicpe.me/thumb/6/60/KOTHInfernalAbyss.webp/321px-KOTHInfernalAbyss.webp`
  — Gallery: **Infernal Abyss Arena**. Caption: "Infernal Abyss Arena".
- Image 10 — `https://cdn.wiki.cosmicpe.me/thumb/2/24/KOTHMountOlympus.webp/321px-KOTHMountOlympus.webp`
  — Gallery: **Mount Olympus Arena**. Caption: "Mount Olympus Arena".
- The four arena images are the only source on the page for what the arenas
  look like — the text gives no layout, size or terrain description for any of
  them. Their file names are the only arena identifiers beyond the captions.
- **Gaps:** Images 3, 4, 5, 6 were **not listed** in the crawl's `Images:`
  footnote (it jumps from Image 2 to Image 7). They are the heart icons in the
  Space Demon damage string ("6HP ♥ ♥ ♥ to 16HP ♥ × 8") — presumably repeats
  of the heart icon file — but that is not stated in the crawl, so they are
  recorded as unrecovered, not assumed.

---


# 5 — LMS / Last Man Standing

- **Sources:** https://wiki.cosmicpe.me/wiki/LMS and
  https://wiki.cosmicpe.me/wiki/Last_Man_Standing
- **Published:** LMS URL stamp 2026-12-11T12:23:50Z; Last_Man_Standing stamp
  2025-03-01T16:17:35Z (content identical; only the crawl stamp differs)
- **Status:** Read in full, both URLs.
  **DUPLICATE: the two URLs return identical content (91 lines each).**
  `LMS` is the short title; `Last_Man_Standing` is the same page under its full
  name — treat as one page, not two sources.

Infobox:

| Field | Value |
|---|---|
| Last Man Standing (LMS) | |
| Location | Overworld Warzone |
| Frequency | 24/7 |
| Rewards | Scaling Money / Scaling XP / Quest Tokens / Envoy Loot |

> "The **Last Man Standing (LMS)** is a round arena located in the overworld
> warzone, often close to **`/spawn`**. It is a competitive **24/7** event where
> a player must remain in the arena for as long as possible. Longer durations
> lead to better rewards along with proximity from center."

> "To keep the arena challenging, bosses spawn here occasionally and the
> player's coordinates are broadcasted to everyone within the arena. Details
> including the gamertag, timer, and coordinates of the current LMS winner can
> be viewed via **`/lms`** and **`/lms top`** to list all players currently in
> the arena."

## 5.1 Behavior

- "A timer is activated when a player first enters the arena. The player with
  the longest timer is considered '**the capturer**'."
- "**Leaving, disconnecting, and death will reset player timers back to 0.**"
- "When the capturer's time resets, the next in line is the next top player in
  `/lms top` (i.e., the player with the next highest capture time)."
- "**There is no timer cap**, meaning players may capture the LMS for as long as
  they like, and reap greater rewards with time."
- "**Bosses spawn every hour** regardless of whether there are players within
  the arena. **Only one boss may exist in the arena at a time.**"

*LMS Boss Chances* (table on the page — chances sum to 100.01% as printed:
29.27+29.27+29.27+9.76+2.44 = 100.01):

| Boss | Spawn Chance |
|---|---|
| Brood Mother | **29.27%** |
| King Slime | **29.27%** |
| Undead Assassin | **29.27%** |
| Plague Bloater | **9.76%** |
| Yijki World Destroyer | **2.44%** |

- Heroic Envoy Boss and Timeless Dragon are **not** in this table, even though
  the Timeline (below) says the Heroic Envoy Boss "now spawns at LMS"
  (2024-10-24). No chance is given for it on this page.

## 5.2 Rewards

- "Scaling rewards (**money and XP**) are accumulated **every minute** the
  capturer spends in the arena. These are both **directly applied to the
  player's account (no money note or XP bottles are given)**."
- "Value from scaling rewards depends on two factors — **time spent in the
  arena, and proximity from the center** of the arena (see table below)."
- "An **Elite, Ultimate, or Legendary envoy chest spawns every 5 minutes**
  around the location of the capturer."
  - Note: Timeline 2023-10-27 says "LMS envoys now feature chests from **Elite
    to Godly** tier" — the Rewards body text lists only Elite/Ultimate/Legendary.
    Both recorded; see §5.4.
- "There is a **per-player daily bonus quest** whereby players can earn up to
  **2x quest tokens**, given **every 5 minutes** the player spends."
  - No base quest-token amount per 5 minutes is given on this page.

*Scaling Factor* (table on the page):

| Distance | Multiplier |
|---|---|
| >25 blocks | **1.0x** |
| >10 blocks | **1.1x** |
| >5 | **1.25x** |
| otherwise | **1.5x** |

- The table is reproduced exactly as printed, including the inconsistent labels
  (">25 blocks", ">10 blocks", ">5" with no unit, "otherwise"). Read literally,
  the bands overlap (e.g. >25 blocks is also >10 blocks); the wiki does not
  state whether the bands are meant as nearest-band / distance-from-centre
  ranges. Do not "fix" the bands without a decision. The intended reading is
  presumably: ≤5 blocks from centre = 1.5x, 5–10 = 1.25x, 10–25 = 1.1x,
  >25 = 1.0x — but that is an inference, **not** what the page prints.
- No base money/XP-per-minute figure is given anywhere on this page, so the
  absolute reward cannot be derived from the wiki alone.

## 5.3 Limitations

> "Few following restrictions will be set upon entering the LMS arena. All
> restrictions are lifted on leaving the arena. The following restrictions
> apply to participants:"

- "**No disguises:** Any equipped disguise will be reset upon entering."
- "**No flight:** All flying players will fall to the ground."
- "**Knockback (from Knockback enchantment) is limited.**" (No percentage is given.)

## 5.4 Timeline (on the LMS page)

| Date | Entry |
|---|---|
| 2024-10-24 | Heroic Envoy Boss now spawns at LMS |
| 2023-10-27 | Added Most /lms Envoys Broken. LMS envoys now feature chests from **Elite to Godly** tier |
| 2020-07-31 | Warzone LMS: A new event which requires both strength and endurance to be the Last Man Standing. To become the LMS you must defeat or knock off everyone that has been in the arena longer than you. The person who survives the longest is announced in the Global Chat. You must also **keep moving otherwise your multipliers will reset!** |

- See §0.3(5): the "keep moving" rule and the "EXP **or** Money" wording are in
  the 2020 changelog entry but **not** in the current Behaviour/Rewards text.
- Changelog file lines 760–763 record the same 2020 entry, including
  "LIMITATIONS: Similar to KOTH enchants like Obliterate are limited within the
  LMS arena. Flight is disabled within the LMS arena. The hourly warzone boss
  will spawn on/near the LMS player. Disguises are disabled in LMS arena." —
  the Obliterate limitation and the "hourly warzone boss will spawn on/near the
  LMS player" detail are **not** on the current LMS page.

### Images — LMS / Last Man Standing

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/0/0c/LMS.webp/400px-LMS.webp`
  — Infobox header image for Last Man Standing. What it shows beyond the text:
  the LMS branding / arena key art. No arena layout, dimensions or coordinates
  are visible in the image as described by the crawl; the text is the only
  source for "round arena … often close to /spawn".
- **No other images** were listed for this page. In particular there is no
  arena map, no scaling-factor diagram and no boss image on this page.

---

# 6 — Outpost

- **Source:** https://wiki.cosmicpe.me/wiki/Outpost
- **Published:** 2025-03-17T19:24:17Z
- **Status:** Read in full — 130 lines. The most detailed event page in this set
  (capture states, monster stats/loot, three map configurations with full
  reward/limitation lists).

Infobox:

| Field | Value |
|---|---|
| Outpost | |
| Location | `/warp outpost` |
| Frequency | 24/7 |
| Rewards | Multipliers / Combat Buffs / Rate Buffs / Vanilla Enchantment Books / Potions / Splash Potions |

> "An **Outpost** is a **24/7** contestable KOTH style PvP and PvE space station
> that is accessible only using **`/warp outpost`**. The main objective is for
> factions to capture the control point by maintaining possession. Conquering
> faction maintains rewards for the duration the outpost remains in their control."

## 6.1 Gameplay

- "Players spawn in a **spaceship with a tunnel** leading to the outpost."
- "Factions must possess control of the outpost while dodging enemy factions
  and monsters."
- "**Dying anywhere in or around the outpost puts players on a deathban,
  preventing them from entering for 8 minutes.**"
- "**A faction may control only 1 outpost at a time.**"
- "Upon gaining control, members of the faction are **teleported to the
  outpost's sell room (located above the control point)**. Successive
  reentrances to the outpost will teleport winning faction to the sell room
  rather than the outpost's spawn point."

## 6.2 Capture

- "Control of an outpost is secured by standing in the control point which
  increases the capture percentage by **0.2% per 2 seconds per capturer**."
  - At that rate one capturer alone takes 1000 seconds (16 min 40 s) to go
    0→100% — arithmetic from the wiki's own rate, not a wiki-stated duration.
- "**Outpost Mask** and the **Outpost Control faction upgrade** can further
  speed up the time to capture." (No speed-up amounts given.)
- "If an outpost is captured by another faction, their control must first be
  released which results in **double the capture time**."

*Outpost Capture States* (table on the page):

| Status | Description |
|---|---|
| Idle | No attackers. No defenders. Not under control by any faction. |
| Capturing | Not under control by any faction. Being captured by a faction. |
| Securing | Being further captured by the faction who controls the outpost. |
| Contested | Two players from different factions are on the control point. |
| Under Attack | In control by a faction. Being released by another faction. |
| Controlled | Under control of a faction. Not being captured. |

- Stronghold (§9) states it "share[s] the same capture states as outposts".

## 6.3 Monsters

- "Monsters spawn occasionally around the control point in **droves of up to 4**
  and come in **3 types** — a spider, a skeleton, and a zombie. They drop custom
  loot on death."
- "**Spiders** spawn with **50HP ♥ × 25 HP** and **0 (🛡) armor** protection."
- "**Zombies and skeletons** spawn with **20HP ♥ × 10 HP** and either
  **15 (🛡 × 7.5)** or **20 (🛡 × 10)** armor protection."
  - The wiki does not say which of zombies/skeletons gets 15 and which gets 20.
- "**All of them deal 16HP ♥ × 8 HP damage.**"
- "Monsters will **not spawn during 'Under Attack' and 'Capturing' states**."

*Outpost Monster Loot Table* (table on the page):

| Item Group | Item List |
|---|---|
| Weapon | Diamond Sword with **Sharpness I-V, Unbreaking I-V, and Looting III** |
| Enchanted Book | **Bane of Arthropods, Smite, and Respiration** |
| Potion | **Fire Resistance I (03:00), Fire Resistance I (08:00), Regeneration I (00:45), Regeneration I (02:00), Regeneration II (00:22), Speed I (08:00), Speed II (01:30), Strength I (08:00), Strength II (01:30), Water Breathing I (03:00), Water Breathing I (08:00)** |
| Splash Potion | **Fire Resistance I (03:00), Fire Resistance I (08:00), Regeneration I (00:45), Regeneration I (02:00), Regeneration II (00:22), Speed I (08:00), Speed II (01:30), Strength I (08:00), Strength II (01:30)** |

- No drop chances / weights are given for any monster-loot entry.

## 6.4 Map configurations

> "Outpost maps come with varying limitations and rewards. Maps are ranked by
> difficulty and rewards offered (easiest being **Trainee** and the most
> difficult being **Vanilla**)."

*List of Available Outposts* — reproduced exactly as printed (the wiki's
run-together reward/limitation strings are separated here with `; ` for
readability only — no words were added or removed):

| Outpost | Rewards | Limitations |
|---|---|---|
| **Trainee Outpost** | **1.25x XP**; **1.25x mcMMO**; **2x Mobs from Spawners**; **$25,000 /f money per 5m**; **-35% /alchemist cost**; Custom Sell Signs; **+10% DMG to players in heroic armor**; Larger /f map for members; **+7.5% chance to bypass Heroic Armor defensive buffs** | **≤ Unique enchantments**; **No Armor Set Bonuses/Crystals**; **No Masks (except Monopoly, Outpost)**; **No Pets**; **No Item Mods**; **Deathban** |
| **Hero Outpost** | **1.5x XP**; **1.5x mcMMO**; **+10% Book Success**; **-25% Book Destroy**; Custom Sell Signs; **2x Loot Multiplier in /warp end**; **+10% Soul Enchant Damage** | **≤ Elite enchantments**; **No Armor Set Bonuses**; **Deathban** |
| **Vanilla Outpost** | **1.75x XP**; **1.75x mcMMO**; **1.5x Mobs from Spawners**; **200% Tinkerer XP Payout**; **+10% Black Scroll Return**; **7x Faction Points per 1h**; OP Custom Sell Signs; **7.5% chance to block incoming Soul Enchant Damage** | **No Custom Enchantments**; **No mcMMO**; **No Golden Apples**; **No Armor Set Bonuses/Crystals**; **No Masks (except Monopoly, Outpost)**; **No Pets**; **No Item Mods**; **Deathban**; **Regeneration Potions heal 75% less** |

Notes on the table:

- "Deathban" in the Limitations column is the 8-minute deathban from §6.1.
- Vanilla "200% Tinkerer XP Payout" = 2x; see §0.3(13) — the 2026-03-28
  changelog bug fix says Vanilla gave 3x instead of 2x, so 200% is the
  corrected value.
- Trainee "$25,000 /f money per 5m" — per 5 minutes, to the faction.
- Vanilla "7x Faction Points per 1h" — per 1 hour.
- No capture-time, player-count or per-map monster difference is stated.

## 6.5 Timeline (on the Outpost page)

| Date | Entry |
|---|---|
| 2026-03-28 | Bug fix: Outpost (Vanilla) gave **3x XP from /tinkerer instead of 2x**. Bug fix: Outpost (Vanilla, Trainee) spawner reward made rates slower instead of faster |
| 2023-10-27 | Trainee Outpost: **7.5% Chance to bypass Heroic Armor defensive buffs**. Hero Outpost: **+10% Soul Enchant Damage**. Vanilla Outpost: **7.5% Chance to block Incoming Soul Enchant Damage** |
| 2021-05-09 | Bug Fix: Outpost Mask and Monopoly Mask not working in any outposts. Bug Fix: Vanilla and Trainee outposts no longer allow item mods. |
| 2021-04-13 | **/citem, /cbrag, /bah and /jp are now usable in outposts.** |
| 2020-09-24 | Fixed an issue at Hero Outpost where the Safezone region was incorrect. |
| 2020-07-31 | Outposts: A new **24H** active event which sports capturable and controllable outposts that boast specific 3 tiers of rewards which benefit an entire faction: [list truncated in the page Timeline as crawled] |

- Changelog file lines 39–40, 418, 1000 record the same 2026-03-28 and
  2023-10-27 Outpost entries.

### Images — Outpost

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/6/67/Outpost.webp/400px-Outpost.webp`
  — Infobox header image for Outpost (space-station key art).
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (monster HP: spider 50 HP, zombie/skeleton 20 HP).
- Image 2 — `https://cdn.wiki.cosmicpe.me/f/fa/Empty_Armor_%28icon%29.webp`
  — Empty-armour icon (spider 0 armour).
- Image 4 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon (zombie/skeleton 15 / 20 armour).
- Image 7 — `https://cdn.wiki.cosmicpe.me/thumb/0/0a/TraineeOutpost.png/300px-TraineeOutpost.png.webp`
  — **Trainee Outpost** map image (in the map-configurations table). What it
  adds: the visual identity / layout thumbnail of the easiest outpost.
- Image 8 — `https://cdn.wiki.cosmicpe.me/thumb/5/57/HeroOutpost.webp/300px-HeroOutpost.webp`
  — **Hero Outpost** map image.
- Image 9 — `https://cdn.wiki.cosmicpe.me/thumb/3/3e/VanillaOutpost.png/300px-VanillaOutpost.png.webp`
  — **Vanilla Outpost** map image (hardest outpost).
- Image 10 — `https://cdn.wiki.cosmicpe.me/thumb/3/38/OutpostSpawn.jpeg/321px-OutpostSpawn.jpeg.webp`
  — Gallery: "**Outpost spawn**" — the spaceship spawn / tunnel area described
  in §6.1. This is the only visual record on the page of the spawn spaceship.
- Image 11 — `https://cdn.wiki.cosmicpe.me/thumb/6/6a/OutpostMonster.jpeg/321px-OutpostMonster.jpeg.webp`
  — Gallery: "**Enemy being attacked by monsters**" — shows outpost monsters
  in combat with a player; the only image of the spider/skeleton/zombie
  monsters in situ.
- Image 12 — `https://cdn.wiki.cosmicpe.me/thumb/5/58/OutpostSellRoom.jpeg/321px-OutpostSellRoom.jpeg.webp`
  — Gallery: "**Sell room**" — the sell room above the control point (§6.1);
  the only visual record of the sell-room / custom sell signs location.
- **Gaps:** Images 3, 5, 6 were **not listed** in the crawl's `Images:` footnote
  (it jumps 2 → 4, and 4 → 7). They are presumably the repeated heart/armour
  icons in the monster stat lines, but that is not stated in the crawl — recorded
  as unrecovered, not assumed.

---

# 7 — Stronghold

- **Source:** https://wiki.cosmicpe.me/wiki/Stronghold
- **Published:** 2025-03-27T23:14:06Z
- **Status:** Read in full — 92 lines.

Infobox:

| Field | Value |
|---|---|
| Stronghold | |
| Location | **Infernal (5000x, 5000z)**; **Frozen (-5000x, -5000z)**; **Abyssal (255x, 5z, end)** |
| Frequency | 24/7 |
| Rewards | Combat Perks / Faction Points / Multipliers / KOTH Loot |

> "A **Stronghold** is a fort with **4 entrances** and a control point at its
> center. The controlling faction gains access to a loot room consisting of a
> **replenishing loot chest**. Additional rewards in the form of multipliers and
> combat perks are also given."

## 7.1 Gameplay

- "A stronghold is physical location where players must **walk to on foot
  (`/warp` is not an option)**."
- "Each stronghold has **4 walls located perpendicular to the capture point**."
- "Control of a stronghold is secured by standing in the control point which
  increases the capture percentage by **0.11% per second per capturer**."
  - At that rate one capturer alone takes ~909 seconds (~15 min 9 s) to go
    0→100% — arithmetic from the wiki's own rate, not a wiki-stated duration.
- "**Stronghold Mask** and the **Royal Crown item mod** can further speed up
  the time to capture." (No speed-up amounts given.)
- "Strongholds **share the same capture states as outposts**." (See §6.2 table:
  Idle / Capturing / Securing / Contested / Under Attack / Controlled.)

### Rewards

- "Upon gaining control, a faction may use any of the **`[Loot Room]` signs**
  located across the stronghold and collect loot from a replenishing chest."
- "The chest **replenishes loot once every 2 hours** with **KOTH loot**."
- "Additional rewards differ based on the map configuration and come in the
  form of multipliers, combat perks, and more."

### Defense: Wall repairing

- "Controlling faction can barricade the 4 entrances using **normal durability
  blocks (e.g., stone, glass, wool, etc.)** and thereby buy themself some time
  to defend."
- "Blocks have a durability of **15 points**, meaning attackers must **break a
  block 15 times** to have the block actually break."
- "This can be sped up using **Chain Belt** or **Easter Basket** item mods."
  (No speed-up amount given.)

### Limitations

> "A faction **cannot control more than 1 stronghold at a time**. **Flying is
> disabled around the control point.** **`/sethome` and `/tpa` are disabled.**
> **Ender pearls do not function**, however the **Jelly Roll item mod bypasses**
> this restriction."

## 7.2 Map configurations

> "Stronghold maps come with varying pool of rewards. Strongholds located in
> overworld have a **16 chunk of protected land buffer** surrounding them."

*List of Available Strongholds* — reproduced exactly (run-together strings
separated with `; ` for readability only):

| Stronghold | Rewards |
|---|---|
| **Infernal (5000x, 5000z, overworld)** | **Fly everywhere regardless of rank**; **-10% /enchanter discount**; **No /ah Tax**; **1,399 Faction Points / Loot every 2 hours (refill in: 30m 49s)**; **+15% DMG to players in heroic armor**; **Immune to Tombstone** |
| **Frozen (-5000x, -5000z, overworld)** | **+20% Faction Point multiplier**; **Higher /sell price (Emerald Block, Gold Block, Iron Block)**; **-2.5% Coin Flip Tax**; **+10% bonus /jackpot tickets**; **1,399 Faction Points / Loot every 2 hours (refill in: 30m 49s)**; **Immune to Abyssal Stronghold Perks** |
| **Abyssal (255x, 5z, end)** | **Negate ALL ENEMY Armor Set Bonuses**; **33% Chance to negate Monopoly Effect**; **1.5x Custom Block Generator Output**; **10% Mob Spawner Spawn Rates**; **1,399 Faction Points / Loot every 2 hours (refill in: 30m 49s)** |

- "1,399 Faction Points / Loot every 2 hours" is identical for all three
  strongholds. "(refill in: 30m 49s)" is a snapshot countdown — see §0.3(14).
- Frozen "-2.5% Coin Flip Tax" matches the changelog: "tax rate after capturing
  the Frozen stronghold is reduced by 2.5%" (2023-10-27; changelog file line 408).
- The Abyssal "10% Mob Spawner Spawn Rates" is printed without a direction
  (+10% or −10% is not stated). Recorded verbatim.

## 7.3 Timeline (on the Stronghold page)

| Date | Entry |
|---|---|
| 2025-01-23 | Bug Fix: Yeti '**50% Phoenix Feather Negation**' would work against Abyssal stronghold capturers |
| 2024-11-07 | Frozen stronghold perk is no longer restricted to /end. Tweaked progression algorithm for faction points from bosses, envoys, and stronghold |
| 2024-02-01 | Strongholds under attack will periodically warn the previous capturer of the progress regardless of whether they are near the stronghold |
| 2023-10-27 | Tax rate after capturing the Frozen stronghold is reduced by **2.5%**. Added new stronghold reward: Infernal Stronghold — **Immune to Tombstone**. Added new stronghold reward: Frozen Stronghold — **Immune to Abyssal Stronghold Perks while in /end**. Vengeance Mask's perk (Immune to Abyssal Stronghold Perks in /end) only works while in /end |
| 2021-08-16 | Added Strongholds: Strongholds are physically located capture points in the world featuring rewards for all members of the controlling faction. Use **/stronghold** (or the short-hand **/sh**) command to view more info about strongholds. Added Stronghold Mask |

- Changelog file lines 475, 285, 288, 378, 419–420 record the same entries.
- Command: **`/stronghold`** (short-hand **`/sh`**) — to view more info about
  strongholds. This command is stated in the Timeline, not in the body text.

### Images — Stronghold

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/1/18/Stronghold.webp/400px-Stronghold.webp`
  — Infobox header image for Stronghold (fort key art).
- Image 1 — `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg`
  — Disambiguation UI icon at the top of the Gameplay section. No gameplay information.
- Image 2 — `https://cdn.wiki.cosmicpe.me/thumb/a/af/StrongholdInfernal.webp/300px-StrongholdInfernal.webp`
  — **Infernal** stronghold map image (in the map-configurations table).
- Image 3 — `https://cdn.wiki.cosmicpe.me/thumb/0/0d/StrongholdFrozen.webp/300px-StrongholdFrozen.webp`
  — **Frozen** stronghold map image.
- Image 4 — `https://cdn.wiki.cosmicpe.me/thumb/6/6d/StrongholdAbyssal.webp/300px-StrongholdAbyssal.webp`
  — **Abyssal** stronghold map image (the End stronghold).
- Image 5 — `https://cdn.wiki.cosmicpe.me/thumb/2/20/StrongholdControlPoint.webp/321px-StrongholdControlPoint.webp`
  — Gallery: "**Control point**" — the only visual record on the page of what a
  stronghold control point looks like.
- Image 6 — `https://cdn.wiki.cosmicpe.me/thumb/8/8e/StrongholdWall.webp/321px-StrongholdWall.webp`
  — Gallery: "**A barricaded defense wall**" — shows a barricaded entrance (§7.1
  wall repairing); the only image of the 15-durability block barricade mechanic.
- The three map images are the only source on the page for the visual
  difference between Infernal / Frozen / Abyssal; the text gives coordinates
  and rewards only.

---


# 8 — Bosses (index page)

- **Source:** https://wiki.cosmicpe.me/wiki/Bosses
- **Published:** 2026-12-11T11:37:08Z
- **Status:** Read in full — 38 lines. **Current revision is a summary/table
  page only.** The per-boss abilities/rewards sections that existed in older
  revisions (e.g. 2025-02-27, oldid=518/519) have been removed from the current
  page; detail now lives on the individual boss pages (§9–§13, §15).

> "**Bosses** are strong, aggressive mobs that have varying attack and defense
> strategies. They drop loot that is required to advance as a faction. A boss
> spawns periodically in the **LMS** but can be forecefully [sic] summoned with
> boss eggs. A **server-wide broadcast is sent upon every boss summon along with
> exact spawn coordinates** of the boss."

## 8.1 Boss Egg

> "A boss egg is a physical item used to summon a certain boss. Boss eggs can
> only be used in **warzone regions of the overworld and the nether**, and
> require **sufficient space** in the environment. A player may summon **up to
> 3 active bosses at a time**. Boss Eggs can be obtained from **high tier
> envoys, ultimate/legendary/godly chests, KOTH, and certain cosmic crates**."

## 8.2 List of available bosses

*List of Bosses* (table on the current page):

| Boss Name | Health | Has Boss Egg |
|---|---|---|
| **Brood Mother** | **1500HP ♥ × 750 HP** | Yes |
| **King Slime** | **1500HP ♥ × 750 HP** | Yes |
| **Undead Assassin** | **2000HP ♥ × 1000 HP** | Yes |
| **Plague Bloater** | **2000HP ♥ × 1000 HP** | Yes |
| **Yijki World Destroyer** | **2000HP ♥ × 1000 HP** | Yes |
| **Timeless Dragon** | **2000HP ♥ × 1000 HP** | No |
| **Heroic Envoy Boss** | **2048HP ♥ × 1024 HP** | No |

- Note the naming difference: the table says "**Yijki World Destroyer**"
  (no comma, no "The"); the individual page (§15) and the LMS table (§5.1)
  use the same form, while the old `Bosses` revision headings said
  "**Yijki, The World Destroyer**". Both forms refer to the same boss.
- The Timeless Dragon row links to `Timeless_Dragon` (§15); the Heroic Envoy
  Boss row links to `Heroic_Envoy_Boss` (§3).

### Images — Bosses

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/0/00/Boss_banner.webp/400px-Boss_banner.webp`
  — Header banner image for the Bosses page (boss key art).
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon used next to the HP values in the boss table.
- **Gap:** the crawl's `Images:` footnote for this page lists only Images 0–1.
  The table contains one heart icon per boss row (Images 2–7 in the page
  numbering, presumably repeats of the same heart file), but their URLs were
  **not** returned in the crawl footnote — recorded as unrecovered, not assumed.

---

# 9 — Brood Mother

- **Source:** https://wiki.cosmicpe.me/wiki/Brood_Mother
- **Published:** 2025-03-08T20:00:47Z
- **Status:** Read in full — 89 lines.

Quick facts:

- **Health points: 1500HP ♥ × 750**
- **Armor points: 20 (🛡 × 10)**
- **Attack strength: 16HP ♥ × 8**
- **Spawn behavior: Boss Eggs, LMS**
- **Rewards — Distributed to the top 5 damagers:**
  - 1. **1x Ultimate Chest**
  - 2. **1x Ultimate Chest**
  - 3. **1x Ultimate Chest**
  - 4. **1x Ultimate Chest**
  - 5. **1x Ultimate Chest**

> "The **Brood Mother** is a big spider boss that attacks and inflicts enemies
> with poison effect. It naturally spawns at the **LMS** but may be spawned
> manually using boss eggs. The Brood Mother is **immune to fire damage
> including damage from lava**."

## 9.1 Attacks

"Melee damage is the main attack strategy of the Brood Mother."

*Brood Mother Attack Strategies* (table on the page):

| Strategy | Description |
|---|---|
| Melee | **16HP ♥ × 8 HP** melee damage inflicted when enemies approach within the attack range. |
| Minions | **Up to 4 alive minions** may exist at any given time. Each minion spawns with **20HP ♥ × 10 HP**, moves **50% faster**, and is **1/3rd the size** of the Brood Mother. Minions also inflict a higher **20HP ♥ × 10 HP** melee damage. When melee damage is dealt, there is a **33% chance** for each of the following status effects to apply **independently** — **Poison I (5 seconds), Nausea I (5 seconds), and Blindness I (3 seconds)**. |
| Poison Effect | **33% chance** to inflict Area of Effect **Poison II (5 seconds)** to all players in **3.5x radius every 2.5 seconds**. |
| Cobweb Trap | **33% chance** to spawn **3x3 cobweb** at the feet of every player in a **3.5x radius every 10 seconds**. Cobwebs slow down player's movement and **despawn after 5 seconds**. |

- Note: "3.5x radius" is printed with an `x`, not "blocks" — reproduced verbatim.
- Old `Bosses` revision (2025-02-27) summarised the same abilities as:
  "Summons an army of cave spider minions and cobwebs within the surrounding
  proximity" and rewards "Up to 5 Ultimate Space Chests" — superseded by the
  current Top-5 table above (see §0.3(15)).

## 9.2 Dialogs

"The Brood Mother occasionally sends messages in chat and during specific
events. These messages can be distinguished by the boss's name — all messages
are prefixed with '**Brood Mother >>**'."

*Brood Mother Dialogs*:

| Occasion | Dialog |
|---|---|
| Spawned to Player | *Have you ever wondered why you're afraid of spiders?* |
| Enemy <2HP ♥ HP | *One bite, and you'll be mine.* |
| Minion Summoned | *Go my children, devour their very souls!* |
| Trapped in Cobweb | *Feel the despair wash over you, for you have fallen into my trap.* |
| Poisoned | *You have been poisoned!* |
| Death | *HOW IS THIS POSSIBLE? The Brood Mother, ME, defeated by infidels such as yourselves?!* |

## 9.3 Fight Strategy

> "Brood Mother is the **easiest boss to fight** on CosmicPE. Melee damage is
> the fastest way to win the fight. Poison effect will be the biggest challenge
> when fighting the boss. Boots with **Ender Walker** give you the best defense
> strategy against the boss's lingering effects. Equip enough **ender pearls**
> and **healing splash potions** as the melee damage is rather high."

- Cross-reference: Faction Points — Brood Mother **93** base / **120** at Week 6
  (§0.3(16)). LMS spawn chance **29.27%** (§5.1).

### Images — Brood Mother

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/7/76/BroodMother.webp/400px-BroodMother.webp`
  — Main boss render: a big spider — the Brood Mother. What it adds over the
  text: the boss's appearance (large spider model, dark colouring); the text
  alone says only "big spider boss".
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (1500 HP in quick facts).
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon (20 armour points).
- Images 3–7 in the page numbering are the heart icons in the attack table
  and the "<2HP" dialog row; their URLs were **not** listed in the crawl's
  `Images:` footnote (it lists only Images 0–2). Recorded as unrecovered, not
  assumed — presumably repeats of the heart-icon file.

---

# 10 — King Slime

- **Source:** https://wiki.cosmicpe.me/wiki/King_Slime
- **Published:** 2025-03-08T20:03:38Z
- **Status:** Read in full — 105 lines.

Quick facts:

- **Health points: 1500HP ♥ × 750**
- **Armor points: 0 (🛡)**
- **Attack strength: 22HP ♥ × 11**
- **Spawn behavior: Boss Eggs, LMS**
- **Rewards — Distributed to Top 5 Damagers:**
  - 1. **1x Legendary Chest**
  - 2. **1x Legendary Chest**
  - 3. **1x Ultimate Chest**
  - 4. **1x Ultimate Chest**
  - 5. **1x Ultimate Chest**

> "The **King Slime** boss is a large-sized slime shape-shifter mob that
> performs jump attacks and summons player traps. It naturally spawns at the
> **LMS** but may be spawned manually using boss eggs."

## 10.1 Attacks

- "Melee jump-damage is the main attack strategy of the King Slime. Unlike
  vanilla, the King Slime attacks both — by and *while* jumping at the target."
- "The King Slime has a **50% chance every 10 seconds to shape-shift** between
  its slime mode and (a buffed) **magma mode** where it turns into a magma cube."
- "When the King Slime shape-shifts, his minions will too. In magma mode, the
  King Slime is **fireproof and immune to projectile damage**."

*King Slime Attack Strategies* (table on the page):

| Strategy | Description |
|---|---|
| Melee | **22HP ♥ × 11 HP** melee damage inflicted from jump-attacks when enemies approach within the attack range. |
| Minions | **Up to 8 (or 4 when in Magma mode)** alive minions may exist at any given time. Each minion spawns with **20HP ♥ × 10 HP** and is **half the size** of the King Slime. Minions **do not inflict any melee damage**. In **Slime mode**, minions **heal the King Slime by 5HP ♥ ♥ ♥ every 2 seconds**. In **Magma mode**, minions **explode** when an enemy approaches within its **4-block vicinity** and deals anywhere between **2.4HP ♥ × 1.2 HP to 16HP ♥ × 8 HP** damage relative to distance of enemy from the explosion. |
| Suffocation Chamber | Depending on the mode, the King Slime may trap enemies in a **water (slime mode)** or a **lava (magma mode)** glass chamber. The glass **despawns after 5 seconds** and usually cannot be broken as the King Slime cannot be spawned outside protected territory. In a water trap, the enemy's air supply and breathing are nulled, effectively beginning to drown them instantly. |

## 10.2 Dialogs

Prefixed with "**King Slime >>**".

| Occasion | Dialog |
|---|---|
| Spawned to Player | *Ah, so you are {player}, the infamous slime killer. Prepare to meet your doom!* |
| Enemy <2HP ♥ HP | *Are you challenging my rule?* |
| Minion Summoned | *Come to me my children, heal me so we can crush these Cosmonauts!* / *Explosive slimes, attack these cosmonaut scum!* |
| Trapped in Chamber | *Breathe it in!* |
| Random | *Behold the power of the Slime King!* / *You have slayed your last slime.* |
| Death | *You... have defeated me.* |

## 10.3 Fight Strategy

> "Despite having a higher attack damage, the King Slime can be defeated quicker
> than the **Brood Mother** as it has **no armor protection**. Use a **Rage**
> enchanted weapon and wear an **Obsidianshield chestpiece** so its lava trap
> has no effect."

- Cross-reference: Faction Points — King Slime **100** base / **125** at Week 6
  (§0.3(16)). LMS spawn chance **29.27%** (§5.1).

### Images — King Slime

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/0/0d/KingSlime.png/400px-KingSlime.png.webp`
  — Main boss render: a large slime (King Slime in slime mode).
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (1500 HP).
- Image 2 — `https://cdn.wiki.cosmicpe.me/f/fa/Empty_Armor_%28icon%29.webp`
  — Empty-armour icon (0 armour points — the only boss in this set with 0 armour).
- Image 8 — `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp`
  — Half-heart icon, used in the minion-heal value (5 HP rendered with heart icons).
- Image 12 — `https://cdn.wiki.cosmicpe.me/thumb/4/42/KingSlime_Magma.png/201px-KingSlime_Magma.png.webp`
  — Gallery: "**In Magma mode**" — the King Slime as a magma cube. This is the
  only visual record of the buffed magma form; the text describes the
  shape-shift but the image shows the colour/form change.
- Image 13 — `https://cdn.wiki.cosmicpe.me/thumb/e/ee/KingSlime_WaterTrap.jpeg/321px-KingSlime_WaterTrap.jpeg.webp`
  — Gallery: "**Player in a water chamber**" — the Suffocation Chamber trap in
  slime mode, showing the glass chamber around a player.
- Image 14 — `https://cdn.wiki.cosmicpe.me/thumb/8/8d/KingSlime_LavaTrap.jpeg/321px-KingSlime_LavaTrap.jpeg.webp`
  — Gallery: "**Lava trap suffocating a player**" — the Suffocation Chamber in
  magma mode (lava glass chamber).
- **Gaps:** Images 3–7 and 9–11 were **not listed** in the crawl's `Images:`
  footnote. They are the heart / half-heart icons in the attack table and
  dialog rows — recorded as unrecovered, not assumed.

---

# 11 — Plague Bloater

- **Source:** https://wiki.cosmicpe.me/wiki/Plague_Bloater
- **Published:** 2025-03-08T20:04:13Z
- **Status:** Read in full — 100 lines.

Quick facts:

- **Health points: 2000HP ♥ × 1000**
- **Armor points: 20 (🛡 × 10)**
- **Attack strength: 25HP ♥ × 12.5**
- **Spawn behavior: Boss Eggs, LMS**
- **Rewards — Distributed to Top 5 Damagers:**
  - 1. **1x Legendary Chest**
  - 2. **1x Legendary Chest**
  - 3. **1x Legendary Chest**
  - 4. **1x Legendary Chest**
  - 5. **1x Legendary Chest**

> "The **Plague Bloater** is a giant infectious zombie variant that performs
> high melee and tick damage. It naturally spawns at the **LMS** but may be
> spawned manually using boss eggs."

## 11.1 Attacks

- "The Plague Bloater largely relies on its plague 'carriers' to deal damage.
  Melee damage and damage by its carriers are equally the main source of attacks."
- "The Plague Bloater is **immune to projectile damage**."

*Plague Bloater Attack Strategies* (table on the page):

| Strategy | Description |
|---|---|
| Melee | **25HP ♥ × 12.5 HP** damage inflicted onto enemies using hand. |
| Minions | Summons a group of **6 minions** — each spawning with **20HP ♥ × 10 HP**, **20 (🛡 × 10) armor** points, and **150% its speed**. Attacks deal **12HP ♥ × 6 HP** damage to enemies. |
| Bomb | Spawns **6 TNTs** nearby that deal an **8x8x8 area-of-effect radiation** damage to enemies. Radiation deals **1HP ♥ HP damage every 0.5 seconds (bypassing armor protection)**. |
| Ghast Carrier | Summons a ghast that shoots bombs. |
| Infection | **50% chance every 3 seconds** to infect nearby enemies with **Poison IV (2.5 seconds)**. Each enemy has a **33% chance** to be infected by **Blindness I (2.5 seconds)** in addition. |

- No per-bomb damage, ghast damage, or bomb cooldown is given on this page.

## 11.2 Dialogs

Prefixed with "**Plague Bloater >>**".

| Occasion | Dialog |
|---|---|
| Spawned to Player | *Your presence irritates me, I shall turn you to dust!* |
| Minion Summoned | *Go forth my Plague Carriers, defile this land with the power of the plague.* |
| Bomb Dropped | *Plague Bomb Dropped* |
| Enemy Blinded | *Come, breathe in my black fog and see your body crumble.* |
| Enemy Poisoned | *You've been infected!* |
| Random | *You cannot kill a plague.* / *If you had not committed great offenses, the galaxy would not have sent a curse as vile as me upon you.* |
| Shot by Bow | *Those arrows don't pierce my thick skin!* |
| Death | *Arggh.. I suppose this planets time has not yet come... I will.. return.* |

- See §0.3(10): the "Spawned to Player" line is identical to the Undead
  Assassin's (§14).
- Cross-reference: Faction Points — Plague Bloater **102** base / **140** at
  Week 6 (§0.3(16)). LMS spawn chance **9.76%** (§5.1).

### Images — Plague Bloater

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/d/da/PlagueBloater.webp/400px-PlagueBloater.webp`
  — Main boss render: giant infectious zombie variant. **This is the same file
  used as the Heroic Envoy Boss image (§3)** — the wiki reuses the Plague
  Bloater render for the Heroic Envoy Boss, which is consistent with the text
  ("a giant infectious Plague Bloater lookalike").
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (2000 HP).
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon (20 armour).
- Image 8 — `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp`
  — Half-heart icon, used in the Bomb radiation value (1 HP).
- Image 9 — `https://cdn.wiki.cosmicpe.me/thumb/b/b1/PlagueBloater_Melee.webp/270px-PlagueBloater_Melee.webp`
  — Gallery: "**An enemy getting comboed by Plague Bloater mobs**" — shows the
  plague-carrier minions attacking a player in melee.
- Image 10 — `https://cdn.wiki.cosmicpe.me/thumb/0/0b/PlagueBloater_Ghast.png/270px-PlagueBloater_Ghast.png.webp`
  — Gallery: "**Plague Bloater Ghast shooting TNTs at an enemy**" — the Ghast
  Carrier attack; the only visual record of the ghast.
- **Gaps:** Images 3–7 were **not listed** in the crawl's `Images:` footnote —
  recorded as unrecovered, not assumed.

---

# 12 — Undead Assassin

- **Source:** https://wiki.cosmicpe.me/wiki/Undead_Assassin
- **Published:** 2026-12-11T11:36:58Z
- **Status:** Read in full — 106 lines.

Quick facts:

- **Health points: 2000HP ♥ × 1000**
- **Armor points: 15 (🛡 × 7.5)**
- **Attack strength: 22.5HP ♥ × 11.25**
- **Spawn behavior: Boss Eggs, LMS**
- **Rewards — Distributed to Top 5 Damagers:**
  - 1. **1x Legendary Chest**
  - 2. **1x Legendary Chest**
  - 3. **1x Legendary Chest**
  - 4. **1x Ultimate Chest**
  - 5. **1x Ultimate Chest**

> "The **Undead Assassin** boss is a skeleton jockey that is equipped with a
> bow and a sword. It naturally spawns at the **LMS** but may be spawned
> manually using boss eggs."

## 12.1 Background

> "The Undead Assassin originates from the underworld and is supposedly a dead
> skeleton walking. It tells its enemies it is already dead and therefore there
> is no need to kill it, but this is likely a persuasion tactic to leave it
> alone. The horse used to be a normal warhorse that died in the now-lost
> **`/battlefield`** arena. The minions are likely citizens that once lived in
> the battlefield."

> "*Would it surprise you to know I was paid to find you?.* It is unclear what
> they are being paid, but their open comment about being paid is probably a
> tongue-in-cheek nod to the absurdity of their situation."

## 12.2 Attacks

- "As a skeleton jockey, the assassin **only shoots arrows (i.e., deals
  projectile damage)**. The horse does not perform any attack. When the horse
  dies, the assassin enters a melee phase where it performs the attacks listed
  below."
- No arrow damage value is given on this page (the quick-facts attack strength
  22.5 HP is the melee value in the table below).

*Undead Assassin Attack Strategies* (table on the page):

| Strategy | Description |
|---|---|
| Melee | **22.5HP ♥ × 11.25 HP** melee damage inflicted using a diamond sword. |
| Minions | Summons a group of **6 minions** — each spawning with **100HP ♥ × 50 HP**, **20 (🛡 × 10) armor** points, and a diamond sword. Attacks deal **16HP ♥ × 8** damage to enemies. The Undead Assassin **remains invincible, immobile, and harmless until every minion has been killed**. The minions will **teleport back to the boss if left idle (i.e., when it does not deal any successful attacks in 5 seconds)**. Unlike most other bosses, the minion spawn rate is sufficiently low (**≈3 minutes**). |

## 12.3 Dialogs

Prefixed with "**Undead Assassin >>**".

| Occasion | Dialog |
|---|---|
| Spawned to Player | *Your presence irritates me, I shall turn you to dust!* |
| Enemy <2HP ♥ HP | *Are you challenging my rule?* |
| Minion Summoned | *Rise my minions!* / *Have you not figured it out? I. AM. ALREADY. DEAD. Now come join me in the underworld.* |
| Hit when Invincible | *You cannot kill what is already dead.* |
| Minion Death | *So you killed my pet? Well guess what, now I'm going to KILL ALL OF YOU!* |
| Trapped in Chamber | *Breathe it in!* |
| Random | *Now.. DIE!* / *I am rich's swiss army knife.* / *Don't blink, you might die.* |
| Random (narrated by minion) | *Would it surprise you to know I was paid to find you?.* |
| Death | *What?! No.. this.. cannot be happening!* |

- Notes: the "Spawned to Player" line duplicates Plague Bloater (§0.3(10));
  "Enemy <2HP" duplicates King Slime's line (§10.2); "Trapped in Chamber /
  *Breathe it in!*" duplicates King Slime's line (§10.2). All recorded as printed.
- Cross-reference: Faction Points — Undead Assassin **121** base / **155** at
  Week 6 (§0.3(16)). LMS spawn chance **29.27%** (§5.1).

### Images — Undead Assassin

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/f/f3/UndeadAssassin.png/400px-UndeadAssassin.png.webp`
  — Main boss render: a skeleton jockey (skeleton assassin riding a skeleton
  horse, bow + sword). What it adds: the boss is a mounted skeleton, not a
  standalone skeleton — the text says "skeleton jockey" but the image shows
  the horse + rider composition.
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (2000 HP).
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon (15 armour).
- Image 9 — `https://cdn.wiki.cosmicpe.me/thumb/6/60/UndeadAssassin_Minions.jpeg/321px-UndeadAssassin_Minions.jpeg.webp`
  — Gallery: "**Minions targeting a player**" — the 6 diamond-armoured skeleton
  minions (100 HP each) in combat.
- Image 10 — `https://cdn.wiki.cosmicpe.me/thumb/a/a2/UndeadAssassin_Melee.jpeg/321px-UndeadAssassin_Melee.jpeg.webp`
  — Gallery: "**The boss doing melee attack**" — the assassin in its melee
  phase (after the horse dies) with the diamond sword.
- **Gaps:** Images 3–8 were **not listed** in the crawl's `Images:` footnote —
  recorded as unrecovered, not assumed.

---

# 13 — Yijki World Destroyer

- **Source:** https://wiki.cosmicpe.me/wiki/Yijki_World_Destroyer
- **Published:** 2025-03-19T20:52:47Z
- **Status:** Read in full — 114 lines.

Quick facts:

- **Health points: 2000HP ♥ × 1000**
- **Armor points: 20 (🛡 × 10)**
- **Attack strength: 8HP ♥ ♥ ♥ ♥ (Projectile)**
  - The attack-strength line is rendered with 4 heart icons and no "× N"
    multiplier in the crawl; reproduced as printed.
- **Spawn behavior: Boss Eggs, LMS**
- **Rewards — Distributed to Top 5 Damagers:**
  - 1. **2x Legendary Chest**
  - 2. **2x Legendary Chest**
  - 3. **2x Legendary Chest**
  - 4. **1x Legendary Chest**
  - 5. **1x Legendary Chest**

> "The **Yijki World Destroyer** is a flying multi-phase wither boss that
> requires using a variety of weapons to effectively defeat it. It is among the
> few airborne bosses on the server. It naturally spawns at the **LMS** but may
> be spawned manually using boss eggs."

## 13.1 Behavior

- "Yijki World Destroyer flies roughly **4 blocks high** from the ground, is
  **immune to fire damage at all times**, and **regenerates 1HP ♥ HP every
  second**."
- "It shuffles through various 'phases' **every 10 to 18 seconds**."
- "Despite being airborne, it frequently (**every 15 seconds**) spawns an army
  of aggressive wither skeleton minions."

## 13.2 Attacks

- "Shooting wither skulls (most common) is the main attack strategy. Skulls
  disobey gravity (always have linear motion) and explode on contact, causing
  a **3.5 radius explosion** that inflicts enemies with **Wither II (9 seconds)**."
- "There is a **33% chance every 15 seconds** where the boss will trap nearby
  enemies in **cages for 7.5 seconds**. Cages are **bedrock chambers with iron
  bars as walls**. Caged enemies are immobile and take **1HP ♥ to 2HP ♥ HP
  damage every 0.5 seconds**."
- "Minions have **40HP ♥ × 20 HP**, **up to 20 (🛡 × 10) armor** points, and
  are equipped with a diamond sword. Attacks inflict the enemy with
  **Wither II (9 seconds)**. Each minion has a **33 to spawn** with a
  **Sharpness I-V diamond sword**." — see §0.3(11): unit missing in the wiki.
- "The boss will always spawn in axe, bow, or sword phase."

*Yijki World Destroyer Phases* (table on the page):

| Phases | Description |
|---|---|
| Axe | The boss may only be attacked using axes. The boss will occasionally fly lower than 4 blocks in this phase. |
| Bow | The boss may only be attacked using bows. The boss will occasionally fly lower than 4 blocks in this phase. |
| Sword | The boss may only be attacked using swords. The boss will occasionally fly lower than 4 blocks in this phase. |
| Invincible | The boss cannot deal attacks nor be attacked. Health regeneration is paused during this phase. |
| Mirror | **2 wither bosses** (indistinguishable from the Yijki) are spawned for assistance. The boss is weak to all types of damages in this phase. |

- Historical note (changelog, not this page): 'Removed "Potion" phase from
  Yijki Boss as Health Potions were healing it instead of damaging'
  (2020-09-24 era; changelog file line 705). The current phase table has no
  Potion phase — consistent.
- Changelog note: "Fixed bug: Infinite Luck IV does not negate Yijki ability"
  (2024-03-25; changelog file line 942).

## 13.3 Dialogs

Prefixed with "**Yijki World Destroyer >>**".

| Occasion | Dialog |
|---|---|
| Spawned to Player | *I am Yijki, destroyer of worlds. I'm afraid your time has come.* |
| Enemy Caged | *You are dead. I have already killed you. You have just not yet witnessed it for yourself.* |
| Switched Phase | *I have reprogrammed my defenses against your attacks. You can no longer harm me as you have before.* / *Feel the power of absolute darkness.* |

- Cross-reference: Faction Points — Yijki World Destroyer **129** base /
  **170** at Week 6 (§0.3(16)) — the highest boss faction-point value.
  LMS spawn chance **2.44%** (§5.1) — the lowest LMS boss chance.

### Images — Yijki World Destroyer

- Image 0 — `https://cdn.wiki.cosmicpe.me/thumb/9/9b/YijkiWorldDestroyer.png/400px-YijkiWorldDestroyer.png.webp`
  — Main boss render: a flying wither boss (Yijki). What it adds: the wither
  form / three-headed appearance; the text says "wither boss" only.
- Image 1 — `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp`
  — Heart icon (2000 HP).
- Image 2 — `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp`
  — Armour icon (20 armour).
- Image 7 — `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp`
  — Half-heart icon, used in the 1 HP/second regeneration value.
- Image 12 — `https://cdn.wiki.cosmicpe.me/thumb/c/cc/YijkiWorldDestroyer_Shooting1.jpeg/321px-YijkiWorldDestroyer_Shooting1.jpeg.webp`
  — Gallery: "**Yijki shooting wither skulls**" — the main wither-skull attack.
- Image 13 — `https://cdn.wiki.cosmicpe.me/thumb/4/48/YijkiWorldDestroyer_Minions.jpeg/321px-YijkiWorldDestroyer_Minions.jpeg.webp`
  — Gallery: "**Minions attacking an enemy**" — wither skeleton minions.
- Image 14 — `https://cdn.wiki.cosmicpe.me/thumb/b/b0/YijkiWorldDestroyer_Cage.jpeg/321px-YijkiWorldDestroyer_Cage.jpeg.webp`
  — Gallery: "**Enemy trapped in Yijki's cage**" — the bedrock / iron-bar cage
  (7.5 s trap).
- Image 15 — `https://cdn.wiki.cosmicpe.me/thumb/3/36/YijkiWorldDestroyer_Shooting2.jpeg/321px-YijkiWorldDestroyer_Shooting2.jpeg.webp`
  — Gallery: "**Yijki shooting (POV)**" — wither-skull attack from a player's
  point of view.
- Image 16 — `https://cdn.wiki.cosmicpe.me/thumb/5/55/YijkiWorldDestroyer_Mirror_Spawn.jpeg/321px-YijkiWorldDestroyer_Mirror_Spawn.jpeg.webp`
  — Gallery: "**Yijki mirrors spawning**" — the Mirror phase, 2 indistinguishable
  wither bosses spawning for assistance.
- **Gaps:** Images 3–6 and 8–11 were **not listed** in the crawl's `Images:`
  footnote — recorded as unrecovered, not assumed.

---


# 14 — End / The End

- **Sources:** https://wiki.cosmicpe.me/wiki/End (could NOT be opened — 429, see
  §0.2) and https://wiki.cosmicpe.me/wiki/The_End (could NOT be opened — 429,
  see §0.2)
- **Status:** **NOT directly read.** Everything below is from `browser.search`
  snippets only (revisions oldid=3109 / 3110 and the `Titan_Attributes` page).
  **Duplicate / redirect status: UNCONFIRMED.** `The_End` is the title returned
  by search; whether `End` redirects to `The_End` or is a separate page was not
  established by a direct fetch. Do not treat them as duplicates on this
  evidence alone — re-check with a live browser fetch.

What the search snippets establish:

Infobox (from `The_End` search snippets):

| Field | Value |
|---|---|
| The End | |
| Location | **`/warp end`** |
| Frequency | **24/7** |
| Rewards | Scaling Money / Scaling XP / High-tier envoy loot |

Body (from search snippets):

> "The End, aka **`/warp end`** or just **end**, is a dimension built for PvP
> and grinding. **Only Simple-Legendary enchantments will work in end**, going
> back to the CosmicPE roots!"

> "The end is also home to the **Titan Altar** and **Timeless Dragon**."

End Envoys (from search snippets, matching §2.2):

> "End Envoys function similarly to Overworld Envoys, but rather than being on
> a 30 minute timer, it is on a **4 hour timer**."

## 14.1 Commands disabled in The End

"The following commands will not work while in end:" (list reproduced exactly
as returned in the search snippets — 54 commands):

`/ah`, `/alchemist`, `/clearhand`, `/clearinventory`, `/collect`, `/confirm`,
`/deathpoint`, `/delhome`, `/echest`, `/enchanter`, `/f assist`, `/f chest`,
`/f home`, `/fill`, `/f vault`, `/f warp`, `/gkit`, `/home`, `/hub`,
`/itemflip`, `/kit`, `/koth`, `/mkit`, `/nick`, `/pv`, `/relog`, `/sell`,
`/server`, `/sethome`, `/shop`, `/showcase`, `/smite`, `/spawn`, `/tinkerer`,
`/title`, `/tnt`, `/top`, `/tpa`, `/tpaccept`, `/tpahere`, `/tpdeny`,
`/trade`, `/vkit`, `/warp`, `/wild`, `/withdraw`, `/xpbottle`

- Note: `/collect` is in the disabled list, yet Arcade rewards (§16) and Titan
  Attribute upgrades (§14.2) are "placed in `/collect`" — players must exit
  `/end` to access them. That is the wiki's own arrangement, not an inference.
- The full page body (scaling money/XP rates, End Monster details, any
  limitations beyond the command list) was **not** recovered — the search
  snippets show `...` where the body continues. Re-check needed.

## 14.2 Titan Altar (in The End)

From `Titan_Attributes` (https://wiki.cosmicpe.me/wiki/Titan_Attributes,
via search — that page itself was not in the brief and was not opened):

- "Once the XP meter is completely filled, players will need to wait for the
  **Titan Altar world event** to spawn in the `/end` dimension."
- "This event spawns **every 8 hours** and lasts **20 minutes**."
- "**If the Timeless Dragon is alive, the Titan Altar will be unable to spawn.**"
- "Players will need to survive for an increasing period of time nearby the
  **PvP-enabled altar (`-177, -24`)** in order to successfully level up the
  titan attribute imbued on their weapon."
- "Once upgraded, it will be placed in players' **`/collect`** to access after
  safely exiting /end. It is recommended for players to bring another weapon
  with them."
- "The time of the next Titan Altar event can be seen by executing **`/titan`**."
- Titan Attributes: five unique attributes — Atlas, Eos, Kronos, Ouranos,
  Prometheus — exclusive to Heroic Swords; each has **10 progressive levels**;
  levelled with Ultimate/Legendary Dust until the XP meter is full.
- Changelog: "Titan Attributes: … They can be levelled up during a periodic
  Titan Altar event that happens in the /end." (2021-03-09; changelog file
  line 609).

### Images — End / The End

- **No image URLs were recovered for `End` or `The_End`.** The search snippets
  returned no `Images:` footnote for these pages, and the direct fetches failed
  (429). Recorded as: **image inventory unknown — re-check with a live browser
  fetch.** Do not assume the pages have no images.
- The Arcade infobox (search snippet, §16) lists its image as `End.png` — a
  file name that may or may not be the same file as any End-page image. No cdn
  URL was recovered for `End.png`, so no URL is recorded here.

---

# 15 — Timeless Dragon

- **Source:** https://wiki.cosmicpe.me/wiki/Timeless_Dragon (could NOT be
  opened — 429, see §0.2)
- **Status:** **NOT directly read, and no standalone page was found in search
  at all.** Everything below is from the `Bosses` page — the current revision
  (name + HP + egg status only) and the **old revision 2025-02-27**
  (oldid=518/519, via search), which contained the full Timeless Dragon section
  before it was removed from `Bosses` in the 2025-08-16 revision.
  **The standalone page's current content is unknown — re-check needed.**
  Do not treat the old-revision detail below as verified-current.

## 15.1 What the current `Bosses` page says

- Source: https://wiki.cosmicpe.me/wiki/Bosses
- **The Timeless Dragon — 2000HP ♥ × 1000 HP — Has Boss Egg: No**
- No abilities, rewards, spawn timer or location are on the current `Bosses` page.

## 15.2 What the old `Bosses` revision (2025-02-27) said

Source: https://wiki.cosmicpe.me/index.php?title=Bosses&oldid=518
(also diff 4222, oldid=519). All of the following is **old-revision text**,
reproduced verbatim:

> "You can find this Mystical Creature hibernating at **`/warp end`**. When you
> click the egg it will tell you if the boss is currently alive, when the boss
> will spawn next, and also the top damage dealers of the last boss."

**ABILITIES**

- "The dragon is known to throw **fireballs** that cause immense damage and knockback."
- "The dragon will **rain down TNT** that will cause immense damage."
- "When the dragon lands on the ground get out of its way it will cause damage
  and throw you into the air."

**REWARDS**

- "Loot for this boss can be **up to 6 Godly DPS (max 2 per player)**. This is
  also the **first boss to drop loot where the boss is killed**."
  - "Godly DPS" is reproduced as printed; the wiki does not expand the
    abbreviation on this page.
- "**LOOT CONSISTS OF:**"
  - Reset Tool Kits
  - Boss Eggs (excluding Timeless Dragon)
  - **Fallen Heroes**
  - Heroic Enchantment Books
  - Equipment Lootboxes
  - Mystery - Heroic - Superior CCs
- No drop chances, spawn interval, or respawn timer is given in the old revision.

**Dragon Slayer Armor Set**

- **+15% PvP damage**
- **-20% incoming damage**
- **Immune to Freezes**
- **Mastery Enchant Reflect X**
- **Negate 75% of Enemy Silence**
- **25% Mastery Enchant Negation**

**Dragon Mask**

- **+5% damage and immune to fire and lava damage**

Cross-references (changelog):

- 2020-07-31: "Timeless Dragon boss has been added. This boss hibernates in
  the End. Select the egg to see when the boss is active and reap great rewards
  upon victory." (Changelog file lines 754–755.)
- 2025-02-07 / 2025-02-13: "Gave triple crystals a slightly higher drop chance
  in KOTH Lootbag and Timeless Dragon"; "Added quad crystals (high drop chance)
  to KOTH Lootbag and Timeless Dragon" (changelog file lines 122–123).
- 2024-10-24: "Increased drop rate of various items in Timeless Dragon loot
  pool" (changelog file line 308); 2024-12-12: "slightly nerfed timeless dragon
  loot" (line 232); 2025-02-07: "Gave timeless dragon a high chance to drop
  heroic envoy loot" (line 145); "Increased 2020 /cc drop rate from Timeless
  Dragon" (line 178); "Gave timeless dragon a high chance to drop monumental
  mystery crate" (line 123).
- 2026-03-28: "Bug fix: Timeless Dragon Minion often died to fall damage from
  spawning high in the sky." / "Bug fix: Timeless Dragon Minion and Yijki World
  Destroyer Minion wore at-most 1 armorpiece." (changelog file lines 43–44) —
  these entries imply a Timeless Dragon **Minion** exists; no minion stats are
  on the `Bosses` page (old or current).
- The Titan Altar cannot spawn while the Timeless Dragon is alive (§14.2).

### Images — Timeless Dragon

- **No cdn image URL was recovered for the Timeless Dragon.** The standalone
  page could not be opened, and the search snippets returned no `Images:`
  footnote for it.
- One file name is known from the old `Bosses` revision: the old Timeless
  Dragon section ended with **`[[File:timeless_dragon.gif|center]]`** — i.e.
  an animated GIF of the Timeless Dragon, centred. **No cdn URL was returned
  for this file, so none is recorded here — do not guess one.**
- The Dragon Mask is also recorded in `Template:Mask` page values (via search):
  name "Dragon", thumb file `Mask_dragon.webp`, abilities "+5% DMG / Immune to
  Fire and Lava damage", source "Timeless Dragon Update", description "The
  decapitated skull of a slain Timeless Dragon from the Ender Dimension."
  Source: https://wiki.cosmicpe.me/index.php?title=Template:Mask&action=pagevalues
  — file name only, no cdn URL recovered.

---

# 16 — Arcade

- **Source:** https://wiki.cosmicpe.me/wiki/Arcade (could NOT be opened — 429,
  see §0.2)
- **Status:** **NOT directly read.** Everything below is from `browser.search`
  snippets only (multiple revisions, incl. oldid=3806/3807/3810 and the current
  page). The "**Arcade Behaviour**" / "**Global Arcade Behaviour**" section body
  was **not** recovered (search shows only `...` there). The Hardpoint and
  Destroy the Core sections **were** recovered in full in the snippets.
  Re-check with a live browser fetch for the Behaviour section and the image list.

Infobox (from search snippet, revision oldid=3809/3810):

| Field | Value |
|---|---|
| Arcade | |
| image | `End.png` (file name only — see Images below) |
| name | Arcade |
| loc | **`/warp arcade`** |
| freq | **24/7** |

Body (from search snippets):

> "Arcade, also known as **`/warp arcade`** is a **PvP focused warp** with
> specific rulesets and events."

> "Arcade has **two sides a 1v1 side and a teams side**."

Changelog (2025-08-05): "Added **/warp arcade**: A closed space for 1v1s,
team pvp, and EVENTS. Added **Hardpoint**. Added **Destroy the Core**."
Source: https://wiki.cosmicpe.me/wiki/Changelog:2025-08-05
(changelog file lines 93–95 record the same entry).
Changelog bug fix: "Bug fix: **Stitches pet worked on other players in
Arcade 1v1**." (changelog file line 74 / 956).

## 16.1 Arcade Behaviour — NOT RECOVERED

- The page has a section headed "Arcade Behaviour" (in some revisions "Global
  Arcade Behaviour"). Its body text was **not** returned by any search snippet
  (shown as `...`). No 1v1 rules, team rules, kit/gear rules, or restrictions
  for Arcade are recorded in this file — they are unknown from the sources
  consulted. **Do not invent them.**

## 16.2 Arcade Events — Hardpoint

From search snippets (all revisions agree on the numbers):

> "Hardpoint is a competitive PvP event on the **teams side** of Arcade."

> "Factions fight to earn points by controlling a zone that **rotates every
> 90 seconds**."

> "A faction earns **1 point for every 5 seconds** it maintains **uncontested**
> control of the active zone. The objective is to **reach 100 points to win**."

> "Once a faction hits **100 points**, the event ends and the winning team is
> announced and rewarded. **Rewards are placed in `/collect`**."
> (The "rewards are placed in /collect" sentence is present in most revisions;
> one revision omits it — both forms are noted, the sentence is not in dispute.)

- At 1 point / 5 s of uncontested control, 100 points requires 500 seconds
  (8 min 20 s) of uncontested control at minimum — arithmetic from the wiki's
  own numbers, not a wiki-stated duration. Zone rotations (every 90 s) mean
  control must be re-established after each rotation.
- No reward list, no zone count/locations, no event schedule / frequency, and
  no tie/contest rule are given in the snippets.
- Variant wording (see §0.3(8)): one revision (oldid=3806) says "Hardpoint is
  a recurring competitive PvP event on **Factions: Pirate** … Zones rotate
  every 90 seconds, and are located **across multiple worlds**, making Hardpoint
  a fast-paced and uniquely multiverse experience." Same numbers (100 points,
  1 per 5 s, 90 s rotation); different venue description. Both recorded.

## 16.3 Arcade Events — Destroy the Core (DTC)

From search snippets (all revisions agree):

> "Destroy the Core (**DTC**), is a competitive PvP event on the **teams side**
> of Arcade."

> "In this event, players battle to break through a healthy **obsidian core**,
> with victory awarded to the **player that lands the final blow**."

> "The core starts with **500 health**, requiring it to be **mined 500 times**
> to completely destroy."

> "Once a player successfully mines the core for a final time, the event ends
> and the winning team is announced and rewarded. **Rewards are placed in
> `/collect`**."

- No reward list, no core location / respawn rule, no event schedule, and no
  mining-speed / tool rule are given in the snippets.
- Note the wording tension, recorded as printed: victory is "awarded to the
  **player** that lands the final blow" but "the **winning team** is announced
  and rewarded". Both are on the page; the wiki does not reconcile them.

### Images — Arcade

- **No cdn image URL was recovered for Arcade.** The direct fetch failed (429)
  and the search snippets returned no `Images:` footnote.
- One file name is known from the search snippets: the infobox is
  `{{Infobox_event| image = End.png | name = Arcade | loc = /warp arcade |
  freq = 24/7 …}}` — i.e. the Arcade infobox image is the file **`End.png`**.
  **No cdn URL was recovered for `End.png`, so none is recorded here.**
  The file name suggests the infobox may be reusing the End image (or a
  placeholder) rather than an Arcade-specific image — that is an observation
  about the file name, not a verified fact about the live page.
- Recorded as: **image inventory unknown — re-check with a live browser fetch.**

---

# 17 — Consolidated Images index (all pages in this file)

Reference only. URLs are plain text, not embedded images. "Not listed" means
the wiki crawl's `Images:` footnote did not return that image's URL — it does
**not** mean the image does not exist on the live page.

| Page / section | Image | What it depicts / adds over the text |
|---|---|---|
| Events | — (none recovered) | No images listed in crawl |
| Envoy | — (none recovered) | No images listed in crawl |
| Heroic Envoy Boss | `https://cdn.wiki.cosmicpe.me/thumb/d/da/PlagueBloater.webp/400px-PlagueBloater.webp` | Boss render — Plague Bloater lookalike (same file as Plague Bloater §11) |
| Heroic Envoy Boss | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon — 2048 HP |
| Heroic Envoy Boss | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon — 20 armour |
| Heroic Envoy Boss | `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg` | Disambiguation UI icon |
| Heroic Envoy Boss | Image 3 — **not listed in crawl** | Unrecovered (presumably attack-strength heart icon) |
| KOTH | `https://cdn.wiki.cosmicpe.me/thumb/9/99/KOTH.webp/400px-KOTH.webp` | Infobox key art |
| KOTH | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon — Space Demon HP |
| KOTH | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon — Space Demon armour |
| KOTH | `https://cdn.wiki.cosmicpe.me/thumb/5/5f/KOTHCosmonaut.webp/321px-KOTHCosmonaut.webp` | Gallery — Cosmonaut Arena |
| KOTH | `https://cdn.wiki.cosmicpe.me/thumb/e/ee/KOTHEndlessVoid.webp/321px-KOTHEndlessVoid.webp` | Gallery — Endless Void Arena |
| KOTH | `https://cdn.wiki.cosmicpe.me/thumb/6/60/KOTHInfernalAbyss.webp/321px-KOTHInfernalAbyss.webp` | Gallery — Infernal Abyss Arena |
| KOTH | `https://cdn.wiki.cosmicpe.me/thumb/2/24/KOTHMountOlympus.webp/321px-KOTHMountOlympus.webp` | Gallery — Mount Olympus Arena |
| KOTH | Images 3–6 — **not listed in crawl** | Unrecovered (heart icons in damage string) |
| LMS / Last Man Standing | `https://cdn.wiki.cosmicpe.me/thumb/0/0c/LMS.webp/400px-LMS.webp` | Infobox key art; no arena layout in image |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/6/67/Outpost.webp/400px-Outpost.webp` | Infobox key art (space station) |
| Outpost | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon — monster HP |
| Outpost | `https://cdn.wiki.cosmicpe.me/f/fa/Empty_Armor_%28icon%29.webp` | Empty-armour icon — spider 0 armour |
| Outpost | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon — zombie/skeleton armour |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/0/0a/TraineeOutpost.png/300px-TraineeOutpost.png.webp` | Trainee Outpost map thumbnail |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/5/57/HeroOutpost.webp/300px-HeroOutpost.webp` | Hero Outpost map thumbnail |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/3/3e/VanillaOutpost.png/300px-VanillaOutpost.png.webp` | Vanilla Outpost map thumbnail |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/3/38/OutpostSpawn.jpeg/321px-OutpostSpawn.jpeg.webp` | Gallery — Outpost spawn (spaceship / tunnel) |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/6/6a/OutpostMonster.jpeg/321px-OutpostMonster.jpeg.webp` | Gallery — Enemy being attacked by monsters |
| Outpost | `https://cdn.wiki.cosmicpe.me/thumb/5/58/OutpostSellRoom.jpeg/321px-OutpostSellRoom.jpeg.webp` | Gallery — Sell room (above control point) |
| Outpost | Images 3, 5, 6 — **not listed in crawl** | Unrecovered |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/1/18/Stronghold.webp/400px-Stronghold.webp` | Infobox key art (fort) |
| Stronghold | `https://cdn.wiki.cosmicpe.me/d/d1/WikimediaUI-ArticleDisambiguation-ltr.svg` | Disambiguation UI icon |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/a/af/StrongholdInfernal.webp/300px-StrongholdInfernal.webp` | Infernal stronghold map |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/0/0d/StrongholdFrozen.webp/300px-StrongholdFrozen.webp` | Frozen stronghold map |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/6/6d/StrongholdAbyssal.webp/300px-StrongholdAbyssal.webp` | Abyssal stronghold map (End) |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/2/20/StrongholdControlPoint.webp/321px-StrongholdControlPoint.webp` | Gallery — Control point |
| Stronghold | `https://cdn.wiki.cosmicpe.me/thumb/8/8e/StrongholdWall.webp/321px-StrongholdWall.webp` | Gallery — Barricaded defense wall |
| Bosses | `https://cdn.wiki.cosmicpe.me/thumb/0/00/Boss_banner.webp/400px-Boss_banner.webp` | Header banner |
| Bosses | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon — boss HP column |
| Bosses | Images 2–7 — **not listed in crawl** | Unrecovered (per-row heart icons) |
| Brood Mother | `https://cdn.wiki.cosmicpe.me/thumb/7/76/BroodMother.webp/400px-BroodMother.webp` | Main render — big spider |
| Brood Mother | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon — 1500 HP |
| Brood Mother | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon — 20 armour |
| Brood Mother | Images 3–7 — **not listed in crawl** | Unrecovered |
| King Slime | `https://cdn.wiki.cosmicpe.me/thumb/0/0d/KingSlime.png/400px-KingSlime.png.webp` | Main render — large slime |
| King Slime | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon |
| King Slime | `https://cdn.wiki.cosmicpe.me/f/fa/Empty_Armor_%28icon%29.webp` | Empty-armour icon — 0 armour |
| King Slime | `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp` | Half-heart icon — minion heal value |
| King Slime | `https://cdn.wiki.cosmicpe.me/thumb/4/42/KingSlime_Magma.png/201px-KingSlime_Magma.png.webp` | Gallery — In Magma mode (magma cube form) |
| King Slime | `https://cdn.wiki.cosmicpe.me/thumb/e/ee/KingSlime_WaterTrap.jpeg/321px-KingSlime_WaterTrap.jpeg.webp` | Gallery — Player in a water chamber |
| King Slime | `https://cdn.wiki.cosmicpe.me/thumb/8/8d/KingSlime_LavaTrap.jpeg/321px-KingSlime_LavaTrap.jpeg.webp` | Gallery — Lava trap suffocating a player |
| King Slime | Images 3–7, 9–11 — **not listed in crawl** | Unrecovered |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/thumb/d/da/PlagueBloater.webp/400px-PlagueBloater.webp` | Main render — giant infectious zombie (same file as Heroic Envoy Boss) |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp` | Half-heart icon — radiation 1 HP |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/thumb/b/b1/PlagueBloater_Melee.webp/270px-PlagueBloater_Melee.webp` | Gallery — Enemy getting comboed by Plague Bloater mobs |
| Plague Bloater | `https://cdn.wiki.cosmicpe.me/thumb/0/0b/PlagueBloater_Ghast.png/270px-PlagueBloater_Ghast.png.webp` | Gallery — Ghast shooting TNTs at an enemy |
| Plague Bloater | Images 3–7 — **not listed in crawl** | Unrecovered |
| Undead Assassin | `https://cdn.wiki.cosmicpe.me/thumb/f/f3/UndeadAssassin.png/400px-UndeadAssassin.png.webp` | Main render — skeleton jockey on skeleton horse |
| Undead Assassin | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon |
| Undead Assassin | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon |
| Undead Assassin | `https://cdn.wiki.cosmicpe.me/thumb/6/60/UndeadAssassin_Minions.jpeg/321px-UndeadAssassin_Minions.jpeg.webp` | Gallery — Minions targeting a player |
| Undead Assassin | `https://cdn.wiki.cosmicpe.me/thumb/a/a2/UndeadAssassin_Melee.jpeg/321px-UndeadAssassin_Melee.jpeg.webp` | Gallery — Boss doing melee attack |
| Undead Assassin | Images 3–8 — **not listed in crawl** | Unrecovered |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/9/9b/YijkiWorldDestroyer.png/400px-YijkiWorldDestroyer.png.webp` | Main render — flying wither boss |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/c/ce/Heart_%28icon%29.webp` | Heart icon |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/d/d3/Armor_%28icon%29.webp` | Armour icon |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/d/d2/Half_Heart_%28icon%29.webp` | Half-heart icon — 1 HP/s regen |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/c/cc/YijkiWorldDestroyer_Shooting1.jpeg/321px-YijkiWorldDestroyer_Shooting1.jpeg.webp` | Gallery — Yijki shooting wither skulls |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/4/48/YijkiWorldDestroyer_Minions.jpeg/321px-YijkiWorldDestroyer_Minions.jpeg.webp` | Gallery — Minions attacking an enemy |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/b/b0/YijkiWorldDestroyer_Cage.jpeg/321px-YijkiWorldDestroyer_Cage.jpeg.webp` | Gallery — Enemy trapped in Yijki's cage |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/3/36/YijkiWorldDestroyer_Shooting2.jpeg/321px-YijkiWorldDestroyer_Shooting2.jpeg.webp` | Gallery — Yijki shooting (POV) |
| Yijki World Destroyer | `https://cdn.wiki.cosmicpe.me/thumb/5/55/YijkiWorldDestroyer_Mirror_Spawn.jpeg/321px-YijkiWorldDestroyer_Mirror_Spawn.jpeg.webp` | Gallery — Yijki mirrors spawning |
| Yijki World Destroyer | Images 3–6, 8–11 — **not listed in crawl** | Unrecovered |
| End / The End | — (none recovered) | Direct fetch failed (429); search returned no image footnote. Inventory unknown. |
| Timeless Dragon | File name only: `timeless_dragon.gif` (old `Bosses` revision) | Animated GIF, centred — **no cdn URL recovered, none recorded** |
| Timeless Dragon (Dragon Mask) | File name only: `Mask_dragon.webp` (`Template:Mask` page values) | Dragon Mask thumb — **no cdn URL recovered** |
| Arcade | File name only: `End.png` (infobox, via search) | Infobox image file name — **no cdn URL recovered, none recorded** |

**Image notes for the rebuild:**

- The only arena-layout visuals in this set are the four KOTH arena thumbnails,
  the three Outpost map thumbnails, the three Stronghold map thumbnails, the
  Outpost spawn / sell-room photos, and the Stronghold control-point / wall photos.
  No arena dimensions, coordinates or block layouts are given in any image
  caption or in the text — a rebuild cannot derive a map layout from these alone.
- Boss appearance is only documented by the main renders (§9–§13, §15) and the
  gallery combat photos. The Heroic Envoy Boss has **no distinct model** on the
  wiki — it reuses the Plague Bloater render file.
- No image on any page in this set failed to load in the crawl — but the crawl
  only returned file URLs, it did not verify that each cdn URL resolves. "Not
  listed" entries above are crawl-footnote gaps, not broken links. No broken
  image link was confirmed.
- No images were downloaded into the repo, per the brief.

---

# 18 — Gaps / re-check list (for the parent agent)

1. **Live-browser re-check needed (429-blocked):** `End`, `The_End`,
   `Timeless_Dragon`, `Arcade` — full text, Behaviour section (Arcade),
   scaling rates (The End), Timeless Dragon spawn timer, and the complete
   image lists for all four pages.
2. **Standalone-page existence unconfirmed:** `Timeless_Dragon` (no standalone
   page found in search — may be a section of `Bosses` only, or a redirect);
   `End` vs `The_End` (redirect vs separate page unconfirmed).
3. **No dedicated pages found:** Space Chests, Ruins, Fallen Heroes,
   Heroic Envoy, Hardpoint, Destroy the Core — all are sections / mentions
   only (see §0.4).
4. **Numbers the wiki does not give (do not invent):** LMS base money/XP per
   minute; End Envoy Undead Guardian chance (`x`); Heroic Envoy Boss Top-5
   ranks 3–5; Yijki minion Sharpness chance unit; Outpost/Stronghold capture
   speed-up amounts (Outpost Mask, Outpost Control upgrade, Stronghold Mask,
   Royal Crown); Arcade Behaviour rules; Arcade Hardpoint/DTC reward lists;
   Space Chest loot tables; Fallen Heroes stats.
5. **Decisions needed before implementation:** §0.3 items 1, 3, 5, 8, 10, 11
   (KOTH combat-tag, Envoy tier sums, LMS movement rule, Hardpoint venue,
   duplicated dialogs, Yijki "33" unit) and the LMS Scaling Factor band labels
   (§5.2).

*End of file. Source: public CosmicPE Wiki only, 2026-12-11. No leaked files used.*
