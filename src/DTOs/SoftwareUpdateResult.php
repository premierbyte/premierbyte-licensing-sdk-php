<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\DTOs;

class SoftwareUpdateResult
{
    /**
     * @param bool $updateAvailable
     * @param string $version
     * @param string|null $downloadUrl
     * @param string|null $changelog
     * @param string|null $checksum
     * @param bool $isMandatory
     * @param string|null $signature
     */
    public function __construct(
        public readonly bool $updateAvailable,
        public readonly string $version,
        public readonly ?string $downloadUrl = null,
        public readonly ?string $changelog = null,
        public readonly ?string $checksum = null,
        public readonly bool $isMandatory = false,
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
            updateAvailable: (bool) ($data['update_available'] ?? false),
            version: (string) ($data['latest_version'] ?? $data['version'] ?? '1.0.0'),
            downloadUrl: isset($data['download_url']) ? (string) $data['download_url'] : null,
            changelog: isset($data['changelog']) ? (string) $data['changelog'] : null,
            checksum: isset($data['checksum']) ? (string) $data['checksum'] : null,
            isMandatory: (bool) ($data['is_mandatory'] ?? false),
            signature: isset($data['signature']) ? (string) $data['signature'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'update_available' => $this->updateAvailable,
            'version' => $this->version,
            'download_url' => $this->downloadUrl,
            'changelog' => $this->changelog,
            'checksum' => $this->checksum,
            'is_mandatory' => $this->isMandatory,
            'signature' => $this->signature,
        ];
    }
}
