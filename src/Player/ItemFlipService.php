<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Economy\ItemCodec;
use Network\Core\Main;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * Item Flip (wiki changelog: "Item Flip is identical to a traditional
 * Coin Flip however instead of wagering money you can wager items!").
 * /itemflip <player> wagers the item in your hand against the item in
 * theirs. Mirrors CoinFlipService's challenge/accept/decline flow:
 *
 * - The challenger's item is taken into escrow the moment the challenge
 *   is issued, so it cannot be duped, dropped or spent while pending.
 * - The target accepts with an item in hand; a fair 50/50 flip decides
 *   the winner, who receives BOTH items.
 * - Decline, cancel or expiry returns the escrowed item to the challenger.
 * - No tax: the wiki publishes no Item Flip tax, and Coin Flip tax rules
 *   are money-based (10% / 7.5% Lounge / -2.5% Frozen / Vote Store) —
 *   they do not apply to items. Do not invent one.
 */
final class ItemFlipService{
    public const CHALLENGE_EXPIRY_SECONDS = 60;

    public function __construct(private Main $plugin){}

    /** @var array<string, array{target_uuid: string, target_name: string, challenger_name: string, item: array<string, mixed>, item_name: string, expires_at: int}> */
    private array $pending = [];

    /** Fair 50/50 winner roll; $roll is a 0.0-1.0 random float (injectable for tests). Pure. */
    public static function challengerWins(float $roll) : bool{
        return $roll < 0.5;
    }

    /**
     * Issue a challenge with the item in the challenger's hand. Returns
     * an error message, or null on success (item escrowed).
     */
    public function challenge(Player $challenger, Player $target) : ?string{
        $challengerUuid = $challenger->getUniqueId()->toString();
        $targetUuid = $target->getUniqueId()->toString();
        if($challengerUuid === $targetUuid){
            return "You cannot itemflip yourself.";
        }
        $item = $challenger->getInventory()->getItemInHand();
        if($item->isNull()){
            return "Hold the item you want to wager in your hand.";
        }
        if(isset($this->pending[$challengerUuid])){
            return "You already have a pending itemflip challenge. Cancel it first with /itemflip cancel.";
        }
        $this->pending[$challengerUuid] = [
            "target_uuid" => $targetUuid,
            "target_name" => $target->getName(),
            "challenger_name" => $challenger->getName(),
            "item" => ItemCodec::encode($item),
            "item_name" => $item->getName() . " x" . $item->getCount(),
            "expires_at" => time() + self::CHALLENGE_EXPIRY_SECONDS,
        ];
        $challenger->getInventory()->setItemInHand(\pocketmine\block\VanillaBlocks::AIR()->asItem());
        $target->sendMessage("§e§lITEMFLIP §r§f" . $challenger->getName() . " §echallenged you to an itemflip, wagering §f" . $this->pending[$challengerUuid]["item_name"] . "§e! Hold your wager and use §f/itemflip accept " . $challenger->getName() . " §7or §f/itemflip decline " . $challenger->getName() . " §7(60s).");
        return null;
    }

    /** Pending challenge issued by $challengerUuid, or null (expired ones return the item). */
    public function pendingFor(string $challengerUuid) : ?array{
        $challenge = $this->pending[$challengerUuid] ?? null;
        if($challenge === null){ return null; }
        if(time() > (int)$challenge["expires_at"]){
            $this->returnEscrow($challengerUuid);
            return null;
        }
        return $challenge;
    }

    /** Find a pending challenge targeting $targetUuid (from any challenger). */
    public function pendingAgainst(string $targetUuid) : ?array{
        foreach(array_keys($this->pending) as $challengerUuid){
            $challenge = $this->pendingFor($challengerUuid);
            if($challenge !== null && (string)$challenge["target_uuid"] === $targetUuid){
                return array_merge(["challenger_uuid" => $challengerUuid], $challenge);
            }
        }
        return null;
    }

    /** Cancel a pending challenge and return the escrowed item. */
    public function cancel(string $challengerUuid) : bool{
        if(!isset($this->pending[$challengerUuid])){ return false; }
        $this->returnEscrow($challengerUuid);
        return true;
    }

    private function returnEscrow(string $challengerUuid) : void{
        $challenge = $this->pending[$challengerUuid] ?? null;
        unset($this->pending[$challengerUuid]);
        if($challenge === null){ return; }
        $item = ItemCodec::decode($challenge["item"] ?? null);
        $player = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($challengerUuid));
        if($item === null || !$player instanceof Player){ return; }
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }

    /**
     * Resolve a challenge: the target accepts with their held item, a fair
     * coin is flipped and the winner takes both items. Returns an error
     * message, or null on success.
     */
    public function accept(Player $target, string $challengerName, ?float $roll = null) : ?string{
        $challenger = $this->plugin->getServer()->getPlayerExact($challengerName);
        if($challenger === null || !$challenger->isOnline()){
            return "That challenger is no longer online.";
        }
        $challengerUuid = $challenger->getUniqueId()->toString();
        $challenge = $this->pendingFor($challengerUuid);
        if($challenge === null || (string)$challenge["target_uuid"] !== $target->getUniqueId()->toString()){
            return "No pending itemflip challenge from " . $challengerName . " (it may have expired).";
        }
        $targetItem = $target->getInventory()->getItemInHand();
        if($targetItem->isNull()){
            return "Hold the item you want to wager in your hand to accept.";
        }
        $escrowed = ItemCodec::decode($challenge["item"] ?? null);
        if($escrowed === null){
            unset($this->pending[$challengerUuid]);
            return "The wagered item could not be read — the flip was cancelled.";
        }
        unset($this->pending[$challengerUuid]);
        $target->getInventory()->setItemInHand(\pocketmine\block\VanillaBlocks::AIR()->asItem());
        $challengerWon = self::challengerWins($roll ?? (mt_rand() / mt_getrandmax()));
        $winner = $challengerWon ? $challenger : $target;
        $loser = $challengerWon ? $target : $challenger;
        $this->giveOrDrop($winner, $escrowed);
        $this->giveOrDrop($winner, $targetItem);
        $message = "§e§lITEMFLIP §r§f" . $winner->getName() . " §ewon the flip and takes §f" . $challenge["item_name"] . " §eand §f" . $targetItem->getName() . " x" . $targetItem->getCount() . " §efrom §f" . $loser->getName() . "§e!";
        $winner->sendMessage($message);
        $loser->sendMessage($message);
        $this->plugin->getLogger()->info("Itemflip: " . $winner->getName() . " beat " . $loser->getName() . " for " . $challenge["item_name"] . ".");
        return null;
    }

    /** Decline a pending challenge; the challenger's item is returned. */
    public function decline(Player $target, string $challengerName) : ?string{
        $challenger = $this->plugin->getServer()->getPlayerExact($challengerName);
        if($challenger === null){
            return "No pending itemflip challenge from " . $challengerName . ".";
        }
        $challengerUuid = $challenger->getUniqueId()->toString();
        $challenge = $this->pendingFor($challengerUuid);
        if($challenge === null || (string)$challenge["target_uuid"] !== $target->getUniqueId()->toString()){
            return "No pending itemflip challenge from " . $challengerName . ".";
        }
        $this->returnEscrow($challengerUuid);
        $challenger->sendMessage("§e§lITEMFLIP §r§f" . $target->getName() . " §edeclined your itemflip. Your wager was returned.");
        return null;
    }

    private function giveOrDrop(Player $player, Item $item) : void{
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }
}
