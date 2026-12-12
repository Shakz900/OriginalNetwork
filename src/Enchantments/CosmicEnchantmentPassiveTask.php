<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\scheduler\Task;
final class CosmicEnchantmentPassiveTask extends Task{
    /** @var array<array-key, mixed> */
    private array $rocketCooldowns=[];
    /** @var array<array-key, mixed> */
    private array $destructionCooldowns=[];
    /** @var array<array-key, mixed> */
    private array $rotDecayCooldowns=[];
    public function __construct(private Main $plugin){}
    public function onRun():void{
        // The task runs every 20 ticks = 1s, exactly the bleed tick
        // interval: collect this second's due bleed damage once, then
        // apply it per player inside the loop below.
        $now=time();
        $bleedDue=[];
        foreach(BleedService::tick($now) as $bleedTick){$bleedDue[$bleedTick["key"]]=$bleedTick;}
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(!$player->isAlive()){continue;}
            $enchants=[];
            foreach($player->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $id=>$level){$enchants[$id]=max((int)($enchants[$id]??0),(int)$level);}
            }
            // Bleed damage-over-time (the Blood Lust trigger). Damage goes
            // through EntityDamageEvent (CAUSE_MAGIC) so protections apply.
            // NPC bleed entries have no live applier here — the state still
            // drives Devour / Blood Lust checks (BleedService::isBleeding).
            $playerKey=$player->getUniqueId()->toString();
            if(isset($bleedDue[$playerKey])){
                $bleedTick=$bleedDue[$playerKey];
                $hit=new EntityDamageEvent($player,EntityDamageEvent::CAUSE_MAGIC,(float)$bleedTick["damage"]);
                $player->attack($hit);
                if(!$hit->isCancelled()){
                    // Blood Lust: every Blood Lust wearer within 7 blocks of
                    // this bleeding enemy heals (their own level, Deep Bleed
                    // multiplier from the bleed source). Same-faction,
                    // allies and truces of the wearer never count as the
                    // bleeding "enemy".
                    foreach($this->plugin->getServer()->getOnlinePlayers() as $healer){
                        if($healer===$player||!$healer->isAlive()){continue;}
                        if($healer->getPosition()->distance($player->getPosition())>BloodLustRules::radius()){continue;}
                        $healerEnchants=[];
                        foreach($healer->getArmorInventory()->getContents() as $piece){foreach(CosmicEnchantItemCodec::readItem($piece) as $hid=>$hlevel){$healerEnchants[$hid]=max((int)($healerEnchants[$hid]??0),(int)$hlevel);}}
                        $lustLevel=(int)($healerEnchants["blood_lust"]??0);
                        if($lustLevel<1){continue;}
                        $healerFaction=$this->plugin->getDatabase()->getFactionForPlayer($healer->getUniqueId()->toString());
                        $healerFactionId=is_array($healerFaction)?(string)($healerFaction["faction_id"]??""):"";
                        $victimFaction=$this->plugin->getDatabase()->getFactionForPlayer($playerKey);
                        $victimFactionId=is_array($victimFaction)?(string)($victimFaction["faction_id"]??""):"";
                        if($healerFactionId!==""&&$healerFactionId===$victimFactionId){continue;}
                        $relation=$this->plugin->getFactionDiplomacy()->relation($healerFactionId,$victimFactionId);
                        if($relation==="ally"||$relation==="truce"){continue;}
                        $heal=BloodLustRules::healPerTick($lustLevel,(int)$bleedTick["deepBleedLevel"]);
                        $healer->setHealth(min($healer->getMaxHealth(),$healer->getHealth()+$heal));
                        $healer->sendMessage(CombatProcMessages::bloodLust($heal));
                    }
                }
            }
            // Rot and Decay aura: every 5s decay the ground around the
            // wearer (radius 3+level, 30s). Decayed ground + Rotten
            // Corpses damage enemies standing in them (health + armor
            // durability). Same-faction/allies/truces never targeted.
            $rotLevel=(int)($enchants['rot_and_decay']??0);
            if($rotLevel>0&&!CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($player))){
                if((int)($this->rotDecayCooldowns[$playerKey]??0)<=$now){
                    $this->rotDecayCooldowns[$playerKey]=$now+RotAndDecayRules::auraIntervalSeconds();
                    $pos=$player->getPosition();
                    DecayService::decayAround($player->getWorld()->getFolderName(),(int)floor($pos->x),(int)floor($pos->y)-1,(int)floor($pos->z),$rotLevel,$now,$playerKey);
                }
            }
            $pos=$player->getPosition();
            foreach(DecayService::tickForPlayer($player->getWorld()->getFolderName(),$pos->x,$pos->y,$pos->z,$now) as $decayHit){
                $ownerKey=(string)($decayHit["ownerKey"]??"");
                if($ownerKey!==""&&$ownerKey!==$playerKey){
                    $ownerFaction=$this->plugin->getDatabase()->getFactionForPlayer($ownerKey);
                    $ownerFactionId=is_array($ownerFaction)?(string)($ownerFaction["faction_id"]??""):"";
                    $victimFaction=$this->plugin->getDatabase()->getFactionForPlayer($playerKey);
                    $victimFactionId=is_array($victimFaction)?(string)($victimFaction["faction_id"]??""):"";
                    if($ownerFactionId!==""&&$ownerFactionId===$victimFactionId){continue;}
                    $relation=$this->plugin->getFactionDiplomacy()->relation($ownerFactionId,$victimFactionId);
                    if($relation==="ally"||$relation==="truce"){continue;}
                }
                $decayEvent=new EntityDamageEvent($player,EntityDamageEvent::CAUSE_MAGIC,(float)$decayHit["health"]);
                $player->attack($decayEvent);
                if(!$decayEvent->isCancelled()){
                    CosmicEnchantDispatcher::damageArmor($player,(float)$decayHit["durability"]);
                }
            }
            // Item Mod / Mask passive sync: +max hearts, Scarecrow infinite
            // food, Reindeer/Terminator SPEED IV, Reindeer flight.
            $gearMods=[];
            foreach($player->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItemMods($piece) as $modId){$gearMods[]=$modId;}
            }
            $gearMasks=CosmicEnchantItemCodec::readMasks($player->getArmorInventory()->getHelmet());
            $gearFlags=\Network\Core\Gear\CosmicGearCombat::flags([],$gearMods,$gearMasks);
            // Overload / Godly Overload grant REAL max hearts here (wiki:
            // "Permanent increase in hearts") — not absorption, and not
            // only in 5v5. The 5v5 flat 44 HP is a floor, never added on
            // top of Overload hearts. Mortal Coil suppression zeroes the
            // Overload bonus while active. Removing the armor drops the
            // max back down and clamps current health to the new max.
            $maxHealth=CosmicOverloadRules::maxHealth(
                $enchants,
                \Network\Core\Gear\CosmicGearCombat::maxHeartsBonus($gearMods,$gearMasks),
                $this->plugin->getBotTeamMatches()->isBusy($player)
                    || ($this->plugin->getCombatTags()?->isTagged($playerKey) ?? false)
                    || $player->getWorld()->getFolderName() === "factions",
                CosmicEnchantDispatcher::isOverloadSuppressed($player->getUniqueId()->toString())
            );
            if(abs($player->getMaxHealth()-$maxHealth)>0.01){
                $player->setMaxHealth((int)round($maxHealth));
                if($player->getHealth()>$maxHealth){$player->setHealth($maxHealth);}
            }
            if(in_array("infinite_food",$gearFlags,true)){$player->getHungerManager()->setFood(20.0);}
            if(in_array("speed_4",$gearFlags,true)){$player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),45,3,false));}
            // Flight is only ever granted, never revoked here, so removing a
            // Reindeer mask does not strand other flight sources.
            // Wiki (Stronghold): Infernal owners fly everywhere regardless
            // of rank — same grant, no second flight system.
            if(in_array("flight",$gearFlags,true)||$this->plugin->getFactionStrongholds()->hasPerkForPlayer($player,"infernal_fly")){$player->setAllowFlight(true);}
            if($enchants===[]&&$gearMods===[]&&$gearMasks===[]){continue;}
            $ratio=$player->getHealth()/max(1.0,$player->getMaxHealth());
            if((int)($enchants['clarity']??0)>0){$player->getEffects()->remove(VanillaEffects::BLINDNESS());}
            if((int)($enchants['ender_walker']??0)>0){
                $player->getEffects()->remove(VanillaEffects::POISON());
                $player->getEffects()->remove(VanillaEffects::WITHER());
            }
            foreach(CosmicPassiveRules::effects($enchants,$ratio) as $rule){
                $effect=match($rule['effect']){
                    'water_breathing'=>VanillaEffects::WATER_BREATHING(),
                    'night_vision'=>VanillaEffects::NIGHT_VISION(),
                    'fire_resistance'=>VanillaEffects::FIRE_RESISTANCE(),
                    'regeneration'=>VanillaEffects::REGENERATION(),
                    'speed'=>VanillaEffects::SPEED(),
                    'jump_boost'=>VanillaEffects::JUMP_BOOST(),
                    'strength'=>VanillaEffects::STRENGTH(),
                    'slowness'=>VanillaEffects::SLOWNESS(),
                    'resistance'=>VanillaEffects::RESISTANCE(),
                    'haste'=>VanillaEffects::HASTE(),
                    'absorption'=>VanillaEffects::ABSORPTION(),
                    'invisibility'=>VanillaEffects::INVISIBILITY(),
                    default=>null
                };
                if($effect!==null){$player->getEffects()->add(new EffectInstance($effect,45,(int)$rule['amplifier'],false));}
            }
            // Silence disables the wearer's aura procs (Commander /
            // Protection / Nutrition) while it lasts. Always-on passive
            // effects above are not gated: they are re-applied every second
            // and are not combat procs.
            if(!CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($player))){
                CosmicEnchantDispatcher::applyPassiveTick($this->plugin,$player,$enchants);
            }
            $rocket=(int)($enchants['rocket_escape']??0);
            if($rocket>0&&$ratio<=0.25){
                $uuid=$player->getUniqueId()->toString();$now=time();
                if(($this->rocketCooldowns[$uuid]??0)<=$now){
                    $motion=$player->getMotion();
                    $player->setMotion(new Vector3($motion->x,max($motion->y,1.15+0.05*min(3,$rocket)),$motion->z));
                    $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),60,1,false));
                    $this->rocketCooldowns[$uuid]=$now+45;
                    $player->sendTip('§bRocket Escape');
                }
            }
            // Destruction (wiki: Enchanting table): "Automatically
            // damages and debuffs all nearby enemies." Every 10s,
            // enemies within 6 blocks take 1 HP magic damage + Slowness
            // I for 3s. Same-faction, allies and truces are never
            // targets; the damage event can be cancelled by spawn
            // protection like any other hit. Silence disables it like
            // the other aura procs.
            if((int)($enchants['destruction']??0)>0
                && !CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($player))){
                $uuid=$player->getUniqueId()->toString();$now=time();
                if(DestructionRules::ready((int)($this->destructionCooldowns[$uuid]??0), $now)){
                    $this->destructionCooldowns[$uuid]=$now;
                    $myFaction=$this->plugin->getDatabase()->getFactionForPlayer($uuid);
                    $myFactionId=is_array($myFaction)?(string)($myFaction["faction_id"]??""):"";
                    foreach($player->getWorld()->getPlayers() as $other){
                        if($other->getUniqueId()->toString()===$uuid || !$other->isAlive()){continue;}
                        if($other->getPosition()->distance($player->getPosition())>DestructionRules::radius()){continue;}
                        $otherFaction=$this->plugin->getDatabase()->getFactionForPlayer($other->getUniqueId()->toString());
                        $otherFactionId=is_array($otherFaction)?(string)($otherFaction["faction_id"]??""):"";
                        $relation=$this->plugin->getFactionDiplomacy()->relation($myFactionId,$otherFactionId);
                        if($relation==="ally" || $relation==="truce"){continue;}
                        $hit=new EntityDamageByEntityEvent($player,$other,EntityDamageEvent::CAUSE_MAGIC,DestructionRules::damage());
                        $other->attack($hit);
                        if($hit->isCancelled()){continue;}
                        $other->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),DestructionRules::debuffSeconds()*20,0,false));
                    }
                }
            }
        }
    }
}
