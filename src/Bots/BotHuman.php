<?php
declare(strict_types=1);

namespace Network\Core\Bots;

use pocketmine\entity\Human;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;

final class BotHuman extends Human{

    public function __construct(Location $location, Skin $skin){
        parent::__construct($location, $skin);
    }

    public function attack(EntityDamageEvent $source) : void{
        if($this->isClosed() || !$this->isAlive()){
            $source->cancel();
            return;
        }
        parent::attack($source);
    }

    public function setHealth(float $amount) : void{
        if($this->isClosed()){
            return;
        }
        parent::setHealth($amount);
    }
}

