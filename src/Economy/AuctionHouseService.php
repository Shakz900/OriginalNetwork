<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\FactionCampaignService;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use Network\Core\UI\VirtualMenu;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;
use RuntimeException;

/**
 * /ah — player-to-player Auction House (no bidding; see /bah for bids).
 *
 * Wiki facts (wiki.cosmicpe.me, "AH & Black AH"): "/ah sell <value> is used
 * to list an item on the auction house. Players can append k, m, or b to
 * the <value> to automatically multiply the amount by 1,000, 1,000,000, or
 * 1,000,000,000. Each item listed on /ah expires after 24 hours." The /ah
 * UI shows all listings with seller names and supports filtering by item
 * type; items are bought by clicking. "Each item listed on /ah is subject
 * to a sales fee, depending on rank."
 *
 * Plugin defaults (wiki gives no numbers): a flat 5% fee taken from the
 * seller's proceeds (no rank system exists to vary it), and a per-player
 * listing cap of 8 (wiki changelog: "ah limit increased from 6 to 8
 * items"). Expired listings are not deleted: the item moves to the
 * seller's returns box, claimable with /ah collect.
 *
 * Listings and returns persist in auction_house.json via the same
 * JsonFileStore pattern as EconomyService. The Black Market Auction House
 * (/bah) lives in this same service — it is a second market on the same
 * authority, not a second AH: its auctions are timed bidding rounds on
 * server-generated items (see BlackMarketAuction), its winnings land in
 * the same returns box, and it shares this file's persistence.
 */
final class AuctionHouseService{

    public const MAX_LISTINGS_PER_PLAYER = 8;
    /** AI supply: at most this share of live listings (configurable). */
    public const AI_SUPPLY_PERCENT = 40;
    /** Bootstrap allowance so an empty SOTW market can start; pacing still applies. */
    public const AI_SUPPLY_MIN_ALLOWANCE = 4;
    /** Absolute safety cap regardless of market size (configurable). */
    public const AI_SUPPLY_ABSOLUTE_CAP = 40;
    /** AI may not list below half or above 2.5x recorded market price. */
    public const AI_PRICE_FLOOR_RATIO = 0.5;
    public const AI_PRICE_CEILING_RATIO = 2.5;

    /**
     * Genuine percentage-based AI supply limit (Stage B §6; previously
     * the comment said 40% but the code was an absolute 40). AI share
     * of live listings after adding must stay within $percent, with a
     * small bootstrap allowance for an empty market and an absolute
     * safety cap. Pure for testing.
     */
    public static function aiSupplyAllows(int $aiListings, int $totalListings,
        int $percent = self::AI_SUPPLY_PERCENT,
        int $minAllowance = self::AI_SUPPLY_MIN_ALLOWANCE,
        int $absoluteCap = self::AI_SUPPLY_ABSOLUTE_CAP) : bool{
        if($aiListings >= $absoluteCap){ return false; }
        $after = $aiListings + 1;
        if($after <= $minAllowance){ return true; }
        return $after * 100 <= $percent * ($totalListings + 1);
    }

    /** Price band vs recorded market price: no dumping, no artificial inflation. */
    public static function aiPriceInBand(int $price, ?int $recordedPrice) : bool{
        if($price <= 0){ return false; }
        if($recordedPrice === null || $recordedPrice <= 0){ return true; }
        return $price >= (int)floor($recordedPrice * self::AI_PRICE_FLOOR_RATIO)
            && $price <= (int)ceil($recordedPrice * self::AI_PRICE_CEILING_RATIO);
    }
    public const EXPIRY_SECONDS = 86400; // wiki: 24 hours
    /** PLUGIN DEFAULT: flat 5% of the sale price, taken from seller proceeds. */
    public const FEE_RATE = 0.05;

    /** @var array{version: int, listings: array<int, array<string, mixed>>, returns: array<string, array<int, array<string, mixed>>>, black_market?: array<string, mixed>} */
    private array $state = ["version" => 1, "listings" => [], "returns" => []];
    private string $path;
    private BlackMarketAuction $blackMarket;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "auction_house.json";
        $this->blackMarket = new BlackMarketAuction(time());
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["listings"] ?? null) || !is_array($decoded["returns"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Auction House save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
        if(is_array($decoded["black_market"] ?? null)){
            $this->blackMarket->restore($decoded["black_market"]);
        }
    }

    private function save() : void{
        $this->state["black_market"] = $this->blackMarket->state();
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist Auction House state."); }
    }

    /**
     * Wiki price suffixes: k = 1,000, m = 1,000,000, b = 1,000,000,000.
     * Accepts plain integers and decimals ("1.5m" => 1,500,000). Returns null
     * for anything that is not a positive price.
     */
    public static function parsePrice(string $raw) : ?int{
        $raw = strtolower(trim($raw));
        if($raw === ""){
            return null;
        }
        $multiplier = 1;
        $last = substr($raw, -1);
        if($last === "k" || $last === "m" || $last === "b"){
            $multiplier = $last === "k" ? 1000 : ($last === "m" ? 1000000 : 1000000000);
            $raw = substr($raw, 0, -1);
        }
        if(!is_numeric($raw)){
            return null;
        }
        $value = (int)round((float)$raw * $multiplier);
        return $value >= 1 && $value <= 2000000000 ? $value : null;
    }

    /** @return array<int, array<string, mixed>> live listings, oldest first. */
    public function listings() : array{
        $this->sweepExpired();
        $listings = array_values($this->state["listings"]);
        usort($listings, static fn(array $a, array $b) : int => (int)($a["created_at"] ?? 0) <=> (int)($b["created_at"] ?? 0));
        return $listings;
    }

    public function countForSeller(string $uuid) : int{
        $count = 0;
        foreach($this->state["listings"] as $listing){
            if((string)($listing["seller_uuid"] ?? "") === $uuid){ ++$count; }
        }
        return $count;
    }

    /** List the item in the player's hand for $price. */
    public function sell(Player $player, int $price) : void{
        $item = $player->getInventory()->getItemInHand();
        if($item->isNull() || $item->getCount() < 1){
            $player->sendMessage("§cHold the item you want to sell in your hand.");
            return;
        }
        if($price < 1){
            $player->sendMessage("§cUsage: /ah sell <price> — try 10k, 1.5m or 250000.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        if($this->countForSeller($uuid) >= self::MAX_LISTINGS_PER_PLAYER){
            $player->sendMessage("§cYou already have " . self::MAX_LISTINGS_PER_PLAYER . " listings (the /ah limit). Cancel one with /ah cancel <id>.");
            return;
        }
        $now = time();
        $id = (int)($now . random_int(100, 999));
        // Keep the id unique even within the same second.
        while(isset($this->state["listings"][$id])){ $id += 1; }
        $count = $item->getCount();
        $name = $item->getName();
        $this->state["listings"][$id] = [
            "id" => $id,
            "seller_uuid" => $uuid,
            "seller_name" => $player->getName(),
            "item" => ItemCodec::encode($item),
            "item_name" => $name,
            "price" => $price,
            "created_at" => $now,
            "expires_at" => $now + self::EXPIRY_SECONDS,
        ];
        $player->getInventory()->setItemInHand(VanillaBlocks::AIR()->asItem());
        $this->save();
        $player->sendMessage("§aListed §f" . $name . " x" . $count . " §afor §f$" . number_format($price) . "§a. It expires in 24 hours (id §f" . $id . "§a).");
        // Market gossip: a listing 2x above the recorded price gets
        // called out in public chat (see SocialGraphService).
        $this->calloutIfOverpriced($name, $player->getName(), $price);
    }

    /**
     * List an item on behalf of an AI faction (chunk 2: AI production →
     * /ah). Same rules as a player listing — 8-listing cap per seller,
     * 24h expiry, 5% fee on sale — with the seller recorded as
     * "faction:<id>" so buy() can route the proceeds to the real faction
     * vault instead of a player wallet. Returns the listing id, or null
     * when the faction is already at its listing cap.
     */
    public function listForFaction(string $factionId, string $factionName, Item $item, int $price, ?string $pieceId = null) : ?int{
        if($item->isNull() || $item->getCount() < 1 || $price < 1){ return null; }
        // AI factions trade cosmic content only — set pieces, books,
        // scrolls, orbs, soul gems, pets, spawners, lootboxes. Wood,
        // dirt, ingots and vanilla gear never enter the AI economy.
        if(\Network\Core\Gear\CosmicItemFactory::keyOf($item) === null){ return null; }
        $sellerKey = "faction:" . $factionId;
        if($this->countForSeller($sellerKey) >= self::MAX_LISTINGS_PER_PLAYER){ return null; }
        // AI supply distortion guard (2.4): AI factions together may
        // hold at most 40% of live listings, and may not dump below
        // half the recorded market price (supply must not crash AH).
        $aiListings = 0;
        foreach($this->state["listings"] as $l){ if(str_starts_with((string)($l["seller_uuid"] ?? ""), "faction:")){ $aiListings++; } }
        $cfg = $this->plugin->getConfig();
        if(!self::aiSupplyAllows($aiListings, count($this->state["listings"]),
            (int)$cfg->getNested("auction-house.ai-supply-percent", self::AI_SUPPLY_PERCENT),
            (int)$cfg->getNested("auction-house.ai-supply-min-allowance", self::AI_SUPPLY_MIN_ALLOWANCE),
            (int)$cfg->getNested("auction-house.ai-supply-absolute-cap", self::AI_SUPPLY_ABSOLUTE_CAP))){ return null; }
        $graph = $this->plugin->getSocialGraph();
        $recorded = $graph !== null ? $graph->recordedPrice($item->getName()) : null;
        if(!self::aiPriceInBand($price, $recorded)){ return null; }
        // Realistic timing (2026-12-12): caps bound how much AI holds,
        // pacing bounds how fast it arrives. Persistent per-faction
        // listing cooldown + global AI listing rate limit, claimed
        // atomically in AiScheduleService. This is the single gate
        // every AI listing passes through (director production and
        // player-faction AI alike) — 20 factions due at once still
        // produce at most one listing per global interval.
        $marketHeat = ($recorded !== null && $recorded > 0) ? max(0.0, ($recorded - $price) / $recorded) : 0.0;
        if(!$this->plugin->getAiSchedule()->tryClaimListing($factionId, time(), $marketHeat)){ return null; }
        $now = time();
        $id = (int)($now . random_int(100, 999));
        while(isset($this->state["listings"][$id])){ $id += 1; }
        $this->state["listings"][$id] = [
            "id" => $id,
            "seller_uuid" => $sellerKey,
            "seller_name" => $factionName . " (AI Faction)",
            "item" => ItemCodec::encode($item),
            "item_name" => $item->getName(),
            "price" => $price,
            "created_at" => $now,
            "expires_at" => $now + self::EXPIRY_SECONDS,
            // Registry identity travels with the listing so sale,
            // cancel and expiry settle the exact piece (2026-12-12).
            "piece_id" => $pieceId,
        ];
        $this->save();
        $this->calloutIfOverpriced($item->getName(), $factionName . " (AI Faction)", $price);
        return $id;
    }

    /** Overpriced-listing callout, shared by player and AI listings. */
    private function calloutIfOverpriced(string $itemName, string $sellerName, int $price) : void{
        $graph = $this->plugin->getSocialGraph();
        if($graph === null){ return; }
        $callout = $graph->calloutForListing($itemName, $sellerName, $price, $graph->recordedPrice($itemName) ?? $price);
        if($callout !== null){
            $this->plugin->getServer()->broadcastMessage($callout);
        }
    }

    /** Registry piece back to stored on cancel/expiry (no physical duplicate). */
    private function registryReturn(array $listing, string $event) : bool{
        $lifecycle = $this->plugin->getAiLifecycle();
        if($lifecycle === null){ return false; }
        $ids = $listing["piece_ids"] ?? null;
        if(!is_array($ids) || $ids === []){
            $pieceId = $listing["piece_id"] ?? null;
            $ids = is_string($pieceId) && $pieceId !== "" ? [$pieceId] : [];
        }
        $any = false;
        foreach($ids as $pieceId){
            if(is_string($pieceId) && $lifecycle->piece($pieceId) !== null){
                $any = $lifecycle->transitionPiece($pieceId, "stored", null, time(), $event) || $any;
            }
        }
        return $any;
    }

    /**
     * List a looted complete set / weapon bundle as ONE premium AH
     * listing (Shaakir 2026-12-12): every registry piece travels
     * with the listing and transfers together on sale; cancel/expiry
     * returns every piece. No duplication: pieces are "listed" in
     * the registry for the whole listing lifetime.
     *
     * @param Item[] $items @param string[] $pieceIds
     */
    public function listBundleForFaction(string $factionId, string $factionName,
        array $items, int $price, array $pieceIds, string $label,
        ?string $originalOwner = null) : ?int{
        if($items === [] || $price < 1){ return null; }
        $first = $this->listForFaction($factionId, $factionName, $items[0], $price,
            $pieceIds[0] ?? null);
        if($first === null){ return null; }
        $this->state["listings"][$first]["item_name"] = $label;
        $this->state["listings"][$first]["bundle_items"] = array_map(
            static fn($it) => ItemCodec::encode($it), $items);
        $this->state["listings"][$first]["piece_ids"] = array_values($pieceIds);
        $this->state["listings"][$first]["original_owner"] = $originalOwner;
        $this->save();
        return $first;
    }

    /** AI faction cancels its own listing; registry piece returns to stored, other items to gear chest. */
    public function cancelForFaction(string $factionId, int $id) : bool{
        $listing = $this->state["listings"][$id] ?? null;
        if($listing === null || (string)($listing["seller_uuid"] ?? "") !== "faction:" . $factionId){ return false; }
        $item = ItemCodec::decode($listing["item"] ?? null);
        unset($this->state["listings"][$id]);
        if(!$this->registryReturn($listing, "ah_listing_cancelled_returned")){
            $chest = $this->plugin->getFactionGearChest();
            if($item !== null && ($chest === null || !$chest->deposit($factionId, $item))){
                $this->state["returns"]["faction:" . $factionId][] = $listing["item"] ?? [];
            }
        }
        $this->save();
        return true;
    }

    public function cancel(Player $player, int $id) : void{
        $listing = $this->state["listings"][$id] ?? null;
        if($listing === null){
            $player->sendMessage("§cNo listing with id " . $id . ".");
            return;
        }
        if((string)($listing["seller_uuid"] ?? "") !== $player->getUniqueId()->toString() && !$player->hasPermission("originalnetwork.admin")){
            $player->sendMessage("§cThat listing is not yours.");
            return;
        }
        $item = ItemCodec::decode($listing["item"] ?? null);
        unset($this->state["listings"][$id]);
        $this->save();
        if($item !== null){
            $this->giveOrReturn($player, $item);
        }
        $player->sendMessage("§eListing #" . $id . " cancelled; the item was returned to you.");
    }

    /** Buy a listing: buyer pays, seller is credited minus the 5% fee. */
    public function buy(Player $buyer, int $id) : void{
        $this->sweepExpired();
        $listing = $this->state["listings"][$id] ?? null;
        if($listing === null){
            $buyer->sendMessage("§cThat listing no longer exists (it may have expired or been bought).");
            return;
        }
        $price = (int)($listing["price"] ?? 0);
        $sellerUuid = (string)($listing["seller_uuid"] ?? "");
        if($sellerUuid === $buyer->getUniqueId()->toString()){
            $buyer->sendMessage("§cYou cannot buy your own listing. Cancel it with /ah cancel " . $id . ".");
            return;
        }
        if($price < 1){
            $buyer->sendMessage("§cThat listing has an invalid price.");
            return;
        }
        $item = ItemCodec::decode($listing["item"] ?? null);
        if($item === null){
            unset($this->state["listings"][$id]);
            $this->save();
            $buyer->sendMessage("§cThat listing was corrupt and has been removed.");
            return;
        }
        if(!$this->plugin->getEconomy()->adjustWallet($buyer, -$price, "Auction House purchase #" . $id)){
            $buyer->sendMessage("§cYou cannot afford §f$" . number_format($price) . "§c. Balance: §f$" . number_format($this->plugin->getEconomy()->balance($buyer->getUniqueId()->toString())));
            return;
        }
        unset($this->state["listings"][$id]);
        $this->save();
        // Wiki (Stronghold): Infernal owners pay no /ah tax. The fee is
        // otherwise the flat 5% (PLUGIN DEFAULT) taken from the seller's
        // proceeds.
        $sellerFaction = $this->plugin->getDatabase()->getFactionForPlayer($sellerUuid);
        $noTax = $sellerFaction !== null && $this->plugin->getFactionStrongholds()->hasPerk((string)$sellerFaction["faction_id"], "infernal_no_ah_tax");
        $fee = \Network\Core\Gear\CosmicBuffResolver::ahFee($price, self::FEE_RATE, $noTax);
        $proceeds = $price - $fee;
        // Chunk 2: an AI faction seller is paid into its real faction
        // vault, not a player wallet — same settlement, same fee.
        if(str_starts_with($sellerUuid, "faction:")){
            if(!$this->plugin->getFactionCampaign()->adjustFactionVault(substr($sellerUuid, 8), $proceeds)){
                $this->plugin->getEconomy()->adjustWallet($buyer, $price, "Auction House sale refund #" . $id);
                $this->state["listings"][$id] = $listing;
                $this->save();
                $buyer->sendMessage("§cSale failed; you were refunded.");
                return;
            }
        }elseif(!$this->plugin->getEconomy()->credit($sellerUuid, $proceeds, "Auction House sale #" . $id)){
            // Seller credit failed (should not happen): refund the buyer.
            $this->plugin->getEconomy()->adjustWallet($buyer, $price, "Auction House sale refund #" . $id);
            $this->state["listings"][$id] = $listing;
            $this->save();
            $buyer->sendMessage("§cSale failed; you were refunded.");
            return;
        }
        $bundleIds = $listing["piece_ids"] ?? null;
        if(!is_array($bundleIds) || $bundleIds === []){
            $pieceId = $listing["piece_id"] ?? null;
            $bundleIds = is_string($pieceId) && $pieceId !== "" ? [$pieceId] : [];
        }
        foreach($bundleIds as $pieceId){
            $this->plugin->getAiLifecycle()?->transferPiece((string)$pieceId,
                "player:" . $buyer->getUniqueId()->toString(), "sold",
                $buyer->getUniqueId()->toString(), time(), "ah_sale_to_player");
        }
        $giveItems = [$item];
        if(is_array($listing["bundle_items"] ?? null)){
            $giveItems = [];
            foreach($listing["bundle_items"] as $encoded){
                $decoded = ItemCodec::decode($encoded);
                if($decoded !== null){ $giveItems[] = $decoded; }
            }
            if($giveItems === []){ $giveItems = [$item]; }
        }
        $leftovers = $buyer->getInventory()->addItem(...$giveItems);
        foreach($leftovers as $leftover){
            $buyer->getWorld()->dropItem($buyer->getPosition(), $leftover);
        }
        $buyer->sendMessage("§aYou bought §f" . $item->getName() . " x" . $item->getCount() . " §afor §f$" . number_format($price) . "§a from §f" . (string)($listing["seller_name"] ?? "unknown") . "§a.");
        // Market gossip: a real sale at a real price. A rich buyer paying
        // over the recorded price INFLATES it (+25% toward the sale
        // price) — other sellers list higher and AI production shifts
        // toward what is now valuable (see SocialGraphService).
        $graph = $this->plugin->getSocialGraph();
        if($graph !== null){
            $buyerFunds = $this->plugin->getEconomy()->balance($buyer->getUniqueId()->toString()) + $price;
            $newPrice = $graph->recordSale($item->getName(), $price, $buyerFunds, time(), "player");
            if($newPrice !== null){
                $this->plugin->getServer()->broadcastMessage("§6[MARKET] §f" . $item->getName() . " §7just sold for §f$" . number_format($price) . " §7— the market price is now §f$" . number_format($newPrice) . "§7.");
            }
            $graph->recordInteraction($buyer->getUniqueId()->toString(), $sellerUuid, "trade", time());
        }
        // AI faction sellers have no Player object to message.
        if(!str_starts_with($sellerUuid, "faction:")){
            $seller = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($sellerUuid));
            if($seller instanceof Player){
                $seller->sendMessage("§6§lAUCTION HOUSE §r§aYour §f" . $item->getName() . " §asold for §f$" . number_format($price) . " §7(fee $" . number_format($fee) . ", you received $" . number_format($proceeds) . ")§a.");
            }
        }
    }

    /**
     * AI faction buys a listing (Checkpoint 2.1 marketplace): same
     * settlement as buy() — vault debited, seller credited minus 5%
     * fee, item delivered exactly once (faction gear chest). Refuses
     * own listings and unaffordable prices; any failure refunds and
     * restores the listing, so money/items can never duplicate.
     */
    public function buyForFaction(string $factionId, int $id) : bool{
        $this->sweepExpired();
        $listing = $this->state["listings"][$id] ?? null;
        if($listing === null){ return false; }
        $price = (int)($listing["price"] ?? 0);
        $sellerUuid = (string)($listing["seller_uuid"] ?? "");
        if($price < 1 || $sellerUuid === "faction:" . $factionId){ return false; }
        $item = ItemCodec::decode($listing["item"] ?? null);
        if($item === null){ unset($this->state["listings"][$id]); $this->save(); return false; }
        $campaign = $this->plugin->getFactionCampaign();
        if(!$campaign->adjustFactionVault($factionId, -$price)){ return false; }
        unset($this->state["listings"][$id]);
        $this->save();
        $fee = \Network\Core\Gear\CosmicBuffResolver::ahFee($price, self::FEE_RATE, false);
        $proceeds = $price - $fee;
        $paid = str_starts_with($sellerUuid, "faction:")
            ? $campaign->adjustFactionVault(substr($sellerUuid, 8), $proceeds)
            : $this->plugin->getEconomy()->credit($sellerUuid, $proceeds, "Auction House sale #" . $id);
        $chest = $this->plugin->getFactionGearChest();
        $delivered = false;
        if($paid){
            $bundleIds = $listing["piece_ids"] ?? null;
            if(!is_array($bundleIds) || $bundleIds === []){
                $pieceId = $listing["piece_id"] ?? null;
                $bundleIds = is_string($pieceId) && $pieceId !== "" ? [$pieceId] : [];
            }
            $lifecycle = $this->plugin->getAiLifecycle();
            if($bundleIds !== [] && $lifecycle !== null
                && $lifecycle->piece((string)$bundleIds[0]) !== null){
                // Exact registry pieces transfer together (bundle) +
                // strategic distribution; no physical duplicate.
                $delivered = true;
                foreach($bundleIds as $pieceId){
                    $delivered = $lifecycle->transferPiece((string)$pieceId, $factionId,
                        "stored", null, time(), "ah_sale_to_faction") && $delivered;
                    $campaign->distributeRegistryPiece($factionId, (string)$pieceId, time());
                }
            }else{
                $key = \Network\Core\Gear\CosmicItemFactory::keyOf($item);
                $adopted = false;
                if($key !== null){
                    foreach(\Network\Core\Factions\CosmicProgressionService::sets() as $setId => $setName){
                        foreach(["helmet","chestplate","leggings","boots"] as $slot){
                            if($key === $setId . "_" . $slot){
                                $adopted = $campaign->adoptExternalPiece($factionId,
                                    ["kind" => "piece", "set" => $setId, "slot" => $slot],
                                    CosmicEnchantItemCodec::readItem($item),
                                    "ah", "ah_purchase_" . $id, time()) !== null;
                            }
                        }
                    }
                }
                $delivered = $adopted || ($chest !== null && $chest->deposit($factionId, $item));
            }
        }
        if(!$delivered){
            // Roll back exactly: refund vault, restore listing. If the
            // seller was already paid but delivery failed, claw back.
            if($paid){
                if(str_starts_with($sellerUuid, "faction:")){
                    $campaign->adjustFactionVault(substr($sellerUuid, 8), -$proceeds);
                }else{
                    $this->plugin->getEconomy()->credit($sellerUuid, -$proceeds, "Auction House sale reversal #" . $id);
                }
            }
            $campaign->adjustFactionVault($factionId, $price);
            $this->state["listings"][$id] = $listing;
            $this->save();
            return false;
        }
        $graph = $this->plugin->getSocialGraph();
        if($graph !== null){
            $graph->recordSale($item->getName(), $price, $campaign->factionVault($factionId) + $price, time(), "faction");
        }
        if(!str_starts_with($sellerUuid, "faction:")){
            $seller = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($sellerUuid));
            if($seller instanceof Player){
                $seller->sendMessage("§6§lAUCTION HOUSE §r§aYour §f" . $item->getName() . " §asold for §f$" . number_format($price) . " §7to an AI faction (fee $" . number_format($fee) . ", you received $" . number_format($proceeds) . ")§a.");
            }
        }
        return true;
    }

    /** Move listings past their 24h expiry into the seller's returns box. */
    public function sweepExpired() : int{
        $now = time();
        $moved = 0;
        foreach($this->state["listings"] as $id => $listing){
            if((int)($listing["expires_at"] ?? 0) <= $now){
                $sellerUuid = (string)($listing["seller_uuid"] ?? "");
                if($sellerUuid !== ""){
                    // Faction sellers cannot collect a player returns
                    // box: expired AI items return to the gear chest.
                    $returned = $this->registryReturn($listing, "ah_listing_expired_returned");
                    if(!$returned && str_starts_with($sellerUuid, "faction:")){
                        $item = ItemCodec::decode($listing["item"] ?? null);
                        $chest = $this->plugin->getFactionGearChest();
                        $returned = $item !== null && $chest !== null
                            && $chest->deposit(substr($sellerUuid, 8), $item);
                    }
                    if(!$returned){
                        $this->state["returns"][$sellerUuid][] = $listing["item"] ?? [];
                    }
                    ++$moved;
                }
                unset($this->state["listings"][$id]);
            }
        }
        if($moved > 0){
            $this->save();
        }
        return $moved;
    }

    /** Give the player everything waiting in their returns box. */
    public function collect(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $returns = $this->state["returns"][$uuid] ?? [];
        if($returns === []){
            $player->sendMessage("§7Nothing to collect — no expired listings.");
            return;
        }
        $given = 0;
        $kept = [];
        foreach($returns as $raw){
            $item = ItemCodec::decode($raw);
            if($item === null){ continue; }
            $leftovers = $player->getInventory()->addItem($item);
            if($leftovers === []){
                ++$given;
            }else{
                $kept[] = $raw;
                foreach($leftovers as $leftover){
                    $player->getWorld()->dropItem($player->getPosition(), $leftover);
                }
                ++$given;
            }
        }
        $this->state["returns"][$uuid] = $kept;
        if($kept === []){ unset($this->state["returns"][$uuid]); }
        $this->save();
        $player->sendMessage("§aCollected §f" . $given . " §aitem(s) from expired listings." . ($kept !== [] ? " §eSome items were dropped at your feet because your inventory was full." : ""));
    }

    public function returnsCount(string $uuid) : int{
        return count($this->state["returns"][$uuid] ?? []);
    }

    /** /ah browse form: click a listing to buy it. */
    /** /ah browse — an inventory GUI now: the listings are real items in a chest window, click one to buy it. */
    public function open(Player $player) : void{
        $listings = $this->listings();
        $this->sweepExpired();
        if($listings === []){
            $player->sendMessage("§6§lAUCTION HOUSE §r§7— nothing listed yet. Sell the item in your hand with §f/ah sell <price>§7.");
            return;
        }
        $entries = [];
        foreach($listings as $listing){
            $item = ItemCodec::decode($listing["item"] ?? null);
            if($item === null){
                $item = VanillaItems::PAPER()->setCustomName("§cCorrupt listing #" . (int)($listing["id"] ?? 0));
            } else {
                $item->setCustomName("§f" . $item->getName() . " x" . $item->getCount());
                $item->setLore([
                    "§7Price: §a$" . number_format((int)($listing["price"] ?? 0)),
                    "§7Seller: §f" . (string)($listing["seller_name"] ?? "?"),
                    "§7Listing #" . (int)($listing["id"] ?? 0) . " — click to buy. Expires after 24 hours.",
                ]);
            }
            $id = (int)($listing["id"] ?? 0);
            $entries[] = ["item" => $item, "action" => fn(Player $p) => $this->buy($p, $id)];
        }
        $returns = $this->returnsCount($player->getUniqueId()->toString());
        $title = "§l§6AUCTION HOUSE" . ($returns > 0 ? " — §e" . $returns . " expired item(s): /ah collect" : "");
        VirtualMenu::open($player, $title, $entries);
    }

    public function showMine(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $mine = [];
        foreach($this->listings() as $listing){
            if((string)($listing["seller_uuid"] ?? "") === $uuid){ $mine[] = $listing; }
        }
        $player->sendMessage("§6§lYOUR LISTINGS §7— §f" . count($mine) . " / " . self::MAX_LISTINGS_PER_PLAYER);
        if($mine === []){
            $player->sendMessage("§7Nothing listed. Hold an item and run §f/ah sell <price>§7.");
            return;
        }
        foreach($mine as $listing){
            $item = ItemCodec::decode($listing["item"] ?? null);
            $name = $item === null ? "corrupt item" : $item->getName() . " x" . $item->getCount();
            $left = max(0, (int)($listing["expires_at"] ?? 0) - time());
            $player->sendMessage("§7#§f" . (int)($listing["id"] ?? 0) . " §f" . $name . " §7— §a$" . number_format((int)($listing["price"] ?? 0)) . " §8(expires in " . (int)($left / 3600) . "h " . (int)(($left % 3600) / 60) . "m; cancel: /ah cancel " . (int)($listing["id"] ?? 0) . ")");
        }
    }

    // ------------------------------------------------- Black Market (/bah) ---

    /** The Black Market auction state machine (live auctions, timing). */
    public function getBlackMarket() : BlackMarketAuction{ return $this->blackMarket; }

    /**
     * Wiki (Milestones): /bah opens on day 7 (bah_1x). Before that no
     * batch starts and no bid is accepted — the gated thing is actually
     * blocked, with the unlock time in the message.
     */
    public function isBahOpen() : bool{
        return $this->plugin->getMilestones()->getBahListingMultiplier() > 0;
    }

    /** Player-facing "not open yet" message for /bah, with the unlock time. */
    public function bahLockedMessage() : string{
        return "§cThe Black Market Auction House is not open yet. " . $this->plugin->getMilestones()->unlockMessage("bah_1x");
    }

    /**
     * How many items a /bah batch lists (wiki: 1 at 7 days, 2 at 14, 3 at
     * 21 — the bah_1x/2x/3x milestones). Falls back to 1 when milestones
     * are unavailable.
     */
    public function bahItemCount() : int{
        $milestones = $this->plugin->getMilestones();
        return BlackMarketAuction::itemCountForMilestones(
            $milestones->isUnlocked("bah_2x"),
            $milestones->isUnlocked("bah_3x")
        );
    }

    /**
     * One server-generated Black Market item, ItemCodec-encoded. PLUGIN
     * DEFAULT loot table — the wiki says the BAH generates "common, rare
     * and sometimes unobtainable items" but publishes no table.
     */
    public function generateBahItem() : array{
        $roll = random_int(1, 100);
        if($roll <= 10){
            $item = CosmicEnchantItemCodec::makeVoucher("godly");
        }elseif($roll <= 30){
            $item = CosmicEnchantItemCodec::makeVoucher("heroic");
        }elseif($roll <= 45){
            $names = FactionCampaignService::bossNames();
            $item = $names === [] ? CosmicEnchantItemCodec::makeEnchantmentOrb() : FactionCampaignService::makeBossEgg($names[array_rand($names)]);
        }elseif($roll <= 65){
            $item = CosmicEnchantItemCodec::makeEnchantmentOrb();
        }elseif($roll <= 80){
            $item = CosmicEnchantItemCodec::makeWhiteScroll();
        }elseif($roll <= 90){
            $item = VanillaItems::DIAMOND()->setCount(32);
        }else{
            $item = VanillaItems::GOLDEN_APPLE()->setCount(16);
        }
        return ItemCodec::encode($item);
    }

    /**
     * Black Market tick (called on a schedule by Main): settle finished
     * auctions and start a fresh batch every 30 minutes. Winners get the
     * item (inventory, else the returns box — claim with /ah collect);
     * auctions with no bids expire with no winner.
     */
    public function tickBlackMarket(?int $now = null) : void{
        $now ??= time();
        foreach($this->blackMarket->settleDue($now) as $auction){
            $item = ItemCodec::decode($auction["item"] ?? null);
            $bidderUuid = $auction["bidder_uuid"] ?? null;
            $bidderName = $auction["bidder_name"] ?? "nobody";
            if($item === null || !is_string($bidderUuid) || $bidderUuid === ""){
                $this->plugin->getServer()->broadcastMessage("§0§lBLACK MARKET §r§7A Black Market auction ended with no bids — the item went unsold.");
                continue;
            }
            $this->state["returns"][$bidderUuid][] = $auction["item"];
            $this->save();
            // Audit fix: /bah daily challenges score here, at settle — the
            // final price is the money actually spent (bids are refunded
            // when outbid, so scoring per-bid would count refunded money).
            $this->plugin->getDailyChallenges()->record($bidderUuid, $bidderName, \Network\Core\Player\DailyChallengeRules::BAH_ITEMS_BOUGHT, 1);
            $this->plugin->getDailyChallenges()->record($bidderUuid, $bidderName, \Network\Core\Player\DailyChallengeRules::BAH_MONEY_SPENT, (int)$auction["current_bid"]);
            $this->plugin->getServer()->broadcastMessage("§0§lBLACK MARKET §r§a" . $bidderName . " §ewon the Black Market auction for §f$" . number_format((int) $auction["current_bid"]) . "§e! Claim the item with §f/ah collect§e.");
            $winner = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($bidderUuid));
            if($winner instanceof Player){
                $winner->sendMessage("§0§lBLACK MARKET §r§aYou won the auction! Your item is waiting — §f/ah collect§a.");
            }
        }
        if($this->blackMarket->isDue($now)){
            // Wiki (Milestones): no /bah batch starts before day 7.
            if(!$this->isBahOpen()){
                $this->blackMarket->setNextStartAt($now + BlackMarketAuction::INTERVAL_SECONDS);
                $this->save();
                return;
            }
            $count = $this->bahItemCount();
            $items = [];
            for($i = 0; $i < $count; ++$i){ $items[] = $this->generateBahItem(); }
            $started = $this->blackMarket->startBatch($items, $now);
            $this->save();
            if($started !== []){
                $names = [];
                foreach($started as $id){
                    $auction = $this->blackMarket->getAuction($id);
                    $item = $auction !== null ? ItemCodec::decode($auction["item"] ?? null) : null;
                    $names[] = $item === null ? "an item" : $item->getName() . " x" . $item->getCount();
                }
                $this->plugin->getServer()->broadcastMessage("§0§lBLACK MARKET §r§eNew auction" . (count($started) > 1 ? "s" : "") . ": §f" . implode("§7, §f", $names) . " §e— bidding starts at §f$100,000§e, 5 minutes only! §f/bah§e to bid.");
            }
        }
    }

    /**
     * Bid on a Black Market auction: the bid is the current bid plus the
     * wiki increment, charged immediately; the previous bidder is refunded
     * in full when outbid. False (with a message) when the auction is gone,
     * over, or unaffordable.
     */
    public function bidBlackMarket(Player $player, int $id, ?int $now = null) : bool{
        $now ??= time();
        if(!$this->isBahOpen()){
            $player->sendMessage($this->bahLockedMessage());
            return false;
        }
        $auction = $this->blackMarket->getAuction($id);
        if($auction === null){
            $player->sendMessage("§cNo Black Market auction with id " . $id . ". See §f/bah§c.");
            return false;
        }
        if($now >= (int) $auction["ends_at"]){
            $player->sendMessage("§cThat auction has ended.");
            return false;
        }
        $nextBid = BlackMarketAuction::nextBid((int) $auction["current_bid"]);
        if(!$this->plugin->getEconomy()->adjustWallet($player, -$nextBid, "Black Market bid #" . $id)){
            $player->sendMessage("§cThe next bid is §f$" . number_format($nextBid) . "§c. Balance: §f$" . number_format($this->plugin->getEconomy()->balance($player->getUniqueId()->toString())) . "§c.");
            return false;
        }
        $previousUuid = $auction["bidder_uuid"] ?? null;
        $previousBid = (int) $auction["current_bid"];
        $placed = $this->blackMarket->placeBid($id, $player->getUniqueId()->toString(), $player->getName(), $now);
        if($placed === null){
            $this->plugin->getEconomy()->adjustWallet($player, $nextBid, "Black Market bid refund #" . $id);
            $player->sendMessage("§cThat auction ended just as you bid; you were refunded.");
            return false;
        }
        if(is_string($previousUuid) && $previousUuid !== "" && $previousUuid !== $player->getUniqueId()->toString()){
            $this->plugin->getEconomy()->credit($previousUuid, $previousBid, "Black Market outbid refund #" . $id);
            $previous = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($previousUuid));
            if($previous instanceof Player){
                $previous->sendMessage("§0§lBLACK MARKET §r§eYou were outbid — §f$" . number_format($previousBid) . " §ewas refunded.");
            }
        }
        $this->save();
        $item = ItemCodec::decode($auction["item"] ?? null);
        $player->sendMessage("§0§lBLACK MARKET §r§aYou bid §f$" . number_format($placed) . " §aon §f" . ($item === null ? "the item" : $item->getName()) . "§a.");
        return true;
    }

    /** /bah browse — an inventory GUI now: each live auction is the real item, click it to place the next bid. */
    public function openBlackMarket(Player $player) : void{
        if(!$this->isBahOpen()){
            $player->sendMessage($this->bahLockedMessage());
            return;
        }
        $auctions = $this->blackMarket->auctions();
        if($auctions === []){
            $next = max(0, $this->blackMarket->getNextStartAt() - time());
            $player->sendMessage("§0§lBLACK MARKET §r§7— no auction is live right now. The next one starts in about §f" . (int) ceil($next / 60) . " minute" . ((int) ceil($next / 60) === 1 ? "" : "s") . "§7.");
            return;
        }
        $entries = [];
        foreach($auctions as $auction){
            $item = ItemCodec::decode($auction["item"] ?? null);
            $left = max(0, (int) $auction["ends_at"] - time());
            if($item === null){
                $item = VanillaItems::PAPER()->setCustomName("§cUnknown item");
            } else {
                $item->setCustomName("§f" . $item->getName() . " x" . $item->getCount());
            }
            $item->setLore([
                "§7Next bid: §a$" . number_format(BlackMarketAuction::nextBid((int) $auction["current_bid"])),
                "§7Current: §f$" . number_format((int) $auction["current_bid"]) . " §7(" . (string) ($auction["bidder_name"] ?? "no bids") . ")",
                "§7" . $left . "s left — a bid in the last 15s extends it by 15s.",
            ]);
            $id = (int) $auction["id"];
            $entries[] = ["item" => $item, "action" => fn(Player $p) => $this->bidBlackMarket($p, $id)];
        }
        VirtualMenu::open($player, "§l§0BLACK MARKET", $entries);
    }

    private function giveOrReturn(Player $player, Item $item) : void{
        $leftovers = $player->getInventory()->addItem($item);
        foreach($leftovers as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }
}
