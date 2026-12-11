<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /booster — XP and mcMMO Boosters (wiki: Quests & Challenges — the XP
 * Booster and mcMMO Booster quests need them).
 *
 * - /booster — use the booster in your hand (or see your active XP boost).
 * - /booster give <xp|mcmmo> [player] — admin: give booster items.
 * Boosters are also sold in the Quest Master shop (/quest shop).
 */
final class BoosterCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("booster", "Use an XP or mcMMO Booster", "/booster [give <xp|mcmmo> [player]]");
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
        $sub = strtolower($args[0] ?? "use");
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cOnly admins can give boosters.");
                return true;
            }
            $kind = strtolower($args[1] ?? "");
            if($kind !== "xp" && $kind !== "mcmmo"){
                $sender->sendMessage("§cUsage: /booster give <xp|mcmmo> [player].");
                return true;
            }
            $target = isset($args[2]) && $args[2] !== "" ? $this->plugin->getServer()->getPlayerExact($args[2]) : $sender;
            if($target === null || !$target->isOnline()){
                $sender->sendMessage("§cThat player is not online.");
                return true;
            }
            $this->plugin->getBoosters()->giveBooster($target, $kind, 1);
            $sender->sendMessage("§bBOOSTER §8» §fGave 1 " . strtoupper($kind) . " Booster to §f" . $target->getName() . "§f.");
            return true;
        }
        if($this->plugin->getBoosters()->useHeldBooster($sender)){
            return true;
        }
        $remaining = $this->plugin->getBoosters()->xpBoostRemaining($sender->getUniqueId()->toString());
        if($remaining > 0){
            $sender->sendMessage("§bBOOSTER §8» §fYour XP Booster has §e" . gmdate("i:s", $remaining) . " §fleft. Hold a booster and run §e/booster §fto use another.");
        }else{
            $sender->sendMessage("§bBOOSTER §8» §fHold an XP Booster or mcMMO Booster and run §e/booster§f. Buy them in §e/quest shop§f.");
        }
        return true;
    }
}
