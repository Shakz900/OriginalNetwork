<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Durability tracking for raid-specialty blocks, from the CosmicPE wiki
 * (wiki.cosmicpe.me/wiki/Cannoning and /wiki/Base_Building_Guide).
 *
 * Wiki facts:
 * - Obsidian has 4 durability points (DP); enchantment tables have 6 DP.
 * - Explosions reduce DP by 1; a block breaks when it loses all DP.
 * - Specialty blocks can be queried for DP by right-clicking with a potato.
 * - 5-minute accruement period from placement, before which the block has
 *   effectively 0 DP (i.e. the first explosion breaks it).
 * - Stronghold barricade blocks (normal blocks such as stone/glass/wool) have
 *   15 durability points: attackers must break a block 15 times for it to break.
 * - Base shells are obsidian; bases are at most 15x15 chunks, buffer to 35x35.
 *
 * Pure logic: no PocketMine dependency, covered by tests/run.php. Callers pass
 * a block key (e.g. "world:x:y:z") and a unix timestamp; the tracker owns no clock.
 */
final class ObsidianDurabilityTracker{
    public const OBSIDIAN_DP = 4;
    public const ENCHANTING_TABLE_DP = 6;
    public const ACCRUEMENT_SECONDS = 300;
    public const STRONGHOLD_WALL_DP = 15;

    /** @var array<string, array{max_dp: int, remaining: int, placed_at: int, hex_until: int}> */
    private array $blocks = [];

    public function place(string $key, int $maxDp, int $now) : void{
        $this->blocks[$key] = ["max_dp" => $maxDp, "remaining" => $maxDp, "placed_at" => $now, "hex_until" => 0];
    }

    /** Place a block that is already past accruement (e.g. stronghold barricades, which have no 5-minute window). */
    public function placeMature(string $key, int $maxDp, int $now) : void{
        $this->blocks[$key] = ["max_dp" => $maxDp, "remaining" => $maxDp, "placed_at" => $now - self::ACCRUEMENT_SECONDS, "hex_until" => 0];
    }

    public function isTracked(string $key) : bool{ return isset($this->blocks[$key]); }

    /** Remaining DP, or null if the block was never tracked. */
    public function remaining(string $key) : ?int{ return $this->blocks[$key]["remaining"] ?? null; }

    /** Hex (wiki Cannoning): durability blocks take 2x damage for 30 seconds. */
    public function weaken(string $key, int $untilTimestamp) : void{
        if(isset($this->blocks[$key])){ $this->blocks[$key]["hex_until"] = max($this->blocks[$key]["hex_until"], $untilTimestamp); }
    }

    public function isWeakened(string $key, int $now) : bool{
        return isset($this->blocks[$key]) && $now < $this->blocks[$key]["hex_until"];
    }

    /**
     * Apply one explosion hit. Unknown blocks are assumed fresh at full DP for
     * the given max (callers pass 4 for obsidian, 6 for enchanting tables, 15
     * for stronghold barricades). Returns [remaining, broken].
     *
     * @return array{remaining: int, broken: bool}
     */
    public function hit(string $key, int $maxDp, int $damage, int $now) : array{
        if(!isset($this->blocks[$key])){
            // Unknown block: placement time is unknowable, so assume it is
            // mature (past accruement) at full DP rather than freshly placed.
            $this->blocks[$key] = ["max_dp" => $maxDp, "remaining" => $maxDp, "placed_at" => $now - self::ACCRUEMENT_SECONDS, "hex_until" => 0];
        }
        $entry = &$this->blocks[$key];
        // Wiki: inside the 5-minute accruement window the block has effectively
        // 0 DP, so the first hit breaks it outright.
        if($now - $entry["placed_at"] < self::ACCRUEMENT_SECONDS){
            unset($this->blocks[$key]);
            return ["remaining" => 0, "broken" => true];
        }
        if($now < $entry["hex_until"]){ $damage *= 2; }
        $entry["remaining"] = max(0, $entry["remaining"] - max(1, $damage));
        if($entry["remaining"] <= 0){
            unset($this->blocks[$key]);
            return ["remaining" => 0, "broken" => true];
        }
        return ["remaining" => $entry["remaining"], "broken" => false];
    }

    public function repair(string $key) : void{ unset($this->blocks[$key]); }

    public function count() : int{ return count($this->blocks); }
}
