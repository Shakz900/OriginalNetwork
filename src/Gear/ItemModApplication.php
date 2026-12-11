<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Commands\GearTargetResolver;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use pocketmine\item\Armor;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Item Mod + Armor Socket application — ONE implementation shared by
 * /itemmod apply / /itemmod socket apply and the drag-apply listener.
 * Dragging a mod (or socket) onto a gear piece in the inventory calls
 * applyMod($player, (string)$slot) / applySocket($player, $pieceKind);
 * the command passes the player's typed target argument instead.
 * The held consumable is only consumed after every validation passes.
 */
final class ItemModApplication{
    /** Apply the held Item Mod to the target (slot number or armor piece name). */
    public function applyMod(Player $player, string $targetArg) : bool{
        $held = $player->getInventory()->getItemInHand();
        $modId = CosmicEnchantItemCodec::readItemMod($held);
        if($modId === null){ $player->sendMessage("§cHold an Item Mod item in your hand first."); return false; }
        $target = $targetArg === "" ? null : GearTargetResolver::resolve($player, $targetArg);
        if($target === null){ $player->sendMessage("§cUsage: /itemmod apply <helmet|chestplate|leggings|boots|inventory slot 0-35>"); return false; }
        $mod = CosmicItemModCatalog::get($modId);
        $kind = GearTargetResolver::pieceKind($player, $targetArg, $target);
        if(!$this->modFitsPiece((string)$mod["slot"], $kind)){
            $player->sendMessage("§c" . $mod["name"] . " goes on a " . $mod["slot"] . " piece, not a " . $kind . ".");
            return false;
        }
        $sockets = CosmicEnchantItemCodec::readSockets($target);
        $applied = CosmicEnchantItemCodec::readItemMods($target);
        if(!CosmicArmorSocketService::canApplyMod($sockets, $applied, $modId)){
            $socketType = CosmicItemModCatalog::socketType($modId);
            if($socketType !== null){
                $player->sendMessage("§cThat piece needs a free " . $socketType . " Armor Socket first. Use /itemmod socket apply " . $socketType . " while holding one.");
            }else{
                $player->sendMessage("§cThat mod cannot be applied to this piece (duplicate, or 3 mods already applied).");
            }
            return false;
        }
        $applied[] = $modId;
        $target = CosmicEnchantItemCodec::writeItemMods($target, $applied);
        GearTargetResolver::store($player, $targetArg, $target);
        $this->consumeHeld($player);
        $player->sendMessage("§eApplied §f" . $mod["name"] . " §eto your gear.");
        return true;
    }

    /**
     * Apply the held Armor Socket to a chestplate or leggings.
     * $pieceArg is "chestplate"|"leggings" (command) or an inventory slot
     * number (drag-apply); the piece kind is derived from the target item.
     */
    public function applySocket(Player $player, string $pieceArg) : bool{
        $held = $player->getInventory()->getItemInHand();
        $socket = CosmicEnchantItemCodec::readArmorSocket($held);
        if($socket === null){ $player->sendMessage("§cHold an Armor Socket item in your hand first."); return false; }
        $type = $socket["type"];
        if($pieceArg === ""){ $pieceArg = $type === "belt" ? "leggings" : "chestplate"; }
        $target = GearTargetResolver::resolve($player, $pieceArg);
        if($target === null || !$target instanceof Armor){ $player->sendMessage("§cArmor Sockets only go on chestplates and leggings."); return false; }
        $pieceKind = GearTargetResolver::pieceKind($player, $pieceArg, $target);
        if(!in_array($pieceKind, ["chestplate", "leggings"], true)){ $player->sendMessage("§cArmor Sockets only go on chestplates and leggings."); return false; }
        $sockets = CosmicEnchantItemCodec::readSockets($target);
        if(!CosmicArmorSocketService::canApplySocket($sockets, $type, $pieceKind)){
            $player->sendMessage("§cThat piece cannot take another " . $type . " socket (max 3 sockets per piece, or wrong piece for this socket type).");
            return false;
        }
        // Wiki (G-Set Creation): sockets have a % success rate. A socket
        // with no stored rate applies at 100%; a rated socket rolls once
        // for the whole item and is consumed on failure.
        $rate = $socket["rate"] ?? null;
        $this->consumeHeld($player);
        if($rate !== null && random_int(1, 100) > $rate){
            $player->sendMessage("§cThe Armor Socket failed (" . $rate . "% success rate) and was consumed.");
            return false;
        }
        for($i = 0; $i < $socket["slots"]; $i++){
            if(!CosmicArmorSocketService::canApplySocket($sockets, $type, $pieceKind)){ break; }
            $sockets = CosmicArmorSocketService::applySocket($sockets, $type);
        }
        $target = CosmicEnchantItemCodec::writeSockets($target, $sockets);
        GearTargetResolver::store($player, $pieceArg, $target);
        $player->sendMessage("§eApplied §f" . ucfirst($type) . " Armor Socket §eto your " . $pieceKind . ".");
        return true;
    }

    private function modFitsPiece(string $modSlot, string $pieceKind) : bool{
        return match($modSlot){
            "helmet" => $pieceKind === "helmet",
            "amulet", "backpack" => $pieceKind === "chestplate",
            "belt" => $pieceKind === "leggings",
            "boots" => $pieceKind === "boots",
            "sword" => $pieceKind === "sword",
            "axe" => $pieceKind === "axe",
            "pickaxe" => $pieceKind === "pickaxe",
            "tool" => in_array($pieceKind, ["pickaxe", "axe", "tool"], true),
            "weapon" => in_array($pieceKind, ["sword", "axe", "pickaxe", "tool"], true),
            default => false,
        };
    }

    private function consumeHeld(Player $player) : void{
        $held = $player->getInventory()->getItemInHand();
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
    }
}
