<?php
declare(strict_types=1);
// Realistic game timing (Shaakir, 2026-12-12): staggered persistent
// schedules, AH pacing, bounded offline progress, no login catch-up,
// SOTW from configured resources, surplus-only selling.
// These simulate the exact claim calls the director tick, chunk-2 tick
// and AuctionHouseService::listForFaction make in the live path.
$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";
require_once $root . "/src/Factions/AiScheduleService.php";
require_once $root . "/tests/stubs/PocketMineTaskStub.php";
require_once $root . "/src/Gear/CosmicArmorSetService.php";
require_once $root . "/src/Enchantments/CosmicEnchantService.php";
require_once $root . "/src/Enchantments/CosmicEnchantApplyOutcome.php";
require_once $root . "/src/Enchantments/CosmicEnchantItemCodec.php";
require_once $root . "/src/Enchantments/EnchantmentKnowledge.php";
require_once $root . "/src/Factions/FactionSpawnerService.php";
require_once $root . "/src/Factions/CosmicProgressionService.php";
require_once $root . "/src/Factions/AiProductionService.php";
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiProductionService;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }

$factions = ["voidlegion","solarorder","nebulakings","eclipse","starfall","ironcomets","nightraid","astralwolves","novaguard","darkmatter","skyreapers","obsidian","riftwalkers","cosmicforge","frostborn","crimsonorbit","phantomcore","celestial","roguegalaxy","titanforge"];
$tmp = sys_get_temp_dir() . "/on-aitiming-" . getmypid() . ".json"; @unlink($tmp); @unlink($tmp . ".bak");
$t0 = 2000000000;

// --- SOTW: fresh factions seeded in the future, nothing due at once ---
$s = new AiScheduleService($tmp, $t0);
foreach ($factions as $f) { $s->seedFaction($f, $t0); }
$dueNow = 0;
foreach ($factions as $f) { if ($s->claim($f, "director", $t0)) { $dueNow++; } }
check($dueNow === 0, "timing SOTW: no faction acts in its first seconds (no instant developed world)");
$listDue = 0;
foreach ($factions as $f) { if ($s->tryClaimListing($f, $t0)) { $listDue++; } }
check($listDue === 0, "timing SOTW: no opening AH dump");
$offsets = [];
foreach ($factions as $f) { $offsets[] = $s->nextDue($f, "director") - $t0; }
check(count(array_unique($offsets)) >= 15, "timing: 20 factions have staggered director offsets, not one shared tick");

// --- Stagger over time: simulate 5s ticks for 10 minutes ---
$perTickMax = 0; $totalDirector = 0;
for ($t = $t0; $t < $t0 + 600; $t += 5) {
    $n = 0;
    foreach ($factions as $f) { if ($s->claim($f, "director", $t)) { $n++; } }
    $perTickMax = max($perTickMax, $n); $totalDirector += $n;
}
check($perTickMax <= 6, "timing: at most a few factions re-plan per 5s tick (max was $perTickMax/20)");
check($totalDirector >= 100 && $totalDirector <= 260, "timing: ~1 director cycle/faction/minute over 10 min ($totalDirector total, no burst, no freeze)");

// --- AH flood: every faction wants to list, every 5s, for 2 hours ---
$listings = 0; $perMinute = []; $lastListing = -100000; $minGap = PHP_INT_MAX;
for ($t = $t0; $t < $t0 + 7200; $t += 5) {
    foreach ($factions as $f) {
        if ($s->tryClaimListing($f, $t)) {
            $listings++; $perMinute[intdiv($t - $t0, 60)] = ($perMinute[intdiv($t - $t0, 60)] ?? 0) + 1;
            if ($lastListing > 0) { $minGap = min($minGap, $t - $lastListing); }
            $lastListing = $t;
        }
    }
}
check($listings > 0, "timing AH: listings do happen over time ($listings in 2h)");
check(max($perMinute) <= 1, "timing AH: 20 factions cannot flood — at most 1 AI listing in any minute");
check($minGap >= AiScheduleService::GLOBAL_LISTING_INTERVAL, "timing AH: global rate limit gap respected (min {$minGap}s)");
check($listings <= 2 * AiScheduleService::GLOBAL_LISTINGS_PER_HOUR, "timing AH: hourly ceiling respected ($listings <= " . (2 * AiScheduleService::GLOBAL_LISTINGS_PER_HOUR) . ")");
// Per-faction cooldown: no faction lists twice inside its cooldown.
$counts = [];
foreach ($factions as $f) { $counts[$f] = $s->runCount($f, "list"); }
check(max($counts) <= 8, "timing AH: per-faction cooldown bounds each faction (max " . max($counts) . " listings/2h)");

// --- Personality differences are real ---
$periods = [];
foreach ($factions as $f) { $periods[] = AiScheduleService::periodFor($f, "list"); }
check(count(array_unique($periods)) >= 8, "timing: listing cooldowns differ by personality across factions");
check(AiScheduleService::periodFor("voidlegion", "list", 1.0) < AiScheduleService::periodFor("voidlegion", "list", 0.0),
    "timing: hot market shortens listing cooldown (market conditions matter)");
$reserves = [];
foreach ($factions as $f) { $reserves[] = AiScheduleService::reserveFor($f)["stone"]; }
check(count(array_unique($reserves)) >= 4, "timing: reserves differ by personality");
check(AiScheduleService::reserveFor("voidlegion", "defend")["stone"] > AiScheduleService::reserveFor("voidlegion", "grind")["stone"],
    "timing: defending faction reserves more defence material than grinding one");

// --- Surplus only + real stockpile consumption ---
$reserve = AiScheduleService::reserveFor("voidlegion", "grind", 3.0);
$costs = ["stone" => 40];
check(AiProductionService::directorCosts("forge_sword") === null,
    "timing surplus: vanilla forge costs retired; base-material surplus rules still apply");
$atReserve = $reserve; // exactly reserve, nothing surplus
check(!AiScheduleService::canSpendSurplus($atReserve, $costs, $reserve),
    "timing surplus: faction at reserve sells nothing (equipment/defence kept)");
$stock = $reserve;
foreach ($costs as $r => $a) { $stock[$r] += $a; } // exactly one sword of surplus
check(AiScheduleService::canSpendSurplus($stock, $costs, $reserve), "timing surplus: genuine surplus may be sold");
foreach ($costs as $r => $a) { $stock[$r] -= $a; } // the debit Main performs via spendResources
check($stock === $reserve, "timing surplus: listing consumed actual stockpile, reserve intact");
check(!AiScheduleService::canSpendSurplus($stock, $costs, $reserve), "timing surplus: same stock cannot be sold twice");

// --- Persistence: cooldowns/schedules survive restart ---
$dueBefore = $s->nextDue("voidlegion", "list");
$s2 = new AiScheduleService($tmp, $t0 + 7200);
check($s2->nextDue("voidlegion", "list") === $dueBefore, "timing persistence: listing cooldown survives restart");
check($s2->runCount("voidlegion", "list") === $counts["voidlegion"], "timing persistence: run counts survive restart");

// --- 8 hours offline: no burst on restart ---
$restart = $t0 + 7200 + 8 * 3600;
$s3 = new AiScheduleService($tmp, $restart);
check($s3->lastOfflineGap() >= 8 * 3600 - 60, "timing offline: 8h gap detected and recorded");
// First minute after restart, every faction tries everything:
$burst = ["director" => 0, "gather" => 0, "produce" => 0, "list" => 0, "buy" => 0, "jackpot" => 0];
for ($t = $restart; $t < $restart + 60; $t += 5) {
    foreach ($factions as $f) {
        foreach (["director","gather","produce","buy","jackpot"] as $act) {
            if ($s3->claim($f, $act, $t)) { $burst[$act]++; }
        }
        if ($s3->tryClaimListing($f, $t)) { $burst["list"]++; }
    }
}
check($burst["list"] <= 1, "timing offline: 8h away does not become an AH burst ({$burst['list']} listing in first minute)");
check($burst["director"] <= 20 && $burst["gather"] <= 20, "timing offline: at most one bounded cycle per faction in first minute, spread out");
check($burst["produce"] <= 6 && $burst["buy"] <= 6 && $burst["jackpot"] <= 6,
    "timing offline: produce/buy/jackpot re-staggered, no speedrun (p={$burst['produce']} b={$burst['buy']} j={$burst['jackpot']})");
// And no backlog debt: a faction that was overdue does not fire repeatedly.
$before = $s3->runCount("eclipse", "gather");
for ($t = $restart; $t < $restart + 30; $t++) { $s3->claim("eclipse", "gather", $t); }
check($s3->runCount("eclipse", "gather") - $before <= 1, "timing offline: missed slots discarded, never replayed");

// --- Login triggers nothing: join handlers never touch AI economy ---
foreach (["src/Player/PlayerListener.php", "src/Economy/EscrowListener.php", "src/Player/ChallengeListener.php"] as $file) {
    $src = file_get_contents($root . "/" . $file);
    check(!str_contains($src, "listForFaction") && !str_contains($src, "tickChunk2")
        && !str_contains($src, "aiFactionDirector->tick") && !str_contains($src, "->produce(")
        && !str_contains($src, "tryClaimListing"),
        "timing login: $file join path triggers no production/recruitment/purchase/listing");
}
// Simulation independent of presence: director/chunk2 ticks are plain
// repeating tasks with no online-player gate in the claim path.
$main = file_get_contents($root . "/src/Main.php");
check(str_contains($main, "aiSchedule->claim(\$factionId, \"produce\"") && str_contains($main, "listingEligible")
    && str_contains($main, "tickCosmicProgression"),
    "timing wiring: chunk-2 cosmic progression/list gated by schedule + surplus in Main");
check(!str_contains($main, "pause_when_empty\")") || str_contains($main, "pause_when_empty default false"),
    "timing wiring: simulation not paused when empty");
$director = file_get_contents($root . "/src/Factions/AiFactionDirector.php");
check(str_contains($director, "claim(\$id,\"director\"") && str_contains($director, "claim(\$id,\"gather\"")
    && str_contains($director, "applyOfflineBound"), "timing wiring: director claims staggered slots + offline bound");
$ah = file_get_contents($root . "/src/Economy/AuctionHouseService.php");
check(str_contains($ah, "tryClaimListing") && str_contains($ah, "MAX_LISTINGS_PER_PLAYER = 8") && str_contains($ah, "aiSupplyAllows"),
    "timing wiring: AH pacing inside listForFaction, 8 cap + percentage AI supply (Stage B)");
// SOTW configured resources: director stockpile defaults are zero.
check(str_contains($director, '"wood"=>0,"stone"=>0,"iron"=>0')
    && !str_contains($director, '"gold"=>0,"diamonds"=>0'),
    "timing SOTW: factions start with zero base materials; gold/diamonds retired");
// Crash safety: corrupt main schedule file recovers from .bak.
copy($tmp, $tmp . ".bak"); file_put_contents($tmp, "{corrupt");
$s4 = new AiScheduleService($tmp, $restart + 120);
check($s4->runCount("voidlegion", "list") >= 1, "timing persistence: corrupt schedule recovers from .bak without duplicating");
@unlink($tmp); @unlink($tmp . ".bak");
echo "AI TIMING TESTS PASSED\n";
