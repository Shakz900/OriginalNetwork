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
use pocketmine\item\Axe;
use pocketmine\item\Bow;
use pocketmine\item\Sword;
use pocketmine\player\Player;

final class CosmicCombatListener implements Listener{
    public function __construct(private Main $plugin){}

    public function onPlayerDamage(EntityDamageByEntityEvent $event):void{
        if($event->isCancelled()){
            return;
        }
        $victim=$event->getEntity();
        if(!$victim instanceof Living){
            return;
        }
        $damager=$event->getDamager();
        $attacker=$damager instanceof Human ? $damager : ($damager instanceof Arrow && $damager->getOwningEntity() instanceof Human ? $damager->getOwningEntity() : null);
        $now=time();
        $attackerSetStats=["outgoing"=>1.0,"incoming"=>1.0,"proc_bonus"=>0.0];

        // Set multipliers apply to player and NPC G-sets alike.
        if($attacker instanceof Human){
            $attackerSetStats=CosmicArmorSetService::getCombatMultipliers($attacker,$damager instanceof Arrow);
            if($attackerSetStats["outgoing"]!==1.0){
                $event->setBaseDamage($event->getBaseDamage()*$attackerSetStats["outgoing"]);
            }
        }

        // The player's custom weapon enchantments now proc against NPC Humans as well as players.
        if($damager instanceof Player){
            $held=$damager->getInventory()->getItemInHand();
            foreach(CosmicEnchantItemCodec::readItem($held) as $id=>$level){
                $definition=$this->plugin->getEnchantments()->get($id);
                if($definition===null || $definition->referenceOnly || !in_array($definition->trigger,[EnchantmentTrigger::ON_HIT,EnchantmentTrigger::LOW_HEALTH],true) ||
                    ($definition->trigger===EnchantmentTrigger::LOW_HEALTH && $damager->getHealth()>$damager->getMaxHealth()*0.40) ||
                    in_array($id,["lifesteal","vampire","trap","deathbringer","execute","divine_immolation","teleblock","rage","cleave","blessed","enrage","virus","disarmor"],true)){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL && !CosmicEnchantItemCodec::hasSoulGem($damager)){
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
                        break;
                    case "poison":
                    case "venom":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),60,0));
                        break;
                    case "confusion":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::NAUSEA(),80,0));
                        break;
                    case "berserk":
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),60,0));
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::MINING_FATIGUE(),60,0));
                        break;
                    case "molten":
                        $victim->setOnFire(2);
                        break;
                    case "frostbite":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60+20*$level,min(2,intdiv($level,2))));
                        break;
                    case "plague":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),80+10*$level,min(1,intdiv($level,3))));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),40+10*$level,0));
                        break;
                    case "vampiric":
                    case "second_wind":
                    case "phoenix":
                        $heal=min($id==="phoenix"?10.0:6.0,max(1.0,$definition->magnitude*$level*10.0));
                        $damager->setHealth(min($damager->getMaxHealth(),$damager->getHealth()+$heal));
                        $damager->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),60,0));
                        if($damager instanceof Player){$damager->sendTip("§a".$definition->name." +".number_format($heal,1));}
                        break;
                    case "insomnia":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),50+10*$level,0));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::NAUSEA(),40,0));
                        break;
                    case "ice_aspect":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),40+10*$level,0));
                        break;
                    case "pummel":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),50+10*$level,0));
                        break;
                    case "paralyze":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),40+10*$level,1));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),40,0));
                        break;
                    case "titan_trap":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),80+20*$level,1));
                        break;
                    case "thundering_blow":
                        $victim->attack(new EntityDamageEvent($victim,EntityDamageEvent::CAUSE_MAGIC,min(3.0,0.75*$level)));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),30,0));
                        break;
                    case "corrupt":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),60+10*$level,0));
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),60,0));
                        break;
                    case "unrestrained_enrage":
                        $healthRatio=$attacker->getHealth()/max(1.0,$attacker->getMaxHealth());
                        if($healthRatio<1.0){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.60,(1.0-$healthRatio)*0.60*$level)));}
                        break;                    case "assassin":
                    case "shadow_assassin":
                        $distance=$attacker->getPosition()->distance($victim->getPosition());
                        $bonus=$id==="shadow_assassin"?min(0.875,0.175*$level):min(0.25,0.05*$level);
                        $event->setBaseDamage($event->getBaseDamage()*($distance<=2.0?1.0+$bonus:max(0.60,1.0-0.08*$level)));
                        break;
                    case "arrow_lifesteal":
                        if($damager instanceof Arrow){$heal=min(4.0,0.5*$level);$owner=$damager->getOwningEntity();if($owner instanceof Human){$owner->setHealth(min($owner->getMaxHealth(),$owner->getHealth()+$heal));}}
                        break;                    case "blind":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::BLINDNESS(),50+10*$level,0));
                        break;
                    case "dominate":
                        $victim->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),40+10*$level,0));
                        break;
                    case "barbarian":
                        if($victim instanceof Human && $victim->getInventory()->getItemInHand() instanceof Axe){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.40,0.08*$level)));}
                        break;
                    case "greatsword":
                        if($victim instanceof Human && $victim->getInventory()->getItemInHand() instanceof Bow){$event->setBaseDamage($event->getBaseDamage()*(1.0+min(0.40,0.08*$level)));}
                        break;                    case "overload":
                    case "berserker":
                    case "stormcaller":
                    case "executioner":
                    case "blood_pact":
                        if($id==="executioner" && $victim->getHealth()>$victim->getMaxHealth()*0.50){break;}
                        $bonus=min(0.75,$definition->magnitude*$level);
                        $event->setBaseDamage($event->getBaseDamage()*(1.0+$bonus));
                        if($id==="blood_pact" && $damager->getHealth()>2.0){$damager->setHealth($damager->getHealth()-1.0);}
                        if($damager instanceof Player){$damager->sendTip("§6".$definition->name." proc!");}
                        break;
                }
            }
        }

        // NPC armor is handled by CosmicGSetProcListener (which has entity-ID cooldowns).
        if(!$victim instanceof Player){
            return;
        }
        $victimSetStats=CosmicArmorSetService::getCombatMultipliers($victim,$damager instanceof Arrow);
        $baseDamage=$event->getBaseDamage()*$victimSetStats["incoming"];
        $heldTool=$victim->getInventory()->getItemInHand();
        if($damager instanceof Arrow && $heldTool instanceof \pocketmine\item\Axe){
            $toolEnchants=CosmicEnchantItemCodec::readItem($heldTool);
            $breakLevel=(int)($toolEnchants["arrow_break"]??0);
            $breakDefinition=$this->plugin->getEnchantments()->get("arrow_break");
            if($breakLevel>0 && $breakDefinition!==null && !$breakDefinition->referenceOnly && $this->plugin->getEnchantmentProcEngine()->tryTrigger($breakDefinition,$victim->getUniqueId()->toString(),$breakLevel,$now,mt_rand()/mt_getrandmax())){
                $event->cancel();$victim->sendTip("Arrow Break");return;
            }
        }
        foreach($victim->getArmorInventory()->getContents() as $armor){
            foreach(CosmicEnchantItemCodec::readItem($armor) as $id=>$level){
                $definition=$this->plugin->getEnchantments()->get($id);
                if($definition===null || $definition->referenceOnly || $definition->trigger!==EnchantmentTrigger::ON_DAMAGED || in_array($id,["immortal","nature_wrath","guardian","rejuvenation","phoenix","nullify","voidstep","fortitude","arcane_ward","soulbound","celestial","resilience","second_wind"],true)){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL && !CosmicEnchantItemCodec::hasSoulGem($victim)){
                    continue;
                }
                if($id==="heavy"){
                    if($damager instanceof Arrow){$baseDamage*=max(0.0,1.0-0.02*$level);}
                    continue;
                }
                if($id==="mega_heavy"){
                    if($damager instanceof Arrow){$baseDamage*=max(0.0,1.0-min(0.60,0.10+0.02*$level));}
                    continue;
                }
                if($id==="reinforced_tank"){
                    if($attacker instanceof Human && $attacker->getInventory()->getItemInHand() instanceof Axe){$baseDamage*=max(0.0,1.0-min(0.60,0.0225*$level));}
                    continue;
                }
                if($id==="martyr_valor"){
                    if($victim->getInventory()->getItemInHand() instanceof Sword){$baseDamage*=max(0.45,1.0-min(0.36,0.07*$level));}
                    continue;
                }
                if(!$this->plugin->getEnchantmentProcEngine()->tryTrigger($definition,$victim->getUniqueId()->toString(),$level,$now,mt_rand()/mt_getrandmax())){
                    continue;
                }
                if($definition->tier===EnchantmentTier::SOUL){
                    CosmicEnchantItemCodec::consumeSoulGem($victim);
                }
                if($id==="arrow_deflect" && $damager instanceof Arrow){
                    $baseDamage*=max(0.0,1.0-$definition->magnitude);
                    $victim->sendTip("§bArrow Deflect");
                }elseif($id==="armored" || $id==="tank"){
                    $baseDamage*=max(0.0,1.0-($definition->magnitude*$level));
                }elseif($id==="cactus" && $attacker instanceof Human){
                    $attacker->attack(new EntityDamageEvent($attacker,EntityDamageEvent::CAUSE_CONTACT,min(3.0,0.5*$level)));
                }elseif($id==="voodoo" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::WEAKNESS(),60+10*$level,0));
                }elseif($id==="wither" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::WITHER(),50+10*$level,0));
                }elseif($id==="poisoned" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::POISON(),50+10*$level,0));
                }elseif(($id==="farcast" || $id==="ragdoll") && $attacker instanceof Human){
                    $dx=$attacker->getPosition()->x-$victim->getPosition()->x;$dz=$attacker->getPosition()->z-$victim->getPosition()->z;$length=max(0.001,sqrt($dx*$dx+$dz*$dz));
                    $force=$id==="ragdoll"?1.15:0.70;$attacker->setMotion(new Vector3(($dx/$length)*$force,0.30+($id==="ragdoll"?0.15:0.0),($dz/$length)*$force));                }elseif($id==="dodge"){
                    $event->cancel();$victim->sendTip("DODGE");return;                }elseif($id==="frozen" && $attacker instanceof Human){
                    $attacker->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60+10*$level,0));
                    if($victim instanceof Player){$victim->sendTip("Frozen");}
                }
            }
        }
        if($baseDamage!==$event->getBaseDamage()){
            $event->setBaseDamage(max(0.0,$baseDamage));
        }
    }
}
