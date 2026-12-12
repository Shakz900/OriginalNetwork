<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;

/**
 * Resource provenance ledger (Stage B, critical audit §5).
 *
 * The director stockpile (wood/stone/iron — base-building materials
 * only, bounded) is the single authority for AI faction materials.
 * Gold/diamonds are retired: they are not progression and not AH
 * content (Shaakir 2026-12-12); legacy balances are migrated out
 * with a ledger record, never converted into cosmic wealth. Before this, the gather tick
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
    public const RESOURCES = ["wood","stone","iron"];
    public const CAPS = ["wood"=>400,"stone"=>600,"iron"=>120];
    /** Legacy resources retired by the cosmic progression rework. */
    public const RETIRED = ["gold","diamonds"];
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
        if(count($this->state["entries"]) > self::MAX_ENTRIES * 2){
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
     * Base-material plan: ONLY builders/engineers assigned to a real
     * base project top up wood/stone/iron toward the project reserve,
     * in small bounded amounts. This is not an economy: materials
     * are never sold, never listed, and gathering stops at reserve.
     * Without assigned builders or a deficit, the plan is empty —
     * members grind spawners / contest envoys instead.
     *
     * @param array<int,array<string,mixed>> $members effective roster
     * @param array<string,int> $stockpile current director stockpile
     * @param array<string,float> $traits
     * @param array{assigned_ids?:array<int,string>,reserve?:array<string,int>} $options
     * @return array{actions:array<int,array{actor:string,resource:string,amount:int,location:string}>,consumed:array<string,int>,tools_paid:bool}
     */
    public static function baseMaterialPlan(array $members, array $stockpile, string $goal, array $traits, array $options = []) : array{
        $assigned = $options["assigned_ids"] ?? null;
        if($assigned === null || $assigned === []){
            return ["actions"=>[],"consumed"=>[],"tools_paid"=>false];
        }
        $reserve = $options["reserve"] ?? AiScheduleService::reserveFor("plan", $goal);
        $projected = [];
        foreach(self::RESOURCES as $res){ $projected[$res] = (int)($stockpile[$res] ?? 0); }
        $actions = [];
        foreach($members as $m){
            if(!in_array((string)($m["id"] ?? ""), $assigned, true)){ continue; }
            $best = null; $bestDeficit = 0;
            foreach(self::RESOURCES as $res){
                $deficit = min(self::CAPS[$res], (int)($reserve[$res] ?? 0)) - $projected[$res];
                if($deficit > $bestDeficit){ $bestDeficit = $deficit; $best = $res; }
            }
            if($best === null){ continue; }
            $skill = (float)($m["skill"] ?? 0.5);
            $amount = min($bestDeficit, $best === "iron" ? 2 : ($skill >= 0.65 ? 6 : 4));
            if($amount <= 0){ continue; }
            $projected[$best] += $amount;
            $actions[] = ["actor"=>(string)($m["id"] ?? $m["name"] ?? "builder"),
                "resource"=>$best,"amount"=>$amount,"location"=>"base_project"];
        }
        return ["actions"=>$actions,"consumed"=>[],"tools_paid"=>true];
    }
}
