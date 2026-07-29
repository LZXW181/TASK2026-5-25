<?php

namespace App\Repository;

use App\Entity\Alert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Alert>
 */
class AlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Alert::class);
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.status = :status')
            ->setParameter('status', $status)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findBySeverity(string $severity): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.severity = :severity')
            ->setParameter('severity', $severity)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatusAndSeverity(string $status, string $severity): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.status = :status')
            ->andWhere('a.severity = :severity')
            ->setParameter('status', $status)
            ->setParameter('severity', $severity)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findActiveAlerts(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.status IN (:statuses)')
            ->setParameter('statuses', ['active', 'acknowledged'])
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findUnacknowledgedAlerts(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.status = :status')
            ->setParameter('status', 'active')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAlertsByRack(int $rackId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.rack = :rackId')
            ->setParameter('rackId', $rackId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAlertsByZone(int $zoneId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAlertsByFacility(string $facilityId): array
    {
        return $this->createQueryBuilder('a')
            ->innerJoin('a.zone', 'z')
            ->where('z.facilityId = :facilityId')
            ->setParameter('facilityId', $facilityId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRecentAlerts(int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findAlertsInDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.createdAt BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countActiveAlerts(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.status IN (:statuses)')
            ->setParameter('statuses', ['active', 'acknowledged'])
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countAlertsBySeverity(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a.severity', 'COUNT(a.id) AS alertCount')
            ->where('a.status IN (:statuses)')
            ->setParameter('statuses', ['active', 'acknowledged'])
            ->groupBy('a.severity')
            ->getQuery()
            ->getResult();
    }

    public function findCriticalAlerts(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.severity = :severity')
            ->andWhere('a.status IN (:statuses)')
            ->setParameter('severity', 'critical')
            ->setParameter('statuses', ['active', 'acknowledged'])
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
