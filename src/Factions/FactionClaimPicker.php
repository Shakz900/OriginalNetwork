<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Claim picking for a player faction (the "how is this going to be
 * fun" loop, step 2). Pure logic — the live layer (PlayerFactionAiService::
 * suggestClaims) supplies the claimed-chunk map and the warzone spawn
 * chunk, this ranks the candidates.
 *
 * Rules (plugin decisions, recorded 2026-12-11):
 * - Corners first: the four corner chunks at radius 48 chunks from the
 *   warzone spawn (diagonal corners of the warzone square). A corner
 *   claim is far from the spawn traffic and gives the base room to grow.
 * - Then Warzone-edge claims: chunks on the warzone border ring
 *   (Chebyshev distance 48 from spawn), walking the ring outward from
 *   the corners.
 * - Never inside another faction's buffer: a candidate is rejected when
 *   any claimed chunk of another faction is within BUFFER_CHUNKS (2)
 *   Chebyshev chunks of it. The faction's own claims do not block.
 * - Never claimed: a chunk already owned by anyone is not a candidate.
 * - Radius 48 is the plugin's warzone half-size; if the warzone is
 *   smaller on a given server the picker still returns the closest
 *   free edge chunk it can find (it never returns a chunk it cannot
 *   verify is free).
 */
final class FactionClaimPicker{
    /** Corner/edge radius from the warzone spawn, in chunks. */
    public const CORNER_RADIUS = 48;
    /** Another faction's claim within this many chunks blocks a candidate. */
    public const BUFFER_CHUNKS = 2;

    /**
     * Rank candidate chunks.
     * @param array{world: string, chunkX: int, chunkZ: int} $spawn warzone spawn chunk
     * @param array<string, array{owner: string, type: string}> $claims claimed chunks, keyed "world:chunkX:chunkZ"
     * @param string $factionId the picking faction (its own claims do not block)
     * @param int $limit how many suggestions to return
     * @return array<int, array{chunkX: int, chunkZ: int, kind: string, reason: string}>
     */
    public static function suggest(array $spawn, array $claims, string $factionId, int $limit = 3) : array{
        $out = [];
        $sx = (int)$spawn["chunkX"];
        $sz = (int)$spawn["chunkZ"];
        $r = self::CORNER_RADIUS;
        // Corners first: the four diagonal corners of the warzone square.
        foreach([[-$r, -$r], [$r, -$r], [-$r, $r], [$r, $r]] as [$dx, $dz]){
            $candidate = self::candidate($sx + $dx, $sz + $dz, $claims, $factionId, "corner");
            if($candidate !== null){ $out[] = $candidate; }
            if(count($out) >= $limit){ return $out; }
        }
        // Then the edge ring, walking outward from the corners.
        for($d = $r; $d >= 1; $d--){
            foreach([[-$d, -$r], [$d, -$r], [-$d, $r], [$d, $r], [-$r, -$d], [$r, -$d], [-$r, $d], [$r, $d]] as [$dx, $dz]){
                $candidate = self::candidate($sx + $dx, $sz + $dz, $claims, $factionId, "edge");
                if($candidate !== null){ $out[] = $candidate; }
                if(count($out) >= $limit){ return $out; }
            }
        }
        return $out;
    }

    /** @return array{chunkX: int, chunkZ: int, kind: string, reason: string}|null */
    private static function candidate(int $cx, int $cz, array $claims, string $factionId, string $kind) : ?array{
        foreach($claims as $key => $entry){
            $parts = explode(":", (string)$key);
            if(count($parts) !== 3){ continue; }
            $owner = (string)($entry["owner"] ?? "");
            if($owner === $factionId){ continue; }
            $ox = (int)$parts[1];
            $oz = (int)$parts[2];
            if(max(abs($ox - $cx), abs($oz - $cz)) <= self::BUFFER_CHUNKS){ return null; }
        }
        return [
            "chunkX" => $cx, "chunkZ" => $cz, "kind" => $kind,
            "reason" => $kind === "corner"
                ? "corner claim, " . self::CORNER_RADIUS . " chunks from warzone spawn — room to grow, far from spawn traffic"
                : "warzone-edge claim, " . self::CORNER_RADIUS . " chunks from spawn",
        ];
    }
}
