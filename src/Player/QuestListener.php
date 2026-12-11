<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;

/**
 * Observes gameplay for quest / rank-quest progress.
 *
 * Only events this plugin can honestly observe are wired here:
 * - Enemy faction player kills (wiki quest "Slaughter House I/II/III"):
 *   the killer and the victim must be in different factions. Practice
 *   duels and same-faction kills do not count.
 *
 * Envoy loots, coin flips, boss top-damage and voting have no hook point
 * in this plugin, so no quest for them is assignable (see
 * QuestService::UNAVAILABLE_WIKI_QUESTS). Tinkerer, Alchemist and outpost
 * hooks live in their own commands/services (one line each) because the
 * success signal only exists there.
 */
final class QuestListener implements Listener{

    public function __construct(private Main $plugin){}

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $victim = $event->getPlayer();
        $cause = $victim->getLastDamageCause();
        if(!$cause instanceof EntityDamageByEntityEvent){
            return;
        }
        $killer = $cause->getDamager();
        if(!$killer instanceof Player || $killer->getUniqueId()->equals($victim->getUniqueId())){
            return;
        }
        $database = $this->plugin->getDatabase();
        $killerFaction = $database->getFactionForPlayer($killer->getUniqueId()->toString());
        $victimFaction = $database->getFactionForPlayer($victim->getUniqueId()->toString());
        if($killerFaction === null || $victimFaction === null){
            return;
        }
        if((string)$killerFaction["faction_id"] === (string)$victimFaction["faction_id"]){
            return;
        }
        $result = $this->plugin->getQuests()->recordEvent(
            $killer->getUniqueId()->toString(),
            QuestService::EVENT_KILL,
            1
        );
        foreach($result["quests"] as $questId){
            $killer->sendMessage("§6QUEST COMPLETE §8» §f" . QuestService::displayName($questId) . " §7— claim your tokens with §e/quest claim " . $questId . "§7.");
        }
        if($result["rank_quest_complete"]){
            $killer->sendMessage("§6RANK QUEST COMPLETE §8» §fRun §e/rank claim §fto unlock your next rank!");
        }
    }
}
