<?php

declare(strict_types=1);

/**
 * Minimal PocketMine stand-ins so tests/run.php can exercise Player-taking
 * service methods (titles, sounds, XP, messages) without a Bedrock server.
 *
 * Each stub is guarded by class_exists(..., false): if the real PocketMine
 * class is ever loaded first, the stub is skipped and the real class wins.
 * Only the methods services under test actually call are stubbed.
 */

namespace pocketmine\entity{
    if(!class_exists(ExperienceManager::class, false)){
        /**
         * Stub mirroring Axolotl 5.51.3 pocketmine\entity\ExperienceManager:
         * the real Player has no addXp()/addXpLevels() — XP goes through
         * $player->getXpManager(). Levels are tracked on the stub Player.
         */
        final class ExperienceManager{
            public function __construct(private \pocketmine\player\Player $player){}
            public function getXpLevel() : int{ return $this->player->xpLevels; }
            public function addXpLevels(int $amount, bool $playSound = true) : bool{
                $this->player->xpLevels += $amount;
                return true;
            }
            public function addXp(int $amount, bool $playSound = true) : bool{
                // Stub: XP points are not converted to levels here; the
                // production code only needs the call to succeed.
                return true;
            }
        }
    }
}

namespace pocketmine\player{
    if(!class_exists(Player::class, false)){
        final class Player{
            /** @var list<string> */
            public array $messages = [];
            /** @var list<array{title:string, subtitle:string}> */
            public array $titles = [];
            public int $xpLevels = 0;
            private \pocketmine\world\World $world;
            private ?\pocketmine\entity\ExperienceManager $xpManager = null;

            public function __construct(private string $uuid, private string $name){
                $this->world = new \pocketmine\world\World();
            }

            /** @return object{toString(): string} */
            public function getUniqueId() : object{
                $uuid = $this->uuid;
                return new class($uuid){
                    public function __construct(private string $uuid){}
                    public function toString() : string{ return $this->uuid; }
                };
            }

            public function getName() : string{ return $this->name; }
            public function sendMessage(string $message) : void{ $this->messages[] = $message; }
            public function sendTitle(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1) : void{
                $this->titles[] = ["title" => $title, "subtitle" => $subtitle];
            }
            public function getXpManager() : \pocketmine\entity\ExperienceManager{
                return $this->xpManager ??= new \pocketmine\entity\ExperienceManager($this);
            }
            public function getWorld() : \pocketmine\world\World{ return $this->world; }
            public function getPosition() : \pocketmine\world\Position{ return new \pocketmine\world\Position(); }
        }
    }
}

namespace pocketmine\world{
    if(!class_exists(World::class, false)){
        final class World{
            /** @var list<array{position:string, sound:string}> */
            public array $sounds = [];
            public function addSound(mixed $position, mixed $sound) : void{
                $this->sounds[] = ["position" => is_object($position) ? $position::class : gettype($position), "sound" => is_object($sound) ? $sound::class : gettype($sound)];
            }
        }
    }

    if(!class_exists(Position::class, false)){
        final class Position{}
    }
}

namespace pocketmine\player\chat{
    if(!interface_exists(ChatFormatter::class, false)){
        interface ChatFormatter{
            public function format(string $username, string $message) : mixed;
        }
    }
}

namespace pocketmine\world\sound{
    if(!class_exists(XpLevelUpSound::class, false)){
        final class XpLevelUpSound{
            public function __construct(private int $xpLevel = 1){}
            public function getXpLevel() : int{ return $this->xpLevel; }
        }
    }
}
