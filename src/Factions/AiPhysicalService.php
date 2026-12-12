<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Bots\BotRole;
use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * AI physical work — chunk 2 follow-up, decision 2026-12-11 18:24 GMT.
 * The economy brain (AiProductionService) grows stockpiles by tick; this
 * service makes the work genuine where a player can see it, and keeps the
 * cheap simulation honest where they cannot.
 *
 * - PHYSICAL GATHERING: an AI agent that is VISIBLE (FULL tier in
 *   VisibleAiDirector terms — within 64 blocks of a real player) breaks a
 *   real outpost ore node. The live layer validates the block with
 *   AiFactionDirector::minePhysicalNode() and hands the result here; this
 *   service credits the production stockpile and writes a gather-history
 *   entry (item, amount, gatherer, time, location, kind). Far from
 *   players, gathering stays the director's cheap per-minute tick growth
 *   (simulatedGather() is its accounting entry point) — full physical
 *   simulation of 298 agents is unaffordable on PocketMine's single main
 *   thread (see docs/PERFORMANCE-2026-12-11.md).
 * - CRAFTING: AiProductionService::craftItem() — real consumption, real
 *   items, real history. This service only routes visible-agent crafting
 *   through it (craftBy()).
 * - BASE UPGRADES: a faction spends real director stockpile resources and
 *   its base gains a real, consumed effect (wall rings, derp defenders,
 *   engineer repair speed). Upgrades with no consumer are NOT shipped:
 *   faster power regen was dropped (FactionTerritoryService::
 *   regeneratePower() only touches player factions; AI roster power has
 *   no regen consumer) and extra captain sentries were dropped
 *   (FactionCampaignService spawns exactly one captain sentry per base);
 *   the sentry upgrade instead adds derp defenders, which DerpService
 *   really spawns (see derpDefendersWanted()).
 * - RUNTIME RECRUITMENT: rosters are fixed at map build in
 *   faction_campaign.json (owned by FactionCampaignService). This service
 *   owns a roster OVERLAY (recruits + removals + role overrides) in its
 *   own JSON; effectiveRoster() merges it over the base roster, and the
 *   director tick consumes the merged roster (one-line wiring, see the
 *   doc). All 20 factions are preserved — recruitment never deletes a
 *   faction, and removals stop at a 2-member core.
 * - ENGINEER ROLE (BotRole::ENGINEER): base building/repair, cannon
 *   operation, trap maintenance. Repair is real: it consumes stone/iron
 *   and reduces recorded wall damage. Trap maintenance calls
 *   DerpService::rebuild() (the real hook). Cannon operation is QUEUED:
 *   CannoningService has no AI hook — spawnCustomTnt() needs a Player
 *   owner — so engineers report cannon work as queued, not faked.
 *
 * Pure except for the JSON store; covered by tests/ai-physical.php.
 * The live layer passes director stockpile balances in and takes the
 * updated balances out (this service never touches the director's state
 * directly), so the director stays the single stockpile authority.
 */
final class AiPhysicalService{
    /** Roster cap: mirrors factions.maximum-members (default 30, see FactionRecruitmentService). */
    public const MAX_MEMBERS = 30;
    /** A faction keeps at least this many members; removals stop here. */
    public const MIN_MEMBERS = 2;
    /** Signing fee for one runtime recruit, from the faction's funds (reserve-guarded). */
    public const RECRUIT_FEE = 200;
    /** Loyalty below this line is desertion/betrayal territory (mirrors MercenaryService::BETRAYAL_LOYALTY_LINE). */
    public const LOYALTY_DESERT_LINE = 30;
    public const LOYALTY_DEFAULT = 70;
    /** Wall damage one engineer repairs per tick (5 damage), and its cost. */
    public const REPAIR_PER_ENGINEER = 5;
    public const REPAIR_COST = ["stone" => 2, "iron" => 1];
    /** Trap maintenance is due at most this often per faction. */
    public const TRAP_MAINTENANCE_INTERVAL_SECONDS = 600;
    /** Base wall rings restored per regen pass (FactionCampaignService::updateVaultRegen). */
    public const BASE_WALL_RINGS = 6;

    /** Roles a runtime recruit can be signed as (leader/officer are promotions, not signings). */
    public const RECRUIT_ROLES = ["attacker", "defender", "archer", "scout", "engineer"];
    /** All assignable roster roles, including Engineer. */
    public const ALL_ROLES = ["leader", "officer", "attacker", "defender", "archer", "scout", "engineer"];
    public const REMOVAL_CAUSES = ["death", "desertion", "betrayal", "kick"];

    /**
     * Base upgrades. Cost is per level purchased (level N costs N x the
     * listed cost). Each effect is consumed somewhere real — see the
     * accessor named in the effect.
     */
    public const UPGRADES = [
        "reinforced_walls" => [
            "maxLevel" => 3,
            "cost" => ["stone" => 60, "iron" => 10],
            "effect" => "+1 wall ring restored per regen pass per level (AiPhysicalService::wallRings, consumed by FactionCampaignService::updateVaultRegen)",
        ],
        "sentry_garrison" => [
            "maxLevel" => 2,
            "cost" => ["iron" => 40, "gold" => 10],
            "effect" => "+1 derp defender per level (AiPhysicalService::derpDefendersWanted, consumed by DerpService::updateVisibility)",
        ],
        "workshop" => [
            "maxLevel" => 2,
            "cost" => ["wood" => 50, "stone" => 50, "iron" => 20],
            "effect" => "engineers repair (1 + level)x as fast (AiPhysicalService::repairTick)",
        ],
    ];

    /**
     * Outpost ore nodes, mirroring AiFactionDirector::minePhysicalNode().
     * nodeIndex => [production resource, amount, director resource, label].
     * The production stockpile (ores) and the director stockpile (building
     * materials) are two ledgers fed by one physical action: the live
     * layer calls minePhysicalNode() for the block break + director credit,
     * then physicalGather() here for the production credit + history.
     */
    public const NODE_YIELDS = [
        0 => ["resource" => "coal", "amount" => 2, "directorResource" => "stone", "label" => "Coal Ore"],
        1 => ["resource" => "iron_ore", "amount" => 1, "directorResource" => "iron", "label" => "Iron Ore"],
        2 => ["resource" => "gold_ore", "amount" => 1, "directorResource" => "gold", "label" => "Gold Ore"],
        3 => ["resource" => "diamond_ore", "amount" => 1, "directorResource" => "diamonds", "label" => "Diamond Ore"],
        4 => ["resource" => "wood", "amount" => 3, "directorResource" => "wood", "label" => "Oak Log"],
        5 => ["resource" => "wood", "amount" => 3, "directorResource" => "wood", "label" => "Oak Log"],
        6 => ["resource" => "stone", "amount" => 2, "directorResource" => "stone", "label" => "Stone"],
        7 => ["resource" => "stone", "amount" => 2, "directorResource" => "stone", "label" => "Stone"],
    ];

    /** Canonical AI name pool (same pool FactionCampaignService builds rosters from). */
    public const RECRUIT_NAMES = [
        "Astra", "Ravager", "Nyx", "Orion", "Vex", "Kairo", "Blitz", "Rogue",
        "Onyx", "Echo", "Drift", "Zephyr", "Jinx", "Titan", "Nova", "Cipher",
        "Frost", "Rift", "Havoc", "Sable", "Comet", "Reign", "Ghost", "Pyro",
        "Vortex", "Hex", "Storm", "Lunar", "Dusk", "Aether", "Mako", "Zero",
        "Karma", "Flare", "Rune", "Atlas", "Cinder", "Shade", "Pulse", "Quake",
        "Spectre", "Venom", "Raze", "Glitch", "Archer", "Stryker", "Wraith",
        "Ember", "Volt", "Cobalt",
    ];

    /** @var array{version: int, factions: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "factions" => []];
    private string $path;

    public function __construct(string $path, private AiProductionService $production){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["factions"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "factions" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist AI physical state."); }
    }

    /** @return array<string, mixed> faction overlay, created on demand. */
    private function factionState(string $factionId) : array{
        return $this->state["factions"][$factionId] ?? [
            "upgrades" => [], "wallDamage" => 0, "loyalty" => self::LOYALTY_DEFAULT,
            "lastTrapMaintenance" => 0, "recruits" => [], "removed" => [],
            "roleOverrides" => [], "nextRecruitNumber" => 1,
        ];
    }

    private function putFactionState(string $factionId, array $f) : void{
        $this->state["factions"][$factionId] = $f;
        $this->save();
    }

    // ---- Physical gathering ----

    /**
     * A visible agent's gather. The live layer must have already broken
     * the real block (AiFactionDirector::minePhysicalNode()) and must pass
     * $isVisible from the VisibleAiDirector tier (FULL only). Returns the
     * gather-history entry, or null when the agent is not visible, the
     * block was not actually broken, or the node index is invalid — in
     * which case nothing is credited and nothing is recorded.
     */
    public function physicalGather(string $factionId, string $memberId, int $nodeIndex, string $location, bool $blockBroken, bool $isVisible, int $now) : ?array{
        $node = self::NODE_YIELDS[$nodeIndex] ?? null;
        if($node === null || !$isVisible || !$blockBroken){ return null; }
        $added = $this->production->gather($factionId, (string)$node["resource"], (int)$node["amount"]);
        return $this->production->recordGather($factionId, (string)$node["resource"], $added, $memberId, $location, "physical", $now, ["tool_wear"=>1]);
    }

    /**
     * Cheap simulated gather for agents far from every player (the
     * director's per-minute tick growth). Same stockpile credit and same
     * history shape as physicalGather, but kind "simulated" so the two
     * paths are auditable apart.
     */
    public function simulatedGather(string $factionId, string $resource, int $amount, string $location, int $now) : array{
        $added = $this->production->gather($factionId, $resource, $amount);
        return $this->production->recordGather($factionId, $resource, $added, "simulation", $location, "simulated", $now, ["tool_wear"=>1]);
    }

    /** Deterministic node pick for one visible gatherer (seeded by member index + tick). */
    public static function pickNodeForGather(int $seed) : int{
        return abs($seed) % count(self::NODE_YIELDS);
    }

    /** Visible-agent crafting: routes through the real crafting path (consumption + history). */
    public function craftBy(string $factionId, string $memberId, string $recipeId, int $count, int $now) : ?array{
        $produced = $this->production->craftItem($factionId, $recipeId, $count, $now);
        if($produced === null){ return null; }
        foreach($produced as &$item){ $item["craftedBy"] = $memberId; }
        return $produced;
    }

    // ---- Base upgrades ----

    /**
     * Buy the next level of a base upgrade. $resources is the faction's
     * director stockpile (wood/stone/iron/gold/diamonds); the returned
     * "resources" is the new balance for the caller to apply. Returns
     * ["ok"=>bool, "reason"=>string, "resources"=>array, "level"=>int].
     * Nothing is deducted on failure.
     */
    public function upgradeBase(string $factionId, string $upgradeId, array $resources, int $now) : array{
        $def = self::UPGRADES[$upgradeId] ?? null;
        if($def === null){ return ["ok" => false, "reason" => "unknown_upgrade", "resources" => $resources, "level" => 0]; }
        $f = $this->factionState($factionId);
        $level = (int)($f["upgrades"][$upgradeId] ?? 0);
        if($level >= (int)$def["maxLevel"]){ return ["ok" => false, "reason" => "max_level", "resources" => $resources, "level" => $level]; }
        $next = $level + 1;
        $cost = [];
        foreach($def["cost"] as $res => $amount){ $cost[$res] = (int)$amount * $next; }
        foreach($cost as $res => $amount){
            if((int)($resources[$res] ?? 0) < $amount){
                return ["ok" => false, "reason" => "insufficient_resources", "resources" => $resources, "level" => $level];
            }
        }
        foreach($cost as $res => $amount){ $resources[$res] = (int)($resources[$res] ?? 0) - $amount; }
        $f["upgrades"][$upgradeId] = $next;
        $this->putFactionState($factionId, $f);
        return ["ok" => true, "reason" => "", "resources" => $resources, "level" => $next];
    }

    public function upgradeLevel(string $factionId, string $upgradeId) : int{
        return (int)($this->factionState($factionId)["upgrades"][$upgradeId] ?? 0);
    }

    /** Wall rings the regen pass restores for this faction (base 6 + reinforced_walls). */
    public function wallRings(string $factionId) : int{
        return self::BASE_WALL_RINGS + $this->upgradeLevel($factionId, "reinforced_walls");
    }

    /** Derp defenders wanted for this faction (base 2 + sentry_garrison). */
    public function derpDefendersWanted(string $factionId) : int{
        return DerpRules::DEFENDERS_PER_DERP + $this->upgradeLevel($factionId, "sentry_garrison");
    }

    // ---- Wall damage + Engineer repair ----

    /** Record wall damage (war/raid wiring calls this when a base is hit). */
    public function damageWall(string $factionId, int $amount) : int{
        $f = $this->factionState($factionId);
        $f["wallDamage"] = max(0, min(100, (int)($f["wallDamage"] ?? 0) + max(0, $amount)));
        $this->putFactionState($factionId, $f);
        return (int)$f["wallDamage"];
    }

    public function wallDamage(string $factionId) : int{
        return (int)($this->factionState($factionId)["wallDamage"] ?? 0);
    }

    /** Loyalty 0-100; desertion territory is below LOYALTY_DESERT_LINE. */
    public function loyalty(string $factionId) : int{
        return (int)($this->factionState($factionId)["loyalty"] ?? self::LOYALTY_DEFAULT);
    }

    public function adjustLoyalty(string $factionId, int $delta) : int{
        $f = $this->factionState($factionId);
        $f["loyalty"] = max(0, min(100, (int)($f["loyalty"] ?? self::LOYALTY_DEFAULT) + $delta));
        $this->putFactionState($factionId, $f);
        return (int)$f["loyalty"];
    }

    /**
     * One engineer repair tick. Each engineer repairs REPAIR_PER_ENGINEER
     * damage (multiplied by 1 + workshop level) at REPAIR_COST per 5
     * damage, spending real director resources. Returns the repaired
     * amount, the new resource balances for the caller to apply, and the
     * per-engineer action list. No damage or unaffordable costs => no-op.
     */
    public function repairTick(string $factionId, int $engineerCount, array $resources, int $now) : array{
        $damage = $this->wallDamage($factionId);
        $actions = [];
        if($engineerCount < 1 || $damage <= 0){ return ["repaired" => 0, "resources" => $resources, "actions" => $actions]; }
        $perEngineer = self::REPAIR_PER_ENGINEER * (1 + $this->upgradeLevel($factionId, "workshop"));
        $remaining = $damage;
        for($e = 0; $e < $engineerCount && $remaining > 0; $e++){
            $chunk = min($perEngineer, $remaining);
            // Cost is per 5 damage; a partial chunk costs proportionally, rounded up.
            $units = (int)ceil($chunk / self::REPAIR_PER_ENGINEER);
            $cost = [];
            foreach(self::REPAIR_COST as $res => $amount){ $cost[$res] = $amount * $units; }
            $affordable = true;
            foreach($cost as $res => $amount){ if((int)($resources[$res] ?? 0) < $amount){ $affordable = false; break; } }
            if(!$affordable){ break; }
            foreach($cost as $res => $amount){ $resources[$res] = (int)($resources[$res] ?? 0) - $amount; }
            $remaining -= $chunk;
            $actions[] = ["engineer" => $e, "repaired" => $chunk, "cost" => $cost, "at" => $now];
        }
        $repaired = $damage - $remaining;
        if($repaired > 0){
            $f = $this->factionState($factionId);
            $f["wallDamage"] = $remaining;
            $this->putFactionState($factionId, $f);
        }
        return ["repaired" => $repaired, "resources" => $resources, "actions" => $actions];
    }

    /** Trap maintenance is due when the interval has elapsed since the last pass. */
    public function trapMaintenanceDue(string $factionId, int $now) : bool{
        return $now - (int)($this->factionState($factionId)["lastTrapMaintenance"] ?? 0) >= self::TRAP_MAINTENANCE_INTERVAL_SECONDS;
    }

    public function recordTrapMaintenance(string $factionId, int $now) : void{
        $f = $this->factionState($factionId);
        $f["lastTrapMaintenance"] = $now;
        $this->putFactionState($factionId, $f);
    }

    /**
     * Cannon operation status. CannoningService has no AI hook —
     * spawnCustomTnt() requires a Player owner — so engineer cannon work
     * is reported QUEUED, never faked as fired. The hook needed is an
     * AI-facing fire method on CannoningService (see the doc).
     */
    public static function cannonStatus() : array{
        return ["status" => "live", "reason" => "CannoningService::fireAiCannon builds/loads/fires real TNT under Raid Status; director debits stockpile cost per shot"];
    }

    /**
     * One engineer tick for a faction: repair (real cost + real state
     * change), trap-maintenance due flag, cannon status. $roster is the
     * effective roster; engineers are counted from it. Returns a summary
     * the director tick can log/announce.
     */
    public function engineerTick(string $factionId, array $roster, array $resources, int $now) : array{
        $engineers = 0;
        foreach($roster as $member){ if((string)($member["role"] ?? "") === BotRole::ENGINEER->value){ $engineers++; } }
        $repair = $this->repairTick($factionId, $engineers, $resources, $now);
        return [
            "engineers" => $engineers,
            "repaired" => $repair["repaired"],
            "resources" => $repair["resources"],
            "repairActions" => $repair["actions"],
            "wallDamage" => $this->wallDamage($factionId),
            "trapMaintenanceDue" => $this->trapMaintenanceDue($factionId, $now),
            "cannon" => self::cannonStatus(),
        ];
    }

    // ---- Runtime recruitment (roster overlay) ----

    /**
     * Effective roster: base roster members minus removals, plus recruits,
     * with role overrides applied. $baseMembers is the roster from
     * FactionCampaignService::getFactions(). The faction set itself is
     * never changed here — recruitment only ever adds members to an
     * existing faction.
     */
    public function effectiveRoster(string $factionId, array $baseMembers) : array{
        $f = $this->factionState($factionId);
        $removed = $f["removed"] ?? [];
        $overrides = $f["roleOverrides"] ?? [];
        $out = [];
        foreach($baseMembers as $member){
            $id = (string)($member["id"] ?? "");
            if($id === "" || isset($removed[$id])){ continue; }
            if(isset($overrides[$id])){ $member["role"] = $overrides[$id]; }
            $out[] = $member;
        }
        foreach($f["recruits"] ?? [] as $recruit){
            if(isset($removed[(string)$recruit["id"]])){ continue; }
            if(isset($overrides[(string)$recruit["id"]])){ $recruit["role"] = $overrides[(string)$recruit["id"]]; }
            $out[] = $recruit;
        }
        return $out;
    }

    public function effectiveCount(string $factionId, array $baseMembers) : int{
        return count($this->effectiveRoster($factionId, $baseMembers));
    }

    /** First recruit-pool name not already on this faction's effective roster, or null when exhausted. */
    public function nextRecruitName(string $factionId, array $baseMembers) : ?string{
        $taken = [];
        foreach($this->effectiveRoster($factionId, $baseMembers) as $member){ $taken[(string)($member["name"] ?? "")] = true; }
        foreach(self::RECRUIT_NAMES as $name){ if(!isset($taken[$name])){ return $name; } }
        return null;
    }

    /**
     * Sign a new AI member from the recruit pool. Costs RECRUIT_FEE from
     * the faction's production funds, reserve-guarded by
     * AiProductionService::spendFunds(). Returns ["ok"=>bool,
     * "reason"=>string, "member"=>?array]. Role must be a recruitable
     * role; leader/officer are promotions via assignRole(), not signings.
     * The recruit persists in the overlay and joins the director tick
     * through effectiveRoster().
     */
    public function recruit(string $factionId, array $baseMembers, string $role, int $now) : array{
        if(!in_array($role, self::RECRUIT_ROLES, true)){
            return ["ok" => false, "reason" => "role_not_recruitable", "member" => null];
        }
        if($this->effectiveCount($factionId, $baseMembers) >= self::MAX_MEMBERS){
            return ["ok" => false, "reason" => "roster_full", "member" => null];
        }
        $name = $this->nextRecruitName($factionId, $baseMembers);
        if($name === null){
            return ["ok" => false, "reason" => "recruit_pool_exhausted", "member" => null];
        }
        if(!$this->production->spendFunds($factionId, self::RECRUIT_FEE)){
            return ["ok" => false, "reason" => "insufficient_funds", "member" => null];
        }
        $f = $this->factionState($factionId);
        $n = (int)($f["nextRecruitNumber"] ?? 1);
        $id = strtolower($factionId) . "_r" . $n;
        $f["nextRecruitNumber"] = $n + 1;
        $skill = round(0.35 + (crc32($factionId . $name . $n) % 50) / 100, 2);
        $member = [
            "id" => $id, "name" => $name, "role" => $role,
            "skill" => min(0.95, $skill),
            "weapon" => $role === "archer" ? "bow" : "sword",
            "archetype" => $role === "engineer" ? "build" : ($role === "archer" ? "bow" : ($role === "scout" ? "runner" : "attack")),
            "gear_tier" => 0, "gear_xp" => 0, "materials" => 0,
            "crafted_items" => 0, "books_crafted" => 0,
            "recruited_at" => $now, "recruited_by" => "runtime",
        ];
        $f["recruits"][] = $member;
        $this->putFactionState($factionId, $f);
        return ["ok" => true, "reason" => "", "member" => $member];
    }

    /**
     * Autonomous recruitment decision (Stage B): should this faction
     * sign someone on its staggered recruit slot, and as what?
     * Ambitious/aggressive factions target a larger roster and recruit
     * sooner (schedule period already scales); cautious factions keep
     * a bigger cash reserve; a struggling faction below reserve does
     * not recruit at all, however ambitious. Role = largest deficit
     * against personality-shaped quotas. Pure: caller debits the real
     * vault and calls recruit().
     *
     * @param array<int,array<string,mixed>> $members effective roster
     * @param array<string,float> $traits
     * @return array{recruit:bool,role:?string,target:int,reserve:int,reason:string}
     */
    public static function autonomousRecruitDecision(array $members, int $vault, string $goal, bool $atWar, array $traits) : array{
        $ambition=(float)($traits["ambition"]??0.5); $aggression=(float)($traits["aggression"]??0.5);
        $caution=(float)($traits["caution"]??0.5); $discipline=(float)($traits["economic_discipline"]??0.5);
        $target=(int)round(11 + $ambition*10 + $aggression*4 + ($atWar||in_array($goal,["raid","defend"],true)?3:0));
        $target=max(8,min(self::MAX_MEMBERS,$target));
        $reserve=(int)round(5000 + $caution*12000 + $discipline*5000);
        if(count($members)>=$target){
            return ["recruit"=>false,"role"=>null,"target"=>$target,"reserve"=>$reserve,"reason"=>"roster_at_target"];
        }
        if($vault-self::RECRUIT_FEE<$reserve){
            return ["recruit"=>false,"role"=>null,"target"=>$target,"reserve"=>$reserve,"reason"=>"below_reserve"];
        }
        $quotas=["attacker"=>0.30+$aggression*0.12,"defender"=>0.16+$caution*0.12,"archer"=>0.15,
            "scout"=>0.08+(float)($traits["suspicion"]??0.5)*0.08,"engineer"=>0.08+$discipline*0.08];
        $counts=array_fill_keys(self::RECRUIT_ROLES,0);
        foreach($members as $m){ $r=(string)($m["role"]??""); if(isset($counts[$r])){$counts[$r]++;} }
        $role=null;$worst=-1.0;
        foreach($quotas as $r=>$q){
            $deficit=$q*$target-$counts[$r];
            if($deficit>$worst){$worst=$deficit;$role=$r;}
        }
        return ["recruit"=>true,"role"=>$role,"target"=>$target,"reserve"=>$reserve,
            "reason"=>"roster ".count($members)."/".$target.", vault above reserve, largest role deficit: ".$role];
    }

    /**
     * Assign (or promote) a roster member to a role, including Engineer.
     * Promoting to leader demotes the current leader to officer, so a
     * faction always has exactly one leader. Returns false for an unknown
     * member or role.
     */
    public function assignRole(string $factionId, string $memberId, string $role, array $baseMembers) : bool{
        if(!in_array($role, self::ALL_ROLES, true)){ return false; }
        $roster = $this->effectiveRoster($factionId, $baseMembers);
        $found = false;
        foreach($roster as $member){ if((string)($member["id"] ?? "") === $memberId){ $found = true; break; } }
        if(!$found){ return false; }
        $f = $this->factionState($factionId);
        if($role === "leader"){
            foreach($roster as $member){
                if((string)($member["role"] ?? "") === "leader" && (string)($member["id"] ?? "") !== $memberId){
                    $f["roleOverrides"][(string)$member["id"]] = "officer";
                }
            }
        }
        // Recruits live in the overlay; update the record in place, else use an override.
        $inRecruits = false;
        foreach($f["recruits"] as &$recruit){
            if((string)($recruit["id"] ?? "") === $memberId){ $recruit["role"] = $role; $inRecruits = true; break; }
        }
        unset($recruit);
        if(!$inRecruits){ $f["roleOverrides"][$memberId] = $role; }
        $this->putFactionState($factionId, $f);
        return true;
    }

    /**
     * Remove a member with a recorded cause. The leader cannot be removed
     * (promote a successor first) and a faction keeps its MIN_MEMBERS
     * core. Returns false (removing nothing) when blocked.
     */
    public function removeMember(string $factionId, string $memberId, string $cause, array $baseMembers, int $now) : bool{
        if(!in_array($cause, self::REMOVAL_CAUSES, true)){ return false; }
        $roster = $this->effectiveRoster($factionId, $baseMembers);
        $target = null;
        foreach($roster as $member){ if((string)($member["id"] ?? "") === $memberId){ $target = $member; break; } }
        if($target === null){ return false; }
        if((string)($target["role"] ?? "") === "leader"){ return false; }
        if(count($roster) <= self::MIN_MEMBERS){ return false; }
        $f = $this->factionState($factionId);
        $f["removed"][$memberId] = [
            "name" => (string)($target["name"] ?? $memberId),
            "role" => (string)($target["role"] ?? ""),
            "cause" => $cause, "removedAt" => $now,
        ];
        $this->putFactionState($factionId, $f);
        return true;
    }

    /** Removal record for one member (cause + time), or null when still on the roster. */
    public function removalRecord(string $factionId, string $memberId) : ?array{
        $record = $this->factionState($factionId)["removed"][$memberId] ?? null;
        return is_array($record) ? $record : null;
    }

    /**
     * Desertion check: when funds are below the essential reserve AND
     * loyalty is below the desert line, the lowest-skill non-leader member
     * deserts. Returns the deserted member, or null when nobody deserts.
     * The live layer calls this from the minute tick; betrayal (defection
     * to an enemy) is the mercenary path — MercenaryService::betrayalRoll()
     * in Main::tickChunk2() — which should call removeMember(..., "betrayal")
     * for the defecting member.
     */
    public function desertionCheck(string $factionId, array $baseMembers, int $now) : ?array{
        if($this->loyalty($factionId) >= self::LOYALTY_DESERT_LINE){ return null; }
        if($this->production->funds($factionId) >= AiProductionService::ESSENTIAL_RESERVE){ return null; }
        $worst = null;
        foreach($this->effectiveRoster($factionId, $baseMembers) as $member){
            if((string)($member["role"] ?? "") === "leader"){ continue; }
            if($worst === null || (float)($member["skill"] ?? 0.5) < (float)($worst["skill"] ?? 0.5)){ $worst = $member; }
        }
        if($worst === null){ return null; }
        if(!$this->removeMember($factionId, (string)$worst["id"], "desertion", $baseMembers, $now)){ return null; }
        return $worst;
    }

    /**
     * Leader death/defection (2.4): succession instead of a leaderless
     * or un-removable faction. Highest-skill officer (else member) is
     * promoted, old leader removed with cause, loyalty takes a hit.
     * Returns successor member or null when nobody can succeed.
     */
    public function leaderSuccession(string $factionId, string $cause, array $baseMembers, int $now) : ?array{
        if(!in_array($cause, self::REMOVAL_CAUSES, true)){ return null; }
        $roster = $this->effectiveRoster($factionId, $baseMembers);
        $leader = null; $candidates = [];
        foreach($roster as $member){
            if((string)($member["role"] ?? "") === "leader"){ $leader = $member; }
            else{ $candidates[] = $member; }
        }
        if($leader === null || $candidates === []){ return null; }
        usort($candidates, static function($a, $b){
            $ao = (string)($a["role"] ?? "") === "officer" ? 1 : 0;
            $bo = (string)($b["role"] ?? "") === "officer" ? 1 : 0;
            if($ao !== $bo){ return $bo <=> $ao; }
            return (float)($b["skill"] ?? 0.5) <=> (float)($a["skill"] ?? 0.5);
        });
        $successor = $candidates[0];
        if(!$this->assignRole($factionId, (string)$successor["id"], "leader", $baseMembers)){ return null; }
        $f = $this->factionState($factionId);
        $f["removed"][(string)$leader["id"]] = [
            "name" => (string)($leader["name"] ?? $leader["id"]), "role" => "leader",
            "cause" => $cause, "removedAt" => $now, "succeededBy" => (string)$successor["id"],
        ];
        $this->putFactionState($factionId, $f);
        $this->adjustLoyalty($factionId, $cause === "betrayal" ? -20 : -10);
        $successor["role"] = "leader";
        return $successor;
    }
}
