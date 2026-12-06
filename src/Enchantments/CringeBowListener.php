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
        $level = CosmicEnchantItemCodec::readItem($event->getBow())["cringe"] ?? 0;
        if($level < 1){
            return;
        }

        $firework = new CringeArrow($projectile->getLocation(), $shooter, $projectile->isCritical());
        $firework->setMotion($projectile->getMotion());
        $firework->setBaseDamage($projectile->getBaseDamage());
        $firework->setPunchKnockback($projectile->getPunchKnockback());
        $firework->setPickupMode(Arrow::PICKUP_NONE);
        $event->setProjectile($firework);
    }
}
