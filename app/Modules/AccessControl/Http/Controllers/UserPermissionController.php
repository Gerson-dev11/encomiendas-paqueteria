<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Actions\SyncUserPermissionsAction;
use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\AccessControl\Http\Requests\SyncUserPermissionsRequest;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

#[Permission('users.manage_permissions')]
final class UserPermissionController
{
    public function show(User $user, PermissionResolver $resolver): JsonResponse
    {
        $user->loadMissing(['role:id,name', 'directPermissions:id,name']);

        return ApiResponse::ok([
            'user_id' => $user->id,
            'role' => $user->role?->name,
            'direct_permissions' => $user->directPermissions->pluck('name')->values()->all(),
            'effective_permissions' => $resolver->getPermissionsForUser($user),
        ]);
    }

    public function sync(
        User $user,
        SyncUserPermissionsRequest $request,
        SyncUserPermissionsAction $action,
    ): JsonResponse {
        $effectivePermissions = $action->execute($request->toDto($user));

        return ApiResponse::ok(
            data: [
                'user_id' => $user->id,
                'effective_permissions' => $effectivePermissions,
            ],
            message: 'Permisos del usuario actualizados correctamente.',
        );
    }
}
