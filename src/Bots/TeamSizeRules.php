<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use InvalidArgumentException;

/**
 * Team-size rules for bot team battles (2026-12-11, Wishlist §9:
 * larger team modes). Pure rules so the sizes, rosters and spawn
 * geometry are unit-testable without a server.
 *
 * UPDATE 2.3 (Shaakir): 10v10 ships in the bot arena with compressed
 * spawn spacing (1.6) and full role rosters. Earlier decision was:
 * - The bot arena (PracticeArenaBuilder::buildPractice) is a single
 *   25x25 floor. Ten fighters a side at the 2-block spawn spacing
 *   need spawn rows at z -9..+9, which sit on top of the gold spawn
 *   pads at z +/-9 and pack 20 combatants into one small arena.
 * - 19 bot entities ticking BotCombatBrain + bounded A* in one arena
 *   roughly doubles the per-tick bot cost of 5v5 for no new gameplay.
 * - A real 10v10 already exists: the temporary faction war
 *   (BotTeamMatchService::startFactionWar) fights on an open
 *   battlefield, not in the bot arena.
 * The arena allocator itself needs no change: it allocates one whole
 * arena slot per match, not one slot per player, so slots already
 * scale with team size — what scales is the in-arena spawn spread
 * (spawnOffset) and the role rosters below.
 */
final class TeamSizeRules{

    /** Team sizes the bot arena supports (players per side). */
    public const ALLOWED_TEAM_SIZES = [5, 6, 10];

    public const DEFAULT_TEAM_SIZE = 5;

    public static function isSupported(int $teamSize) : bool{
        return in_array($teamSize, self::ALLOWED_TEAM_SIZES, true);
    }

    /**
     * Validate a requested size. Returns the size when supported,
     * otherwise throws with the reason the size is refused (used by
     * BotTeamMatchService::start and by the team-size command path).
     */
    public static function requireSupported(int $teamSize) : int{
        if(self::isSupported($teamSize)){
            return $teamSize;
        }
        throw new InvalidArgumentException(
            "Unsupported team size " . $teamSize . ". Bot team battles support 5v5, 6v6 and 10v10."
        );
    }

    /**
     * Bot roles for the player's own side: the player fills one slot,
     * so teamSize - 1 bots. 5v5 keeps the exact original roster
     * (attacker, defender, support, tank); 6v6 adds an archer.
     *
     * @return list<BotRole>
     */
    public static function allyRoles(int $teamSize) : array{
        self::requireSupported($teamSize);
        return match($teamSize){
            10 => [BotRole::ATTACKER, BotRole::ATTACKER, BotRole::ARCHER, BotRole::ARCHER, BotRole::DEFENDER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::SUPPORT, BotRole::TANK],
            6 => [BotRole::ATTACKER, BotRole::ARCHER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK],
            default => [BotRole::ATTACKER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK],
        };
    }

    /**
     * Bot roles for the enemy side: a full teamSize bots. 5v5 keeps
     * the exact original roster; 6v6 adds a second attacker.
     *
     * @return list<BotRole>
     */
    public static function enemyRoles(int $teamSize) : array{
        self::requireSupported($teamSize);
        return match($teamSize){
            10 => [BotRole::ATTACKER, BotRole::ATTACKER, BotRole::ATTACKER, BotRole::ARCHER, BotRole::ARCHER, BotRole::DEFENDER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::SUPPORT, BotRole::TANK],
            6 => [BotRole::ATTACKER, BotRole::ARCHER, BotRole::ATTACKER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK],
            default => [BotRole::ATTACKER, BotRole::ARCHER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK],
        };
    }

    /**
     * Spawn-line offset for the $index-th fighter in a line of $count,
     * centred on the line middle with 2-block spacing. For 6 fighters
     * this spans -5..+5, inside the 25x25 arena (half-width 12) and
     * clear of the gold spawn pads at z +/-9.
     */
    public static function spawnOffset(int $index, int $count) : float{
        // 10v10 compresses spacing so spawn rows stay inside the arena
        // and clear of the gold pads at z +/-9 (max offset 7.2).
        $spacing = $count >= 9 ? 1.6 : 2.0;
        return ($index - ($count - 1) / 2.0) * $spacing;
    }
}
