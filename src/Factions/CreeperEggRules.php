<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/** Creeper-egg rules, from the CosmicPE wiki (wiki.cosmicpe.me/wiki/Cannoning). Pure logic. */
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
