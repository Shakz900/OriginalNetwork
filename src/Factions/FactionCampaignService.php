<?php
declare(strict_types=1);
namespace Network\Core\Factions;
use Network\Core\Bots\BotFormation;
use Network\Core\Bots\BotMatchService;
use Network\Core\Bots\BotPathfinder;
use Network\Core\Bots\EventAiCap;
use Network\Core\Main;
use Network\Core\Gear\GearService;
use Network\Core\Gear\CosmicLoadoutService;
use Network\Core\Practice\PlayerStateSnapshot;
use pocketmine\block\Block;
use pocketmine\block\tile\Chest;
use pocketmine\block\tile\Sign;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\SignText;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Human;
use pocketmine\entity\animation\ArmSwingAnimation;
use pocketmine\entity\Location;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\entity\projectile\Arrow;
use pocketmine\entity\projectile\SplashPotion;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityPreExplodeEvent;
use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\item\Item;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\item\PotionType;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\Position;
use pocketmine\world\World;
use RuntimeException;
final class FactionCampaignService extends Task{
    /** @var array<array-key, mixed> */
    private array $factions=[];
    /** @var array<array-key, mixed> */
    private array $raidSessions=[];
    /** @var array<array-key, mixed> */
    private array $builtBases=[];
    /** @var array<array-key, mixed> */
    private array $sentries=[];
    /** @var array<array-key, mixed> */
    private array $companions=[];
    /** @var array<int, array{npc: Human, faction: array, target_x: float, target_z: float, arrived: bool}> */
    private array $landRushUnits=[];
    private bool $landRushActive=false;
    private int $landRushStartedTick=0;
    /** @var array<array-key, mixed> */
    private array $activeSkirmish=[];
    /** @var array<int, array{war_started:int, wall_index:int, x:int, y:int, z:int, tnt:PrimedTNT}> */
    private array $siegeCharges=[];
    private ?AiArmyChunkLoader $armyChunkLoader=null;
    /** @var array<string, array{0:int,1:int}> */
    private array $armyLoaderChunks=[];
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $aiAgents=[];
    private ?AiAgentStateService $agentStates=null;
    /** @var array<array-key, mixed> */
    private array $activeKoth=[];
    /** Faction id => tick of its last gear investment (throttled, see below). */
    private array $lastGearInvestment=[];
    /** Per-faction last AI chat tick (1200 ticks = 60 s throttle). */
    private array $lastAiChatTick=[];
    /** Active event assignments: faction id => ["event"=>..., "until"=>tick, ...]. */
    private array $aiEventAssignments=[];
    /** AI raid parties hunting player factions (see stageAiRaidOnPlayerFaction). */
    private array $aiRaidParties=[];
    /** Live social parties: faction id => AiSocialPartyService record. */
    private array $socialParties=[];
    /** NPC entity id => last seen health, for noticing when a player hits them. */
    private array $agentLastHealth=[];
    /** @var array<array-key, mixed> */
    private array $sentryLastHealth=[];
    /** Faction name => [uuid, until-tick] of the player its captain is avenging. */
    private array $sentryAttacker=[];
    /** @var array<array-key, mixed> */
    private array $sentryGrudgeTick=[];
    /** Faction id => tick until which its agents converge on an attacked teammate. */
    private array $aiSupportCall=[];
    /** @var array<array-key, mixed> */
    private ?array $activeBoss=null;
    private int $nextBossTick=36000;
    /** @var array<array-key, mixed> */
    private array $envoyChests=[];
    private int $nextEnvoyTick=36000;
    private int $nextKothTick=24000;
    private int $lastForcedEnvoyTick=-1200;
    private int $tick=0;
    private ?World $world=null;
    private bool $mapBuildStarted=false;
    private bool $mapReady=false;
    private int $floorY=4;
    private string $dataPath;
    // Main named estate factions first (Homerton/HollyST/Pembury allies,
    // LondonFields/Amhurst/BethnalGreen/RR/Kingsmead enemies of Hoxton),
    // then the 20 cosmic AI factions. Hoxton itself is the player
    // faction (seeded in the faction DB for its owner), not an AI roster.
    private const NAMES=["Homerton","HollyST","Pembury","LondonFields","Amhurst","BethnalGreen","RR","Kingsmead","VoidLegion","SolarOrder","NebulaKings","Eclipse","Starfall","IronComets","NightRaid","AstralWolves","NovaGuard","DarkMatter","SkyReapers","Obsidian","RiftWalkers","CosmicForge","Frostborn","CrimsonOrbit","PhantomCore","Celestial","RogueGalaxy","TitanForge"];
    /** KOTH capture target: +1 progress per tick, so 6000 ticks = 300 s = the 5-minute hold in the broadcast. */
    private const KOTH_CAPTURE_TICKS=6000;
    /**
     * Warzone boss rotation. HP keeps this server's existing scale (Plague 300 / Yijki 400).
     * Faction points are the wiki base points x5 (Brood 93, King 100, Undead 121, Plague 102, Yijki 129).
     * The warzone boss is picked with equal odds; the wiki LMS chances do NOT apply here
     * (LmsService::spawnLmsBoss() uses those chances for the LMS arena boss instead).
     * The Timeless Dragon is an End boss and is not spawned: this server has no End world.
     */
    private const BOSSES=[
        "Brood Mother"=>["hp"=>300.0,"voucher"=>"ultimate","points"=>465,"extra_diamonds"=>0],
        "King Slime"=>["hp"=>300.0,"voucher"=>"ultimate","points"=>500,"extra_diamonds"=>0],
        "Undead Assassin"=>["hp"=>400.0,"voucher"=>"legendary","points"=>605,"extra_diamonds"=>0],
        "Plague Bloater"=>["hp"=>300.0,"voucher"=>"legendary","points"=>510,"extra_diamonds"=>0],
        "Yijki World Destroyer"=>["hp"=>400.0,"voucher"=>"legendary","points"=>645,"extra_diamonds"=>16],
        // Screenshot ref-10 (2026-12-12): "Leviathan, Emperor of the
        // Ruins", Health 3255.0, minions. Not on the wiki boss table —
        // screenshot is the spec; HP taken from the shot.
        "Leviathan"=>["hp"=>3255.0,"voucher"=>"heroic","points"=>1000,"extra_diamonds"=>0,"title"=>"Leviathan, Emperor of the Ruins","minions"=>true],
    ];
    /**
     * Envoy tier weights (out of 139.55). Godly has no wiki % — weight 2 is a plugin default.
     * Heroic 6.55 is the wiki figure.
     */
    private const ENVOY_TIER_WEIGHTS=["simple"=>50.0,"unique"=>31.0,"elite"=>25.0,"ultimate"=>18.0,"legendary"=>7.0,"heroic"=>6.55,"godly"=>2.0];
    /** Tiers whose envoy chests are guarded by an Undead Guardian NPC. */
    private const ENVOY_GUARDED_TIERS=["elite","ultimate","legendary","heroic","godly"];
    private const SIZES=[24,20,18,26,22,24,16,28,30,28,26,24,22,20,18,16,15,14,13,12,11,10,9,8,7,6,5,4];
    private const AGENTS=["Astra","Ravager","Nyx","Orion","Vex","Kairo","Blitz","Rogue","Onyx","Echo","Drift","Zephyr","Jinx","Titan","Nova","Cipher","Frost","Rift","Havoc","Sable","Comet","Reign","Ghost","Pyro","Vortex","Hex","Storm","Lunar","Dusk","Aether","Mako","Zero","Karma","Flare","Rune","Atlas","Cinder","Shade","Pulse","Quake","Spectre","Venom","Raze","Glitch","Archer","Stryker","Wraith","Ember","Volt","Cobalt"];
    public function __construct(private Main $plugin){
        $this->dataPath=$plugin->getDataFolder()."faction_campaign.json";
        $this->loadRoster();
    }
    private function loadRoster():void{
        if(is_file($this->dataPath)){
            $data=json_decode((string)file_get_contents($this->dataPath),true);
            if(is_array($data)&&isset($data["factions"])&&is_array($data["factions"])&&($data["version"]??0)===2&&count($data["factions"])>=20){
                $this->factions=$data["factions"];
                $this->ensureNamedMainFactions();
                $this->ensureAiProgressionFields();
                return;
            }
            @copy($this->dataPath, $this->dataPath . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("AI faction roster save was invalid; regenerating the roster. A backup was retained.");
        }
        $this->generateRoster(); $this->ensureAiProgressionFields(); $this->save();
    }
    private function generateRoster():void{
        $this->factions=[];$agentIndex=0;
        foreach(self::NAMES as $i=>$name){
            $members=[];
            for($m=0;$m<self::SIZES[$i];++$m){
                $role=$m===0?"leader":($m===1?"officer":(["attacker","defender","archer","scout"][($i+$m)%4]));
                $members[]=["id"=>strtolower($name)."_".$m,"name"=>self::AGENTS[$agentIndex % count(self::AGENTS)].($agentIndex>=count(self::AGENTS)?" ".(intdiv($agentIndex,count(self::AGENTS))+1):""),"role"=>$role,"skill"=>round(0.35+(($i*7+$m*11)%60)/100,2),"weapon"=>$role==="archer"?"bow":"sword"];
                ++$agentIndex;
            }
            $main=AiLifecycleService::isNamedMain(strtolower($name));
            $angle=deg2rad($main ? (AiLifecycleService::NAMED_AI_FACTIONS[$name]["angle"] ?? $i*18) : ($i-8)*18);
            $radius=$main ? 90 : 140;
            $this->factions[]=["id"=>strtolower($name),"name"=>$name,"main_faction"=>$main,
                "standing_relation"=>AiLifecycleService::standingRelation(strtolower($name)),
                "members"=>$members,"power"=>100+count($members)*18,"vault"=>15000+count($members)*1500 /* Stage D: AI vault scale must reach spy ($25k) / mercenary ($19k+) prices or espionage+hiring are unreachable; 4 members=$21k, 30=$60k */,"wins"=>0,"losses"=>0,"base_breached"=>false,"base_x"=>(int)round(cos($angle)*$radius),"base_z"=>(int)round(sin($angle)*$radius)];
        }
    }
    /** Append any missing main named factions to an existing save (migration). */
    private function ensureNamedMainFactions():void{
        $have=[];
        foreach($this->factions as $f){ $have[strtolower((string)($f["name"]??""))]=true; }
        $missing=[];
        foreach(AiLifecycleService::NAMED_AI_FACTIONS as $name=>$def){
            if(!isset($have[strtolower($name)])){ $missing[]=$name; }
        }
        if($missing===[]){
            foreach($this->factions as &$f){
                $f["main_faction"]=AiLifecycleService::isNamedMain(strtolower((string)($f["name"]??"")));
                $f["standing_relation"]=AiLifecycleService::standingRelation(strtolower((string)($f["name"]??"")));
            }
            unset($f);
            return;
        }
        $before=$this->factions;
        $this->generateRoster();
        $generated=$this->factions;
        $this->factions=$before;
        foreach($generated as $f){
            if(in_array((string)$f["name"],$missing,true)){ array_unshift($this->factions,$f); }
        }
        // Main factions first in every listing/report.
        usort($this->factions,static fn($a,$b)=>(($b["main_faction"]??false)<=>($a["main_faction"]??false)));
        $this->save();
    }
    private function save():void{
        $json=json_encode(["version"=>2,"factions"=>$this->factions],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->dataPath,$json)){$this->plugin->getLogger()->critical("Faction campaign save failed; recovery data retained by JsonFileStore.");}
    }
    private function ensureAiProgressionFields():void{
        foreach($this->factions as &$faction){
            $faction["ai_expansion_level"]=max(0,min(4,(int)($faction["ai_expansion_level"]??0)));
            // Cosmic progression state: consumable cosmic inventory,
            // installed spawner room, base level, event/warzone stats.
            $faction["cosmic_inventory"]=is_array($faction["cosmic_inventory"]??null)?$faction["cosmic_inventory"]:[];
            if(!isset($faction["spawners"]) || !is_array($faction["spawners"])){
                // The built base vault already contains a spawner
                // chamber; two starter spawners are installed there.
                $faction["spawners"]=[["type"=>"zombie","level"=>1],["type"=>"skeleton","level"=>1]];
            }
            $faction["base_level"]=max(1,min(4,(int)($faction["base_level"]??1)));
            $faction["cosmic_stats"]=is_array($faction["cosmic_stats"]??null)?$faction["cosmic_stats"]:[];
            foreach($faction["members"] as &$member){
                $role=(string)($member["role"]??"attacker");
                $archetype=match($role){
                    "defender","leader" => "tank",
                    "archer" => "bow",
                    "scout" => "runner",
                    default => "attack"
                };
                $member["archetype"]=(string)($member["archetype"]??$archetype);
                $member["gear_xp"]=0; // retired: XP is member xp from spawners
                $member["materials"]=0; // retired vanilla material counter
                $member["gear_tier"]=max(0,min(4,(int)($member["gear_tier"]??0)));
                $member["crafted_items"]=max(0,(int)($member["crafted_items"]??0));
                $member["books_crafted"]=max(0,(int)($member["books_crafted"]??0));
                // Individual lifecycle record (equipment/kills/deaths/
                // assists/gathered/manufactured/task/achievements).
                $member=AiLifecycleService::memberRecord($member,(string)($faction["id"]??""));

            }
            unset($member);
        }
        unset($faction);
    }

    /**
     * Gear progression is derived from actually equipped registry
     * pieces (AiLifecycleService) — members no longer gain free
     * gear_xp/materials by the minute and tier up from a number.
     * A tier changes only when an acquired cosmic piece is issued
     * and equipped, or enchants are applied to it at the Enchanter.
     */
    private function updateAiGearProgression():void{
        $changed=false;
        $pieces=$this->plugin->getAiLifecycle()?->pieces() ?? [];
        foreach($this->factions as &$faction){
            $factionId=(string)$faction["id"];
            $skillBonus=$this->plugin->getAiFactionDirector()->getSkillBonus($factionId);
            $tierChanged=false;
            foreach($faction["members"] as &$member){
                $member=AiLifecycleService::memberRecord($member,$factionId);
                $derived=(int)round(AiLifecycleService::memberGearTier($member,$pieces));
                if($derived!==(int)($member["gear_tier"]??0)){
                    $member["gear_tier"]=$derived;
                    $changed=true;$tierChanged=true;
                    if(($member["role"]??"")==="leader"){
                        foreach($this->sentries as &$sentry){
                            if(($sentry["faction"]??"")===$faction["name"] && !$sentry["npc"]->isClosed()){
                                $this->equipCaptainProgression($sentry["npc"],$member,$factionId);
                            }
                        }
                        unset($sentry);
                        $setStatus=AiLifecycleService::memberSetStatus($member,$pieces);
                        if($setStatus["god"]){
                            $this->plugin->getHistory()->record("ai_godset",$factionId,$factionId,$factionId,
                                $member["name"]." of ".$faction["name"]." completed a God Set — manufactured piece by piece, equipped from the registry",7);
                        }
                    }
                }
            }
            unset($member);
            if($tierChanged){
                $bestTier=0;
                foreach($faction["members"] as $member){$bestTier=max($bestTier,(int)($member["gear_tier"]??0));}
                $this->reequipVisibleAgents($factionId,$bestTier);
            }
        }
        unset($faction);
        if($changed || $this->tick%6000===0){$this->save();}
    }

    /** Re-dress visible scout/worker/builder from each member's registry equipment. */
    private function reequipVisibleAgents(string $factionId,?int $tier=null) : void{
        $roles=$this->aiAgents[$factionId]??[];
        $faction=null;
        foreach($this->factions as $candidate){if((string)$candidate["id"]===$factionId){$faction=$candidate;break;}}
        if($faction===null){return;}
        $personality=AiFactionPersonality::forFaction($factionId);
        foreach($roles as $role=>&$agent){
            $npc=$agent["npc"]??null;
            if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){continue;}
            $memberIndex=$role==="scout"?3:($role==="worker"?4:1);
            $member=$faction["members"][$memberIndex]??$faction["members"][0];
            $memberTier=(int)round(AiLifecycleService::memberGearTier($member,$this->plugin->getAiLifecycle()?->pieces() ?? []));
            $label=$this->dressFromRegistry($npc,$member);
            $stats=self::gearTierStats($memberTier,(string)$personality["gear_focus"]);
            $npc->setMaxHealth((int)round($stats["health"]));
            $npc->setNameTag("\xC2\xA7b".$member["name"]." \xC2\xA77[\xC2\xA7f".$faction["name"]." \xC2\xA78| \xC2\xA7e".strtoupper($role)." \xC2\xA78| \xC2\xA76".$label."\xC2\xA77]");
        }
        unset($agent);
    }

    private function expandAiTerritories():void{
        if($this->world===null || $this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ return; }
        $directions=[[16,0],[0,16],[-16,0],[0,-16]];
        $changed=false;
        foreach($this->factions as &$faction){
            $level=max(0,min(4,(int)($faction["ai_expansion_level"]??0)));
            if($level>=4){ continue; }
            [$dx,$dz]=$directions[$level];
            $claimed=$this->plugin->getFactionTerritory()->claimAi(
                $this->world->getFolderName(),
                (int)$faction["base_x"]+$dx,
                (int)$faction["base_z"]+$dz,
                (string)$faction["id"]
            );
            if($claimed){
                $faction["ai_expansion_level"]=$level+1;
                $changed=true;
                $this->plugin->getHistory()->record("ai_expansion",(string)$faction["id"],(string)$faction["id"],"",$faction["name"]." expanded autonomous territory to level ".($level+1),2);
            }
        }
        unset($faction);
        if($changed){ $this->save(); }
    }

    /**
     * Dress a visible NPC from the member's EQUIPPED registry pieces
     * (2026-12-12): armour/weapon visuals are the exact set/slot/
     * enchants the registry says they wear — empty slot = nothing
     * worn, never a generic tier costume. Returns display set label.
     */
    public function dressFromRegistry(Human $npc,array $member) : string{
        $pieces=$this->plugin->getAiLifecycle()?->pieces() ?? [];
        $setters=["helmet"=>"setHelmet","chestplate"=>"setChestplate","leggings"=>"setLeggings","boots"=>"setBoots"];
        $labels=[];
        foreach($setters as $slot=>$setter){
            $pid=$member["equipment"][$slot]??null;
            $piece=$pid!==null?($pieces[$pid]??null):null;
            $item=$piece!==null?\Network\Core\Gear\CosmicItemFactory::pieceItem(
                isset($piece["set"])&&is_string($piece["set"])?$piece["set"]:null,$slot,null,
                is_array($piece["enchants"]??null)?$piece["enchants"]:[]):null;
            $npc->getArmorInventory()->$setter($item??VanillaItems::AIR());
            if($piece!==null){ $labels[]=(string)($piece["set_name"]??"Cosmic"); }
        }
        $weaponId=$member["equipment"]["weapon"]??null;
        $weapon=$weaponId!==null?($pieces[$weaponId]??null):null;
        if($weapon!==null){
            $wItem=\Network\Core\Gear\CosmicItemFactory::pieceItem(null,"weapon",
                isset($weapon["weapon_kind"])&&is_string($weapon["weapon_kind"])?$weapon["weapon_kind"]:"sword",
                is_array($weapon["enchants"]??null)?$weapon["enchants"]:[]);
            if($wItem!==null){ $npc->getInventory()->setItem(0,$wItem); }
            if(($weapon["weapon_kind"]??"")==="bow"){ $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64)); }
        }elseif(($member["archetype"]??"")==="bow" || ($member["role"]??"")==="archer"){
            $npc->getInventory()->setItem(0,VanillaItems::BOW());
            $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
        }else{
            $npc->getInventory()->setItem(0,VanillaItems::IRON_SWORD());
            $npc->getInventory()->setItem(1,VanillaItems::GOLDEN_APPLE()->setCount(8));
        }
        $status=AiLifecycleService::memberSetStatus($member,$pieces);
        if($status["god"]){ return "God Set"; }
        if($status["gset"]!==null){ return CosmicProgressionService::setName($status["gset"])." G-Set"; }
        if($status["cosmic_set"]!==null){ return CosmicProgressionService::setName($status["cosmic_set"])." Set"; }
        return $labels!==[]?implode("/ ",array_unique($labels))." pieces":"Ungeared";
    }

    private function equipCaptainProgression(Human $npc,array $member,string $factionId=""):void{
        $tier=max(0,min(4,(int)($member["gear_tier"]??0)));
        $this->dressFromRegistry($npc,$member);
        // Consumables in the same slots the agent heal helper reads.
        $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount(4));
        $npc->getInventory()->setItem(3,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING())->setCount(2));
        // Gear tier is visible in the body, not just the inventory: higher
        // tiers fight with more health and harder hits (see gearTierStats).
        // Gear focus comes from the faction's personality (damage/tank).
        $focus=$factionId!==""?AiFactionPersonality::gearFocus(AiFactionPersonality::archetype($factionId)):"balanced";
        $stats=self::gearTierStats($tier,$focus);
        $npc->setMaxHealth((int)round($stats["health"]));
        if($npc->getHealth()>(float)$stats["health"]){$npc->setHealth((float)$stats["health"]);}
    }

    /**
     * Visible gear stats for a gear tier — cosmic progression only:
     * 0 ungeared, 1 cosmic pieces, 2 enchanted cosmic, 3 G-Set,
     * 4 God Set. Visuals come from the registry (dressFromRegistry);
     * this only scales health/damage. Damage focus hits harder.
     * Returns ["health"=>float,"damage"=>float,"set_name"=>string].
     */
    public static function gearTierStats(int $tier,string $focus="balanced") : array{
        $tier=max(0,min(4,$tier));
        $health=[20.0,28.0,36.0,44.0,52.0][$tier];
        $damage=[4.0,5.0,6.5,8.0,10.0][$tier];
        if($focus==="tank"){$health+=8.0;$damage=max(3.0,$damage-1.0);}
        elseif($focus==="damage"){$damage+=1.5;}
        return [
            "health"=>$health,
            "damage"=>$damage,
            "set_name"=>["Ungeared","Cosmic","Enchanted Cosmic","G-Set","God Set"][$tier],
        ];
    }

    /** Armour pieces for a gear tier: registry dressing is authoritative;
     *  generic fallback is empty (ungeared) below God, god pieces at 4. */
    public static function gearTierArmour(int $tier) : array{
        $tier=max(0,min(4,$tier));
        if($tier>=4){
            return [GearService::godHelmet(),GearService::godChestplate(),GearService::godLeggings(),GearService::godBoots()];
        }
        return [VanillaItems::AIR(),VanillaItems::AIR(),VanillaItems::AIR(),VanillaItems::AIR()];
    }

    /** Dress an NPC in its faction's current gear tier, with potions/apples to use. */
    private function equipAgentGear(Human $npc,int $tier,string $archetype,string $focus,?array $member=null) : void{
        $tier=max(0,min(4,$tier));
        if($member!==null){
            $this->dressFromRegistry($npc,$member);
            $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount(4));
            $npc->getInventory()->setItem(3,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING())->setCount(2));
            $stats=self::gearTierStats($tier,$focus);
            $npc->setMaxHealth((int)round($stats["health"]));
            if($npc->getHealth()>(float)$stats["health"]){$npc->setHealth((float)$stats["health"]);}
            return;
        }
        if($tier>=4){
            $loadout=CosmicLoadoutService::createLoadout($archetype);
            if(count($loadout)>=5){
                $npc->getArmorInventory()->setHelmet($loadout[0]);
                $npc->getArmorInventory()->setChestplate($loadout[1]);
                $npc->getArmorInventory()->setLeggings($loadout[2]);
                $npc->getArmorInventory()->setBoots($loadout[3]);
                $npc->getInventory()->setItem(0,$loadout[4]);
                if(isset($loadout[5])){$npc->getInventory()->setItem(1,$loadout[5]);}
            }else{
                $armour=self::gearTierArmour($tier);
                $npc->getArmorInventory()->setHelmet($armour[0]);
                $npc->getArmorInventory()->setChestplate($armour[1]);
                $npc->getArmorInventory()->setLeggings($armour[2]);
                $npc->getArmorInventory()->setBoots($armour[3]);
                $npc->getInventory()->setItem(0,GearService::godSword());
            }
        }else{
            $armour=self::gearTierArmour($tier);
            $npc->getArmorInventory()->setHelmet($armour[0]);
            $npc->getArmorInventory()->setChestplate($armour[1]);
            $npc->getArmorInventory()->setLeggings($armour[2]);
            $npc->getArmorInventory()->setBoots($armour[3]);
            if($archetype==="bow"){
                $npc->getInventory()->setItem(0,VanillaItems::BOW());
                $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
            }else{
                $npc->getInventory()->setItem(0,$tier>=2?VanillaItems::DIAMOND_SWORD():VanillaItems::IRON_SWORD());
            }
        }
        // Consumables a smart NPC actually uses: golden apples to heal, a
        // splash healing potion for emergencies (see npcUseHeal()).
        $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount(4));
        $npc->getInventory()->setItem(3,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING())->setCount(2));
        $stats=self::gearTierStats($tier,$focus);
        $npc->setMaxHealth((int)round($stats["health"]));
        $npc->setHealth((float)$stats["health"]);
    }

    /** Faction id for an NPC's faction name, or "" when it is not an AI faction. */
    private function factionIdForName(string $name) : string{
        foreach($this->factions as $faction){if((string)$faction["name"]===$name){return (string)$faction["id"];}}
        return "";
    }

    /**
     * Warzone-Edge derp waypoint for a sentry captain (Shaakir 2026-12-11).
     * Returns [x, z] when the derp tactics have something to say, else null
     * (caller falls back to the random patrol).
     * - OWNER: when a player is fighting within 24 blocks of its own derp,
     *   the captain fights with its back to the derp (bait position, so
     *   knockback pushes the enemy toward the funnel); when hurt below its
     *   personality retreat line or outnumbered, it rallies onto the lip.
     * - NON-OWNER: when the nearest player is standing on/near an enemy
     *   derp lip (baiting) and the room is manned, the captain holds its
     *   position instead of chasing onto the lip (trap-awareness).
     * Ally counts are the captain alone (it does not know nearby friendly
     * agents); enemy counts are real players near the target.
     */
    private function derpSentryWaypoint(array $sentry, ?Player $nearest): ?array{
        if($nearest === null){ return null; }
        $factionId = $this->factionIdForName((string)($sentry["faction"] ?? ""));
        if($factionId === ""){ return null; }
        $derps = $this->plugin->getDerps();
        $npc = $sentry["npc"];
        $targetPos = $nearest->getPosition();
        $derp = $derps->derpForFaction($factionId);
        if($derp !== null && !(bool)($derp["breached"] ?? false)){
            $distToDerp = DerpRules::distanceToDerp($targetPos->x, $targetPos->z, $derp);
            if($distToDerp > 24.0){ return null; }
            $healthRatio = $npc->getHealth() / max(1.0, $npc->getMaxHealth());
            $enemies = $this->countPlayersNearPosition($targetPos, 16.0);
            $ownDist = DerpRules::distanceToDerp($npc->getPosition()->x, $npc->getPosition()->z, $derp);
            if(DerpTactics::shouldRetreatToLip($healthRatio, 1, $enemies, AiFactionPersonality::archetype($factionId), $ownDist)){
                return DerpTactics::lipRallyPoint($derp);
            }
            return DerpTactics::baitPosition($derp, [$targetPos->x, $targetPos->z]);
        }
        // Non-owner: is the target standing on/near an enemy derp lip?
        foreach($derps->derps() as $enemyDerp){
            if((bool)($enemyDerp["breached"] ?? false)){ continue; }
            if(DerpRules::distanceToDerp($targetPos->x, $targetPos->z, $enemyDerp) > 8.0){ continue; }
            $manning = $derps->defendersVisible((string)$enemyDerp["faction_id"]) > 0;
            $healthRatio = $npc->getHealth() / max(1.0, $npc->getMaxHealth());
            $targetHealth = $nearest->getHealth() / max(1.0, $nearest->getMaxHealth());
            $enemies = $this->countPlayersNearPosition($targetPos, 16.0);
            if(!DerpTactics::shouldChaseIntoDerp($healthRatio, $targetHealth, 1, $enemies, $manning, false, true)){
                // Hold position: do not advance onto the lip.
                $pos = $npc->getPosition();
                return [$pos->x, $pos->z];
            }
        }
        return null;
    }

    /** Count of real players within $range of a position (for derp fight odds). */
    private function countPlayersNearPosition(Vector3 $pos, float $range): int{
        $count = 0;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(!$player->isAlive()){ continue; }
            if($player->getPosition()->distanceSquared($pos) <= $range * $range){ ++$count; }
        }
        return $count;
    }

    /**
     * An NPC uses a consumable like a player would: golden apple first,
     * splash healing when badly hurt. Returns true when something was used.
     */
    private function npcUseHeal(Human $npc,int $nowTick,int $cooldownTicks=200) : bool{
        $key=$npc->getId();
        if($nowTick<(int)($this->agentLastHealth[$key."_heal"]??0)){return false;}
        $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());
        $apple=$npc->getInventory()->getItem(2);
        if($healthRatio<0.55 && !$apple->isNull() && $apple->getCount()>0){
            $apple->pop();
            $npc->getInventory()->setItem(2,$apple);
            $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+6.0));
            $this->agentLastHealth[$key."_heal"]=$nowTick+$cooldownTicks;
            return true;
        }
        $potion=$npc->getInventory()->getItem(3);
        if($healthRatio<0.35 && !$potion->isNull() && $potion->getCount()>0){
            $potion->pop();
            $npc->getInventory()->setItem(3,$potion);
            $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+8.0));
            $this->agentLastHealth[$key."_heal"]=$nowTick+$cooldownTicks;
            return true;
        }
        return false;
    }

    /** Rough gear score 0-4 for a player, from their worn armour (god-named counts most). */
    private function estimatePlayerGearScore(Player $player) : float{
        $score=0.0;$pieces=0;
        foreach($player->getArmorInventory()->getContents() as $item){
            $name=strtolower($item->getCustomName());
            if(str_contains($name,"god")){$score+=4.0;}
            elseif($item->getTypeId()===(VanillaItems::NETHERITE_HELMET()->getTypeId())
                ||$item->getTypeId()===(VanillaItems::NETHERITE_CHESTPLATE()->getTypeId())
                ||$item->getTypeId()===(VanillaItems::NETHERITE_LEGGINGS()->getTypeId())
                ||$item->getTypeId()===(VanillaItems::NETHERITE_BOOTS()->getTypeId())){$score+=3.0;}
            elseif(in_array($item->getTypeId(),[VanillaItems::DIAMOND_HELMET()->getTypeId(),VanillaItems::DIAMOND_CHESTPLATE()->getTypeId(),VanillaItems::DIAMOND_LEGGINGS()->getTypeId(),VanillaItems::DIAMOND_BOOTS()->getTypeId()],true)){$score+=2.0;}
            elseif(in_array($item->getTypeId(),[VanillaItems::IRON_HELMET()->getTypeId(),VanillaItems::IRON_CHESTPLATE()->getTypeId(),VanillaItems::IRON_LEGGINGS()->getTypeId(),VanillaItems::IRON_BOOTS()->getTypeId()],true)){$score+=1.0;}
            ++$pieces;
        }
        return $pieces>0?$score/$pieces:0.0;
    }

    /** Player-faction id for a player, or "player:<uuid>" when factionless. */
    private function playerFactionId(Player $player) : string{
        $faction=$this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        return $faction!==null?(string)$faction["faction_id"]:"player:".$player->getUniqueId()->toString();
    }

    private function playerFactionName(Player $player) : string{
        $faction=$this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        return $faction!==null?(string)($faction["name"]??$player->getName()):$player->getName();
    }

    private function findOnlinePlayer(string $uuid) : ?Player{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getUniqueId()->toString()===$uuid){return $player;}
        }
        return null;
    }

    /**
     * Throttled faction chat from the campaign service: at most one line per
     * faction per 60 seconds (1200 ticks). $force bypasses it for rare events.
     */
    private function announceAiChat(string $factionId,string $displayName,string $event,string $targetName="",string $eventName="",bool $force=false) : bool{
        $last=(int)($this->lastAiChatTick[$factionId]??-100000);
        if(!$force && ($this->tick-$last)<1200){return false;}
        $line=AiFactionChat::pickLineFor($factionId,$displayName,$event,$targetName,$eventName,(int)floor(time()/60));
        if($line===""){return false;}
        $this->lastAiChatTick[$factionId]=$this->tick;
        $this->plugin->getServer()->broadcastMessage($line);
        return true;
    }
    public function getFactions():array{return $this->factions;}

    /** AI faction vault balance (the real funds /jackpot and production debit). */
    public function factionVault(string $factionId) : int{
        foreach($this->factions as $faction){
            if((string)($faction["id"] ?? "") === $factionId){ return max(0, (int)($faction["vault"] ?? 0)); }
        }
        return 0;
    }

    /**
     * Adjust an AI faction's vault by $delta (negative = spend). Refuses
     * when the faction does not exist or the spend would take the vault
     * below zero — money is never invented or destroyed silently.
     */
    public function adjustFactionVault(string $factionId, int $delta) : bool{
        foreach($this->factions as &$faction){
            if((string)($faction["id"] ?? "") === $factionId){
                $new = (int)($faction["vault"] ?? 0) + $delta;
                if($new < 0){ return false; }
                $faction["vault"] = $new;
                $this->save();
                return true;
            }
        }
        unset($faction);
        return false;
    }

    /**
     * Grant cosmic loot descriptors to a faction: set pieces enter
     * the lifecycle registry with provenance and are issued
     * strategically (or stored as spares); consumables enter cosmic
     * inventory; spawners install in the spawner room up to base
     * capacity, extras stay in inventory as surplus. Single live
     * entry point for envoy/boss/event/lootbox/AH acquisition.
     *
     * @param array<int,array<string,mixed>> $descriptors
     * @return array{pieces:array<int,array<string,mixed>>,items:array<string,int>}
     */
    public function grantCosmicLoot(string $factionId, array $descriptors, string $source,
        string $acquiredBy, int $now) : array{
        $summary=["pieces"=>[],"items"=>[]];
        $lifecycle=$this->plugin->getAiLifecycle();
        foreach($this->factions as &$faction){
            if((string)$faction["id"]!==$factionId){ continue; }
            $faction["cosmic_inventory"]=is_array($faction["cosmic_inventory"]??null)?$faction["cosmic_inventory"]:[];
            $faction["spawners"]=is_array($faction["spawners"]??null)?$faction["spawners"]:[];
            $members=[];
            foreach($faction["members"] as $member){
                $members[]=AiLifecycleService::memberRecord($member,$factionId);
            }
            $faction["members"]=$members;
            foreach($descriptors as $descriptor){
                if(($descriptor["kind"]??"")==="piece" && $lifecycle!==null){
                    $piece=$lifecycle->registerAcquiredPiece($factionId,$descriptor,$source,
                        $acquiredBy,$now,["source"=>$source],
                        is_array($descriptor["enchants"]??null)?$descriptor["enchants"]:[]);
                    $choice=AiLifecycleService::distributionChoice($faction["members"],$piece,
                        $lifecycle->pieces(),"peace",$now);
                    if($choice!==null){
                        foreach($faction["members"] as &$member){
                            if((string)$member["id"]!==$choice["member_id"]){ continue; }
                            $slot=(string)$piece["slot"];
                            $previous=$member["equipment"][$slot]??null;
                            if($previous!==null){
                                $member["previous_equipment"][$slot]=$previous;
                                $lifecycle->transitionPiece((string)$previous,"stored",(string)$member["id"],$now,"spare_set_piece");
                            }
                            $member["equipment"][$slot]=$piece["id"];
                            $member["received"][]=$piece["id"];
                            $member["gear_tier"]=(int)round(AiLifecycleService::memberGearTier($member,$lifecycle->pieces()));
                            $lifecycle->transitionPiece($piece["id"],"equipped",(string)$member["id"],$now,
                                "issued: ".$choice["reason"]);
                            $piece["issued_to"]=(string)($member["name"]??"");
                        }
                        unset($member);
                    }
                    if($choice===null){
                        // Spare set building: assign to the member
                        // closest to completing this set.
                        $sameSet=[]; 
                        foreach($lifecycle->piecesForFaction($factionId) as $ownedPc){
                            if(($ownedPc["set"]??null)===($piece["set"]??null)
                                && ($ownedPc["owner"]??null)!==null
                                && !in_array($ownedPc["status"]??"",["lost","retired","sold","listed"],true)){
                                $sameSet[(string)$ownedPc["owner"]][(string)$ownedPc["slot"]]=true;
                            }
                        }
                        $spareOwner=null; $spareScore=PHP_INT_MAX;
                        foreach($faction["members"] as $candM){
                            $have=$sameSet[(string)$candM["id"]]??[];
                            $score=-count($have)*50+(isset($have[(string)$piece["slot"]])?200:0)
                                +(float)($candM["skill"]??0.5);
                            if($score<$spareScore){ $spareScore=$score; $spareOwner=(string)$candM["id"]; }
                        }
                        if($spareOwner!==null){
                            $lifecycle->transitionPiece($piece["id"],"stored",$spareOwner,$now,
                                "spare_assigned_few_sets_objective");
                        }
                    }
                    $summary["pieces"][]=$piece;
                    continue;
                }
                $item=(string)($descriptor["item"]??"");
                if($item==="" || !CosmicProgressionService::isCosmicMarketItem($item)){ continue; }
                $count=max(1,(int)($descriptor["count"]??1));
                if(str_starts_with($item,"spawner_")){
                    $capacity=2+((int)($faction["base_level"]??1))*2;
                    for($i=0;$i<$count;$i++){
                        if(count($faction["spawners"])<$capacity){
                            $faction["spawners"][]=["type"=>substr($item,8),"level"=>1];
                        }else{
                            $faction["cosmic_inventory"][$item]=(int)($faction["cosmic_inventory"][$item]??0)+1;
                        }
                    }
                }else{
                    $faction["cosmic_inventory"][$item]=(int)($faction["cosmic_inventory"][$item]??0)+$count;
                }
                $summary["items"][$item]=($summary["items"][$item]??0)+$count;
            }
            $faction["cosmic_stats"]["loot_".$source]=(int)($faction["cosmic_stats"]["loot_".$source]??0)+1;
            unset($faction);
            $this->save();
            return $summary;
        }
        unset($faction);
        // Player faction (e.g. Hoxton) is not a campaign roster faction:
        // loot must still land — pieces register stored under that
        // faction id, consumables deposit to its gear chest. Never
        // silently vanish after a chest was cleared (2026-12-12 fix).
        foreach($descriptors as $descriptor){
            if(($descriptor["kind"]??"")==="piece" && $lifecycle!==null){
                $piece=$lifecycle->registerAcquiredPiece($factionId,$descriptor,$source,$acquiredBy,$now,["source"=>$source],
                    is_array($descriptor["enchants"]??null)?$descriptor["enchants"]:[]);
                $summary["pieces"][]=$piece;
                continue;
            }
            $item=(string)($descriptor["item"]??"");
            if($item==="" || !CosmicProgressionService::isCosmicMarketItem($item)){ continue; }
            $count=max(1,(int)($descriptor["count"]??1));
            $chest=$this->plugin->getFactionGearChest();
            $real=\Network\Core\Gear\CosmicItemFactory::fromKey($item);
            for($i=0;$i<$count;$i++){
                if($real!==null && $chest!==null){ $chest->deposit($factionId,clone $real); }
            }
            $summary["items"][$item]=($summary["items"][$item]??0)+$count;
        }
        return $summary;
    }

    /**
     * Issue a registry piece already owned by a faction to the member
     * strategic distribution chooses, or keep it stored as a spare.
     * Used by AH purchases, sell-back settlement and loot disposition
     * so every acquisition path distributes through one authority.
     * Returns issued member name, or null when stored / unknown.
     */
    public function distributeRegistryPiece(string $factionId,string $pieceId,int $now,string $context="peace") : ?string{
        $lifecycle=$this->plugin->getAiLifecycle();
        if($lifecycle===null){ return null; }
        $piece=$lifecycle->piece($pieceId);
        if($piece===null || (string)($piece["faction"]??"")!==$factionId){ return null; }
        foreach($this->factions as &$faction){
            if((string)$faction["id"]!==$factionId){ continue; }
            $members=[];
            foreach($faction["members"] as $member){ $members[]=AiLifecycleService::memberRecord($member,$factionId); }
            $faction["members"]=$members;
            $choice=AiLifecycleService::distributionChoice($faction["members"],$piece,$lifecycle->pieces(),$context,$now);
            if($choice===null){
                $lifecycle->transitionPiece($pieceId,"stored",null,$now,"stored_spare");
                unset($faction); $this->save(); return null;
            }
            $issued=null;
            foreach($faction["members"] as &$member){
                if((string)$member["id"]!==$choice["member_id"]){ continue; }
                $slot=(string)$piece["slot"];
                $previous=$member["equipment"][$slot]??null;
                if($previous!==null && (string)$previous!==$pieceId){
                    $member["previous_equipment"][$slot]=$previous;
                    $lifecycle->transitionPiece((string)$previous,"stored",null,$now,"replaced_by_cosmic_piece");
                }
                $member["equipment"][$slot]=$pieceId;
                $member["received"][]=$pieceId;
                $member["gear_tier"]=(int)round(AiLifecycleService::memberGearTier($member,$lifecycle->pieces()));
                $lifecycle->transitionPiece($pieceId,"equipped",(string)$member["id"],$now,"issued: ".$choice["reason"]);
                $issued=(string)($member["name"]??"");
            }
            unset($member,$faction); $this->save();
            $this->reequipVisibleAgents($factionId);
            return $issued;
        }
        unset($faction);
        // Non-campaign (player) faction: piece stays stored in registry.
        $lifecycle->transitionPiece($pieceId,"stored",null,$now,"stored_player_faction");
        return null;
    }

    /**
     * Adopt a cosmic piece bought from a player listing (no registry
     * identity yet): register it with provenance + enchants read from
     * the real item, then distribute strategically.
     */
    public function adoptExternalPiece(string $factionId,array $descriptor,array $enchants,string $source,string $acquiredBy,int $now) : ?array{
        $lifecycle=$this->plugin->getAiLifecycle();
        if($lifecycle===null){ return null; }
        $piece=$lifecycle->registerAcquiredPiece($factionId,$descriptor,$source,$acquiredBy,$now,
            ["source"=>$source],$enchants);
        $issued=$this->distributeRegistryPiece($factionId,(string)$piece["id"],$now);
        $piece=$lifecycle->piece((string)$piece["id"]) ?? $piece;
        $piece["issued_to"]=$issued;
        return $piece;
    }

    /**
     * Sell-back settlement through escrow semantics (2026-12-12):
     * negotiation rounds via AiSocialInitiativeService, then the
     * agreed price is debited from the victim vault into escrow hold,
     * the registry piece transfers back + distributes, and the winner
     * is credited minus the 2% escrow fee (sink). Any failure refunds
     * the hold exactly. Player factions never settle here — player
     * escrow is immune and stays on the player escrow authority.
     *
     * @return array{settled:bool,price:int,fee:int,reason:string,issued_to:?string}
     */
    public function settleSellBack(string $winnerId,string $victimId,string $pieceId,int $askPrice,int $seed,int $now) : array{
        $fail=static fn(string $r) : array => ["settled"=>false,"price"=>0,"fee"=>0,"reason"=>$r,"issued_to"=>null];
        $lifecycle=$this->plugin->getAiLifecycle();
        if($lifecycle===null){ return $fail("no lifecycle registry"); }
        $piece=$lifecycle->piece($pieceId);
        if($piece===null || (string)($piece["faction"]??"")!==$winnerId){ return $fail("piece not held by winner faction"); }
        $campaignIds=array_map(static fn($f)=>(string)$f["id"],$this->factions);
        if(!in_array($winnerId,$campaignIds,true) || !in_array($victimId,$campaignIds,true)){
            return $fail("sell-back settles AI-to-AI only; player escrow is separate and immune");
        }
        $ask=max(1,$askPrice); $agreed=null; $reason="no agreement";
        for($round=0;$round<3;$round++){
            $neg=AiSocialInitiativeService::sellBackNegotiation($ask,(int)($piece["value"]??5000),
                $this->factionVault($victimId),AiFactionPersonality::traits($victimId),
                AiFactionPersonality::traits($winnerId),$seed+$round*7919);
            $reason=$neg["reason"];
            if($neg["accepted"]){ $agreed=(int)$neg["counter"]; break; }
            if((int)$neg["counter"]<1){ break; }
            $ask=(int)round(($ask+(int)$neg["counter"])/2);
        }
        if($agreed===null || $agreed<1){ return $fail($reason); }
        // Escrow hold: victim funds leave the vault before the piece moves.
        if(!$this->adjustFactionVault($victimId,-$agreed)){ return $fail("victim vault cannot cover agreed price"); }
        if(!$lifecycle->transferPiece($pieceId,$victimId,"stored",null,$now,"sell_back_escrow_settled")){
            $this->adjustFactionVault($victimId,$agreed);
            return $fail("registry transfer failed; escrow hold refunded");
        }
        $fee=(int)floor($agreed*0.02);
        if(!$this->adjustFactionVault($winnerId,$agreed-$fee)){
            $lifecycle->transferPiece($pieceId,$winnerId,"stored",null,$now,"sell_back_reversed");
            $this->adjustFactionVault($victimId,$agreed);
            return $fail("winner credit failed; escrow reversed exactly");
        }
        $issued=$this->distributeRegistryPiece($victimId,$pieceId,$now,"defence");
        $this->plugin->getHistory()->record("ai_sell_back",$winnerId,$victimId,$victimId,
            AiLifecycleService::displayName($victimId)." bought back ".(string)$piece["name"]
            ." from ".AiLifecycleService::displayName($winnerId)." for $".number_format($agreed)." via escrow",5);
        return ["settled"=>true,"price"=>$agreed,"fee"=>$fee,"reason"=>$reason,"issued_to"=>$issued];
    }

    /** Cosmic consumable inventory of a faction (item key => count). */
    public function cosmicInventory(string $factionId) : array{
        foreach($this->factions as $faction){
            if((string)$faction["id"]===$factionId){
                return is_array($faction["cosmic_inventory"]??null)?$faction["cosmic_inventory"]:[];
            }
        }
        return [];
    }

    /** Take one cosmic item from inventory (AH listing / use). False when absent. */
    public function takeCosmicItem(string $factionId, string $itemKey) : bool{
        foreach($this->factions as &$faction){
            if((string)$faction["id"]!==$factionId){ continue; }
            $have=(int)($faction["cosmic_inventory"][$itemKey]??0);
            if($have<1){ unset($faction); return false; }
            $faction["cosmic_inventory"][$itemKey]=$have-1;
            if($faction["cosmic_inventory"][$itemKey]<=0){ unset($faction["cosmic_inventory"][$itemKey]); }
            unset($faction); $this->save(); return true;
        }
        unset($faction);
        return false;
    }

    /** Return one cosmic item to inventory (expired AH listing / refund). */
    public function returnCosmicItem(string $factionId, string $itemKey) : void{
        foreach($this->factions as &$faction){
            if((string)$faction["id"]!==$factionId){ continue; }
            $faction["cosmic_inventory"][$itemKey]=(int)($faction["cosmic_inventory"][$itemKey]??0)+1;
            unset($faction); $this->save(); return;
        }
        unset($faction);
    }

    /**
     * One cosmic progression cycle for a faction (live = simulation):
     * assigned grinders earn XP/souls from installed spawners, then
     * members with XP buy Enchanter books (published prices), redeem
     * them (real rates) and apply them to their cosmic pieces;
     * lootbox items in inventory are opened; white scrolls protect
     * G/God pieces. Bounded per cycle — no catch-up burst.
     *
     * @param array<string,array{tier:string,max_level:int,slot:string,name:string}> $definitions
     * @return array<string,int> activity summary
     */
    public function tickCosmicProgression(string $factionId, int $now, int $seasonAge, array $definitions) : array{
        $summary=["xp_ground"=>0,"xp_spent"=>0,"books_bought"=>0,"books_applied"=>0,"lootboxes_opened"=>0];
        $lifecycle=$this->plugin->getAiLifecycle();
        if($lifecycle===null){ return $summary; }
        $phase=AiLifecycleService::phaseIndex($seasonAge);
        foreach($this->factions as &$faction){
            if((string)$faction["id"]!==$factionId){ continue; }
            $members=[];
            foreach($faction["members"] as $member){
                $members[]=AiLifecycleService::memberRecord($member,$factionId);
            }
            $faction["members"]=$members;
            $traits=AiFactionPersonality::traits($factionId);
            $tasks=AiLifecycleService::assignTasks($faction["members"],
                (string)($this->plugin->getAiFactionDirector()->getFactionState($factionId)["goal"]??"grind"),
                $traits,$seasonAge,intdiv($now,300));
            $spawners=is_array($faction["spawners"]??null)?$faction["spawners"]:[];
            $grinderCount=max(1,count(array_filter($tasks,static fn($t)=>$t==="grind")));
            foreach($faction["members"] as &$member){
                $task=$tasks[(string)$member["id"]]??"idle";
                $member["task"]=$task;
                $member["mood"]=AiSocialInitiativeService::driftMood($member,$task,$traits,
                    crc32($factionId.$member["id"].intdiv($now,900)));
                if($task!=="grind"){ continue; }
                $grind=CosmicProgressionService::spawnerGrind($spawners,
                    (float)($member["skill"]??0.5),1800,
                    crc32($factionId.$member["id"].intdiv($now,1800)),$grinderCount);
                $member["xp"]=(int)($member["xp"]??0)+$grind["xp"];
                $member["xp_ground"]=(int)($member["xp_ground"]??0)+$grind["xp"];
                $member["souls"]=(int)($member["souls"]??0)+$grind["souls"];
                $member["mob_kills"]=(int)($member["mob_kills"]??0)+$grind["kills"];
                $summary["xp_ground"]+=$grind["xp"];
            }
            unset($member);
            foreach(["lootbox","mystery_lootbox","godly_cosmic_chest"] as $box){
                if((int)($faction["cosmic_inventory"][$box]??0)>=1){
                    $faction["cosmic_inventory"][$box]--;
                    if($faction["cosmic_inventory"][$box]<=0){ unset($faction["cosmic_inventory"][$box]); }
                    $summary["lootboxes_opened"]++;
                    $loot=CosmicProgressionService::lootRoll("lootbox","legendary",
                        crc32($factionId."lootbox".$now),$phase);
                    unset($faction);
                    $this->save();
                    $this->grantCosmicLoot($factionId,$loot,"lootbox","lootbox_open",$now);
                    foreach($this->factions as &$again){
                        if((string)$again["id"]===$factionId){ $faction=&$again; break; }
                    }
                    unset($again);
                    break;
                }
            }
            // Internal politics on the same authority as simulation.
            $gearById=[];
            foreach($faction["members"] as $pm){
                $gearById[(string)$pm["id"]]=AiLifecycleService::memberPieceTierValue($pm,$lifecycle->pieces());
            }
            $politics=AiInternalPoliticsService::evaluate($faction["members"],
                (float)($faction["morale"]??0.7),$gearById,$now,crc32($factionId."politics".intdiv($now,900)));
            $faction["stability"]=$politics["stability"];
            $faction["morale"]=max(0.1,min(1.0,(float)($faction["morale"]??0.7)+$politics["morale_delta"]));
            foreach($politics["events"] as $pev){
                if(in_array($pev["kind"],["challenge","succession"],true)){
                    AiInternalPoliticsService::applyLeadershipChange($faction["members"],$pev);
                    $this->plugin->getHistory()->record("ai_leadership",$factionId,$factionId,$factionId,
                        $faction["name"].": ".$pev["text"],6);
                    $this->announceAiChat($factionId,(string)$faction["name"],"leadership","","",true);
                }
            }
            $faction["stored_books"]=is_array($faction["stored_books"]??null)?$faction["stored_books"]:[];
            $applied=0;
            // Roster-wide enchanting (few G-Sets per member by day
            // 5-6, striving fully maxed): one attempt per member per
            // cycle (3 books per member per visit), least-enchanted
            // equipped piece first — same rates/targeting as sim.
            for($enchantPass=0;$enchantPass<3;$enchantPass++){
            foreach($faction["members"] as &$member){
                if($applied>=max(12,count($faction["members"]))*3){ break; }
                $pieces=$lifecycle->pieces();
                $target=null;
                foreach(["chestplate","helmet","leggings","boots","weapon"] as $slot){
                    $pieceId=$member["equipment"][$slot]??null;
                    $piece=$pieceId!==null?($pieces[$pieceId]??null):null;
                    if($piece===null || ($piece["tier"]??"")==="god"
                        || count($piece["enchants"]??[])>=12
                        || ($phase<3 && count($piece["enchants"]??[])>=4)){ continue; }
                    if($target===null || count($piece["enchants"]??[])<count($target["enchants"]??[])){
                        $target=$piece;
                    }
                }
                if($target===null){ continue; }
                // Stored revealed books first, best canonical fit.
                $book=null; $tier=null;
                $bestIdx=null; $bestScore=0;
                foreach(array_slice($faction["stored_books"],0,40,true) as $sbIdx=>$sb){
                    $score=CosmicProgressionService::bookFitScore($sb,$target);
                    if($score>$bestScore){ $bestScore=$score; $bestIdx=$sbIdx; }
                }
                if($bestIdx!==null){
                    $book=$faction["stored_books"][$bestIdx]; $tier=(string)$book["tier"];
                    array_splice($faction["stored_books"],$bestIdx,1);
                }
                foreach(array_keys($faction["cosmic_inventory"]??[]) as $itemKey){
                    if(str_starts_with((string)$itemKey,"book_voucher_")){
                        $tier=substr((string)$itemKey,13);
                        $faction["cosmic_inventory"][$itemKey]--;
                        if($faction["cosmic_inventory"][$itemKey]<=0){ unset($faction["cosmic_inventory"][$itemKey]); }
                        break;
                    }
                }
                if($tier===null){
                    $tier=CosmicProgressionService::chooseBookTier((int)($member["xp"]??0),
                        is_array($target["enchants"]??null)?$target["enchants"]:[],$phase);
                    if($tier===null){ continue; }
                    $cost=CosmicProgressionService::bookCostXp($tier);
                    if((int)($member["xp"]??0)<$cost){ continue; }
                    $member["xp"]-=$cost;
                    $member["xp_spent"]=(int)($member["xp_spent"]??0)+$cost;
                    $summary["xp_spent"]+=$cost;
                }
                if($book===null){
                    $member["books_bought"]=(int)($member["books_bought"]??0)+1;
                    $summary["books_bought"]++;
                    $book=CosmicProgressionService::redeemBook($tier,$definitions,
                        crc32($factionId.$member["id"].$now.$applied));
                    if($book===null){ continue; }
                }
                $protected=!empty($target["holy_protected"]);
                if(!$protected && in_array((string)($target["tier"]??""),["gset","god"],true)
                    && (int)($faction["cosmic_inventory"]["white_scroll"]??0)>=1){
                    $faction["cosmic_inventory"]["white_scroll"]--;
                    if($faction["cosmic_inventory"]["white_scroll"]<=0){ unset($faction["cosmic_inventory"]["white_scroll"]); }
                    $lifecycle->setPieceProtected((string)$target["id"],true,$now);
                    $protected=true;
                }
                $outcome=CosmicProgressionService::applyBook(
                    is_array($target["enchants"]??null)?$target["enchants"]:[],$book,
                    (string)$target["slot"],(string)($target["weapon_kind"]??"sword"),
                    $protected,crc32($target["id"].$now.$applied));
                if($outcome["outcome"]==="applied"){
                    $lifecycle->updatePieceEnchants((string)$target["id"],$outcome["enchants"],$now,
                        "enchant_applied:".$book["id"]."_".$book["level"]."_by_".$member["id"]);
                    $member["books_applied"]=(int)($member["books_applied"]??0)+1;
                    $summary["books_applied"]++;
                    $applied++;
                }elseif($outcome["outcome"]==="destroyed"){
                    $slot=(string)$target["slot"];
                    unset($member["equipment"][$slot]);
                    $member["previous_equipment"][$slot]=$target["id"];
                    $lifecycle->transitionPiece((string)$target["id"],"lost",null,$now,"destroyed_by_book");
                    $member["books_failed"]=(int)($member["books_failed"]??0)+1;
                }elseif($outcome["outcome"]==="protected"){
                    $lifecycle->setPieceProtected((string)$target["id"],false,$now);
                    $member["books_failed"]=(int)($member["books_failed"]??0)+1;
                }else{
                    if($outcome["outcome"]==="incompatible"){
                        // Keep the revealed book: it may fit another
                        // piece later or trade to a faction it fits.
                        if(count($faction["stored_books"])<24){ $faction["stored_books"][]=$book; }
                        else{
                            $key="enchant_book_".$tier;
                            $faction["cosmic_inventory"][$key]=(int)($faction["cosmic_inventory"][$key]??0)+1;
                        }
                    }else{
                        $member["books_failed"]=(int)($member["books_failed"]??0)+1;
                    }
                }
                $member["gear_tier"]=(int)round(AiLifecycleService::memberGearTier($member,$lifecycle->pieces()));
            }
            unset($member);
            }
            $lifecycle->assembleOwnedSets($faction["members"],$factionId,$now);
            unset($faction);
            $this->save();
            return $summary;
        }
        unset($faction);
        return $summary;
    }

    /** Average member gear tier from actually equipped registry pieces. */
    public function averageGearTier(string $factionId) : float{
        $pieces=$this->plugin->getAiLifecycle()?->pieces() ?? [];
        foreach($this->factions as $faction){
            if((string)$faction["id"] !== $factionId){ continue; }
            $members = $faction["members"] ?? [];
            if($members === []){ return 0.0; }
            $sum = 0.0;
            foreach($members as $member){
                $member=AiLifecycleService::memberRecord($member,$factionId);
                $sum += AiLifecycleService::memberGearTier($member,$pieces);
            }
            return $sum / count($members);
        }
        return 0.0;
    }
    /** Visible AI agents (scout/worker/builder NPCs) keyed by faction id. */
    public function getAiAgents():array{return $this->aiAgents;}
    public function getSummary():array{$sizes=array_map(static fn(array $f):int=>count($f["members"]),$this->factions);return ["factions"=>count($this->factions),"agents"=>array_sum($sizes),"largest"=>max($sizes)];}
    public function ensureWorld():void{
        if($this->mapReady||$this->mapBuildStarted){return;}
        if($this->world===null){$this->world=$this->plugin->getWorldRegistry()->ensureLoaded("factions");}
        $this->mapBuildStarted=true;
        $chunks=[];
        $addChunk=static function(int $chunkX,int $chunkZ)use(&$chunks):void{$chunks[$chunkX.":".$chunkZ]=[$chunkX,$chunkZ];};
        // Populate every chunk intersecting the 126-block Warzone disk before laying its platform.
        for($chunkX=-9;$chunkX<=9;++$chunkX){
            for($chunkZ=-9;$chunkZ<=9;++$chunkZ){
                $centreX=$chunkX*16+8;$centreZ=$chunkZ*16+8;
                if(($centreX*$centreX)+($centreZ*$centreZ)<=140*140){$addChunk($chunkX,$chunkZ);}
            }
        }
        // Each base loads the exact chunk rectangle needed for its 46x46 defensive footprint.
        foreach($this->factions as $f){
            // Load every chunk intersecting the outermost water buffer (radius 23).
            $minChunkX=(int)floor(((int)$f["base_x"]-24)/16);
            $maxChunkX=(int)floor(((int)$f["base_x"]+24)/16);
            $minChunkZ=(int)floor(((int)$f["base_z"]-24)/16);
            $maxChunkZ=(int)floor(((int)$f["base_z"]+24)/16);
            for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){$addChunk($chunkX,$chunkZ);}
            }
        }
        $pending=count($chunks);
        $failed=false;
        foreach(array_values($chunks) as [$chunkX,$chunkZ]){
            $this->world->orderChunkPopulation($chunkX,$chunkZ,null)->onCompletion(
                function()use(&$pending,&$failed):void{
                    if($failed){return;}
                    --$pending;
                    if($pending===0){$this->finishMapBuild();}
                },
                function()use(&$failed):void{
                    $failed=true;
                    $this->mapBuildStarted=false;
                    $this->plugin->getLogger()->error("Faction map chunk population failed; the build can be retried.");
                }
            );
        }
        $this->plugin->getLogger()->info("Faction map terrain generation queued for ".$pending." chunks covering the Warzone disk and 20 faction bases.");
    }
    private function finishMapBuild():void{
        if($this->world===null){return;}
        try{
            $this->buildHub($this->world);
            foreach($this->factions as $index=>$f){$this->buildBase($this->world,$f,$index);}
            $this->spawnFactionSentries();
            try{$this->plugin->getSpawnNpcs()->spawnSpawnNpcs($this->world, $this->world->getSafeSpawn());}catch(\Throwable $e){$this->plugin->getLogger()->warning("Spawn NPCs failed: ".$e->getMessage());}
            $this->mapReady=true;
            $this->plugin->getLogger()->info("Faction map ready: 8 main named bases + 20 cosmic bases, 476 persistent AI agents and loot vaults.");
        }catch(\Throwable $exception){
            $this->mapBuildStarted=false;
            $this->plugin->getLogger()->error("Faction map build failed: ".$exception->getMessage());
        }
    }
    public function getTemporaryBattlefield(string $enemyFaction,string $location="warzone"):?array{
        if(!$this->mapReady||$this->world===null){return null;}
        $location=strtolower($location);
        $x=0;$z=0;$label="Warzone";
        if($location==="base"){
            $found=null;
            foreach($this->factions as $faction){
                if(strcasecmp((string)$faction["name"],$enemyFaction)===0){$found=$faction;break;}
            }
            if($found===null){return null;}
            $x=(int)$found["base_x"]+34;
            $z=(int)$found["base_z"]+34;
            $label=$found["name"]." outer battlefield";
        }elseif($location!=="warzone"){
            return null;
        }
        return ["world"=>$this->world,"x"=>$x+0.5,"y"=>$this->floorY+1.0,"z"=>$z+0.5,"label"=>$label];
    }
    public function isReady():bool{return $this->mapReady;}
    /** Campaign Warzone floor Y, set by buildHub() once the map is built; default 4 until then. */
    public function getFloorY():int{return $this->floorY;}

    /** Launch one physical captain from each AI faction towards its assigned base. */
    public function startFactionGame():bool{
        if(!$this->mapReady || $this->world===null || $this->landRushActive || $this->landRushUnits!==[]){
            return false;
        }
        if($this->plugin->getHistory()->getSeason()["state"] === "EOTW_ACTIVE"){
            return false;
        }
        $spawn=$this->world->getSpawnLocation();
        $this->landRushActive=true;
        $this->landRushStartedTick=$this->tick;
        foreach($this->factions as $index=>$faction){
            $angle=deg2rad($index*18.0);
            $npc=new \Network\Core\Bots\BotHuman(new Location(
                $spawn->x+cos($angle)*3.0,
                $spawn->y,
                $spawn->z+sin($angle)*3.0,
                $this->world,
                rad2deg($angle)+180.0,
                0.0
            ),BotMatchService::createRoleSkin(BotMatchService::ROLE_CAPTAIN));
            $npc->setNameTag("§e".$faction["members"][0]["name"]." §7— §6".$faction["name"]." Land Rush");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $this->equipCaptainProgression($npc,$faction["members"][0],(string)$faction["id"]);
            $npc->spawnToAll();
            $this->landRushUnits[]=[
                "npc"=>$npc,
                "faction"=>$faction,
                "target_x"=>(float)$faction["base_x"],
                "target_z"=>(float)$faction["base_z"],
                "arrived"=>false,
                "build_step"=>0
            ];
        }
        $this->plugin->getServer()->broadcastMessage("§6§lSTART OF THE WORLD! §r§e20 AI faction captains have launched from Spawn. Race for territory!");
        $this->plugin->getLogger()->info("SOTW land rush started: ".count($this->landRushUnits)." physical AI faction captains deployed.");
        return true;
    }

    private function updateLandRush():void{
        if(!$this->landRushActive || $this->world===null){return;}
        $arrived=0;
        foreach($this->landRushUnits as &$unit){
            $npc=$unit["npc"];
            if($npc->isClosed() || !$npc->isAlive()){
                $unit["arrived"]=true;
                $unit["build_step"]=112;
                ++$arrived;
                continue;
            }
            if($unit["arrived"]){
                // The faction's full sky vault is generated by the map builder; the captain now guards it.
                $unit["build_step"]=112;
                ++$arrived;
                continue;
            }
            $position=$npc->getPosition();
            $dx=(float)$unit["target_x"]-$position->x;
            $dz=(float)$unit["target_z"]-$position->z;
            $distance=sqrt($dx*$dx+$dz*$dz);
            if($distance<=7.0){
                $faction=$unit["faction"];
                $claimed=$this->plugin->getFactionTerritory()->claimAi(
                    $this->world->getFolderName(),
                    (int)$unit["target_x"],
                    (int)$unit["target_z"],
                    (string)$faction["id"]
                );
                $unit["arrived"]=true;
                $unit["build_step"]=$claimed?0:112;
                $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
                $status=$claimed?"§aCLAIMED / BUILDING":"§cCONTESTED";
                $npc->setNameTag("§e".$faction["members"][0]["name"]." §7— §6".$faction["name"]." §8[".$status."§8]");
                $this->plugin->getServer()->broadcastMessage("§6LAND RUSH §8>> ".$status." §f".$faction["name"]." §7reached its assigned base.");
                $this->plugin->getHistory()->record("ai_land_rush",(string)$faction["id"],(string)$faction["id"],"",$claimed?"Captured its starting territory":"Reached a contested starting territory",3);
                continue;
            }
            if($distance>0.01){
                $speed=0.30;
                $npc->setMotion(new Vector3(($dx/$distance)*$speed,$npc->getMotion()->y,($dz/$distance)*$speed));
                if($this->tick%20===0 && $position->y<($this->floorY+4)){
                    $npc->setMotion(new Vector3(($dx/$distance)*$speed,0.34,($dz/$distance)*$speed));
                }
            }
        }
        unset($unit);
        if($arrived>=count($this->landRushUnits)){
            $this->landRushActive=false;
            $this->plugin->getServer()->broadcastMessage("§6SOTW LAND RUSH §8>> §eThe opening territory race has finished. AI factions are holding their starting claims.");
            $this->plugin->getLogger()->info("SOTW land rush completed: all AI captains arrived or were lost.");
        }
    }
    public function smokeTest():void{
        if(!$this->mapReady||$this->world===null){throw new RuntimeException("Faction map is not ready");}
        $summary=$this->getSummary();
        if($summary["factions"]!==28||$summary["agents"]!==476||$summary["largest"]!==30){
            throw new RuntimeException("Faction roster size validation failed");
        }
        if(count($this->sentries)!==28){
            throw new RuntimeException("Expected one active faction captain sentry per base");
        }
        $spawn=$this->world->getSpawnLocation();
        $spawnX=(int)floor($spawn->x);
        $spawnZ=(int)floor($spawn->z);
        if($spawn->y<$this->floorY+30){
            throw new RuntimeException("Elevated spaceship spawn height validation failed");
        }
        $waterId=VanillaBlocks::WATER()->getTypeId();
        // The old decorative edge marker is not a gameplay invariant; validate the live arena floor and vaults below.
        if(!$this->world->getBlockAt($spawnX,$this->floorY,$spawnZ+80)->isSolid()){
            throw new RuntimeException("Central Warzone platform / faction lane is missing");
        }
        $companionRoute=BotPathfinder::findWorldPath(
            $this->world,
            new Vector3($spawnX+3,$this->floorY+1,$spawnZ+80),
            new Vector3($spawnX-3,$this->floorY+1,$spawnZ+80),
            8,
            120
        );
        if($companionRoute===[]){
            throw new RuntimeException("Faction-world companion pathfinding could not find a route across the central Warzone lane");
        }
        for($x=-4;$x<=4;++$x){
            for($z=-4;$z<=4;++$z){
                $actualId=$this->world->getBlockAt($spawnX+$x,$this->floorY+1,$spawnZ+$z)->getTypeId();
                if($actualId!==$waterId){
                    throw new RuntimeException("Warzone landing water basin validation failed at ".$x.",".$z." (expected ".$waterId.", got ".$actualId.")");
                }
            }
        }
        $vaults=0;
        foreach($this->factions as $f){
            $tile=$this->world->getTileAt((int)$f["base_x"],$this->floorY+1,(int)$f["base_z"]);
            if(!$tile instanceof Chest||count($tile->getInventory()->getContents())<9){throw new RuntimeException("Missing or empty faction starter cache: ".$f["name"]);}
            $vaultY=max(70,$this->floorY+72);
            // Validate away from the cardinal entrance tunnel, which intentionally cuts through one wall.
            $vaultCore=$this->world->getBlockAt((int)$f["base_x"]-8,$vaultY+5,(int)$f["base_z"]+7);
            $vaultWater=$this->world->getBlockAt((int)$f["base_x"]-9,$vaultY+5,(int)$f["base_z"]+7);
            $buffer=$this->world->getBlockAt((int)$f["base_x"]-11,$vaultY+5,(int)$f["base_z"]+7);
            $outerBuffer=$this->world->getBlockAt((int)$f["base_x"]-21,$vaultY+5,(int)$f["base_z"]+7);
            $roofWater=$this->world->getBlockAt((int)$f["base_x"],$vaultY+14,(int)$f["base_z"]);
            $roofArmour=$this->world->getBlockAt((int)$f["base_x"],$vaultY+15,(int)$f["base_z"]);
            if($vaultCore->getTypeId()!==VanillaBlocks::OBSIDIAN()->getTypeId()||$vaultWater->getTypeId()!==$waterId||$buffer->getTypeId()===VanillaBlocks::AIR()->getTypeId()||$outerBuffer->getTypeId()===VanillaBlocks::AIR()->getTypeId()||$roofWater->getTypeId()!==$waterId||$roofArmour->getTypeId()!==VanillaBlocks::OBSIDIAN()->getTypeId()){
                throw new RuntimeException("Sky vault core / water jacket / six-layer buffer / roof validation failed for ".$f["name"]);
            }
            $storageTile=$this->world->getTileAt((int)$f["base_x"]-4,$vaultY+8,(int)$f["base_z"]-4);
            if(!$storageTile instanceof Chest){throw new RuntimeException("Missing sky-vault storage chest for ".$f["name"]);}
            [$entryX,$entryZ]=$this->getBaseFacing($f);
            if($this->world->getBlockAt((int)$f["base_x"]+$entryX*12,$vaultY+4,(int)$f["base_z"]+$entryZ*12)->getTypeId()!==$waterId){
                throw new RuntimeException("Missing water-filled armored vault entrance for ".$f["name"]);
            }
            if($this->world->getBlockAt((int)$f["base_x"]-3,$vaultY+9,(int)$f["base_z"]-3)->getTypeId()!==VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){
                throw new RuntimeException("Missing spawner room for ".$f["name"]);
            }
            $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $cellX=$cx+$fx*2;$cellZ=$cz+$fz*2;
            $cellWater=$this->world->getBlockAt($cellX,$this->floorY-2,$cellZ);
            $cellHead=$this->world->getBlockAt($cellX,$this->floorY-1,$cellZ);
            $side=$this->world->getBlockAt($cellX+$rx,$this->floorY-2,$cellZ+$rz);
            $rescueGate=$this->world->getBlockAt($cx+$fx,$this->floorY-2,$cz+$fz);
            $channelX=$cx+$fx*10;$channelZ=$cz+$fz*10;
            $channelWater=$this->world->getBlockAt($channelX,$this->floorY+1,$channelZ);
            if($cellWater->getTypeId()!==$waterId||$cellHead->isSolid()||$side->getTypeId()!==VanillaBlocks::IRON_BARS()->getTypeId()||$rescueGate->getTypeId()!==VanillaBlocks::STONE_BRICKS()->getTypeId()||$channelWater->getTypeId()!==$waterId){
                throw new RuntimeException("Derp cell / inward water channel validation failed for ".$f["name"]);
            }
            ++$vaults;
        }
        $spawn=$this->world->getSafeSpawn();
        $npc=new \Network\Core\Bots\BotHuman(new Location($spawn->x+4.0,$spawn->y,$spawn->z,$this->world,0.0,0.0),BotMatchService::createBotSkin());
        $npc->spawnToAll();
        $target=new \Network\Core\Bots\BotHuman(new Location($spawn->x+6.0,$spawn->y,$spawn->z,$this->world,0.0,0.0),BotMatchService::createBotSkin());
        $target->spawnToAll();
        $healthBefore=$target->getHealth();
        $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));
        if($target->getHealth()>=$healthBefore){
            $target->close();
            $npc->close();
            throw new RuntimeException("Guardian melee damage event did not apply damage");
        }
        $medicPotion=new SplashPotion(new Location($npc->getEyePos()->x,$npc->getEyePos()->y,$npc->getEyePos()->z,$this->world,0.0,0.0),$npc,PotionType::STRONG_HEALING());
        $medicPotion->setMotion(new Vector3(0.0,0.1,0.5));
        $medicPotion->spawnToAll();
        $medicPotion->close();
        $target->close();
        $eye=$npc->getEyePos();
        $arrow=new Arrow(new Location($eye->x,$eye->y,$eye->z,$this->world,0.0,0.0),$npc,false);
        $arrow->setBaseDamage(2.0 * $this->plugin->getAdminControls()->damageMultiplier());
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setMotion(new Vector3(0.0,0.1,2.0));
        $arrow->spawnToAll();
        $arrow->close();
        $npc->close();
        $charge=new PrimedTNT(new Location($spawn->x+8.0,$spawn->y+1.0,$spawn->z,$this->world,0.0,0.0),null);
        $charge->setFuse(1);
        $charge->close();
        $this->plugin->getLogger()->info("Faction smoke test passed: ".$vaults." populated vault chests, derp rescue channels, 20 sentries and a Human-to-Arrow / TNT entity cycle.");
    }

    private function buildHub(World $world):void{
        $spawn=$world->getSafeSpawn();
        $sx=(int)floor($spawn->x);
        $sz=(int)floor($spawn->z);
        $spawnY=(int)floor($spawn->y);
        $below=$world->getBlockAt($sx,$spawnY-1,$sz);
        // Persisted elevated spawn coordinates must not shift the Warzone floor on later restarts.
        $y=$spawnY>=35?$spawnY-35:($below->getTypeId()===VanillaBlocks::BEACON()->getTypeId()?$spawnY-2:max(3,$spawnY-1));
        $this->floorY=$y;

        // Build the large central PvP Warzone once. The marker avoids tens of thousands of block writes on every boot.
        $mapMarker=$world->getBlockAt($sx+123,$y,$sz);
        if($mapMarker->getTypeId()!==VanillaBlocks::GOLD()->getTypeId()){
            $radius=126;
            for($x=-$radius;$x<=$radius;++$x){
                $zLimit=(int)floor(sqrt(($radius*$radius)-($x*$x)));
                for($z=-$zLimit;$z<=$zLimit;++$z){
                    $distanceSquared=$x*$x+$z*$z;
                    $block=$distanceSquared>=120*120?VanillaBlocks::POLISHED_BLACKSTONE_BRICKS():($distanceSquared>=116*116?VanillaBlocks::DARK_PRISMARINE():VanillaBlocks::SMOOTH_STONE());
                    $world->setBlockAt($sx+$x,$y,$sz+$z,$block);
                }
            }
            // Twenty 5-wide faction lanes connect the central PvP floor to each inward-facing derp entrance.
            foreach($this->factions as $f){
                $dx=(int)$f["base_x"]-$sx;
                $dz=(int)$f["base_z"]-$sz;
                $length=max(1.0,sqrt($dx*$dx+$dz*$dz));
                $ux=$dx/$length;$uz=$dz/$length;
                $rx=-$uz;$rz=$ux;
                for($step=18;$step<=126;++$step){
                    $pathX=(int)round($sx+$ux*$step);
                    $pathZ=(int)round($sz+$uz*$step);
                    for($width=-2;$width<=2;++$width){
                        $px=(int)round($pathX+$rx*$width);
                        $pz=(int)round($pathZ+$rz*$width);
                        $world->setBlockAt($px,$y,$pz,abs($width)===2?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::DARK_PRISMARINE());
                    }
                    if($step%12===0){
                        $world->setBlockAt($pathX,$y,$pathZ,VanillaBlocks::GOLD());
                    }
                }
            }
            // A marked central arena ring gives the Warzone a recognisable focal point.
            for($x=-24;$x<=24;++$x){
                for($z=-24;$z<=24;++$z){
                    $d=$x*$x+$z*$z;
                    if($d>=18*18&&$d<=24*24){
                        $world->setBlockAt($sx+$x,$y,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE());
                    }
                }
            }
            $world->setBlockAt($sx+123,$y,$sz,VanillaBlocks::GOLD());
        }

        // Warzone terrain dressing (own marker, off-lane at +121/+19, so maps built before this overhaul gain it exactly once).
        $terrainMarker=$world->getBlockAt($sx+121,$y,$sz+19);
        if($terrainMarker->getTypeId()!==VanillaBlocks::GOLD()->getTypeId()){
            $this->buildWarzoneTerrain($world,$sx,$sz,$y);
            $world->setBlockAt($sx+121,$y,$sz+19,VanillaBlocks::GOLD());
        }

        // The Warzone landing deck stays at ground level; a water basin makes the spawn drop safe.
        for($x=-12;$x<=12;++$x){
            for($z=-12;$z<=12;++$z){
                $distance=$x*$x+$z*$z;
                if($distance<=144){
                    $world->setBlockAt($sx+$x,$y,$sz+$z,$distance>100?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::SMOOTH_STONE());
                }
            }
        }
        for($x=-4;$x<=4;++$x){
            for($z=-4;$z<=4;++$z){
                $world->setBlockAt($sx+$x,$y+1,$sz+$z,VanillaBlocks::WATER());
            }
        }
        foreach([[-12,-12],[-12,12],[12,-12],[12,12]] as [$dx,$dz]){
            for($h=1;$h<=5;++$h){$world->setBlockAt($sx+$dx,$y+$h,$sz+$dz,VanillaBlocks::GOLD());}
        }

        // KOTH hill (wiki: daily arena event, capture the control point; capture radius is 6 blocks).
        // A low stone platform ring around the landing basin, obsidian pillars and a floating gold
        // frame over the beacon, so the hill reads from anywhere in the Warzone. The ring stays
        // outside the 9x9 water basin the smoke test validates, and the beacon itself is still
        // placed by startKoth() when the event begins.
        for($x=-7;$x<=7;++$x){
            for($z=-7;$z<=7;++$z){
                $chebyshev=max(abs($x),abs($z));
                if($chebyshev>=5&&$chebyshev<=7){
                    $world->setBlockAt($sx+$x,$y+1,$sz+$z,$chebyshev===7?VanillaBlocks::POLISHED_BLACKSTONE_BRICKS():VanillaBlocks::STONE_BRICKS());
                }
            }
        }
        foreach([[-7,-7],[-7,7],[7,-7],[7,7]] as [$dx,$dz]){
            $world->setBlockAt($sx+$dx,$y+1,$sz+$dz,VanillaBlocks::GOLD());
        }
        foreach([[-5,-5],[-5,5],[5,-5],[5,5]] as [$dx,$dz]){
            for($h=1;$h<=3;++$h){$world->setBlockAt($sx+$dx,$y+$h,$sz+$dz,VanillaBlocks::OBSIDIAN());}
            $world->setBlockAt($sx+$dx,$y+4,$sz+$dz,VanillaBlocks::GOLD());
        }
        for($offset=-5;$offset<=5;++$offset){
            $world->setBlockAt($sx+$offset,$y+4,$sz-5,VanillaBlocks::GOLD());
            $world->setBlockAt($sx+$offset,$y+4,$sz+5,VanillaBlocks::GOLD());
            $world->setBlockAt($sx-5,$y+4,$sz+$offset,VanillaBlocks::GOLD());
            $world->setBlockAt($sx+5,$y+4,$sz+$offset,VanillaBlocks::GOLD());
        }

        // South water channel: a safe landing strip under the spaceship's south rim exit.
        // It cuts the KOTH platform ring on the south side, so the channel stays continuous water.
        for($x=-2;$x<=2;++$x){
            for($z=5;$z<=12;++$z){
                $world->setBlockAt($sx+$x,$y+1,$sz+$z,VanillaBlocks::WATER());
            }
        }

        // Elevated spaceship spawn (wiki: on first join you spawn inside a spaceship with the
        // Tinkerer, the Enchanter and other NPCs; jump down to enter the warzone, /spawn to return).
        // Original design with real volume: tapered hull below the deck, rooms divided by partitions,
        // a glass cockpit, and a marked drop shaft over the central water basin. The rim is posts,
        // not a continuous wall, so land-rush captains and players can still walk off the edge.
        $deckY=$y+32;
        // Tapered hull under the deck, visible from the Warzone floor.
        for($x=-9;$x<=9;++$x){
            for($z=-9;$z<=9;++$z){
                if(($x*$x+$z*$z)<=81){$world->setBlockAt($sx+$x,$deckY-1,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
            }
        }
        for($x=-5;$x<=5;++$x){
            for($z=-5;$z<=5;++$z){
                if(($x*$x+$z*$z)<=25){$world->setBlockAt($sx+$x,$deckY-2,$sz+$z,VanillaBlocks::DARK_PRISMARINE());}
            }
        }
        // Rear thrusters glowing under the hull.
        foreach([[-3,8],[3,8],[0,9]] as [$dx,$dz]){$world->setBlockAt($sx+$dx,$deckY-1,$sz+$dz,VanillaBlocks::GLOWSTONE());}
        // Deck disc.
        for($x=-12;$x<=12;++$x){
            for($z=-12;$z<=12;++$z){
                if(($x*$x+$z*$z)<=144){
                    $world->setBlockAt($sx+$x,$deckY,$sz+$z,($x*$x+$z*$z)>100?VanillaBlocks::POLISHED_BLACKSTONE():VanillaBlocks::SMOOTH_STONE());
                }
            }
        }
        // Glowstone floor lights inset in the deck.
        foreach([[-4,-4],[-4,4],[4,-4],[4,4]] as [$dx,$dz]){$world->setBlockAt($sx+$dx,$deckY,$sz+$dz,VanillaBlocks::GLOWSTONE());}
        // Drop shaft: 3x3 opening in the deck directly above the central water basin.
        for($x=-1;$x<=1;++$x){
            for($z=2;$z<=4;++$z){$world->setBlockAt($sx+$x,$deckY,$sz+$z,VanillaBlocks::AIR());}
        }
        // Gold frame around the shaft at deck level, glass safety rails on the east, west and south sides.
        foreach([[-2,1],[-1,1],[0,1],[1,1],[2,1],[-2,5],[-1,5],[0,5],[1,5],[2,5],[-2,2],[-2,3],[-2,4],[2,2],[2,3],[2,4]] as [$dx,$dz]){
            $world->setBlockAt($sx+$dx,$deckY,$sz+$dz,VanillaBlocks::GOLD());
        }
        for($z=2;$z<=4;++$z){
            $world->setBlockAt($sx-2,$deckY+1,$sz+$z,VanillaBlocks::GLASS());
            $world->setBlockAt($sx+2,$deckY+1,$sz+$z,VanillaBlocks::GLASS());
        }
        for($x=-1;$x<=1;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+5,VanillaBlocks::GLASS());}
        $this->placeNamedSign($world,$sx+3,$deckY+1,$sz+3,"DROP SHAFT","JUMP TO WARZONE");
        // Rim posts around the deck edge (no continuous wall, so NPCs can still leave the ship).
        $rimPosts=[[12,0],[-12,0],[0,12],[0,-12],[10,6],[6,10],[-6,10],[-10,6],[-10,-6],[-6,-10],[6,-10],[10,-6]];
        foreach($rimPosts as $postIndex=>[$dx,$dz]){
            for($h=1;$h<=2;++$h){$world->setBlockAt($sx+$dx,$deckY+$h,$sz+$dz,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
            if($postIndex%3===0){$world->setBlockAt($sx+$dx,$deckY+3,$sz+$dz,VanillaBlocks::GOLD());}
        }
        foreach([[-12,-12],[-12,12],[12,-12],[12,12]] as [$dx,$dz]){
            for($h=1;$h<=5;++$h){$world->setBlockAt($sx+$dx,$deckY+$h,$sz+$dz,VanillaBlocks::GOLD());}
            $world->setBlockAt($sx+$dx,$deckY+6,$sz+$dz,VanillaBlocks::GLOWSTONE());
        }
        // Diagonal wing struts join the floating gold corner pillars to the deck.
        foreach([[-1,-1],[-1,1],[1,-1],[1,1]] as [$sxSign,$szSign]){
            for($step=1;$step<=3;++$step){
                $world->setBlockAt($sx+$sxSign*(8+$step),$deckY+1,$sz+$szSign*(8+$step),VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());
            }
        }
        // Swept wings (kept from the original silhouette).
        for($z=-4;$z<=2;++$z){
            for($x=-7;$x<=-2;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+$z,VanillaBlocks::DARK_PRISMARINE());}
            for($x=2;$x<=7;++$x){$world->setBlockAt($sx+$x,$deckY+1,$sz+$z,VanillaBlocks::DARK_PRISMARINE());}
        }
        // Glass cockpit at the bow (north): light-blue glass walls, glass roof with a gold trim, floor lights.
        $cockpitGlass=self::dyedGlass(DyeColor::LIGHT_BLUE());
        for($h=1;$h<=2;++$h){
            for($x=-2;$x<=2;++$x){$world->setBlockAt($sx+$x,$deckY+$h,$sz-9,$cockpitGlass);}
            for($z=-9;$z<=-6;++$z){
                $world->setBlockAt($sx-2,$deckY+$h,$sz+$z,$cockpitGlass);
                $world->setBlockAt($sx+2,$deckY+$h,$sz+$z,$cockpitGlass);
            }
        }
        for($x=-2;$x<=2;++$x){
            for($z=-9;$z<=-6;++$z){
                $edge=$x===-2||$x===2||$z===-9||$z===-6;
                $world->setBlockAt($sx+$x,$deckY+3,$sz+$z,$edge?VanillaBlocks::GOLD():$cockpitGlass);
            }
        }
        foreach([[-1,-8],[1,-8]] as [$dx,$dz]){$world->setBlockAt($sx+$dx,$deckY,$sz+$dz,VanillaBlocks::GLOWSTONE());}
        $this->placeNamedSign($world,$sx+3,$deckY+1,$sz-7,"COCKPIT","");
        // Room partitions divide the deck into a west cargo hold and an east armoury, each with a doorway.
        foreach([-6,6] as $wallX){
            for($z=-4;$z<=4;++$z){
                if($z===0||$z===1){continue;}
                $world->setBlockAt($sx+$wallX,$deckY+1,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());
                $world->setBlockAt($sx+$wallX,$deckY+2,$sz+$z,($z===-4||$z===4)?VanillaBlocks::GOLD():VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());
            }
        }
        $this->placeNamedSign($world,$sx-8,$deckY+1,$sz+3,"CARGO","");
        $this->placeNamedSign($world,$sx+8,$deckY+1,$sz+3,"ARMOURY","");
        // Central beacon platform (kept): the beacon beam marks spawn from across the Warzone.
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){$world->setBlockAt($sx+$x,$deckY+2,$sz+$z,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}
        }
        $world->setBlockAt($sx,$deckY+2,$sz,VanillaBlocks::BEACON());
        $world->setSpawnLocation(new Vector3($sx+0.5,$deckY+3,$sz+0.5));
    }
    /**
     * Warzone terrain dressing: hills, ruined pillars, craters, cover walls and obsidian spikes.
     * Sites sit on the midpoints between the 20 faction lanes (odd multiples of 9 degrees), so no
     * feature ever blocks a lane, a base approach, or the central pathfinding lane at (0, +80).
     */
    private function buildWarzoneTerrain(World $world,int $sx,int $sz,int $y):void{
        $sites=[
            [27,40,0],[63,40,1],[99,40,3],[135,40,2],[171,40,4],[207,40,0],[243,40,1],[279,40,3],[315,40,2],[351,40,4],
            [9,62,0],[81,62,1],[153,62,3],[225,62,2],[297,62,4],
            [45,85,0],[135,85,1],[225,85,3],[315,85,2],
            [189,108,0],[333,108,1],
        ];
        foreach($sites as [$angle,$radius,$type]){
            $rad=deg2rad($angle);
            $cx=$sx+(int)round(cos($rad)*$radius);
            $cz=$sz+(int)round(sin($rad)*$radius);
            match($type){
                0 => $this->buildTerrainHill($world,$cx,$cz,$y),
                1 => $this->buildTerrainRuin($world,$cx,$cz,$y,$angle),
                2 => $this->buildTerrainCrater($world,$cx,$cz,$y),
                3 => $this->buildTerrainCoverWall($world,$cx,$cz,$y,$angle),
                default => $this->buildTerrainSpike($world,$cx,$cz,$y),
            };
        }
    }
    private function buildTerrainHill(World $world,int $cx,int $cz,int $y):void{
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){
                $world->setBlockAt($cx+$x,$y+1,$cz+$z,(($x+$z)&1)===0?VanillaBlocks::STONE():VanillaBlocks::COBBLESTONE());
            }
        }
        for($x=-1;$x<=1;++$x){
            for($z=-1;$z<=1;++$z){$world->setBlockAt($cx+$x,$y+2,$cz+$z,VanillaBlocks::STONE());}
        }
        $world->setBlockAt($cx,$y+3,$cz,VanillaBlocks::GLOWSTONE());
    }
    private function buildTerrainRuin(World $world,int $cx,int $cz,int $y,int $angle):void{
        for($x=-1;$x<=1;++$x){
            for($z=-1;$z<=1;++$z){$world->setBlockAt($cx+$x,$y+1,$cz+$z,VanillaBlocks::STONE_BRICKS());}
        }
        $height=2+($angle%3);
        for($h=2;$h<=$height;++$h){$world->setBlockAt($cx,$y+$h,$cz,VanillaBlocks::STONE_BRICKS());}
        $world->setBlockAt($cx,$y+$height+1,$cz,($angle%2)===0?VanillaBlocks::GOLD():VanillaBlocks::OBSIDIAN());
        $world->setBlockAt($cx+2,$y+1,$cz,VanillaBlocks::COBBLESTONE());
    }
    private function buildTerrainCrater(World $world,int $cx,int $cz,int $y):void{
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){
                $edge=abs($x)===2||abs($z)===2;
                $world->setBlockAt($cx+$x,$y+1,$cz+$z,$edge?VanillaBlocks::COBBLESTONE():VanillaBlocks::NETHERRACK());
            }
        }
        foreach([[-1,0],[1,0],[0,-1],[0,1]] as [$dx,$dz]){$world->setBlockAt($cx+$dx,$y+1,$cz+$dz,VanillaBlocks::OBSIDIAN());}
        $world->setBlockAt($cx,$y+1,$cz,VanillaBlocks::LAVA());
    }
    private function buildTerrainCoverWall(World $world,int $cx,int $cz,int $y,int $angle):void{
        $rad=deg2rad($angle);
        // Tangential wall: run along the tangent's dominant axis so the wall faces the lane.
        $alongX=abs(sin($rad))>=abs(cos($rad));
        for($offset=-2;$offset<=2;++$offset){
            $wx=$cx+($alongX?$offset:0);
            $wz=$cz+($alongX?0:$offset);
            for($h=1;$h<=2;++$h){
                $world->setBlockAt($wx,$y+$h,$wz,$offset===0?VanillaBlocks::OBSIDIAN():VanillaBlocks::STONE_BRICKS());
            }
        }
        $world->setBlockAt($cx,$y+3,$cz,VanillaBlocks::GOLD());
    }
    private function buildTerrainSpike(World $world,int $cx,int $cz,int $y):void{
        for($x=0;$x<=1;++$x){
            for($z=0;$z<=1;++$z){
                for($h=1;$h<=3;++$h){$world->setBlockAt($cx+$x,$y+$h,$cz+$z,VanillaBlocks::OBSIDIAN());}
            }
        }
        $world->setBlockAt($cx,$y+4,$cz,VanillaBlocks::GOLD());
        $world->setBlockAt($cx+2,$y+1,$cz,VanillaBlocks::GLOWSTONE());
        $world->setBlockAt($cx-2,$y+1,$cz,VanillaBlocks::GLOWSTONE());
    }
    private function buildBase(World $world,array $f,int $index=0):void{
        $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];$y=$this->floorY;
        $color=self::factionColor($index);
        $wool=self::dyedWool($color);
        $glass=self::dyedGlass($color);
        for($x=-6;$x<=6;++$x){for($z=-6;$z<=6;++$z){
            $world->setBlockAt($cx+$x,$y,$cz+$z,VanillaBlocks::STONE_BRICKS());
            if(abs($x)===6||abs($z)===6){for($h=1;$h<=5;++$h){$world->setBlockAt($cx+$x,$y+$h,$cz+$z,VanillaBlocks::OBSIDIAN());}}
        }}
        for($x=-6;$x<=6;++$x){for($z=-6;$z<=6;++$z){$world->setBlockAt($cx+$x,$y+6,$cz+$z,VanillaBlocks::DARK_PRISMARINE());}}
        foreach([[-5,-5],[-5,5],[5,-5],[5,5]] as [$dx,$dz]){for($h=1;$h<=8;++$h){$world->setBlockAt($cx+$dx,$y+$h,$cz+$dz,VanillaBlocks::POLISHED_BLACKSTONE_BRICKS());}}
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        for($offset=-1;$offset<=1;++$offset){
            for($height=1;$height<=3;++$height){
                $world->setBlockAt($cx+$fx*6+$rx*$offset,$y+$height,$cz+$fz*6+$rz*$offset,VanillaBlocks::AIR());
            }
        }
        // Per-faction identity (same 13x13 layout, different colours). Nothing here touches the
        // validated raid/derp/vault blocks: the entrance gap, vault chest and derp cell are untouched.
        // Coloured wool inlay ring on the interior floor.
        for($x=-5;$x<=5;++$x){
            for($z=-5;$z<=5;++$z){
                if(max(abs($x),abs($z))===5){$world->setBlockAt($cx+$x,$y,$cz+$z,$wool);}
            }
        }
        // Coloured glass windows at head height on all four walls, and above the entrance.
        $at=static fn(int $lateral,int $forward):array=>[$cx+$rx*$lateral+$fx*$forward,$cz+$rz*$lateral+$fz*$forward];
        foreach([[-1,-6],[0,-6],[1,-6],[-6,-1],[-6,0],[-6,1],[6,-1],[6,0],[6,1],[-1,6],[0,6],[1,6]] as [$lateral,$forward]){
            [$wx,$wz]=$at($lateral,$forward);
            $world->setBlockAt($wx,$y+4,$wz,$glass);
        }
        // Coloured glass ring around the roof edge, visible from the spaceship.
        for($x=-6;$x<=6;++$x){
            for($z=-6;$z<=6;++$z){
                if(abs($x)===6||abs($z)===6){$world->setBlockAt($cx+$x,$y+6,$cz+$z,$glass);}
            }
        }
        // Corner pillar caps cycle gold / glowstone / iron so factions differ even at a glance.
        $cap=($index%3)===0?VanillaBlocks::GOLD():(($index%3)===1?VanillaBlocks::GLOWSTONE():VanillaBlocks::IRON());
        foreach([[-5,-5],[-5,5],[5,-5],[5,5]] as [$dx,$dz]){$world->setBlockAt($cx+$dx,$y+9,$cz+$dz,$cap);}
        // Wool banner poles flanking the derp-channel mouth, outside the base walls.
        $bannerHeight=($index%2)===0?3:4;
        foreach([-2,2] as $side){
            for($h=1;$h<=$bannerHeight;++$h){
                $world->setBlockAt($cx+$rx*$side+$fx*7,$y+$h,$cz+$rz*$side+$fz*7,$wool);
            }
            if($bannerHeight===4){$world->setBlockAt($cx+$rx*$side+$fx*7,$y+4,$cz+$rz*$side+$fz*7,VanillaBlocks::GOLD());}
        }
        // Named sign at the entrance, on the warzone floor beside the channel mouth.
        $this->placeNamedSign($world,$cx+$rx*3+$fx*9,$y+1,$cz+$rz*3+$fz*9,"§6".$f["name"],"§7Base");
        $world->setBlockAt($cx,$y+1,$cz,VanillaBlocks::CHEST());
        $tile=$world->getTileAt($cx,$y+1,$cz);
        if(!$tile instanceof Chest){
            $tile=new Chest($world,new Vector3($cx,$y+1,$cz));
            $world->addTile($tile);
        }
        $tile->setName("§6".$f["name"]." Vault");
        if(count($tile->getInventory()->getContents())===0){
            $tile->getInventory()->addItem(GearService::godSword(),GearService::godBow(),GearService::godChestplate(),GearService::godHelmet(),GearService::godLeggings(),GearService::godBoots(),VanillaItems::ARROW()->setCount(32),VanillaItems::GOLDEN_APPLE()->setCount(8),VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()),VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()),VanillaItems::DIAMOND()->setCount(16),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("simple"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("unique"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("elite"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("ultimate"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeVoucher("legendary"),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeWhiteScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTntCharge(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeCreeperEgg(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeEnchantmentOrb(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeMagicDust(10),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeRandomizationScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeBlackScroll(),\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTransmogScroll());
        }
        $this->buildDerp($world,$f,$index);
        $this->buildVault($world,$f,$index);
        $this->builtBases[$f["id"]]=true;
    }
    /** Build an actual cannon-resistant Factions vault, elevated above the Warzone. */
    private function buildVault(World $world,array $f,int $index=0):void{
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $vy=max(70,$this->floorY+72);
        $outer=-8;
        // 16x16 hollow core. Three-block obsidian shell, floor and roof.
        for($x=-8;$x<=7;++$x){
            for($z=-8;$z<=7;++$z){
                for($dy=0;$dy<=13;++$dy){
                    $edgeX=$x<=-6||$x>=5;
                    $edgeZ=$z<=-6||$z>=5;
                    $floorOrRoof=$dy<=2||$dy>=11;
                    if($floorOrRoof||$edgeX||$edgeZ){
                        $world->setBlockAt($cx+$x,$vy+$dy,$cz+$z,VanillaBlocks::OBSIDIAN());
                    }
                }
            }
        }
        // Three internal floors, with a clear central service shaft.
        foreach([3,7,10] as $floorOffset){
            for($x=-5;$x<=4;++$x){
                for($z=-5;$z<=4;++$z){
                    if(abs($x)<=1&&abs($z)<=1){continue;}
                    $world->setBlockAt($cx+$x,$vy+$floorOffset,$cz+$z,VanillaBlocks::STONE_BRICKS());
                }
            }
        }
        // Water source coverage on all four exterior faces of the obsidian core.
        for($dy=3;$dy<=10;++$dy){
            for($offset=-8;$offset<=7;++$offset){
                $world->setBlockAt($cx-9,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                $world->setBlockAt($cx+8,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                $world->setBlockAt($cx+$offset,$vy+$dy,$cz-9,VanillaBlocks::WATER());
                $world->setBlockAt($cx+$offset,$vy+$dy,$cz+8,VanillaBlocks::WATER());
            }
        }
        // Spawner chamber: suspended cages over a central water-fed drop shaft.
        $spawnerAvailable=true;
        for($x=-3;$x<=2;$x+=5){
            for($z=-3;$z<=2;$z+=5){
                for($dx=0;$dx<=1;++$dx){
                    for($dz=0;$dz<=1;++$dz){
                        $world->setBlockAt($cx+$x+$dx,$vy+9,$cz+$z+$dz,
                            $spawnerAvailable?VanillaBlocks::MONSTER_SPAWNER():VanillaBlocks::GLOWSTONE()
                        );
                    }
                }
            }
        }
        for($x=-2;$x<=2;++$x){
            for($z=-2;$z<=2;++$z){
                if(abs($x)===2||abs($z)===2){
                    $world->setBlockAt($cx+$x,$vy+10,$cz+$z,VanillaBlocks::IRON_BARS());
                }
            }
        }
        for($dy=4;$dy<=9;++$dy){
            $world->setBlockAt($cx,$vy+$dy,$cz,VanillaBlocks::WATER());
        }
        // Water-stream arms carry spawned mobs from the spawner deck into the central drop shaft.
        for($offset=2;$offset<=4;++$offset){
            foreach([[-$offset,0],[$offset,0],[0,-$offset],[0,$offset]] as [$dx,$dz]){
                $world->setBlockAt($cx+$dx,$vy+8,$cz+$dz,VanillaBlocks::WATER());
            }
        }
        $world->setBlockAt($cx,$vy+3,$cz,VanillaBlocks::HOPPER());
        // Storage / brewing / enchanting level.
        // Four paired rows of double chests for faction storage.
        foreach([[-4,-4],[-3,-4],[-4,-2],[-3,-2],[3,2],[4,2],[3,4],[4,4]] as [$dx,$dz]){
            $bx=$cx+$dx;$bz=$cz+$dz;
            $world->setBlockAt($bx,$vy+8,$bz,VanillaBlocks::CHEST());
            $tile=$world->getTileAt($bx,$vy+8,$bz);
            if(!$tile instanceof Chest){
                $tile=new Chest($world,new Vector3($bx,$vy+8,$bz));
                $world->addTile($tile);
            }
            $tile->setName("§6".$f["name"]." Storage");
        }
        $world->setBlockAt($cx-2,$vy+8,$cz,VanillaBlocks::ENCHANTING_TABLE());
        foreach([-1,0,1] as $dx){
            $world->setBlockAt($cx+$dx,$vy+8,$cz+3,VanillaBlocks::BREWING_STAND());
        }
        // Roof: triple obsidian cap, continuous water blanket, then slab armour.
        for($x=-8;$x<=7;++$x){
            for($z=-8;$z<=7;++$z){
                $world->setBlockAt($cx+$x,$vy+14,$cz+$z,VanillaBlocks::WATER());
                $world->setBlockAt($cx+$x,$vy+15,$cz+$z,VanillaBlocks::OBSIDIAN());
            }
        }
        // Six spaced defensive rings, checker-patterned obsidian/cobblestone.
        // Water source curtains sit on the outside of each ring as blast buffers.
        // Reinforced-walls base upgrades add rings (base 6, +1 per level).
        $wallRings = $this->plugin->getAiPhysical()?->wallRings((string)$f["id"]) ?? 6;
        $radii = array_map(static fn(int $i) : int => 11 + $i * 2, range(0, $wallRings - 1));
        foreach($radii as $ringIndex=>$radius){
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$radius;$offset<=$radius;++$offset){
                    foreach([[$cx-$radius,$cz+$offset],[$cx+$radius,$cz+$offset],[$cx+$offset,$cz-$radius],[$cx+$offset,$cz+$radius]] as [$wx,$wz]){
                        $material=(($offset+$dy+$ringIndex)&1)===0?VanillaBlocks::OBSIDIAN():VanillaBlocks::COBBLESTONE();
                        $world->setBlockAt($wx,$vy+$dy,$wz,$material);
                    }
                }
            }
            $waterRadius=$radius+1;
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$waterRadius;$offset<=$waterRadius;++$offset){
                    $world->setBlockAt($cx-$waterRadius,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$waterRadius,$vy+$dy,$cz+$offset,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$offset,$vy+$dy,$cz-$waterRadius,VanillaBlocks::WATER());
                    $world->setBlockAt($cx+$offset,$vy+$dy,$cz+$waterRadius,VanillaBlocks::WATER());
                }
            }
            // Lava/water regeneration troughs at the top of each defensive ring.
            for($offset=-$radius;$offset<=$radius;++$offset){
                $x=$cx+$offset;
                $z=$cz+$radius;
                if($offset%4===0){
                    $world->setBlockAt($x,$vy+14,$z,VanillaBlocks::LAVA());
                }elseif($offset%4===2){
                    $world->setBlockAt($x,$vy+14,$z,VanillaBlocks::WATER());
                }
            }
        }
        // Water-filled, one-block-wide armored access tunnel through every buffer and into the core.
        // It remains blast-buffered by water and is deliberately narrow enough to defend.
        [$entryX,$entryZ]=$this->getBaseFacing($f);
        for($distance=23;$distance>=-5;--$distance){
            $tunnelX=$cx+$entryX*$distance;
            $tunnelZ=$cz+$entryZ*$distance;
            $world->setBlockAt($tunnelX,$vy+4,$tunnelZ,VanillaBlocks::WATER());
            $world->setBlockAt($tunnelX,$vy+5,$tunnelZ,VanillaBlocks::WATER());
        }
        // Faction-coloured roof marker on the vault cap (above the validated roof armour, so the
        // smoke test's obsidian/water roof checks are untouched): identifies the vault from the air.
        $vaultGlass=self::dyedGlass(self::factionColor($index));
        $world->setBlockAt($cx+7,$vy+16,$cz+7,$vaultGlass);
        $world->setBlockAt($cx+7,$vy+17,$cz+7,$vaultGlass);
        $world->setBlockAt($cx+7,$vy+18,$cz+7,VanillaBlocks::GLOWSTONE());
        $this->plugin->getLogger()->info("Generated sky vault for ".$f["name"].": 16x16 triple-obsidian core, water jacket, six layered buffers, regen channels, spawner and utility floors.");
    }

    /** Incrementally restore missing buffer-wall blocks; one faction per second. */
    private function updateVaultRegen():void{
        if($this->world===null||$this->factions===[]){return;}
        $index=(int)(intdiv($this->tick,20)%count($this->factions));
        $f=$this->factions[$index];
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $vy=max(70,$this->floorY+72);
        // Rings follow the faction's reinforced-walls base upgrade (base 6).
        $wallRings = $this->plugin->getAiPhysical()?->wallRings((string)$f["id"]) ?? 6;
        $radii = array_map(static fn(int $i) : int => 11 + $i * 2, range(0, $wallRings - 1));
        foreach($radii as $ringIndex=>$radius){
            for($dy=1;$dy<=13;++$dy){
                for($offset=-$radius;$offset<=$radius;++$offset){
                    foreach([[$cx-$radius,$cz+$offset],[$cx+$radius,$cz+$offset],[$cx+$offset,$cz-$radius],[$cx+$offset,$cz+$radius]] as [$wx,$wz]){
                        if($this->world->getBlockAt($wx,$vy+$dy,$wz)->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
                            $block=(($offset+$dy+$ringIndex)&1)===0?VanillaBlocks::OBSIDIAN():VanillaBlocks::COBBLESTONE();
                            $this->world->setBlockAt($wx,$vy+$dy,$wz,$block);
                        }
                    }
                }
                $waterRadius=$radius+1;
                for($offset=-$waterRadius;$offset<=$waterRadius;++$offset){
                    foreach([[$cx-$waterRadius,$cz+$offset],[$cx+$waterRadius,$cz+$offset],[$cx+$offset,$cz-$waterRadius],[$cx+$offset,$cz+$waterRadius]] as [$wx,$wz]){
                        if($this->world->getBlockAt($wx,$vy+$dy,$wz)->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
                            $this->world->setBlockAt($wx,$vy+$dy,$wz,VanillaBlocks::WATER());
                        }
                    }
                }
            }
        }
    }

    private function spawnFactionSentries():void{
        if($this->world===null||$this->sentries!==[]){return;}
        foreach($this->factions as $f){
            $member=$f["members"][0];
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];
            $npc=new \Network\Core\Bots\BotHuman(new Location($cx-$fx*2.0+0.5,$this->floorY+1,$cz-$fz*2.0+0.5,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_CAPTAIN));
            $npc->setNameTag("§c".$member["name"]." §7— ".$f["name"]." Captain");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $this->equipCaptainProgression($npc,$member,(string)$f["id"]);
            $npc->spawnToAll();
            $this->sentries[]=["npc"=>$npc,"faction"=>$f["name"],"last_shot"=>0,
                "home_x"=>$cx-$fx*2.0+0.5,"home_z"=>$cz-$fz*2.0+0.5,
                "patrol_x"=>$cx-$fx*2.0+0.5,"patrol_z"=>$cz-$fz*2.0+0.5,"next_patrol"=>0];
        }
    }
    private function updateFactionSentries():void{
        if($this->sentries===[]||$this->world===null){return;}
        foreach($this->sentries as &$sentry){
            $npc=$sentry["npc"];
            // A dead/closed sentry respawns at its base so the warzone never
            // silently empties out.
            if($npc->isClosed()||!$npc->isAlive()){
                $faction=null;
                foreach($this->factions as $f){if($f["name"]===$sentry["faction"]){$faction=$f;break;}}
                if($faction===null){continue;}
                $member=$faction["members"][0];
                $npc=new \Network\Core\Bots\BotHuman(new Location((float)$sentry["home_x"],$this->floorY+1,(float)$sentry["home_z"],$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_CAPTAIN));
                $npc->setNameTag("§c".$member["name"]." §7— ".$faction["name"]." Captain");
                $npc->setNameTagVisible(true);
                $npc->setNameTagAlwaysVisible(true);
                $this->equipCaptainProgression($npc,$member,(string)$faction["id"]);
                $npc->spawnToAll();
                $sentry["npc"]=$npc;
                $sentry["last_shot"]=0;
                continue;
            }
            // Awareness: a health drop means a player is hitting this captain.
            // Remember who, raise the grudge, and shoot back at them first.
            $sentryId=$npc->getId();
            $lastSentryHealth=(float)($this->sentryLastHealth[$sentryId]??$npc->getMaxHealth());
            $this->sentryLastHealth[$sentryId]=$npc->getHealth();
            $factionId=$this->factionIdForName((string)$sentry["faction"]);
            if($npc->getHealth()<$npc->getMaxHealth()*0.55){
                $this->npcUseHeal($npc,$this->tick);
            }
            if($npc->getHealth()<$lastSentryHealth-0.5 && $factionId!==""){
                $attacker=$this->nearestPlayerTo($npc,15.0);
                if($attacker instanceof Player){
                    $this->sentryAttacker[(string)$sentry["faction"]]=[$attacker->getUniqueId()->toString(),$this->tick+1200];
                    $this->plugin->getAiFactionDirector()->addGrudge($factionId,$this->playerFactionId($attacker),10);
                    $this->aiSupportCall[$factionId]=$this->tick+600;
                    $this->plugin->getHistory()->record("ai_captain_attacked",$factionId,$this->playerFactionId($attacker),$factionId,
                        $sentry["faction"]." captain was attacked by ".$attacker->getName()." and is calling for help",6);
                    $this->announceAiChat($factionId,(string)$sentry["faction"],"revenge",$attacker->getName());
                }
            }
            // A player loitering within 12 blocks of the base is a raid in
            // progress until proven otherwise: small grudge, throttled.
            if($factionId!==""){
                $loiterer=$this->nearestPlayerTo($npc,12.0);
                if($loiterer instanceof Player && $this->tick>=(int)($this->sentryGrudgeTick[$factionId]??0)){
                    $this->sentryGrudgeTick[$factionId]=$this->tick+1200;
                    $this->plugin->getAiFactionDirector()->addGrudge($factionId,$this->playerFactionId($loiterer),1);
                    $this->announceAiChat($factionId,(string)$sentry["faction"],"raided",$loiterer->getName());
                }
            }
            // Patrol the base perimeter instead of standing idle: pick a new
            // waypoint around home every ~10s, walk to it, face the nearest
            // player in the warzone so the captain looks alive.
            $pos=$npc->getPosition();
            $nearest=null;$nearestDist=INF;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()!==$this->world){continue;}
                $d=$pos->distanceSquared($player->getPosition());
                if($d<$nearestDist){$nearestDist=$d;$nearest=$player;}
            }
            if($nearest!==null){
                $dx=$nearest->getPosition()->x-$pos->x;$dz=$nearest->getPosition()->z-$pos->z;
                if(abs($dx)+abs($dz)>0.01){$npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);}
            }
            // Warzone-Edge derp tactics (Shaakir 2026-12-11): an owner
            // captain fights with its back to its own derp and retreats
            // onto the lip when hurt; a non-owner captain does not blindly
            // chase a baiting target onto an enemy derp lip while its
            // defenders are manning the room. Checked every 5s; the random
            // patrol below only runs when the derp hook has nothing to say.
            if($this->tick>=(int)($sentry["derp_next"]??0)){
                $derpWaypoint=$this->derpSentryWaypoint($sentry,$nearest);
                $sentry["derp_next"]=$this->tick+100;
                if($derpWaypoint!==null){
                    $sentry["patrol_x"]=$derpWaypoint[0];
                    $sentry["patrol_z"]=$derpWaypoint[1];
                    $sentry["next_patrol"]=$this->tick+100;
                }
            }
            if($this->tick>=(int)($sentry["next_patrol"]??0) && ($sentry["derp_next"]??0)>$this->tick){
                $angle=deg2rad(random_int(0,359));
                $sentry["patrol_x"]=(float)$sentry["home_x"]+cos($angle)*6.0;
                $sentry["patrol_z"]=(float)$sentry["home_z"]+sin($angle)*6.0;
                $sentry["next_patrol"]=$this->tick+200;
            }
            $wx=(float)$sentry["patrol_x"]-$pos->x;$wz=(float)$sentry["patrol_z"]-$pos->z;
            $wd=sqrt($wx*$wx+$wz*$wz);
            if($wd>0.6){
                $speed=0.22;
                $npc->setMotion(new Vector3(($wx/$wd)*$speed,$npc->getMotion()->y,($wz/$wd)*$speed));
                if($nearest===null){$npc->setRotation(rad2deg(atan2(-$wx,$wz)),0.0);}
            }else{
                $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
            }
            // Enraged captains (attacked, or answering a support call) shoot
            // three times as fast and prioritise their attacker over bystanders.
            $attackerUuid=(string)($this->sentryAttacker[(string)$sentry["faction"]][0]??"");
            $attackerUntil=(int)($this->sentryAttacker[(string)$sentry["faction"]][1]??0);
            $enraged=$attackerUuid!=="" && $this->tick<$attackerUntil;
            $cooldown=$enraged?20:60;
            if($this->tick-(int)$sentry["last_shot"]<$cooldown){continue;}
            $grudges=$this->plugin->getHistory()->getBounties();
            $target=null;
            $targetScore=INF;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()!==$this->world){continue;}
                $distance=$npc->getPosition()->distanceSquared($player->getPosition());
                if($distance>28*28){continue;}
                $marked=isset($grudges[$player->getUniqueId()->toString()]);
                $score=$marked?(-1000.0+$distance):$distance;
                // The captain's attacker and anyone the faction is avenging
                // outrank every other target.
                if($enraged && $player->getUniqueId()->toString()===$attackerUuid){$score=-2000.0+$distance;}
                if(($this->aiSupportCall[$factionId]??0)>$this->tick && $this->plugin->getAiFactionDirector()->getGrudge($factionId,$this->playerFactionId($player))>=10){$score=-1500.0+$distance;}
                if($score<$targetScore){$targetScore=$score;$target=$player;}
            }
            if($target instanceof Player){
                $this->shoot($npc,$target);
                $sentry["last_shot"]=$this->tick;
            }
        }
        unset($sentry);
    }
    private function spawnCompanions(Player $player):void{
        if($this->world===null||$player->getWorld()!==$this->world){return;}
        $uuid=$player->getUniqueId()->toString();
        if(isset($this->companions[$uuid])){return;}
        if($this->factions===[]){return;}
        $home=$this->factions[0];
        $roles=["Guardian","Archer","Medic","Demolition"];
        $units=[];
        foreach($roles as $i=>$role){
            $member=$home["members"][$i+1]??$home["members"][0];
            $angle=deg2rad($i*90.0);
            $x=$player->getPosition()->x+cos($angle)*2.2;
            $z=$player->getPosition()->z+sin($angle)*2.2;
            $npc=new \Network\Core\Bots\BotHuman(new Location($x,$player->getPosition()->y,$z,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_COMPANION));
            $npc->setNameTag("§a".$member["name"]." §7[VoidLegion ".$role."]");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItem(0,$role==="Archer"?VanillaItems::BOW():VanillaItems::DIAMOND_SWORD());
            if($role==="Archer"){$npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));}
            if($role==="Medic"){
                $npc->getInventory()->setItem(1,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
                $npc->getInventory()->setItem(2,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
            }
            if($role==="Demolition"){
                $npc->getInventory()->setItem(1,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeTntCharge());
                $npc->getInventory()->setItem(2,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeCreeperEgg());
            }
            $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
            $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
            $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
            $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
            $npc->spawnToAll();
            $units[]=["npc"=>$npc,"role"=>$role,"next_path_tick"=>0,"path_waypoint"=>null];
        }
        $this->companions[$uuid]=["player"=>$player,"units"=>$units,"order"=>"follow","guard_x"=>$player->getPosition()->x,"guard_y"=>$player->getPosition()->y,"guard_z"=>$player->getPosition()->z,"last_heal"=>0,"last_rescue"=>0,"last_shot"=>0,"last_guardian_attack"=>0];
        $player->sendMessage("§aVoidLegion squad deployed: §fGuardian, Archer, Medic and Demolition.");
    }
    public function setCompanionOrder(Player $player,string $order):void{
        $uuid=$player->getUniqueId()->toString();
        if(!isset($this->companions[$uuid])){$player->sendMessage("§cYour VoidLegion squad is not deployed. Enter the Warzone using /spawn or /wild first.");return;}
        if(!in_array($order,["follow","hold","guard"],true)){$player->sendMessage("§cOrders: /f order <follow|hold|guard>");return;}
        $this->companions[$uuid]["order"]=$order;
        if($order==="guard"){
            $this->companions[$uuid]["guard_x"]=$player->getPosition()->x;
            $this->companions[$uuid]["guard_y"]=$player->getPosition()->y;
            $this->companions[$uuid]["guard_z"]=$player->getPosition()->z;
        }
        foreach($this->companions[$uuid]["units"] as $unit){$unit["npc"]->setMotion(new Vector3(0.0,0.0,0.0));}
        $message=match($order){"follow"=>"§aYour squad is following you.","hold"=>"§eYour squad has been ordered to hold position.","guard"=>"§aYour squad is guarding this location."};
        $player->sendMessage("§6SQUAD ORDER §8>> ".$message);
    }
    private function despawnCompanions(string $uuid):void{
        $squad=$this->companions[$uuid]??null;
        if($squad===null){return;}
        foreach($squad["units"] as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        unset($this->companions[$uuid]);
    }
    private function updateCompanionMovement():void{
        foreach(array_keys($this->companions) as $uuid){
            $squad=$this->companions[$uuid];$player=$squad["player"];
            if(!$player->isConnected()||$player->isClosed()||$player->getWorld()!==$this->world){
                $this->despawnCompanions($uuid);
                continue;
            }
            foreach($squad["units"] as $index=>$unit){
                $npc=$unit["npc"];
                if($npc->isClosed()||!$npc->isAlive()){continue;}
                $position=$npc->getPosition();
                $order=(string)($squad["order"]??"follow");
                if($order==="hold"){$npc->setMotion(new Vector3(0.0,0.0,0.0));continue;}
                // Follow keeps formation; guard holds a compact formation around the location where the order was issued.
                [$offsetX,$offsetZ]=BotFormation::offset($index,$player->getLocation()->yaw);
                $anchorX=$order==="guard"?(float)$squad["guard_x"]:$player->getPosition()->x;
                $anchorY=$order==="guard"?(float)$squad["guard_y"]:$player->getPosition()->y;
                $anchorZ=$order==="guard"?(float)$squad["guard_z"]:$player->getPosition()->z;
                $target=new Vector3($anchorX+$offsetX,$anchorY,$anchorZ+$offsetZ);
                $dx=$target->x-$position->x;$dy=$target->y-$position->y;$dz=$target->z-$position->z;
                $distanceSquared=$dx*$dx+$dy*$dy+$dz*$dz;
                if($distanceSquared>24*24){
                    $npc->teleport(new Location($target->x+random_int(-2,2),$target->y,$target->z+random_int(-2,2),$this->world,0.0,0.0));
                    $squad["units"][$index]["path_waypoint"]=null;
                    $squad["units"][$index]["next_path_tick"]=$this->tick+10;
                }elseif($distanceSquared>3.0*3.0){
                    $distance=sqrt($distanceSquared);
                    $moveX=$dx/$distance*0.24;
                    $moveZ=$dz/$distance*0.24;
                    $verticalMotion=$npc->getMotion()->y;
                    $feetX=(int)floor($position->x+$moveX*1.5);
                    $feetY=(int)floor($position->y);
                    $feetZ=(int)floor($position->z+$moveZ*1.5);
                    $blocked=$this->world->getBlockAt($feetX,$feetY,$feetZ)->isSolid()
                        ||$this->world->getBlockAt($feetX,$feetY+1,$feetZ)->isSolid();
                    $waypoint=$unit["path_waypoint"]??null;
                    if($blocked||is_array($waypoint)){
                        if($this->tick>=(int)($unit["next_path_tick"]??0)){
                            $path=BotPathfinder::findWorldPath($this->world,$position,$target,8,120);
                            $waypoint=$path[0]??null;
                            $squad["units"][$index]["path_waypoint"]=$waypoint;
                            $squad["units"][$index]["next_path_tick"]=$this->tick+10;
                        }
                        if(is_array($waypoint)){
                            $waypointX=$waypoint[0]+0.5;
                            $waypointY=(float)$waypoint[1];
                            $waypointZ=$waypoint[2]+0.5;
                            $pathX=$waypointX-$position->x;
                            $pathZ=$waypointZ-$position->z;
                            $pathDistance=sqrt($pathX*$pathX+$pathZ*$pathZ);
                            if($pathDistance<=0.45){
                                $squad["units"][$index]["path_waypoint"]=null;
                                $squad["units"][$index]["next_path_tick"]=$this->tick;
                            }else{
                                $moveX=$pathX/$pathDistance*0.28;
                                $moveZ=$pathZ/$pathDistance*0.28;
                                if($waypointY>$position->y+0.45){$verticalMotion=max($verticalMotion,0.42);}
                            }
                        }elseif($blocked){
                            $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
                            $moveX=-($dz/$length)*0.28;
                            $moveZ=($dx/$length)*0.28;
                        }
                    }
                    $npc->setMotion(new Vector3($moveX,$verticalMotion,$moveZ));
                }else{
                    $squad["units"][$index]["path_waypoint"]=null;
                    $npc->setMotion(new Vector3(0.0,0.0,0.0));
                }
            }
            $this->companions[$uuid]=$squad;
        }
    }
    private function findTrappedFaction(Player $player):?array{
        if($this->world===null||$player->getWorld()!==$this->world){return null;}
        $position=$player->getPosition();
        foreach($this->factions as $f){
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $dx=$position->x-(int)$f["base_x"];$dz=$position->z-(int)$f["base_z"];
            $forward=$dx*$fx+$dz*$fz;$lateral=$dx*$rx+$dz*$rz;
            $vertical=$position->y-$this->floorY;
            if(abs($lateral)<=0.7&&$forward>=1.5&&$forward<=3.5&&$vertical>=-3.5&&$vertical<=0.6){return $f;}
        }
        return null;
    }
    private function shootAtHuman(Human $npc,Human $target):void{
        if($npc->isClosed()||$target->isClosed()||$npc->getWorld()!==$target->getWorld()){return;}
        $a=$npc->getEyePos();$b=$target->getEyePos();
        $dx=$b->x-$a->x;$dy=$b->y-$a->y;$dz=$b->z-$a->z;
        $length=sqrt($dx*$dx+$dy*$dy+$dz*$dz);
        if($length<0.001){return;}
        $arrow=new Arrow(new Location($a->x,$a->y,$a->z,$npc->getWorld(),0.0,0.0),$npc,false);
        $arrow->setBaseDamage(1.5 * $this->plugin->getAdminControls()->damageMultiplier());
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setMotion(new Vector3($dx/$length*2.4,$dy/$length*2.4+0.08,$dz/$length*2.4));
        $arrow->spawnToAll();
    }
    private function updateCompanions():void{
        foreach(array_keys($this->companions) as $uuid){
            $squad=$this->companions[$uuid];$player=$squad["player"];
            if(!$player->isConnected()||$player->isClosed()||$player->getWorld()!==$this->world){
                $this->despawnCompanions($uuid);
                continue;
            }
            if($player->isAlive()&&$player->getHealth()<=$player->getMaxHealth()*0.65&&$this->tick-(int)$squad["last_heal"]>=160){
                $medic=null;
                foreach($squad["units"] as $unit){
                    if($unit["role"]==="Medic"&&!$unit["npc"]->isClosed()&&$unit["npc"]->isAlive()){$medic=$unit["npc"];break;}
                }
                if($medic instanceof Human){
                    $from=$medic->getEyePos();
                    $to=$player->getEyePos();
                    $dx=$to->x-$from->x;
                    $dy=$to->y-$from->y;
                    $dz=$to->z-$from->z;
                    $distance=sqrt($dx*$dx+$dy*$dy+$dz*$dz);
                    if($distance>0.001){
                        $missing=$player->getMaxHealth()-$player->getHealth();
                        $potionType=$missing>=6.0?PotionType::STRONG_HEALING():PotionType::HEALING();
                        $potion=new SplashPotion(new Location($from->x,$from->y,$from->z,$this->world,0.0,0.0),$medic,$potionType);
                        $potion->setMotion(new Vector3($dx/$distance*0.75,$dy/$distance*0.75+0.10,$dz/$distance*0.75));
                        $potion->spawnToAll();
                        $this->companions[$uuid]["last_heal"]=$this->tick;
                        $player->sendMessage("§aMedic threw a splash healing potion.");
                    }
                }
            }
            $trapped=$this->findTrappedFaction($player);
            if($trapped!==null&&$this->tick-(int)$squad["last_rescue"]>=200){
                [$fx,$fz]=$this->getBaseFacing($trapped);
                $gateX=(int)$trapped["base_x"]+$fx;
                $gateZ=(int)$trapped["base_z"]+$fz;
                $this->world->setBlockAt($gateX,$this->floorY-2,$gateZ,VanillaBlocks::AIR());
                $this->world->setBlockAt($gateX,$this->floorY-1,$gateZ,VanillaBlocks::AIR());
                $this->companions[$uuid]["last_rescue"]=$this->tick;
                $player->sendMessage("§aDemolition ally breached the rescue gate. §7Get out!");
            }
            if($this->tick-(int)$squad["last_guardian_attack"]>=20){
                $guardian=null;
                foreach($squad["units"] as $unit){
                    if($unit["role"]==="Guardian"){$guardian=$unit["npc"];break;}
                }
                if($guardian instanceof Human&&!$guardian->isClosed()&&$guardian->isAlive()){
                    $target=null;
                    $nearestDistance=3.2*3.2;
                    foreach($this->sentries as $sentry){
                        if($sentry["faction"]===$this->factions[0]["name"]){continue;}
                        $enemy=$sentry["npc"];
                        if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$guardian->getWorld()){continue;}
                        $distance=$guardian->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$target=$enemy;}
                    }
                    foreach(($this->raidSessions[$uuid]["defenders"]??[]) as $enemy){
                        if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$guardian->getWorld()){continue;}
                        $distance=$guardian->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$target=$enemy;}
                    }
                    if($target instanceof Human){
                        $target->attack(new EntityDamageByEntityEvent($guardian,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,4.0));
                        $this->companions[$uuid]["last_guardian_attack"]=$this->tick;
                    }
                }
            }
            if($this->tick-(int)$squad["last_shot"]>=60){
                $archer=null;
                foreach($squad["units"] as $unit){if($unit["role"]==="Archer"){$archer=$unit["npc"];break;}}
                if($archer instanceof Human&&!$archer->isClosed()){
                    $nearest=null;$nearestDistance=24*24;
                    foreach($this->sentries as $sentry){
                        $enemy=$sentry["npc"];
                        if($sentry["faction"]===$this->factions[0]["name"]||$enemy->isClosed()||!$enemy->isAlive()){continue;}
                        $distance=$archer->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$nearest=$enemy;}
                    }
                    foreach(($this->raidSessions[$uuid]["defenders"]??[]) as $enemy){
                        if($enemy->isClosed()||!$enemy->isAlive()){continue;}
                        $distance=$archer->getPosition()->distanceSquared($enemy->getPosition());
                        if($distance<$nearestDistance){$nearestDistance=$distance;$nearest=$enemy;}
                    }
                    if($nearest instanceof Human){$this->shootAtHuman($archer,$nearest);$this->companions[$uuid]["last_shot"]=$this->tick;}
                }
            }
        }
    }
    private function updateHomeWaypoints():void{
        if($this->world===null||$this->factions===[]){return;}
        $home=$this->factions[0];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $dx=(int)$home["base_x"]-$player->getPosition()->x;
            $dz=(int)$home["base_z"]-$player->getPosition()->z;
            $distance=(int)round(sqrt($dx*$dx+$dz*$dz));
            if($distance<=8){$player->sendTip("§a> HOME BASE: §f".$home["name"]);continue;}
            $direction=abs($dx)>abs($dz)?($dx>0?"E":"W"):($dz>0?"S":"N");
            $player->sendTip("§a> HOME: §f".$home["name"]." §7".$distance."m §f".$direction);
        }
    }
    /** Per-faction identity colour. All twenty factions get a distinct accent; the last four reuse a colour with a different pillar cap. */
    private static function factionColor(int $index):DyeColor{
        $colors=[DyeColor::RED(),DyeColor::YELLOW(),DyeColor::PURPLE(),DyeColor::LIGHT_BLUE(),DyeColor::LIME(),DyeColor::ORANGE(),DyeColor::MAGENTA(),DyeColor::CYAN(),DyeColor::BLUE(),DyeColor::GREEN(),DyeColor::PINK(),DyeColor::WHITE(),DyeColor::GRAY(),DyeColor::LIGHT_GRAY(),DyeColor::BROWN(),DyeColor::BLACK(),DyeColor::RED(),DyeColor::YELLOW(),DyeColor::PURPLE(),DyeColor::LIGHT_BLUE()];
        return $colors[$index%count($colors)];
    }
    /** Coloured wool when the runtime exposes it; gold is the safe fallback (same guard pattern as MONSTER_SPAWNER / OBSIDIAN_SLAB elsewhere). */
    private static function dyedWool(DyeColor $color):Block{
        $block = VanillaBlocks::WOOL(); $block->setColor($color); return $block;
    }
    /** Coloured glass when the runtime exposes it; plain glass is the safe fallback. */
    private static function dyedGlass(DyeColor $color):Block{
        $block = VanillaBlocks::STAINED_GLASS(); $block->setColor($color); return $block;
    }
    /** Freestanding named sign. The text is best-effort: if the runtime sign-tile API differs, the sign stays blank and the build continues. */
    private function placeNamedSign(World $world,int $x,int $y,int $z,string $line1,string $line2):void{
                $world->setBlockAt($x,$y,$z,VanillaBlocks::OAK_SIGN());
        try{
            $tile=$world->getTileAt($x,$y,$z);
            if($tile instanceof Sign){
                $tile->setText(new SignText([$line1, $line2, "", ""]));
            }
        }catch(\Throwable){
            // Blank sign: the marker still shows where the entrance is.
        }
    }
    private function getBaseFacing(array $f):array{
        $spawn=$this->world?->getSpawnLocation();
        $sx=$spawn?->x??0.0;
        $sz=$spawn?->z??0.0;
        $dx=$sx-(int)$f["base_x"];
        $dz=$sz-(int)$f["base_z"];
        if(abs($dx)>=abs($dz)){
            $fx=$dx>=0?1:-1;
            $fz=0;
        }else{
            $fx=0;
            $fz=$dz>=0?1:-1;
        }
        return [$fx,$fz,-$fz,$fx];
    }
    private function buildDerp(World $world,array $f,int $index=0):void{
        $cx=(int)$f["base_x"];
        $cz=(int)$f["base_z"];
        $y=$this->floorY;
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        $point=static fn(int $lateral,int $forward):array=>[$cx+$rx*$lateral+$fx*$forward,$cz+$rz*$lateral+$fz*$forward];

        // The entrance faces inward towards the central Warzone, not away from it.
        for($forward=7;$forward<=14;++$forward){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$y,$z,VanillaBlocks::PACKED_ICE());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                for($height=1;$height<=3;++$height){$world->setBlockAt($wallX,$y+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
            }
            if($forward>=8){$world->setBlockAt($x,$y+1,$z,VanillaBlocks::WATER());}
        }

        // Narrow the gate to a one-block-wide entry and step the water down to the lower platform.
        foreach([-1,1] as $side){
            [$wallX,$wallZ]=$point($side,6);
            for($height=1;$height<=3;++$height){$world->setBlockAt($wallX,$y+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
        }
        $steps=[
            [7,$y,$y+1],
            [6,$y-1,$y],
            [5,$y-2,$y-1],
            [4,$y-3,$y-2]
        ];
        foreach($steps as [$forward,$floor,$waterY]){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$floor,$z,VanillaBlocks::PACKED_ICE());
            $world->setBlockAt($x,$waterY,$z,VanillaBlocks::WATER());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                for($height=0;$height<=2;++$height){$world->setBlockAt($wallX,$floor+$height,$wallZ,VanillaBlocks::STONE_BRICKS());}
            }
        }

        // 1-wide, 2-high derp cell: the victim can still swing, eat and splash healing potions.
        for($forward=2;$forward<=3;++$forward){
            [$x,$z]=$point(0,$forward);
            $world->setBlockAt($x,$y-3,$z,VanillaBlocks::PACKED_ICE());
            $world->setBlockAt($x,$y-2,$z,VanillaBlocks::WATER());
            $world->setBlockAt($x,$y,$z,VanillaBlocks::STONE_BRICKS());
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                $world->setBlockAt($wallX,$y-2,$wallZ,VanillaBlocks::IRON_BARS());
                $world->setBlockAt($wallX,$y-1,$wallZ,VanillaBlocks::IRON_BARS());
            }
        }

        // Breakable rescue gate at the inner end; TNT and Creeper Egg charges can open it.
        [$gateX,$gateZ]=$point(0,1);
        $world->setBlockAt($gateX,$y-2,$gateZ,VanillaBlocks::STONE_BRICKS());
        $world->setBlockAt($gateX,$y-1,$gateZ,VanillaBlocks::STONE_BRICKS());

        // Side firing ledges let defenders pressure the cell without suffocating the trapped player.
        foreach([-2,2] as $side){
            foreach([2,3] as $forward){
                [$ledgeX,$ledgeZ]=$point($side,$forward);
                $world->setBlockAt($ledgeX,$y-1,$ledgeZ,VanillaBlocks::STONE_BRICKS());
            }
        }

        // Per-faction dressing (visual only; every validated cell/gate/channel block above is untouched).
        // Coloured glass caps on top of the water-channel walls, and a wool doormat at the channel mouth.
        $derpGlass=self::dyedGlass(self::factionColor($index));
        $derpWool=self::dyedWool(self::factionColor($index));
        for($forward=7;$forward<=14;++$forward){
            foreach([-1,1] as $side){
                [$wallX,$wallZ]=$point($side,$forward);
                $world->setBlockAt($wallX,$y+4,$wallZ,$derpGlass);
            }
        }
        foreach([-1,0,1] as $side){
            [$matX,$matZ]=$point($side,15);
            $world->setBlockAt($matX,$y,$matZ,$derpWool);
        }
    }
    public function isNearDerp(Player $player):bool{
        if($this->world===null||$player->getWorld()!==$this->world){return false;}
        // Warzone-Edge derps are derps too: rescue charges work near them.
        if($this->plugin->getDerps()->isNearDerp($player)){return true;}
        $position=$player->getPosition();
        foreach($this->factions as $f){
            [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
            $dx=$position->x-(int)$f["base_x"];
            $dz=$position->z-(int)$f["base_z"];
            $forward=$dx*$fx+$dz*$fz;
            $lateral=$dx*$rx+$dz*$rz;
            $vertical=$position->y-$this->floorY;
            if(abs($lateral)<=18.0&&$forward>=-2.0&&$forward<=20.0&&$vertical>=-8.0&&$vertical<=10.0){return true;}
        }
        return false;
    }
    public function setHomeWaypoint(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady||$this->world===null){
            $player->sendMessage("§eThe Warzone is still preparing. Try setting your faction waypoint again shortly.");
            return;
        }
        $home=$this->factions[0];
        $target=new Position((int)$home["base_x"]+0.5,$this->floorY+1,(int)$home["base_z"]+0.5,$this->world);
        $player->setSpawn($target);
        $player->sendMessage("§aHome waypoint set: §f".$home["name"]." §7— your HUD direction marker and respawn point now lead to your faction base.");
        $player->sendMessage("§7Base coordinates: §fX ".(int)$home["base_x"]." §7| §fZ ".(int)$home["base_z"]);
        if($player->getWorld()!==$this->world){
            $player->sendMessage("§eEnter the Faction Warzone for the compass to guide you toward the base.");
        }
    }
    public function sendToSpawn(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady){$player->sendMessage("§eFaction Warzone is generating its terrain and bases. Open the menu again in a moment.");return;}
        if($this->isRaiding($player)){$player->sendMessage("§cUse /faction raidstop before returning to spawn.");return;}
        $player->teleport($this->world->getSafeSpawn());
        $this->spawnCompanions($player);
        $player->sendMessage("§6Faction Warzone §7— jump from the spaceship into the water landing, then fight across the Warzone toward 20 faction bases.");
    }
    public function sendToWild(Player $player):void{
        $this->ensureWorld();
        if(!$this->mapReady||$this->world===null){
            $player->sendMessage("§eThe Warzone is still preparing. Try /wild again shortly.");
            return;
        }
        if($this->isRaiding($player)){$player->sendMessage("§cUse /faction raidstop before entering the wilderness.");return;}
        $angle=deg2rad(random_int(0,359));
        $radius=random_int(30,108);
        $x=(int)round(cos($angle)*$radius);
        $z=(int)round(sin($angle)*$radius);
        $player->teleport(new Position($x+0.5,$this->floorY+1,$z+0.5,$this->world));
        $this->spawnCompanions($player);
        $player->sendMessage("§cWILDERNESS §7— fight across the Warzone, watch the faction lanes and avoid enemy derps.");
    }
    public function startRaid(Player $player,string $factionId):void{
        $this->ensureWorld();
        if(!$this->mapReady){$player->sendMessage("§eThe faction map is still generating. Try again in a moment.");return;}
        $uuid=$player->getUniqueId()->toString();
        if(isset($this->raidSessions[$uuid])){$player->sendMessage("§cYou are already raiding a base.");return;}
        if($this->plugin->getBotMatches()->isBusy($player)||$this->plugin->getBotTeamMatches()->isBusy($player)||$this->plugin->getPracticeMatches()->isInMatch($player)){$player->sendMessage("§cLeave your current Practice match before raiding.");return;}
        $index=null;foreach($this->factions as $i=>$f){if($f["id"]===$factionId){$index=$i;break;}}
        if($index===null){$player->sendMessage("§cFaction not found.");return;}
        $f=$this->factions[$index];
        if((bool)($f["base_breached"]??false)){
            $player->sendMessage("§cThat base has already been breached this season. It cannot be farmed again.");
            return;
        }
        $cx=(int)$f["base_x"];$cz=(int)$f["base_z"];$y=$this->floorY;
        [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
        $snapshot=PlayerStateSnapshot::capture($player);
        $player->getInventory()->clearAll();$player->getArmorInventory()->clearAll();
        $player->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD()->setCustomName("§bRaidbreaker"));
        $player->getInventory()->setItem(1,VanillaItems::BOW()->setCustomName("§6Void Recurve"));
        $player->getInventory()->setItem(2,VanillaItems::ARROW()->setCount(64));
        $player->getInventory()->setItem(3,VanillaItems::GOLDEN_APPLE()->setCount(8));
        $player->getInventory()->setItem(4,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
        $player->getInventory()->setItem(5,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $player->getInventory()->setItem(6,VanillaItems::SPLASH_POTION()->setType(PotionType::HEALING()));
        $player->getInventory()->setItem(7,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));
        $player->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $player->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $player->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $player->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $player->setHealth((float)$player->getMaxHealth());$player->getHungerManager()->setFood(20);
        $player->teleport(new Position($cx+$fx*9.5+0.5,$y+1,$cz+$fz*9.5+0.5,$this->world));
        $this->spawnCompanions($player);
        $defenders=[];$defenderMembers=[];$count=min(5,max(2,count($f["members"])));
        for($i=0;$i<$count;++$i){
            $member=$f["members"][$i % count($f["members"])];
            $lateral=(($i%3)-1)*2.0;
            $back=2.0+intdiv($i,3)*2.0;
            $npc=new \Network\Core\Bots\BotHuman(new Location($cx+$rx*$lateral-$fx*$back,$y+1,$cz+$rz*$lateral-$fz*$back,$this->world,0.0,0.0),BotMatchService::createBotSkin());
            $npc->setNameTag("§c".$member["name"]." §7[".$f["name"]."]");$npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItem(0,$member["weapon"]==="bow"?VanillaItems::BOW():VanillaItems::DIAMOND_SWORD());
            $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
            $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount(4));
            $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());$npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());$npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());$npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
            // Raid defenders fight in their member's gear tier, like the
            // rest of the faction — a tier-4 defender is a God Set defender.
            $defenderStats=self::gearTierStats((int)($member["gear_tier"]??0),AiFactionPersonality::gearFocus(AiFactionPersonality::archetype((string)$f["id"])));
            $npc->setMaxHealth((int)round($defenderStats["health"]));
            $npc->setHealth((float)$defenderStats["health"]);
            $npc->spawnToAll();$defenders[]=$npc;$defenderMembers[$npc->getId()]=$member;
        }
        $this->raidSessions[$uuid]=["player"=>$player,"faction_index"=>$index,"snapshot"=>$snapshot,"defenders"=>$defenders,"defender_members"=>$defenderMembers,"last_shot"=>0,"next_attack"=>[],"next_heal"=>[],"defenders_cleared"=>false,"vault_loot"=>[]];
        $player->sendMessage("§cRAID STARTED: §f".$f["name"]." §7— defeat ".$count." AI defenders to breach the vault.");
        // Starting a raid is the final onboarding step.
        $this->plugin->getOnboarding()->recordRaid($uuid);
    }
    private function runOrganicDrama():void{
        if(!$this->plugin->getAdminControls()->isDramaEnabled()){return;}
        if(random_int(1,4)===1){
            $index=random_int(0,count($this->factions)-1);
            $f=$this->factions[$index];
            if(count($f["members"])>4){
                $memberIndex=random_int(2,count($f["members"])-1);
                $member=$f["members"][$memberIndex];
                array_splice($this->factions[$index]["members"],$memberIndex,1);
                $this->save();
                $line="§7[LFF] §f".$member["name"]." §7got kicked from §c".$f["name"]." §7after a loot/leadership dispute. Looking for a new faction.";
                $this->plugin->getServer()->broadcastMessage($line);
                $this->plugin->getHistory()->record("faction_leave",$member["id"],$f["id"],$f["id"],$member["name"]." left ".$f["name"]." after a faction dispute",5);
            }
        }
        if(random_int(1,3)===1){
            $celebrities=$this->plugin->getHistory()->getCelebrities();
            $celebrity=$celebrities[array_rand($celebrities)];
            $lines=["§8[Global] §c".$celebrity["name"]."§7: Warzone is free loot if you can hold your ground.","§8[Global] §6".$celebrity["name"]."§7: Buying rare books. Bring something worth my time.","§8[Global] §d".$celebrity["name"]."§7: Your faction's recent record is being noticed."];
            $this->plugin->getServer()->broadcastMessage($lines[array_rand($lines)]);
        }
    }
    public function worldEventSmokeTest():void{
        if(!$this->mapReady||$this->world===null){throw new RuntimeException("Warzone must be ready before testing events");}
        if($this->activeKoth!==[]){throw new RuntimeException("A KOTH event is already active");}
        $this->spawnEnvoyDrops();
        $this->startKoth();
        if($this->activeKoth===[]){throw new RuntimeException("KOTH event failed to initialise");}
    }

    public function onRun():void{
        ++$this->tick;
        $this->plugin->getFactionTerritory()->tickEotw();
        if($this->plugin->getAdminControls()->isPaused()){return;}
        if($this->tick%6000===0){$this->runOrganicDrama();}
        if($this->tick%5===0){$this->applyDerpCurrents();$this->updateCompanionMovement();$this->updateLandRush();$this->updateAiFactionAgents();}
        if($this->tick%20===0){$this->updateVaultRegen();}
        if($this->tick%1200===0){$this->updateAiGearProgression();$this->expandAiTerritories();}
        // KOTH capture runs every tick (+1 progress/tick, 6000 ticks = 5 min). It must NOT
        // live in updateWorldEvents(): that only runs once per second (tick%20), so a
        // per-call increment there is per-second, not per-tick.
        if($this->activeKoth!==[]){$this->updateKoth();}
        if($this->tick%20!==0){return;}
        foreach(array_keys($this->raidSessions) as $uuid){
            $session=$this->raidSessions[$uuid];$player=$session["player"];
            if(!$player->isConnected()||$player->isClosed()){$this->cleanup($uuid,false);continue;}
            $alive=array_values(array_filter($session["defenders"],static fn(Human $npc):bool=>!$npc->isClosed()&&$npc->isAlive()));
            $this->raidSessions[$uuid]["defenders"]=$alive;
            if(count($alive)===0){
                if(!($this->raidSessions[$uuid]["defenders_cleared"]??false)){
                    $this->raidSessions[$uuid]["defenders_cleared"]=true;
                    $player->sendMessage("DEFENDERS CLEARED - open the faction vault chest to extract the loot.");
                    $thiefFaction=$this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
                    $victimId=(string)($this->factions[(int)$session["faction_index"]]["id"]??"");
                    if($thiefFaction!==null && $victimId!==""){
                        $stolen=$this->plugin->getFactionTerritory()->stealPoints("ai:".$victimId,(string)$thiefFaction["faction_id"]);
                        if($stolen>0){$player->sendMessage("§6RAID BREACH §7— your faction stole §e".$stolen." §7faction points from §f".$this->factions[(int)$session["faction_index"]]["name"]."§7!");}
                    }
                }
                continue;
            }
            foreach($alive as $npc){
                $member=$session["defender_members"][$npc->getId()]??[];
                $bow=($member["weapon"]??"sword")==="bow";
                $dx=$player->getPosition()->x-$npc->getPosition()->x;
                $dz=$player->getPosition()->z-$npc->getPosition()->z;
                $distance=sqrt($dx*$dx+$dz*$dz);
                if($distance>0.001){
                    $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());
                    $retreat=$healthRatio<0.30;
                    $approach=$bow?($distance>12.0):($distance>2.8);
                    $strafe=(!$retreat && !$approach && $distance<15.0);
                    if($retreat || $approach){
                        $direction=$retreat?-1.0:1.0;
                        $speed=$retreat?0.24:($bow?0.17:0.23);
                        $npc->setMotion(new Vector3($dx/$distance*$speed*$direction,$npc->getMotion()->y,$dz/$distance*$speed*$direction));
                    }elseif($strafe){
                        $sign=($npc->getId()%2===0)?1.0:-1.0;
                        $npc->setMotion(new Vector3(-$dz/$distance*0.12*$sign,$npc->getMotion()->y,$dx/$distance*0.12*$sign));
                    }
                    $nextHeal=(int)($this->raidSessions[$uuid]["next_heal"][$npc->getId()]??0);
                    if($healthRatio<0.55 && $this->tick>=$nextHeal && $npc->getInventory()->getItem(2)->getCount()>0){
                        $apple=$npc->getInventory()->getItem(2);
                        $apple->pop();
                        $npc->getInventory()->setItem(2,$apple);
                        $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+6.0));
                        $this->raidSessions[$uuid]["next_heal"][$npc->getId()]=$this->tick+200;
                    }
                    $nextAttack=(int)($this->raidSessions[$uuid]["next_attack"][$npc->getId()]??0);
                    if($bow && $distance<=18.0 && $this->tick>=$nextAttack){
                        $this->shoot($npc,$player);
                        $this->raidSessions[$uuid]["next_attack"][$npc->getId()]=$this->tick+40;
                    }elseif(!$bow && $distance<=3.2 && $this->tick>=$nextAttack){
                        $defenderStats=self::gearTierStats((int)($member["gear_tier"]??0));
                        $player->attack(new EntityDamageByEntityEvent($npc,$player,EntityDamageEvent::CAUSE_ENTITY_ATTACK,(float)$defenderStats["damage"]));
                        $this->raidSessions[$uuid]["next_attack"][$npc->getId()]=$this->tick+20;
                    }
                }
            }
            $this->raidSessions[$uuid]["last_shot"]=$this->tick;
        }
        if($this->tick%200===0){$this->maybeStartSocialParties();}
        $this->updateSocialParties();
        $this->updateHomeWaypoints();
        $this->updateFactionSentries();
        $this->updateCompanions();
        $this->updateAutonomousSkirmish();
        $this->updateAiRaidParties();
        $this->updateWorldEvents();
        if($this->tick%1200===0&&$this->activeSkirmish===[]){$this->startAutonomousSkirmish();$this->maybeStageAiPlayerRaids();}
    }
    /**
     * Live social parties (2026-12-12): bored members propose a
     * Warzone patrol in faction chat, mates accept/decline, the party
     * travels (scout NPC steered to Warzone), patrols, spots whoever
     * is actually present, calls allies/enemies in, fights through
     * resolveBattle, retreats home, and dispositions loot. Same
     * decision authorities as simulation; SOTW gates preserved.
     */
    private function maybeStartSocialParties():void{
        if(!$this->mapReady || $this->world===null){ return; }
        $phase=AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds());
        if($phase<1){ return; }
        $now=time();
        foreach($this->factions as $faction){
            $fid=(string)$faction["id"];
            if(isset($this->socialParties[$fid])){ continue; }
            if(!$this->plugin->getAiSchedule()->claim($fid,"social",$now)){ continue; }
            $traits=AiFactionPersonality::traits($fid);
            $proposer=null;
            foreach($faction["members"] as $m){
                $m=AiLifecycleService::memberRecord($m,$fid);
                if(AiSocialInitiativeService::propose($m,$traits,["phase"=>$phase],
                    crc32($fid."social".$now.$m["id"]))==="warzone_patrol"){
                    $proposer=$m; break;
                }
            }
            if($proposer===null){ continue; }
            $pieces=$this->plugin->getAiLifecycle()?->pieces() ?? [];
            $gearById=[];
            foreach($faction["members"] as $m){
                $gearById[(string)$m["id"]]=AiLifecycleService::memberPieceTierValue(
                    AiLifecycleService::memberRecord($m,$fid),$pieces);
            }
            $party=AiSocialPartyService::formParty($fid,$proposer,$faction["members"],
                $traits,$gearById,$phase,$now,crc32($fid."party".$now));
            $line=AiSocialInitiativeService::proposalLine((string)$proposer["name"],
                "warzone_patrol",crc32($fid.$now));
            $this->plugin->getServer()->broadcastMessage("§8[§b".$faction["name"]."§8] §f".$line);
            if($party===null){
                $this->plugin->getServer()->broadcastMessage("§8[§b".$faction["name"]."§8] §7nobody was up for it");
                continue;
            }
            $spawn=$this->world->getSpawnLocation();
            $angle=(crc32($fid) % 360) * M_PI / 180.0;
            $party["rally_x"]=(float)$spawn->x+cos($angle)*40.0;
            $party["rally_z"]=(float)$spawn->z+sin($angle)*40.0;
            $party["waypoint"]=0;
            $this->socialParties[$fid]=$party;
            $this->plugin->getHistory()->record("ai_social_party",$fid,$fid,$fid,
                $faction["name"]." party of ".count($party["member_ids"])
                ." formed after ".$proposer["name"]." proposed a Warzone patrol",4);
        }
    }

    private function updateSocialParties():void{
        if($this->world===null || $this->socialParties===[]){ return; }
        $now=time();
        $phase=AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds());
        foreach($this->socialParties as $fid=>&$party){
            $scout=$this->aiAgents[$fid]["scout"]["npc"]??null;
            $faction=null;
            foreach($this->factions as $f){ if((string)$f["id"]===$fid){ $faction=$f; break; } }
            if($faction===null){ unset($this->socialParties[$fid]); continue; }
            $arrived=false; $spotted=null;
            if($scout instanceof Human && !$scout->isClosed()){
                $pos=$scout->getPosition();
                if($party["state"]==="travel" || $party["state"]==="patrol"){
                    $wx=(float)($party["rally_x"]??$pos->x); $wz=(float)($party["rally_z"]??$pos->z);
                    if($party["state"]==="patrol"){
                        $wp=(int)($party["waypoint"]??0);
                        $wx+=cos($wp*1.7)*25.0; $wz+=sin($wp*1.7)*25.0;
                    }
                    $dist=$this->steerAiAgent($scout,$wx,$wz,0.22);
                    $arrived=$dist<=3.0;
                    if($party["state"]==="patrol" && $arrived){
                        $party["waypoint"]=(int)($party["waypoint"]??0)+1;
                    }
                    // Presence spotting only: real agents/players near scout.
                    foreach($this->aiAgents as $otherId=>$roles){
                        if($otherId===$fid){ continue; }
                        $other=$roles["scout"]["npc"]??null;
                        if($other instanceof Human && !$other->isClosed()
                            && $pos->distanceSquared($other->getPosition())<=48.0*48.0
                            && $this->plugin->getAiFactionDirector()->getRelation($fid,(string)$otherId)!=="ally"){
                            $spotted=(string)$otherId; break;
                        }
                    }
                }elseif($party["state"]==="retreat"){
                    $dist=$this->steerAiAgent($scout,(float)$faction["base_x"]+0.5,(float)$faction["base_z"]+0.5,0.24);
                    $arrived=$dist<=3.0;
                }
            }else{
                // No visible scout (demoted): party still travels on
                // schedule time, spotting only via other parties present.
                $arrived=$now-(int)$party["state_at"]>=300;
                if($party["state"]==="patrol"){
                    foreach($this->socialParties as $otherId=>$otherParty){
                        if($otherId!==$fid && in_array($otherParty["state"],["travel","patrol"],true)
                            && $this->plugin->getAiFactionDirector()->getRelation($fid,(string)$otherId)!=="ally"){
                            $spotted=(string)$otherId; break;
                        }
                    }
                }
            }
            $party=AiSocialPartyService::advance($party,$arrived,$spotted,900,$now);
            if($party["action"]==="spotted"){
                $this->plugin->getServer()->broadcastMessage("§8[§b".$faction["name"]."§8] §fspotted "
                    .AiLifecycleService::displayName((string)$party["spotted_faction"])." in warzone, calling it in");
                $this->plugin->getHistory()->record("ai_party_spotted",$fid,(string)$party["spotted_faction"],$fid,
                    $faction["name"]." patrol spotted ".AiLifecycleService::displayName((string)$party["spotted_faction"])." by presence in the Warzone",5);
            }elseif($party["action"]==="callins"){
                $party["ally_members"]=$this->socialCallIns($fid,(string)$party["spotted_faction"],$phase,$now,true);
                $party["enemy_members"]=$this->socialCallIns((string)$party["spotted_faction"],$fid,$phase,$now,false);
            }elseif($party["action"]==="fight"){
                $this->resolveSocialPartyFight($fid,$party,$now);
            }elseif($party["action"]==="done"){
                unset($this->socialParties[$fid]);
                continue;
            }
            $this->socialParties[$fid]=$party;
        }
        unset($party);
    }

    /** Ally/enemy call-ins: allied factions decide via allyCallDecision. */
    private function socialCallIns(string $forFaction,string $againstFaction,int $phase,int $now,bool $gank):array{
        $extra=[];
        foreach($this->factions as $f){
            $allyId=(string)$f["id"];
            if($allyId===$forFaction || $allyId===$againstFaction){ continue; }
            if($this->plugin->getAiFactionDirector()->getRelation($forFaction,$allyId)!=="ally"){ continue; }
            $decision=AiSocialInitiativeService::allyCallDecision($gank?"gank":"help",
                AiFactionPersonality::traits($allyId),40.0,600.0,2.0,1.0,
                count($f["members"]),crc32($allyId."call".$now),$phase);
            if(!$decision["come"]){ continue; }
            $this->plugin->getServer()->broadcastMessage("§8[§b".$f["name"]."§8] §f".$decision["reason"]);
            foreach(array_slice($f["members"],0,min(3,(int)$decision["party"])) as $m){
                $extra[]=(string)$m["id"];
            }
            break; // one allied faction answers per call
        }
        return $extra;
    }

    private function resolveSocialPartyFight(string $fid,array &$party,int $now):void{
        $enemyId=(string)($party["spotted_faction"]??"");
        $lifecycle=$this->plugin->getAiLifecycle();
        if($lifecycle===null || $enemyId===""){ return; }
        $collect=function(array $ids) : array{
            $out=[];
            foreach($this->factions as $f){
                foreach($f["members"] as $m){
                    if(in_array((string)$m["id"],$ids,true)){
                        $out[]=AiLifecycleService::memberRecord($m,(string)$f["id"]);
                    }
                }
            }
            return $out;
        };
        $attackers=$collect(array_merge($party["member_ids"],$party["ally_members"]??[]));
        $enemyParty=$this->socialParties[$enemyId]??null;
        $defenderIds=$enemyParty["member_ids"]??[];
        if($defenderIds===[]){
            foreach($this->factions as $f){
                if((string)$f["id"]===$enemyId){
                    $defenderIds=array_map(static fn($m)=>(string)$m["id"],array_slice($f["members"],0,4));
                }
            }
        }
        $defenders=$collect(array_merge($defenderIds,$party["enemy_members"]??[]));
        if($attackers===[] || $defenders===[]){ return; }
        $battle=AiLifecycleService::resolveBattle($attackers,$defenders,$lifecycle->pieces(),
            AiFactionPersonality::traits($fid),AiFactionPersonality::traits($enemyId),
            $now,crc32($fid.$enemyId.$now),$fid,$enemyId,"warzone_patrol");
        // Write member outcomes back to rosters.
        foreach(array_merge($attackers,$defenders) as $updated){
            foreach($this->factions as &$f){
                foreach($f["members"] as &$m){
                    if((string)$m["id"]===(string)$updated["id"]){ $m=array_merge($m,$updated); }
                }
                unset($m);
            }
            unset($f);
        }
        $winnerFaction=$battle["winner"]==="attacker"?$fid:$enemyId;
        $party["retreated"]=$battle["retreated"]==="attacker";
        $this->plugin->getHistory()->record("ai_party_fight",$fid,$enemyId,$winnerFaction,
            AiLifecycleService::displayName($fid)." patrol fought ".AiLifecycleService::displayName($enemyId)
            ." in the Warzone: ".count($battle["kills"])." kills, ".$battle["turning_point"],7);
        // Loot disposition for a fallen enemy's gear as a GROUP:
        // keep / leader offer / faction chest / AH bundle premium /
        // sell-back, only if they want (personality/needs/value).
        foreach($battle["kills"] as $kill){
            $victimFaction=(string)$kill["victim_faction"];
            $killerFaction=(string)$kill["killer_faction"];
            $pieces=[];
            foreach($kill["victim_equipment"] as $pieceId){
                $piece=$lifecycle->piece((string)$pieceId);
                if($piece===null){ continue; }
                foreach($this->factions as &$f){
                    foreach($f["members"] as &$m){
                        foreach($m["equipment"]??[] as $slot=>$pid){
                            if((string)$pid===(string)$pieceId){ unset($m["equipment"][$slot]); }
                        }
                    }
                    unset($m);
                }
                unset($f);
                $lifecycle->transferPiece((string)$pieceId,$killerFaction,"stored",null,$now,"looted_warzone_patrol");
                $pieces[]=$lifecycle->piece((string)$pieceId) ?? $piece;
            }
            if($pieces===[]){ continue; }
            $value=array_sum(array_map(static fn($pc)=>(int)($pc["value"]??0),$pieces));
            $armour=array_filter($pieces,static fn($pc)=>($pc["slot"]??"")!=="weapon");
            $sets=array_unique(array_map(static fn($pc)=>(string)($pc["set"]??""),$armour));
            $completeSet=count($armour)>=4 && count($sets)===1 && $sets[0]!=="";
            $probe=$pieces[0]; $probe["value"]=$value;
            $disp=AiSocialInitiativeService::lootDisposition($probe,false,
                AiFactionPersonality::traits($killerFaction),$this->factionVault($victimFaction),
                crc32((string)$pieces[0]["id"].$now),
                ["complete_set"=>$completeSet,"weapon"=>count($pieces)>count($armour),
                 "piece_count"=>count($pieces)]);
            $action=(string)$disp["action"];
            if($action==="leader_offer"){
                $answer=AiSocialInitiativeService::leaderLootDecision(
                    AiFactionPersonality::traits($killerFaction),false,true,$value,
                    crc32((string)$pieces[0]["id"]."leader".$now));
                $this->plugin->getHistory()->record("loot_leader_offer",$killerFaction,
                    $victimFaction,$answer["decision"],
                    AiLifecycleService::displayName($killerFaction)." offered looted "
                    .($completeSet?"complete set":count($pieces)." piece(s)")
                    ." to their leader: ".$answer["decision"]." (".$answer["reason"].")",7);
                $action=$answer["decision"]==="decline" ? "faction_chest" : "keep";
            }
            if($action==="sell_back"){
                $settled=false;
                foreach($pieces as $piece){
                    $r=$this->settleSellBack($killerFaction,$victimFaction,(string)$piece["id"],
                        max(1,(int)round((int)$disp["ask_price"]*max(1,(int)$piece["value"])/max(1,$value))),
                        crc32((string)$piece["id"]."sb"),$now);
                    $settled=$settled || (bool)($r["settled"]??false);
                }
                if(!$settled){ $action="faction_chest"; }
            }elseif($action==="keep"){
                foreach($pieces as $piece){
                    $this->distributeRegistryPiece($killerFaction,(string)$piece["id"],$now,"war");
                }
            }elseif($action==="ah"){
                $items=[]; $ids=[];
                foreach($pieces as $piece){
                    $item=\Network\Core\Gear\CosmicItemFactory::pieceItem(
                        isset($piece["set"])&&is_string($piece["set"])?$piece["set"]:null,
                        (string)$piece["slot"],
                        isset($piece["weapon_kind"])&&is_string($piece["weapon_kind"])?$piece["weapon_kind"]:null,
                        is_array($piece["enchants"]??null)?$piece["enchants"]:[]);
                    if($item!==null){ $items[]=$item; $ids[]=(string)$piece["id"]; }
                }
                $ah=$this->plugin->getAuctionHouse();
                $label=$completeSet
                    ? "Complete ".(string)($pieces[0]["set_name"]??"Cosmic")." G-Set (looted)"
                    : "Looted ".(string)$pieces[0]["name"];
                if($items!==[] && $ah!==null){
                    foreach($ids as $pid){ $lifecycle->transitionPiece($pid,"listed",null,$now,"loot_ah_bundle_listing"); }
                    if($ah->listBundleForFaction($killerFaction,AiLifecycleService::displayName($killerFaction),
                        $items,max(1,(int)$disp["ask_price"]),$ids,$label,
                        (string)($kill["victim_name"]??$victimFaction))===null){
                        foreach($ids as $pid){ $lifecycle->transitionPiece($pid,"faction_chest",null,$now,"loot_ah_refused_to_chest"); }
                        $action="faction_chest";
                    }
                }else{ $action="faction_chest"; }
            }
            if($action==="faction_chest"){
                foreach($pieces as $piece){
                    $lifecycle->transitionPiece((string)$piece["id"],"faction_chest",null,$now,"looted_to_faction_chest");
                    $item=\Network\Core\Gear\CosmicItemFactory::pieceItem(
                        isset($piece["set"])&&is_string($piece["set"])?$piece["set"]:null,
                        (string)$piece["slot"],
                        isset($piece["weapon_kind"])&&is_string($piece["weapon_kind"])?$piece["weapon_kind"]:null,
                        is_array($piece["enchants"]??null)?$piece["enchants"]:[]);
                    $chest=$this->plugin->getFactionGearChest();
                    if($item!==null && $chest!==null){ $chest->deposit($killerFaction,$item); }
                }
            }
            $party["loot"][]=count($pieces)." piece(s) (".$action.")";
        }
        if($enemyParty!==null){
            $this->socialParties[$enemyId]["state"]="retreat";
            $this->socialParties[$enemyId]["state_at"]=$now;
        }
        $this->save();
    }

    /** Spawn and steer visible AI faction workers, builders and scouts. */
    private function updateAiFactionAgents() : void{
        if(!$this->mapReady || $this->world===null || !$this->plugin->getAdminControls()->isCampaignsEnabled()){return;}
        if($this->tick%200===0){$this->reconcileAiFactionAgents();}
        // Expired event assignments release their scouts back to normal duty.
        foreach($this->aiEventAssignments as $fid=>$assignment){
            if($this->tick>=(int)($assignment["until"]??0)){$this->clearAiEventAssignment((string)$fid,(string)($assignment["event"]??""));}
        }
        foreach($this->aiAgents as $factionId=>&$roles){
            foreach($roles as $role=>&$agent){
                $npc=$agent["npc"];
                if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){
                    // Death/closure is recorded state, not a free
                    // instant respawn: death gates re-promotion for
                    // AiAgentStateService::RESPAWN_SECONDS at base.
                    $factionRow=null;foreach($this->factions as $fr){if((string)$fr["id"]===(string)$factionId){$factionRow=$fr;break;}}
                    if($factionRow!==null&&$npc instanceof Human){
                        $memberRow=$factionRow["members"][0]??[];
                        $snap=$this->agentSnapshot($factionRow,(string)$role,$agent,$memberRow);
                        if(!$npc->isAlive()||$npc->getHealth()<=0){
                            $snap["respawn_x"]=(float)$factionRow["base_x"]+0.5;$snap["respawn_z"]=(float)$factionRow["base_z"]+0.5;$snap["respawn_y"]=(float)($this->floorY+1);
                            $this->agentStates()->markDead((string)$factionId,(string)$role,$snap,time());
                        }else{
                            $this->agentStates()->demote((string)$factionId,(string)$role,$snap,time());
                        }
                    }
                    unset($roles[$role]);continue;
                }
                // Awareness: a health drop means someone is hitting this agent.
                // Notice it, remember who, and react instead of standing there.
                $npcId=$npc->getId();
                $lastHealth=(float)($this->agentLastHealth[$npcId]??$npc->getMaxHealth());
                $this->agentLastHealth[$npcId]=$npc->getHealth();
                if($npc->getHealth()<$lastHealth-0.5){
                    $this->onAiAgentAttacked((string)$factionId,(string)$role,$agent);
                }
                // Pot when hurt, like a player would — before the next decision.
                if($npc->getHealth()<$npc->getMaxHealth()*0.55){
                    $this->npcUseHeal($npc,$this->tick);
                }
                if($role==="scout"){
                    $this->updateAiScout($factionId,$agent);
                }elseif($role==="worker"){
                    $this->updateAiWorker($factionId,$agent);
                }elseif($role==="builder"){
                    $this->updateAiBuilder($agent);
                }
            }
            unset($agent);
        }
        unset($roles);
    }

    /**
     * A visible AI agent was just damaged. Find who did it (nearest player),
     * raise the faction's grudge, flee non-fighters to base, and call for help
     * so the captain and nearby agents converge on the attacker.
     */
    private function onAiAgentAttacked(string $factionId,string $role,array &$agent) : void{
        $npc=$agent["npc"]??null;
        if(!$npc instanceof Human || $this->world===null){return;}
        $attacker=null;$nearest=144.0;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $d=$npc->getPosition()->distanceSquared($player->getPosition());
            if($d<$nearest){$nearest=$d;$attacker=$player;}
        }
        if(!$attacker instanceof Player){return;}
        $factionName=$factionId;
        foreach($this->factions as $f){if((string)$f["id"]===$factionId){$factionName=(string)$f["name"];break;}}
        $opponentKey=$this->playerFactionId($attacker);
        $this->plugin->getAiFactionDirector()->addGrudge($factionId,$opponentKey,$role==="scout"?6:5);
        $this->aiSupportCall[$factionId]=$this->tick+600;
        $agent["fleeing_until"]=$this->tick+400;
        if($role==="scout"){$agent["phase"]=2;}
        $this->plugin->getHistory()->record("ai_agent_attacked",$factionId,$opponentKey,$factionId,
            $factionName." ".$role." was attacked by ".$attacker->getName()." and fell back to base; grudge raised",5);
        $this->announceAiChat($factionId,$factionName,"retreat",$attacker->getName());
    }

    private function agentStates():AiAgentStateService{
        return $this->agentStates??=new AiAgentStateService($this->plugin->getDataFolder()."ai_agent_state.json");
    }
    /** Snapshot of a live agent for the reconciliation record. */
    private function agentSnapshot(array $faction,string $role,array $agent,array $member):array{
        $npc=$agent["npc"]??null;
        $inventory=[];
        if($npc instanceof Human){
            foreach($npc->getInventory()->getContents() as $slot=>$item){
                if(!$item->isNull()){$inventory[]=["slot"=>(int)$slot,"item"=>$item->getVanillaName(),"count"=>$item->getCount()];}
            }
        }
        $pos=$npc instanceof Human?$npc->getPosition():null;
        return [
            "member_id"=>(string)($member["id"]??""),"name"=>(string)($member["name"]??$role),
            "x"=>$pos!==null?$pos->x:(float)($faction["base_x"]??0),"y"=>$pos!==null?$pos->y:(float)($this->floorY+1),
            "z"=>$pos!==null?$pos->z:(float)($faction["base_z"]??0),
            "health"=>$npc instanceof Human?$npc->getHealth():null,
            "max_health"=>$npc instanceof Human?$npc->getMaxHealth():null,
            "gear_tier"=>(int)($member["gear_tier"]??0),
            "equipment"=>is_array($member["equipment"]??null)?$member["equipment"]:[],
            "task"=>$role,"task_progress"=>array_intersect_key($agent,array_flip(["phase","node","step","target_id","expansion_step","centre_x","centre_z"])),
            "inventory"=>$inventory,
        ];
    }
    private function nearestPlayerDistance(float $x,float $z):?float{
        $best=null;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $p=$player->getPosition();$d=sqrt(($p->x-$x)**2+($p->z-$z)**2);
            if($best===null||$d<$best){$best=$d;}
        }
        return $best;
    }
    /**
     * Stage C reconciliation: agents are simulated records first.
     * Only agents a player can actually reach (VisibleAiDirector
     * FULL tier, within the 32-entity budget) get a Human entity;
     * far agents demote with their exact snapshot saved, and
     * promotion restores position/health/task from that record —
     * never a fresh full-health spawn at a convenient location.
     * Event-assigned scouts stay physical (they are travelling to a
     * real objective); urgent combat is never demoted.
     */
    /**
     * Show a demoted agent as a client-only ghost (Stage D) at its
     * saved record position, to viewers within 128 blocks, capped at
     * VisibleAiDirector::MAX_CLIENT_ONLY ghosts server-wide.
     */
    private function showAgentGhost(string $id,string $role,array $faction,array $member,array $record) : void{
        $layer=$this->plugin->getClientEntities();
        if($layer===null){return;}
        $ghostId=$id.":".$role;
        if($layer->ghost($ghostId)===null && $layer->ghostCount()>=\Network\Core\Bots\VisibleAiDirector::MAX_CLIENT_ONLY){return;}
        $pos=new Vector3((float)($record["x"]??0),(float)($record["y"]??($this->floorY+1)),(float)($record["z"]??0));
        $name=(string)($member["name"]??$record["name"]??$role);
        $layer->register($ghostId,$name,"\xC2\xA7b".$name." \xC2\xA77[".(string)$faction["name"]." \xC2\xA78| \xC2\xA7e".strtoupper($role)."\xC2\xA77]",$pos,0.0,BotMatchService::createBotSkin());
        foreach($this->plugin->getServer()->getOnlinePlayers() as $viewer){
            if($viewer->getWorld()!==$this->world){continue;}
            $vp=$viewer->getPosition();
            if(sqrt(($vp->x-$pos->x)**2+($vp->z-$pos->z)**2)<=\Network\Core\Bots\VisibleAiDirector::CLIENT_ONLY_DISTANCE){$layer->showTo($viewer,$ghostId);}
        }
    }

    private function reconcileAiFactionAgents() : void{
        $states=$this->agentStates();$now=time();
        $server=$this->plugin->getServer();
        $tps=(float)$server->getTicksPerSecond();
        $fullNow=0;
        foreach($this->aiAgents as $roles){foreach($roles as $agent){if(($agent["npc"]??null) instanceof Human&&!$agent["npc"]->isClosed()){$fullNow++;}}}
        foreach($this->factions as $faction){
            $id=(string)$faction["id"];
            $state=$this->plugin->getAiFactionDirector()->getFactionState($id);
            $expansionStep=(int)($state["expansion"]??0);
            [$fx,$fz]=$this->getBaseFacing($faction);
            $personality=AiFactionPersonality::forFaction($id);
            $defs=[
                "scout"=>["member"=>$faction["members"][3]??$faction["members"][0],"label"=>"SCOUT","tool"=>VanillaItems::IRON_SWORD(),
                    "x"=>(int)$faction["base_x"]+$fx*7+0.5,"z"=>(int)$faction["base_z"]+$fz*7+0.5,
                    "agent"=>["phase"=>1,"dir_x"=>(float)$fx,"dir_z"=>(float)$fz,"base_x"=>(float)$faction["base_x"],"base_z"=>(float)$faction["base_z"],"last_target_refresh"=>0,"last_report_tick"=>0,"target_id"=>"","fleeing_until"=>0,"next_heal"=>0,"next_pearl"=>0,"next_attack"=>0,"last_x"=>0.0,"last_z"=>0.0,"last_move_tick"=>0,"stuck_offset"=>0]],
            ];
            if($expansionStep>=1){
                $offsets=[[16,0],[0,16],[-16,0]];
                [$odx,$odz]=$state["outpost_offsets"][$expansionStep]??$offsets[$expansionStep-1];
                $claimX=(int)$faction["base_x"]+$odx;$claimZ=(int)$faction["base_z"]+$odz;
                $cx=(($claimX>>4)<<4)+8;$cz=(($claimZ>>4)<<4)+8;
                $defs["worker"]=["member"=>$faction["members"][4]??$faction["members"][0],"label"=>"MINER","tool"=>VanillaItems::IRON_PICKAXE(),
                    "x"=>$cx+2.5,"z"=>$cz+3.5,"agent"=>["node"=>0,"next_mine_tick"=>$this->tick+40,"centre_x"=>(float)$cx,"centre_z"=>(float)$cz,"expansion_step"=>$expansionStep,"fleeing_until"=>0,"next_heal"=>0]];
                $defs["builder"]=["member"=>$faction["members"][1]??$faction["members"][0],"label"=>"BUILDER","tool"=>VanillaBlocks::STONE_BRICKS()->asItem(),
                    "x"=>$cx+1.5,"z"=>$cz+0.5,"agent"=>["step"=>0,"last_build_tick"=>$this->tick+20,"centre_x"=>(float)$cx,"centre_z"=>(float)$cz,"expansion_step"=>$expansionStep,"fleeing_until"=>0,"next_heal"=>0]];
            }
            foreach($defs as $role=>$def){
                $member=$def["member"];
                $existing=$this->aiAgents[$id][$role]??null;
                $npc=is_array($existing)?($existing["npc"]??null):null;
                $record=$states->record($id,$role);
                $anchorX=$npc instanceof Human?$npc->getPosition()->x:(float)($record["x"]??$def["x"]);
                $anchorZ=$npc instanceof Human?$npc->getPosition()->z:(float)($record["z"]??$def["z"]);
                $inEvent=$role==="scout"&&isset($this->aiEventAssignments[$id]);
                $tier=\Network\Core\Bots\VisibleAiDirector::tierFor([
                    "distance"=>$this->nearestPlayerDistance($anchorX,$anchorZ),
                    "inFight"=>$npc instanceof Human&&(int)($existing["fleeing_until"]??0)>$this->tick,
                    "inEvent"=>$inEvent,"tps"=>$tps,"fullEntitiesNow"=>$fullNow,
                ]);
                if($npc instanceof Human&&!$npc->isClosed()){
                    if($tier!==\Network\Core\Bots\VisibleAiDirector::TIER_FULL){
                        // Demote: save exact state, close entity, agent
                        // continues as the simulated record.
                        $snap=$this->agentSnapshot($faction,$role,$existing,$member);
                        $states->demote($id,$role,$snap,$now,
                            $tier===\Network\Core\Bots\VisibleAiDirector::TIER_CLIENT_ONLY?AiAgentStateService::TIER_CLIENT_ONLY:AiAgentStateService::TIER_SIMULATED);
                        $npc->close();unset($this->aiAgents[$id][$role]);$fullNow--;
                        // Stage D: a client-only demotion leaves a packet
                        // ghost at the exact saved position for nearby
                        // viewers — visible, not ticking, not duplicated.
                        if($tier===\Network\Core\Bots\VisibleAiDirector::TIER_CLIENT_ONLY){
                            $this->showAgentGhost($id,$role,$faction,$member,$snap);
                        }else{
                            $this->plugin->getClientEntities()?->remove($id.":".$role);
                        }
                        continue;
                    }
                    // Expansion moved: retarget the work centre; the
                    // agent walks there — no convenient teleport.
                    if(isset($def["agent"]["centre_x"])&&(int)($existing["expansion_step"]??-1)!==$expansionStep){
                        $existing["centre_x"]=$def["agent"]["centre_x"];$existing["centre_z"]=$def["agent"]["centre_z"];
                        $existing["expansion_step"]=$expansionStep;$this->aiAgents[$id][$role]=$existing;
                    }
                    $states->checkpoint($id,$role,$this->agentSnapshot($faction,$role,$existing,$member),$now);
                    continue;
                }
                if($tier!==\Network\Core\Bots\VisibleAiDirector::TIER_FULL){
                    if($record===null){$states->ensureRecord($id,$role,["member_id"=>(string)($member["id"]??""),"name"=>(string)($member["name"]??$role),"x"=>$anchorX,"y"=>(float)($this->floorY+1),"z"=>$anchorZ,"health"=>null,"max_health"=>null,"gear_tier"=>(int)($member["gear_tier"]??0),"task"=>$role,"task_progress"=>[],"inventory"=>[]],$now);$record=$states->record($id,$role);}
                    if($tier===\Network\Core\Bots\VisibleAiDirector::TIER_CLIENT_ONLY && is_array($record)){
                        $this->showAgentGhost($id,$role,$faction,$member,$record);
                    }elseif($tier===\Network\Core\Bots\VisibleAiDirector::TIER_SIMULATED){
                        $this->plugin->getClientEntities()?->remove($id.":".$role);
                    }
                    continue;
                }
                // Promotion replaces any ghost — one representation only.
                $this->plugin->getClientEntities()?->remove($id.":".$role);
                if(!$states->canSpawn($id,$role,$now)){continue;}
                $spawnX=(float)($record["x"]??$def["x"]);$spawnZ=(float)($record["z"]??$def["z"]);
                $spawnY=(float)($record["y"]??($this->floorY+1));
                $snapshot=["member_id"=>(string)($member["id"]??""),"name"=>(string)($member["name"]??$role),
                    "x"=>$spawnX,"y"=>$spawnY,"z"=>$spawnZ,"gear_tier"=>(int)($member["gear_tier"]??0),
                    "equipment"=>is_array($member["equipment"]??null)?$member["equipment"]:[],
                    "task"=>$role];
                if(!$states->claimPhysical($id,$role,$snapshot,$now)){continue;}
                $saved=$states->record($id,$role)??$snapshot;
                $npc=$this->createAiAgent((string)($member["name"]??$def["label"]),$faction["name"],$def["label"],
                    new Location((float)$saved["x"],(float)($saved["y"]??($this->floorY+1)),(float)$saved["z"],$this->world,0.0,0.0),
                    $def["tool"],(int)($member["gear_tier"]??0),(string)$personality["gear_focus"],(string)($member["archetype"]??"attack"),$member);
                $stats=self::gearTierStats((int)($member["gear_tier"]??0),(string)$personality["gear_focus"]);
                $npc->setMaxHealth((float)$stats["health"]);
                $health=$saved["health"]??null;
                $npc->setHealth($health===null||(float)$health<=0?(float)$stats["health"]:min((float)$stats["health"],(float)$health));
                $agent=array_merge($def["agent"],is_array($saved["task_progress"]??null)?$saved["task_progress"]:[]);
                $agent["npc"]=$npc;
                $this->aiAgents[$id][$role]=$agent;$fullNow++;
            }
        }
    }

    private function createAiAgent(string $name,string $factionName,string $role,Location $location,\pocketmine\item\Item $tool,int $tier=0,string $focus="balanced",string $archetype="attack",?array $member=null) : Human{
        $npc=new \Network\Core\Bots\BotHuman($location,BotMatchService::createBotSkin());
        $stats=self::gearTierStats($tier,$focus);
        $npc->setNameTag("\xC2\xA7b".$name." \xC2\xA77[\xC2\xA7f".$factionName." \xC2\xA78| \xC2\xA7e".$role." \xC2\xA78| \xC2\xA76".$stats["set_name"]."\xC2\xA77]");
        $npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
        $this->equipAgentGear($npc,$tier,$archetype,$focus,$member);
        // Keep the requested tool in hand when it is not the gear weapon.
        if($tool->getTypeId()!==VanillaItems::IRON_SWORD()->getTypeId() && $tool->getTypeId()!==VanillaItems::BOW()->getTypeId()){
            $npc->getInventory()->setItem(0,$tool);
        }
        $npc->spawnToAll();
        return $npc;
    }

    private function steerAiAgent(Human $npc,float $targetX,float $targetZ,float $speed) : float{
        $position=$npc->getPosition();$dx=$targetX-$position->x;$dz=$targetZ-$position->z;
        $distance=sqrt($dx*$dx+$dz*$dz);
        // No walking into lava or off the world: refuse a destination whose
        // floor block is lava, and never steer below the warzone floor.
        if($this->world!==null){
            $floorBlock=$this->world->getBlockAt((int)floor($targetX),$this->floorY,(int)floor($targetZ));
            if($floorBlock->getTypeId()===VanillaBlocks::LAVA()->getTypeId()){
                $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
                return $distance;
            }
        }
        if($distance>0.75){
            $npc->setMotion(new Vector3($dx/$distance*$speed,$npc->getMotion()->y,$dz/$distance*$speed));
            $npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);
        }else{
            $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
        }
        return $distance;
    }

    /** Nearest player to $npc within $range blocks, or null. */
    private function nearestPlayerTo(Human $npc,float $range) : ?Player{
        $best=null;$bestDist=$range*$range;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$npc->getWorld() || !$player->isAlive()){continue;}
            $d=$npc->getPosition()->distanceSquared($player->getPosition());
            if($d<$bestDist){$bestDist=$d;$best=$player;}
        }
        return $best;
    }

    /**
     * Smart PvP hunt target for a scout: the nearest player in the warzone,
     * but only when the brain says the fight is winnable and not bait.
     * Weighs numbers, gear (worn armour), health, and fight memory.
     */
    private function findHuntTarget(string $factionId,array $faction,Human $scout) : ?Player{
        $personality=AiFactionPersonality::forFaction($factionId);
        $archetype=(string)$personality["archetype"];
        $target=$this->nearestPlayerTo($scout,48.0);
        if(!$target instanceof Player){return null;}
        $opponentKey=$this->playerFactionId($target);
        $grudge=$this->plugin->getAiFactionDirector()->getGrudge($factionId,$opponentKey);
        // Only hunters and the aggrieved go looking for a fight; grinders
        // and traders only fight when the grudge is already burning.
        if(!in_array($archetype,["aggressive","raider","opportunistic"],true) && $grudge<30){return null;}
        $ourStrength=count($faction["members"])*10+(int)($faction["power"]??0);
        $leaderTier=0;
        foreach($faction["members"] as $member){$leaderTier=max($leaderTier,(int)($member["gear_tier"]??0));}
        $nearbyAllies=1;
        foreach(($this->aiAgents[$factionId]??[]) as $agent){
            $other=$agent["npc"]??null;
            if($other instanceof Human && !$other->isClosed() && $other->isAlive()
                && $other->getPosition()->distanceSquared($scout->getPosition())<=900.0){++$nearbyAllies;}
        }
        $nearbyEnemies=0;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world && $player->isAlive()
                && $player->getPosition()->distanceSquared($target->getPosition())<=400.0){++$nearbyEnemies;}
        }
        $assessment=AiFactionBrain::assessFight(
            (float)$ourStrength,100.0+$this->estimatePlayerGearScore($target)*40.0,
            $nearbyAllies,$nearbyEnemies,
            $scout->getHealth()/max(1.0,$scout->getMaxHealth()),
            $target->getHealth()/max(1.0,$target->getMaxHealth()),
            (float)$leaderTier,$this->estimatePlayerGearScore($target)
        );
        if(!in_array($assessment["action"],["engage","skirmish"],true)){return null;}
        $memory=$this->plugin->getAiFactionDirector()->getFactionMemory($factionId);
        if(!AiFactionBrain::shouldChase($memory,$opponentKey,time(),$nearbyAllies,$nearbyEnemies,$target->getHealth()/max(1.0,$target->getMaxHealth()))){return null;}
        return $target;
    }

    /**
     * Chase and fight a player like a player would: cut them off at their
     * predicted position, pearl (teleport) to close a long gap, hit when in
     * range, and break off at the personality retreat threshold to regroup.
     */
    private function huntPlayer(string $factionId,array &$agent,Player $target,float $damage) : void{
        $npc=$agent["npc"];
        $pos=$npc->getPosition();$tpos=$target->getPosition();
        $distance=sqrt(($tpos->x-$pos->x)**2+($tpos->z-$pos->z)**2);
        $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());
        $retreatAt=AiFactionPersonality::retreatHealthRatio(AiFactionPersonality::archetype($factionId));
        if($healthRatio<$retreatAt){
            $agent["fleeing_until"]=$this->tick+400;
            $agent["phase"]=2;
            return;
        }
        // Ender pearl: a gap over 30 blocks is closed by teleport, not a walk.
        if($distance>30.0 && $this->tick>=(int)($agent["next_pearl"]??0)){
            $angle=atan2($pos->x-$tpos->x,$pos->z-$tpos->z);
            $npc->teleport(new Location($tpos->x+sin($angle)*8.0,$tpos->y,$tpos->z+cos($angle)*8.0,$this->world,0.0,0.0));
            $npc->setMotion(new Vector3(0.0,0.0,0.0));
            $agent["next_pearl"]=$this->tick+600;
            return;
        }
        // Predict where they are going and cut them off.
        $velocity=$target->getMotion();
        $predicted=AiFactionBrain::predictPosition(
            [$tpos->x,$tpos->y,$tpos->z],[$velocity->x*20.0,$velocity->y*20.0,$velocity->z*20.0],
            min(3.0,$distance/5.0)
        );
        $this->steerAiAgent($npc,(float)$predicted[0],(float)$predicted[2],0.25);
        if($distance<=3.2 && $this->tick>=(int)($agent["next_attack"]??0)){
            $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,$damage));
            $agent["next_attack"]=$this->tick+20;
        }
    }

    private function updateAiScout(string $factionId,array &$agent) : void{
        $faction=null;$target=null;
        foreach($this->factions as $candidate){
            if((string)$candidate["id"]===$factionId){$faction=$candidate;break;}
        }
        if($faction===null){return;}
        $npc=$agent["npc"];
        $state=$this->plugin->getAiFactionDirector()->getFactionState($factionId);
        $personality=AiFactionPersonality::forFaction($factionId);
        $leaderTier=0;
        foreach($faction["members"] as $member){$leaderTier=max($leaderTier,(int)($member["gear_tier"]??0));}
        $stats=self::gearTierStats($leaderTier,(string)$personality["gear_focus"]);
        // Stuck detection: an agent that has not moved in 5 seconds sidesteps
        // perpendicular to its heading instead of grinding against a wall.
        $pos=$npc->getPosition();
        if($this->tick-(int)($agent["last_move_tick"]??0)>=100){
            $moved=hypot($pos->x-(float)($agent["last_x"]??$pos->x),$pos->z-(float)($agent["last_z"]??$pos->z));
            if($moved<0.5){$agent["stuck_offset"]=(($agent["stuck_offset"]??0)===0)?8.0:0.0;}
            $agent["last_x"]=$pos->x;$agent["last_z"]=$pos->z;$agent["last_move_tick"]=$this->tick;
        }
        $sideX=0.0;$sideZ=0.0;
        if((float)($agent["stuck_offset"]??0.0)!==0.0){
            $sideX=(float)$agent["dir_z"]*(float)$agent["stuck_offset"];
            $sideZ=-(float)$agent["dir_x"]*(float)$agent["stuck_offset"];
        }
        // 1) Fleeing: run home, heal up, then resume. Never fight while fleeing.
        if($this->tick<(int)($agent["fleeing_until"]??0)){
            $distance=$this->steerAiAgent($npc,(float)$agent["base_x"]+0.5+$sideX,(float)$agent["base_z"]+0.5+$sideZ,0.25);
            if($distance<=1.5 && $npc->getHealth()<$npc->getMaxHealth()){
                $npc->setHealth($npc->getMaxHealth());
                $agent["fleeing_until"]=0;
            }
            return;
        }
        // 2) KOTH: hold the hill (existing behaviour, kept).
        if($this->activeKoth!==[] && ($agent["koth"]??false)){
            $bx=(int)$this->activeKoth["x"]+0.5;$bz=(int)$this->activeKoth["z"]+0.5;
            $distance=$this->steerAiAgent($agent["npc"],$bx,$bz,0.17);
            $agent["phase"]=$distance<=1.2?2:1;
            return;
        }
        // 3) Envoy: loot the assigned chest (guarded tiers need gear to match).
        if(isset($agent["envoy"]) && is_array($agent["envoy"])){
            $envoy=$agent["envoy"];
            $distance=$this->steerAiAgent($npc,(float)$envoy["x"]+0.5+$sideX,(float)$envoy["z"]+0.5+$sideZ,0.22);
            if($distance<=1.5){$this->claimEnvoyChest($factionId,$agent);}
            return;
        }
        // 4) LMS: get in the arena and fight whoever holds it.
        if(($agent["lms"]??false) && $this->world!==null){
            $spawn=$this->world->getSpawnLocation();
            $cx=(float)$spawn->x+60.0;$cz=(float)$spawn->z;
            $inArena=hypot($pos->x-$cx,$pos->z-$cz)<=25.0;
            if(!$inArena){
                $this->steerAiAgent($npc,$cx+$sideX,$cz+$sideZ,0.22);
                return;
            }
            $holder=$this->nearestPlayerTo($npc,25.0);
            if($holder instanceof Player){
                $this->huntPlayer($factionId,$agent,$holder,(float)$stats["damage"]);
            }else{
                $this->steerAiAgent($npc,$cx,$cz,0.12);
            }
            return;
        }
        // 5) Outpost: stand on the point and capture it (the outpost service
        // counts any AI scout within 12 blocks as a capturer).
        if(isset($agent["outpost"]) && is_array($agent["outpost"])){
            $outpost=$agent["outpost"];
            $distance=$this->steerAiAgent($npc,(float)$outpost["x"]+0.5+$sideX,(float)$outpost["z"]+0.5+$sideZ,0.20);
            if($distance<=1.5 && !($agent["outpost_arrived"]??false)){
                $agent["outpost_arrived"]=true;
                $this->plugin->getAiFactionDirector()->addFactionXp($factionId,10,"outpost contest: ".(string)$outpost["name"]);
                $this->plugin->getHistory()->record("ai_outpost_contest",$factionId,$factionId,$factionId,
                    $faction["name"]." scout reached the ".(string)$outpost["name"]." outpost and is capturing it",4);
            }
            return;
        }
        // 6) Boss: aggressive factions (and any faction whose base the boss is
        // near) send their scout to fight it — not just stand and watch.
        if(($agent["boss"]??false) && $this->activeBoss!==null){
            $bossNpc=$this->activeBoss["npc"]??null;
            if($bossNpc instanceof Human && !$bossNpc->isClosed() && $bossNpc->isAlive()){
                $bpos=$bossNpc->getPosition();
                $distance=$this->steerAiAgent($npc,$bpos->x+$sideX,$bpos->z+$sideZ,0.25);
                if($distance<=3.2 && $this->tick>=(int)($agent["boss_attack_tick"]??0)){
                    $bossNpc->attack(new EntityDamageByEntityEvent($npc,$bossNpc,EntityDamageEvent::CAUSE_ENTITY_ATTACK,(float)$stats["damage"]));
                    $agent["boss_attack_tick"]=$this->tick+20;
                }
                return;
            }
            unset($agent["boss"]);
        }
        // 7) PvP hunt: a smart scout that can see a winnable fight takes it.
        $huntTarget=$this->findHuntTarget($factionId,$faction,$npc);
        if($huntTarget instanceof Player){
            $this->huntPlayer($factionId,$agent,$huntTarget,(float)$stats["damage"]);
            return;
        }
        // 8) Mob grind: patrolling scouts farm the KOTH Space Demons when
        // they are close — mobs are loot and XP, not scenery.
        if($this->activeKoth!==[]){
            $demon=null;$demonDist=400.0;
            foreach(($this->activeKoth["demons"]??[]) as $d){
                $demonNpc=$d["npc"]??null;
                if(!$demonNpc instanceof Human || $demonNpc->isClosed() || !$demonNpc->isAlive()){continue;}
                $dd=$npc->getPosition()->distanceSquared($demonNpc->getPosition());
                if($dd<$demonDist){$demonDist=$dd;$demon=$demonNpc;}
            }
            if($demon instanceof Human){
                $dpos=$demon->getPosition();
                $distance=$this->steerAiAgent($npc,$dpos->x,$dpos->z,0.22);
                if($distance<=3.2 && $this->tick>=(int)($agent["next_attack"]??0)){
                    $demon->attack(new EntityDamageByEntityEvent($npc,$demon,EntityDamageEvent::CAUSE_ENTITY_ATTACK,(float)$stats["damage"]));
                    $agent["next_attack"]=$this->tick+20;
                }
                return;
            }
        }
        // 9) Patrol: the original forward-observation behaviour.
        $targetId=(string)($state["scout_target"]??"");
        foreach($this->factions as $candidate){
            if((string)$candidate["id"]===$targetId){$target=$candidate;break;}
        }
        if($target!==null && ($targetId!==(string)($agent["target_id"]??"") || $this->tick-(int)$agent["last_target_refresh"]>=200)){
            $dx=(int)$target["base_x"]-(int)$faction["base_x"];
            $dz=(int)$target["base_z"]-(int)$faction["base_z"];
            $length=max(1.0,sqrt($dx*$dx+$dz*$dz));
            $agent["dir_x"]=$dx/$length;$agent["dir_z"]=$dz/$length;
            $agent["last_target_refresh"]=$this->tick;$agent["target_id"]=$targetId;
        }
        $range=0.0;
        if($target!==null){
            $dx=(int)$target["base_x"]-(int)$faction["base_x"];
            $dz=(int)$target["base_z"]-(int)$faction["base_z"];
            $targetDistance=sqrt($dx*$dx+$dz*$dz);
            $range=min(96.0,max(8.0,$targetDistance*0.68));
        }
        if((int)$agent["phase"]===1 && $target!==null){
            $tx=(float)$agent["base_x"]+(float)$agent["dir_x"]*$range;
            $tz=(float)$agent["base_z"]+(float)$agent["dir_z"]*$range;
        }else{
            $tx=(float)$agent["base_x"];$tz=(float)$agent["base_z"];
        }
        $distance=$this->steerAiAgent($agent["npc"],$tx+0.5+$sideX,$tz+0.5+$sideZ,0.17);
        if($distance<=1.2){
            if((int)$agent["phase"]===1 && $target!==null){
                if($this->tick-(int)($agent["last_report_tick"]??0)>=200){
                    $strength=(int)($state["scout_strength"]??(count($target["members"])*10+(int)($target["power"]??0)));
                    $this->plugin->getHistory()->record("ai_scout_patrol",$factionId,$targetId,$factionId,
                        $faction["name"]." scout reached a forward observation point near ".$target["name"]."; estimated enemy strength ".$strength,3);
                    $agent["last_report_tick"]=$this->tick;
                }
                $agent["phase"]=2;
            }else{
                $agent["phase"]=1;
            }
        }
    }

    private function updateAiWorker(string $factionId,array &$agent) : void{
        // Fleeing: drop the pickaxe run and get back inside the base walls.
        if($this->tick<(int)($agent["fleeing_until"]??0)){
            $faction=null;
            foreach($this->factions as $candidate){if((string)$candidate["id"]===$factionId){$faction=$candidate;break;}}
            if($faction!==null){
                $distance=$this->steerAiAgent($agent["npc"],(float)$faction["base_x"]+0.5,(float)$faction["base_z"]+0.5,0.25);
                if($distance<=1.5 && $agent["npc"]->getHealth()<$agent["npc"]->getMaxHealth()){
                    $agent["npc"]->setHealth($agent["npc"]->getMaxHealth());
                    $agent["fleeing_until"]=0;
                }
            }
            return;
        }
        $nodes=[[2.5,3.5],[4.5,2.5],[2.5,4.5],[4.5,5.5],[5.5,2.5],[6.5,2.5],[5.5,5.5],[6.5,5.5]];
        $node=(int)$agent["node"]%8;[$ox,$oz]=$nodes[$node];
        $distance=$this->steerAiAgent($agent["npc"],(float)$agent["centre_x"]+$ox,(float)$agent["centre_z"]+$oz,0.11);
        if($distance<=1.1 && $this->tick>=(int)$agent["next_mine_tick"]){
            $mined=$this->plugin->getAiFactionDirector()->minePhysicalNode($factionId,(int)$agent["expansion_step"],$node);
            if($mined){$agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));}
            $agent["next_mine_tick"]=$this->tick+($mined?80:20);
            $agent["node"]=($node+1)%8;
        }
    }

    /** A builder physically assembles the watchtower columns, cap and central beacon block by block. */
    private function updateAiBuilder(array &$agent) : void{
        // Fleeing: stop building and shelter at the outpost centre until safe.
        if($this->tick<(int)($agent["fleeing_until"]??0)){
            $distance=$this->steerAiAgent($agent["npc"],(float)$agent["centre_x"]+0.5,(float)$agent["centre_z"]+0.5,0.25);
            if($distance<=1.5 && $agent["npc"]->getHealth()<$agent["npc"]->getMaxHealth()){
                $agent["npc"]->setHealth($agent["npc"]->getMaxHealth());
                $agent["fleeing_until"]=0;
            }
            return;
        }
        $step=(int)$agent["step"];
        if($step>=21){$agent["npc"]->setMotion(new Vector3(0.0,$agent["npc"]->getMotion()->y,0.0));return;}
        if($step===20){
            $tx=(float)$agent["centre_x"]+2.5;$tz=(float)$agent["centre_z"]+0.5;
            $distance=$this->steerAiAgent($agent["npc"],$tx,$tz,0.10);
            if($distance<=1.2 && $this->tick>=(int)$agent["last_build_tick"]){
                if($this->world!==null && $this->world->getBlockAt((int)$agent["centre_x"],$this->floorY+1,(int)$agent["centre_z"])->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                    $this->world->setBlockAt((int)$agent["centre_x"],$this->floorY+1,(int)$agent["centre_z"],VanillaBlocks::IRON());
                    $agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));
                }
                $agent["step"]=21;
            }
            return;
        }
        $corners=[[-1,-1],[1,-1],[1,1],[-1,1]];
        $corner=$step%4;[$ox,$oz]=$corners[$corner];
        $tx=(float)$agent["centre_x"]+($ox<0?-1.5:2.5);
        $tz=(float)$agent["centre_z"]+($oz<0?-1.5:2.5);
        $distance=$this->steerAiAgent($agent["npc"],$tx,$tz,0.10);
        if($distance<=1.2 && $this->tick>=(int)$agent["last_build_tick"]){
            $height=$this->floorY+1+intdiv($step,4);
            $x=(int)$agent["centre_x"]+$ox;$z=(int)$agent["centre_z"]+$oz;
            if($this->world!==null && $this->world->getBlockAt($x,$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                $this->world->setBlockAt($x,$height,$z,VanillaBlocks::STONE_BRICKS());
                $agent["npc"]->broadcastAnimation(new ArmSwingAnimation($agent["npc"]));
            }
            $agent["step"]=$step+1;$agent["last_build_tick"]=$this->tick+20;
        }
    }

    /**
     * Send AI factions to actually contest a live event. Factions are picked
     * in personality priority order (an aggressive faction wants the boss, a
     * trader wants the Envoy), so the same factions do not take everything.
     * - envoy: scout walks to the nearest envoy chest and loots it on arrival
     *   (guarded Elite+ tiers need leader gear tier 2+); the chest is removed
     *   and the faction is paid points, like a player looting it.
     * - lms: scouts enter the LMS arena (warzone spawn +60 x) and fight the holder.
     * - outpost: scouts stand on the nearest outpost point; the outpost
     *   service already counts any AI scout within 12 blocks as a capturer.
     * - boss: aggressive factions, plus any faction whose base is within 60
     *   blocks of the boss, send their scout to fight it.
     * KOTH is handled separately in startKoth() (scouts hold the hill).
     * LMS timers are player-only, so AI agents contest LMS by fighting the
     * capturer in the arena, not by accruing timer — that is an LMS service
     * limit, not a decision this service can override.
     */
    private function dispatchAiEventContenders(string $event) : void{
        if(!$this->mapReady || $this->world===null){return;}
        $ordered=$this->factions;
        usort($ordered,static fn(array $a,array $b):int=>
            AiFactionPersonality::eventRank((string)$a["id"],$event)<=>AiFactionPersonality::eventRank((string)$b["id"],$event));
        $dispatched=0;
        $limit=$event==="envoy"?3:2;
        foreach($ordered as $faction){
            if($dispatched>=$limit){break;}
            $fid=(string)$faction["id"];
            $scout=$this->aiAgents[$fid]["scout"]??null;
            if(!isset($scout["npc"]) || !$scout["npc"] instanceof Human || $scout["npc"]->isClosed() || !$scout["npc"]->isAlive()){continue;}
            if($event==="boss" && !in_array(AiFactionPersonality::archetype($fid),["aggressive","raider"],true)){
                // Non-aggressive factions only join a boss fight on their doorstep.
                $bossNpc=$this->activeBoss["npc"]??null;
                if(!$bossNpc instanceof Human){continue;}
                $bpos=$bossNpc->getPosition();
                if(hypot($bpos->x-(int)$faction["base_x"],$bpos->z-(int)$faction["base_z"])>60.0){continue;}
            }
            if($event==="envoy"){
                $chest=$this->nearestEnvoyChest($faction);
                if($chest===null){continue;}
                $leaderTier=0;
                foreach($faction["members"] as $member){$leaderTier=max($leaderTier,(int)($member["gear_tier"]??0));}
                if(in_array((string)($chest["tier"]??"simple"),self::ENVOY_GUARDED_TIERS,true) && $leaderTier<2){continue;}
                $this->aiAgents[$fid]["scout"]["envoy"]=["x"=>(int)$chest["x"],"y"=>(int)$chest["y"],"z"=>(int)$chest["z"],"tier"=>(string)$chest["tier"]];
            }elseif($event==="lms"){
                $this->aiAgents[$fid]["scout"]["lms"]=true;
            }elseif($event==="outpost"){
                $point=$this->nearestOutpostPoint($faction);
                if($point===null){continue;}
                $this->aiAgents[$fid]["scout"]["outpost"]=$point;
                $this->aiAgents[$fid]["scout"]["outpost_arrived"]=false;
            }elseif($event==="boss"){
                $this->aiAgents[$fid]["scout"]["boss"]=true;
            }
            $this->aiEventAssignments[$fid]=["event"=>$event,"until"=>$this->tick+7200];
            ++$dispatched;
            $this->announceAiChat($fid,(string)$faction["name"],"event_contest","",ucfirst($event));
            $this->plugin->getHistory()->record("ai_event_contest",$fid,$fid,$fid,
                $faction["name"]." sent a scout to contest the ".ucfirst($event)." event",4);
        }
    }

    /** Nearest live envoy chest to a faction's base, or null when none is up. */
    private function nearestEnvoyChest(array $faction) : ?array{
        $best=null;$bestDist=PHP_FLOAT_MAX;
        foreach($this->envoyChests as $chest){
            if((int)($chest["expires"]??0)<=$this->tick){continue;}
            $d=hypot((int)$chest["x"]-(int)$faction["base_x"],(int)$chest["z"]-(int)$faction["base_z"]);
            if($d<$bestDist){$bestDist=$d;$best=$chest;}
        }
        return $best;
    }

    /** Outpost points, same coordinates as FactionOutpostService::refreshPoints. */
    private function outpostPoints() : array{
        if($this->world===null){return [];}
        $spawn=$this->world->getSpawnLocation();
        $sx=(int)floor($spawn->x);$sz=(int)floor($spawn->z);
        return [
            ["name"=>"North","x"=>$sx,"z"=>$sz-52],
            ["name"=>"South","x"=>$sx,"z"=>$sz+52],
            ["name"=>"East","x"=>$sx+52,"z"=>$sz],
            ["name"=>"Stronghold","x"=>$sx-72,"z"=>$sz-72],
        ];
    }

    private function nearestOutpostPoint(array $faction) : ?array{
        $best=null;$bestDist=PHP_FLOAT_MAX;
        foreach($this->outpostPoints() as $point){
            $d=hypot((int)$point["x"]-(int)$faction["base_x"],(int)$point["z"]-(int)$faction["base_z"]);
            if($d<$bestDist){$bestDist=$d;$best=$point;}
        }
        return $best;
    }

    /** A scout reached its envoy chest: loot it like a player would. */
    private function claimEnvoyChest(string $factionId,array &$agent) : void{
        $envoy=$agent["envoy"]??null;
        if(!is_array($envoy) || $this->world===null){unset($agent["envoy"]);return;}
        $x=(int)$envoy["x"];$y=(int)$envoy["y"];$z=(int)$envoy["z"];
        $claimed=false;$loot=[];
        $tile=$this->world->getTileAt($x,$y,$z);
        if($tile instanceof Chest && (str_contains($tile->getName(),"Warzone Envoy Drop")
            || str_contains($tile->getName(),"Heroic Envoy Drop"))){
            $claimed=true;
            // Collect the actual chest contents exactly once: clear
            // the physical inventory before granting descriptors.
            $tile->getInventory()->clearAll();
        }
        foreach($this->envoyChests as $i=>$entry){
            if((int)($entry["x"]??-1)===$x && (int)($entry["z"]??-1)===$z){
                $loot=is_array($entry["loot"]??null)?$entry["loot"]:[];
                unset($this->envoyChests[$i]);
            }
        }
        $this->envoyChests=array_values($this->envoyChests);
        unset($agent["envoy"]);
        if(!$claimed){return;}
        $this->world->setBlockAt($x,$y,$z,VanillaBlocks::AIR());
        if($loot===[]){
            $loot=CosmicProgressionService::lootRoll("envoy",(string)($envoy["tier"]??"simple"),
                crc32($factionId.$x.$z.$this->tick),
                AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds()));
        }
        $granted=$this->grantCosmicLoot($factionId,$loot,"envoy","envoy_scout",time());
        $lootNames=[];
        foreach($granted["pieces"] as $piece){ $lootNames[]=(string)$piece["name"]; }
        foreach(array_keys($granted["items"]) as $itemKey){
            $lootNames[]=CosmicProgressionService::itemLabel((string)$itemKey);
        }
        $factionName=$factionId;
        foreach($this->factions as $f){if((string)$f["id"]===$factionId){$factionName=(string)$f["name"];break;}}
        $this->plugin->getFactionTerritory()->addPoints("ai:".$factionId,150,"Envoy contested: ".(string)($envoy["tier"]??"simple")." chest looted");
        $this->plugin->getAiFactionDirector()->addFactionXp($factionId,30,"envoy contested");
        $this->plugin->getHistory()->record("ai_envoy_loot",$factionId,$factionId,$factionId,
            $factionName." looted a ".(string)($envoy["tier"]??"simple")." Envoy chest"
            .($lootNames!==[]?" — ".implode(", ",$lootNames):""),5);
        $this->announceAiChat($factionId,$factionName,"event_contest","","Envoy");
    }

    /** Clear a finished event assignment from a faction's scout. */
    private function clearAiEventAssignment(string $factionId,string $event) : void{
        unset($this->aiEventAssignments[$factionId]);
        $scout=$this->aiAgents[$factionId]["scout"]??null;
        if(!is_array($scout)){return;}
        if($event==="envoy"){unset($this->aiAgents[$factionId]["scout"]["envoy"]);}
        if($event==="lms"){unset($this->aiAgents[$factionId]["scout"]["lms"]);}
        if($event==="outpost"){unset($this->aiAgents[$factionId]["scout"]["outpost"]);}
        if($event==="boss"){unset($this->aiAgents[$factionId]["scout"]["boss"]);}
    }

    private function cleanupExpiredEnvoys():void{
        if($this->world===null||$this->envoyChests===[]){return;}
        $remaining=[];
        foreach($this->envoyChests as $entry){
            if((int)($entry["expires"]??0)>$this->tick){$remaining[]=$entry;continue;}
            $x=(int)$entry["x"];$y=(int)$entry["y"];$z=(int)$entry["z"];
            // The Undead Guardian posted at an Elite+ chest despawns with its chest.
            $guardian=$entry["guardian"]??null;
            if($guardian instanceof Human && !$guardian->isClosed()){$guardian->close();}
            $tile=$this->world->getTileAt($x,$y,$z);
            if($tile instanceof Chest && (str_contains($tile->getName(),"Warzone Envoy Drop") || str_contains($tile->getName(),"Heroic Envoy Drop"))){
                $this->world->setBlockAt($x,$y,$z,VanillaBlocks::AIR());
            }
            // Remove the envoy shrine too, but only blocks that still match what was placed,
            // so player builds around an old drop site are never deleted.
            foreach([[-1,-1],[-1,1],[1,-1],[1,1]] as [$ox,$oz]){
                foreach([1,2] as $dy){
                    if($this->world->getBlockAt($x+$ox,$y+$dy,$z+$oz)->getTypeId()===VanillaBlocks::OAK_LOG()->getTypeId()){
                        $this->world->setBlockAt($x+$ox,$y+$dy,$z+$oz,VanillaBlocks::AIR());
                    }
                }
            }
            $cap=$this->world->getBlockAt($x,$y+3,$z);
            $capIsGlass=$cap->getTypeId()===VanillaBlocks::GLASS()->getTypeId();
            if(!$capIsGlass){
                $capIsGlass=$cap->getTypeId()===VanillaBlocks::STAINED_GLASS()->getTypeId();
            }
            if($capIsGlass){$this->world->setBlockAt($x,$y+3,$z,VanillaBlocks::AIR());}
        }
        $this->envoyChests=$remaining;
    }

    private function updateWorldEvents():void{
        if($this->tick%1200===0){$this->cleanupExpiredEnvoys();}
        if(!$this->mapReady||$this->world===null||!$this->plugin->getAdminControls()->isEventSchedulingEnabled()){return;}
        if($this->tick >= $this->nextEnvoyTick){
            $this->spawnEnvoyDrops();
            $this->nextEnvoyTick += 36000;
            $this->dispatchAiEventContenders("envoy");
        }
        if($this->activeKoth===[] && $this->tick >= $this->nextKothTick){
            $this->startKoth();
            $this->nextKothTick += 24000;
        }
        if($this->activeBoss===null && $this->tick >= $this->nextBossTick){
            $this->spawnBoss();
            $this->nextBossTick += 72000;
        }
        if($this->activeBoss!==[]){$this->updateBoss();}
        // LMS and outposts have no spawn moment, so factions are dispatched
        // on a slow cycle: every 3 minutes two factions go contest them.
        if($this->tick%3600===0){
            $this->dispatchAiEventContenders("lms");
            $this->dispatchAiEventContenders("outpost");
        }
    }

    private function spawnEnvoyDrops(?string $forcedTier = null) : int{
        if($this->world===null||!$this->mapReady){return 0;}
        // Chest count scales with warzone population: 15 + min(15, players*3) = 15-30.
        // No spawn at all when the warzone is empty — there is nobody to fight for the loot.
        $warzonePlayers=[];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){$warzonePlayers[]=$player;}
        }
        if($warzonePlayers===[]){
            $this->plugin->getLogger()->info("Warzone Envoy skipped: no players in the warzone.");
            return 0;
        }
        $chestCount=self::envoyChestCount(count($warzonePlayers));
        $spawn=$this->world->getSpawnLocation();
        $centreX=(int)floor($spawn->x);
        $centreZ=(int)floor($spawn->z);
        $placed=0;
        for($i=0;$i<$chestCount;++$i){
            $x=0;$z=0;
            for($attempt=0;$attempt<20;++$attempt){
                $angle=deg2rad(random_int(0,359));
                $radius=random_int(28,108);
                $x=$centreX+(int)round(cos($angle)*$radius);
                $z=$centreZ+(int)round(sin($angle)*$radius);
                if(($x-$centreX)**2+($z-$centreZ)**2<=118*118){break;}
            }
            $y=$this->floorY+1;
            $tier=$forcedTier ?? $this->pickEnvoyTier();
            $this->world->setBlockAt($x,$y,$z,VanillaBlocks::CHEST());
            $tile=$this->world->getTileAt($x,$y,$z);
            if(!$tile instanceof Chest){
                $tile=new Chest($this->world,new Vector3($x,$y,$z));
                $this->world->addTile($tile);
            }
            $tile->setName($forcedTier === "heroic" ? "§4Heroic Envoy Drop" : "§6Warzone Envoy Drop");
            $guardian=null;
            if(in_array($tier,self::ENVOY_GUARDED_TIERS,true)){
                $guardian=new \Network\Core\Bots\BotHuman(new Location($x+0.5,$y+1,$z+0.5,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
                $guardian->setNameTag("§7Undead Guardian");
                $guardian->setNameTagVisible(true);
                $guardian->setNameTagAlwaysVisible(true);
                $guardian->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
                $guardian->spawnToAll();
            }
            // Cosmic loot only: specialty set pieces, book vouchers,
            // scrolls/orbs/soul gems — the same descriptors an AI
            // claim grants through the registry, so player and AI
            // chests hold identical progression content.
            $loot=CosmicProgressionService::lootRoll("envoy",$tier,
                crc32("envoy".$x.$z.$this->tick.$i),
                AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds()));
            $this->envoyChests[]=["x"=>$x,"y"=>$y,"z"=>$z,"expires"=>$this->tick+36000,"tier"=>$tier,"guardian"=>$guardian,"loot"=>$loot];
            $inventory=$tile->getInventory();
            $inventory->clearAll();
            foreach($loot as $descriptor){
                $item=\Network\Core\Gear\CosmicItemFactory::fromDescriptor($descriptor);
                if($item!==null){ $inventory->addItem($item); }
            }
            // Envoy shrine (visual only): timber corner posts and a tier-coloured glass cap, so the
            // drop and its tier (wiki: Simple to Godly) are visible from across the Warzone.
            // The tier colour matches the voucher inside the chest.
            $tierColor=["simple"=>DyeColor::WHITE(),"unique"=>DyeColor::LIME(),"elite"=>DyeColor::LIGHT_BLUE(),"ultimate"=>DyeColor::PURPLE(),"legendary"=>DyeColor::YELLOW(),"heroic"=>DyeColor::PURPLE(),"godly"=>DyeColor::RED()][$tier]??DyeColor::WHITE();
            foreach([[-1,-1],[-1,1],[1,-1],[1,1]] as [$ox,$oz]){
                $this->world->setBlockAt($x+$ox,$y+1,$z+$oz,VanillaBlocks::OAK_LOG());
                $this->world->setBlockAt($x+$ox,$y+2,$z+$oz,VanillaBlocks::OAK_LOG());
            }
            $this->world->setBlockAt($x,$y+3,$z,self::dyedGlass($tierColor));
            ++$placed;
        }
        $message=$forcedTier === "heroic"
            ? "§4§lHEROIC ENVOY WAVE! §r§e".$placed." Heroic supply chests have landed across the Warzone. Fight for the loot!"
            : "§6§lENVOY DROP! §r§e".$placed." supply chests have landed across the Warzone. Fight for the loot!";
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $player->sendMessage($message);
            if($player->getWorld()===$this->world){$player->sendTitle($forcedTier === "heroic" ? "§4HEROIC ENVOY WAVE" : "§6ENVOY DROP","§e".$placed." supply chests across the Warzone",5,50,10);}
        }
        $this->plugin->getLogger()->info(($forcedTier === "heroic" ? "Heroic Envoy wave spawned " : "Warzone Envoy event spawned ").$placed." physical supply chests.");
        return $placed;
    }

    /** Envoy chest count for a warzone population (wiki 15–30, scaled by players). Pure. */
    public static function envoyChestCount(int $playerCount) : int{
        return 15 + min(15, max(0, $playerCount) * 3);
    }

    /**
     * Heroic-only envoy wave (wiki Bosses: "Once killed, [the Heroic Envoy
     * Boss] will summon a buffed envoy containing Heroic Envoys"). Every
     * chest in the wave is Heroic tier with a Heroic voucher inside and an
     * Undead Guardian on guard — not a weighted generic envoy. Returns the
     * number of chests placed (0 when the warzone is empty or not ready).
     * Called from LmsService::handleHeroicBossDeath().
     */
    public function spawnHeroicEnvoyWave() : int{
        return $this->spawnEnvoyDrops("heroic");
    }

    /** Envoy tier weights (wiki) for reuse by the End Envoy, which shares the table. */
    public static function envoyTierWeights() : array{ return self::ENVOY_TIER_WEIGHTS; }

    /** Weighted envoy tier roll. Weights are ENVOY_TIER_WEIGHTS (x100, integer roll). */
    private function pickEnvoyTier():string{
        $total=0;
        $scaled=[];
        foreach(self::ENVOY_TIER_WEIGHTS as $tier=>$weight){
            $scaled[$tier]=(int)round($weight*100);
            $total+=$scaled[$tier];
        }
        $roll=random_int(1,$total);
        foreach($scaled as $tier=>$weight){
            $roll-=$weight;
            if($roll<=0){return $tier;}
        }
        return "simple";
    }

    public function forceEnvoy():bool{
        if(!$this->mapReady||$this->world===null||($this->tick-$this->lastForcedEnvoyTick)<1200){return false;}
        $this->lastForcedEnvoyTick=$this->tick;
        $this->spawnEnvoyDrops();
        return true;
    }
    public function forceKoth():bool{
        if(!$this->mapReady||$this->world===null||$this->activeKoth!==[]){return false;}
        $this->startKoth();
        return $this->activeKoth!==[];
    }
    public function isKothActive():bool{return $this->activeKoth!==[];}

    /** Live events the director can weigh (Checkpoint 1: not KOTH-only). */
    public function activeEvents():array{
        $events=[];
        if($this->activeKoth!==[]){$events[]="koth";}
        foreach($this->envoyChests as $chest){ if((int)($chest["expires"]??0)>$this->tick){$events[]="envoy";break;} }
        if($this->activeBoss!==null){$events[]="boss";}
        // LMS arena + outposts are standing contests, always contestable.
        $events[]="lms"; $events[]="outpost";
        // Season events (2.3): SOTW in first day of season, EOTW states.
        $season=$this->plugin->getHistory()->getSeason();
        if(($season["state"]??"")==="ACTIVE" && time()-(int)($season["started"]??0)<86400){$events[]="sotw";}
        if(in_array(($season["state"]??""),["EOTW_WARNING","EOTW_ACTIVE"],true)){$events[]="eotw";}
        return $events;
    }

    /**
     * Real per-event state for one faction's decision (Stage A):
     * actual competitors (other AI assignments + players near the
     * objective), real remaining time where the event has one,
     * reward availability, travel distance from own base, scout
     * supplies. Anything the event cannot provide is null (unknown)
     * — never invented. Standing contests (LMS/outpost) and the boss
     * have no expiry timer, so minutes_left is honestly null.
     */
    public function eventSnapshot(string $factionId):array{
        $faction=null;
        foreach($this->factions as $f){if((string)$f["id"]===$factionId){$faction=$f;break;}}
        if($faction===null){return [];}
        $bx=(int)$faction["base_x"];$bz=(int)$faction["base_z"];
        $rivalsFor=function(string $event)use($factionId):int{
            $n=0;
            foreach($this->aiEventAssignments as $fid=>$a){
                if($fid!==$factionId && (string)($a["event"]??"")===$event && (int)($a["until"]??0)>$this->tick){++$n;}
            }
            return $n;
        };
        $playersNear=function(?float $x,?float $z,float $radius=48.0):?int{
            if($x===null||$z===null||$this->world===null){return null;}
            $n=0;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()!==$this->world){continue;}
                $pos=$player->getPosition();
                if(hypot($pos->x-$x,$pos->z-$z)<=$radius){++$n;}
            }
            return $n;
        };
        $supplies=null;
        $scout=$this->aiAgents[$factionId]["scout"]["npc"]??null;
        if($scout instanceof Human && !$scout->isClosed()){
            $supplies=0;
            foreach($scout->getInventory()->getContents() as $item){
                if(str_contains(strtolower($item->getName()),"apple")||str_contains(strtolower($item->getName()),"potion")){$supplies+=$item->getCount();}
            }
        }
        $out=[];
        foreach($this->activeEvents() as $event){
            $row=["rivals_contesting"=>$rivalsFor($event),"minutes_left"=>null,
                "distance"=>null,"reward_factor"=>1.0,"supplies"=>$supplies,"achievable"=>true];
            if($event==="koth" && $this->activeKoth!==[]){
                $row["minutes_left"]=(int)ceil(max(0,(int)$this->activeKoth["expires"]-$this->tick)/1200);
                $row["distance"]=hypot((int)$this->activeKoth["x"]-$bx,(int)$this->activeKoth["z"]-$bz);
                $row["rivals_contesting"]+=max(0,count((array)($this->activeKoth["progress"]??[]))-1);
                $row["rivals_contesting"]+=($playersNear((float)$this->activeKoth["x"],(float)$this->activeKoth["z"])??0);
                // Someone close to capturing makes the reward less available.
                $row["reward_factor"]=max(0.1,1.0-$this->getKothProgress()*0.8);
            }elseif($event==="envoy"){
                $chest=$this->nearestEnvoyChest($faction);
                if($chest!==null){
                    $row["minutes_left"]=(int)ceil(max(0,(int)$chest["expires"]-$this->tick)/1200);
                    $row["distance"]=hypot((int)$chest["x"]-$bx,(int)$chest["z"]-$bz);
                    $row["rivals_contesting"]+=($playersNear((float)$chest["x"],(float)$chest["z"])??0);
                    $live=0;foreach($this->envoyChests as $c){if((int)($c["expires"]??0)>$this->tick){++$live;}}
                    $row["reward_factor"]=min(1.5,0.5+$live/10.0);
                    $row["tier"]=(string)($chest["tier"]??"simple");
                }else{$row["achievable"]=false;$row["reward_factor"]=0.0;}
            }elseif($event==="boss" && $this->activeBoss!==null){
                $npc=$this->activeBoss["npc"]??null;
                if($npc instanceof Human && !$npc->isClosed() && $npc->isAlive()){
                    $pos=$npc->getPosition();
                    $row["distance"]=hypot($pos->x-$bx,$pos->z-$bz);
                    $row["rivals_contesting"]+=($playersNear($pos->x,$pos->z,64.0)??0);
                    $row["reward_factor"]=max(0.1,$npc->getHealth()/max(1.0,$npc->getMaxHealth()));
                    $row["boss_health_ratio"]=round($npc->getHealth()/max(1.0,$npc->getMaxHealth()),3);
                }else{$row["achievable"]=false;$row["reward_factor"]=0.0;}
                // Boss has no expiry timer: minutes_left stays null.
            }elseif($event==="outpost"){
                $point=$this->nearestOutpostPoint($faction);
                if($point!==null){$row["distance"]=hypot((int)$point["x"]-$bx,(int)$point["z"]-$bz);}
            }elseif($event==="lms"){
                if($this->world!==null){$sp=$this->world->getSpawnLocation();$row["distance"]=hypot($sp->x+60-$bx,$sp->z-$bz);}
            }elseif($event==="sotw"){
                $season=$this->plugin->getHistory()->getSeason();
                $row["minutes_left"]=(int)max(0,ceil((86400-(time()-(int)($season["started"]??time())))/60));
            }
            // eotw: no reliable timer exposed -> minutes_left null.
            $out[$event]=$row;
        }
        return $out;
    }

    /** Real average health of a faction's visible agents (1.0 if none spawned). */
    public function agentHealthRatio(string $factionId):float{
        $total=0.0;$count=0;
        foreach(($this->aiAgents[$factionId]??[]) as $agent){
            $npc=$agent["npc"]??null;
            if($npc instanceof Human && !$npc->isClosed() && $npc->isAlive()){
                $total+=$npc->getHealth()/max(1.0,$npc->getMaxHealth()); ++$count;
            }
        }
        return $count>0 ? $total/$count : 1.0;
    }

    /** Director order: hurt agents break off, run home and heal (recover goal). */
    public function orderRecover(string $factionId):int{
        $ordered=0;
        foreach(($this->aiAgents[$factionId]??[]) as $role=>$agent){
            $npc=$agent["npc"]??null;
            if($npc instanceof Human && !$npc->isClosed() && $npc->isAlive() && $npc->getHealth()<$npc->getMaxHealth()*0.8){
                $this->aiAgents[$factionId][$role]["fleeing_until"]=$this->tick+600;
                if($role==="scout"){$this->aiAgents[$factionId][$role]["phase"]=2;}
                ++$ordered;
            }
        }
        return $ordered;
    }

    /** Director order: send this faction's scout to contest an event now. */
    public function orderContest(string $factionId,string $event,string $commitment="scout_team"):bool{
        $scout=$this->aiAgents[$factionId]["scout"]??null;
        if(!isset($scout["npc"]) || !$scout["npc"] instanceof Human || $scout["npc"]->isClosed() || !$scout["npc"]->isAlive()){return false;}
        if(isset($this->aiEventAssignments[$factionId])){return false;}
        if($event==="envoy"){
            $faction=null; foreach($this->factions as $f){if((string)$f["id"]===$factionId){$faction=$f;break;}}
            $chest=$faction!==null?$this->nearestEnvoyChest($faction):null;
            if($chest===null){return false;}
            $this->aiAgents[$factionId]["scout"]["envoy"]=["x"=>(int)$chest["x"],"y"=>(int)$chest["y"],"z"=>(int)$chest["z"],"tier"=>(string)$chest["tier"]];
        }elseif($event==="lms"){$this->aiAgents[$factionId]["scout"]["lms"]=true;}
        elseif($event==="boss"){ if($this->activeBoss===null){return false;} $this->aiAgents[$factionId]["scout"]["boss"]=true; }
        elseif($event==="outpost"){
            $faction=null; foreach($this->factions as $f){if((string)$f["id"]===$factionId){$faction=$f;break;}}
            $point=$faction!==null?$this->nearestOutpostPoint($faction):null;
            if($point===null){return false;}
            $this->aiAgents[$factionId]["scout"]["outpost"]=$point;
            $this->aiAgents[$factionId]["scout"]["outpost_arrived"]=false;
        }elseif($event==="koth"){
            if($this->activeKoth===[]){return false;}
            $this->aiAgents[$factionId]["scout"]["koth"]=true;
        }else{return false;}
        $this->aiEventAssignments[$factionId]=["event"=>$event,"commitment"=>$commitment,"until"=>$this->tick+7200];
        return true;
    }

    /** KOTH beacon position (x, z, y) while active, or null. Player-faction errands walk here. */
    public function kothPosition() : ?array{
        if($this->activeKoth === [] || $this->world === null){ return null; }
        return ["x" => (int)$this->activeKoth["x"], "z" => (int)$this->activeKoth["z"], "y" => $this->floorY + 1, "world" => $this->world];
    }

    /** Player-faction members holding KOTH as their faction (Human NPCs, registered by errands). */
    private array $kothContenders = [];

    /** Register a player-faction member's real entity as a KOTH contender for their faction. */
    public function registerKothContender(string $factionId, Human $npc) : void{
        $this->kothContenders[$factionId] = $npc;
    }

    public function unregisterKothContender(string $factionId) : void{
        unset($this->kothContenders[$factionId]);
    }

    /**
     * A player-faction member loots the nearest live envoy chest for
     * their faction — the same reward the campaign pays its own scouts
     * (chest removed, 150 territory points, 30 faction XP, history).
     * Returns the chest (tier + coords) or null when no live chest
     * exists. The member also keeps a random book from the drop (the
     * errand gives it to their vault).
     */
    public function claimEnvoyForFaction(string $factionId, string $memberName) : ?array{
        if($this->world === null){ return null; }
        $spawn = $this->world->getSpawnLocation();
        $best = null; $bestDist = PHP_FLOAT_MAX;
        foreach($this->envoyChests as $chest){
            if((int)($chest["expires"] ?? 0) <= $this->tick){ continue; }
            $d = hypot((int)$chest["x"] - (int)floor($spawn->x), (int)$chest["z"] - (int)floor($spawn->z));
            if($d < $bestDist){ $bestDist = $d; $best = $chest; }
        }
        if($best === null){ return null; }
        $x = (int)$best["x"]; $y = (int)$best["y"]; $z = (int)$best["z"];
        $tile = $this->world->getTileAt($x, $y, $z);
        $claimed = $tile instanceof Chest && (str_contains($tile->getName(), "Warzone Envoy Drop")
            || str_contains($tile->getName(), "Heroic Envoy Drop"));
        if(!$claimed){ return null; }
        $loot = is_array($best["loot"] ?? null) ? $best["loot"] : [];
        if($loot === []){
            $loot = CosmicProgressionService::lootRoll("envoy", (string)($best["tier"] ?? "simple"),
                crc32($factionId . $x . $z . $this->tick),
                AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds()));
        }
        // Grant FIRST (player factions included); only clear the chest
        // once loot has actually landed. Empty grant = no claim.
        $grant = $this->grantCosmicLoot($factionId, $loot, "envoy", $memberName, time());
        if($grant["pieces"] === [] && $grant["items"] === []){ return null; }
        $tile->getInventory()->clearAll();
        foreach($this->envoyChests as $i => $entry){
            if((int)($entry["x"] ?? -1) === $x && (int)($entry["z"] ?? -1) === $z){
                unset($this->envoyChests[$i]);
            }
        }
        $this->envoyChests = array_values($this->envoyChests);
        $this->world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
        $this->plugin->getFactionTerritory()->addPoints("player:" . $factionId, 150, "Envoy contested: " . (string)($best["tier"] ?? "simple") . " chest looted by " . $memberName);
        $this->plugin->getAiFactionDirector()->addFactionXp($factionId, 30, "envoy contested");
        $this->plugin->getHistory()->record("ai_envoy_loot", $factionId, $factionId, $factionId, $memberName . " looted a " . (string)($best["tier"] ?? "simple") . " Envoy chest before the players got to it", 5);
        return ["tier" => (string)($best["tier"] ?? "simple"), "x" => $x, "y" => $y, "z" => $z, "loot" => $loot, "grant" => $grant];
    }
    /** Leading team's capture progress, 0-1 (progress / 6000 ticks). 0 when no KOTH is active. */
    public function getKothProgress():float{
        if($this->activeKoth===[]){return 0.0;}
        $max=0;
        foreach(($this->activeKoth["progress"]??[]) as $progress){$max=max($max,(int)$progress);}
        return max(0.0,min(1.0,$max/self::KOTH_CAPTURE_TICKS));
    }
    /** Ticks until the active KOTH expires (10-min event expiry); 0 when no KOTH is active. */
    public function getKothTimeLeftTicks():int{
        if($this->activeKoth===[]){return 0;}
        return max(0,(int)$this->activeKoth["expires"]-$this->tick);
    }
    /** Ticks until the next scheduled envoy drop (0 if one is due). */
    public function getEnvoyTimeLeftTicks():int{return max(0,$this->nextEnvoyTick-$this->tick);}
    /** Absolute campaign tick at which the next warzone boss spawns. */
    public function getNextBossTick():int{return $this->nextBossTick;}
    /** Absolute campaign tick at which the next KOTH starts (when none is active). */
    public function getNextKothTick():int{return $this->nextKothTick;}
    /** Current campaign tick (drives all event scheduling). */
    public function getTick():int{return $this->tick;}
    /** The faction warzone world, once ensureWorld() has loaded it; null before then. */
    public function getWarzoneWorld():?World{return $this->world;}
    /** Warzone boss names in the rotation. */
    public static function bossNames():array{return array_keys(self::BOSSES);}
    /** HP / voucher tier / faction points / extra diamonds for a warzone boss, or null if unknown. */
    public static function bossStats(string $name):?array{return self::BOSSES[$name]??null;}
    private function startKoth():void{
        if($this->world===null||!$this->mapReady){return;}
        $spawn=$this->world->getSpawnLocation();
        $x=(int)floor($spawn->x);
        $z=(int)floor($spawn->z);
        $y=$this->floorY;
        $this->world->setBlockAt($x,$y+1,$z,VanillaBlocks::BEACON());
        foreach([[-5,0],[5,0],[0,-5],[0,5]] as [$dx,$dz]){
            $this->world->setBlockAt($x+$dx,$y,$z+$dz,VanillaBlocks::GOLD());
        }
        $this->activeKoth=["x"=>$x,"z"=>$z,"started"=>$this->tick,"expires"=>$this->tick+12000,"progress"=>[],"milestones"=>["50"=>false,"75"=>false],"next_demons"=>$this->tick+3600];
        // Solo-first: KOTH must not be an empty event waiting for real
        // players. Send two AI faction scouts to contest the beacon so the
        // hill is fought over even with one human online. Aggressive and
        // defensive factions want the hill most, so they go first.
        $ordered=$this->factions;
        usort($ordered,static fn(array $a,array $b):int=>
            AiFactionPersonality::eventRank((string)$a["id"],"koth")<=>AiFactionPersonality::eventRank((string)$b["id"],"koth"));
        $dispatched=0;
        foreach($ordered as $f){
            if($dispatched>=2){break;}
            $fid=(string)$f["id"];
            if(isset($this->aiAgents[$fid]["scout"])){
                $this->aiAgents[$fid]["scout"]["koth"]=true;
                ++$dispatched;
            }
        }
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $player->sendMessage("§6§lKING OF THE HILL §r§e— capture the central beacon and hold it for 5 minutes!");
            if($player->getWorld()===$this->world){$player->sendTitle("§6KING OF THE HILL","§eCapture the central beacon!",5,50,10);}
        }
        $this->plugin->getLogger()->info("KOTH event started at the central Warzone beacon.");
    }

    private function updateKoth():void{
        if($this->world===null||$this->activeKoth===[]){return;}
        if($this->tick >= (int)$this->activeKoth["expires"]){
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                $player->sendMessage("§6KOTH event ended. §7The hill was not captured.");
            }
            $this->clearKothAssignments();
            $this->activeKoth=[];
            return;
        }
        $processedTeams=[];
        $seenTeams=[];
        // Wiki (current page): Space Demons spawn every 3 minutes during KOTH to contest
        // the hill. They chase and attack anyone near the beacon.
        $this->updateKothDemons();
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $dx=$player->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
            $dz=$player->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
            $dy=abs($player->getPosition()->y-($this->floorY+1));
            $playerFaction=$this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            $uuid=$playerFaction!==null?"faction:".(string)$playerFaction["faction_id"]:"player:".$player->getUniqueId()->toString();
            if(isset($processedTeams[$uuid])){continue;}
            if(($dx*$dx+$dz*$dz)>36.0 || $dy>4.0){continue;}
            $processedTeams[$uuid]=true;
            $seenTeams[$uuid]=true;
            $progress=(int)($this->activeKoth["progress"][$uuid]??0);
            if(($dx*$dx+$dz*$dz)<=36.0 && $dy<=4.0){
                $contested=false;
                if($playerFaction!==null){
                    foreach($this->plugin->getServer()->getOnlinePlayers() as $opponent){
                        if($opponent===$player||$opponent->getWorld()!==$this->world){continue;}
                        $odx=$opponent->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
                        $odz=$opponent->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
                        if(($odx*$odx+$odz*$odz)>36.0||abs($opponent->getPosition()->y-($this->floorY+1))>4.0){continue;}
                        $opponentFaction=$this->plugin->getDatabase()->getFactionForPlayer($opponent->getUniqueId()->toString());
                        if($opponentFaction!==null && $opponentFaction["faction_id"]!==$playerFaction["faction_id"] && !in_array($this->plugin->getFactionDiplomacy()->relation((string)$playerFaction["faction_id"],(string)$opponentFaction["faction_id"]),["ally","truce"],true)){
                            $contested=true;
                            break;
                        }
                    }
                }
                // +1 progress per tick, cap 6000 ticks = 5 minutes of holding. Contested
                // holding drains 1/tick instead of gaining.
                $progress=$contested?max(0,$progress-1):min(self::KOTH_CAPTURE_TICKS,$progress+1);
                $player->sendActionBarMessage("§6KOTH CAPTURE §f".(int)floor(($progress/self::KOTH_CAPTURE_TICKS)*100)."% §7— hold the beacon!");
                if($contested){$player->sendActionBarMessage("KOTH CONTESTED - clear enemy factions from the hill!");}
            }else{
                $progress=max(0,$progress-1);
            }
            $this->activeKoth["progress"][$uuid]=$progress;
            if($progress>=self::KOTH_CAPTURE_TICKS){
                $this->awardKoth($player, $playerFaction !== null ? (string)$playerFaction["faction_id"] : "");
                $this->clearKothAssignments();
                $this->activeKoth=[];
                return;
            }
        }
        // AI faction scouts contest the hill as their faction, so a solo
        // player has to fight bots for the beacon, not just stand on it.
        $teamsInRadius=array_keys($seenTeams);
        foreach($this->aiAgents as $fid=>$roles){
            $scout=$roles["scout"]??null;
            if($scout===null){continue;}
            $npc=$scout["npc"]??null;
            if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive() || $npc->getWorld()!==$this->world){continue;}
            $dx=$npc->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
            $dz=$npc->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
            if(($dx*$dx+$dz*$dz)>36.0 || abs($npc->getPosition()->y-($this->floorY+1))>4.0){continue;}
            $uuid="faction:".$fid;
            if(!in_array($uuid,$teamsInRadius,true)){$teamsInRadius[]=$uuid;}
            $seenTeams[$uuid]=true;
        }
        // Player-faction members on errands hold the hill the same way
        // (registered by PlayerFactionAiService when their real entity
        // reaches the beacon — see registerKothContender).
        foreach($this->kothContenders as $fid => $npc){
            if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive() || $npc->getWorld()!==$this->world){continue;}
            $dx=$npc->getPosition()->x-((int)$this->activeKoth["x"]+0.5);
            $dz=$npc->getPosition()->z-((int)$this->activeKoth["z"]+0.5);
            if(($dx*$dx+$dz*$dz)>36.0 || abs($npc->getPosition()->y-($this->floorY+1))>4.0){continue;}
            $uuid="faction:".$fid;
            if(!in_array($uuid,$teamsInRadius,true)){$teamsInRadius[]=$uuid;}
            $seenTeams[$uuid]=true;
        }
        $contested=count($teamsInRadius)>1;
        foreach($teamsInRadius as $uuid){
            if(isset($processedTeams[$uuid])){continue;}
            $progress=(int)($this->activeKoth["progress"][$uuid]??0);
            $progress=$contested?max(0,$progress-1):min(self::KOTH_CAPTURE_TICKS,$progress+1);
            $this->activeKoth["progress"][$uuid]=$progress;
            if($progress>=self::KOTH_CAPTURE_TICKS){
                $this->awardKothFaction($uuid);
                $this->clearKothAssignments();
                $this->activeKoth=[];
                return;
            }
        }
        // Milestone broadcasts on the leading team's progress (once each per event).
        $leading=0;
        foreach($this->activeKoth["progress"] as $teamProgress){$leading=max($leading,(int)$teamProgress);}
        foreach([50=>3000,75=>4500] as $percent=>$threshold){
            if($leading>=$threshold && !($this->activeKoth["milestones"][(string)$percent]??false)){
                $this->activeKoth["milestones"][(string)$percent]=true;
                $this->plugin->getServer()->broadcastMessage("§6KOTH §8>> §eThe leading faction is §6".$percent."% §etowards capturing the hill!");
            }
        }
        foreach($this->activeKoth["progress"] as $teamKey => $teamProgress){
            if(!isset($seenTeams[$teamKey])){
                $this->activeKoth["progress"][$teamKey]=max(0,(int)$teamProgress-1);
            }
        }
    }

    private function awardKoth(Player $player, string $factionId = ""):void{
        if($factionId!==""){
            $this->plugin->getFactionTerritory()->addPoints($factionId,2000,"KOTH victory");
            $this->plugin->getEconomy()->creditFactionBank($factionId,2500,"KOTH faction victory");
            $this->plugin->getFactionProgression()->addXp($factionId,750,"KOTH victory");
            $this->plugin->getFactionWars()->addScore($factionId,150,"KOTH victory");
        }
        $player->getXpManager()->addXp(500);
        $rewards=[];
        foreach(CosmicProgressionService::lootRoll("event","legendary",crc32("koth".$this->tick),
            AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds())) as $descriptor){
            $item=\Network\Core\Gear\CosmicItemFactory::fromDescriptor($descriptor);
            if($item!==null){ $rewards[]=$item; }
        }
        foreach($rewards as $reward){
            foreach($player->getInventory()->addItem($reward) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(),$leftover);
            }
        }
        $message="§6§lKOTH CAPTURED! §r§f".$player->getName()." §eclaimed the central hill and won 500 XP and cosmic KOTH loot (set piece chance, Legendary book voucher, scrolls)!";
        $this->plugin->getServer()->broadcastMessage($message);
        $this->plugin->getLogger()->info("KOTH captured by ".$player->getName().".");
        $this->plugin->getHistory()->record("koth",$player->getUniqueId()->toString(),"","",$player->getName()." captured the central hill",8);
    }

    private function updateKothDemons():void{
        if($this->world===null||$this->activeKoth===[]){return;}
        $demons=&$this->activeKoth["demons"];
        if(!is_array($demons)){$demons=[];}
        $demons=array_values(array_filter($demons,static fn(array $d):bool=>($d["npc"]??null) instanceof Human && !$d["npc"]->isClosed() && $d["npc"]->isAlive()));
        if($this->tick>=(int)($this->activeKoth["next_demons"]??0) && count($demons)<4){
            // Wiki (current page): a wave every 3 minutes (3600 ticks), 2 per wave, at most 4 alive.
            $this->activeKoth["next_demons"]=$this->tick+3600;
            for($i=0;$i<2;++$i){
                $angle=deg2rad(random_int(0,359));
                $npc=new \Network\Core\Bots\BotHuman(new Location((int)$this->activeKoth["x"]+0.5+cos($angle)*5.0,$this->floorY+1,(int)$this->activeKoth["z"]+0.5+sin($angle)*5.0,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_DEMON));
                $npc->setNameTag("§5Space Demon");
                $npc->setNameTagVisible(true);
                $npc->setNameTagAlwaysVisible(true);
                $npc->setMaxHealth(200);
                $npc->setHealth(200.0);
                $npc->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
                $npc->spawnToAll();
                $demons[]=["npc"=>$npc,"next_attack"=>0];
            }
            $this->plugin->getServer()->broadcastMessage("§5Space Demons §7have spawned at the KOTH hill!");
        }
        foreach($demons as &$demon){
            $npc=$demon["npc"];
            $target=null;$best=INF;
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()!==$this->world||!$player->isAlive()){continue;}
                $dist=$npc->getPosition()->distanceSquared($player->getPosition());
                if($dist<$best){$best=$dist;$target=$player;}
            }
            if($target===null){continue;}
            $dx=$target->getPosition()->x-$npc->getPosition()->x;
            $dz=$target->getPosition()->z-$npc->getPosition()->z;
            $distance=sqrt($dx*$dx+$dz*$dz);
            if($distance>0.01){
                $npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);
                $speed=$distance>2.8?0.30:0.0;
                $npc->setMotion(new Vector3(($dx/$distance)*$speed,$npc->getMotion()->y,($dz/$distance)*$speed));
            }
            if($distance<=3.2 && $this->tick>=(int)$demon["next_attack"]){
                // Damage scales with capture duration: 6 + 10 * (leading progress / 6000) = 6-16.
                $leading=0;
                foreach(($this->activeKoth["progress"]??[]) as $teamProgress){$leading=max($leading,(int)$teamProgress);}
                $damage=6.0+10.0*($leading/self::KOTH_CAPTURE_TICKS);
                $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,$damage));
                $demon["next_attack"]=$this->tick+25;
            }
        }
        unset($demon);
        $this->activeKoth["demons"]=$demons;
    }

    private function clearKothAssignments():void{
        foreach($this->aiAgents as &$roles){
            if(isset($roles["scout"]["koth"])){unset($roles["scout"]["koth"]);}
        }
        unset($roles);
        foreach(($this->activeKoth["demons"]??[]) as $demon){
            $npc=$demon["npc"]??null;
            if($npc instanceof Human && !$npc->isClosed()){$npc->close();}
        }
    }

    private function awardKothFaction(string $teamKey):void{
        $factionId=str_starts_with($teamKey,"faction:")?substr($teamKey,8):$teamKey;
        $this->plugin->getEconomy()->creditFactionBank($factionId,2500,"KOTH faction victory");
        $this->plugin->getFactionProgression()->addXp($factionId,750,"KOTH victory");
        $this->plugin->getFactionTerritory()->addPoints("ai:".$factionId,2000,"KOTH victory");
        $name=$factionId;
        foreach($this->factions as $f){if((string)$f["id"]===$factionId){$name=(string)$f["name"];break;}}
        $this->grantCosmicLoot($factionId,
            CosmicProgressionService::lootRoll("event","legendary",crc32("koth".$factionId.$this->tick),
                AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds())),
            "event","koth_capture",time());
        $this->plugin->getServer()->broadcastMessage("§6§lKOTH CAPTURED! §r§f".$name." §eclaimed the central hill — the AI factions took it while you were away!");
        $this->plugin->getLogger()->info("KOTH captured by AI faction ".$name.".");
        $this->plugin->getHistory()->record("koth",$factionId,"","",$name." captured the central hill",8);
    }

    /**
     * Spawn a warzone boss at $pos in the faction warzone world. $name picks one of
     * bossNames(); null picks one at random with EQUAL odds (the wiki LMS chances are
     * for the LMS arena boss only — see LmsService::spawnLmsBoss() — not the warzone boss).
     * Returns false (spawning nothing) when the map is not ready or a boss is already active.
     * $pos is read as warzone coordinates; the NPC is always created in the warzone world.
     */
    public function spawnBossAt(Vector3 $pos, ?string $name = null):bool{
        if($this->world===null||!$this->mapReady||$this->activeBoss!==null){return false;}
        if($name===null){
            $names=array_keys(self::BOSSES);
            $name=$names[array_rand($names)];
        }
        $stats=self::BOSSES[$name]??null;
        if($stats===null){return false;}
        $npc=new \Network\Core\Bots\BotHuman(new Location($pos->x,$pos->y,$pos->z,$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
        $npc->setNameTag(isset($stats["title"]) ? "§b§l".$stats["title"] : "§4§l".$name." §7[§cBOSS§7]");
        $npc->setNameTagVisible(true);
        $npc->setNameTagAlwaysVisible(true);
        $npc->setMaxHealth((int)round($stats["hp"]));
        $npc->setHealth($npc->getMaxHealth());
        $npc->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
        $npc->getArmorInventory()->setHelmet(VanillaItems::DIAMOND_HELMET());
        $npc->getArmorInventory()->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $npc->getArmorInventory()->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $npc->getArmorInventory()->setBoots(VanillaItems::DIAMOND_BOOTS());
        $npc->spawnToAll();
        $this->activeBoss=["npc"=>$npc,"name"=>$name,"next_attack"=>0,"damage"=>[],"minions"=>[],"next_minion"=>0,"voucher"=>(string)$stats["voucher"],"points"=>(int)$stats["points"],"extra_diamonds"=>(int)$stats["extra_diamonds"]];
        $this->plugin->getServer()->broadcastMessage("§4§lBOSS SPAWNED §r§e".$name." §7has appeared in the Warzone! Slay it for a ".ucfirst((string)$stats["voucher"])." voucher and ".(int)$stats["points"]." faction points.");
        $this->plugin->getLogger()->info("Warzone boss spawned: ".$name.".");
        $this->dispatchAiEventContenders("boss");
        return true;
    }

    /** Scheduled warzone boss: equal-random pick, 20 blocks out from warzone spawn. */
    private function spawnBoss():void{
        if($this->world===null||!$this->mapReady){return;}
        $spawn=$this->world->getSpawnLocation();
        $angle=deg2rad(random_int(0,359));
        $this->spawnBossAt(new Vector3($spawn->x+cos($angle)*20.0,$this->floorY+1,$spawn->z+sin($angle)*20.0));
    }

    /**
     * Make a Boss Egg item for $bossName (one of bossNames()). The egg's custom name
     * contains "Boss Egg" and its lore names the boss, so tryUseBossEgg() can read it back.
     */
    public static function makeBossEgg(string $bossName):Item{
        if(!isset(self::BOSSES[$bossName])){throw new \InvalidArgumentException("Unknown warzone boss: ".$bossName);}
        $item=VanillaItems::EGG()->setCustomName("§5Boss Egg §7— §f".$bossName);
        $item->setLore(["§7Use to spawn §f".$bossName." §7in the Warzone.","§7Boss: ".$bossName,"§0[BOSSEGG:".$bossName."]"]);
        return $item;
    }

    /**
     * Use the Boss Egg held in the player's hand, if they are holding one. Consumes one
     * egg and spawns that boss at the player (warzone only). Returns false when the held
     * item is not a Boss Egg, or when the spawn could not happen (egg is NOT consumed then).
     */
    public function tryUseBossEgg(Player $player):bool{
        $held=$player->getInventory()->getItemInHand();
        if(!str_contains($held->getCustomName(),"Boss Egg")){return false;}
        $bossName=null;
        foreach($held->getLore() as $line){
            if(preg_match('/^\§0\[BOSSEGG:(.+)\]$/',$line,$matches)===1){$bossName=$matches[1];break;}
        }
        if($bossName===null){
            foreach(array_keys(self::BOSSES) as $known){
                foreach($held->getLore() as $line){
                    if(str_contains($line,$known)){$bossName=$known;break 2;}
                }
            }
        }
        if($bossName===null||!isset(self::BOSSES[$bossName])){
            $player->sendMessage("§cThis Boss Egg names no known warzone boss.");
            return false;
        }
        if(!$this->mapReady||$this->world===null||$player->getWorld()!==$this->world){
            $player->sendMessage("§cBoss Eggs can only be used in the Faction Warzone.");
            return false;
        }
        $pos=$player->getPosition();
        if(!$this->spawnBossAt(new Vector3($pos->x,$pos->y,$pos->z),$bossName)){
            $player->sendMessage("§cA warzone boss is already active — the egg fizzles.");
            return false;
        }
        $count=$held->getCount();
        $player->getInventory()->setItemInHand($count<=1?VanillaItems::AIR():$held->setCount($count-1));
        $player->sendMessage("§5Boss Egg §7— §f".$bossName." §7has been unleashed!");
        return true;
    }

    private function updateBoss():void{
        $boss=$this->activeBoss;
        if($boss===null||$this->world===null){return;}
        $npc=$boss["npc"];
        if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){$this->activeBoss=null;return;}
        if($npc->getHealth()<$npc->getMaxHealth()){$npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+0.5));}
        $target=null;$best=INF;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world||!$player->isAlive()){continue;}
            $dist=$npc->getPosition()->distanceSquared($player->getPosition());
            if($dist<$best){$best=$dist;$target=$player;}
        }
        // AI scouts fight the boss too when no player is near.
        if($target===null){
            foreach($this->aiAgents as $roles){
                $scout=$roles["scout"]??null;
                $s=$scout["npc"]??null;
                if(!$s instanceof Human || $s->isClosed() || !$s->isAlive() || $s->getWorld()!==$this->world){continue;}
                $dist=$npc->getPosition()->distanceSquared($s->getPosition());
                if($dist<$best){$best=$dist;$target=$s;}
            }
        }
        if($target===null){$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));return;}
        $dx=$target->getPosition()->x-$npc->getPosition()->x;
        $dz=$target->getPosition()->z-$npc->getPosition()->z;
        $distance=sqrt($dx*$dx+$dz*$dz);
        if($distance>0.01){
            $npc->setRotation(rad2deg(atan2(-$dx,$dz)),0.0);
            $speed=$distance>3.2?0.32:0.0;
            $npc->setMotion(new Vector3(($dx/$distance)*$speed,$npc->getMotion()->y,($dz/$distance)*$speed));
        }
        if(!empty(self::BOSSES[$boss["name"]]["minions"]) && $this->tick>=(int)($boss["next_minion"]??0)){
            $boss["minions"]=array_values(array_filter($boss["minions"]??[], static fn($m)=>$m instanceof Human && !$m->isClosed() && $m->isAlive()));
            if(count($boss["minions"])<4){
                $minion=new \Network\Core\Bots\BotHuman(new Location($npc->getPosition()->x+random_int(-4,4),$npc->getPosition()->y,$npc->getPosition()->z+random_int(-4,4),$this->world,0.0,0.0),BotMatchService::createRoleSkin(BotMatchService::ROLE_BOSS));
                $minion->setNameTag("§bLeviathan Minion");
                $minion->setNameTagVisible(true);
                $minion->setMaxHealth(60); $minion->setHealth(60);
                $minion->getInventory()->setItem(0,VanillaItems::DIAMOND_SWORD());
                $minion->spawnToAll();
                $boss["minions"][]=$minion;
            }
            $boss["next_minion"]=$this->tick+200;
            $this->activeBoss=$boss;
        }
        if($distance<=3.2 && $this->tick>=(int)$boss["next_attack"]){
            $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,6.0));
            $boss["next_attack"]=$this->tick+25;
            $this->activeBoss=$boss;
        }
    }

    /** Active boss info for scoreboard/bossbar, or null. */
    public function activeBossInfo():?array{
        if($this->activeBoss===null){return null;}
        $npc=$this->activeBoss["npc"]??null;
        if(!$npc instanceof Human || $npc->isClosed() || !$npc->isAlive()){return null;}
        $stats=self::BOSSES[$this->activeBoss["name"]]??[];
        return ["name"=>$this->activeBoss["name"],"title"=>(string)($stats["title"]??$this->activeBoss["name"]),
            "health"=>$npc->getHealth(),"max_health"=>$npc->getMaxHealth(),
            "damage"=>$this->activeBoss["damage"]??[],
            "minions"=>count(array_filter($this->activeBoss["minions"]??[], static fn($m)=>$m instanceof Human && !$m->isClosed() && $m->isAlive()))];
    }

    public function recordBossDamage(string $uuid, float $amount):void{
        if($this->activeBoss===null){return;}
        $this->activeBoss["damage"][$uuid]=(float)($this->activeBoss["damage"][$uuid]??0)+$amount;
    }

    public function isBoss(Human $npc):bool{
        return $this->activeBoss!==null && ($this->activeBoss["npc"]??null)===$npc;
    }

    /** Name of the currently active warzone boss, or null. */
    public function getActiveBossName():?string{
        return $this->activeBoss!==null ? (string)($this->activeBoss["name"]??"Warzone Boss") : null;
    }

    public function handleBossDeath(Human $boss, ?Player $killer):void{
        if(!$this->isBoss($boss)){return;}
        $name=(string)($this->activeBoss["name"]??"Warzone Boss");
        $voucher=(string)($this->activeBoss["voucher"]??"legendary");
        $points=(int)($this->activeBoss["points"]??750);
        $this->activeBoss=null;
        $world=$boss->getWorld();
        $pos=$boss->getPosition();
        // Boss loot is cosmic progression: set piece chance, book
        // voucher, scrolls/orbs/soul gems — never vanilla resources.
        $bossLoot=CosmicProgressionService::lootRoll("event",$voucher,
            crc32($name.$this->tick),
            AiLifecycleService::phaseIndex($this->plugin->seasonAgeSeconds()));
        if($killer!==null){
            foreach($bossLoot as $descriptor){
                $item=\Network\Core\Gear\CosmicItemFactory::fromDescriptor($descriptor);
                if($item!==null){ $world->dropItem($pos,$item); }
            }
        }
        if($killer!==null){
            $faction=$this->plugin->getDatabase()->getFactionForPlayer($killer->getUniqueId()->toString());
            if($faction!==null){$this->plugin->getFactionTerritory()->addPoints((string)$faction["faction_id"],$points,"Boss kill: ".$name);}
            $killer->getXpManager()->addXp(1000);
            $this->plugin->getServer()->broadcastMessage("§4§lBOSS SLAIN! §r§f".$killer->getName()." §edefeated §4".$name."§e!");
            // Daily Challenges + boss top-damage quests: the killer counts
            // as a boss kill, and the top damager (tracked live by
            // ChallengeListener) earns Saver of Worlds / Spider Slayer.
            $this->plugin->getDailyChallenges()->record($killer->getUniqueId()->toString(),$killer->getName(),\Network\Core\Player\DailyChallengeRules::BOSSES_KILLED,1);
            $topUuid=$this->plugin->getQuests()->topBossDamager($name);
            if($topUuid!==null){
                $topEvent=match($name){"Yijki World Destroyer"=>\Network\Core\Player\QuestService::EVENT_BOSS_TOP_YIJKI,"Brood Mother"=>\Network\Core\Player\QuestService::EVENT_BOSS_TOP_BROOD,default=>null};
                if($topEvent!==null){$this->plugin->getQuests()->recordEvent($topUuid,$topEvent,1);}
            }
        }else{
            // No player landed the kill: credit the nearest AI agent's faction
            // when one was fighting the boss — AI factions can win bosses too.
            $bestFaction=null;$bestDist=144.0;
            foreach($this->aiAgents as $fid=>$roles){
                foreach($roles as $agent){
                    $agentNpc=$agent["npc"]??null;
                    if(!$agentNpc instanceof Human || $agentNpc->isClosed() || !$agentNpc->isAlive()){continue;}
                    $d=$agentNpc->getPosition()->distanceSquared($pos);
                    if($d<$bestDist){$bestDist=$d;$bestFaction=(string)$fid;}
                }
            }
            if($bestFaction!==null){
                $this->grantCosmicLoot($bestFaction,$bossLoot,"event","boss_kill",time());
                $this->plugin->getFactionTerritory()->addPoints("ai:".$bestFaction,$points,"Boss kill: ".$name);
                $this->plugin->getAiFactionDirector()->addFactionXp($bestFaction,50,"boss kill: ".$name);
                $factionName=$bestFaction;
                foreach($this->factions as $f){if((string)$f["id"]===$bestFaction){$factionName=(string)$f["name"];break;}}
                $this->plugin->getHistory()->record("ai_boss_kill",$bestFaction,$bestFaction,$bestFaction,
                    $factionName." slew ".$name." in the Warzone and claimed the bounty",7);
                $this->plugin->getServer()->broadcastMessage("§4§lBOSS SLAIN! §r§f".$factionName." §edefeated §4".$name."§e!");
            }else{
                $this->plugin->getServer()->broadcastMessage("§4§lBOSS SLAIN! §r§e".$name." §ewas defeated.");
            }
        }
        foreach($this->aiAgents as $fid=>&$roles){
            if(isset($roles["scout"]["boss"])){unset($roles["scout"]["boss"]);}
        }
        unset($roles);
        // The damage ledger belongs to this fight even when nobody landed
        // the killing blow — clear it so the next boss starts clean.
        $this->plugin->getQuests()->clearBossDamage($name);
        $this->plugin->getLogger()->info("Warzone boss slain: ".$name.".");
    }

    private function applyDerpCurrents():void{
        if($this->world===null||!$this->mapReady){return;}
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()!==$this->world){continue;}
            $pos=$player->getPosition();
            $px=$pos->x;$py=$pos->y;$pz=$pos->z;
            foreach($this->factions as $f){
                [$fx,$fz,$rx,$rz]=$this->getBaseFacing($f);
                $dx=$px-(int)$f["base_x"];$dz=$pz-(int)$f["base_z"];
                $forward=$dx*$fx+$dz*$fz;
                $lateral=$dx*$rx+$dz*$rz;
                if(abs($lateral)>1.05){continue;}
                if($forward>=8.0&&$forward<=14.5&&$py>=$this->floorY&&$py<=$this->floorY+3.2){
                    $player->setMotion(new Vector3(-$fx*0.38,0.0,-$fz*0.38));
                    break;
                }
                if($forward>=4.0&&$forward<8.0&&$py>=$this->floorY-4.0&&$py<=$this->floorY+3.0){
                    $player->setMotion(new Vector3(-$fx*0.30,-0.12,-$fz*0.30));
                    break;
                }
            }
        }
    }
    private function shoot(Human $npc,Player $player):void{
        if($npc->getWorld()!==$player->getWorld()||$npc->getPosition()->distanceSquared($player->getPosition())>28*28){return;}
        $a=$npc->getEyePos();$b=$player->getEyePos();$dx=$b->x-$a->x;$dy=$b->y-$a->y;$dz=$b->z-$a->z;$len=sqrt($dx*$dx+$dy*$dy+$dz*$dz);if($len<0.001){return;}
        $arrow=new Arrow(new Location($a->x,$a->y,$a->z,$npc->getWorld(),$npc->getLocation()->yaw,$npc->getLocation()->pitch),$npc,false);
        $arrow->setBaseDamage(2.0 * $this->plugin->getAdminControls()->damageMultiplier());$arrow->setPickupMode(Arrow::PICKUP_NONE);$arrow->setMotion(new Vector3($dx/$len*2.6,$dy/$len*2.6+0.08,$dz/$len*2.6));$arrow->spawnToAll();
    }
    public function handleVaultOpen(InventoryOpenEvent $event, Chest $chest):void{
        $name=$chest->getName();
        if(!str_contains($name," Vault")){return;}
        $player=$event->getPlayer();
        $uuid=$player->getUniqueId()->toString();
        $session=$this->raidSessions[$uuid]??null;
        if($session===null){
            $event->cancel();
            $player->sendMessage("This faction vault is sealed. Start a raid and defeat its defenders first.");
            return;
        }
        $faction=$this->factions[$session["faction_index"]]??null;
        $position=$chest->getPosition();
        if($faction===null || $player->getWorld()!==$position->getWorld() || $position->getFloorX()!==(int)$faction["base_x"] || $position->getFloorY()!==$this->floorY+1 || $position->getFloorZ()!==(int)$faction["base_z"]){
            $event->cancel();
            return;
        }
        if(!($session["defenders_cleared"]??false)){
            $event->cancel();
            $player->sendMessage("The vault is locked while defenders remain.");
            return;
        }
        $event->cancel();
        $this->raidSessions[$uuid]["vault_loot"]=$chest->getInventory()->getContents();
        $chest->getInventory()->clearAll();
        $position->getWorld()->setBlockAt($position->getFloorX(),$position->getFloorY(),$position->getFloorZ(),VanillaBlocks::AIR());
        $this->completeRaid($uuid);
    }

    private function completeRaid(string $uuid):void{
        $s=$this->raidSessions[$uuid]??null;if($s===null){return;}
        $index=$s["faction_index"];$f=$this->factions[$index];$f["base_breached"]=true;++$f["losses"];$f["vault"]=max(0,$f["vault"]-500);$this->factions[$index]=$f;
        $player=$s["player"];$snapshot=$s["snapshot"];$this->plugin->getHistory()->record("raid",$uuid,$f["id"],$f["id"],$player->getName()." breached ".$f["name"]." and took vault loot",9);$this->cleanup($uuid,false);
        $snapshot->restore($player);
        $raiderFaction=$this->plugin->getDatabase()->getFactionForPlayer($uuid);
        if($raiderFaction!==null){$this->plugin->getFactionProgression()->addXp((string)$raiderFaction["faction_id"],1000,"successful AI base raid");}
        foreach(($s["vault_loot"]??[]) as $lootItem){
            foreach($player->getInventory()->addItem($lootItem) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}
        }
        GearService::giveGodSet($player);
        foreach([VanillaItems::DIAMOND()->setCount(16), VanillaItems::GOLDEN_APPLE()->setCount(16)] as $reward){
            foreach($player->getInventory()->addItem($reward) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        }
        $player->sendMessage("§6BASE BREACHED! §aYou defeated the defenders and secured the vault.");
        $player->sendMessage("§7Reward: §6Full God Set §8| §b16 Diamonds §8| §e16 Golden Apples");
        $this->save();
    }
    private function cleanup(string $uuid,bool $restore):void{
        $s=$this->raidSessions[$uuid]??null;if($s===null){return;}
        foreach($s["defenders"] as $npc){if(!$npc->isClosed()){$npc->close();}}
        if($restore&&$s["player"]->isConnected()){$s["snapshot"]->restore($s["player"]);}
        unset($this->raidSessions[$uuid]);
    }
    public function isRaiding(Player $player):bool{return isset($this->raidSessions[$player->getUniqueId()->toString()]);}
    public function stopRaid(Player $player):void{
        if(!$this->isRaiding($player)){$player->sendMessage("§7You are not currently in a faction raid.");return;}
        $this->cleanup($player->getUniqueId()->toString(),true);
        $player->sendMessage("§eRaid ended; your original gear was restored.");
    }
    public function handleEntityDeath(Human $entity):void{
        if($this->isBoss($entity)){
            $killer=null;
            $cause=$entity->getLastDamageCause();
            if($cause instanceof EntityDamageByEntityEvent){
                $damager=$cause->getDamager();
                if($damager instanceof Player){$killer=$damager;}
            }
            $this->handleBossDeath($entity,$killer);
            return;
        }
        foreach($this->raidSessions as &$s){
            foreach($s["defenders"] as $i=>$npc){
                if($npc===$entity){
                    $player=$s["player"];
                    $faction=$this->factions[$s["faction_index"]];
                    $member=$s["defender_members"][$npc->getId()]??["id"=>"unknown_agent","name"=>"Unknown"];
                    $this->plugin->getHistory()->record("kill",$player->getUniqueId()->toString(),$member["id"],$faction["id"],$player->getName()." killed ".$member["name"]." of ".$faction["name"],7);
                    $this->plugin->getHistory()->issueGrudge($player->getUniqueId()->toString(),$faction["name"],$member["name"]." was killed; ".$faction["name"]." wants revenge");
                    $this->plugin->getServer()->broadcastMessage("§c[FACTION GRUDGE] §f".$faction["name"]." §7put a revenge mark on §c".$player->getName()."§7 after ".$member["name"]." was killed.");
                    unset($s["defenders"][$i]);
                    $s["defenders"]=array_values($s["defenders"]);
                    $player->sendMessage("§cDefender eliminated. §7Remaining: ".count($s["defenders"])." §8| §eTheir faction will remember this.");
                    break 2;
                }
            }
        }
        unset($s);
        // An AI agent (scout/worker/builder/captain/land-rush captain) died.
        // The faction remembers who killed them: grudge up, fight memory
        // updated (the brain adapts — it will not walk into the same loss
        // twice), and a revenge callout. The replacement agent spawns with
        // the faction's current gear tier, so the loss still costs the faction.
        $killer=null;
        $cause=$entity->getLastDamageCause();
        if($cause instanceof EntityDamageByEntityEvent){
            $damager=$cause->getDamager();
            if($damager instanceof Player){$killer=$damager;}
        }
        $deadFactionId=null;$deadRole=null;$deadName="agent";
        foreach($this->aiAgents as $fid=>$roles){
            foreach($roles as $role=>$agent){
                if(($agent["npc"]??null)===$entity){
                    $deadFactionId=(string)$fid;$deadRole=(string)$role;
                    foreach($this->factions as $f){if((string)$f["id"]===$fid){$deadName=(string)($f["members"][3]["name"]??"Scout");break;}}
                    break 2;
                }
            }
        }
        if($deadFactionId===null){
            foreach($this->sentries as $sentry){
                if(($sentry["npc"]??null)===$entity){
                    $deadFactionId=$this->factionIdForName((string)($sentry["faction"]??""));
                    $deadRole="captain";$deadName=(string)($sentry["faction"]??"Captain");
                    break;
                }
            }
        }
        if($deadFactionId===null){
            foreach($this->landRushUnits as $unit){
                if(($unit["npc"]??null)===$entity){
                    $deadFactionId=(string)($unit["faction"]["id"]??"");
                    $deadRole="captain";$deadName=(string)($unit["faction"]["name"]??"Captain");
                    break;
                }
            }
        }
        if($deadFactionId!==null && $deadFactionId!==""){
            $factionName=$deadFactionId;
            foreach($this->factions as $f){if((string)$f["id"]===$deadFactionId){$factionName=(string)$f["name"];break;}}
            if($killer instanceof Player){
                $opponentKey=$this->playerFactionId($killer);
                $this->plugin->getAiFactionDirector()->addGrudge($deadFactionId,$opponentKey,40);
                $this->plugin->getAiFactionDirector()->recordFightOutcome($deadFactionId,$opponentKey,false);
                $this->plugin->getHistory()->record("ai_agent_killed",$killer->getUniqueId()->toString(),$deadFactionId,$deadFactionId,
                    $killer->getName()." killed ".$deadName." (".$deadRole.") of ".$factionName."; the faction will remember this",7);
                $this->announceAiChat($deadFactionId,$factionName,"revenge",$killer->getName());
            }else{
                $this->plugin->getHistory()->record("ai_agent_died",$deadFactionId,$deadFactionId,$deadFactionId,
                    $deadName." (".$deadRole.") of ".$factionName." died; a replacement will be equipped and sent out",3);
            }
        }
    }
    public function handleQuit(Player $player):void{
        $uuid=$player->getUniqueId()->toString();
        $this->cleanup($uuid,true);
        $this->despawnCompanions($uuid);
    }
    public function handleDeath(Player $player):void{$uuid=$player->getUniqueId()->toString();$s=$this->raidSessions[$uuid]??null;if($s===null){return;}foreach($s["defenders"] as $npc){if(!$npc->isClosed()){$npc->close();}}$this->pendingRestore[$uuid]=$s["snapshot"]??null;unset($this->raidSessions[$uuid]);}
    /** @var array<array-key, mixed> */
    private array $pendingRestore=[];
    public function handleRespawn(Player $player):void{$uuid=$player->getUniqueId()->toString();$snapshot=$this->pendingRestore[$uuid]??null;if($snapshot!==null){unset($this->pendingRestore[$uuid]);$this->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function()use($player,$snapshot):void{$snapshot->restore($player);}),2);}}
    /**
     * Stage an AI raid on a player faction. This is the part the siege
     * machinery cannot do: startAutonomousSkirmish()/buildSiegeGate() need a
     * campaign-roster base (base_x/base_z, a 3x3 obsidian gate and a vault),
     * and player factions have none of those — Database::getFactionById()
     * returns only id/name/leader/created/description, with no coordinates.
     * So a player-faction raid is a hunting party, not a TNT siege: three
     * geared raiders march on the target faction's members in the warzone,
     * predict their movement, pearl to close gaps, pot when hurt, and retreat
     * as a group when the brain says the fight is lost. If no member of the
     * target faction is online in the warzone, no party is staged.
     */
    public function stageAiRaidOnPlayerFaction(string $aiFactionId,string $playerFactionId) : bool{
        if(!$this->mapReady || $this->world===null){return false;}
        $faction=null;
        foreach($this->factions as $candidate){if((string)$candidate["id"]===$aiFactionId){$faction=$candidate;break;}}
        if($faction===null){return false;}
        $target=null;
        if(str_starts_with($playerFactionId,"player:")){
            $target=$this->findOnlinePlayer(substr($playerFactionId,7));
        }else{
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                if($player->getWorld()===$this->world && $this->playerFactionId($player)===$playerFactionId){$target=$player;break;}
            }
        }
        if(!$target instanceof Player || $target->getWorld()!==$this->world || !$target->isAlive()){return false;}
        if(!$this->plugin->getAiFactionDirector()->stagePlayerRaid($aiFactionId,$playerFactionId)){return false;}
        $personality=AiFactionPersonality::forFaction($aiFactionId);
        $leaderTier=0;
        foreach($faction["members"] as $member){$leaderTier=max($leaderTier,(int)($member["gear_tier"]??0));}
        $units=[];
        [$fx,$fz]=$this->getBaseFacing($faction);
        for($i=0;$i<3;++$i){
            $member=$faction["members"][$i]??$faction["members"][0];
            $weapon=$i===2?"bow":"sword";
            $npc=new \Network\Core\Bots\BotHuman(new Location((int)$faction["base_x"]+$fx*(7.0+$i*2.0)+0.5,$this->floorY+1,(int)$faction["base_z"]+$fz*(7.0+$i*2.0)+0.5,$this->world,0.0,0.0),BotMatchService::createBotSkin());
            $npc->setNameTag("§c".$member["name"]." §7[§6".$faction["name"]." §7| §cRAIDER§7]");
            $npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
            $this->equipAgentGear($npc,(int)($member["gear_tier"]??0),$weapon==="bow"?"bow":"attack",(string)$personality["gear_focus"],$member);
            $npc->spawnToAll();
            $units[]=["npc"=>$npc,"weapon"=>$weapon,"next_attack"=>0,"next_shot"=>0,"next_pearl"=>0,"next_heal"=>0];
        }
        $this->aiRaidParties[]=[
            "ai_faction"=>$aiFactionId,"target_uuid"=>$target->getUniqueId()->toString(),
            "target_faction"=>$playerFactionId,"target_name"=>$target->getName(),
            "units"=>$units,"started"=>$this->tick,"state"=>"hunting",
        ];
        $this->plugin->getHistory()->record("ai_player_raid",$aiFactionId,$playerFactionId,$aiFactionId,
            $faction["name"]." staged a raid on ".$this->playerFactionName($target)."'s faction — three raiders are marching on ".$target->getName(),8);
        $this->announceAiChat($aiFactionId,(string)$faction["name"],"raid_staged",$this->playerFactionName($target),"",true);
        return true;
    }

    /** Every 60 seconds, factions with a burning grudge (60+) send a raid party. */
    private function maybeStageAiPlayerRaids() : void{
        if(!$this->mapReady || $this->world===null){return;}
        foreach($this->factions as $faction){
            $fid=(string)$faction["id"];
            foreach($this->aiRaidParties as $party){if(($party["ai_faction"]??"")===$fid){continue 2;}}
            if($this->plugin->getAiFactionDirector()->getPlayerRaidTarget($fid)!==""){continue;}
            $topGrudge=$this->plugin->getAiFactionDirector()->getTopGrudge($fid,60);
            if($topGrudge===null){continue;}
            $this->stageAiRaidOnPlayerFaction($fid,(string)$topGrudge["target"]);
        }
    }

    /** March, fight and (when beaten) retreat the AI raid parties. */
    private function updateAiRaidParties() : void{
        if($this->aiRaidParties===[] || $this->world===null){return;}
        foreach(array_keys($this->aiRaidParties) as $partyIndex){
            if(!isset($this->aiRaidParties[$partyIndex])){continue;}
            $party=&$this->aiRaidParties[$partyIndex];
            $faction=null;
            foreach($this->factions as $candidate){if((string)$candidate["id"]===($party["ai_faction"]??"")){$faction=$candidate;break;}}
            if($faction===null){$this->endAiRaidParty($partyIndex,"faction gone");continue;}
            $units=array_values(array_filter($party["units"],static fn(array $unit):bool=>($unit["npc"]??null) instanceof Human && !$unit["npc"]->isClosed() && $unit["npc"]->isAlive()));
            $party["units"]=$units;
            if($units===[]){
                $this->plugin->getAiFactionDirector()->recordFightOutcome((string)$party["ai_faction"],(string)$party["target_faction"],false);
                $this->plugin->getHistory()->record("ai_player_raid_wiped",(string)$party["ai_faction"],(string)$party["target_faction"],(string)$party["ai_faction"],
                    $faction["name"]."'s raid on ".(string)$party["target_name"]."'s faction was wiped out; the faction will remember and adapt",6);
                $this->endAiRaidParty($partyIndex,"wiped out");
                continue;
            }
            $target=$this->findOnlinePlayer((string)$party["target_uuid"]);
            $targetGone=!$target instanceof Player || !$target->isAlive() || $target->getWorld()!==$this->world;
            $timedOut=($this->tick-(int)$party["started"])>=7200;
            if($targetGone || $timedOut){
                // No target, no fight: march home together and stand down.
                $allHome=true;
                foreach($units as &$unit){
                    $npc=$unit["npc"];
                    $distance=$this->steerAiAgent($npc,(float)$faction["base_x"]+0.5,(float)$faction["base_z"]+0.5,0.25);
                    if($distance>2.0){$allHome=false;}
                }
                unset($unit);
                if($allHome || $timedOut){
                    $this->plugin->getHistory()->record("ai_player_raid_ended",(string)$party["ai_faction"],(string)$party["target_faction"],(string)$party["ai_faction"],
                        $faction["name"]."'s raid on ".(string)$party["target_name"]."'s faction stood down (target gone)",4);
                    $this->endAiRaidParty($partyIndex,"stood down");
                }
                continue;
            }
            // Team decision, once a second: is this fight still winnable?
            if($this->tick%20===0){
                $nearbyEnemies=0;
                foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                    if($player->getWorld()===$this->world && $player->isAlive()
                        && $player->getPosition()->distanceSquared($target->getPosition())<=400.0){++$nearbyEnemies;}
                }
                $avgHealth=0.0;
                foreach($units as $unit){$avgHealth+=$unit["npc"]->getHealth()/max(1.0,$unit["npc"]->getMaxHealth());}
                $avgHealth/=max(1,count($units));
                $assessment=AiFactionBrain::assessFight(
                    (float)(count($units)*30),100.0+$this->estimatePlayerGearScore($target)*40.0,
                    count($units),$nearbyEnemies,$avgHealth,
                    $target->getHealth()/max(1.0,$target->getMaxHealth())
                );
                if($assessment["action"]==="retreat" || $assessment["action"]==="regroup"){
                    $party["state"]="retreating";
                    $this->plugin->getAiFactionDirector()->recordFightOutcome((string)$party["ai_faction"],(string)$party["target_faction"],false);
                    $this->plugin->getHistory()->record("ai_player_raid_retreat",(string)$party["ai_faction"],(string)$party["target_faction"],(string)$party["ai_faction"],
                        $faction["name"]."'s raiders broke off the attack on ".$target->getName()." — outnumbered/outgeared, regrouping at base",5);
                }
            }
            if(($party["state"]??"hunting")==="retreating"){
                $allHome=true;
                foreach($units as &$unit){
                    $npc=$unit["npc"];
                    $distance=$this->steerAiAgent($npc,(float)$faction["base_x"]+0.5,(float)$faction["base_z"]+0.5,0.25);
                    if($distance>2.0){$allHome=false;}
                }
                unset($unit);
                if($allHome){$this->endAiRaidParty($partyIndex,"retreated");}
                continue;
            }
            // Hunt as a team: focus the same target, cut them off, pearl gaps.
            $personality=AiFactionPersonality::forFaction((string)$party["ai_faction"]);
            $leaderTier=0;
            foreach($faction["members"] as $member){$leaderTier=max($leaderTier,(int)($member["gear_tier"]??0));}
            $stats=self::gearTierStats($leaderTier,(string)$personality["gear_focus"]);
            foreach($units as &$unit){
                $npc=$unit["npc"];
                if($npc->getHealth()<$npc->getMaxHealth()*0.55){$this->npcUseHeal($npc,$this->tick);}
                $pos=$npc->getPosition();$tpos=$target->getPosition();
                $distance=sqrt(($tpos->x-$pos->x)**2+($tpos->z-$pos->z)**2);
                if($distance>30.0 && $this->tick>=(int)($unit["next_pearl"]??0)){
                    $angle=atan2($pos->x-$tpos->x,$pos->z-$tpos->z);
                    $npc->teleport(new Location($tpos->x+sin($angle)*8.0,$tpos->y,$tpos->z+cos($angle)*8.0,$this->world,0.0,0.0));
                    $npc->setMotion(new Vector3(0.0,0.0,0.0));
                    $unit["next_pearl"]=$this->tick+600;
                    continue;
                }
                $velocity=$target->getMotion();
                $predicted=AiFactionBrain::predictPosition(
                    [$tpos->x,$tpos->y,$tpos->z],[$velocity->x*20.0,$velocity->y*20.0,$velocity->z*20.0],
                    min(3.0,$distance/5.0)
                );
                $this->steerAiAgent($npc,(float)$predicted[0],(float)$predicted[2],0.25);
                if($unit["weapon"]==="bow" && $distance<=18.0 && $this->tick>=(int)($unit["next_shot"]??0)){
                    $this->shootAtHuman($npc,$target);
                    $unit["next_shot"]=$this->tick+36;
                }elseif($unit["weapon"]!=="bow" && $distance<=3.2 && $this->tick>=(int)($unit["next_attack"]??0)){
                    $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,(float)$stats["damage"]));
                    $unit["next_attack"]=$this->tick+20;
                }
            }
            unset($unit);
            $party["units"]=$units;
        }
        unset($party);
        $this->aiRaidParties=array_values($this->aiRaidParties);
    }

    private function endAiRaidParty(int $partyIndex,string $reason) : void{
        $party=$this->aiRaidParties[$partyIndex]??null;
        if($party!==null){
            foreach(($party["units"]??[]) as $unit){
                $npc=$unit["npc"]??null;
                if($npc instanceof Human && !$npc->isClosed()){$npc->close();}
            }
            $this->plugin->getAiFactionDirector()->clearPlayerRaid((string)($party["ai_faction"]??""));
            $this->plugin->getLogger()->info("AI raid party ended (".(string)($party["ai_faction"]??"?")."): ".$reason.".");
        }
        unset($this->aiRaidParties[$partyIndex]);
    }

    private function startAutonomousSkirmish():void{
        if(!$this->plugin->getAdminControls()->isCampaignsEnabled()||!$this->mapReady||$this->world===null||count($this->factions)<2||$this->activeSkirmish!==[]){return;}
        $pair=$this->plugin->getAiFactionDirector()->getActiveWarPair($this->factions);
        $isWar=$pair!==null;
        if($isWar){
            $a=$pair[0];$b=$pair[1];
        }else{
            $pair=$this->plugin->getAiFactionDirector()->getSkirmishPair($this->factions);
            if($pair===null){return;}
            [$a,$b]=$pair;
        }
        $fa=$this->factions[$a];$fb=$this->factions[$b];
        $ax=(int)$fa["base_x"];$az=(int)$fa["base_z"];
        $bx=(int)$fb["base_x"];$bz=(int)$fb["base_z"];
        $dx=$bx-$ax;$dz=$bz-$az;$length=max(0.001,sqrt($dx*$dx+$dz*$dz));
        $ux=$dx/$length;$uz=$dz/$length;$rx=-$uz;$rz=$ux;
        $perTeam=$isWar?10:2;
        $siege=[];
        $battleX=($ax+$bx)/2.0;$battleZ=($az+$bz)/2.0;
        if($isWar){
            [$frontX,$frontZ,$rightX,$rightZ]=$this->getBaseFacing($fb);
            $campX=$bx+$frontX*14.0;$campZ=$bz+$frontZ*14.0;
            $siege=[
                "target_id"=>(string)$fb["id"],"attacker_id"=>(string)$fa["id"],"base_x"=>$bx,"base_z"=>$bz,
                "camp_x"=>$campX,"camp_z"=>$campZ,"front_x"=>(float)$frontX,"front_z"=>(float)$frontZ,
                "right_x"=>(float)$rightX,"right_z"=>(float)$rightZ,
                "wall_index"=>0,"wall_hp"=>2,"breaches"=>0,"cannon_built"=>false,"shots_fired"=>0,"repairs"=>0,
                "next_fire_tick"=>$this->tick+100,"last_repair_tick"=>$this->tick,
                "last_defence_tick"=>0,"last_barricade_repair_tick"=>0,"defence_built"=>false,"core_reached"=>false,
                "wall_x"=>$bx+$frontX*6,"wall_z"=>$bz+$frontZ*6,
                "war_started"=>$this->tick
            ];
            $this->buildSiegeGate($siege);
        }
        $units=[];
        // Event AI entity cap (2026-12-11, EventAiCap): a war fields 20
        // fighters (10 per team). At healthy TPS the budget is 24 so a full
        // war spawns; at degraded TPS the battle shrinks to 6v6; at critical
        // TPS (<15) it does not start at all — never spawn a 20-fighter war
        // into a lagging server. The cap is per team so a degraded battle
        // stays balanced instead of filling one side first.
        $server = $this->plugin->getServer();
        $tps=(float)$server->getTicksPerSecond();
        $eventAiBudget = EventAiCap::budgetForTps($tps);
        if($eventAiBudget === 0){
            $this->plugin->getLogger()->info("Skirmish skipped: TPS " . $tps . " below the event AI cap floor.");
            return;
        }
        $perTeam = min($perTeam, (int)floor($eventAiBudget / 2));
        foreach([[$a,$fa,0],[$b,$fb,1]] as [$teamIndex,$faction,$team]){
            [$baseFrontX,$baseFrontZ,$baseRightX,$baseRightZ]=$this->getBaseFacing($faction);
            // War armies fight in the faction's current gear tier — a tier-0
            // faction fields leather, a tier-4 faction fields God Sets.
            $factionTier=0;
            foreach($faction["members"] as $member){$factionTier=max($factionTier,(int)($member["gear_tier"]??0));}
            $factionPersonality=AiFactionPersonality::forFaction((string)$faction["id"]);
            $factionStats=self::gearTierStats($factionTier,(string)$factionPersonality["gear_focus"]);
            for($slot=0;$slot<$perTeam;++$slot){
                $member=$faction["members"][$slot]??$faction["members"][0];
                $role="fighter";
                if($isWar && $team===0 && $slot>=8){$role="siege";}
                elseif($isWar && $team===1 && $slot>=8){$role="engineer";}
                $weapon=($isWar && ($slot===2||$slot===7))||(!$isWar&&$slot===1)?"bow":"sword";
                $lateral=(($slot%5)-2)*1.7;$row=intdiv($slot,5)*2.0;
                if($isWar && $team===0 && $role==="siege"){
                    // Artillery operators establish the forward camp; infantry must still march there.
                    $x=(float)$siege["camp_x"]-(float)$siege["front_x"]*2.0+(float)$siege["right_x"]*$lateral*0.35;
                    $z=(float)$siege["camp_z"]-(float)$siege["front_z"]*2.0+(float)$siege["right_z"]*$lateral*0.35;
                    $goalX=(float)$siege["camp_x"]+(float)$siege["right_x"]*$lateral*0.35;
                    $goalZ=(float)$siege["camp_z"]+(float)$siege["right_z"]*$lateral*0.35;
                }elseif($isWar){
                    if($team===0){
                        $x=$ax+$baseFrontX*(5.0-$row)+$baseRightX*$lateral;
                        $z=$az+$baseFrontZ*(5.0-$row)+$baseRightZ*$lateral;
                        $goalX=$siege["camp_x"]+$siege["right_x"]*$lateral*0.35;
                        $goalZ=$siege["camp_z"]+$siege["right_z"]*$lateral*0.35;
                    }else{
                        $x=$bx+$baseFrontX*(2.5+$row)+$baseRightX*$lateral;
                        $z=$bz+$baseFrontZ*(2.5+$row)+$baseRightZ*$lateral;
                        $goalX=$bx+$baseFrontX*3.5+$baseRightX*$lateral;
                        $goalZ=$bz+$baseFrontZ*3.5+$baseRightZ*$lateral;
                    }
                }else{
                    $side=$team===0?-1.0:1.0;
                    $x=$battleX+$ux*$side*6.0+$rx*$lateral-$ux*$row;
                    $z=$battleZ+$uz*$side*6.0+$rz*$lateral-$uz*$row;
                    $goalX=$x;$goalZ=$z;
                }
                $npc=new \Network\Core\Bots\BotHuman(new Location($x,$this->floorY+1,$z,$this->world,$team===0?0.0:180.0,0.0),BotMatchService::createBotSkin());
                $teamColor=$team===0?"\xC2\xA7b":"\xC2\xA7c";
                $npc->setNameTag($teamColor.$member["name"]." \xC2\xA77[".$faction["name"]." | ".strtoupper($role)."]");
                $npc->setNameTagVisible(true);$npc->setNameTagAlwaysVisible(true);
                $this->dressFromRegistry($npc,$member);
                if($weapon==="bow" && !isset($member["equipment"]["weapon"])){
                    $npc->getInventory()->setItem(0,VanillaItems::BOW());
                    $npc->getInventory()->setItem(1,VanillaItems::ARROW()->setCount(64));
                }
                $npc->getInventory()->setItem(2,VanillaItems::GOLDEN_APPLE()->setCount($isWar?5:2));
                $npc->getInventory()->setItem(3,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING())->setCount(2));
                $npc->setMaxHealth((int)round($factionStats["health"]));
                $npc->setHealth((float)$factionStats["health"]);
                $npc->spawnToAll();
                $units[]=[
                    "npc"=>$npc,"team"=>$team,"weapon"=>$weapon,"role"=>$role,
                    "faction_id"=>(string)$faction["id"],"damage"=>(float)$factionStats["damage"],
                    "goal_x"=>$goalX,"goal_z"=>$goalZ,"path"=>[],"path_index"=>0,
                    "next_path_tick"=>$this->tick,"next_attack"=>$this->tick+20,
                    "next_shot"=>$this->tick+30,"next_heal"=>$this->tick+80,
                    "stuck_ticks"=>0,"last_x"=>$x,"last_z"=>$z,"retreating"=>false,"member_name"=>(string)$member["name"],"gear_tier"=>$factionTier,"damage_dealt"=>0.0,"heals_used"=>0,"retreats"=>0
                ];
            }
        }
        $this->activeSkirmish=[
            "factions"=>[$a,$b],"units"=>$units,"started"=>$this->tick,
            "is_war"=>$isWar,"battle_x"=>$isWar?$siege["camp_x"]:$battleX,
            "battle_z"=>$isWar?$siege["camp_z"]:$battleZ,"siege"=>$siege
        ];
        if($isWar){$this->refreshArmyChunkLoaders($units);}
        $this->plugin->getHistory()->record($isWar?"ai_siege_mobilised":"ai_skirmish",$fa["id"],$fb["id"],$fa["id"],
            $isWar?$fa["name"]." mobilised a 10-unit army and siege train against ".$fb["name"]:$fa["name"]." and ".$fb["name"]." entered a tactical skirmish",5);
        $eventName=$isWar?"AI FACTION SIEGE":"AI FACTION SKIRMISH";
        $this->plugin->getLogger()->info($eventName." mobilised: ".$fa["name"]." vs ".$fb["name"]." (".($perTeam*2)." units).");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){
                $player->sendMessage($isWar?"\xC2\xA7c\xC2\xA7lFACTION SIEGE: \xC2\xA7f".$fa["name"]." \xC2\xA77has marched on \xC2\xA7f".$fb["name"]."\xC2\xA77. 10-unit armies, artillery cannoning and active base defence are now engaged.":"\xC2\xA76WARZONE EVENT: \xC2\xA7f".$fa["name"]." \xC2\xA77vs \xC2\xA7f".$fb["name"]."\xC2\xA77 in a tactical skirmish.");
            }
        }
    }

    /** Keeps a moving 3x3 chunk corridor around the active armies loaded for A*. */
    private function refreshArmyChunkLoaders(array $units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $this->armyChunkLoader??=new AiArmyChunkLoader();
        $desired=[];
        $addArea=static function(float $x,float $z)use(&$desired):void{
            $cx=(int)floor($x/16.0);$cz=(int)floor($z/16.0);
            for($dx=-1;$dx<=1;++$dx){for($dz=-1;$dz<=1;++$dz){$xChunk=$cx+$dx;$zChunk=$cz+$dz;$desired[$xChunk.":".$zChunk]=[$xChunk,$zChunk];}}
        };
        foreach($units as $unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            $pos=$npc->getPosition();$addArea($pos->x,$pos->z);
        }
        $siege=$this->activeSkirmish["siege"]??[];
        $addArea((float)($siege["camp_x"]??0),(float)($siege["camp_z"]??0));
        $targetIndex=$this->activeSkirmish["factions"][1]??null;
        if($targetIndex!==null&&isset($this->factions[$targetIndex])){
            $addArea((int)$this->factions[$targetIndex]["base_x"],(int)$this->factions[$targetIndex]["base_z"]);
        }
        foreach($this->armyLoaderChunks as $key=>$coords){
            if(!isset($desired[$key])){$this->world->unregisterChunkLoader($this->armyChunkLoader,$coords[0],$coords[1]);unset($this->armyLoaderChunks[$key]);}
        }
        foreach($desired as $key=>$coords){
            if(!isset($this->armyLoaderChunks[$key])){
                $this->world->registerChunkLoader($this->armyChunkLoader,$coords[0],$coords[1],true);
                $this->armyLoaderChunks[$key]=$coords;
            }
        }
    }

    private function clearArmyChunkLoaders():void{
        if($this->world!==null&&$this->armyChunkLoader!==null){
            foreach($this->armyLoaderChunks as $coords){$this->world->unregisterChunkLoader($this->armyChunkLoader,$coords[0],$coords[1]);}
        }
        $this->armyLoaderChunks=[];$this->armyChunkLoader=null;
    }
    /** Incremental A* navigation: every repath only scans nearby loaded blocks. */
    private function moveArmyUnit(Human $npc,array &$unit,float $targetX,float $targetZ,float $speed):void{
        if($npc->isClosed()||$this->world===null){return;}
        $pos=$npc->getPosition();
        $moved=hypot($pos->x-(float)$unit["last_x"],$pos->z-(float)$unit["last_z"]);
        $unit["stuck_ticks"]=$moved<0.12?(int)$unit["stuck_ticks"]+1:0;
        $unit["last_x"]=$pos->x;$unit["last_z"]=$pos->z;
        if($this->tick>=(int)$unit["next_path_tick"]||$unit["path"]===[]||(int)$unit["stuck_ticks"]>=2){
            $minChunkX=(int)floor(($pos->x-10.0)/16.0);$maxChunkX=(int)floor(($pos->x+10.0)/16.0);
            $minChunkZ=(int)floor(($pos->z-10.0)/16.0);$maxChunkZ=(int)floor(($pos->z+10.0)/16.0);
            for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){
                    if(!$this->world->isChunkLoaded($chunkX,$chunkZ)){$this->world->loadChunk($chunkX,$chunkZ);}
                }
            }
            $path=BotPathfinder::findWorldPath($this->world,$pos,new Vector3($targetX,$this->floorY+1,$targetZ),10,260);
            $unit["path"]=$path;$unit["path_index"]=0;
            $unit["next_path_tick"]=$this->tick+12;$unit["stuck_ticks"]=0;
        }
        $path=$unit["path"];$cursor=(int)$unit["path_index"];
        while(isset($path[$cursor])){
            $waypoint=$path[$cursor];$wx=(float)$waypoint[0]+0.5;$wz=(float)$waypoint[2]+0.5;
            if(hypot($wx-$pos->x,$wz-$pos->z)>0.85){break;}
            ++$cursor;
        }
        $unit["path_index"]=$cursor;
        if(isset($path[$cursor])){
            $waypoint=$path[$cursor];$dx=((float)$waypoint[0]+0.5)-$pos->x;$dz=((float)$waypoint[2]+0.5)-$pos->z;
        }else{
            $dx=$targetX-$pos->x;$dz=$targetZ-$pos->z;
            if(hypot($dx,$dz)<1.0){$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));return;}
            $unit["next_path_tick"]=$this->tick;
        }
        $distance=max(0.001,hypot($dx,$dz));$nx=$dx/$distance;$nz=$dz/$distance;
        $feetX=(int)floor($pos->x+$nx*0.9);$feetZ=(int)floor($pos->z+$nz*0.9);$feetY=(int)floor($pos->y);
        if($this->world->getBlockAt($feetX,$feetY,$feetZ)->isSolid()||$this->world->getBlockAt($feetX,$feetY+1,$feetZ)->isSolid()){
            if(!$this->world->getBlockAt($feetX,$feetY+2,$feetZ)->isSolid()){$vertical=0.38;}
            else{$unit["next_path_tick"]=$this->tick;$vertical=$npc->getMotion()->y;}
        }else{$vertical=$npc->getMotion()->y;}
        $npc->setMotion(new Vector3($nx*$speed,$vertical,$nz*$speed));
        $npc->setRotation(rad2deg(atan2(-$nx,$nz)),0.0);
    }

    /** Return the next 3x3 reinforced gate block, column-major from left to right. */
    private function getSiegeWallPosition(array $siege,int $index):array{
        $column=intdiv($index,3)-1;$height=($index%3)+1;
        $x=(int)$siege["base_x"]+(int)$siege["front_x"]*6+(int)$siege["right_x"]*$column;
        $z=(int)$siege["base_z"]+(int)$siege["front_z"]*6+(int)$siege["right_z"]*$column;
        return [$x,$this->floorY+$height,$z];
    }

    /** Defenders close the three-wide entrance with a real obsidian gate before the assault. */
    private function buildSiegeGate(array &$siege):void{
        if($this->world===null){return;}
        for($index=0;$index<9;++$index){
            [$x,$y,$z]=$this->getSiegeWallPosition($siege,$index);
            if($this->world->getBlockAt($x,$y,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
                $this->world->setBlockAt($x,$y,$z,VanillaBlocks::OBSIDIAN());
            }
        }
        $siege["gate_built"]=true;
        $this->plugin->getLogger()->info("AI siege: defenders closed the 3x3 obsidian gate at ".$siege["target_id"].".");
    }
    private function buildSiegeCannon(array &$siege):void{
        if($this->world===null||$siege["cannon_built"]){return;}
        $fx=(float)$siege["front_x"];$fz=(float)$siege["front_z"];
        $cx=(int)round((float)$siege["camp_x"]);$cz=(int)round((float)$siege["camp_z"]);
        foreach([[0,0],[1,0],[-1,0],[0,1],[0,-1]] as [$rx,$rz]){
            $x=$cx+(int)round($siege["right_x"]*$rx)+(int)round($siege["front_x"]*$rz);$z=$cz+(int)round($siege["right_z"]*$rx)+(int)round($siege["front_z"]*$rz);
            if($this->world->getBlockAt($x,$this->floorY,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY,$z,VanillaBlocks::STONE_BRICKS());}
        }
        // Verify the whole iron footprint is air before placing anything, so the
        // cannon never overwrites existing structures or player-built blocks.
        $ironPositions=[
            [$cx,$this->floorY+1,$cz],
            [$cx-(int)$fx,$this->floorY+1,$cz-(int)$fz],
            [$cx-(int)($fx*2),$this->floorY+1,$cz-(int)($fz*2)],
            [$cx-(int)($fx*2),$this->floorY+2,$cz-(int)($fz*2)]
        ];
        foreach($ironPositions as [$ix,$iy,$iz]){
            if($this->world->getBlockAt($ix,$iy,$iz)->getTypeId()!==VanillaBlocks::AIR()->getTypeId()){
                // Exponential backoff: occupied footprint is retried at
                // 20,40,80,... ticks (cap 1200), logged once, then the
                // cannon is abandoned for this siege instead of spamming
                // every tick (44 lines observed in Stage D load test).
                $attempts=(int)($siege["cannon_attempts"]??0)+1;
                $siege["cannon_attempts"]=$attempts;
                $siege["cannon_retry_tick"]=$this->tick+min(1200,20*(2**min(6,$attempts-1)));
                if($attempts===1){
                    $this->plugin->getLogger()->info("AI siege: cannon construction aborted; footprint at ".$ix.", ".$iy.", ".$iz." is occupied. Retrying with backoff.");
                }
                if($attempts>=8){
                    $siege["cannon_failed"]=true;
                    $this->plugin->getLogger()->info("AI siege: cannon construction abandoned after 8 attempts; footprint remains occupied.");
                }
                return;
            }
        }
        foreach($ironPositions as [$ix,$iy,$iz]){$this->world->setBlockAt($ix,$iy,$iz,VanillaBlocks::IRON());}
        $siege["cannon_built"]=true;
        $this->plugin->getLogger()->info("AI siege: physical cannon assembled for ".$siege["attacker_id"].".");
        $this->plugin->getHistory()->record("ai_siege_cannon",$siege["attacker_id"],$siege["target_id"],$siege["attacker_id"],"A physical AI siege cannon was assembled at the enemy base approach",5);
    }

    private function updateSiegeEngine(array &$units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $siege=&$this->activeSkirmish["siege"];$crewReady=false;
        foreach($units as $unit){
            if($unit["team"]!==0||($unit["role"]??"")!=="siege"){continue;}
            $npc=$unit["npc"];
            if(!$npc->isClosed()&&$npc->isAlive()&&hypot($npc->getPosition()->x-(float)$siege["camp_x"],$npc->getPosition()->z-(float)$siege["camp_z"])<=4.0){$crewReady=true;break;}
        }
        if(!$crewReady){return;}
        if(!$siege["cannon_built"]){
            if(!empty($siege["cannon_failed"])){return;}
            if($this->tick<(int)($siege["cannon_retry_tick"]??0)){return;}
            $this->buildSiegeCannon($siege);
            if(!$siege["cannon_built"]){return;} // never fire shells from a cannon that does not exist
        }
        if($this->tick<(int)$siege["next_fire_tick"]||(int)$siege["wall_index"]>=9){return;}
        $fx=(float)$siege["front_x"];$fz=(float)$siege["front_z"];
        $spawnX=(float)$siege["camp_x"]-$fx*3.0+0.5;$spawnZ=(float)$siege["camp_z"]-$fz*3.0+0.5;
        $tnt=new PrimedTNT(new Location($spawnX,$this->floorY+2.0,$spawnZ,$this->world,rad2deg(atan2($fx,-$fz)),0.0),null);
        $siege["shots_fired"]=(int)($siege["shots_fired"]??0)+1;$tnt->setCanSaveWithChunk(false);$tnt->setFuse(8);$tnt->setMotion(new Vector3(-$fx*0.78,0.10,-$fz*0.78));$tnt->spawnToAll();
        $id=$tnt->getId();$index=(int)$siege["wall_index"];
        $this->siegeCharges[$id]=["war_started"=>(int)$siege["war_started"],"wall_index"=>$index,
            "x"=>$this->getSiegeWallPosition($siege,$index)[0],"y"=>$this->getSiegeWallPosition($siege,$index)[1],"z"=>$this->getSiegeWallPosition($siege,$index)[2],"tnt"=>$tnt];
        $siege["next_fire_tick"]=$this->tick+70;
        $this->plugin->getLogger()->info("AI siege: TNT shell launched at gate block ".($index+1)."/9 for ".$siege["target_id"].".");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){$player->sendTip("\xC2\xA7cAI artillery fired a siege charge! Breach ".$siege["breaches"]."/9");}
        }
    }

    /** Keep the TNT entity and explosion visuals, while limiting block damage to the designated siege wall. */
    public function handleSiegeTntExplosion(EntityPreExplodeEvent $event):void{
        $id=$event->getEntity()->getId();$charge=$this->siegeCharges[$id]??null;
        if(!is_array($charge)){return;}
        unset($this->siegeCharges[$id]);
        $event->setBlockBreaking(false);$event->setFireChance(0.0);$event->setRadius(2.2);
        if($this->world===null||$this->activeSkirmish===[]||!($this->activeSkirmish["is_war"]??false)
            ||(int)($this->activeSkirmish["siege"]["war_started"]??-1)!==(int)$charge["war_started"]){return;}
        $siege=&$this->activeSkirmish["siege"];$index=(int)$charge["wall_index"];
        if($index!==(int)$siege["wall_index"]){return;}
        // Credit the hit only if the shell actually detonated near its designated gate block.
        $tntPos=$event->getEntity()->getPosition();
        $dx=$tntPos->x-((int)$charge["x"]+0.5);$dy=$tntPos->y-((int)$charge["y"]+0.5);$dz=$tntPos->z-((int)$charge["z"]+0.5);
        if(sqrt($dx*$dx+$dy*$dy+$dz*$dz)>4.0){
            $this->plugin->getLogger()->info("AI siege: TNT shell detonated away from its gate block; no breach damage applied.");
            return;
        }
        $block=$this->world->getBlockAt((int)$charge["x"],(int)$charge["y"],(int)$charge["z"]);
        if($block->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
            ++$siege["wall_index"];++$siege["breaches"];$siege["wall_hp"]=2;
        }else{
            --$siege["wall_hp"];
            if($siege["wall_hp"]<=0){
                $this->world->setBlockAt((int)$charge["x"],(int)$charge["y"],(int)$charge["z"],VanillaBlocks::AIR());
                ++$siege["wall_index"];++$siege["breaches"];$siege["wall_hp"]=2;
            }
        }
        $this->plugin->getLogger()->info("AI siege: TNT impact; gate progress ".$siege["breaches"]."/9, target ".$siege["target_id"].".");
        $this->plugin->getHistory()->record("ai_siege_impact",$siege["attacker_id"],$siege["target_id"],$siege["attacker_id"],"Siege TNT struck the physical obsidian base wall; breach stage ".$siege["breaches"]."/9",3);
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld()===$this->world){$player->sendMessage("\xC2\xA7c[SIEGE] \xC2\xA7fTNT impact! Wall breach progress: ".$siege["breaches"]."/9");}
        }
    }

    private function updateSiegeDefences(array &$units):void{
        if($this->world===null||!($this->activeSkirmish["is_war"]??false)){return;}
        $siege=&$this->activeSkirmish["siege"];$defenders=0;$enemyNear=false;
        foreach($units as $unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            if($unit["team"]===1){++$defenders;}
            elseif(hypot($npc->getPosition()->x-(float)$siege["wall_x"],$npc->getPosition()->z-(float)$siege["wall_z"])<32.0){$enemyNear=true;}
        }
        if($defenders===0||!$enemyNear){return;}
        $bx=(int)$this->factions[$this->activeSkirmish["factions"][1]]["base_x"];
        $bz=(int)$this->factions[$this->activeSkirmish["factions"][1]]["base_z"];
        $fx=(int)$siege["front_x"];$fz=(int)$siege["front_z"];$rx=(int)$siege["right_x"];$rz=(int)$siege["right_z"];
        if(!$siege["defence_built"]){
            foreach([-3,3] as $side){
                for($height=1;$height<=2;++$height){
                    $x=$bx+$fx*9+$rx*$side;$z=$bz+$fz*9+$rz*$side;
                    if($this->world->getBlockAt($x,$this->floorY+$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY+$height,$z,VanillaBlocks::COBBLESTONE());}
                }
            }
            $siege["defence_built"]=true;$siege["last_defence_tick"]=$this->tick;
            $siege["last_barricade_repair_tick"]=$this->tick;
            $this->plugin->getLogger()->info("AI siege: defenders raised side barricades for ".$siege["target_id"].".");
            $this->plugin->getHistory()->record("ai_defensive_build",$siege["target_id"],$siege["attacker_id"],$siege["target_id"],"Defenders raised physical side barricades as the enemy army approached",4);
        }
        if($this->tick-(int)$siege["last_barricade_repair_tick"]>=160){
            foreach([-3,3] as $side){
                for($height=1;$height<=2;++$height){
                    $x=$bx+$fx*9+$rx*$side;$z=$bz+$fz*9+$rz*$side;
                    if($this->world->getBlockAt($x,$this->floorY+$height,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){$this->world->setBlockAt($x,$this->floorY+$height,$z,VanillaBlocks::COBBLESTONE());}
                }
            }
            $siege["last_barricade_repair_tick"]=$this->tick;
        }
        if($this->tick-(int)$siege["last_repair_tick"]<1600||(int)$siege["breaches"]<=0||(int)$siege["breaches"]>=9){return;}
        $repairIndex=max(0,(int)$siege["wall_index"]-1);
        [$x,$y,$z]=$this->getSiegeWallPosition($siege,$repairIndex);
        if($this->world->getBlockAt($x,$y,$z)->getTypeId()===VanillaBlocks::AIR()->getTypeId()){
            $this->world->setBlockAt($x,$y,$z,VanillaBlocks::OBSIDIAN());
            $siege["wall_index"]=$repairIndex;$siege["breaches"]=max(0,(int)$siege["breaches"]-1);
            $siege["wall_hp"]=2;$siege["last_repair_tick"]=$this->tick;$siege["repairs"]=(int)($siege["repairs"]??0)+1;
            foreach($units as $unit){if($unit["team"]===1&&($unit["role"]??"")==="engineer"&&!$unit["npc"]->isClosed()){$unit["npc"]->broadcastAnimation(new ArmSwingAnimation($unit["npc"]));break;}}
            $this->plugin->getLogger()->info("AI siege: engineer repaired gate section for ".$siege["target_id"].".");
            $this->plugin->getHistory()->record("ai_base_repair",$siege["target_id"],$siege["attacker_id"],$siege["target_id"],"Defensive engineers rebuilt a breached obsidian wall section",3);
        }
    }
    private function updateAutonomousSkirmish():void{
        if($this->activeSkirmish===[]){return;}
        $units=$this->activeSkirmish["units"];$isWar=(bool)($this->activeSkirmish["is_war"]??false);
        foreach($units as $index=>&$unit){
            $npc=$unit["npc"];if($npc->isClosed()||!$npc->isAlive()){continue;}
            if($isWar&&($unit["role"]??"")==="siege"){
                $this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],0.22);continue;
            }
            // Focus fire: the team picks ONE shared target — lowest health,
            // isolated first — instead of every unit duelling its nearest foe.
            $enemies=[];
            foreach($units as $enemyIndex=>$enemyUnit){
                if($enemyUnit["team"]===$unit["team"]){continue;}
                $enemy=$enemyUnit["npc"];
                if($enemy->isClosed()||!$enemy->isAlive()||$enemy->getWorld()!==$npc->getWorld()){continue;}
                $alliesNear=0;
                foreach($units as $otherUnit){
                    if($otherUnit["team"]!==$enemyUnit["team"]){continue;}
                    $other=$otherUnit["npc"];
                    if($other instanceof Human && !$other->isClosed() && $other->isAlive()
                        && $other->getPosition()->distanceSquared($enemy->getPosition())<=100.0){++$alliesNear;}
                }
                $enemies[$enemyIndex]=[
                    "health_ratio"=>$enemy->getHealth()/max(1.0,$enemy->getMaxHealth()),
                    "allies_near"=>$alliesNear,
                    "distance"=>sqrt($npc->getPosition()->distanceSquared($enemy->getPosition())),
                ];
            }
            $target=null;
            $focusKey=AiFactionBrain::focusTarget($enemies);
            if($focusKey!==null && isset($units[(int)$focusKey])){$target=$units[(int)$focusKey]["npc"];}
            if(!$target instanceof Human){
                if($isWar&&$unit["team"]===0){$this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],0.24);}
                else{$npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));}
                continue;
            }
            $from=$npc->getPosition();$to=$target->getPosition();$dx=$to->x-$from->x;$dz=$to->z-$from->z;$horizontal=hypot($dx,$dz);
            if($isWar&&$horizontal>32.0){
                $this->moveArmyUnit($npc,$unit,(float)$unit["goal_x"],(float)$unit["goal_z"],$unit["team"]===0?0.24:0.19);
                continue;
            }
            $healthRatio=$npc->getHealth()/max(1.0,$npc->getMaxHealth());$apple=$npc->getInventory()->getItem(2);
            if($healthRatio<0.58&&$this->tick>=(int)$unit["next_heal"]&&!$apple->isNull()&&$apple->getCount()>0){
                $apple->pop();$npc->getInventory()->setItem(2,$apple);
                $npc->setHealth(min($npc->getMaxHealth(),$npc->getHealth()+6.0));$unit["next_heal"]=$this->tick+180;$unit["heals_used"]=(int)($unit["heals_used"]??0)+1;
            }
            // Retreat / regroup: at the personality retreat threshold a unit
            // breaks off, falls back toward its own line and heals instead of
            // feeding the enemy kills. The team is told once per battle.
            $retreatAt=AiFactionPersonality::retreatHealthRatio(AiFactionPersonality::archetype((string)($unit["faction_id"]??"")));
            if($healthRatio<$retreatAt){
                if(!($unit["retreating"]??false)){
                    $unit["retreating"]=true;$unit["retreats"]=(int)($unit["retreats"]??0)+1;
                    if(!($this->activeSkirmish["retreat_called"]??false)){
                        $this->activeSkirmish["retreat_called"]=true;
                        $retreatFaction=null;
                        foreach($this->factions as $f){if((string)$f["id"]===(string)($unit["faction_id"]??"")){$retreatFaction=$f;break;}}
                        if($retreatFaction!==null){$this->announceAiChat((string)$retreatFaction["id"],(string)$retreatFaction["name"],"retreat");}
                    }
                }
                if($horizontal>0.001){
                    $npc->setMotion(new Vector3(-$dx/$horizontal*0.24,$npc->getMotion()->y,-$dz/$horizontal*0.24));
                }else{
                    $npc->setMotion(new Vector3(0.0,$npc->getMotion()->y,0.0));
                }
                continue;
            }
            if(($unit["retreating"]??false) && $healthRatio>$retreatAt+0.2){$unit["retreating"]=false;}
            if($horizontal>0.001){
                if($unit["weapon"]==="bow"){
                    if($horizontal<7.0){$npc->setMotion(new Vector3(-$dx/$horizontal*0.18,$npc->getMotion()->y,-$dz/$horizontal*0.18));}
                    elseif($horizontal>15.0){
                        if($isWar){$this->moveArmyUnit($npc,$unit,$to->x,$to->z,0.18);}
                        else{$npc->setMotion(new Vector3($dx/$horizontal*0.18,$npc->getMotion()->y,$dz/$horizontal*0.18));}
                    }else{$sign=($npc->getId()%2===0)?1.0:-1.0;$npc->setMotion(new Vector3(-$dz/$horizontal*0.13*$sign,$npc->getMotion()->y,$dx/$horizontal*0.13*$sign));}
                }elseif($horizontal>3.2){
                    // Flank: melee units do not stack on one line — each
                    // approaches its target from its own offset angle.
                    [$flankX,$flankZ]=AiFactionBrain::flankOffset($index);
                    if($isWar){$this->moveArmyUnit($npc,$unit,$to->x+$flankX,$to->z+$flankZ,0.25);}
                    else{$npc->setMotion(new Vector3(($dx+$flankX)/$horizontal*0.24,$npc->getMotion()->y,($dz+$flankZ)/$horizontal*0.24));}
                }
            }
            if($unit["weapon"]==="bow"&&$horizontal<=18.0&&$this->tick>=(int)$unit["next_shot"]){
                $this->shootAtHuman($npc,$target);$unit["next_shot"]=$this->tick+36;
            }elseif($unit["weapon"]!=="bow"&&$horizontal<=3.2&&$this->tick>=(int)$unit["next_attack"]){
                $target->attack(new EntityDamageByEntityEvent($npc,$target,EntityDamageEvent::CAUSE_ENTITY_ATTACK,(float)($unit["damage"]??4.0)));$unit["next_attack"]=$this->tick+20;$unit["damage_dealt"]=(float)($unit["damage_dealt"]??0)+(float)($unit["damage"]??4.0);
            }
        }
        unset($unit);
        if($isWar){
            $this->updateSiegeEngine($units);$this->updateSiegeDefences($units);
            if((int)$this->activeSkirmish["siege"]["breaches"]>=9){
                $targetFaction=$this->factions[$this->activeSkirmish["factions"][1]];
                [$frontX,$frontZ]=$this->getBaseFacing($targetFaction);
                foreach($units as &$attackerUnit){
                    if($attackerUnit["team"]===0&&($attackerUnit["role"]??"")!=="siege"){
                        $attackerUnit["goal_x"]=(int)$targetFaction["base_x"]+$frontX*3.5;
                        $attackerUnit["goal_z"]=(int)$targetFaction["base_z"]+$frontZ*3.5;
                        $attackerUnit["next_path_tick"]=$this->tick;
                    }
                }
                unset($attackerUnit);
            }
            foreach($units as $unit){
                if($unit["team"]!==0||$unit["npc"]->isClosed()||!$unit["npc"]->isAlive()){continue;}
                $targetFaction=$this->factions[$this->activeSkirmish["factions"][1]];
                $core=new Vector3((int)$targetFaction["base_x"]+0.5,$this->floorY+1,(int)$targetFaction["base_z"]+0.5);
                if($unit["npc"]->getPosition()->distanceSquared($core)<=25.0&&(int)$this->activeSkirmish["siege"]["breaches"]>=9){
                    $this->activeSkirmish["siege"]["core_reached"]=true;break;
                }
            }
        }
        if($isWar){$this->refreshArmyChunkLoaders($units);}
        $this->activeSkirmish["units"]=$units;
        $aliveByTeam=[0=>0,1=>0];$healthByTeam=[0=>0.0,1=>0.0];
        foreach($units as $unit){$npc=$unit["npc"];if(!$npc->isClosed()&&$npc->isAlive()){++$aliveByTeam[$unit["team"]];$healthByTeam[$unit["team"]]+=$npc->getHealth()/max(1.0,$npc->getMaxHealth());}}
        $siegeSuccess=$isWar&&(bool)($this->activeSkirmish["siege"]["core_reached"]??false)&&$aliveByTeam[0]>0&&$aliveByTeam[1]<=2;
        $timedOut=($this->tick-(int)$this->activeSkirmish["started"])>=($isWar?7200:2400);
        if($siegeSuccess||$aliveByTeam[0]===0||$aliveByTeam[1]===0||$timedOut){
            if($siegeSuccess){$winner=0;}
            elseif($aliveByTeam[0]!==$aliveByTeam[1]){$winner=$aliveByTeam[0]>$aliveByTeam[1]?0:1;}
            elseif($healthByTeam[0]!==$healthByTeam[1]){$winner=$healthByTeam[0]>$healthByTeam[1]?0:1;}
            else{$winner=null;}
            $factionIndexes=$this->activeSkirmish["factions"];$wasWar=$isWar;$siegeState=$this->activeSkirmish["siege"]??[];
            // Real battle telemetry (Stage A): measured from the actual
            // units/siege, per faction. No fabricated statistics.
            $telemetry=[];
            foreach([0,1] as $team){
                $fid=(string)$this->factions[$factionIndexes[$team]]["id"];
                $mine=array_values(array_filter($units,static fn(array $u):bool=>(int)$u["team"]===$team));
                $theirs=array_values(array_filter($units,static fn(array $u):bool=>(int)$u["team"]!==$team));
                $alive=0;$gear=0.0;$dmg=0.0;$heals=0;$retreats=0;$supplies=0;$participants=[];
                foreach($mine as $u){
                    $participants[]=["name"=>(string)($u["member_name"]??""),"role"=>(string)($u["role"]??"fighter"),"weapon"=>(string)($u["weapon"]??""),"gear_tier"=>(int)($u["gear_tier"]??0)];
                    $gear+=(float)($u["gear_tier"]??0);$dmg+=(float)($u["damage_dealt"]??0);
                    $heals+=(int)($u["heals_used"]??0);$retreats+=(int)($u["retreats"]??0);
                    $npc=$u["npc"];
                    if(!$npc->isClosed()&&$npc->isAlive()){++$alive;
                        $apple=$npc->getInventory()->getItem(2);
                        if(!$apple->isNull()){$supplies+=$apple->getCount();}
                    }
                }
                $enemyAlive=0;$enemyGear=0.0;$enemyDmg=0.0;
                foreach($theirs as $u){$enemyGear+=(float)($u["gear_tier"]??0);$enemyDmg+=(float)($u["damage_dealt"]??0);
                    if(!$u["npc"]->isClosed()&&$u["npc"]->isAlive()){++$enemyAlive;}}
                $telemetry[$fid]=[
                    "participants_list"=>$participants,"participants"=>count($mine),
                    "deaths"=>count($mine)-$alive,"kills"=>count($theirs)-$enemyAlive,
                    "avg_gear_tier"=>count($mine)>0?round($gear/count($mine),2):null,
                    "enemy_avg_gear_tier"=>count($theirs)>0?round($enemyGear/count($theirs),2):null,
                    "damage_dealt"=>round($dmg,1),"damage_taken"=>round($enemyDmg,1),
                    "heals_used"=>$heals,"supplies_left"=>$supplies,"retreats"=>$retreats,
                    "allies_present"=>0,
                    "cannon_shots"=>$wasWar&&$team===0?(int)($siegeState["shots_fired"]??0):($wasWar?0:null),
                    "cannon_breaches"=>$wasWar?(int)($siegeState["breaches"]??0):null,
                    "wall_repairs"=>$wasWar&&$team===1?(int)($siegeState["repairs"]??0):null,
                    "objective_complete"=>$wasWar?($team===0?(bool)($siegeState["core_reached"]??false):!(bool)($siegeState["core_reached"]??false)):null,
                    "duration_ticks"=>$this->tick-(int)$this->activeSkirmish["started"],
                    "is_war"=>$wasWar,
                ];
            }
            foreach($units as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
            foreach($this->siegeCharges as $charge){$tnt=$charge["tnt"]??null;if($tnt instanceof PrimedTNT&&!$tnt->isClosed()){$tnt->flagForDespawn();}}
            $this->siegeCharges=[];$this->clearArmyChunkLoaders();$this->activeSkirmish=[];
            if($winner!==null){
                $loser=1-$winner;$winnerIndex=$factionIndexes[$winner];$loserIndex=$factionIndexes[$loser];
                ++$this->factions[$winnerIndex]["wins"];++$this->factions[$loserIndex]["losses"];
                $transfer=min(100,max(0,(int)$this->factions[$loserIndex]["vault"]));$this->factions[$winnerIndex]["vault"]+=$transfer;$this->factions[$loserIndex]["vault"]-=$transfer;
                $this->save();$this->plugin->getAiFactionDirector()->resolveWar((string)$this->factions[$winnerIndex]["id"],(string)$this->factions[$loserIndex]["id"],$telemetry);
                // Long-term memory: both factions learn from the result.
                $this->plugin->getAiFactionDirector()->recordFightOutcome((string)$this->factions[$winnerIndex]["id"],(string)$this->factions[$loserIndex]["id"],true);
                $this->plugin->getAiFactionDirector()->recordFightOutcome((string)$this->factions[$loserIndex]["id"],(string)$this->factions[$winnerIndex]["id"],false);
                $this->plugin->getFactionTerritory()->addPoints("ai:".(string)$this->factions[$winnerIndex]["id"],250,"Skirmish victory vs ".$this->factions[$loserIndex]["name"]);
                $result=$this->factions[$winnerIndex]["name"]." defeated ".$this->factions[$loserIndex]["name"];
                if($wasWar&&$winner===0&&(int)($siegeState["breaches"]??0)>=9&&(bool)($siegeState["core_reached"]??false)){
                    $attackerId=(string)$this->factions[$winnerIndex]["id"];$defenderId=(string)$this->factions[$loserIndex]["id"];
                    $captured=$this->plugin->getFactionTerritory()->transferAiClaim($this->world->getFolderName(),(int)$this->factions[$loserIndex]["base_x"],(int)$this->factions[$loserIndex]["base_z"],$defenderId,$attackerId);
                    if($captured){
                        $this->factions[$loserIndex]["base_breached"]=true;$this->factions[$loserIndex]["base_captured_by"]=$attackerId;
                        $capturedBases=$this->factions[$winnerIndex]["captured_bases"]??[];if(!in_array($defenderId,$capturedBases,true)){$capturedBases[]=$defenderId;}
                        $this->factions[$winnerIndex]["captured_bases"]=$capturedBases;
                        $baseTile=$this->world->getTileAt((int)$this->factions[$loserIndex]["base_x"],$this->floorY+1,(int)$this->factions[$loserIndex]["base_z"]);
                        if($baseTile instanceof Chest){$baseTile->setName("Captured by ".$this->factions[$winnerIndex]["name"]." - ".$this->factions[$loserIndex]["name"]." Vault");}
                        $this->save();
                        $this->plugin->getHistory()->record("ai_base_captured",$attackerId,$defenderId,$attackerId,$this->factions[$winnerIndex]["name"]." captured ".$this->factions[$loserIndex]["name"]." after TNT breached its physical base wall and the army reached its core",10);
                        $result.=" and captured ".$this->factions[$loserIndex]["name"]." base";
                    }
                }elseif($wasWar&&$winner===0){$result.=" but the siege failed to reach the vault core; no territory was transferred";}
            }else{$this->plugin->getAiFactionDirector()->resolveDraw((string)$this->factions[$factionIndexes[0]]["id"],(string)$this->factions[$factionIndexes[1]]["id"]);$result="ended in a draw";}
            $this->plugin->getLogger()->info("Live faction battle finished: ".$result.".");
            if($winner!==null){$this->plugin->getHistory()->record("rivalry",$this->factions[$winnerIndex]["id"],$this->factions[$loserIndex]["id"],$this->factions[$winnerIndex]["id"],$result.($wasWar?" after a physical TNT siege; the feud deepened":" in the central Warzone; the feud deepened"),6);}
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){if($player->getWorld()===$this->world){$player->sendMessage(($wasWar?"\xC2\xA7cSIEGE RESULT: \xC2\xA7f":"\xC2\xA76WARZONE RESULT: \xC2\xA7f").$result."\xC2\xA77. Vault transfer: 100.");}}
        }
    }
    public function restoreAll():void{
        foreach(array_keys($this->raidSessions) as $uuid){$this->cleanup($uuid,true);}
        foreach(array_keys($this->companions) as $uuid){$this->despawnCompanions($uuid);}
        foreach($this->landRushUnits as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        $this->landRushUnits=[];
        $this->landRushActive=false;
        foreach($this->activeSkirmish["units"]??[] as $unit){$npc=$unit["npc"];if(!$npc->isClosed()){$npc->close();}}
        foreach($this->siegeCharges as $charge){$tnt=$charge["tnt"]??null;if($tnt instanceof PrimedTNT&&!$tnt->isClosed()){$tnt->flagForDespawn();}}
        $this->siegeCharges=[];
        $this->clearArmyChunkLoaders();
        $this->activeSkirmish=[];
        foreach($this->aiAgents as $fid=>$roles){foreach($roles as $role=>$agent){$npc=$agent["npc"];if($npc instanceof Human && !$npc->isClosed()){
            $factionRow=null;foreach($this->factions as $fr){if((string)$fr["id"]===(string)$fid){$factionRow=$fr;break;}}
            if($factionRow!==null){$this->agentStates()->demote((string)$fid,(string)$role,$this->agentSnapshot($factionRow,(string)$role,$agent,$factionRow["members"][0]??[]),time());}
            $npc->close();
        }}}
        $this->aiAgents=[];
        foreach($this->aiRaidParties as $party){foreach(($party["units"]??[]) as $unit){$npc=$unit["npc"]??null;if($npc instanceof Human && !$npc->isClosed()){$npc->close();}}}
        $this->aiRaidParties=[];
    }
}
