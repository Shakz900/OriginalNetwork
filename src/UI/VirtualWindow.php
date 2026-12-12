<?php
declare(strict_types=1);

namespace Network\Core\UI;

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\player\Player;

/**
 * Opens and closes virtual chest windows (VirtualInventory) for one
 * viewer at a time. Own implementation of the InvMenu pattern
 * (GPL-3.0 — NOT copied; built from the Axolotl-PM 5.51.3 protocol):
 *
 * 1. The viewer's network session gets a container-open callback for
 *    VirtualInventory (registered once per player, the first time a
 *    virtual window opens for them). The callback answers with a
 *    ContainerOpenPacket::blockInv(CONTAINER, fake position) — the
 *    client renders a chest window anchored at that block.
 * 2. The fake chest block is sent to the viewer ONLY, at a position
 *    two blocks under their feet (their own chunk, always loaded, out
 *    of sight). The real world is never touched.
 * 3. Player::setCurrentWindow($inv) opens it; the player's own
 *    inventory shows along the bottom, drag-and-drop works, and
 *    InventoryTransactionEvent carries the moves (routed by
 *    VirtualWindowListener).
 * 4. On close, the real block at the fake position is re-sent to the
 *    viewer so their client never keeps a ghost chest.
 *
 * A window is 27 slots (single chest) or 54 (double chest). The title
 * is shown by the client as the window name — it is set on the
 * inventory's fake tile data via the container-open packet? No: Bedrock
 * chest windows take their title from the block's name tag, which a
 * fake block has none of — so the title is recorded on the inventory
 * for our own bookkeeping and shown in the window's first-slot lore
 * where a screen needs it. (Plugin limitation, recorded honestly:
 * Axolotl 5.51.3 has no API to name a virtual chest window.)
 */
final class VirtualWindow{
    /** @var array<string, true> player UUIDs whose session already has our callback. */
    private static array $callbackRegistered = [];

    /**
     * Fake block position for a viewer: two blocks under their feet.
     * Public so tests can assert it is below the player, never in view.
     */
    public static function fakePosFor(Player $player) : Vector3{
        $pos = $player->getPosition();
        return new Vector3((int)floor($pos->x), (int)floor($pos->y) - 2, (int)floor($pos->z));
    }

    /** Open a virtual inventory for the viewer. Returns false when the window could not open. */
    public static function open(Player $player, VirtualInventory $inv) : bool{
        $session = $player->getNetworkSession();
        $manager = $session->getInvManager();
        if($manager === null){ return false; }
        $uuid = $player->getUniqueId()->toString();
        if(!isset(self::$callbackRegistered[$uuid])){
            $manager->getContainerOpenCallbacks()->add(static function(int $windowId, \pocketmine\inventory\Inventory $inventory) : ?array{
                if(!$inventory instanceof VirtualInventory){ return null; }
                return [ContainerOpenPacket::blockInv($windowId, WindowTypes::CONTAINER, BlockPosition::fromVector3($inventory->fakeBlockPos()))];
            });
            self::$callbackRegistered[$uuid] = true;
        }
        // Fake chest block, viewer-only, at the fake position.
        $fakePos = BlockPosition::fromVector3($inv->fakeBlockPos());
        $player->getNetworkSession()->sendDataPacket(UpdateBlockPacket::create(
            $fakePos,
            VanillaBlocks::CHEST()->getStateId(),
            UpdateBlockPacket::FLAG_NONE,
            UpdateBlockPacket::DATA_LAYER_NORMAL
        ));
        if(!$player->setCurrentWindow($inv)){
            self::restoreFakeBlock($player, $inv);
            return false;
        }
        return true;
    }

    /** Close the viewer's current virtual window (if it is one) and restore the fake block. */
    public static function close(Player $player) : void{
        $current = $player->getCurrentWindow();
        if($current instanceof VirtualInventory){
            self::restoreFakeBlock($player, $current);
        }
        $player->removeCurrentWindow();
    }

    /** Re-send the real block at the fake position so no ghost chest remains. */
    public static function restoreFakeBlock(Player $player, VirtualInventory $inv) : void{
        $pos = $inv->fakeBlockPos();
        $world = $player->getWorld();
        $real = $world->getBlockAt((int)$pos->x, (int)$pos->y, (int)$pos->z);
        $player->getNetworkSession()->sendDataPacket(UpdateBlockPacket::create(
            BlockPosition::fromVector3($pos),
            $real->getStateId(),
            UpdateBlockPacket::FLAG_NONE,
            UpdateBlockPacket::DATA_LAYER_NORMAL
        ));
    }
}
