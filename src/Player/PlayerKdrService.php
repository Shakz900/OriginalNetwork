<?php
declare(strict_types=1);

namespace Network\Core\Player;

use RuntimeException;

/**
 * Per-player kill/death record (the scoreboard's KDR line, screenshot
 * docs/reference/scoreboard-chat-2018-11-16.jpg: "KDR" red + "10.36
 * [114:11]"). Kills and deaths come from real PlayerDeathEvents
 * (KillFeedListener): a PvP kill credits the killer and debits the
 * victim; a world death (fall, void, mob) debits the victim only.
 * KDR = kills / max(1, deaths), two decimals. New players start
 * 0/0, shown as "0.00 [0:0]".
 */
final class PlayerKdrService{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "players" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["players"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "players" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    private function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist player KDR."); }
    }

    public function recordKill(string $uuid) : void{
        $row = $this->state["players"][$uuid] ?? ["kills" => 0, "deaths" => 0];
        $row["kills"] = (int)($row["kills"] ?? 0) + 1;
        $this->state["players"][$uuid] = $row;
        $this->save();
    }

    public function recordDeath(string $uuid) : void{
        $row = $this->state["players"][$uuid] ?? ["kills" => 0, "deaths" => 0];
        $row["deaths"] = (int)($row["deaths"] ?? 0) + 1;
        $this->state["players"][$uuid] = $row;
        $this->save();
    }

    /** ["kills" => int, "deaths" => int] for a player (0/0 when unseen). */
    public function kdrFor(string $uuid) : array{
        $row = $this->state["players"][$uuid] ?? ["kills" => 0, "deaths" => 0];
        return ["kills" => (int)($row["kills"] ?? 0), "deaths" => (int)($row["deaths"] ?? 0)];
    }

    /** "10.36 [114:11]" — KDR to two decimals + [kills:deaths]. Pure. */
    public static function formatKdr(int $kills, int $deaths) : string{
        $kdr = $kills / max(1, $deaths);
        return number_format($kdr, 2) . " [" . $kills . ":" . $deaths . "]";
    }
}
