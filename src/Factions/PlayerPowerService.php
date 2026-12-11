<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use RuntimeException;

/**
 * Wiki (Factions Overview) per-player power, tracked SEPARATELY from the
 * faction-level power pool in FactionTerritoryService.
 *
 * Wiki: power is a member attribute — every player has their own separate
 * power, max 150, +1 every minute (even while offline), -10 on death in any
 * wilderness territory, never below -20. Faction power is the cumulative sum
 * of members' power, plus the "Faction Power Boost" /f upgrade (up to +100).
 *
 * Why a separate service: the faction pool (default 10, +1/20 min, -2/death,
 * floor 0) is what claim/overclaim checks used to use, and the pinned
 * progression tests pin the upgrade bonus that feeds it. The wiki model is
 * now wired in as the claim-capacity source: FactionTerritoryService::
 * claimPower() takes max(pool, wiki member sum) + upgrade boost, so the
 * pool stays as a floor and no faction loses claim capacity it already
 * had. This service tracks the wiki model: it is shown in /f power and
 * /f info, it loses power on death, and it exposes factionWikiPower()
 * (the wiki faction-power sum) for the claim checks.
 *
 * PLUGIN DEFAULT (wiki silent): a player with no stored power starts at 10,
 * matching the pool's default. The wiki does not state a starting value.
 */
final class PlayerPowerService{
    public const MAX_POWER = 150;
    public const MIN_POWER = -20;
    /** Plugin default starting power — the wiki does not state one. */
    public const DEFAULT_POWER = 10;
    public const REGEN_PER_MINUTE = 1;
    public const DEATH_LOSS = 10;

    /** @var array{version:int,power:array<string,array{power:int,updated_at:int}>} */
    private array $state = ["version" => 1, "power" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "player_power.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["power"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Player power save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist PlayerPowerService.php state."); }
    }

    /** Wiki bounds: power is clamped to [-20, 150]. */
    public static function clamp(int $power) : int{
        return max(self::MIN_POWER, min(self::MAX_POWER, $power));
    }

    /** Wiki: +1 per minute, capped at 150. Negative minutes never apply. */
    public static function applyRegen(int $power, int $elapsedMinutes) : int{
        if($elapsedMinutes <= 0){ return self::clamp($power); }
        return min(self::MAX_POWER, $power + $elapsedMinutes * self::REGEN_PER_MINUTE);
    }

    /** Wiki: -10 on death, floored at -20. */
    public static function applyDeath(int $power) : int{
        return max(self::MIN_POWER, $power - self::DEATH_LOSS);
    }

    /**
     * Current power for a player, catching up offline regen lazily: the
     * stored value is advanced by whole minutes elapsed since it was last
     * touched, so +1/min happens even while offline (wiki).
     */
    public function getPower(string $uuid, ?int $now = null) : int{
        $now ??= time();
        $entry = $this->state["power"][$uuid] ?? null;
        if($entry === null){
            $this->state["power"][$uuid] = ["power" => self::DEFAULT_POWER, "updated_at" => $now];
            $this->save();
            return self::DEFAULT_POWER;
        }
        $elapsed = (int)floor(max(0, $now - (int)($entry["updated_at"] ?? $now)) / 60);
        $power = self::applyRegen((int)($entry["power"] ?? self::DEFAULT_POWER), $elapsed);
        if($power !== (int)($entry["power"] ?? self::DEFAULT_POWER) || $elapsed > 0){
            $this->state["power"][$uuid] = ["power" => $power, "updated_at" => $now];
            $this->save();
        }
        return $power;
    }

    public function setPower(string $uuid, int $power, ?int $now = null) : int{
        $power = self::clamp($power);
        $this->state["power"][$uuid] = ["power" => $power, "updated_at" => $now ?? time()];
        $this->save();
        return $power;
    }

    /** Wiki: -10 power on death in the wilderness (floor -20). Returns the new value. */
    public function onDeath(string $uuid, ?int $now = null) : int{
        $current = $this->getPower($uuid, $now);
        return $this->setPower($uuid, self::applyDeath($current), $now);
    }

    /** Advance stored power for every tracked player by elapsed minutes. Called once a minute by the regen task. */
    public function regenerate(?int $now = null) : void{
        $now ??= time();
        $changed = false;
        foreach($this->state["power"] as $uuid => $entry){
            $elapsed = (int)floor(max(0, $now - (int)($entry["updated_at"] ?? $now)) / 60);
            if($elapsed <= 0){ continue; }
            $power = self::applyRegen((int)($entry["power"] ?? self::DEFAULT_POWER), $elapsed);
            if($power !== (int)($entry["power"] ?? self::DEFAULT_POWER)){
                $this->state["power"][$uuid] = ["power" => $power, "updated_at" => $now];
                $changed = true;
            }
        }
        if($changed){ $this->save(); }
    }

    /**
     * Wiki faction power: the cumulative sum of members' per-player power.
     * The /f upgrade "Faction Power Boost" (up to +100) is added by the
     * caller via FactionProgressionService::bonusPower(). This is the
     * claim-capacity source in FactionTerritoryService::claimPower()
     * (max(pool, this sum) + boost).
     */
    public function factionWikiPower(array $memberUuids, ?int $now = null) : int{
        $total = 0;
        foreach($memberUuids as $uuid){
            $total += $this->getPower((string)$uuid, $now);
        }
        return $total;
    }

    /** /f power: the player's own wiki power, plus the faction pool line for comparison. */
    public function showPower(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $power = $this->getPower($uuid);
        $player->sendMessage("§6YOUR POWER §7— §f" . $player->getName() . " §8» §a" . $power . " §7/ 150 §8(min -20, +1/min, -10 on death)");
    }
}
