<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Pure (no PocketMine API) maths for the data-driven CosmicPE enchantment
 * effects. Every method takes plain arrays / scalars so it is unit-testable
 * in tests/run.php without a server. The PocketMine side effects live in
 * CosmicEnchantDispatcher; this class only answers "how much / which effect".
 *
 * Context keys (all optional, defaults in parentheses):
 *  victimHealthRatio (1.0), selfHealthRatio (1.0), victimIsBoss (false),
 *  victimHasHeroicArmor (false), victimWeaponIsAxe (false),
 *  victimWeaponIsSword (false), nearbyEnemies (0), nearbyAllies (0),
 *  victimHasSlowness (false), attackerBehindVictim (false), viaBow (false),
 *  distance (0.0), missingHpRatio (0.0).
 */
final class CosmicEnchantEffectCalculator{

    public static function conditionMatches(string $condition, int $level, array $ctx): bool{
        return match($condition){
            "", "none", "weapon" => true,
            "bow" => (bool)($ctx["viaBow"] ?? false),
            "target_low_hp" => (float)($ctx["victimHealthRatio"] ?? 1.0) <= 0.33,
            "target_bleeding" => (bool)($ctx["victimHasSlowness"] ?? false),
            "low_hp" => (float)($ctx["selfHealthRatio"] ?? 1.0) <= 0.35,
            "victim_boss" => (bool)($ctx["victimIsBoss"] ?? false),
            "victim_heroic_armor" => (bool)($ctx["victimHasHeroicArmor"] ?? false),
            "victim_axe" => (bool)($ctx["victimWeaponIsAxe"] ?? false),
            "victim_sword" => (bool)($ctx["victimWeaponIsSword"] ?? false),
            "enemy_count" => (int)($ctx["nearbyEnemies"] ?? 0) > 2,
            "ally_near" => (int)($ctx["nearbyAllies"] ?? 0) > 0,
            "behind" => (bool)($ctx["attackerBehindVictim"] ?? false),
            "missing_hp" => true,
            // Tool-only enchants never match in combat maths.
            "tool" => false,
            default => true,
        };
    }

    /** Damage multiplier for one rolled weapon proc (dmg_boost / bleed_synergy). */
    public static function damageMultiplierForProc(string $id, int $level, array $ctx): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null || !in_array($entry["kind"], ["dmg_boost", "bleed_synergy"], true)){
            return 1.0;
        }
        if($id === "anti_gank"){
            $threshold = max(1, 6 - $level);
            if((int)($ctx["nearbyEnemies"] ?? 0) <= $threshold){
                return 1.0;
            }
        }elseif(!self::conditionMatches($entry["condition"], $level, $ctx)){
            return 1.0;
        }
        return 1.0 + min(0.75, (float)$entry["value"] * $level);
    }

    /** Always-on outgoing multiplier from passive-trigger damage enchants. */
    public static function passiveDamageMultiplier(array $enchants, array $ctx): float{
        $mult = 1.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry === null || $entry["kind"] !== "dmg_boost"){
                continue;
            }
            if(!self::conditionMatches($entry["condition"], (int)$level, $ctx)){
                continue;
            }
            $mult *= 1.0 + min(0.75, (float)$entry["value"] * (int)$level);
        }
        return $mult;
    }

    /** Incoming-damage multiplier for one rolled armor proc (dmg_reduction / aegis). */
    public static function defenseMultiplierForProc(string $id, int $level, array $ctx): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null){
            return 1.0;
        }
        if($entry["kind"] === "aegis"){
            $extra = max(0, (int)($ctx["nearbyEnemies"] ?? 0) - 1);
            return 1.0 - min((float)$entry["value"], 0.125 * $extra);
        }
        if($entry["kind"] !== "dmg_reduction"){
            return 1.0;
        }
        if(!self::conditionMatches($entry["condition"], $level, $ctx)){
            return 1.0;
        }
        return max(0.10, 1.0 - (float)$entry["value"] * $level);
    }

    /** Always-on incoming multiplier from passive-trigger defense enchants. */
    public static function passiveDefenseMultiplier(array $enchants, array $ctx): float{
        $mult = 1.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry === null || $entry["kind"] !== "dmg_reduction"){
                continue;
            }
            $level = (int)$level;
            if($entry["condition"] === "missing_hp"){
                $steps = (float)($ctx["missingHpRatio"] ?? 0.0) * 10.0;
                $reduction = min(0.50, (float)$entry["value"] * $level * $steps);
                $mult *= 1.0 - $reduction;
                continue;
            }
            if(!self::conditionMatches($entry["condition"], $level, $ctx)){
                continue;
            }
            $mult *= max(0.25, 1.0 - (float)$entry["value"] * $level);
        }
        return max(0.25, $mult);
    }

    /** Flat HP healed by one heal_self proc. */
    public static function healAmount(string $id, int $level): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null || $entry["kind"] !== "heal_self"){
            return 0.0;
        }
        return max(1.0, (float)$entry["value"] * $level);
    }

    /** Flat HP healed to each nearby ally by one heal_ally proc. */
    public static function allyHealAmount(string $id, int $level): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null || $entry["kind"] !== "heal_ally"){
            return 0.0;
        }
        return max(1.0, (float)$entry["value"] * $level);
    }

    /** Vanilla-XP multiplier from xp_bonus enchants (1.0 when none). */
    public static function xpMultiplier(array $enchants): float{
        $mult = 1.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry !== null && $entry["kind"] === "xp_bonus"){
                $mult += (float)$entry["value"] * (int)$level;
            }
        }
        return min(3.0, $mult);
    }

    /** Fraction (0-0.5) of enemy set damage negation ignored. */
    public static function setNegation(array $enchants): float{
        $total = 0.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry !== null && $entry["kind"] === "set_negate"){
                $total += (float)$entry["value"] * (int)$level;
            }
        }
        return min(0.5, $total);
    }

    /** Chance (0-1) to resist a disarm proc. */
    public static function disarmResistance(array $enchants): float{
        $total = 0.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry !== null && $entry["kind"] === "disarm_resist"){
                $total += (float)$entry["value"] * (int)$level;
            }
        }
        return min(1.0, $total);
    }

    /** Fall-damage multiplier from fall_reduction enchants (0 = immune). */
    public static function fallDamageMultiplier(array $enchants): float{
        $mult = 1.0;
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry !== null && $entry["kind"] === "fall_reduction"){
                $mult *= 1.0 - min(1.0, (float)$entry["value"] * (int)$level);
            }
        }
        return $mult;
    }

    public static function explosionImmune(array $enchants): bool{
        foreach($enchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry !== null && $entry["kind"] === "explosion_immunity" && (int)$level > 0){
                return true;
            }
        }
        return false;
    }

    /** Flat magic damage for one magic_dmg / aoe_dmg / explode / lightning proc. */
    public static function magicDamageAmount(string $id, int $level): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null){
            return 0.0;
        }
        return match($entry["kind"]){
            "magic_dmg", "aoe_dmg" => max(1.0, (float)$entry["value"] * $level),
            "explode", "lightning" => (float)$entry["value"] + 0.5 * $level,
            default => 0.0,
        };
    }

    /**
     * Always-on vanilla effects for worn armor enchants.
     * @param array<string,int> $enchants
     * @param array<int,string> $excludeIds ids handled elsewhere (no duplicates)
     * @return array<int, array{effect:string,amplifier:int,duration:int}>
     */
    public static function passiveEffects(array $enchants, array $excludeIds = []): array{
        $effects = [];
        foreach($enchants as $id => $level){
            if(in_array((string)$id, $excludeIds, true)){
                continue;
            }
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry === null || (int)$level <= 0){
                continue;
            }
            $duration = $entry["duration"] > 0 ? $entry["duration"] : 45;
            if($entry["kind"] === "passive_effect" || $entry["kind"] === "effect_self"){
                if($entry["effect"] !== ""){
                    $effects[] = ["effect" => $entry["effect"], "amplifier" => $entry["amplifier"], "duration" => $duration];
                }
            }elseif($entry["kind"] === "invisibility"){
                $effects[] = ["effect" => "invisibility", "amplifier" => 0, "duration" => 45];
            }elseif($entry["kind"] === "fire_immunity"){
                $effects[] = ["effect" => "fire_resistance", "amplifier" => 0, "duration" => 45];
            }
        }
        return $effects;
    }

    /** Silence length in ticks for a silence-kind proc. */
    public static function silenceDuration(string $id, int $level): int{
        return match($id){
            "solitude", "perfect_solitude" => 60 + 40 * $level,
            "blackout" => 100,
            default => 60,
        };
    }
}
