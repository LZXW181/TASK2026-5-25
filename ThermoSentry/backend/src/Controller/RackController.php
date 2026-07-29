<?php

namespace App\Controller;

use App\Repository\RackRepository;
use App\Repository\SensorRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/racks')]
class RackController extends AbstractController
{
    public function __construct(
        private RackRepository $rackRepository,
        private SensorRepository $sensorRepository,
    ) {
    }

    #[Route('', name: 'api_racks_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $zoneId = $request->query->get('zone_id');

        if ($zoneId === null) {
            return $this->json(['error' => 'zone_id query parameter is required'], Response::HTTP_BAD_REQUEST);
        }

        $zoneId = (int) $zoneId;
        if ($zoneId <= 0) {
            return $this->json(['error' => 'Invalid zone_id'], Response::HTTP_BAD_REQUEST);
        }

        $racks = $this->rackRepository->findByZone($zoneId);

        $result = [];
        foreach ($racks as $rack) {
            $sensorCount = $this->rackRepository->countSensorsInRack($rack->getId());
            $result[] = [
                'id' => $rack->getId(),
                'name' => $rack->getName(),
                'zone_id' => $rack->getZone()->getId(),
                'position_in_zone' => $rack->getPositionInZone(),
                'row' => $rack->getRow(),
                'col' => $rack->getCol(),
                'sensor_count' => $sensorCount,
            ];
        }

        return $this->json($result, Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_racks_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(int $id): JsonResponse
    {
        $rack = $this->rackRepository->findRackFull($id);

        if ($rack === null) {
            return $this->json(['error' => 'Rack not found'], Response::HTTP_NOT_FOUND);
        }

        $sensors = [];
        foreach ($rack->getSensors() as $sensor) {
            $latestReading = null;
            $readings = $sensor->getReadings()->toArray();
            if (!empty($readings)) {
                usort($readings, fn($a, $b) => $b->getRecordedAt() <=> $a->getRecordedAt());
                $latestReading = $readings[0];
            }

            $sensors[] = [
                'id' => $sensor->getId(),
                'position' => $sensor->getPosition(),
                'latest_reading' => $latestReading !== null ? [
                    'temperature' => $latestReading->getTemperature(),
                    'humidity' => $latestReading->getHumidity(),
                    'airflow_velocity' => $latestReading->getAirflowVelocity(),
                    'recorded_at' => $latestReading->getRecordedAt()->format('c'),
                ] : null,
            ];
        }

        $alerts = [];
        foreach ($rack->getAlerts() as $alert) {
            $alerts[] = [
                'id' => $alert->getId(),
                'severity' => $alert->getSeverity(),
                'type' => $alert->getType(),
                'message' => $alert->getMessage(),
                'status' => $alert->getStatus(),
                'created_at' => $alert->getCreatedAt()->format('c'),
            ];
        }

        return $this->json([
            'id' => $rack->getId(),
            'name' => $rack->getName(),
            'zone_id' => $rack->getZone()->getId(),
            'zone_name' => $rack->getZone()->getName(),
            'position_in_zone' => $rack->getPositionInZone(),
            'row' => $rack->getRow(),
            'col' => $rack->getCol(),
            'sensors' => $sensors,
            'alerts' => $alerts,
        ], Response::HTTP_OK);
    }

    #[Route('/{id}/elevation', name: 'api_racks_elevation', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function elevation(int $id): JsonResponse
    {
        $rack = $this->rackRepository->findRackWithSensors($id);

        if ($rack === null) {
            return $this->json(['error' => 'Rack not found'], Response::HTTP_NOT_FOUND);
        }

        $sensorIds = [];
        foreach ($rack->getSensors() as $sensor) {
            $sensorIds[] = $sensor->getId();
        }

        $latestReadings = [];
        if (!empty($sensorIds)) {
            $readings = $this->sensorRepository->getEntityManager()
                ->getRepository(\App\Entity\Reading::class)
                ->findLatestReadingsBySensors($sensorIds);

            foreach ($readings as $reading) {
                $sensorId = $reading->getSensor()->getId();
                if (!isset($latestReadings[$sensorId])) {
                    $latestReadings[$sensorId] = $reading;
                }
            }
        }

        $elevation = [];
        foreach ($rack->getSensors() as $sensor) {
            $reading = $latestReadings[$sensor->getId()] ?? null;
            $elevation[] = [
                'sensor_id' => $sensor->getId(),
                'position' => $sensor->getPosition(),
                'temperature' => $reading?->getTemperature(),
                'humidity' => $reading?->getHumidity(),
                'airflow_velocity' => $reading?->getAirflowVelocity(),
                'recorded_at' => $reading?->getRecordedAt()?->format('c'),
            ];
        }

        usort($elevation, fn($a, $b) => strcmp($a['position'], $b['position']));

        return $this->json([
            'rack_id' => $rack->getId(),
            'rack_name' => $rack->getName(),
            'sensors' => $elevation,
        ], Response::HTTP_OK);
    }
}
