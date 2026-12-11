<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\block\VanillaBlocks;
use RuntimeException;

/**
 * Active Gen Buckets: persisted so a server restart does not silently
 * kill every running bucket (they resume on the next tick). Each bucket
 * is {world, x, y, z (head position), dx, dy, dz, block, placed}.
 *
 * The head is the last generated block. Each tick the service advances
 * the head by GenBucketRules::blocksForTicks(TICK_PERIOD) cells, placing
 * the generated block while the target cell is air. A bucket is removed
 * when its head block was broken (the tip is gone), when the next cell
 * is not air, when it reaches MAX_LENGTH, or when its world is gone.
 */
final class GenBucketService{
    /** @var array{version: int, buckets: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "buckets" => []];

    public function __construct(private Main $plugin, private ?string $path = null){
        $this->path ??= $plugin->getDataFolder() . "gen_buckets.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["buckets"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist Gen Bucket data."); }
    }

    /** @return array<string, array<string, mixed>> */
    public function buckets(): array{ return $this->state["buckets"]; }

    /**
     * Start a bucket whose first block is already placed at ($x, $y, $z).
     * Returns the bucket id.
     */
    public function place(string $world, int $x, int $y, int $z, string $direction, string $block): string{
        $dir = GenBucketRules::directionVector($direction) ?? [0, 1, 0];
        $id = $world . ":" . $x . ":" . $y . ":" . $z . ":" . time() . ":" . count($this->state["buckets"]);
        $this->state["buckets"][$id] = [
            "world" => $world, "x" => $x, "y" => $y, "z" => $z,
            "dx" => $dir[0], "dy" => $dir[1], "dz" => $dir[2],
            "block" => $block, "placed" => 1,
        ];
        $this->save();
        return $id;
    }

    public function remove(string $id): void{
        unset($this->state["buckets"][$id]);
        $this->save();
    }

    /** Advance every active bucket by one tick period (5 ticks = 2 blocks). */
    public function tick(): void{
        if($this->state["buckets"] === []){ return; }
        $airId = VanillaBlocks::AIR()->getTypeId();
        $changed = false;
        foreach($this->state["buckets"] as $id => $bucket){
            $world = $this->plugin->getServer()->getWorldManager()->getWorldByName((string)$bucket["world"]);
            if($world === null){ unset($this->state["buckets"][$id]); $changed = true; continue; }
            $block = GenBucketItems::blockFor((string)$bucket["block"]);
            $head = [(int)$bucket["x"], (int)$bucket["y"], (int)$bucket["z"]];
            // The tip was broken (or replaced): this bucket is done.
            if($world->getBlockAt($head[0], $head[1], $head[2])->getTypeId() !== $block->getTypeId()){
                unset($this->state["buckets"][$id]); $changed = true; continue;
            }
            $placed = (int)$bucket["placed"];
            $steps = GenBucketRules::blocksForTicks(GenBucketRules::TICK_PERIOD);
            for($i = 0; $i < $steps; ++$i){
                if($placed >= GenBucketRules::MAX_LENGTH){ break; }
                $next = GenBucketRules::step($head, [(int)$bucket["dx"], (int)$bucket["dy"], (int)$bucket["dz"]]);
                if($next[1] < $world->getMinY() || $next[1] > $world->getMaxY()){ break; }
                if($world->getBlockAt($next[0], $next[1], $next[2])->getTypeId() !== $airId){ break; }
                $world->setBlockAt($next[0], $next[1], $next[2], $block);
                $head = $next;
                ++$placed;
            }
            if($placed >= GenBucketRules::MAX_LENGTH || $head === [(int)$bucket["x"], (int)$bucket["y"], (int)$bucket["z"]]){
                // Finished (max length) or blocked on the very first step.
                unset($this->state["buckets"][$id]);
            }else{
                $this->state["buckets"][$id]["x"] = $head[0];
                $this->state["buckets"][$id]["y"] = $head[1];
                $this->state["buckets"][$id]["z"] = $head[2];
                $this->state["buckets"][$id]["placed"] = $placed;
            }
            $changed = true;
        }
        if($changed){ $this->save(); }
    }
}
