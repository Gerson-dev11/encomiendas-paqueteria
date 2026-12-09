<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Http\Middleware;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission as PermissionAttribute;
use App\Modules\AccessControl\Services\PermissionResolver;
use App\Shared\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;

final class RequirePermission
{
    /** @var array<string, list<string>> */
    private static array $attributeCache = [];

    public function __construct(
        private readonly PermissionResolver $permissionResolver,
    ) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active) {
            return ApiResponse::error(
                message: 'No autenticado o cuenta inactiva.',
                status: 401,
                errorCode: 'UNAUTHENTICATED',
            );
        }

        $requiredPermissions = $permissions !== []
            ? array_values($permissions)
            : $this->resolveFromRouteAttributes($request->route());

        if ($requiredPermissions === [] || ! $this->permissionResolver->hasAnyPermission($user, $requiredPermissions)) {
            return ApiResponse::error(
                message: 'No tienes permisos para realizar esta acción.',
                status: 403,
                errorCode: 'FORBIDDEN',
            );
        }

        return $next($request);
    }

    /** @return list<string> */
    private function resolveFromRouteAttributes(?Route $route): array
    {
        if ($route === null) {
            return [];
        }

        $action = $route->getActionName();

        if (! str_contains($action, '@')) {
            return [];
        }

        if (isset(self::$attributeCache[$action])) {
            return self::$attributeCache[$action];
        }

        [$controllerClass, $methodName] = explode('@', $action, 2);

        if (! class_exists($controllerClass) || ! method_exists($controllerClass, $methodName)) {
            return self::$attributeCache[$action] = [];
        }

        $resolved = [];

        foreach ((new ReflectionClass($controllerClass))->getAttributes(PermissionAttribute::class) as $attribute) {
            /** @var PermissionAttribute $instance */
            $instance = $attribute->newInstance();
            array_push($resolved, ...$instance->permissions);
        }

        foreach ((new ReflectionMethod($controllerClass, $methodName))->getAttributes(PermissionAttribute::class) as $attribute) {
            /** @var PermissionAttribute $instance */
            $instance = $attribute->newInstance();
            array_push($resolved, ...$instance->permissions);
        }

        return self::$attributeCache[$action] = array_values(array_unique($resolved));
    }
}
