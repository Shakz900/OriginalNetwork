<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Gear\CosmicBuffResolver;
use Network\Core\Gear\CosmicGearCombat;
use Network\Core\Gear\CosmicTitanAttributeCatalog;
use Network\Core\Gear\CosmicTitanState;
use Network\Core\Gear\CosmicTrinketState;
use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\projectile\Arrow;
use pocketmine\entity\projectile\Projectile;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Listener;
use pocketmine\item\Axe;
use pocketmine\item\Bow;
use pocketmine\item\Pickaxe;
use pocketmine\item\Sword;
use pocketmine\player\Player;

/**
 * Applies Item Mods, Masks and Titan Attributes in combat.
 *
 * Runs alongside CosmicCombatListener; multipliers compose
 * multiplicatively with set bonuses and enchant procs. Only the flat,
 * unconditional numbers from the wiki catalogues are applied here —
 * conditional / proc / pet / soul-mode abilities stay data-only in the
 * catalogues (see CosmicItemModCatalog / CosmicMaskCatalog).
 *
 * Titan hooks that exist here: Atlas (banked damage release), Prometheus
 * (multiplier from hits taken), Ouranos (AoE splash, allies excluded),
 * Eos (ally detection — a share of damage dealt heals nearby allies
 * instead of hurting the target) and Kronos (Rage stacks built from
 * landed hits, partially retained when the holder takes damage).
 * Stronghold perks (Infernal +15% vs heroic armour, Abyssal Monopoly
 * negation) and outpost-tier damage buffs (Trainee +10% vs heroic armour,
 * Hero +10% Soul Enchant damage) are applied here too, as is the wiki
 * 16 HP damage of tiered-outpost monsters.
 */
final class CosmicGearCombatListener implements Listener{
    private CosmicTitanState $titanState;
    /** @var array<string,int> mask-proc chat throttle per attacker */
    private array $maskProcUntil = [];

    public function __construct(private ?Main $plugin = null, ?CosmicTitanState $titanState = null){
        $this->titanState = $titanState ?? new CosmicTitanState();
    }

    /** True when any worn armour piece is flagged heroic armour. */
    private static function wearsHeroicArmor(Human $player): bool{
        foreach($player->getArmorInventory()->getContents() as $piece){
            if(CosmicEnchantItemCodec::isHeroicArmor($piece)){ return true; }
        }
        return false;
    }

    /** True when the held weapon carries any soul-tier enchant. */
    private function heldHasSoulEnchant(mixed $held): bool{
        if($this->plugin === null){ return false; }
        foreach(CosmicEnchantItemCodec::readItem($held) as $id => $level){
            $definition = $this->plugin->getEnchantments()->get($id);
            if($definition !== null && $definition->tier === EnchantmentTier::SOUL){ return true; }
        }
        return false;
    }

    /**
     * Eos ally detection: same faction, or an allied/truce diplomacy
     * relation. Factionless players have no allies.
     */
    private function isAlly(Player $player, Player $other): bool{
        if($this->plugin === null || $player === $other){ return false; }
        $database = $this->plugin->getDatabase();
        $a = $database->getFactionForPlayer($player->getUniqueId()->toString());
        $b = $database->getFactionForPlayer($other->getUniqueId()->toString());
        if($a === null || $b === null){ return false; }
        $aId = (string)$a["faction_id"];
        $bId = (string)$b["faction_id"];
        if($aId === $bId){ return true; }
        return in_array($this->plugin->getFactionDiplomacy()->relation($aId, $bId), ["ally", "truce"], true);
    }

    /** @return Player[] living allies of $player within $radius blocks. */
    private function nearbyAllies(Player $player, float $radius): array{
        $allies = [];
        foreach($player->getWorld()->getPlayers() as $other){
            if($other === $player || !$other->isAlive()){ continue; }
            if($other->getPosition()->distanceSquared($player->getPosition()) > $radius * $radius){ continue; }
            if($this->isAlly($player, $other)){ $allies[] = $other; }
        }
        return $allies;
    }

    /** @return string[] */
    private static function armorMods(Human $player): array{
        $mods = [];
        foreach($player->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItemMods($piece) as $id){ $mods[] = $id; }
        }
        return $mods;
    }

    /** @return string[] */
    private static function helmetMasks(Human $player): array{
        return CosmicEnchantItemCodec::readMasks($player->getArmorInventory()->getHelmet());
    }

    private static function weaponKind(mixed $held): string{
        if($held instanceof Sword){ return "sword"; }
        if($held instanceof Axe){ return "axe"; }
        if($held instanceof Bow){ return "bow"; }
        if($held instanceof Pickaxe){ return "pickaxe"; }
        return "other";
    }

    public function onPlayerDamage(EntityDamageByEntityEvent $event): void{
        if($event->isCancelled()){ return; }
        $victim = $event->getEntity();
        if(!$victim instanceof Living){ return; }
        $damager = $event->getDamager();
        $attacker = $damager instanceof Human ? $damager : ($damager instanceof Arrow && $damager->getOwningEntity() instanceof Human ? $damager->getOwningEntity() : null);
        $now = time();

        // Wiki (Outpost): tiered-outpost monsters deal 16 HP damage.
        if($this->plugin !== null && $damager instanceof Living){
            $monsterDamage = $this->plugin->getFactionOutposts()->monsterDamageForEntity($damager->getId());
            if($monsterDamage !== null){ $event->setBaseDamage($monsterDamage); }
        }

        // Prometheus counts damage events taken since the victim's last attack.
        if($victim instanceof Human && $attacker instanceof Human && $victim !== $attacker){
            $this->titanState->recordHitTaken($victim->getUniqueId()->toString(), $now);
        }

        if($attacker instanceof Human){
            $held = $attacker->getInventory()->getItemInHand();
            $weaponMods = CosmicEnchantItemCodec::readItemMods($held);
            $armorMods = self::armorMods($attacker);
            $maskIds = self::helmetMasks($attacker);
            $viaBow = CosmicEnchantDispatcher::isBowShot($event);
            // No boss registry exists; non-player victims are treated as PvE/boss targets for bossOut/pveOut.
            $vsBoss = !$victim instanceof \pocketmine\player\Player;
            $damage = $event->getBaseDamage() * CosmicGearCombat::attackerOutgoing($weaponMods, $armorMods, $maskIds, self::weaponKind($held), $viaBow, $vsBoss);
            // Screenshot ref-02 mask proc line: when the attacker's
            // masks actually boost the hit on a player, name them and
            // the victim piece they beat. Throttled to once per 10s.
            if($maskIds !== [] && $victim instanceof Player && $attacker instanceof Player){
                $maskMult = CosmicGearCombat::attackerOutgoing([], [], $maskIds, self::weaponKind($held), $viaBow, $vsBoss);
                $mkey = $attacker->getUniqueId()->toString();
                if($maskMult > 1.0 && $now >= ($this->maskProcUntil[$mkey] ?? 0)){
                    $this->maskProcUntil[$mkey] = $now + 10;
                    $helmet = $victim->getArmorInventory()->getHelmet();
                    $pieceName = $helmet->isNull() ? "Helmet" : $helmet->getName();
                    $pieceCount = count(CosmicEnchantItemCodec::readItem($helmet));
                    $sources = array_map(static fn(string $m) : string => (\Network\Core\Gear\CosmicMaskCatalog::get($m)["name"] ?? $m) . " Mask", $maskIds);
                    $attacker->sendMessage(CombatProcMessages::maskProc($sources, $victim->getName(), $pieceName, $pieceCount));
                }
            }

            $titan = CosmicEnchantItemCodec::readTitan($held);
            $victimFlags = $victim instanceof Human ? CosmicGearCombat::flags([], self::armorMods($victim), self::helmetMasks($victim)) : [];
            $titanBlocked = in_array("immune_titan_offensive", $victimFlags, true)
                || in_array("immune_titan_offensive", CosmicGearCombat::flags($weaponMods, $armorMods, $maskIds), true);
            if($titan !== null && !$titanBlocked){
                $uuid = $attacker->getUniqueId()->toString();
                if($titan["id"] === "prometheus"){
                    $damage *= $this->titanState->prometheusMultiplier($uuid, (int)$titan["level"], $now);
                }
                if($titan["id"] === "atlas"){
                    $damage = $this->titanState->atlasSwing($uuid, (int)$titan["level"], $damage);
                }
                if($titan["id"] === "kronos"){
                    // Wiki (Titan Attributes): Rage Rampant — landing a hit
                    // builds a Rage stack; each stack adds damage.
                    $this->titanState->gainRage($uuid);
                    $damage *= $this->titanState->rageMultiplier($uuid);
                }
            }
            // Stronghold + outpost-tier damage perks (wiki: Stronghold,
            // Outpost): Infernal +15% and Trainee outpost +10% vs heroic
            // armour; Hero outpost +10% Soul Enchant damage.
            if($attacker instanceof Player && $this->plugin !== null){
                $strongholds = $this->plugin->getFactionStrongholds();
                $attackerFactionId = $strongholds->factionIdOf($attacker);
                $outpostTier = $attackerFactionId !== null ? $this->plugin->getFactionOutposts()->tierDefForFaction($attackerFactionId) : null;
                $damage *= CosmicBuffResolver::combatDamageMultiplier(
                    $strongholds->hasPerkForPlayer($attacker, "infernal_heroic_damage"),
                    $victim instanceof Human && self::wearsHeroicArmor($victim),
                    $outpostTier,
                    $this->heldHasSoulEnchant($held)
                );
            }
            // Eos (Twilight Zone): a fraction of the damage dealt heals
            // nearby allies instead of hurting the target enemy.
            if($titan !== null && $titan["id"] === "eos" && !$titanBlocked && $attacker instanceof Player && $this->plugin !== null){
                $allies = $this->nearbyAllies($attacker, CosmicBuffResolver::EOS_ALLY_RADIUS_BLOCKS);
                [$damage, $healPerAlly] = CosmicBuffResolver::eosSplit($damage, (int)$titan["level"], count($allies));
                if($healPerAlly > 0.0){
                    foreach($allies as $ally){
                        $ally->setHealth(min($ally->getMaxHealth(), $ally->getHealth() + $healPerAlly));
                    }
                    $attacker->sendTip("§dEos §7healed " . count($allies) . " all" . (count($allies) === 1 ? "y" : "ies") . " for " . number_format($healPerAlly, 1) . " HP");
                }
            }
            $event->setBaseDamage(max(0.0, $damage));

            // Ouranos (Omni Combatant): splash diluted damage onto nearby
            // enemies. PLUGIN DEFAULT radius / target count / dilution — see
            // CosmicTitanAttributeCatalog.
            if($titan !== null && $titan["id"] === "ouranos" && !$titanBlocked && $victim instanceof Living){
                $radius = CosmicTitanAttributeCatalog::ouranosRadius((int)$titan["level"]);
                $maxTargets = CosmicTitanAttributeCatalog::ouranosMaxTargets((int)$titan["level"]);
                $targets = [];
                foreach($victim->getWorld()->getNearbyEntities($victim->getBoundingBox()->expandedCopy($radius, $radius, $radius), $victim) as $nearby){
                    if(count($targets) >= $maxTargets){ break; }
                    if(!$nearby instanceof Living || $nearby === $attacker){ continue; }
                    // Allies are not hit by friendly effects (Eos ally
                    // detection): skip allied players in the splash.
                    if($nearby instanceof Player && $attacker instanceof Player && $this->isAlly($attacker, $nearby)){ continue; }
                    $targets[] = $nearby;
                }
                foreach($targets as $nearby){
                    $nearby->attack(new EntityDamageEvent($nearby, EntityDamageEvent::CAUSE_MAGIC, CosmicTitanAttributeCatalog::ouranosSecondaryDamage($event->getBaseDamage(), count($targets))));
                }
            }
        }

        if($victim instanceof Human){
            $dodge = CosmicGearCombat::dodgeChance(self::armorMods($victim), self::helmetMasks($victim));
            if($dodge > 0.0 && mt_rand() / mt_getrandmax() < $dodge){
                $event->cancel();
                if($victim instanceof \pocketmine\player\Player){ $victim->sendTip("§bDODGE"); }
                return;
            }
            $attackerMasks = $attacker instanceof Human ? self::helmetMasks($attacker) : [];
            // Wiki (Stronghold): Abyssal owners have a 33% chance to negate
            // a Monopoly effect. In this codebase Monopoly's -5% ENEMY DMG
            // is expressed on the attacker's mask list (see
            // CosmicGearCombat::victimIncoming), so the negation drops it
            // from that list when the attacker owns Abyssal.
            if($attacker instanceof Player && $this->plugin !== null
                && in_array("monopoly", $attackerMasks, true)
                && CosmicBuffResolver::monopolyNegated($this->plugin->getFactionStrongholds()->hasPerkForPlayer($attacker, "abyssal_negate_monopoly"), mt_rand() / mt_getrandmax())){
                $attackerMasks = array_values(array_diff($attackerMasks, ["monopoly"]));
            }
            // Kronos (Rage Rampant): taking damage does NOT fully clear
            // Rage — the holder keeps a level-scaled fraction of stacks.
            // Without a Kronos sword held, any Rage stacks clear entirely.
            if($attacker !== $victim){
                $victimTitan = CosmicEnchantItemCodec::readTitan($victim->getInventory()->getItemInHand());
                $this->titanState->applyDamageTakenToRage(
                    $victim->getUniqueId()->toString(),
                    ($victimTitan !== null && $victimTitan["id"] === "kronos") ? (int)$victimTitan["level"] : null
                );
            }
            $incoming = CosmicGearCombat::victimIncoming(self::armorMods($victim), self::helmetMasks($victim), $attackerMasks, $damager instanceof Projectile, !$victim instanceof \pocketmine\player\Player);
            if($damager instanceof Projectile && CosmicTrinketState::shared()->hasForcefield($victim->getUniqueId()->toString(), $now)){
                $incoming *= 1.0 - \Network\Core\Gear\CosmicSoulTrinketCatalog::FORCEFIELD_PROJECTILE_REDUCTION;
            }
            $event->setBaseDamage(max(0.0, $event->getBaseDamage() * $incoming));
        }
    }
}
