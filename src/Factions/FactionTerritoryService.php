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
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "claims" => [], "power" => [], "wealth" => [], "points" => [], "last_breach" => [], "last_ftop_payout" => 0, "last_ftop_weekly_payout" => 0, "base_floor_y" => [], "eotw" => ["stage" => 0, "next_tick" => 0, "frozen_top" => false]];
    private string $path;

    /** Daily F Top rewards (legacy, kept): 1st/2nd/3rd. */
    public const DAILY_REWARDS = [10000, 5000, 2500];
    /**
     * Weekly F Top rewards (wiki: positions #1-#3 get WEEKLY rewards).
     * PLUGIN DEFAULT — 7x the daily amounts. The real amounts are announced
     * in the CosmicPE Discord and are not published on the wiki, so no wiki
     * figure exists to use. Override in config: factions.ftop.weekly_rewards.
     */
    public const WEEKLY_REWARDS = [70000, 35000, 17500];
    public const DAILY_INTERVAL_SECONDS = 86400;
    public const WEEKLY_INTERVAL_SECONDS = 604800;

    private const BLOCK_VALUES = [
        "Obsidian" => 250,
        "Diamond Block" => 5000,
        "Emerald Block" => 3000,
        "Gold Block" => 1000,
        "Iron Block" => 250
    ];

    /**
     * Wiki spawner value for one spawner of the given type (FactionSpawnerService::MOB_TYPES).
     * Unknown types fall back to the zombie value.
     */
    public function getSpawnerWealth(string $type) : int{
        $data = FactionSpawnerService::MOB_TYPES[strtolower(trim($type))] ?? FactionSpawnerService::MOB_TYPES[FactionSpawnerService::DEFAULT_TYPE];
        return (int)$data["value"];
    }

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_territory.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["claims"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction territory save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
        $this->normalizeClaims();
    }

    /**
     * Claims are stored as ["owner" => factionId, "type" => core|base|raid|premium,
     * "claimed_at" => ts, "rent_due" => ts|null, "weekly_rent" => int].
     * Saves written before claim types existed store a bare faction id string;
     * those migrate to type "base", except each faction's first claim in file
     * order, which becomes its core (the wiki defines the core as the first
     * claim, and the base location follows it).
     */
    private function normalizeClaims() : void{
        $changed = false;
        $seenCore = [];
        foreach($this->state["claims"] as $key => $entry){
            if(is_string($entry)){
                $owner = $entry;
                $type = isset($seenCore[$owner]) ? ClaimTypeRules::TYPE_BASE : ClaimTypeRules::TYPE_CORE;
                $seenCore[$owner] = true;
                $this->state["claims"][$key] = ["owner" => $owner, "type" => $type, "claimed_at" => time(), "rent_due" => null, "weekly_rent" => 0];
                $changed = true;
                continue;
            }
            if(is_array($entry) && is_string($entry["owner"] ?? null)){
                $seenCore[(string)$entry["owner"]] = true;
            }
        }
        if($changed){ $this->save(); }
    }

    /** Normalized claim entry for a "world:chunkX:chunkZ" key, or null. */
    private function claimEntry(string $key) : ?array{
        $entry = $this->state["claims"][$key] ?? null;
        if(is_string($entry)){
            return ["owner" => $entry, "type" => ClaimTypeRules::TYPE_BASE, "claimed_at" => time(), "rent_due" => null, "weekly_rent" => 0];
        }
        if(is_array($entry) && is_string($entry["owner"] ?? null)){
            return array_replace(["type" => ClaimTypeRules::TYPE_BASE, "claimed_at" => time(), "rent_due" => null, "weekly_rent" => 0], $entry);
        }
        return null;
    }

    /** Public claim lookup by world + chunk (for shield / gen-bucket / chunk-buster checks). */
    public function claimAt(string $worldName, int $chunkX, int $chunkZ) : ?array{
        return $this->claimEntry($worldName . ":" . $chunkX . ":" . $chunkZ);
    }

    /** @return array<string, array{owner: string, type: string}> every claim, keyed "world:chunkX:chunkZ" (claim picker). */
    public function claims() : array{
        $out = [];
        foreach($this->state["claims"] as $key => $entry){
            $normal = $this->claimEntry((string)$key);
            if($normal !== null){ $out[(string)$key] = ["owner" => (string)$normal["owner"], "type" => (string)($normal["type"] ?? ClaimTypeRules::TYPE_BASE)]; }
        }
        return $out;
    }

    /** Warzone spawn chunk [world, chunkX, chunkZ] (claim picker corners radiate from here), or null when the world is not loaded. */
    public function warzoneSpawnChunk() : ?array{
        $warzoneName = (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName($warzoneName);
        if($world === null){ return null; }
        $spawn = $world->getSpawnLocation();
        return ["world" => $warzoneName, "chunkX" => ($spawn->getFloorX() >> 4), "chunkZ" => ($spawn->getFloorZ() >> 4)];
    }

    /** True when a block carries F Top wealth (custom blocks + spawners) — used by the shield and chunk buster. */
    public function isValuableBlock(Block $block) : bool{
        return $this->blockValue($block) > 0;
    }

    /** F Top wealth value of one block (spawners count at the default type's value when unregistered). */
    public function blockValue(Block $block, ?string $spawnerType = null) : int{
        return $this->valueFor($block, $spawnerType);
    }

    /** Deduct F Top wealth (chunk buster clearing valuable blocks); never below zero. */
    public function deductWealth(string $factionId, int $amount) : void{
        if($amount <= 0){ return; }
        $this->state["wealth"][$factionId] = max(0, (int)($this->state["wealth"][$factionId] ?? 0) - $amount);
        $this->save();
    }

    private function ownerOf(string $key) : ?string{
        return $this->claimEntry($key)["owner"] ?? null;
    }

    private function typeOf(string $key) : string{
        return (string)($this->claimEntry($key)["type"] ?? ClaimTypeRules::TYPE_BASE);
    }

    private function setClaim(string $key, string $owner, string $type, int $claimedAt, ?int $rentDue, int $weeklyRent) : void{
        $this->state["claims"][$key] = ["owner" => $owner, "type" => $type, "claimed_at" => $claimedAt, "rent_due" => $rentDue, "weekly_rent" => $weeklyRent];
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
        $owner = $this->ownerOf($key);
        if($owner === $faction["faction_id"]){ $player->sendMessage("§eYour faction already owns this chunk (" . $this->typeOf($key) . " claim)."); return; }
        $chunkX = $player->getPosition()->getFloorX() >> 4;
        $chunkZ = $player->getPosition()->getFloorZ() >> 4;
        $worldName = $player->getWorld()->getFolderName();
        $factionId = (string)$faction["faction_id"];
        $claimCount = $this->countClaims($factionId);
        $isFirst = $claimCount === 0;
        if($owner !== null){
            $ownerPower = $this->claimPower((string)$owner);
            $ownerClaims = $this->countClaims($owner);
            if($ownerPower >= $ownerClaims){ $player->sendMessage("§cThis chunk is protected by another faction."); return; }
            // Faction Shield (wiki: Base Building Guide): base claims can
            // neither be unclaimed nor overclaimed during the shield window.
            $ownerClaim = $this->claimEntry($key);
            if($ownerClaim !== null && $this->plugin->getShield()->isExplosionProtected((string)$owner, (string)($ownerClaim["type"] ?? ClaimTypeRules::TYPE_BASE), (int)($ownerClaim["claimed_at"] ?? 0))){
                $player->sendMessage("§cThat faction's shield is active — their base claims cannot be overclaimed right now.");
                return;
            }
            // Audit fix: offline raid protection at the mutation boundary —
            // a player faction with nobody online cannot be overclaimed.
            if($this->plugin->getDatabase()->getFactionById((string)$owner) !== null
                && $this->plugin->getAdminControls()->isFactionOfflineProtected((string)$owner)){
                $player->sendMessage("§cThat faction has no members online — offline raid protection is active.");
                return;
            }
        }
        $power = $this->claimPower($factionId);
        $claims = $claimCount;
        if($claims >= $power){ $player->sendMessage("§cNot enough faction power. Claims: ".$claims." / Power: ".$power.". Gain power or overclaim a weakened rival."); return; }
        // Classify the claim (wiki: core / base / raid / premium).
        $core = $this->coreChunk($factionId, $worldName);
        $connected = $isFirst || $this->isConnectedToCore($factionId, $worldName, $chunkX, $chunkZ);
        $chebyshev = $core === null ? 0 : max(abs($chunkX - $core[0]), abs($chunkZ - $core[1]));
        $warzoneDistance = $this->distanceToWarzoneSpawn($worldName, $chunkX, $chunkZ);
        $type = ClaimTypeRules::classify($isFirst, $connected, $chebyshev, $warzoneDistance);
        $rentDue = null;
        $weeklyRent = 0;
        if($type === ClaimTypeRules::TYPE_PREMIUM){
            $rent = ClaimTypeRules::premiumRent((int)$warzoneDistance);
            if($rent === null){ $player->sendMessage("§cPremium rent could not be priced for this chunk."); return; }
            if(!$this->plugin->getEconomy()->debitFactionBankById($factionId, (int)$rent["initial"], "Premium claim purchase")){
                $player->sendMessage("§cPremium claim: your faction bank needs §a$" . number_format((int)$rent["initial"]) . "§c to claim this chunk (" . $warzoneDistance . " chunk(s) from the warzone). Weekly rent after that: §a$" . number_format((int)$rent["weekly"]) . "§c.");
                return;
            }
            $rentDue = time() + ClaimTypeRules::PREMIUM_RENT_SECONDS;
            $weeklyRent = (int)$rent["weekly"];
            $player->sendMessage("§6Premium claim purchased for §a$" . number_format((int)$rent["initial"]) . "§6. Weekly rent §a$" . number_format($weeklyRent) . "§6 is due in 7 days — see §f/f showpremiumclaims§6.");
        }
        $this->setClaim($key, $factionId, $type, time(), $rentDue, $weeklyRent);
        if($isFirst){
            // Base floor for reverse-layer classification (2026-12-11):
            // the Y the claimer stood on for the faction's first (core)
            // claim. Bases claimed before this was recorded have no floor
            // and are never guessed — enforcement skips them.
            $this->state["base_floor_y"][$factionId] = $player->getPosition()->getFloorY();
        }
        $this->reclassify($factionId, $worldName);
        $this->plugin->getFactionProgression()->addXp($factionId, 50, "territory claim");
        $this->save();
        $label = match($type){
            ClaimTypeRules::TYPE_CORE => "§eCORE claim §7— this chunk is your base. It cannot be unclaimed without /f unclaimall.",
            ClaimTypeRules::TYPE_PREMIUM => "§6PREMIUM claim §7— weekly rent applies.",
            ClaimTypeRules::TYPE_RAID => "§2RAID claim §7— disconnected from your core, it auto-unclaims after 8 hours.",
            default => "§abase claim",
        };
        $player->sendMessage("§aChunk claimed for §f".$faction["name"]."§a (" . $label . "§a). §7Claims: ".($claims+1)." / Power: ".$power);
        $this->plugin->getOnboarding()->recordLandClaimed($player->getUniqueId()->toString());
    }

    public function unclaim(Player $player) : void{
        if($this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ $player->sendMessage("§cClaims are locked during EOTW."); return; }
        $faction = $this->faction($player);
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){ $player->sendMessage("§cOnly faction leaders and officers can unclaim."); return; }
        $key = $this->key($player);
        if($this->ownerOf($key) !== $faction["faction_id"]){ $player->sendMessage("§cYour faction does not own this chunk."); return; }
        // Faction Shield (wiki: Base Building Guide): base claims cannot
        // be unclaimed during the shield window.
        $claim = $this->claimEntry($key);
        if($claim !== null && $this->plugin->getShield()->isExplosionProtected((string)$faction["faction_id"], (string)($claim["type"] ?? ClaimTypeRules::TYPE_BASE), (int)($claim["claimed_at"] ?? 0))){
            $player->sendMessage("§cYour faction shield is active — base claims cannot be unclaimed during the shield window.");
            return;
        }
        // Raid Status (wiki: Raiding, chunk 2): claims under Raid Status
        // cannot be unclaimed.
        $raid = $this->plugin->getRaidStatus();
        if($raid !== null && !$raid->canUnclaim($player->getWorld()->getFolderName(), $player->getPosition()->getFloorX() >> 4, $player->getPosition()->getFloorZ() >> 4)){
            $player->sendMessage("§cThis claim is under Raid Status — it cannot be unclaimed while the raid lasts.");
            return;
        }
        if($this->typeOf($key) === ClaimTypeRules::TYPE_CORE){
            $player->sendMessage("§cThe core claim cannot be unclaimed on its own — it is your base. Use §f/f unclaimall§c to remove every claim.");
            return;
        }
        unset($this->state["claims"][$key]);
        // A base claim that loses its link to the core becomes a raid claim (wiki).
        $this->reclassify((string)$faction["faction_id"], $player->getWorld()->getFolderName());
        // The chunk's sand wall (if any) is freed with the claim.
        $parts = explode(":", $key);
        if(count($parts) === 3){ $this->plugin->getBaseDefence()?->removeSandWall($parts[0], (int)$parts[1], (int)$parts[2]); }
        $this->save();
        $player->sendMessage("§eChunk unclaimed.");
    }

    /** Leader-only: remove every claim of the faction (the only way to drop a core claim). */
    public function unclaimAll(Player $player) : void{
        if($this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){ $player->sendMessage("§cClaims are locked during EOTW."); return; }
        $faction = $this->faction($player);
        if($faction === null || ($faction["role"] ?? "") !== "leader"){ $player->sendMessage("§cOnly the faction leader can unclaim all land."); return; }
        $factionId = (string)$faction["faction_id"];
        // Faction Shield (wiki: Base Building Guide): base claims cannot
        // be unclaimed during the shield window.
        if($this->plugin->getShield()->isShieldActive($factionId)){
            $player->sendMessage("§cYour faction shield is active — claims cannot be unclaimed during the shield window.");
            return;
        }
        // Raid Status (wiki: Raiding, chunk 2): claims under Raid Status
        // cannot be unclaimed.
        $raid = $this->plugin->getRaidStatus();
        if($raid !== null){
            foreach(array_keys($this->state["claims"]) as $key){
                if($this->ownerOf((string)$key) !== $factionId){ continue; }
                $parts = explode(":", (string)$key);
                if(count($parts) === 3 && !$raid->canUnclaim($parts[0], (int)$parts[1], (int)$parts[2])){
                    $player->sendMessage("§cOne of your claims is under Raid Status — claims cannot be unclaimed while the raid lasts.");
                    return;
                }
            }
        }
        $removed = 0;
        foreach(array_keys($this->state["claims"]) as $key){
            if($this->ownerOf((string)$key) === $factionId){ unset($this->state["claims"][$key]); ++$removed; }
        }
        // The base is gone: defence counts reset and the next claim starts
        // a new core with a new recorded floor Y.
        $this->plugin->getBaseDefence()?->releaseFaction($factionId);
        unset($this->state["base_floor_y"][$factionId]);
        $this->save();
        $player->sendMessage($removed === 0 ? "§7Your faction owns no land." : "§eUnclaimed all " . $removed . " chunk(s). Your base is gone — the next claim will be a new core.");
    }

    /** /f showpremiumclaims — wiki command: view due premium rent. */
    public function showPremiumClaims(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $factionId = (string)$faction["faction_id"];
        $rows = [];
        foreach($this->state["claims"] as $key => $entry){
            $claim = $this->claimEntry((string)$key);
            if($claim === null || $claim["owner"] !== $factionId || $claim["type"] !== ClaimTypeRules::TYPE_PREMIUM){ continue; }
            $parts = explode(":", (string)$key);
            $rows[] = ["chunk" => "(" . ($parts[1] ?? "?") . ", " . ($parts[2] ?? "?") . ")", "due" => (int)($claim["rent_due"] ?? 0), "weekly" => (int)($claim["weekly_rent"] ?? 0)];
        }
        $player->sendMessage("§6§lPREMIUM CLAIMS §7— §f" . count($rows) . " rented chunk(s)");
        if($rows === []){
            $player->sendMessage("§7No premium claims. Chunks within 3 chunks of the warzone spawn are premium rentals (wiki prices: 1 chunk $1.5M, 2 chunks $1.125M, 3 chunks $750k, plus weekly rent).");
            return;
        }
        $now = time();
        foreach($rows as $row){
            $dueIn = max(0, $row["due"] - $now);
            $player->sendMessage("§7- §f" . $row["chunk"] . " §7— weekly §a$" . number_format($row["weekly"]) . " §7due in §f" . (int)($dueIn / 86400) . "d " . (int)(($dueIn % 86400) / 3600) . "h §7(faction bank is charged automatically; unpaid rent unclaims the chunk)");
        }
    }

    /** /f map — ASCII chunk map around the player (wiki: core yellow, base light-green, raid dark-green). */
    public function showMap(Player $player) : void{
        if(!$this->worldAllowed($player)){ $player->sendMessage("§c/f map only works in the Faction Warzone."); return; }
        $faction = $this->faction($player);
        $ownId = $faction === null ? null : (string)$faction["faction_id"];
        $chunkX = $player->getPosition()->getFloorX() >> 4;
        $chunkZ = $player->getPosition()->getFloorZ() >> 4;
        $worldName = $player->getWorld()->getFolderName();
        $halfW = (int)floor(FactionMapRenderer::WIDTH / 2);
        $halfH = (int)floor(FactionMapRenderer::HEIGHT / 2);
        $grid = [];
        for($dz = -$halfH; $dz <= $halfH; ++$dz){
            for($dx = -$halfW; $dx <= $halfW; ++$dx){
                $key = $worldName . ":" . ($chunkX + $dx) . ":" . ($chunkZ + $dz);
                $claim = $this->claimEntry($key);
                if($claim !== null){
                    $grid[($chunkX + $dx) . ":" . ($chunkZ + $dz)] = ["owner" => $claim["owner"], "type" => (string)($claim["type"] ?? ClaimTypeRules::TYPE_BASE)];
                }
            }
        }
        $player->sendMessage("§6§lFACTION MAP §7— §fchunk (" . $chunkX . ", " . $chunkZ . ")");
        foreach(FactionMapRenderer::render($grid, $chunkX, $chunkZ, $ownId) as $line){
            $player->sendMessage($line);
        }
    }

    /** Remove raid claims older than 8 hours (wiki). Call from a scheduled task and on claim actions. */
    public function sweepRaidExpiry() : int{
        $now = time();
        $removed = 0;
        foreach(array_keys($this->state["claims"]) as $key){
            $claim = $this->claimEntry((string)$key);
            if($claim !== null && $claim["type"] === ClaimTypeRules::TYPE_RAID && ClaimTypeRules::isRaidExpired((int)($claim["claimed_at"] ?? $now), $now)){
                unset($this->state["claims"][(string)$key]);
                ++$removed;
            }
        }
        if($removed > 0){ $this->save(); }
        return $removed;
    }

    /**
     * Charge weekly premium rent from faction banks; a faction that cannot
     * pay loses the chunk (wiki: "Failure to pay timely rent will
     * automatically unclaim the land"). Call from a scheduled task.
     */
    public function sweepPremiumRent() : int{
        $now = time();
        $charged = 0;
        $unclaimed = 0;
        foreach(array_keys($this->state["claims"]) as $key){
            $claim = $this->claimEntry((string)$key);
            if($claim === null || $claim["type"] !== ClaimTypeRules::TYPE_PREMIUM){ continue; }
            $rentDue = (int)($claim["rent_due"] ?? 0);
            if($rentDue <= 0 || !ClaimTypeRules::isPremiumRentDue($rentDue, $now)){ continue; }
            $weekly = (int)($claim["weekly_rent"] ?? 0);
            if($weekly > 0 && $this->plugin->getEconomy()->debitFactionBankById((string)$claim["owner"], $weekly, "Premium claim weekly rent")){
                $this->state["claims"][(string)$key]["rent_due"] = $now + ClaimTypeRules::PREMIUM_RENT_SECONDS;
                ++$charged;
            }else{
                unset($this->state["claims"][(string)$key]);
                ++$unclaimed;
                $this->plugin->getLogger()->info("Premium claim " . (string)$key . " unclaimed: faction " . (string)$claim["owner"] . " could not pay weekly rent.");
            }
        }
        if($charged > 0 || $unclaimed > 0){ $this->save(); }
        return $charged + $unclaimed;
    }

    /** The faction's core chunk in a world, or null. */
    private function coreChunk(string $factionId, string $worldName) : ?array{
        foreach($this->state["claims"] as $key => $entry){
            $claim = $this->claimEntry((string)$key);
            if($claim === null || $claim["owner"] !== $factionId || $claim["type"] !== ClaimTypeRules::TYPE_CORE){ continue; }
            $parts = explode(":", (string)$key);
            if(count($parts) === 3 && $parts[0] === $worldName){
                return [(int)$parts[1], (int)$parts[2]];
            }
        }
        return null;
    }

    /**
     * BFS from the core through same-faction claims: is (chunkX, chunkZ)
     * connected? A chunk counts as connected when it is in the connected
     * set OR adjacent to it — the chunk being classified for a new claim
     * is not owned yet, so adjacency to the connected set is the test
     * that matters for /f claim.
     */
    private function isConnectedToCore(string $factionId, string $worldName, int $chunkX, int $chunkZ) : bool{
        $core = $this->coreChunk($factionId, $worldName);
        if($core === null){ return false; }
        $seen = [$core[0] . ":" . $core[1] => true];
        $queue = [$core];
        while($queue !== []){
            [$x, $z] = array_pop($queue);
            if($x === $chunkX && $z === $chunkZ){ return true; }
            foreach([[$x - 1, $z], [$x + 1, $z], [$x, $z - 1], [$x, $z + 1]] as [$nx, $nz]){
                if($nx === $chunkX && $nz === $chunkZ){ return true; }
                $id = $nx . ":" . $nz;
                if(isset($seen[$id])){ continue; }
                if($this->ownerOf($worldName . ":" . $nx . ":" . $nz) !== $factionId){ continue; }
                $seen[$id] = true;
                $queue[] = [$nx, $nz];
            }
        }
        return false;
    }

    /**
     * Reclassify a faction's non-core, non-premium claims after a claim /
     * unclaim: connected claims are base, disconnected ones become raid
     * (wiki claim transformation). A claim that flips to raid gets a fresh
     * 8-hour clock.
     */
    private function reclassify(string $factionId, string $worldName) : void{
        $core = $this->coreChunk($factionId, $worldName);
        if($core === null){ return; }
        $now = time();
        foreach(array_keys($this->state["claims"]) as $key){
            $claim = $this->claimEntry((string)$key);
            if($claim === null || $claim["owner"] !== $factionId){ continue; }
            if($claim["type"] === ClaimTypeRules::TYPE_CORE || $claim["type"] === ClaimTypeRules::TYPE_PREMIUM){ continue; }
            $parts = explode(":", (string)$key);
            if(count($parts) !== 3 || $parts[0] !== $worldName){ continue; }
            $connected = $this->isConnectedToCore($factionId, $worldName, (int)$parts[1], (int)$parts[2]);
            $chebyshev = max(abs((int)$parts[1] - $core[0]), abs((int)$parts[2] - $core[1]));
            $want = (!$connected || $chebyshev > ClaimTypeRules::MAX_BASE_DISTANCE_CHUNKS) ? ClaimTypeRules::TYPE_RAID : ClaimTypeRules::TYPE_BASE;
            if($want !== $claim["type"]){
                $this->state["claims"][(string)$key]["type"] = $want;
                if($want === ClaimTypeRules::TYPE_RAID){
                    $this->state["claims"][(string)$key]["claimed_at"] = $now;
                }
            }
        }
    }

    /**
     * Chebyshev chunk distance from the warzone spawn chunk, or null when
     * the warzone world is not loaded. PLUGIN DEFAULT: this plugin's whole
     * factions world is the warzone, so "distance from the warzone" is
     * measured from its spawn chunk (the wiki's warzone is a region inside
     * the overworld, which this plugin does not model).
     */
    private function distanceToWarzoneSpawn(string $worldName, int $chunkX, int $chunkZ) : ?int{
        $warzoneName = (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
        if($worldName !== $warzoneName){ return null; }
        $world = $this->plugin->getWorldRegistry()->getLoadedWorld("factions");
        if($world === null){ return null; }
        $spawn = $world->getSpawnLocation();
        $spawnChunkX = (int)floor($spawn->x) >> 4;
        $spawnChunkZ = (int)floor($spawn->z) >> 4;
        return max(abs($chunkX - $spawnChunkX), abs($chunkZ - $spawnChunkZ));
    }

    public function getClaimOwner(string $worldName, int $blockX, int $blockZ) : ?string{
        return $this->ownerOf($worldName . ":" . ($blockX >> 4) . ":" . ($blockZ >> 4));
    }

    /** Persist an AI faction's land-rush claim without granting it human faction membership. */
    public function claimAi(string $worldName, int $blockX, int $blockZ, string $factionId) : bool{
        if($worldName === "" || $factionId === "" || $this->plugin->getHistory()->getSeason()["state"] === "EOTW_ACTIVE"){
            return false;
        }
        $key = $worldName . ":" . ($blockX >> 4) . ":" . ($blockZ >> 4);
        $owner = $this->ownerOf($key);
        if($owner !== null && $owner !== $factionId){
            return false;
        }
        if($owner === $factionId){
            return true;
        }
        $this->setClaim($key, $factionId, ClaimTypeRules::TYPE_BASE, time(), null, 0);
        $this->save();
        return true;
    }

    /** Roll back an AI claim when its construction site is obstructed. */
    public function releaseAiClaim(string $worldName,int $blockX,int $blockZ,string $expectedOwner) : bool{
        if($worldName===""||$expectedOwner===""){return false;}
        $key=$worldName.":".($blockX>>4).":".($blockZ>>4);
        if($this->ownerOf($key)!==$expectedOwner){return false;}
        unset($this->state["claims"][$key]);
        $this->save();
        return true;
    }
    /** Transfer one AI base claim after a winning siege; refuses unexpected third-party owners. */
    public function transferAiClaim(string $worldName,int $blockX,int $blockZ,string $expectedOwner,string $newOwner) : bool{
        if($worldName===""||$expectedOwner===""||$newOwner===""||$expectedOwner===$newOwner||$this->plugin->getHistory()->getSeason()["state"]==="EOTW_ACTIVE"){return false;}
        $key=$worldName.":".($blockX>>4).":".($blockZ>>4);
        $owner=$this->ownerOf($key);
        if($owner!==null && $owner!==$expectedOwner && $owner!==$newOwner){return false;}
        $entry = $this->claimEntry($key);
        $this->setClaim($key, $newOwner, $entry["type"] ?? ClaimTypeRules::TYPE_BASE, (int)($entry["claimed_at"] ?? time()), isset($entry["rent_due"]) ? (int)$entry["rent_due"] : null, (int)($entry["weekly_rent"] ?? 0));
        $this->save();
        return true;
    }
    public function releaseFaction(string $factionId) : void{
        $changed = false;
        foreach(array_keys($this->state["claims"]) as $key){
            if($this->ownerOf((string)$key) === $factionId){ unset($this->state["claims"][(string)$key]); $changed = true; }
        }
        $hadMetadata = isset($this->state["power"][$factionId]) || isset($this->state["wealth"][$factionId]);
        unset($this->state["power"][$factionId], $this->state["wealth"][$factionId]);
        if(isset($this->state["base_floor_y"][$factionId])){ unset($this->state["base_floor_y"][$factionId]); $changed = true; }
        $this->plugin->getBaseDefence()?->releaseFaction($factionId);
        if($changed || $hadMetadata){ $this->save(); }
    }

    private function countClaims(string $factionId) : int{
        $count = 0;
        foreach(array_keys($this->state["claims"]) as $key){
            if($this->ownerOf((string)$key) === $factionId){ ++$count; }
        }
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
        // Wiki per-player power (PlayerPowerService) also drops -10 on death;
        // the faction pool -2 above is the legacy pool and is kept unchanged.
        $personal = $this->plugin->getPlayerPower()->onDeath($player->getUniqueId()->toString());
        $player->sendMessage("§cFaction power lost: -2 §7(".$this->state["power"][$id]." remaining). Excess claims are now vulnerable to overclaim.");
        $player->sendMessage("§cYour power: -10 §7(".$personal." remaining, min -20).");
    }

    private function valueFor(Block $block, ?string $spawnerType = null) : int{
        if($block->getName() === "Monster Spawner"){
            // Per-type wiki value. Unregistered spawners have no stored type,
            // so they count as the default (zombie) until registered.
            return $this->getSpawnerWealth($spawnerType ?? FactionSpawnerService::DEFAULT_TYPE);
        }
        return self::BLOCK_VALUES[$block->getName()] ?? 0;
    }

    /**
     * Base floor Y for reverse-layer classification: the Y the claimer
     * stood on for the faction's first (core) claim. Null for bases
     * claimed before this was recorded — enforcement skips them rather
     * than guessing a floor.
     */
    private function baseFloorY(string $factionId) : ?int{
        $y = $this->state["base_floor_y"][$factionId] ?? null;
        return is_int($y) ? $y : null;
    }

    /** Does the world already hold a block with this name adjacent to ($x,$y,$z)? $vertical adds up/down (sand walls grow vertically, layers do not). */
    private function hasNamedNeighbour(\pocketmine\world\World $world, int $x, int $y, int $z, string $name, bool $vertical) : bool{
        $name = strtolower($name);
        $offsets = [[1, 0, 0], [-1, 0, 0], [0, 0, 1], [0, 0, -1]];
        if($vertical){ $offsets[] = [0, 1, 0]; $offsets[] = [0, -1, 0]; }
        foreach($offsets as [$dx, $dy, $dz]){
            if(strtolower($world->getBlockAt($x + $dx, $y + $dy, $z + $dz)->getName()) === $name){ return true; }
        }
        return false;
    }

    /**
     * Base-defence cap check at placement. Returns the refusal message,
     * or null when the placement is allowed (and records a new layer/wall
     * when one starts). Rules (2026-12-11, plugin design decisions):
     * reverse layer = obsidian at/below the base floor, one layer per Y
     * level, max 10 per base; sand wall = sand in the buffer (1–20 chunks
     * past the 15-chunk shell edge), max 1 per chunk, max 20 per faction.
     * Extending an existing layer/wall is free — only a new Y level or a
     * new wall in a chunk consumes a slot.
     */
    private function checkBaseDefencePlace(Player $player, string $factionId, string $worldName, int $x, int $y, int $z, Block $block) : ?string{
        $registry = $this->plugin->getBaseDefence();
        if($registry === null){ return null; }
        $name = strtolower(trim($block->getName()));
        $world = $player->getWorld();
        if($name === "obsidian"){
            $floorY = $this->baseFloorY($factionId);
            if($floorY === null){ return null; }
            if(!BaseDefenceRules::isReverseLayer($block->getName(), $y, $floorY)){ return null; }
            if(in_array($y, $registry->reverseLayerLevels($worldName, $factionId), true)){ return null; }
            $error = BaseDefenceRules::reverseLayerError($registry->reverseLayerCount($worldName, $factionId));
            if($error !== null){ return "§c" . $error; }
            $registry->recordReverseLayer($worldName, $factionId, $y);
            return null;
        }
        if($name === "sand"){
            $core = $this->coreChunk($factionId, $worldName);
            if($core === null){ return null; }
            $chunkX = $x >> 4;
            $chunkZ = $z >> 4;
            $cheb = max(abs($chunkX - $core[0]), abs($chunkZ - $core[1]));
            $shellDist = max(0, $cheb - (int)(BaseDefenceRules::SHELL_CHUNKS / 2));
            if(!BaseDefenceRules::isInBuffer($shellDist)){ return null; }
            if($this->hasNamedNeighbour($world, $x, $y, $z, "sand", true)){ return null; }
            $error = BaseDefenceRules::sandWallError($registry->sandWallsInChunk($worldName, $chunkX, $chunkZ), $registry->sandWallTotal($factionId));
            if($error !== null){ return "§c" . $error; }
            $registry->recordSandWall($worldName, $chunkX, $chunkZ, $factionId);
            return null;
        }
        return null;
    }

    /** Free a reverse-layer slot / sand-wall slot when its last block is broken. */
    private function removeBaseDefenceOnBreak(Player $player, string $factionId, Block $block, \pocketmine\world\Position $position) : void{
        $registry = $this->plugin->getBaseDefence();
        if($registry === null){ return; }
        $world = $position->getWorld();
        $worldName = $world->getFolderName();
        $x = $position->getFloorX();
        $y = $position->getFloorY();
        $z = $position->getFloorZ();
        $name = strtolower(trim($block->getName()));
        if($name === "obsidian"){
            $floorY = $this->baseFloorY($factionId);
            if($floorY === null || !BaseDefenceRules::isReverseLayer($block->getName(), $y, $floorY)){ return; }
            if(!$this->hasNamedNeighbour($world, $x, $y, $z, "obsidian", false)){
                $registry->removeReverseLayer($worldName, $factionId, $y);
            }
            return;
        }
        if($name === "sand"){
            $core = $this->coreChunk($factionId, $worldName);
            if($core === null){ return; }
            $chunkX = $x >> 4;
            $chunkZ = $z >> 4;
            $cheb = max(abs($chunkX - $core[0]), abs($chunkZ - $core[1]));
            $shellDist = max(0, $cheb - (int)(BaseDefenceRules::SHELL_CHUNKS / 2));
            if(!BaseDefenceRules::isInBuffer($shellDist)){ return; }
            if(!$this->hasNamedNeighbour($world, $x, $y, $z, "sand", true)){
                $registry->removeSandWall($worldName, $chunkX, $chunkZ);
            }
        }
    }

    public function onPlace(BlockPlaceEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->worldAllowed($player)){ return; }
        $faction = $this->faction($player);
        $placedValue = 0;
        $worldName = $player->getWorld()->getFolderName();
        foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $block]){
            $key = $worldName . ":" . ($x >> 4) . ":" . ($z >> 4);
            $owner = $this->ownerOf($key);
            if($owner !== null && ($faction["faction_id"] ?? null) !== $owner){
                $event->cancel();
                $player->sendMessage("§cThat chunk belongs to another faction.");
                return;
            }
            if($owner !== null && ($faction["faction_id"] ?? null) === $owner){
                // Reverse layers (max 10/base) + sand walls (max 1/chunk,
                // max 20/faction) — caps enforced at placement, not after.
                $defenceError = $this->checkBaseDefencePlace($player, (string)$faction["faction_id"], $worldName, (int)$x, (int)$y, (int)$z, $block);
                if($defenceError !== null){
                    $event->cancel();
                    $player->sendMessage($defenceError);
                    return;
                }
            }
            if($owner !== null){
                $spawnerType = null;
                if($block->getName() === "Monster Spawner"){
                    // Type of the spawner item being placed, else a spawner
                    // already registered at these coords, else the default.
                    $spawnerType = FactionSpawnerService::parseSpawnerType($player->getInventory()->getItemInHand())
                        ?? $this->plugin->getFactionSpawners()->getSpawnerTypeAt((int)$x, (int)$y, (int)$z);
                }
                $placedValue += $this->valueFor($block, $spawnerType);
            }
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
        $owner = $this->ownerOf($key);
        $faction = $this->faction($player);
        if($owner !== null && ($faction["faction_id"] ?? null) !== $owner){
            $event->cancel();
            $player->sendMessage("§cThat chunk belongs to another faction.");
            return;
        }
        if($owner !== null && ($faction["faction_id"] ?? null) === $owner){
            // Breaking the last block of a reverse layer / sand wall frees
            // its slot; breaking part of one does not.
            $this->removeBaseDefenceOnBreak($player, (string)$owner, $block, $position);
        }
        if($owner !== null && !($this->state["eotw"]["frozen_top"]??false)){
            $spawnerType = null;
            if($block->getName() === "Monster Spawner"){
                $spawnerType = $this->plugin->getFactionSpawners()->getSpawnerTypeAt($position->getFloorX(), $position->getFloorY(), $position->getFloorZ());
            }
            $value = $this->valueFor($block, $spawnerType);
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
        foreach(array_keys($this->state["claims"]) as $key){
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
        // Audit fix (EOTW loot waves): every collapse phase drops a heroic
        // envoy loot wave so the shrinking map pays players to stay and fight.
        // Guarded — a campaign failure must not break the EOTW tick.
        try{
            $loot = $this->plugin->getFactionCampaign()->spawnHeroicEnvoyWave();
            if($loot > 0){
                $this->plugin->getServer()->broadcastMessage("§6§lEOTW LOOT WAVE §r§e".$loot." heroic envoy chests dropped in the safe zone.");
                $this->plugin->getHistory()->record("eotw_loot","server","","","Phase ".($stage+1)." loot wave: ".$loot." heroic envoy chests",4);
            }
        }catch(\Throwable){}
        if($stage+1===count($radii)){
            $this->plugin->getServer()->broadcastMessage("§4§lFINAL WAR §r§cThe outer claims are gone. The central Warzone is the last battleground.");
            $this->state["eotw"]["complete"]=true;
            $this->save();
            // Audit fix (EOTW final war): the two highest-scoring AI factions
            // are forced into a war for the centre, instead of the event
            // ending on a broadcast. Pure selection so tests can verify it.
            $pair = $this->pickFinalWarPair();
            if($pair !== null && $this->plugin->getAiFactionDirector()->forceWar($pair[0], $pair[1])){
                $names = $this->plugin->getFactionCampaign()->getFactions();
                $label = [];
                foreach($names as $faction){ if(in_array((string)$faction["id"], $pair, true)){ $label[] = (string)$faction["name"]; } }
                $this->plugin->getServer()->broadcastMessage("§4§lFINAL WAR §r§c" . implode(" §7vs §c", $label) . " §7— the top two AI factions fight for the centre.");
                $this->plugin->getHistory()->record("eotw_final_war","server","","","Final war: " . implode(" vs ", $label), 9);
            }
        }
    }

    /**
     * Pick the final-war pair: the two AI factions with the highest war
     * scores (ties broken by faction id for determinism). Returns [a, b]
     * or null when fewer than two AI factions exist.
     */
    public function pickFinalWarPair() : ?array{
        $factions = $this->plugin->getFactionCampaign()->getFactions();
        if(count($factions) < 2){ return null; }
        $scored = [];
        foreach($factions as $faction){
            $id = (string)$faction["id"];
            $state = $this->plugin->getAiFactionDirector()->getFactionState($id);
            $scored[] = [$id, (int)($state["war_score"] ?? 0)];
        }
        return self::pickTopTwo($scored);
    }

    /** Pure: top two [id, score] pairs by score (ties by id, deterministic). */
    public static function pickTopTwo(array $scored) : ?array{
        if(count($scored) < 2){ return null; }
        usort($scored, static fn(array $a, array $b) : int => $b[1] <=> $a[1] ?: strcmp($a[0], $b[0]));
        return [$scored[0][0], $scored[1][0]];
    }

    /** EOTW status for /network eotw status: stage, radius, timing, completion. */
    public function getEotwStatus() : array{
        $radii = [96, 64, 32, 0];
        $stage = (int)($this->state["eotw"]["stage"] ?? 0);
        return [
            "state" => (string)($this->plugin->getHistory()->getSeason()["state"] ?? "ACTIVE"),
            "stage" => $stage,
            "stages" => count($radii),
            "radius" => $stage < count($radii) ? $radii[$stage] : 0,
            "next_tick_in" => max(0, (int)($this->state["eotw"]["next_tick"] ?? 0) - time()),
            "complete" => (bool)($this->state["eotw"]["complete"] ?? false),
        ];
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

    /**
     * Wiki claim capacity: the faction's effective power for claim /
     * overclaim checks. The wiki model (sum of members' per-player power,
     * max 150 each, + the "Faction Power Boost" /f upgrade) is the
     * capacity source; the legacy faction pool stays as a floor so no
     * faction ever loses claim capacity it already had (a faction of
     * low-power members can have a wiki sum below its pool). Pure, so the
     * capacity rule is unit-testable; claimPower() gathers the inputs.
     */
    public static function effectiveClaimPower(int $poolPower, int $wikiPower, int $bonusPower) : int{
        return max($poolPower, $wikiPower) + $bonusPower;
    }

    /** Effective claim capacity for a faction (wiki member sum vs pool floor, + upgrade boost). */
    public function claimPower(string $factionId) : int{
        $pool = (int)($this->state["power"][$factionId] ?? 10);
        $memberUuids = array_values(array_filter(array_map(static fn(array $m) : string => (string)($m["uuid"] ?? ""), $this->plugin->getDatabase()->getFactionMembers($factionId))));
        $wiki = $this->plugin->getPlayerPower()->factionWikiPower($memberUuids);
        return self::effectiveClaimPower($pool, $wiki, $this->plugin->getFactionProgression()->bonusPower($factionId));
    }

    public function showPower(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $id = $faction["faction_id"];
        $power = (int)($this->state["power"][$id] ?? 10);
        $claims = $this->countClaims($id);
        $capacity = $this->claimPower($id);
        $player->sendMessage("§6FACTION POWER §7— §f".$faction["name"]);
        $player->sendMessage("§7Pool power: §a".$power." §8| §7Claim capacity: §a".$capacity." §8| §7Claims: §f".$claims." §8| §7Overclaim exposure: ".max(0, $claims-$capacity));
        // Wiki per-player power: the player's own power, and the wiki
        // faction power = sum of members' power. Claim/overclaim checks
        // use the effective capacity above (wiki sum vs pool floor).
        $personal = $this->plugin->getPlayerPower()->getPower($player->getUniqueId()->toString());
        $memberUuids = array_map(static fn(array $m) : string => (string)($m["uuid"] ?? ""), $this->plugin->getDatabase()->getFactionMembers($id));
        $wikiPower = $this->plugin->getPlayerPower()->factionWikiPower(array_values(array_filter($memberUuids)));
        $boost = $this->plugin->getFactionProgression()->bonusPower($id);
        $player->sendMessage("§7Your power: §a".$personal." §7/ 150 §8| §7Wiki faction power (members' sum + ".$boost." boost): §a".($wikiPower + $boost));
        $player->sendMessage("§8Wiki: power is per-player (max 150, +1/min even offline, -10 on death, min -20).");
    }

    /** Wiki /f top points: KOTH wins, skirmish wins, envoy/boss participation and placed wealth feed one points total. */
    public function addPoints(string $factionId,int $amount,string $reason="") : void{
        if($factionId===""||$amount===0){return;}
        $this->state["points"][$factionId]=max(0,(int)($this->state["points"][$factionId]??0)+$amount);
        $this->save();
    }

    public function getPoints(string $factionId) : int{
        return max(0,(int)($this->state["points"][$factionId]??0));
    }

    /** Raid breach: the raiding faction steals 10-25% of the victim's points, at most once per victim per 8 hours. */
    public function stealPoints(string $victimId,string $thiefId) : int{
        if($victimId===""||$thiefId===""||$victimId===$thiefId){return 0;}
        $now=time();
        if($now-(int)($this->state["last_breach"][$victimId]??0)<28800){return 0;}
        $victimPoints=$this->getPoints($victimId);
        if($victimPoints<100){return 0;}
        $stolen=(int)round($victimPoints*random_int(10,25)/100);
        $this->state["points"][$victimId]=max(0,$victimPoints-$stolen);
        $this->state["points"][$thiefId]=($this->state["points"][$thiefId]??0)+$stolen;
        $this->state["last_breach"][$victimId]=$now;
        $this->save();
        return $stolen;
    }

    /**
     * F Top payout mode from config factions.ftop.mode: "daily+weekly"
     * (default), "daily" or "weekly". Unknown values fall back to daily+weekly.
     */
    public function ftopMode() : string{
        $mode = strtolower(trim((string)$this->plugin->getConfig()->getNested("factions.ftop.mode", "daily+weekly")));
        return in_array($mode, ["daily", "weekly", "daily+weekly"], true) ? $mode : "daily+weekly";
    }

    /** Weekly rewards, config-overridable (factions.ftop.weekly_rewards, [1st, 2nd, 3rd]). */
    public function weeklyRewards() : array{
        $configured = $this->plugin->getConfig()->getNested("factions.ftop.weekly_rewards", self::WEEKLY_REWARDS);
        if(!is_array($configured) || count($configured) !== 3){ return self::WEEKLY_REWARDS; }
        $rewards = array_map(static fn($v) : int => max(0, (int)$v), array_values($configured));
        return $rewards;
    }

    /** Factions ranked by points, highest first (shared by daily/weekly payouts and /f top). */
    private function topRows() : array{
        $rows = [];
        $ids = array_unique(array_merge(array_keys($this->state["points"] ?? []), array_keys($this->state["wealth"])));
        foreach($ids as $id){
            $factionId = (string)$id;
            if($this->plugin->getDatabase()->getFactionById($factionId) === null && !str_starts_with($factionId, "ai:")){ continue; }
            $rows[] = ["id" => $factionId, "points" => $this->getPoints($factionId)];
        }
        usort($rows, static fn(array $a, array $b) : int => $b["points"] <=> $a["points"]);
        return $rows;
    }

    public function payTopRewards() : void{
        if(($this->state["eotw"]["frozen_top"] ?? false) || $this->plugin->getHistory()->getSeason()["state"] !== "ACTIVE"){
            return;
        }
        if($this->ftopMode() === "weekly"){ return; }
        $now = time();
        if($now - (int)($this->state["last_ftop_payout"] ?? 0) < self::DAILY_INTERVAL_SECONDS){
            return;
        }
        $rows = $this->topRows();
        if($rows === []){ return; }
        foreach(array_slice($rows, 0, 3) as $index => $row){
            $reward = self::DAILY_REWARDS[$index];
            if(!$this->plugin->getEconomy()->creditFactionBank($row["id"], $reward, "Daily Faction Top #" . ($index + 1))){
                $this->plugin->getLogger()->warning("Faction Top payout paused because a faction bank credit failed.");
                return;
            }
        }
        $this->state["last_ftop_payout"] = $now;
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§6§lFACTION TOP REWARDS §r§eDaily payouts have been deposited: §61st $10,000 §8| §e2nd $5,000 §8| §63rd $2,500§e.");
        $this->plugin->getHistory()->record("faction_top_payout", "system", "", "", "Daily Faction Top rewards distributed to the top three factions", 5);
    }

    /**
     * Wiki weekly F Top payout: positions #1-#3, once every 7 days.
     * Amounts are a PLUGIN DEFAULT (see WEEKLY_REWARDS) — the wiki says the
     * real weekly amounts are announced in the CosmicPE Discord.
     */
    public function payWeeklyTopRewards() : void{
        if(($this->state["eotw"]["frozen_top"] ?? false) || $this->plugin->getHistory()->getSeason()["state"] !== "ACTIVE"){
            return;
        }
        if($this->ftopMode() === "daily"){ return; }
        $now = time();
        if((int)($this->state["last_ftop_weekly_payout"] ?? 0) === 0){
            // First run: start the weekly clock, do not pay out immediately.
            $this->state["last_ftop_weekly_payout"] = $now;
            $this->save();
            return;
        }
        if($now - (int)($this->state["last_ftop_weekly_payout"] ?? 0) < self::WEEKLY_INTERVAL_SECONDS){
            return;
        }
        $rows = $this->topRows();
        if($rows === []){ return; }
        $rewards = $this->weeklyRewards();
        foreach(array_slice($rows, 0, 3) as $index => $row){
            $reward = $rewards[$index];
            if(!$this->plugin->getEconomy()->creditFactionBank($row["id"], $reward, "Weekly Faction Top #" . ($index + 1))){
                $this->plugin->getLogger()->warning("Weekly Faction Top payout paused because a faction bank credit failed.");
                return;
            }
        }
        $this->state["last_ftop_weekly_payout"] = $now;
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§6§lFACTION TOP REWARDS §r§eWeekly payouts have been deposited: §61st $" . number_format($rewards[0]) . " §8| §e2nd $" . number_format($rewards[1]) . " §8| §63rd $" . number_format($rewards[2]) . "§e.");
        $this->plugin->getHistory()->record("faction_top_weekly_payout", "system", "", "", "Weekly Faction Top rewards distributed to the top three factions", 5);
    }

    /**
     * Wiki end-of-map F Top bonus: a larger reward for #1-#3 at the end of
     * the map. The amounts are announced in the CosmicPE Discord and are NOT
     * published on the wiki, so this never pays automatically — it reports
     * the pending status so an operator can pay the Discord-announced
     * amounts by hand. Returns status info for /f top.
     */
    public function endOfMapBonusInfo() : array{
        return [
            "status" => "pending",
            "amounts" => null,
            "note" => "End-of-map bonus amounts are announced in the CosmicPE Discord, not on the wiki — no amount is known, so nothing is paid automatically.",
        ];
    }

    public function showTop(Player $player) : void{
        $rows = [];
        $ids=array_unique(array_merge(array_keys($this->state["points"]??[]),array_keys($this->state["wealth"])));
        foreach($ids as $id){
            $rows[] = ["id" => (string)$id, "points" => $this->getPoints((string)$id), "wealth" => (int)($this->state["wealth"][$id]??0), "claims" => $this->countClaims((string)$id)];
        }
        usort($rows, static fn(array $a, array $b) : int => $b["points"] <=> $a["points"]);
        $player->sendMessage("§6§lFACTION TOP §7— §fPoints (KOTH, skirmishes, raids, placed wealth)");
        foreach(array_slice($rows, 0, 10) as $i => $row){
            $faction = $this->plugin->getDatabase()->getFactionById($row["id"]);
            $name = is_array($faction) ? (string)$faction["name"] : (str_starts_with($row["id"],"ai:")?substr($row["id"],3):"Faction");
            $player->sendMessage("§e".($i+1).". §f".$name." §7— §6".$row["points"]." pts §7(".$row["wealth"]." wealth, ".$row["claims"]." claims)");
        }
        if($rows === []){ $player->sendMessage("§7No faction points have been recorded yet."); }
        // Wiki: #1-#3 get weekly rewards + a larger end-of-map reward.
        $weekly = $this->weeklyRewards();
        $nextWeekly = (int)($this->state["last_ftop_weekly_payout"] ?? 0) + self::WEEKLY_INTERVAL_SECONDS;
        $player->sendMessage("§7Daily: §f1st $" . number_format(self::DAILY_REWARDS[0]) . " §8| §72nd $" . number_format(self::DAILY_REWARDS[1]) . " §8| §73rd $" . number_format(self::DAILY_REWARDS[2]));
        $player->sendMessage("§7Weekly: §f1st $" . number_format($weekly[0]) . " §8| §72nd $" . number_format($weekly[1]) . " §8| §73rd $" . number_format($weekly[2]) . " §7(next: " . date("Y-m-d H:i", $nextWeekly) . ")");
        $player->sendMessage("§7End-of-map bonus: §famounts announced in the CosmicPE Discord §7— not paid automatically.");
    }
}
