<?php

namespace App\Repository;

use App\Entity\Sensor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Sensor>
 */
class SensorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sensor::class);
    }

    public function findByRack(int $rackId): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.rack = :rackId')
            ->setParameter('rackId', $rackId)
            ->orderBy('s.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByPositionAndRack(string $position, int $rackId): ?Sensor
    {
        return $this->createQueryBuilder('s')
            ->where('s.position = :position')
            ->andWhere('s.rack = :rackId')
            ->setParameter('position', $position)
            ->setParameter('rackId', $rackId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findSensorWithReadings(int $sensorId, ?int $limit = null): ?Sensor
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.readings', 'r')
            ->addSelect('r')
            ->where('s.id = :sensorId')
            ->setParameter('sensorId', $sensorId)
            ->orderBy('r.recordedAt', 'DESC');

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findSensorFull(int $sensorId): ?Sensor
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.rack', 'rk')
            ->addSelect('rk')
            ->leftJoin('rk.zone', 'z')
            ->addSelect('z')
            ->leftJoin('s.readings', 'r')
            ->addSelect('r')
            ->where('s.id = :sensorId')
            ->setParameter('sensorId', $sensorId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findSensorsWithLatestReading(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.readings', 'r', 'WITH', 'r.id = (
                SELECT MAX(r2.id) FROM App\Entity\Reading r2 WHERE r2.sensor = s
            )')
            ->addSelect('r')
            ->orderBy('s.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findSensorsByZone(int $zoneId): array
    {
        return $this->createQueryBuilder('s')
            ->innerJoin('s.rack', 'r')
            ->where('r.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->orderBy('r.positionInZone', 'ASC')
            ->addOrderBy('s.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findSensorsWithReadingCount(): array
    {
        return $this->createQueryBuilder('s')
            ->select('s', 'COUNT(r.id) AS HIDDEN readingCount')
            ->leftJoin('s.readings', 'r')
            ->groupBy('s.id')
            ->orderBy('readingCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countReadingsForSensor(int $sensorId): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(r.id)')
            ->leftJoin('s.readings', 'r')
            ->where('s.id = :sensorId')
            ->setParameter('sensorId', $sensorId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findByFacility(string $facilityId): array
    {
        return $this->createQueryBuilder('s')
            ->innerJoin('s.rack', 'r')
            ->innerJoin('r.zone', 'z')
            ->where('z.facilityId = :facilityId')
            ->setParameter('facilityId', $facilityId)
            ->orderBy('z.name', 'ASC')
            ->addOrderBy('r.positionInZone', 'ASC')
            ->addOrderBy('s.position', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
