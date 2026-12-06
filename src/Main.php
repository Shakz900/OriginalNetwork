<?php

declare(strict_types=1);

namespace Network\Core;

use Network\Core\Bots\BotProfileCatalog;
use Network\Core\Bots\BotMatchService;
use Network\Core\Bots\BotTeamMatchService;
use Network\Core\Bots\BotHuman;
use Network\Core\Commands\FactionCommand;
use Network\Core\Commands\NetworkCommand;
use Network\Core\Commands\PracticeCommand;
use Network\Core\Commands\MenuCommand;
use Network\Core\Commands\EnchantCommand;
use Network\Core\Commands\EnchanterCommand;
use Network\Core\Commands\SpawnCommand;
use Network\Core\Commands\WildCommand;
use Network\Core\Commands\MoneyCommand;
use Network\Core\Commands\EconomyAdminCommand;
use Network\Core\Commands\StartFactionGameCommand;
use Network\Core\Commands\CosmicSetCommand;
use Network\Core\Commands\ShopCommand;
use Network\Core\Enchantments\EnchantmentCatalog;
use Network\Core\Economy\ShopService;
use Network\Core\Enchantments\EnchantmentProcEngine;
use Network\Core\Enchantments\CosmicEnchantService;
use Network\Core\Enchantments\CosmicCombatListener;
use Network\Core\Enchantments\CosmicMiningListener;
use Network\Core\Enchantments\CosmicEnchantmentPassiveTask;
use Network\Core\Enchantments\CosmicGSetProcListener;
use Network\Core\Enchantments\CringeBowListener;
use Network\Core\Enchantments\HolyWhiteScrollListener;
use Network\Core\Enchantments\RescueUtilityListener;
use Network\Core\Factions\FactionService;
use Network\Core\Factions\FactionRecruitmentService;
use Network\Core\Factions\FactionTrustService;
use Network\Core\Factions\FactionDiplomacyService;
use Network\Core\Factions\FactionOutpostService;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Factions\FactionPowerRegenTask;
use Network\Core\Factions\FactionTopPayoutTask;
use Network\Core\Factions\FactionProgressionService;
use Network\Core\Factions\FactionWarService;
use Network\Core\Factions\EconomyService;
use Network\Core\Factions\FactionCampaignService;
use Network\Core\Factions\AiFactionDirector;
use Network\Core\Factions\FactionCampaignListener;
use Network\Core\Factions\FactionTerritoryService;
use Network\Core\Factions\ServerHistoryService;
use Network\Core\Factions\AdminControlService;
use Network\Core\Factions\SocialSimulationService;
use Network\Core\Factions\SocialSimulationListener;
use Network\Core\Gear\CosmicLeatherSetTask;
use Network\Core\Player\PlayerDataService;
use Network\Core\Player\PlayerListener;
use Network\Core\Practice\PracticeListener;
use Network\Core\Practice\PracticeMatchService;
use Network\Core\Storage\Database;
use Network\Core\UI\MenuService;
use Network\Core\World\WorldRegistry;
use pocketmine\plugin\PluginBase;
use pocketmine\entity\EntityFactory;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\Human;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;
use RuntimeException;

final class Main extends PluginBase{

    private Database $database;
    private PlayerDataService $playerData;
    private WorldRegistry $worlds;
    private PracticeMatchService $practiceMatches;
    private BotProfileCatalog $botProfiles;
    private BotMatchService $botMatches;
    private BotTeamMatchService $botTeamMatches;
    private EnchantmentCatalog $enchantments;
    private EnchantmentProcEngine $enchantmentProcEngine;
    private CosmicEnchantService $cosmicEnchantService;
    private array $cosmicCatalog = [];
    private FactionService $factions;
    private FactionRecruitmentService $factionRecruitment;
    private FactionTrustService $factionTrust;
    private FactionDiplomacyService $factionDiplomacy;
    private FactionOutpostService $factionOutposts;
    private FactionSpawnerService $factionSpawners;
    private FactionProgressionService $factionProgression;
    private FactionWarService $factionWars;
    private EconomyService $economy;
    private FactionCampaignService $factionCampaign;
    private AiFactionDirector $aiFactionDirector;
    private FactionTerritoryService $factionTerritory;
    private ServerHistoryService $history;
    private AdminControlService $adminControls;
    private SocialSimulationService $socialSimulation;
    private MenuService $menus;
    private ShopService $shop;

    protected function onEnable() : void{
        @mkdir($this->getDataFolder(), 0777, true);
        $this->saveDefaultConfig();
        $this->registerBotEntityType();

        try{
            $this->mergeMissingConfigDefaults();
            $databaseName = (string) $this->getConfig()->getNested("storage.database", "network.sqlite");
            $databasePath = $this->getDataFolder() . $databaseName;

            $this->database = new Database($databasePath);
            $this->database->initialize();

            $profiles = $this->getConfig()->getNested("bots.profiles", []);
            $catalog = $this->getConfig()->getNested("enchantments.catalog", []);
            if(!is_array($profiles) || !is_array($catalog)){
                throw new RuntimeException("Bot profiles and enchantment catalogue must be YAML mappings");
            }
            $cosmicResource = $this->getResource("cosmic-enchantments.json");
            if(!is_resource($cosmicResource)){
                throw new RuntimeException("Bundled CosmicPE reference catalogue is unavailable");
            }
            $cosmicJson = stream_get_contents($cosmicResource);
            fclose($cosmicResource);
            $cosmicPayload = is_string($cosmicJson) ? json_decode($cosmicJson, true, 512, JSON_THROW_ON_ERROR) : null;
            $cosmicCatalog = is_array($cosmicPayload) ? ($cosmicPayload["enchantments"] ?? null) : null;
            if(!is_array($cosmicCatalog) || count($cosmicCatalog) < 200){
                throw new RuntimeException("Bundled CosmicPE reference catalogue is incomplete");
            }
            $this->cosmicCatalog = $cosmicCatalog;
            $implementedCosmicCount = count($cosmicPayload["implemented_subset"] ?? []);
            if($implementedCosmicCount !== 77){
                throw new RuntimeException("Expected 77 CosmicPE gameplay implementations");
            }
            $catalog = array_replace($catalog, $cosmicCatalog);
            $this->botProfiles = new BotProfileCatalog($profiles);
            $this->enchantments = new EnchantmentCatalog($catalog);
            $this->enchantmentProcEngine = new EnchantmentProcEngine((float)$this->getConfig()->getNested("enchantments.trigger-chance-cap",0.35));

            foreach($this->enchantments->all() as $definition){
                $this->database->upsertEnchantmentDefinition(
                    $definition->id,
                    $definition->name,
                    $definition->tier->value,
                    $definition->maximumLevel,
                    $definition->trigger->value,
                    $definition->description,
                    [
                        "effect" => $definition->effect->value,
                        "base_chance" => $definition->baseChance,
                        "chance_per_level" => $definition->chancePerLevel,
                        "cooldown_seconds" => $definition->cooldownSeconds,
                        "magnitude" => $definition->magnitude
                    ]
                );
            }
        }catch(\Throwable $exception){
            $this->getLogger()->critical("Initialisation failed: " . $exception->getMessage());
            if(isset($this->database)){
                $this->database->close();
            }
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }

        $this->playerData = new PlayerDataService($this->database);
        $this->worlds = new WorldRegistry($this);
        $this->practiceMatches = new PracticeMatchService($this);
        $this->botMatches = new BotMatchService($this);
        $this->botTeamMatches = new BotTeamMatchService($this);
        $this->factions = new FactionService($this);
        $this->factionRecruitment = new FactionRecruitmentService($this);
        $this->factionTrust = new FactionTrustService($this);
        $this->factionDiplomacy = new FactionDiplomacyService($this);
        $this->economy = new EconomyService($this);
        $this->factionProgression = new FactionProgressionService($this);
        $this->factionWars = new FactionWarService($this);
        $this->factionTerritory = new FactionTerritoryService($this);
        $this->history = new ServerHistoryService($this);
        $this->adminControls = new AdminControlService($this);
        $this->socialSimulation = new SocialSimulationService($this);
        $this->factionCampaign = new FactionCampaignService($this);
        $this->aiFactionDirector = new AiFactionDirector($this);
        // Queue the Warzone world build at startup so autonomous faction events run without an admin command.
        $this->factionCampaign->ensureWorld();
        $this->factionOutposts = new FactionOutpostService($this);
        $this->factionSpawners = new FactionSpawnerService($this);
        $this->getScheduler()->scheduleRepeatingTask($this->factionSpawners, 20);
        $this->getScheduler()->scheduleRepeatingTask(new FactionPowerRegenTask($this), 24000);
        $this->getScheduler()->scheduleRepeatingTask(new FactionTopPayoutTask($this), 1200);
        $this->getScheduler()->scheduleRepeatingTask($this->factionOutposts, 20);
        $this->cosmicEnchantService = new CosmicEnchantService($this);
        $this->cosmicEnchantService->smokeTest();
        $this->getLogger()->info("Cosmic G-set, Holy White Scroll and item codec smoke tests passed.");
        $this->menus = new MenuService($this);
        $this->shop = new ShopService($this);
        $this->getScheduler()->scheduleRepeatingTask($this->factionCampaign, 1);
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(function() : void{ $this->aiFactionDirector->tick(); }), 1200);
        $this->getScheduler()->scheduleRepeatingTask(new CosmicLeatherSetTask($this), 20);
        $this->getScheduler()->scheduleRepeatingTask(new CosmicEnchantmentPassiveTask($this), 20);

        $manager = $this->getServer()->getPluginManager();
        $manager->registerEvents(new PlayerListener($this), $this);
        $manager->registerEvents(new PracticeListener($this), $this);
        $manager->registerEvents(new \Network\Core\Bots\BotMatchListener($this), $this);
        $manager->registerEvents(new FactionCampaignListener($this), $this);
        $manager->registerEvents($this->factionTerritory, $this);
        $manager->registerEvents($this->factionTrust, $this);
        $manager->registerEvents($this->factionDiplomacy, $this);
        $manager->registerEvents($this->factionWars, $this);
        $manager->registerEvents(new SocialSimulationListener($this), $this);
        $manager->registerEvents(new CosmicCombatListener($this), $this);
        $manager->registerEvents(new CosmicMiningListener($this), $this);
        $manager->registerEvents(new CosmicGSetProcListener($this), $this);
        $manager->registerEvents(new CringeBowListener(), $this);
        $manager->registerEvents(new HolyWhiteScrollListener(), $this);
        $manager->registerEvents(new RescueUtilityListener($this), $this);

        $commandMap = $this->getServer()->getCommandMap();
        $commandMap->register("originalnetwork", new NetworkCommand($this));
        $commandMap->register("originalnetwork", new PracticeCommand($this));
        $commandMap->register("originalnetwork", new FactionCommand($this));
        $commandMap->register("originalnetwork", new MenuCommand($this));
        $commandMap->register("originalnetwork", new EnchantCommand($this));
        $commandMap->register("originalnetwork", new EnchanterCommand($this));
        $commandMap->register("originalnetwork", new SpawnCommand($this));
        $commandMap->register("originalnetwork", new WildCommand($this));
        $commandMap->register("originalnetwork", new MoneyCommand($this));
        $commandMap->register("originalnetwork", new EconomyAdminCommand($this));
        $commandMap->register("originalnetwork", new StartFactionGameCommand($this));
        $commandMap->register("originalnetwork", new CosmicSetCommand($this));
        $commandMap->register("originalnetwork", new ShopCommand($this));

        $this->getLogger()->info("OriginalNetwork foundation enabled.");
        $this->getLogger()->info("Practice matchmaking and NoDebuff kit services initialised.");
        $this->getLogger()->info("Loaded " . count($this->botProfiles->all()) . " bot difficulty profiles.");
        $referenceCount = count(array_filter($cosmicCatalog, static fn(array $entry): bool => (bool)($entry["reference-only"] ?? false)));
        $this->getLogger()->info("Loaded " . $this->enchantments->count() . " enchantment definitions: 227 official CosmicPE entries, " . $implementedCosmicCount . " with live gameplay effects and " . $referenceCount . " reference-only.");
        $this->getLogger()->info("Persistent faction membership service initialised.");
        $this->getLogger()->info("Practice and Factions progression remain separate.");
    }

    private function registerBotEntityType() : void{
        $factory = EntityFactory::getInstance();
        if(!$factory->isRegistered(BotHuman::class)){
            $factory->register(BotHuman::class, static function(World $world, CompoundTag $nbt) : BotHuman{
                return new BotHuman(EntityDataHelper::parseLocation($nbt, $world), Human::parseSkinNBT($nbt));
            }, ['OriginalNetworkBotHuman']);
        }
    }
    private function mergeMissingConfigDefaults() : void{
        $resource = $this->getResource("config.yml");
        if(!is_resource($resource)){
            throw new RuntimeException("Bundled config.yml resource is unavailable");
        }
        $yaml = stream_get_contents($resource);
        fclose($resource);
        if(!is_string($yaml)){
            throw new RuntimeException("Could not read bundled config.yml");
        }

        $defaults = yaml_parse($yaml);
        if(!is_array($defaults)){
            throw new RuntimeException("Bundled config.yml is invalid YAML");
        }

        $generatedResource = $this->getResource("generated-config.yml");
        if(is_resource($generatedResource)){
            $generatedYaml = stream_get_contents($generatedResource);
            fclose($generatedResource);
            $generatedDefaults = is_string($generatedYaml) ? yaml_parse($generatedYaml) : null;
            if(!is_array($generatedDefaults)){
                throw new RuntimeException("Bundled generated-config.yml is invalid YAML");
            }
            $defaults = $this->mergeDefaults($defaults, $generatedDefaults);
        }

        $config = $this->getConfig();
        $current = $config->getAll();
        $merged = $this->mergeDefaults($current, $defaults);
        if($merged !== $current){
            $config->setAll($merged);
            $config->save();
        }
    }

    private function mergeDefaults(array $current, array $defaults) : array{
        foreach($defaults as $key => $defaultValue){
            if(!array_key_exists($key, $current)){
                $current[$key] = $defaultValue;
            }elseif(is_array($current[$key]) && is_array($defaultValue)){
                $current[$key] = $this->mergeDefaults($current[$key], $defaultValue);
            }
        }
        return $current;
    }

    protected function onDisable() : void{
        if(isset($this->factionCampaign)){
            $this->factionCampaign->restoreAll();
        }
        if(isset($this->aiFactionDirector)){
            $this->aiFactionDirector->shutdown();
        }
        if(isset($this->botTeamMatches)){
            $this->botTeamMatches->restoreAll();
        }
        if(isset($this->botMatches)){
            $this->botMatches->restoreAll();
        }
        if(isset($this->practiceMatches)){
            $this->practiceMatches->restoreAll();
        }
        if(isset($this->database)){
            $this->database->close();
        }
    }

    public function getPlayerData() : PlayerDataService{ return $this->playerData; }
    public function getDatabase() : Database{ return $this->database; }
    public function getWorldRegistry() : WorldRegistry{ return $this->worlds; }
    public function getPracticeMatches() : PracticeMatchService{ return $this->practiceMatches; }
    public function getBotProfiles() : BotProfileCatalog{ return $this->botProfiles; }
    public function getBotMatches() : BotMatchService{ return $this->botMatches; }
    public function getBotTeamMatches() : BotTeamMatchService{ return $this->botTeamMatches; }
    public function getEnchantments() : EnchantmentCatalog{ return $this->enchantments; }
    public function getEnchantmentProcEngine() : EnchantmentProcEngine{ return $this->enchantmentProcEngine; }
    public function getCosmicEnchantService() : CosmicEnchantService{ return $this->cosmicEnchantService; }
    public function getCosmicCatalog() : array{ return $this->cosmicCatalog; }
    public function getFactions() : FactionService{ return $this->factions; }
    public function getFactionRecruitment() : FactionRecruitmentService{ return $this->factionRecruitment; }
    public function getFactionTrust() : FactionTrustService{ return $this->factionTrust; }
    public function getFactionDiplomacy() : FactionDiplomacyService{ return $this->factionDiplomacy; }
    public function getFactionOutposts() : FactionOutpostService{ return $this->factionOutposts; }
    public function getFactionSpawners() : FactionSpawnerService{ return $this->factionSpawners; }
    public function getFactionProgression() : FactionProgressionService{ return $this->factionProgression; }
    public function getFactionWars() : FactionWarService{ return $this->factionWars; }
    public function getEconomy() : EconomyService{ return $this->economy; }
    public function getFactionCampaign() : FactionCampaignService{ return $this->factionCampaign; }
    public function getAiFactionDirector() : AiFactionDirector{ return $this->aiFactionDirector; }
    public function getFactionTerritory() : FactionTerritoryService{ return $this->factionTerritory; }
    public function getHistory() : ServerHistoryService{ return $this->history; }
    public function getAdminControls() : AdminControlService{ return $this->adminControls; }
    public function getSocialSimulation() : SocialSimulationService{ return $this->socialSimulation; }
    public function getMenus() : MenuService{ return $this->menus; }
    public function getShop() : ShopService{ return $this->shop; }
}

