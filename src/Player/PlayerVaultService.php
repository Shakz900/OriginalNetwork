<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Economy\ItemCodec;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\item\Item;
use pocketmine\player\Player;
use RuntimeException;

/**
 * /pv — personal vaults (per-player persistent storage).
 *
 * Wiki facts (wiki.cosmicpe.me, "Player ranks"): vault access is rank
 * gated — Trainee gets /pv 1, Tier 1 gets 1–3, Tier 2 gets 1–6, Tier 3
 * 1–9, Tier 4 1–12, Tier 5 1–15, Heroic 1–18 (RankService::rankLimits
 * ["pv"]). vaultLimit() enforces that per player; MAX_VAULTS is the
 * absolute cap (the Heroic limit).
 *
 * Each vault is one chest of 27 slots (PLUGIN DEFAULT size). Contents
 * persist in player_vaults.json via the same JsonFileStore pattern as
 * EconomyService. /pv <n> opens a real chest window: drag items in
 * and out, with your own inventory along the bottom.
 */
final class PlayerVaultService{

    public const MAX_VAULTS = 18;
    public const VAULT_SLOTS = 27;

    /** @var array{version: int, vaults: array<string, array<int, array<int, array<string, mixed>>>>} */
    private array $state = ["version" => 1, "vaults" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "player_vaults.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["vaults"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Player vault save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist player vault state."); }
    }

    public static function isValidVault(int $number) : bool{
        return $number >= 1 && $number <= self::MAX_VAULTS;
    }

    /** How many vaults this player's rank unlocks (1–18). */
    public function vaultLimit(Player $player) : int{
        $rank = $this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        return min(self::MAX_VAULTS, max(1, (int)RankService::rankLimits($rank)["pv"]));
    }

    /** True when $number is within this player's rank limit. */
    public function canUseVault(Player $player, int $number) : bool{
        return $number >= 1 && $number <= $this->vaultLimit($player);
    }

    /** First empty slot in a vault (slots are 0-based), or null when full. Pure. */
    public static function firstFreeSlot(array $slots) : ?int{
        for($slot = 0; $slot < self::VAULT_SLOTS; ++$slot){
            if(!isset($slots[$slot])){
                return $slot;
            }
        }
        return null;
    }

    /** @return array<int, Item> slot => item, corrupt entries skipped. */
    public function contents(string $uuid, int $number) : array{
        $raw = $this->state["vaults"][$uuid][$number] ?? [];
        $out = [];
        foreach($raw as $slot => $encoded){
            $item = ItemCodec::decode($encoded);
            if($item !== null){
                $out[(int)$slot] = $item;
            }
        }
        return $out;
    }

    public function usedSlots(string $uuid, int $number) : int{
        return count($this->contents($uuid, $number));
    }

    /**
     * Put $item into vault $number at $slot (AI use — the AI climb
     * writes enchanted pieces back into its own vault). Returns false
     * when the slot is out of range.
     */
    public function setItem(string $uuid, int $number, int $slot, Item $item) : bool{
        if(!self::isValidVault($number) || $slot < 0 || $slot >= self::VAULT_SLOTS){ return false; }
        $this->state["vaults"][$uuid][$number][$slot] = ItemCodec::encode($item);
        $this->save();
        return true;
    }

    /**
     * Take (and remove) the item at $slot of vault $number, or null when
     * the slot is empty/out of range. The AI chat layer uses this to
     * hand a real item to a player who asked for a spare.
     */
    public function takeItem(string $uuid, int $number, int $slot) : ?Item{
        $contents = $this->contents($uuid, $number);
        $item = $contents[$slot] ?? null;
        if($item === null){ return null; }
        unset($this->state["vaults"][$uuid][$number][$slot]);
        $this->save();
        return $item;
    }

    /** Remove whatever is in $slot of vault $number (a destroyed piece leaves the vault empty). */
    public function clearSlot(string $uuid, int $number, int $slot) : void{
        unset($this->state["vaults"][$uuid][$number][$slot]);
        $this->save();
    }

    /**
     * Seed an AI member's vault 1 with the pacing start: a base,
     * un-enchanted LEATHER version of every special set (11 sets x 4
     * pieces = 44 items — spread across vaults 1 and 2, 27 slots each).
     * The pieces carry the set id in NBT and are unbreakable, so they
     * grant the full set bonus — but vanilla defence is NOT bridged
     * (leather 7 total vs diamond 20): the slow-start gap is the
     * pacing, and the climb (enchanting, piece by piece, with real
     * books/rates/XP) closes it. Only seeds vaults that are empty, so
     * a member's earned gear is never overwritten.
     * @param callable(string): array $pieceMaker set id => 4 leather pieces
     */
    public function seedAiVault(string $uuid, callable $pieceMaker) : int{
        $seeded = 0;
        $slot = 0;
        $vault = 1;
        foreach(\Network\Core\Gear\CosmicArmorSetService::allSetNames() as $setId => $name){
            if($this->usedSlots($uuid, 1) > 0 && $seeded === 0){
                // Vault 1 already holds earned gear — never overwrite it.
                return 0;
            }
            foreach($pieceMaker($setId) as $piece){
                if($slot >= self::VAULT_SLOTS){ $slot = 0; $vault++; }
                if($vault > 2){ break 2; }
                if($this->setItem($uuid, $vault, $slot, $piece)){ $seeded++; }
                $slot++;
            }
        }
        if($seeded > 0){
            // One plain bow to build into the canonical god bow
            // (EnchantmentKnowledge::GOD_SETS["bow"] — the screenshot
            // target). The climb works the least-enchanted piece first,
            // so the bow becomes the bow-maker's target immediately.
            $vault2 = $this->contents($uuid, 2);
            for($bowSlot = 0; $bowSlot < self::VAULT_SLOTS; $bowSlot++){
                if(!isset($vault2[$bowSlot])){
                    if($this->setItem($uuid, 2, $bowSlot, \pocketmine\item\VanillaItems::BOW())){ $seeded++; }
                    break;
                }
            }
        }
        return $seeded;
    }

    /** Store the item in the player's hand into vault $number. */
    public function deposit(Player $player, int $number) : void{
        if(!$this->canUseVault($player, $number)){
            $player->sendMessage("§cVaults go from 1 to " . $this->vaultLimit($player) . " at your rank. Usage: /pv <1-" . $this->vaultLimit($player) . ">.");
            return;
        }
        $item = $player->getInventory()->getItemInHand();
        if($item->isNull()){
            $player->sendMessage("§cHold the item you want to store in your hand.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $slots = $this->state["vaults"][$uuid][$number] ?? [];
        $free = self::firstFreeSlot($slots);
        if($free === null){
            $player->sendMessage("§cVault " . $number . " is full (" . self::VAULT_SLOTS . " slots).");
            return;
        }
        $this->state["vaults"][$uuid][$number][$free] = ItemCodec::encode($item);
        $this->save();
        $player->getInventory()->setItemInHand(\pocketmine\block\VanillaBlocks::AIR()->asItem());
        $player->sendMessage("§aStored §f" . $item->getName() . " x" . $item->getCount() . " §ain vault §f" . $number . " §7(slot " . ($free + 1) . ")§a.");
    }

    /** Withdraw one stored stack back into the player's inventory. */
    public function withdraw(Player $player, int $number, int $slot) : void{
        if(!$this->canUseVault($player, $number)){
            $player->sendMessage("§cVaults go from 1 to " . $this->vaultLimit($player) . " at your rank.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $raw = $this->state["vaults"][$uuid][$number][$slot] ?? null;
        if($raw === null){
            $player->sendMessage("§cNothing stored in that slot.");
            return;
        }
        $item = ItemCodec::decode($raw);
        if($item === null){
            unset($this->state["vaults"][$uuid][$number][$slot]);
            $this->save();
            $player->sendMessage("§cThat stored item was corrupt and has been removed.");
            return;
        }
        $leftovers = $player->getInventory()->addItem($item);
        if($leftovers !== []){
            $player->sendMessage("§cYour inventory is full — free a slot first.");
            return;
        }
        unset($this->state["vaults"][$uuid][$number][$slot]);
        $this->save();
        $player->sendMessage("§aWithdrew §f" . $item->getName() . " x" . $item->getCount() . " §afrom vault §f" . $number . "§a.");
    }

    /**
     * /pv <n> — a real chest window now, not a form: the vault IS the
     * top half of the window, the player's own inventory is along
     * the bottom, and items are dragged in and out. Every change
     * persists back to player_vaults.json (on the next tick, and
     * again on close), so a disconnect can never lose an item that
     * was already dragged in.
     */
    public function open(Player $player, int $number) : void{
        if(!$this->canUseVault($player, $number)){
            $player->sendMessage("§cVaults go from 1 to " . $this->vaultLimit($player) . " at your rank. Usage: /pv <1-" . $this->vaultLimit($player) . ">.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $inv = new \Network\Core\UI\VirtualInventory(self::VAULT_SLOTS, \Network\Core\UI\VirtualWindow::fakePosFor($player), "Player Vault " . $number);
        foreach($this->contents($uuid, $number) as $slot => $item){ $inv->setItem($slot, $item); }
        $service = $this;
        $persistPending = false;
        $inv->onSlot = static function(Player $viewer, int $slot, Item $old, Item $new) use ($service, $player, $number, $inv, &$persistPending) : bool{
            if($viewer !== $player){ return false; }
            if(!$persistPending){
                $persistPending = true;
                $service->plugin->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(static function() use ($service, $player, $number, $inv, &$persistPending) : void{
                    $persistPending = false;
                    $service->persistWindow($player->getUniqueId()->toString(), $number, $inv);
                }), 1);
            }
            return true;
        };
        $inv->onClose = static function(Player $viewer) use ($service, $player, $number, $inv) : void{
            if($viewer !== $player){ return; }
            $service->persistWindow($player->getUniqueId()->toString(), $number, $inv);
        };
        \Network\Core\UI\VirtualWindow::open($player, $inv);
    }

    /** Write a vault window's current contents back to the JSON store. */
    public function persistWindow(string $uuid, int $number, \Network\Core\UI\VirtualInventory $inv) : void{
        $new = [];
        for($slot = 0; $slot < self::VAULT_SLOTS; $slot++){
            $item = $inv->getItem($slot);
            if(!$item->isNull()){ $new[$slot] = ItemCodec::encode($item); }
        }
        $this->state["vaults"][$uuid][$number] = $new;
        $this->save();
    }
}
