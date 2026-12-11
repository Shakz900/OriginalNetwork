<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Gear\CosmicTitanAttributeCatalog;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /titan — CosmicPE Titan Attributes (wiki: Titan Attributes).
 *
 * Five attributes, Heroic Swords only (golden swords), 10 levels each, one
 * attribute per sword. XP curve is the wiki curve (2,000 XP at level 1,
 * +1,000 per level). A Titan Attribute Booster is +1 level, max 1 per 24
 * hours. A Titan Attribute Extractor removes the orb and resets its level
 * to 1 at 100% success.
 *
 * PLUGIN DEFAULT: XP levels apply immediately — the Titan Altar world
 * event (survive near the altar in /end, every 8 hours) is not
 * implemented, so no altar wait is required.
 */
final class TitanCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("titan", "CosmicPE Titan Attributes for Heroic Swords", "/titan <list|give|apply|xp|booster|extract> ...");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool{
        if(!$this->testPermission($sender)){ return true; }
        $sub = strtolower($args[0] ?? "list");
        if($sub === "list"){
            $sender->sendMessage("§5TITAN ATTRIBUTES §7(Heroic Swords only, 10 levels, one per sword)");
            foreach(CosmicTitanAttributeCatalog::all() as $id => $attr){
                $sender->sendMessage("§f" . $attr["name"] . " §8— §d" . $attr["ability"] . " §7— " . $attr["desc"]);
            }
            $sender->sendMessage("§7Level-up XP: 2,000 at Lv 1, +1,000 per level (Lv 9 -> 10 needs 10,000). Booster: +1 level, max 1 per 24h. Extractor: removes the orb at 100% success, level resets to 1.");
            return true;
        }
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can give titan items."); return true; }
            if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
            $what = strtolower($args[1] ?? "");
            if($what === "booster"){
                $item = CosmicEnchantItemCodec::makeTitanBooster();
            }elseif($what === "extractor"){
                $item = CosmicEnchantItemCodec::makeTitanExtractor();
            }else{
                $id = CosmicTitanAttributeCatalog::normalize($what);
                if($id === null){ $sender->sendMessage("§cUnknown titan item. Use /titan give <atlas|eos|kronos|ouranos|prometheus|booster|extractor>."); return true; }
                $item = CosmicEnchantItemCodec::makeTitanOrb($id);
            }
            foreach($sender->getInventory()->addItem($item) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§eGiven titan item.");
            return true;
        }
        if(!$sender instanceof Player){ $sender->sendMessage("Run this command in-game."); return true; }
        if($sub === "apply"){
            // Wiki (Milestones): Titan Attributes unlock on day 7.
            if(!$this->plugin->getMilestones()->isUnlocked("titan_attributes")){
                $sender->sendMessage("§cTitan Attributes are not unlocked yet. " . $this->plugin->getMilestones()->unlockMessage("titan_attributes"));
                return true;
            }
            $held = $sender->getInventory()->getItemInHand();
            $orbId = CosmicEnchantItemCodec::readTitanOrb($held);
            if($orbId === null){ $sender->sendMessage("§cHold a Titan Attribute orb in your hand first."); return true; }
            $slot = $args[1] ?? "";
            $sword = $slot === "" ? null : GearTargetResolver::resolve($sender, $slot);
            if($sword === null){ $sender->sendMessage("§cUsage: /titan apply <inventory slot 0-35 of your Heroic Sword>."); return true; }
            if(!CosmicEnchantItemCodec::isHeroicSword($sword)){ $sender->sendMessage("§cTitan Attributes can only be applied to Heroic Swords (golden swords)."); return true; }
            if(CosmicEnchantItemCodec::readTitan($sword) !== null){ $sender->sendMessage("§cThat sword already has a Titan Attribute. Extract it first with a Titan Attribute Extractor."); return true; }
            $sword = CosmicEnchantItemCodec::writeTitan($sword, ["id" => $orbId, "level" => 1, "xp" => 0]);
            GearTargetResolver::store($sender, $slot, $sword);
            $this->consumeHeld($sender);
            $sender->sendMessage("§5Applied Titan Attribute: " . CosmicTitanAttributeCatalog::get($orbId)["name"] . " §7[Lv 1].");
            return true;
        }
        if($sub === "xp"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly admins can grant titan XP."); return true; }
            $amount = max(0, (int)($args[1] ?? 0));
            $sword = $sender->getInventory()->getItemInHand();
            $titan = CosmicEnchantItemCodec::readTitan($sword);
            if($titan === null){ $sender->sendMessage("§cHold a sword with a Titan Attribute in your hand."); return true; }
            [$level, $xp] = CosmicTitanAttributeCatalog::applyXp((int)$titan["level"], (int)$titan["xp"], $amount);
            $sword = CosmicEnchantItemCodec::writeTitan($sword, ["id" => $titan["id"], "level" => $level, "xp" => $xp]);
            $sender->getInventory()->setItemInHand($sword);
            // Daily Challenge: Most Titan Attributes Levelled.
            if($level > (int)$titan["level"]){
                $this->plugin->getDailyChallenges()->record($sender->getUniqueId()->toString(), $sender->getName(), \Network\Core\Player\DailyChallengeRules::TITAN_ATTRIBUTES_LEVELLED, $level - (int)$titan["level"]);
            }
            $sender->sendMessage("§5Titan Attribute: " . CosmicTitanAttributeCatalog::get($titan["id"])["name"] . " §7is now Lv " . $level . " (" . $xp . " XP towards next level).");
            return true;
        }
        if($sub === "booster"){
            $held = $sender->getInventory()->getItemInHand();
            if(!CosmicEnchantItemCodec::isTitanBooster($held)){ $sender->sendMessage("§cHold a Titan Attribute Booster in your hand first."); return true; }
            $slot = $args[1] ?? "";
            $sword = $slot === "" ? null : GearTargetResolver::resolve($sender, $slot);
            if($sword === null){ $sender->sendMessage("§cUsage: /titan booster <inventory slot 0-35 of your Heroic Sword>."); return true; }
            $titan = CosmicEnchantItemCodec::readTitan($sword);
            if($titan === null){ $sender->sendMessage("§cThat sword has no Titan Attribute."); return true; }
            if((int)$titan["level"] >= CosmicTitanAttributeCatalog::MAX_LEVEL){ $sender->sendMessage("§cThat Titan Attribute is already at max level 10."); return true; }
            $lastUsed = CosmicEnchantItemCodec::readTitanBoosterAt($sword);
            if(time() - $lastUsed < CosmicTitanAttributeCatalog::BOOSTER_COOLDOWN_SECONDS){
                $sender->sendMessage("§cOnly 1 booster is applicable per 24 hours. Wait " . ceil((CosmicTitanAttributeCatalog::BOOSTER_COOLDOWN_SECONDS - (time() - $lastUsed)) / 3600) . "h.");
                return true;
            }
            $sword = CosmicEnchantItemCodec::writeTitan($sword, ["id" => $titan["id"], "level" => (int)$titan["level"] + 1, "xp" => 0]);
            $sword = CosmicEnchantItemCodec::writeTitanBoosterAt($sword, time());
            GearTargetResolver::store($sender, $slot, $sword);
            $this->consumeHeld($sender);
            // Daily Challenge: Most Titan Attributes Levelled.
            $this->plugin->getDailyChallenges()->record($sender->getUniqueId()->toString(), $sender->getName(), \Network\Core\Player\DailyChallengeRules::TITAN_ATTRIBUTES_LEVELLED, 1);
            $sender->sendMessage("§5Titan Attribute Booster: " . CosmicTitanAttributeCatalog::get($titan["id"])["name"] . " §7is now Lv " . ((int)$titan["level"] + 1) . ".");
            return true;
        }
        if($sub === "extract"){
            $held = $sender->getInventory()->getItemInHand();
            if(!CosmicEnchantItemCodec::isTitanExtractor($held)){ $sender->sendMessage("§cHold a Titan Attribute Extractor in your hand first."); return true; }
            $slot = $args[1] ?? "";
            $sword = $slot === "" ? null : GearTargetResolver::resolve($sender, $slot);
            if($sword === null){ $sender->sendMessage("§cUsage: /titan extract <inventory slot 0-35 of your Heroic Sword>."); return true; }
            $titan = CosmicEnchantItemCodec::readTitan($sword);
            if($titan === null){ $sender->sendMessage("§cThat sword has no Titan Attribute to extract."); return true; }
            $orb = CosmicEnchantItemCodec::makeTitanOrb($titan["id"]);
            $sword = CosmicEnchantItemCodec::removeTitan($sword);
            GearTargetResolver::store($sender, $slot, $sword);
            $this->consumeHeld($sender);
            foreach($sender->getInventory()->addItem($orb) as $leftover){ $sender->getWorld()->dropItem($sender->getPosition(), $leftover); }
            $sender->sendMessage("§5Extracted Titan Attribute: " . CosmicTitanAttributeCatalog::get($titan["id"])["name"] . " §7orb (level reset to 1, 100% success).");
            return true;
        }
        $sender->sendMessage("§7Usage: /titan <list|give <attr|booster|extractor>|apply <slot>|xp <amount>|booster <slot>|extract <slot>>");
        return true;
    }

    private function consumeHeld(Player $player): void{
        $held = $player->getInventory()->getItemInHand();
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(\pocketmine\item\VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
    }
}
