<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use pocketmine\item\Item;
use Throwable;

/**
 * Item <-> JSON codec for persisted inventories (Auction House listings,
 * player vaults, expired-listing returns).
 *
 * Uses PocketMine's own Item JSON form (Item::jsonSerialize /
 * Item::jsonDeserialize), so enchantments, custom names and NBT survive a
 * save/load round-trip. A corrupt entry decodes to null and is skipped by
 * the caller instead of breaking the whole file.
 */
final class ItemCodec{

    /** @return array<string, mixed> */
    public static function encode(Item $item) : array{
        $data = $item->jsonSerialize();
        return is_array($data) ? $data : [];
    }

    public static function decode(mixed $data) : ?Item{
        if(!is_array($data) || $data === []){
            return null;
        }
        try{
            $item = Item::jsonDeserialize($data);
        }catch(Throwable){
            return null;
        }
        return $item->isNull() ? null : $item;
    }
}
