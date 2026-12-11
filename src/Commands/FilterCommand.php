<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\FilterService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /filter — per-player item filter.
 *
 * /filter — open the toggle form
 * /filter on|off — master switch
 * /filter list — blocked items in the active config
 * /filter add <item> | /filter remove <item> — block/unblock by name
 * /filter clear — unblock everything in the active config
 * /filter new <name> — create a named configuration
 * /filter config <name> — switch the active configuration
 * /filter configs — list configurations
 */
final class FilterCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("filter", "Choose which drops you never pick up", "/filter [on|off|list|add|remove|clear|new|config|configs] [args]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $filter = $this->plugin->getFilterService();
        $uuid = $sender->getUniqueId()->toString();
        $action = strtolower((string) ($args[0] ?? ""));
        if($action === "" || $action === "menu" || $action === "open"){
            $filter->openForm($sender);
            return true;
        }
        if($action === "on" || $action === "off"){
            $filter->setEnabled($uuid, $action === "on");
            $sender->sendMessage("§bItem Filter §8>> §eFilter is now §f" . ($action === "on" ? "ON" : "OFF") . "§e.");
            return true;
        }
        if($action === "list"){
            $blocked = $filter->blockedTypeIds($uuid);
            $sender->sendMessage("§bItem Filter §8>> §f" . count($blocked) . " §eblocked in config §f" . $filter->activeConfig($uuid) . "§e (" . ($filter->isEnabled($uuid) ? "ON" : "OFF") . "):");
            if($blocked === []){
                $sender->sendMessage("§7Nothing blocked. Open §f/filter §7and tap items to block them.");
                return true;
            }
            $labels = [];
            foreach(FilterService::filterableItems() as $label => $typeId){
                if(in_array($typeId, $blocked, true)){ $labels[] = $label; }
            }
            $sender->sendMessage("§f" . implode("§7, §f", $labels));
            return true;
        }
        if($action === "add" || $action === "remove"){
            $typeId = FilterService::resolveTypeId((string) ($args[1] ?? ""));
            if($typeId === null){
                $sender->sendMessage("§cUnknown item. Use §f/filter §cto pick from the list, or §f/filter list§c to see what is blocked.");
                return true;
            }
            if($action === "add"){
                $filter->addType($uuid, $typeId);
                $sender->sendMessage("§bItem Filter §8>> §eBlocked drops of that item.");
            }else{
                $filter->removeType($uuid, $typeId);
                $sender->sendMessage("§bItem Filter §8>> §eYou will pick that item up again.");
            }
            return true;
        }
        if($action === "clear"){
            $filter->clearActiveConfig($uuid);
            $sender->sendMessage("§bItem Filter §8>> §eCleared config §f" . $filter->activeConfig($uuid) . "§e — nothing is blocked now.");
            return true;
        }
        if($action === "new"){
            $name = (string) ($args[1] ?? "");
            if($filter->createConfig($uuid, $name)){
                $sender->sendMessage("§bItem Filter §8>> §eCreated config §f" . strtolower(trim($name)) . "§e. Switch to it with §f/filter config " . strtolower(trim($name)) . "§e.");
            }else{
                $sender->sendMessage("§cCould not create that config (name invalid, already exists, or you have " . FilterService::MAX_CONFIGS . " already).");
            }
            return true;
        }
        if($action === "config" || $action === "use"){
            $name = (string) ($args[1] ?? "");
            if($filter->useConfig($uuid, $name)){
                $sender->sendMessage("§bItem Filter §8>> §eActive config is now §f" . strtolower(trim($name)) . "§e.");
            }else{
                $sender->sendMessage("§cNo config named §f" . $name . "§c. See §f/filter configs§c.");
            }
            return true;
        }
        if($action === "configs"){
            $sender->sendMessage("§bItem Filter §8>> §eConfigs: §f" . implode("§7, §f", $filter->configNames($uuid)) . " §8(active: " . $filter->activeConfig($uuid) . ")§e.");
            return true;
        }
        $sender->sendMessage("§cUsage: /filter [on|off|list|add <item>|remove <item>|clear|new <name>|config <name>|configs]");
        return true;
    }
}
