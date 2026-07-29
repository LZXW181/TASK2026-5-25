<?php

namespace App\Controller;

use App\Service\BackupService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/backup')]
class BackupController extends AbstractController
{
    public function __construct(
        private BackupService $backupService,
    ) {
    }

    #[Route('/trigger', name: 'api_backup_trigger', methods: ['POST'])]
    public function trigger(): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        try {
            $filepath = $this->backupService->performBackup();

            return $this->json([
                'message' => 'Backup created successfully',
                'filename' => basename($filepath),
                'size' => filesize($filepath),
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => 'Backup failed: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/restore', name: 'api_backup_restore', methods: ['POST'])]
    public function restore(Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data) || !isset($data['filename']) || trim($data['filename']) === '') {
            return $this->json(['error' => 'filename is required'], Response::HTTP_BAD_REQUEST);
        }

        $filename = trim($data['filename']);

        if (!str_starts_with($filename, 'thermosentry_backup_') || !str_ends_with($filename, '.sql')) {
            return $this->json(['error' => 'Invalid backup filename'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->backupService->restoreBackup($filename);

            return $this->json([
                'message' => 'Backup restored successfully',
                'filename' => $filename,
            ], Response::HTTP_OK);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => 'Restore failed: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
