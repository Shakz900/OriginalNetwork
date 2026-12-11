<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Places Gen Buckets (wiki: Base Building Guide). Right-click a block
 * with a Gen Bucket in hand: the first generated block appears in the
 * adjacent cell in the bucket's stored direction, and the bucket starts
 * generating from there at 8 blocks/second.
 *
 * Placement rules: only in the Faction Warzone, only in the player's own
 * faction claims or wilderness — never in another faction's claim. The
 * bucket is consumed only on a successful placement. Raid Status also
 * blocks Gen Buckets (wiki: Raiding) — that check is a no-op until Raid
 * Status is implemented; see the TODO in place().
 */
final class GenBucketListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $player = $event->getPlayer();
        $item = $event->getItem();
        $data = GenBucketItems::readGenBucket($item);
        if($data === null){ return; }
        $block = $event->getBlock();
        $event->cancel();
        if(!$this->place($player, $data, $block->getPosition()->getFloorX(), $block->getPosition()->getFloorY(), $block->getPosition()->getFloorZ())){
            return;
        }
        $held = $player->getInventory()->getItemInHand();
        $player->getInventory()->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
    }

    /**
     * Place the first block adjacent to ($x, $y, $z) in the bucket's
     * direction and start the bucket. False when placement is refused
     * (the bucket is not consumed).
     */
    public function place(Player $player, array $data, int $x, int $y, int $z): bool{
        $world = $player->getWorld();
        if($world->getFolderName() !== (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone")){
            $player->sendMessage("§cGen Buckets can only be used in the Faction Warzone.");
            return false;
        }
        $dir = GenBucketRules::directionVector((string)$data["direction"]);
        if($dir === null){ return false; }
        $target = GenBucketRules::step([$x, $y, $z], $dir);
        $territory = $this->plugin->getFactionTerritory();
        $claim = $territory->claimAt($world->getFolderName(), $target[0] >> 4, $target[2] >> 4);
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        $owner = $claim["owner"] ?? null;
        if($owner !== null && ($faction["faction_id"] ?? null) !== $owner){
            $player->sendMessage("§cThat chunk belongs to another faction.");
            return false;
        }
        // Raid Status (wiki: Raiding, chunk 2): Gen Buckets cannot be used
        // in a claim under Raid Status.
        $raid = $this->plugin->getRaidStatus();
        if($raid !== null && !$raid->canUseGenBucket($world->getFolderName(), $target[0] >> 4, $target[2] >> 4)){
            $player->sendMessage("§cGen Buckets cannot be used here — this claim is under Raid Status.");
            return false;
        }
        if($world->getBlockAt($target[0], $target[1], $target[2])->getTypeId() !== \pocketmine\block\VanillaBlocks::AIR()->getTypeId()){
            $player->sendMessage("§cThe Gen Bucket needs an empty cell " . $data["direction"] . " of that block.");
            return false;
        }
        $world->setBlockAt($target[0], $target[1], $target[2], GenBucketItems::blockFor((string)$data["block"]));
        $this->plugin->getGenBuckets()->place($world->getFolderName(), $target[0], $target[1], $target[2], (string)$data["direction"], (string)$data["block"]);
        $player->sendMessage("§aGen Bucket placed — generating §f" . ucfirst((string)$data["block"]) . "§a " . $data["direction"] . " at 8 blocks/second. Break the tip to stop it.");
        return true;
    }
}
