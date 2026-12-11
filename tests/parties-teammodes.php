<?php

declare(strict_types=1);

/**
 * Parties + Hall of Fame + larger team modes tests — run standalone:
 * php tests/parties-teammodes.php (also loadable by tests/run.php).
 *
 * Covers the pure layers: PartyService lifecycle + invite expiry +
 * cap 5, queue-as-party in MatchmakingQueue (never split, unranked
 * only, equal-size pairing, clean mid-queue removal), TeamSizeRules
 * (5v5/6v6 rosters + spawn spread, 10v10 refused with a reason),
 * MatchManager::createTeamMatch (6v6, 5v5 regression), and
 * HallOfFameService rendering from real season-archive files.
 * The live layers (Main wiring, /party + /practice party commands,
 * BotTeamMatchService::start on a server) need a PocketMine server,
 * so they are covered by the Axolotl server load test instead.
 */

use Network\Core\Bots\TeamSizeRules;
use Network\Core\Factions\HallOfFameService;
use Network\Core\Matchmaking\MatchmakingQueue;
use Network\Core\Matchmaking\QueueEntry;
use Network\Core\Player\PartyService;
use Network\Core\Practice\MatchManager;

require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Player/PartyService.php';
require_once __DIR__ . '/../src/Matchmaking/QueueEntry.php';
require_once __DIR__ . '/../src/Matchmaking/MatchmakingQueue.php';
require_once __DIR__ . '/../src/Practice/MatchStatus.php';
require_once __DIR__ . '/../src/Practice/PracticeMatch.php';
require_once __DIR__ . '/../src/Practice/MatchManager.php';
require_once __DIR__ . '/../src/Bots/BotRole.php';
require_once __DIR__ . '/../src/Bots/TeamSizeRules.php';
require_once __DIR__ . '/../src/Factions/HallOfFameService.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$tmp = sys_get_temp_dir() . "/originalnetwork-parties-" . getmypid();
@mkdir($tmp, 0777, true);
$t0 = time();

// ---- Parties: create / invite / accept ----
$parties = new PartyService($tmp . "/parties.json");
$created = $parties->create("uuid-leader", "Leader", $t0);
check($created["ok"] && $created["party"] !== null, "party: leader creates a party");
$partyId = (string) $created["party"]["id"];
check(count($created["party"]["members"]) === 1, "party: new party has exactly the leader");
$dup = $parties->create("uuid-leader", "Leader", $t0);
check(!$dup["ok"], "party: a player already in a party cannot create another");
$notLeader = $parties->invite($partyId, "uuid-stranger", "uuid-a", "Alice", $t0);
check(!$notLeader["ok"], "party: only the leader can invite");
$inv = $parties->invite($partyId, "uuid-leader", "uuid-a", "Alice", $t0);
check($inv["ok"], "party: leader invites a player");
$invAgain = $parties->invite($partyId, "uuid-leader", "uuid-a", "Alice", $t0);
check(!$invAgain["ok"], "party: the same player cannot be invited twice");
$acc = $parties->accept("uuid-a", $partyId, $t0 + 10);
check($acc["ok"] && count($acc["party"]["members"]) === 2, "party: invited player accepts and joins");
$noInvite = $parties->accept("uuid-nobody", $partyId, $t0 + 10);
check(!$noInvite["ok"], "party: accept with no invite is refused");
$invB = $parties->invite($partyId, "uuid-leader", "uuid-b", "Bob", $t0 + 10);
check($invB["ok"], "party: second invite works");
$dec = $parties->decline("uuid-b", $partyId);
check($dec["ok"] && $parties->getPartyFor("uuid-b") === null, "party: decline removes the invite");

// ---- Parties: invite expiry ----
$invC = $parties->invite($partyId, "uuid-leader", "uuid-c", "Carol", $t0 + 10);
check($invC["ok"], "party: invite issued for expiry test");
$expired = $parties->accept("uuid-c", $partyId, $t0 + 10 + PartyService::INVITE_EXPIRY_SECONDS + 1);
check(!$expired["ok"] && str_contains((string) $expired["error"], "expired"), "party: invite expires after " . PartyService::INVITE_EXPIRY_SECONDS . "s and cannot be accepted");
check($parties->pendingInvitesFor("uuid-c", $t0 + 71) === [], "party: expired invite is pruned");

// ---- Parties: cap 5 enforced ----
foreach([["uuid-d", "Dan"], ["uuid-e", "Eve"], ["uuid-f", "Fay"]] as [$uuid, $name]){
    $r = $parties->invite($partyId, "uuid-leader", $uuid, $name, $t0 + 20);
    check($r["ok"], "party: invite " . $name . " towards the cap");
    $r = $parties->accept($uuid, $partyId, $t0 + 25);
    check($r["ok"], "party: " . $name . " joins");
}
check(count($parties->getParty($partyId)["members"]) === 5, "party: party is full at 5 members (cap)");
$full = $parties->invite($partyId, "uuid-leader", "uuid-g", "Gus", $t0 + 30);
check(!$full["ok"] && str_contains((string) $full["error"], "full"), "party: 6th member refused at the cap of 5");

// ---- Parties: kick / leader leave promotes / disband ----
$kicked = $parties->kick("uuid-leader", "uuid-f");
check($kicked["ok"] && count($kicked["party"]["members"]) === 4, "party: leader kicks a member");
$selfKick = $parties->kick("uuid-leader", "uuid-leader");
check(!$selfKick["ok"], "party: leader cannot kick themselves (leave instead)");
$nonLeaderKick = $parties->kick("uuid-a", "uuid-d");
check(!$nonLeaderKick["ok"], "party: non-leader cannot kick");
$left = $parties->leave("uuid-leader", $t0 + 40);
check($left["ok"] && !$left["disbanded"] && (string) $left["party"]["leaderUuid"] === "uuid-a", "party: leader leaving promotes the longest-standing member");
$gone = $parties->leave("uuid-a", $t0 + 41);
check($gone["ok"] && (string) $gone["party"]["leaderUuid"] === "uuid-d", "party: leadership passes on again");
$dis = $parties->disband("uuid-d");
check($dis["ok"] && $parties->getPartyFor("uuid-d") === null && $parties->getPartyFor("uuid-e") === null, "party: leader disbands, everyone is out");
$noParty = $parties->leave("uuid-d", $t0 + 50);
check(!$noParty["ok"], "party: leaving with no party is refused");

// ---- Parties: last member leaving disbands; persistence across reload ----
$created2 = $parties->create("uuid-solo", "Solo", $t0 + 60);
check($created2["ok"], "party: fresh party for disband-on-leave test");
$last = $parties->leave("uuid-solo", $t0 + 61);
check($last["ok"] && ($last["disbanded"] ?? false) && $parties->getParty((string) $created2["party"]["id"]) === null, "party: last member leaving disbands the party");
$created3 = $parties->create("uuid-p1", "P1", $t0 + 70);
$parties->invite((string) $created3["party"]["id"], "uuid-p1", "uuid-p2", "P2", $t0 + 70);
$parties->accept("uuid-p2", (string) $created3["party"]["id"], $t0 + 71);
$reloaded = new PartyService($tmp . "/parties.json");
$again = $reloaded->getPartyFor("uuid-p2");
check($again !== null && count($again["members"]) === 2, "party: parties survive a reload from parties.json");

// ---- Queue-as-party: enqueue, equal-size pairing, never split ----
$queue = new MatchmakingQueue();
$solo = new QueueEntry("uuid-s1", "Solo1", "nodebuff", false, 1000, $t0);
check($queue->enqueue($solo), "queue: solo enqueue still works (regression)");
$solo2 = new QueueEntry("uuid-s2", "Solo2", "nodebuff", false, 1000, $t0 + 1);
check($queue->enqueue($solo2), "queue: second solo enqueue works");
$found = $queue->findOpponent($solo);
check($found !== null && $found->uuid === "uuid-s2", "queue: solo findOpponent still pairs solos (regression)");
$queue->remove("uuid-s1");
$queue->remove("uuid-s2");

$partyA = new QueueEntry("uuid-pa-leader", "PA", "nodebuff", false, 1000, $t0, "party-a", ["uuid-pa-leader", "uuid-pa-2", "uuid-pa-3"]);
check($queue->enqueueParty($partyA), "queue: party of 3 queues together (unranked)");
check($queue->isQueued("uuid-pa-2") && $queue->isQueued("uuid-pa-3"), "queue: every party member is marked queued");
check($queue->isPartyQueued("party-a"), "queue: party is tracked as queued");
$soloBlocked = new QueueEntry("uuid-pa-2", "PA2", "nodebuff", false, 1000, $t0);
check(!$queue->enqueue($soloBlocked), "queue: a queued party member cannot solo-queue");
$rankedParty = new QueueEntry("uuid-pb-leader", "PB", "nodebuff", true, 1000, $t0, "party-b", ["uuid-pb-leader", "uuid-pb-2"]);
check(!$queue->enqueueParty($rankedParty), "queue: ranked party queue is refused (unranked-only)");
$partyB2 = new QueueEntry("uuid-pb-leader", "PB", "nodebuff", false, 1000, $t0 + 5, "party-b", ["uuid-pb-leader", "uuid-pb-2"]);
check($queue->enqueueParty($partyB2), "queue: second party (size 2) queues");
$noMatch = $queue->findPartyOpponent($partyA);
check($noMatch === null, "queue: a 3-party is NOT paired with a 2-party (equal sizes only)");
$partyC = new QueueEntry("uuid-pc-leader", "PC", "nodebuff", false, 1000, $t0 + 6, "party-c", ["uuid-pc-leader", "uuid-pc-2", "uuid-pc-3"]);
check($queue->enqueueParty($partyC), "queue: third party (size 3) queues");
$match = $queue->findPartyOpponent($partyA);
check($match !== null && $match->partyId === "party-c", "queue: a 3-party pairs with the waiting 3-party");
$soloVsParty = new QueueEntry("uuid-s3", "Solo3", "nodebuff", false, 1000, $t0 + 7);
$queue->enqueue($soloVsParty);
check($queue->findOpponent($soloVsParty) === null, "queue: a solo seeker is never matched against a party entry");
$queue->remove("uuid-s3");

// Party leaving mid-queue removes the whole party cleanly.
$removed = $queue->remove("uuid-pa-3");
check($removed !== null && $removed->partyId === "party-a", "queue: removing one party member removes the whole party entry");
check(!$queue->isQueued("uuid-pa-leader") && !$queue->isQueued("uuid-pa-2") && !$queue->isQueued("uuid-pa-3"), "queue: no party member stays queued after the party is removed");
check($queue->isPartyQueued("party-c"), "queue: the opposing party is untouched by the removal");
$removedParty = $queue->removeParty("party-c");
check($removedParty !== null && !$queue->isPartyQueued("party-c") && !$queue->isQueued("uuid-pc-leader"), "queue: removeParty clears every member");
$queue->removeParty("party-b");

// ---- Larger team modes: TeamSizeRules ----
check(TeamSizeRules::isSupported(5) && TeamSizeRules::isSupported(6), "teams: 5v5 and 6v6 are supported sizes");
check(!TeamSizeRules::isSupported(10), "teams: 10v10 is not a supported bot-arena size");
check(count(TeamSizeRules::allyRoles(5)) === 4 && count(TeamSizeRules::enemyRoles(5)) === 5, "teams: 5v5 keeps the original rosters (4 allies + player, 5 enemies)");
check(count(TeamSizeRules::allyRoles(6)) === 5 && count(TeamSizeRules::enemyRoles(6)) === 6, "teams: 6v6 scales rosters (5 allies + player, 6 enemies)");
check(TeamSizeRules::allyRoles(5)[0] === \Network\Core\Bots\BotRole::ATTACKER, "teams: 5v5 ally roster starts with the original attacker role");
$maxOffset6 = 0.0;
for($i = 0; $i < 6; ++$i){
    $maxOffset6 = max($maxOffset6, abs(TeamSizeRules::spawnOffset($i, 6)));
}
check($maxOffset6 === 5.0, "teams: 6v6 spawn spread spans -5..+5, inside the 25x25 arena and clear of the +/-9 spawn pads");
$tenRefused = false;
$tenReason = "";
try{
    TeamSizeRules::requireSupported(10);
}catch(InvalidArgumentException $exception){
    $tenRefused = true;
    $tenReason = $exception->getMessage();
}
check($tenRefused && str_contains($tenReason, "10v10"), "teams: 10v10 is refused with a clear reason (arena cannot fit 20 fighters)");
$sevenRefused = false;
try{
    TeamSizeRules::requireSupported(7);
}catch(InvalidArgumentException){
    $sevenRefused = true;
}
check($sevenRefused, "teams: an arbitrary size (7) is refused");

// ---- MatchManager: team matches + 5v5/duel regression ----
$matches = new MatchManager();
$teamMatch = $matches->createTeamMatch("nodebuff", ["a1", "a2", "a3", "a4", "a5", "a6"], ["b1", "b2", "b3", "b4", "b5", "b6"]);
check($teamMatch->getTeamSize("A") === 6 && $teamMatch->getTeamSize("B") === 6, "match: 6v6 team match starts with 6 per side");
check($teamMatch->getMode() === "unranked_team", "match: party team match is unranked");
check($matches->isInMatch("a3") && $matches->isInMatch("b6"), "match: all 12 team members are in the match");
$duel = $matches->createDuel("nodebuff", "d1", "d2", false);
check($duel->getTeamSize("A") === 1 && $duel->getTeamSize("B") === 1 && $duel->getMode() === "unranked_duel", "match: 1v1 duel behaviour unchanged (regression)");
$dupFailed = false;
try{
    $matches->createTeamMatch("nodebuff", ["a1", "x"], ["y", "z"]);
}catch(LogicException){
    $dupFailed = true;
}
check($dupFailed, "match: a player already in a match cannot join a team match");
$matches->cancel($teamMatch->getId());
$matches->cancel($duel->getId());
check(!$matches->isInMatch("a1"), "match: cancelling a team match releases its players");

// ---- Hall of Fame: renders from real season archives ----
$hofDir = $tmp . "/hof";
@mkdir($hofDir, 0777, true);
$season1 = [
    "season" => ["state" => "ARCHIVED", "number" => 1, "started" => $t0 - 100000],
    "events" => [
        ["id" => "e1", "type" => "faction_war_score", "actor" => "nebulakings", "target" => "nebulakings", "faction" => "nebulakings", "detail" => "Outpost capture (+150 war score)", "severity" => 2, "time" => $t0 - 90000],
        ["id" => "e2", "type" => "faction_war_score", "actor" => "nebulakings", "target" => "nebulakings", "faction" => "nebulakings", "detail" => "KOTH win (+50 war score)", "severity" => 2, "time" => $t0 - 80000],
        ["id" => "e3", "type" => "faction_war_score", "actor" => "solarorder", "target" => "solarorder", "faction" => "solarorder", "detail" => "Raid breach (+100 war score)", "severity" => 2, "time" => $t0 - 70000],
        ["id" => "e4", "type" => "koth", "actor" => "nebulakings", "target" => "", "faction" => "", "detail" => "NebulaKings captured the central hill", "severity" => 8, "time" => $t0 - 60000],
        ["id" => "e5", "type" => "koth", "actor" => "nebulakings", "target" => "", "faction" => "", "detail" => "NebulaKings captured the central hill", "severity" => 8, "time" => $t0 - 50000],
        ["id" => "e6", "type" => "koth", "actor" => "solarorder", "target" => "", "faction" => "", "detail" => "SolarOrder captured the central hill", "severity" => 8, "time" => $t0 - 40000],
        ["id" => "e7", "type" => "faction_war_kill", "actor" => "Shaakir", "target" => "Rival", "faction" => "NebulaKings", "detail" => "NebulaKings defeated SolarOrder in faction warfare", "severity" => 6, "time" => $t0 - 30000],
        ["id" => "e8", "type" => "ai_war_result", "actor" => "solarorder", "target" => "nebulakings", "faction" => "solarorder", "detail" => "solarorder won its autonomous campaign against nebulakings", "severity" => 6, "time" => $t0 - 20000],
        ["id" => "e9", "type" => "faction_top_payout", "actor" => "system", "target" => "", "faction" => "", "detail" => "Daily Faction Top rewards distributed to the top three factions", "severity" => 5, "time" => $t0 - 10000],
    ],
    "relations" => [],
    "reputation" => ["Shaakir" => 42, "VaultKing" => 30],
];
file_put_contents($hofDir . "/season-1-archive.json", json_encode($season1, JSON_PRETTY_PRINT));
$hof = new HallOfFameService($hofDir);
$page = $hof->hallOfFamePage();
check($page["seasons"] === [1], "hof: archived season 1 is listed");
$byKey = [];
foreach($page["categories"] as $category){
    $byKey[$category["key"]] = $category;
}
check(isset($byKey["war_score"]) && $byKey["war_score"]["rows"][0]["name"] === "nebulakings" && $byKey["war_score"]["rows"][0]["value"] === 200, "hof: most war score reads the archive (NebulaKings 150 + 50 = 200, ahead of SolarOrder 100)");
check(isset($byKey["koth"]) && $byKey["koth"]["rows"][0]["name"] === "nebulakings" && $byKey["koth"]["rows"][0]["value"] === 2, "hof: most KOTH captures counts koth events (NebulaKings 2, SolarOrder 1)");
check(isset($byKey["war_kills"]) && $byKey["war_kills"]["rows"][0]["name"] === "NebulaKings" && $byKey["war_kills"]["rows"][0]["value"] === 1, "hof: most faction-war kills counts war-kill events per faction");
check(isset($byKey["ai_war_wins"]) && $byKey["ai_war_wins"]["rows"][0]["name"] === "solarorder" && $byKey["ai_war_wins"]["rows"][0]["value"] === 1, "hof: most AI war victories counts ai_war_result events");
check(isset($byKey["reputation"]) && $byKey["reputation"]["rows"][0]["name"] === "Shaakir" && $byKey["reputation"]["rows"][0]["value"] === 42, "hof: highest reputation reads the archive reputation map");
check(!isset($byKey["ftop"]) && !isset($byKey["richest"]) && !isset($byKey["richest_faction"]), "hof: no richest-faction / F Top category is invented (archives record no faction wealth)");
check(count($page["omitted"]) === 1 && str_contains($page["omitted"][0], "F Top"), "hof: the omitted F Top category is recorded explicitly, not silently dropped");
$lines = $hof->formatPage($page);
check(count($lines) > 5 && str_contains($lines[0], "HALL OF FAME"), "hof: page formats to chat lines for /network history");
$livePage = $hof->hallOfFamePage(
    [["id" => "live1", "type" => "koth", "actor" => "frostborn", "target" => "", "faction" => "", "detail" => "Frostborn captured the central hill", "severity" => 8, "time" => $t0]],
    ["FrostbornFan" => 99]
);
$liveByKey = [];
foreach($livePage["categories"] as $category){
    $liveByKey[$category["key"]] = $category;
}
check($liveByKey["koth"]["rows"][0]["name"] === "nebulakings" && count($liveByKey["koth"]["rows"]) === 3, "hof: live-season events merge with archived seasons");
check($liveByKey["reputation"]["rows"][0]["name"] === "FrostbornFan", "hof: live-season reputation merges with archived reputation");
$emptyHof = new HallOfFameService($tmp . "/hof-empty");
@mkdir($tmp . "/hof-empty", 0777, true);
$emptyPage = $emptyHof->hallOfFamePage();
check($emptyPage["categories"] === [] && $emptyPage["seasons"] === [], "hof: no archives means an empty page, not invented records");

echo "ALL PARTIES/TEAMMODES TESTS PASSED" . PHP_EOL;
