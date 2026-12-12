<?php

declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * EscrowDeal — the pure state machine for one escrow transaction.
 *
 * No PocketMine types, no Main, no I/O: the service owns persistence and
 * live players, this class owns the rules so tests/run.php can exercise
 * every transition without a Bedrock server.
 *
 * Lifecycle:
 *   pending   — created, waiting for the counterparty to accept
 *               (public deals have no counterparty yet; anyone may accept)
 *   active    — accepted, waiting for both sides to deposit their offer
 *   ready     — both sides deposited, waiting for confirmations
 *   releasing — release in progress (crash-recovery state; the service
 *               resumes it on load, idempotently, via released flags)
 *   completed — assets released to the correct recipients
 *   cancelled — cancelled by a party before release; deposits refunded
 *   expired   — expiry passed before completion; deposits refunded
 *   disputed  — frozen by a party or staff; only staff can resolve it
 *   failed    — release could not be completed (e.g. faction no longer
 *               transferable); deposits refunded
 *
 * Offer syntax (per side, comma-separated tokens):
 *   "none"            — offer nothing (pure money transfer / gift side)
 *   "5000" / "$5000" / "5k" / "money:5000" — money
 *   "hand"            — the item held in hand at deposit time
 *   "faction"         — ownership of the offerer's faction (leader only)
 *
 * High-value protection: a deal is high-value when either side offers
 * >= the configured money threshold OR a faction. High-value deals need
 * TWO confirmations per side instead of one.
 *
 * Account selling is deliberately NOT an offer kind: account credentials
 * cannot safely be held or verified by a server plugin.
 */
final class EscrowDeal{

    public const STATUS_PENDING = "pending";
    public const STATUS_ACTIVE = "active";
    public const STATUS_READY = "ready";
    public const STATUS_RELEASING = "releasing";
    public const STATUS_COMPLETED = "completed";
    public const STATUS_CANCELLED = "cancelled";
    public const STATUS_EXPIRED = "expired";
    public const STATUS_DISPUTED = "disputed";
    public const STATUS_FAILED = "failed";

    public const KIND_MONEY = "money";
    public const KIND_ITEM = "item";
    public const KIND_FACTION = "faction";

    /** @var array<array-key, mixed> */
    private array $data;

    /** @param array<string, mixed> $data */
    public function __construct(array $data){
        $this->data = $data;
    }

    /** @return array<string, mixed> */
    public function toArray() : array{ return $this->data; }

    public function id() : int{ return (int)($this->data["id"] ?? 0); }
    public function status() : string{ return (string)($this->data["status"] ?? self::STATUS_PENDING); }
    public function isPublic() : bool{ return (bool)($this->data["public"] ?? false); }
    public function creatorUuid() : string{ return (string)($this->data["creator_uuid"] ?? ""); }
    public function creatorName() : string{ return (string)($this->data["creator_name"] ?? ""); }
    public function counterpartyUuid() : string{ return (string)($this->data["counterparty_uuid"] ?? ""); }
    public function counterpartyName() : string{ return (string)($this->data["counterparty_name"] ?? ""); }
    public function createdAt() : int{ return (int)($this->data["created_at"] ?? 0); }
    public function expiresAt() : int{ return (int)($this->data["expires_at"] ?? 0); }
    public function fee() : int{ return (int)($this->data["fee"] ?? 0); }

    public function isParty(string $uuid) : bool{
        return $uuid !== "" && ($uuid === $this->creatorUuid() || $uuid === $this->counterpartyUuid());
    }

    /** "creator" or "counterparty", or "" when the uuid is not a party. */
    public function sideOf(string $uuid) : string{
        if($uuid === $this->creatorUuid()){ return "creator"; }
        if($uuid !== "" && $uuid === $this->counterpartyUuid()){ return "counterparty"; }
        return "";
    }

    /** @return array<string, mixed> the side record ("creator" / "counterparty"). */
    public function side(string $side) : array{
        $record = $this->data[$side] ?? [];
        return is_array($record) ? $record : [];
    }

    /** @return array<int, array<string, mixed>> offer assets for a side. */
    public static function assetsOf(array $side) : array{
        $assets = $side["offer"] ?? [];
        return is_array($assets) ? array_values($assets) : [];
    }

    public static function moneyOf(array $assets) : int{
        $total = 0;
        foreach($assets as $asset){
            if(($asset["kind"] ?? "") === self::KIND_MONEY){ $total += (int)($asset["amount"] ?? 0); }
        }
        return $total;
    }

    public static function hasFaction(array $assets) : bool{
        foreach($assets as $asset){
            if(($asset["kind"] ?? "") === self::KIND_FACTION){ return true; }
        }
        return false;
    }

    public static function hasItems(array $assets) : bool{
        foreach($assets as $asset){
            if(($asset["kind"] ?? "") === self::KIND_ITEM){ return true; }
        }
        return false;
    }

    public function isHighValue(int $threshold) : bool{
        if(self::hasFaction(self::assetsOf($this->side("creator"))) || self::hasFaction(self::assetsOf($this->side("counterparty")))){
            return true;
        }
        $money = self::moneyOf(self::assetsOf($this->side("creator"))) + self::moneyOf(self::assetsOf($this->side("counterparty")));
        return $money >= $threshold;
    }

    public function requiredConfirms(int $threshold) : int{
        return $this->isHighValue($threshold) ? 2 : 1;
    }

    public function isExpired(int $now) : bool{
        return $this->expiresAt() > 0 && $now >= $this->expiresAt() && in_array($this->status(), [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_READY], true);
    }

    public function isTerminal() : bool{
        return in_array($this->status(), [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_FAILED], true);
    }

    public function isDisputed() : bool{ return $this->status() === self::STATUS_DISPUTED; }

    public function allDeposited() : bool{
        return (bool)($this->side("creator")["deposited"] ?? false)
            && (bool)($this->side("counterparty")["deposited"] ?? false);
    }

    public function allConfirmed(int $threshold) : bool{
        $need = $this->requiredConfirms($threshold);
        return (int)($this->side("creator")["confirms"] ?? 0) >= $need
            && (int)($this->side("counterparty")["confirms"] ?? 0) >= $need;
    }

    public function canAccept(string $uuid) : bool{
        if($this->status() !== self::STATUS_PENDING){ return false; }
        if($uuid === $this->creatorUuid()){ return false; }
        if($this->isPublic()){
            return $this->counterpartyUuid() === "";
        }
        return $uuid === $this->counterpartyUuid();
    }

    public function canDeposit(string $uuid) : bool{
        return $this->status() === self::STATUS_ACTIVE
            && $this->sideOf($uuid) !== ""
            && !(bool)($this->side($this->sideOf($uuid))["deposited"] ?? false);
    }

    public function canConfirm(string $uuid) : bool{
        return $this->status() === self::STATUS_READY && $this->sideOf($uuid) !== "";
    }

    public function canCancel(string $uuid, bool $isStaff) : bool{
        if($isStaff){ return in_array($this->status(), [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_READY], true); }
        return $this->isParty($uuid) && in_array($this->status(), [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_READY], true);
    }

    public function canDispute(string $uuid, bool $isStaff) : bool{
        if($isStaff){ return in_array($this->status(), [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_READY], true); }
        return $this->isParty($uuid) && in_array($this->status(), [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_READY], true);
    }

    /** @return array<string, mixed> new deal record, status pending. */
    public static function create(
        int $id,
        string $creatorUuid,
        string $creatorName,
        string $counterpartyUuid,
        string $counterpartyName,
        array $creatorOffer,
        array $counterpartyOffer,
        int $createdAt,
        int $expiresAt,
        bool $isPublic,
        int $fee
    ) : array{
        return [
            "id" => $id,
            "status" => self::STATUS_PENDING,
            "public" => $isPublic,
            "creator_uuid" => $creatorUuid,
            "creator_name" => $creatorName,
            "counterparty_uuid" => $counterpartyUuid,
            "counterparty_name" => $counterpartyName,
            "creator" => self::newSide($creatorOffer),
            "counterparty" => self::newSide($counterpartyOffer),
            "created_at" => $createdAt,
            "expires_at" => $expiresAt,
            "fee" => $fee,
            "dispute_reason" => "",
            "disputed_by" => "",
            "resolved_by" => "",
        ];
    }

    /** @param array<int, array<string, mixed>> $offer */
    private static function newSide(array $offer) : array{
        return [
            "offer" => $offer,
            "deposited" => false,
            "deposited_money" => 0,
            // Encoded items (ItemCodec arrays) actually held, per offer slot.
            "deposited_items" => [],
            // Item snapshot taken at deposit time: name + count per offer slot.
            "item_names" => [],
            "confirms" => 0,
            // Crash-recovery flags: set true as each release step lands.
            "money_released" => false,
            "items_released" => false,
            "faction_released" => false,
            "money_refunded" => false,
            "items_refunded" => false,
        ];
    }

    /**
     * Parse one side's offer string into assets, or null when invalid.
     * Accepts "none", money ("5000", "$5000", "5k", "1.5m", "money:5000"),
     * "hand", "faction". Empty string means "none".
     *
     * @return array<int, array<string, mixed>>|null
     */
    public static function parseOffer(string $raw) : ?array{
        $raw = trim($raw);
        if($raw === "" || strtolower($raw) === "none"){
            return [];
        }
        $assets = [];
        foreach(explode(",", $raw) as $token){
            $token = strtolower(trim($token));
            if($token === "" || $token === "none"){ continue; }
            if($token === "hand"){
                $assets[] = ["kind" => self::KIND_ITEM, "amount" => 0, "item_name" => "", "item_count" => 0];
                continue;
            }
            if($token === "faction" || str_starts_with($token, "faction:")){
                $assets[] = ["kind" => self::KIND_FACTION, "amount" => 0, "faction_name" => trim(substr($token, strlen("faction:")))];
                continue;
            }
            $amount = self::parseMoney($token);
            if($amount === null){
                return null;
            }
            $assets[] = ["kind" => self::KIND_MONEY, "amount" => $amount];
        }
        return $assets === [] ? [] : $assets;
    }

    /** Same k/m/b suffixes as /ah. Returns null for non-money tokens. */
    public static function parseMoney(string $raw) : ?int{
        $raw = strtolower(trim($raw));
        $raw = ltrim($raw, "$");
        if(str_starts_with($raw, "money:")){ $raw = substr($raw, strlen("money:")); }
        if($raw === ""){ return null; }
        $multiplier = 1;
        $last = substr($raw, -1);
        if($last === "k" || $last === "m" || $last === "b"){
            $multiplier = $last === "k" ? 1000 : ($last === "m" ? 1000000 : 1000000000);
            $raw = substr($raw, 0, -1);
        }
        if(!is_numeric($raw)){ return null; }
        $value = (int)round((float)$raw * $multiplier);
        return $value >= 1 && $value <= 2000000000 ? $value : null;
    }

    /** Human-readable one-line summary of one side's offer. */
    public static function describeAssets(array $assets) : string{
        if($assets === []){ return "nothing"; }
        $parts = [];
        foreach($assets as $asset){
            $kind = (string)($asset["kind"] ?? "");
            if($kind === self::KIND_MONEY){ $parts[] = "$" . number_format((int)($asset["amount"] ?? 0)); }
            elseif($kind === self::KIND_ITEM){
                $name = (string)($asset["item_name"] ?? "");
                $parts[] = $name !== "" ? $name . " x" . (int)($asset["item_count"] ?? 0) : "item in hand";
            }elseif($kind === self::KIND_FACTION){
                $name = (string)($asset["faction_name"] ?? "");
                $parts[] = $name !== "" ? "faction " . $name : "your faction";
            }
        }
        return $parts === [] ? "nothing" : implode(" + ", $parts);
    }

    // -- Reputation ---------------------------------------------------------

    /** Reputation score from a player's escrow record. */
    public static function reputationScore(array $record) : int{
        $score = (int)($record["completed"] ?? 0) * 10
            + (int)($record["volume"] ?? 0) / 100000
            - (int)($record["disputed"] ?? 0) * 5
            - (int)($record["cancelled"] ?? 0);
        return max(0, (int)$score);
    }

    public static function reputationTier(int $score) : string{
        if($score >= 150){ return "Elite Trader"; }
        if($score >= 50){ return "Reliable Trader"; }
        if($score >= 10){ return "Trusted Trader"; }
        return "Newcomer";
    }
}
