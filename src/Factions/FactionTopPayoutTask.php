<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\Task;

final class FactionTopPayoutTask extends Task{
    public function __construct(private Main $plugin){}
    public function onRun() : void{
        $this->plugin->getFactionTerritory()->payTopRewards();
    }
}
