<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\VanillaBlocks;

/**
 * Chunk Buster clearing queue (in-memory only — a restart drops
 * unfinished jobs; a half-cleared chunk stays half-cleared and the
 * player can use another buster).
 *
 * Each job clears one chunk, Y:0 to Y:256, bedrock never touched. Up to
 * BLOCKS_PER_TICK blocks per server tick so one buster cannot lag the
 * server. Valuable blocks (F Top wealth: obsidian/diamond/emerald/gold/
 * iron blocks + spawners) cleared by a buster deduct from the faction's
 * F Top wealth, exactly like breaking them by hand, and cleared spawners
 * are unregistered from the spawner service so no ghost entries remain.
 */
final class ChunkBusterService{
    /** @var array<int, array{world: string, chunkX: int, chunkZ: int, factionId: string, x: int, y: int, z: int, done: int}> */
    private array $jobs = [];

    public function __construct(private Main $plugin){}

    /** @return array<int, array{world: string, chunkX: int, chunkZ: int, factionId: string, x: int, y: int, z: int, done: int}> */
    public function jobs(): array{ return $this->jobs; }

    public function queue(string $world, int $chunkX, int $chunkZ, string $factionId): void{
        $this->jobs[] = [
            "world" => $world, "chunkX" => $chunkX, "chunkZ" => $chunkZ,
            "factionId" => $factionId,
            "x" => $chunkX * 16, "y" => ChunkBusterRules::MIN_Y, "z" => $chunkZ * 16,
            "done" => 0,
        ];
    }

    /** Clear up to BLOCKS_PER_TICK blocks across all queued jobs. */
    public function tick(): void{
        if($this->jobs === []){ return; }
        $bedrockId = VanillaBlocks::BEDROCK()->getTypeId();
        $airId = VanillaBlocks::AIR()->getTypeId();
        $budget = ChunkBusterRules::BLOCKS_PER_TICK;
        foreach($this->jobs as $index => $job){
            if($budget <= 0){ break; }
            $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($job["world"]);
            if($world === null){ unset($this->jobs[$index]); continue; }
            $territory = $this->plugin->getFactionTerritory();
            $valueCleared = 0;
            $x = $job["x"]; $y = $job["y"]; $z = $job["z"];
            $baseX = $job["chunkX"] * 16;
            $baseZ = $job["chunkZ"] * 16;
            while($budget > 0){
                $block = $world->getBlockAt($x, $y, $z);
                $id = $block->getTypeId();
                if($id !== $airId && $id !== $bedrockId){
                    if($territory->isValuableBlock($block)){ $valueCleared += $territory->blockValue($block); }
                    if($block->getName() === "Monster Spawner"){
                        $this->plugin->getFactionSpawners()->unregisterAt($x, $y, $z);
                    }
                    $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                }
                --$budget;
                ++$job["done"];
                // Advance: x fastest, then z, then y.
                ++$x;
                if($x >= $baseX + 16){ $x = $baseX; ++$z; }
                if($z >= $baseZ + 16){ $z = $baseZ; ++$y; }
                if($y >= ChunkBusterRules::MAX_Y){ break; }
            }
            if($valueCleared > 0){
                $territory->deductWealth($job["factionId"], $valueCleared);
            }
            if($y >= ChunkBusterRules::MAX_Y){
                unset($this->jobs[$index]);
            }else{
                $job["x"] = $x; $job["y"] = $y; $job["z"] = $z;
                $this->jobs[$index] = $job;
            }
        }
        $this->jobs = array_values($this->jobs);
    }
}
