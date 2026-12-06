<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class EnchanterCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("enchanter","Cosmic Enchanter - exchange XP for books","/enchanter");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(!$sender instanceof Player){$sender->sendMessage("This command can only be used in-game.");return true;}
        $this->plugin->getCosmicEnchantService()->openEnchanter($sender);
        return true;
    }
}
