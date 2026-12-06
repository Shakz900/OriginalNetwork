<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\entity\Human;
use pocketmine\player\Player;
use pocketmine\item\Item;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;

final class CosmicArmorSetService{
    private const SETS = [
        "phantom" => ["name"=>"Phantom","code"=>"P","color"=>"§5","outgoing"=>0.25,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"+25% outgoing damage; Phantom Scythe active: spectral cleave and slow"],
        "yeti" => ["name"=>"Yeti","code"=>"Y","color"=>"§b","outgoing"=>0.10,"incoming"=>0.10,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"+10% damage, -10% damage taken; Sugar Burst: self-heal, speed and knockback"],
        "engineer" => ["name"=>"Engineer","code"=>"E","color"=>"§6","outgoing"=>0.0,"incoming"=>0.30,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"-30% incoming damage; B-2 Bomber: controlled fire blast (no block damage)"],
        "dimensional_traveler" => ["name"=>"Dimensional Traveler","code"=>"D","color"=>"§d","outgoing"=>0.25,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"+25% outgoing damage; Dimensional Shift: invisibility and burst speed"],
        "dragon_slayer" => ["name"=>"Dragon Slayer","code"=>"DS","color"=>"§c","outgoing"=>0.12,"incoming"=>0.20,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"+12% damage, -20% damage taken; Dragon's Wrath: fire burst and fire resistance"],
        "ranger" => ["name"=>"Ranger","code"=>"R","color"=>"§a","outgoing"=>0.0,"incoming"=>0.0,"bow_outgoing"=>0.25,"bow_incoming"=>0.20,"proc_bonus"=>0.0,"description"=>"+25% bow damage, -20% incoming bow damage; Deadeye: mark and damage nearby enemies"],
        "mother_of_yijki" => ["name"=>"Mother of Yijki","code"=>"M","color"=>"§e","outgoing"=>0.0,"incoming"=>0.20,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.05,"description"=>"-20% incoming damage; Revenge of Yijki: retaliatory nature shockwave, knockback and regeneration"],
        "supreme" => ["name"=>"Supreme","code"=>"S","color"=>"§6","outgoing"=>0.15,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.10,"description"=>"+15% outgoing damage, +10% enchant proc rate; Supreme Overdrive: strength, speed and regeneration"],
        "koth" => ["name"=>"KOTH","code"=>"K","color"=>"§e","outgoing"=>0.20,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"description"=>"+20% outgoing damage, +50% PvE/boss damage; King's Decree: fortify and suppress nearby foes"]
    ];
    private static array $skillCooldowns = [];

    public static function all(): array{ return self::SETS; }
    public static function normalize(string $name): ?string{
        $key = strtolower(trim(str_replace([" ","-"], "_", $name)));
        return isset(self::SETS[$key]) ? $key : null;
    }
    public static function createPieces(string $set): array{
        $id = self::normalize($set);
        if($id === null){ return []; }
        $definition = self::SETS[$id];
        $items = [VanillaItems::DIAMOND_HELMET(),VanillaItems::DIAMOND_CHESTPLATE(),VanillaItems::DIAMOND_LEGGINGS(),VanillaItems::DIAMOND_BOOTS()];
        $slots = ["HELMET","CHESTPLATE","LEGGINGS","BOOTS"];
        foreach($items as $index => $item){
            $item->setCustomName($definition["color"]."§l".$definition["name"]." ".$slots[$index]);
            $item->setLore(["§7Cosmic Custom Armor Set","§fSet: ".$definition["color"].$definition["name"],"§7Full-set bonus: ".$definition["description"],"§eActive skill: §f/gset skill §7(45s cooldown)","§8Equip all four matching pieces.","§0[ONSET:".$id."]"]);
            $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(),4));
            $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::UNBREAKING(),3));
        }
        return $items;
    }
    public static function give(Player $player, string $set): bool{
        $id=self::normalize($set); if($id===null){return false;}
        foreach(self::createPieces($id) as $piece){foreach($player->getInventory()->addItem($piece) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}}
        $player->sendMessage("§dCOSMIC SET UNLOCKED: §f".self::SETS[$id]["name"]." §7— equip all four pieces; use /gset skill for its active ability.");
        return true;
    }
    public static function getEquippedSet(Human $player): ?string{
        $counts=[];
        foreach($player->getArmorInventory()->getContents() as $item){
            foreach($item->getLore() as $line){
                if(preg_match('/^§0\[ONSET:([a-z0-9_]+)\]$/',$line,$match)===1){
                    $id=$match[1]; if(isset(self::SETS[$id])){$counts[$id]=($counts[$id]??0)+1;} break;
                }
            }
        }
        foreach($counts as $id=>$count){if($count===4){return $id;}}
        return null;
    }
    public static function getCombatMultipliers(Human $player,bool $usingBow=false):array{
        $id=self::getEquippedSet($player);
        if($id===null){return ["outgoing"=>1.0,"incoming"=>1.0,"proc_bonus"=>0.0];}
        $set=self::SETS[$id];
        $out=1.0+(float)$set["outgoing"]+($usingBow?(float)$set["bow_outgoing"]:0.0);
        $in=1.0-(float)$set["incoming"]-($usingBow?(float)$set["bow_incoming"]:0.0);
        return ["outgoing"=>$out,"incoming"=>max(0.1,$in),"proc_bonus"=>(float)$set["proc_bonus"]];
    }

    /** @param callable(Player):bool $isFriendly */
    public static function activateSkill(Player $player, callable $isFriendly): bool{
        $set=self::getEquippedSet($player);
        if($set===null){$player->sendMessage("§cYou need all four matching pieces of a Cosmic set.");return false;}
        $key=$player->getUniqueId()->toString().":".$set;
        $now=time(); $until=self::$skillCooldowns[$key]??0;
        if($until>$now){$player->sendMessage("§cSet skill cooldown: ".($until-$now)."s.");return false;}
        self::$skillCooldowns[$key]=$now+45;
        $world=$player->getWorld();
        $nearby=[];
        foreach($world->getPlayers() as $target){
            if($target===$player||!$target->isAlive()||$isFriendly($target)){continue;}
            if($target->getPosition()->distanceSquared($player->getPosition())<=36.0){$nearby[]=$target;}
        }
        $name=self::SETS[$set]["name"];
        switch($set){
            case "phantom":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.0));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60,1));}
                $player->sendMessage("§5PHANTOM SCYTHE §7— spectral cleave released.");
                break;
            case "yeti":
                $player->setHealth(min($player->getMaxHealth(),$player->getHealth()+4.0));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),100,1));
                foreach($nearby as $target){self::pushAway($player,$target,0.85,0.35);}
                $player->sendMessage("§bSUGAR BURST §7— healed and knocked enemies back.");
                break;
            case "engineer":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.5));$target->setOnFire(3);self::pushAway($player,$target,0.55,0.2);}
                $player->sendMessage("§6B-2 BOMBER §7— controlled blast; terrain is protected.");
                break;
            case "dimensional_traveler":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),120,2));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::INVISIBILITY(),50,0));
                $player->sendMessage("§dDIMENSIONAL SHIFT §7— phase speed activated.");
                break;
            case "dragon_slayer":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::FIRE_RESISTANCE(),160,0));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),80,0));
                foreach($nearby as $target){$target->setOnFire(4);$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.5));}
                $player->sendMessage("§cDRAGON'S WRATH §7— flames surge around you.");
                break;
            case "ranger":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.0));$target->getEffects()->add(new EffectInstance(VanillaEffects::GLOWING(),100,0));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60,0));}
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),100,1));
                $player->sendMessage("§aDEADEYE §7— nearby enemies marked.");
                break;
            case "mother_of_yijki":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),100,1));
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,4.0));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),80,1));self::pushAway($player,$target,1.05,0.45);}
                $player->sendMessage("§eREVENGE OF YIJKI §7— nature shockwave unleashed.");
                break;
            case "supreme":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),100,1));
                $player->sendMessage("§6SUPREME OVERDRIVE §7— all combat buffs activated.");
                break;
            case "koth":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),100,0));
                foreach($nearby as $target){$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),100,1));}
                $player->sendMessage("§eKING'S DECREE §7— fortified; nearby foes suppressed.");
                break;
        }
        return true;
    }
    private static function pushAway(Player $source,Player $target,float $horizontal,float $vertical):void{
        $dx=$target->getPosition()->x-$source->getPosition()->x;
        $dz=$target->getPosition()->z-$source->getPosition()->z;
        $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
        $target->setMotion(new Vector3(($dx/$length)*$horizontal,$vertical,($dz/$length)*$horizontal));
    }
}
