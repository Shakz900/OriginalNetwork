<?php
declare(strict_types=1);

namespace Network\Core\Player;

/**
 * CosmicPE Inventory Pets — catalogue.
 *
 * Source: wiki.cosmicpe.me/wiki/Inventory_Pets (fetched 2026-12-11). Names,
 * max levels and ability text are wiki facts. What the wiki does NOT publish:
 * - XP gained per use ("each pet gains a unique amount of experience upon
 *   use, depending on its individual mechanics" — no numbers given).
 * - How level changes duration/cooldown/effect size.
 * - Cooldown lengths, activation conditions beyond right-click, prices.
 * Those are PLUGIN DEFAULTS here and are labelled as such in the code and in
 * docs/PETS-JACKPOT-RAID.md: xpPerUse 10–25 by pet, xp to level up
 * 100 x current level, cooldown = base 60–300s minus 5s/level (min 30s),
 * effect duration = base + 2s/level. Magnitudes that the wiki DOES publish
 * (e.g. Aether Fairy -5% incoming damage, Demonic Impling +5% outgoing,
 * Banshee 1.5x damage, Snowman polymorph 14s) are used verbatim.
 *
 * Pure data: no PocketMine dependency, covered by tests/run.php.
 */
final class InventoryPetCatalog{
    public const CATEGORY_COMBAT = "combat";
    public const CATEGORY_DEFENSIVE = "defensive";
    public const CATEGORY_UTILITY = "utility";
    public const CATEGORY_PROGRESSION = "progression";

    /** @var array<string, array<string, mixed>> */
    public const PETS = [
        "abominable_snowman" => ["name" => "Abominable Snowman", "max_level" => 3, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "polymorph", "duration" => 14, "detail" => "Transform target player into a harmless, immobile snowman for 14s. Any melee damage breaks the spell."]],
        "aether_fairy" => ["name" => "Aether Fairy", "max_level" => 5, "category" => self::CATEGORY_DEFENSIVE, "xp_per_use" => 10, "cooldown" => 90, "effect" => ["kind" => "damage_reduction", "percent" => 5, "duration" => 30, "detail" => "Aether Fairy buff for 30s: -5% incoming damage. Does not stack."]],
        "alchemist" => ["name" => "Alchemist", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 20, "cooldown" => 300, "effect" => ["kind" => "loot_spawn", "count" => 3, "detail" => "Spawns up to 3x items from the Alchemist /vkit (LVL: 1) loot table."]],
        "anti_teleblock" => ["name" => "Anti Teleblock", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 60, "effect" => ["kind" => "cleanse_teleblock", "detail" => "Removes [Teleblock]."]],
        "arcane_creeper" => ["name" => "Arcane Creeper", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "summon_creeper_arcane", "detail" => "Spawn an Arcane Creeper that deletes Enchantment Tables, Daylight Sensors, Stairs and Slabs."]],
        "banner" => ["name" => "Banner", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 120, "effect" => ["kind" => "place_banner", "detail" => "Place /f banner at current location (no soul cost)."]],
        "banshee" => ["name" => "Banshee", "max_level" => 10, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 25, "cooldown" => 300, "effect" => ["kind" => "rko", "multiplier" => 1.5, "duration" => 8, "detail" => "[RKO]: 1.5x DMG to all players (8s), immune to Freezes (8s), Gears V (8s), AoE (8x8) Silence IV (8s), negates enemy Phoenix (5s) and Holy White Scrolls (5s)."]],
        "blackscroll" => ["name" => "Blackscroll", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 15, "cooldown" => 60, "effect" => ["kind" => "next_blackscroll_bonus", "percent" => 1, "detail" => "+1% success rate on the next blackscroll / heroic blackscroll used."]],
        "blacksmith" => ["name" => "Blacksmith", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "repair_all", "detail" => "Fixes all of your active equipment."]],
        "bless" => ["name" => "Bless", "max_level" => 5, "category" => self::CATEGORY_DEFENSIVE, "xp_per_use" => 10, "cooldown" => 180, "effect" => ["kind" => "bless", "detail" => "Instant /bless."]],
        "bloodhound" => ["name" => "Bloodhound", "max_level" => 6, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 20, "cooldown" => 180, "effect" => ["kind" => "tag", "multiplier" => 1.5, "duration" => 10, "detail" => "[Tag]: auto-/f focus target, Anti-Bless Slowness I (10s), Silence target (10s), 1.5x DMG to target (10s), target visible on /near (30s), target cannot use Titan Pet (10s)."]],
        "crystal_golem" => ["name" => "Crystal Golem", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 15, "cooldown" => 60, "effect" => ["kind" => "next_crystal_bonus", "percent" => 0.5, "detail" => "+0.5% application chance per level (up to +5% at Lv 10) on the next Armor Set Crystal applied."]],
        "cursed_block" => ["name" => "Cursed Block", "max_level" => 3, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "curse_area", "duration" => 10, "detail" => "All blocks in a 3x3 area become Cursed for 10s: removes enemy Jump Boost and Speed, +10% outgoing damage while enemies stand on them."]],
        "demonic_impling" => ["name" => "Demonic Impling", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 10, "cooldown" => 90, "effect" => ["kind" => "damage_boost", "percent" => 5, "duration" => 30, "detail" => "Demonic Impling buff for 30s: +5% outgoing damage. Does not stack."]],
        "enchanter" => ["name" => "Enchanter", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 15, "cooldown" => 60, "effect" => ["kind" => "next_enchant_bonus", "percent" => 1, "detail" => "+1% success rate on the next enchantment book applied."]],
        "evolution" => ["name" => "Evolution", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 20, "cooldown" => 300, "effect" => ["kind" => "vkit_level", "detail" => "Increases level of lowest /vkit by 1, with a 1% chance to double level up."]],
        "exploding_turkey" => ["name" => "Exploding Turkey", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "explosive_turkey", "duration" => 2, "detail" => "Shoots an Explosive Turkey that detonates on contact: Knockback I and Freeze (2s) to enemies within a 3x3 radius."]],
        "feign_death" => ["name" => "Feign Death", "max_level" => 4, "category" => self::CATEGORY_DEFENSIVE, "xp_per_use" => 10, "cooldown" => 180, "effect" => ["kind" => "feign_death", "detail" => "Fake your own death. [Feign Death]."]],
        "fiery_spirit" => ["name" => "Fiery Spirit", "max_level" => 4, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 60, "effect" => ["kind" => "reduce_silence", "seconds" => 4, "detail" => "Reduces any active Silence/Blackout effect duration by 4s."]],
        "gaia" => ["name" => "Gaia", "max_level" => 4, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "nature_wrath", "detail" => "Call upon the wrath of Nature. [Nature Wrath I] (50% duration)."]],
        "jailbreak" => ["name" => "Jailbreak", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "summon_arcane_tnt", "detail" => "Spawns 1x Arcane TNT in a random 3x3 radius around the caster. Arcane TNT deletes Enchantment Tables, Daylight Sensors, Stairs and Slabs."]],
        "lava_elemental" => ["name" => "Lava Elemental", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 120, "effect" => ["kind" => "fill_lava", "count" => 32, "detail" => "Fills up to 32x empty buckets into lava, +25x Fat Bucket charges to all Fat Buckets."]],
        "loyal_goblin" => ["name" => "Loyal Goblin", "max_level" => 3, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 60, "effect" => ["kind" => "remove_soul_tether", "detail" => "Removes any active Soul Tether effect."]],
        "raid_creeper" => ["name" => "Raid Creeper", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "summon_raid_creeper", "detail" => "Spawn a Raid Creeper (Lucky + Tactical) with 100% Spawner Drop Rate."]],
        "sell_bot" => ["name" => "Sell Bot", "max_level" => 3, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 60, "effect" => ["kind" => "autosell", "duration" => 60, "detail" => "Automatically /sell all items you pick up for the next 1 minute."]],
        "shackled_golem" => ["name" => "Shackled Golem", "max_level" => 4, "category" => self::CATEGORY_DEFENSIVE, "xp_per_use" => 10, "cooldown" => 120, "effect" => ["kind" => "knockback_immunity", "duration" => 11, "detail" => "Immune to (almost) all knockback for 11s."]],
        "skrrt" => ["name" => "Skrrt", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 20, "cooldown" => 180, "effect" => ["kind" => "skrrt", "duration" => 2, "detail" => "[Skrrt]: freezes enemies within 16x16 (2s), disables /fly, combat-tags enemies, Gears V (2s), invulnerable (2s), cannot attack (2s)."]],
        "smite" => ["name" => "Smite", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "smite", "duration" => 1, "detail" => "Casts a powerful /smite at the target entity; players hit are frozen in place for 1.25s."]],
        "stitches" => ["name" => "Stitches", "max_level" => 4, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "silence_pets", "duration" => 22, "detail" => "Silence nearby enemy pets: enemies cannot use pets in an 8x8 radius for 22s."]],
        "tesla" => ["name" => "Tesla", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 15, "cooldown" => 120, "effect" => ["kind" => "no_soul_cost", "duration" => 5, "detail" => "Removes all soul costs from any action for 5s."]],
        "titan" => ["name" => "Titan", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 25, "cooldown" => 300, "effect" => ["kind" => "unbreakable", "duration" => 10, "detail" => "[Unbreakable]: immune to Freezes (10s) and Teleblock (10s), -50% incoming DMG (10s), 1.25x DMG (10s), Gears IV (20s), Shockwave II, clears all Freezes, automatic /fix all."]],
        "vile_creeper" => ["name" => "Vile Creeper", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "summon_vile_creeper", "duration" => 5, "detail" => "Spawn a Vile Creeper: corrupts the area it explodes in, applying [Rot and Decay V] for 5 seconds."]],
        "warlock" => ["name" => "Warlock", "max_level" => 6, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 20, "cooldown" => 180, "effect" => ["kind" => "demonic_gateway", "detail" => "Call upon the evil forces of [Demonic Gateway I]."]],
        "water_elemental" => ["name" => "Water Elemental", "max_level" => 10, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 10, "cooldown" => 120, "effect" => ["kind" => "fill_water", "detail" => "Fills empty buckets in your inventory into water."]],
        "witcher" => ["name" => "Witcher Pet", "max_level" => 5, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 20, "cooldown" => 180, "effect" => ["kind" => "witcher", "duration" => 10, "detail" => "[WITCHER]: immune to (almost) all knockback (10s), Teleblocks enemies in 8x8 (10s), freezes enemies in 8x8 (1s), negates enemy Ragdoll in 8x8 (5s), silences enemy Soul Enchants in 8x8 (5s)."]],
        "world_destroyer" => ["name" => "World Destroyer", "max_level" => 6, "category" => self::CATEGORY_COMBAT, "xp_per_use" => 20, "cooldown" => 300, "effect" => ["kind" => "dimensional_cage", "duration" => 3, "detail" => "Summon the power of Yijki's [Dimensional Cage] ability (3s)."]],
        "xp_booster" => ["name" => "XP Booster", "max_level" => 10, "category" => self::CATEGORY_PROGRESSION, "xp_per_use" => 15, "cooldown" => 60, "effect" => ["kind" => "xp_boost", "multiplier" => 1.425, "duration" => 300, "detail" => "Gain a 1.425x Vanilla XP increase for 5 minutes."]],
        "yijki_controller" => ["name" => "Yijki Controller", "max_level" => 5, "category" => self::CATEGORY_UTILITY, "xp_per_use" => 15, "cooldown" => 180, "effect" => ["kind" => "yijki_randomize", "detail" => "Randomizes the current ability + weakness of any Yijki Boss nearby."]],
    ];

    public static function exists(string $id) : bool{ return isset(self::PETS[$id]); }

    public static function get(string $id) : ?array{ return self::PETS[$id] ?? null; }

    /** @return array<string, array<string, mixed>> */
    public static function all() : array{ return self::PETS; }

    /** @return array<string, array<string, mixed>> */
    public static function byCategory(string $category) : array{
        return array_filter(self::PETS, static fn(array $p) : bool => $p["category"] === $category);
    }

    public static function count() : int{ return count(self::PETS); }

    /** PLUGIN DEFAULT: XP to go from $level to $level+1. Wiki publishes no numbers. */
    public static function xpForNextLevel(int $level) : int{ return max(1, 100 * max(1, $level)); }

    /** PLUGIN DEFAULT: cooldown shrinks 5s per level, floor 30s. Wiki publishes no cooldowns. */
    public static function cooldownFor(string $id, int $level) : int{
        $pet = self::PETS[$id] ?? null;
        if($pet === null){ return 60; }
        return max(30, (int)$pet["cooldown"] - 5 * max(0, $level - 1));
    }

    /** PLUGIN DEFAULT: timed-effect duration grows 2s per level. Wiki publishes base durations only. */
    public static function durationFor(string $id, int $level) : int{
        $pet = self::PETS[$id] ?? null;
        if($pet === null){ return 0; }
        $base = (int)($pet["effect"]["duration"] ?? 0);
        return $base > 0 ? $base + 2 * max(0, $level - 1) : 0;
    }
}
