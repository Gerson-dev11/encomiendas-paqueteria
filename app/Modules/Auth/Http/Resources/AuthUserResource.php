<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class AuthUserResource extends JsonResource
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        User $resource,
        private readonly array $permissions = [],
    ) {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role?->name,
            'permissions' => $this->permissions,
            'is_active' => $this->is_active,
        ];
    }
}
