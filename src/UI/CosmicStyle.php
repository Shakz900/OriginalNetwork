<?php

declare(strict_types=1);

namespace Network\Core\UI;

/**
 * CosmicStyle — the single "Cosmic voice" for every player-facing string.
 *
 * The formatting layer only: gold/purple colour scheme, bold headers,
 * dividers, announcement prefixes, money / time / progress formatting.
 * It is pure and unit-testable — no Player, no Main, no PocketMine types —
 * so tests/run.php can exercise it without a Bedrock server.
 *
 * It does NOT own the scoreboard or the bossbar: ScoreboardService stays
 * the single scoreboard/bossbar authority. Other services format their
 * text through here and hand the finished strings to the authority.
 *
 * Bedrock has no custom fonts, so "fonts" here means consistent bold
 * headers, colour codes, spacing and symbols. GLYPH RULE: only the
 * characters below are used, because they render in Bedrock's font.
 * Deliberately NOT used: emoji, ⚔ (U+2694), ☠ (U+2620) and other
 * dingbat / pictograph glyphs — they mojibake or render as boxes on
 * Bedrock clients. Distinct kinds are told apart by colour + label,
 * not by exotic icons.
 */
final class CosmicStyle{

    // -- Palette (Minecraft colour codes) -----------------------------------
    public const GOLD = "§6";
    public const PURPLE = "§d";
    public const LIGHT_PURPLE = "§d";
    public const YELLOW = "§e";
    public const WHITE = "§f";
    public const GRAY = "§7";
    public const DARK_GRAY = "§8";
    public const GREEN = "§a";
    public const RED = "§c";
    public const DARK_RED = "§4";
    public const AQUA = "§b";
    public const BLUE = "§9";
    public const BOLD = "§l";
    public const RESET = "§r";
    public const STRIKE = "§m";

    /** Separator between a label and its value in announcements. */
    public const SEPARATOR = " §8»§r ";

    /**
     * Announcement prefixes by kind. Every kind gets its own colour and
     * label; the icon is always ★ or ✦ (both render on Bedrock).
     * Unknown kinds fall back to the generic gold prefix, never an error.
     */
    public const ANNOUNCE_PREFIXES = [
        "envoy" => "§6✦ ENVOY",
        "koth" => "§6★ KOTH",
        "lms" => "§c★ LMS",
        "boss" => "§4★ BOSS",
        "kill" => "§c✦ KILL",
        "faction" => "§b✦ FACTION",
        "crate" => "§d✦ CRATE",
        "milestone" => "§e★ MILESTONE",
    ];

    /**
     * Big bold gold header line, e.g. header("EVENT SCHEDULE")
     * => "§6§l✦ EVENT SCHEDULE ✦§r".
     */
    public static function header(string $text) : string{
        return self::GOLD . self::BOLD . "✦ " . $text . " ✦" . self::RESET;
    }

    /** Full-width dim divider, matching the scoreboard's struck line. */
    public static function divider() : string{
        return self::DARK_GRAY . self::STRIKE . "------------------------------";
    }

    /**
     * Title-screen pair: [big, sub]. The big line is bold gold, the sub
     * line is purple. Pass the pair straight to Player::sendTitle().
     *
     * @return array{0: string, 1: string}
     */
    public static function title(string $big, string $sub) : array{
        return [self::GOLD . self::BOLD . $big, self::PURPLE . $sub];
    }

    /**
     * One-line announcement in the Cosmic voice, e.g.
     * announce("envoy", "15 chests landed in the Warzone!")
     * => "§6✦ ENVOY §8»§r 15 chests landed in the Warzone!".
     * Unknown $kind uses the generic gold prefix.
     */
    public static function announce(string $kind, string $text) : string{
        $prefix = self::ANNOUNCE_PREFIXES[strtolower($kind)] ?? (self::GOLD . "✦");
        return $prefix . self::SEPARATOR . $text;
    }

    /**
     * Money with thousands separators: 1250 => "$1,250", -500 => "-$500".
     * No decimals — the economy is whole dollars.
     */
    public static function money(int $amount) : string{
        if($amount < 0){
            return "-$" . number_format(-$amount);
        }
        return "$" . number_format($amount);
    }

    /**
     * Countdown / duration: 272 => "4m 32s", 3900 => "1h 5m",
     * 90061 => "1d 1h", 45 => "45s", 0 or negative => "now".
     * Days drop the seconds, hours drop the seconds, minutes keep them.
     */
    public static function timeLeft(int $seconds) : string{
        if($seconds <= 0){
            return "now";
        }
        $days = (int) floor($seconds / 86400);
        if($days > 0){
            $hours = (int) floor(($seconds % 86400) / 3600);
            return $days . "d" . ($hours > 0 ? " " . $hours . "h" : "");
        }
        $hours = (int) floor($seconds / 3600);
        if($hours > 0){
            $minutes = (int) floor(($seconds % 3600) / 60);
            return $hours . "h" . ($minutes > 0 ? " " . $minutes . "m" : "");
        }
        $minutes = (int) floor($seconds / 60);
        if($minutes > 0){
            $remaining = $seconds % 60;
            return $minutes . "m" . ($remaining > 0 ? " " . $remaining . "s" : "");
        }
        return $seconds . "s";
    }

    /**
     * Text progress bar, e.g. progressBar(0.5, 10) => "§a█████§8░░░░░".
     * $pct is clamped to 0..1; $width is clamped to at least 1. The filled
     * block (█) and light shade (░) both render in Bedrock's font.
     * Colour: green filled, dark gray empty.
     */
    public static function progressBar(float $pct, int $width = 10) : string{
        $width = max(1, $width);
        $pct = max(0.0, min(1.0, $pct));
        $filled = (int) floor($pct * $width);
        // A full bar must look full: 0.99 of 10 still fills 9, 1.0 fills 10.
        $empty = $width - $filled;
        return self::GREEN . str_repeat("█", $filled)
            . self::DARK_GRAY . str_repeat("░", $empty);
    }
}
