<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Bots\BotMatchService;
use Network\Core\Economy\ItemCodec;
use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;

/**
 * Fallen Heroes — player-spawned mini-bosses in the Warzone
 * (wiki: wiki.cosmicpe.me/wiki/Kits#Fallen_Heros).
 *
 * A player uses a Fallen Hero spawn item (from the Quest Master shop, or an
 * admin) in the Warzone; a Human NPC spawns with a kit loadout and fights
 * nearby players. On death its gear or gem drops on the ground (stealable,
 * per wiki): Mystery heroes roll 50% gem / 50% gear, specific heroes 20%
 * gem / 80% gear. After 90 seconds without taking damage the hero
 * de-spawns and its spawn item returns to the spawner's /collect stash.
 */
final class FallenHeroService extends Task{

    /**
     * Active heroes, keyed by entity id:
     * npc, type, kit (rolled G-Kit name for mystery heroes), spawner uuid/name,
     * last_damage_at (unix), last_health, next_attack_tick, dead.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $heroes = [];
    private int $tick = 0;

    public function __construct(private Main $plugin){}

    /** Active heroes for /fallenhero list. */
    public function activeHeroes() : array{
        $rows = [];
        foreach($this->heroes as $entry){
            $npc = $entry["npc"];
            if(!$npc instanceof Human || $npc->isClosed()){
                continue;
            }
            $rows[] = [
                "type" => (string)$entry["type"],
                "name" => FallenHeroRules::HEROES[(string)$entry["type"]]["name"] ?? (string)$entry["type"],
                "health" => (int)ceil($npc->getHealth()),
                "max_health" => (int)ceil($npc->getMaxHealth()),
                "spawner" => (string)$entry["spawner_name"],
            ];
        }
        return $rows;
    }

    public function isHero(Human $npc) : bool{
        return isset($this->heroes[$npc->getId()]);
    }

    /**
     * Spawn a hero at the player's position. Warzone only, and only while
     * fewer than MAX_ACTIVE heroes are alive. Does not consume the item —
     * the caller consumes it after a true return.
     */
    public function spawnHero(Player $spawner, string $type) : bool{
        if(!FallenHeroRules::isType($type)){
            return false;
        }
        $warzone = null;
        try{
            $warzone = $this->plugin->getFactionCampaign()->getWarzoneWorld();
        }catch(\Throwable){
            return false;
        }
        if($warzone === null || $spawner->getWorld() !== $warzone){
            $spawner->sendMessage("§cFallen Heroes can only be spawned in the Warzone.");
            return false;
        }
        if(count($this->heroes) >= FallenHeroRules::MAX_ACTIVE){
            $spawner->sendMessage("§cToo many Fallen Heroes are already active (" . FallenHeroRules::MAX_ACTIVE . "). Wait for one to fall.");
            return false;
        }
        $definition = FallenHeroRules::HEROES[$type];
        $kit = $definition["kit"] ?? KitService::G_KITS[array_rand(KitService::G_KITS)];
        $pos = $spawner->getPosition();
        $npc = new \Network\Core\Bots\BotHuman(new \pocketmine\entity\Location($pos->x, $pos->y, $pos->z, $warzone, 0.0, 0.0), BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag("§6" . $definition["name"] . " §7[§cMINI-BOSS§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth((int)FallenHeroRules::HERO_HP);
        $npc->setHealth($npc->getMaxHealth());
        $npc->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
        $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $npc->spawnToAll();
        $this->heroes[$npc->getId()] = [
            "npc" => $npc,
            "type" => $type,
            "kit" => $kit,
            "spawner_uuid" => $spawner->getUniqueId()->toString(),
            "spawner_name" => $spawner->getName(),
            "last_damage_at" => time(),
            "last_health" => FallenHeroRules::HERO_HP,
            "next_attack_tick" => 0,
            "dead" => false,
        ];
        $this->plugin->getServer()->broadcastMessage("§6§lFALLEN HERO §r§e" . $definition["name"] . " §7was summoned in the Warzone by §f" . $spawner->getName() . "§7! Slay it for its gear or gem.");
        $this->plugin->getLogger()->info("Fallen Hero spawned: " . $type . " by " . $spawner->getName() . ".");
        return true;
    }

    /** Use the Fallen Hero spawn item held in hand, if any. Consumes one on success. */
    public function trySpawnFromHeldItem(Player $player) : bool{
        $held = $player->getInventory()->getItemInHand();
        $type = FallenHeroRules::parseSpawnItem($held);
        if($type === null){
            return false;
        }
        if(!$this->spawnHero($player, $type)){
            return false;
        }
        $count = $held->getCount();
        $player->getInventory()->setItemInHand($count <= 1 ? VanillaItems::AIR() : $held->setCount($count - 1));
        return true;
    }

    /** Give a spawn item to a player (Quest Master shop / admin). */
    public function giveSpawnItem(Player $player, string $type) : void{
        $item = FallenHeroRules::makeSpawnItem($type);
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }

    /**
     * Handle a hero's death (called from ChallengeListener). Rolls the
     * wiki drops and puts them on the ground at the hero's feet, where
     * anyone can pick them up. Returns false when $hero is not a hero.
     */
    public function handleHeroDeath(Human $hero, ?Player $killer) : bool{
        $id = $hero->getId();
        $entry = $this->heroes[$id] ?? null;
        if($entry === null){
            return false;
        }
        $entry["dead"] = true;
        $this->heroes[$id] = $entry;
        unset($this->heroes[$id]);
        $type = (string)$entry["type"];
        $kitType = (string)FallenHeroRules::HEROES[$type]["kit_type"];
        $kit = (string)$entry["kit"];
        $roll = FallenHeroRules::rollDrops($type, mt_rand() / mt_getrandmax(), $kit);
        $world = $hero->getWorld();
        $pos = $hero->getPosition();
        if($roll["gem"]){
            $gem = FallenHeroRules::makeGemItem($kitType, $roll["kit"]);
            $world->dropItem($pos, $gem);
            $dropText = "a §d" . strtoupper($kitType) . "-Kit Gem" . ($roll["kit"] !== null ? " (" . ucfirst($roll["kit"]) . ")" : "");
        }else{
            $dropped = 0;
            foreach(KitService::buildItems(KitService::contents($kitType, $kit)) as $gearItem){
                $world->dropItem($pos, $gearItem);
                ++$dropped;
            }
            $dropText = $dropped . " pieces of " . ucfirst($kit) . " gear";
        }
        $world->dropItem($pos, VanillaItems::DIAMOND()->setCount(random_int(4, 8)));
        $definition = FallenHeroRules::HEROES[$type];
        if($killer !== null){
            $this->plugin->getServer()->broadcastMessage("§6§lFALLEN HERO SLAIN! §r§f" . $killer->getName() . " §edefeated §6" . $definition["name"] . "§e — it dropped " . $dropText . "§e!");
            $this->plugin->getDailyChallenges()->record($killer->getUniqueId()->toString(), $killer->getName(), DailyChallengeRules::BOSSES_KILLED, 1);
        }else{
            $this->plugin->getServer()->broadcastMessage("§6§lFALLEN HERO SLAIN! §r§e" . $definition["name"] . " §ewas defeated — it dropped " . $dropText . "§e!");
        }
        $this->plugin->getLogger()->info("Fallen Hero slain: " . $type . " (gem=" . ($roll["gem"] ? "yes" : "no") . ").");
        return true;
    }

    /**
     * Redeem the kit gem held in hand: unlocks the kit (or levels a G-Kit
     * up when already owned). Consumes one gem on success; returns false
     * when the held item is not a gem or nothing could be unlocked.
     */
    public function redeemHeldGem(Player $player) : bool{
        $held = $player->getInventory()->getItemInHand();
        $gem = FallenHeroRules::parseGemItem($held);
        if($gem === null){
            return false;
        }
        $kits = $this->plugin->getKits();
        $uuid = $player->getUniqueId()->toString();
        $kitType = (string)$gem["kit_type"];
        $kitName = $gem["kit"];
        if($kitName !== null){
            $kitId = KitService::kitId($kitType, $kitName);
            $unlock = $kits->getUnlock($uuid, $kitId);
            if($unlock === null){
                $kits->unlock($uuid, $kitId);
                $player->sendMessage("§dKIT GEM §8» §fUnlocked §b" . KitService::displayName($kitId) . "§f! Claim it with §e/kit " . $kitType . " " . $kitName . "§f.");
            }elseif($kitType === KitService::TYPE_G && (int)$unlock["level"] < KitService::MAX_G_TIER){
                $kits->setLevel($uuid, $kitId, (int)$unlock["level"] + 1);
                $player->sendMessage("§dKIT GEM §8» §f" . KitService::displayName($kitId) . " §7levelled up to tier §e" . ((int)$unlock["level"] + 1) . "§f!");
            }else{
                $player->sendMessage("§cYou already own " . KitService::displayName($kitId) . " at max tier — the gem was not used.");
                return false;
            }
        }else{
            $locked = [];
            foreach(KitService::kitIds($kitType) as $kitId){
                if(!$kits->isUnlocked($uuid, $kitId)){
                    $locked[] = $kitId;
                }
            }
            if($locked !== []){
                $kitId = $locked[array_rand($locked)];
                $kits->unlock($uuid, $kitId);
                $player->sendMessage("§dKIT GEM §8» §fUnlocked §b" . KitService::displayName($kitId) . "§f! Claim it with §e/kit " . $kitType . " " . explode(":", $kitId)[1] . "§f.");
            }elseif($kitType === KitService::TYPE_G){
                $upgradable = [];
                foreach(KitService::kitIds($kitType) as $kitId){
                    $unlock = $kits->getUnlock($uuid, $kitId);
                    if($unlock !== null && (int)$unlock["level"] < KitService::MAX_G_TIER){
                        $upgradable[] = $kitId;
                    }
                }
                if($upgradable === []){
                    $player->sendMessage("§cYou already own every G-Kit at max tier — the gem was not used.");
                    return false;
                }
                $kitId = $upgradable[array_rand($upgradable)];
                $unlock = $kits->getUnlock($uuid, $kitId);
                $kits->setLevel($uuid, $kitId, (int)$unlock["level"] + 1);
                $player->sendMessage("§dKIT GEM §8» §f" . KitService::displayName($kitId) . " §7levelled up to tier §e" . ((int)$unlock["level"] + 1) . "§f!");
            }else{
                $player->sendMessage("§cYou already own every " . strtoupper($kitType) . "-Kit — the gem was not used.");
                return false;
            }
        }
        $count = $held->getCount();
        $player->getInventory()->setItemInHand($count <= 1 ? VanillaItems::AIR() : $held->setCount($count - 1));
        return true;
    }

    /** Take every stashed /collect item into the player's inventory. Returns the count taken. */
    public function collectAll(Player $player) : int{
        $uuid = $player->getUniqueId()->toString();
        $rows = $this->plugin->getDatabase()->getCollectItems($uuid);
        $taken = 0;
        foreach($rows as $row){
            $item = ItemCodec::decode(json_decode((string)$row["item_json"], true));
            if($item === null){
                $this->plugin->getDatabase()->deleteCollectItem((int)$row["id"]);
                continue;
            }
            foreach($player->getInventory()->addItem($item) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
            }
            $this->plugin->getDatabase()->deleteCollectItem((int)$row["id"]);
            ++$taken;
        }
        return $taken;
    }

    /** Stashed /collect items for /fallenhero list display. */
    public function collectStash(Player $player) : array{
        return $this->plugin->getDatabase()->getCollectItems($player->getUniqueId()->toString());
    }

    /** Tick: hero AI (chase + attack) and the 90-second inactivity de-spawn. Runs every 5 ticks. */
    public function onRun() : void{
        ++$this->tick;
        foreach($this->heroes as $id => $entry){
            $npc = $entry["npc"];
            if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){
                // Closed without a recorded death (chunk unload, void fall):
                // the spawn item goes back to the spawner's /collect stash.
                if(!($entry["dead"] ?? false)){
                    $this->stashSpawnItem($entry);
                }
                unset($this->heroes[$id]);
                continue;
            }
            // Health-watch: any damage taken resets the inactivity timer.
            $health = $npc->getHealth();
            if($health < (float)$entry["last_health"]){
                $entry["last_damage_at"] = time();
            }
            $entry["last_health"] = $health;
            $this->heroes[$id] = $entry;
            if(time() - (int)$entry["last_damage_at"] >= FallenHeroRules::INACTIVITY_SECONDS){
                $npc->close();
                $this->stashSpawnItem($entry);
                unset($this->heroes[$id]);
                $spawner = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)$entry["spawner_uuid"]));
                if($spawner !== null && $spawner->isOnline()){
                    $spawner->sendMessage("§6FALLEN HERO §8» §fYour " . (FallenHeroRules::HEROES[(string)$entry["type"]]["name"] ?? "hero") . " §7de-spawned after 90s without a fight. Its spawn item is in §e/collect§7.");
                }
                continue;
            }
            $this->tickCombat($entry);
        }
    }

    private function tickCombat(array $entry) : void{
        $npc = $entry["npc"];
        if(!$npc instanceof Human){
            return;
        }
        $world = $npc->getWorld();
        $target = null;
        $best = 20.0 * 20.0;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() !== $world || !$player->isAlive()){
                continue;
            }
            $dist = $npc->getPosition()->distanceSquared($player->getPosition());
            if($dist < $best){
                $best = $dist;
                $target = $player;
            }
        }
        if($target === null){
            $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
            return;
        }
        $dx = $target->getPosition()->x - $npc->getPosition()->x;
        $dz = $target->getPosition()->z - $npc->getPosition()->z;
        $distance = sqrt($dx * $dx + $dz * $dz);
        if($distance > 0.01){
            $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
            $speed = $distance > 3.2 ? 0.25 : 0.0;
            $npc->setMotion(new Vector3(($dx / $distance) * $speed, $npc->getMotion()->y, ($dz / $distance) * $speed));
        }
        if($distance <= 3.2 && $this->tick >= (int)$entry["next_attack_tick"]){
            $target->attack(new EntityDamageByEntityEvent($npc, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, FallenHeroRules::HERO_DAMAGE));
            $this->heroes[$npc->getId()]["next_attack_tick"] = $this->tick + 25;
        }
    }

    /** Return a hero's spawn item to its spawner's /collect stash. */
    private function stashSpawnItem(array $entry) : void{
        $item = FallenHeroRules::makeSpawnItem((string)$entry["type"]);
        $json = json_encode(ItemCodec::encode($item));
        if(!is_string($json)){
            return;
        }
        $this->plugin->getDatabase()->addCollectItem((string)$entry["spawner_uuid"], $item->getCustomName(), $json);
    }
    public function despawnAll() : void{
        foreach($this->heroes as $entry){ $npc = $entry["npc"] ?? null; if($npc instanceof Human && !$npc->isClosed()){ $npc->close(); } }
        $this->heroes = [];
    }
}
