<?php

namespace App\Service;

use App\Repository\ConfigParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class BackupService
{
    public function __construct(
        private ConfigParameterRepository $configParameterRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private LoggerInterface $logger,
        private string $backupStoragePath,
        private string $mysqlPath = 'mysql',
        private string $mysqldumpPath = 'mysqldump',
    ) {
    }

    public function performBackup(): string
    {
        $databaseUrl = $this->getDatabaseUrl();
        $params = $this->parseDatabaseUrl($databaseUrl);

        $filename = sprintf('thermosentry_backup_%s.sql', (new \DateTime())->format('Y-m-d_His'));
        $filepath = $this->backupStoragePath . '/' . $filename;

        if (!is_dir($this->backupStoragePath)) {
            mkdir($this->backupStoragePath, 0755, true);
        }

        $command = sprintf(
            '%s --host=%s --port=%d --user=%s --password=%s --single-transaction --routines --triggers %s > %s 2>&1',
            $this->mysqldumpPath,
            escapeshellarg($params['host']),
            (int) $params['port'],
            escapeshellarg($params['user']),
            escapeshellarg($params['password']),
            escapeshellarg($params['database']),
            escapeshellarg($filepath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->logger->error('Backup failed', ['output' => $output, 'returnCode' => $returnCode]);
            throw new \RuntimeException('Backup failed: ' . implode("\n", $output));
        }

        $this->auditService->log(null, 'BACKUP_CREATED', 'Backup', null, [
            'filename' => $filename,
            'size' => filesize($filepath),
        ]);

        $this->logger->info('Backup created', ['filename' => $filename, 'size' => filesize($filepath)]);

        return $filepath;
    }

    public function listBackups(): array
    {
        if (!is_dir($this->backupStoragePath)) {
            return [];
        }

        $files = glob($this->backupStoragePath . '/thermosentry_backup_*.sql');
        $backups = [];

        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'createdAt' => new \DateTime('@' . filemtime($file)),
            ];
        }

        usort($backups, fn($a, $b) => $b['createdAt'] <=> $a['createdAt']);

        return $backups;
    }

    public function restoreBackup(string $filename): void
    {
        $filepath = $this->backupStoragePath . '/' . basename($filename);

        if (!file_exists($filepath)) {
            throw new \RuntimeException("Backup file not found: {$filename}");
        }

        $databaseUrl = $this->getDatabaseUrl();
        $params = $this->parseDatabaseUrl($databaseUrl);

        $command = sprintf(
            '%s --host=%s --port=%d --user=%s --password=%s %s < %s 2>&1',
            $this->mysqlPath,
            escapeshellarg($params['host']),
            (int) $params['port'],
            escapeshellarg($params['user']),
            escapeshellarg($params['password']),
            escapeshellarg($params['database']),
            escapeshellarg($filepath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $this->logger->error('Restore failed', ['output' => $output, 'returnCode' => $returnCode]);
            throw new \RuntimeException('Restore failed: ' . implode("\n", $output));
        }

        $this->auditService->log(null, 'BACKUP_RESTORED', 'Backup', null, [
            'filename' => $filename,
        ]);

        $this->logger->info('Backup restored', ['filename' => $filename]);
    }

    private function getDatabaseUrl(): string
    {
        $param = $this->configParameterRepository->findByKey('DATABASE_URL');
        if ($param !== null) {
            return $param->getParamValue();
        }
        return $_ENV['DATABASE_URL'] ?? '';
    }

    private function parseDatabaseUrl(string $url): array
    {
        $parts = parse_url($url);
        if ($parts === false) {
            throw new \RuntimeException('Invalid DATABASE_URL');
        }

        return [
            'host' => $parts['host'] ?? 'localhost',
            'port' => $parts['port'] ?? 3306,
            'user' => $parts['user'] ?? 'root',
            'password' => $parts['pass'] ?? '',
            'database' => ltrim($parts['path'] ?? '', '/'),
        ];
    }
}
