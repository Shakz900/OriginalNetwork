<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\event\Listener;
use pocketmine\player\Player;

/**
 * Ender-pearl block for Warzone-Edge derps (spec: anti-escape rules).
 *
 * No pearl escape from inside the shaft/chamber: a pearl thrown from
 * inside a derp that would land outside is cancelled, and a pearl thrown
 * from outside that would land inside the shaft is cancelled. Any other
 * pearl teleport is unaffected. The tripwire/fence layers are the visible
 * representation; this listener is the enforcement, because in vanilla a
 * pearl passes through string and open fence gates.
 *
 * Axolotl 5.51.3 removed PlayerTeleportEvent (and with it
 * CAUSE_ENDER_PEARL): every teleport now fires EntityTeleportEvent with no
 * cause. This listener instead matches the pearl to its teleport exactly:
 * EnderPearl::onHit() teleports the owner in the same tick that
 * ProjectileHitEvent fires, so a teleport is a pearl teleport only when
 * the same player's pearl hit within the last 1.0s AND the destination is
 * within 2 blocks of the recorded hit vector. Warps, /f home, /tpa and
 * other teleports can never match both conditions, so they are never
 * blocked by mistake.
 */
final class DerpListener implements Listener{
    public function __construct(private Main $plugin){}

    /** @var array<string, array{at: float, x: float, y: float, z: float}> playerUuid => last pearl hit */
    private array $pearlHits = [];

    public function onPearlHit(ProjectileHitEvent $event) : void{
        $projectile = $event->getEntity();
        if(!$projectile instanceof EnderPearl){ return; }
        $owner = $projectile->getOwningEntity();
        if(!$owner instanceof Player){ return; }
        $hit = $event->getRayTraceResult()->getHitVector();
        $this->pearlHits[$owner->getUniqueId()->toString()] = [
            "at" => microtime(true), "x" => $hit->x, "y" => $hit->y, "z" => $hit->z,
        ];
    }

    public function onTeleport(EntityTeleportEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof Player){ return; }
        $uuid = $entity->getUniqueId()->toString();
        $hit = $this->pearlHits[$uuid] ?? null;
        if($hit === null){ return; }
        unset($this->pearlHits[$uuid]);
        if(microtime(true) - (float)$hit["at"] > 1.0){ return; }
        $to = $event->getTo();
        $dx = $to->x - (float)$hit["x"];
        $dy = $to->y - (float)$hit["y"];
        $dz = $to->z - (float)$hit["z"];
        if($dx * $dx + $dy * $dy + $dz * $dz > 4.0){ return; }
        $player = $entity;
        $derps = $this->plugin->getDerps();
        $from = $event->getFrom();
        foreach($derps->derps() as $derp){
            if(($derp["world"] ?? "") !== DerpService::WORLD_NAME){ continue; }
            if(DerpRules::pearlBlocked([$from->x, $from->y, $from->z], [$to->x, $to->y, $to->z], $derp)){
                $event->cancel();
                $player->sendMessage("§cEnder pearls cannot cross the derp shaft — the tripwire and fence layers catch them.");
                return;
            }
        }
    }
}
