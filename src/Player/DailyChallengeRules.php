<?php

declare(strict_types=1);

namespace Network\Core\Player;

/**
 * Daily Challenges — pure rules (wiki: wiki.cosmicpe.me/wiki/Quests_%26_Challenges,
 * read 2026-12-11). No PocketMine dependency, so this class is unit-testable.
 *
 * Wiki facts:
 * - Challenges are global PvP styled tasks. 5 challenges are generated every
 *   24 hours, and the top 3 players per challenge earn special rewards.
 * - Rewards: 1st — 1x Godly Item, 8x Legendary Items, 70,000 XP, Stellar
 *   Stone (3 days), 40+ Faction Points (3-day expiry). 2nd — 6x Legendary
 *   Items, 30,000 XP, Stellar Pebble (3), 20+ Faction Points. 3rd — 3x
 *   Legendary Items, 15,000 XP, Stellar Pebble (1), 8+ Faction Points.
 *   Faction Points scale as the map ages (map age is not tracked here, so
 *   the base wiki amounts are paid).
 * - "Some challenges require unlocking specific Milestones before they
 *   become active" — the wiki does not say which, so only the /end
 *   challenges are gated on the `warp_end` milestone (the End itself is
 *   milestone-gated); every other challenge is always active.
 *
 * This plugin's equivalents (the wiki items that do not exist here):
 * - Godly Item -> 1x Godly enchantment-book voucher (CosmicEnchantItemCodec).
 * - Legendary Items -> Legendary enchantment-book vouchers.
 * - Stellar Stone / Stellar Pebble -> real stone items (StellarWellService)
 *   for the Stellar /well (chunk 2), plus the crate key as before: 1st gets
 *   1 Stellar Stone + 1 Cosmic Key + $25,000, 2nd gets 3 Stellar Pebbles +
 *   1 Space Key + $15,000, 3rd gets 1 Stellar Pebble + 1 Space Key + $7,500.
 * - The /well challenge is active from chunk 2 (the Stellar /well now
 *   exists — StellarWellService — gated by the day-7 stellar_well
 *   milestone). The /bah challenges were inactive for the same reason
 *   until the Black Market Auction House was built (audit 2026-12-11);
 *   they are now active and scored when a /bah auction settles with a
 *   winner.
 */
final class DailyChallengeRules{

    public const CHALLENGES_PER_DAY = 5;

    public const BOSSES_KILLED = "bosses_killed";
    public const COINFLIPS_WON = "coinflips_won";
    public const ENCHANT_BOOKS_OPENED = "enchant_books_opened";
    public const END_ENVOYS_BROKEN = "end_envoys_broken";
    public const END_MONSTERS_KILLED = "end_monsters_killed";
    public const ENVOYS_BROKEN = "envoys_broken";
    public const BAH_ITEMS_BOUGHT = "bah_items_bought";
    public const BAH_MONEY_SPENT = "bah_money_spent";
    public const LMS_ENVOYS_BROKEN = "lms_envoys_broken";
    public const KNOCKED_IN_END = "knocked_in_end";
    public const QUESTS_COMPLETED = "quests_completed";
    public const WELL_STONES_TOSSED = "well_stones_tossed";
    public const LMS_TIME = "lms_time";
    public const END_TIME = "end_time";
    public const WARZONE_TIME = "warzone_time";
    public const TITAN_ATTRIBUTES_LEVELLED = "titan_attributes_levelled";
    public const PLAYER_HEADS_COLLECTED = "player_heads_collected";
    public const UNIQUE_PLAYER_KILLS = "unique_player_kills";
    public const XP_SPENT_ENCHANTER = "xp_spent_enchanter";

    /**
     * All 19 wiki challenges: name, description, whether the score counts
     * distinct members (a set) instead of a plain total, and whether the
     * challenge can actually be observed in this plugin.
     *
     * @var array<string, array{name:string, description:string, set:bool, active:bool, milestone:string|null}>
     */
    public const CATALOG = [
        self::BOSSES_KILLED => ["name" => "Most Bosses Killed", "description" => "Land in the top 5 when defeating a boss.", "set" => false, "active" => true, "milestone" => null],
        self::COINFLIPS_WON => ["name" => "Most Coinflips Won", "description" => "Win as many /coinflip matches as possible!", "set" => false, "active" => true, "milestone" => null],
        self::ENCHANT_BOOKS_OPENED => ["name" => "Most Enchant Books Opened", "description" => "Open as many custom enchantment books as you can.", "set" => false, "active" => true, "milestone" => null],
        self::END_ENVOYS_BROKEN => ["name" => "Most /end Envoys Broken", "description" => "Open /end envoys - use left-click or long-hold to break the chests.", "set" => false, "active" => true, "milestone" => "warp_end"],
        self::END_MONSTERS_KILLED => ["name" => "Most End Monsters Killed", "description" => "Kill end monsters in the /end dimension.", "set" => false, "active" => true, "milestone" => "warp_end"],
        self::ENVOYS_BROKEN => ["name" => "Most Envoys Broken", "description" => "Open envoys - use left-click or long-hold to break the chests.", "set" => false, "active" => true, "milestone" => null],
        self::BAH_ITEMS_BOUGHT => ["name" => "Most Items Bought on /bah", "description" => "Buy as many items from /bah as possible!", "set" => false, "active" => true, "milestone" => null],
        self::BAH_MONEY_SPENT => ["name" => "Most Money Spent on /bah", "description" => "Spend as much money on /bah as possible to win the bid!", "set" => false, "active" => true, "milestone" => null],
        self::LMS_ENVOYS_BROKEN => ["name" => "Most /lms Envoys Broken", "description" => "Open /lms envoys - use left-click or long-hold to break the chests.", "set" => false, "active" => true, "milestone" => null],
        self::KNOCKED_IN_END => ["name" => "Most Players Knocked in /end", "description" => "Knock off as many different players into the void in /end as possible!", "set" => true, "active" => true, "milestone" => "warp_end"],
        self::QUESTS_COMPLETED => ["name" => "Most Quests Completed", "description" => "Complete as many daily player quests (see /quests) as possible!", "set" => false, "active" => true, "milestone" => null],
        self::WELL_STONES_TOSSED => ["name" => "Most Stones Tossed in Stellar /well", "description" => "Toss as many stones in the /well as possible!", "set" => false, "active" => true, "milestone" => "stellar_well"],
        self::LMS_TIME => ["name" => "Most Time Spent as LMS", "description" => "Stand in the LMS as the first man standing for as long as possible.", "set" => false, "active" => true, "milestone" => null],
        self::END_TIME => ["name" => "Most Time Spent in End", "description" => "Stand in PvP-enabled regions of /end for as long as possible!", "set" => false, "active" => true, "milestone" => "warp_end"],
        self::WARZONE_TIME => ["name" => "Most Time Spent in Warzone", "description" => "Stand in the Warzone for as long as possible!", "set" => false, "active" => true, "milestone" => null],
        self::TITAN_ATTRIBUTES_LEVELLED => ["name" => "Most Titan Attributes Levelled", "description" => "Level-up as many Titan Attributes as possible!", "set" => false, "active" => true, "milestone" => null],
        self::PLAYER_HEADS_COLLECTED => ["name" => "Most Player Heads Collected", "description" => "Collect player heads by killing players with Headless enchantment or the likes.", "set" => false, "active" => true, "milestone" => null],
        self::UNIQUE_PLAYER_KILLS => ["name" => "Most Unique Player Kills", "description" => "Kill as many different players as possible!", "set" => true, "active" => true, "milestone" => null],
        self::XP_SPENT_ENCHANTER => ["name" => "Most XP Spent at Enchanter", "description" => "Spend as much XP at /enchanter as possible!", "set" => false, "active" => true, "milestone" => null],
    ];

    /** @return list<string> active (observable) challenge ids. */
    public static function activeIds() : array{
        $ids = [];
        foreach(self::CATALOG as $id => $definition){
            if($definition["active"]){
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Today's 5 challenges: a deterministic rotation seeded on the date, so
     * every player sees the same 5 all day. Challenges whose milestone is
     * not unlocked are skipped (and the next in rotation takes their place).
     * Pure.
     *
     * @param list<string> $unlockedMilestones milestone ids already unlocked
     * @return list<string> challenge ids
     */
    public static function challengesForDay(string $day, array $unlockedMilestones = []) : array{
        $pool = [];
        foreach(self::activeIds() as $id){
            $milestone = self::CATALOG[$id]["milestone"];
            if($milestone !== null && !in_array($milestone, $unlockedMilestones, true)){
                continue;
            }
            $pool[] = $id;
        }
        $total = count($pool);
        if($total === 0){
            return [];
        }
        // Deterministic shuffle: sort by a per-day hash of the id.
        usort($pool, static fn(string $a, string $b) : int => strcmp(hash("crc32b", $day . "|" . $a), hash("crc32b", $day . "|" . $b)));
        return array_slice($pool, 0, min(self::CHALLENGES_PER_DAY, $total));
    }

    /** True when $challengeId is one of today's challenges. Pure. */
    public static function isActiveToday(string $challengeId, string $day, array $unlockedMilestones = []) : bool{
        return in_array($challengeId, self::challengesForDay($day, $unlockedMilestones), true);
    }

    /**
     * Top-3 rewards per challenge. Wiki XP and faction points are exact;
     * money, crate keys and vouchers are this plugin's equivalents for the
     * wiki's Godly/Legendary Items and Stellar Stone/Pebble (see class doc).
     *
     * @return array<int, array{xp:int, faction_points:int, money:int, godly_vouchers:int, legendary_vouchers:int, crate_key:string|null}>
     */
    public const REWARDS = [
        // Wiki: 1st gets a Stellar Stone, 2nd gets 3 Stellar Pebbles, 3rd
        // gets 1 Stellar Pebble (Quests & Challenges page). The crate key
        // was the pre-/well substitute and is kept alongside the stone.
        1 => ["xp" => 70000, "faction_points" => 40, "money" => 25000, "godly_vouchers" => 1, "legendary_vouchers" => 8, "crate_key" => "cosmic", "stones" => ["stone" => 1]],
        2 => ["xp" => 30000, "faction_points" => 20, "money" => 15000, "godly_vouchers" => 0, "legendary_vouchers" => 6, "crate_key" => "space", "stones" => ["pebble" => 3]],
        3 => ["xp" => 15000, "faction_points" => 8, "money" => 7500, "godly_vouchers" => 0, "legendary_vouchers" => 3, "crate_key" => "space", "stones" => ["pebble" => 1]],
    ];

    /** Reward entry for a place (1-3), or null. Pure. */
    public static function rewardForPlace(int $place) : ?array{
        return self::REWARDS[$place] ?? null;
    }

    /**
     * Top 3 of a leaderboard, best score first. Pure. Ties break by uuid
     * (same order as the database query, so service and rules agree).
     *
     * @param list<array{uuid:string, name:string, score:int}> $rows
     * @return list<array{uuid:string, name:string, score:int}>
     */
    public static function topThree(array $rows) : array{
        usort($rows, static fn(array $a, array $b) : int => $b["score"] <=> $a["score"] ?: strcmp($a["uuid"], $b["uuid"]));
        return array_slice($rows, 0, 3);
    }

    /** Human-readable score (seconds render as minutes for time challenges). Pure. */
    public static function displayScore(string $challengeId, int $score) : string{
        if(in_array($challengeId, [self::LMS_TIME, self::END_TIME, self::WARZONE_TIME], true)){
            $minutes = intdiv($score, 60);
            $seconds = $score % 60;
            return $minutes . "m " . $seconds . "s";
        }
        return number_format($score);
    }
}
