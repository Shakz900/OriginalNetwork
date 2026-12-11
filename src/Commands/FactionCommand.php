<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class FactionCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("faction", "Faction management, diplomacy, territory, spawners, bank, outposts and warfare", "/faction <create|apply|ally|truce|enemy|diplomacy|sethome|home|focus|outposts|spawner|level|upgrade|warscore|applications|acceptapp|rejectapp|lff|kick|promote|demote|leader|bank|trust|untrust|audit|invite|accept|leave|disband|info|claim|unclaim|unclaimall|map|showpremiumclaims|power|points|chunk|top|order|waypoint|raid|raidstop|testwar>");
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
                $this->plugin->getBotTeamMatches()->stopTestWar($sender);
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
                if($value === ""){ $sender->sendMessage("§cUsage: /f promote <online-member>"); return true; }
                $this->plugin->getFactions()->promote($sender, $value, true);
                return true;
            case "demote":
                if($value === ""){ $sender->sendMessage("§cUsage: /f demote <online-officer>"); return true; }
                $this->plugin->getFactions()->promote($sender, $value, false);
                return true;
            case "leader":
            case "transfer":
                if($value === ""){ $sender->sendMessage("§cUsage: /f leader <online-member>"); return true; }
                $this->plugin->getFactions()->transferLeadership($sender, $value);
                return true;
            case "ally":
            case "truce":
                if($value === ""){ $sender->sendMessage("§cUsage: /f " . $subcommand . " <faction>"); return true; }
                $this->plugin->getFactionDiplomacy()->request($sender, $subcommand, $value);
                return true;
            case "enemy":
                if($value === ""){ $sender->sendMessage("§cUsage: /f enemy <faction>"); return true; }
                $this->plugin->getFactionDiplomacy()->setEnemy($sender, $value);
                return true;
            case "diplomacy":
                $diplomacyArgs = preg_split('/\s+/', trim($value)) ?: [];
                if(strtolower((string)($diplomacyArgs[0] ?? "status")) === "accept" && isset($diplomacyArgs[1])){
                    $this->plugin->getFactionDiplomacy()->accept($sender, (string)$diplomacyArgs[1]);
                }elseif(strtolower((string)($diplomacyArgs[0] ?? "status")) === "decline" && isset($diplomacyArgs[1])){
                    $this->plugin->getFactionDiplomacy()->decline($sender, (string)$diplomacyArgs[1]);
                }elseif(strtolower((string)($diplomacyArgs[0] ?? "status")) === "cancel" && isset($diplomacyArgs[1])){
                    $this->plugin->getFactionDiplomacy()->cancel($sender, (string)$diplomacyArgs[1]);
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
            case "focus":
                if($value === ""){
                    $this->plugin->getFactionDiplomacy()->showFocus($sender);
                    return true;
                }
                if(strtolower(trim($value)) === "clear"){
                    $this->plugin->getFactionDiplomacy()->clearFocus($sender);
                    return true;
                }
                $target = $this->plugin->getServer()->getPlayerExact($value);
                if($target instanceof Player){
                    if($this->plugin->getFactionDiplomacy()->setFocus($sender, $target)){
                        $sender->sendMessage("§6§lFACTION FOCUS §r§f" . $target->getName() . " §7is now your faction's focus target.");
                    }
                    return true;
                }
                // No online player by that name: try a faction name (the
                // whole enemy faction is focused and highlighted).
                $faction = $this->plugin->getDatabase()->getFactionByName($value);
                if(is_array($faction) && isset($faction["faction_id"], $faction["name"])){
                    if($this->plugin->getFactionDiplomacy()->setFocusFaction($sender, (string)$faction["faction_id"], (string)$faction["name"])){
                        $sender->sendMessage("§6§lFACTION FOCUS §r§f" . $faction["name"] . " §7is now your faction's focus target.");
                    }
                    return true;
                }
                $sender->sendMessage("§cNo online player or faction named §f" . $value . "§c.");
                return true;
            case "outposts":
                $this->plugin->getFactionOutposts()->show($sender);
                return true;
            case "level":
            case "progress":
                $this->plugin->getFactionProgression()->show($sender);
                return true;
            case "upgrade":
                if($value === ""){ $sender->sendMessage("§cUsage: /f upgrade <territory|power|income|members>"); return true; }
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
            case "unclaimall":
                $this->plugin->getFactionTerritory()->unclaimAll($sender);
                return true;
            case "map":
                $this->plugin->getFactionTerritory()->showMap($sender);
                return true;
            case "showpremiumclaims":
            case "premiumclaims":
                $this->plugin->getFactionTerritory()->showPremiumClaims($sender);
                return true;
            case "shield":
                $this->shieldCommand($sender, $value);
                return true;
            case "bank":
                $bankArgs = preg_split('/\s+/', trim($value)) ?: [];
                $bankAction = strtolower((string)($bankArgs[0] ?? "balance"));
                if($bankAction === "balance"){
                    $this->plugin->getEconomy()->factionBank($sender, "balance");
                    return true;
                }
                if(count($bankArgs) !== 2 || !ctype_digit((string)$bankArgs[1])){
                    $sender->sendMessage("§cUsage: /f bank <balance|deposit|withdraw> [amount]");
                    return true;
                }
                $this->plugin->getEconomy()->factionBank($sender, $bankAction, (int)$bankArgs[1]);
                return true;
            case "power":
                $this->plugin->getFactionTerritory()->showPower($sender);
                return true;
            case "points":
                $pointsFaction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
                if($pointsFaction === null){
                    $sender->sendMessage("§cYou are not in a faction.");
                    return true;
                }
                $sender->sendMessage("§6FACTION POINTS §7— §f" . $pointsFaction["name"] . " §8» §6" . number_format($this->plugin->getFactionTerritory()->getPoints((string)$pointsFaction["faction_id"])) . " pts");
                $sender->sendMessage("§7Points come from KOTH wins, skirmish wins, raids and placed wealth. See §f/f top §7for the leaderboard.");
                return true;
            case "chunk":
                $position = $sender->getPosition();
                $chunkX = $position->getFloorX() >> 4;
                $chunkZ = $position->getFloorZ() >> 4;
                $spawners = $this->plugin->getFactionSpawners()->getSpawnersInChunk($sender->getWorld()->getFolderName(), $chunkX, $chunkZ);
                if($spawners === []){
                    $sender->sendMessage("§7No registered spawners in this chunk (" . $chunkX . ", " . $chunkZ . ").");
                    return true;
                }
                $byType = [];
                $totalValue = 0;
                foreach($spawners as $spawner){
                    $byType[$spawner["type"]] = ($byType[$spawner["type"]] ?? 0) + 1;
                    $totalValue += (int)FactionSpawnerService::MOB_TYPES[$spawner["type"]]["value"];
                }
                $sender->sendMessage("§6CHUNK SPAWNERS §7— chunk (" . $chunkX . ", " . $chunkZ . ") §8» §f" . count($spawners) . " registered §8| §7total value §a$" . number_format($totalValue));
                foreach($byType as $type => $typeCount){
                    $data = FactionSpawnerService::MOB_TYPES[$type];
                    $sender->sendMessage("§7- §f" . FactionSpawnerService::displayName($type) . " §7x" . $typeCount . " §8— §a$" . number_format((int)$data["value"]) . " §7each, §6" . (int)$data["points"] . " pts §7each");
                }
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
                    $this->plugin->getBotTeamMatches()->stopTestWar($sender);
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
                $sender->sendMessage("§cUsage: /f <create|apply|applications|acceptapp|rejectapp|lff|kick|trust|untrust|audit|invite|accept|leave|disband|info|claim|unclaim|unclaimall|map|shield|showpremiumclaims|power|points|chunk|top|order|waypoint|raid|raidstop|testwar>");
                return true;
        }
    }

    /**
     * /f shield — Faction Shield status (wiki: Base Building Guide),
     * visible to all members. /f shield set <HH:MM> — leader-only,
     * configures the daily 8-hour window start; refused inside the
     * reconfiguration lockout (1h before until 1h after the window).
     */
    private function shieldCommand(Player $sender, string $value): void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
        if($faction === null){
            $sender->sendMessage("§cYou are not in a faction.");
            return;
        }
        $shield = $this->plugin->getShield();
        $factionId = (string)$faction["faction_id"];
        $parts = preg_split('/\s+/', trim($value)) ?: [];
        if(strtolower((string)($parts[0] ?? "")) === "set"){
            if(($faction["role"] ?? "") !== "leader"){
                $sender->sendMessage("§cOnly the faction leader can configure the shield.");
                return;
            }
            $minute = \Network\Core\Factions\FactionShieldRules::parseStartTime((string)($parts[1] ?? ""));
            if($minute === null){
                $sender->sendMessage("§cUsage: /f shield set <HH:MM> (24-hour time, e.g. 20:00).");
                return;
            }
            if(!$shield->setStartMinute($factionId, $minute)){
                $sender->sendMessage("§cShield timings cannot be changed from 1 hour before until 1 hour after the shield window.");
                return;
            }
            $sender->sendMessage("§aFaction shield set to start daily at §f" . \Network\Core\Factions\FactionShieldRules::formatStartMinute($minute) . "§a (8 hours).");
            return;
        }
        $status = $shield->status($factionId);
        $start = \Network\Core\Factions\FactionShieldRules::formatStartMinute((int)$status["start_minute"]);
        $sender->sendMessage("§6§lFACTION SHIELD §7— §f" . $faction["name"]);
        $sender->sendMessage("§7Daily window: §f" . $start . " §7for §f8 hours§7." . ($status["configured"] ? "" : " §8(Not configured yet — default midnight. Leader: /f shield set <HH:MM>.)"));
        if($status["active"]){
            $sender->sendMessage("§aShield is ACTIVE §7— base claims are protected from explosive damage until §f" . date("H:i", (int)$status["window_end"]) . "§7.");
        }else{
            $sender->sendMessage("§7Shield is not active. Next window: §f" . date("H:i", (int)$status["next_start"]) . "§7.");
        }
        $sender->sendMessage("§7Custom blocks and spawners are protected from 1 hour before until 1 hour after the window. Raid and premium claims are never protected.");
    }
}
