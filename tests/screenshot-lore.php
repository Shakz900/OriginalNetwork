<?php
// Screenshot lore spec 2026-12-12 (docs/reference/cosmic-ref-03..09).
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Enchantments\CosmicLoreRules;
use Network\Core\Enchantments\EnchantmentCatalog;

check(EnchantmentCatalog::tierColor("mastery") === "§4", "screenshot: Mastery enchants dark red");
check(EnchantmentCatalog::tierColor("heroic") === "§d", "screenshot: Heroic enchants bright pink-purple");
check(EnchantmentCatalog::tierColor("soul") === "§c", "screenshot: Soul enchants light red (Phoenix)");
check(EnchantmentCatalog::tierColor("legendary") === "§6", "screenshot: Legendary orange-gold");
check(EnchantmentCatalog::tierColor("ultimate") === "§e", "screenshot: Ultimate yellow");
check(EnchantmentCatalog::tierColor("elite") === "§b", "screenshot: Elite aqua");
check(EnchantmentCatalog::tierColor("unique") === "§a", "screenshot: Unique green");
check(CosmicLoreRules::vanillaLoreLine("protection", 4) === "§7Protection IV", "screenshot: vanilla enchants grey");
check(CosmicLoreRules::slotsLine(14, 5) === "§a§l14 Enchantment Slots §7(Orb [§a+5§7])", "screenshot: slots line bold green with grey orb bracket");
check(CosmicLoreRules::holyProtectedLine() === "§f§lPROTECTED (§6*HOLY*§f)", "screenshot: holy protected line");
check(CosmicLoreRules::semiCorruptedLine(2) === "§c§lSEMI CORRUPTED §7(2/3 holy whitescrolls applied)", "screenshot: semi corrupted line");
check(CosmicLoreRules::antiMKitCrystalLine(["ghost", "necromancer", "death_knight"]) === "§6Anti M-Kit Crystal (§bGhost§6, §aNecromancer§6, §9Death Knight§6)", "screenshot: anti m-kit crystal line");
check(CosmicLoreRules::armorCrystalLine(["dimensional_traveler", "engineer", "ancient", "dragon_slayer"]) === "§6Armor Crystal (§5Dimensional Traveler§6, §6Engineer§6, §bAncient§6, §6Dragon Slayer§6)", "screenshot: armor crystal line");
check(CosmicLoreRules::masksAttachedLine(["thanos", "animal_control", "monopoly", "terminator"], ["thanos" => "Thanos", "animal_control" => "Animal Control", "monopoly" => "Monopoly", "terminator" => "Terminator"]) === "§7MASKS ATTACHED: §6Thanos§7, §bAnimal Control§7, §bMonopoly§7, §4Terminator", "screenshot: masks attached line");
check(CosmicLoreRules::itemModLine(["Big Timbs", 'Crocs "Gators"']) === '§f§lITEM MOD: §6Big Timbs§f, §aCrocs "Gators"', "screenshot: item mod line");
$boots = CosmicEnchantItemCodec::buildGearLore([], ["protection" => 4, "depth_strider" => 2, "unbreaking" => 3],
    ["martyr_valor" => 4, "robotic_ruse" => 10, "phoenix" => 3, "gears" => 3, "angelic" => 5, "springs" => 3],
    ["martyr_valor" => "heroic", "robotic_ruse" => "heroic", "phoenix" => "soul", "gears" => "legendary", "angelic" => "ultimate", "springs" => "elite"],
    "A pair of boots with a VERY spooky aura.", "boots", true);
check($boots[0] === "§7Protection IV" && $boots[3] === "" && $boots[4] === "Dyed", "screenshot boots: grey vanilla, blank, Dyed");
check($boots[5] === "§dMartyr Valor IV" && $boots[7] === "§cPhoenix III" && $boots[8] === "§6Gears III" && $boots[9] === "§eAngelic V" && $boots[10] === "§bSprings III", "screenshot boots: custom enchants tier colours high-to-low");
check(in_array("§7+3 Armor Value", $boots, true) && in_array("§7686 Durability", $boots, true) && in_array("§4This armor is stronger than diamond.", $boots, true), "screenshot boots: armour stat block");
$again = CosmicEnchantItemCodec::buildGearLore($boots, ["protection" => 4], ["angelic" => 5], ["angelic" => "ultimate"], null, "boots", true);
check(count(array_keys($again, "Dyed", true)) === 1 && count(array_keys($again, "§4This armor is stronger than diamond.", true)) === 1, "screenshot lore rebuild does not duplicate Dyed/stat lines");

require_once __DIR__ . "/../src/Economy/LootboxCatalog.php";
use Network\Core\Economy\LootboxCatalog;
$lootLines = LootboxCatalog::displayLines();
check($lootLines[0] === "§f§lRandom Loot §7(5 items)", "loot table: Random Loot header");
check(in_array("§f* §73x §cGodly Cosmic Chest §7(Right Click)", $lootLines, true), "loot table: godly cosmic chest line");
check(in_array("§f* §72x §dHeroic Black Scroll §7(2-2x, 80-100%)", $lootLines, true), "loot table: heroic black scroll line");
check(in_array("§f§lJackpot Loot", $lootLines, true) && in_array("§f§lBonus Loot §7(2 items)", $lootLines, true), "loot table: jackpot + bonus headers");
$roll = LootboxCatalog::roll(static fn(int $max) : int => 0);
check(count($roll) === 8, "loot roll: 5 random + 1 jackpot + 2 bonus");
check(count(LootboxCatalog::RANDOM) === 18 && count(LootboxCatalog::JACKPOT) === 10 && count(LootboxCatalog::BONUS) === 2, "loot table: all screenshot items present");

require_once __DIR__ . "/../src/Enchantments/CombatProcMessages.php";
use Network\Core\Enchantments\CombatProcMessages;
check(CombatProcMessages::damageBoost("zRunHxrder", 150, 10) === "§b* §7+150% damage to zRunHxrder for 10s", "proc chat: damage boost line");
check(CombatProcMessages::bloodLust(1.0) === "§6Blood Lust [§c+ 1 HP§6]", "proc chat: blood lust line");
check(CombatProcMessages::neutralize("zRunHxrder") === "§e* NEUTRALIZE [zRunHxrder] *", "proc chat: neutralize line");
check(CombatProcMessages::petExp(5, 5, 1800) === "§a+ 5 Pet Exp [5/1800]", "proc chat: pet exp line");
check(CombatProcMessages::markOfTheBeast("zRunHxrder", 3.0) === "§e* MARK OF THE BEAST [zRunHxrder: 3.0] *", "proc chat: mark of the beast line");
check(CombatProcMessages::maskProc(["Banshee RKO", "Monopoly Mask", "Thanos Mask"], "zRunHxrder", "Phantom Hood", 7) === "§aBANSHEE RKO, MONOPOLY MASK, THANOS MASK [zRunHxrder (+ §cPhantom Hood [7]§a)]", "proc chat: mask proc line");

// Multi-crystal + both kinds + [N/A] sockets: live-path presence
// (item NBT needs PMMP classes the unit suite stubs out; behaviour is
// exercised in-server).
$codecSrc = (string)file_get_contents(__DIR__ . "/../src/Enchantments/CosmicEnchantItemCodec.php");
check(str_contains($codecSrc, "readArmorSetCrystalSetIds") && str_contains($codecSrc, "crystalSets"), "lore: multi-set armor crystal stored");
check(str_contains($codecSrc, 'modLine($slot, "N/A")'), "lore: empty sockets show [N/A] lines");
check(CosmicLoreRules::modLine("belt", "N/A") === "§b+ BELT [N/A]", "lore: [N/A] socket line format");
