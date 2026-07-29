<?php

namespace App\Controller;

use App\Service\CoolingEfficiencyService;
use App\Service\ObservabilityService;
use App\Service\PredictiveEngineService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    public function __construct(
        private CoolingEfficiencyService $coolingEfficiencyService,
        private ObservabilityService $observabilityService,
        private PredictiveEngineService $predictiveEngineService,
    ) {
    }

    #[Route('/api/pue/calculate', name: 'api_pue_calculate', methods: ['POST'])]
    public function calculatePue(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        $totalFacilityPower = $data['total_facility_power'] ?? null;
        $itEquipmentPower = $data['it_equipment_power'] ?? null;

        if ($totalFacilityPower === null || $itEquipmentPower === null) {
            return $this->json([
                'error' => 'total_facility_power and it_equipment_power are required',
            ], Response::HTTP_BAD_REQUEST);
        }

        $totalFacilityPower = (float) $totalFacilityPower;
        $itEquipmentPower = (float) $itEquipmentPower;

        if ($itEquipmentPower <= 0) {
            return $this->json(['error' => 'IT equipment power must be greater than zero'], Response::HTTP_BAD_REQUEST);
        }

        if ($totalFacilityPower < $itEquipmentPower) {
            return $this->json(['error' => 'Total facility power must be >= IT equipment power'], Response::HTTP_BAD_REQUEST);
        }

        $pue = $totalFacilityPower / $itEquipmentPower;

        $rating = match (true) {
            $pue < 1.2 => 'exceptional',
            $pue < 1.4 => 'excellent',
            $pue < 1.6 => 'good',
            $pue < 2.0 => 'average',
            default => 'poor',
        };

        return $this->json([
            'pue' => round($pue, 2),
            'rating' => $rating,
            'total_facility_power_kw' => $totalFacilityPower,
            'it_equipment_power_kw' => $itEquipmentPower,
            'cooling_overhead_kw' => round($totalFacilityPower - $itEquipmentPower, 2),
        ], Response::HTTP_OK);
    }

    #[Route('/api/observability', name: 'api_observability', methods: ['GET'])]
    public function observability(): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        try {
            $metrics = $this->observabilityService->getSystemHealth();

            return $this->json($metrics, Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Failed to retrieve observability metrics'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
