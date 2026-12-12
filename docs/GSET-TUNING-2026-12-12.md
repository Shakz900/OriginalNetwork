# G-Set frequency, max spec, loot disposition, owner grant — 2026-12-12

Shaakir decisions 11:30–11:38 GMT: a few G-Sets per member by day 5–6;
strive for fully maxed sets; looted full sets/weapons may be sold on AH
at a premium, put in the faction chest, or offered to the leader —
only if they want (personality/needs/value); heroic (purple) only on
top of orange (legendary), few purples in SOTW; max spec from his
screenshots (`docs/reference/gset-*-2026-12-12.jpg`, local only);
Void2Steps gets every cosmic set maxed on next join.

## Bottleneck maths (before tuning)

~430 members, 7 days: ~360 pieces + 915 applied enchants
(~0.8 pieces, ~2 enchants/member) vs a G-Set needing 4 same-set
pieces × 6+ enchants. Chokes: sim envoy 10 chests/3h vs live 15–30
chests/30min; one piece per chest, bare; enchanting capped
6 attempts/faction/15min pooled on one candidate; expensive book
tiers bought first; spares never assigned/enchanted; loot one piece
per kill in sim vs all equipped live.

## Tuning (legitimate rates, no forced drops)

- `CosmicProgressionService::TUNING`: envoy wave 1800s, 24 chests,
  boss 3600s, KOTH contest 3600s — sim = live cadence. Schedule
  periods envoy/koth/boss aligned.
- Multi-piece chests by source/tier/phase (phase 0 sparse bare).
- Dropped gear is enchanted (CosmicPE-style): count by
  source/tier/phase, heroic only phase 4+, as finished form of its
  orange base.
- Spawner grind: 12 effective spawners, 950 kills/h cap, shared
  throughput /sqrt(grinders).
- Books: cheap core first (simple/unique/elite), expensive tiers
  only for developed/maxing pieces.
- Enchanting roster-wide: 3 books/member/Enchanter visit,
  least-enchanted equipped piece, then owned spares; live = sim.
- Spares assigned to member closest to completing that set;
  hourly roster-wide spare-set assembly (stored spares only).
- Objective ladder per member: first_cosmic_set → complete_gset →
  few_gsets → fully_maxed_set → max_more_sets. Owned sets counted
  equipped + spares (`memberOwnedSets`).

## Max spec (screenshots)

14–16 slots/piece (Orb +5/+6/+7 on 9), ~12–15 custom enchants/piece:
helmet 14, chestplate 16, leggings 15, boots 14 final enchants
(`EnchantmentKnowledge::MAX_SPEC` + `finalEnchants`, heroic replaces
orange base). Crystals (Armor + Anti M-Kit triple), masks, belt/
amulet/backpack sockets+mods, item mods, HOLY/SEMI CORRUPTED exist
in codec/catalogues. Every named screenshot enchant verified in the
230 catalogue (Paladin = paladin_armored, Obsidianshield one word,
Mark of Beast = mark_of_the_beast). Fully maxed classification:
God tier, 12+ enchants/piece, God weapon. Gaps: Blood Lust / Lucky /
Rot and Decay remain APPROX (wiki publishes no numbers).

## Heroic rule

Purple only after orange base at max level on the piece, replaced
on apply — enforced in live apply, `canApply`, `applyBook` (base
removal fixed), book targeting, dropped gear (phase 4+). Report
shows heroic count by day; SOTW stays mostly orange.

## Loot disposition

Group loot (all equipped pieces, sim = live): keep/equip, leader
offer (accept/decline/redirect, chat/history recorded), faction
chest (registry `faction_chest` + physical gear-chest deposit live),
AH bundle premium (complete set ×1.35, weapon ×1.25; one listing,
all registry pieces transfer together, original owner recorded),
sell-back negotiation. Choice weighted by greed/loyalty/cooperation,
need and value — never automatic. Player-killed loot same rules;
escrow-safe, no duplication (pieces `listed` for listing lifetime).

## Tiered simulation distances

- FULL entity: ≤96 blocks (6 chunks; widened from 64 — bases sit
  90–140 blocks from spawn, so 64 meant spawn saw almost nobody).
- Client-only ghost: ≤192 blocks (12 chunks; widened from 128).
- Beyond: simulated record only, promotes seamlessly on approach.
- Caps: 40 FULL (was 32), 160 client-only (was 120); TPS guard
  sheds idle/far first (<18 half budget, <15 only 8 closest
  fighters FULL), derp PvP in front of a player never degraded.
- Visible roles per faction: scout (travels to events), worker +
  builder (outpost, expansion ≥1) — max 84 agents server-wide,
  typical near spawn: main-faction scouts FULL/ghost, cosmic bases
  ghost/simulated until approached. Promotion triggers: distance,
  fight/event near player, visible derp; demotion saves exact
  snapshot (position/health/gear/task), respawn gate after death.

## Owner grant (next join)

`OwnerGrantService`: configured owner (`standing-factions.owner-name`,
default Void2Steps; `standing-factions.owner-grant: true`), one-time,
idempotent per-item record (`owner-grant.json`), PVs first within
rank limit, overflow inventory, remainder pending to next join.
Contents: 11 cosmic sets (Phantom, Yeti, Engineer, Dimensional
Traveler, Dragon Slayer, Ranger, Mother of Yijki, Supreme, KOTH,
Ancient, Mutant) × 4 maxed pieces (14/16/15/14 slots+enchants,
Prot V/Unbreaking III, boots Proj Prot IV + Depth Strider III,
Armor Crystal of own set, Anti M-Kit triple helmet/boots, masks
Thanos/Animal Control/Monopoly/Terminator + Neon Emotions helmet,
amulet/backpack chestplate, Cupid's Heart belt leggings, Big Timbs
boots, Holy White Scroll) + max sword + max axe + god bow
(Flame I, Unbreaking III, Power V, Punch II, Infinity III, Lethal
Sniper V, Silence IV, Rage VI, Dimension Rift IV, Hellfire V,
Longbow IV, Eagle Eye V, Unfocus V, Arrow Lifesteal V, Piercing V,
Snare IV, Cringe I; 12 slots). 47 items, registry provenance
`owner_grant`. Live Bedrock verification NOT done.

## Measured distribution (main 7-day sim, seed 20261212)

Per-member owned complete G-Sets (equipped + spares):
day 5 median 1, Q1 0, Q3 2, mean 1.15 (600 members, 689 total);
day 6 median 1, Q1 0, Q3 3, mean 1.80 (607 members, 1,091 total);
day 7 median 2, Q1 1, Q3 4, mean 2.56 (609 members, 1,560 total). Fully maxed sets: 0 by
day 7 — maxing (14–16 enchants/piece) is the continuing grind beyond
week 1; closest-to-maxed members are listed in the sim report.
Heroic (purple) enchants on pieces: day 1: 10, day 3: 2,749,
day 5: 16,216, day 7: 30,003 — SOTW purple scarce, grows later.
Closest to maxed: 50 enchants/set (14/12/12/12 per piece). Honest gap: median is 1 on day 5–6 (mean 1.15–1.80, top quartile
2–3, median 2 by day 7); late recruits and struggling factions pull
the median down — they are not handed sets. Full suite 2,772 PASS
exit 0 (memory_limit=2G; stage-d sims are memory-heavy). Money conservation exact, betrayals
genuine (0 valid in main run unless report says otherwise).
