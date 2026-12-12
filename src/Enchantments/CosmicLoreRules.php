<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * CosmicPE item-lore display rules — pure, no PocketMine dependency so
 * tests can cover the formatting exactly.
 *
 * Source: the wiki Enchanting screenshots (docs/wiki/01-ENCHANTING-GEAR.md
 * §1.6 #1 EnchantingArmor.webp, §5.5 #4 Item_mod_example.jpeg) and the
 * EnchantedBookRarityColor.png book tooltip:
 * - Item name gold (§6), enchant count aqua (§b): "Heroic Hyper Helmet
 *   of Hermes [7]".
 * - First lore line "Equipment" in blue (§9).
 * - Vanilla enchants in white (§f) with ROMAN numerals: "Protection IV".
 * - Custom enchants colour-coded by rarity with ROMAN numerals, sorted
 *   by rarity (highest first): Legendary/Ultimate gold-yellow, Elite aqua.
 * - Flavour line italic gold (§o§6): "A legendary agile helmet."
 * - White Scroll protection renders as bold white "PROTECTED" (§l§f)
 *   — god-bow screenshot (docs/reference/god-bow-lore-2026-12-11.jpg).
 *   An older wiki screenshot (Item_mod_example.jpeg) was read as green;
 *   the god-bow shot is the better evidence and the task spec, so the
 *   green line is legacy (still stripped on removal).
 * - Item Mods render as cyan "+ AMULET [Icicle Amulet]".
 *
 * Colour evidence from the screenshots:
 * - Legendary = §6 gold (Clarity II, Enlighted I, Overload I, Death God
 *   II book title). Our old TIER_COLORS said §c red — WRONG, fixed.
 * - Ultimate = §e yellow (Guardians VII yellow in the chestplate shot;
 *   Angelic II / Valor II gold-yellow in the helmet shot).
 * - Elite = §b aqua (Trickster VII, Smoke Bomb V, Tank III, Shockwave II).
 * - Heroic = §d pink — VERIFIED 2026-12-11 by the god-bow screenshot
 *   (docs/reference/god-bow-lore-2026-12-11.jpg, pixel-sampled):
 *   Lethal Sniper V (heroic tier per the wiki cargo table) renders
 *   bright pink. Soul/Heroic were swapped to match; soul §5 is now the
 *   unverified guess. Simple/Unique/Mastery have no per-tier screenshot
 *   in the material read: kept at §7/§a/§4 (book-grid families
 *   white-grey / green / dark red) and marked unverified.
 * - Lore order (god-bow screenshot): vanilla first in application
 *   order (Flame, Unbreaking, Power, Punch, Infinity), then customs
 *   grouped by rarity highest first with application order kept inside
 *   a tier (Silence before Rage, Dimension Rift before Arrow Lifesteal),
 *   then flavour (italic gold), Souls Harvested (bold gold), slots
 *   (green), Forged By (italic gold), PROTECTED (bold white).
 *
 * Live Bedrock caveat (recorded, not verifiable here): vanilla
 * enchantments are written into the lore AND still live in the item's
 * standard NBT enchantments, so the Bedrock client may ALSO render them
 * below the lore (a duplicate). If Shaakir reports duplicates on his
 * client, the fix is to move vanilla enchantments to lore-only display
 * (with mechanics preserved in our own damage code) — do not do that
 * blind here.
 */
final class CosmicLoreRules{
    public const EQUIPMENT_LINE = "§9Equipment";
    public const NAME_COLOR = "§6";
    public const COUNT_COLOR = "§b";
    public const VANILLA_COLOR = "§7"; // grey, screenshot refs 03-09
    public const FLAVOUR_COLOR = "§o§6";
    public const PROTECTED_LINE = "§l§fPROTECTED";

    /** Rarity order for sorting custom enchants in lore, highest first. */
    public const TIER_RANK = [
        "simple" => 0,
        "unique" => 1,
        "elite" => 2,
        "ultimate" => 3,
        "legendary" => 4,
        "soul" => 5,
        "heroic" => 6,
        "mastery" => 7,
    ];

    /** Crystal set letter codes (wiki: Crystals table). */
    public const CRYSTAL_CODES = [
        "phantom" => "P",
        "engineer" => "E",
        "dimensional_traveler" => "D",
        "dragon_slayer" => "D",
        "koth" => "K",
        "ranger" => "R",
        "supreme" => "S",
        "yeti" => "Y",
        "mother_of_yijki" => "M",
    ];

    /**
     * Flavour lines the wiki actually publishes, keyed by the plain item
     * name (colour codes stripped). Only these two are known — do NOT
     * invent flavour text for other items; items without a known line get
     * none.
     */
    public const KNOWN_FLAVOURS = [
        "Heroic Hyper Helmet of Hermes" => "A legendary agile helmet.",
        "Heroic Hyper Chestplate of Mercury" => "An extremely light chestpiece.",
    ];

    /** Vanilla enchantment id (lowercase, underscores) => display name. */
    public const VANILLA_NAMES = [
        "protection" => "Protection",
        "fire_protection" => "Fire Protection",
        "blast_protection" => "Blast Protection",
        "projectile_protection" => "Projectile Protection",
        "feather_falling" => "Feather Falling",
        "thorns" => "Thorns",
        "respiration" => "Respiration",
        "aqua_affinity" => "Aqua Affinity",
        "depth_strider" => "Depth Strider",
        "frost_walker" => "Frost Walker",
        "soul_speed" => "Soul Speed",
        "swift_sneak" => "Swift Sneak",
        "sharpness" => "Sharpness",
        "smite" => "Smite",
        "bane_of_arthropods" => "Bane of Arthropods",
        "knockback" => "Knockback",
        "fire_aspect" => "Fire Aspect",
        "looting" => "Looting",
        "sweeping_edge" => "Sweeping Edge",
        "efficiency" => "Efficiency",
        "silk_touch" => "Silk Touch",
        "unbreaking" => "Unbreaking",
        "fortune" => "Fortune",
        "mending" => "Mending",
        "power" => "Power",
        "punch" => "Punch",
        "flame" => "Flame",
        "infinity" => "Infinity",
        "multishot" => "Multishot",
        "piercing" => "Piercing",
        "quick_charge" => "Quick Charge",
        "loyalty" => "Loyalty",
        "riptide" => "Riptide",
        "channeling" => "Channeling",
        "impaling" => "Impaling",
        "luck_of_the_sea" => "Luck of the Sea",
        "lure" => "Lure",
    ];

    public static function roman(int $n) : string{
        if($n <= 0){ return "I"; }
        $map = [[100, "C"], [90, "XC"], [50, "L"], [40, "XL"], [10, "X"], [9, "IX"], [5, "V"], [4, "IV"], [1, "I"]];
        $out = "";
        foreach($map as [$value, $numeral]){
            while($n >= $value){ $out .= $numeral; $n -= $value; }
        }
        return $out;
    }

    public static function tierRank(string $tier) : int{
        return self::TIER_RANK[strtolower(trim($tier))] ?? -1;
    }

    /**
     * Sort custom enchants for lore: highest rarity first. Within a tier
     * the input order is PRESERVED (stable sort) — the god-bow screenshot
     * (docs/reference/god-bow-lore-2026-12-11.jpg) proves it: Silence IV
     * comes before Rage VI and Dimension Rift IV before Arrow Lifesteal V,
     * which no alphabetical tiebreak produces. The order is the order the
     * enchants were applied to the item, grouped by rarity.
     * @param array<string, int> $enchants id => level
     * @param array<string, string> $tiers id => tier
     * @return array<string, int> sorted id => level
     */
    public static function sortByRarity(array $enchants, array $tiers) : array{
        $ids = array_keys($enchants);
        $index = array_flip($ids);
        usort($ids, static function(string $a, string $b) use ($tiers, $index): int{
            $rank = self::tierRank($tiers[$b] ?? "") <=> self::tierRank($tiers[$a] ?? "");
            if($rank !== 0){ return $rank; }
            return ($index[$a] ?? 0) <=> ($index[$b] ?? 0);
        });
        $out = [];
        foreach($ids as $id){ $out[$id] = $enchants[$id]; }
        return $out;
    }

    public static function vanillaDisplayName(string $id) : string{
        $key = strtolower(str_replace(" ", "_", trim($id)));
        return self::VANILLA_NAMES[$key] ?? ucwords(str_replace("_", " ", $key));
    }

    public static function vanillaLoreLine(string $id, int $level) : string{
        return self::VANILLA_COLOR . self::vanillaDisplayName($id) . " " . self::roman($level);
    }

    public static function customLoreLine(string $id, int $level, string $tier) : string{
        return EnchantmentCatalog::tierColor($tier) . ucwords(str_replace("_", " ", $id)) . " " . self::roman($level);
    }

    public static function flavourLine(string $text) : string{
        return self::FLAVOUR_COLOR . $text;
    }

    /** " §b[7]" — the enchant-count suffix for a CosmicPE item name. */
    public static function countSuffix(int $count) : string{
        return " " . self::COUNT_COLOR . "[" . $count . "]";
    }

    /** Full CosmicPE item name: gold base name + aqua [count] (count > 0). */
    public static function cosmicName(string $plainName, int $count) : string{
        return self::NAME_COLOR . $plainName . ($count > 0 ? self::countSuffix($count) : "");
    }

    /**
     * Gear renaming (Checkpoint 2.1): every enchanted gear piece gets
     * the CosmicPE name treatment — gold base name, aqua [enchant
     * count], and symbol wrap at god-tier counts (ref-10 sword
     * "-==>> Kaunodaki <<==- [18]"). Existing [count] suffixes and
     * symbol wraps are stripped first so re-enchanting never stacks
     * them. Player-chosen names are preserved as the base.
     */
    public static function gearName(string $plainName, int $count) : string{
        $base = trim(self::stripCodes($plainName));
        $base = (string)preg_replace('/\s*\[\d+\]\s*$/', '', $base);
        $base = trim(str_replace(["-==>>", "<<==-", "»", "«"], "", $base));
        if($base === ""){ $base = "Gear"; }
        if($count >= 15){
            return self::NAME_COLOR . "-==>> " . $base . " <<==-" . self::countSuffix($count);
        }
        return self::cosmicName($base, $count);
    }

    /** Flavour line the wiki publishes for this plain item name, or null. */
    public static function knownFlavour(string $plainName) : ?string{
        return self::KNOWN_FLAVOURS[$plainName] ?? null;
    }

    /** "+ AMULET [Icicle Amulet]" — wiki item-mod lore line. */
    public static function modLine(string $slot, string $name) : string{
        return "§b+ " . strtoupper($slot) . " [" . $name . "]";
    }

    /** "Phantom Crystal (P)" — wiki crystal item name (without colour). */
    public static function crystalName(string $setId) : string{
        $code = self::CRYSTAL_CODES[strtolower(trim($setId))] ?? "?";
        return ucwords(str_replace("_", " ", $setId)) . " Crystal (" . $code . ")";
    }

    /** Set-name colours in crystal lore (screenshot refs 03-09). */
    public const SET_COLORS = [
        "ghost" => "§b", "necromancer" => "§a", "death_knight" => "§9",
        "dimensional_traveler" => "§5", "engineer" => "§6", "ancient" => "§b",
        "dragon_slayer" => "§6", "phantom" => "§c", "supreme" => "§4",
        "yeti" => "§b", "koth" => "§d", "ranger" => "§a",
    ];

    public static function setDisplayName(string $setId) : string{
        $names = ["koth" => ". K.O.T.H .", "dimensional_traveler" => "Dimensional Traveler",
            "dragon_slayer" => "Dragon Slayer", "death_knight" => "Death Knight"];
        return $names[$setId] ?? ucwords(str_replace("_", " ", $setId));
    }

    /** "§6Anti M-Kit Crystal (§bGhost§6, §aNecromancer§6, §9Death Knight§6)" */
    public static function antiMKitCrystalLine(array $types) : string{
        $parts = [];
        foreach($types as $t){ $parts[] = (self::SET_COLORS[$t] ?? "§f") . self::setDisplayName($t) . "§6"; }
        return "§6Anti M-Kit Crystal (" . implode(", ", $parts) . ")";
    }

    /** "§6Armor Crystal (§5Dimensional Traveler§6, §6Engineer§6, ...)" */
    public static function armorCrystalLine(array $setIds) : string{
        $parts = [];
        foreach($setIds as $t){ $parts[] = (self::SET_COLORS[$t] ?? "§f") . self::setDisplayName($t) . "§6"; }
        return "§6Armor Crystal (" . implode(", ", $parts) . ")";
    }

    /** Mask name colours in MASKS ATTACHED line (ref-09). */
    public const MASK_COLORS = ["thanos" => "§6", "animal_control" => "§b",
        "monopoly" => "§b", "terminator" => "§4", "lover" => "§c"];

    /** "§7MASKS ATTACHED: §6Thanos§7, §bAnimal Control§7, ..." */
    public static function masksAttachedLine(array $maskIds, array $names) : string{
        $parts = [];
        foreach($maskIds as $id){ $parts[] = (self::MASK_COLORS[$id] ?? "§f") . ($names[$id] ?? ucwords(str_replace("_", " ", $id))); }
        return "§7MASKS ATTACHED: " . implode("§7, ", $parts);
    }

    /** "§f§lITEM MOD: §6Big Timbs§f, §aCrocs \"Gators\"" */
    public static function itemModLine(array $displayNames) : string{
        $colors = ["Big Timbs" => "§6", 'Crocs "Gators"' => "§a", "Neon Emotions" => "§c",
            "North Star" => "§a", "Flaming Halo" => "§6", "Power Core" => "§d", "Cowboy Boots" => "§e"];
        $parts = [];
        foreach($displayNames as $n){ $parts[] = ($colors[$n] ?? "§e") . $n; }
        return "§f§lITEM MOD: " . implode("§f, ", $parts);
    }

    public static function holyProtectedLine() : string{ return "§f§lPROTECTED (§6*HOLY*§f)"; }

    public static function semiCorruptedLine(int $count, int $cap = 3) : string{
        return "§c§lSEMI CORRUPTED §7(" . $count . "/" . $cap . " holy whitescrolls applied)";
    }

    /** "§a§l14 Enchantment Slots §7(Orb [§a+5§7])" */
    public static function slotsLine(int $capacity, int $orbs) : string{
        return "§a§l" . $capacity . " Enchantment Slots §7(Orb [§a+" . $orbs . "§7])";
    }

    /** Rainbow "~... P.E.A.C.E. ...~" transmog flavour (refs 06-09). */
    public static function peaceLine() : string{
        return "§6~... §5P§d.§bE§a.§eA§6.§cC§d.§aE§6. ...~";
    }

    /**
     * Armour stat block (refs 03-09): blank, "+N Armor Value",
     * "NNN Durability", "§4This armor is stronger than diamond."
     * Values are the screenshot diamond-equivalent values for dyed
     * leather god armour.
     * @return string[]
     */
    public static function armorStatLines(string $piece) : array{
        $stats = ["boots" => [3, 686], "leggings" => [6, 935],
            "chestplate" => [8, 1000], "helmet" => [3, 810]];
        if(!isset($stats[$piece])){ return []; }
        [$value, $durability] = $stats[$piece];
        return ["", "§7+" . $value . " Armor Value", "§7" . $durability . " Durability",
            "§4This armor is stronger than diamond."];
    }

    /** Strip Minecraft colour codes from a name for flavour lookup. */
    public static function stripCodes(string $text) : string{
        return (string)preg_replace('/§[0-9a-fk-or]/', '', $text);
    }
}
