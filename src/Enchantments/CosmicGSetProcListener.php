<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use Network\Core\Gear\CosmicArmorSetService;

use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

final class CosmicGSetProcListener implements Listener{
    /** @var array<array-key, mixed> */
    private array $teleblockedUntil = [];
    /** Angelic: only 1 active healing task per entity at a time (wiki). */
    private array $angelicUntil = [];
    /** Phoenix death-save cooldown per entity (Checkpoint 2.1). */
    private array $phoenixUntil = [];

    public function __construct(private Main $plugin){}

    /** Drop per-player proc state (teleblock timers) so it cannot leak across sessions. */
    public function clearPlayer(string $playerUuid) : void{
        unset($this->teleblockedUntil[$playerUuid]);
        unset($this->angelicUntil[$playerUuid]);
        unset($this->phoenixUntil[$playerUuid]);
    }

    private function isFriendlyAreaTarget(Entity $attacker,Entity $target):bool{return $this->plugin->getBotTeamMatches()->isFriendlyTestWarEntityPair($attacker,$target); }

    private function entityKey(Human $entity) : string{return $entity instanceof Player ? $entity->getUniqueId()->toString() : "npc:" . $entity->getId();}

    private function notify(Human $entity,string $message):void{if($entity instanceof Player){$entity->sendTip($message);}}

    /**
     * Anti M-Kit Crystals (wiki: Crystals): does $defender wear a crystal
     * that negates the enemy mastery enchant $enchantId? Blackout
     * negates the crystals themselves — a silenced defender's crystals
     * stop working (the silence state is the Blackout mechanism: the
     * Blackout enchant is silence-kind and its note says it disables
     * enemy armor crystals).
     */
    private function isMasteryNegated(Human $defender, string $enchantId): bool{
        if(!AntiMKitRules::isAntiMKitEnchant($enchantId)){ return false; }
        if(CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($defender))){ return false; }
        foreach($defender->getArmorInventory()->getContents() as $piece){
            if(CosmicEnchantItemCodec::hasAntiMKitCrystal($piece) && AntiMKitRules::negatedByAny(CosmicEnchantItemCodec::readAntiMKitTypes($piece), $enchantId)){
                return true;
            }
        }
        return false;
    }

    private function proc(Human $player, string $id, int $level, float $baseChance, int $cooldown) : bool{
        // G-set procs use the catalogue's own chance / per-level / cooldown when a
        // live definition exists, so /ces info and the actual proc rate agree.
        // Passed-in values are the fallback for set skills / ids with no definition.
        $definition = $this->plugin->getEnchantments()->get($id);
        if($definition !== null && !$definition->referenceOnly){
            $baseChance = $definition->baseChance;
            $cooldown = $definition->cooldownSeconds;
            return $this->plugin->getEnchantmentProcEngine()->tryTriggerChance(
                $this->entityKey($player),
                $id,
                $level,
                time(),
                mt_rand() / mt_getrandmax(),
                $baseChance,
                $definition->chancePerLevel,
                $cooldown,
                0.35
            );
        }
        return $this->plugin->getEnchantmentProcEngine()->tryTriggerChance(
            $this->entityKey($player),
            $id,
            $level,
            time(),
            mt_rand() / mt_getrandmax(),
            $baseChance,
            0.025,
            $cooldown,
            0.75
        );
    }

    /**
     * Definition-driven proc roll for the generic NPC-weapon, armor and
     * on-kill loops. Uses the definition's chance/cooldown and the 0.35
     * global cap, matching CosmicCombatListener. Returns false when the
     * level exceeds the definition's maximum level.
     */
    private function tryDefinitionProc(Human $entity, EnchantmentDefinition $definition, int $level, float $chanceBonus = 0.0) : bool{
        return $this->plugin->getEnchantmentProcEngine()->tryTrigger(
            $definition,
            $this->entityKey($entity),
            $level,
            time(),
            mt_rand() / mt_getrandmax(),
            $chanceBonus
        );
    }

    public function onCombat(EntityDamageByEntityEvent $event) : void{
        if($event->isCancelled()){return;}
        $victim = $event->getEntity();
        if(!$victim instanceof Human){
            return;
        }
        $damager = $event->getDamager();
        $attacker = $damager instanceof Human ? $damager : ($damager instanceof Arrow && $damager->getOwningEntity() instanceof Human ? $damager->getOwningEntity() : null);
        // Bow-shot detection: PMMP fires EntityDamageByChildEntityEvent
        // (damager = shooter, child = Arrow), so `$damager instanceof
        // Arrow` is false for real arrow hits — use the shared helper.
        $viaBow = CosmicEnchantDispatcher::isBowShot($event);
        if($attacker instanceof Human && $this->isFriendlyAreaTarget($attacker,$victim)){return;}
        if($attacker instanceof Human){
            $weapon = $attacker->getInventory()->getItemInHand();
            $enchants = CosmicEnchantItemCodec::readItem($weapon);
            $damage = $event->getBaseDamage();
            if(!$attacker instanceof Player){
                foreach($enchants as $customId=>$customLevel){
                    $definition=$this->plugin->getEnchantments()->get($customId);
                    if($definition===null || $definition->referenceOnly || !in_array($customId,["frostbite","plague","second_wind","berserker","phoenix","stormcaller","executioner","blood_pact","vampiric"],true)){continue;}
                    $lowHealth=$attacker->getHealth()<=$attacker->getMaxHealth()*0.40;
                    if(!in_array($definition->trigger,[EnchantmentTrigger::ON_HIT,EnchantmentTrigger::LOW_HEALTH],true) || ($definition->trigger===EnchantmentTrigger::LOW_HEALTH && !$lowHealth) || !$this->tryDefinitionProc($attacker,$definition,$customLevel)){continue;}
                    switch($definition->effect){
                        case EnchantmentEffectType::DAMAGE_BOOST:
                            if($customId!=="executioner" || $victim->getHealth()<=$victim->getMaxHealth()*0.50){$damage*=1.0+min(0.75,$definition->magnitude*$customLevel);}
                            if($customId==="blood_pact" && $attacker->getHealth()>2.0){$attacker->setHealth($attacker->getHealth()-1.0);}
                            break;
                        case EnchantmentEffectType::HEAL:
                            $heal=min(10.0,max(1.0,$definition->magnitude*$customLevel*10.0));
                            $attacker->setHealth(min($attacker->getMaxHealth(),$attacker->getHealth()+$heal));
                            break;
                        case EnchantmentEffectType::SLOW:
                            $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60+20*$customLevel,min(2,intdiv($customLevel,2))));
                            break;
                        case EnchantmentEffectType::WEAKNESS:
                            $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),80,0));
                            break;
                        default: break;
                    }
                }
            }

            if(isset($enchants["snipe"]) && $viaBow){
                $damage *= 1.0 + min(0.75, 0.06 * $enchants["snipe"]);
            }
            if(isset($enchants["longbow"]) && $viaBow){
                $damage *= 1.0 + min(0.60, 0.04 * $enchants["longbow"]);
            }
            if(isset($enchants["rage"]) && $this->proc($attacker, "rage", $enchants["rage"], 0.18, 5)){
                $damage *= 1.0 + min(0.75, 0.06 * $enchants["rage"]);
                $this->notify($attacker,"§cRAGE!");
            }
            if(isset($enchants["execute"]) && $victim->getHealth() <= $victim->getMaxHealth() * 0.5 && $this->proc($attacker, "execute", $enchants["execute"], 0.20, 8)){
                $damage *= 1.0 + min(0.90, 0.10 * $enchants["execute"]);
                $this->notify($attacker,"§4EXECUTE!");
            }
            if(isset($enchants["deathbringer"]) && $this->proc($attacker, "deathbringer", $enchants["deathbringer"], 0.08, 12)){
                $damage *= 2.0;
            }
            if(isset($enchants["lifesteal"]) && $this->proc($attacker, "lifesteal", $enchants["lifesteal"], 0.22, 4)){
                $heal = min(6.0, max(0.5, $damage * min(0.30, 0.04 * $enchants["lifesteal"])));
                $attacker->setHealth(min($attacker->getMaxHealth(), $attacker->getHealth() + $heal));
                $this->notify($attacker,"§c❤ Lifesteal +".number_format($heal, 1));
            }
            if(isset($enchants["vampire"]) && $this->proc($attacker, "vampire", $enchants["vampire"], 0.18, 6)){
                $heal = min(4.0, 0.5 * $enchants["vampire"]);
                $attacker->setHealth(min($attacker->getMaxHealth(), $attacker->getHealth() + $heal));
                $this->notify($attacker,"§cVampire +".number_format($heal, 1));
            }
            if(isset($enchants["disarmor"]) && $this->proc($attacker, "disarmor", $enchants["disarmor"], 0.04, 12)){
                $armor = $victim->getArmorInventory();
                $slots = [];
                foreach($armor->getContents() as $slot => $item){
                    if(!$item->isNull()){
                        $slots[] = $slot;
                    }
                }
                if($slots !== []){
                    $slot = $slots[array_rand($slots)];
                    $item = $armor->getItem($slot);
                    $armor->setItem($slot, VanillaItems::AIR());
                    $victim->getWorld()->dropItem($victim->getPosition(), $item);
                    $this->notify($attacker,"§cDisarmor removed one enemy armour piece!");
                }
            }
            if(isset($enchants["trap"]) && $this->proc($attacker, "trap", $enchants["trap"], 0.18, 8)){
                $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(), 60 + 20 * $enchants["trap"], min(3, intdiv($enchants["trap"], 2))));
                $this->notify($victim,"§cTRAPPED");
            }
            if(isset($enchants["virus"]) && $this->proc($attacker, "virus", $enchants["virus"], 0.16, 10)){
                $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(), 60 + 20 * $enchants["virus"], min(2, intdiv($enchants["virus"], 2))));
                $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(), 60, 0));
            }
            if(isset($enchants["teleblock"]) && CosmicEnchantItemCodec::hasSoulGem($attacker) && $this->proc($attacker, "teleblock", $enchants["teleblock"], 0.16, 12)){
                // Wiki (Crystals): Ranger crystal grants +10% Teleblock
                // Immunity — a chance to ignore the teleblock entirely.
                // The soul gem is still consumed: the proc fired.
                CosmicEnchantItemCodec::consumeSoulGem($attacker);
                if($victim instanceof Human && CosmicArmorSetService::crystalImmunityResists($victim, "teleblock_immunity")){
                    $this->notify($victim,"§bTeleblock resisted §7(Ranger crystal)");
                }else{
                    $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(), 50 + 10 * $enchants["teleblock"], 1));
                    $victim->getEffects()->add(new EffectInstance(VanillaEffects::BLINDNESS(), 40, 0));
                    if($victim instanceof Player){$this->teleblockedUntil[$victim->getUniqueId()->toString()] = time() + 4 + min(4, $enchants["teleblock"]);}
                    $this->notify($victim,"§5TELEBLOCK");
                }
            }
            if(isset($enchants["divine_immolation"]) && CosmicEnchantItemCodec::hasSoulGem($attacker) && $this->proc($attacker, "divine_immolation", $enchants["divine_immolation"], 0.12, 12)){
                CosmicEnchantItemCodec::consumeSoulGem($attacker);
                foreach($victim->getWorld()->getPlayers() as $nearby){
                    if($nearby === $attacker || $nearby === $victim || !$nearby->isAlive() || $this->isFriendlyAreaTarget($attacker,$nearby)){
                        continue;
                    }
                    if($nearby->getPosition()->distanceSquared($victim->getPosition()) <= 9.0){
                        $nearby->setOnFire(2 + min(4, $enchants["divine_immolation"]));
                        $nearby->attack(new EntityDamageEvent($nearby, EntityDamageEvent::CAUSE_MAGIC, min(4.0, 0.5 * $enchants["divine_immolation"])));
                    }
                }
                $victim->setOnFire(3);
                $this->notify($attacker,"§6DIVINE IMMOLATION");
            }
            if(isset($enchants["cleave"]) && $this->proc($attacker, "cleave", $enchants["cleave"], 0.20, 5)){
                foreach($victim->getWorld()->getPlayers() as $nearby){
                    if($nearby === $victim || $nearby === $attacker || !$nearby->isAlive() || $this->isFriendlyAreaTarget($attacker,$nearby)){
                        continue;
                    }
                    if($nearby->getPosition()->distanceSquared($victim->getPosition()) <= 4.0){
                        $nearby->attack(new EntityDamageEvent($nearby, EntityDamageEvent::CAUSE_ENTITY_ATTACK, max(1.0, $damage * min(0.35, 0.05 * $enchants["cleave"]))));
                    }
                }
            }
            if(isset($enchants["blessed"]) && $this->proc($attacker, "blessed", $enchants["blessed"], 0.16, 8)){
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(), 60 + 20 * $enchants["blessed"], 0));
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(), 60, 0));
                $this->notify($attacker,"§aBLESSED");
            }
            if(isset($enchants["enrage"]) && $this->proc($attacker, "enrage", $enchants["enrage"], 0.18, 8)){
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(), 80, min(2, intdiv($enchants["enrage"], 2))));
            }
            // Data-driven weapon procs: every remaining on-hit / low-health
            // enchant rolls through the shared engine and applies via the
            // dispatcher. Ids with hard-coded handlers above (and legacy
            // kinds) are skipped, so no proc ever fires twice.
            $handledWeapon=["snipe","longbow","rage","execute","deathbringer","lifesteal","vampire","disarmor","trap","virus","teleblock","divine_immolation","cleave","blessed","enrage","frostbite","plague","overload","second_wind","berserker","phoenix","stormcaller","executioner","blood_pact","vampiric","arrow_lifesteal"];
            $victimArmor=[];
            foreach($victim->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $aid=>$alevel){$victimArmor[$aid]=max((int)($victimArmor[$aid]??0),(int)$alevel);}
            }
            // Armour-slot on_hit enchants (Mark of the Beast, Mortal
            // Coil, Leadership, Planetary Deathbringer, Infinite Luck…)
            // roll from the ATTACKER's armour too — previously only the
            // held item was read, so they were dead in their real slot.
            $attackerArmorEnchants=[];
            foreach($attacker->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $aid=>$alevel){$attackerArmorEnchants[$aid]=max((int)($attackerArmorEnchants[$aid]??0),(int)$alevel);}
            }
            $procEnchants=$enchants;
            foreach($attackerArmorEnchants as $aid=>$alevel){
                $def=$this->plugin->getEnchantments()->get($aid);
                if($def!==null && $def->trigger===EnchantmentTrigger::ON_HIT && !isset($procEnchants[$aid])){$procEnchants[$aid]=$alevel;}
            }
            foreach($procEnchants as $customId=>$customLevel){
                if(in_array($customId,$handledWeapon,true)){continue;}
                // Anti M-Kit Crystals (wiki: Crystals): the victim's crystal
                // negates an enemy mastery enchant — unless the victim is
                // silenced (Blackout disables armor crystals).
                if($victim instanceof Human && $this->isMasteryNegated($victim, $customId)){continue;}
                $definition=$this->plugin->getEnchantments()->get($customId);
                if($definition===null || $definition->referenceOnly){continue;}
                $entry=CosmicEnchantEffectRegistry::get($customId);
                if($entry===null || $entry["kind"]==="legacy"){continue;}
                $lowHealth=$attacker->getHealth()<=$attacker->getMaxHealth()*0.40;
                if(!in_array($definition->trigger,[EnchantmentTrigger::ON_HIT,EnchantmentTrigger::LOW_HEALTH],true) || ($definition->trigger===EnchantmentTrigger::LOW_HEALTH && !$lowHealth)){continue;}
                if($definition->tier===EnchantmentTier::SOUL && !CosmicEnchantItemCodec::hasSoulGem($attacker)){continue;}
                if(!$this->tryDefinitionProc($attacker,$definition,$customLevel)){continue;}
                if($definition->tier===EnchantmentTier::SOUL){CosmicEnchantItemCodec::consumeSoulGem($attacker);}
                // Pass the Arrow itself as the damager for bow shots, so
                // the dispatcher's buildContext sees viaBow=true and
                // "bow"-conditioned procs (Lethal Sniper, Piercing) fire.
                $procDamager = $viaBow && $event instanceof \pocketmine\event\entity\EntityDamageByChildEntityEvent ? $event->getChild() : $damager;
                $damage*=CosmicEnchantDispatcher::applyWeaponProc($attacker,$victim,$procDamager,$customId,$customLevel,$enchants,$victimArmor,$this->plugin,$damage);
            }
            $event->setBaseDamage($damage);
        }

        $defenderArmor = $victim->getArmorInventory();
        if($attacker instanceof Human && CosmicArmorSetService::getEquippedSet($victim) === "mother_of_yijki" && !$this->isFriendlyAreaTarget($victim,$attacker) && $this->proc($victim,"yijki_revenge",1,0.12,12)){
            $attacker->attack(new EntityDamageEvent($attacker,EntityDamageEvent::CAUSE_MAGIC,3.0));
            $attacker->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),50,1));
            $dx=$attacker->getPosition()->x-$victim->getPosition()->x;
            $dz=$attacker->getPosition()->z-$victim->getPosition()->z;
            $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
            $attacker->setMotion(new \pocketmine\math\Vector3(($dx/$length)*0.75,0.3,($dz/$length)*0.75));
            $this->notify($victim,"§eREVENGE OF YIJKI");
        }
        $defense = 0.0;
        $armorEnchants = [];
        foreach($defenderArmor->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItem($piece) as $id => $level){
                $armorEnchants[$id] = max((int)($armorEnchants[$id] ?? 0), $level);
            }
        }
        // Silence disables the victim's custom defensive enchants.
        if(!CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($victim))){
        foreach($armorEnchants as $customId=>$customLevel){
            if(in_array($customId,["valor","overload","guardians","enlighted","angelic","immortal","nature_wrath","natures_wrath","shockwave","smoke_bomb","gears","springs","armored","tank","arrow_deflect"],true)){continue;}
            // Anti M-Kit Crystals: the ATTACKER's crystal negates the
            // victim's mastery armor enchants (same rule, other side).
            if($attacker instanceof Human && $this->isMasteryNegated($attacker, $customId)){continue;}
            $definition=$this->plugin->getEnchantments()->get($customId);
            if($definition===null || $definition->referenceOnly){continue;}
            if($definition->trigger===EnchantmentTrigger::PASSIVE){
                if($definition->effect===EnchantmentEffectType::REGENERATION){$victim->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),40,0));}
                // Passive damage reduction (Mighty Cactus, Soul Hardened,
                // Custom Creeper Armor…) — previously no live caller.
                $passiveEntry=CosmicEnchantEffectRegistry::get($customId);
                if($passiveEntry!==null && in_array($passiveEntry["kind"],["dmg_reduction","explosion_immunity"],true)){
                    $defense+=min(0.40, abs((float)$passiveEntry["value"])*$customLevel);
                }
                continue;
            }
            // Exterminator (Leggings, armor slot): when the wearer is
            // hit, disable ONLY the attacker's Undead Ruse Zombies,
            // Guardians and Spirits for 10s. Nothing else on the
            // attacker is silenced — the 2026-03-28 changelog records
            // the CosmicPE inversion bug (it silenced everything except
            // the three summons). The wearer must be hit first; it is
            // not a weapon proc.
            if($customId==="exterminator"){
                if($attacker instanceof Human && $this->tryDefinitionProc($victim,$definition,$customLevel)){
                    CosmicEnchantDispatcher::suppressSummons($attacker->getUniqueId()->toString(), ExterminatorRules::suppressionSeconds());
                    $this->notify($victim,"§dExterminator — enemy summons disabled!");
                }
                continue;
            }
            // Phoenix death-save FIRST (Checkpoint 2.1): the registry
            // heal_self branch below used to swallow Phoenix and continue
            // before the death-save switch, making the save unreachable.
            // Deterministic on a lethal hit, catalogue-cooldown bounded.
            if($customId==="phoenix"){
                $key=$this->entityKey($victim);
                if(PhoenixRules::shouldSave($event->getFinalDamage(),$victim->getHealth(),(int)($this->phoenixUntil[$key]??0),time())){
                    $event->cancel();
                    $victim->setHealth(PhoenixRules::reviveHealth($customLevel,$victim->getMaxHealth()));
                    $victim->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),100,1));
                    $this->phoenixUntil[$key]=time()+max(30,$definition->cooldownSeconds);
                    $this->notify($victim,"§c§lPHOENIX §r§7— you rise again!");
                }
                continue;
            }
            // Low-health gate is per-enchant: Death God uses the wiki
            // (level+4) hearts post-hit threshold, others use 40% of max.
            $lowHealth=CosmicEnchantEffectCalculator::lowHealthGate($customId,$customLevel,$victim->getHealth(),$victim->getHealth()-$event->getFinalDamage(),$victim->getMaxHealth());
            if(!in_array($definition->trigger,[EnchantmentTrigger::ON_DAMAGED,EnchantmentTrigger::LOW_HEALTH],true) || ($definition->trigger===EnchantmentTrigger::LOW_HEALTH && !$lowHealth)){continue;}
            // Reflective Block (wiki 2026-03-28): works unsneaked, with
            // a HIGHER proc rate while sneaking. The dispatcher reflect
            // branch has no sneak gate (the CosmicPE bug is absent); the
            // bonus below is the higher-while-sneaking half.
            $sneakBonus = ($customId === "reflective_block" && $victim instanceof Player && $victim->isSneaking())
                ? ReflectiveBlockRules::sneakChanceBonus($customLevel) : 0.0;
            if(!$this->tryDefinitionProc($victim,$definition,$customLevel,$sneakBonus)){continue;}
            $registryEntry=CosmicEnchantEffectRegistry::get($customId);
            if($registryEntry!==null && $registryEntry["kind"]!=="legacy"){
                $mult=CosmicEnchantDispatcher::applyArmorProc($victim,$attacker instanceof Human?$attacker:null,$event,$customId,$customLevel,$armorEnchants,$this->plugin,$event->getBaseDamage());
                if($mult!==1.0){$event->setBaseDamage($event->getBaseDamage()*$mult);}
                continue;
            }
            $wouldBeLethal=$event->getFinalDamage()>=$victim->getHealth();
            switch($definition->effect){
                case EnchantmentEffectType::DAMAGE_REDUCTION:
                    $defense+=min(0.55,$definition->magnitude*$customLevel);
                    break;
                case EnchantmentEffectType::HEAL:
                    $heal=min(12.0,max(1.0,$definition->magnitude*$customLevel*10.0));
                    $victim->setHealth(min($victim->getMaxHealth(),$victim->getHealth()+$heal));
                    break;
                case EnchantmentEffectType::REGENERATION:
                    $victim->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),80,min(1,intdiv($customLevel,3))));
                    break;
                case EnchantmentEffectType::SHIELD:
                    $victim->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(),60+10*$customLevel,min(1,intdiv($customLevel,3))));
                    if($customId==="voidstep"){$victim->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),60,1));$victim->getEffects()->add(new EffectInstance(VanillaEffects::INVISIBILITY(),40,0));}
                    break;
                default: break;
            }
        }
        $defense += min(0.12, 0.02 * ($armorEnchants["valor"] ?? 0));
        // Overload grants max hearts (CosmicOverloadRules), never defense —
        // the old line here gave Overload a damage-reduction bonus it does
        // not have on CosmicPE.
        if(isset($armorEnchants["guardians"]) && $this->proc($victim, "guardians", $armorEnchants["guardians"], 0.12, 8)){
            $defense += min(0.35, 0.06 * $armorEnchants["guardians"]);
            $this->notify($victim,"§bGUARDIANS");
        }
        if(isset($armorEnchants["enlighted"]) && $this->proc($victim, "enlighted", $armorEnchants["enlighted"], 0.10, 8)){
            $heal = min(4.0, 0.75 * $armorEnchants["enlighted"]);
            $victim->setHealth(min($victim->getMaxHealth(), $victim->getHealth() + $heal));
            $this->notify($victim,"§aENLIGHTED +".number_format($heal, 1));
        }
        if(isset($armorEnchants["angelic"]) && ($this->angelicUntil[$this->entityKey($victim)] ?? 0) <= time() && $this->proc($victim, "angelic", $armorEnchants["angelic"], 0.12, 8)){
            $heal = min(4.0, 0.5 * $armorEnchants["angelic"]);
            $victim->setHealth(min($victim->getMaxHealth(), $victim->getHealth() + $heal));
            // One active Angelic heal task at a time: further Angelic procs
            // are suppressed while this heal window runs.
            $this->angelicUntil[$this->entityKey($victim)] = time() + 2 + (int)$armorEnchants["angelic"];
        }
        if(isset($armorEnchants["immortal"]) && CosmicEnchantItemCodec::hasSoulGem($victim) && $event->getFinalDamage() >= $victim->getHealth() && $this->proc($victim, "immortal", $armorEnchants["immortal"], 0.025, 180)){
            CosmicEnchantItemCodec::consumeSoulGem($victim);
            $event->cancel();
            $victim->setHealth(1.0);
            $victim->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(), 100, 1));
            $this->notify($victim,"§dIMMORTAL activated — death prevented!");
            return;
        }
        $natureWrathLevel=(int)($armorEnchants["natures_wrath"] ?? $armorEnchants["nature_wrath"] ?? 0);
        if($natureWrathLevel > 0 && $attacker instanceof Human && CosmicEnchantItemCodec::hasSoulGem($victim) && !$this->isFriendlyAreaTarget($victim,$attacker) && $this->proc($victim, "nature_wrath", $natureWrathLevel, 0.12, 10)){
            CosmicEnchantItemCodec::consumeSoulGem($victim);
            $attacker->attack(new EntityDamageEvent($attacker, EntityDamageEvent::CAUSE_MAGIC, min(5.0, 0.75 * $natureWrathLevel)));
            $attackerArmor = [];
            foreach($attacker->getArmorInventory()->getContents() as $piece){ foreach(CosmicEnchantItemCodec::readItem($piece) as $eid => $elev){ $attackerArmor[$eid] = max((int)($attackerArmor[$eid] ?? 0), (int)$elev); } }
            if((int)($attackerArmor["poltergeist"] ?? 0) <= 0){
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(), 60, 2));
            } else {
                $this->notify($attacker, "§bPoltergeist — Nature's Wrath snare negated");
            }
            $this->notify($attacker,"§2NATURE'S WRATH");
        }
        if(isset($armorEnchants["shockwave"]) && $attacker instanceof Human && $this->proc($victim, "shockwave", $armorEnchants["shockwave"], 0.10, 10)){
            $dx=$attacker->getPosition()->x-$victim->getPosition()->x;
            $dz=$attacker->getPosition()->z-$victim->getPosition()->z;
            $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
            $attacker->setMotion(new \pocketmine\math\Vector3(($dx/$length)*0.9,0.35,($dz/$length)*0.9));
            $this->notify($victim,"§bSHOCKWAVE");
        }
        if(isset($armorEnchants["smoke_bomb"]) && $this->proc($victim, "smoke_bomb", $armorEnchants["smoke_bomb"], 0.10, 18)){
            $victim->getEffects()->add(new EffectInstance(VanillaEffects::INVISIBILITY(), 60, 0));
            $victim->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), 80, 1));
        }
        if(isset($armorEnchants["gears"])){
            $victim->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), 40, min(2, intdiv($armorEnchants["gears"], 2))));
        }
        if(isset($armorEnchants["springs"])){
            $victim->getEffects()->add(new EffectInstance(VanillaEffects::JUMP_BOOST(), 40, min(2, intdiv($armorEnchants["springs"], 2))));
        }
        }
        if($defense > 0.0){
            $event->setBaseDamage($event->getBaseDamage() * max(0.45, 1.0 - $defense));
        }
        if($attacker instanceof Human && !$event->isCancelled()){
            CosmicEnchantDispatcher::applyHexFeedback($attacker,$event->getFinalDamage());
        }
    }
    public function onEntityDeath(EntityDeathEvent $event):void{
        $cause=$event->getEntity()->getLastDamageCause();
        if(!$cause instanceof EntityDamageByEntityEvent){return;}
        $damager=$cause->getDamager();
        $attacker=$damager instanceof Human ? $damager : ($damager instanceof Arrow && $damager->getOwningEntity() instanceof Human ? $damager->getOwningEntity() : null);
        if(!$attacker instanceof Human){return;}
        $enchants=CosmicEnchantItemCodec::readItem($attacker->getInventory()->getItemInHand());
        $level=(int)($enchants["soulbound"]??0);
        $definition=$this->plugin->getEnchantments()->get("soulbound");
        if($level>0 && $definition!==null && $this->tryDefinitionProc($attacker,$definition,$level)){
            $heal=min(8.0,max(1.0,$definition->magnitude*$level*10.0));
            $attacker->setHealth(min($attacker->getMaxHealth(),$attacker->getHealth()+$heal));
            $this->notify($attacker,"§dSOULBOUND +".number_format($heal,1));
        }
        // Data-driven on-kill procs (Inquisitive XP, head drops, Kill Aura).
        foreach($enchants as $killId=>$killLevel){
            $kdef=$this->plugin->getEnchantments()->get($killId);
            if($kdef===null || $kdef->referenceOnly || $kdef->trigger!==EnchantmentTrigger::ON_KILL){continue;}
            $kentry=CosmicEnchantEffectRegistry::get($killId);
            if($kentry===null || $kentry["kind"]==="legacy"){continue;}
            if(!$this->tryDefinitionProc($attacker,$kdef,(int)$killLevel)){continue;}
            CosmicEnchantDispatcher::applyKillProc($attacker,$event->getEntity(),[$killId=>(int)$killLevel],$this->plugin);
        }
        // Rot and Decay: killing a player leaves a Rotten Corpse at the
        // victim's position (lifetime 20+2s/level, radius 3+0.5/level,
        // 2 durability/s per level to enemies in range). No proc roll:
        // the kill itself is the trigger, like the wiki's corpse spawn.
        $armorEnchants=[];
        foreach($attacker->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItem($piece) as $aid=>$alevel){$armorEnchants[$aid]=max((int)($armorEnchants[$aid]??0),(int)$alevel);}
        }
        $rotLevel=(int)($armorEnchants["rot_and_decay"]??0);
        if($rotLevel>0 && $event->getEntity() instanceof Player){
            $pos=$event->getEntity()->getPosition();
            DecayService::spawnCorpse($attacker instanceof Player ? $attacker->getUniqueId()->toString() : "npc:".$attacker->getId(),$event->getEntity()->getWorld()->getFolderName(),(int)floor($pos->x),(int)floor($pos->y),(int)floor($pos->z),$rotLevel,time());
            $this->notify($attacker,"§2Rotten Corpse spawned");
        }
        // A corpse is left even if the victim was the killer's own bleed
        // victim: clear the victim's bleed state on death so it cannot
        // tick (or heal a Blood Lust wearer) after respawn.
        BleedService::remove(BleedService::keyFor($event->getEntity()));
        CosmicEnchantDispatcher::applyAllyDeathProcs($event->getEntity(),$this->plugin);
    }
        public function onPearlUse(PlayerInteractEvent $event) : void{
        $player=$event->getPlayer();
        $until=$this->teleblockedUntil[$player->getUniqueId()->toString()]??0;
        if($until<=time()){
            return;
        }
        $item=$event->getItem();
        if($item->getTypeId()===VanillaItems::ENDER_PEARL()->getTypeId()){
            $event->cancel();
            $player->sendTip("§5TELEBLOCKED §7".($until-time())."s");
        }
    }
    public function onFallDamage(EntityDamageEvent $event) : void{
        if(!$event->getEntity() instanceof Player || $event->getCause() !== EntityDamageEvent::CAUSE_FALL){
            return;
        }
        $fallArmor=[];
        foreach($event->getEntity()->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItem($piece) as $fid=>$flevel){$fallArmor[$fid]=max((int)($fallArmor[$fid]??0),(int)$flevel);}
        }
        if(CosmicEnchantEffectCalculator::fallDamageMultiplier($fallArmor)<=0.0){$event->cancel();return;}
        $boots = $event->getEntity()->getArmorInventory()->getBoots();
        $enchants = CosmicEnchantItemCodec::readItem($boots);
        $level = max($enchants["featherweight"] ?? 0, $enchants["anti_gravity"] ?? 0, $enchants["ethereal_dodge"] ?? 0, CosmicEnchantItemCodec::readItem($event->getEntity()->getInventory()->getItemInHand())["featherweight"] ?? 0);
        if(isset($enchants["ethereal_dodge"]) && $enchants["ethereal_dodge"]>0){$event->cancel();return;}
        if($level > 0){
            $event->setBaseDamage($event->getBaseDamage() * max(0.0, 1.0 - min(0.90, 0.15 * $level)));
        }
    }
}
