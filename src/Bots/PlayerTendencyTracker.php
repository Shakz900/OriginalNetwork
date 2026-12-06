<?php

declare(strict_types=1);

namespace Network\Core\Bots;

final class PlayerTendencyTracker{

    private int $attacks = 0;
    private int $heals = 0;
    private int $retreats = 0;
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

    public function getAggression() : float{
        if($this->observations === 0){
            return 0.5;
        }
        return min(1.0, ($this->attacks + ($this->retreats * 0.15)) / $this->observations);
    }

    public function getHealingFrequency() : float{
        return $this->observations === 0 ? 0.0 : $this->heals / $this->observations;
    }

    public function reset() : void{
        $this->attacks = 0;
        $this->heals = 0;
        $this->retreats = 0;
        $this->observations = 0;
    }
}
