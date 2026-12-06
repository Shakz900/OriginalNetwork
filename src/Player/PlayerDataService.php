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

    public function getPracticeSummary(Player $player) : array{
        return $this->database->getPracticeProfile($player->getUniqueId()->toString());
    }
}
