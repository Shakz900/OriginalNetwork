<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Full AI production + trading economy — chunk 2, decision 2026-12-11
 * 11:58 GMT. Before this, the only production logic was two gear-investment
 * stubs in AiFactionBrain (nextGearInvestment / gearInvestmentCost).
 *
 * Pipeline: AI grind → process materials → produce equipment → obtain /
 * apply enchantments → evaluate keep vs sell → list on /ah → trade
 * directly with humans → escrow → buy from players / other AI.
 *
 * Sellable: God Set pieces/sets, weapons, rare enchant books, valuable
 * resources, consumables, other legitimately tradeable loot.
 *
 * Anti-duping rules (enforced here, not assumed):
 * - Production CONSUMES resources: every produced item has a unique
 *   production id and a full source history (which resources, which
 *   faction, when). Nothing is created from nothing.
 * - Stock caps: a faction's stockpile is bounded; production stops at the
 *   cap instead of growing unbounded inventories.
 * - Production rate cap: at most 12 production runs per faction per hour
 *   (anti-farming); beyond that the faction must buy or wait.
 * - Funds are REAL: the ledger here mirrors the faction's campaign vault
 *   / faction bank (the live layer syncs it); a production run or purchase
 *   that would take funds below the essential reserve is refused.
 * - AH listings use the actual AuctionHouseService settlement and escrow
 *   uses the existing escrow state machine — this service only produces
 *   the listing / trade payloads, it never settles money itself.
 * - AI remembers individual players: honoured deals, broken agreements,
 *   scams and attempted scams are recorded per player and change future
 *   prices and whether the AI will trade at all (a repeat scammer is
 *   never treated as an unknown).
 *
 * Pure except for the JSON store; covered by tests/chunk2.php.
 */
final class AiProductionService{
    /** Max production runs per faction per hour (anti-farming). */
    public const MAX_RUNS_PER_HOUR = 12;
    /** Stockpile cap per resource per faction. */
    public const STOCKPILE_CAP = 10000;
    /** Funds a faction always keeps for essentials. */
    public const ESSENTIAL_RESERVE = 5000;

    /**
     * Recipes: input resources => output item + base market value.
     * "enchant" recipes consume an enchant book + a gear piece and return
     * the enchanted piece (the book is consumed, not duplicated).
     */
    public const RECIPES = [
        "smelt_iron" => ["inputs" => ["iron_ore" => 4], "output" => "iron_ingot", "outputCount" => 4, "value" => 40],
        "smelt_gold" => ["inputs" => ["gold_ore" => 4], "output" => "gold_ingot", "outputCount" => 4, "value" => 80],
        "cut_diamond" => ["inputs" => ["diamond_ore" => 2], "output" => "diamond", "outputCount" => 2, "value" => 200],
        "forge_sword" => ["inputs" => ["diamond" => 2, "iron_ingot" => 2], "output" => "diamond_sword", "outputCount" => 1, "value" => 500],
        "forge_chestplate" => ["inputs" => ["diamond" => 6, "iron_ingot" => 2], "output" => "diamond_chestplate", "outputCount" => 1, "value" => 900],
        "forge_helmet" => ["inputs" => ["diamond" => 4], "output" => "diamond_helmet", "outputCount" => 1, "value" => 600],
        "godset_piece" => ["inputs" => ["diamond_chestplate" => 1, "netherite_ingot" => 2, "enchant_book_legendary" => 1], "output" => "godset_chestplate", "outputCount" => 1, "value" => 15000],
        "brew_potion" => ["inputs" => ["nether_wart" => 1, "gold_ingot" => 1], "output" => "strength_potion", "outputCount" => 2, "value" => 120],
    ];

    /** @var array{version: int, nextProductionId: int, factions: array<string, array<string, mixed>>, productionLog: array<int, array<string, mixed>>, gatherLog: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "nextProductionId" => 1, "factions" => [], "productionLog" => [], "gatherLog" => []];

    /**
     * Provenance totals (Stage B): baseline (stockpile when a resource
     * is first touched) + net delta of every mutation must equal the
     * current stockpile. Updated on gather, produce inputs/outputs and
     * setFactionState sync adjustments — no unexplained increments.
     */
    private function trackDelta(array &$f, string $resource, int $before, int $after) : void{
        if(!isset($f["resourceBaseline"][$resource])){
            $f["resourceBaseline"][$resource] = $before;
            $f["resourceNet"][$resource] = 0;
        }
        $f["resourceNet"][$resource] = (int)$f["resourceNet"][$resource] + ($after - $before);
    }

    /** @return array{ok:bool,resources:array<string,array{baseline:int,net:int,expected:int,current:int,ok:bool}>} */
    public function reconcileStockpile(string $factionId) : array{
        $f = $this->state["factions"][$factionId] ?? [];
        $resources = []; $ok = true;
        $keys = array_unique(array_merge(array_keys($f["resourceBaseline"] ?? []), array_keys($f["stockpile"] ?? [])));
        foreach($keys as $res){
            $baseline = (int)($f["resourceBaseline"][$res] ?? (int)($f["stockpile"][$res] ?? 0));
            $net = (int)($f["resourceNet"][$res] ?? 0);
            $current = (int)($f["stockpile"][$res] ?? 0);
            $resOk = $baseline + $net === $current;
            if(!$resOk){ $ok = false; }
            $resources[$res] = ["baseline"=>$baseline,"net"=>$net,"expected"=>$baseline+$net,"current"=>$current,"ok"=>$resOk];
        }
        return ["ok"=>$ok,"resources"=>$resources];
    }
    private string $path;
    private int $batchDepth = 0;
    private bool $batchDirty = false;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["factions"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "nextProductionId" => 1, "factions" => [], "productionLog" => [], "gatherLog" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        // Stage D batched persistence: inside a tick batch, writes
        // coalesce into one flush at endBatch(). A crash mid-batch
        // loses at most that tick's claims/records (the same
        // at-most-one-cycle bound as before), never duplicates.
        if($this->batchDepth > 0){ $this->batchDirty = true; return; }
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist AI production state."); }
    }
    public function beginBatch() : void{ $this->batchDepth++; }
    public function endBatch() : void{
        if($this->batchDepth > 0){ $this->batchDepth--; }
        if($this->batchDepth === 0 && $this->batchDirty){ $this->batchDirty = false; $this->save(); }
    }


    /** Register / top up a faction's stockpile and funds (live layer syncs from the campaign vault). */
    public function setFactionState(string $factionId, int $funds, array $stockpile) : void{
        $f = $this->state["factions"][$factionId] ?? ["funds" => 0, "stockpile" => [], "runsThisHour" => [], "playerMemory" => []];
        $f["funds"] = $funds;
        foreach($stockpile as $res => $amount){
            $before = (int)($f["stockpile"][$res] ?? 0);
            $after = max(0, min(self::STOCKPILE_CAP, (int)$amount));
            $this->trackDelta($f, (string)$res, $before, $after);
            $f["stockpile"][$res] = $after;
        }
        $this->state["factions"][$factionId] = $f;
        $this->save();
    }

    public function funds(string $factionId) : int{
        return (int)($this->state["factions"][$factionId]["funds"] ?? 0);
    }

    public function stockpile(string $factionId) : array{
        return $this->state["factions"][$factionId]["stockpile"] ?? [];
    }

    /** Add gathered resources (grinding). Capped at the stockpile cap. */
    public function gather(string $factionId, string $resource, int $amount) : int{
        $f = $this->state["factions"][$factionId] ?? ["funds" => 0, "stockpile" => [], "runsThisHour" => [], "playerMemory" => []];
        $current = (int)($f["stockpile"][$resource] ?? 0);
        $new = max(0, min(self::STOCKPILE_CAP, $current + $amount));
        $this->trackDelta($f, $resource, $current, $new);
        $f["stockpile"][$resource] = $new;
        $this->state["factions"][$factionId] = $f;
        $this->save();
        return $new - $current; // amount actually added
    }

    /** Runs this faction has done in the last hour (anti-farming cap). */
    public function runsInLastHour(string $factionId, int $now) : int{
        $runs = $this->state["factions"][$factionId]["runsThisHour"] ?? [];
        $n = 0;
        foreach($runs as $t){ if($now - (int)$t < 3600){ $n++; } }
        return $n;
    }

    /**
     * Run a production recipe. Consumes the inputs, produces the output
     * with a unique production id and source history. Returns the produced
     * item record, or null when inputs are missing, the rate cap is hit,
     * or the recipe is unknown.
     */
    public function produce(string $factionId, string $recipeId, int $now) : ?array{
        $recipe = self::RECIPES[$recipeId] ?? null;
        if($recipe === null){ return null; }
        $f = $this->state["factions"][$factionId] ?? null;
        if($f === null){ return null; }
        if($this->runsInLastHour($factionId, $now) >= self::MAX_RUNS_PER_HOUR){ return null; }
        foreach($recipe["inputs"] as $res => $need){
            if(((int)($f["stockpile"][$res] ?? 0)) < $need){ return null; }
        }
        foreach($recipe["inputs"] as $res => $need){
            $before = (int)$f["stockpile"][$res];
            $f["stockpile"][$res] = $before - $need;
            $this->trackDelta($f, (string)$res, $before, $before - $need);
        }
        $f["runsThisHour"][] = $now;
        // Prune run timestamps older than an hour so the list stays bounded.
        $f["runsThisHour"] = array_values(array_filter($f["runsThisHour"], fn($t) => $now - (int)$t < 3600));
        $id = "prod-" . $this->state["nextProductionId"]++;
        $item = [
            "productionId" => $id, "faction" => $factionId, "recipe" => $recipeId,
            "item" => $recipe["output"], "count" => $recipe["outputCount"],
            "baseValue" => $recipe["value"], "producedAt" => $now,
            "source" => $recipe["inputs"],
        ];
        $outBefore = (int)($f["stockpile"][$recipe["output"]] ?? 0);
        $outAfter = min(self::STOCKPILE_CAP, $outBefore + $recipe["outputCount"]);
        $this->trackDelta($f, (string)$recipe["output"], $outBefore, $outAfter);
        $f["stockpile"][$recipe["output"]] = $outAfter;
        $this->state["factions"][$factionId] = $f;
        $this->state["productionLog"][] = $item;
        if(count($this->state["productionLog"]) > 1000){
            $this->state["productionLog"] = array_slice($this->state["productionLog"], -1000);
        }
        $this->save();
        return $item;
    }

    /**
     * Keep vs sell: keep when the faction still needs this gear (its
     * average gear tier is below the target) or when the market price is
     * below the item's base value; sell when it is surplus (the faction
     * already holds 2+ of the item) or the market pays well above base
     * value. Returns "keep" or "sell".
     */
    public static function keepOrSell(string $item, int $heldCount, float $avgGearTier, float $targetTier, ?int $marketPrice, int $baseValue, float $demandIndex = 0.0) : string{
        if($heldCount >= 2 && $avgGearTier >= $targetTier){ return "sell"; }
        if($marketPrice !== null && $marketPrice >= (int)round($baseValue * 1.5)){ return "sell"; }
        // Real demand at a fair price: sell even below gear target —
        // the income funds the next gear piece; hoarding surplus into
        // a hot market starved faction earning (economy pass). A very
        // under-geared faction still keeps its first pieces.
        if($demandIndex >= 1.0 && $marketPrice !== null && $marketPrice >= (int)round($baseValue * 0.95) && $avgGearTier >= 1.5){ return "sell"; }
        // Surplus produced for sale at a genuinely profitable price
        // sells even cold — otherwise no listing ever bootstraps
        // demand and earning stalls at zero.
        if($marketPrice !== null && $marketPrice >= (int)round($baseValue * 1.1) && $avgGearTier >= 1.0){ return "sell"; }
        if($avgGearTier < $targetTier){ return "keep"; }
        if($marketPrice !== null && $marketPrice < $baseValue){ return "keep"; }
        return $heldCount === 0 ? "keep" : "sell";
    }

    /**
     * AH listing payload for a produced item. The live layer hands this to
     * AuctionHouseService (the real settlement) — this service never lists
     * or settles money itself.
     */
    public static function ahListingPayload(string $factionId, array $producedItem, int $price) : array{
        return [
            "sellerFaction" => $factionId,
            "item" => $producedItem["item"],
            "count" => $producedItem["count"],
            "price" => max(1, $price),
            "productionId" => $producedItem["productionId"],
            "source" => $producedItem["source"],
        ];
    }

    // ---- Player memory: AI remembers individual players ----

    /**
     * Record a trade outcome with a human player. Outcomes: honoured,
     * broken, scam, scam_attempt, helped. A repeat scammer is never
     * treated as an unknown again.
     */
    public function rememberPlayer(string $factionId, string $playerUuid, string $outcome) : void{
        $f = $this->state["factions"][$factionId] ?? ["funds" => 0, "stockpile" => [], "runsThisHour" => [], "playerMemory" => []];
        $mem = $f["playerMemory"][$playerUuid] ?? ["honoured" => 0, "broken" => 0, "scam" => 0, "scam_attempt" => 0, "helped" => 0];
        if(isset($mem[$outcome])){ $mem[$outcome]++; }
        $f["playerMemory"][$playerUuid] = $mem;
        $this->state["factions"][$factionId] = $f;
        $this->save();
    }

    /** @return array<string, int> trade memory for one player (zeros when unknown). */
    public function playerMemory(string $factionId, string $playerUuid) : array{
        return $this->state["factions"][$factionId]["playerMemory"][$playerUuid]
            ?? ["honoured" => 0, "broken" => 0, "scam" => 0, "scam_attempt" => 0, "helped" => 0];
    }

    /**
     * One player's trade memory summed across ALL AI factions — used by
     * /network rep's deception warning. A repeat scammer is never treated
     * as unknown just because the viewer asks a faction that never met them.
     */
    public function playerMemoryAcrossFactions(string $playerUuid) : array{
        $total = ["honoured" => 0, "broken" => 0, "scam" => 0, "scam_attempt" => 0, "helped" => 0];
        foreach($this->state["factions"] as $faction){
            $mem = $faction["playerMemory"][$playerUuid] ?? null;
            if(!is_array($mem)){ continue; }
            foreach($total as $key => $value){ $total[$key] = $value + (int)($mem[$key] ?? 0); }
        }
        return $total;
    }

    /**
     * Price multiplier the AI offers a player: a trusted trader (3+
     * honoured, no scams) gets 0.95 (5% better); a player who broke a deal
     * pays 1.25; a scammer pays 1.5 and may be refused outright by
     * willTradeWith(). Unknown players pay 1.0.
     */
    public static function priceMultiplier(array $memory) : float{
        if(($memory["scam"] ?? 0) > 0){ return 1.5; }
        if(($memory["broken"] ?? 0) > 0){ return 1.25; }
        if(($memory["honoured"] ?? 0) >= 3){ return 0.95; }
        return 1.0;
    }

    /** The AI refuses to trade with a player who scammed it twice or more. */
    public static function willTradeWith(array $memory) : bool{
        return ($memory["scam"] ?? 0) < 2;
    }

    /** @return array<int, array<string, mixed>> recent production, newest last. */
    public function productionLog() : array{
        return array_reverse($this->state["productionLog"]);
    }

    // ---- Gather history (AI physical work, 2026-12-11) ----

    /**
     * Record a gather event in the production history. $kind is
     * "physical" (a visible agent broke a real node) or "simulated"
     * (cheap tick growth far from players). The entry carries the
     * gatherer, time and location so a player can audit where every
     * resource came from. Does not itself credit the stockpile —
     * callers credit via gather() so the history and the stockpile
     * can never disagree about the amount.
     */
    public function recordGather(string $factionId, string $resource, int $amount, string $gatherer, string $location, string $kind, int $now, array $consumed = []) : array{
        $entry = [
            "kind" => in_array($kind,["physical","market","crate"],true) ? $kind : "simulated",
            "faction" => $factionId, "resource" => $resource, "amount" => max(0, $amount),
            "gatherer" => $gatherer, "location" => $location, "gatheredAt" => $now,
            "consumed" => $consumed, "deposited" => max(0, $amount),
        ];
        $this->state["gatherLog"][] = $entry;
        if(count($this->state["gatherLog"]) > 1000){
            $this->state["gatherLog"] = array_slice($this->state["gatherLog"], -1000);
        }
        $this->save();
        return $entry;
    }

    /** @return array<int, array<string, mixed>> recent gathers, newest first. */
    public function gatherLog() : array{
        return array_reverse($this->state["gatherLog"] ?? []);
    }

    /**
     * Spend faction funds, refusing when the spend would take funds
     * below the essential reserve. Returns false (spending nothing)
     * when unaffordable.
     */
    public function spendFunds(string $factionId, int $amount) : bool{
        $f = $this->state["factions"][$factionId] ?? null;
        if($f === null || $amount < 0){ return false; }
        if((int)($f["funds"] ?? 0) - $amount < self::ESSENTIAL_RESERVE){ return false; }
        $f["funds"] -= $amount;
        $this->state["factions"][$factionId] = $f;
        $this->save();
        return true;
    }

    /**
     * Craft $count copies of a recipe (AI physical work, 2026-12-11).
     * Pre-checks the TOTAL inputs for all $count runs and the hourly
     * rate-cap headroom before consuming anything, so a failed craft
     * is clean: nothing consumed, nothing produced. Returns the list
     * of produced items, or null when the recipe is unknown, $count
     * is invalid, inputs are insufficient, or the rate cap is hit.
     * Each run goes through produce(), so every item keeps its unique
     * production id and source history.
     */
    /**
     * Director-stockpile cost of a recipe (Checkpoint 2.1 duplication fix).
     * The director stockpile (wood/stone/iron/gold/diamonds, gathered by
     * real grinding) is the single source of truth. Production inputs map
     * 1:1 onto it — diamond=diamonds, iron_ingot=iron, gold_ingot=gold —
     * with NO ore multipliers and NO double-counting (the old minute tick
     * synced iron as iron_ore x4 AND iron_ingot x1, diamonds as
     * diamond_ore x2 AND diamond x1, then never debited the director, so
     * the same resources re-minted AH gear every minute). Returns null
     * for recipes whose inputs have no director equivalent (ore smelting
     * etc. — those must be fed by explicit gather() credits, never sync).
     *
     * @return array<string,int>|null
     */
    public static function directorCosts(string $recipeId) : ?array{
        $recipe = self::RECIPES[$recipeId] ?? null;
        if($recipe === null){ return null; }
        $map = ["diamond" => "diamonds", "iron_ingot" => "iron", "gold_ingot" => "gold"];
        $costs = [];
        foreach($recipe["inputs"] as $res => $need){
            if(!isset($map[$res])){ return null; }
            $costs[$map[$res]] = ($costs[$map[$res]] ?? 0) + (int)$need;
        }
        return $costs;
    }

    /**
     * Expected margin score for producing $recipeId for sale: demand-
     * adjusted market value of the output minus input opportunity cost
     * (reference prices). Player demand steers WHICH recipe a faction
     * runs, not just its price. Pure; $recordedPrices/$demand keyed by
     * SocialGraphService::marketKey.
     */
    public static function recipeMarginScore(string $recipeId, array $recordedPrices, array $demand) : float{
        $recipe = self::RECIPES[$recipeId] ?? null;
        if($recipe === null){ return -INF; }
        $key = SocialGraphService::marketKey((string)$recipe["output"]);
        $unit = (int)($recordedPrices[$key] ?? $recipe["value"]);
        $d = (float)($demand[$key] ?? 0.0);
        $factor = $d <= 0.05 ? 0.92 : min(1.35, 0.98 + $d * 0.14);
        $revenue = $unit * $factor * (int)$recipe["outputCount"] * 0.95; // after 5% AH fee
        $inputCost = 0.0;
        // Opportunity cost of inputs at their own recipe unit values
        // (diamond 100, iron ingot 10, gold ingot 20, ores half that),
        // market ingredients at reference price.
        $unitValues = ["diamond" => 100, "iron_ingot" => 10, "gold_ingot" => 20,
            "diamond_ore" => 50, "iron_ore" => 5, "gold_ore" => 10,
            "diamond_chestplate" => 900];
        foreach($recipe["inputs"] as $res => $need){
            $inputCost += (int)$need * (int)($unitValues[$res] ?? self::INGREDIENT_SOURCES[$res]["reference_price"] ?? 0);
        }
        return round($revenue - $inputCost, 2);
    }

    /** Production-stockpile view of a director stockpile, 1:1, no multipliers. */
    public static function productionView(array $directorStock) : array{
        return [
            "diamond" => (int)($directorStock["diamonds"] ?? 0),
            "iron_ingot" => (int)($directorStock["iron"] ?? 0),
            "gold_ingot" => (int)($directorStock["gold"] ?? 0),
        ];
    }


    // ---- Complete production lifecycle (Stage C) ----

    /**
     * Legitimate acquisition route for every recipe ingredient.
     * gather = outpost node (AiPhysicalService::NODE_YIELDS);
     * process = another recipe here; market = bought with real
     * funds at a recorded/market price (AH/crate economy — netherite
     * drops from crates, legendary books from the enchanter/AH,
     * nether wart from farming/AH). Anything not listed is
     * UNOBTAINABLE and must be recognised, never silently created.
     */
    public const INGREDIENT_SOURCES=[
        "iron_ore"=>["route"=>"gather","node"=>1],
        "gold_ore"=>["route"=>"gather","node"=>2],
        "diamond_ore"=>["route"=>"gather","node"=>3],
        "wood"=>["route"=>"gather","node"=>4],
        "stone"=>["route"=>"gather","node"=>6],
        "coal"=>["route"=>"gather","node"=>0],
        "iron_ingot"=>["route"=>"process","recipe"=>"smelt_iron"],
        "gold_ingot"=>["route"=>"process","recipe"=>"smelt_gold"],
        "diamond"=>["route"=>"process","recipe"=>"cut_diamond"],
        "diamond_sword"=>["route"=>"process","recipe"=>"forge_sword"],
        "diamond_chestplate"=>["route"=>"process","recipe"=>"forge_chestplate"],
        "diamond_helmet"=>["route"=>"process","recipe"=>"forge_helmet"],
        "godset_chestplate"=>["route"=>"process","recipe"=>"godset_piece"],
        "strength_potion"=>["route"=>"process","recipe"=>"brew_potion"],
        "netherite_ingot"=>["route"=>"market","reference_price"=>4000],
        "enchant_book_legendary"=>["route"=>"market","reference_price"=>6000],
        "nether_wart"=>["route"=>"market","reference_price"=>150],
    ];

    /**
     * Plan a recipe from the faction's actual stockpile: recursive
     * needs, who should fulfil each step (role by route), what is
     * missing and how it can legitimately be obtained, and what is
     * unobtainable. Pure planning — consumes nothing.
     *
     * @param array<int,array<string,mixed>> $members
     * @return array{recipe:string,steps:array,missing:array,unobtainable:array,market_cost:int,feasible:bool}
     */
    public function planProduction(string $factionId,string $recipeId,array $members=[]):array{
        $recipe=self::RECIPES[$recipeId]??null;
        if($recipe===null){return ["recipe"=>$recipeId,"steps"=>[],"missing"=>[],"unobtainable"=>[$recipeId],"market_cost"=>0,"feasible"=>false];}
        $stock=$this->stockpile($factionId);
        $needs=[];$steps=[];$missing=[];$unobtainable=[];$marketCost=0;
        $expand=function(string $res,int $qty,int $depth)use(&$expand,&$needs,&$steps,&$missing,&$unobtainable,&$marketCost,$stock,$members):void{
            if($depth>4){$unobtainable[]=$res;return;}
            $have=(int)($stock[$res]??0)-($needs[$res]??0);
            $short=$qty-max(0,$have);
            $needs[$res]=($needs[$res]??0)+$qty;
            if($short<=0){return;}
            $source=self::INGREDIENT_SOURCES[$res]??null;
            if($source===null){$unobtainable[]=$res;$missing[$res]=($missing[$res]??0)+$short;return;}
            $role=match($source["route"]){ "gather"=>"worker","market"=>"officer",default=>"engineer" };
            $assignee=null;
            foreach($members as $m){if((string)($m["role"]??"")===$role||($role==="worker"&&in_array((string)($m["role"]??""),["attacker","defender"],true))){$assignee=(string)($m["id"]??$m["name"]??"");break;}}
            if($source["route"]==="process"){
                $sub=self::RECIPES[$source["recipe"]];
                $runs=(int)ceil($short/max(1,(int)$sub["outputCount"]));
                foreach($sub["inputs"] as $in=>$need){$expand((string)$in,(int)$need*$runs,$depth+1);}
                $steps[]=["action"=>"craft","recipe"=>$source["recipe"],"runs"=>$runs,"for"=>$res,"role"=>$role,"assignee"=>$assignee];
            }elseif($source["route"]==="market"){
                $cost=$short*(int)$source["reference_price"];$marketCost+=$cost;
                $missing[$res]=($missing[$res]??0)+$short;
                $steps[]=["action"=>"buy","resource"=>$res,"count"=>$short,"estimated_cost"=>$cost,"role"=>$role,"assignee"=>$assignee];
            }else{
                $missing[$res]=($missing[$res]??0)+$short;
                $steps[]=["action"=>"gather","resource"=>$res,"count"=>$short,"node"=>$source["node"],"role"=>$role,"assignee"=>$assignee];
            }
        };
        foreach($recipe["inputs"] as $res=>$need){$expand((string)$res,(int)$need,0);}
        $steps[]=["action"=>"craft","recipe"=>$recipeId,"runs"=>1,"for"=>$recipe["output"],"role"=>"engineer","assignee"=>null];
        return ["recipe"=>$recipeId,"steps"=>$steps,"missing"=>$missing,"unobtainable"=>array_values(array_unique($unobtainable)),
            "market_cost"=>$marketCost,"feasible"=>$unobtainable===[]];
    }

    /**
     * Buy a market ingredient with real funds (reserve-guarded).
     * Credits the stockpile exactly once and records provenance.
     * Refuses gather/process resources — those must be worked for.
     */
    public function acquireIngredient(string $factionId,string $resource,int $count,int $unitPrice,int $now):bool{
        $source=self::INGREDIENT_SOURCES[$resource]??null;
        if($source===null||$source["route"]!=="market"||$count<1||$unitPrice<1){return false;}
        if(!$this->spendFunds($factionId,$count*$unitPrice)){return false;}
        $added=$this->gather($factionId,$resource,$count);
        if($added<$count){ // stockpile cap: refund the uncredited part
            $f=$this->state["factions"][$factionId];$f["funds"]=(int)$f["funds"]+($count-$added)*$unitPrice;
            $this->state["factions"][$factionId]=$f;$this->save();
            if($added===0){return false;}
        }
        $this->recordGather($factionId,$resource,$added,"market","auction-house/enchanter","market",$now,["money"=>$added*$unitPrice]);
        return true;
    }

    /**
     * Execute the lifecycle as far as legitimately possible:
     * plan -> buy missing market ingredients at given prices ->
     * process sub-recipes -> craft final -> keep/sell decision ->
     * reassess. Gatherable shortages stop execution with worker
     * assignments (never fabricated). Returns a full report.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,int> $marketPrices resource => unit price
     */
    public function executeLifecycle(string $factionId,string $recipeId,array $members,array $marketPrices,int $now,float $avgGearTier=0.0,float $targetTier=4.0):array{
        $plan=$this->planProduction($factionId,$recipeId,$members);
        $report=["plan"=>$plan,"bought"=>[],"crafted"=>[],"produced"=>null,"decision"=>null,"blocked"=>null,"remaining_needs"=>[]];
        if(!$plan["feasible"]){$report["blocked"]="unobtainable: ".implode(",",$plan["unobtainable"]);return $report;}
        foreach($plan["steps"] as $step){
            if($step["action"]==="gather"){$report["blocked"]="needs_gather";$report["remaining_needs"]=$plan["missing"];return $report;}
            if($step["action"]==="buy"){
                $price=(int)($marketPrices[$step["resource"]]??self::INGREDIENT_SOURCES[$step["resource"]]["reference_price"]);
                if(!$this->acquireIngredient($factionId,(string)$step["resource"],(int)$step["count"],$price,$now)){
                    $report["blocked"]="cannot_afford:".$step["resource"];$report["remaining_needs"]=$this->planProduction($factionId,$recipeId,$members)["missing"];return $report;
                }
                $report["bought"][$step["resource"]]=(int)$step["count"];
            }
        }
        foreach($plan["steps"] as $step){
            if($step["action"]!=="craft"){continue;}
            for($i=0;$i<(int)$step["runs"];$i++){
                $item=$this->produce($factionId,(string)$step["recipe"],$now);
                if($item===null){$report["blocked"]="craft_failed:".$step["recipe"];$report["remaining_needs"]=$this->planProduction($factionId,$recipeId,$members)["missing"];return $report;}
                $report["crafted"][]=$item;
                if($step["recipe"]===$recipeId){$report["produced"]=$item;}
            }
        }
        if($report["produced"]!==null){
            $held=(int)($this->stockpile($factionId)[$report["produced"]["item"]]??0);
            $report["decision"]=self::keepOrSell((string)$report["produced"]["item"],$held,$avgGearTier,$targetTier,null,(int)$report["produced"]["baseValue"]);
        }
        $report["remaining_needs"]=$this->planProduction($factionId,$recipeId,$members)["missing"];
        return $report;
    }

    /**
     * Live AH ingredient prices (Stage D): cheapest genuine listing
     * per market ingredient, bounded to 0.5x-2.5x the reference
     * price so a manipulated listing cannot drain a faction or
     * make ingredients free. Falls back to the recorded market
     * price, then the reference price. Item names on listings are
     * matched loosely (case/space/underscore-insensitive).
     *
     * @param array<int,array<string,mixed>> $listings AH listings
     * @param array<string,int> $recordedPrices item name => recorded price
     * @return array<string,int> resource => unit price
     */
    public static function liveMarketPrices(array $listings, array $recordedPrices = []) : array{
        $norm = static fn(string $n) : string => strtolower(str_replace([" ", "-"], "_", trim($n)));
        $cheapest = [];
        foreach($listings as $listing){
            $name = $norm((string)($listing["item_name"] ?? ""));
            $price = (int)($listing["price"] ?? 0);
            if($name === "" || $price < 1){ continue; }
            if(!isset($cheapest[$name]) || $price < $cheapest[$name]){ $cheapest[$name] = $price; }
        }
        $recorded = [];
        foreach($recordedPrices as $name => $price){ $recorded[$norm((string)$name)] = (int)$price; }
        $out = [];
        foreach(self::INGREDIENT_SOURCES as $resource => $source){
            if(($source["route"] ?? "") !== "market"){ continue; }
            $ref = max(1, (int)($source["reference_price"] ?? 1));
            $candidate = $cheapest[$norm($resource)] ?? $recorded[$norm($resource)] ?? $ref;
            $out[$resource] = max((int)ceil($ref * 0.5), min((int)floor($ref * 2.5), $candidate));
        }
        return $out;
    }

    public function craftItem(string $factionId, string $recipeId, int $count, int $now) : ?array{
        $recipe = self::RECIPES[$recipeId] ?? null;
        if($recipe === null || $count < 1){ return null; }
        $f = $this->state["factions"][$factionId] ?? null;
        if($f === null){ return null; }
        if($this->runsInLastHour($factionId, $now) + $count > self::MAX_RUNS_PER_HOUR){ return null; }
        foreach($recipe["inputs"] as $res => $need){
            if(((int)($f["stockpile"][$res] ?? 0)) < $need * $count){ return null; }
        }
        $produced = [];
        for($i = 0; $i < $count; $i++){
            $item = $this->produce($factionId, $recipeId, $now);
            if($item === null){ return null; } // Unreachable after the pre-checks; fail closed.
            $produced[] = $item;
        }
        return $produced;
    }
}
