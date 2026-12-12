<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Bots\BotMatchService;
use Network\Core\Main;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;

/**
 * Real CosmicPE summon enchants (wiki: Enchanting — Obsidian Guardians,
 * Robotic Ruse, Undead Ruse, Epidemic Carrier, Plague Carrier, Spirits).
 *
 * PocketMine has no Guardian/Spirit/Robot entities, so each enchant maps
 * to the closest real in-game entity, spawned for real and driven by the
 * summon tick (CosmicSummonTask, 1s):
 * - Obsidian Guardians -> Iron Golem (powerful, tanky; the dispatcher's
 *   AoE pull + slowness is the golem's wiki aura, kept alongside).
 * - Robotic Ruse -> Human NPC ("Robot") — no robot entity exists in
 *   PocketMine, so a Human NPC with the bot role skin is the closest
 *   real equivalent; the summon AI steers it onto enemies and attacks.
 * - Undead Ruse -> Zombie (native hostile AI, steered onto enemies).
 * - Epidemic / Plague Carrier -> Creeper (native AI; falls back to Zombie
 *   when the Creeper class is unavailable on the fork).
 * - Spirits -> Blaze (native AI; falls back to Skeleton) that also heals
 *   the holder and nearby allies — the wiki's "blazes that heal".
 *
 * Mob classes moved namespaces between PocketMine versions (flat
 * pocketmine\entity\Zombie vs pocketmine\entity\monster\walking\Zombie,
 * pocketmine\entity\IronGolem vs pocketmine\entity\golem\IronGolem), so
 * resolveMobClass() tries each layout and falls back to a Human guardian
 * rather than fataling on a fork that lacks the class.
 *
 * Native mobs attack any nearby player by default, so the tick re-points
 * each summon at the nearest ENEMY player (not the holder's faction) via
 * Entity::setTargetEntity() every second; Human summons are steered and
 * made to attack by the tick itself, so they never hit allies.
 *
 * Counts, health and durations are PLUGIN DEFAULTS — the wiki publishes
 * no numbers for these enchants. Max 3 active summons per holder.
 */
final class CosmicSummonService{
    /** PLUGIN DEFAULT: at most this many live summons per holder. */
    public const MAX_ACTIVE_PER_OWNER = 3;
    /** PLUGIN DEFAULT: summons last 30s. */
    public const DEFAULT_DURATION_SECONDS = 30;
    /** PLUGIN DEFAULT: a summon's melee hit deals 2 damage (1 heart), once per second. */
    public const SUMMON_MELEE_DAMAGE = 2.0;
    /** PLUGIN DEFAULT: summons look for enemies within 16 blocks. */
    public const TARGET_RADIUS = 16.0;

    /**
     * @var array<string, array{entity: string, count: int, health: float, duration: int, name: string, heal_allies: bool}>
     * entity: zombie|skeleton|spider|creeper|blaze|iron_golem|human
     */
    private const SPECS = [
        "obsidian_guardians" => ["entity" => "iron_golem", "count" => 1, "health" => 40.0, "duration" => 30, "name" => "§7Iron Guardian", "heal_allies" => false],
        "robotic_ruse" => ["entity" => "human", "count" => 1, "health" => 20.0, "duration" => 30, "name" => "§bRobot", "heal_allies" => false],
        "undead_ruse" => ["entity" => "zombie", "count" => 2, "health" => 20.0, "duration" => 30, "name" => "§cUndead Ruse Zombie", "heal_allies" => false],
        "epidemic_carrier" => ["entity" => "creeper", "count" => 2, "health" => 20.0, "duration" => 30, "name" => "§aStun Creeper", "heal_allies" => false],
        "plague_carrier" => ["entity" => "creeper", "count" => 2, "health" => 20.0, "duration" => 30, "name" => "§2Plague Creeper", "heal_allies" => false],
        "spirits" => ["entity" => "blaze", "count" => 1, "health" => 20.0, "duration" => 30, "name" => "§6Spirit Blaze", "heal_allies" => true],
    ];

    /** @var array<int, array{entity: Living, owner: string, owner_faction: string, expires_at: int, spawned_at: int, heal_allies: bool, last_attack: int}> entity runtime id => record */
    private array $summons = [];

    public function __construct(private Main $plugin){}

    /** Summon spec for an enchant id at a level, or null when it is not a summon enchant. Pure. */
    public static function specFor(string $id, int $level) : ?array{
        $spec = self::SPECS[$id] ?? null;
        if($spec === null){ return null; }
        $level = max(1, $level);
        // Hordes scale a little with level (PLUGIN DEFAULT): +1 zombie /
        // creeper per 2 levels, capped at 3 of one kind per proc.
        $count = $spec["count"];
        if(in_array($spec["entity"], ["zombie", "creeper"], true)){
            $count = min(3, $spec["count"] + intdiv($level - 1, 2));
        }
        return [
            "entity" => $spec["entity"],
            "count" => $count,
            "health" => $spec["health"],
            "duration" => $spec["duration"],
            "name" => $spec["name"],
            "heal_allies" => $spec["heal_allies"],
        ];
    }

    public static function isSummonEnchant(string $id) : bool{
        return isset(self::SPECS[$id]);
    }

    /**
     * Fully-qualified mob class for a spec entity kind, trying the flat
     * PocketMine namespace first (what this repo's outpost code uses) and
     * then the newer sub-namespaces. Returns null when the class does not
     * exist on this fork — the caller falls back to a Human guardian.
     */
    public static function resolveMobClass(string $kind) : ?string{
        $candidates = match($kind){
            "zombie" => [\pocketmine\entity\Zombie::class, \pocketmine\entity\monster\walking\Zombie::class],
            "skeleton" => [\pocketmine\entity\Skeleton::class, \pocketmine\entity\monster\walking\Skeleton::class],
            "spider" => [\pocketmine\entity\Spider::class, \pocketmine\entity\monster\walking\Spider::class],
            "creeper" => [\pocketmine\entity\Creeper::class, \pocketmine\entity\monster\walking\Creeper::class],
            "blaze" => [\pocketmine\entity\Blaze::class, \pocketmine\entity\monster\flying\Blaze::class],
            "iron_golem" => [\pocketmine\entity\IronGolem::class, \pocketmine\entity\golem\IronGolem::class],
            default => [],
        };
        foreach($candidates as $class){
            if(class_exists($class)){ return $class; }
        }
        return null;
    }

    /** Fallback entity kind when the spec's mob class is unavailable on this fork. */
    public static function fallbackEntity(string $kind) : string{
        return match($kind){
            "creeper", "blaze" => "zombie",
            "iron_golem", "human" => "human",
            default => "zombie",
        };
    }

    public function countActive(string $ownerUuid) : int{
        $count = 0;
        foreach($this->summons as $record){
            if($record["owner"] === $ownerUuid){ ++$count; }
        }
        return $count;
    }

    public function activeCount() : int{
        return count($this->summons);
    }

    /**
     * Spawn the enchant's summons next to $owner, pointed at $target when
     * one is given. Returns how many entities were actually spawned (0
     * when the id is not a summon enchant or the world cannot spawn).
     */
    public function summon(Human $owner, ?Living $target, string $enchantId, int $level) : int{
        $spec = self::specFor($enchantId, $level);
        if($spec === null){ return 0; }
        $ownerUuid = $owner instanceof Player ? $owner->getUniqueId()->toString() : "npc:" . $owner->getId();
        // Exterminator (wiki: Enchanting table): the three summon types
        // below are the ONLY ones it disables, and only for the specific
        // player that was hit. Every other summon still spawns.
        if(ExterminatorRules::isSuppressedEnchant($enchantId)
            && CosmicEnchantDispatcher::isSummonSuppressed($ownerUuid)){
            return 0;
        }
        $faction = $owner instanceof Player ? $this->plugin->getDatabase()->getFactionForPlayer($ownerUuid) : null;
        $ownerFaction = (string)($faction["faction_id"] ?? "");
        $world = $owner->getWorld();
        $base = $owner->getPosition();
        $spawned = 0;
        for($i = 0; $i < $spec["count"]; ++$i){
            // Enforce the per-holder cap: the oldest summon goes first.
            while($this->countActive($ownerUuid) >= self::MAX_ACTIVE_PER_OWNER){
                if(!$this->despawnOldest($ownerUuid)){ break; }
            }
            $angle = deg2rad(($i * 360.0 / max(1, $spec["count"])) + 30.0);
            $loc = new Location($base->x + cos($angle) * 1.5, $base->y, $base->z + sin($angle) * 1.5, $world, 0.0, 0.0);
            $entity = $this->createEntity($spec["entity"], $loc);
            if($entity === null){ continue; }
            $entity->setMaxHealth($spec["health"]);
            $entity->setHealth($spec["health"]);
            $entity->setNameTag($spec["name"] . " §7(" . (int)$spec["health"] . " HP)");
            $entity->setNameTagVisible(true);
            $entity->setNameTagAlwaysVisible(true);
            $entity->spawnToAll();
            if($target !== null && $target->isAlive()){
                $entity->setTargetEntity($target);
            }
            $now = time();
            $this->summons[$entity->getId()] = [
                "entity" => $entity,
                "owner" => $ownerUuid,
                "owner_faction" => $ownerFaction,
                "expires_at" => $now + $spec["duration"],
                "spawned_at" => $now,
                "heal_allies" => $spec["heal_allies"],
                "last_attack" => 0,
            ];
            ++$spawned;
        }
        return $spawned;
    }

    private function createEntity(string $kind, Location $loc) : ?Living{
        if($kind === "human"){
            return new \Network\Core\Bots\BotHuman($loc, BotMatchService::createRoleSkin(BotMatchService::ROLE_BOT));
        }
        $class = self::resolveMobClass($kind);
        if($class === null){
            $fallback = self::fallbackEntity($kind);
            if($fallback === "human"){
                return new \Network\Core\Bots\BotHuman($loc, BotMatchService::createRoleSkin(BotMatchService::ROLE_BOT));
            }
            $class = self::resolveMobClass($fallback);
            if($class === null){ return null; }
        }
        $entity = new $class($loc);
        return $entity instanceof Living ? $entity : null;
    }

    /** Despawn the holder's oldest summon. Returns false when they have none. */
    private function despawnOldest(string $ownerUuid) : bool{
        $oldestId = null;
        $oldestAt = PHP_INT_MAX;
        foreach($this->summons as $id => $record){
            if($record["owner"] === $ownerUuid && $record["spawned_at"] < $oldestAt){
                $oldestAt = $record["spawned_at"];
                $oldestId = $id;
            }
        }
        if($oldestId === null){ return false; }
        $this->closeSummon((int)$oldestId);
        return true;
    }

    private function closeSummon(int $id) : void{
        $record = $this->summons[$id] ?? null;
        if($record === null){ return; }
        unset($this->summons[$id]);
        $entity = $record["entity"];
        if(!$entity->isClosed()){ $entity->close(); }
    }

    /** Despawn every summon (all holders when $ownerUuid is null). */
    public function despawnAll(?string $ownerUuid = null) : void{
        foreach(array_keys($this->summons) as $id){
            if($ownerUuid === null || $this->summons[$id]["owner"] === $ownerUuid){
                $this->closeSummon((int)$id);
            }
        }
    }

    /**
     * 1s tick: expire old summons, drop summons whose holder left/died,
     * steer every summon onto the nearest enemy (never an ally), drive
     * Human summons into melee range, and heal allies for spirit summons.
     */
    public function tick() : void{
        $now = time();
        foreach(array_keys($this->summons) as $id){
            $record = $this->summons[$id] ?? null;
            if($record === null){ continue; }
            $entity = $record["entity"];
            if($entity->isClosed() || !$entity->isAlive() || $now >= $record["expires_at"]){
                $this->closeSummon((int)$id);
                continue;
            }
            $owner = $this->ownerPlayer($record["owner"]);
            if($owner === null || !$owner->isAlive()){
                $this->closeSummon((int)$id);
                continue;
            }
            $enemy = $this->nearestEnemy($entity, $record["owner_faction"]);
            if($entity instanceof Human && !$entity instanceof Player){
                $this->driveHuman($entity, $enemy, $now, (int)$id);
            }elseif($enemy !== null){
                $entity->setTargetEntity($enemy);
            }else{
                $entity->setTargetEntity(null);
            }
            if($record["heal_allies"]){
                $this->healAllies($owner, $record["owner_faction"]);
            }
        }
    }

    private function ownerPlayer(string $ownerUuid) : ?Player{
        if(str_starts_with($ownerUuid, "npc:")){ return null; }
        try{
            $player = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($ownerUuid));
        }catch(\Throwable){
            return null;
        }
        return $player instanceof Player ? $player : null;
    }

    /** Nearest living enemy player to $from within TARGET_RADIUS, or null. Same-faction players are never enemies. */
    private function nearestEnemy(Living $from, string $ownerFaction) : ?Player{
        $best = null;
        $bestDist = self::TARGET_RADIUS * self::TARGET_RADIUS;
        foreach($from->getWorld()->getPlayers() as $player){
            if(!$player->isAlive()){ continue; }
            if($ownerFaction !== ""){
                $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
                if(($faction["faction_id"] ?? null) === $ownerFaction){ continue; }
            }
            $dist = $player->getPosition()->distanceSquared($from->getPosition());
            if($dist < $bestDist){
                $bestDist = $dist;
                $best = $player;
            }
        }
        return $best;
    }

    /**
     * Steer a Human summon: walk at the enemy, face it, and melee once a
     * second inside 2.5 blocks. Without an enemy it stands its ground.
     */
    private function driveHuman(Human $summon, ?Player $enemy, int $now, int $recordId) : void{
        if($enemy === null){ return; }
        $from = $summon->getPosition();
        $to = $enemy->getPosition();
        $dx = $to->x - $from->x;
        $dz = $to->z - $from->z;
        $distSq = $dx * $dx + $dz * $dz;
        $len = max(0.001, sqrt($distSq));
        if(method_exists($summon, "lookAt")){
            $summon->lookAt(new Vector3($to->x, $to->y + 1.0, $to->z));
        }
        if($distSq > 2.5 * 2.5){
            $motion = $summon->getMotion();
            $summon->setMotion(new Vector3(($dx / $len) * 0.35, $motion->y, ($dz / $len) * 0.35));
            return;
        }
        $last = (int)($this->summons[$recordId]["last_attack"] ?? 0);
        if($now - $last < 1){ return; }
        $this->summons[$recordId]["last_attack"] = $now;
        $enemy->attack(new EntityDamageByEntityEvent($summon, $enemy, EntityDamageEvent::CAUSE_ENTITY_ATTACK, self::SUMMON_MELEE_DAMAGE));
    }

    /** Spirit summons heal the holder and same-faction allies within 8 blocks by 1 HP per tick. */
    private function healAllies(Player $owner, string $ownerFaction) : void{
        foreach($owner->getWorld()->getPlayers() as $player){
            if(!$player->isAlive() || $player->getPosition()->distanceSquared($owner->getPosition()) > 64.0){ continue; }
            if($player !== $owner && $ownerFaction !== ""){
                $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
                if(($faction["faction_id"] ?? null) !== $ownerFaction){ continue; }
            }
            if($player->getHealth() < $player->getMaxHealth()){
                $player->setHealth(min($player->getMaxHealth(), $player->getHealth() + 1.0));
            }
        }
    }
}
