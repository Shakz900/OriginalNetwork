<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

use InvalidArgumentException;

final class EnchantmentCatalog{

    /**
     * CosmicPE rarity colours for enchanted-book names and enchant lore lines.
     * The wiki confirms books and gear lore are colour-coded by rarity tier
     * (wiki.cosmicpe.me/wiki/Enchanting, "Books"); the per-tier mapping below
     * follows the palette seen in CosmicPE gameplay videos/screenshots and
     * still needs a live screenshot check to confirm every tier.
     */
    public const TIER_COLORS = [
        "simple" => "§7",
        "unique" => "§a",
        "elite" => "§b",
        "ultimate" => "§6",
        "legendary" => "§c",
        "soul" => "§d",
        "heroic" => "§5",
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
