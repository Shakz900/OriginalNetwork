<?php
declare(strict_types=1);
namespace Network\Core\Factions;

use Network\Core\Main;
use RuntimeException;

/**
 * Bounded, durable social history for the lightweight AI roster.
 * Events are immutable; memory and reputation are derived state.
 */
final class ServerHistoryService{
    private string $path;
    /** @var array<array-key, mixed> */
    private array $data = [];
    private const MAX_EVENTS = 1200;
    private const MAX_MEMORIES = 80;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "server_history.json";
        $this->load();
        $this->seedCelebrities();
    }

    private function load() : void{
        $default = ["version"=>1,"events"=>[],"memories"=>[],"relations"=>[],"reputation"=>[],"celebrities"=>[],"bounties"=>[],"season"=>["state"=>"ACTIVE","number"=>1,"started"=>time()]];
        if(is_file($this->path)){
            $raw = json_decode((string)file_get_contents($this->path), true);
            if(is_array($raw) && ($raw["version"] ?? null) === 1){
                $this->data = array_replace($default, $raw);
                return;
            }
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Server history save was invalid; starting from a clean versioned state. A backup was retained.");
        }
        $this->data = $default;
        $this->save();
    }

    private function save() : void{
        $json=json_encode($this->data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist ServerHistoryService.php state.");}
    }

    public function record(string $type, string $actor, string $target, string $faction, string $detail, int $severity = 1) : void{
        $id = bin2hex(random_bytes(8));
        $event = ["id"=>$id,"type"=>substr($type,0,32),"actor"=>substr($actor,0,96),"target"=>substr($target,0,96),"faction"=>substr($faction,0,48),"detail"=>substr($detail,0,180),"severity"=>max(1,min(10,$severity)),"time"=>time()];
        $this->data["events"][] = $event;
        if(count($this->data["events"]) > self::MAX_EVENTS){$this->data["events"] = array_slice($this->data["events"], -self::MAX_EVENTS);}
        if($target !== "" && $actor !== "" && $actor !== $target){
            $this->addMemory($target, ["event"=>$type,"other"=>$actor,"detail"=>$detail,"severity"=>$event["severity"],"time"=>$event["time"]]);
        }
        if($type === "rivalry"){
            $this->adjustRelation($faction, $target, min(10, $event["severity"]));
        }
        if($type === "kill" || $type === "raid" || $type === "betrayal" || $type === "loot"){
            $this->adjustRelation($faction !== "" ? $faction : "player", "human", min(10, $event["severity"]));
            if($actor !== ""){
                $this->data["reputation"][$actor] = (int)($this->data["reputation"][$actor] ?? 0) + ($type === "raid" ? 12 : 3 * $event["severity"]);
            }
        }
        $this->save();
    }

    private function addMemory(string $agent, array $memory) : void{
        $this->data["memories"][$agent] ??= [];
        $this->data["memories"][$agent][] = $memory;
        $this->data["memories"][$agent] = array_slice($this->data["memories"][$agent], -self::MAX_MEMORIES);
    }

    private function adjustRelation(string $a, string $b, int $delta) : void{
        $key = strcmp($a,$b) < 0 ? $a . "|" . $b : $b . "|" . $a;
        $this->data["relations"][$key] = max(-100, min(100, (int)($this->data["relations"][$key] ?? 0) + $delta));
    }

    public function remember(string $agentId, string $event, string $other, string $detail, int $severity = 3) : void{
        $this->addMemory($agentId, ["event"=>$event,"other"=>$other,"detail"=>$detail,"severity"=>max(1,min(10,$severity)),"time"=>time()]);
        $this->save();
    }

    public function getMemories(string $agentId) : array{return $this->data["memories"][$agentId] ?? [];}
    public function getEvents(int $limit = 12) : array{return array_slice(array_reverse($this->data["events"]), 0, max(1,min(50,$limit)));}
    public function getReputation(string $playerId) : int{return (int)($this->data["reputation"][$playerId] ?? 0);}
    public function getRelations() : array{return $this->data["relations"];}
    public function getSeason() : array{return $this->data["season"];}

    public function seedCelebrities() : void{
        if($this->data["celebrities"] !== []){return;}
        $this->data["celebrities"] = [
            ["id"=>"celebrity_ghost","name"=>"xGhostly","archetype"=>"solo_ganker","faction"=>"solo","style"=>"cold, concise kill-feed callouts","signature"=>"hunts weakened Warzone opponents"],
            ["id"=>"celebrity_merchant","name"=>"VaultKing","archetype"=>"merchant","faction"=>"nebula_kings","style"=>"wealthy market chatter","signature"=>"collects rare enchantment books"],
            ["id"=>"celebrity_leader","name"=>"ToxicVex","archetype"=>"loud_leader","faction"=>"eclipse","style"=>"boastful faction announcements","signature"=>"calls out rival leaders"],
            ["id"=>"celebrity_veteran","name"=>"OldGuard","archetype"=>"veteran","faction"=>"ironcomets","style"=>"measured tactical advice","signature"=>"defends outnumbered allies"],
            ["id"=>"celebrity_scout","name"=>"NullSignal","archetype"=>"scout","faction"=>"riftwalkers","style"=>"cryptic intel drops","signature"=>"tracks objective movement"],
            ["id"=>"celebrity_rising","name"=>"KairoOnTop","archetype"=>"rising_star","faction"=>"solarorder","style"=>"ambitious challenge calls","signature"=>"seeks KOTH captures"]
        ];
        $this->save();
    }

    public function getCelebrities() : array{return $this->data["celebrities"];}
    public function getBounties() : array{return $this->data["bounties"];}
    public function issueGrudge(string $target, string $issuer, string $reason) : void{
        $this->data["bounties"][$target]=["issuer"=>$issuer,"amount"=>0,"currency"=>"grudge","reason"=>substr($reason,0,120),"created"=>time()];
        $this->save();
    }

    public function placeBounty(string $target, string $issuer, int $amount, string $reason) : bool{
        if($amount < 1 || $amount > 1000000){return false;}
        $this->data["bounties"][$target] = ["issuer"=>$issuer,"amount"=>$amount,"reason"=>substr($reason,0,120),"created"=>time()];
        $this->save();
        return true;
    }

    /**
     * Collect a placed bounty: $killerUuid killed $target. Returns the
     * amount held, 0 when there is no live bounty or the killer is the
     * target. The bounty is removed exactly once, so the placer-funded
     * amount (taken from their wallet at placement) can only be paid out
     * once. Audit fix: placed bounties previously had no collection path.
     */
    public function claimBounty(string $killerUuid, string $target) : int{
        if($killerUuid === $target){ return 0; }
        $bounty = $this->data["bounties"][$target] ?? null;
        if(!is_array($bounty) || ($bounty["currency"] ?? "") === "grudge"){ return 0; }
        $amount = (int)($bounty["amount"] ?? 0);
        if($amount < 1){ return 0; }
        unset($this->data["bounties"][$target]);
        $this->save();
        return $amount;
    }

    public function setSeasonState(string $state) : void{
        $allowed = ["ACTIVE","EOTW_WARNING","EOTW_ACTIVE","ARCHIVED"];
        if(!in_array($state,$allowed,true)){throw new RuntimeException("Invalid season state");}
        $this->data["season"]["state"] = $state;
        if($state === "ACTIVE"){$this->data["season"]["number"] = (int)$this->data["season"]["number"] + 1;$this->data["season"]["started"] = time();}
        $this->record("season",$state,"","", "Season state changed to " . $state, 8);
        $this->save();
    }

    public function archiveSeason() : void{
        $archive = $this->plugin->getDataFolder() . "season-" . (int)$this->data["season"]["number"] . "-archive.json";
        file_put_contents($archive, json_encode(["season"=>$this->data["season"],"events"=>$this->data["events"],"relations"=>$this->data["relations"],"reputation"=>$this->data["reputation"]], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
        $this->setSeasonState("ARCHIVED");
    }
}
