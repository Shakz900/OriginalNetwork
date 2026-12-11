<?php

declare(strict_types=1);

namespace Network\Core\World;

use Ramsey\Uuid\Uuid;
use Network\Core\Main;
use Network\Core\NPC\NpcChatterService;
use pocketmine\math\Vector3;
use pocketmine\scheduler\Task;
use pocketmine\world\particle\EndermanTeleportParticle;
use pocketmine\world\particle\FlameParticle;
use pocketmine\world\particle\HappyVillagerParticle;
use pocketmine\world\Position;
use pocketmine\world\sound\XpCollectSound;
use pocketmine\world\World;
use Throwable;

/**
 * Ambient life for the spawn spaceship (factions world).
 *
 * A repeating Task — schedule it every PERIOD_TICKS (200 ticks = 10s)
 * from Main, like ScoreboardService. Each tick does exactly ONE small
 * ambient thing, rotating by phase, and only for online players who are
 * actually in the spawn world:
 *
 * - Phase 0: a small happy-villager sparkle ring around the spawn beacon.
 * - Phase 1: portal shimmer + a couple of flames at the drop shaft.
 * - Phase 2: contextual tips (NpcChatterService::hintFor), at most one
 *   per player every TIP_INTERVAL_SECONDS (300s), with a single soft
 *   XP-collect ding when a tip is actually sent — never constant noise.
 *
 * Cheap by design: at most MAX_PARTICLES_PER_TICK particles per tick,
 * no titles, no broadcasts, no per-tick chat. Positions are derived from
 * the world's safe spawn, never invented coordinates: the beacon sits on
 * the deck under spawn and the drop shaft is the 3x3 deck opening at
 * deck level, centred 3 blocks south of spawn (FactionCampaignService::
 * buildHub() cuts the shaft at x -1..1, z +2..+4 and spawn sits 3 blocks
 * above the deck).
 */
final class SpawnLifeService extends Task{

    /** Run every 200 ticks (10 seconds). */
    public const PERIOD_TICKS = 200;

    /** Minimum seconds between tips for the same player. */
    public const TIP_INTERVAL_SECONDS = 300;

    /** Hard cap on particles spawned in a single tick. */
    public const MAX_PARTICLES_PER_TICK = 12;

    /** Phases rotate 0 -> 1 -> 2 -> 0 ... */
    public const PHASE_COUNT = 3;

    private int $tick = 0;

    /** @var array<string, int> uuid => unix timestamp of last tip sent */
    private array $lastTipAt = [];

    public function __construct(
        private Main $plugin,
        private ?NpcChatterService $chatter = null,
    ){
        $this->chatter ??= new NpcChatterService();
    }

    public function getTick() : int{
        return $this->tick;
    }

    /** Phase for a tick counter (0 = beacon, 1 = shaft, 2 = tips). */
    public static function phaseForTick(int $tick) : int{
        return (($tick % self::PHASE_COUNT) + self::PHASE_COUNT) % self::PHASE_COUNT;
    }

    /** Whether $uuid is due a tip at $now (unix seconds). */
    public function shouldTip(string $uuid, int $now) : bool{
        $last = $this->lastTipAt[$uuid] ?? null;
        return $last === null || ($now - $last) >= self::TIP_INTERVAL_SECONDS;
    }

    public function markTipped(string $uuid, int $now) : void{
        $this->lastTipAt[$uuid] = $now;
    }

    public function getLastTipAt(string $uuid) : ?int{
        return $this->lastTipAt[$uuid] ?? null;
    }

    /** Drop-shaft centre relative to the safe spawn (see class docblock). */
    public static function dropShaftOffset() : Vector3{
        return new Vector3(0.0, -2.0, 3.0);
    }

    public function onRun() : void{
        try{
            $this->tick();
        }catch(Throwable $exception){
            $this->plugin->getLogger()->warning("SpawnLifeService tick failed: " . $exception->getMessage());
        }
    }

    private function tick() : void{
        ++$this->tick;
        $world = $this->plugin->getWorldRegistry()->getLoadedWorld("factions");
        if($world === null){
            return;
        }
        $players = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->isOnline() && $player->getWorld() === $world){
                $players[] = $player;
            }
        }
        if($players === []){
            return;
        }
        $spawn = $world->getSafeSpawn();
        match(self::phaseForTick($this->tick)){
            0 => $this->beaconSparkle($world, $spawn),
            1 => $this->shaftShimmer($world, $spawn),
            default => $this->sendTips($world, $players),
        };
    }

    /**
     * Phase 0: 8 happy-villager particles in a ring around the spawn
     * point, 1 block above the deck. Offsets come from the tick counter
     * (deterministic drift), not randomness.
     */
    private function beaconSparkle(World $world, Position $spawn) : void{
        for($i = 0; $i < 8; ++$i){
            $angle = deg2rad(($i * 45) + ($this->tick * 6));
            $world->addParticle($spawn->add(cos($angle) * 1.5, 1.0, sin($angle) * 1.5), new HappyVillagerParticle());
        }
    }

    /**
     * Phase 1: portal shimmer at the drop shaft (6 particles) plus 2
     * flames at its gold rim, marking the way down to the Warzone.
     */
    private function shaftShimmer(World $world, Position $spawn) : void{
        $shaft = $spawn->add(self::dropShaftOffset()->x, self::dropShaftOffset()->y, self::dropShaftOffset()->z);
        for($i = 0; $i < 6; ++$i){
            $angle = deg2rad(($i * 60) + ($this->tick * 10));
            $world->addParticle($shaft->add(cos($angle) * 1.0, 0.5, sin($angle) * 1.0), new EndermanTeleportParticle());
        }
        $world->addParticle($shaft->add(-2.0, 0.0, -1.0), new FlameParticle());
        $world->addParticle($shaft->add(2.0, 0.0, 1.0), new FlameParticle());
    }

    /**
     * Phase 2: one contextual hint per due player (NpcChatterService::
     * hintFor), at most one soft ding per tick — played once, at the
     * first tipped player's position, only when a tip was actually sent.
     * Also prunes tip timestamps for players who have logged off.
     */
    private function sendTips(World $world, array $players) : void{
        $now = time();
        $dinged = false;
        foreach($players as $player){
            $uuid = $player->getUniqueId()->toString();
            if(!$this->shouldTip($uuid, $now)){
                continue;
            }
            $player->sendMessage($this->chatter->hintFor($player, $this->plugin));
            $this->markTipped($uuid, $now);
            if(!$dinged){
                $world->addSound($player->getPosition(), new XpCollectSound());
                $dinged = true;
            }
        }
        foreach(array_keys($this->lastTipAt) as $uuid){
            if($this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($uuid)) === null){
                unset($this->lastTipAt[$uuid]);
            }
        }
    }
}
