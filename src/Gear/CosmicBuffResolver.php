<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Pure combat/economy maths for the buffs that used to be data-only:
 * Stronghold perks, outpost-tier multipliers and rank-tier multipliers
 * (wiki: Stronghold, Outpost, Player Ranks pages, read 2026-12-11).
 *
 * Every function here takes plain values and returns a plain value, so
 * tests/run.php can prove each perk changes a computed number without a
 * Bedrock server. The listeners/services resolve "does this player have
 * it" (faction ownership, rank) and feed the booleans in.
 *
 * Wiki numbers used verbatim:
 * - Infernal: -10% /enchanter discount, +15% damage to players in heroic
 *   armour, no /ah tax. Frozen: +20% faction point multiplier, higher
 *   /sell price on Emerald/Gold/Iron Block, -2.5% Coin Flip tax, +10%
 *   bonus /jackpot tickets. Abyssal: negate all enemy armour set bonuses,
 *   33% chance to negate Monopoly effect, 1.5x custom block generator
 *   output, +10% mob spawner spawn rates.
 * - Outpost tiers: Trainee 1.25x XP / 1.25x mcMMO / +10% damage to players
 *   in heroic armour / +7.5% chance to bypass Heroic Armor defensive
 *   buffs; Hero 1.5x XP / 1.5x mcMMO / +10% Soul Enchant Damage; Vanilla
 *   1.75x XP / 1.75x mcMMO.
 * - Outpost monsters: all deal 16 HP damage (spider 50 HP, zombie /
 *   skeleton 20 HP).
 * - Ranks: mcMMO multiplier Tier 2-4 2.0x, Tier 5 3.0x, Heroic /
 *   Interstellar 4.0x; Heroic +5% /sell, +25% XP from spawner mobs, 10%
 *   chance to not consume a book / not destroy an item on apply;
 *   Interstellar +10% book apply success.
 *
 * PLUGIN DEFAULTS (flagged — the wiki gives no number):
 * - Frozen "higher /sell price" is +10% on the three block items.
 * - Eos ally heal radius is 8 blocks.
 * - Rage is +2% damage per stack, capped at 10 stacks (see
 *   CosmicTitanAttributeCatalog::RAGE_*).
 */
final class CosmicBuffResolver{
    /** Wiki: Frozen "Higher /sell price" — items it applies to. */
    public const FROZEN_SELL_BOOST_ITEMS = ["emerald_block", "gold_block", "iron_block"];
    /** PLUGIN DEFAULT: Frozen sell boost is +10% (wiki: "Higher", no number). */
    public const FROZEN_SELL_BOOST_PERCENT = 10;
    /** Wiki: Infernal -10% /enchanter discount. */
    public const INFERNAL_ENCHANTER_DISCOUNT_PERCENT = 10;
    /** Wiki: Frozen +20% faction point multiplier. */
    public const FROZEN_FACTION_POINT_MULTIPLIER = 1.2;
    /** Wiki: Infernal +15% damage to players in heroic armour. */
    public const INFERNAL_HEROIC_DAMAGE_PERCENT = 15;
    /** Wiki: all outpost monsters deal 16 HP damage. */
    public const OUTPOST_MONSTER_DAMAGE = 16.0;
    /** PLUGIN DEFAULT: Eos heals allies within 8 blocks of the holder. */
    public const EOS_ALLY_RADIUS_BLOCKS = 8.0;
    /** Wiki: Abyssal 33% chance to negate Monopoly effect. */
    public const ABYSSAL_MONOPOLY_NEGATE_CHANCE = 0.33;

    /** Enchanter XP cost after the Infernal -10% discount (floored, min 0). */
    public static function enchanterCost(int $baseCost, bool $infernalDiscount) : int{
        if(!$infernalDiscount){ return max(0, $baseCost); }
        return (int)floor(max(0, $baseCost) * (100 - self::INFERNAL_ENCHANTER_DISCOUNT_PERCENT) / 100);
    }

    /** /ah fee on a sale: the flat fee rate, or 0 for Infernal owners (wiki: "No /ah Tax"). */
    public static function ahFee(int $price, float $feeRate, bool $noAhTax) : int{
        if($noAhTax){ return 0; }
        return (int)floor(max(0, $price) * $feeRate);
    }

    /**
     * Per-item sell price: catalog price x the wiki +5% /sell buff
     * ($wikiBuff, 1.05 on /sell; 1.0 on the /shop sell path, which never had
     * the buff) x Frozen +10% on the three block items x Heroic +5%.
     */
    public static function sellUnitPrice(int $baseSell, float $wikiBuff, bool $frozenBoost, bool $heroicSellBonus) : int{
        $mult = $wikiBuff;
        if($frozenBoost){ $mult *= 1.0 + self::FROZEN_SELL_BOOST_PERCENT / 100; }
        if($heroicSellBonus){ $mult *= 1.05; }
        return (int)floor(max(0, $baseSell) * $mult);
    }

    /** Faction points after the Frozen +20% multiplier. */
    public static function factionPoints(int $amount, bool $frozenMultiplier) : int{
        return (int)floor(max(0, $amount) * ($frozenMultiplier ? self::FROZEN_FACTION_POINT_MULTIPLIER : 1.0));
    }

    /**
     * Mining XP drop: base x outpost XP multiplier (1.25/1.5/1.75 for the
     * controlling faction) x rank mcMMO multiplier (mining is a mcMMO
     * gathering skill; its XP drops are this plugin's mcMMO-XP channel)
     * x mask XP multiplier (Pilgrim 1.25x).
     */
    public static function miningXp(int $baseXp, float $outpostXpMult, float $rankMcmmoMult, float $maskXpMult) : int{
        return (int)ceil(max(0, $baseXp) * $outpostXpMult * $rankMcmmoMult * $maskXpMult);
    }

    /** mcMMO XP (xp_bonus enchant procs: Nimble/Skilling/Training): base x rank x outpost mcMMO multipliers. */
    public static function mcmmoXp(int $baseXp, float $rankMcmmoMult, float $outpostMcmmoMult) : int{
        return max(1, (int)round(max(0, $baseXp) * $rankMcmmoMult * $outpostMcmmoMult));
    }

    /**
     * Outgoing damage multiplier from Stronghold + outpost-tier perks.
     * $outpostTier is the FactionOutpostService::TIERS entry for the
     * attacker's faction (null when it owns no tiered outpost).
     * - Infernal +15% vs heroic armour; Trainee outpost +10% vs heroic
     *   armour; Hero outpost +10% Soul Enchant damage (held weapon carries
     *   a soul-tier enchant).
     */
    public static function combatDamageMultiplier(bool $attackerInfernal, bool $victimHeroicArmor, ?array $outpostTier, bool $attackerHasSoulEnchant) : float{
        $mult = 1.0;
        if($victimHeroicArmor){
            if($attackerInfernal){ $mult *= 1.0 + self::INFERNAL_HEROIC_DAMAGE_PERCENT / 100; }
            $mult *= 1.0 + (float)($outpostTier["heroic_armor_damage_percent"] ?? 0) / 100;
        }
        if($attackerHasSoulEnchant){
            $mult *= 1.0 + (float)($outpostTier["soul_enchant_damage_percent"] ?? 0) / 100;
        }
        return $mult;
    }

    /**
     * Eos (Twilight Zone): a fraction of the damage dealt heals nearby
     * allies instead of hurting the target. Returns [damage the target
     * actually takes, heal per ally] — the diverted damage is split evenly
     * across the allies in range (0 allies => no diversion).
     * @return array{float, float}
     */
    public static function eosSplit(float $damage, int $level, int $allyCount) : array{
        if($allyCount <= 0 || $damage <= 0.0){ return [max(0.0, $damage), 0.0]; }
        $diverted = max(0.0, $damage) * CosmicTitanAttributeCatalog::eosHealFraction($level);
        return [max(0.0, $damage - $diverted), $diverted / $allyCount];
    }

    /** Abyssal 33% chance to negate a Monopoly effect ($roll in [0, 1)). */
    public static function monopolyNegated(bool $attackerOwnsAbyssal, float $roll) : bool{
        return $attackerOwnsAbyssal && $roll < self::ABYSSAL_MONOPOLY_NEGATE_CHANCE;
    }

    /** Wiki outpost-monster damage, or null when the damager is not a tiered-outpost monster. */
    public static function outpostMonsterDamage(bool $isOutpostMonster) : ?float{
        return $isOutpostMonster ? self::OUTPOST_MONSTER_DAMAGE : null;
    }
}
