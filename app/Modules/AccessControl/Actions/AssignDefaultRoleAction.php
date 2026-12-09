<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Actions;

use App\Modules\AccessControl\Models\Role;
use App\Shared\Exceptions\DomainException;

final class AssignDefaultRoleAction
{
    public function resolveDefaultRole(): Role
    {
        $roleName = (string) config('security.rbac.default_role', 'normal');

        $role = Role::query()->where('name', $roleName)->first();

        if ($role === null) {
            throw new DomainException(
                message: "El rol base '{$roleName}' no está configurado. Ejecuta RbacSeeder.",
                statusCode: 500,
                errorCode: 'DEFAULT_ROLE_MISSING',
            );
        }

        return $role;
    }
}
