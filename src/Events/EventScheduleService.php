<?php

declare(strict_types=1);

namespace Network\Core\Events;

use Network\Core\Main;
use Network\Core\UI\CosmicStyle;

/**
 * EventScheduleService — the "what's on" board (/events).
 *
 * Text formatting only: it reads the live services, turns their timers
 * into rows, and renders them through CosmicStyle. It creates NO second
 * scoreboard or bossbar — ScoreboardService stays the authority for
 * those; this service only formats chat text.
 *
 * HONESTY RULE — no invented countdowns. Every row is built from a
 * getter the underlying service actually exposes, and where no getter
 * exists the row says so ("check /envoy time", "check /lms") instead
 * of showing a fabricated timer. What is real, verified against the
 * services on 2026-12-11:
 * - Envoy: FactionCampaignService::getEnvoyTimeLeftTicks() — real
 *   countdown, 30-minute cadence (nextEnvoyTick += 36000 ticks).
 * - KOTH: isKothActive() + getKothTimeLeftTicks() + getKothProgress()
 *   while active; getNextKothTick() - getTick() while idle (20-minute
 *   cadence, nextKothTick += 24000 ticks). NOTE: the campaign code
 *   starts KOTH every ~20 minutes, not daily — the "daily KOTH" line
 *   in ScoreboardService's comment describes the wiki, not this code.
 * - Warzone boss: getNextBossTick() - getTick() — real countdown,
 *   hourly cadence (nextBossTick += 72000 ticks). There is NO public
 *   "boss alive right now" getter (activeBoss is private), so the
 *   board shows time until the next spawn, never a live/alive claim.
 * - LMS: always live (24/7, no start timer exists or is needed);
 *   capturer from LmsService::getCapturer(). The hourly LMS boss has
 *   NO player-free countdown getter — it only surfaces through
 *   getStatus(Player) — so its row says "check /lms", not a timer.
 * - Heroic Envoy Boss (LMS, every 4h): getHeroicBossTimeLeftTicks()
 *   is a real countdown; isHeroicBossAlive() / isHeroicBossUnlocked()
 *   (12-day milestone) are real. This is the 4-hourly boss in the
 *   code — it spawns at LMS, not in the End.
 * - Daily quest reset: QuestService::today() keys on gmdate("Y-m-d"),
 *   i.e. quests refresh at UTC midnight — secondsUntilQuestReset()
 *   counts down to that, a real derived value, not a service timer.
 * - End Envoy: NO service exposes an End envoy timer (there is no End
 *   envoy spawner in the plugin; Heroic Envoys are milestone-gated,
 *   day 21, see MilestoneService). The row says so and points at
 *   /milestone instead of inventing a 4-hour countdown.
 *
 * Testability: buildEvents() and secondsUntilQuestReset() are pure
 * statics — tests/run.php exercises the board without Main or a
 * Bedrock server. nextEvents()/scheduleText() are the thin live layer
 * that reads Main's services defensively (any read failure degrades
 * that row to its "check …" label instead of breaking /events).
 */
final class EventScheduleService{

    /** Server ticks per second. */
    public const TICKS_PER_SECOND = 20;

    public function __construct(private Main $plugin){}

    /** Ticks (20/s) to whole seconds, rounding up so "due" never reads early. */
    public static function ticksToSeconds(int $ticks) : int{
        return (int) ceil(max(0, $ticks) / self::TICKS_PER_SECOND);
    }

    /**
     * Seconds until the next UTC midnight, when daily quests refresh
     * (QuestService::today() uses gmdate("Y-m-d")). Pure; $now is a
     * Unix timestamp override for tests, defaulting to time().
     */
    public static function secondsUntilQuestReset(?int $now = null) : int{
        $now ??= time();
        // Pure UTC arithmetic (not strtotime("tomorrow"), which follows
        // the server's default timezone): next UTC midnight boundary.
        $nextMidnight = (intdiv($now, 86400) + 1) * 86400;
        return max(0, $nextMidnight - $now);
    }

    /**
     * Live board: read every timer the services expose, then build rows.
     * Each read is guarded — a service that is not ready (or throws)
     * degrades its row to the honest "check …" label.
     *
     * @return list<array{id: string, name: string, in_seconds: int|null, label: string, state: string, description: string}>
     */
    public function nextEvents() : array{
        $data = ["quest_reset_seconds" => self::secondsUntilQuestReset()];
        try{
            $campaign = $this->plugin->getFactionCampaign();
            $data["envoy_seconds"] = self::ticksToSeconds($campaign->getEnvoyTimeLeftTicks());
            $data["koth_active"] = $campaign->isKothActive();
            $data["koth_progress"] = $campaign->getKothProgress();
            if($data["koth_active"]){
                $data["koth_seconds_left"] = self::ticksToSeconds($campaign->getKothTimeLeftTicks());
            }else{
                $data["koth_next_seconds"] = self::ticksToSeconds($campaign->getNextKothTick() - $campaign->getTick());
            }
            $data["boss_seconds"] = self::ticksToSeconds($campaign->getNextBossTick() - $campaign->getTick());
        }catch(\Throwable){
            // Envoy / KOTH / boss rows fall back to their "check …" labels.
        }
        try{
            $lms = $this->plugin->getLmsService();
            $data["lms_capturer"] = $lms->getCapturer();
            $data["heroic_alive"] = $lms->isHeroicBossAlive();
            $data["heroic_unlocked"] = $lms->isHeroicBossUnlocked();
            $data["heroic_seconds"] = self::ticksToSeconds($lms->getHeroicBossTimeLeftTicks());
        }catch(\Throwable){
            // LMS / heroic rows fall back to their default labels.
        }
        return self::buildEvents($data);
    }

    /**
     * Pure row builder: raw timer values in, board rows out. $data keys
     * (all optional; a missing key means "this service exposes no timer"):
     * envoy_seconds, koth_active, koth_seconds_left, koth_next_seconds,
     * koth_progress, boss_seconds, lms_capturer, heroic_alive,
     * heroic_unlocked, heroic_seconds, quest_reset_seconds.
     *
     * Row shape: id, name, in_seconds (null when no countdown exists),
     * label (human display), state (live|soon|timed|unknown — drives
     * the colour in scheduleText()), description.
     *
     * @param array<string, mixed> $data
     * @return list<array{id: string, name: string, in_seconds: int|null, label: string, state: string, description: string}>
     */
    public static function buildEvents(array $data) : array{
        $rows = [];

        // Envoy — real 30-minute countdown when the campaign exposes it.
        $envoySeconds = $data["envoy_seconds"] ?? null;
        if($envoySeconds === null){
            $rows[] = self::row("envoy", "Envoy Drop", null, "check /envoy time", "unknown",
                "15-30 supply chests land across the Warzone.");
        }elseif($envoySeconds <= 0){
            $rows[] = self::row("envoy", "Envoy Drop", 0, "due now — check the Warzone", "soon",
                "15-30 supply chests land across the Warzone.");
        }else{
            $rows[] = self::row("envoy", "Envoy Drop", (int) $envoySeconds, CosmicStyle::timeLeft((int) $envoySeconds), "timed",
                "15-30 supply chests land across the Warzone, every 30 minutes.");
        }

        // KOTH — live progress while active, real countdown while idle.
        if(!empty($data["koth_active"])){
            $left = (int) ($data["koth_seconds_left"] ?? 0);
            $pct = (int) floor(((float) ($data["koth_progress"] ?? 0.0)) * 100);
            $rows[] = self::row("koth", "King of the Hill", $left,
                "LIVE NOW — ends in " . CosmicStyle::timeLeft($left) . " (" . $pct . "% captured)", "live",
                "Hold the central Warzone beacon for 5 minutes to capture it.");
        }else{
            $next = $data["koth_next_seconds"] ?? null;
            if($next === null){
                $rows[] = self::row("koth", "King of the Hill", null, "check /koth", "unknown",
                    "Hold the central Warzone beacon for 5 minutes to capture it.");
            }elseif($next <= 0){
                $rows[] = self::row("koth", "King of the Hill", 0, "starting soon", "soon",
                    "Hold the central Warzone beacon for 5 minutes to capture it.");
            }else{
                $rows[] = self::row("koth", "King of the Hill", (int) $next, CosmicStyle::timeLeft((int) $next), "timed",
                    "Hold the central Warzone beacon for 5 minutes to capture it.");
            }
        }

        // LMS — 24/7 by design; no start timer exists or is needed.
        $capturer = $data["lms_capturer"] ?? null;
        $rows[] = self::row("lms", "LMS Arena", null, "live now — 24/7", "live",
            "Last Man Standing in the Warzone arena"
            . ($capturer !== null && $capturer !== "" ? " — held by " . (string) $capturer : "")
            . ". Survive to earn money and XP every minute.");

        // Warzone boss — real hourly countdown; no "boss alive" getter exists.
        $bossSeconds = $data["boss_seconds"] ?? null;
        if($bossSeconds === null){
            $rows[] = self::row("boss", "Warzone Boss", null, "check the Warzone", "unknown",
                "Brood Mother, King Slime, Undead Assassin, Plague Bloater or Yijki.");
        }elseif($bossSeconds <= 0){
            $rows[] = self::row("boss", "Warzone Boss", 0, "due now", "soon",
                "Brood Mother, King Slime, Undead Assassin, Plague Bloater or Yijki.");
        }else{
            $rows[] = self::row("boss", "Warzone Boss", (int) $bossSeconds, CosmicStyle::timeLeft((int) $bossSeconds), "timed",
                "A new warzone boss spawns every hour. Brood Mother, King Slime, Undead Assassin, Plague Bloater or Yijki.");
        }

        // LMS boss — hourly, but no player-free countdown getter exists
        // (only LmsService::getStatus(Player)), so no timer is invented.
        $rows[] = self::row("lms_boss", "LMS Boss", null, "every hour — check /lms", "unknown",
            "One boss spawns in the LMS arena every hour.");

        // Heroic Envoy Boss — real 4-hourly countdown at LMS, day-12 gated.
        if(!empty($data["heroic_alive"])){
            $rows[] = self::row("heroic_boss", "Heroic Envoy Boss", 0, "LIVE NOW at LMS", "live",
                "A buffed Plague Bloater. Slay it for Heroic loot.");
        }elseif(array_key_exists("heroic_unlocked", $data) && $data["heroic_unlocked"] === false){
            $rows[] = self::row("heroic_boss", "Heroic Envoy Boss", null, "locked — see /milestone", "unknown",
                "Spawns at LMS every 4 hours once the day-12 milestone unlocks.");
        }else{
            $heroicSeconds = $data["heroic_seconds"] ?? null;
            if($heroicSeconds === null){
                $rows[] = self::row("heroic_boss", "Heroic Envoy Boss", null, "every 4h — check /lms", "unknown",
                    "A buffed Plague Bloater at LMS. Slay it for Heroic loot.");
            }elseif($heroicSeconds <= 0){
                $rows[] = self::row("heroic_boss", "Heroic Envoy Boss", 0, "due now at LMS", "soon",
                    "A buffed Plague Bloater at LMS. Slay it for Heroic loot.");
            }else{
                $rows[] = self::row("heroic_boss", "Heroic Envoy Boss", (int) $heroicSeconds, CosmicStyle::timeLeft((int) $heroicSeconds), "timed",
                    "A buffed Plague Bloater at LMS, every 4 hours. Slay it for Heroic loot.");
            }
        }

        // End Envoy — NO timer exists anywhere in the plugin. Do not invent one.
        $rows[] = self::row("end_envoy", "End Envoy", null, "no timer — see /milestone", "unknown",
            "Heroic Envoys unlock on day 21 (/milestone); no End envoy is scheduled by any service.");

        // Daily quest reset — real countdown to UTC midnight.
        $resetSeconds = $data["quest_reset_seconds"] ?? null;
        if($resetSeconds === null){
            $rows[] = self::row("quests", "Daily Quest Reset", null, "at UTC midnight", "unknown",
                "Fresh daily quests every day. Check yours with /quests.");
        }else{
            $rows[] = self::row("quests", "Daily Quest Reset", (int) $resetSeconds, CosmicStyle::timeLeft((int) $resetSeconds), "timed",
                "Fresh daily quests at UTC midnight. Check yours with /quests.");
        }

        return $rows;
    }

    /** Multi-line CosmicStyle-formatted board for /events chat output. */
    public function scheduleText() : string{
        return self::formatRows($this->nextEvents());
    }

    /**
     * Pure formatter: rows in, chat text out. Colours by state —
     * green live, yellow due-soon, gold timed, gray unknown.
     *
     * @param list<array{id: string, name: string, in_seconds: int|null, label: string, state: string, description: string}> $rows
     */
    public static function formatRows(array $rows) : string{
        $lines = [CosmicStyle::header("EVENT SCHEDULE"), CosmicStyle::divider()];
        foreach($rows as $row){
            $colour = match((string) ($row["state"] ?? "unknown")){
                "live" => CosmicStyle::GREEN,
                "soon" => CosmicStyle::YELLOW,
                "timed" => CosmicStyle::GOLD,
                default => CosmicStyle::GRAY,
            };
            $lines[] = "§6✦ §f" . (string) $row["name"] . " §8— " . $colour . (string) $row["label"];
            $lines[] = "  §7" . (string) $row["description"];
        }
        $lines[] = CosmicStyle::divider();
        $lines[] = "§7KOTH, envoy and boss loot pays faction points — §e/f create <name> §7to start a faction.";
        return implode("\n", $lines);
    }

    /**
     * @return array{id: string, name: string, in_seconds: int|null, label: string, state: string, description: string}
     */
    private static function row(string $id, string $name, ?int $inSeconds, string $label, string $state, string $description) : array{
        return [
            "id" => $id,
            "name" => $name,
            "in_seconds" => $inSeconds,
            "label" => $label,
            "state" => $state,
            "description" => $description,
        ];
    }
}
