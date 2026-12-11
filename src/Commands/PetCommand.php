<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\InventoryPetCatalog;
use Network\Core\Player\InventoryPetItems;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /pet — CosmicPE Inventory Pets (wiki.cosmicpe.me/wiki/Inventory_Pets).
 * - /pet list — your pets with levels and cooldowns.
 * - /pet info <pet> — wiki ability, max level, category.
 * - /pet candy — apply the Rare Candy in your hand to the pet in your
 *   other hand's... (held pet: hold the pet, run /pet candy with a Rare
 *   Candy anywhere in your inventory — the candy is consumed only on success).
 * - /pet give <player> <pet> [level] — admin only (crates/events source).
 * Right-click a pet item in hand to use it (InventoryPetListener).
 */
final class PetCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("pet", "CosmicPE Inventory Pets — right-click a pet to use its ability", "/pet [list|info <pet>|candy|give <player> <pet>]");
        $this->setAliases(["pets"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){ $sender->sendMessage("This command is player-only."); return true; }
        $service = $this->plugin->getPets();
        $uuid = $sender->getUniqueId()->toString();
        $sub = strtolower($args[0] ?? "list");
        if($sub === "list"){
            $pets = $service->petsOf($uuid);
            $sender->sendMessage("§d§lYOUR PETS §7— §f" . count($pets) . " / " . InventoryPetCatalog::count());
            if($pets === []){ $sender->sendMessage("§7No pets yet. Pets come from crates and events — right-click one to use it."); return true; }
            foreach($pets as $id => $record){
                $pet = InventoryPetCatalog::get((string)$id);
                if($pet === null){ continue; }
                $cd = $service->cooldownRemaining($uuid, (string)$id);
                $sender->sendMessage("§d" . $pet["name"] . " §7Lv §f" . (int)$record["level"] . "§7/§f" . $pet["max_level"] . " §8| §7" . $pet["category"] . ($cd > 0 ? " §8| §ccooldown " . $cd . "s" : " §8| §aready"));
            }
            return true;
        }
        if($sub === "info"){
            $pet = InventoryPetCatalog::get(strtolower((string)($args[1] ?? "")));
            if($pet === null){ $sender->sendMessage("§cUnknown pet. See §f/pet list §cor §f/pets§c."); return true; }
            $sender->sendMessage("§d§l" . strtoupper($pet["name"]) . " §7— max Lv " . $pet["max_level"] . ", " . $pet["category"]);
            $sender->sendMessage("§f" . $pet["effect"]["detail"]);
            return true;
        }
        if($sub === "candy"){
            $hand = $sender->getInventory()->getItemInHand();
            $petId = InventoryPetItems::petIdOf($hand);
            if($petId === null){ $sender->sendMessage("§cHold a pet in your hand, then run §f/pet candy§c."); return true; }
            $candySlot = null;
            foreach($sender->getInventory()->getContents() as $slot => $item){
                if(InventoryPetItems::isRareCandy($item)){ $candySlot = $slot; break; }
            }
            if($candySlot === null){ $sender->sendMessage("§cYou need a Rare Candy in your inventory."); return true; }
            $result = $service->applyRareCandy($uuid, $petId);
            if(!($result["ok"] ?? false)){
                $error = (string)($result["error"] ?? "unknown");
                $sender->sendMessage($error === "candy_cooldown"
                    ? "§cThat pet already had a Rare Candy in the last 24 hours. Try again in §f" . (int)ceil(((int)($result["retry_in"] ?? 0)) / 3600) . "h§c."
                    : ($error === "max_level" ? "§cThat pet is already max level." : ($error === "cooldown" ? "§cThat pet is on cooldown — candies only work when the pet is ready." : "§cYou cannot use a Rare Candy on that pet.")));
                return true;
            }
            $candy = $sender->getInventory()->getItem($candySlot);
            $candy->setCount($candy->getCount() - 1);
            $sender->getInventory()->setItem($candySlot, $candy);
            $sender->getInventory()->setItemInHand(InventoryPetItems::withLevel($hand, (int)$result["level"]));
            $sender->sendMessage("§d§lRARE CANDY §r§aYour pet is now level §f" . (int)$result["level"] . "§a!");
            return true;
        }
        if($sub === "give"){
            if(!$sender->hasPermission("originalnetwork.admin")){ $sender->sendMessage("§cOnly staff can give pets."); return true; }
            $target = $this->plugin->getServer()->getPlayerExact((string)($args[1] ?? ""));
            $pet = InventoryPetCatalog::get(strtolower((string)($args[2] ?? "")));
            if($target === null || $pet === null){ $sender->sendMessage("§cUsage: /pet give <online-player> <pet>"); return true; }
            $item = InventoryPetItems::makePetItem(strtolower((string)($args[2] ?? "")), 1);
            if($item === null){ $sender->sendMessage("§cThat pet does not exist."); return true; }
            $service->grantPet($target->getUniqueId()->toString(), strtolower((string)($args[2] ?? "")));
            $leftovers = $target->getInventory()->addItem($item);
            foreach($leftovers as $leftover){ $target->getWorld()->dropItem($target->getPosition(), $leftover); }
            $sender->sendMessage("§aGave §f" . $pet["name"] . " Pet §ato §f" . $target->getName() . "§a.");
            return true;
        }
        $sender->sendMessage("§d§lPETS §r§7/pet list §8| §7/pet info <pet> §8| §7/pet candy §8| §7right-click a pet to use it.");
        return true;
    }
}
