<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;

/**
 * /envoy [time] — minutes until the next envoy drop.
 * Registered in Main.php.
 */
final class EnvoyCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("envoy","Show when the next envoy drop lands","/envoy [time]");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        $ticks=$this->plugin->getFactionCampaign()->getEnvoyTimeLeftTicks();
        if($ticks<=0){
            $sender->sendMessage("§6ENVOY: §eAn envoy drop is due now — check the Warzone!");
            return true;
        }
        $minutes=(int)ceil($ticks/1200);
        $seconds=(int)ceil($ticks/20);
        if($minutes>=2){
            $sender->sendMessage("§6ENVOY: §eNext drop in about §f".$minutes." minutes§e.");
        }else{
            $sender->sendMessage("§6ENVOY: §eNext drop in about §f".$seconds." seconds§e.");
        }
        $sender->sendMessage("§715-30 supply chests land across the Warzone, scaled by how many players are there.");
        return true;
    }
}
