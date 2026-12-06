<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\Position;

final class PlayerStateSnapshot{

    private function __construct(
        private readonly Position $position,
        private readonly array $inventory,
        private readonly array $armor,
        private readonly array $offhand,
        private readonly int $heldItemIndex,
        private readonly float $health,
        private readonly int $maxHealth,
        private readonly GameMode $gameMode,
        private readonly float $food,
        private readonly float $saturation
    ){}

    public static function capture(Player $player) : self{
        return new self(
            clone $player->getPosition(),
            $player->getInventory()->getContents(),
            $player->getArmorInventory()->getContents(),
            $player->getOffHandInventory()->getContents(),
            $player->getInventory()->getHeldItemIndex(),
            $player->getHealth(),
            $player->getMaxHealth(),
            $player->getGamemode(),
            $player->getHungerManager()->getFood(),
            $player->getHungerManager()->getSaturation()
        );
    }

    public function getPosition() : Position{
        return clone $this->position;
    }

    public function restore(Player $player) : void{
        if(!$player->isConnected()){
            return;
        }

        $player->getInventory()->setContents($this->inventory);
        $player->getArmorInventory()->setContents($this->armor);
        $player->getOffHandInventory()->setContents($this->offhand);
        $player->getInventory()->setHeldItemIndex($this->heldItemIndex);
        $player->setGamemode($this->gameMode);
        $player->setMaxHealth($this->maxHealth);
        $player->setHealth(min($this->health, (float) $this->maxHealth));
        $player->getHungerManager()->setFood($this->food);
        $player->getHungerManager()->setSaturation($this->saturation);
        $player->teleport($this->position);
    }
}
