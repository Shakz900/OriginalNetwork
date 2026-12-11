<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use Network\Core\Main;
use pocketmine\player\Player;

/**
 * /duel — player-vs-player challenges fought in the practice arenas.
 *
 * Wiki facts: "Duels: Cosmic Dueling is the test of skill against players"
 * (Changelog 2023-10-27) and "Players can now spectate ongoing duels using
 * /duel spectate" (Changelog 2025-01-30). The wiki publishes no duel rules
 * (kit, wager limits, timeout), so those are PLUGIN DEFAULTS: fights use
 * the practice NoDebuff kit and arena allocator via PracticeMatchService —
 * there is no second duel authority — challenges expire after 60 seconds,
 * and an optional wager is escrowed by PracticeMatchService and paid to
 * the winner (refunded on a draw or a disconnect-cancel).
 */
final class DuelService{

    /** Challenge expiry in seconds. PLUGIN DEFAULT (wiki gives no value). */
    public const CHALLENGE_TTL_SECONDS = 60;
    /** PLUGIN DEFAULT wager cap, matching the economy's per-transaction cap. */
    public const MAX_WAGER = 100000000;

    /**
     * @var array<string, array{challenger_uuid: string, challenger_name: string, wager: int, expires_at: int}>
     * keyed by target uuid.
     */
    private array $challenges = [];

    public function __construct(private Main $plugin){}

    public function challenge(Player $challenger, string $targetName, int $wager = 0) : void{
        $target = $this->plugin->getServer()->getPlayerExact($targetName);
        if(!$target instanceof Player){
            $challenger->sendMessage("§cPlayer §f" . $targetName . " §cis not online.");
            return;
        }
        if($target === $challenger){
            $challenger->sendMessage("§cYou cannot duel yourself.");
            return;
        }
        if($wager < 0 || $wager > self::MAX_WAGER){
            $challenger->sendMessage("§cWager must be between $0 and $" . number_format(self::MAX_WAGER) . ".");
            return;
        }
        $matches = $this->plugin->getPracticeMatches();
        if($matches->isInMatch($challenger) || $matches->isInMatch($target)){
            $challenger->sendMessage("§cYou or your target is already in a match.");
            return;
        }
        if($wager > 0 && $this->plugin->getEconomy()->balance($challenger->getUniqueId()->toString()) < $wager){
            $challenger->sendMessage("§cYou cannot afford a $" . number_format($wager) . " wager. Balance: §f$" . number_format($this->plugin->getEconomy()->balance($challenger->getUniqueId()->toString())));
            return;
        }
        if($wager > 0 && $this->plugin->getEconomy()->balance($target->getUniqueId()->toString()) < $wager){
            $challenger->sendMessage("§c" . $target->getName() . " cannot afford a $" . number_format($wager) . " wager.");
            return;
        }
        $targetUuid = $target->getUniqueId()->toString();
        $existing = $this->challenges[$targetUuid] ?? null;
        if($existing !== null && (int)$existing["expires_at"] > time()){
            $challenger->sendMessage("§c" . $target->getName() . " already has a pending duel challenge.");
            return;
        }
        $this->challenges[$targetUuid] = [
            "challenger_uuid" => $challenger->getUniqueId()->toString(),
            "challenger_name" => $challenger->getName(),
            "wager" => $wager,
            "expires_at" => time() + self::CHALLENGE_TTL_SECONDS,
        ];
        $challenger->sendMessage("§aDuel challenge sent to §f" . $target->getName() . ($wager > 0 ? " §7(wager §a$" . number_format($wager) . "§7)" : "") . "§a. It expires in " . self::CHALLENGE_TTL_SECONDS . "s.");
        $target->sendMessage("§6§lDUEL CHALLENGE §r§f" . $challenger->getName() . " §ehas challenged you to a duel" . ($wager > 0 ? " for §a$" . number_format($wager) : "") . "§e!");
        $target->sendMessage("§7Accept with §f/duel accept " . $challenger->getName() . " §7or decline with §f/duel deny " . $challenger->getName() . "§7.");
    }

    public function accept(Player $player, string $challengerName = "") : void{
        $challenge = $this->findChallenge($player, $challengerName);
        if($challenge === null){
            $player->sendMessage("§cNo pending duel challenge" . ($challengerName !== "" ? " from §f" . $challengerName : "") . "§c. Challenges expire after " . self::CHALLENGE_TTL_SECONDS . "s.");
            return;
        }
        $challenger = $this->plugin->getServer()->getPlayerByUUID(\pocketmine\utils\UUID::fromString($challenge["challenger_uuid"]));
        if(!$challenger instanceof Player){
            unset($this->challenges[$player->getUniqueId()->toString()]);
            $player->sendMessage("§cYour challenger is no longer online.");
            return;
        }
        $wager = (int)$challenge["wager"];
        unset($this->challenges[$player->getUniqueId()->toString()]);
        $match = $this->plugin->getPracticeMatches()->startDirectDuel($challenger, $player, $wager);
        if($match === null){
            $player->sendMessage("§cThe duel could not start. Try challenging again.");
            $challenger->sendMessage("§cThe duel with " . $player->getName() . " could not start.");
        }
    }

    public function deny(Player $player, string $challengerName = "") : void{
        $challenge = $this->findChallenge($player, $challengerName);
        if($challenge === null){
            $player->sendMessage("§cNo pending duel challenge to decline.");
            return;
        }
        unset($this->challenges[$player->getUniqueId()->toString()]);
        $player->sendMessage("§eYou declined the duel from §f" . $challenge["challenger_name"] . "§e.");
        $challenger = $this->plugin->getServer()->getPlayerByUUID(\pocketmine\utils\UUID::fromString($challenge["challenger_uuid"]));
        if($challenger instanceof Player){
            $challenger->sendMessage("§e" . $player->getName() . " declined your duel challenge.");
        }
    }

    public function cancel(Player $player) : void{
        $removed = false;
        foreach($this->challenges as $targetUuid => $challenge){
            if((string)$challenge["challenger_uuid"] === $player->getUniqueId()->toString()){
                unset($this->challenges[$targetUuid]);
                $removed = true;
            }
        }
        $player->sendMessage($removed ? "§eYour outgoing duel challenge was cancelled." : "§cYou have no outgoing duel challenge.");
    }

    /** @return array<string, mixed>|null */
    private function findChallenge(Player $player, string $challengerName) : ?array{
        $challenge = $this->challenges[$player->getUniqueId()->toString()] ?? null;
        if($challenge === null){
            return null;
        }
        if((int)$challenge["expires_at"] <= time()){
            unset($this->challenges[$player->getUniqueId()->toString()]);
            return null;
        }
        if($challengerName !== "" && strcasecmp((string)$challenge["challenger_name"], $challengerName) !== 0){
            return null;
        }
        return $challenge;
    }

    /**
     * /duel spectate [player|leave] — teleport above a live duel in
     * spectator mode (wiki: /duel spectate, Changelog 2025-01-30). With no
     * argument it spectates the first live duel; with a fighter's name it
     * spectates their duel; "leave" returns you to where you were.
     */
    public function spectate(Player $player, string $target = "") : void{
        if(strtolower(trim($target)) === "leave"){
            $this->plugin->getPracticeMatches()->stopSpectating($player);
            return;
        }
        $this->plugin->getPracticeMatches()->spectate($player, $target === "" ? null : $target);
    }
}
