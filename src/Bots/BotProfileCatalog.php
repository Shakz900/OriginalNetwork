<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use InvalidArgumentException;

final class BotProfileCatalog{

    /** @var array<string, BotProfile> */
    private array $profiles = [];

    public function __construct(array $configuration){
        foreach(BotDifficulty::cases() as $difficulty){
            $values = $configuration[$difficulty->value] ?? null;
            if(!is_array($values)){
                throw new InvalidArgumentException("Missing bot profile: " . $difficulty->value);
            }
            $this->profiles[$difficulty->value] = BotProfile::fromArray($difficulty, $values);
        }
    }

    public function get(BotDifficulty|string $difficulty) : BotProfile{
        $key = $difficulty instanceof BotDifficulty ? $difficulty->value : strtolower($difficulty);
        if(!isset($this->profiles[$key])){
            throw new InvalidArgumentException("Unknown bot difficulty: " . $key);
        }
        return $this->profiles[$key];
    }

    public function all() : array{
        return $this->profiles;
    }
}
