<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Client;

use Premierbyte\LicensingSdk\Exceptions\LicenseException;

class LicensingClient
{
    protected string $baseUrl;

    protected ?string $secretKey;

    protected int $timeout;

    protected int $maxRetries;

    /**
     * @param string $baseUrl
     * @param string|null $secretKey
     * @param int $timeout
     * @param int $maxRetries
     */
    public function __construct(
        string $baseUrl,
        ?string $secretKey = null,
        int $timeout = 10,
        int $maxRetries = 2
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->secretKey = $secretKey;
        $this->timeout = $timeout;
        $this->maxRetries = $maxRetries;
    }

    /**
     * Send HTTP POST request to backend API.
     *
     * @param string $endpoint
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     * @throws LicenseException
     */
    public function post(string $endpoint, array $payload = []): array
    {
        return $this->request('POST', $endpoint, $payload);
    }

    /**
     * Send HTTP GET request to backend API.
     *
     * @param string $endpoint
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     * @throws LicenseException
     */
    public function get(string $endpoint, array $queryParams = []): array
    {
        $url = $endpoint;
        if (! empty($queryParams)) {
            $url .= '?' . http_build_query($queryParams);
        }

        return $this->request('GET', $url);
    }

    /**
     * Perform HTTP request with exponential backoff retries.
     *
     * @param string $method
     * @param string $endpoint
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     * @throws LicenseException
     */
    protected function request(string $method, string $endpoint, ?array $payload = null): array
    {
        $fullUrl = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $attempt = 0;
        $lastException = null;

        while ($attempt <= $this->maxRetries) {
            try {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $fullUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Accept: application/json',
                    'Content-Type: application/json',
                    'User-Agent: Premierbyte-Licensing-SDK-PHP/1.0.0',
                ]);

                if ($method === 'POST') {
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
                }

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($response === false) {
                    throw new LicenseException("Network error connecting to Licensing API: {$curlError}");
                }

                /** @var array<string, mixed>|null $json */
                $json = json_decode((string) $response, true);
                if (! is_array($json)) {
                    throw new LicenseException("Invalid JSON response from Licensing API (HTTP {$httpCode})");
                }

                if ($httpCode >= 400) {
                    $message = $json['message'] ?? "Licensing API error (HTTP {$httpCode})";
                    throw new LicenseException((string) $message, $httpCode);
                }

                return $json;
            } catch (LicenseException $e) {
                $lastException = $e;
                $attempt++;
                if ($attempt <= $this->maxRetries) {
                    usleep($attempt * 200000); // Exponential backoff (200ms, 400ms)
                }
            }
        }

        throw $lastException ?? new LicenseException('Failed request to Licensing API after retries.');
    }
}
