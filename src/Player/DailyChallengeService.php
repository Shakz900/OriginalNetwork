<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;

/**
 * Daily Challenges — live service (wiki: wiki.cosmicpe.me/wiki/Quests_%26_Challenges).
 *
 * 5 challenges rotate every 24 hours (DailyChallengeRules); per-player
 * progress is tracked live from gameplay events and persisted in the
 * database, so a restart never wipes a day's scores. At day end the top 3
 * per challenge earn real rewards (money, XP, crate keys, enchantment-book
 * vouchers, faction points) stored in the database and claimed with
 * /daily claim. Time challenges (warzone / End / LMS time) accumulate once
 * a second and flush to the database once a minute.
 *
 * Event hooks live in ChallengeListener, QuestListener and the services
 * that own each event (boss deaths, enchanter, coinflips, ...); this class
 * only records scores, runs the clock and pays rewards.
 */
final class DailyChallengeService extends Task{

    /** Seconds of buffered time progress flushed to the database at once. */
    public const TIME_FLUSH_SECONDS = 60;

    private string $day;
    /** @var list<string>|null today's challenges, cached for the day. */
    private ?array $todayChallenges = null;
    /** @var array<string, array<string, int>> uuid => challenge => buffered seconds. */
    private array $timeBuffers = [];
    private int $ticksSinceFlush = 0;

    public function __construct(private Main $plugin){
        $this->day = self::today();
    }

    public static function today() : string{
        return gmdate("Y-m-d");
    }

    /** Today's 5 challenges (cached; recomputed on day rollover). */
    public function todayChallenges() : array{
        if($this->todayChallenges === null){
            $unlocked = [];
            try{
                $unlocked = $this->plugin->getMilestones()->getUnlockedIds();
            }catch(\Throwable){
                // Milestones not ready yet (early onEnable) — end challenges
                // simply stay out of the rotation until the next recompute.
                $unlocked = [];
            }
            $this->todayChallenges = DailyChallengeRules::challengesForDay($this->day, $unlocked);
        }
        return $this->todayChallenges;
    }

    /** Record $amount of progress for a player in one of today's challenges. */
    public function record(string $uuid, string $name, string $challengeId, int $amount = 1) : void{
        if($amount <= 0 || !in_array($challengeId, $this->todayChallenges(), true)){
            return;
        }
        $this->plugin->getDatabase()->addChallengeScore($this->day, $challengeId, $uuid, $name, $amount);
    }

    /** Record one distinct member for a set-based challenge (unique kills, void knocks). */
    public function recordSet(string $uuid, string $name, string $challengeId, string $member) : void{
        if(!in_array($challengeId, $this->todayChallenges(), true)){
            return;
        }
        $this->plugin->getDatabase()->addChallengeSetMember($this->day, $challengeId, $uuid, $name, $member);
    }

    /** Unique-kill challenge: $killer killed a player they had not killed today. */
    public function recordUniqueKill(string $killerUuid, string $killerName, string $victimUuid) : void{
        $this->recordSet($killerUuid, $killerName, DailyChallengeRules::UNIQUE_PLAYER_KILLS, $victimUuid);
    }

    /** Void-knock challenge: $attacker knocked $victim into the End void. */
    public function recordKnockedInEnd(string $attackerUuid, string $attackerName, string $victimUuid) : void{
        $this->recordSet($attackerUuid, $attackerName, DailyChallengeRules::KNOCKED_IN_END, $victimUuid);
    }

    /** One player's score in one of today's challenges. */
    public function score(string $uuid, string $challengeId) : int{
        return $this->plugin->getDatabase()->getChallengeScore($this->day, $challengeId, $uuid);
    }

    /** Leaderboard (best first) for one of today's challenges. */
    public function top(string $challengeId, int $limit = 3) : array{
        return $this->plugin->getDatabase()->getChallengeTop($this->day, $challengeId, $limit);
    }

    /** Unclaimed top-3 rewards for a player (any day). */
    public function unclaimedRewards(string $uuid) : array{
        return $this->plugin->getDatabase()->getUnclaimedChallengeRewards($uuid);
    }

    /** 1-second tick: time challenges + day rollover. Runs every 20 ticks. */
    public function onRun() : void{
        $today = self::today();
        if($today !== $this->day){
            $this->finalizeDay($this->day);
            $this->day = $today;
            $this->todayChallenges = null;
            $this->timeBuffers = [];
        }
        $this->tickTimeChallenges();
        ++$this->ticksSinceFlush;
        if($this->ticksSinceFlush >= self::TIME_FLUSH_SECONDS){
            $this->flushTimeScores();
        }
    }

    /**
     * Accumulate one second of time progress for every online player who is
     * standing in the warzone, the End, or holding the LMS arena.
     */
    private function tickTimeChallenges() : void{
        $challenges = $this->todayChallenges();
        if($challenges === []){
            return;
        }
        $warzone = null;
        $end = null;
        try{
            $warzone = $this->plugin->getFactionCampaign()->getWarzoneWorld();
            $end = $this->plugin->getEndService()->getEndWorld();
        }catch(\Throwable){
            return;
        }
        $lmsCapturer = null;
        try{
            $lmsCapturer = $this->plugin->getLmsService()->getCapturerUuid();
        }catch(\Throwable){
            $lmsCapturer = null;
        }
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $uuid = $player->getUniqueId()->toString();
            $world = $player->getWorld();
            if(in_array(DailyChallengeRules::WARZONE_TIME, $challenges, true) && $warzone !== null && $world === $warzone){
                $this->timeBuffers[$uuid][DailyChallengeRules::WARZONE_TIME] = ($this->timeBuffers[$uuid][DailyChallengeRules::WARZONE_TIME] ?? 0) + 1;
            }
            if(in_array(DailyChallengeRules::END_TIME, $challenges, true) && $end !== null && $world === $end){
                $this->timeBuffers[$uuid][DailyChallengeRules::END_TIME] = ($this->timeBuffers[$uuid][DailyChallengeRules::END_TIME] ?? 0) + 1;
            }
            if(in_array(DailyChallengeRules::LMS_TIME, $challenges, true) && $lmsCapturer !== null && $uuid === $lmsCapturer){
                $this->timeBuffers[$uuid][DailyChallengeRules::LMS_TIME] = ($this->timeBuffers[$uuid][DailyChallengeRules::LMS_TIME] ?? 0) + 1;
            }
        }
    }

    /** Flush buffered time progress to the database. */
    public function flushTimeScores() : void{
        $this->ticksSinceFlush = 0;
        if($this->timeBuffers === []){
            return;
        }
        $database = $this->plugin->getDatabase();
        foreach($this->timeBuffers as $uuid => $scores){
            $player = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($uuid));
            $name = $player !== null ? $player->getName() : $uuid;
            foreach($scores as $challengeId => $seconds){
                if($seconds > 0){
                    $database->addChallengeScore($this->day, $challengeId, $uuid, $name, $seconds);
                }
            }
        }
        $this->timeBuffers = [];
    }

    /**
     * Close out a day: the top 3 of each of that day's challenges get a
     * stored reward (claimed later with /daily claim) and the winners are
     * broadcast. Called on day rollover; also callable by hand for tests.
     */
    public function finalizeDay(string $day) : void{
        $this->flushTimeScores();
        $unlocked = [];
        try{
            $unlocked = $this->plugin->getMilestones()->getUnlockedIds();
        }catch(\Throwable){
            $unlocked = [];
        }
        $database = $this->plugin->getDatabase();
        foreach(DailyChallengeRules::challengesForDay($day, $unlocked) as $challengeId){
            $top = DailyChallengeRules::topThree($database->getChallengeTop($day, $challengeId, 3));
            foreach($top as $index => $entry){
                $database->saveChallengeReward((string)$entry["uuid"], $day, $challengeId, $index + 1);
            }
            if($top !== []){
                $names = [];
                foreach($top as $index => $entry){
                    $names[] = "#" . ($index + 1) . " " . $entry["name"] . " (" . DailyChallengeRules::displayScore($challengeId, (int)$entry["score"]) . ")";
                }
                $this->plugin->getServer()->broadcastMessage(
                    "§6§lDAILY CHALLENGE §r§e" . (DailyChallengeRules::CATALOG[$challengeId]["name"] ?? $challengeId)
                    . " §7— §f" . implode(" §8| §f", $names)
                );
            }
        }
        $this->plugin->getLogger()->info("Daily challenges finalized for " . $day . ".");
    }

    /**
     * Pay out every unclaimed reward for an online player. Returns the
     * number of rewards claimed. Faction points are skipped (with a note)
     * when the player has no faction.
     */
    public function claimRewards(Player $player) : int{
        $uuid = $player->getUniqueId()->toString();
        $rewards = $this->unclaimedRewards($uuid);
        $claimed = 0;
        foreach($rewards as $reward){
            $entry = DailyChallengeRules::rewardForPlace((int)$reward["place"]);
            if($entry === null){
                continue;
            }
            $challengeName = DailyChallengeRules::CATALOG[$reward["challenge_id"]]["name"] ?? $reward["challenge_id"];
            $this->plugin->getEconomy()->credit($uuid, (int)$entry["money"], "Daily challenge #" . $reward["place"] . ": " . $challengeName);
            $player->getXpManager()->addXp((int)$entry["xp"]);
            if((int)$entry["godly_vouchers"] > 0){
                $voucher = CosmicEnchantItemCodec::makeVoucher("godly");
                $voucher->setCount((int)$entry["godly_vouchers"]);
                $this->giveOrDrop($player, $voucher);
            }
            if((int)$entry["legendary_vouchers"] > 0){
                $voucher = CosmicEnchantItemCodec::makeVoucher("legendary");
                $voucher->setCount((int)$entry["legendary_vouchers"]);
                $this->giveOrDrop($player, $voucher);
            }
            if(is_string($entry["crate_key"])){
                $this->plugin->getCrates()->giveKey($player, $entry["crate_key"], 1);
            }
            // Wiki: top-3 rewards include Stellar Stones/Pebbles for the
            // Stellar /well (chunk 2: the well now exists, so grant the
            // real stones instead of only their crate-key substitute).
            foreach((array)($entry["stones"] ?? []) as $stone => $count){
                $item = \Network\Core\World\StellarWellService::makeStoneItem((string)$stone, (int)$count);
                if($item !== null){ $this->giveOrDrop($player, $item); }
            }
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
            if($faction !== null && (int)$entry["faction_points"] > 0){
                $this->plugin->getFactionTerritory()->addPoints((string)$faction["faction_id"], (int)$entry["faction_points"], "Daily challenge #" . $reward["place"] . ": " . $challengeName);
            }elseif((int)$entry["faction_points"] > 0){
                $player->sendMessage("§7(" . (int)$entry["faction_points"] . " faction points skipped — you are in no faction.)");
            }
            $this->plugin->getDatabase()->markChallengeRewardClaimed((int)$reward["id"]);
            ++$claimed;
            $player->sendMessage(
                "§6DAILY CHALLENGE §8» §f#" . $reward["place"] . " in §e" . $challengeName
                . " §7— §a$" . number_format((int)$entry["money"]) . " §8| §b" . number_format((int)$entry["xp"]) . " XP"
                . " §8| §d" . (int)$entry["legendary_vouchers"] . " Legendary vouchers"
                . ((int)$entry["godly_vouchers"] > 0 ? " §8| §5" . (int)$entry["godly_vouchers"] . " Godly voucher" : "")
                . " §8| §e1 " . ucfirst((string)$entry["crate_key"]) . " Key"
            );
        }
        return $claimed;
    }

    private function giveOrDrop(Player $player, \pocketmine\item\Item $item) : void{
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }

    /** Chat display for /daily: today's challenges, the player's scores and top 3. */
    public function showDaily(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $unclaimed = $this->unclaimedRewards($uuid);
        $player->sendMessage("§6§lDAILY CHALLENGES §r§8» §f5 rotate every 24h — top 3 per challenge earn rewards §8(§e" . $this->day . "§8)");
        if($unclaimed !== []){
            $player->sendMessage("§aYou have " . count($unclaimed) . " unclaimed reward(s)! §e/daily claim");
        }
        foreach($this->todayChallenges() as $challengeId){
            $definition = DailyChallengeRules::CATALOG[$challengeId];
            $score = $this->score($uuid, $challengeId);
            $player->sendMessage("  §e" . $definition["name"] . " §8— §7" . $definition["description"]);
            $player->sendMessage("    §7Your score: §f" . DailyChallengeRules::displayScore($challengeId, $score));
            $top = $this->top($challengeId, 3);
            if($top === []){
                $player->sendMessage("    §7No scores yet today.");
                continue;
            }
            $parts = [];
            foreach($top as $index => $entry){
                $parts[] = "#" . ($index + 1) . " " . $entry["name"] . " (" . DailyChallengeRules::displayScore($challengeId, (int)$entry["score"]) . ")";
            }
            $player->sendMessage("    §7Top 3: §f" . implode(" §8| §f", $parts));
        }
        $player->sendMessage("§71st: §f1 Godly voucher, 8 Legendary, 70,000 XP, 40 faction pts, $25,000, Cosmic Key, 1 Stellar Stone §8| §72nd: §f6 Legendary, 30,000 XP, 20 pts, $15,000, Space Key, 3 Stellar Pebbles §8| §73rd: §f3 Legendary, 15,000 XP, 8 pts, $7,500, Space Key, 1 Stellar Pebble");
        $player->sendMessage("§7Leaderboard: §e/daily top <challenge> §7· claim rewards: §e/daily claim");
    }
}
