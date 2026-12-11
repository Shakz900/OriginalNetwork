<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Warzone-Edge "Derp" Structure — pure geometry + position rules.
 * Spec: Shaakir, 2026-12-11 12:59 GMT (new project spec, not a wiki page).
 *
 * A derp is a massive obsidian trap bunker built on a faction's claim
 * border touching the open Warzone: an 11x11 tower rising 18 blocks above
 * ground, a 5x5 shaft dropping 68 blocks to a water-floored kill chamber,
 * cobwebs at the lip, tripwire + open fence gates mid-shaft, and a defender
 * safe-room with a 1-block foot-level slit.
 *
 * Y COORDINATES — READ THIS: the spec's absolute Y values (tower Y=63-81,
 * water at Y=13) assume a vanilla overworld with ground at Y=63. Our
 * campaign Warzone floor is NOT Y=63: FactionCampaignService derives
 * floorY from the world's safe spawn at runtime (typically ~28-35).
 * The geometry below is therefore RELATIVE to the warzone floor G:
 *   tower shell  G .. G+18   (18 above ground, 11x11)
 *   shaft        G+18 .. G-50 (68 blocks down, 5x5 hollow)
 *   water        G-50, signs at G-51
 *   tripwire     G-42 (8 above the water)
 *   fence gates  G-38 (12 above the water)
 *   cobwebs      G+17, in the shaft's outer ring just below the lip
 * The spec's WorldEdit reference (expand 18 up, 50 down) matches these
 * relative numbers exactly (18 + 50 = 68). The absolute Y values differ;
 * the structure, proportions and drop distance are identical. The WorldEdit
 * script is underdetermined (pos1/pos2 unknown) and its literal first
 * command (contract 1 then set air) would hollow a 9x9 interior, not the
 * spec's 5x5 shaft — the spec TEXT (5x5 shaft, 11x11 shell, walls 3 thick)
 * wins over the literal script, and is what the builder implements.
 *
 * SAFE-ROOM: adjacent to the shaft on the BASE side (away from the
 * Warzone centre, i.e. opposite the facing vector), interior 5 wide x 3
 * deep x 3 high at chamber level, obsidian walls/floor/ceiling. The slit
 * is 1 block high x 3 wide at foot level (water level) through the shared
 * wall, so defenders shoot/attack the trapped player's feet while the
 * trapped player cannot reach them except at foot level.
 */
final class DerpRules{
    /** Outer shell footprint (11x11). */
    public const SHELL_SIZE = 11;
    /** Interior shaft footprint (5x5). */
    public const SHAFT_SIZE = 5;
    /** Tower height above the warzone floor. */
    public const TOWER_HEIGHT = 18;
    /** Shaft depth from the roof to the water (68 blocks). */
    public const SHAFT_DEPTH = 68;
    /** Water sits this far below ground (50 = 68 - 18). */
    public const WATER_BELOW_GROUND = 50;
    /** Tripwire layer above the water. */
    public const TRIPWIRE_ABOVE_WATER = 8;
    /** Open fence-gate layer above the water. */
    public const FENCE_ABOVE_WATER = 12;
    /** How far out from the base centre the derp sits (claim edge, on the faction lane). */
    public const FORWARD_OFFSET = 26;
    /** Defenders manning one derp's safe-room. */
    public const DEFENDERS_PER_DERP = 2;
    /** A player within this many blocks of a derp makes it an active area (full real entities). */
    public const VISIBLE_RANGE = 64;
    /** Hard cap on visible derp entities across all derps (performance budget). */
    public const MAX_VISIBLE_DEFENDERS = 24;
    /** TPS guard: below this, halve the visible defenders (degraded mode). */
    public const TPS_DEGRADED = 18.0;
    /** TPS guard: below this, no visible derp defenders at all (critical mode, simulation only). */
    public const TPS_CRITICAL = 15.0;

    /** Derp centre: base centre + facing * FORWARD_OFFSET (toward the Warzone). */
    public static function derpCentre(int $baseX, int $baseZ, int $fx, int $fz): array{
        return [$baseX + $fx * self::FORWARD_OFFSET, $baseZ + $fz * self::FORWARD_OFFSET];
    }

    public static function roofY(int $groundY): int{ return $groundY + self::TOWER_HEIGHT; }
    public static function waterY(int $groundY): int{ return $groundY - self::WATER_BELOW_GROUND; }
    public static function signY(int $groundY): int{ return self::waterY($groundY) - 1; }
    public static function tripwireY(int $groundY): int{ return self::waterY($groundY) + self::TRIPWIRE_ABOVE_WATER; }
    public static function fenceY(int $groundY): int{ return self::waterY($groundY) + self::FENCE_ABOVE_WATER; }
    public static function shaftBottomY(int $groundY): int{ return self::waterY($groundY); }

    /** Shaft interior bounds [minX, maxX, minY, maxY, minZ, maxZ] (inclusive). */
    public static function shaftBounds(int $cx, int $cz, int $groundY): array{
        $half = (int)(self::SHAFT_SIZE / 2);
        return [$cx - $half, $cx + $half, self::waterY($groundY), self::roofY($groundY), $cz - $half, $cz + $half];
    }

    /** Whole-structure bounds incl. tower shell + safe-room (inclusive). */
    public static function structureBounds(int $cx, int $cz, int $fx, int $fz, int $groundY): array{
        $half = (int)(self::SHELL_SIZE / 2);
        [$rMinX, $rMaxX, , , $rMinZ, $rMaxZ] = self::safeRoomBounds($cx, $cz, $fx, $fz, $groundY);
        return [
            min($cx - $half, $rMinX), max($cx + $half, $rMaxX),
            self::waterY($groundY) - 1, self::roofY($groundY),
            min($cz - $half, $rMinZ), max($cz + $half, $rMaxZ),
        ];
    }

    /**
     * Safe-room interior bounds [minX, maxX, minY, maxY, minZ, maxZ]
     * (inclusive): 5 wide (perpendicular to facing) x 3 deep x 3 high,
     * on the base side of the derp, floor at water level. The room sits
     * directly against the shell: room centre 8 blocks from the derp
     * centre (shell outer wall at 5, room near wall at 6, interior 7-9,
     * far wall at 10).
     */
    public static function safeRoomBounds(int $cx, int $cz, int $fx, int $fz, int $groundY): array{
        $waterY = self::waterY($groundY);
        // Room centre is 8 blocks from the derp centre, opposite the facing.
        $roomCx = $cx - $fx * 8;
        $roomCz = $cz - $fz * 8;
        // Perpendicular axis.
        $px = -$fz; $pz = $fx;
        $xs = [$roomCx + $px * 2, $roomCx - $px * 2, $roomCx + $fx, $roomCx - $fx];
        $zs = [$roomCz + $pz * 2, $roomCz - $pz * 2, $roomCz + $fz, $roomCz - $fz];
        return [min($xs), max($xs), $waterY, $waterY + 2, min($zs), max($zs)];
    }

    /**
     * Slit cells: 1 high x 3 wide at foot (water) level, cutting through
     * the shared wall (shaft wall 3 thick + room near wall = 4 deep) so
     * the safe-room connects to the kill chamber. Defenders shoot through
     * it; the trapped player can only be hit (or hit back) at foot level.
     */
    public static function slitCells(int $cx, int $cz, int $fx, int $fz, int $groundY): array{
        $waterY = self::waterY($groundY);
        // Distances 3..6 from the shaft centre along the facing (the wall
        // is 3 thick: cells 3,4,5 — plus the room's near wall at 6).
        $px = -$fz; $pz = $fx;
        $cells = [];
        foreach([3, 4, 5, 6] as $dist){
            foreach([-1, 0, 1] as $offset){
                $cells[] = [$cx - $fx * $dist + $px * $offset, $waterY, $cz - $fz * $dist + $pz * $offset];
            }
        }
        return $cells;
    }

    /** True when a block position is inside the shaft (incl. the water chamber). */
    public static function isInShaft(int $x, int $y, int $z, array $derp): bool{
        [$minX, $maxX, $minY, $maxY, $minZ, $maxZ] = self::shaftBounds((int)$derp["cx"], (int)$derp["cz"], (int)$derp["ground_y"]);
        return $x >= $minX && $x <= $maxX && $y >= $minY && $y <= $maxY && $z >= $minZ && $z <= $maxZ;
    }

    /** True when a position is in the bottom kill chamber (shaft, at/below tripwire level). */
    public static function isInChamber(int $x, int $y, int $z, array $derp): bool{
        if(!self::isInShaft($x, $y, $z, $derp)){ return false; }
        return $y <= self::tripwireY((int)$derp["ground_y"]);
    }

    /** True when a position is inside the defender safe-room. */
    public static function isInSafeRoom(int $x, int $y, int $z, array $derp): bool{
        [$minX, $maxX, $minY, $maxY, $minZ, $maxZ] = self::safeRoomBounds((int)$derp["cx"], (int)$derp["cz"], (int)$derp["fx"], (int)$derp["fz"], (int)$derp["ground_y"]);
        return $x >= $minX && $x <= $maxX && $y >= $minY && $y <= $maxY && $z >= $minZ && $z <= $maxZ;
    }

    /** True when a position is anywhere in the derp structure (tower, shaft, room). */
    public static function isInDerp(int $x, int $y, int $z, array $derp): bool{
        [$minX, $maxX, $minY, $maxY, $minZ, $maxZ] = self::structureBounds((int)$derp["cx"], (int)$derp["cz"], (int)$derp["fx"], (int)$derp["fz"], (int)$derp["ground_y"]);
        return $x >= $minX && $x <= $maxX && $y >= $minY && $y <= $maxY && $z >= $minZ && $z <= $maxZ;
    }

    /** Horizontal distance from a position to the derp centre. */
    public static function distanceToDerp(float $x, float $z, array $derp): float{
        return hypot($x - (float)$derp["cx"], $z - (float)$derp["cz"]);
    }

    /**
     * Ender-pearl rule. Pearls may not enter the shaft/chamber from
     * outside, and may not leave it from inside (no pearl escape from the
     * trap). Any other teleport is unaffected. The tripwire/fence layers
     * are the visible representation; this rule is the enforcement, because
     * in vanilla a pearl passes through string and open fence gates.
     */
    public static function pearlBlocked(array $from, array $to, array $derp): bool{
        $fromIn = self::isInShaft((int)floor($from[0]), (int)floor($from[1]), (int)floor($from[2]), $derp);
        $toIn = self::isInShaft((int)floor($to[0]), (int)floor($to[1]), (int)floor($to[2]), $derp);
        return $fromIn !== $toIn;
    }

    /**
     * Visibility budget mode from current TPS (NeuroLag-style state
     * machine, hysteresis is applied by the caller holding the mode for
     * at least 10 seconds before downgrading further).
     * Returns "normal" | "degraded" | "critical".
     */
    public static function visibilityMode(float $tps): string{
        if($tps < self::TPS_CRITICAL){ return "critical"; }
        if($tps < self::TPS_DEGRADED){ return "degraded"; }
        return "normal";
    }

    /** How many visible derp entities the budget allows in this mode. */
    public static function visibleDefenderCap(string $mode): int{
        return match($mode){
            "critical" => 0,
            "degraded" => 12,
            default => self::MAX_VISIBLE_DEFENDERS,
        };
    }
}
