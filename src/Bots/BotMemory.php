<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Long-term memory for one AI player, spanning fights and days — not just
 * one duel. It remembers who killed it (grudges), where it died (trap
 * spots it refuses to chase into), who keeps raiding it, and which enemy
 * tactics beat it (so it can counter them instead of repeating the loss).
 * Pure data: the owning service persists toArray() and restores fromArray().
 */
final class BotMemory{

    /** Tactic that beat this bot => counter tactic to use next time. */
    private const COUNTERS = [
        "bow_kite" => "pearl_close",
        "pearl_escape" => "speed_chase",
        "potion_spam" => "punish_heal",
        "combo_rush" => "kite_and_bow",
        "gapple_tank" => "focus_burst",
        "lava_trap" => "avoid_spot",
        "outnumbered" => "regroup_first"
    ];

    /** @var array<string, array{kills: int, deaths: int}> */
    private array $grudges = [];
    /** @var list<array{0: float, 1: float}> X/Z spots where this bot died */
    private array $trapSpots = [];
    /** @var array<string, int> tactic => losses */
    private array $tacticLosses = [];
    /** @var array<string, int> raider name => raid count */
    private array $raids = [];
    /** @var array<string, string> faction name => ally|enemy|neutral */
    private array $relations = [];

    public function recordDeath(string $killer, float $x, float $z) : void{
        $killer = trim($killer);
        if($killer !== ""){
            $this->grudges[$killer]["deaths"] = ($this->grudges[$killer]["deaths"] ?? 0) + 1;
            $this->grudges[$killer]["kills"] = $this->grudges[$killer]["kills"] ?? 0;
        }
        $this->trapSpots[] = [$x, $z];
        if(count($this->trapSpots) > 8){
            array_shift($this->trapSpots);
        }
    }

    public function recordKill(string $victim) : void{
        $victim = trim($victim);
        if($victim === ""){
            return;
        }
        $this->grudges[$victim]["kills"] = ($this->grudges[$victim]["kills"] ?? 0) + 1;
        $this->grudges[$victim]["deaths"] = $this->grudges[$victim]["deaths"] ?? 0;
    }

    public function recordRaid(string $raider) : void{
        $raider = trim($raider);
        if($raider === ""){
            return;
        }
        $this->raids[$raider] = ($this->raids[$raider] ?? 0) + 1;
    }

    public function recordLostFight(string $tactic) : void{
        $tactic = trim($tactic);
        if($tactic === ""){
            return;
        }
        $this->tacticLosses[$tactic] = ($this->tacticLosses[$tactic] ?? 0) + 1;
    }

    public function setRelation(string $faction, string $relation) : void{
        if(!in_array($relation, ["ally", "enemy", "neutral"], true)){
            return;
        }
        $this->relations[trim($faction)] = $relation;
    }

    public function getRelation(string $faction) : string{
        return $this->relations[trim($faction)] ?? "neutral";
    }

    /** Net grudge: positive means they have killed this bot more than the reverse. */
    public function grudgeAgainst(string $name) : int{
        $entry = $this->grudges[trim($name)] ?? null;
        if($entry === null){
            return 0;
        }
        return $entry["deaths"] - $entry["kills"];
    }

    /** The name this bot most wants revenge on, or null. */
    public function topGrudge() : ?string{
        $best = null;
        $bestScore = 0;
        foreach($this->grudges as $name => $entry){
            $score = $entry["deaths"] - $entry["kills"];
            if($score > $bestScore){
                $bestScore = $score;
                $best = $name;
            }
        }
        return $best;
    }

    /** Who raids this bot most often, or null. */
    public function topRaider() : ?string{
        $best = null;
        $bestCount = 0;
        foreach($this->raids as $name => $count){
            if($count > $bestCount){
                $bestCount = $count;
                $best = $name;
            }
        }
        return $best;
    }

    /** True when a position is at/near a spot where this bot previously died — do not chase there. */
    public function isTrapSpot(float $x, float $z, float $radius = 6.0) : bool{
        foreach($this->trapSpots as [$tx, $tz]){
            $dx = $x - $tx;
            $dz = $z - $tz;
            if(sqrt($dx * $dx + $dz * $dz) <= $radius){
                return true;
            }
        }
        return false;
    }

    /**
     * Counter to a tactic that has beaten this bot at least twice, or null.
     * One loss is noise; a repeated loss is a lesson.
     */
    public function counterFor(string $tactic) : ?string{
        if(($this->tacticLosses[trim($tactic)] ?? 0) < 2){
            return null;
        }
        return self::COUNTERS[trim($tactic)] ?? null;
    }

    /** @return array<string, mixed> */
    public function toArray() : array{
        return [
            "grudges" => $this->grudges,
            "trapSpots" => $this->trapSpots,
            "tacticLosses" => $this->tacticLosses,
            "raids" => $this->raids,
            "relations" => $this->relations
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data) : self{
        $memory = new self();
        $memory->grudges = $data["grudges"] ?? [];
        $memory->trapSpots = $data["trapSpots"] ?? [];
        $memory->tacticLosses = $data["tacticLosses"] ?? [];
        $memory->raids = $data["raids"] ?? [];
        $memory->relations = $data["relations"] ?? [];
        return $memory;
    }
}
