<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Gear\CosmicSoulTrinketCatalog;
use Network\Core\Gear\CosmicTrinketState;
use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\player\Player;
use Closure;

/**
 * Right-click use of soul trinkets (wiki: Utility Items — Trinkets & PvP).
 *
 * Soul costs are paid from the player's Soul Gems via
 * CosmicEnchantItemCodec::consumeSoulCharges; cooldowns are tracked in
 * CosmicTrinketState (shared with the combat listener for forcefields).
 *
 * Soul Pearl is not consumed by the throw: the vanilla throw pops one
 * pearl, so this listener refunds one pearl on launch after deducting 5
 * souls. Escapist Pearls throw like normal pearls (PMMP pearls already
 * pass through string/cobweb/players); the wiki's faction-claim
 * restriction (only works in premium claims) is NOT enforced — no claim
 * API is consulted here.
 */
final class CosmicTrinketListener implements Listener{
    private CosmicTrinketState $state;
    /** @var array<string, int> playerUuid => unix time a soul pearl throw was armed */
    private array $soulPearlArmed = [];

    public function __construct(private Main $plugin, ?CosmicTrinketState $state = null){
        $this->state = $state ?? CosmicTrinketState::shared();
    }

    /**
     * Right-click a block with a trinket. (Axolotl 5.51.3: PlayerInteractEvent
     * only fires for block clicks; air clicks arrive as PlayerItemUseEvent
     * — see onTrinketUseAir. Both halves share handleUse below.)
     */
    public function onTrinketUse(PlayerInteractEvent $event): void{
        $action = $event->getAction();
        if($action !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $this->handleUse($event->getPlayer(), $event->getItem(), static function() use ($event) : void{
            $event->cancel();
            $event->setUseItem(false);
        });
    }

    /** Right-click air with a trinket (PlayerItemUseEvent in Axolotl 5.51.3). */
    public function onTrinketUseAir(PlayerItemUseEvent $event): void{
        $this->handleUse($event->getPlayer(), $event->getItem(), static function() use ($event) : void{
            $event->cancel();
        });
    }

    /** Shared trinket activation. $preventUse stops the vanilla item use. */
    private function handleUse(Player $player, Item $item, Closure $preventUse): void{
        $trinket = CosmicEnchantItemCodec::readTrinket($item);
        if($trinket === null){ return; }
        $uuid = $player->getUniqueId()->toString();
        $now = time();

        // Pearls throw with vanilla behaviour; the soul cost is settled on launch.
        if($trinket === "soul_pearl"){
            $cost = (int)(CosmicSoulTrinketCatalog::get("soul_pearl")["soulCost"] ?? 5);
            if(CosmicEnchantItemCodec::totalSoulCharges($player) < $cost){
                $preventUse();
                $player->sendMessage("§cSoul Pearl needs " . $cost . " souls in a Soul Gem.");
                return;
            }
            $this->soulPearlArmed[$uuid] = $now;
            return;
        }
        if($trinket === "escapist_pearl"){ return; }

        $preventUse();
        $def = CosmicSoulTrinketCatalog::get($trinket);
        if($def === null){ return; }
        $remaining = $this->state->cooldownRemaining($uuid, $trinket, $now);
        if($remaining > 0){
            $player->sendMessage("§c" . $def["name"] . " is on cooldown for " . $remaining . "s.");
            return;
        }
        $cost = (int)($def["soulCost"] ?? 0);
        if($cost > 0 && !CosmicEnchantItemCodec::consumeSoulCharges($player, $cost)){
            $player->sendMessage("§c" . $def["name"] . " needs " . $cost . " souls in a Soul Gem.");
            return;
        }
        $this->state->use($uuid, $trinket, $now);
        switch($trinket){
            case "forcefield":
                $this->state->activateForcefield($uuid, $now);
                $player->sendMessage("§bAnti Projectile Forcefield active §7(-50% projectile damage for 15s).");
                break;
            case "tombstone":
                $hit = 0;
                foreach($player->getWorld()->getPlayers() as $other){
                    if($other === $player){ continue; }
                    // Wiki (Stronghold): Infernal owners are immune to
                    // Tombstone — the freeze/silence skips them.
                    if($other instanceof Player && $this->plugin->getFactionStrongholds()->hasPerkForPlayer($other, "infernal_tombstone_immune")){ continue; }
                    if($other->getPosition()->distance($player->getPosition()) > CosmicSoulTrinketCatalog::TOMBSTONE_RADIUS){ continue; }
                    $other->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(), CosmicSoulTrinketCatalog::TOMBSTONE_FREEZE_SECONDS * 20, 3, false));
                    CosmicEnchantDispatcher::silence(CosmicEnchantDispatcher::entityKey($other), CosmicSoulTrinketCatalog::TOMBSTONE_FREEZE_SECONDS);
                    $hit++;
                }
                $player->sendMessage("§5Haunted Tombstone §7froze and silenced " . $hit . " enemies.");
                break;
            case "soul_anvil":
                $repaired = 0;
                $armor = $player->getArmorInventory();
                foreach(["getHelmet" => "setHelmet", "getChestplate" => "setChestplate", "getLeggings" => "setLeggings", "getBoots" => "setBoots"] as $get => $set){
                    $piece = $armor->$get();
                    if($piece instanceof Durable && $piece->getDamage() > 0){
                        $piece->setDamage(max(0, $piece->getDamage() - (int)ceil($piece->getMaxDurability() * 0.10)));
                        $armor->$set($piece);
                        $repaired++;
                    }
                }
                $player->sendMessage("§dSoul Anvil §7repaired " . $repaired . " armor pieces by 10% durability.");
                break;
            case "battlestaff":
                // Revenge of Yijki: shockwave around the caster. PLUGIN
                // DEFAULT radius/damage — the wiki names the effect only.
                $hit = 0;
                foreach($player->getWorld()->getPlayers() as $other){
                    if($other === $player){ continue; }
                    if($other->getPosition()->distance($player->getPosition()) > CosmicSoulTrinketCatalog::BATTLESTAFF_RADIUS){ continue; }
                    $other->attack(new \pocketmine\event\entity\EntityDamageEvent($other, \pocketmine\event\entity\EntityDamageEvent::CAUSE_MAGIC, CosmicSoulTrinketCatalog::BATTLESTAFF_DAMAGE));
                    $other->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(), 60, 1, false));
                    $hit++;
                }
                $player->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(), 100, 0, false));
                $player->sendMessage("§5Battlestaff of Yijki §7— Revenge of Yijki struck " . $hit . " enemies.");
                break;
            case "emp":
                $tagged = 0;
                foreach($player->getWorld()->getPlayers() as $other){
                    if($other === $player){ continue; }
                    $pos = $other->getPosition();
                    $here = $player->getPosition();
                    if(abs($pos->x - $here->x) > CosmicSoulTrinketCatalog::EMP_RADIUS_XZ || abs($pos->z - $here->z) > CosmicSoulTrinketCatalog::EMP_RADIUS_XZ || abs($pos->y - $here->y) > CosmicSoulTrinketCatalog::EMP_RADIUS_Y){ continue; }
                    $otherUuid = $other->getUniqueId()->toString();
                    if($this->state->isEmpImmune($otherUuid, $now)){ continue; }
                    $this->state->applyEmp($otherUuid, $now);
                    $other->sendMessage("§cEMP Pulse §7— you have been combat tagged!");
                    $tagged++;
                }
                $player->sendMessage("§cEMP Pulse §7combat tagged " . $tagged . " players.");
                break;
        }
    }

    public function onPearlLaunch(ProjectileLaunchEvent $event): void{
        $entity = $event->getEntity();
        if(!$entity instanceof EnderPearl){ return; }
        $owner = $entity->getOwningEntity();
        if(!$owner instanceof Player){ return; }
        $uuid = $owner->getUniqueId()->toString();
        $armedAt = $this->soulPearlArmed[$uuid] ?? 0;
        if($armedAt === 0 || time() - $armedAt > 2){
            unset($this->soulPearlArmed[$uuid]);
            return;
        }
        unset($this->soulPearlArmed[$uuid]);
        $cost = (int)(CosmicSoulTrinketCatalog::get("soul_pearl")["soulCost"] ?? 5);
        if(!CosmicEnchantItemCodec::consumeSoulCharges($owner, $cost)){
            $event->cancel();
            foreach($owner->getInventory()->addItem(CosmicEnchantItemCodec::makeSoulPearl()) as $leftover){
                $owner->getWorld()->dropItem($owner->getPosition(), $leftover);
            }
            $owner->sendMessage("§cSoul Pearl needs " . $cost . " souls in a Soul Gem.");
            return;
        }
        // The vanilla throw consumed one pearl; refund it — a Soul Pearl
        // costs souls instead of being consumed (wiki: Utility Items).
        foreach($owner->getInventory()->addItem(CosmicEnchantItemCodec::makeSoulPearl()) as $leftover){
            $owner->getWorld()->dropItem($owner->getPosition(), $leftover);
        }
    }
}
