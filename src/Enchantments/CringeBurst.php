<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\entity\animation\FireworkParticlesAnimation;
use pocketmine\entity\object\FireworkRocket;
use pocketmine\item\FireworkRocketExplosion;
use pocketmine\world\sound\FireworkCrackleSound;

final class CringeBurst extends FireworkRocket{

    public function explode() : void{
        if($this->getExplosions() === []){
            return;
        }
        $this->broadcastAnimation(new FireworkParticlesAnimation($this));
        foreach($this->getExplosions() as $explosion){
            $this->broadcastSound($explosion->getType()->getExplosionSound());
            if($explosion->willTwinkle()){
                $this->broadcastSound(new FireworkCrackleSound());
            }
        }
    }
}
