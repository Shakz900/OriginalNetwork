<?php

declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\player\Player;
use pocketmine\world\Position;

/**
 * /warp — named teleports to places that actually exist on this server.
 *
 * Warps offered: spawn (lobby), warzone (factions world), practice, lms
 * (LMS arena) and end (The End — milestone-gated, 3 days after map
 * start, via EndService::sendToEnd). There is no shop warp: /shop is a
 * menu, not a place. The warzone warp reuses
 * FactionCampaignService::sendToSpawn so the map-readiness and raid checks
 * still apply; the LMS warp uses the LmsService arena centre (warzone
 * spawn +60 x, radius 25) and refuses while the arena is still being
 * built.
 */
final class WarpService{

    public function __construct(private Main $plugin){}

    /** @return array<string, string> warp id => description */
    public static function warps() : array{
        return [
            "spawn" => "Lobby spawn",
            "warzone" => "Faction Warzone spaceship spawn",
            "practice" => "Practice arena lobby",
            "lms" => "LMS arena in the warzone",
            "end" => "The End (unlocks 3 days after map start)",
            "arcade" => "The Arcade — 1v1 and teams, Hardpoint and Destroy the Core",
        ];
    }

    public function list(Player $player) : void{
        $player->sendMessage("§6§lWARPS");
        foreach(self::warps() as $id => $description){
            $player->sendMessage("§7- §f/warp " . $id . " §8— §7" . $description);
        }
    }

    public function warp(Player $player, string $name) : void{
        $name = strtolower(trim($name));
        if($name === "" || $name === "list"){
            $this->list($player);
            return;
        }
        match($name){
            "spawn" => $this->toLobby($player),
            "warzone" => $this->plugin->getFactionCampaign()->sendToSpawn($player),
            "practice" => $this->toPractice($player),
            "lms" => $this->toLms($player),
            "end" => $this->plugin->getEndService()->sendToEnd($player),
            "arcade" => $this->plugin->getArcade()?->sendToArcade($player),
            "shop" => $player->sendMessage("§cThere is no shop warp — the shop is a menu. Use §f/shop§c."),
            default => $player->sendMessage("§cUnknown warp §f" . $name . "§c. Warps: §f" . implode(", ", array_keys(self::warps()))),
        };
    }

    private function toLobby(Player $player) : void{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("lobby");
        $player->teleport($world->getSafeSpawn());
        $player->sendMessage("§aWarped to §fspawn§a.");
    }

    private function toPractice(Player $player) : void{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("practice");
        $player->teleport($world->getSafeSpawn());
        $player->sendMessage("§aWarped to the §fpractice§a arena lobby.");
    }

    private function toLms(Player $player) : void{
        $status = $this->plugin->getLmsService()->getStatus($player);
        if(($status["arena_built"] ?? false) !== true){
            $player->sendMessage("§eThe LMS arena is still being built. Try again in a moment.");
            return;
        }
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $x = (int)($status["centre_x"] ?? 0) + 0.5;
        $y = (int)($status["centre_y"] ?? $this->plugin->getFactionCampaign()->getFloorY()) + 1;
        $z = (int)($status["centre_z"] ?? 0) + 0.5;
        $player->teleport(new Position($x, $y, $z, $world));
        $player->sendMessage("§aWarped to the §fLMS arena§a. Survive longer than everyone else to become the LMS.");
    }
}
