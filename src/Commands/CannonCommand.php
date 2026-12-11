<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Factions\CustomTntRegistry;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /cannon — cannoning info, the 8 custom TNT types, and the cannon test range.
 * /cannon give <type> [count] is operator-only (admin item grant).
 * Registered in Main.php.
 */
final class CannonCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("cannon", "Cannoning info, custom TNT and the cannon test range", "/cannon [tnt|test|give <type> [count]]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        $cannoning = $this->plugin->getCannoning();
        $sub = strtolower((string)($args[0] ?? ""));
        if($sub === "tnt"){
            $sender->sendMessage("§6§lCUSTOM TNT §7— §f8 types (+ vanilla)");
            foreach(CustomTntRegistry::all() as $id => $def){
                $sender->sendMessage("§e" . $def["name"] . " §8— §7" . $def["description"] . " §8(radius " . $def["radius"] . ")");
            }
            $sender->sendMessage("§7TNT cap: §f" . $cannoning->getCap()->active() . "§7/§f500§7. TNT above Y255 does not explode.");
            return true;
        }
        if($sub === "give"){
            // Axolotl 5.51.3: CommandSender has no isOp(); ops are checked
            // on the server by player name. Console is implicitly an operator.
            if($sender instanceof Player && !$sender->getServer()->isOp($sender->getName())){
                $sender->sendMessage("§cOnly operators can grant custom TNT.");
                return true;
            }
            if(!$sender instanceof Player){
                $sender->sendMessage("§cOnly players can receive TNT.");
                return true;
            }
            $type = strtolower((string)($args[1] ?? ""));
            $count = max(1, (int)($args[2] ?? 1));
            if($type === "creeper"){
                $cannoning->giveCreeperEgg($sender, $count);
                $sender->sendMessage("§aGiven §f" . $count . "x Creeper Egg§a.");
                return true;
            }
            if($cannoning->giveCustomTnt($sender, $type, $count)){
                $sender->sendMessage("§aGiven §f" . $count . "x " . CustomTntRegistry::displayName($type) . "§a.");
            }else{
                $sender->sendMessage("§cUnknown TNT type. Use §e/cannon tnt §cto list the 8 custom types.");
            }
            return true;
        }
        if($sub === "test"){
            if(!$sender instanceof Player){
                $sender->sendMessage("§cOnly players can visit the cannon test range.");
                return true;
            }
            $range = $cannoning->ensureTestRange();
            if($range === null){
                $sender->sendMessage("§cThe cannon test range is not ready yet.");
                return true;
            }
            $sender->teleport($range);
            $sender->sendMessage("§6CANNON TEST RANGE §8» §fPractice your cannons here: obsidian wall (east), sand wall, and a water-protected wall. §7Stand-in for the separate Cannon Planet server.");
            return true;
        }
        if($sender instanceof Player){
            $cannoning->showInfo($sender);
            return true;
        }
        $sender->sendMessage("Cannoning: 8 custom TNT types, TNT cap 500, obsidian 4 DP. See /cannon tnt in-game.");
        return true;
    }
}
