<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;

/**
 * Chunk Buster items (wiki: Base Building Guide — found on /shop ->
 * "Base Grind"). Right-click to clear the targeted chunk of land.
 *
 * Item base and price are plugin choices: the wiki page gives no item
 * icon and no price for Chunk Busters. The item is a TNT block with a
 * distinct name + NBT marker; the price is in ShopService::buyChunkBuster
 * (plugin default).
 */
final class ChunkBusterItems{
    public static function makeChunkBuster(): Item{
        $item = VanillaBlocks::TNT()->asItem()->setCustomName("§cChunk Buster");
        $item->setLore([
            "§7Clears a whole chunk of land (Y:0 to Y:256).",
            "§7Right-click to bust the chunk you are looking at.",
            "§7Only works in your own faction's claims.",
        ]);
        $tag = $item->getNamedTag();
        $tag->setString("chunkbuster", "1");
        $item->setNamedTag($tag);
        return $item;
    }

    public static function isChunkBuster(Item $item): bool{
        return $item->getNamedTag()->getString("chunkbuster", "") === "1";
    }
}
