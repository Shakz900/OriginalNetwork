<?php
declare(strict_types=1);

namespace pocketmine\scheduler{
    class Task{}
}

namespace{
    require_once __DIR__ . "/../src/Factions/FactionUpgradeCatalog.php";
    require_once __DIR__ . "/../src/Factions/FactionProgressionService.php";
    require_once __DIR__ . "/../src/Factions/FactionOutpostService.php";

    use Network\Core\Factions\FactionProgressionService;
    use Network\Core\Factions\FactionOutpostService;

    $assert = static function(bool $condition, string $message) : void{
        if(!$condition){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    };

    $reflection = new ReflectionClass(FactionProgressionService::class);
    $service = $reflection->newInstanceWithoutConstructor();
    $state = $reflection->getProperty("state");
    $state->setValue($service, [
        "version" => 1,
        "factions" => [
            "unit" => [
                "xp" => 2999,
                "upgrades" => ["power" => 2, "territory" => 3, "income" => 4, "members" => 5]
            ]
        ]
    ]);

    $assert($service->level("unit") === 2, "XP thresholds do not grant a level early");
    $state->setValue($service, [
        "version" => 1,
        "factions" => [
            "unit" => [
                "xp" => 3000,
                "upgrades" => ["power" => 2, "territory" => 3, "income" => 4, "members" => 5]
            ]
        ]
    ]);
    $assert($service->level("unit") === 3, "cumulative XP thresholds grant the correct faction level");
    $assert($service->bonusPower("unit") === 16, "power and territory upgrades combine correctly");
    $assert($service->incomePercent("unit") === 40, "income upgrade scales to forty percent at level four");
    $assert($service->memberLimitBonus("unit") === 25, "member upgrade adds five slots per level");
    $assert($service->upgradeLevel("unit", "unknown") === 0, "unknown upgrades safely resolve to level zero");

    $outpostReflection = new ReflectionClass(FactionOutpostService::class);
    $outposts = $outpostReflection->newInstanceWithoutConstructor();
    $captureTime = $outpostReflection->getMethod("captureTime");
    $baseIncome = $outpostReflection->getMethod("baseIncome");
    $assert($captureTime->invoke($outposts, "North") === 30, "standard outposts require thirty seconds to capture");
    $assert($captureTime->invoke($outposts, "Stronghold") === 120, "Stronghold requires two minutes to capture");
    $assert($baseIncome->invoke($outposts, "North") === 250, "standard outposts pay the configured base income");
    $assert($baseIncome->invoke($outposts, "Stronghold") === 1000, "Stronghold pays four times the standard outpost income");

    echo "ALL FACTION PROGRESSION AND OBJECTIVE UNIT TESTS PASSED" . PHP_EOL;
}
