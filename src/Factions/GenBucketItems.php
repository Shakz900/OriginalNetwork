<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;

/**
 * Gen Bucket items (wiki: Base Building Guide — bought in the "Gen
 * Buckets" section in /shop, block type + direction specified when
 * bought). The item is a Bucket carrying the generated block + direction
 * in NBT; the shop sells Obsidian / Cobblestone / Stone buckets.
 *
 * Item base is a plugin choice: the wiki page gives no item icon for Gen
 * Buckets. Prices are plugin defaults (the wiki gives no Gen Bucket
 * price) — see ShopService::buyGenBucket.
 */
final class GenBucketItems{
    /** Shop block types: id => [label, price, block factory]. */
    public const BLOCKS = ["obsidian", "cobblestone", "stone"];

    public static function makeGenBucket(string $block, string $direction): Item{
        $block = strtolower(trim($block));
        $direction = strtolower(trim($direction));
        if(!in_array($block, self::BLOCKS, true)){ throw new \InvalidArgumentException("Unknown Gen Bucket block: " . $block); }
        if(GenBucketRules::directionVector($direction) === null){ throw new \InvalidArgumentException("Unknown Gen Bucket direction: " . $direction); }
        $item = VanillaItems::BUCKET()->setCustomName("§b" . ucfirst($block) . " Gen Bucket §7(" . ucfirst($direction) . ")");
        $item->setLore([
            "§7Generates §f" . ucfirst($block) . "§7 " . ucfirst($direction) . " at §a8 blocks/second§7.",
            "§7Right-click a block to place it. Break the tip of the line to stop it.",
            "§7Stops at non-air blocks (max 256 blocks).",
        ]);
        $tag = $item->getNamedTag();
        $tag->setString("genbucket", $block . ":" . $direction);
        $item->setNamedTag($tag);
        return $item;
    }

    /** @return array{block: string, direction: string}|null */
    public static function readGenBucket(Item $item): ?array{
        $raw = $item->getNamedTag()->getString("genbucket", "");
        if($raw === ""){ return null; }
        $parts = explode(":", $raw);
        if(count($parts) !== 2 || !in_array($parts[0], self::BLOCKS, true) || GenBucketRules::directionVector($parts[1]) === null){ return null; }
        return ["block" => $parts[0], "direction" => $parts[1]];
    }

    public static function blockFor(string $block): \pocketmine\block\Block{
        return match($block){
            "obsidian" => VanillaBlocks::OBSIDIAN(),
            "cobblestone" => VanillaBlocks::COBBLESTONE(),
            default => VanillaBlocks::STONE(),
        };
    }
}
