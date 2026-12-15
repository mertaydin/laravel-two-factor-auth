# Laravel Two Factor Authentication

[![Packagist'teki Son Sürüm](https://img.shields.io/packagist/v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Toplam İndirme](https://img.shields.io/packagist/dt/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![PHP Sürümü](https://img.shields.io/packagist/php-v/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](https://packagist.org/packages/mertaydin/laravel-two-factor-auth)
[![Lisans](https://img.shields.io/packagist/l/mertaydin/laravel-two-factor-auth.svg?style=flat-square)](LICENSE)
[![Testler](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/tests.yml)
[![Güvenlik](https://img.shields.io/github/actions/workflow/status/mertaydin/laravel-two-factor-auth/security.yml?branch=main&label=security&style=flat-square)](https://github.com/mertaydin/laravel-two-factor-auth/actions/workflows/security.yml)

**[English](README.md)**

Laravel için küçük ve TOTP tabanlı bir iki aşamalı doğrulama paketidir. Google Authenticator, Microsoft Authenticator ve uyumlu uygulamalarla çalışır. SVG QR kodları ve tek kullanımlık kurtarma kodları sunar.

## Özellikler

- RFC 6238 uyumlu TOTP doğrulaması.
- Google Authenticator, Microsoft Authenticator ve uyumlu uygulamalarla çalışma.
- bacon/bacon-qr-code ile SVG QR kod üretimi.
- TOTP secret değerlerinin Laravel uygulama anahtarıyla şifrelenmesi.
- Hash olarak saklanan tek kullanımlık kurtarma kodları.
- Eloquent trait ve route middleware.
- Laravel 10, 11, 12 ve 13 desteği.

## Gereksinimler

- PHP 8.2+
- Laravel 10, 11, 12 veya 13
- SVG QR çıktısı için PHP XMLWriter eklentisi

## Kurulum

```bash
composer require mertaydin/laravel-two-factor-auth
php artisan migrate
```

Ayar dosyasını yayınlamak için:

```bash
php artisan vendor:publish --tag=two-factor-auth-config
```

## User modeline trait ekleme

```php
use MertAydin\TwoFactorAuth\Concerns\HasTwoFactorAuthentication;

class User extends Authenticatable
{
    use HasTwoFactorAuthentication;
}
```

## Secret ve QR kod oluşturma

```php
use MertAydin\TwoFactorAuth\TwoFactorAuthentication;

$setup = app(TwoFactorAuthentication::class)->generateSecret($user);
```

$setup dizisi secret, otpauth URI ve SVG QR çıktısını içerir. QR kodunu Blade içerisinde gösterebilirsiniz:

```blade
{!! $setup['qr_code'] !!}
```

Kullanıcı doğrulama uygulamasındaki kodu girdikten sonra 2FA'yı etkinleştirin:

```php
$recoveryCodes = app(TwoFactorAuthentication::class)->enable($user, (string) $request->input('code'));

if ($recoveryCodes === false) {
    // Kod geçersiz; 2FA etkinleştirilmez.
}
```

Kurtarma kodlarını kullanıcıya yalnızca bir kez gösterin. Veritabanında hash olarak saklanırlar.

## Doğrulama ve devre dışı bırakma

```php
$valid = app(TwoFactorAuthentication::class)->verify($user, $code);
app(TwoFactorAuthentication::class)->disable($user);
```

verify metodu geçerli TOTP kodunu veya kullanılmamış bir kurtarma kodunu kabul eder. Kurtarma kodu başarılı kullanımın ardından tüketilir.

## Route koruması

RequireTwoFactorAuthentication middleware sınıfını uygulamanızın middleware alias listesine 2fa adıyla ekleyin ve korumak istediğiniz route'larda kullanın. Doğrulama tamamlandığında two_factor_auth_passed_for session anahtarını kullanıcının ID değeriyle ayarlayın. Challenge yönlendirmesi için varsayılan two-factor.challenge isimli route'u uygulamanızda tanımlayın.

## Güvenlik

- TOTP secret değerleri Laravel uygulama anahtarıyla şifrelenir.
- Kurtarma kodları hash olarak saklanır ve tek kullanımlıktır.
- HTTPS kullanın; APP_KEY değerini gizli ve yedekli tutun.
- TOTP secret, provisioning URI veya kurtarma kodlarını loglamayın ve dışarı açmayın.
- Paket mevcut login akışınızın yerine geçmez; challenge adımını kendi kimlik doğrulama akışınıza entegre etmeniz gerekir.

## Güvenlik Açığı Bildirimi

Güvenlik açıklarını herkese açık issue olarak bildirmeyin. Bu depo için GitHub'ın özel güvenlik bildirimi özelliğini kullanın.

## Lisans

MIT Lisansı. Ayrıntılar için LICENSE dosyasına bakın.
