<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;

/**
 * CosmicPE player ranks + /reclaim.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Player_ranks, read 2026-12-11):
 * - 8 ranks, hierarchical: Trainee (default), Tier 1-5, Heroic (Tier 5+),
 *   Interstellar. Once unlocked a rank is permanently tied to the account.
 * - Ranks 1-5 come with items obtainable via /reclaim once every season or
 *   after unlocking the rank. Heroic and Interstellar reclaim the Tier 5
 *   bundle. Only Tier 2, Tier 4 and Tier 5 are obtainable from the webstore
 *   (still obtainable in-game).
 * - Reclaim rewards per tier, quests-per-rank counts, and the /pv, /ah,
 *   /filter, /home and /emote limits below are copied from that page.
 * - Rank quests exist since the 2020 rewrite, but the wiki does not list
 *   their requirements, so the rank-quest objectives in rankQuest() are
 *   PLUGIN DEFAULTS (flagged below), not wiki values.
 * - "Season" on CosmicPE is a server-wide reset cycle; this plugin has no
 *   season system, so the current season is the plugin-default constant
 *   CURRENT_SEASON below. Bumping it re-enables /reclaim for everyone.
 */
final class RankService{

    public const CURRENT_SEASON = "season-1"; // PLUGIN DEFAULT: no season system exists yet.

    public const TRAINEE = "trainee";
    public const TIER_1 = "tier1";
    public const TIER_2 = "tier2";
    public const TIER_3 = "tier3";
    public const TIER_4 = "tier4";
    public const TIER_5 = "tier5";
    public const HEROIC = "heroic";
    public const INTERSTELLAR = "interstellar";

    /** Rank id => tier number (Trainee 0 .. Interstellar 7). Wiki: "tiered 1-5, or 0-7". */
    public const TIERS = [
        self::TRAINEE => 0,
        self::TIER_1 => 1,
        self::TIER_2 => 2,
        self::TIER_3 => 3,
        self::TIER_4 => 4,
        self::TIER_5 => 5,
        self::HEROIC => 6,
        self::INTERSTELLAR => 7,
    ];

    /** Rank id => display name. */
    public const NAMES = [
        self::TRAINEE => "Trainee",
        self::TIER_1 => "Tier 1",
        self::TIER_2 => "Tier 2",
        self::TIER_3 => "Tier 3",
        self::TIER_4 => "Tier 4",
        self::TIER_5 => "Tier 5",
        self::HEROIC => "Heroic",
        self::INTERSTELLAR => "Interstellar",
    ];

    /**
     * Daily quests per rank (wiki, Quests & Challenges page):
     * Trainee 1, Tier 1 -> 2, ... Tier 5 -> 6, Heroic -> 7, Interstellar -> 8.
     */
    public static function questsPerRank(string $rank) : int{
        return match($rank){
            self::TRAINEE => 1,
            self::TIER_1 => 2,
            self::TIER_2 => 3,
            self::TIER_3 => 4,
            self::TIER_4 => 5,
            self::TIER_5 => 6,
            self::HEROIC => 7,
            self::INTERSTELLAR => 8,
            default => 1,
        };
    }

    public static function tier(string $rank) : int{
        return self::TIERS[$rank] ?? 0;
    }

    public static function displayName(string $rank) : string{
        return self::NAMES[$rank] ?? "Trainee";
    }

    /** Next rank after $rank, or null for Interstellar. */
    public static function nextRank(string $rank) : ?string{
        $order = array_keys(self::TIERS);
        $index = array_search($rank, $order, true);
        if($index === false || $index + 1 >= count($order)){
            return null;
        }
        return $order[$index + 1];
    }

    /**
     * /reclaim bundle for a rank tier (wiki values). Heroic and Interstellar
     * reclaim the Tier 5 bundle (wiki: "This rank features /reclaim rewards
     * from Tier 5 rank"). Keys: mcmmo_credit (notes), cash (dollars), xp,
     * transmog_scrolls, faction_crystals, nametags.
     *
     * @return array{mcmmo_credit:int, cash:int, xp:int, transmog_scrolls:int, faction_crystals:int, nametags:int}
     */
    public static function reclaimRewards(string $rank) : array{
        return match($rank){
            self::TIER_1 => ["mcmmo_credit" => 50, "cash" => 11250, "xp" => 5000, "transmog_scrolls" => 0, "faction_crystals" => 0, "nametags" => 0],
            self::TIER_2 => ["mcmmo_credit" => 150, "cash" => 30000, "xp" => 10000, "transmog_scrolls" => 0, "faction_crystals" => 0, "nametags" => 0],
            self::TIER_3 => ["mcmmo_credit" => 300, "cash" => 67500, "xp" => 25000, "transmog_scrolls" => 0, "faction_crystals" => 0, "nametags" => 0],
            self::TIER_4 => ["mcmmo_credit" => 500, "cash" => 202500, "xp" => 75000, "transmog_scrolls" => 1, "faction_crystals" => 2, "nametags" => 0],
            self::TIER_5, self::HEROIC, self::INTERSTELLAR => ["mcmmo_credit" => 800, "cash" => 500000, "xp" => 150000, "transmog_scrolls" => 2, "faction_crystals" => 5, "nametags" => 1],
            default => ["mcmmo_credit" => 0, "cash" => 0, "xp" => 0, "transmog_scrolls" => 0, "faction_crystals" => 0, "nametags" => 0],
        };
    }

    /**
     * Rank-up quest for $rank: the objectives a player must finish to unlock
     * the NEXT rank. PLUGIN DEFAULT — the wiki confirms rank quests exist
     * but does not publish their requirements. Objectives use QuestService
     * event names (kill / tinker / outpost). Completing every objective and
     * running /rank claim promotes the player.
     *
     * @return array<string, int> event => required amount, [] when max rank.
     */
    public static function rankQuest(string $rank) : array{
        return match($rank){
            self::TRAINEE => ["kill" => 5],
            self::TIER_1 => ["kill" => 10, "tinker" => 25],
            self::TIER_2 => ["kill" => 25, "outpost" => 1],
            self::TIER_3 => ["kill" => 50, "tinker" => 100],
            self::TIER_4 => ["kill" => 100, "outpost" => 3],
            self::TIER_5 => ["kill" => 150, "tinker" => 250],
            self::HEROIC => ["kill" => 250, "outpost" => 5],
            default => [],
        };
    }

    /** True when every rank-quest objective is met by $progress (event => amount). */
    public static function rankQuestComplete(string $rank, array $progress) : bool{
        $objectives = self::rankQuest($rank);
        if($objectives === []){
            return false;
        }
        foreach($objectives as $event => $required){
            if((int)($progress[$event] ?? 0) < $required){
                return false;
            }
        }
        return true;
    }

    /**
     * Rank perks that gate other commands (wiki). /pv vaults, /ah listings
     * and /ah tax, /filter slots, /homes and /emotes scale with rank.
     * These are data only — commands read them via rankLimits().
     *
     * @return array{pv:int, ah_listings:int, ah_tax:float, filters:int, homes:int, emotes:int}
     */
    public static function rankLimits(string $rank) : array{
        return match($rank){
            self::TRAINEE => ["pv" => 1, "ah_listings" => 1, "ah_tax" => 1.5, "filters" => 1, "homes" => 3, "emotes" => 5],
            self::TIER_1 => ["pv" => 3, "ah_listings" => 2, "ah_tax" => 1.5, "filters" => 2, "homes" => 4, "emotes" => 10],
            self::TIER_2 => ["pv" => 6, "ah_listings" => 3, "ah_tax" => 1.25, "filters" => 3, "homes" => 6, "emotes" => 15],
            self::TIER_3 => ["pv" => 9, "ah_listings" => 4, "ah_tax" => 1.0, "filters" => 5, "homes" => 8, "emotes" => 20],
            self::TIER_4 => ["pv" => 12, "ah_listings" => 5, "ah_tax" => 0.75, "filters" => 8, "homes" => 10, "emotes" => 25],
            self::TIER_5 => ["pv" => 15, "ah_listings" => 6, "ah_tax" => 0.75, "filters" => 12, "homes" => 15, "emotes" => 35],
            self::HEROIC => ["pv" => 18, "ah_listings" => 8, "ah_tax" => 0.75, "filters" => 12, "homes" => 15, "emotes" => 50],
            self::INTERSTELLAR => ["pv" => 18, "ah_listings" => 12, "ah_tax" => 0.75, "filters" => 12, "homes" => 15, "emotes" => 50],
            default => ["pv" => 1, "ah_listings" => 1, "ah_tax" => 1.5, "filters" => 1, "homes" => 3, "emotes" => 5],
        };
    }

    /**
     * Wiki rank mcMMO skill multiplier (Player Ranks page): Tier 2-4 2.0x,
     * Tier 5 3.0x, Heroic/Interstellar 4.0x; Trainee and Tier 1 have none
     * (1.0x). Wired into mining XP drops (mining is a mcMMO gathering
     * skill), xp_bonus enchant procs (the plugin's mcMMO-XP channel) and
     * /reclaim mcMMO credit notes.
     */
    public static function mcmmoMultiplier(string $rank) : float{
        return match($rank){
            self::TIER_2, self::TIER_3, self::TIER_4 => 2.0,
            self::TIER_5 => 3.0,
            self::HEROIC, self::INTERSTELLAR => 4.0,
            default => 1.0,
        };
    }

    /** Wiki: Heroic+ gets +5% /sell multiplier (1.05x), lower ranks 1.0x. Wired into /sell and /shop selling. */
    public static function sellMultiplier(string $rank) : float{
        return self::tier($rank) >= self::TIERS[self::HEROIC] ? 1.05 : 1.0;
    }

    /** Wiki: Heroic+ gets +25% XP from spawner mobs (1.25x), lower ranks 1.0x. No spawner-mob XP hook exists yet (vanilla XP drops are server-side), so this is exposed for the hook when one lands. */
    public static function spawnerXpMultiplier(string $rank) : float{
        return self::tier($rank) >= self::TIERS[self::HEROIC] ? 1.25 : 1.0;
    }

    /** Wiki: Interstellar gets +10% success rate when applying enchanted books (0.10 added to the success roll). */
    public static function bookSuccessBonus(string $rank) : float{
        return $rank === self::INTERSTELLAR ? 0.10 : 0.0;
    }

    /** Wiki: Heroic+ has a 10% chance to not consume the book when applying an enchanted book. */
    public static function bookKeepChance(string $rank) : float{
        return self::tier($rank) >= self::TIERS[self::HEROIC] ? 0.10 : 0.0;
    }

    /** Wiki: Heroic+ has a 10% chance to not destroy the item when an enchanted book attempts to destroy it. */
    public static function bookDestroySaveChance(string $rank) : float{
        return self::tier($rank) >= self::TIERS[self::HEROIC] ? 0.10 : 0.0;
    }

    /** Wiki: outpost deathban is 8 minutes, but 5 minutes for Heroic+ ranks. Wired into FactionOutpostService::onDeath. */
    public static function deathbanSeconds(string $rank) : int{
        return self::tier($rank) >= self::TIERS[self::HEROIC] ? 300 : 480;
    }

    public function __construct(private Database $database){}

    public function getRank(string $uuid) : string{
        return $this->database->getPlayerRank($uuid)["rank"];
    }

    /**
     * Wiki: /reclaim once every season, or after unlocking the rank.
     * Reclaimable when the player holds Tier 1+ and has not already claimed
     * this season at (or above) their current tier.
     */
    public function canReclaim(string $uuid) : bool{
        $row = $this->database->getPlayerRank($uuid);
        $tier = self::tier($row["rank"]);
        if($tier < 1){
            return false;
        }
        if($row["reclaim_season"] !== self::CURRENT_SEASON){
            return true;
        }
        return (int)$row["reclaim_tier"] < $tier;
    }

    /** Record a /reclaim claim for the player's current tier this season. */
    public function markReclaimed(string $uuid) : void{
        $row = $this->database->getPlayerRank($uuid);
        $this->database->setReclaim($uuid, self::CURRENT_SEASON, self::tier($row["rank"]));
    }

    /** @return array<string, int> event => amount so far on the current rank quest. */
    public function getRankQuestProgress(string $uuid) : array{
        $decoded = json_decode($this->database->getPlayerRank($uuid)["rank_quest_json"], true);
        return is_array($decoded) ? $decoded : [];
    }

    public function addRankQuestProgress(string $uuid, string $event, int $amount) : void{
        $progress = $this->getRankQuestProgress($uuid);
        $progress[$event] = (int)($progress[$event] ?? 0) + max(0, $amount);
        $this->database->setRankQuestProgress($uuid, json_encode($progress));
    }

    /** Promote to the next rank (or null when already Interstellar) and reset rank-quest progress. */
    public function promote(string $uuid) : ?string{
        $next = self::nextRank($this->getRank($uuid));
        if($next === null){
            return null;
        }
        $this->database->setPlayerRank($uuid, $next);
        $this->database->setRankQuestProgress($uuid, "{}");
        return $next;
    }
}
