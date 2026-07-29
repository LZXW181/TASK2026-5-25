<?php

namespace App\Repository;

use App\Entity\ConfigParameter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConfigParameter>
 */
class ConfigParameterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConfigParameter::class);
    }

    public function findByKey(string $key): ?ConfigParameter
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.paramKey = :key')
            ->setParameter('key', $key)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllParameters(): array
    {
        return $this->createQueryBuilder('cp')
            ->orderBy('cp.paramKey', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.paramType = :type')
            ->setParameter('type', $type)
            ->orderBy('cp.paramKey', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findParameterValues(): array
    {
        return $this->createQueryBuilder('cp')
            ->select('cp.paramKey', 'cp.paramValue', 'cp.paramType')
            ->orderBy('cp.paramKey', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findParameterKeys(): array
    {
        return $this->createQueryBuilder('cp')
            ->select('cp.paramKey')
            ->orderBy('cp.paramKey', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findUpdatedByUser(string $username): array
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.updatedBy = :username')
            ->setParameter('username', $username)
            ->orderBy('cp.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRecentlyUpdated(int $limit = 20): array
    {
        return $this->createQueryBuilder('cp')
            ->orderBy('cp.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getParameterValue(string $key): ?string
    {
        $result = $this->createQueryBuilder('cp')
            ->select('cp.paramValue')
            ->where('cp.paramKey = :key')
            ->setParameter('key', $key)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['paramValue'] ?? null;
    }

    public function upsertParameter(string $key, string $value, string $type, ?string $description, ?string $updatedBy): ConfigParameter
    {
        $param = $this->findByKey($key);

        if ($param === null) {
            $param = new ConfigParameter();
            $param->setParamKey($key);
        }

        $param->setParamValue($value);
        $param->setParamType($type);
        if ($description !== null) {
            $param->setDescription($description);
        }
        if ($updatedBy !== null) {
            $param->setUpdatedBy($updatedBy);
        }

        $this->getEntityManager()->persist($param);
        $this->getEntityManager()->flush();

        return $param;
    }

    public function findParametersWithDescription(): array
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.description IS NOT NULL')
            ->andWhere('cp.description != :empty')
            ->setParameter('empty', '')
            ->orderBy('cp.paramKey', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
