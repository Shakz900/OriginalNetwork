<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use Network\Core\Main;
use Network\Core\Matchmaking\MatchmakingQueue;
use Network\Core\Matchmaking\QueueEntry;
use pocketmine\math\Vector3;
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

    public function __construct(private Main $plugin){
        $this->queue = new MatchmakingQueue();
        $this->matches = new MatchManager();
        $this->noDebuffKit = new NoDebuffKit();
        $this->arenaAllocator = new PracticeArenaAllocator();
    }

    public function isInMatch(Player $player) : bool{
        return $this->matches->isInMatch($player->getUniqueId()->toString());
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
            $this->cancelMatch($match, "Match cancelled because a player disconnected.");
        }
    }

    private function cancelMatch(PracticeMatch $match, string $reason) : void{
        $this->matches->cancel($match->getId());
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
        if($match === null){
            return;
        }

        $loserTeam = $match->getTeamOf($loserUuid);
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
        }catch(Throwable $exception){
            $this->plugin->getLogger()->error("Could not persist Practice result: " . $exception->getMessage());
        }

        if($winner instanceof Player && $winner->isConnected()){
            $winner->sendMessage("§aYou won the " . ($ranked ? "ranked" : "unranked") . " NoDebuff match!");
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
        foreach($this->queuedPlayers as $player){
            if($player->isConnected()){
                $player->sendMessage("§ePractice queue cleared during server shutdown.");
            }
        }
        $this->queuedPlayers = [];
        $this->pendingRespawnRestores = [];
    }
}
