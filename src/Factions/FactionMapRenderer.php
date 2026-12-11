<?php

declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * /f map — pure ASCII chunk-map renderer (no PocketMine types).
 *
 * Wiki colours ("Base Building"): core claim yellow, base claims
 * light-green, raid claims dark-green. Premium claims have no wiki colour,
 * so they render gold (PLUGIN DEFAULT). Other factions render red, the
 * player's own chunk is marked with a white +, wilderness is a grey dot.
 *
 * Input grid: ["chunkX:chunkZ" => ["owner" => ?string, "type" => string]].
 * The player chunk is always the centre cell.
 */
final class FactionMapRenderer{

    public const WIDTH = 13;
    public const HEIGHT = 9;

    /**
     * @param array<string, array{owner: ?string, type: string}> $claims
     * @return string[] chat lines (map rows + legend)
     */
    public static function render(array $claims, int $playerChunkX, int $playerChunkZ, ?string $ownFactionId, int $width = self::WIDTH, int $height = self::HEIGHT) : array{
        $halfW = (int)floor($width / 2);
        $halfH = (int)floor($height / 2);
        $lines = [];
        for($dz = -$halfH; $dz <= $halfH; ++$dz){
            $row = "";
            for($dx = -$halfW; $dx <= $halfW; ++$dx){
                $cx = $playerChunkX + $dx;
                $cz = $playerChunkZ + $dz;
                if($dx === 0 && $dz === 0){
                    $row .= "§f+";
                    continue;
                }
                $claim = $claims[$cx . ":" . $cz] ?? null;
                if($claim === null || ($claim["owner"] ?? null) === null){
                    $row .= "§8.";
                    continue;
                }
                if((string)$claim["owner"] !== (string)($ownFactionId ?? "")){
                    $row .= "§cX";
                    continue;
                }
                $row .= match((string)($claim["type"] ?? "base")){
                    ClaimTypeRules::TYPE_CORE => "§eC",
                    ClaimTypeRules::TYPE_RAID => "§2R",
                    ClaimTypeRules::TYPE_PREMIUM => "§6P",
                    default => "§aB",
                };
            }
            $lines[] = $row;
        }
        $lines[] = "§eC§7 core  §aB§7 base  §2R§7 raid  §6P§7 premium  §cX§7 other faction  §8.§7 wild  §f+§7 you";
        return $lines;
    }
}
