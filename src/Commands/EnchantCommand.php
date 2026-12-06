<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class EnchantCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("ces","Cosmic enchantment books, scrolls and application","/ces <item-type|enchantment-name|redeem|apply|protect|holy|orb|dust|reroll|extract|transmog>");
        $this->setAliases(["cosmic","ce"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(!$sender instanceof Player){$sender->sendMessage("This command can only be used in-game.");return true;}
        $sub=strtolower($args[0]??"help");
        if($sub==="list"){
            $page=isset($args[1])&&ctype_digit((string)$args[1])?(int)$args[1]:1;
            $this->plugin->getCosmicEnchantService()->showCatalogPage($sender,$page);
            return true;
        }
        if($sub==="info"){
            $this->plugin->getCosmicEnchantService()->showInfo($sender,(string)($args[1]??""));
            return true;
        }        if($sub==="soulgem"||$sub==="crystal"||$sub==="holy_scroll"){
            if(!$sender->hasPermission("originalnetwork.admin")){$sender->sendMessage("§cYou cannot create special Cosmic materials.");return true;}
            $item=match($sub){"soulgem"=>CosmicEnchantItemCodec::makeSoulGem(),"holy_scroll"=>CosmicEnchantItemCodec::makeHolyWhiteScroll(),default=>CosmicEnchantItemCodec::makeArmorSetCrystal()};
            foreach($sender->getInventory()->addItem($item) as $leftover){$sender->getWorld()->dropItem($sender->getPosition(),$leftover);}
            $sender->sendMessage("§aSpecial Cosmic material issued: ".($sub==="soulgem"?"Soul Gem":($sub==="holy_scroll"?"Holy White Scroll":"Armor Set Crystal")).".");
            return true;
        }
        if($sub==="crystalapply"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces crystalapply <inventory-slot 0-35>");return true;}
            $slot=(int)$args[1];$inventory=$sender->getInventory();$crystal=$inventory->getItemInHand();
            if(!CosmicEnchantItemCodec::isArmorSetCrystalItem($crystal)||$slot<0||$slot>=36||$slot===$inventory->getHeldItemIndex()){$sender->sendMessage("§cHold an Armor Set Crystal and choose another inventory slot.");return true;}
            $target=$inventory->getItem($slot);$enchants=CosmicEnchantItemCodec::readItem($target);
            foreach($enchants as $id=>$level){$definition=$this->plugin->getEnchantments()->get($id);if($definition?->tier===\Network\Core\Enchantments\EnchantmentTier::MASTERY){$sender->sendMessage("§cMastery enchantments block Armor Set Crystals on the same item.");return true;}}
            if(!$target instanceof \pocketmine\item\Durable||CosmicEnchantItemCodec::hasArmorSetCrystal($target)){$sender->sendMessage("§cChoose an uncrystalled durable armor piece.");return true;}
            $inventory->setItemInHand($crystal->getCount()<=1?\pocketmine\item\VanillaItems::AIR():$crystal->setCount($crystal->getCount()-1));
            $inventory->setItem($slot,CosmicEnchantItemCodec::applyArmorSetCrystal($target));
            $sender->sendMessage("§bArmor Set Crystal applied.");
            return true;
        }
        if($sub==="redeem"){
            $this->plugin->getCosmicEnchantService()->redeem($sender);
            return true;
        }
        if($sub==="search"){
            $this->plugin->getCosmicEnchantService()->search($sender,(string)($args[1]??""));
            return true;
        }
        if(!in_array($sub,["help","apply","protect","holy","orb","dust","reroll","extract","transmog"],true)){
            $this->plugin->getCosmicEnchantService()->search($sender,$sub);
            return true;
        }
        if(in_array($sub,["apply","protect","holy","orb","dust","reroll","extract","transmog"],true)){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){
                $sender->sendMessage("§cUsage: /ces ".$sub." <inventory-slot 0-35>");
                return true;
            }
            $slot=(int)$args[1];
            $service=$this->plugin->getCosmicEnchantService();
            match($sub){
                "apply"=>$service->apply($sender,$slot),
                "protect"=>$service->protectItem($sender,$slot),
                "holy"=>$service->protectHolyItem($sender,$slot),
                "orb"=>$service->applyOrb($sender,$slot),
                "dust"=>$service->applyMagicDust($sender,$slot),
                "reroll"=>$service->rerollBook($sender,$slot),
                "extract"=>$service->extractEnchantment($sender,$slot),
                "transmog"=>$service->transmogItem($sender,$slot)
            };
            return true;
        }
        $sender->sendMessage("§dCosmic Enchanting §7| §f/enchanter §8| §f/ces redeem §8| §f/ces apply|protect|holy|orb|dust|reroll|extract|transmog <slot>");
        return true;
    }
}
