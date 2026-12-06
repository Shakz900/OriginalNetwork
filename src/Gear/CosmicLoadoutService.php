<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use pocketmine\color\Color;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Canonical Cosmic PvP loadout blueprints.
 *
 * These are admin/test blueprints. They do not bypass the faction economy or
 * grant gear to autonomous agents; the crafting progression must consume
 * legitimately acquired base items and materials.
 */
final class CosmicLoadoutService{

    private const ARCHETYPES = [
        "tank" => [
            "name" => "Heavy Tank",
            "set" => "engineer",
            "color" => 0x8B6C45,
            "armor" => [
                "helmet" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"drunk"=>4,"glowing"=>1,"anti_silence"=>1,"smoke_bomb"=>8],
                "chestplate" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"shockwave"=>5,"guardians"=>10,"angelic"=>5,"deathbringer"=>3,"immortal"=>4],
                "leggings" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5,"natures_wrath"=>4],
                "boots" => ["overload"=>3,"enlighted"=>3,"gears"=>3,"springs"=>3,"anti_gravity"=>3,"phoenix"=>3]
            ],
            "mask" => "Aether Fairy"
        ],
        "attack" => [
            "name" => "DPS Brawler",
            "set" => "phantom",
            "color" => 0x38245E,
            "armor" => [
                "helmet" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"drunk"=>4,"glowing"=>1],
                "chestplate" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"shockwave"=>5,"angelic"=>5,"deathbringer"=>3],
                "leggings" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5],
                "boots" => ["overload"=>3,"enlighted"=>3,"gears"=>3,"springs"=>3,"phoenix"=>3]
            ],
            "mask" => "Dragon"
        ],
        "bow" => [
            "name" => "Ranger Sniper",
            "set" => "ranger",
            "color" => 0x3C8D57,
            "armor" => [
                "helmet" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"glowing"=>1,"aquatic"=>1],
                "chestplate" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5,"arrow_deflect"=>4],
                "leggings" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5],
                "boots" => ["overload"=>3,"enlighted"=>3,"gears"=>3,"springs"=>3,"anti_gravity"=>3]
            ],
            "mask" => "Glitch"
        ],
        "runner" => [
            "name" => "Runner Scout",
            "set" => "dimensional_traveler",
            "color" => 0xA34F9C,
            "armor" => [
                "helmet" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"glowing"=>1,"smoke_bomb"=>8],
                "chestplate" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5],
                "leggings" => ["overload"=>3,"enlighted"=>3,"tank"=>4,"valor"=>5,"angelic"=>5],
                "boots" => ["overload"=>3,"enlighted"=>3,"gears"=>3,"springs"=>3,"anti_gravity"=>3,"phoenix"=>3]
            ],
            "mask" => "Reindeer"
        ]
    ];

    public static function archetypes(): array{
        return self::ARCHETYPES;
    }

    private static function armorPiece(string $slot, int $color, string $setId, array $enchants, string $mask): Armor{
        $piece = match($slot){
            "helmet" => VanillaItems::LEATHER_CAP(),
            "chestplate" => VanillaItems::LEATHER_TUNIC(),
            "leggings" => VanillaItems::LEATHER_PANTS(),
            default => VanillaItems::LEATHER_BOOTS()
        };
        $piece->setCustomColor(Color::fromRGB($color));
        $piece->setCustomName("§6§lG-SET §f".strtoupper($slot));
        $piece->setLore([
            "§7Cosmic Custom G-Set",
            "§7Base set: §f".ucwords(str_replace("_"," ",$setId)),
            "§7Heroic Armor Upgrade: §eBlueprint marker only",
            "§eHoly White Scroll: §aActive death protection",
            "§0[ONHOLYPROTECTED]",
            "§7Enchant Slots: 15",
            "§0[ONCAP:15]",
            "§0[ONSET:".$setId."]",
            "§0[ONHEROICARMOR:1]",
            ...($slot === "helmet" ? ["§dMask: §f".$mask,"§0[ONMASK:".strtoupper(str_replace(" ","_",$mask))."]"] : [])
        ]);
        $piece->addEnchantment(new \pocketmine\item\enchantment\EnchantmentInstance(\pocketmine\item\enchantment\VanillaEnchantments::PROTECTION(), 4));
        $piece->addEnchantment(new \pocketmine\item\enchantment\EnchantmentInstance(\pocketmine\item\enchantment\VanillaEnchantments::UNBREAKING(), 3));
        return CosmicEnchantItemCodec::writeItem($piece, $enchants);
    }

    private static function weapon(Item $item, string $name, array $enchants, array $lore = []): Item{
        $item->setCustomName($name);
        $item->setLore(["§7Cosmic God Weapon", ...$lore, "§7Enchant Slots: 15", "§0[ONCAP:15]", "§eKill Tracker: §f0", "§0[ONKILLTRACKER:0]"]);
        $item->addEnchantment(new \pocketmine\item\enchantment\EnchantmentInstance(\pocketmine\item\enchantment\VanillaEnchantments::UNBREAKING(), 3));
        return CosmicEnchantItemCodec::writeItem($item, $enchants);
    }

    /** @return Item[] */
    public static function createLoadout(string $archetype): array{
        $id = strtolower(trim($archetype));
        $aliases = [
            "yeti" => ["base"=>"tank","set"=>"yeti","color"=>0x55CFE8,"name"=>"Yeti Medic","weapon"=>["blessed"=>5,"lifesteal"=>5,"vampire"=>4,"rage"=>3]],
            "dragon" => ["base"=>"attack","set"=>"dragon_slayer","color"=>0xD94A32,"name"=>"Dragon Slayer","weapon"=>["deathbringer"=>4,"molten"=>5,"rage"=>6,"execute"=>5]],
            "yijki" => ["base"=>"tank","set"=>"mother_of_yijki","color"=>0xD8B64C,"name"=>"Mother of Yijki","weapon"=>["lifesteal"=>5,"blessed"=>5,"trap"=>5,"cleave"=>4]],
            "supreme" => ["base"=>"attack","set"=>"supreme","color"=>0xF0B83D,"name"=>"Supreme Overlord","weapon"=>["rage"=>7,"execute"=>7,"deathbringer"=>4,"lifesteal"=>5]],
            "koth" => ["base"=>"tank","set"=>"koth","color"=>0xC7A84A,"name"=>"KOTH Warden","weapon"=>["cleave"=>7,"blessed"=>5,"enrage"=>5,"trap"=>4]]
        ];
        if(isset($aliases[$id])){
            $alias=$aliases[$id];
            $profile=self::ARCHETYPES[$alias["base"]];
            $profile["set"]=$alias["set"];
            $profile["color"]=$alias["color"];
            $profileName=$alias["name"];
            $profile["weapon_enchants"]=$alias["weapon"];
        }elseif(isset(self::ARCHETYPES[$id])){
            $profile=self::ARCHETYPES[$id];
        }else{return [];}
        $profile["armor"]["helmet"]["celestial"]=1;
        $profile["armor"]["helmet"]["unbreakable"]=3;
        $profile["armor"]["chestplate"]["guardian"]=5;
        $profile["armor"]["chestplate"]["fortitude"]=5;
        $profile["armor"]["chestplate"]["arcane_ward"]=5;
        $profile["armor"]["leggings"]["resilience"]=5;
        $profile["armor"]["leggings"]["nullify"]=3;
        $profile["armor"]["leggings"]["rejuvenation"]=3;
        $profile["armor"]["boots"]["voidstep"]=4;
        $profile["armor"]["boots"]["phoenix"]=3;
        $profileName=$profileName??$profile["name"];
        $profile["weapon_enchants"]=array_merge(["rage"=>6,"lifesteal"=>5,"execute"=>7,"vampire"=>3,"disarmor"=>8,"trap"=>3,"featherweight"=>3,"divine_immolation"=>4,"frostbite"=>5,"plague"=>4,"stormcaller"=>3,"executioner"=>4,"blood_pact"=>3,"second_wind"=>3,"phoenix"=>2,"berserker"=>4,"vampiric"=>5],$profile["weapon_enchants"]??[]);
        $pieces = [];
        foreach(["helmet","chestplate","leggings","boots"] as $slot){
            $pieces[] = self::armorPiece($slot, $profile["color"], $profile["set"], $profile["armor"][$slot], $profile["mask"]);
        }

        if($id === "bow"){
            $bow = self::weapon(VanillaItems::BOW(), "§b§lG-BOW §fRANGER", [
                "teleblock"=>5,"snipe"=>5,"longbow"=>5,"cringe"=>1,"virus"=>4,"frostbite"=>5,"plague"=>4,"stormcaller"=>3,"executioner"=>4
            ], ["§7Power V · Punch II · Flame I · Infinity I","§7Snipe / Longbow / Virus custom enchant slots"]);
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::POWER(), 5));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PUNCH(), 2));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::FLAME(), 1));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::INFINITY(), 1));
            $pieces[] = $bow;
            $pieces[] = VanillaItems::ARROW()->setCount(64);
        }else{
            $sword = self::weapon(VanillaItems::DIAMOND_SWORD(), "§6§lG-SWORD", ($profile["weapon_enchants"] ?? ["rage"=>6,"lifesteal"=>5,"execute"=>7,"vampire"=>3,"disarmor"=>8,"trap"=>3,"featherweight"=>3,"divine_immolation"=>4]), ["§7Sharpness V · Fire Aspect II","§7Soul Tracker: enabled"]);
            $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 5));
            $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::FIRE_ASPECT(), 2));
            $pieces[] = $sword;
            if($id === "attack"){
                $axe = self::weapon(VanillaItems::DIAMOND_AXE(), "§c§lG-AXE", ["cleave"=>7,"blessed"=>4,"enrage"=>3,"rage"=>6]);
                $axe->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 5));
                $pieces[] = $axe;
            }
            $bow = self::weapon(VanillaItems::BOW(), "§bG-BOW", ["teleblock"=>5,"cringe"=>1]);
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::POWER(), 5));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PUNCH(), 2));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::FLAME(), 1));
            $bow->addEnchantment(new EnchantmentInstance(VanillaEnchantments::INFINITY(), 1));
            $pieces[] = $bow;
            $pieces[] = VanillaItems::ARROW()->setCount(64);
        }

        $pieces[] = VanillaItems::GOLDEN_APPLE()->setCount(16);
        $pieces[] = VanillaItems::ENDER_PEARL()->setCount(16);
        $pieces[] = \pocketmine\block\VanillaBlocks::COBWEB()->asItem()->setCount(16);
        $pieces[] = VanillaItems::GOLDEN_CARROT()->setCount(32);
        $soulGem = CosmicEnchantItemCodec::makeSoulGem(500);
        $soulGem->setCustomName("§d§lSoul Gem §7[500 Souls]");
        $pieces[] = $soulGem;
        return $pieces;
    }

    public static function giveLoadout(Player $player, string $archetype): bool{
        $items = self::createLoadout($archetype);
        if($items === []){ return false; }
        $id = strtolower(trim($archetype));
        $profileName = match($id){
            "yeti"=>"Yeti Medic", "dragon"=>"Dragon Slayer", "yijki"=>"Mother of Yijki", "supreme"=>"Supreme Overlord", "koth"=>"KOTH Warden",
            default => self::ARCHETYPES[$id]["name"] ?? "Cosmic G-Set"
        };
        foreach(array_slice($items, 4) as $item){
            foreach($player->getInventory()->addItem($item) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
            }
        }
        $armor = $player->getArmorInventory();
        $armor->setHelmet($items[0]);
        $armor->setChestplate($items[1]);
        $armor->setLeggings($items[2]);
        $armor->setBoots($items[3]);
        $player->sendMessage("§6G-SET TEST BLUEPRINT: §f".$profileName."§7. Admin-issued reference loadout; faction crafting progression is separate.");
        return true;
    }
}
