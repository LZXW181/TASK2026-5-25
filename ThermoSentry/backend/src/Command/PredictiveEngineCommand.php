<?php

namespace App\Command;

use App\Service\PredictiveEngineService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:predictive-engine:run', description: 'Run predictive analysis for temperature anomalies')]
class PredictiveEngineCommand extends Command
{
    public function __construct(
        private PredictiveEngineService $predictiveEngineService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('ThermoSentry Predictive Engine');

        $io->section('Running predictive analysis...');

        try {
            $results = $this->predictiveEngineService->analyze();

            $io->success(sprintf(
                'Predictive analysis complete. %d anomalies detected, %d predictions generated.',
                $results['anomalies_count'],
                $results['predictions_count']
            ));

            if (!empty($results['warnings'])) {
                $io->warning($results['warnings']);
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Predictive engine failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
