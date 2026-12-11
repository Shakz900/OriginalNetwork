<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;

/**
 * Per-player Cosmic Settings (/settings) + scoreboard preferences.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Getting_Started, read 2026-12-11):
 * - Server settings live in Pause Menu -> Settings -> Cosmic Settings, or
 *   via /settings. "Display Coordinates" set to Always shows live
 *   coordinates; "Highlight Sub-Chunks" shows faction claim borders;
 *   "Display dropped item name" shows dropped item names.
 * - /scoreboard (or /sb) opens the scoreboard manager: NEW names a board,
 *   the Default template is picked, then the board is selected. A board can
 *   track XP, armor durability, server TPS, ping and more.
 * - The Player_ranks page adds two more Cosmic Settings toggles: Night
 *   Vision (Tier 4, "/nv command (or the 'Night Vision' Cosmic Settings
 *   toggle)") and Automatic Lighting (Heroic).
 *
 * Settings are stored as one JSON blob per player (player_settings table)
 * and cached in memory per uuid for the per-tick scoreboard refresh.
 * Unknown keys and out-of-range values are rejected; defaults below are
 * the plugin's starting point (Display Coordinates defaults to Always so
 * the existing scoreboard coords line keeps working).
 */
final class PlayerSettingsService{

    public const KEY_COORDINATES = "display_coordinates"; // "always" | "never" (wiki)
    public const KEY_DROPPED_ITEM_NAMES = "show_dropped_item_names"; // wiki toggle
    public const KEY_HIGHLIGHT_SUBCHUNKS = "highlight_subchunks"; // wiki toggle
    public const KEY_NIGHT_VISION = "night_vision"; // wiki: Tier 4 Cosmic Settings toggle
    public const KEY_AUTOMATIC_LIGHTING = "automatic_lighting"; // wiki: Heroic perk
    public const KEY_SCOREBOARD = "scoreboard_enabled";
    public const KEY_DEATH_MESSAGES = "death_messages"; // PLUGIN DEFAULT
    public const KEY_FACTION_MESSAGES = "faction_messages"; // PLUGIN DEFAULT

    /** Scoreboard line keys (see ScoreboardService::LINE_LABELS). */
    public const LINE_KEYS = [
        "line_rank", "line_balance", "line_xp", "line_faction",
        "line_coords", "line_koth", "line_online", "line_tokens",
    ];

    /** @return array<string, mixed> */
    public static function defaults() : array{
        $settings = [
            self::KEY_COORDINATES => "always",
            self::KEY_DROPPED_ITEM_NAMES => false,
            self::KEY_HIGHLIGHT_SUBCHUNKS => false,
            self::KEY_NIGHT_VISION => false,
            self::KEY_AUTOMATIC_LIGHTING => false,
            self::KEY_SCOREBOARD => true,
            self::KEY_DEATH_MESSAGES => true,
            self::KEY_FACTION_MESSAGES => true,
        ];
        foreach(self::LINE_KEYS as $lineKey){
            $settings[$lineKey] = true;
        }
        return $settings;
    }

    /** Validate one setting value; null when invalid. */
    public static function validate(string $key, mixed $value) : mixed{
        if($key === self::KEY_COORDINATES){
            return in_array($value, ["always", "never"], true) ? $value : null;
        }
        if(in_array($key, array_merge([
            self::KEY_DROPPED_ITEM_NAMES, self::KEY_HIGHLIGHT_SUBCHUNKS,
            self::KEY_NIGHT_VISION, self::KEY_AUTOMATIC_LIGHTING,
            self::KEY_SCOREBOARD, self::KEY_DEATH_MESSAGES, self::KEY_FACTION_MESSAGES,
        ], self::LINE_KEYS), true)){
            if(is_bool($value)){
                return $value;
            }
            if(in_array($value, ["on", "true", "1", 1], true)){
                return true;
            }
            if(in_array($value, ["off", "false", "0", 0], true)){
                return false;
            }
            return null;
        }
        return null;
    }

    /** Parse a stored JSON blob into a full settings array (defaults fill gaps). Pure. */
    public static function decode(string $json) : array{
        $decoded = json_decode($json, true);
        $stored = is_array($decoded) ? $decoded : [];
        $settings = self::defaults();
        foreach($stored as $key => $value){
            $validated = self::validate($key, $value);
            if($validated !== null){
                $settings[$key] = $validated;
            }
        }
        return $settings;
    }

    /** @var array<string, array<string, mixed>> uuid => settings cache */
    private array $cache = [];

    public function __construct(private Database $database){}

    /** @return array<string, mixed> */
    public function getSettings(string $uuid) : array{
        if(!isset($this->cache[$uuid])){
            $this->cache[$uuid] = self::decode($this->database->getSettingsJson($uuid));
        }
        return $this->cache[$uuid];
    }

    public function get(string $uuid, string $key) : mixed{
        return $this->getSettings($uuid)[$key] ?? self::defaults()[$key] ?? null;
    }

    public function isLineEnabled(string $uuid, string $lineKey) : bool{
        return (bool)$this->get($uuid, $lineKey);
    }

    public function isScoreboardEnabled(string $uuid) : bool{
        return (bool)$this->get($uuid, self::KEY_SCOREBOARD);
    }

    /** Set one setting; returns false for unknown keys / invalid values. */
    public function set(string $uuid, string $key, mixed $value) : bool{
        $validated = self::validate($key, $value);
        if($validated === null){
            return false;
        }
        $settings = $this->getSettings($uuid);
        $settings[$key] = $validated;
        $this->cache[$uuid] = $settings;
        $this->database->setSettingsJson($uuid, json_encode($settings));
        return true;
    }

    /** Drop the cached copy (call on quit); the next read reloads from the DB. */
    public function forget(string $uuid) : void{
        unset($this->cache[$uuid]);
    }
}
