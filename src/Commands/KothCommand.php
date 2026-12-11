<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /koth — status, /koth loot — the fixed KOTH lootbag as implemented.
 * Registered in Main.php.
 */
final class KothCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("koth","Show KOTH status or its loot","/koth [loot]");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(strtolower((string)($args[0]??""))==="loot"){
            // Current implementation (awardKoth()), NOT the wiki Lootbag.
            $sender->sendMessage("§6§lKOTH LOOT §7— §fcurrent implementation");
            $sender->sendMessage("§78 diamonds §8| §74 golden apples §8| §7Legendary book voucher");
            $sender->sendMessage("§7500 XP §8| §7Faction: §6500 pts §8/ §a$2,500 §8/ §b750 XP");
            return true;
        }
        $campaign=$this->plugin->getFactionCampaign();
        if($campaign->isKothActive()){
            $percent=(int)floor($campaign->getKothProgress()*100);
            $leftTicks=$campaign->getKothTimeLeftTicks();
            $leftSeconds=(int)ceil($leftTicks/20);
            $sender->sendMessage("§6§lKOTH §r§aACTIVE §7— central Warzone beacon");
            $sender->sendMessage("§7Leading capture: §6".$percent."% §8| §7Event ends in: §f".(int)($leftSeconds/60)."m ".($leftSeconds%60)."s");
            $sender->sendMessage("§7Hold the beacon for 5 minutes to capture it.");
            return true;
        }
        $untilNext=max(0,$campaign->getNextKothTick()-$campaign->getTick());
        $minutes=(int)ceil($untilNext/1200);
        $sender->sendMessage("§6KOTH: §7No KOTH is active right now.");
        $sender->sendMessage("§7Next KOTH in about §f".$minutes." minute".($minutes===1?"":"s")."§7. Use §e/koth loot §7to see the rewards.");
        return true;
    }
}
