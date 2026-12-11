<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\entity\Human;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\event\Listener;

final class CringeBowListener implements Listener{

    public function __construct(){
        CringeArrow::validateRuntimeCompatibility();
    }

    public function onBowShoot(EntityShootBowEvent $event) : void{
        $shooter = $event->getEntity();
        $projectile = $event->getProjectile();
        if(!$shooter instanceof Human || !$projectile instanceof Arrow){
            return;
        }
        if(!CringeRules::shouldReplace(CosmicEnchantItemCodec::readItem($event->getBow()))){
            return;
        }

        $firework = new CringeArrow($projectile->getLocation(), $shooter, $projectile->isCritical());
        // Copy everything a real arrow needs: motion, damage, knockback,
        // critical (constructor), owner (constructor), fire state.
        // Gravity/drag are class-level Arrow physics, identical for both.
        // Pickup is deliberately NONE: a firework arrow cannot be picked
        // up as a normal arrow afterwards.
        $firework->setMotion($projectile->getMotion());
        $firework->setBaseDamage($projectile->getBaseDamage());
        $firework->setPunchKnockback($projectile->getPunchKnockback());
        if($projectile->isOnFire()){
            $firework->setOnFire($projectile->getFireTicks() > 0 ? (int)ceil($projectile->getFireTicks() / 20) : 1);
        }
        $firework->setPickupMode(Arrow::PICKUP_NONE);
        $event->setProjectile($firework);
    }
}
