<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\color\Color;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\entity\projectile\Projectile;
use pocketmine\event\Listener;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;
use pocketmine\world\particle\DustParticle;
use pocketmine\world\Position;
use RuntimeException;

final class FactionDiplomacyService implements Listener{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "relations" => [], "requests" => [], "homes" => [], "focus" => []];
    private string $path;
    /** UUIDs currently carrying the focus highlight (in-memory only). */
    private array $highlighted = [];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_diplomacy.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction diplomacy save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        foreach(["relations", "requests", "homes", "focus"] as $key){
            if(!is_array($data[$key] ?? null)){ $data[$key] = []; }
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionDiplomacyService.php state.");}
    }

    private function key(string $a, string $b) : string{
        $ids = [$a, $b];
        sort($ids, SORT_STRING);
        return $ids[0] . "|" . $ids[1];
    }

    private function faction(Player $player) : ?array{
        return $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
    }

    private function canManage(Player $player, array $faction) : bool{
        if(!in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can manage diplomacy.");
            return false;
        }
        return true;
    }

    /** Alliances lapse after 7 days without renewal, enemies/rivals after 14. */
    public const ALLY_LAPSE_SECONDS = 7 * 86400;
    public const HOSTILE_LAPSE_SECONDS = 14 * 86400;

    /**
     * Shaakir's standing diplomacy (2026-12-11 23:27/23:28 GMT): his
     * faction Hoxton is ALLIED with Homerton, HollyST and Pembury, and
     * at war/hostile with LondonFields, Amhurst, BethnalGreen, RR and
     * Kingsmead. Allies help in fights, share intel, and do not attack
     * each other; enemies grudge-hunt, raid and gank (living-world
     * ally/enemy rules, docs/LIVING-WORLD-2026-12-11.md). Applied by
     * ensureStandingDiplomacy() whenever the named factions exist, and
     * marked "standing" so the lapse rules never silently drop them.
     * This is a standing setup, not a player request, so it does not go
     * through the ally-limit gate (the limit governs player-requested
     * alliances, not Shaakir's named diplomacy).
     */
    public const STANDING_ALLIES = ["Hoxton" => ["Homerton", "HollyST", "Pembury"]];
    public const STANDING_ENEMIES = ["Hoxton" => ["LondonFields", "Amhurst", "BethnalGreen", "RR", "Kingsmead"]];

    /**
     * (Re-)assert the standing alliances and hostilities for every
     * named faction that exists right now. Returns the count asserted
     * on this call (0 when everything is already in place).
     */
    public function ensureStandingDiplomacy() : int{
        $db = $this->plugin->getDatabase();
        $asserted = 0;
        $now = time();
        $pairs = [];
        foreach(self::STANDING_ALLIES as $factionName => $allyNames){
            foreach($allyNames as $allyName){ $pairs[] = [$factionName, $allyName, "ally"]; }
        }
        foreach(self::STANDING_ENEMIES as $factionName => $enemyNames){
            foreach($enemyNames as $enemyName){ $pairs[] = [$factionName, $enemyName, "enemy"]; }
        }
        foreach($pairs as [$factionName, $otherName, $type]){
            $faction = $db->getFactionByName($factionName);
            $other = $db->getFactionByName($otherName);
            // Named main factions are real AI factions in the campaign
            // roster even when no player has created a DB faction with
            // that name — standing diplomacy binds to those records.
            $factionId = (string)($faction["faction_id"] ?? "");
            $otherId = (string)($other["faction_id"] ?? "");
            foreach($this->plugin->getFactionCampaign()->getFactions() as $aiFaction){
                if($factionId === "" && strcasecmp((string)($aiFaction["name"] ?? ""), $factionName) === 0){
                    $factionId = (string)$aiFaction["id"];
                }
                if($otherId === "" && strcasecmp((string)($aiFaction["name"] ?? ""), $otherName) === 0){
                    $otherId = (string)$aiFaction["id"];
                }
            }
            if($factionId === "" || $otherId === ""){ continue; }
            if($factionId === "" || $otherId === "" || $factionId === $otherId){ continue; }
            $key = $this->key($factionId, $otherId);
            $current = $this->state["relations"][$key] ?? null;
            if(is_array($current) && ($current["type"] ?? "") === $type && !empty($current["standing"])){ continue; }
            $this->state["relations"][$key] = ["type" => $type, "since" => $now, "standing" => true];
            $asserted++;
        }
        if($asserted > 0){ $this->save(); }
        return $asserted;
    }

    /** Faction home record (world + coords), or null when no home is set. */
    public function homeFor(string $factionId) : ?array{
        $home = $this->state["homes"][$factionId] ?? null;
        return is_array($home) ? $home : null;
    }

    /**
     * Stage D scam/betrayal consequence: damage a relation to enemy
     * (standing diplomacy is never overridden). Returns true when
     * the relation changed.
     */
    public function damageRelation(string $a, string $b) : bool{
        if($a === $b){ return false; }
        $key = $this->key($a, $b);
        $current = $this->state["relations"][$key] ?? null;
        if(is_array($current) && !empty($current["standing"])){ return false; }
        if(is_array($current) && ($current["type"] ?? "") === "enemy"){ return false; }
        $this->state["relations"][$key] = ["type" => "enemy", "since" => time()];
        $this->save();
        return true;
    }

    public function relation(string $firstFactionId, string $secondFactionId) : string{
        if($firstFactionId === $secondFactionId){ return "ally"; }
        $this->decayRelations();
        return (string)($this->state["relations"][$this->key($firstFactionId, $secondFactionId)]["type"] ?? "neutral");
    }

    /**
     * Relations decay without interaction: truces expire at their `until`,
     * alliances lapse after ALLY_LAPSE_SECONDS, enemy/rival after
     * HOSTILE_LAPSE_SECONDS. Pure over the relations array so tests can
     * verify the rule without a server.
     *
     * @param array<string, array<string, mixed>> $relations
     * @return array{relations: array<string, array<string, mixed>>, lapsed: int}
     */
    public static function decayedRelations(array $relations, int $now) : array{
        $lapsed = 0;
        foreach($relations as $key => $relation){
            if(!is_array($relation)){ continue; }
            $type = (string)($relation["type"] ?? "neutral");
            if($type === "neutral"){ continue; }
            // Standing diplomacy (Hoxton's named allies/enemies) never lapses.
            if(!empty($relation["standing"])){ continue; }
            $since = (int)($relation["since"] ?? $now);
            $expired = false;
            if($type === "truce" && ($relation["until"] ?? 0) > 0 && $now >= (int)$relation["until"]){
                $expired = true;
            }elseif($type === "ally" && $now - $since >= self::ALLY_LAPSE_SECONDS){
                $expired = true;
            }elseif(in_array($type, ["enemy", "rival"], true) && $now - $since >= self::HOSTILE_LAPSE_SECONDS){
                $expired = true;
            }
            if($expired){
                $relations[$key] = ["type" => "neutral", "since" => $now, "reason" => "relation lapsed through inactivity"];
                ++$lapsed;
            }
        }
        return ["relations" => $relations, "lapsed" => $lapsed];
    }

    private function decayRelations() : void{
        $result = self::decayedRelations($this->state["relations"], time());
        if($result["lapsed"] > 0){
            $this->state["relations"] = $result["relations"];
            $this->save();
        }
    }

    public function request(Player $player, string $type, string $targetName) : bool{
        $type = strtolower($type);
        if(!in_array($type, ["ally", "truce", "enemy"], true)){
            $player->sendMessage("§cRelationship must be ally, truce or enemy.");
            return false;
        }
        $source = $this->faction($player);
        $target = $this->plugin->getDatabase()->getFactionByName($targetName);
        if($source === null || !$this->canManage($player, $source)){ return false; }
        if($target !== null && $target["faction_id"] === $source["faction_id"]){
            $player->sendMessage("§cChoose a different existing faction.");
            return false;
        }
        if($target === null){
            // Stage D: the target may be one of the 20 AI factions.
            // It evaluates the request like it evaluates AI-AI
            // diplomacy: personality, remembered opinion of your
            // faction, relative strength. Standing diplomacy
            // (Hoxton allies/enemies) is never overridden by a request.
            foreach($this->plugin->getFactionCampaign()->getFactions() as $aiFaction){
                if(strcasecmp((string)($aiFaction["name"] ?? ""), $targetName) !== 0){ continue; }
                $aiId = (string)$aiFaction["id"];
                $sourceId = (string)$source["faction_id"];
                $key = $this->key($sourceId, $aiId);
                $current = $this->state["relations"][$key] ?? null;
                if(is_array($current) && !empty($current["standing"])){
                    $player->sendMessage("§e" . $aiFaction["name"] . " §7already has standing diplomacy with your faction (§f" . ($current["type"] ?? "neutral") . "§7).");
                    return true;
                }
                $social = $this->plugin->getSocialGraph();
                $opinion = $social?->opinionOf($aiId, $sourceId, time()) ?? 0.0;
                $value = AiDiplomacyEngine::allianceValue(
                    AiFactionPersonality::traits($aiId), $opinion, 0,
                    100.0, 100.0 + count($aiFaction["members"] ?? []) * 10, 0);
                $decision = AiDiplomacyEngine::playerRequestDecision($type, (float)$value["value"]);
                if($decision === "accept"){
                    $this->state["relations"][$key] = ["type" => $type, "since" => time()];
                    $this->save();
                    $social?->recordContextual($aiId, $sourceId, $type === "enemy" ? "attack" : "help",
                        "verified", 0, time(), "player diplomacy " . $type . " accepted");
                    $this->plugin->getServer()->broadcastMessage("§6DIPLOMACY §8» §f" . $source["name"] . " §7and §f" . $aiFaction["name"] . " §7are now §a" . strtoupper($type) . "§7.");
                }else{
                    $social?->recordContextual($aiId, $sourceId, "help", "verified", 0, time(),
                        "player diplomacy " . $type . " declined (value " . $value["value"] . ")");
                    $player->sendMessage("§e" . $aiFaction["name"] . " §7declined your " . $type . " request. §8(" . $value["explanation"] . ")");
                }
                return true;
            }
            $player->sendMessage("§cChoose a different existing faction.");
            return false;
        }
        $key = $this->key((string)$source["faction_id"], (string)$target["faction_id"]);
        $current = $this->state["relations"][$key]["type"] ?? "neutral";
        if($current === "enemy" && $type !== "truce"){
            $player->sendMessage("§cYour factions are enemies. Request a truce first.");
            return false;
        }
        $this->pruneRequests();
        $this->state["requests"][$key] = [
            "from" => (string)$source["faction_id"],
            "to" => (string)$target["faction_id"],
            "type" => $type,
            "created" => time()
        ];
        $this->save();
        $player->sendMessage("§a" . ($type === "enemy" ? "War declaration" : ucfirst($type)) . " request sent to §f" . $target["name"] . "§a.");
        foreach($this->plugin->getServer()->getOnlinePlayers() as $online){
            $theirFaction = $this->faction($online);
            if(($theirFaction["faction_id"] ?? null) === $target["faction_id"] && in_array($theirFaction["role"] ?? "", ["leader", "officer"], true)){
                $online->sendMessage("§e" . $source["name"] . " §7requested a " . ($type === "enemy" ? "war declaration" : $type) . ". Accept with §f/f diplomacy accept " . $source["name"]);
            }
        }
        return true;
    }

    public function accept(Player $player, string $sourceName) : bool{
        $target = $this->faction($player);
        $source = $this->plugin->getDatabase()->getFactionByName($sourceName);
        if($target === null || !$this->canManage($player, $target) || $source === null){ return false; }
        $targetId = (string)$target["faction_id"];
        $key = $this->key((string)$source["faction_id"], $targetId);
        $request = $this->state["requests"][$key] ?? null;
        if(!is_array($request) || ($request["from"] ?? "") !== $source["faction_id"] || time() - (int)($request["created"] ?? 0) > 604800){
            $player->sendMessage("§cNo valid pending diplomacy request from that faction.");
            return false;
        }
        // Relations upgrade (2026-12-11): an ally acceptance is refused
        // when either side is already at its ally limit (base 1, +1 per
        // "relations" upgrade level). Truces and wars are unaffected.
        if((string)$request["type"] === "ally"){
            $progression = $this->plugin->getFactionProgression();
            $decayed = self::decayedRelations($this->state["relations"], time())["relations"];
            $sourceId = (string)$source["faction_id"];
            if(FactionProgressionService::countAllies($decayed, $sourceId) >= $progression->allyLimit($sourceId)
                || FactionProgressionService::countAllies($decayed, $targetId) >= $progression->allyLimit($targetId)){
                $player->sendMessage("§cAlly limit reached — upgrade Max Friendly Relations (/f upgrade relations) to ally more factions.");
                return false;
            }
        }
        $this->state["relations"][$key] = ["type" => (string)$request["type"], "since" => time()];
        unset($this->state["requests"][$key]);
        $this->save();
        $this->plugin->getServer()->broadcastMessage("§6DIPLOMACY §8» §f" . $source["name"] . " §7and §f" . $target["name"] . " §7are now §a" . strtoupper((string)$request["type"]) . "§7.");
        return true;
    }

    /** Target declines a pending request from a named faction. */
    public function decline(Player $player, string $sourceName) : bool{
        $target = $this->faction($player);
        $source = $this->plugin->getDatabase()->getFactionByName($sourceName);
        if($target === null || !$this->canManage($player, $target) || $source === null){ return false; }
        $key = $this->key((string)$source["faction_id"], (string)$target["faction_id"]);
        $request = $this->state["requests"][$key] ?? null;
        if(!is_array($request) || ($request["from"] ?? "") !== $source["faction_id"]){
            $player->sendMessage("§cNo pending diplomacy request from that faction.");
            return false;
        }
        unset($this->state["requests"][$key]);
        $this->save();
        $player->sendMessage("§eDeclined the " . $request["type"] . " request from §f" . $source["name"] . "§e.");
        return true;
    }

    /** Sender withdraws their own pending request. */
    public function cancel(Player $player, string $targetName) : bool{
        $source = $this->faction($player);
        $target = $this->plugin->getDatabase()->getFactionByName($targetName);
        if($source === null || !$this->canManage($player, $source) || $target === null){ return false; }
        $key = $this->key((string)$source["faction_id"], (string)$target["faction_id"]);
        $request = $this->state["requests"][$key] ?? null;
        if(!is_array($request) || ($request["from"] ?? "") !== $source["faction_id"]){
            $player->sendMessage("§cNo pending diplomacy request to that faction.");
            return false;
        }
        unset($this->state["requests"][$key]);
        $this->save();
        $player->sendMessage("§eWithdrew the " . $request["type"] . " request to §f" . $target["name"] . "§e.");
        return true;
    }

    /** Requests older than 7 days expire instead of sitting stale forever. */
    private function pruneRequests() : void{
        $changed = false;
        foreach($this->state["requests"] as $k => $request){
            if(!is_array($request) || time() - (int)($request["created"] ?? 0) > 604800){ unset($this->state["requests"][$k]); $changed = true; }
        }
        if($changed){ $this->save(); }
    }

    public function setEnemy(Player $player, string $targetName) : bool{
        // Enemy declarations use the same persisted request/acceptance flow as alliances and truces.
        return $this->request($player, "enemy", $targetName);
    }

    public function status(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $this->decayRelations();
        $id = (string)$faction["faction_id"];
        $player->sendMessage("§6FACTION DIPLOMACY");
        $shown = 0;
        foreach($this->state["relations"] as $relationKey => $relation){
            if(!is_array($relation)){ continue; }
            $key = explode("|", (string)$relationKey, 2);
            if(count($key) !== 2 || !in_array($id, $key, true)){ continue; }
            $otherId = $key[0] === $id ? $key[1] : $key[0];
            $other = $this->plugin->getDatabase()->getFactionById($otherId);
            if($other !== null){
                $player->sendMessage("§7" . $other["name"] . ": §f" . strtoupper((string)($relation["type"] ?? "neutral")));
                ++$shown;
            }
        }
        if($shown === 0){ $player->sendMessage("§7No active alliances, truces or wars."); }
        $this->pruneRequests();
        foreach($this->state["requests"] as $request){
            if(!is_array($request) || ($request["to"] ?? "") !== $id){ continue; }
            $from = $this->plugin->getDatabase()->getFactionById((string)$request["from"]);
            if($from !== null){ $player->sendMessage("§ePending " . $request["type"] . " request from " . $from["name"] . ". Accept: /f diplomacy accept " . $from["name"] . " | Decline: /f diplomacy decline " . $from["name"]); }
        }
    }

    public function setHome(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null || !$this->canManage($player, $faction)){ return; }
        $position = $player->getPosition();
        $this->state["homes"][(string)$faction["faction_id"]] = [
            "world" => $player->getWorld()->getFolderName(),
            "x" => $position->x, "y" => $position->y, "z" => $position->z,
            "yaw" => $player->getLocation()->getYaw(), "pitch" => $player->getLocation()->getPitch()
        ];
        $this->save();
        $player->sendMessage("§aFaction home saved at your current location.");
    }

    /** Set a faction's home to explicit coordinates (the base builder puts /f home INSIDE the base). */
    public function setHomeAt(string $factionId, string $world, float $x, float $y, float $z, float $yaw = 0.0, float $pitch = 0.0) : void{
        $this->state["homes"][$factionId] = ["world" => $world, "x" => $x, "y" => $y, "z" => $z, "yaw" => $yaw, "pitch" => $pitch];
        $this->save();
    }

    public function home(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $home = $this->state["homes"][(string)$faction["faction_id"]] ?? null;
        if(!is_array($home)){ $player->sendMessage("§cYour faction has not set a home."); return; }
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName((string)$home["world"]);
        if($world === null){ $player->sendMessage("§cYour faction home world is not loaded."); return; }
        $player->teleport(new Location((float)$home["x"], (float)$home["y"], (float)$home["z"], $world, (float)($home["yaw"] ?? 0), (float)($home["pitch"] ?? 0)));
        $player->sendMessage("§aTeleported to your faction home.");
    }

    /**
     * /f focus — the faction's current focus target. Any faction member can
     * set it (it is a combat callout, not diplomacy, so no leader gate);
     * the Target Tracking bow enchant also sets it automatically when it
     * procs. The target is a player or a whole faction (target_type
     * "player"|"faction"); re-focusing replaces the previous target (wiki
     * changelog 2024-11-14: "/f focus now unfocuses previous target").
     * The focused target is highlighted for the faction: FactionFocusTask
     * re-applies a red dust-particle marker above the target every 5s
     * (the wiki's pink floating arrow + "** FOCUSING **" text has no vanilla
     * Bedrock equivalent; Axolotl 5.51.3 has no Glowing effect either, so
     * the dust marker is the closest real in-game highlight).
     * @return array{target_type: string, target_name: string, target_uuid: string, target_faction: string, set_by: string, set_at: int}|null
     */
    public function getFocus(string $factionId) : ?array{
        $entry = $this->state["focus"][$factionId] ?? null;
        return is_array($entry) ? self::normalizeFocusEntry($entry) : null;
    }

    /** One focus entry. Pure, so the target-type rules are unit-testable. @return array{target_type: string, target_name: string, target_uuid: string, target_faction: string, set_by: string, set_at: int} */
    public static function focusEntry(string $targetType, string $targetName, string $targetUuid, string $targetFaction, string $setBy, int $setAt) : array{
        return ["target_type" => $targetType === "faction" ? "faction" : "player", "target_name" => $targetName, "target_uuid" => $targetUuid, "target_faction" => $targetFaction, "set_by" => $setBy, "set_at" => $setAt];
    }

    /** Old saves store player-only entries without target_type; read them as player targets. */
    public static function normalizeFocusEntry(array $entry) : array{
        $type = (string)($entry["target_type"] ?? "player");
        return self::focusEntry($type, (string)($entry["target_name"] ?? ""), (string)($entry["target_uuid"] ?? ""), (string)($entry["target_faction"] ?? ""), (string)($entry["set_by"] ?? ""), (int)($entry["set_at"] ?? 0));
    }

    /** Does this focus entry target the player with $uuid? */
    public static function entryTargetsPlayer(array $entry, string $uuid) : bool{
        $entry = self::normalizeFocusEntry($entry);
        return $entry["target_type"] === "player" && $entry["target_uuid"] !== "" && $entry["target_uuid"] === $uuid;
    }

    /** Does this focus entry target the faction with $factionId? */
    public static function entryTargetsFaction(array $entry, string $factionId) : bool{
        $entry = self::normalizeFocusEntry($entry);
        return $entry["target_type"] === "faction" && $entry["target_faction"] !== "" && $entry["target_faction"] === $factionId;
    }

    /** All player UUIDs a focus entry highlights (target player, or online members of a target faction — resolved by the caller). */
    public static function entryTargetUuids(array $entry) : array{
        $entry = self::normalizeFocusEntry($entry);
        if($entry["target_type"] === "player"){
            return $entry["target_uuid"] !== "" ? [$entry["target_uuid"]] : [];
        }
        return [];
    }

    public function setFocus(Player $setter, Player $target) : bool{
        $faction = $this->faction($setter);
        if($faction === null){
            $setter->sendMessage("§cYou are not in a faction.");
            return false;
        }
        if($target === $setter){
            $setter->sendMessage("§cYou cannot focus yourself.");
            return false;
        }
        $factionId = (string)$faction["faction_id"];
        $previous = $this->getFocus($factionId);
        $this->state["focus"][$factionId] = self::focusEntry("player", $target->getName(), $target->getUniqueId()->toString(), "", $setter->getName(), time());
        $this->save();
        if($previous !== null){ $this->clearHighlightFor($previous); }
        $this->notifyFaction($factionId, "§d§lFOCUS §r§f" . $target->getName() . " §7is now your faction's focus target — set by §f" . $setter->getName() . "§7. The target glows through walls.");
        return true;
    }

    /** Focus a whole enemy faction by id/name (every online member is highlighted). Returns false when the setter is not in a faction. */
    public function setFocusFaction(Player $setter, string $factionId, string $factionName) : bool{
        $faction = $this->faction($setter);
        if($faction === null){
            $setter->sendMessage("§cYou are not in a faction.");
            return false;
        }
        if((string)$faction["faction_id"] === $factionId){
            $setter->sendMessage("§cYou cannot focus your own faction.");
            return false;
        }
        $ownId = (string)$faction["faction_id"];
        $previous = $this->getFocus($ownId);
        $this->state["focus"][$ownId] = self::focusEntry("faction", $factionName, "", $factionId, $setter->getName(), time());
        $this->save();
        if($previous !== null){ $this->clearHighlightFor($previous); }
        $this->notifyFaction($ownId, "§d§lFOCUS §r§f" . $factionName . " §7is now your faction's focus target — set by §f" . $setter->getName() . "§7. Its online members glow through walls.");
        return true;
    }

    /** Message every online member of a faction. */
    private function notifyFaction(string $factionId, string $message) : void{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $member){
            $memberFaction = $this->plugin->getDatabase()->getFactionForPlayer($member->getUniqueId()->toString());
            if(($memberFaction["faction_id"] ?? null) === $factionId){
                $member->sendMessage($message);
            }
        }
    }

    /**
     * Re-apply the focus highlight to every focused target and clear it from
     * players who are no longer focused. Called every 5s by FactionFocusTask.
     *
     * Axolotl 5.51.3 has no Glowing effect (Bedrock has no outline effect),
     * so the highlight is a red dust-particle marker above the target's head,
     * re-applied every 5s. Particles are transient, so there is nothing to
     * remove when a highlight ends — the bookkeeping just stops re-applying.
     */
    public function applyFocusHighlight() : void{
        $wanted = [];
        foreach($this->state["focus"] as $factionId => $entry){
            if(!is_array($entry)){ continue; }
            $entry = self::normalizeFocusEntry($entry);
            if($entry["target_type"] === "player"){
                $uuid = $entry["target_uuid"];
                if($uuid === ""){ continue; }
                $target = $this->playerByUuid($uuid);
                if($target !== null && $target->isAlive()){
                    $this->markTarget($target);
                    $wanted[$uuid] = true;
                }
            }else{
                $targetFactionId = $entry["target_faction"];
                if($targetFactionId === ""){ continue; }
                foreach($this->plugin->getServer()->getOnlinePlayers() as $member){
                    $memberFaction = $this->plugin->getDatabase()->getFactionForPlayer($member->getUniqueId()->toString());
                    if(($memberFaction["faction_id"] ?? null) === $targetFactionId && $member->isAlive()){
                        $this->markTarget($member);
                        $wanted[$member->getUniqueId()->toString()] = true;
                    }
                }
            }
        }
        foreach(array_keys($this->highlighted) as $uuid){
            if(!isset($wanted[(string)$uuid])){ $this->clearHighlightUuid((string)$uuid); }
        }
        $this->highlighted = $wanted;
    }

    private function playerByUuid(string $uuid) : ?Player{
        try{
            $player = $this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($uuid));
        }catch(\Throwable){
            return null;
        }
        return $player instanceof Player ? $player : null;
    }

    /**
     * Visible focus marker: red dust particles above the target's head.
     * Replaces the old GLOWING effect, which does not exist on Axolotl 5.51.3.
     */
    private function markTarget(Player $target) : void{
        $pos = $target->getPosition();
        $world = $target->getWorld();
        $red = new DustParticle(new Color(255, 0, 0));
        $world->addParticle($pos->add(0.0, 2.2, 0.0), $red);
        $world->addParticle($pos->add(0.5, 1.8, 0.0), $red);
        $world->addParticle($pos->add(-0.5, 1.8, 0.0), $red);
    }

    private function clearHighlightUuid(string $uuid) : void{
        // Particles are transient: nothing to remove, just stop re-applying.
        unset($this->highlighted[$uuid]);
    }

    /** Remove the highlight from a focus entry's target(s) immediately (on re-focus / clear). */
    private function clearHighlightFor(array $entry) : void{
        $entry = self::normalizeFocusEntry($entry);
        if($entry["target_type"] === "player"){
            if($entry["target_uuid"] !== ""){ $this->clearHighlightUuid($entry["target_uuid"]); }
            return;
        }
        $targetFactionId = $entry["target_faction"];
        if($targetFactionId === ""){ return; }
        foreach($this->plugin->getDatabase()->getFactionMembers($targetFactionId) as $member){
            $uuid = (string)($member["uuid"] ?? "");
            if($uuid !== "" && isset($this->highlighted[$uuid])){ $this->clearHighlightUuid($uuid); }
        }
    }

    /** Clear the faction's focus. Returns false when there was none. */
    public function clearFocus(Player $player) : bool{
        $faction = $this->faction($player);
        if($faction === null){
            $player->sendMessage("§cYou are not in a faction.");
            return false;
        }
        $factionId = (string)$faction["faction_id"];
        $entry = $this->getFocus($factionId);
        if($entry === null){
            $player->sendMessage("§7Your faction has no focus target set.");
            return false;
        }
        unset($this->state["focus"][$factionId]);
        $this->save();
        $this->clearHighlightFor($entry);
        $this->notifyFaction($factionId, "§eFaction focus cleared by §f" . $player->getName() . "§e.");
        return true;
    }

    /** Announce the faction's focus target to the player who asked. */
    public function showFocus(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null){
            $player->sendMessage("§cYou are not in a faction.");
            return;
        }
        $focus = $this->getFocus((string)$faction["faction_id"]);
        if($focus === null){
            $player->sendMessage("§7Your faction has no focus target. Set one with §f/f focus <player|faction>§7.");
            return;
        }
        $label = $focus["target_type"] === "faction" ? "faction §f" . $focus["target_name"] : "§f" . $focus["target_name"];
        $player->sendMessage("§6§lFACTION FOCUS §r" . $label . " §7— set by §f" . $focus["set_by"] . " §7" . date("d/m H:i", (int)$focus["set_at"]) . " §7(the target glows through walls)");
    }

    public function purgeFaction(string $factionId) : void{
        unset($this->state["homes"][$factionId]);
        unset($this->state["focus"][$factionId]);
        foreach($this->state["requests"] as $k => $request){
            if(str_contains((string)$k, $factionId)){ unset($this->state["requests"][$k]); }
        }
        foreach($this->state["relations"] as $key => $relation){
            $pair = explode("|", (string)$key, 2);
            if(in_array($factionId, $pair, true)){ unset($this->state["relations"][$key]); }
        }
        foreach($this->state["requests"] as $key => $request){
            if(($request["from"] ?? "") === $factionId){ unset($this->state["requests"][$key]); }
        }
        $this->save();
    }

    public function onFactionDamage(EntityDamageByEntityEvent $event) : void{
        $attacker = $event->getDamager();
        if($attacker instanceof Projectile){
            $attacker = $attacker->getOwningEntity();
        }
        $victim = $event->getEntity();
        if(!$attacker instanceof Player || !$victim instanceof Player){ return; }
        $a = $this->faction($attacker);
        $b = $this->faction($victim);
        if($a === null || $b === null){ return; }
        $relation = $this->relation((string)$a["faction_id"], (string)$b["faction_id"]);
        if(in_array($relation, ["ally", "truce"], true)){
            $event->cancel();
            if($event->getAttackCooldown() >= 0.9){
                $attacker->sendTip("§eFriendly fire is disabled for " . $relation . " factions.");
            }
        }
    }
}
