<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\KitService;
use Network\Core\Player\QuestService;
use Network\Core\Player\RankService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * /quest + /quests — daily quests and Quest Tokens (wiki: /quests opens
 * the quest interface, /quest shop trades with the Quest Master).
 *
 * - /quest — list today's quests and progress (count depends on rank).
 * - /quest claim <quest> — claim a completed quest's Quest Tokens.
 * - /quest shop — list the Quest Master shop (PLUGIN DEFAULT prices: the
 *   wiki does not publish a price list).
 * - /quest shop buy <item> — spend Quest Tokens. Kit gems unlock a random
 *   locked kit of that type; the M-Kit gem also consumes 2 tier-3 G-Kits
 *   (wiki: access to the required G-Kits is lost on redeem).
 */
final class QuestCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("quest", "Daily quests and the Quest Master shop", "/quest [claim <quest> | shop [buy <item>]]");
        $this->setAliases(["quests"]);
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
        $sub = strtolower($args[0] ?? "list");
        if($sub === "claim"){
            return $this->claim($sender, $args[1] ?? "");
        }
        if($sub === "shop"){
            if(strtolower($args[1] ?? "") === "buy"){
                return $this->buy($sender, $args[2] ?? "");
            }
            return $this->showShop($sender);
        }
        return $this->listQuests($sender);
    }

    private function listQuests(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $quests = $this->plugin->getQuests();
        $rank = $this->plugin->getRanks()->getRank($uuid);
        $rows = $quests->dailyQuests($uuid, $rank);
        $player->sendMessage("§6§lDAILY QUESTS §r§8» §f" . RankService::displayName($rank) . " §7(" . count($rows) . " quests, refreshes daily) §8· §eTokens: " . $quests->tokens($uuid));
        foreach($rows as $row){
            $questId = $row["quest_id"];
            $definition = QuestService::CATALOG[$questId] ?? null;
            if($definition === null){
                continue;
            }
            $done = (int)$row["progress"] >= $definition["target"];
            $status = (int)$row["claimed"] === 1
                ? "§aCLAIMED"
                : ($done ? "§aCOMPLETE §7— §e/quest claim " . $questId : "§7" . (int)$row["progress"] . "/" . $definition["target"]);
            $player->sendMessage("  " . ($done ? "§a✔" : "§7•") . " §f" . QuestService::displayName($questId) . " §8— §7" . $definition["description"] . " §8(§e" . $definition["tokens"] . " token" . ($definition["tokens"] > 1 ? "s" : "") . "§8) " . $status);
        }
        $player->sendMessage("§7Spend tokens at the Quest Master: §e/quest shop");
        return true;
    }

    private function claim(Player $player, string $questId) : bool{
        $questId = strtolower($questId);
        if($questId === "" || !isset(QuestService::CATALOG[$questId])){
            $player->sendMessage("§cUsage: /quest claim <quest> — see §f/quest §cfor today's quest ids.");
            return true;
        }
        $before = $this->plugin->getQuests()->tokens($player->getUniqueId()->toString());
        $balance = $this->plugin->getQuests()->claimQuest($player->getUniqueId()->toString(), $questId);
        if($balance === $before){
            $player->sendMessage("§cThat quest is not complete or was already claimed.");
            return true;
        }
        // Daily Challenge: Most Quests Completed.
        $this->plugin->getDailyChallenges()->record($player->getUniqueId()->toString(), $player->getName(), \Network\Core\Player\DailyChallengeRules::QUESTS_COMPLETED, 1);
        $player->sendMessage("§6QUEST §8» §fClaimed §e" . ($balance - $before) . " Quest Token(s) §ffor §b" . QuestService::displayName($questId) . "§f. Balance: §e" . $balance . "§f.");
        return true;
    }

    private function showShop(Player $player) : bool{
        $tokens = $this->plugin->getQuests()->tokens($player->getUniqueId()->toString());
        $player->sendMessage("§6§lQUEST MASTER SHOP §r§8» §fYour Quest Tokens: §e" . $tokens . " §7(prices are plugin defaults — the wiki lists no price list)");
        foreach(QuestService::SHOP as $itemId => $entry){
            $player->sendMessage("  §e" . $itemId . " §8— §f" . $entry["description"] . " §8(§e" . $entry["tokens"] . " tokens§8)");
        }
        $player->sendMessage("§7Buy with §e/quest shop buy <item>§7. Interstellar players: the Black Market Quest Master is not in this plugin yet.");
        return true;
    }

    private function buy(Player $player, string $itemId) : bool{
        $itemId = strtolower($itemId);
        $entry = QuestService::SHOP[$itemId] ?? null;
        if($entry === null){
            $player->sendMessage("§cUnknown shop item. See §f/quest shop§c.");
            return true;
        }
        $uuid = $player->getUniqueId()->toString();
        $quests = $this->plugin->getQuests();
        $kits = $this->plugin->getKits();

        if($itemId === "mkit_gem"){
            $tier3 = $kits->tier3GKits($uuid);
            if(count($tier3) < KitService::M_KIT_REQUIRED_TIER3_GKITS){
                $player->sendMessage("§cAn M-Kit gem needs " . KitService::M_KIT_REQUIRED_TIER3_GKITS . " G-Kits at tier 3 (you have " . count($tier3) . "). Unlock and level G-Kits first.");
                return true;
            }
        }
        if(in_array($itemId, ["gkit_gem", "vkit_gem", "mkit_gem"], true)){
            $type = ["gkit_gem" => KitService::TYPE_G, "vkit_gem" => KitService::TYPE_V, "mkit_gem" => KitService::TYPE_M][$itemId];
            $locked = [];
            foreach(KitService::kitIds($type) as $kitId){
                if(!$kits->isUnlocked($uuid, $kitId)){
                    $locked[] = $kitId;
                }
            }
            if($locked === []){
                $player->sendMessage("§cYou already own every " . strtoupper($type) . "-Kit — nothing left to unlock.");
                return true;
            }
            if(!$quests->spendTokens($uuid, $entry["tokens"])){
                $player->sendMessage("§cNot enough Quest Tokens (need " . $entry["tokens"] . ", you have " . $quests->tokens($uuid) . ").");
                return true;
            }
            $unlockedId = $locked[array_rand($locked)];
            if($itemId === "mkit_gem"){
                $kits->consumeGKits($uuid, array_slice($kits->tier3GKits($uuid), 0, KitService::M_KIT_REQUIRED_TIER3_GKITS));
            }
            $kits->unlock($uuid, $unlockedId);
            $player->sendMessage("§6QUEST MASTER §8» §fUnlocked §b" . KitService::displayName($unlockedId) . "§f! Claim it with §e/kit " . $type . " " . explode(":", $unlockedId)[1] . "§f.");
            return true;
        }
        if(in_array($itemId, ["ckit_warlord", "ckit_mutant"], true)){
            $kitId = KitService::kitId(KitService::TYPE_C, $itemId === "ckit_warlord" ? "warlord" : "mutant");
            if($kits->isUnlocked($uuid, $kitId)){
                $player->sendMessage("§cYou already own that C-Kit.");
                return true;
            }
            if(!$quests->spendTokens($uuid, $entry["tokens"])){
                $player->sendMessage("§cNot enough Quest Tokens (need " . $entry["tokens"] . ", you have " . $quests->tokens($uuid) . ").");
                return true;
            }
            $kits->unlock($uuid, $kitId);
            $player->sendMessage("§6QUEST MASTER §8» §fUnlocked §b" . KitService::displayName($kitId) . "§f! Claim it with §e/kit c " . explode(":", $kitId)[1] . "§f.");
            return true;
        }

        if($itemId === "envoy_summon"){
            if($quests->tokens($uuid) < $entry["tokens"]){
                $player->sendMessage("§cNot enough Quest Tokens (need " . $entry["tokens"] . ", you have " . $quests->tokens($uuid) . ").");
                return true;
            }
            if(!$this->plugin->getFactionCampaign()->forceEnvoy()){
                $player->sendMessage("§cNo envoy could be summoned right now (one was summoned recently, or the warzone is not ready). No tokens were spent.");
                return true;
            }
            $quests->spendTokens($uuid, $entry["tokens"]);
            $quests->recordEvent($uuid, QuestService::EVENT_ENVOY_SUMMON, 1);
            $player->sendMessage("§6QUEST MASTER §8» §fYou summoned a Warzone Envoy drop for " . $entry["tokens"] . " Quest Token(s)!");
            return true;
        }

        if(!$quests->spendTokens($uuid, $entry["tokens"])){
            $player->sendMessage("§cNot enough Quest Tokens (need " . $entry["tokens"] . ", you have " . $quests->tokens($uuid) . ").");
            return true;
        }
        if($itemId === "cash_25k"){
            $this->plugin->getEconomy()->adjustWallet($player, 25000, "quest shop cash_25k");
            $player->sendMessage("§6QUEST MASTER §8» §fBought §a$25,000§f for 5 Quest Tokens.");
            return true;
        }
        $items = match($itemId){
            "golden_apples" => [VanillaItems::GOLDEN_APPLE()->setCount(16)],
            "xp_bottles" => [VanillaItems::EXPERIENCE_BOTTLE()->setCount(16)],
            "tnt" => [VanillaBlocks::TNT()->asItem()->setCount(64)],
            "fallen_hero_mystery" => [\Network\Core\Player\FallenHeroRules::makeSpawnItem(\Network\Core\Player\FallenHeroRules::TYPE_MYSTERY)],
            "xp_booster" => [\Network\Core\Player\BoosterService::makeXpBooster()],
            "mcmmo_booster" => [\Network\Core\Player\BoosterService::makeMcMMOBooster()],
            default => [],
        };
        $dropped = 0;
        foreach($items as $item){
            foreach($player->getInventory()->addItem($item) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
                ++$dropped;
            }
        }
        $player->sendMessage("§6QUEST MASTER §8» §fBought §b" . $entry["description"] . "§f for " . $entry["tokens"] . " Quest Token(s).");
        if($dropped > 0){
            $player->sendMessage("§eYour inventory was full, so " . $dropped . " item stack(s) dropped at your feet.");
        }
        return true;
    }
}
