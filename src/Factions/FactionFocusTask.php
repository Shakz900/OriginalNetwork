<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\Task;

/**
 * Re-applies the /f focus highlight (red dust-particle marker above the
 * target's head) and clears it from players who are no longer focused.
 * Runs every 5 seconds; particles are transient, so a missed tick just
 * means one quiet interval, never a stale marker.
 */
final class FactionFocusTask extends Task{
    public function __construct(private Main $plugin){}

    public function onRun() : void{
        $this->plugin->getFactionDiplomacy()->applyFocusHighlight();
    }
}
