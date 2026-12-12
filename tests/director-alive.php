<?php

declare(strict_types=1);

/**
 * AI director must not freeze when the server is empty — run standalone:
 * php tests/director-alive.php
 *
 * Shaakir decision 2026-12-11 22:14 GMT: "I'm gonna be the only player
 * online so the ai director should not freeze". The old default
 * pause_when_empty: true froze the whole director (AiFactionDirector::
 * tick, campaign skirmishes, LMS, event scheduling) whenever 0 players
 * were online, by design — the in-server tests kept tripping over it
 * (after ~8 min empty: stockpiles 0, jackpot pool $0, vaults unchanged).
 * The new default is pause_when_empty: false: the director runs with
 * 0 players and with 1 player alike, so Shaakir logs back into a world
 * that has moved on.
 *
 * What this file proves:
 * 1. The new default is off, and a legacy admin_controls.json (written
 *    under the old default, no marker) is migrated to off exactly once
 *    — a code-default change alone would NOT unfreeze an existing
 *    server, because the saved file overrides the default.
 * 2. An admin who deliberately re-enables the pause keeps their choice
 *    (marker present => their value is respected).
 * 3. The pure pause rule: paused only when simulation_paused OR
 *    (offline protection AND pause-when-empty AND 0 players). With the
 *    new default it is false at 0 and at 1 players.
 * 4. Offline protection is NOT the pause: it only shields offline
 *    PLAYER factions from overclaim/core-breach at the mutation
 *    boundary; turning the pause off leaves it on.
 * 5. The TPS guard still degrades under load (DerpRules modes + caps),
 *    so an always-on director cannot kill the server: far idle AI
 *    degrade first, PvP in front of the player is never degraded.
 *
 * The minute tick (Main::tickChunk2 — jackpot draws + AI ticket buying
 * + AI production + /ah listings) was already NOT gated by isPaused(),
 * so production/jackpot advanced even while the director was frozen;
 * only the director-gated work (diplomacy, wars, campaigns, gathering)
 * was frozen. That split is why the in-server runs showed stockpiles 0
 * while the minute tick itself was alive after the F43 fix.
 */

use Network\Core\Bots\TickBudget;
use Network\Core\Factions\AdminControlService;
use Network\Core\Factions\DerpRules;

require_once __DIR__ . '/../src/Factions/AdminControlService.php';
require_once __DIR__ . '/../src/Factions/DerpRules.php';
require_once __DIR__ . '/../src/Bots/TickBudget.php';

if(!function_exists('check')){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

// 1. New default: fresh install (no saved file) does not pause.
$fresh = AdminControlService::resolveSettings([]);
check($fresh["pause_when_empty"] === false, "director-alive: fresh install defaults pause_when_empty to false");
check($fresh["offline_protection"] === true, "director-alive: fresh install keeps offline protection on (pause off does not disable it)");
check(isset($fresh[AdminControlService::PAUSE_DEFAULT_VERSION_KEY]), "director-alive: fresh install stamps the pause-default marker");

// 2. Legacy migration: a saved file from the old default (true, no
// marker) is forced off exactly once and stamped.
$legacy = AdminControlService::resolveSettings(["pause_when_empty"=>true]);
check($legacy["pause_when_empty"] === false, "director-alive: legacy saved pause_when_empty=true is migrated to false");
check(isset($legacy[AdminControlService::PAUSE_DEFAULT_VERSION_KEY]), "director-alive: legacy migration stamps the marker");

// A legacy file that already had the pause off stays off.
$legacyOff = AdminControlService::resolveSettings(["pause_when_empty"=>false]);
check($legacyOff["pause_when_empty"] === false, "director-alive: legacy saved pause_when_empty=false stays false");

// 3. Explicit admin choice is respected once the marker is present.
$explicitOn = AdminControlService::resolveSettings([
    "pause_when_empty"=>true,
    AdminControlService::PAUSE_DEFAULT_VERSION_KEY=>true,
]);
check($explicitOn["pause_when_empty"] === true, "director-alive: admin who re-enables the pause (marker present) keeps it on");
$explicitOff = AdminControlService::resolveSettings([
    "pause_when_empty"=>false,
    AdminControlService::PAUSE_DEFAULT_VERSION_KEY=>true,
]);
check($explicitOff["pause_when_empty"] === false, "director-alive: admin who leaves the pause off (marker present) keeps it off");

// Other settings survive resolution untouched.
$other = AdminControlService::resolveSettings(["difficulty"=>"hard", "ai_raids"=>false]);
check($other["difficulty"] === "hard" && $other["ai_raids"] === false, "director-alive: unrelated settings survive resolveSettings");

// 4. Pure pause rule matrix.
check(AdminControlService::pausedByEmptyServer(true, false, 0, false) === false, "director-alive: new default (pause off) does NOT pause with 0 players online");
check(AdminControlService::pausedByEmptyServer(true, false, 1, false) === false, "director-alive: new default (pause off) does NOT pause with 1 player online");
check(AdminControlService::pausedByEmptyServer(true, true, 0, false) === true, "director-alive: pause on + 0 players pauses (the toggle still works)");
check(AdminControlService::pausedByEmptyServer(true, true, 1, false) === false, "director-alive: pause on + 1 player does NOT pause (Shaakir solo-online case works either way)");
check(AdminControlService::pausedByEmptyServer(true, true, 0, true) === true, "director-alive: hand-paused simulation pauses regardless of players");
check(AdminControlService::pausedByEmptyServer(false, true, 0, false) === false, "director-alive: offline protection off means no empty-server pause even with the toggle on");
check(AdminControlService::pausedByEmptyServer(true, false, 0, true) === true, "director-alive: hand-paused simulation pauses even with the new default");

// 5. Offline protection is a separate rule from the pause (mutation
// boundary, player factions only — AI factions are never protected).
check(AdminControlService::factionIsOffline(true, [], "fac-a") === true, "director-alive: offline protection still applies to a player faction with nobody online");
check(AdminControlService::factionIsOffline(true, ["fac-a"], "fac-a") === false, "director-alive: offline protection lifts when a member is online");

// 6. TPS guard still degrades under load — the always-on director
// cannot kill the server. Thresholds: normal >= 18, degraded < 18,
// critical < 15 (DerpRules).
check(DerpRules::visibilityMode(20.0) === "normal", "director-alive: TPS 20 is normal mode");
check(DerpRules::visibilityMode(18.0) === "normal", "director-alive: TPS 18 is still normal mode");
check(DerpRules::visibilityMode(17.9) === "degraded", "director-alive: TPS below 18 degrades");
check(DerpRules::visibilityMode(15.0) === "degraded", "director-alive: TPS 15 is degraded, not critical");
check(DerpRules::visibilityMode(14.9) === "critical", "director-alive: TPS below 15 is critical");
check(DerpRules::visibleDefenderCap("normal") === 24, "director-alive: normal mode allows 24 visible derp defenders");
check(DerpRules::visibleDefenderCap("degraded") === 12, "director-alive: degraded mode halves visible derp defenders to 12");
check(DerpRules::visibleDefenderCap("critical") === 0, "director-alive: critical mode shows 0 visible derp defenders");
check(DerpRules::TPS_DEGRADED === 18.0 && DerpRules::TPS_CRITICAL === 15.0, "director-alive: TPS guard thresholds are 18 degraded / 15 critical");

// 7. TickBudget: the 8 ms AI share per 50 ms tick still bounds the
// always-on director's per-tick work (F43 fix relies on a fresh
// budget per tick; the guard itself is unchanged here).
check(TickBudget::AI_BUDGET_MS === 8.0, "director-alive: AI tick budget is still 8 ms of the 50 ms tick");
$freshBudget = new TickBudget(1000.0);
check($freshBudget->hasBudget(1005.0), "director-alive: fresh tick budget has budget 5 ms in");
check(!$freshBudget->hasBudget(1009.0), "director-alive: tick budget is exhausted past 8 ms, so excess AI work defers");

echo "All director-alive checks passed." . PHP_EOL;
