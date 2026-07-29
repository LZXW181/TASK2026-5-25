<?php

namespace App\Service;

use App\Entity\Alert;
use App\Entity\ZoneAggregation;
use App\Repository\ZoneAggregationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Psr\Log\LoggerInterface;

class CoolingEfficiencyService
{
    private const CEI_WARNING_THRESHOLD = 0.65;

    public function __construct(
        private ZoneAggregationRepository $zoneAggregationRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private LoggerInterface $logger,
    ) {
    }

    public function calculateCeiForZone(int $zoneId): float
    {
        $aggregation = $this->zoneAggregationRepository->findByZone($zoneId);

        if ($aggregation === null) {
            throw new \RuntimeException("No aggregation found for zone {$zoneId}");
        }

        $coldAisleAvg = $aggregation->getColdAisleAvg();
        $hotAisleAvg = $aggregation->getHotAisleAvg();

        if ($coldAisleAvg === null || $hotAisleAvg === null || (float) $hotAisleAvg === 0.0) {
            $this->logger->warning('Cannot calculate CEI: missing aisle averages', ['zoneId' => $zoneId]);
            return 0.0;
        }

        $cei = (float) $coldAisleAvg / (float) $hotAisleAvg;

        $aggregation->setCoolingEfficiencyIndex(number_format($cei, 2, '.', ''));
        $aggregation->setUpdatedAt(new \DateTime());

        try {
            $this->zoneAggregationRepository->updateWithOptimisticLock($aggregation);
        } catch (OptimisticLockException $e) {
            $this->logger->warning('Optimistic lock conflict updating CEI', ['zoneId' => $zoneId]);
            throw new \RuntimeException('Concurrent modification detected, please retry');
        }

        if ($cei < self::CEI_WARNING_THRESHOLD) {
            $this->createWarningAlert($zoneId, $cei);
        }

        return $cei;
    }

    private function createWarningAlert(int $zoneId, float $cei): void
    {
        $alert = new Alert();
        $alert->setZone($this->entityManager->getRepository(\App\Entity\Zone::class)->find($zoneId));
        $alert->setSeverity('warning');
        $alert->setType('CEI_LOW');
        $alert->setMessage(sprintf('Cooling Efficiency Index is %.2f, below threshold of %.2f', $cei, self::CEI_WARNING_THRESHOLD));
        $alert->setStatus('open');
        $alert->setCreatedAt(new \DateTime());

        $this->entityManager->persist($alert);
        $this->entityManager->flush();

        $this->logger->warning('CEI warning alert created', [
            'zoneId' => $zoneId,
            'cei' => $cei,
        ]);
    }
}
