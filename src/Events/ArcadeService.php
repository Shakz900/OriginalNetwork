<?php
declare(strict_types=1);

namespace Network\Core\Events;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * CosmicPE Arcade (wiki: /warp arcade). This was missing entirely before
 * chunk 2 — no service, no warp, no rules. Implemented from the wiki
 * Arcade page (re-read 2026-12-11):
 *
 * - 1v1 side and teams side. A 1v1 starts on the first hit; other nearby
 *   players are vanished temporarily. On the teams side a fight does NOT
 *   cloak other factions, and friendly fire is enabled.
 * - Holy White Scroll negation is 100% in the Arcade.
 * - Players can enter the SafeZone while combat-tagged, but cannot ender
 *   pearl INTO the SafeZone.
 * - Hardpoint: the zone rotates every 90s; 1 point per 5s of uncontested
 *   control; first to 100 points wins.
 * - Destroy the Core: the core has 500 health (500 mines); the final blow
 *   wins the game.
 * - Rewards go to /collect (pending rewards here, claimed with /arcade
 *   collect) — the wiki publishes no Arcade reward amounts, so the
 *   money/XP/voucher values below are labelled PLUGIN DEFAULTs.
 */
final class ArcadeService{
    public const WORLD_NAME = "arcade";
    /** PLUGIN DEFAULT: the wiki publishes no Arcade reward amounts. */
    public const WIN_MONEY = 5000;
    public const WIN_XP = 5000;
    public const LOSE_MONEY = 500;
    public const LOSE_XP = 500;

    private Main $plugin;
    private string $path;
    /** @var array<string, array{money: int, xp: int, vouchers: string[]}> uuid => pending rewards */
    private array $pending = [];
    /** @var array<string, array{side: string, a: string, b: string, started_at: int}> */
    private array $duels = [];
    /** @var array{points: array<string, int>, zone_started_at: int, controlling: string}|null */
    private ?array $hardpoint = null;
    private int $coreHealth = ArcadeRules::CORE_HEALTH;
    private ?string $coreWinner = null;

    public function __construct(Main $plugin){
        $this->plugin = $plugin;
        $this->path = $plugin->getDataFolder() . "arcade.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->pending = [];
            $this->save();
            return;
        }
        $this->pending = is_array($decoded["pending"] ?? null) ? $decoded["pending"] : [];
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "pending" => $this->pending], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new \RuntimeException("Unable to persist arcade rewards."); }
    }

    public function isInArcade(Player $player) : bool{
        return $player->getWorld()->getFolderName() === self::WORLD_NAME;
    }

    public function sendToArcade(Player $player) : void{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded(self::WORLD_NAME);
        $player->teleport($world->getSafeSpawn());
        $player->sendMessage("§6§lARCADE §8>> §eWelcome to the Arcade. §f/warp arcade §7— 1v1 and teams, Hardpoint and Destroy the Core.");
    }

    /** A hit on the 1v1 side starts a duel (wiki: 1v1 starts on hit). */
    public function startDuelOnHit(Player $attacker, Player $victim) : ?string{
        if(!$this->isInArcade($attacker) || !$this->isInArcade($victim)){ return null; }
        $a = $attacker->getUniqueId()->toString();
        $b = $victim->getUniqueId()->toString();
        $key = $a < $b ? $a . "|" . $b : $b . "|" . $a;
        if(isset($this->duels[$key])){ return $key; }
        $this->duels[$key] = ["side" => "1v1", "a" => $a, "b" => $b, "started_at" => time()];
        $attacker->sendMessage("§6§lARCADE §8>> §e1v1 started against §f" . $victim->getName() . "§e. Nearby players are hidden for the fight.");
        $victim->sendMessage("§6§lARCADE §8>> §e1v1 started against §f" . $attacker->getName() . "§e. Nearby players are hidden for the fight.");
        return $key;
    }

    public function endDuel(string $winnerUuid, string $loserUuid) : void{
        foreach($this->duels as $key => $duel){
            if(($duel["a"] === $winnerUuid && $duel["b"] === $loserUuid) || ($duel["a"] === $loserUuid && $duel["b"] === $winnerUuid)){
                unset($this->duels[$key]);
            }
        }
        $this->award($winnerUuid, self::WIN_MONEY, self::WIN_XP, ["legendary"]);
        $this->award($loserUuid, self::LOSE_MONEY, self::LOSE_XP, []);
    }

    /** @return array<string, array{side: string, a: string, b: string, started_at: int}> */
    public function duels() : array{ return $this->duels; }

    public function isDueling(string $uuid) : bool{
        foreach($this->duels as $duel){
            if($duel["a"] === $uuid || $duel["b"] === $uuid){ return true; }
        }
        return false;
    }

    // ---- Hardpoint ----

    public function startHardpoint(?int $now = null) : void{
        $this->hardpoint = ["points" => [], "zone_started_at" => $now ?? time(), "controlling" => ""];
    }

    /**
     * One Hardpoint tick: $controllingTeam holds the zone uncontested for
     * $seconds. 1 point per 5s; first to 100 wins and the game ends.
     * Returns the winning team, or null.
     */
    public function hardpointTick(string $controllingTeam, int $seconds, ?int $now = null) : ?string{
        if($this->hardpoint === null){ $this->startHardpoint($now); }
        $now ??= time();
        if($now - (int)$this->hardpoint["zone_started_at"] >= ArcadeRules::HARDPOINT_ZONE_ROTATE_SECONDS){
            $this->hardpoint["zone_started_at"] = $now;
            $this->hardpoint["controlling"] = "";
        }
        if($controllingTeam === ""){ return null; }
        $this->hardpoint["controlling"] = $controllingTeam;
        $points = (int)($this->hardpoint["points"][$controllingTeam] ?? 0) + ArcadeRules::hardpointPoints($seconds);
        $this->hardpoint["points"][$controllingTeam] = $points;
        if(ArcadeRules::hardpointWon($points)){
            $winner = $controllingTeam;
            $this->hardpoint = null;
            return $winner;
        }
        return null;
    }

    public function hardpointPoints(string $team) : int{
        return (int)($this->hardpoint["points"][$team] ?? 0);
    }

    // ---- Destroy the Core ----

    public function coreHealth() : int{ return $this->coreHealth; }

    /**
     * Damage the core. Returns the winning team when the final blow lands
     * (core at 0), otherwise null. The core resets for the next game.
     */
    public function damageCore(string $team, int $amount) : ?string{
        if($this->coreWinner !== null){ return $this->coreWinner; }
        $this->coreHealth = max(0, $this->coreHealth - max(0, $amount));
        if($this->coreHealth <= 0){
            $this->coreWinner = $team;
            $this->coreHealth = ArcadeRules::CORE_HEALTH;
            return $team;
        }
        return null;
    }

    public function coreWinner() : ?string{ return $this->coreWinner; }

    public function resetCore() : void{ $this->coreHealth = ArcadeRules::CORE_HEALTH; $this->coreWinner = null; }

    // ---- Rewards (/collect) ----

    private function award(string $uuid, int $money, int $xp, array $vouchers) : void{
        $entry = $this->pending[$uuid] ?? ["money" => 0, "xp" => 0, "vouchers" => []];
        $entry["money"] += $money;
        $entry["xp"] += $xp;
        foreach($vouchers as $tier){ $entry["vouchers"][] = (string)$tier; }
        $this->pending[$uuid] = $entry;
        $this->save();
    }

    /** @return array{money: int, xp: int, vouchers: string[]} */
    public function pendingRewards(string $uuid) : array{
        return $this->pending[$uuid] ?? ["money" => 0, "xp" => 0, "vouchers" => []];
    }

    /** Claim pending Arcade rewards. Returns what was claimed. */
    public function collect(Player $player) : array{
        $uuid = $player->getUniqueId()->toString();
        $entry = $this->pending[$uuid] ?? ["money" => 0, "xp" => 0, "vouchers" => []];
        if($entry["money"] <= 0 && $entry["xp"] <= 0 && $entry["vouchers"] === []){
            $player->sendMessage("§6§lARCADE §8>> §eYou have no Arcade rewards to collect.");
            return $entry;
        }
        if($entry["money"] > 0){ $this->plugin->getEconomy()->credit($uuid, $entry["money"], "arcade reward"); }
        if($entry["xp"] > 0){ $player->getXpManager()->addXp($entry["xp"]); }
        foreach($entry["vouchers"] as $tier){
            $player->getInventory()->addItem(CosmicEnchantItemCodec::makeVoucher($tier));
        }
        unset($this->pending[$uuid]);
        $this->save();
        $player->sendMessage("§6§lARCADE §8>> §aCollected §f$" . number_format($entry["money"]) . "§a, §f" . number_format($entry["xp"]) . " XP§a and §f" . count($entry["vouchers"]) . " voucher(s)§a.");
        return $entry;
    }
}
