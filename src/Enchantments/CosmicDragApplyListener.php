<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Gear\HolyWaterApplication;
use Network\Core\Gear\ItemModApplication;
use Network\Core\Gear\MaskApplication;
use Network\Core\Gear\TitanAttributeApplication;
use Network\Core\Main;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\inventory\transaction\action\SlotChangeAction;
use pocketmine\item\Item;

/**
 * CosmicPE-style click-and-drag applying. Dragging a consumable onto a
 * gear piece (or onto an enchanted book, for dust/reroll/mastery shard)
 * in the main inventory applies it — the SAME service methods the
 * /ces, /itemmod, /mask, /titan and /trinket commands call. There is no
 * second apply path: this listener only (a) recognises the drag, (b)
 * cancels the vanilla swap, (c) points the player's held slot at the
 * consumable (every apply method reads the held item), and (d) calls the
 * existing method with the target slot. Commands stay as fallbacks.
 *
 * Deliberately NOT drag-applied: Godly Black Scroll (needs the player to
 * choose WHICH enchantment to extract — a drag cannot express that;
 * /ces extractgodly <slot> <enchant> stays the only path).
 */
final class CosmicDragApplyListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInventoryTransaction(InventoryTransactionEvent $event) : void{
        $transaction = $event->getTransaction();
        $player = $transaction->getSource();
        $inventory = $player->getInventory();
        $moves = [];
        foreach($transaction->getActions() as $action){
            if(!$action instanceof SlotChangeAction){ continue; }
            if($action->getInventory() !== $inventory){ continue; }
            $moves[] = [
                "slot" => $action->getSlot(),
                "source" => self::classify($action->getSourceItem()),
                "target" => self::classify($action->getTargetItem()),
            ];
        }
        $resolved = CosmicDragApply::resolve($moves);
        if($resolved === null){ return; }
        $event->cancel();
        $consumableSlot = (int)$resolved["consumableSlot"];
        $targetSlot = (int)$resolved["targetSlot"];
        $originalHeld = $inventory->getHeldItemIndex();
        if($consumableSlot !== $originalHeld){ $inventory->setHeldItemIndex($consumableSlot); }
        try{
            $this->dispatch($player, (string)$resolved["consumable"], $targetSlot);
        }finally{
            $inventory->setHeldItemIndex($originalHeld);
        }
    }

    private function dispatch(\pocketmine\player\Player $player, string $kind, int $targetSlot) : void{
        $ces = $this->plugin->getCosmicEnchantService();
        $slotArg = (string)$targetSlot;
        match($kind){
            "book" => $ces->apply($player, $targetSlot),
            "white_scroll" => $ces->protectItem($player, $targetSlot),
            "holy_scroll" => $ces->protectHolyItem($player, $targetSlot),
            "orb" => $ces->applyOrb($player, $targetSlot),
            "dust" => $ces->applyMagicDust($player, $targetSlot),
            "randomization" => $ces->rerollBook($player, $targetSlot),
            "transmog" => $ces->transmogItem($player, $targetSlot),
            "godly_transmog" => $ces->transmogItem($player, $targetSlot, true),
            "heroic_upgrade" => $ces->applyHeroicUpgrade($player, $targetSlot),
            "item_lore_crystal" => $ces->applyItemLoreCrystal($player, $targetSlot),
            "soul_tracker" => $ces->applySoulTracker($player, $targetSlot),
            "black_scroll" => $ces->extractEnchantment($player, $targetSlot),
            "heroic_scroll" => $ces->extractHeroic($player, $targetSlot),
            "mastery_shard" => $ces->applyMasteryShard($player, $targetSlot),
            "crystal" => $ces->applyArmorSetCrystal($player, $targetSlot),
            "omni_crystal" => $ces->applyOmniCrystal($player, $targetSlot),
            "anti_mkit_crystal" => $ces->applyAntiMKitCrystal($player, $targetSlot),
            "crystal_extractor" => $ces->extractCrystal($player, $targetSlot),
            "item_mod" => (new ItemModApplication())->applyMod($player, $slotArg),
            "socket" => (new ItemModApplication())->applySocket($player, $slotArg),
            "mask" => (new MaskApplication($this->plugin))->applyToSlot($player, $targetSlot),
            "titan_orb" => (new TitanAttributeApplication($this->plugin))->applyOrb($player, $slotArg),
            "titan_booster" => (new TitanAttributeApplication($this->plugin))->applyBooster($player, $slotArg),
            "titan_extractor" => (new TitanAttributeApplication($this->plugin))->extract($player, $slotArg),
            "holy_water" => (new HolyWaterApplication())->apply($player, $slotArg),
            default => null,
        };
    }

    /**
     * Classify an item for the drag resolver: a consumable kind, "book"
     * (an enchanted book is both a consumable and a drag target), "gear"
     * for any other non-empty item, or null for empty. A Godly Black Scroll
     * classifies as "other" — it is a consumable with no drag path, so a
     * drag involving it falls through to the vanilla move.
     */
    public static function classify(Item $item) : ?string{
        if($item->isNull()){ return null; }
        if(CosmicEnchantItemCodec::readBook($item) !== null){ return "book"; }
        if(CosmicEnchantItemCodec::isWhiteScroll($item)){ return "white_scroll"; }
        if(CosmicEnchantItemCodec::isHolyWhiteScroll($item)){ return "holy_scroll"; }
        if(CosmicEnchantItemCodec::isEnchantmentOrb($item)){ return "orb"; }
        if(CosmicEnchantItemCodec::readMagicDust($item) !== null){ return "dust"; }
        if(CosmicEnchantItemCodec::isRandomizationScroll($item)){ return "randomization"; }
        if(CosmicEnchantItemCodec::isTransmogScroll($item)){ return "transmog"; }
        if(CosmicEnchantItemCodec::isGodlyTransmogScroll($item)){ return "godly_transmog"; }
        if(CosmicEnchantItemCodec::readHeroicUpgrade($item) !== null){ return "heroic_upgrade"; }
        if(CosmicEnchantItemCodec::isItemLoreCrystal($item)){ return "item_lore_crystal"; }
        if(CosmicEnchantItemCodec::isSoulTrackerItem($item)){ return "soul_tracker"; }
        if(CosmicEnchantItemCodec::readHeroicBlackScroll($item) !== null){ return "heroic_scroll"; }
        if(CosmicEnchantItemCodec::isBlackScroll($item)){ return "black_scroll"; }
        if(CosmicEnchantItemCodec::readGodlyBlackScroll($item) !== null){ return "other"; }
        if(CosmicEnchantItemCodec::isMasteryShard($item)){ return "mastery_shard"; }
        if(CosmicEnchantItemCodec::isArmorSetCrystalItem($item)){ return "crystal"; }
        if(CosmicEnchantItemCodec::isOmniCrystalItem($item)){ return "omni_crystal"; }
        if(CosmicEnchantItemCodec::isAntiMKitCrystalItem($item)){ return "anti_mkit_crystal"; }
        if(CosmicEnchantItemCodec::isCrystalExtractorItem($item)){ return "crystal_extractor"; }
        if(CosmicEnchantItemCodec::readItemMod($item) !== null){ return "item_mod"; }
        if(CosmicEnchantItemCodec::readArmorSocket($item) !== null){ return "socket"; }
        if(CosmicEnchantItemCodec::readMaskItem($item) !== null){ return "mask"; }
        if(CosmicEnchantItemCodec::readTitanOrb($item) !== null){ return "titan_orb"; }
        if(CosmicEnchantItemCodec::isTitanBooster($item)){ return "titan_booster"; }
        if(CosmicEnchantItemCodec::isTitanExtractor($item)){ return "titan_extractor"; }
        if(CosmicEnchantItemCodec::readHolyWaterAmount($item) !== null){ return "holy_water"; }
        return "gear";
    }
}
