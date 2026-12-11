<?php

declare(strict_types=1);

namespace Network\Core\Player;

/**
 * Pure killstreak tracking + reward table.
 *
 * Feel/feedback only: this service never touches combat damage, enchants
 * or G-set procs. It holds no economy authority of its own — it only
 * *computes* the reward for a streak milestone; the caller (see
 * KillFeedListener::applyReward()) hands the reward spec to the real
 * authorities (EconomyService for money, Database::addQuestTokens for
 * Quest Tokens, CrateService::giveKey for crate keys, XpManager::addXp
 * for XP). That keeps this class unit-testable with no server running.
 *
 * PLUGIN DEFAULTS — streak reward table (tunable here, one place):
 *   3 kills  => $250 + 25 XP
 *   5 kills  => $500 + 1 Quest Token + 50 XP
 *   8 kills  => $1,000 + 100 XP
 *   12 kills => $2,000 + 2 Quest Tokens + 200 XP
 *   15 kills => $3,500 + 3 Quest Tokens + 300 XP + 1 Cosmic Key
 *              (the key is real: CrateService::giveKey(Player, "cosmic")
 *              exists and hands out a physical Cosmic Key item.)
 * Any other streak length pays nothing; a streak keeps counting past 15
 * (16, 17, ...) but only the listed milestones pay out, once each per
 * streak — re-hitting a milestone requires dying and rebuilding.
 */
final class KillstreakService{

    /**
     * Streak => reward spec. Keys: "money" (int $), "tokens" (int Quest
     * Tokens), "xp" (int XP points via XpManager::addXp), "crate_key"
     * (string crate id for CrateService::giveKey).
     */
    public const STREAK_REWARDS = [
        3 => ["money" => 250, "xp" => 25],
        5 => ["money" => 500, "tokens" => 1, "xp" => 50],
        8 => ["money" => 1000, "xp" => 100],
        12 => ["money" => 2000, "tokens" => 2, "xp" => 200],
        15 => ["money" => 3500, "tokens" => 3, "xp" => 300, "crate_key" => "cosmic"],
    ];

    /** @var array<string, int> uuid => current live streak */
    private array $streaks = [];

    /** @var array<string, int> "killerUuid|victimUuid" => kills this session */
    private array $pairKills = [];

    /** First blood is one per server session (until the next restart). */
    private bool $firstBloodDone = false;

    /** Reward spec for a streak length, or null when it pays nothing. */
    public static function rewardForStreak(int $streak) : ?array{
        return self::STREAK_REWARDS[$streak] ?? null;
    }

    /**
     * Record a player kill.
     *
     * @return array{streak:int, reward:?array, first_blood:bool, revenge:bool, streak_ended:int}
     *   streak       — the killer's new live streak
     *   reward       — STREAK_REWARDS spec for this streak, or null
     *   first_blood  — true only for the first kill of the session
     *   revenge      — true when the victim had killed the killer earlier
     *                  in this session (the victim's pair-kill count > 0)
     *   streak_ended — the victim's streak before it was reset (0 if none)
     */
    public function recordKill(string $killerUuid, string $victimUuid) : array{
        if($killerUuid === "" || $victimUuid === "" || $killerUuid === $victimUuid){
            // Self-kills (fall, void, suicide) never build a streak.
            if($victimUuid !== ""){
                $this->recordDeath($victimUuid);
            }
            return ["streak" => 0, "reward" => null, "first_blood" => false, "revenge" => false, "streak_ended" => 0];
        }
        $revenge = ($this->pairKills[$victimUuid . "|" . $killerUuid] ?? 0) > 0;
        $this->pairKills[$killerUuid . "|" . $victimUuid] = ($this->pairKills[$killerUuid . "|" . $victimUuid] ?? 0) + 1;
        $streakEnded = $this->streaks[$victimUuid] ?? 0;
        unset($this->streaks[$victimUuid]);
        $streak = ($this->streaks[$killerUuid] ?? 0) + 1;
        $this->streaks[$killerUuid] = $streak;
        $firstBlood = !$this->firstBloodDone;
        $this->firstBloodDone = true;
        return [
            "streak" => $streak,
            "reward" => self::rewardForStreak($streak),
            "first_blood" => $firstBlood,
            "revenge" => $revenge,
            "streak_ended" => $streakEnded,
        ];
    }

    /** A death (any cause) ends the victim's live streak. */
    public function recordDeath(string $uuid) : void{
        unset($this->streaks[$uuid]);
    }

    public function getStreak(string $uuid) : int{
        return $this->streaks[$uuid] ?? 0;
    }

    /** Drop all per-player state (call on quit, like the proc listeners). */
    public function clearPlayer(string $uuid) : void{
        unset($this->streaks[$uuid]);
        foreach(array_keys($this->pairKills) as $pair){
            if(str_starts_with($pair, $uuid . "|") || str_ends_with($pair, "|" . $uuid)){
                unset($this->pairKills[$pair]);
            }
        }
    }
}
