<?php
declare(strict_types=1);

// Combat AI: brain decisions, tendency exploitation, difficulty kits,
// combo/strafe, team focus-fire, and the big-brain layers (personality,
// memory, fight planning, gear progression, grind loop).
// Functional tests for the pure classes + string checks for the services
// that need a live server (same style as tests/ai-faction-systems.php).
// Run: php tests/bot-combat-ai.php

$root = dirname(__DIR__);
require_once $root . "/src/Bots/BotDifficulty.php";
require_once $root . "/src/Bots/BotRole.php";
require_once $root . "/src/Bots/BotAction.php";
require_once $root . "/src/Bots/BotTargetScorer.php";
require_once $root . "/src/Bots/BotFormation.php";
require_once $root . "/src/Bots/BotMovementPlanner.php";
require_once $root . "/src/Bots/BotProfile.php";
require_once $root . "/src/Bots/PlayerTendencyTracker.php";
require_once $root . "/src/Bots/CombatSnapshot.php";
require_once $root . "/src/Bots/BotCombatBrain.php";
require_once $root . "/src/Bots/BotPersonality.php";
require_once $root . "/src/Bots/BotMemory.php";
require_once $root . "/src/Bots/BotFightPlanner.php";
require_once $root . "/src/Bots/BotTeamComms.php";
require_once $root . "/src/Bots/BotTaunts.php";
require_once $root . "/src/Bots/BotGearProgression.php";
require_once $root . "/src/Bots/BotWorldState.php";
require_once $root . "/src/Bots/BotGrindBrain.php";

use Network\Core\Bots\BotAction;
use Network\Core\Bots\BotCombatBrain;
use Network\Core\Bots\BotDifficulty;
use Network\Core\Bots\BotFightPlanner;
use Network\Core\Bots\BotFormation;
use Network\Core\Bots\BotGearProgression;
use Network\Core\Bots\BotGrindBrain;
use Network\Core\Bots\BotMemory;
use Network\Core\Bots\BotMovementPlanner;
use Network\Core\Bots\BotPersonality;
use Network\Core\Bots\BotProfile;
use Network\Core\Bots\BotRole;
use Network\Core\Bots\BotTargetScorer;
use Network\Core\Bots\BotTaunts;
use Network\Core\Bots\BotTeamComms;
use Network\Core\Bots\BotWorldState;
use Network\Core\Bots\CombatSnapshot;
use Network\Core\Bots\PlayerTendencyTracker;

$assert = static function(bool $ok, string $message) : void{
    if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
    echo "PASS: " . $message . PHP_EOL;
};

$brain = new BotCombatBrain();
$elite = new BotProfile(BotDifficulty::ELITE, 200, 1.0, 0.84, 0.0, 9, 11, 2.9, 3.0);
$casual = new BotProfile(BotDifficulty::CASUAL, 450, 0.7, 0.52, 0.0, 6, 8, 2.75, 2.95);
$beginner = new BotProfile(BotDifficulty::BEGINNER, 650, 0.58, 0.35, 0.0, 5, 7, 2.7, 2.9);
$fresh = static fn() : PlayerTendencyTracker => new PlayerTendencyTracker();

// --- Brain: new decisions ---------------------------------------------
$pearlState = new CombatSnapshot(14.0, 0.9, 0.8, false, false, true, false, false, false, 0, true, true);
$assert($brain->decide($elite, $pearlState, $fresh()) === BotAction::PEARL, "healthy elite bot pearls to close a 14-block gap");
$escapeState = new CombatSnapshot(3.0, 0.25, 0.8, false, false, true, false, false, false, 0, true, true);
$assert($brain->decide($elite, $escapeState, $fresh()) === BotAction::PEARL, "hurt bot escape-pearls when the opponent is on top of it");
$speedState = new CombatSnapshot(7.0, 0.9, 0.8, false, false, true, false, false, false, 0, false, false, true, true, false, false, true);
$assert($brain->decide($elite, $speedState, $fresh()) === BotAction::SPEED, "bot drinks swiftness to run down a fleeing opponent");
$gappleState = new CombatSnapshot(6.0, 0.5, 0.8, false, false, true, false, false, false, 0, false, false, false, false, true, true);
$assert($brain->decide($elite, $gappleState, $fresh()) === BotAction::GAPPLE, "bot eats a gapple at safe distance while low");
$punishState = new CombatSnapshot(2.5, 0.9, 0.5, false, false, true, false, true);
$assert($brain->decide($casual, $punishState, $fresh()) === BotAction::PUNISH, "bot punishes an opponent caught mid-heal");
$comboState = new CombatSnapshot(2.5, 0.9, 0.9, false, false, true, false, false, false, 3);
$assert($brain->decide($casual, $comboState, $fresh()) === BotAction::COMBO, "bot keeps combo pressure while hits are landing");
$bowState = new CombatSnapshot(10.0, 0.9, 0.8, false, false, true);
$assert($brain->decide($casual, $bowState, $fresh(), BotRole::ARCHER) === BotAction::BOW, "archer holds bow range instead of walking into sword range");
$assert($brain->decide($elite, new CombatSnapshot(10.0, 0.9, 0.8, false, false, true, false, false, false, 0, true, true), $fresh()) === BotAction::PEARL
    && $brain->decide($beginner, new CombatSnapshot(10.0, 0.9, 0.8, false, false, true, false, false, false, 0, true, true), $fresh()) === BotAction::APPROACH,
    "per-difficulty aggression: elite pearls from 10 blocks, beginner walks");

// --- Brain: existing behaviour still holds -----------------------------
$healState = new CombatSnapshot(2.0, 0.25, 0.8, true, true, true);
$assert($brain->decide($casual, $healState, $fresh()) === BotAction::HEAL, "bot chooses a healing action at critical health when a potion is ready");
$retreatState = new CombatSnapshot(2.0, 0.15, 0.8, true, true, true);
$assert($brain->decide($casual, $retreatState, $fresh()) === BotAction::RETREAT, "critically low bot retreats before taking another fight");
$approachState = new CombatSnapshot(5.0, 0.9, 0.8, false, false, true);
$assert($brain->decide($casual, $approachState, $fresh()) === BotAction::APPROACH, "bot closes distance when opponent is out of reach");
$protectState = new CombatSnapshot(2.0, 0.9, 0.8, false, false, true, true);
$assert($brain->decide($casual, $protectState, $fresh(), BotRole::SUPPORT) === BotAction::PROTECT_TEAMMATE, "support role prioritises a critical teammate");
$finishState = new CombatSnapshot(2.5, 0.9, 0.20, false, false, true);
$assert($brain->decide($casual, $finishState, $fresh(), BotRole::ATTACKER) === BotAction::ATTACK, "attacker commits to a weakened opponent in range");

// --- Tendency exploitation ---------------------------------------------
$healer = $fresh();
for($i = 0; $i < 4; ++$i){ $healer->recordHeal(); }
$healer->recordAttack();
$assert($healer->isHabitualHealer() && $healer->getHealingFrequency() === 0.8, "tracker spots a habitual healer");
$punishHealerState = new CombatSnapshot(2.5, 0.9, 0.5, false, false, true);
$assert($brain->decide($casual, $punishHealerState, $healer) === BotAction::PUNISH, "brain punishes a habitual healer instead of letting them reset");
$retreater = $fresh();
for($i = 0; $i < 4; ++$i){ $retreater->recordRetreat(); }
$retreater->recordAttack();
$assert($retreater->isHabitualRetreater(), "tracker spots a habitual retreater");
$chaseState = new CombatSnapshot(7.0, 0.9, 0.8, false, false, true, false, false, false, 0, false, false, true, true);
$assert($brain->decide($casual, $chaseState, $retreater) === BotAction::SPEED, "brain uses speed to run down a habitual retreater");
$pearler = $fresh();
for($i = 0; $i < 2; ++$i){ $pearler->recordPearl(); }
for($i = 0; $i < 6; ++$i){ $pearler->recordAttack(); }
$assert($pearler->isHabitualPearler() && $pearler->getPearlFrequency() === 0.25, "tracker records pearl frequency");

// --- Personality --------------------------------------------------------
$assert(BotPersonality::AGGRESSIVE->aggressionBonus() > BotPersonality::DEFENSIVE->aggressionBonus(), "aggressive personality presses harder than defensive");
$assert(BotPersonality::forBot(BotDifficulty::ELITE, 7) === BotPersonality::forBot(BotDifficulty::ELITE, 7), "personality pick is deterministic per bot");
$eliteGrinder = false;
for($seed = 0; $seed < 10; ++$seed){
    if(BotPersonality::forBot(BotDifficulty::ELITE, $seed) === BotPersonality::GRINDER){ $eliteGrinder = true; }
}
$assert(!$eliteGrinder, "elite bots never roll the grinder personality");
$assert(BotCombatBrain::aggression(BotDifficulty::ELITE) > BotCombatBrain::aggression(BotDifficulty::BEGINNER), "elite aggression exceeds beginner aggression");

// --- Memory / learning --------------------------------------------------
$memory = new BotMemory();
$memory->recordDeath("Rival", 10.0, 20.0);
$memory->recordDeath("Rival", 10.0, 20.0);
$assert($memory->grudgeAgainst("Rival") === 2 && $memory->topGrudge() === "Rival", "memory holds a grudge against a repeated killer");
$assert($memory->isTrapSpot(11.0, 21.0) && !$memory->isTrapSpot(100.0, 100.0), "memory marks death spots as traps to avoid chasing into");
$memory->recordLostFight("bow_kite");
$assert($memory->counterFor("bow_kite") === null, "one loss is noise, not a lesson");
$memory->recordLostFight("bow_kite");
$assert($memory->counterFor("bow_kite") === "pearl_close", "a repeated loss teaches a counter-tactic");
$memory->recordRaid("Raider");
$assert($memory->topRaider() === "Raider", "memory tracks who keeps raiding");
$restored = BotMemory::fromArray($memory->toArray());
$assert($restored->grudgeAgainst("Rival") === 2 && $restored->isTrapSpot(11.0, 21.0), "memory survives a save/load round-trip");

// --- Fight planner: risk, prediction, goals -----------------------------
$winnable = BotFightPlanner::assessFight(0.9, 0.9, 0.3, 0.3, 2, 1);
$assert($winnable["verdict"] === "fight", "planner takes a fight it should win");
$lost = BotFightPlanner::assessFight(0.2, 0.2, 0.9, 0.9, 0, 3);
$assert($lost["verdict"] === "retreat", "planner retreats from a fight it cannot win");
$predicted = BotFightPlanner::predictPosition([0.0, 0.0, 0.0], [1.0, 0.0, 0.0], 10.0);
$assert(abs($predicted[0] - 10.0) < 0.001, "planner predicts where a moving target will be");
$intercept = BotFightPlanner::interceptPoint([0.0, 0.0, 0.0], [10.0, 0.0, 0.0], [1.0, 0.0, 0.0], 2.0);
$assert(abs($intercept[0] - 17.5) < 0.001, "planner cuts a fleeing target off instead of chasing its trail");
$assert(!BotFightPlanner::shouldChase(0.9, 0.5, 1, 1, true, false), "planner never chases into a known trap spot");
$assert(BotFightPlanner::shouldChase(0.9, 0.3, 1, 1, false, false), "planner chases a low-health target");
$assert(BotFightPlanner::lootVsRisk(100.0, 0.1)["worthIt"] && !BotFightPlanner::lootVsRisk(10.0, 0.9)["worthIt"], "loot-vs-risk weighs prize against danger");
$assert(BotFightPlanner::nextGoal(BotGearProgression::STAGE_DIAMOND, 0.9, true, false, true) === BotFightPlanner::GOAL_DEFEND, "defending the base outranks everything");
$assert(BotFightPlanner::nextGoal(BotGearProgression::STAGE_GOD, 0.9, false, true, true) === BotFightPlanner::GOAL_CONTEST, "a geared bot contests a live event");
$assert(BotFightPlanner::nextGoal(BotGearProgression::STAGE_STARTER, 0.9, false, false, false) === BotFightPlanner::GOAL_GRIND, "an ungeared bot grinds first");

// --- Gear progression ----------------------------------------------------
$assert(BotGearProgression::stageFor(BotDifficulty::BEGINNER, 0, 0, 0) === BotGearProgression::STAGE_STARTER, "a fresh beginner starts at starter gear");
$assert(BotGearProgression::stageFor(BotDifficulty::ELITE, 0, 0, 0) === BotGearProgression::STAGE_DIAMOND, "an elite starts visibly better geared than a beginner");
$assert(BotGearProgression::stageFor(BotDifficulty::CASUAL, 30, 0, 0) === BotGearProgression::STAGE_GSET, "thirty days of play builds a G-Set");
$assert(BotGearProgression::gearScoreForStage(BotGearProgression::STAGE_GOD) === 1.0, "god gear scores a full 1.0");
$assert(BotGearProgression::setForRole(BotRole::ARCHER) === "ranger" && BotGearProgression::archetypeForRole(BotRole::TANK) === "tank", "roles build toward their own sets and loadouts");
$assert(str_contains(BotGearProgression::nextGoal(BotGearProgression::STAGE_STARTER), "iron"), "starter goal is to mine iron");

// --- Grind loop -----------------------------------------------------------
$world = static fn(array $overrides) : BotWorldState => new BotWorldState(
    $overrides["health"] ?? 0.9,
    $overrides["stage"] ?? BotGearProgression::STAGE_DIAMOND,
    $overrides["gold"] ?? 100.0,
    $overrides["enemies"] ?? 0,
    $overrides["allies"] ?? 0,
    $overrides["enemyDistance"] ?? 30.0,
    $overrides["enemyHealth"] ?? 0.9,
    $overrides["enemyGear"] ?? 0.5,
    $overrides["ownGear"] ?? 0.45,
    $overrides["baseUnderAttack"] ?? false,
    $overrides["eventActive"] ?? false,
    $overrides["event"] ?? "",
    $overrides["eventDistance"] ?? 100.0,
    $overrides["grindTarget"] ?? true,
    $overrides["inventoryFull"] ?? false,
    $overrides["materials"] ?? false
);
$grindMemory = new BotMemory();
$assert(BotGrindBrain::decide($world(["baseUnderAttack" => true]), BotPersonality::BALANCED, $grindMemory) === BotGrindBrain::DEFEND_BASE, "grind brain defends a base under attack");
$assert(BotGrindBrain::decide($world(["health" => 0.2]), BotPersonality::BALANCED, $grindMemory) === BotGrindBrain::REGROUP, "grind brain regroups at low health instead of feeding");
$assert(BotGrindBrain::decide($world(["eventActive" => true, "event" => "KOTH"]), BotPersonality::BALANCED, $grindMemory) === BotGrindBrain::CONTEST_EVENT, "grind brain contests a live event when geared");
$assert(BotGrindBrain::decide($world(["inventoryFull" => true]), BotPersonality::BALANCED, $grindMemory) === BotGrindBrain::TRADE, "grind brain banks loot when the inventory is full");
$assert(BotGrindBrain::decide($world(["materials" => true]), BotPersonality::BALANCED, $grindMemory) === BotGrindBrain::GEAR_UP, "grind brain upgrades gear when it has materials");
$assert(BotGrindBrain::decide($world(["enemies" => 1, "enemyDistance" => 8.0, "enemyHealth" => 0.4, "enemyGear" => 0.3, "allies" => 1, "ownGear" => 0.65]), BotPersonality::HUNTER, $grindMemory) === BotGrindBrain::HUNT, "grind brain hunts a winnable fight");
$assert(BotGrindBrain::decide($world([]), BotPersonality::GRINDER, $grindMemory) === BotGrindBrain::GRIND_MOBS, "grind brain defaults to grinding mobs");

// --- Movement planner: new actions ---------------------------------------
$bowClose = BotMovementPlanner::calculate(BotAction::BOW, 4.0, 0.8, 1.0, 0.0);
$assert($bowClose["x"] < 0.0, "bow kiting backs away when the target is too close");
$bowHold = BotMovementPlanner::calculate(BotAction::BOW, 11.0, 0.8, 1.0, 0.0);
$assert(abs($bowHold["z"]) > 0.1, "bow kiting strafes while holding range");
$speedMove = BotMovementPlanner::calculate(BotAction::SPEED, 8.0, 0.8, 1.0, 0.0);
$approachMove = BotMovementPlanner::calculate(BotAction::APPROACH, 8.0, 0.8, 1.0, 0.0);
$assert($speedMove["x"] > $approachMove["x"], "speed action closes distance faster than a plain approach");
$gappleMove = BotMovementPlanner::calculate(BotAction::GAPPLE, 2.65, 0.8, 1.0, 0.0);
$assert($gappleMove["x"] < 0.0, "gapple eating backs off while eating");
$pearlMove = BotMovementPlanner::calculate(BotAction::PEARL, 14.0, 0.8, 1.0, 0.0);
$assert($pearlMove["x"] === 0.0 && $pearlMove["z"] === 0.0, "pearl throwing stands still to aim");

// --- Target scorer: execute bonus + archer --------------------------------
$assert(BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.20, 20.0) < BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.50, 20.0), "scorer executes low-health targets over healthier ones at the same range");
$assert(BotTargetScorer::score(BotRole::ARCHER, 100.0, 0.5, 20.0) < BotTargetScorer::score(BotRole::ARCHER, 400.0, 0.5, 20.0), "archer scorer prefers bow range over long range");

// --- Formations ------------------------------------------------------------
$flank = BotFormation::flankPoint(10.0, 10.0, 1.0, 0.0, 1.0);
$assert(abs($flank[0] - 10.0) < 0.001 && abs($flank[1] - 13.5) < 0.001, "flank point sits sideways of the target, not behind the first attacker");
$regroup = BotFormation::regroupPoint(0.0, 0.0, 10.0, 0.0);
$assert($regroup === [5.0, 0.0], "regroup point is the midpoint to a living teammate");

// --- Chat / callouts ---------------------------------------------------------
$killLines = [];
for($i = 0; $i < 20; ++$i){ $killLines[] = BotTaunts::killLine(); }
$assert(count(array_unique($killLines)) > 1 && BotTaunts::deathLine() !== "" && BotTaunts::lowHealthLine() !== "", "bot taunts vary instead of repeating one line");
$assert(str_contains(BotTeamComms::focus("Bob"), "Bob"), "team focus callout names its target");
$assert(BotTeamComms::retreat() !== "" && BotTeamComms::raidWarning("Raider") !== "", "team retreat and raid callouts exist");

// --- Service wiring (string checks: these need a live server) --------------
$duel = (string) file_get_contents($root . "/src/Bots/BotMatchService.php");
$team = (string) file_get_contents($root . "/src/Bots/BotTeamMatchService.php");
$gear = (string) file_get_contents($root . "/src/Bots/BotGearProgression.php");
$assert(str_contains($duel, "applyDifficultyKit") && str_contains($duel, "IRON_SWORD") && str_contains($duel, "DIAMOND_SWORD"), "duel kits differ by difficulty (iron for easy, diamond for hard)");
$assert(str_contains($duel, "throwSpeedPotion") && str_contains($duel, "eatGapple") && str_contains($duel, "throwPearl"), "duel service executes speed, gapple and pearl actions for real");
$assert(str_contains($duel, "comboHits") && str_contains($duel, "aimAccuracy * 25.0"), "duel service tracks combos and rolls crits scaled by aim");
$assert(str_contains($duel, "recordPearl") && str_contains($duel, "recordRush"), "duel service records pearl and rush tendencies");
$assert(str_contains($duel, "BotTaunts::killLine") && str_contains($duel, "BotTaunts::deathLine"), "duel service sends varied kill and death lines");
$assert(str_contains($team, "flankPoint") && str_contains($team, "nearestLivingAlly"), "team bots flank engaged targets and regroup on living teammates");
$assert(str_contains($team, "shootBow") && str_contains($team, "BotRole::ARCHER"), "team service has a kiting archer that shoots a bow");
$assert(str_contains($team, "BotTeamComms::focus") && str_contains($team, "BotTeamComms::retreat"), "team service calls out focus targets and retreats");
$assert(str_contains($team, "BotMatchService::applyDifficultyKit") && str_contains($team, "BotPersonality::forBot"), "team bots use difficulty kits and per-bot personalities");
$assert(str_contains($gear, "CosmicLoadoutService::createLoadout") && str_contains($gear, "CosmicArmorSetService::createPieces"), "gear progression equips real G-Set loadouts and Cosmic set pieces");

echo "ALL BOT COMBAT AI TESTS PASSED" . PHP_EOL;
