<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use Network\Core\Main;
use Network\Core\Matchmaking\MatchmakingQueue;
use Network\Core\Matchmaking\QueueEntry;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\Position;
use RuntimeException;
use Throwable;

final class PracticeMatchService{

    private MatchmakingQueue $queue;
    private MatchManager $matches;
    private NoDebuffKit $noDebuffKit;
    private PracticeArenaAllocator $arenaAllocator;

    /** @var array<string, Player> */
    private array $queuedPlayers = [];

    /** @var array<string, PlayerStateSnapshot> */
    private array $snapshots = [];

    /** @var array<string, Player> */
    private array $matchPlayers = [];

    /** @var array<string, PlayerStateSnapshot> */
    private array $pendingRespawnRestores = [];

    /** @var array<string, array<string, true>> match id => eliminated player uuids */
    private array $deadPlayers = [];

    /** @var array<string, int> match id => escrowed wager per player (duels only) */
    private array $wagers = [];

    /**
     * @var array<string, array<string, PlayerStateSnapshot>> match id => spectator uuid => snapshot
     * Spectators watch in spectator mode from above the arena and are
     * restored (position + gamemode) when they leave or the match ends.
     */
    private array $spectators = [];

    public function __construct(private Main $plugin){
        $this->queue = new MatchmakingQueue();
        $this->matches = new MatchManager();
        $this->noDebuffKit = new NoDebuffKit();
        $this->arenaAllocator = new PracticeArenaAllocator();
    }

    public function isInMatch(Player $player) : bool{
        return $this->matches->isInMatch($player->getUniqueId()->toString());
    }

    /**
     * Start a direct 1v1 duel between two named players (the /duel path),
     * reusing the same arena allocator, kit, snapshots and death handling
     * as matchmaking. An optional wager is escrowed from both players up
     * front: the winner takes both stakes, a draw or a disconnect-cancel
     * refunds both. Returns null when the duel could not start.
     */
    public function startDirectDuel(Player $playerA, Player $playerB, int $wager = 0) : ?PracticeMatch{
        $uuidA = $playerA->getUniqueId()->toString();
        $uuidB = $playerB->getUniqueId()->toString();
        if($uuidA === $uuidB || $this->matches->isInMatch($uuidA) || $this->matches->isInMatch($uuidB)){
            return null;
        }
        if($wager < 0){
            return null;
        }
        $economy = $this->plugin->getEconomy();
        if($wager > 0){
            if($economy->balance($uuidA) < $wager || $economy->balance($uuidB) < $wager){
                return null;
            }
            if(!$economy->adjustWallet($playerA, -$wager, "Duel wager escrow") || !$economy->adjustWallet($playerB, -$wager, "Duel wager escrow")){
                // One debit failed after the other succeeded: refund the first.
                $economy->adjustWallet($playerA, $wager, "Duel wager escrow refund");
                $economy->adjustWallet($playerB, $wager, "Duel wager escrow refund");
                return null;
            }
        }
        try{
            $this->startDuel($playerA, $playerB, NoDebuffKit::ID, false);
        }catch(Throwable $exception){
            if($wager > 0){
                $economy->adjustWallet($playerA, $wager, "Duel wager refund (start failed)");
                $economy->adjustWallet($playerB, $wager, "Duel wager refund (start failed)");
            }
            $this->plugin->getLogger()->error("Direct duel startup failed: " . $exception->getMessage());
            return null;
        }
        $match = $this->matches->getForPlayer($uuidA);
        if($match === null){
            if($wager > 0){
                $economy->adjustWallet($playerA, $wager, "Duel wager refund (no match)");
                $economy->adjustWallet($playerB, $wager, "Duel wager refund (no match)");
            }
            return null;
        }
        if($wager > 0){
            $this->wagers[$match->getId()] = $wager;
            $playerA->sendMessage("§7Wager escrowed: §a$" . number_format($wager) . "§7. Winner takes §a$" . number_format($wager * 2) . "§7.");
            $playerB->sendMessage("§7Wager escrowed: §a$" . number_format($wager) . "§7. Winner takes §a$" . number_format($wager * 2) . "§7.");
        }
        return $match;
    }

    /** Rows for /duel spectate: live matches with both player names. */
    public function listActiveDuels() : array{
        $rows = [];
        foreach($this->matches->all() as $match){
            if($match->getStatus() !== MatchStatus::ACTIVE && $match->getStatus() !== MatchStatus::WAITING){
                continue;
            }
            $participants = array_keys($match->getParticipants());
            $nameA = $this->matchPlayers[(string)($participants[0] ?? "")]?->getName() ?? (string)($participants[0] ?? "?");
            $nameB = $this->matchPlayers[(string)($participants[1] ?? "")]?->getName() ?? (string)($participants[1] ?? "?");
            $rows[] = [
                "match_id" => $match->getId(),
                "player_a" => $nameA,
                "player_b" => $nameB,
                "mode" => $match->getMode(),
                "wager" => $this->wagers[$match->getId()] ?? 0,
            ];
        }
        return $rows;
    }

    /**
     * /duel spectate — teleport a spectator above a live duel's arena in
     * spectator mode (wiki: "Players can now spectate ongoing duels using
     * /duel spectate", Changelog 2025-01-30). $targetName names one of the
     * fighters; null spectates the first live duel. The spectator's
     * position and gamemode are snapshotted and restored when they run
     * /duel spectate leave or the match ends.
     */
    public function spectate(Player $spectator, ?string $targetName = null) : void{
        $uuid = $spectator->getUniqueId()->toString();
        if($this->matches->isInMatch($uuid)){
            $spectator->sendMessage("§cYou are fighting in a match — you cannot spectate another one.");
            return;
        }
        $match = null;
        if($targetName !== null && $targetName !== ""){
            foreach($this->matches->all() as $candidate){
                if($candidate->getStatus() !== MatchStatus::ACTIVE && $candidate->getStatus() !== MatchStatus::WAITING){
                    continue;
                }
                foreach(array_keys($candidate->getParticipants()) as $participantUuid){
                    $fighter = $this->matchPlayers[(string)$participantUuid] ?? null;
                    if($fighter instanceof Player && strcasecmp($fighter->getName(), $targetName) === 0){
                        $match = $candidate;
                        break 2;
                    }
                }
            }
            if($match === null){
                $spectator->sendMessage("§c" . $targetName . " is not in a live duel right now.");
                return;
            }
        }else{
            foreach($this->matches->all() as $candidate){
                if($candidate->getStatus() === MatchStatus::ACTIVE || $candidate->getStatus() === MatchStatus::WAITING){
                    $match = $candidate;
                    break;
                }
            }
            if($match === null){
                $spectator->sendMessage("§7No duels are running right now. Challenge someone with §f/duel <player>§7.");
                return;
            }
        }
        $slot = $this->arenaAllocator->slotFor($match->getId());
        if($slot === null){
            $spectator->sendMessage("§cThat duel has no arena slot to spectate from.");
            return;
        }
        $this->stopSpectating($spectator, false);
        $snapshot = PlayerStateSnapshot::capture($spectator);
        try{
            $world = $this->plugin->getWorldRegistry()->ensureLoaded("practice");
            $worldSpawn = $world->getSafeSpawn();
            $centre = $world->getSafeSpawn(new Vector3(
                $worldSpawn->getX() + $slot->offsetX,
                $worldSpawn->getY(),
                $worldSpawn->getZ() + $slot->offsetZ
            ));
            $viewpoint = new Position($centre->getX(), $centre->getY() + 10, $centre->getZ(), $world);
            $this->spectators[$match->getId()][$uuid] = $snapshot;
            $spectator->setGamemode(GameMode::SPECTATOR());
            if(!$spectator->teleport($viewpoint, 0.0, 50.0)){
                unset($this->spectators[$match->getId()][$uuid]);
                $snapshot->restore($spectator);
                $spectator->sendMessage("§cCould not teleport you to the duel arena.");
                return;
            }
        }catch(Throwable $exception){
            unset($this->spectators[$match->getId()][$uuid]);
            $snapshot->restore($spectator);
            $this->plugin->getLogger()->error("Duel spectate failed: " . $exception->getMessage());
            $spectator->sendMessage("§cCould not teleport you to the duel arena.");
            return;
        }
        $participants = array_keys($match->getParticipants());
        $nameA = $this->matchPlayers[(string)($participants[0] ?? "")]?->getName() ?? "?";
        $nameB = $this->matchPlayers[(string)($participants[1] ?? "")]?->getName() ?? "?";
        $spectator->sendMessage("§6§lSPECTATING §r§f" . $nameA . " §7vs §f" . $nameB . " §7— leave with §f/duel spectate leave§7.");
    }

    /** Return a spectator to where they were before spectating. */
    public function stopSpectating(Player $spectator, bool $announce = true) : bool{
        $uuid = $spectator->getUniqueId()->toString();
        foreach($this->spectators as $matchId => $watchers){
            if(!isset($watchers[$uuid])){
                continue;
            }
            $snapshot = $watchers[$uuid];
            unset($this->spectators[$matchId][$uuid]);
            if($this->spectators[$matchId] === []){
                unset($this->spectators[$matchId]);
            }
            $snapshot->restore($spectator);
            if($announce){
                $spectator->sendMessage("§eYou stopped spectating.");
            }
            return true;
        }
        if($announce){
            $spectator->sendMessage("§cYou are not spectating a duel.");
        }
        return false;
    }

    /** Forget a spectator without restoring (e.g. they disconnected). */
    public function forgetSpectator(Player $spectator) : void{
        $uuid = $spectator->getUniqueId()->toString();
        foreach($this->spectators as $matchId => $watchers){
            unset($this->spectators[$matchId][$uuid]);
            if($this->spectators[$matchId] === []){
                unset($this->spectators[$matchId]);
            }
        }
    }

    /** Restore every spectator of a match (called when the match ends). */
    private function restoreSpectators(string $matchId) : void{
        foreach($this->spectators[$matchId] ?? [] as $uuid => $snapshot){
            $spectator = $this->plugin->getServer()->getPlayerByUUID(\pocketmine\utils\UUID::fromString($uuid));
            if($spectator instanceof Player && $spectator->isConnected()){
                $snapshot->restore($spectator);
                $spectator->sendMessage("§eThe duel ended — you have been returned.");
            }
        }
        unset($this->spectators[$matchId]);
    }

    /** Pay the duel winner both stakes, or refund both on a draw/cancel. */
    private function settleWager(PracticeMatch $match, ?string $winnerUuid) : void{
        $wager = $this->wagers[$match->getId()] ?? 0;
        if($wager <= 0){
            return;
        }
        unset($this->wagers[$match->getId()]);
        $economy = $this->plugin->getEconomy();
        if($winnerUuid === null){
            foreach(array_keys($match->getParticipants()) as $uuid){
                $economy->credit((string)$uuid, $wager, "Duel wager refund");
            }
            return;
        }
        $economy->credit($winnerUuid, $wager * 2, "Duel wager winnings");
        $winner = $this->matchPlayers[$winnerUuid] ?? null;
        if($winner instanceof Player && $winner->isConnected()){
            $winner->sendMessage("§6§lDUEL WON §r§aYou take the wager: §f$" . number_format($wager * 2) . "§a!");
        }
    }

    public function queue(Player $player, bool $ranked) : void{
        $uuid = $player->getUniqueId()->toString();
        if($this->matches->isInMatch($uuid)){
            $player->sendMessage("§cYou are already in a match.");
            return;
        }
        if($this->queue->isQueued($uuid)){
            $player->sendMessage("§eYou are already in the matchmaking queue. Use /practice leave to exit.");
            return;
        }

        $kitId = NoDebuffKit::ID;
        $rating = $this->plugin->getDatabase()->getPracticeRating($uuid, $kitId);
        $entry = new QueueEntry($uuid, $player->getName(), $kitId, $ranked, $rating, time());

        if(!$this->queue->enqueue($entry)){
            $player->sendMessage("§cCould not add you to matchmaking.");
            return;
        }
        $this->queuedPlayers[$uuid] = $player;
        $player->sendMessage("§aQueued for " . ($ranked ? "§6ranked" : "§aunranked") . " §aNoDebuff. Searching for an opponent...");

        $opponentEntry = $this->queue->findOpponent($entry);
        if($opponentEntry === null){
            return;
        }

        $opponent = $this->queuedPlayers[$opponentEntry->uuid] ?? null;
        if(!$opponent instanceof Player || !$opponent->isConnected()){
            $this->queue->remove($opponentEntry->uuid);
            unset($this->queuedPlayers[$opponentEntry->uuid]);
            return;
        }

        $this->queue->remove($uuid);
        $this->queue->remove($opponentEntry->uuid);
        unset($this->queuedPlayers[$uuid], $this->queuedPlayers[$opponentEntry->uuid]);

        try{
            $this->startDuel($player, $opponent, $kitId, $ranked);
        }catch(Throwable $exception){
            $player->sendMessage("§cMatch could not start. Please try again.");
            $opponent->sendMessage("§cMatch could not start. You have been returned to your previous state.");
            $this->plugin->getLogger()->error("Practice duel startup failed: " . $exception->getMessage());
        }
    }

    private function startDuel(Player $playerA, Player $playerB, string $kitId, bool $ranked) : void{
        $uuidA = $playerA->getUniqueId()->toString();
        $uuidB = $playerB->getUniqueId()->toString();

        $world = $this->plugin->getWorldRegistry()->ensureLoaded("practice");
        $worldSpawn = $world->getSafeSpawn();
        $snapshotA = PlayerStateSnapshot::capture($playerA);
        $snapshotB = PlayerStateSnapshot::capture($playerB);

        $match = $this->matches->createDuel($kitId, $uuidA, $uuidB, $ranked);
        $slot = $this->arenaAllocator->allocate($match->getId());
        $this->snapshots[$uuidA] = $snapshotA;
        $this->snapshots[$uuidB] = $snapshotB;
        $this->matchPlayers[$uuidA] = $playerA;
        $this->matchPlayers[$uuidB] = $playerB;

        try{
            $center = $world->getSafeSpawn(new Vector3(
                $worldSpawn->getX() + $slot->offsetX,
                $worldSpawn->getY(),
                $worldSpawn->getZ() + $slot->offsetZ
            ));
            $positionA = new Position($center->getX() + 4, $center->getY(), $center->getZ(), $world);
            $positionB = new Position($center->getX() - 4, $center->getY(), $center->getZ(), $world);

            $this->noDebuffKit->apply($playerA);
            $this->noDebuffKit->apply($playerB);
            if(!$playerA->teleport($positionA, 90.0, 0.0) || !$playerB->teleport($positionB, -90.0, 0.0)){
                throw new RuntimeException("Could not teleport both players into the arena");
            }
        }catch(Throwable $exception){
            $this->matches->cancel($match->getId());
            $this->arenaAllocator->release($match->getId());
            $this->restorePlayer($uuidA);
            $this->restorePlayer($uuidB);
            throw $exception;
        }

        $match->start();
        $label = $ranked ? "Ranked" : "Unranked";
        $playerA->sendMessage("§bMatch found! §f" . $label . " NoDebuff against §e" . $playerB->getName());
        $playerB->sendMessage("§bMatch found! §f" . $label . " NoDebuff against §e" . $playerA->getName());
    }

    public function leave(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        if($this->queue->isQueued($uuid)){
            $this->queue->remove($uuid);
            unset($this->queuedPlayers[$uuid]);
            $player->sendMessage("§eYou left the matchmaking queue.");
            return;
        }

        $match = $this->matches->getForPlayer($uuid);
        if($match !== null){
            $this->cancelMatch($match, "A player left the match.");
            return;
        }
        $player->sendMessage("§cYou are not queued or in a match.");
    }

    public function cancelForQuit(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        if($this->queue->isQueued($uuid)){
            $this->queue->remove($uuid);
            unset($this->queuedPlayers[$uuid]);
        }
        $match = $this->matches->getForPlayer($uuid);
        if($match !== null){
            // Both players gone = a draw, not a forfeit win: Elo moves via
            // calculateDraw and no win/loss is recorded for either side.
            $otherGone = true;
            foreach($match->getParticipants() as $otherUuid => $_team){
                if($otherUuid === $uuid){ continue; }
                $other = $this->matchPlayers[$otherUuid] ?? null;
                if($other instanceof Player && $other->isConnected()){ $otherGone = false; break; }
            }
            if($otherGone && $match->getStatus() === MatchStatus::ACTIVE){
                $this->drawMatch($match);
                return;
            }
            $this->cancelMatch($match, "Match cancelled because a player disconnected.");
        }
    }

    private function drawMatch(PracticeMatch $match) : void{
        $participants = array_keys($match->getParticipants());
        $uuidA = (string)($participants[0] ?? "");
        $uuidB = (string)($participants[1] ?? "");
        $ranked = $match->getMode() === "ranked_duel";
        $kitId = $match->getKitId();
        if($uuidA !== "" && $uuidB !== "" && $ranked){
            try{
                $ratingA = $this->plugin->getDatabase()->getPracticeRating($uuidA, $kitId);
                $ratingB = $this->plugin->getDatabase()->getPracticeRating($uuidB, $kitId);
                $this->plugin->getDatabase()->recordPracticeDraw(
                    $match->getId(), $kitId, true, $uuidA, $uuidB,
                    EloCalculator::calculateDraw($ratingA, $ratingB),
                    EloCalculator::calculateDraw($ratingB, $ratingA),
                    $match->getCreatedAt(), time()
                );
            }catch(Throwable $exception){
                $this->plugin->getLogger()->error("Could not persist Practice draw: " . $exception->getMessage());
            }
        }
        $this->matches->draw($match->getId());
        $this->settleWager($match, null);
        unset($this->deadPlayers[$match->getId()]);
        $this->restoreSpectators($match->getId());
        $this->arenaAllocator->release($match->getId());
        foreach([$uuidA, $uuidB] as $uuid){
            $player = $this->matchPlayers[$uuid] ?? null;
            if($player instanceof Player && $player->isConnected()){
                $this->restorePlayer($uuid);
                $player->sendMessage("§eMatch ended in a draw — both players disconnected.");
            }else{
                unset($this->snapshots[$uuid], $this->matchPlayers[$uuid]);
            }
        }
    }

    private function cancelMatch(PracticeMatch $match, string $reason) : void{
        $this->matches->cancel($match->getId());
        $this->settleWager($match, null);
        unset($this->deadPlayers[$match->getId()]);
        $this->restoreSpectators($match->getId());
        $this->arenaAllocator->release($match->getId());
        foreach($match->getParticipants() as $uuid => $_team){
            $player = $this->matchPlayers[$uuid] ?? null;
            if($player instanceof Player && $player->isConnected()){
                $this->restorePlayer($uuid);
                $player->sendMessage("§c" . $reason);
            }else{
                unset($this->snapshots[$uuid], $this->matchPlayers[$uuid]);
            }
        }
    }

    public function handleDeath(Player $loser) : void{
        $loserUuid = $loser->getUniqueId()->toString();
        $match = $this->matches->getForPlayer($loserUuid);
        if($match === null || $match->getStatus() !== MatchStatus::ACTIVE){
            return;
        }

        $loserTeam = $match->getTeamOf($loserUuid);
        // A death only ends the match when the loser's whole team is dead;
        // in a team match the surviving teammates keep fighting.
        $this->deadPlayers[$match->getId()][$loserUuid] = true;
        $teammateAlive = false;
        foreach($match->getParticipants() as $uuid => $team){
            if($team === $loserTeam && $uuid !== $loserUuid && !isset($this->deadPlayers[$match->getId()][$uuid])){
                $teammateAlive = true;
                break;
            }
        }
        if($teammateAlive){
            $loser->sendMessage("§cYou were eliminated. §7Your teammates are still fighting.");
            foreach($match->getParticipants() as $uuid => $team){
                if($team !== $loserTeam){ continue; }
                $mate = $this->matchPlayers[$uuid] ?? null;
                if($mate instanceof Player && $mate->isConnected() && $mate !== $loser){
                    $mate->sendMessage("§c" . $loser->getName() . " §7was eliminated.");
                }
            }
            return;
        }
        $winnerUuid = null;
        foreach($match->getParticipants() as $uuid => $team){
            if($team !== $loserTeam){
                $winnerUuid = $uuid;
                break;
            }
        }
        if($winnerUuid === null){
            $this->cancelMatch($match, "Match cancelled because no opponent was found.");
            return;
        }

        $this->matches->complete($match->getId(), $winnerUuid);
        $this->settleWager($match, $winnerUuid);
        unset($this->deadPlayers[$match->getId()]);
        $this->restoreSpectators($match->getId());
        $this->arenaAllocator->release($match->getId());
        $winner = $this->matchPlayers[$winnerUuid] ?? null;
        $ranked = $match->getMode() === "ranked_duel";
        $kitId = $match->getKitId();
        $winnerRating = $this->plugin->getDatabase()->getPracticeRating($winnerUuid, $kitId);
        $loserRating = $this->plugin->getDatabase()->getPracticeRating($loserUuid, $kitId);
        $winnerAfter = $ranked ? EloCalculator::calculate($winnerRating, $loserRating, true) : $winnerRating;
        $loserAfter = $ranked ? EloCalculator::calculate($loserRating, $winnerRating, false) : $loserRating;

        try{
            $this->plugin->getDatabase()->recordPracticeDuel(
                $match->getId(),
                $kitId,
                $ranked,
                $winnerUuid,
                $loserUuid,
                $winnerAfter,
                $loserAfter,
                $match->getCreatedAt(),
                time()
            );
            // Audit fix: team-match Elo — the headline pair above settles
            // only the first winner/loser uuid. Every other teammate's Elo
            // moves too, vs the opposing team's average rating.
            if($ranked){
                $winnerTeam = $match->getTeamOf($winnerUuid);
                $winnerRatings = [];
                $loserRatings = [];
                foreach($match->getParticipants() as $uuid => $team){
                    if($team === $winnerTeam){ $winnerRatings[] = $this->plugin->getDatabase()->getPracticeRating($uuid, $kitId); }
                    else{ $loserRatings[] = $this->plugin->getDatabase()->getPracticeRating($uuid, $kitId); }
                }
                $avgWinner = (int)round(array_sum($winnerRatings) / max(1, count($winnerRatings)));
                $avgLoser = (int)round(array_sum($loserRatings) / max(1, count($loserRatings)));
                foreach($match->getParticipants() as $uuid => $team){
                    if($uuid === $winnerUuid || $uuid === $loserUuid){ continue; }
                    $won = $team === $winnerTeam;
                    $own = $this->plugin->getDatabase()->getPracticeRating($uuid, $kitId);
                    $after = EloCalculator::calculate($own, $won ? $avgLoser : $avgWinner, $won);
                    try{
                        $this->plugin->getDatabase()->recordPracticeParticipant($uuid, $kitId, $after, $won);
                    }catch(Throwable $participantError){
                        $this->plugin->getLogger()->error("Could not persist Practice participant result: " . $participantError->getMessage());
                    }
                }
            }
        }catch(Throwable $exception){
            $this->plugin->getLogger()->error("Could not persist Practice result: " . $exception->getMessage());
        }

        if($winner instanceof Player && $winner->isConnected()){
            $winner->sendMessage("§aYou won the " . ($ranked ? "ranked" : "unranked") . " NoDebuff match!");
            // Winning a duel is the "fight" onboarding step.
            $this->plugin->getOnboarding()->recordFight($winnerUuid);
            $this->restorePlayer($winnerUuid);
        }
        $loser->sendMessage("§cYou lost the NoDebuff match.");
        $loserSnapshot = $this->snapshots[$loserUuid] ?? null;
        if($loserSnapshot instanceof PlayerStateSnapshot){
            $this->pendingRespawnRestores[$loserUuid] = $loserSnapshot;
        }
        unset($this->snapshots[$loserUuid], $this->matchPlayers[$loserUuid]);
        unset($this->snapshots[$winnerUuid], $this->matchPlayers[$winnerUuid]);
    }

    public function restoreAfterRespawn(Player $player, \pocketmine\event\player\PlayerRespawnEvent $event) : void{
        $uuid = $player->getUniqueId()->toString();
        $snapshot = $this->pendingRespawnRestores[$uuid] ?? null;
        if(!$snapshot instanceof PlayerStateSnapshot){
            return;
        }
        unset($this->pendingRespawnRestores[$uuid]);
        $event->setRespawnPosition($snapshot->getPosition());
        $this->plugin->getScheduler()->scheduleDelayedTask(
            new \pocketmine\scheduler\ClosureTask(function() use ($player, $snapshot) : void{
                if($player->isConnected()){
                    $snapshot->restore($player);
                }
            }),
            1
        );
    }

    private function restorePlayer(string $uuid) : void{
        $snapshot = $this->snapshots[$uuid] ?? null;
        $player = $this->matchPlayers[$uuid] ?? null;
        if($snapshot instanceof PlayerStateSnapshot && $player instanceof Player && $player->isConnected()){
            $snapshot->restore($player);
        }
        unset($this->snapshots[$uuid], $this->matchPlayers[$uuid]);
    }

    public function restoreAll() : void{
        foreach(array_keys($this->snapshots) as $uuid){
            $this->restorePlayer($uuid);
        }
        foreach(array_keys($this->spectators) as $matchId){
            $this->restoreSpectators($matchId);
        }
        foreach($this->queuedPlayers as $player){
            if($player->isConnected()){
                $player->sendMessage("§ePractice queue cleared during server shutdown.");
            }
        }
        $this->queuedPlayers = [];
        $this->pendingRespawnRestores = [];
    }
}
