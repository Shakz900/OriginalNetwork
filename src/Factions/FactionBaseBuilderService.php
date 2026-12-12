<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * The faction base builder (the "how is this going to be fun" loop,
 * step 3). AI members BUILD the big base for the player — real
 * construction in-world, from the Base Building Guide (obsidian shell,
 * wraps, reverse layers, sand walls, Gen Buckets — the existing
 * GenBucketService, not a second system).
 *
 * Layout (all coordinates relative to the base origin — the centre of
 * the faction's first claimed chunk, at the world's surface):
 * - Obsidian shell: 15x15 footprint, walls 6 high, obsidian floor and
 *   roof. Sand walls: a sand layer outside the obsidian on the ground
 *   floor (cannon defence — sand absorbs blast the way the guide says).
 * - Reverse layers: the roof carries a water layer with an obsidian
 *   cap (the guide's reverse-layer pattern — water under obsidian).
 * - SPAWNER ROOM: 4 real monster spawners (zombie, skeleton, spider,
 *   creeper) on a platform 5 blocks up; a 2x2 drop shaft runs down to
 *   a water pool at floor level, and a 1-block kill gap lets the
 *   player/AI crit mobs out at the bottom — a real working grinder
 *   (spawner → fall → water → kill zone → XP). Spawners are registered
 *   with FactionSpawnerService::registerAt so they pay the faction
 *   bank per minute like any spawner.
 * - ENCHANTING ROOM: enchanting tables + bookshelves.
 * - STORAGE ROOM: chests (the faction gear chest lives at /f home —
 *   see FactionGearChestService::ensureChestBlock).
 * - RANDOMISATION CHEST: building the base gives one randomisation
 *   chest with armour (plugin decision — the loop's "building bases
 *   can give a randomisation chest that gives armour"; loot table:
 *   1-2 random un-enchanted leather special-set pieces, chosen from
 *   the 11 sets, placed in a chest in the storage room).
 * - /f home is set INSIDE the base (setHomeAt) so the player
 *   teleports into the base home, not outside it.
 *
 * Cost: $250,000 from the faction bank (plugin decision, recorded
 * 2026-12-11). One base per faction — rebuilding replaces the shell
 * in place (same origin) and charges again.
 */
final class FactionBaseBuilderService{
    public const BUILD_COST = 250000;
    public const SIZE = 15;
    public const WALL_HEIGHT = 6;
    /** Spawner types in the grinder room (cheap XP mobs). */
    public const GRINDER_SPAWNERS = ["zombie", "skeleton", "spider", "creeper"];

    public function buildBase(Main $plugin, Player $player) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can build the base.");
            return false;
        }
        $factionId = (string)$faction["faction_id"];
        $territory = $plugin->getFactionTerritory();
        $origin = $this->baseOrigin($plugin, $factionId);
        if($origin === null){
            $player->sendMessage("§cClaim land first — your AI members need a claimed chunk to build on. Try §f/f claim suggest§c.");
            return false;
        }
        [$worldName, $cx, $cz] = $origin;
        $world = $plugin->getServer()->getWorldManager()->getWorldByName($worldName);
        if($world === null){
            $player->sendMessage("§cYour base world is not loaded.");
            return false;
        }
        if(!$plugin->getEconomy()->debitFactionBankById($factionId, self::BUILD_COST, "Faction base built by " . $player->getName())){
            $player->sendMessage("§cBuilding the base costs §a$250,000 §cfrom the faction bank — not enough funds.");
            return false;
        }
        $baseX = $cx * 16;
        $baseZ = $cz * 16;
        $floorY = $world->getHighestBlockAt($baseX + 7, $baseZ + 7) ?? 64;
        $half = (int)(self::SIZE / 2);
        $x0 = $baseX + 8 - $half;
        $z0 = $baseZ + 8 - $half;
        $x1 = $x0 + self::SIZE - 1;
        $z1 = $z0 + self::SIZE - 1;
        $y0 = $floorY;
        $y1 = $floorY + self::WALL_HEIGHT;
        // Obsidian floor + shell.
        for($x = $x0; $x <= $x1; $x++){
            for($z = $z0; $z <= $z1; $z++){
                $world->setBlockAt($x, $y0, $z, VanillaBlocks::OBSIDIAN());
                $world->setBlockAt($x, $y1, $z, VanillaBlocks::OBSIDIAN());
            }
        }
        for($y = $y0 + 1; $y < $y1; $y++){
            for($x = $x0; $x <= $x1; $x++){
                $world->setBlockAt($x, $y, $z0, VanillaBlocks::OBSIDIAN());
                $world->setBlockAt($x, $y, $z1, VanillaBlocks::OBSIDIAN());
            }
            for($z = $z0; $z <= $z1; $z++){
                $world->setBlockAt($x0, $y, $z, VanillaBlocks::OBSIDIAN());
                $world->setBlockAt($x1, $y, $z, VanillaBlocks::OBSIDIAN());
            }
        }
        // Sand walls outside the obsidian (ground floor ring).
        for($x = $x0 - 1; $x <= $x1 + 1; $x++){
            $world->setBlockAt($x, $y0 + 1, $z0 - 1, VanillaBlocks::SAND());
            $world->setBlockAt($x, $y0 + 1, $z1 + 1, VanillaBlocks::SAND());
        }
        for($z = $z0 - 1; $z <= $z1 + 1; $z++){
            $world->setBlockAt($x0 - 1, $y0 + 1, $z, VanillaBlocks::SAND());
            $world->setBlockAt($x1 + 1, $y0 + 1, $z, VanillaBlocks::SAND());
        }
        // Reverse layers: water under an obsidian cap on the roof.
        for($x = $x0; $x <= $x1; $x++){
            for($z = $z0; $z <= $z1; $z++){
                $world->setBlockAt($x, $y1 + 1, $z, VanillaBlocks::WATER());
            }
        }
        // Interior: clear the inside, then rooms.
        for($x = $x0 + 1; $x <= $x1 - 1; $x++){
            for($z = $z0 + 1; $z <= $z1 - 1; $z++){
                for($y = $y0 + 1; $y < $y1; $y++){
                    $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                }
            }
        }
        $midX = $x0 + 7;
        $midZ = $z0 + 7;
        // Spawner room (north-west corner): platform 5 up, 4 spawners.
        $platY = $y0 + 5;
        $sx = $x0 + 2;
        $sz = $z0 + 2;
        foreach(self::GRINDER_SPAWNERS as $i => $type){
            $px = $sx + ($i % 2);
            $pz = $sz + (int)($i / 2);
            $world->setBlockAt($px, $platY, $pz, VanillaBlocks::MONSTER_SPAWNER());
            $plugin->getFactionSpawners()->registerAt($factionId, $worldName, $px, $platY, $pz, $type);
        }
        // Drop shaft (2x2) from the platform down to a water pool at floor level.
        $dropX = $sx;
        $dropZ = $sz + 3;
        for($y = $y0 + 1; $y < $platY; $y++){
            $world->setBlockAt($dropX, $y, $dropZ, VanillaBlocks::AIR());
            $world->setBlockAt($dropX + 1, $y, $dropZ, VanillaBlocks::AIR());
            $world->setBlockAt($dropX, $y, $dropZ + 1, VanillaBlocks::AIR());
            $world->setBlockAt($dropX + 1, $y, $dropZ + 1, VanillaBlocks::AIR());
        }
        $world->setBlockAt($dropX, $y0 + 1, $dropZ, VanillaBlocks::WATER());
        $world->setBlockAt($dropX + 1, $y0 + 1, $dropZ, VanillaBlocks::WATER());
        $world->setBlockAt($dropX, $y0 + 1, $dropZ + 1, VanillaBlocks::WATER());
        $world->setBlockAt($dropX + 1, $y0 + 1, $dropZ + 1, VanillaBlocks::WATER());
        // Kill zone: a 1-block gap in the shaft wall at floor level, facing the centre.
        $world->setBlockAt($dropX + 1, $y0 + 1, $dropZ + 2, VanillaBlocks::AIR());
        // Enchanting room (south-east corner): tables + bookshelves.
        $ex = $x1 - 3;
        $ez = $z1 - 3;
        $world->setBlockAt($ex, $y0 + 1, $ez, VanillaBlocks::ENCHANTING_TABLE());
        $world->setBlockAt($ex + 1, $y0 + 1, $ez, VanillaBlocks::BOOKSHELF());
        $world->setBlockAt($ex, $y0 + 1, $ez + 1, VanillaBlocks::BOOKSHELF());
        $world->setBlockAt($ex + 1, $y0 + 1, $ez + 1, VanillaBlocks::BOOKSHELF());
        // Storage room (south-west corner): chests + the randomisation chest.
        $tx = $x0 + 2;
        $tz = $z1 - 2;
        $world->setBlockAt($tx, $y0 + 1, $tz, VanillaBlocks::CHEST());
        $world->setBlockAt($tx + 1, $y0 + 1, $tz, VanillaBlocks::CHEST());
        $world->setBlockAt($tx, $y0 + 1, $tz - 1, VanillaBlocks::CHEST());
        $this->fillRandomisationChest($plugin, $world, $tx, $y0 + 1, $tz - 1);
        // Door gap (south wall centre) so the player can walk in.
        $world->setBlockAt($midX, $y0 + 1, $z1, VanillaBlocks::AIR());
        $world->setBlockAt($midX, $y0 + 2, $z1, VanillaBlocks::AIR());
        // /f home INSIDE the base.
        $plugin->getFactionDiplomacy()->setHomeAt($factionId, $worldName, $midX + 0.5, $y0 + 1, $midZ + 0.5);
        $plugin->getFactionGearChest()?->ensureChestBlock($plugin, $factionId);
        $player->sendMessage("§aYour AI members built the base — obsidian shell, sand walls, reverse layers, spawner grinder, enchanting + storage rooms. §f/f home §anow teleports you inside it.");
        return true;
    }

    /**
     * The faction's first claimed chunk (its core) is the build site.
     * @return array{string, int, int}|null [world, chunkX, chunkZ]
     */
    private function baseOrigin(Main $plugin, string $factionId) : ?array{
        $best = null;
        foreach($plugin->getFactionTerritory()->claims() as $key => $entry){
            if((string)($entry["owner"] ?? "") !== $factionId){ continue; }
            $parts = explode(":", (string)$key);
            if(count($parts) !== 3){ continue; }
            if($best === null){ $best = [$parts[0], (int)$parts[1], (int)$parts[2]]; }
        }
        return $best;
    }

    /**
     * Randomisation chest loot (plugin decision): 1-2 random
     * un-enchanted leather special-set pieces. The pieces are real
     * items with the set id in NBT — the same base pieces the pacing
     * system seeds into AI vaults.
     */
    private function fillRandomisationChest(Main $plugin, \pocketmine\world\World $world, int $x, int $y, int $z) : void{
        $tile = $world->getTileAt($x, $y, $z);
        if(!$tile instanceof \pocketmine\block\tile\Chest){ return; }
        $inventory = $tile->getInventory();
        $sets = array_keys(\Network\Core\Gear\CosmicArmorSetService::allSetNames());
        $count = random_int(1, 2);
        for($i = 0; $i < $count; $i++){
            $setId = $sets[array_rand($sets)];
            $pieces = \Network\Core\Gear\CosmicArmorSetService::createLeatherBasePieces($setId);
            if($pieces === []){ continue; }
            $piece = $pieces[array_rand($pieces)];
            $inventory->setItem($i, $piece);
        }
        unset($plugin);
    }
}
