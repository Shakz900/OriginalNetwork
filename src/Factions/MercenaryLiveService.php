<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\Location;

/**
 * Mercenaries actually fight (Checkpoint 2.1). Before this, a contract
 * was paper: money debited, loyalty rolled, no entity ever spawned.
 * Now each active contract with an online employer-faction member gets
 * a real Human beside them: equipped by class, targets the nearest
 * hostile player (not employer faction), chases predicted position,
 * hits in range, and follows MercenaryService::combatDecision —
 * cautious mercs retreat earlier, disloyal ones abandon at critical
 * health instead of dying for the employer. Kills are recorded on the
 * contract (loyalty rises); death ends the contract; expiry/betrayal
 * despawns. No online employer member = no entity (honest simulation:
 * the contract exists, nobody is pretending it fought).
 */
final class MercenaryLiveService{
    /** @var array<int, Human> contract id => entity */
    private array $entities = [];
    /** @var array<string, int> cooldown key => until */
    private array $cooldowns = [];

    public function tick(Main $plugin, int $now) : void{
        $mercs = $plugin->getMercenaries();
        if($mercs === null){ return; }
        $active = [];
        foreach($mercs->allContracts() as $contract){
            if(($contract["status"] ?? "") === "active"){ $active[(int)$contract["id"]] = $contract; }
        }
        // Despawn entities whose contract ended (expired/betrayed/terminated).
        foreach($this->entities as $id => $npc){
            if(!isset($active[$id]) || $npc->isClosed()){
                if(!$npc->isClosed()){ $npc->flagForDespawn(); }
                unset($this->entities[$id]);
            }
        }
        foreach($active as $id => $contract){
            $employer = (string)$contract["employer"];
            $anchor = $this->onlineEmployerMember($plugin, $employer);
            if($anchor === null){ continue; }
            $npc = $this->entities[$id] ?? null;
            if($npc === null || $npc->isClosed()){
                $npc = $this->spawn($plugin, $contract, $anchor);
                if($npc === null){ continue; }
                $this->entities[$id] = $npc;
            }
            if(!$npc->isAlive()){
                $mercs->terminate($id, $now, "killed");
                $plugin->getLogger()->info("Mercenary #" . $id . " (" . $contract["class"] . ") died fighting for " . $employer . ".");
                unset($this->entities[$id]);
                continue;
            }
            $this->fightTick($plugin, $mercs, $contract, $npc, $anchor, $now);
        }
    }

    private function onlineEmployerMember(Main $plugin, string $factionId) : ?Player{
        foreach($plugin->getServer()->getOnlinePlayers() as $player){
            $f = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($f !== null && (string)($f["faction_id"] ?? "") === $factionId){ return $player; }
        }
        return null;
    }

    private function spawn(Main $plugin, array $contract, Player $anchor) : ?Human{
        $pos = $anchor->getPosition();
        $skin = \Network\Core\Bots\BotMatchService::createRoleSkin(\Network\Core\Bots\BotMatchService::ROLE_CAPTAIN);
        $npc = new \Network\Core\Bots\BotHuman(new Location($pos->x + 2, $pos->y, $pos->z + 2, $anchor->getWorld(), 0.0, 0.0), $skin);
        $class = (string)$contract["class"];
        $npc->setNameTag("§6" . ucfirst($class) . " §7[merc #" . (int)$contract["id"] . "]");
        $npc->setNameTagAlwaysVisible(true);
        $armor = $npc->getArmorInventory();
        $def = MercenaryService::CLASSES[$class] ?? MercenaryService::CLASSES["grunt"];
        if($class === "guardian" || $class === "berserker"){
            $armor->setHelmet(VanillaItems::DIAMOND_HELMET());
            $armor->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
            $armor->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
            $armor->setBoots(VanillaItems::DIAMOND_BOOTS());
            $npc->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
        }elseif($class === "archer"){
            $armor->setHelmet(VanillaItems::IRON_HELMET());
            $armor->setChestplate(VanillaItems::IRON_CHESTPLATE());
            $armor->setLeggings(VanillaItems::IRON_LEGGINGS());
            $armor->setBoots(VanillaItems::IRON_BOOTS());
            $npc->getInventory()->setItem(0, VanillaItems::BOW());
            $npc->getInventory()->setItem(2, VanillaItems::ARROW()->setCount(64));
        }else{
            $armor->setHelmet(VanillaItems::IRON_HELMET());
            $armor->setChestplate(VanillaItems::IRON_CHESTPLATE());
            $armor->setLeggings(VanillaItems::IRON_LEGGINGS());
            $armor->setBoots(VanillaItems::IRON_BOOTS());
            $npc->getInventory()->setItem(0, VanillaItems::IRON_SWORD());
        }
        $npc->getInventory()->setItem(1, VanillaItems::SPLASH_POTION()->setCount(4));
        // 44 HP combat model, class health as a fraction of it.
        $max = max(20.0, min(44.0, (float)$def["health"] * 1.1));
        $npc->setMaxHealth((int)round($max));
        $npc->setHealth($npc->getMaxHealth());
        $npc->spawnToAll();
        return $npc;
    }

    private function fightTick(Main $plugin, MercenaryService $mercs, array $contract, Human $npc, Player $anchor, int $now) : void{
        $id = (int)$contract["id"];
        $traits = MercenaryService::traits((string)$contract["class"], (string)($contract["home"] ?? "freelance"), (string)$contract["employer"]);
        $healthRatio = $npc->getHealth() / max(1.0, $npc->getMaxHealth());
        $decision = MercenaryService::combatDecision($healthRatio, (int)($contract["loyalty"] ?? 70), $traits);
        if($decision === "abandon"){
            $mercs->terminate($id, $now, "deserted");
            $anchor->sendMessage("§6§lMERCENARIES §8>> §cYour " . $contract["class"] . " mercenary abandoned the contract rather than die for you.");
            $npc->flagForDespawn();
            unset($this->entities[$id]);
            return;
        }
        $pos = $npc->getPosition();
        if($decision === "heal"){
            $key = "heal" . $id;
            if($now >= ($this->cooldowns[$key] ?? 0)){
                $npc->setHealth(min($npc->getMaxHealth(), $npc->getHealth() + 8.0));
                $this->cooldowns[$key] = $now + 8;
            }
        }
        if($decision === "retreat"){
            $this->steer($npc, $anchor->getPosition()->x, $anchor->getPosition()->z, 0.29);
            return;
        }
        // Nearest hostile: online player not in the employer faction.
        $target = null; $best = 28.0;
        foreach($plugin->getServer()->getOnlinePlayers() as $player){
            if(!$player->isAlive() || $player->getWorld() !== $npc->getWorld()){ continue; }
            $f = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($f !== null && (string)($f["faction_id"] ?? "") === (string)$contract["employer"]){ continue; }
            $d = $pos->distance($player->getPosition());
            if($d < $best){ $best = $d; $target = $player; }
        }
        if($target instanceof Player){
            $tpos = $target->getPosition();
            $distance = hypot($tpos->x - $pos->x, $tpos->z - $pos->z);
            $velocity = $target->getMotion();
            $predicted = AiFactionBrain::predictPosition([$tpos->x, $tpos->y, $tpos->z], [$velocity->x * 20.0, 0.0, $velocity->z * 20.0], min(2.0, $distance / 6.0));
            $isArcher = (string)$contract["class"] === "archer";
            if($isArcher && $distance < 8.0){
                // Archer kites: back away while shooting.
                $this->steer($npc, $pos->x - ($tpos->x - $pos->x), $pos->z - ($tpos->z - $pos->z), 0.27);
            }else{
                $this->steer($npc, (float)$predicted[0], (float)$predicted[2], 0.27);
            }
            $akey = "atk" . $id;
            $range = $isArcher ? 18.0 : 3.2;
            if($distance <= $range && $now >= ($this->cooldowns[$akey] ?? 0)){
                $def = MercenaryService::CLASSES[(string)$contract["class"]] ?? MercenaryService::CLASSES["grunt"];
                $wasAlive = $target->isAlive();
                $target->attack(new EntityDamageByEntityEvent($npc, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 4.0 * (float)$def["damage"]));
                $this->cooldowns[$akey] = $now + 1;
                if($wasAlive && !$target->isAlive()){
                    $mercs->recordFight($id, true, 1, $now);
                    $anchor->sendMessage("§6§lMERCENARIES §8>> §aYour " . $contract["class"] . " mercenary killed §f" . $target->getName() . "§a.");
                }
            }
            return;
        }
        // No fight: stay near the employer anchor.
        $apos = $anchor->getPosition();
        if(hypot($apos->x - $pos->x, $apos->z - $pos->z) > 5.0){
            $this->steer($npc, $apos->x + 2.0, $apos->z, 0.25);
        }else{
            $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
        }
    }

    private function steer(Human $npc, float $tx, float $tz, float $speed) : void{
        $pos = $npc->getPosition();
        $dx = $tx - $pos->x; $dz = $tz - $pos->z;
        $distance = hypot($dx, $dz);
        if($distance <= 0.75){ $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0)); return; }
        $world = $npc->getWorld();
        $aheadX = (int)floor($pos->x + $dx / $distance);
        $aheadZ = (int)floor($pos->z + $dz / $distance);
        $feetY = (int)floor($pos->y);
        $jump = 0.0;
        if($world->getBlockAt($aheadX, $feetY, $aheadZ)->isSolid() && !$world->getBlockAt($aheadX, $feetY + 1, $aheadZ)->isSolid()){
            $jump = 0.42;
        }
        $npc->setMotion(new Vector3($dx / $distance * $speed, $jump > 0.0 ? $jump : $npc->getMotion()->y, $dz / $distance * $speed));
        $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
    }
    public function despawnAll() : void{
        foreach($this->entities as $npc){ if(!$npc->isClosed()){ $npc->close(); } }
        $this->entities = [];
    }
}
