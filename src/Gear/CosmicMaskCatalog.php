<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Data-driven catalogue of the 36 CosmicPE Masks (wiki: Masks).
 *
 * Masks apply to helmets only (drag'n'drop a mask onto a helmet; /remmask
 * while holding the helmet removes it). One helmet holds one mask item, and
 * a mask item can carry up to five mask effects at once (Multi-Mask:
 * double / triple / quad / penta — pre-set, never crafted). Multi-mask
 * milestones unlock over world age (double 3 days, triple 5, quad 7,
 * penta 10) — the plugin does not gate on world age; see PLUGIN DEFAULT
 * below.
 *
 * Numeric fields carry ONLY unconditional flat modifiers stated on the
 * wiki; conditional or system-bound effects stay in "desc" as text.
 *
 * Field conventions (decimals, e.g. 0.05 = +5%):
 *  out        unconditional outgoing damage bonus
 *  in         unconditional incoming damage reduction (positive = less damage)
 *  enemyOut   unconditional reduction of the ENEMY's outgoing damage
 *             (worn by the victim; e.g. Monopoly -5% ENEMY DMG)
 *  pveOut     outgoing damage vs bosses/mobs
 *  pveIn      incoming damage reduction vs bosses/mobs
 *  hearts     +max hearts
 *  dodge      dodge chance
 *  xpMult     XP/drop multiplier (1.25 = +25%)
 *  spawnerMult mob multiplier from spawners in chunk
 *  flags      string tokens for immunities / behaviours
 *
 * PLUGIN DEFAULT: multi-mask stacking is allowed up to 5 effects per
 * helmet with no world-age milestone gate (no world-age clock exists in
 * this plugin). Cosmetic masks (Muqsit, Headless, Pumpkin Monster, Ghost)
 * have no wiki abilities and are listed with no numeric effect, matching
 * the wiki tier list note that omits them as cosmetic.
 */
final class CosmicMaskCatalog{
    /** @var array<string, array<string, mixed>> */
    private const MASKS = [
        "animal_control" => ["name" => "Animal Control", "desc" => "Hide your cats, dogs and pets - animal control is coming for you! 33% Pet Leash Negation.", "flags" => ["pet_leash_negation_33"]],
        "anonymous" => ["name" => "Anonymous", "desc" => "We do not forgive. We do not forget. ... we cannot be seen on /near. Never visible on /near.", "flags" => ["hidden_on_near"]],
        "anti_silence" => ["name" => "Anti-Silence", "desc" => "A dangerous monstrosity that cannot be silenced by traditional magic. Negate 50% of Enemy Silence.", "flags" => ["silence_negation_50"]],
        "boss" => ["name" => "Boss", "desc" => "A seasoned monster hunter, you pride yourself on your boss slaying record. -25% incoming DMG, +10% outgoing DMG to Bosses.", "pveIn" => 0.25, "pveOut" => 0.10],
        "bunny" => ["name" => "Bunny", "desc" => "And so the gods declared to all the easter bunnies: be fruitful. 1.65x Mobs from Spawners in Chunk.", "spawnerMult" => 1.65],
        "death_knight" => ["name" => "Death Knight", "desc" => "The cursed mask of runeforged Death Knight armor. 50% chance to negate enemy's Phoenix. +2.5% DMG.", "out" => 0.025, "flags" => ["phoenix_negation_50"]],
        "death_wish" => ["name" => "Death Wish", "desc" => "For each enemy you successfully Silence, you gain 1 stack of Death Wish for 15s, up to a max of 5. For each stack, your Outgoing Damage is increased by +1%, and you take -2% Incoming Damage from swords. When the stack expires, Silences all enemies in a 2x2 for 3s.", "flags" => ["death_wish_ability"]],
        "dragon" => ["name" => "Dragon", "desc" => "The decapitated skull of a slain Timeless Dragon from the Ender Dimension. +5% DMG. Immune to Fire and Lava damage.", "out" => 0.05, "flags" => ["immune_fire", "immune_lava"]],
        "equalizer" => ["name" => "Equalizer", "desc" => "You will be assimilated. Resistance is futile. Negates enemy Maverick /f upgrade. Immune to World Destroyer Pet.", "flags" => ["immune_world_destroyer"]],
        "ghost" => ["name" => "Ghost", "desc" => "The deviant mask of the spectre, a metaphysical monstrosity. No wiki ability listed (cosmetic)."],
        "glitch" => ["name" => "Glitch", "desc" => "The aura around this mask is electrified and encoded. Immune to Teleblock, Bidirectional Teleport.", "flags" => ["immune_teleblock"]],
        "grave_digger" => ["name" => "Grave Digger", "desc" => "Worn by the men and women who dig the graves of their fallen adversaries. Immune to Tombstone.", "flags" => ["immune_tombstone"]],
        "grinch" => ["name" => "Grinch", "desc" => "Steal souls from your enemies, and if they have no souls, steal their health points instead! Endless Soul Siphon (Soul Siphon + Lifesteal).", "flags" => ["endless_soul_siphon"]],
        "headless" => ["name" => "Headless", "desc" => "A terrifying Mask from the grave of the Headless Horseman. No wiki ability listed (cosmetic)."],
        "holy" => ["name" => "Holy", "desc" => "Protecting you from the curse of slowness, this mask has a divine aura surrounding it. Immune to (Deep) Bleed slowness.", "flags" => ["immune_deep_bleed_slowness"]],
        "joker" => ["name" => "Joker", "desc" => "Everyone takes everything so very seriously, you're just trying to.. haHahaHahaHahaHahaHahaHa! +4s Combat Tag on enemy players. -3s Combat Tag on you.", "flags" => ["combat_tag_plus_4_enemy", "combat_tag_minus_3_self"]],
        "lover" => ["name" => "Lover", "desc" => "Make love, not minecraft... or maybe its the other way around? Immune to Mortal Coil.", "flags" => ["immune_mortal_coil"]],
        "monopoly" => ["name" => "Monopoly", "desc" => "The mask of a man who has it all, a truly powerful entity to contest with. 33% Holy White Scroll negation. -5% ENEMY DMG.", "enemyOut" => 0.05, "flags" => ["holy_scroll_negation_33"]],
        "muqsit" => ["name" => "Muqsit", "desc" => "One of the many derivatives of the well known bald Alex. No wiki ability listed (cosmetic)."],
        "necromancer" => ["name" => "Necromancer", "desc" => "An enchanted skull conjured from the depths of the underworld. Immune to Lifesteal.", "flags" => ["immune_lifesteal"]],
        "outpost" => ["name" => "Outpost", "desc" => "Your very presence commands unquestionings, unwaivering admiration and respect. Capture, destroy /outpost caps 2x faster.", "flags" => ["outpost_cap_2x"]],
        "party" => ["name" => "Party", "desc" => "Everywhere you are is a party. -5% ENEMY DMG. +4% DMG.", "enemyOut" => 0.05, "out" => 0.04],
        "pilgrim" => ["name" => "Pilgrim", "desc" => "tHiS iS oUr lAnD nOw! +25% XP/Drops.", "xpMult" => 1.25],
        "pumpkin_monster" => ["name" => "Pumpkin Monster", "desc" => "The severed head of a fabled Halloween nightmare known as the Pumpkin Monster. No wiki ability listed (cosmetic)."],
        "purge" => ["name" => "Purge", "desc" => "A great evil is contained within this horrifying mask. Who knows what inner demons it will unleash. +2.5% DMG.", "out" => 0.025],
        "reindeer" => ["name" => "Reindeer", "desc" => "The decapitated and stuffed head of one of Santa's magical reindeer... yikes! SPEED IV. Flight regardless of rank.", "flags" => ["speed_4", "flight"]],
        "rift" => ["name" => "Rift", "desc" => "A mysterious mask with a strange aura of power found scattering among a select few random lootboxes. 50% Mastery Enchant Negation.", "flags" => ["mastery_negation_50"]],
        "santa" => ["name" => "Santa", "desc" => "An eerie mask imbued with Christmas Joy that knows who is naughty or nice! +2 Max Hearts.", "hearts" => 2],
        "scarecrow" => ["name" => "Scarecrow", "desc" => "An empty husk of a once tortured soul left to rot. Infinite Food.", "flags" => ["infinite_food"]],
        "spectral" => ["name" => "Spectral", "desc" => "As silent as the night, as mystic as the full moon: The Spectre. Zombie auto-disguise at y>200 (in combat).", "flags" => ["zombie_disguise_y200"]],
        "stronghold" => ["name" => "Stronghold", "desc" => "Your very presence terrifies all, who dare stand before you. Capture, destroy /stronghold caps 2x faster.", "flags" => ["stronghold_cap_2x"]],
        "terminator" => ["name" => "Terminator", "desc" => "A T-70 hunter-killer robot engineered to exterminate all Cosmonauts. Negate 50% Shockwave, Ragdoll, Rocket Escape. % chance to apply Teleblock (6s). SPEED IV.", "flags" => ["shockwave_negation_50", "ragdoll_negation_50", "rocket_escape_negation_50", "speed_4"]],
        "thanos" => ["name" => "Thanos", "desc" => "Thanos? Oh yes. +5% DMG. Lava Strider I. Immune to Natures Wrath. 100% chance to negate enemy's Phoenix. 6.66% Holy White Scroll negation.", "out" => 0.05, "flags" => ["lava_strider", "immune_nature_wrath", "phoenix_negation_100", "holy_scroll_negation_6_66"]],
        "turkey" => ["name" => "Turkey", "desc" => "Stay nimble and fast, or the Pilgrims will catch and cook you! +2% Dodge.", "dodge" => 0.02],
        "vengeance" => ["name" => "Vengeance", "desc" => "The ultimate punishment inflicted to all enemies in retaliation for their extreme tactics. Immune to Abyssal Stronghold perks.", "flags" => ["immune_abyssal_stronghold"]],
        "zeus" => ["name" => "Zeus", "desc" => "Channel the powers of the King of the Greek Gods. Immune to Nature Wrath.", "flags" => ["immune_nature_wrath"]],
    ];

    public const MAX_MASKS_PER_HELMET = 5;

    /** @return array<string, array<string, mixed>> */
    public static function all(): array{ return self::MASKS; }

    /** @return array<string, mixed>|null */
    public static function get(string $id): ?array{ return self::MASKS[strtolower(trim($id))] ?? null; }

    public static function normalize(string $name): ?string{
        $key = strtolower(trim($name));
        $key = str_replace([" ", "-", "'"], ["_", "_", ""], $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? "";
        if(isset(self::MASKS[$key])){ return $key; }
        foreach(self::MASKS as $id => $mask){
            if(strtolower($mask["name"]) === strtolower(trim($name))){ return $id; }
        }
        return null;
    }
}
