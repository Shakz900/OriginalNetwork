<?php
declare(strict_types=1);
namespace Network\Core\World;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\world\Position;
use pocketmine\world\World;
final class PracticeArenaBuilder{
    private static array $built=[];
    public static function buildPractice(World $world):Position{
        $spawn=$world->getSafeSpawn();$cx=(int)floor($spawn->x);$cz=(int)floor($spawn->z);$floor=(int)floor($spawn->y)-1;
        $key=$world->getFolderName().":practice";
        if(!isset(self::$built[$key])){
            for($x=-12;$x<=12;++$x){for($z=-12;$z<=12;++$z){$edge=abs($x)===12||abs($z)===12;$world->setBlockAt($cx+$x,$floor,$cz+$z,$edge?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::SMOOTH_STONE());if($edge){for($h=1;$h<=3;++$h){$world->setBlockAt($cx+$x,$floor+$h,$cz+$z,VanillaBlocks::GLASS());}}}}
            foreach([[-11,-11],[-11,11],[11,-11],[11,11]] as [$dx,$dz]){for($h=1;$h<=5;++$h){$world->setBlockAt($cx+$dx,$floor+$h,$cz+$dz,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}}
            for($x=-3;$x<=3;++$x){$world->setBlockAt($cx+$x,$floor+1,$cz,VanillaBlocks::POLISHED_BLACKSTONE());}
            self::$built[$key]=true;
        }
        return new Position($cx+0.5,$floor+1,$cz+0.5,$world);
    }
    public static function buildDerpArena(World $world,Vector3 $center):Position{
        $cx=(int)floor($center->x);$cz=(int)floor($center->z);$floor=(int)floor($center->y)-1;
        $key=$world->getFolderName().":derp";
        if(!isset(self::$built[$key])){
            for($x=-7;$x<=7;++$x){for($z=-7;$z<=7;++$z){$world->setBlockAt($cx+$x,$floor,$cz+$z,VanillaBlocks::POLISHED_BLACKSTONE());}}
            for($x=-7;$x<=7;++$x){for($z=-7;$z<=7;++$z){if(abs($x)===7||abs($z)===7){for($h=1;$h<=3;++$h){$world->setBlockAt($cx+$x,$floor+$h,$cz+$z,VanillaBlocks::OBSIDIAN());}}}}
            for($gx=-1;$gx<=1;++$gx){for($h=1;$h<=2;++$h){$world->setBlockAt($cx+$gx,$floor+$h,$cz+7,VanillaBlocks::AIR());}}
            for($x=-2;$x<=1;++$x){for($z=-1;$z<=1;++$z){$perimeter=($x===-2||$x===1||$z===-1||$z===1);if($perimeter){for($h=1;$h<=2;++$h){$world->setBlockAt($cx+$x,$floor+$h,$cz+$z,VanillaBlocks::OBSIDIAN());}}}}
            for($x=-2;$x<=1;++$x){$world->setBlockAt($cx+$x,$floor+3,$cz,VanillaBlocks::OBSIDIAN());}
            for($x=-1;$x<=0;++$x){$world->setBlockAt($cx+$x,$floor+1,$cz,VanillaBlocks::AIR());$world->setBlockAt($cx+$x,$floor+2,$cz,VanillaBlocks::AIR());}
            self::$built[$key]=true;
        }
        return new Position($cx-0.25,$floor+1,$cz+0.5,$world);
    }
    public static function getDerpCenter(World $world):Vector3{
        $spawn=$world->getSpawnLocation();return new Vector3($spawn->x+64,$spawn->y,$spawn->z);
    }
}
