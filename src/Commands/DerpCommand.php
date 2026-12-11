<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /derp — Warzone-Edge derp status.
 * /derp shows every derp (faction, location, breached or not, visible
 * defenders/skirmishers, current skirmish), the TPS-guard mode and the
 * visible-entity budget. /derp rebuild [faction] is admin-only and
 * rebuilds derps from the builder (e.g. after an area reset).
 */
final class DerpCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("derp", "Warzone-Edge derp status", "/derp [rebuild [faction]]");
        $this->setPermission("originalnetwork.derp");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $derps = $this->plugin->getDerps();
        if(strtolower((string)($args[0] ?? "")) === "rebuild"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cOnly admins can rebuild derps.");
                return true;
            }
            $rebuilt = $derps->rebuild(isset($args[1]) ? strtolower((string)$args[1]) : null);
            $sender->sendMessage($rebuilt > 0 ? "§aRebuilt §f" . $rebuilt . " §aderp(s)." : "§cNo derps rebuilt — the campaign map is not ready yet.");
            return true;
        }
        $status = $derps->status();
        $sender->sendMessage("§6§lWARZONE DERPS §7— §f" . count($status["derps"]) . " §7derps, visibility §f" . $status["mode"] . "§7, visible entities §f" . $status["visible"] . "§7/§f" . $status["cap"]);
        foreach($status["derps"] as $derp){
            $line = "§7- §f" . $derp["name"] . " §7(" . $derp["cx"] . ", " . $derp["cz"] . ", ground Y" . $derp["ground_y"] . ") — ";
            $line .= $derp["breached"] ? "§cABANDONED (ruin)" : "§adefenders " . $derp["defenders_visible"] . " §7/ skirmishers " . $derp["skirmishers_visible"];
            if($derp["skirmish_last"] !== ""){ $line .= " §8| " . $derp["skirmish_last"]; }
            $sender->sendMessage($line);
        }
        $sender->sendMessage("§7Derps belong to aggressive + raider factions. Pearls cannot cross a derp shaft. Fall in and the defenders will find you.");
        return true;
    }
}
