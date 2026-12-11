<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /tinkerer — the Tinkerer's trade via CosmicEnchantService::tinker():
 * the held enchantment book becomes Secret Dust + XP, or a held special
 * set armor piece becomes a 20% Armor Set Crystal (wiki: Crystals).
 * Registered in Main.php.
 */
final class TinkererCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("tinkerer","Trade an unwanted enchantment book for Secret Dust, or set armor for a 20% Armor Set Crystal","/tinkerer");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(!$sender instanceof Player){$sender->sendMessage("This command can only be used in-game.");return true;}
        if($this->plugin->getCosmicEnchantService()->tinker($sender)){
            $this->plugin->getQuests()->recordEvent($sender->getUniqueId()->toString(), \Network\Core\Player\QuestService::EVENT_TINKER, 1);
        }
        return true;
    }
}
