<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;

final class StartFactionGameCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("startfactionsgame", "Launch the AI faction SOTW land rush", "/startfactionsgame");
        $this->setPermission("originalnetwork.admin");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        $campaign=$this->plugin->getFactionCampaign();
        if(!$campaign->isReady()){
            $sender->sendMessage("§cFaction world is still preparing. Try again when /network worlds reports it loaded and the faction map is ready.");
            return true;
        }
        if(!$campaign->startFactionGame()){
            $sender->sendMessage("§cSOTW could not start: a land rush may already be active, the map is not ready, or EOTW is active.");
            return true;
        }
        $sender->sendMessage("§aSOTW launched. 20 AI faction captains are sprinting from Spawn towards their assigned bases.");
        return true;
    }
}
