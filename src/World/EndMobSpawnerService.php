<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Bots\BotMatchService;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\World;

/**
 * End mob spawner: the End's grinding loop (wiki "The End").
 *
 * Wiki facts: the End is built for PvP and grinding, and "killing End
 * monsters shortens the End Envoy timer". PocketMine core has no vanilla
 * Enderman/End mob entities, so End monsters are Human NPCs (like the
 * warzone bosses and Undead Guardians) spawned around a monster-spawner
 * block placed on the island by EndService. Each kill is reported to
 * EndService::recordEndMonsterKill(), which shortens the End Envoy timer
 * by 60 ticks (3 s, PLUGIN DEFAULT) — the hook that was uncalled before.
 *
 * PLUGIN DEFAULTS (the wiki gives no numbers): a mob spawns every 10 s
 * while at least one player is in the End, at most 8 alive at once, from
 * the table below (Enderman-style "End Stalker" most common). Mobs chase
 * the nearest End player, melee for their table damage, and drop an
 * ender pearl plus a little XP on death.
 */
final class EndMobSpawnerService extends Task implements Listener{
    /** Spawn attempt every 10 s. */
    public const SPAWN_INTERVAL_TICKS = 200;
    /** PLUGIN DEFAULT: at most 8 End mobs alive at once. */
    public const MAX_ALIVE = 8;
    /** PLUGIN DEFAULT: mobs spawn within 25 blocks of the spawner block. */
    public const SPAWN_RADIUS = 25;

    /**
     * Mob table: key => [name, hp, damage, weight, xp].
     * @var array<string, array{name: string, hp: float, damage: float, weight: int, xp: int}>
     */
    public const MOB_TYPES = [
        "end_stalker" => ["name" => "End Stalker", "hp" => 20.0, "damage" => 4.0, "weight" => 55, "xp" => 5],
        "end_crawler" => ["name" => "End Crawler", "hp" => 12.0, "damage" => 3.0, "weight" => 30, "xp" => 5],
        "end_brute" => ["name" => "End Brute", "hp" => 40.0, "damage" => 6.0, "weight" => 15, "xp" => 10],
    ];

    private int $tick = 0;
    private int $nextSpawnTick = 0;
    /** @var array<int, array{npc: Human, type: string, next_attack: int}> tracked mobs by entity id. */
    private array $mobs = [];

    public function __construct(private Main $plugin, private EndService $end){}

    /** Mob type keys in the table. */
    public static function mobTypeIds() : array{ return array_keys(self::MOB_TYPES); }

    /** Weighted mob-type pick (pure). */
    public static function pickMobType() : string{
        $total = 0;
        foreach(self::MOB_TYPES as $def){ $total += (int) $def["weight"]; }
        $roll = random_int(1, $total);
        foreach(self::MOB_TYPES as $id => $def){
            $roll -= (int) $def["weight"];
            if($roll <= 0){ return $id; }
        }
        return "end_stalker";
    }

    /** Mobs currently alive and tracked. */
    public function aliveCount() : int{
        $count = 0;
        foreach($this->mobs as $entry){
            $npc = $entry["npc"];
            if(!$npc->isClosed() && $npc->isAlive()){ ++$count; }
        }
        return $count;
    }

    /** The spawner block position on the End island, or null before the End is ready. */
    public function getSpawnerPosition() : ?Vector3{
        $world = $this->end->getEndWorld();
        if($world === null || !$this->end->isReady()){ return null; }
        $spawn = $world->getSpawnLocation();
        return new Vector3($spawn->x + 10, (float) $this->end->getFloorY() + 1, $spawn->z);
    }

    public function onRun() : void{
        ++$this->tick;
        $this->sweepDead();
        $world = $this->end->getEndWorld();
        if($world === null || !$this->end->isReady()){ return; }
        $this->tickMobs();
        if($this->tick < $this->nextSpawnTick){ return; }
        $this->nextSpawnTick = $this->tick + self::SPAWN_INTERVAL_TICKS;
        if(!$this->anyPlayerInEnd($world)){ return; }
        if($this->aliveCount() >= self::MAX_ALIVE){ return; }
        $this->spawnMob($world);
    }

    private function anyPlayerInEnd(World $world) : bool{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() === $world && $player->isAlive()){ return true; }
        }
        return false;
    }

    /** Spawn one mob near the spawner block. False when the End is not ready. */
    public function spawnMob(World $world) : bool{
        $spawner = $this->getSpawnerPosition();
        if($spawner === null){ return false; }
        $type = self::pickMobType();
        $def = self::MOB_TYPES[$type];
        $angle = deg2rad(random_int(0, 359));
        $radius = random_int(3, self::SPAWN_RADIUS);
        $x = $spawner->x + cos($angle) * $radius;
        $z = $spawner->z + sin($angle) * $radius;
        $npc = new \Network\Core\Bots\BotHuman(new Location($x, (float) $this->end->getFloorY() + 1, $z, $world, 0.0, 0.0), BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag("§5" . $def["name"] . " §7[§c" . (int) $def["hp"] . " HP§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth((int)round($def["hp"]));
        $npc->setHealth((float) $def["hp"]);
        $npc->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
        $npc->spawnToAll();
        $this->mobs[$npc->getId()] = ["npc" => $npc, "type" => $type, "next_attack" => 0];
        return true;
    }

    /**
     * Sweep dead tracked mobs: drop their loot, credit the killer's XP, and
     * — the envoy loop — shorten the End Envoy timer via the existing hook.
     */
    private function sweepDead() : void{
        foreach($this->mobs as $id => $entry){
            $npc = $entry["npc"];
            if(!$npc->isClosed() && $npc->isAlive()){ continue; }
            unset($this->mobs[$id]);
            if($npc->isClosed()){ continue; }
            $killer = null;
            $cause = $npc->getLastDamageCause();
            if($cause instanceof EntityDamageByEntityEvent){
                $damager = $cause->getDamager();
                if($damager instanceof Player){ $killer = $damager; }
            }
            $world = $npc->getWorld();
            $pos = $npc->getPosition();
            $world->dropItem($pos, VanillaItems::ENDER_PEARL()->setCount(random_int(1, 2)));
            $def = self::MOB_TYPES[$entry["type"]] ?? self::MOB_TYPES["end_stalker"];
            if($killer !== null){
                $killer->getXpManager()->addXp((int) $def["xp"]);
            }
            // The wiki loop: killing an End monster shortens the End Envoy timer.
            $this->end->recordEndMonsterKill($killer);
        }
    }

    /** Chase the nearest End player and melee — the same boss-chase pattern as the dragon. */
    public function tickMobs() : void{
        $world = $this->end->getEndWorld();
        if($world === null){ return; }
        foreach($this->mobs as $id => $entry){
            $npc = $entry["npc"];
            if($npc->isClosed() || !$npc->isAlive()){ continue; }
            $def = self::MOB_TYPES[$entry["type"]] ?? self::MOB_TYPES["end_stalker"];
            $target = null;
            $best = INF;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld() !== $world || !$player->isAlive()){ continue; }
                $dist = $npc->getPosition()->distanceSquared($player->getPosition());
                if($dist < $best){ $best = $dist; $target = $player; }
            }
            if($target === null){
                $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
                continue;
            }
            $dx = $target->getPosition()->x - $npc->getPosition()->x;
            $dz = $target->getPosition()->z - $npc->getPosition()->z;
            $distance = sqrt($dx * $dx + $dz * $dz);
            if($distance > 0.01){
                $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
                $speed = $distance > 3.2 ? 0.32 : 0.0;
                $npc->setMotion(new Vector3(($dx / $distance) * $speed, $npc->getMotion()->y, ($dz / $distance) * $speed));
            }
            if($distance <= 3.2 && $this->tick >= (int) $entry["next_attack"]){
                $target->attack(new EntityDamageByEntityEvent($npc, $target, \pocketmine\event\entity\EntityDamageEvent::CAUSE_ENTITY_ATTACK, (float) $def["damage"]));
                $this->mobs[$id]["next_attack"] = $this->tick + 25;
            }
        }
    }
}
