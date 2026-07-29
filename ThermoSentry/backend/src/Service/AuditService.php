<?php

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Repository\AuditLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class AuditService
{
    public function __construct(
        private AuditLogRepository $auditLogRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    public function log(
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $details = null,
        ?string $ip = null,
    ): AuditLog {
        $log = new AuditLog();
        $log->setAction($action);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setDetails($details);
        $log->setIpAddress($ip);

        if ($userId !== null && $userId > 0) {
            $user = $this->entityManager->getRepository(User::class)->find($userId);
            if ($user) {
                $log->setUser($user);
            }
        }

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        $this->logger->info('Audit log created', [
            'action' => $action,
            'entityType' => $entityType,
            'entityId' => $entityId,
            'userId' => $userId,
        ]);

        return $log;
    }
}
