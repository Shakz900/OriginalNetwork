<?php

declare(strict_types=1);

namespace Network\Core\Practice;

final class PracticeArenaSlot{

    public function __construct(
        public readonly int $index,
        public readonly int $offsetX,
        public readonly int $offsetZ
    ){}
}
