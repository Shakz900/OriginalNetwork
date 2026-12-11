<?php
declare(strict_types=1);

namespace Network\Core\Gear;


/**
 * Runtime trinket state: per-player cooldowns, active forcefields, EMP
 * immunity and EMP combat tags. Pure PHP with injectable time so the
 * cooldown maths is unit-testable; the listener owns one instance.
 */
final class CosmicTrinketState{
    private static ?self $shared = null;

    /** Runtime singleton shared by the trinket listener and the combat listener (forcefield checks). Unit tests use `new CosmicTrinketState()` directly. */
    public static function shared(): self{
        return self::$shared ??= new self();
    }

    /** @var array<string, array<string, int>> playerUuid => trinketId => usableAt unix */
    private array $cooldowns = [];
    /** @var array<string, int> playerUuid => forcefield expiry unix */
    private array $forcefields = [];
    /** @var array<string, int> playerUuid => EMP immunity expiry unix */
    private array $empImmune = [];
    /** @var array<string, int> playerUuid => combat-tag expiry unix */
    private array $combatTags = [];

    public function canUse(string $uuid, string $trinketId, int $now): bool{
        return $now >= ($this->cooldowns[$uuid][$trinketId] ?? 0);
    }

    public function cooldownRemaining(string $uuid, string $trinketId, int $now): int{
        return max(0, ($this->cooldowns[$uuid][$trinketId] ?? 0) - $now);
    }

    /** Record a use; returns false when still on cooldown. */
    public function use(string $uuid, string $trinketId, int $now): bool{
        if(!$this->canUse($uuid, $trinketId, $now)){ return false; }
        $def = CosmicSoulTrinketCatalog::get($trinketId);
        $this->cooldowns[$uuid][$trinketId] = $now + (int)($def["cooldown"] ?? 0);
        return true;
    }

    public function activateForcefield(string $uuid, int $now): void{
        $this->forcefields[$uuid] = $now + CosmicSoulTrinketCatalog::FORCEFIELD_DURATION_SECONDS;
    }

    public function hasForcefield(string $uuid, int $now): bool{
        return $now < ($this->forcefields[$uuid] ?? 0);
    }

    public function isEmpImmune(string $uuid, int $now): bool{
        return $now < ($this->empImmune[$uuid] ?? 0);
    }

    public function applyEmp(string $uuid, int $now): void{
        $this->empImmune[$uuid] = $now + CosmicSoulTrinketCatalog::EMP_IMMUNITY_SECONDS;
        $this->combatTags[$uuid] = $now + CosmicSoulTrinketCatalog::EMP_IMMUNITY_SECONDS;
    }

    public function isCombatTagged(string $uuid, int $now): bool{
        return $now < ($this->combatTags[$uuid] ?? 0);
    }
}
