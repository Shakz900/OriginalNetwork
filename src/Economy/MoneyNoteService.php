<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use RuntimeException;

/**
 * Money notes (2026-12-11 pacing/trading steer): a player's balance as
 * a real, tradeable item. Withdraw with /moneynote <amount>, deposit
 * by right-clicking the note (or /moneynote deposit). An AI checks a
 * note the same way it checks a wallet payment, and a note can be put
 * into an escrow/trade as payment.
 *
 * Anti-dupe design, inspired by the BankNote plugin's NBT validation
 * + anti-duplication (GabBiswajit, Poggit — IDEA ONLY, no code copied;
 * see docs/ATTRIBUTION-2026-12-11.md): every note carries a unique
 * serial in NBT. The server keeps a ledger of issued serials; a note
 * redeems exactly once — a copied note carries the same serial, and
 * the second redemption is refused with the serial recorded. Notes
 * are paper, so they cannot be placed, smelted or crafted into
 * anything; the redeem path is the only way money leaves a note.
 */
final class MoneyNoteService{
    private string $path;
    /** @var array{version: int, issued: array<string, array<string, mixed>>, spent: array<string, int>} */
    private array $state = ["version" => 1, "issued" => [], "spent" => []];

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["issued"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist money notes."); }
    }

    /** A money-note item for $amount with a fresh unique serial. */
    public function noteItem(int $amount, ?string $serial = null) : Item{
        $serial ??= dechex(time()) . bin2hex(random_bytes(4));
        $item = VanillaItems::PAPER()
            ->setCustomName("§6Money Note §7— §a$" . number_format($amount))
            ->setLore(["§7Right-click to deposit §a$" . number_format($amount) . " §7into your wallet.", "§8Serial: " . $serial]);
        $tag = $item->getNamedTag();
        $tag->setString("moneyNoteSerial", $serial);
        $tag->setInt("moneyNoteAmount", $amount);
        return $item;
    }

    /**
     * Value of a money note, or null when the item is not a note.
     * EXPLOIT FIX (2.4): the issued ledger is authoritative — a cloned
     * note with tampered NBT amount redeems only the issued amount.
     */
    public function value(Item $item) : ?int{
        if($item->isNull()){ return null; }
        $serial = $item->getNamedTag()->getString("moneyNoteSerial", "");
        $amount = $item->getNamedTag()->getInt("moneyNoteAmount", 0);
        if($serial === "" || $amount < 1){ return null; }
        $issued = $this->state["issued"][$serial] ?? null;
        if(is_array($issued)){ return (int)($issued["amount"] ?? 0) >= 1 ? (int)$issued["amount"] : null; }
        return $amount;
    }
    /** True when item NBT amount disagrees with the issued ledger. */
    public function isTampered(Item $item) : bool{
        $serial = $this->serialOf($item);
        if($serial === null || !isset($this->state["issued"][$serial])){ return false; }
        return $item->getNamedTag()->getInt("moneyNoteAmount", 0) !== (int)$this->state["issued"][$serial]["amount"];
    }

    public function serialOf(Item $item) : ?string{
        $serial = $item->getNamedTag()->getString("moneyNoteSerial", "");
        return $serial === "" ? null : $serial;
    }

    /** True when this serial was issued by us and has not been redeemed yet. */
    public function isRedeemable(Item $item) : bool{
        $serial = $this->serialOf($item);
        if($serial === null || $this->value($item) === null){ return false; }
        return isset($this->state["issued"][$serial]) && !isset($this->state["spent"][$serial]);
    }

    /** Withdraw $amount from the wallet into a note. The wallet is debited first; the note is the receipt. */
    public function withdraw(Main $plugin, Player $player, int $amount) : bool{
        if($amount < 1){
            $player->sendMessage("§cUsage: /moneynote <amount> — whole dollars, 1 or more.");
            return false;
        }
        if(!$plugin->getEconomy()->adjustWallet($player, -$amount, "Money note withdrawal")){
            $player->sendMessage("§cYou cannot afford §f$" . number_format($amount) . "§c. Balance: §f$" . number_format($plugin->getEconomy()->balance($player->getUniqueId()->toString())));
            return false;
        }
        $serial = dechex(time()) . bin2hex(random_bytes(4));
        $this->state["issued"][$serial] = ["amount" => $amount, "issuer" => $player->getName(), "at" => time()];
        $this->save();
        $note = $this->noteItem($amount, $serial);
        $leftovers = $player->getInventory()->addItem($note);
        foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $player->sendMessage("§aWithdrew §f$" . number_format($amount) . " §ainto a money note (serial §f" . $serial . "§a). Trade it, or right-click it to deposit it back.");
        return true;
    }

    /** Deposit the held note into the wallet. Consumes the note exactly once (serial ledger). */
    public function deposit(Main $plugin, Player $player) : bool{
        $held = $player->getInventory()->getItemInHand();
        $amount = $this->value($held);
        $serial = $this->serialOf($held);
        if($amount === null || $serial === null){
            $player->sendMessage("§cHold a money note in your hand to deposit it.");
            return false;
        }
        if(isset($this->state["spent"][$serial])){
            $player->sendMessage("§cThat money note was already redeemed — it is a copy, and it is worth nothing.");
            $plugin->getHistory()->record("money_note_copy", $player->getName(), "", "", "Tried to redeem an already-spent money note (serial " . $serial . ")", 3);
            return false;
        }
        if(!isset($this->state["issued"][$serial])){
            $player->sendMessage("§cThat note was not issued by this server — it cannot be redeemed.");
            return false;
        }
        $held->setCount(1);
        $player->getInventory()->removeItem($held);
        $this->state["spent"][$serial] = time();
        $this->save();
        $plugin->getEconomy()->credit($player->getUniqueId()->toString(), $amount, "Money note deposit (serial " . $serial . ")");
        $player->sendMessage("§aDeposited §f$" . number_format($amount) . " §afrom your money note.");
        return true;
    }

    /**
     * Redeem a note as payment TO a faction (AI trade settlement): the
     * note is consumed exactly once (same serial ledger) and the
     * faction bank is credited. The payer must be holding the note.
     */
    public function redeemForFaction(Main $plugin, Player $payer, string $factionId, Item $note) : bool{
        $amount = $this->value($note);
        $serial = $this->serialOf($note);
        if($amount === null || $serial === null){ return false; }
        if(isset($this->state["spent"][$serial]) || !isset($this->state["issued"][$serial])){ return false; }
        $note->setCount(1);
        $payer->getInventory()->removeItem($note);
        $this->state["spent"][$serial] = time();
        $this->save();
        $plugin->getEconomy()->creditFactionBank($factionId, $amount, "Money note payment (serial " . $serial . ")");
        return true;
    }

    /** Same as redeemForFaction, but the note pays a PLAYER wallet (a free-trader AI's wallet). */
    public function redeemToWallet(Main $plugin, Player $payer, string $walletUuid, Item $note) : bool{
        $amount = $this->value($note);
        $serial = $this->serialOf($note);
        if($amount === null || $serial === null){ return false; }
        if(isset($this->state["spent"][$serial]) || !isset($this->state["issued"][$serial])){ return false; }
        $note->setCount(1);
        $payer->getInventory()->removeItem($note);
        $this->state["spent"][$serial] = time();
        $this->save();
        $plugin->getEconomy()->credit($walletUuid, $amount, "Money note payment (serial " . $serial . ")");
        return true;
    }

    /**
     * Mint a real note paid from a FACTION bank (the AI's side of a
     * trade): the bank is debited first, then the serial is recorded
     * as issued — the note is a receipt for money that already moved.
     * Returns null when the bank cannot cover $amount.
     */
    public function issueFromFactionBank(Main $plugin, string $factionId, int $amount) : ?Item{
        if($amount < 1){ return null; }
        if(!$plugin->getEconomy()->debitFactionBankById($factionId, $amount, "Money note issued for a trade")){ return null; }
        $serial = dechex(time()) . bin2hex(random_bytes(4));
        $this->state["issued"][$serial] = ["amount" => $amount, "issuer" => "faction:" . $factionId, "at" => time()];
        $this->save();
        return $this->noteItem($amount, $serial);
    }

    /** Same as issueFromFactionBank, but paid from a PLAYER wallet (a free-trader AI's wallet). */
    public function issueFromWallet(Main $plugin, string $walletUuid, int $amount) : ?Item{
        if($amount < 1){ return null; }
        if(!$plugin->getEconomy()->debit($walletUuid, $amount, "Money note issued for a trade")){ return null; }
        $serial = dechex(time()) . bin2hex(random_bytes(4));
        $this->state["issued"][$serial] = ["amount" => $amount, "issuer" => "wallet:" . $walletUuid, "at" => time()];
        $this->save();
        return $this->noteItem($amount, $serial);
    }

    /** Issued serials, for tests / audits. */
    public function issuedCount() : int{ return count($this->state["issued"]); }
    public function spentCount() : int{ return count($this->state["spent"]); }
}
