<?php

namespace App\Repository;

use App\Entity\Zone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Zone>
 */
class ZoneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Zone::class);
    }

    public function findByFacilityId(string $facilityId): array
    {
        return $this->createQueryBuilder('z')
            ->where('z.facilityId = :facilityId')
            ->setParameter('facilityId', $facilityId)
            ->orderBy('z.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByNameAndFacility(string $name, string $facilityId): ?Zone
    {
        return $this->createQueryBuilder('z')
            ->where('z.name = :name')
            ->andWhere('z.facilityId = :facilityId')
            ->setParameter('name', $name)
            ->setParameter('facilityId', $facilityId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findZoneWithRacks(int $zoneId): ?Zone
    {
        return $this->createQueryBuilder('z')
            ->leftJoin('z.racks', 'r')
            ->addSelect('r')
            ->where('z.id = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findZoneWithAggregations(int $zoneId): ?Zone
    {
        return $this->createQueryBuilder('z')
            ->leftJoin('z.zoneAggregations', 'za')
            ->addSelect('za')
            ->where('z.id = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findZoneFull(int $zoneId): ?Zone
    {
        return $this->createQueryBuilder('z')
            ->leftJoin('z.racks', 'r')
            ->addSelect('r')
            ->leftJoin('r.sensors', 's')
            ->addSelect('s')
            ->leftJoin('z.zoneAggregations', 'za')
            ->addSelect('za')
            ->where('z.id = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findZonesWithRackCount(): array
    {
        return $this->createQueryBuilder('z')
            ->select('z', 'COUNT(r.id) AS HIDDEN rackCount')
            ->leftJoin('z.racks', 'r')
            ->groupBy('z.id')
            ->orderBy('z.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findZonesWithAlertCount(): array
    {
        return $this->createQueryBuilder('z')
            ->select('z', 'COUNT(a.id) AS HIDDEN alertCount')
            ->leftJoin('z.alerts', 'a')
            ->groupBy('z.id')
            ->orderBy('alertCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findFacilities(): array
    {
        return $this->createQueryBuilder('z')
            ->select('DISTINCT z.facilityId')
            ->orderBy('z.facilityId', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function countRacksInZone(int $zoneId): int
    {
        return (int) $this->createQueryBuilder('z')
            ->select('COUNT(r.id)')
            ->leftJoin('z.racks', 'r')
            ->where('z.id = :zoneId')
            ->setParameter('zoneId', $zoneId)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
