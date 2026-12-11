<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\UI\ScoreboardService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /scoreboard (alias /sb) — manage your sidebar scoreboard.
 *
 * Wiki (Getting_Started): run /scoreboard, click NEW, name the board,
 * pick the Default template, select it. This plugin ships one board (the
 * Default template) per player, customisable line by line instead of
 * through a multi-board manager — the wiki's per-line tracking (XP, armor
 * durability, TPS, ping) is exposed as toggles below where the plugin has
 * the value; armor durability and TPS/ping lines are NOT offered because
 * this plugin has no honest source for them.
 *
 * Usage:
 *   /scoreboard            — show status and enabled lines
 *   /scoreboard on|off     — show or hide your scoreboard
 *   /scoreboard toggle <line> — flip one line (see /scoreboard lines)
 *   /scoreboard lines      — list toggleable lines
 *   /scoreboard reset      — restore the Default template (all lines on)
 */
final class ScoreboardCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("scoreboard", "Show, hide and customise your scoreboard", "/scoreboard [on|off|toggle <line>|lines|reset]");
        $this->setAliases(["sb"]);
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
        $scoreboard = $this->plugin->getScoreboard();
        $sub = strtolower($args[0] ?? "");

        if($sub === "on" || $sub === "off"){
            $enabled = $sub === "on";
            $scoreboard->setEnabled($sender, $enabled);
            $sender->sendMessage("§6SCOREBOARD §8» §fScoreboard " . ($enabled ? "§ashown" : "§chidden") . "§f.");
            return true;
        }
        if($sub === "lines"){
            $sender->sendMessage("§6SCOREBOARD LINES §8» §ftoggle with §e/scoreboard toggle <line>");
            foreach(ScoreboardService::LINE_LABELS as $key => $label){
                $state = $scoreboard->isLineEnabled($sender, $key) ? "§aon" : "§coff";
                $sender->sendMessage("  §7" . $key . " §8— §f" . $label . " " . $state);
            }
            return true;
        }
        if($sub === "toggle"){
            $lineKey = strtolower($args[1] ?? "");
            if(!isset(ScoreboardService::LINE_LABELS[$lineKey])){
                $sender->sendMessage("§cUnknown line. Run §f/scoreboard lines§c.");
                return true;
            }
            $now = !$scoreboard->isLineEnabled($sender, $lineKey);
            $scoreboard->setLineEnabled($sender, $lineKey, $now);
            $sender->sendMessage("§6SCOREBOARD §8» §f" . ScoreboardService::LINE_LABELS[$lineKey] . " line " . ($now ? "§ashown" : "§chidden") . "§f.");
            return true;
        }
        if($sub === "reset"){
            foreach(array_keys(ScoreboardService::LINE_LABELS) as $lineKey){
                $scoreboard->setLineEnabled($sender, $lineKey, true);
            }
            $scoreboard->setEnabled($sender, true);
            $sender->sendMessage("§6SCOREBOARD §8» §fDefault template restored (all lines on).");
            return true;
        }

        $enabled = $scoreboard->isEnabled($sender);
        $sender->sendMessage("§6SCOREBOARD §8» §fDefault template, currently " . ($enabled ? "§ashown" : "§chidden") . "§f. §7/scoreboard on|off, /scoreboard toggle <line>, /scoreboard lines, /scoreboard reset");
        foreach(ScoreboardService::LINE_LABELS as $key => $label){
            $state = $scoreboard->isLineEnabled($sender, $key) ? "§aon" : "§coff";
            $sender->sendMessage("  §7" . $key . " §8— §f" . $label . " " . $state);
        }
        return true;
    }
}
