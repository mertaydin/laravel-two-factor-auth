<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth\Tests\Unit;

use MertAydin\TwoFactorAuth\TwoFactorAuthentication;
use Orchestra\Testbench\TestCase;
use ReflectionMethod;

class TwoFactorAuthenticationTest extends TestCase
{
    public function test_rfc_4226_hotp_sha1_vector(): void
    {
        $method = new ReflectionMethod(new TwoFactorAuthentication(), 'hotp');

        $this->assertSame('287082', $method->invoke(new TwoFactorAuthentication(), 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1, 6));
    }

    public function test_secret_generator_returns_base32_without_padding(): void
    {
        $method = new ReflectionMethod(new TwoFactorAuthentication(), 'base32Encode');
        $secret = $method->invoke(new TwoFactorAuthentication(), random_bytes(20));

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);
    }

    public function test_recovery_codes_can_be_hashed_and_verified(): void
    {
        $service = new TwoFactorAuthentication();
        $codes = $service->generateRecoveryCodes(2);
        $hash = $service->hashRecoveryCode($codes[0]);

        $this->assertCount(2, $codes);
        $this->assertTrue($service->verifyRecoveryCode($codes[0], $hash));
        $this->assertFalse($service->verifyRecoveryCode($codes[1], $hash));
    }

    public function test_invalid_totp_input_is_rejected(): void
    {
        $this->assertFalse((new TwoFactorAuthentication())->verifyCode('INVALID', 'abc123'));
    }
}
