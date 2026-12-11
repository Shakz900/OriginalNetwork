<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Factions\SpawnerStackRules;
use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\player\Player;

/**
 * Spawner stacking, live (wiki Spawner page, chunk 2):
 * - Placing a spawner item records a stack of 1 in SpawnerStackStore.
 * - Right-clicking an existing spawner while holding the same kind of
 *   spawner item stacks it (cap 10, 2025-08-05 wins over 40) instead of
 *   placing a new block — wiki: "right-click with same kind".
 * - Mining a placed spawner is free for 5 minutes after placement; after
 *   that it costs a fine of 10% of the spawner value x stack size, taken
 *   from the miner's real wallet. A miner who cannot pay cannot mine it.
 * - The stack record is removed when the spawner is mined (the faction
 *   spawner registration is removed with it).
 */
final class SpawnerStackListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onPlace(BlockPlaceEvent $event) : void{
        $player = $event->getPlayer();
        // Axolotl 5.51.3: BlockPlaceEvent has no getBlock(); the placed
        // blocks live in the transaction (usually one).
        foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $block]){
            if($block->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){ continue; }
            $type = FactionSpawnerService::parseSpawnerType($event->getItem());
            if($type === null){ return; }
            $store = $this->plugin->getSpawnerStacks();
            if($store === null){ return; }
            $world = $block->getPosition()->getWorld()->getFolderName();
            $key = SpawnerStackStore::key($world, $block->getPosition()->getFloorX(), $block->getPosition()->getFloorY(), $block->getPosition()->getFloorZ());
            $value = (int)(FactionSpawnerService::MOB_TYPES[$type]["value"] ?? 0);
            $store->place($key, $type, $value);
            $player->sendMessage("§aSpawner placed — stack 1x " . FactionSpawnerService::displayName($type) . ". Right-click it with the same spawner to stack (max " . SpawnerStackRules::MAX_STACK . "x).");
            return;
        }
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $player = $event->getPlayer();
        $block = $event->getBlock();
        if($block->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){ return; }
        $held = $event->getItem();
        $type = FactionSpawnerService::parseSpawnerType($held);
        if($type === null){ return; }
        $store = $this->plugin->getSpawnerStacks();
        if($store === null){ return; }
        $world = $block->getPosition()->getWorld()->getFolderName();
        $key = SpawnerStackStore::key($world, $block->getPosition()->getFloorX(), $block->getPosition()->getFloorY(), $block->getPosition()->getFloorZ());
        if(!$store->exists($key)){ return; }
        if($store->mob($key) !== $type){
            $player->sendMessage("§cThat spawner is a §f" . FactionSpawnerService::displayName($store->mob($key)) . "§c spawner — stack only the same kind.");
            return;
        }
        $event->cancel();
        $before = $store->stack($key);
        $after = $store->addToStack($key, 1);
        if($after === $before){
            $player->sendMessage("§cThat spawner is already at the maximum stack of §f" . SpawnerStackRules::MAX_STACK . "x§c.");
            return;
        }
        $held->setCount($held->getCount() - 1);
        $player->getInventory()->setItemInHand($held);
        $player->sendMessage("§aSpawner stacked — now §f" . $after . "x " . FactionSpawnerService::displayName($type) . "§a.");
    }

    public function onBreak(BlockBreakEvent $event) : void{
        $player = $event->getPlayer();
        $block = $event->getBlock();
        if($block->getTypeId() !== VanillaBlocks::MONSTER_SPAWNER()->getTypeId()){ return; }
        $store = $this->plugin->getSpawnerStacks();
        if($store === null){ return; }
        $world = $block->getPosition()->getWorld()->getFolderName();
        $x = $block->getPosition()->getFloorX();
        $y = $block->getPosition()->getFloorY();
        $z = $block->getPosition()->getFloorZ();
        $key = SpawnerStackStore::key($world, $x, $y, $z);
        if(!$store->exists($key)){ return; }
        $fine = $store->mineFine($key);
        if($fine > 0){
            $uuid = $player->getUniqueId()->toString();
            if(!$this->plugin->getEconomy()->debit($uuid, $fine, "spawner mining fine")){
                $event->cancel();
                $player->sendMessage("§cMining this spawner costs a §f$" . number_format($fine) . " §cfine (10% of value x " . $store->stack($key) . " stack, placed over 5 minutes ago) — you cannot afford it.");
                return;
            }
            $player->sendMessage("§eSpawner mining fine: §f$" . number_format($fine) . " §e(10% of value x stack).");
        }
        $store->remove($key);
        $this->plugin->getFactionSpawners()->unregisterAt($x, $y, $z);
    }
}
