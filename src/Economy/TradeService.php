<?php
declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\PlayerFactionAiService;
use Network\Core\Main;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * Trade manager: resolves a trade partner from the AI standing next
 * to the player, values items, and owns the live TradeSession per
 * player (one at a time — opening a second trade closes the first).
 *
 * PARTNERS (any random AI, not just faction members):
 * - a player-faction AI member (name tag = member name): their own
 *   vault + their faction's bank pay for what they buy.
 * - a campaign AI (name tag "Name [Faction | ROLE | Set]"): the
 *   faction's bank pays; their vault is the deterministic UUID vault
 *   for that AI name (same scheme as player-faction members).
 * - any other Human (a practice bot, a stray NPC): a free trader
 *   with a small wallet ($5,000 seed, recorded in trade state) and
 *   their own deterministic UUID vault. They can still buy and sell,
 *   they just cannot afford God Sets.
 *
 * VALUATION (TradeService::valueOf): the recorded market price from
 * the social graph wins when the market has seen the item; otherwise
 * the plugin estimate table below (BASE_VALUE for materials, per-tier
 * enchant values, set-piece base by tier). Money notes are worth
 * their face value. Everything else is $0 to an AI — it declines
 * rather than paying for junk it cannot sell.
 */
final class TradeService{
    /** Plugin estimates, dollars per item (one item, not per stack unit — count is applied by valueOf). */
    public const BASE_VALUE = [
        "Diamond" => 100, "Netherite Ingot" => 500, "Gold Ingot" => 50, "Iron Ingot" => 10,
        "Emerald" => 40, "Coal" => 2, "Redstone Dust" => 3, "Lapis Lazuli" => 5,
        "Obsidian" => 20, "Ender Pearl" => 30, "Blaze Rod" => 25, "Nether Star" => 1000,
        "Totem of Undying" => 2000, "Elytra" => 5000, "Trident" => 3000,
        "Diamond Sword" => 150, "Diamond Pickaxe" => 150, "Diamond Axe" => 150,
        "Diamond Helmet" => 120, "Diamond Chestplate" => 200, "Diamond Leggings" => 180, "Diamond Boots" => 120,
        "Bow" => 50, "Fishing Rod" => 20, "Shield" => 80, "Enchanted Book" => 100,
        "Experience Bottle" => 5, "Golden Apple" => 30, "Enchanted Golden Apple" => 500,
        "Paper" => 1, "Book" => 5, "Name Tag" => 50, "Snowball" => 1, "Sugar" => 2,
        "Ink Sac" => 5, "Firework Star" => 15, "Milk Bucket" => 10, "Torch" => 1, "Redstone Torch" => 2,
    ];
    /** Per enchant on a piece of gear, dollars by tier (plugin estimates; market price overrides). */
    public const ENCHANT_VALUE = [
        "simple" => 100, "unique" => 250, "elite" => 500, "ultimate" => 1000,
        "legendary" => 2500, "soul" => 5000, "heroic" => 10000, "mastery" => 20000,
    ];
    /** Base value of a named set piece, dollars by set (plugin estimates; market price overrides). */
    public const SET_VALUE = [
        "phantom" => 40000, "yeti" => 15000, "engineer" => 25000, "dimensional_traveler" => 30000,
        "dragon_slayer" => 35000, "ranger" => 20000, "mother_of_yijki" => 25000, "supreme" => 50000,
        "koth" => 45000, "ancient" => 100000, "mutant" => 30000,
    ];
    /** Free-trader seed wallet. */
    public const TRADER_SEED = 5000;

    /** @var array<string, TradeSession> player UUID => live session. */
    private array $sessions = [];
    /** @var array<string, int> free-trader wallet balances, keyed by AI vault UUID. */
    private array $traderWallets = [];

    public function __construct(private Main $plugin, private string $path){
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ return; }
        $decoded = json_decode((string)@file_get_contents($this->path), true);
        if(is_array($decoded) && isset($decoded["traderWallets"]) && is_array($decoded["traderWallets"])){
            foreach($decoded["traderWallets"] as $uuid => $balance){ $this->traderWallets[(string)$uuid] = (int)$balance; }
        }
    }

    private function save() : void{
        @file_put_contents($this->path, json_encode(["traderWallets" => $this->traderWallets], JSON_PRETTY_PRINT));
    }

    /** Value of one item stack, in dollars. Market price first, estimates second, $0 for junk. */
    public static function valueOf(Main $plugin, Item $item) : int{
        if($item->isNull()){ return 0; }
        $notes = $plugin->getMoneyNotes();
        if($notes !== null){
            $noteValue = $notes->value($item);
            if($noteValue !== null){ return $noteValue * $item->getCount(); }
        }
        $name = $item->getName();
        $graph = $plugin->getSocialGraph();
        if($graph !== null){
            $market = $graph->recordedPrice($name);
            if($market !== null){ return $market * $item->getCount(); }
        }
        $value = self::BASE_VALUE[$name] ?? 0;
        $setId = CosmicEnchantItemCodec::readSetId($item);
        if($setId !== null){
            $value += self::SET_VALUE[$setId] ?? 10000;
        }
        $enchants = CosmicEnchantItemCodec::readItem($item);
        $catalog = $plugin->getEnchantments();
        foreach($enchants as $id => $level){
            $def = $catalog->get($id);
            $tier = $def !== null ? $def->tier->value : "simple";
            $value += (self::ENCHANT_VALUE[$tier] ?? 100) * $level;
        }
        return $value * $item->getCount();
    }

    /** The player's live trade session, if any. */
    public function sessionFor(Player $player) : ?TradeSession{
        return $this->sessions[$player->getUniqueId()->toString()] ?? null;
    }

    /** Open a trade with the nearest tradeable AI within 5 blocks. Returns false when none is near. */
    public function openNearest(Player $player) : bool{
        $best = null;
        $bestDist = 5.0;
        foreach($player->getWorld()->getNearbyEntities($player->getBoundingBox()->expandedCopy(5, 5, 5)) as $entity){
            if(!$entity instanceof Human || $entity === $player){ continue; }
            $dist = $entity->getPosition()->distance($player->getPosition());
            if($dist <= $bestDist){ $best = $entity; $bestDist = $dist; }
        }
        if($best === null){
            $player->sendMessage("§cNo AI is standing near you — walk up to one and use §f/trade§c again (or right-click them).");
            return false;
        }
        return $this->openWith($player, $best);
    }

    /** Open a trade with a specific entity the player right-clicked. Returns false when it is not tradeable. */
    public function openWith(Player $player, Entity $entity) : bool{
        $partner = $this->partnerFor($entity);
        if($partner === null){
            $player->sendMessage("§cThat one doesn't trade — try another AI.");
            return false;
        }
        $existing = $this->sessionFor($player);
        if($existing !== null){ $existing->cancel("You opened a new trade."); }
        $session = new TradeSession($this->plugin, $player, $partner);
        if(!$session->open()){
            $player->sendMessage("§cCould not open the trade window — try again.");
            return false;
        }
        $this->sessions[$player->getUniqueId()->toString()] = $session;
        $player->sendMessage("§6§lTRADE §r§7— trading with §f" . $partner["name"] . "§7. Drag items into the top box; click the §agreen glass§7 to confirm, the §cred glass§7 to cancel.");
        return true;
    }

    /** Close and forget a finished session (settle/cancel already returned the items). */
    public function forget(Player $player) : void{
        unset($this->sessions[$player->getUniqueId()->toString()]);
    }

    /** Disconnect mid-trade: re-home the player's items into their vault (never lost, never duplicated). */
    public function onPlayerQuit(Player $player) : void{
        $session = $this->sessionFor($player);
        if($session === null){ return; }
        // Runs before the window listener's close handler (registered
        // first in Main), so the session is already cancelled when the
        // window closes and the items are NOT also returned to the
        // (already saving) inventory.
        $session->cancelOffline();
        $this->forget($player);
    }

    /**
     * Resolve a trade partner from an entity's name tag.
     * Campaign name tags look like "§bName §7[Faction | ROLE | Set]".
     * Returns null for entities with no usable name (monsters, unnamed bots).
     */
    public function partnerFor(Entity $entity) : ?array{
        // Real players are Player instances — only AI (plain Human) entities trade here.
        if($entity instanceof Player || !$entity instanceof Human){ return null; }
        $raw = $entity->getNameTag();
        $plain = preg_replace("/§./", "", $raw) ?? "";
        $plain = trim($plain);
        if($plain === "" || strcasecmp($plain, $entity->getName()) === 0 && !$entity->isNameTagVisible()){
            // Unnamed bot — still tradeable under its entity name when it has one.
            if($entity->getName() === ""){ return null; }
            $plain = $entity->getName();
        }
        $name = $plain;
        $factionName = null;
        if(preg_match("/^([^\[]+?)\s*\[(.+?)\]/", $plain, $m) === 1){
            $name = trim($m[1]);
            $parts = array_map("trim", explode("|", $m[2]));
            $factionName = $parts[0] ?? null;
        }
        // Strip a trailing " — ..." suffix (Land Rush / Captain tags).
        $name = trim((string)preg_replace("/\s+—.*$/", "", $name));
        if($name === ""){ return null; }
        $ai = $this->plugin->getPlayerFactionAi();
        if($ai !== null){
            $member = $ai->memberByNameAny($name);
            if($member !== null){
                return [
                    "name" => $name,
                    "kind" => "member",
                    "factionId" => $member["factionId"] ?? null,
                    "vaultUuid" => PlayerFactionAiService::aiUuid($name),
                    "playstyle" => $member["playstyle"] ?? "grinder",
                ];
            }
        }
        if($factionName !== null && $factionName !== ""){
            $factionId = null;
            foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
                if(strcasecmp((string)($faction["name"] ?? ""), $factionName) === 0){
                    $factionId = (string)($faction["id"] ?? "");
                    break;
                }
            }
            if($factionId !== null && $factionId !== ""){
                return [
                    "name" => $name,
                    "kind" => "campaign",
                    "factionId" => $factionId,
                    "vaultUuid" => PlayerFactionAiService::aiUuid($name),
                    "playstyle" => "grinder",
                ];
            }
        }
        // Free trader: small seed wallet, own vault.
        $uuid = PlayerFactionAiService::aiUuid($name);
        if(!isset($this->traderWallets[$uuid])){
            $this->traderWallets[$uuid] = self::TRADER_SEED;
            $this->save();
        }
        return [
            "name" => $name,
            "kind" => "trader",
            "factionId" => null,
            "vaultUuid" => $uuid,
            "playstyle" => "trader",
        ];
    }
}
