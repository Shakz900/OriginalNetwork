<?php
declare(strict_types=1);

namespace Network\Core\UI;

use pocketmine\inventory\SimpleInventory;
use pocketmine\math\Vector3;

/**
 * A virtual chest inventory — the top half of an inventory GUI
 * (trade box, shop page, AH browser, menu). It exists only for one
 * viewer: the server never places a chest block for it. The client is
 * shown a fake chest block at $fakeBlockPos (sent only to the viewer
 * by VirtualWindow) so the window opens as a real chest screen, with
 * the player's own inventory along the bottom — drag-and-drop works
 * exactly like a chest, because to the client it IS a chest.
 *
 * Bedrock reality (verified against Axolotl-PM 5.51.3, not assumed):
 * Player::setCurrentWindow() routes through the network session's
 * InventoryManager, whose only built-in container-open callback
 * (createContainerOpen) returns packets ONLY for BlockInventory
 * instances — a bare SimpleInventory throws "Unsupported inventory
 * type". Plugins may register extra container-open callbacks via
 * InventoryManager::getContainerOpenCallbacks()->add(...), and that
 * is what VirtualWindow does for this class: it answers with a
 * ContainerOpenPacket::blockInv(CONTAINER, fake position). This is
 * the same pattern InvMenu uses (GPL-3.0 — NOT copied; this is our
 * own implementation from the protocol, see
 * docs/ATTRIBUTION-2026-12-11.md).
 *
 * $onSlot is called for every slot change the viewer makes in this
 * inventory: fn(Player $viewer, int $slot, Item $old, Item $new): bool
 * — return false to reject the move (the transaction is cancelled).
 * $onClose is called when the window closes for any reason (Esc,
 * disconnect, server close): fn(Player $viewer): void.
 */
final class VirtualInventory extends SimpleInventory{
    /** @var callable|null */
    public $onSlot = null;
    /** @var callable|null */
    public $onClose = null;

    public function __construct(
        int $size,
        private Vector3 $fakeBlockPos,
        private string $title = "",
    ){
        parent::__construct($size);
    }

    public function fakeBlockPos() : Vector3{ return $this->fakeBlockPos; }
    public function title() : string{ return $this->title; }
}
