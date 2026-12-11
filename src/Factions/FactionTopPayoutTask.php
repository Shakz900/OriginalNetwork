<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\Task;

/**
 * Wiki (Factions Overview): /f top is points-based and positions #1, #2 and #3 are eligible for
 * WEEKLY rewards, plus a larger reward at the end of the map; reward amounts are announced in the
 * CosmicPE Discord (not published on the wiki). FactionTerritoryService now pays BOTH: the legacy
 * daily fixed amounts ($10,000 / $5,000 / $2,500) and a weekly payout on a 7-day gate. The weekly
 * amounts are a PLUGIN DEFAULT (7x the daily amounts) because the wiki/Discord amounts are
 * unknown — see FactionTerritoryService::WEEKLY_REWARDS and config factions.ftop.weekly_rewards.
 * The end-of-map bonus is flagged as amount-unknown/Discord in showTop() and is never paid
 * automatically; it needs an operator-supplied amount.
 */
final class FactionTopPayoutTask extends Task{
    public function __construct(private Main $plugin){}
    public function onRun() : void{
        $this->plugin->getFactionTerritory()->payTopRewards();
        $this->plugin->getFactionTerritory()->payWeeklyTopRewards();
    }
}
