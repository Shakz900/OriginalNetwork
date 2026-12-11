<?php

declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * DeceptionConfig — server-configurable on/off + severity for AI deception.
 *
 * PLUGIN DESIGN DECISION (2026-12-11, Shaakir): the CosmicPE wiki publishes
 * NO deception mechanic, so every number here is an OriginalNetwork design
 * choice, never wiki canon. Server owners can turn the whole system off or
 * cap how far a deception may go without touching code.
 *
 * Severity levels:
 * - "low":    only price fibs (lowball-then-bait, false scarcity) — the
 *             player loses nothing except a worse price they can walk from.
 * - "medium": + item swaps in unprotected trades (promised vs actual item
 *             differs, always inspectable before accepting).
 * - "high":   + honour-then-betray on agreements (break a truce/deal for a
 *             gain, with the full reputation/grudge consequences).
 * Default is "medium". Severity never lifts the hard safety bounds:
 * new-player protection, the per-deception value cap, the ban on
 * irreplaceable items, and the ban on escrow/AH/jackpot deception all
 * apply at every severity.
 */
final class DeceptionConfig{
    public const SEVERITY_LOW = "low";
    public const SEVERITY_MEDIUM = "medium";
    public const SEVERITY_HIGH = "high";
    public const SEVERITIES = [self::SEVERITY_LOW, self::SEVERITY_MEDIUM, self::SEVERITY_HIGH];

    public function __construct(
        public readonly bool $enabled = true,
        public readonly string $maxSeverity = self::SEVERITY_MEDIUM,
        public readonly int $maxValuePerDeception = DeceptionService::MAX_VALUE_PER_DECEPTION,
        public readonly int $newPlayerProtectionSeconds = DeceptionService::NEW_PLAYER_PROTECTION_SECONDS,
    ){
    }

    /** Severity rank: low 1 < medium 2 < high 3. Unknown strings rank 0 (nothing allowed). */
    public static function severityRank(string $severity) : int{
        return match(strtolower($severity)){
            self::SEVERITY_LOW => 1,
            self::SEVERITY_MEDIUM => 2,
            self::SEVERITY_HIGH => 3,
            default => 0,
        };
    }

    public function allowsSeverity(string $severity) : bool{
        return self::severityRank($severity) <= self::severityRank($this->maxSeverity);
    }

    /** Read from config.yml "deception": enabled / max-severity / max-value-per-deception. */
    public static function fromArray(array $cfg) : self{
        $enabled = (bool)($cfg["enabled"] ?? true);
        $severity = strtolower((string)($cfg["max-severity"] ?? $cfg["maxSeverity"] ?? self::SEVERITY_MEDIUM));
        if(!in_array($severity, self::SEVERITIES, true)){ $severity = self::SEVERITY_MEDIUM; }
        $maxValue = max(0, (int)($cfg["max-value-per-deception"] ?? $cfg["maxValuePerDeception"] ?? DeceptionService::MAX_VALUE_PER_DECEPTION));
        $protection = max(0, (int)($cfg["new-player-protection-seconds"] ?? $cfg["newPlayerProtectionSeconds"] ?? DeceptionService::NEW_PLAYER_PROTECTION_SECONDS));
        return new self($enabled, $severity, $maxValue, $protection);
    }

    /** @return array<string, mixed> */
    public function toArray() : array{
        return [
            "enabled" => $this->enabled,
            "maxSeverity" => $this->maxSeverity,
            "maxValuePerDeception" => $this->maxValuePerDeception,
            "newPlayerProtectionSeconds" => $this->newPlayerProtectionSeconds,
        ];
    }
}
