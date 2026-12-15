<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth\Tests\Unit;

use MertAydin\TwoFactorAuth\TwoFactorAuthentication;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class TwoFactorAuthenticationTest extends TestCase
{
    public function test_rfc_4226_hotp_sha1_vector(): void
    {
        $service = new TwoFactorAuthentication();
        $method = new ReflectionMethod($service, 'hotp');
        $method->setAccessible(true);

        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', $method->invoke($service, $secret, 1, 6));
    }

    public function test_secret_generator_returns_base32_without_padding(): void
    {
        $service = new TwoFactorAuthentication();
        $method = new ReflectionMethod($service, 'base32Encode');
        $method->setAccessible(true);

        $secret = $method->invoke($service, random_bytes(20));

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
    }
}
