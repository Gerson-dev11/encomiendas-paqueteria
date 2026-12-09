<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Services;

use App\Models\User;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Modules\Fleet\Models\Truck;
use App\Shared\Exceptions\DomainException;

final class TruckAccessGuard
{
    public function __construct(
        private readonly PermissionResolver $permissionResolver,
    ) {}

    public function canManageAll(User $actor): bool
    {
        return $this->permissionResolver->hasPermission($actor, 'trucks.manage_all');
    }

    public function ensureCanAccessTruck(User $actor, Truck $truck): void
    {
        if ($this->canManageAll($actor)) {
            return;
        }

        if ($truck->driver_id !== $actor->id) {
            throw new DomainException(
                message: 'Solo puedes ver y operar sobre el camión que tienes asignado.',
                statusCode: 403,
                errorCode: 'TRUCK_ACCESS_DENIED',
            );
        }
    }
}
