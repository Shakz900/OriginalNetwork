<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use pocketmine\world\ChunkLoader;

/**
 * Keeps the small moving battle corridor loaded for incremental A* searches.
 * The same loader object may be registered in multiple chunks.
 */
final class AiArmyChunkLoader implements ChunkLoader{
}
