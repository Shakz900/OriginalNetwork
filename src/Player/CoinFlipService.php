<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\player\Player;

/**
 * Minimal /coinflip (wiki: Quests & Challenges — the Coin Flip quests need
 * it, and the "Most Coinflips Won" daily challenge counts its wins).
 *
 * One player challenges another to a wagered coin flip; the challenged
 * player accepts or declines within 60 seconds. The winner is a fair
 * 50/50 roll and takes the loser's wager through EconomyService. No
 * house cut, no jackpot — the pot is exactly the two wagers.
 *
 * PLUGIN DEFAULTS: minimum wager $1,000, maximum $1,000,000, challenges
 * expire after 60 seconds.
 */
final class CoinFlipService{

    public const MIN_WAGER = 1000;
    public const MAX_WAGER = 1000000;
    public const CHALLENGE_EXPIRY_SECONDS = 60;

    /**
     * Pending challenges, keyed by challenger uuid:
     * target uuid/name, amount, expires_at (unix).
     *
     * @var array<string, array{target_uuid:string, target_name:string, challenger_name:string, amount:int, expires_at:int}>
     */
    private array $pending = [];

    public function __construct(private Main $plugin){}

    /** Wager bounds check. Pure. */
    public static function validWager(int $amount) : bool{
        return $amount >= self::MIN_WAGER && $amount <= self::MAX_WAGER;
    }

    /** Fair 50/50 winner roll; $roll is a 0.0-1.0 random float (injectable for tests). Pure. */
    public static function challengerWins(float $roll) : bool{
        return $roll < 0.5;
    }

    /**
     * Issue a challenge. Returns an error message, or null on success.
     * The challenger must be able to cover the wager.
     */
    public function challenge(Player $challenger, Player $target, int $amount) : ?string{
        $challengerUuid = $challenger->getUniqueId()->toString();
        $targetUuid = $target->getUniqueId()->toString();
        if($challengerUuid === $targetUuid){
            return "You cannot coinflip yourself.";
        }
        if(!self::validWager($amount)){
            return "Wagers must be between $" . number_format(self::MIN_WAGER) . " and $" . number_format(self::MAX_WAGER) . ".";
        }
        if($this->plugin->getEconomy()->balance($challengerUuid) < $amount){
            return "You cannot cover a $" . number_format($amount) . " wager.";
        }
        if(isset($this->pending[$challengerUuid])){
            return "You already have a pending coinflip challenge. Cancel it first with /coinflip cancel.";
        }
        $this->pending[$challengerUuid] = [
            "target_uuid" => $targetUuid,
            "target_name" => $target->getName(),
            "challenger_name" => $challenger->getName(),
            "amount" => $amount,
            "expires_at" => time() + self::CHALLENGE_EXPIRY_SECONDS,
        ];
        $target->sendMessage("§e§lCOINFLIP §r§f" . $challenger->getName() . " §echallenged you to a coinflip for §a$" . number_format($amount) . "§e! §f/coinflip accept " . $challenger->getName() . " §7or §f/coinflip decline " . $challenger->getName() . " §7(60s).");
        return null;
    }

    /** Pending challenge issued by $challengerUuid, or null (expired ones are dropped). */
    public function pendingFor(string $challengerUuid) : ?array{
        $challenge = $this->pending[$challengerUuid] ?? null;
        if($challenge === null){
            return null;
        }
        if(time() > (int)$challenge["expires_at"]){
            unset($this->pending[$challengerUuid]);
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

    public function cancel(string $challengerUuid) : bool{
        if(!isset($this->pending[$challengerUuid])){
            return false;
        }
        unset($this->pending[$challengerUuid]);
        return true;
    }

    /**
     * Resolve a challenge: the target accepts, both wagers are checked, a
     * fair coin is flipped and the winner takes the loser's wager. Returns
     * an error message, or null on success.
     */
    public function accept(Player $target, string $challengerName) : ?string{
        $challenger = $this->plugin->getServer()->getPlayerExact($challengerName);
        if($challenger === null || !$challenger->isOnline()){
            return "That challenger is no longer online.";
        }
        $challengerUuid = $challenger->getUniqueId()->toString();
        $challenge = $this->pendingFor($challengerUuid);
        if($challenge === null || (string)$challenge["target_uuid"] !== $target->getUniqueId()->toString()){
            return "No pending coinflip challenge from " . $challengerName . " (it may have expired).";
        }
        unset($this->pending[$challengerUuid]);
        $amount = (int)$challenge["amount"];
        $targetUuid = $target->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($challengerUuid) < $amount){
            return $challenger->getName() . " can no longer cover the wager.";
        }
        if($this->plugin->getEconomy()->balance($targetUuid) < $amount){
            return "You cannot cover a $" . number_format($amount) . " wager.";
        }
        $challengerWon = self::challengerWins(mt_rand() / mt_getrandmax());
        $winner = $challengerWon ? $challenger : $target;
        $loser = $challengerWon ? $target : $challenger;
        if(!$this->plugin->getEconomy()->transfer($loser, $winner, $amount)){
            return "The wager transfer failed — no money moved.";
        }
        // Coin Flip tax (wiki, chunk 2): 10% of the winner's pot, -2.5%
        // for Frozen stronghold owners, 0% for Interstellar rank. The tax
        // is taken from the winner's winnings and burned.
        $winnerUuid = $winner->getUniqueId()->toString();
        $tax = CoinFlipTaxRules::tax(
            $amount,
            $this->plugin->getRanks()->getRank($winnerUuid) === RankService::INTERSTELLAR,
            $this->plugin->getFactionStrongholds()->hasPerkForPlayer($winner, "frozen_coinflip_tax"),
        );
        if($tax > 0){
            $this->plugin->getEconomy()->adjustWallet($winner, -$tax, "Coin Flip tax");
        }
        $loserUuid = $loser->getUniqueId()->toString();
        $this->plugin->getQuests()->recordEvent($winnerUuid, QuestService::EVENT_COINFLIP_WIN, 1);
        $this->plugin->getQuests()->recordEvent($winnerUuid, QuestService::EVENT_COINFLIP_WIN_MONEY, $amount - $tax);
        $this->plugin->getQuests()->recordEvent($loserUuid, QuestService::EVENT_COINFLIP_LOSE_MONEY, $amount);
        $this->plugin->getDailyChallenges()->record($winnerUuid, $winner->getName(), DailyChallengeRules::COINFLIPS_WON, 1);
        $message = "§e§lCOINFLIP §r§f" . $winner->getName() . " §ewon the flip and takes §a$" . number_format($amount - $tax) . " §efrom §f" . $loser->getName() . "§e!" . ($tax > 0 ? " §8(Coin Flip tax §f$" . number_format($tax) . "§8.)" : "");
        $winner->sendMessage($message);
        $loser->sendMessage($message);
        $this->plugin->getLogger()->info("Coinflip: " . $winner->getName() . " beat " . $loser->getName() . " for $" . $amount . ".");
        return null;
    }

    /** Decline a pending challenge. Returns an error message, or null on success. */
    public function decline(Player $target, string $challengerName) : ?string{
        $challenger = $this->plugin->getServer()->getPlayerExact($challengerName);
        if($challenger === null){
            return "No pending coinflip challenge from " . $challengerName . ".";
        }
        $challengerUuid = $challenger->getUniqueId()->toString();
        $challenge = $this->pendingFor($challengerUuid);
        if($challenge === null || (string)$challenge["target_uuid"] !== $target->getUniqueId()->toString()){
            return "No pending coinflip challenge from " . $challengerName . " (it may have expired).";
        }
        unset($this->pending[$challengerUuid]);
        $challenger->sendMessage("§e§lCOINFLIP §r§f" . $target->getName() . " §edeclined your $" . number_format((int)$challenge["amount"]) . " coinflip.");
        return null;
    }
}
