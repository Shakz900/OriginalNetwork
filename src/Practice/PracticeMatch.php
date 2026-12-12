<?php

declare(strict_types=1);

namespace Network\Core\Practice;

use InvalidArgumentException;
use LogicException;

final class PracticeMatch{

    private MatchStatus $status = MatchStatus::WAITING;
    private ?string $winnerTeam = null;
    private ?int $endedAt = null;
    /** @var array<array-key, mixed> */
    private array $participants = [];

    public function __construct(
        private readonly string $matchId,
        private readonly string $mode,
        private readonly string $kitId,
        private readonly int $createdAt,
        array $teamA,
        array $teamB
    ){
        if($matchId === "" || $mode === "" || $kitId === ""){
            throw new InvalidArgumentException("Match identifiers and mode must not be empty");
        }
        if(count($teamA) < 1 || count($teamB) < 1){
            throw new InvalidArgumentException("A match requires at least one participant on each team");
        }

        foreach(["A" => $teamA, "B" => $teamB] as $team => $members){
            foreach($members as $uuid){
                if(!is_string($uuid) || $uuid === ""){
                    throw new InvalidArgumentException("Participant UUIDs must be non-empty strings");
                }
                if(isset($this->participants[$uuid])){
                    throw new InvalidArgumentException("A participant cannot appear more than once in a match");
                }
                $this->participants[$uuid] = $team;
            }
        }
    }

    public function getId() : string{ return $this->matchId; }
    public function getMode() : string{ return $this->mode; }
    public function getKitId() : string{ return $this->kitId; }
    public function getCreatedAt() : int{ return $this->createdAt; }
    public function getStatus() : MatchStatus{ return $this->status; }
    public function getWinnerTeam() : ?string{ return $this->winnerTeam; }
    public function getEndedAt() : ?int{ return $this->endedAt; }
    public function getParticipants() : array{ return $this->participants; }

    public function beginCountdown() : void{
        if($this->status !== MatchStatus::WAITING){
            throw new LogicException("Only waiting matches can enter the starting countdown");
        }
        $this->status = MatchStatus::STARTING;
    }

    public function start() : void{
        if($this->status !== MatchStatus::WAITING && $this->status !== MatchStatus::STARTING){
            throw new LogicException("Only waiting matches can start");
        }
        $this->status = MatchStatus::ACTIVE;
    }

    public function complete(string $winnerTeam, ?int $endedAt = null) : void{
        if($this->status !== MatchStatus::ACTIVE){
            throw new LogicException("Only active matches can be completed");
        }
        if(!in_array($winnerTeam, ["A", "B"], true)){
            throw new InvalidArgumentException("Winner team must be A or B");
        }
        $this->winnerTeam = $winnerTeam;
        $this->endedAt = $endedAt ?? time();
        $this->status = MatchStatus::COMPLETED;
    }

    /** A draw (e.g. both players disconnect): match ends with no winner. */
    public function draw(?int $endedAt = null) : void{
        if($this->status !== MatchStatus::ACTIVE && $this->status !== MatchStatus::STARTING){
            throw new LogicException("Only active or starting matches can end in a draw");
        }
        $this->winnerTeam = null;
        $this->endedAt = $endedAt ?? time();
        $this->status = MatchStatus::COMPLETED;
    }

    public function cancel(?int $endedAt = null) : void{
        if($this->status->isTerminal()){
            throw new LogicException("A terminal match cannot be cancelled again");
        }
        $this->endedAt = $endedAt ?? time();
        $this->status = MatchStatus::CANCELLED;
    }

    public function getTeamOf(string $uuid) : ?string{
        return $this->participants[$uuid] ?? null;
    }

    public function getTeamSize(string $team) : int{
        if(!in_array($team, ["A", "B"], true)){
            throw new InvalidArgumentException("Team must be A or B");
        }
        return count(array_filter($this->participants, static fn(string $value) : bool => $value === $team));
    }
}
