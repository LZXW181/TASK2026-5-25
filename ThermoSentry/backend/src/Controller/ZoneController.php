<?php

namespace App\Controller;

use App\Repository\ZoneRepository;
use App\Repository\ZoneAggregationRepository;
use App\Service\CoolingEfficiencyService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/zones')]
class ZoneController extends AbstractController
{
    public function __construct(
        private ZoneRepository $zoneRepository,
        private ZoneAggregationRepository $zoneAggregationRepository,
        private CoolingEfficiencyService $coolingEfficiencyService,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_zones_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $facilityId = $request->query->get('facility_id');

        if ($facilityId !== null) {
            $zones = $this->zoneRepository->findByFacilityId($facilityId);
        } else {
            $zones = $this->zoneRepository->findAll();
        }

        $result = [];
        foreach ($zones as $zone) {
            $aggregation = $this->zoneAggregationRepository->findByZone($zone->getId());
            $rackCount = $this->zoneRepository->countRacksInZone($zone->getId());

            $result[] = [
                'id' => $zone->getId(),
                'name' => $zone->getName(),
                'facility_id' => $zone->getFacilityId(),
                'position_x' => $zone->getPositionX(),
                'position_y' => $zone->getPositionY(),
                'width' => $zone->getWidth(),
                'height' => $zone->getHeight(),
                'rack_count' => $rackCount,
                'avg_temp' => $aggregation?->getAvgTemp(),
                'cooling_efficiency_index' => $aggregation?->getCoolingEfficiencyIndex(),
            ];
        }

        return $this->json($result, Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_zones_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(int $id): JsonResponse
    {
        $zone = $this->zoneRepository->findZoneFull($id);

        if ($zone === null) {
            return $this->json(['error' => 'Zone not found'], Response::HTTP_NOT_FOUND);
        }

        $aggregation = $this->zoneAggregationRepository->findByZone($id);

        $racks = [];
        foreach ($zone->getRacks() as $rack) {
            $sensorCount = $rack->getSensors()->count();
            $racks[] = [
                'id' => $rack->getId(),
                'name' => $rack->getName(),
                'position_in_zone' => $rack->getPositionInZone(),
                'row' => $rack->getRow(),
                'col' => $rack->getCol(),
                'sensor_count' => $sensorCount,
            ];
        }

        return $this->json([
            'id' => $zone->getId(),
            'name' => $zone->getName(),
            'facility_id' => $zone->getFacilityId(),
            'position_x' => $zone->getPositionX(),
            'position_y' => $zone->getPositionY(),
            'width' => $zone->getWidth(),
            'height' => $zone->getHeight(),
            'racks' => $racks,
            'aggregation' => $aggregation !== null ? [
                'avg_temp' => $aggregation->getAvgTemp(),
                'cold_aisle_avg' => $aggregation->getColdAisleAvg(),
                'hot_aisle_avg' => $aggregation->getHotAisleAvg(),
                'cooling_efficiency_index' => $aggregation->getCoolingEfficiencyIndex(),
                'updated_at' => $aggregation->getUpdatedAt()?->format('c'),
            ] : null,
        ], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_zones_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $zone = $this->zoneRepository->find($id);

        if ($zone === null) {
            return $this->json(['error' => 'Zone not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['name'])) {
            $zone->setName((string) $data['name']);
        }
        if (isset($data['facility_id'])) {
            $zone->setFacilityId((string) $data['facility_id']);
        }
        if (isset($data['position_x'])) {
            $zone->setPositionX((float) $data['position_x']);
        }
        if (isset($data['position_y'])) {
            $zone->setPositionY((float) $data['position_y']);
        }
        if (isset($data['width'])) {
            $zone->setWidth((float) $data['width']);
        }
        if (isset($data['height'])) {
            $zone->setHeight((float) $data['height']);
        }

        $this->entityManager->flush();

        return $this->json([
            'id' => $zone->getId(),
            'name' => $zone->getName(),
            'facility_id' => $zone->getFacilityId(),
            'position_x' => $zone->getPositionX(),
            'position_y' => $zone->getPositionY(),
            'width' => $zone->getWidth(),
            'height' => $zone->getHeight(),
        ], Response::HTTP_OK);
    }

    #[Route('/{id}/heatmap', name: 'api_zones_heatmap', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function heatmap(int $id): JsonResponse
    {
        $zone = $this->zoneRepository->findZoneWithRacks($id);

        if ($zone === null) {
            return $this->json(['error' => 'Zone not found'], Response::HTTP_NOT_FOUND);
        }

        $heatmapData = [];
        foreach ($zone->getRacks() as $rack) {
            $sensors = $rack->getSensors();
            foreach ($sensors as $sensor) {
                $latestReading = null;
                if ($sensor->getReadings()->count() > 0) {
                    $readings = $sensor->getReadings()->toArray();
                    usort($readings, fn($a, $b) => $b->getRecordedAt() <=> $a->getRecordedAt());
                    $latestReading = $readings[0];
                }

                $heatmapData[] = [
                    'sensor_id' => $sensor->getId(),
                    'rack_id' => $rack->getId(),
                    'rack_name' => $rack->getName(),
                    'position' => $sensor->getPosition(),
                    'row' => $rack->getRow(),
                    'col' => $rack->getCol(),
                    'temperature' => $latestReading?->getTemperature(),
                    'recorded_at' => $latestReading?->getRecordedAt()?->format('c'),
                ];
            }
        }

        return $this->json([
            'zone_id' => $zone->getId(),
            'zone_name' => $zone->getName(),
            'data' => $heatmapData,
        ], Response::HTTP_OK);
    }
}
