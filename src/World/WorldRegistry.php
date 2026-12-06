<?php

declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\world\World;
use pocketmine\world\WorldCreationOptions;
use pocketmine\world\generator\Flat;
use RuntimeException;

final class WorldRegistry{

    private const WORLD_KEYS = ["lobby", "practice", "factions", "bot-arena"];

    public function __construct(private Main $plugin){}

    public function getConfiguredWorlds() : array{
        $worlds = [];
        foreach(self::WORLD_KEYS as $key){
            $worlds[$key] = $this->getWorldName($key);
        }
        return $worlds;
    }

    public function getWorldName(string $key) : string{
        $name = $this->plugin->getConfig()->getNested("worlds." . $key);
        return is_string($name) && $name !== "" ? $name : $key;
    }

    public function getLoadedWorld(string $key) : ?World{
        return $this->plugin->getServer()->getWorldManager()->getWorldByName($this->getWorldName($key));
    }

    public function ensureLoaded(string $key) : World{
        $manager = $this->plugin->getServer()->getWorldManager();
        $name = $this->getWorldName($key);

        $world = $manager->getWorldByName($name);
        if($world !== null){
            return $world;
        }

        if(!$manager->isWorldGenerated($name)){
            $options = WorldCreationOptions::create()->setGeneratorClass(Flat::class);
            if(!$manager->generateWorld($name, $options, true)){
                throw new RuntimeException("Could not generate configured world: " . $name);
            }
        }

        if(!$manager->loadWorld($name)){
            throw new RuntimeException("Could not load configured world: " . $name);
        }

        $world = $manager->getWorldByName($name);
        if($world === null){
            throw new RuntimeException("World was not available after loading: " . $name);
        }
        return $world;
    }

    public function isLoaded(string $key) : bool{
        return $this->getLoadedWorld($key) !== null;
    }
}
