<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Enchantments\RepairGuardRules;
use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * /fix — repair the held item (or everything, for Interstellar).
 *
 * Wiki: Interstellar-ranked players get /fix all (5-minute cooldown).
 * Prices and the single-item cooldown are PLUGIN DEFAULTS — see FixRules.
 * Repairing actually restores durability: the item's damage is set to 0
 * and the item is written back into the slot it came from. Items that are
 * not damaged, or are not durable at all, are left alone and cost nothing.
 */
final class FixService{
    /** @var array<string, array{single: int, all: int}> uuid => last repair times (unix). */
    private array $lastUsed = [];

    public function __construct(private Main $plugin){}

    /** Seconds left before this player may run this kind of repair again (0 = ready). */
    public function cooldownRemaining(Player $player, bool $repairAll, ?int $now = null) : int{
        $uuid = $player->getUniqueId()->toString();
        $last = $this->lastUsed[$uuid][$repairAll ? "all" : "single"] ?? 0;
        return FixRules::cooldownRemaining($last, $repairAll, $now ?? time());
    }

    private function markUsed(Player $player, bool $repairAll, int $now) : void{
        $uuid = $player->getUniqueId()->toString();
        $this->lastUsed[$uuid][$repairAll ? "all" : "single"] = $now;
    }

    /** True when the item can take damage and is currently damaged. */
    public static function needsRepair(Item $item) : bool{
        return $item instanceof Durable && $item->getDamage() > 0;
    }

    /** Repair price for one item (0 when it needs no repair). */
    public static function priceFor(Item $item) : int{
        if(!$item instanceof Durable || $item->getDamage() <= 0){ return 0; }
        return FixRules::costFor($item->getDamage(), $item->getMaxDurability());
    }

    /**
     * Repair the held item for money. Charges the wallet, restores the item
     * to full durability, and starts the 60-second cooldown (PLUGIN
     * DEFAULT). Returns false (with a message) on any failure.
     */
    public function repairHeld(Player $player, ?int $now = null) : bool{
        $now ??= time();
        $remaining = $this->cooldownRemaining($player, false, $now);
        if($remaining > 0){
            $player->sendMessage("§c/fix is on cooldown for §f" . $remaining . "s§c.");
            return false;
        }
        $item = $player->getInventory()->getItemInHand();
        if(!$item instanceof Durable){
            $player->sendMessage("§cHold a damaged tool, weapon or armor piece to repair it.");
            return false;
        }
        if($item->getDamage() <= 0){
            $player->sendMessage("§eThat item is already at full durability.");
            return false;
        }
        $cost = self::priceFor($item);
        if(!$this->plugin->getEconomy()->adjustWallet($player, -$cost, "Item repair (/fix)")){
            $player->sendMessage("§cRepair costs §f$" . number_format($cost) . "§c. Balance: §f$" . number_format($this->plugin->getEconomy()->balance($player->getUniqueId()->toString())) . "§c.");
            return false;
        }
        $item->setDamage(0);
        $player->getInventory()->setItemInHand($item);
        $this->markUsed($player, false, $now);
        // Repair Guard (wiki: Enchanting table): repairing a low
        // durability armor piece grants absorption hearts while fixing.
        $this->grantRepairGuard($player, $item);
        $player->sendMessage("§aRepaired §f" . $item->getName() . " §ato full durability for §f$" . number_format($cost) . "§a.");
        return true;
    }

    /**
     * Repair Guard absorption: up to 10 hearts at max level, 60s.
     * Only armor pieces carry the enchant; tools/weapons never grant it.
     */
    private function grantRepairGuard(Player $player, Item $item) : void{
        $enchants = CosmicEnchantItemCodec::readItem($item);
        $level = (int)($enchants["repair_guard"] ?? 0);
        $hearts = RepairGuardRules::absorptionHearts($level);
        if($hearts <= 0){ return; }
        $player->getEffects()->add(new EffectInstance(
            VanillaEffects::ABSORPTION(),
            RepairGuardRules::durationSeconds() * 20,
            $hearts - 1,
            false
        ));
        $player->sendMessage("§dRepair Guard §7— +" . $hearts . " absorption hearts for " . RepairGuardRules::durationSeconds() . "s.");
    }

    /**
     * /fix all (wiki: Interstellar rank only, 5-minute cooldown). Repairs
     * every damaged durable item in the inventory and armor for the sum of
     * the per-item prices. Only charges for items actually repaired.
     */
    public function repairAll(Player $player, ?int $now = null) : bool{
        $now ??= time();
        if($this->plugin->getRanks()->getRank($player->getUniqueId()->toString()) !== \Network\Core\Player\RankService::INTERSTELLAR){
            $player->sendMessage("§c/fix all is an §5Interstellar §crank perk. Repair one item at a time with §f/fix§c.");
            return false;
        }
        $remaining = $this->cooldownRemaining($player, true, $now);
        if($remaining > 0){
            $player->sendMessage("§c/fix all is on cooldown for §f" . $remaining . "s§c.");
            return false;
        }
        $inventory = $player->getInventory();
        $armor = $player->getArmorInventory();
        $total = 0;
        $repaired = 0;
        foreach($inventory->getContents() as $slot => $item){
            if(!self::needsRepair($item)){ continue; }
            $total += self::priceFor($item);
            ++$repaired;
        }
        foreach($armor->getContents() as $slot => $item){
            if(!self::needsRepair($item)){ continue; }
            $total += self::priceFor($item);
            ++$repaired;
        }
        if($repaired === 0){
            $player->sendMessage("§eNothing to repair — no damaged items in your inventory or armor.");
            return false;
        }
        if(!$this->plugin->getEconomy()->adjustWallet($player, -$total, "Item repair (/fix all, " . $repaired . " items)")){
            $player->sendMessage("§cRepairing all " . $repaired . " damaged items costs §f$" . number_format($total) . "§c. Balance: §f$" . number_format($this->plugin->getEconomy()->balance($player->getUniqueId()->toString())) . "§c.");
            return false;
        }
        foreach($inventory->getContents() as $slot => $item){
            if(!$item instanceof Durable || $item->getDamage() <= 0){ continue; }
            $item->setDamage(0);
            $inventory->setItem($slot, $item);
        }
        $guardLevel = 0;
        foreach($armor->getContents() as $slot => $item){
            if(!$item instanceof Durable || $item->getDamage() <= 0){ continue; }
            $guardLevel = max($guardLevel, (int)(CosmicEnchantItemCodec::readItem($item)["repair_guard"] ?? 0));
            $item->setDamage(0);
            $armor->setItem($slot, $item);
        }
        $this->markUsed($player, true, $now);
        // Repair Guard: highest level among the armor pieces repaired.
        if($guardLevel > 0){
            $hearts = RepairGuardRules::absorptionHearts($guardLevel);
            $player->getEffects()->add(new EffectInstance(
                VanillaEffects::ABSORPTION(),
                RepairGuardRules::durationSeconds() * 20,
                $hearts - 1,
                false
            ));
            $player->sendMessage("§dRepair Guard §7— +" . $hearts . " absorption hearts for " . RepairGuardRules::durationSeconds() . "s.");
        }
        $player->sendMessage("§aRepaired §f" . $repaired . " §aitem(s) to full durability for §f$" . number_format($total) . "§a.");
        return true;
    }
}
