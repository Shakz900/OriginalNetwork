<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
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
    private const COSTS=["simple"=>400,"unique"=>800,"elite"=>2500,"ultimate"=>5000,"legendary"=>25000,"soul"=>50000,"heroic"=>100000,"mastery"=>200000];

    public function __construct(private Main $plugin){}

    /** @param array<string, int> $enchants @return array<string, string> id => tier name, for rarity-coloured lore lines. */
    private function tiersFor(array $enchants): array{
        $tiers = [];
        foreach($enchants as $id => $level){
            $definition = $this->plugin->getEnchantments()->get($id);
            if($definition !== null){ $tiers[$id] = $definition->tier->value; }
        }
        return $tiers;
    }

    /** Enchanter XP cost for one book of $tier, after the Infernal -10% stronghold discount (wiki: Stronghold). */
    private function discountedCost(string $tier, Player $player): int{
        return \Network\Core\Gear\CosmicBuffResolver::enchanterCost(self::COSTS[$tier] ?? 0, $this->plugin->getFactionStrongholds()->enchanterDiscountPercent($player) > 0);
    }

    public function openEnchanter(Player $player):void{
        // Visiting the Enchanter is the "gear up" onboarding step.
        $this->plugin->getOnboarding()->recordGearUp($player->getUniqueId()->toString());
        $entries = [];
        foreach(self::COSTS as $tier => $cost){
            $book = \pocketmine\item\VanillaItems::ENCHANTED_BOOK();
            $book->setCustomName(EnchantmentCatalog::tierColor($tier) . strtoupper($tier));
            $book->setLore(["§7" . $this->discountedCost($tier, $player) . " XP / book.", "§7Exchange experience for random enchantment-book vouchers.", "§7Official CosmicPE primary rarity tiers and published XP prices."]);
            $entries[] = ["item" => $book, "action" => fn(Player $p) => $this->openPurchaseAmount($p, $tier)];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§dCOSMIC ENCHANTER", $entries);
    }

    private function openPurchaseAmount(Player $player,string $tier):void{
        $unit=$this->discountedCost($tier,$player);
        $color=EnchantmentCatalog::tierColor($tier);
        $entries = [];
        foreach([1, 8, 16] as $amount){
            $book = \pocketmine\item\VanillaItems::ENCHANTED_BOOK()->setCount($amount);
            $book->setCustomName($color . $amount . " Book" . ($amount > 1 ? "s" : ""));
            $book->setLore(["§7" . ($unit * $amount) . " XP.", "§7Books are randomised when redeemed.", "§fYour current XP: §e" . $player->getXpManager()->getCurrentTotalXp()]);
            $entries[] = ["item" => $book, "action" => fn(Player $p) => $this->purchase($p, $tier, $amount, $unit * $amount)];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§d" . strtoupper($tier) . " BOOKS", $entries, fn(Player $p) => $this->openEnchanter($p), "§7Back");
    }

    private function purchase(Player $player,string $tier,int $amount,int $cost):void{
        if(!isset(self::COSTS[$tier])||!in_array($amount,[1,8,16],true)){return;}
        // Recomputed from the tier base so the Infernal -10% enchanter
        // discount applies here, not just in the menu display.
        $discounted=$this->plugin->getFactionStrongholds()->enchanterDiscountPercent($player)>0;
        $cost=$this->discountedCost($tier,$player)*$amount;
        $xp=$player->getXpManager();
        if($xp->getCurrentTotalXp()<$cost){
            $player->sendMessage("§cNot enough XP. Required: ".$cost."; available: ".$xp->getCurrentTotalXp().".");
            return;
        }
        if(!$xp->subtractXp($cost)){
            $player->sendMessage("§cXP payment was cancelled by another plugin.");
            return;
        }
        // Daily Challenge: Most XP Spent at Enchanter.
        $this->plugin->getDailyChallenges()->record($player->getUniqueId()->toString(),$player->getName(),\Network\Core\Player\DailyChallengeRules::XP_SPENT_ENCHANTER,$cost);
        $voucher=CosmicEnchantItemCodec::makeVoucher($tier);
        $voucher->setCount($amount);
        $leftovers=$player->getInventory()->addItem($voucher);
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
        $player->sendMessage("§aPurchased ".$amount." ".$tier." enchantment book voucher(s) for ".$cost." XP.".($discounted?" §7(Infernal Stronghold -10% applied.)":""));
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
        $book=CosmicEnchantItemCodec::makeBook($definition->id,$level,$success,$destroy,$definition->name,$tier,$definition->maximumLevel, $definition->slot, $definition->description);
        $remaining=$held->getCount()-1;
        if($remaining<=0){$inventory->setItemInHand(VanillaItems::AIR());}
        else{$held->setCount($remaining);$inventory->setItemInHand($held);}
        $leftovers=$inventory->addItem($book);
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
        $player->sendMessage("§dBOOK REVEALED: §f".$definition->name." ".$level." §7[".strtoupper($tier)."]");
        $player->sendMessage("§aSuccess: ".$success."% §8| §cDestroy: ".$destroy."%");
        // Daily Challenge: Most Enchant Books Opened.
        $this->plugin->getDailyChallenges()->record($player->getUniqueId()->toString(),$player->getName(),\Network\Core\Player\DailyChallengeRules::ENCHANT_BOOKS_OPENED,1);
    }


    /**
     * Item kind for the pure slot-compatibility check. Drag-apply and
     * /ces apply share this path via CosmicEnchantApplyOutcome — one
     * implementation, not two.
     */
    private static function itemKind(\pocketmine\item\Item $item) : string{
        if($item instanceof Armor){
            return match($item->getArmorSlot()){
                ArmorInventory::SLOT_HEAD => "helmet",
                ArmorInventory::SLOT_CHEST => "chestplate",
                ArmorInventory::SLOT_LEGS => "leggings",
                ArmorInventory::SLOT_FEET => "boots",
                default => "armor",
            };
        }
        if($item instanceof Sword){ return "sword"; }
        if($item instanceof Axe){ return "axe"; }
        if($item instanceof Bow){ return "bow"; }
        if($item instanceof Pickaxe){ return "pickaxe"; }
        if($item instanceof Hoe){ return "hoe"; }
        if($item instanceof Shovel){ return "shovel"; }
        if($item instanceof Tool){ return "tool"; }
        return "other";
    }

    private function isSlotCompatible(\pocketmine\item\Item $item, string $slotMetadata) : bool{
        return CosmicEnchantApplyOutcome::isSlotCompatible($slotMetadata, self::itemKind($item));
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
            // Full 47-entry map (CosmicEnchantItemCodec::HEROIC_BASE);
            // epidemic_carrier has no base in the catalogue, so it has
            // no prerequisite to check. The book is NOT consumed when
            // the prerequisite fails — this check runs before consumption.
            $requirement = CosmicEnchantItemCodec::heroicBase($definition->id);
            if($requirement !== null){
                [$baseId,$requiredLevel]=$requirement;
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
        // Wiki: enchanted books cannot be applied on mastery kits unless the
        // book has a Mastery Shard applied to it.
        $hasMastery=false;
        foreach($current as $cid=>$clevel){
            $cdef=$this->plugin->getEnchantments()->get($cid);
            if($cdef!==null && $cdef->tier===EnchantmentTier::MASTERY){$hasMastery=true;break;}
        }
        if($hasMastery && !CosmicEnchantItemCodec::bookHasMasteryShard($book)){
            $player->sendMessage("§cThis is a mastery-kit item. Apply a Mastery Shard to the book first.");
            return;
        }
        $maximum=CosmicEnchantItemCodec::getItemCapacity($target,(int)$this->plugin->getConfig()->getNested("enchantments.maximum-active-per-item",9));
        // Wiki (Milestones): the enchant limit grows with map age (7 at
        // SOTW, +1/day to 13, 15 at day 7, none from day 8). It caps the
        // item capacity above — a 9-capacity item on day 0 holds at most 7.
        $milestoneLimit=$this->plugin->getMilestones()->getEnchantLimit();
        $milestoneBinds=$milestoneLimit<$maximum;
        if($milestoneBinds){$maximum=$milestoneLimit;}
        if(!isset($current[$data["id"]])&&count($current)>=$maximum){
            if($milestoneBinds){
                $nextLimitId=$maximum<13?"enchant_limit_".($maximum+1):($maximum===13?"enchant_limit_15":"enchant_limit_none");
                $player->sendMessage("§cThis item already has ".$maximum." enchantments — the map-age enchant limit. ".$this->plugin->getMilestones()->unlockMessage($nextLimitId));
            }else{
                $player->sendMessage("§cThis item has reached its custom enchantment limit of ".$maximum.". Use an Enchantment Orb to expand it.");
            }
            return;
        }
        if(isset($current[$data["id"]])&&$current[$data["id"]] >= $data["level"]){
            $player->sendMessage("§cThat item already has an equal or higher level of ".$definition->name.".");
            return;
        }
        // Soul enchantments cost souls (50 per book level); check before the
        // book is consumed so a failed check does not eat the book.
        $soulCost=0;
        if($definition->tier===EnchantmentTier::SOUL){
            // Soul Master on the item being enchanted raises the cost
            // (+10% per Soul Master level) — see calculator docblock.
            $soulCost=CosmicEnchantEffectCalculator::soulApplyCost((int)$data["level"], (int)($current["soul_master"] ?? 0));
            if(CosmicEnchantItemCodec::totalSoulCharges($player)<$soulCost){
                $player->sendMessage("§cSoul enchantment needs ".$soulCost." souls in soul gems in your inventory.");
                return;
            }
        }
        // Wiki (Player Ranks): Heroic+ has a 10% chance to not consume the
        // book when applying an enchanted book; Interstellar gets +10%
        // success rate when applying enchanted books.
        $rank=$this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        $keepBook=mt_rand()/mt_getrandmax()< \Network\Core\Player\RankService::bookKeepChance($rank);
        if(!$keepBook){$inventory->setItemInHand(VanillaItems::AIR());}
        $successChance=(int)$data["success"]+(int)round(\Network\Core\Player\RankService::bookSuccessBonus($rank)*100);
        // One shared outcome resolution for /ces apply AND drag-apply —
        // see CosmicEnchantApplyOutcome (unit-tested in tests/run.php).
        $outcome=CosmicEnchantApplyOutcome::resolve(
            $successChance,
            (int)$data["destroy"],
            random_int(1,100),
            random_int(1,100),
            \Network\Core\Player\RankService::bookDestroySaveChance($rank),
            mt_rand()/mt_getrandmax(),
            CosmicEnchantItemCodec::isProtected($target)
        );
        if($outcome===CosmicEnchantApplyOutcome::SUCCESS){
            // Wiki: applying a heroic enchantment removes the respective
            // primary-tier enchantment from the item.
            if($definition->tier===EnchantmentTier::HEROIC){
                $heroicBase=CosmicEnchantItemCodec::heroicBase($definition->id);
                if($heroicBase!==null){unset($current[$heroicBase[0]]);}
            }
            if($soulCost>0){CosmicEnchantItemCodec::consumeSoulCharges($player,$soulCost);}
            $current[$data["id"]]=$data["level"];
            $written = CosmicEnchantItemCodec::writeItem($target,$current,$this->tiersFor($current));
            $inventory->setItem($targetSlot,$written);
            // A completed canonical god set is god-gear gossip: word
            // spreads through the social graph with real facts (who,
            // what, kills/souls) and AI factions plan Warzone ganks on
            // the carrier (AiRandomEventService::god_gear_gank).
            $kind = self::itemKind($target);
            if(\Network\Core\Enchantments\EnchantmentKnowledge::nextMissing($kind, $current) === null && \Network\Core\Enchantments\EnchantmentKnowledge::targetFor($kind) !== []){
                $itemDesc = ($kind === "bow" ? "god bow" : $kind . " god set");
                $this->plugin->getSocialGraph()?->recordGodGear($player->getName(), $itemDesc, CosmicEnchantItemCodec::soulsHarvested($written), CosmicEnchantItemCodec::soulsHarvested($written), time());
            }
            $player->sendMessage("§aSUCCESS! §f".$definition->name." ".$data["level"]." §7was applied.".($keepBook?" §7(Heroic rank: the book was not consumed.)":""));
            return;
        }
        if($outcome===CosmicEnchantApplyOutcome::RANK_SAVED){
            // Wiki (Player Ranks): Heroic+ has a 10% chance to not destroy
            // the item when an enchanted book attempts to destroy it.
            $player->sendMessage("§eThe enchant failed, but your Heroic rank saved the item from destruction.");
        }elseif($outcome===CosmicEnchantApplyOutcome::PROTECTED){
            $inventory->setItem($targetSlot,CosmicEnchantItemCodec::removeProtection($target));
            $player->sendMessage("§eThe enchant failed, but the item's White Scroll was consumed to protect it.");
            // Quest: Saving Grace — Break 3 Whitescrolls.
            $this->plugin->getQuests()->recordEvent($player->getUniqueId()->toString(),\Network\Core\Player\QuestService::EVENT_WHITE_SCROLL_BREAK,1);
        }elseif($outcome===CosmicEnchantApplyOutcome::DESTROYED){
            $inventory->setItem($targetSlot,VanillaItems::AIR());
            $player->sendMessage("§cFAILED! The item was destroyed by the book.");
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
        if(!$target instanceof Durable||CosmicEnchantItemCodec::isHolyCorrupted($target)){
            $player->sendMessage("§cChoose an uncorrupted durable weapon or armour item. This item has already taken 3 Holy White Scrolls and is corrupted.");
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
        $capacity=CosmicEnchantItemCodec::getItemCapacity($target,(int)$this->plugin->getConfig()->getNested("enchantments.maximum-active-per-item",9));
        // Wiki (G-Set Creation): orbs add up to 7 slots — 9 -> 16, or 18
        // on rare special gear. A rated orb rolls its % success rate; the
        // orb is consumed on failure (like a failed crystal application).
        $max=CosmicEnchantItemCodec::maxEnchantCapacity($target);
        if($capacity>=$max){$player->sendMessage("§cThis item already has the maximum ".$max." custom enchantment slots (18 on special G-set gear).");return;}
        $rate=CosmicEnchantItemCodec::readEnchantmentOrbRate($orb);
        $inventory->setItemInHand($orb->getCount()<=1?VanillaItems::AIR():$orb->setCount($orb->getCount()-1));
        if($rate!==null && random_int(1,100)>$rate){$player->sendMessage("§cThe Enchantment Orb failed (".$rate."% success rate) and was consumed.");return;}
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
        $inventory->setItem($bookSlot,CosmicEnchantItemCodec::makeBook($definition->id,$data["level"],$data["success"],$data["destroy"],$definition->name,$definition->tier->value,$definition->maximumLevel, $definition->slot, $definition->description));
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
        // Wiki (G-Set Creation): each enchantment tier has its own
        // Randomization Scroll; a Godly Randomization Scroll works on all
        // tiers. A legacy untiered scroll works on any book.
        $scrollTier=CosmicEnchantItemCodec::readRandomizationScrollTier($scroll);
        if($scrollTier!==null && $scrollTier!=="godly" && $scrollTier!==$definition->tier->value){
            $player->sendMessage("§cThat scroll only rerolls ".ucfirst($scrollTier)." books. Use a ".ucfirst($definition->tier->value)." or Godly Randomization Scroll.");
            return;
        }
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $success=random_int(45,100);$destroy=random_int(0,25);
        $inventory->setItem($bookSlot,CosmicEnchantItemCodec::makeBook($definition->id,$data["level"],$success,$destroy,$definition->name,$definition->tier->value,$definition->maximumLevel, $definition->slot, $definition->description));
        $player->sendMessage("§dRates rerolled: §a".$success."% success §8/ §c".$destroy."% destruction.");
        // Quest: Randomization II/III — Use 10/20 Randomization Scrolls.
        $this->plugin->getQuests()->recordEvent($player->getUniqueId()->toString(),\Network\Core\Player\QuestService::EVENT_RANDOMIZATION,1);
    }

    public function transmogItem(Player $player,int $targetSlot, bool $godly = false):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        if($godly){
            if(!CosmicEnchantItemCodec::isGodlyTransmogScroll($scroll)){$player->sendMessage("§cHold a Godly Transmog Scroll first.");return;}
        }elseif(!CosmicEnchantItemCodec::isTransmogScroll($scroll)){$player->sendMessage("§cHold a Transmog Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);$enchantments=CosmicEnchantItemCodec::readItem($target);
        if($enchantments===[]){$player->sendMessage("§cThat item has no custom enchantments to organise.");return;}
        if(!$godly){
            $enchantments=$this->sortEnchantmentsByRarity($enchantments);
            $this->finishTransmog($player, $targetSlot, $enchantments, $scroll, false);
            return;
        }
        // Godly Transmog: the player CHOOSES the display order — they
        // pick which enchantment shows first, the rest sort by rarity
        // after it. The scroll is only consumed when they pick (closing
        // the window costs nothing); the pending slot is re-validated then.
        $scrollSlot = $inventory->getHeldItemIndex();
        $ids = array_keys($enchantments);
        $entries = [];
        foreach($ids as $id){
            $def = $this->plugin->getEnchantments()->get($id);
            $label = $def !== null ? EnchantmentCatalog::tierColor($def->tier->value) . $def->name . " " . $this->roman($enchantments[$id]) : $id;
            $book = \pocketmine\item\VanillaItems::ENCHANTED_BOOK();
            $book->setCustomName($label);
            $book->setLore(["§7Pick this enchantment to show FIRST on the item.", "§7The rest sort by rarity after it."]);
            $entries[] = ["item" => $book, "action" => function(Player $p) use ($ids, $id, $targetSlot, $scrollSlot) : void{
                $inv = $p->getInventory();
                $scroll = $inv->getItem($scrollSlot);
                if(!CosmicEnchantItemCodec::isGodlyTransmogScroll($scroll)){ $p->sendMessage("§cThe Godly Transmog Scroll is no longer in that slot."); return; }
                $target = $inv->getItem($targetSlot);
                $current = CosmicEnchantItemCodec::readItem($target);
                if($current === [] || !isset($current[$id])){ $p->sendMessage("§cThat item no longer has those enchantments."); return; }
                $rest = $current;
                unset($rest[$id]);
                $ordered = [$id => $current[$id]] + $this->sortEnchantmentsByRarity($rest);
                $this->finishTransmog($p, $targetSlot, $ordered, $scroll, true);
            }];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§dGODLY TRANSMOG", $entries);
    }

    /** Sort enchantments by rarity tier (then name), the normal Transmog order. */
    private function sortEnchantmentsByRarity(array $enchantments): array{
        $tierOrder=["simple"=>0,"unique"=>1,"elite"=>2,"ultimate"=>3,"legendary"=>4,"soul"=>5,"heroic"=>6,"mastery"=>7];
        uksort($enchantments,function(string $a,string $b)use($tierOrder):int{
            $da=$this->plugin->getEnchantments()->get($a);
            $db=$this->plugin->getEnchantments()->get($b);
            $ta=$tierOrder[$da?->tier->value??"simple"]??99;
            $tb=$tierOrder[$db?->tier->value??"simple"]??99;
            return ($ta<=>$tb)?:strcmp($da?->name??$a,$db?->name??$b);
        });
        return $enchantments;
    }

    /** Write the reordered enchantments, consume one scroll, announce. */
    private function finishTransmog(Player $player, int $targetSlot, array $enchantments, \pocketmine\item\Item $scroll, bool $godly): void{
        $inventory = $player->getInventory();
        $target = $inventory->getItem($targetSlot);
        $name=$target->hasCustomName()?$target->getCustomName():$target->getVanillaName();
        $name=preg_replace('/\s+§7\[[0-9]+\]$/','',$name)??$name;
        $target=CosmicEnchantItemCodec::writeItem($target,$enchantments,$this->tiersFor($enchantments));
        $target->setCustomName($name." §7[".count($enchantments)."]");
        $scrollSlot = $inventory->getHeldItemIndex();
        $held = $inventory->getItemInHand();
        if(CosmicEnchantItemCodec::isTransmogScroll($held) || CosmicEnchantItemCodec::isGodlyTransmogScroll($held)){
            $inventory->setItemInHand($held->getCount()<=1?VanillaItems::AIR():$held->setCount($held->getCount()-1));
        }else{
            // The scroll moved since the form opened — consume from its recorded slot.
            $inSlot = $inventory->getItem($scrollSlot);
            if(CosmicEnchantItemCodec::isTransmogScroll($inSlot) || CosmicEnchantItemCodec::isGodlyTransmogScroll($inSlot)){
                $inventory->setItem($scrollSlot, $inSlot->getCount()<=1?VanillaItems::AIR():$inSlot->setCount($inSlot->getCount()-1));
            }
        }
        $inventory->setItem($targetSlot,$target);
        $player->sendMessage($godly ? "§dGodly Transmog complete — you chose the order; count: ".count($enchantments)."." : "§dTransmog complete. Enchantments sorted by rarity; count: ".count($enchantments).".");
    }

    /** Roman numeral for a level (shared with the transmog form labels). */
    private function roman(int $level): string{
        $map = [[10, "X"], [9, "IX"], [5, "V"], [4, "IV"], [1, "I"]];
        $out = "";
        foreach($map as [$value, $numeral]){ while($level >= $value){ $out .= $numeral; $level -= $value; } }
        return $out === "" ? "I" : $out;
    }

    /**
     * Heroic Upgrade (wiki: Utility Items): converts diamond armour-set
     * equipment into its heroic counterpart. The target must be armour
     * that is either diamond or part of a set (our cosmic sets are
     * leather/diamond — the wiki's "diamond armour set" is the set
     * equipment, not the material). Rolls the rate stored on the
     * upgrade; on failure the upgrade is consumed and the gear is
     * unchanged (the wiki gives no destroy rule for this item).
     */
    public function applyHeroicUpgrade(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$upgrade=$inventory->getItemInHand();
        $rate=CosmicEnchantItemCodec::readHeroicUpgrade($upgrade);
        if($rate===null){$player->sendMessage("§cHold a Heroic Upgrade first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the armour inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);
        if(!$target instanceof Armor){$player->sendMessage("§cA Heroic Upgrade only works on armour.");return;}
        $isDiamond = str_contains(strtolower($target->getVanillaName()), "diamond");
        if(!$isDiamond && CosmicEnchantItemCodec::readSetId($target) === null){$player->sendMessage("§cA Heroic Upgrade only works on diamond armour-set equipment.");return;}
        if(CosmicEnchantItemCodec::isHeroicArmor($target)){$player->sendMessage("§cThat piece is already heroic.");return;}
        $inventory->setItemInHand($upgrade->getCount()<=1?VanillaItems::AIR():$upgrade->setCount($upgrade->getCount()-1));
        if(random_int(1, 100) > $rate){$player->sendMessage("§cThe Heroic Upgrade failed (" . $rate . "% success) — the upgrade is gone, your armour is unchanged.");return;}
        $target=CosmicEnchantItemCodec::markHeroicArmor($target);
        $lore=$target->getLore();$lore[]="§6Heroic Armour";$target->setLore($lore);
        $inventory->setItem($targetSlot,$target);
        $player->sendMessage("§6That armour is now heroic.");
    }

    /**
     * Item Lore Crystal (wiki: Utility Items): applies a custom line of
     * lore to equipment. The text is typed in a form (a drag cannot
     * express it); the crystal is only consumed when the player submits
     * the form. Lines are capped at 60 characters (plugin decision —
     * the wiki gives no cap; it keeps lore spam out of names/lore).
     * The coloured variant allows § colour codes in the line.
     */
    public function applyItemLoreCrystal(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$crystal=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isItemLoreCrystal($crystal)){$player->sendMessage("§cHold an Item Lore Crystal first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);
        if($target->isNull()){$player->sendMessage("§cChoose a piece of gear to write lore on.");return;}
        $coloured = CosmicEnchantItemCodec::isColouredItemLoreCrystal($crystal);
        $crystalSlot = $inventory->getHeldItemIndex();
        $player->sendForm(new \Network\Core\UI\TextInputForm("§l§cITEM LORE CRYSTAL", "§7Type the custom lore line for this item." . ($coloured ? "\n§7Colour codes (§) work on this crystal." : "\n§7Colour codes are stripped on a plain crystal."), "Lore line…", function(Player $p, ?string $text) use ($targetSlot, $crystalSlot, $coloured): void{
            if($text === null || trim($text) === ""){ $p->sendMessage("§cNo lore line typed — the crystal was not used."); return; }
            $text = trim($text);
            if(!$coloured){ $text = str_replace("§", "", $text); }
            if(mb_strlen($text) > 60){ $p->sendMessage("§cThat lore line is too long (max 60 characters)."); return; }
            $inv = $p->getInventory();
            $crystal = $inv->getItem($crystalSlot);
            if(!CosmicEnchantItemCodec::isItemLoreCrystal($crystal)){ $p->sendMessage("§cThe Item Lore Crystal is no longer in that slot."); return; }
            $target = $inv->getItem($targetSlot);
            if($target->isNull()){ $p->sendMessage("§cThat gear is no longer in that slot."); return; }
            $lore = $target->getLore();
            $lore[] = "§7" . $text;
            $target->setLore($lore);
            $inv->setItem($crystalSlot, $crystal->getCount()<=1?VanillaItems::AIR():$crystal->setCount($crystal->getCount()-1));
            $inv->setItem($targetSlot, $target);
            $p->sendMessage("§cLore written: §7" . $text);
        }));
    }

    /**
     * Soul Tracker (wiki: Utility Items): drag a tracker onto gear to
     * attach it. Souls the tracker already holds are RELEASED first as
     * a Soul Gem (the wiki's "previously tracked souls will be released
     * on application"), then the tier moves onto the gear with 0 stored
     * souls — future kills while wearing it feed the gear's tracker.
     */
    public function applySoulTracker(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$tracker=$inventory->getItemInHand();
        $state=CosmicEnchantItemCodec::readSoulTracker($tracker);
        if($state===null){$player->sendMessage("§cHold a Soul Tracker first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);
        if($target->isNull()){$player->sendMessage("§cChoose a piece of gear to attach the tracker to.");return;}
        if(CosmicEnchantItemCodec::readSoulTracker($target) !== null){$player->sendMessage("§cThat gear already has a Soul Tracker.");return;}
        $inventory->setItemInHand($tracker->getCount()<=1?VanillaItems::AIR():$tracker->setCount($tracker->getCount()-1));
        if($state["souls"] > 0){
            $leftovers = $inventory->addItem(CosmicEnchantItemCodec::makeSoulGem($state["souls"]));
            foreach($leftovers as $item){ $player->getWorld()->dropItem($player->getPosition(), $item); }
            $player->sendMessage("§dReleased §f" . $state["souls"] . " §dtracked souls as a Soul Gem.");
        }
        $inventory->setItem($targetSlot, CosmicEnchantItemCodec::attachSoulTracker($target, $state["tier"], 0));
        $player->sendMessage("§dSoul Tracker §7[" . ucfirst($state["tier"]) . "] §dattached — kills while wearing this gear feed it.");
    }

    /**
     * /withdrawsouls <amount>: withdraw harvested souls from the item in
     * hand (a tracker, or gear carrying one) as a Soul Gem. Falls back
     * to the first tracker in the inventory when the held item has none.
     */
    public function withdrawSouls(Player $player,int $amount):void{
        if($amount < 1){$player->sendMessage("§cUsage: /withdrawsouls <amount>");return;}
        $inventory=$player->getInventory();
        $slot = $inventory->getHeldItemIndex();
        $item = $inventory->getItemInHand();
        $state = CosmicEnchantItemCodec::readSoulTracker($item);
        if($state === null){
            $slot = null;
            foreach($inventory->getContents() as $s => $candidate){
                if(CosmicEnchantItemCodec::readSoulTracker($candidate) !== null){ $slot = $s; $item = $candidate; $state = CosmicEnchantItemCodec::readSoulTracker($candidate); break; }
            }
        }
        if($state === null || $slot === null){$player->sendMessage("§cYou have no Soul Tracker with harvested souls — hold one, or wear gear with one attached.");return;}
        if($amount > $state["souls"]){$player->sendMessage("§cThat tracker only holds §d" . $state["souls"] . " §csouls.");return;}
        $inventory->setItem($slot, CosmicEnchantItemCodec::setSoulTrackerSouls($item, $state["souls"] - $amount));
        $leftovers = $inventory->addItem(CosmicEnchantItemCodec::makeSoulGem($amount));
        foreach($leftovers as $dropped){ $player->getWorld()->dropItem($player->getPosition(), $dropped); }
        $player->sendMessage("§dWithdrew §f" . $amount . " §dsouls as a Soul Gem.");
    }

    /** /splitsouls <amount>: split a Soul Gem into a second gem of $amount. */
    public function splitSouls(Player $player,int $amount):void{
        if($amount < 1){$player->sendMessage("§cUsage: /splitsouls <amount>");return;}
        $inventory=$player->getInventory();
        foreach($inventory->getContents() as $slot => $item){
            $charges = CosmicEnchantItemCodec::readSoulCharges($item);
            if($charges === null || $charges <= $amount){ continue; }
            $inventory->setItem($slot, CosmicEnchantItemCodec::writeSoulCharges($item, $charges - $amount));
            $leftovers = $inventory->addItem(CosmicEnchantItemCodec::makeSoulGem($amount));
            foreach($leftovers as $dropped){ $player->getWorld()->dropItem($player->getPosition(), $dropped); }
            $player->sendMessage("§dSplit §f" . $amount . " §dsouls off into a new Soul Gem.");
            return;
        }
        $player->sendMessage("§cYou need a Soul Gem holding more than " . $amount . " souls to split.");
    }

    /** Enchanter XP cost of one book of $tier (base price, no discount) — the AI climb pays the same price as players. */
    public static function bookCostXp(string $tier): int{
        return self::COSTS[strtolower(trim($tier))] ?? 0;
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
        // A normal black scroll never extracts heroic or mastery enchants.
        if($definition->tier===EnchantmentTier::HEROIC || $definition->tier===EnchantmentTier::MASTERY){
            $player->sendMessage("§cA normal Black Scroll cannot extract heroic or mastery enchantments. Use a Heroic or Godly Black Scroll.");
            return;
        }
        unset($enchantments[$id]);
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::writeItem($target,$enchantments,$this->tiersFor($enchantments)));
        // Wiki (G-Set Creation): the extracted book carries "the same
        // success rate stated on the scroll, 100% destroy rate".
        $rate=CosmicEnchantItemCodec::readBlackScrollRate($scroll);
        $book=CosmicEnchantItemCodec::makeBook($id,$level,$rate,100,$definition->name,$definition->tier->value,$definition->maximumLevel, $definition->slot, $definition->description);
        foreach($inventory->addItem($book) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        $player->sendMessage("§8Black Scroll extracted §f".$definition->name." ".$level."§8 into a book (".$rate."% success). §cWarning: this book has a 100% destroy rate (wiki).");
    }

    public function extractHeroic(Player $player,int $targetSlot):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        $range=CosmicEnchantItemCodec::readHeroicBlackScroll($scroll);
        if($range===null){$player->sendMessage("§cHold a Heroic Black Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $target=$inventory->getItem($targetSlot);$enchantments=CosmicEnchantItemCodec::readItem($target);
        $heroic=[];
        foreach($enchantments as $id=>$level){
            $definition=$this->plugin->getEnchantments()->get($id);
            if($definition!==null && $definition->tier===EnchantmentTier::HEROIC){$heroic[$id]=$level;}
        }
        if($heroic===[]){$player->sendMessage("§cThat item has no heroic enchantments to extract.");return;}
        $ids=array_keys($heroic);$id=$ids[array_rand($ids)];$level=$heroic[$id];
        $definition=$this->plugin->getEnchantments()->get($id);
        if($definition===null){return;}
        unset($enchantments[$id]);
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::writeItem($target,$enchantments,$this->tiersFor($enchantments)));
        $success=random_int($range["min"],$range["max"]);
        $book=CosmicEnchantItemCodec::makeBook($id,$level,$success,0,$definition->name,$definition->tier->value,$definition->maximumLevel, $definition->slot, $definition->description);
        foreach($inventory->addItem($book) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        $player->sendMessage("§5Heroic Black Scroll extracted §f".$definition->name." ".$level."§5 into a book (".$success."% success).");
    }

    public function extractGodly(Player $player,int $targetSlot,string $enchantId):void{
        $inventory=$player->getInventory();$scroll=$inventory->getItemInHand();
        $range=CosmicEnchantItemCodec::readGodlyBlackScroll($scroll);
        if($range===null){$player->sendMessage("§cHold a Godly Black Scroll first.");return;}
        if($targetSlot<0||$targetSlot>=36||$targetSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the gear inventory slot.");return;}
        $id=strtolower(trim(str_replace([" ","-"],"_",$enchantId)));
        $target=$inventory->getItem($targetSlot);$enchantments=CosmicEnchantItemCodec::readItem($target);
        if(!isset($enchantments[$id])){$player->sendMessage("§cThat item does not have that enchantment.");return;}
        $level=$enchantments[$id];
        $definition=$this->plugin->getEnchantments()->get($id);
        if($definition===null){return;}
        unset($enchantments[$id]);
        $inventory->setItemInHand($scroll->getCount()<=1?VanillaItems::AIR():$scroll->setCount($scroll->getCount()-1));
        $inventory->setItem($targetSlot,CosmicEnchantItemCodec::writeItem($target,$enchantments,$this->tiersFor($enchantments)));
        $success=random_int($range["min"],$range["max"]);
        $book=CosmicEnchantItemCodec::makeBook($id,$level,$success,0,$definition->name,$definition->tier->value,$definition->maximumLevel, $definition->slot, $definition->description);
        foreach($inventory->addItem($book) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        $player->sendMessage("§6Godly Black Scroll extracted §f".$definition->name." ".$level."§6 into a book (".$success."% success).");
    }

    public function applyMasteryShard(Player $player,int $bookSlot):void{
        $inventory=$player->getInventory();$shard=$inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isMasteryShard($shard)){$player->sendMessage("§cHold a Mastery Shard first.");return;}
        if($bookSlot<0||$bookSlot>=36||$bookSlot===$inventory->getHeldItemIndex()){$player->sendMessage("§cChoose the enchanted-book inventory slot.");return;}
        $target=$inventory->getItem($bookSlot);$data=CosmicEnchantItemCodec::readBook($target);
        if($data===null){$player->sendMessage("§cThat slot does not contain a revealed enchanted book.");return;}
        $inventory->setItemInHand($shard->getCount()<=1?VanillaItems::AIR():$shard->setCount($shard->getCount()-1));
        $inventory->setItem($bookSlot,CosmicEnchantItemCodec::markBookWithMasteryShard($target));
        $player->sendMessage("§dMastery Shard applied. This book can now be used on mastery-kit items.");
    }

    /**
     * Armor Set Crystal — ONE implementation shared by /ces crystalapply
     * and the drag-apply listener (drag the crystal onto an armor piece).
     * Moved here from EnchantCommand so the command and the drag path
     * cannot drift apart. The crystal is only consumed when the roll
     * passes and the codec confirms the crystal slot was written.
     */
    public function applyArmorSetCrystal(Player $player, int $slot) : void{
        $inventory = $player->getInventory();
        $crystal = $inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isArmorSetCrystalItem($crystal) || $slot < 0 || $slot >= 36 || $slot === $inventory->getHeldItemIndex()){
            $player->sendMessage("§cHold an Armor Set Crystal and choose another inventory slot.");
            return;
        }
        $target = $inventory->getItem($slot);
        $enchants = CosmicEnchantItemCodec::readItem($target);
        foreach($enchants as $id => $level){
            $definition = $this->plugin->getEnchantments()->get($id);
            if($definition?->tier === EnchantmentTier::MASTERY){ $player->sendMessage("§cMastery enchantments block Armor Set Crystals on the same item."); return; }
        }
        if(!$target instanceof \pocketmine\item\Armor || CosmicEnchantItemCodec::readSetId($target) !== null || CosmicEnchantItemCodec::isOmni($target)){
            $player->sendMessage("§cChoose a plain (non-set) durable armor piece. Crystals cannot be applied to named set pieces or Omni armor.");
            return;
        }
        if(CosmicEnchantItemCodec::hasArmorSetCrystal($target) || CosmicEnchantItemCodec::hasAntiMKitCrystal($target)){ $player->sendMessage("§cThat piece already has a crystal (1 crystal per piece)."); return; }
        $setId = CosmicEnchantItemCodec::readArmorSetCrystalSetId($crystal);
        // Crystals carrying a success rate (e.g. event crystals) roll it:
        // a failed roll consumes the crystal and applies nothing.
        // Crystals without a stored rate (e.g. admin-issued) apply at
        // 100%. The Crystal Golem pet adds its pending bonus (+0.5% per
        // pet level, up to +5%) to the roll, consumed exactly once.
        $successRate = CosmicEnchantItemCodec::readArmorSetCrystalSuccessRate($crystal);
        if($successRate !== null){
            $petBonus = $this->plugin->getPets()->consumePendingBonus($player->getUniqueId()->toString(), "next_crystal_bonus");
            $effectiveRate = (int)min(100, $successRate + $petBonus);
            if(mt_rand(1, 100) > $effectiveRate){
                $inventory->setItemInHand($crystal->getCount() <= 1 ? VanillaItems::AIR() : $crystal->setCount($crystal->getCount() - 1));
                $player->sendMessage("§cThe Armor Set Crystal shattered — its " . $effectiveRate . "% success roll failed. The armor piece is unchanged.");
                return;
            }
        }
        $result = CosmicEnchantItemCodec::applyArmorSetCrystal($target, $setId, $successRate);
        if(!CosmicEnchantItemCodec::hasArmorSetCrystal($result)){ $player->sendMessage("§cThat crystal could not be applied (unknown set on the crystal, or the piece already has a crystal)."); return; }
        $inventory->setItemInHand($crystal->getCount() <= 1 ? VanillaItems::AIR() : $crystal->setCount($crystal->getCount() - 1));
        $inventory->setItem($slot, $result);
        $player->sendMessage("§bArmor Set Crystal applied" . ($setId !== null ? " (§f" . ucwords(str_replace("_", " ", $setId)) . "§b bonuses)" : "") . ".");
    }

    /**
     * Omni Crystal — previously the item existed but NO apply path existed
     * at all (applyOmniCrystal in the codec had zero callers). Now:
     * /ces omniapply <slot> and dragging the crystal onto an armor piece.
     * Rejects named set pieces (including Ancient) and already-Omni pieces,
     * per the codec's wiki note. The crystal is consumed only on success.
     */
    public function applyOmniCrystal(Player $player, int $slot) : void{
        $inventory = $player->getInventory();
        $crystal = $inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isOmniCrystalItem($crystal) || $slot < 0 || $slot >= 36 || $slot === $inventory->getHeldItemIndex()){
            $player->sendMessage("§cHold an Omni Crystal and choose another inventory slot.");
            return;
        }
        $target = $inventory->getItem($slot);
        if(!$target instanceof \pocketmine\item\Armor){
            $player->sendMessage("§cOmni Crystals can only be applied to armor pieces.");
            return;
        }
        if(CosmicEnchantItemCodec::isOmni($target)){ $player->sendMessage("§cThat piece is already Omni armor."); return; }
        if(CosmicEnchantItemCodec::readSetId($target) !== null){ $player->sendMessage("§cOmni Crystals cannot be applied to named set pieces (including Ancient)."); return; }
        $result = CosmicEnchantItemCodec::applyOmniCrystal($target);
        if(!CosmicEnchantItemCodec::isOmni($result)){ $player->sendMessage("§cThat crystal could not be applied."); return; }
        $inventory->setItemInHand($crystal->getCount() <= 1 ? VanillaItems::AIR() : $crystal->setCount($crystal->getCount() - 1));
        $inventory->setItem($slot, $result);
        $player->sendMessage("§dOmni Crystal applied — that piece now counts as any set piece for full-set bonuses.");
    }

    /**
     * Anti M-Kit Crystal (wiki: Crystals). One crystal per piece, never
     * on M-Kit armor (armor carrying mastery enchants). Negates the
     * enemy mastery enchants of its type while the wearer is not
     * silenced (Blackout disables it). Same shape as the armor-set
     * crystal apply: /ces antimkitapply <slot> and drag-apply.
     */
    public function applyAntiMKitCrystal(Player $player, int $slot) : void{
        $inventory = $player->getInventory();
        $crystal = $inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isAntiMKitCrystalItem($crystal) || $slot < 0 || $slot >= 36 || $slot === $inventory->getHeldItemIndex()){
            $player->sendMessage("§cHold an Anti M-Kit Crystal and choose another inventory slot.");
            return;
        }
        $target = $inventory->getItem($slot);
        $enchants = CosmicEnchantItemCodec::readItem($target);
        foreach($enchants as $id => $level){
            $definition = $this->plugin->getEnchantments()->get($id);
            if($definition?->tier === EnchantmentTier::MASTERY){ $player->sendMessage("§cAnti M-Kit Crystals cannot be applied to M-Kit armor."); return; }
        }
        if(!$target instanceof \pocketmine\item\Armor){
            $player->sendMessage("§cChoose an armor piece. Anti M-Kit Crystals can only be applied to armor.");
            return;
        }
        if(CosmicEnchantItemCodec::hasArmorSetCrystal($target) || CosmicEnchantItemCodec::hasAntiMKitCrystal($target)){ $player->sendMessage("§cThat piece already has a crystal (1 crystal per piece)."); return; }
        $type = CosmicEnchantItemCodec::readAntiMKitCrystalType($crystal);
        if($type === null){ $player->sendMessage("§cThat crystal has no type."); return; }
        $result = CosmicEnchantItemCodec::applyAntiMKitCrystal($target, $type);
        if(!CosmicEnchantItemCodec::hasAntiMKitCrystal($result)){ $player->sendMessage("§cThat crystal could not be applied."); return; }
        $inventory->setItemInHand($crystal->getCount() <= 1 ? VanillaItems::AIR() : $crystal->setCount($crystal->getCount() - 1));
        $inventory->setItem($slot, $result);
        $player->sendMessage("§5Anti M-Kit Crystal applied §7(" . ucwords(str_replace("_", " ", $type)) . " — negates its enemy mastery enchants).");
    }

    /**
     * Crystal Extractor (wiki: Crystals). Drag the extractor (or
     * /ces extractcrystal <slot>) onto an armor piece: the piece's
     * crystal comes back as an item at the rate stored when it was
     * applied, and the piece is left crystal-free (NBT + lore fully
     * removed). Omni Crystals cannot be extracted — they are a flag,
     * not a crystal item.
     */
    public function extractCrystal(Player $player, int $slot) : void{
        $inventory = $player->getInventory();
        $extractor = $inventory->getItemInHand();
        if(!CosmicEnchantItemCodec::isCrystalExtractorItem($extractor) || $slot < 0 || $slot >= 36 || $slot === $inventory->getHeldItemIndex()){
            $player->sendMessage("§cHold a Crystal Extractor and choose another inventory slot.");
            return;
        }
        $target = $inventory->getItem($slot);
        if(!$target instanceof \pocketmine\item\Armor){
            $player->sendMessage("§cChoose an armor piece to extract from.");
            return;
        }
        if(CosmicEnchantItemCodec::isOmni($target) && !CosmicEnchantItemCodec::hasArmorSetCrystal($target) && !CosmicEnchantItemCodec::hasAntiMKitCrystal($target)){
            $player->sendMessage("§cOmni Crystals cannot be extracted.");
            return;
        }
        [$result, $crystal] = CosmicEnchantItemCodec::removeCrystal($target);
        if($crystal === null){ $player->sendMessage("§cThat piece has no crystal to extract."); return; }
        $inventory->setItemInHand($extractor->getCount() <= 1 ? VanillaItems::AIR() : $extractor->setCount($extractor->getCount() - 1));
        $inventory->setItem($slot, $result);
        foreach($inventory->addItem($crystal) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $player->sendMessage("§5Crystal extracted §7— the piece is crystal-free and the crystal is back in your inventory.");
    }

    // ------------------------------------------------------------ tinkerer ---

    /**
     * Secret Dust amounts by tier — PLUGIN DEFAULTS: the wiki publishes no
     * amounts. XP is 100 * 1-based tier index (Simple 100 … Mastery 800),
     * also a plugin default.
     */
    private const TINKER_DUST = ["simple" => 1, "unique" => 2, "elite" => 4, "ultimate" => 6, "legendary" => 10, "soul" => 15, "heroic" => 20, "mastery" => 25];
    private const TINKER_TIER_ORDER = ["simple", "unique", "elite", "ultimate", "legendary", "soul", "heroic", "mastery"];

    /** Trade the held enchantment book for Secret Dust + XP. Returns false when the player is not holding a book. */
    public function tinkerBook(Player $player): bool{
        $inventory = $player->getInventory();
        $held = $inventory->getItemInHand();
        $data = CosmicEnchantItemCodec::readBook($held);
        if($data === null){
            $player->sendMessage("§cHold an enchantment book to tinker it.");
            return false;
        }
        $definition = $this->plugin->getEnchantments()->get($data["id"]);
        if($definition === null){
            $player->sendMessage("§cThat enchantment is no longer in the catalogue.");
            return false;
        }
        $tier = $definition->tier->value;
        $index = array_search($tier, self::TINKER_TIER_ORDER, true);
        if($index === false){
            $player->sendMessage("§cThat book's tier cannot be tinkered.");
            return false;
        }
        $dust = self::TINKER_DUST[$tier] ?? 1;
        $xp = 100 * ($index + 1);
        $inventory->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
        $secret = CosmicEnchantItemCodec::makeSecretDust($dust);
        foreach($inventory->addItem($secret) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        if($xp > 0){ $player->getXpManager()->addXp($xp); }
        $player->sendMessage("§6TINKERED §7— §f" . $definition->name . " " . $data["level"] . " §7became §f" . $dust . " Secret Dust §7+ §e" . $xp . " XP§7.");
        return true;
    }

    /**
     * REMOVED 2026-12-11: tinkering special set armor into a 20%
     * Armor Set Crystal was removed by CosmicPE (changelog 2025-08-05:
     * "Removed the ability to /tinker armor set pieces into single
     * crystals to ensure steady map progression"). Conflict recorded:
     * the older Crystals wiki page still says tinkering awards it —
     * the later changelog wins for the current game. The Tinkerer now
     * only trades books for Secret Dust; set armor is refused with
     * this explanation instead of silently doing nothing.
     * Armor Set Crystals still exist from events, End, bosses, ruins,
     * /bah, lootboxes and Cosmic Crates.
     */
    public function tinker(Player $player): bool{
        $held = $player->getInventory()->getItemInHand();
        if(CosmicEnchantItemCodec::readBook($held) !== null){
            return $this->tinkerBook($player);
        }
        if(CosmicEnchantItemCodec::readSetId($held) !== null){
            $player->sendMessage("§cSet armor can no longer be tinkered into crystals (removed on CosmicPE 2025-08-05 to keep map progression steady). Crystals come from events, the End, bosses, ruins, /bah, lootboxes and Cosmic Crates.");
            return false;
        }
        $player->sendMessage("§6Tinkerer: §7hold an enchantment book to trade it for Secret Dust.");
        return false;
    }

    // ------------------------------------------------------------ alchemist ---

    /** Book-combining is restricted to these tiers unless an Alchemy Shard is held. */
    private const PRIMARY_TIERS = ["simple", "unique", "elite", "ultimate", "legendary"];

    /** Wiki book-combine XP: base + 26*(L-2), L = result level. */
    private const BOOK_COMBINE_BASE_XP = ["simple" => 286, "unique" => 572, "elite" => 1912, "ultimate" => 2580];
    /** Wiki book-combine XP for Legendary and shard-allowed tiers: 30000 + 1912*(L-2). */
    private const BOOK_COMBINE_OTHER_XP = [30000, 1912];

    /** Wiki dust-combine XP per unit of result rate, by dust tier. */
    private const DUST_COMBINE_XP_PER_RATE = ["unique" => 130.0, "elite" => 406.0, "ultimate" => 812.5, "legendary" => 4062.5];

    private function hasAlchemyShard(Player $player): bool{
        foreach($player->getInventory()->getContents() as $item){
            if(CosmicEnchantItemCodec::isAlchemyShard($item)){ return true; }
        }
        return false;
    }

    /**
     * Consumes one Alchemy Shard from the player's inventory. Returns false
     * when none is held. This is the shard-consumption helper for
     * combineBooks(): carrying a shard is what allows Soul, Heroic and
     * Mastery books to be combined — it is not applied to a book itself.
     */
    public function applyAlchemyShard(Player $player): bool{
        $inventory = $player->getInventory();
        foreach($inventory->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isAlchemyShard($item)){
                $inventory->setItem($slot, $item->getCount() <= 1 ? VanillaItems::AIR() : $item->setCount($item->getCount() - 1));
                return true;
            }
        }
        return false;
    }

    /**
     * Combine two books of the SAME enchant and SAME level (inventory slots
     * $slotA/$slotB) into one book of the same enchant at level+1, capped
     * at the enchant's max level. Primary tiers (Simple..Legendary) only,
     * unless the player holds an Alchemy Shard, which is then consumed and
     * allows Soul/Heroic/Mastery. Wiki rates: S'=(S1+S2)*0.25,
     * D'=[(D1+D2)*0.25]+max(D1,D2). Wiki XP cost, L = result level:
     * Simple 286+26(L-2), Unique 572+26(L-2), Elite 1912+26(L-2),
     * Ultimate 2580+26(L-2), otherwise 30000+1912(L-2).
     */
    public function combineBooks(Player $player, int $slotA, int $slotB): bool{
        $inventory = $player->getInventory();
        if($slotA < 0 || $slotA >= 36 || $slotB < 0 || $slotB >= 36 || $slotA === $slotB){
            $player->sendMessage("§cUsage: /alchemist combine <slotA 0-35> <slotB 0-35> — two different slots.");
            return false;
        }
        $itemA = $inventory->getItem($slotA);
        $itemB = $inventory->getItem($slotB);
        $dataA = CosmicEnchantItemCodec::readBook($itemA);
        $dataB = CosmicEnchantItemCodec::readBook($itemB);
        if($dataA === null || $dataB === null){
            $player->sendMessage("§cBoth slots must contain revealed enchanted books.");
            return false;
        }
        if($dataA["id"] !== $dataB["id"] || $dataA["level"] !== $dataB["level"]){
            $player->sendMessage("§cBoth books must be the same enchantment at the same level.");
            return false;
        }
        $definition = $this->plugin->getEnchantments()->get($dataA["id"]);
        if($definition === null){
            $player->sendMessage("§cThat enchantment is no longer in the catalogue.");
            return false;
        }
        if($dataA["level"] >= $definition->maximumLevel){
            $player->sendMessage("§cThat book is already at max level (" . $definition->maximumLevel . ").");
            return false;
        }
        $tier = $definition->tier->value;
        $resultLevel = $dataA["level"] + 1;
        $needsShard = !in_array($tier, self::PRIMARY_TIERS, true);
        if($needsShard && !$this->hasAlchemyShard($player)){
            $player->sendMessage("§cSoul, Heroic and Mastery books need an Alchemy Shard in your inventory to combine.");
            return false;
        }
        if(isset(self::BOOK_COMBINE_BASE_XP[$tier])){
            $cost = self::BOOK_COMBINE_BASE_XP[$tier] + 26 * ($resultLevel - 2);
        }else{
            $cost = self::BOOK_COMBINE_OTHER_XP[0] + self::BOOK_COMBINE_OTHER_XP[1] * ($resultLevel - 2);
        }
        $xp = $player->getXpManager();
        if($xp->getCurrentTotalXp() < $cost){
            $player->sendMessage("§cNot enough XP. Combining costs " . $cost . " XP; you have " . $xp->getCurrentTotalXp() . ".");
            return false;
        }
        if(!$xp->subtractXp($cost)){
            $player->sendMessage("§cXP payment was cancelled by another plugin.");
            return false;
        }
        if($needsShard){ $this->applyAlchemyShard($player); }
        $inventory->setItem($slotA, $itemA->getCount() <= 1 ? VanillaItems::AIR() : $itemA->setCount($itemA->getCount() - 1));
        $inventory->setItem($slotB, $itemB->getCount() <= 1 ? VanillaItems::AIR() : $itemB->setCount($itemB->getCount() - 1));
        $success = min(100, max(0, (int)round(($dataA["success"] + $dataB["success"]) * 0.25)));
        $destroy = min(100, max(0, (int)round((($dataA["destroy"] + $dataB["destroy"]) * 0.25) + max($dataA["destroy"], $dataB["destroy"]))));
        $book = CosmicEnchantItemCodec::makeBook($definition->id, $resultLevel, $success, $destroy, $definition->name, $tier, $definition->maximumLevel, $definition->slot, $definition->description);
        foreach($inventory->addItem($book) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $player->sendMessage("§dALCHEMY §7— §f" . $definition->name . " " . $resultLevel . " §7created for §e" . $cost . " XP§7. §aSuccess: " . $success . "% §8| §cDestroy: " . $destroy . "%" . ($needsShard ? " §8(Alchemy Shard consumed)" : ""));
        return true;
    }

    /**
     * Combine two Magic Dusts of the same tier (inventory slots
     * $slotA/$slotB) into one dust of that tier. Wiki: result rate
     * R' = mean of the two rates; XP cost R'*130 (Unique), R'*406
     * (Elite), round(R'*812.5) (Ultimate), round(R'*4062.5) (Legendary).
     * Dust in this codebase carries only a rate, so "same tier" is the
     * tier stored on the dust item (legacy dust with no stored tier reads
     * as Unique — see CosmicEnchantItemCodec::readMagicDustTier).
     */
    public function combineDust(Player $player, int $slotA, int $slotB): bool{
        $inventory = $player->getInventory();
        if($slotA < 0 || $slotA >= 36 || $slotB < 0 || $slotB >= 36 || $slotA === $slotB){
            $player->sendMessage("§cUsage: /alchemist dust <slotA 0-35> <slotB 0-35> — two different slots.");
            return false;
        }
        $itemA = $inventory->getItem($slotA);
        $itemB = $inventory->getItem($slotB);
        $rateA = CosmicEnchantItemCodec::readMagicDust($itemA);
        $rateB = CosmicEnchantItemCodec::readMagicDust($itemB);
        if($rateA === null || $rateB === null){
            $player->sendMessage("§cBoth slots must contain Magic Dust.");
            return false;
        }
        $tierA = CosmicEnchantItemCodec::readMagicDustTier($itemA);
        $tierB = CosmicEnchantItemCodec::readMagicDustTier($itemB);
        if($tierA !== $tierB){
            $player->sendMessage("§cBoth Magic Dusts must be the same tier (" . ucfirst($tierA) . " vs " . ucfirst($tierB) . ").");
            return false;
        }
        $perRate = self::DUST_COMBINE_XP_PER_RATE[$tierA] ?? null;
        if($perRate === null){
            $player->sendMessage("§cThat dust tier cannot be combined at the Alchemist.");
            return false;
        }
        $resultRate = (int)round(($rateA + $rateB) / 2);
        $cost = (int)round($resultRate * $perRate);
        $xp = $player->getXpManager();
        if($xp->getCurrentTotalXp() < $cost){
            $player->sendMessage("§cNot enough XP. Combining costs " . $cost . " XP; you have " . $xp->getCurrentTotalXp() . ".");
            return false;
        }
        if(!$xp->subtractXp($cost)){
            $player->sendMessage("§cXP payment was cancelled by another plugin.");
            return false;
        }
        $inventory->setItem($slotA, $itemA->getCount() <= 1 ? VanillaItems::AIR() : $itemA->setCount($itemA->getCount() - 1));
        $inventory->setItem($slotB, $itemB->getCount() <= 1 ? VanillaItems::AIR() : $itemB->setCount($itemB->getCount() - 1));
        $dust = CosmicEnchantItemCodec::makeMagicDust($resultRate, $tierA);
        foreach($inventory->addItem($dust) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $player->sendMessage("§dALCHEMY §7— combined into §f" . ucfirst($tierA) . " dust +" . $resultRate . "% §7for §e" . $cost . " XP§7.");
        return true;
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
        $player->sendMessage("§dCOSMIC ENCHANTMENTS §7§ Page ".$page."/".$pages." §8(".$total." total)");
        $slice=array_slice($entries,($page-1)*$perPage,$perPage,true);
        foreach($slice as $id=>$entry){
            $active=!(bool)($entry["reference-only"]??true);
            $chance=(float)($entry["chance"]??0.0);
            $chanceText=$active?($chance>0?number_format($chance*100,1)."% base":"Passive"):"§8catalogue only";
            $player->sendMessage(($active?"§a? ":"§7? ")."§f".($entry["name"]??$id)." §7[".strtoupper((string)($entry["tier"]??""))." ".$entry["max-level"]."] §b".$chanceText." §8".$id);
        }
        $player->sendMessage("§7Use /ces info <id> for description, trigger chance, cooldown and implementation status.");
    }

    public function showInfo(Player $player,string $query):void{
        $id=strtolower(trim(str_replace([" ","-"],"_",$query)));
        $entry=$this->plugin->getCosmicCatalog()[$id]??null;
        if(!is_array($entry)){
            $player->sendMessage("§cUnknown enchantment ID. Use /ces list [page] or /ces search <name>.");
            return;
        }
        $active=!(bool)($entry["reference-only"]??true);
        $chance=(float)($entry["chance"]??0.0);
        $perLevel=(float)($entry["chance-per-level"]??0.0);
        $cooldown=(int)($entry["cooldown-seconds"]??0);
        $player->sendMessage("§d§l".strtoupper((string)($entry["name"]??$id))." §8[".$id."]");
        $player->sendMessage("§7Tier: §f".ucfirst((string)($entry["tier"]??"unknown"))." §8| §7Max level: §f".(int)($entry["max-level"]??1)." §8| §7Slot: §f".(string)($entry["slot"]??"Any"));
        $player->sendMessage("§7Use: §f".(string)($entry["description"]??"No description available."));
        $player->sendMessage("§7Trigger: §f".(string)($entry["trigger"]??"passive")." §8| §7Effect family: §f".(string)($entry["effect"]??"passive"));
        if($active){
            $player->sendMessage("§7Configured proc: §a".($chance>0?number_format($chance*100,1)."% base":"Passive")." §8+ §a".number_format($perLevel*100,1)."%/level §8| §7Cooldown: §f".$cooldown."s");
            $player->sendMessage("§aStatus: live proc handler enabled (subject to item slot and trigger).");
        }else{
            $player->sendMessage("§7Proc chance/cooldown: §8not activated yet; this entry is catalogued, not a live combat proc.");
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
        // Utility-item base audit (2026-12-11, docs/UTILITY-ITEM-BASES-
        // 2026-12-11.md): every utility item's base vanilla item must
        // match the wiki table. Runs at enable, in the live server, so
        // the server load test proves the bases for real. Forced
        // substitutes (Map / Ender Eye — no such items in Axolotl-PM
        // 5.51.3) are asserted as the substitute, with the wiki base in
        // the failure message so the switch is obvious when the
        // runtime gains them.
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeWhiteScroll(), VanillaItems::PAPER(), "White Scroll", "Map");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeHolyWhiteScroll(), VanillaItems::PAPER(), "Holy White Scroll", "Map");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeBlackScroll(), VanillaItems::INK_SAC(), "Black Scroll", "Ink Sac");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeHeroicBlackScroll(), VanillaItems::INK_SAC(), "Heroic Black Scroll", "Ink Sac");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeGodlyBlackScroll(), VanillaItems::INK_SAC(), "Godly Black Scroll", "Ink Sac");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeEnchantmentOrb(), VanillaItems::ENDER_PEARL(), "Enchantment Orb", "Ender Eye");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeMagicDust(5), VanillaItems::SUGAR(), "Magic Dust +5%", "Sugar");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeMagicDust(10), VanillaItems::GLOWSTONE_DUST(), "Primal Dust +10%", "Glowstone Dust");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeRandomizationScroll(), VanillaItems::PAPER(), "Randomization Scroll", "Paper");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeGodlyRandomizationScroll(), VanillaItems::PAPER(), "Godly Randomization Scroll", "Paper");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeTransmogScroll(), VanillaItems::PAPER(), "Transmog Scroll", "Paper");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeSoulGem(), VanillaItems::EMERALD(), "Soul Gem", "Emerald");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeArmorSetCrystal("phantom"), VanillaItems::NETHER_STAR(), "Armor Set Crystal", "Nether Star");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeAntiMKitCrystal("ghost"), VanillaItems::NETHER_STAR(), "Anti M-Kit Crystal", "Nether Star");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeOmniCrystal(), VanillaItems::SNOWBALL(), "Omni Crystal", "Snowball");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeCrystalExtractor(), VanillaItems::GHAST_TEAR(), "Crystal Extractor", "Ghast Tear");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeAlchemyShard(), VanillaItems::FIREWORK_STAR(), "Alchemy Shard", "Firework Star");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeArmorSocket("amulet"), \pocketmine\block\VanillaBlocks::TRIPWIRE_HOOK()->asItem(), "Armor Socket", "Tripwire Hook");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeForcefieldTorch(), \pocketmine\block\VanillaBlocks::TORCH()->asItem(), "Anti Projectile Forcefield", "Torch");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeEmpPulse(), \pocketmine\block\VanillaBlocks::REDSTONE_TORCH()->asItem(), "EMP Pulse", "Redstone Torch");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeSoulPearl(), VanillaItems::ENDER_PEARL(), "Soul Pearl", "Ender Pearl");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeEscapistPearl(), VanillaItems::ENDER_PEARL(), "Escapist Pearl", "Ender Pearl");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeHauntedTombstone(), \pocketmine\block\VanillaBlocks::CLAY()->asItem(), "Haunted Tombstone", "Clay");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeSoulAnvil(), \pocketmine\block\VanillaBlocks::ANVIL()->asItem(), "Soul Anvil", "Anvil");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeBattlestaff(), VanillaItems::BLAZE_ROD(), "Battlestaff of Yijki", "Blaze Rod");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeHolyWater(), VanillaItems::MILK_BUCKET(), "Holy Water", "Milk Bucket");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeTitanBooster(), VanillaItems::ENDER_PEARL(), "Titan Attribute Booster", "Ender Eye");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeTitanExtractor(), VanillaItems::GHAST_TEAR(), "Titan Attribute Extractor", "Ghast Tear");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeGodlyTransmogScroll(), VanillaItems::PAPER(), "Godly Transmog Scroll", "Paper");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeHeroicUpgrade(), VanillaItems::DYE()->setColor(\pocketmine\block\utils\DyeColor::YELLOW()), "Heroic Upgrade", "Yellow Dye");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeItemLoreCrystal(), VanillaItems::DYE()->setColor(\pocketmine\block\utils\DyeColor::RED()), "Item Lore Crystal", "Red Dye");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeSoulTracker(), VanillaItems::PAPER(), "Soul Tracker", "Paper");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeExplosiveSnowball(), VanillaItems::SNOWBALL(), "Explosive Snowball", "Snowball");
        $this->assertUtilityBase(CosmicEnchantItemCodec::makeItemMod("baby_reindeer"), VanillaItems::ENDER_PEARL(), "Item Mod", "Ender Eye");
        if(!CosmicEnchantItemCodec::isGodlyTransmogScroll(CosmicEnchantItemCodec::makeGodlyTransmogScroll())){throw new RuntimeException("Godly Transmog Scroll codec failed");}
        if(CosmicEnchantItemCodec::readHeroicUpgrade(CosmicEnchantItemCodec::makeHeroicUpgrade(75))!==75){throw new RuntimeException("Heroic Upgrade codec failed");}
        if(!CosmicEnchantItemCodec::isItemLoreCrystal(CosmicEnchantItemCodec::makeItemLoreCrystal())||!CosmicEnchantItemCodec::isColouredItemLoreCrystal(CosmicEnchantItemCodec::makeItemLoreCrystal(true))||CosmicEnchantItemCodec::isColouredItemLoreCrystal(CosmicEnchantItemCodec::makeItemLoreCrystal(false))){throw new RuntimeException("Item Lore Crystal codec failed");}
        $tracker=CosmicEnchantItemCodec::makeSoulTracker("godly");
        if(CosmicEnchantItemCodec::readSoulTracker($tracker)!==["tier"=>"godly","souls"=>0]||CosmicEnchantItemCodec::readSoulTracker(CosmicEnchantItemCodec::addSoulTrackerSouls($tracker,40))["souls"]!==40){throw new RuntimeException("Soul Tracker codec failed");}
        if(!CosmicEnchantItemCodec::isExplosiveSnowball(CosmicEnchantItemCodec::makeExplosiveSnowball())){throw new RuntimeException("Explosive Snowball codec failed");}
        // Legacy recognition: an already-issued Ender Pearl carrying the
        // old lore marker still reads as an orb/mod/booster (the Ender
        // Eye base is runtime-blocked, so the NBT/lore marker — not the
        // base — is the identity, and old items must never stop working).
        $legacyOrb=\pocketmine\item\VanillaItems::ENDER_PEARL()->setCustomName("§bEnchantment Orb");
        $legacyOrb->setLore(["§0[ONUTILITY:enchant_orb]"]);
        if(!CosmicEnchantItemCodec::isEnchantmentOrb($legacyOrb)){throw new RuntimeException("Legacy Ender Pearl Enchantment Orb recognition failed");}
    }

    /** One utility item's base vanilla item matches the wiki table (or its recorded forced substitute). */
    private function assertUtilityBase(\pocketmine\item\Item $made, \pocketmine\item\Item $expected, string $name, string $wikiBase) : void{
        if($made->getTypeId() !== $expected->getTypeId()){
            throw new \RuntimeException("Utility item base mismatch: " . $name . " is not " . $expected->getName() . " (wiki base: " . $wikiBase . ") — see docs/UTILITY-ITEM-BASES-2026-12-11.md");
        }
    }

    public function giveWhiteScroll(Player $player):void{
        $leftovers=$player->getInventory()->addItem(CosmicEnchantItemCodec::makeWhiteScroll());
        foreach($leftovers as $item){$player->getWorld()->dropItem($player->getPosition(),$item);}
    }
}
