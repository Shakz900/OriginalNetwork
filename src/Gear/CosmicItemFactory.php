<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\CosmicProgressionService;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Player\InventoryPetItems;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;

/**
 * Turns cosmic loot descriptors (CosmicProgressionService) into real
 * items and reads a real item back to its cosmic market key. One
 * factory so envoy chests, boss loot, lootboxes, crates and AI AH
 * listings all grant/list the same genuine cosmic items.
 */
final class CosmicItemFactory{

    /** Real item for one loot descriptor, or null when unknown. */
    public static function fromDescriptor(array $descriptor) : ?Item{
        if(($descriptor["kind"] ?? "") === "piece"){
            return self::pieceItem(
                isset($descriptor["set"]) && is_string($descriptor["set"]) ? $descriptor["set"] : null,
                (string)($descriptor["slot"] ?? "chestplate"),
                isset($descriptor["weapon_kind"]) && is_string($descriptor["weapon_kind"])
                    ? $descriptor["weapon_kind"] : null,
                is_array($descriptor["enchants"] ?? null) ? $descriptor["enchants"] : []);
        }
        return self::fromKey((string)($descriptor["item"] ?? ""));
    }

    /**
     * A specialty set piece item (or cosmic weapon) with enchants
     * written through the codec so lore/NBT match player gear.
     *
     * @param array<string,int> $enchants
     */
    public static function pieceItem(?string $set, string $slot, ?string $weaponKind = null,
        array $enchants = []) : ?Item{
        if($slot === "weapon"){
            $item = match($weaponKind){
                "axe" => VanillaItems::DIAMOND_AXE(),
                "bow" => VanillaItems::BOW(),
                default => VanillaItems::DIAMOND_SWORD(),
            };
            $name = "Cosmic " . ucfirst($weaponKind ?? "sword");
            CosmicEnchantItemCodec::writeItem($item, $enchants, [], $name);
            return $item;
        }
        if($set === null){ return null; }
        $pieces = CosmicArmorSetService::createPieces($set);
        $index = ["helmet" => 0, "chestplate" => 1, "leggings" => 2, "boots" => 3][$slot] ?? null;
        if($index === null || !isset($pieces[$index])){ return null; }
        $item = $pieces[$index];
        if($enchants !== []){
            CosmicEnchantItemCodec::writeItem($item, $enchants, [],
                CosmicProgressionService::setName($set) . " " . ucfirst($slot));
            CosmicEnchantItemCodec::markSet($item, $set);
        }
        return $item;
    }

    /** Real item for a cosmic market key, or null when not cosmic content. */
    public static function fromKey(string $key) : ?Item{
        $key = strtolower(str_replace([" ", "-"], "_", trim($key)));
        if(str_starts_with($key, "spawner_")){
            return FactionSpawnerService::makeSpawnerItem(substr($key, 8));
        }
        if(str_starts_with($key, "book_voucher_")){
            return CosmicEnchantItemCodec::makeVoucher(substr($key, 13));
        }
        if(str_starts_with($key, "enchant_book_")){
            return CosmicEnchantItemCodec::makeVoucher(substr($key, 13));
        }
        foreach(CosmicProgressionService::sets() as $setId => $setName){
            foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
                if($key === $setId . "_" . $slot
                    || $key === strtolower(str_replace(" ", "_", $setName)) . "_" . $slot){
                    return self::pieceItem($setId, $slot);
                }
            }
        }
        return match($key){
            "white_scroll" => CosmicEnchantItemCodec::makeWhiteScroll(),
            "black_scroll" => CosmicEnchantItemCodec::makeBlackScroll(),
            "heroic_black_scroll" => CosmicEnchantItemCodec::makeHeroicBlackScroll(80, 100),
            "enchantment_orb" => CosmicEnchantItemCodec::makeEnchantmentOrb(),
            "soul_gem" => CosmicEnchantItemCodec::makeSoulGem(1000),
            "lootbox", "mystery_lootbox" => VanillaBlocks::ENDER_CHEST()->asItem()
                ->setCustomName("§6Mystery Lootbox"),
            "godly_cosmic_chest" => VanillaBlocks::ENDER_CHEST()->asItem()
                ->setCustomName("§cGodly Cosmic Chest"),
            "cosmic_crate_key" => VanillaItems::NETHER_STAR()->setCustomName("§dCosmic Key"),
            "space_crate_key" => VanillaBlocks::TRIPWIRE_HOOK()->asItem()
                ->setCustomName("§bSpace Key"),
            "pet" => InventoryPetItems::makePetItem("aether_fairy", 5),
            "xp_bottle" => VanillaItems::EXPERIENCE_BOTTLE(),
            default => null,
        };
    }

    /**
     * Cosmic market key for a real item, or null when the item is
     * vanilla content AI factions must never list/buy as progression.
     */
    public static function keyOf(Item $item) : ?string{
        if($item->isNull()){ return null; }
        $setId = CosmicEnchantItemCodec::readSetId($item);
        if($setId !== null){
            $name = strtolower($item->getName());
            foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
                if(str_contains($name, $slot)){ return $setId . "_" . $slot; }
            }
            return $setId . "_chestplate";
        }
        $spawner = FactionSpawnerService::parseSpawnerType($item);
        if($spawner !== null){ return "spawner_" . $spawner; }
        $voucher = CosmicEnchantItemCodec::readVoucher($item);
        if($voucher !== null){ return "book_voucher_" . (string)$voucher["tier"]; }
        $book = CosmicEnchantItemCodec::readBook($item);
        if($book !== null){ return "enchant_book_" . (string)($book["tier"] ?? "elite"); }
        if(CosmicEnchantItemCodec::isWhiteScroll($item)){ return "white_scroll"; }
        if(CosmicEnchantItemCodec::isBlackScroll($item)){ return "black_scroll"; }
        $name = strtolower(str_replace([" ", "-"], "_", trim($item->getName())));
        $name = preg_replace('/§./u', '', $name) ?? $name;
        return CosmicProgressionService::isCosmicMarketItem($name) ? $name : null;
    }
}
