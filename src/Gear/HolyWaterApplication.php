<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Commands\GearTargetResolver;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Holy Water application — ONE implementation shared by
 * /trinket holy apply and the drag-apply listener. Dragging Holy Water
 * onto a gear piece in the inventory calls apply($player, (string)$slot);
 * the command passes the player's typed target argument instead. The
 * Holy Water is only consumed when the bonus actually increases.
 */
final class HolyWaterApplication{
    public function apply(Player $player, string $slotArg) : bool{
        $held = $player->getInventory()->getItemInHand();
        $amount = CosmicEnchantItemCodec::readHolyWaterAmount($held);
        if($amount === null){ $player->sendMessage("§cHold Holy Water in your hand first."); return false; }
        $target = $slotArg === "" ? null : GearTargetResolver::resolve($player, $slotArg);
        if($target === null){ $player->sendMessage("§cUsage: /trinket holy apply <helmet|chestplate|leggings|boots|inventory slot 0-35>."); return false; }
        if(CosmicEnchantItemCodec::isHolyCorrupted($target)){ $player->sendMessage("§cThat item is already corrupted — no further Holy White Scrolls can be applied."); return false; }
        $before = CosmicEnchantItemCodec::getHolyBonus($target);
        $target = CosmicEnchantItemCodec::applyHolyWater($target, $amount);
        if(CosmicEnchantItemCodec::getHolyBonus($target) === $before){ $player->sendMessage("§cHoly Water could not be applied to that item."); return false; }
        GearTargetResolver::store($player, $slotArg, $target);
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
        $player->sendMessage("§fHoly Water §7applied: that item can now take " . (3 + CosmicEnchantItemCodec::getHolyBonus($target)) . " Holy White Scrolls in total.");
        return true;
    }
}
