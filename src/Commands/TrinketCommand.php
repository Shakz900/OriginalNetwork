<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Gear\CosmicSoulTrinketCatalog;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /trinket — CosmicPE soul trinkets (wiki: Utility Items — Trinkets & PvP)
 * and Holy Water (wiki: Utility Items — G-Set Creation & Customization).
 *
 * Holy Water increases the number of Holy White Scrolls that can be
 * applied to a semi-corrupted item; apply it with
 * /trinket holy apply <slot> while holding the Holy Water.
 */
final class TrinketCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("trinket", "CosmicPE soul trinkets and Holy Water", "/trinket <list|give|holy> ...");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool{
        if(!$this->testPermission($sender)){ return true; }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "list"){
            $sender->sendMessage("§dSOUL TRINKETS §7(right-click to use; costs souls from your Soul Gems)");
            foreach(CosmicSoulTrinketCatalog::all() as $id => $trinket){
                $sender->sendMessage("§f" . $trinket["name"] . " §8[" . $id . "] §7— " . $trinket["desc"]);
            }
            $sender->sendMessage("§fHoly Water §7— increases the number of Holy White Scrolls that can be applied to a semi-corrupted item. Use /trinket holy give, then /trinket holy apply <slot>.");
            return true;
        }
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give trinkets."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $id = CosmicSoulTrinketCatalog::normalize(implode(" ", array_slice($args, 1)));
            if($id === null){ $sender->sendMessage("§cUnknown trinket. Use /trinket list."); return true; }
            $item = match($id){
                "forcefield" => CosmicEnchantItemCodec::makeForcefieldTorch(),
                "soul_pearl" => CosmicEnchantItemCodec::makeSoulPearl(),
                "tombstone" => CosmicEnchantItemCodec::makeHauntedTombstone(),
                "soul_anvil" => CosmicEnchantItemCodec::makeSoulAnvil(),
                "battlestaff" => CosmicEnchantItemCodec::makeBattlestaff(),
                "emp" => CosmicEnchantItemCodec::makeEmpPulse(),
                "escapist_pearl" => CosmicEnchantItemCodec::makeEscapistPearl(),
                default => CosmicEnchantItemCodec::makeForcefieldTorch(),
            };
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven §f" . CosmicSoulTrinketCatalog::get($id)["name"] . "§e.");
            return true;
        }
        if($sub === "holy"){
            return $this->holySubcommand($sender, array_slice($args, 1));
        }
        $sender->sendMessage("§7Usage: /trinket <list|give <name>|holy <give|apply> ...>");
        return true;
    }

    private function holySubcommand(CommandSender $sender, array $args): bool{
        $action = strtolower($args[0] ?? "");
        if($action === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give Holy Water."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $amount = max(1, (int)($args[1] ?? 1));
            $item = CosmicEnchantItemCodec::makeHolyWater($amount);
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven §fHoly Water §e[+" . $amount . " Holy White Scroll applications].");
            return true;
        }
        if($action === "apply"){
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            (new \Network\Core\Gear\HolyWaterApplication())->apply($sender, (string)($args[1] ?? ""));
            return true;
        }
        $sender->sendMessage("§7Usage: /trinket holy <give [amount]|apply <slot>>");
        return true;
    }
}
