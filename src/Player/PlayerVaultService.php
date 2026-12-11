<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Economy\ItemCodec;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use Network\Core\UI\MenuForm;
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
 * EconomyService. /pv <n> opens a form: tap a stored item to withdraw it,
 * or tap "Deposit item in hand" to store the held stack.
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

    /** /pv <n> form: tap an item to withdraw it, or deposit the held stack. */
    public function open(Player $player, int $number) : void{
        if(!$this->canUseVault($player, $number)){
            $player->sendMessage("§cVaults go from 1 to " . $this->vaultLimit($player) . " at your rank. Usage: /pv <1-" . $this->vaultLimit($player) . ">.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $contents = $this->contents($uuid, $number);
        $buttons = [];
        $slots = [];
        ksort($contents);
        foreach($contents as $slot => $item){
            $buttons[] = "§f" . $item->getName() . " x" . $item->getCount() . " §8(slot " . ($slot + 1) . ")";
            $slots[] = $slot;
        }
        $hand = $player->getInventory()->getItemInHand();
        $depositIndex = count($buttons);
        $buttons[] = $hand->isNull()
            ? "§8Deposit item in hand §7(hold an item first)"
            : "§aDeposit: §f" . $hand->getName() . " x" . $hand->getCount();
        $used = count($contents);
        $limit = $this->vaultLimit($player);
        $player->sendForm(new MenuForm(
            "§l§bPLAYER VAULT " . $number,
            "§7Vault " . $number . " of " . $limit . " — §f" . $used . " / " . self::VAULT_SLOTS . " slots used.\n§7Tap a stored item to withdraw it.",
            $buttons,
            function(Player $p, int $choice) use ($number, $slots, $depositIndex) : void{
                if($choice === $depositIndex){
                    $this->deposit($p, $number);
                    return;
                }
                if(isset($slots[$choice])){
                    $this->withdraw($p, $number, $slots[$choice]);
                }
            }
        ));
    }
}
