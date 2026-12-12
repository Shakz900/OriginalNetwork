<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * CosmicPE Raid Status — changelog 2024-10-24 (the only dated source; the
 * Raiding page calls the same thing a "Raid Session" without a duration,
 * so the changelog's 15 minutes is used and the two terms are treated as
 * the same mechanic).
 *
 * Wiki facts: "If an enemy shoots a TNT in your faction's claim, the claim
 * will be on 'Raid Status' for 15 minutes. While on 'Raid Status' you
 * cannot use Gen Buckets in that claim. Additionally, you cannot unclaim
 * claims that have an active 'Raid Status'." You MAY still place and break
 * blocks in a claim on Raid Status.
 *
 * Related changelog rules (2026-04-04): logging out in an enemy raid claim
 * immediately teleports the player to spawn. Raiding Guide: no teleporting
 * to claims under raid (no /f home, /f warp, /tpa to a raided claim).
 *
 * This is NOT a standalone siege system and it is NOT the raid-claim
 * expiry in FactionTerritoryService (raid claims expire after 8 hours —
 * a different concept, kept separate). Raid Status is a 15-minute status
 * on a single claim, triggered by enemy TNT entering it.
 *
 * Pure except for the JSON store; covered by tests/chunk2.php.
 */
final class RaidStatusService{
    public const DURATION_SECONDS = 900; // 15 minutes

    /** @var array{version: int, statuses: array<string, array<string, mixed>>, spawn_on_join: array<string, int>} */
    private array $state = ["version" => 1, "statuses" => [], "spawn_on_join" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["statuses"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "statuses" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist raid status state."); }
    }

    public static function claimKey(string $world, int $chunkX, int $chunkZ) : string{
        return $world . ":" . $chunkX . ":" . $chunkZ;
    }

    /**
     * Enemy TNT entered a claim: start (or refresh) Raid Status for
     * 15 minutes from $now. Returns the expiry timestamp.
     */
    public function trigger(string $world, int $chunkX, int $chunkZ, string $victimFaction, string $attackerFaction, ?int $now = null) : int{
        $now ??= time();
        $key = self::claimKey($world, $chunkX, $chunkZ);
        $expires = $now + self::DURATION_SECONDS;
        $this->state["statuses"][$key] = [
            "world" => $world, "chunkX" => $chunkX, "chunkZ" => $chunkZ,
            "faction" => $victimFaction, "attacker" => $attackerFaction,
            "triggeredAt" => $now, "expiresAt" => $expires,
        ];
        $this->save();
        return $expires;
    }

    public function isActive(string $world, int $chunkX, int $chunkZ, ?int $now = null) : bool{
        $now ??= time();
        $s = $this->state["statuses"][self::claimKey($world, $chunkX, $chunkZ)] ?? null;
        return $s !== null && $now < (int)($s["expiresAt"] ?? 0);
    }

    /** Seconds of Raid Status remaining on a claim, 0 when none. */
    public function remaining(string $world, int $chunkX, int $chunkZ, ?int $now = null) : int{
        $now ??= time();
        $s = $this->state["statuses"][self::claimKey($world, $chunkX, $chunkZ)] ?? null;
        if($s === null){ return 0; }
        return max(0, (int)$s["expiresAt"] - $now);
    }

    /** Gen Buckets are blocked in a claim on Raid Status. */
    public function canUseGenBucket(string $world, int $chunkX, int $chunkZ, ?int $now = null) : bool{
        return !$this->isActive($world, $chunkX, $chunkZ, $now);
    }

    /** Claims on Raid Status cannot be unclaimed. */
    public function canUnclaim(string $world, int $chunkX, int $chunkZ, ?int $now = null) : bool{
        return !$this->isActive($world, $chunkX, $chunkZ, $now);
    }

    /** Placing and breaking blocks IS allowed during Raid Status (wiki). */
    public static function canPlaceOrBreakBlocks() : bool{ return true; }

    /** No teleporting into a claim on Raid Status (/f home, /f warp, /tpa). */
    public function canTeleportTo(string $world, int $chunkX, int $chunkZ, ?int $now = null) : bool{
        return !$this->isActive($world, $chunkX, $chunkZ, $now);
    }

    /** Logging out in an enemy raid claim teleports the player to spawn. */
    public function logoutTeleportsToSpawn(bool $inEnemyRaidClaim) : bool{
        return $inEnemyRaidClaim;
    }

    /** Expire finished statuses; returns the number removed. */
    public function prune(?int $now = null) : int{
        $now ??= time();
        $removed = 0;
        foreach($this->state["statuses"] as $key => $s){
            if($now >= (int)($s["expiresAt"] ?? 0)){ unset($this->state["statuses"][$key]); $removed++; }
        }
        if($removed > 0){ $this->save(); }
        return $removed;
    }

    /** Player logged out in an enemy raided claim: send to spawn on join. */
    public function markSpawnOnJoin(string $uuid) : void{
        $this->state["spawn_on_join"][$uuid] = time();
        $this->save();
    }

    /** True (once) if the player must be sent to spawn on this join. */
    public function consumeSpawnOnJoin(string $uuid) : bool{
        if(!isset($this->state["spawn_on_join"][$uuid])){ return false; }
        unset($this->state["spawn_on_join"][$uuid]);
        $this->save();
        return true;
    }

    /** @return array<int, array<string, mixed>> currently active statuses. */
    public function activeStatuses(?int $now = null) : array{
        $now ??= time();
        $out = [];
        foreach($this->state["statuses"] as $s){
            if($now < (int)($s["expiresAt"] ?? 0)){ $out[] = $s; }
        }
        return $out;
    }
}
