<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Faction Shield storage: faction id => shield start minute (0–1439).
 * Pure except for the JSON file (no PocketMine dependency). A faction
 * that never configured a start time uses
 * FactionShieldRules::DEFAULT_START_MINUTE (midnight) — see the rules
 * class for the reasoning.
 *
 * The live layer (FactionTerritoryService / CannoningService /
 * FactionCommand) supplies the claim type + claimed_at for a chunk and
 * asks this service whether that claim is protected right now.
 */
final class FactionShieldService{
    /** @var array{version: int, shields: array<string, int>} */
    private array $state = ["version" => 1, "shields" => []];

    public function __construct(private string $path){ $this->load(); }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["shields"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist faction shield data."); }
    }

    public function isConfigured(string $factionId): bool{
        return isset($this->state["shields"][$factionId]);
    }

    /** Shield start minute for a faction (configured value, or the midnight default). */
    public function getStartMinute(string $factionId): int{
        return (int)($this->state["shields"][$factionId] ?? FactionShieldRules::DEFAULT_START_MINUTE);
    }

    /**
     * Set the daily shield start minute. False (and nothing saved) when
     * the faction is inside the reconfiguration lockout (1h before until
     * 1h after the window).
     */
    public function setStartMinute(string $factionId, int $minute, ?int $now = null): bool{
        $now ??= time();
        $minute = max(0, min(1439, $minute));
        if(!FactionShieldRules::canReconfigure($this->getStartMinute($factionId), $now)){ return false; }
        $this->state["shields"][$factionId] = $minute;
        $this->save();
        return true;
    }

    public function isShieldActive(string $factionId, ?int $now = null): bool{
        return FactionShieldRules::isShieldActive($this->getStartMinute($factionId), $now ?? time());
    }

    /** Explosion protection for one claim (8h window, base/core, created before the window). */
    public function isExplosionProtected(string $factionId, string $claimType, int $claimedAt, ?int $now = null): bool{
        return FactionShieldRules::isClaimProtected($claimType, $claimedAt, $this->getStartMinute($factionId), $now ?? time());
    }

    /** Custom-block / spawner protection for one claim (extended ±1h window). */
    public function isValuableProtected(string $factionId, string $claimType, int $claimedAt, ?int $now = null): bool{
        return FactionShieldRules::isValuableProtected($claimType, $claimedAt, $this->getStartMinute($factionId), $now ?? time());
    }

    /** @return array{configured: bool, start_minute: int, active: bool, window_start: ?int, window_end: ?int, next_start: int, can_reconfigure: bool} */
    public function status(string $factionId, ?int $now = null): array{
        $now ??= time();
        $startMinute = $this->getStartMinute($factionId);
        $window = FactionShieldRules::activeWindow($startMinute, $now);
        return [
            "configured" => $this->isConfigured($factionId),
            "start_minute" => $startMinute,
            "active" => $window !== null,
            "window_start" => $window["start"] ?? null,
            "window_end" => $window["end"] ?? null,
            "next_start" => FactionShieldRules::nextWindowStart($startMinute, $now),
            "can_reconfigure" => FactionShieldRules::canReconfigure($startMinute, $now),
        ];
    }
}
