<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /alchemist — combine enchantment books and Magic Dust.
 *   /alchemist combine <slotA 0-35> <slotB 0-35>
 *       Two books of the same enchant at the same level -> one book at
 *       level+1 (capped at max level). Primary tiers only, unless the
 *       player holds an Alchemy Shard (consumed), which also allows
 *       Soul/Heroic/Mastery books.
 *   /alchemist dust <slotA 0-35> <slotB 0-35>
 *       Two Magic Dusts of the same tier -> one dust at the mean rate.
 * Registered in Main.php.
 */
final class AlchemistCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("alchemist","Combine enchantment books and Magic Dust","/alchemist combine <slotA> <slotB> | /alchemist dust <slotA> <slotB>");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(!$sender instanceof Player){$sender->sendMessage("This command can only be used in-game.");return true;}
        $sub=strtolower($args[0]??"help");
        if($sub==="combine"||$sub==="dust"){
            if(!isset($args[1])||!ctype_digit((string)$args[1])||!isset($args[2])||!ctype_digit((string)$args[2])){
                $sender->sendMessage("§cUsage: /alchemist ".$sub." <slotA 0-35> <slotB 0-35>");
                return true;
            }
            $service=$this->plugin->getCosmicEnchantService();
            $traded=false;
            if($sub==="combine"){$traded=$service->combineBooks($sender,(int)$args[1],(int)$args[2]);}
            else{$traded=$service->combineDust($sender,(int)$args[1],(int)$args[2]);}
            if($traded){
                $this->plugin->getQuests()->recordEvent($sender->getUniqueId()->toString(), \Network\Core\Player\QuestService::EVENT_ALCHEMIST, 1);
            }
            return true;
        }
        $sender->sendMessage("§dAlchemist §7— combine books and dust for XP:");
        $sender->sendMessage("§f/alchemist combine <slotA> <slotB> §7— two books, same enchant + level, -> level+1. Soul/Heroic/Mastery need an Alchemy Shard in your inventory.");
        $sender->sendMessage("§f/alchemist dust <slotA> <slotB> §7— two Magic Dusts of the same tier -> mean rate.");
        return true;
    }
}
