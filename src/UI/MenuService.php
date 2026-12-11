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

    /** Button with a vanilla Bedrock texture icon: [text, texture path]. */
    private static function icon(string $text, string $path): array{ return [$text, $path]; }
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
                    $started=$controls->startEotw($p->getName(),static function() use ($p): void{
                        $p->sendMessage("§cEOTW is now active. Claims are locked and F Top is frozen. Map deletion is not automatic.");
                    });
                    $p->sendMessage($started?"§cEOTW warning started. Final faction war begins in 60 seconds. Map deletion is not automatic.":"§eEOTW is already active or in its warning period.");
                }else{return;}
            }catch(\Throwable $e){$p->sendMessage("§cControl update failed: ".$e->getMessage());}
            $this->openControlPanel($p);
        }));
    }
    public function openMain(Player $player) : void{
        $player->sendForm(new MenuForm("§l§bORIGINAL NETWORK","§7Choose your game mode.\n\n§fPractice §7— fight the AI.\n§fFaction Universe §7— 20 rival factions and 298 AI agents.\n§fMaps §7— travel between arenas.",[self::icon("§bPractice PvP","textures/items/diamond_sword"),self::icon("§6Faction Universe","textures/items/nether_star"),self::icon("§aMaps & Warps","textures/items/compass"),self::icon("§dGear & God Sets","textures/items/diamond_chestplate"),self::icon("§eShop & Trading","textures/items/emerald"),self::icon("§6Daily Challenges","textures/items/book"),self::icon("§bWhat's On — Events","textures/items/clock"),self::icon("§aYour Journey","textures/items/map")],function(Player $p,int $i):void{
            match($i){0=>$this->openPractice($p),1=>$this->openFactions($p),2=>$this->openMaps($p),3=>$this->openGear($p),4=>$this->plugin->getShop()->open($p),5=>$this->plugin->getDailyChallenges()->showDaily($p),6=>$this->openEvents($p),7=>$this->openJourney($p)};
        }));
    }
    /** "What's on" board: live Envoy/KOTH/LMS/boss countdowns, /events. */
    public function openEvents(Player $player) : void{
        $text = $this->plugin->getEventSchedule()->scheduleText();
        $player->sendForm(new MenuForm("§l§6WHAT'S ON", $text, [self::icon("§7Back","textures/items/arrow")], fn(Player $p,int $i)=>$this->openMain($p)));
    }
    /** The first-session journey: current step, progress, daily reward. */
    public function openJourney(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $onboarding = $this->plugin->getOnboarding();
        $progress = $onboarding->progress($uuid);
        $daily = $this->plugin->getDailyRewards();
        $lines = [
            "§b★ §lYOUR JOURNEY",
            "",
            "§fStep " . ($progress["step"] + 1) . " of 7: §e" . $progress["step_name"],
            "§7" . $progress["instruction"],
            $progress["complete"] ? "§aJourney complete — grind, gear up, fight, raid." : "§7Progress: §f" . $progress["grind"] . "/" . $progress["grind_target"] . " grind §8| §f$" . number_format($progress["earned"]) . "/$" . number_format($progress["earn_target"]) . " earned",
            "",
            "§eDaily reward: §7" . ($daily->canClaim($uuid) ? "ready to claim — day " . ($daily->streak($uuid) + 1) . " streak" : "claimed — " . $daily->streak($uuid) . "-day streak, back tomorrow"),
            "§7Quest Tokens: §e" . $this->plugin->getQuests()->tokens($uuid),
            "§7Rank: §b" . \Network\Core\Player\RankService::displayName($this->plugin->getRanks()->getRank($uuid)),
        ];
        $player->sendForm(new MenuForm("§l§aYOUR JOURNEY", implode("\n", $lines), [self::icon("§7Back","textures/items/arrow")], fn(Player $p,int $i)=>$this->openMain($p)));
    }
    public function openPractice(Player $player) : void{
        $player->sendForm(new MenuForm("§l§bPRACTICE","§7Pick your fight and difficulty.",[self::icon("§a1v1 Bot Duel","textures/items/iron_sword"),self::icon("§e5v5 Team Battle","textures/items/diamond_sword"),self::icon("§6Tight-Cell Practice (legacy)","textures/items/ender_pearl"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i):void{
            if($i===3){$this->openMain($p);}else{$this->openDifficulty($p,[0=>"solo",1=>"team",2=>"derp"][$i]);}
        }));
    }
    private function openDifficulty(Player $player,string $mode):void{
        $player->sendForm(new MenuForm($mode==="derp"?"§l§6TIGHT-CELL TEST":($mode==="solo"?"§l§bBOT DUEL":"§l§bTEAM BATTLE"),"§7Select AI difficulty.",[self::icon("§aBeginner","textures/items/wooden_sword"),self::icon("§eCasual","textures/items/stone_sword"),self::icon("§6Competitive","textures/items/iron_sword"),self::icon("§cAdvanced","textures/items/diamond_sword"),self::icon("§4Elite","textures/items/netherite_sword"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i)use($mode):void{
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
            $player->sendForm(new MenuForm("§l§6FACTION UNIVERSE","§7A living AI faction map.\n".$mapStatus."\n\n§fAI factions: §e".$s["factions"]."\n§fFaction agents: §e".$s["agents"]."\n§fLargest faction: §e".$s["largest"]."\n\n§7Jump from the spaceship into the Warzone. Each base has a water-fed derp, a 1-wide / 2-high fight cell, defender firing slits and a breakable rescue gate. Your four VoidLegion squad bots follow you: Guardian, Archer, Medic and Demolition. The Medic heals you; Demolition can clear your rescue gate. You can also use TNT Charges or Creeper Eggs yourself.",[self::icon("§cRaid a Rival","textures/items/diamond_sword"),self::icon("§bSpaceship Spawn","textures/items/nether_star"),self::icon("§cEnter Warzone","textures/items/compass"),self::icon("§aWaypoint to Home Base","textures/items/ender_pearl"),self::icon("§eFaction Intel","textures/items/book"),self::icon("§6Claim Current Chunk","textures/items/emerald"),self::icon("§eFaction Power","textures/items/experience_bottle"),self::icon("§6Faction Top","textures/items/gold_ingot"),self::icon("§cEnd Current Raid","textures/blocks/tnt_side"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i):void{
                match($i){0=>$this->openRivals($p),1=>$this->plugin->getFactionCampaign()->sendToSpawn($p),2=>$this->plugin->getFactionCampaign()->sendToWild($p),3=>$this->plugin->getFactionCampaign()->setHomeWaypoint($p),4=>$this->openIntel($p),5=>$this->plugin->getFactionTerritory()->claim($p),6=>$this->plugin->getFactionTerritory()->showPower($p),7=>$this->plugin->getFactionTerritory()->showTop($p),8=>$this->plugin->getFactionCampaign()->stopRaid($p),9=>$this->openMain($p)};
            }));
        }catch(Throwable $e){$this->plugin->getLogger()->error("Faction menu failed: ".$e->getMessage());$player->sendMessage("§cFaction world is preparing. Try again shortly.");}
    }
    private function openRivals(Player $player):void{
        $factions=$this->plugin->getFactionCampaign()->getFactions();$buttons=[];
        foreach($factions as $f){$buttons[]=self::icon("§c".$f["name"]." §7[".count($f["members"])." AI]","textures/items/iron_sword");}
        $buttons[]=self::icon("§7Back","textures/items/arrow");
        $player->sendForm(new MenuForm("§l§cCHOOSE A RAID TARGET","§7Each base has armed AI defenders and a guarded vault.",$buttons,function(Player $p,int $i)use($factions):void{
            if($i>=count($factions)){$this->openFactions($p);return;}
            $this->plugin->getFactionCampaign()->startRaid($p,$factions[$i]["id"]);
        }));
    }
    private function openIntel(Player $player):void{
        $lines=[];foreach($this->plugin->getFactionCampaign()->getFactions() as $f){$lines[]="§e".$f["name"]." §7— ".count($f["members"])." members §8| §fPower ".$f["power"];}
        $player->sendForm(new MenuForm("§l§6FACTION INTEL",implode("\n",$lines),[self::icon("§7Back","textures/items/arrow")],fn(Player $p,int $i)=>$this->openFactions($p)));
    }
    public function openMaps(Player $player):void{
        $player->sendForm(new MenuForm("§l§aMAP SELECTOR","§7Faction Warzone: elevated spaceship spawn, jump-down water landing, 20 faction bases and physical water-fed derps. The separate practice tight-cell arena is only a combat test.",[self::icon("§6Faction Warzone & Spawn","textures/items/compass"),self::icon("§bPractice Arena","textures/items/diamond_sword"),self::icon("§cTight-Cell Test Arena","textures/items/ender_pearl"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i):void{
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
        $total = count($this->plugin->getEnchantments()->all());
        $live = 0;
        foreach($this->plugin->getEnchantments()->all() as $definition){ if(!$definition->referenceOnly){ ++$live; } }
        $player->sendForm(new MenuForm("§l§dGEAR & GOD SETS","§7Defeat faction defenders for Godly gear. Cosmic leather GSets cost 12,000 XP and provide active full-set bonuses.\n\n§fPhantom: §bSpeed I while the full set is worn.\n§fYeti: §bResistance I while the full set is worn.\n§f11 Cosmic special sets: §ePhantom, Yeti, Ranger, Engineer, Mother of Yijki, Supreme, Dimensional Traveler, Dragon Slayer, KOTH, Ancient, Mutant.\n§fCosmic catalogue: §e".$total." official enchantments; §a".$live." live gameplay enchantments.",[self::icon("§6God Set Details","textures/items/diamond_chestplate"),self::icon("§bCosmic Leather GSets","textures/items/leather_chestplate"),self::icon("§dCosmic Enchantment Catalogue","textures/items/book_enchanted"),self::icon("§aCosmic Enchanter","textures/items/experience_bottle"),self::icon("§6All 11 Cosmic Armor Sets","textures/items/netherite_chestplate"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i):void{
            if($i===0){$this->openGodSetDetails($p);}elseif($i===1){$this->openLeatherSets($p);}elseif($i===2){$this->openEnchantmentCatalogue($p);}elseif($i===3){$this->plugin->getCosmicEnchantService()->openEnchanter($p);}elseif($i===4){$this->openArmorSets($p);}else{$this->openMain($p);}
        }));
    }
    private function openLeatherSets(Player $player):void{
        $player->sendForm(new MenuForm("§l§bCOSMIC LEATHER GSETS","§7Choose a leather set. Each purchase costs 12,000 XP. Equip all four matching pieces to activate its passive bonus.\n\n§bPHANTOM §7— dyed violet leather, Speed I.\n§fYETI §7— dyed ice-blue leather, Resistance I.",[self::icon("§5Purchase Phantom GSet §7(12,000 XP)","textures/items/leather_helmet"),self::icon("§bPurchase Yeti GSet §7(12,000 XP)","textures/items/leather_chestplate"),self::icon("§7Back","textures/items/arrow")],function(Player $p,int $i):void{
            if($i===0){GearService::purchaseLeatherSet($p,"phantom");}elseif($i===1){GearService::purchaseLeatherSet($p,"yeti");}else{$this->openGear($p);}
        }));
    }
    /**
     * All 11 CosmicPE special sets (wiki: Custom Armor). All 11 grant
     * their bonuses/skills in game, including Ancient and Mutant
     * (Leviathan's Curse / Scorched Ripple); obtain pieces via /gset.
     */
    private function openArmorSets(Player $player):void{
        $sets=\Network\Core\Gear\CosmicArmorSetService::wikiDisplaySets();
        $ids=array_keys($sets);
        $buttons=[];
        foreach($sets as $id=>$set){
            $buttons[]=self::icon($set["color"].$set["name"]." §a[Live]"." §7— ".$set["skill"],"textures/items/diamond_chestplate");
        }
        $buttons[]=self::icon("§7Back","textures/items/arrow");
        $player->sendForm(new MenuForm("§l§6COSMIC ARMOR SETS","§7The 11 CosmicPE special sets. Full-set bonuses and the active skill apply while all four matching pieces are worn; use §f/gset skill §7(45s cooldown).",$buttons,function(Player $p,int $i)use($ids):void{
            if($i<count($ids)){$this->openArmorSetDetail($p,$ids[$i]);return;}
            $this->openGear($p);
        }));
    }
    private function openArmorSetDetail(Player $player,string $id):void{
        $sets=\Network\Core\Gear\CosmicArmorSetService::wikiDisplaySets();
        $set=$sets[$id]??null;
        if($set===null){$this->openArmorSets($player);return;}
        $content=$set["color"]."§l".strtoupper($set["name"])."\n\n§fBonuses: §7".$set["description"]."\n\n§eActive skill: §f".$set["skill"]." §7(45s cooldown, /gset skill)\n\n§aThis set's bonuses and skill are live on this server.";
        $player->sendForm(new MenuForm("§l§6".strtoupper($set["name"]),$content,[self::icon("§7Back","textures/items/arrow")],fn(Player $p,int $i)=>$this->openArmorSets($p)));
    }
    private function openGodSetDetails(Player $player):void{
        $content="§6GODLY ARMOUR\n§fGod Helmet — Protection IV, Unbreaking III\n§fGod Chestplate — Protection IV, Unbreaking III\n§fGod Leggings — Protection IV, Unbreaking III\n§fGod Boots — Protection IV, Feather Falling IV, Unbreaking III\n\n§6GOD WEAPONS\n§fGodforged Blade — Sharpness V, Fire Aspect II\n§fVoid Recurve — Power V, Punch II, Flame I\n\n§7Earn the complete set by breaching a faction base.";
        $player->sendForm(new MenuForm("§l§6GOD SET", $content, [self::icon("§7Back","textures/items/arrow")], fn(Player $p,int $i)=>$this->openGear($p)));
    }
    private function openEnchantmentCatalogue(Player $player):void{
        $counts=[];
        foreach($this->plugin->getEnchantments()->all() as $definition){
            $tier=$definition->tier->value;
            $counts[$tier]=($counts[$tier]??0)+1;
        }
        $order=["simple","unique","elite","ultimate","legendary","soul","heroic","mastery"];
        uksort($counts,static function(string $a,string $b)use($order):int{
            $pa=array_search($a,$order,true);
            $pb=array_search($b,$order,true);
            if($pa!==false||$pb!==false){return ($pa===false?PHP_INT_MAX:$pa)<=>($pb===false?PHP_INT_MAX:$pb);}
            return strcmp($a,$b);
        });
        $total=array_sum($counts);
        $buttons=[];
        foreach($counts as $tier=>$count){
            $buttons[]=self::icon("§d".strtoupper($tier)." §7— ".$count." enchants","textures/items/book_enchanted");
        }
        $buttons[]=self::icon("§7Back","textures/items/arrow");
        $tiers=array_keys($counts);
        $player->sendForm(new MenuForm("§l§dCOSMIC ENCHANTMENTS","§7Official CosmicPE catalogue: ".$total." named enchantments across ".count($counts)." rarities, all with live gameplay implementations.\n§eEntries show the published tier and maximum level.",$buttons,function(Player $p,int $i)use($tiers):void{
            if($i<count($tiers)){$this->openEnchantmentTier($p,$tiers[$i],0);return;}
            $this->openGear($p);
        }));
    }
    private function openEnchantmentTier(Player $player,string $tier,int $page):void{
        $definitions=array_values(array_filter($this->plugin->getEnchantments()->all(),static fn($definition):bool=>$definition->tier->value===$tier));
        usort($definitions,static fn($a,$b):int=>strcmp($a->name,$b->name));
        $pageSize=8;
        $pageCount=max(1,(int)ceil(count($definitions)/$pageSize));
        $page=max(0,min($page,$pageCount-1));
        $slice=array_slice($definitions,$page*$pageSize,$pageSize);
        $lines=[];
        foreach($slice as $definition){
            $lines[]="§d".$definition->name." §7[Max ".$definition->maximumLevel."]\n§f".$definition->description;
        }
        $lines[]="§8Page ".($page+1)." / ".$pageCount." — live enchantments; apply books with /ces apply.";
        $buttons=[];
        if($page>0){$buttons[]=self::icon("§ePrevious page","textures/items/arrow");}
        if($page+1<$pageCount){$buttons[]=self::icon("§eNext page","textures/items/arrow");}
        $buttons[]=self::icon("§7Rarity list","textures/items/book_enchanted");
        $player->sendForm(new MenuForm("§l§d".strtoupper($tier)." ENCHANTS",implode("\n\n",$lines),$buttons,function(Player $p,int $i)use($tier,$page,$pageCount):void{
            $cursor=0;
            if($page>0){if($i===$cursor){$this->openEnchantmentTier($p,$tier,$page-1);return;}++$cursor;}
            if($page+1<$pageCount){if($i===$cursor){$this->openEnchantmentTier($p,$tier,$page+1);return;}}
            $this->openEnchantmentCatalogue($p);
        }));
    }
}
