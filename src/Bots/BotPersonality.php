<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * A bot's personality: not every AI plays the same way. Aggressive bots
 * press fights and chase, defensive bots hold ground and retreat early,
 * grinders prioritise mobs/mining over PvP, hunters actively seek players.
 * Difficulty biases the pick (elite bots hunt more, beginners grind more)
 * but the roll is per-bot, so a squad is never five identical clones.
 */
enum BotPersonality : string{
    case AGGRESSIVE = "aggressive";
    case DEFENSIVE = "defensive";
    case GRINDER = "grinder";
    case HUNTER = "hunter";
    case BALANCED = "balanced";

    public function aggressionBonus() : float{
        return match($this){
            self::AGGRESSIVE => 0.25,
            self::HUNTER => 0.15,
            self::BALANCED => 0.0,
            self::GRINDER => -0.15,
            self::DEFENSIVE => -0.20
        };
    }

    /** Positive = disengages earlier, negative = holds fights longer. */
    public function retreatBonus() : float{
        return match($this){
            self::DEFENSIVE => 0.06,
            self::GRINDER => 0.04,
            self::BALANCED => 0.0,
            self::HUNTER => -0.03,
            self::AGGRESSIVE => -0.05
        };
    }

    /** 0..1 preference for grinding over hunting when both are available. */
    public function grindWeight() : float{
        return match($this){
            self::GRINDER => 0.9,
            self::DEFENSIVE => 0.65,
            self::BALANCED => 0.5,
            self::HUNTER => 0.25,
            self::AGGRESSIVE => 0.2
        };
    }

    /** 0..1 preference for hunting players over grinding. */
    public function huntWeight() : float{
        return 1.0 - $this->grindWeight();
    }

    /** Deterministic weighted pick from a seed (e.g. entity id), so the same bot keeps its personality. */
    public static function forBot(BotDifficulty $difficulty, int $seed) : self{
        $weights = match($difficulty){
            BotDifficulty::BEGINNER => [self::GRINDER, self::GRINDER, self::GRINDER, self::DEFENSIVE, self::DEFENSIVE, self::DEFENSIVE, self::BALANCED, self::BALANCED, self::HUNTER, self::AGGRESSIVE],
            BotDifficulty::CASUAL => [self::GRINDER, self::GRINDER, self::DEFENSIVE, self::DEFENSIVE, self::BALANCED, self::BALANCED, self::BALANCED, self::HUNTER, self::HUNTER, self::AGGRESSIVE],
            BotDifficulty::COMPETITIVE => [self::BALANCED, self::BALANCED, self::BALANCED, self::HUNTER, self::HUNTER, self::AGGRESSIVE, self::AGGRESSIVE, self::GRINDER, self::DEFENSIVE, self::DEFENSIVE],
            BotDifficulty::ADVANCED => [self::HUNTER, self::HUNTER, self::HUNTER, self::AGGRESSIVE, self::AGGRESSIVE, self::AGGRESSIVE, self::BALANCED, self::BALANCED, self::DEFENSIVE, self::GRINDER],
            BotDifficulty::ELITE => [self::HUNTER, self::HUNTER, self::HUNTER, self::AGGRESSIVE, self::AGGRESSIVE, self::AGGRESSIVE, self::AGGRESSIVE, self::BALANCED, self::BALANCED, self::DEFENSIVE]
        };
        return $weights[abs($seed) % count($weights)];
    }
}
