<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use pocketmine\item\Item;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\TreeRoot;
use Throwable;

/**
 * Item <-> JSON codec for persisted inventories (Auction House listings,
 * player vaults, expired-listing returns).
 *
 * Axolotl 5.51.3 removed Item JSON entirely: Item::jsonSerialize() now
 * throws LogicException and Item::jsonDeserialize() does not exist. The
 * only supported persistence form is NBT (Item::nbtSerialize /
 * Item::nbtDeserialize), stored here base64-encoded so enchantments,
 * custom names and NBT survive a save/load round-trip. Entries written
 * by the old JSON form are still read back via
 * Item::legacyJsonDeserialize(), so existing Auction House listings and
 * vaults keep working. A corrupt entry decodes to null and is skipped by
 * the caller instead of breaking the whole file.
 */
final class ItemCodec{

    /** @return array<string, mixed> */
    public static function encode(Item $item) : array{
        $nbt = (new LittleEndianNbtSerializer())->write(new TreeRoot($item->nbtSerialize()));
        return ["format" => "nbt_b64", "nbt_b64" => base64_encode($nbt)];
    }

    public static function decode(mixed $data) : ?Item{
        if(!is_array($data) || $data === []){
            return null;
        }
        try{
            if(($data["format"] ?? null) === "nbt_b64" && isset($data["nbt_b64"])){
                $raw = base64_decode((string)$data["nbt_b64"], true);
                if($raw === false){ return null; }
                $tag = (new LittleEndianNbtSerializer())->read($raw)->mustGetCompoundTag();
                $item = Item::nbtDeserialize($tag);
            }else{
                $item = Item::legacyJsonDeserialize($data);
            }
        }catch(Throwable){
            return null;
        }
        return $item->isNull() ? null : $item;
    }
}
