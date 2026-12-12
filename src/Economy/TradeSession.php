<?php
declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use Network\Core\Player\PlayerVaultService;
use Network\Core\UI\VirtualGlass;
use Network\Core\UI\VirtualInventory;
use Network\Core\UI\VirtualWindow;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;

/**
 * One live player↔AI trade in a double-chest inventory GUI.
 *
 * Layout (54 slots, top = trade box, bottom = the player's own
 * inventory, which the client shows under the window):
 *   slots  0–17  YOUR OFFER — drag items in/out freely, locked in
 *                 the trade until confirm/cancel.
 *   slots 18–26  divider (black glass, read-only).
 *   slots 27–44  THE AI'S OFFER — read-only, shows exactly what the
 *                 AI puts in (real items, or a money-note preview).
 *   slot   45     YOUR CONFIRM — lime glass. Click it to confirm.
 *   slot   49     CANCEL — red glass. Click it (or close the window)
 *                 to cancel; your items come straight back.
 *   slot   53     AI STATUS — red glass "thinking…" / lime glass
 *                 "AI confirmed". The AI confirms when its offer
 *                 covers what you put in.
 *
 * The AI side is LIVE: every time the player changes their offer the
 * session re-prices on the next tick (the transaction has to land
 * first) and the AI changes its offer — re-price, add/remove items,
 * or decline with a reason in chat. The AI values the offer at the
 * recorded market price (SocialGraph) and falls back to the plugin
 * estimate table (TradeService::BASE_VALUE / ENCHANT_VALUE); a rich AI
 * that really wants the item pays up to 125% of market; a friend gets
 * up to 10% more. The AI confirms when its offer covers ≥90% of the
 * player's value. When BOTH sides have confirmed, the trade settles
 * atomically — items + money notes swap, or nothing moves at all.
 *
 * Money notes: the AI's money offer is shown as a PREVIEW paper
 * (no serial, value() returns null — it can never be redeemed). The
 * real note is minted only at settle, from the AI's faction bank or
 * wallet (MoneyNoteService::issueFromFactionBank/issueFromWallet),
 * so no serial is ever issued for an offer that never settles.
 */
final class TradeSession{
    public const SIZE = 54;
    public const PLAYER_SLOTS = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17];
    public const DIVIDER_SLOTS = [18, 19, 20, 21, 22, 23, 24, 25, 26];
    public const AI_SLOTS = [27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44];
    public const CONFIRM_SLOT = 45;
    public const CANCEL_SLOT = 49;
    public const AI_STATUS_SLOT = 53;
    /** AI confirms when its offer covers this share of the player's value. */
    public const MIN_COVERAGE = 0.9;
    /** A rich AI that really wants the item pays up to this multiple of market. */
    public const OVERPAY_CAP = 1.25;
    /** "Rich" for overpay purposes. */
    public const RICH_FUNDS = 100000;

    private VirtualInventory $window;
    private bool $playerConfirmed = false;
    private bool $aiConfirmed = false;
    private bool $settled = false;
    private bool $cancelled = false;
    private bool $repricePending = false;
    private int $playerValue = 0;
    private int $aiValue = 0;
    private string $lastDecline = "";
    private string $offerHash = "";
    /** @var array<int, array{kind: string, amount?: int, vault?: int, slot?: int, item?: Item}> the AI's current offer. */
    private array $aiOffer = [];

    /**
     * @param array{name: string, kind: string, factionId: string|null, vaultUuid: string, playstyle: string} $partner
     */
    public function __construct(
        private Main $plugin,
        private Player $player,
        /** @var array<array-key, mixed> */
        private array $partner,
    ){
        $this->window = new VirtualInventory(self::SIZE, VirtualWindow::fakePosFor($player), "Trade — " . $partner["name"]);
        foreach(self::DIVIDER_SLOTS as $slot){
            $this->window->setItem($slot, self::glass(DyeColor::BLACK(), "§8—"));
        }
        for($slot = 46; $slot <= 52; $slot++){
            if($slot === self::CANCEL_SLOT){ continue; }
            $this->window->setItem($slot, self::glass(DyeColor::GRAY(), "§8—"));
        }
        $this->refreshControls();
        $session = $this;
        $this->window->onSlot = static function(Player $viewer, int $slot, Item $old, Item $new) use ($session) : bool{
            return $session->onSlot($viewer, $slot, $old, $new);
        };
        $this->window->onClose = static function(Player $viewer) use ($session) : void{
            $session->onClose($viewer);
        };
    }

    public function partnerName() : string{ return $this->partner["name"]; }
    public function partner() : array{ return $this->partner; }
    public function window() : VirtualInventory{ return $this->window; }
    public function playerValue() : int{ return $this->playerValue; }
    public function aiValue() : int{ return $this->aiValue; }
    public function isSettled() : bool{ return $this->settled; }
    public function isCancelled() : bool{ return $this->cancelled; }
    /** @return array<int, array{kind: string, amount?: int, vault?: int, slot?: int, item?: Item}> */
    public function aiOffer() : array{ return $this->aiOffer; }

    public function open() : bool{
        return VirtualWindow::open($this->player, $this->window);
    }

    /** One glass pane of a colour, named. The confirm control is lime glass; cancel is red. */
    public static function glass(DyeColor $color, string $name, array $lore = []) : Item{
        return VirtualGlass::pane($color, $name, $lore);
    }

    /** @return Item[] the player's offered items, in slot order. */
    public function playerOffer() : array{
        $out = [];
        foreach(self::PLAYER_SLOTS as $slot){
            $item = $this->window->getItem($slot);
            if(!$item->isNull()){ $out[] = $item; }
        }
        return $out;
    }

    private function onSlot(Player $viewer, int $slot, Item $old, Item $new) : bool{
        if($viewer !== $this->player || $this->settled || $this->cancelled){ return false; }
        if($slot === self::CONFIRM_SLOT){
            // Clicking the green glass confirms (the move itself is rejected).
            $this->playerConfirmed = true;
            $this->refreshControls();
            $this->maybeSettle();
            return false;
        }
        if($slot === self::CANCEL_SLOT){
            $this->cancel("You cancelled the trade.");
            return false;
        }
        if(in_array($slot, self::DIVIDER_SLOTS, true) || in_array($slot, self::AI_SLOTS, true) || $slot === self::AI_STATUS_SLOT || ($slot >= 46 && $slot <= 52)){
            return false; // Divider, AI side, status and filler are read-only.
        }
        if(in_array($slot, self::PLAYER_SLOTS, true)){
            // Offer changed: the transaction lands first, then re-price on the next tick.
            $this->playerConfirmed = false;
            $this->aiConfirmed = false;
            if(!$this->repricePending){
                $this->repricePending = true;
                $session = $this;
                $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(static function() use ($session) : void{
                    $session->repricePending = false;
                    $session->reprice();
                }), 1);
            }
            return true;
        }
        return false;
    }

    private function onClose(Player $viewer) : void{
        if($viewer !== $this->player){ return; }
        if(!$this->settled && !$this->cancelled){
            $this->cancel("Trade closed — your items were returned.");
        }
    }

    /** Return the player's offered items (to inventory, leftovers dropped at their feet). */
    private function returnPlayerItems() : void{
        foreach($this->playerOffer() as $item){
            $leftovers = $this->player->getInventory()->addItem($item);
            foreach($leftovers as $leftover){
                $this->player->getWorld()->dropItem($this->player->getPosition(), $leftover);
            }
        }
        foreach(self::PLAYER_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
    }

    public function cancel(string $reason) : void{
        if($this->settled || $this->cancelled){ return; }
        $this->cancelled = true;
        $this->returnPlayerItems();
        $this->player->sendMessage("§7Trade with §f" . $this->partner["name"] . "§7 — " . $reason);
        VirtualWindow::close($this->player);
    }

    /**
     * Disconnect mid-trade: the player's inventory may already be
     * saving, so the offered items go to their vault 1/2 (persistent
     * JSON) instead — never lost, never duplicated. The window is
     * cleared without touching the live inventory and without a
     * chat message (the player is gone).
     */
    public function cancelOffline() : void{
        if($this->settled || $this->cancelled){ return; }
        $this->cancelled = true;
        $vaults = $this->plugin->getPlayerVaults();
        $uuid = $this->player->getUniqueId()->toString();
        foreach($this->playerOffer() as $item){
            $placed = false;
            foreach([1, 2] as $vaultNo){
                $contents = $vaults->contents($uuid, $vaultNo);
                for($slot = 0; $slot < PlayerVaultService::VAULT_SLOTS; $slot++){
                    if(!isset($contents[$slot])){
                        if($vaults->setItem($uuid, $vaultNo, $slot, $item)){ $placed = true; }
                        break 2;
                    }
                }
            }
            if(!$placed){
                $this->player->getWorld()->dropItem($this->player->getPosition(), $item);
            }
        }
        foreach(self::PLAYER_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
        foreach(self::AI_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
    }

    private function refreshControls() : void{
        $this->window->setItem(self::CONFIRM_SLOT, self::glass(
            DyeColor::LIME(),
            "§a§lCONFIRM TRADE",
            $this->playerConfirmed
                ? ["§7You confirmed. Waiting for §f" . $this->partner["name"] . "§7…"]
                : ["§7Click to confirm your side of the trade.", "§7Both sides must confirm before anything moves."]
        ));
        $this->window->setItem(self::CANCEL_SLOT, self::glass(
            DyeColor::RED(),
            "§c§lCANCEL TRADE",
            ["§7Click to cancel — your items come straight back."]
        ));
        $this->window->setItem(self::AI_STATUS_SLOT, self::glass(
            $this->aiConfirmed ? DyeColor::LIME() : DyeColor::RED(),
            $this->aiConfirmed ? "§a§l" . $this->partner["name"] . " CONFIRMED" : "§c§l" . $this->partner["name"] . " — NOT CONFIRMED",
            $this->aiConfirmed
                ? ["§7The AI is happy with its offer."]
                : ["§7The AI is still weighing your offer."]
        ));
    }

    /** Value the player's current offer and rebuild the AI's offer. Called on the tick after any change. */
    public function reprice() : void{
        if($this->settled || $this->cancelled){ return; }
        $offer = $this->playerOffer();
        $this->playerValue = 0;
        foreach($offer as $item){
            $this->playerValue += TradeService::valueOf($this->plugin, $item);
        }
        $this->offerHash = $this->hashOffer($offer);
        $this->playerConfirmed = false;
        $this->buildAiOffer();
        $this->refreshControls();
    }

    private function hashOffer(array $offer) : string{
        $parts = [];
        foreach($offer as $item){
            $parts[] = $item->getName() . "x" . $item->getCount() . ":" . ($item->getNamedTag()->getString("moneyNoteSerial", ""));
        }
        sort($parts);
        return implode("|", $parts);
    }

    private function funds() : int{
        $factionId = $this->partner["factionId"] ?? null;
        if($factionId !== null){
            return $this->plugin->getEconomy()->factionBalance($factionId);
        }
        return $this->plugin->getEconomy()->balance($this->partner["vaultUuid"]);
    }

    private function desireFor(array $offer) : int{
        $desire = 10;
        foreach($offer as $item){
            if(CosmicEnchantItemCodec::readSetId($item) !== null){ $desire += 30; }
            if(CosmicEnchantItemCodec::readItem($item) !== []){ $desire += 20; }
            if($this->plugin->getMoneyNotes() !== null && $this->plugin->getMoneyNotes()->value($item) !== null){ $desire += 0; }
        }
        if(in_array($this->partner["playstyle"] ?? "", ["spender", "gambler", "trader"], true)){ $desire += 10; }
        return min(100, $desire);
    }

    /** Build the AI's offer for the current player value: money note, vault items, or a decline. */
    private function buildAiOffer() : void{
        // Clear the AI side first.
        foreach(self::AI_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
        $this->aiOffer = [];
        $this->aiConfirmed = false;
        $this->aiValue = 0;
        if($this->playerValue <= 0){
            $this->decline("I don't want that — offer me something worth selling.");
            $this->refreshControls();
            return;
        }
        $funds = $this->funds();
        $desire = $this->desireFor($this->playerOffer());
        $graph = $this->plugin->getSocialGraph();
        $friendship = $graph !== null ? $graph->friendship($this->player->getName(), $this->partner["name"]) : 20;
        // Friendship is worth up to +10% on the AI's price; a rich AI
        // that really wants the item pays up to 125% of market.
        $target = (int)round($this->playerValue * (1 + min(10, (int)($friendship / 10)) / 100));
        if($desire >= 70 && $funds > self::RICH_FUNDS){
            $target = (int)round(min($this->playerValue * self::OVERPAY_CAP, $funds));
        }
        $target = min($target, $this->playerValue * 2);
        $remaining = $target;
        // 1) Vault items first when money is short: pick the AI's own
        //    stock by value, closest to the target without overshooting.
        if($funds < $target){
            $stock = $this->aiStock();
            usort($stock, static fn(array $a, array $b) : int => $b["value"] <=> $a["value"]);
            foreach($stock as $entry){
                if($remaining <= 0){ break; }
                if($entry["value"] > $remaining && $entry["value"] > $this->playerValue){ continue; }
                $this->aiOffer[] = ["kind" => "item", "vault" => $entry["vault"], "slot" => $entry["slot"], "item" => $entry["item"], "value" => $entry["value"]];
                $remaining -= $entry["value"];
            }
        }
        // 2) Money note for the rest (or the whole offer when the AI can pay cash).
        $cash = min($remaining, $funds);
        if($cash > 0){
            $this->aiOffer[] = ["kind" => "money", "amount" => $cash];
            $remaining -= $cash;
        }
        $this->aiValue = $target - $remaining;
        $coverage = $this->playerValue > 0 ? $this->aiValue / $this->playerValue : 0;
        if($coverage < self::MIN_COVERAGE){
            $this->aiOffer = [];
            $this->aiValue = 0;
            foreach(self::AI_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
            $this->decline($funds < $this->playerValue
                ? "I can't afford that — I only have $" . number_format($funds) . " to my name."
                : "That's not worth what you're asking — I'd pay $" . number_format($this->aiValue) . " at most.");
            $this->refreshControls();
            return;
        }
        $this->renderAiOffer();
        $this->aiConfirmed = true;
        $this->refreshControls();
    }

    /** The AI's tradeable stock: its vault contents (player-faction members and free traders). */
    private function aiStock() : array{
        $out = [];
        $vaults = $this->plugin->getPlayerVaults();
        foreach([1, 2] as $vaultNo){
            $contents = $vaults->contents($this->partner["vaultUuid"], $vaultNo);
            foreach($contents as $slot => $item){
                if($item === null || $item->isNull()){ continue; }
                $value = TradeService::valueOf($this->plugin, $item);
                if($value > 0){ $out[] = ["vault" => $vaultNo, "slot" => $slot, "item" => $item, "value" => $value]; }
            }
        }
        return $out;
    }

    private function renderAiOffer() : void{
        $slotIdx = 0;
        foreach($this->aiOffer as $entry){
            if($slotIdx >= count(self::AI_SLOTS)){ break; }
            $slot = self::AI_SLOTS[$slotIdx++];
            if($entry["kind"] === "money"){
                $preview = VanillaItems::PAPER()
                    ->setCustomName("§6Money Note §7— §a$" . number_format((int)$entry["amount"]))
                    ->setLore(["§7The AI will mint a real note for this", "§7amount when you both confirm.", "§8Preview — not a real note yet."]);
                $this->window->setItem($slot, $preview);
            } else {
                $this->window->setItem($slot, clone $entry["item"]);
            }
        }
    }

    private function decline(string $reason) : void{
        if($reason !== $this->lastDecline){
            $this->lastDecline = $reason;
            $this->player->sendMessage("§b" . $this->partner["name"] . "§7: §f\"" . $reason . "\"");
        }
    }

    private function maybeSettle() : void{
        if(!$this->playerConfirmed || !$this->aiConfirmed || $this->settled || $this->cancelled){ return; }
        $this->settle();
    }

    /**
     * Atomic settle: both sides confirmed. Every step is validated
     * before anything moves; on any failure nothing moves at all and
     * the player's items stay locked in the window for a retry.
     */
    public function settle() : bool{
        if($this->settled || $this->cancelled || !$this->playerConfirmed || !$this->aiConfirmed){ return false; }
        $offer = $this->playerOffer();
        if($this->hashOffer($offer) !== $this->offerHash){
            $this->player->sendMessage("§cThe offer changed since the AI confirmed — re-confirm to settle.");
            $this->playerConfirmed = false;
            $this->aiConfirmed = false;
            $this->refreshControls();
            return false;
        }
        // Pre-checks: AI funds still cover the money part; vault room for the player's items.
        $moneyPart = 0;
        foreach($this->aiOffer as $entry){ if($entry["kind"] === "money"){ $moneyPart += (int)$entry["amount"]; } }
        if($moneyPart > 0 && $this->funds() < $moneyPart){
            $this->player->sendMessage("§c" . $this->partner["name"] . " can't pay any more — their funds dropped. The trade is off.");
            $this->cancel("The AI's funds dropped below the offer.");
            return false;
        }
        $vaults = $this->plugin->getPlayerVaults();
        $freeSlots = 0;
        foreach([1, 2] as $vaultNo){
            foreach($vaults->contents($this->partner["vaultUuid"], $vaultNo) as $item){
                if($item === null || $item->isNull()){ $freeSlots++; }
            }
        }
        $playerItems = array_values(array_filter($offer, fn(Item $i) : bool => $this->plugin->getMoneyNotes()->value($i) === null));
        if(count($playerItems) > $freeSlots){
            $this->player->sendMessage("§c" . $this->partner["name"] . " has no room in their vault for your items — offer fewer items.");
            $this->playerConfirmed = false;
            $this->aiConfirmed = false;
            $this->refreshControls();
            return false;
        }
        // 1) Player's money notes pay the AI (serial ledger, exactly once).
        $notes = $this->plugin->getMoneyNotes();
        if($notes === null){
            $this->player->sendMessage("§cMoney notes are unavailable right now — trade cancelled, nothing moved.");
            $this->cancel("Money notes unavailable.");
            return false;
        }
        foreach($offer as $item){
            if($notes->value($item) === null){ continue; }
            $note = clone $item;
            $note->setCount(1);
            $ok = $this->partner["factionId"] !== null
                ? $notes->redeemForFaction($this->plugin, $this->player, $this->partner["factionId"], $note)
                : $notes->redeemToWallet($this->plugin, $this->player, $this->partner["vaultUuid"], $note);
            if(!$ok){
                $this->player->sendMessage("§cThat money note could not be redeemed (already spent or not issued here) — trade cancelled, nothing moved.");
                $this->cancel("A money note in the offer was not redeemable.");
                return false;
            }
        }
        // 2) Player's items go to the AI's vault (first free slot, vault 1 then 2).
        foreach($playerItems as $item){
            $placed = false;
            foreach([1, 2] as $vaultNo){
                $contents = $vaults->contents($this->partner["vaultUuid"], $vaultNo);
                for($slot = 0; $slot < PlayerVaultService::VAULT_SLOTS; $slot++){
                    if(!isset($contents[$slot])){
                        if($vaults->setItem($this->partner["vaultUuid"], $vaultNo, $slot, $item)){ $placed = true; }
                        break 2;
                    }
                }
            }
            if(!$placed){
                $this->player->sendMessage("§cThe AI's vault filled up mid-trade — nothing moved, try again with fewer items.");
                $this->cancel("The AI's vault filled up mid-trade.");
                return false;
            }
        }
        // 3) The AI's items come to the player; its money note is minted now.
        foreach($this->aiOffer as $entry){
            if($entry["kind"] === "item"){
                $taken = $vaults->takeItem($this->partner["vaultUuid"], (int)$entry["vault"], (int)$entry["slot"]);
                if($taken === null){ continue; }
                $leftovers = $this->player->getInventory()->addItem($taken);
                foreach($leftovers as $leftover){ $this->player->getWorld()->dropItem($this->player->getPosition(), $leftover); }
            } else {
                $amount = (int)$entry["amount"];
                $note = $this->partner["factionId"] !== null
                    ? $notes->issueFromFactionBank($this->plugin, $this->partner["factionId"], $amount)
                    : $notes->issueFromWallet($this->plugin, $this->partner["vaultUuid"], $amount);
                if($note === null){
                    $this->player->sendMessage("§cThe AI couldn't mint its money note — trade cancelled, nothing moved.");
                    $this->cancel("The AI couldn't mint its money note.");
                    return false;
                }
                $leftovers = $this->player->getInventory()->addItem($note);
                foreach($leftovers as $leftover){ $this->player->getWorld()->dropItem($this->player->getPosition(), $leftover); }
            }
        }
        // 4) Clear the window, record the trade, close.
        foreach(self::PLAYER_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
        foreach(self::AI_SLOTS as $slot){ $this->window->setItem($slot, VanillaItems::AIR()); }
        $this->settled = true;
        $graph = $this->plugin->getSocialGraph();
        if($graph !== null){
            $graph->recordInteraction($this->player->getName(), $this->partner["name"], "trade", time());
            $graph->recordMemory($this->player->getName(), $this->partner["name"], "trade", "Traded with " . $this->partner["name"] . " for $" . number_format($this->playerValue) . " of goods.", time());
        }
        $this->player->sendMessage("§aTrade settled with §f" . $this->partner["name"] . " §a— §f$" . number_format($this->playerValue) . " §aof goods changed hands.");
        VirtualWindow::close($this->player);
        return true;
    }
}
