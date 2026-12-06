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
            if($enchants===[]){continue;}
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
                    default=>null
                };
                if($effect!==null){$player->getEffects()->add(new EffectInstance($effect,45,(int)$rule['amplifier'],false));}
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
