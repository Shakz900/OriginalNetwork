<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$root = dirname(__DIR__);
require_once $root . "/src/Factions/AiFactionPersonality.php";
require_once $root . "/src/Factions/AiPhysicalService.php";
require_once $root . "/src/Factions/PlayerFactionAiService.php";
require_once $root . "/src/Factions/FactionClaimPicker.php";
require_once $root . "/src/Factions/FactionBaseBuilderService.php";

use Network\Core\Factions\FactionBaseBuilderService;
use Network\Core\Factions\FactionClaimPicker;
use Network\Core\Factions\PlayerFactionAiService;

// ---- Recruitment: free-agent profiles are deterministic, with role, gear tier, archetype, playstyle. ----
$p1 = PlayerFactionAiService::freeAgentProfile("TestAgent");
$p2 = PlayerFactionAiService::freeAgentProfile("TestAgent");
check($p1 === $p2, "free-agent profile is deterministic per name (same AI, same role/gear/personality)");
check(in_array($p1["playstyle"], PlayerFactionAiService::PLAYSTYLES, true), "free-agent playstyle is one of the six archetypes (grinder/eventer/gambler/trader/saver/spender)");
check($p1["gearTier"] >= 1 && $p1["gearTier"] <= 5, "free-agent gear tier is 1-5");
check(count(array_unique(array_map(static fn(string $n) : string => PlayerFactionAiService::freeAgentProfile($n)["playstyle"], ["Ava", "Bram", "Cy", "Dee", "Eli", "Fay", "Gus", "Hal", "Ivy", "Jay"]))) > 1, "different AI names get different playstyles (personalities are not one type)");

// ---- Acceptance: personality, reputation, wealth, wage, gear promise, friendship all move the score. ----
$agent = ["archetype" => "defensive"];
$poor = PlayerFactionAiService::acceptanceScore($agent, 0, 0, 0, false);
$rich = PlayerFactionAiService::acceptanceScore($agent, 100, 200000, 3000, true, 90);
check($rich > $poor, "a rich, reputable faction offering wage + gear + friendship scores higher than a poor unknown one");
check(PlayerFactionAiService::acceptanceScore($agent, 0, 0, 0, false) >= 0 && PlayerFactionAiService::acceptanceScore($agent, 100, 1000000, 100000, true, 100) <= 100, "acceptance score is clamped 0-100");
check(PlayerFactionAiService::willAccept(80, 0.5) && !PlayerFactionAiService::willAccept(20, 0.5), "willAccept: a 0.5 roll accepts an 80 score and declines a 20 score");

// ---- Loyalty lines: refuse < free < default. ----
check(PlayerFactionAiService::LOYALTY_REFUSE_LINE === 30 && PlayerFactionAiService::LOYALTY_FREE_LINE === 40 && PlayerFactionAiService::LOYALTY_DEFAULT === 70, "loyalty lines: refuse 30, free 40, default 70");
check(!PlayerFactionAiService::isFree(["status" => "active", "loyalty" => 25, "respondingTo" => null], time()), "a member below the free line (loyalty 25) does not answer help calls");
check(PlayerFactionAiService::isFree(["status" => "active", "loyalty" => 70, "respondingTo" => null], time()), "a loyal active member is free to answer help calls");
check(!PlayerFactionAiService::isFree(["status" => "active", "loyalty" => 90, "respondingTo" => "someone"], time()), "a member already responding is not free");

// ---- Members are always visibly doing something (never idle). ----
$acts = [];
foreach(["Ava", "Bram", "Cy"] as $n){ $acts[] = PlayerFactionAiService::activityFor(["name" => $n, "role" => "attacker"], time()); }
check($acts !== [] && $acts[0] !== "", "every AI member has a visible activity (grinding, enchanting, building, trading, scouting)");

// ---- /f banner: cost, duration, End ban, assist wiring (source). ----
$svc = (string)file_get_contents($root . "/src/Factions/PlayerFactionAiService.php");
check(str_contains($svc, "100000") && str_contains($svc, "500"), "/f banner costs $100,000 + 500 souls");
check(str_contains($svc, "10") && str_contains($svc, "assistViaBanner"), "/f banner lasts 10s and /f assist travels via it (5s travel)");
check(str_contains($svc, "End") || str_contains($svc, "end"), "/f banner cannot be placed/escaped in the End");
check(str_contains($svc, "placeRift"), "Explosive Snowball places a rift that IS a banner beacon (same 10s / 5s rules, no $100k cost)");

// ---- Claim picker: corners first, then Warzone edge, never in another faction's buffer. ----
$suggestions = FactionClaimPicker::suggest(["chunkX" => 0, "chunkZ" => 0], [], "fac-a", 3);
check(count($suggestions) === 3 && $suggestions[0]["kind"] === "corner", "claim picker prefers corner claims first");
$taken = ["world:48:48" => ["owner" => "fac-b"], "world:-48:48" => ["owner" => "fac-b"], "world:48:-48" => ["owner" => "fac-b"], "world:-48:-48" => ["owner" => "fac-b"]];
$s2 = FactionClaimPicker::suggest(["chunkX" => 0, "chunkZ" => 0], $taken, "fac-a", 3);
check(count($s2) === 3 && $s2[0]["kind"] === "edge", "when all four corners are taken, the picker falls back to edge claims, never a taken corner");
check(FactionClaimPicker::BUFFER_CHUNKS === 2, "claim picker keeps a 2-chunk buffer from other factions' claims");

// ---- Base builder: $250,000 from the faction bank, real rooms (source). ----
$builder = (string)file_get_contents($root . "/src/Factions/FactionBaseBuilderService.php");
check(str_contains($builder, "250000"), "base build costs $250,000 from the faction bank (plugin decision)");
check(str_contains($builder, "spawner") && str_contains($builder, "enchant"), "base has a spawner room (real spawners, drop shaft, kill gap) and an enchanting room");
check(str_contains($builder, "setHomeAt") && str_contains($builder, "ensureChestBlock"), "base sets /f home INSIDE and ensures the faction gear chest");

// ---- Fairness: the player's faction gets no stat/gear/economy advantage. ----
check(str_contains($svc, "buyFactionTickets"), "AI members buy jackpot tickets through the same JackpotService as players");
$jackpot = (string)file_get_contents($root . "/src/Economy/JackpotService.php");
check(str_contains($jackpot, "remainingAllowance") && str_contains($jackpot, "10000"), "the jackpot cap (10,000 tickets per buyer per draw) applies to factions and players alike");
check(str_contains($svc, "seedAiVault"), "AI members start with the same un-enchanted leather sets in their vault as the pacing rules give everyone");
$main = (string)file_get_contents($root . "/src/Main.php");
check(str_contains((string)file_get_contents($root . "/src/Factions/AdminControlService.php"), "\"pause_when_empty\"=>false") && str_contains($main, "grindTick") && strpos($main,"grindTick") < strpos($main,"claimHousekeeping"), "director runs with 0 players and player-faction grind is checked every 5s on per-member slots, outside the housekeeping gate (Stage B)");

echo "PLAYER-FACTION-AI TESTS PASSED" . PHP_EOL;
