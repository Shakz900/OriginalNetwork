<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /itemflip — Item Flip (wiki changelog). /itemflip <player> wagers the
 * item in your hand against theirs; /itemflip accept <player> / decline
 * <player> / cancel. Identical to a Coin Flip, but the wager is an item:
 * the challenger's item is escrowed on challenge and the winner takes
 * both items. No tax — the wiki publishes no Item Flip tax.
 */
final class ItemFlipCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("itemflip", "Item Flip — wager items", "/itemflip <player|accept|decline|cancel> [player]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $flips = $this->plugin->getItemFlips();
        if($flips === null){
            $sender->sendMessage("§cItem Flip is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? ""));
        if($sub === "cancel"){
            $sender->sendMessage($flips->cancel($sender->getUniqueId()->toString()) ? "§e§lITEMFLIP §r§aYour challenge was cancelled and your wager returned." : "§cYou have no pending itemflip challenge.");
            return true;
        }
        if($sub === "accept" || $sub === "decline"){
            $name = (string)($args[1] ?? "");
            if($name === ""){ $sender->sendMessage("§cUsage: /itemflip " . $sub . " <player>"); return true; }
            $error = $sub === "accept" ? $flips->accept($sender, $name) : $flips->decline($sender, $name);
            if($error !== null){ $sender->sendMessage("§c" . $error); }
            return true;
        }
        if($sub === ""){
            $sender->sendMessage("§cUsage: /itemflip <player> — wager the item in your hand. Accept with /itemflip accept <player>, decline with /itemflip decline <player>.");
            return true;
        }
        $target = $this->plugin->getServer()->getPlayerExact($sub);
        if($target === null){
            $sender->sendMessage("§cPlayer §f" . $sub . " §cis not online.");
            return true;
        }
        $error = $flips->challenge($sender, $target);
        if($error !== null){ $sender->sendMessage("§c" . $error); return true; }
        $sender->sendMessage("§e§lITEMFLIP §r§aChallenge sent to §f" . $target->getName() . "§a. Your wager is held in escrow until they accept, decline, or it expires (60s).");
        return true;
    }
}
