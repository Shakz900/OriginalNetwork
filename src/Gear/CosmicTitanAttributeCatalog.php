<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * CosmicPE Titan Attributes (wiki: Titan Attributes).
 *
 * Five attributes, exclusive to Heroic Swords (golden swords on CosmicPE;
 * one attribute per sword at a time), each with 10 progressive levels.
 * Levelling on CosmicPE: apply Ultimate/Legendary Dust until the XP meter
 * fills, then survive near the Titan Altar in /end (spawns every 8 hours,
 * lasts 20 minutes); a Titan Attribute Booster skips both steps (+1 level,
 * max 1 per 24 hours); a Titan Attribute Extractor removes the orb and
 * resets its level to 1 at 100% success.
 *
 * Wiki XP curve (exact): level 1 needs 2,000 XP to upgrade, +1,000 XP per
 * subsequent level, so 9 -> 10 needs 10,000 XP.
 *
 * Combat numbers the wiki does NOT give are PLUGIN DEFAULTS, flagged
 * below: Atlas bank fraction / hit interval, Prometheus per-hit bonus and
 * cap, Kronos retention and Rage per-stack damage / cap, Eos heal fraction
 * and ally radius, Ouranos radius / target count / dilution. The wiki only
 * states the shape of each ability.
 */
final class CosmicTitanAttributeCatalog{
    public const MAX_LEVEL = 10;
    public const BOOSTER_COOLDOWN_SECONDS = 86400;

    /** @var array<string, array<string, string>> */
    private const ATTRIBUTES = [
        "atlas" => ["name" => "Atlas", "ability" => "Compound Punishment", "desc" => "A percentage of damage from attacks is combined every 2-5 attacks depending on level. Example (wiki): if you deal 10 DMG per swing, you might deal 2 DMG for 2 swings, followed by 26 DMG on your 3rd swing."],
        "eos" => ["name" => "Eos", "ability" => "Twilight Zone", "desc" => "A percentage of damage dealt by you heals nearby ally players instead of hurting the target enemy."],
        "kronos" => ["name" => "Kronos", "ability" => "Rage Rampant", "desc" => "Rage stacks do NOT fully clear when you take damage. The percentage that do clear decreases per level."],
        "ouranos" => ["name" => "Ouranos", "ability" => "Omni Combatant", "desc" => "Your damage is converted to AoE damage around your target. Damage is diluted, but all enchants can still multi-proc. Your AoE and max targets scale with level."],
        "prometheus" => ["name" => "Prometheus", "ability" => "Unstoppable Vengeance", "desc" => "Your damage is multiplied based on how many damage events you have taken since your last attack, up to a cap, with an effectiveness timeout."],
    ];

    /** @return array<string, array<string, string>> */
    public static function all(): array{ return self::ATTRIBUTES; }

    /** @return array<string, string>|null */
    public static function get(string $id): ?array{ return self::ATTRIBUTES[strtolower(trim($id))] ?? null; }

    public static function normalize(string $name): ?string{
        $key = strtolower(trim($name));
        $key = preg_replace('/[^a-z]/', '', $key) ?? "";
        if(isset(self::ATTRIBUTES[$key])){ return $key; }
        foreach(self::ATTRIBUTES as $id => $attr){
            if(strtolower($attr["name"]) === strtolower(trim($name))){ return $id; }
        }
        return null;
    }

    /** XP needed to go from $level to $level+1 (wiki: 2,000 at level 1, +1,000 per level). */
    public static function xpForLevelUp(int $level): int{
        if($level < 1){ return 2000; }
        if($level >= self::MAX_LEVEL){ return 0; }
        return 1000 * ($level + 1);
    }

    /**
     * Apply $xp to a weapon at $level; returns [newLevel, remainingXp].
     * PLUGIN DEFAULT: levelling is immediate once the XP meter fills — the
     * Titan Altar world event (survive near the altar in /end) is not
     * implemented in this plugin, so no altar wait is required.
     * @return array{int, int}
     */
    public static function applyXp(int $level, int $xp, int $gained): array{
        $level = max(1, min(self::MAX_LEVEL, $level));
        $xp = max(0, $xp) + max(0, $gained);
        while($level < self::MAX_LEVEL){
            $need = self::xpForLevelUp($level);
            if($xp < $need){ break; }
            $xp -= $need;
            $level++;
        }
        if($level >= self::MAX_LEVEL){ $xp = 0; }
        return [$level, $xp];
    }

    // ------------------------------------------------------- Atlas (pure) ---

    /** PLUGIN DEFAULT: Atlas releases banked damage every Nth hit; N runs 5 at level 1 down to 2 at level 7+ (wiki: "every 2-5 attacks depending on level"). */
    public static function atlasInterval(int $level): int{
        return max(2, 6 - (int)ceil(max(1, min(self::MAX_LEVEL, $level)) / 2));
    }

    /** PLUGIN DEFAULT: fraction of each hit's damage banked (wiki example banks 80%: 10 DMG swings become 2 DMG, then 26 DMG on the release swing). */
    public static function atlasBankFraction(int $level): float{
        return min(0.80, 0.50 + 0.03 * max(1, min(self::MAX_LEVEL, $level)));
    }

    // -------------------------------------------------- Prometheus (pure) ---

    /**
     * PLUGIN DEFAULT: +5% outgoing damage per damage event taken since
     * your last attack, capped at +25% + 5% per level (wiki gives the shape
     * — "multiplied based on how many damage events you have taken since
     * your last attack, up to a cap" — but no numbers).
     */
    public static function prometheusMultiplier(int $level, int $hitsTakenSinceAttack): float{
        $level = max(1, min(self::MAX_LEVEL, $level));
        $bonus = 0.05 * max(0, $hitsTakenSinceAttack);
        return 1.0 + min(0.25 + 0.05 * $level, $bonus);
    }

    /** PLUGIN DEFAULT: Prometheus bonus only counts hits taken within the last 10s (wiki: "with an effectiveness timeout"). */
    public const PROMETHEUS_TIMEOUT_SECONDS = 10;

    // ----------------------------------------------------- Kronos (pure) ---

    /**
     * PLUGIN DEFAULT: fraction of Rage stacks RETAINED when taking damage
     * (wiki: "Rage stacks do NOT fully clear when you take damage. The
     * percentage that do clear decreases per level" — no numbers given).
     * The Rage-stack system itself lives in CosmicTitanState and is wired
     * into CosmicGearCombatListener: +1 stack per landed hit, +2% damage
     * per stack (RAGE_DAMAGE_PER_STACK), capped at RAGE_MAX_STACKS.
     */
    public static function kronosRetention(int $level): float{
        return min(0.90, 0.10 * max(1, min(self::MAX_LEVEL, $level)));
    }

    /** PLUGIN DEFAULT: damage per Rage stack (+2% outgoing per stack). */
    public const RAGE_DAMAGE_PER_STACK = 0.02;
    /** PLUGIN DEFAULT: maximum Rage stacks (10 stacks = +20% damage). */
    public const RAGE_MAX_STACKS = 10;

    /** Outgoing damage multiplier from $stacks Rage stacks. */
    public static function rageMultiplier(int $stacks): float{
        return 1.0 + self::RAGE_DAMAGE_PER_STACK * max(0, min(self::RAGE_MAX_STACKS, $stacks));
    }

    // -------------------------------------------------------- Eos (pure) ---

    /** PLUGIN DEFAULT: fraction of damage dealt that heals nearby allies (wiki gives no number). */
    public static function eosHealFraction(int $level): float{
        return 0.02 * max(1, min(self::MAX_LEVEL, $level));
    }

    // ---------------------------------------------------- Ouranos (pure) ---

    /** PLUGIN DEFAULT: AoE radius in blocks (wiki: "AoE and max targets scale with level", no numbers). */
    public static function ouranosRadius(int $level): float{
        return 2.0 + 0.5 * max(1, min(self::MAX_LEVEL, $level));
    }

    /** PLUGIN DEFAULT: maximum extra targets hit by the AoE. */
    public static function ouranosMaxTargets(int $level): int{
        return max(1, min(self::MAX_LEVEL, $level));
    }

    /** PLUGIN DEFAULT: each extra target takes this fraction of the base damage, split across all extra targets (wiki: "Damage is diluted"). */
    public static function ouranosSecondaryDamage(float $baseDamage, int $extraTargets): float{
        if($extraTargets <= 0){ return 0.0; }
        return $baseDamage * 0.50 / $extraTargets;
    }
}
