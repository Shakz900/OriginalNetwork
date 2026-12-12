<?php

declare(strict_types=1);

require_once __DIR__ . '/stubs/PocketMineTaskStub.php';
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
require_once __DIR__ . '/../src/Bots/PathfindingBudget.php';
require_once __DIR__ . '/../src/Bots/BotPathfinder.php';
require_once __DIR__ . '/../src/Bots/BotFormation.php';
require_once __DIR__ . '/../src/Bots/BotAction.php';
require_once __DIR__ . '/../src/Bots/BotMovementPlanner.php';
require_once __DIR__ . '/../src/Bots/BotProfile.php';
require_once __DIR__ . '/../src/Bots/BotProfileCatalog.php';
require_once __DIR__ . '/../src/Bots/PlayerTendencyTracker.php';
require_once __DIR__ . '/../src/Bots/CombatSnapshot.php';
require_once __DIR__ . '/../src/Bots/BotCombatBrain.php';
require_once __DIR__ . '/../src/Bots/BotMatchService.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentTier.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentTrigger.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentEffectType.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentDefinition.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentCatalog.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantEffectRegistry.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantEffectCalculator.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantDispatcher.php';
require_once __DIR__ . '/../src/Enchantments/CosmicMiningRules.php';
require_once __DIR__ . '/../src/Enchantments/CosmicPassiveRules.php';
require_once __DIR__ . '/../src/Economy/ShopCatalog.php';
require_once __DIR__ . '/../src/Enchantments/EnchantmentProcEngine.php';
require_once __DIR__ . '/../src/Enchantments/CosmicCombatListener.php';
require_once __DIR__ . '/../src/Gear/CosmicArmorSetService.php';
require_once __DIR__ . '/../src/Enchantments/AntiMKitRules.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantItemCodec.php';
require_once __DIR__ . '/../src/Gear/CosmicItemModCatalog.php';
require_once __DIR__ . '/../src/Gear/CosmicMaskCatalog.php';
require_once __DIR__ . '/../src/Gear/CosmicTitanAttributeCatalog.php';
require_once __DIR__ . '/../src/Gear/CosmicTitanState.php';
require_once __DIR__ . '/../src/Gear/CosmicSoulTrinketCatalog.php';
require_once __DIR__ . '/../src/Gear/CosmicTrinketState.php';
require_once __DIR__ . '/../src/Gear/CosmicGearCombat.php';
require_once __DIR__ . '/../src/Gear/CosmicArmorSocketService.php';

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
use Network\Core\Bots\BotMatchService;
use Network\Core\Bots\BotDifficulty;
use Network\Core\Bots\BotProfileCatalog;
use Network\Core\Bots\BotRole;
use Network\Core\Bots\BotTargetScorer;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Bots\BotFormation;
use Network\Core\Bots\CombatSnapshot;
use Network\Core\Bots\PlayerTendencyTracker;
use Network\Core\Enchantments\CosmicEnchantEffectCalculator;
use Network\Core\Enchantments\CosmicEnchantDispatcher;
use Network\Core\Enchantments\AntiMKitRules;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Enchantments\CosmicEnchantEffectRegistry;
use Network\Core\Enchantments\EnchantmentCatalog;
use Network\Core\Enchantments\EnchantmentTier;
use Network\Core\Enchantments\EnchantmentTrigger;
use Network\Core\Enchantments\CosmicMiningRules;
use Network\Core\Enchantments\CosmicCombatListener;
use Network\Core\Enchantments\EnchantmentDefinition;
use Network\Core\Enchantments\CosmicPassiveRules;
use Network\Core\Economy\ShopCatalog;
use Network\Core\Economy\CrateCatalog;
use Network\Core\Economy\AuctionHouseService;
use Network\Core\Factions\ClaimTypeRules;
use Network\Core\Factions\FactionShieldRules;
use Network\Core\Factions\FactionShieldService;
use Network\Core\Factions\CobbleGenRules;
use Network\Core\Factions\GenBucketRules;
use Network\Core\Factions\ChunkBusterRules;
use Network\Core\Factions\FactionMapRenderer;
use Network\Core\Player\PlayerVaultService;
use Network\Core\World\WarpService;
use Network\Core\Enchantments\EnchantmentProcEngine;
use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Gear\CosmicArmorSocketService;
use Network\Core\Gear\CosmicGearCombat;
use Network\Core\Gear\CosmicItemModCatalog;
use Network\Core\Gear\CosmicMaskCatalog;
use Network\Core\Gear\CosmicSoulTrinketCatalog;
use Network\Core\Gear\CosmicTitanAttributeCatalog;
use Network\Core\Gear\CosmicTitanState;
use Network\Core\Gear\CosmicTrinketState;
require_once __DIR__ . '/../src/Factions/CustomTntRegistry.php';
require_once __DIR__ . '/../src/Factions/ObsidianDurabilityTracker.php';
require_once __DIR__ . '/../src/Factions/TntCapTracker.php';
require_once __DIR__ . '/../src/Factions/RaidBreachRules.php';
require_once __DIR__ . '/../src/Factions/CreeperEggRules.php';
require_once __DIR__ . '/../src/Economy/CrateCatalog.php';
require_once __DIR__ . '/../src/Economy/AuctionHouseService.php';
require_once __DIR__ . '/../src/Factions/ClaimTypeRules.php';
require_once __DIR__ . '/../src/Factions/FactionMapRenderer.php';
require_once __DIR__ . '/../src/Player/PlayerVaultService.php';
require_once __DIR__ . '/../src/World/WarpService.php';
require_once __DIR__ . '/../src/Factions/StrongholdDefinitions.php';
require_once __DIR__ . '/../src/Factions/FactionRecruitmentService.php';
require_once __DIR__ . '/../src/Factions/FactionDiplomacyService.php';
require_once __DIR__ . '/../src/Factions/FactionOutpostService.php';
require_once __DIR__ . '/../src/Factions/FactionWarService.php';
require_once __DIR__ . '/../src/Factions/AdminControlService.php';
require_once __DIR__ . '/../src/Factions/FactionTerritoryService.php';
use Network\Core\Factions\CustomTntRegistry;
use Network\Core\Factions\ObsidianDurabilityTracker;
use Network\Core\Factions\TntCapTracker;
use Network\Core\Factions\RaidBreachRules;
use Network\Core\Factions\CreeperEggRules;
use Network\Core\Factions\StrongholdDefinitions;
use Network\Core\Factions\FactionRecruitmentService;
use Network\Core\Factions\FactionDiplomacyService;
use Network\Core\Factions\FactionOutpostService;
use Network\Core\Factions\FactionWarService;
use Network\Core\Factions\AdminControlService;
use Network\Core\Factions\FactionTerritoryService;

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
check($managed->getStatus() === MatchStatus::STARTING, "manager-created duel enters the starting countdown");
check($manager->isInMatch("player-a") && $manager->isInMatch("player-b"), "match manager reserves both players");
$managed->start();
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

// Audit cluster 2 (factions/AI): expiry, decay, presence-gated payouts,
// war scoring beyond kills, offline raid protection.
$now = 1700000000;
$apps = ["fac-a" => ["uuid-old" => ["name" => "Old", "applied" => $now - 8 * 86400], "uuid-new" => ["name" => "New", "applied" => $now - 86400]]];
$pruned = FactionRecruitmentService::pruneExpiredApplications($apps, $now);
check($pruned["removed"] === 1 && isset($pruned["applications"]["fac-a"]["uuid-new"]) && !isset($pruned["applications"]["fac-a"]["uuid-old"]), "faction applications older than 7 days expire");
$relations = [
    "a|b" => ["type" => "ally", "since" => $now - 8 * 86400],
    "a|c" => ["type" => "enemy", "since" => $now - 15 * 86400],
    "a|d" => ["type" => "ally", "since" => $now - 86400],
    "a|e" => ["type" => "truce", "since" => $now - 86400, "until" => $now - 60],
];
$decayed = FactionDiplomacyService::decayedRelations($relations, $now);
check($decayed["lapsed"] === 3 && $decayed["relations"]["a|b"]["type"] === "neutral" && $decayed["relations"]["a|c"]["type"] === "neutral" && $decayed["relations"]["a|d"]["type"] === "ally" && $decayed["relations"]["a|e"]["type"] === "neutral", "faction relations decay: stale ally/enemy/truce lapse, fresh ally survives");
check(!FactionOutpostService::ownerPresent(false, [], [], "fac-a"), "outpost payout blocked when no owner member is online");
check(FactionOutpostService::ownerPresent(false, ["uuid-1"], [], "fac-a"), "outpost payout allowed when an owner member is online");
check(!FactionOutpostService::ownerPresent(true, [], [], "ai:fac-x"), "outpost payout blocked when no AI agent of the owner faction is alive");
check(FactionOutpostService::ownerPresent(true, [], ["fac-x"], "ai:fac-x"), "outpost payout allowed when an AI agent of the owner faction is alive");
check(FactionWarService::scoredStats(["kills" => 2, "deaths" => 1, "score" => 100], 50)["score"] === 150, "war score grows from outpost/KOTH events, not just kills");
check(FactionWarService::scoredStats(["score" => 10], -50)["score"] === 0, "war score never goes below zero");
check(AdminControlService::factionIsOffline(true, [], "fac-a"), "offline raid protection applies when no faction member is online");
check(!AdminControlService::factionIsOffline(true, ["fac-a"], "fac-a"), "offline raid protection does not apply when a member is online");
check(!AdminControlService::factionIsOffline(false, [], "fac-a"), "offline raid protection can be disabled by admins");

// Audit cluster 3 (economy/integration + EOTW completion): the EOTW final
// war must pick the two highest-scoring AI factions, deterministically.
check(FactionTerritoryService::pickTopTwo([["fac-b", 10], ["fac-a", 50], ["fac-c", 30]]) === ["fac-a", "fac-c"], "EOTW final war picks the two highest war scores");
check(FactionTerritoryService::pickTopTwo([["fac-b", 20], ["fac-a", 20], ["fac-c", 5]]) === ["fac-a", "fac-b"], "EOTW final-war ties break by faction id");
check(FactionTerritoryService::pickTopTwo([["fac-a", 10]]) === null, "EOTW final war needs at least two AI factions");

// Audit cluster 4 (enchants/gear): weapon-proc eligibility — the on-hit loop
// must fire for on-hit enchants, gate low-health enchants above 40% health,
// require a Soul Gem for soul-tier enchants, and skip registry-handled ones.
$bleedDef = new EnchantmentDefinition("bleed", "Bleed", EnchantmentTier::LEGENDARY, 3, EnchantmentTrigger::ON_HIT, \Network\Core\Enchantments\EnchantmentEffectType::DAMAGE_BOOST, 0.10, 0.02, 5, 0.5, "Bleed test");
$soulDef = new EnchantmentDefinition("soulfire", "Soulfire", EnchantmentTier::SOUL, 3, EnchantmentTrigger::ON_HIT, \Network\Core\Enchantments\EnchantmentEffectType::DAMAGE_BOOST, 0.10, 0.02, 5, 0.5, "Soul test");
$lowDef = new EnchantmentDefinition("execute2", "Execute", EnchantmentTier::LEGENDARY, 3, EnchantmentTrigger::LOW_HEALTH, \Network\Core\Enchantments\EnchantmentEffectType::DAMAGE_BOOST, 0.10, 0.02, 5, 0.5, "Low-health test");
check(CosmicCombatListener::weaponProcEligible($bleedDef, "bleed", 1.0, false, false), "on-hit weapon enchants are proc-eligible");
check(!CosmicCombatListener::weaponProcEligible(null, "bleed", 1.0, false, false), "unknown weapon enchants never proc");
check(!CosmicCombatListener::weaponProcEligible($lowDef, "execute2", 0.8, false, false), "low-health weapon enchants do not proc above 40% health");
check(CosmicCombatListener::weaponProcEligible($lowDef, "execute2", 0.3, false, false), "low-health weapon enchants proc at or below 40% health");
check(!CosmicCombatListener::weaponProcEligible($soulDef, "soulfire", 1.0, false, false), "soul-tier weapon enchants need a Soul Gem");
check(CosmicCombatListener::weaponProcEligible($soulDef, "soulfire", 1.0, true, false), "soul-tier weapon enchants proc with a Soul Gem");
check(!CosmicCombatListener::weaponProcEligible($bleedDef, "bleed", 1.0, false, true), "registry-handled weapon enchants skip the legacy loop");
check(!CosmicCombatListener::weaponProcEligible($bleedDef, "lifesteal", 1.0, false, false), "excluded weapon enchant ids skip the legacy loop");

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
// Audit regression: a winding 40-row corridor needs ~820 expansions; the
// old 600-node limit stopped mid-corridor, the raised 1500 limit finishes.
$snake = [];
for($z = 0; $z < 40; ++$z){
    if($z % 2 === 0){ for($x = 0; $x < 40; ++$x){ $snake[$x . ":0:" . $z] = true; } }
    else{ $snake[(($z % 4 === 1) ? 39 : 0) . ":0:" . $z] = true; }
}
$snakePartial = BotPathfinder::findPath($snake, [0, 0, 0], [0, 0, 39], 600);
check(($snakePartial[array_key_last($snakePartial)] ?? null) !== [0, 0, 39], "600-node search limit stops short on a long winding corridor (regression anchor)");
$snakePath = BotPathfinder::findPath($snake, [0, 0, 0], [0, 0, 39]);
check(count($snakePath) > 600 && $snakePath[array_key_last($snakePath)] === [0, 0, 39], "raised A* search limit reaches the goal on a long winding corridor");
$unreachable = BotPathfinder::findPath($walkable, [0, 0, 0], [9, 0, 0]);
check(count($unreachable) > 0 && $unreachable[array_key_last($unreachable)] === [4, 0, 0], "unreachable goal returns a partial path to the closest reachable node");
// Audit: one shared consumable-slot layout for all bot kits.
check(BotMatchService::PEARL_SLOT === 1 && BotMatchService::HEAL_SLOTS === [2, 3, 4, 5] && BotMatchService::SPEED_SLOTS === [6, 7] && BotMatchService::GAPPLE_SLOT === 8, "bot consumable slots are one shared layout (pearls 1, healing 2-5, speed 6-7, gapple 8)");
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
check(count($cosmicReference)===230, "all 230 CosmicPE enchantments are included in the reference catalogue (227 official + 3 repo customs: snipe, anti_silence, natures_wrath)");
$slotMetadata=count(array_filter($cosmicReference,static fn(array $entry):bool=>trim((string)($entry["slot"]??""))!==""));
check($slotMetadata===230, "all 230 CosmicPE entries retain their item-slot compatibility");
$pickaxeEnchants=count(array_filter($cosmicReference,static fn(array $entry):bool=>stripos((string)($entry["slot"]??""),"pickaxe")!==false));
check($pickaxeEnchants===4, "the official pickaxe enchantment search metadata is retained");
$mergedCatalog=array_replace($config["enchantments"]["catalog"],$cosmicReference);
$completeCatalog=new EnchantmentCatalog($mergedCatalog);
$referenceOnly=count(array_filter($cosmicReference,static fn(array $entry):bool=>(bool)($entry["reference-only"]??false)));
$implemented=count($cosmicPayload["implemented_subset"]??[]);
check($referenceOnly===0, "no CosmicPE entry remains marked as reference-only: all 230 now have a live effect");
check($implemented===230, "all 230 CosmicPE enchantments have live gameplay implementations");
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
// Data-driven effect registry: every merged catalogue enchant (230 cosmic
// + 17 config-only customs = 247) has a registered effect kind, and every
// kind is one the dispatcher knows how to apply.
$registry=CosmicEnchantEffectRegistry::all();
$mergedIds=array_keys($mergedCatalog);
check(count($registry)===247, "effect registry covers all 247 merged catalogue enchantments");
check(count(array_diff($mergedIds,array_keys($registry)))===0, "every merged catalogue enchantment has a registered effect");
check(count(array_diff(array_keys($registry),$mergedIds))===0, "registry contains no stale enchantment ids");
$knownKinds=CosmicEnchantEffectRegistry::kinds();
$badKinds=array_filter($registry,static fn(array $entry):bool=>!in_array($entry["kind"],$knownKinds,true));
check($badKinds===[], "every registry entry uses a known effect kind");
$undocumented=array_filter($registry,static fn(array $entry):bool=>trim($entry["note"])==="");
check($undocumented===[], "every registry entry documents its effect");
check(count(array_filter($mergedCatalog,static fn(array $entry):bool=>(bool)($entry["reference-only"]??false)))===0, "no merged catalogue entry is reference-only");
$subset=$cosmicPayload["implemented_subset"]??[];
check(count($subset)===230 && count(array_diff(array_keys($cosmicReference),$subset))===0, "implemented_subset lists all 230 cosmic enchantments");
// Calculator: proc maths for the new data-driven effects.
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("marksman",5,["viaBow"=>true])===1.25, "Marksman adds 5% bow damage per level when the hit is a bow shot");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("marksman",5,["viaBow"=>false])===1.0, "Marksman does not apply to melee hits");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("devour",3,["victimHasSlowness"=>true])===1.3, "Devour multiplies damage against bleeding targets");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("devour",3,["victimHasSlowness"=>false])===1.0, "Devour does nothing against non-bleeding targets");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("brutal_barbarian",2,["victimWeaponIsAxe"=>true])===1.2, "Brutal Barbarian multiplies damage against axe wielders");
check(abs(CosmicEnchantEffectCalculator::damageMultiplierForProc("rogue",3,["attackerBehindVictim"=>true]) - 1.5) < 0.001, "Rogue deals 1.5x damage from behind at max level");
check(CosmicEnchantEffectCalculator::defenseMultiplierForProc("block",2,[])===0.6, "Block reduces an incoming hit by 20% per level");
check(CosmicEnchantEffectCalculator::defenseMultiplierForProc("aegis",1,["nearbyEnemies"=>8])===0.875, "Aegis L1 starts reducing past 7 enemies (wiki: more than 8-level)");
check(CosmicEnchantEffectCalculator::passiveDefenseMultiplier(["death_pact"=>4],["missingHpRatio"=>0.5])===0.5, "Death Pact scales damage reduction with missing health");
check(CosmicEnchantEffectCalculator::healAmount("divine_enlighted",2)===6.0, "Divine Enlighted heals 3 HP per level while taking damage");
check(CosmicEnchantEffectCalculator::allyHealAmount("spirit_link",2)===4.0, "Spirit Link heals nearby allies for 2 HP per level");
check(CosmicEnchantEffectCalculator::xpMultiplier(["inquisitive"=>4])===2.0, "Inquisitive doubles mob XP at level 4");
check(CosmicEnchantEffectCalculator::setNegation(["absolute_domination"=>4])===0.5, "Absolute Domination negates up to half of enemy set negation");
check(CosmicEnchantEffectCalculator::disarmResistance(["resilience"=>4])===0.5, "Resilience resists half of disarm procs at level 4");
check(CosmicEnchantEffectCalculator::disarmResistance(["resilience"=>4,"sticky"=>4])===1.0, "Resilience plus Sticky can fully resist disarms");
check(CosmicEnchantEffectCalculator::fallDamageMultiplier(["poltergeist"=>1])===0.0, "Poltergeist negates all fall damage");
check(CosmicEnchantEffectCalculator::explosionImmune(["creeper_armor"=>1]), "Creeper Armor grants explosion immunity");
check(CosmicEnchantEffectCalculator::magicDamageAmount("natures_wrath",4)===3.0, "Nature's Wrath deals 0.75 magic damage per level");
check(CosmicEnchantEffectCalculator::magicDamageAmount("lightning",2)===3.0, "Lightning deals base plus per-level magic damage");
check(CosmicEnchantEffectCalculator::magicDamageAmount("mighty_cleave",4)===8.0, "Mighty Cleave deals up to 8 AoE magic damage");
$registryPassives=CosmicEnchantEffectCalculator::passiveEffects(["lava_strider"=>1,"ghost"=>1,"godly_overload"=>2,"alien_implants"=>1]);
check(in_array(["effect"=>"fire_resistance","amplifier"=>0,"duration"=>45],$registryPassives,true), "Lava Strider grants fire resistance while worn");
check(in_array(["effect"=>"invisibility","amplifier"=>0,"duration"=>45],$registryPassives,true), "Ghost grants invisibility while worn");
check(!in_array(["effect"=>"absorption","amplifier"=>1,"duration"=>45],$registryPassives,true), "Godly Overload does NOT grant absorption — absorption is yellow hearts, not max health; it grants real max hearts via CosmicOverloadRules (Godly III = 44 HP)");
check(CosmicEnchantEffectCalculator::silenceDuration("solitude",3)===180, "Solitude silences for 3 seconds per level plus a base second");
check($completeCatalog->get("stormcaller")?->baseChance===0.12 && $completeCatalog->get("stormcaller")?->cooldownSeconds===8, "Stormcaller keeps its shared proc-engine chance and cooldown");
check($completeCatalog->get("snipe")?->referenceOnly===false && $completeCatalog->get("anti_silence")?->referenceOnly===false && $completeCatalog->get("natures_wrath")?->referenceOnly===false, "the three repo-custom enchantments are live, not reference-only");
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
check(count(ShopCatalog::all())===41, "player shop exposes forty-one resource types (19 original + TNT + 21 spawner-loot sell entries)");

// Milestones (pure logic): map-age unlocks from the wiki table.
require_once __DIR__ . '/../src/World/MilestoneService.php';
$milestoneFile = sys_get_temp_dir() . "/originalnetwork-milestones-test-" . getmypid() . ".json";
@unlink($milestoneFile);
$mapStart = 1765400000;
$ms = new \Network\Core\World\MilestoneService($milestoneFile, $mapStart);
check($ms->getMapStartedAt() === $mapStart, "milestone map start is recorded on first run");
$msReloaded = new \Network\Core\World\MilestoneService($milestoneFile, $mapStart + 100000);
check($msReloaded->getMapStartedAt() === $mapStart, "milestone map start survives a restart (stored value wins)");
check($ms->getMapAgeDays($mapStart) === 0, "map age is 0 days at map start");
check($ms->getMapAgeDays($mapStart + 2 * 86400) === 2, "map age counts whole days");
check(!$ms->isUnlocked("warp_end", $mapStart + 2 * 86400), "End stays locked before day 3");
check($ms->isUnlocked("warp_end", $mapStart + 3 * 86400), "End unlocks at 3 days (wiki)");
check(!$ms->isUnlocked("heroic_envoy_boss", $mapStart + 11 * 86400), "Heroic Envoy Boss stays locked before day 12");
check($ms->isUnlocked("heroic_envoy_boss", $mapStart + 12 * 86400), "Heroic Envoy Boss unlocks at 12 days (wiki)");
check(!$ms->isUnlocked("heroic_envoys", $mapStart + 20 * 86400), "Heroic Envoys stay locked before day 21");
check($ms->isUnlocked("heroic_envoys", $mapStart + 21 * 86400), "Heroic Envoys unlock at 21 days (wiki)");
check($ms->secondsUntil("warp_end", $mapStart + 2 * 86400) === 86400, "seconds until End unlock is one day at day 2");
check($ms->secondsUntil("warp_end", $mapStart + 3 * 86400) === 0, "seconds until an unlocked milestone is zero");
check(!$ms->isUnlocked("no_such_milestone", $mapStart + 99 * 86400), "unknown milestone ids never unlock");
check(in_array("gkits", $ms->getUnlockedIds($mapStart), true), "gkits is unlocked from SOTW (day 0)");
check(count($ms->getStatus($mapStart)) === count(\Network\Core\World\MilestoneService::MILESTONES), "milestone status lists every wiki milestone");
check($ms->getEnchantLimit($mapStart) === 7, "enchant limit starts at 7 (wiki)");
check($ms->getEnchantLimit($mapStart + 5 * 86400) === 12, "enchant limit is 12 at day 5 (wiki)");
check($ms->getEnchantLimit($mapStart + 7 * 86400) === 15, "enchant limit is 15 at day 7 (wiki)");
check($ms->getEnchantLimit($mapStart + 8 * 86400) === PHP_INT_MAX, "enchant limit is removed at day 8 (wiki)");
check(\Network\Core\World\MilestoneService::formatRemaining(0) === "now", "zero remaining time formats as now");
check(\Network\Core\World\MilestoneService::formatRemaining(2 * 86400 + 4 * 3600 + 12 * 60) === "2d 4h 12m", "remaining time formats as days hours minutes");
@unlink($milestoneFile);
check(ShopCatalog::get("diamond")["buy"]===225 && ShopCatalog::get("diamond")["sell"]===100, "shop buy and sell prices are distinct and deterministic");
check(ShopCatalog::get("redstone_dust")["sell"]===4 && ShopCatalog::get("stone")["sell"]===1, "auto-sell shop values cover common mined block and ore drops");
check(count(CosmicArmorSetService::all()) === 11, "all eleven Cosmic armor sets are registered (Ancient and Mutant now implemented)");
check(CosmicArmorSetService::normalize("Dimensional Traveler") === "dimensional_traveler", "multiword Cosmic armor set names normalize consistently");
check(CosmicArmorSetService::normalize("Mother of Yijki") === "mother_of_yijki", "Mother of Yijki set is registered");
check(str_contains(CosmicArmorSetService::all()["mother_of_yijki"]["description"], "Revenge of Yijki"), "Mother of Yijki advertises its Revenge of Yijki active skill");
check(str_contains(CosmicArmorSetService::all()["phantom"]["description"], "Phantom Scythe"), "Phantom set advertises its Phantom Scythe active skill");
check(CosmicArmorSetService::all()["phantom"]["outgoing"]===0.55 && CosmicArmorSetService::all()["phantom"]["incoming"]===-0.25, "Phantom set matches wiki: +55% outgoing, +25% damage taken");
check(CosmicArmorSetService::all()["engineer"]["incoming"]===0.35, "Engineer set matches wiki: -35% incoming damage");
check(CosmicArmorSetService::all()["dimensional_traveler"]["outgoing"]===0.30, "Dimensional Traveler matches wiki: +30% outgoing damage");
check(CosmicArmorSetService::all()["dragon_slayer"]["outgoing"]===0.15 && CosmicArmorSetService::all()["dragon_slayer"]["incoming"]===0.15, "Dragon Slayer matches wiki: +15% outgoing, -15% incoming");
check(CosmicArmorSetService::all()["mother_of_yijki"]["incoming"]===0.35, "Mother of Yijki matches wiki: -35% incoming damage");
check(CosmicArmorSetService::all()["koth"]["pve"]===0.20, "KOTH set matches wiki: +20% PvE damage");
check(CosmicArmorSetService::all()["ancient"]["outgoing"]===0.35 && CosmicArmorSetService::all()["ancient"]["skill"]==="Leviathan's Curse", "Ancient set is implemented with wiki bonuses and Leviathan's Curse");
check(CosmicArmorSetService::all()["mutant"]["outgoing"]===0.10 && CosmicArmorSetService::all()["mutant"]["incoming"]===0.08, "Mutant set is implemented with wiki bonuses (+10% out, -8% in)");
check(ShopCatalog::spawnerPrice("mystery")===3000000, "Mystery Monster Spawner costs the wiki $3,000,000");
check(ShopCatalog::spawnerPrice("chicken")===65000 && ShopCatalog::get("snowman_soul")["sell"]===3600, "Spawner shop uses wiki values (Chicken $65,000, Snowman Soul sells $3,600)");
check(ShopCatalog::get("tnt")["buy"]===50, "TNT is buyable in the shop (plugin-default $50, wiki gives no price)");

// Cannoning + strongholds (wiki: Cannoning / Raiding / Stronghold).
check(count(CustomTntRegistry::customIds())===8, "wiki lists 8 custom TNT types besides vanilla");
check(CustomTntRegistry::exists("gigantic") && CustomTntRegistry::exists("lethal") && CustomTntRegistry::exists("lucky") && CustomTntRegistry::exists("tactical") && CustomTntRegistry::exists("mimic") && CustomTntRegistry::exists("hex") && CustomTntRegistry::exists("silent") && CustomTntRegistry::exists("anti_gravity"), "all 8 wiki custom TNT ids are registered");
check(CustomTntRegistry::obsidianDp("lethal")===4, "Lethal TNT destroys 4/4 obsidian in one explosion (wiki)");
check(CustomTntRegistry::obsidianDp("vanilla")===1, "vanilla TNT removes 1 obsidian durability point per hit");
check(CustomTntRegistry::spawnerDropMultiplier("lucky")===2.0, "Lucky TNT doubles spawner drop chance (wiki)");
check(CustomTntRegistry::spawnersOnly("tactical") && !CustomTntRegistry::spawnersOnly("vanilla"), "Tactical TNT only affects spawners (wiki)");
check(CustomTntRegistry::gravityOnly("anti_gravity") && !CustomTntRegistry::physicalEvents("anti_gravity"), "Anti-Gravity TNT only affects gravity blocks and causes no physical events (wiki)");
check(CustomTntRegistry::hexSeconds("hex")===30, "Hex TNT weakens durability blocks for 30 seconds (wiki)");
check(CustomTntRegistry::audibleRadius("silent")===16, "Silent TNT is only heard within 16 blocks (wiki)");
check(count(CustomTntRegistry::plan("mimic", 0.0, 64.0, 0.0))===3, "Mimic TNT repeats 3 explosions over 15 seconds (wiki)");
check(CustomTntRegistry::plan("mimic", 0.0, 64.0, 0.0)[2]["tick_offset"]===200, "Mimic repeats are 5 seconds (100 ticks) apart");
check(count(CustomTntRegistry::plan("gigantic", 0.0, 64.0, 0.0))===5, "Gigantic TNT spawns the primary plus 4 extra explosions");
check(CustomTntRegistry::plan("vanilla", 0.0, 256.0, 0.0)===[], "TNT above Y255 does not explode (wiki)");
check(CustomTntRegistry::TNT_CAP===500, "TNT cap is 500 server-wide (wiki)");

$tracker = new ObsidianDurabilityTracker();
check(ObsidianDurabilityTracker::OBSIDIAN_DP===4 && ObsidianDurabilityTracker::ENCHANTING_TABLE_DP===6, "obsidian 4 DP, enchanting table 6 DP (wiki)");
$tracker->place("w:0:64:0", 4, 1000);
check($tracker->hit("w:0:64:0", 4, 1, 2000)===["remaining" => 3, "broken" => false], "one explosion removes 1 obsidian DP");
check($tracker->hit("w:0:64:0", 4, 4, 2000)===["remaining" => 0, "broken" => true], "Lethal TNT (4 DP) breaks obsidian in one hit");
$tracker->place("w:1:64:0", 4, 1000);
check($tracker->hit("w:1:64:0", 4, 1, 1100)===["remaining" => 0, "broken" => true], "fresh obsidian inside the 5-minute accruement breaks on the first hit (wiki)");
$tracker->place("w:2:64:0", 4, 1000);
$tracker->weaken("w:2:64:0", 2500);
check($tracker->hit("w:2:64:0", 4, 1, 2000)===["remaining" => 2, "broken" => false], "Hex-weakened obsidian takes double damage for 30 seconds (wiki)");
$tracker->placeMature("w:3:64:0", 15, 1000);
for($i = 0; $i < 14; ++$i){ $tracker->hit("w:3:64:0", 15, 1, 2000); }
check($tracker->hit("w:3:64:0", 15, 1, 2000)===["remaining" => 0, "broken" => true], "stronghold barricade breaks on the 15th hit (wiki)");

$cap = new TntCapTracker();
check($cap->tryAcquire(500) && !$cap->tryAcquire(), "TNT cap blocks the 501st charge");
$cap->release(500);
check($cap->remaining()===500, "released TNT frees cap space");

check(RaidBreachRules::breachPercent(20.0)===null && RaidBreachRules::breachPercent(21.0)===10.0, "core breach needs TNT above Y20 (wiki)");
check(RaidBreachRules::breachPercent(100.0)===10.0 && RaidBreachRules::breachPercent(150.0)===15.0 && RaidBreachRules::breachPercent(250.0)===20.0 && RaidBreachRules::breachPercent(255.0)===25.0, "core breach steals 10/15/20/25% by Y level (wiki)");
check(RaidBreachRules::breachPercent(256.0)===null, "no breach above Y255");
check(!RaidBreachRules::damagesBlocks(true) && RaidBreachRules::damagesBlocks(false), "underwater explosions damage no blocks (wiki)");
check(CreeperEggRules::radius(false)===4 && CreeperEggRules::radius(true)===6, "creeper egg radius 4, 6 when charged by /smite (wiki)");
check(CreeperEggRules::PLACEABLE_IN_ENEMY_TERRITORY && CreeperEggRules::explodesOnAttack() && !CreeperEggRules::explodesOnProximity(), "creeper egg is placeable in enemy territory and explodes on attack, not proximity (wiki)");

check(count(StrongholdDefinitions::ids())===3, "3 wiki strongholds exist (Infernal, Frozen, Abyssal)");
check(StrongholdDefinitions::get("infernal")["wiki_x"]===5000 && StrongholdDefinitions::get("frozen")["wiki_x"]===-5000 && StrongholdDefinitions::get("abyssal")["world"]==="end", "stronghold wiki locations are Infernal (5000,5000), Frozen (-5000,-5000), Abyssal (255,5,end)");
check(StrongholdDefinitions::CAPTURE_PERCENT_PER_SECOND_PER_CAPTURER===0.11, "stronghold capture is 0.11% per second per capturer (wiki)");
check(StrongholdDefinitions::LOOT_REFILL_SECONDS===7200 && StrongholdDefinitions::FACTION_POINTS===1399, "stronghold loot refills every 2 hours and capture grants 1,399 faction points (wiki)");
check(StrongholdDefinitions::WALL_DURABILITY===15, "stronghold barricade blocks have 15 durability (wiki)");
check(abs(StrongholdDefinitions::soloCaptureSeconds() - 100.0 / 0.11) < 0.01, "solo stronghold capture takes ~909 seconds at 0.11%/s");
check(isset(StrongholdDefinitions::perks("infernal")["infernal_fly"]) && isset(StrongholdDefinitions::perks("frozen")["frozen_point_multiplier"]) && isset(StrongholdDefinitions::perks("abyssal")["abyssal_negate_set_bonuses"]), "each stronghold carries its wiki perks");

// --- Ranks / quests / kits / settings (2026-12-11) -------------------------
require_once __DIR__ . '/../src/Storage/Database.php';
require_once __DIR__ . '/../src/Player/RankService.php';
require_once __DIR__ . '/../src/Player/QuestService.php';
require_once __DIR__ . '/../src/Player/KillstreakService.php';
require_once __DIR__ . '/../src/Player/KillFeedService.php';
require_once __DIR__ . '/../src/Player/KitService.php';
require_once __DIR__ . '/../src/Player/PlayerSettingsService.php';

use Network\Core\Player\RankService;
use Network\Core\Player\QuestService;
use Network\Core\Player\KitService;
use Network\Core\Player\PlayerSettingsService;
use Network\Core\Storage\Database;

check(RankService::questsPerRank(RankService::TRAINEE) === 1, "wiki: Trainee gets 1 daily quest");
check(RankService::questsPerRank(RankService::TIER_5) === 6, "wiki: Tier 5 gets 6 daily quests");
check(RankService::questsPerRank(RankService::INTERSTELLAR) === 8, "wiki: Interstellar gets 8 daily quests");
check(RankService::nextRank(RankService::TIER_4) === RankService::TIER_5, "rank order advances Tier 4 to Tier 5");
check(RankService::nextRank(RankService::INTERSTELLAR) === null, "Interstellar is the highest rank");
$reclaimT1 = RankService::reclaimRewards(RankService::TIER_1);
check($reclaimT1["mcmmo_credit"] === 50 && $reclaimT1["cash"] === 11250 && $reclaimT1["xp"] === 5000, "wiki: Tier 1 reclaim is 50 mcMMO credit, $11,250, 5,000 XP");
$reclaimT5 = RankService::reclaimRewards(RankService::TIER_5);
check($reclaimT5["cash"] === 500000 && $reclaimT5["transmog_scrolls"] === 2 && $reclaimT5["faction_crystals"] === 5 && $reclaimT5["nametags"] === 1, "wiki: Tier 5 reclaim is $500,000, 2 Transmog Scrolls, 5 Faction Crystals, 1 Nametag");
check(RankService::reclaimRewards(RankService::HEROIC) === $reclaimT5, "wiki: Heroic reclaims the Tier 5 bundle");
check(RankService::reclaimRewards(RankService::TRAINEE)["cash"] === 0, "Trainee has no reclaim bundle");
check(RankService::rankQuestComplete(RankService::TRAINEE, ["kill" => 5]), "rank quest completes at its kill target");
check(!RankService::rankQuestComplete(RankService::TRAINEE, ["kill" => 4]), "rank quest is incomplete below its target");
check(!RankService::rankQuestComplete(RankService::INTERSTELLAR, []), "max rank has no rank quest");
check(RankService::rankLimits(RankService::TIER_2)["pv"] === 6 && RankService::rankLimits(RankService::TIER_2)["ah_tax"] === 1.25, "wiki: Tier 2 gets /pv 1-6 and 1.25% /ah tax");

$assignedA = QuestService::assignForDay("uuid-a", "2026-12-11", 3);
$assignedB = QuestService::assignForDay("uuid-a", "2026-12-11", 3);
check($assignedA === $assignedB && count($assignedA) === 3 && count(array_unique($assignedA)) === 3, "daily quest assignment is deterministic and duplicate-free");
check(count(QuestService::assignForDay("uuid-a", "2026-12-11", 1)) === 1, "Trainee daily assignment is a single quest");
$applied = QuestService::applyProgress(["slaughter_house_1" => 3, "novice_tinkerer" => 0], QuestService::EVENT_KILL, 2);
check($applied["progress"]["slaughter_house_1"] === 5 && $applied["completed"] === ["slaughter_house_1"], "kill progress completes Slaughter House I at 5");
check($applied["progress"]["novice_tinkerer"] === 0, "kill progress does not advance tinkering quests");
$overApplied = QuestService::applyProgress(["slaughter_house_1" => 4], QuestService::EVENT_KILL, 100);
check($overApplied["progress"]["slaughter_house_1"] === 5, "quest progress caps at its target");
check(QuestService::displayName("slaughter_house_1") === "Slaughter House I", "quest display names use roman numerals");
check(count(QuestService::CATALOG) === 40, "daily quest pool holds the 40 observable quests (8 original + 32 newly wired wiki quests)");
check(count(QuestService::UNAVAILABLE_WIKI_QUESTS) === 2, "only Vote For The Server and Risk-Taker III stay unavailable (vote site / jackpot do not exist)");
$envoyApplied = QuestService::applyProgress(["envoy_looter_1" => 14, "coin_flips_1" => 0], QuestService::EVENT_ENVOY_LOOT, 1);
check($envoyApplied["progress"]["envoy_looter_1"] === 15 && $envoyApplied["completed"] === ["envoy_looter_1"], "envoy loot progress completes Envoy Looter I at 15");
$coinApplied = QuestService::applyProgress(["coin_flip_scammer_1" => 40000], QuestService::EVENT_COINFLIP_WIN_MONEY, 10000);
check($coinApplied["progress"]["coin_flip_scammer_1"] === 50000 && $coinApplied["completed"] === ["coin_flip_scammer_1"], "coinflip winnings complete Coin Flip Scammer I at $50,000");
check(QuestService::applyProgress(["might_be_afk" => 0], QuestService::EVENT_XP_EARNED, 250000)["completed"] === ["might_be_afk"], "XP gains complete Might be AFK at 250,000 EXP");

// --- Daily Challenges / Fallen Heroes / Coinflip / Boosters (2026-12-11) ---
require_once __DIR__ . '/../src/Player/DailyChallengeRules.php';
require_once __DIR__ . '/../src/Player/FallenHeroRules.php';
require_once __DIR__ . '/../src/Player/CoinFlipService.php';
require_once __DIR__ . '/../src/Player/BoosterService.php';

use Network\Core\Player\DailyChallengeRules;
use Network\Core\Player\FallenHeroRules;
use Network\Core\Player\CoinFlipService;
use Network\Core\Player\BoosterService;

check(count(DailyChallengeRules::CATALOG) === 19, "wiki lists 19 daily challenges");
check(count(DailyChallengeRules::activeIds()) === 19, "all 19 challenges are observable now the Stellar /well exists (chunk 2)");
// Audit cluster 5: /bah challenges are active now the Black Market exists.
check(in_array(DailyChallengeRules::BAH_ITEMS_BOUGHT, DailyChallengeRules::activeIds(), true) && in_array(DailyChallengeRules::BAH_MONEY_SPENT, DailyChallengeRules::activeIds(), true), "/bah daily challenges are active now the Black Market exists");
check(in_array(DailyChallengeRules::WELL_STONES_TOSSED, DailyChallengeRules::activeIds(), true), "/well daily challenge is active now the Stellar /well exists (chunk 2)");
$dayChallenges = DailyChallengeRules::challengesForDay("2026-12-11", ["warp_end"]);
check(count($dayChallenges) === 5 && count(array_unique($dayChallenges)) === 5, "exactly 5 distinct challenges rotate each day");
check(DailyChallengeRules::challengesForDay("2026-12-11", ["warp_end"]) === $dayChallenges, "daily challenge rotation is deterministic for a day");
check(DailyChallengeRules::challengesForDay("2026-12-11", ["warp_end"]) === ["end_envoys_broken", "bosses_killed", "bah_items_bought", "titan_attributes_levelled", "unique_player_kills"], "rotation for 2026-12-11 with the End unlocked is the seeded set");
check(DailyChallengeRules::challengesForDay("2026-12-12", ["warp_end"]) === ["knocked_in_end", "bosses_killed", "lms_envoys_broken", "bah_money_spent", "envoys_broken"], "rotation for 2026-12-12 is a different seeded set");
check(!in_array(DailyChallengeRules::END_TIME, DailyChallengeRules::challengesForDay("2026-12-11", []), true), "End challenges stay out of the rotation until the warp_end milestone unlocks");
check(DailyChallengeRules::isActiveToday($dayChallenges[0], "2026-12-11", ["warp_end"]), "a rotated-in challenge is active today");
$reward1 = DailyChallengeRules::rewardForPlace(1);
check($reward1 !== null && $reward1["xp"] === 70000 && $reward1["faction_points"] === 40, "wiki: 1st place pays 70,000 XP and 40 faction points");
$reward2 = DailyChallengeRules::rewardForPlace(2);
check($reward2 !== null && $reward2["xp"] === 30000 && $reward2["faction_points"] === 20, "wiki: 2nd place pays 30,000 XP and 20 faction points");
$reward3 = DailyChallengeRules::rewardForPlace(3);
check($reward3 !== null && $reward3["xp"] === 15000 && $reward3["faction_points"] === 8, "wiki: 3rd place pays 15,000 XP and 8 faction points");
check(DailyChallengeRules::rewardForPlace(4) === null, "only places 1-3 are rewarded");
$topThree = DailyChallengeRules::topThree([["uuid" => "u-b", "name" => "B", "score" => 5], ["uuid" => "u-a", "name" => "A", "score" => 9], ["uuid" => "u-c", "name" => "C", "score" => 5], ["uuid" => "u-d", "name" => "D", "score" => 1]]);
check(count($topThree) === 3 && $topThree[0]["uuid"] === "u-a" && $topThree[1]["uuid"] === "u-b" && $topThree[2]["uuid"] === "u-c", "top 3 sorts by score with uuid tiebreak");
check(DailyChallengeRules::displayScore(DailyChallengeRules::WARZONE_TIME, 90) === "1m 30s" && DailyChallengeRules::displayScore(DailyChallengeRules::BOSSES_KILLED, 12) === "12", "time challenges display as minutes, counts as plain numbers");

check(count(FallenHeroRules::HEROES) === 3 && FallenHeroRules::HEROES["mystery"]["gem_chance"] === 0.50, "wiki: Mystery Fallen Heroes have a 50% gem chance");
check(FallenHeroRules::HEROES["loki"]["gem_chance"] === 0.20 && FallenHeroRules::HEROES["phoenix"]["gem_chance"] === 0.20, "wiki: specific Fallen Heroes have a 20% gem chance");
check(FallenHeroRules::INACTIVITY_SECONDS === 90, "wiki: Fallen Heroes de-spawn after 1m 30s of inactivity");
$mysteryDrops = FallenHeroRules::rollDrops("mystery", 0.49, "aegis");
check($mysteryDrops["gem"] === true && $mysteryDrops["kit"] === "aegis" && $mysteryDrops["kit_type"] === "g", "mystery hero roll below 50% drops the gem for the rolled G-Kit");
check(FallenHeroRules::rollDrops("mystery", 0.50, "aegis")["gem"] === false, "mystery hero roll at 50% drops gear instead of the gem");
check(FallenHeroRules::rollDrops("loki", 0.19)["gem"] === true && FallenHeroRules::rollDrops("loki", 0.20)["gem"] === false, "specific hero gem chance is 20%");
check(FallenHeroRules::rollDrops("phoenix", 0.10)["kit"] === "phoenix" && FallenHeroRules::rollDrops("phoenix", 0.10)["kit_type"] === "v", "Phoenix hero drops a V-Kit gem or Phoenix gear");
check(FallenHeroRules::isHeroNameTag("§6Fallen Hero: Loki §7[§cMINI-BOSS§7]") && !FallenHeroRules::isHeroNameTag("§4§lBrood Mother §7[§cBOSS§7]"), "fallen hero name tags are recognised and warzone bosses are not");

check(CoinFlipService::validWager(1000) && CoinFlipService::validWager(1000000) && !CoinFlipService::validWager(999) && !CoinFlipService::validWager(1000001), "coinflip wagers are $1,000-$1,000,000");
check(CoinFlipService::challengerWins(0.0) && !CoinFlipService::challengerWins(0.5) && !CoinFlipService::challengerWins(0.99), "coinflip is a fair 50/50 roll");
check(BoosterService::XP_BOOSTER_DURATION_SECONDS === 1800, "XP Booster lasts 30 minutes");
check(BoosterService::xpBoostActiveAt(2000, 1999) && !BoosterService::xpBoostActiveAt(2000, 2000), "XP boost is active until its expiry second");

$challengeDbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'originalnetwork-challenge-test-' . bin2hex(random_bytes(4)) . '.sqlite';
$challengeDb = new Database($challengeDbPath);
try{
    $challengeDb->initialize();
    $challengeDb->touchPlayer("uuid-chal", "Chally");
    $challengeDb->addChallengeScore("2026-12-11", "bosses_killed", "uuid-chal", "Chally", 2);
    $challengeDb->addChallengeScore("2026-12-11", "bosses_killed", "uuid-chal", "Chally", 3);
    check($challengeDb->getChallengeScore("2026-12-11", "bosses_killed", "uuid-chal") === 5, "challenge scores accumulate");
    check($challengeDb->getChallengeScore("2026-12-11", "bosses_killed", "uuid-nobody") === 0, "absent challenge scores read as zero");
    $challengeDb->addChallengeScore("2026-12-11", "bosses_killed", "uuid-other", "Other", 9);
    $top = $challengeDb->getChallengeTop("2026-12-11", "bosses_killed", 3);
    check(count($top) === 2 && $top[0]["uuid"] === "uuid-other" && $top[0]["score"] === 9 && $top[1]["score"] === 5, "challenge leaderboard orders best first");
    check($challengeDb->addChallengeSetMember("2026-12-11", "unique_player_kills", "uuid-chal", "Chally", "victim-1") === true, "first unique kill victim counts");
    check($challengeDb->addChallengeSetMember("2026-12-11", "unique_player_kills", "uuid-chal", "Chally", "victim-1") === false, "the same victim does not count twice for unique kills");
    check($challengeDb->getChallengeScore("2026-12-11", "unique_player_kills", "uuid-chal") === 1, "unique kill score counts distinct victims only");
    $challengeDb->saveChallengeReward("uuid-chal", "2026-12-11", "bosses_killed", 1);
    $unclaimed = $challengeDb->getUnclaimedChallengeRewards("uuid-chal");
    check(count($unclaimed) === 1 && $unclaimed[0]["place"] === 1 && $unclaimed[0]["challenge_id"] === "bosses_killed", "top-3 rewards are stored unclaimed");
    $challengeDb->markChallengeRewardClaimed((int)$unclaimed[0]["id"]);
    check($challengeDb->getUnclaimedChallengeRewards("uuid-chal") === [], "claimed rewards leave the unclaimed list");
    $challengeDb->addCollectItem("uuid-chal", "Mystery Fallen Hero", '{"id":1}');
    $stash = $challengeDb->getCollectItems("uuid-chal");
    check(count($stash) === 1 && $stash[0]["item_name"] === "Mystery Fallen Hero", "/collect stash persists items");
    $challengeDb->deleteCollectItem((int)$stash[0]["id"]);
    check($challengeDb->getCollectItems("uuid-chal") === [], "/collect stash items can be taken out");

    $challengeQuests = new QuestService($challengeDb);
    $challengeQuests->recordBossDamage("Yijki World Destroyer", "uuid-a", 100.0);
    $challengeQuests->recordBossDamage("Yijki World Destroyer", "uuid-b", 250.0);
    $challengeQuests->recordBossDamage("Yijki World Destroyer", "uuid-a", 200.0);
    check($challengeQuests->topBossDamager("Yijki World Destroyer") === "uuid-a", "top boss damager is the highest total damage dealer");
    $challengeQuests->clearBossDamage("Yijki World Destroyer");
    check($challengeQuests->topBossDamager("Yijki World Destroyer") === null, "boss damage ledger clears on boss death");
    check($challengeQuests->addPendingXp("uuid-chal", 300) === 0, "XP gains below 500 stay batched");
    check($challengeQuests->addPendingXp("uuid-chal", 250) === 550, "XP gains flush to quest progress at the 500 threshold");
    check($challengeQuests->flushPendingXp("uuid-chal") === 0, "flushing an empty XP batch returns zero");
}finally{
    $challengeDb->close();
    @unlink($challengeDbPath);
    @unlink($challengeDbPath . "-wal");
    @unlink($challengeDbPath . "-shm");
}

check(KitService::cooldownSeconds(KitService::TYPE_M) === 604800, "wiki: all M-Kits have a 1 week cooldown");
check(KitService::cooldownSeconds(KitService::TYPE_C) === 345600, "wiki: C-Kits have a 4 day cooldown");
check(KitService::cooldownSeconds(KitService::TYPE_G, 1) === 86400 && KitService::cooldownSeconds(KitService::TYPE_G, 3) === 259200, "G-Kit cooldowns respect the wiki 24h minimum and scale by tier");
check(abs(KitService::vKitLevelUpChance(1) - 0.9) < 0.0001, "wiki: V-Kit level-up chance at level 1 is 90%");
check(abs(KitService::vKitLevelUpChance(5) - 0.5) < 0.0001, "wiki: V-Kit level-up chance at level 5 is 50%");
check(KitService::vKitLevelUpChance(10) === 0.0, "wiki: a max-level V-Kit cannot level up");
check(KitService::vKitLevelsUp(5, 0.49) && !KitService::vKitLevelsUp(5, 0.51), "V-Kit level-up roll follows the wiki chance");
check(KitService::cooldownRemaining(1000, 86400, 1000 + 3600) === 82800, "kit cooldown remaining is calculated from last claim");
check(count(KitService::V_KITS) === 8 && in_array("phoenix", KitService::V_KITS, true), "wiki: there are 8 V-Kits including Phoenix");
check(KitService::C_KITS["warlord"] === 5 && KitService::C_KITS["mutant"] === 10, "wiki: Warlord has 5 upgrade slots, Mutant has 10");
check(count(KitService::kitIds(KitService::TYPE_M)) === 3, "wiki: Ghost, Necromancer and Death Knight are the M-Kits");

check(PlayerSettingsService::defaults()["display_coordinates"] === "always", "coordinates default to Always (wiki Getting Started)");
check(PlayerSettingsService::validate("display_coordinates", "never") === "never", "coordinates setting accepts never");
check(PlayerSettingsService::validate("display_coordinates", "sometimes") === null, "coordinates setting rejects invalid values");
check(PlayerSettingsService::validate("line_balance", "off") === false, "scoreboard line toggles accept on/off");
check(PlayerSettingsService::validate("unknown_key", true) === null, "unknown settings are rejected");
$decodedSettings = PlayerSettingsService::decode('{"display_coordinates":"never","bogus":true}');
check($decodedSettings["display_coordinates"] === "never" && !isset($decodedSettings["bogus"]) && $decodedSettings["line_balance"] === true, "stored settings decode with defaults filling gaps and unknown keys dropped");

$rankDbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'originalnetwork-rank-test-' . bin2hex(random_bytes(4)) . '.sqlite';
$rankDb = new Database($rankDbPath);
try{
    $rankDb->initialize();
    $rankDb->touchPlayer("uuid-rank", "Ranky");
    check($rankDb->getPlayerRank("uuid-rank")["rank"] === "trainee", "new players start as Trainee");
    check($rankDb->getPracticeProfile("uuid-rank")["rating"] === 1000, "practice default rating is 1000 when unset");
    check($rankDb->getPracticeRating("uuid-rank", "nodebuff") === 1000, "per-kit rating falls back to the practice default");
    // Audit: practice leaderboard read path + per-participant team settlement.
    $rankDb->touchPlayer("uuid-other", "Other");
    $rankDb->recordPracticeParticipant("uuid-rank", "nodebuff", 1040, true);
    $rankDb->recordPracticeParticipant("uuid-other", "nodebuff", 980, false);
    $board = $rankDb->getPracticeLeaderboard("nodebuff", 10);
    check(count($board) === 2 && $board[0]["uuid"] === "uuid-rank" && $board[0]["rating"] === 1040 && $board[0]["wins"] === 1, "practice leaderboard orders by rating and shows wins");
    check($board[1]["uuid"] === "uuid-other" && $board[1]["losses"] === 1, "practice leaderboard includes the losing participant");
    check($rankDb->getPracticeLeaderboard("gapple", 10) === [], "practice leaderboard is empty for an unplayed kit");
    $rankDb->setPlayerRank("uuid-rank", RankService::TIER_2);
    check($rankDb->getPlayerRank("uuid-rank")["rank"] === RankService::TIER_2, "rank persists in the database");
    check($rankDb->addQuestTokens("uuid-rank", 5) === 5, "quest tokens accumulate");
    check($rankDb->addQuestTokens("uuid-rank", -10) === 0, "quest token balance floors at zero");
    // Must use today's date key: claimQuest() looks up today's quests, so a
    // hardcoded date breaks the suite at UTC midnight rollover.
    $questDay = QuestService::today();
    $rankDb->saveDailyQuest("uuid-rank", "slaughter_house_1", $questDay, 5, 0);
    $daily = $rankDb->getDailyQuests("uuid-rank", $questDay);
    check(count($daily) === 1 && $daily[0]["progress"] === 5 && $daily[0]["claimed"] === 0, "daily quest progress persists");
    $rankDb->setKitUnlock("uuid-rank", "g:loki", 3, 1000, 2000, 0);
    $unlock = $rankDb->getKitUnlock("uuid-rank", "g:loki");
    check($unlock !== null && $unlock["level"] === 3 && $unlock["last_claimed_at"] === 2000, "kit unlock level and claim time persist");
    $rankDb->deleteKitUnlock("uuid-rank", "g:loki");
    check($rankDb->getKitUnlock("uuid-rank", "g:loki") === null, "consumed kit unlocks are removed (M-Kit redeem rule)");
    $rankDb->setSettingsJson("uuid-rank", '{"display_coordinates":"never"}');
    check(str_contains($rankDb->getSettingsJson("uuid-rank"), "never"), "player settings JSON persists");
    $rankService = new RankService($rankDb);
    check($rankService->canReclaim("uuid-rank"), "Tier 2 can reclaim once this season");
    $rankDb->setReclaim("uuid-rank", RankService::CURRENT_SEASON, 2);
    check(!$rankService->canReclaim("uuid-rank"), "Tier 2 cannot reclaim twice in the same season at the same tier");
    $rankDb->setReclaim("uuid-rank", RankService::CURRENT_SEASON, 1);
    check($rankService->canReclaim("uuid-rank"), "reclaim is available again after unlocking a higher tier");
    $questService = new QuestService($rankDb);
    $claimed = $questService->claimQuest("uuid-rank", "slaughter_house_1");
    check($claimed === 1, "claiming a completed daily quest grants its tokens");
    check($questService->claimQuest("uuid-rank", "slaughter_house_1") === 0, "a claimed quest cannot be claimed twice");
}finally{
    $rankDb->close();
    @unlink($rankDbPath);
}

// Crates, Auction House, vaults, warps, claim types, /f map (2026-12-11).
check(CrateCatalog::exists("cosmic") && CrateCatalog::exists("space") && CrateCatalog::exists("lootbox") && !CrateCatalog::exists("nope"), "crate catalogue registers the three wiki crate tiers (Cosmic, Space, weekly Lootbox)");
check(CrateCatalog::rolls("cosmic") === 3 && CrateCatalog::rolls("space") === 2 && CrateCatalog::rolls("lootbox") === 3, "crate roll counts are 3/2/3 (Cosmic/Space/Lootbox)");
check(CrateCatalog::keyName("cosmic") === "Cosmic Key" && CrateCatalog::keyName("lootbox") === null, "Cosmic Crates open with a Cosmic Key; a lootbox is itself consumable (wiki)");
$deterministic = static fn(int $max) : int => 0;
$cosmicRolls = CrateCatalog::roll("cosmic", $deterministic);
check(count($cosmicRolls) === 3 && ($cosmicRolls[0]["kind"] ?? "") === "money" && ($cosmicRolls[0]["amount"] ?? 0) === 50000, "weighted crate roll resolves the first reward at the lowest weight boundary");
$alwaysLast = static fn(int $max) : int => $max - 1;
$cosmicLast = CrateCatalog::roll("cosmic", $alwaysLast);
check(count($cosmicLast) === 3 && ($cosmicLast[0]["kind"] ?? "") === "key" && ($cosmicLast[0]["crate"] ?? "") === "cosmic", "weighted crate roll resolves the last reward at the highest weight boundary");
check(count(CrateCatalog::preview("cosmic")) === 7, "crate preview lists every reward entry");
check(AuctionHouseService::parsePrice("10k") === 10000 && AuctionHouseService::parsePrice("1.5m") === 1500000 && AuctionHouseService::parsePrice("2b") === 2000000000 && AuctionHouseService::parsePrice("250000") === 250000, "AH prices accept wiki k/m/b suffixes and plain amounts");
check(AuctionHouseService::parsePrice("0") === null && AuctionHouseService::parsePrice("abc") === null && AuctionHouseService::parsePrice("") === null, "AH price parsing rejects zero and non-numeric input");
check(AuctionHouseService::MAX_LISTINGS_PER_PLAYER === 8 && AuctionHouseService::EXPIRY_SECONDS === 86400, "AH limit is the wiki 8 listings and listings expire after the wiki 24 hours");
check(ClaimTypeRules::classify(true, false, 0, null) === "core", "first claim is the core claim (wiki)");
check(ClaimTypeRules::classify(false, true, 5, null) === "base" && ClaimTypeRules::classify(false, false, 5, null) === "raid", "connected claims are base, disconnected claims are raid (wiki)");
check(ClaimTypeRules::classify(false, true, 36, null) === "raid", "claims more than 35 chunks from the core are raid claims (wiki)");
check(ClaimTypeRules::classify(false, true, 5, 2) === "premium" && ClaimTypeRules::classify(false, true, 5, 4) === "base", "chunks within 3 of the warzone are premium claims (wiki)");
check(ClaimTypeRules::premiumRent(1) === ["initial" => 1500000, "weekly" => 500000] && ClaimTypeRules::premiumRent(3) === ["initial" => 750000, "weekly" => 250000], "premium rent matches the wiki table (1 chunk $1.5M/$500k, 3 chunks $750k/$250k)");
check(ClaimTypeRules::isRaidExpired(time() - 8 * 3600, time()) && !ClaimTypeRules::isRaidExpired(time() - 3600, time()), "raid claims expire after the wiki 8 hours");
$map = FactionMapRenderer::render(["0:1" => ["owner" => "fac-a", "type" => "core"], "1:0" => ["owner" => "fac-a", "type" => "base"], "2:0" => ["owner" => "fac-a", "type" => "raid"], "3:0" => ["owner" => "fac-a", "type" => "premium"], "-1:0" => ["owner" => "fac-b", "type" => "base"]], 0, 0, "fac-a");
check(count($map) === FactionMapRenderer::HEIGHT + 1, "/f map renders the grid plus a legend line");
$centreRow = $map[(int)floor(FactionMapRenderer::HEIGHT / 2)];
$belowRow = $map[(int)floor(FactionMapRenderer::HEIGHT / 2) + 1];
check(str_contains($centreRow, "§f+") && str_contains($centreRow, "§aB") && str_contains($centreRow, "§2R") && str_contains($centreRow, "§6P") && str_contains($centreRow, "§cX") && str_contains($centreRow, "§8.") && str_contains($belowRow, "§eC"), "/f map marks the player, core/base/raid/premium claims, other factions and wilderness with wiki colours");
check(PlayerVaultService::isValidVault(1) && PlayerVaultService::isValidVault(18) && !PlayerVaultService::isValidVault(19) && PlayerVaultService::VAULT_SLOTS === 27, "player vaults are 1-18 (rank-gated: 1 at Trainee, 18 at Interstellar) with 27 slots each");
check(PlayerVaultService::firstFreeSlot([]) === 0 && PlayerVaultService::firstFreeSlot([0 => [], 1 => []]) === 2 && PlayerVaultService::firstFreeSlot(array_fill(0, 27, [])) === null, "vault slot allocation finds the first free slot and reports a full vault");
check(array_keys(WarpService::warps()) === ["spawn", "warzone", "practice", "lms", "end", "arcade"], "warps cover only places that exist (spawn, warzone, practice, LMS, End, Arcade); there is no shop warp because /shop is a menu");

// Item Mods, Armor Sockets, Masks, Soul Trinkets, Holy Water, Titan Attributes.
check(count(CosmicItemModCatalog::all())===128, "all 128 wiki Item Mods are catalogued with slot and description");
check(CosmicItemModCatalog::get("amulet_of_destruction")["out"]===0.075, "Amulet of Destruction matches wiki: +7.5% outgoing damage");
check(CosmicItemModCatalog::get("bone_grinder")["in"]===0.07 && in_array("auto_sell", CosmicItemModCatalog::get("bone_grinder")["flags"], true), "Bone Grinder matches wiki: -7% incoming damage, Auto Sell");
check(CosmicItemModCatalog::socketType("amulet_of_destruction")==="amulet" && CosmicItemModCatalog::socketType("flaming_halo")===null, "chestplate amulet mods need an amulet socket; helmet mods need none");
check(CosmicItemModCatalog::normalize("Amulet of Destruction")==="amulet_of_destruction", "item mod names normalize to ids");
check(count(CosmicItemModCatalog::forSlot("amulet"))===20, "twenty amulet item mods are catalogued");
check(count(CosmicMaskCatalog::all())===36, "all 36 wiki Masks are catalogued");
check(CosmicMaskCatalog::get("dragon")["out"]===0.05 && in_array("immune_fire", CosmicMaskCatalog::get("dragon")["flags"], true), "Dragon Mask matches wiki: +5% DMG, immune to fire and lava");
check(CosmicMaskCatalog::get("santa")["hearts"]===2 && CosmicMaskCatalog::get("monopoly")["enemyOut"]===0.05, "Santa Mask gives +2 max hearts and Monopoly reduces enemy damage by 5%");
check(CosmicMaskCatalog::get("ghost")["desc"]!=="" && !isset(CosmicMaskCatalog::get("ghost")["out"]), "Ghost Mask is cosmetic with no wiki ability, matching the wiki tier list note");
check(CosmicMaskCatalog::MAX_MASKS_PER_HELMET===5, "a helmet holds at most five mask effects (penta-mask)");
check(CosmicArmorSocketService::socketTypesForPiece("chestplate")==["amulet","backpack"] && CosmicArmorSocketService::socketTypesForPiece("leggings")==["belt"] && CosmicArmorSocketService::socketTypesForPiece("boots")==[], "armor sockets only go on chestplates and leggings (wiki)");
check(CosmicArmorSocketService::canApplySocket(["amulet"=>2,"backpack"=>0,"belt"=>0],"amulet","chestplate") && !CosmicArmorSocketService::canApplySocket(["amulet"=>3,"backpack"=>0,"belt"=>0],"amulet","chestplate"), "a piece holds at most three sockets");
check(!CosmicArmorSocketService::canApplySocket(["amulet"=>0,"backpack"=>0,"belt"=>0],"belt","chestplate"), "a belt socket cannot go on a chestplate");
check(CosmicArmorSocketService::canApplyMod(["amulet"=>1,"backpack"=>0,"belt"=>0],[],"amulet_of_destruction") && !CosmicArmorSocketService::canApplyMod(["amulet"=>0,"backpack"=>0,"belt"=>0],[],"amulet_of_destruction"), "an amulet mod needs a free amulet socket first");
check(CosmicArmorSocketService::canApplyMod([],[],"flaming_halo") && !CosmicArmorSocketService::canApplyMod([],["flaming_halo"],"flaming_halo"), "helmet mods need no socket and cannot be applied twice");
check(CosmicArmorSocketService::freeSockets(["amulet"=>1,"backpack"=>0,"belt"=>0],["amulet_of_destruction"],"amulet")===0, "an installed amulet mod occupies its socket");
check(abs(CosmicGearCombat::attackerOutgoing(["amulet_of_destruction"],[],[],"sword",false,false)-1.075)<0.001, "Amulet of Destruction multiplies outgoing damage by 1.075");
check(abs(CosmicGearCombat::attackerOutgoing([],["flaming_halo"],[],"sword",false,false)-1.04)<0.001, "Flaming Halo multiplies outgoing damage by 1.04");
check(abs(CosmicGearCombat::attackerOutgoing([],[],["dragon"],"sword",false,false)-1.05)<0.001, "Dragon Mask multiplies outgoing damage by 1.05");
check(abs(CosmicGearCombat::attackerOutgoing([],[],["dragon","purge"],"sword",false,false)-1.07625)<0.001, "stacked mask damage bonuses compose multiplicatively");
check(abs(CosmicGearCombat::victimIncoming(["ice_crown"],[],[],false,false)-0.95)<0.001, "Ice Crown reduces incoming damage by 5%");
check(abs(CosmicGearCombat::victimIncoming(["blighted_life_support"],[],[],true,false)-0.65)<0.001, "Blighted Life Support reduces incoming projectile damage by 35%");
check(abs(CosmicGearCombat::victimIncoming([],[],["monopoly"],false,false)-0.95)<0.001, "Monopoly Mask worn by the attacker reduces the victim's incoming damage by 5%");
check(CosmicGearCombat::victimIncoming(["ice_crown","neon_emotions","lost_amulet","santa_boots","cursed_wings","portable_picnic","sack_of_goodies","teddy_slippers"],[],[],false,false)>=0.10, "incoming damage reduction never drops below 10% of base from gear alone");
check(CosmicGearCombat::maxHeartsBonus(["santa_boots"],["santa"])===4, "Santa Boots plus Santa Mask give +4 max hearts");
check(abs(CosmicGearCombat::dodgeChance(["bunny_slippers"],["turkey"])-0.04)<0.001, "Bunny Slippers plus Turkey Mask give 4% dodge");
check(abs(CosmicGearCombat::xpMultiplier(["pilgrim"])-1.25)<0.001, "Pilgrim Mask gives +25% XP/drops");
check(abs(CosmicGearCombat::spawnerMultiplier(["bunny"])-1.65)<0.001, "Bunny Mask gives 1.65x mobs from spawners");
check(in_array("immune_teleblock", CosmicGearCombat::flags([],[],["glitch"]), true), "Glitch Mask grants Teleblock immunity");
check(count(CosmicSoulTrinketCatalog::all())===7, "all seven soul trinkets are catalogued (Forcefield, Soul Pearl, Tombstone, Soul Anvil, Battlestaff, EMP, Escapist Pearl)");
check(CosmicSoulTrinketCatalog::get("forcefield")["soulCost"]===100 && CosmicSoulTrinketCatalog::get("forcefield")["cooldown"]===40, "Forcefield matches wiki: 100 souls, 40s cooldown");
check(CosmicSoulTrinketCatalog::get("soul_pearl")["soulCost"]===5 && CosmicSoulTrinketCatalog::get("tombstone")["soulCost"]===500 && CosmicSoulTrinketCatalog::get("tombstone")["cooldown"]===180, "Soul Pearl costs 5 souls; Haunted Tombstone costs 500 souls with a 3m cooldown");
check(CosmicSoulTrinketCatalog::get("battlestaff")["soulCost"]===375 && CosmicSoulTrinketCatalog::get("emp")["soulCost"]===300 && CosmicSoulTrinketCatalog::get("emp")["cooldown"]===300, "Battlestaff costs 375 souls; EMP costs 300 souls with a 300s cooldown");
$trinketState = new CosmicTrinketState();
check($trinketState->canUse("player-1","forcefield",1000), "trinket is usable before first use");
check($trinketState->use("player-1","forcefield",1000) && !$trinketState->canUse("player-1","forcefield",1039) && $trinketState->cooldownRemaining("player-1","forcefield",1039)===1, "trinket cooldown blocks reuse until it expires");
check($trinketState->canUse("player-1","forcefield",1040), "trinket is usable again after its cooldown");
$trinketState->activateForcefield("player-1",2000);
check($trinketState->hasForcefield("player-1",2014) && !$trinketState->hasForcefield("player-1",2015), "forcefield lasts 15 seconds");
$trinketState->applyEmp("player-2",3000);
check($trinketState->isEmpImmune("player-2",3179) && !$trinketState->isEmpImmune("player-2",3180) && $trinketState->isCombatTagged("player-2",3100), "EMP immunity and combat tag last 3 minutes");
check(count(CosmicTitanAttributeCatalog::all())===5, "all five Titan Attributes are catalogued (Atlas, Eos, Kronos, Ouranos, Prometheus)");
check(CosmicTitanAttributeCatalog::xpForLevelUp(1)===2000 && CosmicTitanAttributeCatalog::xpForLevelUp(9)===10000, "titan XP curve matches wiki: 2,000 at level 1, 10,000 for 9 to 10");
check(CosmicTitanAttributeCatalog::applyXp(1,0,2000)===[2,0] && CosmicTitanAttributeCatalog::applyXp(9,0,10000)===[10,0], "titan XP applies level-ups at the wiki thresholds");
check(CosmicTitanAttributeCatalog::applyXp(9,9500,600)===[10,0], "titan XP caps at level 10 with no overflow");
check(CosmicTitanAttributeCatalog::atlasInterval(1)===5 && CosmicTitanAttributeCatalog::atlasInterval(10)===2, "Atlas combines damage every 2-5 attacks depending on level");
check(abs(CosmicTitanAttributeCatalog::prometheusMultiplier(10,20)-1.75)<0.001 && abs(CosmicTitanAttributeCatalog::prometheusMultiplier(1,100)-1.30)<0.001, "Prometheus multiplier scales with hits taken up to its per-level cap");
check(abs(CosmicTitanAttributeCatalog::kronosRetention(5)-0.5)<0.001 && abs(CosmicTitanAttributeCatalog::eosHealFraction(10)-0.20)<0.001, "Kronos retention and Eos heal fraction scale with level");
check(CosmicTitanAttributeCatalog::ouranosRadius(10)===7.0 && CosmicTitanAttributeCatalog::ouranosMaxTargets(10)===10 && abs(CosmicTitanAttributeCatalog::ouranosSecondaryDamage(10.0,4)-1.25)<0.001, "Ouranos AoE radius, targets and dilution scale with level");
$titanState = new CosmicTitanState();
check(abs($titanState->atlasSwing("player-1",10,10.0)-2.0)<0.001, "Atlas banks 80% of the first swing at level 10");
check(abs($titanState->atlasSwing("player-1",10,10.0)-18.0)<0.001, "Atlas releases the banked damage on the second swing at level 10");
$titanState->recordHitTaken("player-2",5000);
$titanState->recordHitTaken("player-2",5001);
check(abs($titanState->prometheusMultiplier("player-2",1,5002)-1.10)<0.001, "Prometheus grants +5% per hit taken since the last attack");
check(abs($titanState->prometheusMultiplier("player-2",1,5003)-1.0)<0.001, "Prometheus counter resets after the attack");
$titanState->recordHitTaken("player-3",6000);
check(abs($titanState->prometheusMultiplier("player-3",10,6011)-1.0)<0.001, "Prometheus bonus expires after its effectiveness timeout");

// --- Killstreaks + kill feed (feel/feedback only, no combat changes) ------
use Network\Core\Player\KillstreakService;
use Network\Core\Player\KillFeedService;

check(KillstreakService::rewardForStreak(3) === ["money" => 250, "xp" => 25], "3 kill streak pays $250 + 25 XP");
check(KillstreakService::rewardForStreak(5) === ["money" => 500, "tokens" => 1, "xp" => 50], "5 kill streak pays $500 + 1 Quest Token + 50 XP");
check(KillstreakService::rewardForStreak(8) === ["money" => 1000, "xp" => 100], "8 kill streak pays $1,000 + 100 XP");
check(KillstreakService::rewardForStreak(12) === ["money" => 2000, "tokens" => 2, "xp" => 200], "12 kill streak pays $2,000 + 2 Quest Tokens + 200 XP");
check(KillstreakService::rewardForStreak(15) === ["money" => 3500, "tokens" => 3, "xp" => 300, "crate_key" => "cosmic"], "15 kill streak pays $3,500 + 3 Quest Tokens + 300 XP + 1 Cosmic Key");
check(KillstreakService::rewardForStreak(4) === null && KillstreakService::rewardForStreak(16) === null, "non-milestone streaks pay nothing");
$streaks = new KillstreakService();
$first = $streaks->recordKill("killer-a", "victim-a");
check($first["streak"] === 1 && $first["reward"] === null && $first["first_blood"] === true && $first["revenge"] === false, "first kill of the session is first blood at streak 1");
$second = $streaks->recordKill("killer-a", "victim-b");
check($second["streak"] === 2 && $second["first_blood"] === false, "second kill is not first blood");
$third = $streaks->recordKill("killer-a", "victim-c");
check($third["streak"] === 3 && $third["reward"] === ["money" => 250, "xp" => 25], "third consecutive kill hits the 3 streak milestone");
check($streaks->getStreak("killer-a") === 3, "streak count is tracked per killer");
$revenge = $streaks->recordKill("victim-a", "killer-a");
check($revenge["revenge"] === true && $revenge["streak_ended"] === 3, "killing your earlier killer is revenge and ends their 3 streak");
check($streaks->getStreak("killer-a") === 0 && $streaks->getStreak("victim-a") === 1, "a death resets the victim's streak");
$streaks->recordKill("killer-a", "victim-a");
$streaks->recordDeath("killer-a");
check($streaks->getStreak("killer-a") === 0, "any death resets the streak, not just a player kill");
$selfKill = $streaks->recordKill("solo", "solo");
check($selfKill["streak"] === 0 && $selfKill["reward"] === null, "self-kills never build a streak");
$streaks->recordKill("killer-a", "victim-a");
$streaks->clearPlayer("killer-a");
check($streaks->getStreak("killer-a") === 0, "quit cleanup clears the streak");
check($streaks->recordKill("victim-a", "killer-a")["revenge"] === false, "quit cleanup also clears revenge history");
$feed = KillFeedService::formatKill("Shaakir", "Rival", 1, "Diamond Sword", "sword");
check($feed === "§c⚔ §fShaakir §7slayed §fRival §7with §eDiamond Sword", "kill line names killer, victim and weapon");
check(str_contains(KillFeedService::formatKill("Shaakir", "Rival", 5, "Bow", "bow"), "shot down") && str_contains(KillFeedService::formatKill("Shaakir", "Rival", 5, "Bow", "bow"), "(§65 streak§8)"), "bow kills use the shot-down verb and show the streak at 3+");
check(KillFeedService::formatKill("Shaakir", "Rival", 2) === "§c⚔ §fShaakir §7defeated §fRival", "kills below streak 3 show no streak suffix and no weapon clause when unknown");
check(KillFeedService::formatKill("Shaakir", "Rival", 1, "Netherite Axe", "axe") === "§c⚔ §fShaakir §7cleaved §fRival §7with §eNetherite Axe", "axe kills use the cleaved verb");
check(KillFeedService::formatStreakCallout("Shaakir", 5) === "§6§lKILLSTREAK §r§6Shaakir §eis on a §6§l5 §ekill streak!", "streak callout names the killer and the streak");
check(KillFeedService::formatFirstBlood("Shaakir", "Rival") === "§4§lFIRST BLOOD §r§fShaakir §7drew first blood on §fRival§7!", "first blood line names killer and victim");
check(KillFeedService::formatRevenge("Shaakir", "Rival") === "§d§lREVENGE §r§fShaakir §7got revenge on §fRival§7!", "revenge line names killer and victim");
check(KillFeedService::formatStreakEnded("Shaakir", "Rival", 8) === "§c§lSTREAK ENDED §r§fShaakir §7ended §fRival§7's §e8 §7kill streak!", "streak-ended line reports the ended streak");
check(KillFeedService::formatReward(["money" => 3500, "tokens" => 3, "xp" => 300, "crate_key" => "cosmic"], 15) === "§6§l15 KILL STREAK REWARD §r§7— §a$3,500 §7+ §e3 Quest Tokens §7+ §b300 XP §7+ §d1 Cosmic Key", "reward summary lists money, tokens, XP and the crate key");

// --- CosmicStyle + EventScheduleService (2026-12-11) ----------------------
require_once __DIR__ . '/../src/UI/CosmicStyle.php';
require_once __DIR__ . '/../src/Events/EventScheduleService.php';

use Network\Core\UI\CosmicStyle;
use Network\Core\Events\EventScheduleService;

check(CosmicStyle::header("EVENT SCHEDULE") === "§6§l✦ EVENT SCHEDULE ✦§r", "cosmic header is bold gold with star markers");
check(str_starts_with(CosmicStyle::divider(), "§8"), "cosmic divider is dim");
[$titleBig, $titleSub] = CosmicStyle::title("KOTH", "Hold the beacon!");
check($titleBig === "§6§lKOTH" && $titleSub === "§dHold the beacon!", "cosmic title returns a bold gold big line and a purple sub line");
check(str_contains(CosmicStyle::announce("envoy", "Chests landed!"), "ENVOY") && str_contains(CosmicStyle::announce("envoy", "Chests landed!"), "Chests landed!"), "envoy announcements carry the ENVOY prefix and the text");
check(str_contains(CosmicStyle::announce("koth", "x"), "KOTH") && str_contains(CosmicStyle::announce("lms", "x"), "LMS") && str_contains(CosmicStyle::announce("boss", "x"), "BOSS"), "koth, lms and boss announcements each carry their own prefix");
check(str_contains(CosmicStyle::announce("kill", "x"), "KILL") && str_contains(CosmicStyle::announce("faction", "x"), "FACTION") && str_contains(CosmicStyle::announce("crate", "x"), "CRATE") && str_contains(CosmicStyle::announce("milestone", "x"), "MILESTONE"), "kill, faction, crate and milestone announcements each carry their own prefix");
check(str_contains(CosmicStyle::announce("mystery-kind", "hello"), "hello"), "unknown announcement kinds fall back instead of failing");
check(CosmicStyle::money(1250) === "$1,250" && CosmicStyle::money(0) === "$0" && CosmicStyle::money(-500) === "-$500", "money formats with thousands separators and a leading minus for negatives");
check(CosmicStyle::timeLeft(272) === "4m 32s" && CosmicStyle::timeLeft(45) === "45s" && CosmicStyle::timeLeft(60) === "1m", "short durations format as minutes and seconds");
check(CosmicStyle::timeLeft(3900) === "1h 5m" && CosmicStyle::timeLeft(3600) === "1h", "hour durations format as hours and minutes");
check(CosmicStyle::timeLeft(90061) === "1d 1h", "day durations format as days and hours");
check(CosmicStyle::timeLeft(0) === "now" && CosmicStyle::timeLeft(-5) === "now", "zero or negative time formats as now");
check(CosmicStyle::progressBar(0.5, 10) === "§a█████§8░░░░░", "half progress bar is half filled");
check(CosmicStyle::progressBar(0.0, 4) === "§a§8░░░░" && CosmicStyle::progressBar(1.0, 4) === "§a████§8", "empty and full progress bars render at the extremes");
check(CosmicStyle::progressBar(1.5, 4) === CosmicStyle::progressBar(1.0, 4) && CosmicStyle::progressBar(-1.0, 4) === CosmicStyle::progressBar(0.0, 4), "progress bar clamps out-of-range percentages");
check(CosmicStyle::progressBar(0.5, 0) === "§a§8░", "progress bar width floors at one block");

check(EventScheduleService::ticksToSeconds(1200) === 60 && EventScheduleService::ticksToSeconds(0) === 0, "1200 ticks is 60 seconds");
check(EventScheduleService::ticksToSeconds(21) === 2 && EventScheduleService::ticksToSeconds(-40) === 0, "tick conversion rounds up and never goes negative");
check(EventScheduleService::secondsUntilQuestReset(gmmktime(12, 0, 0, 12, 11, 2026)) === 43200, "daily quests reset 12 hours after UTC noon");
check(EventScheduleService::secondsUntilQuestReset(gmmktime(23, 59, 30, 12, 11, 2026)) === 30, "daily quest reset counts down to UTC midnight");

$unknownEvents = EventScheduleService::buildEvents([]);
check(count($unknownEvents) === 8, "schedule board lists eight events (incl. Heroic Envoy Boss)");
check($unknownEvents[0]["id"] === "envoy" && $unknownEvents[0]["in_seconds"] === null && $unknownEvents[0]["label"] === "check /envoy time", "envoy row without a timer says check /envoy time instead of inventing a countdown");
check($unknownEvents[1]["id"] === "koth" && $unknownEvents[1]["label"] === "check /koth", "koth row without a timer says check /koth");
check($unknownEvents[2]["id"] === "lms" && $unknownEvents[2]["label"] === "live now — 24/7", "LMS row is live now, 24/7");
check($unknownEvents[3]["id"] === "boss" && $unknownEvents[3]["label"] === "check the Warzone", "warzone boss row without a timer does not invent one");
check($unknownEvents[4]["id"] === "lms_boss" && $unknownEvents[4]["label"] === "every hour — check /lms", "hourly LMS boss row points at /lms instead of inventing a countdown");
check($unknownEvents[5]["id"] === "heroic_boss" && $unknownEvents[5]["label"] === "every 4h — check /lms", "Heroic Envoy Boss row without a timer points at /lms instead of inventing a countdown");
check($unknownEvents[6]["id"] === "end_envoy" && str_contains($unknownEvents[6]["label"], "no timer"), "End Envoy row admits no timer exists instead of inventing a 4-hour countdown");
check($unknownEvents[7]["id"] === "quests" && $unknownEvents[7]["label"] === "at UTC midnight", "daily quest reset row without a timer falls back to UTC midnight");

$liveEvents = EventScheduleService::buildEvents([
    "envoy_seconds" => 272,
    "koth_active" => true,
    "koth_seconds_left" => 300,
    "koth_progress" => 0.5,
    "boss_seconds" => 3600,
    "lms_capturer" => "Alice",
    "heroic_alive" => false,
    "heroic_unlocked" => true,
    "heroic_seconds" => 14400,
    "quest_reset_seconds" => 3600,
]);
check($liveEvents[0]["label"] === "4m 32s" && $liveEvents[0]["in_seconds"] === 272 && $liveEvents[0]["state"] === "timed", "envoy countdown formats from the real campaign timer");
check(str_contains($liveEvents[1]["label"], "LIVE NOW") && str_contains($liveEvents[1]["label"], "50%") && $liveEvents[1]["state"] === "live", "active KOTH shows live status and capture progress");
check(str_contains($liveEvents[2]["description"], "Alice"), "LMS row names the current capturer");
check($liveEvents[3]["label"] === "1h" && $liveEvents[3]["in_seconds"] === 3600, "warzone boss countdown is the real hourly timer");
check($liveEvents[5]["label"] === "4h" && $liveEvents[5]["in_seconds"] === 14400, "heroic envoy boss countdown is the real 4-hour timer");
check($liveEvents[7]["label"] === "1h" && $liveEvents[7]["in_seconds"] === 3600, "daily quest reset countdown is the real UTC-midnight timer");

$idleKoth = EventScheduleService::buildEvents(["koth_active" => false, "koth_next_seconds" => 600]);
check($idleKoth[1]["label"] === "10m" && $idleKoth[1]["state"] === "timed", "idle KOTH shows the real countdown to the next start");
$dueEnvoy = EventScheduleService::buildEvents(["envoy_seconds" => 0]);
check($dueEnvoy[0]["label"] === "due now — check the Warzone" && $dueEnvoy[0]["state"] === "soon", "an envoy due now says so instead of showing zero");
$heroicLive = EventScheduleService::buildEvents(["heroic_alive" => true]);
check($heroicLive[5]["label"] === "LIVE NOW at LMS" && $heroicLive[5]["state"] === "live", "a live heroic envoy boss shows as live");
$heroicLocked = EventScheduleService::buildEvents(["heroic_unlocked" => false]);
check($heroicLocked[5]["label"] === "locked — see /milestone", "a locked heroic envoy boss points at /milestone");

$boardText = EventScheduleService::formatRows(EventScheduleService::buildEvents([]));
check(str_contains($boardText, "EVENT SCHEDULE") && str_contains($boardText, "Envoy Drop") && str_contains($boardText, "check /envoy time") && str_contains($boardText, "no timer"), "schedule text renders the board with honest unknown labels");

// --- NPC chatter + spawn liveliness (2026-12-11) -------------------------
require_once __DIR__ . '/../src/NPC/NpcChatterService.php';

use Network\Core\NPC\NpcChatterService;

$chatter = new NpcChatterService();
check(count(NpcChatterService::roles()) === 5, "NPC chatter covers five roles (Tinkerer, Enchanter, Shopkeeper, Ragkii, Scout)");
check(NpcChatterService::totalLines() === 30, "NPC chatter holds 30 lines (6 per role)");
check(count($chatter->chatterForRole("tinkerer")) === 6 && count($chatter->chatterForRole("enchanter")) === 6, "Tinkerer and Enchanter each have 6 lines");
check(count($chatter->chatterForRole("shopkeeper")) === 6 && count($chatter->chatterForRole("sweeper")) === 6, "Shopkeeper and Ragkii each have 6 lines");
check(count($chatter->chatterForRole("scout")) === 6, "Scout greeter has 6 lines");
check($chatter->lineForRole("tinkerer", 0) === $chatter->lineForRole("tinkerer", 0), "chatter rotation is deterministic for the same seed");
check($chatter->lineForRole("tinkerer", 0) !== $chatter->lineForRole("tinkerer", 1), "chatter rotation advances with the seed");
check($chatter->lineForRole("tinkerer", 6) === $chatter->lineForRole("tinkerer", 0), "chatter rotation wraps around after the last line");
check($chatter->lineForRole("tinkerer", -1) === $chatter->lineForRole("tinkerer", 1), "negative chatter seeds rotate from the same list");
check($chatter->lineForRole("no_such_role", 0) === $chatter->lineForRole("scout", 0), "unknown chatter roles fall back to the Scout greeter");
check(str_contains($chatter->lineForRole("tinkerer", 0), "Secret Dust"), "Tinkerer chatter mentions Secret Dust");
check(str_contains($chatter->lineForRole("shopkeeper", 1), "/sell hand"), "Shopkeeper chatter points players at /sell hand");
check(str_contains($chatter->lineForRole("scout", 0), "/kit starter"), "Scout greeter points new players at /kit starter");
check(str_contains($chatter->lineForRole("scout", 3), "30 minutes"), "Scout greeter advertises the 30-minute Envoy cycle");
check(str_contains($chatter->lineForRole("sweeper", 3), "drop shaft"), "Ragkii directs players to the Warzone drop shaft");
$firstNext = $chatter->nextLine("enchanter");
$secondNext = $chatter->nextLine("enchanter");
check($firstNext !== $secondNext && $firstNext === $chatter->lineForRole("enchanter", 0), "nextLine rotates per role from the first line");
for($i = 0; $i < 4; ++$i){ $chatter->nextLine("enchanter"); }
check($chatter->nextLine("enchanter") === $chatter->lineForRole("enchanter", 0), "nextLine wraps back to the first line after a full rotation");
check($chatter->generalTip(0) === $chatter->generalTip(0) && $chatter->generalTip(6) === $chatter->generalTip(0), "general tips are deterministic and wrap around");
check(str_contains($chatter->generalTip(0), "/kit starter"), "general tips include the starter kit");

// --- First-join onboarding + daily rewards (2026-12-11) ------------------
require_once __DIR__ . '/../src/Storage/JsonFileStore.php';
require_once __DIR__ . '/../src/Player/OnboardingService.php';
require_once __DIR__ . '/../src/Player/DailyRewardService.php';
require_once __DIR__ . '/stubs/PocketMinePlayerStub.php';

$onboardingFile = sys_get_temp_dir() . "/originalnetwork-onboarding-test-" . getmypid() . ".json";
@unlink($onboardingFile);
$onboardingGrants = [];
$onboarding = new \Network\Core\Player\OnboardingService(
    $onboardingFile,
    static function(string $uuid, int $amount, string $reason) use (&$onboardingGrants) : bool{ $onboardingGrants[] = ["kind" => "money", "amount" => $amount]; return true; },
    static function(string $uuid, int $amount) use (&$onboardingGrants) : int{ $onboardingGrants[] = ["kind" => "tokens", "amount" => $amount]; return $amount; },
);
check($onboarding->getStep("uuid-new") === 0 && !$onboarding->isComplete("uuid-new"), "new players start onboarding at step 0");
check(str_contains($onboarding->nextInstruction("uuid-new"), "/kit starter"), "step 0 points new players at /kit starter");
check(\Network\Core\Player\OnboardingService::rewardForStep(0) === ["money" => 1000, "xp" => 0, "tokens" => 0], "welcome step pays $1,000 (plugin default)");
check(\Network\Core\Player\OnboardingService::rewardForStep(6) === ["money" => 1000, "xp" => 10, "tokens" => 3], "raid step pays $1,000 + 10 XP + 3 tokens (plugin default)");
check(\Network\Core\Player\OnboardingService::rewardForStep(99) === ["money" => 0, "xp" => 0, "tokens" => 0], "unknown onboarding steps pay nothing");
check($onboarding->advance("uuid-a", 1) === false, "onboarding steps cannot be skipped");
check($onboarding->advance("uuid-a", 0) === true && $onboarding->getStep("uuid-a") === 1, "welcome step advances to step 1");
check($onboardingGrants === [["kind" => "money", "amount" => 1000]], "welcome step grants its $1,000 via EconomyService credit");
check($onboarding->advance("uuid-a", 0) === false, "a completed onboarding step cannot be replayed");
$onboarding->advance("uuid-a", 1);
$onboarding->advance("uuid-a", 2);
check($onboarding->getStep("uuid-a") === 3, "faction + claim steps advance to the grind step");
for($i = 0; $i < 9; ++$i){
    check(!$onboarding->recordGrind("uuid-a"), "9 grind actions do not finish the grind step");
}
check($onboarding->recordKill("uuid-a") && $onboarding->getStep("uuid-a") === 4, "the 10th mine/kill completes the grind step");
$earnPlayer = "uuid-earn";
$onboarding->advance($earnPlayer, 0);
$onboarding->advance($earnPlayer, 1);
$onboarding->advance($earnPlayer, 2);
check(!$onboarding->recordEarn($earnPlayer, 499), "$499 earned does not finish the grind step");
check($onboarding->recordEarn($earnPlayer, 1) && $onboarding->getStep($earnPlayer) === 4, "$500 earned completes the grind step instead of grinding");
$progressPlayer = "uuid-progress";
$onboarding->advance($progressPlayer, 0);
$onboarding->advance($progressPlayer, 1);
$onboarding->advance($progressPlayer, 2);
$onboarding->recordGrind($progressPlayer, 4);
$onboarding->recordEarn($progressPlayer, 120);
$progress = $onboarding->progress($progressPlayer);
check($progress["step"] === 3 && $progress["grind"] === 4 && $progress["grind_target"] === 10 && $progress["earned"] === 120 && $progress["earn_target"] === 500 && !$progress["complete"], "onboarding progress reports grind and earn counts");
$fullPlayer = "uuid-full";
check(!$onboarding->recordFactionJoined($fullPlayer), "faction hook waits until the welcome step is done");
$onboarding->advance($fullPlayer, 0);
check($onboarding->recordFactionJoined($fullPlayer) && $onboarding->recordLandClaimed($fullPlayer), "faction + claim hooks advance their steps");
for($i = 0; $i < 10; ++$i){ $onboarding->recordGrind($fullPlayer); }
check($onboarding->recordGearUp($fullPlayer) && $onboarding->recordFight($fullPlayer) && $onboarding->recordRaid($fullPlayer), "gear, fight and raid hooks advance their steps");
check($onboarding->isComplete($fullPlayer) && $onboarding->getStep($fullPlayer) === \Network\Core\Player\OnboardingService::COMPLETE, "the full journey ends complete at step 7");
$reloadedOnboarding = new \Network\Core\Player\OnboardingService($onboardingFile);
check($reloadedOnboarding->getStep($fullPlayer) === \Network\Core\Player\OnboardingService::COMPLETE, "onboarding progress survives a reload");
$reloadedOnboarding->reset($fullPlayer);
check($reloadedOnboarding->getStep($fullPlayer) === 0 && !$reloadedOnboarding->isComplete($fullPlayer), "reset restarts onboarding at step 0");
$reloadedOnboarding->markWelcomeGranted($fullPlayer);
check($reloadedOnboarding->getStep($fullPlayer) === 1, "markWelcomeGranted moves a first-join player to step 1 without paying the bonus again");
$reloadedOnboarding->markWelcomeGranted($fullPlayer);
check($reloadedOnboarding->getStep($fullPlayer) === 1, "markWelcomeGranted is a no-op once the player is past step 0");
$livePlayer = new \pocketmine\player\Player("uuid-live", "Livey");
check($onboarding->claimWelcome($livePlayer) && $onboarding->getStep("uuid-live") === 1, "claimWelcome completes step 0 for a joining player");
check(str_contains(implode(" ", $livePlayer->messages), '$1,000') && str_contains(implode(" ", $livePlayer->messages), "/kit starter"), "welcome message names the $1,000 bonus and /kit starter");
check(!$onboarding->claimWelcome($livePlayer), "the welcome bonus cannot be claimed twice");
check($onboarding->completeStep($livePlayer, 1) && $livePlayer->xpLevels === 1, "completing the faction step grants its 1 XP level");
check($livePlayer->titles !== [] && str_contains($livePlayer->titles[0]["title"], "STEP COMPLETE"), "step completion sends a title");
check($livePlayer->getWorld()->sounds !== [] && str_contains($livePlayer->getWorld()->sounds[0]["sound"], "XpLevelUpSound"), "step completion plays the level-up sound");
@unlink($onboardingFile);

$dailyFile = sys_get_temp_dir() . "/originalnetwork-daily-test-" . getmypid() . ".json";
@unlink($dailyFile);
$dailyClock = (int) gmmktime(12, 0, 0, 12, 11, 2026);
$dailyGrants = [];
$dailyKeys = [];
$daily = new \Network\Core\Player\DailyRewardService(
    $dailyFile,
    static function(string $uuid, int $amount, string $reason) use (&$dailyGrants) : bool{ $dailyGrants[] = ["kind" => "money", "amount" => $amount]; return true; },
    static function(string $uuid, int $amount) use (&$dailyGrants) : int{ $dailyGrants[] = ["kind" => "tokens", "amount" => $amount]; return $amount; },
    static function(\pocketmine\player\Player $player, string $crateId) use (&$dailyKeys) : bool{ $dailyKeys[] = $crateId; return true; },
    static function() use (&$dailyClock) : int{ return $dailyClock; },
);
check(\Network\Core\Player\DailyRewardService::rewardForStreak(1) === ["money" => 500, "tokens" => 0, "crate_key" => null], "day 1 daily reward is $500 (plugin default)");
check(\Network\Core\Player\DailyRewardService::rewardForStreak(3) === ["money" => 1000, "tokens" => 1, "crate_key" => null], "day 3 daily reward is $1,000 + 1 Quest Token (plugin default)");
check(\Network\Core\Player\DailyRewardService::rewardForStreak(5) === ["money" => 1500, "tokens" => 2, "crate_key" => "cosmic"], "day 5 daily reward is $1,500 + 2 tokens + 1 Cosmic Key (plugin default)");
check(\Network\Core\Player\DailyRewardService::rewardForStreak(30) === \Network\Core\Player\DailyRewardService::rewardForStreak(5), "day 5+ repeats the day-5 daily reward");
check(\Network\Core\Player\DailyRewardService::isYesterday("2026-12-10", "2026-12-11") && !\Network\Core\Player\DailyRewardService::isYesterday("2026-12-09", "2026-12-11") && \Network\Core\Player\DailyRewardService::isYesterday("2026-12-31", "2027-01-01"), "yesterday detection is calendar based across the year boundary");
check(\Network\Core\Player\DailyRewardService::secondsUntilNextClaim($dailyClock) === 43200, "noon UTC leaves 12h until the next daily claim");
check(\Network\Core\Player\DailyRewardService::formatRemaining(2 * 86400 + 4 * 3600 + 12 * 60) === "2d 4h 12m" && \Network\Core\Player\DailyRewardService::formatRemaining(0) === "now", "remaining time formats as days hours minutes");
check($daily->streak("uuid-new") === 0 && $daily->canClaim("uuid-new") && $daily->lastClaimDate("uuid-new") === null && $daily->nextClaimIn("uuid-new") === 0, "new players have no streak and can claim immediately");
$dailyPlayer = new \pocketmine\player\Player("uuid-daily", "Daily");
$firstClaim = $daily->claimDaily($dailyPlayer);
check($firstClaim === ["claimed" => true, "streak" => 1, "reward" => ["money" => 500, "tokens" => 0, "crate_key" => null]], "first daily claim starts a 1-day streak at $500");
check($dailyGrants === [["kind" => "money", "amount" => 500]], "first daily claim credits $500 once");
check($daily->claimDaily($dailyPlayer)["claimed"] === false && count($dailyGrants) === 1, "the same day cannot be claimed twice");
check($daily->streak("uuid-daily") === 1 && !$daily->canClaim("uuid-daily") && $daily->nextClaimIn("uuid-daily") === 43200, "after claiming, the next claim opens at UTC midnight");
$dailyClock += 86400;
$secondClaim = $daily->claimDaily($dailyPlayer);
check($secondClaim["claimed"] === true && $secondClaim["streak"] === 2 && $secondClaim["reward"]["money"] === 750, "claiming the next day extends the streak to 2 at $750");
$dailyClock += 2 * 86400;
$missedClaim = $daily->claimDaily($dailyPlayer);
check($missedClaim["claimed"] === true && $missedClaim["streak"] === 1 && $missedClaim["reward"]["money"] === 500, "missing a day resets the streak to 1");
file_put_contents($dailyFile, json_encode(["version" => 1, "players" => ["uuid-streak" => ["streak" => 4, "last_claim" => "2026-12-13"]]]));
$streakDaily = new \Network\Core\Player\DailyRewardService(
    $dailyFile,
    static function(string $uuid, int $amount, string $reason) use (&$dailyGrants) : bool{ $dailyGrants[] = ["kind" => "money", "amount" => $amount]; return true; },
    static function(string $uuid, int $amount) use (&$dailyGrants) : int{ $dailyGrants[] = ["kind" => "tokens", "amount" => $amount]; return $amount; },
    static function(\pocketmine\player\Player $player, string $crateId) use (&$dailyKeys) : bool{ $dailyKeys[] = $crateId; return true; },
    static function() use (&$dailyClock) : int{ return $dailyClock; },
);
check($streakDaily->streak("uuid-streak") === 4 && $streakDaily->canClaim("uuid-streak"), "a streak from yesterday stays alive");
$streakPlayer = new \pocketmine\player\Player("uuid-streak", "Streaky");
$dayFive = $streakDaily->claimDaily($streakPlayer);
check($dayFive["claimed"] === true && $dayFive["streak"] === 5 && $dayFive["reward"]["crate_key"] === "cosmic" && $dailyKeys === ["cosmic"], "day 5 of the streak grants a Cosmic Key via CrateService");
$summaryReady = \Network\Core\Player\DailyRewardService::dailySummaryLine(2, true, 1, 3, true, 600);
check(str_contains($summaryReady, "Daily reward ready") && str_contains($summaryReady, "$1,000") && str_contains($summaryReady, "day 3 streak") && str_contains($summaryReady, "Daily quests: 1/3 unclaimed") && str_contains($summaryReady, "KOTH is LIVE"), "today line advertises the reward, quests and live KOTH");
$summaryClaimed = \Network\Core\Player\DailyRewardService::dailySummaryLine(5, false, 0, 3, false, null, 3600);
check(str_contains($summaryClaimed, "Daily reward claimed") && str_contains($summaryClaimed, "5-day streak") && str_contains($summaryClaimed, "Next KOTH in 1h"), "today line after claiming shows the streak and the next KOTH");
@unlink($dailyFile);
// --- Dead-end sweep: duel spectate slots, homes, emotes (2026-12-11) -----
require_once __DIR__ . '/../src/Player/EmoteService.php';
require_once __DIR__ . '/../src/Player/HomeService.php';

$allocator = new PracticeArenaAllocator();
$slotA = $allocator->allocate("match-spectate-a");
check($allocator->slotFor("match-spectate-a") === $slotA, "allocator returns the slot allocated to a match (duel spectate target)");
check($allocator->slotFor("match-missing") === null, "allocator returns null for a match with no slot");
$allocator->release("match-spectate-a");
check($allocator->slotFor("match-spectate-a") === null, "allocator forgets a released match slot");

check(count(\Network\Core\Player\EmoteService::all()) === 50, "emote catalogue holds 50 emotes");
check(count(\Network\Core\Player\EmoteService::unlocked(5)) === 5 && count(\Network\Core\Player\EmoteService::unlocked(50)) === 50, "rank emote limits unlock the first N emotes");
check(\Network\Core\Player\EmoteService::isUnlocked("wave", 5) && !\Network\Core\Player\EmoteService::isUnlocked("peek", 5), "early emotes unlock at Trainee, the last one needs Interstellar");
check(\Network\Core\Player\EmoteService::format("wave", "Shaakir") === "* Shaakir waves hello.", "emote formats as a third-person chat line");
check(\Network\Core\Player\EmoteService::format("nope", "Shaakir") === null, "unknown emote formats to null");
check(\Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::TRAINEE)["emotes"] === 5 && \Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::INTERSTELLAR)["emotes"] === 50, "rank emote limits run 5 (Trainee) to 50 (Interstellar)");

check(\Network\Core\Player\HomeService::normalizeName("Base-1") === "base-1", "home names normalise to lowercase");
check(\Network\Core\Player\HomeService::normalizeName("My Base") === null && \Network\Core\Player\HomeService::normalizeName("") === null && \Network\Core\Player\HomeService::normalizeName("a-very-long-home-name") === null, "home names reject spaces, empties and >16 chars");
check(\Network\Core\Player\HomeService::canAdd([], 3) && !\Network\Core\Player\HomeService::canAdd(["a" => [], "b" => [], "c" => []], 3), "home limit blocks a fourth home at the Trainee limit of 3");
check(\Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::TRAINEE)["homes"] === 3 && \Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::INTERSTELLAR)["homes"] === 15, "rank home limits run 3 (Trainee) to 15 (Interstellar)");
check(\Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::TRAINEE)["pv"] === 1 && \Network\Core\Player\RankService::rankLimits(\Network\Core\Player\RankService::INTERSTELLAR)["pv"] === 18, "rank vault limits run 1 (Trainee) to 18 (Interstellar)");

// --- Area 3 (2026-12-11): End portal, End spawner, heroic envoy, /smite, /filter, /fix, Black Market AH ---
require_once __DIR__ . '/../src/World/EndPortalRules.php';
require_once __DIR__ . '/../src/World/EndMobSpawnerService.php';
require_once __DIR__ . '/../src/Factions/FactionCampaignService.php';
require_once __DIR__ . '/../src/Player/FilterService.php';
require_once __DIR__ . '/../src/Player/FixRules.php';
require_once __DIR__ . '/../src/Economy/BlackMarketAuction.php';

$portalBounds = \Network\Core\World\EndPortalRules::columnBounds(10, 64, 20);
check($portalBounds === ["min" => [10, 65, 20], "max" => [10, 67, 20]], "portal column bounds are 1 wide and 3 high above the base");
check(\Network\Core\World\EndPortalRules::containsBlock($portalBounds, 10, 66, 20) && \Network\Core\World\EndPortalRules::containsBlock($portalBounds, 10, 65, 20) && \Network\Core\World\EndPortalRules::containsBlock($portalBounds, 10, 67, 20), "portal contains every block of its column");
check(!\Network\Core\World\EndPortalRules::containsBlock($portalBounds, 10, 64, 20) && !\Network\Core\World\EndPortalRules::containsBlock($portalBounds, 11, 66, 20) && !\Network\Core\World\EndPortalRules::containsBlock($portalBounds, 10, 68, 20), "portal excludes the floor, the next column and the block above");
check(!\Network\Core\World\EndPortalRules::containsBlock([], 10, 66, 20), "missing portal bounds never match");

check(count(\Network\Core\World\EndMobSpawnerService::mobTypeIds()) === 3, "End spawner has three mob types");
check(in_array(\Network\Core\World\EndMobSpawnerService::pickMobType(), \Network\Core\World\EndMobSpawnerService::mobTypeIds(), true), "End spawner pick returns a known mob type");
check(\Network\Core\World\EndMobSpawnerService::MOB_TYPES["end_stalker"]["hp"] === 20.0 && \Network\Core\World\EndMobSpawnerService::MOB_TYPES["end_brute"]["hp"] === 40.0, "End mob table has Stalker 20 HP and Brute 40 HP");
check(\Network\Core\World\EndMobSpawnerService::MAX_ALIVE === 8 && \Network\Core\World\EndMobSpawnerService::SPAWN_INTERVAL_TICKS === 200, "End spawner caps at 8 alive with a 10-second spawn interval");

check(\Network\Core\Factions\FactionCampaignService::envoyChestCount(0) === 15 && \Network\Core\Factions\FactionCampaignService::envoyChestCount(1) === 18 && \Network\Core\Factions\FactionCampaignService::envoyChestCount(5) === 30 && \Network\Core\Factions\FactionCampaignService::envoyChestCount(100) === 30, "envoy chest count scales 15-30 with warzone population (heroic wave reuses it)");

check(!CreeperEggRules::breaksBlock(1, 1, 2, 3) && !CreeperEggRules::breaksBlock(2, 1, 2, 3) && !CreeperEggRules::breaksBlock(3, 1, 2, 3) && CreeperEggRules::breaksBlock(4, 1, 2, 3), "creeper egg blast spares obsidian, enchanting tables and bedrock but breaks ordinary blocks");
check(CreeperEggRules::radius(true) === 6 && CreeperEggRules::radius(false) === 4, "creeper egg radius is 4, 6 when charged by /smite (wiki)");

$filterDir = sys_get_temp_dir() . "/originalnetwork-filter-test-" . getmypid();
@mkdir($filterDir, 0777, true);
$filter = new \Network\Core\Player\FilterService($filterDir);
$testUuid = "00000000-0000-0000-0000-000000000001";
check($filter->isEnabled($testUuid) && $filter->blockedTypeIds($testUuid) === [] && $filter->activeConfig($testUuid) === "default", "fresh filter is on with an empty default config");
check($filter->toggleType($testUuid, 4) === true && $filter->isBlocked($testUuid, 4) && !$filter->isBlocked($testUuid, 5), "toggling a type blocks it and leaves others alone");
check($filter->toggleType($testUuid, 4) === false && !$filter->isBlocked($testUuid, 4), "toggling a blocked type unblocks it again");
$filter->addType($testUuid, 7);
$filter->setEnabled($testUuid, false);
check(!$filter->isBlocked($testUuid, 7), "master switch off disables blocking without losing the list");
$filter->setEnabled($testUuid, true);
check($filter->isBlocked($testUuid, 7), "master switch back on restores blocking");
check($filter->createConfig($testUuid, "grinding") && $filter->useConfig($testUuid, "grinding") && $filter->activeConfig($testUuid) === "grinding" && $filter->blockedTypeIds($testUuid) === [], "named configs are created empty and switchable");
check(!$filter->createConfig($testUuid, "grinding") && !$filter->useConfig($testUuid, "missing"), "duplicate configs and unknown configs are rejected");
$filter->addType($testUuid, 9);
$filter->clearActiveConfig($testUuid);
check($filter->blockedTypeIds($testUuid) === [] && $filter->useConfig($testUuid, "default") && $filter->isBlocked($testUuid, 7), "clearing one config leaves the other config's list intact");
$filterReloaded = new \Network\Core\Player\FilterService($filterDir);
check($filterReloaded->isBlocked($testUuid, 7) && $filterReloaded->configNames($testUuid) === ["default", "grinding"], "filter state persists across reloads");
@unlink($filterDir . "/item_filters.json");
@rmdir($filterDir);

check(\Network\Core\Player\FixRules::costFor(0, 1561) === 50 && \Network\Core\Player\FixRules::costFor(1561, 1561) === 2000, "/fix costs $50 undamaged to $2,000 fully broken (plugin default)");
check(\Network\Core\Player\FixRules::costFor(780, 1560) === 1025, "/fix price scales linearly with damage (half damage is $1,025)");
check(\Network\Core\Player\FixRules::cooldownSeconds(false) === 60 && \Network\Core\Player\FixRules::cooldownSeconds(true) === 300, "/fix cooldown is 60s, /fix all is 5 minutes (wiki)");
check(\Network\Core\Player\FixRules::cooldownRemaining(1000, false, 1030) === 30 && \Network\Core\Player\FixRules::cooldownRemaining(1000, false, 1060) === 0, "repair cooldown counts down to zero");

check(\Network\Core\Economy\BlackMarketAuction::STARTING_BID === 100000 && \Network\Core\Economy\BlackMarketAuction::INTERVAL_SECONDS === 1800 && \Network\Core\Economy\BlackMarketAuction::DURATION_SECONDS === 300, "Black Market starts at $100,000, new items every 30 minutes, 5-minute auctions (wiki)");
check(\Network\Core\Economy\BlackMarketAuction::bidIncrement(999999) === 100000 && \Network\Core\Economy\BlackMarketAuction::bidIncrement(1000000) === 500000 && \Network\Core\Economy\BlackMarketAuction::bidIncrement(9999999) === 500000, "BAH increment is $100k under $1m, $500k under $10m (wiki)");
check(\Network\Core\Economy\BlackMarketAuction::bidIncrement(10000000) === 1000000 && \Network\Core\Economy\BlackMarketAuction::bidIncrement(100000000) === 10000000 && \Network\Core\Economy\BlackMarketAuction::bidIncrement(500000000) === 100000000, "BAH increment rises to $1m, $10m and $100m at the wiki thresholds");
check(\Network\Core\Economy\BlackMarketAuction::nextBid(100000) === 200000, "first BAH bid is $200,000 (starting bid plus increment)");
check(\Network\Core\Economy\BlackMarketAuction::itemCountForMilestones(false, false) === 1 && \Network\Core\Economy\BlackMarketAuction::itemCountForMilestones(true, false) === 2 && \Network\Core\Economy\BlackMarketAuction::itemCountForMilestones(false, true) === 3, "BAH lists 1-3 items by milestone (wiki)");
$bah = new \Network\Core\Economy\BlackMarketAuction(1000);
check($bah->isDue(1000) && $bah->getNextStartAt() === 1000, "BAH batch is due at construction time");
$bahIds = $bah->startBatch([["id" => "diamond"], ["id" => "voucher"]], 1000);
check(count($bahIds) === 2 && count($bah->auctions()) === 2 && $bah->getAuction($bahIds[0])["current_bid"] === 100000 && $bah->getAuction($bahIds[0])["ends_at"] === 1300, "BAH batch starts two auctions at $100,000 ending 5 minutes later");
check($bah->placeBid($bahIds[0], "uuid-a", "Alice", 1100) === 200000 && $bah->getAuction($bahIds[0])["bidder_name"] === "Alice", "BAH bid raises the price and records the bidder");
check($bah->placeBid($bahIds[0], "uuid-b", "Bob", 1290) === 300000 && $bah->getAuction($bahIds[0])["ends_at"] === 1315, "a bid in the last 15 seconds extends the auction by 15 seconds (anti-snipe)");
check($bah->placeBid($bahIds[0], "uuid-c", "Carol", 1315) === null, "BAH rejects bids after the auction ends");
$settled = $bah->settleDue(1400);
check(count($settled) === 2 && ($settled[$bahIds[0]]["bidder_name"] ?? null) === "Bob" && ($settled[$bahIds[1]]["bidder_uuid"] ?? null) === null, "settling pays the winner's auction and reports the no-bid auction as unsold");
check($bah->auctions() === [] && $bah->getNextStartAt() === 2800, "settled auctions leave the list and the next batch is due 30 minutes after the last");
$bahState = $bah->state();
$bahRestored = new \Network\Core\Economy\BlackMarketAuction(0);
$bahRestored->restore($bahState);
check($bahRestored->getNextStartAt() === 2800, "BAH state round-trips through persistence");

// --- Area 2 (2026-12-11): stronghold perks, titan Eos/Kronos, tier buffs, milestone gates ---
require_once __DIR__ . '/../src/Gear/CosmicBuffResolver.php';

check(\Network\Core\Gear\CosmicBuffResolver::enchanterCost(400, true) === 360 && \Network\Core\Gear\CosmicBuffResolver::enchanterCost(400, false) === 400 && \Network\Core\Gear\CosmicBuffResolver::enchanterCost(0, true) === 0, "Infernal -10% enchanter discount changes the XP cost (400 -> 360)");
check(\Network\Core\Gear\CosmicBuffResolver::ahFee(100000, 0.05, false) === 5000 && \Network\Core\Gear\CosmicBuffResolver::ahFee(100000, 0.05, true) === 0, "Infernal owners pay no /ah tax; others pay the 5% fee");
check(\Network\Core\Gear\CosmicBuffResolver::sellUnitPrice(100, 1.05, false, false) === 105 && \Network\Core\Gear\CosmicBuffResolver::sellUnitPrice(100, 1.05, true, false) === 115 && \Network\Core\Gear\CosmicBuffResolver::sellUnitPrice(100, 1.05, false, true) === 110 && \Network\Core\Gear\CosmicBuffResolver::sellUnitPrice(100, 1.05, true, true) === 121, "Frozen +10% sell boost and Heroic +5% sell bonus stack on the wiki +5% /sell buff");
check(\Network\Core\Gear\CosmicBuffResolver::factionPoints(100, true) === 120 && \Network\Core\Gear\CosmicBuffResolver::factionPoints(100, false) === 100, "Frozen +20% faction point multiplier changes point gains (100 -> 120)");
check(\Network\Core\Gear\CosmicBuffResolver::miningXp(10, 1.5, 2.0, 1.0) === 30 && \Network\Core\Gear\CosmicBuffResolver::miningXp(10, 1.0, 1.0, 1.25) === 13, "outpost XP x rank mcMMO x mask multipliers change mining XP drops");
check(\Network\Core\Gear\CosmicBuffResolver::mcmmoXp(100, 2.0, 1.5) === 300 && \Network\Core\Gear\CosmicBuffResolver::mcmmoXp(100, 1.0, 1.0) === 100, "rank x outpost mcMMO multipliers change mcMMO XP grants");
check(abs(\Network\Core\Gear\CosmicBuffResolver::combatDamageMultiplier(true, true, null, false) - 1.15) < 0.001 && abs(\Network\Core\Gear\CosmicBuffResolver::combatDamageMultiplier(false, true, ["heroic_armor_damage_percent" => 10], false) - 1.10) < 0.001 && abs(\Network\Core\Gear\CosmicBuffResolver::combatDamageMultiplier(true, true, ["heroic_armor_damage_percent" => 10], false) - 1.265) < 0.001, "Infernal +15% and Trainee outpost +10% damage vs heroic armour compose");
check(abs(\Network\Core\Gear\CosmicBuffResolver::combatDamageMultiplier(false, false, ["soul_enchant_damage_percent" => 10], true) - 1.10) < 0.001 && abs(\Network\Core\Gear\CosmicBuffResolver::combatDamageMultiplier(true, false, null, false) - 1.0) < 0.001, "Hero outpost +10% Soul Enchant damage applies only with a soul enchant; no perk means no change");
check(\Network\Core\Gear\CosmicBuffResolver::eosSplit(10.0, 10, 2) === [8.0, 1.0] && \Network\Core\Gear\CosmicBuffResolver::eosSplit(10.0, 10, 0) === [10.0, 0.0] && \Network\Core\Gear\CosmicBuffResolver::eosSplit(10.0, 1, 1) === [9.8, 0.2], "Eos diverts a share of damage dealt into healing for nearby allies");
check(\Network\Core\Gear\CosmicBuffResolver::monopolyNegated(true, 0.10) && !\Network\Core\Gear\CosmicBuffResolver::monopolyNegated(true, 0.50) && !\Network\Core\Gear\CosmicBuffResolver::monopolyNegated(false, 0.10), "Abyssal negates Monopoly 33% of the time, only for Abyssal owners");
check(\Network\Core\Gear\CosmicBuffResolver::outpostMonsterDamage(true) === 16.0 && \Network\Core\Gear\CosmicBuffResolver::outpostMonsterDamage(false) === null, "outpost monsters deal the wiki 16 HP damage");
check(isset(\Network\Core\Factions\StrongholdDefinitions::perks("infernal")["infernal_enchanter_discount"]) && isset(\Network\Core\Factions\StrongholdDefinitions::perks("frozen")["frozen_point_multiplier"]) && isset(\Network\Core\Factions\StrongholdDefinitions::perks("abyssal")["abyssal_negate_set_bonuses"]), "stronghold perk ids wired by the listeners still exist in the definitions");

$titanRage = new CosmicTitanState();
check($titanRage->rageStacks("rage-1") === 0 && $titanRage->gainRage("rage-1") === 1 && $titanRage->gainRage("rage-1") === 2 && $titanRage->gainRage("rage-1") === 3, "Kronos builds one Rage stack per landed hit");
check(abs($titanRage->rageMultiplier("rage-1") - 1.06) < 0.001 && abs(CosmicTitanAttributeCatalog::rageMultiplier(10) - 1.20) < 0.001 && abs(CosmicTitanAttributeCatalog::rageMultiplier(0) - 1.0) < 0.001, "each Rage stack adds 2% damage, capped at +20% (10 stacks)");
check($titanRage->applyDamageTakenToRage("rage-1", 5) === 1, "Kronos keeps half its Rage stacks on damage taken at level 5 (3 -> 1)");
for($i = 0; $i < 12; ++$i){ $titanRage->gainRage("rage-2"); }
check($titanRage->rageStacks("rage-2") === 10, "Rage stacks cap at 10");
check($titanRage->applyDamageTakenToRage("rage-2", 10) === 9, "Kronos keeps 90% of Rage stacks on damage taken at level 10 (10 -> 9)");
check($titanRage->applyDamageTakenToRage("rage-2", null) === 0 && $titanRage->rageStacks("rage-2") === 0, "Rage stacks clear entirely when damage is taken without a Kronos sword");

check(RankService::mcmmoMultiplier(RankService::TRAINEE) === 1.0 && RankService::mcmmoMultiplier(RankService::TIER_1) === 1.0 && RankService::mcmmoMultiplier(RankService::TIER_2) === 2.0 && RankService::mcmmoMultiplier(RankService::TIER_4) === 2.0 && RankService::mcmmoMultiplier(RankService::TIER_5) === 3.0 && RankService::mcmmoMultiplier(RankService::HEROIC) === 4.0 && RankService::mcmmoMultiplier(RankService::INTERSTELLAR) === 4.0, "wiki rank mcMMO multipliers: 2.0x at Tier 2, 3.0x at Tier 5, 4.0x at Heroic/Interstellar");
check(RankService::sellMultiplier(RankService::HEROIC) === 1.05 && RankService::sellMultiplier(RankService::TIER_5) === 1.0, "Heroic+ gets +5% /sell, lower ranks do not");
check(RankService::spawnerXpMultiplier(RankService::HEROIC) === 1.25 && RankService::spawnerXpMultiplier(RankService::TIER_5) === 1.0, "Heroic+ gets +25% XP from spawner mobs");
check(RankService::bookSuccessBonus(RankService::INTERSTELLAR) === 0.10 && RankService::bookSuccessBonus(RankService::HEROIC) === 0.0, "Interstellar gets +10% book apply success");
check(RankService::bookKeepChance(RankService::HEROIC) === 0.10 && RankService::bookKeepChance(RankService::TIER_5) === 0.0 && RankService::bookDestroySaveChance(RankService::HEROIC) === 0.10, "Heroic+ has a 10% chance to keep the book and to save the item from destruction");
check(RankService::deathbanSeconds(RankService::HEROIC) === 300 && RankService::deathbanSeconds(RankService::TRAINEE) === 480, "outpost deathban is 5 minutes for Heroic+, 8 minutes otherwise");

$ms2File = sys_get_temp_dir() . "/originalnetwork-milestones-area2-" . getmypid() . ".json";
@unlink($ms2File);
$ms2Start = 1700000000;
$ms2 = new \Network\Core\World\MilestoneService($ms2File, $ms2Start);
$day = static fn(int $d) => $ms2Start + $d * 86400;
check($ms2->getMaxMasks($day(0)) === 1 && $ms2->getMaxMasks($day(3)) === 2 && $ms2->getMaxMasks($day(5)) === 3 && $ms2->getMaxMasks($day(7)) === 4 && $ms2->getMaxMasks($day(10)) === 5, "mask limit grows with milestones: 1, 2, 3, 4, 5 at days 0/3/5/7/10");
check($ms2->getBahListingMultiplier($day(0)) === 0 && $ms2->getBahListingMultiplier($day(7)) === 1 && $ms2->getBahListingMultiplier($day(14)) === 2 && $ms2->getBahListingMultiplier($day(21)) === 3, "/bah multiplier is 0 before day 7, then 1x/2x/3x at days 7/14/21");
check($ms2->isKitTypeUnlocked("g", $day(0)) && !$ms2->isKitTypeUnlocked("v", $day(0)) && $ms2->isKitTypeUnlocked("v", $day(3)) && !$ms2->isKitTypeUnlocked("m", $day(3)) && $ms2->isKitTypeUnlocked("m", $day(7)) && !$ms2->isKitTypeUnlocked("c", $day(7)) && $ms2->isKitTypeUnlocked("c", $day(10)), "kit types unlock by milestone: G day 0, V day 3, M day 7, C day 10");
check($ms2->getEnchantLimit($day(0)) === 7 && $ms2->getEnchantLimit($day(6)) === 13 && $ms2->getEnchantLimit($day(7)) === 15 && $ms2->getEnchantLimit($day(8)) === PHP_INT_MAX, "enchant limit grows 7 to 13, 15 at day 7, unlimited from day 8");
check(str_contains($ms2->unlockMessage("bah_1x", $day(0)), "day 7") && str_contains($ms2->unlockMessage("vkits", $day(0)), "day 3"), "locked-milestone messages name the unlock day");
@unlink($ms2File);


// --- Solo journey / rival ladder / solo dungeon (2026-12-11) -------------
require_once __DIR__ . '/../src/Player/SoloJourneyService.php';
require_once __DIR__ . '/../src/Player/SoloDungeonService.php';
require_once __DIR__ . '/../src/Factions/RivalLadderService.php';

use Network\Core\Player\SoloJourneyService;
use Network\Core\Player\SoloDungeonService;
use Network\Core\Factions\RivalLadderService;

$soloFile = sys_get_temp_dir() . "/originalnetwork-solo-test-" . getmypid() . ".json";
@unlink($soloFile);
$soloGrants = [];
$solo = new SoloJourneyService(
    $soloFile,
    static function(string $uuid, int $amount, string $reason) use (&$soloGrants) : bool{ $soloGrants[] = ["kind" => "money", "uuid" => $uuid, "amount" => $amount]; return true; },
    static function(string $uuid, int $amount) use (&$soloGrants) : int{ $soloGrants[] = ["kind" => "tokens", "uuid" => $uuid, "amount" => $amount]; return $amount; },
);
check($solo->getStage("uuid-solo") === 0 && $solo->nextInstruction("uuid-solo") !== "", "solo journey starts at stage 0 (First Blood) with an instruction");
check(SoloJourneyService::splitMoney(1000, 3) === [334, 333, 333], "party money split divides equally with the remainder to the leader");
check(SoloJourneyService::splitMoney(500, 1) === [500] && SoloJourneyService::splitMoney(0, 0) === [], "party money split handles solo and empty parties");
check(count(SoloJourneyService::assignSessionGoals("uuid-solo", "2026-12-11")) === 3 && SoloJourneyService::assignSessionGoals("uuid-solo", "2026-12-11") === SoloJourneyService::assignSessionGoals("uuid-solo", "2026-12-11"), "session goals assign 3 deterministic goals per player per day");
$solo->recordEvent("uuid-solo", SoloJourneyService::EVENT_KILL, 1);
check($solo->getStage("uuid-solo") === 1, "one kill completes First Blood and moves the journey to stage 1");
check($soloGrants[0] === ["kind" => "money", "uuid" => "uuid-solo", "amount" => 500], "stage reward pays the stage money to the solo player in full");
// Faction co-op: party progress is shared at full rate, money is split, tokens are not split.
$partyGrants = [];
$partyFile = sys_get_temp_dir() . "/originalnetwork-solo-party-test-" . getmypid() . ".json";
@unlink($partyFile);
$partySolo = new SoloJourneyService(
    $partyFile,
    static function(string $uuid, int $amount, string $reason) use (&$partyGrants) : bool{ $partyGrants[] = ["kind" => "money", "uuid" => $uuid, "amount" => $amount]; return true; },
    static function(string $uuid, int $amount) use (&$partyGrants) : int{ $partyGrants[] = ["kind" => "tokens", "uuid" => $uuid, "amount" => $amount]; return $amount; },
);
$partySolo->recordEvent("uuid-leader", SoloJourneyService::EVENT_KILL, 1, ["uuid-leader", "uuid-mate"]);
check($partySolo->getStage("uuid-leader") === 1 && $partySolo->getStage("uuid-mate") === 1, "a party member's kill advances BOTH members' journey stages (shared progress)");
$partyMoney = [];
foreach($partyGrants as $grant){ if($grant["kind"] === "money"){ $partyMoney[$grant["uuid"]] = ($partyMoney[$grant["uuid"]] ?? 0) + $grant["amount"]; } }
check(($partyMoney["uuid-leader"] ?? 0) === 250 && ($partyMoney["uuid-mate"] ?? 0) === 250, "stage money is split equally across the party (500 / 2)");
$partyTokens = array_filter($partyGrants, static fn(array $g) : bool => $g["kind"] === "tokens");
check(count($partyTokens) === 2, "tokens go to each party contributor in full (helping never costs your own reward)");
$partySolo->createParty("uuid-leader", ["uuid-mate"]);
check($partySolo->partyContaining("uuid-mate") === ["uuid-leader", "uuid-mate"], "partyContaining finds a member's party whoever leads it");
// Session goals: shared progress + claimable once, with the money split.
$goalId = array_key_first($partySolo->sessionGoals("uuid-leader"));
$goalDef = SoloJourneyService::SESSION_GOALS[$goalId];
$partySolo->recordEvent("uuid-mate", $goalDef["event"], $goalDef["target"], ["uuid-leader", "uuid-mate"]);
$goalsAfter = $partySolo->sessionGoals("uuid-leader");
check($goalsAfter[$goalId]["progress"] >= $goalDef["target"], "a party member's progress completes the leader's matching session goal");
$claimed = $partySolo->claimSessionGoal("uuid-leader", $goalId, ["uuid-leader", "uuid-mate"]);
check($claimed > 0 && $partySolo->claimSessionGoal("uuid-leader", $goalId) === 0, "a session goal pays once and cannot be claimed twice");
// Collections: 11 G-Sets, 7 trinkets, 36 masks; completing one pays tokens once.
check($partySolo->recordFound("uuid-leader", "gset", "phantom") && !$partySolo->recordFound("uuid-leader", "gset", "phantom"), "collection records a new find once and ignores duplicates");
$collection = $partySolo->collectionProgress("uuid-leader");
check($collection["gset"]["found"] === 1 && $collection["gset"]["total"] === 11 && $collection["mask"]["total"] === 36 && $collection["trinket"]["total"] === 7, "collections track 11 G-Sets, 36 masks and 7 trinkets");
// Bounties: streak threshold, expiry, no self-claim, no factionmate farming, single claim only.
check(SoloJourneyService::bountyForStreak(2) === 0 && SoloJourneyService::bountyForStreak(3) === 5000 && SoloJourneyService::bountyForStreak(5) === 7000, "bounties start at a 3-kill streak ($5,000) and grow $1,000 per extra kill");
$now = 1796000000;
$partySolo->placeStreakBounty("uuid-wanted", 4, $now);
check($partySolo->bountyOn("uuid-wanted", $now) !== null && $partySolo->bountyOn("uuid-wanted", $now + 3601) === null, "bounties live for one hour, then expire");
check($partySolo->claimBounty("uuid-wanted", "uuid-wanted", $now) === 0, "you cannot collect your own bounty");
check($partySolo->claimBounty("uuid-mate", "uuid-wanted", $now, true) === 0, "factionmates cannot farm each other's bounty");
check($partySolo->claimBounty("uuid-hunter", "uuid-wanted", $now) === 6000 && $partySolo->claimBounty("uuid-hunter2", "uuid-wanted", $now) === 0, "a bounty pays once, in full, and a second claim pays nothing");
check($partySolo->sweepExpiredBounties($now + 7200) === 0, "expired bounties sweep cleanly");
@unlink($soloFile);
@unlink($partyFile);

$ladderFile = sys_get_temp_dir() . "/originalnetwork-ladder-test-" . getmypid() . ".json";
@unlink($ladderFile);
$ladder = new RivalLadderService($ladderFile);
check($ladder->rungOf("uuid-ladder") === 0 && RivalLadderService::rungName(0) === "Scrap Crew" && RivalLadderService::rungName(9) === "Legends", "rival ladder starts at rung 0 (Scrap Crew) and tops out at Legends");
check($ladder->canChallenge("uuid-ladder", 1) && !$ladder->canChallenge("uuid-ladder", 2), "a player may challenge their rung or the next — never skip ahead");
check(RivalLadderService::scaleForParty(1) === ["hp" => 1.0, "dmg" => 1.0, "reward" => 1.0], "solo challenges are unscaled — playing alone is never punished");
$partyScale = RivalLadderService::scaleForParty(3);
check($partyScale["hp"] === 2.2 && $partyScale["dmg"] === 1.5 && $partyScale["reward"] === 1.7, "a 3-player party faces tougher rivals (HP x2.2, damage x1.5) for bigger rewards (x1.7)");
check(RivalLadderService::scaleForParty(10)["reward"] === 2.0, "party reward scaling caps at x2.0");
$win = $ladder->recordResult("uuid-ladder", 1, true);
check($win["rung"] === 1 && $win["money"] > 0 && $ladder->rungOf("uuid-ladder") === 1, "beating a rung promotes the player one rung and pays the rung reward");
$ladder->recordResult("uuid-ladder", 1, false);
$afterLosses = $ladder->recordResult("uuid-ladder", 1, false);
check($afterLosses["rung"] === 0 && $afterLosses["money"] === 0, "two consecutive losses demote the player one rung and pay nothing");
check($ladder->snapshot("uuid-ladder")["rung_name"] === "Scrap Crew", "ladder snapshot names the current rung for /solo rivals");
@unlink($ladderFile);

$dungeonFile = sys_get_temp_dir() . "/originalnetwork-dungeon-test-" . getmypid() . ".json";
@unlink($dungeonFile);
$dungeon = new SoloDungeonService($dungeonFile);
check(SoloDungeonService::enemiesForWave(1, 1) === 4 && SoloDungeonService::enemiesForWave(1, 3) === 8, "dungeon wave 1 spawns 4 enemies solo, 8 for a party of 3");
check(SoloDungeonService::hpForWave(10, 1) === 4.15 && SoloDungeonService::hpForWave(1, 3) === 1.6, "dungeon enemy HP scales with wave and party size");
check(SoloDungeonService::bonusForWave(5) === ["space_key"] && SoloDungeonService::bonusForWave(10) === ["cosmic_key", "godly_voucher", "gset_piece"] && SoloDungeonService::bonusForWave(3) === [], "dungeon pays a Space Key at wave 5 and Cosmic Key + Godly voucher + G-Set piece at wave 10");
$runId = $dungeon->startRun("uuid-dungeon", [], 1796000000);
check($runId !== null && $dungeon->startRun("uuid-dungeon", [], 1796000001) === null, "one dungeon run at a time per player");
check($dungeon->nextWave($runId) === 1, "a new run starts at wave 1");
$wave1 = $dungeon->completeWave($runId, 1796000010);
check($wave1 !== null && $wave1["wave"] === 1 && $wave1["money"] === 250 && $wave1["xp"] === 100 && $wave1["run_over"] === false, "clearing wave 1 pays $250 and 100 XP and the run continues");
for($w = 2; $w <= 10; ++$w){ $last = $dungeon->completeWave($runId, 1796000010 + $w); }
check($last !== null && $last["run_over"] === true && $last["bonuses"] === ["cosmic_key", "godly_voucher", "gset_piece"], "clearing wave 10 ends the run with the final bonuses");
check($dungeon->completeWave($runId, 1796000020) === null, "a finished run pays nothing more");
check($dungeon->cooldownRemaining("uuid-dungeon", 1796000020) > 0 && $dungeon->canStart("uuid-dungeon", 1796000020) === false, "a 30-minute cooldown follows a finished run");
$run2 = $dungeon->startRun("uuid-dungeon2", ["uuid-dungeon2", "uuid-mate2"], 1796000000);
$partyWave = $dungeon->completeWave($run2, 1796000010);
check($partyWave !== null && $partyWave["money"] === 338, "a party of 2 earns scaled wave money ($250 x 1.35, rounded)");
check($dungeon->failRun($run2, 1796000020) && $dungeon->activeRunFor("uuid-dungeon2") === null, "abandoning a run ends it and keeps rewards earned so far");
@unlink($dungeonFile);

// --- Scamming audit fixes + Inventory Pets catalogue (2026-12-11) ---------
require_once __DIR__ . '/../src/Economy/EscrowDeal.php';
require_once __DIR__ . '/../src/Economy/EscrowStore.php';
require_once __DIR__ . '/../src/Economy/EscrowService.php';
require_once __DIR__ . '/../src/Player/InventoryPetCatalog.php';
require_once __DIR__ . '/../src/Player/InventoryPetService.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantApplyOutcome.php';
require_once __DIR__ . '/../src/Enchantments/CosmicDragApply.php';
require_once __DIR__ . '/../src/Enchantments/CosmicOverloadRules.php';
require_once __DIR__ . '/../src/Enchantments/CringeRules.php';
require_once __DIR__ . '/../src/Enchantments/ExterminatorRules.php';
require_once __DIR__ . '/../src/Enchantments/RepairGuardRules.php';
require_once __DIR__ . '/../src/Enchantments/AntiSilenceRules.php';
require_once __DIR__ . '/../src/Enchantments/DestructionRules.php';
require_once __DIR__ . '/../src/Enchantments/ReflectiveBlockRules.php';
require_once __DIR__ . '/../src/Enchantments/HolyWhiteNegationRules.php';
require_once __DIR__ . '/../src/Enchantments/CosmicLoreRules.php';
require_once __DIR__ . '/../src/Player/NearRules.php';
require_once __DIR__ . '/../src/Factions/FactionShieldRules.php';
require_once __DIR__ . '/../src/Factions/FactionShieldService.php';
require_once __DIR__ . '/../src/Factions/CobbleGenRules.php';
require_once __DIR__ . '/../src/Factions/GenBucketRules.php';
require_once __DIR__ . '/../src/Factions/ChunkBusterRules.php';

use Network\Core\Economy\EscrowService;
use Network\Core\Enchantments\CosmicDragApply;
use Network\Core\Enchantments\CosmicEnchantApplyOutcome;
use Network\Core\Enchantments\CosmicOverloadRules;
use Network\Core\Enchantments\CringeRules;
use Network\Core\Enchantments\ExterminatorRules;
use Network\Core\Enchantments\RepairGuardRules;
use Network\Core\Enchantments\AntiSilenceRules;
use Network\Core\Enchantments\DestructionRules;
use Network\Core\Enchantments\ReflectiveBlockRules;
use Network\Core\Enchantments\HolyWhiteNegationRules;
use Network\Core\Enchantments\CosmicLoreRules;
use Network\Core\Player\NearRules;
use Network\Core\Player\InventoryPetCatalog;
use Network\Core\Player\InventoryPetService;

// Audit fix: opening a dispute marks ONLY the other party, never the
// disputer, and never an empty uuid (unaccepted public listing).
check(EscrowService::disputedPartyUuids("uuid-a", "uuid-b", "uuid-a") === ["uuid-b"], "a dispute by the creator marks only the counterparty");
check(EscrowService::disputedPartyUuids("uuid-a", "uuid-b", "uuid-b") === ["uuid-a"], "a dispute by the counterparty marks only the creator");
check(EscrowService::disputedPartyUuids("uuid-a", "", "uuid-a") === [], "a dispute on an unaccepted public listing marks nobody");
check(EscrowService::cancelledPartyUuids("uuid-a", "uuid-b") === ["uuid-a", "uuid-b"], "a cancellation marks both real parties");
check(EscrowService::cancelledPartyUuids("uuid-a", "") === ["uuid-a"], "a cancellation never records reputation for an empty counterparty uuid");
// Store-level defence in depth: recordReputation ignores empty uuids.
$escrowRepFile = sys_get_temp_dir() . "/originalnetwork-escrow-rep-test-" . getmypid() . ".json";
@unlink($escrowRepFile);
$escrowRepStore = new \Network\Core\Economy\EscrowStore($escrowRepFile);
$escrowRepStore->recordReputation("", "Nobody", "disputed");
check($escrowRepStore->reputationFor("") === ["completed" => 0, "cancelled" => 0, "disputed" => 0, "volume" => 0, "name" => ""], "the escrow store holds no reputation record for an empty uuid");
$escrowRepStore->recordReputation("uuid-a", "Alice", "completed", 50000);
check(\Network\Core\Economy\EscrowDeal::reputationScore($escrowRepStore->reputationFor("uuid-a")) >= 10, "one completed $50,000 deal reaches Trusted Trader (score >= 10)");
@unlink($escrowRepFile);

// Inventory Pets catalogue: all 36 wiki pets, categories, max levels.
check(InventoryPetCatalog::count() === 38, "the pet catalogue holds all 38 CosmicPE wiki inventory pets");
check(InventoryPetCatalog::get("aether_fairy")["max_level"] === 5 && InventoryPetCatalog::get("aether_fairy")["effect"]["percent"] === 5, "Aether Fairy is max level 5 with -5% incoming damage (wiki)");
check(InventoryPetCatalog::get("titan")["max_level"] === 5 && InventoryPetCatalog::get("blacksmith")["max_level"] === 10, "Titan is max level 5, Blacksmith max level 10 (wiki)");
check(count(InventoryPetCatalog::byCategory(InventoryPetCatalog::CATEGORY_COMBAT)) > 0 && count(InventoryPetCatalog::byCategory(InventoryPetCatalog::CATEGORY_DEFENSIVE)) > 0 && count(InventoryPetCatalog::byCategory(InventoryPetCatalog::CATEGORY_UTILITY)) > 0 && count(InventoryPetCatalog::byCategory(InventoryPetCatalog::CATEGORY_PROGRESSION)) > 0, "pets cover combat, defensive, utility and progression categories");
check(InventoryPetCatalog::xpForNextLevel(1) === 100 && InventoryPetCatalog::xpForNextLevel(5) === 500, "pet XP to level up is 100 x current level (plugin default)");
check(InventoryPetCatalog::cooldownFor("aether_fairy", 1) === 90 && InventoryPetCatalog::cooldownFor("aether_fairy", 5) === 70, "pet cooldown shrinks 5s per level, floor 30s (plugin default)");
check(InventoryPetCatalog::durationFor("aether_fairy", 1) === 30 && InventoryPetCatalog::durationFor("aether_fairy", 3) === 34, "timed pet effects grow 2s per level (plugin default)");
check(!InventoryPetCatalog::exists("not_a_pet"), "unknown pet ids do not exist in the catalogue");

// --- Inventory Pet service: levels, cooldowns, Rare Candy 24h rule --------
$petPath = sys_get_temp_dir() . "/on_pets_" . uniqid() . ".json";
$pets = new InventoryPetService($petPath);
check($pets->grantPet("player-1", "aether_fairy"), "a pet can be granted once");
check(!$pets->grantPet("player-1", "aether_fairy"), "the same pet cannot be granted twice");
check(!$pets->grantPet("player-1", "not_a_pet"), "an unknown pet cannot be granted");
check($pets->levelOf("player-1", "aether_fairy") === 1, "a new pet starts at level 1");
$use = $pets->usePet("player-1", "aether_fairy", 1000);
check($use["ok"] === true && $use["level"] === 1, "using a pet succeeds and grants XP");
check($pets->cooldownRemaining("player-1", "aether_fairy", 1000) > 0, "a used pet goes on cooldown");
check($pets->usePet("player-1", "aether_fairy", 1000)["ok"] === false, "a pet on cooldown cannot be used again (no double-XP exploit)");
check($pets->usePet("player-1", "titan", 1000)["ok"] === false, "a pet the player does not own cannot be used");
$candy = $pets->applyRareCandy("player-1", "aether_fairy", 2000);
check($candy["ok"] === true && $candy["level"] === 2, "a Rare Candy adds +1 level");
check($pets->applyRareCandy("player-1", "aether_fairy", 2001)["ok"] === false, "a second Rare Candy within 24 hours is refused");
check($pets->applyRareCandy("player-1", "aether_fairy", 2000 + 86400)["ok"] === true, "a Rare Candy works again after 24 hours");
$pets->grantPet("player-1", "enchanter");
$pets->usePet("player-1", "enchanter", 3000);
check($pets->consumePendingBonus("player-1", "next_enchant_bonus") > 0, "the Enchanter pet records a one-shot +1% enchant bonus");
check($pets->consumePendingBonus("player-1", "next_enchant_bonus") === 0.0, "a pending pet bonus can only be consumed once");
$pets->grantPet("player-1", "xp_booster");
$pets->usePet("player-1", "xp_booster", 4000);
check($pets->xpBoostMultiplier("player-1", 4000) === 1.425, "the XP Booster pet multiplies vanilla XP while active");
check($pets->xpBoostMultiplier("player-1", 4000 + 3600) === 1.0, "the XP Booster multiplier expires");
@unlink($petPath);

// --- Drag-apply resolver: book/scroll onto gear, dust onto book ----------
$drag = static fn(array $moves) : ?array => CosmicDragApply::resolve($moves);
check($drag([["slot" => 5, "source" => "book", "target" => "gear"], ["slot" => 12, "source" => "gear", "target" => "book"]]) === ["consumable" => "book", "consumableSlot" => 5, "targetSlot" => 12], "dragging a book onto gear resolves to book slot 5, target slot 12");
check($drag([["slot" => 12, "source" => "gear", "target" => "white_scroll"], ["slot" => 3, "source" => "white_scroll", "target" => "gear"]]) === ["consumable" => "white_scroll", "consumableSlot" => 3, "targetSlot" => 12], "dragging a White Scroll onto gear resolves the same way");
check($drag([["slot" => 7, "source" => "dust", "target" => "book"], ["slot" => 2, "source" => "book", "target" => "dust"]]) === ["consumable" => "dust", "consumableSlot" => 7, "targetSlot" => 2], "dragging Magic Dust onto a book resolves to the book slot");
check($drag([["slot" => 5, "source" => "book", "target" => null], ["slot" => 5, "source" => null, "target" => "book"]]) === null, "dragging a book onto an empty slot is a normal move, not an apply");
check($drag([["slot" => 5, "source" => "book", "target" => "book"], ["slot" => 12, "source" => "book", "target" => "book"]]) === null, "dragging a book onto another book is a normal move, not an apply");
check($drag([["slot" => 5, "source" => "gear", "target" => "gear"], ["slot" => 12, "source" => "gear", "target" => "gear"]]) === null, "dragging a non-book item does nothing special");
check($drag([["slot" => 5, "source" => "book", "target" => "gear"]]) === null, "a single action with no matching pair is not a drag-apply");
check($drag([["slot" => 5, "source" => "dust", "target" => "gear"], ["slot" => 12, "source" => "gear", "target" => "dust"]]) === null, "Magic Dust dragged onto gear (not a book) is not a drag-apply");
check(CosmicDragApply::CONSUMABLE_TARGETS["book"] === "gear" && CosmicDragApply::CONSUMABLE_TARGETS["dust"] === "book" && !isset(CosmicDragApply::CONSUMABLE_TARGETS["godly_scroll"]), "the drag map covers books/scrolls/orbs/crystals/mods/masks/titan/holy water, and excludes Godly Black Scroll (needs an enchant choice)");

// --- Apply outcome: success / fail / destroy / White Scroll / rank save --
$resolve = static fn(int $s, int $d, int $sr, int $dr, float $sc, float $srr, bool $p) : string => CosmicEnchantApplyOutcome::resolve($s, $d, $sr, $dr, $sc, $srr, $p);
check($resolve(80, 20, 42, 99, 0.0, 0.5, false) === "success", "a success roll inside the success chance applies the enchant");
check($resolve(80, 20, 90, 99, 0.0, 0.5, false) === "failed_survived", "a failed roll with no destroy roll leaves the item intact");
check($resolve(80, 20, 90, 10, 0.0, 0.5, false) === "destroyed", "a failed roll inside the destroy chance destroys the item");
check($resolve(80, 20, 90, 10, 0.0, 0.5, true) === "protected", "a White Scroll is consumed instead of destroying the item");
check($resolve(80, 20, 90, 10, 0.10, 0.05, false) === "rank_saved", "a Heroic rank save beats the destroy roll");
check($resolve(80, 0, 90, 1, 0.0, 0.5, false) === "failed_survived", "a book with 0% destroy can never destroy the item");

// --- Slot compatibility: same check /ces apply and drag-apply share -------
check(CosmicEnchantApplyOutcome::isSlotCompatible("Sword", "sword"), "a Sword book fits a sword");
check(!CosmicEnchantApplyOutcome::isSlotCompatible("Sword", "boots"), "a Sword book is rejected on boots");
check(CosmicEnchantApplyOutcome::isSlotCompatible("Weapon and Armor", "chestplate"), "a Weapon-and-Armor book fits a chestplate");
check(CosmicEnchantApplyOutcome::isSlotCompatible("Helmet", "helmet") && !CosmicEnchantApplyOutcome::isSlotCompatible("Helmet", "sword"), "a Helmet book fits only a helmet");
check(CosmicEnchantApplyOutcome::isSlotCompatible("Tool", "pickaxe"), "a Tool book fits a pickaxe");

// --- Overload / Godly Overload hearts (wiki: permanent increase in hearts; per-level numbers are plugin defaults, anchored on Godly III = 44 HP) ---
check(CosmicOverloadRules::overloadBonus(["overload" => 1]) === 4.0, "Overload I gives +4 max HP (2 hearts)");
check(CosmicOverloadRules::overloadBonus(["overload" => 3]) === 12.0, "Overload III gives +12 max HP");
check(CosmicOverloadRules::overloadBonus(["godly_overload" => 3]) === 24.0, "Godly Overload III gives +24 max HP");
check(CosmicOverloadRules::maxHealth(["godly_overload" => 3], 0, false, false) === 44.0, "Godly Overload III = 44 HP total (20 base + 24) — the user's anchor");
check(CosmicOverloadRules::maxHealth(["overload" => 3], 0, false, false) === 32.0, "Overload III = 32 HP total");
check(CosmicOverloadRules::maxHealth(["godly_overload" => 3, "overload" => 3], 0, false, false) === 44.0, "Godly Overload wins over base Overload when both are present (no double-count)");
check(CosmicOverloadRules::maxHealth(["godly_overload" => 2], 0, false, false) === 36.0, "stacking is highest level only: Godly II on one piece is +16, not summed across pieces");
check(CosmicOverloadRules::maxHealth([], 0, false, false) === 20.0, "no Overload means 20 HP — removing the armor reverts max health");
check(CosmicOverloadRules::maxHealth(["godly_overload" => 3], 0, false, true) === 20.0, "Mortal Coil suppression zeroes the Overload bonus while active");
check(CosmicOverloadRules::maxHealth(["godly_overload" => 3], 0, true, false) === 44.0, "the 5v5 flat 44 HP is a floor, not an addition — Godly III stays 44, it does not become 68");
check(CosmicOverloadRules::maxHealth(["overload" => 1], 0, true, false) === 44.0, "in 5v5 a player with only Overload I still gets the flat 44 HP floor");
check(CosmicOverloadRules::maxHealth([], 3, false, false) === 26.0, "item-mod/mask hearts still add +2 HP per heart on top of base");
check(CosmicOverloadRules::mortalCoilSuppressionSeconds(3) === 4 && CosmicOverloadRules::mortalCoilSuppressionSeconds(1) === 2, "Mortal Coil suppression lasts up to 4s by level (wiki: up to 4s)");

// --- Cringe Bow: replacement only with Cringe, enlarged hitbox, null-safe burst ---
check(CringeRules::shouldReplace(["cringe" => 1]), "a bow with Cringe I replaces the vanilla arrow with a firework arrow");
check(!CringeRules::shouldReplace([]), "a normal bow without Cringe is unaffected");
check(!CringeRules::shouldReplace(["cringe" => 0]), "Cringe level 0 does not replace the arrow");
check(!CringeRules::shouldReplace(["snipe" => 5]), "a bow with other enchants but no Cringe is unaffected");
check(CringeRules::hitboxSize() === [0.75, 0.75], "the Cringe arrow hitbox is enlarged to 0.75 x 0.75 (vanilla arrow is 0.25 x 0.25)");
check(CringeRules::burstPosition([1.0, 2.0, 3.0], [9.0, 9.0, 9.0]) === [1.0, 2.0, 3.0], "the burst spawns at the ray-trace hit point when one exists");
check(CringeRules::burstPosition(null, [9.0, 9.0, 9.0]) === [9.0, 9.0, 9.0], "a null ray trace falls back to the arrow position instead of crashing");

// --- Enchant verification fixes 2026-12-11: Mark of the Beast, Sniper caps, Death God, Aegis ---
// Mark of the Beast: a real 2x incoming-damage mark state, not Weakness.
CosmicEnchantDispatcher::clearMark("test-uuid");
check(!CosmicEnchantDispatcher::isMarked("test-uuid"), "an unmarked player is not marked");
CosmicEnchantDispatcher::mark("test-uuid", 5);
check(CosmicEnchantDispatcher::isMarked("test-uuid"), "a marked player is marked for 5s");
CosmicEnchantDispatcher::clearMark("test-uuid");
check(!CosmicEnchantDispatcher::isMarked("test-uuid"), "clearMark removes the mark");
// Wiki damage caps: Sniper up to 3.5x, Lethal Sniper 3.5x-4.0x, Planetary Deathbringer 2.5x.
check(CosmicEnchantEffectCalculator::maxBonusFor("sniper") === 2.5, "sniper bonus cap is 2.5 (3.5x total)");
check(CosmicEnchantEffectCalculator::maxBonusFor("lethal_sniper") === 3.0, "lethal sniper bonus cap is 3.0 (4.0x total)");
check(CosmicEnchantEffectCalculator::maxBonusFor("planetary_deathbringer") === 1.5, "planetary deathbringer bonus cap is 1.5 (2.5x total)");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("sniper", 5, ["viaBow" => true]) === 3.5, "sniper L5 bow hit deals 3.5x");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("sniper", 5, ["viaBow" => false]) === 1.0, "sniper does not proc without a bow hit");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("lethal_sniper", 1, ["viaBow" => true]) === 3.5, "lethal sniper L1 deals 3.5x");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("lethal_sniper", 5, ["viaBow" => true]) === 4.0, "lethal sniper L5 deals 4.0x");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("planetary_deathbringer", 3, []) === 2.5, "planetary deathbringer L3 deals 2.5x");
// Death God: heals (level+5) hearts, gates when the attack brings HP to (level+4) hearts or lower.
check(CosmicEnchantEffectCalculator::healAmount("death_god", 3) === 16.0, "death god L3 heals 8 hearts = 16 HP");
check(CosmicEnchantEffectCalculator::healAmount("death_god", 1) === 12.0, "death god L1 heals 6 hearts = 12 HP");
check(CosmicEnchantEffectCalculator::lowHealthGate("death_god", 3, 20.0, 14.0, 20.0), "death god L3 gates at 7 hearts post-hit");
check(!CosmicEnchantEffectCalculator::lowHealthGate("death_god", 3, 20.0, 15.0, 20.0), "death god L3 does not gate above 7 hearts post-hit");
check(CosmicEnchantEffectCalculator::lowHealthGate("second_wind", 1, 7.0, 7.0, 20.0), "generic low-health gate is still 40% of max");
check(!CosmicEnchantEffectCalculator::lowHealthGate("second_wind", 1, 9.0, 9.0, 20.0), "generic low-health gate blocks above 40%");
// Soul Master: soul-enchant application costs +10% per Soul Master level.
check(CosmicEnchantEffectCalculator::soulApplyCost(2, 0) === 100, "soul enchant application costs 50 souls per book level with no Soul Master");
check(CosmicEnchantEffectCalculator::soulApplyCost(2, 5) === 150, "soul enchant application costs +50% with Soul Master V");
check(CosmicEnchantEffectCalculator::soulApplyCost(1, 1) === 55, "soul enchant application costs +10% with Soul Master I");
// --- Crystals 2026-12-11 (wiki: Crystals): exact set bonuses, anti-MKit, Death Pact, extractor lore ---
// Wiki per-set crystal bonuses (Crystals page).
check(CosmicArmorSetService::CRYSTAL_BONUS["phantom"]["outgoing"] === 0.125, "phantom crystal grants +12.5% outgoing (2025-02-07 buff)");
check(CosmicArmorSetService::CRYSTAL_BONUS["engineer"]["incoming"] === 0.09 && CosmicArmorSetService::CRYSTAL_BONUS["engineer"]["proc_bonus"] === 0.20, "engineer crystal grants -9% incoming + 20% B-2 Bomber");
check(CosmicArmorSetService::CRYSTAL_BONUS["dimensional_traveler"]["outgoing"] === 0.075 && CosmicArmorSetService::CRYSTAL_BONUS["dimensional_traveler"]["proc_bonus"] === 0.20, "dimensional traveler crystal grants +7.5% outgoing + 20% Dimensional Shift");
check(CosmicArmorSetService::CRYSTAL_BONUS["dragon_slayer"]["silence_immunity"] === 0.10 && CosmicArmorSetService::CRYSTAL_BONUS["dragon_slayer"]["freeze_immunity"] === 0.10, "dragon slayer crystal grants +10% silence and freeze immunity");
check(CosmicArmorSetService::CRYSTAL_BONUS["ranger"]["teleblock_immunity"] === 0.10, "ranger crystal grants +10% teleblock immunity");
check(CosmicArmorSetService::CRYSTAL_BONUS["yeti"]["proc_bonus"] === 0.02, "yeti crystal grants +2% Sugar Burst ability");
check(CosmicArmorSetService::CRYSTAL_BONUS["mother_of_yijki"]["proc_bonus"] === 0.20, "mother of yijki crystal grants +20% Revenge of Yijki");
check(CosmicArmorSetService::CRYSTAL_BONUS["koth"]["pve"] === 0.125, "koth crystal grants +12.5% PvE damage");
// Anti M-Kit rules: each type negates its four mastery enchants, triple negates all twelve.
check(AntiMKitRules::negates("ghost", "mark_of_the_beast"), "ghost crystal negates Mark of the Beast");
check(AntiMKitRules::negates("ghost", "horrify") && AntiMKitRules::negates("ghost", "feign_death"), "ghost crystal negates Horrify and Feign Death");
check(!AntiMKitRules::negates("ghost", "mortal_coil"), "ghost crystal does not negate Mortal Coil (necromancer does)");
check(AntiMKitRules::negates("necromancer", "mortal_coil") && AntiMKitRules::negates("necromancer", "demonic_gateway"), "necromancer crystal negates Mortal Coil and Demonic Gateway");
check(AntiMKitRules::negates("death_knight", "death_pact") && AntiMKitRules::negates("death_knight", "tombstone"), "death knight crystal negates Death Pact and Tombstone");
check(AntiMKitRules::negates("triple", "permafrost") && AntiMKitRules::negates("triple", "soul_siphon") && count(AntiMKitRules::ALL) === 12, "triple crystal negates all twelve mastery enchants");
check(!AntiMKitRules::isAntiMKitEnchant("sniper"), "sniper is not a mastery enchant negated by anti-mkit crystals");
// Death Pact: less damage taken per 10% missing HP, slightly less damage dealt.
check(CosmicEnchantEffectCalculator::deathPactIncoming(4, 0.5) === 0.5, "death pact L4 at 50% missing HP halves incoming damage");
check(CosmicEnchantEffectCalculator::deathPactIncoming(1, 0.1) === 0.95, "death pact L1 at 10% missing HP reduces incoming by 5%");
check(CosmicEnchantEffectCalculator::deathPactIncoming(0, 0.9) === 1.0, "no death pact means no reduction");
check(CosmicEnchantEffectCalculator::deathPactOutgoing(4) === 0.8, "death pact L4 deals 20% less damage");
check(CosmicEnchantEffectCalculator::deathPactOutgoing(0) === 1.0, "no death pact means no outgoing penalty");
// Crystal Extractor lore strip (2025-02-13 Perfect KADP DADY bug: lore persisted after extraction).
check(CosmicEnchantItemCodec::stripCrystalLore(["§7Keep this", "§bArmor Set Crystal Applied §7(Phantom)", "§0[ONCRYSTAL]", "§5Anti M-Kit Crystal §7(Ghost)"]) === ["§7Keep this"], "extraction strips armor-set, anti-mkit and legacy crystal lore lines and keeps the rest");
check(CosmicEnchantItemCodec::stripCrystalLore([]) === [], "stripping lore from an item with no lore is a no-op");
// Crystal Golem pet: +0.5% per level, consumed once on the next crystal application.
$pets->grantPet("player-2", "crystal_golem");
$pets->usePet("player-2", "crystal_golem", 5000);
check($pets->consumePendingBonus("player-2", "next_crystal_bonus") === 0.5, "crystal golem L1 records a +0.5% crystal bonus");
$pets->applyRareCandy("player-2", "crystal_golem", 6000);
$pets->usePet("player-2", "crystal_golem", 7000);
check($pets->consumePendingBonus("player-2", "next_crystal_bonus") === 1.0, "crystal golem L2 records a +1.0% crystal bonus (0.5% per level)");
// Aegis: reduction only starts past (8-level) enemies.
check(CosmicEnchantEffectCalculator::defenseMultiplierForProc("aegis", 6, ["nearbyEnemies" => 2]) === 1.0, "aegis L6 ignores 2 enemies (threshold 2)");
check(CosmicEnchantEffectCalculator::defenseMultiplierForProc("aegis", 6, ["nearbyEnemies" => 5]) === 0.625, "aegis L6 reduces to 0.625x at 5 enemies (3 over threshold)");
check(CosmicEnchantEffectCalculator::defenseMultiplierForProc("aegis", 1, ["nearbyEnemies" => 7]) === 1.0, "aegis L1 ignores 7 enemies (threshold 7)");

// Exterminator (wiki: Enchanting table; changelog 2026-03-28 inversion bug).
// It disables ONLY the three summon types, and NOTHING else.
check(ExterminatorRules::isSuppressedEnchant("guardians"), "exterminator suppresses Guardians");
check(ExterminatorRules::isSuppressedEnchant("spirits"), "exterminator suppresses Spirits");
check(ExterminatorRules::isSuppressedEnchant("undead_ruse"), "exterminator suppresses Undead Ruse Zombies");
check(!ExterminatorRules::isSuppressedEnchant("robots"), "exterminator does NOT suppress Robots");
check(!ExterminatorRules::isSuppressedEnchant("creepers"), "exterminator does NOT suppress Creepers");
check(!ExterminatorRules::isSuppressedEnchant("golems"), "exterminator does NOT suppress Golems");
check(!ExterminatorRules::isSuppressedEnchant("death_pact"), "exterminator does NOT silence Death Pact or any other enchant");
check(count(ExterminatorRules::SUPPRESSED_ENCHANTS) === 3, "exterminator suppresses exactly 3 summon types");
check(ExterminatorRules::procChancePerLevel() === 0.10, "exterminator 10% proc chance per level");
check(ExterminatorRules::suppressionSeconds() === 10, "exterminator suppression lasts 10s");
// Summon suppression state: set then expiry (uses real time, so only the
// set-then-read path is asserted here; expiry is a > time() comparison).
CosmicEnchantDispatcher::suppressSummons("test-uuid-exterminator", 3600);
check(CosmicEnchantDispatcher::isSummonSuppressed("test-uuid-exterminator"), "summon suppression is active after suppressSummons");
check(!CosmicEnchantDispatcher::isSummonSuppressed("test-uuid-never-suppressed"), "unsuppressed player can still summon");

// Repair Guard (wiki: Enchanting table — up to 10 absorption hearts by level).
check(RepairGuardRules::absorptionHearts(0) === 0, "repair guard L0 grants nothing");
check(RepairGuardRules::absorptionHearts(1) === 4, "repair guard L1 grants 4 absorption hearts");
check(RepairGuardRules::absorptionHearts(2) === 7, "repair guard L2 grants 7 absorption hearts");
check(RepairGuardRules::absorptionHearts(3) === 10, "repair guard L3 grants 10 absorption hearts");
check(RepairGuardRules::absorptionHearts(99) === 10, "repair guard caps at 10 hearts above max level");
check(RepairGuardRules::durationSeconds() === 60, "repair guard absorption lasts 60s");

// Anti Silence (catalogue: prevent silence effects on the wearer).
check(AntiSilenceRules::prevents(["anti_silence" => 1]), "anti silence L1 prevents silence");
check(!AntiSilenceRules::prevents([]), "no anti silence means silence applies");
check(!AntiSilenceRules::prevents(["anti_silence" => 0]), "anti silence L0 prevents nothing");

// Destruction (wiki: Enchanting table — damages and debuffs nearby enemies).
check(DestructionRules::intervalSeconds() === 10, "destruction fires every 10s");
check(DestructionRules::radius() === 6.0, "destruction radius 6 blocks");
check(DestructionRules::damage() === 1.0, "destruction deals 1 HP");
check(DestructionRules::debuffSeconds() === 3, "destruction slowness lasts 3s");
check(DestructionRules::ready(0, 10), "destruction ready after 10s");
check(!DestructionRules::ready(5, 10), "destruction not ready 5s after firing");

// Reflective Block (wiki 2026-03-28: higher proc rate while sneaking;
// the CosmicPE bug — only worked while sneaking — is absent: the
// dispatcher reflect branch has no sneak gate).
check(ReflectiveBlockRules::sneakChanceBonus(0) === 0.0, "reflective block L0 sneak bonus is 0");
check(ReflectiveBlockRules::sneakChanceBonus(1) === 0.05, "reflective block L1 sneak bonus +5%");
check(ReflectiveBlockRules::sneakChanceBonus(2) === 0.10, "reflective block L2 sneak bonus +10%");
check(ReflectiveBlockRules::sneakChanceBonus(3) === 0.10, "reflective block L3 sneak bonus capped at +10%");

// CosmicPE item lore (wiki Enchanting screenshots, docs/wiki/01 §1.6/§5.5).
check(CosmicLoreRules::roman(1) === "I", "roman I");
check(CosmicLoreRules::roman(2) === "II", "roman II");
check(CosmicLoreRules::roman(3) === "III", "roman III");
check(CosmicLoreRules::roman(4) === "IV", "roman IV");
check(CosmicLoreRules::roman(5) === "V", "roman V");
check(CosmicLoreRules::roman(7) === "VII", "roman VII");
check(CosmicLoreRules::roman(10) === "X", "roman X");
check(CosmicLoreRules::roman(16) === "XVI", "roman XVI");
check(EnchantmentCatalog::tierColor("legendary") === "§6", "legendary lore colour is gold (screenshot: Clarity/Overload/Death God)");
check(EnchantmentCatalog::tierColor("ultimate") === "§e", "ultimate lore colour is yellow (screenshot: Guardians VII)");
check(EnchantmentCatalog::tierColor("elite") === "§b", "elite lore colour is aqua (screenshot: Trickster/Smoke Bomb/Tank/Shockwave)");
check(EnchantmentCatalog::tierColor("simple") === "§7", "simple lore colour is grey");
$sorted = CosmicLoreRules::sortByRarity(["trickster" => 7, "clarity" => 2, "smoke_bomb" => 5], ["trickster" => "elite", "clarity" => "legendary", "smoke_bomb" => "elite"]);
check(array_keys($sorted) === ["clarity", "trickster", "smoke_bomb"], "lore sorts highest rarity first (legendary before elite), ties keep insertion order — stable sort, screenshot-proven (Silence IV before Rage VI on the god bow)");
check(CosmicLoreRules::vanillaDisplayName("protection") === "Protection", "vanilla display name Protection");
check(CosmicLoreRules::vanillaLoreLine("protection", 4) === "§7Protection IV", "vanilla lore line grey with Roman numerals (refs 03-09)");
check(CosmicLoreRules::customLoreLine("clarity", 2, "legendary") === "§6Clarity II", "custom lore line: gold + Roman numeral");
check(CosmicLoreRules::cosmicName("Heroic Hyper Helmet of Hermes", 7) === "§6Heroic Hyper Helmet of Hermes §b[7]", "cosmic name: gold name + aqua [count]");
check(CosmicLoreRules::cosmicName("G-Set Helmet", 0) === "§6G-Set Helmet", "cosmic name with 0 enchants has no [count]");
check(CosmicLoreRules::knownFlavour("Heroic Hyper Helmet of Hermes") === "A legendary agile helmet.", "wiki flavour line for the Hermes helmet");
check(CosmicLoreRules::knownFlavour("Heroic Hyper Chestplate of Mercury") === "An extremely light chestpiece.", "wiki flavour line for the Mercury chestplate");
check(CosmicLoreRules::knownFlavour("Phantom Helmet") === null, "no invented flavour line for set gear");
check(CosmicLoreRules::modLine("amulet", "Icicle Amulet") === "§b+ AMULET [Icicle Amulet]", "item mod lore line matches the wiki screenshot");
check(CosmicLoreRules::crystalName("phantom") === "Phantom Crystal (P)", "armor crystal name uses the wiki set code");
check(CosmicLoreRules::crystalName("mother_of_yijki") === "Mother Of Yijki Crystal (M)", "crystal name for Mother of Yijki");
check(CosmicLoreRules::stripCodes("§6§lG-BOW §fRANGER") === "G-BOW RANGER", "stripCodes removes colour codes for flavour lookup");
// buildGearLore: Equipment line, vanilla Roman, customs sorted by rarity,
// flavour last, old lines stripped, other lore preserved.
$built = CosmicEnchantItemCodec::buildGearLore(
    ["§7Cosmic Custom G-Set", "§8Cosmic Enchantments", "§6Clarity §f2", "§9Equipment", "§fProtection IV"],
    ["protection" => 4, "unbreaking" => 3],
    ["trickster" => 7, "clarity" => 2],
    ["trickster" => "elite", "clarity" => "legendary"],
    "A legendary agile helmet."
);
check($built === ["§7Protection IV", "§7Unbreaking III", "§6Clarity II", "§bTrickster VII", "§o§6A legendary agile helmet.", "§7Cosmic Custom G-Set"], "gear lore matches screenshot layout (grey vanilla, customs by rarity, flavour, kept lines after) and strips Equipment/old header/Arabic lines");
// stripCrystalLore handles the new crystal lore formats too.
check(CosmicEnchantItemCodec::stripCrystalLore(["§7Keep this", "§bPhantom Crystal (P) Applied", "§5Multi Anti M-Kit Crystal (G, N, D)"]) === ["§7Keep this"], "extraction strips the new crystal lore formats");

// G-Set Creation (wiki): caps 9/16/18, orb/black-scroll/socket rates,
// tiered randomization scrolls, Holy White Scroll negations.
// --- Holy White Scroll negation rules (pure) -------------------------
check(HolyWhiteNegationRules::maskNegationChance(["holy_scroll_negation_33"]) === 0.33, "Monopoly mask negates Holy White Scrolls 33% (wiki: Masks)");
check(HolyWhiteNegationRules::maskNegationChance(["holy_scroll_negation_6_66"]) === 0.0666, "Thanos mask negates Holy White Scrolls 6.66% (wiki: Masks)");
check(HolyWhiteNegationRules::maskNegationChance(["holy_scroll_negation_33", "holy_scroll_negation_6_66"]) === 0.33, "strongest mask negation wins when several flags are present");
check(HolyWhiteNegationRules::maskNegationChance([]) === 0.0, "no mask flag means no Holy White Scroll negation");
check(HolyWhiteNegationRules::negatedByMask(0.33, 0.329) === true, "mask roll below the chance negates the piece");
check(HolyWhiteNegationRules::negatedByMask(0.33, 0.33) === false, "mask roll equal to the chance does not negate");
check(HolyWhiteNegationRules::negatedByMask(0.0, 0.0) === false, "0% mask chance never negates");
check(HolyWhiteNegationRules::phantomDropSlot(["inv:5", "armor:2", "offhand"], 1) === "armor:2", "Phantom set drops exactly one protected piece (the picked one)");
check(HolyWhiteNegationRules::phantomDropSlot(["inv:5", "armor:2"], 5) === "armor:2", "Phantom pick wraps around the protected list");
check(HolyWhiteNegationRules::phantomDropSlot([], 0) === null, "Phantom drops nothing when nothing is protected");
check(HolyWhiteNegationRules::bansheeActive(10, 1000, 1004) === true, "Banshee level 10 negates Holy White Scrolls for 5s");
check(HolyWhiteNegationRules::bansheeActive(10, 1000, 1005) === false, "Banshee negation window ends after 5s");
check(HolyWhiteNegationRules::bansheeActive(9, 1000, 1001) === false, "Banshee below level 10 does not negate Holy White Scrolls");
check(HolyWhiteNegationRules::bansheeActive(10, 0, 1001) === false, "Banshee never used means no negation window");
// --- Codec pure parsers (orb / black scroll / randomization / socket) --
check(CosmicEnchantItemCodec::parseEnchantmentOrbRate("enchant_orb:75") === 75, "rated orb parses its success rate");
check(CosmicEnchantItemCodec::parseEnchantmentOrbRate("enchant_orb") === null, "unrated orb has no stored rate (100%)");
check(CosmicEnchantItemCodec::parseEnchantmentOrbRate("enchant_orb:150") === 100, "orb rate is clamped to 100");
check(CosmicEnchantItemCodec::parseEnchantmentOrbRate("not_an_orb") === null, "non-orb utility string parses to no rate");
check(CosmicEnchantItemCodec::parseBlackScrollRate("black_scroll:60") === 60, "black scroll parses its stated success rate");
check(CosmicEnchantItemCodec::parseBlackScrollRate("black_scroll") === 100, "legacy unrated black scroll defaults to 100%");
check(CosmicEnchantItemCodec::parseBlackScrollRate(null) === 100, "missing black scroll rate defaults to 100%");
check(CosmicEnchantItemCodec::parseRandomizationScrollTier("randomization_scroll:legendary") === "legendary", "tiered randomization scroll parses its tier");
check(CosmicEnchantItemCodec::parseRandomizationScrollTier("randomization_scroll:godly") === "godly", "godly randomization scroll parses as godly (all tiers)");
check(CosmicEnchantItemCodec::parseRandomizationScrollTier("randomization_scroll") === null, "legacy untiered randomization scroll has no tier");
check(CosmicEnchantItemCodec::parseArmorSocket("armor_socket:amulet:2:80") === ["type" => "amulet", "slots" => 2, "rate" => 80], "rated armor socket parses type/slots/rate");
check(CosmicEnchantItemCodec::parseArmorSocket("armor_socket:belt:1") === ["type" => "belt", "slots" => 1, "rate" => null], "unrated armor socket has no stored rate (100%)");
check(CosmicEnchantItemCodec::parseArmorSocket("armor_socket:amulet:4") === null, "armor socket with 4 slots is invalid");
check(CosmicEnchantItemCodec::parseArmorSocket("armor_socket:wrong:1") === null, "armor socket with an unknown type is invalid");
check(CosmicEnchantItemCodec::isSpecialGearLore(["§7Cosmic Custom G-Set"]) === true, "G-Set loadout armour is special gear (max 18 enchants)");
check(CosmicEnchantItemCodec::isSpecialGearLore(["§7Cosmic God Weapon"]) === true, "God Weapon loadout is special gear (max 18 enchants)");
check(CosmicEnchantItemCodec::isSpecialGearLore(["§7Cosmic Custom Armor Set"]) === false, "set lore alone does not make gear special (set pieces are special via their NBT set marker)");
// --- Banshee pet Holy White Scroll negation window (service) ----------
check($pets->grantPet("player-2", "banshee"), "banshee pet can be granted");
$lowUse = $pets->usePet("player-2", "banshee", 1000);
check($lowUse["ok"] === true && $lowUse["level"] === 1, "banshee at level 1 can be used");
check($pets->holyNegationActive("player-2", 1001) === false, "banshee below level 10 does not open a Holy White Scroll negation window");
for($i = 0; $i < 9; $i++){
    $candy = $pets->applyRareCandy("player-2", "banshee", 2000 + $i * 86400);
    check($candy["ok"] === true, "rare candy levels banshee to " . ($i + 2));
}
check($pets->levelOf("player-2", "banshee") === 10, "banshee reaches level 10 after 9 rare candies");
$highUse = $pets->usePet("player-2", "banshee", 2000 + 9 * 86400);
check($highUse["ok"] === true && $highUse["level"] === 10, "banshee at level 10 can be used");
check($pets->holyNegationActive("player-2", 2000 + 9 * 86400 + 4) === true, "level-10 banshee opens a 5s Holy White Scroll negation window");
check($pets->holyNegationActive("player-2", 2000 + 9 * 86400 + 5) === false, "banshee negation window closes after 5s");
// /near + Discombobulate/Ghost hiding (wiki: changelog 2020-07-31,
// Enchanting table — Discombobulate hides from enemy/neutral /near).
$nearEntries = [
    ["uuid" => "a", "name" => "Alice", "distance" => 50.0, "faction_id" => "f1", "hidden" => false],
    ["uuid" => "b", "name" => "Bob", "distance" => 10.0, "faction_id" => "f2", "hidden" => true],
    ["uuid" => "c", "name" => "Cara", "distance" => 30.0, "faction_id" => "f1", "hidden" => true],
    ["uuid" => "d", "name" => "Dan", "distance" => 200.0, "faction_id" => null, "hidden" => false],
];
$nearVisible = NearRules::visible($nearEntries, "f1");
check(count($nearVisible) === 2, "near hides hidden enemy but keeps hidden ally + visible enemy");
check($nearVisible[0]["name"] === "Cara", "near sorts nearest first (hidden ally Cara at 30)");
check($nearVisible[1]["name"] === "Alice", "near keeps visible player Alice at 50");
$nearEnemyView = NearRules::visible($nearEntries, "f2");
check(count($nearEnemyView) === 2 && $nearEnemyView[0]["name"] === "Bob", "near: hidden player visible to own faction, hidden enemy stays hidden");

// --- Base Building Guide (wiki) — Faction Shield, cobble-gen, Gen Buckets, Chunk Busters ---
// Shield window: 8 hours daily, default midnight.
check(FactionShieldRules::SHIELD_SECONDS === 8 * 3600, "shield window is 8 hours");
$day = 1780000000 - (1780000000 % 86400); // a UTC midnight boundary
check(FactionShieldRules::isShieldActive(0, $day + 3600) === true, "shield active 1h into the midnight window");
check(FactionShieldRules::isShieldActive(0, $day + 8 * 3600) === false, "shield inactive at the exact end of the window");
check(FactionShieldRules::isShieldActive(0, $day + 9 * 3600) === false, "shield inactive 1h after the window");
// Midnight rollover: window starting 22:00 is active at 01:00 the next day.
check(FactionShieldRules::isShieldActive(22 * 60, $day + 25 * 3600) === true, "shield starting 22:00 rolls over midnight (active 01:00)");
check(FactionShieldRules::isShieldActive(22 * 60, $day + 30 * 3600) === false, "shield starting 22:00 ends 06:00 (inactive 06:00)");
// Lockout: cannot reconfigure from 1h before until 1h after the window.
check(FactionShieldRules::isInLockout(20 * 60, $day + 19 * 3600) === true, "shield lockout starts 1h before the window");
check(FactionShieldRules::isInLockout(20 * 60, $day + 28 * 3600 + 1800) === true, "shield lockout runs 1h after the window ends");
check(FactionShieldRules::isInLockout(20 * 60, $day + 29 * 3600) === false, "shield lockout ends exactly 1h after the window");
check(FactionShieldRules::canReconfigure(20 * 60, $day + 12 * 3600) === true, "shield can be reconfigured midday");
// Only base/core claims are shieldable; raid/premium never are.
check(FactionShieldRules::isShieldableClaim("base") === true && FactionShieldRules::isShieldableClaim("core") === true, "base and core claims are shieldable");
check(FactionShieldRules::isShieldableClaim("raid") === false && FactionShieldRules::isShieldableClaim("premium") === false, "raid and premium claims are never shield-protected");
// Claims created during an active shield are NOT protected.
check(FactionShieldRules::isClaimProtected("base", $day - 86400, 0, $day + 3600) === true, "claim from yesterday is protected during the shield window");
check(FactionShieldRules::isClaimProtected("base", $day + 1800, 0, $day + 3600) === false, "claim created during an active shield is not protected");
check(FactionShieldRules::isClaimProtected("raid", $day - 86400, 0, $day + 3600) === false, "raid claim is never protected even during the window");
// Valuable blocks/spawners: protected from 1h before until 1h after the window.
check(FactionShieldRules::isValuableProtected("base", $day - 86400, 20 * 60, $day + 19 * 3600) === true, "custom blocks protected 1h before the shield window");
check(FactionShieldRules::isValuableProtected("base", $day - 86400, 20 * 60, $day + 28 * 3600 + 1800) === true, "custom blocks protected 1h after the shield window ends");
check(FactionShieldRules::isValuableProtected("base", $day - 86400, 20 * 60, $day + 29 * 3600) === false, "custom block protection ends exactly 1h after the window");
check(FactionShieldRules::isValuableProtected("base", $day - 86400, 20 * 60, $day + 18 * 3600) === false, "custom blocks not protected 2h before the shield window");
// Time parsing/formatting.
check(FactionShieldRules::parseStartTime("20:00") === 1200, "shield start time parses HH:MM");
check(FactionShieldRules::parseStartTime("9:05") === 545, "shield start time parses single-digit hour");
check(FactionShieldRules::parseStartTime("25:00") === null && FactionShieldRules::parseStartTime("nope") === null, "shield start time rejects invalid input");
check(FactionShieldRules::formatStartMinute(1200) === "20:00", "shield start minute formats HH:MM");
// Shield service (pure-path): config, lockout refusal, persistence.
$shieldFile = sys_get_temp_dir() . "/test-shield-" . getmypid() . ".json";
@unlink($shieldFile);
$shieldSvc = new FactionShieldService($shieldFile);
check($shieldSvc->isConfigured("f1") === false && $shieldSvc->getStartMinute("f1") === 0, "unconfigured faction defaults to the midnight shield");
check($shieldSvc->setStartMinute("f1", 1200, $day + 12 * 3600) === true, "shield can be configured midday");
check($shieldSvc->isConfigured("f1") === true && $shieldSvc->getStartMinute("f1") === 1200, "shield start minute is stored");
check($shieldSvc->setStartMinute("f1", 600, $day + 19 * 3600) === false, "shield cannot be reconfigured inside the lockout");
check($shieldSvc->getStartMinute("f1") === 1200, "failed reconfigure keeps the old shield start");
$shieldStatus = $shieldSvc->status("f1", $day + 21 * 3600);
check($shieldStatus["active"] === true && $shieldStatus["configured"] === true, "shield status reports active during the window");
$shieldSvc2 = new FactionShieldService($shieldFile);
check($shieldSvc2->getStartMinute("f1") === 1200, "shield configuration persists across reloads");
@unlink($shieldFile);
// Cobble-gen: lava+water cobblestone/stone formation disabled, obsidian formation kept.
check(CobbleGenRules::isDisabledFormation(1001, 1001, 1002) === true, "cobblestone formation from lava+water is disabled");
check(CobbleGenRules::isDisabledFormation(1002, 1001, 1002) === true, "stone formation from lava+water is disabled");
check(CobbleGenRules::isDisabledFormation(1003, 1001, 1002) === false, "obsidian formation from lava+water is NOT disabled");
// Gen Buckets: 8 blocks/second, 2 blocks per 5-tick period, 6 directions.
check(GenBucketRules::BLOCKS_PER_SECOND === 8, "gen buckets generate 8 blocks/second");
check(GenBucketRules::blocksForTicks(5) === 2, "gen bucket places 2 blocks per 5-tick period");
check(GenBucketRules::blocksForTicks(20) === 8, "gen bucket places 8 blocks per second");
check(GenBucketRules::directionVector("up") === [0, 1, 0] && GenBucketRules::directionVector("north") === [0, 0, -1], "gen bucket direction vectors are correct");
check(GenBucketRules::directionVector("sideways") === null, "gen bucket rejects unknown directions");
check(GenBucketRules::step([10, 64, 10], [0, 1, 0]) === [10, 65, 10], "gen bucket step advances the head");
// Chunk Busters: one chunk, Y:0-256, 65,536 blocks.
check(ChunkBusterRules::blocksInChunk() === 16 * 16 * 256, "chunk buster clears 65,536 blocks per chunk");
check(ChunkBusterRules::chunkOf(33, -17) === [2, -2], "chunk buster chunk coords handle negative positions");

// Warzone-Edge derps (Shaakir 2026-12-11 spec + clarifications: 9 derps,
// other factions can PvP in enemy derps, visible PvP hotspots).
require_once __DIR__ . '/../src/Factions/AiFactionPersonality.php';
require_once __DIR__ . '/../src/Factions/AiFactionBrain.php';
require_once __DIR__ . '/../src/Factions/DerpRules.php';
require_once __DIR__ . '/../src/Factions/DerpBuilder.php';
require_once __DIR__ . '/../src/Factions/DerpTactics.php';
require_once __DIR__ . '/../src/Factions/DerpService.php';
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiFactionBrain;
use Network\Core\Factions\DerpRules;
use Network\Core\Factions\DerpBuilder;
use Network\Core\Factions\DerpTactics;
use Network\Core\Factions\DerpService;

// DerpRules: geometry is relative to the warzone floor G (spec Y=63-81
// assumes vanilla ground; campaign floor is runtime-derived, ~28-35).
check(DerpRules::SHELL_SIZE === 11 && DerpRules::SHAFT_SIZE === 5 && DerpRules::TOWER_HEIGHT === 18 && DerpRules::SHAFT_DEPTH === 68, "derp geometry is 11x11 shell, 5x5 shaft, 18 high, 68 deep");
check(DerpRules::roofY(30) === 48 && DerpRules::waterY(30) === -20 && DerpRules::signY(30) === -21, "derp roof/water/sign Y are relative to the floor (G=30 -> roof 48, water -20, signs -21)");
check(DerpRules::tripwireY(30) === -12 && DerpRules::fenceY(30) === -8, "derp tripwire is 8 above the water and fence gates 12 above it");
check(DerpRules::derpCentre(140, 0, -1, 0) === [114, 0] && DerpRules::derpCentre(0, 140, 0, -1) === [0, 114], "derp centre is base centre + facing x 26 toward the Warzone");
$derp = ["cx" => 114, "cz" => 0, "fx" => -1, "fz" => 0, "ground_y" => 30];
check(DerpRules::shaftBounds(114, 0, 30) === [112, 116, -20, 48, -2, 2], "derp shaft bounds are 5x5 from the water to the roof");
check(DerpRules::isInShaft(114, 0, 0, $derp) && DerpRules::isInShaft(114, 48, 0, $derp) && !DerpRules::isInShaft(114, 49, 0, $derp) && !DerpRules::isInShaft(120, 0, 0, $derp), "shaft membership is the 5x5 column from water to roof");
check(DerpRules::isInChamber(114, -20, 0, $derp) && DerpRules::isInChamber(114, -12, 0, $derp) && !DerpRules::isInChamber(114, -11, 0, $derp) && !DerpRules::isInChamber(114, 40, 0, $derp), "kill chamber is the shaft at or below tripwire level");
check(DerpRules::isInSafeRoom(122, -19, 0, $derp) && !DerpRules::isInSafeRoom(122, -17, 0, $derp) && !DerpRules::isInSafeRoom(114, -19, 0, $derp), "defender safe-room is 5x3x3 on the base side at water level");
check(count(DerpRules::slitCells(114, 0, -1, 0, 30)) === 12, "slit is 12 cells (1 high x 3 wide x 4 deep)");
$slit = DerpRules::slitCells(114, 0, -1, 0, 30);
$slitOk = true;
foreach($slit as [$sx, $sy, $sz]){ if($sy !== -20 || $sx < 117 || $sx > 120 || $sz < -1 || $sz > 1){ $slitOk = false; } }
check($slitOk, "slit cells sit at water level through the shared wall (x 117-120, z -1..1)");
check(DerpRules::structureBounds(114, 0, -1, 0, 30) === [109, 123, -21, 48, -5, 5], "structure bounds cover tower shell + safe-room + sign level");
check(DerpRules::isInDerp(114, 0, 0, $derp) && DerpRules::isInDerp(122, -19, 0, $derp) && DerpRules::isInDerp(114, -21, 0, $derp) && !DerpRules::isInDerp(130, 0, 0, $derp) && !DerpRules::isInDerp(114, -22, 0, $derp), "derp membership covers tower, room and sign level but nothing outside");
check(DerpRules::pearlBlocked([114, -19, 0], [130, 0, 0], $derp) && DerpRules::pearlBlocked([130, 0, 0], [114, -19, 0], $derp), "pearls cannot cross the shaft boundary in either direction");
check(!DerpRules::pearlBlocked([130, 0, 0], [140, 0, 0], $derp) && !DerpRules::pearlBlocked([114, -19, 0], [114, 40, 0], $derp), "pearls inside the shaft or entirely outside it are unaffected");
check(DerpRules::visibilityMode(20.0) === "normal" && DerpRules::visibilityMode(18.0) === "normal" && DerpRules::visibilityMode(17.9) === "degraded" && DerpRules::visibilityMode(15.0) === "degraded" && DerpRules::visibilityMode(14.9) === "critical", "TPS guard modes switch at 18 (degraded) and 15 (critical)");
check(DerpRules::visibleDefenderCap("normal") === 24 && DerpRules::visibleDefenderCap("degraded") === 12 && DerpRules::visibleDefenderCap("critical") === 0, "visible derp entity caps are 24 normal / 12 degraded / 0 critical");

// DerpBuilder: the WorldEdit reference translated into a pure plan.
$plan = DerpBuilder::plan(114, 0, -1, 0, 30, 2);
check(DerpBuilder::countBlocks($plan, "water") === 25 && DerpBuilder::blockAt($plan, 114, -20, 0) === "water", "builder lays a 5x5 water layer at the bottom of the shaft");
check(DerpBuilder::countBlocks($plan, "sign") === 25 && DerpBuilder::blockAt($plan, 114, -21, 0) === "sign", "builder lays 25 signs directly under the water");
check(DerpBuilder::countBlocks($plan, "tripwire") === 25 && DerpBuilder::blockAt($plan, 114, -12, 0) === "tripwire", "builder lays a full tripwire layer 8 above the water");
check(DerpBuilder::countBlocks($plan, "fence_gate_open") === 25 && DerpBuilder::blockAt($plan, 114, -8, 0) === "fence_gate_open", "builder lays open fence gates 12 above the water");
check(DerpBuilder::countBlocks($plan, "cobweb") === 16 && DerpBuilder::blockAt($plan, 112, 47, 0) === "cobweb" && DerpBuilder::blockAt($plan, 114, 47, 0) === "air", "builder lays cobwebs only in the lip outer ring, centre 3x3 stays open");
$shaftClear = true;
for($y = -19; $y <= 48; ++$y){
    if($y === -12 || $y === -8 || $y === 47){ continue; }
    if(DerpBuilder::blockAt($plan, 114, $y, 0) !== "air"){ $shaftClear = false; }
}
check($shaftClear, "shaft is clear air from the water to the roof except the obstacle layers");
check(DerpBuilder::blockAt($plan, 109, 30, 0) === "obsidian" && DerpBuilder::blockAt($plan, 119, 30, 0) === "obsidian" && DerpBuilder::blockAt($plan, 114, 48, -5) === "obsidian" && DerpBuilder::blockAt($plan, 114, 48, 0) === "air", "shell is obsidian with an open 5x5 roof funnel");
check(DerpBuilder::blockAt($plan, 122, -19, 0) === "air" && DerpBuilder::blockAt($plan, 122, -19, 3) === "obsidian", "safe-room interior is hollow with obsidian walls");
check(DerpBuilder::blockAt($plan, 118, -20, 0) === "air" && DerpBuilder::blockAt($plan, 118, -19, 0) === "obsidian", "slit is open at foot level and walled above it");
check(DerpBuilder::countBlocks($plan, "glass:2") === 4 && DerpBuilder::blockAt($plan, 109, 49, -5) === "glass:2", "derp carries its faction's coloured glass caps on the four roof corners");
check(DerpBuilder::countBlocks($plan, "wool:2") === 3 && DerpBuilder::blockAt($plan, 108, 31, 0) === "wool:2", "derp carries its faction's wool doormat on the Warzone side");
$planOther = DerpBuilder::plan(114, 0, -1, 0, 30, 5);
check(DerpBuilder::countBlocks($planOther, "glass:5") === 4 && DerpBuilder::countBlocks($planOther, "glass:2") === 0, "different factions get different derp dressing colours");

// DerpService: exactly 9 derp factions (every aggressive + every raider).
$rosterNames = ["VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall","IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter","SkyReapers","Obsidian","RiftWalkers","CosmicForge","Frostborn","CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge"];
$roster = [];
foreach($rosterNames as $name){ $roster[] = ["id" => strtolower($name), "name" => $name]; }
$derpIds = DerpService::derpFactionIds($roster);
sort($derpIds);
check($derpIds === ["crimsonorbit","darkmatter","frostborn","nebulakings","novaguard","obsidian","phantomcore","riftwalkers","solarorder"], "exactly 9 factions own derps: the 5 aggressive + 4 raider factions");
$allAggressiveOrRaider = true;
foreach($derpIds as $id){ $a = AiFactionPersonality::archetype($id); if($a !== "aggressive" && $a !== "raider"){ $allAggressiveOrRaider = false; } }
check($allAggressiveOrRaider, "every derp-owning faction is aggressive or raider by its deterministic archetype");
check(!in_array("voidlegion", $derpIds, true) && !in_array("eclipse", $derpIds, true) && !in_array("starfall", $derpIds, true), "trader, opportunistic and defensive factions get no derp");
check(count($roster) === 20, "all 20 factions are kept — the derp count never reduces the roster");

// DerpTactics: human-like decisions, real state, no bare random rolls.
check(DerpTactics::baitPosition($derp, [100, 0]) === [109.0, 0.0], "owner baiting position is on the derp edge between the enemy and the centre");
check(DerpTactics::lipRallyPoint($derp) === [114.5, 0.5], "retreat rally point is the roof centre");
check(DerpTactics::shouldRetreatToLip(0.10, 1, 1, "aggressive", 10.0) === true, "owner retreats to the lip when hurt below its aggressive retreat line (0.15)");
check(DerpTactics::shouldRetreatToLip(0.50, 1, 3, "aggressive", 10.0) === true, "owner retreats to the lip when outnumbered 1v3 even at half health");
check(DerpTactics::shouldRetreatToLip(0.90, 1, 1, "aggressive", 10.0) === false, "healthy owner in an even fight does not retreat");
check(DerpTactics::shouldRetreatToLip(0.10, 1, 1, "aggressive", 30.0) === false, "owner does not retreat to a derp more than 24 blocks away");
check(DerpTactics::shouldChaseIntoDerp(0.8, 0.5, 1, 1, true, false, true) === false, "enemy AI refuses to chase onto a manned derp lip after a healthy baiting target");
check(DerpTactics::shouldChaseIntoDerp(0.8, 0.1, 2, 1, true, false, true) === true, "enemy AI chases in when the target is nearly dead, the room is manned but we outnumber them");
check(DerpTactics::shouldChaseIntoDerp(0.8, 0.5, 1, 1, false, true, true) === false, "enemy AI that died in this derp before refuses to chase a healthy target onto the lip");
check(DerpTactics::shouldChaseIntoDerp(0.8, 0.5, 1, 1, false, false, false) === true, "enemy AI chases freely when the target is not on the lip at all");
check(DerpTactics::shouldAmbush(1, 1) && !DerpTactics::shouldAmbush(0, 1) && !DerpTactics::shouldAmbush(1, 0), "defenders ambush only when someone is trapped and defenders are ready");
check(DerpTactics::slitTarget(["a" => ["health_ratio" => 0.8, "distance" => 2.0], "b" => ["health_ratio" => 0.2, "distance" => 5.0]]) === "b", "slit focus is the trapped player with the lowest health");
check(DerpTactics::slitTarget([]) === null, "no trapped players means no slit target");
check(DerpTactics::derpFightWorthIt(0.9, 100, 10) && !DerpTactics::derpFightWorthIt(0.1, 10, 100), "derp fight expected value follows the same win-chance/loot/risk rule as other AI decisions");

// Chunk 2 pure services and rules (jackpot, AI production, spies,
// mercenaries, Raid Status, unified reputation, visible AI, Arcade,
// End, spawners, strongholds, Stellar Well). Standalone: php tests/chunk2.php
require_once __DIR__ . '/chunk2.php';

// Deception / middlemen / jackpot cap / parties / missing enchants /
// AI physical work / base defence (2026-12-11). Each file is standalone
// runnable too (php tests/<name>.php) and guards its check() helper.
require_once __DIR__ . '/jackpot-cap.php';
require_once __DIR__ . '/deception.php';
require_once __DIR__ . '/middlemen.php';
require_once __DIR__ . '/parties-teammodes.php';
require_once __DIR__ . '/director-alive.php';
require_once __DIR__ . '/enchants-missing.php';
require_once __DIR__ . '/ai-physical.php';
require_once __DIR__ . '/base-upgrades.php';

// Player-faction AI, living world, trade GUI, utility-item bases
// (2026-12-11 evening run). Each file is standalone runnable too
// (php tests/<name>.php) and guards its check() helper.
require_once __DIR__ . '/player-faction-ai.php';
require_once __DIR__ . '/living-world.php';
require_once __DIR__ . '/trade-gui.php';
require_once __DIR__ . '/utility-bases.php';
require_once __DIR__ . '/god-bow-lore.php';
require_once __DIR__ . '/scoreboard-chat.php';
require_once __DIR__ . '/screenshot-lore.php';
require_once __DIR__ . '/checkpoint1-ai.php';
require_once __DIR__ . '/checkpoint2.php';
require_once __DIR__ . '/checkpoint22.php';
require_once __DIR__ . '/checkpoint23.php';
require_once __DIR__ . '/checkpoint24.php';
require_once __DIR__ . '/ai-timing.php';
require_once __DIR__ . '/stage-a-intel.php';
require_once __DIR__ . '/stage-b.php';
require_once __DIR__ . '/stage-c.php';
require_once __DIR__ . '/stage-d.php';
require_once __DIR__ . '/reconciliation.php';
require_once __DIR__ . '/enchants-finish.php';

echo "ALL PRACTICE, BOT AND ENCHANTMENT DOMAIN TESTS PASSED" . PHP_EOL;
