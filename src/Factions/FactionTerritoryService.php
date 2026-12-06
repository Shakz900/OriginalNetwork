<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\block\Block;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\player\Player;
use RuntimeException;

final class FactionTerritoryService implements Listener{
    private array $state = ["version" => 1, "claims" => [], "power" => [], "wealth" => [], "last_ftop_payout" => 0, "eotw" => ["stage" => 0, "next_tick" => 0, "frozen_top" => false]];
    private string $path;

    private const BLOCK_VALUES = [
        "Monster Spawner" => 50000,
        "Obsidian" => 250,
        "Diamond Block" => 5000,
        "Emerald Block" => 3000,
        "Gold Block" => 1000,
        "Iron Block" => 250
    ];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_territory.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["claims"] ?? null)){
            throw new RuntimeException("Faction territory save is invalid; refusing to overwrite it.");
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionTerritoryService.php state.");}
    }

    private function faction(Player $player) : ?array{
        return $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
    }

    private function worldAllowed(Player $player) : bool{
        return $player->getWorld()->getFolderName() === (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
    }

    private function key(Player $player) : string{
        return $player->getWorld()->getFolderName() . ":" . ($player->getPosition()->getFloorX() >> 4) . ":" . ($player->getPosition()->getFloorZ() >> 4);
    }

    public function claim(Player $player) : void{
        if($this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ $player->sendMessage("§cClaims are locked during EOTW."); return; }
        if(!$this->worldAllowed($player)){ $player->sendMessage("§cYou can only claim chunks in the Faction Warzone."); return; }
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cCreate or join a faction first."); return; }
        if(!in_array($faction["role"], ["leader", "officer"], true)){ $player->sendMessage("§cOnly faction leaders and officers can claim land."); return; }
        $key = $this->key($player);
        $owner = $this->state["claims"][$key] ?? null;
        if($owner === $faction["faction_id"]){ $player->sendMessage("§eYour faction already owns this chunk."); return; }
        $chunkX = $player->getPosition()->getFloorX() >> 4;
        $chunkZ = $player->getPosition()->getFloorZ() >> 4;
        $claimCount = $this->countClaims((string)$faction["faction_id"]);
        if($claimCount > 0 && !$this->hasAdjacentClaim((string)$faction["faction_id"], $player->getWorld()->getFolderName(), $chunkX, $chunkZ)){
            $player->sendMessage("§cYour next claim must connect to one of your existing chunks.");
            return;
        }
        if($owner !== null){
            $ownerPower = (int)($this->state["power"][$owner] ?? 10) + $this->plugin->getFactionProgression()->bonusPower((string)$owner);
            $ownerClaims = $this->countClaims($owner);
            if($ownerPower >= $ownerClaims){ $player->sendMessage("§cThis chunk is protected by another faction."); return; }
        }
        $power = (int)($this->state["power"][$faction["faction_id"]] ?? 10) + $this->plugin->getFactionProgression()->bonusPower((string)$faction["faction_id"]);
        $claims = $this->countClaims($faction["faction_id"]);
        if($claims >= $power){ $player->sendMessage("§cNot enough faction power. Claims: ".$claims." / Power: ".$power.". Gain power or overclaim a weakened rival."); return; }
        $this->state["claims"][$key] = $faction["faction_id"];
        $this->plugin->getFactionProgression()->addXp((string)$faction["faction_id"], 50, "territory claim");
        $this->save();
        $player->sendMessage("§aChunk claimed for §f".$faction["name"]."§a. §7Claims: ".($claims+1)." / Power: ".$power);
    }

    public function unclaim(Player $player) : void{
        if($this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ $player->sendMessage("§cClaims are locked during EOTW."); return; }
        $faction = $this->faction($player);
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){ $player->sendMessage("§cOnly faction leaders and officers can unclaim."); return; }
        $key = $this->key($player);
        if(($this->state["claims"][$key] ?? null) !== $faction["faction_id"]){ $player->sendMessage("§cYour faction does not own this chunk."); return; }
        unset($this->state["claims"][$key]);
        $this->save();
        $player->sendMessage("§eChunk unclaimed.");
    }

    public function getClaimOwner(string $worldName, int $blockX, int $blockZ) : ?string{
        $key = $worldName . ":" . ($blockX >> 4) . ":" . ($blockZ >> 4);
        $owner = $this->state["claims"][$key] ?? null;
        return is_string($owner) ? $owner : null;
    }

    /** Persist an AI faction's land-rush claim without granting it human faction membership. */
    public function claimAi(string $worldName, int $blockX, int $blockZ, string $factionId) : bool{
        if($worldName === "" || $factionId === "" || $this->plugin->getHistory()->getSeason()["state"] === "EOTW_ACTIVE"){
            return false;
        }
        $key = $worldName . ":" . ($blockX >> 4) . ":" . ($blockZ >> 4);
        $owner = $this->state["claims"][$key] ?? null;
        if($owner !== null && $owner !== $factionId){
            return false;
        }
        if($owner === $factionId){
            return true;
        }
        $this->state["claims"][$key] = $factionId;
        $this->save();
        return true;
    }

    /** Roll back an AI claim when its construction site is obstructed. */
    public function releaseAiClaim(string $worldName,int $blockX,int $blockZ,string $expectedOwner) : bool{
        if($worldName===""||$expectedOwner===""){return false;}
        $key=$worldName.":".($blockX>>4).":".($blockZ>>4);
        if(($this->state["claims"][$key]??null)!==$expectedOwner){return false;}
        unset($this->state["claims"][$key]);
        $this->save();
        return true;
    }
    /** Transfer one AI base claim after a winning siege; refuses unexpected third-party owners. */
    public function transferAiClaim(string $worldName,int $blockX,int $blockZ,string $expectedOwner,string $newOwner) : bool{
        if($worldName===""||$expectedOwner===""||$newOwner===""||$expectedOwner===$newOwner||$this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){return false;}
        $key=$worldName.":".($blockX>>4).":".($blockZ>>4);
        $owner=$this->state["claims"][$key]??null;
        if($owner!==null && $owner!==$expectedOwner && $owner!==$newOwner){return false;}
        $this->state["claims"][$key]=$newOwner;
        $this->save();
        return true;
    }
    public function releaseFaction(string $factionId) : void{
        $changed = false;
        foreach($this->state["claims"] as $key => $owner){
            if($owner === $factionId){ unset($this->state["claims"][$key]); $changed = true; }
        }
        $hadMetadata = isset($this->state["power"][$factionId]) || isset($this->state["wealth"][$factionId]);
        unset($this->state["power"][$factionId], $this->state["wealth"][$factionId]);
        if($changed || $hadMetadata){ $this->save(); }
    }

    private function hasAdjacentClaim(string $factionId, string $worldName, int $chunkX, int $chunkZ) : bool{
        foreach([[$chunkX - 1, $chunkZ],[$chunkX + 1, $chunkZ],[$chunkX, $chunkZ - 1],[$chunkX, $chunkZ + 1]] as [$x, $z]){
            if(($this->state["claims"][$worldName . ":" . $x . ":" . $z] ?? null) === $factionId){ return true; }
        }
        return false;
    }

    private function countClaims(string $factionId) : int{
        $count = 0;
        foreach($this->state["claims"] as $owner){ if($owner === $factionId){ ++$count; } }
        return $count;
    }

    public function onDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->worldAllowed($player)){ return; }
        $faction = $this->faction($player);
        if($faction === null){ return; }
        $id = $faction["faction_id"];
        $before = (int)($this->state["power"][$id] ?? 10);
        $this->state["power"][$id] = max(0, $before - 2);
        $this->save();
        $player->sendMessage("§cFaction power lost: -2 §7(".$this->state["power"][$id]." remaining). Excess claims are now vulnerable to overclaim.");
    }

    private function valueFor(Block $block) : int{
        return self::BLOCK_VALUES[$block->getName()] ?? 0;
    }

    public function onPlace(BlockPlaceEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->worldAllowed($player)){ return; }
        $faction = $this->faction($player);
        $placedValue = 0;
        $worldName = $player->getWorld()->getFolderName();
        foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $block]){
            $key = $worldName . ":" . ($x >> 4) . ":" . ($z >> 4);
            $owner = $this->state["claims"][$key] ?? null;
            if($owner !== null && ($faction["faction_id"] ?? null) !== $owner){
                $event->cancel();
                $player->sendMessage("§cThat chunk belongs to another faction.");
                return;
            }
            if($owner !== null){ $placedValue += $this->valueFor($block); }
        }
        if($placedValue > 0 && $faction !== null && !($this->state["eotw"]["frozen_top"]??false)){
            $id = $faction["faction_id"];
            $this->state["wealth"][$id] = (int)($this->state["wealth"][$id] ?? 0) + $placedValue;
            $this->save();
        }
    }

    public function onBreak(BlockBreakEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->worldAllowed($player)){ return; }
        $block = $event->getBlock();
        $position = $block->getPosition();
        $key = $position->getWorld()->getFolderName() . ":" . ($position->getFloorX() >> 4) . ":" . ($position->getFloorZ() >> 4);
        $owner = $this->state["claims"][$key] ?? null;
        $faction = $this->faction($player);
        if($owner !== null && ($faction["faction_id"] ?? null) !== $owner){
            $event->cancel();
            $player->sendMessage("§cThat chunk belongs to another faction.");
            return;
        }
        if($owner !== null && !($this->state["eotw"]["frozen_top"]??false)){
            $value = $this->valueFor($block);
            if($value > 0){
                $this->state["wealth"][$owner] = max(0, (int)($this->state["wealth"][$owner] ?? 0) - $value);
                $this->save();
            }
        }
    }

    public function beginEotw() : void{
        $this->state["eotw"]=["stage"=>0,"next_tick"=>time()+60,"frozen_top"=>true];
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§c§lEOTW §r§eClaiming is locked. The Warzone perimeter will collapse in four phases.");
    }

    public function stopEotw() : void{
        $this->state["eotw"]=["stage"=>0,"next_tick"=>0,"frozen_top"=>false];
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§aEOTW cancelled. Claiming and F Top tracking are restored.");
    }

    public function tickEotw() : void{
        if($this->plugin->getHistory()->getSeason()["state"]!=="EOTW_ACTIVE" || (int)($this->state["eotw"]["next_tick"]??0)>time()){return;}
        $stage=(int)($this->state["eotw"]["stage"]??0);
        $radii=[96,64,32,0];
        if($stage>=count($radii)){return;}
        $radius=$radii[$stage];
        $worldName=(string)$this->plugin->getConfig()->getNested("worlds.factions","cosmic_warzone");
        $spawn=$this->plugin->getWorldRegistry()->ensureLoaded("factions")->getSpawnLocation();
        $cx=(int)floor($spawn->x);$cz=(int)floor($spawn->z);$removed=0;
        foreach($this->state["claims"] as $key=>$owner){
            $parts=explode(":",(string)$key);
            if(count($parts)!==3 || $parts[0]!==$worldName){continue;}
            $chunkX=(int)$parts[1];$chunkZ=(int)$parts[2];
            $dx=($chunkX*16+8)-$cx;$dz=($chunkZ*16+8)-$cz;
            if(($dx*$dx+$dz*$dz)>($radius*$radius)){unset($this->state["claims"][$key]);++$removed;}
        }
        $this->state["eotw"]["stage"]=$stage+1;
        $this->state["eotw"]["next_tick"]=time()+60;
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§c§lEOTW PHASE ".($stage+1)." §r§eSafe radius: ".$radius." blocks. ".$removed." outer claims have collapsed.");
        $this->plugin->getHistory()->record("eotw_phase","server","","","Phase ".($stage+1)." collapsed ".$removed." claims; radius ".$radius,5);
        if($stage+1===count($radii)){
            $this->plugin->getServer()->broadcastMessage("§4§lFINAL WAR §r§cThe outer claims are gone. The central Warzone is the last battleground.");
        }
    }

    public function regeneratePower() : void{
        $changed = false;
        foreach($this->state["power"] as $factionId => $power){
            $faction = $this->plugin->getDatabase()->getFactionById((string)$factionId);
            if($faction === null){ unset($this->state["power"][$factionId]); $changed = true; continue; }
            $cap = 10 + count($this->plugin->getDatabase()->getFactionMembers((string)$factionId)) * 2 + $this->plugin->getFactionProgression()->bonusPower((string)$factionId);
            $current = max(0, (int)$power);
            if($current < $cap){ $this->state["power"][$factionId] = min($cap, $current + 1); $changed = true; }
        }
        if($changed){ $this->save(); }
    }

    public function showPower(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $id = $faction["faction_id"];
        $power = (int)($this->state["power"][$id] ?? 10);
        $claims = $this->countClaims($id);
        $player->sendMessage("§6FACTION POWER §7— §f".$faction["name"]);
        $player->sendMessage("§7Power: §a".$power." §8| §7Claims: §f".$claims." §8| §7Overclaim exposure: ".max(0, $claims-$power));
    }

    public function payTopRewards() : void{
        if(($this->state["eotw"]["frozen_top"] ?? false) || $this->plugin->getHistory()->getSeason()["state"] !== "ACTIVE"){
            return;
        }
        $now = time();
        if($now - (int)($this->state["last_ftop_payout"] ?? 0) < 86400){
            return;
        }
        $rows = [];
        foreach($this->state["wealth"] as $id => $wealth){
            $factionId = (string)$id;
            if($this->plugin->getDatabase()->getFactionById($factionId) === null){ continue; }
            $rows[] = ["id" => $factionId, "wealth" => max(0, (int)$wealth)];
        }
        usort($rows, static fn(array $a, array $b): int => $b["wealth"] <=> $a["wealth"]);
        if($rows === []){ return; }
        $rewards = [10000, 5000, 2500];
        foreach(array_slice($rows, 0, 3) as $index => $row){
            $reward = $rewards[$index];
            if(!$this->plugin->getEconomy()->creditFactionBank($row["id"], $reward, "Daily Faction Top #" . ($index + 1))){
                $this->plugin->getLogger()->warning("Faction Top payout paused because a faction bank credit failed.");
                return;
            }
        }
        $this->state["last_ftop_payout"] = $now;
        $this->save();
        $this->plugin->getServer()->broadcastMessage("Â§6Â§lFACTION TOP REWARDS Â§rÂ§eDaily payouts have been deposited: Â§61st $10,000 Â§8| Â§e2nd $5,000 Â§8| Â§63rd $2,500Â§e.");
        $this->plugin->getHistory()->record("faction_top_payout", "system", "", "", "Daily Faction Top rewards distributed to the top three factions", 5);
    }

    public function showTop(Player $player) : void{
        $rows = [];
        foreach($this->state["wealth"] as $id => $wealth){
            $rows[] = ["id" => (string)$id, "wealth" => (int)$wealth, "claims" => $this->countClaims((string)$id)];
        }
        usort($rows, static fn(array $a, array $b) : int => $b["wealth"] <=> $a["wealth"]);
        $player->sendMessage("§6§lFACTION TOP §7— §fPlaced block value");
        foreach(array_slice($rows, 0, 10) as $i => $row){
            $faction = $this->plugin->getDatabase()->getFactionById($row["id"]);
            $name = is_array($faction) ? (string)$faction["name"] : "Faction";
            $player->sendMessage("§e".($i+1).". §f".$name." §7— §6".$row["wealth"]." §7value, ".$row["claims"]." claims");
        }
        if($rows === []){ $player->sendMessage("§7No placed wealth has been recorded yet."); }
    }
}
