<?php

namespace App\MessageHandler;

use App\Message\PredictiveCalculationMessage;
use App\Service\PredictiveEngineService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class PredictiveCalculationHandler
{
    public function __construct(
        private PredictiveEngineService $predictiveEngineService,
    ) {
    }

    public function __invoke(PredictiveCalculationMessage $message): void
    {
        $this->predictiveEngineService->analyzeRack($message->getRackId());
    }
}
