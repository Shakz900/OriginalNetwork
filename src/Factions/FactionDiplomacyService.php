<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\entity\projectile\Projectile;
use pocketmine\event\Listener;
use pocketmine\player\Player;
use pocketmine\world\Position;
use RuntimeException;

final class FactionDiplomacyService implements Listener{
    private array $state = ["version" => 1, "relations" => [], "requests" => [], "homes" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_diplomacy.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1){
            throw new RuntimeException("Faction diplomacy save is invalid; refusing to overwrite it.");
        }
        foreach(["relations", "requests", "homes"] as $key){
            if(!is_array($data[$key] ?? null)){ throw new RuntimeException("Faction diplomacy field " . $key . " is invalid."); }
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionDiplomacyService.php state.");}
    }

    private function key(string $a, string $b) : string{
        $ids = [$a, $b];
        sort($ids, SORT_STRING);
        return $ids[0] . "|" . $ids[1];
    }

    private function faction(Player $player) : ?array{
        return $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
    }

    private function canManage(Player $player, array $faction) : bool{
        if(!in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can manage diplomacy.");
            return false;
        }
        return true;
    }

    public function relation(string $firstFactionId, string $secondFactionId) : string{
        if($firstFactionId === $secondFactionId){ return "ally"; }
        return (string)($this->state["relations"][$this->key($firstFactionId, $secondFactionId)]["type"] ?? "neutral");
    }

    public function request(Player $player, string $type, string $targetName) : bool{
        $type = strtolower($type);
        if(!in_array($type, ["ally", "truce", "enemy"], true)){
            $player->sendMessage("§cRelationship must be ally, truce or enemy.");
            return false;
        }
        $source = $this->faction($player);
        $target = $this->plugin->getDatabase()->getFactionByName($targetName);
        if($source === null || !$this->canManage($player, $source)){ return false; }
        if($target === null || $target["faction_id"] === $source["faction_id"]){
            $player->sendMessage("§cChoose a different existing player faction.");
            return false;
        }
        $key = $this->key((string)$source["faction_id"], (string)$target["faction_id"]);
        $current = $this->state["relations"][$key]["type"] ?? "neutral";
        if($current === "enemy" && $type !== "truce"){
            $player->sendMessage("§cYour factions are enemies. Request a truce first.");
            return false;
        }
        $this->state["requests"][(string)$target["faction_id"]] = [
            "from" => (string)$source["faction_id"],
            "to" => (string)$target["faction_id"],
            "type" => $type,
            "created" => time()
        ];
        $this->save();
        $player->sendMessage("§a" . ($type === "enemy" ? "War declaration" : ucfirst($type)) . " request sent to §f" . $target["name"] . "§a.");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
            $theirFaction = $this->faction($online);
            if(($theirFaction["faction_id"] ?? null) === $target["faction_id"] && in_array($theirFaction["role"] ?? "", ["leader", "officer"], true)){
                $online->sendMessage("§e" . $source["name"] . " §7requested a " . ($type === "enemy" ? "war declaration" : $type) . ". Accept with §f/f diplomacy accept " . $source["name"]);
            }
        }
        return true;
    }

    public function accept(Player $player, string $sourceName) : bool{
        $target = $this->faction($player);
        $source = $this->plugin->getDatabase()->getFactionByName($sourceName);
        if($target === null || !$this->canManage($player, $target) || $source === null){ return false; }
        $targetId = (string)$target["faction_id"];
        $request = $this->state["requests"][$targetId] ?? null;
        if(!is_array($request) || ($request["from"] ?? "") !== $source["faction_id"] || time() - (int)($request["created"] ?? 0) > 86400){
            $player->sendMessage("§cNo valid pending diplomacy request from that faction.");
            return false;
        }
        $key = $this->key((string)$source["faction_id"], $targetId);
        $this->state["relations"][$key] = ["type" => (string)$request["type"], "since" => time()];
        unset($this->state["requests"][$targetId]);
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§6DIPLOMACY §8» §f" . $source["name"] . " §7and §f" . $target["name"] . " §7are now §a" . strtoupper((string)$request["type"]) . "§7.");
        return true;
    }

    public function setEnemy(Player $player, string $targetName) : bool{
        // Enemy declarations use the same persisted request/acceptance flow as alliances and truces.
        return $this->request($player, "enemy", $targetName);
    }

    public function status(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $id = (string)$faction["faction_id"];
        $player->sendMessage("§6FACTION DIPLOMACY");
        $shown = 0;
        foreach($this->state["relations"] as $relationKey => $relation){
            if(!is_array($relation)){ continue; }
            $key = explode("|", (string)$relationKey, 2);
            if(count($key) !== 2 || !in_array($id, $key, true)){ continue; }
            $otherId = $key[0] === $id ? $key[1] : $key[0];
            $other = $this->plugin->getDatabase()->getFactionById($otherId);
            if($other !== null){
                $player->sendMessage("§7" . $other["name"] . ": §f" . strtoupper((string)($relation["type"] ?? "neutral")));
                ++$shown;
            }
        }
        if($shown === 0){ $player->sendMessage("§7No active alliances, truces or wars."); }
        $request = $this->state["requests"][$id] ?? null;
        if(is_array($request)){
            $from = $this->plugin->getDatabase()->getFactionById((string)$request["from"]);
            if($from !== null){ $player->sendMessage("§ePending " . $request["type"] . " request from " . $from["name"] . "."); }
        }
    }

    public function setHome(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null || !$this->canManage($player, $faction)){ return; }
        $position = $player->getPosition();
        $this->state["homes"][(string)$faction["faction_id"]] = [
            "world" => $player->getWorld()->getFolderName(),
            "x" => $position->x, "y" => $position->y, "z" => $position->z,
            "yaw" => $player->getLocation()->getYaw(), "pitch" => $player->getLocation()->getPitch()
        ];
        $this->save();
        $player->sendMessage("§aFaction home saved at your current location.");
    }

    public function home(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $home = $this->state["homes"][(string)$faction["faction_id"]] ?? null;
        if(!is_array($home)){ $player->sendMessage("§cYour faction has not set a home."); return; }
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName((string)$home["world"]);
        if($world === null){ $player->sendMessage("§cYour faction home world is not loaded."); return; }
        $player->teleport(new Location((float)$home["x"], (float)$home["y"], (float)$home["z"], $world, (float)($home["yaw"] ?? 0), (float)($home["pitch"] ?? 0)));
        $player->sendMessage("§aTeleported to your faction home.");
    }

    public function purgeFaction(string $factionId) : void{
        unset($this->state["homes"][$factionId], $this->state["requests"][$factionId]);
        foreach($this->state["relations"] as $key => $relation){
            $pair = explode("|", (string)$key, 2);
            if(in_array($factionId, $pair, true)){ unset($this->state["relations"][$key]); }
        }
        foreach($this->state["requests"] as $key => $request){
            if(($request["from"] ?? "") === $factionId){ unset($this->state["requests"][$key]); }
        }
        $this->save();
    }

    public function onFactionDamage(EntityDamageByEntityEvent $event) : void{
        $attacker = $event->getDamager();
        if($attacker instanceof Projectile){
            $attacker = $attacker->getOwningEntity();
        }
        $victim = $event->getEntity();
        if(!$attacker instanceof Player || !$victim instanceof Player){ return; }
        $a = $this->faction($attacker);
        $b = $this->faction($victim);
        if($a === null || $b === null){ return; }
        $relation = $this->relation((string)$a["faction_id"], (string)$b["faction_id"]);
        if(in_array($relation, ["ally", "truce"], true)){
            $event->cancel();
            if($attacker->getAttackCooldown() >= 0.9){
                $attacker->sendTip("§eFriendly fire is disabled for " . $relation . " factions.");
            }
        }
    }
}
