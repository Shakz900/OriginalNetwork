<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Player\RankService;
use pocketmine\player\chat\ChatFormatter;

/**
 * Chat format from the 2018 CosmicPE screenshot
 * (docs/reference/scoreboard-chat-2018-11-16.jpg):
 *   **Essential<fish> Fimble2 Wasted: Italic apply it xd
 *   ***Reality<fish> FraughtStorm863 Gank: Buying 10 lore weapon orb
 *   -DuckTryhards<fish> LOFFWU Ezpz: Confirm
 * i.e. rank prefix (asterisks + rank name), faction tag in <>, player
 * name, rank name in colour, then the message. The asterisks are the
 * rank's star count (plugin decision: Trainee "-", Tier 1 "*", Tier 2
 * "**", Tier 3 "***", Tier 4+ "****" — the 2018 ranks were named
 * Essential/Reality/DuckTryhards; ours are Trainee/Tier N/Heroic/
 * Interstellar, so the same shape carries our rank names). Rank
 * colours are a plugin decision (grey → green → gold → purple).
 */
final class ChatFormat{

    /** Rank id => colour code for the coloured rank word. Rank ids are
     *  RankService ids: trainee, tier1..tier5, heroic, interstellar. */
    public const RANK_COLORS = [
        "trainee" => "§7",
        "tier1" => "§a",
        "tier2" => "§a",
        "tier3" => "§e",
        "tier4" => "§e",
        "tier5" => "§6",
        "heroic" => "§5",
        "interstellar" => "§d",
    ];

    /** Asterisk prefix for a rank id ("-" for Trainee, "*" per tier above). Pure. */
    public static function rankSymbol(string $rank) : string{
        $tier = RankService::tier($rank);
        if($tier <= 0){ return "-"; }
        return str_repeat("*", min(4, $tier));
    }

    public static function rankColor(string $rank) : string{
        return self::RANK_COLORS[strtolower(trim($rank))] ?? "§7";
    }

    /**
     * The full chat line. $factionTag is "" when the player has no
     * faction (the <> part is omitted). Pure.
     */
    public static function format(string $rank, string $factionTag, string $playerName, string $message) : string{
        $rankName = RankService::displayName($rank);
        $prefix = "§f" . self::rankSymbol($rank) . $rankName;
        if($factionTag !== ""){ $prefix .= "§7<" . $factionTag . ">"; }
        return $prefix . " §f" . $playerName . " " . self::rankColor($rank) . $rankName . "§f: " . $message;
    }
}

/** ChatFormatter that carries one player's rank + faction tag into every message they send. */
final class CosmicChatFormatter implements ChatFormatter{
    public function __construct(private string $rank, private string $factionTag){}

    public function format(string $username, string $message) : string{
        return ChatFormat::format($this->rank, $this->factionTag, $username, $message);
    }
}
