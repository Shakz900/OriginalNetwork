<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Anti M-Kit Crystals (wiki: Crystals).
 *
 * Three types, each negating four enemy mastery enchants:
 *  - Ghost (G): Horrify, Poltergeist, Mark of the Beast, Feign Death.
 *  - Necromancer (N): Soul Siphon, Mortal Coil, Rot and Decay, Demonic Gateway.
 *  - Death Knight (D): Chain Lifesteal, Death Pact, Permafrost, Tombstone.
 * A triple crystal carries all three types and negates all twelve.
 *
 * Rules (wiki + changelogs):
 *  - One crystal per armor piece (an armor-set crystal and an anti-MKit
 *    crystal cannot share a piece).
 *  - Cannot be applied to M-Kit armor (armor carrying mastery enchants).
 *  - Normally active 100% of the time.
 *  - Negated by Blackout: when the crystal's wearer is silenced
 *    (Blackout is a silence-kind enchant that disables enemy armor
 *    crystals), their anti-MKit crystals stop working. Baby Reindeer
 *    breaks Silence/Blackout (33% on incoming damage) and so restores
 *    them — Baby Reindeer's full item-mod implementation is separate
 *    work; the silence state it would break is the same state checked
 *    here, so the interaction is already coherent.
 *  - Passive mastery enchants (Poltergeist, Rot and Decay, Death Pact)
 *    are NOT negated by this system: they are always-on auras with no
 *    single enemy to check against. Negating them would need a
 *    proximity rule (negated while any nearby enemy wears the crystal)
 *    — a design decision, recorded, not silently implemented.
 * Attainable from envoys, space chests, bosses, events, lootboxes and
 * Cosmic Crates (wiki). Extractable with a Crystal Extractor; Omni
 * Crystals cannot be extracted.
 */
final class AntiMKitRules{
    /** @var array<string, list<string>> crystal type => negated mastery enchants. */
    public const TYPES = [
        "ghost" => ["horrify", "poltergeist", "mark_of_the_beast", "feign_death"],
        "necromancer" => ["soul_siphon", "mortal_coil", "rot_and_decay", "demonic_gateway"],
        "death_knight" => ["chain_lifesteal", "death_pact", "permafrost", "tombstone"],
    ];

    /** All twelve negated mastery enchants. */
    public const ALL = [
        "horrify", "poltergeist", "mark_of_the_beast", "feign_death",
        "soul_siphon", "mortal_coil", "rot_and_decay", "demonic_gateway",
        "chain_lifesteal", "death_pact", "permafrost", "tombstone",
    ];

    public const TRIPLE = "triple";

    /** Types carried by a crystal: "triple" expands to all three. */
    public static function typesOf(string $type): array{
        if($type === self::TRIPLE){
            return array_keys(self::TYPES);
        }
        return isset(self::TYPES[$type]) ? [$type] : [];
    }

    public static function isAntiMKitEnchant(string $enchantId): bool{
        return in_array($enchantId, self::ALL, true);
    }

    /** Does a crystal of $type negate $enchantId? */
    public static function negates(string $type, string $enchantId): bool{
        foreach(self::typesOf($type) as $t){
            if(in_array($enchantId, self::TYPES[$t], true)){
                return true;
            }
        }
        return false;
    }

    /** Does any crystal in $types negate $enchantId? */
    public static function negatedByAny(array $types, string $enchantId): bool{
        foreach($types as $type){
            if(self::negates((string)$type, $enchantId)){
                return true;
            }
        }
        return false;
    }
}
