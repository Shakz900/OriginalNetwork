<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use RuntimeException;

/**
 * Gear-performance memory — AI remembers what its gear DID, and learns.
 *
 * Every time an AI fights with a set it made, the outcome is recorded
 * against THAT set + its enchant combination: who it killed, how fast
 * (time-to-kill), damage dealt/taken, whether it survived, whether it
 * was outgeared. Real data from real fights, stored in
 * gear_memory.json — never invented.
 *
 * Learning: role scores are computed from the recorded fights. A set
 * that killed fast / dealt huge damage scores high as DAMAGE; a set
 * that kept its wearer alive scores high as TANK; a set that won bow
 * fights scores high as RANGER. When an AI wants a role, bestSetForRole()
 * picks the set its memory says works for that role. When no set has
 * fight data for a role, recommendedEnchants() falls back to the
 * catalogue-derived archetype lists (real enchant ids from
 * resources/cosmic-enchantments.json), so the AI still builds toward
 * the role — and the first fights with that build start teaching it.
 *
 * Set archetypes the AI understands:
 * - damage: high outgoing damage enchants.
 * - tank: high health / incoming-damage reduction (Overload/Godly
 *   Overload hearts, protection-style enchants).
 * - ranger: bow damage, Teleblock, Cringe, bow enchants.
 *
 * Scores (recorded in docs/LIVING-WORLD-2026-12-11.md):
 * damage score = winRate*100 + avgDamageDealt/50 - avgTtkSeconds
 * tank   score = survivalRate*100 + avgDamageTaken/50 - avgTtkSeconds
 * ranger score = winRate*100 + avgDamageDealt/50 - avgTtkSeconds
 *   (ranger uses bow-fight outcomes only; see recordFight $role)
 * All scores are clamped at 0. A set needs >= 1 recorded fight in a
 * role to be picked for that role.
 *
 * Pure except for the JSON store; covered by tests/living-world.php.
 */
final class GearMemoryService{
    /** Damage archetype enchant ids (catalogue). */
    public const DAMAGE_ENCHANTS = ["execute", "executioner", "deathbringer", "rage", "enrage", "berserker", "lifesteal", "demonic_lifesteal", "vampire", "vampiric", "cleave", "disarmor", "deadly_disarmor", "stormcaller", "divine_immolation", "blood_pact", "frostbite", "plague", "virus"];
    /** Tank archetype enchant ids (catalogue). */
    public const TANK_ENCHANTS = ["overload", "godly_overload", "guardians", "angelic", "immortal", "armored", "tank", "valor", "enlighted", "second_wind", "phoenix", "gears", "springs", "nature_wrath", "natures_wrath"];
    /** Ranger archetype enchant ids (catalogue). */
    public const RANGER_ENCHANTS = ["teleblock", "cringe", "snipe", "longbow", "arrow_lifesteal", "arrow_deflect", "trap", "smoke_bomb", "shockwave"];
    public const ROLES = ["damage", "tank", "ranger"];

    /** Fights kept per set (oldest dropped). */
    public const MAX_FIGHTS_PER_SET = 50;

    /** @var array{version: int, sets: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "sets" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["sets"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "sets" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist gear memory."); }
    }

    /** Register a set the AI made (enchants as catalogue ids). Idempotent. */
    public function registerSet(string $setId, array $enchants, string $madeBy, int $now, int $gearTier = 1) : void{
        if(isset($this->state["sets"][$setId])){ return; }
        $this->state["sets"][$setId] = [
            "enchants" => array_values(array_unique(array_map("strval", $enchants))),
            "madeBy" => $madeBy,
            "createdAt" => $now,
            "gearTier" => $gearTier,
            "fights" => [],
        ];
        $this->save();
    }

    public function set(string $setId) : ?array{ return $this->state["sets"][$setId] ?? null; }

    /** Add enchant ids to a set's recorded list (the AI climb enchants a piece — its memory grows with it). */
    public function addEnchantsToSet(string $setId, array $enchants) : void{
        if(!isset($this->state["sets"][$setId])){ return; }
        $merged = array_values(array_unique(array_merge((array)($this->state["sets"][$setId]["enchants"] ?? []), array_map("strval", $enchants))));
        $this->state["sets"][$setId]["enchants"] = $merged;
        $this->save();
    }

    /** Which archetype an enchant list leans toward (most matches win; ties: damage > tank > ranger). */
    public static function classifyEnchants(array $enchants) : string{
        $counts = ["damage" => 0, "tank" => 0, "ranger" => 0];
        foreach($enchants as $e){
            $e = strtolower((string)$e);
            if(in_array($e, self::DAMAGE_ENCHANTS, true)){ $counts["damage"]++; }
            if(in_array($e, self::TANK_ENCHANTS, true)){ $counts["tank"]++; }
            if(in_array($e, self::RANGER_ENCHANTS, true)){ $counts["ranger"]++; }
        }
        if($counts["damage"] >= $counts["tank"] && $counts["damage"] >= $counts["ranger"] && $counts["damage"] > 0){ return "damage"; }
        if($counts["tank"] >= $counts["ranger"] && $counts["tank"] > 0){ return "tank"; }
        if($counts["ranger"] > 0){ return "ranger"; }
        return "damage";
    }

    /** Enchant ids the AI builds toward for a role (no fight data yet). */
    public static function recommendedEnchants(string $role) : array{
        return match($role){
            "tank" => self::TANK_ENCHANTS,
            "ranger" => self::RANGER_ENCHANTS,
            default => self::DAMAGE_ENCHANTS,
        };
    }

    /**
     * Record one real fight with a set. $role is the role the set was
     * used as (damage/tank/ranger). $outgeared: the wearer fought someone
     * with a better gear tier — a win while outgeared counts double in
     * the win rate (the set overperformed).
     */
    public function recordFight(string $setId, string $role, bool $won, float $ttkSeconds, int $damageDealt, int $damageTaken, bool $survived, bool $outgeared, string $victim, int $now) : bool{
        $set = $this->state["sets"][$setId] ?? null;
        if($set === null || !in_array($role, self::ROLES, true)){ return false; }
        $set["fights"][] = [
            "role" => $role, "won" => $won, "ttk" => max(0.0, $ttkSeconds),
            "damageDealt" => max(0, $damageDealt), "damageTaken" => max(0, $damageTaken),
            "survived" => $survived, "outgeared" => $outgeared,
            "victim" => $victim, "at" => $now,
        ];
        if(count($set["fights"]) > self::MAX_FIGHTS_PER_SET){
            $set["fights"] = array_slice($set["fights"], -self::MAX_FIGHTS_PER_SET);
        }
        $this->state["sets"][$setId] = $set;
        $this->save();
        return true;
    }

    /** Role stats for a set, or null when it has no fights in that role. */
    public function roleStats(string $setId, string $role) : ?array{
        $set = $this->state["sets"][$setId] ?? null;
        if($set === null){ return null; }
        $fights = array_values(array_filter($set["fights"] ?? [], fn($f) => ($f["role"] ?? "") === $role));
        if($fights === []){ return null; }
        $n = count($fights);
        $wins = 0.0; $survived = 0; $dmg = 0; $taken = 0; $ttk = 0.0; $ttkMeasured = 0;
        foreach($fights as $f){
            // A win while outgeared counts double: the set overperformed.
            $wins += ($f["won"] ?? false) ? (($f["outgeared"] ?? false) ? 2.0 : 1.0) : 0.0;
            $survived += ($f["survived"] ?? false) ? 1 : 0;
            $dmg += (int)($f["damageDealt"] ?? 0);
            $taken += (int)($f["damageTaken"] ?? 0);
            // ttk = 0 means "unknown" (player kill in the set — the death
            // event carries no fight start). Unknown TTKs must not drag
            // the average toward instant kills.
            if((float)($f["ttk"] ?? 0.0) > 0.0){ $ttk += (float)$f["ttk"]; $ttkMeasured++; }
        }
        $denominator = 0.0;
        foreach($fights as $f){ $denominator += ($f["outgeared"] ?? false) ? 2.0 : 1.0; }
        return [
            "fights" => $n,
            "winRate" => $denominator > 0 ? $wins / $denominator : 0.0,
            "survivalRate" => $n > 0 ? $survived / $n : 0.0,
            "avgDamageDealt" => $n > 0 ? $dmg / $n : 0.0,
            "avgDamageTaken" => $n > 0 ? $taken / $n : 0.0,
            "avgTtk" => $ttkMeasured > 0 ? $ttk / $ttkMeasured : 0.0,
        ];
    }

    /** Learned score for a set in a role (0 when no fights in that role). */
    public function roleScore(string $setId, string $role) : float{
        $s = $this->roleStats($setId, $role);
        if($s === null){ return 0.0; }
        $score = match($role){
            "tank" => $s["survivalRate"] * 100.0 + $s["avgDamageTaken"] / 50.0 - $s["avgTtk"],
            default => $s["winRate"] * 100.0 + $s["avgDamageDealt"] / 50.0 - $s["avgTtk"],
        };
        return max(0.0, $score);
    }

    /** The set memory says works best for a role, or null when none has fight data for it. */
    public function bestSetForRole(string $role, array $candidateSetIds) : ?string{
        $best = null; $bestScore = 0.0;
        foreach($candidateSetIds as $id){
            $score = $this->roleScore((string)$id, $role);
            if($score > $bestScore){ $bestScore = $score; $best = (string)$id; }
        }
        return $best;
    }

    /** All set ids the AI has registered. */
    public function allSetIds() : array{ return array_keys($this->state["sets"]); }
}
