<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Gear\CosmicArmorSocketService;
use Network\Core\Gear\CosmicItemModCatalog;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\Armor;
use pocketmine\player\Player;

/**
 * /itemmod — CosmicPE Item Mods and Armor Sockets (wiki: Item Mods).
 *
 * Chestplate and leggings mods need an Armor Socket of the matching type
 * first (amulet / backpack on chestplates, belt on leggings); boots,
 * helmets, swords, axes and pickaxes need none. A piece holds at most 3
 * sockets and 3 mods.
 */
final class ItemModCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("itemmod", "CosmicPE Item Mods and Armor Sockets", "/itemmod <list|give|apply|socket> ...");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool{
        if(!$this->testPermission($sender)){ return true; }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "list"){
            $filter = strtolower($args[1] ?? "");
            $sender->sendMessage("§eCOSMIC ITEM MODS §7(" . count(CosmicItemModCatalog::all()) . " wiki mods)");
            foreach(CosmicItemModCatalog::all() as $id => $mod){
                if($filter !== "" && $mod["slot"] !== $filter){ continue; }
                $sender->sendMessage("§f" . $mod["name"] . " §8[" . $mod["slot"] . "] §7— " . $mod["desc"]);
            }
            $sender->sendMessage("§7Filter: /itemmod list <helmet|amulet|backpack|belt|boots|sword|axe|pickaxe|tool|weapon>");
            return true;
        }
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give item mods."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $id = CosmicItemModCatalog::normalize(implode(" ", array_slice($args, 1)));
            if($id === null){ $sender->sendMessage("§cUnknown item mod. Use /itemmod list."); return true; }
            $item = CosmicEnchantItemCodec::makeItemMod($id);
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven §f" . CosmicItemModCatalog::get($id)["name"] . " §eitem mod.");
            return true;
        }
        if($sub === "apply"){
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $held = $sender->getInventory()->getItemInHand();
            $modId = CosmicEnchantItemCodec::readItemMod($held);
            if($modId === null){ $sender->sendMessage("§cHold an Item Mod item in your hand first."); return true; }
            $targetArg = $args[1] ?? "";
            $target = $targetArg === "" ? null : GearTargetResolver::resolve($sender, $targetArg);
            if($target === null){ $sender->sendMessage("§cUsage: /itemmod apply <helmet|chestplate|leggings|boots|inventory slot 0-35>"); return true; }
            $mod = CosmicItemModCatalog::get($modId);
            $kind = GearTargetResolver::pieceKind($sender, $targetArg, $target);
            if(!$this->modFitsPiece((string)$mod["slot"], $kind)){
                $sender->sendMessage("§c" . $mod["name"] . " goes on a " . $mod["slot"] . " piece, not a " . $kind . ".");
                return true;
            }
            $sockets = CosmicEnchantItemCodec::readSockets($target);
            $applied = CosmicEnchantItemCodec::readItemMods($target);
            if(!CosmicArmorSocketService::canApplyMod($sockets, $applied, $modId)){
                $socketType = CosmicItemModCatalog::socketType($modId);
                if($socketType !== null){
                    $sender->sendMessage("§cThat piece needs a free " . $socketType . " Armor Socket first. Use /itemmod socket apply " . $socketType . " while holding one.");
                }else{
                    $sender->sendMessage("§cThat mod cannot be applied to this piece (duplicate, or 3 mods already applied).");
                }
                return true;
            }
            $applied[] = $modId;
            $target = CosmicEnchantItemCodec::writeItemMods($target, $applied);
            GearTargetResolver::store($sender, $targetArg, $target);
            $this->consumeHeld($sender);
            $sender->sendMessage("§eApplied §f" . $mod["name"] . " §eto your gear.");
            return true;
        }
        if($sub === "socket"){
            return $this->socketSubcommand($sender, array_slice($args, 1));
        }
        $sender->sendMessage("§7Usage: /itemmod <list [slot]|give <name>|apply <slot>|socket <give|apply|list> ...>");
        return true;
    }

    private function socketSubcommand(CommandSender $sender, array $args): bool{
        $action = strtolower($args[0] ?? "list");
        if($action === "list"){
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $armor = $sender->getArmorInventory();
            foreach(["chestplate" => $armor->getChestplate(), "leggings" => $armor->getLeggings()] as $piece => $item){
                $sockets = CosmicEnchantItemCodec::readSockets($item);
                $mods = CosmicEnchantItemCodec::readItemMods($item);
                $sender->sendMessage("§f" . ucfirst($piece) . " §7— sockets: Amulet x" . $sockets["amulet"] . ", Backpack x" . $sockets["backpack"] . ", Belt x" . $sockets["belt"] . " §7— mods: " . ($mods === [] ? "none" : implode(", ", $mods)));
            }
            return true;
        }
        if($action === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give armor sockets."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $type = strtolower($args[1] ?? "");
            if(!in_array($type, CosmicArmorSocketService::SOCKET_TYPES, true)){ $sender->sendMessage("§cUnknown socket type. Use amulet, backpack or belt."); return true; }
            $slots = max(1, min(3, (int)($args[2] ?? 1)));
            $item = CosmicEnchantItemCodec::makeArmorSocket($type, $slots);
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven §f" . ucfirst($type) . " Armor Socket §ex" . $slots . ".");
            return true;
        }
        if($action === "apply"){
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $held = $sender->getInventory()->getItemInHand();
            $socket = CosmicEnchantItemCodec::readArmorSocket($held);
            if($socket === null){ $sender->sendMessage("§cHold an Armor Socket item in your hand first."); return true; }
            $type = $socket["type"];
            $pieceArg = strtolower($args[1] ?? ($type === "belt" ? "leggings" : "chestplate"));
            if(!in_array($pieceArg, ["chestplate", "leggings"], true)){ $sender->sendMessage("§cArmor Sockets only go on chestplates and leggings."); return true; }
            $target = GearTargetResolver::resolve($sender, $pieceArg);
            if($target === null || !$target instanceof Armor){ $sender->sendMessage("§cWear a " . $pieceArg . " first."); return true; }
            $sockets = CosmicEnchantItemCodec::readSockets($target);
            if(!CosmicArmorSocketService::canApplySocket($sockets, $type, $pieceArg)){
                $sender->sendMessage("§cThat piece cannot take another " . $type . " socket (max 3 sockets per piece, or wrong piece for this socket type).");
                return true;
            }
            for($i = 0; $i < $socket["slots"]; $i++){
                if(!CosmicArmorSocketService::canApplySocket($sockets, $type, $pieceArg)){ break; }
                $sockets = CosmicArmorSocketService::applySocket($sockets, $type);
            }
            $target = CosmicEnchantItemCodec::writeSockets($target, $sockets);
            GearTargetResolver::store($sender, $pieceArg, $target);
            $this->consumeHeld($sender);
            $sender->sendMessage("§eApplied §f" . ucfirst($type) . " Armor Socket §eto your " . $pieceArg . ".");
            return true;
        }
        $sender->sendMessage("§7Usage: /itemmod socket <list|give <amulet|backpack|belt> [slots]|apply [chestplate|leggings]>");
        return true;
    }

    private function modFitsPiece(string $modSlot, string $pieceKind): bool{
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

    private function consumeHeld(Player $player): void{
        $held = $player->getInventory()->getItemInHand();
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(\pocketmine\item\VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
    }
}
