<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Gear\CosmicLoadoutService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class CosmicSetCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("gset","Cosmic custom armor sets, active skills and G-Set blueprints","/gset <list|give|archetypes|kit|skill> [set|archetype]");
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        $sub=strtolower($args[0]??"list");
        if($sub==="list"){
            $sender->sendMessage("§dCOSMIC ARMOR SETS");
            foreach(CosmicArmorSetService::all() as $id=>$set){$sender->sendMessage("§f".$set["name"]." §8(".$id.") §7— ".$set["description"]);}
            $sender->sendMessage("§eEquip four matching pieces, then use /gset skill (45s cooldown).");
            return true;
        }
        if($sub==="skill"){
            if(!$sender instanceof Player){$sender->sendMessage("Run this command in-game.");return true;}
            CosmicArmorSetService::activateSkill($sender,fn(Player $target):bool=>$this->plugin->getBotTeamMatches()->isFriendlyTestWarPlayerPair($sender,$target));
            return true;
        }
        if($sub==="archetypes"){
            $sender->sendMessage("§6COSMIC G-SET ARCHETYPES");
            foreach(CosmicLoadoutService::archetypes() as $id=>$profile){$sender->sendMessage("§f".ucfirst($id)." §8— §7".$profile["name"]." §8(".$profile["set"].")");}
            $sender->sendMessage("§c/gset kit is an admin test blueprint, not a legitimate player progression reward.");
            return true;
        }
        if($sub==="give"||$sub==="kit"){
            if(!$sender->hasPermission("originalnetwork.admin")){$sender->sendMessage("�cOnly admins can issue set pieces or test kits.");return true;}
            if(!$sender instanceof Player){$sender->sendMessage("Run this command in-game.");return true;}
            $name=(string)($args[1]??"");
            if($sub==="kit"){
                if(!CosmicLoadoutService::giveLoadout($sender,$name)){$sender->sendMessage("§cUnknown archetype. Use /gset archetypes.");}
                return true;
            }
            if(!CosmicArmorSetService::give($sender,$name)){$sender->sendMessage("§cUnknown set. Use /gset list.");}
            return true;
        }
        $sender->sendMessage("§7Usage: /gset <list|give|archetypes|kit|skill> [set|archetype]");
        return true;
    }
}
