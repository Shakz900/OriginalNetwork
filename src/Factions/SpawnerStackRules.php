<?php

declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Monster Spawner stacking rules — wiki.cosmicpe.me/wiki/Spawner.
 *
 * Resolved contradiction: max spawner stack was 10 (2020-07-31), raised to
 * 40 (2024-12-12), then REVERTED to 10 (2025-08-05, "as we have switched
 * to points-based /f top, max spawner stack size has been reverted to 10").
 * Latest wins: 10.
 *
 * Other wiki facts: blast resistance 25; drop rate 33% normal explosion,
 * 65% lucky explosion, 100% Silk Touch pickaxe; free to mine for 5 minutes
 * after placement, then a fine of 10% of spawner value (× stack size);
 * mob stacks cap at 32,767 (2^15-1); a mob stack >= 64 does not despawn on
 * chunk reload / server restart; a stack of 1 takes no fire damage (or
 * water damage for nether mobs); spawner mobs are immobile, drop XP only
 * from melee damage, always drop loot; a spawner activates when a player
 * views its chunk (5 chunks / 80 blocks); mobs spawn 0-3 blocks above the
 * spawner (below it near Y255); one stack per mob type per chunk.
 *
 * Pure logic, covered by tests/chunk2.php.
 */
final class SpawnerStackRules{
    /** Latest wiki value (2025-08-05 reverts the 2024-12-12 raise to 40). */
    public const MAX_STACK = 10;
    public const BLAST_RESISTANCE = 25;
    public const DROP_RATE_NORMAL = 0.33;
    public const DROP_RATE_LUCKY = 0.65;
    public const DROP_RATE_SILK_TOUCH = 1.0;
    /** Free to mine for 5 minutes after placement. */
    public const FREE_MINE_SECONDS = 300;
    /** Fine after the grace period: 10% of spawner value, × stack size. */
    public const LATE_MINE_FINE_RATE = 0.10;
    public const MAX_MOB_STACK = 32767;
    /** Stacks this large survive chunk reloads and server restarts. */
    public const PERSISTENT_STACK_MIN = 64;
    /** Activation range: a player viewing the chunk (5 chunks = 80 blocks). */
    public const ACTIVATION_BLOCKS = 80;

    public static function dropRate(string $method) : float{
        return match(strtolower(trim($method))){
            "lucky" => self::DROP_RATE_LUCKY,
            "silk_touch", "silk" => self::DROP_RATE_SILK_TOUCH,
            default => self::DROP_RATE_NORMAL,
        };
    }

    /** Clamp a requested stack size to the wiki cap; returns the allowed size. */
    public static function clampStack(int $requested) : int{
        return max(0, min(self::MAX_STACK, $requested));
    }

    /** Fine for mining a spawner after the free period. 0 inside the grace. */
    public static function lateMineFine(int $spawnerValue, int $stackSize, int $placedAt, int $now) : int{
        if($now - $placedAt < self::FREE_MINE_SECONDS){ return 0; }
        return (int)round($spawnerValue * self::LATE_MINE_FINE_RATE * max(1, $stackSize));
    }

    /** A mob stack this large persists across chunk reloads / restarts. */
    public static function persistsAcrossRestart(int $mobStack) : bool{
        return $mobStack >= self::PERSISTENT_STACK_MIN;
    }

    /** Stack-of-1 mobs take no fire damage (no water damage for nether mobs). */
    public static function immuneToEnvironmentalDamage(int $mobStack) : bool{
        return $mobStack <= 1;
    }

    /** Clamp a mob stack to the 32,767 wiki cap. */
    public static function clampMobStack(int $stack) : int{
        return max(0, min(self::MAX_MOB_STACK, $stack));
    }

    /** Spawner mobs drop XP only from melee damage; loot drops regardless. */
    public static function dropsXp(string $damageSource) : bool{
        return strtolower(trim($damageSource)) === "melee";
    }
}
