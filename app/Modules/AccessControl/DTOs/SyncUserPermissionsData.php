<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\DTOs;

final readonly class SyncUserPermissionsData
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public int $targetUserId,
        public int $grantedByUserId,
        public array $permissions,
    ) {}
}
