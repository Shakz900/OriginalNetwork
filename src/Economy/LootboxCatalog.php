<?php

declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * Screenshot loot table (docs/reference/cosmic-ref-01-2026-12-12.jpg):
 * "Random Loot (5 items)" / "Jackpot Loot" / "Bonus Loot (2 items)",
 * lines "* 3x Item Name (Right Click)" with the item name in its colour.
 * Pure data + display; LootboxService grants the real items.
 *
 * Entry: [count, display (with § codes), grant id, note]
 */
final class LootboxCatalog{

    public const RANDOM_PICKS = 5;
    public const JACKPOT_PICKS = 1;
    public const BONUS_PICKS = 2;

    public const RANDOM = [
        [3, "§cGodly Cosmic Chest", "godly_cosmic_chest", "Right Click"],
        [1, "§cLover Mask", "mask:lover", null],
        [1, "§cRandom Titan Attribute Lootbox", "titan_lootbox", null],
        [1, "§fItem Mod (§aCrocs \"Gators\"§f)", "item_mod:crocs_gators", null],
        [1, "§fItem Mod (§dPower Core§f)", "item_mod:power_core", null],
        [1, "§5Soul Pearl", "soul_pearl", null],
        [2, "§dHeroic Black Scroll", "heroic_black_scroll", "2-2x, 80-100%"],
        [1, "§6Titan Attribute Extractor", "titan_extractor", null],
        [1, "§dLucky Dust Lootbox", "lucky_dust_lootbox", null],
        [1, "§eAether Fairy Pet §7[LVL 5]", "pet:aether_fairy:5", null],
        [1, "§cSoul Gem §6[7500]", "soul_gem:7500", null],
        [3, "§6Ghast Totem", "ghast_totem", null],
        [1, "§fItem Mod (§eCowboy Boots§f)", "item_mod:cowboy_boots", null],
        [1, "§dHeroic Equipment Lootbox Generator", "heroic_equipment_generator", null],
        [1, "§f** §dRandom Heroic Book §f**", "heroic_book", null],
        [1, "§6Mystery Lootbox", "mystery_lootbox", "Right-Click"],
        [1, "§fItem Mod (§aNorth Star§f)", "item_mod:north_star", null],
        [5, "§6Snowman §eSpawner", "spawner:snowman", null],
    ];

    public const JACKPOT = [
        [1, "§6Random Anti M-Kit Crystal Generator", "anti_mkit_generator", null],
        [1, "§6Titan Attribute Booster", "titan_booster", null],
        [3, "§cSoul Lure", "soul_lure", null],
        [1, "§f*** §4Admin PVP Essentials Kit §f***", "admin_pvp_kit", null],
        [1, "§f** §cValentines 2021 §dItem Mod Capsule §f**", "valentines_capsule", null],
        [1, "§fItem Mod (§aNorth Star§f, §6Flaming Halo§f)", "item_mod:north_star+flaming_halo", null],
        [1, "§bCosmonaut §dEnchantment §bTable", "cosmonaut_table", null],
        [7, "§bCosmo§d-Slot §bBot §fTicket", "slot_ticket", null],
        [1, "§9-?+ §bAstronomous Mystery Crate §9+?-", "astronomous_crate", null],
        [1, "§eRandom Half (§f*** §eCOSMIC CRATE: §aSPRING BREAK 2021 §f***§e)", "spring_break_half", null],
    ];

    public const BONUS = [
        [1, "§dRandom §cLove §dTitle §c<3", "love_title", null],
        [1, "§f¡¡§dHeroic§f¡¡ §bCosmo§d-Slot §bBot §fTicket", "heroic_slot_ticket", null],
    ];

    /** @return string[] display lines exactly as the screenshot table */
    public static function displayLines() : array{
        $lines = ["§f§lRandom Loot §7(" . self::RANDOM_PICKS . " items)"];
        foreach(self::RANDOM as $e){ $lines[] = self::line($e); }
        $lines[] = "§f§lJackpot Loot";
        foreach(self::JACKPOT as $e){ $lines[] = self::line($e); }
        $lines[] = "§f§lBonus Loot §7(" . self::BONUS_PICKS . " items)";
        foreach(self::BONUS as $e){ $lines[] = self::line($e); }
        return $lines;
    }

    private static function line(array $e) : string{
        $line = "§f* §7" . $e[0] . "x " . $e[1];
        if($e[3] !== null){ $line .= " §7(" . $e[3] . ")"; }
        return $line;
    }

    /**
     * Roll the chest: 5 distinct Random, 1 Jackpot, 2 Bonus (both).
     * @param callable(int):int $rng
     * @return array<int, array> entries
     */
    public static function roll(?callable $rng = null) : array{
        $rng ??= static fn(int $max) : int => random_int(0, $max - 1);
        return array_merge(
            self::pick(self::RANDOM, self::RANDOM_PICKS, $rng),
            self::pick(self::JACKPOT, self::JACKPOT_PICKS, $rng),
            self::pick(self::BONUS, self::BONUS_PICKS, $rng),
        );
    }

    private static function pick(array $pool, int $count, callable $rng) : array{
        $pool = array_values($pool);
        $out = [];
        $target = min($count, count($pool));
        while(count($out) < $target){
            $i = $rng(count($pool));
            $out[] = $pool[$i];
            array_splice($pool, $i, 1);
        }
        return $out;
    }
}
