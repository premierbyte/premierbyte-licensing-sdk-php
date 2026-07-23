<?php

declare(strict_types=1);

namespace Premierbyte\LicensingSdk\Security;

class SignatureVerifier
{
    /**
     * Verify HMAC SHA-256 signature of response payload.
     *
     * @param array<string, mixed> $payload Response data without signature field
     * @param string $signature Signature from response
     * @param string $secret Secret key
     * @return bool
     */
    public static function verify(array $payload, string $signature, string $secret): bool
    {
        unset($payload['signature']);
        $expectedSignature = hash_hmac('sha256', (string) json_encode($payload), $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
