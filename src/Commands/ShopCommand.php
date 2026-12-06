<?php
declare(strict_types=1);
namespace Network\Core\Commands;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
final class ShopCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("shop","Open the player buy/sell shop","/shop");
        $this->setAliases(["market"]);
        $this->setPermission("originalnetwork.command");
    }
    public function execute(CommandSender $sender,string $commandLabel,array $args):bool{
        if(!$this->testPermission($sender)){return true;}
        if(!$sender instanceof Player){$sender->sendMessage("This command is player-only.");return true;}
        $this->plugin->getShop()->open($sender);
        return true;
    }
}
