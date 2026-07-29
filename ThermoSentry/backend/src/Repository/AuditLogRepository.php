<?php

namespace App\Repository;

use App\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    public function findByUser(int $userId): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByAction(string $action): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.action = :action')
            ->setParameter('action', $action)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByUserAndAction(int $userId, string $action): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.user = :userId')
            ->andWhere('al.action = :action')
            ->setParameter('userId', $userId)
            ->setParameter('action', $action)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByEntityType(string $entityType): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.entityType = :entityType')
            ->setParameter('entityType', $entityType)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByEntity(string $entityType, int $entityId): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.entityType = :entityType')
            ->andWhere('al.entityId = :entityId')
            ->setParameter('entityType', $entityType)
            ->setParameter('entityId', $entityId)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRecentLogs(int $limit = 100): array
    {
        return $this->createQueryBuilder('al')
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findLogsInDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.createdAt BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLogsByUserInRange(
        int $userId,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate
    ): array {
        return $this->createQueryBuilder('al')
            ->where('al.user = :userId')
            ->andWhere('al.createdAt BETWEEN :startDate AND :endDate')
            ->setParameter('userId', $userId)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLogsByIpAddress(string $ipAddress): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.ipAddress = :ipAddress')
            ->setParameter('ipAddress', $ipAddress)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function createImmutableLog(
        int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $details,
        ?string $ipAddress
    ): AuditLog {
        $log = new AuditLog();
        $log->setAction($action);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setDetails($details);
        $log->setIpAddress($ipAddress);

        if ($userId > 0) {
            $user = $this->getEntityManager()->getRepository(\App\Entity\User::class)->find($userId);
            if ($user) {
                $log->setUser($user);
            }
        }

        $this->getEntityManager()->persist($log);
        $this->getEntityManager()->flush();

        return $log;
    }

    public function countLogsByAction(): array
    {
        return $this->createQueryBuilder('al')
            ->select('al.action', 'COUNT(al.id) AS logCount')
            ->groupBy('al.action')
            ->orderBy('logCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function deleteLogsOlderThan(\DateTimeInterface $date): int
    {
        return $this->createQueryBuilder('al')
            ->delete()
            ->where('al.createdAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
