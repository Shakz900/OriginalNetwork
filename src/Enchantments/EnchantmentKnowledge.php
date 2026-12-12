<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * What every AI knows about all 230 enchants (Shaakir 2026-12-11 23:25
 * GMT): what each does, which item type it goes on, which enchants go
 * together, which stack, which do NOT stack, and the heroic
 * prerequisites. Everything here is grounded in the wiki cargo table
 * (resources/cosmic-enchantments.json: tier, max level, slot) or the
 * wiki Enchanting page text — nothing is vibes. Gaps are recorded in
 * docs/ENCHANT-VERIFICATION-2026-12-11.md, not invented.
 *
 * Canonical god sets, one per item type (the god bow is the bow
 * target, CosmicEnchantItemCodec::GOD_BOW_TARGET): built from the
 * catalogue slot + tier, with Shaakir's named enchants placed on the
 * piece he named (Drunk → helmet, Overload → chestplate, Metaphysical
 * / Valor / Enlighted / Clarity → boots, Assassin → sword, Cleave /
 * Bleed → axe). "Armor"-slot enchants fit any armour piece; the named
 * ones are assigned to the piece Shaakir named, the rest stay in the
 * chestplate set. Gaps: "Obsidian Shield" (Shaakir's leggings pick)
 * and "Enlightened" are NOT in the wiki catalogue — the wiki name is
 * "Enlighted" (legendary, Armor), and leggings use the 6 wiki
 * leggings enchants; "Cringe" is registry-only (config.yml).
 *
 * Stacking (wiki Enchanting page, verbatim): "stackable" — Angelic,
 * Armored, Heavy, Marksman, Martyr Valor. Synergies (wiki text):
 * Bleed + Devour + Blood Lust ("Use in combination with Devour and
 * Blood Lust"), Bleed + Deep Wounds / Bloody Deep Wounds, Blood Lust
 * + Bleed. The wiki publishes NO mutual-exclusion matrix beyond
 * "enchantments cannot be downgraded or doubled" and heroic-replaces-
 * base — so canApply() enforces exactly those rules plus slot fit
 * and the heroic prerequisite, and nothing else is invented.
 */
final class EnchantmentKnowledge{

    /**
     * Canonical god set per item type, in BUILD order (heroic bases
     * before their heroics — see CosmicEnchantItemCodec::HEROIC_BASE).
     * @return list<array{id: string, level: int}>
     */
    public const GOD_SETS = [
        "bow" => [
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
        ],
        "helmet" => [
            ["id" => "valor", "level" => 5],
            ["id" => "martyr_valor", "level" => 4],
            ["id" => "armored", "level" => 4],
            ["id" => "paladin_armored", "level" => 4],
            ["id" => "tank", "level" => 4],
            ["id" => "reinforced_tank", "level" => 4],
            ["id" => "implants", "level" => 3],
            ["id" => "alien_implants", "level" => 3],
            ["id" => "deathbringer", "level" => 3],
            ["id" => "planetary_deathbringer", "level" => 3],
            ["id" => "destruction", "level" => 5],
            ["id" => "drunk", "level" => 4],
            ["id" => "clarity", "level" => 3],
            ["id" => "death_god", "level" => 3],
            ["id" => "resilience", "level" => 4],
            ["id" => "ender_shift", "level" => 3],
            ["id" => "angelic", "level" => 5],
            ["id" => "leadership", "level" => 5],
            ["id" => "horrify", "level" => 4],
        ],
        "chestplate" => [
            ["id" => "guardians", "level" => 10],
            ["id" => "obsidian_guardians", "level" => 10],
            ["id" => "enchant_reflect", "level" => 10],
            ["id" => "heroic_enchant_reflect", "level" => 10],
            ["id" => "aegis", "level" => 6],
            ["id" => "holy_aegis", "level" => 6],
            ["id" => "valor", "level" => 5],
            ["id" => "martyr_valor", "level" => 5],
            ["id" => "armored", "level" => 4],
            ["id" => "paladin_armored", "level" => 4],
            ["id" => "tank", "level" => 4],
            ["id" => "reinforced_tank", "level" => 4],
            ["id" => "overload", "level" => 3],
            ["id" => "godly_overload", "level" => 3],
            ["id" => "diminish", "level" => 6],
            ["id" => "vengeful_diminish", "level" => 3],
            ["id" => "blood_lust", "level" => 6],
            ["id" => "blood_link", "level" => 5],
            ["id" => "angelic", "level" => 5],
            ["id" => "shockwave", "level" => 5],
            ["id" => "curse", "level" => 5],
            ["id" => "mark_of_the_beast", "level" => 6],
            ["id" => "demonic_gateway", "level" => 6],
            ["id" => "discombobulate", "level" => 1],
        ],
        "leggings" => [
            ["id" => "lucky", "level" => 10],
            ["id" => "infinite_luck", "level" => 5],
            ["id" => "valor", "level" => 5],
            ["id" => "martyr_valor", "level" => 5],
            ["id" => "armored", "level" => 4],
            ["id" => "paladin_armored", "level" => 4],
            ["id" => "tank", "level" => 4],
            ["id" => "reinforced_tank", "level" => 4],
            ["id" => "creeper_armor", "level" => 3],
            ["id" => "custom_creeper_armor", "level" => 3],
            ["id" => "ghost", "level" => 3],
            ["id" => "ghostly_ghost", "level" => 3],
            ["id" => "cactus", "level" => 2],
            ["id" => "mighty_cactus", "level" => 2],
            ["id" => "hardened", "level" => 3],
            ["id" => "soul_hardened", "level" => 3],
            ["id" => "leadership", "level" => 5],
            ["id" => "sticky", "level" => 8],
            ["id" => "angelic", "level" => 5],
            ["id" => "obsidianshield", "level" => 1],
            ["id" => "rot_and_decay", "level" => 10],
            ["id" => "tombstone", "level" => 10],
            ["id" => "poltergeist", "level" => 3],
        ],
        "boots" => [
            ["id" => "undead_ruse", "level" => 10],
            ["id" => "robotic_ruse", "level" => 10],
            ["id" => "valor", "level" => 5],
            ["id" => "martyr_valor", "level" => 5],
            ["id" => "armored", "level" => 4],
            ["id" => "paladin_armored", "level" => 4],
            ["id" => "metaphysical", "level" => 4],
            ["id" => "polymorphic_metaphysical", "level" => 4],
            ["id" => "tank", "level" => 4],
            ["id" => "reinforced_tank", "level" => 4],
            ["id" => "rocket_escape", "level" => 3],
            ["id" => "guided_rocket_escape", "level" => 3],
            ["id" => "enlighted", "level" => 3],
            ["id" => "divine_enlighted", "level" => 3],
            ["id" => "dodge", "level" => 5],
            ["id" => "ethereal_dodge", "level" => 1],
            ["id" => "lucky", "level" => 10],
            ["id" => "angelic", "level" => 5],
            ["id" => "ender_walker", "level" => 5],
            ["id" => "anti_gravity", "level" => 3],
            ["id" => "permafrost", "level" => 6],
            ["id" => "horrify", "level" => 4],
        ],
        "sword" => [
            ["id" => "assassin", "level" => 5],
            ["id" => "shadow_assassin", "level" => 5],
            ["id" => "disarmor", "level" => 8],
            ["id" => "deadly_disarmor", "level" => 8],
            ["id" => "execute", "level" => 7],
            ["id" => "permanent_execute", "level" => 7],
            ["id" => "inversion", "level" => 4],
            ["id" => "reality_inversion", "level" => 4],
            ["id" => "enrage", "level" => 3],
            ["id" => "unrestrained_enrage", "level" => 3],
            ["id" => "dominate", "level" => 4],
            ["id" => "absolute_domination", "level" => 4],
        ],
        "axe" => [
            ["id" => "cleave", "level" => 7],
            ["id" => "mighty_cleave", "level" => 5],
            ["id" => "bleed", "level" => 6],
            ["id" => "deep_bleed", "level" => 6],
            ["id" => "devour", "level" => 4],
            ["id" => "vampiric_devour", "level" => 4],
            ["id" => "insanity", "level" => 8],
            ["id" => "extreme_insanity", "level" => 8],
            ["id" => "hex", "level" => 5],
            ["id" => "bewitched_hex", "level" => 5],
            ["id" => "corrupt", "level" => 4],
            ["id" => "maliciously_corrupt", "level" => 4],
        ],
    ];

    /**
     * Fully-maxed spec (Shaakir screenshots 2026-12-12 11:34 GMT,
     * docs/reference/gset-*-2026-12-12.jpg): 14-16 enchant slots per
     * piece (Enchantment Orb [+5]/[+6]/[+7] on a 9-slot base),
     * ~12-15 custom enchants per piece at screenshot levels, plus
     * Armor/Anti M-Kit crystals, masks (helmet), belt (leggings),
     * amulet+backpack (chestplate), item mods, HOLY / SEMI CORRUPTED
     * states. Armour GOD_SETS above are those builds in build order:
     * orange (legendary) base first, heroic (purple) only after its
     * base is on the piece (11:35 GMT) — SOTW sets are mostly orange,
     * purple count grows over days. Every named screenshot enchant
     * exists in the 230 catalogue (verified 2026-12-12; "Paladin" =
     * paladin_armored, "Obsidianshield" one word, "Mark of Beast" =
     * mark_of_the_beast).
     */
    public const MAX_SPEC = [
        "helmet" => ["slots" => 14, "orb_bonus" => 5, "enchants" => 12,
            "extras" => ["mask", "item_mod", "armor_crystal", "anti_mkit_crystal"]],
        "chestplate" => ["slots" => 16, "orb_bonus" => 7, "enchants" => 16,
            "extras" => ["amulet", "backpack", "armor_crystal"]],
        "leggings" => ["slots" => 15, "orb_bonus" => 6, "enchants" => 14,
            "extras" => ["belt", "armor_crystal"]],
        "boots" => ["slots" => 14, "orb_bonus" => 5, "enchants" => 14,
            "extras" => ["item_mod", "armor_crystal", "anti_mkit_crystal"]],
    ];

    /** Enchants the wiki calls "stackable" (the effect stacks with itself/levels). */
    public const STACKABLE = ["angelic", "armored", "heavy", "marksman", "martyr_valor"];

    /** Wiki-text synergies: enchant id => ids it is used in combination with. */
    public const SYNERGIES = [
        "bleed" => ["devour", "blood_lust", "deep_wounds", "bloody_deep_wounds"],
        "devour" => ["bleed", "blood_lust"],
        "blood_lust" => ["bleed", "devour"],
        "deep_wounds" => ["bleed", "bloody_deep_wounds"],
        "bloody_deep_wounds" => ["bleed", "deep_wounds"],
    ];

    /**
     * Enchants actually ON a finished piece: heroic (purple) replaces
     * its orange base, so bases with a heroic successor in the build
     * are omitted. Counts match MAX_SPEC slots (helmet 14, chestplate
     * 16, leggings 15, boots 14).
     *
     * @return array<string,int> id => level
     */
    public static function finalEnchants(string $kind) : array{
        $target = self::targetFor($kind);
        $heroicBases = [];
        foreach($target as $want){
            $base = CosmicEnchantItemCodec::HEROIC_BASE[(string)$want["id"]] ?? null;
            if($base !== null){ $heroicBases[$base[0]] = true; }
        }
        $out = [];
        foreach($target as $want){
            if(isset($heroicBases[(string)$want["id"]])){ continue; }
            $out[(string)$want["id"]] = (int)$want["level"];
        }
        return $out;
    }

    /** Canonical god set for an item kind (helmet/chestplate/leggings/boots/sword/axe/bow), or [] for other kinds. */
    public static function targetFor(string $kind) : array{
        return self::GOD_SETS[strtolower(trim($kind))] ?? [];
    }

    /**
     * Next missing enchant for a piece's current enchants (id => level),
     * in build order — or null when the canonical set is complete. A
     * base enchant counts as done once its heroic successor is on the
     * piece at target level (the heroic replaces it — wiki §1.3).
     */
    public static function nextMissing(string $kind, array $current) : ?string{
        foreach(self::targetFor($kind) as $want){
            $id = (string)$want["id"];
            if((int)($current[$id] ?? 0) >= (int)$want["level"]){ continue; }
            $heroicDone = false;
            foreach(self::targetFor($kind) as $other){
                $base = CosmicEnchantItemCodec::HEROIC_BASE[(string)$other["id"]] ?? null;
                if($base !== null && $base[0] === $id && (int)($current[$other["id"]] ?? 0) >= (int)$other["level"]){ $heroicDone = true; break; }
            }
            if($heroicDone){ continue; }
            return $id;
        }
        return null;
    }

    /**
     * Can this enchant be applied to this piece right now? Enforces the
     * wiki rules: slot fit, no doubling (already at/above the level),
     * and the heroic prerequisite (base at max level first). Returns
     * ["ok" => bool, "reason" => string] — the reason is the message
     * the AI/player sees when it is not ok.
     */
    public static function canApply(array $current, string $id, int $level, string $slot, string $itemKind) : array{
        $id = strtolower(trim($id));
        if($slot !== "" && !CosmicEnchantApplyOutcome::isSlotCompatible($slot, $itemKind)){
            return ["ok" => false, "reason" => $id . " can only be applied to: " . $slot . "."];
        }
        if((int)($current[$id] ?? 0) >= $level){
            return ["ok" => false, "reason" => "That item already has " . $id . " at an equal or higher level."];
        }
        $requirement = CosmicEnchantItemCodec::heroicBase($id);
        if($requirement !== null && (int)($current[$requirement[0]] ?? 0) < (int)$requirement[1]){
            return ["ok" => false, "reason" => "Heroic requirement: apply " . ucwords(str_replace("_", " ", $requirement[0])) . " " . $requirement[1] . " to this item first."];
        }
        return ["ok" => true, "reason" => ""];
    }

    /** True when the wiki says this enchant's effect stacks. */
    public static function stacks(string $id) : bool{
        return in_array(strtolower(trim($id)), self::STACKABLE, true);
    }

    /** Synergy partners for an enchant (wiki text), or [] when the wiki names none. */
    public static function synergies(string $id) : array{
        return self::SYNERGIES[strtolower(trim($id))] ?? [];
    }
}
