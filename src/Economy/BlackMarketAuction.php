<?php
declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * Black Market Auction House auction state machine (pure logic, no
 * PocketMine dependency, no economy access — the AuctionHouseService
 * wrapper owns money movement and item encoding).
 *
 * Wiki facts (wiki.cosmicpe.me, "AH & Black AH"): "/bah is a special
 * auction house that generates common, rare and sometimes unobtainable
 * items for players to bid on. One, two or three items are generated on
 * /bah every 30 minutes, depending on the /bah milestone. Players are able
 * to bid on their preferred item by clicking on the item and placing a
 * bid. Bid increments increase as the current bid of the item increases."
 * The initial bid is $100,000 and each auction lasts 5 minutes.
 *
 * Bid increments (wiki table):
 *   current bid < $1m → +$100k | < $10m → +$500k | < $20m → +$1m |
 *   < $50m → +$2m | < $100m → +$5m | < $250m → +$10m | < $500m → +$25m |
 *   >= $500m → +$100m.
 *
 * Items are stored as ItemCodec-encoded arrays so this class never touches
 * a PocketMine Item. Time is injected (unix seconds) so the lifecycle is
 * unit-testable.
 */
final class BlackMarketAuction{

    /** Wiki: a new item is generated every 30 minutes. */
    public const INTERVAL_SECONDS = 1800;
    /** Wiki: each auction lasts 5 minutes. */
    public const DURATION_SECONDS = 300;
    /** Wiki: the initial bid is $100,000. */
    public const STARTING_BID = 100000;
    /** PLUGIN DEFAULT: a bid in the last 15 s extends the auction by 15 s (anti-snipe). */
    public const SNIPE_WINDOW_SECONDS = 15;
    public const SNIPE_EXTENSION_SECONDS = 15;
    /** PLUGIN DEFAULT: at most 3 concurrent BAH items (wiki: 1–3 by milestone). */
    public const MAX_CONCURRENT_ITEMS = 3;

    /** Wiki bid-increment table: [exclusive upper bound, increment]. */
    public const INCREMENT_TABLE = [
        [1000000, 100000],
        [10000000, 500000],
        [20000000, 1000000],
        [50000000, 2000000],
        [100000000, 5000000],
        [250000000, 10000000],
        [500000000, 25000000],
        [PHP_INT_MAX, 100000000],
    ];

    /** How many items the milestone unlocks (wiki: 1 at 7 days, 2 at 14, 3 at 21). Pure. */
    public static function itemCountForMilestones(bool $twoX, bool $threeX) : int{
        if($threeX){ return 3; }
        if($twoX){ return 2; }
        return 1;
    }

    /** Wiki bid increment for a current bid. Pure. */
    public static function bidIncrement(int $currentBid) : int{
        foreach(self::INCREMENT_TABLE as [$upper, $increment]){
            if($currentBid < $upper){ return $increment; }
        }
        return 100000000;
    }

    /** The next bid a player must place on an auction at $currentBid. Pure. */
    public static function nextBid(int $currentBid) : int{
        return $currentBid + self::bidIncrement($currentBid);
    }

    /**
     * One live auction.
     * @var array<int, array{id: int, item: array<string, mixed>, current_bid: int, bidder_uuid: string|null, bidder_name: string|null, ends_at: int, extended: bool}>
     */
    private array $auctions = [];
    private int $nextStartAt = 0;
    private int $nextId = 1;

    public function __construct(int $now){
        $this->nextStartAt = $now;
    }

    /** Unix time the next batch of items is due (0 = due now). */
    public function getNextStartAt() : int{ return $this->nextStartAt; }

    /** Move the next batch start (used to defer batches while /bah is milestone-locked). */
    public function setNextStartAt(int $when) : void{ $this->nextStartAt = $when; }

    /** Live auctions, oldest first. */
    public function auctions() : array{
        return array_values($this->auctions);
    }

    public function getAuction(int $id) : ?array{
        return $this->auctions[$id] ?? null;
    }

    /** True when a fresh batch should be generated. */
    public function isDue(int $now) : bool{
        return $now >= $this->nextStartAt;
    }

    /**
     * Start a batch of auctions (1–3 items, wiki). $items are
     * ItemCodec-encoded arrays. Returns the started auction ids.
     */
    public function startBatch(array $items, int $now) : array{
        $started = [];
        foreach(array_slice($items, 0, self::MAX_CONCURRENT_ITEMS) as $encoded){
            $id = $this->nextId++;
            $this->auctions[$id] = [
                "id" => $id,
                "item" => $encoded,
                "current_bid" => self::STARTING_BID,
                "bidder_uuid" => null,
                "bidder_name" => null,
                "ends_at" => $now + self::DURATION_SECONDS,
                "extended" => false,
            ];
            $started[] = $id;
        }
        $this->nextStartAt = $now + self::INTERVAL_SECONDS;
        return $started;
    }

    /**
     * Place a bid: the new bid is current + increment, and the bidder must
     * have been charged that amount by the caller (this class holds no
     * money). Returns the new bid, or null when the auction does not exist,
     * has ended, or $now is past its end. A bid inside the snipe window
     * extends the auction once by 15 s.
     */
    public function placeBid(int $id, string $bidderUuid, string $bidderName, int $now) : ?int{
        $auction = $this->auctions[$id] ?? null;
        if($auction === null || $now >= (int) $auction["ends_at"]){ return null; }
        $newBid = self::nextBid((int) $auction["current_bid"]);
        $this->auctions[$id]["current_bid"] = $newBid;
        $this->auctions[$id]["bidder_uuid"] = $bidderUuid;
        $this->auctions[$id]["bidder_name"] = $bidderName;
        if(!$auction["extended"] && (int) $auction["ends_at"] - $now <= self::SNIPE_WINDOW_SECONDS){
            $this->auctions[$id]["ends_at"] = (int) $auction["ends_at"] + self::SNIPE_EXTENSION_SECONDS;
            $this->auctions[$id]["extended"] = true;
        }
        return $newBid;
    }

    /**
     * Settle auctions whose time is up. Returns the settled auctions
     * (each with its winner, if any) and removes them from the live list.
     * The caller pays out: winners receive the item, outbid players were
     * already refunded when outbid.
     *
     * @return array<int, array{id: int, item: array<string, mixed>, current_bid: int, bidder_uuid: string|null, bidder_name: string|null, ends_at: int, extended: bool}>
     */
    public function settleDue(int $now) : array{
        $settled = [];
        foreach($this->auctions as $id => $auction){
            if((int) $auction["ends_at"] <= $now){
                $settled[$id] = $auction;
                unset($this->auctions[$id]);
            }
        }
        return $settled;
    }

    /** State for persistence (plain arrays only). */
    public function state() : array{
        return ["next_start_at" => $this->nextStartAt, "next_id" => $this->nextId, "auctions" => array_values($this->auctions)];
    }

    /** Restore persisted state (tolerates a missing/partial payload). */
    public function restore(array $state) : void{
        $this->nextStartAt = (int) ($state["next_start_at"] ?? 0);
        $this->nextId = max(1, (int) ($state["next_id"] ?? 1));
        $this->auctions = [];
        foreach($state["auctions"] ?? [] as $auction){
            if(!is_array($auction) || !isset($auction["id"], $auction["item"], $auction["ends_at"])){ continue; }
            $id = (int) $auction["id"];
            $this->auctions[$id] = [
                "id" => $id,
                "item" => $auction["item"],
                "current_bid" => (int) ($auction["current_bid"] ?? self::STARTING_BID),
                "bidder_uuid" => is_string($auction["bidder_uuid"] ?? null) ? $auction["bidder_uuid"] : null,
                "bidder_name" => is_string($auction["bidder_name"] ?? null) ? $auction["bidder_name"] : null,
                "ends_at" => (int) $auction["ends_at"],
                "extended" => (bool) ($auction["extended"] ?? false),
            ];
            $this->nextId = max($this->nextId, $id + 1);
        }
    }
}
