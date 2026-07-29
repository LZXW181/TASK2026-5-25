<?php

namespace App\Message;

class PredictiveCalculationMessage
{
    public function __construct(
        private int $rackId,
    ) {
    }

    public function getRackId(): int
    {
        return $this->rackId;
    }
}
