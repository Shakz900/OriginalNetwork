<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\CrateCatalog;
use Network\Core\Economy\CrateService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /crate — Cosmic Crates and lootboxes.
 * Registered in Main.php.
 * (e.g. new CrateCommand($this)).
 *
 * /crate — list crates and your keys
 * /crate preview <type> — show a crate's reward table
 * /crate open <type> — consume one key and roll the rewards
 * /crate give <player> <type> [count] — admin: hand out keys
 */
final class CrateCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("crate", "Cosmic Crates and lootboxes", "/crate [preview|open|give] <type>");
        $this->setAliases(["crates", "cc", "lootbox"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $service = $this->plugin->getCrates();
        $action = strtolower((string)($args[0] ?? ""));
        if($action === "" || $action === "list"){
            $sender->sendMessage("§d§lCRATES §r§7— open with a matching key");
            foreach(CrateCatalog::ids() as $id){
                $keys = $service->countKeys($sender, $id);
                $keyName = CrateCatalog::keyName($id);
                $sender->sendMessage("§7- §f" . CrateCatalog::name($id) . " §8(" . ($keyName === null ? "consumable item" : $keyName) . ") §7— you hold §f" . $keys . " §7— §f/crate open " . $id . " §7| §f/crate preview " . $id);
            }
            return true;
        }
        if($action === "preview"){
            $type = strtolower((string)($args[1] ?? ""));
            if(!CrateCatalog::exists($type)){
                $sender->sendMessage("§cUnknown crate. Crates: §f" . implode(", ", CrateCatalog::ids()));
                return true;
            }
            $sender->sendMessage("§d§l" . strtoupper(CrateCatalog::name($type)) . " §r§7— reward table (plugin-default weights; the wiki publishes no loot table)");
            foreach(CrateCatalog::preview($type) as $line){
                $sender->sendMessage($line);
            }
            return true;
        }
        if($action === "open"){
            $type = strtolower((string)($args[1] ?? ""));
            if($type === ""){
                $sender->sendMessage("§cUsage: /crate open <" . implode("|", CrateCatalog::ids()) . ">");
                return true;
            }
            $service->open($sender, $type);
            return true;
        }
        if($action === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cOnly administrators can give out crate keys.");
                return true;
            }
            $target = $this->plugin->getServer()->getPlayerExact((string)($args[1] ?? ""));
            $type = strtolower((string)($args[2] ?? ""));
            $count = max(1, (int)($args[3] ?? 1));
            if(!$target instanceof Player || !CrateCatalog::exists($type)){
                $sender->sendMessage("§cUsage: /crate give <player> <" . implode("|", CrateCatalog::ids()) . "> [count]");
                return true;
            }
            if($service->giveKey($target, $type, $count)){
                $sender->sendMessage("§aGave §f" . $count . " x " . CrateCatalog::name($type) . " Key §ato §f" . $target->getName() . "§a.");
                $target->sendMessage("§dYou received §f" . $count . " x " . CrateCatalog::name($type) . " Key§d. Open it with §f/crate open " . $type . "§d.");
            }
            return true;
        }
        $sender->sendMessage("§cUsage: /crate [list|preview <type>|open <type>|give <player> <type> [count]]");
        return true;
    }
}
