<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
final class CosmicPassiveRules{
    public static function effects(array $enchants,float $healthRatio):array{
        $effects=[];
        foreach(['aquatic'=>'water_breathing','glowing'=>'night_vision','obsidianshield'=>'fire_resistance','implants'=>'regeneration'] as $id=>$effect){
            if((int)($enchants[$id]??0)>0){$effects[]=['effect'=>$effect,'amplifier'=>0];}
        }
        $gears=(int)($enchants['gears']??0);
        if($gears>0){$effects[]=['effect'=>'speed','amplifier'=>min(2,intdiv($gears,2))];}
        $springs=(int)($enchants['springs']??0);
        if($springs>0){$effects[]=['effect'=>'jump_boost','amplifier'=>min(2,intdiv($springs,2))];}
        if($healthRatio<=0.40 && (int)($enchants['curse']??0)>0){
            $effects[]=['effect'=>'strength','amplifier'=>0];
            $effects[]=['effect'=>'slowness','amplifier'=>0];
            $effects[]=['effect'=>'resistance','amplifier'=>0];
        }
        if($healthRatio<=0.35 && (int)($enchants['ender_shift']??0)>0){
            $effects[]=['effect'=>'speed','amplifier'=>1];
            $effects[]=['effect'=>'regeneration','amplifier'=>0];
        }
        // Data-driven passives from the effect registry (147 formerly
        // reference-only enchants). Ids already handled above are skipped
        // so no effect is applied twice.
        // godly_overload is excluded: it grants REAL max hearts via
        // CosmicOverloadRules in the passive task, not absorption — the
        // registry's old "absorption" entry was not max health.
        $handled=['aquatic','glowing','obsidianshield','implants','gears','springs','curse','ender_shift','godly_overload'];
        foreach(CosmicEnchantEffectCalculator::passiveEffects($enchants,$handled) as $fx){
            $effects[]=['effect'=>$fx['effect'],'amplifier'=>$fx['amplifier']];
        }
        return $effects;
    }
}
