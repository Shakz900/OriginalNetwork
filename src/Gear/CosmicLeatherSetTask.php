<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use Network\Core\Main;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;

final class CosmicLeatherSetTask extends Task{
    public function __construct(private Main $plugin){}

    private function hasLegacySet(Player $player, string $set): bool{
        $matched = 0;
        foreach($player->getArmorInventory()->getContents() as $item){
            if(!$item->hasCustomName() || !str_contains($item->getCustomName(), $set)){ return false; }
            ++$matched;
        }
        return $matched === 4;
    }

    public function onRun(): void{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            $set = CosmicArmorSetService::getEquippedSet($player);
            if($set === null){
                if($this->hasLegacySet($player, "PHANTOM")){
                    $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), 45, 0, false));
                }elseif($this->hasLegacySet($player, "YETI")){
                    $player->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(), 45, 0, false));
                }
                continue;
            }
            $effect = match($set){
                "phantom" => [VanillaEffects::SPEED(), 0],
                "yeti" => [VanillaEffects::RESISTANCE(), 0],
                "engineer" => [VanillaEffects::RESISTANCE(), 1],
                "dimensional_traveler" => [VanillaEffects::SPEED(), 1],
                "dragon_slayer" => [VanillaEffects::FIRE_RESISTANCE(), 0],
                "ranger" => [VanillaEffects::SPEED(), 0],
                "mother_of_yijki" => [VanillaEffects::RESISTANCE(), 0],
                "supreme" => [VanillaEffects::STRENGTH(), 0],
                "koth" => [VanillaEffects::STRENGTH(), 0],
                default => null
            };
            if($effect !== null){
                $player->getEffects()->add(new EffectInstance($effect[0], 45, $effect[1], false));
            }
        }
    }
}
