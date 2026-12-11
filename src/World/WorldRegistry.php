<?php

declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;
use pocketmine\world\WorldCreationOptions;
use pocketmine\world\generator\Flat;
use RuntimeException;

final class WorldRegistry{

    private const WORLD_KEYS = ["lobby", "practice", "factions", "bot-arena", "end"];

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
        if($key === "lobby"){
            $this->ensureLobbySpawnPad($world);
        }
        return $world;
    }

    /**
     * The lobby is a Flat world, so it already has a floor — this only guarantees a safe spawn
     * pad if the world ever loads as a void. It fills air only, so existing lobby builds are
     * never overwritten, and world loading itself is untouched.
     */
    private function ensureLobbySpawnPad(World $world) : void{
        $spawn = $world->getSpawnLocation();
        $cx = (int) floor($spawn->x);
        $cz = (int) floor($spawn->z);
        $floor = (int) floor($spawn->y) - 1;
        $airId = VanillaBlocks::AIR()->getTypeId();
        for($x = -3; $x <= 3; ++$x){
            for($z = -3; $z <= 3; ++$z){
                if($world->getBlockAt($cx + $x, $floor, $cz + $z)->getTypeId() === $airId){
                    $world->setBlockAt($cx + $x, $floor, $cz + $z, VanillaBlocks::STONE_BRICKS());
                }
            }
        }
        foreach([[-3, -3], [-3, 3], [3, -3], [3, 3]] as [$dx, $dz]){
            if($world->getBlockAt($cx + $dx, $floor + 1, $cz + $dz)->getTypeId() === $airId){
                $world->setBlockAt($cx + $dx, $floor + 1, $cz + $dz, VanillaBlocks::GLOWSTONE());
            }
        }
    }

    public function isLoaded(string $key) : bool{
        return $this->getLoadedWorld($key) !== null;
    }
}
