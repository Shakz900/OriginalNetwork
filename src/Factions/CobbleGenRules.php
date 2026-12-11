<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Vanilla cobblestone generation is DISABLED on CosmicPE (wiki: Base
 * Building Guide — performance). When lava meets water the game would
 * normally form cobblestone (or stone, when the lava is flowing); both
 * formations are cancelled. Obsidian formation (water meeting a lava
 * source block) is NOT cancelled — obsidian is the intended outer-shell
 * material.
 *
 * Pure: the listener passes the formed block's type id plus the
 * cobblestone/stone type ids from VanillaBlocks, so tests can cover the
 * decision without a server.
 */
final class CobbleGenRules{
    /** True when a lava+water formation must be cancelled (cobblestone or stone). */
    public static function isDisabledFormation(int $newTypeId, int $cobblestoneTypeId, int $stoneTypeId): bool{
        return $newTypeId === $cobblestoneTypeId || $newTypeId === $stoneTypeId;
    }
}
