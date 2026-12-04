<?php

/**
 * Client for the local semantic matching service in semantic_service/.
 *
 * The service loads intfloat/multilingual-e5-small and returns a final
 * 0-100 score for a lost report and found item pair. When
 * SEMANTIC_SERVICE_URL is not configured or the service is unreachable,
 * score() returns null and the rule-based similarity is used as a fallback.
 */
class SemanticMatchClient {
    private ?PDO $connection;
    private ?string $baseUrl = null;
    private bool $initialized = false;

    public function __construct(?PDO $connection = null) {
        $this->connection = $connection;
    }

    private function initialize(): void {
        if ($this->initialized) {
            return;
        }

        $this->initialized = true;
        $config = new IntegrationConfig($this->connection);
        $baseUrl = $config->get('semantic_service_url', 'SEMANTIC_SERVICE_URL');

        $this->baseUrl = $baseUrl !== null ? rtrim($baseUrl, '/') : null;
    }

    public function isEnabled(): bool {
        $this->initialize();
        return $this->baseUrl !== null && $this->baseUrl !== '';
    }

    public function score(array $lostReport, array $item): ?float {
        if (!$this->isEnabled()) {
            return null;
        }

        $payload = [
            'lost_report' => [
                'title' => $lostReport['title'] ?? '',
                'description' => $lostReport['description'] ?? '',
                'category_id' => $lostReport['category_id'] ?? null,
                'location_id' => $lostReport['location_id'] ?? null,
                'date_lost' => $lostReport['date_lost'] ?? null
            ],
            'item' => [
                'title' => $item['title'] ?? '',
                'description' => $item['description'] ?? '',
                'category_id' => $item['category_id'] ?? null,
                'location_id' => $item['location_id'] ?? null,
                'date_found' => $item['date_found'] ?? null
            ]
        ];

        $ch = curl_init($this->baseUrl . '/score');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => 5
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            error_log('Semantic matching service is unavailable.');
            return null;
        }

        $data = json_decode($response, true);

        if (!is_array($data) || !isset($data['score']) || !is_numeric($data['score'])) {
            error_log('Semantic matching service returned an invalid response.');
            return null;
        }

        return max(0, min(100, (float) $data['score']));
    }
}
