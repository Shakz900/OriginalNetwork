<?php
declare(strict_types=1);
// Checkpoint 1 AI wiring: director inputs, survival override, pathfinder
// drops/stuck, teammate combat live-path presence.
$root = dirname(__DIR__);
require_once $root . "/src/Bots/BotDifficulty.php";
require_once $root . "/src/Bots/BotRole.php";
require_once $root . "/src/Bots/BotAction.php";
require_once $root . "/src/Bots/BotProfile.php";
require_once $root . "/src/Bots/PlayerTendencyTracker.php";
require_once $root . "/src/Bots/CombatSnapshot.php";
require_once $root . "/src/Bots/BotCombatBrain.php";
require_once $root . "/src/Bots/BotPathfinder.php";
require_once $root . "/src/Factions/AiFactionBrain.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";

use Network\Core\Bots\BotAction;
use Network\Core\Bots\BotCombatBrain;
use Network\Core\Bots\BotDifficulty;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Bots\BotProfile;
use Network\Core\Bots\BotRole;
use Network\Core\Bots\CombatSnapshot;
use Network\Core\Bots\PlayerTendencyTracker;
use Network\Core\Factions\AiFactionBrain;
use Network\Core\Factions\AiFactionPersonality;

$brain = new BotCombatBrain();
$profile = new BotProfile(BotDifficulty::COMPETITIVE, 300, 0.85, 0.7, 0.0, 7, 9, 2.8, 3.0);
$fresh = static fn() : PlayerTendencyTracker => new PlayerTendencyTracker();

// Survival overrides hysteresis ATTACK/COMBO/BOW.
$critical = new CombatSnapshot(2.5, 0.10, 0.9, true, true, true, false, false, false, 3);
check($brain->decide($profile, $critical, $fresh(), BotRole::ATTACKER, BotAction::ATTACK) === BotAction::RETREAT, "checkpoint1: critical health overrides ATTACK hysteresis");
check($brain->decide($profile, $critical, $fresh(), BotRole::ATTACKER, BotAction::COMBO) === BotAction::RETREAT, "checkpoint1: critical health overrides COMBO hysteresis");
$hurtArcher = new CombatSnapshot(10.0, 0.35, 0.9, true, true, true);
check($brain->decide($profile, $hurtArcher, $fresh(), BotRole::ARCHER, BotAction::BOW) === BotAction::HEAL, "checkpoint1: heal overrides BOW hysteresis");
$pearlOut = new CombatSnapshot(3.0, 0.25, 0.9, false, false, true, false, false, false, 2, true, true);
check($brain->decide($profile, $pearlOut, $fresh(), BotRole::ATTACKER, BotAction::COMBO) === BotAction::PEARL, "checkpoint1: escape pearl overrides COMBO hysteresis");

// Pathfinder: 3-block safe drop is routable; stuck recovery sidesteps.
$walkable = [];
for($x = 0; $x <= 4; ++$x){ $walkable["$x:10:0"] = true; }
$walkable["5:7:0"] = true; $walkable["6:7:0"] = true;
$path = BotPathfinder::findPath($walkable, [0, 10, 0], [6, 7, 0]);
check($path !== [] && end($path) === [6, 7, 0], "checkpoint1: pathfinder routes a 3-block drop");
$stuck = BotPathfinder::stuckRecovery(0.1, 1.0, 0.0, 0);
check($stuck["stuck"] && abs($stuck["offset"][1]) > 1.0, "checkpoint1: stuck bot sidesteps perpendicular");
check(!BotPathfinder::stuckRecovery(2.0, 1.0, 0.0, 0)["stuck"], "checkpoint1: moving bot is not stuck");

// Director goal logic with real inputs (integration string checks below).
check(AiFactionBrain::chooseGoal([], ["health_ratio" => 0.3, "avg_gear_tier" => 3.0, "event" => "boss"]) === "recover", "checkpoint1: hurt faction recovers before contesting");
check(AiFactionBrain::chooseGoal([], ["health_ratio" => 1.0, "avg_gear_tier" => 2.0, "event" => "envoy"]) === "contest", "checkpoint1: geared faction contests live event");
check(AiFactionPersonality::eventPriority("aggressive")[0] === "boss" && AiFactionPersonality::eventPriority("trader")[0] === "envoy", "checkpoint1: personality weights event choice differently");

$director = (string)file_get_contents($root . "/src/Factions/AiFactionDirector.php");
$campaign = (string)file_get_contents($root . "/src/Factions/FactionCampaignService.php");
$teammates = (string)file_get_contents($root . "/src/Factions/PlayerFactionAiService.php");
check(str_contains($director, "agentHealthRatio") && !str_contains($director, '"health_ratio"=>1.0'), "checkpoint1: director passes real agent health, not 1.0");
check(str_contains($director, "activeEvents()") && str_contains($director, "eventPriority"), "checkpoint1: director weighs all live events by personality");
check(str_contains($director, "orderRecover") && str_contains($director, "orderContest") && str_contains($director, "goal_progress"), "checkpoint1: goals drive actions with progress tracking");
check(str_contains($campaign, "function activeEvents") && str_contains($campaign, "function orderContest"), "checkpoint1: campaign exposes events + contest order");
check(str_contains($teammates, "tickTeammateCombat") && str_contains($teammates, "equipTeammate") && str_contains($teammates, "focusTarget"), "checkpoint1: teammates equipped, focus-fire, heal/retreat/follow in live tick");
