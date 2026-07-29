<?php

namespace App\Controller;

use App\Repository\ConfigParameterRepository;
use App\Service\WebhookService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/config')]
class ConfigController extends AbstractController
{
    public function __construct(
        private ConfigParameterRepository $configParameterRepository,
        private EntityManagerInterface $entityManager,
        private WebhookService $webhookService,
    ) {
    }

    #[Route('', name: 'api_config_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $parameters = $this->configParameterRepository->findAllParameters();

        $result = [];
        foreach ($parameters as $param) {
            $result[] = [
                'id' => $param->getId(),
                'key' => $param->getParamKey(),
                'value' => $param->getParamValue(),
                'type' => $param->getParamType(),
                'description' => $param->getDescription(),
                'updated_by' => $param->getUpdatedBy(),
                'updated_at' => $param->getUpdatedAt()?->format('c'),
            ];
        }

        return $this->json($result, Response::HTTP_OK);
    }

    #[Route('/{key}', name: 'api_config_update', methods: ['PUT'], requirements: ['key' => '[a-zA-Z0-9_\-]+'])]
    public function update(string $key, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data) || !isset($data['value'])) {
            return $this->json(['error' => 'value is required'], Response::HTTP_BAD_REQUEST);
        }

        $value = (string) $data['value'];
        $type = $data['type'] ?? null;
        $description = $data['description'] ?? null;

        $existing = $this->configParameterRepository->findByKey($key);

        if ($existing !== null && $type === null) {
            $type = $existing->getParamType();
        }

        if ($type === null) {
            $type = 'string';
        }

        $user = $this->getUser();
        $updatedBy = $user?->getUsername();

        $param = $this->configParameterRepository->upsertParameter(
            $key,
            $value,
            $type,
            $description,
            $updatedBy,
        );

        try {
            $this->webhookService->sendConfigChanged([
                'key' => $key,
                'value' => $value,
                'updated_by' => $updatedBy,
            ]);
        } catch (\Exception $e) {
        }

        return $this->json([
            'id' => $param->getId(),
            'key' => $param->getParamKey(),
            'value' => $param->getParamValue(),
            'type' => $param->getParamType(),
            'description' => $param->getDescription(),
            'updated_by' => $param->getUpdatedBy(),
            'updated_at' => $param->getUpdatedAt()?->format('c'),
        ], Response::HTTP_OK);
    }
}
