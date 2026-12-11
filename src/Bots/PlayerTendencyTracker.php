<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class PlayerTendencyTracker{

    private int $attacks = 0;
    private int $heals = 0;
    private int $retreats = 0;
    private int $pearls = 0;
    private int $rushes = 0;
    private int $observations = 0;

    public function recordAttack() : void{
        ++$this->attacks;
        ++$this->observations;
    }

    public function recordHeal() : void{
        ++$this->heals;
        ++$this->observations;
    }

    public function recordRetreat() : void{
        ++$this->retreats;
        ++$this->observations;
    }

    public function recordPearl() : void{
        ++$this->pearls;
        ++$this->observations;
    }

    public function recordRush() : void{
        ++$this->rushes;
        ++$this->observations;
    }

    public function getAggression() : float{
        if($this->observations === 0){
            return 0.5;
        }
        return min(1.0, ($this->attacks + ($this->retreats * 0.15)) / $this->observations);
    }

    public function getHealingFrequency() : float{
        return $this->observations === 0 ? 0.0 : $this->heals / $this->observations;
    }

    public function getRetreatFrequency() : float{
        return $this->observations === 0 ? 0.0 : $this->retreats / $this->observations;
    }

    public function getPearlFrequency() : float{
        return $this->observations === 0 ? 0.0 : $this->pearls / $this->observations;
    }

    public function getRushFrequency() : float{
        return $this->observations === 0 ? 0.0 : $this->rushes / $this->observations;
    }

    /**
     * Habits only count once enough has been observed: a single heal or
     * retreat is noise, a pattern is exploitable.
     */
    public function isHabitualHealer() : bool{
        return $this->observations >= 4 && $this->getHealingFrequency() >= 0.35;
    }

    public function isHabitualRetreater() : bool{
        return $this->observations >= 4 && $this->getRetreatFrequency() >= 0.35;
    }

    public function isHabitualPearler() : bool{
        return $this->observations >= 4 && $this->getPearlFrequency() >= 0.25;
    }

    public function isRusher() : bool{
        return $this->observations >= 4 && $this->getRushFrequency() >= 0.5;
    }

    public function reset() : void{
        $this->attacks = 0;
        $this->heals = 0;
        $this->retreats = 0;
        $this->pearls = 0;
        $this->rushes = 0;
        $this->observations = 0;
    }
}
