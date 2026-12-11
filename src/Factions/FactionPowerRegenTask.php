<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\Task;

/**
 * Wiki (Factions Overview): power is a PER-PLAYER attribute — max 150, min -20, +1 every minute
 * even while offline, and -10 on death in any wilderness territory. Faction power is the sum of
 * members' power, plus the "Faction Power Boost" /f upgrade (up to +100).
 * That wiki model is now tracked by PlayerPowerService (per-player values, lazy offline regen),
 * ticked here alongside the legacy faction-level pool in FactionTerritoryService::regeneratePower()
 * (base 10, +2 per member, +progression bonus, -2 on death, floor 0, every 20 minutes). The pool
 * is deliberately NOT replaced: claim/overclaim checks still use it, because swapping in the
 * per-player sum (up to 150/member) would change claim capacity with no live verification.
 * This task runs every 24000 ticks (20 min); PlayerPowerService::regenerate() is elapsed-time
 * based, so the per-player +1/min rate is correct regardless of this cadence.
 */
final class FactionPowerRegenTask extends Task{
    public function __construct(private Main $plugin){}
    public function onRun() : void{
        $this->plugin->getFactionTerritory()->regeneratePower();
        $this->plugin->getPlayerPower()->regenerate();
    }
}
