<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Models\User;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Modules\Auth\DTOs\AuthResultData;
use App\Modules\Auth\DTOs\LoginData;
use App\Modules\Auth\Services\PinPepperHasher;
use App\Modules\Auth\Services\SignedCookieService;
use App\Shared\Exceptions\DomainException;

final class LoginAction
{
    public function __construct(
        private readonly PinPepperHasher $hasher,
        private readonly SignedCookieService $cookieService,
        private readonly PermissionResolver $permissionResolver,
    ) {}

    public function execute(LoginData $data): AuthResultData
    {
        $user = User::query()
            ->with('role:id,name')
            ->where('email', mb_strtolower(trim($data->email)))
            ->first();

        if ($user === null || ! $this->hasher->verify($data->password, (string) $user->password)) {
            throw new DomainException(
                message: 'Credenciales inválidas.',
                statusCode: 401,
                errorCode: 'INVALID_CREDENTIALS',
            );
        }

        if (! $user->is_active) {
            throw new DomainException(
                message: 'La cuenta de usuario se encuentra inactiva.',
                statusCode: 403,
                errorCode: 'USER_INACTIVE',
            );
        }

        if ($this->hasher->needsRehash((string) $user->password)) {
            $user->forceFill(['password' => $this->hasher->hash($data->password)])->save();
        }

        $permissions = $this->permissionResolver->getPermissionsForUser($user);
        $ttlMinutes = (int) config('security.cookie.ttl_minutes', 10080);

        $plainTextToken = $user
            ->createToken($data->deviceName, $permissions, now()->addMinutes($ttlMinutes))
            ->plainTextToken;

        $cookie = $this->cookieService->makeAuthCookie($plainTextToken);

        return new AuthResultData(
            user: $user,
            permissions: $permissions,
            cookie: $cookie,
        );
    }
}
