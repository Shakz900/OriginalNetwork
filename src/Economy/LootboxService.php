<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Main;
use Network\Core\Player\InventoryPetItems;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Screenshot lootbox items (ref-01): Godly Cosmic Chest / Mystery
 * Lootbox / generators / capsule / tickets are real right-click items
 * granting real items from LootboxCatalog. Every grant resolves to an
 * existing maker (mask, item mod, soul gem, pet, spawner, scroll...)
 * or a named consumable handled here — nothing is display-only.
 */
final class LootboxService implements Listener{

    public function __construct(private Main $plugin){}

    /** Named right-click consumable; $kind stored in NBT via codec utility tag. */
    public static function makeConsumable(string $kind, string $display, Item $base, array $lore = []) : Item{
        $item = $base->setCustomName($display);
        $item->setLore(array_merge($lore, ["§7Right-click to open."]));
        return CosmicEnchantItemCodec::tagUtility($item, "lootbox:" . $kind);
    }

    public static function kindOf(Item $item) : ?string{
        $utility = CosmicEnchantItemCodec::readUtility($item);
        return $utility !== null && str_starts_with($utility, "lootbox:") ? substr($utility, 8) : null;
    }

    public static function godlyCosmicChest() : Item{
        return self::makeConsumable("godly_cosmic_chest", "§cGodly Cosmic Chest",
            VanillaBlocks::ENDER_CHEST()->asItem(), LootboxCatalog::displayLines());
    }

    /** Resolve a catalog grant id to real item(s). @return Item[] */
    public function grantItems(string $grant, int $count) : array{
        $items = [];
        $add = static function(?Item $item, int $n = 1) use (&$items) : void{
            if($item !== null){ $item->setCount(max(1, $n)); $items[] = $item; }
        };
        if(str_starts_with($grant, "mask:")){ $add(CosmicEnchantItemCodec::makeMask(substr($grant, 5)), $count); return $items; }
        if(str_starts_with($grant, "item_mod:")){
            foreach(explode("+", substr($grant, 9)) as $id){ $add(CosmicEnchantItemCodec::makeItemMod($id), $count); }
            return $items;
        }
        if(str_starts_with($grant, "pet:")){
            [, $petId, $level] = explode(":", $grant) + [2 => "1"];
            $add(InventoryPetItems::makePetItem($petId, (int)$level), $count);
            return $items;
        }
        if(str_starts_with($grant, "soul_gem:")){ $add(CosmicEnchantItemCodec::makeSoulGem((int)substr($grant, 9)), $count); return $items; }
        if(str_starts_with($grant, "spawner:")){ $add(FactionSpawnerService::makeSpawnerItem(substr($grant, 8)), $count); return $items; }
        switch($grant){
            case "godly_cosmic_chest": $add(self::godlyCosmicChest(), $count); break;
            case "soul_pearl": $add(CosmicEnchantItemCodec::makeSoulPearl(), $count); break;
            case "heroic_black_scroll": $add(CosmicEnchantItemCodec::makeHeroicBlackScroll(80, 100), $count); break;
            case "titan_extractor": $add(CosmicEnchantItemCodec::makeTitanExtractor(), $count); break;
            case "titan_booster": $add(CosmicEnchantItemCodec::makeTitanBooster(), $count); break;
            case "heroic_book": $add(CosmicEnchantItemCodec::makeVoucher("heroic"), $count); break;
            case "titan_lootbox": $add(self::makeConsumable($grant, "§cRandom Titan Attribute Lootbox", VanillaBlocks::ENDER_CHEST()->asItem()), $count); break;
            case "lucky_dust_lootbox": $add(self::makeConsumable($grant, "§dLucky Dust Lootbox", VanillaBlocks::ENDER_CHEST()->asItem()), $count); break;
            case "mystery_lootbox": $add(self::makeConsumable($grant, "§6Mystery Lootbox", VanillaBlocks::ENDER_CHEST()->asItem()), $count); break;
            case "heroic_equipment_generator": $add(self::makeConsumable($grant, "§dHeroic Equipment Lootbox Generator", VanillaItems::NETHER_STAR()), $count); break;
            case "anti_mkit_generator": $add(self::makeConsumable($grant, "§6Random Anti M-Kit Crystal Generator", VanillaItems::NETHER_STAR()), $count); break;
            case "valentines_capsule": $add(self::makeConsumable($grant, "§cValentines 2021 §dItem Mod Capsule", VanillaItems::ENDER_PEARL()), $count); break;
            case "astronomous_crate": $add(self::makeConsumable($grant, "§9-?+ §bAstronomous Mystery Crate §9+?-", VanillaBlocks::ENDER_CHEST()->asItem()), $count); break;
            case "spring_break_half": $add(self::makeConsumable($grant, "§eRandom Half (§f*** §eCOSMIC CRATE: §aSPRING BREAK 2021 §f***§e)", VanillaBlocks::ENDER_CHEST()->asItem()), $count); break;
            case "slot_ticket": $add(self::makeConsumable($grant, "§bCosmo§d-Slot §bBot §fTicket", VanillaItems::PAPER()), $count); break;
            case "heroic_slot_ticket": $add(self::makeConsumable($grant, "§f¡¡§dHeroic§f¡¡ §bCosmo§d-Slot §bBot §fTicket", VanillaItems::PAPER()), $count); break;
            case "love_title": $add(self::makeConsumable($grant, "§dRandom §cLove §dTitle §c<3", VanillaItems::NAME_TAG()), $count); break;
            case "ghast_totem": $add(VanillaItems::TOTEM()->setCustomName("§6Ghast Totem"), $count); break;
            case "soul_lure": $add(VanillaItems::ENDER_PEARL()->setCustomName("§cSoul Lure")->setLore(["§7Lures souls: +souls from kills while held."]), $count); break;
            case "cosmonaut_table": $add(VanillaBlocks::ENCHANTING_TABLE()->asItem()->setCustomName("§bCosmonaut §dEnchantment §bTable"), $count); break;
            case "admin_pvp_kit":
                $add(VanillaItems::GOLDEN_APPLE(), 16 * $count);
                $add(VanillaItems::ENDER_PEARL(), 16 * $count);
                $add(CosmicEnchantItemCodec::makeWhiteScroll(), $count);
                break;
        }
        return $items;
    }

    /**
     * Plugin-default progression bonus on top of the screenshot
     * lootbox table: specialty cosmic set pieces / books / scrolls
     * from the shared loot authority, so lootboxes feed the same
     * cosmic-set progression as envoys and events.
     *
     * @param array<int,string> $lines
     */
    private function grantCosmicProgressionLoot(Player $player, array &$lines, string $tier) : void{
        $loot = \Network\Core\Factions\CosmicProgressionService::lootRoll("lootbox", $tier,
            random_int(1, PHP_INT_MAX), 3);
        foreach($loot as $descriptor){
            $item = \Network\Core\Gear\CosmicItemFactory::fromDescriptor($descriptor);
            if($item === null){ continue; }
            $this->give($player, [$item]);
            $lines[] = "§f* §71x " . $item->getName();
        }
    }

    public function give(Player $player, array $items) : void{
        foreach($items as $item){
            foreach($player->getInventory()->addItem($item) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
            }
        }
    }

    /** Open a consumable kind for a player; returns loot lines shown. */
    public function openKind(Player $player, string $kind) : array{
        $lines = [];
        $grant = function(string $id, int $count, string $display) use ($player, &$lines) : void{
            $this->give($player, $this->grantItems($id, $count));
            $lines[] = "§f* §7" . $count . "x " . $display;
        };
        switch($kind){
            case "godly_cosmic_chest":
            case "astronomous_crate":
            case "spring_break_half":
                foreach(LootboxCatalog::roll() as $e){ $grant($e[2], $e[0], $e[1]); }
                $this->grantCosmicProgressionLoot($player, $lines, "legendary");
                break;
            case "mystery_lootbox":
                $pool = array_merge(LootboxCatalog::RANDOM, LootboxCatalog::BONUS);
                $e = $pool[random_int(0, count($pool) - 1)];
                $grant($e[2], $e[0], $e[1]);
                $this->grantCosmicProgressionLoot($player, $lines, "elite");
                break;
            case "titan_lootbox":
                $attrs = ["atlas", "kronos", "ouranos", "prometheus", "hyperion"];
                $this->give($player, [CosmicEnchantItemCodec::makeTitanOrb($attrs[random_int(0, 4)])]);
                $lines[] = "§f* §71x §6Titan Attribute Orb";
                break;
            case "lucky_dust_lootbox":
                $this->give($player, [CosmicEnchantItemCodec::makeMagicDust(random_int(5, 25), "legendary")]);
                $lines[] = "§f* §71x §dLucky Dust";
                break;
            case "heroic_equipment_generator":
                $grant("heroic_book", 1, "§dRandom Heroic Book");
                $grant("item_mod:north_star", 1, "§fItem Mod (§aNorth Star§f)");
                break;
            case "anti_mkit_generator":
                $types = ["ghost", "necromancer", "death_knight"];
                $this->give($player, [CosmicEnchantItemCodec::makeAntiMKitCrystal($types[random_int(0, 2)])]);
                $lines[] = "§f* §71x §6Anti M-Kit Crystal";
                break;
            case "valentines_capsule":
                $mods = ["north_star", "flaming_halo", "power_core", "cowboy_boots", "crocs_gators"];
                $grant("item_mod:" . $mods[random_int(0, 4)], 1, "§dItem Mod");
                break;
            case "slot_ticket":
            case "heroic_slot_ticket":
                $prize = $kind === "heroic_slot_ticket" ? random_int(50000, 500000) : random_int(1000, 50000);
                $this->plugin->getEconomy()->credit($player->getUniqueId()->toString(), $prize, "cosmo-slot");
                $lines[] = "§bCosmo-Slot Bot§f: you won §a$" . number_format($prize) . "§f!";
                break;
            case "love_title":
                $titles = ["<3 Lover", "<3 Sweetheart", "<3 Cupid", "<3 Heartbreaker"];
                $title = $titles[random_int(0, 3)];
                $this->plugin->getLootboxes()->storeTitle($player, "§c" . $title);
                $lines[] = "§dTitle unlocked: §c" . $title;
                break;
            default:
                return [];
        }
        return $lines;
    }

    /** @var array<string, string> uuid => title (persisted to titles.json) */
    private array $titles = [];

    public function storeTitle(Player $player, string $title) : void{
        $this->titles[$player->getUniqueId()->toString()] = $title;
        $path = $this->plugin->getDataFolder() . "titles.json";
        @file_put_contents($path, json_encode($this->titles));
        $player->setNameTag($title . " §f" . $player->getName());
    }

    public function titleOf(string $uuid) : ?string{
        if($this->titles === []){
            $path = $this->plugin->getDataFolder() . "titles.json";
            $decoded = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
            if(is_array($decoded)){ $this->titles = $decoded; }
        }
        return $this->titles[$uuid] ?? null;
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        if($this->tryOpen($event->getPlayer())){ $event->cancel(); }
    }

    public function onItemUse(PlayerItemUseEvent $event) : void{
        if($this->tryOpen($event->getPlayer())){ $event->cancel(); }
    }

    private function tryOpen(\pocketmine\player\Player $player) : bool{
        $hand = $player->getInventory()->getItemInHand();
        $kind = self::kindOf($hand);
        if($kind === null){ return false; }
        $hand->setCount($hand->getCount() - 1);
        $player->getInventory()->setItemInHand($hand);
        $lines = $this->openKind($player, $kind);
        $player->sendMessage("§6§lLOOT §8» §fYou opened " . $hand->getCustomName());
        foreach($lines as $line){ $player->sendMessage($line); }
        return true;
    }
}
