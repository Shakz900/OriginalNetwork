<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Hireable AI mercenaries — chunk 2. The wiki publishes no mercenary
 * system (no wiki page exists), so the design is delegated to this plugin
 * and recorded here; it mirrors SpyService's contract model exactly so the
 * two systems stay consistent.
 *
 * Classes (cost = hire fee + wage per hour, duration in hours):
 * - grunt:     $15,000 + $2,000/h,  2h, melee fighter
 * - archer:    $25,000 + $3,000/h,  4h, bow fighter
 * - guardian:  $40,000 + $4,000/h,  6h, defensive, protects the employer's
 *              base / escorts the employer's members
 * - berserker: $50,000 + $6,000/h,  4h, high damage, low self-preservation
 *
 * Loyalty 0–100, starts at 70. It rises +5 per contract hour survived and
 * +10 per war/fight won while hired, falls −15 when the employer lets the
 * mercenary's health drop below 25% without support, −10 per unpaid wage
 * tick, and −20 when the employer breaks an agreement with the
 * mercenary's home faction. At loyalty < 30 a mercenary may betray: each
 * hour a betrayal roll is made against (30 − loyalty)%; a betrayal means
 * the mercenary defects to the employer's current enemy (or deserts with
 * its gear if there is no enemy), is recorded in the faction history, and
 * costs the employer reputation in the unified reputation system.
 *
 * Mercenaries are NOT faction members: they do not count for faction
 * power, member caps, or /f top. They do count as fighters in faction
 * wars and derp fights, and their kills are credited to the employer.
 * Wages are paid from the employer's real faction bank (the live layer
 * calls EconomyService::debitFactionBankById); this service only records
 * what is owed so a wage can never be invented out of thin air.
 *
 * Pure except for the JSON store; covered by tests/chunk2.php.
 */
final class MercenaryService{
    /** @var array<string, array{fee: int, wagePerHour: int, maxHours: int, role: string, damage: float, health: float}> */
    public const CLASSES = [
        "grunt"     => ["fee" => 15000, "wagePerHour" => 2000, "maxHours" => 2,  "role" => "melee",    "damage" => 1.0, "health" => 20.0],
        "archer"    => ["fee" => 25000, "wagePerHour" => 3000, "maxHours" => 4,  "role" => "ranged",   "damage" => 0.9, "health" => 16.0],
        "guardian"  => ["fee" => 40000, "wagePerHour" => 4000, "maxHours" => 6,  "role" => "defence",  "damage" => 0.8, "health" => 40.0],
        "berserker" => ["fee" => 50000, "wagePerHour" => 6000, "maxHours" => 4,  "role" => "assault",  "damage" => 1.8, "health" => 14.0],
    ];
    public const START_LOYALTY = 70;
    public const BETRAYAL_LOYALTY_LINE = 30;
    /** A mercenary may hold at most this many simultaneous contracts. */
    public const MAX_ACTIVE_PER_FACTION = 5;

    /** @var array{version: int, nextId: int, contracts: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "nextId" => 1, "contracts" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["contracts"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "nextId" => 1, "contracts" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist mercenary state."); }
    }

    /** Total upfront cost: hire fee + wage for the full contract. */
    public static function totalCost(string $class, int $hours) : ?int{
        $def = self::CLASSES[$class] ?? null;
        if($def === null){ return null; }
        $hours = max(1, min($def["maxHours"], $hours));
        return $def["fee"] + $def["wagePerHour"] * $hours;
    }

    /** Wage owed so far for a contract, by elapsed whole hours. */
    public static function wagesOwed(array $contract, int $now) : int{
        $def = self::CLASSES[$contract["class"]] ?? null;
        if($def === null){ return 0; }
        $elapsedHours = max(0, intdiv(max(0, $now - (int)($contract["hiredAt"] ?? $now)), 3600));
        $contractHours = min($elapsedHours, (int)($contract["hours"] ?? 0));
        return $def["wagePerHour"] * $contractHours;
    }

    /**
     * Hire a mercenary. Returns the contract id, or 0 when the class is
     * unknown, the hours exceed the class maximum, or the faction already
     * has the maximum number of active mercenaries. The caller must debit
     * the real faction bank for totalCost() BEFORE calling this — the
     * contract is only recorded after payment, so money can never be
     * created by hiring.
     */
    public function hire(string $employerFaction, string $class, int $hours, string $homeFaction, ?int $now = null) : int{
        $def = self::CLASSES[$class] ?? null;
        if($def === null || $hours < 1 || $hours > $def["maxHours"]){ return 0; }
        if(count($this->activeFor($employerFaction)) >= self::MAX_ACTIVE_PER_FACTION){ return 0; }
        $now ??= time();
        $id = $this->state["nextId"]++;
        $this->state["contracts"][$id] = [
            "id" => $id, "employer" => $employerFaction, "class" => $class,
            "home" => $homeFaction, "hours" => $hours,
            "hiredAt" => $now, "expiresAt" => $now + $hours * 3600,
            "loyalty" => self::START_LOYALTY, "status" => "active",
            "kills" => 0, "fightsWon" => 0, "betrayed" => false,
            // Wage escrow (Stage D): the caller already debited
            // totalCost() from the real vault. That money is held
            // against this contract: fee earned at signing, wages
            // settle hour by hour exactly once, unearned wages are
            // refundable on early termination — never created,
            // never paid twice, never silently kept.
            "escrow_total" => (int)self::totalCost($class, $hours),
            "fee" => $def["fee"], "wage_per_hour" => $def["wagePerHour"],
            "wages_paid" => 0, "refund_due" => 0, "settled_hours" => 0,
        ];
        $this->save();
        return $id;
    }

    /** @return array<int, array<string, mixed>> active contracts for a faction. */
    public function activeFor(string $employerFaction) : array{
        $out = [];
        foreach($this->state["contracts"] as $c){
            if($c["employer"] === $employerFaction && $c["status"] === "active"){ $out[] = $c; }
        }
        return $out;
    }

    public function getContract(int $id) : ?array{
        return $this->state["contracts"][$id] ?? null;
    }

    /** Record a fight outcome: wins raise loyalty, kills are credited. */
    public function recordFight(int $id, bool $won, int $kills, ?int $now = null) : bool{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null || $c["status"] !== "active"){ return false; }
        $c["kills"] += max(0, $kills);
        if($won){ $c["fightsWon"]++; $c["loyalty"] = min(100, $c["loyalty"] + 10); }
        $this->state["contracts"][$id] = $c;
        $this->save();
        return true;
    }

    /** Employer left the mercenary unsupported at low health: loyalty −15. */
    public function recordAbandoned(int $id) : bool{
        return $this->adjustLoyalty($id, -15);
    }

    /** Employer broke an agreement with the mercenary's home faction: −20. */
    public function recordBrokenAgreement(int $id) : bool{
        return $this->adjustLoyalty($id, -20);
    }

    public function adjustLoyalty(int $id, int $delta) : bool{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null){ return false; }
        $c["loyalty"] = max(0, min(100, $c["loyalty"] + $delta));
        $this->state["contracts"][$id] = $c;
        $this->save();
        return true;
    }

    /**
     * Hourly betrayal check. Only mercenaries below the loyalty line can
     * betray; the chance is (30 − loyalty)% per hour. $roll is 0–99.
     * Returns "betrayed", "loyal" or "not_active".
     */
    public function betrayalRoll(int $id, float $roll, ?string $enemyFaction = null) : string{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null || $c["status"] !== "active"){ return "not_active"; }
        $chance = max(0, self::BETRAYAL_LOYALTY_LINE - (int)$c["loyalty"]);
        if($chance <= 0 || $roll >= $chance){ return "loyal"; }
        $c["status"] = "betrayed";
        $c["betrayed"] = true;
        $c["defectedTo"] = $enemyFaction;
        $this->state["contracts"][$id] = $c;
        $this->save();
        return "betrayed";
    }

    /**
     * Settle accrued wages from escrow, exactly once per elapsed
     * hour. Returns the amount newly paid out by this call (0 when
     * nothing new accrued or already settled). Idempotent: calling
     * again at the same time pays nothing more.
     */
    public function settleWages(int $id, int $now) : int{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null){ return 0; }
        $owed = self::wagesOwed($c, $now);
        $already = (int)($c["wages_paid"] ?? 0);
        $due = max(0, $owed - $already);
        if($due === 0){ return 0; }
        $c["wages_paid"] = $already + $due;
        $def = self::CLASSES[$c["class"]] ?? null;
        $c["settled_hours"] = $def !== null && $def["wagePerHour"] > 0
            ? intdiv((int)$c["wages_paid"], $def["wagePerHour"]) : 0;
        $this->state["contracts"][$id] = $c;
        $this->save();
        return $due;
    }

    /** Unearned escrow refundable if the contract ended at $now. */
    public static function refundDue(array $contract, int $now) : int{
        $escrow = (int)($contract["escrow_total"] ?? 0);
        if($escrow <= 0){ return 0; }
        $earned = (int)($contract["fee"] ?? 0) + self::wagesOwed($contract, $now);
        return max(0, $escrow - $earned);
    }

    /** End a contract early. The employer still owes wages accrued so far. */
    public function terminate(int $id, int $now, string $reason = "terminated") : ?int{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null || $c["status"] !== "active"){ return null; }
        $owed = self::wagesOwed($c, $now);
        $this->settleWages($id, $now);
        $c = $this->state["contracts"][$id];
        $c["status"] = $reason;
        $c["endedAt"] = $now;
        $c["wagesOwed"] = $owed;
        // Unearned wages stay accounted as refund_due for the caller
        // to credit back to the employer vault — recorded, not lost.
        $c["refund_due"] = self::refundDue($c, $now);
        $this->state["contracts"][$id] = $c;
        $this->save();
        return $owed;
    }

    /** Expire finished contracts; returns the number expired. */
    public function prune(?int $now = null) : int{
        $now ??= time();
        $expired = 0;
        foreach($this->state["contracts"] as $id => $c){
            if($c["status"] === "active" && $now >= (int)($c["expiresAt"] ?? $now)){
                // Full term served: settle every wage hour from escrow.
                $this->settleWages((int)$id, $now);
                $this->state["contracts"][$id]["status"] = "expired";
                $this->state["contracts"][$id]["endedAt"] = $now;
                $this->state["contracts"][$id]["refund_due"] = 0;
                $expired++;
            }
        }
        if($expired > 0){ $this->save(); }
        return $expired;
    }

    /**
     * Self-interest (Checkpoint 2.1): a mercenary is not a faction bot
     * with a different name. Traits are deterministic per mercenary
     * identity (class + home + employer seed) so the same mercenary
     * behaves consistently, never randomly per roll.
     *
     * @return array{greed: float, caution: float, loyaltyTrait: float} each 0..1
     */
    public static function traits(string $class, string $homeFaction, string $employerFaction) : array{
        $seed = crc32($class . "|" . $homeFaction . "|" . $employerFaction);
        $pick = static fn(int $shift) : float => (($seed >> $shift) & 0xFF) / 255.0;
        // Class flavour biases the seed: berserkers are reckless, guardians loyal.
        $caution = $pick(0);
        $loyalty = $pick(8);
        if($class === "berserker"){ $caution *= 0.35; }
        if($class === "guardian"){ $loyalty = min(1.0, $loyalty + 0.35); $caution = min(1.0, $caution + 0.2); }
        if($class === "archer"){ $caution = min(1.0, $caution + 0.15); }
        return ["greed" => $pick(16), "caution" => $caution, "loyaltyTrait" => $loyalty];
    }

    /**
     * Evaluate a contract offer. $risk 0..1 (how dangerous / likely the
     * employer is to lose), $employerRep 0..1 (reputation for paying and
     * not abandoning hires). Returns accept, or counter with the price
     * demanded, or refuse when no sane price covers the risk for this
     * mercenary. Greedy mercenaries demand more; cautious ones refuse
     * or price danger in; loyal ones discount for a good employer.
     *
     * @return array{decision: string, demanded: int, reason: string}
     */
    public static function evaluateOffer(string $class, int $hours, int $offeredPay, float $risk, float $employerRep, array $traits) : array{
        $base = self::totalCost($class, $hours);
        if($base === null){ return ["decision" => "refuse", "demanded" => 0, "reason" => "unknown class"]; }
        $risk = max(0.0, min(1.0, $risk));
        $employerRep = max(0.0, min(1.0, $employerRep));
        $greed = (float)($traits["greed"] ?? 0.5);
        $caution = (float)($traits["caution"] ?? 0.5);
        $loyalty = (float)($traits["loyaltyTrait"] ?? 0.5);
        if($risk > 0.85 && $caution > 0.6 && $loyalty < 0.7){
            return ["decision" => "refuse", "demanded" => 0, "reason" => "too dangerous — employer likely to lose"];
        }
        $multiplier = 1.0
            + $greed * 0.45
            + $caution * $risk * 0.8
            + (1.0 - $employerRep) * 0.35
            - $loyalty * $employerRep * 0.25;
        $demanded = (int)ceil($base * max(0.8, $multiplier));
        if($offeredPay >= $demanded){
            return ["decision" => "accept", "demanded" => $demanded, "reason" => "pay covers risk"];
        }
        return ["decision" => "counter", "demanded" => $demanded, "reason" => $greed > 0.65 ? "greedy — wants more" : "pay does not cover the risk"];
    }

    /**
     * Mid-contract self-preservation: retreat threshold rises with
     * caution and falls with loyalty; a disloyal mercenary at critical
     * health abandons instead of dying for the employer.
     */
    public static function combatDecision(float $healthRatio, int $loyalty, array $traits) : string{
        $caution = (float)($traits["caution"] ?? 0.5);
        $loyaltyTrait = (float)($traits["loyaltyTrait"] ?? 0.5);
        if($healthRatio < 0.25 && $loyalty < self::BETRAYAL_LOYALTY_LINE && $loyaltyTrait < 0.5){
            return "abandon";
        }
        $retreatAt = 0.15 + $caution * 0.3 - $loyaltyTrait * 0.1;
        if($healthRatio < $retreatAt){ return "retreat"; }
        if($healthRatio < 0.55){ return "heal"; }
        return "fight";
    }

    /** @return array<int, array<string, mixed>> every contract ever recorded. */
    public function allContracts() : array{
        return array_values($this->state["contracts"]);
    }
}
