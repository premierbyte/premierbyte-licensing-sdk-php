<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Tests;

use PHPUnit\Framework\TestCase;
use Premierbyte\LicensingSdk\Client\LicensingClient;
use Premierbyte\LicensingSdk\License;

class LicenseTest extends TestCase
{
    public function test_license_configuration_and_facade(): void
    {
        $sdk = License::configure([
            'api_url' => 'https://api.premierbyte.ng/v1',
            'license_key' => 'PBT-TEST-KEY-100',
            'product_code' => 'PBT-CRM',
            'domain' => 'client.com',
            'secret_key' => 'test-secret',
        ]);

        $this->assertInstanceOf(License::class, $sdk);
        $this->assertEquals($sdk, License::getInstance());
    }

    public function test_license_verification_with_mock_client(): void
    {
        $mockClient = $this->createMock(LicensingClient::class);
        $mockClient->method('post')
            ->willReturn([
                'success' => true,
                'data' => [
                    'valid' => true,
                    'status' => 'active',
                    'expires_at' => '2027-12-31T23:59:59Z',
                    'plan' => ['code' => 'pro', 'name' => 'Pro Plan'],
                    'features' => ['analytics' => true, 'custom_domain' => true],
                ],
            ]);

        $license = new License([
            'license_key' => 'PBT-TEST-KEY-100',
            'domain' => 'client.com',
        ]);
        $license->setClient($mockClient);

        $result = $license->verifyLicense();

        $this->assertTrue($result->valid);
        $this->assertEquals('active', $result->status);
        $this->assertTrue($license->checkIsActive());
        $this->assertTrue($license->checkFeature('analytics'));
        $this->assertFalse($license->checkFeature('non_existent_feature'));
        $this->assertEquals('pro', $license->getPlan()['code']);
    }

    public function test_license_version_and_update_check(): void
    {
        $mockClient = $this->createMock(LicensingClient::class);
        $mockClient->method('get')
            ->willReturn([
                'success' => true,
                'data' => [
                    'update_available' => true,
                    'latest_version' => '2.5.0',
                    'download_url' => 'https://downloads.premierbyte.ng/v2.5.0.zip',
                    'is_mandatory' => true,
                ],
            ]);

        $license = new License([
            'license_key' => 'PBT-TEST-KEY-100',
            'product_code' => 'PLATFORM',
        ]);
        $license->setClient($mockClient);

        $update = $license->checkLatestVersion();

        $this->assertTrue($update->updateAvailable);
        $this->assertEquals('2.5.0', $update->version);
        $this->assertTrue($license->checkNeedsUpdate('2.4.0'));
        $this->assertFalse($license->checkNeedsUpdate('3.0.0'));
    }
}
