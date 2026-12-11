<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Runtime combat state for Titan Attributes (Atlas banking, Prometheus
 * hits-taken, Kronos Rage stacks). Pure PHP, no PocketMine dependency: the
 * combat listener owns one instance and feeds it hit / damage-taken events.
 */
final class CosmicTitanState{
    /** @var array<string, int> uuid => swings since last Atlas release */
    private array $atlasSwings = [];
    /** @var array<string, float> uuid => banked Atlas damage */
    private array $atlasBank = [];
    /** @var array<string, int> uuid => damage events taken since last attack */
    private array $hitsTaken = [];
    /** @var array<string, int> uuid => unix time of the last hit taken */
    private array $lastHitTakenAt = [];
    /** @var array<string, int> uuid => Kronos Rage stacks (see CosmicTitanAttributeCatalog::RAGE_*) */
    private array $rageStacks = [];

    /**
     * Atlas (Compound Punishment): bank a fraction of this swing's damage;
     * every atlasInterval(level)th swing, release the bank on top of the
     * swing's full damage. Returns the damage this swing actually deals.
     */
    public function atlasSwing(string $uuid, int $level, float $damage): float{
        $swings = ($this->atlasSwings[$uuid] ?? 0) + 1;
        $bank = $this->atlasBank[$uuid] ?? 0.0;
        if($swings >= CosmicTitanAttributeCatalog::atlasInterval($level)){
            $this->atlasSwings[$uuid] = 0;
            $this->atlasBank[$uuid] = 0.0;
            return $damage + $bank;
        }
        $fraction = CosmicTitanAttributeCatalog::atlasBankFraction($level);
        $this->atlasSwings[$uuid] = $swings;
        $this->atlasBank[$uuid] = $bank + $damage * $fraction;
        return $damage * (1.0 - $fraction);
    }

    public function recordHitTaken(string $uuid, int $now): void{
        $this->hitsTaken[$uuid] = ($this->hitsTaken[$uuid] ?? 0) + 1;
        $this->lastHitTakenAt[$uuid] = $now;
    }

    /**
     * Prometheus (Unstoppable Vengeance): multiplier from hits taken since
     * the attacker's last attack; the counter resets after each attack and
     * expires after PROMETHEUS_TIMEOUT_SECONDS without a hit.
     */
    public function prometheusMultiplier(string $uuid, int $level, int $now): float{
        $last = $this->lastHitTakenAt[$uuid] ?? 0;
        if($last !== 0 && $now - $last > CosmicTitanAttributeCatalog::PROMETHEUS_TIMEOUT_SECONDS){
            $this->hitsTaken[$uuid] = 0;
            return 1.0;
        }
        $multiplier = CosmicTitanAttributeCatalog::prometheusMultiplier($level, $this->hitsTaken[$uuid] ?? 0);
        $this->hitsTaken[$uuid] = 0;
        return $multiplier;
    }

    public function reset(string $uuid): void{
        unset($this->atlasSwings[$uuid], $this->atlasBank[$uuid], $this->hitsTaken[$uuid], $this->lastHitTakenAt[$uuid], $this->rageStacks[$uuid]);
    }

    // ----------------------------------------------------- Kronos (Rage) ---

    /** Current Rage stacks for a player (0 when they hold no Kronos sword). */
    public function rageStacks(string $uuid): int{
        return $this->rageStacks[$uuid] ?? 0;
    }

    /**
     * Kronos (Rage Rampant): landing a hit builds +1 Rage stack, capped at
     * RAGE_MAX_STACKS. Returns the new stack count.
     */
    public function gainRage(string $uuid): int{
        $stacks = min(CosmicTitanAttributeCatalog::RAGE_MAX_STACKS, ($this->rageStacks[$uuid] ?? 0) + 1);
        $this->rageStacks[$uuid] = $stacks;
        return $stacks;
    }

    /** Outgoing damage multiplier from the holder's current Rage stacks. */
    public function rageMultiplier(string $uuid): float{
        return CosmicTitanAttributeCatalog::rageMultiplier($this->rageStacks[$uuid] ?? 0);
    }

    /**
     * Kronos (Rage Rampant): taking damage does NOT fully clear Rage.
     * The holder retains kronosRetention(level) of their stacks (floored);
     * without Kronos the stacks clear entirely. Returns the stacks left.
     */
    public function applyDamageTakenToRage(string $uuid, ?int $kronosLevel): int{
        $stacks = $this->rageStacks[$uuid] ?? 0;
        if($stacks <= 0){ return 0; }
        if($kronosLevel === null){
            unset($this->rageStacks[$uuid]);
            return 0;
        }
        $kept = (int)floor($stacks * CosmicTitanAttributeCatalog::kronosRetention($kronosLevel));
        if($kept <= 0){ unset($this->rageStacks[$uuid]); return 0; }
        $this->rageStacks[$uuid] = $kept;
        return $kept;
    }

    /** Drop all Rage stacks (e.g. weapon swapped away from Kronos). */
    public function clearRage(string $uuid): void{
        unset($this->rageStacks[$uuid]);
    }
}
