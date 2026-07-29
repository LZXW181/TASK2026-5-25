<?php

namespace App\Repository;

use App\Entity\ZoneAggregation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ZoneAggregation>
 */
class ZoneAggregationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ZoneAggregation::class);
    }

    public function findByZone(int $zoneId): ?ZoneAggregation
    {
        return $this->createQueryBuilder('za')
            ->where('za.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllByZone(int $zoneId): array
    {
        return $this->createQueryBuilder('za')
            ->where('za.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->orderBy('za.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLatestByZone(int $zoneId): ?ZoneAggregation
    {
        return $this->createQueryBuilder('za')
            ->where('za.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->orderBy('za.updatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAggregationsWithHighTemp(float $minAvgTemp): array
    {
        return $this->createQueryBuilder('za')
            ->where('za.avgTemp >= :minAvgTemp')
            ->setParameter('minAvgTemp', $minAvgTemp)
            ->orderBy('za.avgTemp', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAggregationsWithLowEfficiency(float $minEfficiency): array
    {
        return $this->createQueryBuilder('za')
            ->where('za.coolingEfficiencyIndex IS NOT NULL')
            ->andWhere('za.coolingEfficiencyIndex < :minEfficiency')
            ->setParameter('minEfficiency', $minEfficiency)
            ->orderBy('za.coolingEfficiencyIndex', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAggregationsInRange(
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate
    ): array {
        return $this->createQueryBuilder('za')
            ->where('za.updatedAt BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('za.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function updateWithOptimisticLock(ZoneAggregation $aggregation): void
    {
        $entityManager = $this->getEntityManager();

        try {
            $entityManager->persist($aggregation);
            $entityManager->flush();
        } catch (OptimisticLockException $e) {
            throw $e;
        }
    }

    public function findZonesWithAggregations(): array
    {
        return $this->createQueryBuilder('za')
            ->innerJoin('za.zone', 'z')
            ->addSelect('z')
            ->orderBy('za.avgTemp', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getTemperatureAverages(): array
    {
        return $this->createQueryBuilder('za')
            ->select('AVG(za.avgTemp) AS overallAvg', 'MIN(za.avgTemp) AS minAvg', 'MAX(za.avgTemp) AS maxAvg')
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getCoolingEfficiencyStats(): array
    {
        return $this->createQueryBuilder('za')
            ->select('AVG(za.coolingEfficiencyIndex) AS avgEfficiency', 'MIN(za.coolingEfficiencyIndex) AS minEfficiency', 'MAX(za.coolingEfficiencyIndex) AS maxEfficiency')
            ->where('za.coolingEfficiencyIndex IS NOT NULL')
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function deleteAggregationsOlderThan(\DateTimeInterface $date): int
    {
        return $this->createQueryBuilder('za')
            ->delete()
            ->where('za.updatedAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
