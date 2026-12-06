<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use InvalidArgumentException;

final class BotProfile{

    public function __construct(
        public readonly BotDifficulty $difficulty,
        public readonly int $reactionMs,
        public readonly float $aimAccuracy,
        public readonly float $movementSkill,
        public readonly float $mistakeRate,
        public readonly int $minimumCps,
        public readonly int $maximumCps,
        public readonly float $minimumReach,
        public readonly float $maximumReach
    ){
        if($reactionMs < 150 || $reactionMs > 1000){
            throw new InvalidArgumentException("Bot reaction time must be between 150 and 1000ms");
        }
        foreach(["aimAccuracy" => $aimAccuracy, "movementSkill" => $movementSkill, "mistakeRate" => $mistakeRate] as $name => $value){
            if($value < 0.0 || $value > 1.0){
                throw new InvalidArgumentException($name . " must be between 0 and 1");
            }
        }
        if($minimumCps < 1 || $maximumCps > 12 || $minimumCps > $maximumCps){
            throw new InvalidArgumentException("Bot CPS must be an ordered range between 1 and 12");
        }
        if($minimumReach < 2.5 || $maximumReach > 3.0 || $minimumReach > $maximumReach){
            throw new InvalidArgumentException("Bot reach must remain within the configured fair-play range of 2.5 to 3.0 blocks");
        }
    }

    public static function fromArray(BotDifficulty $difficulty, array $values) : self{
        return new self(
            $difficulty,
            (int) ($values["reaction-ms"] ?? 450),
            (float) ($values["aim-accuracy"] ?? 0.7),
            (float) ($values["movement-skill"] ?? 0.5),
            (float) ($values["mistake-rate"] ?? 0.2),
            (int) ($values["min-cps"] ?? 7),
            (int) ($values["max-cps"] ?? 9),
            (float) ($values["min-reach"] ?? 2.8),
            (float) ($values["max-reach"] ?? 3.0)
        );
    }

    public function rollCps() : int{
        return random_int($this->minimumCps, $this->maximumCps);
    }

    public function rollReach() : float{
        $minimum = (int) round($this->minimumReach * 1000);
        $maximum = (int) round($this->maximumReach * 1000);
        return random_int($minimum, $maximum) / 1000;
    }
}
