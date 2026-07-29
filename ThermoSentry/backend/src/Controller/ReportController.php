<?php

namespace App\Controller;

use App\Service\ReportGeneratorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reports')]
class ReportController extends AbstractController
{
    public function __construct(
        private ReportGeneratorService $reportGeneratorService,
    ) {
    }

    #[Route('/thermal', name: 'api_reports_thermal', methods: ['GET'])]
    public function thermal(Request $request): JsonResponse
    {
        $startDate = $request->query->get('start_date');
        $endDate = $request->query->get('end_date');

        if ($startDate === null || $endDate === null) {
            return $this->json(['error' => 'start_date and end_date are required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $start = new \DateTime($startDate);
            $end = new \DateTime($endDate);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Invalid date format'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $filepath = $this->reportGeneratorService->generateComplianceReport($start, $end);

            return $this->json([
                'message' => 'Report generated successfully',
                'filename' => basename($filepath),
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Report generation failed: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/export/{id}', name: 'api_reports_export', methods: ['GET'])]
    public function export(string $id): Response
    {
        $filepath = $this->reportGeneratorService->getReportPath($id);

        if ($filepath === null) {
            return new JsonResponse(['error' => 'Report not found'], Response::HTTP_NOT_FOUND);
        }

        if (!file_exists($filepath)) {
            return new JsonResponse(['error' => 'Report file not found'], Response::HTTP_NOT_FOUND);
        }

        $response = new StreamedResponse(function () use ($filepath) {
            readfile($filepath);
        });

        $response->headers->set('Content-Type', 'text/html');
        $response->headers->set('Content-Disposition', sprintf(
            'attachment; filename="%s"',
            basename($filepath),
        ));
        $response->headers->set('Content-Length', (string) filesize($filepath));

        return $response;
    }
}
