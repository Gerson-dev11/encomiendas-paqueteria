<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Modules\Auth\Actions\LoginAction;
use App\Modules\Auth\Actions\LogoutAction;
use App\Modules\Auth\Actions\RegisterAction;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Resources\AuthUserResource;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController
{
    public function register(RegisterRequest $request, RegisterAction $action): JsonResponse
    {
        $result = $action->execute($request->toDto());

        return ApiResponse::created(
            data: new AuthUserResource($result->user, $result->permissions),
            message: 'Usuario registrado con rol base.',
        )->withCookie($result->cookie);
    }

    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $result = $action->execute($request->toDto());

        return ApiResponse::ok(
            data: new AuthUserResource($result->user, $result->permissions),
            message: 'Inicio de sesión exitoso.',
        )->withCookie($result->cookie);
    }

    public function me(Request $request, PermissionResolver $permissionResolver): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('role:id,name');

        return ApiResponse::ok(
            data: new AuthUserResource($user, $permissionResolver->getPermissionsForUser($user)),
        );
    }

    public function logout(Request $request, LogoutAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::ok(message: 'Sesión cerrada correctamente.')
            ->withCookie($action->execute($user));
    }
}
