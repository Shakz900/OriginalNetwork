<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\JsonFileStore;

/**
 * Solo dungeon — a wave-based PvE run a single player can win alone,
 * and faction members can join as a party.
 *
 * How it works: a run has 10 waves. Each wave spawns more and tougher
 * enemies than the last; clearing wave 5 pays a Space Key, clearing
 * wave 10 pays a Cosmic Key plus a Godly voucher and a G-Set piece
 * credit. Failing (or leaving) ends the run with the rewards earned so
 * far kept — a run is never a total loss.
 *
 * FACTION SCALING: difficulty and rewards scale with party size, so a
 * team does not trivialise it and a solo player is never locked out:
 *   - Enemies per wave x (1 + 0.50 per extra member)
 *   - Enemy HP x (1 + 0.30 per extra member)
 *   - Money x (1 + 0.35 per extra member), capped at x2.0
 *   - Money is split equally across the party; XP goes to every member
 *     in full; keys / vouchers go to the party leader (documented, so
 *     there is exactly one of each — no duplication).
 * One run per player at a time; 30-minute cooldown after a run ends.
 * All numbers are PLUGIN DEFAULTS.
 *
 * This class is the pure state machine + reward maths. The live layer
 * (SoloCommand / a dungeon listener, wired by the coordinator) owns
 * spawning the actual enemies, teleporting the party, and converting
 * reward entries into items via the existing CrateService / codec.
 * Nothing here touches PocketMine, so it is fully unit-testable.
 */
final class SoloDungeonService{

    public const MAX_WAVE = 10;

    /** Cooldown after a run ends, in seconds. */
    public const COOLDOWN_SECONDS = 1800;

    /** Wave that pays a Space Key, and the final wave's key. */
    public const SPACE_KEY_WAVE = 5;
    public const FINAL_WAVE = 10;

    /** @var array<string, array{leader:string, party:list<string>, wave:int, started:int, ended:?int, failed:bool}> run id => run */
    private array $runs = [];

    /** @var array<string, int> uuid => unix timestamp when they may start again */
    private array $cooldowns = [];

    public function __construct(private string $dataPath){
        $this->load();
    }

    // -- Pure maths -----------------------------------------------------------

    /** Enemies in $wave for a party of $partySize. Pure. */
    public static function enemiesForWave(int $wave, int $partySize) : int{
        $base = 3 + $wave;
        return (int)round($base * (1.0 + 0.50 * max(0, $partySize - 1)));
    }

    /** Enemy HP multiplier for $wave and $partySize. Pure. */
    public static function hpForWave(int $wave, int $partySize) : float{
        return round((1.0 + 0.35 * ($wave - 1)) * (1.0 + 0.30 * max(0, $partySize - 1)), 2);
    }

    /** Money for clearing $wave, split across $partySize members. Pure. */
    public static function moneyForWave(int $wave, int $partySize) : int{
        $total = 250 * $wave;
        return (int)round($total * min(2.0, 1.0 + 0.35 * max(0, $partySize - 1)));
    }

    /** XP for clearing $wave (per member, in full — never split). Pure. */
    public static function xpForWave(int $wave) : int{
        return 100 * $wave;
    }

    /**
     * Bonus items for clearing $wave (leader only): wave 5 = Space Key,
     * wave 10 = Cosmic Key + 1 Godly voucher + 1 G-Set piece credit.
     * Pure. @return list<string>
     */
    public static function bonusForWave(int $wave) : array{
        if($wave === self::SPACE_KEY_WAVE){
            return ["space_key"];
        }
        if($wave === self::FINAL_WAVE){
            return ["cosmic_key", "godly_voucher", "gset_piece"];
        }
        return [];
    }

    // -- Runs -------------------------------------------------------------------

    /** Can $uuid start a run now (no active run, cooldown over)? */
    public function canStart(string $uuid, int $now) : bool{
        if($this->activeRunFor($uuid) !== null){
            return false;
        }
        return $now >= ($this->cooldowns[$uuid] ?? 0);
    }

    /** Seconds until $uuid may start again, 0 when they can start now. */
    public function cooldownRemaining(string $uuid, int $now) : int{
        return max(0, ($this->cooldowns[$uuid] ?? 0) - $now);
    }

    /**
     * Start a run: leader + party (leader first). Returns the run id, or
     * null when the leader cannot start (active run / cooldown).
     */
    public function startRun(string $leaderUuid, array $partyUuids, int $now) : ?string{
        if(!$this->canStart($leaderUuid, $now)){
            return null;
        }
        $party = array_values(array_unique(array_merge([$leaderUuid], $partyUuids)));
        $runId = "dungeon-" . $now . "-" . substr(md5($leaderUuid . "|" . $now), 0, 8);
        $this->runs[$runId] = ["leader" => $leaderUuid, "party" => $party, "wave" => 0, "started" => $now, "ended" => null, "failed" => false];
        $this->save();
        return $runId;
    }

    /** Active run a player is in, or null. @return ?array{id:string, leader:string, party:list<string>, wave:int, started:int} */
    public function activeRunFor(string $uuid) : ?array{
        foreach($this->runs as $id => $run){
            if($run["ended"] === null && in_array($uuid, $run["party"], true)){
                return ["id" => $id, "leader" => $run["leader"], "party" => $run["party"], "wave" => $run["wave"], "started" => $run["started"]];
            }
        }
        return null;
    }

    /**
     * Clear the next wave of a run. Returns the wave rewards, or null when
     * the run does not exist / is already over. Money is the party total
     * (the caller splits it with SoloJourneyService::splitMoney());
     * XP is per member; bonuses go to the leader only.
     *
     * @return ?array{wave:int, money:int, xp:int, bonuses:list<string>, run_over:bool}
     */
    public function completeWave(string $runId, int $now = 0) : ?array{
        $now = $now > 0 ? $now : time();
        $run = $this->runs[$runId] ?? null;
        if($run === null || $run["ended"] !== null){
            return null;
        }
        $wave = $run["wave"] + 1;
        $partySize = count($run["party"]);
        $run["wave"] = $wave;
        $runOver = $wave >= self::MAX_WAVE;
        if($runOver){
            $run["ended"] = $now;
            foreach($run["party"] as $member){
                $this->cooldowns[$member] = $now + self::COOLDOWN_SECONDS;
            }
        }
        $this->runs[$runId] = $run;
        $this->save();
        return [
            "wave" => $wave,
            "money" => self::moneyForWave($wave, $partySize),
            "xp" => self::xpForWave($wave),
            "bonuses" => self::bonusForWave($wave),
            "run_over" => $runOver,
        ];
    }

    /**
     * Fail / abandon a run. Rewards earned so far are kept (the caller
     * already paid them per wave). Returns true when a run was ended.
     */
    public function failRun(string $runId, int $now) : bool{
        $run = $this->runs[$runId] ?? null;
        if($run === null || $run["ended"] !== null){
            return false;
        }
        $run["ended"] = $now;
        $run["failed"] = true;
        $this->runs[$runId] = $run;
        foreach($run["party"] as $member){
            $this->cooldowns[$member] = $now + self::COOLDOWN_SECONDS;
        }
        $this->save();
        return true;
    }

    /** Wave the party is about to face (1-based), 0 when no active run. */
    public function nextWave(string $runId) : int{
        $run = $this->runs[$runId] ?? null;
        if($run === null || $run["ended"] !== null){
            return 0;
        }
        return $run["wave"] + 1;
    }

    private function load() : void{
        if(!is_file($this->dataPath)){
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->dataPath), true);
        if(!is_array($decoded)){
            return;
        }
        foreach($decoded["runs"] ?? [] as $id => $row){
            if(!is_string($id) || !is_array($row)){
                continue;
            }
            $this->runs[$id] = [
                "leader" => (string)($row["leader"] ?? ""),
                "party" => array_values(array_unique(array_map("strval", (array)($row["party"] ?? [])))),
                "wave" => max(0, (int)($row["wave"] ?? 0)),
                "started" => (int)($row["started"] ?? 0),
                "ended" => isset($row["ended"]) ? (int)$row["ended"] : null,
                "failed" => (bool)($row["failed"] ?? false),
            ];
        }
        foreach($decoded["cooldowns"] ?? [] as $uuid => $until){
            if(is_string($uuid)){
                $this->cooldowns[$uuid] = (int)$until;
            }
        }
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "runs" => $this->runs, "cooldowns" => $this->cooldowns], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        JsonFileStore::write($this->dataPath, $json);
    }
}
