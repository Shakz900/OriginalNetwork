<?php
declare(strict_types=1);

namespace Network\Core\Events;

use Network\Core\Main;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;

/**
 * Arcade live rules (wiki Arcade page):
 * - 1v1 side: a hit starts a duel and other nearby players are vanished
 *   from both duelists for the fight.
 * - Teams side: fights do NOT cloak other factions (nothing to do here).
 * - Holy White Scroll negation is 100% in the Arcade (enforced in
 *   HolyWhiteScrollListener, which asks ArcadeService::isInArcade).
 * - Players may enter the SafeZone while combat-tagged, but may not ender
 *   pearl INTO the SafeZone. The SafeZone is the arcade spawn area: pearl
 *   teleports landing within 32 blocks of the arcade safe spawn are
 *   cancelled. (The wiki does not publish a SafeZone radius; 32 blocks is
 *   a labelled PLUGIN DEFAULT.)
 */
final class ArcadeListener implements Listener{
    public const SAFE_ZONE_RADIUS = 32;

    public function __construct(private Main $plugin){}

    public function onDamage(EntityDamageByEntityEvent $event) : void{
        $victim = $event->getEntity();
        $damager = $event->getDamager();
        if(!$victim instanceof Player || !$damager instanceof Player){ return; }
        $arcade = $this->plugin->getArcade();
        if($arcade === null){ return; }
        $key = $arcade->startDuelOnHit($damager, $victim);
        if($key === null){ return; }
        // Vanish every other player in the Arcade from both duelists.
        foreach($this->plugin->getServer()->getOnlinePlayers() as $other){
            if($other === $damager || $other === $victim){ continue; }
            if(!$arcade->isInArcade($other)){ continue; }
            $damager->hidePlayer($other);
            $victim->hidePlayer($other);
        }
    }

    public function onDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        $arcade = $this->plugin->getArcade();
        if($arcade === null || !$arcade->isInArcade($player)){ return; }
        if(!$arcade->isDueling($player->getUniqueId()->toString())){ return; }
        $killer = $player->getLastDamageCause() instanceof EntityDamageByEntityEvent
            ? $player->getLastDamageCause()->getDamager()
            : null;
        if(!$killer instanceof Player){ return; }
        $arcade->endDuel($killer->getUniqueId()->toString(), $player->getUniqueId()->toString());
        $killer->sendMessage("§6§lARCADE §8>> §aYou won the 1v1. Rewards are waiting in §f/arcade collect§a.");
        // Un-vanish everyone for both players now the duel is over.
        foreach($this->plugin->getServer()->getOnlinePlayers() as $other){
            $killer->showPlayer($other);
            $player->showPlayer($other);
        }
    }

    /** @var array<string, array{at: float, x: float, y: float, z: float}> playerUuid => last pearl hit */
    private array $pearlHits = [];

    public function onPearlHit(ProjectileHitEvent $event) : void{
        $projectile = $event->getEntity();
        if(!$projectile instanceof EnderPearl){ return; }
        $owner = $projectile->getOwningEntity();
        if(!$owner instanceof Player){ return; }
        $ray = $event->getRayTraceResult();
        $hit = $ray !== null ? $ray->getHitVector() : $projectile->getPosition();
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
        // Axolotl 5.51.3 removed PlayerTeleportEvent (and CAUSE_ENDER_PEARL):
        // a teleport is a pearl teleport only when the same player's pearl
        // hit within the last 1.0s AND the destination is within 2 blocks
        // of the recorded hit vector (same pattern as DerpListener).
        if(microtime(true) - (float)$hit["at"] > 1.0){ return; }
        $to = $event->getTo();
        $dx = $to->x - (float)$hit["x"];
        $dy = $to->y - (float)$hit["y"];
        $dz = $to->z - (float)$hit["z"];
        if($dx * $dx + $dy * $dy + $dz * $dz > 4.0){ return; }
        $player = $entity;
        $arcade = $this->plugin->getArcade();
        if($arcade === null){ return; }
        if($to->getWorld()->getFolderName() !== ArcadeService::WORLD_NAME){ return; }
        $world = $this->plugin->getWorldRegistry()->ensureLoaded(ArcadeService::WORLD_NAME);
        $spawn = $world->getSafeSpawn();
        if($to->distance($spawn) <= self::SAFE_ZONE_RADIUS){
            $event->cancel();
            $player->sendMessage("§cYou cannot ender pearl into the Arcade SafeZone.");
        }
    }
}
