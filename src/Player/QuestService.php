<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;

/**
 * Daily quests + Quest Tokens.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Quests_%26_Challenges, read 2026-12-11):
 * - Quests are player-specific tasks that earn Quest Tokens, refreshed
 *   every 24 hours; the number of available quests depends on rank
 *   (Trainee 1 ... Interstellar 8 — see RankService::questsPerRank()).
 * - /quests opens the quest interface; claiming tokens is a "Claim Reward"
 *   click on a completed quest.
 * - Quest Tokens are exchanged at the Quest Master at /spawn (or via
 *   /quest shop). Interstellar players also get the Black Market Quest
 *   Master at /warp interstellar, whose Mystery item rerolls hourly; every
 *   Saturday the Quest Master is replaced by the Mystery Merchant.
 * - The quest table below copies the wiki quest names, descriptions and
 *   token rewards for quests this plugin can actually observe. Two wiki
 *   quests stay unwired (see UNAVAILABLE_WIKI_QUESTS): voting needs an
 *   external vote-site integration, and the jackpot needs a jackpot system.
 * - Daily Challenges (global PvP tasks, 5/day, top 3 rewarded) are a
 *   separate wiki system implemented in DailyChallengeService.
 *
 * Quest Tokens are a quest-only balance stored in the database (not a
 * second economy: they buy quest-shop items only and never convert to the
 * wallet except through the fixed-price shop entries below).
 */
final class QuestService{

    /** Event names recorded via recordEvent(). */
    public const EVENT_KILL = "kill";         // enemy faction player killed
    public const EVENT_TINKER = "tinker";     // item tinkered (/tinkerer)
    public const EVENT_ALCHEMIST = "alchemist"; // alchemist combine/dust trade
    public const EVENT_OUTPOST = "outpost";   // outpost captured
    public const EVENT_KIT_CLAIM = "kit_claim"; // any /kit claimed
    public const EVENT_COINFLIP_WIN = "coinflip_win"; // coinflip match won
    public const EVENT_COINFLIP_WIN_MONEY = "coinflip_win_money"; // $ won in coinflips
    public const EVENT_COINFLIP_LOSE_MONEY = "coinflip_lose_money"; // $ lost in coinflips
    public const EVENT_XP_EARNED = "xp_earned"; // vanilla XP gained (batched)
    public const EVENT_ENVOY_LOOT = "envoy_loot"; // envoy chest looted
    public const EVENT_ENVOY_SUMMON = "envoy_summon"; // envoy summoned via Quest Master
    public const EVENT_CRATE_COSMIC = "crate_cosmic"; // Cosmic Crate opened
    public const EVENT_MYSTERY_SPAWNER = "mystery_spawner"; // Mystery Mob Spawner bought
    public const EVENT_NAMETAG = "nametag";   // Item Nametag used on an entity
    public const EVENT_RANDOMIZATION = "randomization"; // Randomization Scroll used
    public const EVENT_WHITE_SCROLL_BREAK = "white_scroll_break"; // White Scroll consumed saving an item
    public const EVENT_BOSS_TOP_YIJKI = "boss_top_yijki"; // top damage on Yijki World Destroyer
    public const EVENT_BOSS_TOP_BROOD = "boss_top_brood"; // top damage on Brood Mother
    public const EVENT_BOOSTER_XP = "booster_xp"; // XP Booster used
    public const EVENT_BOOSTER_MCMMO = "booster_mcmmo"; // mcMMO Booster used

    /**
     * Assignable daily quests. Each entry: event observed, target amount,
     * token reward. Wiki entries keep the wiki name/description/reward;
     * PLUGIN DEFAULT entries are flagged — the wiki has no quest for these
     * observable events, so they fill the daily pool.
     *
     * @var array<string, array{event:string, target:int, tokens:int, description:string, wiki:bool}>
     */
    public const CATALOG = [
        "first_blood" => ["event" => self::EVENT_KILL, "target" => 1, "tokens" => 1, "description" => "Kill 1 enemy faction player", "wiki" => false],
        "slaughter_house_1" => ["event" => self::EVENT_KILL, "target" => 5, "tokens" => 1, "description" => "Kill 5 enemy faction players", "wiki" => true],
        "slaughter_house_2" => ["event" => self::EVENT_KILL, "target" => 10, "tokens" => 2, "description" => "Kill 10 enemy faction players", "wiki" => true],
        "slaughter_house_3" => ["event" => self::EVENT_KILL, "target" => 25, "tokens" => 3, "description" => "Kill 25 enemy faction players", "wiki" => true],
        "novice_tinkerer" => ["event" => self::EVENT_TINKER, "target" => 50, "tokens" => 1, "description" => "Tinker 50 items", "wiki" => true],
        "master_tinkerer" => ["event" => self::EVENT_TINKER, "target" => 250, "tokens" => 3, "description" => "Tinker 250 items", "wiki" => true],
        "outpost_capturer" => ["event" => self::EVENT_OUTPOST, "target" => 1, "tokens" => 1, "description" => "Capture an Outpost", "wiki" => true],
        "kit_collector" => ["event" => self::EVENT_KIT_CLAIM, "target" => 1, "tokens" => 1, "description" => "Claim any kit", "wiki" => false],
        // Wiki coinflip quests — real since CoinFlipService (/coinflip) exists.
        "coin_flip_scammer_1" => ["event" => self::EVENT_COINFLIP_WIN_MONEY, "target" => 50000, "tokens" => 1, "description" => "Win $50,000 from Coin Flip matches", "wiki" => true],
        "coin_flip_scammer_2" => ["event" => self::EVENT_COINFLIP_WIN_MONEY, "target" => 150000, "tokens" => 2, "description" => "Win $150,000 from Coin Flip matches", "wiki" => true],
        "coin_flip_scammer_3" => ["event" => self::EVENT_COINFLIP_WIN_MONEY, "target" => 300000, "tokens" => 3, "description" => "Win $300,000 from Coin Flip matches", "wiki" => true],
        "coin_flip_scams_1" => ["event" => self::EVENT_COINFLIP_LOSE_MONEY, "target" => 50000, "tokens" => 1, "description" => "Lose $50,000 from Coin Flip matches", "wiki" => true],
        "coin_flip_scams_2" => ["event" => self::EVENT_COINFLIP_LOSE_MONEY, "target" => 200000, "tokens" => 2, "description" => "Lose $200,000 from Coin Flip matches", "wiki" => true],
        "coin_flip_scams_3" => ["event" => self::EVENT_COINFLIP_LOSE_MONEY, "target" => 350000, "tokens" => 3, "description" => "Lose $350,000 from Coin Flip matches", "wiki" => true],
        "coin_flips_1" => ["event" => self::EVENT_COINFLIP_WIN, "target" => 5, "tokens" => 1, "description" => "Win 5 Coin Flip matches", "wiki" => true],
        "coin_flips_2" => ["event" => self::EVENT_COINFLIP_WIN, "target" => 10, "tokens" => 2, "description" => "Win 10 Coin Flip matches", "wiki" => true],
        "coin_flips_3" => ["event" => self::EVENT_COINFLIP_WIN, "target" => 15, "tokens" => 3, "description" => "Win 15 Coin Flip matches", "wiki" => true],
        // Wiki "AFK" quests — every vanilla XP gain counts ("from grinding"
        // is not distinguishable from other XP, so all XP gains are the
        // closest observable; see addPendingXp()).
        "might_be_afk" => ["event" => self::EVENT_XP_EARNED, "target" => 250000, "tokens" => 2, "description" => "Earn a total of 250,000 EXP from grinding", "wiki" => true],
        "definitely_afk" => ["event" => self::EVENT_XP_EARNED, "target" => 500000, "tokens" => 3, "description" => "Earn a total of 500,000 EXP from grinding", "wiki" => true],
        // Wiki envoy quests — any envoy chest (warzone / End / LMS) counts.
        "envoy_looter_1" => ["event" => self::EVENT_ENVOY_LOOT, "target" => 15, "tokens" => 1, "description" => "Loot 15 Envoy Chests in a Day", "wiki" => true],
        "envoy_looter_2" => ["event" => self::EVENT_ENVOY_LOOT, "target" => 30, "tokens" => 2, "description" => "Loot 30 Envoy Chests in a Day", "wiki" => true],
        "envoy_looter_3" => ["event" => self::EVENT_ENVOY_LOOT, "target" => 50, "tokens" => 3, "description" => "Loot 50 Envoy Chests in a Day", "wiki" => true],
        "envoy_summoner_1" => ["event" => self::EVENT_ENVOY_SUMMON, "target" => 1, "tokens" => 1, "description" => "Summon 1 envoy", "wiki" => true],
        "envoy_summoner_2" => ["event" => self::EVENT_ENVOY_SUMMON, "target" => 2, "tokens" => 2, "description" => "Summon 2 envoys", "wiki" => true],
        "journeyman_alchemist" => ["event" => self::EVENT_ALCHEMIST, "target" => 50, "tokens" => 2, "description" => "Make 50 trades with the Alchemist", "wiki" => true],
        // Wiki "Legendary Looter" — there is no "Legendary Chest" item in
        // this plugin; the Cosmic Crate is the top crate tier, so opening
        // one is the closest real equivalent.
        "legendary_looter" => ["event" => self::EVENT_CRATE_COSMIC, "target" => 5, "tokens" => 3, "description" => "Open 5 Cosmic Crates (closest to Legendary Chests)", "wiki" => true],
        "mob_examiner_1" => ["event" => self::EVENT_MYSTERY_SPAWNER, "target" => 1, "tokens" => 1, "description" => "Open 1 Mystery Mob Spawner", "wiki" => true],
        "mob_examiner_2" => ["event" => self::EVENT_MYSTERY_SPAWNER, "target" => 3, "tokens" => 2, "description" => "Open 3 Mystery Mob Spawners", "wiki" => true],
        "nametag_customization" => ["event" => self::EVENT_NAMETAG, "target" => 1, "tokens" => 1, "description" => "Use an Item Nametag", "wiki" => true],
        "randomization_2" => ["event" => self::EVENT_RANDOMIZATION, "target" => 10, "tokens" => 2, "description" => "Use 10 Randomization Scrolls", "wiki" => true],
        "randomization_3" => ["event" => self::EVENT_RANDOMIZATION, "target" => 20, "tokens" => 3, "description" => "Use 20 Randomization Scrolls", "wiki" => true],
        "saver_of_worlds" => ["event" => self::EVENT_BOSS_TOP_YIJKI, "target" => 1, "tokens" => 3, "description" => "Get top damage on a Yijki World Destroyer", "wiki" => true],
        "saving_grace" => ["event" => self::EVENT_WHITE_SCROLL_BREAK, "target" => 3, "tokens" => 3, "description" => "Break 3 Whitescrolls", "wiki" => true],
        "spider_slayer" => ["event" => self::EVENT_BOSS_TOP_BROOD, "target" => 1, "tokens" => 1, "description" => "Get top damage on a Brood Mother", "wiki" => true],
        "xp_booster_1" => ["event" => self::EVENT_BOOSTER_XP, "target" => 1, "tokens" => 1, "description" => "Successfully use 1 XP Booster", "wiki" => true],
        "xp_booster_2" => ["event" => self::EVENT_BOOSTER_XP, "target" => 2, "tokens" => 2, "description" => "Successfully use 2 XP Boosters", "wiki" => true],
        "xp_booster_3" => ["event" => self::EVENT_BOOSTER_XP, "target" => 3, "tokens" => 3, "description" => "Successfully use 3 XP Boosters", "wiki" => true],
        "mcmmo_booster_1" => ["event" => self::EVENT_BOOSTER_MCMMO, "target" => 1, "tokens" => 1, "description" => "Successfully use 1 mcMMO Booster", "wiki" => true],
        "mcmmo_booster_2" => ["event" => self::EVENT_BOOSTER_MCMMO, "target" => 2, "tokens" => 2, "description" => "Successfully use 2 mcMMO Boosters", "wiki" => true],
        "mcmmo_booster_3" => ["event" => self::EVENT_BOOSTER_MCMMO, "target" => 3, "tokens" => 3, "description" => "Successfully use 3 mcMMO Boosters", "wiki" => true],
    ];

    /** Wiki quest names with no observable event in this plugin (not assignable). */
    public const UNAVAILABLE_WIKI_QUESTS = [
        // "Vote For The Server" needs an external vote-site integration to
        // verify a vote — an unverified reward would be fake, so it stays
        // unwired until a vote API exists.
        "Vote For The Server",
        // "Risk-Taker III" needs a jackpot system (ticket sales + a draw);
        // no jackpot exists in this plugin and it is out of scope for the
        // challenges/heroes area.
        "Risk-Taker III",
    ];

    /**
     * Quest Token shop (the Quest Master, /quest shop). Prices and stock are
     * PLUGIN DEFAULTS — the wiki says tokens buy "all kinds of loot and
     * Utility Items" but does not publish a price list. Kit gems unlock kits
     * (see KitService); the M-Kit gem additionally needs two tier-3 G-Kits,
     * which are consumed (wiki: "Upon redeeming a M-Kit gem, access to the
     * required G-Kits is lost").
     *
     * @var array<string, array{tokens:int, description:string}>
     */
    public const SHOP = [
        "golden_apples" => ["tokens" => 1, "description" => "16x Golden Apple"],
        "xp_bottles" => ["tokens" => 2, "description" => "16x Experience Bottle"],
        "tnt" => ["tokens" => 2, "description" => "64x TNT"],
        "gkit_gem" => ["tokens" => 3, "description" => "G-Kit Gem — unlocks a random locked G-Kit"],
        "vkit_gem" => ["tokens" => 3, "description" => "V-Kit Gem — unlocks a random locked V-Kit"],
        "cash_25k" => ["tokens" => 5, "description" => "$25,000 wallet cash"],
        "ckit_warlord" => ["tokens" => 8, "description" => "Custom Kit Unlock — Warlord C-Kit"],
        "ckit_mutant" => ["tokens" => 8, "description" => "Custom Kit Unlock — Mutant C-Kit"],
        "mkit_gem" => ["tokens" => 10, "description" => "M-Kit Gem — unlocks a random M-Kit (consumes 2 tier-3 G-Kits)"],
        "envoy_summon" => ["tokens" => 5, "description" => "Summon a Warzone Envoy drop now"],
        "fallen_hero_mystery" => ["tokens" => 3, "description" => "Mystery Fallen Hero — spawn a random G-Kit mini-boss in the Warzone"],
        "xp_booster" => ["tokens" => 2, "description" => "XP Booster — double XP gains for 30 minutes"],
        "mcmmo_booster" => ["tokens" => 2, "description" => "mcMMO Booster — +500 faction progression XP (no mcMMO system exists; faction XP is the closest progression XP)"],
    ];

    public function __construct(private Database $database){}

    /**
     * Damage dealt to the currently active warzone boss, per player.
     * In-memory only: a boss fight lasts minutes, and the ledger is only
     * needed to resolve "top damage" when the boss dies (Saver of Worlds /
     * Spider Slayer). Cleared on boss death via clearBossDamage().
     *
     * @var array<string, array<string, float>> boss name => uuid => damage
     */
    private array $bossDamage = [];

    /** XP gains not yet flushed to quest progress, per player. */
    private array $pendingXp = [];

    /**
     * XP gains arrive in tiny bursts (every XP orb), and recordEvent() does
     * several database writes per call, so gains are batched: nothing is
     * written until $threshold XP has accumulated for the player. Returns
     * the amount flushed (0 when still below threshold).
     */
    public const XP_FLUSH_THRESHOLD = 500;

    /** Record damage dealt to a warzone boss by one player. */
    public function recordBossDamage(string $bossName, string $uuid, float $damage) : void{
        if($damage <= 0){
            return;
        }
        $this->bossDamage[$bossName][$uuid] = ($this->bossDamage[$bossName][$uuid] ?? 0.0) + $damage;
    }

    /** UUID of the player who dealt the most damage to $bossName, or null. Pure. */
    public function topBossDamager(string $bossName) : ?string{
        $ledger = $this->bossDamage[$bossName] ?? [];
        if($ledger === []){
            return null;
        }
        $topUuid = null;
        $topDamage = -1.0;
        foreach($ledger as $uuid => $damage){
            if($damage > $topDamage){
                $topDamage = $damage;
                $topUuid = $uuid;
            }
        }
        return $topUuid;
    }

    /** Drop a boss's damage ledger (called when the boss dies). */
    public function clearBossDamage(string $bossName) : void{
        unset($this->bossDamage[$bossName]);
    }

    /**
     * Queue $amount of earned XP for a player; flushes to quest progress
     * once the batch threshold is reached. Returns the amount flushed.
     */
    public function addPendingXp(string $uuid, int $amount) : int{
        if($amount <= 0){
            return 0;
        }
        $this->pendingXp[$uuid] = ($this->pendingXp[$uuid] ?? 0) + $amount;
        if($this->pendingXp[$uuid] < self::XP_FLUSH_THRESHOLD){
            return 0;
        }
        return $this->flushPendingXp($uuid);
    }

    /** Flush a player's queued XP gains to quest progress. Returns the amount flushed. */
    public function flushPendingXp(string $uuid) : int{
        $amount = $this->pendingXp[$uuid] ?? 0;
        if($amount <= 0){
            return 0;
        }
        unset($this->pendingXp[$uuid]);
        $this->recordEvent($uuid, self::EVENT_XP_EARNED, $amount);
        return $amount;
    }

    /**
     * Deterministic daily assignment: $count quests picked from the catalog
     * by a rotating offset seeded on uuid+day, so the same player sees the
     * same quests all day and different players see different sets. Pure.
     *
     * @return list<string> quest ids
     */
    public static function assignForDay(string $uuid, string $day, int $count) : array{
        $ids = array_keys(self::CATALOG);
        $total = count($ids);
        if($count <= 0 || $total === 0){
            return [];
        }
        $count = min($count, $total);
        $offset = (int)(crc32($uuid . "|" . $day) % $total);
        $picked = [];
        for($i = 0; $i < $count; ++$i){
            $picked[] = $ids[($offset + $i) % $total];
        }
        return $picked;
    }

    /** Today's date key (UTC, matching the wiki's 24-hour refresh). */
    public static function today() : string{
        return gmdate("Y-m-d");
    }

    /**
     * Apply $amount of $event to a set of quest states (quest id =>
     * progress), capping at each quest's target. Pure.
     *
     * @param array<string, int> $progress quest id => current progress
     * @return array{progress:array<string, int>, completed:list<string>} newly completed quest ids
     */
    public static function applyProgress(array $progress, string $event, int $amount) : array{
        $completed = [];
        foreach($progress as $questId => $current){
            $definition = self::CATALOG[$questId] ?? null;
            if($definition === null || $definition["event"] !== $event){
                continue;
            }
            if($current >= $definition["target"]){
                continue;
            }
            $next = min($definition["target"], $current + max(0, $amount));
            $progress[$questId] = $next;
            if($next >= $definition["target"]){
                $completed[] = $questId;
            }
        }
        return ["progress" => $progress, "completed" => $completed];
    }

    /** Ensure today's quests exist for the player and return their states. */
    public function dailyQuests(string $uuid, string $rank) : array{
        $day = self::today();
        $rows = $this->database->getDailyQuests($uuid, $day);
        if($rows === []){
            $assigned = self::assignForDay($uuid, $day, RankService::questsPerRank($rank));
            foreach($assigned as $questId){
                $this->database->saveDailyQuest($uuid, $questId, $day, 0, 0);
            }
            $rows = $this->database->getDailyQuests($uuid, $day);
        }
        return $rows;
    }

    /**
     * Record an observable event for a player: advances today's quests and
     * the current rank quest. Returns completed daily quest ids and whether
     * the rank quest is now complete.
     *
     * @return array{quests:list<string>, rank_quest_complete:bool}
     */
    public function recordEvent(string $uuid, string $event, int $amount = 1) : array{
        $rank = $this->database->getPlayerRank($uuid)["rank"];
        $rows = $this->dailyQuests($uuid, $rank);
        $progress = [];
        foreach($rows as $row){
            $progress[$row["quest_id"]] = (int)$row["progress"];
        }
        $applied = self::applyProgress($progress, $event, $amount);
        $day = self::today();
        foreach($applied["progress"] as $questId => $value){
            $claimed = 0;
            foreach($rows as $row){
                if($row["quest_id"] === $questId){
                    $claimed = (int)$row["claimed"];
                }
            }
            $this->database->saveDailyQuest($uuid, $questId, $day, $value, $claimed);
        }

        $rankProgress = json_decode($this->database->getPlayerRank($uuid)["rank_quest_json"], true);
        if(!is_array($rankProgress)){
            $rankProgress = [];
        }
        $rankProgress[$event] = (int)($rankProgress[$event] ?? 0) + max(0, $amount);
        $this->database->setRankQuestProgress($uuid, json_encode($rankProgress));
        return [
            "quests" => $applied["completed"],
            "rank_quest_complete" => RankService::rankQuestComplete($rank, $rankProgress),
        ];
    }

    /**
     * Claim a completed quest's tokens. Returns the player's NEW token
     * balance (QuestCommand diffs it against the pre-claim balance), or 0
     * when the quest is not claimable today.
     */
    public function claimQuest(string $uuid, string $questId) : int{
        $day = self::today();
        $rows = $this->database->getDailyQuests($uuid, $day);
        foreach($rows as $row){
            if($row["quest_id"] !== $questId){
                continue;
            }
            $definition = self::CATALOG[$questId] ?? null;
            if($definition === null || (int)$row["claimed"] === 1 || (int)$row["progress"] < $definition["target"]){
                return 0;
            }
            $this->database->saveDailyQuest($uuid, $questId, $day, (int)$row["progress"], 1);
            return $this->database->addQuestTokens($uuid, $definition["tokens"]);
        }
        return 0;
    }

    public function tokens(string $uuid) : int{
        return $this->database->getQuestTokens($uuid);
    }

    /** Spend tokens; returns false when the balance is too low. */
    public function spendTokens(string $uuid, int $amount) : bool{
        if($amount <= 0 || $this->tokens($uuid) < $amount){
            return false;
        }
        $this->database->addQuestTokens($uuid, -$amount);
        return true;
    }

    /** Human-readable quest id (slaughter_house_1 -> "Slaughter House I"). */
    public static function displayName(string $questId) : string{
        $name = str_replace("_", " ", $questId);
        $name = str_replace([" 1", " 2", " 3"], [" I", " II", " III"], $name);
        return ucwords($name);
    }
}
