<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\player\Player;

/**
 * Daily login rewards: a UTC-calendar-day streak.
 *
 * Rules:
 * - A streak increments only once per calendar day (UTC date, matching
 *   QuestService::today()). Claiming twice on the same day is a no-op.
 * - Claiming on the day after the last claim extends the streak; missing
 *   a day resets it to 1.
 * - Rewards scale with the streak (see REWARDS). Day 5+ also grants a
 *   Cosmic Key through the existing CrateService::giveKey() — no new
 *   crate authority is invented here.
 *
 * All reward numbers are PLUGIN DEFAULTS — no wiki publishes a daily
 * login table for this plugin, so the numbers below are ours to tune.
 *
 * Persistence: one JSON file in the plugin data folder
 * (daily-rewards.json), written through JsonFileStore like
 * MilestoneService/EconomyService. No Database change is needed.
 *
 * Rewards use the existing authorities only: money via EconomyService
 * (uuid credit, same authority as adjustWallet), Quest Tokens via
 * Database::addQuestTokens, crate keys via CrateService::giveKey().
 *
 * Testable without a PocketMine server: construct with a temp file path,
 * stub callables and a clock override; only claimDaily()/todayLine()
 * touch a Player. Use fromPlugin() for the live wiring.
 */
final class DailyRewardService{

    /** Streak day from which the Cosmic Key joins the reward. PLUGIN DEFAULT. */
    public const STREAK_CRATE_DAY = 5;

    /** Crate id for the streak key (CrateCatalog: cosmic). */
    public const STREAK_CRATE_ID = "cosmic";

    /**
     * Reward per streak day. Day 5+ repeats the day-5 row.
     * All numbers are PLUGIN DEFAULTS.
     *
     * @var array<int, array{money:int, tokens:int, crate_key:?string}>
     */
    public const REWARDS = [
        1 => ["money" => 500, "tokens" => 0, "crate_key" => null],
        2 => ["money" => 750, "tokens" => 0, "crate_key" => null],
        3 => ["money" => 1000, "tokens" => 1, "crate_key" => null],
        4 => ["money" => 1250, "tokens" => 1, "crate_key" => null],
        5 => ["money" => 1500, "tokens" => 2, "crate_key" => "cosmic"],
    ];

    /** @var array<string, array{streak:int, last_claim:string}> uuid => state */
    private array $players = [];

    /**
     * @param string $dataPath path of daily-rewards.json in the plugin data folder.
     * @param mixed $creditMoney callable(string $uuid, int $amount, string $reason): bool — EconomyService::credit. Null disables money rewards (tests / dry-run).
     * @param mixed $grantTokens callable(string $uuid, int $amount): int — Database::addQuestTokens. Null disables token rewards.
     * @param mixed $giveCrateKey callable(Player $player, string $crateId): bool — CrateService::giveKey. Null disables the streak key.
     * @param mixed $now callable(): int — clock override returning a Unix timestamp (tests only); defaults to time().
     * @param Main|null $plugin live plugin reference, used only by todayLine() for quests/KOTH. Null in tests.
     */
    public function __construct(
        private string $dataPath,
        private mixed $creditMoney = null,
        private mixed $grantTokens = null,
        private mixed $giveCrateKey = null,
        private mixed $now = null,
        private ?Main $plugin = null,
    ){
        $this->load();
    }

    /** Live wiring: money via EconomyService, tokens via the Database, keys via CrateService. */
    public static function fromPlugin(Main $plugin) : self{
        return new self(
            $plugin->getDataFolder() . "daily-rewards.json",
            static fn(string $uuid, int $amount, string $reason): bool => $plugin->getEconomy()->credit($uuid, $amount, $reason),
            static fn(string $uuid, int $amount): int => $plugin->getDatabase()->addQuestTokens($uuid, $amount),
            static fn(Player $player, string $crateId): bool => $plugin->getCrates()->giveKey($player, $crateId),
            null,
            $plugin,
        );
    }

    /** Today's date key (UTC, matching QuestService::today()). */
    public static function today(?int $now = null) : string{
        return gmdate("Y-m-d", $now ?? time());
    }

    /** Reward for a streak day (day 5+ repeats the day-5 row). PLUGIN DEFAULTS. */
    public static function rewardForStreak(int $streak) : array{
        $day = min(max(1, $streak), self::STREAK_CRATE_DAY);
        return self::REWARDS[$day];
    }

    /** True when $date is the calendar day before $today (UTC dates, Y-m-d). Pure. */
    public static function isYesterday(string $date, string $today) : bool{
        $a = strtotime($date);
        $b = strtotime($today);
        return $a !== false && $b !== false && ($b - $a) === 86400;
    }

    /** Seconds until the next UTC midnight (when the next daily claim opens). Pure. */
    public static function secondsUntilNextClaim(int $now) : int{
        return 86400 - ($now % 86400);
    }

    /** Human-readable "Xd Xh Xm" countdown, "now" at zero. Pure. */
    public static function formatRemaining(int $seconds) : string{
        $seconds = max(0, $seconds);
        if($seconds === 0){
            return "now";
        }
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $parts = [];
        if($days > 0){
            $parts[] = $days . "d";
        }
        if($hours > 0){
            $parts[] = $hours . "h";
        }
        if($minutes > 0 || $parts === []){
            $parts[] = $minutes . "m";
        }
        return implode(" ", $parts);
    }

    /**
     * The "reason to log in today" line, built from pure inputs so the
     * scoreboard/menu layer and tests can use it without a Player.
     * $unclaimedQuests/$totalQuests come from QuestService::dailyQuests();
     * $kothSecondsLeft is seconds left on the active KOTH, or null when
     * KOTH is not running (then $nextKothSeconds counts down to the next one).
     */
    public static function dailySummaryLine(
        int $streak,
        bool $canClaim,
        int $unclaimedQuests,
        int $totalQuests,
        bool $kothActive,
        ?int $kothSecondsLeft,
        ?int $nextKothSeconds = null,
    ) : string{
        $parts = [];
        if($canClaim){
            $reward = self::rewardForStreak($streak + 1);
            $parts[] = "Daily reward ready: $" . number_format($reward["money"]) . ($reward["tokens"] > 0 ? " + " . $reward["tokens"] . " Quest Token" . ($reward["tokens"] > 1 ? "s" : "") : "") . ($reward["crate_key"] !== null ? " + 1 Cosmic Key" : "") . " (day " . ($streak + 1) . " streak)";
        }else{
            $parts[] = "Daily reward claimed — " . $streak . "-day streak, come back tomorrow";
        }
        if($totalQuests > 0){
            $parts[] = "Daily quests: " . $unclaimedQuests . "/" . $totalQuests . " unclaimed";
        }
        if($kothActive){
            $parts[] = "KOTH is LIVE" . ($kothSecondsLeft !== null ? " (" . self::formatRemaining($kothSecondsLeft) . " left)" : "");
        }elseif($nextKothSeconds !== null){
            $parts[] = "Next KOTH in " . self::formatRemaining($nextKothSeconds);
        }
        return implode(" §8| §f", $parts);
    }

    /**
     * Claim today's daily reward.
     *
     * @return array{claimed:bool, streak:int, reward:array{money:int, tokens:int, crate_key:?string}}
     *   claimed=false when today was already claimed (streak/reward then
     *   describe the current day, nothing is granted twice).
     */
    public function claimDaily(Player $player) : array{
        $uuid = $player->getUniqueId()->toString();
        $today = self::today($this->now());
        $state = $this->state($uuid);
        if($state["last_claim"] === $today){
            return [
                "claimed" => false,
                "streak" => $state["streak"],
                "reward" => self::rewardForStreak($state["streak"]),
            ];
        }
        $streak = self::isYesterday($state["last_claim"], $today) ? $state["streak"] + 1 : 1;
        $reward = self::rewardForStreak($streak);
        if($reward["money"] > 0 && is_callable($this->creditMoney)){
            ($this->creditMoney)($uuid, $reward["money"], "daily reward day " . $streak);
        }
        if($reward["tokens"] > 0 && is_callable($this->grantTokens)){
            ($this->grantTokens)($uuid, $reward["tokens"]);
        }
        if($reward["crate_key"] !== null && is_callable($this->giveCrateKey)){
            ($this->giveCrateKey)($player, $reward["crate_key"]);
        }
        $this->players[$uuid] = ["streak" => $streak, "last_claim" => $today];
        $this->save();

        $summary = "§aDaily reward claimed! §7Day §6" . $streak . " §7— §a$" . number_format($reward["money"])
            . ($reward["tokens"] > 0 ? " §7+ §e" . $reward["tokens"] . " Quest Token" . ($reward["tokens"] > 1 ? "s" : "") : "")
            . ($reward["crate_key"] !== null ? " §7+ §d1 Cosmic Key" : "")
            . "§7. " . $this->todayLine($player);
        $player->sendMessage($summary);
        return ["claimed" => true, "streak" => $streak, "reward" => $reward];
    }

    /** True when the player has not claimed today's reward yet. */
    public function canClaim(string $uuid) : bool{
        return $this->state($uuid)["last_claim"] !== self::today($this->now());
    }

    /**
     * Effective current streak: the stored streak when the last claim was
     * today or yesterday, otherwise 0 (a missed day breaks the streak even
     * before the next claim).
     */
    public function streak(string $uuid) : int{
        $state = $this->state($uuid);
        $today = self::today($this->now());
        if($state["last_claim"] === $today || self::isYesterday($state["last_claim"], $today)){
            return $state["streak"];
        }
        return 0;
    }

    /** Last claim date (UTC, Y-m-d), or null when never claimed. */
    public function lastClaimDate(string $uuid) : ?string{
        $last = $this->state($uuid)["last_claim"];
        return $last === "" ? null : $last;
    }

    /** Seconds until the next claim opens (0 when claimable now). */
    public function nextClaimIn(string $uuid, ?int $now = null) : int{
        $now ??= $this->now();
        if($this->state($uuid)["last_claim"] !== self::today($now)){
            return 0;
        }
        return self::secondsUntilNextClaim($now);
    }

    /**
     * Live "reason to log in today" line for an online player: streak
     * status + unclaimed daily quests + KOTH state. Falls back to the
     * streak-only line when the service was built without a plugin
     * (tests / standalone use).
     */
    public function todayLine(Player $player) : string{
        $uuid = $player->getUniqueId()->toString();
        $streak = $this->streak($uuid);
        if($this->plugin === null){
            return self::dailySummaryLine($streak, $this->canClaim($uuid), 0, 0, false, null);
        }
        $rank = $this->plugin->getRanks()->getRank($uuid);
        $rows = $this->plugin->getQuests()->dailyQuests($uuid, $rank);
        $unclaimed = 0;
        foreach($rows as $row){
            if((int)($row["claimed"] ?? 0) === 0){
                ++$unclaimed;
            }
        }
        $campaign = $this->plugin->getFactionCampaign();
        $kothActive = $campaign->isKothActive();
        $kothSecondsLeft = $kothActive ? intdiv(max(0, $campaign->getKothTimeLeftTicks()), 20) : null;
        $nextKothSeconds = null;
        if(!$kothActive){
            $ticks = $campaign->getNextKothTick() - $campaign->getTick();
            if($ticks > 0){
                $nextKothSeconds = intdiv($ticks, 20);
            }
        }
        return self::dailySummaryLine($streak, $this->canClaim($uuid), $unclaimed, count($rows), $kothActive, $kothSecondsLeft, $nextKothSeconds);
    }

    /** @return array{streak:int, last_claim:string} */
    private function state(string $uuid) : array{
        return $this->players[$uuid] ?? ["streak" => 0, "last_claim" => ""];
    }

    private function now() : int{
        return is_callable($this->now) ? (int)($this->now)() : time();
    }

    private function load() : void{
        if(!is_file($this->dataPath)){
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->dataPath), true);
        if(!is_array($decoded) || !is_array($decoded["players"] ?? null)){
            return;
        }
        foreach($decoded["players"] as $uuid => $row){
            if(!is_string($uuid) || !is_array($row)){
                continue;
            }
            $this->players[$uuid] = [
                "streak" => max(0, (int)($row["streak"] ?? 0)),
                "last_claim" => (string)($row["last_claim"] ?? ""),
            ];
        }
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "players" => $this->players], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        JsonFileStore::write($this->dataPath, $json);
    }
}
