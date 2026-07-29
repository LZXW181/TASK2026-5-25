<?php

namespace App\Service;

use App\Repository\ConfigParameterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class WebhookService
{
    public function __construct(
        private ConfigParameterRepository $configParameterRepository,
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private LoggerInterface $logger,
    ) {
    }

    public function sendAlertCreated(array $alertData): void
    {
        $this->triggerWebhook('alert.created', $alertData);
    }

    public function sendConfigChanged(array $configData): void
    {
        $this->triggerWebhook('config.changed', $configData);
    }

    public function triggerWebhook(string $eventType, array $data): void
    {
        $webhookUrls = $this->getWebhookUrls();

        if (empty($webhookUrls)) {
            return;
        }

        $payload = json_encode([
            'event' => $eventType,
            'data' => $data,
            'timestamp' => (new \DateTime())->format('c'),
            'source' => 'thermosentry',
        ]);

        foreach ($webhookUrls as $url) {
            $this->sendRequest($url, $payload);
        }
    }

    private function sendRequest(string $url, string $payload): void
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-ThermoSentry-Event: true',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            $this->logger->warning('Webhook delivery failed', [
                'url' => $url,
                'error' => $error,
            ]);
        } elseif ($httpCode >= 400) {
            $this->logger->warning('Webhook returned error status', [
                'url' => $url,
                'statusCode' => $httpCode,
            ]);
        } else {
            $this->logger->info('Webhook delivered', [
                'url' => $url,
                'statusCode' => $httpCode,
            ]);
        }
    }

    private function getWebhookUrls(): array
    {
        $param = $this->configParameterRepository->findByKey('webhook_urls');
        if ($param === null) {
            return [];
        }

        $urls = json_decode($param->getParamValue(), true);
        if (!is_array($urls)) {
            return [];
        }

        return array_filter($urls, fn($url) => filter_var($url, FILTER_VALIDATE_URL));
    }

    public function addWebhookUrl(string $url, ?string $updatedBy = null): void
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Invalid webhook URL');
        }

        $existingUrls = $this->getWebhookUrls();

        if (in_array($url, $existingUrls, true)) {
            throw new \RuntimeException('Webhook URL already registered');
        }

        $existingUrls[] = $url;

        $this->configParameterRepository->upsertParameter(
            'webhook_urls',
            json_encode($existingUrls),
            'json',
            'Configurable webhook URLs triggered on system events',
            $updatedBy,
        );

        $this->auditService->log(null, 'WEBHOOK_ADDED', 'ConfigParameter', null, ['url' => $url]);
    }

    public function removeWebhookUrl(string $url, ?string $updatedBy = null): void
    {
        $existingUrls = $this->getWebhookUrls();
        $newUrls = array_values(array_filter($existingUrls, fn($u) => $u !== $url));

        $this->configParameterRepository->upsertParameter(
            'webhook_urls',
            json_encode($newUrls),
            'json',
            'Configurable webhook URLs triggered on system events',
            $updatedBy,
        );

        $this->auditService->log(null, 'WEBHOOK_REMOVED', 'ConfigParameter', null, ['url' => $url]);
    }
}
