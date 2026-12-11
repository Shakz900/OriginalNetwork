<?php

declare(strict_types=1);

namespace Network\Core\Player;

/**
 * Pure kill-feed message formatting — no server, no Player objects, so
 * the exact chat text is unit-testable in tests/run.php.
 *
 * Canonical kill line:
 *   §c⚔ §f<Killer> §7slayed §f<Victim> §7with §e<Weapon> §8(§63 streak§8)
 * The weapon clause is omitted when no weapon label is known; the streak
 * suffix appears only at streak >= 3. Verbs vary by weapon kind so a bow
 * kill reads differently from a sword kill.
 */
final class KillFeedService{

    /** Weapon kind => kill verb. Kinds come from the killer's held item. */
    public static function verbForWeapon(string $weaponKind) : string{
        return match(strtolower(trim($weaponKind))){
            "bow" => "shot down",
            "axe" => "cleaved",
            "sword" => "slayed",
            default => "defeated",
        };
    }

    /**
     * @param string $weapon     display label, e.g. "Diamond Sword" or
     *                           "Bow of Lifesteal III" — "" to omit it
     * @param string $weaponKind "sword"|"bow"|"axe"|"" (drives the verb)
     */
    public static function formatKill(string $killer, string $victim, int $streak, string $weapon = "", string $weaponKind = "") : string{
        $line = "§c⚔ §f" . $killer . " §7" . self::verbForWeapon($weaponKind) . " §f" . $victim;
        if(trim($weapon) !== ""){
            $line .= " §7with §e" . $weapon;
        }
        if($streak >= 3){
            $line .= " §8(§6" . $streak . " streak§8)";
        }
        return $line;
    }

    public static function formatStreakCallout(string $killer, int $streak) : string{
        return "§6§lKILLSTREAK §r§6" . $killer . " §eis on a §6§l" . $streak . " §ekill streak!";
    }

    public static function formatFirstBlood(string $killer, string $victim) : string{
        return "§4§lFIRST BLOOD §r§f" . $killer . " §7drew first blood on §f" . $victim . "§7!";
    }

    public static function formatRevenge(string $killer, string $victim) : string{
        return "§d§lREVENGE §r§f" . $killer . " §7got revenge on §f" . $victim . "§7!";
    }

    public static function formatStreakEnded(string $killer, string $victim, int $endedStreak) : string{
        return "§c§lSTREAK ENDED §r§f" . $killer . " §7ended §f" . $victim . "§7's §e" . $endedStreak . " §7kill streak!";
    }

    /** One-line human summary of a streak reward spec (for the killer). */
    public static function formatReward(array $reward, int $streak) : string{
        $parts = [];
        if(($reward["money"] ?? 0) > 0){
            $parts[] = "§a$" . number_format((int)$reward["money"]);
        }
        if(($reward["tokens"] ?? 0) > 0){
            $parts[] = "§e" . (int)$reward["tokens"] . " Quest Token" . ((int)$reward["tokens"] > 1 ? "s" : "");
        }
        if(($reward["xp"] ?? 0) > 0){
            $parts[] = "§b" . (int)$reward["xp"] . " XP";
        }
        if(isset($reward["crate_key"])){
            $parts[] = "§d1 Cosmic Key";
        }
        return "§6§l" . $streak . " KILL STREAK REWARD §r§7— " . implode(" §7+ ", $parts);
    }
}
