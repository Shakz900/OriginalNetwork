<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

use InvalidArgumentException;

final class EnchantmentCatalog{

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
