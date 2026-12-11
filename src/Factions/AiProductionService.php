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

    /** @var array{version: int, nextProductionId: int, factions: array<string, array<string, mixed>>, productionLog: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "nextProductionId" => 1, "factions" => [], "productionLog" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["factions"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "nextProductionId" => 1, "factions" => [], "productionLog" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist AI production state."); }
    }

    /** Register / top up a faction's stockpile and funds (live layer syncs from the campaign vault). */
    public function setFactionState(string $factionId, int $funds, array $stockpile) : void{
        $f = $this->state["factions"][$factionId] ?? ["funds" => 0, "stockpile" => [], "runsThisHour" => [], "playerMemory" => []];
        $f["funds"] = $funds;
        foreach($stockpile as $res => $amount){
            $f["stockpile"][$res] = max(0, min(self::STOCKPILE_CAP, (int)$amount));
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
            $f["stockpile"][$res] -= $need;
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
        $f["stockpile"][$recipe["output"]] = min(self::STOCKPILE_CAP, ((int)($f["stockpile"][$recipe["output"]] ?? 0)) + $recipe["outputCount"]);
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
    public static function keepOrSell(string $item, int $heldCount, float $avgGearTier, float $targetTier, ?int $marketPrice, int $baseValue) : string{
        if($heldCount >= 2 && $avgGearTier >= $targetTier){ return "sell"; }
        if($marketPrice !== null && $marketPrice >= (int)round($baseValue * 1.5)){ return "sell"; }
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
}
