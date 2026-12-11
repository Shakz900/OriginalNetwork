<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\player\Player;

/** PvP damage tags both parties for 15 seconds (see CombatTagService). */
final class CombatTagListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onDamage(EntityDamageByEntityEvent $event) : void{
        $victim = $event->getEntity();
        $damager = $event->getDamager();
        if(!$victim instanceof Player || !$damager instanceof Player){ return; }
        if($event->isCancelled()){ return; }
        $tags = $this->plugin->getCombatTags();
        if($tags === null){ return; }
        $tags->tag($victim->getUniqueId()->toString());
        $tags->tag($damager->getUniqueId()->toString());
    }
}
