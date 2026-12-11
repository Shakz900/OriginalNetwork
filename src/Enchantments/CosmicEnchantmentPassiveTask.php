<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\math\Vector3;
use pocketmine\scheduler\Task;
final class CosmicEnchantmentPassiveTask extends Task{
    private array $rocketCooldowns=[];
    public function __construct(private Main $plugin){}
    public function onRun():void{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if(!$player->isAlive()){continue;}
            $enchants=[];
            foreach($player->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $id=>$level){$enchants[$id]=max((int)($enchants[$id]??0),(int)$level);}
            }
            // Item Mod / Mask passive sync: +max hearts, Scarecrow infinite
            // food, Reindeer/Terminator SPEED IV, Reindeer flight.
            $gearMods=[];
            foreach($player->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItemMods($piece) as $modId){$gearMods[]=$modId;}
            }
            $gearMasks=CosmicEnchantItemCodec::readMasks($player->getArmorInventory()->getHelmet());
            $gearFlags=\Network\Core\Gear\CosmicGearCombat::flags([],$gearMods,$gearMasks);
            $maxHealth=20.0+2.0*\Network\Core\Gear\CosmicGearCombat::maxHeartsBonus($gearMods,$gearMasks);
            if(abs($player->getMaxHealth()-$maxHealth)>0.01){$player->setMaxHealth($maxHealth);}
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
        }
    }
}
