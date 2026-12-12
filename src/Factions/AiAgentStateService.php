<?php
declare(strict_types=1);
namespace Network\Core\Factions;
use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Physical <-> simulated reconciliation authority (Stage C).
 *
 * One persistent record per visible-role agent (faction|role). The
 * record is the simulated agent; a Human entity is only a physical
 * projection of it. Invariant: an agent has exactly ONE live
 * representation — claimPhysical() fails while already physical, so
 * promotion can never duplicate the agent, and demotion saves the
 * full snapshot (position, health, gear tier, task progress,
 * inventory summary, history) before the entity closes, so the
 * simulated agent continues from exactly where the physical one
 * stopped. Relationships/memories/contracts stay in their owning
 * services (SocialGraph/Mercenary/etc.) keyed by faction/member —
 * this record carries the member identity that joins them, it does
 * not copy them (no second authority).
 *
 * Death is state, not a free respawn: markDead() records the death
 * and a respawn time; canSpawn() gates re-promotion until then.
 * Restart: records reload; physical claims from a dead process are
 * stale, so load() demotes every record to simulated with its last
 * saved snapshot — nothing teleports to a convenient location and
 * no inventory is fabricated.
 */
final class AiAgentStateService{
    public const TIER_PHYSICAL="full";
    public const TIER_CLIENT_ONLY="client_only";
    public const TIER_SIMULATED="simulated";
    public const RESPAWN_SECONDS=120;
    /** @var array<array-key, mixed> */
    private array $state=["version"=>1,"agents"=>[]];
    public function __construct(private string $path){ $this->load(); }
    private function load():void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded=JsonFileStore::readJson($this->path);
        if(!is_array($decoded)||($decoded["version"]??null)!==1||!is_array($decoded["agents"]??null)){
            $this->state=["version"=>1,"agents"=>[]]; $this->save(); return;
        }
        $this->state=$decoded;
        // A previous process's physical entities are gone. Demote all
        // claims to simulated, keeping the last snapshot verbatim.
        $changed=false;
        foreach($this->state["agents"] as &$a){
            if(($a["tier"]??self::TIER_SIMULATED)!==self::TIER_SIMULATED){ $a["tier"]=self::TIER_SIMULATED; $changed=true; }
        }
        unset($a);
        if($changed){ $this->save(); }
    }
    private function save():void{
        if(!JsonFileStore::write($this->path,json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))){
            throw new RuntimeException("Unable to persist AI agent state.");
        }
    }
    public static function key(string $factionId,string $role):string{ return $factionId."|".$role; }

    /** Record for an agent, or null if it has never been physical/simulated-tracked. */
    public function record(string $factionId,string $role):?array{
        $r=$this->state["agents"][self::key($factionId,$role)]??null;
        return is_array($r)?$r:null;
    }
    public function all():array{ return $this->state["agents"]; }
    public function physicalCount():int{
        $n=0; foreach($this->state["agents"] as $a){ if(($a["tier"]??"")===self::TIER_PHYSICAL){$n++;} } return $n;
    }

    /**
     * Claim the single physical representation. $snapshot carries the
     * spawn state (member identity, position, health, gear, task).
     * Returns false — spawning nothing — when already physical
     * (duplication guard) or dead and awaiting respawn.
     */
    public function claimPhysical(string $factionId,string $role,array $snapshot,int $now):bool{
        $key=self::key($factionId,$role);
        $existing=$this->state["agents"][$key]??null;
        if(is_array($existing)){
            if(($existing["tier"]??"")===self::TIER_PHYSICAL){ return false; }
            if((int)($existing["respawn_at"]??0)>$now){ return false; }
            // Promotion restores the saved snapshot; caller-supplied
            // identity fields may refresh, position/health/task may not
            // be overwritten by a convenient spawn point.
            $snapshot=array_merge($existing,$snapshot);
            if(isset($existing["x"],$existing["z"])){
                $snapshot["x"]=$existing["x"]; $snapshot["y"]=$existing["y"]??$snapshot["y"]??0; $snapshot["z"]=$existing["z"];
                $snapshot["health"]=$existing["health"]??$snapshot["health"]??null;
                $snapshot["task"]=$existing["task"]??$snapshot["task"]??$role;
                $snapshot["task_progress"]=$existing["task_progress"]??[];
                $snapshot["inventory"]=$existing["inventory"]??[];
            }
            $snapshot["history"]=$existing["history"]??[];
            $snapshot["deaths"]=(int)($existing["deaths"]??0);
        }
        $snapshot["faction"]=$factionId; $snapshot["role"]=$role;
        $snapshot["tier"]=self::TIER_PHYSICAL; $snapshot["respawn_at"]=0;
        $snapshot["updated_at"]=$now;
        $snapshot["history"]=$this->pushHistory($snapshot["history"]??[],"promoted",$now);
        $this->state["agents"][$key]=$snapshot;
        $this->save();
        return true;
    }

    /** Save the live snapshot without changing tier (periodic checkpoint). */
    public function checkpoint(string $factionId,string $role,array $snapshot,int $now):void{
        $key=self::key($factionId,$role);
        $existing=$this->state["agents"][$key]??null;
        if(!is_array($existing)){ return; }
        $merged=array_merge($existing,$snapshot);
        $merged["tier"]=$existing["tier"]??self::TIER_SIMULATED;
        $merged["history"]=$existing["history"]??[];
        $merged["deaths"]=(int)($existing["deaths"]??0);
        $merged["updated_at"]=$now;
        $this->state["agents"][$key]=$merged;
        $this->save();
    }

    /**
     * Demote physical/client-only to simulated, saving the exact
     * snapshot first. Returns the saved record, or null if unknown.
     */
    public function demote(string $factionId,string $role,array $snapshot,int $now,string $toTier=self::TIER_SIMULATED):?array{
        $key=self::key($factionId,$role);
        $existing=$this->state["agents"][$key]??null;
        if(!is_array($existing)){ return null; }
        $merged=array_merge($existing,$snapshot);
        $merged["tier"]=$toTier===self::TIER_CLIENT_ONLY?self::TIER_CLIENT_ONLY:self::TIER_SIMULATED;
        $merged["history"]=$this->pushHistory($existing["history"]??[],"demoted:".$merged["tier"],$now);
        $merged["deaths"]=(int)($existing["deaths"]??0);
        $merged["updated_at"]=$now;
        $this->state["agents"][$key]=$merged;
        $this->save();
        return $merged;
    }

    /** Death: record it, gate respawn, drop to simulated. Inventory snapshot is kept as lost-on-death record, cleared for respawn. */
    public function markDead(string $factionId,string $role,array $snapshot,int $now):?array{
        $key=self::key($factionId,$role);
        $existing=$this->state["agents"][$key]??null;
        if(!is_array($existing)){ return null; }
        $merged=array_merge($existing,$snapshot);
        $merged["tier"]=self::TIER_SIMULATED;
        $merged["deaths"]=(int)($existing["deaths"]??0)+1;
        $merged["respawn_at"]=$now+self::RESPAWN_SECONDS;
        $merged["health"]=0.0;
        $merged["lost_inventory"]=$merged["inventory"]??[];
        $merged["inventory"]=[];
        // Respawn happens at base: caller supplies respawn position in
        // $snapshot as respawn_x/z; until then position is the death spot.
        if(isset($snapshot["respawn_x"],$snapshot["respawn_z"])){
            $merged["x"]=$snapshot["respawn_x"]; $merged["z"]=$snapshot["respawn_z"];
            if(isset($snapshot["respawn_y"])){ $merged["y"]=$snapshot["respawn_y"]; }
        }
        $merged["history"]=$this->pushHistory($existing["history"]??[],"died",$now);
        $merged["updated_at"]=$now;
        $this->state["agents"][$key]=$merged;
        $this->save();
        return $merged;
    }

    /** Seed a simulated record for an agent never yet promoted. */
    public function ensureRecord(string $factionId,string $role,array $snapshot,int $now):array{
        $existing=$this->record($factionId,$role);
        if($existing!==null){return $existing;}
        $snapshot["faction"]=$factionId;$snapshot["role"]=$role;
        $snapshot["tier"]=self::TIER_SIMULATED;$snapshot["respawn_at"]=0;$snapshot["deaths"]=0;
        $snapshot["history"]=[["event"=>"seeded_simulated","at"=>$now]];$snapshot["updated_at"]=$now;
        $this->state["agents"][self::key($factionId,$role)]=$snapshot;$this->save();
        return $snapshot;
    }
    public function canSpawn(string $factionId,string $role,int $now):bool{
        $r=$this->record($factionId,$role);
        if($r===null){ return true; }
        return ($r["tier"]??"")!==self::TIER_PHYSICAL && (int)($r["respawn_at"]??0)<=$now;
    }

    /** Invariant audit: every record one tier, sane health, bounded history. */
    public function audit():array{
        $problems=[];
        foreach($this->state["agents"] as $key=>$a){
            if(!in_array($a["tier"]??"",[self::TIER_PHYSICAL,self::TIER_CLIENT_ONLY,self::TIER_SIMULATED],true)){$problems[]="$key bad tier";}
            if(isset($a["health"],$a["max_health"])&&(float)$a["health"]>(float)$a["max_health"]+0.001){$problems[]="$key health>max";}
            if(count($a["history"]??[])>20){$problems[]="$key history unbounded";}
        }
        return ["ok"=>$problems===[], "problems"=>$problems, "agents"=>count($this->state["agents"]), "physical"=>$this->physicalCount()];
    }
    private function pushHistory(array $history,string $event,int $now):array{
        $history[]=["event"=>$event,"at"=>$now];
        return array_slice($history,-20);
    }
}
