<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Base defence rules — wiki: Faction Rules §3.2 + Base Building Guide §5.2/§5.4.
 *
 * Wiki facts (the ONLY numbers the wiki publishes):
 * - Main shell max 15x15 chunks; buffer extends up to 20 chunks from the
 *   base; base + buffer max 35x35 chunks.
 * - "Players are permitted to implement reverse layers between base floors
 *   (10 layers maximum, 1 block thick)."
 * - "Reverse layers (revs) is a layer inside a base that is located at the
 *   bottom of the base intended to prevent attackers from breaching from
 *   the bottom up. A faction can have a maximum of 10 reverse layers
 *   inside their base. Rev layers can be watered."
 * - "1x sand wall per chunk, a maximum of 20 in a maxed buffer."
 *   (Changelog 2024-10-24: "Reverse Layers are limited to 10 per base.
 *   Sand walls need to be limited to one per chunk. A total of 20 in max
 *   buffer!")
 * - "Base interiors are NOT permitted to have any typical base defences
 *   aside from reverse layers (revs)."
 *
 * The wiki never defines either structure in server-detectable terms —
 * that is why this was BLOCKED in WISHLIST-CHECKLIST.md §9. The
 * definitions below are PLUGIN DESIGN DECISIONS (2026-12-11), recorded
 * explicitly so staff can enforce them and the code can count them:
 *
 * REVERSE LAYER (rev): a horizontal layer, exactly 1 block thick, made
 * of obsidian, lying at or below the base's lowest floor level (Y <= the
 * base floor Y), inside the base shell (the faction's core/base claims).
 * Counted PER BASE (per faction, per world). A layer is one Y level of
 * obsidian spanning the base interior at/below the floor — a second
 * obsidian Y level below the floor is a second reverse layer. Obsidian
 * above the floor is ordinary wall/floor, not a rev.
 *
 * SAND WALL: a vertical plane of sand, exactly 1 block thick, standing
 * in the buffer zone (claimed land outside the main shell, within 20
 * chunks of it). Counted PER CHUNK: at most one sand wall may exist in
 * any single chunk, and at most 20 sand walls in total per faction
 * (one per chunk x a 20-chunk maxed buffer). A sand plane 2+ blocks
 * thick is NOT a sand wall under this definition — it is an illegal
 * buffer structure (staff call), not a second wall.
 *
 * Pure rules — no PocketMine types, no I/O. Counts come from
 * BaseDefenceRegistry (the JSON store that tracks what has been placed);
 * the live enforcement point is FactionTerritoryService::onPlace (see
 * docs/BASE-DEFENCE-UPGRADES-2026-12-11.md for the wiring snippet).
 */
final class BaseDefenceRules{
    /** Wiki: 10 reverse layers maximum per base. */
    public const MAX_REVERSE_LAYERS = 10;
    /** Wiki: 1 sand wall per chunk. */
    public const MAX_SAND_WALLS_PER_CHUNK = 1;
    /** Wiki: a maximum of 20 sand walls in a maxed buffer. */
    public const MAX_SAND_WALLS_TOTAL = 20;
    /** Wiki: main shell max 15x15 chunks. */
    public const SHELL_CHUNKS = 15;
    /** Wiki: buffer extends up to 20 chunks from the base. */
    public const BUFFER_CHUNKS = 20;

    /**
     * Is this block part of a reverse layer? Obsidian, 1 block thick by
     * definition (a layer is one Y level), at or below the base floor.
     * $blockName is the PocketMine block name ("Obsidian").
     */
    public static function isReverseLayer(string $blockName, int $y, int $baseFloorY) : bool{
        return strtolower(trim($blockName)) === "obsidian" && $y <= $baseFloorY;
    }

    /**
     * Is this structure a sand wall? Sand, exactly 1 block thick.
     * A thicker sand plane is not a sand wall (see class doc).
     */
    public static function isSandWall(string $blockName, int $thicknessBlocks) : bool{
        return strtolower(trim($blockName)) === "sand" && $thicknessBlocks === 1;
    }

    /** Null when another reverse layer may be placed, else the refusal reason. */
    public static function reverseLayerError(int $existingCount) : ?string{
        if($existingCount < 0){ return "Reverse-layer count is invalid."; }
        if($existingCount >= self::MAX_REVERSE_LAYERS){
            return "Reverse layers are limited to " . self::MAX_REVERSE_LAYERS . " per base (wiki: Faction Rules).";
        }
        return null;
    }

    public static function canPlaceReverseLayer(int $existingCount) : bool{
        return self::reverseLayerError($existingCount) === null;
    }

    /** Null when another sand wall may be placed in this chunk, else the refusal reason. */
    public static function sandWallError(int $wallsInChunk, int $totalWalls) : ?string{
        if($wallsInChunk < 0 || $totalWalls < 0){ return "Sand-wall count is invalid."; }
        if($wallsInChunk >= self::MAX_SAND_WALLS_PER_CHUNK){
            return "Only 1 sand wall is allowed per chunk (wiki: Faction Rules).";
        }
        if($totalWalls >= self::MAX_SAND_WALLS_TOTAL){
            return "Sand walls are limited to " . self::MAX_SAND_WALLS_TOTAL . " in total per faction (wiki: maxed buffer).";
        }
        return null;
    }

    public static function canPlaceSandWall(int $wallsInChunk, int $totalWalls) : bool{
        return self::sandWallError($wallsInChunk, $totalWalls) === null;
    }

    /** Is this chunk inside the buffer (outside the shell, within 20 chunks of it)? Pure Chebyshev distance from the shell edge. */
    public static function isInBuffer(int $chunkDistanceFromShell) : bool{
        return $chunkDistanceFromShell >= 1 && $chunkDistanceFromShell <= self::BUFFER_CHUNKS;
    }
}
