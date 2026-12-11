<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\FallenHeroRules;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /fallenhero + /collect — Fallen Heroes (wiki: Kits — Fallen Heros).
 *
 * - /fallenhero — list active heroes and your /collect stash.
 * - /fallenhero spawn [mystery|loki|phoenix] — summon the hero named by
 *   the spawn item in your hand (Warzone only).
 * - /fallenhero give <type> [player] — admin: give a spawn item.
 * - /fallenhero collect (or just /collect) — take everything in your
 *   /collect stash (heroes de-spawn after 90s without a fight and their
 *   spawn item lands here).
 */
final class FallenHeroCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("fallenhero", "Fallen Heroes — Warzone mini-bosses for kit gems", "/fallenhero [spawn [type] | give <type> [player] | collect]");
        $this->setAliases(["fh", "collect"]);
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
        // /collect with no arguments collects the stash straight away.
        if(strtolower($commandLabel) === "collect" && $args === []){
            return $this->collect($sender);
        }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "collect"){
            return $this->collect($sender);
        }
        if($sub === "spawn"){
            return $this->spawn($sender, strtolower($args[1] ?? ""));
        }
        if($sub === "give"){
            return $this->give($sender, strtolower($args[1] ?? ""), $args[2] ?? null);
        }
        return $this->list($sender);
    }

    private function list(Player $player) : bool{
        $heroes = $this->plugin->getFallenHeroes()->activeHeroes();
        $player->sendMessage("§6§lFALLEN HEROES §r§8» §fplayer-spawned Warzone mini-bosses — kill one for its gear or kit gem (drops on the ground, anyone can take them)");
        if($heroes === []){
            $player->sendMessage("§7No Fallen Heroes are active right now. Summon one with a Fallen Hero spawn item (§e/quest shop§7) in the Warzone.");
        }else{
            foreach($heroes as $hero){
                $player->sendMessage("  §6" . $hero["name"] . " §8— §c" . $hero["health"] . "/" . $hero["max_health"] . " HP §8· summoned by §f" . $hero["spawner"]);
            }
        }
        $stash = $this->plugin->getFallenHeroes()->collectStash($player);
        if($stash !== []){
            $names = [];
            foreach($stash as $row){
                $names[] = (string)$row["item_name"];
            }
            $player->sendMessage("§7Your /collect stash (" . count($stash) . "): §f" . implode(", ", $names) . " §8— §e/fallenhero collect");
        }
        $player->sendMessage("§7Types: §f" . implode(", ", FallenHeroRules::types()) . " §8· Mystery: 50% gem §8· Loki/Phoenix: 20% gem §8· de-spawn after 90s idle");
        return true;
    }

    private function spawn(Player $player, string $type) : bool{
        $held = $player->getInventory()->getItemInHand();
        $heldType = FallenHeroRules::parseSpawnItem($held);
        if($heldType === null){
            $player->sendMessage("§cHold a Fallen Hero spawn item in your hand first (buy one in §f/quest shop§c).");
            return true;
        }
        if($type !== "" && $type !== $heldType){
            $player->sendMessage("§cYou are holding a " . FallenHeroRules::HEROES[$heldType]["name"] . " spawn item, not a " . $type . " one.");
            return true;
        }
        if($this->plugin->getFallenHeroes()->trySpawnFromHeldItem($player)){
            $player->sendMessage("§6FALLEN HERO §8» §f" . FallenHeroRules::HEROES[$heldType]["name"] . " §7has risen in the Warzone!");
        }else{
            $player->sendMessage("§cCould not spawn that Fallen Hero here — it must be the Warzone, and at most " . FallenHeroRules::MAX_ACTIVE . " may be active.");
        }
        return true;
    }

    private function give(Player $player, string $type, ?string $targetName) : bool{
        if(!$player->hasPermission("originalnetwork.admin")){
            $player->sendMessage("§cOnly admins can give Fallen Hero spawn items.");
            return true;
        }
        if(!FallenHeroRules::isType($type)){
            $player->sendMessage("§cUnknown hero type. Types: §f" . implode(", ", FallenHeroRules::types()));
            return true;
        }
        $target = $targetName !== null && $targetName !== "" ? $this->plugin->getServer()->getPlayerExact($targetName) : $player;
        if($target === null || !$target->isOnline()){
            $player->sendMessage("§cThat player is not online.");
            return true;
        }
        $this->plugin->getFallenHeroes()->giveSpawnItem($target, $type);
        $player->sendMessage("§6FALLEN HERO §8» §fGave a " . FallenHeroRules::HEROES[$type]["name"] . " spawn item to §f" . $target->getName() . "§f.");
        return true;
    }

    private function collect(Player $player) : bool{
        $taken = $this->plugin->getFallenHeroes()->collectAll($player);
        if($taken === 0){
            $player->sendMessage("§6/collect §8» §fYour stash is empty. De-spawned Fallen Hero spawn items land here.");
        }else{
            $player->sendMessage("§6/collect §8» §fCollected §e" . $taken . " item(s) §ffrom your stash.");
        }
        return true;
    }
}
