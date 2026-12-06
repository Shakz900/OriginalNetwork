<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use RuntimeException;

final class FactionSpawnerService extends Task{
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
            throw new RuntimeException("Faction spawner save is invalid.");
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

    public function register(Player $player) : void{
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
        $this->state["spawners"][$key] = ["faction" => (string)$faction["faction_id"], "level" => 1, "paid_at" => time()];
        $this->save();
        $player->sendMessage("§aFaction spawner registered at level I. It generates $25 into your faction bank each minute.");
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
            $player->sendMessage("Â§cSpawner upgrade could not be saved; your faction bank was refunded.");
            return;
        }
        $player->sendMessage("§aSpawner upgraded to level " . $next . ". Income is now $" . number_format(25 * $next) . " per minute.");
    }

    public function show(Player $player) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $count = 0;
        $income = 0;
        foreach($this->state["spawners"] as $entry){
            if(($entry["faction"] ?? "") === $faction["faction_id"]){
                ++$count;
                $income += (int)round(25 * max(1, (int)($entry["level"] ?? 1)) * (100 + $this->plugin->getFactionProgression()->incomePercent($faction["faction_id"])) / 100);
            }
        }
        $player->sendMessage("§6FACTION SPAWNERS §8» §f" . $count . " registered §8| §a$" . number_format($income) . "/minute");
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
}
