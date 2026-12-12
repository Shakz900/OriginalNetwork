<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use RuntimeException;

final class FactionProgressionService{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "factions" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_progression.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["factions"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction progression save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionProgressionService.php state.");}
    }

    private function entry(string $factionId) : array{
        $entry = $this->state["factions"][$factionId] ?? [];
        return [
            "xp" => max(0, (int)($entry["xp"] ?? 0)),
            "upgrades" => is_array($entry["upgrades"] ?? null) ? $entry["upgrades"] : []
        ];
    }

    public function level(string $factionId) : int{
        $xp = $this->entry($factionId)["xp"];
        $level = 1;
        while($level < 100 && $xp >= $level * 1000){ $xp -= $level * 1000; ++$level; }
        return $level;
    }

    public function addXp(string $factionId, int $amount, string $reason) : void{
        if($amount < 1 || $amount > 100000 || $this->plugin->getDatabase()->getFactionById($factionId) === null){ return; }
        // Wiki (Stronghold): Frozen owners get a +20% faction point
        // multiplier on every faction-point gain. Guarded: the stronghold
        // service is built after this one in Main::onEnable, so a gain
        // during enable falls back to the unmultiplied amount.
        try{
            $amount = \Network\Core\Gear\CosmicBuffResolver::factionPoints($amount, $this->plugin->getFactionStrongholds()->hasPerk($factionId, "frozen_point_multiplier"));
        }catch(\Throwable){
            // Stronghold service not ready yet; keep the base amount.
        }
        $original = $this->state["factions"][$factionId] ?? null;
        $before = $this->entry($factionId);
        $oldLevel = $this->level($factionId);
        $before["xp"] = min(2000000000, $before["xp"] + $amount);
        $this->state["factions"][$factionId] = $before;
        try{ $this->save(); }catch(\Throwable $exception){
            if($original === null){ unset($this->state["factions"][$factionId]); }else{ $this->state["factions"][$factionId] = $original; }
            $this->plugin->getLogger()->error("Faction XP could not be saved: " . $exception->getMessage());
            return;
        }
        $newLevel = $this->level($factionId);
        if($newLevel > $oldLevel){
            $faction = $this->plugin->getDatabase()->getFactionById($factionId);
            $this->plugin->getServer()->broadcastMessage("§6FACTION LEVEL UP §8» §f" . ($faction["name"] ?? "Faction") . " §7reached level §e" . $newLevel . "§7!");
            $this->plugin->getHistory()->record("faction_level", "system", $factionId, (string)($faction["name"] ?? ""), "Reached faction level " . $newLevel . " from " . $reason, 4);
        }
    }

    public function upgradeLevel(string $factionId, string $upgrade) : int{
        return max(0, min(FactionUpgradeCatalog::MAX_LEVEL, (int)($this->entry($factionId)["upgrades"][$upgrade] ?? 0)));
    }

    /**
     * Wiki-named "Max Friendly Relations" /f upgrade (Factions Overview
     * §1.2 / changelog: "increases the faction relations limit to 2").
     * PLUGIN DECISION: base ally limit is 1, +1 per level (max 5 -> 6).
     * Level 1 therefore gives a limit of 2, matching the wiki figure.
     * Consumed by the diplomacy accept path — see
     * docs/BASE-DEFENCE-UPGRADES-2026-12-11.md for the wiring snippet
     * (FactionDiplomacyService is outside this piece's area).
     */
    public function allyLimit(string $factionId) : int{
        return FactionUpgradeCatalog::BASE_ALLY_LIMIT + $this->upgradeLevel($factionId, "relations");
    }

    /**
     * Pure: count a faction's current allies from a relations map keyed
     * "factionA|factionB" (sorted ids, FactionDiplomacyService::key())
     * with ["type" => "ally"|"truce"|"enemy"]. Pass decayed relations —
     * a lapsed ally (7 days, ALLY_LAPSE_SECONDS) must not count.
     */
    public static function countAllies(array $relations, string $factionId) : int{
        if($factionId === ""){ return 0; }
        $count = 0;
        foreach($relations as $key => $relation){
            if(!is_array($relation) || ($relation["type"] ?? "") !== "ally"){ continue; }
            $pair = explode("|", (string)$key);
            if(count($pair) === 2 && in_array($factionId, $pair, true)){ ++$count; }
        }
        return $count;
    }

    /**
     * Testable purchase path (no Player / Main needed): validate the
     * upgrade, debit via $debit($cost) (returns false when the bank
     * cannot pay), record the new level and persist. Returns
     * ["ok" => bool, "cost" => int, "level" => int, "error" => string]
     * with error one of "" | "unknown_upgrade" | "max_level" |
     * "insufficient_funds" | "save_failed". On "save_failed" the state
     * is restored but the debit is NOT refunded here — the caller must
     * refund (FactionProgressionService::upgrade() does, via
     * creditFactionBank).
     */
    public function purchaseUpgrade(string $factionId, string $upgrade, callable $debit) : array{
        if($factionId === "" || !FactionUpgradeCatalog::isUpgrade($upgrade)){
            return ["ok" => false, "cost" => 0, "level" => 0, "error" => "unknown_upgrade"];
        }
        $current = $this->upgradeLevel($factionId, $upgrade);
        if($current >= FactionUpgradeCatalog::MAX_LEVEL){
            return ["ok" => false, "cost" => 0, "level" => $current, "error" => "max_level"];
        }
        $next = $current + 1;
        $cost = FactionUpgradeCatalog::costFor($upgrade, $next) ?? 0;
        if($cost <= 0 || $debit($cost) !== true){
            return ["ok" => false, "cost" => $cost, "level" => $current, "error" => "insufficient_funds"];
        }
        $original = $this->state["factions"][$factionId] ?? null;
        $before = $this->entry($factionId);
        $before["upgrades"][$upgrade] = $next;
        $this->state["factions"][$factionId] = $before;
        try{
            $this->save();
        }catch(\Throwable $exception){
            if($original === null){ unset($this->state["factions"][$factionId]); }else{ $this->state["factions"][$factionId] = $original; }
            if(isset($this->plugin)){ $this->plugin->getLogger()->error("Faction upgrade save failed: " . $exception->getMessage()); }
            return ["ok" => false, "cost" => $cost, "level" => $current, "error" => "save_failed"];
        }
        return ["ok" => true, "cost" => $cost, "level" => $next, "error" => ""];
    }

    public function bonusPower(string $factionId) : int{
        // Wiki (Factions Overview): the "Faction Power Boost" /f upgrade gives a base power value of up to +100.
        // Our power/territory upgrades cap at +35 total (5*5 + 5*2); the +100 wiki cap cannot be reached without
        // changing this formula, which tests/faction-progression.php pins (power 2 + territory 3 = 16).
        return $this->upgradeLevel($factionId, "power") * 5 + $this->upgradeLevel($factionId, "territory") * 2;
    }

    /** Wiki (Outpost): the Outpost Control faction upgrade speeds up outpost capture. +10% capture speed per level. */
    public function captureSpeedPercent(string $factionId) : int{
        return $this->upgradeLevel($factionId, "outpost") * 10;
    }

    public function memberLimitBonus(string $factionId) : int{
        return $this->upgradeLevel($factionId, "members") * 5;
    }

    public function incomePercent(string $factionId) : int{
        return $this->upgradeLevel($factionId, "income") * 10;
    }

    public function upgrade(Player $player, string $upgrade) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"] ?? "", ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can purchase upgrades.");
            return false;
        }
        if(!FactionUpgradeCatalog::isUpgrade($upgrade)){
            $player->sendMessage("§cUpgrade types: " . implode(", ", FactionUpgradeCatalog::ids()) . ".");
            return false;
        }
        $id = (string)$faction["faction_id"];
        $result = $this->purchaseUpgrade($id, $upgrade, fn(int $cost) : bool => $this->plugin->getEconomy()->debitFactionBank($player, $cost, "Faction " . $upgrade . " upgrade to level " . ($this->upgradeLevel($id, $upgrade) + 1)));
        if(!$result["ok"]){
            if($result["error"] === "max_level"){ $player->sendMessage("§eThat upgrade is already maximum level."); return false; }
            if($result["error"] === "save_failed"){
                $this->plugin->getEconomy()->creditFactionBank($id, (int)$result["cost"], "Refund: failed faction upgrade save");
                $player->sendMessage("§cUpgrade could not be saved; your bank was refunded.");
                return false;
            }
            $player->sendMessage("§cUpgrade purchase failed. Check your faction bank balance.");
            return false;
        }
        $next = (int)$result["level"];
        $cost = (int)$result["cost"];
        $player->sendMessage("§a" . ucfirst($upgrade) . " upgrade reached level " . $next . " §7(cost: $" . number_format($cost) . ").");
        $this->plugin->getServer()->broadcastMessage("§6FACTION UPGRADE §8» §f" . $faction["name"] . " §7purchased " . ucfirst($upgrade) . " §elevel " . $next . "§7.");
        return true;
    }

    public function show(Player $player) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou are not in a faction."); return; }
        $id = (string)$faction["faction_id"];
        $entry = $this->entry($id);
        $level = $this->level($id);
        $remaining = $level * 1000;
        $progress = $entry["xp"];
        for($i = 1; $i < $level; ++$i){ $progress -= $i * 1000; }
        $player->sendMessage("§6§lFACTION PROGRESSION §8» §f" . $faction["name"]);
        $player->sendMessage("§7Level §e" . $level . " §8| §7XP §f" . $progress . "/" . $remaining);
        $player->sendMessage("§7Upgrades §8| §fTerritory " . $this->upgradeLevel($id, "territory") . "/5 §7Power " . $this->upgradeLevel($id, "power") . "/5 §7Income " . $this->upgradeLevel($id, "income") . "/5 §7Members " . $this->upgradeLevel($id, "members") . "/5 §7Outpost " . $this->upgradeLevel($id, "outpost") . "/5 §7Relations " . $this->upgradeLevel($id, "relations") . "/5");
        $player->sendMessage("§7Bonuses: §a+" . $this->bonusPower($id) . " power §8| §a+" . $this->incomePercent($id) . "% income §8| §a+" . $this->memberLimitBonus($id) . " member slots §8| §a+" . $this->captureSpeedPercent($id) . "% outpost capture speed §8| §a" . $this->allyLimit($id) . " ally slots");
        $player->sendMessage("§7Purchase: §f/f upgrade <territory|power|income|members|outpost|relations>");
    }

    public function purgeFaction(string $factionId) : void{
        if(isset($this->state["factions"][$factionId])){
            unset($this->state["factions"][$factionId]);
            $this->save();
        }
    }
}
