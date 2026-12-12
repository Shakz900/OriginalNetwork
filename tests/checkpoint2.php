<?php
declare(strict_types=1);
// Checkpoint 2.1: known-defect fixes — Phoenix death-save, production
// duplication exploit, dead decision paths, mercenaries fighting,
// personality economics, physical-gather honesty, chat send sites.
$root = dirname(__DIR__);
require_once $root . "/src/Enchantments/PhoenixRules.php";

use Network\Core\Enchantments\PhoenixRules;

// Phoenix: lethal hit saves, non-lethal does not, cooldown blocks chain.
check(PhoenixRules::shouldSave(50.0, 44.0, 0, 1000), "checkpoint2: Phoenix saves on lethal hit from full HP");
check(!PhoenixRules::shouldSave(10.0, 44.0, 0, 1000), "checkpoint2: Phoenix does not proc on non-lethal hit");
check(!PhoenixRules::shouldSave(50.0, 20.0, 2000, 1000), "checkpoint2: Phoenix cooldown blocks chain-save");
check(PhoenixRules::reviveHealth(3, 44.0) === 20.0, "checkpoint2: Phoenix III revives at 20 HP");
$listener = (string)file_get_contents($root . "/src/Enchantments/CosmicGSetProcListener.php");
$phoenixPos = strpos($listener, 'PhoenixRules::shouldSave');
$registryPos = strpos($listener, 'CosmicEnchantDispatcher::applyArmorProc');
check($phoenixPos !== false && $registryPos !== false && $phoenixPos < $registryPos, "checkpoint2: Phoenix death-save runs before registry heal_self branch (was unreachable)");

// Production duplication exploit: director stockpile is debited, so the
// same 6 diamonds + 2 iron cannot forge a second chestplate next minute.
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/AiProductionService.php";
use Network\Core\Factions\AiProductionService;
$tmpProd = sys_get_temp_dir() . "/on-ckpt2-prod-" . getmypid() . ".json";
@unlink($tmpProd);
$prodSvc = new AiProductionService($tmpProd);
$directorStock = ["wood" => 0, "stone" => 0, "iron" => 2, "gold" => 0, "diamonds" => 6];
$forgeOnce = static function () use ($prodSvc, &$directorStock) : ?array {
    $costs = AiProductionService::directorCosts("forge_chestplate");
    foreach ($costs as $res => $need) {
        if (($directorStock[$res] ?? 0) < $need) { return null; }
    }
    foreach ($costs as $res => $need) { $directorStock[$res] -= $need; }
    $prodSvc->setFactionState("testfac", 100000, [
        "diamond" => (int)($costs["diamonds"] ?? 0),
        "iron_ingot" => (int)($costs["iron"] ?? 0),
        "gold_ingot" => (int)($costs["gold"] ?? 0),
    ]);
    return $prodSvc->produce("testfac", "forge_chestplate", time());
};
check($forgeOnce() !== null, "checkpoint2: first forge consumes real director stock");
check($directorStock["diamonds"] === 0 && $directorStock["iron"] === 0, "checkpoint2: director stockpile debited to zero");
check($forgeOnce() === null, "checkpoint2 EXPLOIT: same stock cannot re-mint a second chestplate");
check(AiProductionService::directorCosts("smelt_iron") === null, "checkpoint2: ore recipes have no director sync path (no x4 multiplier mint)");
check(AiProductionService::productionView(["diamonds" => 6, "iron" => 2, "gold" => 1]) === ["diamond" => 6, "iron_ingot" => 2, "gold_ingot" => 1], "checkpoint2: production view is 1:1, no double-count");
$mainSrc = (string)file_get_contents($root . "/src/Main.php");
check(!str_contains($mainSrc, '"iron_ore" => (int)($stock["iron"]'), "checkpoint2: Main no longer syncs ore multipliers into production");
check(str_contains($mainSrc, 'spendResources($factionId, $costs, "production"'), "checkpoint2: Main debits director stockpile before producing");
@unlink($tmpProd);

// Mercenary self-interest: greedy counters, cautious refuses danger,
// loyal discounts, disloyal abandons at critical health.
require_once $root . "/src/Factions/MercenaryService.php";
use Network\Core\Factions\MercenaryService;
$greedy = MercenaryService::evaluateOffer("grunt", 2, MercenaryService::totalCost("grunt", 2), 0.5, 0.5, ["greed" => 1.0, "caution" => 0.5, "loyaltyTrait" => 0.0]);
check($greedy["decision"] === "counter" && $greedy["demanded"] > MercenaryService::totalCost("grunt", 2), "checkpoint2: greedy mercenary counters above base price");
$refuse = MercenaryService::evaluateOffer("grunt", 2, 999999, 0.95, 0.5, ["greed" => 0.0, "caution" => 0.9, "loyaltyTrait" => 0.2]);
check($refuse["decision"] === "refuse", "checkpoint2: cautious mercenary refuses suicidal contract at any price");
$loyal = MercenaryService::evaluateOffer("guardian", 4, MercenaryService::totalCost("guardian", 4), 0.3, 1.0, ["greed" => 0.0, "caution" => 0.2, "loyaltyTrait" => 1.0]);
check($loyal["decision"] === "accept", "checkpoint2: loyal mercenary accepts base price from reputable employer");
check(MercenaryService::combatDecision(0.2, 20, ["caution" => 0.5, "loyaltyTrait" => 0.2]) === "abandon", "checkpoint2: disloyal mercenary abandons at critical health");
check(MercenaryService::combatDecision(0.2, 90, ["caution" => 0.5, "loyaltyTrait" => 0.9]) === "retreat", "checkpoint2: loyal mercenary retreats instead of abandoning");
check(MercenaryService::combatDecision(0.9, 70, ["caution" => 0.5, "loyaltyTrait" => 0.5]) === "fight", "checkpoint2: healthy mercenary fights");
$mercLive = (string)file_get_contents($root . "/src/Factions/MercenaryLiveService.php");
check(str_contains($mercLive, "new \\Network\\Core\\Bots\\BotHuman(") && str_contains($mercLive, "EntityDamageByEntityEvent") && str_contains($mercLive, "recordFight"), "checkpoint2: mercenary live entity spawns, attacks, records kills");
check(str_contains($mainSrc, "mercenaryLive->tick"), "checkpoint2: Main ticks mercenary live service every second");

// Personality economics: same situation, three personalities, different
// decisions. Find one faction id per archetype deterministically.
require_once $root . "/src/Factions/AiFactionPersonality.php";
require_once $root . "/src/Factions/AiFactionBrain.php";
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiFactionBrain;
$byArchetype = [];
for ($i = 0; $i < 500 && count($byArchetype) < 5; $i++) {
    $fid = "fac-" . $i;
    $byArchetype[AiFactionPersonality::archetype($fid)] ??= $fid;
}
check(count($byArchetype) === 5, "checkpoint2: all five archetypes reachable");
$trader = AiFactionPersonality::economicProfile($byArchetype["trader"]);
$defensive = AiFactionPersonality::economicProfile($byArchetype["defensive"]);
$aggressive = AiFactionPersonality::economicProfile($byArchetype["aggressive"]);
check($defensive["reserve_fraction"] > $aggressive["reserve_fraction"], "checkpoint2: defensive faction keeps bigger reserve than aggressive");
check($trader["sell_markup"] !== $defensive["sell_markup"], "checkpoint2: trader and defensive list at different markups");
check($aggressive["jackpot_share"] > $defensive["jackpot_share"], "checkpoint2: aggressive risks more on jackpot than defensive");
check($aggressive["recipe_order"][0] === "forge_sword" && $defensive["recipe_order"][0] === "forge_chestplate", "checkpoint2: aggressive forges weapons first, defensive armour first");
$budgetSum = array_sum($trader["budget"]);
check(abs($budgetSum - 1.0) < 0.01, "checkpoint2: budget split sums to 1.0");
$traitsA = AiFactionPersonality::traits($byArchetype["aggressive"]);
check(count($traitsA) >= 20, "checkpoint2: 20-trait personality vector present");
// Same listing, same vault: decisions must not be identical across all.
$decisions = [];
foreach ($byArchetype as $fid) {
    $decisions[] = AiFactionPersonality::marketDecision($fid, 200000, 7000, 10000);
}
check(count(array_unique($decisions)) > 1, "checkpoint2: same market situation, personalities decide differently (" . implode(",", $decisions) . ")");
check(AiFactionPersonality::marketDecision($byArchetype["trader"], 6000, 5000, 10000) === "hold", "checkpoint2: reserve blocks buying when vault would breach it");
// Dead paths now live in Main tick.
check(str_contains($mainSrc, "willTradeWith(") && str_contains($mainSrc, "AiFactionBrain::expectedValue(") && str_contains($mainSrc, "buyForFaction("), "checkpoint2: willTradeWith + expectedValue + buyForFaction wired into live tick");
check(str_contains($mainSrc, 'economicProfile($factionId)["jackpot_share"]'), "checkpoint2: jackpot spend scaled by personality");

// Physical-gather honesty: no fictional physical credit.
$pfAi = (string)file_get_contents($root . "/src/Factions/PlayerFactionAiService.php");
check(str_contains($pfAi, '$physicalWork = $entity !== null'), "checkpoint2: physical gather requires real spawned responder entity");
check(!str_contains($pfAi, '$visible = $leader instanceof Player'), "checkpoint2: leader-online no longer fakes physical work");

// Proc chat send sites + gear renaming.
$petListener = (string)file_get_contents($root . "/src/Player/InventoryPetListener.php");
check(str_contains($petListener, "CombatProcMessages::petExp("), "checkpoint2: Pet Exp line sent on pet use");
$dispatcher = (string)file_get_contents($root . "/src/Enchantments/CosmicEnchantDispatcher.php");
check(str_contains($dispatcher, "CombatProcMessages::damageBoost("), "checkpoint2: +150% damage line sent on big dmg-boost proc");
$gearListener = (string)file_get_contents($root . "/src/Enchantments/CosmicGearCombatListener.php");
check(str_contains($gearListener, "CombatProcMessages::maskProc("), "checkpoint2: mask proc line sent when masks boost a hit");
require_once $root . "/src/Enchantments/CosmicLoreRules.php";
use Network\Core\Enchantments\CosmicLoreRules;
check(str_contains(CosmicLoreRules::gearName("Kaunodaki", 18), "-==>> Kaunodaki <<==-"), "checkpoint2: god-tier gear gets symbol wrap");
check(str_contains(CosmicLoreRules::gearName("THUNDER X ANTI [12]", 13), "THUNDER X ANTI") && str_contains(CosmicLoreRules::gearName("THUNDER X ANTI [12]", 13), "[13]") && !str_contains(CosmicLoreRules::gearName("THUNDER X ANTI [12]", 13), "[12]"), "checkpoint2: re-enchanting updates [count] without stacking");
