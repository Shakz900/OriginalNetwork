<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\PlayerSettingsService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /settings — Cosmic Settings (wiki: Pause Menu -> Settings -> Cosmic
 * Settings, or /settings). Chat-based toggles; every key is listed by
 * /settings list. Changing the scoreboard settings refreshes the board
 * immediately through ScoreboardService.
 *
 * Usage:
 *   /settings              — show current settings
 *   /settings list         — list every setting and its value
 *   /settings <key> <on|off|always|never>
 *   /settings <key> toggle
 */
final class SettingsCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("settings", "Cosmic Settings: HUD, scoreboard and message toggles", "/settings [list | <key> <on|off|toggle>]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();
        $settings = $this->plugin->getPlayerSettings();
        $sub = strtolower($args[0] ?? "");

        if($sub === "" || $sub === "list"){
            $sender->sendMessage("§6§lCOSMIC SETTINGS §r§8» §fChange with §e/settings <key> <on|off|toggle>");
            $current = $settings->getSettings($uuid);
            foreach($current as $key => $value){
                $sender->sendMessage("  §7" . $key . ": §f" . $this->formatValue($value));
            }
            return true;
        }

        $key = $sub;
        $rawValue = strtolower($args[1] ?? "");
        if($rawValue === ""){
            $sender->sendMessage("§cUsage: /settings " . $key . " <on|off|toggle> — current value: §f" . $this->formatValue($settings->get($uuid, $key)));
            return true;
        }
        $current = $settings->get($uuid, $key);
        if($rawValue === "toggle"){
            if(!is_bool($current)){
                $sender->sendMessage("§c" . $key . " is not a toggle (use always/never).");
                return true;
            }
            $rawValue = $current ? "off" : "on";
        }
        if(!$settings->set($uuid, $key, $rawValue)){
            $sender->sendMessage("§cUnknown setting or invalid value: §f" . $key . " " . $rawValue . "§c. Run §f/settings list§c.");
            return true;
        }
        $sender->sendMessage("§6SETTINGS §8» §f" . $key . " is now §e" . $this->formatValue($settings->get($uuid, $key)) . "§f.");
        if($key === PlayerSettingsService::KEY_SCOREBOARD || str_starts_with($key, "line_")){
            $this->plugin->getScoreboard()->refreshNow($sender);
        }
        return true;
    }

    private function formatValue(mixed $value) : string{
        if(is_bool($value)){
            return $value ? "on" : "off";
        }
        return (string)$value;
    }
}
