<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use RuntimeException;

final class FactionRecruitmentService{
    /** Applications lapse after 7 days, same as LFF listings. */
    public const APPLICATION_EXPIRY_SECONDS = 7 * 86400;

    private string $path;
    /** @var array<array-key, mixed> */
    private array $state = ["version"=>1,"applications"=>[],"lff"=>[]];

    public function __construct(private Main $plugin){
        $this->path=$plugin->getDataFolder()."faction_recruitment.json";
        if(is_file($this->path)){
            $saved=json_decode((string)file_get_contents($this->path),true);
            if(!is_array($saved)||($saved["version"]??null)!==1||!is_array($saved["applications"]??null)||!is_array($saved["lff"]??null)){
                @copy($this->path,$this->path.".corrupt-".time().".bak");
                // Audit fix: a corrupt save must degrade to a clean state
                // (like every other JSON service), not throw and take the
                // whole plugin down during onEnable().
                $this->plugin->getLogger()->warning("Faction recruitment save was invalid; starting from a clean state. A backup was retained.");
                $this->save(); return;
            }
            $this->state=$saved;
            $this->pruneApplications();
        }else{$this->save();}
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionRecruitmentService.php state.");}
    }

    public function apply(Player $player,string $factionName) : bool{
        $uuid=$player->getUniqueId()->toString();
        if($this->plugin->getDatabase()->getFactionForPlayer($uuid)!==null){
            $player->sendMessage("§cLeave your current faction before applying elsewhere.");return false;
        }
        $faction=$this->plugin->getDatabase()->getFactionByName(trim($factionName));
        if($faction===null){$player->sendMessage("§cFaction not found.");return false;}
        $members=$this->plugin->getDatabase()->getFactionMembers((string)$faction["faction_id"]);
        $maximum=max(2,(int)$this->plugin->getConfig()->getNested("factions.maximum-members",30));
        if(count($members)>=$maximum){$player->sendMessage("§cThat faction is full.");return false;}
        foreach($this->state["applications"] as $fid=>$apps){
            if(isset($apps[$uuid])){unset($this->state["applications"][$fid][$uuid]);}
        }
        $this->state["applications"][$faction["faction_id"]][$uuid]=["name"=>$player->getName(),"applied"=>time()];
        unset($this->state["lff"][$uuid]);
        $this->save();
        $player->sendMessage("§aApplication sent to §f".$faction["name"]."§a. A leader or officer must approve it.");
        foreach($this->plugin->getDatabase()->getFactionMembers((string)$faction["faction_id"]) as $member){
            $online=$this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)$member["uuid"]));
            if($online instanceof Player && in_array($member["role"],["leader","officer"],true)){
                $online->sendMessage("§6RECRUITMENT §7— §f".$player->getName()." §7applied. Use §f/f applications");
            }
        }
        $this->plugin->getHistory()->record("faction_application",$player->getName(),(string)$faction["name"],(string)$faction["name"],"Recruitment application submitted",1);
        return true;
    }

    public function listApplications(Player $viewer) : void{
        $f=$this->plugin->getDatabase()->getFactionForPlayer($viewer->getUniqueId()->toString());
        if($f===null||!in_array($f["role"],["leader","officer"],true)){
            $viewer->sendMessage("§cOnly faction leaders and officers can review applications.");return;
        }
        $this->pruneApplications();
        $apps=$this->state["applications"][$f["faction_id"]]??[];
        $viewer->sendMessage("§6APPLICATIONS §7— §f".$f["name"]);
        if($apps===[]){$viewer->sendMessage("§7No pending applications.");return;}
        foreach($apps as $uuid=>$app){
            $viewer->sendMessage("§e".$app["name"]." §8| §7/f acceptapp ".substr((string)$uuid,0,8)." §8or §7/f rejectapp ".substr((string)$uuid,0,8));
        }
    }

    public function decide(Player $actor,string $uuidPrefix,bool $accept) : bool{
        $f=$this->plugin->getDatabase()->getFactionForPlayer($actor->getUniqueId()->toString());
        if($f===null||!in_array($f["role"],["leader","officer"],true)){
            $actor->sendMessage("§cOnly faction leaders and officers can review applications.");return false;
        }
        $this->pruneApplications();
        $apps=$this->state["applications"][$f["faction_id"]]??[];
        $matches=[];
        foreach($apps as $uuid=>$app){if(str_starts_with(strtolower((string)$uuid),strtolower($uuidPrefix))){$matches[$uuid]=$app;}}
        if(count($matches)!==1){$actor->sendMessage(count($matches)===0?"§cNo matching application.":"§cThat ID is ambiguous; use more characters.");return false;}
        $uuid=(string)array_key_first($matches);$app=$matches[$uuid];
        unset($this->state["applications"][$f["faction_id"]][$uuid]);
        if($accept){
            if($this->plugin->getDatabase()->getFactionForPlayer($uuid)!==null){
                $this->save();$actor->sendMessage("§cApplicant already joined another faction; application removed.");return false;
            }
            $maximum=max(2,(int)$this->plugin->getConfig()->getNested("factions.maximum-members",30));
            if(count($this->plugin->getDatabase()->getFactionMembers($f["faction_id"])) >= $maximum){
                $this->save();$actor->sendMessage("§cYour faction is full; application removed.");return false;
            }
            try{$this->plugin->getDatabase()->addFactionMember($f["faction_id"],$uuid,time());}
            catch(\Throwable $e){$this->save();$actor->sendMessage("§cCould not approve application: ".$e->getMessage());return false;}
            $actor->sendMessage("§aApproved ".$app["name"]."'s application.");
            $online=$this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($uuid));
            if($online instanceof Player){$online->sendMessage("§aYour application to §f".$f["name"]." §awas accepted.");}
            $this->plugin->getHistory()->record("faction_recruit",$actor->getName(),$app["name"],$f["name"],"Recruitment application approved",2);
        }else{
            $actor->sendMessage("§eRejected ".$app["name"]."'s application.");
            $online=$this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($uuid));
            if($online instanceof Player){$online->sendMessage("§cYour application to §f".$f["name"]." §cwas declined.");}
            $this->plugin->getHistory()->record("faction_reject",$actor->getName(),$app["name"],$f["name"],"Recruitment application rejected",1);
        }
        $this->save();return true;
    }

    public function lookingForFaction(Player $player,string $note="") : void{
        if($this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString())!==null){
            $player->sendMessage("§cLeave your current faction before posting LFF.");return;
        }
        $note=trim(preg_replace('/[§\x00-\x1F]/u',"",$note)??"");
        $this->state["lff"][$player->getUniqueId()->toString()]=["name"=>$player->getName(),"note"=>substr($note,0,100),"time"=>time()];
        $this->save();
        $player->sendMessage("§aYou are now listed as Looking For Faction. Use §f/f lff §ato view the board.");
        $this->plugin->getServer()->broadcastMessage("§6[LFF] §f".$player->getName()." §7is looking for a faction.");
        $this->plugin->getHistory()->record("lff_post",$player->getName(),"","","Player posted a Looking For Faction listing",1);
    }

    public function showLff(Player $viewer) : void{
        $this->pruneLff();
        $viewer->sendMessage("§6LOOKING FOR FACTION §7— §f".count($this->state["lff"])." listings");
        foreach($this->state["lff"] as $entry){
            $suffix=$entry["note"]!==""?" §8| §7".$entry["note"]:"";
            $viewer->sendMessage("§e".$entry["name"].$suffix." §8| §7/f invite ".$entry["name"]);
        }
        if($this->state["lff"]===[]){$viewer->sendMessage("§7No active LFF listings.");}
        // AI free agents are on the board too: role, gear tier,
        // personality and playstyle, from the recruitment pool and
        // from AI factions that were wiped. Invite with
        // /f invite <name> [wage] [gear] — they accept or decline.
        $ai = $this->plugin->getPlayerFactionAi();
        if($ai !== null){
            $agents = $ai->freeAgents();
            if($agents !== []){
                $viewer->sendMessage("§bAI FREE AGENTS §7— §f" . count($agents) . " looking for a faction");
                foreach($agents as $agent){
                    $viewer->sendMessage("§b" . $agent["name"] . " §8| §7" . $agent["role"] . " §8| §7gear T" . (int)($agent["gearTier"] ?? 1) . " §8| §7" . ($agent["personality"] ?? "") . " §8| §7" . ($agent["playstyle"] ?? "") . " §8| §7/f invite " . $agent["name"] . " [wage] [gear]");
                }
            }
        }
    }

    /**
     * Applications older than APPLICATION_EXPIRY_SECONDS lapse. Returns
     * how many were removed. Pure over the state array so tests can verify
     * the rule without a server.
     *
     * @param array<string, array<string, array<string, array<string, mixed>>>> $applications
     * @return array{applications: array, removed: int}
     */
    public static function pruneExpiredApplications(array $applications, int $now) : array{
        $removed = 0;
        foreach($applications as $fid => $apps){
            if(!is_array($apps)){ continue; }
            foreach($apps as $uuid => $app){
                if((int)($app["applied"] ?? 0) + self::APPLICATION_EXPIRY_SECONDS <= $now){
                    unset($applications[$fid][$uuid]);
                    ++$removed;
                }
            }
            if(($applications[$fid] ?? []) === []){ unset($applications[$fid]); }
        }
        return ["applications" => $applications, "removed" => $removed];
    }

    private function pruneApplications() : void{
        $result = self::pruneExpiredApplications($this->state["applications"], time());
        if($result["removed"] > 0){
            $this->state["applications"] = $result["applications"];
            $this->save();
        }
    }

    private function pruneLff() : void{
        $cutoff=time()-604800;$changed=false;
        foreach($this->state["lff"] as $uuid=>$entry){if((int)($entry["time"]??0)<$cutoff){unset($this->state["lff"][$uuid]);$changed=true;}}
        if($changed){$this->save();}
    }

    public function purgeFaction(string $factionId) : void{
        unset($this->state["applications"][$factionId]);
        $this->save();
    }

    public function kick(Player $actor,string $targetName) : bool{
        $f=$this->plugin->getDatabase()->getFactionForPlayer($actor->getUniqueId()->toString());
        if($f===null||$f["role"]!=="leader"){
            $actor->sendMessage("§cOnly the faction leader can kick members.");return false;
        }
        $target=$this->plugin->getServer()->getPlayerExact($targetName);
        if(!$target instanceof Player){$actor->sendMessage("§cTarget must be online for this kick.");return false;}
        $targetFaction=$this->plugin->getDatabase()->getFactionForPlayer($target->getUniqueId()->toString());
        if($targetFaction===null||$targetFaction["faction_id"]!==$f["faction_id"]||$targetFaction["role"]==="leader"){
            $actor->sendMessage("§cThat player is not a kickable member of your faction.");return false;
        }
        $this->plugin->getDatabase()->removeFactionMember($target->getUniqueId()->toString());
        unset($this->state["lff"][$target->getUniqueId()->toString()]);
        $this->save();
        $target->sendMessage("§cYou were removed from faction §f".$f["name"]."§c.");
        $actor->sendMessage("§aRemoved §f".$target->getName()." §afrom your faction.");
        $this->plugin->getHistory()->record("faction_kick",$actor->getName(),$target->getName(),$f["name"],"Faction leader removed a member",3);
        return true;
    }
}
