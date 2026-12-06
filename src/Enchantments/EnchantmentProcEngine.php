<?php

declare(strict_types=1);

namespace Network\Core\Enchantments;

use InvalidArgumentException;

final class EnchantmentProcEngine{

    /** @var array<string, int> */
    private array $cooldowns = [];

    public function __construct(private readonly float $globalChanceCap = 0.35){
        if($globalChanceCap < 0.0 || $globalChanceCap > 0.75){
            throw new InvalidArgumentException("Global enchantment chance cap must be between 0 and 0.75");
        }
    }

    public function tryTrigger(
        EnchantmentDefinition $definition,
        string $playerUuid,
        int $level,
        int $now,
        float $roll,
        float $chanceBonus = 0.0
    ) : bool{
        if($playerUuid === "" || $now < 0 || $roll < 0.0 || $roll > 1.0){
            throw new InvalidArgumentException("Invalid enchantment trigger input");
        }
        if($level < 1 || $level > $definition->maximumLevel){
            return false;
        }
        if($chanceBonus < 0.0 || $chanceBonus > 0.10){
            throw new InvalidArgumentException("Enchantment chance bonus must be between 0 and 0.10");
        }
        return $this->attempt(
            $playerUuid,
            $definition->id,
            $now,
            $roll,
            $definition->chanceAtLevel($level, $this->globalChanceCap) + $chanceBonus,
            $this->globalChanceCap,
            $definition->cooldownSeconds
        );
    }

    /**
     * Shared entry point for set skills and legacy Cosmic procs which have
     * their own balance values rather than an EnchantmentDefinition.
     */
    public function tryTriggerChance(
        string $playerUuid,
        string $procId,
        int $level,
        int $now,
        float $roll,
        float $baseChance,
        float $chancePerLevel,
        int $cooldownSeconds,
        float $chanceCap = 0.75
    ) : bool{
        if($playerUuid === "" || !preg_match('/^[a-z][a-z0-9_]{1,47}$/', $procId)
            || $now < 0 || $roll < 0.0 || $roll > 1.0
            || $baseChance < 0.0 || $baseChance > 0.75
            || $chancePerLevel < 0.0 || $chancePerLevel > 0.10
            || $cooldownSeconds < 0 || $cooldownSeconds > 3600
            || $chanceCap < 0.0 || $chanceCap > 0.75){
            throw new InvalidArgumentException("Invalid custom proc configuration");
        }
        if($level < 1){
            return false;
        }
        $chance = min($chanceCap, $baseChance + (($level - 1) * $chancePerLevel));
        return $this->attempt($playerUuid, $procId, $now, $roll, $chance, $chanceCap, $cooldownSeconds);
    }

    private function attempt(
        string $playerUuid,
        string $procId,
        int $now,
        float $roll,
        float $chance,
        float $chanceCap,
        int $cooldownSeconds
    ) : bool{
        $key = $playerUuid . ":" . $procId;
        if(($this->cooldowns[$key] ?? 0) > $now){
            return false;
        }
        if($roll >= min($chanceCap, $chance)){
            return false;
        }
        $this->cooldowns[$key] = $now + $cooldownSeconds;
        return true;
    }

    public function getCooldownRemaining(EnchantmentDefinition $definition, string $playerUuid, int $now) : int{
        $until = $this->cooldowns[$playerUuid . ":" . $definition->id] ?? 0;
        return max(0, $until - $now);
    }

    public function clearPlayer(string $playerUuid) : void{
        $prefix = $playerUuid . ":";
        foreach(array_keys($this->cooldowns) as $key){
            if(str_starts_with($key, $prefix)){
                unset($this->cooldowns[$key]);
            }
        }
    }
}
