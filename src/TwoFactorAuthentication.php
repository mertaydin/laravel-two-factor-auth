<?php

declare(strict_types=1);

namespace MertAydin\TwoFactorAuth;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use Throwable;

class TwoFactorAuthentication
{
    public function generateSecret(?string $account = null, ?string $issuer = null): array
    {
        $secret = $this->base32Encode(random_bytes(20));
        $issuer ??= (string) config('two-factor-auth.issuer', config('app.name', 'Laravel'));
        $account ??= 'user';
        $digits = (int) config('two-factor-auth.digits', 6);
        $period = (int) config('two-factor-auth.period', 30);
        $label = rawurlencode($issuer).':'.rawurlencode($account);

        $uri = 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => $digits,
            'period' => $period,
        ]);

        $renderer = new ImageRenderer(new RendererStyle(280, 12), new SvgImageBackEnd());

        return [
            'secret' => $secret,
            'uri' => $uri,
            'qr_code' => (new Writer($renderer))->writeString($uri),
        ];
    }

    public function verifyCode(string $secret, string $code, ?int $window = null): bool
    {
        $digits = (int) config('two-factor-auth.digits', 6);
        $period = (int) config('two-factor-auth.period', 30);
        $window ??= (int) config('two-factor-auth.window', 1);

        if ($digits < 6 || $digits > 8 || $period < 1 || $window < 0 || ! preg_match('/^\d{'.$digits.'}$/', $code)) {
            return false;
        }

        try {
            $counter = intdiv(time(), $period);

            for ($offset = -$window; $offset <= $window; $offset++) {
                if ($counter + $offset >= 0 && hash_equals($this->hotp($secret, $counter + $offset, $digits), $code)) {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    public function encryptSecret(string $secret): string
    {
        return Crypt::encryptString($secret);
    }

    public function decryptSecret(string $secret): string
    {
        return Crypt::decryptString($secret);
    }

    public function generateRecoveryCodes(?int $count = null): array
    {
        $count ??= (int) config('two-factor-auth.recovery_codes', 8);

        if ($count < 1 || $count > 100) {
            throw new RuntimeException('Recovery code count must be between 1 and 100.');
        }

        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(5)));
        }

        return $codes;
    }

    public function hashRecoveryCode(string $code): string
    {
        return password_hash(strtoupper(trim($code)), PASSWORD_DEFAULT);
    }

    public function verifyRecoveryCode(string $code, string $hash): bool
    {
        return password_verify(strtoupper(trim($code)), $hash);
    }

    private function hotp(string $secret, int $counter, int $digits): string
    {
        $binaryCounter = pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF);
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

        if ($binary === '') {
            throw new RuntimeException('Invalid Base32 secret.');
        }

        return $binary;
    }
}
