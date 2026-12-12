<?php
declare(strict_types=1);
namespace Network\Core\UI;
use Network\Core\Main;
use Network\Core\Gear\GearService;
use Network\Core\World\PracticeArenaBuilder;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use Throwable;

/**
 * Game menus — inventory GUIs now, not forms.
 *
 * Shaakir's rule (2026-12-11): wherever the game pops up a form with
 * big rectangle buttons, it opens a real inventory GUI instead — the
 * player sees real items in a chest window, with their own inventory
 * along the bottom, and clicks an item to act. Navigation menus are
 * VirtualMenu pages (one item per choice). Pure TEXT screens (event
 * board, journey, faction intel, set details, enchantment lists)
 * cannot be shown in a chest window at all — a chest has no text
 * area, and Axolotl 5.51.3 offers no other in-game text surface
 * except chat — so those screens now print to chat instead of
 * opening a form. That is the recorded closest alternative, not a
 * silent form: see docs/TRADE-GUI-2026-12-11.md.
 */
final class MenuService{
    public function __construct(private Main $plugin){}

    /** One menu entry: a real item (the button) + the action it runs. */
    private static function entry(Item $item, string $name, array $lore, callable $action) : array{
        $item->setCustomName($name);
        if($lore !== []){ $item->setLore($lore); }
        return ["item" => $item, "action" => $action];
    }

    public function openControlPanel(Player $player):void{
        if(!$player->hasPermission("originalnetwork.admin")){$player->sendMessage("§cAdmin permission required.");return;}
        $c=$this->plugin->getAdminControls()->all();
        $season=$this->plugin->getHistory()->getSeason();
        $toggle = fn(string $label, bool $on, callable $flip) => self::entry(
            VirtualGlass::pane($on ? \pocketmine\block\utils\DyeColor::LIME() : \pocketmine\block\utils\DyeColor::RED(), $label . ": " . ($on ? "§aON" : "§cOFF"), ["§7Click to toggle."]),
            $label . ": " . ($on ? "§aON" : "§cOFF"),
            ["§7Click to toggle."],
            $flip
        );
        $entries = [
            $toggle("§ePause AI simulation", (bool)$c["simulation_paused"], fn(Player $p) => $this->flipControl($p, "simulation_paused")),
            $toggle("§eOffline protection", (bool)$c["offline_protection"], fn(Player $p) => $this->flipControl($p, "offline_protection")),
            $toggle("§ePause when server empty", (bool)$c["pause_when_empty"], fn(Player $p) => $this->flipControl($p, "pause_when_empty")),
            $toggle("§eAI campaigns", (bool)$c["ai_campaigns"], fn(Player $p) => $this->flipControl($p, "ai_campaigns")),
            $toggle("§eFaction drama", (bool)$c["drama_enabled"], fn(Player $p) => $this->flipControl($p, "drama_enabled")),
            $toggle("§eEvent schedule", (bool)$c["event_scheduling"], fn(Player $p) => $this->flipControl($p, "event_scheduling")),
            self::entry(VanillaItems::CLOCK(), "§bAI difficulty: §f" . strtoupper((string)$c["difficulty"]), ["§7Simulation: " . ($c["simulation_paused"] ? "PAUSED" : "RUNNING"), "§7Season: " . $season["state"], "§7Click to cycle easy → normal → hard → elite."], fn(Player $p) => $this->cycleDifficulty($p)),
            self::entry(VanillaItems::COMPASS(), "§6Force Envoy", ["§7Start an Envoy now."], fn(Player $p) => $p->sendMessage($this->plugin->getFactionCampaign()->forceEnvoy() ? "§aEnvoy started." : "§cWarzone is not ready.")),
            self::entry(VanillaBlocks::GOLD()->asItem(), "§eForce KOTH", ["§7Start KOTH now."], fn(Player $p) => $p->sendMessage($this->plugin->getFactionCampaign()->forceKoth() ? "§aKOTH started." : "§cKOTH is already active or Warzone is not ready.")),
            self::entry(VanillaBlocks::TNT()->asItem(), "§cStart EOTW", ["§7Final faction war in 60 seconds.", "§7Claims lock, F Top freezes. Map deletion is not automatic."], fn(Player $p) => $this->startEotw($p)),
        ];
        VirtualMenu::open($player, "§l§4ADMIN CONTROL PANEL", $entries);
    }

    private function flipControl(Player $player, string $key) : void{
        if(!$player->hasPermission("originalnetwork.admin")){ return; }
        try{
            $controls = $this->plugin->getAdminControls();
            $settings = $controls->all();
            $controls->set($key, !$settings[$key], $player->getName());
        }catch(Throwable $e){ $player->sendMessage("§cControl update failed: " . $e->getMessage()); return; }
        $this->openControlPanel($player);
    }

    private function cycleDifficulty(Player $player) : void{
        if(!$player->hasPermission("originalnetwork.admin")){ return; }
        $controls = $this->plugin->getAdminControls();
        $settings = $controls->all();
        $levels = ["easy", "normal", "hard", "elite"];
        $next = $levels[((int)array_search($settings["difficulty"], $levels, true) + 1) % count($levels)];
        $controls->set("difficulty", $next, $player->getName());
        $this->openControlPanel($player);
    }

    private function startEotw(Player $player) : void{
        $controls = $this->plugin->getAdminControls();
        $started = $controls->startEotw($player->getName(), static function() use ($player): void{
            $player->sendMessage("§cEOTW is now active. Claims are locked and F Top is frozen. Map deletion is not automatic.");
        });
        $player->sendMessage($started ? "§cEOTW warning started. Final faction war begins in 60 seconds. Map deletion is not automatic." : "§eEOTW is already active or in its warning period.");
    }

    public function openMain(Player $player) : void{
        $entries = [
            self::entry(VanillaItems::DIAMOND_SWORD(), "§bPractice PvP", ["§7Fight the AI."], fn(Player $p) => $this->openPractice($p)),
            self::entry(VanillaItems::NETHER_STAR(), "§6Faction Universe", ["§720 rival factions and 298 AI agents."], fn(Player $p) => $this->openFactions($p)),
            self::entry(VanillaItems::COMPASS(), "§aMaps & Warps", ["§7Travel between arenas."], fn(Player $p) => $this->openMaps($p)),
            self::entry(VanillaItems::DIAMOND_CHESTPLATE(), "§dGear & God Sets", ["§7Sets, enchants, the Enchanter."], fn(Player $p) => $this->openGear($p)),
            self::entry(VanillaItems::EMERALD(), "§eShop & Trading", ["§7Buy supplies, sell, trade with AI."], fn(Player $p) => $this->plugin->getShop()->open($p)),
            self::entry(VanillaItems::BOOK(), "§6Daily Challenges", ["§7Today's challenges."], fn(Player $p) => $this->plugin->getDailyChallenges()->showDaily($p)),
            self::entry(VanillaItems::CLOCK(), "§bWhat's On — Events", ["§7Live Envoy / KOTH / LMS / boss countdowns."], fn(Player $p) => $this->openEvents($p)),
            self::entry(VanillaItems::PAPER(), "§aYour Journey", ["§7Your first-session progress and daily reward."], fn(Player $p) => $this->openJourney($p)),
        ];
        VirtualMenu::open($player, "§l§bORIGINAL NETWORK", $entries);
    }

    /** "What's on" board: live Envoy/KOTH/LMS/boss countdowns — chat text (a chest window has no text area). */
    public function openEvents(Player $player) : void{
        $player->sendMessage("§l§6WHAT'S ON\n" . $this->plugin->getEventSchedule()->scheduleText());
        $player->sendMessage("§7Open §f/menu §7again to go back.");
    }

    /** The first-session journey: current step, progress, daily reward — chat text. */
    public function openJourney(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $onboarding = $this->plugin->getOnboarding();
        $progress = $onboarding->progress($uuid);
        $daily = $this->plugin->getDailyRewards();
        $lines = [
            "§b★ §lYOUR JOURNEY",
            "§fStep " . ($progress["step"] + 1) . " of 7: §e" . $progress["step_name"],
            "§7" . $progress["instruction"],
            $progress["complete"] ? "§aJourney complete — grind, gear up, fight, raid." : "§7Progress: §f" . $progress["grind"] . "/" . $progress["grind_target"] . " grind §8| §f$" . number_format($progress["earned"]) . "/$" . number_format($progress["earn_target"]) . " earned",
            "§eDaily reward: §7" . ($daily->canClaim($uuid) ? "ready to claim — day " . ($daily->streak($uuid) + 1) . " streak" : "claimed — " . $daily->streak($uuid) . "-day streak, back tomorrow"),
            "§7Quest Tokens: §e" . $this->plugin->getQuests()->tokens($uuid),
            "§7Rank: §b" . \Network\Core\Player\RankService::displayName($this->plugin->getRanks()->getRank($uuid)),
        ];
        $player->sendMessage(implode("\n", $lines));
        $player->sendMessage("§7Open §f/menu §7again to go back.");
    }

    public function openPractice(Player $player) : void{
        $entries = [
            self::entry(VanillaItems::IRON_SWORD(), "§a1v1 Bot Duel", ["§7You vs one AI."], fn(Player $p) => $this->openDifficulty($p, "solo")),
            self::entry(VanillaItems::DIAMOND_SWORD(), "§e5v5 Team Battle", ["§7Your squad vs their squad."], fn(Player $p) => $this->openDifficulty($p, "team")),
            self::entry(VanillaItems::ENDER_PEARL(), "§6Tight-Cell Practice (legacy)", ["§7The old 1-wide fight cell."], fn(Player $p) => $this->openDifficulty($p, "derp")),
        ];
        VirtualMenu::open($player, "§l§bPRACTICE", $entries, fn(Player $p) => $this->openMain($p), "§7Back");
    }

    private function openDifficulty(Player $player,string $mode):void{
        $entries = [
            self::entry(VanillaItems::WOODEN_SWORD(), "§aBeginner", [], fn(Player $p) => $this->startBotMatch($p, $mode, "beginner")),
            self::entry(VanillaItems::STONE_SWORD(), "§eCasual", [], fn(Player $p) => $this->startBotMatch($p, $mode, "casual")),
            self::entry(VanillaItems::IRON_SWORD(), "§6Competitive", [], fn(Player $p) => $this->startBotMatch($p, $mode, "competitive")),
            self::entry(VanillaItems::DIAMOND_SWORD(), "§cAdvanced", [], fn(Player $p) => $this->startBotMatch($p, $mode, "advanced")),
            self::entry(VanillaItems::NETHERITE_SWORD(), "§4Elite", [], fn(Player $p) => $this->startBotMatch($p, $mode, "elite")),
        ];
        $title = $mode === "derp" ? "§l§6TIGHT-CELL TEST" : ($mode === "solo" ? "§l§bBOT DUEL" : "§l§bTEAM BATTLE");
        VirtualMenu::open($player, $title, $entries, fn(Player $p) => $this->openPractice($p), "§7Back");
    }

    private function startBotMatch(Player $player, string $mode, string $difficulty) : void{
        if($mode === "solo"){ $this->plugin->getBotMatches()->start($player, $difficulty); }
        elseif($mode === "derp"){ $this->plugin->getBotMatches()->start($player, $difficulty, true); }
        else{ $this->plugin->getBotTeamMatches()->start($player, $difficulty); }
    }

    public function openFactions(Player $player):void{
        try{
            $this->plugin->getFactionCampaign()->ensureWorld();
            $s=$this->plugin->getFactionCampaign()->getSummary();
            $mapStatus=$this->plugin->getFactionCampaign()->isReady()?"§aMap ready":"§eMap terrain generating";
            $entries = [
                self::entry(VanillaItems::DIAMOND_SWORD(), "§cRaid a Rival", ["§7Pick a faction base to breach."], fn(Player $p) => $this->openRivals($p)),
                self::entry(VanillaItems::NETHER_STAR(), "§bSpaceship Spawn", ["§7Jump from the spaceship into the Warzone."], fn(Player $p) => $this->plugin->getFactionCampaign()->sendToSpawn($p)),
                self::entry(VanillaItems::COMPASS(), "§cEnter Warzone", ["§7" . $mapStatus, "§fAI factions: §e" . $s["factions"], "§fFaction agents: §e" . $s["agents"], "§fLargest faction: §e" . $s["largest"]], fn(Player $p) => $this->plugin->getFactionCampaign()->sendToWild($p)),
                self::entry(VanillaItems::ENDER_PEARL(), "§aWaypoint to Home Base", [], fn(Player $p) => $this->plugin->getFactionCampaign()->setHomeWaypoint($p)),
                self::entry(VanillaItems::BOOK(), "§eFaction Intel", ["§7Power and members of every faction."], fn(Player $p) => $this->openIntel($p)),
                self::entry(VanillaItems::EMERALD(), "§6Claim Current Chunk", [], fn(Player $p) => $this->plugin->getFactionTerritory()->claim($p)),
                self::entry(VanillaItems::EXPERIENCE_BOTTLE(), "§eFaction Power", [], fn(Player $p) => $this->plugin->getFactionTerritory()->showPower($p)),
                self::entry(VanillaItems::GOLD_INGOT(), "§6Faction Top", [], fn(Player $p) => $this->plugin->getFactionTerritory()->showTop($p)),
                self::entry(VanillaBlocks::TNT()->asItem(), "§cEnd Current Raid", [], fn(Player $p) => $this->plugin->getFactionCampaign()->stopRaid($p)),
            ];
            VirtualMenu::open($player, "§l§6FACTION UNIVERSE", $entries, fn(Player $p) => $this->openMain($p), "§7Back");
        }catch(Throwable $e){$this->plugin->getLogger()->error("Faction menu failed: ".$e->getMessage());$player->sendMessage("§cFaction world is preparing. Try again shortly.");}
    }

    private function openRivals(Player $player):void{
        $factions=$this->plugin->getFactionCampaign()->getFactions();
        $entries = [];
        foreach($factions as $f){
            $entries[] = self::entry(VanillaItems::IRON_SWORD(), "§c" . $f["name"] . " §7[" . count($f["members"]) . " AI]", ["§7Each base has armed AI defenders and a guarded vault."], fn(Player $p) => $this->plugin->getFactionCampaign()->startRaid($p, $f["id"]));
        }
        VirtualMenu::open($player, "§l§cCHOOSE A RAID TARGET", $entries, fn(Player $p) => $this->openFactions($p), "§7Back");
    }

    private function openIntel(Player $player):void{
        $lines=[];foreach($this->plugin->getFactionCampaign()->getFactions() as $f){$lines[]="§e".$f["name"]." §7— ".count($f["members"])." members §8| §fPower ".$f["power"];}
        $player->sendMessage("§l§6FACTION INTEL\n" . implode("\n", $lines));
        $player->sendMessage("§7Open §f/menu §7again to go back.");
    }

    public function openMaps(Player $player):void{
        $entries = [
            self::entry(VanillaItems::COMPASS(), "§6Faction Warzone & Spawn", ["§7Elevated spaceship spawn, jump-down water landing,", "§720 faction bases and physical water-fed derps."], fn(Player $p) => $this->plugin->getFactionCampaign()->sendToSpawn($p)),
            self::entry(VanillaItems::DIAMOND_SWORD(), "§bPractice Arena", [], fn(Player $p) => $this->teleportToPracticeMap($p, false)),
            self::entry(VanillaItems::ENDER_PEARL(), "§cTight-Cell Test Arena", ["§7A combat test only — not the faction derp trap."], fn(Player $p) => $this->teleportToPracticeMap($p, true)),
        ];
        VirtualMenu::open($player, "§l§aMAP SELECTOR", $entries, fn(Player $p) => $this->openMain($p), "§7Back");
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
        $entries = [
            self::entry(VanillaItems::DIAMOND_CHESTPLATE(), "§6God Set Details", ["§7God armour + God weapons.", "§7Earn the complete set by breaching a faction base."], fn(Player $p) => $this->openGodSetDetails($p)),
            self::entry(VanillaItems::LEATHER_TUNIC(), "§bCosmic Leather GSets", ["§7Phantom (Speed I) and Yeti (Resistance I).", "§7Each costs 12,000 XP."], fn(Player $p) => $this->openLeatherSets($p)),
            self::entry(VanillaItems::ENCHANTED_BOOK(), "§dCosmic Enchantment Catalogue", ["§f" . $total . " §7official enchantments; §a" . $live . " §7live gameplay enchantments."], fn(Player $p) => $this->openEnchantmentCatalogue($p)),
            self::entry(VanillaItems::EXPERIENCE_BOTTLE(), "§aCosmic Enchanter", ["§7Exchange experience for enchantment-book vouchers."], fn(Player $p) => $this->plugin->getCosmicEnchantService()->openEnchanter($p)),
            self::entry(VanillaItems::NETHERITE_CHESTPLATE(), "§6All 11 Cosmic Armor Sets", ["§7Phantom, Yeti, Ranger, Engineer, Mother of Yijki,", "§7Supreme, Dimensional Traveler, Dragon Slayer, KOTH,", "§7Ancient, Mutant."], fn(Player $p) => $this->openArmorSets($p)),
        ];
        VirtualMenu::open($player, "§l§dGEAR & GOD SETS", $entries, fn(Player $p) => $this->openMain($p), "§7Back");
    }

    private function openLeatherSets(Player $player):void{
        $entries = [
            self::entry(VanillaItems::LEATHER_CAP(), "§5Purchase Phantom GSet §7(12,000 XP)", ["§7Dyed violet leather, Speed I."], fn(Player $p) => GearService::purchaseLeatherSet($p, "phantom")),
            self::entry(VanillaItems::LEATHER_TUNIC(), "§bPurchase Yeti GSet §7(12,000 XP)", ["§7Dyed ice-blue leather, Resistance I."], fn(Player $p) => GearService::purchaseLeatherSet($p, "yeti")),
        ];
        VirtualMenu::open($player, "§l§bCOSMIC LEATHER GSETS", $entries, fn(Player $p) => $this->openGear($p), "§7Back");
    }

    /**
     * All 11 CosmicPE special sets (wiki: Custom Armor). All 11 grant
     * their bonuses/skills in game, including Ancient and Mutant
     * (Leviathan's Curse / Scorched Ripple); obtain pieces via /gset.
     */
    private function openArmorSets(Player $player):void{
        $sets=\Network\Core\Gear\CosmicArmorSetService::wikiDisplaySets();
        $entries = [];
        foreach($sets as $id=>$set){
            $entries[] = self::entry(VanillaItems::DIAMOND_CHESTPLATE(), $set["color"] . $set["name"] . " §a[Live]" . " §7— " . $set["skill"], [], fn(Player $p) => $this->openArmorSetDetail($p, $id));
        }
        VirtualMenu::open($player, "§l§6COSMIC ARMOR SETS", $entries, fn(Player $p) => $this->openGear($p), "§7Back");
    }

    private function openArmorSetDetail(Player $player,string $id):void{
        $sets=\Network\Core\Gear\CosmicArmorSetService::wikiDisplaySets();
        $set=$sets[$id]??null;
        if($set===null){$this->openArmorSets($player);return;}
        $player->sendMessage($set["color"] . "§l" . strtoupper($set["name"]) . "\n\n§fBonuses: §7" . $set["description"] . "\n\n§eActive skill: §f" . $set["skill"] . " §7(45s cooldown, /gset skill)\n\n§aThis set's bonuses and skill are live on this server.");
        $player->sendMessage("§7Open §f/menu §7again to go back.");
    }

    private function openGodSetDetails(Player $player):void{
        $content="§6GODLY ARMOUR\n§fGod Helmet — Protection IV, Unbreaking III\n§fGod Chestplate — Protection IV, Unbreaking III\n§fGod Leggings — Protection IV, Unbreaking III\n§fGod Boots — Protection IV, Feather Falling IV, Unbreaking III\n\n§6GOD WEAPONS\n§fGodforged Blade — Sharpness V, Fire Aspect II\n§fVoid Recurve — Power V, Punch II, Flame I\n\n§7Earn the complete set by breaching a faction base.";
        $player->sendMessage($content);
        $player->sendMessage("§7Open §f/menu §7again to go back.");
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
        $entries = [];
        foreach($counts as $tier=>$count){
            $entries[] = self::entry(VanillaItems::ENCHANTED_BOOK(), "§d" . strtoupper($tier) . " §7— " . $count . " enchants", ["§7Official CosmicPE catalogue: " . $total . " named enchantments", "§7across " . count($counts) . " rarities, all with live gameplay", "§7implementations. Entries show the published tier", "§7and maximum level."], fn(Player $p) => $this->openEnchantmentTier($p, $tier, 0));
        }
        VirtualMenu::open($player, "§l§dCOSMIC ENCHANTMENTS", $entries, fn(Player $p) => $this->openGear($p), "§7Back");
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
        // Chat text: a chest window cannot show a list of enchant
        // descriptions, so the tier list prints to chat. The menu
        // itself (tier picker) is the inventory GUI above.
        $player->sendMessage("§l§d" . strtoupper($tier) . " ENCHANTS\n\n" . implode("\n\n", $lines));
        $player->sendMessage("§7Open §f/menu §7again to go back.");
    }
}
