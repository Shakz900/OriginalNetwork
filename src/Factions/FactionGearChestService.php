<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Economy\ItemCodec;
use pocketmine\item\Item;
use RuntimeException;

/**
 * Faction gear chest — where sets the AI makes are STORED.
 *
 * Storage is real items, not a list: each slot holds one ItemCodec-
 * encoded item (same tech as the /pv vaults), so NBT and enchants
 * survive the round trip. The chest is the faction's shared gear store:
 * AI members put sets they made INTO it, and take sets OUT of it when
 * they need them; the player opens it with /f chest and takes what
 * they want.
 *
 * Where the chest lives: one chest per faction, 54 slots (a double
 * chest). The live layer also places a REAL chest block at the faction
 * home (/f home) the first time the chest is used — opening that block
 * opens this chest (FactionGearChestListener). If the faction has no
 * home set, the chest is virtual-only until a home exists; the items
 * are never lost either way.
 *
 * Full: deposit is refused with a message — the maker keeps the item
 * (or lists it on /ah) instead of it vanishing. Nothing is ever
 * silently dropped.
 *
 * Raids: enemies can loot the chest ONLY while a Raid Status is active
 * on the faction's claim (RaidStatusService, 15 min on TNT entering an
 * enemy claim) — at most RAID_LOOT_MAX items per raid, and only through
 * raidLoot(). Outside Raid Status the chest is safe. This reuses the
 * existing claim/raid rules; there is no second storage system.
 *
 * Pure except for the JSON store; covered by tests/living-world.php.
 */
final class FactionGearChestService{
    /** Double-chest capacity, in slots. */
    public const CAPACITY_SLOTS = 54;
    /** Max items one raid can loot from a chest. */
    public const RAID_LOOT_MAX = 3;

    /** @var array{version: int, chests: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "chests" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["chests"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "chests" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist faction gear chests."); }
    }

    /** @return array<int, array|null> slots 0..53, encoded item or null. */
    public function slots(string $factionId) : array{
        $slots = $this->state["chests"][$factionId]["slots"] ?? null;
        if(!is_array($slots)){
            $slots = array_fill(0, self::CAPACITY_SLOTS, null);
            $this->state["chests"][$factionId] = ["slots" => $slots, "homeChest" => null];
            $this->save();
        }
        return array_slice(array_pad($slots, self::CAPACITY_SLOTS, null), 0, self::CAPACITY_SLOTS);
    }

    public function usedSlots(string $factionId) : int{
        $n = 0;
        foreach($this->slots($factionId) as $slot){ if($slot !== null){ $n++; } }
        return $n;
    }

    public function isFull(string $factionId) : bool{ return $this->usedSlots($factionId) >= self::CAPACITY_SLOTS; }

    /** First free slot index, or null when full. */
    public function firstFreeSlot(string $factionId) : ?int{
        foreach($this->slots($factionId) as $i => $slot){ if($slot === null){ return $i; } }
        return null;
    }

    /** Put a real item into the chest. False when full (item NOT taken). */
    public function deposit(string $factionId, Item $item) : bool{
        if($item->isNull() || $item->getCount() < 1){ return false; }
        $slot = $this->firstFreeSlot($factionId);
        if($slot === null){ return false; }
        $slots = $this->slots($factionId);
        $slots[$slot] = ItemCodec::encode($item);
        $this->state["chests"][$factionId]["slots"] = $slots;
        $this->save();
        return true;
    }

    /** Take the item out of a slot (null when the slot is empty). */
    public function withdraw(string $factionId, int $slot) : ?Item{
        $slots = $this->slots($factionId);
        if($slot < 0 || $slot >= self::CAPACITY_SLOTS || ($slots[$slot] ?? null) === null){ return null; }
        $item = ItemCodec::decode($slots[$slot]);
        $slots[$slot] = null;
        $this->state["chests"][$factionId]["slots"] = $slots;
        $this->save();
        return $item;
    }

    /** All items in the chest, decoded, in slot order. */
    public function contents(string $factionId) : array{
        $out = [];
        foreach($this->slots($factionId) as $i => $raw){
            if($raw === null){ continue; }
            $item = ItemCodec::decode($raw);
            if($item !== null){ $out[$i] = $item; }
        }
        return $out;
    }

    /** Record where the real chest block lives (faction home). */
    public function setHomeChest(string $factionId, string $world, int $x, int $y, int $z) : void{
        $this->slots($factionId);
        $this->state["chests"][$factionId]["homeChest"] = ["world" => $world, "x" => $x, "y" => $y, "z" => $z];
        $this->save();
    }

    public function homeChest(string $factionId) : ?array{
        $this->slots($factionId);
        return $this->state["chests"][$factionId]["homeChest"] ?? null;
    }

    /** Which faction owns the chest block at this position, or null. */
    public function factionAtChestBlock(string $world, int $x, int $y, int $z) : ?string{
        foreach($this->state["chests"] as $fid => $chest){
            $home = $chest["homeChest"] ?? null;
            if(is_array($home) && ($home["world"] ?? "") === $world && (int)($home["x"] ?? -1) === $x && (int)($home["y"] ?? -1) === $y && (int)($home["z"] ?? -1) === $z){
                return (string)$fid;
            }
        }
        return null;
    }

    /**
     * Place the REAL chest block at the faction home (/f home), one
     * block east of the home position, the first time the chest is
     * used. Returns true when a block is now recorded (already placed
     * counts as true). No home set, or home world not loaded: false —
     * the chest stays virtual-only until a home exists, items are
     * never lost. The block is the same storage: right-clicking it
     * opens this chest (FactionGearChestListener).
     */
    public function ensureChestBlock(\Network\Core\Main $plugin, string $factionId) : bool{
        if($this->homeChest($factionId) !== null){ return true; }
        $home = $plugin->getFactionDiplomacy()->homeFor($factionId);
        if($home === null){ return false; }
        $world = $plugin->getServer()->getWorldManager()->getWorldByName((string)($home["world"] ?? ""));
        if($world === null){ return false; }
        $x = (int)floor((float)($home["x"] ?? 0)) + 1;
        $y = (int)floor((float)($home["y"] ?? 0));
        $z = (int)floor((float)($home["z"] ?? 0));
        $world->setBlockAt($x, $y, $z, \pocketmine\block\VanillaBlocks::CHEST());
        $this->setHomeChest($factionId, (string)($home["world"] ?? ""), $x, $y, $z);
        return true;
    }

    /**
     * Open the chest as a real chest window — the gear chest IS the top
     * half of the window, your own inventory along the bottom, drag
     * sets in and out. Every change persists back to the JSON store
     * (on the next tick, and again on close), so a disconnect can
     * never lose a set that was already dragged in. The real chest
     * block at /f home is the same storage (right-clicking it opens
     * this chest); raid looting still goes through raidLoot() only.
     */
    public function openChest(\Network\Core\Main $plugin, \pocketmine\player\Player $player) : void{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou must belong to a faction to use its gear chest."); return; }
        $factionId = (string)$faction["faction_id"];
        $this->ensureChestBlock($plugin, $factionId);
        $inv = new \Network\Core\UI\VirtualInventory(self::CAPACITY_SLOTS, \Network\Core\UI\VirtualWindow::fakePosFor($player), "Faction Gear Chest");
        foreach($this->contents($factionId) as $slot => $item){ $inv->setItem($slot, $item); }
        $service = $this;
        $persistPending = false;
        $inv->onSlot = static function(\pocketmine\player\Player $viewer, int $slot, \pocketmine\item\Item $old, \pocketmine\item\Item $new) use ($service, $plugin, $player, $factionId, $inv, &$persistPending) : bool{
            if($viewer !== $player){ return false; }
            if(!$persistPending){
                $persistPending = true;
                $plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(static function() use ($service, $factionId, $inv, &$persistPending) : void{
                    $persistPending = false;
                    $service->persistWindow($factionId, $inv);
                }), 1);
            }
            return true;
        };
        $inv->onClose = static function(\pocketmine\player\Player $viewer) use ($service, $player, $factionId, $inv) : void{
            if($viewer !== $player){ return; }
            $service->persistWindow($factionId, $inv);
        };
        \Network\Core\UI\VirtualWindow::open($player, $inv);
    }

    /** Write a gear-chest window's current contents back to the JSON store (keeps the homeChest record). */
    public function persistWindow(string $factionId, \Network\Core\UI\VirtualInventory $inv) : void{
        $slots = array_fill(0, self::CAPACITY_SLOTS, null);
        for($slot = 0; $slot < self::CAPACITY_SLOTS; $slot++){
            $item = $inv->getItem($slot);
            if(!$item->isNull()){ $slots[$slot] = \Network\Core\Economy\ItemCodec::encode($item); }
        }
        $homeChest = $this->state["chests"][$factionId]["homeChest"] ?? null;
        $this->state["chests"][$factionId] = ["slots" => $slots, "homeChest" => $homeChest];
        $this->save();
    }

    /**
     * Raid looting: only while a Raid Status is active on the faction's
     * claim, at most RAID_LOOT_MAX items, taken from the lowest slots.
     * Returns the looted items (empty when no raid is active). The
     * caller (live layer) proves the raid with RaidStatusService.
     */
    public function raidLoot(string $factionId, bool $raidStatusActive, int $maxItems = self::RAID_LOOT_MAX) : array{
        if(!$raidStatusActive || $maxItems < 1){ return []; }
        $looted = [];
        $slots = $this->slots($factionId);
        foreach($slots as $i => $raw){
            if(count($looted) >= $maxItems){ break; }
            if($raw === null){ continue; }
            $item = ItemCodec::decode($raw);
            if($item === null){ continue; }
            $slots[$i] = null;
            $looted[] = $item;
        }
        if($looted !== []){
            $this->state["chests"][$factionId]["slots"] = $slots;
            $this->save();
        }
        return $looted;
    }
}
