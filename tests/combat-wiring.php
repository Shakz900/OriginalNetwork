<?php
declare(strict_types=1);

namespace pocketmine\event{
    if(!interface_exists(Listener::class, false)){
        interface Listener{}
    }
}

namespace{
    require_once __DIR__ . "/../src/Gear/CosmicArmorSetService.php";
    require_once __DIR__ . "/../src/Factions/FactionTerritoryService.php";
    require_once __DIR__ . "/../src/Factions/FactionDiplomacyService.php";
    require_once __DIR__ . "/../src/Enchantments/CosmicEnchantEffectRegistry.php";
    require_once __DIR__ . "/../src/Enchantments/CosmicSummonService.php";

    use Network\Core\Gear\CosmicArmorSetService;
    use Network\Core\Factions\FactionTerritoryService;
    use Network\Core\Factions\FactionDiplomacyService;
    use Network\Core\Enchantments\CosmicEnchantEffectRegistry;
    use Network\Core\Enchantments\CosmicSummonService;

    $assert = static function(bool $condition, string $message) : void{
        if(!$condition){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    };
    $float = static function(float $a, float $b) : bool{ return abs($a - $b) < 0.0001; };

    // ---- PvE / PvP split (wiki: Custom Armor — KOTH +20% PvP Damage,
    // ---- +20% PvE Damage are separate bonuses) ----
    $noCrystal = ["outgoing" => 0.0, "incoming" => 0.0, "bow_outgoing" => 0.0, "bow_incoming" => 0.0, "proc_bonus" => 0.0, "pve" => 0.0];
    $kothPvp = CosmicArmorSetService::splitMultipliers("koth", $noCrystal, false, true);
    $assert($float($kothPvp["outgoing"], 1.20) && $float($kothPvp["pve"], 0.20), "KOTH vs players: +20% outgoing, +20% PvE reported (not applied to players)");
    $kothPve = CosmicArmorSetService::splitMultipliers("koth", $noCrystal, false, false);
    $assert($float($kothPve["outgoing"], 1.00) && $float($kothPve["pve"], 0.20), "KOTH vs mobs: PvP outgoing excluded, +20% PvE reported instead");
    $assert($float($kothPve["outgoing"] * (1.0 + $kothPve["pve"]), 1.20), "KOTH vs mobs: effective outgoing is 1.00 x 1.20 once the listener multiplies the PvE bonus in");
    $kothCrystal = ["outgoing" => 0.05, "incoming" => 0.0, "bow_outgoing" => 0.0, "bow_incoming" => 0.0, "proc_bonus" => 0.0, "pve" => 0.125];
    $kothPveCrystal = CosmicArmorSetService::splitMultipliers("koth", $kothCrystal, false, false);
    $assert($float($kothPveCrystal["outgoing"], 1.05) && $float($kothPveCrystal["pve"], 0.325), "KOTH crystal vs mobs: +5% crystal outgoing applies, +12.5% crystal PvE joins the set PvE");
    $phantomPve = CosmicArmorSetService::splitMultipliers("phantom", $noCrystal, false, false);
    $assert($float($phantomPve["outgoing"], 1.55) && $float($phantomPve["pve"], 0.0), "Phantom vs mobs: non-KOTH outgoing still applies to both PvP and PvE");
    $phantomPvp = CosmicArmorSetService::splitMultipliers("phantom", $noCrystal, false, true);
    $assert($float($phantomPvp["outgoing"], 1.55) && $float($phantomPvp["incoming"], 1.25), "Phantom vs players: +55% outgoing, +25% damage taken (incoming 1.25)");
    $kothNegated = CosmicArmorSetService::splitMultipliers("koth", $noCrystal, false, true, true);
    $assert($float($kothNegated["outgoing"], 1.0) && $float($kothNegated["pve"], 0.0), "Abyssal set negation drops the KOTH set contribution entirely");
    $noSet = CosmicArmorSetService::splitMultipliers(null, $kothCrystal, false, false);
    $assert($float($noSet["outgoing"], 1.05) && $float($noSet["pve"], 0.125), "no set worn: only crystal bonuses apply");

    // ---- Ancient knockback (wiki: Custom Armor — -50% Knockback) ----
    $assert(CosmicArmorSetService::knockbackReductionForSet("ancient") === 0.50, "Ancient grants 50% knockback reduction");
    $assert(CosmicArmorSetService::knockbackReductionForSet("koth") === 0.0, "KOTH grants no knockback reduction");
    $assert(CosmicArmorSetService::knockbackReductionForSet(null) === 0.0, "no set grants no knockback reduction");
    $assert(CosmicArmorSetService::knockbackReductionForSet("no_such_set") === 0.0, "unknown set grants no knockback reduction");
    $assert($float(CosmicArmorSetService::reduceKnockback(1.0, 0.50), 0.50), "Ancient halves knockback");
    $assert($float(CosmicArmorSetService::reduceKnockback(0.40, 0.50), 0.20), "knockback reduction scales the event value, not a fixed amount");
    $assert(CosmicArmorSetService::reduceKnockback(1.0, 2.0) === 0.0, "knockback reduction clamps at 100%");
    $assert(CosmicArmorSetService::reduceKnockback(1.0, -1.0) === 1.0, "negative knockback reduction never increases knockback");

    // ---- Per-player power as claim capacity (wiki: Factions Overview) ----
    $assert(FactionTerritoryService::effectiveClaimPower(10, 50, 0) === 50, "wiki member sum is the claim capacity when it beats the pool");
    $assert(FactionTerritoryService::effectiveClaimPower(100, 50, 0) === 100, "legacy pool stays as a floor so no faction loses claim capacity");
    $assert(FactionTerritoryService::effectiveClaimPower(10, 50, 16) === 66, "Faction Power Boost upgrade adds on top of the winning source");
    $assert(FactionTerritoryService::effectiveClaimPower(10, 10, 0) === 10, "equal pool and wiki sum give the same capacity");
    $assert(FactionTerritoryService::effectiveClaimPower(0, -20, 0) === 0, "a negative wiki sum never drags capacity below the pool floor");
    $assert(FactionTerritoryService::effectiveClaimPower(10, 150, 100) === 250, "one max-power member plus max boost caps at 250 claim capacity");

    // ---- /f focus targets (wiki: changelog 2024-11-14, re-focus replaces) ----
    $playerEntry = FactionDiplomacyService::focusEntry("player", "Rival", "uuid-rival", "", "Alice", 1000);
    $assert($playerEntry["target_type"] === "player" && $playerEntry["target_name"] === "Rival", "player focus entries keep the player target");
    $factionEntry = FactionDiplomacyService::focusEntry("faction", "Rivals", "", "fac-rivals", "Alice", 1000);
    $assert($factionEntry["target_type"] === "faction" && $factionEntry["target_faction"] === "fac-rivals", "faction focus entries keep the faction target");
    $assert(FactionDiplomacyService::focusEntry("weird", "X", "u", "", "A", 1)["target_type"] === "player", "unknown focus target types fall back to player");
    $legacyEntry = FactionDiplomacyService::normalizeFocusEntry(["target_name" => "Old", "target_uuid" => "uuid-old", "set_by" => "Bob", "set_at" => 5]);
    $assert($legacyEntry["target_type"] === "player" && $legacyEntry["target_uuid"] === "uuid-old" && $legacyEntry["target_faction"] === "", "pre-faction-target saves read as player targets");
    $assert(FactionDiplomacyService::entryTargetsPlayer($playerEntry, "uuid-rival"), "a player focus entry targets its player uuid");
    $assert(!FactionDiplomacyService::entryTargetsPlayer($playerEntry, "uuid-other"), "a player focus entry does not target other players");
    $assert(!FactionDiplomacyService::entryTargetsPlayer($factionEntry, "uuid-rival"), "a faction focus entry does not target a single player uuid");
    $assert(FactionDiplomacyService::entryTargetsFaction($factionEntry, "fac-rivals"), "a faction focus entry targets its faction id");
    $assert(!FactionDiplomacyService::entryTargetsFaction($factionEntry, "fac-other"), "a faction focus entry does not target other factions");
    $assert(!FactionDiplomacyService::entryTargetsFaction($playerEntry, "fac-rivals"), "a player focus entry does not target a faction");
    $assert(FactionDiplomacyService::entryTargetUuids($playerEntry) === ["uuid-rival"], "a player focus entry highlights exactly its target uuid");
    $assert(FactionDiplomacyService::entryTargetUuids($factionEntry) === [], "a faction focus entry has no single target uuid (members resolve live)");

    // ---- Summon enchants are real entities (wiki: Enchanting) ----
    $assert(CosmicEnchantEffectRegistry::get("obsidian_guardians")["kind"] === "summon", "Obsidian Guardians is a summon enchant");
    $assert(CosmicEnchantEffectRegistry::get("robotic_ruse")["kind"] === "summon", "Robotic Ruse is a summon enchant");
    $assert(CosmicEnchantEffectRegistry::get("undead_ruse")["kind"] === "summon", "Undead Ruse is a summon enchant");
    $assert(CosmicEnchantEffectRegistry::get("epidemic_carrier")["kind"] === "summon", "Epidemic Carrier is a summon enchant");
    $assert(CosmicEnchantEffectRegistry::get("plague_carrier")["kind"] === "summon", "Plague Carrier is a summon enchant");
    $assert(CosmicEnchantEffectRegistry::get("spirits")["kind"] === "heal_ally", "Spirits heals allies and spawns blazes");
    $assert(CosmicEnchantEffectRegistry::get("target_tracking")["kind"] === "tip_only", "Target Tracking rolls through the dispatcher tip_only path that sets /f focus");
    $assert(CosmicSummonService::isSummonEnchant("obsidian_guardians") && CosmicSummonService::isSummonEnchant("spirits"), "summon service recognises golem and spirit enchants");
    $assert(!CosmicSummonService::isSummonEnchant("guardians"), "the legacy Guardians defence enchant is not a summon");
    $assert(!CosmicSummonService::isSummonEnchant("no_such_enchant"), "unknown enchants are not summons");
    $golem = CosmicSummonService::specFor("obsidian_guardians", 1);
    $assert($golem !== null && $golem["entity"] === "iron_golem" && $golem["count"] === 1 && $golem["health"] === 40.0 && $golem["heal_allies"] === false, "Obsidian Guardians summons one 40 HP Iron Golem");
    $robot = CosmicSummonService::specFor("robotic_ruse", 1);
    $assert($robot !== null && $robot["entity"] === "human" && $robot["count"] === 1, "Robotic Ruse summons a Human robot NPC (no robot entity exists in PocketMine)");
    $zombies = CosmicSummonService::specFor("undead_ruse", 1);
    $assert($zombies !== null && $zombies["entity"] === "zombie" && $zombies["count"] === 2, "Undead Ruse summons two zombies at level 1");
    $zombies3 = CosmicSummonService::specFor("undead_ruse", 3);
    $assert($zombies3 !== null && $zombies3["count"] === 3, "Undead Ruse horde grows to three zombies at level 3");
    $zombies5 = CosmicSummonService::specFor("undead_ruse", 5);
    $assert($zombies5 !== null && $zombies5["count"] === 3, "Undead Ruse horde caps at three zombies");
    $creeper = CosmicSummonService::specFor("epidemic_carrier", 1);
    $assert($creeper !== null && $creeper["entity"] === "creeper" && $creeper["count"] === 2, "Epidemic Carrier summons two creepers");
    $blaze = CosmicSummonService::specFor("spirits", 1);
    $assert($blaze !== null && $blaze["entity"] === "blaze" && $blaze["heal_allies"] === true, "Spirits summons a healing Blaze");
    $assert(CosmicSummonService::specFor("no_such_enchant", 1) === null, "unknown enchant has no summon spec");
    $assert(CosmicSummonService::specFor("undead_ruse", 0)["count"] === 2, "level 0 is treated as level 1 for summon counts");
    $assert(CosmicSummonService::fallbackEntity("creeper") === "zombie", "creepers fall back to zombies when the Creeper class is unavailable");
    $assert(CosmicSummonService::fallbackEntity("blaze") === "zombie", "blazes fall back to zombies when the Blaze class is unavailable");
    $assert(CosmicSummonService::fallbackEntity("iron_golem") === "human", "iron golems fall back to a Human guardian when the class is unavailable");
    $assert(CosmicSummonService::fallbackEntity("human") === "human", "robot summons are already Human NPCs");
    $assert(CosmicSummonService::resolveMobClass("no_such_mob") === null, "unknown mob kinds resolve to no class");
    $assert(CosmicSummonService::MAX_ACTIVE_PER_OWNER === 3, "at most 3 summons per holder");
    $assert(CosmicSummonService::DEFAULT_DURATION_SECONDS === 30, "summons last 30 seconds by default");

    echo "ALL COMBAT WIRING TESTS PASSED" . PHP_EOL;
}
