<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

class ObservabilityService
{
    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
    ) {
    }

    public function getApiLatencyPercentiles(): array
    {
        try {
            $result = $this->connection->createQueryBuilder()
                ->select(
                    'PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY duration_ms) AS p50',
                    'PERCENTILE_CONT(0.95) WITHIN GROUP (ORDER BY duration_ms) AS p95',
                    'PERCENTILE_CONT(0.99) WITHIN GROUP (ORDER BY duration_ms) AS p99',
                )
                ->from('api_metrics')
                ->where('recorded_at >= :cutoff')
                ->setParameter('cutoff', (new \DateTime('-5 minutes'))->format('Y-m-d H:i:s'))
                ->executeQuery()
                ->fetchAssociative();

            return [
                'p50' => $result !== false ? (float) ($result['p50'] ?? 0) : 0,
                'p95' => $result !== false ? (float) ($result['p95'] ?? 0) : 0,
                'p99' => $result !== false ? (float) ($result['p99'] ?? 0) : 0,
            ];
        } catch (\Exception $e) {
            $this->logger->warning('Failed to fetch API latency metrics', ['error' => $e->getMessage()]);
            return ['p50' => 0, 'p95' => 0, 'p99' => 0];
        }
    }

    public function getJobQueueDepth(): array
    {
        try {
            $csvQueue = $this->connection->createQueryBuilder()
                ->select('COUNT(*)')
                ->from('messenger_messages')
                ->where('queue_name = :queue')
                ->andWhere('created_at <= :cutoff')
                ->setParameter('queue', 'csv_import')
                ->setParameter('cutoff', (new \DateTime())->format('Y-m-d H:i:s'))
                ->executeQuery()
                ->fetchOne();

            $predictiveQueue = $this->connection->createQueryBuilder()
                ->select('COUNT(*)')
                ->from('messenger_messages')
                ->where('queue_name = :queue')
                ->andWhere('created_at <= :cutoff')
                ->setParameter('queue', 'predictive_calculation')
                ->setParameter('cutoff', (new \DateTime())->format('Y-m-d H:i:s'))
                ->executeQuery()
                ->fetchOne();

            return [
                'csv_import' => (int) $csvQueue,
                'predictive_calculation' => (int) $predictiveQueue,
            ];
        } catch (\Exception $e) {
            $this->logger->warning('Failed to fetch job queue metrics', ['error' => $e->getMessage()]);
            return ['csv_import' => 0, 'predictive_calculation' => 0];
        }
    }

    public function getDatabaseConnectionPoolStatus(): array
    {
        try {
            $result = $this->connection->createQueryBuilder()
                ->select(
                    'max_connections',
                    'active_connections',
                    'idle_connections',
                    'waiting_connections',
                )
                ->from('pg_stat_activity')
                ->executeQuery()
                ->fetchAssociative();

            if ($result === false) {
                return $this->getConnectionPoolFallback();
            }

            return [
                'max_connections' => (int) ($result['max_connections'] ?? 0),
                'active_connections' => (int) ($result['active_connections'] ?? 0),
                'idle_connections' => (int) ($result['idle_connections'] ?? 0),
                'waiting_connections' => (int) ($result['waiting_connections'] ?? 0),
            ];
        } catch (\Exception $e) {
            $this->logger->warning('Failed to fetch database pool metrics', ['error' => $e->getMessage()]);
            return $this->getConnectionPoolFallback();
        }
    }

    public function getSystemHealth(): array
    {
        return [
            'api_latency' => $this->getApiLatencyPercentiles(),
            'job_queues' => $this->getJobQueueDepth(),
            'database_pool' => $this->getDatabaseConnectionPoolStatus(),
            'timestamp' => (new \DateTime())->format('c'),
        ];
    }

    private function getConnectionPoolFallback(): array
    {
        try {
            $serverStatus = $this->connection->executeQuery('SHOW max_connections')->fetchOne();
            $active = $this->connection->executeQuery(
                'SELECT COUNT(*) FROM information_schema.processlist'
            )->fetchOne();

            return [
                'max_connections' => (int) $serverStatus,
                'active_connections' => (int) $active,
                'idle_connections' => 0,
                'waiting_connections' => 0,
            ];
        } catch (\Exception $e) {
            return [
                'max_connections' => 0,
                'active_connections' => 0,
                'idle_connections' => 0,
                'waiting_connections' => 0,
            ];
        }
    }
}
