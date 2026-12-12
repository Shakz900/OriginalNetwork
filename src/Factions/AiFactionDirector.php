<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\Position;
use pocketmine\world\World;
use RuntimeException;

/**
 * Persistent strategic director for the 20 autonomous factions.
 * Resource production is an agent/worker simulation; construction is materialised in the Factions world.
 */
final class AiFactionDirector{
    private string $path;
    /** @var array<array-key, mixed> */
    private array $state = ["version"=>1,"factions"=>[],"active_wars"=>[],"relations"=>[],"campaigns"=>[],"last_diplomacy"=>0];

    private StrategicAiGateway $aiGateway;
    private AiResourceLedger $resourceLedger;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "ai_faction_director.json";
        $this->load();
        $this->aiGateway=new StrategicAiGateway($plugin);
        $this->resourceLedger=new AiResourceLedger($plugin->getDataFolder() . "ai_resource_ledger.json");
    }

    private function load() : void{
        if(is_file($this->path)){
            $data = json_decode((string)file_get_contents($this->path), true);
            if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["factions"] ?? null) || !is_array($data["active_wars"] ?? null)){
                @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
                $this->plugin->getLogger()->warning("AI faction director save was invalid; starting from a clean state. A backup was retained.");
            }else{
                $this->state = array_replace($this->state, $data);
            }
        }
        $this->state["relations"]=$this->state["relations"]??[];
        $this->state["campaigns"]=$this->state["campaigns"]??[];
        $this->state["last_diplomacy"]=(int)($this->state["last_diplomacy"]??0);
        foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
            $id=(string)$faction["id"];
            $this->state["factions"][$id] = array_replace([
                "wood"=>0,"stone"=>0,"iron"=>0,
                "buildings"=>0,"expansion"=>0,"scout_target"=>"","scout_strength"=>0,
                "last_scout"=>0,"last_war"=>0,"war_score"=>0,"last_tick"=>0,"node_regen"=>0,"outpost_offsets"=>[],
                "campaign_target"=>"","campaign_phase"=>"idle","campaign_started"=>0,"campaign_wins"=>0,"campaign_losses"=>0,
                // Personality outcomes, persisted: grudges vs player factions,
                // faction level/XP, last throttled chat line, player-raid staging,
                // long-term fight memory (brain) and the current brain goal.
                "grudges"=>[],"level"=>1,"xp"=>0,"last_chat"=>0,"last_grudge_decay"=>0,
                "player_raid_target"=>"","player_raid_started"=>0,"memory"=>[],"goal"=>"grind","goal_since"=>0,"goal_progress"=>0,"goal_event"=>""
            ], $this->state["factions"][$id] ?? []);
            $this->state["factions"][$id]["grudges"]=is_array($this->state["factions"][$id]["grudges"]??null)?$this->state["factions"][$id]["grudges"]:[];
            $this->state["factions"][$id]["memory"]=is_array($this->state["factions"][$id]["memory"]??null)?$this->state["factions"][$id]["memory"]:[];
            // Cosmic rework migration: gold/diamonds retired, base
            // materials capped. Excess is recorded in the ledger as
            // retired, never converted into cosmic wealth.
            foreach(AiResourceLedger::RETIRED as $retired){
                $amount=(int)($this->state["factions"][$id][$retired]??0);
                if($amount>0){
                    $this->resourceLedger->record($id,$retired,-$amount,$amount,0,
                        "consumption","system","base","legacy_resource_retired",[],time());
                }
                unset($this->state["factions"][$id][$retired]);
            }
            foreach(AiResourceLedger::CAPS as $res=>$cap){
                $amount=(int)($this->state["factions"][$id][$res]??0);
                if($amount>$cap){
                    $this->resourceLedger->record($id,$res,$cap-$amount,$amount,$cap,
                        "consumption","system","base","legacy_stockpile_capped",[],time());
                    $this->state["factions"][$id][$res]=$cap;
                }
            }
            $this->state["factions"][$id]["level"]=max(1,min(10,(int)($this->state["factions"][$id]["level"]??1)));
            $this->state["factions"][$id]["xp"]=max(0,(int)($this->state["factions"][$id]["xp"]??0));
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

    /**
     * Called every 5 seconds; AiScheduleService decides which factions
     * are due. Each faction re-plans roughly once a minute at its own
     * staggered offset — never all 20 on the same tick, and never a
     * catch-up burst after offline time (missed slots are discarded).
     * Runs with zero players online; login triggers nothing here.
     */
    public function tick() : void{
        // Stage D: coalesce this tick's persistence into one flush
        // per service (claims/ledger/memory) instead of a JSON write
        // per claim/record.
        $this->plugin->getAiSchedule()->beginBatch();
        $this->resourceLedger->beginBatch();
        $this->plugin->getSocialGraph()?->beginBatch();
        try{ $this->tickInner(); } finally{
            $this->plugin->getSocialGraph()?->endBatch();
            $this->resourceLedger->endBatch();
            $this->plugin->getAiSchedule()->endBatch();
        }
    }
    private function tickInner() : void{
        if($this->plugin->getAdminControls()->isPaused() || !$this->plugin->getAdminControls()->isCampaignsEnabled() || $this->plugin->getHistory()->getSeason()["state"]!=="ACTIVE"){return;}
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        if(count($factions)<2){return;}
        $now=time();
        $schedule=$this->plugin->getAiSchedule();
        $schedule->applyOfflineBound($now);
        foreach($factions as $faction){$schedule->seedFaction((string)$faction["id"],$now);}
        $this->updateDiplomacy($factions,$now);
        $plan=$this->aiGateway->poll();
        if($plan!==null){$this->applyAiPlan($plan,$factions);}
        if($now-(int)($this->state["last_ai_snapshot"]??0)>=max(120,(int)$this->plugin->getConfig()->getNested("ai.strategy.interval-seconds",600))){
            if($this->aiGateway->submit($this->getStrategicSnapshot($factions))){$this->state["last_ai_snapshot"]=$now;}
        }
        foreach($factions as $index=>$faction){
            $id=(string)$faction["id"];
            if(!$schedule->claim($id,"director",$now)){continue;}
            $data=&$this->state["factions"][$id];
            // Runtime recruitment overlay: the effective roster is the base
            // roster minus removals plus recruits, with role overrides.
            // The faction set itself never changes here.
            $physical = $this->plugin->getAiPhysical();
            $members = $physical !== null ? $physical->effectiveRoster($id, $faction["members"]) : $faction["members"];
            if($schedule->claim($id,"gather",$now)){
                // Accountable simulated gathering (Stage B): named
                // workers assigned by need/role/skill, tool upkeep
                // consumed from stock, every unit ledger-recorded
                // with actor/location/kind. No unexplained increments;
                // same caps as physical gathering.
                $seasonAge=$this->plugin->seasonAgeSeconds();
                $tasks=AiLifecycleService::assignTasks($members,(string)($data["goal"]??"grind"),
                    AiFactionPersonality::traits($id),$seasonAge,(int)($data["gather_cycle"]??0));
                $data["gather_cycle"]=(int)($data["gather_cycle"]??0)+1;
                $assigned=[];
                foreach($tasks as $memberId=>$task){ if($task==="build"){ $assigned[]=$memberId; } }
                // Base materials only, only for builders, only to
                // reserve. Progression is envoys/spawner XP/enchanter.
                $plan=AiResourceLedger::baseMaterialPlan($members,$this->getStockpile($id),(string)($data["goal"]??"grind"),AiFactionPersonality::traits($id),
                    ["assigned_ids"=>$assigned]);
                foreach($plan["actions"] as $action){
                    $res=$action["resource"];
                    $before=(int)$data[$res];
                    $after=min(AiResourceLedger::CAPS[$res],$before+$action["amount"]);
                    if($after<=$before){continue;}
                    $data[$res]=$after;
                    $this->resourceLedger->record($id,$res,$after-$before,$before,$after,"simulated",
                        $action["actor"],$action["location"],"base_materials",
                        ["base_project"=>1],$now);
                }
                $data["last_tick"]=$now;
            }
            if($schedule->claim($id,"scout",$now)){
                $targetIndex=$this->chooseScoutTarget($factions,$index,$now);
                if($targetIndex!==null){
                    $target=$factions[$targetIndex];
                    // Gathering action (Stage A): the scout observes the
                    // exterior and reports a noisy, partial estimate into
                    // the intel model. Exact member counts, power,
                    // stockpiles and coordinates never enter faction
                    // knowledge. Noise is deterministic per pair+day so
                    // repeat scouting converges instead of rerolling.
                    $noise=((crc32($id."|".(string)$target["id"]."|".intdiv($now,86400))%201)-100)/100.0;
                    $obs=AiIntelService::scoutObservation([
                        "base_x"=>(int)$target["base_x"],"base_z"=>(int)$target["base_z"],
                        "members"=>count($target["members"]),"power"=>(int)($target["power"]??0),
                    ],$noise);
                    $intel=$this->plugin->getAiIntel();
                    $intel->recordReport($id,(string)$target["id"],$obs,"scout",0.65,$now,"exterior scout observation");
                    // Allies receive the believed report, trust-weighted.
                    $allyTrust=[];
                    foreach($factions as $ally){
                        $aid=(string)$ally["id"];
                        if($aid!==$id && $this->getRelation($id,$aid)==="ally"){
                            $graph=$this->plugin->getSocialGraph();
                            $op=$graph!==null?$graph->opinionOf($aid,$id,$now):0.0;
                            $allyTrust[$aid]=max(0.1,min(1.0,0.5+$op/200.0));
                        }
                    }
                    if($allyTrust!==[]){$intel->shareWithAllies($id,(string)$target["id"],$allyTrust,$now);}
                    $data["scout_target"]=(string)$target["id"];
                    $data["scout_strength"]=(int)$obs["strength_est"];
                    $data["last_scout"]=$now;
                    $this->plugin->getHistory()->record("ai_scouting",$id,(string)$target["id"],$id,
                        $faction["name"]." scouted ".$target["name"]."; estimated strength ".$obs["strength_est"]." (unverified exterior report)",2);
                }
            }
            // The brain re-plans once a minute: one goal at a time, from gear,
            // grudges, wars and live events — gear up, then grind, then fight.
            $gearTotal=0.0;$gearCount=0;
            foreach($members as $member){$gearTotal+=(float)($member["gear_tier"]??0);++$gearCount;}
            $topGrudge=$this->getTopGrudge($id,1);
            $atWar=false;
            foreach($this->state["active_wars"] as $war){if(in_array($id,[$war["a"],$war["b"]],true)){$atWar=true;break;}}
            $stockpile=$this->getStockpile($id);
            // Full event context, personality-weighted: the faction picks
            // its most-wanted live event (aggressive->boss, trader->envoy…),
            // not just KOTH. Standing contests (lms/outpost) only count
            // when geared enough that contesting beats grinding.
            $campaign=$this->plugin->getFactionCampaign();
            $avgTier=$gearCount>0?$gearTotal/$gearCount:0.0;
            $healthRatio=$campaign->agentHealthRatio($id);
            // Event evaluation (2.3): reward/risk/competition/timing/gear
            // scored per event; commitment skip/scout/strongest.
            // Real event state (Stage A): actual competitors, real
            // remaining time, reward availability, travel distance,
            // supplies — null where the event exposes no timer.
            $eventEval=AiEventEngine::chooseEvent($campaign->activeEvents(),[
                "avg_gear_tier"=>$avgTier,"health_ratio"=>$healthRatio,
                "events"=>$campaign->eventSnapshot($id),
                "event_priority"=>AiFactionPersonality::eventPriority(AiFactionPersonality::archetype($id)),
            ],AiFactionPersonality::traits($id));
            $chosenEvent=$eventEval!==null?(string)$eventEval["event"]:"";
            $data["event_evaluation"]=$eventEval;
            $previousGoal=(string)($data["goal"]??"grind");
            $decision=AiDecisionEngine::decideGoal([
                "avg_gear_tier"=>$avgTier,
                "at_war"=>$atWar,
                "top_grudge"=>$topGrudge!==null?(int)$topGrudge["score"]:0,
                "event"=>$chosenEvent,
                "war_score"=>(int)($data["war_score"]??0),
                "vault"=>(int)($faction["vault"]??0),
                "stockpile_total"=>array_sum($stockpile),
                "health_ratio"=>$healthRatio,
                "members"=>count($members),
            ],AiFactionPersonality::traits($id),$previousGoal,$now-(int)($data["goal_since"]??$now));
            $data["goal"]=$decision["goal"];
            $data["goal_explanation"]=$decision["explanation"];
            $data["goal_tasks"]=$decision["tasks"];
            // Member-level task outcome reporting (2.3): named members
            // report progress on operational tasks into faction state.
            $data["task_reports"]=AiWarfareEngine::taskReports($decision["tasks"],$members,min(1.0,((int)($data["goal_progress"]??0)+1)/10),$decision["goal"]);
            // Goals drive actions with progress + completion, not a label.
            if($data["goal"]!==$previousGoal){
                $data["goal_since"]=$now;$data["goal_progress"]=0;$data["goal_event"]=$chosenEvent;
                $this->plugin->getHistory()->record("ai_goal",$id,$id,$id,
                    $faction["name"]." goal: ".$previousGoal." -> ".$data["goal"]." — ".$decision["explanation"],3);
            }else{
                $data["goal_progress"]=(int)($data["goal_progress"]??0)+1;
            }
            if($data["goal"]==="recover"){
                $campaign->orderRecover($id);
                if($healthRatio>=0.9){$data["goal_progress"]=0;$data["goal_since"]=$now;}
            }elseif($data["goal"]==="contest" && $chosenEvent!==""){
                if($campaign->orderContest($id,$chosenEvent,(string)($eventEval["commitment"]??"scout_team"))){
                    $this->announceAiChat($id,(string)$faction["name"],"event_contest","",ucfirst($chosenEvent));
                }
            }
            // Engineer tick + desertion (AI physical work, 2026-12-11):
            // engineers repair real wall damage at real resource cost,
            // trap maintenance rebuilds the derp, and a faction whose
            // loyalty collapsed and whose funds are below the reserve loses
            // its lowest-skill non-leader member to desertion.
            if($physical !== null){
                $stockpileBefore = $this->getStockpile($id);
                $eng = $physical->engineerTick($id, $members, $stockpileBefore, $now);
                $spent = [];
                foreach((array)($eng["resources"] ?? []) as $resource => $after){
                    $consumed = (int)($stockpileBefore[$resource] ?? 0) - (int)$after;
                    if($consumed > 0){ $spent[$resource] = $consumed; }
                }
                if($spent !== []){ $this->spendResources($id, $spent, "engineers", "wall_repair", "consumption", "base", $now); }
                if(($eng["trapMaintenanceDue"] ?? false) === true){
                    $this->plugin->getDerps()?->rebuild($id);
                    $physical->recordTrapMaintenance($id, $now);
                }
                $physical->desertionCheck($id, $faction["members"], $now);
            }
            // Autonomous recruitment (Stage B): the recruit schedule
            // slot finally has an execution path. Decision from roster
            // vs personality target + vault vs reserve; signing fee
            // leaves the REAL campaign vault (production funds mirror
            // is synced so recruit()'s reserve guard sees the same
            // money exactly once); failure refunds the vault.
            if($physical !== null && $schedule->claim($id,"recruit",$now)){
                $vaultNow=$campaign->factionVault($id);
                $decision=AiPhysicalService::autonomousRecruitDecision($members,$vaultNow,(string)$data["goal"],$atWar,AiFactionPersonality::traits($id));
                $data["last_recruit_decision"]=$decision+["at"=>$now];
                if($decision["recruit"] && $decision["role"]!==null
                    && $campaign->adjustFactionVault($id,-AiPhysicalService::RECRUIT_FEE)){
                    $prod=$this->plugin->getAiProduction();
                    if($prod!==null){$prod->setFactionState($id,$vaultNow,$prod->stockpile($id));}
                    $signed=$physical->recruit($id,$faction["members"],$decision["role"],$now);
                    if(($signed["ok"]??false)===true){
                        $member=$signed["member"];
                        $this->plugin->getHistory()->record("ai_recruitment",$id,$id,$id,
                            $faction["name"]." recruited ".$member["name"]." as ".$member["role"]." for $".AiPhysicalService::RECRUIT_FEE." — ".$decision["reason"],3);
                        $this->announceAiChat($id,(string)$faction["name"],"recruitment","",(string)$member["name"]);
                    }else{
                        $campaign->adjustFactionVault($id,AiPhysicalService::RECRUIT_FEE);
                    }
                }
            }
            unset($data);
        }
        $this->retaliationTick($factions,$now);
        $this->warCannonTick($factions,$now);
        $this->engineeringTick($factions,$now);
        $this->espionageTick($factions,$now);
        $this->expandAndBuild($factions);
        $this->decayGrudges($now);
        $this->regeneratePhysicalNodes();
        $this->startWarIfReady($factions,$now);
        $this->save();
    }

    /**
     * Scout target choice from BELIEVED intel only (Stage A): own
     * diplomacy/grudges are legitimate self-knowledge; enemy location
     * and strength come solely from AiIntelService. Unknown factions
     * carry exploration value (personality-scaled); known factions are
     * scored on believed strength, believed distance and staleness.
     */
    private function chooseScoutTarget(array $factions,int $index,int $now) : ?int{
        $best=null;$bestScore=PHP_FLOAT_MAX;
        $self=$factions[$index]; $selfId=(string)$self["id"];
        $personality=AiFactionPersonality::forFaction($selfId);
        $traits=AiFactionPersonality::traits($selfId);
        $intel=$this->plugin->getAiIntel();
        foreach($factions as $candidate=>$target){
            if($candidate===$index){continue;}
            $targetId=(string)$target["id"];
            $relation=$this->getRelation($selfId,$targetId);
            if($relation==="ally" || $relation==="truce"){continue;}
            $bias=match($relation){"enemy"=>-1200.0,"rival"=>-700.0,default=>0.0};
            $bias-=$this->getGrudge($selfId,$targetId)*8.0;
            $k=$intel->knowledge($selfId,$targetId,$now);
            if(!$k["known"]){
                // Exploration: curious/suspicious/aggressive factions
                // scout the unknown; cautious ones prefer known ground.
                $explore=600.0*((float)($traits["suspicion"]??0.5)+(float)($traits["aggression"]??0.5))
                    -400.0*(float)($traits["caution"]??0.5);
                $score=900.0-$explore+$bias;
            }else{
                $est=$intel->estimateStrength($selfId,$targetId,$now);
                $strength=$est!==null?$est["strength"]:150.0; // unknown strength: mid prior, flagged by low confidence
                $distance=($k["base_x"]!==null&&$k["base_z"]!==null)
                    ? hypot((int)$self["base_x"]-(int)$k["base_x"],(int)$self["base_z"]-(int)$k["base_z"])
                    : 700.0; // location unknown: uncertainty cost, not truth
                $strengthWeight=match($personality["scout_preference"]){
                    "strongest"=>0.05,"weakest"=>0.30,default=>0.12};
                if($personality["scout_preference"]==="strongest"){$bias-=$strength*0.10;}
                if($personality["scout_preference"]==="weakest"){$bias+=$strength*0.10;}
                // Stale/low-confidence intel is worth refreshing.
                $staleness=(1.0-$k["confidence"])*500.0;
                $score=$distance+($strength*$strengthWeight)+$bias-$staleness;
            }
            if($score<$bestScore){$bestScore=$score;$best=$candidate;}
        }
        return $best;
    }

    private function relationKey(string $a,string $b):string{
        $ids=[$a,$b];sort($ids,SORT_STRING);return $ids[0]."|".$ids[1];
    }

    public function getRelation(string $a,string $b):string{
        if($a===$b){return "ally";}
        $relation=$this->state["relations"][$this->relationKey($a,$b)]??null;
        if(!is_array($relation)){return "neutral";}
        // A truce is a timed relation: once its expiry passes it is neutral.
        if(($relation["type"]??"neutral")==="truce" && ($relation["until"]??0)>0 && time()>=(int)$relation["until"]){return "neutral";}
        return (string)($relation["type"]??"neutral");
    }

    private function setRelation(string $a,string $b,string $type,string $reason=""):void{
        if($a===$b||!in_array($type,["ally","rival","enemy","neutral","truce"],true)){return;}
        $entry=["type"=>$type,"since"=>time(),"reason"=>$reason];
        // Truces last one hour from the moment they are agreed.
        if($type==="truce"){$entry["until"]=time()+3600;}
        $this->state["relations"][$this->relationKey($a,$b)]=$entry;
    }

    /**
     * Standing relations among the MAIN named factions: Hoxton's
     * allies are allied with each other, its enemies are hostile to
     * the allies and hold a standing grudge against Hoxton itself
     * (they hunt/raid the player faction). Marked standing: never
     * lapses, never betrayed/abandoned by re-evaluation.
     */
    private function seedStandingDiplomacy():void{
        $allies=[];$enemies=[];
        foreach(AiLifecycleService::NAMED_AI_FACTIONS as $name=>$def){
            if($def["relation"]==="ally"){ $allies[]=strtolower($name); }else{ $enemies[]=strtolower($name); }
        }
        foreach($allies as $a){
            foreach($allies as $b){
                if($a>=$b){ continue; }
                $this->state["relations"][$this->relationKey($a,$b)]=
                    ["type"=>"ally","since"=>time(),"reason"=>"standing: Hoxton allies","standing"=>true];
            }
            foreach($enemies as $e){
                $this->state["relations"][$this->relationKey($a,$e)]=
                    ["type"=>"enemy","since"=>time(),"reason"=>"standing: Hoxton ally vs enemy","standing"=>true];
            }
        }
        foreach($enemies as $e){
            if($this->getGrudge($e,"hoxton")<40){ $this->addGrudge($e,"hoxton",40); }
        }
    }
    private function seedDiplomacy():void{
        $this->seedStandingDiplomacy();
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
        // Relations decay without interaction: alliances lapse after 7
        // days, rivalries/enmities cool off after 14 days with no active
        // war between the pair.
        foreach($this->state["relations"] as $rkey=>$relation){
            $type=(string)($relation["type"]??"neutral");
            if($type==="neutral"||!empty($relation["standing"])){continue;}
            $since=(int)($relation["since"]??$now);
            $pair=explode("|",(string)$rkey,2);
            $atWar=isset($this->state["active_wars"][$pair[0]."|".$pair[1]]) || isset($this->state["active_wars"][$pair[1]."|".$pair[0]]);
            // Truces expire after their hour even without a war to break them.
            if($type==="truce" && ($relation["until"]??0)>0 && $now>=(int)$relation["until"]){
                $this->state["relations"][$rkey]=["type"=>"neutral","since"=>$now,"reason"=>"truce expired"];
                continue;
            }
            $expiry=$type==="ally"?604800:1209600;
            if($now-$since>=$expiry && !$atWar){
                $this->state["relations"][$rkey]=["type"=>"neutral","since"=>$now,"reason"=>"relation lapsed through inactivity"];
            }
        }
        $enemySets=[];
        foreach($factions as $f){
            $id=(string)$f["id"];$enemySets[$id]=[];
            foreach($this->state["relations"] as $key=>$relation){
                if(!in_array(($relation["type"]??""),["enemy","rival"],true)){continue;}
                $pair=explode("|",(string)$key,2);
                if(in_array($id,$pair,true)){$enemySets[$id][]=$pair[0]===$id?($pair[1]??""):($pair[0]??"");}
            }
        }
        // Re-evaluate existing alliances (2.2): value from shared enemies,
        // strength and traits; collapsed alliances are abandoned, and a
        // betrayal only when temptation beats loyalty by a wide margin.
        $graph=$this->plugin->getSocialGraph();
        foreach($factions as $a){
            foreach($factions as $b){
                $aid=(string)$a["id"];$bid=(string)$b["id"];
                if($aid===$bid||$this->getRelation($aid,$bid)!=="ally"){continue;}
                if(!empty($this->state["relations"][$this->relationKey($aid,$bid)]["standing"])){continue;}
                $shared=count(array_intersect($enemySets[$aid]??[],$enemySets[$bid]??[]));
                $opinion=$graph!==null?$graph->opinionOf($aid,$bid,$now):0.0;
                $allyEst=$this->plugin->getAiIntel()->estimateStrength($aid,$bid,$now);
                $allyStrength=$allyEst!==null?$allyEst["strength"]:150.0;
                $ourStrength=count($a["members"])*10+(int)($a["power"]??0);
                // Real betrayal inputs (was loot=0/theirBetrayals=0
                // hardcoded): believed loot from intel only (unknown
                // stockpile = 0, never server truth), past betrayals
                // from the social graph, alliance age from the
                // relation record, desperation from our real vault.
                $knowledge=$this->plugin->getAiIntel()->knowledge($aid,$bid,$now);
                $loot=0;
                if(is_array($knowledge["stockpile_est"]??null)){
                    foreach($knowledge["stockpile_est"] as $amt){ $loot+=(int)$amt*40; }
                }elseif(is_numeric($knowledge["stockpile_est"]??null)){
                    $loot=(int)$knowledge["stockpile_est"]*40;
                }
                $theirBetrayals=$graph!==null?(int)($graph->relationship($aid,$bid)["betrayals"]??0):0;
                $since=(int)($this->state["relations"][$this->relationKey($aid,$bid)]["since"]??$now);
                $vault=$this->plugin->getFactionCampaign()->factionVault($aid);
                $desperation=$vault<5000?1.0:($vault<15000?0.6:($vault<30000?0.3:0.0));
                $eval=AiDiplomacyEngine::allianceValue(AiFactionPersonality::traits($aid),$opinion,$shared,$allyStrength,$ourStrength,$theirBetrayals);
                $weakness=(int)round(max(0.0,min(100.0,100.0-($allyStrength/max(1.0,(float)$ourStrength))*60.0)));
                $decision=AiDiplomacyEngine::abandonDecision(AiFactionPersonality::traits($aid),$eval["value"],$weakness,$loot,[
                    "opinion"=>$opinion,"shared_enemies"=>$shared,
                    "alliance_age_days"=>max(0.0,($now-$since)/86400.0),
                    "their_betrayals"=>$theirBetrayals,"desperation"=>$desperation,
                    "ally_strength_ratio"=>$allyStrength/max(1.0,(float)$ourStrength)]);
                if($decision["action"]==="abandon"&&$eval["value"]<5){
                    $this->setRelation($aid,$bid,"neutral","alliance re-evaluated: ".$eval["explanation"]);
                    $this->plugin->getHistory()->record("ai_alliance_lapsed",$aid,$bid,$aid,$a["name"]." let its alliance with ".$b["name"]." lapse — ".$eval["explanation"],3);
                }elseif($decision["action"]==="betray"){
                    $this->setRelation($aid,$bid,"enemy","betrayal: ".$decision["explanation"]);
                    $graph?->recordContextual($bid,$aid,"betrayal","witnessed",0,$now,"alliance betrayed");
                    $graph?->recordBetrayal($aid,$bid,$now);
                    $this->addGrudge($bid,$aid,40);
                    $this->plugin->getHistory()->record("ai_betrayal",$aid,$bid,$aid,$a["name"]." betrayed ".$b["name"]." — ".$decision["explanation"],6);
                }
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
        // Advisory-only gateway gets PUBLIC information only (Stage A):
        // names, public war record, public relations/wars, season.
        // No member counts, power, stockpiles or campaign internals —
        // the external model must not become an omniscience channel.
        $rows=[];
        foreach($factions as $f){
            $id=(string)$f["id"];$s=$this->state["factions"][$id]??[];
            $rows[]=["id"=>$id,"name"=>(string)$f["name"],
                "war_score"=>(int)($s["war_score"]??0),
                "campaign_wins"=>(int)($s["campaign_wins"]??0),"campaign_losses"=>(int)($s["campaign_losses"]??0)];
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

    // --- Player grudges: an AI faction remembers who hurt it. ---
    /**
     * Raise (or lower, with a negative $amount) this AI faction's grudge
     * against a player faction. $playerFactionId is a real player-faction id,
     * or "player:<uuid>" when the attacker has no faction. Score is clamped
     * 0-100; 60+ is raid territory (see FactionCampaignService).
     */
    public function addGrudge(string $factionId,string $playerFactionId,int $amount) : void{
        if($factionId==="" || $playerFactionId===""){return;}
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return;}
        $grudges=is_array($data["grudges"]??null)?$data["grudges"]:[];
        $current=(int)($grudges[$playerFactionId]["score"]??0);
        $score=max(0,min(100,$current+$amount));
        if($score<=0){unset($grudges[$playerFactionId]);}
        else{$grudges[$playerFactionId]=["score"=>$score,"updated"=>time()];}
        $data["grudges"]=$grudges;
        unset($data);
        $this->save();
    }

    public function getGrudge(string $factionId,string $playerFactionId) : int{
        return (int)($this->state["factions"][$factionId]["grudges"][$playerFactionId]["score"]??0);
    }

    /** All grudges for one AI faction: player-faction id => ["score"=>int,"updated"=>int]. */
    public function getGrudges(string $factionId) : array{
        $grudges=$this->state["factions"][$factionId]["grudges"]??[];
        return is_array($grudges)?$grudges:[];
    }

    /** The player faction this AI faction hates most (null below $minScore). */
    public function getTopGrudge(string $factionId,int $minScore=1) : ?array{
        $best=null;$bestScore=$minScore-1;
        foreach($this->getGrudges($factionId) as $target=>$grudge){
            $score=(int)($grudge["score"]??0);
            if($score>$bestScore){$bestScore=$score;$best=(string)$target;}
        }
        return $best===null?null:["target"=>$best,"score"=>$bestScore];
    }

    /** Grudges cool off: -1 point per faction every 10 minutes, down to 0. */
    private function decayGrudges(int $now) : void{
        $changed=false;
        foreach($this->state["factions"] as $id=>&$data){
            if(!is_array($data["grudges"]??null) || $data["grudges"]===[]){continue;}
            if($now-(int)($data["last_grudge_decay"]??0)<600){continue;}
            $data["last_grudge_decay"]=$now;
            foreach($data["grudges"] as $target=>$grudge){
                $score=max(0,(int)($grudge["score"]??0)-1);
                if($score<=0){unset($data["grudges"][$target]);}
                else{$data["grudges"][$target]["score"]=$score;}
            }
            $changed=true;
        }
        unset($data);
        if($changed){$this->save();}
    }

    // --- Long-term fight memory (the brain's learning). ---
    /**
     * Record a fight outcome vs $opponentKey (player-faction id or
     * "player:<uuid>"). Memory persists across restarts for days: the brain
     * weighs recent losses heavily and old ones barely at all.
     */
    public function recordFightOutcome(string $factionId,string $opponentKey,bool $won) : void{
        if($factionId==="" || $opponentKey===""){return;}
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return;}
        $memory=is_array($data["memory"]??null)?$data["memory"]:[];
        $data["memory"]=AiFactionBrain::adaptAfterFight($memory,$opponentKey,$won,time());
        $data["strategy"][$opponentKey]=AiDiplomacyEngine::strategyAdjustment($data["memory"][$opponentKey]??[],AiFactionPersonality::traits($factionId),time());
        unset($data);
        $this->save();
    }

    /** Long-term fight memory for one AI faction (opponent key => record). */
    public function getFactionMemory(string $factionId) : array{
        $memory=$this->state["factions"][$factionId]["memory"]??[];
        return is_array($memory)?$memory:[];
    }

    public function getResourceLedger() : AiResourceLedger{ return $this->resourceLedger; }

    // --- Economy: the director stockpile is the AI factions' bank. ---
    /** Current stockpile for one faction (what the brain spends on gear). */
    public function getStockpile(string $factionId) : array{
        $data=$this->state["factions"][$factionId]??[];
        return [
            "wood"=>(int)($data["wood"]??0),"stone"=>(int)($data["stone"]??0),
            "iron"=>(int)($data["iron"]??0),
        ];
    }

    /**
     * Spend stockpile resources; false (spending nothing) when
     * unaffordable. Every debit is ledger-recorded with actor/reason
     * (Stage B provenance) so balances reconcile after any spend.
     */
    public function spendResources(string $factionId,array $costs,string $actor="faction",string $reason="spend",string $kind="consumption",string $location="base",?int $now=null) : bool{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return false;}
        foreach($costs as $resource=>$amount){
            if((int)($data[$resource]??0)<(int)$amount){unset($data);return false;}
        }
        foreach($costs as $resource=>$amount){
            $amount=(int)$amount; if($amount<=0){continue;}
            $before=(int)($data[$resource]??0);
            $data[$resource]=$before-$amount;
            $this->resourceLedger->record($factionId,(string)$resource,-$amount,$before,$before-$amount,$kind,$actor,$location,$reason,[],$now);
        }
        unset($data);
        $this->save();
        return true;
    }

    /** Credit stockpile resources back (refund), ledger-recorded. Caps apply; actual delta recorded. */
    public function creditResources(string $factionId,array $amounts,string $actor="faction",string $reason="refund",string $kind="transfer",string $location="base",?int $now=null) : void{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return;}
        foreach($amounts as $resource=>$amount){
            $amount=(int)$amount; if($amount<=0){continue;}
            $before=(int)($data[$resource]??0);
            $cap=AiResourceLedger::CAPS[$resource]??PHP_INT_MAX;
            $after=min($cap,$before+$amount);
            if($after<=$before){continue;}
            $data[$resource]=$after;
            $this->resourceLedger->record($factionId,(string)$resource,$after-$before,$before,$after,$kind,$actor,$location,$reason,[],$now);
        }
        unset($data);
        $this->save();
    }

    // --- Faction level / XP: wars won, events contested, outposts held. ---
    /** Award XP; level-ups need level*100 XP, cap level 10. Returns the new level. */
    public function addFactionXp(string $factionId,int $amount,string $reason="") : int{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return 1;}
        $level=max(1,min(10,(int)($data["level"]??1)));
        $xp=max(0,(int)($data["xp"]??0))+$amount;
        while($level<10 && $xp>=$level*100){$xp-=$level*100;++$level;}
        $data["level"]=$level;$data["xp"]=$xp;
        unset($data);
        $this->save();
        if($reason!==""){
            $this->plugin->getHistory()->record("ai_faction_xp",$factionId,$factionId,$factionId,
                $factionId." gained ".$amount." faction XP (".$reason."); now level ".$level,2);
        }
        return $level;
    }

    public function getFactionLevel(string $factionId) : int{
        return max(1,min(10,(int)($this->state["factions"][$factionId]["level"]??1)));
    }

    /**
     * Member-skill bonus from faction level: +0.02 per level above 1, capped
     * at +0.18. The campaign service adds it to member skill when computing
     * gear progression, so a levelled faction visibly crafts faster.
     */
    public function getSkillBonus(string $factionId) : float{
        return min(0.18,($this->getFactionLevel($factionId)-1)*0.02);
    }

    // --- AI raids on player factions (staging; see FactionCampaignService). ---
    /**
     * Stage a raid: this AI faction will send a raiding party after the
     * player faction $playerFactionId. The campaign service does the actual
     * marching/fighting; the director only records the intent so it survives
     * a restart and so only one raid is staged per faction at a time.
     */
    public function stagePlayerRaid(string $factionId,string $playerFactionId) : bool{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data) || $playerFactionId==="" || (string)($data["player_raid_target"]??"")!==""){unset($data);return false;}
        $data["player_raid_target"]=$playerFactionId;
        $data["player_raid_started"]=time();
        $data["campaign_target"]=$playerFactionId;
        $data["campaign_phase"]="raiding_player";
        unset($data);
        $this->save();
        return true;
    }

    public function getPlayerRaidTarget(string $factionId) : string{
        return (string)($this->state["factions"][$factionId]["player_raid_target"]??"");
    }

    /** Clear a staged/finished player raid (campaign service calls this). */
    public function clearPlayerRaid(string $factionId) : void{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data)){unset($data);return;}
        $data["player_raid_target"]="";$data["player_raid_started"]=0;
        if((string)($data["campaign_phase"]??"")==="raiding_player"){$data["campaign_phase"]="idle";}
        unset($data);
        $this->save();
    }

    /**
     * Throttled faction chat: at most one line per faction per 60 seconds.
     * War declarations bypass the throttle (they are rare and must be seen).
     */
    public function announceAiChat(string $factionId,string $displayName,string $event,string $targetName="",string $eventName="",bool $force=false) : bool{
        $now=time();
        $last=(int)($this->state["factions"][$factionId]["last_chat"]??0);
        if(!$force && !AiFactionChat::canAnnounce($last,$now)){return false;}
        $line=AiFactionChat::pickLineFor($factionId,$displayName,$event,$targetName,$eventName,(int)floor($now/60));
        if($line===""){return false;}
        $this->state["factions"][$factionId]["last_chat"]=$now;
        $this->plugin->getServer()->broadcastMessage($line);
        $this->save();
        return true;
    }

    public function getAiStatus():array{
        $status=$this->aiGateway->getStatus();
        $status["relations"]=count($this->state["relations"]);
        $status["active_wars"]=count($this->state["active_wars"]);
        $status["alliances"]=0;$status["rivalries"]=0;
        $status["grudges"]=0;$status["average_level"]=0.0;
        $levelTotal=0;$levelCount=0;
        foreach($this->state["factions"] as $factionState){
            $status["grudges"]+=count(is_array($factionState["grudges"]??null)?$factionState["grudges"]:[]);
            $levelTotal+=max(1,min(10,(int)($factionState["level"]??1)));++$levelCount;
        }
        if($levelCount>0){$status["average_level"]=round($levelTotal/$levelCount,2);}
        foreach($this->state["relations"] as $relation){
            if(($relation["type"]??"")==="ally"){++$status["alliances"];}
            elseif(($relation["type"]??"")==="rival"){++$status["rivalries"];}
        }
        return $status;
    }

    public function getSkirmishPair(array $factions):?array{
        $rivals=[];$fallback=[];
        foreach($factions as $i=>$a){foreach($factions as $j=>$b){
            if($j<=$i||$this->getRelation((string)$a["id"],(string)$b["id"])==="ally" || $this->getRelation((string)$a["id"],(string)$b["id"])==="truce"){continue;}
            $pair=[$i,$j];
            if($this->getRelation((string)$a["id"],(string)$b["id"])==="rival"){$rivals[]=$pair;}else{$fallback[]=$pair;}
        }}
        $pool=$rivals!==[]?$rivals:$fallback;
        return $pool===[]?null:$pool[array_rand($pool)];
    }

    /**
     * Outpost floor Y, taken from the campaign Warzone once its map is built.
     * Returns null while the map is not ready, so callers defer expansion
     * instead of building at the uninitialised default floorY (4).
     */
    private function getOutpostFloorY() : ?int{
        $campaign=$this->plugin->getFactionCampaign();
        if(!$campaign->isReady()){return null;}
        return $campaign->getFloorY();
    }

    private function expandAndBuild(array $factions) : void{
        $floorY=$this->getOutpostFloorY();
        if($floorY===null){return;}
        $world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        foreach($factions as $faction){
            $id=(string)$faction["id"];$data=&$this->state["factions"][$id];
            // Building is staggered per faction and only from genuine
            // surplus above the defence/equipment reserve.
            if(!$this->plugin->getAiSchedule()->claim($id,"build",time())){unset($data);continue;}
            if((int)$data["expansion"]>=3 || (int)$data["stone"]<48 || (int)$data["wood"]<24 || (int)$data["iron"]<8){unset($data);continue;}
            $step=(int)$data["expansion"]+1;
            $used=[];
            foreach(($data["outpost_offsets"]??[]) as $offset){if(is_array($offset)&&count($offset)===2){$used[(int)$offset[0].":".(int)$offset[1]]=true;}}
            // Outpost direction uses BELIEVED target location only.
            $targetDx=0;$targetDz=0;
            $scoutTargetId=(string)($data["scout_target"]??"");
            if($scoutTargetId!==""){
                $k=$this->plugin->getAiIntel()->knowledge($id,$scoutTargetId,time());
                if($k["base_x"]!==null&&$k["base_z"]!==null){
                    $targetDx=(int)$k["base_x"]-(int)$faction["base_x"];
                    $targetDz=(int)$k["base_z"]-(int)$faction["base_z"];
                }
            }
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
                    $built=$world->getBlockAt($centreX,$floorY+1,$centreZ)->getName()===VanillaBlocks::IRON()->getName();
                    if(!$built){$this->plugin->getFactionTerritory()->releaseAiClaim($world->getFolderName(),$x,$z,$id);continue;}
                }
                $chosen=[$dx,$dz];
                break;
            }
            if($chosen===null){unset($data);continue;}
            unset($data);
            if(!$this->spendResources($id,["stone"=>48,"wood"=>24,"iron"=>8],"builders","outpost_construction","consumption","outpost")){
                $this->plugin->getFactionTerritory()->releaseAiClaim($world->getFolderName(),(int)$faction["base_x"]+$chosen[0],(int)$faction["base_z"]+$chosen[1],$id);
                continue;
            }
            $data=&$this->state["factions"][$id];
            $data["outpost_offsets"][$step]=$chosen;
            $data["expansion"]=$step;$data["buildings"]++;
            $this->plugin->getHistory()->record("ai_construction",$id,$id,"",
                $faction["name"]." expanded to a strategic outpost at offset ".$chosen[0].", ".$chosen[1]." and started watchtower ".$step,3);
            $this->announceAiChat($id,(string)$faction["name"],"expansion");
            unset($data);
        }
    }

    private function buildWatchtower(World $world,int $claimX,int $claimZ) : bool{
        $floorY=$this->getOutpostFloorY();
        if($floorY===null){return false;}
        $x=(($claimX>>4)<<4)+8;$z=(($claimZ>>4)<<4)+8;$y=$floorY;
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
    public function minePhysicalNode(string $factionId,int $expansionStep,int $nodeIndex,string $actor="visible_worker") : bool{
        $data=&$this->state["factions"][$factionId];
        if(!is_array($data) || $expansionStep<1 || $expansionStep>min(3,(int)($data["expansion"]??0))){unset($data);return false;}
        $nodes=[
            [3,3,"Stone","stone",2],
            [4,3,"Iron Ore","iron",1],
            [3,4,"Stone","stone",2],
            [4,4,"Stone","stone",2],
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
        $floorY=$this->getOutpostFloorY();
        if($floorY===null){unset($data);return false;}
        $block=$world->getBlockAt($centreX+$ox,$floorY,$centreZ+$oz);
        if($block->getName()!==$name){unset($data);return false;}
        $world->setBlockAt($centreX+$ox,$floorY,$centreZ+$oz,VanillaBlocks::AIR());
        $before=(int)$data[$resource];
        $after=min(AiResourceLedger::CAPS[$resource],$before+$amount);
        $data[$resource]=$after;
        if($after>$before){
            $this->resourceLedger->record($factionId,$resource,$after-$before,$before,$after,"physical",$actor,
                "outpost_node_".$nodeIndex,"physical_gather:".$name,["tool_wear"=>1]);
        }
        unset($data);
        $this->save();
        return true;
    }

    /** Regenerate depleted physical nodes on a five-minute cycle; workers must mine them. */
    private function regeneratePhysicalNodes() : void{
        $floorY=$this->getOutpostFloorY();
        if($floorY===null){return;}
        $now=time();$world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        foreach($factions as $faction){
            $id=(string)$faction["id"];$data=&$this->state["factions"][$id];
            if((int)($data["expansion"]??0)<1 || $now-(int)($data["node_regen"]??0)<300){unset($data);continue;}
            $offsets=[[16,0],[0,16],[-16,0]];
            $nodes=[[3,3,VanillaBlocks::STONE()],[4,3,VanillaBlocks::IRON_ORE()],[3,4,VanillaBlocks::STONE()],[4,4,VanillaBlocks::STONE()],[5,3,VanillaBlocks::OAK_LOG()],[6,3,VanillaBlocks::OAK_LOG()],[5,4,VanillaBlocks::STONE()],[6,4,VanillaBlocks::STONE()]];
            for($step=0;$step<min(3,(int)$data["expansion"]);$step++){
                $stepNumber=$step+1;[$dx,$dz]=$data["outpost_offsets"][$stepNumber]??$offsets[$step];$claimX=(int)$faction["base_x"]+$dx;$claimZ=(int)$faction["base_z"]+$dz;
                $centreX=(($claimX>>4)<<4)+8;$centreZ=(($claimZ>>4)<<4)+8;
                foreach($nodes as [$ox,$oz,$block]){
                    if($world->getBlockAt($centreX+$ox,$floorY,$centreZ+$oz)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$world->setBlockAt($centreX+$ox,$floorY,$centreZ+$oz,$block);}
                }
            }
            $data["node_regen"]=$now;unset($data);
        }
    }


    /** Assign war roles + prep plan for both sides when a war starts (2.3). */
    private function assignWarRolesAndPrep(array $a,array $b) : void{
        foreach([[$a,$b],[$b,$a]] as [$self,$foe]){
            $id=(string)$self["id"]; $traits=AiFactionPersonality::traits($id);
            $physical=$this->plugin->getAiPhysical();
            $members=$physical!==null?$physical->effectiveRoster($id,$self["members"]):$self["members"];
            $this->state["factions"][$id]["war_roles"]=AiWarfareEngine::assignWarRoles($members,$traits);
            $tier=0.0; foreach($members as $m){$tier+=(float)($m["gear_tier"]??0);}
            $allies=0; foreach($this->plugin->getFactionCampaign()->getFactions() as $f){
                if((string)$f["id"]!==$id && $this->getRelation($id,(string)$f["id"])==="ally"){$allies++;}
            }
            $prep=AiWarfareEngine::warPrepPlan([
                "members"=>count($members),"avg_gear_tier"=>count($members)>0?$tier/count($members):0,
                "vault"=>(int)($self["vault"]??0),"stockpile_total"=>array_sum($this->getStockpile($id)),
                "wall_damage"=>$physical!==null?$physical->wallDamage($id):0,
                "scouted"=>(string)($this->state["factions"][$id]["scout_target"]??"")===(string)$foe["id"],
                "known_weakness"=>(string)($this->state["factions"][$id]["known_weakness"]??""),
                "allies"=>$allies,"potions"=>(int)($this->state["factions"][$id]["potions"]??0),
                // Believed foe strength only; unknown -> ratio 1.0 with
                // scouted=false so prep demands scouting first.
                "strength_ratio"=>(function()use($self,$foe,$id){
                    $est=$this->plugin->getAiIntel()->estimateStrength($id,(string)$foe["id"],time());
                    if($est===null||$est["strength"]<=0){return 1.0;}
                    return (count($self["members"])*10+(int)($self["power"]??0))/$est["strength"];
                })(),
            ],$traits);
            $this->state["factions"][$id]["war_prep"]=$prep;
            $this->plugin->getHistory()->record("ai_war_prep",$id,(string)$foe["id"],$id,
                $self["name"]." war prep vs ".$foe["name"].": ".$prep["explanation"],3);
        }
    }

    /**
     * Memory-driven retaliation (2.3): retaliationDrive vs the top
     * grudge subject drives a funded bounty, a real mercenary hire
     * (vault debited first) or raid staging. Throttled per faction.
     */
    private function retaliationTick(array $factions,int $now) : void{
        $graph=$this->plugin->getSocialGraph(); if($graph===null){return;}
        $campaign=$this->plugin->getFactionCampaign();
        foreach($factions as $faction){
            $id=(string)$faction["id"];
            if(!$this->plugin->getAiSchedule()->claim($id,"retaliation",$now)){continue;}
            $top=$this->getTopGrudge($id,20); if($top===null){continue;}
            $subject=(string)($top["target"]??$top["faction"]??""); if($subject===""){continue;}
            $traits=AiFactionPersonality::traits($id);
            $drive=$graph->retaliationDrive($id,$subject,(float)($traits["revenge_tendency"]??0.5),$now);
            if($drive<25){$drive=max($drive,min(100.0,(int)$top["score"]));}
            $vault=$campaign->factionVault($id);
            $plan=AiWarfareEngine::retaliationPlan($drive,$vault,$traits);
            if($plan["action"]==="none"){continue;}
            $this->state["factions"][$id]["last_retaliation"]=$now;
            if($plan["action"]==="bounty" && $plan["budget"]>0){
                if($campaign->adjustFactionVault($id,-$plan["budget"])){
                    $this->plugin->getHistory()->placeBounty($subject,$id,$plan["budget"],"retaliation: ".$plan["explanation"]);
                    $this->plugin->getHistory()->record("ai_retaliation_bounty",$id,$subject,$id,
                        $faction["name"]." placed a $".$plan["budget"]." bounty on ".$subject." — ".$plan["explanation"],5);
                }
            }elseif($plan["action"]==="hire_mercenaries"){
                $mercs=$this->plugin->getMercenaries();
                $cost=$mercs!==null?MercenaryService::totalCost("grunt",1):null;
                if($mercs!==null && $cost!==null && $cost<=$plan["budget"] && AiFactionPersonality::canAffordDiscretionary($id,$vault,$cost,0.25) && $campaign->adjustFactionVault($id,-$cost)){
                    $cid=$mercs->hire($id,"grunt",1,$id,$now);
                    if($cid>0){
                        $this->plugin->getHistory()->record("ai_retaliation_mercenary",$id,$subject,$id,
                            $faction["name"]." hired a mercenary against ".$subject." for $".$cost." — ".$plan["explanation"],5);
                    }else{$campaign->adjustFactionVault($id,$cost);}
                }
            }elseif($plan["action"]==="raid"){
                if($this->stagePlayerRaid($id,$subject)){
                    $this->plugin->getHistory()->record("ai_retaliation_raid",$id,$subject,$id,
                        $faction["name"]." staged a retaliation raid on ".$subject." — ".$plan["explanation"],5);
                }
            }
        }
    }


    /**
     * AI cannon crew during an active war (2.3): the attacker's
     * engineers build/load/fire real TNT at the defender base once a
     * minute, stockpile cost debited per shot, Raid Status applies.
     */
    private function warCannonTick(array $factions,int $now) : void{
        if($this->state["active_wars"]===[]){return;}
        $floorY=$this->getOutpostFloorY(); if($floorY===null){return;}
        $byId=[]; foreach($factions as $f){$byId[(string)$f["id"]]=$f;}
        $world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");
        foreach($this->state["active_wars"] as $war){
            $attackerId=(string)$war["a"]; $defenderId=(string)$war["b"];
            if(!isset($byId[$attackerId],$byId[$defenderId])){continue;}
            if($now-(int)($this->state["factions"][$attackerId]["last_cannon"]??0)<60){continue;}
            $roles=(array)($this->state["factions"][$attackerId]["war_roles"]??[]);
            if(!in_array("engineer",$roles,true)){continue;}
            if(!$this->spendResources($attackerId,CannoningService::AI_CANNON_COST,"cannon_crew","cannon_shot","consumption","war_front",$now)){continue;}
            $a=$byId[$attackerId]; $b=$byId[$defenderId];
            // Cannon staged 24 blocks short of the defender base centre.
            $dx=(int)$b["base_x"]-(int)$a["base_x"]; $dz=(int)$b["base_z"]-(int)$a["base_z"];
            $dist=max(1.0,hypot($dx,$dz));
            $from=new Position((int)$b["base_x"]-$dx/$dist*24,$floorY+2,(int)$b["base_z"]-$dz/$dist*24,$world);
            $target=new Position((int)$b["base_x"],$floorY+2,(int)$b["base_z"],$world);
            $shots=$this->plugin->getCannoning()->fireAiCannon($attackerId,"vanilla",$from,$target);
            if($shots>0){
                $this->state["factions"][$attackerId]["last_cannon"]=$now;
                $this->state["factions"][$attackerId]["cannon_shots"]=(int)($this->state["factions"][$attackerId]["cannon_shots"]??0)+$shots;
                $physical=$this->plugin->getAiPhysical();
                if($physical!==null){$physical->damageWall($defenderId,2);}
                $this->plugin->getHistory()->record("ai_cannon_fire",$attackerId,$defenderId,$attackerId,
                    $a["name"]." cannon crew fired on ".$b["name"]." (stockpile cost paid, Raid Status live)",5);
            }else{
                $this->creditResources($attackerId,CannoningService::AI_CANNON_COST,"cannon_crew","cannon_shot_refund","transfer","war_front",$now);
            }
        }
    }


    /**
     * Engineering (2.3): inspect base, pick project by vulnerability +
     * personality + wealth, execute via AiPhysicalService upgrades /
     * repair with real stockpile consumption. Deferred when unaffordable.
     */
    private function engineeringTick(array $factions,int $now) : void{
        $physical=$this->plugin->getAiPhysical(); if($physical===null){return;}
        foreach($factions as $faction){
            $id=(string)$faction["id"];
            if(!$this->plugin->getAiSchedule()->claim($id,"engineering",$now)){continue;}
            $this->state["factions"][$id]["last_engineering"]=$now;
            $plan=AiEngineeringEngine::nextProject([
                "wall_damage"=>$physical->wallDamage($id),"wall_rings"=>$physical->wallRings($id),
                "reverse_layer"=>$physical->upgradeLevel($id,"reinforced_walls")>=2,
                "choke_point"=>!empty($this->state["factions"][$id]["choke_point"]),
                "escape_route"=>!empty($this->state["factions"][$id]["escape_route"]),
                "sentries"=>$physical->derpDefendersWanted($id),"vault"=>(int)($faction["vault"]??0),
            ],AiFactionPersonality::traits($id),$this->getStockpile($id));
            $this->state["factions"][$id]["engineering_plan"]=$plan;
            if($plan["project"]==="defer"){continue;}
            if($plan["upgrade"]!==null){
                // upgradeBase validates against the real stockpile copy;
                // director debit below is the authoritative single spend.
                $res=$physical->upgradeBase($id,$plan["upgrade"],$this->getStockpile($id),$now);
                if(!($res["ok"]??false)){continue;}
                if(!$this->spendResources($id,$plan["cost"],"engineers","engineering:".$plan["project"],"consumption","base",$now)){continue;}
            }elseif(!$this->spendResources($id,$plan["cost"],"engineers","engineering:".$plan["project"],"consumption","base",$now)){continue;}elseif($plan["project"]==="choke_point"){$this->state["factions"][$id]["choke_point"]=true;}
            elseif($plan["project"]==="escape_route"){$this->state["factions"][$id]["escape_route"]=true;}
            elseif($plan["project"]==="repair_walls"){$physical->damageWall($id,-10);}
            $this->plugin->getHistory()->record("ai_engineering",$id,$id,$id,
                $faction["name"]." engineers: ".$plan["explanation"],3);
        }
    }

    /**
     * Espionage (2.3): suspicious/aggressive factions hire scout spies
     * against their scout target (vault debited), consume reliability-
     * weighted intel into known_weakness for war prep; targets with
     * active infiltrators may sweep + feed false intel.
     */
    private function espionageTick(array $factions,int $now) : void{
        $spies=$this->plugin->getSpies(); if($spies===null){return;}
        $campaign=$this->plugin->getFactionCampaign();
        $byId=[]; foreach($factions as $f){$byId[(string)$f["id"]]=$f;}
        foreach($factions as $faction){
            $id=(string)$faction["id"]; $traits=AiFactionPersonality::traits($id);
            if(!$this->plugin->getAiSchedule()->claim($id,"espionage",$now)){continue;}
            $this->state["factions"][$id]["last_espionage"]=$now;
            // Counterintel: if infiltrated and suspicious, sweep + plant.
            if($spies->activeAgainst($id)!==[] && (float)($traits["suspicion"]??0.5)>0.55){
                $cost=SpyService::COUNTER_INTEL_COST;
                if($campaign->adjustFactionVault($id,-$cost)){
                    $result=$spies->counterIntelSweep($id,random_int(0,9999)/10000,$now);
                    $spies->feedFalseIntel($id,(int)(count($faction["members"])*16),"thin north wall (planted)",86400,$now);
                    $this->plugin->getHistory()->record("ai_counterintel",$id,$id,$id,
                        $faction["name"]." counter-intelligence sweep: ".$result."; false intel planted",4);
                }
                continue;
            }
            $targetId=(string)($this->state["factions"][$id]["scout_target"]??"");
            if($targetId===""||!isset($byId[$targetId])){continue;}
            if((float)($traits["suspicion"]??0.5)<0.45 && (float)($traits["aggression"]??0.5)<0.6){continue;}
            $existing=$spies->activeFor($id);
            $contract=null;
            foreach($existing as $c){if((string)$c["target"]===$targetId){$contract=$c;break;}}
            if($contract===null){
                $cost=SpyService::costFor(SpyService::KIND_SCOUT)??25000;
                if(!AiFactionPersonality::canAffordDiscretionary($id,$campaign->factionVault($id),$cost,0.20)){continue;}
                if(!$campaign->adjustFactionVault($id,-$cost)){continue;}
                $cid=$spies->startContract($id,$targetId,SpyService::KIND_SCOUT,$now);
                if($cid<=0){$campaign->adjustFactionVault($id,$cost);continue;}
                $this->plugin->getHistory()->record("ai_spy_hired",$id,$targetId,$id,
                    $faction["name"]." hired a spy against ".$byId[$targetId]["name"]." for $".$cost,4);
                continue;
            }
            $target=$byId[$targetId];
            // Spy gathering action: truth enters ONLY through the
            // contract, depth-gated and reliability-noised by
            // SpyService. Weakness is observed defence state, not a
            // hardcoded string.
            $physical=$this->plugin->getAiPhysical();
            $wallDamage=$physical!==null?$physical->wallDamage($targetId):0;
            $wallRings=$physical!==null?$physical->wallRings($targetId):0;
            $weakness=$wallDamage>=10?"damaged walls":($wallRings<=1?"thin outer wall":($physical!==null&&$physical->upgradeLevel($targetId,"reinforced_walls")<2?"no reverse layer":""));
            $report=$spies->intelWithReliability((int)$contract["id"],[
                "strength"=>count($target["members"])*10+(int)($target["power"]??0),
                "stockpile"=>$this->getStockpile($targetId),
                "war_score"=>(int)($this->state["factions"][$targetId]["war_score"]??0),
                "goal"=>(string)($this->state["factions"][$targetId]["goal"]??""),
                "known_weakness"=>$weakness,
            ],random_int(-100,100)/100);
            if($report!==null){
                // Record believed intel (planted false intel is believed
                // too — that is the point of counterintelligence).
                $fields=["strength_est"=>(int)$report["strength"]];
                if(($report["known_weakness"]??"")!==""){$fields["weakness"]=(string)$report["known_weakness"];}
                if(isset($report["stockpile"])){$fields["stockpile_est"]=$report["stockpile"];}
                if(isset($report["goal"])&&$report["goal"]!==""){$fields["goal"]=(string)$report["goal"];}
                $this->plugin->getAiIntel()->recordReport($id,$targetId,$fields,"spy",
                    0.85*(float)($report["trust_weight"]??0.5),$now,"spy contract ".(int)$contract["id"]);
            }
            if($report!==null && SpyService::shouldActOnIntel($report,(float)($traits["caution"]??0.5))){
                $this->state["factions"][$id]["known_weakness"]=(string)($report["known_weakness"]??"");
                $this->state["factions"][$id]["scout_strength"]=(int)$report["strength"];
                $this->plugin->getHistory()->record("ai_spy_intel",$id,$targetId,$id,
                    $faction["name"]." spy intel on ".$target["name"].": strength ".$report["strength"].
                    ", weakness ".($report["known_weakness"]?:'unknown')." (reliability ".$report["reliability"].")",3);
            }
        }
    }

    private function startWarIfReady(array $factions,int $now) : void{
        if($this->state["active_wars"]!==[]){return;}
        $candidates=[];
        foreach($factions as $index=>$faction){
            $data=$this->state["factions"][(string)$faction["id"]];
            if($now-(int)$data["last_war"]<1800 || (string)$data["scout_target"]===""){continue;}
            $personality=AiFactionPersonality::forFaction((string)$faction["id"]);
            $targetId=(string)$data["scout_target"];
            foreach($factions as $targetIndex=>$target){
                if((string)$target["id"]!==$targetId || $targetIndex===$index){continue;}
                $relation=$this->getRelation((string)$faction["id"],$targetId);
                if($relation==="ally" || $relation==="truce"){continue;}
                // Own strength is self-knowledge; defender strength is
                // BELIEVED intel only (Stage A). No intel -> no war:
                // factions do not declare on factions they cannot assess.
                // Low confidence inflates assumed defender strength for
                // cautious personalities (deciding under uncertainty).
                $est=$this->plugin->getAiIntel()->estimateStrength((string)$faction["id"],$targetId,$now);
                if($est===null){continue;}
                $traits=AiFactionPersonality::traits((string)$faction["id"]);
                $uncertainty=1.0+(1.0-$est["confidence"])*(0.25+0.75*(float)($traits["caution"]??0.5));
                $attackerStrength=count($faction["members"])*10+(int)($faction["power"]??0)+min(50,(int)$data["iron"])*2;
                $defenderStrength=max(1.0,$est["strength"]*$uncertainty);
                $ratio=$attackerStrength/$defenderStrength;
                // Personality sets the war window: aggressives fight up or
                // down, traders need a clear advantage, defensives need odds.
                if($ratio>=(float)$personality["war_min"] && $ratio<=(float)$personality["war_max"]){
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
        $this->assignWarRolesAndPrep($a,$b);
        $this->plugin->getHistory()->record("ai_war_declared",(string)$a["id"],(string)$b["id"],(string)$a["id"],
            $a["name"]." declared an autonomous war on ".$b["name"]." after scouting their defences",7);
        // War declarations are rare and must be seen: forced past the chat throttle.
        $this->announceAiChat((string)$a["id"],(string)$a["name"],"war_declared",(string)$b["name"],"",true);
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
        $this->assignWarRolesAndPrep($attacker,$defender);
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

    public function resolveWar(string $winnerId,string $loserId,array $telemetry=[]) : void{
        foreach($this->state["active_wars"] as $key=>$war){
            if(!in_array($winnerId,[$war["a"],$war["b"]],true) || !in_array($loserId,[$war["a"],$war["b"]],true)){continue;}
            $this->state["factions"][$winnerId]["war_score"]+=3;
            $this->state["factions"][$loserId]["war_score"]=max(0,(int)$this->state["factions"][$loserId]["war_score"]-1);
            // Loyalty moves with the result: winners gain faith, losers
            // lose it (a losing streak can end in desertion — see tick()).
            $physical = $this->plugin->getAiPhysical();
            if($physical !== null){ $physical->adjustLoyalty($winnerId, 5); $physical->adjustLoyalty($loserId, -10); }
            // Defensive and trader losers sue for peace instead of nursing a
            // rivalry: a one-hour truce neither side may break with a new war.
            $loserPersonality=AiFactionPersonality::archetype($loserId);
            if(AiFactionPersonality::offersTruceOnLoss($loserPersonality)){
                $this->setRelation($winnerId,$loserId,"truce","post-war truce offered by the losing faction");
            }else{
                $this->setRelation($winnerId,$loserId,"rival","post-war rivalry");
            }
            $this->state["factions"][$winnerId]["campaign_wins"]=(int)($this->state["factions"][$winnerId]["campaign_wins"]??0)+1;
            $this->state["factions"][$loserId]["campaign_losses"]=(int)($this->state["factions"][$loserId]["campaign_losses"]??0)+1;
            // Peace terms applied for real (2.3): reparations move from
            // loser vault to winner vault, capped at what loser holds;
            // failed-raid/war analysis recorded for the loser to learn.
            $campaign=$this->plugin->getFactionCampaign();
            $terms=AiDiplomacyEngine::peaceTerms(AiFactionPersonality::traits($winnerId),
                20000+((int)($war["score_a"]??0)+(int)($war["score_b"]??0))*2000,$campaign->factionVault($loserId));
            $reparations=min((int)$terms["reparations"],$campaign->factionVault($loserId));
            if($reparations>0 && $campaign->adjustFactionVault($loserId,-$reparations)){
                $campaign->adjustFactionVault($winnerId,$reparations);
                $this->plugin->getHistory()->record("ai_peace_terms",$winnerId,$loserId,$winnerId,
                    $loserId." paid $".$reparations." reparations to ".$winnerId." — ".$terms["explanation"],5);
            }
            // Evidence-based learning (Stage A): analysis from real
            // battle telemetry only. Missing telemetry fields stay
            // unknown and produce no cause. Both sides learn; lessons
            // persist and steer future strategy vs this opponent.
            foreach([[$winnerId,$loserId,true],[$loserId,$winnerId,false]] as [$fid,$opp,$won]){
                $t=is_array($telemetry[$fid]??null)?$telemetry[$fid]:[];
                $ownStrength=null;
                $est=$this->plugin->getAiIntel()->estimateStrength($fid,$opp,time());
                if($est!==null&&$est["strength"]>0){
                    foreach($this->plugin->getFactionCampaign()->getFactions() as $f){
                        if((string)$f["id"]===$fid){$ownStrength=count($f["members"])*10+(int)($f["power"]??0);break;}
                    }
                    if($ownStrength!==null){$t["strength_ratio"]=round($ownStrength/$est["strength"],3);}
                }
                $t["scouted"]=$this->plugin->getAiIntel()->knows($fid,$opp,time());
                $t["reparations"]=$fid===$loserId?$reparations:-$reparations;
                $analysis=AiWarfareEngine::analyzeBattleTelemetry($t,$won,AiFactionPersonality::traits($fid));
                $this->state["factions"][$fid]["last_war_telemetry"]=$t;
                $this->state["factions"][$fid]["last_war_analysis"]=$analysis;
                $this->state["factions"][$fid]["war_lessons"][$opp]=$analysis["adjustments"];
                // Witnessed intel: both sides legitimately observed the
                // enemy they just fought (gear/numbers as fielded).
                if(isset($t["enemy_avg_gear_tier"])){
                    $this->plugin->getAiIntel()->recordReport($fid,$opp,
                        ["gear_tier_est"=>(float)$t["enemy_avg_gear_tier"]],
                        "witnessed",0.9,time(),"observed in battle");
                }
            }
            $this->state["factions"][$winnerId]["campaign_phase"]="victory";
            $this->state["factions"][$loserId]["campaign_phase"]="rebuilding";
            unset($this->state["active_wars"][$key]);
            $this->plugin->getHistory()->record("ai_war_result",$winnerId,$loserId,$winnerId,
                $winnerId." won its autonomous campaign against ".$loserId,6);
            $winnerName=$winnerId;$loserName=$loserId;
            foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
                if((string)$faction["id"]===$winnerId){$winnerName=(string)$faction["name"];}
                if((string)$faction["id"]===$loserId){$loserName=(string)$faction["name"];}
            }
            // Wars level factions up: the winner learns the most.
            $this->addFactionXp($winnerId,120,"war won vs ".$loserId);
            $this->addFactionXp($loserId,20,"war lost vs ".$winnerId);
            $this->announceAiChat($winnerId,$winnerName,"war_won",$loserName,"",true);
            if($this->getRelation($winnerId,$loserId)==="truce"){
                $this->announceAiChat($loserId,$loserName,"truce",$winnerName);
            }else{
                $this->announceAiChat($loserId,$loserName,"war_lost",$winnerName);
            }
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
        $this->addFactionXp((string)$war["a"],30,"war draw vs ".(string)$war["b"]);
        $this->addFactionXp((string)$war["b"],30,"war draw vs ".(string)$war["a"]);
        $this->save();
    }
    public function getFactionState(string $factionId) : array{
        return $this->state["factions"][$factionId]??[];
    }
}
