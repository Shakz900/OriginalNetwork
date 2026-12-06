<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
final class CosmicMiningRules{
    public static function smeltResultName(string $dropName):?string{
        return match(strtolower($dropName)){
            'raw iron'=>'Iron Ingot',
            'raw gold'=>'Gold Ingot',
            'raw copper'=>'Copper Ingot',
            default=>null
        };
    }
    public static function experienceDrop(int $base,int $level):int{
        if($base<=0||$level<=0){return max(0,$base);}
        return min($base*3,(int)ceil($base*(1.0+0.15*min(10,$level))));
    }
}
