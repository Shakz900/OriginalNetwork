<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\entity\Living;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\scheduler\ClosureTask;
use RuntimeException;

/**
 * AI members in a PLAYER's faction.
 *
 * Until now AI members belonged only to the 20 AI factions: /f lff was
 * players-only and there was no way for an AI to join a player's
 * faction, make gear for a player, or answer a help call. This service
 * closes that gap:
 *
 * 1. RECRUITMENT — free agents (the 50-name recruit pool from
 *    AiPhysicalService, plus AI whose faction was wiped) appear on
 *    /f lff with role / gear tier / personality, and the player invites
 *    them with /f invite <ai-name> (or directly, same flow). They
 *    accept or decline on personality + the leader's reputation +
 *    faction wealth + what is offered (wage, gear promise). A decline
 *    has a 1h cooldown. AI members count toward the faction member
 *    limit (default 15 + progression bonus, the same cap as players).
 * 2. GRIND FOR THE LEADER — recruited members grind (visible near the
 *    leader, simulated far away — same physical/simulated split as
 *    AiPhysicalService) into the PLAYER faction's production stockpile,
 *    craft with real recipes / real consumption / real histories, and
 *    MAKE G-SETS AND WEAPONS FOR THE PLAYER: godset pieces and weapons
 *    go into the delivery queue (claim with /f ai collect — direct to
 *    inventory, leftovers dropped at the leader's feet) or into the
 *    faction gear chest (/f chest); the rest is listed on /ah with
 *    proceeds to the faction bank. They prioritise what the leader
 *    needs: godset pieces first.
 * 3. HELP CALLS — a member in trouble (spawned entity under half
 *    health, or loyalty under 40 asking for help) calls in faction
 *    chat + a waypoint. The player calls /f assist and FREE members
 *    respond: free = loyalty >= 40, not already responding, not
 *    refusing. Responders travel 30s (5s when a /f banner is active —
 *    they use the banner) then spawn as real Human entities next to
 *    the leader and fight with them. Allies help too: /f assist also
 *    notifies allied AI factions (SocialGraphService records it).
 * 4. /f BANNER — per the 2020-07-31 changelog: $100,000 from the
 *    faction bank + 500 souls (soul-gem charges in the placer's
 *    inventory) to place, 5s teleport to it, 1 active at a time,
 *    lasts 10s, /f assist uses it, cannot be placed or escaped in
 *    the End.
 * 5. LOYALTY / LEAVING — loyalty rises when treated well (paid on
 *    time +5/week, geared +8, helped +5) and falls when ignored
 *    (unpaid wage -10/week, help call unanswered -10). Under 30 the
 *    member stops grinding and asks to leave; at 0 they defect —
 *    removed from the faction, betrayal recorded in unified
 *    reputation + grudges, name back in the free-agent pool.
 *    /f kick / /f promote work on AI members through the same paths
 *    as players (DB membership is real: touchPlayer + addFactionMember
 *    with a deterministic AI UUID, so /f info lists them and the cap
 *    counts them).
 *
 * Pure core (acceptance, free-agent profiles, loyalty rules) is
 * testable without a server; live methods take Main. Covered by
 * tests/player-faction-ai.php.
 */
final class PlayerFactionAiService{
    /** Weekly wage default when the leader offers none. */
    public const DEFAULT_WAGE = 1000;
    /** Loyalty a new member starts with (same as AiPhysicalService). */
    public const LOYALTY_DEFAULT = 70;
    /** Below this the member stops grinding and asks to leave. */
    public const LOYALTY_REFUSE_LINE = 30;
    /** At/below this the member defects. */
    public const LOYALTY_DEFECT_LINE = 0;
    /** Free = loyalty at/above this. */
    public const LOYALTY_FREE_LINE = 40;
    /** Declined invites cannot be repeated for this long. */
    public const INVITE_COOLDOWN_SECONDS = 3600;
    /** Acceptance threshold (score 0-100). */
    public const ACCEPT_THRESHOLD = 60;
    /** Wage is due every 7 days. */
    public const WAGE_INTERVAL_SECONDS = 7 * 86400;
    /** A member travels this long to a help call (5s via banner). */
    public const HELP_TRAVEL_SECONDS = 30;
    public const HELP_TRAVEL_VIA_BANNER_SECONDS = 5;
    /** An unanswered help call expires (and costs loyalty) after this. */
    public const HELP_CALL_EXPIRE_SECONDS = 600;
    /** Responder entities despawn after this long. */
    public const RESPONDER_LIFETIME_SECONDS = 120;
    /** Max live responder entities at once. */
    public const MAX_RESPONDERS = 4;

    /** /f banner costs (2020-07-31 changelog). */
    public const BANNER_COST_MONEY = 100000;
    public const BANNER_COST_SOULS = 500;
    public const BANNER_DURATION_SECONDS = 10;
    public const BANNER_TELEPORT_SECONDS = 5;

    public const ACTIVITIES = ["grinding spawners", "building a G-Set", "enchanting", "trading", "repairing", "scouting", "helping allies"];

    /**
     * Playstyle archetypes (2026-12-11 personalities steer). One AI
     * type would be a bot loop — every member has a persistent
     * playstyle, deterministic from their name, that shapes what they
     * do all day: grinder (double-gathers, banks XP), eventer (LMS /
     * KOTH / Envoys, skips hard fights), gambler (jackpot, bounded),
     * trader (extra /ah listings + book buys), saver (never spends,
     * stacks money, stays home from fights), spender (buys books and
     * tickets, bounded). Visible in /f ai and in chatter.
     */
    public const PLAYSTYLES = ["grinder", "eventer", "gambler", "trader", "saver", "spender"];

    /** @var array{version: int, members: array<string, array<string, mixed>>, banners: array<string, array<string, mixed>>, helpCalls: array<int, array<string, mixed>>, nextHelpCallId: int, deliveries: array<string, array<int, array<string, mixed>>>, declines: array<string, int>, offers: array<string, array<int, array<string, mixed>>>, alliedResponders: array<int, array<string, mixed>>, jobs: array<string, array<string, mixed>>, errands: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "members" => [], "banners" => [], "helpCalls" => [], "nextHelpCallId" => 1, "deliveries" => [], "declines" => [], "offers" => [], "alliedResponders" => [], "jobs" => [], "errands" => []];
    /** @var array<string, \pocketmine\entity\Human> allied responder entities by index key */
    private array $alliedResponderEntities = [];
    private string $path;
    /** @var array<string, Human> live responder entities by AI uuid. */
    private array $responders = [];
    /** @var array<string, string> responder uuid => leader uuid */
    private array $responderLeader = [];
    /** @var array<int|string, string> allied index => leader uuid */
    private array $alliedLeader = [];
    /** @var array<string, int> entity id => next attack/heal second */
    private array $combatCooldowns = [];

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["members"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "members" => [], "banners" => [], "helpCalls" => [], "nextHelpCallId" => 1, "deliveries" => [], "declines" => [], "offers" => [], "alliedResponders" => [], "jobs" => [], "errands" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist player-faction AI state."); }
    }

    // ---- Pure core ----

    /** Deterministic UUID for an AI name (valid format, stable across restarts). */
    public static function aiUuid(string $name) : string{
        $hash = md5("originalnetwork-ai|" . strtolower(trim($name)));
        return substr($hash, 0, 8) . "-" . substr($hash, 8, 4) . "-4" . substr($hash, 13, 3) . "-a" . substr($hash, 17, 3) . "-" . substr($hash, 20, 12);
    }

    /** Free-agent profile for a recruit-pool name: role / gear tier / archetype / playstyle, deterministic. */
    public static function freeAgentProfile(string $name) : array{
        $roles = AiPhysicalService::RECRUIT_ROLES;
        $archetypes = AiFactionPersonality::ARCHETYPES;
        $seed = abs(crc32(strtolower(trim($name))));
        return [
            "name" => $name,
            "role" => $roles[$seed % count($roles)],
            "gearTier" => ($seed % 5) + 1,
            "archetype" => $archetypes[($seed >> 4) % count($archetypes)],
            "playstyle" => self::PLAYSTYLES[($seed >> 8) % count(self::PLAYSTYLES)],
        ];
    }

    /**
     * Acceptance score 0-100. Base 50, + leader reputation/2 (max +50
     * is capped by the clamp), + wealthy faction (funds >= $100k: +10),
     * + wage ($1k+: +5 per $1k up to +15), + gear promise (+10).
     * Opportunistic archetypes want money (wage counts double, rep
     * counts half); honourable archetypes are the reverse — there is
     * no honourable archetype in the catalogue, so "defensive" plays
     * that role. Traders want the gear promise most.
     */
    public static function acceptanceScore(array $agent, int $leaderRep, int $factionFunds, int $wage, bool $gearPromise, int $friendship = 0) : int{
        $archetype = (string)($agent["archetype"] ?? "opportunistic");
        $repPart = (int)round(max(0, min(100, $leaderRep)) / 2);
        $wagePart = min(15, (int)($wage / 1000) * 5);
        if($archetype === "opportunistic"){ $repPart = (int)round($repPart / 2); $wagePart = min(30, $wagePart * 2); }
        if($archetype === "defensive"){ $repPart = min(50, $repPart * 2); }
        $gearPart = $gearPromise ? ($archetype === "trader" ? 20 : 10) : 0;
        $fundsPart = $factionFunds >= 100000 ? 10 : ($factionFunds >= 10000 ? 5 : 0);
        // Friends join friends: a strong friendship with the leader is
        // worth up to +10 (friendship is 0-100 in the social graph).
        $friendPart = (int)round(max(0, min(100, $friendship)) / 10);
        return max(0, min(100, 50 + $repPart + $wagePart + $gearPart + $fundsPart + $friendPart - 25));
    }

    public static function willAccept(int $score, float $roll) : bool{
        return $roll * 100.0 < $score;
    }

    /** Free to answer a help call: active, loyal enough, not already responding, not refusing. */
    public static function isFree(array $member, int $now) : bool{
        if(($member["status"] ?? "active") !== "active"){ return false; }
        if((int)($member["loyalty"] ?? 0) < self::LOYALTY_FREE_LINE){ return false; }
        if(!empty($member["respondingTo"])){ return false; }
        return true;
    }

    /** What a member is visibly doing right now (deterministic per member + 10-min bucket). */
    public static function activityFor(array $member, int $now) : string{
        // A member on a real job answers with the real job — never a
        // random label while they are travelling or holding an event.
        if(!empty($member["task"])){ return (string)$member["task"]; }
        return self::roleActivityFor($member, $now);
    }

    /** The role-based activity rotation (used when a member has no real job). Pure. */
    public static function roleActivityFor(array $member, int $now) : string{
        $role = (string)($member["role"] ?? "attacker");
        $weighted = match($role){
            "engineer" => ["repairing", "building a G-Set", "enchanting", "grinding spawners", "scouting"],
            "scout", "archer" => ["scouting", "grinding spawners", "trading", "helping allies", "enchanting"],
            "defender" => ["repairing", "grinding spawners", "helping allies", "building a G-Set", "scouting"],
            default => ["grinding spawners", "building a G-Set", "enchanting", "trading", "scouting"],
        };
        $seed = abs(crc32((string)($member["name"] ?? "") . "|" . (int)($now / 600)));
        return $weighted[$seed % count($weighted)];
    }

    /** Map a production output name to a real item (godset pieces are named netherite gear). */
    public static function itemForProduced(string $name, int $count) : ?Item{
        $item = match($name){
            "iron_ingot" => VanillaItems::IRON_INGOT(),
            "gold_ingot" => VanillaItems::GOLD_INGOT(),
            "diamond" => VanillaItems::DIAMOND(),
            "diamond_sword" => VanillaItems::DIAMOND_SWORD(),
            "diamond_chestplate" => VanillaItems::DIAMOND_CHESTPLATE(),
            "diamond_helmet" => VanillaItems::DIAMOND_HELMET(),
            "strength_potion" => VanillaItems::POTION()->setType(\pocketmine\item\PotionType::STRENGTH()),
            "godset_chestplate" => VanillaItems::NETHERITE_CHESTPLATE()->setCustomName("§6God Set Chestplate")->setLore(["§7Made by your faction AI.", "§7A real God Set piece."]),
            "godset_helmet" => VanillaItems::NETHERITE_HELMET()->setCustomName("§6God Set Helmet")->setLore(["§7Made by your faction AI.", "§7A real God Set piece."]),
            "godset_sword" => VanillaItems::NETHERITE_SWORD()->setCustomName("§6God Set Sword")->setLore(["§7Made by your faction AI.", "§7A real God Set weapon."]),
            default => null,
        };
        if($item === null){ return null; }
        return $item->setCount(max(1, $count));
    }

    // ---- State access ----

    /** Free agents: recruit-pool names not currently a member anywhere. */
    public function freeAgents() : array{
        $used = [];
        foreach($this->state["members"] as $m){ $used[strtolower((string)($m["name"] ?? ""))] = true; }
        $out = [];
        foreach(AiPhysicalService::RECRUIT_NAMES as $name){
            if(isset($used[strtolower($name)])){ continue; }
            $out[] = self::freeAgentProfile($name);
        }
        return $out;
    }

    public function isFreeAgent(string $name) : bool{
        foreach($this->freeAgents() as $agent){ if(strcasecmp($agent["name"], $name) === 0){ return true; } }
        return false;
    }

    public function memberByName(string $factionId, string $name) : ?array{
        foreach($this->state["members"] as $m){
            if((string)($m["factionId"] ?? "") === $factionId && strcasecmp((string)($m["name"] ?? ""), $name) === 0){ return $m; }
        }
        return null;
    }

    /** Find a player-faction AI member by name in ANY faction (trade partner resolution). */
    public function memberByNameAny(string $name) : ?array{
        foreach($this->state["members"] as $m){
            if(strcasecmp((string)($m["name"] ?? ""), $name) === 0){ return $m; }
        }
        return null;
    }

    public function membersOf(string $factionId) : array{
        $out = [];
        foreach($this->state["members"] as $m){ if((string)($m["factionId"] ?? "") === $factionId){ $out[] = $m; } }
        return $out;
    }

    public function aiMemberCount(string $factionId) : int{ return count($this->membersOf($factionId)); }

    public function pendingDeliveries(string $factionId) : array{ return $this->state["deliveries"][$factionId] ?? []; }

    /**
     * /f claim suggest — the faction's AI members pick the best free
     * chunk (corners first at radius 48 from the warzone spawn, then
     * Warzone-edge, never within 2 chunks of another faction's claims,
     * never claimed). The picker is pure (FactionClaimPicker); this is
     * the live layer that supplies the claimed-chunk map and prints
     * the suggestions with the AI's reasoning.
     */
    public function suggestClaims(Main $plugin, Player $player) : void{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou must belong to a faction to claim land."); return; }
        $spawn = $plugin->getFactionTerritory()->warzoneSpawnChunk();
        if($spawn === null){ $player->sendMessage("§cThe warzone world is not loaded — cannot suggest claims right now."); return; }
        $suggestions = FactionClaimPicker::suggest($spawn, $plugin->getFactionTerritory()->claims(), (string)$faction["faction_id"], 3);
        if($suggestions === []){
            $player->sendMessage("§eNo free corner or edge claim found near the warzone — every candidate is taken or inside another faction's buffer. Try §f/f map §eto see the land.");
            return;
        }
        $player->sendMessage("§6CLAIM SUGGESTIONS §7— your AI members scouted the warzone edge:");
        foreach($suggestions as $i => $s){
            $player->sendMessage("§e" . ($i + 1) . ". §fchunk " . $s["chunkX"] . ", " . $s["chunkZ"] . " §8(" . $s["kind"] . ") §7— " . $s["reason"] . ". Stand there and use §f/f claim§7.");
        }
    }

    public function activeBanner(string $factionId, int $now) : ?array{
        $banner = $this->state["banners"][$factionId] ?? null;
        if($banner === null || (int)($banner["expiresAt"] ?? 0) <= $now){ return null; }
        return $banner;
    }

    public function openHelpCalls(string $factionId) : array{
        $out = [];
        foreach($this->state["helpCalls"] as $call){ if((string)($call["factionId"] ?? "") === $factionId && ($call["status"] ?? "") === "open"){ $out[] = $call; } }
        return $out;
    }

    // ---- Recruitment (live) ----

    /**
     * Invite a free agent to the leader's faction. Returns a result
     * array; the caller (command) prints the message. $roll in [0,1)
     * is the acceptance roll — the live layer passes a random roll,
     * tests pass an explicit one.
     */
    public function recruit(Main $plugin, Player $leader, string $agentName, int $wage, bool $gearPromise, float $roll, int $now) : array{
        $faction = $plugin->getDatabase()->getFactionForPlayer($leader->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            return ["ok" => false, "message" => "§cOnly faction leaders and officers can recruit AI members."];
        }
        $agent = null;
        foreach($this->freeAgents() as $candidate){ if(strcasecmp($candidate["name"], $agentName) === 0){ $agent = $candidate; break; } }
        if($agent === null){
            return ["ok" => false, "message" => "§cNo free agent called " . $agentName . " — check /f lff for who is looking."];
        }
        $factionId = (string)$faction["faction_id"];
        $maximum = max(2, (int)$plugin->getConfig()->getNested("factions.maximum-members", 15)) + $plugin->getFactionProgression()->memberLimitBonus($factionId);
        if(count($plugin->getDatabase()->getFactionMembers($factionId)) >= $maximum){
            return ["ok" => false, "message" => "§cYour faction is full — AI members count toward the member limit."];
        }
        $declinedAt = (int)($this->state["declines"][strtolower($agentName)] ?? 0);
        if($now - $declinedAt < self::INVITE_COOLDOWN_SECONDS){
            return ["ok" => false, "message" => "§c" . $agentName . " declined recently — ask again in " . (int)ceil((self::INVITE_COOLDOWN_SECONDS - ($now - $declinedAt)) / 60) . " min."];
        }
        $rep = $plugin->getUnifiedReputation() !== null ? $plugin->getUnifiedReputation()->score($leader->getUniqueId()->toString(), 50, $now) : 50;
        $funds = $plugin->getEconomy()->factionBalance($factionId);
        $friendship = $plugin->getSocialGraph() !== null ? $plugin->getSocialGraph()->friendship($leader->getUniqueId()->toString(), self::aiUuid($agentName)) : 0;
        $score = self::acceptanceScore($agent, $rep, $funds, $wage, $gearPromise, $friendship);
        if(!self::willAccept($score, $roll)){
            $this->state["declines"][strtolower($agentName)] = $now;
            $this->save();
            $plugin->getHistory()->record("ai_recruit_decline", $leader->getName(), $agentName, (string)($faction["name"] ?? ""), "AI member declined a faction invite (score " . $score . ")", 1);
            return ["ok" => false, "message" => "§e" . $agentName . " declined — they want a better offer (higher wage, gear, or a faction with a better reputation)."];
        }
        $uuid = self::aiUuid($agentName);
        $plugin->getDatabase()->touchPlayer($uuid, $agentName);
        $plugin->getDatabase()->addFactionMember($factionId, $uuid, $now);
        $this->state["members"][$uuid] = [
            "uuid" => $uuid, "name" => $agentName, "factionId" => $factionId,
            "leaderUuid" => $leader->getUniqueId()->toString(), "role" => $agent["role"],
            "gearTier" => $agent["gearTier"], "archetype" => $agent["archetype"],
            "playstyle" => $agent["playstyle"] ?? "grinder",
            "loyalty" => self::LOYALTY_DEFAULT, "wage" => max(0, $wage), "gearPromise" => $gearPromise,
            "joinedAt" => $now, "lastPaidAt" => $now, "lastGrindAt" => 0,
            "xp" => 0, "ticketsToday" => 0, "ticketsDay" => (int)($now / 86400),
            "status" => "active", "respondingTo" => null, "requests" => [],
            // Real task + location (truthful "what are you doing /
            // where are you" answers; activityFor() prefers these).
            "task" => "grinding spawners", "location" => "at base",
        ];
        unset($this->state["declines"][strtolower($agentName)]);
        // Pacing start: the new member's vault 1 holds a base,
        // un-enchanted leather version of every special set — no
        // enchanted God Sets on day 1. The climb starts from there.
        $seeded = $plugin->getPlayerVaults()->seedAiVault($uuid, static fn(string $setId) : array => \Network\Core\Gear\CosmicArmorSetService::createLeatherBasePieces($setId));
        $this->save();
        $plugin->getHistory()->record("ai_recruit", $leader->getName(), $agentName, (string)($faction["name"] ?? ""), "AI member joined the faction (" . $agent["role"] . ", gear tier " . $agent["gearTier"] . ", " . $agent["archetype"] . ")", 2);
        $leader->sendMessage("§a" . $agentName . " joined your faction as " . $agent["role"] . " (gear tier " . $agent["gearTier"] . ", " . $agent["archetype"] . ", " . ($agent["playstyle"] ?? "grinder") . "). They will grind and make gear for you." . ($seeded > 0 ? " Their vault starts with " . $seeded . " un-enchanted leather set pieces — the climb starts from there." : ""));
        return ["ok" => true, "message" => "§a" . $agentName . " joined."];
    }

    /** Leader kicks an AI member (DB row + service state; name freed to the pool). */
    public function kickAi(Main $plugin, Player $leader, string $name) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($leader->getUniqueId()->toString());
        if($faction === null || ($faction["role"] ?? "") !== "leader"){ $leader->sendMessage("§cOnly the faction leader can kick members."); return false; }
        $member = $this->memberByName((string)$faction["faction_id"], $name);
        if($member === null){ return false; }
        $plugin->getDatabase()->removeFactionMember((string)$member["uuid"]);
        $this->despawnResponder((string)$member["uuid"]);
        unset($this->state["members"][(string)$member["uuid"]]);
        $this->save();
        $plugin->getHistory()->record("ai_kick", $leader->getName(), $name, (string)($faction["name"] ?? ""), "AI member kicked from the faction", 2);
        $leader->sendMessage("§aRemoved AI member §f" . $name . " §afrom your faction.");
        return true;
    }

    /** Leader promotes/demotes an AI member (DB role member/officer, same as players). */
    public function promoteAi(Main $plugin, Player $leader, string $name, bool $promote) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($leader->getUniqueId()->toString());
        if($faction === null || ($faction["role"] ?? "") !== "leader"){ $leader->sendMessage("§cOnly the faction leader can promote members."); return false; }
        $member = $this->memberByName((string)$faction["faction_id"], $name);
        if($member === null){ return false; }
        $role = $promote ? "officer" : "member";
        if(!$plugin->getDatabase()->setFactionMemberRole((string)$faction["faction_id"], (string)$member["uuid"], $role)){ return false; }
        $leader->sendMessage("§aAI member §f" . $name . " §ais now " . $role . ".");
        return true;
    }

    /** Leader hands the item in hand to an AI member: gear tier +1 (max 5), loyalty +8. */
    public function giveGear(Main $plugin, Player $leader, string $name) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($leader->getUniqueId()->toString());
        if($faction === null){ $leader->sendMessage("§cYou must belong to a faction."); return false; }
        $member = $this->memberByName((string)$faction["faction_id"], $name);
        if($member === null){ $leader->sendMessage("§cNo AI member called " . $name . " in your faction."); return false; }
        $item = $leader->getInventory()->getItemInHand();
        if($item->isNull()){ $leader->sendMessage("§cHold the gear you want to give " . $name . "."); return false; }
        $item->setCount(1);
        $leader->getInventory()->removeItem($item);
        $uuid = (string)$member["uuid"];
        $this->state["members"][$uuid]["gearTier"] = min(5, (int)($member["gearTier"] ?? 1) + 1);
        $this->state["members"][$uuid]["loyalty"] = min(100, (int)($member["loyalty"] ?? 70) + 8);
        $this->state["members"][$uuid]["requests"] = array_values(array_filter($this->state["members"][$uuid]["requests"] ?? [], fn($r) => ($r["kind"] ?? "") !== "gear"));
        $this->save();
        $leader->sendMessage("§aYou gave " . $item->getName() . " to " . $name . " — gear tier " . $this->state["members"][$uuid]["gearTier"] . ", loyalty " . $this->state["members"][$uuid]["loyalty"] . ".");
        return true;
    }

    // ---- Grind for the leader (minute tick) ----

    /** Playstyle work-cycle scale: grinders cycle fastest, savers slowest. */
    public static function grindScaleFor(string $playstyle) : float{
        return match($playstyle){
            "grinder"=>0.6,"trader"=>0.85,"spender"=>0.9,"gambler"=>1.1,"eventer"=>1.25,"saver"=>1.6,default=>1.0,
        };
    }

    /**
     * Scheduled work for active AI members in player factions (Stage B).
     * Called every 5s from Main::tickChunk2; each member has their OWN
     * persistent AiScheduleService slot (member:<uuid>/member_grind,
     * playstyle-scaled), so members never all grind/craft/list on the
     * same tick and a restart/login never replays a backlog. Per due
     * member: gather into the faction's
     * production stockpile (simulated unless the leader is nearby —
     * physicalGather needs a visible block break, so far-away members
     * use simulatedGather, same split as AiPhysicalService), then
     * craft the best affordable recipe — godset pieces first — and
     * queue the result for the leader (delivery) or list the rest on
     * /ah with proceeds to the faction bank. Loyalty under the refuse
     * line means the member refuses to work.
     */
    public function grindTick(Main $plugin, int $now) : array{
        $production = $plugin->getAiProduction();
        $physical = $plugin->getAiPhysical();
        if($production === null || $physical === null){ return ["ground" => 0, "produced" => 0, "delivered" => 0, "listed" => 0]; }
        $stats = ["ground" => 0, "produced" => 0, "delivered" => 0, "listed" => 0];
        foreach($this->state["members"] as $uuid => $member){
            if(($member["status"] ?? "active") !== "active"){ continue; }
            $factionId = (string)($member["factionId"] ?? "");
            if($factionId === ""){ continue; }
            if((int)($member["loyalty"] ?? 70) < self::LOYALTY_REFUSE_LINE){ continue; }
            // Own staggered slot, not the shared housekeeping minute.
            if(!$plugin->getAiSchedule()->claim("member:" . $uuid, "member_grind", $now, 0.0,
                self::grindScaleFor((string)($member["playstyle"] ?? "grinder")))){ continue; }
            // Wages: due weekly from the faction bank. Paid: loyalty +5.
            // Unpaid (bank short): loyalty -10 and a money request.
            if($now - (int)($member["lastPaidAt"] ?? $now) >= self::WAGE_INTERVAL_SECONDS){
                $wage = (int)($member["wage"] ?? self::DEFAULT_WAGE);
                if($wage > 0 && $plugin->getEconomy()->debitFactionBankById($factionId, $wage, "AI member wage: " . $member["name"])){
                    $this->state["members"][$uuid]["loyalty"] = min(100, (int)($member["loyalty"] ?? 70) + 5);
                    $this->state["members"][$uuid]["lastPaidAt"] = $now;
                }else{
                    $this->state["members"][$uuid]["loyalty"] = max(0, (int)($member["loyalty"] ?? 70) - 10);
                    $this->state["members"][$uuid]["lastPaidAt"] = $now;
                    $this->addRequest($uuid, "money", "Needs their wage ($" . number_format($wage) . ") — the faction bank is short.", $now);
                }
            }
            // Gather (Checkpoint 2.1 honesty fix): "physical" credit
            // requires a REAL spawned responder entity for this member
            // in the world. Before, leader merely being online passed
            // blockBroken=true/isVisible=true with no entity and no
            // block — fictional physical work. Everyone else gathers
            // simulated: bounded, recorded as simulated, same stockpile.
            $leader = $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)($member["leaderUuid"] ?? "")));
            $entity = $this->responders[$uuid] ?? null;
            $physicalWork = $entity !== null && !$entity->isClosed() && $entity->isAlive()
                && $leader instanceof Player && $leader->isConnected()
                && $entity->getWorld() === $leader->getWorld();
            $resources = ["diamond_ore", "iron_ore", "gold_ore"];
            $resource = $resources[abs(crc32($uuid . "|" . (int)($now / 60))) % count($resources)];
            if($physicalWork){
                $node = AiPhysicalService::pickNodeForGather(abs(crc32($uuid)) + (int)($now / 60));
                $physical->physicalGather($factionId, $uuid, $node, "warzone", true, true, $now);
            }else{
                $physical->simulatedGather($factionId, $resource, 4, "warzone", $now);
            }
            $stats["ground"]++;
            $this->state["members"][$uuid]["lastGrindAt"] = $now;
            // Idle members rotate their visible activity (truthful
            // "what are you doing" answers); members on an errand keep
            // their job task and location.
            if(!$this->hasOpenErrand($uuid)){
                $this->state["members"][$uuid]["task"] = self::roleActivityFor($member, $now);
                if(($member["location"] ?? "") === ""){ $this->state["members"][$uuid]["location"] = "at base"; }
            }
            // Craft: godset pieces first (what the leader needs), then
            // weapons/armour. Godset + weapons are DELIVERED to the
            // leader; the rest is sold on /ah for the faction bank.
            $produced = null; $recipeUsed = "";
            foreach(["godset_piece", "forge_chestplate", "forge_sword", "forge_helmet"] as $recipe){
                $produced = $physical->craftBy($factionId, $uuid, $recipe, 1, $now);
                if($produced !== null){ $recipeUsed = $recipe; break; }
            }
            if($produced === null){ continue; }
            // craftBy() returns a LIST of single-item records (see
            // AiProductionService::craftItem); the first is this run's.
            $record = $produced[0] ?? null;
            if(!is_array($record)){ continue; }
            $stats["produced"]++;
            $itemName = (string)($record["item"] ?? "");
            if($itemName === ""){ continue; }
            $keep = in_array($recipeUsed, ["godset_piece", "forge_sword", "forge_chestplate"], true);
            if($keep){
                // Kept gear goes into the FACTION GEAR CHEST (the shared
                // storage at /f home — the leader takes it from /f chest
                // or the real chest block). Only when the chest is full
                // does it fall back to the delivery queue (/f ai collect).
                $item = self::itemForProduced($itemName, 1);
                // Gear memory: the set is registered with the enchants
                // its maker chose for its role, and the item carries the
                // gearSetId NBT tag so real fights in it are recorded
                // against it (KillFeedListener). The maker's role picks
                // the archetype: attacker→damage, defender/engineer→tank,
                // archer/scout→ranger.
                $productionId = (string)($record["productionId"] ?? "");
                $role = match((string)($member["role"] ?? "attacker")){
                    "defender", "engineer" => "tank",
                    "archer", "scout" => "ranger",
                    default => "damage",
                };
                $memory = $plugin->getGearMemory();
                if($productionId !== "" && $memory !== null){
                    $memory->registerSet($productionId, GearMemoryService::recommendedEnchants($role), (string)($member["name"] ?? ""), $now, (int)($member["gearTier"] ?? 1));
                }
                if($item !== null && $productionId !== ""){
                    $tag = $item->getNamedTag();
                    $tag->setString("gearSetId", $productionId);
                }
                $chest = $plugin->getFactionGearChest();
                if($item !== null && $chest !== null && $chest->deposit($factionId, $item)){
                    $chest->ensureChestBlock($plugin, $factionId);
                    $stats["delivered"]++;
                    // Faction-chat sale: the maker announces the set with
                    // real data (role, enchants, fight record so far) and
                    // offers it to the faction first. The chat-intent
                    // layer (AiChatService) handles the leader's reply.
                    $this->announceMadeSet($plugin, $factionId, (string)($member["name"] ?? ""), $itemName, $role, $productionId, $now);
                }else{
                    $this->state["deliveries"][$factionId][] = ["item" => $itemName, "count" => 1, "by" => (string)($member["name"] ?? ""), "at" => $now, "productionId" => $productionId];
                    $stats["delivered"]++;
                }
            }else{
                $item = self::itemForProduced($itemName, 1);
                if($item !== null){
                    $value = (int)($record["baseValue"] ?? 0);
                    $faction = $plugin->getDatabase()->getFactionById($factionId);
                    $listedId = $plugin->getAuctionHouse()->listForFaction($factionId, (string)($faction["name"] ?? $factionId), $item, max(1, (int)round($value * 1.5)));
                    if($listedId !== null){
                        $stats["listed"]++;
                    }else{
                        // AH pacing/cap denied the listing: the crafted
                        // item is kept, never vaporised.
                        $chest = $plugin->getFactionGearChest();
                        if($chest === null || !$chest->deposit($factionId, $item)){
                            $this->state["deliveries"][$factionId][] = ["item" => $itemName, "count" => 1, "by" => (string)($member["name"] ?? ""), "at" => $now, "productionId" => (string)($record["productionId"] ?? "")];
                        }
                        $stats["delivered"]++;
                    }
                }
            }
            // Playstyle shaping (2026-12-11 personalities steer) + the
            // climb: banked XP buys real books at the Enchanter's price,
            // applied with the same lottery players get. Savers never
            // spend; eventers spend their minutes at events instead.
            $this->playstyleTick($plugin, $uuid, $member, $factionId, $now, $stats);
        }
        // Gear jobs + chat errands advance about once a minute on
        // their own persisted gate (this method now fires every 5s
        // for member scheduling; jobs/errands keep minute pacing and
        // never catch up after offline time).
        if($now - (int)($this->state["lastJobErrandTick"] ?? 0) >= 60){
            $this->state["lastJobErrandTick"] = $now;
            $this->jobTick($plugin, $now);
            $this->errandTick($plugin, $now);
        }
        $this->save();
        return $stats;
    }

    /**
     * One member's playstyle for one minute + their climb step.
     * XP is the climb currency: grinding earns 100 XP (grinders 200 —
     * they double-gather; eventers 50, they spend the minute at an
     * event instead). The climb buys ONE book per tick at most (traders
     * and spenders try twice — they buy more), of the highest tier the
     * member can afford, and applies it to their least-enchanted vault
     * leather piece with the SAME lottery players get (random enchant
     * in the tier, level 1..max, success 45–100, destroy 0–25 — the
     * redeem() lottery, via the codec + CosmicEnchantApplyOutcome).
     * Success writes the enchant onto the piece and updates its gear
     * memory; destroy removes the piece from the vault. Gamblers and
     * spenders also buy jackpot tickets, bounded to 2/day from the
     * faction bank. Savers spend nothing at all.
     */
    private function playstyleTick(Main $plugin, string $uuid, array $member, string $factionId, int $now, array &$stats) : void{
        $playstyle = (string)($member["playstyle"] ?? "grinder");
        $xp = (int)($member["xp"] ?? 0);
        $xp += match($playstyle){
            "grinder" => 200,
            "eventer" => 50,
            default => 100,
        };
        $this->state["members"][$uuid]["xp"] = $xp;
        if($playstyle === "saver"){
            // Savers stack money and XP and never spend — nothing more to do.
            return;
        }
        $day = (int)($now / 86400);
        if((int)($member["ticketsDay"] ?? 0) !== $day){
            $this->state["members"][$uuid]["ticketsToday"] = 0;
            $this->state["members"][$uuid]["ticketsDay"] = $day;
        }
        if(in_array($playstyle, ["gambler", "spender"], true) && (int)($member["ticketsToday"] ?? 0) < 2){
            $jackpot = $plugin->getJackpot();
            if($jackpot !== null){
                $faction = $plugin->getDatabase()->getFactionById($factionId);
                $result = $jackpot->buyFactionTickets($factionId, (string)($faction["name"] ?? $factionId), 1);
                if(($result["ok"] ?? false) === true){
                    $this->state["members"][$uuid]["ticketsToday"] = (int)($member["ticketsToday"] ?? 0) + 1;
                }
            }
        }
        $attempts = in_array($playstyle, ["trader", "spender"], true) ? 2 : 1;
        for($i = 0; $i < $attempts; $i++){
            if(!$this->climbStep($plugin, $uuid, $member, $now)){ break; }
            $member = $this->state["members"][$uuid];
        }
    }

    /**
     * One climb step: spend banked XP on the best affordable book tier
     * and apply it to the member's least-enchanted vault leather piece.
     * Returns false when the member cannot afford any book (or has no
     * piece left to enchant) so the caller stops trying.
     */
    private function climbStep(Main $plugin, string $uuid, array $member, int $now) : bool{
        $xp = (int)($member["xp"] ?? 0);
        $vaults = $plugin->getPlayerVaults();
        $target = null;
        foreach([1, 2] as $vaultNumber){
            foreach($vaults->contents($uuid, $vaultNumber) as $slot => $piece){
                $enchants = \Network\Core\Enchantments\CosmicEnchantItemCodec::readItem($piece);
                if($target === null || count($enchants) < count($target["enchants"])){
                    $target = ["vault" => $vaultNumber, "slot" => $slot, "item" => $piece, "enchants" => $enchants];
                }
            }
        }
        if($target === null){ return false; }
        $kind = self::itemKind($target["item"]);
        $catalog = $plugin->getCosmicCatalog();
        // The AI knows all 230 enchants (EnchantmentKnowledge): it aims
        // for the canonical god set for THIS piece — bow enchants never
        // go on armour, sword enchants never on a bow — and it never
        // skips a heroic prerequisite. The pool below is filtered the
        // same way: slot fit + prerequisite, so a random pick can never
        // produce an illegal apply.
        $tiers = ["simple", "unique", "elite", "ultimate", "legendary", "soul", "heroic", "mastery"];
        $definition = null;
        $tier = null;
        $next = \Network\Core\Enchantments\EnchantmentKnowledge::nextMissing($kind, $target["enchants"]);
        if($next !== null){
            $nextDef = $plugin->getEnchantments()->get($next);
            if($nextDef !== null && \Network\Core\Enchantments\CosmicEnchantService::bookCostXp($nextDef->tier->value) <= $xp){
                $check = \Network\Core\Enchantments\EnchantmentKnowledge::canApply($target["enchants"], $next, (int)($nextDef->maximumLevel), (string)($catalog[$next]["slot"] ?? ""), $kind);
                if($check["ok"]){ $definition = $nextDef; $tier = $nextDef->tier->value; }
            }
        }
        if($definition === null){
            foreach(array_reverse($tiers) as $candidate){
                $cost = \Network\Core\Enchantments\CosmicEnchantService::bookCostXp($candidate);
                if($cost <= 0 || $xp < $cost){ continue; }
                $pool = [];
                foreach($plugin->getEnchantments()->all() as $candidateDef){
                    if($candidateDef->tier->value !== $candidate || $candidateDef->referenceOnly){ continue; }
                    $check = \Network\Core\Enchantments\EnchantmentKnowledge::canApply($target["enchants"], $candidateDef->id, 1, (string)($catalog[$candidateDef->id]["slot"] ?? ""), $kind);
                    if($check["ok"]){ $pool[] = $candidateDef; }
                }
                if($pool !== []){ $tier = $candidate; $definition = $pool[array_rand($pool)]; break; }
            }
        }
        if($definition === null || $tier === null){ return false; }
        $cost = \Network\Core\Enchantments\CosmicEnchantService::bookCostXp($tier);
        $this->state["members"][$uuid]["xp"] = $xp - $cost;
        // The redeem lottery: a random enchantment of the tier, level
        // 1..max, success 45–100, destroy 0–25 — exactly the spread
        // players get from redeem(). Reference-only definitions are
        // not buyable.
        $level = random_int(1, max(1, $definition->maximumLevel));
        $success = random_int(45, 100);
        $destroy = random_int(0, 25);
        $outcome = \Network\Core\Enchantments\CosmicEnchantApplyOutcome::resolve($success, $destroy, random_int(1, 100), random_int(1, 100), 0.0, 0.0, false);
        if($outcome === \Network\Core\Enchantments\CosmicEnchantApplyOutcome::DESTROYED){
            $vaults->clearSlot($uuid, $target["vault"], $target["slot"]);
            $this->state["members"][$uuid]["lastClimb"] = ["at" => $now, "tier" => $tier, "enchant" => $definition->id, "outcome" => "destroyed"];
            return true;
        }
        if($outcome !== \Network\Core\Enchantments\CosmicEnchantApplyOutcome::SUCCESS){
            $this->state["members"][$uuid]["lastClimb"] = ["at" => $now, "tier" => $tier, "enchant" => $definition->id, "outcome" => "failed_survived"];
            return true;
        }
        $enchants = $target["enchants"];
        // Wiki §1.3: applying a heroic enchantment removes its base.
        $requirement = \Network\Core\Enchantments\CosmicEnchantItemCodec::heroicBase($definition->id);
        if($requirement !== null){ unset($enchants[$requirement[0]]); }
        $enchants[$definition->id] = max((int)($enchants[$definition->id] ?? 0), $level);
        $piece = \Network\Core\Enchantments\CosmicEnchantItemCodec::writeItem($target["item"], $enchants, [$definition->id => $tier]);
        $piece = \Network\Core\Enchantments\CosmicEnchantItemCodec::setForgedBy($piece, (string)($member["name"] ?? "AI"));
        $vaults->setItem($uuid, $target["vault"], $target["slot"], $piece);
        // A completed canonical god set is god-gear gossip (same hook
        // as the player's apply path): word spreads with real facts.
        if(\Network\Core\Enchantments\EnchantmentKnowledge::nextMissing($kind, $enchants) === null && \Network\Core\Enchantments\EnchantmentKnowledge::targetFor($kind) !== []){
            $itemDesc = ($kind === "bow" ? "god bow" : $kind . " god set");
            $souls = \Network\Core\Enchantments\CosmicEnchantItemCodec::soulsHarvested($piece);
            $plugin->getSocialGraph()?->recordGodGear((string)($member["name"] ?? "AI"), $itemDesc, $souls, $souls, $now);
        }
        $setId = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($piece);
        if($setId !== null){ $plugin->getGearMemory()?->addEnchantsToSet($setId, [$definition->id]); }
        $this->state["members"][$uuid]["lastClimb"] = ["at" => $now, "tier" => $tier, "enchant" => $definition->id, "outcome" => "success"];
        return true;
    }

    /** Item kind for slot rules — same mapping as CosmicEnchantService::itemKind (kept in sync with it). */
    private static function itemKind(Item $item) : string{
        if($item instanceof \pocketmine\item\Armor){
            return match($item->getArmorSlot()){
                \pocketmine\inventory\ArmorInventory::SLOT_HEAD => "helmet",
                \pocketmine\inventory\ArmorInventory::SLOT_CHEST => "chestplate",
                \pocketmine\inventory\ArmorInventory::SLOT_LEGS => "leggings",
                \pocketmine\inventory\ArmorInventory::SLOT_FEET => "boots",
                default => "armor",
            };
        }
        if($item instanceof \pocketmine\item\Sword){ return "sword"; }
        if($item instanceof \pocketmine\item\Axe){ return "axe"; }
        if($item instanceof \pocketmine\item\Bow){ return "bow"; }
        if($item instanceof \pocketmine\item\Pickaxe){ return "pickaxe"; }
        if($item instanceof \pocketmine\item\Hoe){ return "hoe"; }
        if($item instanceof \pocketmine\item\Shovel){ return "shovel"; }
        if($item instanceof \pocketmine\item\Tool){ return "tool"; }
        return "other";
    }

    private function addRequest(string $uuid, string $kind, string $detail, int $now) : void{
        $requests = $this->state["members"][$uuid]["requests"] ?? [];
        foreach($requests as $r){ if(($r["kind"] ?? "") === $kind){ return; } }
        $requests[] = ["kind" => $kind, "detail" => $detail, "at" => $now];
        $this->state["members"][$uuid]["requests"] = $requests;
    }

    /**
     * Faction-chat gear request (Shaakir 2026-12-11 23:25 GMT): "hey can
     * someone make me a very strong attacking set, engineer or dragon".
     * Whoever has the most resources at the time volunteers — resource
     * score = banked XP + 2000 per piece of the requested set already
     * in their vault (any set piece when no set was named) — and builds
     * it for real with real books (jobTick). When ready the set goes
     * into the faction gear chest and the leader is told in faction
     * chat. Returns false when there is no faction, no members, or a
     * job is already open.
     */
    public function requestGear(Main $plugin, Player $player, string $setId, string $role) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou must belong to a faction to ask for gear."); return false; }
        $factionId = (string)$faction["faction_id"];
        foreach($this->state["jobs"][$factionId] ?? [] as $job){
            if(($job["status"] ?? "") === "building"){ $player->sendMessage("§cThere's already a gear job open — " . ($job["volunteerName"] ?? "an AI member") . " is building it."); return false; }
        }
        $members = $this->membersOf($factionId);
        if($members === []){ $player->sendMessage("§cNo AI members in your faction to take the job yet — recruit one first."); return false; }
        $vaults = $plugin->getPlayerVaults();
        $best = null; $bestScore = -1;
        foreach($members as $member){
            $uuid = (string)($member["uuid"] ?? "");
            if($uuid === ""){ continue; }
            $pieces = 0;
            foreach([1, 2] as $vaultNumber){
                foreach($vaults->contents($uuid, $vaultNumber) as $piece){
                    $set = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($piece);
                    if($set !== null && ($setId === "" || $set === $setId)){ $pieces++; }
                }
            }
            $score = (int)($member["xp"] ?? 0) + 2000 * $pieces;
            if($score > $bestScore){ $bestScore = $score; $best = $member; }
        }
        if($best === null){ return false; }
        $this->state["jobs"][$factionId][] = [
            "id" => "job_" . $factionId . "_" . time(),
            "requester" => $player->getUniqueId()->toString(),
            "requesterName" => $player->getName(),
            "set" => $setId, "role" => $role, "status" => "building",
            "volunteer" => (string)($best["uuid"] ?? ""),
            "volunteerName" => (string)($best["name"] ?? "AI"),
            "at" => time(),
        ];
        $this->save();
        $setName = $setId !== "" ? ucwords(str_replace("_", " ", $setId)) : "god";
        $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . (string)($best["name"] ?? "AI") . " §7» yeah I'll take on that job — a §f" . $setName . " " . $role . " set §7for §f" . $player->getName() . "§7. Give me a bit, I'll build it with real books.");
        return true;
    }

    /** Open gear jobs for a faction (used by tests + the job tick). */
    public function jobsFor(string $factionId) : array{
        return $this->state["jobs"][$factionId] ?? [];
    }

    /**
     * Advance open gear jobs: the volunteer climbs, and when four
     * pieces of the requested set (each with at least one role
     * enchant) are ready in their vault, they go into the faction gear
     * chest and the leader is told in faction chat + directly. If the
     * chest is full the pieces stay in the vault and the job waits.
     */
    public function jobTick(Main $plugin, int $now) : void{
        $vaults = $plugin->getPlayerVaults();
        $chest = $plugin->getFactionGearChest();
        foreach($this->state["jobs"] ?? [] as $factionId => $jobs){
            foreach($jobs as $index => $job){
                if(($job["status"] ?? "") !== "building"){ continue; }
                $volunteerUuid = (string)($job["volunteer"] ?? "");
                $member = $this->state["members"][$volunteerUuid] ?? null;
                if(!is_array($member)){ continue; }
                $this->climbStep($plugin, $volunteerUuid, $member, $now);
                $setId = (string)($job["set"] ?? "");
                $role = (string)($job["role"] ?? "damage");
                $wanted = GearMemoryService::recommendedEnchants($role);
                $bySet = [];
                foreach([1, 2] as $vaultNumber){
                    foreach($vaults->contents($volunteerUuid, $vaultNumber) as $slot => $piece){
                        $set = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($piece);
                        if($set === null || ($setId !== "" && $set !== $setId)){ continue; }
                        $enchants = \Network\Core\Enchantments\CosmicEnchantItemCodec::readItem($piece);
                        if($enchants === []){ continue; }
                        if($wanted !== [] && count(array_intersect(array_keys($enchants), $wanted)) === 0){ continue; }
                        $bySet[$set][] = ["vault" => $vaultNumber, "slot" => $slot, "item" => $piece];
                    }
                }
                $ready = null;
                foreach($bySet as $pieces){
                    if(count($pieces) >= 4){ $ready = array_slice($pieces, 0, 4); break; }
                }
                if($ready === null){ continue; }
                $deposited = 0;
                foreach($ready as $piece){
                    if($chest !== null && $chest->deposit($factionId, $piece["item"])){
                        $vaults->clearSlot($volunteerUuid, $piece["vault"], $piece["slot"]);
                        $deposited++;
                    }
                }
                if($deposited < 4){ continue; }
                $this->state["jobs"][$factionId][$index]["status"] = "done";
                $this->state["jobs"][$factionId][$index]["doneAt"] = $now;
                $this->save();
                $setName = $setId !== "" ? ucwords(str_replace("_", " ", $setId)) : "god";
                $volunteerName = (string)($job["volunteerName"] ?? "AI");
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $volunteerName . " §7» it's ready — your §f" . $setName . " " . $role . " set §7is in the faction chest, come grab it from §f/f chest§7.");
                $requesterUuid = (string)($job["requester"] ?? "");
                if($requesterUuid !== ""){
                    $requester = $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($requesterUuid));
                    if($requester instanceof Player && $requester->isConnected()){
                        $requester->sendMessage("§a" . $volunteerName . " finished your " . $setName . " " . $role . " set — it's in the faction chest (/f chest).");
                    }
                }
            }
        }
    }

    // ------------------------------------------------------------ errands ---
    /**
     * Faction-chat errands (Shaakir 2026-12-11 23:30 GMT): the leader
     * talks like a normal human — "go get koth", "meet me at spawn and
     * drop me the traveler set", "come help me", "go gank X", "what
     * are you doing" — and a REAL member does it. Travel is simulated
     * by distance (no fake instant teleport into combat — the 5s
     * /f assist banner is the only fast travel, and only for help
     * calls); the member's real entity spawns at the destination when
     * a player is near, and the outcome is a real item / real event
     * hold / real fight, never a chat message pretending it happened.
     * Travel seconds are a plugin decision (base → Warzone ~2 min,
     * base → spawn ~1 min); the member says what it is doing in
     * faction chat so the leader can SEE it happening.
     */
    public const ERRAND_TRAVEL_SECONDS = ["koth" => 120, "lms" => 120, "envoy" => 90, "meet" => 60, "help" => 30, "gank" => 120, "return" => 60];

    public static function travelSeconds(string $kind) : int{
        return self::ERRAND_TRAVEL_SECONDS[strtolower(trim($kind))] ?? 60;
    }

    /** Free for an errand: active, loyal enough, not already on one. Pure. */
    public static function isFreeForErrand(array $member, bool $hasOpenErrand) : bool{
        if(($member["status"] ?? "active") !== "active"){ return false; }
        if((int)($member["loyalty"] ?? 70) < self::LOYALTY_FREE_LINE){ return false; }
        if($hasOpenErrand){ return false; }
        return true;
    }

    private function hasOpenErrand(string $uuid) : bool{
        foreach($this->state["errands"] ?? [] as $errand){
            if((string)($errand["memberUuid"] ?? "") === $uuid && in_array((string)($errand["status"] ?? ""), ["travelling", "doing"], true)){ return true; }
        }
        return false;
    }

    /** Public read of hasOpenErrand (used by the gank decision in AiChatService). */
    public function hasOpenErrandPublic(string $uuid) : bool{
        return $this->hasOpenErrand($uuid);
    }

    /** Open errands for a faction (used by tests + the tick). */
    public function errandsFor(string $factionId) : array{
        $out = [];
        foreach($this->state["errands"] ?? [] as $errand){
            if((string)($errand["factionId"] ?? "") === $factionId){ $out[] = $errand; }
        }
        return $out;
    }

    /**
     * Assign a chat errand to the best-placed free member (highest gear
     * tier, then loyalty). Returns ["ok" => bool, "reason" => string,
     * "member" => ?string]. A member who cannot do it is never assigned
     * — the reason goes to faction chat honestly instead of faking it.
     * $target: event name, item/set name (meet/drop), player/faction
     * name (gank), or "" for help/return.
     */
    public function assignErrand(Main $plugin, Player $player, string $kind, string $target, int $now) : array{
        $kind = strtolower(trim($kind));
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ return ["ok" => false, "reason" => "You must belong to a faction.", "member" => null]; }
        $factionId = (string)$faction["faction_id"];
        $members = $this->membersOf($factionId);
        if($members === []){ return ["ok" => false, "reason" => "No AI members in your faction yet — recruit one first.", "member" => null]; }
        // Meet/drop needs a member who actually HAS the item.
        $holder = null;
        if($kind === "meet" && $target !== ""){
            $holder = $this->findMemberWithItem($plugin, $members, $target);
            if($holder === null){ return ["ok" => false, "reason" => "Nobody in the faction has a " . $target . " to drop you — not yet.", "member" => null]; }
            $members = [$holder];
        }
        $free = [];
        foreach($members as $member){
            $uuid = (string)($member["uuid"] ?? "");
            if($uuid === ""){ continue; }
            if(!self::isFreeForErrand($member, $this->hasOpenErrand($uuid))){ continue; }
            if(in_array($kind, ["koth", "lms", "envoy", "gank"], true) && (int)($member["gearTier"] ?? 1) < 2){
                continue; // Under-geared for a fight/event: stays, says why below.
            }
            $free[] = $member;
        }
        if($free === []){
            $reason = in_array($kind, ["koth", "lms", "envoy", "gank"], true)
                ? "Nobody can go — everyone's either busy, under-geared for that fight, or too low loyalty to leave base."
                : "Nobody's free right now — everyone's busy or too low loyalty to leave what they're doing.";
            return ["ok" => false, "reason" => $reason, "member" => null];
        }
        usort($free, static fn(array $a, array $b) : int => ((int)($b["gearTier"] ?? 1) <=> (int)($a["gearTier"] ?? 1)) ?: ((int)($b["loyalty"] ?? 70) <=> (int)($a["loyalty"] ?? 70)));
        $member = $free[0];
        $uuid = (string)($member["uuid"] ?? "");
        $name = (string)($member["name"] ?? "AI");
        $dest = match($kind){
            "koth" => "KOTH", "lms" => "LMS", "envoy" => "the envoy drop",
            "meet" => "spawn", "gank" => "the Warzone to gank " . $target,
            "return" => "base", default => $target,
        };
        $task = match($kind){
            "koth" => "going to KOTH", "lms" => "going to LMS", "envoy" => "going to the envoy drop",
            "meet" => "going to spawn to meet you", "gank" => "going to gank " . $target,
            "return" => "coming back to base", default => "on an errand",
        };
        $this->state["errands"][] = [
            "id" => "errand_" . $factionId . "_" . $now . "_" . count($this->state["errands"] ?? []),
            "kind" => $kind, "target" => $target, "factionId" => $factionId,
            "memberUuid" => $uuid, "memberName" => $name,
            "status" => "travelling", "at" => $now, "arriveAt" => $now + self::travelSeconds($kind),
            "requester" => $player->getUniqueId()->toString(), "requesterName" => $player->getName(),
        ];
        $this->state["members"][$uuid]["task"] = $task;
        $this->state["members"][$uuid]["location"] = "travelling to " . $dest;
        $this->save();
        $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» on my way to §f" . $dest . "§7 — give me a sec, I'm travelling there for real.");
        return ["ok" => true, "reason" => "", "member" => $name];
    }

    /** The member (if any) whose vault holds an item matching $target (set id or item name words). */
    private function findMemberWithItem(Main $plugin, array $members, string $target) : ?array{
        $vaults = $plugin->getPlayerVaults();
        $kind = \Network\Core\Factions\AiChatService::matchItemKind($target);
        $words = array_filter(explode(" ", strtolower(trim($target))));
        foreach($members as $member){
            $uuid = (string)($member["uuid"] ?? "");
            if($uuid === ""){ continue; }
            foreach([1, 2] as $vaultNumber){
                foreach($vaults->contents($uuid, $vaultNumber) as $piece){
                    $set = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($piece);
                    if($set !== null && ($set === $kind || in_array($set, $words, true))){ return $member; }
                    $name = strtolower($piece->getName());
                    $hits = 0;
                    foreach($words as $word){ if(str_contains($name, $word)){ $hits++; } }
                    if($hits > 0 && $hits === count($words)){ return $member; }
                }
            }
        }
        return null;
    }

    /**
     * Advance errands (minute tick): arrivals do the real thing.
     * KOTH: the member's real entity spawns at the beacon and holds it
     * through the campaign's contender registry (5-min hold rule).
     * LMS: the member enters the arena and fights the holder (the LMS
     * service is player-only for timers — AI contest by fighting, a
     * recorded service limit). Envoy: the member loots the nearest
     * live envoy chest through the campaign (points + XP + a random
     * book into their vault). Meet: the item really changes hands
     * (player inventory, or the faction chest when the player is not
     * there). Gank: the member fights in the Warzone (derp/skirmish
     * systems pick it up). Return: back at base.
     */
    public function errandTick(Main $plugin, int $now) : void{
        foreach($this->state["errands"] ?? [] as $index => $errand){
            $status = (string)($errand["status"] ?? "");
            if(!in_array($status, ["travelling", "doing"], true)){ continue; }
            $uuid = (string)($errand["memberUuid"] ?? "");
            $factionId = (string)($errand["factionId"] ?? "");
            $kind = (string)($errand["kind"] ?? "");
            $member = $this->state["members"][$uuid] ?? null;
            if(!is_array($member)){ $this->state["errands"][$index]["status"] = "failed"; continue; }
            if($status === "travelling" && $now < (int)($errand["arriveAt"] ?? $now)){ continue; }
            if($status === "travelling"){ $this->arriveErrand($plugin, $errand, $index, $now); continue; }
            // Doing: KOTH members keep holding while the event is live;
            // gankers fight for up to 10 minutes, then come home.
            if($kind === "koth"){
                $campaign = $plugin->getFactionCampaign();
                if($campaign->isKothActive() && !isset($this->responders[$uuid])){
                    $this->spawnErrandNpc($plugin, $uuid, $member, $campaign->kothPosition());
                    if(isset($this->responders[$uuid])){ $campaign->registerKothContender($factionId, $this->responders[$uuid]); }
                }
                continue;
            }
            if($kind === "gank" && $now - (int)($errand["at"] ?? $now) > 600){
                $this->finishErrand($plugin, $errand, $index, $now, "back at base");
            }
        }
        $this->save();
    }

    /** An errand member arrived: spawn their real entity at the destination and do the thing. */
    private function arriveErrand(Main $plugin, array $errand, int $index, int $now) : void{
        $uuid = (string)($errand["memberUuid"] ?? "");
        $factionId = (string)($errand["factionId"] ?? "");
        $kind = (string)($errand["kind"] ?? "");
        $target = (string)($errand["target"] ?? "");
        $member = $this->state["members"][$uuid] ?? [];
        $name = (string)($errand["memberName"] ?? "AI");
        $campaign = $plugin->getFactionCampaign();
        switch($kind){
            case "koth":
                $pos = $campaign->kothPosition();
                if($pos === null){
                    $this->state["members"][$uuid]["task"] = "waiting at the hill for KOTH";
                    $this->state["members"][$uuid]["location"] = "at the KOTH hill";
                    $this->state["errands"][$index]["status"] = "doing";
                    $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» I'm at the hill — KOTH isn't live yet, I'll hold it when it starts.");
                    return;
                }
                $this->spawnErrandNpc($plugin, $uuid, $member, $pos);
                if(isset($this->responders[$uuid])){ $campaign->registerKothContender($factionId, $this->responders[$uuid]); }
                $this->state["members"][$uuid]["task"] = "holding KOTH";
                $this->state["members"][$uuid]["location"] = "at KOTH";
                $this->state["errands"][$index]["status"] = "doing";
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» I'm on the hill holding KOTH for us — 5 minutes, come back me up if anyone contests.");
                return;
            case "lms":
                $world = $plugin->getServer()->getWorldManager()->getWorldByName((string)($plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone")));
                if($world !== null){
                    $spawn = $world->getSpawnLocation();
                    $this->spawnErrandNpc($plugin, $uuid, $member, ["x" => (int)$spawn->x + 60, "y" => (int)$spawn->y, "z" => (int)$spawn->z, "world" => $world]);
                }
                $this->state["members"][$uuid]["task"] = "fighting in LMS";
                $this->state["members"][$uuid]["location"] = "in the LMS arena";
                $this->state["errands"][$index]["status"] = "doing";
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» I'm in the LMS arena fighting the holder — LMS timers are player-only so I'm contesting by fighting, not by timer.");
                return;
            case "envoy":
                $claimed = $campaign->claimEnvoyForFaction($factionId, $name);
                if($claimed === null){
                    $this->state["errands"][$index]["status"] = "failed";
                    $this->state["members"][$uuid]["task"] = "grinding spawners";
                    $this->state["members"][$uuid]["location"] = "at base";
                    $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» no envoy drop live right now — I went and there's nothing to grab. I'll keep an eye out.");
                    return;
                }
                $book = $this->randomEnvoyBook($plugin);
                if($book !== null){
                    $vaults = $plugin->getPlayerVaults();
                    foreach([1, 2] as $vaultNumber){
                        $contents = $vaults->contents($uuid, $vaultNumber);
                        $free = null;
                        for($slot = 0; $slot < \Network\Core\Player\PlayerVaultService::VAULT_SLOTS; $slot++){ if(!isset($contents[$slot])){ $free = $slot; break; } }
                        if($free !== null){ $vaults->setItem($uuid, $vaultNumber, $free, $book); break; }
                    }
                }
                $this->state["errands"][$index]["status"] = "done";
                $this->state["members"][$uuid]["task"] = "grinding spawners";
                $this->state["members"][$uuid]["location"] = "at base";
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» got the envoy — a §f" . (string)($claimed["tier"] ?? "simple") . " §7drop, looted it before anyone else. The book's in my vault.");
                return;
            case "meet":
                $this->deliverMeetItem($plugin, $errand, $index, $now);
                return;
            case "gank":
                $this->state["members"][$uuid]["task"] = "ganking " . $target . " in the Warzone";
                $this->state["members"][$uuid]["location"] = "in the Warzone";
                $this->state["errands"][$index]["status"] = "doing";
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» I'm in the Warzone hunting §f" . $target . "§7 — if I see them, it's on.");
                return;
            case "return":
                $this->finishErrand($plugin, $errand, $index, $now, "back at base");
                return;
            default:
                $this->state["errands"][$index]["status"] = "done";
                return;
        }
    }

    /** Spawn the member's real Human entity at a destination (only when a player is online in that world). */
    private function spawnErrandNpc(Main $plugin, string $uuid, array $member, ?array $pos) : void{
        if($pos === null || !isset($pos["world"]) || !$pos["world"] instanceof \pocketmine\world\World){ return; }
        $online = false;
        foreach($plugin->getServer()->getOnlinePlayers() as $onlinePlayer){
            if($onlinePlayer->getWorld() === $pos["world"]){ $online = true; break; }
        }
        if(!$online){ return; }
        if(isset($this->responders[$uuid]) && !$this->responders[$uuid]->isClosed()){ return; }
        $skin = \Network\Core\Bots\BotMatchService::createRoleSkin(\Network\Core\Bots\BotMatchService::ROLE_CAPTAIN);
        $npc = new \Network\Core\Bots\BotHuman(new Location((float)$pos["x"] + 0.5, (float)$pos["y"], (float)$pos["z"] + 0.5, $pos["world"], 0.0, 0.0), $skin);
        $npc->setNameTag("§e" . (string)($member["name"] ?? "AI") . " §7[" . (string)($member["role"] ?? "member") . "]");
        $npc->setNameTagAlwaysVisible(true);
        $this->equipTeammate($npc, (int)($member["gearTier"] ?? 1));
        $npc->spawnToAll();
        $this->responders[$uuid] = $npc;
        if(!empty($member["leaderUuid"])){ $this->responderLeader[$uuid] = (string)$member["leaderUuid"]; }
    }

    /** A random book from the envoy drop (same lottery as the Enchanter redeem). */
    private function randomEnvoyBook(Main $plugin) : ?\pocketmine\item\Item{
        $pool = [];
        foreach($plugin->getEnchantments()->all() as $definition){
            if(!$definition->referenceOnly){ $pool[] = $definition; }
        }
        if($pool === []){ return null; }
        $definition = $pool[array_rand($pool)];
        $level = random_int(1, max(1, $definition->maximumLevel));
        return \Network\Core\Enchantments\CosmicEnchantItemCodec::makeBook($definition->id, $level, random_int(45, 100), random_int(0, 25), $definition->name, $definition->tier->value);
    }

    /** Meet errand: the item really changes hands (player inventory, or the faction chest). */
    private function deliverMeetItem(Main $plugin, array $errand, int $index, int $now) : void{
        $uuid = (string)($errand["memberUuid"] ?? "");
        $factionId = (string)($errand["factionId"] ?? "");
        $target = (string)($errand["target"] ?? "");
        $name = (string)($errand["memberName"] ?? "AI");
        $requesterUuid = (string)($errand["requester"] ?? "");
        $vaults = $plugin->getPlayerVaults();
        $found = null;
        foreach([1, 2] as $vaultNumber){
            foreach($vaults->contents($uuid, $vaultNumber) as $slot => $piece){
                $set = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($piece);
                if($set !== null && ($set === \Network\Core\Factions\AiChatService::matchItemKind($target) || in_array($set, array_filter(explode(" ", strtolower(trim($target)))), true))){
                    $found = ["vault" => $vaultNumber, "slot" => $slot, "item" => $piece];
                    break 2;
                }
            }
        }
        $this->state["members"][$uuid]["task"] = "grinding spawners";
        $this->state["members"][$uuid]["location"] = "at base";
        if($found === null){
            $this->state["errands"][$index]["status"] = "failed";
            $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» I got to spawn but I don't have a §f" . $target . " §7on me anymore — someone must have taken it.");
            return;
        }
        $vaults->clearSlot($uuid, $found["vault"], $found["slot"]);
        $item = $found["item"];
        $player = $requesterUuid !== "" ? $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($requesterUuid)) : null;
        if($player instanceof Player && $player->isConnected()){
            $leftovers = $player->getInventory()->addItem($item);
            foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
            $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» here you go — dropped you the §f" . $item->getName() . "§7 at spawn.");
        }else{
            $chest = $plugin->getFactionGearChest();
            if($chest !== null && $chest->deposit($factionId, $item)){
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» you're not at spawn, so I left the §f" . $item->getName() . " §7in the faction chest — grab it from /f chest.");
            }else{
                $vaults->setItem($uuid, $found["vault"], $found["slot"], $item);
                $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» couldn't hand it over — the chest is full and you're not here. Still got it in my vault.");
            }
        }
        $this->state["errands"][$index]["status"] = "done";
    }

    private function finishErrand(Main $plugin, array $errand, int $index, int $now, string $where) : void{
        $uuid = (string)($errand["memberUuid"] ?? "");
        $factionId = (string)($errand["factionId"] ?? "");
        $name = (string)($errand["memberName"] ?? "AI");
        $this->state["errands"][$index]["status"] = "done";
        $this->state["members"][$uuid]["task"] = "grinding spawners";
        $this->state["members"][$uuid]["location"] = "at base";
        $this->despawnResponder($uuid);
        $plugin->getFactionCampaign()->unregisterKothContender($factionId);
        $this->factionChat($plugin, $factionId, "§b[FACTION] §e" . $name . " §7» done — " . $where . ".");
    }

    /**
     * Truthful status answer ("what are you doing" / "where are you"):
     * each member's real current task + real location, from state.
     */
    public function answerStatus(Main $plugin, string $factionId, ?string $memberName) : array{
        $lines = [];
        foreach($this->membersOf($factionId) as $member){
            if($memberName !== null && $memberName !== "" && stripos((string)($member["name"] ?? ""), $memberName) === false){ continue; }
            $lines[] = (string)($member["name"] ?? "AI") . " — " . self::activityFor($member, time()) . ", " . (string)($member["location"] ?? "at base");
        }
        return $lines;
    }

    /** Give the leader everything queued for their faction. Leftovers drop at their feet. */
    public function deliverPending(Main $plugin, Player $leader) : int{
        $faction = $plugin->getDatabase()->getFactionForPlayer($leader->getUniqueId()->toString());
        if($faction === null){ $leader->sendMessage("§cYou must belong to a faction."); return 0; }
        $factionId = (string)$faction["faction_id"];
        $deliveries = $this->state["deliveries"][$factionId] ?? [];
        if($deliveries === []){ $leader->sendMessage("§7No gear waiting from your AI members yet — they deliver after each production run."); return 0; }
        $given = 0;
        foreach($deliveries as $delivery){
            $item = self::itemForProduced((string)($delivery["item"] ?? ""), (int)($delivery["count"] ?? 1));
            if($item === null){ continue; }
            $leftovers = $leader->getInventory()->addItem($item);
            foreach($leftovers as $leftover){ $leader->getWorld()->dropItem($leader->getPosition(), $leftover); }
            $given++;
            $leader->sendMessage("§aYour AI member §f" . ($delivery["by"] ?? "AI") . " §amade you §f" . $item->getName() . "§a.");
        }
        $this->state["deliveries"][$factionId] = [];
        $this->save();
        return $given;
    }

    /** Faction-chat message to every ONLINE member of a faction (not server-wide). */
    public function factionChat(Main $plugin, string $factionId, string $message) : void{
        foreach($plugin->getServer()->getOnlinePlayers() as $online){
            $f = $plugin->getDatabase()->getFactionForPlayer($online->getUniqueId()->toString());
            if($f !== null && (string)($f["faction_id"] ?? "") === $factionId){
                $online->sendMessage($message);
            }
        }
    }

    /** Pending faction-chat sale offers (made sets the maker offered to the faction first). */
    public function pendingOffers(string $factionId) : array{ return $this->state["offers"][$factionId] ?? []; }

    /** Remove an offer (claimed, sold, or expired) — returns it or null. */
    public function takeOffer(string $factionId, int $index) : ?array{
        $offer = $this->state["offers"][$factionId][$index] ?? null;
        if($offer === null){ return null; }
        unset($this->state["offers"][$factionId][$index]);
        $this->state["offers"][$factionId] = array_values($this->state["offers"][$factionId]);
        $this->save();
        return $offer;
    }

    /**
     * The maker announces a finished set in faction chat with REAL data:
     * role, the enchants memory says work for that role, and the set's
     * fight record so far (kills / win rate). The offer is recorded so
     * the chat-intent layer can settle the leader's reply ("yeah me" /
     * "what enchants" / "when did you get it") against the real item.
     */
    public function announceMadeSet(Main $plugin, string $factionId, string $makerName, string $itemName, string $role, string $productionId, int $now) : void{
        $memory = $plugin->getGearMemory();
        $enchants = GearMemoryService::recommendedEnchants($role);
        $stats = $memory !== null && $productionId !== "" ? $memory->roleStats($productionId, $role) : null;
        $fightLine = $stats !== null
            ? (int)$stats["fights"] . " fight(s), " . (int)round($stats["winRate"] * 100) . "% win rate"
            : "untested in a fight yet";
        $this->state["offers"][$factionId][] = [
            "maker" => $makerName, "item" => $itemName, "role" => $role,
            "productionId" => $productionId, "enchants" => $enchants,
            "at" => $now, "price" => null,
        ];
        $this->save();
        $this->factionChat($plugin, $factionId,
            "§b[FACTION] §e" . $makerName . " §7just made a crazy §f" . $role . " §7set: §f" . $itemName .
            " §7— enchants: §b" . implode(", ", $enchants) .
            " §7— fight record: §b" . $fightLine .
            " §7— it is in the faction chest, ask me for it first before I sell it!");
    }

    /**
     * Match a responder entity to its member by name tag (KillFeedListener
     * gear-memory hook). Returns [member, spawnedAt] or null.
     */
    public function responderMember(string $nameTag) : ?array{
        $plain = preg_replace('/§./', "", $nameTag) ?? $nameTag;
        foreach($this->state["members"] as $uuid => $member){
            $name = (string)($member["name"] ?? "");
            if($name !== "" && str_starts_with($plain, $name)){
                return [$member, (int)($member["respondedAt"] ?? time())];
            }
        }
        return null;
    }

    // ---- Help calls + banner + assist ----

    /** A member in trouble calls for help (faction chat + waypoint record). */
    public function callForHelp(Main $plugin, string $aiUuid, string $context, int $now) : ?int{
        $member = $this->state["members"][$aiUuid] ?? null;
        if($member === null){ return null; }
        foreach($this->state["helpCalls"] as $call){
            if((string)($call["memberUuid"] ?? "") === $aiUuid && ($call["status"] ?? "") === "open"){ return (int)$call["id"]; }
        }
        $id = $this->state["nextHelpCallId"]++;
        $this->state["helpCalls"][$id] = [
            "id" => $id, "memberUuid" => $aiUuid, "memberName" => (string)($member["name"] ?? ""),
            "factionId" => (string)($member["factionId"] ?? ""), "context" => $context,
            "status" => "open", "at" => $now, "responders" => [],
        ];
        $this->save();
        $faction = $plugin->getDatabase()->getFactionById((string)($member["factionId"] ?? ""));
        $plugin->getServer()->broadcastMessage("§c§lHELP §r§e" . ($member["name"] ?? "AI") . " §7(" . (string)($faction["name"] ?? "faction") . ") needs help: " . $context . " — use §f/f assist§7.");
        return $id;
    }

    /**
     * The player calls for help. Free members of their faction respond
     * (travel 30s, 5s when a banner is active — they use the banner).
     * Allied AI factions are notified too: their free members may
     * respond as well (recorded in the social graph by the caller).
     * Returns the number of responders.
     */
    public function assist(Main $plugin, Player $player, int $now) : int{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou must belong to a faction to call for help."); return 0; }
        $factionId = (string)$faction["faction_id"];
        $banner = $this->activeBanner($factionId, $now);
        $travel = $banner !== null ? self::HELP_TRAVEL_VIA_BANNER_SECONDS : self::HELP_TRAVEL_SECONDS;
        $responders = 0;
        foreach($this->membersOf($factionId) as $member){
            if(!self::isFree($member, $now)){ continue; }
            $uuid = (string)$member["uuid"];
            $this->state["members"][$uuid]["respondingTo"] = $player->getUniqueId()->toString();
            $this->state["members"][$uuid]["respondAt"] = $now + $travel;
            $this->state["members"][$uuid]["respondWorld"] = $player->getWorld()->getFolderName();
            $responders++;
            if($responders >= self::MAX_RESPONDERS){ break; }
        }
        // Allied AI factions answer too (diplomacy is LIVED, not a label):
        // at most 2 allied factions send one free member each. They travel
        // the same way (30s, 5s via banner) and spawn as real entities.
        $allied = 0;
        $campaign = $plugin->getFactionCampaign();
        $diplomacy = $plugin->getFactionDiplomacy();
        if($campaign !== null && $diplomacy !== null){
            foreach($campaign->getFactions() as $allyFaction){
                if($allied >= 2){ break; }
                $allyId = (string)($allyFaction["id"] ?? "");
                if($allyId === "" || $diplomacy->relation($factionId, $allyId) !== "ally"){ continue; }
                $this->state["alliedResponders"][] = [
                    "factionId" => $allyId, "factionName" => (string)($allyFaction["name"] ?? $allyId),
                    "leaderUuid" => $player->getUniqueId()->toString(),
                    "respondAt" => $now + $travel, "respondedAt" => 0,
                    "respondWorld" => $player->getWorld()->getFolderName(),
                ];
                $allied++;
                $plugin->getSocialGraph()?->recordInteraction($factionId, $allyId, "ally_help", $now);
            }
        }
        $responders += $allied;
        $this->save();
        if($responders === 0){
            $player->sendMessage("§eNo free AI members could answer — they are fighting, refusing, or too disloyal. Try /f banner to beacon them.");
            return 0;
        }
        $player->sendMessage("§a" . $responders . " AI member(s) are coming to help — arriving in " . $travel . "s" . ($banner !== null ? " (via your banner)" : "") . ($allied > 0 ? " (including " . $allied . " allied faction member(s))" : "") . ".");
        $plugin->getHistory()->record("ai_help_call", $player->getName(), "", (string)($faction["name"] ?? ""), $responders . " AI members answered a help call", 1);
        return $responders;
    }

    /**
     * Place a faction banner (2020-07-31 changelog): $100,000 from the
     * faction bank + 500 souls (soul-gem charges in the placer's
     * inventory), 1 active at a time, lasts 10s, 5s teleport for
     * /f assist, cannot be placed in the End.
     */
    public function placeBanner(Main $plugin, Player $placer, int $now) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($placer->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            $placer->sendMessage("§cOnly faction leaders and officers can place a banner."); return false;
        }
        $world = $placer->getWorld()->getFolderName();
        if(strtolower($world) === "cosmic_end" || strtolower($world) === "end"){
            $placer->sendMessage("§cBanners cannot be placed in the End."); return false;
        }
        $factionId = (string)$faction["faction_id"];
        if($this->activeBanner($factionId, $now) !== null){
            $placer->sendMessage("§cYour faction already has an active banner."); return false;
        }
        if(!$plugin->getEconomy()->debitFactionBankById($factionId, self::BANNER_COST_MONEY, "Faction banner placed by " . $placer->getName())){
            $placer->sendMessage("§cBanner costs $100,000 from the faction bank — not enough funds."); return false;
        }
        if(!\Network\Core\Enchantments\CosmicEnchantItemCodec::consumeSoulCharges($placer, self::BANNER_COST_SOULS)){
            $plugin->getEconomy()->creditFactionBank($factionId, self::BANNER_COST_MONEY, "Banner refund: not enough souls");
            $placer->sendMessage("§cBanner costs 500 souls (soul gems in your inventory) — you do not hold enough."); return false;
        }
        $pos = $placer->getPosition();
        $this->state["banners"][$factionId] = [
            "factionId" => $factionId, "placer" => $placer->getName(),
            "world" => $world, "x" => (int)floor($pos->x), "y" => (int)floor($pos->y), "z" => (int)floor($pos->z),
            "placedAt" => $now, "expiresAt" => $now + self::BANNER_DURATION_SECONDS,
        ];
        $this->save();
        $plugin->getServer()->broadcastMessage("§6§lBANNER §r§e" . (string)($faction["name"] ?? "") . " §7placed a faction banner — members use §f/f assist §7to teleport to it (5s).");
        return true;
    }

    /**
     * Place an inter-dimensional rift with an Explosive Snowball (wiki:
     * Utility Items). A rift IS a banner beacon in the same state slot
     * (1 active beacon at a time, 10s duration, 5s /f assist travel) —
     * the only differences are the source (the snowball, consumed on
     * use, instead of $100,000 + 500 souls) and the End rule (rifts
     * follow the same rule: no beacon in the End). assist() and
     * assistViaBanner() need no changes — they read activeBanner(),
     * which returns whichever beacon is active.
     */
    public function placeRift(Main $plugin, Player $placer, int $now) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($placer->getUniqueId()->toString());
        if($faction === null){
            $placer->sendMessage("§cYou must belong to a faction to open a rift.");
            return false;
        }
        $world = $placer->getWorld()->getFolderName();
        if(strtolower($world) === "cosmic_end" || strtolower($world) === "end"){
            $placer->sendMessage("§cRifts cannot be opened in the End.");
            return false;
        }
        $factionId = (string)$faction["faction_id"];
        if($this->activeBanner($factionId, $now) !== null){
            $placer->sendMessage("§cYour faction already has an active banner or rift.");
            return false;
        }
        $pos = $placer->getPosition();
        $this->state["banners"][$factionId] = [
            "factionId" => $factionId, "placer" => $placer->getName(), "kind" => "rift",
            "world" => $world, "x" => (int)floor($pos->x), "y" => (int)floor($pos->y), "z" => (int)floor($pos->z),
            "placedAt" => $now, "expiresAt" => $now + self::BANNER_DURATION_SECONDS,
        ];
        $this->save();
        $plugin->getServer()->broadcastMessage("§d§lRIFT §r§e" . (string)($faction["name"] ?? "") . " §7opened an inter-dimensional rift — members use §f/f assist §7to travel to it (5s).");
        return true;
    }

    /** A member (not the placer) uses the banner: 5s teleport to it. */
    public function assistViaBanner(Main $plugin, Player $player, int $now) : bool{
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ return false; }
        $banner = $this->activeBanner((string)$faction["faction_id"], $now);
        if($banner === null){
            $player->sendMessage("§cNo active faction banner — place one with /f banner first.");
            return $this->assist($plugin, $player, $now) > 0;
        }
        $world = $plugin->getServer()->getWorldManager()->getWorldByName((string)$banner["world"]);
        if($world === null){ $player->sendMessage("§cThe banner's world is not loaded."); return false; }
        $target = new Location((float)$banner["x"] + 0.5, (float)$banner["y"] + 1, (float)$banner["z"] + 0.5, $world, $player->getLocation()->getYaw(), $player->getLocation()->getPitch());
        $player->sendMessage("§aTeleporting to the faction banner in 5s — do not move.");
        $plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $target) : void{
            if(!$player->isConnected()){ return; }
            $player->teleport($target);
            $player->sendMessage("§aYou arrived at the faction banner.");
        }), self::BANNER_TELEPORT_SECONDS * 20);
        return true;
    }

    // ---- Live tick (every second, from Main) ----

    /**
     * Per-second live work: expire banners, spawn responders who have
     * arrived next to the leader, expire unanswered help calls
     * (loyalty -10), defect members at loyalty 0, despawn old
     * responders. Called from Main on a 20-tick task. Never spawns
     * more than MAX_RESPONDERS entities; far-away simulation is the
     * minute tick, this is only the visible layer.
     */
    public function tickLive(Main $plugin, int $now) : void{
        $changed = false;
        foreach($this->state["banners"] as $fid => $banner){
            if((int)($banner["expiresAt"] ?? 0) <= $now){ unset($this->state["banners"][$fid]); $changed = true; }
        }
        foreach($this->state["helpCalls"] as $id => $call){
            if(($call["status"] ?? "") === "open" && $now - (int)($call["at"] ?? $now) > self::HELP_CALL_EXPIRE_SECONDS){
                $this->state["helpCalls"][$id]["status"] = "expired";
                $uuid = (string)($call["memberUuid"] ?? "");
                if(isset($this->state["members"][$uuid])){
                    $this->state["members"][$uuid]["loyalty"] = max(0, (int)($this->state["members"][$uuid]["loyalty"] ?? 70) - 10);
                }
                $changed = true;
            }
        }
        foreach($this->state["members"] as $uuid => $member){
            if((int)($member["loyalty"] ?? 70) <= self::LOYALTY_DEFECT_LINE && ($member["status"] ?? "active") === "active"){
                $this->state["members"][$uuid]["status"] = "defected";
                $this->despawnResponder($uuid);
                $plugin->getUnifiedReputation()?->recordEvent("betrayal", (string)($member["name"] ?? ""), (string)($member["factionId"] ?? ""), "AI member defected after loyalty hit 0", $now);
                $plugin->getDatabase()->removeFactionMember($uuid);
                $changed = true;
            }
            // Arrived responder: spawn as a real Human next to the leader.
            if(!empty($member["respondingTo"]) && (int)($member["respondAt"] ?? 0) <= $now && !isset($this->responders[$uuid])){
                $leader = $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)$member["respondingTo"]));
                if($leader instanceof Player && $leader->isConnected()){
                    $world = $leader->getWorld();
                    $pos = $leader->getPosition();
                    $skin = \Network\Core\Bots\BotMatchService::createRoleSkin(\Network\Core\Bots\BotMatchService::ROLE_CAPTAIN);
                    $npc = new \Network\Core\Bots\BotHuman(new Location($pos->x + 2, $pos->y, $pos->z, $world, 0.0, 0.0), $skin);
                    $npc->setNameTag("§e" . (string)($member["name"] ?? "AI") . " §7[" . (string)($member["role"] ?? "member") . "]");
                    $npc->setNameTagAlwaysVisible(true);
                    $this->equipTeammate($npc, (int)($member["gearTier"] ?? 1));
                    $npc->spawnToAll();
                    $this->responders[$uuid] = $npc;
                    $this->responderLeader[$uuid] = $leader->getUniqueId()->toString();
                    $this->state["members"][$uuid]["respondedAt"] = $now;
                    $changed = true;
                }
                $this->state["members"][$uuid]["respondingTo"] = null;
                $this->state["members"][$uuid]["respondAt"] = 0;
            }
            // Responder lifetime: despawn after 2 minutes of fighting alongside.
            if(isset($this->responders[$uuid]) && $now - (int)($member["respondedAt"] ?? $now) > self::RESPONDER_LIFETIME_SECONDS){
                $this->despawnResponder($uuid);
            }
            // Low-health spawned responder calls for help (real trigger).
            if(isset($this->responders[$uuid]) && $this->responders[$uuid]->getHealth() < $this->responders[$uuid]->getMaxHealth() / 2){
                $this->callForHelp($plugin, $uuid, "low health in a fight", $now);
            }
        }
        // Allied responders: spawn as real entities next to the leader on
        // arrival, despawn after the same lifetime as own responders.
        foreach($this->state["alliedResponders"] as $idx => $ally){
            if((int)($ally["respondedAt"] ?? 0) === 0 && (int)($ally["respondAt"] ?? 0) <= $now && !isset($this->alliedResponderEntities[$idx])){
                $leader = $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)($ally["leaderUuid"] ?? "")));
                if($leader instanceof Player && $leader->isConnected()){
                    $world = $leader->getWorld();
                    $pos = $leader->getPosition();
                    $skin = \Network\Core\Bots\BotMatchService::createRoleSkin(\Network\Core\Bots\BotMatchService::ROLE_CAPTAIN);
                    $npc = new \Network\Core\Bots\BotHuman(new Location($pos->x - 2, $pos->y, $pos->z, $world, 0.0, 0.0), $skin);
                    $npc->setNameTag("§b" . (string)($ally["factionName"] ?? "Ally") . " §7[ally]");
                    $npc->setNameTagAlwaysVisible(true);
                    $this->equipTeammate($npc, 3);
                    $npc->spawnToAll();
                    $this->alliedLeader[$idx] = $leader->getUniqueId()->toString();
                    $this->alliedResponderEntities[$idx] = $npc;
                    $this->state["alliedResponders"][$idx]["respondedAt"] = $now;
                    $changed = true;
                }
            }
            if(isset($this->alliedResponderEntities[$idx]) && $now - (int)($ally["respondedAt"] ?? $now) > self::RESPONDER_LIFETIME_SECONDS){
                $this->alliedResponderEntities[$idx]->flagForDespawn();
                unset($this->alliedResponderEntities[$idx]);
                unset($this->state["alliedResponders"][$idx]);
                $changed = true;
            }
        }
        $this->tickTeammateCombat($plugin, $now);
        if($changed){ $this->save(); }
    }

    /** Real gear by tier: armour + sword + heal potions in inventory. */
    private function equipTeammate(Human $npc, int $tier) : void{
        $tier = max(1, min(5, $tier));
        $armor = $npc->getArmorInventory();
        if($tier >= 3){
            $armor->setHelmet(VanillaItems::DIAMOND_HELMET());
            $armor->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
            $armor->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
            $armor->setBoots(VanillaItems::DIAMOND_BOOTS());
            $npc->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
        }elseif($tier === 2){
            $armor->setHelmet(VanillaItems::IRON_HELMET());
            $armor->setChestplate(VanillaItems::IRON_CHESTPLATE());
            $armor->setLeggings(VanillaItems::IRON_LEGGINGS());
            $armor->setBoots(VanillaItems::IRON_BOOTS());
            $npc->getInventory()->setItem(0, VanillaItems::IRON_SWORD());
        }else{
            $armor->setChestplate(VanillaItems::LEATHER_TUNIC());
            $npc->getInventory()->setItem(0, VanillaItems::STONE_SWORD());
        }
        $npc->getInventory()->setItem(1, VanillaItems::SPLASH_POTION()->setCount(4));
        $npc->setMaxHealth(44);
        $npc->setHealth(44);
    }

    /**
     * Teammates fight beside their leader (Checkpoint 1): target the
     * nearest hostile player / boss within 28 blocks, chase predicted
     * position, hit in range, heal under 55%, retreat to the leader
     * under 25%, otherwise follow/regroup near the leader. Focus is
     * shared: lowest-health hostile first (AiFactionBrain::focusTarget).
     */
    private function tickTeammateCombat(Main $plugin, int $now) : void{
        $units = [];
        foreach($this->responders as $uuid => $npc){
            $member = $this->state["members"][$uuid] ?? [];
            $units[] = [$npc, $this->responderLeader[$uuid] ?? (string)($member["leaderUuid"] ?? ""), (int)($member["gearTier"] ?? 1)];
        }
        foreach($this->alliedResponderEntities as $idx => $npc){
            $units[] = [$npc, $this->alliedLeader[$idx] ?? "", 3];
        }
        foreach($units as [$npc, $leaderUuid, $tier]){
            if($npc->isClosed() || !$npc->isAlive()){ continue; }
            $leader = $leaderUuid !== "" ? $plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($leaderUuid)) : null;
            if(!$leader instanceof Player || !$leader->isConnected() || $leader->getWorld() !== $npc->getWorld()){ continue; }
            $pos = $npc->getPosition();
            $healthRatio = $npc->getHealth() / max(1.0, $npc->getMaxHealth());
            // Heal like a player: splash pot under 55%, 8s cooldown.
            $key = "heal" . $npc->getId();
            if($healthRatio < 0.55 && $now >= ($this->combatCooldowns[$key] ?? 0)){
                $npc->setHealth(min($npc->getMaxHealth(), $npc->getHealth() + 8.0));
                $this->combatCooldowns[$key] = $now + 8;
            }
            // Retreat/regroup to leader when critical.
            if($healthRatio < 0.25){
                $this->steerTeammate($npc, $leader->getPosition()->x, $leader->getPosition()->z, 0.28);
                continue;
            }
            // Shared focus: lowest-health hostile in range.
            $enemies = []; $byKey = [];
            foreach($plugin->getServer()->getOnlinePlayers() as $player){
                if($player === $leader || !$player->isAlive() || $player->getWorld() !== $npc->getWorld()){ continue; }
                $d = $pos->distance($player->getPosition());
                if($d > 28.0){ continue; }
                $k = $player->getName();
                $enemies[$k] = ["health_ratio" => $player->getHealth() / max(1.0, $player->getMaxHealth()), "allies_near" => 0, "distance" => $d];
                $byKey[$k] = $player;
            }
            $bossInfo = $plugin->getFactionCampaign()->activeBossInfo();
            $target = null;
            $focusKey = $enemies !== [] ? AiFactionBrain::focusTarget($enemies) : null;
            if($focusKey !== null && isset($byKey[$focusKey])){ $target = $byKey[$focusKey]; }
            if($target instanceof Living){
                $tpos = $target->getPosition();
                $distance = hypot($tpos->x - $pos->x, $tpos->z - $pos->z);
                $velocity = $target->getMotion();
                $predicted = AiFactionBrain::predictPosition([$tpos->x, $tpos->y, $tpos->z], [$velocity->x * 20.0, 0.0, $velocity->z * 20.0], min(2.0, $distance / 6.0));
                $this->steerTeammate($npc, (float)$predicted[0], (float)$predicted[2], 0.27);
                $akey = "atk" . $npc->getId();
                if($distance <= 3.2 && $now >= ($this->combatCooldowns[$akey] ?? 0)){
                    $target->attack(new EntityDamageByEntityEvent($npc, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 3.0 + $tier * 1.5));
                    $this->combatCooldowns[$akey] = $now + 1;
                }
                continue;
            }
            // No fight: follow/regroup near leader (stop at 4 blocks).
            $lpos = $leader->getPosition();
            if(hypot($lpos->x - $pos->x, $lpos->z - $pos->z) > 4.0){
                $this->steerTeammate($npc, $lpos->x + 2.0, $lpos->z, 0.25);
            }else{
                $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0));
            }
        }
    }

    private function steerTeammate(Human $npc, float $tx, float $tz, float $speed) : void{
        $pos = $npc->getPosition();
        $dx = $tx - $pos->x; $dz = $tz - $pos->z;
        $distance = hypot($dx, $dz);
        if($distance <= 0.75){ $npc->setMotion(new Vector3(0.0, $npc->getMotion()->y, 0.0)); return; }
        // Jump one-block obstacles instead of grinding into them.
        $world = $npc->getWorld();
        $aheadX = (int)floor($pos->x + $dx / $distance);
        $aheadZ = (int)floor($pos->z + $dz / $distance);
        $feetY = (int)floor($pos->y);
        $jump = 0.0;
        if($world->getBlockAt($aheadX, $feetY, $aheadZ)->isSolid() && !$world->getBlockAt($aheadX, $feetY + 1, $aheadZ)->isSolid()){
            $jump = 0.42;
        }
        $npc->setMotion(new Vector3($dx / $distance * $speed, $jump > 0.0 ? $jump : $npc->getMotion()->y, $dz / $distance * $speed));
        $npc->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
    }

    private function despawnResponder(string $uuid) : void{
        if(isset($this->responders[$uuid])){
            $this->responders[$uuid]->flagForDespawn();
            unset($this->responders[$uuid], $this->responderLeader[$uuid]);
        }
    }

    /** Show the leader their AI members, loyalty, requests, deliveries, banner. */
    public function showStatus(Main $plugin, Player $viewer) : void{
        $faction = $plugin->getDatabase()->getFactionForPlayer($viewer->getUniqueId()->toString());
        if($faction === null){ $viewer->sendMessage("§cYou must belong to a faction."); return; }
        $factionId = (string)$faction["faction_id"];
        $members = $this->membersOf($factionId);
        $viewer->sendMessage("§6FACTION AI §7— §f" . count($members) . " AI member(s)");
        foreach($members as $m){
            $activity = self::activityFor($m, time());
            $viewer->sendMessage("§e" . ($m["name"] ?? "?") . " §8| §7" . ($m["role"] ?? "?") . " T" . ($m["gearTier"] ?? 1) . " " . ($m["archetype"] ?? "") . " §8[" . ($m["playstyle"] ?? "grinder") . "] §8| §7loyalty " . ($m["loyalty"] ?? 0) . " §8| §7XP " . ($m["xp"] ?? 0) . " §8| §7" . $activity);
            foreach($m["requests"] ?? [] as $r){ $viewer->sendMessage("  §cAsks: " . ($r["detail"] ?? "")); }
        }
        $pending = count($this->pendingDeliveries($factionId));
        if($pending > 0){ $viewer->sendMessage("§a" . $pending . " item(s) waiting from your AI — /f ai collect"); }
        $banner = $this->activeBanner($factionId, time());
        if($banner !== null){ $viewer->sendMessage("§6Banner active §7— expires in " . max(0, (int)$banner["expiresAt"] - time()) . "s. /f assist to teleport to it."); }
        if($members === []){ $viewer->sendMessage("§7No AI members yet — see /f lff for free agents, then /f invite <name>."); }
    }
    public function despawnAll() : void{
        foreach($this->responders as $npc){ if(!$npc->isClosed()){ $npc->close(); } }
        foreach($this->alliedResponderEntities as $npc){ if(!$npc->isClosed()){ $npc->close(); } }
        $this->responders = []; $this->alliedResponderEntities = [];
    }
}
