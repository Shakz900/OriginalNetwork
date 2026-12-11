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
        }        if($sub==="soulgem"||$sub==="crystal"||$sub==="holy_scroll"||$sub==="heroic_scroll"||$sub==="godly_scroll"||$sub==="mastery_shard"){
            if(!$sender->hasPermission("originalnetwork.admin")){$sender->sendMessage("§cYou cannot create special Cosmic materials.");return true;}
            $item=match($sub){"soulgem"=>CosmicEnchantItemCodec::makeSoulGem(),"holy_scroll"=>CosmicEnchantItemCodec::makeHolyWhiteScroll(),"heroic_scroll"=>CosmicEnchantItemCodec::makeHeroicBlackScroll(),"godly_scroll"=>CosmicEnchantItemCodec::makeGodlyBlackScroll(),"mastery_shard"=>CosmicEnchantItemCodec::makeMasteryShard(),default=>CosmicEnchantItemCodec::makeArmorSetCrystal()};
            foreach($sender->getInventory()->addItem($item) as $leftover){$sender->getWorld()->dropItem($sender->getPosition(),$leftover);}
            $sender->sendMessage("§aSpecial Cosmic material issued: ".match($sub){"soulgem"=>"Soul Gem","holy_scroll"=>"Holy White Scroll","heroic_scroll"=>"Heroic Black Scroll","godly_scroll"=>"Godly Black Scroll","mastery_shard"=>"Mastery Shard",default=>"Armor Set Crystal"}.".");
            return true;
        }
        if($sub==="crystalapply"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces crystalapply <inventory-slot 0-35>");return true;}
            $this->plugin->getCosmicEnchantService()->applyArmorSetCrystal($sender,(int)$args[1]);
            return true;
        }
        if($sub==="omniapply"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces omniapply <inventory-slot 0-35>");return true;}
            $this->plugin->getCosmicEnchantService()->applyOmniCrystal($sender,(int)$args[1]);
            return true;
        }
        if($sub==="antimkitapply"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces antimkitapply <inventory-slot 0-35>");return true;}
            $this->plugin->getCosmicEnchantService()->applyAntiMKitCrystal($sender,(int)$args[1]);
            return true;
        }
        if($sub==="extractcrystal"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces extractcrystal <inventory-slot 0-35>");return true;}
            $this->plugin->getCosmicEnchantService()->extractCrystal($sender,(int)$args[1]);
            return true;
        }
        if($sub==="antimkit"||$sub==="extractor"){
            if(!$sender->hasPermission("originalnetwork.admin")){$sender->sendMessage("§cYou cannot create special Cosmic materials.");return true;}
            $item=$sub==="antimkit"?CosmicEnchantItemCodec::makeAntiMKitCrystal((string)($args[1]??"ghost")):CosmicEnchantItemCodec::makeCrystalExtractor();
            foreach($sender->getInventory()->addItem($item) as $leftover){$sender->getWorld()->dropItem($sender->getPosition(),$leftover);}
            $sender->sendMessage("§aSpecial Cosmic material issued: ".($sub==="antimkit"?"Anti M-Kit Crystal":"Crystal Extractor").".");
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
        if(!in_array($sub,["help","apply","protect","holy","orb","dust","reroll","extract","transmog","extractheroic","extractgodly","shard","crystalapply","omniapply","antimkitapply","extractcrystal"],true)){
            $this->plugin->getCosmicEnchantService()->search($sender,$sub);
            return true;
        }
        if($sub==="extractgodly"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])||!isset($args[2])){$sender->sendMessage("§cUsage: /ces extractgodly <inventory-slot 0-35> <enchantment-id>");return true;}
            $this->plugin->getCosmicEnchantService()->extractGodly($sender,(int)$args[1],(string)$args[2]);
            return true;
        }
        if($sub==="shard"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces shard <book-slot 0-35>");return true;}
            $this->plugin->getCosmicEnchantService()->applyMasteryShard($sender,(int)$args[1]);
            return true;
        }
        if(in_array($sub,["apply","protect","holy","orb","dust","reroll","extract","transmog","extractheroic"],true)){
            if(!isset($args[1])||!ctype_digit((string)$args[1])){$sender->sendMessage("§cUsage: /ces ".$sub." <inventory-slot 0-35>");return true;}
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
                "extractheroic"=>$service->extractHeroic($sender,$slot),
                "transmog"=>$service->transmogItem($sender,$slot)
            };
            return true;
        }
        $sender->sendMessage("§dCosmic Enchanting §7| §f/enchanter §8| §f/ces redeem §8| §f/ces apply|protect|holy|orb|dust|reroll|extract|transmog <slot>");
        return true;
    }
}
