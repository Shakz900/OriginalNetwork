<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

use InvalidArgumentException;

final class EnchantmentDefinition{

    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly EnchantmentTier $tier,
        public readonly int $maximumLevel,
        public readonly EnchantmentTrigger $trigger,
        public readonly EnchantmentEffectType $effect,
        public readonly float $baseChance,
        public readonly float $chancePerLevel,
        public readonly int $cooldownSeconds,
        public readonly float $magnitude,
        public readonly string $description,
        public readonly bool $referenceOnly = false,
        public readonly string $slot = ""
    ){
        if(!preg_match('/^[a-z][a-z0-9_]{1,31}$/', $id)){
            throw new InvalidArgumentException("Invalid enchantment ID: " . $id);
        }
        if($name === "" || $description === ""){
            throw new InvalidArgumentException("Enchantment name and description are required");
        }
        if($maximumLevel < 1 || $maximumLevel > 10){
            throw new InvalidArgumentException("Enchantment maximum level must be between 1 and 10");
        }
        if($baseChance < 0.0 || $baseChance > 0.35 || $chancePerLevel < 0.0 || $chancePerLevel > 0.10){
            throw new InvalidArgumentException("Enchantment proc chance exceeds allowed bounds");
        }
        if($cooldownSeconds < 0 || $cooldownSeconds > 300){
            throw new InvalidArgumentException("Enchantment cooldown must be between 0 and 300 seconds");
        }
        if($magnitude < 0.0 || $magnitude > 1.0){
            throw new InvalidArgumentException("Enchantment magnitude must be between 0 and 1");
        }
    }

    public function chanceAtLevel(int $level, float $globalCap = 0.35) : float{
        if($level < 1 || $level > $this->maximumLevel){
            return 0.0;
        }
        return min($globalCap, $this->baseChance + (($level - 1) * $this->chancePerLevel));
    }

    public static function fromArray(string $id, array $data) : self{
        return new self(
            strtolower($id),
            (string) ($data["name"] ?? $id),
            EnchantmentTier::from((string) ($data["tier"] ?? "common")),
            (int) ($data["max-level"] ?? 1),
            EnchantmentTrigger::from((string) ($data["trigger"] ?? "on_hit")),
            EnchantmentEffectType::from((string) ($data["effect"] ?? "heal")),
            (float) ($data["chance"] ?? 0.0),
            (float) ($data["chance-per-level"] ?? 0.0),
            (int) ($data["cooldown-seconds"] ?? 0),
            (float) ($data["magnitude"] ?? 0.0),
            (string) ($data["description"] ?? ""),
            (bool) ($data["reference-only"] ?? false),
            (string) ($data["slot"] ?? "")
        );
    }
}
