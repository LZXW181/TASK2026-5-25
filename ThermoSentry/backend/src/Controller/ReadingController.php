<?php

namespace App\Controller;

use App\Repository\ReadingRepository;
use App\Repository\SensorRepository;
use App\Service\CsvImportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/readings')]
class ReadingController extends AbstractController
{
    public function __construct(
        private CsvImportService $csvImportService,
        private ReadingRepository $readingRepository,
        private SensorRepository $sensorRepository,
    ) {
    }

    #[Route('/import', name: 'api_readings_import', methods: ['POST'])]
    public function import(Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_FACILITY_ENGINEER')) {
            return $this->json(['error' => 'Admin or facility engineer access required'], Response::HTTP_FORBIDDEN);
        }

        $content = $request->getContent();

        if ($content === '' || $content === false) {
            return $this->json(['error' => 'Request body is empty'], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        $username = $user?->getUsername() ?? 'unknown';

        try {
            $result = $this->csvImportService->import($content, $username, $request->getClientIp());

            return $this->json([
                'message' => 'Import completed successfully',
                'batch_id' => $result['batchId'],
                'record_count' => $result['recordCount'],
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Import failed: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/trend', name: 'api_readings_trend', methods: ['GET'])]
    public function trend(Request $request): JsonResponse
    {
        $sensorId = $request->query->getInt('sensor_id');
        $startDate = $request->query->get('start_date');
        $endDate = $request->query->get('end_date');

        if ($sensorId <= 0) {
            return $this->json(['error' => 'sensor_id is required'], Response::HTTP_BAD_REQUEST);
        }

        $sensor = $this->sensorRepository->find($sensorId);
        if ($sensor === null) {
            return $this->json(['error' => 'Sensor not found'], Response::HTTP_NOT_FOUND);
        }

        if ($startDate === null || $endDate === null) {
            return $this->json(['error' => 'start_date and end_date are required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $start = new \DateTime($startDate);
            $end = new \DateTime($endDate);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Invalid date format'], Response::HTTP_BAD_REQUEST);
        }

        $interval = $start->diff($end);
        if ($interval->days > 90) {
            return $this->json(['error' => 'Date range cannot exceed 90 days'], Response::HTTP_BAD_REQUEST);
        }

        $readings = $this->readingRepository->findBySensorAndDateRange($sensorId, $start, $end);

        $stats = $this->readingRepository->getTemperatureStats($sensorId, $start, $end);

        $trend = [];
        foreach ($readings as $reading) {
            $trend[] = [
                'temperature' => $reading->getTemperature(),
                'humidity' => $reading->getHumidity(),
                'recorded_at' => $reading->getRecordedAt()->format('c'),
            ];
        }

        return $this->json([
            'sensor_id' => $sensorId,
            'start_date' => $start->format('c'),
            'end_date' => $end->format('c'),
            'statistics' => $stats,
            'trend' => $trend,
            'count' => count($trend),
        ], Response::HTTP_OK);
    }
}
