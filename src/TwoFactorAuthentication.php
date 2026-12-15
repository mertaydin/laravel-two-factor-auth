<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TwoFactorAuthentication
{
    public function generateSecret(Model $user): array
    {
        $secret = $this->base32Encode(random_bytes(20));
        $record = $user->twoFactorAuthentication()->firstOrNew();
        $record->secret = Crypt::encryptString($secret);
        $record->enabled_at = null;
        $record->recovery_codes = [];
        $record->save();

        $uri = $this->provisioningUri($user, $secret);
        $renderer = new ImageRenderer(new RendererStyle(280, 12), new SvgImageBackEnd());
        $qrCode = (new Writer($renderer))->writeString($uri);

        return ['secret' => $secret, 'uri' => $uri, 'qr_code' => $qrCode];
    }

    public function enable(Model $user, string $code): array|false
    {
        if (! $this->verifyTotp($user, $code)) {
            return false;
        }

        $record = $user->twoFactorAuthentication()->firstOrFail();
        $codes = [];
        $hashed = [];

        for ($i = 0; $i < (int) config('two-factor-auth.recovery_codes', 8); $i++) {
            $plain = strtoupper(Str::random(5).'-'.Str::random(5));
            $codes[] = $plain;
            $hashed[] = password_hash($plain, PASSWORD_DEFAULT);
        }

        $record->enabled_at = now();
        $record->recovery_codes = $hashed;
        $record->save();

        return $codes;
    }

    public function verify(Model $user, string $code): bool
    {
        $record = $user->twoFactorAuthentication()->first();

        if (! $record || ! $record->enabled_at) {
            return false;
        }

        if ($this->verifyTotp($user, $code)) {
            return true;
        }

        $remaining = [];
        $matched = false;

        foreach ((array) $record->recovery_codes as $hash) {
            if (! $matched && password_verify(strtoupper(trim($code)), $hash)) {
                $matched = true;
                continue;
            }

            $remaining[] = $hash;
        }

        if ($matched) {
            $record->recovery_codes = $remaining;
            $record->save();
        }

        return $matched;
    }

    public function verifyTotp(Model $user, string $code): bool
    {
        $record = $user->twoFactorAuthentication()->first();

        if (! $record || ! $record->secret) {
            return false;
        }

        try {
            $secret = Crypt::decryptString($record->secret);
        } catch (Throwable) {
            return false;
        }

        $digits = (int) config('two-factor-auth.digits', 6);
        $period = (int) config('two-factor-auth.period', 30);
        $window = (int) config('two-factor-auth.window', 1);

        if ($digits < 6 || $digits > 8 || $period < 1 || $window < 0 || ! preg_match('/^\d{'.$digits.'}$/', $code)) {
            return false;
        }

        $counter = intdiv(now()->timestamp, $period);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if ($counter + $offset >= 0 && hash_equals($this->hotp($secret, $counter + $offset, $digits), $code)) {
                return true;
            }
        }

        return false;
    }

    public function disable(Model $user): void
    {
        $user->twoFactorAuthentication()->delete();
    }

    public function enabled(Model $user): bool
    {
        return (bool) $user->twoFactorAuthentication()->whereNotNull('enabled_at')->exists();
    }

    private function provisioningUri(Model $user, string $secret): string
    {
        $issuer = (string) config('two-factor-auth.issuer', 'Laravel');
        $account = (string) ($user->email ?? $user->getAuthIdentifier());
        $label = rawurlencode($issuer).':'.rawurlencode($account);

        return 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => (int) config('two-factor-auth.digits', 6),
            'period' => (int) config('two-factor-auth.period', 30),
        ]);
    }

    private function hotp(string $secret, int $counter, int $digits): string
    {
        $binaryCounter = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
        $hash = hash_hmac('sha1', $binaryCounter, $this->base32Decode($secret), true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;

        return str_pad((string) ($value % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';

        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $encoded .= $alphabet[bindec($chunk)];
            }
        }

        return $encoded;
    }

    private function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(rtrim($secret, '='));
        $bits = '';

        foreach (str_split($secret) as $char) {
            $position = strpos($alphabet, $char);

            if ($position === false) {
                throw new RuntimeException('Invalid Base32 secret.');
            }

            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';

        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr(bindec($chunk));
            }
        }

        return $binary;
    }
}
