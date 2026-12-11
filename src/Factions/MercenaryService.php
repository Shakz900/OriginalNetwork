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

    /** End a contract early. The employer still owes wages accrued so far. */
    public function terminate(int $id, int $now, string $reason = "terminated") : ?int{
        $c = $this->state["contracts"][$id] ?? null;
        if($c === null || $c["status"] !== "active"){ return null; }
        $owed = self::wagesOwed($c, $now);
        $c["status"] = $reason;
        $c["endedAt"] = $now;
        $c["wagesOwed"] = $owed;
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
                $this->state["contracts"][$id]["status"] = "expired";
                $this->state["contracts"][$id]["endedAt"] = $now;
                $expired++;
            }
        }
        if($expired > 0){ $this->save(); }
        return $expired;
    }

    /** @return array<int, array<string, mixed>> every contract ever recorded. */
    public function allContracts() : array{
        return array_values($this->state["contracts"]);
    }
}
