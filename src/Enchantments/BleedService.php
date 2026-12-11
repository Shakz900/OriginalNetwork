<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\entity\Living;
use pocketmine\player\Player;

/**
 * Bleed — the damage-over-time system Blood Lust (and Devour / Deep
 * Bleed / Bloody Deep Wounds) need.
 *
 * Wiki problem (docs/ENCHANT-VERIFICATION-2026-12-11.md): the wiki Bleed
 * enchant only applies Slowness ("Applies bleed stacks to enemies that
 * decrease their movement speed") — Bleed deals NO damage on CosmicPE,
 * so Blood Lust's trigger ("an enemy player damaged by the Bleed
 * enchantment") can never fire. The wiki publishes no bleed-damage
 * numbers at all, so every number below is a PLUGIN DESIGN DECISION,
 * not wiki canon.
 *
 * Design decisions:
 * - Damage: 0.5 HP per Bleed level per second (L1 = 0.5 HP/s, L6 = 3 HP/s).
 * - Duration: 5 seconds, ticked once per second (5 ticks total).
 * - Stacking: ONE bleed instance per target. Re-applying refreshes the
 *   duration to the full 5s and raises the level to max(existing, new).
 *   Multiple sources do NOT stack damage — the strongest bleed wins.
 * - Persistence: bleed is NOT tied to combat-tag state. It keeps ticking
 *   if the target leaves combat and only ends on expiry or target death
 *   (call remove() on death; the passive task prunes expired entries).
 * - Slowness stays where it was: the legacy "bleed" case in
 *   CosmicCombatListener still applies Slowness on proc; this service
 *   only owns the damage-over-time half.
 *
 * Pure state, keyed by entity key (player UUID, "npc:<id>" for NPCs —
 * same scheme as CosmicEnchantDispatcher::entityKey). The live tick
 * lives in CosmicEnchantmentPassiveTask (runs every 20 ticks = 1s):
 * BleedService::tick() returns the damage events due this second and
 * the task applies them through EntityDamageEvent (CAUSE_MAGIC) so
 * protections apply. NPC bleed state is tracked (Devour / Blood Lust
 * checks use isBleeding()) but the passive task can only damage online
 * players — NPC bleed damage has no live applier yet.
 */
final class BleedService{
    /** PLUGIN DESIGN DECISION: HP of bleed damage per Bleed level per second. */
    public const DAMAGE_PER_LEVEL_PER_SECOND = 0.5;
    /** PLUGIN DESIGN DECISION: bleed duration in seconds. */
    public const DURATION_SECONDS = 5;
    /** PLUGIN DESIGN DECISION: seconds between bleed damage ticks. */
    public const TICK_INTERVAL_SECONDS = 1;

    /**
     * @var array<string, array{level:int, expiresAt:int, nextTickAt:int, sourceKey:string, deepBleedLevel:int}>
     */
    private static array $bleeds = [];

    /** Same key scheme as CosmicEnchantDispatcher::entityKey. */
    public static function keyFor(Living $entity) : string{
        return $entity instanceof Player ? $entity->getUniqueId()->toString() : "npc:" . $entity->getId();
    }

    /** Pure maths: HP dealt by one bleed tick at $level. */
    public static function damagePerTick(int $level) : float{
        return max(0.0, self::DAMAGE_PER_LEVEL_PER_SECOND * max(0, $level));
    }

    /**
     * Apply (or refresh) bleed on $targetKey.
     * Refresh rule: duration resets to the full 5s; level becomes
     * max(existing, new). $deepBleedLevel is the Deep Bleed level on
     * the attacker's weapon at apply time (0 when unknown) — Blood Lust
     * uses it for its heal multiplier.
     */
    public static function apply(string $targetKey, int $level, int $now, string $sourceKey = "", int $deepBleedLevel = 0) : void{
        if($targetKey === "" || $level < 1){
            return;
        }
        $existing = self::$bleeds[$targetKey] ?? null;
        self::$bleeds[$targetKey] = [
            "level" => max($level, (int)($existing["level"] ?? 0)),
            "expiresAt" => $now + self::DURATION_SECONDS,
            "nextTickAt" => $now + self::TICK_INTERVAL_SECONDS,
            "sourceKey" => $sourceKey !== "" ? $sourceKey : (string)($existing["sourceKey"] ?? ""),
            "deepBleedLevel" => $deepBleedLevel > 0 ? $deepBleedLevel : (int)($existing["deepBleedLevel"] ?? 0),
        ];
    }

    public static function isBleeding(string $targetKey) : bool{
        return isset(self::$bleeds[$targetKey]);
    }

    public static function level(string $targetKey) : int{
        return (int)(self::$bleeds[$targetKey]["level"] ?? 0);
    }

    public static function deepBleedLevel(string $targetKey) : int{
        return (int)(self::$bleeds[$targetKey]["deepBleedLevel"] ?? 0);
    }

    public static function secondsRemaining(string $targetKey, int $now) : int{
        return max(0, (int)(self::$bleeds[$targetKey]["expiresAt"] ?? $now) - $now);
    }

    public static function remove(string $targetKey) : void{
        unset(self::$bleeds[$targetKey]);
    }

    /** Test / shutdown helper: drop all bleed state. */
    public static function reset() : void{
        self::$bleeds = [];
    }

    /**
     * Advance the clock to $now. Returns the bleed damage due this
     * second: list of ["key" => entity key, "damage" => HP,
     * "level" => bleed level, "sourceKey" => attacker key,
     * "deepBleedLevel" => int]. Expired entries are pruned. Entries
     * whose target is dead are the caller's job to remove (the passive
     * task only ticks alive players); tick() never damages anything
     * itself — the caller applies the damage through the real event.
     *
     * @return array<int, array{key:string, damage:float, level:int, sourceKey:string, deepBleedLevel:int}>
     */
    public static function tick(int $now) : array{
        $due = [];
        foreach(self::$bleeds as $key => $bleed){
            if($now >= (int)$bleed["expiresAt"]){
                unset(self::$bleeds[$key]);
                continue;
            }
            if($now >= (int)$bleed["nextTickAt"]){
                $due[] = [
                    "key" => $key,
                    "damage" => self::damagePerTick((int)$bleed["level"]),
                    "level" => (int)$bleed["level"],
                    "sourceKey" => (string)$bleed["sourceKey"],
                    "deepBleedLevel" => (int)$bleed["deepBleedLevel"],
                ];
                self::$bleeds[$key]["nextTickAt"] = $now + self::TICK_INTERVAL_SECONDS;
            }
        }
        return $due;
    }
}
