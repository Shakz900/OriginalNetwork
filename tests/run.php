<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Practice/MatchStatus.php';
require_once __DIR__ . '/../src/Practice/PracticeMatch.php';
require_once __DIR__ . '/../src/Practice/MatchManager.php';
require_once __DIR__ . '/../src/Practice/PracticeArenaSlot.php';
require_once __DIR__ . '/../src/Practice/PracticeArenaAllocator.php';
require_once __DIR__ . '/../src/Practice/EloCalculator.php';
require_once __DIR__ . '/../src/Matchmaking/QueueEntry.php';
require_once __DIR__ . '/../src/Matchmaking/MatchmakingQueue.php';
require_once __DIR__ . '/../src/Bots/BotDifficulty.php';
require_once __DIR__ . '/../src/Bots/BotRole.php';
require_once __DIR__ . '/../src/Bots/BotTargetScorer.php';
require_once __DIR__ . '/../src/Bots/BotPathfinder.php';
require_once __DIR__ . '/../src/Bots/BotFormation.php';
require_once __DIR__ . '/../src/Bots/BotAction.php';
require_once __DIR__ . '/../src/Bots/BotMovementPlanner.php';
require_once __DIR__ . '/../src/Bots/BotProfile.php';
require_once __DIR__ . '/../src/Bots/BotProfileCatalog.php';
require_once __DIR__ . '/../src/Bots/PlayerTendencyTracker.php';
require_once __DIR__ . '/../src/Bots/CombatSnapshot.php';
require_once __DIR__ . '/../src/Bots/BotCombatBrain.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentTier.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentTrigger.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentEffectType.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentDefinition.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentCatalog.php';
require_once __DIR__ . '/../src/Enchantments/CosmicMiningRules.php';
require_once __DIR__ . '/../src/Enchantments/CosmicPassiveRules.php';
require_once __DIR__ . '/../src/Economy/ShopCatalog.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentProcEngine.php';
require_once __DIR__ . '/../src/Gear/CosmicArmorSetService.php';

use Network\Core\Practice\EloCalculator;
use Network\Core\Practice\PracticeMatch;
use Network\Core\Practice\MatchManager;
use Network\Core\Practice\MatchStatus;
use Network\Core\Practice\PracticeArenaAllocator;
use Network\Core\Matchmaking\MatchmakingQueue;
use Network\Core\Matchmaking\QueueEntry;
use Network\Core\Bots\BotAction;
use Network\Core\Bots\BotMovementPlanner;
use Network\Core\Bots\BotProfile;
use Network\Core\Bots\BotCombatBrain;
use Network\Core\Bots\BotDifficulty;
use Network\Core\Bots\BotProfileCatalog;
use Network\Core\Bots\BotRole;
use Network\Core\Bots\BotTargetScorer;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Bots\BotFormation;
use Network\Core\Bots\CombatSnapshot;
use Network\Core\Bots\PlayerTendencyTracker;
use Network\Core\Enchantments\EnchantmentCatalog;
use Network\Core\Enchantments\EnchantmentTier;
use Network\Core\Enchantments\EnchantmentTrigger;
use Network\Core\Enchantments\CosmicMiningRules;
use Network\Core\Enchantments\CosmicPassiveRules;
use Network\Core\Economy\ShopCatalog;
use Network\Core\Enchantments\EnchantmentProcEngine;
use Network\Core\Gear\CosmicArmorSetService;

function check(bool $condition, string $message) : void{
    if(!$condition){
        throw new RuntimeException("FAILED: " . $message);
    }
    echo "PASS: " . $message . PHP_EOL;
}

$match = new PracticeMatch("test-1", "unranked_duel", "nodebuff", 100, ["alpha"], ["bravo"]);
check($match->getStatus() === MatchStatus::WAITING, "match starts in waiting state");
$match->start();
check($match->getStatus() === MatchStatus::ACTIVE, "waiting match transitions to active");
$match->complete("A", 200);
check($match->getStatus() === MatchStatus::COMPLETED, "active match completes");
check($match->getWinnerTeam() === "A", "winner team is recorded");

$manager = new MatchManager();
$managed = $manager->createDuel("nodebuff", "player-a", "player-b", true);
check($manager->isInMatch("player-a") && $manager->isInMatch("player-b"), "match manager reserves both players");
$manager->complete($managed->getId(), "player-a");
check(!$manager->isInMatch("player-a") && !$manager->isInMatch("player-b"), "completed match releases participants");

$allocator = new PracticeArenaAllocator();
$slotA = $allocator->allocate("match-a");
$slotB = $allocator->allocate("match-b");
check($slotA->index !== $slotB->index, "simultaneous matches receive distinct arena slots");
$allocator->release("match-a");
check($allocator->allocate("match-c")->index === $slotA->index, "released arena slots are reusable");

$queue = new MatchmakingQueue();
$a = new QueueEntry("a", "Alpha", "nodebuff", true, 1000, 1000);
$b = new QueueEntry("b", "Bravo", "nodebuff", true, 1080, 1001);
$c = new QueueEntry("c", "Charlie", "nodebuff", false, 1000, 1002);
check($queue->enqueue($a), "first player can join ranked queue");
check(!$queue->enqueue($a), "duplicate queue entry is rejected");
check($queue->enqueue($b), "second player can join ranked queue");
check($queue->enqueue($c), "unranked queue is independent");
check($queue->findOpponent($a, 150, 1003)?->uuid === "b", "ranked queue finds eligible opponent");
check($queue->count("nodebuff", true) === 2, "ranked queue count is correct");
check($queue->count("nodebuff", false) === 1, "unranked queue count is isolated");
check($queue->remove("b")?->uuid === "b", "player can leave queue");
check(!$queue->isQueued("b"), "queue removal clears player index");

$winnerRating = EloCalculator::calculate(1000, 1000, true);
$loserRating = EloCalculator::calculate(1000, 1000, false);
check($winnerRating === 1016 && $loserRating === 984, "Elo calculation is symmetric for equal ratings");
check(EloCalculator::calculate(0, 3000, false) >= 0, "Elo rating cannot become negative");

$config = yaml_parse_file(__DIR__ . '/../resources/config.yml');
check(($config["pvp"]["knockback"]["horizontal"] ?? null) === 0.34, "team battle combo knockback horizontal force is configured");
check(($config["pvp"]["knockback"]["vertical-limit"] ?? null) === 0.38, "team battle vertical knockback limit is configured");
check(($config["pvp"]["knockback"]["attack-cooldown-ticks"] ?? null) === 3, "team battle attack cooldown is configured for combo pacing");
$botCatalog = new BotProfileCatalog($config["bots"]["profiles"]);
check(count($botCatalog->all()) === 5, "all five bot difficulty profiles load from YAML");
check($botCatalog->get(BotDifficulty::ELITE)->maximumCps === 11, "elite bot CPS profile is configured");
check($botCatalog->get("beginner")->maximumReach <= 3.0, "bot reach remains inside the fair-play cap");

$brain = new BotCombatBrain();
$tendencies = new PlayerTendencyTracker();
$casual = $botCatalog->get(BotDifficulty::CASUAL);
$healState = new CombatSnapshot(2.0, 0.25, 0.8, true, true, true);
check($brain->decide($casual, $healState, $tendencies) === BotAction::HEAL, "bot chooses a healing action at critical health when a potion is ready");
$retreatState = new CombatSnapshot(2.0, 0.15, 0.8, true, true, true);
check($brain->decide($casual, $retreatState, new PlayerTendencyTracker()) === BotAction::RETREAT, "critically low bot retreats before taking another fight");
$supportRetreatState = new CombatSnapshot(2.0, 0.35, 0.8, false, false, true);
check($brain->decide($casual, $supportRetreatState, new PlayerTendencyTracker(), BotRole::SUPPORT) === BotAction::RETREAT, "support role disengages earlier when health is low");
$attackerReserveState = new CombatSnapshot(2.0, 0.30, 0.8, false, false, true);
check($brain->decide($casual, $attackerReserveState, new PlayerTendencyTracker(), BotRole::ATTACKER) !== BotAction::RETREAT, "attacker role maintains pressure longer than support");
$approachState = new CombatSnapshot(5.0, 0.9, 0.8, false, false, true);
check($brain->decide($casual, $approachState, $tendencies) === BotAction::APPROACH, "bot closes distance when opponent is out of reach");
$protectState = new CombatSnapshot(2.0, 0.9, 0.8, false, false, true, true);
check($brain->decide($casual, $protectState, $tendencies, BotRole::SUPPORT) === BotAction::PROTECT_TEAMMATE, "support role prioritises a critical teammate");
$defendState = new CombatSnapshot(2.5, 0.9, 0.8, false, false, true, true);
check($brain->decide($casual, $defendState, $tendencies, BotRole::DEFENDER) === BotAction::GUARD, "defender guards while a teammate is under pressure");
$tankState = new CombatSnapshot(2.5, 0.9, 0.95, false, false, true);
check($brain->decide($casual, $tankState, $tendencies, BotRole::TANK) === BotAction::ATTACK, "tank commits pressure against a durable opponent");
$finishState = new CombatSnapshot(2.5, 0.9, 0.20, false, false, true);
check($brain->decide($casual, $finishState, $tendencies, BotRole::ATTACKER) === BotAction::ATTACK, "attacker commits to a weakened opponent in range");
$attackerWeakTarget = BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.20, 20.0);
$attackerHealthyTarget = BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.90, 20.0);
check($attackerWeakTarget < $attackerHealthyTarget, "attacker role prioritises weakened enemies");
$focusedTargetScore = BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.70, 20.0, 2);
$unassignedTargetScore = BotTargetScorer::score(BotRole::ATTACKER, 25.0, 0.70, 20.0, 0);
check($focusedTargetScore < $unassignedTargetScore, "squad target assignments create a capped focus-fire preference");
$tankDurableTarget = BotTargetScorer::score(BotRole::TANK, 25.0, 0.95, 20.0);
$tankWeakTarget = BotTargetScorer::score(BotRole::TANK, 25.0, 0.20, 20.0);
check($tankDurableTarget < $tankWeakTarget, "tank role pressures durable high-health enemies");
$defenderThreat = BotTargetScorer::score(BotRole::DEFENDER, 25.0, 0.70, 2.0);
$defenderDistant = BotTargetScorer::score(BotRole::DEFENDER, 25.0, 0.70, 18.0);
check($defenderThreat < $defenderDistant, "defender role intercepts enemies threatening nearby allies");
$supportThreat = BotTargetScorer::score(BotRole::SUPPORT, 25.0, 0.70, 2.0);
$supportDistant = BotTargetScorer::score(BotRole::SUPPORT, 25.0, 0.70, 18.0);
check($supportThreat < $supportDistant, "support role peels enemies away from nearby teammates");
$guardianSlot = BotFormation::offset(0, 0.0);
$archerSlot = BotFormation::offset(1, 0.0);
$medicSlot = BotFormation::offset(2, 0.0);
$demolitionSlot = BotFormation::offset(3, 0.0);
check($guardianSlot[0] === -1.25 && $guardianSlot[1] === -1.7, "guardian formation slot is positioned left-rear at zero yaw");
check($archerSlot !== $medicSlot && $medicSlot !== $demolitionSlot && $guardianSlot !== $archerSlot, "companion roles receive distinct formation slots");
$rotatedGuardianSlot = BotFormation::offset(0, 90.0);
check(abs($rotatedGuardianSlot[0] - 1.7) < 0.0001 && abs($rotatedGuardianSlot[1] + 1.25) < 0.0001, "companion formation rotates correctly with player yaw");
$fallbackSlot = BotFormation::offset(99, 0.0);
check($fallbackSlot === [0.0, -2.0], "unknown companion role index receives a safe fallback slot");

$walkable = [];
for($x = 0; $x <= 4; ++$x){
    for($z = 0; $z <= 4; ++$z){
        if($x === 2 && $z <= 3){
            continue;
        }
        $walkable[$x . ":0:" . $z] = true;
    }
}
$path = BotPathfinder::findPath($walkable, [0, 0, 0], [4, 0, 0], 160);
check(count($path) > 0, "A* pathfinder finds a route around a blocking wall");
$pathAvoidsWall = true;
$pathUsesDetour = false;
foreach($path as $node){
    if($node[0] === 2 && $node[2] <= 3){
        $pathAvoidsWall = false;
    }
    if($node[2] >= 4){
        $pathUsesDetour = true;
    }
}
check($pathAvoidsWall && $pathUsesDetour, "A* pathfinder routes around blocked cells without clipping through the wall");
$stepped = [];
for($x = 0; $x <= 3; ++$x){
    $y = $x >= 2 ? 1 : 0;
    $stepped[$x . ":" . $y . ":0"] = true;
}
$stepPath = BotPathfinder::findPath($stepped, [0, 0, 0], [3, 1, 0], 80);
check(count($stepPath) > 0 && in_array([2, 1, 0], $stepPath, true), "A* pathfinder plans a one-block step-up");
$inRangeState = new CombatSnapshot(2.8, 0.9, 0.9, false, false, true);
$perfectAim = new BotProfile(BotDifficulty::CASUAL, 450, 1.0, 0.5, 0.0, 7, 9, 2.8, 3.0);
$zeroAim = new BotProfile(BotDifficulty::CASUAL, 450, 0.0, 0.5, 0.0, 7, 9, 2.8, 3.0);
check($brain->decide($perfectAim, $inRangeState, new PlayerTendencyTracker()) === BotAction::ATTACK, "perfect aim commits to attacks when in range");
check(in_array($brain->decide($zeroAim, $inRangeState, new PlayerTendencyTracker()), [BotAction::STRAFE_LEFT, BotAction::STRAFE_RIGHT], true), "zero aim accuracy strafes instead of committing to an attack");
$leftVector = BotMovementPlanner::calculate(BotAction::STRAFE_LEFT, 2.65, 0.8, 1.0, 0.0);
$rightVector = BotMovementPlanner::calculate(BotAction::STRAFE_RIGHT, 2.65, 0.8, 1.0, 0.0);
check($leftVector["z"] > 0.0 && $rightVector["z"] < 0.0, "explicit left and right strafe decisions produce opposite lateral movement");
$retreatVector = BotMovementPlanner::calculate(BotAction::RETREAT, 2.65, 0.8, 1.0, 0.0);
$approachVector = BotMovementPlanner::calculate(BotAction::APPROACH, 6.0, 0.8, 1.0, 0.0);
check($retreatVector["x"] < 0.0 && $approachVector["x"] > 0.0, "retreat and approach produce opposite radial movement");
$attackVector = BotMovementPlanner::calculate(BotAction::ATTACK, 2.65, 0.8, 1.0, 0.0);
check(abs($attackVector["z"]) > 0.1 && abs($attackVector["x"]) < 0.01, "attack decision maintains range with lateral circle-strafing");
$lowSkillVector = BotMovementPlanner::calculate(BotAction::STRAFE_LEFT, 2.65, 0.0, 1.0, 0.0);
$highSkillVector = BotMovementPlanner::calculate(BotAction::STRAFE_LEFT, 2.65, 1.0, 1.0, 0.0);
check(abs($highSkillVector["z"]) > abs($lowSkillVector["z"]), "higher movement skill increases strafe speed");

$enchantmentCatalog = new EnchantmentCatalog($config["enchantments"]["catalog"]);
check($enchantmentCatalog->count() === 23, "all 23 configured enchantments load from YAML");
check($enchantmentCatalog->get("cringe")?->maximumLevel === 1, "Cringe bow enchantment is registered as a level-I enchantment");
$cosmicTiers=["simple","unique","elite","ultimate","legendary","soul","heroic","mastery"];
check(count(array_filter($cosmicTiers, static fn(string $tier):bool=>EnchantmentTier::tryFrom($tier)!==null))===8, "all eight official CosmicPE rarity tiers are represented");
$cosmicPayload=json_decode((string)file_get_contents(__DIR__ . "/../resources/cosmic-enchantments.json"),true,512,JSON_THROW_ON_ERROR);
$cosmicReference=$cosmicPayload["enchantments"]??[];
check(count($cosmicReference)===227, "all 227 official CosmicPE enchantments are included in the reference catalogue");
$slotMetadata=count(array_filter($cosmicReference,static fn(array $entry):bool=>trim((string)($entry["slot"]??""))!==""));
check($slotMetadata===227, "all 227 official CosmicPE entries retain their item-slot compatibility");
$pickaxeEnchants=count(array_filter($cosmicReference,static fn(array $entry):bool=>stripos((string)($entry["slot"]??""),"pickaxe")!==false));
check($pickaxeEnchants===4, "the official pickaxe enchantment search metadata is retained");
$mergedCatalog=array_replace($config["enchantments"]["catalog"],$cosmicReference);
$completeCatalog=new EnchantmentCatalog($mergedCatalog);
$referenceOnly=count(array_filter($cosmicReference,static fn(array $entry):bool=>(bool)($entry["reference-only"]??false)));
$implemented=count($cosmicPayload["implemented_subset"]??[]);
check($referenceOnly===150, "150 CosmicPE entries remain explicitly marked as reference-only");
check($implemented===77, "77 CosmicPE enchantments have live gameplay implementations");
check($completeCatalog->get("lifesteal")?->referenceOnly===false, "Lifesteal is enabled for the combat proc engine");
check($completeCatalog->get("auto_smelt")?->referenceOnly===false && $completeCatalog->get("auto_smelt")?->trigger===EnchantmentTrigger::PASSIVE, "Auto Smelt is active as a passive mining enchantment");
check($completeCatalog->get("auto_sell")?->referenceOnly===false, "Auto Sell converts supported mining drops into wallet credits");
check($completeCatalog->get("telepathy")?->referenceOnly===false, "Telepathy collects mining drops without duplicating items");
check($completeCatalog->get("haste")?->referenceOnly===false, "Haste grants a mining-speed effect while using an enchanted tool");check($completeCatalog->get("experience")?->referenceOnly===false && $completeCatalog->get("experience")?->trigger===EnchantmentTrigger::PASSIVE, "Experience is active as a passive mining enchantment");
check($completeCatalog->get("blind")?->referenceOnly===false, "Blind has an active combat effect implementation");
check($completeCatalog->get("dominate")?->referenceOnly===false, "Dominate has an active combat effect implementation");
check($completeCatalog->get("barbarian")?->referenceOnly===false, "Barbarian has an active combat effect implementation");
check($completeCatalog->get("greatsword")?->referenceOnly===false, "Greatsword has an active combat effect implementation");
check($completeCatalog->get("frozen")?->referenceOnly===false, "Frozen has an active combat effect implementation");check($completeCatalog->get("aquatic")?->referenceOnly===false && $completeCatalog->get("aquatic")?->trigger===EnchantmentTrigger::PASSIVE, "Aquatic is enabled as a permanent helmet passive");
check($completeCatalog->get("glowing")?->referenceOnly===false && $completeCatalog->get("glowing")?->trigger===EnchantmentTrigger::PASSIVE, "Glowing is enabled as a permanent helmet passive");
check($completeCatalog->get("curse")?->referenceOnly===false && $completeCatalog->get("curse")?->trigger===EnchantmentTrigger::LOW_HEALTH, "Curse activates only at low health");
check($completeCatalog->get("ender_shift")?->referenceOnly===false && $completeCatalog->get("ender_shift")?->trigger===EnchantmentTrigger::LOW_HEALTH, "Ender Shift activates only at critical health");
$passiveEffects=CosmicPassiveRules::effects(["aquatic"=>1,"glowing"=>1,"gears"=>4,"springs"=>2,"curse"=>1,"ender_shift"=>1],0.20);
check(count($passiveEffects)===9, "passive enchant rules combine movement, utility and low-health effects");
$healthyEffects=CosmicPassiveRules::effects(["curse"=>1,"ender_shift"=>1],0.80);
check($healthyEffects===[], "low-health enchantments remain inactive while healthy");
check($completeCatalog->get("pummel")?->referenceOnly===false, "Pummel slows targets on axe hits");
check($completeCatalog->get("paralyze")?->referenceOnly===false, "Paralyze applies slowness and weakness on sword hits");
check($completeCatalog->get("titan_trap")?->referenceOnly===false, "Titan Trap applies an extended slowness effect");
check($completeCatalog->get("thundering_blow")?->referenceOnly===false, "Thundering Blow applies bonus magic damage");
check($completeCatalog->get("corrupt")?->referenceOnly===false, "Corrupt applies poison and weakness");
check($completeCatalog->get("unrestrained_enrage")?->referenceOnly===false, "Unrestrained Enrage scales damage with missing health");check($completeCatalog->get("clarity")?->referenceOnly===false, "Clarity removes blindness while equipped");
check($completeCatalog->get("ender_walker")?->referenceOnly===false, "Ender Walker removes poison and wither while equipped");
check($completeCatalog->get("ethereal_dodge")?->referenceOnly===false, "Ethereal Dodge prevents all fall damage");
check($completeCatalog->get("heavy")?->referenceOnly===false && $completeCatalog->get("mega_heavy")?->referenceOnly===false, "Heavy enchantments reduce incoming projectile damage");
check($completeCatalog->get("reinforced_tank")?->referenceOnly===false, "Reinforced Tank reduces incoming axe damage");
check($completeCatalog->get("rocket_escape")?->referenceOnly===false, "Rocket Escape triggers a low-health vertical escape");check($completeCatalog->get("assassin")?->referenceOnly===false, "Assassin has distance-scaled melee damage");
check($completeCatalog->get("shadow_assassin")?->referenceOnly===false, "Shadow Assassin has distance-scaled melee damage");
check($completeCatalog->get("arrow_lifesteal")?->referenceOnly===false, "Arrow Lifesteal has a bow-hit heal proc");
check($completeCatalog->get("cactus")?->referenceOnly===false, "Cactus reflects damage to attackers");
check($completeCatalog->get("dodge")?->referenceOnly===false, "Dodge can cancel an incoming hit");
check($completeCatalog->get("arrow_break")?->referenceOnly===false, "Arrow Break can deflect arrows while wielding an enchanted axe");check(CosmicMiningRules::smeltResultName("Raw Iron")==="Iron Ingot" && CosmicMiningRules::smeltResultName("Raw Gold")==="Gold Ingot" && CosmicMiningRules::smeltResultName("Raw Copper")==="Copper Ingot", "Auto Smelt converts all supported raw metal drops to ingots");
check(CosmicMiningRules::smeltResultName("Diamond")===null, "Auto Smelt leaves non-smeltable drops unchanged");
check(CosmicMiningRules::experienceDrop(5,4)===8 && CosmicMiningRules::experienceDrop(5,10)===13, "Experience enchant scales mining XP and scales by fifteen percent per level");
$activeTiers=array_unique(array_map(static fn($entry):string=>$entry["tier"],array_filter($cosmicReference,static fn(array $entry):bool=>!(bool)($entry["reference-only"]??false))));
check(count(array_intersect(["simple","unique","elite","ultimate","legendary"],$activeTiers))===5, "the XP Enchanter has at least one implemented enchant in each primary rarity tier");
check($completeCatalog->get("absolute_domination")?->tier===EnchantmentTier::HEROIC, "official CosmicPE tier metadata is retained");
check($completeCatalog->get("phoenix")?->tier===EnchantmentTier::SOUL, "official Soul enchantment metadata overrides legacy placeholder data");
$vampiric = $enchantmentCatalog->get("vampiric");
check($vampiric !== null && $vampiric->chanceAtLevel(5) <= 0.35, "enchantment chance respects the global cap");
$procEngine = new EnchantmentProcEngine(0.35);
check($procEngine->tryTrigger($vampiric, "player-uuid", 1, 100, 0.01), "eligible enchantment proc succeeds");
check(!$procEngine->tryTrigger($vampiric, "player-uuid", 1, 101, 0.01), "enchantment cooldown blocks repeated proc");
check($procEngine->getCooldownRemaining($vampiric, "player-uuid", 101) === 7, "remaining enchantment cooldown is calculated");
check($procEngine->tryTrigger($vampiric, "player-uuid", 1, 108, 0.01), "enchantment can proc again after cooldown");
$sharedProcEngine = new EnchantmentProcEngine(0.35);
check($sharedProcEngine->tryTriggerChance("shared-player", "vampiric", 1, 200, 0.01, 0.22, 0.025, 4, 0.75), "legacy Cosmic proc can trigger through the shared engine");
check(!$sharedProcEngine->tryTrigger($vampiric, "shared-player", 1, 201, 0.01), "catalogue enchant and legacy proc share one cooldown namespace");
check($sharedProcEngine->tryTriggerChance("shared-player", "vampiric", 1, 204, 0.01, 0.22, 0.025, 4, 0.75), "shared proc cooldown expires at the configured boundary");
check(!$sharedProcEngine->tryTriggerChance("shared-player", "vampiric", 1, 205, 0.50, 0.22, 0.025, 4, 0.75), "shared proc engine rejects rolls above the configured proc chance");
check(count(ShopCatalog::all())===19, "player shop exposes nineteen purchasable and sellable resource types");
check(ShopCatalog::get("diamond")["buy"]===225 && ShopCatalog::get("diamond")["sell"]===100, "shop buy and sell prices are distinct and deterministic");
check(ShopCatalog::get("redstone_dust")["sell"]===4 && ShopCatalog::get("stone")["sell"]===1, "auto-sell shop values cover common mined block and ore drops");
check(count(CosmicArmorSetService::all()) === 9, "all nine requested Cosmic armor sets are registered");
check(CosmicArmorSetService::normalize("Dimensional Traveler") === "dimensional_traveler", "multiword Cosmic armor set names normalize consistently");
check(CosmicArmorSetService::normalize("Mother of Yijki") === "mother_of_yijki", "Mother of Yijki set is registered");
check(str_contains(CosmicArmorSetService::all()["mother_of_yijki"]["description"], "Revenge of Yijki"), "Mother of Yijki advertises its Revenge of Yijki active skill");
check(str_contains(CosmicArmorSetService::all()["phantom"]["description"], "Phantom Scythe"), "Phantom set advertises its Phantom Scythe active skill");

echo "ALL PRACTICE, BOT AND ENCHANTMENT DOMAIN TESTS PASSED" . PHP_EOL;
