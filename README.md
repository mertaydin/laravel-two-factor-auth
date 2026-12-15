# Laravel Two Factor Authentication

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Total Downloads](https://img.shields.io/packagist/dt/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![PHP Version](https://img.shields.io/packagist/php-v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![License](https://img.shields.io/packagist/l/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](LICENSE)
[![Tests](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/tests.yml)
[![Security](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/security.yml?branch=main&label=security&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/security.yml)

**[Türkçe](README.tr.md)**

A small TOTP-based two-factor authentication package for Laravel. It supports authenticator apps such as Google Authenticator and Microsoft Authenticator, SVG QR codes, and one-time recovery codes.

## Features

- RFC 6238-compatible TOTP verification.
- Works with Google Authenticator, Microsoft Authenticator, and compatible apps.
- SVG QR code generation with bacon/bacon-qr-code.
- TOTP secrets encrypted with Laravel's application encryption.
- One-time recovery codes stored as password hashes.
- Eloquent trait and route middleware.
- Supports Laravel 10, 11, 12, and 13.

## Requirements

- PHP 8.2+
- Laravel 10, 11, 12 or 13
- XMLWriter PHP extension (for SVG QR output)

## Installation

```bash
composer require mertaydin/laravel-two-factor-auth
php artisan migrate
```

Publish the configuration if needed:

```bash
php artisan vendor:publish --tag=two-factor-auth-config
```

## Add the trait

```php
use MertAydin\TwoFactorAuth\Concerns\HasTwoFactorAuthentication;

class User extends Authenticatable
{
    use HasTwoFactorAuthentication;
}
```

## Generate a secret and QR code

```php
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;

$setup = app(TwoFactorAuthentication::class)->generateSecret($user);

// $setup['secret']  - show once to the user as a manual entry key
// $setup['uri']     - otpauth:// provisioning URI
// $setup['qr_code'] - SVG markup
```

Render the generated SVG in a Blade view:

```blade
{!! $setup['qr_code'] !!}
```

Ask the user to enter the authenticator code, then enable 2FA:

```php
$recoveryCodes = app(TwoFactorAuthentication::class)->enable($user, (string) $request->input('code'));

if ($recoveryCodes === false) {
    // Invalid code: do not enable 2FA.
}
```

Display the returned recovery codes once. They are stored as password hashes.

## Verify and disable

```php
$valid = app(TwoFactorAuthentication::class)->verify($user, $code);
app(TwoFactorAuthentication::class)->disable($user);
```

The verify method accepts either a current TOTP code or an unused recovery code. A recovery code is consumed after successful use.

## Protect routes

Register the middleware alias in your application's middleware configuration, then apply it to routes that require completed 2FA:

```php
use MertAydin\TwoFactorAuth\Http\Middleware\RequireTwoFactorAuthentication;

->withMiddleware(function ($middleware) {
    $middleware->alias([
        '2fa' => RequireTwoFactorAuthentication::class,
    ]);
})
```

The application must provide a named route matching the two-factor-auth.middleware_redirect config value (default: two-factor.challenge) and set the two_factor_auth_passed_for session key to the authenticated user's ID after successful challenge verification.

## Security notes

- TOTP secrets are encrypted using Laravel's application encryption key.
- Recovery codes are stored as password hashes and are single-use.
- Use HTTPS and keep APP_KEY secret and backed up.
- Never log or expose a user's TOTP secret, provisioning URI, or recovery codes.
- The package does not replace your application's login flow; integrate the challenge into your existing authentication flow.

## Security Vulnerabilities

Please do not report security vulnerabilities in public issues. Use GitHub's private vulnerability reporting feature for this repository.

## License

The MIT License (MIT). See LICENSE.
