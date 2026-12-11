<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Factions\SpawnerStackRules;
use Network\Core\Storage\JsonFileStore;

/**
 * Persistent spawner stacks (wiki Spawner page, re-opened 2026-12-11).
 *
 * - Stack cap 10 (2025-08-05 changelog reverted 40 -> 10; latest wins).
 * - Drop rates: 33% normal / 65% lucky / 100% Silk Touch.
 * - Blast resistance 25.
 * - Mining is free for 5 minutes after placement; after that, mining a
 *   placed spawner costs a fine of 10% of the spawner value x stack size.
 * - Mob stacks cap at 32,767; stacks of 64+ persist across restarts.
 * - A stack of 1 takes no fire/water damage; spawner mobs are immobile.
 * - Spawner mobs drop XP only from melee kills; loot always drops.
 *
 * Pure JSON state: the listener owns placement/mining hooks and asks this
 * store for the stack; the numbers above live in SpawnerStackRules.
 */
final class SpawnerStackStore{
    private string $path;
    /** @var array<string, array{mob: string, stack: int, placed_at: int, value: int}> */
    private array $spawners = [];

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["spawners"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->spawners = [];
            $this->save();
            return;
        }
        $this->spawners = $decoded["spawners"];
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "spawners" => $this->spawners], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new \RuntimeException("Unable to persist spawner stacks."); }
    }

    public static function key(string $world, int $x, int $y, int $z) : string{
        return $world . ":" . $x . ":" . $y . ":" . $z;
    }

    /** Place (or re-place) a spawner; returns the stored record. */
    public function place(string $key, string $mob, int $value, ?int $now = null) : array{
        $now ??= time();
        $this->spawners[$key] = ["mob" => $mob, "stack" => 1, "placed_at" => $now, "value" => max(0, $value)];
        $this->save();
        return $this->spawners[$key];
    }

    /**
     * Stack another spawner of the same kind onto this one. Returns the new
     * stack size (capped at SpawnerStackRules::MAX_STACK), or 0 when there
     * is no spawner at this key.
     */
    public function addToStack(string $key, int $count = 1) : int{
        if(!isset($this->spawners[$key])){ return 0; }
        $current = (int)$this->spawners[$key]["stack"];
        $this->spawners[$key]["stack"] = min(SpawnerStackRules::MAX_STACK, $current + max(0, $count));
        $this->save();
        return $this->spawners[$key]["stack"];
    }

    public function stack(string $key) : int{ return (int)($this->spawners[$key]["stack"] ?? 0); }

    public function mob(string $key) : string{ return (string)($this->spawners[$key]["mob"] ?? ""); }

    public function placedAt(string $key) : int{ return (int)($this->spawners[$key]["placed_at"] ?? 0); }

    public function value(string $key) : int{ return (int)($this->spawners[$key]["value"] ?? 0); }

    public function exists(string $key) : bool{ return isset($this->spawners[$key]); }

    /**
     * Mining fine for breaking a placed spawner at $now: free inside the
     * 5-minute window, otherwise 10% of value x stack size.
     */
    public function mineFine(string $key, ?int $now = null) : int{
        if(!isset($this->spawners[$key])){ return 0; }
        $now ??= time();
        $age = $now - (int)$this->spawners[$key]["placed_at"];
        if($age <= SpawnerStackRules::FREE_MINE_SECONDS){ return 0; }
        return (int)floor((int)$this->spawners[$key]["value"] * SpawnerStackRules::LATE_MINE_FINE_RATE * (int)$this->spawners[$key]["stack"]);
    }

    /** Remove a spawner (mined, exploded, unclaimed). Returns its old stack size. */
    public function remove(string $key) : int{
        $stack = $this->stack($key);
        unset($this->spawners[$key]);
        $this->save();
        return $stack;
    }

    /** @return array<string, array{mob: string, stack: int, placed_at: int, value: int}> */
    public function all() : array{ return $this->spawners; }
}
