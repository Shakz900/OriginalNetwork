<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class FactionCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("faction", "Faction management, diplomacy, territory, spawners, bank, outposts and warfare", "/faction <create|apply|ally|truce|enemy|diplomacy|sethome|home|outposts|spawner|level|upgrade|warscore|applications|acceptapp|rejectapp|lff|kick|promote|demote|leader|bank|trust|untrust|audit|invite|accept|leave|disband|info|claim|unclaim|power|top|order|waypoint|raid|raidstop|testwar>");
        $this->setAliases(["f","testwar"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }

        if(strtolower($commandLabel)==="testwar"){
            if(strtolower((string)($args[0]??""))==="stop"){
                $this->plugin->getBotTeamMatches()->stopTemporaryWar($sender);
                return true;
            }
            $enemy=(string)($args[0]??"");
            $location=strtolower((string)($args[1]??"warzone"));
            $archetype=strtolower((string)($args[2]??"attack"));
            if($enemy===""){
                $sender->sendMessage("§eUsage: /testwar <enemy-faction> [warzone|base] [tank|attack|bow|runner|yeti|dragon|yijki|supreme|koth]");
                $sender->sendMessage("§7Stop: §f/testwar stop");
                return true;
            }
            $this->plugin->getBotTeamMatches()->startFactionWar($sender,$enemy,$location,$archetype);
            return true;
        }        $subcommand = strtolower($args[0] ?? "info");
        $value = implode(" ", array_slice($args, 1));
        switch($subcommand){
            case "create":
                if($value === ""){
                    $sender->sendMessage("§cUsage: /faction create <name>");
                    return true;
                }
                $this->plugin->getFactions()->create($sender, $value);
                return true;
            case "join":
                if($value === ""){
                    $sender->sendMessage("§cUsage: /faction join <name>");
                    return true;
                }
                $sender->sendMessage("§cDirect joining is disabled. Apply with /f apply <faction> so leaders can vet applicants.");
                return true;
            case "apply":
                if($value === ""){ $sender->sendMessage("§cUsage: /f apply <faction>"); return true; }
                $this->plugin->getFactionRecruitment()->apply($sender,$value);
                return true;
            case "applications":
            case "apps":
                $this->plugin->getFactionRecruitment()->listApplications($sender);
                return true;
            case "acceptapp":
                if($value === ""){ $sender->sendMessage("§cUsage: /f acceptapp <uuid-prefix>"); return true; }
                $this->plugin->getFactionRecruitment()->decide($sender,$value,true);
                return true;
            case "rejectapp":
                if($value === ""){ $sender->sendMessage("§cUsage: /f rejectapp <uuid-prefix>"); return true; }
                $this->plugin->getFactionRecruitment()->decide($sender,$value,false);
                return true;
            case "lff":
                if($value===""){ $this->plugin->getFactionRecruitment()->showLff($sender); }
                else{ $this->plugin->getFactionRecruitment()->lookingForFaction($sender,$value); }
                return true;
            case "kick":
                if($value===""){ $sender->sendMessage("§cUsage: /f kick <online-member>"); return true; }
                $this->plugin->getFactionRecruitment()->kick($sender,$value);
                return true;
            case "trust":
                if($value === ""){ $sender->sendMessage("§cUsage: /f trust <online-player>"); return true; }
                $this->plugin->getFactionTrust()->trust($sender, $value, true);
                return true;
            case "untrust":
                if($value === ""){ $sender->sendMessage("§cUsage: /f untrust <online-player>"); return true; }
                $this->plugin->getFactionTrust()->trust($sender, $value, false);
                return true;
            case "audit":
                $this->plugin->getFactionTrust()->showAudit($sender);
                return true;
            case "invite":
                if($value === ""){ $sender->sendMessage("§cUsage: /f invite <online-player>"); return true; }
                $this->plugin->getFactions()->invite($sender, $value);
                return true;
            case "accept":
                $this->plugin->getFactions()->acceptInvite($sender);
                return true;
            case "promote":
            case "officer":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f promote <online-member>"); return true; }
                $this->plugin->getFactions()->promote($sender, $value, true);
                return true;
            case "demote":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f demote <online-officer>"); return true; }
                $this->plugin->getFactions()->promote($sender, $value, false);
                return true;
            case "leader":
            case "transfer":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f leader <online-member>"); return true; }
                $this->plugin->getFactions()->transferLeadership($sender, $value);
                return true;
            case "ally":
            case "truce":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f " . $subcommand . " <faction>"); return true; }
                $this->plugin->getFactionDiplomacy()->request($sender, $subcommand, $value);
                return true;
            case "enemy":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f enemy <faction>"); return true; }
                $this->plugin->getFactionDiplomacy()->setEnemy($sender, $value);
                return true;
            case "diplomacy":
                $diplomacyArgs = preg_split('/\s+/', trim($value)) ?: [];
                if(strtolower((string)($diplomacyArgs[0] ?? "status")) === "accept" && isset($diplomacyArgs[1])){
                    $this->plugin->getFactionDiplomacy()->accept($sender, (string)$diplomacyArgs[1]);
                }else{
                    $this->plugin->getFactionDiplomacy()->status($sender);
                }
                return true;
            case "sethome":
                $this->plugin->getFactionDiplomacy()->setHome($sender);
                return true;
            case "home":
                $this->plugin->getFactionDiplomacy()->home($sender);
                return true;
            case "outposts":
                $this->plugin->getFactionOutposts()->show($sender);
                return true;
            case "level":
            case "progress":
                $this->plugin->getFactionProgression()->show($sender);
                return true;
            case "upgrade":
                if($value === ""){ $sender->sendMessage("Â§cUsage: /f upgrade <territory|power|income|members>"); return true; }
                $this->plugin->getFactionProgression()->upgrade($sender, strtolower(trim($value)));
                return true;
            case "warscore":
            case "warstats":
                $this->plugin->getFactionWars()->show($sender);
                return true;
            case "spawner":
            case "spawners":
                $spawnerAction = strtolower(trim($value));
                if($spawnerAction === "register"){ $this->plugin->getFactionSpawners()->register($sender); }
                elseif($spawnerAction === "upgrade"){ $this->plugin->getFactionSpawners()->upgrade($sender); }
                else{ $this->plugin->getFactionSpawners()->show($sender); }
                return true;
            case "leave":
                $this->plugin->getFactions()->leave($sender);
                return true;
            case "disband":
                $this->plugin->getFactions()->disband($sender);
                return true;
            case "info":
                $this->plugin->getFactions()->showInfo($sender);
                return true;
            case "claim":
                $this->plugin->getFactionTerritory()->claim($sender);
                return true;
            case "unclaim":
                $this->plugin->getFactionTerritory()->unclaim($sender);
                return true;
            case "bank":
                $bankArgs = preg_split('/\s+/', trim($value)) ?: [];
                $bankAction = strtolower((string)($bankArgs[0] ?? "balance"));
                if($bankAction === "balance"){
                    $this->plugin->getEconomy()->factionBank($sender, "balance");
                    return true;
                }
                if(count($bankArgs) !== 2 || !ctype_digit((string)$bankArgs[1])){
                    $sender->sendMessage("Â§cUsage: /f bank <balance|deposit|withdraw> [amount]");
                    return true;
                }
                $this->plugin->getEconomy()->factionBank($sender, $bankAction, (int)$bankArgs[1]);
                return true;
            case "power":
                $this->plugin->getFactionTerritory()->showPower($sender);
                return true;
            case "top":
                $this->plugin->getFactionTerritory()->showTop($sender);
                return true;
            case "order":
                $order=strtolower(trim($value));
                if($order===""){ $sender->sendMessage("§cUsage: /f order <follow|hold|guard>"); return true; }
                $this->plugin->getFactionCampaign()->setCompanionOrder($sender,$order);
                return true;
            case "waypoint":
                $this->plugin->getFactionCampaign()->setHomeWaypoint($sender);
                return true;
            case "testwar":
                if(strtolower((string)($args[1]??""))==="stop"){
                    $this->plugin->getBotTeamMatches()->stop($sender);
                    return true;
                }
                $enemy=(string)($args[1]??"");
                $location=strtolower((string)($args[2]??"warzone"));
                $archetype=strtolower((string)($args[3]??"attack"));
                if($enemy===""){
                    $sender->sendMessage("§eTEMPORARY 10v10 FACTION WAR");
                    $sender->sendMessage("§7Usage: §f/f testwar <enemy-faction> [warzone|base] [tank|attack|bow|runner|yeti|dragon|yijki|supreme|koth]");
                    $sender->sendMessage("§7Stop: §f/f testwar stop");
                    $sender->sendMessage("§7Enemy names: §fVoidLegion, SolarOrder, NebulaKings, Eclipse, Starfall, IronComets, NightRaid, AstralWolves, NovaGuard, DarkMatter, SkyReapers, Obsidian, RiftWalkers, CosmicForge, Frostborn, CrimsonOrbit, PhantomCore, Celestial, RogueGalaxy, TitanForge");
                    return true;
                }
                $this->plugin->getBotTeamMatches()->startFactionWar($sender,$enemy,$location,$archetype);
                return true;
            case "raid":
                if(trim($value)===""){
                    $sender->sendMessage("Usage: /f raid <AI faction name>");
                    $sender->sendMessage("Available targets: ".implode(", ",array_map(static fn(array $f):string=>(string)$f["name"],$this->plugin->getFactionCampaign()->getFactions())));
                    return true;
                }
                foreach($this->plugin->getFactionCampaign()->getFactions() as $aiFaction){
                    if(strcasecmp((string)$aiFaction["name"],trim($value))===0){
                        $this->plugin->getFactionCampaign()->startRaid($sender,(string)$aiFaction["id"]);
                        return true;
                    }
                }
                $sender->sendMessage("AI faction not found. Use /f raid to list targets.");
                return true;
            case "raidstop":
                $this->plugin->getFactionCampaign()->stopRaid($sender);
                return true;
            default:
                $sender->sendMessage("§cUsage: /f <create|apply|applications|acceptapp|rejectapp|lff|kick|trust|untrust|audit|invite|accept|leave|disband|info|claim|unclaim|power|top|order|waypoint|raid|raidstop|testwar>");
                return true;
        }
    }
}
