<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Deterministic per-faction personality for the 20 autonomous factions.
 *
 * Before this file every AI faction behaved identically: same war window
 * (strength ratio 0.62-1.65), same scout target (nearest non-ally), same
 * event interest, same retreat behaviour (none). Personality is derived
 * purely from the faction id (crc32), so it is stable across restarts and
 * needs no extra persisted state — the director only stores the outcomes
 * (grudges, level, truces), never the personality itself.
 *
 * Archetypes:
 * - aggressive: declares wars on near-parity or stronger foes, hunts the
 *   strongest / enemy targets, contests bosses and KOTH first, retreats late.
 * - defensive: only fights wars it is likely to win, scouts the nearest
 *   threat, holds outposts and KOTH, retreats early, offers truces when beaten.
 * - opportunistic: fights winnable wars, chases loot events (Envoy) first,
 *   scouts the weakest nearby target.
 * - trader: almost never declares war (needs a clear advantage), scouts
 *   for information only, prioritises Envoy and outpost income, retreats early.
 * - raider: declares on weaker targets, hunts the weakest faction and the
 *   biggest player-faction grudge, prioritises Envoy/LMS loot, retreats late.
 *
 * Difficulty 1-5 scales how sharply the archetype is expressed (war window
 * widening, retreat threshold, gear focus). It is cosmetic pressure, not a
 * separate power stat: a difficulty-5 trader still will not start wars.
 */
final class AiFactionPersonality{
    public const ARCHETYPES=["aggressive","defensive","opportunistic","trader","raider"];

    /** Archetype for a faction id, deterministic across restarts. */
    public static function archetype(string $factionId) : string{
        return self::ARCHETYPES[abs(crc32($factionId))%count(self::ARCHETYPES)];
    }

    /** Difficulty 1-5 for a faction id, deterministic across restarts. */
    public static function difficulty(string $factionId) : int{
        return (abs(crc32($factionId."|difficulty"))%5)+1;
    }

    /** Full personality snapshot for a faction id. */
    public static function forFaction(string $factionId) : array{
        $archetype=self::archetype($factionId);
        $difficulty=self::difficulty($factionId);
        return [
            "archetype"=>$archetype,
            "difficulty"=>$difficulty,
            "war_min"=>self::warMinRatio($archetype,$difficulty),
            "war_max"=>self::warMaxRatio($archetype,$difficulty),
            "retreat_health"=>self::retreatHealthRatio($archetype,$difficulty),
            "gear_focus"=>self::gearFocus($archetype),
            "event_priority"=>self::eventPriority($archetype),
            "scout_preference"=>self::scoutPreference($archetype),
        ];
    }

    /** Minimum attacker:defender strength ratio at which this faction will declare war. */
    public static function warMinRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>0.55,
            "defensive"=>0.85,
            "opportunistic"=>0.62,
            "trader"=>1.10,
            "raider"=>0.50,
            default=>0.62,
        };
        // Higher difficulty widens the window downwards (bolder), lower narrows it.
        return max(0.40,round($base-(($difficulty-3)*0.03),2));
    }

    /** Maximum attacker:defender strength ratio at which this faction will declare war. */
    public static function warMaxRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>1.90,
            "defensive"=>1.30,
            "opportunistic"=>1.65,
            "trader"=>1.40,
            "raider"=>1.50,
            default=>1.65,
        };
        return round($base+(($difficulty-3)*0.05),2);
    }

    /** Health fraction below which this faction's units break off and regroup. */
    public static function retreatHealthRatio(string $archetype,int $difficulty=3) : float{
        $base=match($archetype){
            "aggressive"=>0.15,
            "defensive"=>0.45,
            "opportunistic"=>0.30,
            "trader"=>0.45,
            "raider"=>0.20,
            default=>0.30,
        };
        return max(0.10,min(0.55,round($base-(($difficulty-3)*0.02),2)));
    }

    /** What this faction spends its gear progression on: damage, tank or balanced. */
    public static function gearFocus(string $archetype) : string{
        return match($archetype){
            "aggressive","raider"=>"damage",
            "defensive"=>"tank",
            default=>"balanced",
        };
    }

    /** Event types in the order this faction wants to contest them. */
    public static function eventPriority(string $archetype) : array{
        return match($archetype){
            "aggressive"=>["boss","koth","envoy","lms","outpost"],
            "defensive"=>["outpost","koth","boss","envoy","lms"],
            "opportunistic"=>["envoy","koth","outpost","boss","lms"],
            "trader"=>["envoy","outpost","koth","lms","boss"],
            "raider"=>["envoy","lms","boss","koth","outpost"],
            default=>["koth","envoy","boss","outpost","lms"],
        };
    }

    /** Rank of an event type in this faction's priority list (0 = most wanted). */
    public static function eventRank(string $factionId,string $event) : int{
        $priority=self::eventPriority(self::archetype($factionId));
        $rank=array_search($event,$priority,true);
        return $rank===false?count($priority):(int)$rank;
    }

    /** How this faction picks a scout target: strongest, weakest, nearest or enemy. */
    public static function scoutPreference(string $archetype) : string{
        return match($archetype){
            "aggressive"=>"strongest",
            "defensive"=>"nearest",
            "opportunistic"=>"weakest",
            "trader"=>"nearest",
            "raider"=>"weakest",
            default=>"nearest",
        };
    }

    /** Whether this faction offers a truce instead of a rivalry when it loses a war. */
    public static function offersTruceOnLoss(string $archetype) : bool{
        return in_array($archetype,["defensive","trader"],true);
    }
}
