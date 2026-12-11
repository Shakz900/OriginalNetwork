<?php
declare(strict_types=1);

namespace Network\Core\World;

/**
 * Walk-through End portal geometry (pure logic, no PocketMine dependency).
 *
 * A portal is a 1-wide, 3-high column of portal blocks inside an obsidian
 * frame. Bounds are block coordinates, inclusive: ["min" => [x, y, z],
 * "max" => [x, y, z]]. A player is "in" the portal when the block their
 * feet occupy lies inside the bounds.
 */
final class EndPortalRules{
    /**
     * True when the block at ($blockX, $blockY, $blockZ) lies inside the
     * portal bounds. Bounds are inclusive on both ends.
     */
    public static function containsBlock(array $bounds, int $blockX, int $blockY, int $blockZ) : bool{
        $min = $bounds["min"] ?? null;
        $max = $bounds["max"] ?? null;
        if(!is_array($min) || !is_array($max) || count($min) !== 3 || count($max) !== 3){
            return false;
        }
        return $blockX >= (int) $min[0] && $blockX <= (int) $max[0]
            && $blockY >= (int) $min[1] && $blockY <= (int) $max[1]
            && $blockZ >= (int) $min[2] && $blockZ <= (int) $max[2];
    }

    /** Bounds for a 1-wide, 3-high portal column at ($x, $baseY, $z). */
    public static function columnBounds(int $x, int $baseY, int $z) : array{
        return ["min" => [$x, $baseY + 1, $z], "max" => [$x, $baseY + 3, $z]];
    }
}
