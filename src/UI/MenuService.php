<?php
declare(strict_types=1);
namespace Network\Core\UI;
use Network\Core\Main;
use Network\Core\Gear\GearService;
use Network\Core\World\PracticeArenaBuilder;
use pocketmine\player\Player;
use Throwable;
final class MenuService{
    public function __construct(private Main $plugin){}
    public function openControlPanel(Player $player):void{
        if(!$player->hasPermission("originalnetwork.admin")){$player->sendMessage("§cAdmin permission required.");return;}
        $c=$this->plugin->getAdminControls()->all();
        $season=$this->plugin->getHistory()->getSeason();
        $buttons=[
            ($c["simulation_paused"]?"§aResume":"§ePause")." AI simulation",
            "Offline protection: ".($c["offline_protection"]?"§aON":"§cOFF"),
            "Pause when server empty: ".($c["pause_when_empty"]?"§aON":"§cOFF"),
            "AI campaigns: ".($c["ai_campaigns"]?"§aON":"§cOFF"),
            "Faction drama: ".($c["drama_enabled"]?"§aON":"§cOFF"),
            "Event schedule: ".($c["event_scheduling"]?"§aON":"§cOFF"),
            "§bAI difficulty: §f".strtoupper($c["difficulty"]),
            "§6Force Envoy",
            "§eForce KOTH",
            "§cStart EOTW",
            "§7Back"
        ];
        $player->sendForm(new MenuForm("§l§4ADMIN CONTROL PANEL","§7Persistent server controls\n§fSimulation: ".($c["simulation_paused"]?"PAUSED":"RUNNING")."\n§fOffline protection: ".($c["offline_protection"]?"enabled":"disabled")."\n§fDifficulty: ".$c["difficulty"]."\n§fSeason: ".$season["state"]."\n\n§8Offline protection pauses autonomous simulation when the server is empty. EOTW does not delete world files.",$buttons,function(Player $p,int $i):void{
            if(!$p->hasPermission("originalnetwork.admin")){return;}
            $controls=$this->plugin->getAdminControls();
            $settings=$controls->all();
            try{
                if($i===0){$controls->set("simulation_paused",!$settings["simulation_paused"],$p->getName());}
                elseif($i===1){$controls->set("offline_protection",!$settings["offline_protection"],$p->getName());}
                elseif($i===2){$controls->set("pause_when_empty",!$settings["pause_when_empty"],$p->getName());}
                elseif($i===3){$controls->set("ai_campaigns",!$settings["ai_campaigns"],$p->getName());}
                elseif($i===4){$controls->set("drama_enabled",!$settings["drama_enabled"],$p->getName());}
                elseif($i===5){$controls->set("event_scheduling",!$settings["event_scheduling"],$p->getName());}
                elseif($i===6){
                    $levels=["easy","normal","hard","elite"];
                    $next=($levels[(array_search($settings["difficulty"],$levels,true)+1)%count($levels)]);
                    $controls->set("difficulty",$next,$p->getName());
                }elseif($i===7){
                    $p->sendMessage($this->plugin->getFactionCampaign()->forceEnvoy()?"§aEnvoy started.":"§cWarzone is not ready.");
                }elseif($i===8){
                    $p->sendMessage($this->plugin->getFactionCampaign()->forceKoth()?"§aKOTH started.":"§cKOTH is already active or Warzone is not ready.");
                }elseif($i===9){
                    $controls->setSeasonState("EOTW_ACTIVE",$p->getName());
                    $p->sendMessage("§cEOTW activated. Map deletion is not automatic.");
                }else{return;}
            }catch(\Throwable $e){$p->sendMessage("§cControl update failed: ".$e->getMessage());}
            $this->openControlPanel($p);
        }));
    }
    public function openMain(Player $player) : void{
        $player->sendForm(new MenuForm("§l§bORIGINAL NETWORK","§7Choose your game mode.\n\n§fPractice §7— fight the AI.\n§fFaction Universe §7— 20 rival factions and 298 AI agents.\n§fMaps §7— travel between arenas.",["§bPractice PvP","§6Faction Universe","§aMaps & Warps","§dGear & God Sets","§eShop & Trading"],function(Player $p,int $i):void{
            match($i){0=>$this->openPractice($p),1=>$this->openFactions($p),2=>$this->openMaps($p),3=>$this->openGear($p),4=>$this->plugin->getShop()->open($p)};
        }));
    }
    public function openPractice(Player $player) : void{
        $player->sendForm(new MenuForm("§l§bPRACTICE","§7Pick your fight and difficulty.",["§a1v1 Bot Duel","§e5v5 Team Battle","§6Tight-Cell Practice (legacy)","§7Back"],function(Player $p,int $i):void{
            if($i===3){$this->openMain($p);}else{$this->openDifficulty($p,[0=>"solo",1=>"team",2=>"derp"][$i]);}
        }));
    }
    private function openDifficulty(Player $player,string $mode):void{
        $player->sendForm(new MenuForm($mode==="derp"?"§l§6TIGHT-CELL TEST":($mode==="solo"?"§l§bBOT DUEL":"§l§bTEAM BATTLE"),"§7Select AI difficulty.",["§aBeginner","§eCasual","§6Competitive","§cAdvanced","§4Elite","§7Back"],function(Player $p,int $i)use($mode):void{
            if($i===5){$this->openPractice($p);return;}
            $difficulty=["beginner","casual","competitive","advanced","elite"][$i];
            if($mode==="solo"){$this->plugin->getBotMatches()->start($p,$difficulty);}elseif($mode==="derp"){$this->plugin->getBotMatches()->start($p,$difficulty,true);}else{$this->plugin->getBotTeamMatches()->start($p,$difficulty);}
        }));
    }
    public function openFactions(Player $player):void{
        try{
            $this->plugin->getFactionCampaign()->ensureWorld();
            $s=$this->plugin->getFactionCampaign()->getSummary();
            $mapStatus=$this->plugin->getFactionCampaign()->isReady()?"§aMap ready":"§eMap terrain generating";
            $player->sendForm(new MenuForm("§l§6FACTION UNIVERSE","§7A living AI faction map.\n".$mapStatus."\n\n§fAI factions: §e".$s["factions"]."\n§fFaction agents: §e".$s["agents"]."\n§fLargest faction: §e".$s["largest"]."\n\n§7Jump from the spaceship into the Warzone. Each base has a water-fed derp, a 1-wide / 2-high fight cell, defender firing slits and a breakable rescue gate. Your four VoidLegion squad bots follow you: Guardian, Archer, Medic and Demolition. The Medic heals you; Demolition can clear your rescue gate. You can also use TNT Charges or Creeper Eggs yourself.",["§cRaid a Rival","§bSpaceship Spawn","§cEnter Warzone","§aWaypoint to Home Base","§eFaction Intel","§6Claim Current Chunk","§eFaction Power","§6Faction Top","§cEnd Current Raid","§7Back"],function(Player $p,int $i):void{
                match($i){0=>$this->openRivals($p),1=>$this->plugin->getFactionCampaign()->sendToSpawn($p),2=>$this->plugin->getFactionCampaign()->sendToWild($p),3=>$this->plugin->getFactionCampaign()->setHomeWaypoint($p),4=>$this->openIntel($p),5=>$this->plugin->getFactionTerritory()->claim($p),6=>$this->plugin->getFactionTerritory()->showPower($p),7=>$this->plugin->getFactionTerritory()->showTop($p),8=>$this->plugin->getFactionCampaign()->stopRaid($p),9=>$this->openMain($p)};
            }));
        }catch(Throwable $e){$this->plugin->getLogger()->error("Faction menu failed: ".$e->getMessage());$player->sendMessage("§cFaction world is preparing. Try again shortly.");}
    }
    private function openRivals(Player $player):void{
        $factions=$this->plugin->getFactionCampaign()->getFactions();$buttons=[];
        foreach($factions as $f){$buttons[]="§c".$f["name"]." §7[".count($f["members"])." AI]";}
        $buttons[]="§7Back";
        $player->sendForm(new MenuForm("§l§cCHOOSE A RAID TARGET","§7Each base has armed AI defenders and a guarded vault.",$buttons,function(Player $p,int $i)use($factions):void{
            if($i>=count($factions)){$this->openFactions($p);return;}
            $this->plugin->getFactionCampaign()->startRaid($p,$factions[$i]["id"]);
        }));
    }
    private function openIntel(Player $player):void{
        $lines=[];foreach($this->plugin->getFactionCampaign()->getFactions() as $f){$lines[]="§e".$f["name"]." §7— ".count($f["members"])." members §8| §fPower ".$f["power"];}
        $player->sendForm(new MenuForm("§l§6FACTION INTEL",implode("\n",$lines),["§7Back"],fn(Player $p,int $i)=>$this->openFactions($p)));
    }
    public function openMaps(Player $player):void{
        $player->sendForm(new MenuForm("§l§aMAP SELECTOR","§7Faction Warzone: elevated spaceship spawn, jump-down water landing, 20 faction bases and physical water-fed derps. The separate practice tight-cell arena is only a combat test.",["§6Faction Warzone & Spawn","§bPractice Arena","§cTight-Cell Test Arena","§7Back"],function(Player $p,int $i):void{
            if($i===0){$this->plugin->getFactionCampaign()->sendToSpawn($p);}
            elseif($i===1){$this->teleportToPracticeMap($p,false);}
            elseif($i===2){$this->teleportToPracticeMap($p,true);}
            else{$this->openMain($p);}
        }));
    }
    private function teleportToPracticeMap(Player $player,bool $derp):void{
        try{
            $world=$this->plugin->getWorldRegistry()->ensureLoaded("bot-arena");
            $target=$derp?PracticeArenaBuilder::getDerpCenter($world):$world->getSpawnLocation();
            $chunkX=$target->getFloorX()>>4;$chunkZ=$target->getFloorZ()>>4;
            $finish=function()use($player,$world,$derp):void{
                if(!$player->isConnected()){return;}
                try{
                    if($derp){
                        $center=$world->getSafeSpawn(PracticeArenaBuilder::getDerpCenter($world));
                        $position=PracticeArenaBuilder::buildDerpArena($world,$center);
                    }else{
                        $position=PracticeArenaBuilder::buildPractice($world);
                    }
                    $player->teleport($position);
                    $player->sendMessage($derp?"§6Entered the tight-cell test arena. §7This is not the faction derp trap.":"§aTeleported to the Practice Arena.");
                }catch(Throwable $e){$player->sendMessage("§cMap construction failed. Check the server log.");$this->plugin->getLogger()->error("Practice map build failed: ".$e->getMessage());}
            };
            if(!$world->isChunkPopulated($chunkX,$chunkZ)){
                $player->sendMessage("§ePreparing map terrain...");
                $world->orderChunkPopulation($chunkX,$chunkZ,null)->onCompletion($finish,function()use($player):void{if($player->isConnected()){$player->sendMessage("§cMap terrain could not be generated.");}});
            }else{$finish();}
        }catch(Throwable $e){$player->sendMessage("§cPractice map could not be loaded.");$this->plugin->getLogger()->error("Practice map load failed: ".$e->getMessage());}
    }
    private function openGear(Player $player):void{
        $player->sendForm(new MenuForm("§l§dGEAR & GOD SETS","§7Defeat faction defenders for Godly gear. Cosmic leather GSets cost 12,000 XP and provide active full-set bonuses.\n\n§fPhantom: §bSpeed I while the full set is worn.\n§fYeti: §bResistance I while the full set is worn.\n§fCosmic catalogue: §e227 official enchantments; §a77 live gameplay enchantments.",["§6God Set Details","§bCosmic Leather GSets","§dCosmic Enchantment Catalogue","§aCosmic Enchanter","§7Back"],function(Player $p,int $i):void{
            if($i===0){$this->openGodSetDetails($p);}elseif($i===1){$this->openLeatherSets($p);}elseif($i===2){$this->openEnchantmentCatalogue($p);}elseif($i===3){$this->plugin->getCosmicEnchantService()->openEnchanter($p);}else{$this->openMain($p);}
        }));
    }
    private function openLeatherSets(Player $player):void{
        $player->sendForm(new MenuForm("§l§bCOSMIC LEATHER GSETS","§7Choose a leather set. Each purchase costs 12,000 XP. Equip all four matching pieces to activate its passive bonus.\n\n§bPHANTOM §7— dyed violet leather, Speed I.\n§fYETI §7— dyed ice-blue leather, Resistance I.",["§5Purchase Phantom GSet §7(12,000 XP)","§bPurchase Yeti GSet §7(12,000 XP)","§7Back"],function(Player $p,int $i):void{
            if($i===0){GearService::purchaseLeatherSet($p,"phantom");}elseif($i===1){GearService::purchaseLeatherSet($p,"yeti");}else{$this->openGear($p);}
        }));
    }
    private function openGodSetDetails(Player $player):void{
        $content="§6GODLY ARMOUR\n§fGod Helmet — Protection IV, Unbreaking III\n§fGod Chestplate — Protection IV, Unbreaking III\n§fGod Leggings — Protection IV, Unbreaking III\n§fGod Boots — Protection IV, Feather Falling IV, Unbreaking III\n\n§6GOD WEAPONS\n§fGodforged Blade — Sharpness V, Fire Aspect II\n§fVoid Recurve — Power V, Punch II, Flame I\n\n§7Earn the complete set by breaching a faction base.";
        $player->sendForm(new MenuForm("§l§6GOD SET", $content, ["§7Back"], fn(Player $p,int $i)=>$this->openGear($p)));
    }
    private function openEnchantmentCatalogue(Player $player):void{
        $counts=[];
        foreach(["simple","unique","elite","ultimate","legendary","soul","heroic","mastery"] as $tier){
            $counts[$tier]=0;
            foreach($this->plugin->getEnchantments()->all() as $definition){
                if($definition->referenceOnly && $definition->tier->value===$tier){++$counts[$tier];}
            }
        }
        $buttons=[];
        foreach($counts as $tier=>$count){
            $buttons[]="§d".strtoupper($tier)." §7— ".$count." enchants";
        }
        $buttons[]="§7Legacy / Experimental";
        $buttons[]="§7Back";
        $tiers=array_keys($counts);
        $player->sendForm(new MenuForm("§l§dCOSMIC ENCHANTMENTS","§7Official CosmicPE catalogue: 227 named enchantments across eight rarities, with 77 live gameplay implementations.\n§eReference entries show the published tier and maximum level. Their individual combat effects are not yet all implemented on this server.",$buttons,function(Player $p,int $i)use($tiers):void{
            if($i<count($tiers)){$this->openEnchantmentTier($p,$tiers[$i],0);return;}
            if($i===count($tiers)){$this->openLegacyEnchantments($p);return;}
            $this->openGear($p);
        }));
    }
    private function openEnchantmentTier(Player $player,string $tier,int $page):void{
        $definitions=array_values(array_filter($this->plugin->getEnchantments()->all(),static fn($definition):bool=>$definition->referenceOnly && $definition->tier->value===$tier));
        usort($definitions,static fn($a,$b):int=>strcmp($a->name,$b->name));
        $pageSize=8;
        $pageCount=max(1,(int)ceil(count($definitions)/$pageSize));
        $page=max(0,min($page,$pageCount-1));
        $slice=array_slice($definitions,$page*$pageSize,$pageSize);
        $lines=[];
        foreach($slice as $definition){
            $lines[]="§d".$definition->name." §7[Max ".$definition->maximumLevel."]\n§f".$definition->description;
        }
        $lines[]="§8Page ".($page+1)." / ".$pageCount." — catalogue reference, not a claim of working proc effects.";
        $buttons=[];
        if($page>0){$buttons[]="§ePrevious page";}
        if($page+1<$pageCount){$buttons[]="§eNext page";}
        $buttons[]="§7Rarity list";
        $player->sendForm(new MenuForm("§l§d".strtoupper($tier)." ENCHANTS",implode("\n\n",$lines),$buttons,function(Player $p,int $i)use($tier,$page,$pageCount):void{
            $cursor=0;
            if($page>0){if($i===$cursor){$this->openEnchantmentTier($p,$tier,$page-1);return;}++$cursor;}
            if($page+1<$pageCount){if($i===$cursor){$this->openEnchantmentTier($p,$tier,$page+1);return;}}
            $this->openEnchantmentCatalogue($p);
        }));
    }
    private function openLegacyEnchantments(Player $player):void{
        $lines=[];
        foreach($this->plugin->getEnchantments()->all() as $definition){
            if($definition->referenceOnly){continue;}
            $lines[]="§e".$definition->name." §7[".strtoupper($definition->tier->value)." ".$definition->maximumLevel."]\n§f".$definition->description;
        }
        $player->sendForm(new MenuForm("§l§eLEGACY / EXPERIMENTAL",implode("\n\n",$lines),["§7Back"],fn(Player $p,int $i)=>$this->openEnchantmentCatalogue($p)));
    }
}
