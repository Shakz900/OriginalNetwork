<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;
use RuntimeException;

/**
 * Persistent strategic director for the 20 autonomous factions.
 * Resource production is an agent/worker simulation; construction is materialised in the Factions world.
 */
final class AiFactionDirector{
    private string $path;
    private array $state = ["version"=>1,"factions"=>[],"active_wars"=>[],"relations"=>[],"campaigns"=>[],"last_diplomacy"=>0];

    private StrategicAiGateway $aiGateway;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "ai_faction_director.json";
        $this->load();
        $this->aiGateway=new StrategicAiGateway($plugin);
    }

    private function load() : void{
        if(is_file($this->path)){
            $data = json_decode((string)file_get_contents($this->path), true);
            if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["factions"] ?? null) || !is_array($data["active_wars"] ?? null)){
                throw new RuntimeException("AI faction director save is invalid; refusing to overwrite it.");
            }
            $this->state = array_replace($this->state, $data);
        }
        $this->state["relations"]=$this->state["relations"]??[];
        $this->state["campaigns"]=$this->state["campaigns"]??[];
        $this->state["last_diplomacy"]=(int)($this->state["last_diplomacy"]??0);
        foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
            $id=(string)$faction["id"];
            $this->state["factions"][$id] = array_replace([
                "wood"=>0,"stone"=>0,"iron"=>0,"gold"=>0,"diamonds"=>0,
                "buildings"=>0,"expansion"=>0,"scout_target"=>"","scout_strength"=>0,
                "last_scout"=>0,"last_war"=>0,"war_score"=>0,"last_tick"=>0,"node_regen"=>0,"outpost_offsets"=>[],
                "campaign_target"=>"","campaign_phase"=>"idle","campaign_started"=>0,"campaign_wins"=>0,"campaign_losses"=>0
            ], $this->state["factions"][$id] ?? []);
            $defaults=[[16,0],[0,16],[-16,0]];
            for($step=1;$step<=min(3,(int)$this->state["factions"][$id]["expansion"]);$step++){
                if(!isset($this->state["factions"][$id]["outpost_offsets"][$step])){$this->state["factions"][$id]["outpost_offsets"][$step]=$defaults[$step-1];}
            }
        }
        $this->seedDiplomacy();
        $this->save();
    }

    private function save() : void{
        $json=json_encode($this->state, JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){$this->plugin->getLogger()->critical("AI faction strategy save failed; recovery data retained by JsonFileStore.");}
    }

    /** Run once per minute; bounded work over 20 factions and their persistent roster. */
    public function tick() : void{
        if($this->plugin->getAdminControls()->isPaused() || !$this->plugin->getAdminControls()->isCampaignsEnabled() || $this->plugin->getHistory()->getSeason()["state"]!=="ACTIVE"){return;}
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        if(count($factions)<2){return;}
        $now=time();
        $this->updateDiplomacy($factions,$now);
        $plan=$this->aiGateway->poll();
        if($plan!==null){$this->applyAiPlan($plan,$factions);}
        if($now-(int)($this->state["last_ai_snapshot"]??0)>=max(120,(int)$this->plugin->getConfig()->getNested("ai.strategy.interval-seconds",600))){
            if($this->aiGateway->submit($this->getStrategicSnapshot($factions))){$this->state["last_ai_snapshot"]=$now;}
        }
        foreach($factions as $index=>$faction){
            $id=(string)$faction["id"];
            $data=&$this->state["factions"][$id];
            if($now-(int)$data["last_tick"]>=55){
                $workers=0;$scouts=0;$builders=0;
                foreach($faction["members"] as $member){
                    $role=(string)($member["role"]??"attacker");
                    if(in_array($role,["attacker","defender","archer"],true)){$workers++;}
                    if($role==="scout"){$scouts++;}
                    if(in_array($role,["leader","officer","defender"],true)){$builders++;}
                }
                $skill=0.0;
                foreach($faction["members"] as $member){$skill+=(float)($member["skill"]??0.5);}
                $average=count($faction["members"])>0?$skill/count($faction["members"]):0.5;
                // Workers gather a bounded stockpile; better-skilled and larger factions work faster.
                $efficiency=max(1.0,min(3.0,0.75+$average*1.5));
                $data["wood"]+=(int)round(max(1,$workers*0.35)*$efficiency);
                $data["stone"]+=(int)round(max(1,$workers*0.45)*$efficiency);
                $data["iron"]+=(int)round(max(1,$workers*0.12)*$efficiency);
                if($average>=0.68){$data["gold"]+=max(1,(int)floor($workers/8));}
                if($average>=0.78 && $workers>=12){$data["diamonds"]++;}
                $data["last_tick"]=$now;
            }
            if($now-(int)$data["last_scout"]>=300){
                $targetIndex=$this->chooseScoutTarget($factions,$index);
                if($targetIndex!==null){
                    $target=$factions[$targetIndex];
                    $distance=hypot((int)$faction["base_x"]-(int)$target["base_x"],(int)$faction["base_z"]-(int)$target["base_z"]);
                    $targetStrength=count($target["members"])*10+(int)($target["power"]??0);
                    $data["scout_target"]=(string)$target["id"];
                    $data["scout_strength"]=$targetStrength;
                    $data["last_scout"]=$now;
                    $this->plugin->getHistory()->record("ai_scouting",$id,(string)$target["id"],$id,
                        $faction["name"]." scouted ".$target["name"]." at ".(int)$distance." blocks; estimated strength ".$targetStrength,2);
                }
            }
            unset($data);
        }
        $this->expandAndBuild($factions);
        $this->regeneratePhysicalNodes();
        $this->startWarIfReady($factions,$now);
        $this->save();
    }

    private function chooseScoutTarget(array $factions,int $index) : ?int{
        $best=null;$bestScore=PHP_FLOAT_MAX;
        foreach($factions as $candidate=>$target){
            if($candidate===$index){continue;}
            $relation=$this->getRelation((string)$factions[$index]["id"],(string)$target["id"]);
            if($relation==="ally"){continue;}
            $distance=hypot((int)$factions[$index]["base_x"]-(int)$target["base_x"],(int)$factions[$index]["base_z"]-(int)$target["base_z"]);
            $strength=count($target["members"])*10+(int)($target["power"]??0);
            $bias=match($relation){"enemy"=>-900.0,"rival"=>-500.0,default=>0.0};
            $score=$distance+($strength*0.12)+$bias;
            if($score<$bestScore){$bestScore=$score;$best=$candidate;}
        }
        return $best;
    }

    private function relationKey(string $a,string $b):string{
        $ids=[$a,$b];sort($ids,SORT_STRING);return $ids[0]."|".$ids[1];
    }

    public function getRelation(string $a,string $b):string{
        if($a===$b){return "ally";}
        return (string)($this->state["relations"][$this->relationKey($a,$b)]["type"]??"neutral");
    }

    private function setRelation(string $a,string $b,string $type,string $reason=""):void{
        if($a===$b||!in_array($type,["ally","rival","enemy","neutral"],true)){return;}
        $this->state["relations"][$this->relationKey($a,$b)]=["type"=>$type,"since"=>time(),"reason"=>$reason];
    }

    private function seedDiplomacy():void{
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        foreach($factions as $i=>$a){
            foreach($factions as $j=>$b){
                if($j<=$i){continue;}
                $key=$this->relationKey((string)$a["id"],(string)$b["id"]);
                if(isset($this->state["relations"][$key])){continue;}
                $hash=crc32($key);
                $type=($hash%23===0)?"ally":(($hash%13===0)?"rival":"neutral");
                $this->state["relations"][$key]=["type"=>$type,"since"=>time(),"reason"=>"initial strategic disposition"];
            }
        }
    }

    private function updateDiplomacy(array $factions,int $now):void{
        if($now-(int)$this->state["last_diplomacy"]<300){return;}
        $enemySets=[];
        foreach($factions as $f){
            $id=(string)$f["id"];$enemySets[$id]=[];
            foreach($this->state["relations"] as $key=>$relation){
                if(!in_array(($relation["type"]??""),["enemy","rival"],true)){continue;}
                $pair=explode("|",(string)$key,2);
                if(in_array($id,$pair,true)){$enemySets[$id][]=$pair[0]===$id?($pair[1]??""):($pair[0]??"");}
            }
        }
        foreach($factions as $i=>$a){
            foreach($factions as $j=>$b){
                if($j<=$i){continue;}
                $aid=(string)$a["id"];$bid=(string)$b["id"];
                if($this->getRelation($aid,$bid)!=="neutral"){continue;}
                $shared=array_intersect($enemySets[$aid]??[],$enemySets[$bid]??[]);
                if(count($shared)>0){
                    $this->setRelation($aid,$bid,"ally","shared strategic enemy");
                    $this->plugin->getHistory()->record("ai_alliance",$aid,$bid,$aid,$a["name"]." and ".$b["name"]." formed an alliance against a shared rival",4);
                }elseif(abs((int)($this->state["factions"][$aid]["war_score"]??0)-(int)($this->state["factions"][$bid]["war_score"]??0))>=5
                    && max((int)($this->state["factions"][$aid]["war_score"]??0),(int)($this->state["factions"][$bid]["war_score"]??0))>=6){
                    $this->setRelation($aid,$bid,"rival","competing campaign records");
                }
            }
        }
        $this->state["last_diplomacy"]=$now;
        $this->save();
    }

    private function getStrategicSnapshot(array $factions):array{
        $rows=[];
        foreach($factions as $f){
            $id=(string)$f["id"];$s=$this->state["factions"][$id]??[];
            $rows[]=["id"=>$id,"name"=>(string)$f["name"],"members"=>count($f["members"]),"power"=>(int)($f["power"]??0),
                "war_score"=>(int)($s["war_score"]??0),"scout_target"=>(string)($s["scout_target"]??""),
                "campaign_target"=>(string)($s["campaign_target"]??""),"campaign_phase"=>(string)($s["campaign_phase"]??"idle"),"campaign_wins"=>(int)($s["campaign_wins"]??0),"campaign_losses"=>(int)($s["campaign_losses"]??0),"outposts"=>(int)($s["expansion"]??0),
                "stockpile"=>["wood"=>(int)($s["wood"]??0),"stone"=>(int)($s["stone"]??0),"iron"=>(int)($s["iron"]??0),"gold"=>(int)($s["gold"]??0),"diamonds"=>(int)($s["diamonds"]??0)]];
        }
        $relations=[];
        foreach($this->state["relations"] as $key=>$value){if(($value["type"]??"neutral")!=="neutral"){$relations[]=["pair"=>$key,"type"=>$value["type"]];}}
        return ["factions"=>$rows,"relations"=>$relations,"active_wars"=>array_values($this->state["active_wars"]),"season"=>$this->plugin->getHistory()->getSeason()["state"]];
    }

    private function applyAiPlan(array $plan,array $factions):void{
        $valid=[];foreach($factions as $f){$valid[(string)$f["id"]]=$f;}
        $orders=array_values(array_filter($plan["orders"]??[],static fn(mixed $order):bool=>is_array($order)));$orders=array_slice($orders,0,10);
        usort($orders,static fn(array $a,array $b):int=>(int)($b["priority"]??1)<=>(int)($a["priority"]??1));
        foreach($orders as $order){
            if(!is_array($order)){continue;}
            $id=(string)($order["faction_id"]??"");$target=(string)($order["target_id"]??"");
            if(!isset($valid[$id],$valid[$target])||$id===$target){continue;}
            $stance=(string)($order["stance"]??"scout");
            if($stance==="ally"){
                if($this->getRelation($id,$target)!=="enemy"){$this->setRelation($id,$target,"ally","AI strategic advisor");}
                continue;
            }
            if($stance==="rival"){$this->setRelation($id,$target,"rival","AI strategic advisor");}
            if($this->getRelation($id,$target)==="ally"){continue;}
            $this->state["factions"][$id]["scout_target"]=$target;
            $this->state["factions"][$id]["campaign_target"]=$target;
            $this->state["factions"][$id]["campaign_phase"]=in_array($stance,["mobilise","defend"],true)?$stance:"scouting";
        }
        $this->save();
    }

    public function shutdown():void{$this->aiGateway->shutdown();}

    public function getAiStatus():array{
        $status=$this->aiGateway->getStatus();
        $status["relations"]=count($this->state["relations"]);
        $status["active_wars"]=count($this->state["active_wars"]);
        $status["alliances"]=0;$status["rivalries"]=0;
        foreach($this->state["relations"] as $relation){
            if(($relation["type"]??"")==="ally"){++$status["alliances"];}
            elseif(($relation["type"]??"")==="rival"){++$status["rivalries"];}
        }
        return $status;
    }

    public function getSkirmishPair(array $factions):?array{
        $rivals=[];$fallback=[];
        foreach($factions as $i=>$a){foreach($factions as $j=>$b){
            if($j<=$i||$this->getRelation((string)$a["id"],(string)$b["id"])==="ally"){continue;}
            $pair=[$i,$j];
            if($this->getRelation((string)$a["id"],(string)$b["id"])==="rival"){$rivals[]=$pair;}else{$fallback[]=$pair;}
        }}
        $pool=$rivals!==[]?$rivals:$fallback;
        return $pool===[]?null:$pool[array_rand($pool)];
    }

    private function expandAndBuild(array $factions) : void{
        $world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        foreach($factions as $faction){
            $id=(string)$faction["id"];$data=&$this->state["factions"][$id];
            if((int)$data["expansion"]>=3 || (int)$data["stone"]<48 || (int)$data["wood"]<24 || (int)$data["iron"]<8){unset($data);continue;}
            $step=(int)$data["expansion"]+1;
            $used=[];
            foreach(($data["outpost_offsets"]??[]) as $offset){if(is_array($offset)&&count($offset)===2){$used[(int)$offset[0].":".(int)$offset[1]]=true;}}
            $target=null;
            foreach($factions as $candidate){if((string)$candidate["id"]===(string)($data["scout_target"]??"")){$target=$candidate;break;}}
            $targetDx=$target!==null?(int)$target["base_x"]-(int)$faction["base_x"]:0;
            $targetDz=$target!==null?(int)$target["base_z"]-(int)$faction["base_z"]:0;
            $candidates=[[16,0],[0,16],[-16,0],[0,-16]];
            usort($candidates,static function(array $a,array $b)use($targetDx,$targetDz):int{
                $scoreA=$a[0]*$targetDx+$a[1]*$targetDz;
                $scoreB=$b[0]*$targetDx+$b[1]*$targetDz;
                return $scoreB<=>$scoreA;
            });
            $chosen=null;
            foreach($candidates as [$dx,$dz]){
                if(isset($used[$dx.":".$dz])){continue;}
                $x=(int)$faction["base_x"]+$dx;$z=(int)$faction["base_z"]+$dz;
                if(!$this->plugin->getFactionTerritory()->claimAi($world->getFolderName(),$x,$z,$id)){continue;}
                $built=$this->buildWatchtower($world,$x,$z);
                if(!$built){
                    $centreX=(($x>>4)<<4)+8;$centreZ=(($z>>4)<<4)+8;
                    $built=$world->getBlockAt($centreX,9,$centreZ)->getName()===VanillaBlocks::IRON()->getName();
                    if(!$built){$this->plugin->getFactionTerritory()->releaseAiClaim($world->getFolderName(),$x,$z,$id);continue;}
                }
                $chosen=[$dx,$dz];
                break;
            }
            if($chosen===null){unset($data);continue;}
            $data["outpost_offsets"][$step]=$chosen;
            $data["stone"]-=48;$data["wood"]-=24;$data["iron"]-=8;
            $data["expansion"]=$step;$data["buildings"]++;
            $this->plugin->getHistory()->record("ai_construction",$id,$id,"",
                $faction["name"]." expanded to a strategic outpost at offset ".$chosen[0].", ".$chosen[1]." and started watchtower ".$step,3);
            unset($data);
        }
    }

    private function buildWatchtower(World $world,int $claimX,int $claimZ) : bool{
        $x=(($claimX>>4)<<4)+8;$z=(($claimZ>>4)<<4)+8;$y=8;
        // Do not overwrite existing map structures or player-built blocks.
        for($dx=-1;$dx<=1;$dx++){
            for($dz=-1;$dz<=1;$dz++){
                if(($world->getBlockAt($x+$dx,$y,$z+$dz)->getTypeId()!==VanillaBlocks::AIR()->getTypeId())){return false;}
            }
        }
        foreach([[-1,-1],[1,-1],[-1,1],[1,1]] as [$dx,$dz]){
            for($height=1;$height<=5;$height++){if(($world->getBlockAt($x+$dx,$y+$height,$z+$dz)->getTypeId()!==VanillaBlocks::AIR()->getTypeId())){return false;}}
        }
        if(($world->getBlockAt($x,$y+1,$z)->getTypeId()!==VanillaBlocks::AIR()->getTypeId())){return false;}
        for($dx=-2;$dx<=6;$dx++){for($dz=-2;$dz<=6;$dz++){if(($world->getBlockAt($x+$dx,$y-1,$z+$dz)->getTypeId()!==VanillaBlocks::AIR()->getTypeId())){return false;}}}
        for($dx=-1;$dx<=1;$dx++){
            for($dz=-1;$dz<=1;$dz++){
                $world->setBlockAt($x+$dx,$y,$z+$dz,VanillaBlocks::STONE_BRICKS());
            }
        }
        for($dx=-2;$dx<=6;$dx++){
            for($dz=-2;$dz<=6;$dz++){if($world->getBlockAt($x+$dx,$y-1,$z+$dz)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$world->setBlockAt($x+$dx,$y-1,$z+$dz,VanillaBlocks::STONE_BRICKS());}}
        }

        $oreNodes=[[3,3,VanillaBlocks::COAL_ORE()],[4,3,VanillaBlocks::IRON_ORE()],[3,4,VanillaBlocks::GOLD_ORE()],[4,4,VanillaBlocks::DIAMOND_ORE()],[5,3,VanillaBlocks::OAK_LOG()],[6,3,VanillaBlocks::OAK_LOG()],[5,4,VanillaBlocks::STONE()],[6,4,VanillaBlocks::STONE()]];
        foreach($oreNodes as [$ox,$oz,$ore]){
            if($world->getBlockAt($x+$ox,$y,$z+$oz)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$world->setBlockAt($x+$ox,$y,$z+$oz,$ore);}
        }
        return true;
    }

    /** A visible worker mines one physical node; stockpile credit occurs only after block validation. */
    public function minePhysicalNode(string $factionId,int $expansionStep,int $nodeIndex) : bool{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data) || $expansionStep<1 || $expansionStep>min(3,(int)($data["expansion"]??0))){unset($data);return false;}
        $nodes=[
            [3,3,"Coal Ore","stone",2],
            [4,3,"Iron Ore","iron",1],
            [3,4,"Gold Ore","gold",1],
            [4,4,"Diamond Ore","diamonds",1],
            [5,3,"Oak Log","wood",3],
            [6,3,"Oak Log","wood",3],
            [5,4,"Stone","stone",2],
            [6,4,"Stone","stone",2]
        ];
        if(!isset($nodes[$nodeIndex])){unset($data);return false;}
        [$ox,$oz,$name,$resource,$amount]=$nodes[$nodeIndex];
        $offsets=[[16,0],[0,16],[-16,0]];
        [$dx,$dz]=$data["outpost_offsets"][$expansionStep]??$offsets[$expansionStep-1];
        $faction=null;
        foreach($this->plugin->getFactionCampaign()->getFactions() as $candidate){if((string)$candidate["id"]===$factionId){$faction=$candidate;break;}}
        if($faction===null){unset($data);return false;}
        $claimX=(int)$faction["base_x"]+$dx;$claimZ=(int)$faction["base_z"]+$dz;
        $centreX=(($claimX>>4)<<4)+8;$centreZ=(($claimZ>>4)<<4)+8;
        $world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $block=$world->getBlockAt($centreX+$ox,8,$centreZ+$oz);
        if($block->getName()!==$name){unset($data);return false;}
        $world->setBlockAt($centreX+$ox,8,$centreZ+$oz,VanillaBlocks::AIR());
        $data[$resource]+=$amount;
        unset($data);
        $this->save();
        return true;
    }

    /** Regenerate depleted physical nodes on a five-minute cycle; workers must mine them. */
    private function regeneratePhysicalNodes() : void{
        $now=time();$world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        foreach($factions as $faction){
            $id=(string)$faction["id"];$data=&$this->state["factions"][$id];
            if((int)($data["expansion"]??0)<1 || $now-(int)($data["node_regen"]??0)<300){unset($data);continue;}
            $offsets=[[16,0],[0,16],[-16,0]];
            $nodes=[[3,3,VanillaBlocks::COAL_ORE()],[4,3,VanillaBlocks::IRON_ORE()],[3,4,VanillaBlocks::GOLD_ORE()],[4,4,VanillaBlocks::DIAMOND_ORE()],[5,3,VanillaBlocks::OAK_LOG()],[6,3,VanillaBlocks::OAK_LOG()],[5,4,VanillaBlocks::STONE()],[6,4,VanillaBlocks::STONE()]];
            for($step=0;$step<min(3,(int)$data["expansion"]);$step++){
                $stepNumber=$step+1;[$dx,$dz]=$data["outpost_offsets"][$stepNumber]??$offsets[$step];$claimX=(int)$faction["base_x"]+$dx;$claimZ=(int)$faction["base_z"]+$dz;
                $centreX=(($claimX>>4)<<4)+8;$centreZ=(($claimZ>>4)<<4)+8;
                foreach($nodes as [$ox,$oz,$block]){
                    if($world->getBlockAt($centreX+$ox,8,$centreZ+$oz)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$world->setBlockAt($centreX+$ox,8,$centreZ+$oz,$block);}
                }
            }
            $data["node_regen"]=$now;unset($data);
        }
    }

    private function startWarIfReady(array $factions,int $now) : void{
        if($this->state["active_wars"]!==[]){return;}
        $candidates=[];
        foreach($factions as $index=>$faction){
            $data=$this->state["factions"][(string)$faction["id"]];
            if($now-(int)$data["last_war"]<1800 || (string)$data["scout_target"]===""){continue;}
            $targetId=(string)$data["scout_target"];
            foreach($factions as $targetIndex=>$target){
                if((string)$target["id"]!==$targetId || $targetIndex===$index || $this->getRelation((string)$faction["id"],$targetId)==="ally"){continue;}
                $targetData=$this->state["factions"][$targetId]??[];
                $attackerStrength=count($faction["members"])*10+(int)($faction["power"]??0)+(int)$data["iron"]*2;
                $defenderStrength=count($target["members"])*10+(int)($target["power"]??0)+(int)($targetData["iron"]??0)*2;
                $ratio=$attackerStrength/max(1,$defenderStrength);
                if($ratio>=0.62 && $ratio<=1.65){
                    $candidates[]=["a"=>$index,"b"=>$targetIndex,"score"=>abs(1.0-$ratio)];
                }
            }
        }
        if($candidates===[]){return;}
        usort($candidates,static fn(array $a,array $b):int=>$a["score"]<=>$b["score"]);
        $chosen=$candidates[0];$a=$factions[$chosen["a"]];$b=$factions[$chosen["b"]];
        $key=(string)$a["id"]."|".(string)$b["id"];
        $this->state["active_wars"][$key]=["a"=>(string)$a["id"],"b"=>(string)$b["id"],"started"=>$now,"score_a"=>0,"score_b"=>0];
        $this->setRelation((string)$a["id"],(string)$b["id"],"enemy","active autonomous campaign war");
        $this->state["factions"][(string)$a["id"]]["last_war"]=$now;
        $this->state["factions"][(string)$b["id"]]["last_war"]=$now;
        $this->state["factions"][(string)$a["id"]]["campaign_target"]=(string)$b["id"];
        $this->state["factions"][(string)$a["id"]]["campaign_phase"]="mobilising";
        $this->state["factions"][(string)$a["id"]]["campaign_started"]=$now;
        $this->state["factions"][(string)$b["id"]]["campaign_target"]=(string)$a["id"];
        $this->state["factions"][(string)$b["id"]]["campaign_phase"]="defending";
        $this->state["factions"][(string)$b["id"]]["campaign_started"]=$now;
        $this->plugin->getHistory()->record("ai_war_declared",(string)$a["id"],(string)$b["id"],(string)$a["id"],
            $a["name"]." declared an autonomous war on ".$b["name"]." after scouting their defences",7);
        $this->plugin->getServer()->broadcastMessage("§c§lAI FACTION WAR §r§f".$a["name"]." §7has declared war on §f".$b["name"]."§7!");
    }

    /** Admin-triggered war declaration used for controlled live testing and event orchestration. */
    public function forceWar(string $attackerId,string $defenderId):bool{
        if($attackerId===$defenderId||$this->state["active_wars"]!==[]||$this->getRelation($attackerId,$defenderId)==="ally"
            ||!$this->plugin->getAdminControls()->isCampaignsEnabled()){return false;}
        $factions=[];
        foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){$factions[(string)$faction["id"]]=$faction;}
        if(!isset($factions[$attackerId],$factions[$defenderId])){return false;}
        $now=time();$attacker=$factions[$attackerId];$defender=$factions[$defenderId];
        $this->state["active_wars"][$attackerId."|".$defenderId]=[
            "a"=>$attackerId,"b"=>$defenderId,"started"=>$now,"score_a"=>0,"score_b"=>0
        ];
        $this->setRelation($attackerId,$defenderId,"enemy","admin-triggered campaign war");
        $this->state["factions"][$attackerId]["last_war"]=$now;
        $this->state["factions"][$defenderId]["last_war"]=$now;
        $this->state["factions"][$attackerId]["last_scout"]=$now;
        $this->state["factions"][$attackerId]["scout_target"]=$defenderId;
        $this->state["factions"][$attackerId]["campaign_target"]=$defenderId;
        $this->state["factions"][$attackerId]["campaign_phase"]="mobilising";
        $this->state["factions"][$attackerId]["campaign_started"]=$now;
        $this->state["factions"][$defenderId]["campaign_target"]=$attackerId;
        $this->state["factions"][$defenderId]["campaign_phase"]="defending";
        $this->state["factions"][$defenderId]["campaign_started"]=$now;
        $this->plugin->getHistory()->record("ai_war_admin",$attackerId,$defenderId,$attackerId,
            $attacker["name"]." was ordered into a campaign war against ".$defender["name"],6);
        $this->save();
        return true;
    }
    /** Return faction roster indexes for the active war, allowing the combat director to stage it. */
    public function getActiveWarPair(array $factions) : ?array{
        if($this->state["active_wars"]===[]){return null;}
        $war=reset($this->state["active_wars"]);$indexes=[];
        foreach($factions as $index=>$faction){
            if((string)$faction["id"]===$war["a"]){$indexes[0]=$index;}
            if((string)$faction["id"]===$war["b"]){$indexes[1]=$index;}
        }
        return count($indexes)===2?[$indexes[0],$indexes[1]]:null;
    }

    public function resolveWar(string $winnerId,string $loserId) : void{
        foreach($this->state["active_wars"] as $key=>$war){
            if(!in_array($winnerId,[$war["a"],$war["b"]],true) || !in_array($loserId,[$war["a"],$war["b"]],true)){continue;}
            $this->state["factions"][$winnerId]["war_score"]+=3;
            $this->state["factions"][$loserId]["war_score"]=max(0,(int)$this->state["factions"][$loserId]["war_score"]-1);
            $this->setRelation($winnerId,$loserId,"rival","post-war rivalry");
            $this->state["factions"][$winnerId]["campaign_wins"]=(int)($this->state["factions"][$winnerId]["campaign_wins"]??0)+1;
            $this->state["factions"][$loserId]["campaign_losses"]=(int)($this->state["factions"][$loserId]["campaign_losses"]??0)+1;
            $this->state["factions"][$winnerId]["campaign_phase"]="victory";
            $this->state["factions"][$loserId]["campaign_phase"]="rebuilding";
            unset($this->state["active_wars"][$key]);
            $this->plugin->getHistory()->record("ai_war_result",$winnerId,$loserId,$winnerId,
                $winnerId." won its autonomous campaign against ".$loserId,6);
            $this->save();
            return;
        }
    }

    public function resolveDraw(string $factionA,string $factionB) : void{
        if($this->state["active_wars"]===[]){return;}
        $war=reset($this->state["active_wars"]);
        if(!((($war["a"]===$factionA)&&($war["b"]===$factionB))||(($war["a"]===$factionB)&&($war["b"]===$factionA)))){return;}
        unset($this->state["active_wars"][(string)$war["a"]."|".(string)$war["b"]]);
        $this->setRelation((string)$war["a"],(string)$war["b"],"rival","post-war stalemate");
        $this->state["factions"][(string)$war["a"]]["campaign_phase"]="stalemate";
        $this->state["factions"][(string)$war["b"]]["campaign_phase"]="stalemate";
        $this->plugin->getHistory()->record("ai_war_draw",(string)$war["a"],(string)$war["b"],"",
            "Autonomous war ended in a draw after the battle timer expired",3);
        $this->save();
    }
    public function getFactionState(string $factionId) : array{
        return $this->state["factions"][$factionId]??[];
    }
}
