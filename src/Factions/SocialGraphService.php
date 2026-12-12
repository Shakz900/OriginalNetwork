<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use RuntimeException;

/**
 * Community / social graph — everyone knows everyone.
 *
 * Every notable actor (each AI player, each human player) has a
 * relationship record with every other notable actor: trades, fights,
 * helps, scams, alliances, betrayals. The record is real history, not
 * a label: it is written by the systems that actually did the thing
 * (trades, combat, help calls, deception, diplomacy).
 *
 * Gossip spreads BOUNDED: a rumour (a scam, a great set, a price)
 * travels one relationship hop per gossip tick, only to actors the
 * origin actually knows — never instantly to everyone. A gossip dies
 * after MAX_HOPS hops or 24 hours.
 *
 * Market gossip: the graph keeps a RECORDED market price per item
 * (learned from real sales, not a fixed list). A listing priced over
 * 2x the recorded price is called out as overpriced; a listing under
 * half is a bargain. If a RICH buyer (wallet/funds over
 * RICH_BUYER_FUNDS) buys an overpriced listing anyway, that INFLATES
 * the economy: the recorded price moves a quarter of the way toward
 * the sale price, other sellers list higher, and AI production
 * decisions change (keepOrSell uses the recorded price as the market
 * price — see AiProductionService::priceMultiplier).
 *
 * Diplomacy lived: betraying a truce/ally is recorded here AND in the
 * unified reputation + grudges (the live layer feeds all three from
 * recordBetrayal()). Allies help each other: the help-call system
 * asks allied factions too (PlayerFactionAiService::assist).
 *
 * Pure except for the JSON store; covered by tests/living-world.php.
 */
final class SocialGraphService{
    /** A rumour dies after this many relationship hops. */
    public const MAX_GOSSIP_HOPS = 3;
    /** A rumour dies after this many seconds. */
    public const GOSSIP_TTL_SECONDS = 86400;
    /** Listing over this multiple of the recorded price is overpriced. */
    public const OVERPRICED_MULTIPLE = 2.0;
    /** Listing under this multiple of the recorded price is a bargain. */
    public const BARGAIN_MULTIPLE = 0.5;
    /** A buyer over this wealth who buys overpriced inflates the market. */
    public const RICH_BUYER_FUNDS = 100000;
    /** Inflation moves the recorded price this far toward the sale price. */
    public const INFLATION_STEP = 0.25;

    /** @var array{version: int, relations: array<string, array<string, mixed>>, gossip: array<int, array<string, mixed>>, marketPrices: array<string, int>, memories: array<int, array<string, mixed>>, debts: array<string, int>, godGear: array<string, array<string, mixed>>, contextual: array<string, array<string, array<int, array<string, mixed>>>>, marketDemand: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "relations" => [], "gossip" => [], "marketPrices" => [], "memories" => [], "debts" => [], "godGear" => [], "contextual" => [], "marketDemand" => []];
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
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["relations"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "relations" => [], "gossip" => [], "marketPrices" => [], "memories" => [], "debts" => [], "godGear" => [], "contextual" => [], "marketDemand" => []];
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
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist social graph."); }
    }
    public function beginBatch() : void{ $this->batchDepth++; }
    public function endBatch() : void{
        if($this->batchDepth > 0){ $this->batchDepth--; }
        if($this->batchDepth === 0 && $this->batchDirty){ $this->batchDirty = false; $this->save(); }
    }


    public static function pairKey(string $a, string $b) : string{
        $pair = [$a, $b];
        sort($pair, SORT_STRING);
        return $pair[0] . "|" . $pair[1];
    }

    /** Record one real interaction between two actors. Kinds: trade, fight, help, scam, ally, betray. */
    public function recordInteraction(string $a, string $b, string $kind, int $now) : void{
        if($a === $b){ return; }
        $key = self::pairKey($a, $b);
        $rel = $this->state["relations"][$key] ?? ["trades" => 0, "fights" => 0, "helps" => 0, "scams" => 0, "alliances" => 0, "betrayals" => 0, "lastContact" => 0];
        match($kind){
            "trade" => $rel["trades"]++,
            "fight" => $rel["fights"]++,
            "help" => $rel["helps"]++,
            "scam" => $rel["scams"]++,
            "ally" => $rel["alliances"]++,
            "betray" => $rel["betrayals"]++,
            default => null,
        };
        $rel["lastContact"] = $now;
        $this->state["relations"][$key] = $rel;
        $this->save();
    }

    public function relationship(string $a, string $b) : array{
        return $this->state["relations"][self::pairKey($a, $b)] ?? ["trades" => 0, "fights" => 0, "helps" => 0, "scams" => 0, "alliances" => 0, "betrayals" => 0, "lastContact" => 0];
    }

    /** Relationship score: trades +2, helps +3, alliances +4, fights -1, scams -5, betrayals -10. */
    public static function relationshipScore(array $rel) : int{
        return (int)($rel["trades"] ?? 0) * 2 + (int)($rel["helps"] ?? 0) * 3 + (int)($rel["alliances"] ?? 0) * 4
            - (int)($rel["fights"] ?? 0) - (int)($rel["scams"] ?? 0) * 5 - (int)($rel["betrayals"] ?? 0) * 10;
    }

    /**
     * Friendship 0–100 between two actors — the big-memory layer the
     * trade and help systems read. It is the relationship score
     * (trades/helps/alliances up, fights/scams/betrayals down) clamped
     * to 0–100 on top of a neutral 20: strangers are 20, not 0, so a
     * first trade is possible and friendship is earned from there.
     * assist() answers friends first; evaluateTradeOffer() discounts
     * up to 10% for friends; recruit() scores friends higher.
     */
    public function friendship(string $a, string $b) : int{
        if($a === $b){ return 100; }
        return max(0, min(100, 20 + self::relationshipScore($this->relationship($a, $b))));
    }

    /** Direct friendship nudge (e.g. a gift, a shared win). Clamped 0–100 via the relationship counters. */
    public function addFriendship(string $a, string $b, int $delta) : void{
        if($a === $b || $delta === 0){ return; }
        $kind = $delta > 0 ? "help" : "fight";
        $steps = abs($delta);
        for($i = 0; $i < $steps; $i++){ $this->recordInteraction($a, $b, $kind, time()); }
    }

    /**
     * Big memory: an append-only record of what happened between two
     * actors (trade, fight, help, scam, betrayal, debt, gift). Capped
     * at 2,000 entries, oldest first — the AI remembers everything
     * that matters, and the cap keeps the file bounded.
     */
    public function recordMemory(string $a, string $b, string $kind, string $detail, int $now) : void{
        $this->state["memories"][] = ["a" => $a, "b" => $b, "kind" => $kind, "detail" => $detail, "at" => $now];
        if(count($this->state["memories"]) > 2000){
            $this->state["memories"] = array_slice($this->state["memories"], -2000);
        }
        $this->save();
    }

    /** @return array<int, array<string, mixed>> memories between two actors, newest first. */
    public function memoriesBetween(string $a, string $b) : array{
        $out = [];
        foreach(array_reverse($this->state["memories"] ?? []) as $m){
            if((($m["a"] ?? "") === $a && ($m["b"] ?? "") === $b) || (($m["a"] ?? "") === $b && ($m["b"] ?? "") === $a)){ $out[] = $m; }
        }
        return $out;
    }

    /** $debtor owes $creditor $amount (a real debt, not a label — repayDebt settles it). */
    public function recordDebt(string $debtor, string $creditor, int $amount) : void{
        if($amount <= 0 || $debtor === $creditor){ return; }
        $key = $debtor . "|" . $creditor;
        $this->state["debts"][$key] = (int)($this->state["debts"][$key] ?? 0) + $amount;
        $this->save();
    }

    /** Repay part or all of a debt. Returns the amount actually repaid. */
    public function repayDebt(string $debtor, string $creditor, int $amount) : int{
        $key = $debtor . "|" . $creditor;
        $owed = (int)($this->state["debts"][$key] ?? 0);
        if($owed <= 0 || $amount <= 0){ return 0; }
        $paid = min($owed, $amount);
        $remaining = $owed - $paid;
        if($remaining <= 0){ unset($this->state["debts"][$key]); }
        else{ $this->state["debts"][$key] = $remaining; }
        $this->save();
        return $paid;
    }

    /** How much $debtor owes $creditor (0 when nothing is owed). */
    public function owes(string $debtor, string $creditor) : int{
        return (int)($this->state["debts"][$debtor . "|" . $creditor] ?? 0);
    }

    /** Everyone $actor has a relationship record with. */
    public function knownActors(string $actor) : array{
        $out = [];
        foreach($this->state["relations"] as $key => $rel){
            [$a, $b] = explode("|", $key, 2);
            if($a === $actor){ $out[] = $b; }
            elseif($b === $actor){ $out[] = $a; }
        }
        return $out;
    }

    /** Start a rumour. $topic: scam|great_set|price|betrayal|war. */
    public function spreadGossip(string $topic, string $origin, string $detail, int $now) : int{
        $this->state["gossip"][] = ["topic" => $topic, "origin" => $origin, "detail" => $detail, "hops" => 0, "seenBy" => [$origin], "at" => $now];
        $this->save();
        return count($this->state["gossip"]) - 1;
    }

    /**
     * One gossip tick: each live rumour travels ONE relationship hop —
     * to the first actor the origin (or a carrier) knows who has not
     * heard it yet. Returns how many actors newly heard a rumour.
     * Rumours die after MAX_GOSSIP_HOPS or the TTL.
     */
    public function gossipTick(int $now) : int{
        $newlyHeard = 0;
        $kept = [];
        foreach($this->state["gossip"] as $gossip){
            if((int)($gossip["hops"] ?? 0) >= self::MAX_GOSSIP_HOPS || $now - (int)($gossip["at"] ?? $now) > self::GOSSIP_TTL_SECONDS){ continue; }
            $seen = $gossip["seenBy"] ?? [];
            $carrier = (string)end($seen);
            $next = null;
            foreach($this->knownActors($carrier) as $candidate){
                if(!in_array($candidate, $seen, true)){ $next = $candidate; break; }
            }
            if($next !== null){
                $gossip["seenBy"][] = $next;
                $gossip["hops"] = (int)$gossip["hops"] + 1;
                $newlyHeard++;
            }
            $kept[] = $gossip;
        }
        $this->state["gossip"] = $kept;
        if($newlyHeard > 0){ $this->save(); }
        return $newlyHeard;
    }

    public function gossip() : array{ return $this->state["gossip"]; }

    /**
     * God-gear gossip (Shaakir 2026-12-11 23:25 GMT): when someone
     * completes a god set/bow, word spreads through the social graph
     * with REAL facts — who has it, what it is, how many kills/souls
     * it has ("rah guys that's a mad god bow, one tap bow"). The
     * rumour travels via gossipTick like any other gossip (bounded
     * hops, never instant-global); the record stays here so gank
     * planning can read it.
     */
    public function recordGodGear(string $owner, string $itemDesc, int $kills, int $souls, int $now) : void{
        $this->state["godGear"][$owner] = ["owner" => $owner, "item" => $itemDesc, "kills" => $kills, "souls" => $souls, "at" => $now];
        $this->spreadGossip("god_gear", $owner, $owner . " has a " . $itemDesc . " (" . $kills . " kills, " . $souls . " souls harvested)", $now);
    }

    /** God-gear record for one owner, or null when nobody knows they have any. */
    public function godGearKnown(string $owner) : ?array{
        $record = $this->state["godGear"][$owner] ?? null;
        return is_array($record) ? $record : null;
    }

    /** All known god-gear records, keyed by owner. */
    public function godGear() : array{ return $this->state["godGear"] ?? []; }

    /** Recorded market price for an item (learned from real sales), or null. */
    /** Canonical market key: "Diamond Sword", "diamond_sword" and "diamond sword" are one market. */
    public static function marketKey(string $item) : string{
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($item)) ?? '', '_');
    }
    public function recordedPrice(string $item) : ?int{
        $price = $this->state["marketPrices"][self::marketKey($item)] ?? $this->state["marketPrices"][$item] ?? null;
        return $price === null ? null : (int)$price;
    }

    public function setRecordedPrice(string $item, int $price) : void{
        $this->state["marketPrices"][self::marketKey($item)] = max(1, $price);
        $this->save();
    }

    /** fair | overpriced | bargain, against the recorded price (or base value when unrecorded). */
    public function assessListing(string $item, int $price, int $baseValue) : string{
        $recorded = $this->recordedPrice($item) ?? max(1, $baseValue);
        if($price >= (int)round($recorded * self::OVERPRICED_MULTIPLE)){ return "overpriced"; }
        if($price <= (int)round($recorded * self::BARGAIN_MULTIPLE)){ return "bargain"; }
        return "fair";
    }

    /** The call-out line for an overpriced listing (empty when fair/bargain). */
    public function calloutForListing(string $item, string $sellerName, int $price, int $baseValue) : string{
        if($this->assessListing($item, $price, $baseValue) !== "overpriced"){ return ""; }
        $recorded = $this->recordedPrice($item) ?? max(1, $baseValue);
        return $sellerName . " listed " . $item . " for $" . number_format($price) . " — that's overpriced, it's worth about $" . number_format($recorded) . ".";
    }

    /**
     * Record a real sale. Returns the new recorded price when a RICH
     * buyer bought overpriced and inflated the market, else null.
     * Inflation: recorded moves INFLATION_STEP of the way toward the
     * sale price. A normal sale at/below the recorded price just sets
     * the recorded price to the sale price (the market learns).
     */
    /** Demand half-life: a sale's pull on production/pricing fades over ~3 days. */
    public const DEMAND_HALF_LIFE_SECONDS = 259200;
    /**
     * Decayed demand index for an item (0 = nobody buying, ~1 = steady
     * recent sales, >2 = hot). Player purchases weigh 1.0, AI-faction
     * purchases 0.4: player demand is the economy's real external
     * signal and must steer AI production/pricing (2026-12-12 economy
     * pass — previously recorded prices only ratcheted DOWN, so AI
     * earnings deflated every sale).
     */
    public function demandIndex(string $item, int $now) : float{
        $row = $this->state["marketDemand"][self::marketKey($item)] ?? null;
        if(!is_array($row)){ return 0.0; }
        $age = max(0, $now - (int)($row["at"] ?? $now));
        return round((float)($row["score"] ?? 0.0) * pow(0.5, $age / self::DEMAND_HALF_LIFE_SECONDS), 4);
    }
    /** Price a seller should ask given recorded price + live demand. */
    public function demandAdjustedPrice(string $item, int $basePrice, int $now) : int{
        $demand = $this->demandIndex($item, $now);
        // Cold item: discount up to 8% to move it. Hot item: up to +35%.
        $factor = $demand <= 0.05 ? 0.92 : min(1.35, 0.98 + $demand * 0.14);
        return max(1, (int)round($basePrice * $factor));
    }
    public function recordSale(string $item, int $price, int $buyerFunds, int $now, string $buyerKind = "player") : ?int{
        // Demand first: every real sale is a demand signal, whoever bought.
        $weight = $buyerKind === "faction" ? 0.4 : 1.0;
        $score = $this->demandIndex($item, $now) + $weight;
        $this->state["marketDemand"][self::marketKey($item)] = ["score" => round(min(6.0, $score), 4), "at" => $now];
        $recorded = $this->recordedPrice($item);
        if($recorded === null){
            $this->setRecordedPrice($item, $price);
            return null;
        }
        // Two-way EMA (bounded +-20% per sale): the recorded price
        // learns from sales in BOTH directions. The old rule set it to
        // any lower sale price and never raised it for a normal sale,
        // a one-way ratchet that deflated AI earnings over time.
        $step = $buyerFunds >= self::RICH_BUYER_FUNDS && $price >= (int)round($recorded * self::OVERPRICED_MULTIPLE)
            ? self::INFLATION_STEP : 0.18;
        $target = (int)round($recorded + ($price - $recorded) * $step);
        $new = max((int)floor($recorded * 0.8), min((int)ceil($recorded * 1.2), $target));
        $new = max(1, $new);
        if($new !== $recorded){
            $this->setRecordedPrice($item, $new);
            if($price >= (int)round($recorded * self::OVERPRICED_MULTIPLE) && $buyerFunds >= self::RICH_BUYER_FUNDS){
                $this->spreadGossip("price", "market", $item . " sold for $" . number_format($price) . " — market price now $" . number_format($new), $now);
                return $new;
            }
        }else{
            $this->save();
        }
        return null;
    }

    /**
     * Betray a truce/ally: records the betrayal in the graph and
     * returns the consequences for the live layer to apply (unified
     * reputation hit + grudge). The caller must also break the
     * diplomacy relation — this service does not own diplomacy.
     */
    public function recordBetrayal(string $betrayer, string $victim, int $now) : array{
        $this->recordInteraction($betrayer, $victim, "betray", $now);
        $this->spreadGossip("betrayal", $victim, $betrayer . " broke a truce and betrayed " . $victim, $now);
        return ["reputationHit" => -15, "grudge" => 40];
    }

    // ---- Contextual memory (Checkpoint 2.2) -----------------------------
    // Holder -> subject records with importance/confidence/source/age.
    // NO universal memory: a record exists only for holders who witnessed,
    // verified, or were told by someone they may or may not trust.
    public const SOURCE_CONFIDENCE = ["witnessed"=>1.0,"verified"=>0.95,"trusted_report"=>0.75,"rumour"=>0.45,"unverified"=>0.25];
    public const KIND_WEIGHT = ["scam"=>-60,"betrayal"=>-70,"attack"=>-35,"theft"=>-45,"broken_promise"=>-30,"help"=>25,"war_help"=>40,"trade_ok"=>12,"promise_kept"=>18,"returned_item"=>15,"defended"=>30,"gift"=>10];

    public function recordContextual(string $holder,string $subject,string $kind,string $source,int $amount,int $now,string $detail="") : void{
        if($holder===$subject||$holder===""||$subject===""){return;}
        $conf=self::SOURCE_CONFIDENCE[$source]??0.25;
        $importance=min(100,abs(self::KIND_WEIGHT[$kind]??10)+( $amount>=50000?20:($amount>=10000?10:0)));
        $this->state["contextual"][$holder][$subject][]=["kind"=>$kind,"source"=>$source,"confidence"=>$conf,"importance"=>$importance,"amount"=>$amount,"at"=>$now,"detail"=>$detail];
        $list=&$this->state["contextual"][$holder][$subject];
        if(count($list)>60){$list=array_slice($list,-60);}
        unset($list);
        $this->save();
    }

    /** Decayed, confidence-weighted opinion -100..100. Unknown subject = 0 (neutral, not hated). */
    public function opinionOf(string $holder,string $subject,int $now) : float{
        $score=0.0;
        foreach($this->state["contextual"][$holder][$subject]??[] as $r){
            $ageDays=max(0,($now-(int)$r["at"])/86400);
            // Serious betrayals decay slowly (half-life ~60d), minor slowly too but faster.
            $halfLife=((int)$r["importance"]>=50)?60.0:21.0;
            $decay=pow(0.5,$ageDays/$halfLife);
            $score+=(self::KIND_WEIGHT[$r["kind"]]??0)*(float)$r["confidence"]*$decay;
        }
        return max(-100.0,min(100.0,$score));
    }

    public function knowsAbout(string $holder,string $subject) : bool{
        return !empty($this->state["contextual"][$holder][$subject]);
    }

    /**
     * Real trade consequences of memory. Returns terms the live trade
     * layer must honour: refuse / escrow_only / upfront / price multiplier.
     * A witnessed scam refuses direct trade; rumour alone only cautions.
     */
    public function tradeTerms(string $holder,string $subject,int $now) : array{
        $opinion=$this->opinionOf($holder,$subject,$now);
        $worst=null;
        foreach($this->state["contextual"][$holder][$subject]??[] as $r){
            if(in_array($r["kind"],["scam","betrayal"],true)&&(float)$r["confidence"]>=0.9){$worst=$r;}
        }
        if($worst!==null && $opinion<=-25){return ["mode"=>"refuse_direct","price_multiplier"=>1.5,"opinion"=>$opinion,"reason"=>"remembered ".$worst["kind"]." (".$worst["source"].")"];}
        if($opinion<=-35){return ["mode"=>"escrow_only","price_multiplier"=>1.3,"opinion"=>$opinion,"reason"=>"bad history"];}
        if($opinion<=-12){return ["mode"=>"upfront","price_multiplier"=>1.15,"opinion"=>$opinion,"reason"=>"caution from reports"];}
        if($opinion>=40){return ["mode"=>"trusted","price_multiplier"=>0.9,"opinion"=>$opinion,"reason"=>"proven ally"];}
        if($opinion>=15){return ["mode"=>"friendly","price_multiplier"=>0.95,"opinion"=>$opinion,"reason"=>"good history"];}
        return ["mode"=>"normal","price_multiplier"=>1.0,"opinion"=>$opinion,"reason"=>"no strong history"];
    }

    /**
     * Tell allies what holder knows about subject. Each ally weighs the
     * report by how much it trusts the teller (its opinion of holder):
     * trusted teller -> trusted_report, stranger -> rumour/unverified.
     * Returns allies who newly learned. Non-allies learn nothing.
     */
    public function warnAllies(string $holder,string $subject,array $allyIds,int $now) : array{
        $records=$this->state["contextual"][$holder][$subject]??[];
        if($records===[]){return [];}
        $worst=$records[0];
        foreach($records as $r){if((self::KIND_WEIGHT[$r["kind"]]??0)<(self::KIND_WEIGHT[$worst["kind"]]??0)){$worst=$r;}}
        $learned=[];
        foreach($allyIds as $ally){
            if($ally===$holder||$ally===$subject){continue;}
            $trust=$this->opinionOf($ally,$holder,$now);
            $source=$trust>=20?"trusted_report":($trust>=-10?"rumour":"unverified");
            $already=$this->knowsAbout($ally,$subject);
            $this->recordContextual($ally,$subject,(string)$worst["kind"],$source,(int)$worst["amount"],$now,"told by ".$holder);
            if(!$already){$learned[]=$ally;}
        }
        return $learned;
    }

    /** Retaliation appetite 0..100 from memory + revenge trait (0..1). */
    public function retaliationDrive(string $holder,string $subject,float $revengeTrait,int $now) : float{
        $opinion=$this->opinionOf($holder,$subject,$now);
        if($opinion>=0){return 0.0;}
        return min(100.0,abs($opinion)*(0.4+0.6*max(0.0,min(1.0,$revengeTrait))));
    }
}
