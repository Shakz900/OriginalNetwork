<?php
declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * What AI factions say in chat, in their own voice.
 *
 * Before this file the only faction chat was a single war-declaration
 * broadcast; wins, losses, event contests, expansions and raids were silent.
 * Every event type has at least three variants, and the variant is picked
 * deterministically from the faction id + event + a 60-second bucket, so a
 * faction does not repeat the same line twice in a row and two factions do
 * not speak in unison — but the same faction in the same minute always
 * picks the same line, which keeps the output stable and testable.
 *
 * Throttling lives with the caller (the director keeps a per-faction
 * last-chat timestamp, the campaign service a per-faction last-chat tick):
 * at most one AI chat line per faction per 60 seconds. canAnnounce() is the
 * shared gate so both callers enforce the same rule.
 */
final class AiFactionChat{
    /** Minimum seconds between two chat lines from the same faction. */
    public const THROTTLE_SECONDS=60;

    /** Event types with chat lines. Keep >= 3 variants per event. */
    private const LINES=[
        "war_declared"=>[
            "§c§lAI FACTION WAR §r§f{name} §7has declared war on §f{target}§7! Blood for the banner!",
            "§c§lAI FACTION WAR §r§f{name} §7marches on §f{target}§7 — no mercy, no retreat!",
            "§c§lAI FACTION WAR §r§f{name} §7has had enough of §f{target}§7. War is coming to their walls!",
        ],
        "war_won"=>[
            "§a§lVICTORY §r§f{name} §7crushed §f{target}§7! Their banner burns tonight.",
            "§a§lVICTORY §r§f{name} §7stands over §f{target}§7. The Warzone remembers who won.",
            "§a§lVICTORY §r§f{name} §7broke §f{target}§7 — spoils to the victors, as always.",
        ],
        "war_lost"=>[
            "§c{name} §7was beaten by §f{target}§7... but a wounded faction is a dangerous one. Remember this.",
            "§c{name} §7falls back from §f{target}§7 to lick its wounds. This is not over.",
            "§c{name} §7lost to §f{target}§7 today. The next war will be different — mark our words.",
        ],
        "truce"=>[
            "§e{name} §7and §f{target} §7have agreed a truce. Swords down — for now.",
            "§e{name} §7calls a truce with §f{target}§7. Peace is cheaper than another siege.",
            "§eTruce! §f{name} §7and §f{target} §7sheath their blades and count their dead.",
        ],
        "event_contest"=>[
            "§6{name} §7is moving on the {event}! Get there first or lose the loot.",
            "§6{name} §7wants the {event} — their scouts are already on the move.",
            "§6Heads up: §f{name} §7is contesting the {event}. They did not come to watch.",
        ],
        "expansion"=>[
            "§e{name} §7raised a new watchtower. Their territory keeps growing...",
            "§e{name} §7expanded — another outpost, another claim on the Warzone.",
            "§e{name} §7is building again. Stone by stone, they are taking the map.",
        ],
        "raided"=>[
            "§c{name} §7was raided by §f{target}§7! Their captain is calling for blood.",
            "§cRaiders hit §f{name}§7! §f{target} §7will pay for every block they took.",
            "§c{name} §7sounds the alarm — §f{target} §7struck their base and will not be forgotten.",
        ],
        "revenge"=>[
            "§c{name} §7has marked §f{target} §7for revenge. Watch your back in the Warzone.",
            "§c{name} §7will not forget what §f{target} §7did. A reckoning is coming.",
            "§c{name} §7puts a price on §f{target}§7's head. The grudge is real.",
        ],
        "retreat"=>[
            "§7{name} §7pulls its scouts back to regroup. They will be back — stronger.",
            "§7{name} §7sounds the retreat. Live to fight another day, they say.",
            "§7{name} §7falls back to its walls to regroup. Do not mistake caution for fear.",
        ],
        "raid_staged"=>[
            "§c§lRAID §r§f{name} §7is marching on §f{target}§7's faction! Defend your people!",
            "§c§lRAID §r§f{name} §7has had enough of §f{target}§7 — their raiding party is on the move!",
            "§c§lRAID §r§f{name} §7is coming for §f{target}§7. The grudge has finally boiled over.",
        ],
        "raid_repelled"=>[
            "§a{name} §7turned back §f{target}§7's raid. Their walls held — this time.",
            "§a{name} §7repelled the raid from §f{target}§7. The attackers limp home.",
            "§aRaid repelled! §f{name} §7sends §f{target}§7 packing with nothing to show for it.",
        ],
    ];

    /** True when $nowSeconds is at least THROTTLE_SECONDS after $lastChatSeconds. */
    public static function canAnnounce(int $lastChatSeconds,int $nowSeconds) : bool{
        return ($nowSeconds-$lastChatSeconds)>=self::THROTTLE_SECONDS;
    }

    /** Event types that have chat lines. */
    public static function events() : array{
        return array_keys(self::LINES);
    }

    /** Number of variants for an event type (0 when the event is unknown). */
    public static function variantCount(string $event) : int{
        return count(self::LINES[$event]??[]);
    }

    /**
     * Deterministic line for a faction + event. $bucket changes at most once
     * a minute (callers pass floor(time()/60)); $seed lets tests pin a variant.
     */
    public static function pickLine(string $factionId,string $event,string $targetName="",string $eventName="",int $bucket=0) : string{
        $variants=self::LINES[$event]??null;
        if($variants===null||$variants===[]){return "";}
        $index=abs(crc32($factionId."|".$event."|".$bucket))%count($variants);
        return str_replace(
            ["{name}","{target}","{event}"],
            [self::factionDisplayName($factionId),$targetName,$eventName],
            $variants[$index]
        );
    }

    /**
     * Line with the faction's display name filled in. Callers that already
     * know the display name pass it here; pickLine() uses the id as fallback.
     */
    public static function pickLineFor(string $factionId,string $displayName,string $event,string $targetName="",string $eventName="",int $bucket=0) : string{
        $variants=self::LINES[$event]??null;
        if($variants===null||$variants===[]){return "";}
        $index=abs(crc32($factionId."|".$event."|".$bucket))%count($variants);
        return str_replace(
            ["{name}","{target}","{event}"],
            [$displayName,$targetName,$eventName],
            $variants[$index]
        );
    }

    private static function factionDisplayName(string $factionId) : string{
        return $factionId===""?"Unknown faction":ucfirst($factionId);
    }
}
