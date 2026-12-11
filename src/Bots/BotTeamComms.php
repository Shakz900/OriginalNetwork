<?php

declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Team callouts: short faction/team chat lines that describe what is
 * actually happening — focus target, retreat, regroup, raid warning, low
 * health — so a squad fights like a team instead of five silent bots.
 * Varied per call so the same event does not spam one identical line.
 */
final class BotTeamComms{

    public static function focus(string $targetName) : string{
        $lines = [
            "§e[TEAM] §fFocus §c" . $targetName . "§f — everyone on them!",
            "§e[TEAM] §fBurn §c" . $targetName . "§f down, they are the target!",
            "§e[TEAM] §fAll damage on §c" . $targetName . "§f!"
        ];
        return $lines[random_int(0, count($lines) - 1)];
    }

    public static function retreat() : string{
        $lines = [
            "§e[TEAM] §cFalling back! §fRegroup, do not feed!",
            "§e[TEAM] §cRetreat! §fWe lose this fight, reset!",
            "§e[TEAM] §cPull out! §fHeal up and come back together!"
        ];
        return $lines[random_int(0, count($lines) - 1)];
    }

    public static function regroup(string $allyName) : string{
        return "§e[TEAM] §fRegroup on §a" . $allyName . "§f — stay together!";
    }

    public static function raidWarning(string $raiderName) : string{
        $lines = [
            "§e[TEAM] §c" . $raiderName . " §fis raiding our base! Get back!",
            "§e[TEAM] §cRaid incoming — §f" . $raiderName . " §fis at our base!",
            "§e[TEAM] §cDefend! §f" . $raiderName . " §fis hitting our claim!"
        ];
        return $lines[random_int(0, count($lines) - 1)];
    }

    public static function lowHealth(string $botName) : string{
        return "§e[TEAM] §c" . $botName . " §fis low! Peel for them!";
    }

    public static function eventCallout(string $eventName) : string{
        return "§e[TEAM] §f" . $eventName . " §fis live — moving to contest!";
    }

    public static function kill(string $victimName) : string{
        $lines = [
            "§e[TEAM] §aGot §f" . $victimName . "§a! Keep pushing!",
            "§e[TEAM] §a" . $victimName . " §ais down! Next target!",
            "§e[TEAM] §aDropped §f" . $victimName . "§a — numbers are ours now!"
        ];
        return $lines[random_int(0, count($lines) - 1)];
    }

    public static function help(string $botName) : string{
        return "§e[TEAM] §c" . $botName . " §fneeds help! Converge!";
    }
}
