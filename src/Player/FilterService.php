<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\JsonFileStore;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\entity\EntityItemPickupEvent;
use pocketmine\event\Listener;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use RuntimeException;

/**
 * /filter — per-player item filter (wiki changelog 2020-07-31: "/filter has
 * been given a visual overhaul as well as some new filter options. You can
 * also create and switch between multiple configurations for different
 * occasions!").
 *
 * The wiki publishes no filter list or mechanics beyond that, so the design
 * is a PLUGIN DEFAULT: each player has named filter configurations (default
 * "default"); the active configuration lists item type ids that are never
 * picked up. A blocked drop stays on the ground for everyone else. The
 * filter is enforced in EntityItemPickupEvent, so it applies to every
 * pickup — mining drops, mob drops, envoy chests — not just one source.
 *
 * (Axolotl 5.51.3 removed InventoryPickupItemEvent; EntityItemPickupEvent
 * is its replacement: getEntity() is the collector, getItem() is the Item
 * itself rather than an ItemEntity.)
 *
 * Persistence: item_filters.json in the data folder (same JsonFileStore
 * pattern as the vaults/AH). The service takes a data folder, not Main,
 * so the pure state logic is unit-testable without a server.
 */
final class FilterService implements Listener{

    public const DEFAULT_CONFIG = "default";
    /** PLUGIN DEFAULT: at most 8 named configurations per player. */
    public const MAX_CONFIGS = 8;
    /** PLUGIN DEFAULT: at most 64 blocked item types per configuration. */
    public const MAX_BLOCKED_PER_CONFIG = 64;

    /** @var array{version: int, players: array<string, array{enabled: bool, active: string, configs: array<string, array<int, int>}>} */
    private array $state = ["version" => 1, "players" => []];
    private string $path;

    public function __construct(string $dataFolder){
        $this->path = rtrim($dataFolder, "/") . "/item_filters.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string) file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["players"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save();
            return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist item filter state."); }
    }

    private function entry(string $uuid) : array{
        return $this->state["players"][$uuid] ?? ["enabled" => true, "active" => self::DEFAULT_CONFIG, "configs" => [self::DEFAULT_CONFIG => []]];
    }

    private function putEntry(string $uuid, array $entry) : void{
        $this->state["players"][$uuid] = $entry;
        $this->save();
    }

    /** Filter master switch for a player (on by default once they touch /filter). */
    public function isEnabled(string $uuid) : bool{
        return (bool) ($this->entry($uuid)["enabled"] ?? true);
    }

    public function setEnabled(string $uuid, bool $enabled) : void{
        $entry = $this->entry($uuid);
        $entry["enabled"] = $enabled;
        $this->putEntry($uuid, $entry);
    }

    /** Name of the player's active configuration. */
    public function activeConfig(string $uuid) : string{
        return (string) ($this->entry($uuid)["active"] ?? self::DEFAULT_CONFIG);
    }

    /** Configuration names the player has. */
    public function configNames(string $uuid) : array{
        return array_keys($this->entry($uuid)["configs"] ?? [self::DEFAULT_CONFIG => []]);
    }

    /** Blocked item type ids in the player's active configuration. */
    public function blockedTypeIds(string $uuid) : array{
        $entry = $this->entry($uuid);
        $active = (string) ($entry["active"] ?? self::DEFAULT_CONFIG);
        return array_values(array_map("intval", $entry["configs"][$active] ?? []));
    }

    /** True when this item type id is blocked by the player's active filter (and the filter is on). */
    public function isBlocked(string $uuid, int $typeId) : bool{
        if(!$this->isEnabled($uuid)){ return false; }
        return in_array($typeId, $this->blockedTypeIds($uuid), true);
    }

    /**
     * Toggle one item type in the active configuration. Returns the new
     * blocked state (true = now blocked). False when the config is full.
     */
    public function toggleType(string $uuid, int $typeId) : bool{
        $entry = $this->entry($uuid);
        $active = (string) ($entry["active"] ?? self::DEFAULT_CONFIG);
        $list = array_values(array_map("intval", $entry["configs"][$active] ?? []));
        $pos = array_search($typeId, $list, true);
        if($pos !== false){
            unset($list[$pos]);
            $entry["configs"][$active] = array_values($list);
            $this->putEntry($uuid, $entry);
            return false;
        }
        if(count($list) >= self::MAX_BLOCKED_PER_CONFIG){ return false; }
        $list[] = $typeId;
        $entry["configs"][$active] = $list;
        $this->putEntry($uuid, $entry);
        return true;
    }

    public function addType(string $uuid, int $typeId) : bool{
        if($this->isBlocked($uuid, $typeId)){ return true; }
        return $this->toggleType($uuid, $typeId);
    }

    public function removeType(string $uuid, int $typeId) : bool{
        if(!$this->isBlocked($uuid, $typeId)){ return true; }
        $this->toggleType($uuid, $typeId);
        return true;
    }

    /** Create a named configuration (empty). False when the name is invalid, taken, or the cap is hit. */
    public function createConfig(string $uuid, string $name) : bool{
        $name = strtolower(trim($name));
        if($name === "" || !preg_match('/^[a-z0-9 _-]{1,24}$/', $name)){ return false; }
        $entry = $this->entry($uuid);
        $configs = $entry["configs"] ?? [];
        if(isset($configs[$name]) || count($configs) >= self::MAX_CONFIGS){ return false; }
        $configs[$name] = [];
        $entry["configs"] = $configs;
        $this->putEntry($uuid, $entry);
        return true;
    }

    /** Switch the active configuration. False when it does not exist. */
    public function useConfig(string $uuid, string $name) : bool{
        $name = strtolower(trim($name));
        $entry = $this->entry($uuid);
        if(!isset($entry["configs"][$name])){ return false; }
        $entry["active"] = $name;
        $this->putEntry($uuid, $entry);
        return true;
    }

    /** Empty the active configuration (unblocks everything in it). */
    public function clearActiveConfig(string $uuid) : void{
        $entry = $this->entry($uuid);
        $active = (string) ($entry["active"] ?? self::DEFAULT_CONFIG);
        $entry["configs"][$active] = [];
        $this->putEntry($uuid, $entry);
    }

    /**
     * Common filterable items for the /filter form: label => item type id.
     * Built at runtime from VanillaBlocks/VanillaItems so the ids are
     * always the server's real ones.
     *
     * @return array<string, int>
     */
    /** The filterable items: label => display item (the menu shows the real item). */
    private static function filterableSources() : array{
        $blocks = [
            "Cobblestone" => VanillaBlocks::COBBLESTONE(),
            "Stone" => VanillaBlocks::STONE(),
            "Dirt" => VanillaBlocks::DIRT(),
            "Gravel" => VanillaBlocks::GRAVEL(),
            "Sand" => VanillaBlocks::SAND(),
            "Andesite" => VanillaBlocks::ANDESITE(),
            "Diorite" => VanillaBlocks::DIORITE(),
            "Granite" => VanillaBlocks::GRANITE(),
            "Oak Log" => VanillaBlocks::OAK_LOG(),
            "Oak Planks" => VanillaBlocks::OAK_PLANKS(),
            "Glass" => VanillaBlocks::GLASS(),
            "Netherrack" => VanillaBlocks::NETHERRACK(),
            "End Stone" => VanillaBlocks::END_STONE(),
            "Obsidian" => VanillaBlocks::OBSIDIAN(),
        ];
        $items = [];
        foreach($blocks as $label => $block){ $items[$label] = $block->asItem(); }
        $vanilla = [
            "Rotten Flesh" => VanillaItems::ROTTEN_FLESH(),
            "Bone" => VanillaItems::BONE(),
            "String" => VanillaItems::STRING(),
            "Spider Eye" => VanillaItems::SPIDER_EYE(),
            "Gunpowder" => VanillaItems::GUNPOWDER(),
            "Arrow" => VanillaItems::ARROW(),
            "Wheat Seeds" => VanillaItems::WHEAT_SEEDS(),
            "Stick" => VanillaItems::STICK(),
            "Ender Pearl" => VanillaItems::ENDER_PEARL(),
            "Diamond" => VanillaItems::DIAMOND(),
            "Gold Ingot" => VanillaItems::GOLD_INGOT(),
            "Iron Ingot" => VanillaItems::IRON_INGOT(),
        ];
        foreach($vanilla as $label => $item){ $items[$label] = $item; }
        return $items;
    }

    public static function filterableItems() : array{
        $items = [];
        foreach(self::filterableSources() as $label => $item){
            $items[$label] = $item->getTypeId();
        }
        return $items;
    }

    /** Resolve a /filter add/remove name to a type id (label match, case-insensitive). */
    public static function resolveTypeId(string $name) : ?int{
        $name = strtolower(trim($name));
        foreach(self::filterableItems() as $label => $typeId){
            if(strtolower($label) === $name || strtolower(str_replace(" ", "_", $label)) === $name){
                return $typeId;
            }
        }
        return null;
    }

    /**
     * The enforcement point: a blocked drop is never picked up — it stays
     * on the ground for anyone else. Cancelling the event leaves the item
     * entity in the world.
     */
    public function onInventoryPickup(EntityItemPickupEvent $event) : void{
        $player = $event->getEntity();
        if(!$player instanceof Player){ return; }
        $item = $event->getItem();
        if($this->isBlocked($player->getUniqueId()->toString(), $item->getTypeId())){
            $event->cancel();
        }
    }

    /** /filter menu: toggle the common items, flip the master switch — an inventory GUI now, one real item per toggle. */
    public function openForm(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $blocked = $this->blockedTypeIds($uuid);
        $entries = [];
        $toggleItem = \Network\Core\UI\VirtualGlass::pane($this->isEnabled($uuid) ? \pocketmine\block\utils\DyeColor::LIME() : \pocketmine\block\utils\DyeColor::RED(), $this->isEnabled($uuid) ? "§aFilter: ON" : "§cFilter: OFF", ["§7Active config: §f" . $this->activeConfig($uuid) . " §8(" . count($blocked) . " blocked)", "§7Configs: §f" . implode(", ", $this->configNames($uuid)), "§7Click to turn " . ($this->isEnabled($uuid) ? "off" : "on") . "."]);
        $entries[] = ["item" => $toggleItem, "action" => function(Player $p) : void{
            $uuid = $p->getUniqueId()->toString();
            $this->setEnabled($uuid, !$this->isEnabled($uuid));
            $p->sendMessage("§bItem Filter §8>> §eFilter is now §f" . ($this->isEnabled($uuid) ? "ON" : "OFF") . "§e.");
            $this->openForm($p);
        }];
        foreach(self::filterableSources() as $label => $item){
            $typeId = $item->getTypeId();
            $isBlocked = in_array($typeId, $blocked, true);
            $display = clone $item;
            $display->setCustomName(($isBlocked ? "§c✕ §f" : "§a✓ §f") . $label);
            $display->setLore([$isBlocked ? "§8Blocked — stays on the ground, anyone else can pick it up." : "§8Picked up.", "§7Click to " . ($isBlocked ? "unblock" : "block") . "."]);
            $entries[] = ["item" => $display, "action" => function(Player $p) use ($typeId) : void{
                $uuid = $p->getUniqueId()->toString();
                $nowBlocked = $this->toggleType($uuid, $typeId);
                $p->sendMessage("§bItem Filter §8>> §e" . ($nowBlocked ? "Blocked" : "Unblocked") . " §f" . $this->labelFor($typeId) . "§e.");
                $this->openForm($p);
            }];
        }
        \Network\Core\UI\VirtualMenu::open($player, "§l§bITEM FILTER", $entries);
    }

    private function labelFor(int $typeId) : string{
        foreach(self::filterableItems() as $label => $id){
            if($id === $typeId){ return $label; }
        }
        return "item #" . $typeId;
    }
}
