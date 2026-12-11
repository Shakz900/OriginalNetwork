<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\item\Armor;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Mask application — ONE implementation shared by /mask apply (worn
 * helmet) and the drag-apply listener (helmet item in an inventory slot).
 * The mask item is only consumed after every validation passes. The
 * milestone mask cap (1 at SOTW … 5 from day 10) is enforced in both paths.
 */
final class MaskApplication{
    public function __construct(private Main $plugin){}

    /** Apply the held mask to the player's worn helmet. */
    public function applyToWorn(Player $player) : bool{
        $helmet = $player->getArmorInventory()->getHelmet();
        if($helmet->isNull() || !$helmet instanceof Armor){ $player->sendMessage("§cWear a helmet first — masks apply to helmets only."); return false; }
        return $this->applyToHelmetItem($player, $helmet, static function(Player $p, \pocketmine\item\Item $item) : void{
            $p->getArmorInventory()->setHelmet($item);
        });
    }

    /** Apply the held mask to a helmet sitting in inventory slot $slot. */
    public function applyToSlot(Player $player, int $slot) : bool{
        if($slot < 0 || $slot > 35){ $player->sendMessage("§cChoose an inventory slot between 0 and 35."); return false; }
        $helmet = $player->getInventory()->getItem($slot);
        if($helmet->isNull() || !$helmet instanceof Armor || $helmet->getArmorSlot() !== \pocketmine\inventory\ArmorInventory::SLOT_HEAD){
            $player->sendMessage("§cMasks only go on helmets.");
            return false;
        }
        return $this->applyToHelmetItem($player, $helmet, static function(Player $p, \pocketmine\item\Item $item) use ($slot) : void{
            $p->getInventory()->setItem($slot, $item);
        });
    }

    /** @param callable(Player, \pocketmine\item\Item): void $store */
    private function applyToHelmetItem(Player $player, \pocketmine\item\Item $helmet, callable $store) : bool{
        $held = $player->getInventory()->getItemInHand();
        $maskId = CosmicEnchantItemCodec::readMaskItem($held);
        if($maskId === null){ $player->sendMessage("§cHold a Mask item in your hand first."); return false; }
        $masks = CosmicEnchantItemCodec::readMasks($helmet);
        if(in_array($maskId, $masks, true)){ $player->sendMessage("§cThat helmet already has the " . CosmicMaskCatalog::get($maskId)["name"] . " mask."); return false; }
        $maxMasks = $this->plugin->getMilestones()->getMaxMasks();
        if(count($masks) >= $maxMasks){
            $nextId = $maxMasks === 1 ? "double_masks" : ($maxMasks === 2 ? "triple_masks" : ($maxMasks === 3 ? "quad_masks" : ($maxMasks === 4 ? "penta_masks" : null)));
            $player->sendMessage("§cThat helmet already has " . $maxMasks . " mask(s) — the current milestone limit." . ($nextId !== null ? " " . $this->plugin->getMilestones()->unlockMessage($nextId) : ""));
            return false;
        }
        $masks[] = $maskId;
        $helmet = CosmicEnchantItemCodec::writeMasks($helmet, $masks);
        $store($player, $helmet);
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
        $player->sendMessage("§dApplied §f" . CosmicMaskCatalog::get($maskId)["name"] . " Mask §dto your helmet.");
        return true;
    }
}
