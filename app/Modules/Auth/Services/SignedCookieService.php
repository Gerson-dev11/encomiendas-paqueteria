<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie;

final class SignedCookieService
{
    public function cookieName(): string
    {
        return (string) config('security.cookie.name', 'enc_auth_token');
    }

    public function makeAuthCookie(string $plainTextToken): Cookie
    {
        $encrypted = Crypt::encryptString($plainTextToken);
        $signature = $this->sign($encrypted);
        $value = $encrypted.'.'.$signature;

        return cookie(
            name: $this->cookieName(),
            value: $value,
            minutes: (int) config('security.cookie.ttl_minutes', 10080),
            path: (string) config('security.cookie.path', '/'),
            domain: config('security.cookie.domain'),
            secure: (bool) config('security.cookie.secure', false),
            httpOnly: true,
            raw: false,
            sameSite: (string) config('security.cookie.same_site', 'lax'),
        );
    }

    public function makeExpiredCookie(): Cookie
    {
        return cookie(
            name: $this->cookieName(),
            value: '',
            minutes: -60,
            path: (string) config('security.cookie.path', '/'),
            domain: config('security.cookie.domain'),
            secure: (bool) config('security.cookie.secure', false),
            httpOnly: true,
            raw: false,
            sameSite: (string) config('security.cookie.same_site', 'lax'),
        );
    }

    public function hasCookie(Request $request): bool
    {
        return $request->cookies->has($this->cookieName());
    }

    /**
     * Verifies HMAC signature and decrypts the Sanctum token.
     * Returns null if tampered, malformed, or undecryptable.
     */
    public function extractToken(Request $request): ?string
    {
        $rawValue = $request->cookies->get($this->cookieName());

        if (! is_string($rawValue) || $rawValue === '') {
            return null;
        }

        $separatorPos = strrpos($rawValue, '.');
        if ($separatorPos === false) {
            return null;
        }

        $encrypted = substr($rawValue, 0, $separatorPos);
        $providedSignature = substr($rawValue, $separatorPos + 1);

        if ($encrypted === '' || $providedSignature === '') {
            return null;
        }

        $expectedSignature = $this->sign($encrypted);

        if (! hash_equals($expectedSignature, $providedSignature)) {
            return null;
        }

        try {
            $token = Crypt::decryptString($encrypted);

            return $token !== '' ? $token : null;
        } catch (DecryptException) {
            return null;
        }
    }

    private function sign(string $payload): string
    {
        $appKey = (string) config('app.key', '');
        $pepper = (string) config('security.pepper', '');

        if ($appKey === '' || $pepper === '') {
            throw new RuntimeException('APP_KEY and AUTH_PIN_PEPPER must be configured.');
        }

        return hash_hmac('sha256', $payload, $appKey.'|'.$pepper);
    }
}
