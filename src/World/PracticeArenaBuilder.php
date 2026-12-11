<?php
declare(strict_types=1);
namespace Network\Core\World;
use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\world\Position;
use pocketmine\world\World;
final class PracticeArenaBuilder{
    private static array $built=[];
    /** Coloured glass when the runtime exposes it; plain glass is the safe fallback. */
    private static function dyedGlass(DyeColor $color):Block{
        if(method_exists(VanillaBlocks::class,"STAINED_GLASS")){
            $block=VanillaBlocks::STAINED_GLASS();
            if(method_exists($block,"setColor")){$block->setColor($color);}
            return $block;
        }
        return VanillaBlocks::GLASS();
    }
    public static function buildPractice(World $world):Position{
        $spawn=$world->getSafeSpawn();$cx=(int)floor($spawn->x);$cz=(int)floor($spawn->z);$floor=(int)floor($spawn->y)-1;
        $key=$world->getFolderName().":practice";
        if(!isset(self::$built[$key])){
            // Concentric floor: blackstone edge, stone-brick ring, checkerboard interior, dark
            // prismarine centre square with a gold heart, so the 25x25 arena reads at a glance.
            for($x=-12;$x<=12;++$x){for($z=-12;$z<=12;++$z){
                $edge=abs($x)===12||abs($z)===12;
                $ring=abs($x)===11||abs($z)===11;
                $centre=abs($x)<=1&&abs($z)<=1;
                if($edge){$world->setBlockAt($cx+$x,$floor,$cz+$z,VanillaBlocks::POLISHED_BLACKSTONE());}
                elseif($ring){$world->setBlockAt($cx+$x,$floor,$cz+$z,VanillaBlocks::STONE_BRICKS());}
                elseif($centre){$world->setBlockAt($cx+$x,$floor,$cz+$z,($x===0&&$z===0)?VanillaBlocks::GOLD():VanillaBlocks::DARK_PRISMARINE());}
                else{$world->setBlockAt($cx+$x,$floor,$cz+$z,(($x+$z)&1)===0?VanillaBlocks::SMOOTH_STONE():VanillaBlocks::STONE_BRICKS());}
                if($edge){
                    // Glass walls with a light-blue coloured stripe on the middle row, gold rim on top.
                    $world->setBlockAt($cx+$x,$floor+1,$cz+$z,VanillaBlocks::GLASS());
                    $world->setBlockAt($cx+$x,$floor+2,$cz+$z,self::dyedGlass(DyeColor::LIGHT_BLUE()));
                    $world->setBlockAt($cx+$x,$floor+3,$cz+$z,VanillaBlocks::GLASS());
                    $world->setBlockAt($cx+$x,$floor+4,$cz+$z,VanillaBlocks::GOLD());
                }
            }}
            foreach([[-11,-11],[-11,11],[11,-11],[11,11]] as [$dx,$dz]){
                for($h=1;$h<=5;++$h){$world->setBlockAt($cx+$dx,$floor+$h,$cz+$dz,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
                $world->setBlockAt($cx+$dx,$floor+6,$cz+$dz,VanillaBlocks::GLOWSTONE());
            }
            // Centre marker: blackstone line with a gold heart.
            for($x=-3;$x<=3;++$x){$world->setBlockAt($cx+$x,$floor+1,$cz,$x===0?VanillaBlocks::GOLD():VanillaBlocks::POLISHED_BLACKSTONE());}
            // Distinct spawn pads at the north and south ends: gold border, glowstone heart.
            foreach([-9,9] as $padZ){
                for($x=-1;$x<=1;++$x){
                    for($z=-1;$z<=1;++$z){
                        $world->setBlockAt($cx+$x,$floor,$cz+$padZ+$z,($x===0&&$z===0)?VanillaBlocks::GLOWSTONE():VanillaBlocks::GOLD());
                    }
                }
            }
            self::$built[$key]=true;
        }
        return new Position($cx+0.5,$floor+1,$cz+0.5,$world);
    }
    public static function buildDerpArena(World $world,Vector3 $center):Position{
        $cx=(int)floor($center->x);$cz=(int)floor($center->z);$floor=(int)floor($center->y)-1;
        $key=$world->getFolderName().":derp";
        if(!isset(self::$built[$key])){
            // Dark checkerboard floor (polished blackstone / blackstone bricks), kept clear of the
            // derp cell (x -2..1, z -1..1) and the south gate (z +7, x -1..1), which stay exactly
            // as the derp mechanics expect them.
            for($x=-7;$x<=7;++$x){for($z=-7;$z<=7;++$z){$world->setBlockAt($cx+$x,$floor,$cz+$z,(($x+$z)&1)===0?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}}
            for($x=-7;$x<=7;++$x){for($z=-7;$z<=7;++$z){if(abs($x)===7||abs($z)===7){
                // Obsidian walls with a red glass stripe on the middle row (never on the south
                // gate wall) and a gold rim on top; gold caps on the four corners.
                $world->setBlockAt($cx+$x,$floor+1,$cz+$z,VanillaBlocks::OBSIDIAN());
                $world->setBlockAt($cx+$x,$floor+2,$cz+$z,$z===7?VanillaBlocks::OBSIDIAN():self::dyedGlass(DyeColor::RED()));
                $world->setBlockAt($cx+$x,$floor+3,$cz+$z,VanillaBlocks::OBSIDIAN());
                $world->setBlockAt($cx+$x,$floor+4,$cz+$z,VanillaBlocks::GOLD());
            }}}
            foreach([[-7,-7],[-7,7],[7,-7],[7,7]] as [$dx,$dz]){$world->setBlockAt($cx+$dx,$floor+5,$cz+$dz,VanillaBlocks::GLOWSTONE());}
            // Release pad at the south end, opposite the cell: gold border, glowstone heart.
            for($x=-1;$x<=1;++$x){
                for($z=4;$z<=6;++$z){
                    $world->setBlockAt($cx+$x,$floor,$cz+$z,($x===0&&$z===5)?VanillaBlocks::GLOWSTONE():VanillaBlocks::GOLD());
                }
            }
            // Centre marker on the floor beside the cell, clear of the spawn point.
            $world->setBlockAt($cx+3,$floor,$cz+3,VanillaBlocks::GOLD());
            $world->setBlockAt($cx+3,$floor,$cz-3,VanillaBlocks::GOLD());
            $world->setBlockAt($cx-4,$floor,$cz+3,VanillaBlocks::GOLD());
            $world->setBlockAt($cx-4,$floor,$cz-3,VanillaBlocks::GOLD());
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
