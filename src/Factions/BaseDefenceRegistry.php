<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * JSON store for base-defence counts, so BaseDefenceRules caps can be
 * enforced at placement time instead of only in staff review.
 *
 * - Reverse layers are counted per faction per world (one base per
 *   faction per world): key "world:factionId" -> layer count.
 * - Sand walls are counted per chunk and per faction: key
 *   "world:chunkX:chunkZ" -> factionId, so the 1-per-chunk rule is a
 *   lookup and the 20-total rule is a count of the faction's walls.
 *
 * Counts are recorded when a placement is ALLOWED (the caller checks
 * BaseDefenceRules first, then records). Removal is explicit: when a
 * reverse layer / sand wall is broken or unclaimed, the caller removes
 * it so the count frees up again. This store never scans the world —
 * it trusts the placement/break hooks that feed it (see the wiring
 * snippet in docs/BASE-DEFENCE-UPGRADES-2026-12-11.md).
 *
 * Pure except for the JSON store; covered by tests/base-upgrades.php.
 */
final class BaseDefenceRegistry{
    /** @var array{version: int, reverse_layers: array<string, int>, reverse_layer_levels: array<string, int>, sand_walls: array<string, string>} */
    private array $state = ["version" => 1, "reverse_layers" => [], "reverse_layer_levels" => [], "sand_walls" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["reverse_layers"] ?? null) || !is_array($decoded["sand_walls"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "reverse_layers" => [], "reverse_layer_levels" => [], "sand_walls" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist base defence state."); }
    }

    public static function baseKey(string $world, string $factionId) : string{
        return $world . ":" . $factionId;
    }

    public static function chunkKey(string $world, int $chunkX, int $chunkZ) : string{
        return $world . ":" . $chunkX . ":" . $chunkZ;
    }

    /** Reverse layers already recorded for this faction's base in this world. */
    public function reverseLayerCount(string $world, string $factionId) : int{
        return max(0, (int)($this->state["reverse_layers"][self::baseKey($world, $factionId)] ?? 0));
    }

    /** Y levels already recorded as reverse layers for this base. A layer IS one Y level: two disconnected obsidian planes at the same Y are one layer, planes at different Y are different layers. */
    public function reverseLayerLevels(string $world, string $factionId) : array{
        $levels = $this->state["reverse_layer_levels"][self::baseKey($world, $factionId)] ?? [];
        return is_array($levels) ? array_values(array_map("intval", $levels)) : [];
    }

    /**
     * Record one more reverse layer for the base. Returns the new count.
     * When $y is given, a Y level already recorded is NOT counted again —
     * extending an existing layer is free; only a new Y level consumes a slot.
     */
    public function recordReverseLayer(string $world, string $factionId, ?int $y = null) : int{
        $key = self::baseKey($world, $factionId);
        if($y !== null){
            $levels = $this->reverseLayerLevels($world, $factionId);
            if(in_array($y, $levels, true)){ return $this->reverseLayerCount($world, $factionId); }
            $levels[] = $y;
            $this->state["reverse_layer_levels"][$key] = $levels;
        }
        $count = $this->reverseLayerCount($world, $factionId) + 1;
        $this->state["reverse_layers"][$key] = $count;
        $this->save();
        return $count;
    }

    /** A reverse layer was removed: free one slot, never below zero. With $y, only that Y level is freed. */
    public function removeReverseLayer(string $world, string $factionId, ?int $y = null) : int{
        $key = self::baseKey($world, $factionId);
        if($y !== null){
            $levels = $this->reverseLayerLevels($world, $factionId);
            if(!in_array($y, $levels, true)){ return $this->reverseLayerCount($world, $factionId); }
            $levels = array_values(array_filter($levels, static fn(int $level) : bool => $level !== $y));
            if($levels === []){ unset($this->state["reverse_layer_levels"][$key]); }else{ $this->state["reverse_layer_levels"][$key] = $levels; }
        }
        $count = max(0, $this->reverseLayerCount($world, $factionId) - 1);
        if($count === 0){ unset($this->state["reverse_layers"][$key]); }else{ $this->state["reverse_layers"][$key] = $count; }
        $this->save();
        return $count;
    }

    /** Sand walls already recorded in this exact chunk (0 or 1). */
    public function sandWallsInChunk(string $world, int $chunkX, int $chunkZ) : int{
        return isset($this->state["sand_walls"][self::chunkKey($world, $chunkX, $chunkZ)]) ? 1 : 0;
    }

    /** Total sand walls recorded for a faction across all worlds/chunks. */
    public function sandWallTotal(string $factionId) : int{
        $total = 0;
        foreach($this->state["sand_walls"] as $owner){
            if($owner === $factionId){ ++$total; }
        }
        return $total;
    }

    /** Record a sand wall in this chunk for this faction. Returns false when the chunk already has one. */
    public function recordSandWall(string $world, int $chunkX, int $chunkZ, string $factionId) : bool{
        $key = self::chunkKey($world, $chunkX, $chunkZ);
        if(isset($this->state["sand_walls"][$key])){ return false; }
        $this->state["sand_walls"][$key] = $factionId;
        $this->save();
        return true;
    }

    /** A sand wall was removed or its chunk unclaimed: free the chunk. */
    public function removeSandWall(string $world, int $chunkX, int $chunkZ) : bool{
        $key = self::chunkKey($world, $chunkX, $chunkZ);
        if(!isset($this->state["sand_walls"][$key])){ return false; }
        unset($this->state["sand_walls"][$key]);
        $this->save();
        return true;
    }

    /** Drop every defence record for a faction (faction disbanded / base wiped). */
    public function releaseFaction(string $factionId) : void{
        $changed = false;
        foreach(array_keys($this->state["reverse_layers"]) as $key){
            if(str_ends_with((string)$key, ":" . $factionId)){ unset($this->state["reverse_layers"][(string)$key]); $changed = true; }
        }
        foreach(array_keys($this->state["reverse_layer_levels"] ?? []) as $key){
            if(str_ends_with((string)$key, ":" . $factionId)){ unset($this->state["reverse_layer_levels"][(string)$key]); $changed = true; }
        }
        foreach($this->state["sand_walls"] as $key => $owner){
            if($owner === $factionId){ unset($this->state["sand_walls"][(string)$key]); $changed = true; }
        }
        if($changed){ $this->save(); }
    }
}
