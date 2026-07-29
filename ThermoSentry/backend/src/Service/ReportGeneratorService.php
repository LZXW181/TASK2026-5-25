<?php

namespace App\Service;

use App\Repository\ReadingRepository;
use App\Repository\ZoneAggregationRepository;
use App\Repository\ZoneRepository;
use Psr\Log\LoggerInterface;
use Twig\Environment;

class ReportGeneratorService
{
    private const MAX_DAYS = 90;

    public function __construct(
        private ZoneRepository $zoneRepository,
        private ReadingRepository $readingRepository,
        private ZoneAggregationRepository $zoneAggregationRepository,
        private Environment $twig,
        private LoggerInterface $logger,
        private string $reportStoragePath,
    ) {
    }

    public function generateComplianceReport(\DateTimeInterface $startDate, \DateTimeInterface $endDate): string
    {
        $start = new \DateTime($startDate->format('Y-m-d'));
        $end = new \DateTime($endDate->format('Y-m-d'));
        $interval = $start->diff($end);

        if ($interval->days > self::MAX_DAYS) {
            throw new \RuntimeException(sprintf('Date range cannot exceed %d days', self::MAX_DAYS));
        }

        if ($end < $start) {
            throw new \RuntimeException('End date must be after start date');
        }

        $zones = $this->zoneRepository->findAll();
        $zoneData = [];

        foreach ($zones as $zone) {
            $readings = $this->readingRepository->findReadingsByZone($zone->getId(), $start, $end);

            $dailyStats = $this->aggregateDailyStats($readings, $start, $end);
            $hotspotCount = $this->countHotspotIncidents($readings);
            $ceiTrend = $this->getCeiTrend($zone->getId(), $start, $end);

            $zoneData[] = [
                'zone' => $zone,
                'dailyStats' => $dailyStats,
                'hotspotCount' => $hotspotCount,
                'ceiTrend' => $ceiTrend,
            ];
        }

        $html = $this->twig->render('report/compliance.html.twig', [
            'startDate' => $start,
            'endDate' => $end,
            'generatedAt' => new \DateTime(),
            'zones' => $zoneData,
        ]);

        $filename = sprintf('compliance_report_%s_%s.html', $start->format('Ymd'), $end->format('Ymd'));
        $filepath = $this->reportStoragePath . '/' . $filename;

        if (!is_dir($this->reportStoragePath)) {
            mkdir($this->reportStoragePath, 0755, true);
        }

        file_put_contents($filepath, $html);

        $this->logger->info('Compliance report generated', [
            'filename' => $filename,
            'zones' => count($zoneData),
        ]);

        return $filepath;
    }

    public function getReportPath(string $filename): ?string
    {
        $filepath = $this->reportStoragePath . '/' . basename($filename);
        return file_exists($filepath) ? $filepath : null;
    }

    public function listReports(): array
    {
        if (!is_dir($this->reportStoragePath)) {
            return [];
        }

        $files = glob($this->reportStoragePath . '/compliance_report_*.html');
        $reports = [];

        foreach ($files as $file) {
            $reports[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'createdAt' => new \DateTime('@' . filemtime($file)),
            ];
        }

        usort($reports, fn($a, $b) => $b['createdAt'] <=> $a['createdAt']);

        return $reports;
    }

    private function aggregateDailyStats(array $readings, \DateTime $start, \DateTime $end): array
    {
        $dailyData = [];
        $current = clone $start;

        while ($current <= $end) {
            $dateStr = $current->format('Y-m-d');
            $dailyData[$dateStr] = ['min' => null, 'max' => null, 'avg' => null, 'count' => 0, 'sum' => 0];
            $current->modify('+1 day');
        }

        foreach ($readings as $reading) {
            $dateStr = $reading->getRecordedAt()->format('Y-m-d');
            if (!isset($dailyData[$dateStr])) {
                continue;
            }

            $temp = (float) $reading->getTemperature();
            $dailyData[$dateStr]['count']++;
            $dailyData[$dateStr]['sum'] += $temp;

            if ($dailyData[$dateStr]['min'] === null || $temp < $dailyData[$dateStr]['min']) {
                $dailyData[$dateStr]['min'] = $temp;
            }
            if ($dailyData[$dateStr]['max'] === null || $temp > $dailyData[$dateStr]['max']) {
                $dailyData[$dateStr]['max'] = $temp;
            }
        }

        foreach ($dailyData as $date => &$data) {
            if ($data['count'] > 0) {
                $data['avg'] = $data['sum'] / $data['count'];
            }
            unset($data['sum']);
        }

        return $dailyData;
    }

    private function countHotspotIncidents(array $readings): int
    {
        $count = 0;
        foreach ($readings as $reading) {
            if ((float) $reading->getTemperature() > 100.4) {
                $count++;
            }
        }
        return $count;
    }

    private function getCeiTrend(int $zoneId, \DateTime $start, \DateTime $end): array
    {
        $aggregations = $this->zoneAggregationRepository->findAggregationsInRange($start, $end);

        $zoneAggregations = array_filter(
            $aggregations,
            fn($a) => $a->getZone()?->getId() === $zoneId
        );

        $trend = [];
        foreach ($zoneAggregations as $agg) {
            $trend[] = [
                'date' => $agg->getUpdatedAt(),
                'cei' => $agg->getCoolingEfficiencyIndex() !== null ? (float) $agg->getCoolingEfficiencyIndex() : null,
            ];
        }

        usort($trend, fn($a, $b) => $a['date'] <=> $b['date']);

        return $trend;
    }
}
