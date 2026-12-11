<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Gen Buckets (wiki: Base Building Guide) — pure rules.
 *
 * A Gen Bucket generates a specific block in a specific direction at 8
 * blocks per second. Block type + direction are specified when the bucket
 * is bought (in the "Gen Buckets" section in /shop).
 *
 * Plugin decisions (the wiki does not publish them):
 * - A bucket stops when the next cell is not air (it hit something), when
 *   it reaches MAX_LENGTH blocks (256 — a safety cap so one bucket cannot
 *   pave the whole map), or when its head block is broken (breaking the
 *   tip of a generated line stops that bucket).
 * - The bucket generates only inside the placing player's own faction
 *   claims or wilderness — never inside another faction's claim (the
 *   territory rules would block the placement anyway; the listener checks
 *   first so the bucket is not consumed on a refused placement).
 * - Raid Status also blocks Gen Buckets (wiki: Raiding) — that check lives
 *   in the listener and is a no-op until Raid Status is implemented.
 */
final class GenBucketRules{
    /** Wiki: Gen Buckets generate at 8 blocks per second. */
    public const BLOCKS_PER_SECOND = 8;
    /** Safety cap: one bucket generates at most 256 blocks. */
    public const MAX_LENGTH = 256;
    /** The repeating task ticks buckets every 5 ticks (4 times a second). */
    public const TICK_PERIOD = 5;

    /** Directions a Gen Bucket can generate in. */
    public const DIRECTIONS = [
        "up" => [0, 1, 0],
        "down" => [0, -1, 0],
        "north" => [0, 0, -1],
        "south" => [0, 0, 1],
        "east" => [1, 0, 0],
        "west" => [-1, 0, 0],
    ];

    /** Blocks one tick of $ticks server ticks generates (8 blocks/second). */
    public static function blocksForTicks(int $ticks): int{
        return (int)((self::BLOCKS_PER_SECOND * max(0, $ticks)) / 20);
    }

    /** @return array{0: int, 1: int, 2: int}|null */
    public static function directionVector(string $direction): ?array{
        return self::DIRECTIONS[strtolower(trim($direction))] ?? null;
    }

    /** @param array{0: int, 1: int, 2: int} $pos @param array{0: int, 1: int, 2: int} $dir @return array{0: int, 1: int, 2: int} */
    public static function step(array $pos, array $dir): array{
        return [$pos[0] + $dir[0], $pos[1] + $dir[1], $pos[2] + $dir[2]];
    }
}
