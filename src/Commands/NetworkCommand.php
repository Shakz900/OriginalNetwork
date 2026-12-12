<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\World\PracticeArenaBuilder;
use Network\Core\UI\MenuForm;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use RuntimeException;
use Throwable;

final class NetworkCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("network", "OriginalNetwork status, maps and diagnostics", "/network [ai|profile|worlds|worldload|botcheck|teamcheck|campaigncheck|mapcheck|formcheck|enchantcheck]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }

        $subcommand = strtolower($args[0] ?? "");
        if($subcommand === "rep"){
            $target = $sender instanceof Player ? $sender : null;
            $requested = $args[1] ?? "";
            if($requested !== ""){
                $target = null;
                foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
                    if(strcasecmp($online->getName(), $requested) === 0){$target = $online; break;}
                }
            }
            if(!$target instanceof Player){$sender->sendMessage("§cUsage: /network rep [online-player]");return true;}
            // Unified reputation (chunk 2): one connected score — social
            // 40% + escrow 50% + history 10%, adjusted by recorded events
            // (betrayals, scams, escrow outcomes, war kills). The three old
            // separate scores are no longer shown anywhere.
            $score = $this->plugin->unifiedReputationScore($target->getUniqueId()->toString());
            $tier = \Network\Core\Player\UnifiedReputationService::tier($score);
            $sender->sendMessage("§6REPUTATION §8» §f".$target->getName()." §8| §e".$score."/100 §8| ".$tier);
            // Vouched-middleman status + progression (2026-12-11): who is
            // vouched, their tier/cap, completed deals and dispute record.
            $middlemen = $this->plugin->getMiddlemen();
            if($middlemen !== null){
                $sender->sendMessage($middlemen->middlemanStatusLine($target->getUniqueId()->toString(), $score));
                $sender->sendMessage($middlemen->middlemanProgressLine($target->getUniqueId()->toString()));
            }
            // Deception warning: low reputation / scam history is visibly
            // suspect; high reputation is trusted. Memory is summed across
            // all AI factions (a repeat scammer is never treated as unknown).
            $memory = $this->plugin->getAiProduction()?->playerMemoryAcrossFactions($target->getUniqueId()->toString()) ?? [];
            $sender->sendMessage(\Network\Core\Economy\DeceptionService::warningLine($score, $memory));
            return true;
        }

        if($subcommand === "history"){
            $sender->sendMessage("§6§lSERVER HISTORY §7— persistent headlines");
            foreach($this->plugin->getHistory()->getEvents(12) as $event){
                $sender->sendMessage("§8[".date("d/m H:i",(int)$event["time"])."] §e".$event["type"]." §7".$event["detail"]);
            }
            if($this->plugin->getHistory()->getEvents(1)===[]){$sender->sendMessage("§7No major events recorded yet.");}
            // Hall of Fame (2026-12-11): past-season records from the
            // season archives — top war score, most KOTH, most war kills,
            // most AI war victories, highest reputation. Top F Top / richest
            // faction is omitted: the archives record no faction wealth.
            $hallOfFame = $this->plugin->getHallOfFame();
            if($hallOfFame !== null){
                foreach($hallOfFame->formatPage($hallOfFame->hallOfFamePage(
                    $this->plugin->getHistory()->getEvents(50),
                    []
                )) as $line){
                    $sender->sendMessage($line);
                }
            }
            return true;
        }

        if($subcommand === "celebrities"){
            $sender->sendMessage("§d§lSERVER CELEBRITIES");
            foreach($this->plugin->getHistory()->getCelebrities() as $celebrity){
                $sender->sendMessage("§e".$celebrity["name"]." §7— ".$celebrity["archetype"]." §8| §f".$celebrity["signature"]);
            }
            return true;
        }

        if($subcommand === "memory"){
            $agent=strtolower($args[1]??"");
            if($agent===""){$sender->sendMessage("§eUsage: /network memory <agent-id>");return true;}
            $memories=$this->plugin->getHistory()->getMemories($agent);
            $sender->sendMessage("§6MEMORY FOR §f".$agent);
            foreach(array_slice(array_reverse($memories),0,10) as $memory){
                $sender->sendMessage("§7".$memory["event"]." §8| §f".$memory["detail"]." §8| §e".date("d/m H:i",(int)$memory["time"]));
            }
            if($memories===[]){$sender->sendMessage("§7No stored memories for that agent ID.");}
            return true;
        }

        if($subcommand === "bounty"){
            // /network bounty place <player> <amount> [reason] — the placer
            // pays the amount from their own wallet up front; the bounty is
            // held by the server and paid to whoever collects it (solo
            // journey claimBounty). Audit fix: ServerHistory placeBounty
            // previously had no caller at all.
            if(strtolower($args[1] ?? "") === "place"){
                if(!$sender instanceof Player){ $sender->sendMessage("§cOnly players can place bounties."); return true; }
                $targetName = (string)($args[2] ?? "");
                $amount = (int)($args[3] ?? 0);
                $reason = trim(implode(" ", array_slice($args, 4)));
                $target = $targetName !== "" ? $this->plugin->getServer()->getPlayerExact($targetName) : null;
                if(!$target instanceof Player || $amount < 1 || $amount > 1000000){
                    $sender->sendMessage("§eUsage: /network bounty place <online-player> <1-1000000> [reason]");
                    return true;
                }
                if($target->getUniqueId()->toString() === $sender->getUniqueId()->toString()){
                    $sender->sendMessage("§cYou cannot place a bounty on yourself.");
                    return true;
                }
                if(!$this->plugin->getEconomy()->adjustWallet($sender, -$amount, "Bounty placed on " . $target->getName())){
                    $sender->sendMessage("§cInsufficient funds for a $" . number_format($amount) . " bounty.");
                    return true;
                }
                $this->plugin->getHistory()->placeBounty($target->getUniqueId()->toString(), $sender->getName(), $amount, $reason !== "" ? $reason : "placed by " . $sender->getName());
                $sender->sendMessage("§6BOUNTY PLACED §8» §f$" . number_format($amount) . " §7on §f" . $target->getName() . "§7.");
                $this->plugin->getServer()->broadcastMessage("§6§lBOUNTY §r§f" . $target->getName() . " §7now has a §f$" . number_format($amount) . " §7bounty on their head, placed by §f" . $sender->getName() . "§7.");
                return true;
            }
            foreach($this->plugin->getHistory()->getBounties() as $target=>$bounty){
                $reward=($bounty["currency"]??"coins")==="grudge"?"§cREVENGE MARK":"§e".$bounty["amount"]." coins";
                $sender->sendMessage("§6".$target." §7— ".$reward." §7by ".$bounty["issuer"].": ".$bounty["reason"]);
            }
            if($this->plugin->getHistory()->getBounties()===[]){$sender->sendMessage("§7No active bounties. Bounty payouts unlock with the escrow economy.");}
            return true;
        }

        if($subcommand==="ai"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("\xC2\xA7cAdmin permission required.");
                return true;
            }
            $director=$this->plugin->getAiFactionDirector();
            $factions=$this->plugin->getFactionCampaign()->getFactions();
            if(strtolower((string)($args[1]??""))==="war"){
                if(count($args)<4){
                    $sender->sendMessage("\xC2\xA7cUsage: /network ai war <attacker-id> <defender-id>");
                    return true;
                }
                $findFaction=static function(string $query)use($factions):?array{
                    foreach($factions as $faction){
                        if(strcasecmp((string)$faction["id"],$query)===0||strcasecmp((string)$faction["name"],$query)===0){return $faction;}
                    }
                    return null;
                };
                $attacker=$findFaction((string)$args[2]);$defender=$findFaction((string)$args[3]);
                if($attacker===null||$defender===null){
                    $sender->sendMessage("\xC2\xA7cUnknown AI faction. Use the faction IDs shown by /network ai.");
                    return true;
                }
                if($director->forceWar((string)$attacker["id"],(string)$defender["id"])){
                    $sender->sendMessage("\xC2\xA7cAI WAR DECLARED: \xC2\xA7f".$attacker["name"]." \xC2\xA77vs \xC2\xA7f".$defender["name"].". Army mobilisation is scheduled.");
                }else{
                    $sender->sendMessage("\xC2\xA7eWar not started: campaigns may be paused, an active war already exists, or these factions are allied.");
                }
                return true;
            }
            $pair=$director->getActiveWarPair($factions);
            $warText=$pair!==null?$factions[$pair[0]]["name"]." vs ".$factions[$pair[1]]["name"]:"none";
            $aiStatus=$director->getAiStatus();
            $color="\xC2\xA7";
            $sender->sendMessage($color."7Strategy AI: ".$color."f".$aiStatus["provider"]."/".$aiStatus["model"]." ".$color."8| ".(($aiStatus["configured"]??false)?$color."aAPI ready":$color."eawaiting API key")." ".$color."8| ".$color."7Alliances ".$color."f".(int)($aiStatus["alliances"]??0)." ".$color."8| ".$color."7Rivalries ".$color."f".(int)($aiStatus["rivalries"]??0));
            $filter=(string)($args[1]??"");
            $sender->sendMessage($color."b".$color."lAI FACTION DIRECTOR ".$color."7- ".count($factions)." factions ".$color."8| ".$color."cActive war: ".$color."f".$warText);
            $shown=0;
            foreach($factions as $faction){
                if($filter!==""&&stripos((string)$faction["name"],$filter)===false&&stripos((string)$faction["id"],$filter)===false){continue;}
                $state=$director->getFactionState((string)$faction["id"]);
                $targetName="none";
                foreach($factions as $candidate){if((string)$candidate["id"]===(string)($state["scout_target"]??"")){$targetName=(string)$candidate["name"];break;}}
                $outposts=count($state["outpost_offsets"]??[]);
                $resources="W".(int)($state["wood"]??0)." S".(int)($state["stone"]??0)." I".(int)($state["iron"]??0)." G".(int)($state["gold"]??0)." D".(int)($state["diamonds"]??0);
                $phase=(string)($state["campaign_phase"]??"idle");
                $sender->sendMessage($color."7Campaign phase: ".$color."f".$phase);
                $sender->sendMessage($color."e".$faction["name"]." ".$color."7- Outposts ".$color."f".$outposts."/3 ".$color."8| ".$color."7Scout ".$color."f".$targetName." ".$color."8| ".$color."7War score ".$color."f".(int)($state["war_score"]??0)." ".$color."8| ".$color."7Stockpile ".$color."f".$resources);
                ++$shown;
            }
            if($shown===0){$sender->sendMessage($color."7No AI faction matched that name or ID.");}
            return true;
        }        if(in_array($subcommand,["control","simulation","event","eotw","memorycheck","historycheck","controlcheck"],true)){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cAdmin permission required.");
                return true;
            }
            $controls=$this->plugin->getAdminControls();
            $history=$this->plugin->getHistory();
            $action=strtolower($args[1]??"");
            try{
                if($subcommand==="simulation"){
                    if(!in_array($action,["pause","resume"],true)){$sender->sendMessage("§eUsage: /network simulation pause|resume");return true;}
                    $controls->set("simulation_paused",$action==="pause",$sender->getName());
                    $sender->sendMessage($action==="pause"?"§eAI simulation paused.":"§aAI simulation resumed.");
                }elseif($subcommand==="event"){
                    if($action==="envoy"){
                        $ok=$this->plugin->getFactionCampaign()->forceEnvoy();
                        $sender->sendMessage($ok?"§aEnvoy wave force-started.":"§cWarzone is not ready.");
                    }elseif($action==="koth"){
                        $ok=$this->plugin->getFactionCampaign()->forceKoth();
                        $sender->sendMessage($ok?"§aKOTH force-started.":"§cKOTH is already active or the Warzone is not ready.");
                    }else{$sender->sendMessage("§eUsage: /network event envoy|koth");}
                }elseif($subcommand==="eotw"){
                    if($action==="start"){
                        $started=$controls->startEotw($sender->getName(),static function() use ($sender): void{
                            $sender->sendMessage("EOTW is now active. Claims are locked and F Top is frozen.");
                        });
                        if(!$started){
                            $sender->sendMessage("EOTW is already active or in its warning period.");
                            return true;
                        }
                        $sender->sendMessage("EOTW warning started. Claiming remains open for 60 seconds.");
                        $sender->sendMessage("§cEOTW started: claiming locked, F Top frozen, 60-second warning period; map reset remains separate and protected. World reset remains separate and protected.");
                    }elseif($action==="stop"){
                        $controls->setSeasonState("ACTIVE",$sender->getName());
                        $this->plugin->getFactionTerritory()->stopEotw();
                        $sender->sendMessage("§aEOTW stopped; season returned to ACTIVE and claim/F Top controls restored.");
                    }elseif($action==="archive"){
                        $history->archiveSeason();
                        $sender->sendMessage("§aSeason archive written. No world files were deleted.");
                    }elseif($action==="status"){
                        $status=$this->plugin->getFactionTerritory()->getEotwStatus();
                        $sender->sendMessage("§cEOTW status: §f".$status["state"]." §7| phase ".$status["stage"]."/".$status["stages"]." §7| radius ".$status["radius"]." §7| next phase in ".$status["next_tick_in"]."s §7| ".($status["complete"]?"final war fought — run /network eotw archive to close the season":"not complete"));
                    }else{$sender->sendMessage("§eUsage: /network eotw start|stop|archive|status");}
                }elseif($subcommand==="control" && $sender instanceof Player){
                    $this->plugin->getMenus()->openControlPanel($sender);
                }elseif($subcommand==="memorycheck"||$subcommand==="historycheck"){
                    $history->record("diagnostic",$sender->getName(),"","", "History persistence diagnostic recorded",1);
                    $sender->sendMessage("§aMemory/history check: ".count($history->getEvents(50))." recent events, ".count($history->getCelebrities())." celebrity profiles, ".count($history->getRelations())." faction relationship scores.");
                }else{
                    $sender->sendMessage("§aControl check: ".json_encode($controls->all())." §7Season: ".$history->getSeason()["state"]);
                }
            }catch(Throwable $exception){
                $sender->sendMessage("§cControl operation failed: ".$exception->getMessage());
                $this->plugin->getLogger()->error("Admin control operation failed: ".$exception->getMessage());
            }
            return true;
        }

        if($subcommand === "perf"){
            // Load-test instrumentation (docs/LOAD-TEST-2026-12-12.md):
            // TPS, entities/chunks per world, pathfinding budget stats.
            $server = $this->plugin->getServer();
            $sender->sendMessage("§6§lPERF §r§7TPS §f" . round($server->getTicksPerSecond(), 1)
                . " §7(avg §f" . round($server->getTicksPerSecondAverage(), 1) . "§7) | players §f"
                . count($server->getOnlinePlayers()) . " §7| tick §f" . $server->getTick());
            foreach($server->getWorldManager()->getWorlds() as $world){
                $sender->sendMessage("§7- §f" . $world->getFolderName() . " §7entities §f"
                    . count($world->getEntities()) . " §7chunks §f" . count($world->getLoadedChunks()));
            }
            $pf = \Network\Core\Bots\PathfindingBudget::stats();
            $sender->sendMessage("§7Pathfinding: §f" . $pf["routes"] . " routes, avg §f" . $pf["avg_ms"]
                . "ms, worst §f" . $pf["worst_ms"] . "ms, deferred §f" . $pf["deferred"]
                . " §7(budget §f" . $pf["budget_ms"] . "ms/tick, max §f" . $pf["max_routes"] . " routes/tick)");
            $sender->sendMessage("§7Memory: §f" . round(memory_get_usage(true) / 1048576) . "MB");
            return true;
        }

        if($subcommand === "worlds"){
            $sender->sendMessage("§bOriginalNetwork §7world registry:");
            foreach($this->plugin->getWorldRegistry()->getConfiguredWorlds() as $key => $worldName){
                $status = $this->plugin->getWorldRegistry()->isLoaded($key) ? "§aLoaded" : "§eNot loaded";
                $sender->sendMessage("§7- §f" . $key . " §8(" . $worldName . ") §7" . $status);
            }
            return true;
        }

        if($subcommand === "worldload"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to load network worlds.");
                return true;
            }
            $key = strtolower($args[1] ?? "");
            $configured = $this->plugin->getWorldRegistry()->getConfiguredWorlds();
            if(!array_key_exists($key, $configured)){
                $sender->sendMessage("§cUsage: /network worldload <lobby|practice|factions|bot-arena>");
                return true;
            }
            try{
                $world = $this->plugin->getWorldRegistry()->ensureLoaded($key);
                $sender->sendMessage("§aLoaded world §f" . $key . " §7(" . $world->getFolderName() . ")");
            }catch(Throwable $exception){
                $sender->sendMessage("§cWorld load failed. Check the server log.");
                $this->plugin->getLogger()->error("World load failed for " . $key . ": " . $exception->getMessage());
            }
            return true;
        }

        if($subcommand === "campaigncheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run campaign diagnostics.");
                return true;
            }
            try{
                $this->plugin->getFactionCampaign()->ensureWorld();
                $summary = $this->plugin->getFactionCampaign()->getSummary();
                if($this->plugin->getFactionCampaign()->isReady()){
                    $this->plugin->getFactionCampaign()->smokeTest();
                    $sender->sendMessage("§aFaction checks passed: ".$summary["factions"]." bases, ".$summary["agents"]." AI agents, populated vaults and bow projectiles.");
                }else{
                    $sender->sendMessage("§eFaction terrain generation queued: §f" . $summary["factions"] . " factions, " . $summary["agents"] . " AI agents. Run /network campaigncheck again shortly.");
                }
            }catch(Throwable $exception){
                $sender->sendMessage("§cFaction campaign map build failed. Check the server log.");
                $this->plugin->getLogger()->error("Campaign map build failed: " . $exception->getMessage());
            }
            return true;
        }

        if($subcommand === "eventcheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run event diagnostics.");
                return true;
            }
            try{
                $this->plugin->getFactionCampaign()->worldEventSmokeTest();
                $sender->sendMessage("§aWarzone event check passed: 24 physical Envoy chests spawned and the KOTH beacon is active.");
                $this->plugin->getLogger()->info("Warzone event smoke test passed: 24 Envoy chests and a live KOTH capture point.");
            }catch(Throwable $exception){
                $sender->sendMessage("§cWarzone event smoke test failed. Check the server log.");
                $this->plugin->getLogger()->error("Warzone event smoke test failed: ".$exception->getMessage());
            }
            return true;
        }

        if($subcommand === "enchantcheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run enchantment diagnostics.");
                return true;
            }
            try{
                $this->plugin->getCosmicEnchantService()->smokeTest();
                $sender->sendMessage("§aCosmic enchantment, book, scroll, orb and rescue-item codecs passed.");
                $this->plugin->getLogger()->info("Cosmic enchantment item codec smoke test passed.");
            }catch(Throwable $exception){
                $sender->sendMessage("§cCosmic enchantment smoke test failed. Check the server log.");
                $this->plugin->getLogger()->error("Cosmic enchantment smoke test failed: ".$exception->getMessage());
            }
            return true;
        }

        if($subcommand === "formcheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run form diagnostics.");
                return true;
            }
            try{
                $form=new MenuForm("OriginalNetwork test","Native Bedrock menu payload",["Practice","Factions"],static function(Player $player,int $choice):void{});
                $payload=json_decode(json_encode($form,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);
                if(($payload["type"]??null)!=="form"||count($payload["buttons"]??[])!==2){
                    throw new RuntimeException("Native form JSON validation failed");
                }
                $sender->sendMessage("§aNative Bedrock form interface and JSON payload passed.");
                $this->plugin->getLogger()->info("Menu form smoke test passed: SimpleForm payload serializes correctly.");
            }catch(Throwable $exception){
                $sender->sendMessage("§cMenu form smoke test failed. Check the server log.");
                $this->plugin->getLogger()->error("Menu form smoke test failed: ".$exception->getMessage());
            }
            return true;
        }

        if($subcommand === "mapcheck"){ 
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run map diagnostics.");
                return true;
            }
            try{
                $world=$this->plugin->getWorldRegistry()->ensureLoaded("bot-arena");
                $normal=$world->getSpawnLocation();
                $derp=PracticeArenaBuilder::getDerpCenter($world);
                $pending=2;
                foreach([$normal,$derp] as $target){
                    $chunkX=$target->getFloorX()>>4;$chunkZ=$target->getFloorZ()>>4;
                    $world->orderChunkPopulation($chunkX,$chunkZ,null)->onCompletion(
                        function()use(&$pending,$world,$sender):void{
                            --$pending;
                            if($pending!==0){return;}
                            try{
                                PracticeArenaBuilder::buildPractice($world);
                                $derpCenter=$world->getSafeSpawn(PracticeArenaBuilder::getDerpCenter($world));
                                $derpPosition=PracticeArenaBuilder::buildDerpArena($world,$derpCenter);
                                $cellX=$derpPosition->getFloorX();$cellY=(int)floor($derpPosition->y);$cellZ=$derpPosition->getFloorZ();
                                if($world->getBlockAt($cellX,$cellY,$cellZ)->getTypeId()!==\pocketmine\block\BlockTypeIds::AIR||$world->getBlockAt($cellX,$cellY+1,$cellZ)->getTypeId()!==\pocketmine\block\BlockTypeIds::AIR){
                                    throw new RuntimeException("Derp cell headroom validation failed");
                                }
                                $sender->sendMessage("§aPractice and Derp maps built. Derp cell has two clear blocks of headroom.");
                                $this->plugin->getLogger()->info("Practice map check passed: NoDebuff arena and safe 2x1 derp cell built.");
                            }catch(Throwable $exception){
                                $sender->sendMessage("§cPractice map check failed. Check the server log.");
                                $this->plugin->getLogger()->error("Practice map check failed: ".$exception->getMessage());
                            }
                        },
                        function()use($sender):void{$sender->sendMessage("§cPractice map chunk generation failed.");}
                    );
                }
            }catch(Throwable $exception){
                $sender->sendMessage("§cPractice maps could not be prepared.");
                $this->plugin->getLogger()->error("Practice map preparation failed: ".$exception->getMessage());
            }
            return true;
        }

        if($subcommand === "teamcheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run team diagnostics.");
                return true;
            }
            try{
                $completed = $this->plugin->getBotTeamMatches()->smokeTest();
                $sender->sendMessage($completed ? "§aFive-versus-five NPC smoke test passed." : "§eTeam NPC smoke test queued until arena terrain is ready.");
            }catch(Throwable $exception){
                $sender->sendMessage("§cTeam NPC smoke test failed. Check the server log.");
                $this->plugin->getLogger()->error("Team NPC smoke test failed: " . $exception->getMessage());
            }
            return true;
        }

        if($subcommand === "botcheck"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run bot diagnostics.");
                return true;
            }
            try{
                $completed = $this->plugin->getBotMatches()->smokeTest();
                $sender->sendMessage($completed ? "§aBot NPC smoke test passed. See the server log for details." : "§eBot NPC smoke test queued until arena terrain is ready.");
            }catch(Throwable $exception){
                $sender->sendMessage("§cBot NPC smoke test failed. Check the server log.");
                $this->plugin->getLogger()->error("Bot NPC smoke test failed: " . $exception->getMessage());
            }
            return true;
        }

        if($subcommand === "profile"){
            if(!$sender instanceof Player){
                $sender->sendMessage("This subcommand can only be used in-game.");
                return true;
            }
            $profile = $this->plugin->getPlayerData()->getPracticeSummary($sender);
            $sender->sendMessage("§bPractice profile §7| §fRating: §a" . $profile["rating"]);
            $sender->sendMessage("§7Wins: §a" . $profile["wins"] . " §7Losses: §c" . $profile["losses"]);
            $sender->sendMessage("§7Current streak: §f" . $profile["streak"] . " §7Best: §f" . $profile["best_streak"]);
            $sender->sendMessage("§8Faction progression is tracked separately.");
            return true;
        }

        if($subcommand === "test-godbow"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cYou do not have permission to run the god-bow test.");
                return true;
            }
            try{
                $lines = (new \Network\Core\Enchantments\GodBowTestService($this->plugin))->run();
                foreach($lines as $line){ $sender->sendMessage($line); }
            }catch(Throwable $exception){
                $sender->sendMessage("§cGod-bow test failed. Check the server log.");
                $this->plugin->getLogger()->error("God-bow test failed: " . $exception->getMessage());
            }
            return true;
        }

        $sender->sendMessage("§bOriginalNetwork §7solo-first network §f0.12.13");
        $sender->sendMessage("§7Modules: §fPractice, Solo Bots, Factions, Enchantments");
        $sender->sendMessage("§7Commands: §f/menu §8| §f/practice bot|derp|team §8| §f/network profile|worlds|campaigncheck|mapcheck");
        return true;
    }
}
