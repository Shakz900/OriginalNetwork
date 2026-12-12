<?php

declare(strict_types=1);

namespace Network\Core;

use Network\Core\Bots\BotProfileCatalog;
use Network\Core\Bots\BotMatchService;
use Network\Core\Bots\BotTeamMatchService;
use Network\Core\Bots\BotHuman;
use Network\Core\Bots\TickBudget;
use Network\Core\Bots\VisibleAiDirector;
use Network\Core\Economy\AiJackpotRules;
use Network\Core\Economy\DeceptionConfig;
use Network\Core\Economy\DeceptionService;
use Network\Core\Economy\JackpotService;
use Network\Core\Economy\MiddlemanService;
use Network\Core\Economy\MiddlemanStore;
use Network\Core\Economy\ReportService;
use Network\Core\Factions\AiPhysicalService;
use Network\Core\Factions\BaseDefenceRegistry;
use Network\Core\Factions\HallOfFameService;
use Network\Core\Player\PartyService;
use Network\Core\Player\SafeTick;
use Network\Core\Events\ArcadeService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiIntelService;
use Network\Core\Factions\MercenaryService;
use Network\Core\Factions\MercenaryLiveService;
use Network\Core\Factions\RaidStatusService;
use Network\Core\Factions\SpyService;
use Network\Core\Player\UnifiedReputationService;
use Network\Core\World\SpawnerStackStore;
use Network\Core\Commands\MiddlemanCommand;
use Network\Core\Commands\PartyCommand;
use Network\Core\Commands\ReportCommand;
use Network\Core\Commands\FactionCommand;
use Network\Core\Commands\JackpotCommand;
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
use Network\Core\Commands\KitCommand;
use Network\Core\Commands\SellCommand;
use Network\Core\Commands\KothCommand;
use Network\Core\Commands\EnvoyCommand;
use Network\Core\Commands\LmsCommand;
use Network\Core\Commands\TinkererCommand;
use Network\Core\Commands\AlchemistCommand;
use Network\Core\Commands\AuctionHouseCommand;
use Network\Core\Commands\EscrowCommand;
use Network\Core\Commands\CannonCommand;
use Network\Core\Commands\CrateCommand;
use Network\Core\Economy\LootboxService;
use Network\Core\Player\SoulModeService;
use Network\Core\Commands\DuelCommand;
use Network\Core\Commands\EmoteCommand;
use Network\Core\Commands\BlackMarketCommand;
use Network\Core\Commands\EndCommand;
use Network\Core\Commands\FilterCommand;
use Network\Core\Commands\FixCommand;
use Network\Core\Commands\PetCommand;
use Network\Core\Commands\NearCommand;
use Network\Core\Commands\DerpCommand;
use Network\Core\Commands\SmiteCommand;
use Network\Core\Commands\HomeCommand;
use Network\Core\Commands\ItemModCommand;
use Network\Core\Commands\MaskCommand;
use Network\Core\Commands\MilestoneCommand;
use Network\Core\Commands\PlayerVaultCommand;
use Network\Core\Commands\QuestCommand;
use Network\Core\Commands\DailyChallengeCommand;
use Network\Core\Commands\SoloCommand;
use Network\Core\Commands\FallenHeroCommand;
use Network\Core\Commands\CoinFlipCommand;
use Network\Core\Commands\BoosterCommand;
use Network\Core\Commands\RankCommand;
use Network\Core\Commands\ReclaimCommand;
use Network\Core\Commands\ScoreboardCommand;
use Network\Core\Commands\SettingsCommand;
use Network\Core\Commands\StrongholdCommand;
use Network\Core\Commands\TitanCommand;
use Network\Core\Commands\TrinketCommand;
use Network\Core\Commands\WarpCommand;
use Network\Core\Commands\EventsCommand;
use Network\Core\Events\EventScheduleService;
use Network\Core\Events\LmsService;
use Network\Core\Economy\AuctionHouseService;
use Network\Core\Economy\EscrowDeal;
use Network\Core\Economy\EscrowListener;
use Network\Core\Economy\EscrowService;
use Network\Core\Economy\EscrowStore;
use Network\Core\Economy\CrateService;
use Network\Core\Enchantments\EnchantmentCatalog;
use Network\Core\Economy\ShopService;
use Network\Core\Enchantments\EnchantmentProcEngine;
use Network\Core\Enchantments\CosmicEnchantService;
use Network\Core\Enchantments\CosmicSummonService;
use Network\Core\Enchantments\CosmicSummonTask;
use Network\Core\Enchantments\CosmicCombatListener;
use Network\Core\Enchantments\CosmicMiningListener;
use Network\Core\Enchantments\CosmicEnchantmentPassiveTask;
use Network\Core\Enchantments\CosmicGSetProcListener;
use Network\Core\Enchantments\CringeBowListener;
use Network\Core\Enchantments\HolyWhiteScrollListener;
use Network\Core\Enchantments\RescueUtilityListener;
use Network\Core\Enchantments\CosmicGearCombatListener;
use Network\Core\Enchantments\CosmicDragApplyListener;
use Network\Core\Enchantments\CosmicTrinketListener;
use Network\Core\Factions\FactionService;
use Network\Core\Factions\FactionRecruitmentService;
use Network\Core\Factions\FactionTrustService;
use Network\Core\Factions\FactionDiplomacyService;
use Network\Core\Factions\FactionOutpostService;
use Network\Core\Factions\FactionOutpostListener;
use Network\Core\Factions\PlayerPowerService;
use Network\Core\Factions\CannoningService;
use Network\Core\Factions\FactionStrongholdService;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Factions\FactionPowerRegenTask;
use Network\Core\Factions\FactionFocusTask;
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
use Network\Core\Factions\RivalLadderService;
use Network\Core\Factions\SocialSimulationService;
use Network\Core\Factions\SocialSimulationListener;
use Network\Core\Factions\FactionShieldService;
use Network\Core\Factions\GenBucketRules;
use Network\Core\Factions\GenBucketService;
use Network\Core\Factions\GenBucketListener;
use Network\Core\Factions\ChunkBusterService;
use Network\Core\Factions\ChunkBusterListener;
use Network\Core\Factions\CobbleGenListener;
use Network\Core\Factions\DerpService;
use Network\Core\Factions\DerpListener;
use Network\Core\Factions\PlayerFactionAiService;
use Network\Core\Factions\GearMemoryService;
use Network\Core\Factions\FactionGearChestService;
use Network\Core\Factions\FactionGearChestListener;
use Network\Core\Factions\SocialGraphService;
use Network\Core\Gear\CosmicLeatherSetTask;
use Network\Core\Player\FilterService;
use Network\Core\Player\FixService;
use Network\Core\Player\PlayerDataService;
use Network\Core\Player\PlayerSettingsService;
use Network\Core\Player\PlayerVaultService;
use Network\Core\Player\EmoteService;
use Network\Core\Player\HomeService;
use Network\Core\Player\QuestListener;
use Network\Core\Player\QuestService;
use Network\Core\Player\ChallengeListener;
use Network\Core\Player\DailyChallengeService;
use Network\Core\Player\OnboardingService;
use Network\Core\Player\DailyRewardService;
use Network\Core\Player\HubHotbarService;
use Network\Core\Player\KillstreakService;
use Network\Core\Player\PlayerKdrService;
use Network\Core\Player\KillFeedListener;
use Network\Core\Player\SoloDungeonService;
use Network\Core\Player\SoloJourneyService;
use Network\Core\Player\FallenHeroService;
use Network\Core\Player\CoinFlipService;
use Network\Core\Player\InventoryPetListener;
use Network\Core\Player\InventoryPetService;
use Network\Core\Player\BoosterService;
use Network\Core\Player\KitService;
use Network\Core\Player\RankService;
use Network\Core\Practice\DuelService;
use Network\Core\Player\PlayerListener;
use Network\Core\Practice\PracticeListener;
use Network\Core\Practice\PracticeMatchService;
use Network\Core\Storage\Database;
use Network\Core\UI\MenuService;
use Network\Core\UI\ScoreboardService;
use Network\Core\NPC\SpawnNpcService;
use Network\Core\World\WorldRegistry;
use Network\Core\World\EndMobSpawnerService;
use Network\Core\World\EndPortalListener;
use Network\Core\World\EndService;
use Network\Core\World\MilestoneService;
use Network\Core\World\WarpService;
use Network\Core\World\SpawnLifeService;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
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
    private CosmicSummonService $cosmicSummons;
    private CosmicGSetProcListener $gsetProcListener;
    /** @var array<array-key, mixed> */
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
    private AiScheduleService $aiSchedule;
    private AiIntelService $aiIntel;
    private FactionTerritoryService $factionTerritory;
    private FactionShieldService $factionShield;
    private GenBucketService $genBuckets;
    private ChunkBusterService $chunkBusters;
    private DerpService $derps;
    private ServerHistoryService $history;
    private AdminControlService $adminControls;
    private SocialSimulationService $socialSimulation;
    private MenuService $menus;
    private ScoreboardService $scoreboard;
    private ShopService $shop;
    private SpawnNpcService $spawnNpcs;
    private LmsService $lmsService;
    private MilestoneService $milestones;
    private EndService $endService;
    private PlayerPowerService $playerPower;
    private CannoningService $cannoning;
    private FactionStrongholdService $factionStrongholds;
    private PlayerSettingsService $playerSettings;
    private RankService $ranks;
    private QuestService $quests;
    private DailyChallengeService $dailyChallenges;
    private OnboardingService $onboarding;
    private DailyRewardService $dailyRewards;
    private EventScheduleService $eventSchedule;
    private SpawnLifeService $spawnLife;
    private HubHotbarService $hubHotbar;
    private KillstreakService $killstreaks;
    private PlayerKdrService $playerKdr;
    private SoloJourneyService $soloJourney;
    private RivalLadderService $rivalLadder;
    private SoloDungeonService $soloDungeon;
    private FallenHeroService $fallenHeroes;
    private CoinFlipService $coinFlips;
    private InventoryPetService $pets;
    private BoosterService $boosters;
    private KitService $kits;
    private CrateService $crates;
    private LootboxService $lootboxes;
    private SoulModeService $soulMode;
    private AuctionHouseService $auctionHouse;
    private EscrowService $escrow;
    private PlayerVaultService $playerVaults;
    private DuelService $duels;
    private WarpService $warps;
    private FilterService $filterService;
    private FixService $fixService;
    private EndMobSpawnerService $endMobSpawner;
    private EmoteService $emotes;
    private HomeService $homes;

    protected function onEnable() : void{
        @mkdir($this->getDataFolder(), 0777, true);
        \Network\Core\Enchantments\SkillXpService::init($this->getDataFolder());
        $this->saveDefaultConfig();
        $this->registerBotEntityType();

        try{
            $this->mergeMissingConfigDefaults();
            $databaseName = (string) $this->getConfig()->getNested("storage.database", "network.sqlite");
            $databasePath = $this->getDataFolder() . $databaseName;

            $this->database = new Database($databasePath, (int)$this->getConfig()->getNested("practice.default-rating", 1000));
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
            $implementedCosmicCount = count($cosmicPayload["implemented_subset"] ?? []);
            if($implementedCosmicCount !== 230){
                throw new RuntimeException("Expected 230 CosmicPE gameplay implementations");
            }
            $catalog = array_replace($catalog, $cosmicCatalog);
            // /ces list/search/info read getCosmicCatalog(): expose the merged
            // catalogue (cosmic JSON + config-only entries) so config-only
            // enchants are visible and obtainable, not silently hidden.
            $this->cosmicCatalog = $catalog;
            $this->botProfiles = new BotProfileCatalog($profiles);
            $this->enchantments = new EnchantmentCatalog($catalog);
            $this->enchantmentProcEngine = new EnchantmentProcEngine((float)$this->getConfig()->getNested("enchantments.trigger-chance-cap",0.35));
            // EconomyService loads economy.json and can throw on a corrupt
            // save; keep it inside the guarded block so a bad save disables
            // the plugin cleanly instead of crashing onEnable().
            $this->economy = new EconomyService($this);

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

        // Audit fix: the second initialisation phase (services, listeners,
        // commands) used to be unguarded — one throwing constructor (e.g. an
        // unwritable save file) crashed onEnable() outright. It now fails
        // cleanly like the first phase: log, close the DB, disable the plugin.
        try{
            $this->playerData = new PlayerDataService($this->database);
            // Rank/quest/kit/settings must exist before the scoreboard, which reads them.
            $this->playerSettings = new PlayerSettingsService($this->database);
            $this->ranks = new RankService($this->database);
            $this->quests = new QuestService($this->database);
            $this->dailyChallenges = new DailyChallengeService($this);
            // Fun layer: first-join journey + daily streaks. fromPlugin() only
            // captures closures over Economy/Database/Crates, so constructing
            // them here (before crates exist) is safe — nothing is called yet.
            $this->onboarding = OnboardingService::fromPlugin($this);
            $this->dailyRewards = DailyRewardService::fromPlugin($this);
            $this->killstreaks = new KillstreakService();
            $this->playerKdr = new PlayerKdrService($this->getDataFolder() . "player_kdr.json");
            $this->hubHotbar = new HubHotbarService($this);
            $this->soloJourney = SoloJourneyService::fromPlugin($this);
            $this->rivalLadder = new RivalLadderService($this->getDataFolder() . "rival-ladder.json");
            $this->soloDungeon = new SoloDungeonService($this->getDataFolder() . "solo-dungeon.json");
            $this->fallenHeroes = new FallenHeroService($this);
            $this->coinFlips = new CoinFlipService($this);
            $this->itemFlips = new \Network\Core\Player\ItemFlipService($this);
            $this->votes = new \Network\Core\Economy\VoteService($this->getDataFolder() . "vote_fund.json");
            $this->pets = new InventoryPetService($this->getDataFolder() . "inventory_pets.json");
            $this->boosters = new BoosterService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->dailyChallenges, 20);
            $this->getScheduler()->scheduleRepeatingTask($this->fallenHeroes, 5);
            $this->kits = new KitService($this->database);
            $this->worlds = new WorldRegistry($this);
            $this->practiceMatches = new PracticeMatchService($this);
            $this->botMatches = new BotMatchService($this);
            $this->botTeamMatches = new BotTeamMatchService($this);
            $this->factions = new FactionService($this);
            $this->factionRecruitment = new FactionRecruitmentService($this);
            $this->factionTrust = new FactionTrustService($this);
            $this->factionDiplomacy = new FactionDiplomacyService($this);
            $this->factionProgression = new FactionProgressionService($this);
            $this->factionWars = new FactionWarService($this);
            $this->factionTerritory = new FactionTerritoryService($this);
            // Base Building Guide (wiki): Faction Shield, Gen Buckets,
            // Chunk Busters. The shield must exist before any claim
            // mutation can consult it (territory/cannoning call getShield()
            // at runtime, so construction order is not load-bearing, but
            // it is created here next to the territory service it guards).
            $this->factionShield = new FactionShieldService($this->getDataFolder() . "faction_shields.json");
            $this->genBuckets = new GenBucketService($this);
            $this->chunkBusters = new ChunkBusterService($this);
            // Warzone-Edge derps (Shaakir 2026-12-11): 9 aggressive/raider
            // factions, built once the campaign map is ready (lazy in
            // DerpService::ensureDerps, called from its tick).
            $this->derps = new DerpService($this);
            $this->playerPower = new PlayerPowerService($this);
            $this->history = new ServerHistoryService($this);
            $this->adminControls = new AdminControlService($this);
            $this->socialSimulation = new SocialSimulationService($this);
            $this->factionCampaign = new FactionCampaignService($this);
            // ---- Chunk 2 services (jackpot, AI economy, spies, mercenaries,
            // Raid Status, unified reputation, visible AI, Arcade, spawner
            // stacks). All wired into Main — no orphan service files. ----
            $this->unifiedReputation = new UnifiedReputationService($this->getDataFolder() . "unified_reputation.json");
            $this->raidStatus = new RaidStatusService($this->getDataFolder() . "raid_status.json");
            $this->spies = new SpyService($this->getDataFolder() . "spies.json");
            $this->mercenaries = new MercenaryService($this->getDataFolder() . "mercenaries.json");
            $this->mercenaryLive = new MercenaryLiveService();
            $this->aiProduction = new AiProductionService($this->getDataFolder() . "ai_production.json");
            // Lifecycle authority: equipment registry/provenance, SOTW
            // phase gates, distribution, combat accounting — shared by
            // live ticks and the headless simulation.
            $this->aiLifecycle = new AiLifecycleService($this->getDataFolder() . "ai_lifecycle.json");
            // Realistic game timing (2026-12-12): persistent staggered
            // per-faction schedules + AH pacing + bounded offline
            // progress. Constructing it applies the offline bound, so a
            // restart after hours away re-staggers overdue work instead
            // of firing it all in the first tick.
            $this->aiSchedule = new AiScheduleService($this->getDataFolder() . "ai_schedule.json", time());
            // Intelligence model (Stage A): factions know only what they
            // legitimately discovered — no omniscient server-memory reads.
            $this->aiIntel = new AiIntelService($this->getDataFolder() . "ai_intel.json");
            // AI physical work (gather/craft/base upgrades/recruitment/
            // Engineer) shares the production brain's stockpiles and
            // histories — one authority, not a second economy.
            $this->aiPhysical = new AiPhysicalService($this->getDataFolder() . "ai_physical.json", $this->aiProduction);
            // Base-defence counts (reverse layers / sand walls) and
            // practice parties + Hall of Fame need no other service.
            $this->baseDefence = new BaseDefenceRegistry($this->getDataFolder() . "base_defence.json");
            $this->parties = new PartyService($this->getDataFolder() . "parties.json");
            $this->hallOfFame = new HallOfFameService($this->getDataFolder());
            // Player-faction AI members (recruit / grind / gear / help /
            // banner) + living-world layer (gear memory, faction gear
            // chest, social graph). Path-only stores, no Main in the
            // constructor — the live methods take Main when they need it.
            $this->playerFactionAi = new PlayerFactionAiService($this->getDataFolder() . "player_faction_ai.json");
            $this->gearMemory = new GearMemoryService($this->getDataFolder() . "gear_memory.json");
            $this->factionGearChest = new FactionGearChestService($this->getDataFolder() . "faction_gear_chest.json");
            $this->socialGraph = new SocialGraphService($this->getDataFolder() . "social_graph.json");
            // Conversational AI (faction-chat selling / buy requests),
            // money notes, base building, the trade GUI, random events
            // and the client-only entity layer (all 2026-12-11).
            $this->aiChat = new \Network\Core\Factions\AiChatService();
            $this->moneyNotes = new \Network\Core\Economy\MoneyNoteService($this->getDataFolder() . "money_notes.json");
            $this->factionBaseBuilder = new \Network\Core\Factions\FactionBaseBuilderService();
            $this->trade = new \Network\Core\Economy\TradeService($this, $this->getDataFolder() . "trade_state.json");
            $this->aiRandomEvents = new \Network\Core\Factions\AiRandomEventService($this);
            $this->clientEntities = new \Network\Core\Bots\ClientEntityLayer();
            $this->spawnerStacks = new SpawnerStackStore($this->getDataFolder() . "spawner_stacks.json");
            $this->arcade = new ArcadeService($this);
            $this->tickBudget = new TickBudget();
            $this->visibleAi = new VisibleAiDirector();
            $this->combatTags = new \Network\Core\Player\CombatTagService();
            $this->stellarWell = new \Network\Core\World\StellarWellService($this);
            $this->jackpot = new JackpotService(
                $this->getDataFolder() . "jackpot.json",
                fn(string $uuid, int $amount) : bool => $this->economy->debit($uuid, $amount, "jackpot ticket"),
                fn(string $uuid, int $amount) : bool => $this->economy->credit($uuid, $amount, "jackpot win"),
                fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, -$amount),
                fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, $amount),
            );
            // A draw interrupted by a crash/restart replays exactly once.
            $this->jackpot->resumeInterruptedDraw();
            // SafeTick: one throwing tick fails that tick, not the plugin.
            // Every ClosureTask tick below is wrapped; named Task
            // subclasses are not yet wrapped (recorded in
            // docs/BASE-DEFENCE-UPGRADES-2026-12-11.md).
            $safeLog = function(string $message) : void{ $this->getLogger()->error($message); };
            // Chunk 2 minute tick: AI jackpot tickets, AI production runs,
            // spy/mercenary upkeep, Raid Status pruning, Arcade scoring.
            // TickBudget caps the AI share of the tick; the work is cheap
            // JSON state, never entity/pathfinding work.
            // Every 5 seconds; AiScheduleService decides which factions
            // are actually due for jackpot/buy/produce/list, so 20
            // factions never all act on the same tick.
            $this->getScheduler()->scheduleRepeatingTask(new ClosureTask(SafeTick::wrap(function() : void{
                $this->tickChunk2();
            }, $safeLog, "tickChunk2")), 100);
            $this->spawnNpcs = new SpawnNpcService($this);
            $this->aiFactionDirector = new AiFactionDirector($this);
            // Queue the Warzone world build at startup so autonomous faction events run without an admin command.
            $this->factionCampaign->ensureWorld();
            $this->factionOutposts = new FactionOutpostService($this);
            $this->cannoning = new CannoningService($this);
            $this->factionStrongholds = new FactionStrongholdService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->factionStrongholds, 20);
            // Apply the configured tiered-outpost tier only while it is unowned
            // (setTier() resets owner/progress, so never call it blindly).
            $tier = strtolower((string)$this->getConfig()->getNested("factions.outpost_tier", "trainee"));
            if(FactionOutpostService::isTier($tier) && $this->factionOutposts->getTier() !== $tier && $this->factionOutposts->getTieredOwner() === ""){
                $this->factionOutposts->setTier($tier);
            }
            $this->factionSpawners = new FactionSpawnerService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->factionSpawners, 20);
            $this->getScheduler()->scheduleRepeatingTask(new FactionPowerRegenTask($this), 24000);
            $this->getScheduler()->scheduleRepeatingTask(new FactionTopPayoutTask($this), 1200);
            $this->getScheduler()->scheduleRepeatingTask($this->factionOutposts, 20);
            $this->cosmicEnchantService = new CosmicEnchantService($this);
            $this->cosmicEnchantService->smokeTest();
            $this->cosmicSummons = new CosmicSummonService($this);
            $this->getScheduler()->scheduleRepeatingTask(new CosmicSummonTask($this), 20);
            $this->getScheduler()->scheduleRepeatingTask(new FactionFocusTask($this), 100);
            $this->getLogger()->info("Cosmic G-set, Holy White Scroll and item codec smoke tests passed.");
            $this->menus = new MenuService($this);
            $this->shop = new ShopService($this);
            $this->scoreboard = new ScoreboardService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->scoreboard, 20);
            // Spawn stays alive: ambient particles/sounds + a contextual tip
            // at most once per 5 minutes per player (SpawnLifeService caps it).
            $this->spawnLife = new SpawnLifeService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->spawnLife, SpawnLifeService::PERIOD_TICKS);
            // Pathfinding budget resets every tick (2.5ms / 6 routes,
            // TPS-scaled) — see PathfindingBudget.
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{
                \Network\Core\Bots\PathfindingBudget::beginTick($this->getServer()->getTick(), $this->getServer()->getTicksPerSecond());
            }, $safeLog, "pathfindingBudget")), 1);
            $this->getScheduler()->scheduleRepeatingTask($this->factionCampaign, 1);
            $this->milestones = new MilestoneService($this->getDataFolder() . "milestones.json");
            $this->endService = new EndService($this, $this->milestones);
            $this->getScheduler()->scheduleRepeatingTask($this->endService, 1);
            $this->endMobSpawner = new EndMobSpawnerService($this, $this->endService);
            $this->getScheduler()->scheduleRepeatingTask($this->endMobSpawner, 1);
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{
                $this->endService->ensureWorld();
            }, $safeLog, "endWorld")), 1200);
            $this->lmsService = new LmsService($this);
            $this->eventSchedule = new EventScheduleService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->lmsService, 1);
            // The faction map builds asynchronously; retry the LMS arena build
            // once a minute until the map is ready (ensureArena is idempotent).
            $this->crates = new CrateService($this);
            $this->lootboxes = new LootboxService($this);
            $this->soulMode = new SoulModeService($this);
            $this->getScheduler()->scheduleRepeatingTask($this->soulMode, 100);
            $this->auctionHouse = new AuctionHouseService($this);
            $this->escrow = new EscrowService(
                $this,
                new EscrowStore($this->getDataFolder() . "escrow.json"),
                (float)$this->getConfig()->getNested("escrow.fee-rate", 0.02),
                (int)$this->getConfig()->getNested("escrow.expiry-hours", 24) * 3600,
                (int)$this->getConfig()->getNested("escrow.high-value-threshold", 1000000),
                (int)$this->getConfig()->getNested("escrow.max-open-deals", 5)
            );
            // Vouched middlemen first (the deception service's middleman
            // check reads them), then deception + /report. Player escrow
            // stays safe; AI-vs-AI escrow scams run inside the real
            // escrow state machine (see docs/AI-DECEPTION-RULES-2026-12-11.md).
            $this->middlemen = new MiddlemanService(
                new MiddlemanStore($this->getDataFolder() . "middlemen.json"),
                $this->unifiedReputation
            );
            $this->deception = new DeceptionService(
                $this->getDataFolder() . "deception.json",
                DeceptionConfig::fromArray((array)$this->getConfig()->get("deception", [])),
                $this->unifiedReputation,
                $this->aiProduction,
                $this->escrow->store(),
                fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, -$amount),
                fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, $amount),
                // Grudges are keyed by faction id; an AI faction id works
                // as the "other faction" key exactly like a player-faction
                // id, so AI-vs-AI grudges land in the same store.
                function(string $victim, string $scammer, int $amount) : void{ $this->aiFactionDirector->addGrudge($victim, $scammer, $amount); },
                // Stage D scam consequences: real relation damage +
                // scam gossip propagation through the social graph
                // (bounded hops), on top of the grudge.
                function(string $victim, string $scammer) : void{
                    $this->aiFactionDirector->addGrudge($victim, $scammer, 10);
                    $this->factionDiplomacy->damageRelation($victim, $scammer);
                    $this->socialGraph?->recordContextual($victim, $scammer, "scam", "witnessed", 0, time(), "escrow scam");
                    $this->socialGraph?->spreadGossip("scam", $victim, $scammer . " scammed " . $victim . " in escrow", time());
                },
                fn(array $deal) : bool => $this->middlemen !== null && isset($deal["id"]) && $this->middlemen->hasVouchedMiddleman((int)$deal["id"])
            );
            $this->reports = new ReportService(
                $this->getDataFolder() . "reports.json",
                $this->unifiedReputation,
                $this->deception
            );
            $this->playerVaults = new PlayerVaultService($this);
            $this->duels = new DuelService($this);
            $this->warps = new WarpService($this);
            $this->filterService = new FilterService($this->getDataFolder());
            $this->fixService = new FixService($this);
            $this->emotes = new EmoteService($this);
            $this->homes = new HomeService($this);
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{
                $this->auctionHouse->sweepExpired();
                $this->escrow->sweepExpired();
                $this->factionTerritory->sweepRaidExpiry();
                $this->factionTerritory->sweepPremiumRent();
            }, $safeLog, "sweeps")), 6000);
            // Black Market auctions last 5 minutes: tick them every 5 seconds so
            // batches start and settle on time.
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{
                $this->auctionHouse->tickBlackMarket();
            }, $safeLog, "blackMarket")), 100);
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{
                if($this->factionCampaign->isReady()){ $this->lmsService->ensureArena(); }
            }, $safeLog, "lmsArena")), 1200);
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{ $this->aiFactionDirector->tick(); }, $safeLog, "aiFactionDirector")), 100);
            // Base Building Guide (wiki): Gen Buckets generate 8 blocks/s,
            // so they tick every 5 ticks (2 blocks); chunk busters clear
            // 2048 blocks per tick, so they tick every tick.
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{ $this->genBuckets->tick(); }, $safeLog, "genBuckets")), GenBucketRules::TICK_PERIOD);
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{ $this->chunkBusters->tick(); }, $safeLog, "chunkBusters")), 1);
            // Warzone derps tick every 5 ticks (same cadence as the campaign
            // agent update); thinking is staggered inside DerpService so all
            // 9 derps never think on the same tick.
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{ $this->derps->tick(); }, $safeLog, "derps")), 5);
            // Player-faction AI live layer, every second: banner expiry,
            // responder arrival/spawn, unanswered help calls, defections.
            // Cheap state work + at most 4 visible entities; never the
            // minute tick's production work.
            $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(SafeTick::wrap(function() : void{ $this->playerFactionAi?->tickLive($this, time()); $this->mercenaryLive->tick($this, time()); }, $safeLog, "playerFactionAi")), 20);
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
            $this->gsetProcListener = new CosmicGSetProcListener($this);
            $manager->registerEvents($this->gsetProcListener, $this);
            $manager->registerEvents(new CringeBowListener(), $this);
            $manager->registerEvents(new HolyWhiteScrollListener($this), $this);
            $manager->registerEvents(new RescueUtilityListener($this), $this);
            $manager->registerEvents(new CosmicDragApplyListener($this), $this);
            $manager->registerEvents(new InventoryPetListener($this), $this);
            $manager->registerEvents(new QuestListener($this), $this);
            $manager->registerEvents(new EscrowListener($this), $this);
            $manager->registerEvents(new ChallengeListener($this), $this);
            $manager->registerEvents(new FactionOutpostListener($this), $this);
            $manager->registerEvents($this->filterService, $this);
            $manager->registerEvents(new EndPortalListener($this), $this);
            $manager->registerEvents($this->cannoning, $this);
            $manager->registerEvents(new GenBucketListener($this), $this);
            $manager->registerEvents(new \Network\Core\Factions\RaidStatusListener($this), $this);
            $manager->registerEvents(new ChunkBusterListener($this), $this);
            $manager->registerEvents(new CobbleGenListener(), $this);
            $manager->registerEvents(new DerpListener($this), $this);
            $manager->registerEvents(new FactionGearChestListener($this), $this);
            // Trade GUI: the interact listener's quit handler must run
            // BEFORE the virtual-window close handler, so a disconnect
            // re-homes trade items into the vault exactly once.
            $manager->registerEvents(new \Network\Core\Economy\TradeInteractListener($this), $this);
            $manager->registerEvents(new \Network\Core\UI\VirtualWindowListener(), $this);
            $manager->registerEvents(new \Network\Core\Economy\MoneyNoteListener($this), $this);
            $manager->registerEvents($this->lootboxes, $this);
            $manager->registerEvents($this->soulMode, $this);
            $manager->registerEvents(new \Network\Core\Enchantments\ExplosiveSnowballListener($this), $this);
            $manager->registerEvents($this->factionStrongholds, $this);
            // Chunk 2 listeners: Arcade (1v1 start-on-hit, SafeZone pearls),
            // End command blocklist, spawner stacking + mining fines.
            $manager->registerEvents(new \Network\Core\Events\ArcadeListener($this), $this);
            $manager->registerEvents(new \Network\Core\World\EndRulesListener(), $this);
            $manager->registerEvents(new \Network\Core\World\SpawnerStackListener($this), $this);
            $manager->registerEvents(new \Network\Core\Player\CombatTagListener($this), $this);
            $manager->registerEvents(new CosmicGearCombatListener($this), $this);
            $manager->registerEvents(new CosmicTrinketListener($this), $this);
            // Kill feed + killstreaks: feedback only, no combat damage changes.
            $manager->registerEvents(new KillFeedListener($this, $this->killstreaks, $this->playerKdr), $this);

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
            $commandMap->register("originalnetwork", new KitCommand($this));
            $commandMap->register("originalnetwork", new SellCommand($this));
            $commandMap->register("originalnetwork", new KothCommand($this));
            $commandMap->register("originalnetwork", new EnvoyCommand($this));
            $commandMap->register("originalnetwork", new LmsCommand($this, $this->lmsService));
            $commandMap->register("originalnetwork", new TinkererCommand($this));
            $commandMap->register("originalnetwork", new AlchemistCommand($this));
            $commandMap->register("originalnetwork", new EndCommand($this));
            $commandMap->register("originalnetwork", new MilestoneCommand($this));
            $commandMap->register("originalnetwork", new CannonCommand($this));
            $commandMap->register("originalnetwork", new StrongholdCommand($this));
            $commandMap->register("originalnetwork", new RankCommand($this));
            $commandMap->register("originalnetwork", new ReclaimCommand($this));
            $commandMap->register("originalnetwork", new QuestCommand($this));
            $commandMap->register("originalnetwork", new SettingsCommand($this));
            $commandMap->register("originalnetwork", new ScoreboardCommand($this));
            $commandMap->register("originalnetwork", new CrateCommand($this));
            $commandMap->register("originalnetwork", new AuctionHouseCommand($this));
            $commandMap->register("originalnetwork", new EscrowCommand($this));
            $commandMap->register("originalnetwork", new PlayerVaultCommand($this));
            $commandMap->register("originalnetwork", new DuelCommand($this));
            $commandMap->register("originalnetwork", new WarpCommand($this));
            $commandMap->register("originalnetwork", new ItemModCommand($this));
            $commandMap->register("originalnetwork", new MaskCommand($this));
            $commandMap->register("originalnetwork", new TitanCommand($this));
            $commandMap->register("originalnetwork", new TrinketCommand($this));
            $commandMap->register("originalnetwork", new DailyChallengeCommand($this));
            $commandMap->register("originalnetwork", new SoloCommand($this));
            $commandMap->register("originalnetwork", new FallenHeroCommand($this));
            $commandMap->register("originalnetwork", new CoinFlipCommand($this));
            $commandMap->register("originalnetwork", new PetCommand($this));
            $commandMap->register("originalnetwork", new NearCommand($this));
            $commandMap->register("originalnetwork", new DerpCommand($this));
            $commandMap->register("originalnetwork", new ReportCommand($this));
            $commandMap->register("originalnetwork", new MiddlemanCommand($this));
            $commandMap->register("originalnetwork", new PartyCommand($this));
            $commandMap->register("originalnetwork", new BoosterCommand($this));
            $commandMap->register("originalnetwork", new FilterCommand($this));
            $commandMap->register("originalnetwork", new SmiteCommand($this));
            $commandMap->register("originalnetwork", new FixCommand($this));
            $commandMap->register("originalnetwork", new BlackMarketCommand($this));
            $commandMap->register("originalnetwork", new EmoteCommand($this));
            $commandMap->register("originalnetwork", new HomeCommand($this));
            $commandMap->register("originalnetwork", new EventsCommand($this));
            // Chunk 2 commands: /jackpot (CosmicPE jackpot) and /arcade.
            $commandMap->register("originalnetwork", new JackpotCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\ArcadeCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\WellCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\ItemFlipCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\VoteCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\MoneyNoteCommand($this));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\SoulCommand($this, "withdraw"));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\SoulCommand($this, "split"));
            $commandMap->register("originalnetwork", new \Network\Core\Commands\TradeCommand($this));

            $this->getLogger()->info("OriginalNetwork foundation enabled.");
            $this->getLogger()->info("Practice matchmaking and NoDebuff kit services initialised.");
            $this->getLogger()->info("Loaded " . count($this->botProfiles->all()) . " bot difficulty profiles.");
            $referenceCount = count(array_filter($cosmicCatalog, static fn(array $entry): bool => (bool)($entry["reference-only"] ?? false)));
            $this->getLogger()->info("Loaded " . $this->enchantments->count() . " enchantment definitions: " . count($cosmicCatalog) . " official CosmicPE entries, " . $implementedCosmicCount . " with live gameplay effects and " . $referenceCount . " reference-only.");
            $this->getLogger()->info("Persistent faction membership service initialised.");
            $this->getLogger()->info("Practice and Factions progression remain separate.");
        }catch(\Throwable $exception){
            $this->getLogger()->critical("Service initialisation failed: " . $exception->getMessage());
            if(isset($this->database)){
                $this->database->close();
            }
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }
    }

    private function registerBotEntityType() : void{
        $factory = EntityFactory::getInstance();
        if(!$factory->isRegistered(BotHuman::class)){
            $factory->register(BotHuman::class, static function(World $world, CompoundTag $nbt) : BotHuman{
                return new BotHuman(EntityDataHelper::parseLocation($nbt, $world), Human::parseSkinNBT($nbt));
            }, ['OriginalNetworkBotHuman']);
        }
        // CringeArrow was never registered: `new CringeArrow` in
        // CringeBowListener threw "not registered for a save ID" on
        // every cringe-bow shot (found by /network test-godbow).
        if(!$factory->isRegistered(\Network\Core\Enchantments\CringeArrow::class)){
            $factory->register(\Network\Core\Enchantments\CringeArrow::class, static function(World $world, CompoundTag $nbt) : \Network\Core\Enchantments\CringeArrow{
                return new \Network\Core\Enchantments\CringeArrow(EntityDataHelper::parseLocation($nbt, $world), null, false, $nbt);
            }, ['OriginalNetworkCringeArrow']);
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
        if(isset($this->cosmicSummons)){
            $this->cosmicSummons->despawnAll();
        }
        if(isset($this->spawnNpcs)){
            $this->spawnNpcs->despawn();
        }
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
        // Close every plugin-owned entity before worlds unload, so no
        // leaked-entity warnings / chunk-NBT duplicates on restart.
        if(isset($this->derps)){ $this->derps->despawnAll(); }
        if(isset($this->mercenaryLive)){ $this->mercenaryLive->despawnAll(); }
        if(isset($this->playerFactionAi) && $this->playerFactionAi !== null){ $this->playerFactionAi->despawnAll(); }
        if(isset($this->lmsService)){ $this->lmsService->despawnAll(); }
        if(isset($this->endService)){ $this->endService->despawnAll(); }
        if(isset($this->fallenHeroes)){ $this->fallenHeroes->despawnAll(); }
        // Final sweep: any remaining non-player entity (projectiles,
        // outpost monsters, event props) is flagged for despawn so
        // world unload reports no leaked entities in ungenerated
        // chunks. Players are never touched.
        foreach($this->getServer()->getWorldManager()->getWorlds() as $world){
            foreach($world->getEntities() as $entity){
                if(!$entity instanceof \pocketmine\player\Player && !$entity->isClosed()){
                    $entity->flagForDespawn();
                }
            }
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
    public function getCosmicSummons() : CosmicSummonService{ return $this->cosmicSummons; }
    public function getGSetProcListener() : CosmicGSetProcListener{ return $this->gsetProcListener; }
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
    public function getAiSchedule() : AiScheduleService{ return $this->aiSchedule; }
    public function getAiIntel() : AiIntelService{ return $this->aiIntel; }
    public function getFactionTerritory() : FactionTerritoryService{ return $this->factionTerritory; }
    public function getShield() : FactionShieldService{ return $this->factionShield; }
    public function getGenBuckets() : GenBucketService{ return $this->genBuckets; }
    public function getChunkBusters() : ChunkBusterService{ return $this->chunkBusters; }
    public function getDerps() : DerpService{ return $this->derps; }
    public function getHistory() : ServerHistoryService{ return $this->history; }
    public function getAdminControls() : AdminControlService{ return $this->adminControls; }
    public function getSocialSimulation() : SocialSimulationService{ return $this->socialSimulation; }
    public function getMenus() : MenuService{ return $this->menus; }
    public function getScoreboard() : ScoreboardService{ return $this->scoreboard; }
    public function getShop() : ShopService{ return $this->shop; }
    public function getSpawnNpcs() : SpawnNpcService{ return $this->spawnNpcs; }
    public function getLmsService() : LmsService{ return $this->lmsService; }
    public function getMilestones() : MilestoneService{ return $this->milestones; }
    public function getEndService() : EndService{ return $this->endService; }
    public function getPlayerPower() : PlayerPowerService{ return $this->playerPower; }
    public function getCannoning() : CannoningService{ return $this->cannoning; }
    public function getFactionStrongholds() : FactionStrongholdService{ return $this->factionStrongholds; }
    public function getRanks() : RankService{ return $this->ranks; }
    public function getQuests() : QuestService{ return $this->quests; }
    public function getDailyChallenges() : DailyChallengeService{ return $this->dailyChallenges; }
    public function getOnboarding() : OnboardingService{ return $this->onboarding; }
    public function getDailyRewards() : DailyRewardService{ return $this->dailyRewards; }
    public function getEventSchedule() : EventScheduleService{ return $this->eventSchedule; }
    public function getSpawnLife() : SpawnLifeService{ return $this->spawnLife; }
    public function getHubHotbar() : HubHotbarService{ return $this->hubHotbar; }
    public function getKillstreaks() : KillstreakService{ return $this->killstreaks; }
    public function getPlayerKdr() : PlayerKdrService{ return $this->playerKdr; }
    public function getSoloJourney() : SoloJourneyService{ return $this->soloJourney; }
    public function getRivalLadder() : RivalLadderService{ return $this->rivalLadder; }
    public function getSoloDungeon() : SoloDungeonService{ return $this->soloDungeon; }
    public function getFallenHeroes() : FallenHeroService{ return $this->fallenHeroes; }
    public function getCoinFlips() : CoinFlipService{ return $this->coinFlips; }
    public function getPets() : InventoryPetService{ return $this->pets; }
    public function getBoosters() : BoosterService{ return $this->boosters; }
    public function getKits() : KitService{ return $this->kits; }
    public function getPlayerSettings() : PlayerSettingsService{ return $this->playerSettings; }

    // ---- Chunk 2 services (jackpot, AI economy, spies, mercenaries,
    // Raid Status, unified reputation, visible AI, Arcade, spawner stacks) ----
    private ?JackpotService $jackpot = null;
    private ?AiProductionService $aiProduction = null;
    private ?AiLifecycleService $aiLifecycle = null;
    private ?SpyService $spies = null;
    private ?MercenaryService $mercenaries = null;
    private MercenaryLiveService $mercenaryLive;
    private ?RaidStatusService $raidStatus = null;
    private ?UnifiedReputationService $unifiedReputation = null;
    private ?SpawnerStackStore $spawnerStacks = null;
    private ?ArcadeService $arcade = null;
    private ?TickBudget $tickBudget = null;
    private ?VisibleAiDirector $visibleAi = null;
    private ?\Network\Core\Player\CombatTagService $combatTags = null;
    private ?\Network\Core\World\StellarWellService $stellarWell = null;
    private ?\Network\Core\Player\ItemFlipService $itemFlips = null;
    private ?\Network\Core\Economy\VoteService $votes = null;
    // ---- Deception / middlemen / parties / AI-physical (2026-12-11) ----
    private ?AiPhysicalService $aiPhysical = null;
    private ?BaseDefenceRegistry $baseDefence = null;
    private ?DeceptionService $deception = null;
    private ?ReportService $reports = null;
    private ?MiddlemanService $middlemen = null;
    private ?PartyService $parties = null;
    private ?HallOfFameService $hallOfFame = null;
    private ?PlayerFactionAiService $playerFactionAi = null;
    private ?GearMemoryService $gearMemory = null;
    private ?FactionGearChestService $factionGearChest = null;
    private ?SocialGraphService $socialGraph = null;
    private ?\Network\Core\Factions\AiChatService $aiChat = null;
    private ?\Network\Core\Economy\MoneyNoteService $moneyNotes = null;
    private ?\Network\Core\Factions\FactionBaseBuilderService $factionBaseBuilder = null;
    private ?\Network\Core\Economy\TradeService $trade = null;
    private ?\Network\Core\Factions\AiRandomEventService $aiRandomEvents = null;
    private ?\Network\Core\Bots\ClientEntityLayer $clientEntities = null;

    public function getJackpot() : ?JackpotService{ return $this->jackpot; }
    public function getAiProduction() : ?AiProductionService{ return $this->aiProduction; }
    public function getAiLifecycle() : ?AiLifecycleService{ return $this->aiLifecycle; }
    /** Season age in seconds (SOTW phase gates read this). */
    public function seasonAgeSeconds() : int{
        $started = (int)($this->history->getSeason()["started"] ?? time());
        return max(0, time() - $started);
    }
    /**
     * Seed Hoxton as the owner's real player faction on join
     * (Shaakir 2026-12-12): created in the faction DB with the owner
     * as leader when absent, so standing diplomacy, player-faction
     * AI recruitment (/f lff) and ally help bind to a real record.
     * No-op for other players or when Hoxton already exists / the
     * owner already has a faction.
     */
    public function ensureStandingPlayerFaction(\pocketmine\player\Player $player) : void{
        $owner = (string)$this->getConfig()->getNested(AiLifecycleService::OWNER_CONFIG_KEY, "");
        if($owner === "" || strcasecmp($player->getName(), $owner) !== 0){ return; }
        $db = $this->database;
        $uuid = $player->getUniqueId()->toString();
        if($db->getFactionForPlayer($uuid) !== null){ return; }
        $name = (string)$this->getConfig()->getNested("standing-factions.player-faction", AiLifecycleService::PLAYER_FACTION);
        if($db->getFactionByName($name) !== null){ return; }
        $db->createFaction("hoxton", $name, $uuid, time());
        $player->sendMessage("§6§lHOXTON §r§7— your faction is founded. Allies: §aHomerton, HollyST, Pembury§7. Enemies: §cLondonFields, Amhurst, BethnalGreen, RR, Kingsmead§7. Recruit AI members with §e/f lff§7.");
        $this->factionDiplomacy?->ensureStandingDiplomacy();
    }
    public function getAiPhysical() : ?AiPhysicalService{ return $this->aiPhysical; }
    public function getBaseDefence() : ?BaseDefenceRegistry{ return $this->baseDefence; }
    public function getDeception() : ?DeceptionService{ return $this->deception; }
    public function getReports() : ?ReportService{ return $this->reports; }
    public function getMiddlemen() : ?MiddlemanService{ return $this->middlemen; }
    public function getPartyService() : ?PartyService{ return $this->parties; }
    public function getHallOfFame() : ?HallOfFameService{ return $this->hallOfFame; }
    public function getPlayerFactionAi() : ?PlayerFactionAiService{ return $this->playerFactionAi; }
    public function getGearMemory() : ?GearMemoryService{ return $this->gearMemory; }
    public function getFactionGearChest() : ?FactionGearChestService{ return $this->factionGearChest; }
    public function getSocialGraph() : ?SocialGraphService{ return $this->socialGraph; }
    public function getAiChat() : ?\Network\Core\Factions\AiChatService{ return $this->aiChat; }
    public function getMoneyNotes() : ?\Network\Core\Economy\MoneyNoteService{ return $this->moneyNotes; }
    public function getFactionBaseBuilder() : ?\Network\Core\Factions\FactionBaseBuilderService{ return $this->factionBaseBuilder; }
    public function getTrade() : ?\Network\Core\Economy\TradeService{ return $this->trade; }
    public function getAiRandomEvents() : ?\Network\Core\Factions\AiRandomEventService{ return $this->aiRandomEvents; }
    public function getClientEntities() : ?\Network\Core\Bots\ClientEntityLayer{ return $this->clientEntities; }
    public function getSpies() : ?SpyService{ return $this->spies; }
    public function getMercenaries() : ?MercenaryService{ return $this->mercenaries; }
    public function getRaidStatus() : ?RaidStatusService{ return $this->raidStatus; }
    public function getUnifiedReputation() : ?UnifiedReputationService{ return $this->unifiedReputation; }
    public function getSpawnerStacks() : ?SpawnerStackStore{ return $this->spawnerStacks; }
    public function getArcade() : ?ArcadeService{ return $this->arcade; }
    public function getTickBudget() : ?TickBudget{ return $this->tickBudget; }
    public function getVisibleAi() : ?VisibleAiDirector{ return $this->visibleAi; }
    public function getCombatTags() : ?\Network\Core\Player\CombatTagService{ return $this->combatTags; }
    public function getStellarWell() : ?\Network\Core\World\StellarWellService{ return $this->stellarWell; }
    public function getItemFlips() : ?\Network\Core\Player\ItemFlipService{ return $this->itemFlips; }
    public function getVotes() : ?\Network\Core\Economy\VoteService{ return $this->votes; }

    /**
     * One connected reputation score (chunk 2): social 40% + escrow 50%
     * (normalised) + history 10%. Replaces the old social-only /network rep.
     */
    public function unifiedReputationScore(string $uuid) : int{
        $rep = $this->unifiedReputation;
        if($rep === null){ return 50; }
        $social = $this->socialSimulation !== null ? (int)$this->socialSimulation->getReputation($uuid) : 50;
        $escrowScore = 0;
        if($this->escrow !== null){
            $escrowScore = EscrowDeal::reputationScore($this->escrow->store()->reputationFor($uuid));
        }
        $history = 0;
        if($this->history !== null){
            $history = (int)($this->history->getReputation($uuid) ?? 0);
        }
        // Recorded events (betrayals, scams, escrow outcomes, war kills)
        // adjust the combined base score, decaying over 30-day half-lives.
        return $rep->score($uuid, $rep->combine($social, $escrowScore, $history));
    }
    /**
     * Chunk 2 minute tick (every 1200 ticks): jackpot draws + AI ticket
     * buying, AI production cycles, spy detection rolls, mercenary
     * upkeep, Raid Status pruning. All cheap JSON state work — no entity
     * ticks, no pathfinding, no per-tick A*. The TickBudget stops the
     * batch early if it ever eats into the PvP tick; unfinished factions
     * are picked up next minute, never run twice in one tick.
     */
    private function tickChunk2() : void{
        // The budget is PER TICK: a TickBudget measures elapsed time from
        // its construction, so reusing the one built at enable would be
        // stale 8ms later and hasBudget() would be false forever — the
        // per-faction loop below would break before the first faction on
        // every run. Found by the in-server test 2026-12-11: after 8
        // minutes unpaused the director gathered (wood 236 / stone 306 /
        // iron 100 / gold 4) but ai_production.json was never written once
        // (mtime still the first run) and no faction ever produced. A
        // fresh budget each run is the correct semantics; the stored one
        // is refreshed here so getTickBudget() stays meaningful.
        $this->tickBudget = new TickBudget();
        $budget = $this->tickBudget;
        $now = time();
        try{
            // 1. Jackpot: scheduled draw, then AI factions buy in.
            $jackpot = $this->jackpot;
            if($jackpot !== null && $jackpot->drawDue($now) && $jackpot->ticketCount() > 0){
                $winner = $jackpot->draw(random_int(0, $jackpot->ticketCount() - 1), $now);
                $draws = $jackpot->draws();
                $record = end($draws);
                if($winner !== null && $record !== false){
                    $this->getServer()->broadcastMessage("§6§lJACKPOT §8>> §e" . $record["winnerName"] . " §ewon §f$" . number_format((int)$record["prize"]) . "§e!");
                }
            }
            $factions = $this->factionCampaign->getFactions();
            foreach($factions as $faction){
                if(!$budget->hasBudget()){ break; }
                $fid = (string)($faction["id"] ?? "");
                if($fid === ""){ continue; }
                $this->tickChunk2Faction($fid, (string)($faction["name"] ?? $fid), $now);
            }
            // Player-faction AI members: each on their own persistent
            // staggered slot (Stage B), checked every 5s — not the
            // shared housekeeping minute, never login-triggered.
            $this->playerFactionAi?->grindTick($this, $now);
            // Housekeeping (prunes, spy rolls, gossip, random events,
            // mercenary betrayal) runs about
            // once a minute on its own persistent gate, however often
            // this tick fires. None of it is login-triggered.
            if(!$this->aiSchedule->claimHousekeeping($now)){ return; }
            $this->raidStatus?->prune($now);
            $this->spies?->prune($now);
            $this->mercenaries?->prune($now);
            $this->deception?->prune($now);
            // 2. Spies: hourly detection rolls. An exposed spy is a
            // betrayal — recorded in the unified reputation log and as a
            // grudge for the faction that was infiltrated.
            if($this->spies !== null){
                foreach($this->spies->allContracts() as $contract){
                    if(($contract["status"] ?? "") !== "active"){ continue; }
                    $hours = max(0.0, ($now - (int)($contract["last_detection_roll"] ?? $now)) / 3600.0);
                    if($hours < 0.25){ continue; }
                    $result = $this->spies->detectionRoll((int)$contract["id"], $hours, random_int(0, 9999) / 10000, $now);
                    if($result === "exposed"){
                        $this->unifiedReputation?->recordEvent("betrayal", (string)$contract["employer"], (string)$contract["target"], "spy exposed in " . $contract["target"]);
                        $this->aiFactionDirector->addGrudge((string)$contract["target"], (string)$contract["employer"], SpyService::EXPOSURE_GRUDGE);
                        $this->getLogger()->info("Spy exposed: " . $contract["employer"] . "'s " . $contract["kind"] . " spy in " . $contract["target"] . " was caught.");
                    }
                }
            }
            // 2c. Social-graph gossip travels one relationship hop per
            // minute (bounded — never instantly to everyone).
            $this->socialGraph?->gossipTick($now);
            // 2c2. Standing diplomacy: Hoxton's named allies (Homerton,
            // HollyST, Pembury) and enemies (LondonFields, Amhurst,
            // BethnalGreen, RR, Kingsmead) are (re-)asserted whenever
            // the named factions exist (Shaakir, 2026-12-11 23:27/23:28).
            $this->factionDiplomacy?->ensureStandingDiplomacy();
            // 2d. Random fun events: at most one per AI faction per
            // hour (lucky find, dupe-hunter false alarm, surprise
            // envoy, rival showing up) — spice, never economy-breaking.
            $this->aiRandomEvents?->tick($now);
            // 3. Mercenaries: below the loyalty line (30) a mercenary may
            // defect to the employer's enemy or desert with the gear.
            if($this->mercenaries !== null){
                foreach($this->mercenaries->allContracts() as $contract){
                    if(($contract["status"] ?? "") !== "active"){ continue; }
                    if((int)($contract["loyalty"] ?? 100) >= MercenaryService::BETRAYAL_LOYALTY_LINE){ continue; }
                    $enemy = $this->aiFactionDirector->getTopGrudge((string)$contract["employer"]);
                    $result = $this->mercenaries->betrayalRoll((int)$contract["id"], random_int(0, 9999) / 10000, $enemy !== null ? (string)$enemy["target"] : null);
                    if($result === "betrayed"){
                        $this->unifiedReputation?->recordEvent("betrayal", (string)$contract["employer"], "", "mercenary #" . $contract["id"] . " (" . $contract["class"] . ") defected");
                        $this->getLogger()->info("Mercenary #" . $contract["id"] . " betrayed " . $contract["employer"] . ".");
                    }
                }
            }
        }catch(\Throwable $e){
            // One broken chunk-2 subsystem must never crash the plugin.
            $this->getLogger()->error("Chunk 2 tick failed: " . $e->getMessage());
        } finally{
            $this->socialGraph?->endBatch();
            $this->aiProduction?->endBatch();
            $this->aiSchedule->endBatch();
        }
    }

    /** One AI faction's minute of chunk-2 work: jackpot + production. */
    private function tickChunk2Faction(string $factionId, string $factionName, int $now) : void{
        $vault = $this->factionCampaign->factionVault($factionId);
        // Jackpot: the faction buys tickets from its real vault, with
        // spending intelligence (reserve, EV, free-funds cap).
        $jackpot = $this->jackpot;
        if($jackpot !== null && $this->aiSchedule->claim($factionId, "jackpot", $now)){
            $tickets = AiJackpotRules::ticketsToBuy($vault, $jackpot->pool(), $jackpot->ticketCount(), JackpotService::TICKET_PRICE, \Network\Core\Factions\AiFactionPersonality::economicProfile($factionId)["jackpot_share"]);
            if($tickets > 0){
                $jackpot->buyFactionTickets($factionId, $factionName, $tickets);
                $vault = $this->factionCampaign->factionVault($factionId);
            }
        }
        // Marketplace (Checkpoint 2.1): the faction scans /ah for
        // underpriced Cosmic items and buys with real vault money.
        // Gates, all live: personality marketDecision (reserve +
        // buy threshold), willTradeWith (repeat scammers refused),
        // AiFactionBrain::expectedValue (discount vs price risk).
        // At most one buy per faction per minute — no market draining.
        $ahBuy = $this->auctionHouse;
        $prodMem = $this->aiProduction;
        if($ahBuy !== null && $prodMem !== null && $this->aiSchedule->claim($factionId, "buy", $now)){
            foreach($ahBuy->listings() as $listing){
                $seller = (string)($listing["seller_uuid"] ?? "");
                if($seller === "faction:" . $factionId){ continue; }
                $price = (int)($listing["price"] ?? 0);
                $itemName = (string)($listing["item_name"] ?? "");
                $recorded = $itemName !== "" ? $this->socialGraph?->recordedPrice($itemName) : null;
                if($recorded === null || $recorded < 1){ continue; }
                if(!str_starts_with($seller, "faction:") && !AiProductionService::willTradeWith($prodMem->playerMemory($factionId, $seller))){ continue; }
                if(\Network\Core\Factions\AiFactionPersonality::marketDecision($factionId, $vault, $price, $recorded, $this->socialGraph?->demandIndex($itemName, $now) ?? 0.0) !== "buy"){ continue; }
                // Need-based buying (lifecycle): underpriced is not
                // enough — a member must need the slot, planned
                // production must need the ingredient, or potions
                // must be short. This stops the Day-2 market drain.
                $needMembers = [];
                foreach($this->factionCampaign->getFactions() as $cf){
                    if((string)($cf["id"] ?? "") === $factionId){ $needMembers = $cf["members"] ?? []; break; }
                }
                $need = AiLifecycleService::buyNeed($itemName, $needMembers,
                    $this->aiLifecycle?->pieces() ?? [], [], 0);
                if(!$need["need"]){ continue; }
                $discount = max(0, $recorded - $price);
                $confidence = min(0.95, 0.5 + ($recorded > 0 ? $discount / $recorded : 0.0));
                if(\Network\Core\Factions\AiFactionBrain::expectedValue($confidence, $discount, $price) <= 0.0){ continue; }
                if($ahBuy->buyForFaction($factionId, (int)$listing["id"])){
                    $vault = $this->factionCampaign->factionVault($factionId);
                }
                break;
            }
        }
        // Production (Checkpoint 2.1 duplication fix): the director
        // stockpile is the single source of truth and is DEBITED for
        // every produced item. The old sync overwrote the production
        // stockpile from the director every minute with ore multipliers
        // and double-counted diamonds/iron, never debiting the director
        // — the same resources re-minted AH gear indefinitely (only the
        // 12/hour rate cap bounded it). Now: pick a recipe whose mapped
        // director costs are affordable, debit the director, sync the
        // exact 1:1 view, produce, refund the debit if produce fails.
        $prod = $this->aiProduction;
        if($prod === null){ return; }
        $director = $this->aiFactionDirector;
        if($director === null){ return; }
        // Realistic timing + genuine surplus (2026-12-12): production
        // for sale only happens on this faction's staggered produce
        // slot, only when an AH listing slot is actually available
        // (per-faction cooldown + global rate limit — peeked here so
        // we never craft an item we cannot list), and only from
        // stockpile above the reserve kept for equipment, defence,
        // upgrades and the faction's current goal. The stockpile is
        // then really debited below; listing consumes real resources.
        // SOTW phase gate: no AH production-for-sale in the first
        // hour, and never beyond the phase unsold cap (cap is a hard
        // maximum, not a target — surplus is decided per item below).
        if(AiLifecycleService::phaseIndex($this->seasonAgeSeconds()) < 1){ return; }
        $unsold = 0;
        foreach($this->auctionHouse?->listings() ?? [] as $existing){
            if(($existing["seller_uuid"] ?? "") === "faction:" . $factionId){ $unsold++; }
        }
        if($unsold >= AiLifecycleService::maxUnsoldListings($this->seasonAgeSeconds())){ return; }
        if(!$this->aiSchedule->listingEligible($factionId, $now)){ return; }
        $reserve = AiScheduleService::reserveFor($factionId, (string)($director->getFactionState($factionId)["goal"] ?? "grind"));
        $stockpile = $director->getStockpile($factionId);
        // Recipe choice by expected margin under LIVE demand (player
        // purchases steer production), personality order as tiebreak.
        // Only surplus-affordable recipes compete; a negative-margin
        // recipe is not run for sale at all.
        $recipeChosen = null; $costsChosen = null; $bestScore = null;
        $recordedPrices = []; $demandByItem = [];
        foreach(AiProductionService::RECIPES as $r){
            $out = (string)$r["output"];
            $rp = $this->socialGraph?->recordedPrice($out);
            if($rp !== null){ $recordedPrices[\Network\Core\Factions\SocialGraphService::marketKey($out)] = $rp; }
            $demandByItem[\Network\Core\Factions\SocialGraphService::marketKey($out)] = $this->socialGraph?->demandIndex($out, $now) ?? 0.0;
        }
        foreach(\Network\Core\Factions\AiFactionPersonality::economicProfile($factionId)["recipe_order"] as $recipe){
            $costs = AiProductionService::directorCosts($recipe);
            if($costs === null){ continue; }
            if(!AiScheduleService::canSpendSurplus($stockpile, $costs, $reserve)){ continue; }
            $score = AiProductionService::recipeMarginScore($recipe, $recordedPrices, $demandByItem);
            if($score <= 0){ continue; }
            if($bestScore === null || $score > $bestScore + 1.0){
                $bestScore = $score; $recipeChosen = $recipe; $costsChosen = $costs;
            }
        }
        if($recipeChosen === null || $costsChosen === null){ return; }
        if(!$this->aiSchedule->claim($factionId, "produce", $now)){ return; }
        $produced = null;
        foreach([$recipeChosen] as $recipe){
            $costs = $costsChosen;
            if(!$director->spendResources($factionId, $costs, "production", "produce_for_sale:".$recipe, "consumption", "base", $now)){ continue; }
            // Production stockpile holds ONLY the just-debited inputs,
            // exactly once, for produce() to consume. The director keeps
            // the remainder — nothing exists in both places.
            $prod->setFactionState($factionId, $vault, [
                "diamond" => (int)($costs["diamonds"] ?? 0),
                "iron_ingot" => (int)($costs["iron"] ?? 0),
                "gold_ingot" => (int)($costs["gold"] ?? 0),
            ]);
            $produced = $prod->produce($factionId, $recipe, $now);
            if($produced === null){
                $director->creditResources($factionId, $costs, "production", "produce_failed_refund:".$recipe, "transfer", "base", $now);
                return;
            }
            break;
        }
        if($produced === null){ return; }
        $itemName = (string)($produced["item"] ?? "");
        $value = (int)($produced["baseValue"] ?? 0);
        // Market price is the RECORDED price when the living-world graph
        // has one (a rich buy inflates it; production shifts toward what
        // is now valuable). Otherwise the 1.5x base-value default.
        $recordedPrice = $this->socialGraph?->recordedPrice($itemName);
        $demand = $this->socialGraph?->demandIndex($itemName, $now) ?? 0.0;
        // Demand adjustment OR personality markup, never both stacked
        // (stacking priced AI listings ~25% over recorded and no
        // player/AI buyer would touch them).
        $baseAsk = $recordedPrice ?? (int)round($value * \Network\Core\Factions\AiFactionPersonality::economicProfile($factionId)["sell_markup"]);
        $marketPrice = $this->socialGraph !== null
            ? $this->socialGraph->demandAdjustedPrice($itemName, $baseAsk, $now) : $baseAsk;
        // Real roster gear tier (Stage D) — was hardcoded 2.0, which
        // made keep/sell blind to actual progression.
        $avgTier = $this->factionCampaign->averageGearTier($factionId);
        $decision = AiProductionService::keepOrSell($itemName, 0, $avgTier, 4.0, $marketPrice, $value, $demand);
        // Lifecycle surplus rule: never list equipment a member still
        // needs for a slot upgrade, whatever the market pays.
        $ownMembers = [];
        foreach($this->factionCampaign->getFactions() as $cf){
            if((string)($cf["id"] ?? "") === $factionId){ $ownMembers = $cf["members"] ?? []; break; }
        }
        if(AiLifecycleService::buyNeed($itemName, $ownMembers, $this->aiLifecycle?->pieces() ?? [], [], 99)["need"]){
            $decision = "keep";
        }
        if($decision !== "sell"){
            // Kept gear is issued to the weakest member: production
            // becomes real gear progression, not a vanished item.
            $this->factionCampaign->recordProducedGear($factionId, $itemName, $value);
            return;
        }
        $item = self::aiProductionItem($itemName, (int)($produced["count"] ?? 1));
        if($item === null){ return; }
        $ah = $this->auctionHouse;
        if($ah === null){ return; }
        $ah->listForFaction($factionId, $factionName, $item, $marketPrice);
    }

    /** Map a production output name to a real item, or null (not listable). */
    private static function aiProductionItem(string $name, int $count) : ?\pocketmine\item\Item{
        $item = match($name){
            "iron_ingot" => \pocketmine\item\VanillaItems::IRON_INGOT(),
            "gold_ingot" => \pocketmine\item\VanillaItems::GOLD_INGOT(),
            "diamond" => \pocketmine\item\VanillaItems::DIAMOND(),
            "diamond_sword" => \pocketmine\item\VanillaItems::DIAMOND_SWORD(),
            "diamond_chestplate" => \pocketmine\item\VanillaItems::DIAMOND_CHESTPLATE(),
            "diamond_helmet" => \pocketmine\item\VanillaItems::DIAMOND_HELMET(),
            "strength_potion" => \pocketmine\item\VanillaItems::POTION()->setType(\pocketmine\item\PotionType::STRENGTH()),
            default => null,
        };
        if($item === null){ return null; }
        return $item->setCount(max(1, $count));
    }

    public function getCrates() : CrateService{ return $this->crates; }
    public function getLootboxes() : LootboxService{ return $this->lootboxes; }
    public function getSoulMode() : SoulModeService{ return $this->soulMode; }
    public function getAuctionHouse() : AuctionHouseService{ return $this->auctionHouse; }
    public function getEscrow() : EscrowService{ return $this->escrow; }
    public function getPlayerVaults() : PlayerVaultService{ return $this->playerVaults; }
    public function getDuels() : DuelService{ return $this->duels; }
    public function getWarps() : WarpService{ return $this->warps; }
    public function getFilterService() : FilterService{ return $this->filterService; }
    public function getFixService() : FixService{ return $this->fixService; }
    public function getEndMobSpawner() : EndMobSpawnerService{ return $this->endMobSpawner; }
    public function getEmotes() : EmoteService{ return $this->emotes; }
    public function getHomes() : HomeService{ return $this->homes; }
}

