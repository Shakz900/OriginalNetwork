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
            ["id" => "implants", "level" => 3],
            ["id" => "alien_implants", "level" => 3],
            ["id" => "drunk", "level" => 4],
            ["id" => "destruction", "level" => 5],
            ["id" => "death_god", "level" => 3],
            ["id" => "resilience", "level" => 4],
            ["id" => "smoke_bomb", "level" => 8],
            ["id" => "ender_shift", "level" => 3],
            ["id" => "chain_lifesteal", "level" => 5],
            ["id" => "soul_siphon", "level" => 4],
        ],
        "chestplate" => [
            ["id" => "diminish", "level" => 6],
            ["id" => "vengeful_diminish", "level" => 3],
            ["id" => "blood_lust", "level" => 6],
            ["id" => "overload", "level" => 3],
            ["id" => "godly_overload", "level" => 3],
            ["id" => "aegis", "level" => 6],
            ["id" => "tank", "level" => 4],
            ["id" => "armored", "level" => 4],
            ["id" => "enchant_reflect", "level" => 10],
            ["id" => "ghost", "level" => 3],
            ["id" => "deathbringer", "level" => 3],
            ["id" => "creeper_armor", "level" => 3],
        ],
        "leggings" => [
            ["id" => "exterminator", "level" => 3],
            ["id" => "lifebloom", "level" => 5],
            ["id" => "nutrition", "level" => 3],
            ["id" => "plague_carrier", "level" => 8],
            ["id" => "tombstone", "level" => 10],
            ["id" => "epidemic_carrier", "level" => 8],
        ],
        "boots" => [
            ["id" => "metaphysical", "level" => 4],
            ["id" => "polymorphic_metaphysical", "level" => 4],
            ["id" => "rocket_escape", "level" => 3],
            ["id" => "guided_rocket_escape", "level" => 3],
            ["id" => "ender_walker", "level" => 5],
            ["id" => "gears", "level" => 3],
            ["id" => "anti_gravity", "level" => 3],
            ["id" => "springs", "level" => 3],
            ["id" => "valor", "level" => 5],
            ["id" => "enlighted", "level" => 3],
            ["id" => "clarity", "level" => 3],
            ["id" => "ethereal_dodge", "level" => 1],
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
