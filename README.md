# Laravel Two Factor Authentication

A small TOTP-based two-factor authentication package for Laravel. It supports authenticator apps such as Google Authenticator and Microsoft Authenticator, SVG QR codes, and one-time recovery codes.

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
use MertAydin\\TwoFactorAuth\\Concerns\\HasTwoFactorAuthentication;

class User extends Authenticatable
{
    use HasTwoFactorAuthentication;
}
```

## Generate a secret and QR code

```php
use MertAydin\\TwoFactorAuth\\TwoFactorAuthentication;

$setup = app(TwoFactorAuthentication::class)->generateSecret($user);

// $setup['secret']  - show once to the user as a manual entry key
// $setup['uri']     - otpauth:// provisioning URI
// $setup['qr_code'] - SVG markup
```

Render the SVG in a Blade view only when it comes from this package:

```blade
{!! $setup['qr_code'] !!}
```

Ask the user to enter the authenticator code, then enable 2FA:

```php
$recoveryCodes = app(TwoFactorAuthentication::class)->enable($user, $request->string('code'));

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

The `verify` method accepts either a current TOTP code or an unused recovery code. A recovery code is consumed after successful use.

## Protect routes

Register the middleware alias in your application's middleware configuration, then apply it to routes that require completed 2FA:

```php
use MertAydin\\TwoFactorAuth\\Http\\Middleware\\RequireTwoFactorAuthentication;

->withMiddleware(function ($middleware) {
    $middleware->alias([
        '2fa' => RequireTwoFactorAuthentication::class,
    ]);
})
```

The application must provide a named route matching `two-factor-auth.middleware_redirect` (default: `two-factor.challenge`) and set the session key `two_factor_auth_passed_for` to the authenticated user's ID after successful challenge verification.

## Security notes

- TOTP secrets are encrypted using Laravel's application encryption key.
- Recovery codes are stored as password hashes and are single-use.
- Use HTTPS and keep `APP_KEY` secret and backed up.
- The package does not replace your application's login flow; integrate the challenge into your existing authentication flow.

## License

MIT
