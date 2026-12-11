<?php
declare(strict_types=1);
namespace Network\Core\Gear;
use pocketmine\color\Color;
use pocketmine\item\Armor;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
final class GearService{
    private const LEATHER_SET_COST_XP = 12000;

    private static function named(Item $item,string $name,array $lore,array $enchants):Item{
        $item->setCustomName($name);$item->setLore($lore);
        foreach($enchants as [$enchantment,$level]){$item->addEnchantment(new EnchantmentInstance($enchantment,$level));}
        return $item;
    }
    public static function godHelmet():Item{return self::named(VanillaItems::DIAMOND_HELMET(),"§6§lGOD HELMET",["§7Cosmic-grade armour","§6Rarity: GODLY","§7Protection IV · Unbreaking III"],[[VanillaEnchantments::PROTECTION(),4],[VanillaEnchantments::UNBREAKING(),3]]);}
    public static function godChestplate():Item{return self::named(VanillaItems::DIAMOND_CHESTPLATE(),"§6§lGOD CHESTPLATE",["§7Cosmic-grade armour","§6Rarity: GODLY","§7Protection IV · Unbreaking III"],[[VanillaEnchantments::PROTECTION(),4],[VanillaEnchantments::UNBREAKING(),3]]);}
    public static function godLeggings():Item{return self::named(VanillaItems::DIAMOND_LEGGINGS(),"§6§lGOD LEGGINGS",["§7Cosmic-grade armour","§6Rarity: GODLY","§7Protection IV · Unbreaking III"],[[VanillaEnchantments::PROTECTION(),4],[VanillaEnchantments::UNBREAKING(),3]]);}
    public static function godBoots():Item{return self::named(VanillaItems::DIAMOND_BOOTS(),"§6§lGOD BOOTS",["§7Cosmic-grade armour","§6Rarity: GODLY","§7Protection IV · Feather Falling IV"],[[VanillaEnchantments::PROTECTION(),4],[VanillaEnchantments::FEATHER_FALLING(),4],[VanillaEnchantments::UNBREAKING(),3]]);}
    public static function godSword():Item{return self::named(VanillaItems::DIAMOND_SWORD(),"§6§lGODFORGED BLADE",["§7A weapon forged in the Void","§6Rarity: GODLY","§7Sharpness V · Fire Aspect II","§7Unbreaking III"],[[VanillaEnchantments::SHARPNESS(),5],[VanillaEnchantments::FIRE_ASPECT(),2],[VanillaEnchantments::UNBREAKING(),3]]);}
    public static function godBow():Item{return self::named(VanillaItems::BOW(),"§b§lVOID RECURVE",["§7A bow from the outer stars","§6Rarity: GODLY","§7Power V · Punch II · Flame I"],[[VanillaEnchantments::POWER(),5],[VanillaEnchantments::PUNCH(),2],[VanillaEnchantments::FLAME(),1],[VanillaEnchantments::UNBREAKING(),3]]);}

    private static function leatherPiece(string $set, string $slot, Armor $armor, int $rgb, string $bonus): Armor{
        $name="§b".$set." ".$slot;
        $armor->setCustomColor(Color::fromRGB($rgb));
        $armor->setCustomName($name);
        $armor->setLore(["§7Cosmic Leather GSet","§fSet: §b".$set,"§bFull-set bonus: §f".$bonus,"§7Equip all four pieces for the full-set bonus."]);
        $armor->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(),2));
        $armor->addEnchantment(new EnchantmentInstance(VanillaEnchantments::UNBREAKING(),3));
        // Set membership is stored in NBT (CosmicEnchantItemCodec), never as
        // a visible §0[...] lore line. markSet mutates the item in place.
        \Network\Core\Enchantments\CosmicEnchantItemCodec::markSet($armor, $set);
        return $armor;
    }

    public static function phantomPieces(): array{
        return [
            self::leatherPiece("PHANTOM","MASK",VanillaItems::LEATHER_CAP(),0x38245E,"Speed I"),
            self::leatherPiece("PHANTOM","TUNIC",VanillaItems::LEATHER_TUNIC(),0x38245E,"Speed I"),
            self::leatherPiece("PHANTOM","LEGGINGS",VanillaItems::LEATHER_PANTS(),0x38245E,"Speed I"),
            self::leatherPiece("PHANTOM","BOOTS",VanillaItems::LEATHER_BOOTS(),0x38245E,"Speed I")
        ];
    }

    public static function yetiPieces(): array{
        return [
            self::leatherPiece("YETI","HOOD",VanillaItems::LEATHER_CAP(),0xB9E7F5,"Resistance I"),
            self::leatherPiece("YETI","COAT",VanillaItems::LEATHER_TUNIC(),0xB9E7F5,"Resistance I"),
            self::leatherPiece("YETI","LEGGINGS",VanillaItems::LEATHER_PANTS(),0xB9E7F5,"Resistance I"),
            self::leatherPiece("YETI","BOOTS",VanillaItems::LEATHER_BOOTS(),0xB9E7F5,"Resistance I")
        ];
    }

    public static function purchaseLeatherSet(Player $player, string $set): bool{
        $set=strtoupper(trim($set));
        if(!in_array($set,["PHANTOM","YETI"],true)){return false;}
        $xp=$player->getXpManager();
        if($xp->getCurrentTotalXp()<self::LEATHER_SET_COST_XP){
            $player->sendMessage("§cA Cosmic Leather GSet costs ".self::LEATHER_SET_COST_XP." XP. You have ".$xp->getCurrentTotalXp().".");
            return false;
        }
        if(!$xp->subtractXp(self::LEATHER_SET_COST_XP)){
            $player->sendMessage("§cXP payment was cancelled; no set was issued.");
            return false;
        }
        $pieces=$set==="PHANTOM"?self::phantomPieces():self::yetiPieces();
        foreach($pieces as $piece){
            foreach($player->getInventory()->addItem($piece) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(),$leftover);
            }
        }
        $player->sendMessage("§bCOSMIC GSET UNLOCKED: §f".$set." §7— equip all four pieces for its set bonus.");
        return true;
    }

    public static function giveGodSet(Player $player):void{
        $items=[self::godSword(),self::godBow(),VanillaItems::ARROW()->setCount(64),VanillaItems::GOLDEN_APPLE()->setCount(16)];
        foreach($items as $item){foreach($player->getInventory()->addItem($item) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}}
        $player->getArmorInventory()->setHelmet(self::godHelmet());$player->getArmorInventory()->setChestplate(self::godChestplate());$player->getArmorInventory()->setLeggings(self::godLeggings());$player->getArmorInventory()->setBoots(self::godBoots());
        $player->sendMessage("§6§lGOD SET UNLOCKED! §r§eYour Godly armour, blade and bow are ready.");
    }
}
