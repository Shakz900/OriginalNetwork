<?php

declare(strict_types=1);

/**
 * Minimal PocketMine scheduler/event stand-ins so tests/run.php can load
 * service classes that extend Task or implement Listener (EndMobSpawnerService,
 * FactionCampaignService, FilterService) without a Bedrock server.
 *
 * Guarded by class_exists/interface_exists(..., false): if the real
 * PocketMine class is ever loaded first, the stub is skipped and the real
 * class wins. Only the shape the services under test need is stubbed.
 */

namespace pocketmine\scheduler{
    if(!class_exists(Task::class, false)){
        abstract class Task{
            abstract public function onRun() : void;
        }
    }
}

namespace pocketmine\event{
    if(!interface_exists(Listener::class, false)){
        interface Listener{
        }
    }
}
