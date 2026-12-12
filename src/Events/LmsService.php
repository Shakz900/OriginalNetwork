<?php
declare(strict_types=1);

namespace Network\Core\Events;

use Ramsey\Uuid\Uuid;
use Network\Core\Bots\BotMatchService;
use Network\Core\Factions\FactionCampaignService;
use Network\Core\Main;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\World;

/**
 * LMS (Last Man Standing) arena in the faction warzone.
 *
 * A flat circular arena (radius 25) built at a fixed offset from warzone spawn
 * (+60 x). Players inside the arena accumulate survival time; the player with
 * the longest current timer is the capturer. Timers reset on leave / death /
 * disconnect (checked every tick from online players' positions — no
 * PlayerMove hook, so a player who logs out or dies simply stops accruing).
 *
 * Rewards, paid directly to the capturer every minute (1200 ticks):
 * - Money: base $100 + $10 per minute survived, times a proximity multiplier.
 *   The wiki gives the multipliers but no base amounts — $100 base is a
 *   PLUGIN DEFAULT, flagged as such.
 * - XP: 50 XP * multiplier per minute.
 * - Proximity multiplier (distance to the nearest other player in the arena;
 *   no rival in the arena counts as >25 blocks): >25 = 1.0x, >10 = 1.1x,
 *   >5 = 1.25x, otherwise (<=5) = 1.5x. Closer rivals = riskier hold = more pay.
 * - Every 5 minutes (6000 ticks) an Elite/Ultimate/Legendary envoy chest is
 *   placed near the capturer (simple chest, no shrine).
 * - Hourly (72000 ticks) one boss spawns in the arena, picked by the wiki LMS
 *   chances: Brood Mother 29.27%, King Slime 29.27%, Undead Assassin 29.27%,
 *   Plague Bloater 9.76%, Yijki World Destroyer 2.44%.
 *
 * Wiring (coordinator): create once in Main, schedule repeating every 1 tick,
 * call ensureArena() after the faction map is built, and register LmsCommand.
 */
final class LmsService extends Task{
    public const ARENA_RADIUS=25;
    public const ARENA_OFFSET_X=60;
    /** LMS boss pick chances (wiki). Thresholds are cumulative, out of 10000. */
    private const LMS_BOSS_CHANCES=[
        "Brood Mother"=>2927,
        "King Slime"=>2927,
        "Undead Assassin"=>2927,
        "Plague Bloater"=>976,
        "Yijki World Destroyer"=>244,
    ];
    private const LMS_CHEST_TIERS=["elite","ultimate","legendary"];

    private int $tick=0;
    private ?World $world=null;
    private ?Vector3 $arenaCentre=null;
    /** @var array<string, array{name: string, ticks: int}> uuid => survival timer (ticks in arena) */
    private array $timers=[];
    private ?string $capturerUuid=null;
    private int $lastPaidMinute=0;
    private int $lastChestTick=0;
    private int $nextBossTick=72000;
    /** @var array<int, array{x: int, y: int, z: int, expires: int}> */
    private array $lmsChests=[];
    /** Fallback boss NPC, only used when FactionCampaignService::spawnBossAt() does not exist. */
    private ?Human $lmsBoss=null;
    /**
     * Heroic Envoy Boss (wiki "Bosses"): a buffed Plague Bloater that spawns
     * at LMS once every 4 hours. Wiki HP 2048 -> 400 on this server's x0.2
     * scale (PLUGIN DEFAULT rounding; double the warzone Plague's 300 would
     * be 600 — the wiki-HP scaling wins, noted here). Melee 12.0 is double
     * the warzone boss 6.0 (wiki: "deals double the damage"). It only spawns
     * once the 12-day Heroic Envoy Boss milestone unlocks (wiki: "This boss
     * needs to be unlocked on /milestone").
     */
    private ?Human $heroicBoss=null;
    private int $nextHeroicBossTick=288000;
    private int $nextHeroicAttackTick=0;

    public function __construct(private Main $plugin){}

    /**
     * Build the arena (idempotent) once the faction map is ready. The coordinator
     * calls this after the map build; the arena centre is warzone spawn +60 x.
     */
    public function ensureArena():bool{
        if($this->arenaCentre!==null && $this->world!==null){return true;}
        $world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $campaign=$this->plugin->getFactionCampaign();
        if(!$campaign->isReady()){
            $this->plugin->getLogger()->warning("LMS arena build deferred: faction map is not ready yet.");
            return false;
        }
        $spawn=$world->getSpawnLocation();
        $centre=new Vector3($spawn->x+self::ARENA_OFFSET_X,(float)$campaign->getFloorY(),$spawn->z);
        $this->buildArena($world,$centre);
        $this->world=$world;
        $this->arenaCentre=$centre;
        $this->lastChestTick=$this->tick;
        $this->plugin->getLogger()->info("LMS arena built at ".(int)$centre->x.", ".(int)$centre->y.", ".(int)$centre->z." (warzone spawn +60 x, radius ".self::ARENA_RADIUS.").");
        return true;
    }

    /**
     * Build the arena at $centre: a stone floor disc (radius 25) at the centre's
     * Y, a low 2-high stone-brick wall ring, and a gold block as the centre marker.
     */
    public function buildArena(World $world, Vector3 $centre):void{
        $cx=(int)floor($centre->x);
        $cz=(int)floor($centre->z);
        $floorY=(int)floor($centre->y);
        $minChunkX=(int)floor(($cx-self::ARENA_RADIUS)/16);
        $maxChunkX=(int)floor(($cx+self::ARENA_RADIUS)/16);
        $minChunkZ=(int)floor(($cz-self::ARENA_RADIUS)/16);
        $maxChunkZ=(int)floor(($cz+self::ARENA_RADIUS)/16);
        for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
            for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){
                $world->loadChunk($chunkX,$chunkZ);
            }
        }
        for($dx=-self::ARENA_RADIUS;$dx<=self::ARENA_RADIUS;++$dx){
            for($dz=-self::ARENA_RADIUS;$dz<=self::ARENA_RADIUS;++$dz){
                $d2=$dx*$dx+$dz*$dz;
                if($d2>self::ARENA_RADIUS*self::ARENA_RADIUS){continue;}
                $world->setBlockAt($cx+$dx,$floorY,$cz+$dz,VanillaBlocks::STONE());
                if($d2>24*24){
                    $world->setBlockAt($cx+$dx,$floorY+1,$cz+$dz,VanillaBlocks::STONE_BRICKS());
                    $world->setBlockAt($cx+$dx,$floorY+2,$cz+$dz,VanillaBlocks::STONE_BRICKS());
                }
            }
        }
        $world->setBlockAt($cx,$floorY,$cz,VanillaBlocks::GOLD());
    }

    public function onRun():void{
        ++$this->tick;
        if($this->world===null || $this->arenaCentre===null){return;}
        if($this->plugin->getAdminControls()->isPaused()){return;}
        $this->updateTimers();
        $this->payCapturerMinute();
        if($this->tick-$this->lastChestTick>=6000){$this->spawnCapturerChest();}
        if($this->tick%1200===0){$this->cleanupLmsChests();}
        if($this->tick>=$this->nextBossTick){
            $this->spawnLmsBoss();
            $this->nextBossTick+=72000;
        }
        if($this->tick>=$this->nextHeroicBossTick){
            $this->nextHeroicBossTick+=288000;
            $this->trySpawnHeroicEnvoyBoss();
        }
        $this->updateHeroicBoss();
    }

    /** Tick every online player's arena timer; leaving, dying or disconnecting resets it. */
    private function updateTimers():void{
        $seen=[];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $uuid=$player->getUniqueId()->toString();
            if(!$player->isAlive() || !$this->isInArena($player)){
                unset($this->timers[$uuid]);
                continue;
            }
            $seen[$uuid]=true;
            $entry=$this->timers[$uuid]??["name"=>$player->getName(),"ticks"=>0];
            $entry["name"]=$player->getName();
            $entry["ticks"]=(int)$entry["ticks"]+1;
            $this->timers[$uuid]=$entry;
        }
        foreach(array_keys($this->timers) as $uuid){
            if(!isset($seen[$uuid])){unset($this->timers[$uuid]);}
        }
        $bestUuid=null;
        $bestTicks=0;
        foreach($this->timers as $uuid=>$entry){
            if((int)$entry["ticks"]>$bestTicks){$bestTicks=(int)$entry["ticks"]; $bestUuid=$uuid;}
        }
        if($bestUuid!==$this->capturerUuid){
            $this->capturerUuid=$bestUuid;
            $this->lastPaidMinute=0;
        }
    }

    /** Pay the capturer once per completed minute in the arena. */
    private function payCapturerMinute():void{
        if($this->capturerUuid===null){return;}
        $entry=$this->timers[$this->capturerUuid]??null;
        if($entry===null){return;}
        $ticks=(int)$entry["ticks"];
        if($ticks<=0 || $ticks%1200!==0){return;}
        $minutes=(int)($ticks/1200);
        if($minutes<=$this->lastPaidMinute){return;}
        $this->lastPaidMinute=$minutes;
        $player=$this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($this->capturerUuid));
        if($player===null || !$player->isOnline() || !$player->isAlive()){return;}
        $multiplier=$this->proximityMultiplier($player);
        // Base $100 is a PLUGIN DEFAULT (the wiki gives only the multipliers, no base amounts).
        $money=(int)round((100+10*$minutes)*$multiplier);
        $xp=(int)round(50*$multiplier);
        $this->plugin->getEconomy()->adjustWallet($player,$money,"LMS capture minute ".$minutes." (x".$multiplier.")");
        $player->getXpManager()->addXp($xp);
        $player->sendMessage("§6LMS §8>> §eYou held the arena for §6".$minutes." minute".($minutes===1?"":"s")."§e: §a$".$money." §7and §b".$xp." XP §7(x".$multiplier.").");
    }

    /** Proximity multiplier from the distance to the nearest other player in the arena. */
    private function proximityMultiplier(Player $capturer):float{
        $best=INF;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player===$capturer || !$player->isAlive() || !$this->isInArena($player)){continue;}
            $best=min($best,$capturer->getPosition()->distance($player->getPosition()));
        }
        if($best>25.0){return 1.0;}
        if($best>10.0){return 1.1;}
        if($best>5.0){return 1.25;}
        return 1.5;
    }

    /** Every 5 minutes, drop an Elite/Ultimate/Legendary chest near the capturer. */
    private function spawnCapturerChest():void{
        $this->lastChestTick=$this->tick;
        if($this->capturerUuid===null || $this->world===null || $this->arenaCentre===null){return;}
        $player=$this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($this->capturerUuid));
        if($player===null || !$player->isOnline() || !$player->isAlive() || !$this->isInArena($player)){return;}
        $tier=self::LMS_CHEST_TIERS[array_rand(self::LMS_CHEST_TIERS)];
        $pos=$player->getPosition();
        $x=(int)floor($pos->x)+random_int(-5,5);
        $z=(int)floor($pos->z)+random_int(-5,5);
        $y=(int)floor($pos->y);
        $this->world->setBlockAt($x,$y,$z,VanillaBlocks::CHEST());
        $tile=$this->world->getTileAt($x,$y,$z);
        if(!$tile instanceof Chest){
            $tile=new Chest($this->world,new Vector3($x,$y,$z));
            $this->world->addTile($tile);
        }
        $tile->setName("§6LMS Reward Chest");
        $inventory=$tile->getInventory();
        $inventory->clearAll();
        $inventory->addItem(
            VanillaItems::DIAMOND()->setCount(random_int(2,8)),
            VanillaItems::GOLDEN_APPLE()->setCount(random_int(1,3)),
            \Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher($tier)
        );
        $this->lmsChests[]=["x"=>$x,"y"=>$y,"z"=>$z,"expires"=>$this->tick+36000];
        $player->sendMessage("§6LMS §8>> §eA §f".ucfirst($tier)." §ereward chest landed near you!");
        $this->plugin->getLogger()->info("LMS reward chest (".$tier.") placed near ".$player->getName().".");
    }

    private function cleanupLmsChests():void{
        if($this->world===null || $this->lmsChests===[]){return;}
        $remaining=[];
        foreach($this->lmsChests as $entry){
            if((int)($entry["expires"]??0)>$this->tick){$remaining[]=$entry;continue;}
            $x=(int)$entry["x"];$y=(int)$entry["y"];$z=(int)$entry["z"];
            $tile=$this->world->getTileAt($x,$y,$z);
            if($tile instanceof Chest && str_contains($tile->getName(),"LMS Reward Chest")){
                $this->world->setBlockAt($x,$y,$z,VanillaBlocks::AIR());
            }
        }
        $this->lmsChests=$remaining;
    }

    /**
     * Spawn one LMS arena boss, picked by the wiki LMS chances. Uses
     * FactionCampaignService::spawnBossAt() when available; if a warzone boss is
     * already active that call returns false and no LMS boss spawns this hour.
     * Only if the method does not exist at all does this fall back to spawning
     * its own minimal Human boss NPC (no campaign kill rewards for that fallback).
     */
    public function spawnLmsBoss():bool{
        if($this->world===null || $this->arenaCentre===null){return false;}
        $name=$this->pickLmsBoss();
        $centre=$this->arenaCentre;
        $pos=new Vector3($centre->x,(float)((int)$centre->y+1),$centre->z);
        $campaign=$this->plugin->getFactionCampaign();
        if(method_exists($campaign,"spawnBossAt")){
            $spawned=$campaign->spawnBossAt($pos,$name);
            if($spawned){
                $this->plugin->getServer()->broadcastMessage("§4§lLMS BOSS §r§e".$name." §7has appeared in the LMS arena!");
            }
            return $spawned;
        }
        $stats=FactionCampaignService::bossStats($name)??["hp"=>300.0];
        $npc=new \Network\Core\Bots\BotHuman(new Location($pos->x,$pos->y,$pos->z,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag("§4§l".$name." §7[§cBOSS§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth((int)round($stats["hp"]));
        $npc->setHealth($npc->getMaxHealth());
        $npc->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
        $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $npc->spawnToAll();
        $this->lmsBoss=$npc;
        $this->plugin->getServer()->broadcastMessage("§4§lLMS BOSS §r§e".$name." §7has appeared in the LMS arena!");
        $this->plugin->getLogger()->info("LMS boss spawned (fallback, no campaign tracking): ".$name.".");
        return true;
    }

    /** Wiki LMS boss chances: Brood/King/Undead 29.27% each, Plague 9.76%, Yijki 2.44%. */
    private function pickLmsBoss():string{
        $roll=random_int(1,10000);
        foreach(self::LMS_BOSS_CHANCES as $name=>$weight){
            $roll-=$weight;
            if($roll<=0){return $name;}
        }
        return "Yijki World Destroyer";
    }

    /**
     * Heroic Envoy Boss, every 4 hours at the LMS arena centre (wiki).
     * Gated on the 12-day milestone; when locked the 4-hour timer still
     * advances and the spawn is simply skipped. Spawns its own Human NPC
     * (it is not one of the 5 warzone bosses, so spawnBossAt() cannot make it).
     */
    public function trySpawnHeroicEnvoyBoss():bool{
        if($this->world===null || $this->arenaCentre===null || $this->heroicBoss!==null){return false;}
        if(!$this->isHeroicBossUnlocked()){return false;}
        if($this->heroicBoss!==null && !$this->heroicBoss->isClosed() && $this->heroicBoss->isAlive()){return false;}
        $centre=$this->arenaCentre;
        $npc=new \Network\Core\Bots\BotHuman(new Location($centre->x,(float)((int)$centre->y+1),$centre->z,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag("§4§lHeroic Envoy Boss §7[§cBOSS§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth(400);
        $npc->setHealth($npc->getMaxHealth());
        $npc->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
        $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $npc->spawnToAll();
        $this->heroicBoss=$npc;
        $this->plugin->getServer()->broadcastMessage("§4§lHEROIC ENVOY BOSS §r§ehas appeared at LMS! A buffed Plague Bloater — slay it for Heroic loot!");
        $this->plugin->getLogger()->info("Heroic Envoy Boss spawned at LMS.");
        return true;
    }

    /** True when the 12-day Heroic Envoy Boss milestone is unlocked (false when Main has no milestone service yet). */
    public function isHeroicBossUnlocked():bool{
        if(!method_exists($this->plugin,"getMilestones")){return false;}
        return $this->plugin->getMilestones()->isUnlocked("heroic_envoy_boss");
    }

    /** True while the Heroic Envoy Boss NPC is alive in the LMS arena. */
    public function isHeroicBossAlive():bool{
        return $this->heroicBoss!==null && !$this->heroicBoss->isClosed() && $this->heroicBoss->isAlive();
    }

    /** Ticks until the next Heroic Envoy Boss attempt (0 if one is due). */
    public function getHeroicBossTimeLeftTicks():int{
        return max(0,$this->nextHeroicBossTick-$this->tick);
    }

    /** Chase the nearest arena player, melee for 12 (double warzone boss damage), regen like other bosses. */
    private function updateHeroicBoss():void{
        if($this->heroicBoss===null){return;}
        $npc=$this->heroicBoss;
        if($npc->isClosed() || !$npc->isAlive()){
            $this->handleHeroicBossDeath($npc);
            $this->heroicBoss=null;
            return;
        }
        if($this->world===null){return;}
        if($npc->getHealth()<$npc->getMaxHealth()){$npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+0.5));}
        $target=null;
        $best=INF;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(!$player->isAlive() || !$this->isInArena($player)){continue;}
            $dist=$npc->getPosition()->distanceSquared($player->getPosition());
            if($dist<$best){$best=$dist;$target=$player;}
        }
        if($target===null){$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));return;}
        $dx=$target->getPosition()->x-$npc->getPosition()->x;
        $dz=$target->getPosition()->z-$npc->getPosition()->z;
        $distance=sqrt($dx*$dx+$dz*$dz);
        if($distance>0.01){
            $npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);
            $speed=$distance>3.2?0.32:0.0;
            $npc->setMotion(new Vector3(($dx/$distance)*$speed,$npc->getMotion()->y,($dz/$distance)*$speed));
        }
        if($distance<=3.2 && $this->tick>=$this->nextHeroicAttackTick){
            $target->attack(new \pocketmine\event\entity\EntityDamageByEntityEvent($npc,$target,\pocketmine\event\entity\EntityDamageEvent::CAUSE_ENTITY_ATTACK,12.0));
            $this->nextHeroicAttackTick=$this->tick+25;
        }
    }

    /**
     * Heroic Envoy Boss kill. Wiki: "Once killed, will summon a buffed envoy
     * containing Heroic Envoys" — the direct drops below are the boss loot
     * (amounts are PLUGIN DEFAULTS); the heroic-only envoy wave itself is
     * spawned through FactionCampaignService::spawnHeroicEnvoyWave(), which
     * places real Heroic-tier chests with Undead Guardians across the
     * warzone (every chest Heroic, not a weighted generic envoy).
     */
    private function handleHeroicBossDeath(Human $boss):void{
        $killer=null;
        $cause=$boss->getLastDamageCause();
        if($cause instanceof \pocketmine\event\entity\EntityDamageByEntityEvent){
            $damager=$cause->getDamager();
            if($damager instanceof Player){$killer=$damager;}
        }
        $world=$boss->getWorld();
        $pos=$boss->getPosition();
        $world->dropItem($pos,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("heroic"));
        $world->dropItem($pos,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("legendary"));
        $world->dropItem($pos,VanillaItems::DIAMOND()->setCount(32));
        $world->dropItem($pos,VanillaItems::GOLDEN_APPLE()->setCount(16));
        if($killer!==null){
            $faction=$this->plugin->getDatabase()->getFactionForPlayer($killer->getUniqueId()->toString());
            if($faction!==null){
                // PLUGIN DEFAULT: 1000 points (warzone bosses pay 465–645).
                $this->plugin->getFactionTerritory()->addPoints((string)$faction["faction_id"],1000,"Heroic Envoy Boss kill");
            }
            $killer->getXpManager()->addXp(2000);
            $this->plugin->getServer()->broadcastMessage("§4§lHEROIC ENVOY BOSS SLAIN! §r§f".$killer->getName()." §edefeated the §4Heroic Envoy Boss§e!");
            // A boss kill for the Daily Challenges.
            $this->plugin->getDailyChallenges()->record($killer->getUniqueId()->toString(),$killer->getName(),\Network\Core\Player\DailyChallengeRules::BOSSES_KILLED,1);
        }else{
            $this->plugin->getServer()->broadcastMessage("§4§lHEROIC ENVOY BOSS SLAIN! §r§eThe Heroic Envoy Boss §ewas defeated.");
        }
        // Wiki: the kill summons a buffed envoy containing Heroic Envoys.
        $campaign = $this->plugin->getFactionCampaign();
        if(method_exists($campaign, "spawnHeroicEnvoyWave")){
            $placed = $campaign->spawnHeroicEnvoyWave();
            $this->plugin->getLogger()->info("Heroic Envoy Boss kill summoned a heroic envoy wave (" . $placed . " Heroic chests).");
        }
        $this->plugin->getLogger()->info("Heroic Envoy Boss slain at LMS" . ($killer!==null ? " by ".$killer->getName() : "") . ".");
    }

    public function isInArena(Player $player):bool{
        if($this->world===null || $this->arenaCentre===null || $player->getWorld()!==$this->world){return false;}
        $pos=$player->getPosition();
        $dx=$pos->x-$this->arenaCentre->x;
        $dz=$pos->z-$this->arenaCentre->z;
        if(($dx*$dx+$dz*$dz)>self::ARENA_RADIUS*self::ARENA_RADIUS){return false;}
        return abs($pos->y-((int)$this->arenaCentre->y+1))<=4.0;
    }

    /** Name of the player with the longest current arena timer, or null if the arena is empty. */
    public function getCapturer():?string{
        if($this->capturerUuid===null){return null;}
        return $this->timers[$this->capturerUuid]["name"]??null;
    }

    /** UUID of the player with the longest current arena timer, or null. */
    public function getCapturerUuid():?string{
        return $this->capturerUuid;
    }

    /** Players currently in the arena, longest timer first. */
    public function getTop():array{
        $rows=[];
        foreach($this->timers as $entry){
            $rows[]=["name"=>(string)$entry["name"],"ticks"=>(int)$entry["ticks"],"seconds"=>(int)((int)$entry["ticks"]/20)];
        }
        usort($rows,static fn(array $a,array $b):int=>$b["ticks"]<=>$a["ticks"]);
        return $rows;
    }

    /** Status for one player: capturer, their own timer, arena coords, next boss/chest. */
    public function getStatus(Player $player):array{
        $uuid=$player->getUniqueId()->toString();
        $own=(int)($this->timers[$uuid]["ticks"]??0);
        $centre=$this->arenaCentre;
        return [
            "capturer"=>$this->getCapturer(),
            "capturer_ticks"=>$this->capturerUuid!==null?(int)($this->timers[$this->capturerUuid]["ticks"]??0):0,
            "your_ticks"=>$own,
            "your_seconds"=>(int)($own/20),
            "in_arena"=>$this->isInArena($player),
            "arena_built"=>$this->arenaCentre!==null,
            "centre_x"=>$centre!==null?(int)$centre->x:null,
            "centre_y"=>$centre!==null?(int)$centre->y:null,
            "centre_z"=>$centre!==null?(int)$centre->z:null,
            "next_boss_ticks"=>max(0,$this->nextBossTick-$this->tick),
            "next_chest_ticks"=>max(0,6000-($this->tick-$this->lastChestTick)),
            "heroic_boss_alive"=>$this->isHeroicBossAlive(),
            "heroic_boss_unlocked"=>$this->isHeroicBossUnlocked(),
            "next_heroic_boss_ticks"=>$this->getHeroicBossTimeLeftTicks(),
        ];
    }
    public function despawnAll():void{
        foreach([$this->lmsBoss,$this->heroicBoss] as $npc){ if($npc!==null&&!$npc->isClosed()){$npc->close();} }
        $this->lmsBoss=null; $this->heroicBoss=null;
    }
}
