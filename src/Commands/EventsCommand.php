<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /events — the "what's on" board (EventScheduleService::scheduleText()),
 * registered in Main.php. Players with no faction get a nudge to join one,
 * since KOTH / envoy / boss loot pays faction points.
 */
final class EventsCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("events", "Show the event schedule", "/events");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        $schedule = $this->plugin->getEventSchedule();
        foreach(explode("\n", $schedule->scheduleText()) as $line){
            $sender->sendMessage($line);
        }
        if($sender instanceof Player){
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
            if($faction === null){
                $sender->sendMessage("§eNo faction yet? §7Join the fight: §e/f create <name> §7— KOTH, envoy and boss loot pays faction points.");
            }
        }
        return true;
    }
}
