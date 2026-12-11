<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Warzone-Edge Derp tactics — pure decisions, no server needed.
 *
 * These are the "think like a human player" rules for derp fights, in the
 * same style as AiFactionBrain (pure/static, testable) and BotFightPlanner
 * (which already refuses to chase into a trap spot — see
 * BotFightPlanner::shouldChase($targetNearTrapSpot)). The live layer
 * (DerpService) feeds these functions real state — gear, health, numbers,
 * memory of who died in this derp before — never a bare random roll.
 *
 * - Exterior baiting: an owner bot fights with its back to its own derp,
 *   strafing so knockback pushes the enemy toward the open roof funnel.
 * - Retreat & funnel: when low on health (personality retreat threshold)
 *   or outnumbered, the owner retreats onto the lip/roof to bait the
 *   chaser into falling down the shaft.
 * - Bottom ambush: once a player lands in the water chamber, the
 *   safe-room defenders swarm the slit and focus the trapped target.
 * - Trap-awareness (non-owners): an enemy AI must NOT blindly chase a
 *   retreating owner onto the lip / down the shaft. It weighs the trap
 *   (defenders manning the safe-room, whether it died in this derp
 *   before, whether the target is actually dying or just baiting) and
 *   only chases in when the risk is worth it. Derp combat is open PvP
 *   ground: non-owners CAN enter and fight inside an enemy derp — they
 *   just have to decide it is worth it, like a player would.
 */
final class DerpTactics{
    /**
     * Owner baiting position: the point on the derp's roof edge between
     * the enemy and the derp centre — back to the derp, enemy in front,
     * so the bot's knockback pushes the enemy toward the funnel.
     * Returns [x, z] (roof level).
     */
    public static function baitPosition(array $derp, array $enemyPos): array{
        $cx = (float)$derp["cx"]; $cz = (float)$derp["cz"];
        $dx = $cx - (float)$enemyPos[0];
        $dz = $cz - (float)$enemyPos[1];
        $len = hypot($dx, $dz);
        if($len < 0.001){ return [$cx, $cz]; }
        // Shell half-width: 5 for an 11x11 shell (the edge facing the enemy).
        $edge = (float)((int)(DerpRules::SHELL_SIZE / 2));
        return [$cx - ($dx / $len) * $edge, $cz - ($dz / $len) * $edge];
    }

    /** Roof/lip rally point for a retreating owner: the roof centre. */
    public static function lipRallyPoint(array $derp): array{
        return [(float)$derp["cx"] + 0.5, (float)$derp["cz"] + 0.5];
    }

    /**
     * Should this owner bot retreat onto the lip/roof right now?
     * Human rule: run when hurt below your personality's retreat line, or
     * when outnumbered and the enemy is pressing — but only if the derp
     * is close enough to reach (within $derpDistance blocks).
     */
    public static function shouldRetreatToLip(float $healthRatio, int $allies, int $enemies, string $archetype, float $derpDistance): bool{
        if($derpDistance > 24.0){ return false; }
        $threshold = AiFactionPersonality::retreatHealthRatio($archetype);
        if($healthRatio <= $threshold){ return true; }
        return $enemies >= $allies + 2 && $healthRatio < 0.6;
    }

    /**
     * Trap-awareness: should a NON-OWNER bot chase a retreating enemy
     * onto the lip / down the shaft? Refuse when the trap is live
     * (defenders manning the safe-room) and the target is baiting rather
     * than dying; allow when the target is genuinely about to die and the
     * room is empty, or when we have overwhelming numbers. A previous
     * death in this exact derp (memory) makes the bot refuse unless the
     * target is nearly dead.
     */
    public static function shouldChaseIntoDerp(
        float $ownHealth,
        float $enemyHealth,
        int $allies,
        int $enemies,
        bool $defendersManning,
        bool $diedHereBefore,
        bool $targetOnLip
    ) : bool{
        if(!$targetOnLip){ return true; }
        // Target is on/near the lip: this is the trap moment.
        if($defendersManning){
            // Room manned + target nearly dead + we outnumber them: go in.
            if($enemyHealth < 0.15 && $allies > $enemies){ return true; }
            return false;
        }
        if($diedHereBefore && $enemyHealth >= 0.20){ return false; }
        if($ownHealth < 0.35 && $enemyHealth > $ownHealth){ return false; }
        if($enemies > $allies + 1){ return false; }
        return true;
    }

    /** Should the safe-room defenders ambush right now? (Trapped players + defenders ready.) */
    public static function shouldAmbush(int $trappedCount, int $defendersReady): bool{
        return $trappedCount > 0 && $defendersReady > 0;
    }

    /**
     * Slit focus target: the trapped player with the lowest health ratio
     * (focus the weak target, like a human team would). $trapped is
     * player-key => ["health_ratio" => float, "distance" => float].
     */
    public static function slitTarget(array $trapped): ?string{
        $best = null; $bestScore = PHP_FLOAT_MAX;
        foreach($trapped as $key => $entry){
            $score = (float)($entry["health_ratio"] ?? 1.0) * 100.0 + (float)($entry["distance"] ?? 0.0) * 0.5;
            if($score < $bestScore){ $bestScore = $score; $best = (string)$key; }
        }
        return $best;
    }

    /**
     * Is this fight over the derp worth contesting at all? (Expected
     * value, same shape as AiFactionBrain::expectedValue.) A derp fight
     * is worth it when the loot (trapped enemy's gear / the derp itself)
     * outweighs the risk of falling in.
     */
    public static function derpFightWorthIt(float $winChance, int $loot, int $risk): bool{
        return AiFactionBrain::expectedValue($winChance, $loot, $risk) > 0.0;
    }
}
