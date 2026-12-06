<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\item\Item;
use pocketmine\entity\Human;
use pocketmine\player\Player;

final class CosmicEnchantItemCodec{
    private const ITEM_PREFIX = "§0[ON:";
    private const BOOK_PREFIX = "§0[ONBOOK:";
    private const VOUCHER_PREFIX = "§0[ONVOUCHER:";

    /** @return array<string, int> */
    public static function readItem(Item $item): array{
        $result=[];
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ON:([a-z0-9_]+):([1-9][0-9]*)\]$/',$line,$m)===1){
                $result[$m[1]]=(int)$m[2];
            }
        }
        return $result;
    }

    /** @param array<string, int> $enchantments */
    public static function writeItem(Item $item,array $enchantments):Item{
        $lore=[];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line,self::ITEM_PREFIX)&&!str_starts_with($line,"§8[C] ")&&$line!=="§8Cosmic Enchantments"){
                $lore[]=$line;
            }
        }
        $lore[]="§8Cosmic Enchantments";
        foreach($enchantments as $id=>$level){
            $lore[]="§8[C] §7".ucwords(str_replace("_"," ",$id))." §f".$level;
            $lore[]=self::ITEM_PREFIX.$id.":".$level."]";
        }
        $item->setLore($lore);
        return $item;
    }

    public static function makeVoucher(string $tier):Item{
        $item=\pocketmine\item\VanillaItems::BOOK()->setCustomName("§d".ucfirst($tier)." Enchantment Book");
        $item->setLore(["§7Cosmic Enchanter voucher","§7Right-click to redeem or use §f/ces redeem","§0[ONVOUCHER:".$tier."]"]);
        return $item;
    }

    /** @return array{tier:string}|null */
    public static function readVoucher(Item $item):?array{
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONVOUCHER:(simple|unique|elite|ultimate|legendary)\]$/',$line,$m)===1){
                return ["tier"=>$m[1]];
            }
        }
        return null;
    }

    public static function makeBook(string $id,int $level,int $success,int $destroy,string $name,string $tier):Item{
        $item=\pocketmine\item\VanillaItems::ENCHANTED_BOOK()->setCustomName("§d".$name." §7Enchanted Book");
        $item->setLore([
            "§7Rarity: §f".strtoupper($tier),
            "§7Level: §f".$level,
            "§aSuccess rate: §f".$success."%",
            "§cDestroy rate: §f".$destroy."%",
            "§8Use /ces apply <slot> while holding this book.",
            "§0[ONBOOK:".$id.":".$level.":".$success.":".$destroy."]"
        ]);
        return $item;
    }

    /** @return array{id:string,level:int,success:int,destroy:int}|null */
    public static function readBook(Item $item):?array{
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONBOOK:([a-z0-9_]+):([1-9][0-9]*):([0-9]{1,3}):([0-9]{1,3})\]$/',$line,$m)===1){
                return ["id"=>$m[1],"level"=>(int)$m[2],"success"=>(int)$m[3],"destroy"=>(int)$m[4]];
            }
        }
        return null;
    }

    public static function makeTntCharge():Item{
        $item=\pocketmine\block\VanillaBlocks::TNT()->asItem()->setCustomName("§cRescue TNT Charge");
        $item->setLore(["§7Breaks a nearby derp rescue gate when detonated.","§0[ONUTILITY:rescue_tnt]"]);
        return $item;
    }

    public static function makeCreeperEgg():Item{
        $item=\pocketmine\item\VanillaItems::EGG()->setCustomName("§2Creeper Egg");
        $item->setLore(["§7A throwable explosive rescue charge.","§0[ONUTILITY:creeper_egg]"]);
        return $item;
    }

    /** @return string|null */
    public static function readRescueUtility(Item $item):?string{
        foreach($item->getLore() as $line){
            if($line==="§0[ONUTILITY:rescue_tnt]"){return "tnt";}
            if($line==="§0[ONUTILITY:creeper_egg]"){return "creeper";}
        }
        return null;
    }

    public static function applyWhiteScroll(Item $item):Item{
        $lore=$item->getLore();
        if(!in_array("§0[ONPROTECTED]",$lore,true)){
            $lore[]="§7White Scroll Protection";
            $lore[]="§0[ONPROTECTED]";
            $item->setLore($lore);
        }
        return $item;
    }

    public static function isProtected(Item $item):bool{
        return in_array("§0[ONPROTECTED]",$item->getLore(),true);
    }

    public static function removeProtection(Item $item):Item{
        $lore=array_values(array_filter($item->getLore(),static fn(string $line):bool=>$line!=="§0[ONPROTECTED]"&&$line!=="§7White Scroll Protection"));
        $item->setLore($lore);
        return $item;
    }

    public static function getItemCapacity(Item $item,int $default=4):int{
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONCAP:(1[0-5]|[4-9])\]$/',$line,$m)===1){return (int)$m[1];}
        }
        return $default;
    }

    public static function applyCapacityOrb(Item $item,int $newCapacity):Item{
        $lore=[];
        foreach($item->getLore() as $line){
            if(!str_starts_with($line,"§0[ONCAP:")&&!str_starts_with($line,"§7Enchant Slots:")){$lore[]=$line;}
        }
        $lore[]="§7Enchant Slots: ".$newCapacity;
        $lore[]="§0[ONCAP:".$newCapacity."]";
        $item->setLore($lore);
        return $item;
    }

    public static function makeEnchantmentOrb():Item{
        $item=\pocketmine\item\VanillaItems::ENDER_PEARL()->setCustomName("§bEnchantment Orb");
        $item->setLore(["§7Adds one custom enchantment slot to a weapon or armor piece.","§0[ONUTILITY:enchant_orb]"]);
        return $item;
    }

    public static function makeMagicDust(int $bonus=10):Item{
        $item=\pocketmine\item\VanillaItems::GLOWSTONE_DUST()->setCustomName("§eMagic Dust +".$bonus."%");
        $item->setLore(["§7Increases an enchanted book's success rate by ".$bonus."%.","§0[ONUTILITY:magic_dust:".$bonus."]"]);
        return $item;
    }

    public static function readMagicDust(Item $item):?int{
        foreach($item->getLore() as $line){if(preg_match('/^§0\[ONUTILITY:magic_dust:([1-9][0-9]?)\]$/',$line,$m)===1){return (int)$m[1];}}
        return null;
    }

    public static function makeRandomizationScroll():Item{
        $item=\pocketmine\item\VanillaItems::PAPER()->setCustomName("§dRandomization Scroll");
        $item->setLore(["§7Rerolls the success and destruction rates of an enchanted book.","§0[ONUTILITY:randomization_scroll]"]);
        return $item;
    }

    public static function isRandomizationScroll(Item $item):bool{
        return in_array("§0[ONUTILITY:randomization_scroll]",$item->getLore(),true);
    }

    public static function makeTransmogScroll():Item{
        $item=\pocketmine\item\VanillaItems::PAPER()->setCustomName("§dTransmog Scroll");
        $item->setLore(["§7Sorts custom enchantments by Cosmic rarity and adds an enchantment count.","§0[ONUTILITY:transmog_scroll]"]);
        return $item;
    }

    public static function isTransmogScroll(Item $item):bool{
        return in_array("§0[ONUTILITY:transmog_scroll]",$item->getLore(),true);
    }

    public static function makeBlackScroll():Item{
        $item=\pocketmine\item\VanillaItems::INK_SAC()->setCustomName("§8Black Scroll");
        $item->setLore(["§7Extracts one random custom enchantment from a piece of gear.","§0[ONUTILITY:black_scroll]"]);
        return $item;
    }

    public static function isBlackScroll(Item $item):bool{
        return in_array("§0[ONUTILITY:black_scroll]",$item->getLore(),true);
    }

    public static function isEnchantmentOrb(Item $item):bool{
        return in_array("§0[ONUTILITY:enchant_orb]",$item->getLore(),true);
    }

    public static function makeWhiteScroll():Item{
        $item=\pocketmine\item\VanillaItems::PAPER()->setCustomName("§fWhite Scroll");
        $item->setLore(["§7Protects one item from destruction on a failed enchantment application.","§0[ONUTILITY:white_scroll]"]);
        return $item;
    }

    public static function makeHolyWhiteScroll(): Item{
        $item=\pocketmine\item\VanillaItems::PAPER()->setCustomName("§f§lHoly White Scroll");
        $item->setLore(["§7Protects one item from being lost on death.","§0[ONUTILITY:holy_white_scroll]"]);
        return $item;
    }

    public static function isHolyWhiteScroll(Item $item): bool{
        return in_array("§0[ONUTILITY:holy_white_scroll]", $item->getLore(), true);
    }

    public static function applyHolyWhiteScroll(Item $item): Item{
        $lore=$item->getLore();
        if(!self::isHolyProtected($item)){
            $lore[]="§fHoly White Scroll Protection";
            $lore[]="§0[ONHOLYPROTECTED]";
            $item->setLore($lore);
        }
        return $item;
    }

    public static function isHolyProtected(Item $item): bool{
        return in_array("§0[ONHOLYPROTECTED]", $item->getLore(), true);
    }

    public static function removeHolyProtection(Item $item): Item{
        $item->setLore(array_values(array_filter($item->getLore(), static fn(string $line): bool => $line !== "§0[ONHOLYPROTECTED]" && $line !== "§fHoly White Scroll Protection")));
        return $item;
    }
    public static function makeSoulGem(int $charges = 1): Item{
        $charges = max(1, min(2000, $charges));
        $item=\pocketmine\item\VanillaItems::NETHER_STAR()->setCustomName("§dSoul Gem §7[".$charges." Souls]");
        $item->setLore(["§7Stored Soul charges: §d".$charges,"§0[ONSOULGEM]","§0[ONSOULCHARGES:".$charges."]"]);
        return $item;
    }

    public static function readSoulCharges(Item $item): ?int{
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[ONSOULCHARGES:([0-9]{1,4})\]$/', $line, $m) === 1){
                return (int)$m[1];
            }
        }
        return null;
    }

    public static function hasSoulGem(Human $player): bool{
        foreach($player->getInventory()->getContents() as $item){
            if(in_array("§0[ONSOULGEM]",$item->getLore(),true) && (self::readSoulCharges($item) ?? $item->getCount()) > 0){ return true; }
        }
        return false;
    }

    public static function consumeSoulGem(Human $player): bool{
        $inventory=$player->getInventory();
        foreach($inventory->getContents() as $slot=>$item){
            if(!in_array("§0[ONSOULGEM]",$item->getLore(),true)){ continue; }
            $charges = self::readSoulCharges($item);
            if($charges !== null){
                if($charges <= 0){ continue; }
                if($charges === 1){
                    $inventory->setItem($slot, \pocketmine\item\VanillaItems::AIR());
                }else{
                    $remaining = $charges - 1;
                    $lore = [];
                    foreach($item->getLore() as $line){
                        if(str_starts_with($line, "§7Stored Soul charges:") || str_starts_with($line, "§0[ONSOULCHARGES:")){ continue; }
                        $lore[] = $line;
                    }
                    $lore[] = "§7Stored Soul charges: §d".$remaining;
                    $lore[] = "§0[ONSOULCHARGES:".$remaining."]";
                    $item->setCustomName("§dSoul Gem §7[".$remaining." Souls]");
                    $item->setLore($lore);
                    $inventory->setItem($slot, $item);
                }
                return true;
            }
            $inventory->setItem($slot,$item->getCount()<=1?\pocketmine\item\VanillaItems::AIR():$item->setCount($item->getCount()-1));
            return true;
        }
        return false;
    }

    public static function hasArmorSetCrystal(Item $item): bool{
        return in_array("§0[ONCRYSTAL]",$item->getLore(),true);
    }

    public static function applyArmorSetCrystal(Item $item): Item{
        $lore=$item->getLore();
        if(!self::hasArmorSetCrystal($item)){
            $lore[]="§bArmor Set Crystal Applied";
            $lore[]="§0[ONCRYSTAL]";
            $item->setLore($lore);
        }
        return $item;
    }

    public static function makeArmorSetCrystal(): Item{
        $item=\pocketmine\item\VanillaItems::DIAMOND()->setCustomName("§bArmor Set Crystal");
        $item->setLore(["§7Applies a crystal slot to one armor piece.","§0[ONUTILITY:armor_set_crystal]"]);
        return $item;
    }

    public static function isArmorSetCrystalItem(Item $item): bool{
        return in_array("§0[ONUTILITY:armor_set_crystal]",$item->getLore(),true);
    }

    public static function isWhiteScroll(Item $item):bool{
        return in_array("§0[ONUTILITY:white_scroll]",$item->getLore(),true);
    }
}
