<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\PlayerVaultService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /pv — personal vaults (rank-gated: Trainee 1 vault, up to 18 at Heroic).
 * Registered in Main.php.
 *
 * /pv [n] — open vault n (1 to your rank's limit)
 * /pv deposit <n> — store the item in your hand in vault n
 * /pv withdraw <n> <slot> — withdraw slot (1-27) from vault n
 */
final class PlayerVaultCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("pv", "Personal vaults", "/pv [number|deposit|withdraw] [args]");
        $this->setAliases(["personalvault", "vault"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $vaults = $this->plugin->getPlayerVaults();
        $limit = $vaults->vaultLimit($sender);
        $action = strtolower((string)($args[0] ?? "1"));
        if($action === "deposit"){
            $number = (int)($args[1] ?? 1);
            $vaults->deposit($sender, $number);
            return true;
        }
        if($action === "withdraw"){
            $number = (int)($args[1] ?? 1);
            $slot = (int)($args[2] ?? 0) - 1;
            if($slot < 0 || $slot >= PlayerVaultService::VAULT_SLOTS){
                $sender->sendMessage("§cUsage: /pv withdraw <vault 1-" . $limit . "> <slot 1-" . PlayerVaultService::VAULT_SLOTS . ">");
                return true;
            }
            $vaults->withdraw($sender, $number, $slot);
            return true;
        }
        if(!ctype_digit($action)){
            $sender->sendMessage("§cUsage: /pv <1-" . $limit . "> — or /pv deposit <n> / /pv withdraw <n> <slot>.");
            return true;
        }
        $vaults->open($sender, (int)$action);
        return true;
    }
}
