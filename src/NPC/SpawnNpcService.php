<?php

declare(strict_types=1);

namespace Network\Core\NPC;

use Network\Core\Bots\BotMatchService;
use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\World;

/**
 * Spawn-spaceship NPCs, rebuilt from public CosmicPE sources only.
 *
 * Wiki (wiki.cosmicpe.me/wiki/Getting_Started): "When you first join,
 * you'll spawn inside a spaceship. Here you will find the Tinkerer, the
 * Enchanter, and other NPCs. Jump down to enter the warzone and use /spawn
 * to return to the spaceship at any time." Older wiki revisions name a
 * fellow sweeper, Ragkii, and a wiki changelog entry notes the Sweeper
 * "would sometimes fall from the spaceship into the warzone", so Ragkii is
 * spawned stationary here (that fall is a bug, not a feature to copy).
 *
 * Wiki roles (wiki.cosmicpe.me/wiki/Enchanting):
 * - Enchanter: the primary source of custom enchantment books. Right-click
 *   redeems a book for a randomized book of the tier with random level,
 *   success rate and destroy rate.
 * - Tinkerer: trade enchantment books with unviable success/destroy rates
 *   for secret dust; tinkering special set armor awards a 20% armor
 *   crystal. /tinkerer opens a reusable menu (changelog 2024-11-14).
 * - Shop: a /shop GUI exists on CosmicPE (wiki changelog: "Obsidian could
 *   not be bought from /shop GUI"). The wiki gives no shopkeeper NPC name,
 *   so the NPC is called "Shopkeeper" — a reconstruction, not a wiki fact.
 *
 * Wired into Main (getSpawnNpcs()), PlayerListener (interactions) and
 * FactionCampaignService (spawnSpawnNpcs() at spawn build): construct it
 * with the plugin, call spawnSpawnNpcs() once the spawn world/position
 * is ready, and route EntityDamageByEntityEvent /
 * PlayerInteractEntityEvent hits on the returned NPCs through
 * handleInteract() from the listener that owns NPC interaction.
 */
final class SpawnNpcService{

    public const ROLE_TINKERER = BotMatchService::ROLE_TINKERER;
    public const ROLE_ENCHANTER = BotMatchService::ROLE_ENCHANTER;
    public const ROLE_SHOPKEEPER = BotMatchService::ROLE_SHOPKEEPER;
    public const ROLE_SWEEPER = BotMatchService::ROLE_SWEEPER;

    /**
     * Offsets from the spawn position (a ring around spawn so every NPC is
     * visible the moment a player runs /spawn). The wiki gives no exact
     * coordinates for the spaceship NPCs, so these are a sensible
     * reconstruction, not copied positions.
     * @var array<string, array{0: float, 1: float, 2: float}>
     */
    private const OFFSETS = [
        self::ROLE_TINKERER => [-3.5, 0.0, 0.0],
        self::ROLE_ENCHANTER => [3.5, 0.0, 0.0],
        self::ROLE_SHOPKEEPER => [0.0, 0.0, -3.5],
        self::ROLE_SWEEPER => [0.0, 0.0, 3.5],
    ];

    /** @var array<string, string> role => nametag (wiki names where known) */
    private const NAMETAGS = [
        self::ROLE_TINKERER => "§6§lTinkerer\n§7Trade unwanted books for secret dust",
        self::ROLE_ENCHANTER => "§d§lEnchanter\n§7Enchantment books — tap to browse",
        self::ROLE_SHOPKEEPER => "§a§lShopkeeper\n§7Buy & sell — /shop",
        self::ROLE_SWEEPER => "§eRagkii §7— Sweeper\n§7Keeping the spaceship spotless",
    ];

    /** @var array<int, string> entity runtime id => NPC role */
    private static array $rolesByRuntimeId = [];

    /** @var array<string, Human> role => spawned NPC */
    private array $spawned = [];

    public function __construct(private Main $plugin){
    }

    /**
     * Spawn the stationary spawn-spaceship NPCs around $spawnPos.
     * Safe to call again (e.g. after a world reload): any NPCs this service
     * previously spawned are despawned first.
     *
     * @return array<string, Human> role => NPC (keys: tinkerer, enchanter,
     *         shopkeeper, sweeper)
     */
    public function spawnSpawnNpcs(World $world, Vector3 $spawnPos) : array{
        $this->despawn();
        foreach(self::OFFSETS as $role => $offset){
            $x = $spawnPos->x + $offset[0];
            $y = $spawnPos->y + $offset[1];
            $z = $spawnPos->z + $offset[2];
            // Face the spawn point so the NPC looks at arriving players.
            $dx = $spawnPos->x - $x;
            $dz = $spawnPos->z - $z;
            $yaw = rad2deg(atan2(-$dx, $dz));
            $npc = new Human(
                new Location($x, $y, $z, $world, $yaw, 0.0),
                BotMatchService::createRoleSkin($role)
            );
            $npc->setNameTag(self::NAMETAGS[$role]);
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            // Stationary shopkeeper-style NPCs: never wander, never fall off
            // the spaceship (the wiki changelog records the real Sweeper
            // falling into the warzone as a bug).
            if(method_exists($npc, "setImmobile")){
                $npc->setImmobile(true);
            }
            $npc->spawnToAll();
            $this->spawned[$role] = $npc;
            self::$rolesByRuntimeId[$npc->getId()] = $role;
        }
        $this->plugin->getLogger()->info("Spawn NPCs placed: Tinkerer, Enchanter, Shopkeeper, Ragkii (sweeper).");
        return $this->spawned;
    }

    /** @return array<string, Human> role => NPC currently spawned by this service */
    public function getSpawned() : array{
        return $this->spawned;
    }

    /** Role of a spawn NPC, or null when the entity is not one of ours. */
    public static function getRole(Human $npc) : ?string{
        return self::$rolesByRuntimeId[$npc->getId()] ?? null;
    }

    /**
     * Open the right menu for a spawn NPC when a player interacts with it.
     * Returns true when $npc is one of this service's NPCs (handled),
     * false otherwise (the caller should fall through to other handlers).
     *
     * - Enchanter -> the existing Enchanter form
     *   (CosmicEnchantService::openEnchanter).
     * - Shopkeeper -> the existing shop GUI (ShopService::open).
     * - Tinkerer -> the real tinker flow: the held enchantment book is
     *   traded for Secret Dust + XP, or a held special set armor piece
     *   becomes a 20% Armor Set Crystal (CosmicEnchantService::tinker),
     *   also reachable via /tinkerer.
     * - Ragkii (sweeper) -> flavour line only, no menu.
     */
    public function handleInteract(Player $player, Human $npc) : bool{
        $role = self::getRole($npc);
        if($role === null){
            return false;
        }
        if($role === self::ROLE_ENCHANTER){
            $this->plugin->getCosmicEnchantService()->openEnchanter($player);
        }elseif($role === self::ROLE_SHOPKEEPER){
            $this->plugin->getShop()->open($player);
        }elseif($role === self::ROLE_TINKERER){
            $this->plugin->getCosmicEnchantService()->tinker($player);
        }elseif($role === self::ROLE_SWEEPER){
            // Ragkii talks: rotating chatter + a contextual hint for the player.
            $chatter = new \Network\Core\NPC\NpcChatterService();
            $player->sendMessage("§eRagkii: §7" . $chatter->nextLine(\Network\Core\NPC\NpcChatterService::ROLE_SWEEPER));
            $player->sendMessage("§8» §7" . $chatter->hintFor($player, $this->plugin));
        }
        return true;
    }

    /** Despawn every NPC this service spawned (e.g. before a re-spawn). */
    public function despawn() : void{
        foreach($this->spawned as $npc){
            unset(self::$rolesByRuntimeId[$npc->getId()]);
            if(!$npc->isClosed()){
                $npc->close();
            }
        }
        $this->spawned = [];
    }
}
