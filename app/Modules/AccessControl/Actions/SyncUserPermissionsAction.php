<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Actions;

use App\Models\User;
use App\Modules\AccessControl\DTOs\SyncUserPermissionsData;
use App\Modules\AccessControl\Models\Permission;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

final class SyncUserPermissionsAction
{
    public function __construct(
        private readonly PermissionResolver $permissionResolver,
    ) {}

    /**
     * Assigns extra direct permissions to a user (in addition to their role permissions)
     * and invalidates their RBAC cache immediately.
     *
     * @return list<string>
     */
    public function execute(SyncUserPermissionsData $data): array
    {
        $user = User::query()->find($data->targetUserId);

        if ($user === null) {
            throw new DomainException(
                message: 'Usuario no encontrado.',
                statusCode: 404,
                errorCode: 'USER_NOT_FOUND',
            );
        }

        $permissionIds = Permission::query()
            ->whereIn('name', $data->permissions)
            ->pluck('id')
            ->all();

        $pivotPayload = [];
        $now = now();

        foreach ($permissionIds as $permissionId) {
            $pivotPayload[$permissionId] = [
                'granted_by' => $data->grantedByUserId,
                'created_at' => $now,
            ];
        }

        DB::transaction(function () use ($user, $pivotPayload): void {
            $user->directPermissions()->sync($pivotPayload);
        });

        $this->permissionResolver->forgetForUser($user->id);

        return $this->permissionResolver->getPermissionsForUser($user);
    }
}
