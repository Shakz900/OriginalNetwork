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
 * - White Scroll protection renders as green "PROTECTED".
 * - Item Mods render as cyan "+ AMULET [Icicle Amulet]".
 *
 * Colour evidence from the screenshots:
 * - Legendary = §6 gold (Clarity II, Enlighted I, Overload I, Death God
 *   II book title). Our old TIER_COLORS said §c red — WRONG, fixed.
 * - Ultimate = §e yellow (Guardians VII yellow in the chestplate shot;
 *   Angelic II / Valor II gold-yellow in the helmet shot).
 * - Elite = §b aqua (Trickster VII, Smoke Bomb V, Tank III, Shockwave II).
 * - Simple/Unique/Soul/Heroic/Mastery have no per-tier screenshot in the
 *   material read: kept at §7/§a/§d/§5/§4 (book-grid families
 *   white-grey / green / pink / purple / dark red) and marked unverified.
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
    public const VANILLA_COLOR = "§f";
    public const FLAVOUR_COLOR = "§o§6";
    public const PROTECTED_LINE = "§aPROTECTED";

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
     * Sort custom enchants for lore: highest rarity first, then name.
     * Unknown tiers sort last (rank -1) so they never jump ahead of a
     * known tier.
     * @param array<string, int> $enchants id => level
     * @param array<string, string> $tiers id => tier
     * @return array<string, int> sorted id => level
     */
    public static function sortByRarity(array $enchants, array $tiers) : array{
        $ids = array_keys($enchants);
        usort($ids, static function(string $a, string $b) use ($tiers, $enchants): int{
            $rank = self::tierRank($tiers[$b] ?? "") <=> self::tierRank($tiers[$a] ?? "");
            if($rank !== 0){ return $rank; }
            return strcasecmp($a, $b);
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

    /** Strip Minecraft colour codes from a name for flavour lookup. */
    public static function stripCodes(string $text) : string{
        return (string)preg_replace('/§[0-9a-fk-or]/', '', $text);
    }
}
