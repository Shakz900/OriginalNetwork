<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Visible-AI handoff director — chunk 2, decision 2026-12-11 13:03 GMT:
 * "hopefully I can see it all too so it looks like I'm playing on a
 * multiplayer server, not just it all happening in background code."
 *
 * Three tiers, decided per AI per tick from real state:
 * - FULL: a real entity in the world (physics, pathfinding, combat).
 *   Reserved for AI near a real player, in an active fight, in a derp
 *   the player can see, or in an event the player is attending.
 * - CLIENT_ONLY: a packet-only visual (no server tick, no physics, no
 *   saving) for AI that a player can SEE but is not interacting with —
 *   idle faction members at spawn, distant AI standing around. They look
 *   like players, they move by scripted waypoints, and they promote to
 *   FULL the moment a player gets close or attacks them.
 * - SIMULATED: no entity at all. The AI keeps playing as cheap data
 *   (one decision per second or slower, batched, no physics/pathfinding/
 *   packets). When a player goes to where a simulated AI is, the AI must
 *   be there doing what the simulation said — the handoff is seamless
 *   because the simulation keeps the AI's position, gear and activity.
 *
 * Caps (measured targets — see docs/PERFORMANCE-2026-12-11.md; the live
 * layer measures real tick time and lowers the FULL cap if the server
 * cannot hold 20 TPS): at most 40 FULL entities, at most 160
 * client-only visuals, the remaining ~150+ AI simulated.
 *
 * Derp PvP priority (2026-12-11 13:06 GMT): a derp fight in front of a
 * player is never degraded — the TPS guard sheds far-away idle AI first,
 * never PvP the player can see.
 *
 * Thinking is staggered: each AI thinks on one tick in twenty (its own
 * slot), so 298 AI never all think on the same tick.
 *
 * Pure logic, covered by tests/chunk2.php.
 */
final class VisibleAiDirector{
    public const MAX_FULL_ENTITIES = 40;
    public const MAX_CLIENT_ONLY = 160;
    /** Below 18 TPS the guard starts shedding; below 15 it sheds hard. */
    public const TPS_MEDIUM = 18.0;
    public const TPS_CRITICAL = 15.0;
    /** An AI within this distance of a real player gets a FULL entity. */
    public const FULL_ENTITY_DISTANCE = 96.0;  // 6 chunks (widened 2026-12-12: bases sit 90-140 blocks out, 64 meant spawn saw almost nobody FULL)
    /** An AI within this distance is visible enough for a client-only NPC. */
    public const CLIENT_ONLY_DISTANCE = 192.0; // 12 chunks
    /** Think slots: one tick in twenty per AI. */
    public const THINK_SLOTS = 20;

    public const TIER_FULL = "full";
    public const TIER_CLIENT_ONLY = "client_only";
    public const TIER_SIMULATED = "simulated";

    /**
     * Decide an AI's tier. $context: distanceToNearestPlayer (blocks, or
     * null when no player is online), inFight, inVisibleDerp, inEvent,
     * isStaticNpc (shopkeeper / idle at spawn), tps, fullEntitiesNow.
     */
    public static function tierFor(array $context) : string{
        $distance = $context["distance"] ?? null;
        $tps = (float)($context["tps"] ?? 20.0);
        $inFight = (bool)($context["inFight"] ?? false);
        $inVisibleDerp = (bool)($context["inVisibleDerp"] ?? false);
        $inEvent = (bool)($context["inEvent"] ?? false);
        $isStaticNpc = (bool)($context["isStaticNpc"] ?? false);
        $fullNow = (int)($context["fullEntitiesNow"] ?? 0);

        // Derp PvP in front of a player is never degraded.
        if($inVisibleDerp && ($inFight || $distance !== null && $distance <= self::FULL_ENTITY_DISTANCE)){
            return self::TIER_FULL;
        }
        // A fight or event near a player always gets a real entity.
        if($inFight || $inEvent){
            if($distance === null || $distance <= self::FULL_ENTITY_DISTANCE){
                if($fullNow < self::MAX_FULL_ENTITIES || $tps >= self::TPS_MEDIUM){
                    return self::TIER_FULL;
                }
            }
        }
        // TPS guard: below 15 TPS, only fights in front of a player stay FULL.
        if($tps < self::TPS_CRITICAL){
            if($inFight && $distance !== null && $distance <= self::FULL_ENTITY_DISTANCE){
                return self::TIER_FULL;
            }
            if($distance !== null && $distance <= self::CLIENT_ONLY_DISTANCE){
                return self::TIER_CLIENT_ONLY;
            }
            return self::TIER_SIMULATED;
        }
        // Normal operation.
        if($distance !== null && $distance <= self::FULL_ENTITY_DISTANCE && $fullNow < self::MAX_FULL_ENTITIES){
            return self::TIER_FULL;
        }
        if($isStaticNpc || ($distance !== null && $distance <= self::CLIENT_ONLY_DISTANCE)){
            return self::TIER_CLIENT_ONLY;
        }
        return self::TIER_SIMULATED;
    }

    /** Which tick slot (0–19) an AI thinks on, from its stable index. */
    public static function thinkSlot(int $aiIndex) : int{
        return $aiIndex % self::THINK_SLOTS;
    }

    public static function shouldThink(int $aiIndex, int $tick) : bool{
        return ($tick % self::THINK_SLOTS) === self::thinkSlot($aiIndex);
    }

    /** TPS guard state: normal / medium (shed idle) / critical (shed hard). */
    public static function tpsGuardState(float $tps) : string{
        if($tps < self::TPS_CRITICAL){ return "critical"; }
        if($tps < self::TPS_MEDIUM){ return "medium"; }
        return "normal";
    }

    /**
     * How many FULL entities the guard allows at this TPS. Normal: the
     * full cap. Medium: half. Critical: only the 8 closest fighters.
     */
    public static function fullEntityBudget(float $tps) : int{
        if($tps < self::TPS_CRITICAL){ return 8; }
        if($tps < self::TPS_MEDIUM){ return (int)(self::MAX_FULL_ENTITIES / 2); }
        return self::MAX_FULL_ENTITIES;
    }
}
