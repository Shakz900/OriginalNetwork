<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * What an AI player can see about the world right now: health, gear,
 * nearby enemies/allies, whether its base is being raided, whether an
 * event is live, whether there is something to grind or sell. The owning
 * service builds this from the world each tick; the grind brain only
 * decides from it, so it stays testable without a server.
 */
final class BotWorldState{

    public function __construct(
        public readonly float $healthRatio,
        public readonly string $gearStage,
        public readonly float $gold,
        public readonly int $nearbyEnemies,
        public readonly int $nearbyAllies,
        public readonly float $nearestEnemyDistance,
        public readonly float $nearestEnemyHealth,
        public readonly float $nearestEnemyGear,
        public readonly float $ownGear,
        public readonly bool $baseUnderAttack,
        public readonly bool $eventActive,
        public readonly string $eventName,
        public readonly float $eventDistance,
        public readonly bool $grindTargetNearby,
        public readonly bool $inventoryFull,
        public readonly bool $hasUpgradeMaterials
    ){
    }
}
