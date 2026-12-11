<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

/**
 * Decayed-ground + Rotten Corpse state for Rot and Decay.
 *
 * Pure state (no PocketMine types): decayed positions and corpses are
 * plain records, so the maths is unit-testable. The live tick lives in
 * CosmicEnchantmentPassiveTask (1-second task): it calls decayAround()
 * for the aura, tick() once a second, and applies the returned damage
 * events through EntityDamageEvent (CAUSE_MAGIC) +
 * CosmicEnchantDispatcher::damageArmor() so protections apply.
 *
 * Positions are "world:x:y:z" strings (block coordinates). A decayed
 * position counts as "under" a player when the player is within 1
 * block horizontally and on the same Y (the player stands on it).
 * Corpses carry their world name + block coordinates; the live tick
 * matches them against online players in the same world by distance.
 */
final class DecayService{
    /**
     * @var array<string, array{expiresAt:int, level:int, ownerKey:string}>
     *   decayed position key => record.
     */
    private static array $decayed = [];

    /**
     * @var array<int, array{ownerKey:string, world:string, x:int, y:int, z:int, level:int, expiresAt:int, createdAt:int}>
     */
    private static array $corpses = [];
    private static int $nextCorpseId = 1;

    public static function positionKey(string $world, int $x, int $y, int $z) : string{
        return $world . ":" . $x . ":" . $y . ":" . $z;
    }

    /**
     * Decay the ground around ($x, $z) at height $y in $world out to
     * RotAndDecayRules::decayRadius($level). Records the block under
     * each (x, z) in the radius (a disc, not a cube). Returns the
     * number of newly decayed positions.
     */
    public static function decayAround(string $world, int $x, int $y, int $z, int $level, int $now, string $ownerKey = "") : int{
        if($level < 1){
            return 0;
        }
        $radius = RotAndDecayRules::decayRadius($level);
        $r = (int)ceil($radius);
        $added = 0;
        for($dx = -$r; $dx <= $r; ++$dx){
            for($dz = -$r; $dz <= $r; ++$dz){
                if(sqrt($dx * $dx + $dz * $dz) > $radius){
                    continue;
                }
                $key = self::positionKey($world, $x + $dx, $y, $z + $dz);
                if(!isset(self::$decayed[$key])){
                    ++$added;
                }
                self::$decayed[$key] = ["expiresAt" => $now + RotAndDecayRules::DECAY_DURATION_SECONDS, "level" => $level, "ownerKey" => $ownerKey];
            }
        }
        return $added;
    }

    public static function isDecayed(string $world, int $x, int $y, int $z) : bool{
        return isset(self::$decayed[self::positionKey($world, $x, $y, $z)]);
    }

    /** Decay level of the ground at a position (0 when not decayed). */
    public static function decayLevelAt(string $world, int $x, int $y, int $z) : int{
        return (int)(self::$decayed[self::positionKey($world, $x, $y, $z)]["level"] ?? 0);
    }

    /** Full decay record at a position (null when not decayed). @return array{expiresAt:int, level:int, ownerKey:string}|null */
    public static function decayAt(string $world, int $x, int $y, int $z) : ?array{
        return self::$decayed[self::positionKey($world, $x, $y, $z)] ?? null;
    }

    public static function decayedCount() : int{
        return count(self::$decayed);
    }

    /**
     * Spawn a Rotten Corpse at ($x, $y, $z) in $world for $ownerKey.
     * At most MAX_CORPSES_PER_WEARER live corpses per wearer; a new
     * one replaces the wearer's oldest. Returns the corpse id.
     */
    public static function spawnCorpse(string $ownerKey, string $world, int $x, int $y, int $z, int $level, int $now) : int{
        if($level < 1){
            return 0;
        }
        $owned = [];
        foreach(self::$corpses as $id => $corpse){
            if($corpse["ownerKey"] === $ownerKey){
                $owned[$id] = $corpse;
            }
        }
        while(count($owned) >= RotAndDecayRules::MAX_CORPSES_PER_WEARER){
            $oldest = null;
            $oldestAt = PHP_INT_MAX;
            foreach($owned as $id => $corpse){
                if((int)$corpse["createdAt"] < $oldestAt){
                    $oldestAt = (int)$corpse["createdAt"];
                    $oldest = $id;
                }
            }
            if($oldest === null){
                break;
            }
            unset(self::$corpses[$oldest], $owned[$oldest]);
        }
        $id = self::$nextCorpseId++;
        self::$corpses[$id] = [
            "ownerKey" => $ownerKey,
            "world" => $world,
            "x" => $x,
            "y" => $y,
            "z" => $z,
            "level" => $level,
            "expiresAt" => $now + RotAndDecayRules::corpseLifetimeSeconds($level),
            "createdAt" => $now,
        ];
        return $id;
    }

    /** @return array<int, array{ownerKey:string, world:string, x:int, y:int, z:int, level:int, expiresAt:int, createdAt:int}> */
    public static function corpses() : array{
        return self::$corpses;
    }

    public static function corpseCount() : int{
        return count(self::$corpses);
    }

    /** Test / shutdown helper: drop all decay + corpse state. */
    public static function reset() : void{
        self::$decayed = [];
        self::$corpses = [];
        self::$nextCorpseId = 1;
    }

    /**
     * Advance the clock to $now. Prunes expired decayed ground and
     * corpses. Returns the decay damage due this second for a player
     * at ($world, $px, $py, $pz): decayed-ground damage and/or corpse
     * damage, each as ["health" => HP, "durability" => per-piece
     * durability, "source" => "decay"|"corpse", "ownerKey" => uuid key
     * of the wearer who decayed the ground / owns the corpse]. The
     * caller applies the damage (and skips same-faction/allies/truces
     * of the owner itself).
     *
     * @return array<int, array{health:float, durability:float, source:string, ownerKey:string}>
     */
    public static function tickForPlayer(string $world, float $px, float $py, float $pz, int $now) : array{
        foreach(self::$decayed as $key => $record){
            if($now >= (int)$record["expiresAt"]){
                unset(self::$decayed[$key]);
            }
        }
        foreach(self::$corpses as $id => $corpse){
            if($now >= (int)$corpse["expiresAt"]){
                unset(self::$corpses[$id]);
            }
        }
        $out = [];
        // Decayed ground: the block under the player's feet.
        $bx = (int)floor($px);
        $by = (int)floor($py) - 1;
        $bz = (int)floor($pz);
        $decay = self::decayAt($world, $bx, $by, $bz);
        $level = (int)($decay["level"] ?? 0);
        if($level > 0){
            $out[] = [
                "health" => RotAndDecayRules::decayHealthDamagePerSecond($level),
                "durability" => RotAndDecayRules::decayDurabilityPerSecond($level),
                "source" => "decay",
                "ownerKey" => (string)($decay["ownerKey"] ?? ""),
            ];
        }
        // Rotten Corpses: any live corpse in the same world in range.
        foreach(self::$corpses as $corpse){
            if($corpse["world"] !== $world){
                continue;
            }
            $dx = $px - ((float)$corpse["x"] + 0.5);
            $dy = $py - (float)$corpse["y"];
            $dz = $pz - ((float)$corpse["z"] + 0.5);
            if(sqrt($dx * $dx + $dy * $dy + $dz * $dz) <= RotAndDecayRules::corpseRadius((int)$corpse["level"])){
                $out[] = [
                    "health" => RotAndDecayRules::CORPSE_HEALTH_DAMAGE_PER_SECOND,
                    "durability" => RotAndDecayRules::corpseDurabilityPerSecond((int)$corpse["level"]),
                    "source" => "corpse",
                    "ownerKey" => (string)$corpse["ownerKey"],
                ];
            }
        }
        return $out;
    }
}
