<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use LogicException;

final class MatchManager{

    /** @var array<string, PracticeMatch> */
    private array $matches = [];

    /** @var array<string, string> UUID => match ID */
    private array $playerMatches = [];

    public function createDuel(string $kitId, string $playerA, string $playerB, bool $ranked = false) : PracticeMatch{
        if($playerA === $playerB){
            throw new LogicException("A player cannot duel themselves");
        }
        if(isset($this->playerMatches[$playerA]) || isset($this->playerMatches[$playerB])){
            throw new LogicException("A participant is already assigned to a match");
        }

        $matchId = bin2hex(random_bytes(8));
        $match = new PracticeMatch(
            $matchId,
            $ranked ? "ranked_duel" : "unranked_duel",
            $kitId,
            time(),
            [$playerA],
            [$playerB]
        );
        $match->beginCountdown();

        $this->matches[$matchId] = $match;
        $this->playerMatches[$playerA] = $matchId;
        $this->playerMatches[$playerB] = $matchId;
        return $match;
    }

    /**
     * Create a team match (party-vs-party, 2026-12-11). Teams may be any
     * size >= 1; the queue only pairs equal-sized parties. Mode is the
     * match mode string, e.g. "unranked_team" (ranked party queue is
     * off, so ranked team matches are not created by matchmaking).
     */
    public function createTeamMatch(string $kitId, array $teamA, array $teamB, string $mode = "unranked_team") : PracticeMatch{
        if($teamA === [] || $teamB === []){
            throw new LogicException("A team match requires at least one participant on each team");
        }
        foreach(array_merge($teamA, $teamB) as $uuid){
            if(isset($this->playerMatches[$uuid])){
                throw new LogicException("A participant is already assigned to a match");
            }
        }
        $matchId = bin2hex(random_bytes(8));
        $match = new PracticeMatch($matchId, $mode, $kitId, time(), $teamA, $teamB);
        $match->beginCountdown();
        $this->matches[$matchId] = $match;
        foreach(array_merge($teamA, $teamB) as $uuid){
            $this->playerMatches[$uuid] = $matchId;
        }
        return $match;
    }

    public function complete(string $matchId, string $winnerUuid) : PracticeMatch{
        $match = $this->get($matchId);
        $winnerTeam = $match->getTeamOf($winnerUuid);
        if($winnerTeam === null){
            throw new LogicException("Winner is not a participant in this match");
        }
        $match->complete($winnerTeam);
        $this->releaseParticipants($match);
        return $match;
    }

    /** Ends a match as a draw; both players' Elo moves toward each other. */
    public function draw(string $matchId) : PracticeMatch{
        $match = $this->get($matchId);
        $match->draw();
        $this->releaseParticipants($match);
        return $match;
    }

    public function cancel(string $matchId) : PracticeMatch{
        $match = $this->get($matchId);
        $match->cancel();
        $this->releaseParticipants($match);
        return $match;
    }

    public function get(string $matchId) : PracticeMatch{
        if(!isset($this->matches[$matchId])){
            throw new LogicException("Unknown match: " . $matchId);
        }
        return $this->matches[$matchId];
    }

    public function getForPlayer(string $uuid) : ?PracticeMatch{
        $matchId = $this->playerMatches[$uuid] ?? null;
        return $matchId === null ? null : ($this->matches[$matchId] ?? null);
    }

    /** @return array<string, PracticeMatch> match id => match (for /duel spectate). */
    public function all() : array{
        return $this->matches;
    }

    public function isInMatch(string $uuid) : bool{
        return isset($this->playerMatches[$uuid]);
    }

    private function releaseParticipants(PracticeMatch $match) : void{
        foreach($match->getParticipants() as $uuid => $_team){
            unset($this->playerMatches[$uuid]);
        }
    }
}
