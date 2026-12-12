<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;

/**
 * Resource provenance ledger (Stage B, critical audit §5).
 *
 * The director stockpile (wood/stone/iron/gold/diamonds) is the single
 * authority for AI faction materials. Before this, the gather tick
 * incremented it by roster size x skill with no record of who produced
 * what, where, or what was consumed — invisible, unaccountable
 * generation. Every stockpile mutation now records an entry here:
 * faction, actor (member/simulated worker/system), resource, signed
 * delta, balance before/after, kind (physical|simulated|transfer|
 * consumption), location, reason and materials consumed.
 *
 * Reconciliation: opening balance (first time a faction/resource is
 * seen, i.e. its pre-ledger SOTW/existing balance) + sum of all deltas
 * must equal the current stockpile, and each entry's balanceBefore
 * must chain from the previous entry's balanceAfter. Aggregate totals
 * are kept separately from the bounded entry list so reconciliation
 * survives pruning. Simulated work obeys the same caps, tool costs
 * and reserve rules as physical work — see simulatedGatherPlan().
 */
final class AiResourceLedger{
    public const RESOURCES = ["wood","stone","iron","gold","diamonds"];
    public const CAPS = ["wood"=>500,"stone"=>500,"iron"=>200,"gold"=>100,"diamonds"=>20];
    private const MAX_ENTRIES = 4000;

    /** @var array{version:int,opening:array<string,array<string,int>>,balances:array<string,array<string,int>>,totals:array<string,array<string,int>>,chain_breaks:array<string,int>,entries:array<int,array<string,mixed>>} */
    private array $state = ["version"=>1,"opening"=>[],"balances"=>[],"totals"=>[],"chain_breaks"=>[],"entries"=>[]];
    private string $path;
    private int $batchDepth = 0;
    private bool $batchDirty = false;

    public function __construct(string $path){
        $this->path = $path;
        $decoded = JsonFileStore::readJson($path, 1, ["opening","balances","totals","entries"]);
        if(is_array($decoded)){ $this->state = array_replace($this->state, $decoded); }
    }

    private function save() : void{
        // Stage D batched persistence: inside a tick batch, writes
        // coalesce into one flush at endBatch(). A crash mid-batch
        // loses at most that tick's claims/records (the same
        // at-most-one-cycle bound as before), never duplicates.
        if($this->batchDepth > 0){ $this->batchDirty = true; return; }
        JsonFileStore::write($this->path, json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
    public function beginBatch() : void{ $this->batchDepth++; }
    public function endBatch() : void{
        if($this->batchDepth > 0){ $this->batchDepth--; }
        if($this->batchDepth === 0 && $this->batchDirty){ $this->batchDirty = false; $this->save(); }
    }


    /**
     * Record one stockpile mutation. $delta is the ACTUAL signed change
     * (after caps), so opening + totals always reconciles.
     * @param array<string,int> $consumed materials/tools consumed by this action
     */
    public function record(string $factionId, string $resource, int $delta, int $balanceBefore, int $balanceAfter,
        string $kind, string $actor, string $location, string $reason, array $consumed = [], ?int $now = null) : array{
        if(!isset($this->state["opening"][$factionId][$resource])){
            $this->state["opening"][$factionId][$resource] = $balanceBefore;
            $this->state["balances"][$factionId][$resource] = $balanceBefore;
            $this->state["totals"][$factionId][$resource] = 0;
        }
        $chainOk = (int)$this->state["balances"][$factionId][$resource] === $balanceBefore
            && $balanceAfter === $balanceBefore + $delta;
        if(!$chainOk){
            $this->state["chain_breaks"][$factionId] = (int)($this->state["chain_breaks"][$factionId] ?? 0) + 1;
        }
        $entry = [
            "faction"=>$factionId,"resource"=>$resource,"delta"=>$delta,
            "balance_before"=>$balanceBefore,"balance_after"=>$balanceAfter,
            "kind"=>in_array($kind,["physical","simulated","transfer","consumption"],true)?$kind:"transfer",
            "actor"=>$actor,"location"=>$location,"reason"=>$reason,
            "consumed"=>$consumed,"deposited"=>max(0,$delta),"lost"=>max(0,-$delta),
            "chain_ok"=>$chainOk,"at"=>$now ?? time(),
        ];
        $this->state["entries"][] = $entry;
        if(count($this->state["entries"]) > self::MAX_ENTRIES){
            $this->state["entries"] = array_slice($this->state["entries"], -self::MAX_ENTRIES);
        }
        $this->state["balances"][$factionId][$resource] = $balanceAfter;
        $this->state["totals"][$factionId][$resource] = (int)$this->state["totals"][$factionId][$resource] + $delta;
        $this->save();
        return $entry;
    }

    /**
     * Reconcile ledger against the authoritative stockpile.
     * @param array<string,int> $current
     * @return array{ok:bool,chain_breaks:int,resources:array<string,array{opening:int,net:int,expected:int,current:int,ok:bool}>}
     */
    public function reconcile(string $factionId, array $current) : array{
        $resources = []; $ok = true;
        foreach(self::RESOURCES as $res){
            $opening = (int)($this->state["opening"][$factionId][$res] ?? (int)($current[$res] ?? 0));
            $net = (int)($this->state["totals"][$factionId][$res] ?? 0);
            $expected = $opening + $net;
            $cur = (int)($current[$res] ?? 0);
            $resOk = $expected === $cur;
            if(!$resOk){ $ok = false; }
            $resources[$res] = ["opening"=>$opening,"net"=>$net,"expected"=>$expected,"current"=>$cur,"ok"=>$resOk];
        }
        $breaks = (int)($this->state["chain_breaks"][$factionId] ?? 0);
        return ["ok"=>$ok && $breaks === 0,"chain_breaks"=>$breaks,"resources"=>$resources];
    }

    /** @return array<int,array<string,mixed>> newest last */
    public function entries(?string $factionId = null, int $limit = 100) : array{
        $out = [];
        foreach($this->state["entries"] as $e){
            if($factionId === null || ($e["faction"] ?? "") === $factionId){ $out[] = $e; }
        }
        return array_slice($out, -$limit);
    }

    /**
     * Simulated gather plan (Stage B): named workers assigned to the
     * resource the faction most needs (deficit vs reserve/cap, role
     * affinity, goal), each yielding by skill, with tool-material
     * consumption. Same caps as physical gathering; if the faction
     * cannot pay tool upkeep from stock, yields halve (worn tools)
     * instead of tools appearing from nowhere.
     *
     * @param array<int,array<string,mixed>> $members effective roster
     * @param array<string,int> $stockpile current director stockpile
     * @param array<string,float> $traits
     * @return array{actions:array<int,array{actor:string,resource:string,amount:int,location:string}>,consumed:array<string,int>,tools_paid:bool}
     */
    public static function simulatedGatherPlan(array $members, array $stockpile, string $goal, array $traits) : array{
        $workers = [];
        foreach($members as $m){
            $role = (string)($m["role"] ?? "attacker");
            if(in_array($role,["attacker","defender","archer","engineer"],true)){ $workers[] = $m; }
        }
        if($workers === []){ return ["actions"=>[],"consumed"=>[],"tools_paid"=>false]; }
        $allCapped = true;
        foreach(self::RESOURCES as $res){ if((int)($stockpile[$res] ?? 0) < self::CAPS[$res]){ $allCapped = false; break; } }
        if($allCapped){ return ["actions"=>[],"consumed"=>[],"tools_paid"=>false]; }
        // Tool upkeep: 1 wood + 1 stone per 12 workers per cycle.
        $toolUnits = max(1,(int)ceil(count($workers)/12));
        $consumed = ["wood"=>$toolUnits,"stone"=>$toolUnits];
        $toolsPaid = (int)($stockpile["wood"] ?? 0) >= $toolUnits && (int)($stockpile["stone"] ?? 0) >= $toolUnits;
        if(!$toolsPaid){ $consumed = []; }
        $reserve = AiScheduleService::reserveFor("plan", $goal);
        // Need score per resource: deficit under reserve weighs most,
        // then headroom under cap; goal tilts (defend->stone/wood,
        // raid/gear_up->iron/diamonds, grind->balanced).
        $projected = [];
        foreach(self::RESOURCES as $res){ $projected[$res] = (int)($stockpile[$res] ?? 0) - (int)($consumed[$res] ?? 0); }
        $goalTilt = match($goal){
            "defend","recover" => ["wood"=>1.3,"stone"=>1.5,"iron"=>1.0,"gold"=>0.6,"diamonds"=>0.6],
            "raid","gear_up" => ["wood"=>0.8,"stone"=>0.9,"iron"=>1.4,"gold"=>1.1,"diamonds"=>1.4],
            default => ["wood"=>1.0,"stone"=>1.0,"iron"=>1.0,"gold"=>0.8,"diamonds"=>0.8],
        };
        $actions = [];
        // Highest skill first: scarce resources go to those who can get them.
        usort($workers, static fn($a,$b) => (float)($b["skill"] ?? 0.5) <=> (float)($a["skill"] ?? 0.5));
        $goldTaken = 0; $diamondTaken = 0;
        foreach($workers as $m){
            $skill = (float)($m["skill"] ?? 0.5);
            $role = (string)($m["role"] ?? "attacker");
            $best = null; $bestScore = -1.0;
            foreach(self::RESOURCES as $res){
                if($projected[$res] >= self::CAPS[$res]){ continue; }
                if($res === "gold" && ($skill < 0.68 || $goldTaken >= 2)){ continue; }
                if($res === "diamonds" && ($skill < 0.78 || $diamondTaken >= 1)){ continue; }
                $deficit = max(0, (int)($reserve[$res] ?? 0) - $projected[$res]);
                $headroom = (self::CAPS[$res] - $projected[$res]) / self::CAPS[$res];
                $affinity = match(true){
                    $role === "engineer" && in_array($res,["stone","wood"],true) => 1.3,
                    $role === "archer" && $res === "wood" => 1.15,
                    $role === "defender" && $res === "stone" => 1.15,
                    default => 1.0,
                };
                $score = ($deficit * 2.0 + $headroom * 20.0) * $goalTilt[$res] * $affinity
                    * (0.8 + (float)($traits["greed"] ?? 0.5) * 0.2);
                if($score > $bestScore){ $bestScore = $score; $best = $res; }
            }
            if($best === null){ continue; }
            $amount = match($best){
                "wood","stone" => $skill >= 0.65 ? 2 : 1,
                "iron" => $skill >= 0.45 ? 1 : 0,
                default => 1,
            };
            if(!$toolsPaid){ $amount = intdiv($amount, 2); }
            if($amount <= 0){ continue; }
            $amount = min($amount, self::CAPS[$best] - $projected[$best]);
            if($amount <= 0){ continue; }
            $projected[$best] += $amount;
            if($best === "gold"){ $goldTaken++; }
            if($best === "diamonds"){ $diamondTaken++; }
            $actions[] = [
                "actor"=>(string)($m["name"] ?? $m["id"] ?? "worker"),
                "resource"=>$best,"amount"=>$amount,
                "location"=>match($best){"wood"=>"forest_outpost","stone"=>"stone_outpost","iron"=>"iron_outpost","gold"=>"gold_outpost",default=>"diamond_outpost"},
            ];
        }
        return ["actions"=>$actions,"consumed"=>$consumed,"tools_paid"=>$toolsPaid];
    }
}
