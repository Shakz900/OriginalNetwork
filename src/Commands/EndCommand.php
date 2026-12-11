<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /end [time] — travel to the End dimension, or show dragon/envoy timers.
 *
 * The End is milestone-gated: wiki (Milestones) unlocks /warp End at 3 days
 * of map age. Until then the command says how long is left. Once inside,
 * the obsidian exit gate on the island (walk through it) or /spawn is the
 * way out.
 *
 * Registered in Main.php.
 */
final class EndCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("end", "Travel to the End dimension", "/end [time]");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $end = $this->plugin->getEndService();
        if(isset($args[0]) && strtolower((string) $args[0]) === "time"){
            $this->sendTimers($sender, $end);
            return true;
        }
        if($end->sendToEnd($sender)){
            $this->sendTimers($sender, $end);
        }
        return true;
    }

    private function sendTimers(Player $player, \Network\Core\World\EndService $end) : void{
        $dragon = $end->getDragonStatus();
        if($dragon["alive"]){
            $player->sendMessage("§5The Timeless Dragon §8>> §eAlive with §c" . (int) $dragon["hp"] . "§e/§c" . (int) $dragon["max_hp"] . " §eHP.");
        }else{
            $minutes = (int) ceil($dragon["next_spawn_ticks"] / 1200);
            $player->sendMessage("§5The Timeless Dragon §8>> §eHibernating — next awakening in about §f" . $minutes . " minute" . ($minutes === 1 ? "" : "s") . "§e.");
            $lastKill = $dragon["last_kill"];
            if($lastKill !== null && ($lastKill["killer"] ?? null) !== null){
                $player->sendMessage("§7Last slain by §f" . $lastKill["killer"] . "§7.");
            }
        }
        $envoyTicks = $end->getEndEnvoyTimeLeftTicks();
        $envoyMinutes = (int) ceil($envoyTicks / 1200);
        $player->sendMessage("§5End Envoy §8>> §eNext drop in about §f" . $envoyMinutes . " minute" . ($envoyMinutes === 1 ? "" : "s") . "§e (every 4 hours, 15–30 chests).");
    }
}
