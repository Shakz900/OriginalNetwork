<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\HolyWhiteNegationRules;
use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * CosmicPE Inventory Pets — ownership, levelling, cooldowns, Rare Candy.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Inventory_Pets): right-click the pet in
 * hand to use it; each use grants that pet XP (amount unpublished — plugin
 * default in InventoryPetCatalog); each pet has its own max level; a Rare
 * Candy adds +1 level and only one candy may be applied per pet every
 * 24 hours. Pets are items in the inventory; this service owns the per-player
 * pet state (level/XP/cooldowns/pending bonuses), the live layer owns the
 * items themselves (InventoryPetItems / InventoryPetListener).
 *
 * Pending bonuses (Enchanter +1%, Blackscroll +1%, Crystal Golem +0.5%) are
 * stored here and consumed exactly once by the live layer — a bonus can
 * never be spent twice, and a pet use that fails (cooldown / max level)
 * grants nothing. Cross-system: XP Booster multiplies vanilla XP gains
 * (see xpBoostMultiplier, consumed by the mining/combat XP paths); Sell Bot
 * sets an autosell window; Titan/Banshee-style combat buffs are returned as
 * structured effects for the listener to apply as PocketMine effects.
 *
 * Pure except for the JSON file: no PocketMine dependency, covered by
 * tests/run.php. State is bounded: one record per owned pet per player.
 */
final class InventoryPetService{
    public const RARE_CANDY_SECONDS = 86400; // wiki: one candy per pet per 24h
    public const MAX_PETS_PER_PLAYER = 38; // one of each catalogue pet

    /** @var array{version: int, players: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "players" => []];

    public function __construct(private string $path){ $this->load(); }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["players"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist inventory pet data."); }
    }

    /** @return array<string, mixed> */
    private function playerState(string $uuid) : array{
        $this->state["players"][$uuid] ??= ["pets" => [], "pending" => [], "xp_boost_until" => 0, "autosell_until" => 0, "holy_negation_until" => 0];
        return $this->state["players"][$uuid];
    }

    /** Grant a pet at level 1. False when unknown, already owned, or at the cap. */
    public function grantPet(string $uuid, string $petId) : bool{
        if(!InventoryPetCatalog::exists($petId) || $uuid === ""){ return false; }
        $state = $this->playerState($uuid);
        if(isset($state["pets"][$petId])){ return false; }
        if(count($state["pets"]) >= self::MAX_PETS_PER_PLAYER){ return false; }
        $state["pets"][$petId] = ["level" => 1, "xp" => 0, "last_used" => 0, "last_candy" => 0];
        $this->state["players"][$uuid] = $state;
        $this->save();
        return true;
    }

    public function ownsPet(string $uuid, string $petId) : bool{
        return isset($this->playerState($uuid)["pets"][$petId]);
    }

    public function levelOf(string $uuid, string $petId) : int{
        return (int)($this->playerState($uuid)["pets"][$petId]["level"] ?? 0);
    }

    public function cooldownRemaining(string $uuid, string $petId, ?int $now = null) : int{
        $now ??= time();
        $pet = $this->playerState($uuid)["pets"][$petId] ?? null;
        if($pet === null){ return 0; }
        $cooldown = InventoryPetCatalog::cooldownFor($petId, (int)$pet["level"]);
        return max(0, (int)$pet["last_used"] + $cooldown - $now);
    }

    /**
     * Use a pet (right-click). Returns ["ok"=>bool, "error"=>?string,
     * "effect"=>?array, "level"=>int, "leveled_up"=>bool]. A failed use
     * (unknown / not owned / on cooldown / pet-silenced) grants no XP and
     * sets no cooldown — cooldown exploits (spamming a failed use to reset
     * the timer) are impossible because last_used only moves on success.
     */
    public function usePet(string $uuid, string $petId, ?int $now = null) : array{
        $now ??= time();
        $pet = InventoryPetCatalog::get($petId);
        if($pet === null){ return ["ok" => false, "error" => "unknown_pet", "effect" => null, "level" => 0, "leveled_up" => false]; }
        $state = $this->playerState($uuid);
        if(!isset($state["pets"][$petId])){ return ["ok" => false, "error" => "not_owned", "effect" => null, "level" => 0, "leveled_up" => false]; }
        if($this->isPetSilenced($uuid, $now)){ return ["ok" => false, "error" => "silenced", "effect" => null, "level" => (int)$state["pets"][$petId]["level"], "leveled_up" => false]; }
        if($this->cooldownRemaining($uuid, $petId, $now) > 0){ return ["ok" => false, "error" => "cooldown", "effect" => null, "level" => (int)$state["pets"][$petId]["level"], "leveled_up" => false]; }
        $record = $state["pets"][$petId];
        $record["xp"] = (int)$record["xp"] + (int)$pet["xp_per_use"];
        $record["last_used"] = $now;
        $leveledUp = false;
        while((int)$record["level"] < (int)$pet["max_level"] && (int)$record["xp"] >= InventoryPetCatalog::xpForNextLevel((int)$record["level"])){
            $record["xp"] -= InventoryPetCatalog::xpForNextLevel((int)$record["level"]);
            $record["level"] = (int)$record["level"] + 1;
            $leveledUp = true;
        }
        if((int)$record["level"] >= (int)$pet["max_level"]){ $record["xp"] = 0; }
        $state["pets"][$petId] = $record;
        $effect = $pet["effect"];
        $effect["duration"] = InventoryPetCatalog::durationFor($petId, (int)$record["level"]);
        $effect["pet"] = $petId;
        $effect["level"] = (int)$record["level"];
        // Pending one-shot bonuses are recorded, never applied twice.
        // The bonus scales with the pet's level at use time: Enchanter
        // +1%/level (up to +10%), Blackscroll +1%/level, Crystal Golem
        // +0.5%/level (up to +5% — wiki: "increases application chance
        // of armour set crystals by up to 5%").
        if(in_array($effect["kind"], ["next_enchant_bonus", "next_blackscroll_bonus", "next_crystal_bonus"], true)){
            $state["pending"][$effect["kind"]] = (float)$effect["percent"] * (int)$record["level"];
        }
        if($effect["kind"] === "xp_boost"){ $state["xp_boost_until"] = $now + (int)($effect["duration"] > 0 ? $effect["duration"] : 300); }
        if($effect["kind"] === "autosell"){ $state["autosell_until"] = $now + 60; }
        // Banshee (level 10): "Negates enemy Holy White Scrolls (5s)"
        // (wiki: Inventory Pets). The window is read by
        // HolyWhiteScrollListener when this player kills someone.
        if($petId === "banshee" && (int)$record["level"] >= HolyWhiteNegationRules::BANSHEE_REQUIRED_LEVEL){
            $state["holy_negation_until"] = $now + HolyWhiteNegationRules::BANSHEE_NEGATION_SECONDS;
        }
        $this->state["players"][$uuid] = $state;
        $this->save();
        return ["ok" => true, "error" => null, "effect" => $effect, "level" => (int)$record["level"], "leveled_up" => $leveledUp, "xp_gained" => (int)$pet["xp_per_use"], "xp" => (int)$record["xp"], "xp_needed" => InventoryPetCatalog::xpForNextLevel((int)$record["level"])];
    }

    /**
     * Rare Candy: +1 level, at most once per pet per 24 hours (wiki), only
     * when the pet is not on cooldown, and never past max level. The candy
     * is consumed by the caller only when this returns true — a failed
     * attempt never eats the candy (anti-exploit).
     */
    public function applyRareCandy(string $uuid, string $petId, ?int $now = null) : array{
        $now ??= time();
        $pet = InventoryPetCatalog::get($petId);
        if($pet === null){ return ["ok" => false, "error" => "unknown_pet", "level" => 0]; }
        $state = $this->playerState($uuid);
        if(!isset($state["pets"][$petId])){ return ["ok" => false, "error" => "not_owned", "level" => 0]; }
        $record = $state["pets"][$petId];
        if((int)$record["level"] >= (int)$pet["max_level"]){ return ["ok" => false, "error" => "max_level", "level" => (int)$record["level"]]; }
        // last_candy 0 means "never used" — only enforce the 24h rule
        // after a candy has actually been applied once.
        if((int)$record["last_candy"] > 0 && $now - (int)$record["last_candy"] < self::RARE_CANDY_SECONDS){ return ["ok" => false, "error" => "candy_cooldown", "level" => (int)$record["level"], "retry_in" => self::RARE_CANDY_SECONDS - ($now - (int)$record["last_candy"])]; }
        if($this->cooldownRemaining($uuid, $petId, $now) > 0){ return ["ok" => false, "error" => "cooldown", "level" => (int)$record["level"]]; }
        $record["level"] = (int)$record["level"] + 1;
        $record["xp"] = 0;
        $record["last_candy"] = $now;
        // Wiki (CosmicSky, same mechanic family): applying a candy triggers
        // the pet's cooldown. CosmicPE wiki does not state this; labelled
        // plugin default, matching the sister-server rule.
        $record["last_used"] = $now;
        $state["pets"][$petId] = $record;
        $this->state["players"][$uuid] = $state;
        $this->save();
        return ["ok" => true, "error" => null, "level" => (int)$record["level"]];
    }

    /** Consume a pending one-shot bonus exactly once; returns 0 when none. */
    public function consumePendingBonus(string $uuid, string $kind) : float{
        $state = $this->playerState($uuid);
        $value = (float)($state["pending"][$kind] ?? 0.0);
        if($value <= 0){ return 0.0; }
        unset($state["pending"][$kind]);
        $this->state["players"][$uuid] = $state;
        $this->save();
        return $value;
    }

    public function pendingBonuses(string $uuid) : array{
        return $this->playerState($uuid)["pending"] ?? [];
    }

    /** Vanilla XP multiplier from the XP Booster pet (1.425x while active). */
    public function xpBoostMultiplier(string $uuid, ?int $now = null) : float{
        $now ??= time();
        return (int)($this->playerState($uuid)["xp_boost_until"] ?? 0) > $now ? 1.425 : 1.0;
    }

    public function autosellActive(string $uuid, ?int $now = null) : bool{
        $now ??= time();
        return (int)($this->playerState($uuid)["autosell_until"] ?? 0) > $now;
    }

    /** Stitches pet: silence enemy pets in range. $until is an absolute timestamp. */
    public function silencePets(string $uuid, int $until) : void{
        $state = $this->playerState($uuid);
        $state["pet_silenced_until"] = max((int)($state["pet_silenced_until"] ?? 0), $until);
        $this->state["players"][$uuid] = $state;
        $this->save();
    }

    public function isPetSilenced(string $uuid, ?int $now = null) : bool{
        $now ??= time();
        return (int)($this->playerState($uuid)["pet_silenced_until"] ?? 0) > $now;
    }

    /**
     * Banshee holy-white negation window: true while a level-10 Banshee
     * use is within its 5s window (wiki: Inventory Pets). Read by
     * HolyWhiteScrollListener when this player kills someone.
     */
    public function holyNegationActive(string $uuid, ?int $now = null) : bool{
        $now ??= time();
        return (int)($this->playerState($uuid)["holy_negation_until"] ?? 0) > $now;
    }

    /** @return array<string, array<string, mixed>> pet id => record. */
    public function petsOf(string $uuid) : array{
        return $this->playerState($uuid)["pets"] ?? [];
    }
}
