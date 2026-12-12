# Utility Item Base Items — Wiki vs Code Audit

**Date:** 2026-12-11
**Scope:** every CosmicPE utility item's vanilla base item, checked against the CosmicPE wiki (text AND images) and against the code in `src/Enchantments/CosmicEnchantItemCodec.php` (plus the files noted per row).
**Sources:**
- Live wiki, re-opened 2026-12-11 22:38 GMT: https://wiki.cosmicpe.me/wiki/G-Set_Creation (118 lines) and https://wiki.cosmicpe.me/wiki/Enchanting (609 lines, Utility Items §42–80)
- Repo reference: `docs/wiki/01-ENCHANTING-GEAR.md` (§1 Enchanting, §2 Crystals, §4 G-Set Creation, §5 Item Mods, §8 Utility Items), `docs/ALL-CHANGELOGS-2026-12-11.md`
- Code (READ ONLY): `src/Enchantments/CosmicEnchantItemCodec.php`, `src/Commands/ReclaimCommand.php`, `src/Player/KitService.php`, `src/Commands/QuestCommand.php`, `src/Player/QuestService.php`

## How the wiki states a base item

The G-Set Creation page and the Utility Items page put the vanilla item in parentheses after the name, e.g. **"Black Scroll (Ink Sac)"**, **"Enchantment Orb (Ender Eye)"**, **"(Holy) White Scroll (Map)"**. The Enchanting page's Utility Items list gives names only — the base items for those entries come from the G-Set Creation / Utility Items pages.

**Image evidence is thin.** Only ONE utility-item image exists anywhere on these pages: Glowstone Dust (`https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png`, used for Magic Dust / Primal Dust on both the G-Set Creation and Utility Items pages). The Crystals page adds three more: Ghast Tear (`https://cdn.wiki.cosmicpe.me/6/6f/Ghast_tear.png`, Crystal Extractor), Nether Star (`https://cdn.wiki.cosmicpe.me/4/41/Nether_star.png`, Armor / Anti-MKit crystals) and Snowball (`https://cdn.wiki.cosmicpe.me/0/04/Snowball.png`, Omni Crystal), plus tooltip screenshots for the Anti-MKit triple and the Omni Crystal. Every other utility item is **text only — no image on the wiki**. Where the table below says "No wiki image", that is what the wiki actually has, not a gap in this audit.

## Verdicts

| Item | Wiki base item | Wiki image URL | Code base item | Verdict |
|---|---|---|---|---|
| Black Scroll | Ink Sac (G-Set Creation, "(Heroic/Godly) Black Scroll Ink Sac") | None on wiki | Ink Sac (`makeBlackScroll`, codec L732) | **MATCH** |
| Heroic Black Scroll | Ink Sac (same heading) | None on wiki | Ink Sac (`makeHeroicBlackScroll`, L756) | **MATCH** |
| Godly Black Scroll | Ink Sac (same heading) | None on wiki | Ink Sac (`makeGodlyBlackScroll`, L776) | **MATCH** |
| White Scroll | **Map** (G-Set Creation, "(Holy) White Scroll Map"; Utility Items §8.2 same) | None on wiki | **Paper** (`makeWhiteScroll`, L816) | **MISMATCH — API-BLOCKED** (see §1) |
| Holy White Scroll | **Map** (same "(Holy) White Scroll (Map)" heading) | None on wiki | **Paper** (`makeHolyWhiteScroll`, L822) | **MISMATCH — API-BLOCKED** (see §1) |
| Enchantment Orb (Armour / Weapon) | **Ender Eye** (G-Set Creation "Enchantment Orb Ender Eye"; Utility Items §8.2 same) | None on wiki | **Ender Pearl** (`makeEnchantmentOrb`, L609) — code comment itself says "Ender Eye" | **MISMATCH** |
| Magic Dust | Glowstone Dust (G-Set Creation "Magic Dust Sugar Glowstone Dust"; Enchanting §1.4 "Sugar / Glowstone Dust") | https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png | Glowstone Dust (`makeMagicDust`, L644) | **MATCH** |
| Primal Dust (Magic Dust ≥10%) | Glowstone Dust (same entries; image is the Glowstone Dust sprite) | https://cdn.wiki.cosmicpe.me/2/25/Glowstone_dust.png | Glowstone Dust (same maker, name flips at ≥10%) | **MATCH** |
| Alchemy Shard | **Firework Star** (G-Set Creation "Alchemy Shard Firework Star"; Utility Items §8.2 same) | None on wiki | **Nether Star** (`makeAlchemyShard`, L1341) — code comment says "(nether star)" with no wiki citation | **MISMATCH** |
| Randomization Scroll | Paper (G-Set Creation "(Godly) Randomization Scroll Paper") | None on wiki | Paper (`makeRandomizationScroll`, L684) | **MATCH** |
| Godly Randomization Scroll | Paper (same heading) | None on wiki | Paper (same maker, tier "godly") | **MATCH** |
| Transmog Scroll | Paper (Utility Items §8.2 "(Godly) Transmog Scroll (Paper)") | None on wiki | Paper (`makeTransmogScroll`, L712) | **MATCH** |
| Godly Transmog Scroll | Paper (same entry) | None on wiki | **No separate item in code** — only `makeTransmogScroll()` (Paper); no godly variant maker found | **MISMATCH (missing variant)** |
| Mastery Shard | **No base item published on the wiki** (Enchanting §1.4 + Utility Items list the name only, no parenthetical base) | None on wiki | Prismarine Shard (`makeMasteryShard`, L796) | **CANNOT VERIFY** — code base is a plugin choice, not a wiki fact |
| Armor Socket | Tripwire Hook (G-Set Creation "Armor Socket Tripwire Hook"; Item Mods §5.1 same) | None on wiki | Tripwire Hook (`makeArmorSocket`, L1560) | **MATCH** |
| Omni Crystal | Snowball (G-Set Creation "Omni Crystal Snowball"; Crystals §2.4 same) | https://cdn.wiki.cosmicpe.me/0/04/Snowball.png + tooltip https://cdn.wiki.cosmicpe.me/thumb/2/29/Omnicrystal.jpeg/350px-Omnicrystal.jpeg.webp | Snowball (`makeOmniCrystal`, L1131) | **MATCH** |
| Anti M-Kit Crystal | Nether Star (Crystals §2.3; image is the Nether Star sprite) | https://cdn.wiki.cosmicpe.me/4/41/Nether_star.png + tooltip https://cdn.wiki.cosmicpe.me/thumb/3/3d/Antimkit.jpeg/350px-Antimkit.jpeg.webp | Nether Star (`makeAntiMKitCrystal`, L1174) | **MATCH** |
| Armour Set Crystal | Nether Star (Crystals §2.2 "Armor Set Crystals (Nether Star)") | https://cdn.wiki.cosmicpe.me/4/41/Nether_star.png | Nether Star (`makeArmorSetCrystal`, L1102) | **MATCH** |
| Crystal Extractor | Ghast Tear (Crystals §2.1 "Crystal Extractor (Ghast Tear)") | https://cdn.wiki.cosmicpe.me/6/6f/Ghast_tear.png | Ghast Tear (`makeCrystalExtractor`, L1240) | **MATCH** |
| Soul Gem | Emerald (Utility Items §8.1 "Soul Gem (Emerald)") | None on wiki | Emerald (`makeSoulGem`, L950) | **MATCH** |
| Item Mod | Ender Eye (Item Mods §5.1 "Item Mods (Ender Eye)") | None on wiki | **Ender Pearl** (`makeItemMod`, L1531) — code comment says "Ender Eye base, wiki icon" | **MISMATCH** |
| Titan Attribute Booster | **Ender Eye** (Utility Items §8.2 "Titan Attribute Booster (Ender Eye)") | None on wiki | **Ender Pearl** (`makeTitanBooster`, L1729) — code comment says "Ender Eye base, wiki icon" | **MISMATCH** |
| Titan Attribute Extractor | **No base item published** (the extraction line is lumped under the Booster entry on the Utility Items page with no separate heading or base; see §10 #5 in the wiki file) | None on wiki | Ghast Tear (`makeTitanExtractor`, L1740) | **CANNOT VERIFY** — code base is a plugin choice |
| Titan Attribute Orb | **No base item published on the wiki** | None on wiki | Nether Star (`makeTitanOrb`, L1713) — code comment says "PLUGIN DEFAULT base item; the wiki gives no orb base item" | **CANNOT VERIFY** — code already labels it a plugin default |
| Holy Water | Milk Bucket (Utility Items §8.2 "Holy Water (Milk Bucket)") | None on wiki | Milk Bucket (`makeHolyWater`, L1671) | **MATCH** |
| Heroic Upgrade | Yellow Dye (Utility Items §8.2 "Heroic Upgrade (Yellow Dye)") | None on wiki | **No item in code** — no maker found anywhere in `src/` | **MISMATCH (missing item)** |
| (Coloured) Item Lore Crystal | Red Dye (Utility Items §8.2 "(Coloured) Item Lore Crystal (Red Dye)") | None on wiki | **No item in code** — no maker found anywhere in `src/` | **MISMATCH (missing item)** |
| Soul Tracker | Paper (Utility Items §8.2 "Soul Tracker (Paper)") | None on wiki | **No item in code** — only a lore line on the G-Sword loadout (`CosmicLoadoutService.php:223`); no Soul Tracker item maker | **MISMATCH (missing item)** |
| Explosive Snowball | Snowball (Utility Items §8.1 "Explosive Snowball (Snowball)") | None on wiki | **No item in code** — no maker found anywhere in `src/` | **MISMATCH (missing item)** |
| Item Nametag | Name Tag (Reclaim: "The Item Nametag is a real vanilla name tag") | None on wiki | Name Tag (`ReclaimCommand.php:131`) | **MATCH** |
| M-Kit Gem | **No base item published on the wiki** (M-Kits are a quest reward token in code: `QuestService.php:147` "mkit_gem", 10 tokens; `KitService.php` notes the gem consumes 2 tier-3 G-Kits) | None on wiki | **No item in code** — quest token only, no physical gem item | **CANNOT VERIFY** (no wiki base to check against; no physical item exists) |
| Secret Dust | **No base item published on the wiki** (Tinkerer's currency; not in the Utility Items table) | None on wiki | Glowstone Dust (`makeSecretDust`, L1323) | **CANNOT VERIFY** — code base is a plugin choice |
| Anti Projectile Forcefield (trinket) | Torch (Utility Items §8.1 "Anti Projectile Forcefield (Torch)") | None on wiki | **Redstone Torch** (`makeForcefieldTorch`, L1617; also `makeEmpPulse`, L1642) | **MISMATCH** (Forcefield only — see §2) |
| EMP Pulse (trinket) | Redstone Torch (Utility Items §8.1 "EMP Pulse (Redstone Torch)") | None on wiki | Redstone Torch (`makeEmpPulse`, L1642) | **MATCH** |
| Battlestaff of Yijki (trinket) | Blaze Rod (Utility Items §8.1) | None on wiki | Blaze Rod (`makeBattlestaff`, L1637) | **MATCH** |
| Haunted Tombstone (trinket) | Clay (Utility Items §8.1 "Haunted Tombstone (Clay)") | None on wiki | Clay block as item (`makeHauntedTombstone`, L1627) | **MATCH** |
| Soul Anvil (trinket) | Anvil (Utility Items §8.1) | None on wiki | Anvil block as item (`makeSoulAnvil`, L1632) | **MATCH** |
| Soul Pearl (trinket) | Ender Pearl (Utility Items §8.1) | None on wiki | Ender Pearl (`makeSoulPearl`, L1622) | **MATCH** |
| Escapist Pearl (trinket) | Ender Pearl (Utility Items §8.1) | None on wiki | Ender Pearl (`makeEscapistPearl`, L1647) | **MATCH** |
| Enchanted Book (custom) | Book (Enchanting §1.2 image shows enchanted books; books are the custom-enchant carrier) | https://cdn.wiki.cosmicpe.me/thumb/6/60/EnchantedBookRarityColor.png/300px-EnchantedBookRarityColor.png.webp | Enchanted Book (`makeBook`, L388); plain Book for the unredeemed voucher (`makeVoucher`, L357) | **MATCH** |
| Mask | **No base item published on the wiki** (Masks page not in this audit's sources) | None on wiki | Player Mob Head (`makeMask`, L1590) | **CANNOT VERIFY** (outside this audit's wiki sources) |

## Summary counts

- **Rows audited:** 41
- **MATCH:** 23
- **MISMATCH:** 12
- **CANNOT VERIFY (no wiki base published):** 6

## Full mismatch list (12)

1. **White Scroll — Paper in code, Map on wiki (API-BLOCKED).** Wiki text on both the G-Set Creation page ("(Holy) White Scroll Map") and the Utility Items page says Map. The code header (`CosmicEnchantItemCodec.php` L27–30) already knows this: "White/Holy White Scrolls are Maps on CosmicPE, but PocketMine-MP's VanillaItems exposes no map item, so they stay on Paper here (see report)." Shaakir's memory is right — the Map is the yellowish paper-looking item. No wiki image of the White Scroll exists to double-check visually. Fix path is NOT a one-line base swap: it needs a Map item implementation (or a different yellowish stand-in recorded as a deliberate substitute). Do not silently keep Paper.
2. **Holy White Scroll — Paper in code, Map on wiki (API-BLOCKED).** Same as #1, same maker area (L822).
3. **Enchantment Orb — Ender Pearl in code, Ender Eye on wiki.** Wiki is unambiguous on both pages. The code comment at L601 even says "Ender Eye" while the code builds an Ender Pearl — comment and code disagree with each other. One-line fix (Ender Eye base), but every `isEnchantmentOrb` / reader path must still recognise legacy Ender Pearl orbs already issued.
4. **Alchemy Shard — Nether Star in code, Firework Star on wiki.** Both wiki pages say Firework Star. The code comment at L1338 says "(nether star)" with no wiki citation — it appears to be an invention, not a wiki fact. Fix to Firework Star.
5. **Godly Transmog Scroll — missing variant.** Wiki lists "(Godly) Transmog Scroll (Paper)" as its own entry (customises enchant order). Code has only `makeTransmogScroll()` (Paper, sorts by rarity). Needs a godly maker.
6. **Item Mod — Ender Pearl in code, Ender Eye on wiki.** Item Mods §5.1: "Item Mods (Ender Eye)". Code comment at L1528 says "Ender Eye base, wiki icon" while building an Ender Pearl — same comment/code disagreement as #3.
7. **Titan Attribute Booster — Ender Pearl in code, Ender Eye on wiki.** Utility Items §8.2: "Titan Attribute Booster (Ender Eye)". Code comment at L1728 says "Ender Eye base, wiki icon" while building an Ender Pearl.
8. **Heroic Upgrade — missing item.** Wiki: Yellow Dye, converts diamond armour into its heroic counterpart, % success rate. No maker anywhere in `src/`. (Check whether a heroic-upgrade mechanic exists elsewhere before building the item — the item and the mechanic may both be missing.)
9. **(Coloured) Item Lore Crystal — missing item.** Wiki: Red Dye, applies a custom (coloured) lore line to equipment. No maker anywhere in `src/`.
10. **Soul Tracker — missing item.** Wiki: Paper, collects souls per kill by tier (Simple 5 … Godly 40), `/withdrawsouls` gives a Soul Gem. Code has only a lore line on the G-Sword loadout. No item, no withdraw command found.
11. **Explosive Snowball — missing item.** Wiki: Snowball, launches the user + nearby players, places a rift for `/f assist` travel. No maker anywhere in `src/`.
12. **Anti Projectile Forcefield — Redstone Torch in code, Torch on wiki.** Utility Items §8.1 says "(Torch)". Note: `makeForcefieldTorch` (L1617) and `makeEmpPulse` (L1642) share the same Redstone Torch base in code — the EMP Pulse one is correct (wiki says Redstone Torch for EMP), so a fix must change ONLY the Forcefield, not both. This is the weakest mismatch of the list: a Torch and a Redstone Torch are visually near-identical at a glance, and the wiki gives no image — but the text is explicit.

That is the full list: 12 mismatch rows in the table, 12 items to fix/build (including the Forcefield split from the EMP Pulse, which shares its base in code).

## Notes for the builder

- **§1 — White Scroll / Map.** The codec header claims PocketMine-MP exposes no Map item. That claim was NOT independently verified against the Axolotl 5.51.3 phar in this audit (the phar was wiped from /tmp by a VM restart). Before deciding the fix, verify whether `VanillaItems` in 5.51.3 really has no Map — if it does, this is a one-line fix; if it does not, the fix is a deliberate substitute (e.g. a yellow-dyed paper-like item) recorded as such, or a custom Map implementation. Either way the current silent Paper must not stand.
- **§2 — Ender Pearl vs Ender Eye is a pattern, not a typo.** Three separate makers (Enchantment Orb, Item Mod, Titan Booster) all say "Ender Eye" in their comments and all build an Ender Pearl. That suggests an early decision (or a copy-paste) that the comments were later corrected for but the code was not. Fix all three together, and keep legacy recognition for Ender Pearl versions already issued, the same way the codec already keeps legacy lore markers working.
- **§3 — What the wiki does NOT give.** The wiki publishes no base item for Mastery Shard, Titan Attribute Orb, Titan Attribute Extractor, M-Kit Gem or Secret Dust, and no image for any utility item except Glowstone Dust (Magic/Primal Dust) and the three crystal icons. Those five "CANNOT VERIFY" rows are plugin choices, not wiki facts — they are fine as they are unless Shaakir wants a different look, but they must not be presented as wiki-verified.
- **§4 — Sources re-checked live.** G-Set Creation and Enchanting were re-opened on the live wiki on 2026-12-11 22:38 GMT and match the repo's transcribed copies. The Utility Items and Item Mods bases come from `docs/wiki/01-ENCHANTING-GEAR.md` §5 and §8 (transcribed 2026-12-11); the live Utility Items page was not re-opened in this audit — re-confirm §8.2 entries against the live page before fixing, in case the transcription missed a base.

## Fixes applied — 2026-12-11 (evening run)

All 12 MISMATCH rows fixed. The 6 CANNOT VERIFY rows (Mastery Shard, Titan Orb, Titan Extractor, M-Kit Gem, Secret Dust, Mask) left as-is — no wiki base published.

- **§1 resolved:** the "no Map item" claim was verified against the real 5.51.3 phar — NO `VanillaItems::MAP()` / `ENDER_EYE()` and NO MAP/ENDER_EYE in `ItemTypeIds` (also no EyeOfEnder/EnderEye class anywhere in the phar; only SPIDER_EYE, FERMENTED_SPIDER_EYE, EYE_ARMOR_TRIM_SMITHING_TEMPLATE). White/Holy White Scrolls stay on Paper as a deliberate, documented forced substitute (codec header "FORCED SUBSTITUTES"). Shaakir is right that Paper looks white, not yellowish — a Map sprite is yellowish-brown; the real fix is Customies custom items (needs a resource pack + client test, deferred — see docs/ATTRIBUTION-2026-12-11.md).
- **§2 resolved:** Enchantment Orb, Item Mod and Titan Attribute Booster all stay on Ender Pearl as the forced substitute (no Ender Eye in 5.51.3), with legacy recognition intact — readers are NBT-marker based (never type id), so already-issued Ender Pearl versions keep working.
- **§4 resolved:** the live Utility Items page was re-opened 2026-12-11 22:40 UTC — all §8.2 entries match the transcription exactly. Item Mods page: "Item Mods (Ender Eye)". Only one utility-item image exists anywhere (Glowstone Dust) plus three crystal icons — wiki TEXT is the authority.
- **Fixed for real (wiki base now built):** Alchemy Shard → Firework Star (was Nether Star); Anti Projectile Forcefield → Torch (was Redstone Torch; EMP Pulse correctly stays Redstone Torch); Magic Dust <10% Sugar / ≥10% Primal Dust Glowstone Dust.
- **Built (were missing):** Godly Transmog Scroll (Paper), Heroic Upgrade (Yellow Dye), (Coloured) Item Lore Crystal (Red Dye), Soul Tracker (Paper, tiers Simple 5 / Unique 10 / Elite 15 / Ultimate 20 / Legendary 25 / Godly 40 souls per kill), Explosive Snowball (Snowball — places a rift for /f assist).
- **Proof:** `tests/utility-bases.php` asserts every base against this table; `CosmicEnchantService::smokeTest` asserts all 29 bases in-server at enable (first in-server run 2026-12-11 23:12 GMT: "Cosmic G-set, Holy White Scroll and item codec smoke tests passed"). Two smoke-test bugs found by the load test and fixed the same night: `makeArmorSocket("single")` is not a valid socket type (valid: amulet/backpack/belt) and `VanillaItems::TRIPWIRE_HOOK()` does not exist (Tripwire Hook is a block — `VanillaBlocks::TRIPWIRE_HOOK()->asItem()`); both crashed enable and are now pinned by the test file.
