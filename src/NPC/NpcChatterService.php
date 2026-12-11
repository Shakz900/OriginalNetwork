<?php

declare(strict_types=1);

namespace Network\Core\NPC;

use Network\Core\Main;
use pocketmine\player\Player;

/**
 * Rotating NPC dialogue and contextual hints for the spawn spaceship.
 *
 * Text only: this service owns no NPC entity, position or menu — the
 * SpawnNpcService stays the NPC authority (spawn + interaction routing).
 * The coordinator can call lineForRole() when a player taps an NPC, or
 * feed hintFor() into the ambient tip rotation (SpawnLifeService).
 *
 * All rotation is deterministic: lineForRole() indexes by $seed, and
 * nextLine()/generalTip() use internal counters. There is no randomness
 * here, so tests can assert exact lines.
 */
final class NpcChatterService{

    public const ROLE_TINKERER = "tinkerer";
    public const ROLE_ENCHANTER = "enchanter";
    public const ROLE_SHOPKEEPER = "shopkeeper";
    public const ROLE_SWEEPER = "sweeper";
    public const ROLE_SCOUT = "scout";

    /** Balance below which the "sell loot" hint fires. Starting balance is $1,000. */
    public const LOW_BALANCE = 500;

    /**
     * Per-role chatter lines. Short, in-character, CosmicPE-style:
     * tips (enchanting, /kit starter, Envoy, claiming, KOTH), jokes and
     * directions around the spaceship. No line invents a price the shop
     * does not charge: diamonds sell for $100 (ShopCatalog), Envoy runs
     * on a 30-minute cycle (FactionCampaignService::$nextEnvoyTick).
     *
     * @var array<string, list<string>>
     */
    private const LINES = [
        self::ROLE_TINKERER => [
            "§6Tinkerer: §7Bring me books with rotten success rates — I'll grind them into Secret Dust.",
            "§6Tinkerer: §7Tinker a full special set and you'll earn a 20% Armor Crystal. Worth it.",
            "§6Tinkerer: §7That book's destroy rate is a death sentence. Dust it, don't gamble it.",
            "§6Tinkerer: §7Secret Dust is the real currency around here. Books are just the ore.",
            "§6Tinkerer: §7Hold the book in your hand and tap me — I'll do the rest.",
            "§6Tinkerer: §7A bad book isn't trash. It's dust waiting to happen.",
        ],
        self::ROLE_ENCHANTER => [
            "§dEnchanter: §7Books from Simple to Heroic — redeem one and fate picks the level.",
            "§dEnchanter: §7Every book rolls a random level, success rate and destroy rate. Choose wisely.",
            "§dEnchanter: §7A Legendary book with 90% success? That's a jackpot, kid.",
            "§dEnchanter: §7White Scrolls save your gear when a book fails. Stock up before you gamble.",
            "§dEnchanter: §7Enchants make the gear. Gear makes the faction. Don't skip me.",
            "§dEnchanter: §7The Tinkerer's across the deck from me. Don't mix us up — he eats bad books, I sell good ones.",
        ],
        self::ROLE_SHOPKEEPER => [
            "§aShopkeeper: §7Buy low, sell high — /shop never sleeps.",
            "§aShopkeeper: §7Got loot? /sell hand turns it into cold hard cash.",
            "§aShopkeeper: §7Diamonds sell for $100 a pop here. The Warzone pays for itself.",
            "§aShopkeeper: §7Obsidian, TNT, spawners — if it's worth owning, I've probably sold it.",
            "§aShopkeeper: §7No haggling. My prices are my prices — the market does the talking.",
            "§aShopkeeper: §7Sell your spare spawner loot before it fills your vaults.",
        ],
        self::ROLE_SWEEPER => [
            "§eRagkii: §7Just sweeping up. The Tinkerer and Enchanter are the ones you want!",
            "§eRagkii: §7I keep this spaceship spotless. You'd be amazed what warriors drop.",
            "§eRagkii: §7Yes, I fell off the ship once. We don't talk about it.",
            "§eRagkii: §7Jump down the drop shaft to reach the Warzone. Mind the water — it's there for a reason.",
            "§eRagkii: §7Sweep, sweep, sweep. Somebody has to keep the deck shiny.",
            "§eRagkii: §7If you see dust on the floor, that's Secret Dust. Kidding. Mostly.",
        ],
        self::ROLE_SCOUT => [
            "§bScout: §7New here? Grab /kit starter, then jump down into the Warzone!",
            "§bScout: §7Make a faction with /f create <name>, then claim land with /f claim.",
            "§bScout: §7KOTH is the big one — hold the hill and your faction gets rich.",
            "§bScout: §7Envoy chests drop every 30 minutes. Be there or be poor.",
            "§bScout: §7The Enchanter's on one side of the deck, the Tinkerer on the other. Both want your books.",
            "§bScout: §7Lost? /spawn brings you right back here. /wild throws you into the fight.",
        ],
    ];

    /** General tips used when no contextual hint applies. */
    private const GENERAL_TIPS = [
        "§6TIP §r§7Claim your daily starter kit with §e/kit starter§7.",
        "§6TIP §r§7Make a faction with §e/f create <name>§7, then claim land with §e/f claim§7.",
        "§6TIP §r§7Jump down the drop shaft to enter the Warzone — the water breaks your fall.",
        "§6TIP §r§7Envoy chests drop every 30 minutes. Watch the skies.",
        "§6TIP §r§7Sell spare loot with §e/sell hand§7 — diamonds fetch $100 each.",
        "§6TIP §r§7Tap the §6MENU §7compass (slot 8) any time to open the control panel.",
    ];

    /** @var array<string, int> role => next index for nextLine() */
    private array $counters = [];

    private int $fallbackCounter = 0;

    /** Deterministic line for a role: $seed rotates through the role's lines. Unknown roles fall back to the Scout greeter. */
    public function lineForRole(string $role, int $seed) : string{
        $lines = self::LINES[strtolower($role)] ?? self::LINES[self::ROLE_SCOUT];
        $index = abs($seed) % count($lines);
        return $lines[$index];
    }

    /** Next line for a role in rotation (per-role counter, wraps around). */
    public function nextLine(string $role) : string{
        $key = strtolower($role);
        $index = $this->counters[$key] ?? 0;
        $line = $this->lineForRole($key, $index);
        $this->counters[$key] = $index + 1;
        return $line;
    }

    /** Full chatter list for a role (unknown roles fall back to the Scout greeter). */
    public function chatterForRole(string $role) : array{
        return self::LINES[strtolower($role)] ?? self::LINES[self::ROLE_SCOUT];
    }

    /** All roles this service has lines for. */
    public static function roles() : array{
        return array_keys(self::LINES);
    }

    /** Total chatter lines across all roles. */
    public static function totalLines() : int{
        $total = 0;
        foreach(self::LINES as $lines){
            $total += count($lines);
        }
        return $total;
    }

    /** Deterministic general tip by seed (wraps around the tip list). */
    public function generalTip(int $seed) : string{
        return self::GENERAL_TIPS[abs($seed) % count(self::GENERAL_TIPS)];
    }

    /**
     * A contextual hint for a player, most urgent first. Uses only data
     * the existing services expose: KOTH state (FactionCampaignService),
     * faction membership (Database::getFactionForPlayer), the claim under
     * the player's feet (FactionTerritoryService::getClaimOwner) and
     * wallet balance (EconomyService::balance).
     *
     * Priority: KOTH live -> no faction -> standing on unclaimed land
     * while in a faction (factions world only) -> low balance -> a
     * rotating general tip.
     */
    public function hintFor(Player $player, Main $plugin) : string{
        if($plugin->getFactionCampaign()->isKothActive()){
            return "§6§lKOTH IS LIVE! §r§7Hold the hill — go now, your faction needs you!";
        }
        $uuid = $player->getUniqueId()->toString();
        $faction = $plugin->getDatabase()->getFactionForPlayer($uuid);
        if($faction === null){
            return "§6TIP §r§7You're factionless! Make one with §e/f create <name>§7 or join a friend's with §e/f join <name>§7.";
        }
        $world = $player->getWorld();
        if($world->getFolderName() === "factions"){
            $pos = $player->getPosition();
            if($plugin->getFactionTerritory()->getClaimOwner("factions", $pos->getFloorX(), $pos->getFloorZ()) === null){
                return "§6TIP §r§7This land is unclaimed — plant your flag with §e/f claim§7 before someone else does.";
            }
        }
        if($plugin->getEconomy()->balance($uuid) < self::LOW_BALANCE){
            return "§6TIP §r§7Wallet running low? Sell spare loot with §e/sell hand§7 — diamonds fetch $100 each.";
        }
        $tip = $this->generalTip($this->fallbackCounter);
        ++$this->fallbackCounter;
        return $tip;
    }
}
