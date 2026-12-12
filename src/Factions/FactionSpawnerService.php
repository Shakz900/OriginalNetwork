<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use RuntimeException;

final class FactionSpawnerService extends Task{
    /**
     * Wiki Spawner page: type => [value ($), points, hp, xp].
     * xp is an int, or a "min-max" string where the wiki gives a range.
     * @var array<string, array{value:int, points:int, hp:int, xp:int|string}>
     */
    public const MOB_TYPES = [
        "bat" => ["value" => 3000000, "points" => 9, "hp" => 6, "xp" => 0],
        "blaze" => ["value" => 390000, "points" => 6, "hp" => 20, "xp" => 13],
        "cave_spider" => ["value" => 90000, "points" => 4, "hp" => 12, "xp" => 5],
        "chicken" => ["value" => 65000, "points" => 3, "hp" => 4, "xp" => "1-3"],
        "cow" => ["value" => 162000, "points" => 4, "hp" => 10, "xp" => "1-3"],
        "creeper" => ["value" => 390000, "points" => 6, "hp" => 20, "xp" => 5],
        "enderman" => ["value" => 390000, "points" => 6, "hp" => 40, "xp" => 5],
        "ghast" => ["value" => 5000000, "points" => 12, "hp" => 10, "xp" => 5],
        "iron_golem" => ["value" => 2000000, "points" => 7, "hp" => 100, "xp" => 0],
        "magma_cube" => ["value" => 4000000, "points" => 11, "hp" => 20, "xp" => 20],
        "mooshroom" => ["value" => 3000000, "points" => 9, "hp" => 55, "xp" => "1-3"],
        "pig" => ["value" => 65000, "points" => 3, "hp" => 10, "xp" => "1-3"],
        "sheep" => ["value" => 95000, "points" => 4, "hp" => 8, "xp" => "1-3"],
        "skeleton" => ["value" => 115000, "points" => 4, "hp" => 20, "xp" => 5],
        "slime" => ["value" => 1300000, "points" => 6, "hp" => 16, "xp" => 4],
        "snowman" => ["value" => 3000000, "points" => 9, "hp" => 4, "xp" => 0],
        "spider" => ["value" => 95000, "points" => 4, "hp" => 16, "xp" => 5],
        "wolf" => ["value" => 95000, "points" => 4, "hp" => 8, "xp" => 0],
        "zombie" => ["value" => 115000, "points" => 4, "hp" => 20, "xp" => 5],
        "zombie_pigman" => ["value" => 390000, "points" => 6, "hp" => 20, "xp" => 5],
    ];

    public const DEFAULT_TYPE = "zombie";

    /** Display name for a spawner type key, e.g. "zombie_pigman" => "Zombie Pigman". */
    public static function displayName(string $type) : string{
        return ucwords(str_replace("_", " ", strtolower(trim($type))));
    }

    /** A placeable monster spawner item for the given type (unknown types fall back to zombie). */
    public static function makeSpawnerItem(string $type) : Item{
        $type = strtolower(trim($type));
        $data = self::MOB_TYPES[$type] ?? self::MOB_TYPES[self::DEFAULT_TYPE];
        if(!isset(self::MOB_TYPES[$type])){
            $type = self::DEFAULT_TYPE;
        }
        return VanillaBlocks::MONSTER_SPAWNER()->asItem()
            ->setCustomName("§e" . self::displayName($type) . " Spawner")
            ->setLore([
                "§7Value: §a$" . number_format((int)$data["value"]),
                "§7Points: §6" . (int)$data["points"],
                "§7HP: §f" . (int)$data["hp"] . " §8| §7XP: §f" . (string)$data["xp"],
                "§7Place it in claimed land, then §f/f spawner register",
            ]);
    }

    /**
     * Read the spawner type back from an item made by makeSpawnerItem().
     * Returns null for any other item (including a plain monster spawner).
     */
    public static function parseSpawnerType(Item $item) : ?string{
        if($item->isNull() || $item->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->asItem()->getTypeId()){
            return null;
        }
        $name = $item->getCustomName();
        foreach(array_keys(self::MOB_TYPES) as $type){
            if($name === "§e" . self::displayName($type) . " Spawner"){
                return $type;
            }
        }
        return null;
    }

    /**
     * Type of the registered spawner at the given block coords, or null if no
     * spawner is registered there. Legacy registry entries without a stored
     * type report the default ("zombie").
     */
    public function getSpawnerTypeAt(int $x, int $y, int $z) : ?string{
        foreach($this->state["spawners"] as $key => $entry){
            $parts = explode(":", (string)$key);
            if(count($parts) === 4 && (int)$parts[1] === $x && (int)$parts[2] === $y && (int)$parts[3] === $z){
                return is_string($entry["type"] ?? null) && isset(self::MOB_TYPES[$entry["type"]])
                    ? (string)$entry["type"]
                    : self::DEFAULT_TYPE;
            }
        }
        return null;
    }

    /**
     * Registered spawners in one chunk.
     * @return list<array{world:string, x:int, y:int, z:int, type:string, level:int, faction:string}>
     */
    public function getSpawnersInChunk(string $world, int $chunkX, int $chunkZ) : array{
        $found = [];
        foreach($this->state["spawners"] as $key => $entry){
            $parts = explode(":", (string)$key);
            if(count($parts) !== 4 || $parts[0] !== $world){
                continue;
            }
            $x = (int)$parts[1];
            $y = (int)$parts[2];
            $z = (int)$parts[3];
            if(($x >> 4) !== $chunkX || ($z >> 4) !== $chunkZ){
                continue;
            }
            $type = is_string($entry["type"] ?? null) && isset(self::MOB_TYPES[$entry["type"]])
                ? (string)$entry["type"]
                : self::DEFAULT_TYPE;
            $found[] = ["world" => $world, "x" => $x, "y" => $y, "z" => $z, "type" => $type, "level" => max(1, (int)($entry["level"] ?? 1)), "faction" => (string)($entry["faction"] ?? "")];
        }
        return $found;
    }

    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "spawners" => []];
    private string $path;
    private int $ticks = 0;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_spawners.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["spawners"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction spawner save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionSpawnerService.php state.");}
    }

    private function locationKey(Player $player) : array{
        $position = $player->getPosition();
        $x = $position->getFloorX();
        $y = $position->getFloorY() - 1;
        $z = $position->getFloorZ();
        return [$player->getWorld()->getFolderName() . ":" . $x . ":" . $y . ":" . $z, $x, $y, $z];
    }

    /**
     * Register the spawner beneath the player. $type, when given and known,
     * wins; otherwise the type is read from the spawner item in hand
     * (makeSpawnerItem), else the default "zombie".
     */
    public function register(Player $player, ?string $type = null) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can register spawners.");
            return;
        }
        [$key, $x, $y, $z] = $this->locationKey($player);
        if($player->getWorld()->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){
            $player->sendMessage("§cStand directly on top of a monster spawner in your claimed territory.");
            return;
        }
        $owner = $this->plugin->getFactionTerritory()->getClaimOwner($player->getWorld()->getFolderName(), $x, $z);
        if($owner !== $faction["faction_id"]){
            $player->sendMessage("§cThat spawner must be inside your faction's claimed land.");
            return;
        }
        if(isset($this->state["spawners"][$key])){
            $player->sendMessage("§eThat spawner is already registered.");
            return;
        }
        $resolved = $type !== null && isset(self::MOB_TYPES[strtolower(trim($type))])
            ? strtolower(trim($type))
            : (self::parseSpawnerType($player->getInventory()->getItemInHand()) ?? self::DEFAULT_TYPE);
        $this->state["spawners"][$key] = ["faction" => (string)$faction["faction_id"], "level" => 1, "paid_at" => time(), "type" => $resolved];
        $this->save();
        $data = self::MOB_TYPES[$resolved];
        $player->sendMessage("§aFaction spawner registered at level I: §f" . self::displayName($resolved) . " §7(value §a$" . number_format((int)$data["value"]) . "§7, §6" . (int)$data["points"] . " pts§7). It generates $25 into your faction bank each minute.");
    }

    /**
     * Register a spawner at explicit coordinates (the base builder
     * places real spawners in the spawner room and registers them
     * without a player standing on them). Returns false when the block
     * is not a monster spawner, the chunk is not the faction's, or the
     * spawner is already registered.
     */
    public function registerAt(string $factionId, string $worldName, int $x, int $y, int $z, string $type) : bool{
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($worldName);
        if($world === null){ return false; }
        if($world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){ return false; }
        if($this->plugin->getFactionTerritory()->getClaimOwner($worldName, $x, $z) !== $factionId){ return false; }
        $key = $worldName . ":" . $x . ":" . $y . ":" . $z;
        if(isset($this->state["spawners"][$key])){ return false; }
        $resolved = isset(self::MOB_TYPES[strtolower(trim($type))]) ? strtolower(trim($type)) : self::DEFAULT_TYPE;
        $this->state["spawners"][$key] = ["faction" => $factionId, "level" => 1, "paid_at" => time(), "type" => $resolved];
        $this->save();
        return true;
    }

    public function upgrade(Player $player) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can upgrade spawners.");
            return;
        }
        [$key] = $this->locationKey($player);
        $entry = $this->state["spawners"][$key] ?? null;
        if(!is_array($entry) || ($entry["faction"] ?? "") !== $faction["faction_id"]){
            $player->sendMessage("§cNo registered faction spawner directly beneath you.");
            return;
        }
        $level = (int)$entry["level"];
        if($level >= 5){ $player->sendMessage("§eThat spawner is already maximum level."); return; }
        $next = $level + 1;
        $cost = 2500 * $next;
        if(!$this->plugin->getEconomy()->debitFactionBank($player, $cost, "Spawner upgrade to level " . $next)){
            $player->sendMessage("§cUpgrade failed. Check your faction bank balance and permissions.");
            return;
        }
        $this->state["spawners"][$key]["level"] = $next;
        try{
            $this->save();
        }catch(\Throwable $exception){
            $this->state["spawners"][$key]["level"] = $level;
            $this->plugin->getEconomy()->creditFactionBank((string)$faction["faction_id"], $cost, "Refund: failed spawner upgrade save");
            $this->plugin->getLogger()->error("Faction spawner upgrade save failed: " . $exception->getMessage());
            $player->sendMessage("§cSpawner upgrade could not be saved; your faction bank was refunded.");
            return;
        }
        $player->sendMessage("§aSpawner upgraded to level " . $next . ". Income is now $" . number_format(25 * $next) . " per minute.");
    }

    public function show(Player $player) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $count = 0;
        $income = 0;
        $totalValue = 0;
        $byType = [];
        foreach($this->state["spawners"] as $entry){
            if(($entry["faction"] ?? "") === $faction["faction_id"]){
                ++$count;
                $income += (int)round(25 * max(1, (int)($entry["level"] ?? 1)) * (100 + $this->plugin->getFactionProgression()->incomePercent($faction["faction_id"])) / 100);
                $type = is_string($entry["type"] ?? null) && isset(self::MOB_TYPES[$entry["type"]]) ? (string)$entry["type"] : self::DEFAULT_TYPE;
                $byType[$type] = ($byType[$type] ?? 0) + 1;
                $totalValue += (int)self::MOB_TYPES[$type]["value"];
            }
        }
        $player->sendMessage("§6FACTION SPAWNERS §8» §f" . $count . " registered §8| §a$" . number_format($income) . "/minute §8| §7total value §a$" . number_format($totalValue));
        foreach($byType as $type => $typeCount){
            $data = self::MOB_TYPES[$type];
            $player->sendMessage("§7- §f" . self::displayName($type) . " §7x" . $typeCount . " §8— §a$" . number_format((int)$data["value"]) . " §7each, §6" . (int)$data["points"] . " pts §7each");
        }
        $player->sendMessage("§7Stand on a registered spawner: §f/f spawner upgrade");
    }

    public function onRun() : void{
        ++$this->ticks;
        if($this->ticks % 1200 !== 0){ return; }
        $changed = false;
        foreach($this->state["spawners"] as $key => &$entry){
            $parts = explode(":", (string)$key);
            if(count($parts) !== 4){ unset($this->state["spawners"][$key]); $changed = true; continue; }
            [$worldName, $x, $y, $z] = $parts;
            $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($worldName);
            if($world === null){ continue; }
            $factionId = (string)($entry["faction"] ?? "");
            $faction = $this->plugin->getDatabase()->getFactionById($factionId);
            if($faction === null || $world->getBlockAt((int)$x, (int)$y, (int)$z)->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId() || $this->plugin->getFactionTerritory()->getClaimOwner($worldName, (int)$x, (int)$z) !== $factionId){
                unset($this->state["spawners"][$key]);
                $changed = true;
                continue;
            }
            $level = max(1, min(5, (int)($entry["level"] ?? 1)));
            $income = (int)round(25 * $level * (100 + $this->plugin->getFactionProgression()->incomePercent($factionId)) / 100);
            $this->plugin->getEconomy()->creditFactionBank($factionId, $income, "Level " . $level . " faction spawner income");
            $entry["paid_at"] = time();
        }
        unset($entry);
        if($changed || $this->ticks % 1200 === 0){ $this->save(); }
    }

    public function purgeFaction(string $factionId) : void{
        foreach($this->state["spawners"] as $key => $entry){
            if(($entry["faction"] ?? "") === $factionId){ unset($this->state["spawners"][$key]); }
        }
        $this->save();
    }

    /**
     * Forget the registered spawner at the given block coords (used by
     * the Chunk Buster, which clears spawner blocks without a
     * BlockBreakEvent). True when an entry was removed.
     */
    public function unregisterAt(int $x, int $y, int $z) : bool{
        $removed = false;
        foreach($this->state["spawners"] as $key => $entry){
            $parts = explode(":", (string)$key);
            if(count($parts) === 4 && (int)$parts[1] === $x && (int)$parts[2] === $y && (int)$parts[3] === $z){
                unset($this->state["spawners"][$key]);
                $removed = true;
            }
        }
        if($removed){ $this->save(); }
        return $removed;
    }
}
