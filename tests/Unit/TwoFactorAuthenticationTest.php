<?php

declare(strict_types=1);

namespace MertAydin\\TwoFactorAuth\\Tests\\Unit;

use PHPUnit\\Framework\\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    public function test_package_test_suite_is_bootstrapped(): void
    {
        $this->assertTrue(class_exists(\\MertAydin\\TwoFactorAuth\\TwoFactorAuthentication::class));
    }
}
