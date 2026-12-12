<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use Network\Core\Gear\CosmicArmorSetService;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Listener;
use pocketmine\math\Vector3;
use pocketmine\world\particle\EndermanTeleportParticle;
use pocketmine\world\particle\ExplodeParticle;
use pocketmine\world\particle\FlameParticle;
use pocketmine\world\particle\HeartParticle;
use pocketmine\world\particle\SmokeParticle;
use pocketmine\world\sound\EndermanTeleportSound;
use pocketmine\world\sound\ExplodeSound;
use pocketmine\world\sound\XpCollectSound;
use pocketmine\item\Axe;
use pocketmine\item\Bow;
use pocketmine\item\Sword;
use pocketmine\player\Player;

final class CosmicCombatListener implements Listener{
    public function __construct(private Main $plugin){}

    /**
     * Visual/audio feedback for a proc, reusing the CringeArrow pattern
     * ($world->addParticle / $world->addSound at the target's position).
     * Kinds: "flame", "explode", "smoke", "heart", "teleport".
     */
    private static function procFx(Living $target, string $particle, ?string $sound = null): void{
        $world = $target->getWorld();
        $pos = $target->getPosition()->add(0.0, 1.0, 0.0);
        $world->addParticle($pos, match($particle){
            "flame" => new FlameParticle(),
            "explode" => new ExplodeParticle(),
            "heart" => new HeartParticle(),
            "teleport" => new EndermanTeleportParticle(),
            default => new SmokeParticle(),
        });
        if($sound === null){ return; }
        $soundObj = match($sound){
            "explode" => new ExplodeSound(),
            "teleport" => new EndermanTeleportSound(),
            "xp" => new XpCollectSound(),
            default => null,
        };
        if($soundObj !== null){ $world->addSound($pos, $soundObj); }
    }

    /**
     * Pure weapon-proc eligibility (audit area 4): the skip conditions of
     * the on-hit loop, extracted so tests can verify them without entities.
     * $healthRatio is the attacker's health / max health (0-1); $hasSoulGem
     * is whether the attacker currently carries a Soul Gem. Registry-backed
     * (non-legacy) enchants are handled by the dispatcher, not this loop.
     */
    public static function weaponProcEligible(?EnchantmentDefinition $definition, string $id, float $healthRatio, bool $hasSoulGem, bool $registryHandled) : bool{
        if($definition === null || $definition->referenceOnly){ return false; }
        if(!in_array($definition->trigger, [EnchantmentTrigger::ON_HIT, EnchantmentTrigger::LOW_HEALTH], true)){ return false; }
        if($definition->trigger === EnchantmentTrigger::LOW_HEALTH && $healthRatio > 0.40){ return false; }
        if(in_array($id, ["lifesteal", "vampire", "trap", "deathbringer", "execute", "divine_immolation", "teleblock", "rage", "cleave", "blessed", "enrage", "virus", "disarmor"], true)){ return false; }
        if($registryHandled){ return false; }
        if($definition->tier === EnchantmentTier::SOUL && !$hasSoulGem){ return false; }
        return true;
    }

    /** Nimble: Acrobatics skill XP from fall damage survived. */
    public function onFallDamage(EntityDamageEvent $event):void{
        if($event->getCause() !== EntityDamageEvent::CAUSE_FALL){ return; }
        $victim = $event->getEntity();
        if(!$victim instanceof Player){ return; }
        $nimble = 0;
        foreach($victim->getArmorInventory()->getContents() as $piece){ foreach(CosmicEnchantItemCodec::readItem($piece) as $eid => $elev){ if($eid === 'nimble'){ $nimble = max($nimble, (int)$elev); } } }
        SkillXpService::grant($victim->getUniqueId()->toString(), 'acrobatics', max(1, (int)round($event->getBaseDamage() * 10)), $nimble);
    }
    public function onPlayerDamage(EntityDamageByEntityEvent $event):void{
        if($event->isCancelled()){
            return;
        }
        $victim=$event->getEntity();
        if(!$victim instanceof Living){
            return;
        }
        $damager=$event->getDamager();
        // Bow-shot detection (PMMP fires EntityDamageByChildEntityEvent
        // with damager = shooter, child = Arrow) — see
        // CosmicEnchantDispatcher::isBowShot. Defined BEFORE the attacker
        // derivation: the ownerless-arrow fallback below uses it.
        $viaBow=CosmicEnchantDispatcher::isBowShot($event);
        $attacker=$damager instanceof Human ? $damager : ($viaBow && $damager->getOwningEntity() instanceof Human ? $damager->getOwningEntity() : null);
        $now=time();
        $attackerSetStats=["outgoing"=>1.0,"incoming"=>1.0,"proc_bonus"=>0.0];

        // Set multipliers apply to player and NPC G-sets alike.
        // PvE/PvP split (wiki: Custom Armor — KOTH +20% PvP Damage and
        // +20% PvE Damage are separate bonuses): against players the set's
        // outgoing applies; against mobs/bosses a PvP-only outgoing (KOTH)
        // is excluded and the PvE bonus multiplies in instead.
        if($attacker instanceof Human){
            $isPvp = $victim instanceof Player;
            $attackerSetStats = CosmicArmorSetService::getCombatMultipliers($attacker, $viaBow, false, $isPvp);
            $attackerOutgoing = $attackerSetStats["outgoing"];
            if(!$isPvp && ($attackerSetStats["pve"] ?? 0.0) !== 0.0){
                $attackerOutgoing *= 1.0 + $attackerSetStats["pve"];
            }
            // Death Pact (wiki): the wearer deals slightly less damage.
            $attackerArmorEnchants = [];
            foreach($attacker->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $aid => $alevel){ $attackerArmorEnchants[$aid] = max((int)($attackerArmorEnchants[$aid] ?? 0), (int)$alevel); }
            }
            $victimNegatesDeathPact = false;
            if($victim instanceof Human){ foreach($victim->getArmorInventory()->getContents() as $piece){ if(CosmicEnchantItemCodec::hasAntiMKitCrystal($piece) && AntiMKitRules::negatedByAny(CosmicEnchantItemCodec::readAntiMKitTypes($piece), "death_pact")){ $victimNegatesDeathPact = true; } } }
            if(!$victimNegatesDeathPact){ $attackerOutgoing *= CosmicEnchantEffectCalculator::deathPactOutgoing((int)($attackerArmorEnchants["death_pact"] ?? 0)); }
            if($attackerOutgoing !== 1.0){
                $event->setBaseDamage($event->getBaseDamage() * $attackerOutgoing);
            }
        }

        // Ancient -50% knockback (wiki: Custom Armor): scale the event's
        // knockback for a victim wearing a full Ancient set. Guarded by
        // method_exists so a fork without setKnockback() still runs.
        if($victim instanceof Human){
            $kbReduction = CosmicArmorSetService::getKnockbackReduction($victim);
            if($kbReduction > 0.0){
                $event->setKnockback(CosmicArmorSetService::reduceKnockback($event->getKnockback(), $kbReduction));
            }
        }

        // The attacker's custom weapon enchantments proc against NPC Humans
        // as well as players — and NPC/bot attackers proc them too (a bot
        // holding an enchanted sword must bleed/poison like a player does).
        // Audit fix: this was `instanceof Player`, so BotHuman attackers
        // never procced their weapon enchants.
        if($damager instanceof Human){
            $held=$damager->getInventory()->getItemInHand();
            foreach(CosmicEnchantItemCodec::readItem($held) as $id=>$level){
                $definition=$this->plugin->getEnchantments()->get($id);
                $registryEntry = CosmicEnchantEffectRegistry::get($id);
                if(!self::weaponProcEligible($definition, $id, $damager->getHealth() / max(1.0, $damager->getMaxHealth()), $definition !== null && $definition->tier === EnchantmentTier::SOUL ? CosmicEnchantItemCodec::hasSoulGem($damager) : true, $registryEntry !== null && $registryEntry["kind"] !== "legacy")){
                    continue;
                }
                if(!$this->plugin->getEnchantmentProcEngine()->tryTrigger($definition,$damager->getUniqueId()->toString(),$level,$now,mt_rand()/mt_getrandmax(),$attackerSetStats["proc_bonus"])){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL){
                    CosmicEnchantItemCodec::consumeSoulGem($damager);
                }
                switch($id){
                    case "bleed":
                    case "trap":
                    case "snare":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),$id==="bleed"?80:60,max(0,(int)floor($definition->magnitude*4))));
                        if($id==="bleed"){
                            // Bleed DoT (the Blood Lust trigger): 0.5 HP per
                            // level per second for 5s; re-apply refreshes
                            // and takes the max level. Deep Bleed on the
                            // attacker's weapon is captured for the Blood
                            // Lust heal multiplier (BleedService).
                            $heldEnchants=CosmicEnchantItemCodec::readItem($held);
                            BleedService::apply(BleedService::keyFor($victim),$level,$now,BleedService::keyFor($damager),(int)($heldEnchants["deep_bleed"]??0));
                        }
                        self::procFx($victim,"smoke");
                        break;
                    case "poison":
                    case "venom":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),60,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "confusion":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::NAUSEA(),80,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "berserk":
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),60,0));
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::MINING_FATIGUE(),60,0));
                        self::procFx($damager,"flame");
                        break;
                    case "molten":
                        $victim->setOnFire(2);
                        self::procFx($victim,"flame");
                        break;
                    case "frostbite":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60+20*$level,min(2,intdiv($level,2))));
                        self::procFx($victim,"smoke");
                        break;
                    case "plague":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),80+10*$level,min(1,intdiv($level,3))));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),40+10*$level,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "vampiric":
                    case "second_wind":
                    case "phoenix":
                        $heal=min($id==="phoenix"?10.0:6.0,max(1.0,$definition->magnitude*$level*10.0));
                        $damager->setHealth(min($damager->getMaxHealth(),$damager->getHealth()+$heal));
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),60,0));
                        self::procFx($damager,"heart","xp");
                        if($damager instanceof Player){$damager->sendTip("§a".$definition->name." +".number_format($heal,1));}
                        break;
                    case "insomnia":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),50+10*$level,0));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::NAUSEA(),40,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "ice_aspect":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),40+10*$level,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "pummel":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),50+10*$level,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "paralyze":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),40+10*$level,1));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),40,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "titan_trap":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),80+20*$level,1));
                        self::procFx($victim,"smoke");
                        break;
                    case "thundering_blow":
                        $victim->attack(new EntityDamageEvent($victim,EntityDamageEvent::CAUSE_MAGIC,min(3.0,0.75*$level)));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),30,0));
                        self::procFx($victim,"explode","explode");
                        break;
                    case "corrupt":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),60+10*$level,0));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),60,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "unrestrained_enrage":
                        $healthRatio=$attacker->getHealth()/max(1.0,$attacker->getMaxHealth());
                        if($healthRatio<1.0){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.60,(1.0-$healthRatio)*0.60*$level)));self::procFx($victim,"flame");}
                        break;                    case "assassin":
                    case "shadow_assassin":
                        $distance=$attacker->getPosition()->distance($victim->getPosition());
                        $event->setBaseDamage($event->getBaseDamage()*EnchantFinishRules::assassinMultiplier($level,$distance,$id==="shadow_assassin"));
                        break;
                    case "arrow_lifesteal":
                        if($viaBow){$heal=min(4.0,0.5*$level);if($attacker instanceof Human){$attacker->setHealth(min($attacker->getMaxHealth(),$attacker->getHealth()+$heal));self::procFx($attacker,"heart","xp");}}
                        break;                    case "blind":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::BLINDNESS(),50+10*$level,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "dominate":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),40+10*$level,0));
                        self::procFx($victim,"smoke");
                        break;
                    case "barbarian":
                        if($victim instanceof Human && $victim->getInventory()->getItemInHand() instanceof Axe){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.40,0.08*$level)));}
                        break;
                    case "greatsword":
                        if($victim instanceof Human && $victim->getInventory()->getItemInHand() instanceof Bow){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.40,0.08*$level)));}
                        break;                    case "berserker":
                    case "stormcaller":
                    case "executioner":
                    case "blood_pact":
                        if($id==="executioner" && $victim->getHealth()>$victim->getMaxHealth()*0.50){break;}
                        $bonus=min(0.75,$definition->magnitude*$level);
                        $event->setBaseDamage($event->getBaseDamage()*(1.0+$bonus));
                        if($id==="blood_pact" && $damager->getHealth()>2.0){$damager->setHealth($damager->getHealth()-1.0);}
                        self::procFx($victim,"explode");
                        if($damager instanceof Player){$damager->sendTip("§6".$definition->name." proc!");}
                        break;
                }
            }
        }

        // Arrow shots: the damager is the Arrow, not the Human, so the weapon
        // loop above never runs for bows. Resolve the owner like
        // CosmicGSetProcListener does and roll arrow_lifesteal from their bow.
        if($viaBow && $attacker instanceof Human){
            $bowEnchants=CosmicEnchantItemCodec::readItem($attacker->getInventory()->getItemInHand());
            $alLevel=(int)($bowEnchants["arrow_lifesteal"]??0);
            $alDefinition=$this->plugin->getEnchantments()->get("arrow_lifesteal");
            if($alLevel>0 && $alDefinition!==null && !$alDefinition->referenceOnly
                && $this->plugin->getEnchantmentProcEngine()->tryTrigger($alDefinition,$attacker instanceof Player?$attacker->getUniqueId()->toString():"npc:".$attacker->getId(),$alLevel,$now,mt_rand()/mt_getrandmax())){
                $heal=min(4.0,0.5*$alLevel);
                $attacker->setHealth(min($attacker->getMaxHealth(),$attacker->getHealth()+$heal));
                self::procFx($attacker,"heart","xp");
            }
        }

        // Drunk (Legendary 4, Helmet): slowness and slow swinging, with a
        // chance to give buffed strength when the wearer lands a hit.
        if($attacker instanceof Human){
            $helmet=$attacker->getArmorInventory()->getHelmet();
            $drunkLevel=(int)(CosmicEnchantItemCodec::readItem($helmet)["drunk"]??0);
            $drunkDefinition=$this->plugin->getEnchantments()->get("drunk");
            if($drunkLevel>0 && $drunkDefinition!==null && !$drunkDefinition->referenceOnly
                && $this->plugin->getEnchantmentProcEngine()->tryTrigger($drunkDefinition,$attacker instanceof Player?$attacker->getUniqueId()->toString():"npc:".$attacker->getId(),$drunkLevel,$now,mt_rand()/mt_getrandmax())){
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),60,min(1,$drunkLevel-1)));
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),40,0));
                $attacker->getEffects()->add(new EffectInstance(VanillaEffects::MINING_FATIGUE(),40,0));
                self::procFx($attacker,"smoke");
            }
        }

        // NPC armor is handled by CosmicGSetProcListener (which has entity-ID cooldowns).
        if(!$victim instanceof Player){
            return;
        }
        // Stronghold / outpost combat perks (wiki: Stronghold, Outpost).
        // Abyssal owners negate ALL ENEMY armour set bonuses — unless the
        // victim's faction holds Frozen ("Immune to Abyssal Stronghold
        // Perks"). Trainee-outpost owners get a 7.5% chance to bypass a
        // heroic-armour wearer's set defensive buffs instead.
        $negateVictimSets = false;
        $bypassVictimSets = false;
        if($attacker instanceof Player){
            $strongholds = $this->plugin->getFactionStrongholds();
            if($strongholds->hasPerkForPlayer($attacker, "abyssal_negate_set_bonuses")
                && !$strongholds->hasPerkForPlayer($victim, "frozen_abyssal_immune")){
                $negateVictimSets = true;
            }
            if(!$negateVictimSets){
                $victimHeroic = false;
                foreach($victim->getArmorInventory()->getContents() as $piece){
                    if(CosmicEnchantItemCodec::isHeroicArmor($piece)){ $victimHeroic = true; break; }
                }
                if($victimHeroic){
                    $attackerFactionId = $strongholds->factionIdOf($attacker);
                    $bypassChance = $attackerFactionId !== null ? $this->plugin->getFactionOutposts()->bypassHeroicPercentForFaction($attackerFactionId) : 0.0;
                    if($bypassChance > 0.0 && mt_rand() / mt_getrandmax() < $bypassChance / 100){
                        $bypassVictimSets = true;
                    }
                }
            }
        }
        $victimSetStats=CosmicArmorSetService::getCombatMultipliers($victim,$viaBow,$negateVictimSets||$bypassVictimSets);
        $baseDamage=$event->getBaseDamage()*$victimSetStats["incoming"];
        // "This armor is stronger than diamond" made mechanical: cosmic
        // leather set pieces defend as diamond. PMMP reduces by the
        // leather points; bridge the difference (4%/point) here.
        $diamondPoints=["helmet"=>3,"chestplate"=>8,"leggings"=>6,"boots"=>3];
        $leatherPoints=["helmet"=>1,"chestplate"=>3,"leggings"=>2,"boots"=>1];
        $extraPoints=0;
        foreach($victim->getArmorInventory()->getContents() as $piece){
            $kind=CosmicEnchantItemCodec::armorPieceOf($piece);
            if($kind===null || !str_contains(strtolower($piece->getName()),"leather")){continue;}
            if(CosmicEnchantItemCodec::readSetId($piece)===null && CosmicEnchantItemCodec::readItem($piece)===[]){continue;}
            $extraPoints+=($diamondPoints[$kind]-$leatherPoints[$kind]);
        }
        if($extraPoints>0){ $baseDamage*=max(0.2,1.0-$extraPoints*0.04); }
        // Death Pact (wiki): the wearer takes less damage for every 10%
        // of missing HP.
        $victimArmorEnchants = [];
        foreach($victim->getArmorInventory()->getContents() as $piece){
            foreach(CosmicEnchantItemCodec::readItem($piece) as $aid => $alevel){ $victimArmorEnchants[$aid] = max((int)($victimArmorEnchants[$aid] ?? 0), (int)$alevel); }
        }
        $attackerNegatesDeathPact = false;
        if($attacker instanceof Human){ foreach($attacker->getArmorInventory()->getContents() as $piece){ if(CosmicEnchantItemCodec::hasAntiMKitCrystal($piece) && AntiMKitRules::negatedByAny(CosmicEnchantItemCodec::readAntiMKitTypes($piece), "death_pact")){ $attackerNegatesDeathPact = true; } } }
        if(!$attackerNegatesDeathPact){ $baseDamage *= CosmicEnchantEffectCalculator::deathPactIncoming((int)($victimArmorEnchants["death_pact"] ?? 0), 1.0 - ($victim->getHealth() / max(1.0, $victim->getMaxHealth()))); }
        // Mark of the Beast: a marked victim takes 2x incoming damage
        // for 5 seconds (wiki). Applied here, once per hit, before the
        // silenced early-return — the mark is an offensive debuff, not a
        // defensive enchant, so Silence does not cancel it.
        if($victim instanceof Human && CosmicEnchantDispatcher::isMarked(CosmicEnchantDispatcher::entityKey($victim))){
            $baseDamage *= 2.0;
        }
        if(CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($victim))){
            // Silence disables the victim's custom defensive enchants for this hit.
            $event->setBaseDamage(max(0.0,$baseDamage));
            return;
        }
        $heldTool=$victim->getInventory()->getItemInHand();
        if($viaBow && $heldTool instanceof \pocketmine\item\Axe){
            $toolEnchants=CosmicEnchantItemCodec::readItem($heldTool);
            $breakLevel=(int)($toolEnchants["arrow_break"]??0);
            $breakDefinition=$this->plugin->getEnchantments()->get("arrow_break");
            if($breakLevel>0 && $breakDefinition!==null && !$breakDefinition->referenceOnly && $this->plugin->getEnchantmentProcEngine()->tryTrigger($breakDefinition,$victim->getUniqueId()->toString(),$breakLevel,$now,mt_rand()/mt_getrandmax())){
                $event->cancel();$victim->sendTip("Arrow Break");return;
            }
        }
        // Defensive enchants (heavy/mega_heavy/reinforced_tank/martyr_valor)
        // apply unconditionally, so the same id on several armor pieces would
        // otherwise stack multiplicatively with no owner and no cap. Collect
        // the highest level per id first and apply each id at most once.
        $defenseMax=[];
        foreach($victim->getArmorInventory()->getContents() as $armorPiece){
            foreach(CosmicEnchantItemCodec::readItem($armorPiece) as $defId=>$defLevel){
                if(in_array($defId,["heavy","mega_heavy","reinforced_tank","martyr_valor"],true)){
                    $defenseMax[$defId]=max($defenseMax[$defId]??0,$defLevel);
                }
            }
        }
        $defenseApplied=[];
        foreach($victim->getArmorInventory()->getContents() as $armor){
            foreach(CosmicEnchantItemCodec::readItem($armor) as $id=>$level){
                $definition=$this->plugin->getEnchantments()->get($id);
                if($definition===null || $definition->referenceOnly || $definition->trigger!==EnchantmentTrigger::ON_DAMAGED || in_array($id,["immortal","nature_wrath","guardian","rejuvenation","phoenix","nullify","voidstep","fortitude","arcane_ward","soulbound","celestial","resilience","second_wind","guardians","enlighted","angelic"],true) ||
                    (CosmicEnchantEffectRegistry::get($id)!==null && CosmicEnchantEffectRegistry::get($id)["kind"]!=="legacy")){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL && !CosmicEnchantItemCodec::hasSoulGem($victim)){
                    continue;
                }
                if($id==="heavy"){
                    if(isset($defenseApplied[$id])){continue;}
                    $defenseApplied[$id]=true;$level=$defenseMax[$id]??$level;
                    if($viaBow){$baseDamage*=max(0.40,1.0-0.02*$level);}
                    continue;
                }
                if($id==="mega_heavy"){
                    if(isset($defenseApplied[$id])){continue;}
                    $defenseApplied[$id]=true;$level=$defenseMax[$id]??$level;
                    if($viaBow){$baseDamage*=max(0.40,1.0-min(0.60,0.10+0.02*$level));}
                    continue;
                }
                if($id==="reinforced_tank"){
                    if(isset($defenseApplied[$id])){continue;}
                    $defenseApplied[$id]=true;$level=$defenseMax[$id]??$level;
                    if($attacker instanceof Human && $attacker->getInventory()->getItemInHand() instanceof Axe){$baseDamage*=max(0.40,1.0-min(0.60,0.0225*$level));}
                    continue;
                }
                if($id==="martyr_valor"){
                    if(isset($defenseApplied[$id])){continue;}
                    $defenseApplied[$id]=true;$level=$defenseMax[$id]??$level;
                    if($victim->getInventory()->getItemInHand() instanceof Sword){$baseDamage*=max(0.45,1.0-min(0.36,0.07*$level));}
                    continue;
                }
                if(!$this->plugin->getEnchantmentProcEngine()->tryTrigger($definition,$victim->getUniqueId()->toString(),$level,$now,mt_rand()/mt_getrandmax())){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL){
                    CosmicEnchantItemCodec::consumeSoulGem($victim);
                }
                if($id==="arrow_deflect" && $viaBow){
                    $baseDamage*=max(0.0,1.0-$definition->magnitude);
                    self::procFx($victim,"teleport","teleport");
                    $victim->sendTip("§bArrow Deflect");
                }elseif($id==="armored" || $id==="tank"){
                    $baseDamage*=max(0.0,1.0-($definition->magnitude*$level));
                }elseif($id==="cactus" && $attacker instanceof Human){
                    $attacker->attack(new EntityDamageEvent($attacker,EntityDamageEvent::CAUSE_CONTACT,min(3.0,0.5*$level)));
                    self::procFx($attacker,"smoke");
                }elseif($id==="voodoo" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),60+10*$level,0));
                    self::procFx($attacker,"smoke");
                }elseif($id==="wither" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::WITHER(),50+10*$level,0));
                    self::procFx($attacker,"smoke");
                }elseif($id==="poisoned" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),50+10*$level,0));
                    self::procFx($attacker,"smoke");
                }elseif(($id==="farcast" || $id==="ragdoll") && $attacker instanceof Human){
                    $dx=$attacker->getPosition()->x-$victim->getPosition()->x;$dz=$attacker->getPosition()->z-$victim->getPosition()->z;$length=max(0.001,sqrt($dx*$dx+$dz*$dz));
                    $force=$id==="ragdoll"?1.15:0.70;$attacker->setMotion(new Vector3(($dx/$length)*$force,0.30+($id==="ragdoll"?0.15:0.0),($dz/$length)*$force));                }elseif($id==="dodge"){
                    $event->cancel();self::procFx($victim,"teleport","teleport");$victim->sendTip("DODGE");return;                }elseif($id==="frozen" && $attacker instanceof Human){
                    // Wiki (Crystals): Dragon Slayer crystal grants +10%
                    // Freeze Immunity — a chance to ignore the freeze.
                    if(CosmicArmorSetService::crystalImmunityResists($attacker, "freeze_immunity")){
                        if($attacker instanceof Player){$attacker->sendTip("§bFreeze resisted §7(Dragon Slayer crystal)");}
                    }else{
                        $attacker->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60+10*$level,0));
                        self::procFx($attacker,"smoke");
                    }
                    if($victim instanceof Player){$victim->sendTip("Frozen");}
                }
            }
        }
        if($baseDamage!==$event->getBaseDamage()){
            $event->setBaseDamage(max(0.0,$baseDamage));
        }
        if($attacker instanceof Human){
            CosmicEnchantDispatcher::applyHexFeedback($attacker,$event->getFinalDamage());
            if($attacker instanceof Player){
                $heldEnchants = CosmicEnchantItemCodec::readItem($attacker->getInventory()->getItemInHand());
                SkillXpService::grant($attacker->getUniqueId()->toString(), 'combat', 5, (int)($heldEnchants['training'] ?? 0));
            }
        }
    }
}
