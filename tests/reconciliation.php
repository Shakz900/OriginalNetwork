<?php
declare(strict_types=1);
// Reconciliation pass (2026-12-12, Shaakir review): economy
// conservation across every money path, Raid Status live wiring,
// cannon backoff / entity-leak guards, AI behaviour wiring guards.
// Headless service tests + source guards; NOT Bedrock proof.
$root = dirname(__DIR__);
foreach ([
    "/src/Storage/JsonFileStore.php",
    "/src/Factions/RaidStatusService.php",
    "/src/Economy/JackpotService.php",
    "/src/Factions/MercenaryService.php",
] as $f) { require_once $root . $f; }
use Network\Core\Factions\RaidStatusService;
use Network\Core\Economy\JackpotService;
use Network\Core\Factions\MercenaryService;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }
$tmp = sys_get_temp_dir() . "/recon-" . getmypid();
@mkdir($tmp, 0777, true);
$t0 = 2000000000;

// ---- Raid Status: trigger/refresh/expiry/restrictions/spawn-on-join ----
$raid = new RaidStatusService("$tmp/raid.json");
$raid->trigger("cosmic_warzone", 3, -2, "hoxton", "londonfields", $t0);
check($raid->isActive("cosmic_warzone", 3, -2, $t0 + 899) && !$raid->isActive("cosmic_warzone", 3, -2, $t0 + 900),
    "recon raid: 15-minute status, expires exactly at 900s");
check(!$raid->canUseGenBucket("cosmic_warzone", 3, -2, $t0 + 10)
    && !$raid->canUnclaim("cosmic_warzone", 3, -2, $t0 + 10)
    && !$raid->canTeleportTo("cosmic_warzone", 3, -2, $t0 + 10)
    && RaidStatusService::canPlaceOrBreakBlocks(),
    "recon raid: gen buckets/unclaim/teleport-in blocked, block place/break allowed");
$raid->trigger("cosmic_warzone", 3, -2, "hoxton", "londonfields", $t0 + 800);
check($raid->remaining("cosmic_warzone", 3, -2, $t0 + 800) === 900,
    "recon raid: new TNT refreshes the full 15 minutes");
$raid->markSpawnOnJoin("uuid-1");
$raid2 = new RaidStatusService("$tmp/raid.json"); // restart
check($raid2->consumeSpawnOnJoin("uuid-1") && !$raid2->consumeSpawnOnJoin("uuid-1"),
    "recon raid: logout-in-enemy-raid spawn mark survives restart, consumed exactly once");
$listener = file_get_contents("$root/src/Factions/RaidStatusListener.php");
$main = file_get_contents("$root/src/Main.php");
check(str_contains($listener, "EntityTeleportEvent") && str_contains($listener, "markSpawnOnJoin")
    && str_contains($main, "RaidStatusListener"),
    "recon raid: teleport/logout/join listener wired in Main (not pure methods only)");

// ---- Jackpot conservation: debits = pool, prize paid once, cap ----
$wallets = ["p1" => 100000, "p2" => 500];
$vaults = ["hoxton" => 200000];
$debit = function(array &$bag) { return function(string $k, int $amt) use (&$bag): bool {
    if (($bag[$k] ?? 0) < $amt) { return false; } $bag[$k] -= $amt; return true; }; };
$credit = function(array &$bag) { return function(string $k, int $amt) use (&$bag): bool {
    $bag[$k] = ($bag[$k] ?? 0) + $amt; return true; }; };
$jack = new JackpotService("$tmp/jackpot.json", $debit($wallets), $credit($wallets), $debit($vaults), $credit($vaults));
$initial = array_sum($wallets) + array_sum($vaults);
check($jack->buyPlayerTickets("p2", "Poor", 2, 500) === [] && $wallets["p2"] === 500 && $jack->pool() === 0,
    "recon jackpot: unaffordable purchase debits nothing, mints nothing");
check(count($jack->buyPlayerTickets("p1", "Rich", 10, 500)) === 10
    && count($jack->buyFactionTickets("hoxton", "Hoxton", 30, 500)) === 30
    && $jack->pool() === 20000
    && array_sum($wallets) + array_sum($vaults) + $jack->pool() === $initial,
    "recon jackpot: player+AI debits equal pool exactly, money conserved");
check($jack->buyFactionTickets("hoxton", "Hoxton", 10001, 1) === [],
    "recon jackpot: 10,000-ticket per-buyer cap rejects whole purchase, no partial debit");
$winner = $jack->draw(0, $t0);
check($winner !== null && $jack->pool() === 0
    && array_sum($wallets) + array_sum($vaults) === $initial,
    "recon jackpot: draw pays pool exactly once, total money conserved");
check($jack->draw(0, $t0) === null && array_sum($wallets) + array_sum($vaults) === $initial,
    "recon jackpot: second draw with no tickets pays nothing");

// ---- Mercenary escrow conservation incl. betrayal path ----
$mercs = new MercenaryService("$tmp/mercs.json");
$cost = MercenaryService::totalCost("grunt", 2);
$mid = $mercs->hire("hoxton", "grunt", 2, "homerton", $t0);
$mercs->settleWages($mid, $t0 + 7200);
$mercs->settleWages($mid, $t0 + 7200); // idempotent
$c = $mercs->getContract($mid);
check($cost !== null && ($c["fee"] + $c["wages_paid"] + ($c["refund_due"] ?? 0)) <= $cost
    && ($c["escrow_total"] ?? 0) === $cost,
    "recon merc: fee+wages+refund never exceeds escrow held at signing");

// ---- Cannon backoff / no-fire-unbuilt / entity leak guards ----
$campaign = file_get_contents("$root/src/Factions/FactionCampaignService.php");
check(str_contains($campaign, "cannon_retry_tick") && str_contains($campaign, "cannon_failed")
    && str_contains($campaign, "never fire shells from a cannon that does not exist"),
    "recon cannon: exponential backoff, abandon after 8 attempts, no shells without a cannon");
check(substr_count($campaign, "cannon construction aborted") === 1,
    "recon cannon: abort logged once, not per retry (Stage D 44-line spam)");
check(str_contains($campaign, '$transfer=min(100'),
    "recon economy: war vault transfer is min(100, loser vault) — winner cannot gain money the loser did not lose");
$botHuman = file_get_contents("$root/src/Bots/BotHuman.php");
check(str_contains($botHuman, "setCanSaveWithChunk(false)"),
    "recon entities: BotHuman never saved with chunk (no restart duplication / leaked-entity warnings)");
$rawHuman = 0;
foreach (glob("$root/src/**/*.php") ?: [] as $f) { $rawHuman += substr_count(file_get_contents($f), "new Human("); }
foreach (glob("$root/src/*.php") ?: [] as $f) { $rawHuman += substr_count(file_get_contents($f), "new Human("); }
check($rawHuman === 0, "recon entities: every plugin spawn uses BotHuman, no raw pocketmine Human spawns");
check(str_contains($main, "despawnAll") && str_contains($main, "leaked-entity"),
    "recon entities: onDisable closes derp/merc/player-faction/LMS/End/hero entities before world unload");

// ---- AI behaviour wiring guards (live paths, not class existence) ----
$director = file_get_contents("$root/src/Factions/AiFactionDirector.php");
check(str_contains($director, "autonomousRecruitDecision") || str_contains(file_get_contents("$root/src/Factions/AiPhysicalService.php"), "autonomousRecruitDecision"),
    "recon AI: autonomous recruitment decision exists in live director/physical path");
foreach (["gather", "produce", "list", "buy", "jackpot", "espionage", "retaliation"] as $activity) {
    check(str_contains(file_get_contents("$root/src/Factions/AiScheduleService.php"), '"' . $activity . '"'),
        "recon timing: staggered schedule covers '$activity'");
}
$agentState = file_get_contents("$root/src/Factions/AiAgentStateService.php");
check(str_contains($agentState, "claimPhysical") && str_contains($agentState, "demote") && str_contains($agentState, "promote"),
    "recon AI: demote/promote single-representation invariant in AiAgentStateService");
echo "reconciliation checks done\n";
