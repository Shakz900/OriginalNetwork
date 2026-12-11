<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;
use pocketmine\player\Player;

/**
 * Real player-profile authority (audit area 3): one in-memory profile per
 * online player, seeded from the Database on join and kept in sync by the
 * setters below. The wallet is deliberately NOT cached here — EconomyService
 * is the only wallet authority (see AGENTS.md: no second economy authority).
 * Profiles are dropped on quit so a stale cache can never outlive a session.
 */
final class PlayerDataService{

    /** @var array<string, array{rank:string, quest_tokens:int, settings:array<string, mixed>, kit_claimed_at:int, loaded_at:int}> */
    private array $profiles = [];

    public function __construct(private Database $database){}

    /**
     * Load (or reload) a player's profile into the cache. Returns true when
     * this is the player's first ever join (no row existed before the call),
     * so the caller can grant one-time first-join rewards exactly once.
     */
    public function load(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $firstTime = !$this->database->hasPlayer($uuid);
        $this->database->touchPlayer($uuid, $player->getName());
        $this->profiles[$uuid] = $this->readProfile($uuid);
        return $firstTime;
    }

    /** Drop the cached profile (call on quit). The DB row stays. */
    public function forget(string $uuid) : void{
        unset($this->profiles[$uuid]);
    }

    /** Cached profile, or a fresh DB read when the player is not cached. */
    public function getProfile(string $uuid) : array{
        return $this->profiles[$uuid] ?? $this->readProfile($uuid);
    }

    public function isLoaded(string $uuid) : bool{
        return isset($this->profiles[$uuid]);
    }

    /** True once the player has a row in the players table (created by load() on join). */
    public function hasRecord(string $uuid) : bool{
        return $this->database->hasPlayer($uuid);
    }

    /** Unix timestamp of the last daily /kit starter claim, 0 if never claimed. */
    public function getKitClaimedAt(string $uuid) : int{
        return $this->profiles[$uuid]["kit_claimed_at"] ?? $this->database->getKitClaimedAt($uuid);
    }

    public function setKitClaimedAt(string $uuid, int $claimedAt) : void{
        $this->database->setKitClaimedAt($uuid, $claimedAt);
        if(isset($this->profiles[$uuid])){ $this->profiles[$uuid]["kit_claimed_at"] = $claimedAt; }
    }

    public function getPracticeSummary(Player $player) : array{
        return $this->database->getPracticeProfile($player->getUniqueId()->toString());
    }

    // -- Ranks / quests / kits / settings -----------------------------------

    /** @return array{rank:string, reclaim_season:string, reclaim_tier:int, rank_quest_json:string} */
    public function getPlayerRank(string $uuid) : array{
        return $this->profiles[$uuid]["rank"] ?? $this->database->getPlayerRank($uuid);
    }

    public function getQuestTokens(string $uuid) : int{
        return $this->profiles[$uuid]["quest_tokens"] ?? $this->database->getQuestTokens($uuid);
    }

    /** Refresh the cached quest-token count after a grant/spend. */
    public function refreshQuestTokens(string $uuid) : void{
        if(isset($this->profiles[$uuid])){ $this->profiles[$uuid]["quest_tokens"] = $this->database->getQuestTokens($uuid); }
    }

    /** @return list<array{quest_id:string, progress:int, claimed:int}> */
    public function getDailyQuests(string $uuid, string $day) : array{
        return $this->database->getDailyQuests($uuid, $day);
    }

    /** @return array<string, array<string, mixed>> kit id => unlock row. */
    public function getKitUnlocks(string $uuid) : array{
        $rows = [];
        foreach($this->database->getKitUnlocks($uuid) as $row){
            $rows[$row["kit_id"]] = $row;
        }
        return $rows;
    }

    /** @return array<string, mixed> */
    public function getSettings(string $uuid) : array{
        return $this->profiles[$uuid]["settings"] ?? PlayerSettingsService::decode($this->database->getSettingsJson($uuid));
    }

    /** @return array{rank:string, quest_tokens:int, settings:array<string, mixed>, kit_claimed_at:int, loaded_at:int} */
    private function readProfile(string $uuid) : array{
        return [
            "rank" => $this->database->getPlayerRank($uuid),
            "quest_tokens" => $this->database->getQuestTokens($uuid),
            "settings" => PlayerSettingsService::decode($this->database->getSettingsJson($uuid)),
            "kit_claimed_at" => $this->database->getKitClaimedAt($uuid),
            "loaded_at" => time(),
        ];
    }
}
