<?php

namespace App\Controller;

use App\Repository\SensorRepository;
use App\Repository\ReadingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/sensors')]
class SensorController extends AbstractController
{
    public function __construct(
        private SensorRepository $sensorRepository,
        private ReadingRepository $readingRepository,
    ) {
    }

    #[Route('/{id}/readings', name: 'api_sensor_readings', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function readings(int $id, Request $request): JsonResponse
    {
        $sensor = $this->sensorRepository->find($id);

        if ($sensor === null) {
            return $this->json(['error' => 'Sensor not found'], Response::HTTP_NOT_FOUND);
        }

        $limit = $request->query->getInt('limit', 100);
        $startDate = $request->query->get('start_date');
        $endDate = $request->query->get('end_date');

        if ($limit < 1 || $limit > 1000) {
            return $this->json(['error' => 'Limit must be between 1 and 1000'], Response::HTTP_BAD_REQUEST);
        }

        if ($startDate !== null && $endDate !== null) {
            try {
                $start = new \DateTime($startDate);
                $end = new \DateTime($endDate);
                $readings = $this->readingRepository->findBySensorAndDateRange($id, $start, $end);
            } catch (\Exception $e) {
                return $this->json(['error' => 'Invalid date format'], Response::HTTP_BAD_REQUEST);
            }
        } else {
            $readings = $this->readingRepository->findBySensor($id, $limit);
        }

        $result = [];
        foreach ($readings as $reading) {
            $result[] = [
                'id' => $reading->getId(),
                'temperature' => $reading->getTemperature(),
                'humidity' => $reading->getHumidity(),
                'airflow_velocity' => $reading->getAirflowVelocity(),
                'recorded_at' => $reading->getRecordedAt()->format('c'),
            ];
        }

        return $this->json([
            'sensor_id' => $id,
            'position' => $sensor->getPosition(),
            'rack_id' => $sensor->getRack()?->getId(),
            'readings' => $result,
            'count' => count($result),
        ], Response::HTTP_OK);
    }
}
