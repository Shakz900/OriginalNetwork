<?php

declare(strict_types=1);

namespace Network\Core\Practice;

final class EloCalculator{

    public static function expectedScore(int $playerRating, int $opponentRating) : float{
        return 1.0 / (1.0 + (10.0 ** (($opponentRating - $playerRating) / 400.0)));
    }

    public static function calculate(int $rating, int $opponentRating, bool $won, int $kFactor = 32) : int{
        $actualScore = $won ? 1.0 : 0.0;
        $change = (int) round($kFactor * ($actualScore - self::expectedScore($rating, $opponentRating)));
        return max(0, $rating + $change);
    }

    public static function calculateDraw(int $rating, int $opponentRating, int $kFactor = 32) : int{
        $change = (int) round($kFactor * (0.5 - self::expectedScore($rating, $opponentRating)));
        return max(0, $rating + $change);
    }
}
