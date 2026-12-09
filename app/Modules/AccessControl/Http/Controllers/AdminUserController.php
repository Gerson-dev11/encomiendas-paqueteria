<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminUserController
{
    #[Permission('users.manage_permissions', 'trucks.manage_all')]
    public function index(Request $request): JsonResponse
    {
        $role = trim((string) $request->query('role', ''));
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->select(['id', 'role_id', 'name', 'email', 'is_active'])
            ->with('role:id,name')
            ->when($role !== '', function ($query) use ($role): void {
                $query->whereHas('role', fn ($r) => $r->where('name', $role));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->cursorPaginate(25)
            ->through(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->name,
                'is_active' => $user->is_active,
            ]);

        return ApiResponse::ok($users);
    }
}
