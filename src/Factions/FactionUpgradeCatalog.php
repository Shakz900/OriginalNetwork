<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Faction upgrade catalogue — plugin design decisions (2026-12-11).
 *
 * The wiki page "Faction Upgrades" is an EMPTY STUB (docs/wiki/
 * 02-FACTIONS-RAIDING.md §2: no list, no costs, no tiers). Only three
 * upgrade names are known from mentions elsewhere on the wiki:
 * "Faction Power Boost" (up to +100 base power), "Explosive Expert"
 * (source of Anti-Gravity TNT) and "Max Friendly Relations" (relations
 * limit to 2). No costs in $/souls and no tier counts are published
 * anywhere. This list is therefore a PLUGIN DESIGN DECISION, not wiki
 * canon — every entry below is labelled with where its effect is
 * actually consumed, and an upgrade with no consumed effect is not
 * shipped (see docs/BASE-DEFENCE-UPGRADES-2026-12-11.md for the two
 * candidates that were dropped and why).
 *
 * Costs are PLUGIN DEFAULTS. Cost per level = base cost x level
 * (level 1 cheapest, level 5 most expensive). Max level 5 everywhere,
 * matching the existing progression shape.
 *
 * Shipped upgrades (all 5 pre-existing ones verified consumed, plus
 * one new one):
 * - territory: +2 claim power per level — consumed by
 *   FactionProgressionService::bonusPower() -> FactionTerritoryService::
 *   claimPower() / regeneratePower() cap.
 * - power: +5 claim power per level — consumed the same way. (Wiki
 *   "Faction Power Boost" gives up to +100; this plugin caps the two
 *   power upgrades combined at +35 — see FactionProgressionService::
 *   bonusPower() comment and the pinned test in
 *   tests/faction-progression.php.)
 * - income: +10% faction income per level — consumed by
 *   FactionSpawnerService spawner payouts and FactionOutpostService
 *   outpost income.
 * - members: +5 member slots per level — consumed by FactionService::
 *   join()/invite() maximum-members check.
 * - outpost: +10% outpost capture speed per level — consumed by
 *   FactionOutpostService capture progress and FactionStrongholdService.
 * - relations (NEW, wiki-named "Max Friendly Relations"): +1 ally
 *   slot per level on top of the base limit of 1 — consumed by the
 *   diplomacy accept path (wiring snippet in the doc; enforcement
 *   lives in FactionDiplomacyService, outside this piece's area).
 *   Level 1 gives a limit of 2, matching the wiki's "increases the
 *   faction relations limit to 2".
 */
final class FactionUpgradeCatalog{
    public const MAX_LEVEL = 5;
    /** Base ally limit before the relations upgrade (plugin decision). */
    public const BASE_ALLY_LIMIT = 1;

    /**
     * @var array<string, array{name: string, base_cost: int, effect: string}>
     */
    public const UPGRADES = [
        "territory" => ["name" => "Territory", "base_cost" => 5000, "effect" => "+2 claim power per level"],
        "power" => ["name" => "Power Boost", "base_cost" => 6000, "effect" => "+5 claim power per level"],
        "income" => ["name" => "Income", "base_cost" => 8000, "effect" => "+10% faction income per level"],
        "members" => ["name" => "Members", "base_cost" => 10000, "effect" => "+5 member slots per level"],
        "outpost" => ["name" => "Outpost Control", "base_cost" => 7000, "effect" => "+10% outpost capture speed per level"],
        "relations" => ["name" => "Max Friendly Relations", "base_cost" => 9000, "effect" => "+1 ally slot per level (base 1)"],
    ];

    /** All shipped upgrade ids, in display order. */
    public static function ids() : array{
        return array_keys(self::UPGRADES);
    }

    public static function isUpgrade(string $id) : bool{
        return isset(self::UPGRADES[$id]);
    }

    /** Cost to buy $level (1-5) of $id, or null for an unknown id / level. */
    public static function costFor(string $id, int $level) : ?int{
        $entry = self::UPGRADES[$id] ?? null;
        if($entry === null || $level < 1 || $level > self::MAX_LEVEL){ return null; }
        return (int)$entry["base_cost"] * $level;
    }

    /** Total cost to buy an upgrade from level 0 to level 5. */
    public static function totalCost(string $id) : ?int{
        $entry = self::UPGRADES[$id] ?? null;
        if($entry === null){ return null; }
        return (int)$entry["base_cost"] * (1 + 2 + 3 + 4 + 5);
    }
}
