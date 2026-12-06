<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use Network\Core\UI\MenuForm;
use pocketmine\item\VanillaItems;
use pocketmine\item\Axe;
use pocketmine\item\Armor;
use pocketmine\item\Bow;
use pocketmine\item\Hoe;
use pocketmine\item\Pickaxe;
use pocketmine\item\Shovel;
use pocketmine\item\Sword;
use pocketmine\item\Tool;
use pocketmine\inventory\ArmorInventory;
use pocketmine\item\Durable;
use pocketmine\player\Player;
use pocketmine\world\sound\XpCollectSound;
use RuntimeException;

final class CosmicEnchantService{
    private const COSTS=["simple"=>400,"unique"=>800,"elite"=>2500,"ultimate"=>5000,"legendary"=>25000];

    public function __construct(private Main $plugin){}

    public function openEnchanter(Player $player):void{
        $buttons=[];
        foreach(self::COSTS as $tier=>$cost){$buttons[]="§d".strtoupper($tier)." §7— ".$cost." XP / book";}
        $buttons[]="§7Back";
        $tiers=array_keys(self::COSTS);
        $player->sendForm(new MenuForm("§l§dCOSMIC ENCHANTER","§7Exchange experience for random enchantment-book vouchers.\n§7Official CosmicPE primary rarity tiers and published XP prices.",$buttons,function(Player $p,int $i)use($tiers):void{
            if(isset($tiers[$i])){$this->openPurchaseAmount($p,$tiers[$i]);}
        }));
    }

    private function openPurchaseAmount(Player $player,string $tier):void{
        $unit=self::COSTS[$tier];
        $buttons=["§a1 Book §7— ".$unit." XP","§e8 Books §7— ".($unit*8)." XP","§616 Books §7— ".($unit*16)." XP","§7Back"];
        $player->sendForm(new MenuForm("§l§d".strtoupper($tier)." BOOKS","§7Choose a quantity. Books are randomised when redeemed.\n§fYour current XP: §e".$player->getXpManager()->getCurrentTotalXp(),$buttons,function(Player $p,int $i)use($tier,$unit):void{
            $amount=[1,8,16][$i]??0;
            if($amount>0){$this->purchase($p,$tier,$amount,$unit*$amount);}
            else{$this->openEnchanter($p);}
        }));
    }

    private function purchase(Player $player,string $tier,int $amount,int $cost):void{
        if(!isset(self::COSTS[$tier])||!in_array($amount,[1,8,16],true)){return;}
        $xp=$player->getXpManager();
        if($xp->getCurrentTotalXp()<$cost){
            $player->sendMessage("§cNot enough XP. Required: ".$cost."; available: ".$xp->getCurrentTotalXp().".");
            return;
        }
        if(!$xp->subtractXp($cost)){
            $player->sendMessage("§cXP payment was cancelled by another plugin.");
            return;
        }
        $voucher=CosmicEnchantItemCodec::makeVoucher($tier);
        $voucher->setCount($amount);
        $leftovers=$player->getInventory()->addItem($voucher);
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
        $player->sendMessage("§aPurchased ".$amount." ".$tier." enchantment book voucher(s) for ".$cost." XP.");
        $player->sendMessage("§7Hold a voucher and use §f/ces redeem §7to reveal a random book.");
    }

    public function redeem(Player $player):void{
        $inventory=$player->getInventory();
        $held=$inventory->getItemInHand();
        $voucher=CosmicEnchantItemCodec::readVoucher($held);
        if($voucher===null){$player->sendMessage("§cHold an Enchantment Book voucher to redeem it.");return;}
        $tier=$voucher["tier"];
        $candidates=[];
        foreach($this->plugin->getEnchantments()->all() as $definition){
            if($definition->tier->value!==$tier || $definition->referenceOnly){continue;}
            $candidates[]=$definition;
        }
        if($candidates===[]){$player->sendMessage("§cNo enchantments are registered for that tier.");return;}
        $definition=$candidates[array_rand($candidates)];
        $level=random_int(1,$definition->maximumLevel);
        $success=random_int(45,100);
        $destroy=random_int(0,25);
        $book=CosmicEnchantItemCodec::makeBook($definition->id,$level,$success,$destroy,$definition->name,$tier);
        $remaining=$held->getCount()-1;
        if($remaining<=0){$inventory->setItemInHand(VanillaItems::AIR());}
        else{$held->setCount($remaining);$inventory->setItemInHand($held);}
        $leftovers=$inventory->addItem($book);
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
        $player->sendMessage("§dBOOK REVEALED: §f".$definition->name." ".$level." §7[".strtoupper($tier)."]");
        $player->sendMessage("§aSuccess: ".$success."% §8| §cDestroy: ".$destroy."%");
    }


    private function isSlotCompatible(\pocketmine\item\Item $item, string $slotMetadata) : bool{
        $tokens = preg_split('/\s+and\s+/i', trim($slotMetadata)) ?: [];
        foreach($tokens as $token){
            $compatible = match(trim($token)){
                "Armor" => $item instanceof Armor,
                "Helmet" => $item instanceof Armor && $item->getArmorSlot() === ArmorInventory::SLOT_HEAD,
                "Chestplate" => $item instanceof Armor && $item->getArmorSlot() === ArmorInventory::SLOT_CHEST,
                "Leggings" => $item instanceof Armor && $item->getArmorSlot() === ArmorInventory::SLOT_LEGS,
                "Boots" => $item instanceof Armor && $item->getArmorSlot() === ArmorInventory::SLOT_FEET,
                "Axe" => $item instanceof Axe,
                "Sword" => $item instanceof Sword,
                "Bow" => $item instanceof Bow,
                "Pickaxe" => $item instanceof Pickaxe,
                "Tool" => $item instanceof Tool || $item instanceof Hoe || $item instanceof Shovel,
                "Weapon" => $item instanceof Sword || $item instanceof Axe || $item instanceof Bow,
                default => false
            };
            if($compatible){
                return true;
            }
        }
        return false;
    }
    public function apply(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();
        if($targetSlot<0||$targetSlot>=36){$player->sendMessage("§cTarget slot must be between 0 and 35.");return;}
        if($targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cThe target item cannot be in the same slot as the book.");return;}
        $book=$inventory->getItemInHand();
        $data=CosmicEnchantItemCodec::readBook($book);
        if($data===null){$player->sendMessage("§cHold a revealed Cosmic Enchantment Book first.");return;}
        $target=$inventory->getItem($targetSlot);
        if($target->isNull()){$player->sendMessage("§cThat inventory slot is empty.");return;}
        $definition=$this->plugin->getEnchantments()->get($data["id"]);
        if($definition===null){$player->sendMessage("§cThat enchantment is no longer in the catalogue.");return;}
        $slotMetadata=(string)($this->plugin->getCosmicCatalog()[$data["id"]]["slot"]??"Weapon and Armor");
        if($slotMetadata===""||!$this->isSlotCompatible($target,$slotMetadata)){
            $player->sendMessage("§c".$definition->name." can only be applied to: ".$slotMetadata.".");
            return;
        }
        if(!$target instanceof Durable){
            $player->sendMessage("§cCosmic combat enchantments can only be applied to durable gear.");
            return;
        }
        $current=CosmicEnchantItemCodec::readItem($target);
        if($definition->tier===EnchantmentTier::HEROIC){
            $requirements=[
                "deadly_disarmor"=>["disarmor",8],
                "godly_overload"=>["overload",3],
                "demonic_lifesteal"=>["lifesteal",5]
            ];
            if(isset($requirements[$definition->id])){
                [$baseId,$requiredLevel]=$requirements[$definition->id];
                if(($current[$baseId]??0)<$requiredLevel){
                    $player->sendMessage("§cHeroic requirement: apply ".ucwords(str_replace("_"," ",$baseId))." ".$requiredLevel." to this item first.");
                    return;
                }
            }
        }
        if($definition->tier===EnchantmentTier::MASTERY && CosmicEnchantItemCodec::hasArmorSetCrystal($target)){
            $player->sendMessage("§cMastery enchantments cannot share an item with an Armor Set Crystal.");
            return;
        }
        $maximum=CosmicEnchantItemCodec::getItemCapacity($target,(int)$this->plugin->getConfig()->getNested("enchantments.maximum-active-per-item",4));
        if(!isset($current[$data["id"]])&&count($current)>=$maximum){
            $player->sendMessage("§cThis item has reached its custom enchantment limit of ".$maximum.". Use an Enchantment Orb to expand it.");
            return;
        }
        if(isset($current[$data["id"]])&&$current[$data["id"]] >= $data["level"]){
            $player->sendMessage("§cThat item already has an equal or higher level of ".$definition->name.".");
            return;
        }
        $inventory->setItemInHand(VanillaItems::AIR());
        if(random_int(1,100)<=$data["success"]){
            $current[$data["id"]]=$data["level"];
            $inventory->setItem($targetSlot,CosmicEnchantItemCodec::writeItem($target,$current));
            $player->sendMessage("§aSUCCESS! §f".$definition->name." ".$data["level"]." §7was applied.");
            return;
        }
        if($data["destroy"]>0&&random_int(1,100)<=$data["destroy"]){
            if(CosmicEnchantItemCodec::isProtected($target)){
                $inventory->setItem($targetSlot,CosmicEnchantItemCodec::removeProtection($target));
                $player->sendMessage("§eThe enchant failed, but the item's White Scroll was consumed to protect it.");
            }else{
                $inventory->setItem($targetSlot,VanillaItems::AIR());
                $player->sendMessage("§cFAILED! The item was destroyed by the book.");
            }
        }else{
            $player->sendMessage("§cThe enchantment book failed. Your item survived.");
        }
    }

    public function protectItem(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();
        $scroll=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isWhiteScroll($scroll)){$player->sendMessage("§cHold a White Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose a different inventory slot between 0 and 35.");return;}
        $target=$inventory->getItem($targetSlot);
        if(!$target instanceof Durable||CosmicEnchantItemCodec::isProtected($target)){$player->sendMessage("§cChoose an unprotected weapon or armor piece.");return;}
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::applyWhiteScroll($target));
        $player->sendMessage("§aWhite Scroll applied. It protects this item from the next failed destructive enchant.");
    }

    public function protectHolyItem(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();
        $scroll=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isHolyWhiteScroll($scroll)){
            $player->sendMessage("§cHold a Holy White Scroll first.");
            return;
        }
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){
            $player->sendMessage("§cChoose a different inventory slot between 0 and 35.");
            return;
        }
        $target=$inventory->getItem($targetSlot);
        if(!$target instanceof Durable||CosmicEnchantItemCodec::isHolyProtected($target)){
            $player->sendMessage("§cChoose an unprotected durable weapon or armour item.");
            return;
        }
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::applyHolyWhiteScroll($target));
        $player->sendMessage("§aHoly White Scroll applied. This item will survive your next death; its protection is consumed on activation.");
    }
    public function applyOrb(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$orb=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isEnchantmentOrb($orb)){$player->sendMessage("§cHold an Enchantment Orb first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose a different inventory slot between 0 and 35.");return;}
        $target=$inventory->getItem($targetSlot);
        if(!$target instanceof Durable){$player->sendMessage("§cOrbs can only be applied to weapons and armor.");return;}
        $capacity=CosmicEnchantItemCodec::getItemCapacity($target,(int)$this->plugin->getConfig()->getNested("enchantments.maximum-active-per-item",4));
        if($capacity>=15){$player->sendMessage("§cThis item already has the maximum 15 custom enchantment slots.");return;}
        $inventory->setItemInHand($orb->getCount()<=1?VanillaItems::AIR():$orb->setCount($orb->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::applyCapacityOrb($target,$capacity+1));
        $player->sendMessage("§aEnchantment Orb applied. Slot capacity: ".$capacity." → ".($capacity+1).".");
    }

    public function applyMagicDust(Player $player,int $bookSlot):void{
        $inventory=$player->getInventory();$dust=$inventory->getItemInHand();$bonus=CosmicEnchantItemCodec::readMagicDust($dust);
        if($bonus===null){$player->sendMessage("§cHold Magic Dust first.");return;}
        if($bookSlot<0||$bookSlot>=36||$bookSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the enchanted-book inventory slot.");return;}
        $target=$inventory->getItem($bookSlot);$data=CosmicEnchantItemCodec::readBook($target);
        if($data===null){$player->sendMessage("§cThat slot does not contain a revealed enchanted book.");return;}
        $definition=$this->plugin->getEnchantments()->get($data["id"]);
        if($definition===null){return;}
        $inventory->setItemInHand($dust->getCount()<=1?VanillaItems::AIR():$dust->setCount($dust->getCount()-1));
        $data["success"]=min(100,$data["success"]+$bonus);
        $inventory->setItem($bookSlot,CosmicEnchantItemCodec::makeBook($definition->id,$data["level"],$data["success"],$data["destroy"],$definition->name,$definition->tier->value));
        $player->sendMessage("§aMagic Dust applied. Success rate is now ".$data["success"]."%.");
    }

    public function rerollBook(Player $player,int $bookSlot):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isRandomizationScroll($scroll)){$player->sendMessage("§cHold a Randomization Scroll first.");return;}
        if($bookSlot<0||$bookSlot>=36||$bookSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the enchanted-book inventory slot.");return;}
        $target=$inventory->getItem($bookSlot);$data=CosmicEnchantItemCodec::readBook($target);
        if($data===null){$player->sendMessage("§cThat slot does not contain a revealed enchanted book.");return;}
        $definition=$this->plugin->getEnchantments()->get($data["id"]);
        if($definition===null){return;}
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $success=random_int(45,100);$destroy=random_int(0,25);
        $inventory->setItem($bookSlot,CosmicEnchantItemCodec::makeBook($definition->id,$data["level"],$success,$destroy,$definition->name,$definition->tier->value));
        $player->sendMessage("§dRates rerolled: §a".$success."% success §8/ §c".$destroy."% destruction.");
    }

    public function transmogItem(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isTransmogScroll($scroll)){$player->sendMessage("§cHold a Transmog Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);$enchantments=CosmicEnchantItemCodec::readItem($target);
        if($enchantments===[]){$player->sendMessage("§cThat item has no custom enchantments to organise.");return;}
        $tierOrder=["simple"=>0,"unique"=>1,"elite"=>2,"ultimate"=>3,"legendary"=>4,"soul"=>5,"heroic"=>6,"mastery"=>7];
        uksort($enchantments,function(string $a,string $b)use($tierOrder):int{
            $da=$this->plugin->getEnchantments()->get($a);
            $db=$this->plugin->getEnchantments()->get($b);
            $ta=$tierOrder[$da?->tier->value??"simple"]??99;
            $tb=$tierOrder[$db?->tier->value??"simple"]??99;
            return ($ta<=>$tb)?:strcmp($da?->name??$a,$db?->name??$b);
        });
        $name=$target->hasCustomName()?$target->getCustomName():$target->getVanillaName();
        $name=preg_replace('/\s+§7\[[0-9]+\]$/','',$name)??$name;
        $target=CosmicEnchantItemCodec::writeItem($target,$enchantments);
        $target->setCustomName($name." §7[".count($enchantments)."]");
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,$target);
        $player->sendMessage("§dTransmog complete. Enchantments sorted by rarity; count: ".count($enchantments).".");
    }

    public function extractEnchantment(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isBlackScroll($scroll)){$player->sendMessage("§cHold a Black Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);$enchantments=CosmicEnchantItemCodec::readItem($target);
        if($enchantments===[]){$player->sendMessage("§cThat item has no custom enchantments to extract.");return;}
        $ids=array_keys($enchantments);$id=$ids[array_rand($ids)];$level=$enchantments[$id];
        $definition=$this->plugin->getEnchantments()->get($id);
        if($definition===null){return;}
        unset($enchantments[$id]);
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::writeItem($target,$enchantments));
        $book=CosmicEnchantItemCodec::makeBook($id,$level,100,0,$definition->name,$definition->tier->value);
        foreach($inventory->addItem($book) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        $player->sendMessage("§8Black Scroll extracted §f".$definition->name." ".$level."§8 into a guaranteed-success book.");
    }

    public function search(Player $player,string $query):void{
        $query=strtolower(trim($query));
        if($query===""){$player->sendMessage("§cUsage: /ces <sword|axe|bow|armor|helmet|boots|pickaxe|enchantment-name>");return;}
        $matches=[];
        foreach($this->plugin->getCosmicCatalog() as $id=>$entry){
            $slot=strtolower((string)($entry["slot"]??""));
            $name=strtolower((string)($entry["name"]??$id));
            $description=strtolower((string)($entry["description"]??""));
            $match=str_contains($slot,$query)||str_contains($name,$query);
            if($query==="armor"){$match=$match||in_array($slot,["helmet","chestplate","leggings","boots"],true)||str_contains($slot,"armor");}
            if($query==="weapon"){$match=$match||str_contains($slot,"sword")||str_contains($slot,"axe")||str_contains($slot,"bow");}
            if(!$match&&strlen($query)>=4){$match=str_contains($description,$query);}
            if($match){$matches[]=["id"=>$id,"entry"=>$entry];}
        }
        usort($matches,static fn(array $a,array $b):int=>strcmp((string)$a["entry"]["name"],(string)$b["entry"]["name"]));
        if($matches===[]){$player->sendMessage("§cNo Cosmic enchantments matched §f".$query."§c.");return;}
        $player->sendMessage("§dCOSMIC SEARCH §7— §f".$query." §8(".count($matches)." matches)");
        foreach(array_slice($matches,0,18) as $match){
            $entry=$match["entry"];
            $active=!(bool)($entry["reference-only"]??true);
            $player->sendMessage(($active?"§a● ":"§7○ ")."§f".$entry["name"]." §7[".strtoupper((string)$entry["tier"])." ".$entry["max-level"]."] §8— §b".$entry["slot"].($active?" §a[PROC ACTIVE]":" §7[CATALOGUED]"));
        }
        if(count($matches)>18){$player->sendMessage("§7Showing first 18 of ".count($matches)." matches.");}
    }

    public function showCatalogPage(Player $player,int $page=1):void{
        $entries=$this->plugin->getCosmicCatalog();
        uasort($entries,static fn(array $a,array $b):int=>strcmp((string)($a["name"]??""),(string)($b["name"]??"")));
        $perPage=20;$total=count($entries);$pages=max(1,(int)ceil($total/$perPage));$page=max(1,min($pages,$page));
        $player->sendMessage("�dCOSMIC ENCHANTMENTS �7� Page ".$page."/".$pages." �8(".$total." total)");
        $slice=array_slice($entries,($page-1)*$perPage,$perPage,true);
        foreach($slice as $id=>$entry){
            $active=!(bool)($entry["reference-only"]??true);
            $chance=(float)($entry["chance"]??0.0);
            $chanceText=$active?($chance>0?number_format($chance*100,1)."% base":"Passive"):"�8catalogue only";
            $player->sendMessage(($active?"�a? ":"�7? ")."�f".($entry["name"]??$id)." �7[".strtoupper((string)($entry["tier"]??""))." ".$entry["max-level"]."] �b".$chanceText." �8".$id);
        }
        $player->sendMessage("�7Use /ces info <id> for description, trigger chance, cooldown and implementation status.");
    }

    public function showInfo(Player $player,string $query):void{
        $id=strtolower(trim(str_replace([" ","-"],"_",$query)));
        $entry=$this->plugin->getCosmicCatalog()[$id]??null;
        if(!is_array($entry)){
            $player->sendMessage("�cUnknown enchantment ID. Use /ces list [page] or /ces search <name>.");
            return;
        }
        $active=!(bool)($entry["reference-only"]??true);
        $chance=(float)($entry["chance"]??0.0);
        $perLevel=(float)($entry["chance-per-level"]??0.0);
        $cooldown=(int)($entry["cooldown-seconds"]??0);
        $player->sendMessage("�d�l".strtoupper((string)($entry["name"]??$id))." �8[".$id."]");
        $player->sendMessage("�7Tier: �f".ucfirst((string)($entry["tier"]??"unknown"))." �8| �7Max level: �f".(int)($entry["max-level"]??1)." �8| �7Slot: �f".(string)($entry["slot"]??"Any"));
        $player->sendMessage("�7Use: �f".(string)($entry["description"]??"No description available."));
        $player->sendMessage("�7Trigger: �f".(string)($entry["trigger"]??"passive")." �8| �7Effect family: �f".(string)($entry["effect"]??"passive"));
        if($active){
            $player->sendMessage("�7Configured proc: �a".($chance>0?number_format($chance*100,1)."% base":"Passive")." �8+ �a".number_format($perLevel*100,1)."%/level �8| �7Cooldown: �f".$cooldown."s");
            $player->sendMessage("�aStatus: live proc handler enabled (subject to item slot and trigger).");
        }else{
            $player->sendMessage("�7Proc chance/cooldown: �8not activated yet; this entry is catalogued, not a live combat proc.");
        }
    }
    public function smokeTest():void{
        $voucher=CosmicEnchantItemCodec::makeVoucher("simple");
        if(CosmicEnchantItemCodec::readVoucher($voucher)!==["tier"=>"simple"]){throw new RuntimeException("Enchantment voucher codec failed");}
        if(CosmicEnchantItemCodec::readSoulCharges(CosmicEnchantItemCodec::makeSoulGem(500))!==500){throw new RuntimeException("Soul Gem charge codec failed");}
        $holy=CosmicEnchantItemCodec::applyHolyWhiteScroll(VanillaItems::DIAMOND_SWORD());
        if(!CosmicEnchantItemCodec::isHolyProtected($holy)||CosmicEnchantItemCodec::isHolyProtected(CosmicEnchantItemCodec::removeHolyProtection($holy))||!CosmicEnchantItemCodec::isHolyWhiteScroll(CosmicEnchantItemCodec::makeHolyWhiteScroll())){throw new RuntimeException("Holy White Scroll protection codec failed");}
        $book=CosmicEnchantItemCodec::makeBook("confusion",1,75,15,"Confusion","simple");
        $bookData=CosmicEnchantItemCodec::readBook($book);
        if($bookData===null||$bookData["id"]!=="confusion"||$bookData["success"]!==75){throw new RuntimeException("Enchantment book codec failed");}
        $sword=CosmicEnchantItemCodec::writeItem(VanillaItems::DIAMOND_SWORD(),["confusion"=>1,"berserk"=>2]);
        if(count(CosmicEnchantItemCodec::readItem($sword))!==2){throw new RuntimeException("Gear enchantment lore codec failed");}
        $sword=CosmicEnchantItemCodec::applyWhiteScroll($sword);
        if(!CosmicEnchantItemCodec::isProtected($sword)||CosmicEnchantItemCodec::isProtected(CosmicEnchantItemCodec::removeProtection($sword))){throw new RuntimeException("White Scroll protection codec failed");}
        $sword=CosmicEnchantItemCodec::applyCapacityOrb($sword,5);
        if(CosmicEnchantItemCodec::getItemCapacity($sword)!==5){throw new RuntimeException("Enchantment Orb capacity codec failed");}
        if(CosmicEnchantItemCodec::readMagicDust(CosmicEnchantItemCodec::makeMagicDust(10))!==10){throw new RuntimeException("Magic Dust codec failed");}
        if(!CosmicEnchantItemCodec::isRandomizationScroll(CosmicEnchantItemCodec::makeRandomizationScroll())){throw new RuntimeException("Randomization Scroll codec failed");}
        if(!CosmicEnchantItemCodec::isBlackScroll(CosmicEnchantItemCodec::makeBlackScroll())){throw new RuntimeException("Black Scroll codec failed");}
        if(!CosmicEnchantItemCodec::isTransmogScroll(CosmicEnchantItemCodec::makeTransmogScroll())){throw new RuntimeException("Transmog Scroll codec failed");}
        if(!CosmicEnchantItemCodec::isEnchantmentOrb(CosmicEnchantItemCodec::makeEnchantmentOrb())){throw new RuntimeException("Enchantment Orb item codec failed");}
        if(CosmicEnchantItemCodec::readRescueUtility(CosmicEnchantItemCodec::makeTntCharge())!=="tnt"||CosmicEnchantItemCodec::readRescueUtility(CosmicEnchantItemCodec::makeCreeperEgg())!=="creeper"){throw new RuntimeException("Derp rescue utility codec failed");}
        foreach(["tank","attack","bow","runner"] as $archetype){
            $loadout=\Network\Core\Gear\CosmicLoadoutService::createLoadout($archetype);
            if(count($loadout)<6){throw new RuntimeException("Cosmic G-set archetype loadout construction failed: ".$archetype);}
            foreach(array_slice($loadout,0,4) as $armorPiece){
                if(!CosmicEnchantItemCodec::isHolyProtected($armorPiece)||CosmicEnchantItemCodec::getItemCapacity($armorPiece)!==15){
                    throw new RuntimeException("G-set armour must carry active Holy White Scroll protection and 15 slots.");
                }
            }
        }
        $attackLoadout=\Network\Core\Gear\CosmicLoadoutService::createLoadout("attack");
        $attackEnchants=CosmicEnchantItemCodec::readItem($attackLoadout[4]);
        foreach(["rage","lifesteal","execute","vampire","disarmor","trap","featherweight","divine_immolation"] as $id){
            if(!isset($attackEnchants[$id])){throw new RuntimeException("Attack G-set is missing functional enchantment ".$id);}
        }
        $bowLoadout=\Network\Core\Gear\CosmicLoadoutService::createLoadout("bow");
        $bowEnchants=CosmicEnchantItemCodec::readItem($bowLoadout[4]);
        foreach(["teleblock","snipe","longbow","virus"] as $id){
            if(!isset($bowEnchants[$id])){throw new RuntimeException("Ranger G-set is missing functional enchantment ".$id);}
        }
        $phantom=\Network\Core\Gear\GearService::phantomPieces();
        $yeti=\Network\Core\Gear\GearService::yetiPieces();
        if(count($phantom)!==4||count($yeti)!==4){throw new RuntimeException("Cosmic leather GSet piece construction failed");}
        foreach(array_merge($phantom,$yeti) as $piece){if($piece->getCustomColor()===null||!$piece->hasCustomName()){throw new RuntimeException("Cosmic leather GSet dye/name metadata failed");}}
    }

    public function giveWhiteScroll(Player $player):void{
        $leftovers=$player->getInventory()->addItem(CosmicEnchantItemCodec::makeWhiteScroll());
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
    }
}
