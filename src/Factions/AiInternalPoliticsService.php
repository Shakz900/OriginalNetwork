<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Internal politics (Shaakir "Fix all", 2026-12-12): influence,
 * rivalries, disagreement, dissatisfaction, leaving and leadership
 * succession/challenge emerge from member records — kills, gear,
 * tenure, satisfaction, loyalty, ambition — never scripted coups.
 * A stable, satisfied faction produces no challenge; zero upheaval
 * is a correct outcome. Pure decisions; live campaign and the
 * simulation apply the same outcomes (role swaps, morale/stability).
 */
final class AiInternalPoliticsService{

    private static function rand(int &$state) : float{
        $state = ($state * 1103515245 + 12345) & 0x7FFFFFFF;
        return $state / 0x7FFFFFFF;
    }

    /** Influence a member actually carries in the faction. */
    public static function influence(array $member, float $gearTier, int $now) : float{
        $tenureDays = max(0.0, ($now - (int)($member["joined_at"] ?? $now)) / 86400.0);
        return round(
            (float)($member["skill"] ?? 0.5) * 20.0
            + min(30.0, (int)($member["kills"] ?? 0) * 1.5)
            + $gearTier * 6.0
            + min(10.0, $tenureDays * 2.0)
            + (float)($member["traits"]["ambition"] ?? 0.5) * 8.0
            + (float)($member["traits"]["sociability"] ?? 0.5) * 6.0
            - (int)($member["deaths"] ?? 0) * 0.8, 2);
    }

    /**
     * Evaluate one faction's politics this cycle.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,float> $gearTierByMemberId
     * @return array{stability:float,morale_delta:float,events:array<int,array<string,mixed>>,
     *   influence:array<string,float>,rivalries:array<int,array{0:string,1:string}>}
     *   event kinds: disagreement|challenge|succession|leaving_risk
     */
    public static function evaluate(array $members, float $factionMorale,
        array $gearTierByMemberId, int $now, int $seed) : array{
        $state = $seed === 0 ? 515151 : abs($seed);
        $influence = [];
        $leader = null; $challenger = null;
        $satisfactionSum = 0.0; $dissatisfied = 0;
        foreach($members as $m){
            $id = (string)($m["id"] ?? "");
            $influence[$id] = self::influence($m, (float)($gearTierByMemberId[$id] ?? 0.0), $now);
            $sat = (float)($m["satisfaction"] ?? 0.7);
            $satisfactionSum += $sat;
            if($sat < 0.4){ $dissatisfied++; }
            if(($m["role"] ?? "") === "leader"){ $leader = $m; }
            elseif(in_array($m["role"] ?? "", ["officer", "attacker"], true)
                && (float)($m["traits"]["ambition"] ?? 0.5) > 0.55
                && ($challenger === null
                    || $influence[$id] > $influence[(string)$challenger["id"]])){
                $challenger = $m;
            }
        }
        $count = max(1, count($members));
        $avgSat = $satisfactionSum / $count;
        $stability = round(max(0.0, min(1.0,
            $avgSat * 0.55 + $factionMorale * 0.35
            - ($dissatisfied / $count) * 0.35)), 3);
        $events = []; $rivalries = []; $moraleDelta = 0.0;

        // Rivalries: ambitious members of similar influence compete.
        $sorted = $members;
        usort($sorted, static fn($a, $b) =>
            ($influence[(string)($b["id"] ?? "")] ?? 0) <=> ($influence[(string)($a["id"] ?? "")] ?? 0));
        for($i = 0; $i + 1 < min(4, count($sorted)); $i++){
            $a = $sorted[$i]; $b = $sorted[$i + 1];
            $gap = abs(($influence[(string)$a["id"]] ?? 0) - ($influence[(string)$b["id"]] ?? 0));
            if($gap < 6.0
                && (float)($a["traits"]["ambition"] ?? 0.5) > 0.5
                && (float)($b["traits"]["ambition"] ?? 0.5) > 0.5){
                $rivalries[] = [(string)$a["name"], (string)$b["name"]];
                if(self::rand($state) < 0.30){
                    $events[] = ["kind" => "disagreement",
                        "a" => (string)$a["name"], "b" => (string)$b["name"],
                        "text" => $a["name"] . " and " . $b["name"]
                            . " disagreed over faction direction (influence rivalry)"];
                    $moraleDelta -= 0.01;
                }
            }
        }

        // Leadership challenge/succession: only from real pressure —
        // challenger influence clearly above leader + dissatisfaction.
        if($leader !== null && $challenger !== null){
            $leaderInf = $influence[(string)$leader["id"]] ?? 0.0;
            $challengerInf = $influence[(string)$challenger["id"]] ?? 0.0;
            $leaderSat = (float)($leader["satisfaction"] ?? 0.7);
            if($challengerInf > $leaderInf + 8.0 && $avgSat < 0.55
                && self::rand($state) < 0.5){
                $events[] = ["kind" => "challenge",
                    "from" => (string)$leader["name"], "to" => (string)$challenger["name"],
                    "from_id" => (string)$leader["id"], "to_id" => (string)$challenger["id"],
                    "text" => $challenger["name"] . " challenged " . $leader["name"]
                        . " for leadership (influence " . round($challengerInf)
                        . " vs " . round($leaderInf) . ", satisfaction "
                        . round($avgSat, 2) . ") and took over"];
                $moraleDelta -= 0.04;
            }elseif($leaderSat < 0.3 && $challengerInf > $leaderInf
                && self::rand($state) < 0.4){
                $events[] = ["kind" => "succession",
                    "from" => (string)$leader["name"], "to" => (string)$challenger["name"],
                    "from_id" => (string)$leader["id"], "to_id" => (string)$challenger["id"],
                    "text" => $leader["name"] . " stepped down dissatisfied; "
                        . $challenger["name"] . " succeeded as leader"];
                $moraleDelta += 0.02;
            }
        }

        // Leaving risk flags (caller applies actual departure rules).
        foreach($members as $m){
            if(($m["role"] ?? "") === "leader"){ continue; }
            if((float)($m["satisfaction"] ?? 1) < 0.35
                && (float)($m["traits"]["loyalty"] ?? 1) < 0.35){
                $events[] = ["kind" => "leaving_risk",
                    "member" => (string)$m["name"], "member_id" => (string)$m["id"],
                    "text" => $m["name"] . " is dissatisfied and may leave"];
            }
        }
        if($stability > 0.75){ $moraleDelta += 0.01; }
        return ["stability" => $stability, "morale_delta" => round($moraleDelta, 3),
            "events" => $events, "influence" => $influence, "rivalries" => $rivalries];
    }

    /** Apply a challenge/succession role swap to a member list. */
    public static function applyLeadershipChange(array &$members, array $event) : bool{
        if(!in_array($event["kind"] ?? "", ["challenge", "succession"], true)){ return false; }
        $done = false;
        foreach($members as &$m){
            if((string)($m["id"] ?? "") === (string)($event["from_id"] ?? "")){
                $m["role"] = "officer"; $done = true;
            }elseif((string)($m["id"] ?? "") === (string)($event["to_id"] ?? "")){
                $m["role"] = "leader"; $done = true;
            }
        }
        unset($m);
        return $done;
    }
}
