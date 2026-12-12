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
                // AI members are kicked through the same path (their
                // membership is real DB membership with a deterministic
                // UUID — see PlayerFactionAiService::kickAi).
                if($this->plugin->getPlayerFactionAi()?->kickAi($this->plugin, $sender, $value)){
                    return true;
                }
                $this->plugin->getFactionRecruitment()->kick($sender,$value);
                return true;
            case "trust":
                if($value === ""){ $sender->sendMessage("§cUsage: /f trust <online-player> [1=containers|2=+vaults] [expiry-hours] — or /f trust list"); return true; }
                $trustParts = preg_split('/\s+/', trim($value)) ?: [];
                if(strtolower((string)($trustParts[0] ?? "")) === "list"){
                    $this->plugin->getFactionTrust()->showTrustList($sender);
                    return true;
                }
                $this->plugin->getFactionTrust()->trust($sender, (string)($trustParts[0] ?? ""), true, (int)($trustParts[1] ?? 1), max(0, (int)($trustParts[2] ?? 0)));
                return true;
            case "untrust":
                if($value === ""){ $sender->sendMessage("§cUsage: /f untrust <player> (works offline)"); return true; }
                $this->plugin->getFactionTrust()->trust($sender, $value, false);
                return true;
            case "audit":
                $this->plugin->getFactionTrust()->showAudit($sender);
                return true;
            case "invite":
                if($value === ""){ $sender->sendMessage("§cUsage: /f invite <online-player or AI name>"); return true; }
                // AI free agents (LFF board + met in-world) accept or
                // decline on personality, reputation, funds and the offer
                // — never forced. Usage: /f invite <ai-name> [wage] [gear]
                // e.g. /f invite Kael 500 gear
                $inviteParts = preg_split('/\s+/', trim($value)) ?: [];
                $ai = $this->plugin->getPlayerFactionAi();
                if($ai !== null && $ai->isFreeAgent((string)($inviteParts[0] ?? ""))){
                    $wage = (int)($inviteParts[1] ?? 0);
                    $gearPromise = in_array(strtolower((string)($inviteParts[2] ?? "")), ["gear", "yes", "true"], true);
                    $ai->recruit($this->plugin, $sender, (string)$inviteParts[0], $wage, $gearPromise, random_int(0, 9999) / 10000, time());
                    return true;
                }
                $this->plugin->getFactions()->invite($sender, $value);
                return true;
            case "accept":
                $this->plugin->getFactions()->acceptInvite($sender);
                return true;
            case "promote":
            case "officer":
                if($value === ""){ $sender->sendMessage("§cUsage: /f promote <online-member>"); return true; }
                if($this->plugin->getPlayerFactionAi()?->promoteAi($this->plugin, $sender, $value, true)){
                    return true;
                }
                $this->plugin->getFactions()->promote($sender, $value, true);
                return true;
            case "demote":
                if($value === ""){ $sender->sendMessage("§cUsage: /f demote <online-officer>"); return true; }
                if($this->plugin->getPlayerFactionAi()?->promoteAi($this->plugin, $sender, $value, false)){
                    return true;
                }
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
                // /f claim suggest — your AI members pick the best free
                // chunk (corners first, then Warzone edge, never inside
                // another faction's buffer). /f claim on its own claims
                // the chunk you are standing in, as before.
                if(strtolower(trim($value)) === "suggest"){
                    $this->plugin->getPlayerFactionAi()?->suggestClaims($this->plugin, $sender);
                    return true;
                }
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
            case "spy":
            case "spies":
                $this->spyCommand($sender, $value);
                return true;
            case "merc":
            case "mercs":
                $this->mercCommand($sender, $value);
                return true;
            case "raidstatus":
                $this->raidStatusCommand($sender);
                return true;
            case "banner":
                // /f banner — $100,000 + 500 souls, 1 active, lasts 10s,
                // /f assist uses it (5s teleport). Cannot be placed in
                // the End. The Warzone help beacon: free base members
                // respond to it.
                $this->plugin->getPlayerFactionAi()?->placeBanner($this->plugin, $sender, time());
                return true;
            case "assist":
                // /f assist — call free AI members to you (30s travel, 5s
                // via an active banner). Allied AI factions answer too.
                // Members choose: busy, undergeared or disloyal members
                // do not come — nobody is force-teleported.
                $this->plugin->getPlayerFactionAi()?->assist($this->plugin, $sender, time());
                return true;
            case "ai":
                // /f ai — your AI members: status | collect | gear <name>
                // | build — status shows members, loyalty, requests,
                // deliveries and banner; collect takes queued gear;
                // gear <name> hands the held item to a member; build
                // builds the faction base at your claim.
                $aiParts = preg_split('/\s+/', trim($value)) ?: [];
                $aiAction = strtolower((string)($aiParts[0] ?? "status"));
                $aiService = $this->plugin->getPlayerFactionAi();
                if($aiService === null){ $sender->sendMessage("§cAI members are not ready yet."); return true; }
                if($aiAction === "collect"){
                    $aiService->deliverPending($this->plugin, $sender);
                }elseif($aiAction === "gear" && isset($aiParts[1])){
                    $aiService->giveGear($this->plugin, $sender, (string)$aiParts[1]);
                }elseif($aiAction === "build"){
                    $this->plugin->getFactionBaseBuilder()?->buildBase($this->plugin, $sender);
                }else{
                    $aiService->showStatus($this->plugin, $sender);
                }
                return true;
            case "chest":
                // /f chest — the faction gear chest: sets your AI members
                // made, stored as real items at /f home. Tap to take,
                // deposit the held item. Enemy raids can loot at most 3
                // items and only during Raid Status.
                $this->plugin->getFactionGearChest()?->openChest($this->plugin, $sender);
                return true;
            case "raidstop":
                $this->plugin->getFactionCampaign()->stopRaid($sender);
                return true;
            default:
                $sender->sendMessage("§cUsage: /f <create|apply|applications|acceptapp|rejectapp|lff|kick|trust|untrust|audit|invite|accept|leave|disband|info|claim|unclaim|unclaimall|map|shield|showpremiumclaims|power|points|chunk|top|order|waypoint|raid|raidstop|testwar|spy|merc|raidstatus>");
                return true;
        }
    }

    /**
     * /f spy — spies (chunk 2, design delegated to Muse, built fully).
     * /f spy <scout|infiltrate|deep_cover> <AI faction> — leader-only,
     * paid from the real faction bank before the contract starts.
     * /f spy intel <id> — read the latest intel (the director's real
     * snapshot, never invented). /f spy list — active contracts.
     * /f spy sweep — counter-intelligence sweep against your own faction
     * ($10,000, doubles detection for 1h, 25% flat immediate expose).
     */
    private function spyCommand(Player $sender, string $value) : void{
        $spies = $this->plugin->getSpies();
        if($spies === null){ $sender->sendMessage("§cSpies are not ready yet."); return; }
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
        if($faction === null){ $sender->sendMessage("§cYou are not in a faction."); return; }
        $factionId = (string)$faction["faction_id"];
        $parts = preg_split('/\s+/', trim($value)) ?: [];
        $action = strtolower((string)($parts[0] ?? "list"));
        if($action === "list"){
            $active = $spies->activeFor($factionId);
            if($active === []){ $sender->sendMessage("§7Your faction has no active spy contracts."); return; }
            $sender->sendMessage("§6§lSPIES §7— active contracts:");
            foreach($active as $contract){
                $sender->sendMessage("§7- §f#" . $contract["id"] . " " . $contract["kind"] . " §7into §f" . $contract["target"] . " §7— reports §f" . ($contract["reports"] ?? 0) . " §7— ends §f" . gmdate("H:i", (int)$contract["ends_at"] - time()) . " §7from now");
            }
            return;
        }
        if($action === "sweep"){
            if(($faction["role"] ?? "") !== "leader"){ $sender->sendMessage("§cOnly the faction leader can run a counter-intelligence sweep."); return; }
            if(!$this->plugin->getEconomy()->debitFactionBankById($factionId, \Network\Core\Factions\SpyService::COUNTER_INTEL_COST, "counter-intel sweep")){
                $sender->sendMessage("§cCounter-intelligence sweep costs §f$" . number_format(\Network\Core\Factions\SpyService::COUNTER_INTEL_COST) . " §c— the faction bank cannot cover it.");
                return;
            }
            $result = $spies->counterIntelSweep($factionId, random_int(0, 9999) / 10000);
            $sender->sendMessage($result === "exposed"
                ? "§6§lSPIES §8>> §aSweep caught an enemy spy in your faction! They are exposed."
                : "§6§lSPIES §8>> §eSweep complete — no spy found. Detection is doubled for the next hour.");
            return;
        }
        if($action === "intel"){
            $id = (int)($parts[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /f spy intel <contract id>"); return; }
            $contract = null;
            foreach($spies->activeFor($factionId) as $c){ if((int)$c["id"] === $id){ $contract = $c; break; } }
            if($contract === null){ $sender->sendMessage("§cNo active contract #" . $id . " for your faction."); return; }
            $target = null;
            foreach($this->plugin->getFactionCampaign()->getFactions() as $f){ if((string)$f["id"] === (string)$contract["target"]){ $target = $f; break; } }
            $director = $this->plugin->getAiFactionDirector();
            $topGrudge = $director->getTopGrudge((string)$contract["target"]);
            $intel = $spies->intelFor($id, [
                "strength" => (int)($target["power"] ?? 0),
                "stockpile" => $director->getStockpile((string)$contract["target"]),
                "war_score" => (int)($topGrudge["score"] ?? 0),
                "goal" => (string)($director->getFactionMemory((string)$contract["target"])["goal"] ?? ""),
            ]);
            if($intel === null){ $sender->sendMessage("§cThat contract has no intel to report."); return; }
            $sender->sendMessage("§6§lSPY INTEL §7— §f" . $intel["target"] . " §7(" . $intel["kind"] . ")");
            $sender->sendMessage("§7Strength (power): §f" . $intel["strength"]);
            if(isset($intel["stockpile"])){ $sender->sendMessage("§7Stockpile: §f" . json_encode($intel["stockpile"])); }
            if(isset($intel["war_score"])){ $sender->sendMessage("§7Top grudge score: §f" . $intel["war_score"]); }
            if(isset($intel["goal"]) && $intel["goal"] !== ""){ $sender->sendMessage("§7Current goal: §f" . $intel["goal"]); }
            return;
        }
        $kind = match($action){
            "scout" => \Network\Core\Factions\SpyService::KIND_SCOUT,
            "infiltrate" => \Network\Core\Factions\SpyService::KIND_INFILTRATE,
            "deep_cover", "deepcover" => \Network\Core\Factions\SpyService::KIND_DEEP_COVER,
            default => "",
        };
        if($kind === ""){
            $sender->sendMessage("§cUsage: /f spy <scout|infiltrate|deep_cover> <AI faction> | /f spy intel <id> | /f spy list | /f spy sweep");
            $sender->sendMessage("§7Scout §f$25,000§7/1h, Infiltrate §f$60,000§7/6h, Deep Cover §f$150,000§7/24h — paid from the faction bank.");
            return;
        }
        if(($faction["role"] ?? "") !== "leader"){ $sender->sendMessage("§cOnly the faction leader can hire spies."); return; }
        $targetName = trim((string)($parts[1] ?? ""));
        $targetId = null;
        foreach($this->plugin->getFactionCampaign()->getFactions() as $f){
            if(strcasecmp((string)$f["name"], $targetName) === 0){ $targetId = (string)$f["id"]; break; }
        }
        if($targetId === null){ $sender->sendMessage("§cNo AI faction named §f" . $targetName . "§c. Use /f raid to list targets."); return; }
        if($spies->activeFor($factionId) !== []){
            foreach($spies->activeFor($factionId) as $c){
                if((string)$c["target"] === $targetId){ $sender->sendMessage("§cYou already have an active spy contract against §f" . $targetName . "§c."); return; }
            }
        }
        $cost = \Network\Core\Factions\SpyService::costFor($kind) ?? 0;
        if(!$this->plugin->getEconomy()->debitFactionBankById($factionId, $cost, "spy contract: " . $kind)){
            $sender->sendMessage("§cA " . $kind . " contract costs §f$" . number_format($cost) . " §c— the faction bank cannot cover it.");
            return;
        }
        $id = $spies->startContract($factionId, $targetId, $kind);
        if($id === 0){
            $this->plugin->getEconomy()->creditFactionBank($factionId, $cost, "spy contract refund");
            $sender->sendMessage("§cThe spy contract could not be started — your money was refunded.");
            return;
        }
        $sender->sendMessage("§6§lSPIES §8>> §a" . ucfirst($kind) . " contract started against §f" . $targetName . " §a(contract §f#" . $id . "§a, §f$" . number_format($cost) . "§a). Use §f/f spy intel " . $id . " §ato read reports.");
    }

    /**
     * /f merc — mercenaries (chunk 2). /f merc hire <grunt|archer|guardian|
     * berserker> <hours> — leader-only, paid upfront from the real faction
     * bank (fee + wage for the full contract). Mercenaries are NOT faction
     * members (no power/member caps, no /f top), but DO count as fighters
     * in wars and derp fights, with kills credited to the employer.
     * Loyalty starts at 70 and falls when abandoned, unpaid or betrayed;
     * below 30 a mercenary may defect to your enemy or desert with gear.
     * /f merc list — active contracts.
     */
    private function mercCommand(Player $sender, string $value) : void{
        $mercs = $this->plugin->getMercenaries();
        if($mercs === null){ $sender->sendMessage("§cMercenaries are not ready yet."); return; }
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
        if($faction === null){ $sender->sendMessage("§cYou are not in a faction."); return; }
        $factionId = (string)$faction["faction_id"];
        $parts = preg_split('/\s+/', trim($value)) ?: [];
        $action = strtolower((string)($parts[0] ?? "list"));
        if($action === "list"){
            $active = $mercs->activeFor($factionId);
            if($active === []){ $sender->sendMessage("§7Your faction has no hired mercenaries."); return; }
            $sender->sendMessage("§6§lMERCENARIES §7— active contracts:");
            foreach($active as $contract){
                $sender->sendMessage("§7- §f#" . $contract["id"] . " " . $contract["class"] . " §7— loyalty §f" . $contract["loyalty"] . " §7— kills §f" . $contract["kills"] . " §7— ends §f" . gmdate("H:i", (int)$contract["expiresAt"] - time()) . " §7from now");
            }
            return;
        }
        if($action !== "hire"){
            $sender->sendMessage("§cUsage: /f merc hire <grunt|archer|guardian|berserker> <hours> | /f merc list");
            $sender->sendMessage("§7Grunt §f$15,000+$2,000/h§7 (2h), Archer §f$25,000+$3,000/h§7 (4h), Guardian §f$40,000+$4,000/h§7 (6h), Berserker §f$50,000+$6,000/h§7 (4h).");
            return;
        }
        if(($faction["role"] ?? "") !== "leader"){ $sender->sendMessage("§cOnly the faction leader can hire mercenaries."); return; }
        $class = strtolower((string)($parts[1] ?? ""));
        $hours = max(1, (int)($parts[2] ?? 1));
        $baseCost = \Network\Core\Factions\MercenaryService::totalCost($class, $hours);
        if($baseCost === null){ $sender->sendMessage("§cUnknown mercenary class §f" . $class . "§c. Classes: grunt, archer, guardian, berserker."); return; }
        // Mercenary self-interest (Checkpoint 2.1): the hire evaluates
        // pay vs risk and employer reputation. A greedy/cautious merc
        // counters; pay the demanded price with /f merc hire <class>
        // <hours> <pay> or walk away. No money moves on a counter.
        $offered = isset($parts[3]) ? max(0, (int)$parts[3]) : $baseCost;
        $traits = \Network\Core\Factions\MercenaryService::traits($class, "freelance", $factionId);
        $rep = $this->plugin->getUnifiedReputation();
        $employerRep = $rep !== null ? max(0.0, min(1.0, $rep->score($factionId, 50) / 100.0)) : 0.5;
        $offer = \Network\Core\Factions\MercenaryService::evaluateOffer($class, $hours, $offered, 0.5, $employerRep, $traits);
        if($offer["decision"] === "refuse"){
            $sender->sendMessage("§6§lMERCENARIES §8>> §cThe " . $class . " refused the contract: " . $offer["reason"] . ".");
            return;
        }
        if($offer["decision"] === "counter"){
            $sender->sendMessage("§6§lMERCENARIES §8>> §eThe " . $class . " counters at §f$" . number_format($offer["demanded"]) . "§e (" . $offer["reason"] . "). Pay it: §f/f merc hire " . $class . " " . $hours . " " . $offer["demanded"]);
            return;
        }
        $cost = $offered;
        if(!$this->plugin->getEconomy()->debitFactionBankById($factionId, $cost, "mercenary hire: " . $class)){
            $sender->sendMessage("§cHiring a " . $class . " for " . $hours . "h costs §f$" . number_format($cost) . " §c— the faction bank cannot cover it.");
            return;
        }
        $id = $mercs->hire($factionId, $class, $hours, "freelance");
        if($id === 0){
            $this->plugin->getEconomy()->creditFactionBank($factionId, $cost, "mercenary hire refund");
            $sender->sendMessage("§cThe mercenary could not be hired (at most 5 active per faction) — your money was refunded.");
            return;
        }
        $sender->sendMessage("§6§lMERCENARIES §8>> §aHired a §f" . $class . " §afor §f" . $hours . "h §a(contract §f#" . $id . "§a, §f$" . number_format($cost) . "§a, loyalty 70). They fight for you in wars and derp fights.");
    }

    /** /f raidstatus — Raid Status (chunk 2, CosmicPE raid mechanics). */
    private function raidStatusCommand(Player $sender) : void{
        $raid = $this->plugin->getRaidStatus();
        if($raid === null){ $sender->sendMessage("§cRaid Status is not ready yet."); return; }
        $pos = $sender->getPosition();
        $remaining = $raid->remaining($sender->getWorld()->getFolderName(), $pos->getFloorX() >> 4, $pos->getFloorZ() >> 4);
        if($remaining <= 0){
            $sender->sendMessage("§6§lRAID STATUS §8>> §aNo Raid Status on this claim. TNT entering an enemy claim triggers 15 minutes of Raid Status: Gen Buckets and unclaiming are blocked, and logging out in an enemy raid claim sends you to spawn.");
            return;
        }
        $sender->sendMessage("§6§lRAID STATUS §8>> §cThis claim is under Raid Status for §f" . gmdate("i:s", $remaining) . "§c. Gen Buckets and unclaiming are blocked here.");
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
