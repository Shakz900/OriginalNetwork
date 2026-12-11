<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\World\MilestoneService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;

/**
 * /milestone — Cosmic World Milestones: every wiki unlock with its day and
 * time remaining, grouped by category. Map age starts the first time the
 * server runs with this system (milestones.json in the data folder).
 *
 * Registered in Main.php.
 */
final class MilestoneCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("milestone", "Show Cosmic World milestone unlocks", "/milestone");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        $milestones = $this->plugin->getMilestones();
        $ageDays = $milestones->getMapAgeDays();
        $sender->sendMessage("§6§lMILESTONES §r§7— map age §f" . $ageDays . " day" . ($ageDays === 1 ? "" : "s") . "§7. Features unlock as the map ages.");
        $currentCategory = null;
        foreach($milestones->getStatus() as $row){
            if($row["category"] !== $currentCategory){
                $currentCategory = $row["category"];
                $sender->sendMessage("§e" . $currentCategory . "§7:");
            }
            if($row["unlocked"]){
                $sender->sendMessage("  §a✔ §f" . $row["name"] . " §7— unlocked (day " . $row["days"] . "). " . $row["description"]);
            }else{
                $sender->sendMessage("  §c✘ §f" . $row["name"] . " §7— day " . $row["days"] . " (in §f" . MilestoneService::formatRemaining((int) $row["seconds_remaining"]) . "§7). " . $row["description"]);
            }
        }
        return true;
    }
}
