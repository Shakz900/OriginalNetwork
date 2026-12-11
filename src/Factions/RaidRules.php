<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Server-wide TNT cap and raid-breach rules, from the CosmicPE wiki
 * (wiki.cosmicpe.me/wiki/Cannoning and /wiki/Raiding).
 *
 * Wiki facts:
 * - TNT limit is 500 on the server, including any custom TNT spawned by custom
 *   enchantments and world events (e.g. bosses).
 * - TNTs can be lobbed over Y255, but will not explode nor deal durability
 *   damage if the explosion occurs at any point above Y255.
 * - An explosion underwater will not damage blocks, but supplies knockback.
 * - Raids are conducted by causing TNT to explode inside a block (particularly
 *   sand) to breach water-protected walls.
 * - Breaching a faction's core chunk (TNT fired from a raid claim into the core
 *   chunk) steals faction points; TNT must be lobbed at minimum Y > 20.
 *   Y <= 100: 10%, Y <= 150: 15%, Y <= 250: 20%, Y <= 255: 25%.
 * - The breached faction is placed on an 8-hour shield/cooldown (wiki text is
 *   truncated at "8 HOUR"; the exact effect is not stated, so this plugin
 *   records an 8-hour breach cooldown and does not invent a shield mechanic).
 * - Raid session (wiki Raiding / Defending): obsidian warmup, gen-buckets
 *   disabled, no teleport to claims under raid, no unclaiming claims under raid.
 *
 * Pure logic: no PocketMine dependency, covered by tests/run.php.
 */
final class TntCapTracker{
    public const CAP = 500;

    private int $active = 0;

    public function tryAcquire(int $count = 1) : bool{
        if($count < 1 || $this->active + $count > self::CAP){ return false; }
        $this->active += $count;
        return true;
    }

    public function release(int $count = 1) : void{ $this->active = max(0, $this->active - max(0, $count)); }

    public function active() : int{ return $this->active; }

    public function remaining() : int{ return self::CAP - $this->active; }

    public function isFull() : bool{ return $this->active >= self::CAP; }
}

final class RaidBreachRules{
    public const MIN_BREACH_Y = 21;
    public const MAX_Y = 255;
    /** Wiki: breached faction placed on an 8-hour cooldown (exact effect unstated). */
    public const BREACH_COOLDOWN_SECONDS = 8 * 3600;

    /**
     * Percentage of the defending faction's points stolen by a core breach at
     * this Y level, or null when the lob cannot breach (Y <= 20 or Y > 255).
     */
    public static function breachPercent(float $y) : ?float{
        if($y < self::MIN_BREACH_Y || $y > self::MAX_Y){ return null; }
        if($y <= 100){ return 10.0; }
        if($y <= 150){ return 15.0; }
        if($y <= 250){ return 20.0; }
        return 25.0;
    }

    public static function canExplode(float $y) : bool{ return $y <= self::MAX_Y; }

    /** Wiki: an underwater explosion damages no blocks (knockback only). */
    public static function damagesBlocks(bool $underwater) : bool{ return !$underwater; }
}

final class CreeperEggRules{
    public const BASE_RADIUS = 4;
    public const CHARGED_RADIUS = 6;

    /** Wiki: a creeper egg can be placed even in enemy territory. */
    public const PLACEABLE_IN_ENEMY_TERRITORY = true;

    /**
     * Wiki: creepers are neutral — they do not explode on spawn or near a
     * player; they explode upon being attacked. /smite charges one, raising
     * its explosion radius from 4 to 6.
     */
    public static function radius(bool $charged) : int{ return $charged ? self::CHARGED_RADIUS : self::BASE_RADIUS; }

    public static function explodesOnAttack() : bool{ return true; }

    public static function explodesOnProximity() : bool{ return false; }

    /**
     * Wiki: creeper eggs cannot break obsidian blocks. The charged blast
     * (radius 6) breaks ordinary blocks and collects spawners, but spares
     * obsidian, enchanting tables and bedrock. Type ids are passed in so
     * this stays pure (no PocketMine dependency).
     */
    public static function breaksBlock(int $typeId, int $obsidianTypeId, int $enchantingTableTypeId, int $bedrockTypeId) : bool{
        return $typeId !== $obsidianTypeId && $typeId !== $enchantingTableTypeId && $typeId !== $bedrockTypeId;
    }
}
