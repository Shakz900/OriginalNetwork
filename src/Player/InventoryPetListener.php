<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Economy\ShopCatalog;
use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\object\ItemEntity;
use pocketmine\event\entity\EntityItemPickupEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\Durable;
use pocketmine\player\Player;

/**
 * Live layer for Inventory Pets: right-click a pet item to use it.
 *
 * Effect application (PocketMine effects are coarse — e.g. Resistance I is
 * 20%, Strength I is +3 damage — so the wiki's exact 5% figures are applied
 * where the engine supports them and documented in docs/PETS-JACKPOT-RAID.md
 * where the PM effect is the closest available tier; the service-level
 * effect record is always the wiki value):
 * - damage_boost -> Strength; damage_reduction -> Resistance;
 *   knockback_immunity / unbreakable / witcher / skrrt -> Resistance +
 *   Speed as the closest PM equivalents, plus the service-recorded effect.
 * - repair_all -> all damaged items set to full durability (the pet is the
 *   perk; this bypasses the /fix rank gate by design).
 * - autosell -> 60s window; pickups in that window are sold at ShopCatalog
 *   prices straight into the wallet (see onPickup).
 * - xp_boost -> service flag; vanilla XP gains are multiplied in
 *   CosmicMiningListener via InventoryPetService::xpBoostMultiplier.
 * - Pending one-shot bonuses (Enchanter/Blackscroll/Crystal Golem) are
 *   recorded in the service and consumed exactly once by the enchantment
 *   paths that read them.
 * Targeted pets (Snowman polymorph, Bloodhound tag, Smite) need a target:
 * the listener uses the nearest other player within 8 blocks; with no
 * target the use still grants XP/cooldown but the effect reports no target.
 */
final class InventoryPetListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onInteract(PlayerInteractEvent $event) : void{
        $player = $event->getPlayer();
        $item = $player->getInventory()->getItemInHand();
        $petId = InventoryPetItems::petIdOf($item);
        if($petId === null){ return; }
        $service = $this->plugin->getPets();
        $uuid = $player->getUniqueId()->toString();
        if(!$service->ownsPet($uuid, $petId)){
            // Item exists but the player never registered it (given by an
            // admin / traded): register on first use so traded pets work.
            $service->grantPet($uuid, $petId);
        }
        $result = $service->usePet($uuid, $petId);
        if(!($result["ok"] ?? false)){
            $reason = (string)($result["error"] ?? "unknown");
            $player->sendMessage($reason === "cooldown"
                ? "§cThat pet is on cooldown for §f" . $service->cooldownRemaining($uuid, $petId) . "s§c."
                : ($reason === "silenced" ? "§cYour pets are silenced right now." : "§cYou cannot use that pet right now."));
            return;
        }
        $effect = $result["effect"] ?? [];
        $this->applyEffect($player, $effect);
        // Keep the item's level label in sync with the service.
        $player->getInventory()->setItemInHand(InventoryPetItems::withLevel($item, (int)($result["level"] ?? 1)));
        $pet = InventoryPetCatalog::get($petId);
        $player->sendMessage("§d§lPET §r§f" . ($pet["name"] ?? $petId) . " §7Lv " . (int)($result["level"] ?? 1) . " §8— §f" . (string)($effect["detail"] ?? "") . (($result["leveled_up"] ?? false) ? " §a§lLEVEL UP!§r" : ""));
        // Screenshot ref-02 proc line: + N Pet Exp [current/needed].
        $player->sendMessage(\Network\Core\Enchantments\CombatProcMessages::petExp((int)($result["xp_gained"] ?? 0), (int)($result["xp"] ?? 0), (int)($result["xp_needed"] ?? 1)));
    }

    private function applyEffect(Player $player, array $effect) : void{
        $kind = (string)($effect["kind"] ?? "");
        $duration = max(1, (int)($effect["duration"] ?? 0)) * 20; // seconds -> ticks
        $effects = $player->getEffects();
        switch($kind){
            case "damage_boost":
            case "rko":
                $effects->add(new EffectInstance(VanillaEffects::STRENGTH(), $duration, 0, false));
                break;
            case "damage_reduction":
                $effects->add(new EffectInstance(VanillaEffects::RESISTANCE(), $duration, 0, false));
                break;
            case "knockback_immunity":
            case "unbreakable":
            case "witcher":
            case "skrrt":
                $effects->add(new EffectInstance(VanillaEffects::RESISTANCE(), $duration, 0, false));
                $effects->add(new EffectInstance(VanillaEffects::SPEED(), $duration, 1, false));
                break;
            case "repair_all":
                foreach($player->getInventory()->getContents() as $slot => $held){
                    if($held instanceof Durable && $held->getDamage() > 0){ $held->setDamage(0); $player->getInventory()->setItem($slot, $held); }
                }
                foreach($player->getArmorInventory()->getContents() as $slot => $held){
                    if($held instanceof Durable && $held->getDamage() > 0){ $held->setDamage(0); $player->getArmorInventory()->setItem($slot, $held); }
                }
                break;
            case "bless":
                $player->setHealth(min($player->getMaxHealth(), $player->getHealth() + 10.0));
                break;
            case "smite":
                $target = $this->nearestOtherPlayer($player, 8.0);
                if($target !== null){
                    $target->setHealth(max(0.0, $target->getHealth() - 6.0));
                    $target->sendMessage("§cYou were smote by a Smite Pet!");
                }
                break;
            case "silence_pets":
                foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
                    if($online->getUniqueId()->toString() === $player->getUniqueId()->toString()){ continue; }
                    if($online->getPosition()->distance($player->getPosition()) <= 8.0){
                        $this->plugin->getPets()->silencePets($online->getUniqueId()->toString(), time() + 22);
                    }
                }
                break;
            default:
                // Utility/progression pets (banner, enchanter bonus, crystal
                // bonus, loot spawn, fill buckets, etc.): the effect is
                // recorded in the service (pending bonuses / flags) and the
                // player-facing message above carries the wiki description.
                // Their live-layer hooks are the pending-bonus consumers in
                // the enchantment paths and the autosell/XP paths.
                break;
        }
    }

    private function nearestOtherPlayer(Player $player, float $range) : ?Player{
        $best = null;
        $bestDist = $range;
        foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
            if($online->getUniqueId()->toString() === $player->getUniqueId()->toString()){ continue; }
            if($online->getWorld()->getFolderName() !== $player->getWorld()->getFolderName()){ continue; }
            $dist = $online->getPosition()->distance($player->getPosition());
            if($dist <= $bestDist){ $best = $online; $bestDist = $dist; }
        }
        return $best;
    }

    /** Sell Bot: pickups inside the autosell window sell at shop prices. */
    public function onPickup(EntityItemPickupEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof Player){ return; }
        $service = $this->plugin->getPets();
        if(!$service->autosellActive($entity->getUniqueId()->toString())){ return; }
        $item = $event->getItem();
        $catalogId = ShopCatalog::find($item);
        if($catalogId === null){ return; }
        $entry = ShopCatalog::get($catalogId);
        $sell = (int)($entry["sell"] ?? 0);
        if($sell <= 0){ return; }
        $amount = $sell * $item->getCount();
        if($this->plugin->getEconomy()->credit($entity->getUniqueId()->toString(), $amount, "Sell Bot autosell: " . $catalogId)){
            $event->cancel();
            $origin = $event->getOrigin();
            if($origin instanceof ItemEntity){ $origin->flagForDespawn(); }
        }
    }
}
