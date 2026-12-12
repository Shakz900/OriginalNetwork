<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Bots\BotMatchService;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\projectile\Arrow;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\World;
use RuntimeException;

/**
 * Warzone-Edge Derp service — owns the 9 derps, their defenders, and the
 * PvP that happens around them. Spec: Shaakir, 2026-12-11 12:59 GMT +
 * clarifications (9 derps, non-owners can fight inside, derps are live
 * PvP hotspots, human-like AI, visibility + performance).
 *
 * OWNERSHIP: every aggressive + every raider faction gets one derp
 * (AiFactionPersonality archetypes, deterministic): NebulaKings,
 * NovaGuard, RiftWalkers, Frostborn, PhantomCore (aggressive) +
 * SolarOrder, DarkMatter, Obsidian, CrimsonOrbit (raider) = 9.
 * Opportunistic / defensive / trader factions get none.
 *
 * PERSISTENCE: derps.json records each derp (world, centre, facing,
 * ground Y, built flag, breached flag, defender state, skirmish state).
 * The structures are real world blocks (built by DerpBuilder); if the
 * area is reset, the marker check rebuilds them on demand.
 *
 * WIPED FACTION RULE (recorded explicitly — the spec asks for a rule,
 * CosmicPE has none for this): if a derp-owning faction's base is
 * breached (wiped / loses its claim), its derp is ABANDONED, not
 * removed: the structure stays as a neutral ruin, its defenders leave
 * (no faction to man it), and anyone — any faction's AI or players —
 * can use it as a trap. The pearl-block, water-catch and slit rules
 * still apply. If the faction re-establishes (new season), the derp is
 * rebuilt and restocked.
 *
 * VISIBILITY (LOD + budget, per the 2026-12-11 performance research):
 * - A derp is ACTIVE only while a real player is within 96 blocks.
 *   Active derps get real Human entities: 2 safe-room defenders + up
 *   to 4 skirmishers (2 owner lip fighters + 2 enemy fighters) so a
 *   player walking up sees PvP already in progress.
 * - Inactive derps keep fighting in cheap simulation: the skirmish
 *   state (participants, last event) advances once a minute with no
 *   entities, no physics, no packets. When a player arrives, the
 *   skirmish materialises from that state — no teleporting, no
 *   duplicated or vanished fighters.
 * - Global cap: 24 visible derp entities (normal), 12 (TPS degraded
 *   <18), 0 (TPS critical <15, simulation only). Priority: derps with
 *   a trapped player first, then nearest to a player; inside a derp,
 *   defenders (while someone is trapped) > exterior PvP > idle
 *   defenders. Far-away idle AI degrades first — never the PvP in
 *   front of the player.
 * - Defender/skirmisher thinking is staggered: one derp's fighters
 *   think per tick call (5-tick cadence), so 9 derps never think on
 *   the same tick. Shooting has a 40-tick cooldown per fighter.
 *
 * RESCUE WIRING: isNearDerp() is consulted by
 * FactionCampaignService::isNearDerp(), so Rescue TNT / Creeper Eggs
 * (the counter to a derp) work at warzone-edge derps too: a trapped
 * player's faction can blow the chamber wall to free them. The derp
 * itself is the trap; the rescue charges are the counter — neither
 * duplicates the other.
 */
final class DerpService{
    /** Campaign world name (FactionCampaignService loads "factions"). */
    public const WORLD_NAME = "factions";
    /** A player within this many blocks makes a derp active (skirmish visible). */
    public const SKIRMISH_RANGE = 96;
    /** Global visible derp-entity caps by TPS mode. */
    public const VISIBLE_CAPS = ["normal" => 24, "degraded" => 12, "critical" => 0];
    /** Seconds a TPS mode must persist before the guard changes mode. */
    public const MODE_HOLD_SECONDS = 10;

    /** @var array{version: int, derps: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "derps" => []];
    /** @var array<string, array<int, Human>> faction id => live defender entities */
    private array $defenders = [];
    /** @var array<string, array<int, Human>> faction id => live skirmisher entities */
    private array $skirmishers = [];
    /** @var array<string, int> player uuid => tick they entered a chamber (ambush dedup) */
    private array $trappedSince = [];
    private bool $ensured = false;
    private string $mode = "normal";
    private int $modeSince = 0;
    private int $thinkIndex = 0;
    private int $lastSave = 0;
    /** @var array<string, int> faction id => last shot tick (per defender/skirmisher entity id) */
    private array $lastShot = [];

    public function __construct(private Main $plugin, private ?string $path = null){
        $this->path ??= $plugin->getDataFolder() . "derps.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["derps"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist derp data."); }
    }

    /** Derp-owning faction ids: every aggressive + every raider faction. */
    public static function derpFactionIds(array $factions): array{
        $ids = [];
        foreach($factions as $faction){
            $id = (string)($faction["id"] ?? "");
            if($id === ""){ continue; }
            $archetype = AiFactionPersonality::archetype($id);
            if($archetype === "aggressive" || $archetype === "raider"){ $ids[] = $id; }
        }
        return $ids;
    }

    /** @return array<string, array<string, mixed>> */
    public function derps(): array{ return $this->state["derps"]; }

    public function derpForFaction(string $factionId): ?array{
        return $this->state["derps"][$factionId] ?? null;
    }

    /** Current TPS-guard mode (for /derp status + tests). */
    public function visibilityMode(): string{ return $this->mode; }

    /** How many visible derp entities are live right now. */
    public function visibleEntityCount(): int{
        $count = 0;
        foreach($this->defenders as $list){ $count += count($list); }
        foreach($this->skirmishers as $list){ $count += count($list); }
        return $count;
    }

    /** Visible defenders currently manning one derp's safe-room (0 when the room is simulated-only). */
    public function defendersVisible(string $factionId): int{
        $count = 0;
        foreach($this->defenders[$factionId] ?? [] as $npc){
            if(!$npc->isClosed() && $npc->isAlive()){ ++$count; }
        }
        return $count;
    }

    /** Facing toward the Warzone centre (mirrors FactionCampaignService::getBaseFacing). */
    public static function facingForBase(World $world, int $baseX, int $baseZ): array{
        $spawn = $world->getSpawnLocation();
        $dx = $spawn->x - $baseX;
        $dz = $spawn->z - $baseZ;
        if(abs($dx) >= abs($dz)){ return [$dx >= 0 ? 1 : -1, 0]; }
        return [0, $dz >= 0 ? 1 : -1];
    }

    /**
     * Build all 9 derps once the campaign map is ready. Safe to call
     * every tick: no-ops after the first successful build, and rebuilds
     * any derp whose roof marker is missing (area reset).
     */
    public function ensureDerps(): void{
        $campaign = $this->plugin->getFactionCampaign();
        if(!$campaign->isReady()){ return; }
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName(self::WORLD_NAME);
        if($world === null){ return; }
        $groundY = $campaign->getFloorY();
        $factions = $campaign->getFactions();
        $changed = false;
        foreach($factions as $index => $faction){
            $id = (string)($faction["id"] ?? "");
            if(!in_array($id, self::derpFactionIds($factions), true)){ continue; }
            [$fx, $fz] = self::facingForBase($world, (int)$faction["base_x"], (int)$faction["base_z"]);
            [$cx, $cz] = DerpRules::derpCentre((int)$faction["base_x"], (int)$faction["base_z"], $fx, $fz);
            $existing = $this->state["derps"][$id] ?? null;
            // Marker check: the roof corner must be obsidian, or the area was reset.
            $markerOk = $world->getBlockAt($cx - 5, DerpRules::roofY($groundY), $cz - 5)->getTypeId() === \pocketmine\block\VanillaBlocks::OBSIDIAN()->getTypeId();
            if($existing !== null && ($existing["built"] ?? false) && $markerOk && (int)($existing["ground_y"] ?? -1) === $groundY){ continue; }
            DerpBuilder::apply($world, DerpBuilder::plan($cx, $cz, $fx, $fz, $groundY, (int)$index));
            $this->state["derps"][$id] = array_replace($existing ?? [], [
                "faction_id" => $id,
                "faction_name" => (string)($faction["name"] ?? $id),
                "faction_index" => (int)$index,
                "world" => self::WORLD_NAME,
                "cx" => $cx, "cz" => $cz, "fx" => $fx, "fz" => $fz,
                "ground_y" => $groundY,
                "built" => true,
                "breached" => (bool)($faction["base_breached"] ?? false),
                "defenders" => $this->pickDefenderNames($faction),
                "skirmish" => ["enemy_faction" => "", "started_at" => 0, "last_event" => ""],
            ]);
            $changed = true;
            $this->plugin->getLogger()->info("Warzone derp built for " . ($faction["name"] ?? $id) . " at (" . $cx . ", " . $cz . ").");
        }
        if($changed){ $this->save(); }
        $this->ensured = true;
    }

    /** Defender names: the faction's defender-role members, else the first two members. */
    private function pickDefenderNames(array $faction): array{
        $names = [];
        foreach((array)($faction["members"] ?? []) as $member){
            if((string)($member["role"] ?? "") === "defender"){ $names[] = (string)$member["name"]; }
        }
        if(count($names) < DerpRules::DEFENDERS_PER_DERP){
            foreach((array)($faction["members"] ?? []) as $member){
                $name = (string)$member["name"];
                if(!in_array($name, $names, true)){ $names[] = $name; }
                if(count($names) >= DerpRules::DEFENDERS_PER_DERP){ break; }
            }
        }
        return array_slice($names, 0, DerpRules::DEFENDERS_PER_DERP);
    }

    /** Derp whose structure contains this position, or null. */
    public function derpAtPosition(string $worldName, int $x, int $y, int $z): ?array{
        foreach($this->state["derps"] as $derp){
            if(($derp["world"] ?? "") !== $worldName){ continue; }
            if(DerpRules::isInDerp($x, $y, $z, $derp)){ return $derp; }
        }
        return null;
    }

    /** True when a player is near a derp structure (rescue charges work here). */
    public function isNearDerp(Player $player): bool{
        $world = $player->getWorld();
        if($world->getFolderName() !== self::WORLD_NAME){ return false; }
        $pos = $player->getPosition();
        foreach($this->state["derps"] as $derp){
            if(DerpRules::distanceToDerp($pos->x, $pos->z, $derp) <= 12.0 && abs($pos->y - (float)$derp["ground_y"]) <= 24.0){ return true; }
        }
        return false;
    }

    /** Main tick (every 5 ticks): TPS guard, breach poll, LOD, landing/ambush, skirmish. */
    public function tick(): void{
        $this->updateTpsMode();
        $this->ensureDerps();
        if($this->state["derps"] === []){ return; }
        $this->pollBreaches();
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName(self::WORLD_NAME);
        if($world === null){ return; }
        $players = [];
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getWorld() === $world){ $players[] = $player; }
        }
        $this->detectLandings($players);
        $this->updateVisibility($world, $players);
        $this->thinkStaggered($world, $players);
        // Simulated skirmish narrative changes about once a minute; persist
        // it every 5 minutes (never per tick — no JSON writes on the hot path).
        if(time() - $this->lastSave >= 300){
            $this->save();
            $this->lastSave = time();
        }
    }

    /** Current server TPS (20.0 when the server API does not report it). */
    private function tps() : float{
        $server = $this->plugin->getServer();
        return method_exists($server, "getTicksPerSecond") ? (float)$server->getTicksPerSecond() : 20.0;
    }

    /** TPS guard with hysteresis: a worse mode must persist 10s before it applies. */
    private function updateTpsMode(): void{
        $tps = $this->tps();
        $wanted = DerpRules::visibilityMode($tps);
        $now = time();
        if($wanted === $this->mode){ $this->modeSince = $this->modeSince === 0 ? $now : $this->modeSince; return; }
        $order = ["normal" => 0, "degraded" => 1, "critical" => 2];
        // Downgrades wait out the hold; upgrades apply immediately (recovery is safe).
        if($order[$wanted] > $order[$this->mode]){
            if($now - $this->modeSince >= self::MODE_HOLD_SECONDS){
                $this->mode = $wanted;
                $this->modeSince = $now;
            }
        }else{
            $this->mode = $wanted;
            $this->modeSince = $now;
        }
    }

    /** A breached (wiped) faction's derp is abandoned: defenders leave, structure stays neutral. */
    private function pollBreaches(): void{
        $changed = false;
        foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
            $id = (string)($faction["id"] ?? "");
            if(!isset($this->state["derps"][$id])){ continue; }
            $breached = (bool)($faction["base_breached"] ?? false);
            if($breached && !($this->state["derps"][$id]["breached"] ?? false)){
                $this->state["derps"][$id]["breached"] = true;
                $this->despawnDefenders($id);
                $this->despawnSkirmishers($id);
                $this->plugin->getLogger()->info("Derp of " . ($faction["name"] ?? $id) . " abandoned (faction base breached) — structure stays as a neutral ruin.");
                $changed = true;
            }
        }
        if($changed){ $this->save(); }
    }

    /** Landing detection: a player newly inside a kill chamber triggers the ambush. */
    private function detectLandings(array $players): void{
        $nowIn = [];
        foreach($players as $player){
            $pos = $player->getPosition();
            $derp = $this->derpAtPosition(self::WORLD_NAME, (int)floor($pos->x), (int)floor($pos->y), (int)floor($pos->z));
            if($derp === null || !DerpRules::isInChamber((int)floor($pos->x), (int)floor($pos->y), (int)floor($pos->z), $derp)){ continue; }
            $uuid = $player->getUniqueId()->toString();
            $nowIn[$uuid] = (string)$derp["faction_id"];
            if(!isset($this->trappedSince[$uuid])){
                $this->trappedSince[$uuid] = time();
                $this->onPlayerTrapped($player, $derp);
            }
        }
        // Players who left the chamber are no longer trapped.
        foreach(array_keys($this->trappedSince) as $uuid){
            if(!isset($nowIn[$uuid])){ unset($this->trappedSince[$uuid]); }
        }
    }

    private function onPlayerTrapped(Player $player, array $derp): void{
        $factionId = (string)$derp["faction_id"];
        if((bool)($derp["breached"] ?? false)){ return; }
        $factionName = (string)$derp["faction_name"];
        // The faction notices and remembers: grudge against the intruder's faction.
        $opponentKey = $this->opponentKey($player);
        $this->plugin->getAiFactionDirector()->addGrudge($factionId, $opponentKey, 3);
        $this->plugin->getHistory()->record("derp_trap", $factionId, $opponentKey, $factionId,
            $player->getName() . " fell into the " . $factionName . " derp kill chamber", 6);
        foreach($this->plugin->getServer()->getOnlinePlayers() as $nearby){
            if($nearby->getWorld()->getFolderName() !== self::WORLD_NAME){ continue; }
            if($nearby->getPosition()->distance($player->getPosition()) > 64.0){ continue; }
            $nearby->sendMessage("§c⚠ §f" . $player->getName() . " §7fell into the §f" . $factionName . " §7derp! Defenders are moving to the slit.");
        }
    }

    private function opponentKey(Player $player): string{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if(is_array($faction) && isset($faction["faction_id"])){ return (string)$faction["faction_id"]; }
        return "player:" . $player->getName();
    }

    /**
     * LOD: spawn/despawn visible defenders + skirmishers by player
     * proximity and the TPS budget. Derps with a trapped player come
     * first, then nearest to a player; idle defenders despawn first.
     */
    private function updateVisibility(World $world, array $players): void{
        $cap = self::VISIBLE_CAPS[$this->mode] ?? self::VISIBLE_CAPS["normal"];
        // Rank derps: trapped first, then nearest player distance.
        $ranked = [];
        foreach($this->state["derps"] as $id => $derp){
            if((bool)($derp["breached"] ?? false)){ continue; }
            $nearest = INF;
            foreach($players as $player){
                $d = DerpRules::distanceToDerp($player->getPosition()->x, $player->getPosition()->z, $derp);
                if($d < $nearest){ $nearest = $d; }
            }
            $trapped = false;
            foreach($this->trappedSince as $uuid => $fid){ if($fid === $id){ $trapped = true; break; } }
            $ranked[] = ["id" => $id, "derp" => $derp, "nearest" => $nearest, "trapped" => $trapped];
        }
        usort($ranked, static function(array $a, array $b): int{
            if($a["trapped"] !== $b["trapped"]){ return $a["trapped"] ? -1 : 1; }
            return $a["nearest"] <=> $b["nearest"];
        });
        $budget = $cap;
        foreach($ranked as $entry){
            $id = (string)$entry["id"];
            $derp = $entry["derp"];
            $active = $entry["nearest"] <= self::SKIRMISH_RANGE;
            if(!$active){
                $this->despawnDefenders($id);
                $this->despawnSkirmishers($id);
                $this->simulateSkirmish($id, $derp);
                continue;
            }
            // VisibleAiDirector (chunk 2) is the tier authority: derp PvP
            // in front of a player is never degraded, but a derp whose
            // fighters are far from every player or over the full-entity
            // budget drops to simulation instead of spawning real entities.
            $tier = \Network\Core\Bots\VisibleAiDirector::tierFor([
                "distance" => $entry["nearest"] === INF ? null : (float)$entry["nearest"],
                "tps" => $this->tps(),
                "inFight" => (bool)$entry["trapped"],
                "inVisibleDerp" => true,
                "fullEntitiesNow" => $cap - $budget,
            ]);
            if($tier !== \Network\Core\Bots\VisibleAiDirector::TIER_FULL){
                $this->despawnDefenders($id);
                $this->despawnSkirmishers($id);
                $this->simulateSkirmish($id, $derp);
                continue;
            }
            // Defenders first (2 base, more with the sentry-garrison base
            // upgrade), then skirmishers (up to 4) while budget lasts.
            $wantDefenders = min($this->plugin->getAiPhysical()?->derpDefendersWanted($id) ?? DerpRules::DEFENDERS_PER_DERP, $budget);
            $this->ensureDefenders($world, $id, $derp, $wantDefenders);
            $budget -= $wantDefenders;
            $wantSkirmishers = min(4, $budget);
            $this->ensureSkirmishers($world, $id, $derp, $wantSkirmishers);
            $budget -= $wantSkirmishers;
            if($budget <= 0){ break; }
        }
        // Any derp not ranked (breached) has no entities — already handled by pollBreaches.
    }

    /** Cheap simulation for inactive derps: the skirmish continues as data, not entities. */
    private function simulateSkirmish(string $factionId, array $derp): void{
        $now = time();
        $skirmish = $this->state["derps"][$factionId]["skirmish"] ?? ["enemy_faction" => "", "started_at" => 0, "last_event" => ""];
        if((int)($skirmish["started_at"] ?? 0) === 0){
            $skirmish["enemy_faction"] = $this->pickSkirmishEnemy($factionId);
            $skirmish["started_at"] = $now;
            $skirmish["last_event"] = "Skirmish flared up outside the " . ($derp["faction_name"] ?? $factionId) . " derp.";
        }elseif($now - (int)($skirmish["last_event_at"] ?? 0) >= 60){
            // One simulated round per minute: no entities, no packets, just state.
            $skirmish["last_event_at"] = $now;
            $skirmish["last_event"] = (mt_rand(0, 1) === 0)
                ? ($derp["faction_name"] ?? $factionId) . " fighters held the lip."
                : "Rival fighters pushed up to the " . ($derp["faction_name"] ?? $factionId) . " derp wall.";
        }
        $this->state["derps"][$factionId]["skirmish"] = $skirmish;
    }

    /** Skirmish enemy: the owner's scout target, else the nearest other derp faction. */
    private function pickSkirmishEnemy(string $factionId): string{
        $director = $this->plugin->getAiFactionDirector();
        $state = method_exists($director, "getFactionState") ? $director->getFactionState($factionId) : [];
        $target = (string)($state["scout_target"] ?? "");
        if($target !== "" && $target !== $factionId){ return $target; }
        $factions = $this->plugin->getFactionCampaign()->getFactions();
        $mine = null;
        foreach($factions as $f){ if((string)$f["id"] === $factionId){ $mine = $f; break; } }
        if($mine === null){ return ""; }
        $best = ""; $bestDist = INF;
        foreach($factions as $f){
            $id = (string)$f["id"];
            if($id === $factionId){ continue; }
            $d = hypot((int)$f["base_x"] - (int)$mine["base_x"], (int)$f["base_z"] - (int)$mine["base_z"]);
            if($d < $bestDist){ $bestDist = $d; $best = $id; }
        }
        return $best;
    }

    private function ensureDefenders(World $world, string $factionId, array $derp, int $want): void{
        $live = $this->defenders[$factionId] ?? [];
        // Prune dead/closed entities.
        foreach($live as $i => $npc){
            if($npc->isClosed() || !$npc->isAlive()){ unset($live[$i]); }
        }
        $this->defenders[$factionId] = array_values($live);
        $names = (array)($derp["defenders"] ?? []);
        for($i = count($this->defenders[$factionId]); $i < $want; ++$i){
            $name = (string)($names[$i] ?? ("Defender " . ($i + 1)));
            [$rx, $rz] = $this->safeRoomSpot($derp, $i);
            $npc = new \Network\Core\Bots\BotHuman(new Location($rx, (float)DerpRules::waterY((int)$derp["ground_y"]) + 1, $rz, $world, 0.0, 0.0), BotMatchService::createRoleSkin(BotMatchService::ROLE_CAPTAIN));
            $npc->setNameTag("§c" . $name . " §7— " . $derp["faction_name"] . " Defender");
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItemInHand(\pocketmine\item\VanillaItems::BOW());
            $npc->spawnToAll();
            $this->defenders[$factionId][] = $npc;
        }
        // Too many live (budget shrank): despawn the extras.
        while(count($this->defenders[$factionId]) > $want){
            $npc = array_pop($this->defenders[$factionId]);
            if($npc !== null && !$npc->isClosed()){ $npc->close(); }
        }
    }

    private function despawnDefenders(string $factionId): void{
        foreach($this->defenders[$factionId] ?? [] as $npc){
            if(!$npc->isClosed()){ $npc->close(); }
        }
        unset($this->defenders[$factionId]);
    }

    /** Defender standing spots inside the safe-room (near the slit). */
    private function safeRoomSpot(array $derp, int $index): array{
        [$minX, $maxX, $minY, $maxY, $minZ, $maxZ] = DerpRules::safeRoomBounds((int)$derp["cx"], (int)$derp["cz"], (int)$derp["fx"], (int)$derp["fz"], (int)$derp["ground_y"]);
        $cx = ($minX + $maxX) / 2.0;
        $cz = ($minZ + $maxZ) / 2.0;
        // Two defenders stand side by side along the room's wide axis.
        $px = -(int)$derp["fz"]; $pz = (int)$derp["fx"];
        $offset = $index === 0 ? -1.0 : 1.0;
        return [$cx + $px * $offset + 0.5, $cz + $pz * $offset + 0.5];
    }

    private function ensureSkirmishers(World $world, string $factionId, array $derp, int $want): void{
        $live = $this->skirmishers[$factionId] ?? [];
        foreach($live as $i => $npc){
            if($npc->isClosed() || !$npc->isAlive()){ unset($live[$i]); }
        }
        $this->skirmishers[$factionId] = array_values($live);
        $enemyFaction = (string)($this->state["derps"][$factionId]["skirmish"]["enemy_faction"] ?? "");
        if($enemyFaction === ""){ $enemyFaction = $this->pickSkirmishEnemy($factionId); }
        for($i = count($this->skirmishers[$factionId]); $i < $want; ++$i){
            $isOwner = $i < 2;
            $ownerName = (string)($derp["faction_name"] ?? $factionId);
            $enemyName = $this->factionName($enemyFaction);
            $name = $isOwner ? ($ownerName . " Fighter " . ($i + 1)) : ($enemyName . " Raider " . ($i - 1));
            [$sx, $sy, $sz] = $this->skirmisherSpot($derp, $isOwner, $i);
            $npc = new \Network\Core\Bots\BotHuman(new Location($sx, $sy, $sz, $world, 0.0, 0.0), BotMatchService::createRoleSkin($isOwner ? BotMatchService::ROLE_CAPTAIN : BotMatchService::ROLE_SCOUT));
            $npc->setNameTag(($isOwner ? "§a" : "§c") . $name . " §7— " . ($isOwner ? $ownerName : $enemyName));
            $npc->setNameTagVisible(true);
            $npc->setNameTagAlwaysVisible(true);
            $npc->getInventory()->setItemInHand(\pocketmine\item\VanillaItems::BOW());
            $npc->spawnToAll();
            $this->skirmishers[$factionId][] = $npc;
        }
        while(count($this->skirmishers[$factionId]) > $want){
            $npc = array_pop($this->skirmishers[$factionId]);
            if($npc !== null && !$npc->isClosed()){ $npc->close(); }
        }
    }

    private function despawnSkirmishers(string $factionId): void{
        foreach($this->skirmishers[$factionId] ?? [] as $npc){
            if(!$npc->isClosed()){ $npc->close(); }
        }
        unset($this->skirmishers[$factionId]);
    }

    /** Skirmisher spots: owners on the roof lip, enemies outside on the Warzone side. */
    private function skirmisherSpot(array $derp, bool $isOwner, int $index): array{
        $cx = (float)$derp["cx"]; $cz = (float)$derp["cz"];
        $groundY = (int)$derp["ground_y"];
        $fx = (int)$derp["fx"]; $fz = (int)$derp["fz"];
        if($isOwner){
            $roofY = DerpRules::roofY($groundY);
            $side = $index === 0 ? -2.0 : 2.0;
            $px = -$fz; $pz = $fx;
            return [$cx + $fx * 4.0 + $px * $side + 0.5, (float)$roofY + 1, $cz + $fz * 4.0 + $pz * $side + 0.5];
        }
        $dist = 12.0 + ($index - 2) * 3.0;
        $px = -$fz; $pz = $fx;
        $side = ($index % 2 === 0) ? -3.0 : 3.0;
        return [$cx + $fx * $dist + $px * $side + 0.5, (float)$groundY + 1, $cz + $fz * $dist + $pz * $side + 0.5];
    }

    private function factionName(string $factionId): string{
        foreach($this->plugin->getFactionCampaign()->getFactions() as $f){
            if((string)$f["id"] === $factionId){ return (string)$f["name"]; }
        }
        return $factionId;
    }

    /**
     * Staggered thinking: one derp's fighters think per tick call, so
     * all 9 derps never think on the same tick (performance: the PvP hot
     * path for real players is never starved by AI thinking).
     */
    private function thinkStaggered(World $world, array $players): void{
        $ids = array_keys($this->defenders) + array_keys($this->skirmishers);
        $ids = array_values(array_unique($ids));
        if($ids === []){ return; }
        $id = $ids[$this->thinkIndex % count($ids)];
        $this->thinkIndex++;
        $derp = $this->state["derps"][$id] ?? null;
        if($derp === null){ return; }
        $this->thinkDefenders($world, $id, $derp, $players);
        $this->thinkSkirmishers($world, $id, $derp, $players);
    }

    /** Defenders: move to the slit and shoot the trapped target through it. */
    private function thinkDefenders(World $world, string $factionId, array $derp, array $players): void{
        $trapped = [];
        foreach($players as $player){
            $pos = $player->getPosition();
            if(DerpRules::isInChamber((int)floor($pos->x), (int)floor($pos->y), (int)floor($pos->z), $derp)){
                $trapped[$player->getUniqueId()->toString()] = [
                    "health_ratio" => max(0.0, $player->getHealth() / max(1.0, $player->getMaxHealth())),
                    "distance" => DerpRules::distanceToDerp($pos->x, $pos->z, $derp),
                    "player" => $player,
                ];
            }
        }
        $targetKey = DerpTactics::slitTarget($trapped);
        $target = $targetKey !== null ? $trapped[$targetKey]["player"] : null;
        foreach($this->defenders[$factionId] ?? [] as $npc){
            if($npc->isClosed() || !$npc->isAlive()){ continue; }
            if($target !== null && DerpTactics::shouldAmbush(count($trapped), 1)){
                // Move to the slit (room side) and shoot through it.
                [$sx, $sz] = $this->slitStandSpot($derp);
                $this->steer($npc, $sx, $sz, 0.22);
                $this->shootAt($npc, $target, 20);
            }else{
                // Idle: stand at the room spot, face the slit.
                [$rx, $rz] = $this->safeRoomSpot($derp, 0);
                $this->steer($npc, $rx, $rz, 0.15);
            }
        }
    }

    /** Room-side end of the slit (where defenders stand to shoot through it). */
    private function slitStandSpot(array $derp): array{
        $cx = (float)$derp["cx"]; $cz = (float)$derp["cz"];
        $fx = (int)$derp["fx"]; $fz = (int)$derp["fz"];
        return [$cx - $fx * 7.0 + 0.5, $cz - $fz * 7.0 + 0.5];
    }

    /** Skirmishers: owners hold the lip, enemies press in; both shoot their nearest foe. */
    private function thinkSkirmishers(World $world, string $factionId, array $derp, array $players): void{
        $fighters = $this->skirmishers[$factionId] ?? [];
        if($fighters === []){ return; }
        // Foes: the other side's skirmishers + any real player near the derp.
        $foes = [];
        foreach($fighters as $npc){ $foes[] = $npc; }
        foreach($players as $player){
            if(DerpRules::distanceToDerp($player->getPosition()->x, $player->getPosition()->z, $derp) <= 28.0){ $foes[] = $player; }
        }
        foreach($fighters as $i => $npc){
            if($npc->isClosed() || !$npc->isAlive()){ continue; }
            $isOwner = $i < 2;
            // Hold the assigned spot (lip for owners, press-in line for enemies).
            [$hx, $hy, $hz] = $this->skirmisherSpot($derp, $isOwner, $i);
            $this->steer($npc, $hx, $hz, 0.18);
            // Shoot the nearest foe that is not on our own side.
            // Real players are valid targets for BOTH sides (open PvP);
            // same-side NPC skirmishers never are.
            $best = null; $bestDist = INF;
            foreach($foes as $foe){
                if($foe === $npc){ continue; }
                if($foe instanceof Human && !$foe instanceof Player){
                    $isOwnerFoe = in_array($foe, array_slice($fighters, 0, 2), true);
                    if($isOwnerFoe === $isOwner){ continue; }
                }
                $d = $npc->getPosition()->distanceSquared($foe->getPosition());
                if($d < $bestDist){ $bestDist = $d; $best = $foe; }
            }
            if($best !== null && $bestDist <= 28.0 * 28.0){
                $this->shootAt($npc, $best, 40);
            }
        }
    }

    /** Cheap steering: walk toward (x, z) at $speed, face the target. */
    private function steer(Human $npc, float $x, float $z, float $speed): void{
        $pos = $npc->getPosition();
        $dx = $x - $pos->x; $dz = $z - $pos->z;
        $d = hypot($dx, $dz);
        if($d > 0.6){
            $npc->setMotion(new Vector3(($dx / $d) * $speed, $npc->getMotion()->y, ($dz / $d) * $speed));
            $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
        }else{
            $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
        }
    }

    /** Shoot one arrow at a target (same pattern as FactionCampaignService::shootAtHuman). */
    private function shootAt(Human $npc, object $target, int $cooldownTicks): void{
        $id = $npc->getId();
        $now = $this->plugin->getServer()->getTick();
        if($now - (int)($this->lastShot[$id] ?? 0) < $cooldownTicks){ return; }
        $this->lastShot[$id] = $now;
        if($npc->isClosed() || !$npc->isAlive()){ return; }
        $a = $npc->getEyePos();
        $b = $target->getEyePos();
        $dx = $b->x - $a->x; $dy = $b->y - $a->y; $dz = $b->z - $a->z;
        $length = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
        if($length < 0.001){ return; }
        $arrow = new Arrow(new Location($a->x, $a->y, $a->z, $npc->getWorld(), 0.0, 0.0), $npc, false);
        $arrow->setBaseDamage(1.5 * $this->plugin->getAdminControls()->damageMultiplier());
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setMotion(new Vector3($dx / $length * 2.4, $dy / $length * 2.4 + 0.08, $dz / $length * 2.4));
        $arrow->spawnToAll();
    }

    /** Status for /derp: per-derp state, TPS mode, visible count, budget. */
    public function status(): array{
        $out = ["mode" => $this->mode, "visible" => $this->visibleEntityCount(), "cap" => self::VISIBLE_CAPS[$this->mode] ?? 24, "derps" => []];
        foreach($this->state["derps"] as $id => $derp){
            $out["derps"][$id] = [
                "name" => (string)($derp["faction_name"] ?? $id),
                "cx" => (int)($derp["cx"] ?? 0), "cz" => (int)($derp["cz"] ?? 0),
                "ground_y" => (int)($derp["ground_y"] ?? 0),
                "breached" => (bool)($derp["breached"] ?? false),
                "defenders_visible" => count($this->defenders[$id] ?? []),
                "skirmishers_visible" => count($this->skirmishers[$id] ?? []),
                "skirmish_enemy" => (string)($derp["skirmish"]["enemy_faction"] ?? ""),
                "skirmish_last" => (string)($derp["skirmish"]["last_event"] ?? ""),
            ];
        }
        return $out;
    }

    /** Admin rebuild: rebuild one derp (or all when $factionId is null). */
    public function rebuild(?string $factionId = null): int{
        $campaign = $this->plugin->getFactionCampaign();
        if(!$campaign->isReady()){ return 0; }
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName(self::WORLD_NAME);
        if($world === null){ return 0; }
        $groundY = $campaign->getFloorY();
        $rebuilt = 0;
        foreach($campaign->getFactions() as $index => $faction){
            $id = (string)($faction["id"] ?? "");
            if($factionId !== null && $id !== $factionId){ continue; }
            if(!isset($this->state["derps"][$id])){ continue; }
            [$fx, $fz] = self::facingForBase($world, (int)$faction["base_x"], (int)$faction["base_z"]);
            [$cx, $cz] = DerpRules::derpCentre((int)$faction["base_x"], (int)$faction["base_z"], $fx, $fz);
            DerpBuilder::apply($world, DerpBuilder::plan($cx, $cz, $fx, $fz, $groundY, (int)$index));
            $this->state["derps"][$id]["built"] = true;
            $this->state["derps"][$id]["ground_y"] = $groundY;
            ++$rebuilt;
        }
        if($rebuilt > 0){ $this->save(); }
        return $rebuilt;
    }
    /** Close every live derp entity (shutdown): no leaked entities on world unload. */
    public function despawnAll() : void{
        foreach([$this->defenders, $this->skirmishers] as $group){
            foreach($group as $npcs){ foreach($npcs as $npc){ if(!$npc->isClosed()){ $npc->close(); } } }
        }
        $this->defenders = []; $this->skirmishers = [];
    }
}
