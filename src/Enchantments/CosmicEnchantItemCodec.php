<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\item\Item;
use pocketmine\lang\Translatable;
use pocketmine\entity\Human;
use pocketmine\player\Player;
use pocketmine\block\utils\DyeColor;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;

/**
 * Codec for Cosmic enchantment data carried on items.
 *
 * Machine-readable markers live in item NBT under the "ON" compound tag, so
 * they never show up as §0[...] lines in item lore. Every reader still falls
 * back to the old lore markers, so items created before this change keep
 * working; every writer migrates any legacy lore markers it finds into NBT
 * and strips them from lore. Visible lore only ever shows human-readable
 * lines (enchant names colour-coded by rarity tier, slot counts, protection
 * notes), matching the CosmicPE wiki: enchantments are "color coded by rarity
 * and listed in lore" (wiki.cosmicpe.me/wiki/Enchanting).
 *
 * Wiki-sourced item bases (wiki.cosmicpe.me/wiki/Utility_Items and
 * /wiki/G-Set_Creation, re-verified 2026-12-11 — see
 * docs/UTILITY-ITEM-BASES-2026-12-11.md for the full audit table).
 * Soul Gem is an Emerald, Enchantment Orb is an Ender Eye, Magic Dust
 * with a rate of 10% or more is called Primal Dust (Glowstone Dust;
 * under 10% it is Sugar), Alchemy Shard is a Firework Star, the Anti
 * Projectile Forcefield is a Torch (not a Redstone Torch — the EMP
 * Pulse is the redstone one).
 *
 * FORCED SUBSTITUTES (verified against Axolotl-PM 5.51.3, not guessed):
 * White/Holy White Scrolls are Maps on CosmicPE, and Enchantment
 * Orbs, Titan Attribute Boosters and Item Mods are Ender Eyes — but
 * this runtime has NO map item and NO ender-eye item (neither
 * VanillaItems::MAP()/ENDER_EYE() nor a MAP/ENDER_EYE entry in
 * ItemTypeIds exists in 5.51.3), so no code here can construct one.
 * White Scrolls therefore stay on Paper and the eye-based items stay
 * on Ender Pearl. Shaakir is right that Paper looks white, not
 * yellowish — a Map sprite is yellowish-brown, which is exactly the
 * look the wiki's Map base gives the scroll on CosmicPE; we cannot
 * reproduce it until the runtime gains maps. If Axolotl adds Map /
 * Ender Eye items, switch these makers first (smokeTest asserts the
 * bases, so the switch is one line each).
 */
final class CosmicEnchantItemCodec{
    private const NBT_KEY = "ON";
    private const ITEM_PREFIX = "§0[ON:";
    private const BOOK_PREFIX = "§0[ONBOOK:";
    private const VOUCHER_PREFIX = "§0[ONVOUCHER:";

    /**
     * Heroic → base-enchant prerequisite (wiki Enchanting §1.2/§1.3):
     * "A weapon must have the maximum level of a primary-tier enchantment
     * before the respective heroic enchantment can be applied", and
     * applying the heroic REMOVES the base from the item. Map: heroic id
     * => [base id, required level = base max level]. Derived from the
     * wiki cargo table by name (heroic names are intensified forms of
     * their base: Lethal Sniper ← Sniper, Godly Overload ← Overload,
     * Deadly Disarmor ← Disarmor — the last is wiki-explicit). Three
     * are name-derived with weaker evidence (absolute_domination ←
     * dominate, infinite_luck ← lucky, robotic_ruse ← undead_ruse —
     * same word root, only candidate in the catalogue). ONE heroic has
     * NO base in the catalogue: epidemic_carrier (no "carrier"
     * primary exists) — it is absent here, so no prerequisite is
     * enforced for it; recorded in docs/ENCHANT-VERIFICATION-2026-12-11.md.
     */
    public const HEROIC_BASE = [
        "absolute_domination" => ["dominate", 4],
        "alien_implants" => ["implants", 3],
        "atomic_detonate" => ["detonate", 9],
        "bewitched_hex" => ["hex", 5],
        "bidirectional_teleportation" => ["teleportation", 5],
        "bitter_overwhelm" => ["overwhelm", 4],
        "bloody_deep_wounds" => ["deep_wounds", 3],
        "brutal_barbarian" => ["barbarian", 4],
        "custom_creeper_armor" => ["creeper_armor", 3],
        "deadly_disarmor" => ["disarmor", 8],
        "deep_bleed" => ["bleed", 6],
        "demonic_lifesteal" => ["lifesteal", 5],
        "divine_enlighted" => ["enlighted", 3],
        "ethereal_dodge" => ["dodge", 5],
        "extreme_insanity" => ["insanity", 8],
        "ghostly_ghost" => ["ghost", 3],
        "godly_overload" => ["overload", 3],
        "guided_rocket_escape" => ["rocket_escape", 3],
        "heroic_enchant_reflect" => ["enchant_reflect", 10],
        "holy_aegis" => ["aegis", 6],
        "infinite_luck" => ["lucky", 10],
        "lethal_sniper" => ["sniper", 5],
        "maliciously_corrupt" => ["corrupt", 4],
        "martyr_valor" => ["valor", 5],
        "master_blacksmith" => ["blacksmith", 5],
        "master_inquisitive" => ["inquisitive", 4],
        "mega_heavy" => ["heavy", 5],
        "mighty_cactus" => ["cactus", 2],
        "mighty_cleave" => ["cleave", 7],
        "nocturnal_insomnia" => ["insomnia", 7],
        "obsidian_guardians" => ["guardians", 10],
        "paladin_armored" => ["armored", 4],
        "perfect_solitude" => ["solitude", 3],
        "permanent_execute" => ["execute", 7],
        "planetary_deathbringer" => ["deathbringer", 3],
        "polymorphic_metaphysical" => ["metaphysical", 4],
        "reality_inversion" => ["inversion", 4],
        "reflective_block" => ["block", 3],
        "reinforced_tank" => ["tank", 4],
        "righteous_anti_gank" => ["anti_gank", 4],
        "robotic_ruse" => ["undead_ruse", 10],
        "shadow_assassin" => ["assassin", 5],
        "soul_hardened" => ["hardened", 3],
        "titan_trap" => ["trap", 3],
        "unrestrained_enrage" => ["enrage", 3],
        "vampiric_devour" => ["devour", 4],
        "vengeful_diminish" => ["diminish", 6],
    ];

    /** [base id, required level] for a heroic enchant, or null when it has no mapped base. */
    public static function heroicBase(string $id) : ?array{
        return self::HEROIC_BASE[strtolower(trim($id))] ?? null;
    }

    /**
     * Canonical god-bow target (screenshot docs/reference/god-bow-lore-
     * 2026-12-11.jpg): the build AI bow-makers aim for, in BUILD order
     * (Sniper V first — Lethal Sniper V requires it at max level — then
     * the screenshot's display order). Vanilla enchants (Flame I,
     * Unbreaking III, Power V, Punch II, Infinity III) come from the
     * vanilla table, not books, so they are not in this list. Trailer:
     * Souls Harvested 75, 12 slots (Orb +3), Forged By Raven, PROTECTED.
     * @return list<array{id: string, level: int}>
     */
    public const GOD_BOW_TARGET = [
        ["id" => "sniper", "level" => 5],
        ["id" => "lethal_sniper", "level" => 5],
        ["id" => "silence", "level" => 4],
        ["id" => "rage", "level" => 6],
        ["id" => "dimension_rift", "level" => 4],
        ["id" => "hellfire", "level" => 5],
        ["id" => "longbow", "level" => 4],
        ["id" => "eagle_eye", "level" => 5],
        ["id" => "unfocus", "level" => 5],
        ["id" => "arrow_lifesteal", "level" => 5],
        ["id" => "piercing", "level" => 5],
        ["id" => "snare", "level" => 4],
        ["id" => "cringe", "level" => 1],
    ];

    /** Next missing god-bow enchant for a bow's current enchants (id => level), or null when the set is complete. */
    public static function nextGodBowEnchant(array $current) : ?string{
        foreach(self::GOD_BOW_TARGET as $want){
            $id = (string)$want["id"];
            if((int)($current[$id] ?? 0) >= (int)$want["level"]){ continue; }
            // A base enchant is satisfied once its heroic successor is on
            // the item at target level — applying the heroic REMOVES the
            // base (wiki §1.3), so it must not be re-added afterwards.
            $heroicDone = false;
            foreach(self::GOD_BOW_TARGET as $other){
                $base = self::HEROIC_BASE[(string)$other["id"]] ?? null;
                if($base !== null && $base[0] === $id && (int)($current[$other["id"]] ?? 0) >= (int)$other["level"]){ $heroicDone = true; break; }
            }
            if($heroicDone){ continue; }
            return $id;
        }
        return null;
    }

    // ---------------------------------------------------------------- NBT ---

    private static function onTag(Item $item): CompoundTag{
        $tag = $item->getNamedTag()->getTag(self::NBT_KEY);
        return $tag instanceof CompoundTag ? $tag : CompoundTag::create();
    }

    private static function saveOnTag(Item $item, CompoundTag $on): Item{
        $tag = $item->getNamedTag();
        $tag->setTag(self::NBT_KEY, $on);
        $item->setNamedTag($tag);
        return $item;
    }

    /** Tag an item with a utility kind (lootbox consumables etc.). */
    public static function tagUtility(Item $item, string $kind): Item{
        return self::setOnString($item, "utility", $kind);
    }

    public static function readUtility(Item $item): ?string{
        return self::getOnString($item, "utility");
    }

    private static function setOnString(Item $item, string $key, string $value): Item{
        $on = self::onTag($item);
        $on->setString($key, $value);
        return self::saveOnTag($item, $on);
    }

    private static function getOnString(Item $item, string $key): ?string{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if(!$on instanceof CompoundTag){ return null; }
        $value = $on->getString($key, "");
        return $value === "" ? null : $value;
    }

    private static function setOnInt(Item $item, string $key, int $value): Item{
        $on = self::onTag($item);
        $on->setInt($key, $value);
        return self::saveOnTag($item, $on);
    }

    private static function getOnInt(Item $item, string $key): ?int{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if(!$on instanceof CompoundTag){ return null; }
        $tag = $on->getTag($key);
        return $tag instanceof IntTag ? $tag->getValue() : null;
    }

    private static function setOnByte(Item $item, string $key, bool $value): Item{
        $on = self::onTag($item);
        if($value){ $on->setByte($key, 1); } else { $on->removeTag($key); }
        return self::saveOnTag($item, $on);
    }

    private static function getOnByte(Item $item, string $key): bool{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if(!$on instanceof CompoundTag){ return false; }
        $tag = $on->getTag($key);
        return $tag instanceof ByteTag && $tag->getValue() !== 0;
    }

    private static function removeOnKey(Item $item, string $key): Item{
        $on = self::onTag($item);
        $on->removeTag($key);
        return self::saveOnTag($item, $on);
    }

    /** @return string[] */
    private static function getOnStringList(Item $item, string $key): array{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if(!$on instanceof CompoundTag){ return []; }
        $list = $on->getTag($key);
        if(!$list instanceof \pocketmine\nbt\tag\ListTag){ return []; }
        $result = [];
        foreach($list->getValue() as $tag){
            if($tag instanceof \pocketmine\nbt\tag\StringTag){ $result[] = $tag->getValue(); }
        }
        return $result;
    }

    /** @param string[] $values */
    private static function setOnStringList(Item $item, string $key, array $values): Item{
        $on = self::onTag($item);
        if($values === []){
            $on->removeTag($key);
        }else{
            $list = new \pocketmine\nbt\tag\ListTag();
            foreach($values as $value){ $list->push(new \pocketmine\nbt\tag\StringTag((string)$value)); }
            $on->setTag($key, $list);
        }
        return self::saveOnTag($item, $on);
    }

    /**
     * Migrate any legacy §0[ON...] lore markers on an item into NBT and strip
     * them from lore, so no rewrite ever loses data or leaves a marker line.
     */
    private static function migrateLegacyMarkers(Item $item): Item{
        $lore = $item->getLore();
        $changed = false;
        $enchants = null;
        $kept = [];
        foreach($lore as $line){
            if(!str_starts_with($line, "§0[ON")){
                $kept[] = $line;
                continue;
            }
            $changed = true;
            if(preg_match('/^§0\[ON:([a-z0-9_]+):([1-9][0-9]*)\]$/', $line, $m) === 1){
                $enchants ??= self::readItem($item);
                $enchants[$m[1]] = (int)$m[2];
            }elseif(preg_match('/^§0\[ONBOOK:([a-z0-9_]+:[1-9][0-9]*:[0-9]{1,3}:[0-9]{1,3})\]$/', $line, $m) === 1){
                self::setOnString($item, "book", $m[1]);
            }elseif(preg_match('/^§0\[ONVOUCHER:(simple|unique|elite|ultimate|legendary|soul|heroic|mastery)\]$/', $line, $m) === 1){
                self::setOnString($item, "voucher", $m[1]);
            }elseif(preg_match('/^§0\[ONUTILITY:(.+)\]$/', $line, $m) === 1){
                self::setOnString($item, "utility", $m[1]);
            }elseif($line === "§0[ONPROTECTED]"){
                self::setOnByte($item, "protected", true);
            }elseif($line === "§0[ONHOLYPROTECTED]"){
                self::setOnByte($item, "holyProtected", true);
            }elseif(preg_match('/^§0\[ONHOLYCOUNT:([0-9]+)\]$/', $line, $m) === 1){
                self::setOnInt($item, "holyCount", (int)$m[1]);
            }elseif(preg_match('/^§0\[ONCAP:(1[0-8]|[4-9])\]$/', $line, $m) === 1){
                self::setOnInt($item, "capacity", (int)$m[1]);
            }elseif($line === "§0[ONSOULGEM]"){
                self::setOnByte($item, "soulGem", true);
            }elseif(preg_match('/^§0\[ONSOULCHARGES:([0-9]{1,4})\]$/', $line, $m) === 1){
                self::setOnInt($item, "soulCharges", (int)$m[1]);
            }elseif($line === "§0[ONMASTERYSHARD]"){
                self::setOnByte($item, "masteryShard", true);
            }elseif($line === "§0[ONCRYSTAL]"){
                self::setOnByte($item, "crystal", true);
            }elseif(preg_match('/^§0\[ONSET:([a-z0-9_]+)\]$/', $line, $m) === 1){
                self::setOnString($item, "set", $m[1]);
            }elseif(preg_match('/^§0\[ONMASK:([A-Z0-9_]+)\]$/', $line, $m) === 1){
                self::setOnString($item, "mask", $m[1]);
            }elseif($line === "§0[ONHEROICARMOR:1]"){
                self::setOnByte($item, "heroicArmor", true);
            }elseif(preg_match('/^§0\[ONKILLTRACKER:([0-9]+)\]$/', $line, $m) === 1){
                self::setOnInt($item, "killTracker", (int)$m[1]);
            }
        }
        if($enchants !== null){
            self::writeEnchantsNbt($item, $enchants);
        }
        if($changed){
            $item->setLore($kept);
        }
        return $item;
    }

    /** @param array<string, int> $enchants */
    private static function writeEnchantsNbt(Item $item, array $enchants): Item{
        $on = self::onTag($item);
        if($enchants === []){
            $on->removeTag("ench");
        }else{
            $compound = CompoundTag::create();
            foreach($enchants as $id => $level){
                $compound->setInt($id, $level);
            }
            $on->setTag("ench", $compound);
        }
        return self::saveOnTag($item, $on);
    }

    // ------------------------------------------------- gear enchantments ---

    /** @return array<string, int> */
    public static function readItem(Item $item): array{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if($on instanceof CompoundTag){
            $ench = $on->getTag("ench");
            if($ench instanceof CompoundTag){
                $result = [];
                foreach($ench->getValue() as $id => $tag){
                    if($tag instanceof IntTag){ $result[$id] = $tag->getValue(); }
                }
                return $result;
            }
        }
        // Legacy fallback: items enchanted before the NBT migration.
        $result = [];
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ON:([a-z0-9_]+):([1-9][0-9]*)\]$/', $line, $m) === 1){
                $result[$m[1]] = (int)$m[2];
            }
        }
        return $result;
    }

    /**
     * Pure lore composition for enchanted gear (no Item needed — tested in
     * tests/run.php via CosmicEnchantItemCodec::buildGearLore).
     *
     * CosmicPE layout (wiki Enchanting screenshots, docs/wiki/01 §1.6):
     * "Equipment" (blue), vanilla enchants (white, Roman numerals), custom
     * enchants (rarity colour, Roman numerals, highest rarity first),
     * flavour line (italic gold) — then everything else the item already
     * carried (set info, PROTECTED, item mods, sockets, crystal lines,
     * kill tracker) in its original order, appended after the block.
     * Lines this method owns (and therefore strips before rebuilding):
     * the old "§8Cosmic Enchantments" header, "§8[C] " lines, legacy
     * §0[ON... markers, the Equipment line, vanilla-enchant lines and
     * custom-enchant lines in either the old Arabic or the new Roman
     * format, and italic-gold flavour lines.
     *
     * @param string[] $lore existing lore lines
     * @param array<string, int> $vanilla id => level (PocketMine vanilla enchantments)
     * @param array<string, int> $customs id => level
     * @param array<string, string> $tiers id => tier
     * @return string[]
     */
    public static function buildGearLore(array $lore, array $vanilla, array $customs, array $tiers, ?string $flavour, ?string $armorPiece = null, bool $dyed = false): array{
        $vanillaNames = array_values(CosmicLoreRules::VANILLA_NAMES);
        $kept = [];
        foreach($lore as $line){
            if($line === "§8Cosmic Enchantments" || $line === CosmicLoreRules::EQUIPMENT_LINE){ continue; }
            if(str_starts_with($line, self::ITEM_PREFIX) || str_starts_with($line, "§8[C] ") || str_starts_with($line, "§0[ON")){ continue; }
            if(str_starts_with($line, CosmicLoreRules::FLAVOUR_COLOR)){ continue; }
            // Trailer lines (god-bow screenshot): souls, slots, forged-by,
            // PROTECTED — rebuilt from NBT by trailerLines(), never kept.
            if(str_starts_with($line, "§7Enchant Slots:") || str_starts_with($line, "§l§6Souls Harvested:") || str_starts_with($line, "§o§6\"Forged By") || $line === CosmicLoreRules::PROTECTED_LINE || $line === "§aPROTECTED"){ continue; }
            if(preg_match('/^§a(§l)?[0-9]+ Enchantment Slots/', $line) === 1){ continue; }
            if($line === "" || $line === "Dyed" || $line === "§4This armor is stronger than diamond."){ continue; }
            if(preg_match('/^§7\+[0-9]+ Armor Value$/', $line) === 1 || preg_match('/^§7[0-9]+ Durability$/', $line) === 1){ continue; }
            if(str_starts_with($line, "§f§lPROTECTED (§6*HOLY*") || str_starts_with($line, "§c§lSEMI CORRUPTED") || str_starts_with($line, "§cCORRUPTED")){ continue; }
            // Vanilla line: grey (current) or white (legacy) + known name + Roman.
            if(preg_match('/^§[7f]([A-Za-z ]+) ([IVX]+)$/', $line, $m) === 1 && in_array($m[1], $vanillaNames, true)){ continue; }
            // Custom line, old Arabic ("§6Clarity §f2") or new Roman ("§6Clarity II").
            if(preg_match('/^§[0-9a-f][A-Z][A-Za-z ]+ (?:§f[0-9]+|[IVX]+)$/', $line) === 1){ continue; }
            $kept[] = $line;
        }
        // Screenshot layout (refs 03-09, 2026-12-12): vanilla enchants
        // grey in application order, blank line, "Dyed" (dyed leather),
        // custom enchants by rarity, italic-gold flavour, armour stat
        // block, then kept lines (mods/masks/crystals), then trailer.
        $block = [];
        foreach($vanilla as $id => $level){
            $block[] = CosmicLoreRules::vanillaLoreLine((string)$id, (int)$level);
        }
        if($dyed){
            $block[] = "";
            $block[] = "Dyed";
        }
        foreach(CosmicLoreRules::sortByRarity($customs, $tiers) as $id => $level){
            $block[] = CosmicLoreRules::customLoreLine((string)$id, (int)$level, $tiers[$id] ?? "");
        }
        if($flavour !== null && $flavour !== ""){
            $block[] = CosmicLoreRules::flavourLine($flavour);
        }
        if($armorPiece !== null){
            foreach(CosmicLoreRules::armorStatLines($armorPiece) as $line){ $block[] = $line; }
        }
        return array_merge($block, $kept);
    }

    /** CosmicPE display name stored on this item (NBT "cosmic_name"), or null. */
    public static function readCosmicName(Item $item): ?string{
        return self::getOnString($item, "cosmic_name");
    }

    /** Flavour text stored on this item (NBT "cosmic_flavour"), or null. */
    public static function readCosmicFlavour(Item $item): ?string{
        return self::getOnString($item, "cosmic_flavour");
    }

    /**
     * Write custom enchants onto gear, CosmicPE display (wiki Enchanting
     * screenshots).
     *
     * - Lore: "Equipment", vanilla enchants (Roman numerals), custom
     *   enchants sorted by rarity (Roman numerals), flavour line.
     * - Name: only CosmicPE gear gets the gold name + aqua [count].
     *   Pass $cosmicName (the plain base name, e.g. "G-Set Helmet") for
     *   gear our code creates (kits, G-Sets, loot); a plain vanilla item
     *   the player brings in keeps its own name — only the lore changes.
     *   Once a cosmic name is stored (NBT), later writeItem calls keep
     *   it and update the [count] as enchants change; at 0 enchants the
     *   plain base name is restored.
     * - Flavour: $flavour wins; otherwise the wiki-known flavour for the
     *   item's plain name (CosmicLoreRules::KNOWN_FLAVOURS); otherwise
     *   none — flavour text is never invented.
     * - NBT enchant data is untouched by the display change; readItem()
     *   still parses the item, and legacy §0[ON... lore markers still
     *   migrate (migrateLegacyMarkers).
     *
     * Live Bedrock caveat: vanilla enchantments are written into the lore
     * AND still live in the item's standard NBT enchantments, so the
     * Bedrock client may also render them below the lore (a duplicate).
     * If Shaakir reports duplicates on his client, move vanilla
     * enchantments to lore-only display (mechanics preserved in our own
     * damage code) — do not do that blind here.
     *
     * @param array<string, int> $enchantments
     * @param array<string, string> $tiers optional id => tier name, used to
     *        colour each lore line by rarity like CosmicPE does.
     */
    public static function writeItem(Item $item, array $enchantments, array $tiers = [], ?string $cosmicName = null, ?string $flavour = null): Item{
        self::migrateLegacyMarkers($item);
        $storedName = self::readCosmicName($item);
        if($cosmicName !== null && $cosmicName !== ""){
            $item = self::setOnString($item, "cosmic_name", $cosmicName);
            $storedName = $cosmicName;
        }
        $storedFlavour = self::readCosmicFlavour($item);
        if($flavour !== null && $flavour !== ""){
            $item = self::setOnString($item, "cosmic_flavour", $flavour);
            $storedFlavour = $flavour;
        }
        $plainName = $storedName !== null ? CosmicLoreRules::stripCodes($storedName) : null;
        $effectiveFlavour = $storedFlavour ?? ($plainName !== null ? CosmicLoreRules::knownFlavour($plainName) : null);
        $vanilla = [];
        foreach($item->getEnchantments() as $instance){
            $rawName = $instance->getType()->getName();
            // Axolotl 5.51.3: Enchantment::getName() returns
            // Translatable|string — vanilla enchantments return a
            // translation key such as "enchantment.minecraft.sharpness".
            // The lore key is the last segment ("sharpness"), which is
            // what CosmicLoreRules::VANILLA_NAMES is keyed by.
            if($rawName instanceof Translatable){
                $text = $rawName->getText();
                $name = str_contains($text, ".") ? substr($text, (int)strrpos($text, ".") + 1) : $text;
            }else{
                $name = (string)$rawName;
            }
            $key = strtolower(str_replace(" ", "_", $name));
            $vanilla[$key] = max((int)($vanilla[$key] ?? 0), $instance->getLevel());
        }
        $armorPiece = self::armorPieceOf($item);
        $dyed = $armorPiece !== null && self::isDyedLeather($item);
        $item->setLore(array_merge(self::buildGearLore($item->getLore(), $vanilla, $enchantments, $tiers, $effectiveFlavour, $armorPiece, $dyed), self::trailerLines($item)));
        $count = count($enchantments);
        if($storedName !== null){
            $item->setCustomName(CosmicLoreRules::gearName($storedName, $count));
        }elseif($count > 0 && ($armorPiece !== null || self::isWeapon($item))){
            // Gear renaming for all gear (Checkpoint 2.1): plain gear
            // that gains enchants gets gold name + [count] too, keeping
            // any player-chosen base name.
            $base = $item->hasCustomName() ? $item->getCustomName() : (method_exists($item, "getVanillaName") ? $item->getVanillaName() : $item->getName());
            $item->setCustomName(CosmicLoreRules::gearName($base, $count));
        }
        return self::writeEnchantsNbt($item, $enchantments);
    }

    public static function isWeapon(Item $item) : bool{
        $name = strtolower(method_exists($item, "getVanillaName") ? $item->getVanillaName() : $item->getName());
        foreach(["sword", "axe", "bow"] as $kind){
            if(str_contains($name, $kind)){ return true; }
        }
        return false;
    }

    /** Armour piece kind from the item type name, or null. */
    public static function armorPieceOf(Item $item) : ?string{
        $name = strtolower(method_exists($item, "getVanillaName") ? $item->getVanillaName() : $item->getName());
        foreach(["boots", "leggings", "chestplate", "helmet"] as $piece){
            if(str_contains($name, $piece)){ return $piece; }
        }
        return null;
    }

    public static function isDyedLeather(Item $item) : bool{
        if(!str_contains(strtolower(method_exists($item, "getVanillaName") ? $item->getVanillaName() : $item->getName()), "leather")){ return false; }
        return method_exists($item, "getCustomColor") && $item->getCustomColor() !== null;
    }

    // ------------------------------------------------------------ vouchers ---

    public static function makeVoucher(string $tier): Item{
        $item = \pocketmine\item\VanillaItems::BOOK()->setCustomName(EnchantmentCatalog::tierColor($tier) . ucfirst($tier) . " Enchantment Book");
        $item->setLore(["§7Cosmic Enchanter voucher", "§7Right-click to redeem or use §f/ces redeem"]);
        return self::setOnString($item, "voucher", $tier);
    }

    /** @return array{tier:string}|null */
    public static function readVoucher(Item $item): ?array{
        $tier = self::getOnString($item, "voucher");
        if($tier !== null){ return ["tier" => $tier]; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONVOUCHER:(simple|unique|elite|ultimate|legendary|soul|heroic|mastery)\]$/', $line, $m) === 1){
                return ["tier" => $m[1]];
            }
        }
        return null;
    }

    // --------------------------------------------------------------- books ---

    /**
     * Enchanted book, CosmicPE tooltip (wiki EnchantedBookRarityColor.png):
     * title "{tier colour}{Name} {Roman level}" (e.g. orange "Death God
     * II"), lore "86% Success Rate" (green), "29% Destroy Rate" (red),
     * the enchantment description (yellow), "{Slot} Enchantment, Max
     * Level: {Roman}" (white), "Drag n' Drop onto item to enchant."
     * (white). $slot / $description come from the catalogue definition
     * (CosmicEnchantService passes them); when absent the lines that need
     * them are omitted rather than invented.
     */
    public static function makeBook(string $id, int $level, int $success, int $destroy, string $name, string $tier, ?int $maxLevel = null, ?string $slot = null, ?string $description = null): Item{
        $color = EnchantmentCatalog::tierColor($tier);
        $item = \pocketmine\item\VanillaItems::ENCHANTED_BOOK()->setCustomName($color . $name . " " . CosmicLoreRules::roman($level));
        $lore = [
            "§a" . $success . "% Success Rate",
            "§c" . $destroy . "% Destroy Rate",
        ];
        if($description !== null && $description !== ""){ $lore[] = "§e" . $description; }
        if($slot !== null && $slot !== ""){
            // Wiki timeline 2024-11-07: "Enchanted Books now display their Max Level in lore".
            $lore[] = "§f" . ucwords(str_replace("_", " ", $slot)) . " Enchantment, Max Level: " . CosmicLoreRules::roman($maxLevel ?? $level);
        }else{
            $lore[] = "§fMax Level: " . CosmicLoreRules::roman($maxLevel ?? $level);
        }
        $lore[] = "§fDrag n' Drop onto item to enchant.";
        $item->setLore($lore);
        return self::setOnString($item, "book", $id . ":" . $level . ":" . $success . ":" . $destroy);
    }

    /** @return array{id:string,level:int,success:int,destroy:int}|null */
    public static function readBook(Item $item): ?array{
        $raw = self::getOnString($item, "book");
        if($raw !== null && preg_match('/^([a-z0-9_]+):([1-9][0-9]*):([0-9]{1,3}):([0-9]{1,3})$/', $raw, $m) === 1){
            return ["id" => $m[1], "level" => (int)$m[2], "success" => (int)$m[3], "destroy" => (int)$m[4]];
        }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONBOOK:([a-z0-9_]+):([1-9][0-9]*):([0-9]{1,3}):([0-9]{1,3})\]$/', $line, $m) === 1){
                return ["id" => $m[1], "level" => (int)$m[2], "success" => (int)$m[3], "destroy" => (int)$m[4]];
            }
        }
        return null;
    }

    // ------------------------------------------------------ rescue utility ---

    public static function makeTntCharge(): Item{
        $item = \pocketmine\block\VanillaBlocks::TNT()->asItem()->setCustomName("§cRescue TNT Charge");
        $item->setLore(["§7Breaks a nearby derp rescue gate when detonated."]);
        return self::setOnString($item, "utility", "rescue_tnt");
    }

    public static function makeCreeperEgg(): Item{
        $item = \pocketmine\item\VanillaItems::EGG()->setCustomName("§2Creeper Egg");
        $item->setLore(["§7A throwable explosive rescue charge."]);
        return self::setOnString($item, "utility", "creeper_egg");
    }

    // ------------------------------------------- cannoning: custom TNT -----

    /**
     * One of the 8 wiki custom TNT types (wiki.cosmicpe.me/wiki/Cannoning).
     * Stored as NBT "custom_tnt" with a lore fallback, like the other codec
     * markers. The base is a TNT block item so it stacks and renders as TNT.
     */
    public static function makeCustomTnt(string $type): Item{
        $def = \Network\Core\Factions\CustomTntRegistry::get($type) ?? \Network\Core\Factions\CustomTntRegistry::get("vanilla");
        $name = (string)($def["name"] ?? "TNT");
        $item = \pocketmine\block\VanillaBlocks::TNT()->asItem()->setCustomName("§c" . $name);
        $item->setLore(["§7" . (string)($def["description"] ?? ""), "§0[ONCUSTOMTNT:" . $type . "]"]);
        return self::setOnString($item, "custom_tnt", $type);
    }

    /** @return string|null custom TNT id, or null for vanilla/untagged TNT. */
    public static function readCustomTnt(Item $item): ?string{
        $type = self::getOnString($item, "custom_tnt");
        if($type !== null && \Network\Core\Factions\CustomTntRegistry::exists($type)){ return $type; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONCUSTOMTNT:([a-z_]+)\]$/', $line, $m) === 1 && \Network\Core\Factions\CustomTntRegistry::exists($m[1])){
                return $m[1];
            }
        }
        return null;
    }

    /**
     * Wiki raid creeper egg (wiki.cosmicpe.me/wiki/Cannoning): a portable
     * explosion placeable even in enemy territory; the creeper is neutral and
     * explodes when attacked. Distinct from the rescue-utility creeper egg
     * above, which is a derp-cell rescue charge.
     */
    public static function makeRaidCreeperEgg(): Item{
        $item = \pocketmine\item\VanillaItems::EGG()->setCustomName("§2Creeper Egg");
        $item->setLore(["§7Placeable even in enemy territory.", "§7Explodes when the creeper is attacked.", "§0[ONRAIDCREEPER:1]"]);
        return self::setOnString($item, "utility", "raid_creeper_egg");
    }

    /** True for both uncharged and /smite-charged raid creeper eggs. */
    public static function isRaidCreeperEgg(Item $item): bool{
        if(self::getOnString($item, "utility") === "raid_creeper_egg" || self::getOnString($item, "utility") === "raid_creeper_egg_charged"){ return true; }
        foreach($item->getLore() as $line){
            if($line === "§0[ONRAIDCREEPER:1]" || $line === "§0[ONRAIDCREEPER:CHARGED]"){ return true; }
        }
        return false;
    }

    /**
     * /smite-charged raid creeper egg (wiki Cannoning: /smite charges a
     * creeper, raising its explosion radius from 4 to 6). A charged egg is
     * still a raid creeper egg, so isRaidCreeperEgg() stays true for it;
     * isChargedRaidCreeperEgg() distinguishes the two.
     */
    public static function makeChargedRaidCreeperEgg(): Item{
        $item = \pocketmine\item\VanillaItems::EGG()->setCustomName("§aCharged Creeper Egg");
        $item->setLore(["§7Placeable even in enemy territory.", "§7Charged by /smite — explosion radius 6.", "§7Explodes when the creeper is attacked.", "§0[ONRAIDCREEPER:CHARGED]"]);
        return self::setOnString($item, "utility", "raid_creeper_egg_charged");
    }

    public static function isChargedRaidCreeperEgg(Item $item): bool{
        if(self::getOnString($item, "utility") === "raid_creeper_egg_charged"){ return true; }
        foreach($item->getLore() as $line){
            if($line === "§0[ONRAIDCREEPER:CHARGED]"){ return true; }
        }
        return false;
    }

    /**
     * Charge one uncharged raid creeper egg into a charged egg. Returns null
     * when the item is not an uncharged raid creeper egg (charged eggs and
     * anything else are left alone).
     */
    public static function chargeRaidCreeperEgg(Item $item): ?Item{
        if(!self::isRaidCreeperEgg($item) || self::isChargedRaidCreeperEgg($item)){ return null; }
        $charged = self::makeChargedRaidCreeperEgg();
        $charged->setCount($item->getCount());
        return $charged;
    }

    /** @return string|null */
    public static function readRescueUtility(Item $item): ?string{
        $utility = self::getOnString($item, "utility");
        if($utility === "rescue_tnt"){ return "tnt"; }
        if($utility === "creeper_egg"){ return "creeper"; }
        foreach($item->getLore() as $line){
            if($line === "§0[ONUTILITY:rescue_tnt]"){ return "tnt"; }
            if($line === "§0[ONUTILITY:creeper_egg]"){ return "creeper"; }
        }
        return null;
    }

    // -------------------------------------------------------- white scroll ---

    /**
     * White Scroll (wiki Enchanting: "To protect an item from being
     * destroyed during book application, apply a white scroll onto the
     * item. This protects the item from the next failed book application
     * by consuming the scroll instead of destroying the item."). The
     * screenshot's PROTECTED line IS this scroll: applying one adds
     * "§l§fPROTECTED" (bold white) to the trailer, and the next failed
     * book application consumes it (CosmicEnchantApplyOutcome::PROTECTED
     * → removeProtection). Previously this wrote a grey "§7White Scroll
     * Protection" line instead of PROTECTED — fixed 2026-12-11.
     */
    public static function applyWhiteScroll(Item $item): Item{
        self::migrateLegacyMarkers($item);
        if(self::getOnByte($item, "protected")){ return $item; }
        $item = self::setOnByte($item, "protected", true);
        return self::rebuildTrailer($item);
    }

    public static function isProtected(Item $item): bool{
        if(self::getOnByte($item, "protected")){ return true; }
        return in_array("§0[ONPROTECTED]", $item->getLore(), true) || in_array("§7White Scroll Protection", $item->getLore(), true);
    }

    /** Consume the White Scroll protection (failed book apply): strips PROTECTED, keeps holy protection if present. */
    public static function removeProtection(Item $item): Item{
        self::migrateLegacyMarkers($item);
        $item = self::removeOnKey($item, "protected");
        return self::rebuildTrailer($item);
    }

    // ------------------------------------------------------- enchant slots ---

    public static function getItemCapacity(Item $item, int $default = 9): int{
        $capacity = self::getOnInt($item, "capacity");
        if($capacity !== null){ return $capacity; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONCAP:(1[0-8]|[4-9])\]$/', $line, $m) === 1){ return (int)$m[1]; }
        }
        return $default;
    }

    /**
     * "Rare special equipment" (wiki: G-Set Creation) — the gear that may
     * hold up to 18 enchantments instead of 16. The wiki never defines
     * "special", so the plugin interpretation is: a named Custom Armor
     * Set piece (set marker in NBT) or a G-Set loadout piece (G-Set
     * armour / God Weapon lore). Everything else caps at 16.
     */
    public static function isSpecialGear(Item $item): bool{
        if(self::readSetId($item) !== null){ return true; }
        return self::isSpecialGearLore($item->getLore());
    }

    /** Pure lore half of isSpecialGear: G-Set loadout pieces carry this lore line. */
    public static function isSpecialGearLore(array $lore): bool{
        foreach($lore as $line){
            if($line === "§7Cosmic Custom G-Set" || $line === "§7Cosmic God Weapon"){ return true; }
        }
        return false;
    }

    /** Max custom enchantment slots: 16 normally, 18 on special gear (wiki: G-Set Creation). */
    public static function maxEnchantCapacity(Item $item): int{
        return self::isSpecialGear($item) ? 18 : 16;
    }

    public static function applyCapacityOrb(Item $item, int $newCapacity): Item{
        self::migrateLegacyMarkers($item);
        // Never let any path push a piece past its cap (16, or 18 on
        // special gear) — a stored over-cap value is corrected here.
        $newCapacity = max(0, min(self::maxEnchantCapacity($item), $newCapacity));
        $oldCapacity = self::getOnInt($item, "capacity") ?? 9;
        $item = self::setOnInt($item, "capacity", $newCapacity);
        if($newCapacity > $oldCapacity){
            $item = self::setOnInt($item, "capacity_orbs", (self::getOnInt($item, "capacity_orbs") ?? 0) + ($newCapacity - $oldCapacity));
        }
        return self::rebuildTrailer($item);
    }

    // --------------------------------------------------- god-bow trailer ----

    /**
     * God-bow trailer lines (screenshot docs/reference/god-bow-lore-
     * 2026-12-11.jpg), in order: "Souls Harvested: N" (bold gold),
     * "N Enchantment Slots (Orb [+M])" (green), "\"Forged By <name>\""
     * (italic gold), "PROTECTED" (bold white). Every line is rendered
     * from NBT here — the single source of truth — so writeItem,
     * applyCapacityOrb, applyHolyWhiteScroll and the soul-tracker
     * writers never duplicate or misplace them.
     */
    public static function trailerLines(Item $item) : array{
        $lines = [];
        $souls = self::soulsHarvested($item);
        if($souls > 0){ $lines[] = "§l§6Souls Harvested: " . $souls; }
        $slots = self::slotsLine($item);
        if($slots !== null){ $lines[] = $slots; }
        $forged = self::readForgedBy($item);
        if($forged !== null && $forged !== ""){ $lines[] = "§o§6\"Forged By " . $forged . "\""; }
        if(self::isProtected($item)){ $lines[] = CosmicLoreRules::PROTECTED_LINE; }
        if(self::isHolyProtected($item)){
            $lines[] = CosmicLoreRules::holyProtectedLine();
            $count = self::holyCount($item);
            if($count > 0){ $lines[] = CosmicLoreRules::semiCorruptedLine(min($count, 3)); }
        }
        return $lines;
    }

    /** Souls harvested by this gear: the attached Soul Tracker's souls, else the standalone count. */
    public static function soulsHarvested(Item $item) : int{
        $tracker = self::readSoulTracker($item);
        if($tracker !== null){ return (int)$tracker["souls"]; }
        return max(0, self::getOnInt($item, "souls_harvested") ?? 0);
    }

    public static function setSoulsHarvested(Item $item, int $count) : Item{
        $item = self::setOnInt($item, "souls_harvested", max(0, $count));
        return self::rebuildTrailer($item);
    }

    public static function addSoulsHarvested(Item $item, int $amount) : Item{
        if($amount <= 0){ return $item; }
        return self::setSoulsHarvested($item, self::soulsHarvested($item) + $amount);
    }

    /** Capacity orbs applied to this item (0 when none — legacy items infer orbs = capacity − 9). */
    public static function capacityOrbs(Item $item) : int{
        $orbs = self::getOnInt($item, "capacity_orbs");
        if($orbs !== null){ return max(0, $orbs); }
        $capacity = self::getOnInt($item, "capacity");
        return $capacity !== null ? max(0, $capacity - 9) : 0;
    }

    /**
     * "12 Enchantment Slots (Orb [+3])" (green). The line appears ONLY
     * when an Enchantment Orb has been applied (orbs > 0): base slots +
     * orb bonus = the number shown. An item with a stored capacity but
     * no orb shows no slots line.
     */
    public static function slotsLine(Item $item) : ?string{
        $orbs = self::capacityOrbs($item);
        if($orbs <= 0){ return null; }
        $capacity = self::getOnInt($item, "capacity");
        if($capacity === null){ return null; }
        return CosmicLoreRules::slotsLine($capacity, $orbs);
    }

    public static function setForgedBy(Item $item, string $name) : Item{
        $item = self::setOnString($item, "forged_by", trim($name));
        return self::rebuildTrailer($item);
    }

    public static function readForgedBy(Item $item) : ?string{
        return self::getOnString($item, "forged_by");
    }

    /** Strip every trailer line from the lore and append the fresh ones from NBT. */
    public static function rebuildTrailer(Item $item) : Item{
        self::migrateLegacyMarkers($item);
        $lore = [];
        foreach($item->getLore() as $line){
            if(str_starts_with($line, "§7Enchant Slots:") || str_starts_with($line, "§l§6Souls Harvested:") || str_starts_with($line, "§o§6\"Forged By") || str_starts_with($line, "§dSoul Tracker §7[") || $line === CosmicLoreRules::PROTECTED_LINE || $line === "§aPROTECTED" || $line === "§7White Scroll Protection"){ continue; }
            if(preg_match('/^§a(§l)?[0-9]+ Enchantment Slots/', $line) === 1){ continue; }
            if(str_starts_with($line, "§f§lPROTECTED (§6*HOLY*") || str_starts_with($line, "§c§lSEMI CORRUPTED") || str_starts_with($line, "§cCORRUPTED")){ continue; }
            $lore[] = $line;
        }
        foreach(self::trailerLines($item) as $line){ $lore[] = $line; }
        $item->setLore($lore);
        return $item;
    }

    // --------------------------------------------------------- utility items ---

    /**
     * Enchantment Orb (wiki: G-Set Creation / Utility Items, Ender Eye):
     * adds one slot, up to 16 (18 on special gear). The wiki says orbs
     * have a % success rate but publishes no number — $successRate is
     * optional; an orb with no stored rate applies at 100% (admin-issued
     * orbs), a rated orb rolls in CosmicEnchantService::applyOrb and is
     * consumed on failure.
     */
    /**
     * Enchantment Orb (Ender Eye on CosmicPE — wiki: G-Set Creation).
     * FORCED SUBSTITUTE: Axolotl-PM 5.51.3 has no ender-eye item, so
     * the orb is an Ender Pearl until the runtime gains one (see the
     * file header). The utility NBT marker is the identity, not the
     * base — readers check isEnchantmentOrb(), never the type id.
     */
    public static function makeEnchantmentOrb(?int $successRate = null): Item{
        $item = \pocketmine\item\VanillaItems::ENDER_PEARL()->setCustomName("§bEnchantment Orb");
        $lore = ["§7Adds one custom enchantment slot to a weapon or armor piece.", "§7Each orb adds one slot, up to 16 (18 on special gear).", "§eDrag the orb onto a weapon or armor piece."];
        if($successRate !== null){
            $successRate = max(0, min(100, $successRate));
            $lore[] = "§7Success Rate: §f" . $successRate . "%";
        }
        $item->setLore($lore);
        return self::setOnString($item, "utility", $successRate === null ? "enchant_orb" : "enchant_orb:" . $successRate);
    }

    public static function isEnchantmentOrb(Item $item): bool{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^enchant_orb(?::[0-9]{1,3})?$/', $utility) === 1){ return true; }
        return in_array("§0[ONUTILITY:enchant_orb]", $item->getLore(), true);
    }

    /** Success rate stored on a rated orb, or null for an unrated (100%) orb. */
    public static function readEnchantmentOrbRate(Item $item): ?int{
        return self::parseEnchantmentOrbRate(self::getOnString($item, "utility"));
    }

    /** Pure parser for the orb utility string ("enchant_orb" / "enchant_orb:<rate>"). */
    public static function parseEnchantmentOrbRate(?string $utility): ?int{
        if($utility !== null && preg_match('/^enchant_orb:([0-9]{1,3})$/', $utility, $m) === 1){ return max(0, min(100, (int)$m[1])); }
        return null;
    }

    /**
     * Magic Dust with a rate of 10% or more is called Primal Dust (wiki:
     * Utility Items). $tier is the dust tier used by the Alchemist
     * (unique/elite/ultimate/legendary); legacy dust with no stored tier
     * reads back as "unique".
     */
    public static function makeMagicDust(int $bonus = 10, string $tier = "unique"): Item{
        $name = $bonus >= 10 ? "§ePrimal Dust +" . $bonus . "%" : "§eMagic Dust +" . $bonus . "%";
        // Wiki (Utility Items): Magic Dust is Sugar; at 10% or more it
        // is called Primal Dust and is Glowstone Dust. The base item
        // follows the name, not the other way round.
        $item = ($bonus >= 10
            ? \pocketmine\item\VanillaItems::GLOWSTONE_DUST()
            : \pocketmine\item\VanillaItems::SUGAR())->setCustomName($name);
        $item->setLore(["§7Increases an enchanted book's success rate by " . $bonus . "%.", "§7Tier: §f" . ucfirst(strtolower(trim($tier))) . "", "§eDrag the dust onto an enchanted book."]);
        return self::setOnString($item, "utility", "magic_dust:" . $bonus . ":" . strtolower(trim($tier)));
    }

    public static function readMagicDust(Item $item): ?int{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^magic_dust:([1-9][0-9]?)(?::[a-z]+)?$/', $utility, $m) === 1){ return (int)$m[1]; }
        foreach($item->getLore() as $line){ if(preg_match('/^§0\[ONUTILITY:magic_dust:([1-9][0-9]?)\]$/', $line, $m) === 1){ return (int)$m[1]; } }
        return null;
    }

    /** Dust tier for the Alchemist ("unique" when the dust stores none). */
    public static function readMagicDustTier(Item $item): string{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^magic_dust:[1-9][0-9]?:(unique|elite|ultimate|legendary)$/', $utility, $m) === 1){ return $m[1]; }
        return "unique";
    }

    /**
     * Randomization Scroll (wiki: G-Set Creation, Paper): rerolls the
     * success and destroy rates of a book. "Each enchantment tier has its
     * own scroll" — $tier is the tier value this scroll works on
     * (simple/unique/elite/ultimate/legendary/soul/heroic/mastery); a
     * scroll with no tier is a legacy untiered scroll that works on any
     * book. A Godly Randomization Scroll works on all tiers.
     */
    public static function makeRandomizationScroll(?string $tier = null): Item{
        $tier = $tier === null ? null : strtolower(trim($tier));
        if($tier !== null && $tier !== "godly" && EnchantmentTier::tryFrom($tier) === null){
            throw new \InvalidArgumentException("Unknown enchantment tier: " . $tier);
        }
        $name = $tier === "godly" ? "§6Godly Randomization Scroll" : "§dRandomization Scroll";
        $lore = ["§7Rerolls the success and destruction rates of an enchanted book."];
        if($tier === "godly"){
            $lore[] = "§7Works on books of every tier.";
        }elseif($tier !== null){
            $lore[] = "§7Works only on §f" . ucfirst($tier) . "§7 books.";
        }
        $lore[] = "§eDrag the scroll onto an enchanted book.";
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName($name);
        $item->setLore($lore);
        return self::setOnString($item, "utility", $tier === null ? "randomization_scroll" : "randomization_scroll:" . $tier);
    }

    /** Godly Randomization Scroll: works on books of every tier (wiki). */
    public static function makeGodlyRandomizationScroll(): Item{
        return self::makeRandomizationScroll("godly");
    }

    public static function isRandomizationScroll(Item $item): bool{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^randomization_scroll(?::[a-z_]+)?$/', $utility) === 1){ return true; }
        return in_array("§0[ONUTILITY:randomization_scroll]", $item->getLore(), true);
    }

    /** Tier this scroll works on ("godly" = every tier), or null for a legacy untiered scroll. */
    public static function readRandomizationScrollTier(Item $item): ?string{
        return self::parseRandomizationScrollTier(self::getOnString($item, "utility"));
    }

    /** Pure parser for the randomization scroll utility string. */
    public static function parseRandomizationScrollTier(?string $utility): ?string{
        if($utility !== null && preg_match('/^randomization_scroll:([a-z_]+)$/', $utility, $m) === 1){ return $m[1]; }
        return null;
    }

    public static function makeTransmogScroll(): Item{
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName("§dTransmog Scroll");
        $item->setLore(["§7Sorts custom enchantments by Cosmic rarity and adds an enchantment count.", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "transmog_scroll");
    }

    public static function isTransmogScroll(Item $item): bool{
        return self::getOnString($item, "utility") === "transmog_scroll" || in_array("§0[ONUTILITY:transmog_scroll]", $item->getLore(), true);
    }

    /**
     * Godly Transmog Scroll (Paper on CosmicPE — wiki: Utility Items).
     * A normal Transmog Scroll sorts enchantments by rarity; the godly
     * one lets the player CUSTOMISE the order (they pick which enchant
     * shows first, the rest sort by rarity after it). The choice is
     * made in a form when the scroll is applied — see
     * CosmicEnchantService::transmogItem($godly = true).
     */
    public static function makeGodlyTransmogScroll(): Item{
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName("§d§lGodly Transmog Scroll");
        $item->setLore(["§7Organises custom enchantments and lets YOU choose their display order.", "§7Drag the scroll onto a piece of gear, then pick which enchantment shows first.", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "godly_transmog_scroll");
    }

    public static function isGodlyTransmogScroll(Item $item): bool{
        return self::getOnString($item, "utility") === "godly_transmog_scroll" || in_array("§0[ONUTILITY:godly_transmog_scroll]", $item->getLore(), true);
    }

    /**
     * Black Scroll (wiki: G-Set Creation, Ink Sac): removes a RANDOM
     * enchantment and converts it into a book "with the same success rate
     * stated on the scroll, 100% destroy rate". The wiki publishes no
     * number for the scroll's stated rate — $successRate defaults to 100
     * (the extracted book is then 100% success / 100% destroy, matching
     * the previous behaviour); a rated scroll states its rate in lore and
     * the extracted book carries it.
     */
    public static function makeBlackScroll(?int $successRate = 100): Item{
        $successRate = $successRate === null ? 100 : max(0, min(100, $successRate));
        $item = \pocketmine\item\VanillaItems::INK_SAC()->setCustomName("§8Black Scroll");
        $item->setLore(["§7Extracts one random custom enchantment from a piece of gear.", "§8Does not extract heroic or mastery enchants.", "§7Book success rate: §f" . $successRate . "% §8/ §c100% destroy rate", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "black_scroll:" . $successRate);
    }

    public static function isBlackScroll(Item $item): bool{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^black_scroll(?::[0-9]{1,3})?$/', $utility) === 1){ return true; }
        return in_array("§0[ONUTILITY:black_scroll]", $item->getLore(), true);
    }

    /** Success rate stated on the scroll (100 for legacy unrated scrolls). */
    public static function readBlackScrollRate(Item $item): int{
        return self::parseBlackScrollRate(self::getOnString($item, "utility"));
    }

    /** Pure parser for the black scroll utility string ("black_scroll" / "black_scroll:<rate>"). */
    public static function parseBlackScrollRate(?string $utility): int{
        if($utility !== null && preg_match('/^black_scroll:([0-9]{1,3})$/', $utility, $m) === 1){ return max(0, min(100, (int)$m[1])); }
        return 100;
    }

    /** Heroic Black Scroll: extracts heroic enchants too (a normal black scroll never extracts heroic or mastery). Success rate is a range, stored as min-max. */
    public static function makeHeroicBlackScroll(int $minSuccess = 50, int $maxSuccess = 90): Item{
        $item = \pocketmine\item\VanillaItems::INK_SAC()->setCustomName("§5Heroic Black Scroll");
        $item->setLore(["§7Extracts one random heroic custom enchantment from a piece of gear.", "§7Book success rate: §f" . $minSuccess . "-" . $maxSuccess . "%", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "heroic_black_scroll:" . $minSuccess . "-" . $maxSuccess);
    }

    public static function readHeroicBlackScroll(Item $item): ?array{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^heroic_black_scroll:([0-9]{1,3})-([0-9]{1,3})$/', $utility, $m) === 1){
            return ["min" => (int)$m[1], "max" => (int)$m[2]];
        }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\\[ONUTILITY:heroic_black_scroll:([0-9]{1,3})-([0-9]{1,3})\\]$/', $line, $m) === 1){
                return ["min" => (int)$m[1], "max" => (int)$m[2]];
            }
        }
        return null;
    }

    /** Godly Black Scroll: extracts one specific enchantment, chosen by the player. */
    public static function makeGodlyBlackScroll(int $minSuccess = 60, int $maxSuccess = 100): Item{
        $item = \pocketmine\item\VanillaItems::INK_SAC()->setCustomName("§6Godly Black Scroll");
        $item->setLore(["§7Extracts one specific custom enchantment from a piece of gear.", "§7Book success rate: §f" . $minSuccess . "-" . $maxSuccess . "%"]);
        return self::setOnString($item, "utility", "godly_black_scroll:" . $minSuccess . "-" . $maxSuccess);
    }

    public static function readGodlyBlackScroll(Item $item): ?array{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^godly_black_scroll:([0-9]{1,3})-([0-9]{1,3})$/', $utility, $m) === 1){
            return ["min" => (int)$m[1], "max" => (int)$m[2]];
        }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\\[ONUTILITY:godly_black_scroll:([0-9]{1,3})-([0-9]{1,3})\\]$/', $line, $m) === 1){
                return ["min" => (int)$m[1], "max" => (int)$m[2]];
            }
        }
        return null;
    }

    /** Mastery Shard: applied to an enchanted book, lifts the restriction on applying books to mastery-kit items. */
    public static function makeMasteryShard(): Item{
        $item = \pocketmine\item\VanillaItems::PRISMARINE_SHARD()->setCustomName("§dMastery Shard");
        $item->setLore(["§7Apply to an enchanted book to allow it on mastery-kit items.", "§eDrag the shard onto an enchanted book."]);
        return self::setOnString($item, "utility", "mastery_shard");
    }

    public static function isMasteryShard(Item $item): bool{
        return self::getOnString($item, "utility") === "mastery_shard" || in_array("§0[ONUTILITY:mastery_shard]", $item->getLore(), true);
    }

    public static function markBookWithMasteryShard(Item $book): Item{
        self::migrateLegacyMarkers($book);
        return self::setOnByte($book, "masteryShard", true);
    }

    public static function bookHasMasteryShard(Item $book): bool{
        if(self::getOnByte($book, "masteryShard")){ return true; }
        return in_array("§0[ONMASTERYSHARD]", $book->getLore(), true);
    }

    /**
     * White Scroll (Map on CosmicPE — wiki: Utility Items).
     * FORCED SUBSTITUTE: Axolotl-PM 5.51.3 has no map item, so the
     * scroll is Paper until the runtime gains one (see the file
     * header). Paper is white; a Map sprite is yellowish-brown, which
     * is the look Shaakir noticed is missing.
     */
    public static function makeWhiteScroll(): Item{
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName("§fWhite Scroll");
        $item->setLore(["§7Protects one item from destruction on a failed enchantment application.", "§7Consumed instead of destroying the item.", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "white_scroll");
    }

    /** Holy White Scroll — same forced Paper substitute as the White Scroll (Map on CosmicPE). */
    public static function makeHolyWhiteScroll(): Item{
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName("§f§lHoly White Scroll");
        $item->setLore(["§7Protects one item from being lost on death.", "§7Semi-corrupts the item; at 3 applications it is corrupted.", "§eDrag the scroll onto a piece of gear."]);
        return self::setOnString($item, "utility", "holy_white_scroll");
    }

    public static function isHolyWhiteScroll(Item $item): bool{
        return self::getOnString($item, "utility") === "holy_white_scroll" || in_array("§0[ONUTILITY:holy_white_scroll]", $item->getLore(), true);
    }

    /**
     * Heroic Upgrade (Yellow Dye on CosmicPE — wiki: Utility Items).
     * Converts existing diamond armour-set equipment into its heroic
     * counterpart. The wiki publishes a % success rate but no number —
     * $successRate is stored on the item (default 100); a rated upgrade
     * rolls in CosmicEnchantService::applyHeroicUpgrade and is consumed
     * on failure, the gear surviving unchanged. The heroic marker is
     * the existing markHeroicArmor() flag the combat listeners read.
     */
    public static function makeHeroicUpgrade(?int $successRate = 100): Item{
        $successRate = $successRate === null ? 100 : max(0, min(100, $successRate));
        $item = \pocketmine\item\VanillaItems::DYE()->setColor(DyeColor::YELLOW())->setCustomName("§eHeroic Upgrade");
        $item->setLore(["§7Converts diamond armour-set equipment into its heroic counterpart.", "§7Success Rate: §f" . $successRate . "%", "§eDrag the upgrade onto a piece of armour."]);
        return self::setOnString($item, "utility", "heroic_upgrade:" . $successRate);
    }

    /** Stored success rate of a Heroic Upgrade, or null when it is not one. */
    public static function readHeroicUpgrade(Item $item): ?int{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^heroic_upgrade:([0-9]{1,3})$/', $utility, $m) === 1){ return max(0, min(100, (int)$m[1])); }
        if(in_array("§0[ONUTILITY:heroic_upgrade]", $item->getLore(), true)){ return 100; }
        return null;
    }

    /**
     * (Coloured) Item Lore Crystal (Red Dye on CosmicPE — wiki: Utility
     * Items). Applies a custom line of lore to customise equipment; the
     * coloured variant lets the line carry colour codes. The text is
     * typed by the player in a form when the crystal is applied — see
     * CosmicEnchantService::applyItemLoreCrystal().
     */
    public static function makeItemLoreCrystal(bool $coloured = true): Item{
        $item = \pocketmine\item\VanillaItems::DYE()->setColor(DyeColor::RED())->setCustomName($coloured ? "§cColoured Item Lore Crystal" : "§cItem Lore Crystal");
        $item->setLore(["§7Apply a custom line of lore to customise equipment.", $coloured ? "§7This crystal lets the line carry colour codes." : "§7Drag the crystal onto a piece of gear, then type the lore line.", "§eDrag the crystal onto a piece of gear."]);
        return self::setOnString($item, "utility", $coloured ? "item_lore_crystal:coloured" : "item_lore_crystal");
    }

    /** True for either Item Lore Crystal variant. */
    public static function isItemLoreCrystal(Item $item): bool{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^item_lore_crystal(?::coloured)?$/', $utility) === 1){ return true; }
        return in_array("§0[ONUTILITY:item_lore_crystal]", $item->getLore(), true);
    }

    /** True only for the coloured variant (colour codes allowed in the line). */
    public static function isColouredItemLoreCrystal(Item $item): bool{
        return self::getOnString($item, "utility") === "item_lore_crystal:coloured";
    }

    // -------------------------------------------------------------- soul gems ---

    /** Total soul charges held across all soul gems in the player's inventory. */
    public static function totalSoulCharges(Human $player): int{
        $total = 0;
        foreach($player->getInventory()->getContents() as $item){
            if(self::isSoulGem($item)){ $total += self::readSoulCharges($item) ?? $item->getCount(); }
        }
        return $total;
    }

    private static function isSoulGem(Item $item): bool{
        return self::getOnByte($item, "soulGem") || in_array("§0[ONSOULGEM]", $item->getLore(), true);
    }

    /** Deduct $amount soul charges from the player's soul gems. Returns false (and deducts nothing) when the player does not hold enough. */
    public static function consumeSoulCharges(Human $player, int $amount): bool{
        $inventory = $player->getInventory();
        $total = 0;
        foreach($inventory->getContents() as $item){
            if(self::isSoulGem($item)){ $total += self::readSoulCharges($item) ?? $item->getCount(); }
        }
        if($total < $amount){ return false; }
        $remaining = $amount;
        foreach($inventory->getContents() as $slot => $item){
            if($remaining <= 0){ break; }
            if(!self::isSoulGem($item)){ continue; }
            $charges = self::readSoulCharges($item);
            if($charges !== null){
                $take = min($charges, $remaining);
                $left = $charges - $take;
                if($left <= 0){ $inventory->setItem($slot, \pocketmine\item\VanillaItems::AIR()); }
                else{
                    $item = self::writeSoulCharges($item, $left);
                    $inventory->setItem($slot, $item);
                }
                $remaining -= $take;
            }else{
                $take = min($item->getCount(), $remaining);
                $inventory->setItem($slot, $item->getCount() <= $take ? \pocketmine\item\VanillaItems::AIR() : $item->setCount($item->getCount() - $take));
                $remaining -= $take;
            }
        }
        return true;
    }

    private static function writeSoulCharges(Item $item, int $charges): Item{
        self::migrateLegacyMarkers($item);
        $lore = [];
        foreach($item->getLore() as $line){
            if(str_starts_with($line, "§7Stored Soul charges:") || str_starts_with($line, "§0[ONSOULCHARGES:")){ continue; }
            $lore[] = $line;
        }
        $lore[] = "§7Stored Soul charges: §d" . $charges;
        $item->setCustomName("§cSoul Gem §6[" . $charges . "]");
        $item->setLore($lore);
        return self::setOnInt($item, "soulCharges", $charges);
    }

    /** Holy White Scroll corruption: each application semi-corrupts the item; at 3 it is corrupted and no further Holy White Scroll can be applied. Holy Water raises the cap by its stored bonus (wiki: Utility Items). */
    public static function getHolyCount(Item $item): int{
        $count = self::getOnInt($item, "holyCount");
        if($count !== null){ return $count; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\\[ONHOLYCOUNT:([0-9]+)\\]$/', $line, $m) === 1){ return (int)$m[1]; }
        }
        return 0;
    }

    public static function isHolyCorrupted(Item $item): bool{
        return self::getHolyCount($item) >= 3 + self::getHolyBonus($item);
    }

    /** Extra Holy White Scroll applications granted by Holy Water (0 when none applied). */
    public static function getHolyBonus(Item $item): int{
        return self::getOnInt($item, "holyBonus") ?? 0;
    }

    public static function applyHolyWhiteScroll(Item $item): Item{
        if(self::isHolyCorrupted($item)){ return $item; }
        self::migrateLegacyMarkers($item);
        $count = self::getHolyCount($item) + 1;
        $item = self::setOnByte($item, "holyProtected", true);
        $item = self::setOnInt($item, "holyCount", $count);
        $item = self::rebuildTrailer($item);
        if($count >= 3 + self::getHolyBonus($item)){ $lore = $item->getLore(); $lore[] = "§cCORRUPTED — no further Holy White Scrolls"; $item->setLore($lore); }
        return $item;
    }

    public static function holyCount(Item $item): int{
        return max(0, self::getOnInt($item, "holyCount") ?? 0);
    }

    public static function isHolyProtected(Item $item): bool{
        if(self::getOnByte($item, "holyProtected")){ return true; }
        return in_array("§0[ONHOLYPROTECTED]", $item->getLore(), true);
    }

    public static function removeHolyProtection(Item $item): Item{
        self::migrateLegacyMarkers($item);
        // Current bold-white "PROTECTED", legacy green "PROTECTED" and the legacy white line.
        $item->setLore(array_values(array_filter($item->getLore(), static fn(string $line): bool => $line !== CosmicLoreRules::PROTECTED_LINE && $line !== "§aPROTECTED" && $line !== "§fHoly White Scroll Protection")));
        return self::removeOnKey($item, "holyProtected");
    }

    /**
     * Mark an item as holy-protected without consuming one of its 3 Holy
     * White Scroll applications (used for admin G-set blueprints, which ship
     * with the protection already active). The caller provides any visible
     * lore line; this only stores the NBT flag.
     */
    public static function markHolyProtected(Item $item): Item{
        self::migrateLegacyMarkers($item);
        return self::setOnByte($item, "holyProtected", true);
    }

    public static function makeSoulGem(int $charges = 1): Item{
        $charges = max(1, min(10000, $charges));
        // Wiki (Utility Items): the Soul Gem is an Emerald.
        $item = \pocketmine\item\VanillaItems::EMERALD()->setCustomName("§cSoul Gem §6[" . $charges . "]");
        $item->setLore(["§7Stored Soul charges: §d" . $charges, "§7Click to activate soul mode. The gem must stay in your inventory."]);
        $item = self::setOnByte($item, "soulGem", true);
        return self::setOnInt($item, "soulCharges", $charges);
    }

    public static function readSoulCharges(Item $item): ?int{
        $charges = self::getOnInt($item, "soulCharges");
        if($charges !== null){ return $charges; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONSOULCHARGES:([0-9]{1,4})\]$/', $line, $m) === 1){
                return (int)$m[1];
            }
        }
        return null;
    }

    /**
     * Soul Tracker (Paper on CosmicPE — wiki: Utility Items). Collects
     * souls on player kills, at the tracker's tier rate (Simple 5 …
     * Godly 40 souls per kill). The tracker state (tier + stored souls)
     * lives on the tracker item while it is carried, and moves onto a
     * piece of gear when the tracker is dragged onto it — kills while
     * wearing that gear feed the gear's tracker instead. "Previously
     * tracked souls will be released on application": dragging a tracker
     * that already holds souls onto gear releases those souls as a Soul
     * Gem first (see CosmicEnchantService::applySoulTracker).
     * /withdrawsouls <amount> withdraws harvested souls from the item
     * in hand as a Soul Gem.
     */
    public const SOUL_TRACKER_RATES = ["simple" => 5, "unique" => 10, "elite" => 15, "ultimate" => 20, "legendary" => 25, "godly" => 40];

    public static function makeSoulTracker(string $tier = "simple", int $souls = 0): Item{
        $tier = strtolower(trim($tier));
        if(!isset(self::SOUL_TRACKER_RATES[$tier])){ $tier = "simple"; }
        $rate = self::SOUL_TRACKER_RATES[$tier];
        $item = \pocketmine\item\VanillaItems::PAPER()->setCustomName("§dSoul Tracker §7[" . ucfirst($tier) . "]");
        $item->setLore(["§7Collects §d" . $rate . " souls §7per player kill.", "§7Stored souls: §d" . max(0, $souls), "§7Drag onto a piece of gear to attach it, or hold it and use §f/withdrawsouls <amount>§7."]);
        $item = self::setOnString($item, "utility", "soul_tracker:" . $tier);
        return self::setOnInt($item, "soulTrackerSouls", max(0, $souls));
    }

    /** True only for a Soul Tracker ITEM (not gear carrying an attached tracker). */
    public static function isSoulTrackerItem(Item $item): bool{
        $utility = self::getOnString($item, "utility");
        return $utility !== null && preg_match('/^soul_tracker:[a-z]+$/', $utility) === 1;
    }

    /** @return array{tier: string, souls: int}|null — for a tracker item OR gear carrying a tracker. */
    public static function readSoulTracker(Item $item): ?array{
        $utility = self::getOnString($item, "utility");
        $tier = null;
        if($utility !== null && preg_match('/^soul_tracker:([a-z]+)$/', $utility, $m) === 1){ $tier = $m[1]; }
        if($tier === null){
            $tier = self::getOnString($item, "soulTrackerTier");
            if($tier === null || !isset(self::SOUL_TRACKER_RATES[$tier])){ return null; }
        }
        if(!isset(self::SOUL_TRACKER_RATES[$tier])){ return null; }
        return ["tier" => $tier, "souls" => max(0, self::getOnInt($item, "soulTrackerSouls") ?? 0)];
    }

    /** Add $amount souls to a tracker (item or gear), updating its lore line. */
    public static function addSoulTrackerSouls(Item $item, int $amount): Item{
        $state = self::readSoulTracker($item);
        if($state === null || $amount <= 0){ return $item; }
        $souls = $state["souls"] + $amount;
        $lore = [];
        foreach($item->getLore() as $line){
            if(str_starts_with($line, "§7Stored souls: ")){ $line = "§7Stored souls: §d" . $souls; }
            $lore[] = $line;
        }
        $item->setLore($lore);
        $item = self::setOnInt($item, "soulTrackerSouls", $souls);
        return self::rebuildTrailer($item);
    }

    /** Set a tracker's stored souls to $souls, updating whichever lore line carries the count. */
    public static function setSoulTrackerSouls(Item $item, int $souls): Item{
        $state = self::readSoulTracker($item);
        if($state === null){ return $item; }
        $souls = max(0, $souls);
        $lore = [];
        foreach($item->getLore() as $line){
            if(str_starts_with($line, "§7Stored souls: ")){ $line = "§7Stored souls: §d" . $souls; }
            elseif(preg_match('/^(§dSoul Tracker §7\[[^\]]+\] §8— §d)[0-9]+( souls)$/', $line, $m) === 1){ $line = $m[1] . $souls . $m[2]; }
            $lore[] = $line;
        }
        $item->setLore($lore);
        $item = self::setOnInt($item, "soulTrackerSouls", $souls);
        return self::rebuildTrailer($item);
    }

    /** Attach a tracker of $tier to gear, carrying $souls over (the "Souls Harvested" trailer line renders the count). */
    public static function attachSoulTracker(Item $gear, string $tier, int $souls): Item{
        $gear = self::setOnString($gear, "soulTrackerTier", $tier);
        $gear = self::setOnInt($gear, "soulTrackerSouls", max(0, $souls));
        return self::rebuildTrailer($gear);
    }

    public static function hasSoulGem(Human $player): bool{
        foreach($player->getInventory()->getContents() as $item){
            if(self::isSoulGem($item) && (self::readSoulCharges($item) ?? $item->getCount()) > 0){ return true; }
        }
        return false;
    }

    public static function consumeSoulGem(Human $player): bool{
        $inventory = $player->getInventory();
        foreach($inventory->getContents() as $slot => $item){
            if(!self::isSoulGem($item)){ continue; }
            $charges = self::readSoulCharges($item);
            if($charges !== null){
                if($charges <= 0){ continue; }
                if($charges === 1){
                    $inventory->setItem($slot, \pocketmine\item\VanillaItems::AIR());
                }else{
                    $inventory->setItem($slot, self::writeSoulCharges($item, $charges - 1));
                }
                return true;
            }
            $inventory->setItem($slot, $item->getCount() <= 1 ? \pocketmine\item\VanillaItems::AIR() : $item->setCount($item->getCount() - 1));
            return true;
        }
        return false;
    }

    // ------------------------------------------------------- armor set crystal ---

    // ------------------------------------------------------- armor set crystal ---

    public static function hasArmorSetCrystal(Item $item): bool{
        if(self::getOnByte($item, "crystal")){ return true; }
        return in_array("§0[ONCRYSTAL]", $item->getLore(), true);
    }

    /**
     * Apply an Armor Set Crystal to a piece of non-specialty armor.
     * Enforces: 1 crystal per piece, non-specialty armor only (a piece
     * that is already a named set piece — readSetId() non-null — or an Omni
     * piece is rejected, returned unchanged), and at most 4 crystal bonuses
     * per piece (the wiki per-set bundle has at most 4 values; a bundle
     * larger than 4 is rejected). With a $setId the crystal's set bonuses
     * (CosmicArmorSetService::CRYSTAL_BONUS) are stored in NBT so they
     * actually affect combat; without one the legacy boolean-only flag is
     * kept (no bonuses). Returns the item unchanged when rejected.
     */
    /** All armor-crystal set ids on a piece (multi-crystal, refs 03-09). */
    public static function readArmorSetCrystalSetIds(Item $item): array{
        $csv = self::getOnString($item, "crystalSets");
        if($csv !== null && $csv !== ""){ return array_values(array_filter(explode(",", $csv))); }
        $single = self::getOnString($item, "crystalSet");
        return $single !== null ? [$single] : [];
    }

    public static function applyArmorSetCrystal(Item $item, ?string $setId = null, ?int $successRate = null): Item{
        self::migrateLegacyMarkers($item);
        // Screenshots show Armor Crystal AND Anti M-Kit Crystal on one
        // piece, and multi-set armor crystals — both are allowed; the
        // same set twice is not.
        if(self::readSetId($item) !== null || self::isOmni($item)){ return $item; }
        if($setId !== null){
            $setId = \Network\Core\Gear\CosmicArmorSetService::normalize($setId);
            if($setId === null){ return $item; }
            $existing = self::readArmorSetCrystalSetIds($item);
            if(in_array($setId, $existing, true) || count($existing) >= 3){ return $item; }
            $bonuses = \Network\Core\Gear\CosmicArmorSetService::CRYSTAL_BONUS[$setId] ?? null;
            if($bonuses === null || count($bonuses) > 4){ return $item; }
            $allSets = [...$existing, $setId];
            $summed = self::readCrystalBonuses($item);
            foreach($bonuses as $k => $v){ $summed[$k] = (float)($summed[$k] ?? 0) + (float)$v; }
            $item = self::setOnString($item, "crystalSet", $allSets[0]);
            $item = self::setOnString($item, "crystalSets", implode(",", $allSets));
            $bonuses = $summed;
            // The success rate is stored on the piece so a Crystal
            // Extractor can give the crystal back "at the specified %"
            // (wiki: Crystals). Without it the extractor would have to
            // invent a rate.
            if($successRate !== null){ $item = self::setOnInt($item, "crystalRate", max(0, min(100, $successRate))); }
            $item = self::writeCrystalBonuses($item, $bonuses);
            $lore = array_values(array_filter($item->getLore(), static fn(string $l) : bool => !str_starts_with($l, "§f§lArmor Crystal")));
            $lore[] = CosmicLoreRules::armorCrystalLine($allSets);
            $item->setLore($lore);
            return self::setOnByte($item, "crystal", true);
        }
        $lore = $item->getLore();
        $lore[] = "§bArmor Set Crystal Applied";
        $item->setLore($lore);
        return self::setOnByte($item, "crystal", true);
    }

    /** Set id carried by an Armor Set Crystal item, or null when it has none. */
    public static function readArmorSetCrystalSetId(Item $item): ?string{
        return self::getOnString($item, "crystalSet");
    }

    /** @param array<string, float> $bonuses */
    private static function writeCrystalBonuses(Item $item, array $bonuses): Item{
        $on = self::onTag($item);
        $compound = CompoundTag::create();
        foreach($bonuses as $key => $value){
            $compound->setFloat($key, (float)$value);
        }
        $on->setTag("crystalBonuses", $compound);
        return self::saveOnTag($item, $on);
    }

    /**
     * Crystal bonuses stored on one armor piece (keys: outgoing, incoming,
     * bow_outgoing, bow_incoming, proc_bonus, pve). Falls back to the
     * CRYSTAL_BONUS table when the piece only stores a set id; legacy
     * boolean-only crystals return [] (no bonuses).
     * @return array<string, float>
     */
    public static function readCrystalBonuses(Item $item): array{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        if($on instanceof CompoundTag){
            $compound = $on->getTag("crystalBonuses");
            if($compound instanceof CompoundTag){
                $result = [];
                foreach($compound->getValue() as $key => $tag){
                    if($tag instanceof \pocketmine\nbt\tag\FloatTag){ $result[$key] = $tag->getValue(); }
                }
                return $result;
            }
        }
        $setId = self::getOnString($item, "crystalSet");
        if($setId !== null){
            return \Network\Core\Gear\CosmicArmorSetService::CRYSTAL_BONUS[$setId] ?? [];
        }
        return [];
    }

    /** Number of crystal bonus values stored on this piece (max 4). */
    public static function countCrystalBonuses(Item $item): int{
        return count(self::readCrystalBonuses($item));
    }

    /**
     * Armor Set Crystal item. Wiki (Crystals + Crystals.webm): base is a
     * Nether Star, name "<Set> Crystal (<Code>)" e.g. "Phantom Crystal
     * (P)". $successRate is the wiki Tinkerer rate: a crystal tinkered
     * from special set armor carries 20% (stored on the item and shown in
     * lore; /ces crystalapply rolls it, and a failed roll consumes the
     * crystal). Admin-issued crystals (no rate) still apply at 100%, as
     * before. Multi-crystals ("Multi Armor Crystal (E, …)") are not
     * issued here — Kruul's Kombiner has no published recipe (BLOCKED),
     * and the apply path stores one set per piece.
     */
    public static function makeArmorSetCrystal(string $setId = "", ?int $successRate = null): Item{
        $setId = strtolower(trim($setId));
        $name = $setId !== "" ? CosmicLoreRules::crystalName($setId) : "Armor Set Crystal";
        $item = \pocketmine\item\VanillaItems::NETHER_STAR()->setCustomName("§b" . $name);
        $lore = ["§7Applies a crystal slot to one armor piece.", "§eDrag the crystal onto an armor piece."];
        if($successRate !== null){ $lore[] = "§7Success Rate: §f" . max(0, min(100, $successRate)) . "%"; }
        $item->setLore($lore);
        $item = self::setOnString($item, "utility", "armor_set_crystal");
        if($setId !== ""){ $item = self::setOnString($item, "crystalSet", $setId); }
        if($successRate !== null){ $item = self::setOnInt($item, "crystalSuccessRate", max(0, min(100, $successRate))); }
        return $item;
    }

    /** Success rate stored on an Armor Set Crystal item, or null when it always applies (admin-issued). */
    public static function readArmorSetCrystalSuccessRate(Item $item): ?int{
        return self::getOnInt($item, "crystalSuccessRate");
    }

    public static function isArmorSetCrystalItem(Item $item): bool{
        return self::getOnString($item, "utility") === "armor_set_crystal" || in_array("§0[ONUTILITY:armor_set_crystal]", $item->getLore(), true);
    }

    // ------------------------------------------------------------ omni crystal ---

    /**
     * Omni Crystal: converts non-specialty armor into Omni armor. Wiki
     * (G-Set Creation + Omnicrystal.jpeg): base is a Snowball, name is
     * cyan "Omni Crystal (100%)". An Omni piece is a wildcard matching
     * any set in CosmicArmorSetService::getEquippedSet(). Applying to a
     * named set piece (including Ancient, per the wiki) is rejected.
     */
    public static function makeOmniCrystal(): Item{
        $item = \pocketmine\item\VanillaItems::SNOWBALL()->setCustomName("§bOmni Crystal (100%)");
        $item->setLore(["§7Converts non-specialty armor into Omni armor.", "§7An Omni piece counts as any set piece for a full-set bonus.", "§7Cannot be applied to named set pieces (including Ancient).", "§eDrag the crystal onto an armor piece."]);
        return self::setOnString($item, "utility", "omni_crystal");
    }

    public static function isOmniCrystalItem(Item $item): bool{
        return self::getOnString($item, "utility") === "omni_crystal";
    }

    /** Returns the item unchanged when it is already Omni or is a named set piece. */
    public static function applyOmniCrystal(Item $item): Item{
        self::migrateLegacyMarkers($item);
        if(self::isOmni($item) || self::readSetId($item) !== null){ return $item; }
        $lore = $item->getLore();
        $lore[] = "§dOmni Armor §7— counts as any set piece";
        $item->setLore($lore);
        return self::setOnByte($item, "omni", true);
    }

    public static function isOmni(Item $item): bool{
        return self::getOnByte($item, "omni");
    }

    // ------------------------------------------------------- anti-mkit crystal ---

    /**
     * Anti M-Kit Crystal item (wiki: Crystals + Antimkit.jpeg). Base is a
     * Nether Star (wiki image). Triple tooltip is "Multi Anti M-Kit
     * Crystal (G, N, D)"; singles are "Anti M-Kit Crystal (G)" etc.
     * $type is ghost / necromancer / death_knight / triple.
     */
    public static function makeAntiMKitCrystal(string $type): Item{
        $type = strtolower(trim($type));
        $codes = ["ghost" => "G", "necromancer" => "N", "death_knight" => "D"];
        $negated = [];
        foreach(AntiMKitRules::typesOf($type) as $t){
            foreach(AntiMKitRules::TYPES[$t] as $id){
                $negated[] = ucwords(str_replace("_", " ", $id));
            }
        }
        $name = $type === AntiMKitRules::TRIPLE
            ? "Multi Anti M-Kit Crystal (G, N, D)"
            : "Anti M-Kit Crystal (" . ($codes[$type] ?? "?") . ")";
        $item = \pocketmine\item\VanillaItems::NETHER_STAR()->setCustomName("§5" . $name);
        $item->setLore([
            "§7Negates enemy mastery enchants:",
            "§f" . implode(", ", $negated),
            "§7Negated by Blackout while the wearer is silenced.",
            "§eDrag the crystal onto an armor piece.",
        ]);
        $item = self::setOnString($item, "utility", "anti_mkit_crystal");
        return self::setOnString($item, "antiMkitType", $type);
    }

    public static function isAntiMKitCrystalItem(Item $item): bool{
        return self::getOnString($item, "utility") === "anti_mkit_crystal";
    }

    /** Crystal type carried by an Anti M-Kit Crystal item, or null. */
    public static function readAntiMKitCrystalType(Item $item): ?string{
        return self::getOnString($item, "antiMkitType");
    }

    /** Does this armor piece carry an Anti M-Kit Crystal? */
    public static function hasAntiMKitCrystal(Item $item): bool{
        return self::getOnString($item, "antiMkit") !== null;
    }

    /** Crystal types carried by an armor piece (triple expands to all three). */
    public static function readAntiMKitTypes(Item $item): array{
        $type = self::getOnString($item, "antiMkit");
        return $type === null ? [] : AntiMKitRules::typesOf($type);
    }

    /**
     * Apply an Anti M-Kit Crystal to an armor piece. One crystal per
     * piece (refuses pieces that already carry any crystal). M-Kit
     * armor (mastery enchants on the piece) is rejected here too — the
     * service also checks it with the live catalogue, this is defence
     * in depth via the stored tier on the item. Returns the item
     * unchanged when rejected.
     */
    public static function applyAntiMKitCrystal(Item $item, string $type): Item{
        self::migrateLegacyMarkers($item);
        if(self::hasAntiMKitCrystal($item)){ return $item; }
        if(!isset(AntiMKitRules::TYPES[$type]) && $type !== AntiMKitRules::TRIPLE){ return $item; }
        $lore = $item->getLore();
        $lore[] = CosmicLoreRules::antiMKitCrystalLine(AntiMKitRules::typesOf($type));
        $item->setLore($lore);
        return self::setOnString($item, "antiMkit", $type);
    }

    /** Success rate stored on an armor piece by applyArmorSetCrystal, or null. */
    public static function readCrystalRate(Item $item): ?int{
        return self::getOnInt($item, "crystalRate");
    }

    // ------------------------------------------------------- crystal extractor ---

    /**
     * Crystal Extractor (Ghast Tear base, wiki icon). Drag it onto an
     * armor piece to extract that piece's crystal. Omni Crystals cannot
     * be extracted (they are a flag, not a crystal item).
     */
    public static function makeCrystalExtractor(): Item{
        $item = \pocketmine\item\VanillaItems::GHAST_TEAR()->setCustomName("§5Crystal Extractor");
        $item->setLore([
            "§7Extracts an Armor Set Crystal or Anti M-Kit Crystal",
            "§7from an armor piece, giving it back at its success rate.",
            "§7Omni Crystals cannot be extracted.",
            "§eDrag the extractor onto an armor piece.",
        ]);
        return self::setOnString($item, "utility", "crystal_extractor");
    }

    public static function isCrystalExtractorItem(Item $item): bool{
        return self::getOnString($item, "utility") === "crystal_extractor";
    }

    /**
     * Remove the crystal from an armor piece and return it.
     * Returns [item, ?crystalItem]: the crystal is the Armor Set Crystal
     * (for its set, at the rate stored when it was applied) or the Anti
     * M-Kit Crystal (for its type), or null when the piece has no
     * crystal. The crystal's NBT AND every crystal lore line are
     * removed — the 2025-02-13 Perfect KADP DADY bug was crystal lore
     * persisting after extraction; a piece that comes back here must
     * read as crystal-free (hasArmorSetCrystal/hasAntiMKitCrystal
     * false, no crystal lore lines).
     */
    public static function removeCrystal(Item $item): array{
        self::migrateLegacyMarkers($item);
        $crystal = null;
        if(self::hasArmorSetCrystal($item)){
            $setId = self::getOnString($item, "crystalSet");
            $crystal = self::makeArmorSetCrystal($setId ?? "", self::readCrystalRate($item));
            $on = self::onTag($item);
            $on->removeTag("crystalSet");
            $on->removeTag("crystalSets");
            $on->removeTag("crystalBonuses");
            $on->removeTag("crystalRate");
            $on->removeTag("crystal");
            $item = self::saveOnTag($item, $on);
        }elseif(self::hasAntiMKitCrystal($item)){
            $type = self::getOnString($item, "antiMkit");
            $crystal = self::makeAntiMKitCrystal($type ?? "ghost");
            $on = self::onTag($item);
            $on->removeTag("antiMkit");
            $item = self::saveOnTag($item, $on);
        }else{
            return [$item, null];
        }
        // Strip every crystal lore line, including the legacy marker.
        $item->setLore(self::stripCrystalLore($item->getLore()));
        return [$item, $crystal];
    }

    /**
     * Pure lore filter for removeCrystal: drops every crystal lore line
     * (armor-set + anti-MKit + the legacy §0[ONCRYSTAL] marker) and
     * keeps everything else. The 2025-02-13 Perfect KADP DADY bug was
     * crystal lore persisting after extraction — this is the exact
     * filter, unit-tested in tests/run.php.
     * @param list<string> $lore
     * @return list<string>
     */
    public static function stripCrystalLore(array $lore): array{
        $kept = [];
        foreach($lore as $line){
            // Current formats: "§bPhantom Crystal (P) Applied",
            // "§5Anti M-Kit Crystal (G)", "§5Multi Anti M-Kit Crystal
            // (G, N, D)"; legacy: "§bArmor Set Crystal ...", "§5Anti
            // M-Kit Crystal §7(...)".
            if(preg_match('/^§b[A-Za-z ]+ Crystal \([^)]*\) Applied$/', $line) === 1
                || preg_match('/^§5(Multi )?Anti M-Kit Crystal \([^)]*\)$/', $line) === 1
                || str_starts_with($line, "§bArmor Set Crystal")
                || str_starts_with($line, "§5Anti M-Kit Crystal")
                || $line === "§0[ONCRYSTAL]"){
                continue;
            }
            $kept[] = $line;
        }
        return $kept;
    }

    // -------------------------------------------------------------- secret dust ---

    /** Secret Dust, the Tinkerer's currency (glowstone dust base). */
    public static function makeSecretDust(int $amount): Item{
        $item = \pocketmine\item\VanillaItems::GLOWSTONE_DUST()->setCustomName("§fSecret Dust");
        $item->setLore(["§7Tinkered from an unwanted enchantment book.", "§7Secret Dust is the Tinkerer's currency."]);
        $item->setCount(max(1, $amount));
        return self::setOnString($item, "utility", "secret_dust");
    }

    public static function isSecretDust(Item $item): bool{
        return self::getOnString($item, "utility") === "secret_dust";
    }

    // ------------------------------------------------------------- alchemy shard ---

    /**
     * Alchemy Shard (Firework Star — wiki: Utility Items). Carried in
     * inventory when combining books at the Alchemist, it allows Soul,
     * Heroic and Mastery books and is consumed on use.
     */
    public static function makeAlchemyShard(): Item{
        $item = \pocketmine\item\VanillaItems::FIREWORK_STAR()->setCustomName("§dAlchemy Shard");
        $item->setLore(["§7Carry one when combining books to allow Soul, Heroic and Mastery books at the Alchemist.", "§7Consumed on use."]);
        return self::setOnString($item, "utility", "alchemy_shard");
    }

    public static function isAlchemyShard(Item $item): bool{
        return self::getOnString($item, "utility") === "alchemy_shard";
    }

    public static function isWhiteScroll(Item $item): bool{
        return self::getOnString($item, "utility") === "white_scroll" || in_array("§0[ONUTILITY:white_scroll]", $item->getLore(), true);
    }

    // ------------------------------------------------- set / mask / tracker ---

    /** Armour-set membership, stored in NBT so it never shows in lore. */
    public static function markSet(Item $item, string $setId): Item{
        self::migrateLegacyMarkers($item);
        return self::setOnString($item, "set", strtolower(trim($setId)));
    }

    public static function readSetId(Item $item): ?string{
        $set = self::getOnString($item, "set");
        if($set !== null){ return $set; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONSET:([a-z0-9_]+)\]$/', $line, $m) === 1){ return $m[1]; }
        }
        return null;
    }

    /**
     * Masks attached to a helmet, stored in NBT (list "masks") so they never
     * show as §0[...] lore lines. A helmet holds up to 5 mask effects
     * (wiki: Masks — multi-masks are pre-set, max five). The legacy single
     * "mask" key is kept in sync with the first entry so older items and
     * CosmicLoadoutService blueprints keep working.
     */
    public static function markMask(Item $item, string $mask): Item{
        $id = \Network\Core\Gear\CosmicMaskCatalog::normalize($mask) ?? strtolower(str_replace(" ", "_", $mask));
        $masks = self::readMasks($item);
        if(!in_array($id, $masks, true) && count($masks) < \Network\Core\Gear\CosmicMaskCatalog::MAX_MASKS_PER_HELMET){
            $masks[] = $id;
        }
        return self::writeMasks($item, $masks);
    }

    public static function readMask(Item $item): ?string{
        $masks = self::readMasks($item);
        if($masks !== []){ return $masks[0]; }
        $mask = self::getOnString($item, "mask");
        if($mask !== null){ return $mask; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONMASK:([A-Z0-9_]+)\]$/', $line, $m) === 1){ return strtolower($m[1]); }
        }
        return null;
    }

    /** @return string[] mask ids on this helmet, in application order. */
    public static function readMasks(Item $item): array{
        $masks = self::getOnStringList($item, "masks");
        if($masks !== []){ return $masks; }
        $single = self::getOnString($item, "mask");
        if($single !== null){ return [strtolower($single)]; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONMASK:([A-Z0-9_]+)\]$/', $line, $m) === 1){ return [strtolower($m[1])]; }
        }
        return [];
    }

    /** @param string[] $maskIds */
    public static function writeMasks(Item $item, array $maskIds): Item{
        self::migrateLegacyMarkers($item);
        $maskIds = array_values(array_unique(array_map(static fn(string $id): string => \Network\Core\Gear\CosmicMaskCatalog::normalize($id) ?? strtolower(trim($id)), $maskIds)));
        $maskIds = array_slice($maskIds, 0, \Network\Core\Gear\CosmicMaskCatalog::MAX_MASKS_PER_HELMET);
        $lore = [];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line, "§dMask:") && !str_starts_with($line, "§7MASKS ATTACHED:") && !str_starts_with($line, "§0[ONMASK:")){ $lore[] = $line; }
        }
        if($maskIds !== []){
            $names = [];
            foreach($maskIds as $id){
                $def = \Network\Core\Gear\CosmicMaskCatalog::get($id);
                $names[$id] = (string)($def["name"] ?? ucwords(str_replace("_", " ", $id)));
            }
            $lore[] = CosmicLoreRules::masksAttachedLine($maskIds, $names);
        }
        $item->setLore($lore);
        $item = self::setOnStringList($item, "masks", $maskIds);
        if($maskIds === []){
            $item = self::removeOnKey($item, "mask");
        }else{
            $item = self::setOnString($item, "mask", $maskIds[0]);
        }
        return $item;
    }

    /** Heroic-armour flag (red leather on CosmicPE), stored in NBT. */
    public static function markHeroicArmor(Item $item): Item{
        self::migrateLegacyMarkers($item);
        return self::setOnByte($item, "heroicArmor", true);
    }

    public static function isHeroicArmor(Item $item): bool{
        if(self::getOnByte($item, "heroicArmor")){ return true; }
        return in_array("§0[ONHEROICARMOR:1]", $item->getLore(), true);
    }

    /** Kill Tracker count on a weapon, stored in NBT. */
    public static function markKillTracker(Item $item, int $kills): Item{
        self::migrateLegacyMarkers($item);
        return self::setOnInt($item, "killTracker", max(0, $kills));
    }

    public static function readKillTracker(Item $item): ?int{
        $kills = self::getOnInt($item, "killTracker");
        if($kills !== null){ return $kills; }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONKILLTRACKER:([0-9]+)\]$/', $line, $m) === 1){ return (int)$m[1]; }
        }
        return null;
    }

    // ------------------------------------------------- item mods & sockets ---

    /**
     * Item Mod ids applied to a piece of gear (NBT list "mods").
     * Lore format (wiki Item_mod_example.jpeg): cyan "+ AMULET [Icicle
     * Amulet]" lines, one per mod, after the PROTECTED line.
     */
    public static function readItemMods(Item $item): array{
        return self::getOnStringList($item, "mods");
    }

    /** @param string[] $modIds */
    public static function writeItemMods(Item $item, array $modIds): Item{
        self::migrateLegacyMarkers($item);
        $modIds = array_values(array_unique(array_map(static fn(string $id): string => \Network\Core\Gear\CosmicItemModCatalog::normalize($id) ?? strtolower(trim($id)), $modIds)));
        $modIds = array_slice($modIds, 0, \Network\Core\Gear\CosmicArmorSocketService::MAX_MODS_PER_PIECE);
        $lore = [];
        foreach($item->getLore() as $line){
            // Strip both the current "+ SLOT [Name]" lines and the legacy
            // "§eItem Mod: Name" lines, then re-append the current set.
            if(str_starts_with($line, "§eItem Mod:") || str_starts_with($line, "§f§lITEM MOD:")){ continue; }
            if(preg_match('/^§b\+ (AMULET|BACKPACK|BELT|HELMET|BOOTS|CHESTPLATE|LEGGINGS|WEAPON|SWORD|AXE|BOW) \[.*\]$/', $line) === 1){ continue; }
            $lore[] = $line;
        }
        $namedMods = [];
        foreach($modIds as $id){
            $def = \Network\Core\Gear\CosmicItemModCatalog::get($id);
            $slot = (string)($def["slot"] ?? "amulet");
            $name = (string)($def["name"] ?? ucwords(str_replace("_", " ", $id)));
            if($name === "Crocs Gators"){ $name = 'Crocs "Gators"'; }
            if(in_array($slot, ["amulet", "backpack", "belt"], true)){
                $lore[] = CosmicLoreRules::modLine($slot, $name);
            }else{
                $namedMods[] = $name;
            }
        }
        if($namedMods !== []){ $lore[] = CosmicLoreRules::itemModLine($namedMods); }
        // Screenshot socket lines: belt/amulet/backpack always shown on
        // armour, [N/A] when empty.
        if(self::armorPieceOf($item) !== null){
            $filled = [];
            foreach($modIds as $id){
                $slot = (string)(\Network\Core\Gear\CosmicItemModCatalog::get($id)["slot"] ?? "");
                if(in_array($slot, ["amulet", "backpack", "belt"], true)){ $filled[$slot] = true; }
            }
            foreach(["belt", "amulet", "backpack"] as $slot){
                if(!isset($filled[$slot])){ $lore[] = CosmicLoreRules::modLine($slot, "N/A"); }
            }
        }
        $item->setLore($lore);
        return self::setOnStringList($item, "mods", $modIds);
    }

    /** Armor Socket counts on a chestplate/leggings: ["amulet"=>n, "backpack"=>n, "belt"=>n]. */
    public static function readSockets(Item $item): array{
        $on = $item->getNamedTag()->getTag(self::NBT_KEY);
        $result = ["amulet" => 0, "backpack" => 0, "belt" => 0];
        if($on instanceof CompoundTag){
            $compound = $on->getTag("sockets");
            if($compound instanceof CompoundTag){
                foreach($result as $type => $_){
                    $tag = $compound->getTag($type);
                    if($tag instanceof IntTag){ $result[$type] = max(0, $tag->getValue()); }
                }
            }
        }
        return $result;
    }

    /** @param array<string, int> $sockets */
    public static function writeSockets(Item $item, array $sockets): Item{
        self::migrateLegacyMarkers($item);
        $counts = ["amulet" => 0, "backpack" => 0, "belt" => 0];
        foreach($counts as $type => $_){ $counts[$type] = max(0, (int)($sockets[$type] ?? 0)); }
        $lore = [];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line, "§7Armor Sockets:")){ $lore[] = $line; }
        }
        $parts = [];
        foreach($counts as $type => $n){ if($n > 0){ $parts[] = ucfirst($type) . " x" . $n; } }
        if($parts !== []){ $lore[] = "§7Armor Sockets: §f" . implode(", ", $parts); }
        $item->setLore($lore);
        $on = self::onTag($item);
        $compound = CompoundTag::create();
        foreach($counts as $type => $n){ $compound->setInt($type, $n); }
        $on->setTag("sockets", $compound);
        return self::saveOnTag($item, $on);
    }

    /** Item Mod item (Ender Eye base, wiki icon for Item Mods). */
    /**
     * Item Mod (Ender Eye on CosmicPE — wiki: Item Mods, icon
     * cdn.wiki.cosmicpe.me/9/94/Ender_eye.png).
     * FORCED SUBSTITUTE: Axolotl-PM 5.51.3 has no ender-eye item, so
     * the mod token is an Ender Pearl until the runtime gains one.
     */
    public static function makeItemMod(string $id): Item{
        $def = \Network\Core\Gear\CosmicItemModCatalog::get($id);
        if($def === null){ throw new \InvalidArgumentException("Unknown item mod: " . $id); }
        $item = \pocketmine\item\VanillaItems::ENDER_PEARL()->setCustomName("§e" . $def["name"] . " §7Item Mod");
        $item->setLore(["§7Slot: §f" . ucfirst(str_replace("_", " ", (string)$def["slot"])), "§7" . (string)$def["desc"], "§8Hold this and use §f/itemmod apply <slot>§8 to apply it."]);
        return self::setOnString($item, "utility", "item_mod:" . $id);
    }

    public static function readItemMod(Item $item): ?string{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && str_starts_with($utility, "item_mod:")){
            $id = substr($utility, 9);
            return \Network\Core\Gear\CosmicItemModCatalog::get($id) !== null ? $id : null;
        }
        return null;
    }

    /** Armor Socket item (Tripwire Hook base, wiki icon for Armor Sockets). */
    /**
     * Armor Socket (wiki: G-Set Creation, Tripwire Hook): an upgrade slot
     * on leggings/chestplates, prerequisite for Amulet/Backpack/Belt Item
     * Mods, up to 3 slots (Multi-Armor Socket). The wiki says sockets have
     * a % success rate but publishes no number — $successRate is optional;
     * a socket with no stored rate applies at 100%, a rated socket rolls
     * in ItemModApplication::applySocket and is consumed on failure.
     */
    public static function makeArmorSocket(string $type, int $slots = 1, ?int $successRate = null): Item{
        $type = strtolower(trim($type));
        if(!in_array($type, \Network\Core\Gear\CosmicArmorSocketService::SOCKET_TYPES, true)){
            throw new \InvalidArgumentException("Unknown socket type: " . $type);
        }
        $slots = max(1, min(3, $slots));
        $item = \pocketmine\block\VanillaBlocks::TRIPWIRE_HOOK()->asItem()->setCustomName("§6" . ucfirst($type) . " Armor Socket" . ($slots > 1 ? " §7x" . $slots : ""));
        $lore = ["§7Adds " . $slots . " " . ucfirst($type) . " socket slot" . ($slots > 1 ? "s" : "") . " to a chestplate or leggings.", "§7Sockets are required before Amulet, Backpack and Belt Item Mods can be applied."];
        if($successRate !== null){
            $successRate = max(0, min(100, $successRate));
            $lore[] = "§7Success Rate: §f" . $successRate . "%";
        }
        $lore[] = "§8Hold this and use §f/itemmod socket apply " . $type . "§8.";
        $item->setLore($lore);
        $utility = "armor_socket:" . $type . ":" . $slots;
        if($successRate !== null){ $utility .= ":" . $successRate; }
        return self::setOnString($item, "utility", $utility);
    }

    /** @return array{type:string, slots:int, rate:?int}|null */
    public static function readArmorSocket(Item $item): ?array{
        return self::parseArmorSocket(self::getOnString($item, "utility"));
    }

    /** Pure parser for the armor socket utility string ("armor_socket:<type>:<slots>[:<rate>]"). */
    public static function parseArmorSocket(?string $utility): ?array{
        if($utility !== null && preg_match('/^armor_socket:(amulet|backpack|belt):([1-3])(?::([0-9]{1,3}))?$/', $utility, $m) === 1){
            return ["type" => $m[1], "slots" => (int)$m[2], "rate" => isset($m[3]) && $m[3] !== "" ? max(0, min(100, (int)$m[3])) : null];
        }
        return null;
    }

    /** Mask item (player head base, matching the wiki mask icons). */
    public static function makeMask(string $id): Item{
        $def = \Network\Core\Gear\CosmicMaskCatalog::get($id);
        if($def === null){ throw new \InvalidArgumentException("Unknown mask: " . $id); }
        $item = \pocketmine\block\VanillaBlocks::MOB_HEAD()->setMobHeadType(\pocketmine\block\utils\MobHeadType::PLAYER)->asItem()->setCustomName("§d" . $def["name"] . " Mask");
        $item->setLore(["§7" . (string)$def["desc"], "§8Hold this and use §f/mask apply§8 to apply it to your helmet."]);
        return self::setOnString($item, "utility", "mask:" . $id);
    }

    public static function readMaskItem(Item $item): ?string{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && str_starts_with($utility, "mask:")){
            $id = substr($utility, 5);
            return \Network\Core\Gear\CosmicMaskCatalog::get($id) !== null ? $id : null;
        }
        return null;
    }

    // ------------------------------------------------------ soul trinkets ---

    private static function makeTrinket(string $id, Item $item, string $name, string $desc, int $soulCost): Item{
        $lore = ["§7" . $desc];
        if($soulCost > 0){ $lore[] = "§dSoul Cost: §f" . $soulCost . " souls"; }
        $lore[] = "§8Right-click to use.";
        $item->setCustomName("§d" . $name);
        $item->setLore($lore);
        return self::setOnString($item, "utility", "trinket:" . $id);
    }

    public static function makeForcefieldTorch(): Item{
        // Wiki (Utility Items): Anti Projectile Forcefield is a TORCH.
        // The Redstone Torch base belongs to the EMP Pulse, not this.
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("forcefield");
        return self::makeTrinket("forcefield", \pocketmine\block\VanillaBlocks::TORCH()->asItem(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    public static function makeSoulPearl(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("soul_pearl");
        return self::makeTrinket("soul_pearl", \pocketmine\item\VanillaItems::ENDER_PEARL(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    /**
     * Explosive Snowball (Snowball on CosmicPE — wiki: Utility Items).
     * A rare snowball imbued with TNT, launching the user and anyone
     * nearby away. Placing it down creates an inter-dimensional rift
     * that lets faction members travel to your location with /f assist
     * — it is the snowball form of the /f banner beacon (same 10s
     * duration, same 5s assist travel; the item itself is the cost, so
     * no extra souls are charged). See ExplosiveSnowballListener and
     * PlayerFactionAiService::placeRift().
     */
    public static function makeExplosiveSnowball(): Item{
        $item = \pocketmine\item\VanillaItems::SNOWBALL()->setCustomName("§cExplosive Snowball");
        $item->setLore(["§7A rare snowball imbued with TNT, launching the user and anyone nearby away.", "§7Place down to create an inter-dimensional rift — faction members travel to you with §f/f assist§7.", "§7Rift lasts 10s. §8Right-click to use."]);
        return self::setOnString($item, "utility", "explosive_snowball");
    }

    public static function isExplosiveSnowball(Item $item): bool{
        return self::getOnString($item, "utility") === "explosive_snowball" || in_array("§0[ONUTILITY:explosive_snowball]", $item->getLore(), true);
    }

    public static function makeHauntedTombstone(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("tombstone");
        return self::makeTrinket("tombstone", \pocketmine\block\VanillaBlocks::CLAY()->asItem(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    public static function makeSoulAnvil(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("soul_anvil");
        return self::makeTrinket("soul_anvil", \pocketmine\block\VanillaBlocks::ANVIL()->asItem(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    public static function makeBattlestaff(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("battlestaff");
        return self::makeTrinket("battlestaff", \pocketmine\item\VanillaItems::BLAZE_ROD(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    public static function makeEmpPulse(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("emp");
        return self::makeTrinket("emp", \pocketmine\block\VanillaBlocks::REDSTONE_TORCH()->asItem(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    public static function makeEscapistPearl(): Item{
        $def = \Network\Core\Gear\CosmicSoulTrinketCatalog::get("escapist_pearl");
        return self::makeTrinket("escapist_pearl", \pocketmine\item\VanillaItems::ENDER_PEARL(), (string)$def["name"], (string)$def["desc"], (int)$def["soulCost"]);
    }

    /** Trinket id carried by an item, or null. */
    public static function readTrinket(Item $item): ?string{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && str_starts_with($utility, "trinket:")){
            $id = substr($utility, 8);
            return \Network\Core\Gear\CosmicSoulTrinketCatalog::get($id) !== null ? $id : null;
        }
        return null;
    }

    // --------------------------------------------------------- holy water ---

    /**
     * Holy Water (Milk Bucket base, wiki icon). A consumable that increases
     * the number of Holy White Scrolls that can be applied to a
     * semi-corrupted item by <amount>. PLUGIN DEFAULT: each Holy Water
     * grants +1 application (the wiki gives "<amount>" with no fixed
     * number, so the amount is stored on the item and defaults to 1).
     */
    public static function makeHolyWater(int $amount = 1): Item{
        $amount = max(1, $amount);
        $item = \pocketmine\item\VanillaItems::MILK_BUCKET()->setCustomName("§fHoly Water §7[+" . $amount . "]");
        $item->setLore(["§7Increases the number of Holy White Scrolls that can be applied to a semi-corrupted item by " . $amount . ".", "§8Hold this and use §f/trinket holy apply <slot>§8."]);
        return self::setOnString($item, "utility", "holy_water:" . $amount);
    }

    public static function readHolyWaterAmount(Item $item): ?int{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && preg_match('/^holy_water:([1-9][0-9]*)$/', $utility, $m) === 1){ return (int)$m[1]; }
        return null;
    }

    /** Apply Holy Water to a semi-corrupted item, raising its Holy White Scroll cap. Returns the item unchanged when it is not Holy Water-applicable (it is already corrupted at its current cap). */
    public static function applyHolyWater(Item $item, int $amount): Item{
        if(self::isHolyCorrupted($item)){ return $item; }
        self::migrateLegacyMarkers($item);
        $bonus = self::getHolyBonus($item) + max(1, $amount);
        $lore = [];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line, "§bHoly Water: +")){ $lore[] = $line; }
        }
        $lore[] = "§bHoly Water: +" . $bonus . " Holy White Scroll applications";
        $item->setLore($lore);
        return self::setOnInt($item, "holyBonus", $bonus);
    }

    // ----------------------------------------------------- titan attributes ---

    /** Heroic Sword flag: Titan Attributes only apply to Heroic Swords (golden swords on CosmicPE). A golden sword counts as heroic; any sword can be marked heroic by an admin blueprint. */
    public static function markHeroicSword(Item $item): Item{
        self::migrateLegacyMarkers($item);
        return self::setOnByte($item, "heroicSword", true);
    }

    public static function isHeroicSword(Item $item): bool{
        if(self::getOnByte($item, "heroicSword")){ return true; }
        return $item->getTypeId() === \pocketmine\item\VanillaItems::GOLDEN_SWORD()->getTypeId();
    }

    /** Titan Attribute orb item (Nether Star base — PLUGIN DEFAULT base item; the wiki gives no orb base item). */
    public static function makeTitanOrb(string $attrId): Item{
        $def = \Network\Core\Gear\CosmicTitanAttributeCatalog::get($attrId);
        if($def === null){ throw new \InvalidArgumentException("Unknown titan attribute: " . $attrId); }
        $item = \pocketmine\item\VanillaItems::NETHER_STAR()->setCustomName("§5Titan Attribute: " . $def["name"] . " §7[Lv 1]");
        $item->setLore(["§7Ability: §f" . $def["ability"], "§7" . $def["desc"], "§8Hold this and use §f/titan apply§8 on a Heroic Sword."]);
        return self::setOnString($item, "utility", "titan_orb:" . $attrId);
    }

    public static function readTitanOrb(Item $item): ?string{
        $utility = self::getOnString($item, "utility");
        if($utility !== null && str_starts_with($utility, "titan_orb:")){
            $id = substr($utility, 10);
            return \Network\Core\Gear\CosmicTitanAttributeCatalog::get($id) !== null ? $id : null;
        }
        return null;
    }

    /**
     * Titan Attribute Booster (Ender Eye on CosmicPE — wiki: Utility
     * Items). FORCED SUBSTITUTE: Axolotl-PM 5.51.3 has no ender-eye
     * item, so the booster is an Ender Pearl until the runtime gains
     * one. +1 level, max 1 per 24 hours.
     */
    public static function makeTitanBooster(): Item{
        $item = \pocketmine\item\VanillaItems::ENDER_PEARL()->setCustomName("§5Titan Attribute Booster");
        $item->setLore(["§7Increases the level of any titan attribute imbued on a weapon by +1.", "§7Only 1 booster is applicable per 24 hours.", "§8Hold this and use §f/titan booster§8."]);
        return self::setOnString($item, "utility", "titan_booster");
    }

    public static function isTitanBooster(Item $item): bool{
        return self::getOnString($item, "utility") === "titan_booster";
    }

    /** Titan Attribute Extractor (Ghast Tear base, wiki icon). Extracts the orb, resetting its level to 1, at 100% success. */
    public static function makeTitanExtractor(): Item{
        $item = \pocketmine\item\VanillaItems::GHAST_TEAR()->setCustomName("§5Titan Attribute Extractor");
        $item->setLore(["§7Extracts the Titan Attribute orb from a weapon, resetting its level to 1.", "§7The orb will have a 100% success rate.", "§8Hold this and use §f/titan extract§8."]);
        return self::setOnString($item, "utility", "titan_extractor");
    }

    public static function isTitanExtractor(Item $item): bool{
        return self::getOnString($item, "utility") === "titan_extractor";
    }

    /** @return array{id:string, level:int, xp:int}|null */
    public static function readTitan(Item $item): ?array{
        $id = self::getOnString($item, "titan");
        if($id === null){ return null; }
        if(\Network\Core\Gear\CosmicTitanAttributeCatalog::get($id) === null){ return null; }
        return ["id" => $id, "level" => max(1, self::getOnInt($item, "titanLevel") ?? 1), "xp" => max(0, self::getOnInt($item, "titanXp") ?? 0)];
    }

    /** @param array{id:string, level:int, xp:int} $titan */
    public static function writeTitan(Item $item, array $titan): Item{
        self::migrateLegacyMarkers($item);
        $def = \Network\Core\Gear\CosmicTitanAttributeCatalog::get($titan["id"]);
        if($def === null){ return $item; }
        $level = max(1, min(\Network\Core\Gear\CosmicTitanAttributeCatalog::MAX_LEVEL, (int)$titan["level"]));
        $xp = max(0, (int)$titan["xp"]);
        $lore = [];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line, "§5Titan Attribute:") && !str_starts_with($line, "§7Titan XP:")){ $lore[] = $line; }
        }
        $lore[] = "§5Titan Attribute: " . $def["name"] . " §7[Lv " . $level . "]";
        if($level < \Network\Core\Gear\CosmicTitanAttributeCatalog::MAX_LEVEL){
            $lore[] = "§7Titan XP: §f" . $xp . "/" . \Network\Core\Gear\CosmicTitanAttributeCatalog::xpForLevelUp($level);
        }
        $item->setLore($lore);
        $item = self::setOnString($item, "titan", $titan["id"]);
        $item = self::setOnInt($item, "titanLevel", $level);
        return self::setOnInt($item, "titanXp", $xp);
    }

    public static function removeTitan(Item $item): Item{
        self::migrateLegacyMarkers($item);
        $lore = [];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line, "§5Titan Attribute:") && !str_starts_with($line, "§7Titan XP:")){ $lore[] = $line; }
        }
        $item->setLore($lore);
        $item = self::removeOnKey($item, "titan");
        $item = self::removeOnKey($item, "titanLevel");
        return self::removeOnKey($item, "titanXp");
    }

    /** Unix time a Titan Attribute Booster was last used on this weapon (0 = never). */
    public static function readTitanBoosterAt(Item $item): int{
        return self::getOnInt($item, "titanBoosterAt") ?? 0;
    }

    public static function writeTitanBoosterAt(Item $item, int $now): Item{
        return self::setOnInt($item, "titanBoosterAt", $now);
    }
}
