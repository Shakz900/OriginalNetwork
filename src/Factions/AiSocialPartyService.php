<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Live social party state machine (Shaakir "Fix all", 2026-12-12):
 * proposal -> accept/decline -> party forms -> travel -> Warzone
 * patrol -> presence spotting -> ally/enemy call-ins -> fight ->
 * retreat -> loot disposition -> home. Decisions come from
 * AiSocialInitiativeService (same authorities as simulation);
 * campaign turns states into real chat, scout movement and
 * resolveBattle combat accounting. SOTW phase gates preserved:
 * no warzone patrol parties in phase 0, no gank call-ins before
 * phase 2.
 */
final class AiSocialPartyService{

    public const STATES = ["proposed", "travel", "patrol", "spotted",
        "callins", "fight", "retreat", "loot", "done", "declined"];

    /**
     * Form a party from a proposal: mates accept/decline individually.
     *
     * @param array<int,array<string,mixed>> $members
     * @param array<string,float> $traits
     * @param array<string,float> $gearTierById
     * @return array<string,mixed>|null party record, null if declined/too early
     */
    public static function formParty(string $factionId, array $proposer,
        array $members, array $traits, array $gearTierById,
        int $phase, int $now, int $seed) : ?array{
        if($phase < 1){ return null; } // SOTW: grind/base first hour
        $accepted = [(string)$proposer["id"]];
        $declined = [];
        foreach($members as $m){
            if((string)$m["id"] === (string)$proposer["id"]){ continue; }
            if(count($accepted) >= 6){ break; }
            $ok = AiSocialInitiativeService::accepts($m, "warzone_patrol", $traits,
                (float)($gearTierById[(string)$m["id"]] ?? 0.0),
                $seed + crc32((string)$m["id"]));
            if($ok){ $accepted[] = (string)$m["id"]; }
            else{ $declined[] = (string)$m["name"]; }
        }
        if(count($accepted) < 2){ return null; }
        return ["faction" => $factionId, "state" => "travel",
            "proposer" => (string)$proposer["name"],
            "member_ids" => $accepted, "declined" => $declined,
            "started_at" => $now, "state_at" => $now,
            "spotted_faction" => null, "ally_calls" => [],
            "enemy_calls" => [], "loot" => [], "retreated" => false];
    }

    /**
     * Advance the party one step given what is actually present.
     * $spottedFaction is presence-only (caller checks real distance);
     * this service never invents intel.
     *
     * @param array<string,mixed> $party
     * @return array<string,mixed> updated party with "action" for caller
     */
    public static function advance(array $party, bool $arrived, ?string $spottedFaction,
        int $patrolSeconds, int $now) : array{
        $party["action"] = "none";
        switch($party["state"] ?? "done"){
            case "travel":
                if($arrived){
                    $party["state"] = "patrol"; $party["state_at"] = $now;
                    $party["action"] = "patrol";
                }else{ $party["action"] = "travel"; }
                break;
            case "patrol":
                if($spottedFaction !== null && $spottedFaction !== $party["faction"]){
                    $party["state"] = "spotted"; $party["state_at"] = $now;
                    $party["spotted_faction"] = $spottedFaction;
                    $party["action"] = "spotted";
                }elseif($now - (int)$party["state_at"] >= $patrolSeconds){
                    $party["state"] = "retreat"; $party["state_at"] = $now;
                    $party["action"] = "go_home";
                }else{ $party["action"] = "patrol"; }
                break;
            case "spotted":
                $party["state"] = "callins"; $party["state_at"] = $now;
                $party["action"] = "callins";
                break;
            case "callins":
                $party["state"] = "fight"; $party["state_at"] = $now;
                $party["action"] = "fight";
                break;
            case "fight":
                $party["state"] = "loot"; $party["state_at"] = $now;
                $party["action"] = "loot";
                break;
            case "loot":
                $party["state"] = "retreat"; $party["state_at"] = $now;
                $party["action"] = "go_home";
                break;
            case "retreat":
                if($arrived){
                    $party["state"] = "done"; $party["state_at"] = $now;
                    $party["action"] = "done";
                }else{ $party["action"] = "go_home"; }
                break;
            default:
                $party["state"] = "done"; $party["action"] = "done";
        }
        return $party;
    }
}
