<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Blood Lust (Legendary, max 6, Chestplate) — wiki (Enchanting table):
 * "A chance to heal you whenever an enemy player within 7x7 blocks is
 * damaged by the Bleed enchantment."
 *
 * Was NOT IMPLEMENTED: the wiki Bleed enchant deals no damage, so the
 * trigger could never fire. BleedService now deals real bleed damage,
 * which makes this trigger real. The wiki publishes no heal numbers,
 * so every number below is a PLUGIN DESIGN DECISION, not wiki canon.
 *
 * Design decisions:
 * - Trigger: a bleed tick damages an enemy of the Blood Lust wearer
 *   within 7 blocks of the wearer (the wiki's 7x7 area). The heal
 *   fires from the bleed tick itself, in CosmicEnchantmentPassiveTask
 *   (the 1-second combat tick) — NOT from a weapon-proc roll, and NOT
 *   on a hit. Blood Lust does nothing on a non-bleeding target: no
 *   heal, no bonus damage.
 * - The "chance" in the wiki text is inherited from the Bleed proc
 *   itself: once the target is bleeding, EVERY bleed tick heals.
 *   There is no second roll (the catalogue chance for Blood Lust is 0
 *   and the proc engine would never roll it as a passive enchant).
 * - Heal: 1.0 HP per Blood Lust level per bleed tick (L1 = 1 HP/s,
 *   L6 = 6 HP/s while a nearby enemy bleeds).
 * - Deep Bleed synergy (wiki, Deep Bleed): "heal allied players with
 *   Blood Lust for up to 200% more". Multiplier = 1 + min(2.0,
 *   0.5 x Deep Bleed level on the bleeding source), i.e. up to 3x
 *   the base heal at Deep Bleed VI. The Deep Bleed level is captured
 *   on the bleed state at apply time (BleedService::apply).
 * - Only ONE Blood Lust wearer heals per bleed tick per victim? No:
 *   every wearer within 7 blocks of the bleeding enemy heals — each
 *   wearer is healed by their own Blood Lust. Same-faction members,
 *   allies and truces of the wearer never count as the bleeding
 *   "enemy" (the victim must be hostile to the wearer).
 */
final class BloodLustRules{
    /** PLUGIN DESIGN DECISION: wiki 7x7 area, as a radius in blocks. */
    public const RADIUS = 7.0;
    /** PLUGIN DESIGN DECISION: HP healed per Blood Lust level per bleed tick. */
    public const HEAL_PER_LEVEL_PER_TICK = 1.0;
    /** PLUGIN DESIGN DECISION: Deep Bleed heal multiplier per Deep Bleed level (capped at +200%). */
    public const DEEP_BLEED_MULTIPLIER_PER_LEVEL = 0.5;
    /** PLUGIN DESIGN DECISION: Deep Bleed heal multiplier cap (+200% = 3x total). */
    public const DEEP_BLEED_MULTIPLIER_CAP = 2.0;

    public static function radius() : float{
        return self::RADIUS;
    }

    /** Pure maths: HP healed by one bleed tick for a wearer at $bloodLustLevel. */
    public static function healPerTick(int $bloodLustLevel, int $deepBleedLevel = 0) : float{
        if($bloodLustLevel < 1){
            return 0.0;
        }
        $multiplier = 1.0 + min(self::DEEP_BLEED_MULTIPLIER_CAP, self::DEEP_BLEED_MULTIPLIER_PER_LEVEL * max(0, $deepBleedLevel));
        return self::HEAL_PER_LEVEL_PER_TICK * $bloodLustLevel * $multiplier;
    }

    /** Pure maths: the Deep Bleed heal multiplier alone (1.0 with no Deep Bleed). */
    public static function deepBleedMultiplier(int $deepBleedLevel) : float{
        return 1.0 + min(self::DEEP_BLEED_MULTIPLIER_CAP, self::DEEP_BLEED_MULTIPLIER_PER_LEVEL * max(0, $deepBleedLevel));
    }
}
