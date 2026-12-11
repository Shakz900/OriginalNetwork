<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use pocketmine\scheduler\Task;

/** 1s tick for CosmicPE summon enchants: expiry, steering, melee, spirit healing. */
final class CosmicSummonTask extends Task{
    public function __construct(private Main $plugin){}

    public function onRun() : void{
        $this->plugin->getCosmicSummons()->tick();
    }
}
