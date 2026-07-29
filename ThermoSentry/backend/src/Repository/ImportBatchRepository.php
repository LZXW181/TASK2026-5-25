<?php

namespace App\Repository;

use App\Entity\ImportBatch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ImportBatch>
 */
class ImportBatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportBatch::class);
    }

    public function findByFileHash(string $fileHash): ?ImportBatch
    {
        return $this->createQueryBuilder('ib')
            ->where('ib.fileHash = :fileHash')
            ->setParameter('fileHash', $fileHash)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function isDuplicateImport(string $fileHash): bool
    {
        return $this->createQueryBuilder('ib')
            ->select('COUNT(ib.id)')
            ->where('ib.fileHash = :fileHash')
            ->setParameter('fileHash', $fileHash)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    public function findImportHistory(int $limit = 50): array
    {
        return $this->createQueryBuilder('ib')
            ->orderBy('ib.importedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findImportsByUser(string $username): array
    {
        return $this->createQueryBuilder('ib')
            ->where('ib.importedBy = :username')
            ->setParameter('username', $username)
            ->orderBy('ib.importedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findImportsInDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('ib')
            ->where('ib.importedAt BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('ib.importedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRecentImports(int $days = 7): array
    {
        $startDate = new \DateTime("-{$days} days");

        return $this->createQueryBuilder('ib')
            ->where('ib.importedAt >= :startDate')
            ->setParameter('startDate', $startDate)
            ->orderBy('ib.importedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countTotalImports(): int
    {
        return (int) $this->createQueryBuilder('ib')
            ->select('COUNT(ib.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTotalRecordsImported(): int
    {
        return (int) $this->createQueryBuilder('ib')
            ->select('SUM(ib.recordCount)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getImportStats(): array
    {
        return $this->createQueryBuilder('ib')
            ->select(
                'COUNT(ib.id) AS totalImports',
                'SUM(ib.recordCount) AS totalRecords',
                'AVG(ib.recordCount) AS avgRecordsPerImport',
                'MIN(ib.importedAt) AS firstImport',
                'MAX(ib.importedAt) AS lastImport'
            )
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findDuplicateHashes(): array
    {
        return $this->createQueryBuilder('ib')
            ->select('ib.fileHash', 'COUNT(ib.id) AS importCount')
            ->groupBy('ib.fileHash')
            ->having('COUNT(ib.id) > 1')
            ->orderBy('importCount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function deleteImportsOlderThan(\DateTimeInterface $date): int
    {
        return $this->createQueryBuilder('ib')
            ->delete()
            ->where('ib.importedAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
