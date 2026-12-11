<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Enchantments\LuckyRules;
use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Crate keys and opening.
 *
 * Keys are physical named items (Cosmic Key = nether star, Space Key =
 * tripwire hook, Lootbox = named ender chest) so they can be traded, stored
 * in vaults and listed on /ah like any other item. Opening consumes one key
 * (or one lootbox item) from the player's inventory and rolls
 * CrateCatalog rewards: money via EconomyService, XP via Player::addXp, and
 * items straight into the inventory (overflow drops at the player's feet).
 */
final class CrateService{

    public function __construct(private Main $plugin){}

    /** The key item for a crate id, or the lootbox item itself when keyless. */
    public static function keyItem(string $crateId) : ?Item{
        $crateId = strtolower(trim($crateId));
        return match($crateId){
            "cosmic" => VanillaItems::NETHER_STAR()->setCustomName("§dCosmic Key"),
            "space" => VanillaBlocks::TRIPWIRE_HOOK()->asItem()->setCustomName("§bSpace Key"),
            "lootbox" => VanillaBlocks::ENDER_CHEST()->asItem()->setCustomName("§eLootbox: Starfall"),
            default => null,
        };
    }

    /** Item id (CrateCatalog) => a fresh Item. Unknown ids resolve to null. */
    public static function rewardItem(string $itemId, int $count) : ?Item{
        $item = match(strtolower(trim($itemId))){
            "diamond" => VanillaItems::DIAMOND(),
            "emerald" => VanillaItems::EMERALD(),
            "gold_ingot" => VanillaItems::GOLD_INGOT(),
            "iron_ingot" => VanillaItems::IRON_INGOT(),
            "netherite_ingot" => VanillaItems::NETHERITE_INGOT(),
            "golden_apple" => VanillaItems::GOLDEN_APPLE(),
            "enchanted_golden_apple" => VanillaItems::ENCHANTED_GOLDEN_APPLE(),
            "ender_pearl" => VanillaItems::ENDER_PEARL(),
            "totem_of_undying" => VanillaItems::TOTEM(),
            "tnt" => VanillaBlocks::TNT()->asItem(),
            "obsidian" => VanillaBlocks::OBSIDIAN()->asItem(),
            "experience_bottle" => VanillaItems::EXPERIENCE_BOTTLE(),
            default => null,
        };
        if($item === null){
            return null;
        }
        return $item->setCount(max(1, $count));
    }

    public function giveKey(Player $player, string $crateId, int $count = 1) : bool{
        $key = self::keyItem($crateId);
        if($key === null || $count < 1){
            return false;
        }
        $key->setCount($count);
        $leftovers = $player->getInventory()->addItem($key);
        foreach($leftovers as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
        return true;
    }

    /** Count matching key/lootbox items in the player's inventory. */
    public function countKeys(Player $player, string $crateId) : int{
        $key = self::keyItem($crateId);
        if($key === null){
            return 0;
        }
        $total = 0;
        foreach($player->getInventory()->getContents() as $item){
            if($item->getTypeId() === $key->getTypeId() && $item->getCustomName() === $key->getCustomName()){
                $total += $item->getCount();
            }
        }
        return $total;
    }

    private function consumeKey(Player $player, string $crateId) : bool{
        $key = self::keyItem($crateId);
        if($key === null){
            return false;
        }
        $inventory = $player->getInventory();
        foreach($inventory->getContents() as $slot => $item){
            if($item->getTypeId() === $key->getTypeId() && $item->getCustomName() === $key->getCustomName()){
                $item->setCount($item->getCount() - 1);
                $inventory->setItem($slot, $item);
                return true;
            }
        }
        return false;
    }

    public function open(Player $player, string $crateId) : void{
        $crateId = strtolower(trim($crateId));
        if(!CrateCatalog::exists($crateId)){
            $player->sendMessage("§cUnknown crate. Crates: §f" . implode(", ", CrateCatalog::ids()));
            return;
        }
        $keyName = CrateCatalog::keyName($crateId);
        if($this->countKeys($player, $crateId) < 1){
            $player->sendMessage("§cYou need " . ($keyName === null ? "a §eLootbox" : "a §d" . $keyName) . "§c to open a " . CrateCatalog::name($crateId) . ".");
            return;
        }
        if(!$this->consumeKey($player, $crateId)){
            $player->sendMessage("§cCould not consume your key. Try again.");
            return;
        }
        // Quest: Legendary Looter — the Cosmic Crate is the top crate tier,
        // the closest real equivalent of a Legendary Chest.
        if($crateId === "cosmic"){
            $this->plugin->getQuests()->recordEvent($player->getUniqueId()->toString(), \Network\Core\Player\QuestService::EVENT_CRATE_COSMIC, 1);
        }
        // Lucky (Ultimate, Armor): the opener's highest worn Lucky level
        // boosts rare-reward weights in the roll (+10% per level).
        $armorEnchants = [];
        foreach($player->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItem($piece) as $eid => $elevel){
                $armorEnchants[$eid] = max((int)($armorEnchants[$eid] ?? 0), (int)$elevel);
            }
        }
        $rewards = CrateCatalog::roll($crateId, null, LuckyRules::levelFromArmor($armorEnchants));
        $player->sendMessage("§d§l" . strtoupper(CrateCatalog::name($crateId)) . " §r§7— you won:");
        foreach($rewards as $reward){
            $this->grant($player, $reward);
        }
    }

    /** @param array<string, mixed> $reward */
    private function grant(Player $player, array $reward) : void{
        $kind = (string)($reward["kind"] ?? "");
        if($kind === "money"){
            $amount = (int)($reward["amount"] ?? 0);
            if($amount > 0 && $this->plugin->getEconomy()->adjustWallet($player, $amount, "Crate reward")){
                $player->sendMessage("§7- §a$" . number_format($amount));
            }
            return;
        }
        if($kind === "xp"){
            $amount = (int)($reward["amount"] ?? 0);
            if($amount > 0){
                $player->getXpManager()->addXp($amount);
                $player->sendMessage("§7- §b" . number_format($amount) . " XP");
            }
            return;
        }
        if($kind === "key"){
            $crate = (string)($reward["crate"] ?? "space");
            $count = (int)($reward["count"] ?? 1);
            if($this->giveKey($player, $crate, $count)){
                $player->sendMessage("§7- §d+" . $count . " " . CrateCatalog::name($crate) . " Key");
            }
            return;
        }
        if($kind === "item"){
            $item = self::rewardItem((string)($reward["item"] ?? ""), (int)($reward["count"] ?? 1));
            if($item === null){
                $this->plugin->getLogger()->warning("Crate reward item unknown: " . (string)($reward["item"] ?? ""));
                return;
            }
            $leftovers = $player->getInventory()->addItem($item);
            foreach($leftovers as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
            }
            $player->sendMessage("§7- §f" . $item->getName() . " §7x" . $item->getCount());
        }
    }
}
