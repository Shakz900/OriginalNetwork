<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Commands\GearTargetResolver;
use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use Network\Core\Player\DailyChallengeRules;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Titan Attribute apply / booster / extract — ONE implementation shared by
 * /titan apply|booster|extract and the drag-apply listener. The held
 * consumable is only consumed after every validation passes. Dragging a
 * Titan orb, booster or extractor onto a Heroic Sword in the inventory
 * calls applyOrb / applyBooster / extract with the slot number; the command
 * passes the player's typed slot argument instead.
 */
final class TitanAttributeApplication{
    public function __construct(private Main $plugin){}

    public function applyOrb(Player $player, string $slotArg) : bool{
        if(!$this->plugin->getMilestones()->isUnlocked("titan_attributes")){
            $player->sendMessage("§cTitan Attributes are not unlocked yet. " . $this->plugin->getMilestones()->unlockMessage("titan_attributes"));
            return false;
        }
        $held = $player->getInventory()->getItemInHand();
        $orbId = CosmicEnchantItemCodec::readTitanOrb($held);
        if($orbId === null){ $player->sendMessage("§cHold a Titan Attribute orb in your hand first."); return false; }
        $sword = $slotArg === "" ? null : GearTargetResolver::resolve($player, $slotArg);
        if($sword === null){ $player->sendMessage("§cUsage: /titan apply <inventory slot 0-35 of your Heroic Sword>."); return false; }
        if(!CosmicEnchantItemCodec::isHeroicSword($sword)){ $player->sendMessage("§cTitan Attributes can only be applied to Heroic Swords (golden swords)."); return false; }
        if(CosmicEnchantItemCodec::readTitan($sword) !== null){ $player->sendMessage("§cThat sword already has a Titan Attribute. Extract it first with a Titan Attribute Extractor."); return false; }
        $sword = CosmicEnchantItemCodec::writeTitan($sword, ["id" => $orbId, "level" => 1, "xp" => 0]);
        GearTargetResolver::store($player, $slotArg, $sword);
        $this->consumeHeld($player);
        $player->sendMessage("§5Applied Titan Attribute: " . CosmicTitanAttributeCatalog::get($orbId)["name"] . " §7[Lv 1].");
        return true;
    }

    public function applyBooster(Player $player, string $slotArg) : bool{
        $held = $player->getInventory()->getItemInHand();
        if(!CosmicEnchantItemCodec::isTitanBooster($held)){ $player->sendMessage("§cHold a Titan Attribute Booster in your hand first."); return false; }
        $sword = $slotArg === "" ? null : GearTargetResolver::resolve($player, $slotArg);
        if($sword === null){ $player->sendMessage("§cUsage: /titan booster <inventory slot 0-35 of your Heroic Sword>."); return false; }
        $titan = CosmicEnchantItemCodec::readTitan($sword);
        if($titan === null){ $player->sendMessage("§cThat sword has no Titan Attribute."); return false; }
        if((int)$titan["level"] >= CosmicTitanAttributeCatalog::MAX_LEVEL){ $player->sendMessage("§cThat Titan Attribute is already at max level 10."); return false; }
        $lastUsed = CosmicEnchantItemCodec::readTitanBoosterAt($sword);
        if(time() - $lastUsed < CosmicTitanAttributeCatalog::BOOSTER_COOLDOWN_SECONDS){
            $player->sendMessage("§cOnly 1 booster is applicable per 24 hours. Wait " . ceil((CosmicTitanAttributeCatalog::BOOSTER_COOLDOWN_SECONDS - (time() - $lastUsed)) / 3600) . "h.");
            return false;
        }
        $sword = CosmicEnchantItemCodec::writeTitan($sword, ["id" => $titan["id"], "level" => (int)$titan["level"] + 1, "xp" => 0]);
        $sword = CosmicEnchantItemCodec::writeTitanBoosterAt($sword, time());
        GearTargetResolver::store($player, $slotArg, $sword);
        $this->consumeHeld($player);
        $this->plugin->getDailyChallenges()->record($player->getUniqueId()->toString(), $player->getName(), DailyChallengeRules::TITAN_ATTRIBUTES_LEVELLED, 1);
        $player->sendMessage("§5Titan Attribute Booster: " . CosmicTitanAttributeCatalog::get($titan["id"])["name"] . " §7is now Lv " . ((int)$titan["level"] + 1) . ".");
        return true;
    }

    public function extract(Player $player, string $slotArg) : bool{
        $held = $player->getInventory()->getItemInHand();
        if(!CosmicEnchantItemCodec::isTitanExtractor($held)){ $player->sendMessage("§cHold a Titan Attribute Extractor in your hand first."); return false; }
        $sword = $slotArg === "" ? null : GearTargetResolver::resolve($player, $slotArg);
        if($sword === null){ $player->sendMessage("§cUsage: /titan extract <inventory slot 0-35 of your Heroic Sword>."); return false; }
        $titan = CosmicEnchantItemCodec::readTitan($sword);
        if($titan === null){ $player->sendMessage("§cThat sword has no Titan Attribute to extract."); return false; }
        $orb = CosmicEnchantItemCodec::makeTitanOrb($titan["id"]);
        $sword = CosmicEnchantItemCodec::removeTitan($sword);
        GearTargetResolver::store($player, $slotArg, $sword);
        $this->consumeHeld($player);
        foreach($player->getInventory()->addItem($orb) as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $player->sendMessage("§5Extracted Titan Attribute: " . CosmicTitanAttributeCatalog::get($titan["id"])["name"] . " §7orb (level reset to 1, 100% success).");
        return true;
    }

    private function consumeHeld(Player $player) : void{
        $held = $player->getInventory()->getItemInHand();
        if($held->getCount() <= 1){
            $player->getInventory()->setItemInHand(VanillaItems::AIR());
        }else{
            $held->setCount($held->getCount() - 1);
            $player->getInventory()->setItemInHand($held);
        }
    }
}
