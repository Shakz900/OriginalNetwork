<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

use InvalidArgumentException;

final class EnchantmentCatalog{

    /**
     * CosmicPE rarity colours for enchanted-book names and enchant lore lines.
     * The wiki confirms books and gear lore are colour-coded by rarity tier
     * (wiki.cosmicpe.me/wiki/Enchanting, "Books"); the per-tier mapping below
     * is screenshot-verified for elite (§b aqua: Trickster VII, Smoke Bomb
     * V, Tank III, Shockwave II), ultimate (§e yellow: Guardians VII) and
     * legendary (§6 gold: Clarity II, Enlighted I, Overload I, Death God
     * II book title) — see docs/wiki/01-ENCHANTING-GEAR.md §1.6/§5.5 and
     * CosmicLoreRules. Simple/unique/soul/heroic/mastery follow the book
     * grid families (white-grey / green / pink / purple / dark red) and
     * still need a per-tier screenshot check.
     */
    public const TIER_COLORS = [
        "simple" => "§7",
        "unique" => "§a",
        "elite" => "§b",
        "ultimate" => "§e",
        "legendary" => "§6",
        // Screenshot-verified 2026-12-12 (docs/reference/cosmic-ref-03..09):
        // Heroic enchants (Robotic Ruse X, Martyr Valor, Godly Overload)
        // render BRIGHT pink-purple = §d, matching the god-bow Lethal
        // Sniper V. Soul enchants (Phoenix III, ref-06) render light
        // red = §c, redder than Legendary gold below them. Mastery
        // (Permafrost/Horrify/Tombstone) = §4 dark red.
        "soul" => "§c",
        "heroic" => "§d",
        "mastery" => "§4",
    ];

    public static function tierColor(string $tier): string{
        return self::TIER_COLORS[strtolower(trim($tier))] ?? "§7";
    }

    /** @var array<string, EnchantmentDefinition> */
    private array $definitions = [];

    public function __construct(array $configuration){
        foreach($configuration as $id => $data){
            if(!is_string($id) || !is_array($data)){
                throw new InvalidArgumentException("Invalid enchantment catalogue entry");
            }
            $definition = EnchantmentDefinition::fromArray($id, $data);
            if(isset($this->definitions[$definition->id])){
                throw new InvalidArgumentException("Duplicate enchantment ID: " . $definition->id);
            }
            $this->definitions[$definition->id] = $definition;
        }
    }

    public function get(string $id) : ?EnchantmentDefinition{
        return $this->definitions[strtolower($id)] ?? null;
    }

    public function all() : array{
        return $this->definitions;
    }

    public function count() : int{
        return count($this->definitions);
    }
}
