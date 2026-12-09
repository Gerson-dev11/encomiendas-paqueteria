<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Http\Requests;

use App\Models\User;
use App\Modules\AccessControl\DTOs\SyncUserPermissionsData;
use Illuminate\Foundation\Http\FormRequest;

final class SyncUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'string', 'exists:permissions,name'],
        ];
    }

    public function toDto(User $targetUser): SyncUserPermissionsData
    {
        /** @var User $actor */
        $actor = $this->user();

        /** @var list<string> $permissions */
        $permissions = array_values(array_unique($this->validated('permissions')));

        return new SyncUserPermissionsData(
            targetUserId: $targetUser->id,
            grantedByUserId: $actor->id,
            permissions: $permissions,
        );
    }
}
