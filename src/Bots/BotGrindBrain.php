<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * The grind -> gear -> God Sets -> PvP loop, as an activity state machine.
 * An AI player is never idle: it grinds mobs / mines, banks loot and
 * trades when full, upgrades at the Enchanter / Tinkerer / Alchemist when
 * it has materials, contests live events when geared, hunts when a fight
 * is winnable, and defends its base / regroups when it is not.
 *
 * Awareness is the input: the brain sees nearby enemies, low health,
 * numbers, events and raids — and a fight it cannot win is never taken
 * just because an enemy is near.
 */
final class BotGrindBrain{

    public const GRIND_MOBS = "grind_mobs";
    public const MINE = "mine";
    public const GEAR_UP = "gear_up";
    public const TRADE = "trade";
    public const HUNT = "hunt";
    public const CONTEST_EVENT = "contest_event";
    public const DEFEND_BASE = "defend_base";
    public const REGROUP = "regroup";

    public static function decide(BotWorldState $state, BotPersonality $personality, BotMemory $memory) : string{
        // Hurt first: a bot at low health regroups instead of feeding.
        if($state->healthRatio <= 0.25){
            return self::REGROUP;
        }
        // The base comes before everything else — unless too hurt to help.
        if($state->baseUnderAttack){
            return $state->healthRatio > 0.35 ? self::DEFEND_BASE : self::REGROUP;
        }
        // Live event, geared and healthy: go contest it.
        if($state->eventActive && $state->healthRatio > 0.6
            && BotGearProgression::gearScoreForStage($state->gearStage) >= BotGearProgression::gearScoreForStage(BotGearProgression::STAGE_DIAMOND)){
            return self::CONTEST_EVENT;
        }
        // Full inventory is dead weight: bank it and trade before grinding on.
        if($state->inventoryFull){
            return self::TRADE;
        }
        // Materials in hand and gear to build: visit the upgrade NPCs.
        if($state->hasUpgradeMaterials && $state->gearStage !== BotGearProgression::STAGE_GOD){
            return self::GEAR_UP;
        }
        // An enemy is close: only hunt if the fight is winnable. A grudge
        // target (someone who killed this bot) is worth hunting when the
        // numbers are even; a trap is never worth chasing into.
        if($state->nearbyEnemies > 0 && $state->nearestEnemyDistance <= 24.0){
            $assessment = BotFightPlanner::assessFight(
                $state->healthRatio,
                $state->ownGear,
                $state->nearestEnemyHealth,
                $state->nearestEnemyGear,
                $state->nearbyAllies,
                $state->nearbyEnemies
            );
            if($assessment["verdict"] === "fight"){
                return self::HUNT;
            }
            if($assessment["verdict"] === "retreat" || $assessment["verdict"] === "regroup"){
                return $state->nearbyAllies > 0 ? self::REGROUP : self::GRIND_MOBS;
            }
            // "bait": do not take the bait — keep grinding, let them come.
        }
        // Nothing pressing: grind, weighted by personality. Hunters drift
        // toward players, grinders stay on mobs and ore.
        if($personality->grindWeight() >= 0.7){
            return $state->grindTargetNearby ? self::GRIND_MOBS : self::MINE;
        }
        if($personality === BotPersonality::HUNTER && $state->nearbyEnemies > 0){
            return self::HUNT;
        }
        return $state->grindTargetNearby ? self::GRIND_MOBS : self::MINE;
    }
}
