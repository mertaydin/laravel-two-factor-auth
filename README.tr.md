# Laravel Two Factor Authentication

[![Packagist'teki Son Sürüm](https://img.shields.io/packagist/v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Toplam İndirme](https://img.shields.io/packagist/dt/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![PHP Sürümü](https://img.shields.io/packagist/php-v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Lisans](https://img.shields.io/packagist/l/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](LICENSE)
[![Testler](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/tests.yml)
[![Güvenlik](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/security.yml?branch=main&label=security&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/security.yml)

**[English](README.md)**

Laravel uygulamaları için hafif ve veritabanından bağımsız bir TOTP aracıdır. Authenticator secret ve SVG QR kodu üretir, zaman tabanlı tek kullanımlık şifreleri doğrular ve isteğe bağlı kurtarma kodu yardımcıları sunar. Kullanıcı kayıtları, veritabanı, session ve giriş akışının kontrolü tamamen uygulamanızda kalır.

## Özellikler

- RFC 6238 uyumlu TOTP kodu doğrulaması.
- Google Authenticator, Microsoft Authenticator ve standart TOTP uygulamalarıyla uyumluluk.
- bacon/bacon-qr-code ile SVG QR kodu üretimi.
- Authenticator secret değerleri için isteğe bağlı Laravel şifreleme yardımcıları.
- İsteğe bağlı kurtarma kodu üretme, hash'leme ve doğrulama yardımcıları.
- Paketin kendi veritabanı tablosu, migration'ı, Eloquent modeli, trait'i, middleware'i veya login akışı yoktur.
- Laravel 10, 11, 12 ve 13 desteği.

## Gereksinimler

- PHP 8.2 veya üzeri.
- Laravel 10, 11, 12 veya 13.
- PHP ext-xmlwriter eklentisi.

## Kurulum

Composer ile yükleyin:

```bash
composer require mertaydin/laravel-two-factor-auth
```

**Herhangi bir migration çalıştırmanız gerekmez.** 2FA aktiflik bilgisini, authenticator secret değerini ve kurtarma kodlarının hash'lerini kendi users veya staff tablonuzda ya da uygulamanızın yönettiği başka bir depolama alanında saklayabilirsiniz.

Paketin ayar dosyası isteğe bağlıdır. Issuer, TOTP basamak sayısı, zaman aralığı, doğrulama toleransı veya varsayılan kurtarma kodu sayısını değiştirmek isterseniz yayınlayın:

```bash
php artisan vendor:publish --tag=two-factor-auth-config
```

## Authenticator secret ve QR kodu oluşturma

Servisi Laravel container üzerinden alın ve kullanıcıya özel kurulum bilgilerini oluşturun:

```php
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;

$twoFactor = app(TwoFactorAuthentication::class);
$setup = $twoFactor->generateSecret(account: $staff->email, issuer: config('app.name'));

// Secret değerini kendi kolonunuzda saklayın. Veritabanında şifreli saklanması önerilir.
$staff->google2fa_secret = $twoFactor->encryptSecret($setup['secret']);
$staff->save();

return view('auth.two-factor-setup', compact('setup'));
```

Dönen dizide secret (Base32), uri (otpauth kurulum adresi) ve qr_code (SVG çıktısı) alanları bulunur. Oluşturulan SVG kodunu Blade içerisinde gösterin:

```blade
{!! $setup['qr_code'] !!}
```

SVG paket tarafından oluşturulur. Güvenilmeyen kullanıcı girdilerini ham HTML olarak ekrana basmayın.

## TOTP kodunu doğrulama

```php
$secret = $twoFactor->decryptSecret($staff->google2fa_secret);
$isValid = $twoFactor->verifyCode($secret, (string) $request->input('code'));

if ($isValid) {
    // Uygulamanızın kendi 2FA doğrulama akışını tamamlayın.
}
```

Secret değerini şifrelemeden, düz Base32 olarak saklıyorsanız decryptSecret() çağırmadan doğrudan verifyCode() metoduna verebilirsiniz. Varsayılan doğrulama toleransı mevcut zaman adımının bir öncesini ve bir sonrasını kapsar; üçüncü parametreyle değiştirebilirsiniz.

## İsteğe bağlı kurtarma kodları

Paket kurtarma kodlarını üretir, hash'leme ve doğrulama yardımcıları sunar; ancak kodları sizin yerinize veritabanına kaydetmez, kullanıcıya göstermez veya tüketmez.

```php
$codes = $twoFactor->generateRecoveryCodes();
$hashes = array_map(fn (string $code) => $twoFactor->hashRecoveryCode($code), $codes);
// Yalnızca hash değerlerini saklayın. Düz kodları kullanıcıya bir kez gösterin.
```

Gönderilen kurtarma kodunu verifyRecoveryCode() ile ilgili hash'e karşı doğrulayın. Başarılı kullanımdan sonra aynı kodun tekrar kullanılamaması için hash kaydını kendi deponuzdan silin.

## Kimlik doğrulama akışı uygulamanıza aittir

Bu paket uygulama tablolarınıza kolon eklemez veya değiştirmez, 2FA özelliğini açıp kapatmaz, session yönetmez, kullanıcı oturumunu kapatmaz, yönlendirme yapmaz, login challenge yönetmez ve kurtarma kodlarını saklamaz. 2FA verilerinin nasıl saklanacağına ve login akışının nasıl işleyeceğine siz karar verirsiniz.

## Güvenlik önerileri

- Authenticator secret değerlerini veritabanında şifreli saklayın ve Laravel APP_KEY değerini koruyun.
- Secret, provisioning URI veya kurtarma kodlarını loglamayın ve açığa çıkarmayın.
- Kurulum ve doğrulama sayfalarını HTTPS üzerinden sunun.
- Doğrulama endpoint'lerine rate limiting uygulayın.
- Başarıyla kullanılan kurtarma kodunun hash kaydını kendi deponuzdan hemen silin.
- Aynı zaman adımında TOTP kodunun tekrar kullanılmasını engellemeyi değerlendirin.

## Güvenlik Açığı Bildirimi

Güvenlik açıklarını herkese açık issue olarak bildirmeyin. Bu repository'nin GitHub özel güvenlik bildirimi özelliğini kullanın.

## Lisans

MIT Lisansı. Ayrıntılar için LICENSE dosyasına bakın.
