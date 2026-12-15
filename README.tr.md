# Laravel Two Factor Authentication

[![Packagist'teki Son Sürüm](https://img.shields.io/packagist/v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Toplam İndirme](https://img.shields.io/packagist/dt/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![PHP Sürümü](https://img.shields.io/packagist/php-v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Lisans](https://img.shields.io/packagist/l/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](LICENSE)
[![Testler](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/tests.yml)
[![Güvenlik](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/security.yml?branch=main&label=security&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/security.yml)

**[English](README.md)**

Laravel için küçük, veritabanından bağımsız bir TOTP aracıdır. Authenticator secret ve SVG QR kodu üretir, TOTP kodlarını doğrular ve isteğe bağlı kurtarma kodu yardımcıları sunar.

## Özellikler

- RFC 6238 uyumlu TOTP doğrulaması.
- Google Authenticator, Microsoft Authenticator ve uyumlu uygulamalarla çalışma.
- bacon/bacon-qr-code ile SVG QR kod üretimi.
- Secret değerleri için isteğe bağlı Laravel şifreleme yardımcıları.
- İsteğe bağlı kurtarma kodu üretimi ve parola hash'i.
- Paketin kendi tablosu, migration'ı, modeli, trait'i, middleware'i veya login akışı yoktur.
- Laravel 10, 11, 12 ve 13 desteği.

## Gereksinimler

- PHP 8.2+
- Laravel 10, 11, 12 veya 13
- PHP XMLWriter eklentisi

## Kurulum

\`\`\`bash
composer require mertaydin/laravel-two-factor-auth
\`\`\`

**Migration çalıştırmanız gerekmez.** 2FA durumunu, secret değerini ve kurtarma kodu hash'lerini kendi users veya staff tablonuzda saklayabilirsiniz.

İsteğe bağlı ayar dosyasını yayınlamak için:

\`\`\`bash
php artisan vendor:publish --tag=two-factor-auth-config
\`\`\`

## Secret ve QR kod oluşturma

\`\`\`php
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;

$twoFactor = app(TwoFactorAuthentication::class);
$setup = $twoFactor->generateSecret(account: $staff->email, issuer: config('app.name'));

// Secret değerini kendi kolonunuzda şifreli saklayın.
$staff->google2fa_secret = $twoFactor->encryptSecret($setup['secret']);
$staff->save();
\`\`\`

QR kodunu Blade içerisinde gösterin:

\`\`\`blade
{!! $setup['qr_code'] !!}
\`\`\`

Dönen dizide secret, otpauth URI ve SVG QR çıktısı bulunur.

## Kendi kolonunuzdaki secret ile doğrulama

\`\`\`php
$secret = $twoFactor->decryptSecret($staff->google2fa_secret);

if ($twoFactor->verifyCode($secret, (string) $request->input('code'))) {
    // Kendi login/session akışınızda 2FA doğrulamasını tamamlayın.
}
\`\`\`

Secret değerini düz Base32 olarak saklıyorsanız decryptSecret() çağırmadan doğrudan verifyCode() metoduna verebilirsiniz.

## İsteğe bağlı kurtarma kodları

\`\`\`php
$codes = $twoFactor->generateRecoveryCodes();
$hashes = array_map($twoFactor->hashRecoveryCode(...), $codes);

// Hash değerlerini kendi tablonuzda saklayın ve düz kodları kullanıcıya yalnızca bir kez gösterin.
\`\`\`

Kullanılan kodu verifyRecoveryCode() ile doğrulayıp kendi kaydınızdan silin. Paket kurtarma kodlarını veritabanına yazmaz veya tüketmez.

## Güvenlik

- TOTP secret değerlerini veritabanında şifreli saklayın.
- Secret, provisioning URI veya kurtarma kodlarını loglamayın.
- HTTPS kullanın ve APP_KEY değerini koruyun.
- Doğrulama endpoint'inize rate limiting uygulayın.
- Aynı TOTP kodunun tekrar kullanımını engellemeyi değerlendirin.

## Güvenlik Açığı Bildirimi

Güvenlik açıklarını herkese açık issue olarak bildirmeyin. GitHub özel güvenlik bildirimi özelliğini kullanın.

## Lisans

MIT Lisansı. Ayrıntılar için LICENSE dosyasına bakın.
