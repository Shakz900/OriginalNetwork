<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;
use pocketmine\player\Player;

final class PlayerDataService{

    public function __construct(private Database $database){}

    public function load(Player $player) : void{
        $this->database->touchPlayer(
            $player->getUniqueId()->toString(),
            $player->getName()
        );
    }

    /** True once the player has a row in the players table (created by load() on join). */
    public function hasRecord(string $uuid) : bool{
        return $this->database->hasPlayer($uuid);
    }

    /** Unix timestamp of the last daily /kit starter claim, 0 if never claimed. */
    public function getKitClaimedAt(string $uuid) : int{
        return $this->database->getKitClaimedAt($uuid);
    }

    public function setKitClaimedAt(string $uuid, int $claimedAt) : void{
        $this->database->setKitClaimedAt($uuid, $claimedAt);
    }

    public function getPracticeSummary(Player $player) : array{
        return $this->database->getPracticeProfile($player->getUniqueId()->toString());
    }

    // -- Ranks / quests / kits / settings (thin pass-throughs to Database) ----

    /** @return array{rank:string, reclaim_season:string, reclaim_tier:int, rank_quest_json:string} */
    public function getPlayerRank(string $uuid) : array{
        return $this->database->getPlayerRank($uuid);
    }

    public function getQuestTokens(string $uuid) : int{
        return $this->database->getQuestTokens($uuid);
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
        return PlayerSettingsService::decode($this->database->getSettingsJson($uuid));
    }
}
