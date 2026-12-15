# Laravel Two Factor Authentication

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Total Downloads](https://img.shields.io/packagist/dt/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![PHP Version](https://img.shields.io/packagist/php-v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![License](https://img.shields.io/packagist/l/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](LICENSE)
[![Tests](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/tests.yml)
[![Security](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/security.yml?branch=main&label=security&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/security.yml)

**[Türkçe](README.tr.md)**

A small, database-agnostic TOTP toolkit for Laravel. It generates authenticator secrets and SVG QR codes, verifies TOTP codes, and provides optional recovery-code helpers.

## Features

- RFC 6238-compatible TOTP verification.
- Compatible with Google Authenticator, Microsoft Authenticator, and other TOTP apps.
- SVG QR generation using bacon/bacon-qr-code.
- Optional Laravel encryption helpers for secrets.
- Optional recovery-code generation and password hashing.
- No package-owned database table, migration, model, trait, middleware, or login flow.
- Supports Laravel 10, 11, 12, and 13.

## Requirements

- PHP 8.2+
- Laravel 10, 11, 12 or 13
- XMLWriter PHP extension

## Installation

\`\`\`bash
composer require mertaydin/laravel-two-factor-auth
\`\`\`

**No migration is required.** Store the enabled flag, secret, and recovery-code hashes in your own user/staff table or wherever your application manages authentication data.

Publish the optional configuration if needed:

\`\`\`bash
php artisan vendor:publish --tag=two-factor-auth-config
\`\`\`

## Generate a secret and QR code

\`\`\`php
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;

$twoFactor = app(TwoFactorAuthentication::class);
$setup = $twoFactor->generateSecret(account: $staff->email, issuer: config('app.name'));

// Persist the secret in your own column. Encrypt it at rest:
$staff->google2fa_secret = $twoFactor->encryptSecret($setup['secret']);
$staff->save();

// Pass $setup['qr_code'] to your Blade view.
\`\`\`

Render the SVG:

\`\`\`blade
{!! $setup['qr_code'] !!}
\`\`\`

The returned array contains secret, otpauth URI, and SVG markup.

## Verify a code using your own stored secret

\`\`\`php
$secret = $twoFactor->decryptSecret($staff->google2fa_secret);

if ($twoFactor->verifyCode($secret, (string) $request->input('code'))) {
    // Mark the user's 2FA challenge as passed in your own login flow.
}
\`\`\`

If your application stores the secret as plain Base32, pass it directly to verifyCode() without decryptSecret().

## Optional recovery codes

\`\`\`php
$codes = $twoFactor->generateRecoveryCodes();
$hashes = array_map($twoFactor->hashRecoveryCode(...), $codes);
// Persist hashes using your own storage and show plain codes once.
\`\`\`

When a recovery code is submitted, verify it against your stored hashes with verifyRecoveryCode(), then remove the matching hash from your storage. The package does not persist or consume recovery codes.

## Security notes

- Encrypt TOTP secrets at rest.
- Never log or expose TOTP secrets, provisioning URIs, or recovery codes.
- Use HTTPS and protect your APP_KEY.
- Apply rate limiting to your verification endpoint.
- Consider preventing TOTP replay in your own challenge flow.

## Security Vulnerabilities

Please do not report security vulnerabilities in public issues. Use GitHub's private vulnerability reporting feature for this repository.

## License

MIT. See LICENSE.
