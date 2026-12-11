<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Storage\JsonFileStore;

/**
 * AI rival ladder — the "always have a rival" system for solo players.
 *
 * Ten rungs of AI factions, weakest first. A player (alone, or with
 * faction members) challenges the rung above them; beating it promotes
 * them one rung and pays the rung reward, losing leaves them where they
 * are. The next rung is always harder and better geared, so climbing
 * feels like real progress — and because the ladder is per-player, a
 * solo player always has a fair fight available, never just god-tier
 * bots or empty warzone.
 *
 * FACTION SCALING (the key requirement): a challenge scales with party
 * size, so a team does not trivialise it and a solo player is never
 * locked out:
 *   - Enemy HP  x (1 + 0.60 per extra party member)
 *   - Enemy damage x (1 + 0.25 per extra party member)
 *   - Rewards x (1 + 0.35 per extra party member), capped at x2.0
 * The numbers are PLUGIN DEFAULTS — the wiki publishes no ladder, this
 * ladder is ours, built on the AI factions the AiFactionDirector runs.
 *
 * Persistence: one JSON file (rival-ladder.json) via JsonFileStore.
 * Rewards are paid by the caller through the existing EconomyService /
 * Database (this class only computes them), so there is no second
 * economy here.
 */
final class RivalLadderService{

    /** Rungs, weakest first. Rewards are PLUGIN DEFAULTS. */
    public const RUNGS = [
        0 => ["name" => "Scrap Crew", "gear" => "iron", "level" => 1, "hp_mult" => 1.0, "dmg_mult" => 1.0, "money" => 1000, "tokens" => 1],
        1 => ["name" => "Dust Rats", "gear" => "iron+", "level" => 3, "hp_mult" => 1.1, "dmg_mult" => 1.05, "money" => 2000, "tokens" => 1],
        2 => ["name" => "Rust Gang", "gear" => "diamond", "level" => 5, "hp_mult" => 1.25, "dmg_mult" => 1.1, "money" => 3500, "tokens" => 2],
        3 => ["name" => "Iron Wolves", "gear" => "diamond+", "level" => 8, "hp_mult" => 1.4, "dmg_mult" => 1.2, "money" => 5000, "tokens" => 2],
        4 => ["name" => "Void Runners", "gear" => "enchanted diamond", "level" => 12, "hp_mult" => 1.6, "dmg_mult" => 1.3, "money" => 7500, "tokens" => 3],
        5 => ["name" => "Storm Breakers", "gear" => "G-Set I", "level" => 16, "hp_mult" => 1.8, "dmg_mult" => 1.4, "money" => 10000, "tokens" => 3],
        6 => ["name" => "Night Reapers", "gear" => "G-Set II", "level" => 20, "hp_mult" => 2.0, "dmg_mult" => 1.55, "money" => 15000, "tokens" => 4],
        7 => ["name" => "Titan Guard", "gear" => "G-Set III", "level" => 25, "hp_mult" => 2.3, "dmg_mult" => 1.7, "money" => 25000, "tokens" => 5],
        8 => ["name" => "God Killers", "gear" => "God Set", "level" => 30, "hp_mult" => 2.6, "dmg_mult" => 1.9, "money" => 40000, "tokens" => 6],
        9 => ["name" => "Legends", "gear" => "God Set+", "level" => 35, "hp_mult" => 3.0, "dmg_mult" => 2.1, "money" => 75000, "tokens" => 10],
    ];

    public const MAX_RUNG = 9;

    /** Consecutive losses that demote a player one rung. */
    public const LOSSES_TO_DEMOTE = 2;

    /** @var array<string, array{rung:int, wins:int, losses:int, loss_streak:int}> */
    private array $players = [];

    public function __construct(private string $dataPath){
        $this->load();
    }

    public static function rungName(int $rung) : string{
        return self::RUNGS[max(0, min(self::MAX_RUNG, $rung))]["name"];
    }

    public static function rungDefinition(int $rung) : array{
        return self::RUNGS[max(0, min(self::MAX_RUNG, $rung))];
    }

    /**
     * Party scaling for a challenge. Returns hp/damage/reward multipliers.
     * Solo (1) is always 1.0/1.0/1.0 — a solo player is never punished
     * for playing alone, and a team never gets the solo reward for a
     * team-sized fight. Pure.
     *
     * @return array{hp:float, dmg:float, reward:float}
     */
    public static function scaleForParty(int $partySize) : array{
        $extra = max(0, $partySize - 1);
        return [
            "hp" => 1.0 + 0.60 * $extra,
            "dmg" => 1.0 + 0.25 * $extra,
            "reward" => min(2.0, 1.0 + 0.35 * $extra),
        ];
    }

    /** Scaled enemy stats + reward for challenging $rung with $partySize members. Pure. */
    public static function challengeStats(int $rung, int $partySize) : array{
        $definition = self::rungDefinition($rung);
        $scale = self::scaleForParty($partySize);
        return [
            "name" => $definition["name"],
            "gear" => $definition["gear"],
            "level" => $definition["level"],
            "hp_mult" => round($definition["hp_mult"] * $scale["hp"], 2),
            "dmg_mult" => round($definition["dmg_mult"] * $scale["dmg"], 2),
            "money" => (int)round($definition["money"] * $scale["reward"]),
            "tokens" => (int)round($definition["tokens"] * $scale["reward"]),
        ];
    }

    public function rungOf(string $uuid) : int{
        return $this->state($uuid)["rung"];
    }

    public function winsOf(string $uuid) : int{
        return $this->state($uuid)["wins"];
    }

    /** A player may challenge their current rung or the next one — never skip ahead. */
    public function canChallenge(string $uuid, int $rung) : bool{
        return $rung >= 0 && $rung <= $this->rungOf($uuid) + 1 && $rung <= self::MAX_RUNG;
    }

    /**
     * Record a challenge result for a player (and, when given, their party
     * — every party member's ladder moves together, so a faction team
     * climbs as a team). Win: promote one rung (capped), pay the rung
     * reward. Loss: loss streak grows; 2 in a row demotes one rung.
     * Returns the new rung and the reward earned (0 on a loss).
     *
     * @param list<string> $partyUuids party members; [] = solo
     * @return array{rung:int, money:int, tokens:int}
     */
    public function recordResult(string $uuid, int $rung, bool $won, array $partyUuids = []) : array{
        $members = $partyUuids === [] ? [$uuid] : array_values(array_unique($partyUuids));
        $reward = ["rung" => $this->rungOf($uuid), "money" => 0, "tokens" => 0];
        foreach($members as $member){
            $state = $this->state($member);
            if($won){
                $state["wins"]++;
                $state["loss_streak"] = 0;
                if($rung >= $state["rung"]){
                    $state["rung"] = min(self::MAX_RUNG, $state["rung"] + 1);
                }
                $stats = self::challengeStats($rung, count($members));
                $reward = ["rung" => $state["rung"], "money" => $stats["money"], "tokens" => $stats["tokens"]];
            }else{
                $state["losses"]++;
                $state["loss_streak"]++;
                if($state["loss_streak"] >= self::LOSSES_TO_DEMOTE && $state["rung"] > 0){
                    $state["rung"]--;
                    $state["loss_streak"] = 0;
                }
                $reward = ["rung" => $state["rung"], "money" => 0, "tokens" => 0];
            }
            $this->players[$member] = $state;
        }
        $this->save();
        return $reward;
    }

    /** Ladder snapshot for a player (for /solo rivals). */
    public function snapshot(string $uuid) : array{
        $state = $this->state($uuid);
        $next = min(self::MAX_RUNG, $state["rung"] + 1);
        return [
            "rung" => $state["rung"],
            "rung_name" => self::rungName($state["rung"]),
            "wins" => $state["wins"],
            "losses" => $state["losses"],
            "next_rung" => $next,
            "next_name" => self::rungName($next),
            "next" => self::rungDefinition($next),
        ];
    }

    /** @return array{rung:int, wins:int, losses:int, loss_streak:int} */
    private function state(string $uuid) : array{
        return $this->players[$uuid] ?? ["rung" => 0, "wins" => 0, "losses" => 0, "loss_streak" => 0];
    }

    private function load() : void{
        if(!is_file($this->dataPath)){
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->dataPath), true);
        if(!is_array($decoded) || !is_array($decoded["players"] ?? null)){
            return;
        }
        foreach($decoded["players"] as $uuid => $row){
            if(!is_string($uuid) || !is_array($row)){
                continue;
            }
            $this->players[$uuid] = [
                "rung" => min(self::MAX_RUNG, max(0, (int)($row["rung"] ?? 0))),
                "wins" => max(0, (int)($row["wins"] ?? 0)),
                "losses" => max(0, (int)($row["losses"] ?? 0)),
                "loss_streak" => max(0, (int)($row["loss_streak"] ?? 0)),
            ];
        }
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "players" => $this->players], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        JsonFileStore::write($this->dataPath, $json);
    }
}
