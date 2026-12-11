<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use Network\Core\Player\DailyChallengeRules;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Stellar /well, live (wiki Milestones + Quests & Challenges + changelog
 * 2025-08-05; rules in StellarWellRules).
 *
 * - Unlocks at map day 7 (Milestones page wins over the 8-day changelog).
 * - Tossing a stone enters that stone's value into the shared /jackpot
 *   pool ("jackpot loot only") and grants well points; the daily
 *   challenge "Most Stones Tossed in Stellar /well" counts tosses.
 * - A toss is refused while combat-tagged (a well toss is a peaceful act,
 *   same rule as /warp) and before day 7.
 * - Stones are real items: Stellar Pebble (Nether Star) and Stellar Stone
 *   (Prismarine Shard). They are earned from daily-challenge top-3
 *   rewards (1st: 1 stone, 2nd: 3 pebbles, 3rd: 1 pebble — wiki) and
 *   tossed from the hand with /well toss.
 * - Stone values ($1,000 / $10,000) are PLUGIN DEFAULTs — the wiki never
 *   publishes the well's costs/odds/loot table (see StellarWellRules).
 */
final class StellarWellService{
    public function __construct(private Main $plugin){}

    public static function makeStoneItem(string $stone, int $count = 1) : ?Item{
        $stone = strtolower(trim($stone));
        return match($stone){
            "pebble" => VanillaItems::NETHER_STAR()->setCustomName("§bStellar Pebble")->setLore(["§7Toss it in the Stellar /well.", "§7Feeds the /jackpot pool."])->setCount(max(1, $count)),
            "stone" => VanillaItems::PRISMARINE_SHARD()->setCustomName("§dStellar Stone")->setLore(["§7Toss it in the Stellar /well.", "§7Feeds the /jackpot pool."])->setCount(max(1, $count)),
            default => null,
        };
    }

    public static function parseStoneItem(Item $item) : ?string{
        return match($item->getCustomName()){
            "§bStellar Pebble" => "pebble",
            "§dStellar Stone" => "stone",
            default => null,
        };
    }

    /**
     * Toss the stone in the player's hand. Returns an error message, or
     * null on success.
     */
    public function toss(Player $player) : ?string{
        $jackpot = $this->plugin->getJackpot();
        if($jackpot === null){ return "The Stellar Well is not ready yet."; }
        $mapDay = $this->plugin->getMilestones()->getMapAgeDays();
        $tags = $this->plugin->getCombatTags();
        if(!StellarWellRules::canUseWell($mapDay, $tags !== null && $tags->isTagged($player->getUniqueId()->toString()))){
            if($mapDay < StellarWellRules::MILESTONE_DAYS){
                return "The Stellar /well unlocks at map day 7 (currently day " . $mapDay . ").";
            }
            return "You cannot toss a stone while combat-tagged.";
        }
        $hand = $player->getInventory()->getItemInHand();
        $stone = self::parseStoneItem($hand);
        if($stone === null){ return "Hold a Stellar Pebble or Stellar Stone in your hand to toss it."; }
        $hand->setCount($hand->getCount() - 1);
        $player->getInventory()->setItemInHand($hand);
        $value = StellarWellRules::stoneValue($stone);
        $points = StellarWellRules::stonePoints($stone);
        $jackpot->contribute($value, "stellar well: " . $stone);
        $uuid = $player->getUniqueId()->toString();
        $this->plugin->getDailyChallenges()->record($uuid, $player->getName(), DailyChallengeRules::WELL_STONES_TOSSED, 1);
        $player->sendMessage("§b§lSTELLAR WELL §8>> §eYou tossed a §f" . ucfirst($stone) . " §einto the well — §f$" . number_format($value) . " §eflowed into the /jackpot pool (§f" . number_format($jackpot->pool()) . "§e total) and you earned §f" . $points . " §ewell point(s).");
        return null;
    }

    public function status(Player $player) : void{
        $mapDay = $this->plugin->getMilestones()->getMapAgeDays();
        $pool = $this->plugin->getJackpot()?->pool() ?? 0;
        $player->sendMessage("§b§lSTELLAR WELL §8>> §7Unlocks map day 7 (currently day §f" . $mapDay . "§7). Hold a Stellar Pebble or Stellar Stone and use §f/well toss§7 — its value flows into the /jackpot pool (currently §f$" . number_format($pool) . "§7).");
        $player->sendMessage("§7Stones come from daily-challenge top-3 rewards: 1st gets a Stellar Stone, 2nd gets 3 Pebbles, 3rd gets 1 Pebble.");
    }
}
