<?php
declare(strict_types=1);
namespace Network\Core\Player;

/**
 * /near rules (wiki: Changelog 2020-07-31 — "/near: look for a specific
 * player"; Enchanting table — Discombobulate: "Spoofs your distance and
 * hides your name on all enemy and neutral /near lookups"; Ghost /
 * Ghostly Ghost: /near invisibility).
 *
 * Entries are plain arrays so this is unit-testable without players:
 *   ["uuid" => string, "name" => string, "distance" => float,
 *    "faction_id" => ?string, "hidden" => bool]
 * A player is "hidden" when they wear Ghost, Ghostly Ghost or
 * Discombobulate. Hidden players are invisible to enemy and neutral
 * viewers, but still visible to members of their own faction.
 *
 * Plugin default (the wiki publishes no radius): /near lists players
 * within 100 blocks, nearest first.
 */
final class NearRules{
    public const RADIUS_BLOCKS = 100.0;

    /**
     * @param array<int, array{uuid: string, name: string, distance: float, faction_id: ?string, hidden: bool}> $entries
     * @return array<int, array{uuid: string, name: string, distance: float, faction_id: ?string, hidden: bool}>
     */
    public static function visible(array $entries, ?string $viewerFactionId, float $radius = self::RADIUS_BLOCKS) : array{
        $out = [];
        foreach($entries as $entry){
            if($entry["distance"] > $radius){ continue; }
            if($entry["hidden"] && $entry["faction_id"] !== $viewerFactionId){ continue; }
            $out[] = $entry;
        }
        usort($out, static fn(array $a, array $b) => $a["distance"] <=> $b["distance"]);
        return $out;
    }
}
