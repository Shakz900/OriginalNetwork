<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Armor Socket rules (wiki: Item Mods — Armor Sockets).
 *
 * Sockets are upgrade slots applied to leggings and chestplates only, and
 * are a prerequisite for Amulet, Backpack and Belt Item Mods. A piece can
 * hold up to three socket slots (Multi-Armor Socket); only Multi-Mods can
 * fill both/all three slots of a Multi-Armor Socket. Sockets are not
 * needed on boots, helmets, swords or axes.
 *
 * Pure array rules (no PocketMine objects): the codec persists the counts
 * in NBT; this class decides whether an application is legal.
 */
final class CosmicArmorSocketService{
    public const MAX_SOCKETS_PER_PIECE = 3;
    public const MAX_MODS_PER_PIECE = 3;
    public const SOCKET_TYPES = ["amulet", "backpack", "belt"];

    /**
     * Which socket types a piece kind accepts. "chestplate" takes amulet
     * and backpack sockets; "leggings" takes belt sockets; everything else
     * takes none (no socket required for its mods).
     * @return string[]
     */
    public static function socketTypesForPiece(string $pieceKind): array{
        return match(strtolower(trim($pieceKind))){
            "chestplate" => ["amulet", "backpack"],
            "leggings" => ["belt"],
            default => [],
        };
    }

    /** Total sockets installed on a piece (sum across types). */
    public static function totalSockets(array $sockets): int{
        $total = 0;
        foreach(self::SOCKET_TYPES as $type){ $total += max(0, (int)($sockets[$type] ?? 0)); }
        return $total;
    }

    public static function canApplySocket(array $sockets, string $type, string $pieceKind): bool{
        $type = strtolower(trim($type));
        if(!in_array($type, self::SOCKET_TYPES, true)){ return false; }
        if(!in_array($type, self::socketTypesForPiece($pieceKind), true)){ return false; }
        return self::totalSockets($sockets) < self::MAX_SOCKETS_PER_PIECE;
    }

    /** @return array<string, int> new socket counts after installing one $type socket. */
    public static function applySocket(array $sockets, string $type): array{
        $type = strtolower(trim($type));
        $sockets[$type] = max(0, (int)($sockets[$type] ?? 0)) + 1;
        return $sockets;
    }

    /** Free sockets of $type left after $appliedModIds occupy theirs. */
    public static function freeSockets(array $sockets, array $appliedModIds, string $type): int{
        $installed = max(0, (int)($sockets[$type] ?? 0));
        $used = 0;
        foreach($appliedModIds as $modId){
            if(CosmicItemModCatalog::socketType($modId) === $type){ $used++; }
        }
        return max(0, $installed - $used);
    }

    /**
     * Whether $modId may be applied to a piece with $sockets installed and
     * $appliedModIds already on it.
     */
    public static function canApplyMod(array $sockets, array $appliedModIds, string $modId): bool{
        if(CosmicItemModCatalog::get($modId) === null){ return false; }
        if(in_array($modId, $appliedModIds, true)){ return false; }
        if(count($appliedModIds) >= self::MAX_MODS_PER_PIECE){ return false; }
        $socketType = CosmicItemModCatalog::socketType($modId);
        if($socketType === null){ return true; }
        return self::freeSockets($sockets, $appliedModIds, $socketType) > 0;
    }
}
