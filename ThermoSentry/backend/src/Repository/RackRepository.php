<?php

namespace App\Repository;

use App\Entity\Rack;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Rack>
 */
class RackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Rack::class);
    }

    public function findByZone(int $zoneId): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->orderBy('r.positionInZone', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByNameAndZone(string $name, int $zoneId): ?Rack
    {
        return $this->createQueryBuilder('r')
            ->where('r.name = :name')
            ->andWhere('r.zone = :zoneId')
            ->setParameter('name', $name)
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findRackWithSensors(int $rackId): ?Rack
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.sensors', 's')
            ->addSelect('s')
            ->where('r.id = :rackId')
            ->setParameter('rackId', $rackId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findRackFull(int $rackId): ?Rack
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.sensors', 's')
            ->addSelect('s')
            ->leftJoin('s.readings', 'rd')
            ->addSelect('rd')
            ->leftJoin('r.alerts', 'a')
            ->addSelect('a')
            ->where('r.id = :rackId')
            ->setParameter('rackId', $rackId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findRacksWithSensorCount(): array
    {
        return $this->createQueryBuilder('r')
            ->select('r', 'COUNT(s.id) AS HIDDEN sensorCount')
            ->leftJoin('r.sensors', 's')
            ->groupBy('r.id')
            ->orderBy('sensorCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRacksWithAlertCount(): array
    {
        return $this->createQueryBuilder('r')
            ->select('r', 'COUNT(a.id) AS HIDDEN alertCount')
            ->leftJoin('r.alerts', 'a')
            ->groupBy('r.id')
            ->orderBy('alertCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countSensorsInRack(int $rackId): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(s.id)')
            ->leftJoin('r.sensors', 's')
            ->where('r.id = :rackId')
            ->setParameter('rackId', $rackId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findRacksByFacility(string $facilityId): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.zone', 'z')
            ->where('z.facilityId = :facilityId')
            ->setParameter('facilityId', $facilityId)
            ->orderBy('z.name', 'ASC')
            ->addOrderBy('r.positionInZone', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAvailablePosition(int $zoneId): ?int
    {
        $maxPosition = $this->createQueryBuilder('r')
            ->select('MAX(r.positionInZone)')
            ->where('r.zone = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getSingleScalarResult();

        return $maxPosition !== null ? (int) $maxPosition + 1 : 0;
    }
}
