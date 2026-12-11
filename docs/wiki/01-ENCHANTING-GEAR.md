# 01 — Enchanting & Gear (CosmicPE Wiki Research)

> **Scope:** Read-only wiki research for the OriginalNetwork Minecraft plugin (CosmicPE rebuild).
> **Source:** Public wiki only — `https://wiki.cosmicpe.me/wiki/` — no leaked files.
> **Researched:** 2026-12-11. **Do NOT edit code/tests/checklists from this file; it is reference only.**
> **Changelog cross-check:** `~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md`
> (46 dates, 528 items — already done separately; not redone here. Contradictions vs the
> changelog are flagged in §10, not silently resolved.)

## Pages read (all 8 assigned pages, in full)

| # | Page | URL | Published (per page footer) |
|---|------|-----|------------------------------|
| 1 | Enchanting | https://wiki.cosmicpe.me/wiki/Enchanting | 2026-12-11T11:46:01Z |
| 2 | Crystals | https://wiki.cosmicpe.me/wiki/Crystals | 2026-12-11T11:02:50Z |
| 3 | Custom Armor | https://wiki.cosmicpe.me/wiki/Custom_Armor | 2026-12-11T10:59:03Z |
| 4 | G-Set Creation | https://wiki.cosmicpe.me/wiki/G-Set_Creation | 2025-09-04T03:28:28Z |
| 5 | Item Mods | https://wiki.cosmicpe.me/wiki/Item_Mods | 2026-12-11T11:25:35Z |
| 6 | Masks | https://wiki.cosmicpe.me/wiki/Masks | 2026-03-12T15:42:04Z |
| 7 | Titan Attributes | https://wiki.cosmicpe.me/wiki/Titan_Attributes | 2025-04-01T19:02:36Z |
| 8 | Utility Items | https://wiki.cosmicpe.me/wiki/Utility_Items | 2025-08-06T03:08:33Z |

**Pages that could not be opened:** none — all 8 assigned pages opened and were read in full
(lines: Enchanting 609, Crystals 137, Custom Armor 289, G-Set Creation 118, Item Mods 514,
Masks 176, Titan Attributes 86, Utility Items 195).

**Related pages found by `site:wiki.cosmicpe.me` search but NOT in scope / not read in full:**
- `Kits` (https://wiki.cosmicpe.me/wiki/Kits) — G-Kits, Evolution Kits, Mastery Kits (`/mkits`),
  Custom Kits (`/ckits`: Warlord, Mutant). Directly relevant to Mastery enchants, M-Kit
  limitations and Mastery Shards, but outside this file's assigned page list; read it for
  a future Kits topic file. A second search (`Enchanter Soul Gems Heroic Upgrade Kruul
  Kombiner`, site-restricted) returned no results — those topics have no dedicated wiki
  pages and are only covered as sections of the pages below.
- Per-enchant drilldown pages exist (linked from the Enchanting table; ~221 enchants, see §1).
  Per the brief, these were NOT opened individually; the full Enchanting table is captured
  below instead.

## Extraction caveats (read before using this file)

- **Enchanting table tier column lost in text extraction.** The table's first column is a
  tier icon/colour per enchant (the page colour-codes enchants by rarity). The text fetch
  returns that column empty, so **tier (Simple/Unique/Elite/Ultimate/Legendary/Soul/Heroic/
  Mastery) per individual enchant is NOT captured here** — it must be recovered from the
  rendered page or the per-enchant drilldown pages. Names, descriptions and all numbers
  in the descriptions ARE captured.
- **G-Set Creation recommended-enchant table is a placeholder on the wiki.** All cells
  except `Permafrost VI` (Helmet, row 1) literally read `Row N, Col M` (see §4). Recorded
  as-is; do not treat it as a real recommendation list.
- **Stub descriptions on the wiki are recorded as stubs.** Custom Armor has `**Scorched
  Ripple**: desc`, `**Lingering TNT**: desc`, `**Sugar Burst**: desc`, `**Revenge of
  Yijki**: desc`; Titan Attributes has `more technical info here` under all five
  attributes. No content was invented for these.
- **Utility Items: several entries have no description at all** (Alchemy Shard, Item Lore
  Crystal details are minimal; Explosive Snowball's Duration/Soul Cost are literally
  "Item specific"). Recorded as-is.
- **Item Mods / Masks tier lists** are community rankings (by KTPGEAZY and D4rK Hunts),
  explicitly "do not reflect usefulness of niche" mods/masks. Tier letters S/A/B/C/D are
  captured; the lists name many mods/masks that have NO entry in the main tables — those
  names are captured in the tier-list sections only.
- **Images:** every image on each page is listed with its verbatim CDN URL in an "Images"
  subsection per page (§1.6, §2.5, §3.3, §4.4, §5.4, §6.4, §7.4, §8.4). Images were
  inspected visually where they carry information beyond the text. Images are reference
  only — NOT hotlinked or embedded into code, and NOT downloaded into the repo (viewed
  from /tmp only). One video (`Crystals.webm`) could not be viewed as a still image; see §2.5.

---

## 1. Enchanting

**Source:** https://wiki.cosmicpe.me/wiki/Enchanting (published 2026-12-11T11:46:01Z)

### 1.1 Overview

- **Enchanting** is a method to upgrade weapons and armor pieces. Abilities from
  enchantments include combat perks, status effects, resource collection enhancements,
  and other utility benefits.
- CosmicPE features both traditional vanilla enchantments and custom enchantments.
  **Enchantment tables** can be used to obtain and apply vanilla enchantments.
- **Custom enchantments can be applied only by obtaining custom enchanted books.**

### 1.2 Tiers (rarity)

- 5 primary tiers: **Simple, Unique, Elite, Ultimate, Legendary**.
- 3 special tiers: **Soul, Heroic, Mastery**.
- **Primary-tier enchantments** can directly be applied onto items and will be applicable
  right away. Most enchantments fall in this category.
- **Soul enchantments** are applicable right away, but cost **souls** for their activation.
  Players need enough **soul gems** in their inventory for the enchantment to process.
- **Heroic enchantments** are improved variants of specific primary-tier enchantments
  (e.g. **'Deadly Disarmor'** is a heroic variant of the legendary enchantment
  **'Disarmor'**). A weapon must have the **maximum level** of a primary-tier enchantment
  before the respective heroic enchantment can be applied.
- **Mastery enchantments**, like primary-tier enchantments, do not have any special
  applicability rules. However, they **restrict your ability to customize the item in
  some ways. Armorset crystals cannot be applied onto items with mastery enchantments.**

### 1.3 Books

- The primary way to gather custom enchantments is by obtaining enchantment books from
  the **Enchanter**. Right-clicking redeems the enchantment book and gives a **randomized
  enchanted book for the tier with a random level, success rate, and destroy rate**.
- Enchanted books are **color-coded based on their rarity tier** (see image in §1.6).
- **Success rate** = chance of a book successfully applying.
- **Destroy rate** = chance the equipment will be destroyed upon failed application.
- If an item having **masks** or **item mods** attached is destroyed, they will be
  **retained and given back to the player in their `/collect` inventory**.
- Special-tier enchantment books can be obtained by participating in **events**. Events
  also reward players with pre-enchanted weapons and armor pieces, magic dusts, alchemy
  shards, and randomization scrolls.
- Enchantments on an item can be **upgraded** by applying an enchantment book with an
  enchantment with a **superior level**.
- Applying a heroic enchantment onto an item **removes the respective primary-tier
  enchantment** from the item.
- If a book has unviable success or destroy rates, players may trade it with the
  **Tinkerer** in exchange for **secret dust**.

### 1.4 Utility items (as listed on the Enchanting page)

- **Alchemy Shard** — Applying this shard onto a special-tier enchanted book allows the
  **Alchemist** to combine books.
- **Black Scroll** — Removes a random enchantment from an item and converts it into an
  enchanted book.
- **Enchantment Orb** — Increases the amount of applicable enchants on armor pieces
  (Armor Enchantment Orb) or weapons (Weapon Enchantment Orb).
- **Magic Dust** — *Also known as **Primal Dust** if rate is ≥10%.* Apply onto an
  enchanted book to increase their success rate by a pre-set %.
- **Mastery Shard** — Enchanted books cannot be applied on mastery kits. Applying this
  shard onto an enchanted book lifts the restriction.
- **Randomization Scroll** — Apply onto an enchanted book to reroll the success and
  destroy rates.
- **Transmog Scroll** — Organizes enchantments by rarity and adds a lore count
  (e.g. `[12]`) to item name.
- **White Scroll** — To protect an item from being destroyed during book application,
  apply a white scroll onto the item. This protects the item from the next failed book
  application by consuming the scroll instead of destroying the item.
- (Full utility-item details, incl. soul costs/cooldowns, are in §8; the Enchanting page
  lists only the summaries above. Utility items can be obtained by participating in
  various events.)

### 1.5 Limitations

- Every enchantment book is applicable to certain types of items (e.g. bow, axe, sword,
  helmet, etc.). However, it is possible to obtain weapons from loot tables that have
  otherwise **illegal enchantments** on them (e.g. a sword with an axe-only enchantment).
- Lower **ranks** have a **low applicable and usable custom enchantments limit**.
- Enchantments on an item **cannot be downgraded or doubled**.

### 1.6 Images — Enchanting

| # | Image (verbatim URL) | What it shows / what it adds beyond the text |
|---|----------------------|-----------------------------------------------|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/1/11/EnchantingArmor.webp/400px-EnchantingArmor.webp | In-game tooltip of a **"Heroic Hyper Helmet of Hermes [7]"** (orange name; `[7]` = lore/enchant count, cf. Transmog Scroll). Below it, blue "Equipment", then vanilla enchants in white (Protection IV, Unbreaking III), then custom enchants colour-coded by rarity: orange (Clarity II, Enlighted I, Overload I, Angelic II, Valor II) and light-blue/cyan (Trickster VII, Smoke Bomb V). Bottom line in italic orange: *"A legendary agile helmet."* A crafting-grid GUI is visible behind the tooltip, with armour icons down the left side. **What it adds:** the exact lore layout and colour coding (orange vs cyan custom-enchant lines, `[N]` count, italic flavour line) that the text does not spell out. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/6/60/EnchantedBookRarityColor.png/300px-EnchantedBookRarityColor.png.webp | Two-part image. Left: a chest/inventory grid of enchanted books in many colours (white/grey, green, light blue, yellow/gold, red/pink top rows; purple/magenta bottom) — the rarity colour-coding. Right: tooltip of a **"Death God II"** book (orange title): "86% Success Rate" (green), "29% Destroy Rate" (red), yellow description *"Attacks that bring your HP to (level+4) hearts or lower have a chance to heal you for (level+5) hearts instead."*, white *"Helmet Enchantment, Max Level: III"*, white *"Drag n' Drop onto item to enchant."* **What it adds:** book tooltip layout (success/destroy rates, applicable item type, max level in lore — cf. changelog 2024-11-07 "Enchanted Books now display their Max Level in lore") and the actual book colours. |

> **Image method:** images were downloaded to `/tmp/wiki-images/` for visual inspection only
> (NOT into the repo, NOT embedded in code). All image URLs above are verbatim from the wiki
> page. No image on this page failed to load.

### 1.7 Available enchantments — full table (221 entries)

The wiki table has three columns: tier icon (colour), Name, Description. The tier-icon
column does **not** survive text extraction, so tier per enchant is not recorded here —
see "Extraction caveats" at the top. Descriptions below are transcribed verbatim from the
page. Per-enchant drilldown pages exist for (presumably) each entry; they were NOT opened
individually per the brief.

| Name | Description |
|------|-------------|
| Absolute Domination | Negates a % of enemy armor set bonuses that reduce incoming damage up to 50% of the damage negation value, based on level. |
| Aegis | If you are taking damage from more than (8-level) enemies in a short period, the damage from any additional players beyond that initial group will be halved. |
| Alien Implants | Automatically heal 2x the HP of normal Implants at 2x the rate, and at max level all hunger loss is disabled. |
| Angelic | Heals health over time whenever damaged, this enchantment IS stackable in terms of activation chance; however you can only have 1 active healing task from Angelic at any given time. |
| Anti Gank | If more than (6-level) enemies hit you in a short period, your outgoing damage will be multiplied by up to 1.5x depending on the amount of enemies nearby. |
| Anti Gravity | Super jump but does not negate fall damage. |
| Aquatic | Gives permanent water breathing. |
| Armored | Decreases damage from enemy swords by 1.85% per level, this enchantment is stackable. |
| Arrow Break | Chance for arrows to bounce off and do no damage to you whenever you are wielding an axe with this enchantment on it. |
| Arrow Deflect | Prevents you from being damaged by enemy arrows more often than once every level x 400 milliseconds. |
| Arrow Lifesteal | A chance to steal health from opponent while fighting. |
| Assassin | The closer you are to your enemy, the more damage you deal (up to 1.25x). However, if you are more than 2 blocks away, you will deal LESS damage than normal. |
| Atomic Detonate | Summons up to a 7x7x7 explosion around any block you break. |
| Auto Sell | Automatically sells all blocks broken by your pickaxe for /shop value. |
| Auto Smelt | Ores are automatically smelted when mined. |
| Avenging Angel | Heal to full HP when an ally dies within upto 100 blocks of your location and receive absorption hearts for up to 10 seconds. |
| Barbarian | Multiplies damage against players who are wielding an AXE at the time they are hit. |
| Berserk | A chance of strength and mining fatigue. |
| Bewitched Hex | Once a target is afflicted with Bewitched Hex, a portion of all outgoing damage is reflected back onto them for up to 8 seconds. |
| Bidirectional Teleportation | Chance to grapple an enemy towards you, or trap them for 1-2s. Functions like regular teleportation when you hit an truce, ally or faction member. [sic — "an truce" as on wiki] |
| Bitter Overwhelm | Chance to disable enemy's ability to inflict Reflective Block on you for 6s with every hit. Upon disabling, you will deal +level% Outgoing Damage. |
| Blackout | Chance to disable your enemy's armor crystals for a brief period of time. |
| Blacksmith | Chance to heal your most damaged piece of armor by 1-2 durability whenever you hit a player, but when it procs your attack will only deal 50% of the normal damage. |
| Bleed | Applies bleed stacks to enemies that decrease their movement speed. Use in combination with Devour and Blood Lust. |
| Blessed | A chance of removing debuffs. |
| Blind | A chance of causing blindness when attacking. |
| Block | A chance to increase damage and redirect an attack. |
| Blood Link | A chance to heal you for 1-2hp whenever your Guardians take damage. |
| Blood Lust | A chance to heal you whenever an enemy player within 7x7 blocks is damaged by the Bleed enchantment. |
| Bloody Deep Wounds | Increases the chance of you giving the bleed effect, and significantly increases outgoing damage based on the number of Bleed stacks your enemy has. |
| Boss Slayer | Deal an extra (level * 5)% base damage to bosses. |
| Brutal Barbarian | Significantly multiplies damage against players who are wielding an AXE at the time they are hit. |
| Cactus | Injures your attacker but does not affect your durability. |
| Chain Lifesteal | A chance to regain health from multiple enemies near your damaged target based on level. |
| Clarity | Immune to Blindness up to level of clarity enchantment. |
| Cleave | Damages players within a radius that increases with the level of enchant. |
| Combat Medic | Chance to remove a bleed stack when your Bleed enchant procs. |
| Commander | Nearby allies are given haste. |
| Confusion | A chance to deal nausea to your victim. |
| Corrupt | Deals damage overtime to enemy players, unless enemy has Inversion. If enemy player has Inversion, strikes that would normally heal them from Inversion will damage them instead. |
| Cowification | Shoots exploding cows. |
| Creeper Armor | Immune to explosive damage, at higher levels you take no knockback from them and they have a chance to heal you. |
| Curse | Gives strength, slowness and resistance at low hp. |
| Custom Creeper Armor | Immune to explosive damage, at higher levels you take no knockback from them and a chance to ignore enemy custom creeper damage (at level 3, you are 100% immune). |
| Deadly Disarmor | Chance to bypass enemy Sticky enchant and unequip a random mask or an armorpiece an enemy has equipped. (Heroic variant of Disarmor — see §1.2.) |
| Death Coffin | Any damage dealt to enemy players under 33% HP applies to all enemies within (level) blocks of target. |
| Death God | Attacks that bring your HP to (level+4) hearts or lower have a chance to heal you for (level+5) hearts instead. |
| Death Pact | Take less damage for every 10% of missing HP, while also dealing slightly less damage (based on level). |
| Deathbringer | Chance to deal double damage. |
| Decapitation | Victims have a chance of dropping their head on death. |
| Deep Bleed | Enemies affected by Deep Bleed are slowed up to 200% more, take more damage, and heal allied players with Blood Lust for up to 200% more. |
| Deep Wounds | Increases the chance of you giving the bleed effect. |
| Demonforged | Increases durability loss on your enemy's armor. |
| Demonic Gateway | Behold the power! Ender Crystals spawn surrounding you targeting all nearby foes! Devastating witherheads will be flung towards them delivering 1 of 3 possible outcomes on impact: Trap — Forcing you for a moment to be completely grounded to one spot; Dealing damage pure and raw; Knocking your enemies back if they are too close to the crystals. |
| Demonic Lifesteal | Heals much more HP at a greatly increased rate compared to normal Lifesteal. |
| Destruction | Automatically damages and debuffs all nearby enemies. |
| Detonate | Summons up to a 3x3x3 explosion around any blocks you break. |
| Devour | Multiplies damage dealt to players with active bleed stacks from the Bleed enchantment. |
| Dimension Rift | Chance to turn blocks underneath target to soul sand, and possibly webs ontop. |
| Diminish | When this effect procs, the next attack dealt to you cannot deal more than the (total amount of damage / 2) you took from the previous attack. (i.e. if you're damaged for 2HP, the next attack cannot deal more than 1HP of damage.) |
| Disarmor | A slight chance of removing one piece of armor from your enemy. |
| Discombobulate | Spoofs your distance and hides your name on all enemy and neutral /near lookups. |
| Disintegrate | Chance to deal double durability damage to all enemy armor with every attack. |
| Divine Enlighted | High chance of healing lots of HP while taking damage. |
| Divine Immolation | Active soul enchant. Your weapons are imbued with divine fire, turning all your physical attacks into Area of Effect spells and igniting divine fire upon all nearby enemies. |
| Divine Light | When you are inflicted with the Blackout effect, instead of disabling your defensive armor crystal bonuses for a brief period of time, all enemies you hit have a chance (up to 100% at max level) to disable theirs instead. |
| Dodge | Chance to dodge physical enemy attacks, increased chance if sneaking. |
| Dominate | Chance to weaken enemy players on hit, causing them to deal (level x 5%) less damage for (level x 2) seconds. |
| Double Strike | A chance to attack twice in one swing. All your enchantments can re-proc on this second attack, and it occurs instantly. |
| Drunk | Slowness and slow swinging with a chance to give buffed strength. |
| Eagle Eye | Chance to deal 1-4 durability damage to ALL armor pieces of enemy player. The # of durability damage dealt is based on how far of a bow shot you hit them with. The further away, the more durability damage. |
| Enchant Reflect | Chance to cause enemy offensive enchants up to Legendary (up to level) to proc on themselves instead of you. |
| Ender Shift | Gives a speed/health boost at low hp. |
| Ender Walker | Wither and Poison do not injure and have a chance to heal at high levels. |
| Enlighted | Can heal hearts while taking damage. |
| Enrage | The lower your HP is, the more damage you deal. |
| Epidemic Carrier | When near death summons powerful Stun Creepers to avenge you. |
| Ethereal Dodge | Increased proc rate over normal Dodge, with a small chance to gain Speed V for a few seconds on successful dodge. All fall damage is disabled. |
| Execute | Damage buff when your target is at low hp. |
| Experience | Gives more exp when mining blocks. |
| Explosive | Explosive arrows. |
| Explosive Expert | Allows Atomic Detonate to work on all block types for pickaxes, spades, and axes irregardless of the tool being used. [sic — "irregardless" as on wiki] |
| Exterminator | Temporarily disable your enemies Undead Ruse Zombies, Guardians, and Spirits from spawning. |
| Extreme Insanity | You swing your axe like a maniac. Multiplies damage against players who are wielding a SWORD at the time they are hit. |
| Farcast | Chance to knockback melee attackers by a couple of blocks when they hit you. The lower your health, the higher the chance to proc. |
| Featherweight | A chance to give a burst of haste. |
| Feign Death | Chance to fake death and vanish for up to 6 seconds, or until you have damaged a player (levelx) times. [sic — "(levelx)" as on wiki] |
| Frozen | Can cause slowness when attacked. |
| Fuse | Allows Auto Smelt to apply to blocks destroyed by the Detonate enchantment. |
| Gears | Added speed when equipped. |
| Ghost | Invisible to /near lookups while in friendly territory depending on level of enchantment. |
| Ghostly Ghost | Invisible to all /near lookups when outside of a certain range depending on the enchantment level. Level 1: 25 blocks; Level 2: 50 blocks; Level 3: 100 blocks. |
| Glowing | Gives permanent night vision. |
| Godly Overload | A very large permanent increase in hearts. |
| Greatsword | Multiplies damage against players who are wielding a BOW at the time they are hit. |
| Guardians | Chance to spawn iron golems to assist you and watch over you. |
| Guided Rocket Escape | Blast off into the air and briefly gain flight for (level x 1s). |
| Hardened | Armor takes less durability damage. |
| Haste | Allows you to swing your tools faster. |
| Headless | Victims have a chance of dropping their head on death. |
| Healing | Heals friendly players hit with arrow shot by this bow. Also has a chance to increase durability of armor and give absorption/health boost. |
| Heavy | Decreases damage from enemy bows by 2% per level, this enchantment is stackable. |
| Hellfire | All arrows shot by you turn into explosive fireballs. |
| Hero Killer | Deal (Level x 5%) more damage to players wearing heroic armor. |
| Heroic Enchant Reflect | Chance to cause enemy offensive enchants up to heroic (up to level) to proc on themselves instead of you. |
| Hex | Once a target is affected by Hex, a portion of all their outgoing damage is reflected back onto them for up to 4 seconds. |
| Hijack | Chance to convert summoned enemy Guardians into your own when they are shot with an arrow. |
| Holy Aegis | If you are taking damage from more than 1 enemy in a short period, the damage from additional enemy players beyond that initial enemy will be decreased based on the number of additional enemies damaging you. |
| Horrify | Chance to inflict enemies within a 32x32 radius with 'Horror', confusing them and enabling friendly fire for up to 4 seconds. |
| Ice Aspect | A chance of causing the slowness effect on your enemy. |
| Immortal | A passive soul enchant that prevents your armor from taking durability damage in exchange for souls. |
| Implants | Passively heals +1 health and restores +1 hunger every few seconds. |
| Infernal | Explosive fire effect. |
| Infinite Luck | Negates incoming Specialty Armor Set Bonuses depending on enchantment level. Level 1 — Ranger, Yeti (including bonuses from the Ranger bow); Level 2 — Supreme; Level 3 — Phantom; Level 4 — Mother of Yijki (including the Revenge of Yijki passive ability); Level 5 — Dimensional Traveler (including the passive Traveler ability). |
| Inquisitive | Increases EXP drops from mobs. |
| Insanity | You swing your axe like a maniac. Multiplies damage against players who are wielding a SWORD at the time they are hit. |
| Insomnia | Gives slowness, slow swinging and confusion. |
| Inversion | Damage dealt to you has a % chance to be blocked and heal you for 1-3 HP instead. |
| Kill Aura | Chance to kill multiple monsters in a stack each death event. |
| Lava Strider | Depth Strider, but for Lava. |
| Leadership | The more allies near you, the more damage you deal. |
| Lethal Sniper | Headshots by projectiles have a high chance to deal atleast 3.5x damage up to 4.0x. [sic — "atleast" as on wiki] |
| Lifebloom | Completely heals allies and truces on your death. |
| Lifesteal | A chance to regain health when attacking. |
| Lightning | A chance to strike lightning where you strike. |
| Longbow | Greatly increases damage dealt to enemy players that have a bow in their hands. |
| Lucky | You will find yourself more lucky in all Cosmic situations. |
| Maliciously Corrupt | In addition to an amplified version of the effects of Corrupt, enemies maliciously corrupt will experience Block enchantment proc 20% less often. |
| Mark of the Beast | Once an enemy is afflicted with the mark, all incoming damage is increased by 2x for up to 5 seconds. |
| Marksman | Increases damage dealt with bows, this enchantment is stackable. |
| Martyr Valor | Reduces incoming damage while wielding a sword by up to 36%. This enchantment is stackable. |
| Master Blacksmith | Chance to heal your most damage piece of armor by 2-3 durability whenever you hit a player, but when it procs your attack will only deal 75-100% of the normal damage. [sic — "most damage piece" as on wiki] |
| Master Inquisitive | Massively increases EXP drops from mobs. |
| Mega Heavy | Decreases damage from enemy bows by 10% plus an additional 2% per level! This enchantment is also stackable. |
| Metaphysical | A chance to resist the slowness given by enemy Trap, Snare, and Pummel enchantments. At max level, you will only be affected approx. 10% of the time. |
| Mighty Cactus | +50% chance per level to negate all Thorns enchantment damage. |
| Mighty Cleave | Deals up to 8 damage in up to a 4.25 block radius. |
| Molten | Chance of setting your attacker ablaze. |
| Mortal Coil | Outgoing damage has up to a 7.5% chance to weaken or disable health increasing enchantments (Overload) for the target for up to 4 seconds (based on level). |
| Nature Wrath | A passive soul enchantment that can temporarily freeze all enemies in a massive area around you, pushing them back and dealing massive nature damage. |
| Neutralize | Negate all enemy defensive enchantment's for on the damage event that neutralize activates for. This effect can stack with silence. [sic as on wiki] |
| Nimble | Increases mcMMO XP gained in Acrobatics while equipped. |
| Nocturnal Insomnia | Gives self slow digging, but in exchange has a chance to deal bonus damage while afflicted. Nerfs all enemy Lifesteal effects by up to 30%. |
| Nutrition | 1.2-2x normal hunger replenishment, allows you to eat more golden apples before contracting Golden Apple Sickness. |
| Obliterate | Extreme knockback. |
| Obsidian Destroyer | Instantly break obsidian blocks. |
| Obsidian Guardians | Chance to spawn powerful iron golems with an AoE effect that upon receiving damage pulls nearby enemies towards the caster (if within 8 blocks) or towards the golem, and inflicting the enemy with slowness for 2s, dealing more damage and a chance to trap them. |
| Obsidianshield | Gives permanent fire resistance. |
| Opening Combo | Deal +(2 * level)% Outgoing Damage for 5 seconds when entering combat. This effect has a 60 second cooldown between procs. |
| Overload | Permanent increase in hearts. |
| Overwhelm | Chance to disable enemy's ability to inflict Reflective Block on you for 6s with every hit. |
| Oxygenate | Refills oxygen levels when breaking blocks under water. |
| Pacify | A chance to pacify your target, preventing them from building rage stacks for 1-3 seconds depending on level. |
| Paladin Armored | Stackable Enchantment. Negates 150% more enemy sword damage than normal Armored per level. A chance to be Blessed every time you are struck by an enemy sword. |
| Paradox | Heals all nearby allies in a massive area around you for a portion of all damage dealt to you. |
| Paralyze | Gives lightning effect and a chance for slowness and slow swinging. Also inflicts direct damage on proc. |
| Perfect Solitude | Increases chance and length of the Silence enchantment procing on enemy players by up to 6X. |
| Permafrost | A chance to transform nearby blocks into snow and ice when damaged, reducing your incoming damage while standing on the blocks and causing fatigue in the attacker (based on level). |
| Permanent Execute | Amplified version of Execute, deal even more bonus damage when your target is <6HP. |
| Phoenix | Passive soul enchantment. An attack that would normally kill you will instead heal you to full HP. Can only be activated once every couple minutes. |
| Piercing | Inflicts more damage. |
| Plague Carrier | When near death summons creepers and debuffs to avenge you. |
| Planetary Deathbringer | An increased chance to deal 2.5x damage. |
| Poison | A chance of giving the poison effect. |
| Poisoned | Chance to give poison to your attacker. |
| Poltergeist | Immune to Nature's Wrath snare, a chance to negate Dimensional Traveler and Mother of Yijki stun and damage from set abilities. Also negates all fall damage. |
| Polymorphic Metaphysical | A chance to resist the slowness given by enemy Trap, Snare, Pummel, and Ice Aspect enchantments. At max level, you will only be affected approx. 10% of the time. |
| Protection | Automatically heals and buffs all nearby faction allies. |
| Pummel | Chance to slow nearby enemy players for a short period. |
| Ragdoll | Whenever you take damage you are pushed far back. |
| Rage | For every combo hit you land, your damage is multiplied by 1.1x. |
| Ravenous | A chance to regain hunger. |
| Reality Inversion | In addition to an amplified version of the effects of Inversion, up to a 28% chance when hit to remove 1 Bleed stack. |
| Reflective Block | A high chance to greatly decrease or completely negate incoming damage while blocking, and to reflect an incoming attack back on the attacker whether you are blocking or not. |
| Reforged | Protects tool durability, items will take longer to break. |
| Reinforced Tank | Decreases Damage from enemy axes by 2.25% per level, this enchantment is stackable. |
| Repair Guard | Whenever you remove a low durability piece of armor to repair it, you will get up to 10 absorption hearts (depending on level) while you are fixing it. |
| Resilience | Increases HP of your NPC if you get combat logged by 15% per level. Also has a chance to negate 50% of damage from incoming attacks that would normally kill you. |
| Righteous Anti Gank | If more than 2 enemies hit you in a large period, your outgoing damage will be multiplied by up to 1.6x, or 2x if they are wielding a sword. |
| Robotic Ruse | When hit you have a chance to spawn robots that will inflict enemies with hunger and slowness. |
| Rocket Escape | Blast off into the air at low HP. |
| Rogue | Active soul enchant. Deal 1.5x damage if hitting your enemy from behind (enemies can be hit with Rogue once every 5 seconds). |
| Rot and Decay | Decay the world around you, increasingly damaging the health and durability of enemies standing on decayed blocks. Also spawns Rotten Corpses that deal massive durability damage to enemy players on contact. |
| Sabotage | An active soul enchantment that gives a chance to block an enemy players Rocket Escape and Guided Rocket Escape from activating. |
| Self Destruct | When close to death buffed TnT spawns around you. |
| Shackle | Prevents mobs spawned from mob spawners from suffering from knockback from your attacks. |
| Shadow Assassin | The closer you are to your enemy, the more damage you deal (up to 1.875x). However, if you are more than 2 blocks away, you will deal less damage than normal. |
| Shockwave | The chance to push back your attacker. |
| Silence | Chance to stop activation of your enemy's custom defensive enchants for a brief period of time. |
| Skill Swipe | A chance to steal some of your enemy's EXP every time you damage them. |
| Skilling | Increases mcMMO XP gained in all GATHERING skills while equipped. |
| Smoke Bomb | When you are near death, you will spawn a smoke bomb to distract your enemies. |
| Snare | Chance to slow and fatigue enemies with projectiles. |
| Sniper | Headshots with projectile deal up to 3.5x damage. |
| Solitude | Increases chance and length of the Silence enchantment procing on enemy players by up to 3X. |
| Soul Hardened | Up to 50% chance to block enemy soul trap, armor takes less durability damage. |
| Soul Master | Soul Enchants deal +(2 * level)% Outgoing Damage but cost +(10 * level)% more souls. |
| Soul Siphon | Proc'ing on outgoing damage events this enchant siphons souls and durability from enemies in large quantities! |
| Soul Tether | Active soul enchant. Chance to "tether" an enemy to you for 7s, massively decreasing enemy movement speed the further away they get from you. Affected player takes additional DMG the further away they are from you, up to 1.5x. Any damage you receive with an active tether is mirrored to your tethered enemy. When you do not have an active tether, +2% outdoing damage. [sic — "outdoing" as on wiki] |
| Soul Trap | Active soul enchant. Your axe is imbued with sealing magic, and has a chance to disable/negate all soul enchantments of your enemies on hit for (level x 4) seconds. |
| Spirit Link | Heals nearby faction/allies when you are damaged. |
| Spirits | Chance to spawn blazes that heal yourself and your allies in combat. |
| Springs | Gives jump boost. |
| Sticky | Decreases the chance of an enemy's Disarmor enchantment procing on you by 12.5% per level. At max level, you can never be disarmored. |
| Stormcaller | Strikes lightning on attacking players. |
| Tank | Decreases damage from enemy axes by 1.85% per level, this enchantment is stackable. |
| Target Tracking | Automatically /f focus any target you hit. |
| Teleblock | Active soul enchant. Your bow is enchanted with enderpearl blocking magic, damaged players will be unable to use enderpearls for up to 20 seconds, and will lose up to 15 enderpearls from their inventory. |
| Telepathy | Automatically places blocks broken by tools in your inventory. |
| Teleportation | When an ally or faction member is hit you teleport to them. |
| Thundering Blow | Can cause smite effect on your enemy. |
| Titan Trap | A chance to give a longer lasting buffed slowness effect. More resilient against metaphysical. |
| Tombstone | A chance to drop falling Anvils on nearby enemies, each anvil that lands on an enemy will inflict 10% Armor Durability damage, while also stunning and silencing them for 4 seconds. |
| Training | Increases mcMMO XP gained in all COMBAT skills while equipped. |
| Trap | A chance to give a buffed slowness effect. |
| Trickster | When hit you have a chance to teleport directly behind your opponent and take them by surprise. |
| Undead Ruse | When hit you have a chance to spawn zombie hordes to distract and disorient your opponents. |
| Unfocus | Chance to Unfocus target player, reducing their outgoing bow damage by 50% for up to 10 seconds. |
| Unrestrained Enrage | Deal stacking amounts of bonus outgoing damage when your HP is less than 100%, 75%, 50%, and 25%. |
| Valor | Reduces incoming damage while wielding a sword by up to 22.5%. This enchantment is stackable. |
| Vampire | A chance to heal you for up to 3hp a few seconds after you strike. |
| Vampiric Devour | Normal devour mechanics plus a chance to regain health when attacking (does not stack with Lifesteal). |
| Vengeful Diminish | When this effect procs, the next attack dealt to you cannot deal more than the (took amount of damage/2) you took from the previous attack, any damage above this limit will be dealt to the attacker. (I.e if you're damaged for 2HP, the next attack cannot deal more than 1 HP of damage, while the attacker is damaged by 1HP). |
| Venom | A chance of dealing poison. |
| Virus | Multiplies all Wither and Poison damage the affected target receives and has a chance to remove regeneration effects on hit. |
| Voodoo | Gives a chance to deal weakness. |
| Wither | A chance to give the wither effect. |

**Total: 221 enchant entries counted in the rendered table** (84 A–E + 137 E–W).
Per-enchant drilldown pages exist (linked from the table) but were not opened individually.

### 1.8 Enchanting — Timeline (from the page)

| Date | Entry |
|------|-------|
| 2024-11-07 | Enchanted Books now display their Max Level in lore. |
| 2020-07-31 | `/ces`: Players can now easily search for enchants compatible with a particular item type. For example, `/ces pickaxe`. Added a new category of enchantments — "Mastery". Godly Transmog Scroll: A new scroll which gives you the ability to customise the order of your enchants to your own liking. 14 Lore Enchantment Orbs: The limits have been increased once again! Go out and hunt for those orbs to create the best set possible! Enchantment books can only be applied to /mkits provided that they have a Mastery Shard applied to the book. Quick Redeem: Items compatible with this option can be redeemed all at once by redeeming one while sneaking. For example: a stack of custom enchanted books can be redeemed all at once by sneaking while redeeming one. |

**Commands captured on this page:** `/collect` (retrieve retained masks/item mods),
`/ces <item type>` (e.g. `/ces pickaxe` — search enchants compatible with an item type).

---

## 2. Crystals

**Source:** https://wiki.cosmicpe.me/wiki/Crystals (published 2026-12-11T11:02:50Z)

### 2.1 Overview

- Crystals are items applicable to **strictly armor pieces**. There are three types of
  armor-related crystals: **Armor Set Crystals, Anti-MKit Crystals, Omni Crystals**.
  (Note: despite "strictly armor pieces", Omni Crystals can also be applied to
  non-specialty swords and axes — see §2.4.)
- **Armor Crystals and Anti-MKit crystals can be extracted** using a **Crystal Extractor**
  (Ghast Tear). Omni Crystals **cannot** be extracted with a Crystal Extractor.

### 2.2 Armor Set Crystals

- Armor Set Crystals (Nether Star) contain fragments of the special armor set bonuses
  that can be applied to regular armor. Each Armor Crystal will provide **roughly 20% of
  full armor set bonuses**; full armor sets are **not required** to receive crystal buffs.

**Usage, Application and Limitations**

- Only **one armor crystal** can be applied per armor piece.
- Armor Crystals can only be applied to **non-specialty armor pieces**.
- An individual armor crystal can have **up to four crystal bonuses**.
- Players are able to have a **maximum of 16 armor crystal bonuses** on any full set of armor.
- Armor Crystals can be **mix and matched**. Players can use a helmet with a Phantom
  crystal attached, and a chestplate with a Ranger crystal attached and receive both of
  the crystal bonuses.

**Armor Set Crystals table**

| Armor Set | Abbreviation | Bonuses |
|-----------|--------------|---------|
| Phantom | P | +12.5% Outgoing Damage |
| Engineer | E | -9% Incoming Damage; 20% B-2 Bomber Ability |
| Dimensional Traveler | D | +7.5% Outgoing Damage; 20% Dimensional Shift Ability |
| Dragon Slayer | D | +3% Outgoing Damage; -5% Incoming Damage; 10% Silence Immunity; 10% Freeze Immunity |
| KOTH | K | +5% Outgoing Damage; +12.5% PvE Damage |
| Ranger | R | -5% Incoming Bow Damage; +6% Outgoing Bow Damage; 10% Teleblock Immunity |
| Supreme | S | +3% Outgoing Damage |
| Yeti | Y | -2.5% Incoming Damage; +2.5% Outgoing Damage; 2% Sugar Burst Ability |
| Mother of Yijki | M | -5% Incoming Damage; 20% Revenge of Yijki Ability |

**Attainability**

- Players will primarily come across **single** armor set crystals, with **doubles,
  triples and quads** being made at **Kruul's Kombiner**.
- Coveted multi armor crystals can also be attained from **Events, End, Bosses, Ruins,
  `/bah`** and various **Lootboxes and Cosmic Crates**.
- **Tinkering any piece of special set armor will award a 20% success rate Armor
  Crystal.** ⚠️ See §10 contradiction #1 — the page's own Timeline (2025-08-05) says
  this ability was REMOVED.

### 2.3 Anti M-Kit Crystals

- Anti M-Kit Crystals (Nether Star) are Crystals that **negate certain enemy mastery
  enchants that come with M-Kits**. While Anti M-Kit crystals are normally active **100%
  of the time**, there are things that can negate them, such as **Blackout** and
  **Baby Reindeer**.

**Usage, Application and Limitations**

- Similar to Armor Crystals, Anti M-Kit crystals can come in **single, double and triple**
  formats. **One triple Anti M-Kit crystal can negate all M-Kit enchants.**
- Anti M-Kit Crystals **cannot be applied to M-Kit armor**.

**Anti M-Kit Crystals table**

| Mastery Kit | Abbreviation | Negates |
|-------------|--------------|---------|
| Ghost | G | Horrify; Poltergeist; Mark of the Beast; Feign Death |
| Necromancer | N | Soul Siphon; Mortal Coil; Rot and Decay; Demonic Gateway |
| Death Knight | D | Chain Lifesteal; Death Pact; Permafrost; Tombstone |

**Attainability**

- Anti M-Kit crystals are relatively common, with obtainability ranging from **envoys,
  space chests, Bosses, Events** and various **Lootboxes and Cosmic Crates**.

### 2.4 Omni Crystals

- Omni Crystals (Snowball) are a type of crystal that allows a **non-specialty armor
  piece to be used with all Special Sets**.

**Usage, Application and Limitations**

- Omni Crystals **can not be extracted** using a Crystal Extractor (Ghast Tear).
- Omni Crystals **can not be used with an Ancient Armor Set**.
- Omni Crystals **can also be applied to non-specialty swords and axes**.
- Using an Omni Crystal on a non-specialty weapon **grants weapon bonuses, regardless of
  whether it matches the designated weapon of the armor set**.

**Attainability**

- Omni Crystals are relatively common, with obtainability ranging from **Events, `/bah`,
  Timeless Dragon**, and various **Lootboxes and Cosmic Crates**.

### 2.5 Images — Crystals

| # | Image (verbatim URL) | What it shows / what it adds beyond the text |
|---|----------------------|-----------------------------------------------|
| 1 | https://cdn.wiki.cosmicpe.me/e/ec/Crystals.webm | **Video, 11.4 s, 1074×550, VP8 + Opus audio.** In-game screen recording of a player viewing armor crystals in a crafting/inventory GUI (base interior with red carpet, purple walls). Tooltips visible for a "Ranger Crystal (R, …)" and a "Multi Armor Crystal (E, …)" (Engineer) listing "Crystal Bonuses". Demonstrates the in-game crystal tooltip layout; exact tooltip text is not legible at video resolution. Could not be viewed as a still image — frames were extracted with ffmpeg for inspection. |
| 2 | https://cdn.wiki.cosmicpe.me/6/6f/Ghast_tear.png | Crystal Extractor icon: standard Minecraft Ghast Tear sprite (white/blue teardrop), 16×16. |
| 3 | https://cdn.wiki.cosmicpe.me/4/41/Nether_star.png | Armor/Anti-MKit crystal icon: standard Minecraft Nether Star sprite (white 4-point star, yellow centre), 16×16. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/3/3d/Antimkit.jpeg/350px-Antimkit.jpeg.webp | In-game tooltip of a **"Multi Anti M-Kit Crystal (G, N, D)"**: yellow title, "100% Success Rate" (green), "Apply to any piece of armor to negate the following custom Mastery Enchantments:" then Ghost (green) — Horrify, Poltergeist, Mark of the Beast, Feign Death; Necromancer — Soul Siphon, Mortal Coil, Rot and Decay, Demonic Gateway; Death Knight (blue) — Chain Lifesteal, Death Pact, Permafrost, Tombstone. **Adds:** the triple-crystal format, the exact tooltip wording, and the 100% success rate — none of which the text states. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/2/29/Omnicrystal.jpeg/350px-Omnicrystal.jpeg.webp | In-game tooltip of an **"Omni Crystal (100%)"** (cyan title): "Apply to any non-speciality weapon or armor piece to transform it into an Omni Item. An item that acts as any unique armorset piece. EX: 1 Omni item, 3 Phantom items equipped would apply the Phantom Set Bonus to player." **Adds:** the 100% success rate and the 1-Omni + 3-set-pieces example — neither is in the text. Note the tooltip says "non-speciality weapon or armor piece" while §2.1 says crystals apply "strictly" to armor — the Omni weapon use is the exception. |
| 6 | https://cdn.wiki.cosmicpe.me/0/04/Snowball.png | Omni Crystal icon: standard Minecraft Snowball sprite (white/blue ball), 16×16. |

All 6 Crystals images loaded successfully (video verified as a valid 955,557-byte WebM).

### 2.6 Crystals — Timeline (from the page)

| Date | Entry |
|------|-------|
| 2025-08-05 | Removed the ability to /tinker armor set peices into single crystals to ensure steady map progression. [sic — "peices"] |
| 2025-02-13 | Loot Tables: Added quad crystals to heroic envoys. Loot Tables: Removed double crystals from heroic envoys — triples and quads only from heroic envoys. Loot Tables: Added double and triple armor crystals to godly chests. Loot Tables: Added crystal extractors to legendary and godly chests. Loot Tables: Added quad crystals to /bah. Loot Tables: Resolved an issue with Perfect KADP DADY Armorset lootbox causing crystal lore to persist after crystal extractor had been used — for those affected please make a ticket. |
| 2025-02-07 | Crystal: Buffed phantom armor Crystal to +12.5%. Loot Tables: Reintroduced armor set crystals. Loot Tables: Added single armor crystals to godly chests. |
| 2023-10-27 | Blackout once again negates anti-mkit crystals. |
| 2021-10-23 | Bug Fix: Blackout no longer negates anti-mkit crystals. |
| 2021-05-09 | Bug Fix: Blackout now affects Anti-MKit crystals. |
| 2021-03-09 | Added Crystal Golem Inventory Pet: A pet that increases the application chance of armor set crystals by up to 5%. |
| 2020-07-31 | Introducing Anti M-Kit Crystal: This refined crystal will empower you to stand up to those who dare challenge you in M-Kits. Introducing Armor Set Crystals: A revolutionary way to turn pointless gear into something that should be feared. You can now customise your own sets with Armor Crystals. To obtain armor crystals, simply tinker any custom armor set piece to get 20 pct success crystal. Apply these to all set pieces to complete the set and benefit from the bonus. Crystal Extractor: Crystal Extractors will remove a random crystal from a piece of armor and give you the crystal at the specified pct. |

**Commands captured on this page:** `/bah` (buy/sell crystals), `/tinker` (referenced in
timeline; ability removed 2025-08-05).

---

## 3. Custom Armor

**Source:** https://wiki.cosmicpe.me/wiki/Custom_Armor (published 2026-12-11T10:59:03Z)

### 3.1 Overview

- CosmicPE has custom armor properties, allowing players to enhance their gameplay with
  powerful, enchanted gear tailored to different combat styles.
- Two categories: **Heroic Armor** and **Special Sets**.

### 3.2 Heroic Armor

- Heroic Armor is a special type of armor that is **stronger than diamond**.
- Heroic Armor can be both **specialty and non-specialty**.
- **Diamond Armor, both specialty and non-specialty, can be upgraded to its heroic
  counterpart using a Heroic Upgrade (Yellow Dye).**
- Heroic Armor for both special and non-specialty sets will appear as **red colored
  leather armor**, with weapons appearing as **golden swords or axes**. Each specialty
  set has its own distinctive colour when in the heroic variant.
  (The page photos show the distinctive per-set colours — see §3.3; the "red leather"
  description matches the generic/non-specialty Heroic set photo.)

### 3.3 Images — Custom Armor

All 10 set photos are in-game equipment-screen screenshots: the same player model
(blonde/brown hair, dark sleeves, brown boots) standing on a black background, with the
armour-slot column on the left (helmet, chestplate, leggings, boots, shield slot). Each
set is dyed-leather style in its own colour. The photos are the ONLY place the wiki
gives the actual colours.

| # | Image (verbatim URL) | Page section | What it shows |
|---|----------------------|--------------|---------------|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/4/41/Heroic_armor2.jpeg/300px-Heroic_armor2.jpeg.webp | Heroic Armor | Player in **red** leather armour (full set) — the generic Heroic look. |
| 2 | https://cdn.wiki.cosmicpe.me/c/c0/Yellow_dye.png | Heroic Armor (Heroic Upgrade) | Heroic Upgrade icon: standard Minecraft Yellow Dye sprite (yellow powder pile), 16×16. |
| 3 | https://cdn.wiki.cosmicpe.me/e/e3/Golden_sword.png | Heroic Armor | Heroic weapon icon: standard Minecraft Golden Sword sprite, 16×16. |
| 4 | https://cdn.wiki.cosmicpe.me/9/91/Golden_axe.png | Heroic Armor | Heroic weapon icon: standard Minecraft Golden Axe sprite, 16×16. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/3/3d/Ancient_armor2.jpeg/300px-Ancient_armor2.jpeg.webp | Ancient | Player in **dark navy / near-black with purple tint** armour. |
| 6 | https://cdn.wiki.cosmicpe.me/thumb/2/26/Trav_armor2.jpeg/300px-Trav_armor2.jpeg.webp | Dimensional Traveler | Player in **purple/magenta** armour. |
| 7 | https://cdn.wiki.cosmicpe.me/thumb/1/1d/Dragon_armor2.jpeg/300px-Dragon_armor2.jpeg.webp | Dragon Slayer | Player in **yellow-green / lime** armour. |
| 8 | https://cdn.wiki.cosmicpe.me/thumb/0/09/Engineer_armor2.jpeg/300px-Engineer_armor2.jpeg.webp | Engineer | Player in **orange-brown / bronze** armour. |
| 9 | https://cdn.wiki.cosmicpe.me/thumb/0/04/Koth_armor2.jpeg/300px-Koth_armor2.jpeg.webp | KOTH | Player in **bright pink/magenta** armour. |
| 10 | https://cdn.wiki.cosmicpe.me/thumb/3/31/Ranger_armor2.jpeg/300px-Ranger_armor2.jpeg.webp | Ranger | Player in **bright green** armour. |
| 11 | https://cdn.wiki.cosmicpe.me/6/65/Bow.png | Ranger (weapon bonus) | Ranger weapon icon: standard Minecraft Bow sprite, 16×16. |
| 12 | https://cdn.wiki.cosmicpe.me/thumb/2/2c/Supreme_armor2.jpeg/300px-Supreme_armor2.jpeg.webp | Supreme | Player in **dark red / maroon** armour. |
| 13 | https://cdn.wiki.cosmicpe.me/thumb/6/65/Yeti_armor2.jpeg/300px-Yeti_armor2.jpeg.webp | Yeti | Player in **light cyan / ice-blue** armour. |
| 14 | https://cdn.wiki.cosmicpe.me/thumb/9/9b/Yijki_armor2.jpeg/300px-Yijki_armor2.jpeg.webp | Yijki | Player in **white / silver-grey** armour. |

All 14 Custom Armor images loaded successfully. Note: the page has **no photo for the
Mutant set** (listed in §3.4 but imageless) and no separate photos for the set weapons
(Time Splitter, Engineer Hammer, KOTH sword/axe, Phantom Scythe, Ranger Bow, Supreme
Fanny Pack, Yeti Maul, Yijki's World Ender) — only the golden sword/axe and bow icons.

### 3.4 Special Sets

- "Special Sets", more commonly known as "Armor Sets", are full sets of unique gear that
  provide various different attributes to the user. Special Sets can be both **heroic
  and diamond**. **All four armor pieces must be worn in order for bonuses to apply.**
- Armor Sets typically serve as a **precursor to Crystals** on the power progression curve.
- There are **11 special sets** on CosmicPE.

#### Ancient

- +35% Outgoing Damage
- +10% Outgoing Damage from Soul Enchants
- -15% Incoming Damage
- -50% Knockback
- Auto Bless
- Leviathan's Curse Ability
- **Auto Bless**: `/bless` is executed automatically every 10s.
- **Leviathan's Curse**: Deal +x% more outgoing damage for x seconds. (x values not
  stated on the wiki.)

#### Dimensional Traveler

- +30% Outgoing Damage
- Dimensional Shift Passive Ability
- **Time Splitter Bonus** (Golden Axe):
  - +10% Outgoing Damage
  - Immune to Monopoly Mask

#### Dragon Slayer

- +15% Outgoing Damage
- *-15% Incoming Damage [sic — asterisk as on wiki]
- Immune to Freezes
- Mastery Enchant Reflect X
- Negate 75% of Enemy Silence
- +25% Mastery Enchant Negation

#### Engineer

- -35% Incoming Damage
- Invisible on `/near`
- Immune to Teleblock
- Gears IV
- B-2 Bomber Passive Ability
- **Engineer Hammer Bonus** (Golden Sword):
  - +15% Outgoing Damage
  - +10% Incoming Damage
  - +20% B-2 Bomber Ability
  - Immune to World Destroyer Pet
  - Immune to Shockwave, Obliterate, Guardians

#### KOTH

- +20% PvP Damage
- +20% PvE Damage
- Auto Bless
- No Fall Damage
- **KOTH PvP Sword Bonus** (Golden Sword): +7.5% Outgoing Damage
- **KOTH PvP Axe Bonus** (Golden Axe): +50% Outgoing Durability Damage
- **Auto Bless**: `/bless` is executed automatically every 10s.

#### Mutant

- Up to +10% Outgoing Damage
- Up to -8% Incoming Damage
- Scorched Ripple **OR** Lingering TNT Ability
- **Scorched Ripple**: desc [STUB — wiki literally says "desc"]
- **Lingering TNT**: desc [STUB — wiki literally says "desc"]
- (No photo on the page. Mutant is also the `/ckit` set — see Kits page, out of scope.)

#### Phantom

- +55% Outgoing Damage
- +25% Incoming Damage
- Guarantees one piece of Holy White Scroll'd equipment to drop per kill.
- **Phantom Scythe Bonus** (Golden Sword):
  - +5% Outgoing Damage
  - +5% Incoming Damage

#### Ranger

- -25% Damage from Enemy Bows
- +50% Increased Bow Damage with Ranger Bow
- Immune to Teleblock
- Gears IV
- **Ranger Weapon Bonus** (Bow):
  - Up to 50% increased bow damage scaled over distance.
  - +33% Bidirectional Teleportation Distance
  - -25% Incoming Damage from Enemy Bows

#### Supreme

- Gears IV
- Divine Enlighted III
- No Fall Damage / Food Loss
- +15% Outgoing Damage
- +10% Incoming Damage from Enemy Bows
- 20% Chance to Equip Item Mod: Boosted Chainsaw or Keg (5s)
- **Supreme Fanny Pack Bonus** (Golden Sword):
  - +20% Outgoing Damage
  - -10% Incoming Damage

#### Yeti

- +10% Outgoing Damage
- -10% Incoming Damage
- Permafrost VI
- 50% Phoenix Feather Negation
- Immune to Freezes
- **Yeti Maul Bonus** (Golden Axe):
  - +7.5% Outgoing Durability Damage
  - +7.5% Outgoing Damage
  - Bypass 50% of Heroic Armor
  - Chance to Silence enemy `/fix` and `/fix all` within a 7x7 radius for 5s.
  - 10% Sugar Burst Ability Chance
- **Sugar Burst**: desc [STUB — wiki literally says "desc"]

#### Yijki (Mother of Yijki)

- -35% Incoming Damage
- Revenge of Yijki Passive Ability
- **Yijki's World Ender Bonus** (Golden Sword):
  - +20% Outgoing Damage
  - +25% Revenge of Yijki Ability
  - Immune to Rot and Decay
- **Revenge of Yijki**: desc [STUB — wiki literally says "desc"]

**Commands captured on this page:** `/bless` (auto-cast every 10s by Ancient/KOTH Auto
Bless), `/near` (Engineer invisible on it), `/fix`, `/fix all` (Yeti Maul silence).

---

## 4. G-Set Creation

**Source:** https://wiki.cosmicpe.me/wiki/G-Set_Creation (published 2025-09-04T03:28:28Z)

### 4.1 Overview

- Building a good **"God Set" (G-Set)** requires a combination of the best **enchants,
  crystals, item mods, and masks**. Ultimately, a good G-Set is subjective, however this
  guide lays out some general principles and recommendations that most players follow
  when creating one.
- There are two types of G-Sets:
  - **Overworld G-Set (All Enchantments)**
  - **End G-Set (Limited to Legendary & below)**
- The fundamentals apply to both types of G-Set.

### 4.2 Fundamentals

- The main component of a G-Set is the enchantments. **By default, all equipment can
  have maximum of 9 enchantments equipped**, however this can be increased with
  enchantment orbs.
- While some rare, special equipment have a **maximum of 18 enchantments**,
  enchantment orbs can add **up to 7 more enchantment slots**, allowing a custom piece
  of equipment to hold **16 enchantments**. ⚠️ Internal tension: 9 + 7 = 16, but the
  "maximum of 18" for rare special equipment is not reconciled with 16 on the page
  (see §10, #3).
- **White Scrolls are essential** for the G-Set creation process. White Scrolls protect
  equipment from the next failed enchantment book application by consuming the scroll
  instead of destroying the item.

### 4.3 Recommended-enchant table — PLACEHOLDER ON THE WIKI

The page contains a table with headers Helmet | Chestplate | Leggings | Boots | Sword |
Axe and 17 rows. **Only one cell has real content: `Permafrost VI` (Helmet, row 1).
Every other cell literally reads `Row N, Col M`** (e.g. Row 1, Col 2 … Row 17, Col 6).
Recorded as-is — this is NOT a usable recommendation list and must not be treated as
one. (17 rows × 6 columns; the row count suggests a 17-enchant layout was intended.)

### 4.4 Utility Items (as listed on the G-Set Creation page)

- **Alchemy Shard** (Firework Star) — no description on this page.
- **Armor Socket** (Tripwire Hook) — Armor Sockets are specialized upgrade slots that
  can be applied to leggings and chestplates, enabling advanced item customization.
  These sockets are a prerequisite for equipping powerful Amulet, Backpack, and Belt
  Item Mods. Armor Sockets can have up to three slots (Multi-Armor Socket), allowing
  for three different Item Mods to be equipped at once. This item has a % success rate.
- **(Heroic/Godly) Black Scroll** (Ink Sac) —
  - **Black Scroll**: Removes a random enchantment from an item and converts it into
    an enchantment book with the same success rate stated on the black scroll item,
    and **100% destroy rate**. A normal black scroll will **not** extract heroic or
    mastery enchants.
  - **Heroic Black Scroll**: Functions identically to a normal black scroll, with the
    added functionality of removing heroic enchants. This item also does not have a
    static book success rate, but rather a range between $x-y$ stated on the item.
  - **Godly Black Scroll**: Removes a *specific* enchantment from an item. Godly
    Black scrolls also do not feature a static book success rate, but rather a range
    between $x-y$ stated on the item.
- **Enchantment Orb** (Ender Eye) — Increases the amount of applicable enchants on
  armor pieces (Armor Enchantment Orb) or weapons (Weapon Enchantment Orb). Orbs can
  range from **[10] - [16]** enchants. This item has a % success rate.
- **Magic Dust** (Sugar / Glowstone Dust) — Also known as **Primal Dust** (Glowstone
  Dust) if rate is ≥10%, increases the success rate of an enchantment book by a
  pre-set %.
- **Omni Crystal** (Snowball) — Converts any non-specialty armor equipment into Omni,
  allowing it to be used with any armor set. This item has a % success rate.
- **(Godly) Randomization Scroll** (Paper) — Apply onto an enchanted book to reroll
  the success and destroy rates. Each tier of enchantment has its own randomization
  scroll. **Godly Randomization Scroll**: Functions like a normal randomization scroll
  but works on all enchantment tiers.
- **(Holy) White Scroll** (Map) — Applicable to a piece of equipment to protect it
  from the next failed book application by consuming the scroll instead of destroying
  the item. **Holy White Scroll**: Applicable to a piece of equipment that gives a
  **100% chance of retaining the item upon death** and Semi-Corrupts it. Upon the
  application of **3 holy white scrolls**, the item will become corrupted, preventing
  the use of further holy white scrolls. Holy White Scrolls can be negated by various
  sources such as **Phantom set, Monopoly mask and various Inventory Pets and Item Mods**.

### 4.5 Images — G-Set Creation

| # | Image (verbatim URL) | What it shows |
|---|----------------------|---------------|
| 1 | https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png | Magic Dust / Primal Dust icon: standard Minecraft Glowstone Dust sprite (orange/yellow powder pile), 16×16. The page uses it for the Magic Dust entry. |

Only 1 image on this page (the other utility items' icons — Firework Star, Tripwire
Hook, Ink Sac, Ender Eye, Snowball, Paper, Map — are named in text but have no image
on this page; several of them do appear as images on the Utility Items page, see §8.4).
Image loaded successfully.

---

## 5. Item Mods

**Source:** https://wiki.cosmicpe.me/wiki/Item_Mods (published 2026-12-11T11:25:35Z)

### 5.1 Overview

- Item Mods (Ender Eye) are another unique addition to PvP which provide a variety of
  different buffs to enhance gameplay.
- Each piece of equipment can have Item Mods equipped to them, however for **chestplates
  and leggings, Armor Sockets (Tripwire Hook) are required** before Item Mod application.
- Individual Item Mod items can come equipped with **up to three unique Item Mods
  (Multi-Mods)**. Multi-Mods are **pre-set and cannot be made**.

### 5.2 Armor Sockets

- Armor Sockets are specialized upgrade slots that can be applied to **leggings and
  chestplates**, enabling advanced item customization. These sockets are a prerequisite
  for equipping powerful **Amulet, Backpack, and Belt** Item Mods.
- Armor Sockets can have **up to three slots (Multi-Armor Socket)**, allowing for three
  different Item Mods to be equipped at once.
- Armor Sockets **do not need to be applied to boots, helmets, swords or axes**.
- This item has a % success rate.

### 5.3 Available Item Mods — full table

The wiki table lists Name (with slot) and Description. Where the wiki's description
concatenates several effects without separators, they are separated here with " / " for
readability; wording and numbers are unchanged. A few entries have NO description on
the wiki (Surgical Mask) — recorded as empty.

**Axe mods**

| Name | Slot | Description |
|------|------|-------------|
| Boosted Chainsaw | Axe | 50% chance to bypass (Martyr) Valor / Double Strike III / 2.5% chance to silence enemy Soul Enchants for 8s / Negate enemy Preserved Snowflake |
| Calculator | Axe | Opening Combo V / Soul Master IV / 50% chance to block Divine Immolation / 3% chance when dealing damage to silence your enemy's Heroic Weapon Enchants for 5s / 2.5% chance when dealing damage to make your enemy's Soul Enchants cost 10x more for 5s |
| Corpse Grinder | Axe | Double Strike II / Bypasses Dodge / 2x Outgoing Durability Damage / +15% Outgoing Damage for 30s whenever you kill an enemy player / Death Coffin III |
| Corrupt Greataxe | Axe | Bypass Defensive Armor Set Bonuses |
| Cosmic Key | Axe | Up to 10% chance to dodge Deathbringer (when health is below 10 HP) / Up to +10% Outgoing Damage (when health is below 15 HP) / Divine Immolation IV / Titan Attribute: Atlas 3 |
| Firework Rocket | Axe | Titan Trap III |
| Golden Admirer | Axe | Disables enemy Cursed Wings and Witch Hat for 10s / Outgoing Damage has 50% chance to remove any active Trap/Slowness effect on you |
| Grim Axe | Axe | Opening Combo V / Soul Master VI / 1% chance to silence enemy Soul Harvester for 3s / +2% Outgoing Damage to enemies with Soul Mode active |
| Morningstar | Axe | Negates outgoing Knockback / Immune to Exploding Turkey / Immune to Shockwave |
| Mutated Whisk Taker | Axe | 3% chance when hit to proc an AoE explosion which deals 5HP to all enemies in a 5x5 radius and makes you deal 20% Outgoing Damage to all affected enemies for 6s / +2.5% Outgoing Damage / 15% chance when your Rogue procs to make your enemy 45% slower for 1s / 5% chance to Teleblock / 4% chance to silence enemy Divine Immolation for 8s / Immune to Soul Tether / +3% Outgoing Damage to enemies with soul mode activated |
| Snowflake | Axe | Snowflake Snowball ability (Right-Click to launch snowflake snowball. Any enemy players hit by the snowflake snowball will receive Slowness II for 2s and will take +8% Incoming Damage for 3s, 30s cooldown) / Icy Wrath ability (4% chance to "Deep Freeze" targets, slowing them for 2s and increasing their incoming damage by +5% / 33% chance to AoE Silence enemy enchants including active soul enchants for 2s. Pulls nearby enemies towards you. Reduces outgoing enemy damage by 1% each hit for 10s up to a max of 10%) / Icy Blood ability (Reduces enemy health regeneration by 1% for 6s for each bleed stack they have up to a max of 20%) |
| Stormbreaker | Axe | Blackout IV / Divine Immolation I / Titan Attribute: Kronos 8 |
| Whisk Taker | Axe | 3% chance when hit to proc an AoE explosion which deals 5HP to all enemies in a 5x5 radius and makes you deal 20% Outgoing Damage to all affected enemies for 6s / +2.5% Outgoing Damage / 15% chance when your Rogue procs to make your enemy 45% slower for 1s / 5% chance to Teleblock / 4% chance to silence enemy Divine Immolation for 8s |

**Boots mods**

| Name | Slot | Description |
|------|------|-------------|
| Big Timbs | Boots | 35% chance on incoming damage to negate enemy Rage stack multipliers / Immune to Hero Killer / 40% chance to negate enemy outgoing Heroic Pet abilities / Gears IV |
| Boots of Retaliation | Boots | +15% Outgoing Damage to Bosses / +10% Incoming Damage |
| Bunny Slippers | Boots | Lava Walker / 2% Dodge |
| Camouflage Yeezys | Boots | 40% chance to negate Soul Trap / Demonic Gateway V |
| Cowboy Boots | Boots | Immune to enemy enchants when under 6HP / +1% Outgoing Damage per 2HP when under 20HP |
| Crocs Gators | Boots | 33% chance to reflect cage back at the user / Immune to Slownesses/Freezes / 2% chance when (Mighty) Cactus procs to deal +10% Outgoing Damage and receive -3% Incoming Damage for 5s |
| Hazmat Boots | Boots | Auto Bless / Chance to activate Stitches Pet (7x7 for 20s) |
| Mainframe Boots | Boots | Gears IV / 5% chance to silence enemy (Heroic) Enchant Reflect for 5s / Immune to Deep Bleed slowness and Soul Trap / 5% chance to negate enemy rogue for 5s when their health is below 20 HP |
| Moon Boots | Boots | Increases outgoing armor set bonus / crystal damage by 1.2x |
| Mutated Mary Jane's Boots | Boots | Gears IV / A Little (M)Alice Ability — When entering combat, damage is collected in a bank for 30s. When the bank reaches certain thresholds, crouch to activate the applicable effects: Tier I — Gears V for 15s; Silence enemies within 3 blocks for 10s; Proc Blackout V on the next enemy you hit. Tier II — -10% Incoming Damage for 15s; Silence enemy pets within 5 blocks for 15s; Chance to pull enemy toward you when dealing damage for 15s. Tier III — Freeze all enemies within 7 blocks for 0.5s; Bypass enemy (Paladin) Armored and (Martyr) Valor when dealing damage for 10s; (Obsidian) Guardians do not target you for 15s; Block enemy Phoenix for 15s; Block enemy Rocket Escape for 15s. (Damage-bank thresholds not stated on the wiki.) |
| Rocket Boots | Boots | Immune to Sabotage / Gears IV |
| Santa Boots | Boots | +2 Max Hearts / -4% Incoming Damage |
| Teddy Slippers | Boots | Nerf enemy Special Armor Set weapon Outgoing Damage bonuses by 50% / 33% chance to reflect enemy (Titan) Trap / -2% Incoming Damage / +1% Outgoing Damage |

**Chestplate (Amulet) mods**

| Name | Slot | Description |
|------|------|-------------|
| 40K Gold Chain | Chestplate (Amulet) | +2% /sell prices |
| Amulet of Angels | Chestplate (Amulet) | Immune to Nature's Wrath / Immune to Revenge of Yijki |
| Amulet of Corruption | Chestplate (Amulet) | Immune to enemy armor crystals of same type on attached item. |
| Amulet of Destruction | Chestplate (Amulet) | +7.5% Outgoing Damage |
| Amulet of Kings | Chestplate (Amulet) | 15% chance for /end envoy chest loot to auto-/collect |
| Autumn Amulet | Chestplate (Amulet) | +33% healing from Divine Enlighted / Each time you enter combat: No cooldown on 1st Phoenix proc; -15% Incoming Damage for 20s; Absorption V for 20s |
| Blood Diamond Amulet | Chestplate (Amulet) | 50% chance to reduce Blacksmith Pet's EXP cost by 25% / Immune to World Destroyer Cage tick damage / Immune to Hero Killer / Dulled Strikes Ability (2.5% chance to increasingly reduce incoming damage per incoming attack up to a max of -15% for 8s. Each hit received during this time will be converted to increased outgoing damage up to a max of 7.5% and increased soul Enchant damage by +50% for 8s following the initial proc) |
| Cranked Amulet | Chestplate (Amulet) | Immune to Hero Killer / 8% chance to double proc offensive Heroic Enchants / 3% chance to silence enemy Soul Enchants for 6s / Escape Hatch Ability (If your health is below 8 HP and a player uses a Heroic Pet on you, they are launched into the air. Cooldown: 2 minutes) |
| Icicle Amulet | Chestplate (Amulet) | Immune to enemy Amulet of Corruption / Immune to Soul Tether, Soul Trap / Immune to Hero Killer / +15% Outgoing Soul Enchant Damage / -25% damage from enemy Rage |
| Lost Amulet | Chestplate (Amulet) | 50% Neutralize Negation / -5% Incoming Damage / Increases outgoing damage from Soul Enchants by 1.1x |
| Luau Lei | Chestplate (Amulet) | +25% Outgoing Soul Enchant Damage / Chance to block Soul Enchant Damage Multipliers |
| Memento Mori | Chestplate (Amulet) | Nature Wrath V (Cannot be blocked by: Amulet of Angels /itemmod; Preserved Snowflake /itemmod) / 2% chance to proc EMP pulse, combat tagging enemies (Radius: 10x48x10) / +5% Outgoing Damage to players wielding Diamond weapons |
| Mutated Blood Diamond Amulet | Chestplate (Amulet) | 50% chance to reduce Blacksmith Pet's EXP cost by 25% / Immune to World Destroyer Cage tick damage / Immune to Hero Killer / Dulled Strikes Ability (as Blood Diamond Amulet) / World Destroyer Pet tick damage heals instead of hurts you / 50% chance to reduce Blacksmith Pet's EXP cost by a total of 50% |
| Mutated Cranked Amulet | Chestplate (Amulet) | Immune to Hero Killer / 8% chance to double proc offensive Heroic Enchants / 3% chance to silence enemy Soul Enchants for 6s / Escape Hatch Ability (as Cranked Amulet) / Mage Thief Ability (3.5% chance to block nearby enemy's Soul Enchant Damage Multipliers for 10s in 7x7 area. Gain +5% Soul Enchant Damage (up to a max of +35%) per enemy blocked with Mage Thief. Cooldown: 2 minutes) |
| Preserved Snowflake | Chestplate (Amulet) | Immune to Soul Tether, Soul Trap / Immune to Nature's Wrath / Able to see invisible players (Feign Death) |
| Rose Amulet | Chestplate (Amulet) | Immune to Snowflake Axe abilities / -50% damage from enemy Rage / Automatic Phoenix Feather (30m cooldown) |
| Silent Death | Chestplate (Amulet) | 5% chance to afflict enemy with Silent Death ability (Enemy will receive +20% Incoming DMG until caster has been hit 5 times or 15 seconds has elapsed.) / Immune to Silent Death ability / +3% Outgoing Damage |
| Staff Pass | Chestplate (Amulet) | Immune to Arrows / -35% Outgoing Arrow Damage |
| The Crumble | Chestplate (Amulet) | 7.5% chance to receive -2.5% Damage (up to a max of -15% for 8s when receiving Divine Immolation damage) / 5% chance to silence your enemy's Phoenix (for 6s when they're under 15HP) / Immune to enemy Amulet of Corruption |
| Watchman Amulet | Chestplate (Amulet) | Pied Piper Effect (Convert summoned enemy Guardians into your own when you hit them. You will also not be hurt by enemy (Obsidian) Guardians) / Immune to World Destroyer Pet / Immune to Slownesses/Freezes |

**Chestplate (Backpack) mods**

| Name | Slot | Description |
|------|------|-------------|
| Baby Reindeer | Chestplate (Backpack) | Breaks enemy Silence, Blackout (33% chance on incoming damage) / Blood Pact ability (50% chance for incoming damage that would normally kill you or bring your health to <= 6HP to be redirected at a nearby in-combat ally within 8 blocks for 2x the damage. If no allies are within 8 blocks, you will receive -25% incoming damage when <= 6HP) / Furry Friend ability (Receive Absorption V for 8s if an incoming attack brings your health to <= 20HP, 30s cooldown) |
| Blighted Life Support | Chestplate (Backpack) | Juiced Up Ability (+1.5% Outgoing Damage for every 10% HP you are down) / -35% Incoming Projectile Damage / Immune to Tombstone / 10% chance to negate enemy (Vengeful) Diminish |
| Bug-Out Bag | Chestplate (Backpack) | 10% chance to keep each equipped item on death |
| Cosmic Cape | Chestplate (Backpack) | Immune to Hero Killer / Decreases incoming damage from Soul Enchants by 15% / 2.5% chance to negate enemy Shockwave and (Guided) Rocket Escape on outgoing damage for 10 seconds / Increases outgoing damage by up to 15% when under 50% HP |
| Cursed Wings | Chestplate (Backpack) | -75% Silence Duration / Blocks all enemy Rocket Escape / -3% Incoming Damage |
| Dead End Backpack | Chestplate (Backpack) | Immune to (Titan) Trap / Overworld Effects: 15% chance to deal double Bleed stacks; -20% Incoming Soul Enchant Damage / /end Effects: 15% chance to negate Bleed stacks; 35% chance to double the /end envoy timer reduction when killing mobs; -7.5% Incoming Axe Damage in the /end |
| Deep Space Backpack | Chestplate (Backpack) | +3% Outgoing Damage / Immune to Soul Trap |
| Grim Cloak | Chestplate (Backpack) | -50% Incoming Rogue Damage / Increases Combat Tag on players by 3s / 1% chance to /fix all when taking damage |
| Keg | Chestplate (Backpack) | -75% Silence Duration / Blocks all enemy Ragdoll and Rocket Escape / -15% Incoming Soul Enchant Damage |
| Mutated Tommy Tail | Chestplate (Backpack) | +5% Outgoing PvP Damage when using a sword / Immune to Hero Killer / 7.5% chance to block Soul Enchant Damage / 2% chance to activate a LVL 10 Banshee Pet effect (when taking damage) / Double Strike on any hit that makes your enemy's (Guided) Rocket Escape proc / Immune to (Lethal) Sniper / Increases outgoing damage by up to 10% when under 60% HP |
| Portable Picnic | Chestplate (Backpack) | No Food Loss / -4% Incoming Damage / +1% Food to nearby allies within 10 blocks every 10s |
| Rainbow Backpack | Chestplate (Backpack) | +1 Max Heart |
| Sack of Goodies | Chestplate (Backpack) | -2% Incoming Damage / +2% Outgoing Damage / 1% chance on incoming damage to: Activate "Skrrt" pet effect; Activate Titan "Unbreaking" pet effect; Activate "Witcher" pet effect / 1% chance on outgoing damage to: Activate Banshee "RKO" pet effect; Activate Bloodhound "Tag" pet effect |
| Surfboard | Chestplate (Backpack) | Chance to not activate PvP custom block cooldown |
| Teddy Backpack | Chestplate (Backpack) | Immune to (Lethal) Sniper / Immune to Hero Killer / +2% Outgoing Damage |
| Tommy Tail | Chestplate (Backpack) | +5% Outgoing PvP Damage when using a sword / Immune to Hero Killer / 7.5% chance to block Soul Enchant Damage / 2% chance to activate a LVL 10 Banshee Pet effect (when taking damage) / Double Strike on any hit that makes your enemy's (Guided) Rocket Escape proc / Immune to (Lethal) Sniper |

**Helmet mods**

| Name | Slot | Description |
|------|------|-------------|
| Anti Corona Mask | Helmet | Immune to Teleblock / 2% chance to proc Regeneration 2 for 25s |
| Bunny Ears | Helmet | Ethereal Dodge II |
| Chad Sunglasses | Helmet | Immune to Abominable Snowman / Immune to World Destroyer |
| Corrupt Cosmonaut Helmet | Helmet | Immune to Neutralize / 50% Silence Duration |
| CosmicPE Hat | Helmet | 5% chance to not consume Stellar Stone on spin |
| Doomsday Helmet | Helmet | Able to see invisible players (Feign Death) |
| Drinking Helmet | Helmet | Ghostly Ghost III |
| Hazmat Helmet | Helmet | Immune to Freezes |
| Leviathan Trophy | Helmet | Immune to enemy Amulet of Corruption / +1 Max Heart / 3% chance to silence enemy Soul Enchants (7 block radius, 7s) |
| Neon Emotions | Helmet | +6% Outgoing Damage / -2% Incoming Damage / Immune to Slowness Potion Effect |
| North Star | Helmet | +33% chance to negate Monopoly Mask / -33% enemy Blackout duration / Blocks all enemy (Guided) Rocket Escape / Divine Enlighted IV / +1 Max Heart |
| Pylon Head | Helmet | +1 Max Heart / Reduces the duration of active Silence or Blackout by 40% on outgoing damage / Limits enemy Amulet of Corruption so that it affects defensive Armor Crystal attributes only |
| Surgical Mask | Helmet | *(no description on the wiki)* |
| Deadpuddle | Helmet | 25% chance to receive 2x items in /end envoy chests / +25% Outgoing PvE Damage in /end / 5% chance to proc Teleblock in /end |
| Flaming Halo | Helmet | +4% Outgoing Damage |
| Ice Crown | Helmet | -5% Incoming Damage / Reflects (Titan) Trap effect on enemy |
| Knight's Helmet | Helmet | Immune to Teleblock / Aquatic / All pearls act as Escapist Pearls / 2% chance to proc Arcane TNT when damaged |
| Royal Crown | Helmet | Capture, destroy /stronghold caps 25% faster / -5% Incoming Damage / Immune to all types of enemy Guardians/Ruse minions |
| Spiked Baseball Bat | Axe | -5% Incoming Damage from enemies wielding Sword / +10% Outgoing Damage to enemies wielding Sword / Immune to Banshee RKO |
| Tiki Mask | Helmet | Limits enemy Amulet of Corruption to 1 armor set type / 25% chance to block enemy Silence / Limits enemy Silence to 60% duration |
| Witch Hat | Helmet | -25% Silence Duration / Immune to offensive Titan Attributes (Atlas, Ouranos and Prometheus) / Immune to Trap / Immune to Bloodhound and Banshee Pet / 10% chance to deflect Incoming Damage onto a nearby enemy / 2% chance to activate a LVL 10 Banshee Pet effect when damaged |

**Leggings (Belt) mods**

| Name | Slot | Description |
|------|------|-------------|
| Bandolier Belt | Leggings (Belt) | Bypass enemy Witch Hat / Immune to Deep Bleed slowness / Limits enemy stackable enchant level by 50% |
| Chain Belt | Leggings (Belt) | Auto Bless / 2x damage to /stronghold blocks / +2.5% Outgoing Damage |
| Cupid's Heart | Leggings (Belt) | Bypass enemy (Paladin) Armored / Holy Aegis VII / +10% Outgoing Damage to Silenced enemies |
| Divine Sash | Leggings (Belt) | Auto Bless |
| First-Aid Fannyy Pack | Leggings (Belt) | 50% chance to negate Blackout proc [sic — "Fannyy" as on wiki] |
| Gucci Belt | Leggings (Belt) | -25% Incoming Projectile Damage / All pearls act as Escapist Pearls |
| Infinity Belt | Leggings (Belt) | Equipped armor will regain to 10% durability instead of breaking (Cooldown: 10m) / Immune to Soul Trap / Immune to (Obsidian) Guardians / Negates enemy (Reinforced) Tank |
| Jelly Roll | Leggings (Belt) | +5% Outgoing PvP Damage when using an axe / Auto Bless / Immune to Banshee/Bloodhound Pet when below 20% HP / Silence enemy's Blackout when they're below 10HP / Allows 1 Ender Pearl use at /strongholds every 5m |
| Matrix Master Belt | Leggings (Belt) | Limits enemy stackable enchant level by 50% / Immune to World Destroyer Pet / 10% chance to block Soul Enchant Damage Multipliers / 25% chance to not proc pet cooldowns |
| Pie Belt | Leggings (Belt) | +0.5% Outgoing Damage for each enemy Hunger missing / 5% chance to form a Pie Hypnosis stack. Incoming Damage is absorbed and converted into a Pie Hypnosis stack (Each "Pie Hypnosis" stack will deal +25% durability damage and increases outgoing damage by 0.5%) / Pie Explosion Ability (Eat a Pumpkin Pie when "Pie Hypnosis" stack reaches 10 to trigger "Pie Explosion", healing you for 33% of total HP, fixing your armor for 25% per piece, slowing all nearby enemies and knocking them away) |
| Power Belt | Leggings (Belt) | Godly Overload V |
| Power Core | Leggings (Belt) | Aquatic I / Lava Strider I / Ghostly Ghost III / Obsidianshield I / Gears IV |
| Rainbow Belt | Leggings (Belt) | -7.5% Incoming Damage when in enemy/neutral territory |
| Royal Belt | Leggings (Belt) | 25% chance to not proc pet cooldowns |
| Shock Therapy | Leggings (Belt) | Immune to Teleblock / 2.5% chance to proc Revenge of Yijki / Decreases enemy (Martyr) Valor protection (60% less damage reduction) / Auto Bless |
| Space Belt | Leggings (Belt) | +5% Black Scroll Success Rate / +2% chance to not consume book on apply |
| Tactical Belt | Leggings (Belt) | Increases pet ability duration by 1.5x (Shackled Golem, Stitches, Sell Bot, Warlock, Tesla, XP Booster) |

**Pickaxe / Tool mods**

| Name | Slot | Description |
|------|------|-------------|
| Bone Grinder | Pickaxe | Telepathy IV / Insta-break Netherrack (even when flying) / Atomic Detonate V / Auto Sell / Auto Smelt III / Fuse / Obsidian Destroyer V / Explosives Expert / -7% Incoming Damage / Immune to Explosions |
| Rubber Chicken | Pickaxe | Auto Sell / Atomic Detonate IV / Explosives Expert |
| Easter Basket | Tool | 2x damage to /stronghold blocks / 10% chance for 2x /lms rewards / -10% Incoming Damage |

**Sword / Weapon mods**

| Name | Slot | Description |
|------|------|-------------|
| Blade of Darkness | Sword | 2% chance to proc Revenge of Yijki / 4% Chain Lifesteal V / 33% chance to reflect Traps / Soul Siphon III / Headless III / Immune to Blindness |
| Blade of Love | Sword | 2% Chain Lifesteal V |
| Candy Blade | Sword | Chain Lifesteal X / Sugar Burst Ability (10% chance to deal damage 20% more often for 3s) |
| Carver | Sword | 15% chance to deal 2x Divine Immolation tick damage (costs 2x extra souls on proc) / 33% chance to bypass Heroic Armor / Damage you dodge has 3% chance to deal +50% Outgoing Soul Enchant Damage for 5s / 66% chance to silence your enemy's Rogue for 8s |
| Doomsday Machete | Sword | Increases outgoing damage from Soul Enchants by 1.25x |
| Frostbound Sword | Sword | Opening Combo VI / 2.5% chance to silence enemy (Demonic) Lifesteal for 3s / 1% chance to silence enemy Titan Attributes for 3s / +5% Outgoing Damage / Increases outgoing damage from Soul Enchants by 1.25x |
| Heartbreaker | Sword | Bypass enemy (Vengeful) Diminish / +1% Damage for each enemy level of (Planetary) Deathbringer / Martyr Valor V / Reality Inversion V |
| Jumbo Chocolate Sword | Sword | Devour V / +15% Outgoing PvE Damage |
| King's Sceptre | Sword | Master Inquisitive V / 2x mob drops from spawner mobs / Auto /sell spawner mob drops [sic — "Sceptre" spelling as on wiki] |
| Multi-Colored Popsicle | Sword | Immune to Soul Trap |
| Mutated Season's Beatings | Sword | +7% Outgoing Damage to players wielding weapons with Hero Killer / +10% Outgoing Damage to enemies with Soul Mode activated / 3.5% chance to silence enemy (Reflective) Block for 8s / (Demonic) Lifesteal also repairs your armor by up to 3% / Outgoing Damage while Frozen or Slowed has a 12.5% chance to remove the Freeze or Slow effect / +10% Rage Damage / Soul Master VI |
| Mutated Spinal Tap | Sword | Hysteria Ability (Every player you hit will grant you 1 Hysteria stack up to a max of 5 stacks for 4s. For every stack you have you will receive +2% Outgoing Damage and +4% Outgoing Soul Enchant Damage. On your first hit at 5 stacks, you are guaranteed to proc Blackout 4) / 2% chance to proc Rogue II (when attacking enemies from behind) / 4% chance to negate enemy Witch Hats for 10s / 10% chance to block Divine Immolation |
| Ornamental Carnage | Sword | -5% Incoming Damage / -15% Incoming Damage from enemies with Soul Mode active / Titan Trap V / +10% Outgoing Damage to trapped players / +2 blocks Divine Immolation radius / 2% chance for Dimensional Shift ability |
| Party Blade | Sword | Bypass enemy (Heroic) Aegis / Immune to enemy Leadership / +20% Outgoing Damage when (Titan) Trapped/Frozen |
| Party Killer | Sword | Anti Gank II / 1% Outgoing Damage per combat tagged enemy player in your chunk (max +5%) / Attacks have a 20% chance to pull target slightly towards you and push nearby enemies within a 3x3 radius of target away / Attacks combat tag all enemies within a 4x64x4 radius of target / 50% Pet Leash Negation |
| Pepe Clapper | Weapon | Convert hit players into a rare pepe |
| Ray Sabre | Sword | Soul Master VI / Increases outgoing damage from Soul Enchants by 1.25x / 33% chance to block Divine Immolation |
| Season's Beatings | Sword | +7% Outgoing Damage to players wielding weapons with Hero Killer / +10% Outgoing Damage to enemies with Soul Mode activated / 3.5% chance to silence enemy (Reflective) Block for 8s / (Demonic) Lifesteal also repairs your armor by up to 3% / Outgoing Damage while Frozen or Slowed has a 12.5% chance to remove the Freeze or Slow effect / +10% Rage Damage |
| Skull Scythe | Weapon | +2.5% Outgoing Damage / 10% chance to silence Amulet of Corruption for 10s |
| Soul Harvester | Sword | Increases outgoing damage from Soul Enchants by 1.3x / +10% Outgoing Damage to enemies with Soul Mode active / 50% chance to block Divine Immolation / -25% Soul Enchants Cost |
| Sparkler | Sword | Transforms any creeper you hit into a Raid Creeper |
| Spinal Tap | Sword | Hysteria Ability (as Mutated Spinal Tap, without the extra lines) / 2% chance to proc Rogue II (when attacking enemies from behind) / 4% chance to negate enemy Witch Hats for 10s |
| The Feast | Sword | Soul Tether V / -1 Food on enemy on Outgoing Damage / 20% chance to gain 1HP as you feed on your enemy / 20% chance to afflict enemies with Hunger IV for 3s |
| Trident of the Deep | Sword | Blessed IV / Hex V / Mark of the Beast III (Not negated by Anti M-Kit Crystals) / 25% chance to bypass armor defensive bonuses (from Armor Set and Armor Crystals) |
| Corona Beer Bottle | Sword | +3.5% Outgoing Damage / Mighty Cleave V |

**Total main-table Item Mods: 128 entries** (13 Axe, 13 Boots, 20 Amulet, 16 Backpack,
21 Helmet, 17 Belt, 3 Pickaxe/Tool, 25 Sword/Weapon — counting Spiked Baseball Bat under
Helmet as the wiki does, even though its slot is Axe).

**Commands captured on this page:** `/removeitemmod` (remove an item mod),
`/tbd` (disable weapon item-mod models — from the Timeline, 2025-08-05 entry).

### 5.4 Community Item Mod Tier List

Ranked by 'meta' in PvP by prominent community members **KTPGEAZY** and **D4rK Hunts**.
"This list does not reflect usefulness of niche Item Mods." Players should aim to obtain
Multi-Mods with Item Mods tiered highly on this list. It is recommended to synergise
Item Mods with Custom Enchantments and Masks. **The tier lists name many mods that do
NOT appear in the main table above** (e.g. Candy Collector, Krampus Horns, Mad Hat,
Cannon Ball Amulet, Spray and Pray, Death and Taxes, Maui's Hook) — names captured here
only; no descriptions exist for them on this page.

- **Helmet:** S — Candy Collector, Mutated Krampus Horns, Mutated Mad Hat, Frost Monster Trophy, Mutated Undertow Helmet; A — Krampus Horns, Mad Hat, North Star, Neon Emotions, Anti Corona Mask, Knight's Helmet, Mineman Muzzle, Mutated Bread Head, Undertow Helmet; B — Witch Hat, Pylon Head, Heart Halo, Lampshade, Bread Head, Mutated SSF Helmet, St Patty's Top Hat; C — Daft Helmet, Flaming Halo, Corrupt Cosmonaut Helmet, Leviathan Trophy, Doomsday Helmet, Ice Crown, Hazmat Helmet, Tiki Mask, SSF Helmet; D — Bunny Ears, CosmicPE Hat, Grim Hood, Royal Crown, Deadpuddle, Drinking Helmet.
- **Amulet:** S — Silent Death, Rose Amulet, Icicle Amulet, Cannon Ball Amulet; A — Luau Lei, Preserved Snowflake, Mutated Cranked Amulet, Autumn Amulet, Watchmans Amulet [sic]; B — Amulet of Angles [sic — presumably "Angels"], Mutated Blood Diamond Amulet, Amulet of Destruction, Cranked Amulet, Secret Santa, Surgeons Stethoscope; C — Momento Mori [sic], Blood Diamond Amulet, Amulet of Corruption, Lost Amulet, The Crumble, Cheshire Grin; D — Rabbits Foot, Star Quest Amulet, 40k Gold Chain, Staff Pass, Radioactive Amulet, Amulet of Kings.
- **Backpack:** S — Cosmic Cape, Mutated Tommy Tail, Mutated Spray and Pray, Spray and Pray; A — Tommy Tail, Blighted Life Support, Sack of Goodies, Mutated Wreck the Halls, Mutated Door to Wonderland; B — Artic Excursion Pack [sic], Teddy Backpack, Keg, Cursed Wings, Dead End Backpack, Wreck the Halls, Door to Wonderland, Mutated Bankroll Backpack; C — Grim Cloak, Bug Out Bag, Portable Picnic, Bankroll Backpack; D — Baby Reindeer, Rainbow Backpack, Surf Board [sic — "Surfboard" in main table], Deep Space Backpack.
- **Belt:** S — Cupids Heart, Shock Therapy, Infinity Belt; A — Bandolier Belt, Candy Buckle, Jelly Roll, Candy Sorting Belt; B — Matrix Master Belt, Power Belt, Power Core, Christmas Cheer, Mutated Bling Belt; C — Utility Belt, First Aid Fanny Pack, Chain Belt, Tactical Belt, Mutated Splash Zone Belt, Bling Belt, Mischievous Tail; D — Gucci Belt, Hula Skirt, Rainbow Belt, Divine Sash, Crystalline Band, Royal Belt, Space Belt, Splash Zone Belt.
- **Boots:** S — Big Timbs, Mutated Sink or Swim; Croc's Gators [sic — "Crocs Gators" in main table], Mutated Mary Janes, Mary Janes, Starwalt Greaves [sic], Barry's Bolts; A — Sink or Swim, Snowflake Slippers, Bloodstained Galoshes, Loafers, Mutated GoldenSteel Boots; B — Moon Boots, GoldenSteel Boots, Sleigh Riders; C — Cowboy Boots, Rocket Boots, Santa Boots, Teddy Slippers, Camouflage Yeezys, Mainframe Boots; D — Bunny Slippers, Rainbow Slides, Knight's Boots, Boots of Retaliation, Hazmat Boots, Roller Skates. (Note: the S-tier line has no explicit tier letter before "Croc's Gators…" — the wiki's tier-list markup lists them under S; A/B/C/D letters appear mid-list as shown.)
- **Sword:** S — Candy Blade, Trident of the Deep, Carver, Ornamental Carnage, Mutated Seasons Beatings, Death and Taxes; A — Mutated Skeleton Key, Mutated Spinal Tap, Heartbreaker, Season's Beatings, Soul Harvester, The Feast, Maui's Hook, Ray Sabre, Mutated Queen's Verdict, Mutated Wet Noodle Sword; B — Frostbound Sword, Skeleton Key, Corona Beer Bottle, Spinal Tap, Jumbo Chocolate Sword, Queen's Verdict, Wet Noodle Sword, Blade of Darkness, Party Blade, Party Killer; C — Doomsday Machete; D — Blade of Love, Sparkler, Multi-Colored Popsicle, King's Scepter [sic — "Sceptre" in main table].
- **Axe:** S — Mutated Whisk Taker, Snowflake; A — Corrupt Greataxe, Corpse Grinder, Spiked Baseball Bat, Boosted Chainsaw, Calculator; B — Grim Axe, Cosmic Key, Whisk Taker; C — Stormbreaker; D — Firework Rocket, Crystal Hatchet, Golden Admirer, Morningstar.

### 5.5 Images — Item Mods

| # | Image (verbatim URL) | What it shows / what it adds beyond the text |
|---|----------------------|-----------------------------------------------|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/c/c7/Multimod.jpeg/275px-Multimod.jpeg.webp | In-game tooltip of an **"Item Mod (Keg, Grim Cloak)"** multi-mod item: Keg effects in red (-75% Silence Duration; Blocks all enemy Ragdoll and Rocket Escape; -15% Incoming Soul Enchant Damage), Grim Cloak effects (-50% Incoming Rogue Damage; Increases Combat Tag on players by 3s; 1% chance to /fix all when taking damage), then "Attach this mod to any Chestplate (Backpack) to give it a specialty modification. Drag n' Drop onto item to attach. To remove, execute /removeitemmod." **Adds:** the multi-mod tooltip format, the drag-n-drop apply method, and the `/removeitemmod` removal command. |
| 2 | https://cdn.wiki.cosmicpe.me/9/94/Ender_eye.png | Item Mod icon: standard Minecraft Ender Eye sprite, 16×16. |
| 3 | https://cdn.wiki.cosmicpe.me/8/84/Tripwire_hook.png | Armor Socket icon: standard Minecraft Tripwire Hook sprite, 16×16. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/e/ee/Item_mod_example.jpeg/300px-Item_mod_example.jpeg.webp | In-game tooltip of a **"Heroic Hyper Chestplate of Mercury [4]"** (orange name, `[4]` count): "Equipment" (blue), Protection IV, Unbreaking III (white), Enlighted I (orange), Guardians VII (yellow), Tank III, Shockwave II (cyan), italic yellow *"An extremely light chestpiece."*, green "PROTECTED", then cyan "+ AMULET [Icicle Amulet]", "+ AMULET [Autumn Amulet]", "+ BACKPACK [Keg]", "+ BACKPACK [Grim Cloak]". **Adds:** how sockets + mods render in lore (the `+ AMULET/BACKPACK [name]` lines, "PROTECTED" line, `[N]` count) — not described in text. |
| 5–12 | https://cdn.wiki.cosmicpe.me/4/41/Item_diamond_axe.png · https://cdn.wiki.cosmicpe.me/4/45/Item_diamond_boots.png · https://cdn.wiki.cosmicpe.me/9/99/Item_diamond_chestplate.png · https://cdn.wiki.cosmicpe.me/4/41/Item_diamond_helmet.png · https://cdn.wiki.cosmicpe.me/2/28/Item_diamond_leggings.png · https://cdn.wiki.cosmicpe.me/7/72/Item_diamond_pickaxe.png · https://cdn.wiki.cosmicpe.me/2/2e/Item_diamond_shovel.png · https://cdn.wiki.cosmicpe.me/0/08/Item_diamond_sword.png | Slot icons for the table sections (Axe, Boots, Chestplate, Helmet, Leggings, Pickaxe, Shovel, Sword): standard Minecraft diamond-item sprites, 16×16. **BROKEN: the shovel icon URL returns a Cloudflare "Not Found" HTML page, not an image** (verified 2026-12-11; 27,150-byte HTML doc). All other 7 loaded fine. Note there is no Shovel section in the table — the shovel icon is unused. |
| 13 | https://cdn.wiki.cosmicpe.me/2/2e/ItemMod_corona_beer_bottle.png | Corona Beer Bottle: custom 32×32 model — a brown glass beer bottle held diagonally. |
| 14 | https://cdn.wiki.cosmicpe.me/4/4e/ItemMod_deadpuddle.png | Deadpuddle: custom 16×16 model — a red mask/face with large white eyes. |
| 15 | https://cdn.wiki.cosmicpe.me/0/03/ItemMod_flaming_halo.png | Flaming Halo: custom 32×32 model — a red-and-gold crown with a green gem, white base and gold cross on top. |
| 16 | https://cdn.wiki.cosmicpe.me/2/2c/ItemMod_ice_crown.png | Ice Crown: custom 16×16 model — a light-blue/white ice crown. |
| 17 | https://cdn.wiki.cosmicpe.me/6/69/ItemMod_knights_helmet.png | Knight's Helmet: custom 16×16 model — a grey great helm with a horizontal visor slit. |
| 18 | https://cdn.wiki.cosmicpe.me/0/0c/ItemMod_royal_crown.png | Royal Crown: custom 16×16 model — an orange/gold crown with a green gem and white fur trim. |
| 19 | https://cdn.wiki.cosmicpe.me/f/ff/ItemMod_spiked_baseball_bat.png | Spiked Baseball Bat: custom 32×32 model — a brown wooden bat with metal spikes, held diagonally. |
| 20 | https://cdn.wiki.cosmicpe.me/6/68/ItemMod_tiki_mask.png | Tiki Mask: custom 16×16 model — a purple/magenta tiki mask with green accents and yellow eyes. |
| 21 | https://cdn.wiki.cosmicpe.me/5/55/ItemMod_witch_hat.png | Witch Hat: custom 16×16 model — a dark-blue pointed witch hat with a purple band. |
| 22 | https://skins.cosmicpe.me/ming/KTPGEAZY.webp | Player-skin avatar for KTPGEAZY (tier-list author). Tiny webp (252 bytes); not individually inspected beyond confirming it loads — it is a player-head avatar, not gear. |
| 23 | https://skins.cosmicpe.me/ming/D4rK%20Hunts.webp | Player-skin avatar for D4rK Hunts (tier-list author). Tiny webp (82 bytes); same note as #22. |

### 5.6 Item Mods — Timeline (from the page)

| Date | Entry |
|------|-------|
| 2026-03-16 | Item Mods: Added the following Item Mods: Hazmat Boots, Utility Belt, King's Sceptre. |
| 2025-08-05 | Added the following Item Mods (4): (Mutated) Blood Diamond Amulet, (Mutated) Whisk Taker, with more to be added every week. Added custom models and textures for some Armor Item Mods. We will eventually add custom models for all armor Item Mods. Added custom models for weapon Item Mods. Weapon models can be disabled with /tbd. |
| 2025-02-07 | Item Mod: Removed Inverted Knockback ability of Party Blade. |
| 2024-11-14 | Bug fix: Item Mod (Party Blade) would not invert knockback from Knockback enchantment. |
| 2024-03-07 | Fixed bug: Item Mod (Corpse Grinder) +15% outgoing damage was effective against non-player entities. |
| 2023-10-27 | Item Mod: Amulet of Kings; Anti Corona Mask; Autumn Amulet; Baby Reindeer; Blade of Darkness; Blighted Life Support; Bug-Out Bag; Calculator; Cosmic Key; Drinking Helmet; Grim Axe; Grim Cloak; Heartbreaker; Icicle Amulet; Jelly Roll; Keg; Luau Lei; Matrix Master Belt; Momento Mori [sic]; Morningstar; Pepe Clapper; Pie Belt; Rose Amulet; Royal Belt; Sack of Goodies; Shock Therapy; Silent Death; Snowflake; Spinal Tap; Tactical Belt; Teddy Slippers; The Crumble; Tiki Mask; Trident of the Deep. |
| 2021-10-23 | Added Item Mod: Ornamental Carnage. Added Item Mod: Stormbreaker. Item Mods: Atomic Detonate V (from Bone Grinder) summons a 9x9x9 block explosion. |
| 2021-05-09 | Added Item Mod: Amulet of Corruption; Amulet of Destruction; Bunny Slippers; Chad Sunglasses; Corrupt Cosmonaut Helmet; Cowboy Boots; Cursed Wings; Ice Crown; Neon Emotions; Rainbow Backpack; Santa Boots; Soul Harvester; Teddy Backpack. |
| 2021-05-02 | Added Item Mod: 40K Gold Chain; Amulet of Angels; Blade of Love; Deep Space Backpack; Flaming Halo; Divine Sash. |

---

## 6. Masks

**Source:** https://wiki.cosmicpe.me/wiki/Masks (published 2026-03-12T15:42:04Z)

### 6.1 Overview

- Masks (Mask icon) are a vital piece of equipment, **applicable to only helmets**,
  which gives the user passive effects as well as a **visual override**.
- An individual mask item can support **up to five different mask effects simultaneously
  (Multi-Mask)**, with **penta-mask** configurations representing the highest tier and
  being the rarest and most valuable. Multi-Masks are **pre-set, there is no way to
  create a custom multi-mask**.
- Double, triple, quad and penta multi-masks have their own distinctive design, with
  each mask appearing in the player's name while in combat.
- **Drag'n'dropping a mask onto a helmet will apply the mask.** An individual helmet
  can have only one mask applied to it, with a maximum of five different mask bonuses
  on the multi-mask.
- Executing **`/remmask`** while holding the helmet in hand will remove the mask.
- Masks can be **Deadly Disarmored**.

### 6.2 Available Masks — full table (36 entries)

The wiki table has Name | Description | Abilities. The Description column on the wiki
repeats each mask's flavour text twice (a rendering duplication) and appends its
origin (lootbox/event). The text below de-duplicates the flavour line and keeps the
origin. Four masks have NO abilities listed (Ghost, Headless, Muqsit, Pumpkin Monster)
— recorded as empty.

| Name | Flavour / origin | Abilities |
|------|------------------|-----------|
| Animal Control | "Hide your cats, dogs and pets - animal control is coming for you!" — November 2019 | 33% Pet Leash Negation |
| Anonymous | "We do not forgive. We do not forget. ... we cannot be seen on /near." — Cosmic Crate Lootbox | Never visible on /near |
| Anti-Silence | "A dangerous monstrosity that cannot be silenced by traditional magic." — Supernova Lootbox | Negate 50% of Enemy Silence |
| Boss | "A seasoned monster hunter, you pride yourself on your boss slaying record." — Sugar Daddy Lootbox | -25% incoming DMG, +10% outgoing DMG to Bosses |
| Bunny | "And so the gods declared to all the easter bunnies: be fruitful" — Easter 2019 | 1.65x Mobs from Spawners in Chunk |
| Death Knight | "The cursed mask of runeforged Death Knight armor." — Death Knight Mastery Kit | 50% chance to negate enemy's Phoenix; +2.5% DMG |
| Death Wish | "For each enemy you successfully Silence, you gain 1 stack of 'Death Wish' for 15s, up to a max of 5. For each stack of 'Death Wish', your Outgoing Damage is increased by +1%, and you take -2% Incoming Damage from swords. When the stack expires, Silences all enemies in a 2x2 for 3s. Your increasing damage strikes fear into enemies as they are silenced one after another... but beware, with great strength, comes great vulnerability!" — Valentines 2021 | Death Wish Ability (as described) |
| Dragon | "The decapitated skull of a slain Timeless Dragon from the Ender Dimension." — Timeless Dragon Update | +5% DMG; Immune to Fire and Lava damage |
| Equalizer | "You will be assimilated. Resistance is futile." — Teacher's Pet Lootbox Release | Negates enemy Maverick /f upgrade; Immune to World Destroyer Pet |
| Ghost | "The deviant mask of the spectre, a metaphysical monstrosity." — Ghost Mastery Kit | *(none listed)* |
| Glitch | "The aura around this mask is electrified and encoded." — St. Patrick's Day 2019 | Immune to Teleblock, Bidirectional Teleport |
| Grave Digger | "Worn by the men and women who dig the graves of their fallen adversaries." — Valentines 2021 | Immune to Tombstone |
| Grinch | "Steal souls from your enemies, and if they have no souls, steal their health points instead!" — Christmas 2019 | Endless Soul Siphon (Soul Siphon + Lifesteal) |
| Headless | "A terrifying Mask from the grave of the Headless Horseman." — October 2018 | *(none listed)* |
| Holy | "Protecting you from the curse of slowness, this mask has a divine aura surrounding it." — Valentines 2021 | Immune to (Deep) Bleed slowness |
| Joker | "Everyone takes everything so very seriously, you're just trying to.. haHahaHahaHahaHahaHahaHa!" — Summer Savage Lootbox | +4s Combat Tag on enemy players; -3s Combat Tag on you |
| Lover | "Make love, not minecraft... or maybe its the other way around?" — Valentine's Day 2019 | Immune to Mortal Coil |
| Monopoly | "The mask of a man who has it all, a truly powerful entity to contest with." — Black Friday 2018 | 33% Holy White Scroll negation; -5% ENEMY DMG |
| Muqsit | "One of the many derivatives of the well known bald Alex." — CosmicPE Release 2020 | *(none listed)* |
| Necromancer | "An enchanted skull conjured from the depths of the underworld." — Necromancer Mastery Kit | Immune to Lifesteal |
| Outpost | "Your very presence commands unquestionings, unwaivering admiration and respect." — July 2019 | Capture, destroy /outpost caps 2x faster |
| Party | "Everywhere you are is a party." — New Years 2018 | -5% ENEMY DMG; +4% DMG |
| Pilgrim | "tHiS iS oUr lAnD nOw!" — Thanksgiving 2018 | +25% XP/Drops |
| Pumpkin Monster | "The severed head of a fabled Halloween nightmare known as the Pumpkin Monster." — Halloween Quests | *(none listed)* |
| Purge | "A great evil is contained within this horrifying mask. Who knows what inner demons it will unleash." — Halloween 2018 | +2.5% DMG |
| Reindeer | "The decapitated and stuffed head of one of Santa's magical reindeer... yikes!" — Christmas 2018 | SPEED IV; Flight regardless of rank |
| Rift | "A mysterious mask with a strange aura of power found scattering among a select few random lootboxes." — Snow Day Lootbox | 50% Mastery Enchant Negation |
| Santa | "An eerie mask imbued with Christmas Joy that knows who is naughty or nice!" — Christmas 2018 | +2 Max Hearts |
| Scarecrow | "An empty husk of a once tortured soul left to rot." — November 2018 CC | Infinite Food |
| Spectral | "As silent as the night, as mystic as the full moon: The Spectre" — Baked Lootbox | Zombie auto-disguise at y>200 (in combat) |
| Stronghold | "Your very presence terrifies all,, who dare stand before you." — Sugar Daddy Lootbox [sic — "all,," as on wiki] | Capture, destroy /stronghold caps 2x faster |
| Terminator | "A T-70 hunter-killer robot engineered to exterminate all Cosmonauts" — End of Summer Lootbox Release | Negate 50% Shockwave, Ragdoll, Rocket Escape; % chance to apply Teleblock (6s) [sic — the % value is missing on the wiki]; SPEED IV |
| Thanos | "Thanos? Oh yes." — Halloween 2019 | +5% DMG; Lava Strider I; Immune to Natures Wrath; 100% chance to negate enemy's Phoenix; 6.66% Holy White Scroll negation |
| Turkey | "Stay nimble and fast, or the Pilgrims will catch and cook you!" — Thanksgiving 2018 | +2% Dodge |
| Vengeance | "The ultimate punishment inflicted to all enemies in retaliation for their extreme tactics." — Spring 2021 | Immune to Abyssal Stronghold perks |
| Zeus | "Channel the powers of the King of the Greek Gods" — April Showers Lootbox | Immune to Nature Wrath |

**Community meta ranking:** Masks ranked by 'meta' in PvP by prominent community
members **KTPGEAZY** and **D4rK Hunts**. "This list does not reflect usefulness of niche
Masks." Players should aim to obtain a Multi-Mask with masks tiered highly on this
list. It is recommended to synergise Masks with Enchanting and Item Mods. **This list
omits cosmetic Masks: Muqsit, Headless, Pumpkin Monster, Ghost.** (The ranking itself
is an image/table on the wiki whose tier order was not recoverable from the text fetch
— the tier list graphic is not transcribed here; the omission note is recorded.)

### 6.3 Masks — Timeline (from the page)

| Date | Entry |
|------|-------|
| 2024-11-07 | Vengeance Mask perk is no longer restricted to /end. |
| 2023-10-27 | Vengeance Mask's perk (Immune to Abyssal Stronghold Perks in /end) only works while in /end. |
| 2021-10-23 | Mask: Thanos Mask now negates Phoenix Feathers. |
| 2021-08-16 | Added Stronghold Mask. |
| 2021-05-09 | Bug Fix: Outpost Mask and Monopoly Mask not working in any outposts. |
| 2021-04-09 | Coveted items like Admin Weapons, Lootboxes, Penta Masks etc have an increased chance to come up on /bah. |
| 2021-02-24 | Multi-Masks have gotten a visual overhaul! Dual-Masks -> Blue; Triple-Masks -> Magenta; Quad-Masks -> Black & Rainbow Question Mark (Original); Penta-Masks -> Rainbow. 3 New Masks: Grave Digger, Death Wish, Holy. 3 new Penta-Masks added to /bah. |

**Commands captured on this page:** `/remmask` (remove mask from held helmet),
`/near` (Anonymous never visible on it), `/bah` (Penta Masks).

### 6.4 Images — Masks

Every mask has an 8×8-pixel player-head face sprite as its table icon. The 8×8 sprites
were upscaled and inspected; each is a distinct face texture (see table). The four
multi-mask photos are in-game screenshots (see rows 3–6).

| # | Image (verbatim URL) | What it shows |
|---|----------------------|---------------|
| 1 | https://cdn.wiki.cosmicpe.me/thumb/5/5b/Mask.webp/20px-Mask.webp | Mask icon: a light-grey/white rounded head (20×20). Generic "mask" glyph used in the intro line. |
| 2 | https://cdn.wiki.cosmicpe.me/thumb/4/41/Multimask.webp/20px-Multimask.webp | Multi-Mask icon: a dark/black rounded head (20×20). |
| 3 | https://cdn.wiki.cosmicpe.me/thumb/7/7c/Double_mask.jpeg/249px-Double_mask.jpeg.webp | In-game screenshot: a player in white robes in a forest; head is a **blue "?" block**; nametag shows mask icons + "20 HP". Confirms the 2021-02-24 overhaul: Dual = Blue. |
| 4 | https://cdn.wiki.cosmicpe.me/thumb/2/24/Triple_mask.jpeg/237px-Triple_mask.jpeg.webp | Same scene; head is a **magenta/pink "?" block**; "20 HP". Triple = Magenta. |
| 5 | https://cdn.wiki.cosmicpe.me/thumb/7/75/Quad_mask.jpeg/200px-Quad_mask.jpeg.webp | Same scene; head is a **black "?" block with rainbow-coloured "?"**; "21 HP". Quad = Black & Rainbow Question Mark. |
| 6 | https://cdn.wiki.cosmicpe.me/thumb/6/6e/Penta_mask.jpeg/221px-Penta_mask.jpeg.webp | Same scene; head is a **rainbow/purple "?" block**; "20 HP". Penta = Rainbow. The four photos together prove the multi-mask head is a "?" block whose colour encodes the tier, and that masks show in the combat nametag. |
| 7 | https://cdn.wiki.cosmicpe.me/c/c5/Mask_animal_control.webp | Animal Control: black face, red eyes, white fangs (8×8). |
| 8 | https://cdn.wiki.cosmicpe.me/1/1d/Mask_anonymous.webp | Anonymous: white face, black eye/mouth bars, pink cheeks (Guy-Fawkes-like) (8×8). |
| 9 | https://cdn.wiki.cosmicpe.me/a/a4/Mask_anti_silence.webp | Anti-Silence: black face with two magenta/pink eyes (8×8). |
| 10 | https://cdn.wiki.cosmicpe.me/1/1e/Mask_boss.webp | Boss: grey face, cyan/blue eyes (8×8). |
| 11 | https://cdn.wiki.cosmicpe.me/7/77/Mask_bunny.webp | Bunny: brown/white rabbit face, dark eyes (8×8). |
| 12 | https://cdn.wiki.cosmicpe.me/d/d0/Mask_death_knight.webp | Death Knight: dark-grey/black helmet, narrow visor slit (8×8). |
| 13 | https://cdn.wiki.cosmicpe.me/e/ef/Mask_death_wish.webp | Death Wish: red face, yellow eye area (8×8). |
| 14 | https://cdn.wiki.cosmicpe.me/1/1e/Mask_dragon.webp | Dragon: black face, purple eyes (8×8). |
| 15 | https://cdn.wiki.cosmicpe.me/c/c8/Mask_equalizer.webp | Equalizer: white face in side profile, green detail (8×8). |
| 16 | https://cdn.wiki.cosmicpe.me/2/28/Mask_ghost.webp | Ghost: white skull face (8×8). |
| 17 | https://cdn.wiki.cosmicpe.me/4/44/Mask_glitch.webp | Glitch: pink/black checker pattern (8×8). |
| 18 | https://cdn.wiki.cosmicpe.me/0/08/Mask_grave_digger.webp | Grave Digger: off-white skull, yellow eyes (8×8). |
| 19 | https://cdn.wiki.cosmicpe.me/1/1f/Mask_grinch.webp | Grinch: green face (8×8). |
| 20 | https://cdn.wiki.cosmicpe.me/2/27/Mask_headless.webp | Headless: orange pumpkin face (8×8). |
| 21 | https://cdn.wiki.cosmicpe.me/b/bd/Mask_holy.webp | Holy: orange/yellow sunburst (8×8). |
| 22 | https://cdn.wiki.cosmicpe.me/6/61/Mask_joker.webp | Joker: pale face, dark eyes, wide red grin (8×8). |
| 23 | https://cdn.wiki.cosmicpe.me/8/85/Mask_lover.webp | Lover: pink face with red markings (8×8). |
| 24 | https://cdn.wiki.cosmicpe.me/c/c6/Mask_monopoly.webp | Monopoly: top-hat man, skin face, white moustache (8×8). |
| 25 | https://cdn.wiki.cosmicpe.me/7/72/Mask_muqsit.webp | Muqsit: bald head — yellow top, grey/black hair sides, skin face (8×8). |
| 26 | https://cdn.wiki.cosmicpe.me/e/ee/Mask_necromancer.webp | Necromancer: black face, red eyes, green top (8×8). |
| 27 | https://cdn.wiki.cosmicpe.me/b/b9/Mask_outpost.webp | Outpost: purple face (8×8). |
| 28 | https://cdn.wiki.cosmicpe.me/c/c6/Mask_party.webp | Party: red face, white teeth/grin (8×8). |
| 29 | https://cdn.wiki.cosmicpe.me/5/5c/Mask_pilgrim.webp | Pilgrim: skin face with black pilgrim hat and gold buckle (8×8). |
| 30 | https://cdn.wiki.cosmicpe.me/f/fb/Mask_pumpkin_monster.webp | Pumpkin Monster: orange jack-o'-lantern face (8×8). |
| 31 | https://cdn.wiki.cosmicpe.me/1/13/Mask_purge.webp | Purge: white/red skull (8×8). |
| 32 | https://cdn.wiki.cosmicpe.me/d/d0/Mask_reindeer.webp | Reindeer: brown face, red nose (8×8). |
| 33 | https://cdn.wiki.cosmicpe.me/9/9f/Mask_rift.webp | Rift: icy blue/black face (8×8). |
| 34 | https://cdn.wiki.cosmicpe.me/0/08/Mask_santa.webp | Santa: white beard, skin face (8×8). |
| 35 | https://cdn.wiki.cosmicpe.me/4/42/Mask_scarecrow.webp | Scarecrow: brown stitched face (8×8). |
| 36 | https://cdn.wiki.cosmicpe.me/2/27/Mask_spectral.webp | Spectral: dark hooded face (8×8). |
| 37 | https://cdn.wiki.cosmicpe.me/f/fd/Mask_stronghold.webp | Stronghold: brown face, red/orange eyes (8×8). |
| 38 | https://cdn.wiki.cosmicpe.me/3/31/Mask_terminator.webp | Terminator: black robot face, red eyes (8×8). |
| 39 | https://cdn.wiki.cosmicpe.me/f/f3/Mask_thanos.webp | Thanos: purple face (8×8). |
| 40 | https://cdn.wiki.cosmicpe.me/8/85/Mask_turkey.webp | Turkey: brown face, yellow beak, red wattle (8×8). |
| 41 | https://cdn.wiki.cosmicpe.me/6/66/Mask_vengeance.webp | Vengeance: purple/black face (8×8). |
| 42 | https://cdn.wiki.cosmicpe.me/a/a1/Mask_zeus.webp | Zeus: white/grey bearded face (8×8). |
| 43 | https://skins.cosmicpe.me/ming/KTPGEAZY.webp | Player-skin avatar for KTPGEAZY (meta-ranking author). Tiny webp (252 bytes); loads fine; a player-head avatar, not gear. |
| 44 | https://skins.cosmicpe.me/ming/D4rK%20Hunts.webp | Player-skin avatar for D4rK Hunts (meta-ranking author). Tiny webp (82 bytes); loads fine; same note as #43. |

All 44 Masks images loaded successfully. **Note:** at 8×8 px the individual mask
icons are extremely low-resolution; the descriptions above are what is discernible
after nearest-neighbour upscaling. The mask's in-game appearance is a full player-head
texture; the wiki only shows the 8×8 face crop.

---

## 7. Titan Attributes

**Source:** https://wiki.cosmicpe.me/wiki/Titan_Attributes (published 2025-04-01T19:02:36Z)

### 7.1 Overview

- Titan Attributes are powerful, unique enhancements **exclusive to Heroic Swords**
  (Golden Sword), and are considered essential components of any top-tier ("god") set.
- There are **five** unique titan attributes: **Atlas, Eos, Kronos, Ouranos, and
  Prometheus**. To apply an attribute, simply **drag and drop it onto a Heroic Sword**.
- Each Titan Attribute features **10 progressive levels**.

### 7.2 Levelling

- In order to level-up titan attributes, **Ultimate/Legendary Dust** must be applied to
  the weapon it is attached to, until the **XP meter** on the item is completely filled.
- At **Level 1**, a Titan Attribute requires **2,000 XP** to upgrade. With each
  subsequent level, the required XP increases by **1,000 XP**. Therefore, upgrading
  from Level 9 to Level 10 requires a total of **10,000 XP**.
  (Implied ladder: L1→L2 2,000; L2→L3 3,000; … L9→L10 10,000. Total to max is not
  stated on the wiki: 2,000+3,000+…+10,000 = 54,000 XP if each step is as described.)
- Once the XP meter is completely filled, players will need to wait for the **Titan
  Altar** world event to spawn in the **`/end` dimension**. This event spawns **every
  8 hours** and lasts **20 minutes**. If the **Timeless Dragon is alive**, the Titan
  Altar will be unable to spawn.
- Players will need to **survive for an increasing period of time nearby the
  PvP-enabled altar (`-177, -24`)** in order to successfully level up the titan
  attribute imbued on their weapon. (The "increasing period" per level is not stated.)
- Once upgraded, it will be placed in players' **`/collect`** to access after safely
  exiting /end. It is recommended for players to bring another weapon with them.
- The time of the next Titan Altar event can be seen by executing **`/titan`**.
- Alternatively, players can **skip both the XP and Titan Altar steps** by using a
  **Titan Attribute Booster**.

### 7.3 Limitations

- Titan Attributes can only be applied to **Heroic Swords** (Golden Sword). They are
  **not applicable to Diamond Swords**.
- Heroic swords can only have **1 titan attribute** applied to them at any given time.
- Titan Attributes can be removed from Heroic Swords with a **Titan Attribute
  Extractor**. This is the most popular method.
- Titan Attribute imbued weapons can only be upgraded **once every 24 hours**.

### 7.4 The five attributes

- **Atlas — Compound Punishment:** A percentage of damage from attacks is combined
  every 2-5 attacks depending on level. Example: If you deal 10 DMG per swing, you
  might deal 2 DMG for 2 swings, followed by 26 DMG on your 3rd swing. "more technical
  info here" [STUB on the wiki].
- **Eos — Twilight Zone:** A percentage of damage dealt by you heals nearby ally
  players instead of hurting the target enemy. "more technical info here" [STUB].
- **Kronos — Rage Rampant:** Rage stacks do NOT fully clear when you take damage. The
  percentage that do clear decreases per level. "more technical info here" [STUB].
- **Ouranos — Omni Combatant:** Your damage is converted to AoE damage around your
  target. Damage is diluted, but all enchants can still multi-proc. Your AoE and max
  targets scale with level. "more technical info here" [STUB].
- **Prometheus — Unstoppable Vengeance:** Your damage is multiplied based on how many
  damage events you have taken since your last attack, up to a cap, with an
  effectiveness timeout. "more technical info here" [STUB].

### 7.5 Images — Titan Attributes

| # | Image (verbatim URL) | What it shows |
|---|----------------------|---------------|
| 1 | https://cdn.wiki.cosmicpe.me/e/e3/Golden_sword.png | Heroic Sword icon: standard Minecraft Golden Sword sprite, 16×16 (same file as Custom Armor §3.3 #3). Only 1 image on this page. |

Image loaded successfully. No screenshots of the Titan Altar, the XP meter, or the
attributes themselves exist on the page.

### 7.6 Titan Attributes — Timeline (from the page)

| Date | Entry |
|------|-------|
| 2021-05-09 | Bug Fix: Titan Attributes not leveling up to max level. |
| 2021-03-09 | Titan Attributes: Titan Attributes are a heroic sword attachment, giving your weapon special abilities. They can be levelled up during a periodic Titan Altar event that happens in the /end. For more information, visit https://discord.gg/JKzEkMgrg2 (#titan-attributes). |

**Commands captured on this page:** `/titan` (next Titan Altar time), `/collect`
(upgraded weapon delivered there), `/end` (dimension of the altar).

---

## 8. Utility Items

**Source:** https://wiki.cosmicpe.me/wiki/Utility_Items (published 2025-08-06T03:08:33Z)

### 8.1 Trinkets & PvP

Trinkets are mostly **soul-powered** utility items that grant players temporary but
impactful abilities during combat or exploration.

| Item (icon) | Effect | Soul Cost | Cooldown | Notes |
|-------------|--------|-----------|----------|-------|
| Anti Projectile Forcefield (Torch) | Generates a protective forcefield around the player, negating incoming projectile damage by -50% for 15 seconds. | 100 souls | 40s | |
| Battlestaff of Yijki (Blaze Rod) | An evil nether bark staff imbued with the essence of Yijki. Effect: Revenge of Yijki. | 375 souls | 120s | |
| EMP Pulse (Redstone Torch) | Emits a large electromagnetic pulse, combat tagging ALL players within the device's radius. Players can only be effected by 1 EMP every 3 minutes. Radius: 7x128x7. | 300 souls | 300s | |
| Escapist Pearl (Ender Pearl) | An elusive teleportation pearl capable of phasing through: String, Cobweb, Players. | — (none stated) | — (none stated) | Ceases to function in faction claims other than premium claims. |
| Explosive Snowball (Snowball) | A rare snowball imbued with TNT launching the user and anyone nearby away. Place down to create an inter-dimensional rift that allows faction members to travel to your location using the `/f assist` command. | Item specific | Item specific | Duration: Item specific. (Soul cost/duration literally "Item specific" on the wiki.) |
| Haunted Tombstone (Clay) | Summons a barrage of Tombstone X to rain down upon your enemies. All enemies hit by Tombstones in radius are frozen + silenced! Radius: 16. | 500 souls | 3m | |
| Soul Anvil (Anvil) | A powerful trinket that heals durability of all equipped armor by 10% in exchange for souls. | 100/use | 90s | |
| Soul Gem (Emerald) | Enables the use of soul enchants and trinkets while in soul mode. Click to activate soul mode. Soul Gem must remain in inventory for soul mode to remain active. | — | — | `/splitsouls <amount>` will deduct the `<amount>` requested and create another soul gem. Soul Gems can be stacked to combine soul counts. |
| Soul Pearl (Ender Pearl) | A rare trinket that functions like a normal ender pearl, but costs souls instead of being consumed on use. | 5/pearl | — (none stated) | |

### 8.2 G-Set Creation & Customization

| Item (icon) | Effect / rules |
|-------------|----------------|
| Alchemy Shard (Firework Star) | *(no description on the wiki)* — cf. §1.4: applying this shard onto a special-tier enchanted book allows the Alchemist to combine books. |
| Armor Socket (Tripwire Hook) | As §5.2. This item has a % success rate. |
| (Heroic/Godly) Black Scroll (Ink Sac) | As §4.4: normal = random enchant → book at the scroll's stated success rate, 100% destroy rate, cannot extract heroic/mastery; Heroic = also removes heroic enchants, success rate is a range $x-y$; Godly = removes a *specific* enchantment, success rate is a range $x-y$. |
| Enchantment Orb (Ender Eye) | As §4.4: orbs range [10]–[16] enchants; % success rate. |
| Heroic Upgrade (Yellow Dye) | An item that converts existing diamond armor set equipment into its heroic counterpart. This item has a % success rate. |
| Holy Water (Milk Bucket) | A consumable that increases the number of Holy White Scrolls that can be applied to a semi-corrupted item by `<amount>`. |
| (Coloured) Item Lore Crystal (Red Dye) | Apply a custom line of lore to customize equipment. **Colored Item Lore Crystal**: Apply a *colored* custom line of lore to customize equipment. |
| Magic Dust (Sugar / Glowstone Dust) | Also known as Primal Dust (Glowstone Dust) if rate is ≥10%, increases the success rate of an enchantment book by a pre-set %. |
| Omni Crystal (Snowball) | Converts any non-specialty armor equipment into Omni, allowing it to be used with any armor set. This item has a % success rate. |
| (Godly) Randomization Scroll (Paper) | Apply onto an enchanted book to reroll the success and destroy rates. Each tier of enchantment has its own randomization scroll. **Godly Randomization Scroll**: Functions like a normal randomization scroll but works on all enchantment tiers. |
| Soul Tracker (Paper) | Collects souls depending on the tier of randomization scroll. **Simple: 5 souls/1 player kill; Unique: 10; Elite: 15; Ultimate: 20; Legendary: 25; Godly: 40.** Previously tracked souls will be released on application. `/withdrawsouls <amount>` will withdraw harvested souls from the item in hand, giving the player a Soul Gem. |
| Titan Attribute Booster (Ender Eye) | Increases the level of any titan attribute imbued on a weapon, increasing its level by +1. **Only 1 booster is applicable per 24 hours.** (Same entry also states, without a separate heading: "Extracts the Titan Attribute orb from a weapon, resetting its level to 1. The orb will have a 100% success rate." — the extraction line appears to belong to the Titan Attribute Extractor; the wiki lumps it under the Booster entry. Recorded as on the page; see §10 #5.) |
| (Godly) Transmog Scroll (Paper) | Organizes enchantments by rarity and adds a lore count (e.g. [12]) to item name. **Godly Transmog Scroll**: Allows customization of the order of enchantments on an item. |
| (Holy) White Scroll (Map) | As §4.4: protects from the next failed book application (consumed instead of destroying the item). **Holy White Scroll**: 100% chance of retaining the item upon death, Semi-Corrupts it; after 3 holy white scrolls the item becomes corrupted, preventing further holy white scrolls. Negated by Phantom set, Monopoly mask, various Inventory Pets and Item Mods. |

**Commands captured on this page:** `/splitsouls <amount>`, `/withdrawsouls <amount>`,
`/f assist` (travel via Explosive Snowball rift).

### 8.3 Notes on the Utility Items page

- The page has **no Timeline section** and no prices/attainability for most items.
- Soul costs are given for trinkets only; G-Set items mostly have "% success rate"
  with no number (the % is per-item, stated on the item itself).
- The Soul Tracker section header says "depending on the tier of randomization scroll"
  but then lists tiers as Simple/Unique/Elite/Ultimate/Legendary/Godly — the tier list
  reads like enchantment-book tiers (plus Godly), not scroll tiers; recorded as written.

### 8.4 Images — Utility Items

| # | Image (verbatim URL) | What it shows |
|---|----------------------|---------------|
| 1 | https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png | Magic Dust / Primal Dust icon: standard Minecraft Glowstone Dust sprite, 16×16 (same file as G-Set Creation §4.5 #1). **Only 1 image on this page** — every other utility item (Torch, Blaze Rod, Redstone Torch, Ender Pearl, Snowball, Clay, Anvil, Emerald, Firework Star, Tripwire Hook, Ink Sac, Ender Eye, Yellow Dye, Milk Bucket, Red Dye, Sugar, Paper, Map) is named in text only, with no image. |

Image loaded successfully.

---

## 9. Related pages found but NOT read in full (for future topic files)

- **Kits** — https://wiki.cosmicpe.me/wiki/Kits — G-Kits, Evolution Kits, Mastery Kits
  (`/mkits`; M-Kit gems need certain G-Kits unlocked and levelled to tier 3; M-Kit
  equipment can only be heroic; enchantment books only apply to M-Kit items with a
  Mastery Shard; Mastery Shards obtained by tinkering M-Kit equipment; Ghost /
  Necromancer / Death Knight M-Kits with their mastery enchants and masks), Custom Kits
  (`/ckits`: Warlord — 5 upgrade slots, Mutant — 10 upgrade slots; 4-day cooldown;
  `/ckit preview <ckit>`). Found via site search; only the search snippet was read.
- **Per-enchant drilldown pages** — linked from the Enchanting table (~221 enchants).
  Not opened individually per the brief.
- No dedicated wiki pages exist for Enchanter, Soul Gems, Heroic Upgrade, or Kruul's
  Kombiner (site-restricted search returned no results); they are covered only as
  sections of the pages above.

---

## 10. Contradictions, internal tensions & gaps

Recorded, not resolved. "Wiki" = the page as read 2026-12-11; "Changelog" =
`~/workspace/OriginalNetwork/docs/ALL-CHANGELOGS-2026-12-11.md`.

1. **Tinkering armor set pieces into crystals — wiki contradicts itself AND the
   changelog's latest entry.** Crystals §2.2 "Attainability" says "Tinkering any piece
   of special set armor will award a 20% success rate Armor Crystal", and the
   Enchanting-era changelog entries (2020-07-31; 2025-02-07, "Re-introduced ability
   to tinker armor set pieces for 20% armor crystals") agree. BUT the Crystals page's
   own Timeline (2025-08-05) says "Removed the ability to /tinker armor set peices
   into single crystals to ensure steady map progression", and the changelog already
   flags this as its own contradiction #8 (lines 989, 937): 2025-08-05 removal is the
   latest dated entry. **Current state per latest dated source: REMOVED; the
   Attainability paragraph is stale.**
2. **Blackout vs Anti M-Kit crystals — flip-flopped three times; current state is
   "negates".** Crystals Timeline: 2021-05-09 "Blackout now affects Anti-MKit
   crystals" → 2021-10-23 "Blackout no longer negates anti-mkit crystals" →
   2023-10-27 "Blackout once again negates anti-mkit crystals". The Anti M-Kit
   section (§2.3) agrees with the latest entry (Blackout can negate them). The
   changelog records the same three entries and flags the disagreement itself
   (line 991). No wiki/changelog conflict — but any implementation must use the
   2023-10-27 state, not the 2021 ones.
3. **G-Set Creation: 18 vs 16 max enchantments.** §4.2: "some rare, special equipment
   have a maximum of 18 enchantments" but "enchantment orbs can add up to 7 more
   enchantment slots, allowing a custom peice of equipment to hold 16 enchantments"
   (9 default + 7 = 16). The page never reconciles 18 with 16. The Enchanting
   Timeline (2020-07-31) mentions "14 Lore Enchantment Orbs: The limits have been
   increased once again!" — a third number (14) from an older entry. Do not pick one
   silently.
4. **"Crystals apply strictly to armor pieces" vs Omni on weapons.** Crystals §2.1
   says crystals are "applicable to strictly armor pieces", but §2.4 and the Omni
   Crystal tooltip image both say Omni Crystals can be applied to non-specialty
   swords and axes and grant weapon bonuses. The Omni case is the exception; the
   intro sentence overstates it.
5. **Titan Attribute Booster entry conflates two items.** Utility Items §8.2: the
   "Titan Attribute Booster" entry says it raises a titan attribute by +1 (max 1
   per 24h) and then, in the same entry, "Extracts the Titan Attribute orb from a
   weapon, resetting its level to 1. The orb will have a 100% success rate." The
   extraction function belongs to the **Titan Attribute Extractor** (§7.3), which
   the Titan Attributes page describes separately. The wiki lumps the extractor
   line under the Booster heading — likely a page-editing error; do not implement
   extraction as a Booster function without checking.
6. **Soul Tracker wording.** Utility Items §8.2: "Collects souls depending on the
   tier of randomization scroll" — but the tier list that follows (Simple 5 …
   Legendary 25, Godly 40 souls/kill) matches enchantment-book tiers, not
   randomization-scroll tiers. Either the header or the list is mislabelled on the
   wiki.
7. **G-Set recommended-enchant table is a placeholder** (§4.3) — only `Permafrost VI`
   is real content; all other cells are `Row N, Col M`. Not a contradiction, but a
   gap: there is no wiki recommendation list to implement from.
8. **Stubs with no content (gaps, not contradictions):** Custom Armor — Scorched
   Ripple, Lingering TNT, Sugar Burst, Revenge of Yijki all literally "desc";
   Titan Attributes — all five attributes end "more technical info here" (no
   percentages, no per-level numbers); Utility Items — Alchemy Shard has no
   description on its own page (only the Enchanting page's one-liner); Masks —
   Terminator's Teleblock chance is missing its % value; Mutated Mary Jane's Boots
   damage-bank thresholds are not stated; Titan Altar "increasing period of time"
   per level is not stated; Explosive Snowball Duration/Soul Cost are literally
   "Item specific".
9. **Changelog agreement (no contradiction):** Phantom armor Crystal +12.5%
   (Crystals §2.2 table = changelog 2025-02-07 "Buffed phantom armor Crystal to
   +12.5%"); Dimensional Traveler has no Holy White Scroll negation on the Custom
   Armor page (changelog: "Dimensional Traveler Armor Set no longer features 50%
   holy white scroll negation"); Enchanted Books display Max Level in lore
   (changelog 2024-11-07; confirmed visible in the Death God II book screenshot,
   §1.6); `/ces` search, Quick Redeem, Godly Transmog Scroll, Mastery Shard /
   M-Kit restriction (Enchanting Timeline 2020-07-31) all match the changelog;
   Crystal Extractor behaviour (removes a random crystal, returns it at the stated
   %) matches changelog 2020-07-31; Anti M-Kit from tinkering Mastery Shards
   (changelog 2020-07-31, "1 pct Anti M-Kit Crystal" per shard) is consistent with
   the Crystals page's attainability note that anti-mkit crystals are "relatively
   common" — no direct conflict, though the 1%-per-shard figure appears ONLY in
   the changelog, not on the Crystals page.
10. **Wiki-vs-wiki, minor:** G-Set Creation says Omni Crystal "has a % success
    rate" while the Omni Crystal tooltip image (§2.5 #5) shows "(100%)". The
    tooltip is item-specific (a 100% Omni Crystal); the % is per-item, so this is
    not necessarily a conflict — recorded for completeness.
11. **Masks meta-ranking graphic not transcribed.** The Masks page's tier ranking
    is presented as a graphic/table that the text fetch did not render as text;
    only the attribution (KTPGEAZY, D4rK Hunts) and the cosmetic-mask omission
    note were recoverable. Same caveat applies to the Enchanting table's tier-icon
    column (§1.7 header note).

---

*End of file. All content transcribed from the public CosmicPE wiki
(https://wiki.cosmicpe.me/wiki/) on 2026-12-11. Images listed by verbatim URL only;
no images embedded or stored in this repo.*
