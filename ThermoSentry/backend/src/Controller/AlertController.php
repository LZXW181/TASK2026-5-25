<?php

namespace App\Controller;

use App\Repository\AlertRepository;
use App\Service\AlertWorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/alerts')]
class AlertController extends AbstractController
{
    public function __construct(
        private AlertRepository $alertRepository,
        private AlertWorkflowService $alertWorkflowService,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_alerts_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $status = $request->query->get('status');
        $severity = $request->query->get('severity');
        $zoneId = $request->query->getInt('zone_id');
        $rackId = $request->query->getInt('rack_id');
        $limit = $request->query->getInt('limit', 50);

        if ($limit < 1 || $limit > 500) {
            return $this->json(['error' => 'Limit must be between 1 and 500'], Response::HTTP_BAD_REQUEST);
        }

        if ($status !== null && $severity !== null) {
            $alerts = $this->alertRepository->findByStatusAndSeverity($status, $severity);
        } elseif ($status !== null) {
            $alerts = $this->alertRepository->findByStatus($status);
        } elseif ($severity !== null) {
            $alerts = $this->alertRepository->findBySeverity($severity);
        } elseif ($zoneId > 0) {
            $alerts = $this->alertRepository->findAlertsByZone($zoneId);
        } elseif ($rackId > 0) {
            $alerts = $this->alertRepository->findAlertsByRack($rackId);
        } else {
            $alerts = $this->alertRepository->findRecentAlerts($limit);
        }

        $result = [];
        foreach ($alerts as $alert) {
            $result[] = [
                'id' => $alert->getId(),
                'severity' => $alert->getSeverity(),
                'type' => $alert->getType(),
                'message' => $alert->getMessage(),
                'status' => $alert->getStatus(),
                'rack_id' => $alert->getRack()?->getId(),
                'zone_id' => $alert->getZone()?->getId(),
                'acknowledged_by' => $alert->getAcknowledgedBy(),
                'acknowledged_at' => $alert->getAcknowledgedAt()?->format('c'),
                'resolved_at' => $alert->getResolvedAt()?->format('c'),
                'created_at' => $alert->getCreatedAt()->format('c'),
            ];
        }

        return $this->json([
            'alerts' => $result,
            'count' => count($result),
        ], Response::HTTP_OK);
    }

    #[Route('/{id}/acknowledge', name: 'api_alerts_acknowledge', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function acknowledge(int $id, Request $request): JsonResponse
    {
        $alert = $this->alertRepository->find($id);

        if ($alert === null) {
            return $this->json(['error' => 'Alert not found'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        if ($user === null) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $alert = $this->alertWorkflowService->acknowledge($alert, $user->getUsername());

            return $this->json([
                'id' => $alert->getId(),
                'status' => $alert->getStatus(),
                'acknowledged_by' => $alert->getAcknowledgedBy(),
                'acknowledged_at' => $alert->getAcknowledgedAt()->format('c'),
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/escalate', name: 'api_alerts_escalate', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function escalate(int $id): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $alert = $this->alertRepository->find($id);

        if ($alert === null) {
            return $this->json(['error' => 'Alert not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $alert = $this->alertWorkflowService->escalate($alert);

            return $this->json([
                'id' => $alert->getId(),
                'status' => $alert->getStatus(),
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/resolve', name: 'api_alerts_resolve', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function resolve(int $id): JsonResponse
    {
        $alert = $this->alertRepository->find($id);

        if ($alert === null) {
            return $this->json(['error' => 'Alert not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $alert = $this->alertWorkflowService->resolve($alert);

            return $this->json([
                'id' => $alert->getId(),
                'status' => $alert->getStatus(),
                'resolved_at' => $alert->getResolvedAt()->format('c'),
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
