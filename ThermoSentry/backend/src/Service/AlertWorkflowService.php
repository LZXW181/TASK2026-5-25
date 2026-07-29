<?php

namespace App\Service;

use App\Entity\Alert;
use App\Repository\AlertRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class AlertWorkflowService
{
    private const VALID_TRANSITIONS = [
        'open' => ['acknowledged'],
        'acknowledged' => ['escalated'],
        'escalated' => ['resolved'],
    ];

    public function __construct(
        private AlertRepository $alertRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private LoggerInterface $logger,
    ) {
    }

    public function transition(Alert $alert, string $newStatus, ?string $acknowledgedBy = null): Alert
    {
        $currentStatus = $alert->getStatus();

        if (!isset(self::VALID_TRANSITIONS[$currentStatus])) {
            throw new \RuntimeException("Alert in status '{$currentStatus}' cannot be transitioned");
        }

        if (!in_array($newStatus, self::VALID_TRANSITIONS[$currentStatus], true)) {
            throw new \RuntimeException(sprintf(
                'Invalid transition from "%s" to "%s". Allowed: %s',
                $currentStatus,
                $newStatus,
                implode(', ', self::VALID_TRANSITIONS[$currentStatus]),
            ));
        }

        $alert->setStatus($newStatus);

        if ($newStatus === 'acknowledged') {
            $alert->setAcknowledgedBy($acknowledgedBy);
            $alert->setAcknowledgedAt(new \DateTime());
        } elseif ($newStatus === 'resolved') {
            $alert->setResolvedAt(new \DateTime());
        }

        $this->entityManager->flush();

        $this->auditService->log(
            null,
            'ALERT_STATUS_CHANGE',
            'Alert',
            $alert->getId(),
            ['from' => $currentStatus, 'to' => $newStatus],
        );

        $this->logger->info('Alert status transitioned', [
            'alertId' => $alert->getId(),
            'from' => $currentStatus,
            'to' => $newStatus,
        ]);

        return $alert;
    }

    public function acknowledge(Alert $alert, string $acknowledgedBy): Alert
    {
        return $this->transition($alert, 'acknowledged', $acknowledgedBy);
    }

    public function escalate(Alert $alert): Alert
    {
        return $this->transition($alert, 'escalated');
    }

    public function resolve(Alert $alert): Alert
    {
        return $this->transition($alert, 'resolved');
    }
}
