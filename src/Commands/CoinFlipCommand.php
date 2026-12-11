<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\CoinFlipService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /coinflip — wagered coin flips (wiki: Quests & Challenges — the Coin Flip
 * quests and the "Most Coinflips Won" daily challenge need it).
 *
 * - /coinflip <player> <amount> — challenge a player ($1,000–$1,000,000).
 * - /coinflip accept <player> — accept their challenge (fair 50/50 flip).
 * - /coinflip decline <player> — decline.
 * - /coinflip cancel — withdraw your pending challenge.
 */
final class CoinFlipCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("coinflip", "Wagered coin flips — winner takes the loser's wager", "/coinflip <player> <amount> | accept <player> | decline <player> | cancel");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $service = $this->plugin->getCoinFlips();
        $sub = strtolower($args[0] ?? "");
        if($sub === "accept"){
            $error = $service->accept($sender, (string)($args[1] ?? ""));
            $sender->sendMessage($error === null ? "§e§lCOINFLIP §r§fFlip resolved — see the result above." : "§c" . $error);
            return true;
        }
        if($sub === "decline"){
            $error = $service->decline($sender, (string)($args[1] ?? ""));
            $sender->sendMessage($error === null ? "§e§lCOINFLIP §r§fChallenge declined." : "§c" . $error);
            return true;
        }
        if($sub === "cancel"){
            if($service->cancel($sender->getUniqueId()->toString())){
                $sender->sendMessage("§e§lCOINFLIP §r§fYour pending challenge was cancelled.");
            }else{
                $sender->sendMessage("§cYou have no pending coinflip challenge.");
            }
            return true;
        }
        if($sub === "" || $args[1] ?? null === null){
            $sender->sendMessage("§e§lCOINFLIP §r§7Challenge a player to a wagered flip: §f/coinflip <player> <amount> §7($" . number_format(CoinFlipService::MIN_WAGER) . "–$" . number_format(CoinFlipService::MAX_WAGER) . ", 50/50, winner takes the loser's wager).");
            return true;
        }
        $target = $this->plugin->getServer()->getPlayerExact($args[0]);
        if($target === null || !$target->isOnline()){
            $sender->sendMessage("§cThat player is not online.");
            return true;
        }
        if(!ctype_digit((string)$args[1])){
            $sender->sendMessage("§cUsage: /coinflip <player> <amount>.");
            return true;
        }
        $error = $service->challenge($sender, $target, (int)$args[1]);
        if($error !== null){
            $sender->sendMessage("§c" . $error);
            return true;
        }
        $sender->sendMessage("§e§lCOINFLIP §r§fChallenged §f" . $target->getName() . " §eto a §a$" . number_format((int)$args[1]) . " §eflip. They have 60s to accept.");
        return true;
    }
}
