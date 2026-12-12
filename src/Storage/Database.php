<?php

declare(strict_types=1);

namespace Network\Core\Storage;

use SQLite3;
use SQLite3Result;
use RuntimeException;
use Throwable;

final class Database{

    private SQLite3 $connection;

    /** Practice default rating, from config practice.default-rating (1000). */
    private int $defaultRating;

    public function __construct(string $path, int $defaultRating = 1000){
        $this->defaultRating = $defaultRating;
        $directory = dirname($path);
        if(!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)){
            throw new RuntimeException("Unable to create database directory: " . $directory);
        }

        $this->connection = new SQLite3($path);
        $this->connection->busyTimeout(5000);
        $this->connection->exec("PRAGMA foreign_keys = ON");
        $this->connection->exec("PRAGMA journal_mode = WAL");
        $this->connection->exec("PRAGMA synchronous = NORMAL");
    }

    public function initialize() : void{
        $schema = [
            "CREATE TABLE IF NOT EXISTS players (
                uuid TEXT PRIMARY KEY,
                last_name TEXT NOT NULL,
                first_join INTEGER NOT NULL,
                last_seen INTEGER NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS practice_profiles (
                uuid TEXT PRIMARY KEY,
                rating INTEGER NOT NULL DEFAULT 1000,
                wins INTEGER NOT NULL DEFAULT 0,
                losses INTEGER NOT NULL DEFAULT 0,
                streak INTEGER NOT NULL DEFAULT 0,
                best_streak INTEGER NOT NULL DEFAULT 0,
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS practice_ratings (
                uuid TEXT NOT NULL,
                kit_id TEXT NOT NULL,
                rating INTEGER NOT NULL DEFAULT 1000,
                wins INTEGER NOT NULL DEFAULT 0,
                losses INTEGER NOT NULL DEFAULT 0,
                streak INTEGER NOT NULL DEFAULT 0,
                best_streak INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY(uuid, kit_id),
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS faction_profiles (
                uuid TEXT PRIMARY KEY,
                level INTEGER NOT NULL DEFAULT 1,
                experience INTEGER NOT NULL DEFAULT 0,
                coins INTEGER NOT NULL DEFAULT 0,
                kills INTEGER NOT NULL DEFAULT 0,
                deaths INTEGER NOT NULL DEFAULT 0,
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS matches (
                match_id TEXT PRIMARY KEY,
                mode TEXT NOT NULL,
                status TEXT NOT NULL,
                started_at INTEGER NOT NULL,
                ended_at INTEGER
            )",
            "CREATE TABLE IF NOT EXISTS practice_match_results (
                match_id TEXT PRIMARY KEY,
                kit_id TEXT NOT NULL,
                ranked INTEGER NOT NULL,
                winner_uuid TEXT NOT NULL,
                loser_uuid TEXT NOT NULL,
                winner_rating_after INTEGER NOT NULL,
                loser_rating_after INTEGER NOT NULL,
                started_at INTEGER NOT NULL,
                ended_at INTEGER NOT NULL,
                FOREIGN KEY(winner_uuid) REFERENCES players(uuid),
                FOREIGN KEY(loser_uuid) REFERENCES players(uuid)
            )",
            "CREATE TABLE IF NOT EXISTS factions (
                faction_id TEXT PRIMARY KEY,
                name TEXT NOT NULL UNIQUE,
                leader_uuid TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                description TEXT NOT NULL DEFAULT ''
            )",
            "CREATE TABLE IF NOT EXISTS faction_members (
                faction_id TEXT NOT NULL,
                uuid TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'member',
                joined_at INTEGER NOT NULL,
                PRIMARY KEY(faction_id, uuid),
                FOREIGN KEY(faction_id) REFERENCES factions(faction_id) ON DELETE CASCADE,
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS enchant_definitions (
                enchant_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                tier TEXT NOT NULL,
                max_level INTEGER NOT NULL,
                trigger_type TEXT NOT NULL,
                description TEXT NOT NULL,
                settings_json TEXT NOT NULL DEFAULT '{}'
            )",
            "CREATE TABLE IF NOT EXISTS player_enchants (
                uuid TEXT NOT NULL,
                enchant_id TEXT NOT NULL,
                level INTEGER NOT NULL DEFAULT 1,
                equipment_slot TEXT NOT NULL,
                PRIMARY KEY(uuid, enchant_id, equipment_slot),
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE,
                FOREIGN KEY(enchant_id) REFERENCES enchant_definitions(enchant_id)
            )",
            "CREATE TABLE IF NOT EXISTS bot_profiles (
                bot_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                difficulty TEXT NOT NULL,
                profile_json TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS player_kits (
                uuid TEXT PRIMARY KEY,
                kit_claimed_at INTEGER NOT NULL DEFAULT 0,
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS player_ranks (
                uuid TEXT PRIMARY KEY,
                rank TEXT NOT NULL DEFAULT 'trainee',
                reclaim_season TEXT NOT NULL DEFAULT '',
                reclaim_tier INTEGER NOT NULL DEFAULT 0,
                rank_quest_json TEXT NOT NULL DEFAULT '{}',
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS player_quest_tokens (
                uuid TEXT PRIMARY KEY,
                tokens INTEGER NOT NULL DEFAULT 0,
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS player_quests (
                uuid TEXT NOT NULL,
                quest_id TEXT NOT NULL,
                day TEXT NOT NULL,
                progress INTEGER NOT NULL DEFAULT 0,
                claimed INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY(uuid, quest_id, day),
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS player_kit_unlocks (
                uuid TEXT NOT NULL,
                kit_id TEXT NOT NULL,
                level INTEGER NOT NULL DEFAULT 1,
                unlocked_at INTEGER NOT NULL DEFAULT 0,
                last_claimed_at INTEGER NOT NULL DEFAULT 0,
                upgrades INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY(uuid, kit_id),
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS daily_challenge_scores (
                day TEXT NOT NULL,
                challenge_id TEXT NOT NULL,
                uuid TEXT NOT NULL,
                name TEXT NOT NULL,
                score INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY(day, challenge_id, uuid)
            )",
            "CREATE TABLE IF NOT EXISTS daily_challenge_sets (
                day TEXT NOT NULL,
                challenge_id TEXT NOT NULL,
                uuid TEXT NOT NULL,
                member TEXT NOT NULL,
                PRIMARY KEY(day, challenge_id, uuid, member)
            )",
            "CREATE TABLE IF NOT EXISTS daily_challenge_rewards (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uuid TEXT NOT NULL,
                day TEXT NOT NULL,
                challenge_id TEXT NOT NULL,
                place INTEGER NOT NULL,
                claimed INTEGER NOT NULL DEFAULT 0
            )",
            "CREATE TABLE IF NOT EXISTS player_collect (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uuid TEXT NOT NULL,
                item_name TEXT NOT NULL,
                item_json TEXT NOT NULL,
                created_at INTEGER NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS player_settings (
                uuid TEXT PRIMARY KEY,
                settings_json TEXT NOT NULL DEFAULT '{}',
                FOREIGN KEY(uuid) REFERENCES players(uuid) ON DELETE CASCADE
            )",
            "CREATE INDEX IF NOT EXISTS idx_practice_rating ON practice_profiles(rating DESC)",
            "CREATE INDEX IF NOT EXISTS idx_practice_kit_rating ON practice_ratings(kit_id, rating DESC)",
            "CREATE INDEX IF NOT EXISTS idx_faction_members_uuid ON faction_members(uuid)",
            "CREATE UNIQUE INDEX IF NOT EXISTS idx_faction_single_membership ON faction_members(uuid)",
            "CREATE UNIQUE INDEX IF NOT EXISTS idx_factions_name_ci ON factions(LOWER(name))",
            "CREATE INDEX IF NOT EXISTS idx_matches_mode_status ON matches(mode, status)",
            "CREATE INDEX IF NOT EXISTS idx_practice_results_kit ON practice_match_results(kit_id, ranked, ended_at DESC)"
        ];

        foreach($schema as $statement){
            if(!$this->connection->exec($statement)){
                throw new RuntimeException("SQLite schema error: " . $this->connection->lastErrorMsg());
            }
        }
    }

    public function touchPlayer(string $uuid, string $name) : void{
        $now = time();
        $statement = $this->connection->prepare(
            "INSERT INTO players(uuid, last_name, first_join, last_seen)
             VALUES(:uuid, :name, :first_join, :last_seen)
             ON CONFLICT(uuid) DO UPDATE SET last_name = excluded.last_name, last_seen = excluded.last_seen"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare player upsert: " . $this->connection->lastErrorMsg());
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":name", $name, SQLITE3_TEXT);
        $statement->bindValue(":first_join", $now, SQLITE3_INTEGER);
        $statement->bindValue(":last_seen", $now, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save player: " . $this->connection->lastErrorMsg());
        }

        $this->insertDefaultProfile("practice_profiles", $uuid);
        $this->insertDefaultProfile("faction_profiles", $uuid);
        foreach(["player_ranks", "player_quest_tokens", "player_settings"] as $table){
            $statement = $this->connection->prepare("INSERT OR IGNORE INTO " . $table . "(uuid) VALUES(:uuid)");
            if($statement === false){
                throw new RuntimeException("Unable to prepare default row for " . $table);
            }
            $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
            if($statement->execute() === false){
                throw new RuntimeException("Unable to create default row for " . $table);
            }
        }
    }

    private function insertDefaultProfile(string $table, string $uuid) : void{
        if(!in_array($table, ["practice_profiles", "faction_profiles"], true)){
            throw new RuntimeException("Unsupported profile table");
        }
        $statement = $this->connection->prepare("INSERT OR IGNORE INTO " . $table . "(uuid) VALUES(:uuid)");
        if($statement === false){
            throw new RuntimeException("Unable to prepare default profile: " . $this->connection->lastErrorMsg());
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to create default profile: " . $this->connection->lastErrorMsg());
        }
    }

    public function hasPlayer(string $uuid) : bool{
        $statement = $this->connection->prepare("SELECT 1 FROM players WHERE uuid = :uuid LIMIT 1");
        if($statement === false){
            throw new RuntimeException("Unable to prepare player lookup: " . $this->connection->lastErrorMsg());
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_NUM) : false;
        return $row !== false;
    }

    /** Unix timestamp of the last daily /kit starter claim, 0 if never claimed. */
    public function getKitClaimedAt(string $uuid) : int{
        $statement = $this->connection->prepare("SELECT kit_claimed_at FROM player_kits WHERE uuid = :uuid");
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit claim lookup: " . $this->connection->lastErrorMsg());
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? max(0, (int)$row["kit_claimed_at"]) : 0;
    }

    public function setKitClaimedAt(string $uuid, int $claimedAt) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_kits(uuid, kit_claimed_at) VALUES(:uuid, :at)
             ON CONFLICT(uuid) DO UPDATE SET kit_claimed_at = excluded.kit_claimed_at"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit claim save: " . $this->connection->lastErrorMsg());
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":at", max(0, $claimedAt), SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save kit claim: " . $this->connection->lastErrorMsg());
        }
    }

    // -- Ranks / reclaim -----------------------------------------------------

    /** @return array{rank:string, reclaim_season:string, reclaim_tier:int, rank_quest_json:string} */
    public function getPlayerRank(string $uuid) : array{
        $statement = $this->connection->prepare(
            "SELECT rank, reclaim_season, reclaim_tier, rank_quest_json FROM player_ranks WHERE uuid = :uuid"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare rank lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        if(!is_array($row)){
            return ["rank" => "trainee", "reclaim_season" => "", "reclaim_tier" => 0, "rank_quest_json" => "{}"];
        }
        $row["reclaim_tier"] = (int)$row["reclaim_tier"];
        return $row;
    }

    public function setPlayerRank(string $uuid, string $rank) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_ranks(uuid, rank) VALUES(:uuid, :rank)
             ON CONFLICT(uuid) DO UPDATE SET rank = excluded.rank"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare rank save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":rank", $rank, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save rank");
        }
    }

    public function setReclaim(string $uuid, string $season, int $tier) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_ranks(uuid, reclaim_season, reclaim_tier) VALUES(:uuid, :season, :tier)
             ON CONFLICT(uuid) DO UPDATE SET reclaim_season = excluded.reclaim_season, reclaim_tier = excluded.reclaim_tier"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare reclaim save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":season", $season, SQLITE3_TEXT);
        $statement->bindValue(":tier", max(0, $tier), SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save reclaim");
        }
    }

    public function setRankQuestProgress(string $uuid, string $json) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_ranks(uuid, rank_quest_json) VALUES(:uuid, :json)
             ON CONFLICT(uuid) DO UPDATE SET rank_quest_json = excluded.rank_quest_json"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare rank quest save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":json", $json, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save rank quest progress");
        }
    }

    // -- Quest Tokens / daily quests ------------------------------------------

    public function getQuestTokens(string $uuid) : int{
        $statement = $this->connection->prepare("SELECT tokens FROM player_quest_tokens WHERE uuid = :uuid");
        if($statement === false){
            throw new RuntimeException("Unable to prepare quest token lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? max(0, (int)$row["tokens"]) : 0;
    }

    /** Add (or subtract) Quest Tokens, floored at 0. Returns the new balance. */
    public function addQuestTokens(string $uuid, int $delta) : int{
        $balance = max(0, $this->getQuestTokens($uuid) + $delta);
        $statement = $this->connection->prepare(
            "INSERT INTO player_quest_tokens(uuid, tokens) VALUES(:uuid, :tokens)
             ON CONFLICT(uuid) DO UPDATE SET tokens = excluded.tokens"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare quest token save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":tokens", $balance, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save quest tokens");
        }
        return $balance;
    }

    /** @return list<array{quest_id:string, progress:int, claimed:int}> for one day. */
    public function getDailyQuests(string $uuid, string $day) : array{
        $statement = $this->connection->prepare(
            "SELECT quest_id, progress, claimed FROM player_quests WHERE uuid = :uuid AND day = :day ORDER BY quest_id"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare daily quest lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = ["quest_id" => (string)$row["quest_id"], "progress" => (int)$row["progress"], "claimed" => (int)$row["claimed"]];
            }
        }
        return $rows;
    }

    public function saveDailyQuest(string $uuid, string $questId, string $day, int $progress, int $claimed) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_quests(uuid, quest_id, day, progress, claimed) VALUES(:uuid, :quest, :day, :progress, :claimed)
             ON CONFLICT(uuid, quest_id, day) DO UPDATE SET progress = excluded.progress, claimed = excluded.claimed"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare daily quest save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":quest", $questId, SQLITE3_TEXT);
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":progress", max(0, $progress), SQLITE3_INTEGER);
        $statement->bindValue(":claimed", $claimed !== 0 ? 1 : 0, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save daily quest");
        }
    }

    // -- Daily challenges / fallen heroes --------------------------------------

    /** Add $amount to a player's daily-challenge score (upsert). */
    public function addChallengeScore(string $day, string $challengeId, string $uuid, string $name, int $amount) : void{
        if($amount === 0){
            return;
        }
        $statement = $this->connection->prepare(
            "INSERT INTO daily_challenge_scores(day, challenge_id, uuid, name, score) VALUES(:day, :challenge, :uuid, :name, :amount)
             ON CONFLICT(day, challenge_id, uuid) DO UPDATE SET score = score + excluded.score, name = excluded.name"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge score save");
        }
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":challenge", $challengeId, SQLITE3_TEXT);
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":name", $name, SQLITE3_TEXT);
        $statement->bindValue(":amount", $amount, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save challenge score");
        }
    }

    /** One player's score for a challenge on a day (0 when absent). */
    public function getChallengeScore(string $day, string $challengeId, string $uuid) : int{
        $statement = $this->connection->prepare(
            "SELECT score FROM daily_challenge_scores WHERE day = :day AND challenge_id = :challenge AND uuid = :uuid"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge score lookup");
        }
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":challenge", $challengeId, SQLITE3_TEXT);
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? max(0, (int)$row["score"]) : 0;
    }

    /**
     * Leaderboard for one challenge on one day, best first.
     * Ties break by uuid so the order is deterministic.
     *
     * @return list<array{uuid:string, name:string, score:int}>
     */
    public function getChallengeTop(string $day, string $challengeId, int $limit) : array{
        $statement = $this->connection->prepare(
            "SELECT uuid, name, score FROM daily_challenge_scores
             WHERE day = :day AND challenge_id = :challenge AND score > 0
             ORDER BY score DESC, uuid ASC LIMIT :limit"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge leaderboard lookup");
        }
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":challenge", $challengeId, SQLITE3_TEXT);
        $statement->bindValue(":limit", max(1, $limit), SQLITE3_INTEGER);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = ["uuid" => (string)$row["uuid"], "name" => (string)$row["name"], "score" => (int)$row["score"]];
            }
        }
        return $rows;
    }

    /**
     * Record one distinct member (e.g. a unique kill victim) for a
     * set-based challenge. Returns true only when the member was new —
     * the score is only incremented for genuinely new members.
     */
    public function addChallengeSetMember(string $day, string $challengeId, string $uuid, string $name, string $member) : bool{
        $statement = $this->connection->prepare(
            "INSERT OR IGNORE INTO daily_challenge_sets(day, challenge_id, uuid, member) VALUES(:day, :challenge, :uuid, :member)"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge set save");
        }
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":challenge", $challengeId, SQLITE3_TEXT);
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":member", $member, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save challenge set member");
        }
        if($this->connection->changes() === 0){
            return false;
        }
        $this->addChallengeScore($day, $challengeId, $uuid, $name, 1);
        return true;
    }

    /** Store one top-3 reward earned at a day's end (unclaimed). */
    public function saveChallengeReward(string $uuid, string $day, string $challengeId, int $place) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO daily_challenge_rewards(uuid, day, challenge_id, place, claimed) VALUES(:uuid, :day, :challenge, :place, 0)"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge reward save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":day", $day, SQLITE3_TEXT);
        $statement->bindValue(":challenge", $challengeId, SQLITE3_TEXT);
        $statement->bindValue(":place", max(1, min(3, $place)), SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save challenge reward");
        }
    }

    /** @return list<array{id:int, uuid:string, day:string, challenge_id:string, place:int, claimed:int}> */
    public function getUnclaimedChallengeRewards(string $uuid) : array{
        $statement = $this->connection->prepare(
            "SELECT id, uuid, day, challenge_id, place, claimed FROM daily_challenge_rewards
             WHERE uuid = :uuid AND claimed = 0 ORDER BY day, challenge_id"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge reward lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = ["id" => (int)$row["id"], "uuid" => (string)$row["uuid"], "day" => (string)$row["day"], "challenge_id" => (string)$row["challenge_id"], "place" => (int)$row["place"], "claimed" => (int)$row["claimed"]];
            }
        }
        return $rows;
    }

    public function markChallengeRewardClaimed(int $id) : void{
        $statement = $this->connection->prepare("UPDATE daily_challenge_rewards SET claimed = 1 WHERE id = :id");
        if($statement === false){
            throw new RuntimeException("Unable to prepare challenge reward claim");
        }
        $statement->bindValue(":id", $id, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to mark challenge reward claimed");
        }
    }

    /** Stash one item for /collect (fallen hero despawn returns). */
    public function addCollectItem(string $uuid, string $itemName, string $itemJson) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_collect(uuid, item_name, item_json, created_at) VALUES(:uuid, :name, :json, :at)"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare collect stash save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":name", $itemName, SQLITE3_TEXT);
        $statement->bindValue(":json", $itemJson, SQLITE3_TEXT);
        $statement->bindValue(":at", time(), SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save collect stash item");
        }
    }

    /** @return list<array{id:int, item_name:string, item_json:string, created_at:int}> oldest first. */
    public function getCollectItems(string $uuid) : array{
        $statement = $this->connection->prepare(
            "SELECT id, item_name, item_json, created_at FROM player_collect WHERE uuid = :uuid ORDER BY id"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare collect stash lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = ["id" => (int)$row["id"], "item_name" => (string)$row["item_name"], "item_json" => (string)$row["item_json"], "created_at" => (int)$row["created_at"]];
            }
        }
        return $rows;
    }

    public function deleteCollectItem(int $id) : void{
        $statement = $this->connection->prepare("DELETE FROM player_collect WHERE id = :id");
        if($statement === false){
            throw new RuntimeException("Unable to prepare collect stash delete");
        }
        $statement->bindValue(":id", $id, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to delete collect stash item");
        }
    }

    // -- Kit unlocks ----------------------------------------------------------

    /** @return array<string, mixed>|null */
    public function getKitUnlock(string $uuid, string $kitId) : ?array{
        $statement = $this->connection->prepare(
            "SELECT kit_id, level, unlocked_at, last_claimed_at, upgrades FROM player_kit_unlocks WHERE uuid = :uuid AND kit_id = :kit"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit unlock lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", $kitId, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        if(!is_array($row)){
            return null;
        }
        $row["level"] = (int)$row["level"];
        $row["unlocked_at"] = (int)$row["unlocked_at"];
        $row["last_claimed_at"] = (int)$row["last_claimed_at"];
        $row["upgrades"] = (int)$row["upgrades"];
        return $row;
    }

    /** @return list<array<string, mixed>> */
    public function getKitUnlocks(string $uuid) : array{
        $statement = $this->connection->prepare(
            "SELECT kit_id, level, unlocked_at, last_claimed_at, upgrades FROM player_kit_unlocks WHERE uuid = :uuid ORDER BY kit_id"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit unlock list");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $row["level"] = (int)$row["level"];
                $row["unlocked_at"] = (int)$row["unlocked_at"];
                $row["last_claimed_at"] = (int)$row["last_claimed_at"];
                $row["upgrades"] = (int)$row["upgrades"];
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function setKitUnlock(string $uuid, string $kitId, int $level, int $unlockedAt, int $lastClaimedAt, int $upgrades) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_kit_unlocks(uuid, kit_id, level, unlocked_at, last_claimed_at, upgrades)
             VALUES(:uuid, :kit, :level, :unlocked, :claimed, :upgrades)
             ON CONFLICT(uuid, kit_id) DO UPDATE SET level = excluded.level, unlocked_at = excluded.unlocked_at,
             last_claimed_at = excluded.last_claimed_at, upgrades = excluded.upgrades"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit unlock save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", $kitId, SQLITE3_TEXT);
        $statement->bindValue(":level", max(1, $level), SQLITE3_INTEGER);
        $statement->bindValue(":unlocked", max(0, $unlockedAt), SQLITE3_INTEGER);
        $statement->bindValue(":claimed", max(0, $lastClaimedAt), SQLITE3_INTEGER);
        $statement->bindValue(":upgrades", max(0, $upgrades), SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save kit unlock");
        }
    }

    public function deleteKitUnlock(string $uuid, string $kitId) : void{
        $statement = $this->connection->prepare("DELETE FROM player_kit_unlocks WHERE uuid = :uuid AND kit_id = :kit");
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit unlock delete");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", $kitId, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to delete kit unlock");
        }
    }

    // -- Player settings ------------------------------------------------------

    public function getSettingsJson(string $uuid) : string{
        $statement = $this->connection->prepare("SELECT settings_json FROM player_settings WHERE uuid = :uuid");
        if($statement === false){
            throw new RuntimeException("Unable to prepare settings lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? (string)$row["settings_json"] : "{}";
    }

    public function setSettingsJson(string $uuid, string $json) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO player_settings(uuid, settings_json) VALUES(:uuid, :json)
             ON CONFLICT(uuid) DO UPDATE SET settings_json = excluded.settings_json"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare settings save");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":json", $json, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to save settings");
        }
    }

    public function getPracticeProfile(string $uuid) : array{
        $statement = $this->connection->prepare(
            "SELECT rating, wins, losses, streak, best_streak FROM practice_profiles WHERE uuid = :uuid"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare Practice profile query");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? $row : ["rating" => $this->defaultRating, "wins" => 0, "losses" => 0, "streak" => 0, "best_streak" => 0];
    }

    public function getPracticeRating(string $uuid, string $kitId) : int{
        $statement = $this->connection->prepare(
            "SELECT rating FROM practice_ratings WHERE uuid = :uuid AND kit_id = :kit"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit rating query");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? (int) $row["rating"] : $this->defaultRating;
    }

    /**
     * Practice leaderboard: top players for a kit by rating, best first.
     * Audit fix: practice_ratings had the data but no read path, so there
     * was no /practice top. Names come from the players table.
     *
     * @return list<array{uuid:string, name:string, rating:int, wins:int, losses:int, streak:int, best_streak:int}>
     */
    public function getPracticeLeaderboard(string $kitId, int $limit = 10) : array{
        $statement = $this->connection->prepare(
            "SELECT r.uuid, COALESCE(p.last_name, r.uuid) AS name, r.rating, r.wins, r.losses, r.streak, r.best_streak
             FROM practice_ratings r LEFT JOIN players p ON p.uuid = r.uuid
             WHERE r.kit_id = :kit ORDER BY r.rating DESC, r.wins DESC LIMIT :limit"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare Practice leaderboard query");
        }
        $statement->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
        $statement->bindValue(":limit", max(1, $limit), SQLITE3_INTEGER);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = [
                    "uuid" => (string)$row["uuid"], "name" => (string)$row["name"],
                    "rating" => (int)$row["rating"], "wins" => (int)$row["wins"],
                    "losses" => (int)$row["losses"], "streak" => (int)$row["streak"],
                    "best_streak" => (int)$row["best_streak"],
                ];
            }
        }
        return $rows;
    }

    /**
     * Overall practice leaderboard across kits: weighted by games
     * played so a single lucky duel cannot top the board. Derived
     * from practice_ratings (the per-kit authority) — the aggregate
     * practice_profiles.rating field is dead and never used here.
     * @return list<array{uuid:string,name:string,rating:int,wins:int,losses:int,best_streak:int,kits:int}>
     */
    public function getPracticeLeaderboardOverall(int $limit = 10) : array{
        $statement = $this->connection->prepare(
            "SELECT r.uuid, COALESCE(p.last_name, r.uuid) AS name,
                    CAST(SUM(r.rating * (r.wins + r.losses)) / MAX(1, SUM(r.wins + r.losses)) AS INTEGER) AS rating,
                    SUM(r.wins) AS wins, SUM(r.losses) AS losses,
                    MAX(r.best_streak) AS best_streak, COUNT(*) AS kits
             FROM practice_ratings r LEFT JOIN players p ON p.uuid = r.uuid
             GROUP BY r.uuid HAVING SUM(r.wins + r.losses) >= 3
             ORDER BY rating DESC, wins DESC LIMIT :limit"
        );
        if($statement === false){ throw new RuntimeException("Unable to prepare overall practice leaderboard query"); }
        $statement->bindValue(":limit", max(1, $limit), SQLITE3_INTEGER);
        $rows = [];
        $result = $statement->execute();
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = ["uuid" => (string)$row["uuid"], "name" => (string)$row["name"],
                    "rating" => (int)$row["rating"], "wins" => (int)$row["wins"],
                    "losses" => (int)$row["losses"], "best_streak" => (int)$row["best_streak"],
                    "kits" => (int)$row["kits"]];
            }
        }
        return $rows;
    }

    /** Kits that actually have ranked results (for /practice top validation). @return list<string> */
    public function getPracticeKits() : array{
        $result = $this->connection->query("SELECT DISTINCT kit_id FROM practice_ratings ORDER BY kit_id");
        $kits = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){ $kits[] = (string)$row["kit_id"]; }
        }
        return $kits;
    }

    /**
     * A player's own leaderboard placement for a kit (1-based), or
     * null when unranked in that kit. Ties share the better place.
     * @return array{place:int,rating:int,wins:int,losses:int,total:int}|null
     */
    public function getPracticeRank(string $uuid, string $kitId) : ?array{
        $statement = $this->connection->prepare(
            "SELECT rating, wins, losses FROM practice_ratings WHERE uuid = :uuid AND kit_id = :kit"
        );
        if($statement === false){ throw new RuntimeException("Unable to prepare practice rank query"); }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        if(!is_array($row)){ return null; }
        $rating = (int)$row["rating"];
        $count = $this->connection->prepare(
            "SELECT COUNT(*) AS ahead, (SELECT COUNT(*) FROM practice_ratings WHERE kit_id = :kit) AS total
             FROM practice_ratings WHERE kit_id = :kit AND rating > :rating"
        );
        if($count === false){ throw new RuntimeException("Unable to prepare practice rank count query"); }
        $count->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
        $count->bindValue(":rating", $rating, SQLITE3_INTEGER);
        $cResult = $count->execute();
        $cRow = $cResult instanceof SQLite3Result ? $cResult->fetchArray(SQLITE3_ASSOC) : false;
        return ["place" => (is_array($cRow) ? (int)$cRow["ahead"] : 0) + 1,
            "rating" => $rating, "wins" => (int)$row["wins"], "losses" => (int)$row["losses"],
            "total" => is_array($cRow) ? (int)$cRow["total"] : 0];
    }

    /**
     * Settle one extra team-match participant (audit fix): a team win/loss
     * must move every teammate's Elo, not just the first winner/loser uuid
     * recorded by recordPracticeDuel. The caller computes $ratingAfter
     * (Elo vs the opposing team's average rating); this persists the rating
     * and the win/loss + streak on both the per-kit row and the aggregate
     * profile, atomically.
     */
    public function recordPracticeParticipant(string $uuid, string $kitId, int $ratingAfter, bool $won) : void{
        if($uuid === "" || $kitId === "" || $ratingAfter < 0){
            throw new RuntimeException("Invalid Practice participant result");
        }
        if(!$this->connection->exec("BEGIN IMMEDIATE")){
            throw new RuntimeException("Unable to begin Practice participant transaction");
        }
        try{
            $this->upsertRating($uuid, $kitId, $ratingAfter, $won);
            $profile = $this->connection->prepare($won
                ? "UPDATE practice_profiles SET wins = wins + 1, streak = streak + 1, best_streak = MAX(best_streak, streak + 1) WHERE uuid = :uuid"
                : "UPDATE practice_profiles SET losses = losses + 1, streak = 0 WHERE uuid = :uuid");
            if($profile === false){
                throw new RuntimeException("Unable to prepare aggregate Practice participant update");
            }
            $profile->bindValue(":uuid", $uuid, SQLITE3_TEXT);
            if($profile->execute() === false){
                throw new RuntimeException("Unable to update aggregate Practice participant result");
            }
            if(!$this->connection->exec("COMMIT")){
                throw new RuntimeException("Unable to commit Practice participant transaction");
            }
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    public function recordPracticeDuel(
        string $matchId,
        string $kitId,
        bool $ranked,
        string $winnerUuid,
        string $loserUuid,
        int $winnerRatingAfter,
        int $loserRatingAfter,
        int $startedAt,
        int $endedAt
    ) : void{
        if($matchId === "" || $kitId === "" || $winnerUuid === "" || $loserUuid === "" || $winnerUuid === $loserUuid){
            throw new RuntimeException("Invalid Practice match result identity");
        }
        if(min($winnerRatingAfter, $loserRatingAfter, $startedAt, $endedAt) < 0 || $endedAt < $startedAt){
            throw new RuntimeException("Invalid Practice match result values");
        }

        if(!$this->connection->exec("BEGIN IMMEDIATE")){
            throw new RuntimeException("Unable to begin Practice result transaction");
        }

        try{
            $this->upsertRating($winnerUuid, $kitId, $winnerRatingAfter, true);
            $this->upsertRating($loserUuid, $kitId, $loserRatingAfter, false);

            $profileWinner = $this->connection->prepare(
                "UPDATE practice_profiles SET wins = wins + 1, streak = streak + 1,
                 best_streak = MAX(best_streak, streak + 1) WHERE uuid = :uuid"
            );
            $profileLoser = $this->connection->prepare(
                "UPDATE practice_profiles SET losses = losses + 1, streak = 0 WHERE uuid = :uuid"
            );
            foreach([[$profileWinner, $winnerUuid], [$profileLoser, $loserUuid]] as [$statement, $uuid]){
                if($statement === false){
                    throw new RuntimeException("Unable to prepare aggregate Practice result update");
                }
                $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
                if($statement->execute() === false){
                    throw new RuntimeException("Unable to update aggregate Practice result");
                }
            }

            $insert = $this->connection->prepare(
                "INSERT INTO practice_match_results(
                    match_id, kit_id, ranked, winner_uuid, loser_uuid,
                    winner_rating_after, loser_rating_after, started_at, ended_at
                ) VALUES(
                    :match_id, :kit_id, :ranked, :winner, :loser,
                    :winner_rating, :loser_rating, :started, :ended
                )"
            );
            if($insert === false){
                throw new RuntimeException("Unable to prepare Practice result insert");
            }
            $insert->bindValue(":match_id", $matchId, SQLITE3_TEXT);
            $insert->bindValue(":kit_id", strtolower($kitId), SQLITE3_TEXT);
            $insert->bindValue(":ranked", $ranked ? 1 : 0, SQLITE3_INTEGER);
            $insert->bindValue(":winner", $winnerUuid, SQLITE3_TEXT);
            $insert->bindValue(":loser", $loserUuid, SQLITE3_TEXT);
            $insert->bindValue(":winner_rating", $winnerRatingAfter, SQLITE3_INTEGER);
            $insert->bindValue(":loser_rating", $loserRatingAfter, SQLITE3_INTEGER);
            $insert->bindValue(":started", $startedAt, SQLITE3_INTEGER);
            $insert->bindValue(":ended", $endedAt, SQLITE3_INTEGER);
            if($insert->execute() === false){
                throw new RuntimeException("Unable to insert Practice result: " . $this->connection->lastErrorMsg());
            }

            if(!$this->connection->exec("COMMIT")){
                throw new RuntimeException("Unable to commit Practice result transaction");
            }
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    /** Records a drawn match: both ratings move via calculateDraw, no win/loss is recorded (a draw is not a win for either side). */
    public function recordPracticeDraw(string $matchId, string $kitId, bool $ranked, string $uuidA, string $uuidB, int $ratingAAfter, int $ratingBAfter, int $startedAt, int $endedAt) : void{
        if($matchId === "" || $kitId === "" || $uuidA === "" || $uuidB === "" || $uuidA === $uuidB){
            throw new RuntimeException("Invalid Practice draw result identity");
        }
        if(min($ratingAAfter, $ratingBAfter, $startedAt, $endedAt) < 0 || $endedAt < $startedAt){
            throw new RuntimeException("Invalid Practice draw result values");
        }
        if(!$this->connection->exec("BEGIN IMMEDIATE")){
            throw new RuntimeException("Unable to begin Practice draw transaction");
        }
        try{
            foreach([[$uuidA, $ratingAAfter], [$uuidB, $ratingBAfter]] as [$uuid, $rating]){
                $statement = $this->connection->prepare(
                    "INSERT INTO practice_ratings(uuid, kit_id, rating, wins, losses, streak, best_streak)
                     VALUES(:uuid, :kit, :rating, 0, 0, 0, 0)
                     ON CONFLICT(uuid, kit_id) DO UPDATE SET rating = excluded.rating"
                );
                if($statement === false){
                    throw new RuntimeException("Unable to prepare kit rating draw upsert");
                }
                $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
                $statement->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
                $statement->bindValue(":rating", $rating, SQLITE3_INTEGER);
                if($statement->execute() === false){
                    throw new RuntimeException("Unable to update kit rating for draw: " . $this->connection->lastErrorMsg());
                }
            }
            if(!$this->connection->exec("COMMIT")){
                throw new RuntimeException("Unable to commit Practice draw transaction");
            }
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    private function upsertRating(string $uuid, string $kitId, int $rating, bool $won) : void{
        $sql = $won
            ? "INSERT INTO practice_ratings(uuid, kit_id, rating, wins, losses, streak, best_streak)
               VALUES(:uuid, :kit, :rating, 1, 0, 1, 1)
               ON CONFLICT(uuid, kit_id) DO UPDATE SET
                 rating = excluded.rating, wins = wins + 1, streak = streak + 1,
                 best_streak = MAX(best_streak, streak + 1)"
            : "INSERT INTO practice_ratings(uuid, kit_id, rating, wins, losses, streak, best_streak)
               VALUES(:uuid, :kit, :rating, 0, 1, 0, 0)
               ON CONFLICT(uuid, kit_id) DO UPDATE SET
                 rating = excluded.rating, losses = losses + 1, streak = 0";
        $statement = $this->connection->prepare($sql);
        if($statement === false){
            throw new RuntimeException("Unable to prepare kit rating upsert");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":kit", strtolower($kitId), SQLITE3_TEXT);
        $statement->bindValue(":rating", $rating, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to update kit rating: " . $this->connection->lastErrorMsg());
        }
    }

    public function isFactionNameTaken(string $name) : bool{
        $statement = $this->connection->prepare("SELECT 1 FROM factions WHERE name = :name COLLATE NOCASE LIMIT 1");
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction name lookup");
        }
        $statement->bindValue(":name", $name, SQLITE3_TEXT);
        $result = $statement->execute();
        return $result instanceof SQLite3Result && $result->fetchArray(SQLITE3_NUM) !== false;
    }

    public function getFactionForPlayer(string $uuid) : ?array{
        $statement = $this->connection->prepare(
            "SELECT f.faction_id, f.name, f.leader_uuid, f.created_at, f.description, fm.role,
                    (SELECT COUNT(*) FROM faction_members all_members WHERE all_members.faction_id = f.faction_id) AS member_count
             FROM faction_members fm
             INNER JOIN factions f ON f.faction_id = fm.faction_id
             WHERE fm.uuid = :uuid LIMIT 1"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare player faction lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? $row : null;
    }

    public function getFactionByName(string $name) : ?array{
        $statement = $this->connection->prepare(
            "SELECT faction_id, name, leader_uuid, created_at, description FROM factions WHERE name = :name COLLATE NOCASE LIMIT 1"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction lookup");
        }
        $statement->bindValue(":name", $name, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? $row : null;
    }

    public function getFactionById(string $factionId) : ?array{
        $statement = $this->connection->prepare(
            "SELECT faction_id, name, leader_uuid, created_at, description FROM factions WHERE faction_id = :id LIMIT 1"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction ID lookup");
        }
        $statement->bindValue(":id", $factionId, SQLITE3_TEXT);
        $result = $statement->execute();
        $row = $result instanceof SQLite3Result ? $result->fetchArray(SQLITE3_ASSOC) : false;
        return is_array($row) ? $row : null;
    }

    public function createFaction(string $factionId, string $name, string $leaderUuid, int $createdAt) : void{
        if($factionId === "" || $name === "" || $leaderUuid === "" || $createdAt < 0){
            throw new RuntimeException("Invalid faction creation data");
        }
        if(!$this->connection->exec("BEGIN IMMEDIATE")){
            throw new RuntimeException("Unable to begin faction creation transaction");
        }
        try{
            $faction = $this->connection->prepare(
                "INSERT INTO factions(faction_id, name, leader_uuid, created_at) VALUES(:id, :name, :leader, :created)"
            );
            if($faction === false){
                throw new RuntimeException("Unable to prepare faction creation");
            }
            $faction->bindValue(":id", $factionId, SQLITE3_TEXT);
            $faction->bindValue(":name", $name, SQLITE3_TEXT);
            $faction->bindValue(":leader", $leaderUuid, SQLITE3_TEXT);
            $faction->bindValue(":created", $createdAt, SQLITE3_INTEGER);
            if($faction->execute() === false){
                throw new RuntimeException("Could not create faction: " . $this->connection->lastErrorMsg());
            }

            $member = $this->connection->prepare(
                "INSERT INTO faction_members(faction_id, uuid, role, joined_at) VALUES(:id, :uuid, 'leader', :joined)"
            );
            if($member === false){
                throw new RuntimeException("Unable to prepare faction leader membership");
            }
            $member->bindValue(":id", $factionId, SQLITE3_TEXT);
            $member->bindValue(":uuid", $leaderUuid, SQLITE3_TEXT);
            $member->bindValue(":joined", $createdAt, SQLITE3_INTEGER);
            if($member->execute() === false){
                throw new RuntimeException("Could not add faction leader: " . $this->connection->lastErrorMsg());
            }
            if(!$this->connection->exec("COMMIT")){
                throw new RuntimeException("Unable to commit faction creation");
            }
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    public function addFactionMember(string $factionId, string $uuid, int $joinedAt) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO faction_members(faction_id, uuid, role, joined_at) VALUES(:id, :uuid, 'member', :joined)"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction membership insert");
        }
        $statement->bindValue(":id", $factionId, SQLITE3_TEXT);
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":joined", $joinedAt, SQLITE3_INTEGER);
        if($statement->execute() === false){
            throw new RuntimeException("Could not add faction member: " . $this->connection->lastErrorMsg());
        }
    }

    public function setFactionMemberRole(string $factionId, string $uuid, string $role) : bool{
        if(!in_array($role, ["member", "officer"], true)){
            throw new RuntimeException("Invalid faction member role");
        }
        $statement = $this->connection->prepare(
            "UPDATE faction_members SET role = :role WHERE faction_id = :faction AND uuid = :uuid AND role <> 'leader'"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction role update");
        }
        $statement->bindValue(":role", $role, SQLITE3_TEXT);
        $statement->bindValue(":faction", $factionId, SQLITE3_TEXT);
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Could not update faction role: " . $this->connection->lastErrorMsg());
        }
        return $this->connection->changes() > 0;
    }

    public function transferFactionLeadership(string $factionId, string $currentLeaderUuid, string $newLeaderUuid) : bool{
        if($currentLeaderUuid === $newLeaderUuid || !$this->connection->exec("BEGIN IMMEDIATE")){
            return false;
        }
        try{
            $check = $this->connection->prepare(
                "SELECT 1 FROM faction_members WHERE faction_id = :faction AND uuid = :uuid LIMIT 1"
            );
            if($check === false){ throw new RuntimeException("Unable to prepare leadership transfer check"); }
            $check->bindValue(":faction", $factionId, SQLITE3_TEXT);
            $check->bindValue(":uuid", $newLeaderUuid, SQLITE3_TEXT);
            $result = $check->execute();
            if(!$result instanceof SQLite3Result || $result->fetchArray(SQLITE3_NUM) === false){
                $this->connection->exec("ROLLBACK");
                return false;
            }
            $old = $this->connection->prepare("UPDATE faction_members SET role = 'member' WHERE faction_id = :faction AND uuid = :uuid AND role = 'leader'");
            $new = $this->connection->prepare("UPDATE faction_members SET role = 'leader' WHERE faction_id = :faction AND uuid = :uuid");
            $leader = $this->connection->prepare("UPDATE factions SET leader_uuid = :new WHERE faction_id = :faction AND leader_uuid = :old");
            if($old === false || $new === false || $leader === false){ throw new RuntimeException("Unable to prepare leadership transfer"); }
            foreach([[$old, ":faction", $factionId],[$old, ":uuid", $currentLeaderUuid],[$new, ":faction", $factionId],[$new, ":uuid", $newLeaderUuid],[$leader, ":new", $newLeaderUuid],[$leader, ":faction", $factionId],[$leader, ":old", $currentLeaderUuid]] as [$statement, $key, $value]){
                $statement->bindValue($key, $value, SQLITE3_TEXT);
            }
            if($old->execute() === false || $new->execute() === false || $leader->execute() === false || $this->connection->changes() !== 1){
                throw new RuntimeException("Faction leadership transfer did not update exactly one faction");
            }
            if(!$this->connection->exec("COMMIT")){ throw new RuntimeException("Could not commit leadership transfer"); }
            return true;
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    public function removeFactionMember(string $uuid) : bool{
        $statement = $this->connection->prepare("DELETE FROM faction_members WHERE uuid = :uuid");
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction member removal");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Could not remove faction member");
        }
        return $this->connection->changes() > 0;
    }

    public function deleteFaction(string $factionId) : bool{
        $statement = $this->connection->prepare("DELETE FROM factions WHERE faction_id = :id");
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction deletion");
        }
        $statement->bindValue(":id", $factionId, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Could not delete faction");
        }
        return $this->connection->changes() > 0;
    }

    public function getFactionMembers(string $factionId) : array{
        $statement = $this->connection->prepare(
            "SELECT p.uuid, p.last_name, fm.role, fm.joined_at
             FROM faction_members fm
             INNER JOIN players p ON p.uuid = fm.uuid
             WHERE fm.faction_id = :id
             ORDER BY CASE fm.role WHEN 'leader' THEN 0 WHEN 'officer' THEN 1 ELSE 2 END, fm.joined_at ASC"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare faction member list");
        }
        $statement->bindValue(":id", $factionId, SQLITE3_TEXT);
        $result = $statement->execute();
        $members = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $members[] = $row;
            }
        }
        return $members;
    }

    public function upsertEnchantmentDefinition(
        string $id,
        string $name,
        string $tier,
        int $maximumLevel,
        string $trigger,
        string $description,
        array $settings
    ) : void{
        $statement = $this->connection->prepare(
            "INSERT INTO enchant_definitions(enchant_id, display_name, tier, max_level, trigger_type, description, settings_json)
             VALUES(:id, :name, :tier, :max_level, :trigger, :description, :settings)
             ON CONFLICT(enchant_id) DO UPDATE SET
                display_name = excluded.display_name,
                tier = excluded.tier,
                max_level = excluded.max_level,
                trigger_type = excluded.trigger_type,
                description = excluded.description,
                settings_json = excluded.settings_json"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare enchantment definition upsert");
        }
        $statement->bindValue(":id", $id, SQLITE3_TEXT);
        $statement->bindValue(":name", $name, SQLITE3_TEXT);
        $statement->bindValue(":tier", $tier, SQLITE3_TEXT);
        $statement->bindValue(":max_level", $maximumLevel, SQLITE3_INTEGER);
        $statement->bindValue(":trigger", $trigger, SQLITE3_TEXT);
        $statement->bindValue(":description", $description, SQLITE3_TEXT);
        $statement->bindValue(":settings", json_encode($settings, JSON_THROW_ON_ERROR), SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to persist enchantment definition: " . $this->connection->lastErrorMsg());
        }
    }

    public function setPlayerEnchantment(
        string $uuid,
        string $enchantmentId,
        int $level,
        string $equipmentSlot,
        int $maximumPerItem
    ) : void{
        if($uuid === "" || $enchantmentId === "" || $level < 1 || $maximumPerItem < 1 || !preg_match('/^[a-z_]{2,16}$/', $equipmentSlot)){
            throw new RuntimeException("Invalid player enchantment assignment");
        }
        if(!$this->connection->exec("BEGIN IMMEDIATE")){
            throw new RuntimeException("Unable to begin enchantment assignment transaction");
        }
        try{
            $definition = $this->connection->prepare("SELECT max_level FROM enchant_definitions WHERE enchant_id = :enchant");
            if($definition === false){
                throw new RuntimeException("Unable to prepare enchantment level validation");
            }
            $definition->bindValue(":enchant", $enchantmentId, SQLITE3_TEXT);
            $definitionResult = $definition->execute();
            $definitionRow = $definitionResult instanceof SQLite3Result ? $definitionResult->fetchArray(SQLITE3_ASSOC) : false;
            if(!is_array($definitionRow) || $level > (int) $definitionRow["max_level"]){
                throw new RuntimeException("Enchantment is unknown or the requested level exceeds its maximum");
            }

            $existing = $this->connection->prepare(
                "SELECT 1 FROM player_enchants WHERE uuid = :uuid AND enchant_id = :enchant AND equipment_slot = :slot LIMIT 1"
            );
            $count = $this->connection->prepare(
                "SELECT COUNT(*) AS total FROM player_enchants WHERE uuid = :uuid AND equipment_slot = :slot"
            );
            if($existing === false || $count === false){
                throw new RuntimeException("Unable to prepare enchantment assignment checks");
            }
            $existing->bindValue(":uuid", $uuid, SQLITE3_TEXT);
            $existing->bindValue(":enchant", $enchantmentId, SQLITE3_TEXT);
            $existing->bindValue(":slot", $equipmentSlot, SQLITE3_TEXT);
            $existingResult = $existing->execute();
            $alreadyAssigned = $existingResult instanceof SQLite3Result && $existingResult->fetchArray(SQLITE3_NUM) !== false;

            $count->bindValue(":uuid", $uuid, SQLITE3_TEXT);
            $count->bindValue(":slot", $equipmentSlot, SQLITE3_TEXT);
            $countResult = $count->execute();
            $countRow = $countResult instanceof SQLite3Result ? $countResult->fetchArray(SQLITE3_ASSOC) : false;
            $currentCount = is_array($countRow) ? (int) $countRow["total"] : 0;
            if(!$alreadyAssigned && $currentCount >= $maximumPerItem){
                throw new RuntimeException("This equipment slot has reached its enchantment limit");
            }

            $upsert = $this->connection->prepare(
                "INSERT INTO player_enchants(uuid, enchant_id, level, equipment_slot)
                 VALUES(:uuid, :enchant, :level, :slot)
                 ON CONFLICT(uuid, enchant_id, equipment_slot) DO UPDATE SET level = excluded.level"
            );
            if($upsert === false){
                throw new RuntimeException("Unable to prepare player enchantment upsert");
            }
            $upsert->bindValue(":uuid", $uuid, SQLITE3_TEXT);
            $upsert->bindValue(":enchant", $enchantmentId, SQLITE3_TEXT);
            $upsert->bindValue(":level", $level, SQLITE3_INTEGER);
            $upsert->bindValue(":slot", $equipmentSlot, SQLITE3_TEXT);
            if($upsert->execute() === false){
                throw new RuntimeException("Unable to assign player enchantment: " . $this->connection->lastErrorMsg());
            }
            if(!$this->connection->exec("COMMIT")){
                throw new RuntimeException("Unable to commit player enchantment assignment");
            }
        }catch(Throwable $exception){
            $this->connection->exec("ROLLBACK");
            throw $exception;
        }
    }

    public function getPlayerEnchantments(string $uuid, string $equipmentSlot) : array{
        $statement = $this->connection->prepare(
            "SELECT pe.enchant_id, pe.level, pe.equipment_slot, ed.display_name, ed.tier, ed.max_level
             FROM player_enchants pe
             INNER JOIN enchant_definitions ed ON ed.enchant_id = pe.enchant_id
             WHERE pe.uuid = :uuid AND pe.equipment_slot = :slot
             ORDER BY ed.tier DESC, ed.display_name ASC"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare player enchantment lookup");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":slot", $equipmentSlot, SQLITE3_TEXT);
        $result = $statement->execute();
        $rows = [];
        if($result instanceof SQLite3Result){
            while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function removePlayerEnchantment(string $uuid, string $enchantmentId, string $equipmentSlot) : bool{
        $statement = $this->connection->prepare(
            "DELETE FROM player_enchants WHERE uuid = :uuid AND enchant_id = :enchant AND equipment_slot = :slot"
        );
        if($statement === false){
            throw new RuntimeException("Unable to prepare player enchantment removal");
        }
        $statement->bindValue(":uuid", $uuid, SQLITE3_TEXT);
        $statement->bindValue(":enchant", $enchantmentId, SQLITE3_TEXT);
        $statement->bindValue(":slot", $equipmentSlot, SQLITE3_TEXT);
        if($statement->execute() === false){
            throw new RuntimeException("Unable to remove player enchantment");
        }
        return $this->connection->changes() > 0;
    }

    public function close() : void{
        $this->connection->close();
    }
}
