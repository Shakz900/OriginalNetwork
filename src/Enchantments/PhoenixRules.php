<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Phoenix death-save (Checkpoint 2.1 fix). Before this, the armour-proc
 * loop routed Phoenix through the registry "heal_self" branch and
 * `continue`d before ever reaching the death-save switch, so the save
 * was unreachable: a lethal hit killed the wearer and Phoenix merely
 * healed a corpse-to-be. The save is deterministic on a lethal hit
 * (that is the enchant's promise — "when you would die, rise again"),
 * bounded by the catalogue cooldown so it cannot chain-save forever.
 */
final class PhoenixRules{
    /** HP the wearer rises with, scaled by level, capped. */
    public static function reviveHealth(int $level, float $maxHealth) : float{
        return min($maxHealth, 8.0 + 4.0 * max(1, $level));
    }

    public static function shouldSave(float $finalDamage, float $currentHealth, int $cooldownUntil, int $now) : bool{
        return $finalDamage >= $currentHealth && $currentHealth > 0.0 && $now >= $cooldownUntil;
    }
}
