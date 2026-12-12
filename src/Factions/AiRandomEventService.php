<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\item\Item;

/**
 * Random fun events — spice, not systems. One roll per AI faction
 * per minute tick, 1-in-60 chance, and at most one event per
 * faction per hour. Every event has REAL consequences (an item
 * moves, a record is written, a chat line goes out) and is recorded
 * in the service's own state file (ai_random_events.json).
 *
 * Event types:
 * - lucky_find: a member finds a real enchant book (the Enchanter
 *   lottery, same as the player's books) and it goes into their
 *   vault, announced in faction chat.
 * - dupe_hunter: a member who loves hunting for dupes / testing for
 *   exploits claims they found one ("I just put 10 god sets in the
 *   faction home chest"). DESIGN DECISION — FALSE ALARM: the "dupe"
 *   is a miscount of sets the faction already owned. The chest is
 *   counted, the count is unchanged, NO new items are created, the
 *   hunter's credibility (dupeSense) drops, and the false alarm is
 *   recorded in memory + the social graph. A real dupe would silently
 *   break the economy, and this game has no legitimate dupe — so the
 *   hunter is wrong, and the AI learns from it.
 * - surprise_envoy: an envoy drops early — announcement + a real
 *   item (a random book) into a member's vault. Not a second envoy
 *   system: no envoy timer, no envoy world object, just the drop.
 * - rival_showing_up: a rival faction member is spotted near the
 *   faction's base — faction chat call with who + where (the base
 *   chunk), recorded in memory; the faction's next skirmish is
 *   likelier (a watch flag the derp system reads).
 * - god_gear_gank: the social graph knows someone carries god gear —
 *   the faction plans a Warzone gank on them with the real facts
 *   (who, what, how many kills) and records the target.
 */
final class AiRandomEventService{
    /** 1-in-60 per minute tick ≈ 1 event per faction per hour, on average. */
    public const ROLL_DENOMINATOR = 60;
    /** At most one event per faction per hour, hard cap. */
    public const MIN_GAP_SECONDS = 3600;

    /** @var array{lastEventAt: array<string, int>, dupeSense: array<string, int>, watch: array<string, int>, log: array<int, array<string, mixed>>} */
    private array $state = ["lastEventAt" => [], "dupeSense" => [], "watch" => [], "log" => [], "gankTargets" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "ai_random_events.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ return; }
        $decoded = json_decode((string)@file_get_contents($this->path), true);
        if(is_array($decoded)){ $this->state = array_replace($this->state, $decoded); }
    }

    private function save() : void{
        @file_put_contents($this->path, json_encode($this->state, JSON_PRETTY_PRINT));
    }

    /** The hunter's credibility: 100 = trusted, drops on a false alarm. */
    public function dupeSense(string $aiName) : int{
        return (int)($this->state["dupeSense"][$aiName] ?? 100);
    }

    /** Whether a faction is on rival watch (a rival was just spotted near its base). */
    public function onWatch(string $factionId, int $now) : bool{
        return ($this->state["watch"][$factionId] ?? 0) > $now;
    }

    /** @return array<int, array<string, mixed>> the event log, newest first. */
    public function log() : array{ return array_reverse($this->state["log"]); }

    /** Minute tick: roll once per AI faction. */
    public function tick(int $now) : void{
        foreach($this->plugin->getFactionCampaign()->getFactions() as $faction){
            $factionId = (string)($faction["id"] ?? "");
            if($factionId === ""){ continue; }
            $last = (int)($this->state["lastEventAt"][$factionId] ?? 0);
            if($now - $last < self::MIN_GAP_SECONDS){ continue; }
            if(random_int(1, self::ROLL_DENOMINATOR) !== 1){ continue; }
            $types = ["lucky_find", "dupe_hunter", "surprise_envoy", "rival_showing_up"];
            if(($this->plugin->getSocialGraph()?->godGear() ?? []) !== []){ $types[] = "god_gear_gank"; }
            $type = $types[array_rand($types)];
            $this->fire($faction, $type, $now);
        }
    }

    /** Fire one event for a faction now (used by the tick and by tests). Returns the event record. */
    public function fire(array $faction, string $type, int $now) : array{
        $factionId = (string)($faction["id"] ?? "");
        $factionName = (string)($faction["name"] ?? $factionId);
        $members = $faction["members"] ?? [];
        $member = $members !== [] ? $members[array_rand($members)] : null;
        $memberName = (string)($member["name"] ?? "a scout");
        $record = ["type" => $type, "faction" => $factionId, "member" => $memberName, "at" => $now, "detail" => ""];
        switch($type){
            case "lucky_find":
                $book = $this->randomBook();
                $record["detail"] = $memberName . " found a " . $book->getName() . " while grinding.";
                $this->giveToMemberVault($memberName, $book);
                $this->announce("§6" . $factionName . " §7— §f" . $memberName . " §7just found a §d" . $book->getName() . "§7! Lucky.");
                break;
            case "dupe_hunter":
                $record = $this->fireDupeHunter($faction, $memberName, $now, $record);
                break;
            case "surprise_envoy":
                $book = $this->randomBook();
                $record["detail"] = "A surprise envoy dropped a " . $book->getName() . " for " . $memberName . ".";
                $this->giveToMemberVault($memberName, $book);
                $this->announce("§6" . $factionName . " §7— §eSURPRISE ENVOY! §f" . $memberName . " §7caught a §d" . $book->getName() . "§7.");
                break;
            case "rival_showing_up":
            default:
                $record = $this->fireRivalShowingUp($faction, $factionName, $now, $record);
                break;
            case "god_gear_gank":
                $record = $this->fireGodGearGank($faction, $factionName, $memberName, $now, $record);
                break;
        }
        $this->state["lastEventAt"][$factionId] = $now;
        $this->state["log"][] = $record;
        if(count($this->state["log"]) > 100){ $this->state["log"] = array_slice($this->state["log"], -100); }
        $this->save();
        return $record;
    }

    /**
     * The dupe hunter's false alarm, played out for real: they claim
     * 10 god sets appeared in the faction home chest. We count the
     * chest (the member's vault, the faction's real storage): the
     * count is exactly what the faction already owned — the hunter
     * counted the sets they already had twice. No new items are
     * created, the hunter's dupeSense drops by 25, and the false
     * alarm is recorded in the social graph + big memory so other AI
     * stop trusting their dupe calls.
     */
    private function fireDupeHunter(array $faction, string $memberName, int $now, array $record) : array{
        $factionId = (string)($faction["id"] ?? "");
        $vaults = $this->plugin->getPlayerVaults();
        $before = 0;
        foreach($faction["members"] ?? [] as $m){
            $uuid = PlayerFactionAiService::aiUuid((string)($m["name"] ?? ""));
            foreach([1, 2] as $vaultNo){
                foreach($vaults->contents($uuid, $vaultNo) as $item){
                    if($item !== null && CosmicEnchantItemCodec::readSetId($item) !== null){ $before++; }
                }
            }
        }
        $sense = max(0, $this->dupeSense($memberName) - 25);
        $this->state["dupeSense"][$memberName] = $sense;
        $record["detail"] = $memberName . " claimed a dupe (10 god sets in the chest). Counted: " . $before . " sets, exactly what the faction already owned. FALSE ALARM — dupeSense now " . $sense . ".";
        $graph = $this->plugin->getSocialGraph();
        if($graph !== null){
            $graph->recordMemory($memberName, (string)($faction["name"] ?? $factionId), "dupe_false_alarm", "Claimed a dupe; the chest count was unchanged. Credibility now " . $sense . ".", $now);
        }
        $this->announce("§6" . (string)($faction["name"] ?? $factionId) . " §7— §f" . $memberName . "§7: \"oh I found a dupe guys check the chest I just put 10 god sets in there\" … counted: §f" . $before . " §7sets, the same ones we already had. False alarm. §8(dupeSense " . $sense . ")");
        return $record;
    }

    private function fireRivalShowingUp(array $faction, string $factionName, int $now, array $record) : array{
        $factionId = (string)($faction["id"] ?? "");
        $rivals = [];
        foreach($this->plugin->getFactionCampaign()->getFactions() as $other){
            if((string)($other["id"] ?? "") !== $factionId){ $rivals[] = $other; }
        }
        if($rivals === []){
            $record["detail"] = "No rival factions exist to show up.";
            return $record;
        }
        $rival = $rivals[array_rand($rivals)];
        $rivalName = (string)($rival["name"] ?? "a rival");
        $rivalMember = ($rival["members"] ?? []) !== [] ? (string)($rival["members"][array_rand($rival["members"])]["name"] ?? $rivalName) : $rivalName;
        $claims = $this->plugin->getFactionTerritory()->claims();
        $where = "near their base";
        foreach($claims as $key => $claim){
            if((string)($claim["faction_id"] ?? "") === $factionId){
                $parts = explode(":", $key);
                $where = "at chunk " . ($parts[1] ?? "?") . ", " . ($parts[2] ?? "?") . " — right outside their base";
                break;
            }
        }
        $record["detail"] = $rivalMember . " (" . $rivalName . ") showed up " . $where . ".";
        $this->state["watch"][$factionId] = $now + 3600;
        $graph = $this->plugin->getSocialGraph();
        if($graph !== null){
            $graph->recordMemory($rivalMember, $factionId, "spotted", "Spotted " . $where . " by " . $factionName . ".", $now);
        }
        $this->announce("§6" . $factionName . " §7— §c" . $rivalMember . " §7(" . $rivalName . ") §7was just spotted " . $where . ". Watch the walls.");
        return $record;
    }

    /** A random enchant book from the Enchanter's lottery (same odds as the player's books). */
    private function randomBook() : Item{
        $catalog = $this->plugin->getEnchantments()->all();
        $ids = array_keys($catalog);
        $id = $ids[array_rand($ids)];
        $def = $catalog[$id];
        return CosmicEnchantItemCodec::makeBook($id, 1, random_int(45, 100), random_int(0, 25), $def->name, $def->tier->value, $def->maximumLevel);
    }

    /**
     * God-gear gank planning (Shaakir 2026-12-11 23:25 GMT): when the
     * social graph knows someone carries god gear, the faction plans a
     * Warzone gank on them — with REAL facts from the gear record (who,
     * what, how many kills). The gank target is recorded in state so
     * patrols can act on it; the gear can really be taken, because
     * Warzone deaths drop inventory (no keep-inventory rule outside
     * practice matches — see docs/LIVING-WORLD-2026-12-11.md).
     */
    private function fireGodGearGank(array $faction, string $factionName, string $memberName, int $now, array $record) : array{
        $gear = $this->plugin->getSocialGraph()?->godGear() ?? [];
        if($gear === []){
            $record["detail"] = "No god gear known — nothing to gank.";
            return $record;
        }
        $known = array_values($gear)[array_rand(array_values($gear))];
        $owner = (string)($known["owner"] ?? "someone");
        $item = (string)($known["item"] ?? "a god set");
        $kills = (int)($known["kills"] ?? 0);
        $record["detail"] = $memberName . " wants to gank " . $owner . " in the Warzone and take their " . $item . " (" . $kills . " kills).";
        $this->state["gankTargets"][$owner] = ["owner" => $owner, "item" => $item, "kills" => $kills, "by" => (string)($faction["id"] ?? ""), "at" => $now];
        $this->announce("§6" . $factionName . " §7— §f" . $memberName . " §7» rah guys that's a mad §d" . $item . "§7, one tap bow. Did you know §f" . $owner . " §7has it and killed §f" . $kills . " §7with it? We should gank them next time we see them in Warzone and take it off them.");
        return $record;
    }

    /** Planned ganks (owner => target record), from god-gear gossip. */
    public function gankTargets() : array{ return $this->state["gankTargets"] ?? []; }

    private function giveToMemberVault(string $memberName, Item $item) : void{
        $vaults = $this->plugin->getPlayerVaults();
        $uuid = PlayerFactionAiService::aiUuid($memberName);
        foreach([1, 2] as $vaultNo){
            $contents = $vaults->contents($uuid, $vaultNo);
            for($slot = 0; $slot < \Network\Core\Player\PlayerVaultService::VAULT_SLOTS; $slot++){
                if(!isset($contents[$slot])){
                    $vaults->setItem($uuid, $vaultNo, $slot, $item);
                    return;
                }
            }
        }
    }

    private function announce(string $line) : void{
        $this->plugin->getServer()->broadcastMessage($line);
    }
}
