<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Gear\CosmicMaskCatalog;
use Network\Core\Main;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * Holy White Scroll death protection (wiki: G-Set Creation / Utility
 * Items): a Holy White Scroll gives a piece of gear a 100% chance of
 * being retained on death, semi-corrupts it, and on the 3rd scroll the
 * item becomes corrupted and cannot take further Holy White Scrolls
 * (see CosmicEnchantItemCodec::applyHolyWhiteScroll).
 *
 * Negation (wiki: G-Set Creation, Custom Armor, Masks, Inventory Pets):
 * when the killer negates the victim's Holy White Scrolls, the affected
 * protected pieces drop instead of being kept. Precedence (plugin
 * decision — the wiki does not specify how the negations interact):
 * Banshee pet window (all protected pieces drop) > Phantom full set
 * (exactly one protected piece drops) > Monopoly/Thanos mask roll (each
 * protected piece independently rolls the killer's mask chance: Monopoly
 * 33%, Thanos 6.66%). No killer (fall, mob, environment) means no
 * negation. Item-mod negation is named by the wiki but no specific mod
 * is named in any transcribed table — CANNOT VERIFY, not implemented.
 *
 * The protection is consumed on the pieces that are kept (as before);
 * pieces that drop keep their protection marker so a picked-up piece is
 * still Holy White Scroll'd — the scroll is only consumed when it saves
 * the item.
 */
final class HolyWhiteScrollListener implements Listener{
    public function __construct(private ?Main $main = null){}

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        $inventory = $player->getInventory();
        $armor = $player->getArmorInventory();
        $position = $player->getPosition();
        $world = $player->getWorld();

        $killer = $this->killerOf($player);
        $negation = $killer === null ? null : $this->negationFor($killer);
        // Arcade: Holy White Scroll negation is 100% (wiki Arcade page) —
        // no killer negation applies while the victim dies in the Arcade.
        $arcade = $this->main !== null ? $this->main->getArcade() : null;
        if($arcade !== null && $arcade->isInArcade($player)){
            $negation = null;
        }

        // Protected pieces, keyed by location ("inv:5", "armor:2", "offhand").
        /** @var array<string, Item> $protected */
        $protected = [];
        foreach($inventory->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item)){ $protected["inv:" . $slot] = $item; }
        }
        foreach($armor->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item)){ $protected["armor:" . $slot] = $item; }
        }
        $offhand = $player->getOffHandInventory()->getItem(0);
        if(!$offhand->isNull() && CosmicEnchantItemCodec::isHolyProtected($offhand)){ $protected["offhand"] = $offhand; }

        // Which protected pieces drop because the killer negated them.
        $negatedKeys = [];
        $negationReason = null;
        if($negation !== null && $protected !== []){
            if($negation["banshee"]){
                $negatedKeys = array_keys($protected);
                $negationReason = "Banshee pet";
            }elseif($negation["phantom"]){
                $picked = HolyWhiteNegationRules::phantomDropSlot(array_keys($protected), random_int(0, count($protected) - 1));
                if($picked !== null){ $negatedKeys = [$picked]; $negationReason = "Phantom set"; }
            }elseif($negation["mask_chance"] > 0.0){
                foreach($protected as $key => $_item){
                    if(HolyWhiteNegationRules::negatedByMask($negation["mask_chance"], random_int(0, 9999) / 10000)){ $negatedKeys[] = $key; }
                }
                if($negatedKeys !== []){ $negationReason = $negation["mask_chance"] >= HolyWhiteNegationRules::MONOPOLY_MASK_CHANCE ? "Monopoly mask" : "Thanos mask"; }
            }
        }
        $negated = array_fill_keys($negatedKeys, true);

        $keptInventory = [];
        foreach($inventory->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item) && !isset($negated["inv:" . $slot])){
                $keptInventory[$slot] = CosmicEnchantItemCodec::removeHolyProtection($item);
            }else{
                $world->dropItem($position, $item);
            }
        }

        $keptArmor = [];
        foreach($armor->getContents() as $slot => $item){
            if(CosmicEnchantItemCodec::isHolyProtected($item) && !isset($negated["armor:" . $slot])){
                $keptArmor[$slot] = CosmicEnchantItemCodec::removeHolyProtection($item);
            }else{
                $world->dropItem($position, $item);
            }
        }

        $keptOffhand = null;
        if(!$offhand->isNull()){
            if(CosmicEnchantItemCodec::isHolyProtected($offhand) && !isset($negated["offhand"])){
                $keptOffhand = CosmicEnchantItemCodec::removeHolyProtection($offhand);
            }else{
                $world->dropItem($position, $offhand);
            }
        }

        $event->setDrops([]);
        $event->setKeepInventory(true);
        $inventory->clearAll();
        $armor->clearAll();
        $player->getOffHandInventory()->setItem(0, \pocketmine\item\VanillaItems::AIR());
        foreach($keptInventory as $slot => $item){
            $inventory->setItem((int)$slot, $item);
        }
        foreach($keptArmor as $slot => $item){
            $armor->setItem((int)$slot, $item);
        }
        if($keptOffhand !== null){
            $player->getOffHandInventory()->setItem(0, $keptOffhand);
        }
        $count = count($keptInventory) + count($keptArmor) + ($keptOffhand !== null ? 1 : 0);
        if($count > 0){
            $player->sendMessage("§aHoly White Scroll activated: " . $count . " protected item(s) survived. Protection consumed.");
        }
        if($negatedKeys !== [] && $negationReason !== null){
            $player->sendMessage("§cHoly White Scroll negated by " . $negationReason . ": " . count($negatedKeys) . " protected item(s) dropped.");
        }
    }

    private function killerOf(Player $player): ?Player{
        $cause = $player->getLastDamageCause();
        if($cause instanceof EntityDamageByEntityEvent){
            $damager = $cause->getDamager();
            if($damager instanceof Player){ return $damager; }
        }
        return null;
    }

    /** @return array{banshee: bool, phantom: bool, mask_chance: float} */
    private function negationFor(Player $killer): array{
        $banshee = false;
        if($this->main !== null){
            $banshee = $this->main->getPets()->holyNegationActive($killer->getUniqueId()->toString(), time());
        }
        $phantom = CosmicArmorSetService::getEquippedSet($killer) === "phantom";
        $flags = [];
        foreach(CosmicEnchantItemCodec::readMasks($killer->getArmorInventory()->getHelmet()) as $maskId){
            $def = CosmicMaskCatalog::get($maskId);
            if($def !== null){
                foreach((array)($def["flags"] ?? []) as $flag){ $flags[] = (string)$flag; }
            }
        }
        return [
            "banshee" => $banshee,
            "phantom" => $phantom,
            "mask_chance" => HolyWhiteNegationRules::maskNegationChance($flags),
        ];
    }
}
