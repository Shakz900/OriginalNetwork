<?php
declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Explicit cap on concurrent AI agent entities during events.
 *
 * WISHLIST-CHECKLIST.md §8: "no explicit cap found on concurrent AI
 * agent entities during events (updateAiFactionAgents) — live spawn
 * counts unverified." This cap closes that gap.
 *
 * Numbers stay consistent with the existing guards in
 * docs/PERFORMANCE-2026-12-11.md:
 * - Visible-AI FULL cap: 32 normal / 16 medium (<18 TPS) / 8 critical
 *   (<15 TPS) — VisibleAiDirector::fullEntityBudget().
 * - Derp visible entities: 24 normal / 12 degraded (<18 TPS) / 0
 *   critical (<15 TPS).
 * Event AI entities are the same kind of cost as derp entities
 * (real Human entities with brains, in front of players), so the event
 * cap follows the DERP tiers, not the director tiers: 24 / 12 / 0.
 * The 10-second hysteresis on downgrade (derps) applies at the spawn
 * site — this class is the pure budget decision; the caller holds the
 * last-degradation timestamp.
 *
 * The cap counts live Human AI agent entities spawned for events
 * (FactionCampaignService::$aiAgents + event assignments + derp
 * defenders/skirmishers are all the same pool of visible entities in
 * practice; the spawn site counts what it can see — see the wiring
 * snippet in docs/BASE-DEFENCE-UPGRADES-2026-12-11.md).
 * Simulated (non-entity) AI is uncapped: shedding entities never
 * stops the simulation, it only stops spawning bodies.
 */
final class EventAiCap{
    /** Max concurrent AI agent entities during events at healthy TPS. */
    public const MAX_EVENT_AI_ENTITIES = 24;
    /** Medium TPS: half the cap (mirrors the derp 24 -> 12 degrade). */
    public const MAX_EVENT_AI_ENTITIES_DEGRADED = 12;
    /** Critical TPS: no event AI entities at all (mirrors derps -> 0). */
    public const MAX_EVENT_AI_ENTITIES_CRITICAL = 0;

    /** TPS thresholds, shared with VisibleAiDirector (18 / 15). */
    public const TPS_MEDIUM = 18.0;
    public const TPS_CRITICAL = 15.0;

    /** Event AI entity budget at this TPS: 24 / 12 / 0. */
    public static function budgetForTps(float $tps) : int{
        if($tps < self::TPS_CRITICAL){ return self::MAX_EVENT_AI_ENTITIES_CRITICAL; }
        if($tps < self::TPS_MEDIUM){ return self::MAX_EVENT_AI_ENTITIES_DEGRADED; }
        return self::MAX_EVENT_AI_ENTITIES;
    }

    /** May one more event AI entity spawn right now? */
    public static function canSpawn(int $liveEventEntities, float $tps) : bool{
        if($liveEventEntities < 0){ return false; }
        return $liveEventEntities < self::budgetForTps($tps);
    }
}
