<?php
declare(strict_types=1);
namespace Network\Core\Factions;
use Network\Core\Storage\JsonFileStore;

/**
 * Intelligence / information-access model (Critical audit Stage A,
 * Shaakir 2026-12-12). A faction knows ONLY what it legitimately
 * discovered: scout observation, spy reports, ally sharing, witnessed
 * events, credibility-weighted player tips, rumours. Server memory is
 * not faction knowledge: no automatic enemy coordinates, member
 * counts, power, equipment, stockpiles or troop numbers.
 *
 * Every report carries source, confidence and timestamp. Confidence
 * decays with age (half-life by source); stale intel is discounted,
 * not treated as current fact. False reports (planted counterintel,
 * lying players, bad rumours) are stored as believed — the holder
 * cannot tell — until a newer, more confident report supersedes.
 *
 * The director must read target strength/location ONLY through
 * knowledge()/estimateStrength() here. The one place truth enters is
 * a gathering action (scout/spy/witness), which produces a noisy,
 * partial report — never an exact dump.
 */
final class AiIntelService{
    /** source => [base confidence ceiling, half-life seconds] */
    public const SOURCES=[
        "witnessed"=>[0.95,604800],   // saw it themselves (battle, raid, event)
        "scout"=>[0.70,172800],       // exterior observation, partial
        "spy"=>[0.85,259200],         // deeper, by contract depth/reliability
        "ally_report"=>[0.65,172800], // shared by an ally, trust-weighted
        "player_tip"=>[0.55,86400],   // credibility-weighted
        "rumour"=>[0.35,43200],       // unverified chatter
    ];
    /** @var array<array-key, mixed> */
    private array $state=["version"=>1,"reports"=>[]]; // holder => subject => list
    private string $path;
    public function __construct(string $path){
        $this->path=$path;
        $decoded=JsonFileStore::readJson($path,1,["reports"]);
        if(is_array($decoded)){$this->state=array_replace($this->state,$decoded);}
    }
    private int $batchDepth=0;
    private bool $batchDirty=false;
    public function beginBatch():void{ $this->batchDepth++; }
    public function endBatch():void{
        if($this->batchDepth>0){ $this->batchDepth--; }
        if($this->batchDepth===0 && $this->batchDirty){ $this->batchDirty=false; $this->save(); }
    }
    private function save():void{
        if($this->batchDepth>0){ $this->batchDirty=true; return; }
        JsonFileStore::write($this->path,json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    }
    /**
     * Record a report. $fields may contain any of: base_x, base_z,
     * members_est, power_est, strength_est, gear_tier_est,
     * stockpile_est (array), weakness, goal. Missing fields stay
     * unknown — they are never filled from server truth here.
     * $confidence is clamped to the source ceiling.
     */
    public function recordReport(string $holder,string $subject,array $fields,string $source,float $confidence,int $now,string $detail=""):array{
        $ceil=self::SOURCES[$source][0]??0.35;
        $report=["fields"=>$fields,"source"=>$source,
            "confidence"=>round(max(0.0,min($ceil,$confidence)),3),
            "at"=>$now,"detail"=>$detail];
        $this->state["reports"][$holder][$subject][]=$report;
        // Bounded memory: keep newest 12 reports per pair.
        $this->state["reports"][$holder][$subject]=array_slice($this->state["reports"][$holder][$subject],-12);
        $this->save();
        return $report;
    }
    /** Confidence of a report at $now after age decay. */
    public static function decayedConfidence(array $report,int $now):float{
        $half=self::SOURCES[(string)($report["source"]??"rumour")][1]??43200;
        $age=max(0,$now-(int)($report["at"]??$now));
        return (float)($report["confidence"]??0)*pow(0.5,$age/$half);
    }
    /**
     * What $holder actually knows about $subject at $now: per-field
     * best (highest decayed-confidence) value, overall confidence,
     * sources, age of freshest report. Unknown fields are null.
     */
    public function knowledge(string $holder,string $subject,int $now):array{
        $reports=$this->state["reports"][$holder][$subject]??[];
        $out=["known"=>false,"confidence"=>0.0,"freshest_at"=>0,"sources"=>[],
            "base_x"=>null,"base_z"=>null,"members_est"=>null,"power_est"=>null,
            "strength_est"=>null,"gear_tier_est"=>null,"stockpile_est"=>null,
            "weakness"=>null,"goal"=>null,"verified"=>false];
        $bestConf=[];
        foreach($reports as $r){
            $conf=self::decayedConfidence($r,$now);
            if($conf<0.05){continue;} // effectively forgotten
            $out["known"]=true;
            $out["confidence"]=max($out["confidence"],$conf);
            $out["freshest_at"]=max($out["freshest_at"],(int)$r["at"]);
            $out["sources"][]=(string)$r["source"];
            if(in_array($r["source"],["witnessed","spy"],true)&&$conf>=0.5){$out["verified"]=true;}
            foreach((array)$r["fields"] as $k=>$v){
                if(!array_key_exists($k,$out)||$v===null){continue;}
                if($conf>($bestConf[$k]??-1)){$bestConf[$k]=$conf;$out[$k]=$v;}
            }
        }
        $out["confidence"]=round($out["confidence"],3);
        $out["sources"]=array_values(array_unique($out["sources"]));
        $out["age_seconds"]=$out["freshest_at"]>0?$now-$out["freshest_at"]:null;
        return $out;
    }
    public function knows(string $holder,string $subject,int $now):bool{
        return $this->knowledge($holder,$subject,$now)["known"];
    }
    /**
     * Believed strength or null when unknown. Never falls back to
     * server truth — callers must decide under uncertainty.
     */
    public function estimateStrength(string $holder,string $subject,int $now):?array{
        $k=$this->knowledge($holder,$subject,$now);
        if($k["strength_est"]!==null){
            return ["strength"=>(float)$k["strength_est"],"confidence"=>$k["confidence"]];
        }
        if($k["members_est"]!==null){
            return ["strength"=>(float)$k["members_est"]*10+(float)($k["power_est"]??0),
                "confidence"=>$k["confidence"]*0.8];
        }
        return null;
    }
    /**
     * Ally sharing: holder passes its believed fields to allies,
     * confidence scaled by each ally's trust in the teller (0..1).
     * Only what the holder believes is shared — no new truth.
     */
    public function shareWithAllies(string $holder,string $subject,array $allyTrust,int $now):int{
        $k=$this->knowledge($holder,$subject,$now);
        if(!$k["known"]){return 0;}
        $fields=[];
        foreach(["base_x","base_z","members_est","power_est","strength_est","gear_tier_est","weakness"] as $f){
            if($k[$f]!==null){$fields[$f]=$k[$f];}
        }
        if($fields===[]){return 0;}
        $shared=0;
        foreach($allyTrust as $ally=>$trust){
            if((string)$ally===$holder||(string)$ally===$subject){continue;}
            $this->recordReport((string)$ally,$subject,$fields,"ally_report",
                $k["confidence"]*max(0.0,min(1.0,(float)$trust)),$now,"shared by ".$holder);
            ++$shared;
        }
        return $shared;
    }
    /**
     * Player-provided information, credibility assessed by caller
     * (reputation/opinion/history -> 0..1). A scammer's tip is
     * recorded at near-rumour confidence; it never becomes verified.
     */
    public function recordPlayerTip(string $holder,string $subject,array $fields,float $credibility,int $now,string $playerKey=""):array{
        return $this->recordReport($holder,$subject,$fields,"player_tip",
            0.55*max(0.0,min(1.0,$credibility)),$now,"tip from ".$playerKey);
    }
    /**
     * Scout observation report from a gathering action. Exterior
     * only: approximate location (rounded to a region), visible
     * member estimate with deterministic noise, strength estimate.
     * No stockpile, no exact power, no gear detail — a scout outside
     * the walls cannot see those. $noise -1..1 injected.
     */
    public static function scoutObservation(array $truth,float $noise):array{
        $noise=max(-1.0,min(1.0,$noise));
        $members=max(0,(int)round((int)($truth["members"]??0)*(1.0+$noise*0.35)));
        $strength=max(0,(int)round(((int)($truth["members"]??0)*10+(int)($truth["power"]??0))*(1.0+$noise*0.30)));
        return [
            // Region-level location: rounded to nearest 64 blocks.
            "base_x"=>(int)(round(((int)($truth["base_x"]??0))/64)*64),
            "base_z"=>(int)(round(((int)($truth["base_z"]??0))/64)*64),
            "members_est"=>$members,"strength_est"=>$strength,
        ];
    }
    public function reportCount(string $holder,string $subject):int{
        return count($this->state["reports"][$holder][$subject]??[]);
    }
}
