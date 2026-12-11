<?php
declare(strict_types=1);
namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\scheduler\ClosureTask;
use RuntimeException;

final class AdminControlService{
    private string $path;
    private array $settings = [
        "simulation_paused"=>false,
        "offline_protection"=>true,
        "pause_when_empty"=>true,
        "ai_raids"=>true,
        "ai_campaigns"=>true,
        "drama_enabled"=>true,
        "event_scheduling"=>true,
        "difficulty"=>"normal",
        "eotw_loot_wave_cap"=>24
    ];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "admin_controls.json";
        if(is_file($this->path)){
            $saved=json_decode((string)file_get_contents($this->path),true);
            if(is_array($saved)){$this->settings=array_replace($this->settings,$saved);}
        }
        // Audit fix: a failed first write must not throw out of onEnable()
        // and take the plugin down — log and keep the in-memory defaults.
        try{ $this->save(); }catch(\Throwable $exception){
            $this->plugin->getLogger()->error("Admin controls could not be persisted: " . $exception->getMessage());
        }
    }

    private function save() : void{
        $json=json_encode($this->settings,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist AdminControlService.php state.");}
    }

    public function all() : array{return $this->settings;}
    public function isPaused() : bool{
        if($this->settings["simulation_paused"]){return true;}
        return (bool)$this->settings["offline_protection"] && (bool)$this->settings["pause_when_empty"] && count($this->plugin->getServer()->getOnlinePlayers())===0;
    }
    public function isCampaignsEnabled() : bool{return (bool)$this->settings["ai_campaigns"] && !$this->isPaused();}

    /**
     * Offline raid protection, enforced at the mutation boundary (not just
     * by pausing the simulation tick): a player faction with no member
     * online cannot be overclaimed or core-breached while the setting is
     * on. AI factions are never protected this way — their NPC agents are
     * always "online". Pure over the inputs so tests can verify the rule.
     */
    public static function factionIsOffline(bool $offlineProtectionOn, array $onlineFactionIds, string $factionId) : bool{
        return $offlineProtectionOn && !in_array($factionId, $onlineFactionIds, true);
    }

    /** Live check: is this player faction currently offline-protected? */
    public function isFactionOfflineProtected(string $factionId) : bool{
        $online = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($faction !== null){ $online[] = (string)$faction["faction_id"]; }
        }
        return self::factionIsOffline((bool)($this->settings["offline_protection"] ?? true), $online, $factionId);
    }
    public function isDramaEnabled() : bool{return (bool)$this->settings["drama_enabled"] && !$this->isPaused();}
    public function isEventSchedulingEnabled() : bool{return (bool)$this->settings["event_scheduling"] && !$this->isPaused();}
    public function difficulty() : string{return (string)$this->settings["difficulty"];}
    public function damageMultiplier() : float{return match($this->difficulty()){"easy"=>0.75,"normal"=>1.0,"hard"=>1.2,"elite"=>1.4,default=>1.0};}

    public function set(string $key, mixed $value, string $actor="console") : void{
        $allowed=["simulation_paused","offline_protection","pause_when_empty","ai_raids","ai_campaigns","drama_enabled","event_scheduling"];
        if(in_array($key,$allowed,true)){
            if(!is_bool($value)){throw new RuntimeException("Setting requires true/false");}
            $this->settings[$key]=$value;
        }elseif($key==="difficulty"){
            $value=strtolower((string)$value);
            if(!in_array($value,["easy","normal","hard","elite"],true)){throw new RuntimeException("Difficulty must be easy, normal, hard or elite");}
            $this->settings[$key]=$value;
        }else{throw new RuntimeException("Unknown control setting");}
        $this->save();
        $this->plugin->getLogger()->info("Admin control changed by ".$actor.": ".$key."=".json_encode($value));
        $this->plugin->getHistory()->record("admin_control",$actor,"","", $key." changed to ".json_encode($value),2);
    }

    public function setSeasonState(string $state, string $actor="console") : void{
        $history=$this->plugin->getHistory();
        if($state==="EOTW_ACTIVE" && $history->getSeason()["state"]!=="EOTW_ACTIVE"){
            $history->setSeasonState("EOTW_WARNING");
            foreach($this->plugin->getServer()->getOnlinePlayers() as $p){$p->sendTitle("§cEOTW WARNING","§eThe final faction war is approaching",10,80,20);}
            $this->plugin->getServer()->broadcastMessage("§c§lEOTW WARNING §r§eThe final map war has been declared by an administrator.");
        }
        $history->setSeasonState($state);
        $this->plugin->getLogger()->info("Season state set to ".$state." by ".$actor);
    }

    /**
     * Single EOTW entry point for both /network eotw start and the Control Panel.
     * Sets EOTW_WARNING immediately, then after 60 seconds (1200 ticks) activates
     * EOTW_ACTIVE via history and calls beginEotw() so claims lock and F Top freezes.
     * Does NOT use setSeasonState("EOTW_ACTIVE") for activation: that path sets
     * WARNING and then immediately ACTIVE, skipping the warning period and
     * beginEotw(). Returns false if EOTW is already active or in its warning
     * period; $onActivated runs after successful activation, if given.
     */
    public function startEotw(string $actor="console", ?callable $onActivated=null) : bool{
        $history=$this->plugin->getHistory();
        $state=(string)($history->getSeason()["state"]??"");
        if($state==="EOTW_ACTIVE" || $state==="EOTW_WARNING"){return false;}
        $this->setSeasonState("EOTW_WARNING",$actor);
        $this->plugin->getServer()->broadcastMessage("EOTW WARNING: final faction war begins in 60 seconds.");
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($actor,$onActivated): void{
            if($this->plugin->getHistory()->getSeason()["state"]!=="EOTW_WARNING"){return;}
            $this->plugin->getHistory()->setSeasonState("EOTW_ACTIVE");
            $this->plugin->getFactionTerritory()->beginEotw();
            $this->plugin->getServer()->broadcastMessage("END OF THE WORLD: final faction war has begun.");
            $this->plugin->getLogger()->info("EOTW activated by ".$actor."; claims are locked and F Top is frozen.");
            if($onActivated!==null){$onActivated();}
        }),1200);
        return true;
    }
}
