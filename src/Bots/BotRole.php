<?php

declare(strict_types=1);

namespace Network\Core\Bots;

enum BotRole : string{
    case ATTACKER = "attacker";
    case DEFENDER = "defender";
    case SUPPORT = "support";
    case TANK = "tank";
    case ARCHER = "archer";
    /**
     * Engineer (AI physical work, 2026-12-11): base building/repair,
     * cannon operation, trap maintenance. Distinct from the Engineer
     * G-Set (player gear) — this is an AI roster role, assigned via
     * AiPhysicalService recruitment / role assignment and ticked by
     * AiPhysicalService::engineerTick().
     */
    case ENGINEER = "engineer";
}
