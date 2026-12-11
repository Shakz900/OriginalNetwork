<?php

declare(strict_types=1);

namespace Network\Core\Player;

use pocketmine\item\Item;
use pocketmine\item\VanillaItems;

/**
 * Fallen Heroes — pure rules (wiki: wiki.cosmicpe.me/wiki/Kits#Fallen_Heros,
 * read 2026-12-11). The item codec methods need PocketMine at call time;
 * the roll/definition logic is pure and unit-testable.
 *
 * Wiki facts:
 * - Fallen Heroes are player-spawned mini-bosses that players must battle
 *   for a chance to permanently unlock a G-Kit or V-Kit (via its Gem).
 * - G-Kit Fallen Heroes usually appear as "Mystery Fallen Heroes", spawning
 *   with a random G-Kit loadout that matches the potential gem drop. They
 *   have a 50% chance to drop either the gear or the gem.
 * - Some Lootboxes contain specific G-Kit Fallen Heroes, which have a 20%
 *   chance to drop the gem.
 * - V-Kit Fallen Heros are not randomised and function identically to
 *   G-Kit specific Fallen Heros.
 * - Fallen Heros can only be spawned in the Warzone, and upon death, items
 *   are dropped on the ground, meaning that drops can be stolen by other
 *   players.
 * - Changelog: Fallen Heroes de-spawn after 1m 30s of inactivity and are
 *   available in the player's /collect (the spawn item returns to the
 *   spawner's /collect stash here).
 *
 * PLUGIN DEFAULTS: 150 HP (warzone bosses are 300-400; a hero is a
 * mini-boss), at most 10 active heroes, gear drops are the kit's real
 * contents from KitService::contents().
 */
final class FallenHeroRules{

    /** Wiki: de-spawn after 1m 30s of inactivity. */
    public const INACTIVITY_SECONDS = 90;

    /** PLUGIN DEFAULT: at most this many heroes active at once. */
    public const MAX_ACTIVE = 10;

    /** PLUGIN DEFAULT: mini-boss HP (warzone bosses are 300-400). */
    public const HERO_HP = 150.0;

    /** PLUGIN DEFAULT: hero melee damage per hit. */
    public const HERO_DAMAGE = 6.0;

    public const TYPE_MYSTERY = "mystery";
    public const TYPE_LOKI = "loki";
    public const TYPE_PHOENIX = "phoenix";

    /**
     * Hero type => [display name, kit type (g/v), kit name or null when
     * random, gem drop chance (wiki), gear tier for the drop].
     *
     * @var array<string, array{name:string, kit_type:string, kit:string|null, gem_chance:float}>
     */
    public const HEROES = [
        self::TYPE_MYSTERY => ["name" => "Mystery Fallen Hero", "kit_type" => "g", "kit" => null, "gem_chance" => 0.50],
        self::TYPE_LOKI => ["name" => "Fallen Hero: Loki", "kit_type" => "g", "kit" => "loki", "gem_chance" => 0.20],
        self::TYPE_PHOENIX => ["name" => "Fallen Hero: Phoenix", "kit_type" => "v", "kit" => "phoenix", "gem_chance" => 0.20],
    ];

    public static function isType(string $type) : bool{
        return isset(self::HEROES[$type]);
    }

    /** @return list<string> hero type ids. */
    public static function types() : array{
        return array_keys(self::HEROES);
    }

    /**
     * Roll a hero's drops. $roll is a 0.0-1.0 random float (injectable for
     * tests); $randomGKit is the rolled G-Kit name for a mystery hero.
     * Returns [gem => bool, kit_type, kit name]. Pure.
     *
     * @return array{gem:bool, kit_type:string, kit:string|null}
     */
    public static function rollDrops(string $type, float $roll, ?string $randomGKit = null) : array{
        $definition = self::HEROES[$type] ?? self::HEROES[self::TYPE_MYSTERY];
        $kit = $definition["kit"] ?? $randomGKit;
        return [
            "gem" => $roll < (float)$definition["gem_chance"],
            "kit_type" => (string)$definition["kit_type"],
            "kit" => $kit !== null ? strtolower($kit) : null,
        ];
    }

    /** True when a name tag belongs to a Fallen Hero NPC. Pure. */
    public static function isHeroNameTag(string $nameTag) : bool{
        return str_contains($nameTag, "Fallen Hero");
    }

    // -- Item codec (PocketMine items; call only on the server) --------------

    /** The spawn item for a hero type (a named bone carrying a lore marker). */
    public static function makeSpawnItem(string $type) : Item{
        $definition = self::HEROES[$type] ?? self::HEROES[self::TYPE_MYSTERY];
        $type = isset(self::HEROES[$type]) ? $type : self::TYPE_MYSTERY;
        $item = VanillaItems::BONE()->setCustomName("§6" . $definition["name"]);
        $item->setLore([
            "§7Use in the Warzone to summon this Fallen Hero.",
            "§7On death its gear or gem drops on the ground — anyone can take it.",
            "§7Despawns after 90s without a fight; the spawn item returns to /collect.",
            "§0[FALLENHERO:" . $type . "]",
        ]);
        return $item;
    }

    /** Hero type encoded in a spawn item, or null. */
    public static function parseSpawnItem(Item $item) : ?string{
        if($item->isNull()){
            return null;
        }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[FALLENHERO:([a-z_]+)\]$/', $line, $matches) === 1 && isset(self::HEROES[$matches[1]])){
                return $matches[1];
            }
        }
        return null;
    }

    /** A physical kit gem: redeem it (right-click) to unlock the kit. */
    public static function makeGemItem(string $kitType, ?string $kitName = null) : Item{
        $kitType = strtolower($kitType) === "v" ? "v" : "g";
        $label = $kitType === "v" ? "§5V-Kit Gem" : "§dG-Kit Gem";
        $item = VanillaItems::NETHER_STAR()->setCustomName($label . ($kitName !== null ? " §7— §f" . ucfirst($kitName) : ""));
        $item->setLore([
            "§7Right-click to redeem: permanently unlocks " . ($kitName !== null ? "the §f" . ucfirst($kitName) . "§7 kit" : "a random locked " . strtoupper($kitType) . "-Kit") . ".",
            "§0[KITGEM:" . $kitType . ($kitName !== null ? ":" . strtolower($kitName) : "") . "]",
        ]);
        return $item;
    }

    /** [kit_type, kit name or null] encoded in a gem item, or null. */
    public static function parseGemItem(Item $item) : ?array{
        if($item->isNull()){
            return null;
        }
        foreach($item->getLore() as $line){
            if(preg_match('/^§0\[KITGEM:([gv])(?::([a-z_]+))?\]$/', $line, $matches) === 1){
                return ["kit_type" => $matches[1], "kit" => ($matches[2] ?? "") !== "" ? $matches[2] : null];
            }
        }
        return null;
    }
}
