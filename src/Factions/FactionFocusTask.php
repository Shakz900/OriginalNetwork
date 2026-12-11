<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\Task;

/**
 * Re-applies the /f focus highlight (GLOWING, visible through walls) and
 * clears it from players who are no longer focused. Runs every 5 seconds;
 * the effect lasts 10s so a missed tick never leaves a stale glow.
 */
final class FactionFocusTask extends Task{
    public function __construct(private Main $plugin){}

    public function onRun() : void{
        $this->plugin->getFactionDiplomacy()->applyFocusHighlight();
    }
}
