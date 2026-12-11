<?php
declare(strict_types=1);

namespace pocketmine\scheduler{
    class Task{}
}

namespace pocketmine\event{
    interface Listener{}
}

namespace{
    require_once __DIR__ . "/../src/Factions/PlayerPowerService.php";
    require_once __DIR__ . "/../src/Factions/FactionOutpostService.php";
    require_once __DIR__ . "/../src/Factions/FactionTerritoryService.php";
    require_once __DIR__ . "/../src/Storage/JsonFileStore.php";
    require_once __DIR__ . "/../src/Gear/CosmicBuffResolver.php";

    use Network\Core\Factions\PlayerPowerService;
    use Network\Core\Factions\FactionOutpostService;
    use Network\Core\Factions\FactionTerritoryService;

    $assert = static function(bool $condition, string $message) : void{
        if(!$condition){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    };

    // ---- Per-player power (wiki: max 150, +1/min, -10/death, floor -20) ----
    $assert(PlayerPowerService::clamp(200) === 150, "per-player power clamps at the wiki max of 150");
    $assert(PlayerPowerService::clamp(-99) === -20, "per-player power clamps at the wiki floor of -20");
    $assert(PlayerPowerService::applyRegen(100, 60) === 150, "per-player power regens +1/min and stops at 150");
    $assert(PlayerPowerService::applyRegen(10, 5) === 15, "per-player power regens +1 per minute");
    $assert(PlayerPowerService::applyRegen(10, -3) === 10, "negative elapsed minutes never drain power");
    $assert(PlayerPowerService::applyDeath(100) === 90, "death costs 10 per-player power");
    $assert(PlayerPowerService::applyDeath(-15) === -20, "death never drops power below -20");
    $assert(PlayerPowerService::applyDeath(-20) === -20, "a player at -20 loses nothing on death");

    $powerReflection = new ReflectionClass(PlayerPowerService::class);
    $powerService = $powerReflection->newInstanceWithoutConstructor();
    $powerState = $powerReflection->getProperty("state");
    $powerPath = $powerReflection->getProperty("path");
    $tmp = sys_get_temp_dir() . "/player_power_test_" . getmypid() . ".json";
    $powerPath->setValue($powerService, $tmp);
    $powerState->setValue($powerService, ["version" => 1, "power" => [
        "uuid-a" => ["power" => 100, "updated_at" => 1000],
        "uuid-b" => ["power" => 149, "updated_at" => 1000],
    ]]);
    $assert($powerService->getPower("uuid-a", 1000 + 30 * 60) === 130, "offline regen catches up +1/min from last touch");
    $assert($powerService->getPower("uuid-b", 1000 + 30 * 60) === 150, "offline regen caps at 150");
    $assert($powerService->getPower("uuid-new", 5000) === PlayerPowerService::DEFAULT_POWER, "a new player starts at the plugin-default power");
    $assert($powerService->onDeath("uuid-a", 1000 + 30 * 60) === 120, "death applies -10 to the regenerated value");
    $assert($powerService->factionWikiPower(["uuid-a", "uuid-b"], 1000 + 30 * 60) === 120 + 150, "wiki faction power is the sum of members' power");
    @unlink($tmp);

    // ---- Weekly F Top (wiki: weekly rewards for #1-#3; amounts Discord-only) ----
    $assert(FactionTerritoryService::DAILY_REWARDS === [10000, 5000, 2500], "daily F Top rewards are unchanged");
    $assert(FactionTerritoryService::WEEKLY_INTERVAL_SECONDS === 604800, "weekly F Top payout gates on 7 days");
    $assert(FactionTerritoryService::WEEKLY_REWARDS === [70000, 35000, 17500], "weekly F Top rewards default to 7x daily (plugin default, wiki amounts are Discord-only)");

    // ---- Tiered outpost (wiki Outpost page) ----
    $assert(FactionOutpostService::TIERED_CAPTURE_PERCENT_PER_2S === 0.2, "tiered capture rises 0.2% per 2 seconds per capturer");
    $assert(FactionOutpostService::soloCaptureSeconds() === 1000.0, "solo tiered capture takes ~1000 seconds");
    $assert(FactionOutpostService::capturePercentGain(1, 1.0, 1000.0) === 100.0, "one capturer reaches 100% in 1000s");
    $assert(FactionOutpostService::capturePercentGain(5, 1.0, 200.0) === 100.0, "five capturers reach 100% in 200s");
    $assert(FactionOutpostService::capturePercentGain(1, 2.0, 500.0) === 100.0, "a 2x capture-speed bonus halves solo capture time");
    $assert(FactionOutpostService::capturePercentGain(0, 1.0, 100.0) === 0.0, "no capturers means no capture progress");
    $assert(FactionOutpostService::TIERED_DEATHBAN_SECONDS === 480, "outpost deathban lasts 8 minutes");
    $assert(FactionOutpostService::deathbanUntil(1000) === 1480, "deathban expiry is now plus 480 seconds");

    $trainee = FactionOutpostService::tierRewards("trainee");
    $hero = FactionOutpostService::tierRewards("hero");
    $vanilla = FactionOutpostService::tierRewards("vanilla");
    $assert($trainee !== null && $trainee["xp_multiplier"] === 1.25 && $trainee["faction_money_per_5m"] === 25000, "Trainee outpost matches wiki: 1.25x XP, $25,000 /f money per 5m");
    $assert($hero !== null && $hero["xp_multiplier"] === 1.5 && $hero["book_success_percent"] === 10, "Hero outpost matches wiki: 1.5x XP, +10% book success");
    $assert($vanilla !== null && $vanilla["xp_multiplier"] === 1.75 && $vanilla["points_per_hour"] === 5, "Vanilla outpost matches wiki: 1.75x XP, 5 F Top points per hour");
    $assert(FactionOutpostService::tierRewards("unknown") === null, "unknown outpost tiers resolve to null");
    $assert(FactionOutpostService::isTier("Vanilla") && !FactionOutpostService::isTier("mythic"), "tier names validate case-insensitively");

    $spider = FactionOutpostService::monsterStats("spider");
    $zombie = FactionOutpostService::monsterStats("zombie");
    $assert($spider !== null && $spider["health"] === 50 && $spider["armor"] === 0 && $spider["damage"] === 16, "outpost spiders match wiki: 50HP, 0 armor, 16 damage");
    $assert($zombie !== null && $zombie["health"] === 20 && $zombie["armor"] === [15, 20] && $zombie["damage"] === 16, "outpost zombies match wiki: 20HP, 15 or 20 armor, 16 damage");
    $wave = FactionOutpostService::monsterWave(4, 8);
    $assert(count($wave) === 4 && $wave[0]["type"] === "skeleton" && $wave[1]["type"] === "spider", "a seeded monster wave is deterministic");
    $assert(count(FactionOutpostService::monsterWave(99)) === 4, "monster waves cap at 4");
    $assert(FactionOutpostService::shouldSpawnMonsters("Controlled") && FactionOutpostService::shouldSpawnMonsters("Idle") && FactionOutpostService::shouldSpawnMonsters("Securing"), "monsters spawn while Idle, Controlled or Securing");
    $assert(!FactionOutpostService::shouldSpawnMonsters("Capturing") && !FactionOutpostService::shouldSpawnMonsters("Under Attack"), "monsters do not spawn while Capturing or Under Attack");

    $outpostReflection = new ReflectionClass(FactionOutpostService::class);
    $outposts = $outpostReflection->newInstanceWithoutConstructor();
    $outpostState = $outpostReflection->getProperty("state");
    $outpostPath = $outpostReflection->getProperty("path");
    $tmpOutpost = sys_get_temp_dir() . "/faction_outposts_test_" . getmypid() . ".json";
    $outpostPath->setValue($outposts, $tmpOutpost);
    $outpostState->setValue($outposts, ["version" => 1, "outposts" => [], "progress" => [], "tiered" => ["tier" => "trainee", "owner" => "", "progress" => 0.0, "paid_at" => 0, "last_tick" => 0, "deathbans" => []]]);
    $assert($outposts->getTier() === "trainee", "tiered outpost defaults to Trainee");
    $assert($outposts->setTier("vanilla") && $outposts->getTier() === "vanilla", "outpost tier switches to Vanilla");
    $assert(!$outposts->setTier("mythic") && $outposts->getTier() === "vanilla", "an unknown tier is rejected and the active tier is kept");
    $assert($outposts->xpMultiplier() === 1.75, "Vanilla tier exposes its 1.75x XP multiplier");
    $until = $outposts->applyDeathban("uuid-dead", 2000);
    $assert($until === 2480 && $outposts->isDeathbanned("uuid-dead", 2400) && !$outposts->isDeathbanned("uuid-dead", 2480), "deathban blocks re-entry until it expires");
    $assert($outposts->deathbanRemainingSeconds("uuid-dead", 2100) === 380, "deathban remaining time is reported");
    @unlink($tmpOutpost);

    // ---- Area 2 (2026-12-11): tiered-outpost ownership hooks ----
    // The controlling faction gets the tier multipliers; everyone else gets 1.0x.
    $outpostState->setValue($outposts, ["version" => 1, "outposts" => [], "progress" => [], "tiered" => ["tier" => "hero", "owner" => "fac-a", "progress" => 100.0, "paid_at" => 0, "last_tick" => 0, "deathbans" => []]]);
    $assert($outposts->ownsTieredOutpost("fac-a") && !$outposts->ownsTieredOutpost("fac-b") && !$outposts->ownsTieredOutpost(""), "only the controlling faction owns the tiered outpost");
    $assert($outposts->xpMultiplierForFaction("fac-a") === 1.5 && $outposts->mcmmoMultiplierForFaction("fac-a") === 1.5, "Hero owner gets 1.5x XP and 1.5x mcMMO");
    $assert($outposts->xpMultiplierForFaction("fac-b") === 1.0 && $outposts->mcmmoMultiplierForFaction("fac-b") === 1.0, "non-owners get no tier multipliers");
    $assert($outposts->soulEnchantDamagePercentForFaction("fac-a") === 10 && $outposts->soulEnchantDamagePercentForFaction("fac-b") === 0, "Hero owner gets +10% Soul Enchant damage");
    $assert($outposts->heroicDamagePercentForFaction("fac-a") === 0 && $outposts->bypassHeroicPercentForFaction("fac-a") === 0.0, "Hero tier has no heroic-armour damage or bypass perks");
    $assert($outposts->tierDefForFaction("fac-a") !== null && $outposts->tierDefForFaction("fac-b") === null, "tier definition resolves only for the controlling faction");
    $outpostState->setValue($outposts, ["version" => 1, "outposts" => [], "progress" => [], "tiered" => ["tier" => "trainee", "owner" => "fac-a", "progress" => 100.0, "paid_at" => 0, "last_tick" => 0, "deathbans" => []]]);
    $assert($outposts->heroicDamagePercentForFaction("fac-a") === 10 && $outposts->bypassHeroicPercentForFaction("fac-a") === 7.5, "Trainee owner gets +10% damage vs heroic armour and a 7.5% bypass chance");
    $assert($outposts->monsterDamageForEntity(999) === null, "a non-outpost entity never deals outpost-monster damage");
    $assert(FactionOutpostService::deathbanUntil(1000, 300) === 1300, "Heroic deathban expiry is now plus 300 seconds");

    echo "ALL PLAYER POWER, WEEKLY F TOP AND TIERED OUTPOST TESTS PASSED" . PHP_EOL;
}
