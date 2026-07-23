<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk;

use Premierbyte\LicensingSdk\Cache\CacheInterface;
use Premierbyte\LicensingSdk\Cache\FileCache;
use Premierbyte\LicensingSdk\Client\LicensingClient;
use Premierbyte\LicensingSdk\DTOs\LicenseVerificationResult;
use Premierbyte\LicensingSdk\DTOs\SoftwareUpdateResult;
use Premierbyte\LicensingSdk\Exceptions\InvalidSignatureException;
use Premierbyte\LicensingSdk\Exceptions\LicenseException;
use Premierbyte\LicensingSdk\Security\SignatureVerifier;

class License
{
    protected static ?self $instance = null;

    protected string $apiUrl = 'http://localhost:8000/api/v1';

    protected ?string $licenseKey = null;

    protected ?string $productCode = null;

    protected ?string $domain = null;

    protected ?string $secretKey = null;

    protected CacheInterface $cache;

    protected ?LicensingClient $client = null;

    protected ?LicenseVerificationResult $lastVerification = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        if (isset($config['api_url'])) {
            $this->apiUrl = (string) $config['api_url'];
        }
        if (isset($config['license_key'])) {
            $this->licenseKey = (string) $config['license_key'];
        }
        if (isset($config['product_code'])) {
            $this->productCode = (string) $config['product_code'];
        }
        if (isset($config['domain'])) {
            $this->domain = (string) $config['domain'];
        }
        if (isset($config['secret_key'])) {
            $this->secretKey = (string) $config['secret_key'];
        }

        $this->cache = isset($config['cache']) && $config['cache'] instanceof CacheInterface
            ? $config['cache']
            : new FileCache();
    }

    /**
     * Globally configure static License instance.
     *
     * @param array<string, mixed> $config
     * @return self
     */
    public static function configure(array $config): self
    {
        static::$instance = new self($config);

        return static::$instance;
    }

    /**
     * Get singleton instance.
     *
     * @return self
     */
    public static function getInstance(): self
    {
        if (static::$instance === null) {
            static::$instance = new self();
        }

        return static::$instance;
    }

    /**
     * Get HTTP Client instance.
     *
     * @return LicensingClient
     */
    public function getClient(): LicensingClient
    {
        if ($this->client === null) {
            $this->client = new LicensingClient($this->apiUrl, $this->secretKey);
        }

        return $this->client;
    }

    /**
     * Set custom HTTP Client instance (useful for testing & mocks).
     *
     * @param LicensingClient $client
     */
    public function setClient(LicensingClient $client): void
    {
        $this->client = $client;
    }

    /**
     * Verify license validity online (with offline cache fallback & HMAC signature verification).
     *
     * @param string|null $licenseKey
     * @param string|null $domain
     * @return LicenseVerificationResult
     * @throws LicenseException
     * @throws InvalidSignatureException
     */
    public static function verify(?string $licenseKey = null, ?string $domain = null): LicenseVerificationResult
    {
        return static::getInstance()->verifyLicense($licenseKey, $domain);
    }

    /**
     * Verify license instance method.
     *
     * @param string|null $licenseKey
     * @param string|null $domain
     * @return LicenseVerificationResult
     * @throws LicenseException
     * @throws InvalidSignatureException
     */
    public function verifyLicense(?string $licenseKey = null, ?string $domain = null): LicenseVerificationResult
    {
        $key = $licenseKey ?? $this->licenseKey;
        $dom = $domain ?? $this->domain ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');

        if ($key === null || $key === '') {
            throw new LicenseException('License key must be provided to verify license.');
        }

        $cacheKey = "license_verification_{$key}_" . md5($dom);

        try {
            $response = $this->getClient()->post('/licenses/verify', [
                'license_key' => $key,
                'domain' => $dom,
            ]);

            /** @var array<string, mixed> $data */
            $data = $response['data'] ?? [];
            if (! isset($data['valid'])) {
                throw new LicenseException('Invalid verification payload returned from server.');
            }

            // Cryptographic HMAC SHA-256 signature check if secretKey configured
            if ($this->secretKey !== null && isset($data['signature'])) {
                if (! SignatureVerifier::verify($data, (string) $data['signature'], $this->secretKey)) {
                    throw new InvalidSignatureException('Cryptographic response signature mismatch!');
                }
            }

            $result = LicenseVerificationResult::fromArray($data);
            $this->lastVerification = $result;
            $this->cache->set($cacheKey, $result->toArray(), 86400); // Cache for 24h offline fallback

            return $result;
        } catch (LicenseException $e) {
            // Offline Grace Period Fallback
            /** @var array<string, mixed>|null $cached */
            $cached = $this->cache->get($cacheKey);
            if (is_array($cached)) {
                $result = LicenseVerificationResult::fromArray($cached);
                $this->lastVerification = $result;

                return $result;
            }

            throw $e;
        }
    }

    /**
     * Activate license key for target domain.
     *
     * @param string $licenseKey
     * @param string $domain
     * @param string|null $ipAddress
     * @return array<string, mixed>
     * @throws LicenseException
     */
    public static function activate(string $licenseKey, string $domain, ?string $ipAddress = null): array
    {
        return static::getInstance()->activateLicense($licenseKey, $domain, $ipAddress);
    }

    /**
     * Activate license instance method.
     *
     * @param string $licenseKey
     * @param string $domain
     * @param string|null $ipAddress
     * @return array<string, mixed>
     * @throws LicenseException
     */
    public function activateLicense(string $licenseKey, string $domain, ?string $ipAddress = null): array
    {
        $response = $this->getClient()->post('/licenses/activate', [
            'license_key' => $licenseKey,
            'domain' => $domain,
            'ip_address' => $ipAddress,
        ]);

        return (array) ($response['data'] ?? []);
    }

    /**
     * Get active plan metadata.
     *
     * @return array<string, mixed>|null
     */
    public static function plan(): ?array
    {
        return static::getInstance()->getPlan();
    }

    /**
     * Instance plan accessor.
     *
     * @return array<string, mixed>|null
     */
    public function getPlan(): ?array
    {
        if ($this->lastVerification === null) {
            try {
                $this->verifyLicense();
            } catch (LicenseException) {
                return null;
            }
        }

        return $this->lastVerification?->plan;
    }

    /**
     * Check if a feature flag is enabled for current license/plan.
     *
     * @param string $featureKey
     * @return bool
     */
    public static function hasFeature(string $featureKey): bool
    {
        return static::getInstance()->checkFeature($featureKey);
    }

    /**
     * Instance feature check accessor.
     *
     * @param string $featureKey
     * @return bool
     */
    public function checkFeature(string $featureKey): bool
    {
        if ($this->lastVerification === null) {
            try {
                $this->verifyLicense();
            } catch (LicenseException) {
                return false;
            }
        }

        return (bool) ($this->lastVerification?->features[$featureKey] ?? false);
    }

    /**
     * Check if verified license is currently active.
     *
     * @return bool
     */
    public static function isActive(): bool
    {
        return static::getInstance()->checkIsActive();
    }

    /**
     * Instance isActive accessor.
     *
     * @return bool
     */
    public function checkIsActive(): bool
    {
        if ($this->lastVerification === null) {
            try {
                $this->verifyLicense();
            } catch (LicenseException) {
                return false;
            }
        }

        return (bool) ($this->lastVerification?->valid ?? false);
    }

    /**
     * Check latest software release version.
     *
     * @param string|null $channel
     * @return SoftwareUpdateResult
     * @throws LicenseException
     */
    public static function latestVersion(?string $channel = 'stable'): SoftwareUpdateResult
    {
        return static::getInstance()->checkLatestVersion($channel);
    }

    /**
     * Instance latestVersion accessor.
     *
     * @param string|null $channel
     * @return SoftwareUpdateResult
     * @throws LicenseException
     */
    public function checkLatestVersion(?string $channel = 'stable'): SoftwareUpdateResult
    {
        $code = $this->productCode ?? 'PLATFORM';
        $response = $this->getClient()->get('/updates/check', [
            'product_code' => $code,
            'channel' => $channel ?? 'stable',
            'license_key' => $this->licenseKey,
        ]);

        /** @var array<string, mixed> $data */
        $data = $response['data'] ?? [];

        return SoftwareUpdateResult::fromArray($data);
    }

    /**
     * Check if installed software version needs update.
     *
     * @param string $currentVersion
     * @param string|null $channel
     * @return bool
     */
    public static function needsUpdate(string $currentVersion, ?string $channel = 'stable'): bool
    {
        return static::getInstance()->checkNeedsUpdate($currentVersion, $channel);
    }

    /**
     * Instance needsUpdate accessor.
     *
     * @param string $currentVersion
     * @param string|null $channel
     * @return bool
     */
    public function checkNeedsUpdate(string $currentVersion, ?string $channel = 'stable'): bool
    {
        try {
            $latest = $this->checkLatestVersion($channel);

            return version_compare($latest->version, $currentVersion, '>');
        } catch (LicenseException) {
            return false;
        }
    }
}
