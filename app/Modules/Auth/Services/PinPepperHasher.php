<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use RuntimeException;

final class PinPepperHasher
{
    public function hash(string $plainSecret): string
    {
        $peppered = $this->applyPepper($plainSecret);
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;

        return password_hash($peppered, $algorithm);
    }

    public function verify(string $plainSecret, string $hashedSecret): bool
    {
        if ($hashedSecret === '') {
            return false;
        }

        $peppered = $this->applyPepper($plainSecret);

        return password_verify($peppered, $hashedSecret);
    }

    public function needsRehash(string $hashedSecret): bool
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;

        return password_needs_rehash($hashedSecret, $algorithm);
    }

    private function applyPepper(string $plainSecret): string
    {
        $pepper = (string) config('security.pepper', '');

        if ($pepper === '') {
            throw new RuntimeException('AUTH_PIN_PEPPER is not configured.');
        }

        return hash_hmac('sha256', $plainSecret, $pepper);
    }
}
