<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class PermissionResolver
{
    /**
     * Returns merged unique permissions (role permissions + direct user permissions),
     * cached in memory/Redis for O(1) authorization checks under high load.
     *
     * @return list<string>
     */
    public function getPermissionsForUser(User $user): array
    {
        $ttl = (int) config('security.rbac.cache_ttl_seconds', 3600);

        /** @var list<string> $permissions */
        $permissions = Cache::remember(
            key: $this->cacheKey($user->id),
            ttl: $ttl,
            callback: function () use ($user): array {
                $rolePermissions = $user->role_id !== null
                    ? DB::table('role_permission')
                        ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
                        ->where('role_permission.role_id', $user->role_id)
                        ->pluck('permissions.name')
                        ->all()
                    : [];

                $directPermissions = DB::table('user_permission')
                    ->join('permissions', 'permissions.id', '=', 'user_permission.permission_id')
                    ->where('user_permission.user_id', $user->id)
                    ->pluck('permissions.name')
                    ->all();

                $merged = array_values(array_unique(array_merge($rolePermissions, $directPermissions)));
                sort($merged);

                return $merged;
            },
        );

        return $permissions;
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return in_array($permission, $this->getPermissionsForUser($user), true);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        $effective = array_flip($this->getPermissionsForUser($user));

        foreach ($permissions as $permission) {
            if (isset($effective[$permission])) {
                return true;
            }
        }

        return false;
    }

    public function forgetForUser(int $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    private function cacheKey(int $userId): string
    {
        return (string) config('security.rbac.cache_prefix', 'rbac:user:').$userId;
    }
}
