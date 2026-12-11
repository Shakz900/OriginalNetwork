<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Pure combat maths for Item Mods + Masks.
 *
 * All inputs are plain id lists (no PocketMine objects), so this is
 * unit-testable. The combat listener collects the ids from the attacker's
 * weapon/armor and the victim's armor/helmet and feeds them here.
 *
 * Multipliers compose multiplicatively and incoming reduction is clamped
 * so damage can never go below 10% of base from gear alone. Flags that
 * need a dedicated hook (immunities, dodge) are exposed via flags() /
 * dodgeChance() and honoured by the listener.
 */
final class CosmicGearCombat{
    /**
     * Outgoing damage multiplier for the attacker.
     * @param string[] $weaponMods mods on the held weapon
     * @param string[] $armorMods  mods on all worn armor pieces
     * @param string[] $maskIds    masks on the worn helmet
     * @param string   $weaponKind "sword"|"axe"|"bow"|"pickaxe"|"other"
     */
    public static function attackerOutgoing(array $weaponMods, array $armorMods, array $maskIds, string $weaponKind, bool $viaBow, bool $vsBoss): float{
        $mult = 1.0;
        foreach($weaponMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            if($mod === null){ continue; }
            $mult *= 1.0 + (float)($mod["out"] ?? 0.0);
            if($weaponKind === "axe"){ $mult *= 1.0 + (float)($mod["axeOut"] ?? 0.0); }
            if($weaponKind === "sword"){ $mult *= 1.0 + (float)($mod["swordOut"] ?? 0.0); }
            if($viaBow){ $mult *= 1.0 + (float)($mod["bowOut"] ?? 0.0); }
            if($vsBoss){ $mult *= 1.0 + (float)($mod["bossOut"] ?? 0.0) + (float)($mod["pveOut"] ?? 0.0); }
        }
        foreach($armorMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            if($mod === null){ continue; }
            $mult *= 1.0 + (float)($mod["out"] ?? 0.0);
            if($viaBow){ $mult *= 1.0 + (float)($mod["bowOut"] ?? 0.0); }
            if($vsBoss){ $mult *= 1.0 + (float)($mod["bossOut"] ?? 0.0) + (float)($mod["pveOut"] ?? 0.0); }
        }
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask === null){ continue; }
            $mult *= 1.0 + (float)($mask["out"] ?? 0.0);
            if($vsBoss){ $mult *= 1.0 + (float)($mask["pveOut"] ?? 0.0); }
        }
        return $mult;
    }

    /**
     * Incoming damage multiplier for the victim (before the attacker's
     * outgoing multiplier is applied by the caller).
     * @param string[] $armorMods mods on all worn armor pieces
     * @param string[] $maskIds   masks on the worn helmet
     * @param string[] $attackerMaskIds masks on the attacker's helmet (for
     *        enemy-side reductions such as Monopoly / Party -5% ENEMY DMG)
     */
    public static function victimIncoming(array $armorMods, array $maskIds, array $attackerMaskIds, bool $fromProjectile, bool $fromBoss): float{
        $reduction = 0.0;
        foreach($armorMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            if($mod === null){ continue; }
            $reduction += (float)($mod["in"] ?? 0.0);
            if($fromProjectile){ $reduction += (float)($mod["projIn"] ?? 0.0); }
        }
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask === null){ continue; }
            $reduction += (float)($mask["in"] ?? 0.0);
            if($fromBoss){ $reduction += (float)($mask["pveIn"] ?? 0.0); }
        }
        foreach($attackerMaskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask === null){ continue; }
            // Monopoly / Party reduce the ENEMY's damage: worn by the
            // attacker, they reduce the damage the victim takes.
            $reduction += (float)($mask["enemyOut"] ?? 0.0);
        }
        return max(0.10, 1.0 - $reduction);
    }

    /** Extra max hearts from worn mods + masks (each heart = 2 HP). */
    public static function maxHeartsBonus(array $armorMods, array $maskIds): int{
        $hearts = 0;
        foreach($armorMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            if($mod !== null){ $hearts += (int)($mod["hearts"] ?? 0); }
        }
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask !== null){ $hearts += (int)($mask["hearts"] ?? 0); }
        }
        return $hearts;
    }

    /** Combined dodge chance from worn mods + masks (additive, capped at 25%). */
    public static function dodgeChance(array $armorMods, array $maskIds): float{
        $chance = 0.0;
        foreach($armorMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            if($mod !== null){ $chance += (float)($mod["dodge"] ?? 0.0); }
        }
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask !== null){ $chance += (float)($mask["dodge"] ?? 0.0); }
        }
        return min(0.25, $chance);
    }

    /** XP/drop multiplier from masks (Pilgrim +25%). */
    public static function xpMultiplier(array $maskIds): float{
        $mult = 1.0;
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask !== null){ $mult *= (float)($mask["xpMult"] ?? 1.0); }
        }
        return $mult;
    }

    /** Spawner mob multiplier from masks (Bunny 1.65x). */
    public static function spawnerMultiplier(array $maskIds): float{
        $mult = 1.0;
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            if($mask !== null){ $mult *= (float)($mask["spawnerMult"] ?? 1.0); }
        }
        return $mult;
    }

    /**
     * Union of flag tokens from weapon mods, armor mods and masks.
     * @param string[] $weaponMods
     * @param string[] $armorMods
     * @param string[] $maskIds
     * @return string[]
     */
    public static function flags(array $weaponMods, array $armorMods, array $maskIds): array{
        $flags = [];
        foreach($weaponMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            foreach((array)($mod["flags"] ?? []) as $flag){ $flags[$flag] = true; }
        }
        foreach($armorMods as $id){
            $mod = CosmicItemModCatalog::get($id);
            foreach((array)($mod["flags"] ?? []) as $flag){ $flags[$flag] = true; }
        }
        foreach($maskIds as $id){
            $mask = CosmicMaskCatalog::get($id);
            foreach((array)($mask["flags"] ?? []) as $flag){ $flags[$flag] = true; }
        }
        return array_keys($flags);
    }

    public static function hasFlag(array $flags, string $flag): bool{
        return in_array($flag, $flags, true);
    }
}
