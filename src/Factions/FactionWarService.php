<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\entity\projectile\Projectile;
use pocketmine\player\Player;
use RuntimeException;

final class FactionWarService implements Listener{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "stats" => [], "recent_kills" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_wars.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["stats"] ?? null) || !is_array($data["recent_kills"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction war save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionWarService.php state.");}
    }

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $victim = $event->getPlayer();
        $cause = $victim->getLastDamageCause();
        if(!$cause instanceof EntityDamageByEntityEvent){ return; }
        $killer = $cause->getDamager();
        if($killer instanceof Projectile){ $killer = $killer->getOwningEntity(); }
        if(!$killer instanceof Player || $killer === $victim){ return; }
        $attackerFaction = $this->plugin->getDatabase()->getFactionForPlayer($killer->getUniqueId()->toString());
        $victimFaction = $this->plugin->getDatabase()->getFactionForPlayer($victim->getUniqueId()->toString());
        if($attackerFaction === null || $victimFaction === null || $attackerFaction["faction_id"] === $victimFaction["faction_id"]){ return; }
        if($this->plugin->getFactionDiplomacy()->relation((string)$attackerFaction["faction_id"], (string)$victimFaction["faction_id"]) !== "enemy"){ return; }
        $now = time();
        $cooldownKey = $killer->getUniqueId()->toString() . "|" . $victim->getUniqueId()->toString();
        if($now - (int)($this->state["recent_kills"][$cooldownKey] ?? 0) < 600){ return; }
        $this->state["recent_kills"][$cooldownKey] = $now;
        if(count($this->state["recent_kills"]) > 2000){
            asort($this->state["recent_kills"], SORT_NUMERIC);
            $this->state["recent_kills"] = array_slice($this->state["recent_kills"], -1500, null, true);
        }
        $attackerId = (string)$attackerFaction["faction_id"];
        $victimId = (string)$victimFaction["faction_id"];
        $this->state["stats"][$attackerId] ??= ["kills" => 0, "deaths" => 0, "score" => 0];
        $this->state["stats"][$victimId] ??= ["kills" => 0, "deaths" => 0, "score" => 0];
        ++$this->state["stats"][$attackerId]["kills"];
        ++$this->state["stats"][$victimId]["deaths"];
        $this->state["stats"][$attackerId]["score"] += 100;
        $this->state["stats"][$victimId]["score"] = max(0, (int)$this->state["stats"][$victimId]["score"] - 25);
        $this->save();
        $this->plugin->getFactionProgression()->addXp($attackerId, 150, "faction war kill");
        $this->plugin->getEconomy()->creditFactionBank($attackerId, 100, "Faction war kill reward");
        // Audit fix: reputation had update methods with no callers. A war
        // kill now moves both players' reputation in the social simulation.
        $this->plugin->getSocialSimulation()->adjustReputation($killer->getUniqueId()->toString(), 2, "faction war kill vs " . $victimFaction["name"]);
        $this->plugin->getSocialSimulation()->adjustReputation($victim->getUniqueId()->toString(), -1, "died in faction war vs " . $attackerFaction["name"]);
        // Unified reputation (chunk 2): war kills feed the one connected score.
        $unified = $this->plugin->getUnifiedReputation();
        if($unified !== null){
            $unified->recordEvent("war_kill", $killer->getUniqueId()->toString(), $victim->getUniqueId()->toString(), "faction war kill vs " . $victimFaction["name"]);
        }
        $this->plugin->getHistory()->record("faction_war_kill", $killer->getName(), $victim->getName(), (string)$attackerFaction["name"], $attackerFaction["name"] . " defeated " . $victimFaction["name"] . " in faction warfare", 6);
        $this->plugin->getServer()->broadcastMessage("§cFACTION WAR §8» §f" . $killer->getName() . " §7of " . $attackerFaction["name"] . " defeated " . $victim->getName() . " §7of " . $victimFaction["name"] . " §8(+100 war score)");
    }

    /**
     * War score from non-kill events (outpost capture, KOTH win, raid
     * breach). Audit fix: war scoring was kills-only. Pure over the stats
     * row so tests can verify the maths without a server.
     *
     * @param array{kills?: int, deaths?: int, score?: int} $stats
     * @return array{kills: int, deaths: int, score: int}
     */
    public static function scoredStats(array $stats, int $amount) : array{
        return [
            "kills" => (int)($stats["kills"] ?? 0),
            "deaths" => (int)($stats["deaths"] ?? 0),
            "score" => max(0, (int)($stats["score"] ?? 0) + $amount)
        ];
    }

    /** Award war score for a non-kill event; no-op for unknown factions. */
    public function addScore(string $factionId, int $amount, string $reason) : void{
        if($factionId === "" || $amount === 0){ return; }
        if($this->plugin->getDatabase()->getFactionById($factionId) === null && !str_starts_with($factionId, "ai:")){ return; }
        $this->state["stats"][$factionId] = self::scoredStats($this->state["stats"][$factionId] ?? [], $amount);
        $this->save();
        $this->plugin->getHistory()->record("faction_war_score", $factionId, $factionId, $factionId, $reason . " (+" . $amount . " war score)", 2);
    }

    public function show(Player $player) : void{
        $playerFaction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($playerFaction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $player->sendMessage("§6§lFACTION WAR RECORDS");
        $rows = [];
        foreach($this->state["stats"] as $id => $stats){
            $faction = $this->plugin->getDatabase()->getFactionById((string)$id);
            if($faction === null){ continue; }
            $rows[] = ["name" => (string)$faction["name"], "kills" => (int)($stats["kills"] ?? 0), "deaths" => (int)($stats["deaths"] ?? 0), "score" => (int)($stats["score"] ?? 0)];
        }
        usort($rows, static fn(array $a, array $b): int => $b["score"] <=> $a["score"]);
        foreach(array_slice($rows, 0, 10) as $index => $row){
            $player->sendMessage("§e" . ($index + 1) . ". §f" . $row["name"] . " §7Score " . $row["score"] . " §8| §a" . $row["kills"] . "K §8/ §c" . $row["deaths"] . "D");
        }
        if($rows === []){ $player->sendMessage("§7No faction war kills have been recorded."); }
    }

    public function purgeFaction(string $factionId) : void{
        unset($this->state["stats"][$factionId]);
        $this->save();
    }
}
