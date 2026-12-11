<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Short in-character chat lines bots send on kills, deaths and low health.
 * Lines are picked at random so the same bot never repeats the same taunt
 * every fight; the lists are deliberately plain trash-talk, no slurs.
 */
final class BotTaunts{

    private const KILL_LINES = [
        "gg, run it back",
        "too slow. again?",
        "that combo was free",
        "you walked right into that one",
        "clean. want a rematch?",
        "my sword says hi",
        "outplayed. queue up again",
        "that was almost a fight"
    ];

    private const DEATH_LINES = [
        "ok, that was clean",
        "you got me... this time",
        "gg. rematch?",
        "lucky. run it back",
        "fair play, that hurt",
        "alright, you earned that one"
    ];

    private const LOW_HEALTH_LINES = [
        "ok ok, I need a second",
        "that actually hurt",
        "not like this...",
        "heal up, heal up",
        "you're not finishing me that easy"
    ];

    public static function killLine() : string{
        return self::KILL_LINES[random_int(0, count(self::KILL_LINES) - 1)];
    }

    public static function deathLine() : string{
        return self::DEATH_LINES[random_int(0, count(self::DEATH_LINES) - 1)];
    }

    public static function lowHealthLine() : string{
        return self::LOW_HEALTH_LINES[random_int(0, count(self::LOW_HEALTH_LINES) - 1)];
    }
}
