<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;

/**
 * Warzone-Edge Derp builder — translates Shaakir's WorldEdit reference
 * script into the plugin's own structure builder (no WorldEdit required).
 *
 * plan() is pure: it returns a list of [x, y, z, block-key] placements
 * that tests can verify without a server. apply() writes a plan into a
 * real world. Block keys: obsidian, air, water, sign, tripwire,
 * fence_gate_open, cobweb.
 *
 * Translation of the reference script (pos1/pos2 unknown, so the spec
 * text governs):
 *   11x11 obsidian, 18 up + 50 down, hollowed 1 in  -> 11x11 shell,
 *   5x5 hollow shaft, walls 3 thick, tower G..G+18, shaft to G-50.
 *   5x5 top, 16 up, set air                          -> roof opening.
 *   shift 17 u, set cobweb                           -> cobweb ring at
 *   the lip (G+17, shaft outer ring; centre 3x3 stays open).
 *   shift 50 d, 5x5, set water                      -> water at G-50.
 *   shift 1 u, set signs                            -> signs at G-51,
 *   directly under the water (the script's selection origin is 1 above
 *   the water; the spec text says the water is "suspended by signs").
 *   shift 8 u, set tripwire                         -> string at G-42.
 *   shift 12 u, set oak_fence_gate[open=true]       -> open gates G-38.
 *   safe-room (script's last block): walls obsidian, hollowed, on the
 *   base side of the shaft, interior 5x3x3 at chamber level, with the
 *   1-high slit through the shared wall.
 *
 * Faction dressing: the roof ring carries the owning faction's colour
 * (dyed glass caps on the four roof corners + a wool doormat at the
 * Warzone-side foot of the tower), so each derp is visibly its faction's
 * — a player in the Warzone can tell whose derp it is at a glance.
 * The colour comes from FactionCampaignService::factionColor($index)
 * (same palette as the base derps).
 */
final class DerpBuilder{
    /**
     * @param int $factionIndex the faction's index in the campaign roster
     *                          (0-19); drives the glass/wool dressing colour.
     * @return array<int, array{int, int, int, string}> [x, y, z, block-key]
     */
    public static function plan(int $cx, int $cz, int $fx, int $fz, int $groundY, int $factionIndex): array{
        $plan = [];
        $half = (int)(DerpRules::SHELL_SIZE / 2);
        $shaftHalf = (int)(DerpRules::SHAFT_SIZE / 2);
        $waterY = DerpRules::waterY($groundY);
        $roofY = DerpRules::roofY($groundY);

        // Shell: 11x11 obsidian from the water floor up to the roof.
        for($x = $cx - $half; $x <= $cx + $half; ++$x){
            for($z = $cz - $half; $z <= $cz + $half; ++$z){
                for($y = $waterY; $y <= $roofY; ++$y){
                    $plan[] = [$x, $y, $z, "obsidian"];
                }
            }
        }
        // Hollow shaft: 5x5 air from the water up to the roof.
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                for($y = $waterY; $y <= $roofY; ++$y){
                    $plan[] = [$x, $y, $z, "air"];
                }
            }
        }
        // Signs under the water (the water is suspended by them).
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                $plan[] = [$x, DerpRules::signY($groundY), $z, "sign"];
            }
        }
        // Water layer at the bottom of the shaft.
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                $plan[] = [$x, $waterY, $z, "water"];
            }
        }
        // Tripwire (string) layer 8 above the water.
        $tripY = DerpRules::tripwireY($groundY);
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                $plan[] = [$x, $tripY, $z, "tripwire"];
            }
        }
        // Open oak fence gates 12 above the water.
        $fenceY = DerpRules::fenceY($groundY);
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                $plan[] = [$x, $fenceY, $z, "fence_gate_open"];
            }
        }
        // Cobweb ring at the lip (one below the roof, shaft outer ring only).
        $lipY = $roofY - 1;
        for($x = $cx - $shaftHalf; $x <= $cx + $shaftHalf; ++$x){
            for($z = $cz - $shaftHalf; $z <= $cz + $shaftHalf; ++$z){
                $onRing = $x === $cx - $shaftHalf || $x === $cx + $shaftHalf || $z === $cz - $shaftHalf || $z === $cz + $shaftHalf;
                if($onRing){ $plan[] = [$x, $lipY, $z, "cobweb"]; }
            }
        }
        // Safe-room: obsidian box on the base side, interior 5x3x3.
        [$rMinX, $rMaxX, $rMinY, $rMaxY, $rMinZ, $rMaxZ] = DerpRules::safeRoomBounds($cx, $cz, $fx, $fz, $groundY);
        for($x = $rMinX - 1; $x <= $rMaxX + 1; ++$x){
            for($z = $rMinZ - 1; $z <= $rMaxZ + 1; ++$z){
                for($y = $rMinY - 1; $y <= $rMaxY + 1; ++$y){
                    $plan[] = [$x, $y, $z, "obsidian"];
                }
            }
        }
        for($x = $rMinX; $x <= $rMaxX; ++$x){
            for($z = $rMinZ; $z <= $rMaxZ; ++$z){
                for($y = $rMinY; $y <= $rMaxY; ++$y){
                    $plan[] = [$x, $y, $z, "air"];
                }
            }
        }
        // Slit through the shared wall (1 high, 3 wide, 4 deep).
        foreach(DerpRules::slitCells($cx, $cz, $fx, $fz, $groundY) as [$sx, $sy, $sz]){
            $plan[] = [$sx, $sy, $sz, "air"];
        }
        // Faction dressing: dyed glass caps on the four roof corners.
        foreach([[-$half, -$half], [-$half, $half], [$half, -$half], [$half, $half]] as [$dx, $dz]){
            $plan[] = [$cx + $dx, $roofY + 1, $cz + $dz, "glass:" . $factionIndex];
        }
        // Wool doormat at the Warzone-side foot of the tower (ground level).
        $px = -$fz; $pz = $fx;
        foreach([-1, 0, 1] as $offset){
            $plan[] = [$cx + $fx * ($half + 1) + $px * $offset, $groundY + 1, $cz + $fz * ($half + 1) + $pz * $offset, "wool:" . $factionIndex];
        }
        return $plan;
    }

    /** Count placements of one block key in a plan (tests + rebuild checks). */
    public static function countBlocks(array $plan, string $key): int{
        $count = 0;
        foreach($plan as [$x, $y, $z, $block]){
            if($block === $key){ ++$count; }
        }
        return $count;
    }

    /** Find the planned block at one position ("air" when the plan leaves it untouched). */
    public static function blockAt(array $plan, int $x, int $y, int $z): string{
        // Later placements win (the plan is written in build order).
        $found = "untouched";
        foreach($plan as [$px, $py, $pz, $block]){
            if($px === $x && $py === $y && $pz === $z){ $found = $block; }
        }
        return $found;
    }

    /** Write a plan into a real world. */
    public static function apply(World $world, array $plan): void{
        foreach($plan as [$x, $y, $z, $key]){
            $world->setBlockAt($x, $y, $z, self::resolveBlock($key));
        }
    }

    /** Resolve a plan block key to a real block (with API fallbacks). */
    public static function resolveBlock(string $key): \pocketmine\block\Block{
        if(str_starts_with($key, "glass:")){
            // Same palette + guard pattern as FactionCampaignService::dyedGlass.
            if(method_exists(VanillaBlocks::class, "STAINED_GLASS")){
                $block = VanillaBlocks::STAINED_GLASS();
                if(method_exists($block, "setColor")){ $block->setColor(self::paletteColor((int)substr($key, 6))); }
                return $block;
            }
            return VanillaBlocks::GLASS();
        }
        if(str_starts_with($key, "wool:")){
            // Same palette + guard pattern as FactionCampaignService::dyedWool.
            if(method_exists(VanillaBlocks::class, "WOOL")){
                $block = VanillaBlocks::WOOL();
                if(method_exists($block, "setColor")){ $block->setColor(self::paletteColor((int)substr($key, 5))); }
                return $block;
            }
            return VanillaBlocks::GOLD();
        }
        return match($key){
            "obsidian" => VanillaBlocks::OBSIDIAN(),
            "water" => VanillaBlocks::WATER(),
            "cobweb" => VanillaBlocks::COBWEB(),
            "sign" => method_exists(VanillaBlocks::class, "OAK_SIGN") ? VanillaBlocks::OAK_SIGN() : VanillaBlocks::AIR(),
            // Tripwire (string) and open fence gates are the visible
            // obstacle layers; if the server API lacks them, fall back to
            // cobweb / iron bars so the layer still exists physically.
            "tripwire" => method_exists(VanillaBlocks::class, "TRIPWIRE") ? VanillaBlocks::TRIPWIRE() : VanillaBlocks::COBWEB(),
            "fence_gate_open" => method_exists(VanillaBlocks::class, "OAK_FENCE_GATE")
                ? VanillaBlocks::OAK_FENCE_GATE()->setOpen(true)
                : VanillaBlocks::IRON_BARS(),
            default => VanillaBlocks::AIR(),
        };
    }

    /**
     * Faction colour palette — identical order to
     * FactionCampaignService::factionColor() so a derp's glass/wool matches
     * its faction's base dressing. $index is the faction's index in the
     * campaign roster (0-19).
     */
    public static function paletteColor(int $index): \pocketmine\block\utils\DyeColor{
        $colors = [
            \pocketmine\block\utils\DyeColor::RED(),
            \pocketmine\block\utils\DyeColor::YELLOW(),
            \pocketmine\block\utils\DyeColor::PURPLE(),
            \pocketmine\block\utils\DyeColor::LIGHT_BLUE(),
            \pocketmine\block\utils\DyeColor::LIME(),
            \pocketmine\block\utils\DyeColor::ORANGE(),
            \pocketmine\block\utils\DyeColor::MAGENTA(),
            \pocketmine\block\utils\DyeColor::CYAN(),
            \pocketmine\block\utils\DyeColor::BLUE(),
            \pocketmine\block\utils\DyeColor::GREEN(),
            \pocketmine\block\utils\DyeColor::PINK(),
            \pocketmine\block\utils\DyeColor::WHITE(),
            \pocketmine\block\utils\DyeColor::GRAY(),
            \pocketmine\block\utils\DyeColor::LIGHT_GRAY(),
            \pocketmine\block\utils\DyeColor::BROWN(),
            \pocketmine\block\utils\DyeColor::BLACK(),
            \pocketmine\block\utils\DyeColor::RED(),
            \pocketmine\block\utils\DyeColor::YELLOW(),
            \pocketmine\block\utils\DyeColor::PURPLE(),
            \pocketmine\block\utils\DyeColor::LIGHT_BLUE(),
        ];
        return $colors[$index % count($colors)];
    }
}
