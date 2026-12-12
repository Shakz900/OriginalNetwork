<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;

/**
 * Soul Mode (screenshot ref-10 + wiki Soul Gem): click a Soul Gem to
 * toggle. "** SOUL MODE: ON ** Active soul enchantments will now drain
 * soul gems." While on, 1 soul drains from a carried gem every 5s;
 * running out of gems/charges turns it off. Gem must stay in inventory.
 */
final class SoulModeService extends Task implements Listener{

    /** @var array<string, bool> uuid => on */
    private array $active = [];

    public function __construct(private Main $plugin){}

    public function isOn(Player $player) : bool{
        return $this->active[$player->getUniqueId()->toString()] ?? false;
    }

    public function setOn(Player $player, bool $on) : void{
        $uuid = $player->getUniqueId()->toString();
        if($on && $this->findGem($player) === null){
            $player->sendMessage("§cYou need a Soul Gem in your inventory for Soul Mode.");
            return;
        }
        $this->active[$uuid] = $on;
        if($on){
            $player->sendMessage("§a§l** SOUL MODE: ON **");
            $player->sendMessage("§fActive soul enchantments will now drain soul gems.");
        }else{
            $player->sendMessage("§c§l** SOUL MODE: OFF **");
            $player->sendMessage("§fSoul enchantments will no longer drain soul gems.");
        }
    }

    /** Slot of a soul gem with charges, or null. */
    private function findGem(Player $player) : ?int{
        foreach($player->getInventory()->getContents() as $slot => $item){
            $charges = CosmicEnchantItemCodec::readSoulCharges($item);
            if($charges !== null && $charges > 0){ return $slot; }
        }
        return null;
    }

    /** Drain $amount souls from carried gems; false when insufficient. */
    public function drain(Player $player, int $amount = 1) : bool{
        $slot = $this->findGem($player);
        if($slot === null){ return false; }
        $item = $player->getInventory()->getItem($slot);
        $charges = (int)CosmicEnchantItemCodec::readSoulCharges($item);
        $left = $charges - $amount;
        if($left <= 0){
            $player->getInventory()->setItem($slot, CosmicEnchantItemCodec::makeSoulGem(1)->setCount(0));
        }else{
            $player->getInventory()->setItem($slot, CosmicEnchantItemCodec::makeSoulGem($left));
        }
        return true;
    }

    public function onRun() : void{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(!$this->isOn($player)){ continue; }
            if(!$this->drain($player, 1)){
                $this->active[$player->getUniqueId()->toString()] = false;
                $player->sendMessage("§c§l** SOUL MODE: OFF ** §f(out of souls)");
            }
        }
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        if($this->tryToggle($event->getPlayer())){ $event->cancel(); }
    }

    public function onItemUse(PlayerItemUseEvent $event) : void{
        if($this->tryToggle($event->getPlayer())){ $event->cancel(); }
    }

    private function tryToggle(\pocketmine\player\Player $player) : bool{
        if(CosmicEnchantItemCodec::readSoulCharges($player->getInventory()->getItemInHand()) === null){ return false; }
        $this->setOn($player, !$this->isOn($player));
        return true;
    }
}
