<?php
declare(strict_types=1);
namespace Network\Core\Factions;
use Network\Core\Bots\BotFormation;
use Network\Core\Bots\BotMatchService;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Main;
use Network\Core\Gear\GearService;
use Network\Core\Gear\CosmicLoadoutService;
use Network\Core\Practice\PlayerStateSnapshot;
use pocketmine\block\tile\Chest;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Human;
use pocketmine\entity\animation\ArmSwingAnimation;
use pocketmine\entity\Location;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\entity\projectile\Arrow;
use pocketmine\entity\projectile\SplashPotion;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityPreExplodeEvent;
use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\item\VanillaItems;
use pocketmine\item\PotionType;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\Position;
use pocketmine\world\World;
use RuntimeException;
final class FactionCampaignService extends Task{
    private array $factions=[];
    private array $raidSessions=[];
    private array $builtBases=[];
    private array $sentries=[];
    private array $companions=[];
    /** @var array<int, array{npc: Human, faction: array, target_x: float, target_z: float, arrived: bool}> */
    private array $landRushUnits=[];
    private bool $landRushActive=false;
    private int $landRushStartedTick=0;
    /** @var array{factions: array{0: int, 1: int}, units: array<int, array{npc: Human, team: int, weapon: string, next_attack: int, next_shot: int}>, started: int}|array{} */
    private array $activeSkirmish=[];
    /** @var array<int, array{war_started:int, wall_index:int, x:int, y:int, z:int, tnt:PrimedTNT}> */
    private array $siegeCharges=[];
    private ?AiArmyChunkLoader $armyChunkLoader=null;
    /** @var array<string, array{0:int,1:int}> */
    private array $armyLoaderChunks=[];
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $aiAgents=[];
    private array $activeKoth=[];
    private array $envoyChests=[];
    private int $nextEnvoyTick=72000;
    private int $nextKothTick=24000;
    private int $lastForcedEnvoyTick=-1200;
    private int $tick=0;
    private ?World $world=null;
    private bool $mapBuildStarted=false;
    private bool $mapReady=false;
    private int $floorY=4;
    private string $dataPath;
    private const NAMES=["VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall","IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter","SkyReapers","Obsidian","RiftWalkers","CosmicForge","Frostborn","CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge"];
    private const SIZES=[30,28,26,24,22,20,18,16,15,14,13,12,11,10,9,8,7,6,5,4];
    private const AGENTS=["Astra","Ravager","Nyx","Orion","Vex","Kairo","Blitz","Rogue","Onyx","Echo","Drift","Zephyr","Jinx","Titan","Nova","Cipher","Frost","Rift","Havoc","Sable","Comet","Reign","Ghost","Pyro","Vortex","Hex","Storm","Lunar","Dusk","Aether","Mako","Zero","Karma","Flare","Rune","Atlas","Cinder","Shade","Pulse","Quake","Spectre","Venom","Raze","Glitch","Archer","Stryker","Wraith","Ember","Volt","Cobalt"];
    public function __construct(private Main $plugin){
        $this->dataPath=$plugin->getDataFolder()."faction_campaign.json";
        $this->loadRoster();
    }
    private function loadRoster():void{
        if(is_file($this->dataPath)){
            $data=json_decode((string)file_get_contents($this->dataPath),true);
            if(is_array($data)&&isset($data["factions"])&&is_array($data["factions"])&&($data["version"]??0)===2&&count($data["factions"])===20){$this->factions=$data["factions"]; $this->ensureAiProgressionFields(); return;}
        }
        $this->generateRoster(); $this->ensureAiProgressionFields(); $this->save();
    }
    private function generateRoster():void{
        $this->factions=[];$agentIndex=0;
        foreach(self::NAMES as $i=>$name){
            $members=[];
            for($m=0;$m<self::SIZES[$i];++$m){
                $role=$m===0?"leader":($m===1?"officer":(["attacker","defender","archer","scout"][($i+$m)%4]));
                $members[]=["id"=>strtolower($name)."_".$m,"name"=>self::AGENTS[$agentIndex % count(self::AGENTS)].($agentIndex>=count(self::AGENTS)?" ".(intdiv($agentIndex,count(self::AGENTS))+1):""),"role"=>$role,"skill"=>round(0.35+(($i*7+$m*11)%60)/100,2),"weapon"=>$role==="archer"?"bow":"sword"];
                ++$agentIndex;
            }
            $angle=deg2rad($i*18);
            $this->factions[]=["id"=>strtolower($name),"name"=>$name,"members"=>$members,"power"=>100+count($members)*18,"vault"=>1200+count($members)*350,"wins"=>0,"losses"=>0,"base_breached"=>false,"base_x"=>(int)round(cos($angle)*140),"base_z"=>(int)round(sin($angle)*140)];
        }
    }
    private function save():void{
        $json=json_encode(["version"=>2,"factions"=>$this->factions],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->dataPath,$json)){$this->plugin->getLogger()->critical("Faction campaign save failed; recovery data retained by JsonFileStore.");}
    }
    private function ensureAiProgressionFields():void{
        foreach($this->factions as &$faction){
            $faction["ai_expansion_level"]=max(0,min(4,(int)($faction["ai_expansion_level"]??0)));
            foreach($faction["members"] as &$member){
                $role=(string)($member["role"]??"attacker");
                $archetype=match($role){
                    "defender","leader" => "tank",
                    "archer" => "bow",
                    "scout" => "runner",
                    default => "attack"
                };
                $member["archetype"]=(string)($member["archetype"]??$archetype);
                $member["gear_xp"]=max(0,(int)($member["gear_xp"]??0));
                $member["materials"]=max(0,(int)($member["materials"]??0));
                $member["gear_tier"]=max(0,min(4,(int)($member["gear_tier"]??0)));
                $member["crafted_items"]=max(0,(int)($member["crafted_items"]??0));
                $member["books_crafted"]=max(0,(int)($member["books_crafted"]??0));

            }
            unset($member);
        }
        unset($faction);
    }

    private function updateAiGearProgression():void{
        $changed=false;
        $costs=[1=>[120,8],2=>[320,16],3=>[680,28],4=>[1200,45]];
        foreach($this->factions as &$faction){
            foreach($faction["members"] as &$member){
                $skill=(float)($member["skill"]??0.5);
                $member["gear_xp"]+=(int)round(12.0+$skill*10.0);
                $member["materials"]+=(int)max(1,round(1.0+$skill*2.0));
                $tier=(int)$member["gear_tier"];
                $next=$tier+1;
                if(isset($costs[$next])){
                    [$xpCost,$materialCost]=$costs[$next];
                    if($member["gear_xp"] >= $xpCost && $member["materials"] >= $materialCost){
                        $member["gear_xp"]-=$xpCost;
                        $member["materials"]-=$materialCost;
                        $member["gear_tier"]=$next;
                        ++$member["crafted_items"];
                        if($next>=2){++$member["books_crafted"];}
                        $changed=true;
                        if(($member["role"]??"")==="leader"){
                            foreach($this->sentries as &$sentry){
                                if(($sentry["faction"]??"")===$faction["name"] && !$sentry["npc"]->isClosed()){
                                    $this->equipCaptainProgression($sentry["npc"],$member);
                                }
                            }
                            unset($sentry);
                        }
                        $this->plugin->getLogger()->info("AI crafting: ".$member["name"]." of ".$faction["name"]." crafted gear tier ".$next." for ".$member["archetype"].".");
                    }
                }
            }
            unset($member);
        }
        unset($faction);
        if($changed || $this->tick%6000===0){$this->save();}
    }

    private function expandAiTerritories():void{
        if($this->world===null || $this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ return; }
        $directions=[[16,0],[0,16],[-16,0],[0,-16]];
        $changed=false;
        foreach($this->factions as &$faction){
            $level=max(0,min(4,(int)($faction["ai_expansion_level"]??0)));
            if($level>=4){ continue; }
            [$dx,$dz]=$directions[$level];
            $claimed=$this->plugin->getFactionTerritory()->claimAi(
                $this->world->getFolderName(),
                (int)$faction["base_x"]+$dx,
                (int)$faction["base_z"]+$dz,
                (string)$faction["id"]
            );
            if($claimed){
                $faction["ai_expansion_level"]=$level+1;
                $changed=true;
                $this->plugin->getHistory()->record("ai_expansion",(string)$faction["id"],(string)$faction["id"],"",$faction["name"]." expanded autonomous territory to level ".($level+1),2);
            }
        }
        unset($faction);
        if($changed){ $this->save(); }
    }

    private function equipCaptainProgression(Human $npc,array $member):void{
        $tier=max(0,min(4,(int)($member["gear_tier"]??0)));
        $archetype=(string)($member["archetype"]??"tank");
        if($tier>=4){
            $loadout=CosmicLoadoutService::createLoadout($archetype);
            if(count($loadout)>=5){
                $npc->getArmorInventory()->setHelmet($loadout[0]);
                $npc->getArmorInventory()->setChestplate($loadout[1]);
                $npc->getArmorInventory()->setLeggings($loadout[2]);
                $npc->getArmorInventory()->setBoots($loadout[3]);
                $npc->getInventory()->setItem(0,$loadout[4]);
                if(isset($loadout[5])){$npc->getInventory()->setItem(1,$loadout[5]);}
                return;
            }
        }
        $helmets=[VanillaItems::LEATHER_CAP(),VanillaItems::IRON_HELMET(),VanillaItems::DIAMOND_HELMET(),VanillaItems::DIAMOND_HELMET()];
        $chest=[VanillaItems::LEATHER_TUNIC(),VanillaItems::IRON_CHESTPLATE(),VanillaItems::DIAMOND_CHESTPLATE(),VanillaItems::DIAMOND_CHESTPLATE()];
        $legs=[VanillaItems::LEATHER_PANTS(),VanillaItems::IRON_LEGGINGS(),VanillaItems::DIAMOND_LEGGINGS(),VanillaItems::DIAMOND_LEGGINGS()];
        $boots=[VanillaItems::LEATHER_BOOTS(),VanillaItems::IRON_BOOTS(),VanillaItems::DIAMOND_BOOTS(),VanillaItems::DIAMOND_BOOTS()];
        $npc->getArmorInventory()->setHelmet($helmets[$tier]);
        $npc->getArmorInventory()->setChestplate($chest[$tier]);
        $npc->getArmorInventory()->setLeggings($legs[$tier]);
        $npc->getArmorInventory()->setBoots($boots[$tier]);
        if($archetype==="bow"){
            $npc->getInventory()->setItem(0,VanillaItems::BOW());
            $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
        }else{
            $npc->getInventory()->setItem(0,$tier>=2?VanillaItems::DIAMOND_SWORD():VanillaItems::IRON_SWORD());
            $npc->getInventory()->setItem(1,VanillaItems::GOLDEN_APPLE()->setCount(8));
        }
    }
    public function getFactions():array{return $this->factions;}
    public function getSummary():array{$sizes=array_map(static fn(array $f):int=>count($f["members"]),$this->factions);return ["factions"=>count($this->factions),"agents"=>array_sum($sizes),"largest"=>max($sizes)];}
    public function ensureWorld():void{
        if($this->mapReady||$this->mapBuildStarted){return;}
        if($this->world===null){$this->world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");}
        $this->mapBuildStarted=true;
        $chunks=[];
        $addChunk=static function(int $chunkX,int $chunkZ)use(&$chunks):void{$chunks[$chunkX.":".$chunkZ]=[$chunkX,$chunkZ];};
        // Populate every chunk intersecting the 126-block Warzone disk before laying its platform.
        for($chunkX=-9;$chunkX<=9;++$chunkX){
            for($chunkZ=-9;$chunkZ<=9;++$chunkZ){
                $centreX=$chunkX*16+8;$centreZ=$chunkZ*16+8;
                if(($centreX*$centreX)+($centreZ*$centreZ)<=140*140){$addChunk($chunkX,$chunkZ);}
            }
        }
        // Each base loads the exact chunk rectangle needed for its 46x46 defensive footprint.
        foreach($this->factions as $f){
            // Load every chunk intersecting the outermost water buffer (radius 23).
            $minChunkX=(int)floor(((int)$f["base_x"]-24)/16);
            $maxChunkX=(int)floor(((int)$f["base_x"]+24)/16);
            $minChunkZ=(int)floor(((int)$f["base_z"]-24)/16);
            $maxChunkZ=(int)floor(((int)$f["base_z"]+24)/16);
            for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){$addChunk($chunkX,$chunkZ);}
            }
        }
        $pending=count($chunks);
        $failed=false;
        foreach(array_values($chunks) as [$chunkX,$chunkZ]){
            $this->world->orderChunkPopulation($chunkX,$chunkZ,null)->onCompletion(
                function()use(&$pending,&$failed):void{
                    if($failed){return;}
                    --$pending;
                    if($pending===0){$this->finishMapBuild();}
                },
                function()use(&$failed):void{
                    $failed=true;
                    $this->mapBuildStarted=false;
                    $this->plugin->getLogger()->error("Faction map chunk population failed; the build can be retried.");
                }
            );
        }
        $this->plugin->getLogger()->info("Faction map terrain generation queued for ".$pending." chunks covering the Warzone disk and 20 faction bases.");
    }
    private function finishMapBuild():void{
        if($this->world===null){return;}
        try{
            $this->buildHub($this->world);
            foreach($this->factions as $f){$this->buildBase($this->world,$f);}
            $this->spawnFactionSentries();
            $this->mapReady=true;
            $this->plugin->getLogger()->info("Faction map ready: 20 original bases, 298 persistent AI agents and loot vaults.");
        }catch(\Throwable $exception){
            $this->mapBuildStarted=false;
            $this->plugin->getLogger()->error("Faction map build failed: ".$exception->getMessage());
        }
    }
    public function getTemporaryBattlefield(string $enemyFaction,string $location="warzone"):?array{
        if(!$this->mapReady||$this->world===null){return null;}
        $location=strtolower($location);
        $x=0;$z=0;$label="Warzone";
        if($location==="base"){
            $found=null;
            foreach($this->factions as $faction){
                if(strcasecmp((string)$faction["name"],$enemyFaction)===0){$found=$faction;break;}
            }
            if($found===null){return null;}
            $x=(int)$found["base_x"]+34;
            $z=(int)$found["base_z"]+34;
            $label=$found["name"]." outer battlefield";
        }elseif($location!=="warzone"){
            return null;
        }
        return ["world"=>$this->world,"x"=>$x+0.5,"y"=>$this->floorY+1.0,"z"=>$z+0.5,"label"=>$label];
    }
    public function isReady():bool{return $this->mapReady;}

    /** Launch one physical captain from each AI faction towards its assigned base. */
    public function startFactionGame():bool{
        if(!$this->mapReady || $this->world===null || $this->landRushActive || $this->landRushUnits!==[]){
            return false;
        }
        if($this->plugin->getHistory()->getSeason()["state"] === "EOTW_ACTIVE"){
            return false;
        }
        $spawn=$this->world->getSpawnLocation();
        $this->landRushActive=true;
        $this->landRushStartedTick=$this->tick;
        foreach($this->factions as $index=>$faction){
            $angle=deg2rad($index*18.0);
            $npc=new Human(new Location(
                $spawn->x+cos($angle)*3.0,
                $spawn->y,
                $spawn->z+sin($angle)*3.0,
                $this->world,
                rad2deg($angle)+180.0,
                0.0
            ),BotMatchService::createBotSkin());
            $npc->setNameTag("Ã‚Â§e".$faction["members"][0]["name"]." Ã‚Â§7Ã¢â‚¬â€ Ã‚Â§6".$faction["name"]." Land Rush");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $this->equipCaptainProgression($npc,$faction["members"][0]);
            $npc->spawnToAll();
            $this->landRushUnits[]=[
                "npc"=>$npc,
                "faction"=>$faction,
                "target_x"=>(float)$faction["base_x"],
                "target_z"=>(float)$faction["base_z"],
                "arrived"=>false,
                "build_step"=>0
            ];
        }
        $this->plugin->getServer()->broadcastMessage("Ã‚Â§6Ã‚Â§lSTART OF THE WORLD! Ã‚Â§rÃ‚Â§e20 AI faction captains have launched from Spawn. Race for territory!");
        $this->plugin->getLogger()->info("SOTW land rush started: ".count($this->landRushUnits)." physical AI faction captains deployed.");
        return true;
    }

    private function updateLandRush():void{
        if(!$this->landRushActive || $this->world===null){return;}
        $arrived=0;
        foreach($this->landRushUnits as &$unit){
            $npc=$unit["npc"];
            if($npc->isClosed() || !$npc->isAlive()){
                $unit["arrived"]=true;
                $unit["build_step"]=112;
                ++$arrived;
                continue;
            }
            if($unit["arrived"]){
                // The faction's full sky vault is generated by the map builder; the captain now guards it.
                $unit["build_step"]=112;
                ++$arrived;
                continue;
            }
            $position=$npc->getPosition();
            $dx=(float)$unit["target_x"]-$position->x;
            $dz=(float)$unit["target_z"]-$position->z;
            $distance=sqrt($dx*$dx+$dz*$dz);
            if($distance<=7.0){
                $faction=$unit["faction"];
                $claimed=$this->plugin->getFactionTerritory()->claimAi(
                    $this->world->getFolderName(),
                    (int)$unit["target_x"],
                    (int)$unit["target_z"],
                    (string)$faction["id"]
                );
                $unit["arrived"]=true;
                $unit["build_step"]=$claimed?0:112;
                $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
                $status=$claimed?"Ã‚Â§aCLAIMED / BUILDING":"Ã‚Â§cCONTESTED";
                $npc->setNameTag("Ã‚Â§e".$faction["members"][0]["name"]." Ã‚Â§7Ã¢â‚¬â€ Ã‚Â§6".$faction["name"]." Ã‚Â§8[".$status."Ã‚Â§8]");
                $this->plugin->getServer()->broadcastMessage("Ã‚Â§6LAND RUSH Ã‚Â§8Ã‚Â» ".$status." Ã‚Â§f".$faction["name"]." Ã‚Â§7reached its assigned base.");
                $this->plugin->getHistory()->record("ai_land_rush",(string)$faction["id"],(string)$faction["id"],"",$claimed?"Captured its starting territory":"Reached a contested starting territory",3);
                continue;
            }
            if($distance>0.01){
                $speed=0.30;
                $npc->setMotion(new Vector3(($dx/$distance)*$speed,$npc->getMotion()->y,($dz/$distance)*$speed));
                if($this->tick%20===0 && $position->y<($this->floorY+4)){
                    $npc->setMotion(new Vector3(($dx/$distance)*$speed,0.34,($dz/$distance)*$speed));
                }
            }
        }
        unset($unit);
        if($arrived>=count($this->landRushUnits)){
            $this->landRushActive=false;
            $this->plugin->getServer()->broadcastMessage("Ã‚Â§6SOTW LAND RUSH Ã‚Â§8Ã‚Â» Ã‚Â§eThe opening territory race has finished. AI factions are holding their starting claims.");
            $this->plugin->getLogger()->info("SOTW land rush completed: all AI captains arrived or were lost.");
        }
    }
    public function smokeTest():void{
        if(!$this->mapReady||$this->world===null){throw new RuntimeException("Faction map is not ready");}
        $summary=$this->getSummary();
        if($summary["factions"]!==20||$summary["agents"]!==298||$summary["largest"]!==30){
            throw new RuntimeException("Faction roster size validation failed");
        }
        if(count($this->sentries)!==20){
            throw new RuntimeException("Expected one active faction captain sentry per base");
        }
        $spawn=$this->world->getSpawnLocation();
        $spawnX=(int)floor($spawn->x);
        $spawnZ=(int)floor($spawn->z);
        if($spawn->y<$this->floorY+30){
            throw new RuntimeException("Elevated spaceship spawn height validation failed");
        }
        $waterId=VanillaBlocks::WATER()->getTypeId();
        // The old decorative edge marker is not a gameplay invariant; validate the live arena floor and vaults below.
        if(!$this->world->getBlockAt($spawnX,$this->floorY,$spawnZ+80)->isSolid()){
            throw new RuntimeException("Central Warzone platform / faction lane is missing");
        }
        $companionRoute=BotPathfinder::findWorldPath(
            $this->world,
            new Vector3($spawnX+3,$this->floorY+1,$spawnZ+80),
            new Vector3($spawnX-3,$this->floorY+1,$spawnZ+80),
            8,
            120
        );
        if($companionRoute===[]){
            throw new RuntimeException("Faction-world companion pathfinding could not find a route across the central Warzone lane");
        }
        for($x=-4;$x<=4;++$x){
            for($z=-4;$z<=4;++$z){
                $actualId=$this->world->getBlockAt($spawnX+$x,$this->floorY+1,$spawnZ+$z)->getTypeId();
                if($actualId!==$waterId){
                    throw new RuntimeException("Warzone landing water basin validation failed at ".$x.",".$z." (expected ".$waterId.", got ".$actualId.")");
                }
            }
        }
        $vaults=0;
        foreach($this->factions as $f){
            $tile=$this->world->getTileAt((int)$f["base_x"],$this->floorY+1,(int)$f["base_z"]);
            if(!$tile instanceof Chest||count($tile->getInventory()->getContents())<9){throw new RuntimeException("Missing or empty faction starter cache: ".$f["name"]);}
            $vaultY=max(70,$this->floorY+72);
            // Validate away from the cardinal entrance tunnel, which intentionally cuts through one wall.
            $vaultCore=$this->world->getBlockAt((int)$f["base_x"]-8,$vaultY+5,(int)$f["base_z"]+7);
            $vaultWater=$this->world->getBlockAt((int)$f["base_x"]-9,$vaultY+5,(int)$f["base_z"]+7);
            $buffer=$this->world->getBlockAt((int)$f["base_x"]-11,$vaultY+5,(int)$f["base_z"]+7);
            $outerBuffer=$this->world->getBlockAt((int)$f["base_x"]-21,$vaultY+5,(int)$f["base_z"]+7);
            $roofWater=$this->world->getBlockAt((int)$f["base_x"],$vaultY+14,(int)$f["base_z"]);
            $roofArmour=$this->world->getBlockAt((int)$f["base_x"],$vaultY+15,(int)$f["base_z"]);
            if($vaultCore->getTypeId()!==VanillaBlocks::OBSIDIAN()->getTypeId()||$vaultWater->getTypeId()!==$waterId||$buffer->getTypeId()===VanillaBlocks::AIR()->getTypeId()||$outerBuffer->getTypeId()===VanillaBlocks::AIR()->getTypeId()||$roofWater->getTypeId()!==$waterId||$roofArmour->getTypeId()!==VanillaBlocks::OBSIDIAN()->getTypeId()){
                throw new RuntimeException("Sky vault core / water jacket / six-layer buffer / roof validation failed for ".$f["name"]);
            }
            $storageTile=$this->world->getTileAt((int)$f["base_x"]-4,$vaultY+8,(int)$f["base_z"]-4);
            if(!$storageTile instanceof Chest){throw new RuntimeException("Missing sky-vault storage chest for ".$f["name"]);}
            [$entryX,$entryZ]=$this->getBaseFacing($f);
            if($this->world->getBlockAt((int)$f["base_x"]+$entryX*12,$vaultY+4,(int)$f["base_z"]+$entryZ*12)->getTypeId()!==$waterId){
                throw new RuntimeException("Missing water-filled armored vault entrance for ".$f["name"]);
            }
            if(method_exists(VanillaBlocks::class,"MONSTER_SPAWNER")&&$this->world->getBlockAt((int)$f["base_x"]-3,$vaultY+9,(int)$f["base_z"]-3)->getTypeId()!==VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){
                throw new RuntimeException("Missing spawner room for ".$f["name"]);
            }
            $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $cellX=$cx+$fx*2;$cellZ=$cz+$fz*2;
            $cellWater=$this->world->getBlockAt($cellX,$this->floorY-2,$cellZ);
            $cellHead=$this->world->getBlockAt($cellX,$this->floorY-1,$cellZ);
            $side=$this->world->getBlockAt($cellX+$rx,$this->floorY-2,$cellZ+$rz);
            $rescueGate=$this->world->getBlockAt($cx+$fx,$this->floorY-2,$cz+$fz);
            $channelX=$cx+$fx*10;$channelZ=$cz+$fz*10;
            $channelWater=$this->world->getBlockAt($channelX,$this->floorY+1,$channelZ);
            if($cellWater->getTypeId()!==$waterId||$cellHead->isSolid()||$side->getTypeId()!==VanillaBlocks::IRON_BARS()->getTypeId()||$rescueGate->getTypeId()!==VanillaBlocks::STONE_BRICKS()->getTypeId()||$channelWater->getTypeId()!==$waterId){
                throw new RuntimeException("Derp cell / inward water channel validation failed for ".$f["name"]);
            }
            ++$vaults;
        }
        $spawn=$this->world->getSafeSpawn();
        $npc=new Human(new Location($spawn->x+4.0,$spawn->y,$spawn->z,$this->world,0.0,0.0),BotMatchService::createBotSkin());
        $npc->spawnToAll();
        $target=new Human(new Location($spawn->x+6.0,$spawn->y,$spawn->z,$this->world,0.0,0.0),BotMatchService::createBotSkin());
        $target->spawnToAll();
        $healthBefore=$target->getHealth();
        $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));
        if($target->getHealth()>=$healthBefore){
            $target->close();
            $npc->close();
            throw new RuntimeException("Guardian melee damage event did not apply damage");
        }
        $medicPotion=new SplashPotion(new Location($npc->getEyePos()->x,$npc->getEyePos()->y,$npc->getEyePos()->z,$this->world,0.0,0.0),$npc,PotionType::STRONG_HEALING());
        $medicPotion->setMotion(new Vector3(0.0,0.1,0.5));
        $medicPotion->spawnToAll();
        $medicPotion->close();
        $target->close();
        $eye=$npc->getEyePos();
        $arrow=new Arrow(new Location($eye->x,$eye->y,$eye->z,$this->world,0.0,0.0),$npc,false);
        $arrow->setBaseDamage(2.0 * $this->plugin->getAdminControls()->damageMultiplier());
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setMotion(new Vector3(0.0,0.1,2.0));
        $arrow->spawnToAll();
        $arrow->close();
        $npc->close();
        $charge=new PrimedTNT(new Location($spawn->x+8.0,$spawn->y+1.0,$spawn->z,$this->world,0.0,0.0),null);
        $charge->setFuse(1);
        $charge->close();
        $this->plugin->getLogger()->info("Faction smoke test passed: ".$vaults." populated vault chests, derp rescue channels, 20 sentries and a Human-to-Arrow / TNT entity cycle.");
    }

    private function buildHub(World $world):void{
        $spawn=$world->getSafeSpawn();
        $sx=(int)floor($spawn->x);
        $sz=(int)floor($spawn->z);
        $spawnY=(int)floor($spawn->y);
        $below=$world->getBlockAt($sx,$spawnY-1,$sz);
        // Persisted elevated spawn coordinates must not shift the Warzone floor on later restarts.
        $y=$spawnY>=35?$spawnY-35:($below->getTypeId()===VanillaBlocks::BEACON()->getTypeId()?$spawnY-2:max(3,$spawnY-1));
        $this->floorY=$y;

        // Build the large central PvP Warzone once. The marker avoids tens of thousands of block writes on every boot.
        $mapMarker=$world->getBlockAt($sx+123,$y,$sz);
        if($mapMarker->getTypeId()!==VanillaBlocks::GOLD()->getTypeId()){
            $radius=126;
            for($x=-$radius;$x<=$radius;++$x){
                $zLimit=(int)floor(sqrt(($radius*$radius)-($x*$x)));
                for($z=-$zLimit;$z<=$zLimit;++$z){
                    $distanceSquared=$x*$x+$z*$z;
                    $block=$distanceSquared>=120*120?VanillaBlocks::POLISHED_BLACKSTONE_BRICKS():($distanceSquared>=116*116?VanillaBlocks::DARK_PRISMARINE():VanillaBlocks::SMOOTH_STONE());
                    $world->setBlockAt($sx+$x,$y,$sz+$z,$block);
                }
            }
            // Twenty 5-wide faction lanes connect the central PvP floor to each inward-facing derp entrance.
            foreach($this->factions as $f){
                $dx=(int)$f["base_x"]-$sx;
                $dz=(int)$f["base_z"]-$sz;
                $length=max(1.0,sqrt($dx*$dx+$dz*$dz));
                $ux=$dx/$length;$uz=$dz/$length;
                $rx=-$uz;$rz=$ux;
                for($step=18;$step<=126;++$step){
                    $pathX=(int)round($sx+$ux*$step);
                    $pathZ=(int)round($sz+$uz*$step);
                    for($width=-2;$width<=2;++$width){
                        $px=(int)round($pathX+$rx*$width);
                        $pz=(int)round($pathZ+$rz*$width);
                        $world->setBlockAt($px,$y,$pz,abs($width)===2?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::DARK_PRISMARINE());
                    }
                    if($step%12===0){
                        $world->setBlockAt($pathX,$y,$pathZ,VanillaBlocks::GOLD());
                    }
                }
            }
            // A marked central arena ring gives the Warzone a recognisable focal point.
            for($x=-24;$x<=24;++$x){
                for($z=-24;$z<=24;++$z){
                    $d=$x*$x+$z*$z;
                    if($d>=18*18&&$d<=24*24){
                        $world->setBlockAt($sx+$x,$y,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE());
                    }
                }
            }
            $world->setBlockAt($sx+123,$y,$sz,VanillaBlocks::GOLD());
        }

        // The Warzone landing deck stays at ground level; a water basin makes the spawn drop safe.
        for($x=-12;$x<=12;++$x){
            for($z=-12;$z<=12;++$z){
                $distance=$x*$x+$z*$z;
                if($distance<=144){
                    $world->setBlockAt($sx+$x,$y,$sz+$z,$distance>100?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::SMOOTH_STONE());
                }
            }
        }
        for($x=-4;$x<=4;++$x){
            for($z=-4;$z<=4;++$z){
                $world->setBlockAt($sx+$x,$y+1,$sz+$z,VanillaBlocks::WATER());
            }
        }
        foreach([[-12,-12],[-12,12],[12,-12],[12,12]] as [$dx,$dz]){
            for($h=1;$h<=5;++$h){$world->setBlockAt($sx+$dx,$y+$h,$sz+$dz,VanillaBlocks::GOLD());}
        }

        // Elevated spaceship spawn: jump from the ship into the central Warzone water landing.
        $deckY=$y+32;
        for($x=-12;$x<=12;++$x){
            for($z=-12;$z<=12;++$z){
                if(($x*$x+$z*$z)<=144){
                    $world->setBlockAt($sx+$x,$deckY,$sz+$z,($x*$x+$z*$z)>100?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::SMOOTH_STONE());
                }
            }
        }
        foreach([[-12,-12],[-12,12],[12,-12],[12,12]] as [$dx,$dz]){
            for($h=1;$h<=5;++$h){$world->setBlockAt($sx+$dx,$deckY+$h,$sz+$dz,VanillaBlocks::GOLD());}
        }
        // Original spaceship silhouette: central hull, swept wings and glass cockpit.
        for($z=-9;$z<=5;++$z){
            for($x=-1;$x<=1;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
        }
        for($z=-4;$z<=2;++$z){
            for($x=-7;$x<=-2;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+$z,VanillaBlocks::DARK_PRISMARINE());}
            for($x=2;$x<=7;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+$z,VanillaBlocks::DARK_PRISMARINE());}
        }
        foreach([-1,0,1] as $dx){$world->setBlockAt($sx+$dx,$deckY+2,$sz-9,VanillaBlocks::GLASS());}
        foreach([-1,1] as $dx){$world->setBlockAt($sx+$dx,$deckY+1,$sz+6,VanillaBlocks::GOLD());}
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){$world->setBlockAt($sx+$x,$deckY+2,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
        }
        $world->setBlockAt($sx,$deckY+2,$sz,VanillaBlocks::BEACON());
        $world->setSpawnLocation(new Vector3($sx+0.5,$deckY+3,$sz+0.5));
    }
    private function buildBase(World $world,array $f):void{
        $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];$y=$this->floorY;
        for($x=-6;$x<=6;++$x){for($z=-6;$z<=6;++$z){
            $world->setBlockAt($cx+$x,$y,$cz+$z,VanillaBlocks::STONE_BRICKS());
            if(abs($x)===6||abs($z)===6){for($h=1;$h<=5;++$h){$world->setBlockAt($cx+$x,$y+$h,$cz+$z,VanillaBlocks::OBSIDIAN());}}
        }}
        for($x=-6;$x<=6;++$x){for($z=-6;$z<=6;++$z){$world->setBlockAt($cx+$x,$y+6,$cz+$z,VanillaBlocks::DARK_PRISMARINE());}}
        foreach([[-5,-5],[-5,5],[5,-5],[5,5]] as [$dx,$dz]){for($h=1;$h<=8;++$h){$world->setBlockAt($cx+$dx,$y+$h,$cz+$dz,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}}
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        for($offset=-1;$offset<=1;++$offset){
            for($height=1;$height<=3;++$height){
                $world->setBlockAt($cx+$fx*6+$rx*$offset,$y+$height,$cz+$fz*6+$rz*$offset,VanillaBlocks::AIR());
            }
        }
        $world->setBlockAt($cx,$y+1,$cz,VanillaBlocks::CHEST());
        $tile=$world->getTileAt($cx,$y+1,$cz);
        if(!$tile instanceof Chest){
            $tile=new Chest($world,new Vector3($cx,$y+1,$cz));
            $world->addTile($tile);
        }
        $tile->setName("Ã‚Â§6".$f["name"]." Vault");
        if(count($tile->getInventory()->getContents())===0){
            $tile->getInventory()->addItem(GearService::godSword(),GearService::godBow(),GearService::godChestplate(),GearService::godHelmet(),GearService::godLeggings(),GearService::godBoots(),VanillaItems::ARROW()->setCount(32),VanillaItems::GOLDEN_APPLE()->setCount(8),VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()),VanillaItems::DIAMOND()->setCount(16),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("simple"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("unique"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("elite"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("ultimate"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("legendary"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeWhiteScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTntCharge(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeCreeperEgg(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeEnchantmentOrb(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeMagicDust(10),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeRandomizationScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeBlackScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTransmogScroll());
        }
        $this->buildDerp($world,$f);
        $this->buildVault($world,$f);
        $this->builtBases[$f["id"]]=true;
    }
    /** Build an actual cannon-resistant Factions vault, elevated above the Warzone. */
    private function buildVault(World $world,array $f):void{
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $vy=max(70,$this->floorY+72);
        $outer=-8;
        // 16x16 hollow core. Three-block obsidian shell, floor and roof.
        for($x=-8;$x<=7;++$x){
            for($z=-8;$z<=7;++$z){
                for($dy=0;$dy<=13;++$dy){
                    $edgeX=$x<=-6||$x>=5;
                    $edgeZ=$z<=-6||$z>=5;
                    $floorOrRoof=$dy<=2||$dy>=11;
                    if($floorOrRoof||$edgeX||$edgeZ){
                        $world->setBlockAt($cx+$x,$vy+$dy,$cz+$z,VanillaBlocks::OBSIDIAN());
                    }
                }
            }
        }
        // Three internal floors, with a clear central service shaft.
        foreach([3,7,10] as $floorOffset){
            for($x=-5;$x<=4;++$x){
                for($z=-5;$z<=4;++$z){
                    if(abs($x)<=1&&abs($z)<=1){continue;}
                    $world->setBlockAt($cx+$x,$vy+$floorOffset,$cz+$z,VanillaBlocks::STONE_BRICKS());
                }
            }
        }
        // Water source coverage on all four exterior faces of the obsidian core.
        for($dy=3;$dy<=10;++$dy){
            for($offset=-8;$offset<=7;++$offset){
                $world->setBlockAt($cx-9,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                $world->setBlockAt($cx+8,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                $world->setBlockAt($cx+$offset,$vy+$dy,$cz-9,VanillaBlocks::WATER());
                $world->setBlockAt($cx+$offset,$vy+$dy,$cz+8,VanillaBlocks::WATER());
            }
        }
        // Spawner chamber: suspended cages over a central water-fed drop shaft.
        $spawnerAvailable=method_exists(VanillaBlocks::class,"MONSTER_SPAWNER");
        for($x=-3;$x<=2;$x+=5){
            for($z=-3;$z<=2;$z+=5){
                for($dx=0;$dx<=1;++$dx){
                    for($dz=0;$dz<=1;++$dz){
                        $world->setBlockAt($cx+$x+$dx,$vy+9,$cz+$z+$dz,
                            $spawnerAvailable?VanillaBlocks::MONSTER_SPAWNER():VanillaBlocks::GLOWSTONE()
                        );
                    }
                }
            }
        }
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){
                if(abs($x)===2||abs($z)===2){
                    $world->setBlockAt($cx+$x,$vy+10,$cz+$z,VanillaBlocks::IRON_BARS());
                }
            }
        }
        for($dy=4;$dy<=9;++$dy){
            $world->setBlockAt($cx,$vy+$dy,$cz,VanillaBlocks::WATER());
        }
        // Water-stream arms carry spawned mobs from the spawner deck into the central drop shaft.
        for($offset=2;$offset<=4;++$offset){
            foreach([[-$offset,0],[$offset,0],[0,-$offset],[0,$offset]] as [$dx,$dz]){
                $world->setBlockAt($cx+$dx,$vy+8,$cz+$dz,VanillaBlocks::WATER());
            }
        }
        if(method_exists(VanillaBlocks::class,"HOPPER")){
            $world->setBlockAt($cx,$vy+3,$cz,VanillaBlocks::HOPPER());
        }else{
            $world->setBlockAt($cx,$vy+3,$cz,VanillaBlocks::IRON_BARS());
        }
        // Storage / brewing / enchanting level.
        // Four paired rows of double chests for faction storage.
        foreach([[-4,-4],[-3,-4],[-4,-2],[-3,-2],[3,2],[4,2],[3,4],[4,4]] as [$dx,$dz]){
            $bx=$cx+$dx;$bz=$cz+$dz;
            $world->setBlockAt($bx,$vy+8,$bz,VanillaBlocks::CHEST());
            $tile=$world->getTileAt($bx,$vy+8,$bz);
            if(!$tile instanceof Chest){
                $tile=new Chest($world,new Vector3($bx,$vy+8,$bz));
                $world->addTile($tile);
            }
            $tile->setName("Ã‚Â§6".$f["name"]." Storage");
        }
        $world->setBlockAt($cx-2,$vy+8,$cz,VanillaBlocks::ENCHANTING_TABLE());
        foreach([-1,0,1] as $dx){
            $world->setBlockAt($cx+$dx,$vy+8,$cz+3,VanillaBlocks::BREWING_STAND());
        }
        // Roof: triple obsidian cap, continuous water blanket, then slab armour.
        for($x=-8;$x<=7;++$x){
            for($z=-8;$z<=7;++$z){
                $world->setBlockAt($cx+$x,$vy+14,$cz+$z,VanillaBlocks::WATER());
                if(method_exists(VanillaBlocks::class,"OBSIDIAN_SLAB")){
                    $world->setBlockAt($cx+$x,$vy+15,$cz+$z,VanillaBlocks::OBSIDIAN_SLAB());
                }else{
                    $world->setBlockAt($cx+$x,$vy+15,$cz+$z,VanillaBlocks::OBSIDIAN());
                }
            }
        }
        // Six spaced defensive rings, checker-patterned obsidian/cobblestone.
        // Water source curtains sit on the outside of each ring as blast buffers.
        $radii=[11,13,15,17,19,21];
        foreach($radii as $ringIndex=>$radius){
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$radius;$offset<=$radius;++$offset){
                    foreach([[$cx-$radius,$cz+$offset],[$cx+$radius,$cz+$offset],[$cx+$offset,$cz-$radius],[$cx+$offset,$cz+$radius]] as [$wx,$wz]){
                        $material=(($offset+$dy+$ringIndex)&1)===0?VanillaBlocks::OBSIDIAN():VanillaBlocks::COBBLESTONE();
                        $world->setBlockAt($wx,$vy+$dy,$wz,$material);
                    }
                }
            }
            $waterRadius=$radius+1;
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$waterRadius;$offset<=$waterRadius;++$offset){
                    $world->setBlockAt($cx-$waterRadius,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$waterRadius,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$offset,$vy+$dy,$cz-$waterRadius,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$offset,$vy+$dy,$cz+$waterRadius,VanillaBlocks::WATER());
                }
            }
            // Lava/water regeneration troughs at the top of each defensive ring.
            for($offset=-$radius;$offset<=$radius;++$offset){
                $x=$cx+$offset;
                $z=$cz+$radius;
                if($offset%4===0){
                    $world->setBlockAt($x,$vy+14,$z,VanillaBlocks::LAVA());
                }elseif($offset%4===2){
                    $world->setBlockAt($x,$vy+14,$z,VanillaBlocks::WATER());
                }
            }
        }
        // Water-filled, one-block-wide armored access tunnel through every buffer and into the core.
        // It remains blast-buffered by water and is deliberately narrow enough to defend.
        [$entryX,$entryZ]=$this->getBaseFacing($f);
        for($distance=23;$distance>=-5;--$distance){
            $tunnelX=$cx+$entryX*$distance;
            $tunnelZ=$cz+$entryZ*$distance;
            $world->setBlockAt($tunnelX,$vy+4,$tunnelZ,VanillaBlocks::WATER());
            $world->setBlockAt($tunnelX,$vy+5,$tunnelZ,VanillaBlocks::WATER());
        }
        $this->plugin->getLogger()->info("Generated sky vault for ".$f["name"].": 16x16 triple-obsidian core, water jacket, six layered buffers, regen channels, spawner and utility floors.");
    }

    /** Incrementally restore missing buffer-wall blocks; one faction per second. */
    private function updateVaultRegen():void{
        if($this->world===null||$this->factions===[]){return;}
        $index=(int)(intdiv($this->tick,20)%count($this->factions));
        $f=$this->factions[$index];
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $vy=max(70,$this->floorY+72);
        $radii=[11,13,15,17,19,21];
        foreach($radii as $ringIndex=>$radius){
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$radius;$offset<=$radius;++$offset){
                    foreach([[$cx-$radius,$cz+$offset],[$cx+$radius,$cz+$offset],[$cx+$offset,$cz-$radius],[$cx+$offset,$cz+$radius]] as [$wx,$wz]){
                        if($this->world->getBlockAt($wx,$vy+$dy,$wz)->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
                            $block=(($offset+$dy+$ringIndex)&1)===0?VanillaBlocks::OBSIDIAN():VanillaBlocks::COBBLESTONE();
                            $this->world->setBlockAt($wx,$vy+$dy,$wz,$block);
                        }
                    }
                }
                $waterRadius=$radius+1;
                for($offset=-$waterRadius;$offset<=$waterRadius;++$offset){
                    foreach([[$cx-$waterRadius,$cz+$offset],[$cx+$waterRadius,$cz+$offset],[$cx+$offset,$cz-$waterRadius],[$cx+$offset,$cz+$waterRadius]] as [$wx,$wz]){
                        if($this->world->getBlockAt($wx,$vy+$dy,$wz)->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
                            $this->world->setBlockAt($wx,$vy+$dy,$wz,VanillaBlocks::WATER());
                        }
                    }
                }
            }
        }
    }

    private function spawnFactionSentries():void{
        if($this->world===null||$this->sentries!==[]){return;}
        foreach($this->factions as $f){
            $member=$f["members"][0];
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];
            $npc=new Human(new Location($cx-$fx*2.0+0.5,$this->floorY+1,$cz-$fz*2.0+0.5,$this->world,0.0,0.0),BotMatchService::createBotSkin());
            $npc->setNameTag("Ã‚Â§c".$member["name"]." Ã‚Â§7Ã¢â‚¬â€ ".$f["name"]." Captain");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $this->equipCaptainProgression($npc,$member);
            $npc->spawnToAll();
            $this->sentries[]=["npc"=>$npc,"faction"=>$f["name"],"last_shot"=>0];
        }
    }
    private function updateFactionSentries():void{
        if($this->sentries===[]||$this->world===null){return;}
        foreach($this->sentries as &$sentry){
            $npc=$sentry["npc"];
            if($npc->isClosed()||!$npc->isAlive()){continue;}
            if($this->tick-(int)$sentry["last_shot"]<60){continue;}
            $grudges=$this->plugin->getHistory()->getBounties();
            $target=null;
            $targetScore=INF;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()!==$this->world){continue;}
                $distance=$npc->getPosition()->distanceSquared($player->getPosition());
                if($distance>28*28){continue;}
                $marked=isset($grudges[$player->getUniqueId()->toString()]);
                $score=$marked?(-1000.0+$distance):$distance;
                if($score<$targetScore){$targetScore=$score;$target=$player;}
            }
            if($target instanceof Player){
                $this->shoot($npc,$target);
                $sentry["last_shot"]=$this->tick;
            }
        }
        unset($sentry);
    }
    private function spawnCompanions(Player $player):void{
        if($this->world===null||$player->getWorld()!==$this->world){return;}
        $uuid=$player->getUniqueId()->toString();
        if(isset($this->companions[$uuid])){return;}
        if($this->factions===[]){return;}
        $home=$this->factions[0];
        $roles=["Guardian","Archer","Medic","Demolition"];
        $units=[];
        foreach($roles as $i=>$role){
            $member=$home["members"][$i+1]??$home["members"][0];
            $angle=deg2rad($i*90.0);
            $x=$player->getPosition()->x+cos($angle)*2.2;
            $z=$player->getPosition()->z+sin($angle)*2.2;
            $npc=new Human(new Location($x,$player->getPosition()->y,$z,$this->world,0.0,0.0),BotMatchService::createBotSkin());
            $npc->setNameTag("Ã‚Â§a".$member["name"]." Ã‚Â§7[VoidLegion ".$role."]");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItem(0,$role==="Archer"?VanillaItems::BOW():VanillaItems::DIAMOND_SWORD());
            if($role==="Archer"){$npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));}
            if($role==="Medic"){
                $npc->getInventory()->setItem(1,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
                $npc->getInventory()->setItem(2,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
            }
            if($role==="Demolition"){
                $npc->getInventory()->setItem(1,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTntCharge());
                $npc->getInventory()->setItem(2,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeCreeperEgg());
            }
            $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
            $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
            $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
            $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
            $npc->spawnToAll();
            $units[]=["npc"=>$npc,"role"=>$role,"next_path_tick"=>0,"path_waypoint"=>null];
        }
        $this->companions[$uuid]=["player"=>$player,"units"=>$units,"order"=>"follow","guard_x"=>$player->getPosition()->x,"guard_y"=>$player->getPosition()->y,"guard_z"=>$player->getPosition()->z,"last_heal"=>0,"last_rescue"=>0,"last_shot"=>0,"last_guardian_attack"=>0];
        $player->sendMessage("Ã‚Â§aVoidLegion squad deployed: Ã‚Â§fGuardian, Archer, Medic and Demolition.");
    }
    public function setCompanionOrder(Player $player,string $order):void{
        $uuid=$player->getUniqueId()->toString();
        if(!isset($this->companions[$uuid])){$player->sendMessage("Ã‚Â§cYour VoidLegion squad is not deployed. Enter the Warzone using /spawn or /wild first.");return;}
        if(!in_array($order,["follow","hold","guard"],true)){$player->sendMessage("Ã‚Â§cOrders: /f order <follow|hold|guard>");return;}
        $this->companions[$uuid]["order"]=$order;
        if($order==="guard"){
            $this->companions[$uuid]["guard_x"]=$player->getPosition()->x;
            $this->companions[$uuid]["guard_y"]=$player->getPosition()->y;
            $this->companions[$uuid]["guard_z"]=$player->getPosition()->z;
        }
        foreach($this->companions[$uuid]["units"] as $unit){$unit["npc"]->setMotion(new Vector3(0.0,0.0,0.0));}
        $message=match($order){"follow"=>"Ã‚Â§aYour squad is following you.","hold"=>"Ã‚Â§eYour squad has been ordered to hold position.","guard"=>"Ã‚Â§aYour squad is guarding this location."};
        $player->sendMessage("Ã‚Â§6SQUAD ORDER Ã‚Â§8Ã‚Â» ".$message);
    }
    private function despawnCompanions(string $uuid):void{
        $squad=$this->companions[$uuid]??null;
        if($squad===null){return;}
        foreach($squad["units"] as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        unset($this->companions[$uuid]);
    }
    private function updateCompanionMovement():void{
        foreach(array_keys($this->companions) as $uuid){
            $squad=$this->companions[$uuid];$player=$squad["player"];
            if(!$player->isConnected()||$player->isClosed()||$player->getWorld()!==$this->world){
                $this->despawnCompanions($uuid);
                continue;
            }
            foreach($squad["units"] as $index=>$unit){
                $npc=$unit["npc"];
                if($npc->isClosed()||!$npc->isAlive()){continue;}
                $position=$npc->getPosition();
                $order=(string)($squad["order"]??"follow");
                if($order==="hold"){$npc->setMotion(new Vector3(0.0,0.0,0.0));continue;}
                // Follow keeps formation; guard holds a compact formation around the location where the order was issued.
                [$offsetX,$offsetZ]=BotFormation::offset($index,$player->getLocation()->yaw);
                $anchorX=$order==="guard"?(float)$squad["guard_x"]:$player->getPosition()->x;
                $anchorY=$order==="guard"?(float)$squad["guard_y"]:$player->getPosition()->y;
                $anchorZ=$order==="guard"?(float)$squad["guard_z"]:$player->getPosition()->z;
                $target=new Vector3($anchorX+$offsetX,$anchorY,$anchorZ+$offsetZ);
                $dx=$target->x-$position->x;$dy=$target->y-$position->y;$dz=$target->z-$position->z;
                $distanceSquared=$dx*$dx+$dy*$dy+$dz*$dz;
                if($distanceSquared>24*24){
                    $npc->teleport(new Location($target->x+random_int(-2,2),$target->y,$target->z+random_int(-2,2),$this->world,0.0,0.0));
                    $squad["units"][$index]["path_waypoint"]=null;
                    $squad["units"][$index]["next_path_tick"]=$this->tick+10;
                }elseif($distanceSquared>3.0*3.0){
                    $distance=sqrt($distanceSquared);
                    $moveX=$dx/$distance*0.24;
                    $moveZ=$dz/$distance*0.24;
                    $verticalMotion=$npc->getMotion()->y;
                    $feetX=(int)floor($position->x+$moveX*1.5);
                    $feetY=(int)floor($position->y);
                    $feetZ=(int)floor($position->z+$moveZ*1.5);
                    $blocked=$this->world->getBlockAt($feetX,$feetY,$feetZ)->isSolid()
                        ||$this->world->getBlockAt($feetX,$feetY+1,$feetZ)->isSolid();
                    $waypoint=$unit["path_waypoint"]??null;
                    if($blocked||is_array($waypoint)){
                        if($this->tick>=(int)($unit["next_path_tick"]??0)){
                            $path=BotPathfinder::findWorldPath($this->world,$position,$target,8,120);
                            $waypoint=$path[0]??null;
                            $squad["units"][$index]["path_waypoint"]=$waypoint;
                            $squad["units"][$index]["next_path_tick"]=$this->tick+10;
                        }
                        if(is_array($waypoint)){
                            $waypointX=$waypoint[0]+0.5;
                            $waypointY=(float)$waypoint[1];
                            $waypointZ=$waypoint[2]+0.5;
                            $pathX=$waypointX-$position->x;
                            $pathZ=$waypointZ-$position->z;
                            $pathDistance=sqrt($pathX*$pathX+$pathZ*$pathZ);
                            if($pathDistance<=0.45){
                                $squad["units"][$index]["path_waypoint"]=null;
                                $squad["units"][$index]["next_path_tick"]=$this->tick;
                            }else{
                                $moveX=$pathX/$pathDistance*0.28;
                                $moveZ=$pathZ/$pathDistance*0.28;
                                if($waypointY>$position->y+0.45){$verticalMotion=max($verticalMotion,0.42);}
                            }
                        }elseif($blocked){
                            $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
                            $moveX=-($dz/$length)*0.28;
                            $moveZ=($dx/$length)*0.28;
                        }
                    }
                    $npc->setMotion(new Vector3($moveX,$verticalMotion,$moveZ));
                }else{
                    $squad["units"][$index]["path_waypoint"]=null;
                    $npc->setMotion(new Vector3(0.0,0.0,0.0));
                }
            }
            $this->companions[$uuid]=$squad;
        }
    }
    private function findTrappedFaction(Player $player):?array{
        if($this->world===null||$player->getWorld()!==$this->world){return null;}
        $position=$player->getPosition();
        foreach($this->factions as $f){
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $dx=$position->x-(int)$f["base_x"];$dz=$position->z-(int)$f["base_z"];
            $forward=$dx*$fx+$dz*$fz;$lateral=$dx*$rx+$dz*$rz;
            $vertical=$position->y-$this->floorY;
            if(abs($lateral)<=0.7&&$forward>=1.5&&$forward<=3.5&&$vertical>=-3.5&&$vertical<=0.6){return $f;}
        }
        return null;
    }
    private function shootAtHuman(Human $npc,Human $target):void{
        if($npc->isClosed()||$target->isClosed()||$npc->getWorld()!==$target->getWorld()){return;}
        $a=$npc->getEyePos();$b=$target->getEyePos();
        $dx=$b->x-$a->x;$dy=$b->y-$a->y;$dz=$b->z-$a->z;
        $length=sqrt($dx*$dx+$dy*$dy+$dz*$dz);
        if($length<0.001){return;}
        $arrow=new Arrow(new Location($a->x,$a->y,$a->z,$npc->getWorld(),0.0,0.0),$npc,false);
        $arrow->setBaseDamage(1.5 * $this->plugin->getAdminControls()->damageMultiplier());
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setMotion(new Vector3($dx/$length*2.4,$dy/$length*2.4+0.08,$dz/$length*2.4));
        $arrow->spawnToAll();
    }
    private function updateCompanions():void{
        foreach(array_keys($this->companions) as $uuid){
            $squad=$this->companions[$uuid];$player=$squad["player"];
            if(!$player->isConnected()||$player->isClosed()||$player->getWorld()!==$this->world){
                $this->despawnCompanions($uuid);
                continue;
            }
            if($player->isAlive()&&$player->getHealth()<=$player->getMaxHealth()*0.65&&$this->tick-(int)$squad["last_heal"]>=160){
                $medic=null;
                foreach($squad["units"] as $unit){
                    if($unit["role"]==="Medic"&&!$unit["npc"]->isClosed()&&$unit["npc"]->isAlive()){$medic=$unit["npc"];break;}
                }
                if($medic instanceof Human){
                    $from=$medic->getEyePos();
                    $to=$player->getEyePos();
                    $dx=$to->x-$from->x;
                    $dy=$to->y-$from->y;
                    $dz=$to->z-$from->z;
                    $distance=sqrt($dx*$dx+$dy*$dy+$dz*$dz);
                    if($distance>0.001){
                        $missing=$player->getMaxHealth()-$player->getHealth();
                        $potionType=$missing>=6.0?PotionType::STRONG_HEALING():PotionType::HEALING();
                        $potion=new SplashPotion(new Location($from->x,$from->y,$from->z,$this->world,0.0,0.0),$medic,$potionType);
                        $potion->setMotion(new Vector3($dx/$distance*0.75,$dy/$distance*0.75+0.10,$dz/$distance*0.75));
                        $potion->spawnToAll();
                        $this->companions[$uuid]["last_heal"]=$this->tick;
                        $player->sendMessage("Ã‚Â§aMedic threw a splash healing potion.");
                    }
                }
            }
            $trapped=$this->findTrappedFaction($player);
            if($trapped!==null&&$this->tick-(int)$squad["last_rescue"]>=200){
                [$fx,$fz]=$this->getBaseFacing($trapped);
                $gateX=(int)$trapped["base_x"]+$fx;
                $gateZ=(int)$trapped["base_z"]+$fz;
                $this->world->setBlockAt($gateX,$this->floorY-2,$gateZ,VanillaBlocks::AIR());
                $this->world->setBlockAt($gateX,$this->floorY-1,$gateZ,VanillaBlocks::AIR());
                $this->companions[$uuid]["last_rescue"]=$this->tick;
                $player->sendMessage("Ã‚Â§aDemolition ally breached the rescue gate. Ã‚Â§7Get out!");
            }
            if($this->tick-(int)$squad["last_guardian_attack"]>=20){
                $guardian=null;
                foreach($squad["units"] as $unit){
                    if($unit["role"]==="Guardian"){$guardian=$unit["npc"];break;}
                }
                if($guardian instanceof Human&&!$guardian->isClosed()&&$guardian->isAlive()){
                    $target=null;
                    $nearestDistance=3.2*3.2;
                    foreach($this->sentries as $sentry){
                        if($sentry["faction"]===$this->factions[0]["name"]){continue;}
                        $enemy=$sentry["npc"];
                        if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$guardian->getWorld()){continue;}
                        $distance=$guardian->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$target=$enemy;}
                    }
                    foreach(($this->raidSessions[$uuid]["defenders"]??[]) as $enemy){
                        if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$guardian->getWorld()){continue;}
                        $distance=$guardian->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$target=$enemy;}
                    }
                    if($target instanceof Human){
                        $target->attack(new EntityDamageByEntityEvent($guardian,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));
                        $this->companions[$uuid]["last_guardian_attack"]=$this->tick;
                    }
                }
            }
            if($this->tick-(int)$squad["last_shot"]>=60){
                $archer=null;
                foreach($squad["units"] as $unit){if($unit["role"]==="Archer"){$archer=$unit["npc"];break;}}
                if($archer instanceof Human&&!$archer->isClosed()){
                    $nearest=null;$nearestDistance=24*24;
                    foreach($this->sentries as $sentry){
                        $enemy=$sentry["npc"];
                        if($sentry["faction"]===$this->factions[0]["name"]||$enemy->isClosed()||!$enemy->isAlive()){continue;}
                        $distance=$archer->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$nearest=$enemy;}
                    }
                    foreach(($this->raidSessions[$uuid]["defenders"]??[]) as $enemy){
                        if($enemy->isClosed()||!$enemy->isAlive()){continue;}
                        $distance=$archer->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$nearest=$enemy;}
                    }
                    if($nearest instanceof Human){$this->shootAtHuman($archer,$nearest);$this->companions[$uuid]["last_shot"]=$this->tick;}
                }
            }
        }
    }
    private function updateHomeWaypoints():void{
        if($this->world===null||$this->factions===[]){return;}
        $home=$this->factions[0];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $dx=(int)$home["base_x"]-$player->getPosition()->x;
            $dz=(int)$home["base_z"]-$player->getPosition()->z;
            $distance=(int)round(sqrt($dx*$dx+$dz*$dz));
            if($distance<=8){$player->sendTip("Ã‚Â§aÃ¢Å’â€“ HOME BASE: Ã‚Â§f".$home["name"]);continue;}
            $direction=abs($dx)>abs($dz)?($dx>0?"E":"W"):($dz>0?"S":"N");
            $player->sendTip("Ã‚Â§aÃ¢Å’â€“ HOME: Ã‚Â§f".$home["name"]." Ã‚Â§7".$distance."m Ã‚Â§f".$direction);
        }
    }
    private function getBaseFacing(array $f):array{
        $spawn=$this->world?->getSpawnLocation();
        $sx=$spawn?->x??0.0;
        $sz=$spawn?->z??0.0;
        $dx=$sx-(int)$f["base_x"];
        $dz=$sz-(int)$f["base_z"];
        if(abs($dx)>=abs($dz)){
            $fx=$dx>=0?1:-1;
            $fz=0;
        }else{
            $fx=0;
            $fz=$dz>=0?1:-1;
        }
        return [$fx,$fz,-$fz,$fx];
    }
    private function buildDerp(World $world,array $f):void{
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $y=$this->floorY;
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        $point=static fn(int $lateral,int $forward):array=>[$cx+$rx*$lateral+$fx*$forward,$cz+$rz*$lateral+$fz*$forward];

        // The entrance faces inward towards the central Warzone, not away from it.
        for($forward=7;$forward<=14;++$forward){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$y,$z,VanillaBlocks::PACKED_ICE());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                for($height=1;$height<=3;++$height){$world->setBlockAt($wallX,$y+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
            }
            if($forward>=8){$world->setBlockAt($x,$y+1,$z,VanillaBlocks::WATER());}
        }

        // Narrow the gate to a one-block-wide entry and step the water down to the lower platform.
        foreach([-1,1] as $side){
            [$wallX,$wallZ]=$point($side,6);
            for($height=1;$height<=3;++$height){$world->setBlockAt($wallX,$y+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
        }
        $steps=[
            [7,$y,$y+1],
            [6,$y-1,$y],
            [5,$y-2,$y-1],
            [4,$y-3,$y-2]
        ];
        foreach($steps as [$forward,$floor,$waterY]){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$floor,$z,VanillaBlocks::PACKED_ICE());
            $world->setBlockAt($x,$waterY,$z,VanillaBlocks::WATER());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                for($height=0;$height<=2;++$height){$world->setBlockAt($wallX,$floor+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
            }
        }

        // 1-wide, 2-high derp cell: the victim can still swing, eat and splash healing potions.
        for($forward=2;$forward<=3;++$forward){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$y-3,$z,VanillaBlocks::PACKED_ICE());
            $world->setBlockAt($x,$y-2,$z,VanillaBlocks::WATER());
            $world->setBlockAt($x,$y,$z,VanillaBlocks::STONE_BRICKS());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                $world->setBlockAt($wallX,$y-2,$wallZ,VanillaBlocks::IRON_BARS());
                $world->setBlockAt($wallX,$y-1,$wallZ,VanillaBlocks::IRON_BARS());
            }
        }

        // Breakable rescue gate at the inner end; TNT and Creeper Egg charges can open it.
        [$gateX,$gateZ]=$point(0,1);
        $world->setBlockAt($gateX,$y-2,$gateZ,VanillaBlocks::STONE_BRICKS());
        $world->setBlockAt($gateX,$y-1,$gateZ,VanillaBlocks::STONE_BRICKS());

        // Side firing ledges let defenders pressure the cell without suffocating the trapped player.
        foreach([-2,2] as $side){
            foreach([2,3] as $forward){
                [$ledgeX,$ledgeZ]=$point($side,$forward);
                $world->setBlockAt($ledgeX,$y-1,$ledgeZ,VanillaBlocks::STONE_BRICKS());
            }
        }
    }
    public function isNearDerp(Player $player):bool{
        if($this->world===null||$player->getWorld()!==$this->world){return false;}
        $position=$player->getPosition();
        foreach($this->factions as $f){
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $dx=$position->x-(int)$f["base_x"];
            $dz=$position->z-(int)$f["base_z"];
            $forward=$dx*$fx+$dz*$fz;
            $lateral=$dx*$rx+$dz*$rz;
            $vertical=$position->y-$this->floorY;
            if(abs($lateral)<=18.0&&$forward>=-2.0&&$forward<=20.0&&$vertical>=-8.0&&$vertical<=10.0){return true;}
        }
        return false;
    }
    public function setHomeWaypoint(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady||$this->world===null){
            $player->sendMessage("Ã‚Â§eThe Warzone is still preparing. Try setting your faction waypoint again shortly.");
            return;
        }
        $home=$this->factions[0];
        $target=new Position((int)$home["base_x"]+0.5,$this->floorY+1,(int)$home["base_z"]+0.5,$this->world);
        $player->setSpawn($target);
        $player->sendMessage("Ã‚Â§aHome waypoint set: Ã‚Â§f".$home["name"]." Ã‚Â§7Ã¢â‚¬â€ your HUD direction marker and respawn point now lead to your faction base.");
        $player->sendMessage("Ã‚Â§7Base coordinates: Ã‚Â§fX ".(int)$home["base_x"]." Ã‚Â§7| Ã‚Â§fZ ".(int)$home["base_z"]);
        if($player->getWorld()!==$this->world){
            $player->sendMessage("Ã‚Â§eEnter the Faction Warzone for the compass to guide you toward the base.");
        }
    }
    public function sendToSpawn(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady){$player->sendMessage("Ã‚Â§eFaction Warzone is generating its terrain and bases. Open the menu again in a moment.");return;}
        if($this->isRaiding($player)){$player->sendMessage("Ã‚Â§cUse /faction raidstop before returning to spawn.");return;}
        $player->teleport($this->world->getSafeSpawn());
        $this->spawnCompanions($player);
        $player->sendMessage("Ã‚Â§6Faction Warzone Ã‚Â§7Ã¢â‚¬â€ jump from the spaceship into the water landing, then fight across the Warzone toward 20 faction bases.");
    }
    public function sendToWild(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady||$this->world===null){
            $player->sendMessage("Ã‚Â§eThe Warzone is still preparing. Try /wild again shortly.");
            return;
        }
        if($this->isRaiding($player)){$player->sendMessage("Ã‚Â§cUse /faction raidstop before entering the wilderness.");return;}
        $angle=deg2rad(random_int(0,359));
        $radius=random_int(30,108);
        $x=(int)round(cos($angle)*$radius);
        $z=(int)round(sin($angle)*$radius);
        $player->teleport(new Position($x+0.5,$this->floorY+1,$z+0.5,$this->world));
        $this->spawnCompanions($player);
        $player->sendMessage("Ã‚Â§cWILDERNESS Ã‚Â§7Ã¢â‚¬â€ fight across the Warzone, watch the faction lanes and avoid enemy derps.");
    }
    public function startRaid(Player $player,string $factionId):void{
        $this->ensureWorld();
        if(!$this->mapReady){$player->sendMessage("Ã‚Â§eThe faction map is still generating. Try again in a moment.");return;}
        $uuid=$player->getUniqueId()->toString();
        if(isset($this->raidSessions[$uuid])){$player->sendMessage("Ã‚Â§cYou are already raiding a base.");return;}
        if($this->plugin->getBotMatches()->isBusy($player)||$this->plugin->getBotTeamMatches()->isBusy($player)||$this->plugin->getPracticeMatches()->isInMatch($player)){$player->sendMessage("Ã‚Â§cLeave your current Practice match before raiding.");return;}
        $index=null;foreach($this->factions as $i=>$f){if($f["id"]===$factionId){$index=$i;break;}}
        if($index===null){$player->sendMessage("Ã‚Â§cFaction not found.");return;}
        $f=$this->factions[$index];
        if((bool)($f["base_breached"]??false)){
            $player->sendMessage("Ãƒâ€šÃ‚Â§cThat base has already been breached this season. It cannot be farmed again.");
            return;
        }
        $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];$y=$this->floorY;
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        $snapshot=PlayerStateSnapshot::capture($player);
        $player->getInventory()->clearAll();$player->getArmorInventory()->clearAll();
        $player->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD()->setCustomName("Ã‚Â§bRaidbreaker"));
        $player->getInventory()->setItem(1,VanillaItems::BOW()->setCustomName("Ã‚Â§6Void Recurve"));
        $player->getInventory()->setItem(2,VanillaItems::ARROW()->setCount(64));
        $player->getInventory()->setItem(3,VanillaItems::GOLDEN_APPLE()->setCount(8));
        $player->getInventory()->setItem(4,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
        $player->getInventory()->setItem(5,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $player->getInventory()->setItem(6,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
        $player->getInventory()->setItem(7,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $player->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $player->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $player->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $player->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $player->setHealth((float)$player->getMaxHealth());$player->getHungerManager()->setFood(20);
        $player->teleport(new Position($cx+$fx*9.5+0.5,$y+1,$cz+$fz*9.5+0.5,$this->world));
        $this->spawnCompanions($player);
        $defenders=[];$defenderMembers=[];$count=min(5,max(2,count($f["members"])));
        for($i=0;$i<$count;++$i){
            $member=$f["members"][$i % count($f["members"])];
            $lateral=(($i%3)-1)*2.0;
            $back=2.0+intdiv($i,3)*2.0;
            $npc=new Human(new Location($cx+$rx*$lateral-$fx*$back,$y+1,$cz+$rz*$lateral-$fz*$back,$this->world,0.0,0.0),BotMatchService::createBotSkin());
            $npc->setNameTag("Ã‚Â§c".$member["name"]." Ã‚Â§7[".$f["name"]."]");$npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItem(0,$member["weapon"]==="bow"?VanillaItems::BOW():VanillaItems::DIAMOND_SWORD());
            $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
            $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount(4));
            $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());$npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());$npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());$npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
            $npc->spawnToAll();$defenders[]=$npc;$defenderMembers[$npc->getId()]=$member;
        }
        $this->raidSessions[$uuid]=["player"=>$player,"faction_index"=>$index,"snapshot"=>$snapshot,"defenders"=>$defenders,"defender_members"=>$defenderMembers,"last_shot"=>0,"next_attack"=>[],"next_heal"=>[],"defenders_cleared"=>false,"vault_loot"=>[]];
        $player->sendMessage("Ã‚Â§cRAID STARTED: Ã‚Â§f".$f["name"]." Ã‚Â§7Ã¢â‚¬â€ defeat ".$count." AI defenders to breach the vault.");
    }
    private function runOrganicDrama():void{
        if(!$this->plugin->getAdminControls()->isDramaEnabled()){return;}
        if(random_int(1,4)===1){
            $index=random_int(0,count($this->factions)-1);
            $f=$this->factions[$index];
            if(count($f["members"])>4){
                $memberIndex=random_int(2,count($f["members"])-1);
                $member=$f["members"][$memberIndex];
                array_splice($this->factions[$index]["members"],$memberIndex,1);
                $this->save();
                $line="Ã‚Â§7[LFF] Ã‚Â§f".$member["name"]." Ã‚Â§7got kicked from Ã‚Â§c".$f["name"]." Ã‚Â§7after a loot/leadership dispute. Looking for a new faction.";
                $this->plugin->getServer()->broadcastMessage($line);
                $this->plugin->getHistory()->record("faction_leave",$member["id"],$f["id"],$f["id"],$member["name"]." left ".$f["name"]." after a faction dispute",5);
            }
        }
        if(random_int(1,3)===1){
            $celebrities=$this->plugin->getHistory()->getCelebrities();
            $celebrity=$celebrities[array_rand($celebrities)];
            $lines=["Ã‚Â§8[Global] Ã‚Â§c".$celebrity["name"]."Ã‚Â§7: Warzone is free loot if you can hold your ground.","Ã‚Â§8[Global] Ã‚Â§6".$celebrity["name"]."Ã‚Â§7: Buying rare books. Bring something worth my time.","Ã‚Â§8[Global] Ã‚Â§d".$celebrity["name"]."Ã‚Â§7: Your faction's recent record is being noticed."];
            $this->plugin->getServer()->broadcastMessage($lines[array_rand($lines)]);
        }
    }
    public function worldEventSmokeTest():void{
        if(!$this->mapReady||$this->world===null){throw new RuntimeException("Warzone must be ready before testing events");}
        if($this->activeKoth!==[]){throw new RuntimeException("A KOTH event is already active");}
        $this->spawnEnvoyDrops();
        $this->startKoth();
        if($this->activeKoth===[]){throw new RuntimeException("KOTH event failed to initialise");}
    }

    public function onRun():void{
        ++$this->tick;
        $this->plugin->getFactionTerritory()->tickEotw();
        if($this->plugin->getAdminControls()->isPaused()){return;}
        if($this->tick%6000===0){$this->runOrganicDrama();}
        if($this->tick%5===0){$this->applyDerpCurrents();$this->updateCompanionMovement();$this->updateLandRush();$this->updateAiFactionAgents();}
        if($this->tick%20===0){$this->updateVaultRegen();}
        if($this->tick%1200===0){$this->updateAiGearProgression();$this->expandAiTerritories();}
        if($this->tick%20!==0){return;}
        foreach(array_keys($this->raidSessions) as $uuid){
            $session=$this->raidSessions[$uuid];$player=$session["player"];
            if(!$player->isConnected()||$player->isClosed()){$this->cleanup($uuid,false);continue;}
            $alive=array_values(array_filter($session["defenders"],static fn(Human $npc):bool=>!$npc->isClosed()&&$npc->isAlive()));
            $this->raidSessions[$uuid]["defenders"]=$alive;
            if(count($alive)===0){
                if(!($this->raidSessions[$uuid]["defenders_cleared"]??false)){
                    $this->raidSessions[$uuid]["defenders_cleared"]=true;
                    $player->sendMessage("DEFENDERS CLEARED - open the faction vault chest to extract the loot.");
                }
                continue;
            }
            foreach($alive as $npc){
                $member=$session["defender_members"][$npc->getId()]??[];
                $bow=($member["weapon"]??"sword")==="bow";
                $dx=$player->getPosition()->x-$npc->getPosition()->x;
                $dz=$player->getPosition()->z-$npc->getPosition()->z;
                $distance=sqrt($dx*$dx+$dz*$dz);
                if($distance>0.001){
                    $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());
                    $retreat=$healthRatio<0.30;
                    $approach=$bow?($distance>12.0):($distance>2.8);
                    $strafe=(!$retreat && !$approach && $distance<15.0);
                    if($retreat || $approach){
                        $direction=$retreat?-1.0:1.0;
                        $speed=$retreat?0.24:($bow?0.17:0.23);
                        $npc->setMotion(new Vector3($dx/$distance*$speed*$direction,$npc->getMotion()->y,$dz/$distance*$speed*$direction));
                    }elseif($strafe){
                        $sign=($npc->getId()%2===0)?1.0:-1.0;
                        $npc->setMotion(new Vector3(-$dz/$distance*0.12*$sign,$npc->getMotion()->y,$dx/$distance*0.12*$sign));
                    }
                    $nextHeal=(int)($this->raidSessions[$uuid]["next_heal"][$npc->getId()]??0);
                    if($healthRatio<0.55 && $this->tick>=$nextHeal && $npc->getInventory()->getItem(2)->getCount()>0){
                        $apple=$npc->getInventory()->getItem(2);
                        $apple->pop();
                        $npc->getInventory()->setItem(2,$apple);
                        $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+6.0));
                        $this->raidSessions[$uuid]["next_heal"][$npc->getId()]=$this->tick+200;
                    }
                    $nextAttack=(int)($this->raidSessions[$uuid]["next_attack"][$npc->getId()]??0);
                    if($bow && $distance<=18.0 && $this->tick>=$nextAttack){
                        $this->shoot($npc,$player);
                        $this->raidSessions[$uuid]["next_attack"][$npc->getId()]=$this->tick+40;
                    }elseif(!$bow && $distance<=3.2 && $this->tick>=$nextAttack){
                        $player->attack(new EntityDamageByEntityEvent($npc,$player,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));
                        $this->raidSessions[$uuid]["next_attack"][$npc->getId()]=$this->tick+20;
                    }
                }
            }
            $this->raidSessions[$uuid]["last_shot"]=$this->tick;
        }
        $this->updateHomeWaypoints();
        $this->updateFactionSentries();
        $this->updateCompanions();
        $this->updateAutonomousSkirmish();
        $this->updateWorldEvents();
        if($this->tick%1200===0&&$this->activeSkirmish===[]){$this->startAutonomousSkirmish();}
    }
    /** Spawn and steer visible AI faction workers, builders and scouts. */
    private function updateAiFactionAgents() : void{
        if(!$this->mapReady || $this->world===null || !$this->plugin->getAdminControls()->isCampaignsEnabled()){return;}
        if($this->tick%200===0){$this->reconcileAiFactionAgents();}
        foreach($this->aiAgents as $factionId=>&$roles){
            foreach($roles as $role=>&$agent){
                $npc=$agent["npc"];
                if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){unset($roles[$role]);continue;}
                if($role==="scout"){
                    $this->updateAiScout($factionId,$agent);
                }elseif($role==="worker"){
                    $this->updateAiWorker($factionId,$agent);
                }elseif($role==="builder"){
                    $this->updateAiBuilder($agent);
                }
            }
            unset($agent);
        }
        unset($roles);
    }

    private function reconcileAiFactionAgents() : void{
        foreach($this->factions as $faction){
            $id=(string)$faction["id"];
            if(!isset($this->aiAgents[$id]["scout"]) || $this->aiAgents[$id]["scout"]["npc"]->isClosed()){
                [$fx,$fz]=$this->getBaseFacing($faction);
                $x=(int)$faction["base_x"]+$fx*7+0.5;$z=(int)$faction["base_z"]+$fz*7+0.5;
                $npc=$this->createAiAgent($faction["members"][3]["name"]??"Scout",$faction["name"],"SCOUT",new Location($x,$this->floorY+1,$z,$this->world,0.0,0.0),VanillaItems::IRON_SWORD());
                $this->aiAgents[$id]["scout"]=["npc"=>$npc,"phase"=>1,"dir_x"=>(float)$fx,"dir_z"=>(float)$fz,"base_x"=>(float)$faction["base_x"],"base_z"=>(float)$faction["base_z"],"last_target_refresh"=>0,"last_report_tick"=>0,"target_id"=>""];
            }
            $state=$this->plugin->getAiFactionDirector()->getFactionState($id);
            $expansionStep=(int)($state["expansion"]??0);
            if($expansionStep>=1){
                $offsets=[[16,0],[0,16],[-16,0]];
                [$odx,$odz]=$state["outpost_offsets"][$expansionStep]??$offsets[$expansionStep-1];
                $claimX=(int)$faction["base_x"]+$odx;$claimZ=(int)$faction["base_z"]+$odz;
                $cx=(($claimX>>4)<<4)+8;$cz=(($claimZ>>4)<<4)+8;
                if(!isset($this->aiAgents[$id]["worker"]) || $this->aiAgents[$id]["worker"]["npc"]->isClosed()){
                    $npc=$this->createAiAgent($faction["members"][4]["name"]??"Miner",$faction["name"],"MINER",new Location($cx+2.5,8.0,$cz+3.5,$this->world,0.0,0.0),VanillaItems::IRON_PICKAXE());
                    $this->aiAgents[$id]["worker"]=["npc"=>$npc,"node"=>0,"next_mine_tick"=>$this->tick+40,"centre_x"=>(float)$cx,"centre_z"=>(float)$cz,"expansion_step"=>$expansionStep];
                }elseif((int)$this->aiAgents[$id]["worker"]["expansion_step"]!==$expansionStep){
                    $worker=$this->aiAgents[$id]["worker"];
                    $worker["npc"]->teleport(new Location($cx+2.5,8.0,$cz+3.5,$this->world,0.0,0.0));
                    $worker["npc"]->setMotion(new Vector3(0.0,0.0,0.0));
                    $worker["centre_x"]=(float)$cx;$worker["centre_z"]=(float)$cz;$worker["node"]=0;$worker["next_mine_tick"]=$this->tick+40;$worker["expansion_step"]=$expansionStep;
                    $this->aiAgents[$id]["worker"]=$worker;
                }
                if(!isset($this->aiAgents[$id]["builder"]) || $this->aiAgents[$id]["builder"]["npc"]->isClosed()){
                    $npc=$this->createAiAgent($faction["members"][1]["name"]??"Builder",$faction["name"],"BUILDER",new Location($cx+1.5,9.0,$cz+0.5,$this->world,0.0,0.0),VanillaBlocks::STONE_BRICKS()->asItem());
                    $this->aiAgents[$id]["builder"]=["npc"=>$npc,"step"=>0,"last_build_tick"=>$this->tick+20,"centre_x"=>(float)$cx,"centre_z"=>(float)$cz,"expansion_step"=>$expansionStep];
                }elseif((int)$this->aiAgents[$id]["builder"]["expansion_step"]!==$expansionStep){
                    $builder=$this->aiAgents[$id]["builder"];
                    $builder["npc"]->teleport(new Location($cx+1.5,9.0,$cz+0.5,$this->world,0.0,0.0));
                    $builder["npc"]->setMotion(new Vector3(0.0,0.0,0.0));
                    $builder["centre_x"]=(float)$cx;$builder["centre_z"]=(float)$cz;$builder["step"]=0;$builder["last_build_tick"]=$this->tick+20;$builder["expansion_step"]=$expansionStep;
                    $this->aiAgents[$id]["builder"]=$builder;
                }
            }
        }
    }

    private function createAiAgent(string $name,string $factionName,string $role,Location $location,\pocketmine\item\Item $tool) : Human{
        $npc=new Human($location,BotMatchService::createBotSkin());
        $npc->setNameTag("\xC2\xA7b".$name." \xC2\xA77[\xC2\xA7f".$factionName." \xC2\xA78| \xC2\xA7e".$role."\xC2\xA77]");
        $npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
        $npc->getInventory()->setItem(0,$tool);
        $npc->getArmorInventory()->setHelmet(VanillaItems::IRON_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::IRON_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::IRON_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::IRON_BOOTS());
        $npc->spawnToAll();
        return $npc;
    }

    private function steerAiAgent(Human $npc,float $targetX,float $targetZ,float $speed) : float{
        $position=$npc->getPosition();$dx=$targetX-$position->x;$dz=$targetZ-$position->z;
        $distance=sqrt($dx*$dx+$dz*$dz);
        if($distance>0.75){
            $npc->setMotion(new Vector3($dx/$distance*$speed,$npc->getMotion()->y,$dz/$distance*$speed));
            $npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);
        }else{
            $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
        }
        return $distance;
    }

    private function updateAiScout(string $factionId,array &$agent) : void{
        $faction=null;$target=null;
        foreach($this->factions as $candidate){
            if((string)$candidate["id"]===$factionId){$faction=$candidate;break;}
        }
        if($faction===null){return;}
        $state=$this->plugin->getAiFactionDirector()->getFactionState($factionId);
        $targetId=(string)($state["scout_target"]??"");
        foreach($this->factions as $candidate){
            if((string)$candidate["id"]===$targetId){$target=$candidate;break;}
        }
        if($target!==null && ($targetId!==(string)($agent["target_id"]??"") || $this->tick-(int)$agent["last_target_refresh"]>=200)){
            $dx=(int)$target["base_x"]-(int)$faction["base_x"];
            $dz=(int)$target["base_z"]-(int)$faction["base_z"];
            $length=max(1.0,sqrt($dx*$dx+$dz*$dz));
            $agent["dir_x"]=$dx/$length;$agent["dir_z"]=$dz/$length;
            $agent["last_target_refresh"]=$this->tick;$agent["target_id"]=$targetId;
        }
        $range=0.0;
        if($target!==null){
            $dx=(int)$target["base_x"]-(int)$faction["base_x"];
            $dz=(int)$target["base_z"]-(int)$faction["base_z"];
            $targetDistance=sqrt($dx*$dx+$dz*$dz);
            $range=min(96.0,max(8.0,$targetDistance*0.68));
        }
        if((int)$agent["phase"]===1 && $target!==null){
            $tx=(float)$agent["base_x"]+(float)$agent["dir_x"]*$range;
            $tz=(float)$agent["base_z"]+(float)$agent["dir_z"]*$range;
        }else{
            $tx=(float)$agent["base_x"];$tz=(float)$agent["base_z"];
        }
        $distance=$this->steerAiAgent($agent["npc"],$tx+0.5,$tz+0.5,0.17);
        if($distance<=1.2){
            if((int)$agent["phase"]===1 && $target!==null){
                if($this->tick-(int)($agent["last_report_tick"]??0)>=200){
                    $strength=(int)($state["scout_strength"]??(count($target["members"])*10+(int)($target["power"]??0)));
                    $this->plugin->getHistory()->record("ai_scout_patrol",$factionId,$targetId,$factionId,
                        $faction["name"]." scout reached a forward observation point near ".$target["name"]."; estimated enemy strength ".$strength,3);
                    $agent["last_report_tick"]=$this->tick;
                }
                $agent["phase"]=2;
            }else{
                $agent["phase"]=1;
            }
        }
    }

    private function updateAiWorker(string $factionId,array &$agent) : void{
        $nodes=[[2.5,3.5],[4.5,2.5],[2.5,4.5],[4.5,5.5],[5.5,2.5],[6.5,2.5],[5.5,5.5],[6.5,5.5]];
        $node=(int)$agent["node"]%8;[$ox,$oz]=$nodes[$node];
        $distance=$this->steerAiAgent($agent["npc"],(float)$agent["centre_x"]+$ox,(float)$agent["centre_z"]+$oz,0.11);
        if($distance<=1.1 && $this->tick>=(int)$agent["next_mine_tick"]){
            $mined=$this->plugin->getAiFactionDirector()->minePhysicalNode($factionId,(int)$agent["expansion_step"],$node);
            if($mined){$agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));}
            $agent["next_mine_tick"]=$this->tick+($mined?80:20);
            $agent["node"]=($node+1)%4;
        }
    }

    /** A builder physically assembles the watchtower columns, cap and central beacon block by block. */
    private function updateAiBuilder(array &$agent) : void{
        $step=(int)$agent["step"];
        if($step>=21){$agent["npc"]->setMotion(new Vector3(0.0,$agent["npc"]->getMotion()->y,0.0));return;}
        if($step===20){
            $tx=(float)$agent["centre_x"]+2.5;$tz=(float)$agent["centre_z"]+0.5;
            $distance=$this->steerAiAgent($agent["npc"],$tx,$tz,0.10);
            if($distance<=1.2 && $this->tick>=(int)$agent["last_build_tick"]){
                if($this->world!==null && $this->world->getBlockAt((int)$agent["centre_x"],9,(int)$agent["centre_z"])->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                    $this->world->setBlockAt((int)$agent["centre_x"],9,(int)$agent["centre_z"],VanillaBlocks::IRON());
                    $agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));
                }
                $agent["step"]=21;
            }
            return;
        }
        $corners=[[-1,-1],[1,-1],[1,1],[-1,1]];
        $corner=$step%4;[$ox,$oz]=$corners[$corner];
        $tx=(float)$agent["centre_x"]+($ox<0?-1.5:2.5);
        $tz=(float)$agent["centre_z"]+($oz<0?-1.5:2.5);
        $distance=$this->steerAiAgent($agent["npc"],$tx,$tz,0.10);
        if($distance<=1.2 && $this->tick>=(int)$agent["last_build_tick"]){
            $height=9+intdiv($step,4);
            $x=(int)$agent["centre_x"]+$ox;$z=(int)$agent["centre_z"]+$oz;
            if($this->world!==null && $this->world->getBlockAt($x,$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                $this->world->setBlockAt($x,$height,$z,VanillaBlocks::STONE_BRICKS());
                $agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));
            }
            $agent["step"]=$step+1;$agent["last_build_tick"]=$this->tick+20;
        }
    }

    private function cleanupExpiredEnvoys():void{
        if($this->world===null||$this->envoyChests===[]){return;}
        $remaining=[];
        foreach($this->envoyChests as $entry){
            if((int)($entry["expires"]??0)>$this->tick){$remaining[]=$entry;continue;}
            $x=(int)$entry["x"];$y=(int)$entry["y"];$z=(int)$entry["z"];
            $tile=$this->world->getTileAt($x,$y,$z);
            if($tile instanceof Chest && str_contains($tile->getName(),"Warzone Envoy Drop")){
                $this->world->setBlockAt($x,$y,$z,VanillaBlocks::AIR());
            }
        }
        $this->envoyChests=$remaining;
    }

    private function updateWorldEvents():void{
        if($this->tick%1200===0){$this->cleanupExpiredEnvoys();}
        if(!$this->mapReady||$this->world===null||!$this->plugin->getAdminControls()->isEventSchedulingEnabled()){return;}
        if($this->tick >= $this->nextEnvoyTick){
            $this->spawnEnvoyDrops();
            $this->nextEnvoyTick += 72000;
        }
        if($this->activeKoth===[] && $this->tick >= $this->nextKothTick){
            $this->startKoth();
            $this->nextKothTick += 24000;
        }
        if($this->activeKoth!==[]){$this->updateKoth();}
    }

    private function spawnEnvoyDrops():void{
        if($this->world===null||!$this->mapReady){return;}
        $spawn=$this->world->getSpawnLocation();
        $centreX=(int)floor($spawn->x);
        $centreZ=(int)floor($spawn->z);
        $tiers=["simple","unique","elite","ultimate","legendary"];
        $placed=0;
        for($i=0;$i<24;++$i){
            $x=0;$z=0;
            for($attempt=0;$attempt<20;++$attempt){
                $angle=deg2rad(random_int(0,359));
                $radius=random_int(28,108);
                $x=$centreX+(int)round(cos($angle)*$radius);
                $z=$centreZ+(int)round(sin($angle)*$radius);
                if(($x-$centreX)**2+($z-$centreZ)**2<=118*118){break;}
            }
            $y=$this->floorY+1;
            $this->world->setBlockAt($x,$y,$z,VanillaBlocks::CHEST());
            $tile=$this->world->getTileAt($x,$y,$z);
            if(!$tile instanceof Chest){
                $tile=new Chest($this->world,new Vector3($x,$y,$z));
                $this->world->addTile($tile);
            }
            $tile->setName("Ã‚Â§6Warzone Envoy Drop");
            $this->envoyChests[]=["x"=>$x,"y"=>$y,"z"=>$z,"expires"=>$this->tick+72000];
            $inventory=$tile->getInventory();
            $inventory->clearAll();
            $inventory->addItem(
                VanillaItems::DIAMOND()->setCount(random_int(2,8)),
                VanillaItems::GOLDEN_APPLE()->setCount(random_int(1,3)),
                \Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher($tiers[array_rand($tiers)]),
                \Network\Core\Enchantments\CosmicEnchantItemCodec::makeWhiteScroll()
            );
            if(random_int(1,4)===1){
                $inventory->addItem(\Network\Core\Enchantments\CosmicEnchantItemCodec::makeEnchantmentOrb());
            }
            ++$placed;
        }
        $message="Ã‚Â§6Ã‚Â§lENVOY DROP! Ã‚Â§rÃ‚Â§e".$placed." supply chests have landed across the Warzone. Fight for the loot!";
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $player->sendMessage($message);
            if($player->getWorld()===$this->world){$player->sendTitle("Ã‚Â§6ENVOY DROP","Ã‚Â§e24 supply chests across the Warzone",5,50,10);}
        }
        $this->plugin->getLogger()->info("Warzone Envoy event spawned ".$placed." physical supply chests.");
    }

    public function forceEnvoy():bool{
        if(!$this->mapReady||$this->world===null||($this->tick-$this->lastForcedEnvoyTick)<1200){return false;}
        $this->lastForcedEnvoyTick=$this->tick;
        $this->spawnEnvoyDrops();
        return true;
    }
    public function forceKoth():bool{
        if(!$this->mapReady||$this->world===null||$this->activeKoth!==[]){return false;}
        $this->startKoth();
        return $this->activeKoth!==[];
    }
    public function isKothActive():bool{return $this->activeKoth!==[];}
    private function startKoth():void{
        if($this->world===null||!$this->mapReady){return;}
        $spawn=$this->world->getSpawnLocation();
        $x=(int)floor($spawn->x);
        $z=(int)floor($spawn->z);
        $y=$this->floorY;
        $this->world->setBlockAt($x,$y+1,$z,VanillaBlocks::BEACON());
        foreach([[-5,0],[5,0],[0,-5],[0,5]] as [$dx,$dz]){
            $this->world->setBlockAt($x+$dx,$y,$z+$dz,VanillaBlocks::GOLD());
        }
        $this->activeKoth=["x"=>$x,"z"=>$z,"started"=>$this->tick,"expires"=>$this->tick+12000,"progress"=>[]];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $player->sendMessage("Ã‚Â§6Ã‚Â§lKING OF THE HILL Ã‚Â§rÃ‚Â§eÃ¢â‚¬â€ capture the central beacon and hold it for 2 minutes!");
            if($player->getWorld()===$this->world){$player->sendTitle("Ã‚Â§6KING OF THE HILL","Ã‚Â§eCapture the central beacon!",5,50,10);}
        }
        $this->plugin->getLogger()->info("KOTH event started at the central Warzone beacon.");
    }

    private function updateKoth():void{
        if($this->world===null||$this->activeKoth===[]){return;}
        if($this->tick >= (int)$this->activeKoth["expires"]){
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                $player->sendMessage("Ã‚Â§6KOTH event ended. Ã‚Â§7The hill was not captured.");
            }
            $this->activeKoth=[];
            return;
        }
        $processedTeams=[];
        $seenTeams=[];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $dx=$player->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
            $dz=$player->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
            $dy=abs($player->getPosition()->y-($this->floorY+1));
            $playerFaction=$this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            $uuid=$playerFaction!==null?"faction:".(string)$playerFaction["faction_id"]:"player:".$player->getUniqueId()->toString();
            if(isset($processedTeams[$uuid])){continue;}
            if(($dx*$dx+$dz*$dz)>36.0 || $dy>4.0){continue;}
            $processedTeams[$uuid]=true;
            $seenTeams[$uuid]=true;
            $progress=(int)($this->activeKoth["progress"][$uuid]??0);
            if(($dx*$dx+$dz*$dz)<=36.0 && $dy<=4.0){
                $contested=false;
                if($playerFaction!==null){
                    foreach($this->plugin->getServer()->getOnlinePlayers() as $opponent){
                        if($opponent===$player||$opponent->getWorld()!==$this->world){continue;}
                        $odx=$opponent->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
                        $odz=$opponent->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
                        if(($odx*$odx+$odz*$odz)>36.0||abs($opponent->getPosition()->y-($this->floorY+1))>4.0){continue;}
                        $opponentFaction=$this->plugin->getDatabase()->getFactionForPlayer($opponent->getUniqueId()->toString());
                        if($opponentFaction!==null && $opponentFaction["faction_id"]!==$playerFaction["faction_id"] && !in_array($this->plugin->getFactionDiplomacy()->relation((string)$playerFaction["faction_id"],(string)$opponentFaction["faction_id"]),["ally","truce"],true)){
                            $contested=true;
                            break;
                        }
                    }
                }
                $progress=$contested?max(0,$progress-20):min(2400,$progress+20);
                $player->sendActionBarMessage("Ã‚Â§6KOTH CAPTURE Ã‚Â§f".(int)floor(($progress/2400)*100)."% Ã‚Â§7Ã¢â‚¬â€ hold the beacon!");
                if($contested){$player->sendActionBarMessage("KOTH CONTESTED - clear enemy factions from the hill!");}
            }else{
                $progress=max(0,$progress-10);
            }
            $this->activeKoth["progress"][$uuid]=$progress;
            if($progress>=2400){
                $this->awardKoth($player, $playerFaction !== null ? (string)$playerFaction["faction_id"] : "");
                $this->activeKoth=[];
                return;
            }
        }
        foreach($this->activeKoth["progress"] as $teamKey => $teamProgress){
            if(!isset($seenTeams[$teamKey])){
                $this->activeKoth["progress"][$teamKey]=max(0,(int)$teamProgress-10);
            }
        }
    }

    private function awardKoth(Player $player, string $factionId = ""):void{
        if($factionId!==""){
            $this->plugin->getEconomy()->creditFactionBank($factionId,2500,"KOTH faction victory");
            $this->plugin->getFactionProgression()->addXp($factionId,750,"KOTH victory");
        }
        $player->getXpManager()->addXp(500);
        $rewards=[
            VanillaItems::DIAMOND()->setCount(8),
            VanillaItems::GOLDEN_APPLE()->setCount(4),
            \Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("legendary")
        ];
        foreach($rewards as $reward){
            foreach($player->getInventory()->addItem($reward) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(),$leftover);
            }
        }
        $message="Ã‚Â§6Ã‚Â§lKOTH CAPTURED! Ã‚Â§rÃ‚Â§f".$player->getName()." Ã‚Â§eclaimed the central hill and won 500 XP, 8 diamonds, 4 golden apples and a Legendary book voucher!";
        $this->plugin->getServer()->broadcastMessage($message);
        $this->plugin->getLogger()->info("KOTH captured by ".$player->getName().".");
        $this->plugin->getHistory()->record("koth",$player->getUniqueId()->toString(),"","",$player->getName()." captured the central hill",8);
    }

    private function applyDerpCurrents():void{
        if($this->world===null||!$this->mapReady){return;}
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $pos=$player->getPosition();
            $px=$pos->x;$py=$pos->y;$pz=$pos->z;
            foreach($this->factions as $f){
                [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
                $dx=$px-(int)$f["base_x"];$dz=$pz-(int)$f["base_z"];
                $forward=$dx*$fx+$dz*$fz;
                $lateral=$dx*$rx+$dz*$rz;
                if(abs($lateral)>1.05){continue;}
                if($forward>=8.0&&$forward<=14.5&&$py>=$this->floorY&&$py<=$this->floorY+3.2){
                    $player->setMotion(new Vector3(-$fx*0.38,0.0,-$fz*0.38));
                    break;
                }
                if($forward>=4.0&&$forward<8.0&&$py>=$this->floorY-4.0&&$py<=$this->floorY+3.0){
                    $player->setMotion(new Vector3(-$fx*0.30,-0.12,-$fz*0.30));
                    break;
                }
            }
        }
    }
    private function shoot(Human $npc,Player $player):void{
        if($npc->getWorld()!==$player->getWorld()||$npc->getPosition()->distanceSquared($player->getPosition())>28*28){return;}
        $a=$npc->getEyePos();$b=$player->getEyePos();$dx=$b->x-$a->x;$dy=$b->y-$a->y;$dz=$b->z-$a->z;$len=sqrt($dx*$dx+$dy*$dy+$dz*$dz);if($len<0.001){return;}
        $arrow=new Arrow(new Location($a->x,$a->y,$a->z,$npc->getWorld(),$npc->getLocation()->yaw,$npc->getLocation()->pitch),$npc,false);
        $arrow->setBaseDamage(2.0 * $this->plugin->getAdminControls()->damageMultiplier());$arrow->setPickupMode(Arrow::PICKUP_NONE);$arrow->setMotion(new Vector3($dx/$len*2.6,$dy/$len*2.6+0.08,$dz/$len*2.6));$arrow->spawnToAll();
    }
    public function handleVaultOpen(InventoryOpenEvent $event, Chest $chest):void{
        $name=$chest->getName();
        if(!str_contains($name," Vault")){return;}
        $player=$event->getPlayer();
        $uuid=$player->getUniqueId()->toString();
        $session=$this->raidSessions[$uuid]??null;
        if($session===null){
            $event->cancel();
            $player->sendMessage("This faction vault is sealed. Start a raid and defeat its defenders first.");
            return;
        }
        $faction=$this->factions[$session["faction_index"]]??null;
        $position=$chest->getPosition();
        if($faction===null || $player->getWorld()!==$position->getWorld() || $position->getFloorX()!==(int)$faction["base_x"] || $position->getFloorY()!==$this->floorY+1 || $position->getFloorZ()!==(int)$faction["base_z"]){
            $event->cancel();
            return;
        }
        if(!($session["defenders_cleared"]??false)){
            $event->cancel();
            $player->sendMessage("The vault is locked while defenders remain.");
            return;
        }
        $event->cancel();
        $this->raidSessions[$uuid]["vault_loot"]=$chest->getInventory()->getContents();
        $chest->getInventory()->clearAll();
        $position->getWorld()->setBlockAt($position->getFloorX(),$position->getFloorY(),$position->getFloorZ(),VanillaBlocks::AIR());
        $this->completeRaid($uuid);
    }

    private function completeRaid(string $uuid):void{
        $s=$this->raidSessions[$uuid]??null;if($s===null){return;}
        $index=$s["faction_index"];$f=$this->factions[$index];$f["base_breached"]=true;++$f["losses"];$f["vault"]=max(0,$f["vault"]-500);$this->factions[$index]=$f;
        $player=$s["player"];$snapshot=$s["snapshot"];$this->plugin->getHistory()->record("raid",$uuid,$f["id"],$f["id"],$player->getName()." breached ".$f["name"]." and took vault loot",9);$this->cleanup($uuid,false);
        $snapshot->restore($player);
        $raiderFaction=$this->plugin->getDatabase()->getFactionForPlayer($uuid);
        if($raiderFaction!==null){$this->plugin->getFactionProgression()->addXp((string)$raiderFaction["faction_id"],1000,"successful AI base raid");}
        foreach(($s["vault_loot"]??[]) as $lootItem){
            foreach($player->getInventory()->addItem($lootItem) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        }
        GearService::giveGodSet($player);
        foreach([VanillaItems::DIAMOND()->setCount(16), VanillaItems::GOLDEN_APPLE()->setCount(16)] as $reward){
            foreach($player->getInventory()->addItem($reward) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        }
        $player->sendMessage("Ã‚Â§6BASE BREACHED! Ã‚Â§aYou defeated the defenders and secured the vault.");
        $player->sendMessage("Ã‚Â§7Reward: Ã‚Â§6Full God Set Ã‚Â§8| Ã‚Â§b16 Diamonds Ã‚Â§8| Ã‚Â§e16 Golden Apples");
        $this->save();
    }
    private function cleanup(string $uuid,bool $restore):void{
        $s=$this->raidSessions[$uuid]??null;if($s===null){return;}
        foreach($s["defenders"] as $npc){if(!$npc->isClosed()){$npc->close();}}
        if($restore&&$s["player"]->isConnected()){$s["snapshot"]->restore($s["player"]);}
        unset($this->raidSessions[$uuid]);
    }
    public function isRaiding(Player $player):bool{return isset($this->raidSessions[$player->getUniqueId()->toString()]);}
    public function stopRaid(Player $player):void{
        if(!$this->isRaiding($player)){$player->sendMessage("Ã‚Â§7You are not currently in a faction raid.");return;}
        $this->cleanup($player->getUniqueId()->toString(),true);
        $player->sendMessage("Ã‚Â§eRaid ended; your original gear was restored.");
    }
    public function handleEntityDeath(Human $entity):void{
        foreach($this->raidSessions as &$s){
            foreach($s["defenders"] as $i=>$npc){
                if($npc===$entity){
                    $player=$s["player"];
                    $faction=$this->factions[$s["faction_index"]];
                    $member=$s["defender_members"][$npc->getId()]??["id"=>"unknown_agent","name"=>"Unknown"];
                    $this->plugin->getHistory()->record("kill",$player->getUniqueId()->toString(),$member["id"],$faction["id"],$player->getName()." killed ".$member["name"]." of ".$faction["name"],7);
                    $this->plugin->getHistory()->issueGrudge($player->getUniqueId()->toString(),$faction["name"],$member["name"]." was killed; ".$faction["name"]." wants revenge");
                    $this->plugin->getServer()->broadcastMessage("Ã‚Â§c[FACTION GRUDGE] Ã‚Â§f".$faction["name"]." Ã‚Â§7put a revenge mark on Ã‚Â§c".$player->getName()."Ã‚Â§7 after ".$member["name"]." was killed.");
                    unset($s["defenders"][$i]);
                    $s["defenders"]=array_values($s["defenders"]);
                    $player->sendMessage("Ã‚Â§cDefender eliminated. Ã‚Â§7Remaining: ".count($s["defenders"])." Ã‚Â§8| Ã‚Â§eTheir faction will remember this.");
                    break 2;
                }
            }
        }
        unset($s);
    }
    public function handleQuit(Player $player):void{
        $uuid=$player->getUniqueId()->toString();
        $this->cleanup($uuid,true);
        $this->despawnCompanions($uuid);
    }
    public function handleDeath(Player $player):void{$uuid=$player->getUniqueId()->toString();$s=$this->raidSessions[$uuid]??null;if($s===null){return;}foreach($s["defenders"] as $npc){if(!$npc->isClosed()){$npc->close();}}$this->pendingRestore[$uuid]=$s["snapshot"]??null;unset($this->raidSessions[$uuid]);}
    private array $pendingRestore=[];
    public function handleRespawn(Player $player):void{$uuid=$player->getUniqueId()->toString();$snapshot=$this->pendingRestore[$uuid]??null;if($snapshot!==null){unset($this->pendingRestore[$uuid]);$this->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function()use($player,$snapshot):void{$snapshot->restore($player);}),2);}}
    private function startAutonomousSkirmish():void{
        if(!$this->plugin->getAdminControls()->isCampaignsEnabled()||!$this->mapReady||$this->world===null||count($this->factions)<2||$this->activeSkirmish!==[]){return;}
        $pair=$this->plugin->getAiFactionDirector()->getActiveWarPair($this->factions);
        $isWar=$pair!==null;
        if($isWar){
            $a=$pair[0];$b=$pair[1];
        }else{
            $pair=$this->plugin->getAiFactionDirector()->getSkirmishPair($this->factions);
            if($pair===null){return;}
            [$a,$b]=$pair;
        }
        $fa=$this->factions[$a];$fb=$this->factions[$b];
        $ax=(int)$fa["base_x"];$az=(int)$fa["base_z"];
        $bx=(int)$fb["base_x"];$bz=(int)$fb["base_z"];
        $dx=$bx-$ax;$dz=$bz-$az;$length=max(0.001,sqrt($dx*$dx+$dz*$dz));
        $ux=$dx/$length;$uz=$dz/$length;$rx=-$uz;$rz=$ux;
        $perTeam=$isWar?10:2;
        $siege=[];
        if($isWar){
            [$frontX,$frontZ,$rightX,$rightZ]=$this->getBaseFacing($fb);
            $campX=$bx+$frontX*14.0;$campZ=$bz+$frontZ*14.0;
            $siege=[
                "target_id"=>(string)$fb["id"],"attacker_id"=>(string)$fa["id"],"base_x"=>$bx,"base_z"=>$bz,
                "camp_x"=>$campX,"camp_z"=>$campZ,"front_x"=>(float)$frontX,"front_z"=>(float)$frontZ,
                "right_x"=>(float)$rightX,"right_z"=>(float)$rightZ,
                "wall_index"=>0,"wall_hp"=>2,"breaches"=>0,"cannon_built"=>false,
                "next_fire_tick"=>$this->tick+100,"last_repair_tick"=>$this->tick,
                "last_defence_tick"=>0,"last_barricade_repair_tick"=>0,"defence_built"=>false,"core_reached"=>false,
                "wall_x"=>$bx+$frontX*6,"wall_z"=>$bz+$frontZ*6,
                "war_started"=>$this->tick
            ];
            $this->buildSiegeGate($siege);
        }else{
            $battleX=($ax+$bx)/2.0;$battleZ=($az+$bz)/2.0;
        }
        $units=[];
        foreach([[$a,$fa,0],[$b,$fb,1]] as [$teamIndex,$faction,$team]){
            [$baseFrontX,$baseFrontZ,$baseRightX,$baseRightZ]=$this->getBaseFacing($faction);
            for($slot=0;$slot<$perTeam;++$slot){
                $member=$faction["members"][$slot]??$faction["members"][0];
                $role="fighter";
                if($isWar && $team===0 && $slot>=8){$role="siege";}
                elseif($isWar && $team===1 && $slot>=8){$role="engineer";}
                $weapon=($isWar && ($slot===2||$slot===7))||(!$isWar&&$slot===1)?"bow":"sword";
                $lateral=(($slot%5)-2)*1.7;$row=intdiv($slot,5)*2.0;
                if($isWar && $team===0 && $role==="siege"){
                    // Artillery operators establish the forward camp; infantry must still march there.
                    $x=(float)$siege["camp_x"]-(float)$siege["front_x"]*2.0+(float)$siege["right_x"]*$lateral*0.35;
                    $z=(float)$siege["camp_z"]-(float)$siege["front_z"]*2.0+(float)$siege["right_z"]*$lateral*0.35;
                    $goalX=(float)$siege["camp_x"]+(float)$siege["right_x"]*$lateral*0.35;
                    $goalZ=(float)$siege["camp_z"]+(float)$siege["right_z"]*$lateral*0.35;
                }elseif($isWar){
                    if($team===0){
                        $x=$ax+$baseFrontX*(5.0-$row)+$baseRightX*$lateral;
                        $z=$az+$baseFrontZ*(5.0-$row)+$baseRightZ*$lateral;
                        $goalX=$siege["camp_x"]+$siege["right_x"]*$lateral*0.35;
                        $goalZ=$siege["camp_z"]+$siege["right_z"]*$lateral*0.35;
                    }else{
                        $x=$bx+$baseFrontX*(2.5+$row)+$baseRightX*$lateral;
                        $z=$bz+$baseFrontZ*(2.5+$row)+$baseRightZ*$lateral;
                        $goalX=$bx+$baseFrontX*3.5+$baseRightX*$lateral;
                        $goalZ=$bz+$baseFrontZ*3.5+$baseRightZ*$lateral;
                    }
                }else{
                    $side=$team===0?-1.0:1.0;
                    $x=$battleX+$ux*$side*6.0+$rx*$lateral-$ux*$row;
                    $z=$battleZ+$uz*$side*6.0+$rz*$lateral-$uz*$row;
                    $goalX=$x;$goalZ=$z;
                }
                $npc=new Human(new Location($x,$this->floorY+1,$z,$this->world,$team===0?0.0:180.0,0.0),BotMatchService::createBotSkin());
                $teamColor=$team===0?"\xC2\xA7b":"\xC2\xA7c";
                $npc->setNameTag($teamColor.$member["name"]." \xC2\xA77[".$faction["name"]." | ".strtoupper($role)."]");
                $npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
                $npc->getInventory()->setItem(0,$weapon==="bow"?VanillaItems::BOW():VanillaItems::DIAMOND_SWORD());
                $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
                $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount($isWar?5:2));
                $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
                $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
                $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
                $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
                $npc->spawnToAll();
                $units[]=[
                    "npc"=>$npc,"team"=>$team,"weapon"=>$weapon,"role"=>$role,
                    "goal_x"=>$goalX,"goal_z"=>$goalZ,"path"=>[],"path_index"=>0,
                    "next_path_tick"=>$this->tick,"next_attack"=>$this->tick+20,
                    "next_shot"=>$this->tick+30,"next_heal"=>$this->tick+80,
                    "stuck_ticks"=>0,"last_x"=>$x,"last_z"=>$z
                ];
            }
        }
        $this->activeSkirmish=[
            "factions"=>[$a,$b],"units"=>$units,"started"=>$this->tick,
            "is_war"=>$isWar,"battle_x"=>$isWar?$siege["camp_x"]:$battleX,
            "battle_z"=>$isWar?$siege["camp_z"]:$battleZ,"siege"=>$siege
        ];
        if($isWar){$this->refreshArmyChunkLoaders($units);}
        $this->plugin->getHistory()->record($isWar?"ai_siege_mobilised":"ai_skirmish",$fa["id"],$fb["id"],$fa["id"],
            $isWar?$fa["name"]." mobilised a 10-unit army and siege train against ".$fb["name"]:$fa["name"]." and ".$fb["name"]." entered a tactical skirmish",5);
        $eventName=$isWar?"AI FACTION SIEGE":"AI FACTION SKIRMISH";
        $this->plugin->getLogger()->info($eventName." mobilised: ".$fa["name"]." vs ".$fb["name"]." (".($perTeam*2)." units).");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){
                $player->sendMessage($isWar?"\xC2\xA7c\xC2\xA7lFACTION SIEGE: \xC2\xA7f".$fa["name"]." \xC2\xA77has marched on \xC2\xA7f".$fb["name"]."\xC2\xA77. 10-unit armies, artillery cannoning and active base defence are now engaged.":"\xC2\xA76WARZONE EVENT: \xC2\xA7f".$fa["name"]." \xC2\xA77vs \xC2\xA7f".$fb["name"]."\xC2\xA77 in a tactical skirmish.");
            }
        }
    }

    /** Keeps a moving 3x3 chunk corridor around the active armies loaded for A*. */
    private function refreshArmyChunkLoaders(array $units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $this->armyChunkLoader??=new AiArmyChunkLoader();
        $desired=[];
        $addArea=static function(float $x,float $z)use(&$desired):void{
            $cx=(int)floor($x/16.0);$cz=(int)floor($z/16.0);
            for($dx=-1;$dx<=1;++$dx){for($dz=-1;$dz<=1;++$dz){$xChunk=$cx+$dx;$zChunk=$cz+$dz;$desired[$xChunk.":".$zChunk]=[$xChunk,$zChunk];}}
        };
        foreach($units as $unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            $pos=$npc->getPosition();$addArea($pos->x,$pos->z);
        }
        $siege=$this->activeSkirmish["siege"]??[];
        $addArea((float)($siege["camp_x"]??0),(float)($siege["camp_z"]??0));
        $targetIndex=$this->activeSkirmish["factions"][1]??null;
        if($targetIndex!==null&&isset($this->factions[$targetIndex])){
            $addArea((int)$this->factions[$targetIndex]["base_x"],(int)$this->factions[$targetIndex]["base_z"]);
        }
        foreach($this->armyLoaderChunks as $key=>$coords){
            if(!isset($desired[$key])){$this->world->unregisterChunkLoader($this->armyChunkLoader,$coords[0],$coords[1]);unset($this->armyLoaderChunks[$key]);}
        }
        foreach($desired as $key=>$coords){
            if(!isset($this->armyLoaderChunks[$key])){
                $this->world->registerChunkLoader($this->armyChunkLoader,$coords[0],$coords[1],true);
                $this->armyLoaderChunks[$key]=$coords;
            }
        }
    }

    private function clearArmyChunkLoaders():void{
        if($this->world!==null&&$this->armyChunkLoader!==null){
            foreach($this->armyLoaderChunks as $coords){$this->world->unregisterChunkLoader($this->armyChunkLoader,$coords[0],$coords[1]);}
        }
        $this->armyLoaderChunks=[];$this->armyChunkLoader=null;
    }
    /** Incremental A* navigation: every repath only scans nearby loaded blocks. */
    private function moveArmyUnit(Human $npc,array &$unit,float $targetX,float $targetZ,float $speed):void{
        if($npc->isClosed()||$this->world===null){return;}
        $pos=$npc->getPosition();
        $moved=hypot($pos->x-(float)$unit["last_x"],$pos->z-(float)$unit["last_z"]);
        $unit["stuck_ticks"]=$moved<0.12?(int)$unit["stuck_ticks"]+1:0;
        $unit["last_x"]=$pos->x;$unit["last_z"]=$pos->z;
        if($this->tick>=(int)$unit["next_path_tick"]||$unit["path"]===[]||(int)$unit["stuck_ticks"]>=2){
            $minChunkX=(int)floor(($pos->x-10.0)/16.0);$maxChunkX=(int)floor(($pos->x+10.0)/16.0);
            $minChunkZ=(int)floor(($pos->z-10.0)/16.0);$maxChunkZ=(int)floor(($pos->z+10.0)/16.0);
            for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){
                    if(!$this->world->isChunkLoaded($chunkX,$chunkZ)){$this->world->loadChunk($chunkX,$chunkZ);}
                }
            }
            $path=BotPathfinder::findWorldPath($this->world,$pos,new Vector3($targetX,$this->floorY+1,$targetZ),10,260);
            $unit["path"]=$path;$unit["path_index"]=0;
            $unit["next_path_tick"]=$this->tick+12;$unit["stuck_ticks"]=0;
        }
        $path=$unit["path"];$cursor=(int)$unit["path_index"];
        while(isset($path[$cursor])){
            $waypoint=$path[$cursor];$wx=(float)$waypoint[0]+0.5;$wz=(float)$waypoint[2]+0.5;
            if(hypot($wx-$pos->x,$wz-$pos->z)>0.85){break;}
            ++$cursor;
        }
        $unit["path_index"]=$cursor;
        if(isset($path[$cursor])){
            $waypoint=$path[$cursor];$dx=((float)$waypoint[0]+0.5)-$pos->x;$dz=((float)$waypoint[2]+0.5)-$pos->z;
        }else{
            $dx=$targetX-$pos->x;$dz=$targetZ-$pos->z;
            if(hypot($dx,$dz)<1.0){$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));return;}
            $unit["next_path_tick"]=$this->tick;
        }
        $distance=max(0.001,hypot($dx,$dz));$nx=$dx/$distance;$nz=$dz/$distance;
        $feetX=(int)floor($pos->x+$nx*0.9);$feetZ=(int)floor($pos->z+$nz*0.9);$feetY=(int)floor($pos->y);
        if($this->world->getBlockAt($feetX,$feetY,$feetZ)->isSolid()||$this->world->getBlockAt($feetX,$feetY+1,$feetZ)->isSolid()){
            if(!$this->world->getBlockAt($feetX,$feetY+2,$feetZ)->isSolid()){$vertical=0.38;}
            else{$unit["next_path_tick"]=$this->tick;$vertical=$npc->getMotion()->y;}
        }else{$vertical=$npc->getMotion()->y;}
        $npc->setMotion(new Vector3($nx*$speed,$vertical,$nz*$speed));
        $npc->setRotation(rad2deg(atan2(-$nx,$nz)),0.0);
    }

    /** Return the next 3x3 reinforced gate block, column-major from left to right. */
    private function getSiegeWallPosition(array $siege,int $index):array{
        $column=intdiv($index,3)-1;$height=($index%3)+1;
        $x=(int)$siege["base_x"]+(int)$siege["front_x"]*6+(int)$siege["right_x"]*$column;
        $z=(int)$siege["base_z"]+(int)$siege["front_z"]*6+(int)$siege["right_z"]*$column;
        return [$x,$this->floorY+$height,$z];
    }

    /** Defenders close the three-wide entrance with a real obsidian gate before the assault. */
    private function buildSiegeGate(array &$siege):void{
        if($this->world===null){return;}
        for($index=0;$index<9;++$index){
            [$x,$y,$z]=$this->getSiegeWallPosition($siege,$index);
            if($this->world->getBlockAt($x,$y,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                $this->world->setBlockAt($x,$y,$z,VanillaBlocks::OBSIDIAN());
            }
        }
        $siege["gate_built"]=true;
        $this->plugin->getLogger()->info("AI siege: defenders closed the 3x3 obsidian gate at ".$siege["target_id"].".");
    }
    private function buildSiegeCannon(array &$siege):void{
        if($this->world===null||$siege["cannon_built"]){return;}
        $fx=(float)$siege["front_x"];$fz=(float)$siege["front_z"];
        $cx=(int)round((float)$siege["camp_x"]);$cz=(int)round((float)$siege["camp_z"]);
        foreach([[0,0],[1,0],[-1,0],[0,1],[0,-1]] as [$rx,$rz]){
            $x=$cx+(int)round($siege["right_x"]*$rx)+(int)round($siege["front_x"]*$rz);$z=$cz+(int)round($siege["right_z"]*$rx)+(int)round($siege["front_z"]*$rz);
            if($this->world->getBlockAt($x,$this->floorY,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY,$z,VanillaBlocks::STONE_BRICKS());}
        }
        $this->world->setBlockAt($cx,$this->floorY+1,$cz,VanillaBlocks::IRON());
        $this->world->setBlockAt($cx-(int)$fx,$this->floorY+1,$cz-(int)$fz,VanillaBlocks::IRON());
        $this->world->setBlockAt($cx-(int)($fx*2),$this->floorY+1,$cz-(int)($fz*2),VanillaBlocks::IRON());
        $this->world->setBlockAt($cx-(int)($fx*2),$this->floorY+2,$cz-(int)($fz*2),VanillaBlocks::IRON());
        $siege["cannon_built"]=true;
        $this->plugin->getLogger()->info("AI siege: physical cannon assembled for ".$siege["attacker_id"].".");
        $this->plugin->getHistory()->record("ai_siege_cannon",$siege["attacker_id"],$siege["target_id"],$siege["attacker_id"],"A physical AI siege cannon was assembled at the enemy base approach",5);
    }

    private function updateSiegeEngine(array &$units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $siege=&$this->activeSkirmish["siege"];$crewReady=false;
        foreach($units as $unit){
            if($unit["team"]!==0||($unit["role"]??"")!=="siege"){continue;}
            $npc=$unit["npc"];
            if(!$npc->isClosed()&&$npc->isAlive()&&hypot($npc->getPosition()->x-(float)$siege["camp_x"],$npc->getPosition()->z-(float)$siege["camp_z"])<=4.0){$crewReady=true;break;}
        }
        if(!$crewReady){return;}
        if(!$siege["cannon_built"]){$this->buildSiegeCannon($siege);}
        if($this->tick<(int)$siege["next_fire_tick"]||(int)$siege["wall_index"]>=9){return;}
        $fx=(float)$siege["front_x"];$fz=(float)$siege["front_z"];
        $spawnX=(float)$siege["camp_x"]-$fx*3.0+0.5;$spawnZ=(float)$siege["camp_z"]-$fz*3.0+0.5;
        $tnt=new PrimedTNT(new Location($spawnX,$this->floorY+2.0,$spawnZ,$this->world,rad2deg(atan2($fx,-$fz)),0.0),null);
        $tnt->setFuse(8);$tnt->setMotion(new Vector3(-$fx*0.78,0.10,-$fz*0.78));$tnt->spawnToAll();
        $id=$tnt->getId();$index=(int)$siege["wall_index"];
        $this->siegeCharges[$id]=["war_started"=>(int)$siege["war_started"],"wall_index"=>$index,
            "x"=>$this->getSiegeWallPosition($siege,$index)[0],"y"=>$this->getSiegeWallPosition($siege,$index)[1],"z"=>$this->getSiegeWallPosition($siege,$index)[2],"tnt"=>$tnt];
        $siege["next_fire_tick"]=$this->tick+70;
        $this->plugin->getLogger()->info("AI siege: TNT shell launched at gate block ".($index+1)."/9 for ".$siege["target_id"].".");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){$player->sendTip("\xC2\xA7cAI artillery fired a siege charge! Breach ".$siege["breaches"]."/9");}
        }
    }

    /** Keep the TNT entity and explosion visuals, while limiting block damage to the designated siege wall. */
    public function handleSiegeTntExplosion(EntityPreExplodeEvent $event):void{
        $id=$event->getEntity()->getId();$charge=$this->siegeCharges[$id]??null;
        if(!is_array($charge)){return;}
        unset($this->siegeCharges[$id]);
        $event->setBlockBreaking(false);$event->setFireChance(0.0);$event->setRadius(2.2);
        if($this->world===null||$this->activeSkirmish===[]||!($this->activeSkirmish["is_war"]??false)
            ||(int)($this->activeSkirmish["siege"]["war_started"]??-1)!==(int)$charge["war_started"]){return;}
        $siege=&$this->activeSkirmish["siege"];$index=(int)$charge["wall_index"];
        if($index!==(int)$siege["wall_index"]){return;}
        $block=$this->world->getBlockAt((int)$charge["x"],(int)$charge["y"],(int)$charge["z"]);
        if($block->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
            ++$siege["wall_index"];++$siege["breaches"];$siege["wall_hp"]=2;
        }else{
            --$siege["wall_hp"];
            if($siege["wall_hp"]<=0){
                $this->world->setBlockAt((int)$charge["x"],(int)$charge["y"],(int)$charge["z"],VanillaBlocks::AIR());
                ++$siege["wall_index"];++$siege["breaches"];$siege["wall_hp"]=2;
            }
        }
        $this->plugin->getLogger()->info("AI siege: TNT impact; gate progress ".$siege["breaches"]."/9, target ".$siege["target_id"].".");
        $this->plugin->getHistory()->record("ai_siege_impact",$siege["attacker_id"],$siege["target_id"],$siege["attacker_id"],"Siege TNT struck the physical obsidian base wall; breach stage ".$siege["breaches"]."/9",3);
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){$player->sendMessage("\xC2\xA7c[SIEGE] \xC2\xA7fTNT impact! Wall breach progress: ".$siege["breaches"]."/9");}
        }
    }

    private function updateSiegeDefences(array &$units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $siege=&$this->activeSkirmish["siege"];$defenders=0;$enemyNear=false;
        foreach($units as $unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            if($unit["team"]===1){++$defenders;}
            elseif(hypot($npc->getPosition()->x-(float)$siege["wall_x"],$npc->getPosition()->z-(float)$siege["wall_z"])<32.0){$enemyNear=true;}
        }
        if($defenders===0||!$enemyNear){return;}
        $bx=(int)$this->factions[$this->activeSkirmish["factions"][1]]["base_x"];
        $bz=(int)$this->factions[$this->activeSkirmish["factions"][1]]["base_z"];
        $fx=(int)$siege["front_x"];$fz=(int)$siege["front_z"];$rx=(int)$siege["right_x"];$rz=(int)$siege["right_z"];
        if(!$siege["defence_built"]){
            foreach([-3,3] as $side){
                for($height=1;$height<=2;++$height){
                    $x=$bx+$fx*9+$rx*$side;$z=$bz+$fz*9+$rz*$side;
                    if($this->world->getBlockAt($x,$this->floorY+$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY+$height,$z,VanillaBlocks::COBBLESTONE());}
                }
            }
            $siege["defence_built"]=true;$siege["last_defence_tick"]=$this->tick;
            $siege["last_barricade_repair_tick"]=$this->tick;
            $this->plugin->getLogger()->info("AI siege: defenders raised side barricades for ".$siege["target_id"].".");
            $this->plugin->getHistory()->record("ai_defensive_build",$siege["target_id"],$siege["attacker_id"],$siege["target_id"],"Defenders raised physical side barricades as the enemy army approached",4);
        }
        if($this->tick-(int)$siege["last_barricade_repair_tick"]>=160){
            foreach([-3,3] as $side){
                for($height=1;$height<=2;++$height){
                    $x=$bx+$fx*9+$rx*$side;$z=$bz+$fz*9+$rz*$side;
                    if($this->world->getBlockAt($x,$this->floorY+$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY+$height,$z,VanillaBlocks::COBBLESTONE());}
                }
            }
            $siege["last_barricade_repair_tick"]=$this->tick;
        }
        if($this->tick-(int)$siege["last_repair_tick"]<1600||(int)$siege["breaches"]<=0||(int)$siege["breaches"]>=9){return;}
        $repairIndex=max(0,(int)$siege["wall_index"]-1);
        [$x,$y,$z]=$this->getSiegeWallPosition($siege,$repairIndex);
        if($this->world->getBlockAt($x,$y,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
            $this->world->setBlockAt($x,$y,$z,VanillaBlocks::OBSIDIAN());
            $siege["wall_index"]=$repairIndex;$siege["breaches"]=max(0,(int)$siege["breaches"]-1);
            $siege["wall_hp"]=2;$siege["last_repair_tick"]=$this->tick;
            foreach($units as $unit){if($unit["team"]===1&&($unit["role"]??"")==="engineer"&&!$unit["npc"]->isClosed()){$unit["npc"]->broadcastAnimation(new ArmSwingAnimation($unit["npc"]));break;}}
            $this->plugin->getLogger()->info("AI siege: engineer repaired gate section for ".$siege["target_id"].".");
            $this->plugin->getHistory()->record("ai_base_repair",$siege["target_id"],$siege["attacker_id"],$siege["target_id"],"Defensive engineers rebuilt a breached obsidian wall section",3);
        }
    }
    private function updateAutonomousSkirmish():void{
        if($this->activeSkirmish===[]){return;}
        $units=$this->activeSkirmish["units"];$isWar=(bool)($this->activeSkirmish["is_war"]??false);
        foreach($units as $index=>&$unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            if($isWar&&($unit["role"]??"")==="siege"){
                $this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],0.22);continue;
            }
            $target=null;$nearest=PHP_FLOAT_MAX;
            foreach($units as $enemyUnit){
                if($enemyUnit["team"]===$unit["team"]){continue;}
                $enemy=$enemyUnit["npc"];
                if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$npc->getWorld()){continue;}
                $distance=$npc->getPosition()->distanceSquared($enemy->getPosition());
                if($distance<$nearest){$nearest=$distance;$target=$enemy;}
            }
            if(!$target instanceof Human){
                if($isWar&&$unit["team"]===0){$this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],0.24);}
                else{$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));}
                continue;
            }
            $from=$npc->getPosition();$to=$target->getPosition();$dx=$to->x-$from->x;$dz=$to->z-$from->z;$horizontal=hypot($dx,$dz);
            if($isWar&&$horizontal>32.0){
                $this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],$unit["team"]===0?0.24:0.19);
                continue;
            }
            $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());$apple=$npc->getInventory()->getItem(2);
            if($healthRatio<0.58&&$this->tick>=(int)$unit["next_heal"]&&!$apple->isNull()&&$apple->getCount()>0){
                $apple->pop();$npc->getInventory()->setItem(2,$apple);
                $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+6.0));$unit["next_heal"]=$this->tick+180;
            }
            if($horizontal>0.001){
                if($unit["weapon"]==="bow"){
                    if($horizontal<7.0){$npc->setMotion(new Vector3(-$dx/$horizontal*0.18,$npc->getMotion()->y,-$dz/$horizontal*0.18));}
                    elseif($horizontal>15.0){
                        if($isWar){$this->moveArmyUnit($npc,$unit,$to->x,$to->z,0.18);}
                        else{$npc->setMotion(new Vector3($dx/$horizontal*0.18,$npc->getMotion()->y,$dz/$horizontal*0.18));}
                    }else{$sign=($npc->getId()%2===0)?1.0:-1.0;$npc->setMotion(new Vector3(-$dz/$horizontal*0.13*$sign,$npc->getMotion()->y,$dx/$horizontal*0.13*$sign));}
                }elseif($horizontal>3.2){
                    if($isWar){$this->moveArmyUnit($npc,$unit,$to->x,$to->z,0.25);}
                    else{$npc->setMotion(new Vector3($dx/$horizontal*0.24,$npc->getMotion()->y,$dz/$horizontal*0.24));}
                }
            }
            if($unit["weapon"]==="bow"&&$horizontal<=18.0&&$this->tick>=(int)$unit["next_shot"]){
                $this->shootAtHuman($npc,$target);$unit["next_shot"]=$this->tick+36;
            }elseif($unit["weapon"]!=="bow"&&$horizontal<=3.2&&$this->tick>=(int)$unit["next_attack"]){
                $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));$unit["next_attack"]=$this->tick+20;
            }
        }
        unset($unit);
        if($isWar){
            $this->updateSiegeEngine($units);$this->updateSiegeDefences($units);
            if((int)$this->activeSkirmish["siege"]["breaches"]>=9){
                $targetFaction=$this->factions[$this->activeSkirmish["factions"][1]];
                [$frontX,$frontZ]=$this->getBaseFacing($targetFaction);
                foreach($units as &$attackerUnit){
                    if($attackerUnit["team"]===0&&($attackerUnit["role"]??"")!=="siege"){
                        $attackerUnit["goal_x"]=(int)$targetFaction["base_x"]+$frontX*3.5;
                        $attackerUnit["goal_z"]=(int)$targetFaction["base_z"]+$frontZ*3.5;
                        $attackerUnit["next_path_tick"]=$this->tick;
                    }
                }
                unset($attackerUnit);
            }
            foreach($units as $unit){
                if($unit["team"]!==0||$unit["npc"]->isClosed()||!$unit["npc"]->isAlive()){continue;}
                $targetFaction=$this->factions[$this->activeSkirmish["factions"][1]];
                $core=new Vector3((int)$targetFaction["base_x"]+0.5,$this->floorY+1,(int)$targetFaction["base_z"]+0.5);
                if($unit["npc"]->getPosition()->distanceSquared($core)<=25.0&&(int)$this->activeSkirmish["siege"]["breaches"]>=9){
                    $this->activeSkirmish["siege"]["core_reached"]=true;break;
                }
            }
        }
        if($isWar){$this->refreshArmyChunkLoaders($units);}
        $this->activeSkirmish["units"]=$units;
        $aliveByTeam=[0=>0,1=>0];$healthByTeam=[0=>0.0,1=>0.0];
        foreach($units as $unit){$npc=$unit["npc"];if(!$npc->isClosed()&&$npc->isAlive()){++$aliveByTeam[$unit["team"]];$healthByTeam[$unit["team"]]+=$npc->getHealth()/max(1.0,$npc->getMaxHealth());}}
        $siegeSuccess=$isWar&&(bool)($this->activeSkirmish["siege"]["core_reached"]??false)&&$aliveByTeam[0]>0&&$aliveByTeam[1]<=2;
        $timedOut=($this->tick-(int)$this->activeSkirmish["started"])>=($isWar?7200:2400);
        if($siegeSuccess||$aliveByTeam[0]===0||$aliveByTeam[1]===0||$timedOut){
            if($siegeSuccess){$winner=0;}
            elseif($aliveByTeam[0]!==$aliveByTeam[1]){$winner=$aliveByTeam[0]>$aliveByTeam[1]?0:1;}
            elseif($healthByTeam[0]!==$healthByTeam[1]){$winner=$healthByTeam[0]>$healthByTeam[1]?0:1;}
            else{$winner=null;}
            $factionIndexes=$this->activeSkirmish["factions"];$wasWar=$isWar;$siegeState=$this->activeSkirmish["siege"]??[];
            foreach($units as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
            foreach($this->siegeCharges as $charge){$tnt=$charge["tnt"]??null;if($tnt instanceof PrimedTNT&&!$tnt->isClosed()){$tnt->flagForDespawn();}}
            $this->siegeCharges=[];$this->clearArmyChunkLoaders();$this->activeSkirmish=[];
            if($winner!==null){
                $loser=1-$winner;$winnerIndex=$factionIndexes[$winner];$loserIndex=$factionIndexes[$loser];
                ++$this->factions[$winnerIndex]["wins"];++$this->factions[$loserIndex]["losses"];
                $this->factions[$winnerIndex]["vault"]+=100;$this->factions[$loserIndex]["vault"]=max(0,$this->factions[$loserIndex]["vault"]-100);
                $this->save();$this->plugin->getAiFactionDirector()->resolveWar((string)$this->factions[$winnerIndex]["id"],(string)$this->factions[$loserIndex]["id"]);
                $result=$this->factions[$winnerIndex]["name"]." defeated ".$this->factions[$loserIndex]["name"];
                if($wasWar&&$winner===0&&(int)($siegeState["breaches"]??0)>=9&&(bool)($siegeState["core_reached"]??false)){
                    $attackerId=(string)$this->factions[$winnerIndex]["id"];$defenderId=(string)$this->factions[$loserIndex]["id"];
                    $captured=$this->plugin->getFactionTerritory()->transferAiClaim($this->world->getFolderName(),(int)$this->factions[$loserIndex]["base_x"],(int)$this->factions[$loserIndex]["base_z"],$defenderId,$attackerId);
                    if($captured){
                        $this->factions[$loserIndex]["base_breached"]=true;$this->factions[$loserIndex]["base_captured_by"]=$attackerId;
                        $capturedBases=$this->factions[$winnerIndex]["captured_bases"]??[];if(!in_array($defenderId,$capturedBases,true)){$capturedBases[]=$defenderId;}
                        $this->factions[$winnerIndex]["captured_bases"]=$capturedBases;
                        $baseTile=$this->world->getTileAt((int)$this->factions[$loserIndex]["base_x"],$this->floorY+1,(int)$this->factions[$loserIndex]["base_z"]);
                        if($baseTile instanceof Chest){$baseTile->setName("Captured by ".$this->factions[$winnerIndex]["name"]." - ".$this->factions[$loserIndex]["name"]." Vault");}
                        $this->save();
                        $this->plugin->getHistory()->record("ai_base_captured",$attackerId,$defenderId,$attackerId,$this->factions[$winnerIndex]["name"]." captured ".$this->factions[$loserIndex]["name"]." after TNT breached its physical base wall and the army reached its core",10);
                        $result.=" and captured ".$this->factions[$loserIndex]["name"]." base";
                    }
                }elseif($wasWar&&$winner===0){$result.=" but the siege failed to reach the vault core; no territory was transferred";}
            }else{$this->plugin->getAiFactionDirector()->resolveDraw((string)$this->factions[$factionIndexes[0]]["id"],(string)$this->factions[$factionIndexes[1]]["id"]);$result="ended in a draw";}
            $this->plugin->getLogger()->info("Live faction battle finished: ".$result.".");
            if($winner!==null){$this->plugin->getHistory()->record("rivalry",$this->factions[$winnerIndex]["id"],$this->factions[$loserIndex]["id"],$this->factions[$winnerIndex]["id"],$result.($wasWar?" after a physical TNT siege; the feud deepened":" in the central Warzone; the feud deepened"),6);}
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){if($player->getWorld()===$this->world){$player->sendMessage(($wasWar?"\xC2\xA7cSIEGE RESULT: \xC2\xA7f":"\xC2\xA76WARZONE RESULT: \xC2\xA7f").$result."\xC2\xA77. Vault transfer: 100.");}}
        }
    }
    public function restoreAll():void{
        foreach(array_keys($this->raidSessions) as $uuid){$this->cleanup($uuid,true);}
        foreach(array_keys($this->companions) as $uuid){$this->despawnCompanions($uuid);}
        foreach($this->landRushUnits as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        $this->landRushUnits=[];
        $this->landRushActive=false;
        foreach($this->activeSkirmish["units"]??[] as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        foreach($this->siegeCharges as $charge){$tnt=$charge["tnt"]??null;if($tnt instanceof PrimedTNT&&!$tnt->isClosed()){$tnt->flagForDespawn();}}
        $this->siegeCharges=[];
        $this->clearArmyChunkLoaders();
        $this->activeSkirmish=[];
        foreach($this->aiAgents as $roles){foreach($roles as $agent){$npc=$agent["npc"];if($npc instanceof Human && !$npc->isClosed()){$npc->close();}}}
        $this->aiAgents=[];
    }
}
