<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;

final class SocialSimulationListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onPlayerChat(PlayerChatEvent $event) : void{
        // The screenshot chat format applies to every message the
        // player sends (rank prefix, faction tag, coloured rank word),
        // including ones the AI chat layer answers — set it first.
        $player = $event->getPlayer();
        $rank = $this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        $event->setFormatter(new CosmicChatFormatter($rank, $faction !== null ? (string)$faction["name"] : ""));
        // The AI chat layer answers first (buy requests, claims,
        // "anyone got a spare…", price questions). When it handles the
        // message, the ambient reply is skipped — one answer, not two.
        $aiChat = $this->plugin->getAiChat();
        if($aiChat !== null && $aiChat->onPlayerChat($this->plugin, $event->getPlayer(), $event->getMessage())){
            return;
        }
        $this->plugin->getSocialSimulation()->onPlayerChat($event->getPlayer(), $event->getMessage());
    }
}
