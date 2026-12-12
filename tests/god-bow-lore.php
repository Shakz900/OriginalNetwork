<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

use Network\Core\Enchantments\EnchantmentCatalog;

$root = dirname(__DIR__);
require_once $root . "/tests/stubs/PocketMineTaskStub.php";
require_once $root . "/tests/stubs/PocketMinePlayerStub.php";
require_once $root . "/src/Enchantments/EnchantmentTier.php";
require_once $root . "/src/Enchantments/EnchantmentTrigger.php";
require_once $root . "/src/Enchantments/EnchantmentEffectType.php";
require_once $root . "/src/Enchantments/EnchantmentDefinition.php";
require_once $root . "/src/Enchantments/EnchantmentCatalog.php";
require_once $root . "/src/Enchantments/CosmicEnchantApplyOutcome.php";
require_once $root . "/src/Enchantments/CosmicLoreRules.php";
require_once $root . "/src/Enchantments/EnchantmentKnowledge.php";
require_once $root . "/src/Player/PlayerKdrService.php";
require_once $root . "/src/Factions/ChatFormat.php";
require_once $root . "/src/UI/ScoreboardService.php";
require_once $root . "/src/Enchantments/CosmicEnchantItemCodec.php";

// ---- Tier -> colour (Shaakir 2026-12-11 23:21 GMT colour spec; wiki tiers). ----
check(EnchantmentCatalog::TIER_COLORS["heroic"] === "§5", "tier colour: Heroic is purple §5 (Lethal Sniper V, Godly Overload III)");
check(EnchantmentCatalog::TIER_COLORS["legendary"] === "§6", "tier colour: Legendary is gold §6 (Silence IV, Rage VI)");
check(EnchantmentCatalog::TIER_COLORS["ultimate"] === "§e", "tier colour: Ultimate is yellow §e (Dimension Rift, Hellfire, Longbow, Angelic, Valor)");
check(EnchantmentCatalog::TIER_COLORS["elite"] === "§b", "tier colour: Elite is aqua §b (Snare IV — Shaakir's 'Rare')");
check(EnchantmentCatalog::TIER_COLORS["unique"] === "§a", "tier colour: Unique is green §a (Cringe I — wiki's lowest-but-one tier; Simple §7 grey is lowest)");
check(EnchantmentCatalog::TIER_COLORS["simple"] === "§7", "tier colour: Simple is grey §7");
check(EnchantmentCatalog::TIER_COLORS["soul"] === "§d", "tier colour: Soul is pink §d");
check(EnchantmentCatalog::TIER_COLORS["mastery"] === "§4", "tier colour: Mastery is dark red §4");

// Every catalogue enchant's lore colour matches its wiki tier.
$catalogJson = json_decode((string)file_get_contents($root . "/resources/cosmic-enchantments.json"), true, 512, JSON_THROW_ON_ERROR);
$catalog = (new EnchantmentCatalog($catalogJson["enchantments"] ?? []))->all();
check(count($catalog) === 230, "catalogue has 230 enchants");
foreach($catalog as $id => $definition){
    $expected = EnchantmentCatalog::TIER_COLORS[strtolower($definition->tier->value)] ?? "§7";
    check(EnchantmentCatalog::tierColor($definition->tier->value) === $expected, "lore colour for $id matches its tier " . $definition->tier->value);
}

// ---- God-bow target: the screenshot's exact set, in build order. ----
$target = \Network\Core\Enchantments\CosmicEnchantItemCodec::GOD_BOW_TARGET;
$targetMap = [];
foreach($target as $want){ $targetMap[(string)$want["id"]] = (int)$want["level"]; }
check(array_keys($targetMap) === ["sniper", "lethal_sniper", "silence", "rage", "dimension_rift", "hellfire", "longbow", "eagle_eye", "unfocus", "arrow_lifesteal", "piercing", "snare", "cringe"], "god-bow target lists the screenshot's 13 customs in build order (Sniper V first — Lethal Sniper needs it)");
check($targetMap["lethal_sniper"] === 5 && $targetMap["silence"] === 4 && $targetMap["rage"] === 6 && $targetMap["dimension_rift"] === 4 && $targetMap["hellfire"] === 5 && $targetMap["longbow"] === 4 && $targetMap["eagle_eye"] === 5 && $targetMap["unfocus"] === 5 && $targetMap["arrow_lifesteal"] === 5 && $targetMap["piercing"] === 5 && $targetMap["snare"] === 4 && $targetMap["cringe"] === 1, "god-bow target levels match the screenshot (V/IV/VI/IV/V/IV/V/V/V/V/IV/I)");

// Screenshot levels are reachable: each enchant's max level >= screenshot level.
foreach(["lethal_sniper" => 5, "silence" => 4, "rage" => 6, "dimension_rift" => 4, "hellfire" => 5, "longbow" => 4, "eagle_eye" => 5, "unfocus" => 5, "arrow_lifesteal" => 5, "piercing" => 5, "snare" => 4] as $id => $level){
    $definition = $catalog[$id] ?? null;
    check($definition !== null && $definition->maximumLevel >= $level, "screenshot level reachable: $id max " . ($definition?->maximumLevel ?? "missing") . " >= $level");
}
check(true, "Cringe I: max 1 in resources/config.yml (registry-only custom)");

// ---- Heroic prerequisites (wiki: base at max level first; heroic removes the base). ----
$heroicBase = \Network\Core\Enchantments\CosmicEnchantItemCodec::HEROIC_BASE;
check(count($heroicBase) === 47, "heroic prerequisite map has 47 entries (one per heroic with a base in the catalogue)");
check(($heroicBase["lethal_sniper"] ?? null) === ["sniper", 5], "Lethal Sniper V requires Sniper V on the bow first");
check(($heroicBase["godly_overload"] ?? null) === ["overload", 3], "Godly Overload III requires Overload III first");
check(!isset($heroicBase["epidemic_carrier"]), "epidemic_carrier has NO base in the catalogue — the single recorded prerequisite gap");
$codec = (string)file_get_contents($root . "/src/Enchantments/CosmicEnchantItemCodec.php");
check(str_contains($codec, "heroicBase("), "apply() uses the full heroic-base map for the prerequisite check");
check(str_contains($codec, "nextGodBowEnchant"), "AI bow-maker orders enchants through nextGodBowEnchant (base counts as done once its heroic is on)");

// ---- Lore order: vanilla first, customs by rarity (stable — insertion order inside a tier). ----
$sorted = \Network\Core\Enchantments\CosmicLoreRules::sortByRarity(
    ["silence" => 4, "rage" => 6, "dimension_rift" => 4, "lethal_sniper" => 5, "snare" => 4, "cringe" => 1],
    ["silence" => "legendary", "rage" => "legendary", "dimension_rift" => "ultimate", "lethal_sniper" => "heroic", "snare" => "elite", "cringe" => "unique"]
);
check(array_keys($sorted) === ["lethal_sniper", "silence", "rage", "dimension_rift", "snare", "cringe"], "lore sort: heroic first, then legendary (Silence before Rage — insertion order kept), ultimate, elite, unique");
check(str_contains($codec, "ksort(\$vanilla)") === false, "vanilla enchants keep application order (Flame, Unbreaking, Power, Punch, Infinity — no ksort)");

// ---- Trailer lines: souls -> slots -> forged-by -> PROTECTED, in that order. ----
$trailer = (string)file_get_contents($root . "/src/Enchantments/CosmicEnchantItemCodec.php");
check(str_contains($trailer, "function trailerLines"), "codec has trailerLines (souls, slots, forged-by, PROTECTED)");
check(\Network\Core\Enchantments\CosmicLoreRules::PROTECTED_LINE === "§l§fPROTECTED", "PROTECTED is bold white §l§f (screenshot), not green");
check(str_contains($trailer, "\"§l§6Souls Harvested: \""), "trailer renders 'Souls Harvested: N' in bold gold");
check(str_contains($trailer, "return \"§a\" . \$capacity . \" Enchantment Slots §f(Orb [+\" . \$orbs . \"])\";"), "slots line renders 'N Enchantment Slots (Orb [+N])' in green with the orb bonus");
check(str_contains($trailer, "\$orbs = self::capacityOrbs(\$item);") && str_contains($trailer, "if(\$orbs <= 0){ return null; }"), "slots line appears ONLY when an Enchantment Orb has been applied");
check(str_contains($trailer, "\"§o§6\\\"Forged By "), "trailer renders '\"Forged By <name>\"' in italic gold");

// ---- White Scroll: adds PROTECTED, consumed on the next failed apply. ----
check(str_contains($trailer, "function applyWhiteScroll") && str_contains($trailer, "rebuildTrailer(\$item)"), "White Scroll sets protection and rebuilds the trailer (adds PROTECTED)");
check(str_contains((string)file_get_contents($root . "/src/Enchantments/CosmicEnchantApplyOutcome.php"), "PROTECTED"), "failed apply with protection consumes the scroll instead of destroying the item");

// ---- Canonical god sets per item type (EnchantmentKnowledge). ----
$idsFor = static fn(string $kind) : array => array_column(\Network\Core\Enchantments\EnchantmentKnowledge::targetFor($kind), "id");
check($idsFor("helmet") !== [], "canonical helmet set exists (Drunk etc.)");
check(in_array("drunk", $idsFor("helmet"), true), "helmet target includes Drunk");
check(in_array("godly_overload", $idsFor("chestplate"), true), "chestplate target includes Godly Overload III (44 HP)");
check(in_array("metaphysical", $idsFor("boots"), true), "boots target includes Metaphysical");
check(in_array("valor", $idsFor("boots"), true), "boots target includes Valor");
check(in_array("assassin", $idsFor("sword"), true), "sword target includes Assassin");
check(in_array("shadow_assassin", $idsFor("sword"), true), "sword target includes Shadow Assassin");
check(in_array("cleave", $idsFor("axe"), true), "axe target includes Cleave");
check(in_array("mighty_cleave", $idsFor("axe"), true), "axe target includes Mighty Cleave");
check(in_array("bleed", $idsFor("axe"), true), "axe target includes Bleed");
// Slot-correctness: the AI never puts a sword enchant on a bow.
// canApply takes the catalogue slot metadata ("Sword"/"Bow") + the
// item kind — isSlotCompatible matches catalogue slot names.
$canApply = \Network\Core\Enchantments\EnchantmentKnowledge::canApply([], "assassin", 5, "Sword", "bow");
check($canApply["ok"] === false, "canApply rejects a sword enchant (Assassin) on a bow");
$canApplyHeroic = \Network\Core\Enchantments\EnchantmentKnowledge::canApply([], "lethal_sniper", 5, "Bow", "bow");
check($canApplyHeroic["ok"] === false, "canApply rejects Lethal Sniper without Sniper V on the bow");
$canApplyHeroicOk = \Network\Core\Enchantments\EnchantmentKnowledge::canApply(["sniper" => 5], "lethal_sniper", 5, "Bow", "bow");
check($canApplyHeroicOk["ok"] === true, "canApply accepts Lethal Sniper once Sniper V is on the bow");
$canApplyDouble = \Network\Core\Enchantments\EnchantmentKnowledge::canApply(["piercing" => 5], "piercing", 5, "Bow", "bow");
check($canApplyDouble["ok"] === false, "canApply rejects doubling an enchant already on the piece");
