<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Minimal XP / mcMMO Boosters (wiki: Quests & Challenges — the XP Booster
 * and mcMMO Booster quests need them).
 *
 * - XP Booster: a consumable that doubles the holder's vanilla XP gains
 *   for 30 minutes (applied in ChallengeListener's XP-change hook).
 * - mcMMO Booster: there is no mcMMO skill system in this plugin, so the
 *   closest real progression XP is faction progression — using one grants
 *   the holder's faction +500 progression XP immediately (PLUGIN DEFAULT
 *   amount; no effect when the holder is in no faction, the use still
 *   counts for the quest).
 *
 * PLUGIN DEFAULT: 30-minute XP Booster duration. Active XP boosts live
 * in memory only (a restart clears them); booster items themselves are
 * ordinary inventory items and survive restarts.
 */
final class BoosterService{

    /** PLUGIN DEFAULT: XP Booster duration in seconds. */
    public const XP_BOOSTER_DURATION_SECONDS = 1800;

    /** PLUGIN DEFAULT: faction progression XP granted by one mcMMO Booster. */
    public const MCMMO_BOOSTER_FACTION_XP = 500;

    /** @var array<string, int> uuid => unix expiry of the XP boost. */
    private array $xpBoosts = [];

    public function __construct(private Main $plugin){}

    /** True while an XP boost is active for $uuid at $now. Pure. */
    public static function xpBoostActiveAt(int $expiresAt, int $now) : bool{
        return $now < $expiresAt;
    }

    public function isXpBoosted(string $uuid) : bool{
        return self::xpBoostActiveAt($this->xpBoosts[$uuid] ?? 0, time());
    }

    public function xpBoostRemaining(string $uuid) : int{
        return max(0, ($this->xpBoosts[$uuid] ?? 0) - time());
    }

    public static function makeXpBooster() : Item{
        $item = VanillaItems::PAPER()->setCustomName("§bXP Booster");
        $item->setLore([
            "§7Right-click to use: doubles your XP gains for 30 minutes.",
            "§0[BOOSTER:xp]",
        ]);
        return $item;
    }

    public static function makeMcMMOBooster() : Item{
        $item = VanillaItems::PAPER()->setCustomName("§aMcMMO Booster");
        $item->setLore([
            "§7Right-click to use: grants your faction +500 progression XP.",
            "§7(No mcMMO system exists here; faction XP is the closest progression XP.)",
            "§0[BOOSTER:mcmmo]",
        ]);
        return $item;
    }

    /** "xp" / "mcmmo" for a held booster item, or null. */
    public static function parseBooster(Item $item) : ?string{
        if($item->isNull()){
            return null;
        }
        foreach($item->getLore() as $line){
            if($line === "§0[BOOSTER:xp]"){
                return "xp";
            }
            if($line === "§0[BOOSTER:mcmmo]"){
                return "mcmmo";
            }
        }
        return null;
    }

    /**
     * Use the booster held in hand, if any. Consumes one on success;
     * returns false when the held item is not a booster.
     */
    public function useHeldBooster(Player $player) : bool{
        $held = $player->getInventory()->getItemInHand();
        $kind = self::parseBooster($held);
        if($kind === null){
            return false;
        }
        $uuid = $player->getUniqueId()->toString();
        if($kind === "xp"){
            $this->xpBoosts[$uuid] = time() + self::XP_BOOSTER_DURATION_SECONDS;
            $this->plugin->getQuests()->recordEvent($uuid, QuestService::EVENT_BOOSTER_XP, 1);
            $player->sendMessage("§bXP BOOSTER §8» §fDouble XP gains for §e30 minutes§f!");
        }else{
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
            if($faction !== null){
                $this->plugin->getFactionProgression()->addXp((string)$faction["faction_id"], self::MCMMO_BOOSTER_FACTION_XP, "mcMMO Booster used by " . $player->getName());
                $player->sendMessage("§amcMMO BOOSTER §8» §fYour faction gained §e+" . self::MCMMO_BOOSTER_FACTION_XP . " progression XP§f!");
            }else{
                $player->sendMessage("§amcMMO BOOSTER §8» §fUsed — but you are in no faction, so no faction XP was granted.");
            }
            $this->plugin->getQuests()->recordEvent($uuid, QuestService::EVENT_BOOSTER_MCMMO, 1);
        }
        $count = $held->getCount();
        $player->getInventory()->setItemInHand($count <= 1 ? VanillaItems::AIR() : $held->setCount($count - 1));
        return true;
    }

    /** Give booster items to a player (Quest Master shop / admin). */
    public function giveBooster(Player $player, string $kind, int $count = 1) : void{
        $item = $kind === "mcmmo" ? self::makeMcMMOBooster() : self::makeXpBooster();
        $item->setCount(max(1, $count));
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }
}
