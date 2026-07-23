<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\DTOs;

class LicenseVerificationResult
{
    /**
     * @param bool $valid
     * @param string $status
     * @param string|null $expiresAt
     * @param array<string, mixed>|null $plan
     * @param array<string, bool> $features
     * @param string|null $signature
     */
    public function __construct(
        public readonly bool $valid,
        public readonly string $status,
        public readonly ?string $expiresAt = null,
        public readonly ?array $plan = null,
        public readonly array $features = [],
        public readonly ?string $signature = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            valid: (bool) ($data['valid'] ?? false),
            status: (string) ($data['status'] ?? 'unknown'),
            expiresAt: isset($data['expires_at']) ? (string) $data['expires_at'] : null,
            plan: isset($data['plan']) && is_array($data['plan']) ? $data['plan'] : null,
            features: isset($data['features']) && is_array($data['features']) ? $data['features'] : [],
            signature: isset($data['signature']) ? (string) $data['signature'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'status' => $this->status,
            'expires_at' => $this->expiresAt,
            'plan' => $this->plan,
            'features' => $this->features,
            'signature' => $this->signature,
        ];
    }
}
