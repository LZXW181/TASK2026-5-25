<?php

namespace App\Service;

use App\Entity\ImportBatch;
use App\Entity\Reading;
use App\Entity\Sensor;
use App\Message\PredictiveCalculationMessage;
use App\Repository\ImportBatchRepository;
use App\Repository\SensorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class CsvImportService
{
    private const MAX_ROWS = 10000;

    public function __construct(
        private ImportBatchRepository $importBatchRepository,
        private SensorRepository $sensorRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    public function import(string $csvContent, string $importedBy, ?string $ip = null): array
    {
        $fileHash = hash('sha256', $csvContent);

        if ($this->importBatchRepository->isDuplicateImport($fileHash)) {
            $this->logger->info('Duplicate CSV import rejected', ['fileHash' => $fileHash]);
            throw new \RuntimeException('This file has already been imported');
        }

        $rows = $this->parseCsv($csvContent);

        if (count($rows) > self::MAX_ROWS) {
            throw new \RuntimeException(sprintf('CSV exceeds maximum row limit of %d', self::MAX_ROWS));
        }

        $errors = [];
        $readings = [];
        $affectedRackIds = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 1;
            $rowErrors = $this->validateRow($row, $rowNumber);

            if (!empty($rowErrors)) {
                $errors = array_merge($errors, $rowErrors);
                continue;
            }

            $sensor = $this->sensorRepository->findBy(
                ['id' => $row['sensor_id']]
            );

            if (empty($sensor)) {
                $errors[] = "Row {$rowNumber}: Sensor ID {$row['sensor_id']} not found";
                continue;
            }

            $sensor = $sensor[0];
            $reading = new Reading();
            $reading->setSensor($sensor);
            $reading->setTemperature((string) $row['temperature']);
            $reading->setHumidity(isset($row['humidity']) ? (string) $row['humidity'] : null);
            $reading->setAirflowVelocity(isset($row['airflow']) ? (string) $row['airflow'] : null);
            $reading->setRecordedAt(new \DateTime($row['recorded_at'] ?? 'now'));

            $readings[] = $reading;
            $rackId = $sensor->getRack()?->getId();
            if ($rackId !== null) {
                $affectedRackIds[$rackId] = true;
            }
        }

        if (!empty($errors)) {
            throw new \RuntimeException("CSV validation errors:\n" . implode("\n", $errors));
        }

        $this->entityManager->beginTransaction();

        try {
            $batchSize = 50;
            foreach (array_chunk($readings, $batchSize) as $batch) {
                foreach ($batch as $reading) {
                    $this->entityManager->persist($reading);
                }
                $this->entityManager->flush();
                $this->entityManager->clear();
            }

            $importBatch = new ImportBatch();
            $importBatch->setFileHash($fileHash);
            $importBatch->setRecordCount(count($readings));
            $importBatch->setImportedBy($importedBy);
            $importBatch->setImportedAt(new \DateTime());
            $this->entityManager->persist($importBatch);
            $this->entityManager->flush();

            $this->entityManager->commit();
        } catch (\Exception $e) {
            $this->entityManager->rollback();
            $this->logger->error('CSV import failed', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Import failed: ' . $e->getMessage());
        }

        foreach (array_keys($affectedRackIds) as $rackId) {
            $this->messageBus->dispatch(new PredictiveCalculationMessage($rackId));
        }

        $this->auditService->log(
            null,
            'CSV_IMPORT',
            'ImportBatch',
            $importBatch->getId(),
            ['recordCount' => count($readings), 'fileHash' => $fileHash],
            $ip,
        );

        $this->logger->info('CSV import completed', [
            'batchId' => $importBatch->getId(),
            'recordCount' => count($readings),
        ]);

        return [
            'batchId' => $importBatch->getId(),
            'recordCount' => count($readings),
        ];
    }

    private function parseCsv(string $csvContent): array
    {
        $lines = array_filter(explode("\n", $csvContent), fn($line) => trim($line) !== '');

        if (empty($lines)) {
            return [];
        }

        $header = str_getcsv(array_shift($lines));
        $header = array_map('strtolower', array_map('trim', $header));

        $rows = [];
        foreach ($lines as $line) {
            $values = str_getcsv($line);
            if (count($values) === count($header)) {
                $rows[] = array_combine($header, $values);
            }
        }

        return $rows;
    }

    private function validateRow(array $row, int $rowNumber): array
    {
        $errors = [];

        if (!isset($row['sensor_id']) || !is_numeric($row['sensor_id'])) {
            $errors[] = "Row {$rowNumber}: sensor_id is required and must be numeric";
        }

        if (!isset($row['temperature']) || !is_numeric($row['temperature'])) {
            $errors[] = "Row {$rowNumber}: temperature is required and must be numeric";
        } else {
            $temp = (float) $row['temperature'];
            if ($temp < 32 || $temp > 158) {
                $errors[] = "Row {$rowNumber}: temperature must be between 32F and 158F";
            }
        }

        if (isset($row['humidity']) && $row['humidity'] !== '') {
            $humidity = (float) $row['humidity'];
            if ($humidity < 0 || $humidity > 100) {
                $errors[] = "Row {$rowNumber}: humidity must be between 0 and 100";
            }
        }

        if (isset($row['airflow']) && $row['airflow'] !== '') {
            $airflow = (float) $row['airflow'];
            if ($airflow < 0 || $airflow > 49.2) {
                $errors[] = "Row {$rowNumber}: airflow must be between 0 and 49.2";
            }
        }

        return $errors;
    }
}
