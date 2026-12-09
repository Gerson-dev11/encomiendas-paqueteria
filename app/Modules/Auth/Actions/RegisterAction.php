<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Models\User;
use App\Modules\AccessControl\Actions\AssignDefaultRoleAction;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Modules\Auth\DTOs\AuthResultData;
use App\Modules\Auth\DTOs\RegisterData;
use App\Modules\Auth\Services\PinPepperHasher;
use App\Modules\Auth\Services\SignedCookieService;
use Illuminate\Support\Facades\DB;

final class RegisterAction
{
    public function __construct(
        private readonly PinPepperHasher $hasher,
        private readonly SignedCookieService $cookieService,
        private readonly AssignDefaultRoleAction $assignDefaultRoleAction,
        private readonly PermissionResolver $permissionResolver,
    ) {}

    public function execute(RegisterData $data): AuthResultData
    {
        $user = DB::transaction(function () use ($data): User {
            $defaultRole = $this->assignDefaultRoleAction->resolveDefaultRole();

            $user = User::query()->create([
                'role_id' => $defaultRole->id,
                'name' => trim($data->name),
                'email' => mb_strtolower(trim($data->email)),
                'password' => $this->hasher->hash($data->password),
                'is_active' => true,
            ]);

            $user->setRelation('role', $defaultRole);

            return $user;
        });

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
