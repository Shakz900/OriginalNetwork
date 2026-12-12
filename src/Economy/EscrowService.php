<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use Network\Core\UI\CosmicStyle;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;
use Throwable;

/**
 * EscrowService — the live escrow authority for OriginalNetwork.
 *
 * One deal = two parties, each offering money / the item in hand / their
 * faction. Assets are TAKEN at deposit time and held only as persisted
 * records (money as integers, items as ItemCodec arrays, faction as an id
 * that is re-validated at release), so a crash or disconnect cannot lose
 * them: on load, "releasing" deals resume and expired deals refund.
 *
 * Money moves only through EconomyService (adjustWallet for online debit,
 * credit() for offline-safe credit) — there is no second economy.
 * Faction ownership moves only through Database::transferFactionLeadership.
 * Items move only through ItemCodec, which preserves enchantments, custom
 * names, lore, durability and NBT via Item::jsonSerialize.
 *
 * Safety rules enforced here, not just in the command:
 * - a side can deposit once, confirm only when ready, and release happens
 *   exactly once (status moves pending -> active -> ready -> releasing ->
 *   completed; every step is persisted before the next begins)
 * - expired / cancelled / disputed deals never release
 * - faction offers require the offerer to still be leader at deposit AND
 *   at release; if leadership moved, the deal fails and refunds instead
 *   of transferring a faction nobody owns
 * - full inventories never lose items: leftovers are dropped at the
 *   recipient's feet when online, or held in the escrow returns box
 *   (/escrow collect) when offline
 * - account selling is not an offer kind (see EscrowDeal)
 *
 * Config (config.yml, "escrow"): fee-rate (default 0.02, 2% of money
 * released, taken from the recipient), expiry-hours (default 24),
 * high-value-threshold (default $1,000,000), max-open-deals (default 5).
 */
final class EscrowService{

    public const MAX_MONEY_PER_SIDE = 100000000; // EconomyService wallet cap

    /**
     * Pure reputation rule (scamming audit, 2026-12-11): opening a dispute
     * marks ONLY the other party — never the disputer, never an empty uuid
     * (a public listing with no counterparty yet has nobody to mark).
     * @return array<int, string> uuids to mark "disputed" (0 or 1 entries).
     */
    public static function disputedPartyUuids(string $creatorUuid, string $counterpartyUuid, string $disputerUuid) : array{
        $other = $disputerUuid === $creatorUuid ? $counterpartyUuid : $creatorUuid;
        return $other === "" ? [] : [$other];
    }

    /**
     * Pure reputation rule (scamming audit, 2026-12-11): a cancellation marks
     * only real parties — the empty counterparty of an unaccepted public
     * listing is never recorded.
     * @return array<int, string> uuids to mark "cancelled".
     */
    public static function cancelledPartyUuids(string $creatorUuid, string $counterpartyUuid) : array{
        $uuids = [];
        if($creatorUuid !== ""){ $uuids[] = $creatorUuid; }
        if($counterpartyUuid !== "" && $counterpartyUuid !== $creatorUuid){ $uuids[] = $counterpartyUuid; }
        return $uuids;
    }

    public function __construct(
        private Main $plugin,
        private EscrowStore $store,
        private float $feeRate = 0.02,
        private int $expirySeconds = 86400,
        private int $highValueThreshold = 1000000,
        private int $maxOpenDeals = 5
    ){
        $this->recoverInterrupted();
    }

    public function store() : EscrowStore{ return $this->store; }
    public function feeRate() : float{ return $this->feeRate; }
    public function expirySeconds() : int{ return $this->expirySeconds; }
    public function highValueThreshold() : int{ return $this->highValueThreshold; }

    // -- Crash recovery ------------------------------------------------------

    /**
     * Deals left in "releasing" by a crash resume their release; deals
     * that expired while the server was down are refunded. Idempotent:
     * released/refunded flags mean a resumed release never pays twice.
     */
    public function recoverInterrupted() : void{
        foreach($this->store->deals() as $raw){
            $deal = new EscrowDeal($raw);
            if($deal->status() === EscrowDeal::STATUS_RELEASING){
                $this->plugin->getLogger()->warning("Escrow #" . $deal->id() . " was mid-release at shutdown; resuming.");
                $this->release($deal);
            }
        }
        $this->sweepExpired();
    }

    // -- Creation ------------------------------------------------------------

    /**
     * Create a deal. $target may be null for a public deal ("anyone").
     * Returns the deal id, or 0 with an error message sent to the creator.
     */
    public function create(Player $creator, ?Player $target, string $offerRaw, string $requestRaw, bool $isPublic) : int{
        $creatorUuid = $creator->getUniqueId()->toString();
        if($this->store->openDealCount($creatorUuid) >= $this->maxOpenDeals){
            $creator->sendMessage("§cYou already have " . $this->maxOpenDeals . " open escrow deals. Finish or cancel one first.");
            return 0;
        }
        if($target !== null && $target->getUniqueId()->toString() === $creatorUuid){
            $creator->sendMessage("§cYou cannot make an escrow deal with yourself.");
            return 0;
        }
        if(!$isPublic && $target === null){
            $creator->sendMessage("§cUsage: /escrow create <player|anyone> <your offer> <their offer> — or use /escrow to open the menu.");
            return 0;
        }
        $creatorOffer = EscrowDeal::parseOffer($offerRaw);
        $counterOffer = EscrowDeal::parseOffer($requestRaw);
        if($creatorOffer === null || $counterOffer === null){
            $creator->sendMessage("§cInvalid offer. Use money (5000, 5k, 1.5m), §fhand§c for the item in your hand, §ffaction§c for your faction, or §fnone§c.");
            return 0;
        }
        if($creatorOffer === [] && $counterOffer === []){
            $creator->sendMessage("§cA deal needs at least one side offering something.");
            return 0;
        }
        if(!$this->validateSideOffer($creator, $creatorOffer, true)){ return 0; }
        if($target !== null && !$this->validateSideOffer($target, $counterOffer, false)){ return 0; }
        // Faction sales only work when the buyer is already a member of the
        // faction being sold: Database::transferFactionLeadership refuses
        // to make an outsider the leader. Catch it here, not at release.
        if($target !== null && !$this->factionPartiesValid($creator->getUniqueId()->toString(), $target->getUniqueId()->toString(), $creatorOffer)
            || $target !== null && !$this->factionPartiesValid($target->getUniqueId()->toString(), $creator->getUniqueId()->toString(), $counterOffer)){
            $creator->sendMessage("§cA faction can only be sold to someone who is already a member of it. The buyer must join the faction first.");
            return 0;
        }
        if($target !== null && $this->store->openDealCount($target->getUniqueId()->toString()) >= $this->maxOpenDeals){
            $creator->sendMessage("§c" . $target->getName() . " already has " . $this->maxOpenDeals . " open escrow deals.");
            return 0;
        }
        $money = EscrowDeal::moneyOf($creatorOffer) + EscrowDeal::moneyOf($counterOffer);
        $fee = (int)floor($money * $this->feeRate);
        $now = time();
        $id = $this->store->nextId();
        $deal = EscrowDeal::create(
            $id, $creatorUuid, $creator->getName(),
            $target === null ? "" : $target->getUniqueId()->toString(),
            $target === null ? "" : $target->getName(),
            $creatorOffer, $counterOffer, $now, $now + $this->expirySeconds, $isPublic, $fee
        );
        $this->store->putDeal($deal);
        $this->store->journalAdd($creatorUuid, $creator->getName(), "create", $id,
            "Offer: " . EscrowDeal::describeAssets($creatorOffer) . " for " . EscrowDeal::describeAssets($counterOffer)
            . ($isPublic ? " (public listing)" : " with " . ($target === null ? "anyone" : $target->getName())));
        $creator->sendMessage(CosmicStyle::header("ESCROW #" . $id));
        $creator->sendMessage("§7You offer §f" . EscrowDeal::describeAssets($creatorOffer) . " §7for §f" . EscrowDeal::describeAssets($counterOffer) . "§7.");
        if($isPublic){
            $creator->sendMessage("§7Public listing — anyone can accept it with §f/escrow accept " . $id . "§7. It expires in " . CosmicStyle::timeLeft($this->expirySeconds) . ".");
        }else{
            $creator->sendMessage("§7Waiting for §f" . $target->getName() . " §7to accept with §f/escrow accept " . $id . "§7. It expires in " . CosmicStyle::timeLeft($this->expirySeconds) . ".");
            $target->sendMessage("§6§lESCROW §r§f" . $creator->getName() . " §7offers you §f" . EscrowDeal::describeAssets($creatorOffer) . " §7for §f" . EscrowDeal::describeAssets($counterOffer) . "§7. Accept with §f/escrow accept " . $id . " §7or view it with §f/escrow view " . $id . "§7.");
        }
        return $id;
    }

    /**
     * Validate one side's offer against the live game: money within the
     * wallet cap, at most one item token, faction token requires the
     * offerer to currently lead a faction (and records its id/name).
     *
     * @param array<int, array<string, mixed>> $offer passed by reference so the faction id is filled in.
     */
    private function validateSideOffer(Player $player, array &$offer, bool $isCreator) : bool{
        $money = EscrowDeal::moneyOf($offer);
        if($money > self::MAX_MONEY_PER_SIDE){
            $player->sendMessage("§cMoney in one escrow deal is capped at $" . number_format(self::MAX_MONEY_PER_SIDE) . " per side.");
            return false;
        }
        $itemTokens = 0;
        foreach($offer as &$asset){
            if(($asset["kind"] ?? "") === EscrowDeal::KIND_ITEM){ ++$itemTokens; }
            if(($asset["kind"] ?? "") === EscrowDeal::KIND_FACTION){
                $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
                if($faction === null || ($faction["role"] ?? "") !== "leader"){
                    $player->sendMessage("§cOnly a faction leader can offer their faction in escrow.");
                    return false;
                }
                $asset["faction_id"] = (string)$faction["faction_id"];
                $asset["faction_name"] = (string)$faction["name"];
            }
        }
        unset($asset);
        if($itemTokens > 1){
            $player->sendMessage("§cOffer at most one hand item per side — use /ah for multi-item sales, or make a second deal.");
            return false;
        }
        if($isCreator && $money > 0 && $this->plugin->getEconomy()->balance($player->getUniqueId()->toString()) < $money){
            $player->sendMessage("§cYou cannot afford the $" . number_format($money) . " you are offering. Balance: $" . number_format($this->plugin->getEconomy()->balance($player->getUniqueId()->toString())) . ".");
            return false;
        }
        return true;
    }

    // -- Accept / deposit / confirm ------------------------------------------

    public function accept(Player $player, int $id) : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        if(!$deal->canAccept($player->getUniqueId()->toString())){
            $player->sendMessage("§cYou cannot accept deal #" . $id . " (wrong player, already accepted, or not pending).");
            return false;
        }
        if($this->store->openDealCount($player->getUniqueId()->toString()) >= $this->maxOpenDeals){
            $player->sendMessage("§cYou already have " . $this->maxOpenDeals . " open escrow deals.");
            return false;
        }
        if(!$this->factionPartiesValid($deal->creatorUuid(), $player->getUniqueId()->toString(), EscrowDeal::assetsOf($deal->side("creator")))
            || !$this->factionPartiesValid($player->getUniqueId()->toString(), $deal->creatorUuid(), EscrowDeal::assetsOf($deal->side("counterparty")))){
            $player->sendMessage("§cYou cannot accept this deal: a faction in it can only be sold to someone who is already a member of it. Join that faction first.");
            return false;
        }
        $raw["counterparty_uuid"] = $player->getUniqueId()->toString();
        $raw["counterparty_name"] = $player->getName();
        $raw["status"] = EscrowDeal::STATUS_ACTIVE;
        $this->store->putDeal($raw);
        $this->store->journalAdd($player->getUniqueId()->toString(), $player->getName(), "accept", $id, "Deal accepted; both sides must now deposit.");
        $player->sendMessage("§aYou accepted escrow #" . $id . ". Deposit your offer with §f/escrow deposit " . $id . "§a.");
        $this->notify($deal->creatorUuid(), "§6§lESCROW §r§a" . $player->getName() . " accepted deal #" . $id . ". Deposit your offer with §f/escrow deposit " . $id . "§a.");
        return true;
    }

    /** Deposit the caller's whole offer. Atomic per side: a failed item take refunds any money already debited. */
    public function deposit(Player $player, int $id) : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        $uuid = $player->getUniqueId()->toString();
        if(!$deal->canDeposit($uuid)){
            $player->sendMessage("§cYou cannot deposit for deal #" . $id . " (not active, not your deal, or already deposited).");
            return false;
        }
        $side = $deal->sideOf($uuid);
        $assets = EscrowDeal::assetsOf($deal->side($side));
        $money = EscrowDeal::moneyOf($assets);
        $debited = 0;
        if($money > 0){
            if(!$this->plugin->getEconomy()->adjustWallet($player, -$money, "Escrow deposit #" . $id)){
                $player->sendMessage("§cDeposit failed — you need $" . number_format($money) . ". Balance: $" . number_format($this->plugin->getEconomy()->balance($uuid)) . ".");
                return false;
            }
            $debited = $money;
        }
        $encodedItems = [];
        $itemNames = [];
        foreach($assets as $asset){
            if(($asset["kind"] ?? "") === EscrowDeal::KIND_ITEM){
                $hand = $player->getInventory()->getItemInHand();
                if($hand->isNull()){
                    $this->refundMoney($uuid, $debited, $id);
                    $player->sendMessage("§cDeposit failed — hold the item you are offering in your hand.");
                    return false;
                }
                $encodedItems[] = ItemCodec::encode($hand);
                $itemNames[] = $hand->getName() . " x" . $hand->getCount();
                $player->getInventory()->setItemInHand(VanillaItems::AIR());
            }
            if(($asset["kind"] ?? "") === EscrowDeal::KIND_FACTION){
                $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
                if($faction === null || ($faction["role"] ?? "") !== "leader"
                    || (string)($faction["faction_id"] ?? "") !== (string)($asset["faction_id"] ?? "")){
                    $this->refundMoney($uuid, $debited, $id);
                    $player->sendMessage("§cDeposit failed — you are no longer the leader of the faction you offered.");
                    return false;
                }
            }
        }
        $raw[$side]["deposited"] = true;
        $raw[$side]["deposited_money"] = $money;
        $raw[$side]["deposited_items"] = $encodedItems;
        $raw[$side]["item_names"] = $itemNames;
        $after = new EscrowDeal($raw);
        if($after->allDeposited()){ $raw["status"] = EscrowDeal::STATUS_READY; }
        $this->store->putDeal($raw);
        $this->store->journalAdd($uuid, $player->getName(), "deposit", $id, "Deposited " . EscrowDeal::describeAssets($assets) . ".");
        $player->sendMessage("§aDeposited §f" . EscrowDeal::describeAssets($assets) . " §ainto escrow #" . $id . ". It is locked until the deal completes, expires or is resolved.");
        $otherUuid = $side === "creator" ? $deal->counterpartyUuid() : $deal->creatorUuid();
        if($after->allDeposited()){
            $this->notify($otherUuid, "§6§lESCROW §r§aBoth deposits are in for deal #" . $id . ". Confirm with §f/escrow confirm " . $id . "§a.");
            $player->sendMessage("§aBoth deposits are in. Confirm with §f/escrow confirm " . $id . "§a.");
        }else{
            $this->notify($otherUuid, "§6§lESCROW §r§f" . $player->getName() . " §7deposited for deal #" . $id . ". Your deposit is still needed: §f/escrow deposit " . $id . "§7.");
        }
        return true;
    }

    public function confirm(Player $player, int $id) : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        $uuid = $player->getUniqueId()->toString();
        if(!$deal->canConfirm($uuid)){
            $player->sendMessage("§cYou cannot confirm deal #" . $id . " yet — both sides must deposit first.");
            return false;
        }
        $side = $deal->sideOf($uuid);
        $need = $deal->requiredConfirms($this->highValueThreshold);
        $count = (int)($raw[$side]["confirms"] ?? 0);
        if($count >= $need){
            $player->sendMessage("§eYou have already confirmed deal #" . $id . ".");
            return false;
        }
        $raw[$side]["confirms"] = $count + 1;
        $this->store->putDeal($raw);
        $this->store->journalAdd($uuid, $player->getName(), "confirm", $id, "Confirmation " . ($count + 1) . " of " . $need . ".");
        $after = new EscrowDeal($raw);
        if($after->allConfirmed($this->highValueThreshold)){
            $player->sendMessage("§aBoth sides confirmed deal #" . $id . ". Releasing the assets…");
            $this->release($after);
            return true;
        }
        $remaining = $need - ($count + 1);
        $player->sendMessage("§aConfirmed deal #" . $id . " (" . ($count + 1) . "/" . $need . ")."
            . ($remaining > 0 ? " §eHigh-value deal: confirm once more with §f/escrow confirm " . $id . "§e." : ""));
        $otherUuid = $side === "creator" ? $deal->counterpartyUuid() : $deal->creatorUuid();
        $this->notify($otherUuid, "§6§lESCROW §r§f" . $player->getName() . " §7confirmed deal #" . $id . ". Your confirmation is still needed: §f/escrow confirm " . $id . "§7.");
        return true;
    }

    // -- Release / refund ------------------------------------------------------

    /**
     * Release both sides' assets to the other party. Idempotent via the
     * per-side released flags, so a crash mid-release resumes safely.
     */
    public function release(EscrowDeal $deal) : bool{
        $raw = $this->store->getDeal($deal->id());
        if($raw === null){ return false; }
        $deal = new EscrowDeal($raw);
        if(!in_array($deal->status(), [EscrowDeal::STATUS_READY, EscrowDeal::STATUS_RELEASING], true)){ return false; }
        if($deal->status() !== EscrowDeal::STATUS_RELEASING){
            $raw["status"] = EscrowDeal::STATUS_RELEASING;
            $this->store->putDeal($raw);
            $deal = new EscrowDeal($raw);
        }
        // Faction validation BEFORE any asset moves: if the offered faction
        // is no longer transferable (seller left/lost leadership, or the
        // buyer is no longer a member), fail the whole deal and refund.
        foreach(["creator", "counterparty"] as $side){
            $sellerUuid = $side === "creator" ? $deal->creatorUuid() : $deal->counterpartyUuid();
            $buyerUuid = $side === "creator" ? $deal->counterpartyUuid() : $deal->creatorUuid();
            if(!$this->factionPartiesValid($sellerUuid, $buyerUuid, EscrowDeal::assetsOf($deal->side($side)))){
                $this->plugin->getLogger()->warning("Escrow #" . $deal->id() . " release failed: offered faction is no longer transferable; refunding.");
                $this->refundDeal($deal, "faction no longer transferable");
                $raw = $this->store->getDeal($deal->id());
                if($raw !== null){ $raw["status"] = EscrowDeal::STATUS_FAILED; $this->store->putDeal($raw); }
                $this->store->journalAdd("system", "Escrow", "failed", $deal->id(), "Faction no longer transferable; deposits refunded.");
                return false;
            }
        }
        $okA = $this->releaseSideTo($deal, "creator", "counterparty");
        $okB = $this->releaseSideTo($deal, "counterparty", "creator");
        if(!$okA || !$okB){
            // A faction transfer failed after money/items moved: do NOT mark
            // the deal completed. Freeze it so staff can finish or unwind it.
            $raw = $this->store->getDeal($deal->id());
            if($raw !== null){
                $raw["status"] = EscrowDeal::STATUS_DISPUTED;
                $raw["dispute_reason"] = "Faction transfer failed during release; staff review required.";
                $raw["disputed_by"] = "Escrow";
                $this->store->putDeal($raw);
            }
            $this->store->journalAdd("system", "Escrow", "dispute", $deal->id(), "Faction transfer failed during release; deal frozen for staff.");
            return false;
        }
        $raw = $this->store->getDeal($deal->id());
        if($raw === null){ return false; }
        $raw["status"] = EscrowDeal::STATUS_COMPLETED;
        $this->store->putDeal($raw);
        $volume = EscrowDeal::moneyOf(EscrowDeal::assetsOf($deal->side("creator"))) + EscrowDeal::moneyOf(EscrowDeal::assetsOf($deal->side("counterparty")));
        $this->store->recordReputation($deal->creatorUuid(), $deal->creatorName(), "completed", $volume);
        $this->store->recordReputation($deal->counterpartyUuid(), $deal->counterpartyName(), "completed", $volume);
        // Unified reputation (chunk 2): the same completion feeds the one
        // connected score, so escrow history is never a separate authority.
        $unified = $this->plugin->getUnifiedReputation();
        if($unified !== null){
            $unified->recordEvent("escrow_completed", $deal->creatorUuid(), $deal->counterpartyUuid(), "escrow deal #" . $deal->id());
            $unified->recordEvent("escrow_completed", $deal->counterpartyUuid(), $deal->creatorUuid(), "escrow deal #" . $deal->id());
        }
        $this->store->journalAdd("system", "Escrow", "completed", $deal->id(), "Assets released; fee $" . number_format($deal->fee()) . ".");
        // Vouched middlemen (2026-12-11): a completed middleman deal raises
        // the middleman's trust and cap; a deal with no middleman is a no-op.
        $this->plugin->getMiddlemen()?->completeDeal($deal->id(), "completed");
        $this->notify($deal->creatorUuid(), "§6§lESCROW §r§aDeal #" . $deal->id() . " completed — you received §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("counterparty"))) . "§a.");
        $this->notify($deal->counterpartyUuid(), "§6§lESCROW §r§aDeal #" . $deal->id() . " completed — you received §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("creator"))) . "§a.");
        return true;
    }

    /**
     * Release one side's held assets to the other party, honouring the
     * released flags. Returns false only when a faction transfer fails
     * (money/items are always deliverable — inventory or returns box).
     */
    private function releaseSideTo(EscrowDeal $deal, string $fromSide, string $toSide) : bool{
        $raw = $this->store->getDeal($deal->id());
        if($raw === null){ return false; }
        $deal = new EscrowDeal($raw);
        $fromUuid = $fromSide === "creator" ? $deal->creatorUuid() : $deal->counterpartyUuid();
        $toUuid = $toSide === "creator" ? $deal->creatorUuid() : $deal->counterpartyUuid();
        $toName = $toSide === "creator" ? $deal->creatorName() : $deal->counterpartyName();
        $side = $deal->side($fromSide);
        $money = (int)($side["deposited_money"] ?? 0);
        if($money > 0 && !(bool)($side["money_released"] ?? false)){
            $fee = (int)floor($money * $this->feeRate);
            $payout = $money - $fee;
            if($this->plugin->getEconomy()->credit($toUuid, $payout, "Escrow release #" . $deal->id())){
                $raw[$fromSide]["money_released"] = true;
                $this->store->putDeal($raw);
            }else{
                $this->plugin->getLogger()->error("Escrow #" . $deal->id() . ": could not credit $" . $payout . " to " . $toName . "; will retry on next recovery pass.");
                return false;
            }
        }
        if(!(bool)($side["items_released"] ?? false)){
            $encoded = $side["deposited_items"] ?? [];
            foreach($encoded as $rawItem){
                $item = ItemCodec::decode($rawItem);
                if($item === null){
                    // Corrupt held item: do NOT delete it silently — freeze
                    // the deal for staff instead of losing the asset.
                    $this->plugin->getLogger()->error("Escrow #" . $deal->id() . ": held item could not be decoded; freezing deal for staff review.");
                    $raw = $this->store->getDeal($deal->id());
                    if($raw !== null){ $raw["status"] = EscrowDeal::STATUS_DISPUTED; $raw["dispute_reason"] = "Held item failed to decode; staff review required."; $this->store->putDeal($raw); }
                    return false;
                }
                $this->giveOrReturn($toUuid, $item);
            }
            $raw[$fromSide]["items_released"] = true;
            $this->store->putDeal($raw);
        }
        if(!(bool)($side["faction_released"] ?? false)){
            foreach(EscrowDeal::assetsOf($side) as $asset){
                if(($asset["kind"] ?? "") !== EscrowDeal::KIND_FACTION){ continue; }
                $factionId = (string)($asset["faction_id"] ?? "");
                if($factionId === ""){ continue; }
                try{
                    $transferred = $this->plugin->getDatabase()->transferFactionLeadership($factionId, $fromUuid, $toUuid);
                }catch(Throwable $exception){
                    $this->plugin->getLogger()->error("Escrow #" . $deal->id() . ": faction transfer threw: " . $exception->getMessage());
                    return false;
                }
                if($transferred){
                    $raw = $this->store->getDeal($deal->id());
                    if($raw !== null){ $raw[$fromSide]["faction_released"] = true; $this->store->putDeal($raw); }
                    $this->notify($toUuid, "§6§lESCROW §r§aYou are now the leader of faction §f" . (string)($asset["faction_name"] ?? "") . "§a (escrow #" . $deal->id() . ").");
                }else{
                    $this->plugin->getLogger()->error("Escrow #" . $deal->id() . ": faction transfer failed for " . $factionId . ".");
                    return false;
                }
            }
            $raw = $this->store->getDeal($deal->id());
            if($raw !== null && !EscrowDeal::hasFaction(EscrowDeal::assetsOf($side))){
                $raw[$fromSide]["faction_released"] = true;
                $this->store->putDeal($raw);
            }
        }
        return true;
    }

    /** Refund both sides' deposits (money + items). Faction offers need no refund — the faction never left its leader. */
    public function refundDeal(EscrowDeal $deal, string $reason) : void{
        foreach(["creator", "counterparty"] as $side){
            $raw = $this->store->getDeal($deal->id());
            if($raw === null){ return; }
            $record = new EscrowDeal($raw);
            $uuid = $side === "creator" ? $record->creatorUuid() : $record->counterpartyUuid();
            if($uuid === ""){ continue; }
            $sideData = $record->side($side);
            $money = (int)($sideData["deposited_money"] ?? 0);
            if($money > 0 && !(bool)($sideData["money_refunded"] ?? false)){
                if($this->plugin->getEconomy()->credit($uuid, $money, "Escrow refund #" . $deal->id() . " (" . $reason . ")")){
                    $raw[$side]["money_refunded"] = true;
                    $this->store->putDeal($raw);
                }
            }
            if(!(bool)($sideData["items_refunded"] ?? false)){
                foreach($sideData["deposited_items"] ?? [] as $rawItem){
                    $item = ItemCodec::decode($rawItem);
                    if($item !== null){ $this->giveOrReturn($uuid, $item); }
                }
                $raw[$side]["items_refunded"] = true;
                $this->store->putDeal($raw);
            }
        }
    }

    private function refundMoney(string $uuid, int $amount, int $dealId) : void{
        if($amount > 0){ $this->plugin->getEconomy()->credit($uuid, $amount, "Escrow deposit refund #" . $dealId); }
    }

    // -- Cancel / dispute / resolve / expiry -----------------------------------

    public function cancel(Player $player, int $id) : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        $isStaff = $player->hasPermission("originalnetwork.admin");
        if(!$deal->canCancel($player->getUniqueId()->toString(), $isStaff)){
            $player->sendMessage("§cDeal #" . $id . " cannot be cancelled (already completed, expired or disputed).");
            return false;
        }
        $this->refundDeal($deal, "cancelled");
        $raw = $this->store->getDeal($id);
        if($raw === null){ return false; }
        $raw["status"] = EscrowDeal::STATUS_CANCELLED;
        $this->store->putDeal($raw);
        $this->store->journalAdd($player->getUniqueId()->toString(), $player->getName(), "cancel", $id, "Deal cancelled; deposits refunded.");
        // Scamming-audit fix (2026-12-11): never record reputation for an
        // empty uuid (unaccepted public listing has no counterparty).
        foreach(self::cancelledPartyUuids($deal->creatorUuid(), $deal->counterpartyUuid()) as $partyUuid){
            $partyName = $partyUuid === $deal->creatorUuid() ? $deal->creatorName() : $deal->counterpartyName();
            $this->store->recordReputation($partyUuid, $partyName, "cancelled");
        }
        $unified = $this->plugin->getUnifiedReputation();
        if($unified !== null){
            foreach(self::cancelledPartyUuids($deal->creatorUuid(), $deal->counterpartyUuid()) as $partyUuid){
                $unified->recordEvent("escrow_cancelled", $partyUuid, "", "escrow deal #" . $id);
            }
        }
        $player->sendMessage("§eEscrow #" . $id . " cancelled. Deposits were refunded.");
        $other = $player->getUniqueId()->toString() === $deal->creatorUuid() ? $deal->counterpartyUuid() : $deal->creatorUuid();
        $this->notify($other, "§6§lESCROW §r§eDeal #" . $id . " was cancelled by " . $player->getName() . ". Your deposit was refunded.");
        return true;
    }

    public function dispute(Player $player, int $id, string $reason = "") : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        $isStaff = $player->hasPermission("originalnetwork.admin");
        if(!$deal->canDispute($player->getUniqueId()->toString(), $isStaff)){
            $player->sendMessage("§cDeal #" . $id . " cannot be disputed in its current state.");
            return false;
        }
        $raw["status"] = EscrowDeal::STATUS_DISPUTED;
        $raw["dispute_reason"] = $reason !== "" ? $reason : "Dispute opened by " . $player->getName();
        $raw["disputed_by"] = $player->getName();
        $this->store->putDeal($raw);
        $this->store->journalAdd($player->getUniqueId()->toString(), $player->getName(), "dispute", $id, (string)$raw["dispute_reason"]);
        // Scamming-audit fix (2026-12-11): a dispute marks the OTHER party —
        // the one being disputed against — never the player who opened it.
        // Penalising the victim for reporting would punish honest players.
        foreach(self::disputedPartyUuids($deal->creatorUuid(), $deal->counterpartyUuid(), $player->getUniqueId()->toString()) as $otherUuid){
            $otherName = $otherUuid === $deal->creatorUuid() ? $deal->creatorName() : $deal->counterpartyName();
            $this->store->recordReputation($otherUuid, $otherName, "disputed");
        }
        $unified = $this->plugin->getUnifiedReputation();
        if($unified !== null){
            foreach(self::disputedPartyUuids($deal->creatorUuid(), $deal->counterpartyUuid(), $player->getUniqueId()->toString()) as $otherUuid){
                $unified->recordEvent("escrow_disputed", $otherUuid, $player->getUniqueId()->toString(), "escrow deal #" . $id);
            }
        }
        $player->sendMessage("§cEscrow #" . $id . " is now frozen as a dispute. Staff will review it — deposits stay locked until then.");
        $other = $player->getUniqueId()->toString() === $deal->creatorUuid() ? $deal->counterpartyUuid() : $deal->creatorUuid();
        $this->notify($other, "§6§lESCROW §r§cDeal #" . $id . " was disputed by " . $player->getName() . ". It is frozen until staff resolve it.");
        return true;
    }

    /** Staff resolution: "release" completes the deal, "refund" returns all deposits. */
    public function resolve(Player $staff, int $id, string $mode) : bool{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $staff->sendMessage("§cNo escrow deal #" . $id . "."); return false; }
        $deal = new EscrowDeal($raw);
        if($deal->status() !== EscrowDeal::STATUS_DISPUTED){
            $staff->sendMessage("§cOnly disputed deals can be resolved. Deal #" . $id . " is " . $deal->status() . ".");
            return false;
        }
        $mode = strtolower($mode);
        if($mode === "release"){
            if(!$deal->allDeposited()){
                $staff->sendMessage("§cCannot release deal #" . $id . " — not all deposits are in. Use §f/escrow resolve " . $id . " refund §cinstead.");
                return false;
            }
            $raw["status"] = EscrowDeal::STATUS_READY;
            $raw["resolved_by"] = $staff->getName();
            $this->store->putDeal($raw);
            $this->store->journalAdd($staff->getUniqueId()->toString(), $staff->getName(), "resolve-release", $id, "Staff released a disputed deal.");
            $this->release(new EscrowDeal($raw));
            $staff->sendMessage("§aDispute #" . $id . " resolved: assets released.");
            return true;
        }
        if($mode === "refund"){
            $this->refundDeal($deal, "staff dispute resolution");
            $raw = $this->store->getDeal($id);
            if($raw === null){ return false; }
            $raw["status"] = EscrowDeal::STATUS_CANCELLED;
            $raw["resolved_by"] = $staff->getName();
            $this->store->putDeal($raw);
            $this->store->journalAdd($staff->getUniqueId()->toString(), $staff->getName(), "resolve-refund", $id, "Staff refunded a disputed deal.");
            $staff->sendMessage("§aDispute #" . $id . " resolved: all deposits refunded.");
            $this->notify($deal->creatorUuid(), "§6§lESCROW §r§eYour dispute on deal #" . $id . " was resolved by staff: deposits refunded.");
            $this->notify($deal->counterpartyUuid(), "§6§lESCROW §r§eYour dispute on deal #" . $id . " was resolved by staff: deposits refunded.");
            return true;
        }
        if($mode === "middleman-fault"){
            // Staff upheld a dispute against the vouched middleman: refund
            // the deposits AND record the middleman fault (trust -35, tier
            // -1, suspension at 2 faults). Without this mode a refund alone
            // would let a thieving middleman escape consequence.
            $this->refundDeal($deal, "staff dispute resolution — middleman fault upheld");
            $raw = $this->store->getDeal($id);
            if($raw === null){ return false; }
            $raw["status"] = EscrowDeal::STATUS_CANCELLED;
            $raw["resolved_by"] = $staff->getName();
            $this->store->putDeal($raw);
            $this->store->journalAdd($staff->getUniqueId()->toString(), $staff->getName(), "resolve-middleman-fault", $id, "Staff refunded a disputed deal; middleman fault upheld.");
            $this->plugin->getMiddlemen()?->completeDeal($id, "fault_upheld");
            $staff->sendMessage("§aDispute #" . $id . " resolved: all deposits refunded; middleman fault recorded.");
            $this->notify($deal->creatorUuid(), "§6§lESCROW §r§eYour dispute on deal #" . $id . " was resolved by staff: deposits refunded; middleman fault recorded.");
            $this->notify($deal->counterpartyUuid(), "§6§lESCROW §r§eYour dispute on deal #" . $id . " was resolved by staff: deposits refunded; middleman fault recorded.");
            return true;
        }
        $staff->sendMessage("§cUsage: /escrow resolve <id> <release|refund|middleman-fault>");
        return false;
    }

    /** Expire overdue deals: refund deposits, mark expired. Returns [expired, refunded]. */
    public function sweepExpired() : array{
        $now = time();
        $expired = 0;
        $refunded = 0;
        foreach($this->store->deals() as $raw){
            $deal = new EscrowDeal($raw);
            if(!$deal->isExpired($now)){ continue; }
            if($deal->allDeposited() || (bool)($deal->side("creator")["deposited"] ?? false) || (bool)($deal->side("counterparty")["deposited"] ?? false)){
                $this->refundDeal($deal, "expired");
                ++$refunded;
            }
            $current = $this->store->getDeal($deal->id());
            if($current === null){ continue; }
            $current["status"] = EscrowDeal::STATUS_EXPIRED;
            $this->store->putDeal($current);
            $this->store->journalAdd("system", "Escrow", "expired", $deal->id(), "Deal expired; deposits refunded.");
            $this->notify($deal->creatorUuid(), "§6§lESCROW §r§eDeal #" . $deal->id() . " expired. Your deposit was refunded.");
            $this->notify($deal->counterpartyUuid(), "§6§lESCROW §r§eDeal #" . $deal->id() . " expired. Your deposit was refunded.");
            ++$expired;
        }
        return [$expired, $refunded];
    }

    // -- Returns box, history, stats, listings ---------------------------------

    public function collect(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $returns = $this->store->returnsFor($uuid);
        if($returns === []){
            $player->sendMessage("§7Nothing to collect from escrow.");
            return;
        }
        $given = 0;
        $kept = [];
        foreach($returns as $rawItem){
            $item = ItemCodec::decode($rawItem);
            if($item === null){ continue; }
            $leftovers = $player->getInventory()->addItem($item);
            if($leftovers === []){
                ++$given;
            }else{
                $kept[] = $rawItem;
                foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
                ++$given;
            }
        }
        $this->store->setReturns($uuid, $kept);
        $player->sendMessage("§aCollected §f" . $given . " §aitem(s) from escrow." . ($kept !== [] ? " §eSome were dropped at your feet — your inventory was full." : ""));
    }

    public function showHistory(Player $player) : void{
        $entries = $this->store->historyFor($player->getUniqueId()->toString(), 20);
        $player->sendMessage(CosmicStyle::header("ESCROW HISTORY"));
        if($entries === []){
            $player->sendMessage("§7No escrow activity yet. Make your first deal with §f/escrow create <player> <offer> <request>§7.");
            return;
        }
        foreach($entries as $entry){
            $player->sendMessage("§8" . date("d M H:i", (int)($entry["time"] ?? 0)) . " §7#" . (int)($entry["deal_id"] ?? 0) . " §f" . (string)($entry["action"] ?? "") . " §8— §7" . (string)($entry["detail"] ?? ""));
        }
    }

    public function showStats(Player $player) : void{
        $record = $this->store->reputationFor($player->getUniqueId()->toString());
        $score = EscrowDeal::reputationScore($record);
        $totals = $this->store->stats();
        $player->sendMessage(CosmicStyle::header("ESCROW STATS"));
        $player->sendMessage("§7Your reputation: §f" . EscrowDeal::reputationTier($score) . " §8(score " . $score . ")§7.");
        $player->sendMessage("§7Your deals: §a" . (int)($record["completed"] ?? 0) . " completed §7| §e" . (int)($record["cancelled"] ?? 0) . " cancelled §7| §c" . (int)($record["disputed"] ?? 0) . " disputed §7| volume §a$" . number_format((int)($record["volume"] ?? 0)));
        $player->sendMessage("§7Server totals: §a" . (int)$totals["completed"] . " completed §7| §a$" . number_format((int)$totals["volume"]) . " volume §7| §f" . (int)$totals["open"] . " open deals");
        $player->sendMessage("§7Fee: §f" . (int)($this->feeRate * 100) . "% §7of money released. High-value deals (≥ $" . number_format($this->highValueThreshold) . " or a faction) need 2 confirmations per side.");
    }

    public function showAdmin(Player $player) : void{
        if(!$player->hasPermission("originalnetwork.admin")){
            $player->sendMessage("§cOnly staff can use the escrow admin panel.");
            return;
        }
        $totals = $this->store->stats();
        $player->sendMessage(CosmicStyle::header("ESCROW ADMIN"));
        $player->sendMessage("§7Totals: §f" . (int)$totals["total"] . " deals §7| §a" . (int)$totals["completed"] . " completed §7| §f" . (int)$totals["open"] . " open §7| volume §a$" . number_format((int)$totals["volume"]));
        $open = [];
        foreach($this->store->deals() as $raw){
            $deal = new EscrowDeal($raw);
            if(in_array($deal->status(), [EscrowDeal::STATUS_DISPUTED, EscrowDeal::STATUS_RELEASING], true)){ $open[] = $deal; }
        }
        if($open === []){
            $player->sendMessage("§7No disputed or interrupted deals right now.");
            return;
        }
        foreach($open as $deal){
            $player->sendMessage("§c#" . $deal->id() . " §7" . $deal->status() . " §8— §f" . $deal->creatorName() . " ⇄ " . $deal->counterpartyName() . " §7(inspect: /escrow inspect " . $deal->id() . ")");
        }
        $player->sendMessage("§7Recent journal: §f/escrow journal");
    }

    public function showJournal(Player $player) : void{
        if(!$player->hasPermission("originalnetwork.admin")){
            $player->sendMessage("§cOnly staff can view the escrow journal.");
            return;
        }
        $player->sendMessage(CosmicStyle::header("ESCROW JOURNAL"));
        foreach($this->store->journal(20) as $entry){
            $player->sendMessage("§8" . date("d M H:i", (int)($entry["time"] ?? 0)) . " §7#" . (int)($entry["deal_id"] ?? 0) . " §f" . (string)($entry["actor_name"] ?? "?") . " §7" . (string)($entry["action"] ?? "") . " §8— §7" . (string)($entry["detail"] ?? ""));
        }
    }

    // -- GUI ---------------------------------------------------------------------

    /** Escrow hub — an inventory GUI now: one real item per action, your deals' status in the lore. */
    public function open(Player $player) : void{
        $this->sweepExpired();
        $uuid = $player->getUniqueId()->toString();
        $mine = array_slice($this->store->dealsFor($uuid), 0, 10);
        $returns = $this->store->returnsCount($uuid);
        $entries = [];
        $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::EMERALD(), "§a§l+ New Deal", ["§7A neutral third party holds both sides' assets", "§7until the deal is done. Fee: §f" . (int)($this->feeRate * 100) . "% §7of money released.", "§7Deals expire after §f" . CosmicStyle::timeLeft($this->expirySeconds) . "§7.", "§7Offer money (§f5000§7, §f5k§7, §f1.5m§7), the item in", "§7your hand (§fhand§7), your faction (§ffaction§7), or §fnone§7.", "§cAccount selling is not supported."]), "action" => function(Player $p) : void{
            $p->sendMessage("§6§lESCROW §r§7Create a deal: §f/escrow create <player|anyone> <your offer> <their offer>§7.\n§7Example: §f/escrow create Steve hand 5000 §7— you give the item in your hand, they pay $5,000.\n§7Example: §f/escrow create anyone 10000 none §7— public listing, first acceptor gets $10,000 for nothing in return (a gift).");
        }];
        $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::BOOK(), "§f§lPublic Listings", ["§7Deals anyone can accept."]), "action" => fn(Player $p) => $this->openListings($p)];
        $myLore = ["§7" . count($this->store->dealsFor($uuid)) . " deal(s) of yours."];
        foreach($mine as $raw){
            $deal = new EscrowDeal($raw);
            $myLore[] = "§7#" . $deal->id() . " §f" . $deal->creatorName() . " ⇄ " . ($deal->counterpartyName() !== "" ? $deal->counterpartyName() : "anyone") . " §8— §e" . $deal->status();
        }
        $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::PAPER(), "§e§lMy Deals (" . count($this->store->dealsFor($uuid)) . ")", $myLore), "action" => fn(Player $p) => $this->openMyDeals($p)];
        $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::CLOCK(), "§b§lHistory & Reputation", ["§7Your escrow history and reputation."]), "action" => function(Player $p) : void{ $this->showHistory($p); $this->showStats($p); }];
        if($returns > 0){
            $entries[] = ["item" => $this->namedItem(\pocketmine\block\VanillaBlocks::CHEST()->asItem(), "§6§lCollect Returns (" . $returns . ")", ["§7Expired deals returned your assets."]), "action" => fn(Player $p) => $this->collect($p)];
        }
        if($player->hasPermission("originalnetwork.admin")){
            $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::REDSTONE_DUST(), "§c§lStaff Admin", []), "action" => fn(Player $p) => $this->showAdmin($p)];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§6ESCROW", $entries);
    }

    /** Name + lore a menu item (the item itself is the button). */
    private function namedItem(\pocketmine\item\Item $item, string $name, array $lore = []) : \pocketmine\item\Item{
        $item->setCustomName($name);
        if($lore !== []){ $item->setLore($lore); }
        return $item;
    }

    /** Public escrow listings — an inventory GUI now: one paper per deal, click it to view it. */
    public function openListings(Player $player) : void{
        $listings = $this->store->publicListings();
        if($listings === []){
            $player->sendMessage("§6§lESCROW §r§7No public listings right now. Create one with §f/escrow create anyone <offer> <request>§7.");
            return;
        }
        $entries = [];
        foreach(array_slice($listings, 0, 30) as $raw){
            $deal = new EscrowDeal($raw);
            $id = $deal->id();
            $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::PAPER(), "§f#" . $id . " " . $deal->creatorName(), ["§7Offers §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("creator"))), "§7for §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("counterparty"))), "§7Click to view, then accept if you want the other side."]), "action" => fn(Player $p) => $this->view($p, $id)];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§6ESCROW LISTINGS", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }

    /** My escrow deals — an inventory GUI now: one paper per deal, click it to view and act on it. */
    public function openMyDeals(Player $player) : void{
        $mine = $this->store->dealsFor($player->getUniqueId()->toString());
        if($mine === []){
            $player->sendMessage("§6§lESCROW §r§7You have no deals yet. Create one with §f/escrow create <player> <offer> <request>§7.");
            return;
        }
        $entries = [];
        foreach(array_slice($mine, 0, 30) as $raw){
            $deal = new EscrowDeal($raw);
            $id = $deal->id();
            $entries[] = ["item" => $this->namedItem(\pocketmine\item\VanillaItems::PAPER(), "§f#" . $id . " " . $deal->creatorName() . " ⇄ " . ($deal->counterpartyName() !== "" ? $deal->counterpartyName() : "anyone"), ["§7Status: §e" . $deal->status(), "§7Click to view and act on it."]), "action" => fn(Player $p) => $this->view($p, $id)];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§6MY ESCROW DEALS", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }

    /** Detail form: both sides, assets, deposit/confirm status, expiry, and the actions available to this player. */
    public function view(Player $player, int $id) : void{
        $raw = $this->store->getDeal($id);
        if($raw === null){ $player->sendMessage("§cNo escrow deal #" . $id . "."); return; }
        $deal = new EscrowDeal($raw);
        $uuid = $player->getUniqueId()->toString();
        $isParty = $deal->isParty($uuid);
        $isStaff = $player->hasPermission("originalnetwork.admin");
        if(!$isParty && !$isStaff && !$deal->isPublic()){
            $player->sendMessage("§cThat deal is private.");
            return;
        }
        $need = $deal->requiredConfirms($this->highValueThreshold);
        $content = "§7Status: §f" . $deal->status() . ($deal->isHighValue($this->highValueThreshold) ? " §c(HIGH-VALUE — 2 confirmations per side)" : "")
            . "\n§7Expires: §f" . CosmicStyle::timeLeft(max(0, $deal->expiresAt() - time())) . " §8(" . date("d M H:i", $deal->expiresAt()) . ")"
            . "\n§7Fee on money released: §f$" . number_format($deal->fee())
            . "\n\n§6" . $deal->creatorName() . " §7offers §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("creator")))
            . "\n§7Deposited: " . ((bool)($deal->side("creator")["deposited"] ?? false) ? "§aYES" : "§cNO")
            . " §8| §7Confirmed: §f" . (int)($deal->side("creator")["confirms"] ?? 0) . "/" . $need
            . "\n\n§6" . ($deal->counterpartyName() !== "" ? $deal->counterpartyName() : "Anyone") . " §7offers §f" . EscrowDeal::describeAssets(EscrowDeal::assetsOf($deal->side("counterparty")))
            . "\n§7Deposited: " . ((bool)($deal->side("counterparty")["deposited"] ?? false) ? "§aYES" : "§cNO")
            . " §8| §7Confirmed: §f" . (int)($deal->side("counterparty")["confirms"] ?? 0) . "/" . $need;
        if($deal->isDisputed()){
            $content .= "\n\n§cDISPUTED by " . (string)($raw["disputed_by"] ?? "?") . ": " . (string)($raw["dispute_reason"] ?? "");
        }
        $buttons = [];
        $actions = [];
        if($deal->canAccept($uuid)){ $buttons[] = "§aAccept Deal"; $actions[] = "accept"; }
        if($deal->canDeposit($uuid)){ $buttons[] = "§aDeposit My Offer"; $actions[] = "deposit"; }
        if($deal->canConfirm($uuid)){ $buttons[] = "§aConfirm (" . ((int)($deal->side($deal->sideOf($uuid))["confirms"] ?? 0) + 1) . "/" . $need . ")"; $actions[] = "confirm"; }
        if($deal->canCancel($uuid, $isStaff)){ $buttons[] = "§eCancel Deal"; $actions[] = "cancel"; }
        if($deal->canDispute($uuid, $isStaff)){ $buttons[] = "§cOpen Dispute"; $actions[] = "dispute"; }
        // The detail is text (status, deposits, confirms) — it prints
        // to chat, because a chest window has no text area. The ACTIONS
        // are the inventory GUI: one real item per action.
        $player->sendMessage(CosmicStyle::header("ESCROW #" . $id) . "\n" . $content);
        if($buttons === []){
            $player->sendMessage("§7No actions available to you for this deal right now.");
            return;
        }
        $icons = ["accept" => \pocketmine\item\VanillaItems::EMERALD(), "deposit" => \pocketmine\item\VanillaItems::GOLD_INGOT(), "confirm" => \pocketmine\item\VanillaItems::CLOCK(), "cancel" => \pocketmine\item\VanillaItems::REDSTONE_DUST(), "dispute" => \pocketmine\item\VanillaItems::PAPER()];
        $entries = [];
        foreach($buttons as $i => $label){
            $key = $actions[$i];
            $entries[] = ["item" => $this->namedItem($icons[$key] ?? \pocketmine\item\VanillaItems::PAPER(), $label, []), "action" => function(Player $p) use ($key, $id) : void{
                if($key === "accept"){ $this->accept($p, $id); }
                elseif($key === "deposit"){ $this->deposit($p, $id); }
                elseif($key === "confirm"){ $this->confirm($p, $id); }
                elseif($key === "cancel"){ $this->cancel($p, $id); }
                elseif($key === "dispute"){ $this->dispute($p, $id, "Disputed from the escrow menu."); }
            }];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§6ESCROW #" . $id, $entries, fn(Player $p) => $this->open($p), "§7Back");
    }

    /**
     * Faction-offer validity: true when the offer contains no faction, or
     * when the seller still leads the offered faction AND the buyer is
     * already a member of it (Database::transferFactionLeadership only
     * promotes existing members, so an outsider can never receive it).
     *
     * @param array<int, array<string, mixed>> $sellerOffer
     */
    private function factionPartiesValid(string $sellerUuid, string $buyerUuid, array $sellerOffer) : bool{
        foreach($sellerOffer as $asset){
            if(($asset["kind"] ?? "") !== EscrowDeal::KIND_FACTION){ continue; }
            $factionId = (string)($asset["faction_id"] ?? "");
            if($factionId === ""){ return false; }
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($sellerUuid);
            if($faction === null || ($faction["role"] ?? "") !== "leader"
                || (string)($faction["faction_id"] ?? "") !== $factionId){
                return false;
            }
            $isMember = false;
            foreach($this->plugin->getDatabase()->getFactionMembers($factionId) as $member){
                if((string)($member["uuid"] ?? "") === $buyerUuid){ $isMember = true; break; }
            }
            if(!$isMember){ return false; }
        }
        return true;
    }

    // -- Helpers -----------------------------------------------------------------

    /** Give an item to an online player (leftovers dropped at their feet) or hold it in their returns box when offline. */
    private function giveOrReturn(string $uuid, Item $item) : void{
        $player = $this->playerByUuid($uuid);
        if($player === null){
            $this->store->addReturn($uuid, ItemCodec::encode($item));
            return;
        }
        $leftovers = $player->getInventory()->addItem($item);
        foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
    }

    private function playerByUuid(string $uuid) : ?Player{
        if($uuid === ""){ return null; }
        try{
            $player = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($uuid));
        }catch(Throwable){
            return null;
        }
        return $player instanceof Player && $player->isConnected() ? $player : null;
    }

    private function notify(string $uuid, string $message) : void{
        $player = $this->playerByUuid($uuid);
        if($player !== null){ $player->sendMessage($message); }
    }
}
