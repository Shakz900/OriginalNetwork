<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Events\LmsService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /lms — capturer / timer / arena coords; /lms top — players in the arena by time.
 * Registered in Main.php, passing the LmsService instance
 * (new LmsCommand($this, $this->lmsService)).
 */
final class LmsCommand extends Command{
    public function __construct(private Main $plugin, private ?LmsService $lms = null){
        parent::__construct("lms","Show the LMS arena capturer and standings","/lms [top]");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if($this->lms===null){
            $sender->sendMessage("§cLMS is not wired up yet.");
            return true;
        }
        if(strtolower((string)($args[0]??""))==="top"){
            $top=$this->lms->getTop();
            $sender->sendMessage("§6§lLMS TOP §7— §ftime in the arena");
            if($top===[]){
                $sender->sendMessage("§7Nobody is in the arena right now.");
                return true;
            }
            foreach($top as $i=>$row){
                $seconds=(int)$row["seconds"];
                $sender->sendMessage("§e".($i+1).". §f".(string)$row["name"]." §7— §6".(int)($seconds/60)."m ".($seconds%60)."s");
            }
            return true;
        }
        if(!$sender instanceof Player){
            $capturer=$this->lms->getCapturer();
            $sender->sendMessage("§6LMS capturer: §f".($capturer??"none — the arena is empty"));
            return true;
        }
        $status=$this->lms->getStatus($sender);
        $capturer=$status["capturer"]??null;
        $capturerTicks=(int)($status["capturer_ticks"]??0);
        $capturerSeconds=(int)($capturerTicks/20);
        $sender->sendMessage("§6§lLMS §r§7— Last Man Standing arena");
        if($capturer===null){
            $sender->sendMessage("§7Capturer: §8none — the arena is empty");
        }else{
            $sender->sendMessage("§7Capturer: §f".$capturer." §7— §6".(int)($capturerSeconds/60)."m ".($capturerSeconds%60)."s");
        }
        if(($status["in_arena"]??false)===true){
            $own=(int)($status["your_seconds"]??0);
            $sender->sendMessage("§7Your time in the arena: §e".(int)($own/60)."m ".($own%60)."s");
        }else{
            $sender->sendMessage("§7You are not in the arena.");
        }
        if(($status["arena_built"]??false)===true){
            $sender->sendMessage("§7Arena: §fX ".(int)($status["centre_x"]??0)." §7Z ".(int)($status["centre_z"]??0)." §7(warzone spawn +60 x, radius 25)");
        }else{
            $sender->sendMessage("§7Arena: §estill being built");
        }
        $bossSeconds=(int)ceil((int)($status["next_boss_ticks"]??0)/20);
        $sender->sendMessage("§7Next arena boss in: §f".(int)($bossSeconds/60)."m ".($bossSeconds%60)."s");
        return true;
    }
}
