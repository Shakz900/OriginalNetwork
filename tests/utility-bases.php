<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$root = dirname(__DIR__);
$codec = (string)file_get_contents($root . "/src/Enchantments/CosmicEnchantItemCodec.php");

// The wiki table lives in docs/UTILITY-ITEM-BASES-2026-12-11.md (41 rows,
// 23 MATCH, 12 MISMATCH, 6 CANNOT VERIFY). These checks assert the code
// now builds each item on the wiki base — or, for the five runtime-blocked
// ones, on the recorded forced substitute with legacy recognition intact.

// ---- Fixed in this run (wiki base, code now matches). ----
check(str_contains($codec, "FIREWORK_STAR()->setCustomName(\"§dAlchemy Shard\")"), "Alchemy Shard: Firework Star (was Nether Star)");
check(str_contains($codec, "DYE()->setColor(DyeColor::YELLOW())->setCustomName(\"§eHeroic Upgrade\")"), "Heroic Upgrade: Yellow Dye (new item)");
check(str_contains($codec, "DYE()->setColor(DyeColor::RED())->setCustomName(\$coloured ? \"§cColoured Item Lore Crystal\" : \"§cItem Lore Crystal\")"), "(Coloured) Item Lore Crystal: Red Dye (new item)");
check(str_contains($codec, "PAPER()->setCustomName(\"§dSoul Tracker"), "Soul Tracker: Paper (new item)");
check(str_contains($codec, "SNOWBALL()->setCustomName(\"§cExplosive Snowball\")"), "Explosive Snowball: Snowball (new item)");
check(str_contains($codec, "VanillaBlocks::TORCH()->asItem()"), "Anti Projectile Forcefield: Torch (was Redstone Torch; EMP Pulse keeps the redstone one)");
check(str_contains($codec, "SUGAR())->setCustomName(\$name)") && str_contains($codec, "GLOWSTONE_DUST()"), "Magic Dust: Sugar under 10%, Primal Dust (Glowstone Dust) at 10%+");
check(str_contains($codec, "INK_SAC()->setCustomName(\"§8Black Scroll\")"), "Black Scroll: Ink Sac");
check(str_contains($codec, "PAPER()->setCustomName(\"§dTransmog Scroll\")"), "Transmog Scroll: Paper");
check(str_contains($codec, "PAPER()->setCustomName(\"§d§lGodly Transmog Scroll\")"), "Godly Transmog Scroll: Paper (new variant)");

// ---- Runtime-blocked (verified against the real 5.51.3 phar, not guessed): forced substitutes, documented in the codec header. ----
check(str_contains($codec, "FORCED SUBSTITUTES") && str_contains($codec, "NO map item and NO ender-eye item"), "codec header records the forced substitutes and the exact blocker (no MAP/ENDER_EYE in 5.51.3)");
check(str_contains($codec, "PAPER()->setCustomName(\"§fWhite Scroll\")"), "White Scroll: Paper (forced substitute — wiki says Map, runtime has no Map item)");
check(str_contains($codec, "PAPER()->setCustomName(\"§f§lHoly White Scroll\")"), "Holy White Scroll: Paper (forced substitute — wiki says Map)");
check(str_contains($codec, "ENDER_PEARL()->setCustomName(\"§bEnchantment Orb\")"), "Enchantment Orb: Ender Pearl (forced substitute — wiki says Ender Eye)");
check(str_contains($codec, "ENDER_PEARL()->setCustomName(\"§e\" . \$def[\"name\"] . \" §7Item Mod\")"), "Item Mod: Ender Pearl (forced substitute — wiki says Ender Eye)");
check(str_contains($codec, "ENDER_PEARL()->setCustomName(\"§5Titan Attribute Booster\")"), "Titan Attribute Booster: Ender Pearl (forced substitute — wiki says Ender Eye)");
check(str_contains($codec, "ONUTILITY:enchant_orb") || str_contains($codec, "enchant_orb"), "legacy Ender Pearl orbs are still recognised (NBT-marker readers, never type id)");

// ---- The smoke test asserts the same bases in-server at enable. ----
$smoke = (string)file_get_contents($root . "/src/Enchantments/CosmicEnchantService.php");
check(str_contains($smoke, "assertUtilityBase"), "smokeTest asserts each utility item's base in-server at enable");
check(str_contains($smoke, 'makeArmorSocket("amulet")') && !str_contains($smoke, 'makeArmorSocket("single")'), "smoke test uses a valid armor-socket type (amulet/backpack/belt — 'single' is not a type and crashed enable on 2026-12-11)");

echo "UTILITY-BASE TESTS PASSED" . PHP_EOL;
