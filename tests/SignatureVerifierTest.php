<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Tests;

use PHPUnit\Framework\TestCase;
use Premierbyte\LicensingSdk\Security\SignatureVerifier;

class SignatureVerifierTest extends TestCase
{
    public function test_verifies_valid_hmac_sha256_signature(): void
    {
        $secret = 'super-secret-key-123';
        $payload = [
            'valid' => true,
            'status' => 'active',
            'expires_at' => '2027-01-01T00:00:00Z',
        ];

        $signature = hash_hmac('sha256', (string) json_encode($payload), $secret);
        $payload['signature'] = $signature;

        $isValid = SignatureVerifier::verify($payload, $signature, $secret);

        $this->assertTrue($isValid);
    }

    public function test_rejects_invalid_hmac_sha256_signature(): void
    {
        $secret = 'super-secret-key-123';
        $payload = [
            'valid' => true,
            'status' => 'active',
            'signature' => 'invalid-signature-hash',
        ];

        $isValid = SignatureVerifier::verify($payload, 'invalid-signature-hash', $secret);

        $this->assertFalse($isValid);
    }
}
