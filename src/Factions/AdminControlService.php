<?php
declare(strict_types=1);
namespace Network\Core\Factions;

use Network\Core\Main;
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
        $this->save();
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
}
