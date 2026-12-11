<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Gear\CosmicMaskCatalog;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /mask — CosmicPE Masks (wiki: Masks). All 36 wiki masks.
 *
 * Hold a mask item and use /mask apply to put it on your worn helmet; a
 * helmet holds up to 5 mask effects (multi-mask). /remmask (alias) while
 * holding a masked helmet removes its masks and returns them as items.
 */
final class MaskCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("mask", "CosmicPE Masks — apply a mask to your helmet", "/mask <list|give|apply|remove> [name]");
        $this->setPermission("originalnetwork.command");
        $this->setAliases(["remmask"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool{
        if(!$this->testPermission($sender)){ return true; }
        if(strtolower($commandLabel) === "remmask"){
            return $this->remove($sender);
        }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "list"){
            $maxMasks = $this->plugin->getMilestones()->getMaxMasks();
            $sender->sendMessage("§dCOSMIC MASKS §7(" . count(CosmicMaskCatalog::all()) . " wiki masks — helmets hold up to " . $maxMasks . " right now)");
            foreach(CosmicMaskCatalog::all() as $id => $mask){
                $sender->sendMessage("§f" . $mask["name"] . " §7— " . $mask["desc"]);
            }
            $sender->sendMessage("§7Apply: hold a mask, wear a helmet, /mask apply. Remove: hold the helmet, /remmask.");
            return true;
        }
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give masks."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $id = CosmicMaskCatalog::normalize(implode(" ", array_slice($args, 1)));
            if($id === null){ $sender->sendMessage("§cUnknown mask. Use /mask list."); return true; }
            $item = CosmicEnchantItemCodec::makeMask($id);
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven §f" . CosmicMaskCatalog::get($id)["name"] . " Mask§e.");
            return true;
        }
        if($sub === "apply"){
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            (new \Network\Core\Gear\MaskApplication($this->plugin))->applyToWorn($sender);
            return true;
        }
        if($sub === "remove"){
            return $this->remove($sender);
        }
        $sender->sendMessage("§7Usage: /mask <list|give <name>|apply|remove>");
        return true;
    }

    private function remove(CommandSender $sender): bool{
        if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
        $held = $sender->getInventory()->getItemInHand();
        if($held->isNull() || !$held instanceof \pocketmine\item\Armor){ $sender->sendMessage("§cHold the helmet in your hand to remove its mask (/remmask)."); return true; }
        $masks = CosmicEnchantItemCodec::readMasks($held);
        if($masks === []){ $sender->sendMessage("§cThat helmet has no mask."); return true; }
        $held = CosmicEnchantItemCodec::writeMasks($held, []);
        $sender->getInventory()->setItemInHand($held);
        foreach($masks as $maskId){
            $item = CosmicEnchantItemCodec::makeMask($maskId);
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
        }
        $sender->sendMessage("§dRemoved " . count($masks) . " mask(s) from your helmet.");
        return true;
    }
}
