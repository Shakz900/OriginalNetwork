<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use RuntimeException;

/**
 * /home — personal homes (distinct from /f sethome, which is the
 * faction home in FactionDiplomacyService).
 *
 * Wiki (Player ranks page): the number of /homes scales with rank
 * (RankService::rankLimits()["homes"], 3–15). Homes persist in
 * player_homes.json via the same JsonFileStore pattern as the vaults.
 */
final class HomeService{

    /** @var array{version: int, homes: array<string, array<string, array<string, mixed>>>} */
    private array $state = ["version" => 1, "homes" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "player_homes.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["homes"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Player homes save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist player homes state."); }
    }

    /** Normalised home name, or null when invalid (1–16 chars, a-z 0-9 _ -). Pure. */
    public static function normalizeName(string $name) : ?string{
        $name = strtolower(trim($name));
        if($name === "" || strlen($name) > 16 || preg_match('/^[a-z0-9_-]+$/', $name) !== 1){
            return null;
        }
        return $name;
    }

    /** True when another home fits under the rank limit. Pure. */
    public static function canAdd(array $homes, int $limit) : bool{
        return count($homes) < max(0, $limit);
    }

    /** @return array<string, array<string, mixed>> name => stored home */
    public function homesFor(string $uuid) : array{
        $homes = $this->state["homes"][$uuid] ?? [];
        return is_array($homes) ? $homes : [];
    }

    public function homeLimit(Player $player) : int{
        $rank = $this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        return (int)RankService::rankLimits($rank)["homes"];
    }

    public function setHome(Player $player, string $name) : void{
        $normalised = self::normalizeName($name);
        if($normalised === null){
            $player->sendMessage("§cHome names are 1–16 characters: letters, numbers, _ and -.");
            return;
        }
        // Wiki (Stronghold page): /sethome is disabled around a control point.
        if($this->plugin->getFactionStrongholds()->isNearControlPoint($player->getPosition())){
            $player->sendMessage("§cYou cannot set a home around a stronghold control point.");
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $homes = $this->homesFor($uuid);
        $limit = $this->homeLimit($player);
        if(!isset($homes[$normalised]) && !self::canAdd($homes, $limit)){
            $player->sendMessage("§cYou have " . count($homes) . "/" . $limit . " homes (your rank's limit). Delete one with §f/home del <name>§c.");
            return;
        }
        $position = $player->getPosition();
        $homes[$normalised] = [
            "world" => $player->getWorld()->getFolderName(),
            "x" => $position->x, "y" => $position->y, "z" => $position->z,
            "yaw" => $player->getLocation()->getYaw(), "pitch" => $player->getLocation()->getPitch(),
        ];
        $this->state["homes"][$uuid] = $homes;
        $this->save();
        $player->sendMessage("§aHome §f" . $normalised . " §asaved (" . count($homes) . "/" . $limit . ").");
    }

    public function goHome(Player $player, string $name = "") : void{
        $uuid = $player->getUniqueId()->toString();
        $homes = $this->homesFor($uuid);
        if($homes === []){
            $player->sendMessage("§cYou have no homes set. Save one with §f/home set <name>§c.");
            return;
        }
        $normalised = $name === "" ? null : self::normalizeName($name);
        if($name !== "" && $normalised === null){
            $player->sendMessage("§cUnknown home §f" . $name . "§c. See §f/home list§c.");
            return;
        }
        if($normalised === null){
            if(count($homes) === 1){
                $normalised = (string)array_key_first($homes);
            }else{
                $this->listHomes($player);
                $player->sendMessage("§7Pick one: §f/home <name>§7.");
                return;
            }
        }
        $home = $homes[$normalised] ?? null;
        if(!is_array($home)){
            $player->sendMessage("§cUnknown home §f" . $normalised . "§c. See §f/home list§c.");
            return;
        }
        $world = $this->plugin->getServer()->getWorldManager()->getWorldByName((string)$home["world"]);
        if($world === null){
            $player->sendMessage("§cThe world for home §f" . $normalised . " §cis not loaded.");
            return;
        }
        $player->teleport(new Location((float)$home["x"], (float)$home["y"], (float)$home["z"], $world, (float)($home["yaw"] ?? 0), (float)($home["pitch"] ?? 0)));
        $player->sendMessage("§aTeleported to home §f" . $normalised . "§a.");
    }

    public function deleteHome(Player $player, string $name) : void{
        $normalised = self::normalizeName($name);
        $uuid = $player->getUniqueId()->toString();
        $homes = $this->homesFor($uuid);
        if($normalised === null || !isset($homes[$normalised])){
            $player->sendMessage("§cUnknown home §f" . $name . "§c. See §f/home list§c.");
            return;
        }
        unset($homes[$normalised]);
        $this->state["homes"][$uuid] = $homes;
        $this->save();
        $player->sendMessage("§eHome §f" . $normalised . " §edeleted.");
    }

    public function listHomes(Player $player) : void{
        $homes = $this->homesFor($player->getUniqueId()->toString());
        $limit = $this->homeLimit($player);
        $player->sendMessage("§6§lHOMES §r§7(" . count($homes) . "/" . $limit . ")");
        if($homes === []){
            $player->sendMessage("§7No homes yet — save one with §f/home set <name>§7.");
            return;
        }
        foreach($homes as $name => $home){
            $player->sendMessage("§7- §f" . $name . " §8(" . (string)($home["world"] ?? "?") . ")");
        }
    }
}
