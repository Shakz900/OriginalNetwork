<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Chunk Busters (wiki: Base Building Guide) — pure rules.
 *
 * "Chunk Busters (added Oct 2024) clear a chunk of land, found on /shop
 * -> 'Base Grind'." Trenching clears a large area, usually 35x35 chunks,
 * Y:0 to Y:256 — a Chunk Buster clears one chunk over that height.
 *
 * Plugin decisions (the wiki does not publish them):
 * - Clearing runs Y:0 to Y:256 (the guide's trenching range), 16x16
 *   columns, bedrock never cleared.
 * - Only the player's own faction claims can be busted (a safety rule —
 *   the wiki states no restriction, but clearing an enemy or unclaimed
 *   chunk would be griefing).
 * - Clearing is spread over ticks (BLOCKS_PER_TICK per server tick) so
 *   one buster does not freeze the server; a full chunk takes about
 *   65536 / 2048 = 32 ticks.
 */
final class ChunkBusterRules{
    public const CHUNK_SIZE = 16;
    /** Trenching range from the guide: Y:0 to Y:256. */
    public const MIN_Y = 0;
    public const MAX_Y = 256;
    /** Blocks cleared per server tick (spread so one buster cannot lag the server). */
    public const BLOCKS_PER_TICK = 2048;

    public static function blocksInChunk(): int{
        return self::CHUNK_SIZE * self::CHUNK_SIZE * (self::MAX_Y - self::MIN_Y);
    }

    /** Chunk coords for a block position (arithmetic shift handles negative coords). */
    public static function chunkOf(int $blockX, int $blockZ): array{
        return [$blockX >> 4, $blockZ >> 4];
    }
}
