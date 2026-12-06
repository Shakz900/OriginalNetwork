<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\Position;
use RuntimeException;

final class FactionOutpostService extends Task{
    private array $state = ["version" => 1, "outposts" => [], "progress" => []];
    private string $path;
    private int $ticks = 0;
    private array $points = [];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_outposts.json";
        $this->load();
        $this->refreshPoints();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["outposts"] ?? null) || !is_array($data["progress"] ?? null)){
            throw new RuntimeException("Faction outpost save is invalid.");
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionOutpostService.php state.");}
    }

    private function refreshPoints() : void{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        $this->points = [
            "North" => new Position($spawn->x, $spawn->y, $spawn->z - 52, $world),
            "South" => new Position($spawn->x, $spawn->y, $spawn->z + 52, $world),
            "East" => new Position($spawn->x + 52, $spawn->y, $spawn->z, $world),
            "Stronghold" => new Position($spawn->x - 72, $spawn->y, $spawn->z - 72, $world)
        ];
    }

    private function baseIncome(string $name) : int{
        return $name === "Stronghold" ? 1000 : 250;
    }

    private function captureTime(string $name) : int{
        return $name === "Stronghold" ? 120 : 30;
    }

    public function onRun() : void{
        ++$this->ticks;
        if($this->ticks % 20 !== 0){ return; }
        foreach($this->points as $name => $point){
            $present = [];
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld() !== $point->getWorld() || $player->getPosition()->distanceSquared($point) > 144){ continue; }
                $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
                if($faction !== null){ $present[(string)$faction["faction_id"]] = $faction; }
            }
            $ownedId = (string)($this->state["outposts"][$name]["owner"] ?? "");
            if(count($present) === 0){
                if($ownedId !== "" && time() - (int)($this->state["outposts"][$name]["paid_at"] ?? 0) >= 60){
                    if($this->plugin->getEconomy()->creditFactionBank($ownedId, (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($ownedId)) / 100), "Outpost " . $name . " income")){
                        $this->state["outposts"][$name]["paid_at"] = time();
                        $this->save();
                    }
                }
                unset($this->state["progress"][$name]);
                continue;
            }
            if(count($present) > 1){
                $ids=array_keys($present);
                $primary=(string)$ids[0];
                $hostile=false;
                foreach(array_slice($ids,1) as $otherId){
                    if(!in_array($this->plugin->getFactionDiplomacy()->relation($primary,(string)$otherId),["ally","truce"],true)){
                        $hostile=true;
                        break;
                    }
                }
                if($hostile){unset($this->state["progress"][$name]);continue;}
                $current=(string)($this->state["progress"][$name]["faction"]??"");
                if($current!=="" && isset($present[$current])){$primary=$current;}
                $present=[$primary=>$present[$primary]];
            }
            if(count($present) !== 1){
                unset($this->state["progress"][$name]);
                continue;
            }
            $factionId = (string)array_key_first($present);
            $faction = $present[$factionId];
            $owner = (string)($this->state["outposts"][$name]["owner"] ?? "");
            if($owner === $factionId){
                $last = (int)($this->state["outposts"][$name]["paid_at"] ?? 0);
                if(time() - $last >= 60){
                    if($this->plugin->getEconomy()->creditFactionBank($factionId, (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($factionId)) / 100), "Outpost " . $name . " income")){
                        $this->state["outposts"][$name]["paid_at"] = time();
                        $this->save();
                    }
                }
                unset($this->state["progress"][$name]);
                continue;
            }
            $progress = $this->state["progress"][$name] ?? ["faction" => $factionId, "seconds" => 0];
            if(($progress["faction"] ?? "") !== $factionId){ $progress = ["faction" => $factionId, "seconds" => 0]; }
            $progress["seconds"] = (int)$progress["seconds"] + 1;
            $this->state["progress"][$name] = $progress;
            if($progress["seconds"] >= $this->captureTime($name)){
                $previous = $owner !== "" ? ($this->plugin->getDatabase()->getFactionById($owner)["name"] ?? "Unknown") : "Unclaimed";
                $this->state["outposts"][$name] = ["owner" => $factionId, "captured_at" => time(), "paid_at" => time()];
                $this->plugin->getFactionProgression()->addXp($factionId, $name === "Stronghold" ? 1500 : 500, strtolower($name) . " capture");
                unset($this->state["progress"][$name]);
                $this->save();
                $this->plugin->getServer()->broadcastMessage("§6OUTPOST CAPTURED §8» §f" . $faction["name"] . " §7captured " . $name . " Outpost from " . $previous . ".");
            }else{
                $this->state["progress"][$name] = $progress;
                if($this->ticks % 100 === 0){ $this->save(); }
            }
        }
    }

    public function show(Player $player) : void{
        $player->sendMessage("§6§lFACTION OUTPOSTS");
        foreach($this->points as $name => $_point){
            $ownerId = (string)($this->state["outposts"][$name]["owner"] ?? "");
            $owner = $ownerId !== "" ? $this->plugin->getDatabase()->getFactionById($ownerId) : null;
            $label = $owner["name"] ?? "Unclaimed";
            $progress = $this->state["progress"][$name] ?? null;
            $income = (int)round($this->baseIncome($name) * (100 + $this->plugin->getFactionProgression()->incomePercent($ownerId)) / 100);
            $extra = is_array($progress) ? " §e(" . (int)$progress["seconds"] . "/" . $this->captureTime($name) . "s capturing)" : "";
            $player->sendMessage("§e" . $name . ": §f" . $label . $extra . " | $" . number_format($income) . "/min" . "");
        }
    }

    public function purgeFaction(string $factionId) : void{
        foreach($this->state["outposts"] as $name => $entry){
            if(($entry["owner"] ?? "") === $factionId){ unset($this->state["outposts"][$name]); }
        }
        foreach($this->state["progress"] as $name => $entry){
            if(($entry["faction"] ?? "") === $factionId){ unset($this->state["progress"][$name]); }
        }
        $this->save();
    }
}
