<?php

namespace App\Repository;

use App\Entity\Reading;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reading>
 */
class ReadingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reading::class);
    }

    public function findBySensor(int $sensorId, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->where('r.sensor = :sensorId')
            ->setParameter('sensorId', $sensorId)
            ->orderBy('r.recordedAt', 'DESC');

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function findBySensorAndDateRange(
        int $sensorId,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate
    ): array {
        return $this->createQueryBuilder('r')
            ->where('r.sensor = :sensorId')
            ->andWhere('r.recordedAt BETWEEN :startDate AND :endDate')
            ->setParameter('sensorId', $sensorId)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('r.recordedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findLatestBySensor(int $sensorId): ?Reading
    {
        return $this->createQueryBuilder('r')
            ->where('r.sensor = :sensorId')
            ->setParameter('sensorId', $sensorId)
            ->orderBy('r.recordedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLatestReadingsBySensors(array $sensorIds): array
    {
        if (empty($sensorIds)) {
            return [];
        }

        return $this->createQueryBuilder('r')
            ->where('r.sensor IN (:sensorIds)')
            ->setParameter('sensorIds', $sensorIds)
            ->orderBy('r.recordedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findReadingsWithTemperatureAbove(float $temperature): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.temperature > :temperature')
            ->setParameter('temperature', $temperature)
            ->orderBy('r.recordedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findReadingsWithTemperatureBelow(float $temperature): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.temperature < :temperature')
            ->setParameter('temperature', $temperature)
            ->orderBy('r.recordedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findReadingsInRange(
        float $minTemp,
        float $maxTemp,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate
    ): array {
        return $this->createQueryBuilder('r')
            ->where('r.temperature BETWEEN :minTemp AND :maxTemp')
            ->andWhere('r.recordedAt BETWEEN :startDate AND :endDate')
            ->setParameter('minTemp', $minTemp)
            ->setParameter('maxTemp', $maxTemp)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('r.recordedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getTemperatureStats(int $sensorId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): ?array
    {
        return $this->createQueryBuilder('r')
            ->select('MIN(r.temperature) AS minTemp', 'MAX(r.temperature) AS maxTemp', 'AVG(r.temperature) AS avgTemp', 'COUNT(r.id) AS readingCount')
            ->where('r.sensor = :sensorId')
            ->andWhere('r.recordedAt BETWEEN :startDate AND :endDate')
            ->setParameter('sensorId', $sensorId)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findReadingsByZone(int $zoneId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.sensor', 's')
            ->innerJoin('s.rack', 'rk')
            ->innerJoin('rk.zone', 'z')
            ->where('z.id = :zoneId')
            ->andWhere('r.recordedAt BETWEEN :startDate AND :endDate')
            ->setParameter('zoneId', $zoneId)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('r.recordedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function batchInsert(array $readings): void
    {
        $entityManager = $this->getEntityManager();
        $batchSize = 50;

        foreach (array_chunk($readings, $batchSize) as $batch) {
            foreach ($batch as $reading) {
                $entityManager->persist($reading);
            }
            $entityManager->flush();
            $entityManager->clear();
        }
    }

    public function deleteReadingsOlderThan(\DateTimeInterface $date): int
    {
        return $this->createQueryBuilder('r')
            ->delete()
            ->where('r.recordedAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
