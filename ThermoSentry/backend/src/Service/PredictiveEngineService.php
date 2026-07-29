<?php

namespace App\Service;

use App\Entity\Alert;
use App\Entity\Rack;
use App\Repository\RackRepository;
use App\Repository\ReadingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class PredictiveEngineService
{
    private const TEMP_THRESHOLD_F = 95.0;
    private const PROJECTION_MINUTES = 30;

    public function __construct(
        private RackRepository $rackRepository,
        private ReadingRepository $readingRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private LoggerInterface $logger,
    ) {
    }

    public function analyzeRack(int $rackId): ?Alert
    {
        $rack = $this->rackRepository->find($rackId);
        if ($rack === null) {
            $this->logger->warning('Rack not found for predictive analysis', ['rackId' => $rackId]);
            return null;
        }

        $sensors = $rack->getSensors();
        if ($sensors->isEmpty()) {
            return null;
        }

        $sensorIds = [];
        foreach ($sensors as $sensor) {
            $sensorIds[] = $sensor->getId();
        }

        $cutoff = new \DateTime('-60 minutes');
        $readings = $this->readingRepository->createQueryBuilder('r')
            ->where('r.sensor IN (:sensorIds)')
            ->andWhere('r.recordedAt >= :cutoff')
            ->setParameter('sensorIds', $sensorIds)
            ->setParameter('cutoff', $cutoff)
            ->orderBy('r.recordedAt', 'ASC')
            ->getQuery()
            ->getResult();

        if (count($readings) < 2) {
            return null;
        }

        $projectedTemp = $this->linearRegression($readings);

        if ($projectedTemp > self::TEMP_THRESHOLD_F) {
            return $this->createAlert($rack, $projectedTemp);
        }

        return null;
    }

    private function linearRegression(array $readings): float
    {
        $n = count($readings);
        $sumX = 0;
        $sumY = 0;
        $sumXY = 0;
        $sumX2 = 0;

        $startTime = $readings[0]->getRecordedAt()->getTimestamp();

        foreach ($readings as $reading) {
            $x = ($reading->getRecordedAt()->getTimestamp() - $startTime) / 60;
            $y = (float) $reading->getTemperature();

            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumX2 += $x * $x;
        }

        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        $intercept = ($sumY - $slope * $sumX) / $n;

        return $slope * self::PROJECTION_MINUTES + $intercept;
    }

    private function createAlert(Rack $rack, float $projectedTemp): Alert
    {
        $alert = new Alert();
        $alert->setRack($rack);
        $alert->setZone($rack->getZone());
        $alert->setSeverity('critical');
        $alert->setType('TEMP_PREDICTION');
        $alert->setMessage(sprintf(
            'Predicted temperature of %.1fF at +%d minutes exceeds threshold of %.1fF',
            $projectedTemp,
            self::PROJECTION_MINUTES,
            self::TEMP_THRESHOLD_F,
        ));
        $alert->setStatus('open');
        $alert->setCreatedAt(new \DateTime());

        $this->entityManager->persist($alert);
        $this->entityManager->flush();

        $this->logger->critical('Predictive temperature alert created', [
            'rackId' => $rack->getId(),
            'projectedTemp' => $projectedTemp,
        ]);

        return $alert;
    }

    public function runAnalysisForAllRacks(): int
    {
        $racks = $this->rackRepository->findAll();
        $alertCount = 0;

        foreach ($racks as $rack) {
            $alert = $this->analyzeRack($rack->getId());
            if ($alert !== null) {
                $alertCount++;
            }
        }

        $this->logger->info('Predictive analysis completed', ['alertsGenerated' => $alertCount]);
        return $alertCount;
    }
}
