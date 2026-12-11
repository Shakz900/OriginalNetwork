<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerMoveEvent;

/**
 * Walk-through End portals (PlayerMoveEvent).
 *
 * - Stepping into the obsidian entry portal in the factions world (built by
 *   EndService::ensureSpawnPortal(), east of the warzone spawn) teleports
 *   the player to the End (milestone-gated by EndService::sendToEnd()).
 * - Stepping into the obsidian exit gate on the End island teleports the
 *   player back to the factions-world spawn.
 *
 * Detection is by portal bounds (EndPortalRules), not by block type, so it
 * keeps working even if the runtime lacks an End Portal block. A 3-second
 * per-player cooldown stops a teleport from bouncing back and forth.
 */
final class EndPortalListener implements Listener{
    /** PLUGIN DEFAULT: seconds between portal teleports for one player. */
    public const TELEPORT_COOLDOWN_SECONDS = 3;

    /** @var array<string, int> player uuid => last portal teleport (unix). */
    private array $lastTeleport = [];

    /** @var array<string, int> player uuid => stood-still-since (unix, exit portal only). */
    private array $stoodStillSince = [];

    public function __construct(private Main $plugin){}

    public function onPlayerMove(PlayerMoveEvent $event) : void{
        $player = $event->getPlayer();
        if(!$player->isAlive()){ return; }
        $to = $event->getTo();
        $end = $this->plugin->getEndService();
        $worldName = $player->getWorld()->getFolderName();
        $factionsName = $this->plugin->getWorldRegistry()->getWorldName("factions");
        $endName = $this->plugin->getWorldRegistry()->getWorldName("end");
        $bounds = null;
        $direction = null;
        if($worldName === $factionsName){
            $bounds = $end->getEntryPortalBounds();
            $direction = "enter";
        }elseif($worldName === $endName){
            $bounds = $end->getExitPortalBounds();
            $direction = "exit";
        }
        if($bounds === null || $direction === null){ return; }
        $uuid = $player->getUniqueId()->toString();
        $now = time();
        if(!EndPortalRules::containsBlock($bounds, (int) floor($to->x), (int) floor($to->y), (int) floor($to->z))){
            unset($this->stoodStillSince[$uuid]);
            return;
        }
        if($direction === "exit"){
            // Wiki (End page): the exit portal needs 20 ticks standing
            // still, no damage taken, and not combat-tagged. Standing
            // still is tracked here: any movement resets the 1-second
            // (20-tick) stand timer. Damage and combat tags share one
            // clock — taking PvP damage tags you for 15s (CombatTagService).
            $from = $event->getFrom();
            $moved = abs($to->x - $from->x) > 0.01 || abs($to->y - $from->y) > 0.01 || abs($to->z - $from->z) > 0.01;
            if($moved){ $this->stoodStillSince[$uuid] = $now; }
            $this->stoodStillSince[$uuid] ??= $now;
            $tags = $this->plugin->getCombatTags();
            if($tags !== null && $tags->isTagged($uuid, $now)){
                $player->sendMessage("§5The End §8>> §cYou are combat-tagged — wait §f" . $tags->remaining($uuid, $now) . "s §cbefore using the exit portal.");
                return;
            }
            if($now - (int)$this->stoodStillSince[$uuid] < 1){
                return; // still standing still — the 20-tick timer is running
            }
        }
        if(($this->lastTeleport[$uuid] ?? 0) + self::TELEPORT_COOLDOWN_SECONDS > $now){ return; }
        $this->lastTeleport[$uuid] = $now;
        unset($this->stoodStillSince[$uuid]);
        if($direction === "enter"){
            $end->sendToEnd($player);
        }else{
            $end->sendToSpawn($player);
        }
    }
}
